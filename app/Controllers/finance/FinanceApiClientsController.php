<?php

namespace App\Controllers\finance;

use Config\Finance_Database;

/**
 * FinanceApiClientsController
 *
 * Settings UI controller for Finance API clients.
 * Stores only SHA-256 API key hashes. Plain keys are shown only once after create/regenerate.
 * PHP 7.4.33 compatible.
 */
class FinanceApiClientsController extends Finance_BaseController
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct()
    {
        $this->db = Finance_Database::ci();
    }

    public function list()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        try {
            $companyId = $this->resolveCompanyId();
            $rows = $this->db->table('finance_api_clients')
                ->where('company_id', $companyId)
                ->orderBy('source_module', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            $statsByModule = $this->requestStatsByModule($companyId);
            $summary = array(
                'total' => count($rows),
                'active' => 0,
                'inactive' => 0,
                'accepted_logs' => 0,
                'failed_logs' => 0,
            );

            foreach ($rows as &$row) {
                $module = (string)($row['source_module'] ?? '');
                $stats = isset($statsByModule[$module]) ? $statsByModule[$module] : array(
                    'total_requests' => 0,
                    'accepted_requests' => 0,
                    'failed_requests' => 0,
                    'last_log_at' => null,
                );
                $row['allowed_events'] = $this->decodeEvents(isset($row['allowed_events_json']) ? $row['allowed_events_json'] : null);
                $row['key_hint'] = 'Stored as SHA-256 hash';
                $row['total_requests'] = (int)$stats['total_requests'];
                $row['accepted_requests'] = (int)$stats['accepted_requests'];
                $row['failed_requests'] = (int)$stats['failed_requests'];
                $row['last_log_at'] = $stats['last_log_at'];
                unset($row['api_key_hash'], $row['allowed_events_json']);

                if ((string)$row['status'] === 'active') {
                    $summary['active']++;
                } else {
                    $summary['inactive']++;
                }
                $summary['accepted_logs'] += (int)$stats['accepted_requests'];
                $summary['failed_logs'] += (int)$stats['failed_requests'];
            }
            unset($row);

            return $this->financeJsonSuccess(array(
                'company_id' => $companyId,
                'rows' => $rows,
                'summary' => $summary,
            ), 'Finance API clients loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance API clients list failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load API clients: ' . $e->getMessage(), 500);
        }
    }

    public function show($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        try {
            $companyId = $this->resolveCompanyId();
            $client = $this->findClient((int)$id, $companyId);
            if (!$client) {
                return $this->financeJsonError('Finance API client not found.', 404);
            }

            $client['allowed_events'] = $this->decodeEvents(isset($client['allowed_events_json']) ? $client['allowed_events_json'] : null);
            $client['key_hint'] = 'Stored as SHA-256 hash';
            unset($client['api_key_hash'], $client['allowed_events_json']);

            $logs = $this->db->table('finance_api_request_logs')
                ->select('id, endpoint, method, request_ref, idempotency_key, status, http_status, message, created_at')
                ->where('company_id', $companyId)
                ->where('source_module', (string)$client['source_module'])
                ->orderBy('id', 'DESC')
                ->limit(20)
                ->get()
                ->getResultArray();

            return $this->financeJsonSuccess(array(
                'client' => $client,
                'recent_logs' => $logs,
            ), 'Finance API client details loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance API client show failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load API client details: ' . $e->getMessage(), 500);
        }
    }

    public function save()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        try {
            $payload = $this->readPayload();
            $companyId = isset($payload['company_id']) ? (int)$payload['company_id'] : $this->resolveCompanyId();
            if ($companyId <= 0) {
                $companyId = 1;
            }

            $id = isset($payload['id']) ? (int)$payload['id'] : 0;
            $sourceModule = $this->normalizeModule(isset($payload['source_module']) ? (string)$payload['source_module'] : '');
            $clientName = trim((string)($payload['client_name'] ?? ''));
            $status = strtolower(trim((string)($payload['status'] ?? 'active'))) === 'inactive' ? 'inactive' : 'active';
            $events = $this->normalizeEvents(isset($payload['allowed_events']) ? $payload['allowed_events'] : array());

            if ($sourceModule === '') {
                return $this->financeJsonError('Source module is required.', 422);
            }
            if ($clientName === '') {
                return $this->financeJsonError('Client name is required.', 422);
            }
            if (empty($events)) {
                return $this->financeJsonError('At least one allowed event type is required.', 422);
            }

            $now = date('Y-m-d H:i:s');
            $save = array(
                'company_id' => $companyId,
                'source_module' => $sourceModule,
                'client_name' => $clientName,
                'allowed_events_json' => json_encode($events),
                'status' => $status,
                'updated_at' => $now,
            );

            $plainKey = null;
            if ($id > 0) {
                $existing = $this->findClient($id, $companyId);
                if (!$existing) {
                    return $this->financeJsonError('Finance API client not found.', 404);
                }
                $this->db->table('finance_api_clients')->where('id', $id)->where('company_id', $companyId)->update($save);
            } else {
                $plainKey = $this->generateApiKey($sourceModule);
                $save['api_key_hash'] = hash('sha256', $plainKey);
                $save['created_at'] = $now;
                $this->db->table('finance_api_clients')->insert($save);
                $id = (int)$this->db->insertID();
            }

            return $this->financeJsonSuccess(array(
                'id' => $id,
                'api_key' => $plainKey,
            ), $plainKey ? 'Finance API client created. Copy the key now.' : 'Finance API client saved.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance API client save failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to save API client: ' . $e->getMessage(), 500);
        }
    }

    public function toggle($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        try {
            $companyId = $this->resolveCompanyId();
            $client = $this->findClient((int)$id, $companyId);
            if (!$client) {
                return $this->financeJsonError('Finance API client not found.', 404);
            }

            $next = (string)$client['status'] === 'active' ? 'inactive' : 'active';
            $this->db->table('finance_api_clients')
                ->where('id', (int)$id)
                ->where('company_id', $companyId)
                ->update(array('status' => $next, 'updated_at' => date('Y-m-d H:i:s')));

            return $this->financeJsonSuccess(array('id' => (int)$id, 'status' => $next), 'Finance API client ' . $next . '.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance API client toggle failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to toggle API client: ' . $e->getMessage(), 500);
        }
    }

    public function regenerateKey($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        try {
            $companyId = $this->resolveCompanyId();
            $client = $this->findClient((int)$id, $companyId);
            if (!$client) {
                return $this->financeJsonError('Finance API client not found.', 404);
            }

            $plainKey = $this->generateApiKey((string)$client['source_module']);
            $this->db->table('finance_api_clients')
                ->where('id', (int)$id)
                ->where('company_id', $companyId)
                ->update(array(
                    'api_key_hash' => hash('sha256', $plainKey),
                    'updated_at' => date('Y-m-d H:i:s'),
                ));

            return $this->financeJsonSuccess(array(
                'id' => (int)$id,
                'api_key' => $plainKey,
            ), 'Finance API key regenerated. Copy it now.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance API key regenerate failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to regenerate API key: ' . $e->getMessage(), 500);
        }
    }

    private function readPayload()
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        return is_array($payload) ? $payload : array();
    }

    private function resolveCompanyId()
    {
        $payload = $this->readPayload();
        $requestCompanyId = isset($payload['company_id']) ? (int)$payload['company_id'] : (int)$this->request->getGet('company_id');
        if ($requestCompanyId > 0) {
            return $requestCompanyId;
        }

        $context = $this->getFinanceContext();
        $companyId = (int)($context['company_id'] ?? 0);
        if ($companyId > 0) {
            return $companyId;
        }
        $brandId = (int)($context['brand_id'] ?? 0);
        if ($brandId > 0) {
            return $brandId;
        }
        return 1;
    }

    private function findClient($id, $companyId)
    {
        if ((int)$id <= 0) {
            return null;
        }
        return $this->db->table('finance_api_clients')
            ->where('id', (int)$id)
            ->where('company_id', (int)$companyId)
            ->get()
            ->getRowArray();
    }

    private function requestStatsByModule($companyId)
    {
        $stats = array();
        $rows = $this->db->table('finance_api_request_logs')
            ->select('source_module, COUNT(*) AS total_requests, MAX(created_at) AS last_log_at')
            ->select("SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) AS accepted_requests", false)
            ->select("SUM(CASE WHEN status IN ('failed','unauthorized','rejected') THEN 1 ELSE 0 END) AS failed_requests", false)
            ->where('company_id', (int)$companyId)
            ->groupBy('source_module')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $stats[(string)$row['source_module']] = array(
                'total_requests' => (int)$row['total_requests'],
                'accepted_requests' => (int)$row['accepted_requests'],
                'failed_requests' => (int)$row['failed_requests'],
                'last_log_at' => $row['last_log_at'],
            );
        }
        return $stats;
    }

    private function decodeEvents($json)
    {
        if ($json === null || $json === '') {
            return array();
        }
        $decoded = json_decode((string)$json, true);
        if (!is_array($decoded)) {
            return array();
        }
        $events = array();
        foreach ($decoded as $event) {
            $event = trim((string)$event);
            if ($event !== '' && !in_array($event, $events, true)) {
                $events[] = $event;
            }
        }
        return $events;
    }

    private function normalizeEvents($value)
    {
        if (is_string($value)) {
            $value = preg_split('/[\r\n,]+/', $value);
        }
        if (!is_array($value)) {
            $value = array();
        }
        $events = array();
        foreach ($value as $event) {
            $event = strtolower(trim((string)$event));
            $event = preg_replace('/[^a-z0-9_\-\.]/', '', $event);
            if ($event !== '' && !in_array($event, $events, true)) {
                $events[] = $event;
            }
        }
        return $events;
    }

    private function normalizeModule($module)
    {
        $module = strtolower(trim((string)$module));
        return preg_replace('/[^a-z0-9_\-]/', '', $module);
    }

    private function generateApiKey($sourceModule)
    {
        try {
            $suffix = bin2hex(random_bytes(8));
        } catch (\Throwable $e) {
            $suffix = substr(hash('sha256', uniqid('', true)), 0, 16);
        }
        return $this->normalizeModule($sourceModule) . '-finance-key-' . date('Ymd') . '-' . $suffix;
    }
}
