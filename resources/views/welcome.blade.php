<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Amiaksa &mdash; Freelance Marketplace Escrow &amp; Ledger Core</title>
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
            --radius-lg: 16px;
            --radius-md: 12px;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: radial-gradient(circle at top right, #172554 0%, var(--bg) 55%);
            color: var(--text);
            line-height: 1.6;
            padding: clamp(0.85rem, 2.5vw, 2rem) clamp(0.75rem, 2.5vw, 1.25rem) 3.5rem;
            min-height: 100vh;
            overflow-x: hidden;
        }
        .container {
            width: 100%;
            max-width: 1080px;
            margin: 0 auto;
        }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.7rem;
            border-radius: 999px;
            font-size: clamp(0.68rem, 1.5vw, 0.75rem);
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
            border-radius: var(--radius-lg);
            padding: clamp(1.2rem, 3.5vw, 2.25rem);
            margin-bottom: clamp(1rem, 2.5vw, 1.5rem);
        }
        h1 {
            font-size: clamp(1.45rem, 3.5vw, 2.35rem);
            line-height: 1.2;
            margin: 0.8rem 0 0.65rem;
            letter-spacing: -0.015em;
        }
        .lead {
            color: var(--muted);
            font-size: clamp(0.92rem, 1.8vw, 1.03rem);
            max-width: 760px;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1.35rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.75rem 1.2rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.92rem;
            text-decoration: none;
            text-align: center;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .btn:hover { transform: translateY(-1px); opacity: 0.94; }
        .btn:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        .btn-primary { background: var(--accent); color: #061224; }
        .btn-secondary {
            background: var(--surface-2);
            color: var(--text);
            border: 1px solid var(--border);
        }
        .grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
            margin-bottom: clamp(1rem, 2.5vw, 1.5rem);
        }
        .card, .section {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: clamp(1rem, 2.5vw, 1.5rem);
        }
        .section { margin-bottom: clamp(1rem, 2.5vw, 1.5rem); }
        .card h2, .section h2 {
            font-size: clamp(1rem, 2vw, 1.1rem);
            margin-bottom: 0.5rem;
            color: #ffffff;
        }
        .card p, .muted {
            color: var(--muted);
            font-size: 0.9rem;
        }
        .pill-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin-top: 0.85rem;
        }
        .pill {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.78rem;
            padding: 0.28rem 0.62rem;
            border-radius: 6px;
            background: var(--surface-2);
            border: 1px solid var(--border);
            color: var(--text);
        }
        code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            background: var(--surface-2);
            padding: 0.15rem 0.4rem;
            border-radius: 5px;
            font-size: 0.82rem;
            color: #bae6fd;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .table-wrap {
            width: 100%;
            overflow-x: auto;
            margin-top: 0.85rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
        }
        th, td {
            text-align: left;
            padding: 0.65rem 0.75rem;
            border-bottom: 1px solid var(--border);
            vertical-align: top;
        }
        th {
            color: var(--muted);
            font-weight: 600;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }
        .method {
            display: inline-block;
            min-width: 48px;
            text-align: center;
            font-weight: 700;
            font-size: 0.72rem;
            padding: 0.18rem 0.45rem;
            border-radius: 4px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }
        .get { background: rgba(34, 197, 94, 0.16); color: #86efac; }
        .post { background: rgba(56, 189, 248, 0.16); color: #7dd3fc; }
        footer {
            text-align: center;
            color: var(--muted);
            font-size: 0.85rem;
            margin-top: 1.75rem;
            padding: 0 0.5rem;
        }
        footer a {
            color: var(--accent);
            font-weight: 600;
            text-decoration: none;
        }
        footer a:hover { text-decoration: underline; }

        @media (min-width: 640px) {
            .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (min-width: 1024px) {
            .grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }
        @media (max-width: 639px) {
            .actions { flex-direction: column; }
            .btn { width: 100%; }
            .table-wrap { overflow-x: visible; }
            table, thead, tbody, tr, td { display: block; width: 100%; }
            thead { display: none; }
            tr {
                background: var(--surface-2);
                border: 1px solid var(--border);
                border-radius: 10px;
                padding: 0.65rem 0.85rem;
                margin-bottom: 0.75rem;
            }
            tr:last-child { margin-bottom: 0; }
            td {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 0.75rem;
                padding: 0.35rem 0;
                border-bottom: 1px solid rgba(38, 50, 91, 0.55);
                text-align: right;
            }
            td:last-child { border-bottom: none; }
            td::before {
                content: attr(data-label);
                color: var(--muted);
                font-size: 0.74rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.03em;
                text-align: left;
                flex-shrink: 0;
                padding-top: 0.1rem;
            }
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

    <section class="grid" aria-label="Core architecture highlights">
        <div class="card">
            <h2>Double-Entry Ledger</h2>
            <p>
                Every funding, release (minus 10% fee), refund, and dispute split creates an immutable
                <code>ledger_transactions</code> record whose entries strictly sum to <code>0</code>. Balances are
                derived via <code>SUM(amount_halalas)</code>.
            </p>
        </div>
        <div class="card">
            <h2>Halalas Precision</h2>
            <p>
                Zero floating-point arithmetic. All amounts use <code>BIGINT</code> halalas
                (<code>1 SAR = 100 halalas</code>) with deterministic half-up basis-point rounding.
            </p>
        </div>
        <div class="card">
            <h2>Locking &amp; Idempotency</h2>
            <p>
                Pessimistic InnoDB row locks (<code>SELECT ... FOR UPDATE</code>) prevent approve-vs-dispute
                races. Supports <code>Idempotency-Key</code> and deduplicates retried webhooks.
            </p>
        </div>
        <div class="card">
            <h2>Layered Architecture</h2>
            <p>
                Separated across Controllers, FormRequests, Policies, Domain Services,
                Repositories, Models, and API Resources, with factories and seeders per table.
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
        <div class="table-wrap">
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
                        <td data-label="Role">Client</td>
                        <td data-label="User">Amina Client</td>
                        <td data-label="Email"><code>client@amiaksa.test</code></td>
                        <td data-label="Token"><code>client-demo-token</code></td>
                    </tr>
                    <tr>
                        <td data-label="Role">Freelancer</td>
                        <td data-label="User">Tariq Freelancer</td>
                        <td data-label="Email"><code>freelancer@amiaksa.test</code></td>
                        <td data-label="Token"><code>freelancer-demo-token</code></td>
                    </tr>
                    <tr>
                        <td data-label="Role">Admin</td>
                        <td data-label="User">Nora Admin</td>
                        <td data-label="Email"><code>admin@amiaksa.test</code></td>
                        <td data-label="Token"><code>admin-demo-token</code></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="section">
        <h2>API Endpoints Overview (21 Routes)</h2>
        <div class="table-wrap">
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
                    <tr><td data-label="Method"><span class="method get">GET</span></td><td data-label="Endpoint"><code>/api/health</code></td><td data-label="Access">Public</td><td data-label="Purpose">Application &amp; MySQL health check</td></tr>
                    <tr><td data-label="Method"><span class="method post">POST</span></td><td data-label="Endpoint"><code>/api/webhooks/payments</code></td><td data-label="Access">HMAC Signature</td><td data-label="Purpose">Async gateway callback (<code>succeeded</code> / <code>failed</code>)</td></tr>
                    <tr><td data-label="Method"><span class="method get">GET</span></td><td data-label="Endpoint"><code>/api/me</code> &middot; <code>/api/wallet</code></td><td data-label="Access">Authenticated</td><td data-label="Purpose">Current user profile &amp; derived ledger balance</td></tr>
                    <tr><td data-label="Method"><span class="method get">GET</span></td><td data-label="Endpoint"><code>/api/jobs</code> &middot; <code>/api/jobs/{job}</code></td><td data-label="Access">Authenticated</td><td data-label="Purpose">List open jobs &amp; inspect job details</td></tr>
                    <tr><td data-label="Method"><span class="method post">POST</span></td><td data-label="Endpoint"><code>/api/jobs</code></td><td data-label="Access">Client</td><td data-label="Purpose">Create a new job posting</td></tr>
                    <tr><td data-label="Method"><span class="method post">POST</span></td><td data-label="Endpoint"><code>/api/jobs/{job}/proposals</code></td><td data-label="Access">Freelancer</td><td data-label="Purpose">Submit proposal on open job</td></tr>
                    <tr><td data-label="Method"><span class="method post">POST</span></td><td data-label="Endpoint"><code>/api/proposals/{proposal}/accept</code></td><td data-label="Access">Job Client</td><td data-label="Purpose">Accept proposal, reject others &amp; create 1&ndash;10 milestones</td></tr>
                    <tr><td data-label="Method"><span class="method get">GET</span></td><td data-label="Endpoint"><code>/api/contracts</code> &middot; <code>/api/contracts/{contract}</code></td><td data-label="Access">Party / Admin</td><td data-label="Purpose">List &amp; view contracts with milestones</td></tr>
                    <tr><td data-label="Method"><span class="method post">POST</span></td><td data-label="Endpoint"><code>/api/milestones/{milestone}/fund</code></td><td data-label="Access">Contract Client</td><td data-label="Purpose">Initiate escrow payment (<code>Idempotency-Key</code>)</td></tr>
                    <tr><td data-label="Method"><span class="method post">POST</span></td><td data-label="Endpoint"><code>/api/milestones/{milestone}/submit</code></td><td data-label="Access">Contract Freelancer</td><td data-label="Purpose">Submit deliverable notes</td></tr>
                    <tr><td data-label="Method"><span class="method post">POST</span></td><td data-label="Endpoint"><code>/api/milestones/{milestone}/request-changes</code></td><td data-label="Access">Contract Client</td><td data-label="Purpose">Return milestone from <code>submitted</code> to <code>funded</code></td></tr>
                    <tr><td data-label="Method"><span class="method post">POST</span></td><td data-label="Endpoint"><code>/api/milestones/{milestone}/approve</code></td><td data-label="Access">Contract Client</td><td data-label="Purpose">Approve &amp; release escrow minus 10% fee (<code>Idempotency-Key</code>)</td></tr>
                    <tr><td data-label="Method"><span class="method post">POST</span></td><td data-label="Endpoint"><code>/api/milestones/{milestone}/dispute</code></td><td data-label="Access">Contract Party</td><td data-label="Purpose">Open dispute on <code>funded</code> or <code>submitted</code> milestone</td></tr>
                    <tr><td data-label="Method"><span class="method get">GET</span></td><td data-label="Endpoint"><code>/api/milestones/{milestone}/audits</code></td><td data-label="Access">Party / Admin</td><td data-label="Purpose">View immutable milestone state history</td></tr>
                    <tr><td data-label="Method"><span class="method get">GET</span></td><td data-label="Endpoint"><code>/api/disputes</code> &middot; <code>/api/disputes/{dispute}</code></td><td data-label="Access">Admin / Party</td><td data-label="Purpose">List &amp; inspect disputes</td></tr>
                    <tr><td data-label="Method"><span class="method post">POST</span></td><td data-label="Endpoint"><code>/api/disputes/{dispute}/resolve</code></td><td data-label="Access">Admin</td><td data-label="Purpose">Resolve dispute: <code>release</code>, <code>refund</code>, or <code>split</code> (<code>Idempotency-Key</code>)</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <footer>
        Postman Collection:
        <a href="{{ $postmanCollectionUrl }}" target="_blank" rel="noopener noreferrer">
            Open Google Drive Folder
        </a>
    </footer>
</div>
</body>
</html>
