<?php

namespace Api\V1\APIGuide;

defined('SYSTEMPATH') || exit('No direct script access allowed');

use App\Controllers\APIGuide\APIGuideBaseController;
use App\Models\APIGuide\APIGuideAdminModel;
use App\Services\APIGuide\APIGuideAdminService;
use App\Services\APIGuide\APIGuideResponseContractBuilder;
use App\Services\APIGuide\APIGuideZipDiscoveryService;
use App\Services\APIGuide\APIGuideZipImportPipeline;
use InvalidArgumentException;

/**
 * One-upload, API Guide-only, source ZIP metadata import.
 * No included/evaluated uploaded PHP; no real business API calls or deployments.
 * PHP 7.4.33 and CI4 compatible.
 */
class ZipImportApiController extends APIGuideBaseController
{
    public function zipSupport()
    {
        $context = $this->getAPIGuideContext();
        if (empty($context['authenticated']) || empty($context['can_access_api_guide'])) {
            return $this->response->setStatusCode(401)->setJSON(array('success' => false));
        }
        if (!$this->accessService->can($context, 'import_api')) {
            return $this->response->setStatusCode(403)->setJSON(array('success' => false));
        }
        $support = APIGuideZipDiscoveryService::zipSupport();
        $support['success'] = true;
        $support['zip_ready'] = !empty($support['ready']);
        return $this->response->setJSON($support);
    }

    public function upload()
    {
        // Prefer JSON for AJAX/fetch; classic form posts still use session flash redirect.
        $json = stripos((string) $this->request->getHeaderLine('Accept'), 'application/json') !== false
            || strtolower((string) $this->request->getHeaderLine('X-Requested-With')) === 'xmlhttprequest'
            || (string) $this->request->getPost('response_format') === 'json';

        // Large ZIP static analysis can exceed AMPPS' 30s default; fatals become Whoops.
        // Discovery is indexed + lite for big ZIPs; 180s is a cushion after those fixes.
        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }
        if (function_exists('ini_set')) {
            @ini_set('max_execution_time', '180');
            @ini_set('display_errors', '0');
        }

        $this->registerZipImportFatalGuard($json);

        $portal = $this->requirePortalAccess();
        if ($portal !== true) {
            return $this->result($json, 401, 'Sign in to E-Factor before importing APIs.');
        }

        $ctx = $this->getAPIGuideContext();
        $mode = strtolower(trim((string) $this->request->getPost('import_mode')));
        $model = new APIGuideAdminModel();
        $service = new APIGuideAdminService();
        $software = array();
        $softwareId = 0;
        $created = false;
        $summary = array('discovered' => 0, 'imported' => 0, 'duplicates' => 0,
            'documentation_filled' => 0, 'documentation_audit' => array(),
            'partial_contracts' => array(), 'missing_success' => array(),
            'missing_dependencies' => array(),
            'needs_attention' => 0, 'errors' => array(), 'warnings' => array());

