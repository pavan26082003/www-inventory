<?php require __DIR__ . '/_docs-common.php'; ?>
<section class="ag-docs-page">
    <div class="ag-docs-eyebrow">Getting Started / Authentication</div>
    <h1>Authentication & authorization</h1>
    <p class="ag-docs-lead">Understand how E-Factor identifies callers, establishes business context, and decides whether an API operation is permitted.</p>

    <div class="ag-docs-grid">
        <div class="ag-docs-card"><h3>Authentication</h3><p>Answers: <b>Who is making this request?</b></p></div>
        <div class="ag-docs-card"><h3>Authorization</h3><p>Answers: <b>What is this identity allowed to do?</b></p></div>
    </div>

    <h2>Supported authentication patterns</h2>
    <ul>
        <li>Current authenticated E-Factor session.</li>
        <li>API key where the specific target API explicitly supports it.</li>
        <li>Other integration credentials only where an endpoint documents them.</li>
    </ul>

    <h2>Business context</h2>
    <p>Protected APIs can validate context such as user, company, brand, branch, module and role/permission. Supplying an ID in a request never proves that the caller owns or may access that resource.</p>

    <h2>401 vs 403</h2>
    <div class="ag-docs-table-wrap">
        <table class="ag-docs-table">
            <thead><tr><th>Status</th><th>Meaning</th></tr></thead>
            <tbody>
                <tr><td><b>401 Unauthorized</b></td><td>Authentication is missing, invalid or expired.</td></tr>
                <tr><td><b>403 Forbidden</b></td><td>The identity is known, but the requested module, context, permission or operation is not allowed.</td></tr>
            </tbody>
        </table>
    </div>

    <h2>Developer Portal tester</h2>
    <p>In Development, the tester can use the current authenticated E-Factor session server-side where configured. Authentication secrets and session cookies should not be exposed as editable documentation fields.</p>

    <h2>Security rules</h2>
    <ul>
        <li>Never expose API keys, passwords, bearer tokens or session cookies in public frontend source code.</li>
        <li>Do not log raw Authorization headers, cookies, passwords or API keys.</li>
        <li>Use HTTPS in deployed environments.</li>
        <li>Apply least privilege and rotate integration credentials where supported.</li>
    </ul>

    <div class="ag-docs-next">
        <a href="<?= ag_docs_esc(ag_docs_url('error-codes')) ?>">Next: Error Codes →</a>
    </div>
</section>
