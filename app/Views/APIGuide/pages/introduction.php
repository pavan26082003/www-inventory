<?php require __DIR__ . '/_docs-common.php'; ?>
<section class="ag-docs-page">
    <div class="ag-docs-eyebrow">Getting Started / Introduction</div>
    <h1>E-Factor Developer Portal</h1>
    <p class="ag-docs-lead">The central documentation and integration workspace for E-Factor APIs. Discover available APIs, understand their contracts, review responses, and test supported endpoints without bypassing the authorization enforced by the underlying business modules.</p>

    <div class="ag-docs-grid">
        <div class="ag-docs-card"><h3>Discover APIs</h3><p>Browse platform and ERP API documentation that is visible to your account and subscriptions.</p></div>
        <div class="ag-docs-card"><h3>Understand contracts</h3><p>Review methods, paths, parameters, responses, errors, and authentication requirements.</p></div>
        <div class="ag-docs-card"><h3>Test safely</h3><p>Use the Interactive API Tester safely. The Users module provides an isolated CRUD demo, while ERP/business API requests are documentation previews only and never reach real project endpoints.</p></div>
        <div class="ag-docs-card"><h3>Integrate faster</h3><p>Use cURL, PHP, JavaScript, Python, and Node.js snippets as implementation references.</p></div>
    </div>

    <h2>API structure</h2>
    <pre class="ag-docs-code">/api/v1/{module}/{resource}

Sample:
GET /api/v1/inventory/items</pre>
    <p>The path is versioned and resource-oriented: <span class="ag-docs-inline">/api</span> is the API namespace, <span class="ag-docs-inline">/v1</span> is the version, <span class="ag-docs-inline">/inventory</span> is the module, and <span class="ag-docs-inline">/items</span> is the resource.</p>

    <h2>HTTP methods</h2>
    <div class="ag-docs-table-wrap">
        <table class="ag-docs-table">
            <thead><tr><th>Method</th><th>Typical purpose</th></tr></thead>
            <tbody>
                <tr><td><b>GET</b></td><td>Read data.</td></tr>
                <tr><td><b>POST</b></td><td>Create data or perform an action.</td></tr>
                <tr><td><b>PUT</b></td><td>Replace or update a resource where implemented.</td></tr>
                <tr><td><b>PATCH</b></td><td>Partially update a resource where implemented.</td></tr>
                <tr><td><b>DELETE</b></td><td>Delete or deactivate a resource where implemented.</td></tr>
            </tbody>
        </table>
    </div>

    <h2>Common response envelope</h2>
    <pre class="ag-docs-code">{
  "success": true,
  "message": "Operation completed.",
  "data": {}
}</pre>
    <p>Individual endpoint documentation is authoritative for the exact response structure.</p>

    <h2>Authentication, authorization and context</h2>
    <p>Authentication identifies the caller. Authorization determines what that caller may do. E-Factor business APIs can also validate company, brand, branch, module and permission context. Seeing documentation for an endpoint does not automatically authorize execution.</p>

    <h2>Catalogue visibility</h2>
    <p>Every non-archived API catalogue entry is treated as documented and can be shown when its module is visible to the current user.</p>
    <p>Archived catalogue records are kept for administration/history but are hidden from the normal API Reference.</p>

    <div class="ag-docs-callout"><strong>Backend authority</strong>The Developer Portal documents and tests APIs. It does not override business-module authentication, access control, data scope or validation.</div>

    <div class="ag-docs-next">
        <a href="<?= ag_docs_esc(ag_docs_url('quick-start')) ?>">Next: Quick Start →</a>
        <a href="<?= ag_docs_esc(ag_docs_url('authentication')) ?>">Authentication</a>
    </div>
</section>
