<?php require __DIR__ . '/_docs-common.php'; ?>
<section class="ag-docs-page">
    <div class="ag-docs-eyebrow">Developer Guide / Error Codes</div>
    <h1>Error Codes</h1>
    <p class="ag-docs-lead">Interpret transport, authentication, authorization, validation, conflict and server failures consistently.</p>

    <div class="ag-docs-table-wrap">
        <table class="ag-docs-table">
            <thead><tr><th>Status</th><th>Meaning</th><th>Typical action</th></tr></thead>
            <tbody>
                <tr><td>200 OK</td><td>Request succeeded.</td><td>Read the response body.</td></tr>
                <tr><td>201 Created</td><td>Resource created.</td><td>Use returned identifiers or links.</td></tr>
                <tr><td>400 Bad Request</td><td>Malformed or unacceptable request.</td><td>Review request syntax and parameters.</td></tr>
                <tr><td>401 Unauthorized</td><td>Authentication missing, invalid or expired.</td><td>Authenticate again or correct credentials.</td></tr>
                <tr><td>403 Forbidden</td><td>Authenticated but not authorized.</td><td>Check module, context and permission.</td></tr>
                <tr><td>404 Not Found</td><td>Route or resource not found.</td><td>Verify URL and identifier.</td></tr>
                <tr><td>409 Conflict</td><td>Request conflicts with current state.</td><td>Refresh state and resolve the conflict.</td></tr>
                <tr><td>422 Unprocessable Entity</td><td>Validation or business validation failed.</td><td>Correct the supplied data.</td></tr>
                <tr><td>429 Too Many Requests</td><td>A request limit was exceeded.</td><td>Back off and retry appropriately.</td></tr>
                <tr><td>500 Internal Server Error</td><td>Unexpected server-side failure.</td><td>Capture context without secrets and investigate.</td></tr>
            </tbody>
        </table>
    </div>

    <h2>Common error envelope</h2>
    <pre class="ag-docs-code">{
  "success": false,
  "message": "Validation failed.",
  "data": []
}</pre>
    <p>Individual APIs can return additional fields or different applicable status codes. Their endpoint-specific Responses and Errors tabs remain authoritative.</p>

</section>
