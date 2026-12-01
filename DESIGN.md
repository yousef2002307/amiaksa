# Architecture & Design Document — Freelance Marketplace Escrow Core

## 1. Architecture & Data Model

The service is built on **Laravel 13 (PHP 8.3)** and **MySQL 8 (InnoDB)** using a layered architecture that isolates HTTP transport from transactional domain logic:

- **HTTP Layer (`Controllers`, `FormRequests`, `Resources`, `Policies`, `Middleware`)**: Handles Sanctum token authentication, role enforcement (`role` middleware), resource ownership (`Policies`), input validation, and `Idempotency-Key` replay (`IdempotencyMiddleware`).
- **Service Layer (`Services`)**: Owns ACID transactions, pessimistic row locks, state transitions (`MilestoneStateMachine`), and financial postings (`LedgerService`, `FakePaymentGatewayService`).
- **Persistence Layer (`Repositories`, `Eloquent Models`)**: Encapsulates queries and `SELECT ... FOR UPDATE` locks, enforcing runtime immutability on `LedgerTransaction`, `LedgerEntry`, and `MilestoneAudit`.

```mermaid
flowchart LR
    Client["REST Client / Webhook"] --> MW["Auth + Role + IdempotencyMiddleware"]
    MW --> Ctrl["API Controllers + FormRequests + Policies"]
    Ctrl --> Svc["Domain Services (Proposal, Milestone, Dispute)"]
    Svc --> SM["MilestoneStateMachine"]
    Svc --> Ledger["LedgerService (Zero-Sum Double-Entry)"]
    Svc --> Repo["Repositories (SELECT ... FOR UPDATE)"]
    Repo --> DB[("MySQL 8 InnoDB")]
```

### Core Data Flow
1. **Contract Creation**: Accepting a proposal closes the `job_postings` row, rejects competing `proposals`, and creates a `contracts` record with 1–10 `milestones` whose `amount_halalas` sum equals `proposal.price_halalas`.
2. **Escrow Funding**: `POST /milestones/{id}/fund` transitions the milestone `pending -> funding` and creates a `payment_intents` row. When the signed gateway webhook arrives (`succeeded`), `LedgerService` records balanced entries (`gateway_clearing -> client_wallet -> escrow`) and transitions `funding -> funded`.
3. **Settlement**: Approval (`submitted -> approved -> released`) or admin dispute resolution (`disputed -> released | refunded | split`) posts immutable zero-sum `ledger_entries` and logs every hop in `milestone_audits`.

---

## 2. Key Decisions

1. **Integer Halalas (`BIGINT`) + Half-Up Basis-Point Rounding**
   - *Choice*: Store all money in integer halalas (`1 SAR = 100 halalas`). Calculate the 10% platform fee as `intdiv($amount * 1000 + 5000, 10000)` and derive `freelancerPayout = $amount - $fee`.
   - *Rejected alternative*: Floating-point numbers or `DECIMAL(12,2)` with PHP float multiplication. Floats introduce binary representation drift; integer math guarantees `fee + payout === amount` with zero lost or created halalas.
2. **Append-Only Double-Entry Ledger with Derived Balances**
   - *Choice*: Every money movement creates one `ledger_transactions` row and 2+ signed `ledger_entries` rows (`SUM(amount_halalas) === 0`). Account balances are always queried via `SUM(amount_halalas)`. Model hooks block updates/deletes.
   - *Rejected alternative*: Storing a mutable `balance` column on `users`. Mutable balances risk drift under partial failures or race conditions and lack an auditable money trail.
3. **MySQL InnoDB Pessimistic Row Locks (`SELECT ... FOR UPDATE`) + DB Idempotency**
   - *Choice*: Wrap every state/money mutation in `DB::transaction(..., 3)` locking the `Milestone` (and `PaymentIntent`/`Dispute`) row first. Combine with a unique `idempotency_keys` table and unique `ledger_transactions.idempotency_key`.
   - *Rejected alternative*: Optimistic locking (`version` column) or Redis distributed locks. Optimistic locking pushes retry burden onto callers under contention; Redis introduces split-brain risk outside the MySQL transaction boundary.

---

## 3. Failure Modes & Reconciliation

