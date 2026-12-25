<?php

namespace Api\V1\APIGuide;

defined('SYSTEMPATH') || exit('No direct script access allowed');

use App\Controllers\APIGuide\APIGuideBaseController;
use App\Services\APIGuide\APIGuideContractSimulator;
use App\Services\APIGuide\APIGuideEndpointAwareExampleGenerator;
use App\Services\APIGuide\AssetExamples;
use App\Services\APIGuide\CrmExamples;
use App\Services\APIGuide\DmsExamples;
use App\Services\APIGuide\FinanceExamples;
use App\Services\APIGuide\HrmsExamples;
use App\Services\APIGuide\InventoryOpenGetExamples;
use App\Services\APIGuide\ProcurementExamples;
use App\Services\APIGuide\SalesExamples;
use App\Services\APIGuide\APIGuideVisibleDescription;

class APIGuideApiController extends APIGuideBaseController
{
    public function modules()
    {
        $access = $this->requirePortalAccess();

        if ($access !== true) {
            return $access;
        }

        return $this->response->setJSON(
            array(
                'success' => true,
                'data' => $this->getVisibleModules(),
            )
        );
    }

    public function module($slug = '')
    {
        $access = $this->requirePortalAccess();

        if ($access !== true) {
            return $access;
        }

        /*
         * sales_crm is synthetic. Resolve only to sales + crm children.
         * Never treat an unknown slug as an unfiltered catalogue dump.
         */
        $module = $this->findVisibleModule($slug);

        if (empty($module)) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON(
                    array(
                        'success' => false,
                        'message' => 'Module not found.',
                        'data' => array(),
                    )
                );
        }