        try {
            if (!in_array($mode, array('module', 'software'), true)) {
                throw new InvalidArgumentException('Select Module ZIP or New Software ZIP.');
            }
            if (!$this->accessService->can($ctx, 'import_api') ||
                !$this->accessService->can($ctx, 'add_api') ||
                !$this->accessService->can($ctx, 'manage_catalogue')) {
                return $this->result($json, 403, 'ZIP import permission denied.');
            }

            if ($mode === 'module') {
                if (!$this->accessService->can($ctx, 'add_module')) {
                    return $this->result($json, 403, 'Add Module ZIP permission denied.');
                }
                $softwareId = (int) $this->request->getPost('software_id');
                if (!$this->accessService->canManageSoftware($ctx, $softwareId)) {
                    return $this->result($json, 403, 'You cannot import into that software.');
                }
                $software = $model->getModuleById($softwareId);
                if (!$software || !empty($software['is_platform']) ||
                    in_array(strtolower((string) ($software['status'] ?? '')), array('archived', 'inactive'), true)) {
                    throw new InvalidArgumentException('Select an active, non-platform software.');
                }
                $moduleName = trim((string) $this->request->getPost('module_name'));
                if (!$this->validName($moduleName)) {
                    throw new InvalidArgumentException('Enter a valid module name (3–100 characters).');
                }
            } else {
                if (!$this->accessService->canCreateSoftware($ctx)) {
                    return $this->result($json, 403, 'You do not have permission to add new software.');
                }
                $softwareName = trim((string) $this->request->getPost('software_name'));
                $moduleName = $softwareName;
                $accessKey = strtolower(trim((string) $this->request->getPost('access_module_key')));
                if (!$this->validName($softwareName) ||
                    !preg_match('/^[a-z][a-z0-9_]{0,79}$/', $accessKey) ||
                    $accessKey === 'users') {
                    throw new InvalidArgumentException('Provide a software name and a valid ERP Access Module Key.');
                }
                if ($model->getModuleByName($softwareName) || $model->getModuleByAccessKey($accessKey)) {
                    throw new InvalidArgumentException('Software name or ERP Access Module Key already exists.');
                }
            }

            // No manual path prefix. Route ownership is established from the
            // uploaded source plus the selected existing software catalogue.
            $prefix = '';
            $allowedRoots = array();
            if ($mode === 'module') {
                $allowedRoots = $this->softwareRouteRoots(
                    $software, $model->getEndpointsForModuleAdmin($softwareId)
                );
                if (!$allowedRoots) {
                    throw new InvalidArgumentException(
                        'No trusted API path is registered for this software. Register its existing route mapping before importing.'
                    );
                }
            }

            $upload = $this->request->getFile('api_zip');
            if (!$upload || !$upload->isValid() || $upload->hasMoved() ||
                strtolower((string) $upload->getClientExtension()) !== 'zip') {
                throw new InvalidArgumentException('Choose a valid ZIP containing API routes and controllers.');
            }
            $zipSupport = APIGuideZipDiscoveryService::zipSupport();
            if (empty($zipSupport['ready'])) {
                $summary['zip_setup_required'] = true;
                return $this->result(
                    $json,
                    503,
                    'PHP ZIP support is not available. Enable php_zip and restart Apache.',
                    $summary
                );
            }
            return $this->importValidatedZip(
                $upload->getTempName(), $json, $mode, $model, $service, $software, $softwareId,
                $moduleName,
                $mode === 'module' ? (string) ($software['name'] ?? '') : $softwareName,
                $mode === 'module' ? (string) ($software['access_module_key'] ?? '') : $accessKey,
                $mode === 'module' ? (string) ($software['slug'] ?? '') : '',
                $allowedRoots, $summary
            );
        } catch (InvalidArgumentException $e) {
            return $this->result($json, 422, $e->getMessage(), $summary);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide ZIP import failed: ' . $e->getMessage() .
                ' @ ' . $e->getFile() . ':' . $e->getLine()
            );
            return $this->result(
                $json,
                503,
                'ZIP import could not be completed. No existing API Guide documentation was changed. Try a smaller ZIP or contact support if this continues.',
                $summary
            );
        }
    }

    /**
     * Fatals (e.g. max_execution_time) bypass try/catch and would show Whoops.
     * Emit a safe JSON/redirect response instead of the HTML error page.
     *
     * @param bool $json
     */
    private function registerZipImportFatalGuard($json)
    {
        $wantJson = (bool) $json;
        register_shutdown_function(function () use ($wantJson) {
            $error = error_get_last();
            if (!is_array($error)) {
                return;
            }
            $type = (int) ($error['type'] ?? 0);
            // PHP 8+ may report timeouts as E_ERROR; also accept E_USER_ERROR.
            $fatalTypes = array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR);
            if (defined('E_RECOVERABLE_ERROR')) {
                $fatalTypes[] = E_RECOVERABLE_ERROR;
            }
            if (!in_array($type, $fatalTypes, true)) {
                return;
            }
            $message = (string) ($error['message'] ?? '');
            $file = (string) ($error['file'] ?? '');
            $isTimeout = stripos($message, 'Maximum execution time') !== false
                || stripos($message, 'Allowed memory size') !== false;
            if (!$isTimeout
                && stripos($file, 'APIGuide') === false
                && stripos($file, 'ZipImport') === false) {
                return;
            }
            // Prefer logging the real fatal for developers; never expose stack to clients.
            if (function_exists('log_message')) {
                @log_message('error', 'API Guide ZIP import fatal: ' . $message . ' @ ' . $file . ':' . (int) ($error['line'] ?? 0));
            }
            $safe = 'ZIP import timed out or failed while analysing source files. '
                . 'No existing API Guide documentation was changed. '
                . 'Retry with a ZIP that contains only the software API routes and controllers'
                . ($isTimeout
                    ? ' (analysis exceeded the server time or memory limit).'
                    : '.');
            // Clear any buffered Whoops/HTML output when possible.
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            $payload = array(
                'success' => false,
                'message' => $safe,
                'summary' => array(
                    'imported' => 0,
                    'duplicates' => 0,
                    'needs_attention' => 1,
                    'errors' => array('Import aborted by a server resource limit.'),
                ),
                'csrf_hash' => function_exists('csrf_hash') ? csrf_hash() : '',
            );
            if ($wantJson) {
                if (!headers_sent()) {
                    header('Content-Type: application/json; charset=UTF-8');
                    http_response_code(503);
                }
                echo json_encode($payload);
                return;
            }
            // Classic form POST: flash the report and bounce back to Admin Catalogue.
            if (function_exists('session') && !headers_sent()) {
                try {
                    session()->set('ag_zip_report', $payload);
                    header('Location: ' . site_url('api-guide/admin'), true, 302);
                    return;
                } catch (\Throwable $ignored) {
                    // fall through to plain text
                }
            }
            if (!headers_sent()) {
                header('Content-Type: text/plain; charset=UTF-8');
                http_response_code(503);
            }
            echo $safe;
        });
    }

    /**
     * Import already-authorized ZIP bytes. PHP inside the archive is not executed.
     *
     * @param array<string, bool> $allowedRoots
     */
    private function importValidatedZip(
        $zipPath,
        $json,
        $mode,
        APIGuideAdminModel $model,
        APIGuideAdminService $service,
        array $software,
        $softwareId,
        $moduleName,
        $softwareName,
        $accessKey,
        $softwareSlug,
        array $allowedRoots,
        array $summary
    ) {
        $ctx = $this->getAPIGuideContext();
        $created = false;
        // Re-register late so this fatal guard runs before CI Whoops (shutdown LIFO).
        $this->registerZipImportFatalGuard($json);
        $entries = $this->collectZipEntries(
            $zipPath, $moduleName, $mode, $model, $service, $software, $softwareId,
            $softwareName, $accessKey, $softwareSlug, $allowedRoots, $summary
        );
            if (!$entries) {
                throw new InvalidArgumentException('No publishable API routes matched this software. Include its literal API route definitions and controller files. No records changed.');
        }
        $seenRoots = array();
        foreach ($entries as $entry) {
            $root = (string) ($entry['_root'] ?? '');
            if ($root !== '') {
                $seenRoots[$root] = true;
            }
        }
            if ($mode === 'software') {
            $moduleInput = array(
                    'name' => $softwareName,
                    'access_module_key' => $accessKey,
                    'description' => 'API documentation imported from developer source ZIP.',
            );
            if (count($seenRoots) === 1) {
                $moduleInput['base_path'] = (string) key($seenRoots);
            }
            $saved = $service->saveModule(0, $moduleInput, (int) ($ctx['erp_user_id'] ?? 0));
                $softwareId = (int) ($saved['id'] ?? 0);
                if ($softwareId <= 0) {
                    throw new \RuntimeException('Unable to create the software catalogue.');
                }
            $this->accessService->assignCreatedSoftwareToActor($ctx, $softwareId);
                $software = $model->getModuleById($softwareId);
                $created = true;
            }
            $knownEndpoints = array();
            foreach ($model->getEndpointsForModuleAdmin($softwareId) as $known) {
                $key = strtoupper((string) ($known['http_method'] ?? '')) . ' ' .
                    $this->canonicalPath((string) ($known['path'] ?? ''));
                $knownEndpoints[$key] = true;
            }
        $entryIndex = 0;
            foreach ($entries as $entry) {
            $entryIndex++;
            // Keep the request alive during large software imports (hundreds of endpoints).
            if (($entryIndex % 25) === 0 && function_exists('set_time_limit')) {
                @set_time_limit(180);
            }
                $path = (string) $entry['path'];
                $method = (string) $entry['http_method'];
                $canonical = $method . ' ' . $this->canonicalPath($path);
            $existing = $model->getEndpointByModuleMethodPath($softwareId, $method, $path);
            if (isset($knownEndpoints[$canonical]) || $existing) {
                // Response-contract imports never rewrite previously imported
                // endpoint documentation (including empty beta examples).
                    $summary['duplicates']++;
                $this->recordContractReport($summary, $method, $path, $entry);
                continue;
                }
                $groupName = $mode === 'module'
                    ? $moduleName
                : $this->groupFromPath($path, (string) ($entry['_root'] ?? ''));
                $groupSlug = $this->slug($groupName);
                $oldGroup = $model->getGroupByModuleAndSlug($softwareId, $groupSlug);
                if ($oldGroup && strtolower((string) ($oldGroup['status'] ?? '')) === 'archived') {
                    $summary['needs_attention']++;
                    $summary['errors'][] = $method . ' ' . $path . ': destination group is archived.';
                    continue;
                }
                $slug = substr($this->slug($method . '-' . $path), 0, 76) . '-' . substr(sha1($method . ' ' . $path), 0, 12);
                if ($model->getEndpointByModuleAndSlug($softwareId, $slug)) {
                    $summary['needs_attention']++;
                    $summary['errors'][] = $method . ' ' . $path . ': endpoint slug conflict.';
                    continue;
                }
            // Shared pipeline: params + responses + OpenAPI-backed examples.
            // NEW endpoints only — existing catalogue rows are never rewritten.
            $docs = (new APIGuideZipImportPipeline())->documentationForSave($entry);
            $params = $docs['parameters'];
            $responses = $docs['responses'];
            if (!$responses) {
                    $responses[] = array(
                    'status_code' => $method === 'POST' ? 201 : 200,
                    'title' => 'Success',
                    'description' => '[contract_source=illustrative] Endpoint-specific illustrative fallback (not verified)',
                        'content_type' => 'application/json',
                    'example_json' => (new APIGuideResponseContractBuilder())->illustrativeJson(
                        $method,
                        $path,
                        $method === 'POST' ? 201 : 200,
                        (string) ($entry['name'] ?? '')
                    ),
                    );
                }
                try {
                    $saved = $service->saveEndpoint(0, array(
                        'module_id' => $softwareId,
                        'group_name' => $groupName,
                        'group_slug' => $groupSlug,
                        'name' => (string) ($entry['name'] ?? $method . ' ' . $path),
                        'slug' => $slug,
                        'http_method' => $method,
                        'path' => $path,
                        'description' => 'Source-inferred API documentation; not verified. Controller: ' .
                            basename((string) ($entry['source_controller'] ?? '')) . '::' .
                            (string) ($entry['source_method'] ?? ''),
                    'initial_status' => (string) ($docs['initial_status'] ?? 'active'),
                    'auth_required' => 1,
                    'permission_key' => (string) ($docs['permission_key'] ?? ''),
                        'parameters' => $params,
                        'responses' => $responses,
                    ), (int) ($ctx['erp_user_id'] ?? 0));
                    $newId = (int) ($saved['id'] ?? 0);
                    if ($newId <= 0) { throw new \RuntimeException('No endpoint ID returned.'); }
                    $knownEndpoints[$canonical] = true;
                    $summary['imported']++;
                $this->recordContractReport($summary, $method, $path, $entry);
                } catch (\Throwable $e) {
                    $summary['needs_attention']++;
                    $summary['errors'][] = $method . ' ' . $path . ': ' . $e->getMessage();
                    log_message('error', 'APIGuide ZIP import endpoint failed: ' . $e->getMessage());
                }
            }
            if ($created && $summary['imported'] === 0) {
            try {
                $cleanupName = trim((string) ($software['name'] ?? ''));
                if ($cleanupName !== '') {
                    $service->deleteModule(
                        $softwareId,
                        (int) ($ctx['erp_user_id'] ?? 0),
                        $cleanupName
                    );
                } else {
                    $model->deleteEmptyModule($softwareId);
                }
            } catch (\Throwable $e) {
                log_message('error', 'APIGuide ZIP empty software cleanup failed.');
            }
            }
            $this->recordAudit('catalogue.zip_import', array(
                'resource_type' => 'module',
                'resource_id' => (string) $softwareId,
                'module_slug' => (string) ($software['slug'] ?? ''),
                'metadata' => array('mode' => $mode, 'summary' => $summary),
            ));
            return $this->result($json, 200, 'ZIP scan complete.', $summary);
    }

    /**
     * Re-import may fill an empty beta example. Active and other non-beta
     * documentation, and any example that is already stored, stay as they are.
     *
     * @return array{changed: bool, updated: array, inserted: array, previous: array}
     */
    private function enrichIncompleteResponses(APIGuideAdminModel $model, array $endpoint, array $entry)
    {
        $empty = array('changed' => false, 'updated' => array(), 'inserted' => array(), 'previous' => array(), 'conflicts' => array());
        $examples = array();
        foreach ((array) ($entry['response_examples'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $code = (int) ($row['status_code'] ?? 0);
            $json = trim((string) ($row['example_json'] ?? ''));
            if ($code < 100 || $code > 599 || $json === '' || isset($examples[$code])) {
                continue;
            }
            $examples[$code] = array(
                'status_code' => $code,
                'example_json' => $json,
                'description' => $this->responseDescription($row),
            );
        }
        if (!$examples) {
            return $empty;
        }
        return $model->fillMissingResponseDocumentation(
            (int) ($endpoint['id'] ?? 0),
            (string) ($endpoint['status'] ?? ''),
            array_values($examples)
        );
    }

    /**
     * Durable before-image of rows this import is about to fill. Empty examples
     * only. The file is API Guide documentation metadata, not business data.
     */
    private function writeResponseBackup($endpointId, array $filled)
    {
        $previous = (array) ($filled['previous'] ?? array());
        if ($endpointId <= 0 || (!$previous && empty($filled['inserted']))) {
            return;
        }
        $directory = rtrim(WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'api-guide-response-backups';
        if (!is_dir($directory) && !@mkdir($directory, 0755, true)) {
            log_message('error', 'API Guide response backup directory could not be created.');
            return;
        }
        $payload = array(
            'endpoint_id' => $endpointId,
            'filled_at' => date('c'),
            'updated_status_codes' => array_values((array) ($filled['updated'] ?? array())),
            'inserted_status_codes' => array_values((array) ($filled['inserted'] ?? array())),
            'previous_rows' => $previous,
        );
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return;
        }
        $path = $directory . DIRECTORY_SEPARATOR . 'ag-responses-' . $endpointId . '-' . date('Ymd-His') . '.json';
        if (@file_put_contents($path, $json) === false) {
            log_message('error', 'API Guide response backup could not be written for endpoint ' . $endpointId . '.');
        }
    }

    /**
     * Partial examples stay labeled partial. A missing success body is reported
     * by the caller and does not reject the endpoint.
     *
     * @param array<string, mixed> $row
     */
    private function responseDescription(array $row)
    {
        $builder = new APIGuideResponseContractBuilder();
        $source = trim((string) ($row['contract_source'] ?? ''));
        if ($source === '') {
            $source = !empty($row['partial'])
                ? APIGuideResponseContractBuilder::SOURCE_PHP
                : APIGuideResponseContractBuilder::SOURCE_PHP;
        }
        $labels = $builder->simulatorLabels($source);
        $text = $labels['response_label'];
        if (!empty($row['partial']) && $source === APIGuideResponseContractBuilder::SOURCE_PHP) {
            $text .= ' Not every conditional branch or field is present in this example.';
        }
        return '[contract_source=' . $source . '] ' . $text;
    }

    /**
     * @param array<string, mixed> $summary
     * @param array<string, mixed> $entry
     */
    private function recordContractReport(array &$summary, $method, $path, array $entry)
    {
        $label = trim((string) $method) . ' ' . trim((string) $path);
        $hasSuccess = false;
        $partial = false;
        foreach ((array) ($entry['response_examples'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $code = (int) ($row['status_code'] ?? 0);
            $json = trim((string) ($row['example_json'] ?? ''));
            if ($code >= 200 && $code < 300 && $json !== '') {
                $hasSuccess = true;
            }
            if (!empty($row['partial'])) {
                $partial = true;
            }
        }
        $documentationIssue = false;
        if (!$hasSuccess) {
            $documentationIssue = true;
            if (count($summary['missing_success']) < 40) {
                $summary['missing_success'][] = $label;
                $summary['warnings'][] = $label . ': no source-supported success response. The endpoint was not blocked.';
            }
        }
        if ($partial) {
            $documentationIssue = true;
            if (count($summary['partial_contracts']) < 40) {
                $summary['partial_contracts'][] = $label;
                $summary['warnings'][] = $label . ': response contract is partial.';
            }
        }
        if ($documentationIssue) {
            $summary['needs_attention']++;
        }
        foreach ((array) ($entry['source_dependencies'] ?? array()) as $dependency) {
            $dependency = trim((string) $dependency);
            if (stripos($dependency, 'missing:') !== 0 || count($summary['missing_dependencies']) >= 40) {
                continue;
            }
            $line = $label . ': ' . $dependency;
            $summary['missing_dependencies'][] = $line;
            $summary['warnings'][] = $line;
        }
    }

    /** Illustrative placeholders, not source-verified request values. */
    private function illustrativeExample($type, $location)
    {
        if ($location !== 'body' && $location !== 'query') {
            return null;
        }
        $type = strtolower(trim((string) $type));
        if (in_array($type, array('integer', 'int'), true)) { return '1'; }
        if (in_array($type, array('number', 'float', 'decimal', 'double'), true)) { return '1.0'; }
        if (in_array($type, array('boolean', 'bool'), true)) { return 'true'; }
        if (in_array($type, array('array', 'list'), true)) { return '[]'; }
        if (in_array($type, array('object', 'json'), true)) { return '{}'; }
        return 'example';
    }

    private function validName($text)
    {
        return strlen($text) >= 3 && strlen($text) <= 100 &&
            preg_match('/^[\pL\pN _-]+$/u', $text) === 1;
    }

    private function slug($text)
    {
        return trim(strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $text)), '-');
    }

    /**
     * Discover, classify, and keep only routes that belong to the selected
     * software. Other findings stay in the report and do not block valid APIs.
     *
     * @param array<string, bool> $allowedRoots
     * @return array<string, array>
     */
    private function collectZipEntries(
        $zipPath,
        $moduleName,
        $mode,
        APIGuideAdminModel $model,
        APIGuideAdminService $service,
        array $software,
        $softwareId,
        $softwareName,
        $accessKey,
        $softwareSlug,
        array $allowedRoots,
        array &$summary
    ) {
        $pipeline = new APIGuideZipImportPipeline();
        $scanner = $pipeline->discoveryService();
        $discovery = $pipeline->discoverAndContract($zipPath, $moduleName);
        $summary['discovered'] = count($discovery['endpoints']) + count((array) ($discovery['rejections'] ?? array()));
        $summary['warnings'] = isset($discovery['warnings']) ? $discovery['warnings'] : array();
        if (!empty($discovery['generated_openapi_path_count'])) {
            $summary['generated_openapi_paths'] = (int) $discovery['generated_openapi_path_count'];
        }
        foreach ($discovery['endpoints'] as $index => $entry) {
            $discovery['endpoints'][$index]['path'] = $service->normalizeEndpointPath((string) ($entry['path'] ?? ''));
        }
        $selection = $scanner->selectForImport(
            $discovery,
            array($softwareName, $accessKey, $softwareSlug),
            $allowedRoots,
            $mode
        );
        foreach (array('excluded_pages', 'unresolved', 'ownership_mismatch', 'unsupported', 'needs_attention') as $key) {
            $summary[$key] = (int) ($selection['summary'][$key] ?? 0);
        }
        $summary['errors'] = (array) ($selection['summary']['errors'] ?? array());
        $blocked = array();
        foreach ($model->getAllModules() as $registered) {
            $registeredId = (int) ($registered['id'] ?? 0);
            if ($mode === 'module' && $registeredId === (int) $softwareId) {
                continue;
            }
            $roots = $this->softwareRouteRoots(
                $registered, $model->getEndpointsForModuleAdmin($registeredId)
            );
            foreach ($roots as $root => $unused) {
                if (!isset($blocked[$root])) {
                    $blocked[$root] = (string) ($registered['name'] ?? 'another software');
                }
            }
        }
        $entries = $selection['entries'];
        foreach ($entries as $key => $entry) {
            $root = (string) ($entry['_root'] ?? '');
            if ($root !== '' && isset($blocked[$root])) {
                $summary['ownership_mismatch']++;
                $summary['needs_attention']++;
                $summary['errors'][] = strtoupper((string) ($entry['http_method'] ?? '')) . ' ' .
                    (string) ($entry['path'] ?? '') . ': already belongs to ' . $blocked[$root] . '.';
                unset($entries[$key]);
            }
        }
        if (count($summary['errors']) > 40) {
            $attention = array();
            $pages = array();
            foreach ($summary['errors'] as $line) {
                if (strpos($line, 'Ordinary page, view, login') !== false) {
                    $pages[] = $line;
                } else {
                    $attention[] = $line;
                }
            }
            $omitted = count($summary['errors']) - 40;
            $summary['errors'] = array_slice(array_merge($attention, $pages), 0, 40);
            $summary['errors'][] = $omitted . ' more findings were omitted from this report.';
        }
        return $entries;
    }

    /**
     * Existing software identity is authoritative. Do not accept a route just
     * because an uploader named the ZIP after HRMS/Finance/etc.
     */
    private function softwareRouteRoots(array $software, array $existingEndpoints)
    {
        $scanner = new APIGuideZipDiscoveryService();
        $roots = array();
        $baseRoot = $scanner->knownApiRoot((string) ($software['base_path'] ?? ''));
        if ($baseRoot !== '') { $roots[$baseRoot] = true; }
        foreach ($existingEndpoints as $row) {
            $root = $scanner->knownApiRoot((string) ($row['path'] ?? ''));
            if ($root !== '') { $roots[$root] = true; }
        }
        if (!$roots) {
            foreach (array('slug', 'access_module_key') as $field) {
                $candidate = strtolower(trim((string) ($software[$field] ?? '')));
                if (preg_match('/^[a-z0-9][a-z0-9_-]*$/', $candidate)) {
                    $roots['/api/v1/' . $candidate] = true;
                    $roots['/' . $candidate . '/api'] = true;
                }
            }
        }
        return $roots;
    }

    private function canonicalPath($path)
    {
        $path = strtolower(rtrim(preg_replace('#/+#', '/', trim((string) $path)), '/'));
        return preg_replace('/\{[a-z_][a-z0-9_]*\}/i', '{variable}', $path);
    }

    private function groupFromPath($path, $prefix)
    {
        if ($prefix !== '' && stripos($path, $prefix) === 0) {
            $path = (string) substr($path, strlen($prefix));
        }
        $remaining = trim($path, '/');
        $first = explode('/', $remaining)[0];
        if ($first === '' || $first[0] === '{') { return 'General'; }
        return ucwords(str_replace(array('-', '_'), ' ', $first));
    }

    private function result($json, $status, $message, array $summary = array())
    {
        $body = array('success' => $status === 200, 'message' => $message,
            'summary' => $summary, 'csrf_hash' => function_exists('csrf_hash') ? csrf_hash() : '');
        if (!empty($summary['zip_setup_required'])) {
            session()->set('ag_zip_setup_help', 1);
        }
        if ($json) {
            return $this->response->setStatusCode($status)->setJSON($body);
        }
        session()->set('ag_zip_report', $body);
        return redirect()->to(site_url('api-guide/admin'));
    }
}
