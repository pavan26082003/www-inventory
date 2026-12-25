<?php
$endpoint = isset($selectedEndpoint) && is_array($selectedEndpoint)
    ? $selectedEndpoint
    : array();

if (!empty($catalogRedirectUrl) && empty($endpoint['id'])) {
    ?>
    <div data-ag-catalog-redirect data-url="<?= esc((string) $catalogRedirectUrl, 'attr') ?>">
        <div class="ag-note" data-ag-catalog-status>Loading documentation…</div>
    </div>
    <?php
    return;
}

if (!empty($catalogContentUrl) && empty($endpoint['id'])) {
    ?>
    <div data-ag-catalog-content data-url="<?= esc((string) $catalogContentUrl, 'attr') ?>">
        <div class="ag-note" data-ag-catalog-status>Loading documentation…</div>
    </div>
    <?php
    return;
}

$module = isset($selectedModule) && is_array($selectedModule)
    ? $selectedModule
    : array();

$method = strtoupper((string) ($endpoint['http_method'] ?? 'GET'));
$path = (string) ($endpoint['path'] ?? '/api/v1/...');
$moduleSlug = strtolower(trim((string) ($endpoint['module_slug'] ?? $module['slug'] ?? '')));
$endpointSlug = strtolower(trim((string) ($endpoint['slug'] ?? '')));
$isUsersDemo = ($moduleSlug === 'users');
$isWriteMethod = in_array($method, array('POST', 'PUT', 'PATCH'), true);

$parameters = isset($endpoint['parameters']) && is_array($endpoint['parameters'])
    ? $endpoint['parameters']
    : array();

$responses = isset($endpoint['responses']) && is_array($endpoint['responses'])
    ? $endpoint['responses']
    : array();

/*
 * Never expose permanent credential/header fields in the documentation tester.
 * The tester is API-Guide-local and never calls real project endpoints.
 */
$blockedHeaders = array(
    'authorization',
    'proxy-authorization',
    'cookie',
    'set-cookie',
    'host',
    'content-length',
    'connection',
    'transfer-encoding',
    'x-module-api-key',
    'x-erp-api-key',
    'x-api-key',
);

$testerParameters = array();
foreach ($parameters as $parameter) {
    if (!is_array($parameter)) {
        continue;
    }

    $location = strtolower(trim((string) ($parameter['location'] ?? 'query')));
    $name = strtolower(trim((string) ($parameter['name'] ?? '')));

    $webhookAuthHeader = (int) ($endpoint['id'] ?? 0) === 220 && $name === 'authorization';
    if ($location === 'header' && in_array($name, $blockedHeaders, true) && !$webhookAuthHeader) {
        continue;
    }

    $testerParameters[] = $parameter;
}

/*
 * Some imported catalogue rows expose path placeholders even when a separate
 * ag_parameters row was not created. Add UI-only demo metadata for those path
 * placeholders so the documentation simulator can resolve a safe demo path.
 * Nothing here is written back to api_guide_db.
 */
$pathParameterNames = array();
if (preg_match_all('/\{([^}]+)\}/', $path, $pathMatches)) {
    $pathParameterNames = isset($pathMatches[1]) && is_array($pathMatches[1])
        ? $pathMatches[1]
        : array();
}

foreach ($pathParameterNames as $pathParameterName) {
    $pathParameterName = trim((string) $pathParameterName);

    if ($pathParameterName === '') {
        continue;
    }

    $alreadyDefined = false;

    foreach ($testerParameters as $parameter) {
        if (
            strtolower(trim((string) ($parameter['location'] ?? ''))) === 'path'
            && strtolower(trim((string) ($parameter['name'] ?? '')))
                === strtolower($pathParameterName)
        ) {
            $alreadyDefined = true;
            break;
        }
    }

    if (!$alreadyDefined) {
        $looksNumericId = preg_match('/id$/i', $pathParameterName) === 1
            && stripos($pathParameterName, 'uuid') === false;

        $testerParameters[] = array(
            'name' => $pathParameterName,
            'location' => 'path',
            'data_type' => $looksNumericId ? 'integer' : 'string',
            'is_required' => 1,
            'description' => '',
        );
    }
}

/*
 * Upload fields are not stored as a separate location. The parameter
 * table only allows path, query, header, and body. These two rows are
 * page-local documentation and are not written to api_guide_db.
 */
$endpointId = (int) ($endpoint['id'] ?? 0);
$hrmsExampleId = ($moduleSlug === 'hrms')
    ? \App\Services\APIGuide\HrmsExamples::resolveCanonicalId($endpointId, $method, $path)
    : $endpointId;
$crmBatchOne = ($moduleSlug === 'crm' && \App\Services\APIGuide\CrmExamples::isGuidePage($endpointId));
$salesBatchOne = ($moduleSlug === 'sales' && \App\Services\APIGuide\SalesExamples::isGuidePage($endpointId));
$hrmsBatchOne = ($moduleSlug === 'hrms' && \App\Services\APIGuide\HrmsExamples::isGuidePage($hrmsExampleId));
$assetBatchOne = ($moduleSlug === 'asset-management' && \App\Services\APIGuide\AssetExamples::isGuidePage($endpointId));
$dmsBatchOne = ($moduleSlug === 'dms' && \App\Services\APIGuide\DmsExamples::isGuidePage($endpointId));
if ($moduleSlug === 'inventory' && ($endpointId === 28 || $endpointId === 31)) {
    $uploadName = $endpointId === 28 ? 'profile_photo' : 'company_logo';
    $uploadAlreadyListed = false;
    foreach ($testerParameters as $parameter) {
        if (strtolower(trim((string) ($parameter['name'] ?? ''))) === $uploadName) {
            $uploadAlreadyListed = true;
            break;
        }
    }
    if (!$uploadAlreadyListed) {
        $testerParameters[] = array(
            'name' => $uploadName,
            'location' => 'body',
            'data_type' => 'file',
            'is_required' => 1,
            'description' => $endpointId === 28
                ? 'Profile photo file. Allowed: jpg, jpeg, png, webp. Maximum 3 MB.'
                : 'Company logo file. Allowed: jpg, jpeg, png, webp, svg. Maximum 3 MB.',
            'example_value' => '',
            'default_value' => '',
        );
    }
}

/*
 * Keep the five Users CRUD demo operations understandable even when older
 * catalogue seeds do not contain complete parameter metadata.
 */
if ($isUsersDemo && strpos($path, '{id}') !== false) {
    $hasId = false;
    foreach ($testerParameters as $parameter) {
        if (
            strtolower((string) ($parameter['location'] ?? '')) === 'path'
            && strtolower((string) ($parameter['name'] ?? '')) === 'id'
        ) {
            $hasId = true;
            break;
        }
    }

    if (!$hasId) {
        $testerParameters[] = array(
            'name' => 'id',
            'location' => 'path',
            'data_type' => 'integer',
            'is_required' => 1,
            'description' => 'User ID.',
            'example_value' => '101',
            'default_value' => '101',
        );
    }
}

if ($isUsersDemo && $endpointSlug === 'create-user') {
    $testerParameters[] = array(
        'name' => 'name',
        'location' => 'body',
        'data_type' => 'string',
        'is_required' => 1,
        'description' => 'User display name.',
        'example_value' => 'Arjun Mehta',
    );
    $testerParameters[] = array(
        'name' => 'email',
        'location' => 'body',
        'data_type' => 'string',
        'is_required' => 0,
        'description' => 'Email address.',
        'example_value' => 'arjun.mehta@example.com',
    );
    $testerParameters[] = array(
        'name' => 'role',
        'location' => 'body',
        'data_type' => 'string',
        'is_required' => 0,
        'description' => 'Role: customer, developer or admin.',
        'example_value' => 'customer',
    );
} elseif ($isUsersDemo && $endpointSlug === 'update-user') {
    $testerParameters[] = array(
        'name' => 'name',
        'location' => 'body',
        'data_type' => 'string',
        'is_required' => 0,
        'description' => 'Updated user name.',
        'example_value' => 'Arjun Mehta',
    );
    $testerParameters[] = array(
        'name' => 'email',
        'location' => 'body',
        'data_type' => 'string',
        'is_required' => 0,
        'description' => 'Updated email address.',
        'example_value' => 'arjun.mehta@example.com',
    );
    $testerParameters[] = array(
        'name' => 'role',
        'location' => 'body',
        'data_type' => 'string',
        'is_required' => 0,
        'description' => 'Updated role.',
        'example_value' => 'developer',
    );
}

/* Avoid duplicate synthetic/body rows when the catalogue already contains them. */
$deduped = array();
$seen = array();

foreach ($testerParameters as $parameter) {
    $key = strtolower(trim((string) ($parameter['location'] ?? 'query'))) . ':'
        . strtolower(trim((string) ($parameter['name'] ?? '')));

    if ($key === ':' || isset($seen[$key])) {
        continue;
    }

    $seen[$key] = true;
    $deduped[] = $parameter;
}

$testerParameters = $deduped;

/*
 * Generate realistic but synthetic values from catalogue metadata.
 * These values exist only while rendering/testing this API Guide page.
 */
$demoObjectForModule = function () use ($moduleSlug, $endpointSlug) {
    if ($moduleSlug === 'crm') {
        if ($endpointSlug === 'post-leads') {
            return array(
                'name' => 'Aarav Mehta',
                'company' => 'Karat Infinity Pvt Ltd',
                'email' => 'aarav.mehta@example.com',
                'phone' => '+91 98765 43210',
                'source' => 'website',
                'industry' => 'Technology',
            );
        }

        if ($endpointSlug === 'post-leads-leadid-qualify') {
            return array(
                'budget' => true,
                'authority' => true,
                'need' => true,
                'timeline' => true,
                'fit' => true,
                'engagement' => true,
                'notes' => 'Qualification criteria completed',
            );
        }

        if ($endpointSlug === 'post-leads-leadid-create-opportunity') {
            return array(
                'name' => 'Enterprise CRM Expansion',
                'amount' => 125000,
                'currency' => 'INR',
                'stage' => 'qualification',
                'source' => 'website',
            );
        }

        if ($endpointSlug === 'post-leads-leadid-status') {
            return array(
                'status' => 'Nurture',
                'reason' => 'Follow-up scheduled',
            );
        }

        return array(
            'name' => 'Aarav Mehta',
            'company' => 'Karat Infinity Pvt Ltd',
            'status' => 'active',
        );
    }

    if ($moduleSlug === 'hrms') {
        return array(
            'employee_id' => 2001,
            'employee_code' => 'EMP-2001',
            'status' => 'active',
            'note' => 'Employee profile updated',
        );
    }

    if ($moduleSlug === 'finance') {
        return array(
            'reference' => 'FIN-1001',
            'amount' => 12500.50,
            'currency' => 'INR',
            'status' => 'draft',
        );
    }

    if ($moduleSlug === 'inventory') {
        return array(
            'item_code' => 'ITEM-1001',
            'quantity' => 10,
            'warehouse' => 'WH-01',
            'status' => 'active',
        );
    }

    if ($moduleSlug === 'procurement') {
        return array(
            'supplier_code' => 'SUP-1001',
            'quantity' => 25,
            'reference' => 'PO-1001',
            'status' => 'draft',
        );
    }

    if ($moduleSlug === 'dms') {
        return array(
            'title' => 'Vendor Agreement',
            'category' => 'General',
            'reference' => 'DOC-1001',
            'status' => 'active',
        );
    }

    if (
        $moduleSlug === 'asset'
        || $moduleSlug === 'asset-management'
        || $moduleSlug === 'assets'
    ) {
        return array(
            'asset_code' => 'AST-1001',
            'name' => 'Dell Latitude 5450',
            'status' => 'active',
        );
    }

    return array(
        'name' => 'Enterprise Record',
        'reference' => 'REF-1001',
        'status' => 'active',
    );
};

