<?php

namespace App\Services\finance;

use CodeIgniter\Database\BaseConnection;
use Config\Finance_Database;
use App\Models\finance\FinanceExternalSyncModel;
use RuntimeException;

/**
 * FinanceExternalApiSyncEngine
 *
 * Pulls finance-impact events from module APIs later and imports them into
 * finance_module_posting_requests. This engine does NOT directly read other
 * module databases and does NOT directly call other module UI controllers.
 *
 * Expected module API response:
 * {
 *   "success": true,
 *   "data": { "module": "procurement", "events": [ ... ] },
 *   "meta": { ... },
 *   "errors": []
 * }
 *
 * PHP 7.4.33 compatible.
 */
class FinanceExternalApiSyncEngine
{
    /** @var BaseConnection */
    protected $db;

    /** @var FinancePostingRequestEngine */
    protected $postingEngine;

    /** @var FinanceExternalSyncModel */
    protected $syncModel;

    public function __construct(
        BaseConnection $db = null,
        FinancePostingRequestEngine $postingEngine = null,
        FinanceExternalSyncModel $syncModel = null
    ) {
        $this->db = $db ?: Finance_Database::ci();
        $this->postingEngine = $postingEngine ?: new FinancePostingRequestEngine($this->db);
        $this->syncModel = $syncModel ?: new FinanceExternalSyncModel($this->db);
    }

    public function status($companyId)
    {
        return $this->syncModel->status((int)$companyId);
    }

    public function importDemoEvent($companyId, $moduleKey = 'procurement')
    {
        $companyId = (int)$companyId;
        $moduleKey = strtolower(trim((string)$moduleKey));
        if ($moduleKey === '') {
            $moduleKey = 'procurement';
        }

        $suffix = date('YmdHis');
        $event = array(
            'sync_key' => $moduleKey . ':demo_finance_event:' . $suffix,
            'source_module' => $moduleKey,
            'source_table' => $moduleKey . '_demo_finance_events',
            'source_id' => (int)date('His'),
            'source_ref_no' => strtoupper($moduleKey) . '-API-DEMO-' . $suffix,
            'event_type' => $moduleKey === 'hrms' ? 'salary_payable' : ($moduleKey === 'inventory' ? 'inventory_grn' : 'procurement_vendor_invoice'),
            'event_date' => date('Y-m-d'),
            'company_id' => $companyId,
            'branch_id' => null,
            'amount' => 18000.00,
            'tax_amount' => 0.00,
            'total_amount' => 18000.00,
            'party_type' => $moduleKey === 'hrms' ? 'employee_group' : ($moduleKey === 'inventory' ? 'warehouse' : 'vendor'),
            'party_id' => null,
            'party_name' => ucfirst($moduleKey) . ' Demo Party',
            'description' => 'Demo finance event imported through FinanceExternalApiSyncEngine.',
            'payload' => array(
                'demo' => true,
                'module_key' => $moduleKey,
                'created_for' => 'Finance API Sync Engine test',
            ),
        );

        return $this->importEvents($moduleKey, array($event), 'local-demo://finance-external-api-sync', array(
            'company_id' => $companyId,
            'source_id' => null,
            'log_run' => true,
        ));
    }

    public function syncConfiguredSource($sourceId, $companyId = null)
    {
        $source = $this->syncModel->getSource((int)$sourceId, $companyId !== null ? (int)$companyId : null);
        if (!$source) {
            return array('success' => false, 'message' => 'External API source not found.');
        }

        if (strtolower((string)($source['status'] ?? '')) !== 'active') {
            return array('success' => false, 'message' => 'External API source is not active.', 'source' => $source);
        }

        $headers = $this->decodeJsonArray($source['headers_json'] ?? null);
        $params = $this->decodeJsonArray($source['params_json'] ?? null);

        if (!empty($source['auth_token'])) {
            $authType = strtolower((string)($source['auth_type'] ?? 'bearer'));
            if ($authType === 'bearer') {
                $headers['Authorization'] = 'Bearer ' . (string)$source['auth_token'];
            } elseif ($authType === 'token') {
                $headers['X-API-Token'] = (string)$source['auth_token'];
            }
        }

        $company = (int)($source['company_id'] ?? 1);
        if (!isset($params['company_id'])) {
            $params['company_id'] = $company;
        }

        return $this->syncUrl(
            (string)$source['module_key'],
            (string)$source['api_url'],
            $company,
            array(
                'method' => (string)($source['method'] ?? 'GET'),
                'params' => $params,
                'headers' => $headers,
                'source_id' => (int)$source['id'],
                'timeout' => 20,
            )
        );
    }

