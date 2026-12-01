# Freelance Marketplace — Escrow & Ledger Core (Laravel + MySQL)

Backend API for a freelance marketplace managing jobs, proposals, contracts, milestone state machines, simulated async payment gateway webhooks, dispute resolution, and an immutable **double-entry escrow ledger** in **SAR (integer halalas)**.

---

## Tech Stack

- **PHP 8.3** + **Laravel 13**
- **MySQL 8** (InnoDB row-level locking `SELECT ... FOR UPDATE`)
- **Laravel Sanctum** (Bearer token authentication)
- **PHPUnit 12** (Unit, Feature, Idempotency, Authorization, and Multi-Process MySQL Concurrency tests)

---

## Prerequisites

- PHP `>= 8.3` with `pdo_mysql`, `mbstring`, `openssl`
- Composer `>= 2.x`
- MySQL `>= 8.0` running locally (e.g., via Laragon)

---

## Setup & One-Command Run / Test

### 1. Database & Environment Setup
Create the application and test databases in MySQL:

```sql
CREATE DATABASE IF NOT EXISTS amiaksa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS amiaksa_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Run the one-command project setup (installs dependencies, generates `.env` & key, runs migrations and seeders):

```bash
composer setup
```

*(Update `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, and `PAYMENT_WEBHOOK_SECRET` in `.env` if your local MySQL differs from `root` with an empty password.)*

### 2. Run the API Server (Single Command)

```bash
composer serve
```

This runs pending migrations/seeders and starts the API on `http://127.0.0.1:8000`.
Health check endpoint: `GET http://127.0.0.1:8000/api/health`

> **Hosting Cold-Start Note:** If deployed on a free hosting tier, the first request after idle sleep may experience a cold start of up to 60 seconds.

### 3. Run the Automated Test Suite (Single Command)

```bash
composer test
```

*(Tests run against the `amiaksa_test` MySQL database configured in `phpunit.xml` so pessimistic InnoDB locking and concurrency behavior are tested against real MySQL.)*

---

## Seeded Users & Test Tokens

`DatabaseSeeder` populates every table with balanced demo data and deterministic Sanctum Bearer tokens for local/review testing:

| Role | Name | Email | Bearer Token |
|---|---|---|---|
| **Client** | Amina Client | `client@amiaksa.test` | `client-demo-token` |
| **Freelancer** | Tariq Freelancer | `freelancer@amiaksa.test` | `freelancer-demo-token` |
| **Freelancer 2** | Layla Developer | `freelancer2@amiaksa.test` | *(create via tinker/test if needed)* |
| **Admin** | Nora Admin | `admin@amiaksa.test` | `admin-demo-token` |

Seeded state includes:
- 1 **Open Job** (`Mobile App UI Prototype`) with 1 pending proposal
- 1 **Closed Job** (`Build Escrow & Ledger API`) with an active contract and 2 milestones:
  - Milestone #1 (`funded`, SAR 1,500 / `150000` halalas)
  - Milestone #2 (`disputed`, SAR 1,500 / `150000` halalas, open dispute ready for admin resolution)

---

## Milestone State Machine

Allowed transitions across all 9 required states (`pending`, `funding`, `funded`, `submitted`, `approved`, `released`, `disputed`, `refunded`, `split`):

| From | Allowed To | Trigger / Actor |
|---|---|---|
| `pending` | `funding` | Client initiates payment (`POST /api/milestones/{id}/fund`) |
| `funding` | `funded` | Gateway webhook `succeeded` (`POST /api/webhooks/payments`) |
| `funding` | `pending` | Gateway webhook `failed` (allows client retry) |
| `funded` | `submitted` | Freelancer submits deliverable (`POST /api/milestones/{id}/submit`) |
| `funded` | `disputed` | Client or freelancer opens dispute (`POST /api/milestones/{id}/dispute`) |
| `submitted` | `funded` | Client requests changes (`POST /api/milestones/{id}/request-changes`) |
| `submitted` | `approved` | Client approves deliverable (`POST /api/milestones/{id}/approve`) |
| `submitted` | `disputed` | Client or freelancer opens dispute (`POST /api/milestones/{id}/dispute`) |
| `approved` | `released` | Atomic escrow release inside `approve` transaction |
| `disputed` | `released`, `refunded`, `split` | Admin resolves dispute (`POST /api/disputes/{id}/resolve`) |
| `released`, `refunded`, `split` | *(terminal)* | No further transitions permitted (`409 Conflict`) |