$demoScalar = function (array $parameter) use ($demoObjectForModule) {
    $name = strtolower(trim((string) ($parameter['name'] ?? '')));
    $type = strtolower(trim((string) ($parameter['data_type'] ?? 'string')));

    $existing = $parameter['example_value']
        ?? $parameter['default_value']
        ?? '';

    $existingText = is_scalar($existing) ? trim((string) $existing) : '';
    // Ignore ZIP placeholder "example" so in-memory demos can use meaningful values.
    if ($existingText !== '' && strtolower($existingText) !== 'example') {
        return $existing;
    }

    if ($type === 'object' || $type === 'json') {
        return $demoObjectForModule();
    }

    if ($type === 'array') {
        return array($demoObjectForModule());
    }

    if ($name === 'page' || $name === 'page_no' || $name === 'pageno') {
        return 1;
    }

    if (
        $name === 'limit'
        || $name === 'per_page'
        || $name === 'pagesize'
        || $name === 'page_size'
    ) {
        return 20;
    }

    if (
        $name === 'search'
        || $name === 'query'
        || $name === 'q'
        || strpos($name, 'keyword') !== false
    ) {
        return 'active';
    }

    if (strpos($name, 'email') !== false) {
        return 'arjun.mehta@example.com';
    }

    if (strpos($name, 'phone') !== false || strpos($name, 'mobile') !== false) {
        return '9876543210';
    }

    if (strpos($name, 'date') !== false && strpos($name, 'time') === false) {
        return '2026-09-25';
    }

    if (
        strpos($name, 'time') !== false
        || strpos($name, 'timestamp') !== false
        || strpos($name, 'datetime') !== false
    ) {
        return '2026-09-25T10:30:00+05:30';
    }

    if (strpos($name, 'status') !== false) {
        return 'active';
    }

    if (strpos($name, 'currency') !== false) {
        return 'INR';
    }

    if (strpos($name, 'amount') !== false || strpos($name, 'total') !== false) {
        return 12500.50;
    }

    if (strpos($name, 'quantity') !== false || $name === 'qty') {
        return 10;
    }

    if (strpos($name, 'code') !== false) {
        return 'DEMO-001';
    }

    if (strpos($name, 'uuid') !== false) {
        return '550e8400-e29b-41d4-a716-446655440000';
    }

    if (preg_match('/id$/', $name)) {
        if (strpos($name, 'lead') !== false) {
            return 1001;
        }
        if (strpos($name, 'employee') !== false) {
            return 2001;
        }
        if (strpos($name, 'item') !== false) {
            return 3001;
        }
        if (strpos($name, 'transition') !== false) {
            return 501;
        }
        return 101;
    }

    if (in_array($type, array('integer', 'int'), true)) {
        return 1;
    }

    if (in_array($type, array('number', 'float', 'decimal', 'double'), true)) {
        return 1250.50;
    }

    if (in_array($type, array('boolean', 'bool'), true)) {
        return true;
    }

    return 'active';
};

$inventoryExampleValue = function (array $parameter) {
    $type = strtolower(trim((string) ($parameter['data_type'] ?? 'string')));
    $raw = $parameter['example_value'] ?? null;
    if ($raw === null || (is_scalar($raw) && trim((string) $raw) === '')) {
        $raw = $parameter['default_value'] ?? null;
    }
    if ($raw === null || (is_scalar($raw) && trim((string) $raw) === '')) {
        return null;
    }
    if (is_array($raw)) {
        return $raw;
    }

    $text = trim((string) $raw);
    $first = isset($text[0]) ? $text[0] : '';
    if ($first === '{' || $first === '[') {
        $decoded = json_decode($text, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }
    }

    if (in_array($type, array('integer', 'int'), true) && preg_match('/^-?\d+$/', $text)) {
        return (int) $text;
    }
    if (in_array($type, array('number', 'float', 'decimal', 'double'), true) && is_numeric($text)) {
        return (float) $text;
    }
    if (in_array($type, array('boolean', 'bool'), true)) {
        return in_array(strtolower($text), array('1', 'true', 'yes', 'on'), true);
    }

    return $text;
};

foreach ($testerParameters as $index => $parameter) {
    $financeBatchOne = ($moduleSlug === 'finance' && \App\Services\APIGuide\FinanceExamples::isGuidePage($endpointId));
    $dmsSharingPage = ($moduleSlug === 'dms' && (int) $endpointId >= 626 && (int) $endpointId <= 650);
    if ($moduleSlug === 'inventory' || $moduleSlug === 'procurement' || $financeBatchOne || $crmBatchOne || $salesBatchOne || $hrmsBatchOne || $assetBatchOne || $dmsSharingPage) {
        $testerParameters[$index]['_demo_value'] = $inventoryExampleValue($parameter);
    } else {
        $testerParameters[$index]['_demo_value'] = $demoScalar($parameter);
    }

    /*
     * Customer Support path tokens such as {param1} have no source example.
     * Do not invent the word "active" as a ticket reference.
     */
    $parameterLocationForDemo = strtolower(trim((string) ($parameter['location'] ?? '')));
    $storedExample = $parameter['example_value'] ?? ($parameter['default_value'] ?? '');
    $hasSourceExample = is_scalar($storedExample) && trim((string) $storedExample) !== '';
    if ($moduleSlug === 'customer-support' && $parameterLocationForDemo === 'path' && !$hasSourceExample) {
        $testerParameters[$index]['_demo_value'] = '';
    }

    if (
        $isUsersDemo
        && strtolower((string) ($parameter['name'] ?? '')) === 'id'
        && strtolower((string) ($parameter['location'] ?? '')) === 'path'
    ) {
        $testerParameters[$index]['_demo_value'] =
            $endpointSlug === 'delete-user' ? 103 : 101;
    }
}

/* Build a read-only request-body demo from body parameter metadata. */
$requestBodyData = array();

if ($isUsersDemo && $endpointSlug === 'create-user') {
    $requestBodyData = array(
        'name' => 'Arjun Mehta',
        'email' => 'arjun.mehta@example.com',
        'role' => 'customer',
    );
} elseif ($isUsersDemo && $endpointSlug === 'update-user') {
    $requestBodyData = array(
        'name' => 'Arjun Mehta',
        'email' => 'arjun.mehta@example.com',
        'role' => 'developer',
        'status' => 'active',
    );
} elseif ($isWriteMethod && $moduleSlug === 'inventory') {
    foreach ($testerParameters as $parameter) {
        if (strtolower((string) ($parameter['location'] ?? '')) !== 'body') {
            continue;
        }

        $name = trim((string) ($parameter['name'] ?? ''));
        if ($name === '' || !array_key_exists('_demo_value', $parameter) || $parameter['_demo_value'] === null) {
            continue;
        }
        if ($parameter['_demo_value'] === '') {
            continue;
        }

        $requestBodyData[$name] = $parameter['_demo_value'];
    }
} elseif ($isWriteMethod && $moduleSlug === 'procurement') {
    foreach ($testerParameters as $parameter) {
        if (strtolower((string) ($parameter['location'] ?? '')) !== 'body') {
            continue;
        }

        $name = trim((string) ($parameter['name'] ?? ''));
        if ($name === '' || !array_key_exists('_demo_value', $parameter) || $parameter['_demo_value'] === null) {
            continue;
        }
        if ($parameter['_demo_value'] === '') {
            continue;
        }

        $requestBodyData[$name] = $parameter['_demo_value'];
    }
} elseif ($isWriteMethod && $moduleSlug === 'finance' && \App\Services\APIGuide\FinanceExamples::isGuidePage($endpointId)) {
    foreach ($testerParameters as $parameter) {
        if (strtolower((string) ($parameter['location'] ?? '')) !== 'body') {
            continue;
        }

        $name = trim((string) ($parameter['name'] ?? ''));
        if ($name === '' || !array_key_exists('_demo_value', $parameter) || $parameter['_demo_value'] === null) {
            continue;
        }
        if ($parameter['_demo_value'] === '') {
            continue;
        }

        $requestBodyData[$name] = $parameter['_demo_value'];
    }
} elseif ($method === 'DELETE' && $moduleSlug === 'finance' && \App\Services\APIGuide\FinanceExamples::isGuidePage($endpointId)) {
    foreach ($testerParameters as $parameter) {
        if (strtolower((string) ($parameter['location'] ?? '')) !== 'body') {
            continue;
        }

        $name = trim((string) ($parameter['name'] ?? ''));
        if ($name === '' || !array_key_exists('_demo_value', $parameter) || $parameter['_demo_value'] === null || $parameter['_demo_value'] === '') {
            continue;
        }

        $requestBodyData[$name] = $parameter['_demo_value'];
    }
} elseif ($isWriteMethod && ($crmBatchOne || $salesBatchOne)) {
    foreach ($testerParameters as $parameter) {
        if (strtolower((string) ($parameter['location'] ?? '')) !== 'body') {
            continue;
        }

        $name = trim((string) ($parameter['name'] ?? ''));
        if ($name === '' || !array_key_exists('_demo_value', $parameter) || $parameter['_demo_value'] === null) {
            continue;
        }
        if ($parameter['_demo_value'] === '') {
            continue;
        }

        $requestBodyData[$name] = $parameter['_demo_value'];
    }
} elseif ($isWriteMethod && $moduleSlug === 'dms' && (int) $endpointId >= 626 && (int) $endpointId <= 650) {
    foreach ($testerParameters as $parameter) {
        if (strtolower((string) ($parameter['location'] ?? '')) !== 'body') {
            continue;
        }

        $name = trim((string) ($parameter['name'] ?? ''));
        if ($name === '' || !array_key_exists('_demo_value', $parameter) || $parameter['_demo_value'] === null || $parameter['_demo_value'] === '') {
            continue;
        }

        $requestBodyData[$name] = $parameter['_demo_value'];
    }
} elseif ($isWriteMethod) {
    foreach ($testerParameters as $parameter) {
        if (strtolower((string) ($parameter['location'] ?? '')) !== 'body') {
            continue;
        }

        $name = trim((string) ($parameter['name'] ?? ''));

        if ($name === '') {
            continue;
        }

        $requestBodyData[$name] = $parameter['_demo_value'] ?? '';
    }
}
if ($method === 'DELETE' && $moduleSlug === 'dms' && (int) $endpointId === 632) {
    foreach ($testerParameters as $parameter) {
        if (strtolower((string) ($parameter['location'] ?? '')) !== 'body') {
            continue;
        }

        $name = trim((string) ($parameter['name'] ?? ''));
        if ($name === '' || !array_key_exists('_demo_value', $parameter) || $parameter['_demo_value'] === null || $parameter['_demo_value'] === '') {
            continue;
        }

        $requestBodyData[$name] = $parameter['_demo_value'];
    }
}

$requestBody = '';
$procurementFormRequest = ($moduleSlug === 'procurement' && (int) $endpointId === 155);
$requestBodyIsMultipart = false;
/*
 * Request JSON source of truth = documented ag_parameters only (stored values).
 * Name-aware enrichment of generic placeholders runs only during NEW ZIP
 * import save — not when viewing or testing existing catalogue endpoints.
 * Hardcoded *Examples::requestJson payloads remain fallbacks when no
 * documented body parameter values exist.
 */
$requestBodyBuilder = new \App\Services\APIGuide\APIGuideRequestBodyBuilder();
$requestPreviewContext = array(
    'method' => $method,
    'path' => $path,
    'name' => (string) ($endpoint['name'] ?? ''),
    'module_slug' => $moduleSlug,
    'parameters' => $parameters,
);
$endpointRequestPreview = $isWriteMethod
    ? $requestBodyBuilder->buildEndpointRequestPreview($requestPreviewContext)
    : array('body' => '', 'is_multipart' => false, 'payload' => array());
$parameterBodyPayload = isset($endpointRequestPreview['payload']) && is_array($endpointRequestPreview['payload'])
    ? $endpointRequestPreview['payload']
    : $requestBodyBuilder->buildBodyPayload($parameters, $requestPreviewContext);
$parameterBodyJson = !empty($parameterBodyPayload)
    ? $requestBodyBuilder->encodeJson($parameterBodyPayload)
    : '';