    public function syncUrl($moduleKey, $apiUrl, $companyId, array $options = array())
    {
        $moduleKey = strtolower(trim((string)$moduleKey));
        $apiUrl = trim((string)$apiUrl);
        $companyId = (int)$companyId;

        if ($moduleKey === '') {
            return array('success' => false, 'message' => 'Module key is required.');
        }
        if ($apiUrl === '') {
            return array('success' => false, 'message' => 'API URL is required.');
        }

        $method = strtoupper(trim((string)($options['method'] ?? 'GET')));
        $params = isset($options['params']) && is_array($options['params']) ? $options['params'] : array();
        $headers = isset($options['headers']) && is_array($options['headers']) ? $options['headers'] : array();
        $body = isset($options['body']) && is_array($options['body']) ? $options['body'] : null;
        $timeout = isset($options['timeout']) ? (int)$options['timeout'] : 20;
        $sourceId = isset($options['source_id']) ? (int)$options['source_id'] : null;

        if (!isset($params['company_id'])) {
            $params['company_id'] = $companyId;
        }

        $logId = $this->syncModel->beginSyncLog(array(
            'company_id' => $companyId,
            'source_id' => $sourceId,
            'module_key' => $moduleKey,
            'api_url' => $apiUrl,
            'request' => array('method' => $method, 'params' => $params, 'headers' => $this->maskHeaders($headers)),
        ));

        try {
            $fetch = $this->fetchJson($apiUrl, $method, $params, $headers, $body, $timeout);
            if (empty($fetch['success'])) {
                $this->syncModel->finishSyncLog($logId, array(
                    'success' => false,
                    'http_status' => $fetch['http_status'] ?? null,
                    'error_message' => $fetch['message'] ?? 'API fetch failed.',
                    'response_excerpt' => $fetch['raw_excerpt'] ?? null,
                ));
                return $fetch;
            }

            $import = $this->importApiResponse($moduleKey, $fetch['json'], $apiUrl, array(
                'company_id' => $companyId,
                'source_id' => $sourceId,
                'log_run' => false,
            ));

            $this->syncModel->finishSyncLog($logId, array(
                'success' => !empty($import['success']),
                'http_status' => $fetch['http_status'] ?? null,
                'imported_count' => $import['summary']['imported'] ?? 0,
                'duplicate_count' => $import['summary']['duplicates'] ?? 0,
                'failed_count' => $import['summary']['failed'] ?? 0,
                'skipped_count' => $import['summary']['skipped'] ?? 0,
                'error_message' => !empty($import['success']) ? null : ($import['message'] ?? 'Import failed.'),
                'response_excerpt' => substr(json_encode($fetch['json']), 0, 1500),
            ));

            if ($sourceId !== null && !empty($import['success'])) {
                $this->syncModel->markSourceSynced($sourceId);
            }

            return $import;
        } catch (\Throwable $e) {
            $this->syncModel->finishSyncLog($logId, array(
                'success' => false,
                'error_message' => $e->getMessage(),
            ));
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    public function importApiResponse($moduleKey, array $apiResponse, $apiSourceUrl = null, array $options = array())
    {
        if (isset($apiResponse['success']) && empty($apiResponse['success'])) {
            return array(
                'success' => false,
                'message' => (string)($apiResponse['message'] ?? 'Module API returned success=false.'),
                'api_response' => $apiResponse,
            );
        }

        $events = array();
        if (isset($apiResponse['data']['events']) && is_array($apiResponse['data']['events'])) {
            $events = $apiResponse['data']['events'];
        } elseif (isset($apiResponse['events']) && is_array($apiResponse['events'])) {
            $events = $apiResponse['events'];
        }

        if (empty($events)) {
            return array(
                'success' => true,
                'message' => 'No finance events returned by module API.',
                'summary' => array('received' => 0, 'imported' => 0, 'duplicates' => 0, 'failed' => 0, 'skipped' => 0),
                'rows' => array(),
            );
        }

        return $this->importEvents($moduleKey, $events, $apiSourceUrl, $options);
    }

    public function importEvents($moduleKey, array $events, $apiSourceUrl = null, array $options = array())
    {
        $moduleKey = strtolower(trim((string)$moduleKey));
        if ($moduleKey === '') {
            return array('success' => false, 'message' => 'Module key is required.');
        }

        $companyId = isset($options['company_id']) ? (int)$options['company_id'] : 1;
        $sourceId = isset($options['source_id']) ? (int)$options['source_id'] : null;
        $logRun = !empty($options['log_run']);
        $logId = null;

        if ($logRun) {
            $logId = $this->syncModel->beginSyncLog(array(
                'company_id' => $companyId,
                'source_id' => $sourceId,
                'module_key' => $moduleKey,
                'api_url' => $apiSourceUrl,
                'request' => array('manual_import' => true, 'event_count' => count($events)),
            ));
        }

        $summary = array(
            'received' => count($events),
            'imported' => 0,
            'duplicates' => 0,
            'failed' => 0,
            'skipped' => 0,
        );
        $rows = array();

        foreach ($events as $index => $event) {
            try {
                if (!is_array($event)) {
                    $summary['skipped']++;
                    $rows[] = array('index' => $index, 'success' => false, 'skipped' => true, 'message' => 'Event is not an object/array.');
                    continue;
                }

                $normalized = $this->normalizeEvent($moduleKey, $event, $companyId);
                $this->validateEvent($normalized);

                $existing = $this->syncModel->findRequestBySyncKey((int)$normalized['company_id'], $normalized['source_module'], $normalized['sync_key']);
                if ($existing) {
                    $summary['duplicates']++;
                    $rows[] = array(
                        'index' => $index,
                        'success' => true,
                        'duplicate' => true,
                        'request_id' => (int)$existing['id'],
                        'sync_key' => $normalized['sync_key'],
                        'message' => 'Finance event already imported.',
                    );
                    continue;
                }

                $postingPayload = $this->buildPostingRequestPayload($normalized, $apiSourceUrl);
                $create = $this->postingEngine->createRequest($postingPayload);

                if (empty($create['success'])) {
                    $summary['failed']++;
                    $rows[] = array(
                        'index' => $index,
                        'success' => false,
                        'sync_key' => $normalized['sync_key'],
                        'message' => $create['message'] ?? 'Posting request create failed.',
                        'result' => $create,
                    );
                    continue;
                }

                $requestId = isset($create['request_id']) ? (int)$create['request_id'] : 0;
                if ($requestId > 0) {
                    $this->syncModel->updateRequestSyncFields($requestId, array(
                        'api_source_url' => $apiSourceUrl,
                        'sync_key' => $normalized['sync_key'],
                        'sync_hash' => $this->eventHash($normalized),
                        'last_synced_at' => date('Y-m-d H:i:s'),
                    ));
                }

                if (!empty($create['duplicate'])) {
                    $summary['duplicates']++;
                } else {
                    $summary['imported']++;
                }

                $rows[] = array(
                    'index' => $index,
                    'success' => true,
                    'duplicate' => !empty($create['duplicate']),
                    'request_id' => $requestId,
                    'sync_key' => $normalized['sync_key'],
                    'message' => $create['message'] ?? 'Imported.',
                );
            } catch (\Throwable $e) {
                $summary['failed']++;
                $rows[] = array(
                    'index' => $index,
                    'success' => false,
                    'message' => $e->getMessage(),
                    'event' => $event,
                );
            }
        }

        $success = $summary['failed'] === 0;
        if ($logRun) {
            $this->syncModel->finishSyncLog($logId, array(
                'success' => $success,
                'imported_count' => $summary['imported'],
                'duplicate_count' => $summary['duplicates'],
                'failed_count' => $summary['failed'],
                'skipped_count' => $summary['skipped'],
                'error_message' => $success ? null : 'Some finance events failed during import.',
                'response_excerpt' => substr(json_encode($events), 0, 1500),
            ));
        }

        return array(
            'success' => $success,
            'message' => $success ? 'Finance events imported successfully.' : 'Finance events imported with errors.',
            'summary' => $summary,
            'rows' => $rows,
        );
    }

    protected function normalizeEvent($moduleKey, array $event, $defaultCompanyId)
    {
        $sourceModule = strtolower(trim((string)($event['source_module'] ?? $moduleKey)));
        $eventType = strtolower(trim((string)($event['event_type'] ?? '')));
        $sourceTable = trim((string)($event['source_table'] ?? ''));
        $sourceId = isset($event['source_id']) && $event['source_id'] !== '' ? (int)$event['source_id'] : null;
        $sourceRefNo = trim((string)($event['source_ref_no'] ?? ''));
        $syncKey = trim((string)($event['sync_key'] ?? ''));

        if ($syncKey === '') {
            $syncKey = $sourceModule . ':' . ($sourceTable !== '' ? $sourceTable : 'event') . ':' . ($sourceId !== null ? $sourceId : ($sourceRefNo !== '' ? $sourceRefNo : md5(json_encode($event))));
        }

        if ($sourceRefNo === '') {
            $sourceRefNo = $syncKey;
        }

        $payload = isset($event['payload']) && is_array($event['payload']) ? $event['payload'] : array();
        $payload['external_event'] = $event;
        $payload['sync_key'] = $syncKey;

        if (!empty($event['description']) && empty($payload['narration'])) {
            $payload['narration'] = (string)$event['description'];
        }

        if (!empty($event['lines']) && is_array($event['lines'])) {
            $payload['lines'] = $event['lines'];
        }

        $amount = $this->money($event['amount'] ?? 0);
        $taxAmount = $this->money($event['tax_amount'] ?? 0);
        $totalAmount = $this->money($event['total_amount'] ?? ($amount + $taxAmount));
        if ($totalAmount <= 0 && $amount > 0) {
            $totalAmount = $amount + $taxAmount;
        }

        return array(
            'sync_key' => $syncKey,
            'source_module' => $sourceModule,
            'source_table' => $sourceTable !== '' ? $sourceTable : null,
            'source_id' => $sourceId,
            'source_ref_no' => $sourceRefNo,
            'event_type' => $eventType,
            'event_date' => !empty($event['event_date']) ? (string)$event['event_date'] : date('Y-m-d'),
            'company_id' => isset($event['company_id']) ? (int)$event['company_id'] : (int)$defaultCompanyId,
            'branch_id' => isset($event['branch_id']) && $event['branch_id'] !== '' ? (int)$event['branch_id'] : null,
            'amount' => $amount,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'party_type' => isset($event['party_type']) ? (string)$event['party_type'] : null,
            'party_id' => isset($event['party_id']) && $event['party_id'] !== '' ? (int)$event['party_id'] : null,
            'party_name' => isset($event['party_name']) ? (string)$event['party_name'] : null,
            'description' => isset($event['description']) ? (string)$event['description'] : null,
            'payload' => $payload,
            'requested_by' => isset($event['requested_by']) && $event['requested_by'] !== '' ? (int)$event['requested_by'] : null,
        );
    }

    protected function validateEvent(array $event)
    {
        if (empty($event['sync_key'])) {
            throw new RuntimeException('sync_key is required.');
        }
        if (empty($event['source_module'])) {
            throw new RuntimeException('source_module is required.');
        }
        if (empty($event['event_type'])) {
            throw new RuntimeException('event_type is required.');
        }
        if (empty($event['company_id'])) {
            throw new RuntimeException('company_id is required.');
        }
        if (empty($event['event_date'])) {
            throw new RuntimeException('event_date is required.');
        }
        if ($this->money($event['total_amount'] ?? 0) <= 0 && empty($event['payload']['lines'])) {
            throw new RuntimeException('total_amount must be greater than zero unless lines are supplied.');
        }
    }

    protected function buildPostingRequestPayload(array $event, $apiSourceUrl = null)
    {
        $payload = array(
            'company_id' => (int)$event['company_id'],
            'branch_id' => $event['branch_id'],
            'source_module' => $event['source_module'],
            'source_table' => $event['source_table'],
            'source_id' => $event['source_id'],
            'source_ref_no' => $event['source_ref_no'],
            'event_type' => $event['event_type'],
            'event_date' => $event['event_date'],
            'amount' => $event['amount'],
            'tax_amount' => $event['tax_amount'],
            'total_amount' => $event['total_amount'],
            'party_type' => $event['party_type'],
            'party_id' => $event['party_id'],
            'party_name' => $event['party_name'],
            'requested_by' => $event['requested_by'],
            'sync_key' => $event['sync_key'],
            'api_source_url' => $apiSourceUrl,
            'narration' => $event['description'],
            'payload' => $event['payload'],
        );

        if (!empty($event['payload']['lines']) && is_array($event['payload']['lines'])) {
            $payload['lines'] = $event['payload']['lines'];
        }

        return $payload;
    }

    protected function fetchJson($url, $method = 'GET', array $params = array(), array $headers = array(), array $body = null, $timeout = 20)
    {
        $method = strtoupper($method);
        $finalUrl = $url;

        if ($method === 'GET' && !empty($params)) {
            $separator = strpos($finalUrl, '?') === false ? '?' : '&';
            $finalUrl .= $separator . http_build_query($params);
        }

        if (!function_exists('curl_init')) {
            return array('success' => false, 'message' => 'cURL extension is not enabled in PHP.');
        }

        $curl = curl_init();
        $curlHeaders = array('Accept: application/json');
        foreach ($headers as $key => $value) {
            if (is_string($key)) {
                $curlHeaders[] = $key . ': ' . $value;
            } else {
                $curlHeaders[] = (string)$value;
            }
        }

        $options = array(
            CURLOPT_URL => $finalUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $curlHeaders,
        );

        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $postBody = $body !== null ? $body : $params;
            $options[CURLOPT_POSTFIELDS] = json_encode($postBody);
            $curlHeaders[] = 'Content-Type: application/json';
            $options[CURLOPT_HTTPHEADER] = $curlHeaders;
        }

        curl_setopt_array($curl, $options);
        $raw = curl_exec($curl);
        $errno = curl_errno($curl);
        $error = curl_error($curl);
        $httpStatus = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($errno) {
            return array(
                'success' => false,
                'message' => 'API request failed: ' . $error,
                'http_status' => $httpStatus,
                'raw_excerpt' => substr((string)$raw, 0, 1000),
            );
        }

        if ($httpStatus < 200 || $httpStatus >= 300) {
            return array(
                'success' => false,
                'message' => 'API returned HTTP status ' . $httpStatus,
                'http_status' => $httpStatus,
                'raw_excerpt' => substr((string)$raw, 0, 1000),
            );
        }

        $json = json_decode((string)$raw, true);
        if (!is_array($json)) {
            return array(
                'success' => false,
                'message' => 'API response is not valid JSON.',
                'http_status' => $httpStatus,
                'raw_excerpt' => substr((string)$raw, 0, 1000),
            );
        }

        return array(
            'success' => true,
            'message' => 'API JSON loaded successfully.',
            'http_status' => $httpStatus,
            'json' => $json,
            'url' => $finalUrl,
        );
    }

    protected function decodeJsonArray($json)
    {
        if ($json === null || trim((string)$json) === '') {
            return array();
        }
        $data = json_decode((string)$json, true);
        return is_array($data) ? $data : array();
    }

    protected function maskHeaders(array $headers)
    {
        $masked = array();
        foreach ($headers as $key => $value) {
            $name = is_string($key) ? $key : (string)$value;
            if (stripos($name, 'authorization') !== false || stripos($name, 'token') !== false) {
                $masked[$key] = '***';
            } else {
                $masked[$key] = $value;
            }
        }
        return $masked;
    }

    protected function eventHash(array $event)
    {
        return hash('sha256', json_encode($event));
    }

    protected function money($value)
    {
        return round((float)$value, 2);
    }
}
