<?php

namespace App\Controllers\finance;

use Config\Finance_Database;

/**
 * FinanceApiLogsController
 *
 * UI-facing Finance API request log reader for Finance -> Requests -> API Logs tab.
 * Reads finance_api_request_logs from finance_db. Does not modify posting workflow.
 * PHP 7.4.33 compatible.
 */
class FinanceApiLogsController extends Finance_BaseController
{
    public function list()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        try {
            $db = Finance_Database::ci();
            if (!$db->tableExists('finance_api_request_logs')) {
                return $this->jsonSuccess(array(
                    'rows' => array(),
                    'stats' => $this->emptyStats(),
                    'table_exists' => false,
                ), 'Finance API log table is not installed yet.');
            }

            $companyId = $this->getFinanceCompanyId();
            if ($companyId <= 0) {
                $companyId = (int)($this->request->getGet('company_id') ?: 1);
            }
            if ($companyId <= 0) {
                $companyId = 1;
            }

            $status = strtolower(trim((string)$this->request->getGet('status')));
            $sourceModule = strtolower(trim((string)$this->request->getGet('source_module')));
            $period = strtolower(trim((string)$this->request->getGet('period')));
            $search = trim((string)$this->request->getGet('search'));
            $limit = (int)($this->request->getGet('limit') ?: 150);
            if ($limit <= 0) {
                $limit = 150;
            }
            if ($limit > 500) {
                $limit = 500;
            }

            $builder = $db->table('finance_api_request_logs')
                ->select('id, company_id, source_module, endpoint, method, request_ref, idempotency_key, request_hash, status, http_status, message, ip_address, user_agent, created_at')
                ->where('company_id', $companyId);

            if ($status !== '' && $status !== 'all') {
                $builder->where('status', $status);
            }

            if ($sourceModule !== '' && $sourceModule !== 'all') {
                $builder->where('source_module', $sourceModule);
            }

            $fromDate = $this->periodStartDate($period);
            if ($fromDate !== '') {
                $builder->where('created_at >=', $fromDate . ' 00:00:00');
            }

            if ($search !== '') {
                $builder->groupStart()
                    ->like('request_ref', $search)
                    ->orLike('idempotency_key', $search)
                    ->orLike('endpoint', $search)
                    ->orLike('message', $search)
                    ->orLike('source_module', $search)
                    ->groupEnd();
            }

            $rows = $builder
                ->orderBy('id', 'DESC')
                ->limit($limit)
                ->get()
                ->getResultArray();

            return $this->jsonSuccess(array(
                'company_id' => $companyId,
                'rows' => is_array($rows) ? $rows : array(),
                'stats' => $this->statsFromRows(is_array($rows) ? $rows : array()),
                'table_exists' => true,
            ), 'Finance API logs loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance API logs list failed: ' . $e->getMessage());
            return $this->jsonError('Unable to load Finance API logs: ' . $e->getMessage(), 500);
        }
    }

    public function show($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        try {
            $logId = (int)$id;
            if ($logId <= 0) {
                return $this->jsonError('Invalid API log id.', 422);
            }

            $db = Finance_Database::ci();
            if (!$db->tableExists('finance_api_request_logs')) {
                return $this->jsonError('Finance API log table is not installed yet.', 404);
            }

            $companyId = $this->getFinanceCompanyId();
            if ($companyId <= 0) {
                $companyId = (int)($this->request->getGet('company_id') ?: 1);
            }
            if ($companyId <= 0) {
                $companyId = 1;
            }

            $row = $db->table('finance_api_request_logs')
                ->where('id', $logId)
                ->where('company_id', $companyId)
                ->get()
                ->getRowArray();

            if (!is_array($row)) {
                return $this->jsonError('Finance API log not found.', 404);
            }

            return $this->jsonSuccess(array(
                'row' => $row,
                'request_payload' => $this->decodeJsonField(isset($row['request_payload_json']) ? $row['request_payload_json'] : ''),
                'response_payload' => $this->decodeJsonField(isset($row['response_payload_json']) ? $row['response_payload_json'] : ''),
            ), 'Finance API log loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance API log show failed: ' . $e->getMessage());
            return $this->jsonError('Unable to load Finance API log: ' . $e->getMessage(), 500);
        }
    }

    private function periodStartDate(string $period): string
    {
        $period = strtolower(trim($period));
        if ($period === 'today') {
            return date('Y-m-d');
        }
        if ($period === 'week') {
            return date('Y-m-d', strtotime('monday this week'));
        }
        if ($period === 'month') {
            return date('Y-m-01');
        }
        if ($period === 'year') {
            return date('Y-01-01');
        }
        return '';
    }

    private function emptyStats(): array
    {
        return array(
            'total' => 0,
            'internal' => 0,
            'external' => 0,
            'pending' => 0,
            'in_review' => 0,
            'approved' => 0,
            'urgent' => 0,
        );
    }

    private function statsFromRows(array $rows): array
    {
        $stats = $this->emptyStats();
        $stats['total'] = count($rows);

        foreach ($rows as $row) {
            if (!empty($row['source_module'])) {
                $stats['external']++;
            }

            $status = strtolower((string)($row['status'] ?? 'info'));
            if ($status === 'accepted') {
                $stats['approved']++;
            } elseif ($status === 'duplicate' || $status === 'info') {
                $stats['in_review']++;
            } elseif ($status === 'failed' || $status === 'unauthorized' || $status === 'rejected') {
                $stats['pending']++;
                $stats['urgent']++;
            }
        }

        return $stats;
    }

    private function decodeJsonField($value): array
    {
        $value = trim((string)$value);
        if ($value === '') {
            return array();
        }

        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        return array('raw' => $value);
    }

    private function jsonSuccess(array $data, string $message)
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        ));
    }

    private function jsonError(string $message, int $statusCode = 400, array $data = array())
    {
        return $this->response->setStatusCode($statusCode)->setJSON(array(
            'success' => false,
            'message' => $message,
            'data' => $data,
        ));
    }
}