- **Webhook Never Arrives**: The milestone remains in `funding` with a `pending` `PaymentIntent`. *Mitigation*: Run a scheduled reconciliation command every 5 minutes for `payment_intents` older than 15 minutes in `pending` state: query the gateway status API by `payment_reference` and apply the confirmed result, or mark expired intents `failed` and revert the milestone `funding -> pending` so the client can retry.
- **Database Fails Mid-Release**: `approveAndRelease()` executes state transitions (`submitted -> approved -> released`), `LedgerService::releaseMilestoneEscrow()`, and audit inserts inside a single MySQL ACID transaction. A crash before `COMMIT` rolls back everything cleanly—no partial ledger entries or stuck states.
- **Duplicate / Out-of-Order Webhooks**: `PaymentIntent` is locked via `FOR UPDATE`; non-`pending` intents short-circuit as `idempotent_replay: true`. Out-of-order webhooks for milestones no longer in `funding` are safely logged and ignored.
- **Ledger Integrity Check**: A periodic invariant query (`SELECT ledger_transaction_id FROM ledger_entries GROUP BY ledger_transaction_id HAVING SUM(amount_halalas) != 0`) must always return zero rows.

---

## 4. Scale Bottlenecks (100k Active Contracts, 50 Payments/Sec)

At 50 payments/sec (~100–150 ledger entries/sec) and 100k active contracts:
1. **Full `SUM()` Scans on `ledger_entries`**: Computing wallet balances by scanning all historical rows degrades as `ledger_entries` grows into tens of millions of rows. *Fix*: Introduce periodic `ledger_snapshots` (`account_id`, `balance_halalas`, `last_entry_id`) so balance reads only sum entries newer than `last_entry_id`.
2. **Global System Account Contention**: Every funding/release touches `system:escrow` and `system:platform_revenue`. While insert-only entries don't lock the `ledger_accounts` row, aggregate queries on those accounts become hot. *Fix*: Bucket system accounts (e.g., 16 `escrow_shard_N` accounts hashed by `milestone_id % 16`) and aggregate via async read models.
3. **Table Bloat (`idempotency_keys` & `ledger_entries`)**: *Fix*: Partition `ledger_entries` by month (`created_at`), schedule daily pruning of expired `idempotency_keys`, and route `GET /jobs` and `GET /contracts` reads to a MySQL read replica.

---

## 5. Production Gap (Ranked by Risk)

1. **[Critical] Real PSP Integration & Payout Rails**: Replace `FakePaymentGatewayService` with a real Saudi PSP (Moyasar / HyperPay / Tap), implement webhook secret rotation, and add KYC/IBAN payout rails for freelancer withdrawals.
2. **[High] Automated Reconciliation & Stuck-State Recovery**: Scheduled job to poll stale `funding` payment intents and alert on ledger invariant anomalies.
3. **[High] Transactional Outbox & Async Workers**: Add an `outbox_events` table written in the same DB transaction as money movements so email/push notifications and 14-day milestone auto-approval execute reliably via queue workers.
4. **[Medium] Rate Limiting, Abuse Controls & Observability**: Per-token rate limits, OpenTelemetry/structured correlation IDs, and Prometheus alerts on 5xx / lock wait timeouts.
5. **[Low] Token Lifecycle & Admin MFA**: Expiring API tokens, refresh flows, and 2FA enforcement for admin dispute resolution.

---

## 6. Two-Week Team Plan (2 Junior Engineers)

- **Week 1 — Reliability & Async Workflows**:
  - *Engineer A*: Implement the `outbox_events` table + queued notification dispatcher, plus the 14-day `submitted -> approved -> released` auto-approval Artisan command with tests.
  - *Engineer B*: Build the stale `funding` payment-intent reconciliation command, `/api/wallet/withdrawals` (minimum 10,000 halalas / SAR 100), and balance-check tests.
- **Week 2 — Hardening, DX & Load Testing**:
  - *Engineer A*: Add query filters/pagination on jobs, contracts, and disputes, plus rate-limiting middleware and an OpenAPI/Postman collection.
  - *Engineer B*: Build `ledger_snapshots` optimization, write k6 load tests simulating 50 payments/sec against MySQL, and verify zero lock-timeout regressions.
- **Lead Oversight**: Daily PR reviews enforcing zero-sum ledger invariants, state-machine boundaries, and pessimistic lock ordering to prevent deadlocks.