if ($procurementFormRequest) {
    $formPairs = array();
    foreach ($testerParameters as $parameter) {
        if (strtolower((string) ($parameter['location'] ?? '')) !== 'body') {
            continue;
        }
        $name = trim((string) ($parameter['name'] ?? ''));
        $value = $parameter['_demo_value'] ?? null;
        if ($name === '' || $value === null || $value === '' || is_array($value)) {
            continue;
        }
        $formPairs[] = rawurlencode($name) . '=' . rawurlencode((string) $value);
    }
    $requestBody = implode('&', $formPairs);
} elseif ($isWriteMethod && !empty($endpointRequestPreview['is_multipart'])
    && trim((string) ($endpointRequestPreview['body'] ?? '')) !== ''
) {
    $requestBody = (string) $endpointRequestPreview['body'];
    $requestBodyIsMultipart = true;
} elseif ($isWriteMethod && $parameterBodyJson !== '' && $parameterBodyJson !== '{}') {
    $requestBody = $parameterBodyJson;
} elseif ($isWriteMethod && $moduleSlug === 'finance' && ($financeNestedRequest = \App\Services\APIGuide\FinanceExamples::requestJson($endpointId)) !== '') {
    $requestBody = $financeNestedRequest;
} elseif ($isWriteMethod && $crmBatchOne && ($crmNestedRequest = \App\Services\APIGuide\CrmExamples::requestJson($endpointId)) !== '') {
    $requestBody = $crmNestedRequest;
} elseif ($isWriteMethod && $salesBatchOne && ($salesRequestJson = \App\Services\APIGuide\SalesExamples::requestJson($endpointId)) !== '') {
    $requestBody = $salesRequestJson;
} elseif ($isWriteMethod && $hrmsBatchOne && ($hrmsRequestJson = \App\Services\APIGuide\HrmsExamples::requestJson($hrmsExampleId)) !== '') {
    $requestBody = $hrmsRequestJson;
} elseif ($isWriteMethod && $assetBatchOne && ($assetRequestJson = \App\Services\APIGuide\AssetExamples::requestJson($endpointId)) !== '') {
    $requestBody = $assetRequestJson;
} elseif ($isWriteMethod) {
    $encoded = json_encode(
        !empty($requestBodyData) ? $requestBodyData : new \stdClass(),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );
    $requestBody = $encoded !== false ? $encoded : '{}';
} elseif ($method === 'DELETE' && !empty($requestBodyData)) {
    $encoded = json_encode(
        $requestBodyData,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );
    $requestBody = $encoded !== false ? $encoded : '';
}
if ($assetBatchOne && $isWriteMethod && trim((string) $requestBody) === '[]') {
    $requestBody = '{}';
}

/* Resolve a read-only demo request path using the prepared values. */
$demoRequestPath = $path;
$demoQuery = array();

foreach ($testerParameters as $parameter) {
    $parameterName = trim((string) ($parameter['name'] ?? ''));
    $parameterLocation = strtolower(trim((string) ($parameter['location'] ?? 'query')));
    $parameterValue = $parameter['_demo_value'] ?? '';

    if ($parameterName === '' || is_array($parameterValue)) {
        continue;
    }

    if (
        ($moduleSlug === 'inventory' || $moduleSlug === 'procurement' || ($moduleSlug === 'finance' && \App\Services\APIGuide\FinanceExamples::isGuidePage($endpointId)) || $crmBatchOne || $salesBatchOne || $hrmsBatchOne)
        && ($parameterValue === null || $parameterValue === '')
    ) {
        continue;
    }

    if ($parameterLocation === 'path') {
        if ($parameterValue === null || $parameterValue === '') {
            continue;
        }
        $demoRequestPath = str_replace(
            '{' . $parameterName . '}',
            rawurlencode((string) $parameterValue),
            $demoRequestPath
        );
    } elseif ($parameterLocation === 'query') {
        $demoQuery[$parameterName] = $parameterValue;
    }
}

if (!empty($demoQuery)) {
    $demoRequestPath .=
        (strpos($demoRequestPath, '?') === false ? '?' : '&')
        . http_build_query($demoQuery);
}

/*
 * Safe customer/developer URL.
 * Looks like a normal API but stays under /api-guide/demo/v1.
 */
$demoPathOnly = (string) parse_url($demoRequestPath, PHP_URL_PATH);
$demoQueryString = (string) parse_url($demoRequestPath, PHP_URL_QUERY);

$demoRelativePath = preg_replace(
    '#^/api/v1/?#',
    'api-guide/test/v1/',
    $demoPathOnly
);

$demoRelativePath = ltrim((string) $demoRelativePath, '/');
$demoTesterUrl = site_url($demoRelativePath);
/*
 * Customer Support catalogue paths include /API/V1/customerSupport aliases
 * and /customer-support/api page routes. Those prefixes are not rewritten
 * into api-guide/test/v1, so Send must call the documentation simulator
 * by endpoint id instead of requesting the documented path.
 */
$catalogueExecute = ($moduleSlug === 'customer-support');
if ($catalogueExecute) {
    $demoTesterUrl = site_url('api-guide/tester/execute');
} elseif ($demoQueryString !== '') {
    $demoTesterUrl .= '?' . $demoQueryString;
}