Every transition records an immutable row in `milestone_audits` (actor ID, role, `from_status`, `to_status`, reason, metadata, timestamp).

---

## Money Precision & Double-Entry Ledger

- **No Floats:** All amounts are integer **halalas** (`1 SAR = 100 halalas`).
- **Accounts:** `system:gateway_clearing`, `user:{id}:client_wallet`, `system:escrow`, `user:{id}:freelancer_wallet`, `system:platform_revenue`.
- **Zero-Sum Invariant:** Every `ledger_transactions` record creates immutable `ledger_entries` rows whose `SUM(amount_halalas) === 0`. Account balances are always derived dynamically via `SUM(amount_halalas)`.
- **Rounding Rules:**
  - **10% Platform Fee on Release:** Half-up integer rounding in basis points: `fee = intdiv($amount * 1000 + 5000, 10000)` and `freelancerPayout = $amount - $fee`.
  - **Admin Dispute Split:** `clientRefund = intdiv($amount * $clientPercent + 50, 100)` and `freelancerPayout = $amount - $clientRefund`.

---

## API Endpoints & Example Calls

All authenticated endpoints require `Authorization: Bearer <token>` and `Accept: application/json`.
Money-moving endpoints (`fund`, `approve`, `disputes/{id}/resolve`) support the `Idempotency-Key: <uuid>` header.

| Method | Endpoint | Role | Description |
|---|---|---|---|
| `GET` | `/api/health` | Public | Health check + MySQL status |
| `POST` | `/api/webhooks/payments` | Gateway (HMAC) | Payment gateway callback (`succeeded` / `failed`) |
| `GET` | `/api/me` | Authenticated | Current user profile |
| `GET` | `/api/wallet` | Authenticated | Derived ledger wallet balance(s) |
| `GET` | `/api/jobs` | Authenticated | List open jobs |
| `POST` | `/api/jobs` | Client | Create a job posting |
| `GET` | `/api/jobs/{job}` | Authenticated | Show job details |
| `GET` | `/api/jobs/{job}/proposals` | Job Client / Admin | List job proposals |
| `POST` | `/api/jobs/{job}/proposals` | Freelancer | Submit a proposal |
| `POST` | `/api/proposals/{proposal}/accept` | Job Client | Accept proposal + define 1–10 milestones |
| `GET` | `/api/contracts` | Authenticated | List user's contracts |
| `GET` | `/api/contracts/{contract}` | Party / Admin | Show contract & milestones |
| `POST` | `/api/milestones/{milestone}/fund` | Contract Client | Initiate escrow funding (`Idempotency-Key`) |
| `POST` | `/api/milestones/{milestone}/submit` | Contract Freelancer | Submit milestone deliverable |
| `POST` | `/api/milestones/{milestone}/request-changes` | Contract Client | Return submitted milestone to `funded` |
| `POST` | `/api/milestones/{milestone}/approve` | Contract Client | Approve & release minus 10% fee (`Idempotency-Key`) |
| `POST` | `/api/milestones/{milestone}/dispute` | Contract Party | Open dispute on `funded`/`submitted` milestone |
| `GET` | `/api/milestones/{milestone}/audits` | Party / Admin | View milestone state audit trail |
| `GET` | `/api/disputes` | Admin | List all disputes |
| `GET` | `/api/disputes/{dispute}` | Party / Admin | Show dispute details |
| `POST` | `/api/disputes/{dispute}/resolve` | Admin | Resolve: `release`, `refund`, or `split` (`Idempotency-Key`) |

### Example `curl` Flow

