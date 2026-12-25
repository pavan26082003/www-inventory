<?php require __DIR__ . '/_docs-common.php'; ?>
<section class="ag-docs-page">
    <div class="ag-docs-eyebrow">Getting Started / Quick Start</div>
    <h1>Make your first API request</h1>
    <p class="ag-docs-lead">Follow the standard E-Factor workflow from sign-in to a successful JSON response.</p>

    <div class="ag-docs-flow">
        <span class="ag-docs-step">1. Sign in</span><span class="ag-docs-arrow">→</span>
        <span class="ag-docs-step">2. Select API</span><span class="ag-docs-arrow">→</span>
        <span class="ag-docs-step">3. Add parameters</span><span class="ag-docs-arrow">→</span>
        <span class="ag-docs-step">4. Send request</span><span class="ag-docs-arrow">→</span>
        <span class="ag-docs-step">5. Read response</span>
    </div>

    <h2>1. Sign in to E-Factor</h2>
    <p>Your authenticated identity and business context determine the documentation and APIs available to you, including company/brand, branch, module access and permissions.</p>

    <h2>2. Select an API</h2>
    <pre class="ag-docs-code">Inventory → Items → List Items

GET /api/v1/inventory/items</pre>
    <p>Each endpoint page should show its method, path, authentication requirement, parameters, responses, errors, code snippets and the tester when applicable.</p>

    <h2>3. Supply parameters</h2>
    <h3>Path parameter</h3>
    <pre class="ag-docs-code">GET /api/v1/inventory/items/{itemId}

itemId = 25

Final request:
GET /api/v1/inventory/items/25</pre>

    <h3>Query parameters</h3>
    <pre class="ag-docs-code">GET /api/v1/inventory/items?page=1&amp;limit=50</pre>

    <h3>JSON request body</h3>
    <pre class="ag-docs-code">{
  "item_id": 25,
  "quantity": 10
}</pre>

    <h2>4. Use the Interactive API Tester</h2>
    <p>API Guide tester is isolated from real projects. Users provides a five-operation CRUD demo in the API Guide session; ERP/business APIs are validated and previewed from documentation only.</p>
    <div class="ag-docs-flow">
        <span class="ag-docs-step">Select environment</span><span class="ag-docs-arrow">→</span>
        <span class="ag-docs-step">Review endpoint</span><span class="ag-docs-arrow">→</span>
        <span class="ag-docs-step">Enter inputs</span><span class="ag-docs-arrow">→</span>
        <span class="ag-docs-step">Send Request</span>
    </div>

    <h2>5. Read the response</h2>
    <pre class="ag-docs-code">{
  "success": true,
  "message": "Items loaded.",
  "data": {
    "items": []
  }
}</pre>

    <h2>First cURL request</h2>
    <pre class="ag-docs-code">curl -X GET \
  "https://efactor.tech/api/v1/inventory/items" \
  -H "Accept: application/json"</pre>

    <div class="ag-docs-callout"><strong>Write-operation safety</strong>POST, PUT, PATCH and DELETE requests can modify real business data. Confirm the endpoint, environment, payload, permission and business impact before executing them.</div>

    <div class="ag-docs-next">
        <a href="<?= ag_docs_esc(ag_docs_url('authentication')) ?>">Next: Authentication →</a>
        
    </div>
</section>