$hasVisibleParameters = !empty($testerParameters);
$requestHelp = '';
if ($moduleSlug === 'inventory' && $endpointId === 28) {
    $requestHelp = 'Multipart upload. Field profile_photo is required. Allowed: jpg, jpeg, png, webp. Maximum 3 MB.';
} elseif ($moduleSlug === 'inventory' && $endpointId === 31) {
    $requestHelp = 'Multipart upload. Field company_logo is required. Allowed: jpg, jpeg, png, webp, svg. Maximum 3 MB.';
} elseif ($salesBatchOne && $endpointId === 653) {
    $requestHelp = 'Multipart upload. Field profile_photo is required. Allowed: jpg, jpeg, png, webp. Maximum 3 MB.';
} elseif ($salesBatchOne && $endpointId === 654) {
    $requestHelp = 'Multipart upload. Field company_logo is required. Allowed: jpg, jpeg, png, webp, svg. Maximum 3 MB.';
} elseif ($moduleSlug === 'inventory' && $endpointId === 80) {
    $requestHelp = 'The request depends on the action. The JSON below is not a complete request contract.';
} elseif ($crmBatchOne && $endpointId === 255) {
    $requestHelp = 'The JSON body is merged into report filters. Valid keys depend on reportKey. The object below is not a complete schema.';
} elseif ($crmBatchOne && $endpointId === 263) {
    $requestHelp = 'settings may be a map, or the whole request body may be stored as settings. The inner keys below are not a complete schema.';
} elseif ($salesBatchOne && in_array((int) $endpointId, array(786, 787), true)) {
    $requestHelp = 'The whole JSON body is stored for the selected module. The object below is not a contract for every module key.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 296) {
    $requestHelp = 'Multipart upload. document_type_code is required. document_file or document_files is optional. Allowed: pdf, jpg, jpeg, png, webp. Maximum 10 MB. document_fields is an open object; the JSON below does not cover every document type.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 307) {
    $requestHelp = 'A normal HRMS session can call this without a token. token is an endpoint-specific Face Sync token, not a general HRMS API key. brand_id is a query parameter and is used only when that token is accepted.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 309) {
    $requestHelp = 'These fields are read by the route. The current source does not implement the device sync, so the call has no success response.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(315, 319), true)) {
    $requestHelp = 'config is an open object. The JSON below does not close every config key. A config_json string is used when config is not an object.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(314, 316, 318, 320), true)) {
    $requestHelp = 'status is read from the form POST field. Omitted or empty becomes inactive. This JSON shows that field.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 326) {
    $requestHelp = 'user_id and monthly_gross are required. The other amounts are optional and use the defaults listed on each field. The JSON below is a salary request.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(327, 328, 329, 330, 331, 332), true)) {
    $requestHelp = 'These fields are read from the form POST body.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(338, 339, 340), true)) {
    $requestHelp = 'The path id is used. run_id is read from the body only when the path id is not positive.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 342) {
    $requestHelp = 'X-HRMS-Callback-Token and X-Finance-Api-Key are endpoint-specific callback headers, not general HRMS authentication. When a callback token is configured, a missing or different token returns HTTP 401. The JSON below does not close every payload key.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 346) {
    $requestHelp = 'description, or its alias reason, is required except for hiring_request and exit_request. from_date is required for leave, attendance_correction, and work_from_home. The JSON below is a leave request.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(351, 352), true)) {
    $requestHelp = 'The posted form is passed to the save. The JSON shows the fields that save keeps. Other posted keys are not stored. The image field is optional.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(354, 355), true)) {
    $requestHelp = 'The image file is required. Allowed types are JPG, PNG, and WEBP. Maximum 2 MB. Minimum 80x80 pixels. Maximum 4000x4000 pixels.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 357) {
    $requestHelp = 'Every field is optional. Omitted values use the listed defaults. work_weight and attendance_weight are scaled so they sum to 1.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 359) {
    $requestHelp = 'role_name is required. A positive id updates that role. Omitting id creates a role.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 360) {
    $requestHelp = 'role_id is required. The alias id is used only when role_id is absent.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 361) {
    $requestHelp = 'permissions is one list of permission key strings. The list below does not include every permission key.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 362) {
    $requestHelp = 'user_id and role_id are required. Both must be positive HRMS ids.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 363) {
    $requestHelp = 'overrides is one map of permission key to allow, deny, or inherit. The list below does not include every permission key.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 369) {
    $requestHelp = 'target_user_id is required. The POST value is used first. The query value is used when the POST value is empty.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 370) {
    $requestHelp = 'member_ids is one array of HRMS user ids. title must be at least 3 characters. The list stays grouped.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 374) {
    $requestHelp = 'thread_id is required. A message needs body text or at least one file. attachments accepts up to 8 files. Allowed extensions are jpg, jpeg, png, webp, pdf, doc, docx, xls, xlsx, csv, and txt. Maximum 15728640 bytes each.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 375) {
    $requestHelp = 'thread_id is required. last_message_id is optional. When it is omitted or not positive, the latest message in the conversation is used.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 381) {
    $requestHelp = 'title and body are required. scope_ids is one array of ids. It is required when scope_type is department, designation, or branch. The list stays grouped.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 382) {
    $requestHelp = 'announcement_id is required.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 383) {
    $requestHelp = 'name is required on this route. It matches display name, first name, last name, employee code, work email, or mobile.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(398, 402, 403, 404), true)) {
    $requestHelp = 'The listed fields are the ones the save reads. Other posted keys are not stored, and the saved row can contain more columns.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(399, 400, 401), true)) {
    $requestHelp = 'id is required. request_id is accepted when id is absent. review_note is optional.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 405) {
    $requestHelp = 'id is required. job_id is accepted when id is absent. status allows draft, open, paused, closed, or cancelled. Any other value becomes open.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(406, 409, 410, 413, 414), true)) {
    $requestHelp = 'The listed fields are the ones the save reads. Other posted keys are not stored, and the saved row can contain more columns.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 407) {
    $requestHelp = 'id is required. candidate_id is accepted when id is absent. status allows new, screening, shortlisted, interview, selected, or withdrawn. offered, offer_accepted, onboarding, and hired are refused. Any other value becomes new. candidate_status is accepted when status is absent.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 408) {
    $requestHelp = 'id is required. candidate_id is accepted when id is absent. reason is optional. rejection_reason is accepted when reason is absent.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 411) {
    $requestHelp = 'interview_id is required. id is accepted when interview_id is absent. result allows pending, selected, rejected, hold, or next_round. Any other value becomes pending.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 412) {
    $requestHelp = 'interview_id is required. id is accepted when interview_id is absent. No other body field is read.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 415) {
    $requestHelp = 'offer_id is required. id is accepted when offer_id is absent. status allows draft, sent, accepted, rejected, expired, or cancelled. offer_status is accepted when status is absent. Any other value becomes draft.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(416, 417), true)) {
    $requestHelp = 'offer_id is required. id is accepted when offer_id is absent. No other body field is read.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 418) {
    $requestHelp = 'template_name and template_html are required. template_type allows full_time, intern, contract, probation, consultant, or general. Any other value becomes general.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 420) {
    $requestHelp = 'task_id is required. id is accepted when task_id is absent. status allows pending, in_progress, completed, or skipped. Any other value becomes pending. Omitted notes keep the stored notes.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(421, 422, 423, 424), true)) {
    $requestHelp = 'onboarding_id is required. id is accepted when onboarding_id is absent. No other body field is read.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 428) {
    $requestHelp = 'Multipart upload. onboarding_id and document_type_code are required. document_file and document_files are optional. Allowed extensions are pdf, jpg, jpeg, png, and webp. Maximum 10485760 bytes each. document_fields is one open object. The JSON below shows the fields that are read.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(430, 432), true)) {
    $requestHelp = 'The listed fields are the ones the save reads. Other posted keys are not stored.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 433) {
    $requestHelp = 'id is required. requirement_id is accepted when id is absent.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(434, 438, 440, 446), true)) {
    $requestHelp = 'The listed fields are the ones the save reads. Other posted keys are not stored. Nested lists and objects stay nested.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 435) {
    $requestHelp = 'id is required. form_link_id is accepted when id is absent. No other body field is read.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 436) {
    $requestHelp = 'submission_id is required. id is accepted when submission_id is absent. status allows submitted, under_review, approved, rejected, or converted. Any other value becomes under_review. review_note is optional. note is accepted when review_note is absent.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 437) {
    $requestHelp = 'submission_id is required. id is accepted when submission_id is absent. No other body field is read.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(443, 448), true)) {
    $requestHelp = 'exit_id is required. id is accepted when exit_id is absent. No other body field is read.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 447) {
    $requestHelp = 'id is required. requirement_id is accepted when id is absent.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 453) {
    $requestHelp = 'period is optional. It is read from the query, or from a form field when the query key is absent. Format is YYYY-MM. Any other value uses the current month. A JSON-only value is not read.';
} elseif ($hrmsBatchOne && (int) $hrmsExampleId === 454) {
    $requestHelp = 'user_id, transition_type, and reason are required. extended_until is required when transition_type is probation_extend. A promotion request needs new_designation_id or new_monthly_gross.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(455, 456), true)) {
    $requestHelp = 'queue_id is required from the path, query, or form field. The path id is used first. These override fields are read from JSON when the content type is JSON, otherwise from the form. Other posted keys are merged into the action and are not a closed field list.';
} elseif ($hrmsBatchOne && in_array((int) $hrmsExampleId, array(457, 458), true)) {
    $requestHelp = 'queue_id is required from the path, query, or form field. The path id is used first. review_notes is optional and is read from the query or a form field. A JSON-only value is not read.';
} elseif ($assetBatchOne && (int) $endpointId === 795) {
    $requestHelp = 'The JSON below shows the fields that are read. The save reads these fields and request_id when a draft is updated. Other posted keys are not a closed field list. A saved draft returns HTTP 201.';
} elseif ($assetBatchOne && (int) $endpointId === 796) {
    $requestHelp = 'The JSON below shows the fields that are read. The save reads these fields and request_id when a draft is submitted. Other posted keys are not a closed field list. A submitted request returns HTTP 201. The message is Team Lead review when the row is pending lead approval, and admin or manager approval otherwise.';
} elseif ($assetBatchOne && (int) $endpointId === 798) {
    $requestHelp = 'This action reads no request body. user_id, brand_id, and appuser are optional session context and are not the request payload.';
} elseif ($assetBatchOne && (int) $endpointId === 799) {
    $requestHelp = 'decision must be approve or reject. action is used only when decision is absent. notes, comment, or reason supply the review comment. A rejection requires that comment.';
} elseif ($assetBatchOne && (int) $endpointId === 801) {
    $requestHelp = 'profile, coverage, and digital are objects. profile.asset_name and profile.category are required. coverage contains warranty and maintenance objects. digital is applied only when the registered asset is digital.';
} elseif ($assetBatchOne && (int) $endpointId === 806) {
    $requestHelp = 'identity is required. asset_id is used only when identity is absent. A query value is used before the body.';
} elseif ($assetBatchOne && (int) $endpointId === 807) {
    $requestHelp = 'identity is required. asset_id and tag_id are aliases when identity is absent. When procurement_id is set, the server replaces source, request, inventory, received date, notes, and warranty values from that procurement case. Success is HTTP 201.';
} elseif ($assetBatchOne && (int) $endpointId === 808) {
    $requestHelp = 'The JSON below shows the fields that are read. The save reads these fields. tag_id is optional; a blank tag is generated. When procurement_id is set, procurement values replace overlapping registration fields. Success is HTTP 201.';
} elseif ($assetBatchOne && (int) $endpointId === 809) {
    $requestHelp = 'The JSON below shows the fields that are read. Asset name, category, plan, subscription reference, and plan end or renewal date are required. Other posted keys are not a closed field list. Success is HTTP 201.';
} elseif ($assetBatchOne && (int) $endpointId === 814) {
    $requestHelp = 'action must be approve, reject, or need_procurement. comment is required when action is reject. The path request id identifies the request.';
} elseif ($assetBatchOne && in_array((int) $endpointId, array(815, 816, 818, 819, 823, 826), true)) {
    $requestHelp = 'This action reads no request body. The path request id identifies the request. user_id, brand_id, and appuser are optional session context.';
} elseif ($assetBatchOne && (int) $endpointId === 817) {
    $requestHelp = 'The JSON below shows the fields that are read. The plan reads these fields. product_name, digital_category, and plan_edition are required when the request does not already have them. intended_users stays an array. Other posted keys are not a closed field list.';
} elseif ($assetBatchOne && (int) $endpointId === 820) {
    $requestHelp = 'comment is optional. note is used only when comment is absent. The path request id identifies the request.';
} elseif ($assetBatchOne && (int) $endpointId === 821) {
    $requestHelp = 'The JSON below shows the fields that are read. The purchase record reads these fields. Other posted keys are not a closed field list.';
} elseif ($assetBatchOne && (int) $endpointId === 822) {
    $requestHelp = 'Send multipart field payment_slip. file is used only when payment_slip is absent or invalid. PDF, PNG, JPG, JPEG, or WEBP. Maximum size is 10485760 bytes. One file.';
} elseif ($assetBatchOne && (int) $endpointId === 824) {
    $requestHelp = 'identity is required. asset_id is used when identity is absent. tag_id is used when identity and asset_id are absent.';
} elseif ($assetBatchOne && (int) $endpointId === 825) {
    $requestHelp = 'asset_id is required. assignment_scope is employee, department, or location. from_assignment_id transfers a digital seat when it is greater than zero. Department or location assignment needs the accountability person already stored on the request.';
} elseif ($assetBatchOne && in_array((int) $endpointId, array(829, 834, 836), true)) {
    $requestHelp = 'The JSON below shows the fields that are read. The save reads these fields. Other posted keys are not a closed field list.';
} elseif ($assetBatchOne && (int) $endpointId === 835) {
    $requestHelp = 'vendor_ids is an array of vendor ids. At least one id is required. The path procurement id identifies the case.';
} elseif ($assetBatchOne && (int) $endpointId === 837) {
    $requestHelp = 'vendor_id is required. The path procurement id identifies the case.';
} elseif ($assetBatchOne && (int) $endpointId === 838) {
    $requestHelp = 'response_deadline and rfq_terms are optional. An omitted deadline is ten days ahead. The path procurement id identifies the case.';
} elseif ($assetBatchOne && (int) $endpointId === 839) {
    $requestHelp = 'These values are form fields. A JSON-only body is not read. vendor_id is required and the quotation total must be greater than zero. quotation_file is optional. One file. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked. The stored MIME type is not checked against an allow-list.';
} elseif ($assetBatchOne && (int) $endpointId === 840) {
    $requestHelp = 'quotation_id is required. The path procurement id identifies the case.';
} elseif ($assetBatchOne && (int) $endpointId === 841) {
    $requestHelp = 'purpose is quote_approval, digital_purchase, or refund. An omitted purpose follows the asset type. note is optional. The message differs when Finance is not connected.';
} elseif ($assetBatchOne && in_array((int) $endpointId, array(842, 843, 844, 846), true)) {
    $requestHelp = 'This action reads no request body. The path procurement id identifies the case. Finance sync and fallback approval also use the finance handoff id in the path. user_id, brand_id, and appuser are optional session context.';
} elseif ($assetBatchOne && (int) $endpointId === 845) {
    $requestHelp = 'The JSON below shows the fields that are read. The purchase order update reads these fields. An omitted field keeps the value already stored on the draft. Other posted keys are not a closed field list.';
} elseif ($assetBatchOne && (int) $endpointId === 847) {
    $requestHelp = 'These values are form fields. A JSON-only body is not read. amount, payment_date, and payment_reference are required. payment_type is advance, partial, or final. receipt_file is required. One file. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked. The stored MIME type is not checked against an allow-list.';
} elseif ($assetBatchOne && (int) $endpointId === 848) {
    $requestHelp = 'These values are form fields. A JSON-only body is not read. received_qty must be greater than zero. invoice_file and challan_file are optional. Each is one file. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked. The stored MIME type is not checked against an allow-list.';
} elseif ($assetBatchOne && (int) $endpointId === 849) {
    $requestHelp = 'These values are form fields. A JSON-only body is not read. This action applies only to a digital case. receipt_file is required. subscription_ref is required. The plan end or renewal date is required unless the billing cycle is one-time / perpetual. One receipt file. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked. The stored MIME type is not checked against an allow-list.';
} elseif ($assetBatchOne && (int) $endpointId === 850) {
    $requestHelp = 'These values are form fields. A JSON-only body is not read. file and doc_type are required. One file. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked. The stored MIME type is not checked against an allow-list. A digital case accepts only doc_type payment_receipt.';
} elseif ($assetBatchOne && (int) $endpointId === 851) {
    $requestHelp = 'These values are form fields. A JSON-only body is not read. file is optional. One file. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked. The stored MIME type is not checked against an allow-list. id updates an existing warranty row on this case.';
} elseif ($assetBatchOne && (int) $endpointId === 852) {
    $requestHelp = 'These values are form fields. A JSON-only body is not read. grn_id, reason_code, and reason are required. resolution is replacement or refund. evidence_file is optional. file is used only when evidence_file is absent or invalid. One file. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked. The stored MIME type is not checked against an allow-list.';
} elseif ($assetBatchOne && (int) $endpointId === 853) {
    $requestHelp = 'These values are form fields. A JSON-only body is not read. supporting_file is optional. One file. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked. The stored MIME type is not checked against an allow-list. Omitted status fields keep the current return values.';
} elseif ($assetBatchOne && in_array((int) $endpointId, array(854, 856, 857, 858, 862), true)) {
    $requestHelp = 'This action reads no request body. The path ids identify the procurement case and, where present, the return or finance handoff. user_id, brand_id, and appuser are optional session context.';
} elseif ($assetBatchOne && (int) $endpointId === 855) {
    $requestHelp = 'These values are form fields. A JSON-only body is not read. dispatch_date, dispatch_reference, and return_proof are required. notes is used before resolution_notes. One file. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked. The stored MIME type is not checked against an allow-list.';
} elseif ($assetBatchOne && (int) $endpointId === 859) {
    $requestHelp = 'The JSON below shows the fields that are read. resolution_notes is read first, then notes, then close_reason. Other posted keys are not a closed field list. JSON and form are both accepted.';
} elseif ($assetBatchOne && (int) $endpointId === 860) {
    $requestHelp = 'These values are form fields. A JSON-only body is not read. received_qty must be greater than zero. invoice_file, challan_file, and inspection_file are optional. Each is one file. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked. The stored MIME type is not checked against an allow-list.';
} elseif ($assetBatchOne && (int) $endpointId === 861) {
    $requestHelp = 'reason is optional. JSON and form are both accepted. The path procurement id identifies the case. A successful close stores the case as cancelled.';
} elseif ($assetBatchOne && (int) $endpointId === 864) {
    $requestHelp = 'asset_id is required. assignment_scope is employee, department, or location. employee_user_id is required for a direct employee assignment. Department and the accountability person are required for department or location scope. request_id assigns against an approved asset request instead. Success is HTTP 201, and the message depends on that path.';
} elseif ($assetBatchOne && (int) $endpointId === 866) {
    $requestHelp = 'transfer_mode is against_request, direct, or for_transfer_request. The JSON below is a direct transfer. asset_id, from_assignment_id, a destination employee, and a reason of at least 10 characters are required for direct and against-request transfers. Success messages and HTTP status differ by mode.';
} elseif ($assetBatchOne && (int) $endpointId === 871) {
    $requestHelp = 'The JSON below shows the fields that are read. asset_id and reason are required. Flat destination and assignment keys are copied into details when details does not already contain them. Other posted keys are not a closed field list. Success is HTTP 201.';
} elseif ($assetBatchOne && (int) $endpointId === 872) {
    $requestHelp = 'decision is approve or reject. notes is required when decision is reject. resolution is used only when notes is absent. The path transfer id identifies the ticket.';
} elseif ($assetBatchOne && (int) $endpointId === 873) {
    $requestHelp = 'decision is transfer or reject. notes is required when decision is reject. resolution is used only when notes is absent. The path transfer id identifies the ticket.';
} elseif ($assetBatchOne && in_array((int) $endpointId, array(878, 879), true)) {
    $requestHelp = 'The JSON below shows the fields that are read. asset_id and reason are required. return_condition is optional and omitted uses good. Flat assignment keys are copied into details when details does not already contain them. Other posted keys are not a closed field list. Success is HTTP 201.';
} elseif ($assetBatchOne && (int) $endpointId === 880) {
    $requestHelp = 'notes is optional. resolution is used only when notes is absent. An empty note is stored as a default submission note. The path return id is the return ticket id.';
} elseif ($assetBatchOne && (int) $endpointId === 881) {
    $requestHelp = 'decision is approve, receive, or reject. notes is required when decision is reject. resolution is used only when notes is absent. The path return id is the return ticket id.';
} elseif ($assetBatchOne && (int) $endpointId === 884) {
    $requestHelp = 'type is required. Disposal, exit clearance, and other ticket types return different data shapes. The JSON below is the maintenance list.';
} elseif ($assetBatchOne && (int) $endpointId === 885) {
    $requestHelp = 'The JSON below shows the fields that are read. type is required. ticket_type is used when type is absent, then the type query value. damage_loss and disposal are rejected here. Other posted keys are not a closed field list. Success is HTTP 201.';
} elseif ($assetBatchOne && (int) $endpointId === 886) {
    $requestHelp = 'The JSON below shows the fields that are read. action or status is required. A repair action and a legacy status update use different success messages. Other posted keys are passed through and are not a closed field list.';
} elseif ($assetBatchOne && (int) $endpointId === 887) {
    $requestHelp = 'Send multipart field payment_receipt. file is used only when payment_receipt is absent or invalid. One file is required. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked, and the file content must match that extension.';
} elseif ($assetBatchOne && (int) $endpointId === 891) {
    $requestHelp = 'This action reads no request body. The success message depends on whether HRMS is connected and whether any sync row fails.';
} elseif ($assetBatchOne && (int) $endpointId === 893) {
    $requestHelp = 'note is optional. The path clearance id is the exit-clearance ticket. The path asset id is the assignment id.';
} elseif ($assetBatchOne && (int) $endpointId === 894) {
    $requestHelp = 'condition_note is optional. note is used only when condition_note is absent. The path asset id is the assignment id.';
} elseif ($assetBatchOne && (int) $endpointId === 895) {
    $requestHelp = 'note is optional and stored as the closure note. The path clearance id is the exit-clearance ticket.';
} elseif ($assetBatchOne && in_array((int) $endpointId, array(896, 897), true)) {
    $requestHelp = 'This action reads no request body. Current source always fails with HTTP 409 and has no success response.';
} elseif ($assetBatchOne && (int) $endpointId === 898) {
    $requestHelp = 'reason is required. The path clearance id is the exit-clearance ticket. Cancellation is allowed only while the clearance is awaiting employee submission.';
} elseif ($assetBatchOne && in_array((int) $endpointId, array(901, 904), true)) {
    $requestHelp = 'incident_type is damage or loss. asset_id is required for those types. Description and incident date are optional on a draft. Absconding cannot be saved as a draft.';
} elseif ($assetBatchOne && in_array((int) $endpointId, array(902, 905), true)) {
    $requestHelp = 'incident_type is damage or loss, or absconding. Damage and Loss require asset_id, incident_at, and description. reason is used only when description is absent. Absconding requires employee_user_id and description, and it cannot update an existing incident.';
} elseif ($assetBatchOne && (int) $endpointId === 906) {
    $requestHelp = 'action is required. The JSON below starts review and needs no other field. Other actions read their own fields, such as note, decision_reason, or resolution_summary. The path incident id is the only incident identifier.';
} elseif ($assetBatchOne && (int) $endpointId === 907) {
    $requestHelp = 'Send multipart field file. One file is required. There is no fallback field name. Allowed extensions are pdf, png, jpg, jpeg, webp, txt, doc, docx, xls, and xlsx. The incident check allows up to 15728640 bytes, then storage rejects a file above 10485760 bytes. The detected MIME type must match the extension. doc_type and notes are form fields.';
} elseif ($assetBatchOne && (int) $endpointId === 908) {
    $requestHelp = 'No request body. The path incident id and document id select the stored attachment. A successful call downloads the file and does not return JSON.';
} elseif ($assetBatchOne && in_array((int) $endpointId, array(911, 914), true)) {
    $requestHelp = 'asset_id is required. disposal_method, asset_condition, disposal_reason, estimated_value, and remarks are optional on a draft. method is the disposal_method alias. reason is the disposal_reason alias.';
} elseif ($assetBatchOne && (int) $endpointId === 912) {
    $requestHelp = 'asset_id, a valid asset_condition, disposal_reason, and a method allowed for the asset type are required. method is the disposal_method alias. reason is the disposal_reason alias. Success is HTTP 201.';
} elseif ($assetBatchOne && (int) $endpointId === 915) {
    $requestHelp = 'These fields are optional. When sent, they replace the stored draft values. method is the disposal_method alias. reason is the disposal_reason alias. The stored case must already have a condition, reason, and valid method.';
} elseif ($assetBatchOne && in_array((int) $endpointId, array(916, 917), true)) {
    $requestHelp = 'remarks is optional. note is used only when remarks is absent.';
} elseif ($assetBatchOne && in_array((int) $endpointId, array(918, 919), true)) {
    $requestHelp = 'A reason is required. remarks is used when reason is absent, then note.';
} elseif ($assetBatchOne && (int) $endpointId === 920) {
    $requestHelp = 'disposal_date, reference_number, and final_remarks are required. final_disposal_method uses disposal_method, then the stored method. party_name is required for sell, donate, return_to_vendor, recycle, and scrap. buyer_vendor_recipient is the party_name alias. A physical asset that is still assigned also requires physical_custody_confirmed.';
} elseif ($assetBatchOne && (int) $endpointId === 921) {
    $requestHelp = 'notes is optional. When absent, the execution remarks are sent to Finance.';
} elseif ($assetBatchOne && (int) $endpointId === 922) {
    $requestHelp = 'This action reads no request body.';
} elseif ($assetBatchOne && (int) $endpointId === 923) {
    $requestHelp = 'fulfillment_status is optional. note is optional. notes is used only when note is absent.';
} elseif ($assetBatchOne && (int) $endpointId === 924) {
    $requestHelp = 'remarks is optional. note is used only when remarks is absent.';
} elseif ($assetBatchOne && (int) $endpointId === 925) {
    $requestHelp = 'Send multipart field file. One file is required. There is no fallback field name. Allowed extensions are pdf, png, jpg, jpeg, webp, doc, and docx. Maximum size is 10485760 bytes. The detected MIME type must match the extension. doc_type is receipt, invoice, or other. notes is a form field.';
} elseif ($assetBatchOne && (int) $endpointId === 926) {
    $requestHelp = 'No request body. The path disposal id and document id select the stored attachment. A successful call downloads the file and does not return JSON.';
} elseif ($assetBatchOne && (int) $endpointId === 933) {
    $requestHelp = 'asset_id is required. display_asset_id is used only when asset_id is absent. frequency is monthly, quarterly, half_yearly, half-yearly, annual, or custom. Omitted uses quarterly. A hyphen is stored as an underscore. interval_days is a day count. Dates are accepted when strtotime can read them and the next date is stored as YYYY-MM-DD. checklist is an optional array and is not a closed item list. Success is HTTP 201.';
} elseif ($assetBatchOne && (int) $endpointId === 934) {
    $requestHelp = 'completed_on is optional and defaults to today, YYYY-MM-DD. actual_completion is used only when completed_on is absent. next_scheduled overrides the calculated next date. The path schedule id is the only schedule identifier.';
} elseif ($assetBatchOne && (int) $endpointId === 935) {
    $requestHelp = 'This action reads no request body. The path schedule id selects the schedule.';
} elseif ($assetBatchOne && (int) $endpointId === 937) {
    $requestHelp = 'This action reads no request body. A busy refresh returns created 0 and skipped lock_busy. A normal refresh returns created only.';
} elseif ($assetBatchOne && (int) $endpointId === 938) {
    $requestHelp = 'action is required. The JSON below starts paid maintenance. start requires service_type warranty or paid. Other actions read their own fields. The path cycle id is the only cycle identifier. Sending to Finance adds finance_result to the cycle.';
} elseif ($assetBatchOne && (int) $endpointId === 939) {
    $requestHelp = 'Send multipart field payment_receipt. file is used only when payment_receipt is absent or invalid. One file is required. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked, and the file content must match that extension. doc_kind is payment_receipt, bill, or supporting. It is read from the form, then the query string.';
} elseif ($assetBatchOne && (int) $endpointId === 943) {
    $requestHelp = 'This action reads no request body. The maintenance object is created counts, or created 0 with skipped lock_busy when the refresh lock is busy.';
} elseif ($assetBatchOne && (int) $endpointId === 944) {
    $requestHelp = 'asset_id is required. display_asset_id is used only when asset_id is absent. request_kind is renewal or upgrade. renewal_kind is the alias. renew is stored as renewal and change_plan is stored as upgrade. The success message depends on whether the request waits for a Team Lead or goes to Admin. Success is HTTP 201.';
} elseif ($assetBatchOne && (int) $endpointId === 945) {
    $requestHelp = 'action is required. The JSON below approves for Admin. Other actions read their own fields. mark_renewed, confirm_access, and send_payment_to_finance use different success messages. A new expiry must be a future date after the current plan end. The path renewal id is the only renewal identifier.';
} elseif ($assetBatchOne && (int) $endpointId === 946) {
    $requestHelp = 'Send multipart field payment_receipt. file is used only when payment_receipt is absent or invalid. One file is required. There are no other business fields. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked, and the file content must match that extension.';
} elseif ($assetBatchOne && (int) $endpointId === 949) {
    $requestHelp = 'warranty and maintenance stay nested objects. warranty reads provider, start, end, and status. maintenance reads required, frequency, interval_days, start_date, last_maintenance, next_scheduled, reminder_days, provider, vendor, estimated_cost, instructions, and current_status. reset_warranty replaces the warranty when non-empty. The path asset ref is the registered asset id.';
} elseif ($assetBatchOne && (int) $endpointId === 951) {
    $requestHelp = 'Send multipart field file. One file is required. There is no fallback field name. PDF, PNG, JPG, JPEG, WEBP, GIF, SVG, DOC, DOCX, XLS, XLSX, CSV, or TXT. Maximum size is 10485760 bytes. The extension is checked, and the file content must match that extension. doc_type is read from the form. type is used only when doc_type is absent. Unknown types are stored as other. Success is HTTP 201.';
} elseif ($assetBatchOne && (int) $endpointId === 952) {
    $requestHelp = 'No request body. The path document id selects the stored attachment. A successful call downloads the file and does not return JSON.';
} elseif ($assetBatchOne && (int) $endpointId === 956) {
    $requestHelp = 'audit_title, audit_scope, scheduled_date, auditor_name, and objective are required. audit_scope is full_inventory, department, location, category, or sample. scheduled_date is YYYY-MM-DD and cannot be in the past. asset_nature_scope is all, physical, or digital. Omitted uses all. A department, location, category, or sample scope also requires its matching field. Success is HTTP 201.';
} elseif ($assetBatchOne && (int) $endpointId === 957) {
    $requestHelp = 'action is required. start, submit_findings, complete, or cancel. The JSON below starts the audit. submit_findings requires findings. complete requires completion_notes. cancel requires reason. The path audit id is the only audit identifier.';
} elseif ($assetBatchOne && (int) $endpointId === 958) {
    $requestHelp = 'verification_status is required. verified, missing, damaged, moved, untagged, or exception. remarks are required unless the result is verified. The path audit id and item id are the only identifiers.';
} elseif ($assetBatchOne && (int) $endpointId === 960) {
    $requestHelp = 'key is required. It must start with event: or ticket: and contain only letters, numbers, colon, underscore, hyphen, or dot. Maximum length is 190 characters.';
} elseif ($assetBatchOne && (int) $endpointId === 961) {
    $requestHelp = 'This action reads no request body. It marks the current feed unread and returns marked_read plus unread_count 0.';
} elseif ($assetBatchOne && (int) $endpointId === 963) {
    $requestHelp = 'categories stays a nested object. It reads requests, custody, service, incidents, disposal, finance, audits, and system. Other category keys are ignored. Booleans accept true, 1, or the strings 1, true, yes, and on. refresh_interval_seconds is 60, 120, or 300. Any other value becomes 60. quiet_from and quiet_to use HH:MM.';
} elseif ($assetBatchOne && (int) $endpointId === 965) {
    $requestHelp = 'from_email and smtp_user must be email addresses when present. A blank sender copies the SMTP user, and a blank SMTP user copies the sender. When both differ, the SMTP user is stored as the sender. smtp_crypto is tls, ssl, or empty. Any other value becomes tls. A blank smtp_port becomes 587. A blank smtp_pass on an existing row keeps the stored password. The response returns smtp_pass_set and does not return the password.';
} elseif ($assetBatchOne && (int) $endpointId === 966) {
    $requestHelp = 'test_email_to is required and must be an email address. The same body is saved as the email settings before the test. A blank smtp_pass keeps the stored password. Success data is success true and message Email sent.';
} elseif ($assetBatchOne && (int) $endpointId === 968) {
    $requestHelp = 'company_name is required. remove_logo is optional. logo is one optional form file. PNG, JPG, JPEG, WEBP, GIF, or SVG. Maximum size is 2097152 bytes. Files other than SVG must decode as an image. SVG skips image decoding and is rejected when it contains active content. The detected MIME type must match the extension.';
} elseif ($assetBatchOne && (int) $endpointId === 971) {
    $requestHelp = 'This action reads no request body. The path outbox id selects the synchronization item. A completed sync and a still-queued sync use different success messages.';
} elseif ($assetBatchOne && (int) $endpointId === 974) {
    $requestHelp = 'The path request type must be finance. product_name, digital_category, plan_edition, emails, and business_purpose are required. finance_purpose renewal is rejected. Any other purpose is stored as new. A created request can include the finance number, the linked asset request number, or the fallback message Digital Finance request created.';
} elseif ($dmsBatchOne && (int) $endpointId === 624) {
    $requestHelp = 'This GET has no JSON body. The path id is a positive integer. Current source looks that number up as a document id. Identity hints are query values: user_id and appuser cannot replace a different signed-in ERP user. brand_id, or company_id, must be an allowed company. branch_id must belong to that brand.';
} elseif ($dmsBatchOne && (int) $endpointId === 625) {
    $requestHelp = 'JSON body, or form fields when the JSON body is empty. document_id is required. approval_id does not replace it, because the details lookup does not return document_id. id is only an alias of approval_id inside the save. workflow_task_id can replace that approval id when a matching approval row exists. action is required. reject or rejected stores Rejected. review, in_review, or request_changes stores In Review. Any other non-empty action stores Approved. comments is optional for every action. There is no comment, reason, or notes alias. Success has no outer message. data.status is Approved, Rejected, or In Review. data.message is Approval action saved, or Workflow approval action saved when the workflow task update succeeds.';
} elseif ($dmsBatchOne && in_array((int) $endpointId, array(627, 628), true)) {
    $requestHelp = 'JSON body, or form fields when the JSON body is empty. document_id is required. On the document route the path segment is not passed into createShare(), so it does not fill document_id. permission defaults to Viewer. permission_level is used only when permission is omitted. A token is returned only when share_type is external or external_link is set. An email alone does not create a token. Body user_id and factor_user_id are recipient aliases of shared_with_id, not the session user. user_id, appuser, brand_id, and branch_id remain query identity hints.';
} elseif ($dmsBatchOne && in_array((int) $endpointId, array(629, 630), true)) {
    $requestHelp = 'JSON body, or form fields when the JSON body is empty. This route sets share_type to external and external_link to 1 before save. document_id is required. On the document route the path segment is not passed into createExternalShare(). A non-empty shared_with_email calls createShareLink, which sets the same external flags and then calls saveShare. The token shown is synthetic. user_id, appuser, brand_id, and branch_id remain query identity hints.';
} elseif ($dmsBatchOne && (int) $endpointId === 631) {
    $requestHelp = 'JSON body, or form fields when the JSON body is empty. share_id is read first. id is used only when share_id is empty. One of those fields is required. user_id, appuser, brand_id, and branch_id remain query identity hints.';
} elseif ($dmsBatchOne && (int) $endpointId === 632) {
    $requestHelp = 'The current source does not consume the route shareId inside revokeShare(); the body share_id/id is the value used by the implementation. This route destination has no $1 backreference, so the path segment is not passed into the method. share_id is read first. id is used only when share_id is empty. user_id, appuser, brand_id, and branch_id remain query identity hints.';
} elseif ($dmsBatchOne && (int) $endpointId === 633) {
    $requestHelp = 'JSON body, or form fields when the JSON body is empty. share_id is read first. id is used only when share_id is empty. permission_level is used only when permission is omitted. Stored values are Viewer, Commenter, Editor, and Manager. If permission is empty and expires_at, shared_with_name, shared_with_email, and shared_with are all absent, the response is HTTP 400 Permission level is required. request_id does not pass this controller. user_id, appuser, brand_id, and branch_id remain query identity hints.';
} elseif ($dmsBatchOne && in_array((int) $endpointId, array(634, 635), true)) {
    $requestHelp = 'JSON body, or form fields when the JSON body is empty. The requester user, name, email, and brand come from the ERP session context and replace body values. document_id is required. On the document route the path segment is not passed into requestAccess(). requested_permission defaults to Viewer. permission is used only when requested_permission is omitted. purpose uses reason when purpose is omitted. requester_module uses module when requester_module is omitted. user_id, appuser, brand_id, and branch_id remain query identity hints.';
} elseif ($dmsBatchOne && (int) $endpointId === 636) {
    $requestHelp = 'This GET has no JSON body. documentId is the document id and is passed into documentAccess(). user_id and appuser are query identity hints and cannot replace a different signed-in ERP user. brand_id must be one of that user\'s companies. company_id is read as the same hint. branch_id must belong to the resolved brand.';
} elseif ($dmsBatchOne && (int) $endpointId === 637) {
    $requestHelp = 'This GET has no JSON body. module, recordType, and recordId are text path segments. recordId is matched as text and does not have to be an integer. recordType is returned and is not a lookup filter. There is no business query filter. user_id and appuser are query identity hints and cannot replace a different signed-in ERP user. brand_id must be one of that user\'s companies. company_id is read as the same hint. branch_id must belong to the resolved brand.';
} elseif ($dmsBatchOne && in_array((int) $endpointId, array(638, 639), true)) {
    $requestHelp = 'Send one multipart file in field file. document is used only when file is missing or invalid. file is optional when base64_file, html_content, or a server-readable file_path is supplied. There is no maximum size in this store path. Blocked extensions are php, php3, php4, php5, phtml, exe, bat, cmd, sh, js, jar, msi, com, and scr. An empty extension is stored as pdf. Client or detected MIME is stored. This path does not match content to the extension, validate images, or scan for malware. file_path and storage_path are server-side integration inputs, not a customer upload. module_name is required. source_module, module, and owner_module are aliases. document_title uses title when omitted, and source fills a title when both are empty. brand_id uses company_id when omitted. The stored company can also come from the session or a validated service credential. record_no is required when document_scope is erp_record. existing_document_id, dms_document_id, or document_id selects an existing document for a new version. A trusted module integration may send X-ERP-API-Key, X-Module-API-Key, X-Dms-Api-Key, or Authorization Bearer. Those credentials are server-to-server only. The guide does not include a credential value. Without a credential header, the ERP website session is used. user_id, appuser, brand_id, and branch_id remain query identity hints.';
} elseif ($dmsBatchOne && (int) $endpointId === 640) {
    $requestHelp = 'This GET has no JSON body. documentId is the document id and is passed into show(). A missing document is HTTP 404 JSON: Document not found. user_id and appuser are query identity hints and cannot replace a different signed-in ERP user. brand_id must be one of that user\'s companies. company_id is read as the same hint. branch_id must belong to the resolved brand.';
} elseif ($dmsBatchOne && (int) $endpointId === 641) {
    $requestHelp = 'This GET has no JSON body and no business query filters. user_id and appuser are query identity hints and cannot replace a different signed-in ERP user. brand_id must be one of that user\'s companies. company_id is read as the same hint. branch_id must belong to the resolved brand.';
} elseif ($dmsBatchOne && (int) $endpointId === 642) {
    $requestHelp = 'This GET has no JSON body. module and record_id are optional query text. If either is empty, the response is still HTTP 200 and data is found false with message Module and record ID are required. record_id is not an integer. user_id and appuser are query identity hints and cannot replace a different signed-in ERP user. brand_id must be one of that user\'s companies. company_id is read as the same hint. branch_id must belong to the resolved brand.';
} elseif ($dmsBatchOne && (int) $endpointId === 643) {
    $requestHelp = 'This GET has no JSON body. The response does not include a PIN, hash, or salt. user_id and appuser are query identity hints and cannot replace a different signed-in ERP user. brand_id must be one of that user\'s companies. company_id is read as the same hint. branch_id must belong to the resolved brand.';
} elseif ($dmsBatchOne && (int) $endpointId === 644) {
    $requestHelp = 'JSON body, or form fields when the JSON body is empty. pin is required and must be exactly 6 digits. It is kept as text, so a leading zero counts. current_pin is required only when a vault code already exists, and it must also be exactly 6 digits. There is no confirmation field. A new code uses Vault code created. An existing code uses Vault code updated. Both messages continue: Vault is locked — enter the code to open confidential documents. user_id, appuser, brand_id, and branch_id remain query identity hints.';
} elseif ($dmsBatchOne && (int) $endpointId === 645) {
    $requestHelp = 'JSON body, or form fields when the JSON body is empty. pin is required. Unlock accepts 4 to 8 digits so an older code can still open the vault. A new code is still exactly 6 digits. A wrong code is HTTP 403 JSON: Incorrect vault code. vault_required is true. user_id, appuser, brand_id, and branch_id remain query identity hints.';
} elseif ($dmsBatchOne && (int) $endpointId === 646) {
    $requestHelp = 'This POST has no business body. Send {}. The vault session is cleared. user_id, appuser, brand_id, and branch_id remain query identity hints.';
} elseif ($dmsBatchOne && (int) $endpointId === 647) {
    $requestHelp = 'This GET has no JSON body and no business query filters. A vault code must already exist. The list is returned only while the vault is unlocked. A locked vault is HTTP 403 JSON: Enter your vault password to view confidential documents. user_id and appuser are query identity hints and cannot replace a different signed-in ERP user. brand_id must be one of that user\'s companies. company_id is read as the same hint. branch_id must belong to the resolved brand.';
} elseif ($dmsBatchOne && (int) $endpointId === 648) {
    $requestHelp = 'This GET has no JSON body. q is an optional query search of document title, document number, and file name. There is no page, limit, department, or status filter. A vault code must exist. Unlock is not required. user_id and appuser are query identity hints and cannot replace a different signed-in ERP user. brand_id must be one of that user\'s companies. company_id is read as the same hint. branch_id must belong to the resolved brand.';
} elseif ($dmsBatchOne && in_array((int) $endpointId, array(649, 650), true)) {
    $requestHelp = 'JSON body, or form fields when the JSON body is empty. document_ids is an array of document ids. ids is used only when document_ids is omitted. A single id is wrapped into an array. Duplicate ids are kept once. An empty list is HTTP 400: Select at least one document. Ids that are missing, not visible, or already in the requested state are skipped. Success requires at least one update. Add does not require the vault to be unlocked. Remove does. A locked remove is HTTP 403: Unlock the vault before removing documents. user_id, appuser, brand_id, and branch_id remain query identity hints.';
} elseif ($dmsBatchOne) {
    $requestHelp = 'This GET has no JSON body. user_id and appuser are query identity hints and cannot replace a different signed-in ERP user. brand_id must be one of that user\'s companies. company_id is read as the same hint. branch_id must belong to the resolved brand.';
}