```bash
# 1. Health check
curl -s http://127.0.0.1:8000/api/health

# 2. Client creates a job (SAR 1,000 = 100000 halalas)
curl -s -X POST http://127.0.0.1:8000/api/jobs \
  -H "Authorization: Bearer client-demo-token" \
  -H "Content-Type: application/json" \
  -d '{"title":"API Audit","description":"Review escrow endpoints and tests.","budget_halalas":100000}'

# 3. Freelancer submits a proposal on the newly created job (e.g. job #3)
curl -s -X POST http://127.0.0.1:8000/api/jobs/3/proposals \
  -H "Authorization: Bearer freelancer-demo-token" \
  -H "Content-Type: application/json" \
  -d '{"price_halalas":100000,"delivery_days":7,"cover_letter":"Experienced with Laravel financial ledgers."}'

# 4. Client funds a pending milestone (e.g. after accepting a proposal) with Idempotency-Key
curl -s -X POST http://127.0.0.1:8000/api/milestones/3/fund \
  -H "Authorization: Bearer client-demo-token" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000"

# 5. Simulate signed payment gateway webhook (replace <payment_reference> and <hmac>)
# Compute HMAC-SHA256 of raw JSON body using PAYMENT_WEBHOOK_SECRET from .env
PAYLOAD='{"payment_reference":"pay_xxx","status":"succeeded"}'
SIG=$(php -r "echo hash_hmac('sha256', '$PAYLOAD', 'local-dev-webhook-secret');")
curl -s -X POST http://127.0.0.1:8000/api/webhooks/payments \
  -H "Content-Type: application/json" \
  -H "X-Webhook-Signature: $SIG" \
  -d "$PAYLOAD"

# 6. Admin resolves seeded dispute #1 with a 60/40 split
curl -s -X POST http://127.0.0.1:8000/api/disputes/1/resolve \
  -H "Authorization: Bearer admin-demo-token" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440001" \
  -H "Content-Type: application/json" \
  -d '{"resolution":"split","client_percent":60,"freelancer_percent":40,"notes":"Partial milestone delivery"}'

# 7. Check derived wallet & global zero-sum ledger balance
curl -s http://127.0.0.1:8000/api/wallet \
  -H "Authorization: Bearer admin-demo-token"
```

---

## Assumptions

Where the assessment brief was silent, the following assumptions were made and documented:

1. **Money Unit:** All API inputs, database columns, and responses use integer **halalas** (`1 SAR = 100 halalas`) to guarantee zero floating-point precision errors.
2. **Client Funding Source:** Because the brief models payments via an async external gateway without a separate card/bank top-up flow, a successful funding webhook records a balanced gateway settlement (`gateway_clearing -> client_wallet`) immediately followed by the escrow lock (`client_wallet -> escrow`) in the same ACID transaction.
3. **10% Platform Fee Scope:** The 10% platform fee is deducted on normal milestone approval (`approved -> released`) and on admin full `release` dispute resolution. On an admin dispute `split`, the platform fee is waived so the `client_percent / freelancer_percent` split sums cleanly to 100% of escrowed funds without extra fee ambiguity.
4. **Atomic `approved -> released` Transition:** Client approval transitions `submitted -> approved` and immediately executes escrow release (`approved -> released`) inside one DB transaction, writing both `milestone_audits` rows so `approved` is preserved in history without leaving funds stranded between approval and release.
5. **Dispute Eligibility:** Disputes may be opened by either contract party on `funded` or `submitted` milestones (before approval/release), at most one dispute per milestone.
6. **Request Changes Flow:** "Request changes" transitions a `submitted` milestone back to `funded` so the freelancer can resubmit without re-funding escrow.
7. **Failed Payment Retries:** When a payment webhook reports `failed`, the milestone reverts from `funding` back to `pending` so the client can initiate a fresh payment attempt.
8. **Idempotency-Key Scope:** `Idempotency-Key` is scoped per `(idempotency_key, actor_key, route)` for 24 hours; reusing a key with a different payload returns `422 Unprocessable Entity`.

---

## Actual Hours Spent

- **Hours spent:** `[Fill in actual hours before submission]`
