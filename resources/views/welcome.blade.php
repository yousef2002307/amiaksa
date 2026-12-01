<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Amiaksa — Freelance Marketplace Escrow &amp; Ledger Core</title>
    <style>
        :root {
            --bg: #0b1020;
            --surface: #121933;
            --surface-2: #182142;
            --border: #26325b;
            --text: #eef2ff;
            --muted: #9aa7cc;
            --accent: #38bdf8;
            --accent-2: #22c55e;
            --warn: #f59e0b;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: radial-gradient(circle at top right, #172554 0%, var(--bg) 55%);
            color: var(--text);
            line-height: 1.6;
            padding: 2rem 1rem 4rem;
        }
        .container { max-width: 1040px; margin: 0 auto; }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.7rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            background: rgba(56, 189, 248, 0.14);
            color: var(--accent);
            border: 1px solid rgba(56, 189, 248, 0.3);
        }
        header {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 1.5rem;
        }
        h1 {
            font-size: clamp(1.6rem, 3vw, 2.35rem);
            line-height: 1.2;
            margin: 0.85rem 0 0.75rem;
        }
        .lead {
            color: var(--muted);
            font-size: 1.02rem;
            max-width: 760px;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.7rem 1.15rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.92rem;
            text-decoration: none;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .btn:hover { transform: translateY(-1px); opacity: 0.94; }
        .btn-primary { background: var(--accent); color: #061224; }
        .btn-secondary {
            background: var(--surface-2);
            color: var(--text);
            border: 1px solid var(--border);
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 1.25rem;
        }
        .card h2, .section h2 {
            font-size: 1.05rem;
            margin-bottom: 0.55rem;
            color: #ffffff;
        }
        .card p, .muted { color: var(--muted); font-size: 0.9rem; }
        .section {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .pill-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin-top: 0.75rem;
        }
        .pill {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.78rem;
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
            background: var(--surface-2);
            border: 1px solid var(--border);
            color: var(--text);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0.75rem;
            font-size: 0.88rem;
        }
        th, td {
            text-align: left;
            padding: 0.6rem 0.75rem;
            border-bottom: 1px solid var(--border);
            vertical-align: top;
        }
        th { color: var(--muted); font-weight: 600; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.03em; }
        code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            background: var(--surface-2);
            padding: 0.15rem 0.4rem;
            border-radius: 5px;
            font-size: 0.82rem;
            color: #bae6fd;
        }
        .method {
            display: inline-block;
            min-width: 48px;
            text-align: center;
            font-weight: 700;
            font-size: 0.72rem;
            padding: 0.15rem 0.4rem;
            border-radius: 4px;
            font-family: ui-monospace, monospace;
        }
        .get { background: rgba(34, 197, 94, 0.16); color: #86efac; }
        .post { background: rgba(56, 189, 248, 0.16); color: #7dd3fc; }
        footer {
            text-align: center;
            color: var(--muted);
            font-size: 0.84rem;
            margin-top: 2rem;
        }
    </style>
</head>
<body>
<div class="container">
    <header>
        <span class="badge">Laravel 13 &middot; PHP 8.3 &middot; MySQL 8 &middot; Sanctum</span>
        <h1>Freelance Marketplace &mdash; Escrow &amp; Ledger Core</h1>
        <p class="lead">
            Money-handling backend for jobs, proposals, contracts, 1&ndash;10 milestone workflows,
            simulated async payment webhooks, dispute resolution, and an immutable
            <strong>double-entry SAR escrow ledger</strong> stored in integer halalas.
        </p>
        <div class="actions">
            <a class="btn btn-primary" href="{{ $postmanCollectionUrl }}" target="_blank" rel="noopener noreferrer">
                Download Postman Collection (Google Drive) &rarr;
            </a>
            <a class="btn btn-secondary" href="{{ url('/api/health') }}">
                Check Live API Health (<code>/api/health</code>)
            </a>
        </div>
    </header>

    <section class="grid">
        <div class="card">
            <h2>Double-Entry Escrow Ledger</h2>
            <p>
                Every funding, release (minus 10% platform fee), refund, and dispute split creates an immutable
                <code>ledger_transactions</code> record whose entries strictly sum to <code>0</code>. Balances are
                derived via <code>SUM(amount_halalas)</code>.
            </p>
        </div>
        <div class="card">
            <h2>Integer Halalas Precision</h2>
            <p>
                Zero floating-point arithmetic. All amounts are stored in <code>BIGINT</code> halalas
                (<code>1 SAR = 100 halalas</code>) with deterministic half-up basis-point rounding.
            </p>
        </div>
        <div class="card">
            <h2>Concurrency &amp; Idempotency</h2>
            <p>
                Pessimistic MySQL InnoDB row locks (<code>SELECT ... FOR UPDATE</code>) prevent approve-vs-dispute
                races. Supports <code>Idempotency-Key</code> headers and deduplicates retried/out-of-order webhooks.
            </p>
        </div>
        <div class="card">
            <h2>Layered Architecture</h2>
            <p>
                Clean separation across Controllers, FormRequests, Policies, Domain Services,
                Repositories, Eloquent Models, and API Resources, with factories and seeders per table.
            </p>
        </div>
    </section>

    <section class="section">
        <h2>Milestone State Machine &amp; Audit Trail</h2>
        <p class="muted">
            Every state change enforces strict allowed transitions (returning <code>409 Conflict</code> on illegal hops)
            and writes an immutable row in <code>milestone_audits</code>.
        </p>
        <div class="pill-row">
            <span class="pill">pending</span>
            <span class="pill">funding</span>
            <span class="pill">funded</span>
            <span class="pill">submitted</span>
            <span class="pill">approved</span>
            <span class="pill">released</span>
            <span class="pill">disputed</span>
            <span class="pill">refunded</span>
            <span class="pill">split</span>
        </div>
    </section>

    <section class="section">
        <h2>Seeded Test Accounts &amp; Bearer Tokens</h2>
        <p class="muted">Pass <code>Authorization: Bearer &lt;token&gt;</code> and <code>Accept: application/json</code> when testing with the Postman collection.</p>
        <table>
            <thead>
                <tr>
                    <th>Role</th>
                    <th>User</th>
                    <th>Email</th>
                    <th>Bearer Token</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Client</td>
                    <td>Amina Client</td>
                    <td><code>client@amiaksa.test</code></td>
                    <td><code>client-demo-token</code></td>
                </tr>
                <tr>
                    <td>Freelancer</td>
                    <td>Tariq Freelancer</td>
                    <td><code>freelancer@amiaksa.test</code></td>
                    <td><code>freelancer-demo-token</code></td>
                </tr>
                <tr>
                    <td>Admin</td>
                    <td>Nora Admin</td>
                    <td><code>admin@amiaksa.test</code></td>
                    <td><code>admin-demo-token</code></td>
                </tr>
            </tbody>
        </table>
    </section>

    <section class="section">
        <h2>API Endpoints Overview (21 Routes)</h2>
        <table>
            <thead>
                <tr>
                    <th>Method</th>
                    <th>Endpoint</th>
                    <th>Access</th>
                    <th>Purpose</th>
                </tr>
            </thead>
            <tbody>
                <tr><td><span class="method get">GET</span></td><td><code>/api/health</code></td><td>Public</td><td>Application &amp; MySQL health check</td></tr>
                <tr><td><span class="method post">POST</span></td><td><code>/api/webhooks/payments</code></td><td>HMAC Signature</td><td>Async gateway callback (<code>succeeded</code> / <code>failed</code>)</td></tr>
                <tr><td><span class="method get">GET</span></td><td><code>/api/me</code> &middot; <code>/api/wallet</code></td><td>Authenticated</td><td>Current user profile &amp; derived ledger balance</td></tr>
                <tr><td><span class="method get">GET</span></td><td><code>/api/jobs</code> &middot; <code>/api/jobs/{job}</code></td><td>Authenticated</td><td>List open jobs &amp; inspect job details</td></tr>
                <tr><td><span class="method post">POST</span></td><td><code>/api/jobs</code></td><td>Client</td><td>Create a new job posting</td></tr>
                <tr><td><span class="method post">POST</span></td><td><code>/api/jobs/{job}/proposals</code></td><td>Freelancer</td><td>Submit proposal on open job</td></tr>
                <tr><td><span class="method post">POST</span></td><td><code>/api/proposals/{proposal}/accept</code></td><td>Job Client</td><td>Accept proposal, reject others &amp; create 1&ndash;10 milestones</td></tr>
                <tr><td><span class="method get">GET</span></td><td><code>/api/contracts</code> &middot; <code>/api/contracts/{contract}</code></td><td>Party / Admin</td><td>List &amp; view contracts with milestones</td></tr>
                <tr><td><span class="method post">POST</span></td><td><code>/api/milestones/{milestone}/fund</code></td><td>Contract Client</td><td>Initiate escrow payment (<code>Idempotency-Key</code>)</td></tr>
                <tr><td><span class="method post">POST</span></td><td><code>/api/milestones/{milestone}/submit</code></td><td>Contract Freelancer</td><td>Submit deliverable notes</td></tr>
                <tr><td><span class="method post">POST</span></td><td><code>/api/milestones/{milestone}/request-changes</code></td><td>Contract Client</td><td>Return milestone from <code>submitted</code> to <code>funded</code></td></tr>
                <tr><td><span class="method post">POST</span></td><td><code>/api/milestones/{milestone}/approve</code></td><td>Contract Client</td><td>Approve &amp; release escrow minus 10% fee (<code>Idempotency-Key</code>)</td></tr>
                <tr><td><span class="method post">POST</span></td><td><code>/api/milestones/{milestone}/dispute</code></td><td>Contract Party</td><td>Open dispute on <code>funded</code> or <code>submitted</code> milestone</td></tr>
                <tr><td><span class="method get">GET</span></td><td><code>/api/milestones/{milestone}/audits</code></td><td>Party / Admin</td><td>View immutable milestone state history</td></tr>
                <tr><td><span class="method get">GET</span></td><td><code>/api/disputes</code> &middot; <code>/api/disputes/{dispute}</code></td><td>Admin / Party</td><td>List &amp; inspect disputes</td></tr>
                <tr><td><span class="method post">POST</span></td><td><code>/api/disputes/{dispute}/resolve</code></td><td>Admin</td><td>Resolve dispute: <code>release</code>, <code>refund</code>, or <code>split</code> (<code>Idempotency-Key</code>)</td></tr>
            </tbody>
        </table>
    </section>

    <footer>
        Postman Collection:
        <a href="{{ $postmanCollectionUrl }}" target="_blank" rel="noopener noreferrer" style="color: var(--accent);">
            Open Google Drive Folder
        </a>
    </footer>
</div>
</body>
</html>