/* First successful documented response, with safe fallbacks for demo/preview. */
$expectedStatus = 200;
$expectedBody = '';
foreach ($responses as $response) {
    if (!is_array($response)) {
        continue;
    }

    $statusCode = (int) ($response['status_code'] ?? 0);
    if ($statusCode >= 200 && $statusCode < 400) {
        $expectedStatus = $statusCode;
        $expectedBody = trim((string) ($response['example_json'] ?? ''));
        break;
    }
}

if ($expectedBody === '' && $isUsersDemo) {
    if ($endpointSlug === 'list-users') {
        $expectedBody = json_encode(array(
            'success' => true,
            'data' => array(
                array('id' => 101, 'name' => 'Arjun Mehta', 'role' => 'customer'),
                array('id' => 102, 'name' => 'Neha Sharma', 'role' => 'developer'),
            ),
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    } elseif ($endpointSlug === 'get-user') {
        $expectedBody = json_encode(array(
            'success' => true,
            'data' => array('id' => 101, 'name' => 'Arjun Mehta', 'role' => 'customer'),
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    } elseif ($endpointSlug === 'create-user') {
        $expectedStatus = 201;
        $expectedBody = json_encode(array(
            'success' => true,
            'message' => 'User created successfully.',
            'data' => array(
                'id' => 104,
                'name' => 'Arjun Mehta',
                'email' => 'arjun.mehta@example.com',
                'role' => 'customer',
                'status' => 'active',
            ),
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    } elseif ($endpointSlug === 'update-user') {
        $expectedBody = json_encode(array(
            'success' => true,
            'message' => 'User updated successfully.',
            'data' => array(
                'id' => 101,
                'name' => 'Updated User',
                'email' => 'updated.user@example.com',
                'role' => 'customer',
                'status' => 'active',
            ),
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    } elseif ($endpointSlug === 'delete-user') {
        $expectedBody = json_encode(array(
            'success' => true,
            'message' => 'User deleted successfully.',
            'data' => array('id' => 103),
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}

if ($expectedBody === '') {
    $expectedBody = '';
}

if (($moduleSlug === 'inventory' || $moduleSlug === 'procurement' || ($moduleSlug === 'finance' && \App\Services\APIGuide\FinanceExamples::isGuidePage($endpointId))) && $expectedBody !== '') {
    $decodedExpected = json_decode($expectedBody, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $prettyExpected = json_encode(
            $decodedExpected,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        if ($prettyExpected !== false) {
            $expectedBody = $prettyExpected;
        }
    }
}

$inventoryOpenGet = (
    $moduleSlug === 'inventory'
    && strtoupper((string) $method) === 'GET'
    && \App\Services\APIGuide\InventoryOpenGetExamples::isOpen($endpointId)
);
if ($inventoryOpenGet) {
    $simulatorJson = \App\Services\APIGuide\InventoryOpenGetExamples::exampleJson($endpointId);
    if ($simulatorJson !== '') {
        $expectedBody = $simulatorJson;
        $expectedStatus = 200;
    }
}

$inventoryMultipleResponses = array(11, 53, 66, 71, 80, 116, 121);
$inventoryOpenResponses = array(24, 25, 52, 67);
$responseIntro = '';
if ($moduleSlug === 'inventory' && $expectedBody !== '') {
    if ($inventoryOpenGet) {
        $responseIntro = 'Returned fields may vary based on available data.';
    } elseif (in_array($endpointId, $inventoryMultipleResponses, true)) {
        $responseIntro = 'Response may vary based on the request or action.';
    } elseif (in_array($endpointId, $inventoryOpenResponses, true)) {
        $responseIntro = 'Returned fields may vary based on available data.';
    } else {
        $responseIntro = 'Documented success response.';
    }
}
$procurementVerifiedResponses = array(158, 164);
$procurementMultipleResponses = array(155, 157, 161, 162, 163);
$procurementOpenResponses = array(153, 154, 156, 159, 160);
$procurementFormRequest = ($moduleSlug === 'procurement' && (int) $endpointId === 155);
if ($moduleSlug === 'procurement') {
    if (in_array($endpointId, $procurementVerifiedResponses, true) && $expectedBody !== '') {
        $responseIntro = 'Documented success response.';
    } elseif (
        in_array($endpointId, $procurementMultipleResponses, true)
        || in_array($endpointId, $procurementOpenResponses, true)
    ) {
        $simulatorJson = \App\Services\APIGuide\ProcurementExamples::exampleJson($endpointId);
        if ($simulatorJson !== '') {
            $expectedBody = $simulatorJson;
            $expectedStatus = 200;
            $responseIntro = in_array($endpointId, $procurementMultipleResponses, true)
                ? 'Response may vary based on the request or action.'
                : 'Returned fields may vary based on available data.';
        }
    }
}
$financeBatchOne = ($moduleSlug === 'finance' && \App\Services\APIGuide\FinanceExamples::isGuidePage($endpointId));
if ($financeBatchOne) {
    if (in_array((int) $endpointId, array(460, 480, 526, 527), true) && $expectedBody !== '') {
        $responseIntro = 'Documented success response.';
    } elseif (\App\Services\APIGuide\FinanceExamples::usesSimulator($endpointId)) {
        $simulatorJson = \App\Services\APIGuide\FinanceExamples::exampleJson($endpointId);
        if ($simulatorJson !== '') {
            $expectedBody = $simulatorJson;
            $expectedStatus = \App\Services\APIGuide\FinanceExamples::successStatus($endpointId);
            $responseIntro = \App\Services\APIGuide\FinanceExamples::isMultiple($endpointId)
                ? 'Response may vary based on the request or action.'
                : 'Returned fields may vary based on available data.';
        }
    }
}
if ($crmBatchOne && \App\Services\APIGuide\CrmExamples::isCsvExport($endpointId)) {
    $csvExample = \App\Services\APIGuide\CrmExamples::csvExample($endpointId);
    if ($csvExample !== '') {
        $expectedBody = $csvExample;
        $expectedStatus = 200;
        $responseIntro = 'Successful request returns a CSV download. The download is text/csv, not the CRM JSON wrapper.';
    }
} elseif ($crmBatchOne && \App\Services\APIGuide\CrmExamples::isDocumented($endpointId) && $expectedBody !== '') {
    $decodedDocumented = json_decode($expectedBody, true);
    if (is_array($decodedDocumented)) {
        $prettyDocumented = json_encode(
            $decodedDocumented,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        if ($prettyDocumented !== false) {
            $expectedBody = $prettyDocumented;
        }
    }
    $expectedStatus = 200;
    $responseIntro = 'Documented success response.';
} elseif ($crmBatchOne && \App\Services\APIGuide\CrmExamples::usesSimulator($endpointId)) {
    $simulatorJson = \App\Services\APIGuide\CrmExamples::exampleJson($endpointId);
    if ($simulatorJson !== '') {
        $expectedBody = $simulatorJson;
        $expectedStatus = 200;
        $responseIntro = \App\Services\APIGuide\CrmExamples::isMultiple($endpointId)
            ? 'Response may vary based on the request or action.'
            : 'Returned fields may vary based on available data.';
    }
}
if ($salesBatchOne && \App\Services\APIGuide\SalesExamples::isCsvExport($endpointId)) {
    $csvExample = \App\Services\APIGuide\SalesExamples::csvExample($endpointId);
    if ($csvExample !== '') {
        $expectedBody = $csvExample;
        $expectedStatus = 200;
        $responseIntro = 'Successful request returns a CSV download. The download is text/csv; charset=utf-8 with Content-Disposition attachment, not the Sales JSON wrapper.';
    }
} elseif ($salesBatchOne && \App\Services\APIGuide\SalesExamples::isDocumented($endpointId) && $expectedBody !== '') {
    $decodedDocumented = json_decode($expectedBody, true);
    if (is_array($decodedDocumented)) {
        $prettyDocumented = json_encode(
            $decodedDocumented,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        if ($prettyDocumented !== false) {
            $expectedBody = $prettyDocumented;
        }
    }
    $expectedStatus = 200;
    $responseIntro = 'Documented success response.';
} elseif ($salesBatchOne && \App\Services\APIGuide\SalesExamples::usesSimulator($endpointId)) {
    $simulatorJson = \App\Services\APIGuide\SalesExamples::exampleJson($endpointId);
    if ($simulatorJson !== '') {
        $expectedBody = $simulatorJson;
        $expectedStatus = \App\Services\APIGuide\SalesExamples::responseStatus($endpointId);
        if (\App\Services\APIGuide\SalesExamples::isNotVerified($endpointId)) {
            $responseIntro = 'Current source returns HTTP 422. This route has no success response.';
        } elseif (\App\Services\APIGuide\SalesExamples::isMultiple($endpointId)) {
            $responseIntro = 'Response may vary based on the request or action.';
        } else {
            $responseIntro = 'Returned fields may vary based on available data.';
        }
    }
}
if ($moduleSlug === 'hrms') {
    $hrmsDisplayJson = \App\Services\APIGuide\HrmsExamples::displayExampleJson(
        $endpointId,
        $method,
        $path,
        $expectedBody
    );
    if ($hrmsDisplayJson !== '') {
        $expectedBody = $hrmsDisplayJson;
        if ($hrmsBatchOne && \App\Services\APIGuide\HrmsExamples::isHtml($hrmsExampleId)) {
            $expectedStatus = 200;
            $responseIntro = 'Response type: HTML. This route renders an HRMS payroll HTML partial; no JSON success contract is established.';
        } elseif ($hrmsBatchOne && \App\Services\APIGuide\HrmsExamples::isDownload($hrmsExampleId)) {
            $expectedStatus = 200;
            $responseIntro = 'Response type: file download. A successful call returns the attachment file. The content type follows the stored file. Failures return HTML.';
        } elseif ($hrmsBatchOne && \App\Services\APIGuide\HrmsExamples::isCsv($hrmsExampleId)) {
            $expectedStatus = 200;
            $responseIntro = 'Response type: CSV. Content type is text/csv; charset=UTF-8. Content-Disposition is attachment; filename="candidate-form-submissions.csv". A result with no submissions is the header row only. This preview is one synthetic row.';
        } elseif ($hrmsBatchOne && \App\Services\APIGuide\HrmsExamples::isDocumented($hrmsExampleId)) {
            $expectedStatus = 200;
            $responseIntro = 'Documented success response.';
        } elseif ($hrmsBatchOne) {
            $expectedStatus = \App\Services\APIGuide\HrmsExamples::responseStatus($hrmsExampleId);
            if (\App\Services\APIGuide\HrmsExamples::isNotVerified($hrmsExampleId)) {
                $responseIntro = 'Current source returns HTTP 500. This route has no success response.';
            } elseif (\App\Services\APIGuide\HrmsExamples::isMultiple($hrmsExampleId)) {
                $responseIntro = 'Response may vary based on the request or action.';
            } else {
                $responseIntro = 'Returned fields may vary based on available data.';
            }
        } else {
            $expectedStatus = (int) ($expectedStatus ?: 200);
            $responseIntro = 'Returned fields may vary based on available data.';
        }
    }
}
if ($assetBatchOne && \App\Services\APIGuide\AssetExamples::isDocumented($endpointId) && $expectedBody !== '') {
    $decodedDocumented = json_decode($expectedBody, true);
    if (is_array($decodedDocumented)) {
        $prettyDocumented = json_encode(
            $decodedDocumented,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        if ($prettyDocumented !== false) {
            $expectedBody = $prettyDocumented;
        }
    }
    $expectedStatus = 200;
    $responseIntro = 'Documented success response.';
} elseif ($assetBatchOne && \App\Services\APIGuide\AssetExamples::isHtml($endpointId)) {
    $expectedBody = \App\Services\APIGuide\AssetExamples::htmlNotice($endpointId);
    $expectedStatus = 200;
    $responseIntro = \App\Services\APIGuide\AssetExamples::htmlNotice($endpointId);
} elseif ($assetBatchOne && \App\Services\APIGuide\AssetExamples::isDownload($endpointId)) {
    $expectedBody = \App\Services\APIGuide\AssetExamples::downloadNotice($endpointId);
    $expectedStatus = 200;
    if ((int) $endpointId === 830) {
        $responseIntro = 'A missing document is HTTP 404 JSON: Document not found. That error is separate from this HTTP 200 file response.';
    } else {
        $responseIntro = 'A missing document is HTTP 404 JSON: Document not found. A missing file is HTTP 404 JSON: File missing on disk. Those errors are separate from this HTTP 200 file response.';
    }
} elseif ($assetBatchOne && \App\Services\APIGuide\AssetExamples::isUnverified($endpointId)) {
    $expectedBody = \App\Services\APIGuide\AssetExamples::failureJson($endpointId);
    $expectedStatus = 409;
    $responseIntro = 'Current source has no success path. This is the HTTP 409 failure.';
} elseif ($assetBatchOne && \App\Services\APIGuide\AssetExamples::usesSimulator($endpointId)) {
    $simulatorJson = \App\Services\APIGuide\AssetExamples::exampleJson($endpointId);
    if ($simulatorJson !== '') {
        $expectedBody = $simulatorJson;
        $expectedStatus = \App\Services\APIGuide\AssetExamples::responseStatus($endpointId);
        if (\App\Services\APIGuide\AssetExamples::isMultiple($endpointId)) {
            $responseIntro = 'Response may vary based on the request or action.';
        } else {
            $responseIntro = 'Returned fields may vary based on available data.';
        }
    }
}
if ($dmsBatchOne && \App\Services\APIGuide\DmsExamples::isDocumented($endpointId) && $expectedBody !== '') {
    $decodedDocumented = json_decode($expectedBody, true);
    if (is_array($decodedDocumented)) {
        $prettyDocumented = json_encode(
            $decodedDocumented,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        if ($prettyDocumented !== false) {
            $expectedBody = $prettyDocumented;
        }
    }
    $expectedStatus = 200;
    $responseIntro = \App\Services\APIGuide\DmsExamples::responseIntro($endpointId);
} elseif ($dmsBatchOne && \App\Services\APIGuide\DmsExamples::isUnverified($endpointId)) {
    $failureJson = \App\Services\APIGuide\DmsExamples::failureJson($endpointId);
    if ($failureJson !== '') {
        $expectedBody = $failureJson;
        $expectedStatus = \App\Services\APIGuide\DmsExamples::responseStatus($endpointId);
        $responseIntro = \App\Services\APIGuide\DmsExamples::responseIntro($endpointId);
    }
} elseif ($dmsBatchOne && \App\Services\APIGuide\DmsExamples::usesSimulator($endpointId)) {
    $simulatorJson = \App\Services\APIGuide\DmsExamples::exampleJson($endpointId);
    if ($simulatorJson !== '') {
        $expectedBody = $simulatorJson;
        $expectedStatus = \App\Services\APIGuide\DmsExamples::responseStatus($endpointId);
        $responseIntro = \App\Services\APIGuide\DmsExamples::responseIntro($endpointId);
    }
}
$showInventoryExample = ($moduleSlug === 'inventory' && $expectedBody !== '');
$showDocumentedExample = (
    $showInventoryExample
    || ($moduleSlug === 'procurement' && $expectedBody !== '' && (
        in_array($endpointId, $procurementVerifiedResponses, true)
        || in_array($endpointId, $procurementMultipleResponses, true)
        || in_array($endpointId, $procurementOpenResponses, true)
    ))
    || ($financeBatchOne && $expectedBody !== '')
    || ($crmBatchOne && $expectedBody !== '')
    || ($salesBatchOne && $expectedBody !== '')
    || ($hrmsBatchOne && $expectedBody !== '')
    || ($assetBatchOne && $expectedBody !== '')
    || ($dmsBatchOne && $expectedBody !== '')
);

$csrfHash = function_exists('csrf_hash') ? (string) csrf_hash() : '';
$csrfName = function_exists('csrf_token') ? (string) csrf_token() : 'rise_csrf_token';
$csrfHeader = function_exists('csrf_header') ? (string) csrf_header() : 'X-CSRF-TOKEN';
$displayAccessType = strtolower(trim((string) ($profileAccessType ?? '')));
$realAccessType = strtolower(trim((string) ($profileRealAccessType ?? '')));
?>

<?php
$breadcrumbModuleName = trim(
    (string) ($endpoint['module_name'] ?? $module['name'] ?? 'API')
);
$breadcrumbSoftwareName = trim(
    (string) ($module['software_name'] ?? '')
);
$breadcrumbGroupName = trim((string) ($endpoint['group_name'] ?? ''));
$breadcrumbGroupSlug = strtolower(trim((string) ($endpoint['group_slug'] ?? '')));
$breadcrumbIsSalesCrm = !empty($module['is_sales_crm_child'])
    || in_array(strtolower($moduleSlug), array('sales', 'crm'), true);
if ($breadcrumbIsSalesCrm && $breadcrumbSoftwareName === '') {
    $breadcrumbSoftwareName = 'Sales & CRM';
}

$breadcrumbModuleUrl = site_url(
    'api-guide/module/' . rawurlencode($moduleSlug)
);
$breadcrumbGroupUrl = $breadcrumbModuleUrl;
if ($breadcrumbGroupSlug !== '') {
    $breadcrumbGroupUrl .= '?group=' . rawurlencode($breadcrumbGroupSlug);
}
$breadcrumbSoftwareUrl = site_url(
    'api-guide/module/sales_crm'
);
?>
<section class="ag-api-doc ag-api-simple-doc">
    <div class="ag-api-breadcrumb">
        <?php if ($breadcrumbIsSalesCrm && $breadcrumbSoftwareName !== ''): ?>
            <a href="<?= esc($breadcrumbSoftwareUrl) ?>">
                <?= esc($breadcrumbSoftwareName) ?>
            </a>
            <span>/</span>
        <?php endif; ?>
        <a href="<?= esc($breadcrumbModuleUrl) ?>">
            <?= esc($breadcrumbModuleName) ?>
        </a>
        <?php if ($breadcrumbGroupName !== ''): ?>
            <span>/</span>
            <a href="<?= esc($breadcrumbGroupUrl) ?>">
                <?= esc($breadcrumbGroupName) ?>
            </a>
        <?php endif; ?>
        <span>/</span>
        <strong><?= esc($endpoint['name'] ?? 'Endpoint') ?></strong>
    </div>

    <div class="ag-api-title-row">
        <div>
            <h1><?= esc($endpoint['name'] ?? 'Endpoint') ?></h1>
            <?php
            $visibleEndpointDescription = trim((string) ($endpoint['description'] ?? ''));
            if ($visibleEndpointDescription !== ''):
            ?>
                <p class="ag-api-description"><?= esc($visibleEndpointDescription) ?></p>
            <?php endif; ?>
        </div>

        <?php if (!empty($endpoint['auth_required'])): ?>
            <span class="ag-auth-pill">Requires Authentication</span>
        <?php endif; ?>
    </div>

    <div class="ag-api-path-card ag-swagger-path-card">
        <span class="ag-method-badge <?= esc(strtolower($method)) ?>"><?= esc($method) ?></span>
        <code><?= esc($path) ?></code>
    </div>

    <!-- PARAMETERS -->
    <?php if (!empty($testerParameters)): ?>
    <section class="ag-simple-api-section">
        <div class="ag-simple-api-section-head">
            <div>
                <h2>Parameters</h2>
            </div>
        </div>

        <div class="ag-simple-param-table">
                <div class="ag-simple-param-row ag-simple-param-header">
                    <span>Name</span>
                    <span>Type / In</span>
                    <span>Value</span>
                </div>

                <?php foreach ($testerParameters as $parameter): ?>
                    <?php
                    $parameterName = trim((string) ($parameter['name'] ?? ''));
                    $parameterLocation = strtolower(trim((string) ($parameter['location'] ?? 'query')));
                    $parameterType = strtolower(trim((string) ($parameter['data_type'] ?? 'string')));
                    $parameterRequired = !empty($parameter['is_required']);
                    $parameterValue = $parameter['_demo_value'] ?? '';
                    $parameterDisplayValue = is_array($parameterValue)
                        ? json_encode(
                            $parameterValue,
                            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                        )
                        : (string) $parameterValue;
                    ?>
                    <div class="ag-simple-param-row">
                        <div>
                            <strong><?= esc($parameterName) ?></strong>
                            <?php if ($parameterRequired): ?><em>required</em><?php elseif ($moduleSlug === 'inventory' || $salesBatchOne || $hrmsBatchOne || $assetBatchOne): ?><em>optional</em><?php endif; ?>
                            <?php if (!empty($parameter['description'])): ?>
                                <small><?= esc($parameter['description']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div>
                            <code><?= esc($parameterType) ?></code>
                            <small><?= esc($parameterLocation) ?></small>
                        </div>

                        <div>
                            <?php if ($parameterLocation === 'body' || $parameterLocation === 'file' || $parameterType === 'file'): ?>
                                <span class="ag-body-param-hint">—</span>
                                <?php if ($parameterLocation !== 'body'): ?>
                                <input
                                    type="hidden"
                                    data-tester-param="1"
                                    data-param-name="<?= esc($parameterName) ?>"
                                    data-param-location="<?= esc($parameterLocation) ?>"
                                    data-param-type="<?= esc($parameterType) ?>"
                                    data-param-required="<?= $parameterRequired ? '1' : '0' ?>"
                                    value="<?= esc($parameterDisplayValue) ?>"
                                >
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="ag-body-param-hint"><?= esc($parameterDisplayValue) ?></span>
                                <input
                                    type="hidden"
                                    data-tester-param="1"
                                    data-param-name="<?= esc($parameterName) ?>"
                                    data-param-location="<?= esc($parameterLocation) ?>"
                                    data-param-type="<?= esc($parameterType) ?>"
                                    data-param-required="<?= $parameterRequired ? '1' : '0' ?>"
                                    value="<?= esc($parameterDisplayValue) ?>"
                                >
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- REQUEST -->
    <section class="ag-simple-api-section">
        <div class="ag-simple-api-section-head">
            <div>
                <h2>Request</h2>
            </div>
        </div>

        <div class="ag-simple-request-console">
            <div class="ag-simple-request-route">
                <span class="ag-method-badge <?= esc(strtolower($method)) ?>"><?= esc($method) ?></span>
                <code><?= esc($demoRequestPath) ?></code>
            </div>

            <?php if ($isWriteMethod || $requestBody !== ''): ?>
                <div style="margin-top:18px;">
                    <strong style="display:block;margin-bottom:8px;"><?=
                        (!empty($procurementFormRequest) || !empty($requestBodyIsMultipart))
                            ? (!empty($requestBodyIsMultipart) ? 'multipart/form-data' : 'Form fields')
                            : 'Request JSON'
                    ?></strong>
                    <pre
                        class="ag-empty-state"
                        style="margin:0;text-align:left;white-space:pre-wrap;font-family:SFMono-Regular,Consolas,Liberation Mono,monospace;line-height:1.6;"
                    ><?= esc($requestBody) ?></pre>
                </div>
                <textarea
                    id="agTesterRawBody"
                    hidden
                    aria-hidden="true"
                    style="display:none!important;"
                ><?= esc($requestBody) ?></textarea>
            <?php endif; ?>

            <div class="ag-simple-request-actions">
                <button
                    class="ag-send"
                    id="agTesterSend"
                    type="button"
                    data-tester-execute="1"
                    data-tester-url="<?= esc($demoTesterUrl) ?>"
                    data-method="<?= esc($method) ?>"
                    data-real-access="<?= esc($realAccessType) ?>"
                    data-display-access="<?= esc($displayAccessType) ?>"
                    data-csrf-name="<?= esc($csrfName) ?>"
                    data-csrf-header="<?= esc($csrfHeader) ?>"
                    data-csrf-hash="<?= esc($csrfHash) ?>"
                    <?php if (!empty($catalogueExecute)): ?>
                    data-catalogue-execute="1"
                    data-module-slug="<?= esc($moduleSlug) ?>"
                    data-endpoint-slug="<?= esc($endpointSlug) ?>"
                    data-doc-example="1"
                    <?php elseif ($showDocumentedExample): ?>data-doc-example="1"<?php endif; ?>
                    <?php if (!empty($procurementFormRequest)): ?>data-content-type="application/x-www-form-urlencoded"<?php elseif (!empty($requestBodyIsMultipart)): ?>data-content-type="multipart/form-data"<?php elseif ($isWriteMethod && $requestBody !== ''): ?>data-content-type="application/json"<?php endif; ?>
                    <?= empty($endpoint['id']) ? 'disabled' : '' ?>
                >
                    Send
                </button>
            </div>
        </div>
    </section>

    <!-- RESPONSE: hidden until Send. The body is filled by the safe simulator. -->
    <section class="ag-simple-api-section" id="agTesterResult" hidden>
        <div class="ag-simple-api-section-head">
            <div>
                <h2>Response</h2>
                
            </div>
        </div>

        <div class="ag-empty-state" id="agTesterWaiting" hidden></div>

        <div class="ag-simple-response-meta" id="agTesterStatusWrap" hidden>
            <strong id="agTesterStatus">Status: —</strong>
        </div>

        <pre class="ag-tester-response ag-simple-live-response" id="agTesterResponse" hidden></pre>
    </section>
</section>