        if (!empty($module['_denied'])) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON(
                    array(
                        'success' => false,
                        'message' => 'Module access denied.',
                        'data' => array(),
                    )
                );
        }

        return $this->response->setJSON(
            array(
                'success' => true,
                'data' => $module,
            )
        );
    }


    /**
     * Secured Interactive API Tester.
     *
     * The client never supplies a URL/host or permanent credential.
     * The documented endpoint is resolved from api_guide_db, real account
     * access is rechecked, and the same local E-Factor session is used.
     */
    public function execute()
    {
        $access = $this->requirePortalAccess();

        if ($access !== true) {
            return $access;
        }

        $payload = $this->request->getJSON(true);

        if (!is_array($payload)) {
            return $this->testerError(400, 'Tester request must be valid JSON.');
        }

        $moduleSlug = strtolower(trim((string) ($payload['module_slug'] ?? '')));
        $endpointSlug = strtolower(trim((string) ($payload['endpoint_slug'] ?? '')));
        $environment = strtolower(trim((string) ($payload['environment'] ?? 'development')));

        if ($moduleSlug === '' || $endpointSlug === '') {
            return $this->testerError(422, 'Module and endpoint are required.');
        }

        if (
            !preg_match('/^[a-z0-9][a-z0-9_-]*$/', $moduleSlug)
            || !preg_match('/^[a-z0-9][a-z0-9_-]*$/', $endpointSlug)
        ) {
            return $this->testerError(422, 'Invalid module or endpoint identifier.');
        }

        /*
         * EXECUTION ALWAYS USES REAL AUTHORIZATION, NEVER PREVIEW MODE.
         * Visibility is the same catalogue check used for documentation.
         */
        $context = $this->getAPIGuideContext();

        $module = $this->catalogService->module($moduleSlug);

        if (empty($module)) {
            return $this->testerError(404, 'API module was not found.');
        }

        if (!$this->accessService->canAccessCatalogModule($context, $module)) {
            $this->recordAudit(
                'api.test.denied',
                array(
                    'resource_type' => 'module',
                    'resource_id' => (string) ($module['id'] ?? ''),
                    'module_slug' => $moduleSlug,
                    'status' => 'denied',
                    'metadata' => array(
                        'reason' => 'module_access',
                        'environment' => $environment,
                    ),
                )
            );

            return $this->testerError(
                403,
                'This API module is not available for your account.'
            );
        }

        $endpoint = $this->catalogService->endpoint(
            $moduleSlug,
            $endpointSlug
        );

        if (empty($endpoint)) {
            return $this->testerError(404, 'API endpoint was not found.');
        }

        if (!$this->accessService->canAccessCatalogEndpoint($context, $endpoint)) {
            $this->recordAudit(
                'api.test.denied',
                array(
                    'resource_type' => 'endpoint',
                    'resource_id' => (string) ($endpoint['id'] ?? ''),
                    'module_slug' => $moduleSlug,
                    'endpoint_slug' => $endpointSlug,
                    'status' => 'denied',
                    'metadata' => array(
                        'reason' => 'endpoint_access',
                        'method' => (string) ($endpoint['http_method'] ?? ''),
                        'environment' => $environment,
                    ),
                )
            );

            return $this->testerError(
                403,
                'This API endpoint is not available for your account.'
            );
        }

        $method = strtoupper(trim((string) ($endpoint['http_method'] ?? 'GET')));

        $supportedMethods = array(
            'GET', 'HEAD', 'OPTIONS', 'POST', 'PUT', 'PATCH', 'DELETE'
        );

        if (!in_array($method, $supportedMethods, true)) {
            return $this->testerError(
                405,
                'This HTTP method is not supported by the API Guide tester.'
            );
        }

        try {
            $requestData = $this->buildTesterRequest(
                $endpoint,
                isset($payload['parameters']) && is_array($payload['parameters'])
                    ? $payload['parameters']
                    : array(),
                isset($payload['raw_body'])
                    ? (string) $payload['raw_body']
                    : '',
                isset($payload['request_content_type'])
                    ? (string) $payload['request_content_type']
                    : ''
            );
        } catch (\Throwable $e) {
            return $this->testerError(422, $e->getMessage());
        }

        /*
         * API Guide is documentation-only.
         * No tester request is ever sent to a real ERP/business endpoint.
         * The Users module is the one isolated, stateful CRUD demo and stores
         * its temporary data only in the current API Guide session.
         */
        if ($moduleSlug === 'users') {
            try {
                $simulation = $this->executeUsersDemo(
                    $endpointSlug,
                    $method,
                    $requestData
                );
            } catch (\Throwable $e) {
                return $this->testerError(422, $e->getMessage());
            }

            $this->recordAudit(
                'api.demo.test',
                array(
                    'resource_type' => 'endpoint',
                    'resource_id' => (string) ($endpoint['id'] ?? ''),
                    'module_slug' => $moduleSlug,
                    'endpoint_slug' => $endpointSlug,
                    'status' => 'success',
                    'metadata' => array(
                        'method' => $method,
                        'path' => (string) ($requestData['path'] ?? ''),
                        'request_sent' => false,
                        'simulation' => true,
                                ),
                )
            );

            return $this->response
                ->setStatusCode(200)
                ->setJSON(
                    array(
                        'success' => true,
                        'message' => 'Request completed successfully.',
                        'csrf_hash' => function_exists('csrf_hash') ? (string) csrf_hash() : '',
                        'data' => $this->presentCustomerSimulation($simulation),
                    )
                );
        }

        $simulation = $this->buildDocumentationSimulationResult(
            $endpoint,
            $method,
            $requestData
        );

        $this->recordAudit(
            'api.test.preview',
            array(
                'resource_type' => 'endpoint',
                'resource_id' => (string) ($endpoint['id'] ?? ''),
                'module_slug' => $moduleSlug,
                'endpoint_slug' => $endpointSlug,
                'status' => 'success',
                'metadata' => array(
                    'method' => $method,
                    'path' => (string) ($requestData['path'] ?? ''),
                    'request_sent' => false,
                    'simulation' => true,
                    'documentation_only' => true,
                ),
            )
        );

        return $this->response
            ->setStatusCode(200)
            ->setJSON(
                array(
                    'success' => true,
                    'message' => 'Request completed successfully.',
                    'csrf_hash' => function_exists('csrf_hash') ? (string) csrf_hash() : '',
                    'data' => $this->presentCustomerSimulation($simulation),
                )
            );
    }

    /**
     * Customer docs: Simulated Response only. Admin/Developer keep source labels.
     *
     * @param array $simulation
     * @return array
     */
    protected function presentCustomerSimulation(array $simulation)
    {
        if (!$this->isCustomerDocumentationAudience()) {
            return $simulation;
        }

        return (new APIGuideVisibleDescription())->applyCustomerFacingSimulation($simulation);
    }

    /**
     * Customer/developer-facing SAFE demo URL.
     *
     * Examples:
     *   GET    /api-guide/demo/v1/users
     *   GET    /api-guide/demo/v1/users/101
     *   POST   /api-guide/demo/v1/users
     *   PUT    /api-guide/demo/v1/users/101
     *   DELETE /api-guide/demo/v1/users/101
     *   POST   /api-guide/demo/v1/crm/leads/1001/create-opportunity
     *
     * It matches only API Guide catalogue metadata and NEVER dispatches
     * to the documented /api/v1/... controller.
     */
    public function demo($moduleSlug = '', $remainingPath = '', ...$extraPath)
    {
        $access = $this->requirePortalAccess();

        if ($access !== true) {
            return $access;
        }

        $moduleSlug = strtolower(trim((string) $moduleSlug));

        /*
         * CodeIgniter may expand a (:any) wildcard containing slashes into
         * multiple controller arguments. Rebuild the complete path here so
         * deeper endpoints such as:
         *
         * /finance/erp/requests/sync
         * /crm/leads/1001/qualify
         * /hrms/.../.../...
         *
         * are matched against the API Guide catalogue correctly.
         */
        $remainingParts = array();

        $firstRemaining = trim((string) $remainingPath, '/');
        if ($firstRemaining !== '') {
            $remainingParts[] = $firstRemaining;
        }

        foreach ($extraPath as $pathPart) {
            $pathPart = trim((string) $pathPart, '/');

            if ($pathPart !== '') {
                $remainingParts[] = $pathPart;
            }
        }

        $remainingPath = implode('/', $remainingParts);

        if (
            $moduleSlug === ''
            || !preg_match('/^[a-z0-9][a-z0-9_-]*$/', $moduleSlug)
        ) {
            return $this->testerError(422, 'Invalid API Guide module.');
        }

        $context = $this->getAPIGuideContext();

        $module = $this->catalogService->module($moduleSlug);

        if (empty($module)) {
            return $this->testerError(404, 'API module was not found.');
        }

        if (!$this->accessService->canAccessCatalogModule($context, $module)) {
            return $this->testerError(
                403,
                'This API module is not available for your account.'
            );
        }

        $method = strtoupper(trim((string) $this->request->getMethod()));

        if ($method === '') {
            $method = 'GET';
        }

        if (!in_array(
            $method,
            array('GET', 'HEAD', 'OPTIONS', 'POST', 'PUT', 'PATCH', 'DELETE'),
            true
        )) {
            return $this->testerError(
                405,
                'This HTTP method is not supported by the API Guide tester.'
            );
        }

        $requestPath = '/api/v1/' . $moduleSlug;

        if ($remainingPath !== '') {
            $requestPath .= '/' . $remainingPath;
        }

        $matchedSummary = array();
        $endpoints = isset($module['endpoints']) && is_array($module['endpoints'])
            ? $module['endpoints']
            : array();

        foreach ($endpoints as $candidate) {
            if (!is_array($candidate)) {
                continue;
            }

            if (
                strtoupper(trim((string) ($candidate['http_method'] ?? 'GET')))
                !== $method
            ) {
                continue;
            }

            $templatePath = trim((string) ($candidate['path'] ?? ''));

            if (
                $templatePath !== ''
                && $this->apiGuideDemoPathMatches($templatePath, $requestPath)
            ) {
                $matchedSummary = $candidate;
                break;
            }
        }

        if (empty($matchedSummary)) {
            return $this->testerError(
                404,
                'No API matches this test URL and HTTP method.'
            );
        }

        $endpointSlug = trim((string) ($matchedSummary['slug'] ?? ''));

        if ($endpointSlug === '') {
            return $this->testerError(
                404,
                'The matching API catalogue entry has no endpoint identifier.'
            );
        }

        $endpoint = $this->catalogService->endpoint(
            $moduleSlug,
            $endpointSlug
        );

        if (empty($endpoint)) {
            return $this->testerError(404, 'API endpoint was not found.');
        }

        if (!$this->accessService->canAccessCatalogEndpoint($context, $endpoint)) {
            return $this->testerError(
                403,
                'This API endpoint is not available for your account.'
            );
        }

        $rawBody = trim((string) $this->request->getBody());
        $body = array();
        $endpointId = (int) ($endpoint['id'] ?? 0);
        $requestContentType = strtolower(trim((string) $this->request->getHeaderLine('Content-Type')));
        $detectedContentType = $this->detectTesterRequestContentType(
            $endpoint,
            $rawBody,
            $requestContentType
        );

        if ($rawBody !== '') {
            if ($endpointId === 155
                || strpos($detectedContentType, 'application/x-www-form-urlencoded') === 0
            ) {
                $decoded = json_decode($rawBody, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $body = $decoded;
                } else {
                    $form = array();
                    parse_str($rawBody, $form);
                    if ($endpointId === 155
                        && (!is_array($form) || !array_key_exists('quotation_id', $form))
                    ) {
                        return $this->testerError(
                            422,
                            'Form field quotation_id is required.'
                        );
                    }
                    $body = is_array($form) ? $form : array();
                }
            } elseif (strpos($detectedContentType, 'multipart/form-data') === 0) {
                // Documentation Send never uploads real files. Body fields come
                // from catalogue parameter demos; MIME preview is display-only.
                $body = $this->multipartDemoFieldsFromEndpoint($endpoint);
            } else {
                $decoded = json_decode($rawBody, true);

                if (
                    json_last_error() !== JSON_ERROR_NONE
                    || !is_array($decoded)
                ) {
                    return $this->testerError(
                        422,
                        'Request body must be valid JSON.'
                    );
                }

                $body = $decoded;
            }
        }

        $query = $this->request->getGet();

        if (!is_array($query)) {
            $query = array();
        }

        $requestData = array(
            'path' => $requestPath,
            'query' => $query,
            'headers' => array(),
            'body' => $body,
        );

        /*
         * SAFETY:
         * - Users/Test APIs => session-only dummy CRUD.
         * - ERP/module APIs => documentation simulation only.
         * - No real /api/v1 controller/service/model/business DB is called.
         */
        if ($moduleSlug === 'users') {
            try {
                $simulation = $this->executeUsersDemo(
                    $endpointSlug,
                    $method,
                    $requestData
                );
            } catch (\Throwable $e) {
                return $this->testerError(422, $e->getMessage());
            }
        } else {
            $simulation = $this->buildDocumentationSimulationResult(
                $endpoint,
                $method,
                $requestData
            );
        }

        return $this->apiGuideDemoResponse($simulation);
    }

    protected function apiGuideDemoPathMatches($templatePath, $actualPath)
    {
        $templatePath = trim((string) $templatePath);
        $actualPath = trim((string) $actualPath);

        if ($templatePath === '' || $actualPath === '') {
            return false;
        }

        $templateOnly = parse_url($templatePath, PHP_URL_PATH);
        $actualOnly = parse_url($actualPath, PHP_URL_PATH);

        if (is_string($templateOnly) && $templateOnly !== '') {
            $templatePath = rawurldecode($templateOnly);
        }

        if (is_string($actualOnly) && $actualOnly !== '') {
            $actualPath = rawurldecode($actualOnly);
        }

        $templatePath = '/' . trim($templatePath, '/');
        $actualPath = '/' . trim($actualPath, '/');

        $tokens = array();

        $prepared = preg_replace_callback(
            '/\{[^}]+\}/',
            function ($matches) use (&$tokens) {
                $token = '__AG_PARAM_' . count($tokens) . '__';
                $tokens[] = $token;
                return $token;
            },
            $templatePath
        );

        $pattern = preg_quote((string) $prepared, '#');

        foreach ($tokens as $token) {
            $pattern = str_replace(
                preg_quote($token, '#'),
                '[^/]+',
                $pattern
            );
        }

        return preg_match('#^' . $pattern . '$#', $actualPath) === 1;
    }

    /**
     * Return only the documented/simulated API body.
     * Internal API Guide fields never appear to customers/developers.
     */
    protected function apiGuideDemoResponse(array $simulation)
    {
        $statusCode = (int) ($simulation['status_code'] ?? 200);

        if ($statusCode <= 0) {
            $statusCode = 200;
        }

        $contentType = trim(
            (string) ($simulation['content_type'] ?? 'application/json')
        );

        if ($contentType === '') {
            $contentType = 'application/json';
        }

        $body = isset($simulation['body'])
            ? (string) $simulation['body']
            : '';

        if ($statusCode === 204) {
            return $this->response
                ->setStatusCode(204)
                ->setBody('');
        }

        if (
            stripos($contentType, 'application/json') !== false
            || stripos($contentType, '+json') !== false
        ) {
            $decoded = json_decode($body, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return $this->response
                    ->setStatusCode($statusCode)
                    ->setJSON($decoded);
            }
        }

        return $this->response
            ->setStatusCode($statusCode)
            ->setContentType($contentType)
            ->setBody($body);
    }


    protected function buildDocumentationSimulationResult(
        array $endpoint,
        $method,
        array $requestData
    ) {
        $moduleSlug = strtolower(trim((string) ($endpoint['module_slug'] ?? '')));

        /*
         * Customer Support uses the shared success-preview simulator:
         * documented 2xx first, else in-memory illustration. Auth remains
         * documented on the endpoint and does not replace the Send preview.
         * Nothing is written to ag_responses / ag_parameters.
         */
        if ($moduleSlug === 'customer-support') {
            return $this->buildCustomerSupportContractSimulation(
                $endpoint,
                $method,
                $requestData
            );
        }

        return $this->buildCatalogueDocumentationSimulation(
            $endpoint,
            $method,
            $requestData
        );
    }

    /**
     * Strict catalogue contract simulation (Customer Support).
     *
     * @param array<string, mixed> $endpoint
     * @param array<string, mixed> $requestData
     * @return array<string, mixed>
     */
    protected function buildCustomerSupportContractSimulation(
        array $endpoint,
        $method,
        array $requestData
    ) {
        $simulated = (new APIGuideContractSimulator())->simulate(
            $endpoint,
            $method,
            $requestData
        );
        $statusCode = (int) ($simulated['status_code'] ?? 0);
        $contentType = trim((string) ($simulated['content_type'] ?? 'application/json'));
        if ($contentType === '') {
            $contentType = 'application/json';
        }
        $exampleBody = (string) ($simulated['body'] ?? '');

        $previewBody = isset($requestData['body']) && is_array($requestData['body'])
            ? $requestData['body']
            : array();

        // Consume saved contract_source tags when present. Never claim inferred
        // or illustrative CS bodies are verified. Keep CS safety: no live calls.
        $responseLabel = 'Simulated / Illustrative';
        $responseSource = 'catalogue_contract';
        $responseDisclaimer = APIGuideEndpointAwareExampleGenerator::DISCLAIMER;
        $contractVerified = false;
        if (!empty($simulated['response_label'])) {
            $responseLabel = (string) $simulated['response_label'];
        }
        if (!empty($simulated['response_source'])) {
            $responseSource = (string) $simulated['response_source'];
        }
        if (array_key_exists('response_disclaimer', $simulated)) {
            $responseDisclaimer = (string) $simulated['response_disclaimer'];
        }
        if (array_key_exists('contract_verified', $simulated)) {
            $contractVerified = !empty($simulated['contract_verified']);
        }

        if ((int) $statusCode === 204) {
            $exampleBody = '';
            $contentType = '';
        }

        return array(
            'simulation' => true,
            'documentation_preview' => true,
            'contract_complete' => !empty($simulated['contract_complete']),
            'response_label' => $responseLabel,
            'response_source' => $responseSource,
            'response_disclaimer' => $responseDisclaimer,
            'contract_verified' => $contractVerified,
            'demo' => false,
            'request_valid' => !empty($simulated['request_valid']),
            'request_sent' => false,
            'real_project_changed' => false,
            'method' => strtoupper((string) $method),
            'path' => (string) ($requestData['path'] ?? ''),
            'environment' => 'api-guide-demo',
            'status_code' => $statusCode,
            'duration_ms' => 0,
            'content_type' => $contentType,
            'body' => $exampleBody,
            'truncated' => false,
            'request_preview' => array(
                'query' => isset($requestData['query']) && is_array($requestData['query'])
                    ? $requestData['query']
                    : array(),
                'headers' => isset($requestData['headers']) && is_array($requestData['headers'])
                    ? $requestData['headers']
                    : array(),
                'body' => $previewBody,
            ),
        );
    }

    /**
     * Pre-regression documentation demo for Sales, CRM and other catalogue software.
     * Prefer stored example_json; then module example helpers; then runtime-only
     * illustrative JSON. Does not invent or store verified contracts.
     *
     * @param array<string, mixed> $endpoint
     * @param array<string, mixed> $requestData
     * @return array<string, mixed>
     */
    protected function buildCatalogueDocumentationSimulation(
        array $endpoint,
        $method,
        array $requestData
    ) {
        $responses = isset($endpoint['responses']) && is_array($endpoint['responses'])
            ? $endpoint['responses']
            : array();

        $selected = array();

        foreach ($responses as $response) {
            if (!is_array($response)) {
                continue;
            }

            $statusCode = (int) ($response['status_code'] ?? 0);

            if ($statusCode >= 200 && $statusCode < 400) {
                $selected = $response;
                break;
            }

            if (empty($selected)) {
                $selected = $response;
            }
        }

        $statusCode = !empty($selected)
            ? (int) ($selected['status_code'] ?? 200)
            : 200;

        if ($statusCode <= 0) {
            $statusCode = 200;
        }

        $contentType = !empty($selected['content_type'])
            ? (string) $selected['content_type']
            : 'application/json';

        $exampleBody = trim((string) ($selected['example_json'] ?? ''));
        $selectedDescription = trim((string) ($selected['description'] ?? ''));
        $generator = new APIGuideEndpointAwareExampleGenerator();
        $needsInMemory = $exampleBody === ''
            || $generator->isLowInformation($exampleBody, $selectedDescription);

        if ($needsInMemory) {
            // Runtime-only illustration. Never writes ag_responses / ag_parameters.
            $generated = $generator->generate(array(
                'method' => strtoupper((string) $method),
                'path' => (string) ($requestData['path'] ?? ($endpoint['path'] ?? '')),
                'name' => (string) ($endpoint['name'] ?? ''),
                'status_code' => $statusCode >= 200 && $statusCode < 300
                    ? $statusCode
                    : (strtoupper((string) $method) === 'POST' ? 201 : 200),
                'existing_json' => $exampleBody !== '' ? $exampleBody : null,
                'module_slug' => strtolower(trim((string) ($endpoint['module_slug'] ?? ''))),
            ));
            $exampleBody = trim((string) ($generated['json'] ?? ''));
            if ($exampleBody === '') {
                $demoBody = $this->buildSafeDocumentationDemoBody(
                    $endpoint,
                    $method,
                    $requestData
                );
                $encoded = json_encode(
                    $demoBody,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                );
                $exampleBody = $encoded !== false ? $encoded : '{}';
            }
            if ($statusCode < 200 || $statusCode >= 300) {
                $statusCode = strtoupper((string) $method) === 'POST' ? 201 : 200;
            }
        }

        $openEndpointId = (int) ($endpoint['id'] ?? 0);
        if (
            strtoupper((string) $method) === 'GET'
            && InventoryOpenGetExamples::isOpen($openEndpointId)
        ) {
            $simulatorJson = InventoryOpenGetExamples::exampleJson($openEndpointId);
            if ($simulatorJson !== '') {
                $exampleBody = $simulatorJson;
                $statusCode = 200;
                $contentType = 'application/json';
            }
        }

        if (ProcurementExamples::usesSimulator($openEndpointId)) {
            $simulatorJson = ProcurementExamples::exampleJson($openEndpointId);
            if ($simulatorJson !== '') {
                $exampleBody = $simulatorJson;
                $statusCode = 200;
                $contentType = 'application/json';
            }
        }

        if (FinanceExamples::usesSimulator($openEndpointId)) {
            $simulatorJson = FinanceExamples::exampleJson($openEndpointId);
            if ($simulatorJson !== '') {
                $exampleBody = $simulatorJson;
                $statusCode = FinanceExamples::successStatus($openEndpointId);
                $contentType = 'application/json';
            }
        }

        if (CrmExamples::isCsvExport($openEndpointId)) {
            $csvExample = CrmExamples::csvExample($openEndpointId);
            if ($csvExample !== '') {
                $exampleBody = $csvExample;
                $statusCode = 200;
                $contentType = 'text/csv; charset=UTF-8';
            }
        }

        if (CrmExamples::usesSimulator($openEndpointId)) {
            $simulatorJson = CrmExamples::exampleJson($openEndpointId);
            if ($simulatorJson !== '') {
                $exampleBody = $simulatorJson;
                $statusCode = 200;
                $contentType = 'application/json';
            }
        }

        if (SalesExamples::isCsvExport($openEndpointId)) {
            $csvExample = SalesExamples::csvExample($openEndpointId);
            if ($csvExample !== '') {
                $exampleBody = $csvExample;
                $statusCode = 200;
                $contentType = 'text/csv; charset=utf-8';
            }
        }

        if (SalesExamples::usesSimulator($openEndpointId)) {
            $simulatorJson = SalesExamples::exampleJson($openEndpointId);
            if ($simulatorJson !== '') {
                $exampleBody = $simulatorJson;
                $statusCode = SalesExamples::responseStatus($openEndpointId);
                $contentType = 'application/json';
            }
        }

        $hrmsPath = (string) ($endpoint['path'] ?? ($requestData['path'] ?? ''));
        $hrmsMethod = strtoupper((string) ($method !== '' ? $method : ($endpoint['http_method'] ?? 'GET')));
        if (
            strtolower(trim((string) ($endpoint['module_slug'] ?? ''))) === 'hrms'
            || HrmsExamples::isGuidePage($openEndpointId, $hrmsMethod, $hrmsPath)
        ) {
            $hrmsCanonicalId = HrmsExamples::resolveCanonicalId(
                $openEndpointId,
                $hrmsMethod,
                $hrmsPath
            );
            $hrmsDisplay = HrmsExamples::displayExampleJson(
                $openEndpointId,
                $hrmsMethod,
                $hrmsPath,
                $exampleBody
            );
            if ($hrmsDisplay !== '') {
                $exampleBody = $hrmsDisplay;
                if (HrmsExamples::isHtml($hrmsCanonicalId)) {
                    $statusCode = 200;
                    $contentType = 'text/html';
                } elseif (HrmsExamples::isDownload($hrmsCanonicalId)) {
                    $statusCode = 200;
                    $contentType = 'application/octet-stream';
                } elseif (HrmsExamples::isCsv($hrmsCanonicalId)) {
                    $statusCode = 200;
                    $contentType = 'text/csv; charset=UTF-8';
                } else {
                    $helperStatus = HrmsExamples::responseStatus($hrmsCanonicalId);
                    if (
                        $helperStatus >= 200
                        && $helperStatus < 300
                        && $statusCode >= 200
                        && $statusCode < 300
                    ) {
                        // Keep the catalogue success status (200, 201, 202, 204).
                    } else {
                        $statusCode = $helperStatus;
                    }
                    $contentType = 'application/json';
                }
            }
        }

        if (AssetExamples::isHtml($openEndpointId)) {
            $exampleBody = AssetExamples::htmlNotice($openEndpointId);
            $statusCode = 200;
            $contentType = 'text/html; charset=UTF-8';
        } elseif (AssetExamples::isDownload($openEndpointId)) {
            $exampleBody = AssetExamples::downloadNotice($openEndpointId);
            $statusCode = 200;
            $contentType = 'application/octet-stream';
        } elseif (AssetExamples::isUnverified($openEndpointId)) {
            $exampleBody = AssetExamples::failureJson($openEndpointId);
            $statusCode = 409;
            $contentType = 'application/json';
        } elseif (AssetExamples::usesSimulator($openEndpointId)) {
            $simulatorJson = AssetExamples::exampleJson($openEndpointId);
            if ($simulatorJson !== '') {
                $exampleBody = $simulatorJson;
                $statusCode = AssetExamples::responseStatus($openEndpointId);
                $contentType = 'application/json';
            }
        }

        if (DmsExamples::isUnverified($openEndpointId)) {
            $failureJson = DmsExamples::failureJson($openEndpointId);
            if ($failureJson !== '') {
                $exampleBody = $failureJson;
                $statusCode = DmsExamples::responseStatus($openEndpointId);
                $contentType = 'application/json';
            }
        } elseif (DmsExamples::usesSimulator($openEndpointId)) {
            $simulatorJson = DmsExamples::exampleJson($openEndpointId);
            if ($simulatorJson !== '') {
                $exampleBody = $simulatorJson;
                $statusCode = DmsExamples::responseStatus($openEndpointId);
                $contentType = 'application/json';
            }
        }

        $previewBody = isset($requestData['body']) && is_array($requestData['body'])
            ? $requestData['body']
            : array();
        if (
            strtolower((string) ($endpoint['module_slug'] ?? '')) === 'asset-management'
            && strtoupper((string) $method) === 'POST'
            && $previewBody === array()
        ) {
            $previewBody = new \stdClass();
        }

        // Prefer honest contract-source labels for ZIP-imported response metadata.
        // Previously imported endpoints without tags keep "Simulated / Illustrative".
        $responseLabel = 'Simulated / Illustrative';
        $responseSource = 'catalogue_demo';
        $responseDisclaimer = APIGuideEndpointAwareExampleGenerator::DISCLAIMER;
        $contractVerified = false;
        $selectedDescription = is_array($selected)
            ? trim((string) ($selected['description'] ?? ''))
            : '';
        if ($selectedDescription !== '') {
            $builder = new \App\Services\APIGuide\APIGuideResponseContractBuilder();
            $source = $builder->sourceFromDescription($selectedDescription);
            if ($source !== '') {
                $labels = $builder->simulatorLabelsFromDescription($selectedDescription);
                $responseLabel = $labels['response_label'];
                $responseSource = $labels['response_source'];
                $contractVerified = !empty($labels['contract_verified']);
                $responseDisclaimer = (string) ($labels['response_disclaimer'] ?? '');
            }
        }

        if ((int) $statusCode === 204) {
            $exampleBody = '';
            $contentType = '';
        }

        return array(
            'simulation' => true,
            'documentation_preview' => true,
            'contract_complete' => true,
            'response_label' => $responseLabel,
            'response_source' => $responseSource,
            'response_disclaimer' => $responseDisclaimer,
            'contract_verified' => $contractVerified,
            'demo' => false,
            'request_valid' => true,
            'request_sent' => false,
            'real_project_changed' => false,
            'method' => strtoupper((string) $method),
            'path' => (string) ($requestData['path'] ?? ''),
            'environment' => 'api-guide-demo',
            'status_code' => $statusCode,
            'duration_ms' => 0,
            'content_type' => $contentType,
            'body' => $exampleBody,
            'truncated' => false,
            'request_preview' => array(
                'query' => isset($requestData['query']) && is_array($requestData['query'])
                    ? $requestData['query']
                    : array(),
                'headers' => isset($requestData['headers']) && is_array($requestData['headers'])
                    ? $requestData['headers']
                    : array(),
                'body' => $previewBody,
            ),
        );
    }

    /**
     * Runtime-only illustrative demo body. Never persisted to ag_responses.
     *
     * @param array<string, mixed> $endpoint
     * @param array<string, mixed> $requestData
     * @return array<string, mixed>
     */
    protected function buildSafeDocumentationDemoBody(
        array $endpoint,
        $method,
        array $requestData
    ) {
        $method = strtoupper(trim((string) $method));
        $moduleSlug = strtolower(trim((string) ($endpoint['module_slug'] ?? '')));
        $endpointName = trim((string) ($endpoint['name'] ?? 'API request'));
        $endpointSlug = strtolower(trim((string) ($endpoint['slug'] ?? '')));
        $path = (string) ($requestData['path'] ?? '');
        $query = isset($requestData['query']) && is_array($requestData['query'])
            ? $requestData['query']
            : array();
        $body = isset($requestData['body']) && is_array($requestData['body'])
            ? $requestData['body']
            : array();

        $record = $this->safeDemoRecord(
            $moduleSlug,
            $endpointName,
            $endpointSlug,
            $path,
            $body
        );

        if (in_array($method, array('GET', 'HEAD', 'OPTIONS'), true)) {
            if ($this->looksLikeCollectionEndpoint($endpointName, $endpointSlug, $path)) {
                $second = $this->offsetSafeDemoRecord($record);

                $result = array(
                    'success' => true,
                    'data' => array($record, $second),
                    'count' => 2,
                );

                if (!empty($query)) {
                    $result['query'] = $query;
                }

                return $result;
            }

            return array(
                'success' => true,
                'data' => $record,
            );
        }

        if ($method === 'DELETE') {
            return array(
                'success' => true,
                'message' => $endpointName . ' completed successfully.',
                'data' => array(
                    'deleted' => true,
                    'id' => $this->safeDemoIdFromPath($path),
                ),
            );
        }

        return array(
            'success' => true,
            'message' => $endpointName . ' completed successfully.',
            'data' => $record,
        );
    }

    /**
     * @param array<string, mixed> $requestBody
     * @return array<string, mixed>
     */
    protected function safeDemoRecord(
        $moduleSlug,
        $endpointName,
        $endpointSlug,
        $path,
        array $requestBody
    ) {
        $moduleSlug = strtolower(trim((string) $moduleSlug));
        $endpointName = trim((string) $endpointName);
        $endpointSlug = strtolower(trim((string) $endpointSlug));

        if ($moduleSlug === 'crm') {
            if ($endpointSlug === 'post-leads') {
                $record = array(
                    'lead_id' => 1001,
                    'name' => 'Aarav Mehta',
                    'company' => 'Karat Infinity Pvt Ltd',
                    'email' => 'aarav.mehta@example.com',
                    'phone' => '+91 98765 43210',
                    'status' => 'new',
                );
            } elseif ($endpointSlug === 'post-leads-leadid-qualify') {
                $record = array(
                    'lead_id' => $this->safeDemoIdFromPath($path, 1001),
                    'qualification_status' => 'Qualified',
                    'score' => 82,
                    'threshold' => 70,
                    'completed_parameters' => 6,
                    'missing_parameters' => array(),
                );
            } elseif ($endpointSlug === 'post-leads-leadid-create-opportunity') {
                $record = array(
                    'opportunity_id' => 7101,
                    'name' => 'Enterprise CRM Expansion',
                    'lead_id' => $this->safeDemoIdFromPath($path, 1001),
                    'stage' => 'Qualification',
                    'amount' => 125000,
                    'currency' => 'INR',
                    'status' => 'Open',
                );
            } elseif ($endpointSlug === 'post-leads-leadid-status') {
                $record = array(
                    'lead_id' => $this->safeDemoIdFromPath($path, 1001),
                    'status' => 'Nurture',
                );
            } elseif (strpos($endpointSlug, 'opportun') !== false) {
                $record = array(
                    'opportunity_id' => $this->safeDemoIdFromPath($path, 7101),
                    'name' => 'Enterprise CRM Expansion',
                    'stage' => 'Qualification',
                    'amount' => 125000,
                    'currency' => 'INR',
                    'status' => 'Open',
                );
            } elseif (strpos($endpointSlug, 'lead') !== false) {
                $record = array(
                    'lead_id' => $this->safeDemoIdFromPath($path, 1001),
                    'name' => 'Aarav Mehta',
                    'company' => 'Karat Infinity Pvt Ltd',
                    'email' => 'aarav.mehta@example.com',
                    'phone' => '+91 98765 43210',
                    'status' => 'Qualified',
                );
            } else {
                $record = array(
                    'id' => 7001,
                    'name' => 'Enterprise Account',
                    'status' => 'active',
                );
            }
        } elseif ($moduleSlug === 'hrms') {
            $record = array(
                'employee_id' => $this->safeDemoIdFromPath($path, 2001),
                'employee_code' => 'EMP-2001',
                'name' => 'Ananya Rao',
                'department' => 'Engineering',
                'status' => 'active',
            );
        } elseif ($moduleSlug === 'finance') {
            $record = array(
                'id' => $this->safeDemoIdFromPath($path, 5001),
                'reference' => 'FIN-1001',
                'amount' => 12500.50,
                'currency' => 'INR',
                'status' => 'posted',
            );
        } elseif ($moduleSlug === 'inventory') {
            $record = array(
                'item_id' => $this->safeDemoIdFromPath($path, 3001),
                'item_code' => 'ITEM-1001',
                'item_name' => 'Industrial Gateway Controller',
                'quantity' => 10,
                'status' => 'active',
            );
        } elseif ($moduleSlug === 'procurement') {
            $record = array(
                'id' => $this->safeDemoIdFromPath($path, 4001),
                'po_number' => 'PO-1001',
                'supplier' => 'Nova Components Pvt Ltd',
                'total' => 48500.00,
                'currency' => 'INR',
                'status' => 'approved',
            );
        } elseif ($moduleSlug === 'dms') {
            $record = array(
                'document_id' => $this->safeDemoIdFromPath($path, 6001),
                'title' => 'Vendor Agreement',
                'category' => 'General',
                'reference' => 'DOC-1001',
                'status' => 'active',
            );
        } elseif (
            $moduleSlug === 'asset'
            || $moduleSlug === 'assets'
            || $moduleSlug === 'asset-management'
        ) {
            $record = array(
                'asset_id' => $this->safeDemoIdFromPath($path, 8001),
                'asset_code' => 'AST-1001',
                'name' => 'Dell Latitude 5450',
                'location' => 'Head Office',
                'status' => 'active',
            );
        } else {
            $record = array(
                'id' => $this->safeDemoIdFromPath($path, 1001),
                'name' => $endpointName !== '' ? $endpointName : 'Enterprise Record',
                'status' => 'active',
            );
        }

        if (!empty($requestBody) && $moduleSlug !== 'crm') {
            foreach ($requestBody as $key => $value) {
                if (
                    is_string($key)
                    && $key !== ''
                    && !in_array($key, array('password', 'token', 'secret', 'api_key'), true)
                ) {
                    $record[$key] = $value;
                }
            }
        }

        return $record;
    }

    protected function looksLikeCollectionEndpoint($endpointName, $endpointSlug, $path)
    {
        $haystack = strtolower(
            trim((string) $endpointName) . ' '
            . trim((string) $endpointSlug)
        );

        foreach (array('list', 'search', 'lookup', 'index', 'all', 'catalog') as $word) {
            if (strpos($haystack, $word) !== false) {
                return true;
            }
        }

        return strpos((string) $path, '{') === false
            && preg_match('#/(users|items|employees|orders|tickets|documents|assets)$#i', (string) $path);
    }

    protected function safeDemoIdFromPath($path, $fallback = 101)
    {
        if (preg_match('#/(\d+)(?:/|$)#', (string) $path, $matches)) {
            return (int) $matches[1];
        }

        return (int) $fallback;
    }

    /**
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    protected function offsetSafeDemoRecord(array $record)
    {
        foreach ($record as $key => $value) {
            if (
                is_int($value)
                && (
                    $key === 'id'
                    || substr((string) $key, -3) === '_id'
                )
            ) {
                $record[$key] = $value + 1;
                continue;
            }

            if (is_string($value) && strpos($key, 'code') !== false) {
                $record[$key] = $value . '-02';
            }
        }

        if (isset($record['name']) && is_string($record['name'])) {
            $record['name'] .= ' 2';
        }

        return $record;
    }


    protected function executeUsersDemo($endpointSlug, $method, array $requestData)
    {
        $endpointSlug = strtolower(trim((string) $endpointSlug));
        $method = strtoupper(trim((string) $method));
        $session = \Config\Services::session();
        $key = 'ag_users_crud_demo_rows';
        $versionKey = 'ag_users_crud_seed_version';
        $seedVersion = 2;
        $rows = $session->get($key);
        $currentSeedVersion = (int) $session->get($versionKey);

        if (!is_array($rows) || $currentSeedVersion !== $seedVersion) {
            $rows = array(
                101 => array(
                    'id' => 101,
                    'name' => 'Arjun Mehta',
                    'email' => 'arjun.mehta@example.com',
                    'role' => 'customer',
                    'status' => 'active',
                ),
                102 => array(
                    'id' => 102,
                    'name' => 'Neha Sharma',
                    'email' => 'neha.sharma@example.com',
                    'role' => 'developer',
                    'status' => 'active',
                ),
                103 => array(
                    'id' => 103,
                    'name' => 'Rohan Verma',
                    'email' => 'rohan.verma@example.com',
                    'role' => 'admin',
                    'status' => 'active',
                ),
            );

            $session->set($key, $rows);
            $session->set($versionKey, $seedVersion);
        }

        $body = isset($requestData['body']) && is_array($requestData['body'])
            ? $requestData['body']
            : array();
        $path = (string) ($requestData['path'] ?? '');
        $query = isset($requestData['query']) && is_array($requestData['query'])
            ? $requestData['query']
            : array();
        $statusCode = 200;
        $resultBody = array();

        if ($endpointSlug === 'list-users' && $method === 'GET') {
            $resultBody = array(
                'success' => true,
                    'data' => array_values($rows),
                'count' => count($rows),
                'query' => $query,
            );
        } elseif ($endpointSlug === 'get-user' && $method === 'GET') {
            $id = $this->usersDemoIdFromPath($path);
            if ($id <= 0 || !isset($rows[$id])) {
                $statusCode = 404;
                $resultBody = array(
                    'success' => false,
                            'message' => 'User not found.',
                );
            } else {
                $resultBody = array(
                    'success' => true,
                            'data' => $rows[$id],
                );
            }
        } elseif ($endpointSlug === 'create-user' && $method === 'POST') {
            $name = trim((string) ($body['name'] ?? ($body['display_name'] ?? 'Arjun Mehta')));
            $email = trim((string) ($body['email'] ?? ''));
            $role = strtolower(trim((string) ($body['role'] ?? 'customer')));

            if ($name === '') {
                throw new \RuntimeException('User name is required.');
            }

            if ($email === '') {
                $email = 'user' . (count($rows) + 1) . '@example.com';
            }

            if (!in_array($role, array('customer', 'developer', 'admin'), true)) {
                $role = 'customer';
            }

            $nextId = empty($rows) ? 101 : (max(array_keys($rows)) + 1);
            $rows[$nextId] = array(
                'id' => $nextId,
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'status' => 'active',
            );
            $session->set($key, $rows);
            $statusCode = 201;
            $resultBody = array(
                'success' => true,
                    'message' => 'User created successfully.',
                'data' => $rows[$nextId],
            );
        } elseif ($endpointSlug === 'update-user' && in_array($method, array('PUT', 'PATCH'), true)) {
            $id = $this->usersDemoIdFromPath($path);

            if ($id <= 0 || !isset($rows[$id])) {
                $statusCode = 404;
                $resultBody = array(
                    'success' => false,
                            'message' => 'User not found.',
                );
            } else {
                foreach (array('name', 'email', 'status') as $field) {
                    if (array_key_exists($field, $body) && trim((string) $body[$field]) !== '') {
                        $rows[$id][$field] = trim((string) $body[$field]);
                    }
                }

                if (array_key_exists('role', $body)) {
                    $role = strtolower(trim((string) $body['role']));
                    if (in_array($role, array('customer', 'developer', 'admin'), true)) {
                        $rows[$id]['role'] = $role;
                    }
                }

                $session->set($key, $rows);
                $resultBody = array(
                    'success' => true,
                            'message' => 'User updated successfully.',
                    'data' => $rows[$id],
                );
            }
        } elseif ($endpointSlug === 'delete-user' && $method === 'DELETE') {
            $id = $this->usersDemoIdFromPath($path);

            if ($id <= 0 || !isset($rows[$id])) {
                $statusCode = 404;
                $resultBody = array(
                    'success' => false,
                            'message' => 'User not found.',
                );
            } else {
                $deleted = $rows[$id];
                unset($rows[$id]);
                $session->set($key, $rows);
                $resultBody = array(
                    'success' => true,
                            'message' => 'User deleted successfully.',
                    'data' => $deleted,
                );
            }
        } else {
            throw new \RuntimeException(
                'This Users API is not one of the five configured CRUD test operations.'
            );
        }

        $bodyJson = json_encode(
            $resultBody,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return array(
            'simulation' => true,
            'request_valid' => true,
            'request_sent' => false,
            'real_project_changed' => false,
            'method' => $method,
            'path' => $path,
            'environment' => 'api-guide-demo',
            'status_code' => $statusCode,
            'duration_ms' => 0,
            'content_type' => 'application/json',
            'body' => $bodyJson !== false ? $bodyJson : '{}',
            'truncated' => false,
            'request_preview' => array(
                'query' => $query,
                'headers' => isset($requestData['headers']) && is_array($requestData['headers'])
                    ? $requestData['headers']
                    : array(),
                'body' => $body,
            ),
        );
    }

    protected function usersDemoIdFromPath($path)
    {
        if (preg_match('#/users/(\\d+)(?:/|$)#', (string) $path, $matches)) {
            return (int) $matches[1];
        }

        return 0;
    }

    protected function testerError($statusCode, $message)
    {
        $statusCode = (int) $statusCode;

        // Keep body as a structured object (never a JSON string) so the
        // documentation tester does not double-encode error payloads.
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON(
                array(
                    'success' => false,
                    'message' => (string) $message,
                    'csrf_hash' => function_exists('csrf_hash') ? (string) csrf_hash() : '',
                    'data' => array(
                        'status_code' => $statusCode,
                        'content_type' => 'application/json',
                        'body' => array(
                            'success' => false,
                            'message' => (string) $message,
                        ),
                    ),
                )
            );
    }

    /**
     * Resolve documentation tester content type for request body handling.
     *
     * @param array  $endpoint
     * @param string $rawBody
     * @param string $hint
     * @return string
     */
    protected function detectTesterRequestContentType(array $endpoint, $rawBody, $hint = '')
    {
        $hint = strtolower(trim((string) $hint));
        if ($hint !== '') {
            if (strpos($hint, 'multipart/form-data') === 0) {
                return 'multipart/form-data';
            }
            if (strpos($hint, 'application/x-www-form-urlencoded') === 0) {
                return 'application/x-www-form-urlencoded';
            }
            if (strpos($hint, 'application/json') === 0 || strpos($hint, '+json') !== false) {
                return 'application/json';
            }
        }

        $rawBody = (string) $rawBody;
        if ($rawBody !== '') {
            if (
                stripos($rawBody, 'multipart/form-data') !== false
                || stripos($rawBody, 'content-disposition: form-data') !== false
            ) {
                return 'multipart/form-data';
            }
            $trim = ltrim($rawBody);
            $first = isset($trim[0]) ? $trim[0] : '';
            if ($first === '{' || $first === '[') {
                return 'application/json';
            }
            if (strpos($rawBody, '=') !== false && strpos($rawBody, "\n") === false) {
                return 'application/x-www-form-urlencoded';
            }
        }

        $generator = new APIGuideEndpointAwareExampleGenerator();
        if ($generator->isMultipartUploadRequest(
            (string) ($endpoint['http_method'] ?? ''),
            (string) ($endpoint['path'] ?? ''),
            (string) ($endpoint['name'] ?? ''),
            isset($endpoint['parameters']) && is_array($endpoint['parameters'])
                ? $endpoint['parameters']
                : array()
        )) {
            return 'multipart/form-data';
        }

        $method = strtoupper(trim((string) ($endpoint['http_method'] ?? 'GET')));
        if (in_array($method, array('GET', 'HEAD', 'OPTIONS'), true)) {
            return '';
        }

        return 'application/json';
    }

    /**
     * Build demo multipart field map from documented parameters only.
     * Never reads uploaded files or business storage.
     *
     * @param array $endpoint
     * @return array<string, mixed>
     */
    protected function multipartDemoFieldsFromEndpoint(array $endpoint)
    {
        $generator = new APIGuideEndpointAwareExampleGenerator();
        $context = array(
            'method' => strtoupper(trim((string) ($endpoint['http_method'] ?? 'POST'))),
            'path' => (string) ($endpoint['path'] ?? ''),
            'name' => (string) ($endpoint['name'] ?? ''),
            'module_slug' => (string) ($endpoint['module_slug'] ?? ''),
        );
        $parameters = isset($endpoint['parameters']) && is_array($endpoint['parameters'])
            ? $endpoint['parameters']
            : array();
        $enriched = $generator->enrichRequestParameters($parameters, $context);
        $body = array();
        foreach ($enriched as $parameter) {
            if (!is_array($parameter)) {
                continue;
            }
            $location = strtolower(trim((string) ($parameter['location'] ?? '')));
            if ($location !== 'body') {
                continue;
            }
            $name = trim((string) ($parameter['name'] ?? ''));
            if ($name === '' || strtolower($name) === 'authorization') {
                continue;
            }
            $raw = $parameter['example_value'] ?? null;
            if ($raw === null || (is_scalar($raw) && trim((string) $raw) === '')) {
                continue;
            }
            $dataType = strtolower(trim((string) ($parameter['data_type'] ?? 'string')));
            if ($dataType === 'file' || $dataType === 'binary') {
                $body[$name] = is_scalar($raw) ? (string) $raw : 'screenshot-login.png';
                continue;
            }
            if (is_bool($raw) || is_int($raw) || is_float($raw) || is_array($raw)) {
                $body[$name] = $raw;
            } else {
                $text = trim((string) $raw);
                if (($dataType === 'integer' || $dataType === 'int') && preg_match('/^-?\d+$/', $text)) {
                    $body[$name] = (int) $text;
                } elseif (in_array($dataType, array('number', 'float', 'decimal', 'double'), true) && is_numeric($text)) {
                    $body[$name] = (float) $text;
                } elseif (in_array($dataType, array('boolean', 'bool'), true)) {
                    $body[$name] = in_array(strtolower($text), array('1', 'true', 'yes', 'on'), true);
                } else {
                    $body[$name] = $text;
                }
            }
        }

        return $body;
    }

    protected function buildTesterRequest(
        array $endpoint,
        array $submittedParameters,
        $rawBody,
        $contentTypeHint = ''
    ) {
        $path = trim((string) ($endpoint['path'] ?? ''));

        if ($path === '') {
            throw new \RuntimeException('The documented endpoint has no request path.');
        }

        if (preg_match('#^https?://#i', $path)) {
            throw new \RuntimeException(
                'Absolute endpoint URLs are not allowed in the tester.'
            );
        }

        if ($path[0] !== '/') {
            $path = '/' . $path;
        }

        $definitions = isset($endpoint['parameters'])
            && is_array($endpoint['parameters'])
                ? $endpoint['parameters']
                : array();

        $submitted = array();
        $submittedMeta = array();

        foreach ($submittedParameters as $row) {
            if (!is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));

            if ($name !== '') {
                $submitted[$name] = isset($row['value'])
                    ? $row['value']
                    : '';
                $submittedMeta[$name] = array(
                    'location' => strtolower(trim((string) ($row['location'] ?? ''))),
                    'data_type' => strtolower(trim((string) ($row['data_type'] ?? 'string'))),
                    'required' => !empty($row['required']),
                );
            }
        }

        $rawBody = trim((string) $rawBody);
        $requestContentType = $this->detectTesterRequestContentType(
            $endpoint,
            $rawBody,
            (string) $contentTypeHint
        );
        $decodedRawBody = null;
        $isJsonBody = strpos($requestContentType, 'application/json') === 0;
        $isMultipart = strpos($requestContentType, 'multipart/form-data') === 0;
        $isFormUrlEncoded = strpos($requestContentType, 'application/x-www-form-urlencoded') === 0;

        if ($rawBody !== '' && $isJsonBody) {
            $decodedRawBody = json_decode($rawBody, true);

            if (
                json_last_error() !== JSON_ERROR_NONE
                || !is_array($decodedRawBody)
            ) {
                throw new \RuntimeException(
                    'Request body must be a valid JSON object or array.'
                );
            }
        } elseif ($rawBody !== '' && $isFormUrlEncoded) {
            $form = array();
            parse_str($rawBody, $form);
            $decodedRawBody = is_array($form) ? $form : array();
        } elseif ($isMultipart) {
            // MIME preview text is display-only. Never JSON-decode it and never
            // upload real file bytes. Use documented parameter demos instead.
            $decodedRawBody = $this->multipartDemoFieldsFromEndpoint($endpoint);
        } elseif ($rawBody === '' && $requestContentType === '') {
            $decodedRawBody = null;
        }

        $query = array();
        $headers = array();
        $body = array();
        $definedNames = array();

        foreach ($definitions as $definition) {
            if (!is_array($definition)) {
                continue;
            }

            $name = trim((string) ($definition['name'] ?? ''));
            $location = strtolower(
                trim((string) ($definition['location'] ?? 'query'))
            );
            $dataType = strtolower(
                trim((string) ($definition['data_type'] ?? 'string'))
            );
            $required = !empty($definition['is_required']);

            if ($name === '') {
                continue;
            }

            $definedNames[$name] = true;

            $value = array_key_exists($name, $submitted)
                ? $submitted[$name]
                : '';

            if (
                ($value === '' || $value === null)
                && array_key_exists('default_value', $definition)
                && $definition['default_value'] !== null
            ) {
                $value = $definition['default_value'];
            }

            /*
             * Body fields: JSON editor values take priority when content-type is
             * application/json. Multipart / form-urlencoded use documented demos
             * and submitted parameter values. Authorization is never required for
             * documentation Send preview.
             */
            if ($location === 'body' && is_array($decodedRawBody)) {
                if (array_key_exists($name, $decodedRawBody)) {
                    $body[$name] = $decodedRawBody[$name];
                } elseif ($value !== '' && $value !== null) {
                    $body[$name] = $this->testerValue($value, $dataType);
                } elseif ($isMultipart && ($dataType === 'file' || $dataType === 'binary')) {
                    $body[$name] = 'screenshot-login.png';
                }
                continue;
            }
            if ($location === 'header' && strtolower($name) === 'authorization') {
                // Auth remains documented separately; not required for Send preview.
                continue;
            }

            if ($value === '' || $value === null) {
                continue;
            }

            $typedValue = $this->testerValue($value, $dataType);

            if ($location === 'path') {
                $token = '{' . $name . '}';

                if (strpos($path, $token) === false) {
                    throw new \RuntimeException(
                        'Path parameter "' . $name .
                        '" does not match the documented path.'
                    );
                }

                $path = str_replace(
                    $token,
                    rawurlencode((string) $typedValue),
                    $path
                );
                continue;
            }

            if ($location === 'query') {
                $query[$name] = $typedValue;
                continue;
            }

            if ($location === 'header') {
                if (!$this->isSafeTesterHeader($name)) {
                    continue;
                }

                $headers[$name] = (string) $typedValue;
                continue;
            }

            if ($location === 'body') {
                $body[$name] = $typedValue;
            }
        }

        /*
         * Older Users demo seed rows do not always contain parameter metadata.
         * The UI supplies safe fallback metadata, so use submitted path/query
         * values to resolve those placeholders without touching any real API.
         */
        foreach ($submitted as $name => $value) {
            if ($value === '' || $value === null || isset($definedNames[$name])) {
                continue;
            }

            $meta = isset($submittedMeta[$name]) && is_array($submittedMeta[$name])
                ? $submittedMeta[$name]
                : array();
            $location = strtolower(trim((string) ($meta['location'] ?? '')));
            $dataType = strtolower(trim((string) ($meta['data_type'] ?? 'string')));
            $typedValue = $this->testerValue($value, $dataType);

            if ($location === 'path') {
                $token = '{' . $name . '}';
                if (strpos($path, $token) !== false) {
                    $path = str_replace(
                        $token,
                        rawurlencode((string) $typedValue),
                        $path
                    );
                }
            } elseif ($location === 'query') {
                $query[$name] = $typedValue;
            }
        }


        /*
         * The JSON editor is authoritative for request bodies. This prevents
         * older catalogue metadata from discarding the body entered by users.
         */
        if (is_array($decodedRawBody)) {
            $body = array_merge($body, $decodedRawBody);
        }

        return array(
            'path' => $path,
            'query' => $query,
            'headers' => $headers,
            'body' => $body,
        );
    }

    protected function testerValue($value, $dataType)
    {
        if (in_array($dataType, array('integer', 'int'), true)) {
            return (int) $value;
        }

        if (
            in_array(
                $dataType,
                array('number', 'float', 'decimal', 'double'),
                true
            )
        ) {
            return (float) $value;
        }

        if (in_array($dataType, array('boolean', 'bool'), true)) {
            if (is_bool($value)) {
                return $value;
            }

            $normalized = strtolower(trim((string) $value));

            return in_array(
                $normalized,
                array('1', 'true', 'yes', 'on'),
                true
            );
        }

        return (string) $value;
    }

    protected function isSafeTesterHeader($name)
    {
        $normalized = strtolower(trim((string) $name));

        $blocked = array(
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

        return $normalized !== ''
            && !in_array($normalized, $blocked, true)
            && preg_match('/^[A-Za-z0-9-]+$/', (string) $name);
    }


}
