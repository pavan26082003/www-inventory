<?php

namespace App\Models\Procurement;

use Config\Database;
use Config\Procurement_Database;

/**
 * Shared workflow helpers for Procurement module models.
 * Added because the uploaded module models extend ProcurementWorkflowBaseModel.
 * PHP 7.4.33 compatible.
 */
class ProcurementWorkflowBaseModel extends ProcurementBaseModel
{
    protected $erpDb;

    public function __construct()
    {
        parent::__construct();
        $this->erpDb = $this->connectErpDb();
    }

    protected function connectErpDb()
    {
        try {
            $cfg = new Procurement_Database();
            return Database::connect($cfg->erp_core, false);
        } catch (\Throwable $e) {
            return $this->db;
        }
    }

    protected function now()
    {
        return date('Y-m-d H:i:s');
    }

    protected function nowValue()
    {
        return $this->now();
    }

    protected function safeInt($value)
    {
        return is_numeric($value) ? (int)$value : 0;
    }

    protected function integer($value)
    {
        return $this->safeInt($value);
    }

    protected function safeNumber($value)
    {
        return is_numeric($value) ? (float)$value : 0.0;
    }

    protected function numeric($value)
    {
        return $this->safeNumber($value);
    }

    protected function clean($value)
    {
        return trim((string)$value);
    }

    protected function jsonEncode($data)
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function encodeJson($data)
    {
        return $this->jsonEncode($data);
    }

    protected function brandId($user = null)
    {
        $brandId = parent::brandId($user);
        return $brandId > 0 ? $brandId : 0;
    }

    protected function branchId($user = null)
    {
        $branchId = parent::branchId($user);
        return $branchId > 0 ? $branchId : 0;
    }

    protected function userId($user)
    {
        if (is_array($user)) {
            foreach (array('user_id', 'main_user_id', 'id') as $key) {
                if (isset($user[$key]) && (int)$user[$key] > 0) {
                    return (int)$user[$key];
                }
            }
        }

        return null;
    }

    protected function resolveBrandId($user)
    {
        return $this->brandId($user);
    }

    protected function resolveUserId($user)
    {
        return $this->userId($user);
    }

    protected function makeToken()
    {
        try {
            return bin2hex(random_bytes(32));
        } catch (\Throwable $e) {
            return sha1(uniqid('', true) . mt_rand(1000, 9999));
        }
    }

    protected function makeNo($prefix)
    {
        $prefix = strtoupper(trim((string)$prefix));
        if ($prefix === '') {
            $prefix = 'DOC';
        }

        return $prefix . '-' . date('Ymd-His') . '-' . mt_rand(100, 999);
    }

    /**
     * Build child document numbers from the same source request number.
     * The source request number remains the tracking ID; RFQ/Finance/PO numbers
     * are only document references and are kept readable instead of random.
     */
    protected function makeRequestLinkedNo($prefix, $requestNo, $table = '', $column = '', $brandId = 0, $maxLength = 120)
    {
        $prefix = strtoupper(trim((string)$prefix));
        if ($prefix === '') {
            $prefix = 'DOC';
        }

        $requestNo = trim((string)$requestNo);
        if ($requestNo === '') {
            return $this->makeNo($prefix);
        }

        $safeRequestNo = preg_replace('/[^A-Za-z0-9_-]+/', '-', $requestNo);
        $safeRequestNo = trim((string)$safeRequestNo, '-');
        if ($safeRequestNo === '') {
            return $this->makeNo($prefix);
        }

        $base = $prefix . '-' . $safeRequestNo;
        if (strlen($base) > $maxLength) {
            $base = substr($base, 0, $maxLength);
        }

        if ($table === '' || $column === '' || !$this->tableExists($table)) {
            return $base;
        }

        try {
            $candidate = $base;
            for ($i = 1; $i <= 50; $i++) {
                $builder = $this->db->table($table)->where($column, $candidate);
                if ($brandId > 0 && $this->hasColumn($table, 'brand_id')) {
                    $builder->where('brand_id', (int)$brandId);
                }

                $exists = $builder->countAllResults();
                if ($exists <= 0) {
                    return $candidate;
                }

                $suffix = '-' . ($i + 1);
                $candidate = substr($base, 0, $maxLength - strlen($suffix)) . $suffix;
            }
        } catch (\Throwable $e) {
        }

        return substr($base, 0, max(1, $maxLength - 5)) . '-' . mt_rand(1000, 9999);
    }

    protected function isLocalGeneratedRequestNo($value)
    {
        $value = strtoupper(trim((string)$value));
        return $value === ''
            || strpos($value, 'SRC-') === 0
            || preg_match('/^REQ-\d+$/', $value) === 1;
    }

    protected function decodeArrayJson($json)
    {
        $json = trim((string)$json);
        if ($json === '') {
            return array();
        }

        $data = json_decode($json, true);
        return is_array($data) ? $data : array();
    }

    protected function rowTrackingRequestNo($row)
    {
        if (!is_array($row)) {
            return '';
        }

        foreach (array('tracking_request_no', 'erp_request_no') as $key) {
            if (isset($row[$key]) && trim((string)$row[$key]) !== '' && !$this->isLocalGeneratedRequestNo($row[$key])) {
                return trim((string)$row[$key]);
            }
        }

        foreach (array('source_payload_json', 'request_payload_json', 'inventory_payload_json', 'payload_json') as $jsonKey) {
            if (empty($row[$jsonKey])) {
                continue;
            }

            $payload = $this->decodeArrayJson($row[$jsonKey]);
            foreach (array('tracking_request_no', 'request_no', 'erp_request_no', 'original_request_no') as $payloadKey) {
                if (isset($payload[$payloadKey]) && trim((string)$payload[$payloadKey]) !== '' && !$this->isLocalGeneratedRequestNo($payload[$payloadKey])) {
                    return trim((string)$payload[$payloadKey]);
                }
            }
        }

        foreach (array('request_no', 'parent_request_no', 'source_reference_no') as $key) {
            if (isset($row[$key]) && trim((string)$row[$key]) !== '') {
                return trim((string)$row[$key]);
            }
        }

        return '';
    }

    protected function normaliseTrackingRequestRow($row)
    {
        if (!is_array($row)) {
            return $row;
        }

        $trackingRequestNo = $this->rowTrackingRequestNo($row);
        if ($trackingRequestNo !== '') {
            $row['tracking_request_no'] = $trackingRequestNo;
            if (!isset($row['request_no']) || $this->isLocalGeneratedRequestNo($row['request_no'])) {
                $row['request_no'] = $trackingRequestNo;
            }
        }

        return $row;
    }

    protected function tableExists($table, $erp = false)
    {
        try {
            $db = $erp ? $this->erpDb : $this->db;
            return in_array($table, $db->listTables(), true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function hasColumn($table, $column, $erp = false)
    {
        try {
            $db = $erp ? $this->erpDb : $this->db;
            return in_array($column, $db->getFieldNames($table), true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function onlyExistingColumns($table, $data, $erp = false)
    {
        try {
            $db = $erp ? $this->erpDb : $this->db;
            $columns = $db->getFieldNames($table);
        } catch (\Throwable $e) {
            $columns = array();
        }

        if (empty($columns)) {
            return array();
        }

        $clean = array();
        foreach ($data as $key => $value) {
            if (in_array($key, $columns, true)) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    protected function addActivity($sourcingId, $eventKey, $eventTitle, $eventNote = '', $payload = array(), $userId = null)
    {
        try {
            $table = 'proc_pm_activity_logs';

            if (!$this->tableExists($table)) {
                return false;
            }

            $data = $this->onlyExistingColumns($table, array(
                'sourcing_request_id' => (int)$sourcingId,
                'event_key' => $eventKey,
                'event_title' => $eventTitle,
                'event_note' => $eventNote,
                'payload_json' => $this->jsonEncode($payload),
                'created_by_user_id' => $userId,
                'created_at' => $this->now()
            ));

            if (!empty($data)) {
                $this->db->table($table)->insert($data);
                return true;
            }
        } catch (\Throwable $e) {
        }

        return false;
    }

    protected function erpBridgeRequestRow($erpRequestId)
    {
        $erpRequestId = (int) $erpRequestId;

        if ($erpRequestId <= 0 || !$this->erpDb) {
            return array();
        }

        try {
            return $this->erpDb->table('erp_requests')
                ->where('id', $erpRequestId)
                ->get(1)
                ->getRowArray() ?: array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function erpBridgeIntegrationRow($erpRequestId, $sourceModule, $targetModule, $referenceType = '', $referenceId = 0)
    {
        $erpRequestId = (int) $erpRequestId;

        if ($erpRequestId <= 0 || !$this->erpDb) {
            return array();
        }

        try {
            $builder = $this->erpDb->table('erp_module_integration_requests')
                ->where('request_id', $erpRequestId)
                ->where('source_module', (string) $sourceModule)
                ->where('target_module', (string) $targetModule);

            if ($referenceType !== '') {
                $builder->where('reference_type', (string) $referenceType);
            }

            if ((int) $referenceId > 0) {
                $builder->where('reference_id', (int) $referenceId);
            }

            return $builder->orderBy('id', 'DESC')->get(1)->getRowArray() ?: array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function erpBridgeFinanceStatus($erpRequestId, $referenceType = 'proc_pm_finance_handoff', $referenceId = 0)
    {
        $erp = $this->erpBridgeRequestRow($erpRequestId);

        if (empty($erp)) {
            return array();
        }

        $outboundMir = $this->erpBridgeIntegrationRow($erpRequestId, 'procurement', 'finance', $referenceType, $referenceId);
        $inboundMir = $this->erpBridgeIntegrationRow($erpRequestId, 'finance', 'procurement', $referenceType, $referenceId);
        $hasFinanceMir = !empty($outboundMir) || !empty($inboundMir);

        $erpSource = strtolower((string) ($erp['source_module'] ?? ''));
        $erpTarget = strtolower((string) ($erp['target_module'] ?? ''));
        $erpSourceRef = strtolower((string) ($erp['source_reference_type'] ?? ''));
        $isDedicatedFinanceErpRow = $erpSource === 'procurement'
            && $erpTarget === 'finance'
            && (
                $referenceType === ''
                || $erpSourceRef === strtolower((string) $referenceType)
                || strtolower((string) ($erp['request_type'] ?? '')) === 'procurement_finance_approval'
            );

        /*
         * Module interaction lives in erp_db only.
         * - Inventory→Procurement original rows: Finance decision MUST come from MIR
         *   (erp_requests may already say approved for procurement accept).
         * - Dedicated procurement→finance erp_requests rows: Finance updates the
         *   common request itself; honor erp_requests approval/status.
         */
        $approvalStatus = $hasFinanceMir ? 'pending' : '';
        $requestStatus = $hasFinanceMir ? 'pending' : '';
        $response = array();

        if ($isDedicatedFinanceErpRow) {
            $approvalStatus = strtolower((string) ($erp['approval_status'] ?? ''));
            $requestStatus = strtolower((string) ($erp['request_status'] ?? ''));
            $response = $this->decodeArrayJson($erp['response_payload_json'] ?? '');
        } elseif (!$hasFinanceMir) {
            // No MIR and not a dedicated finance row — leave as unknown/pending.
            $approvalStatus = '';
            $requestStatus = '';
        }

        foreach (array($outboundMir, $inboundMir) as $mir) {
            if (empty($mir)) {
                continue;
            }

            $mirStatus = strtolower((string) ($mir['request_status'] ?? ''));

            if (in_array($mirStatus, array('approved', 'accepted', 'completed'), true)) {
                $mirResponse = !empty($mir['response_json']) ? $this->decodeArrayJson($mir['response_json']) : array();
                $payloadStatus = '';
                if (!empty($mirResponse['payment_status'])) {
                    $payloadStatus = strtolower(trim((string) $mirResponse['payment_status']));
                } elseif (!empty($mirResponse['finance_payment_status'])) {
                    $payloadStatus = strtolower(trim((string) $mirResponse['finance_payment_status']));
                } elseif (!empty($mirResponse['payload']['status'])) {
                    $payloadStatus = strtolower(trim((string) $mirResponse['payload']['status']));
                } elseif (!empty($mirResponse['bridge']['request_status'])) {
                    $payloadStatus = strtolower(trim((string) $mirResponse['bridge']['request_status']));
                }
                $requestKey = strtolower(trim((string) ($mir['request_key'] ?? '')));
                if ($payloadStatus === 'paid' || $mirStatus === 'paid' || (strpos($requestKey, 'bank_payment') !== false && $payloadStatus === 'paid')) {
                    $approvalStatus = 'approved';
                    $requestStatus = 'paid';
                } elseif ($mirStatus === 'completed' && $payloadStatus === 'paid') {
                    $approvalStatus = 'approved';
                    $requestStatus = 'paid';
                } else {
                    $approvalStatus = 'approved';
                    $requestStatus = 'approved';
                }
            } elseif ($mirStatus === 'paid') {
                $approvalStatus = 'approved';
                $requestStatus = 'paid';
            } elseif (in_array($mirStatus, array('rejected', 'declined', 'failed'), true)) {
                $approvalStatus = 'rejected';
                $requestStatus = 'rejected';
            } elseif (in_array($mirStatus, array('pending', 'processing', 'submitted'), true)) {
                // Dedicated finance erp_requests may already be approved while outbound MIR
                // is still "pending" until Finance writes response — keep ERP decision.
                if (!$isDedicatedFinanceErpRow || !in_array($approvalStatus, array('approved', 'accepted', 'rejected', 'declined'), true)) {
                    $approvalStatus = 'pending';
                    $requestStatus = $mirStatus;
                }
            }

            if (!empty($mir['response_json'])) {
                $mirResponse = $this->decodeArrayJson($mir['response_json']);
                if (!empty($mirResponse)) {
                    $response = $mirResponse;
                }
            }
        }

        $financeStatus = 'pending';

        if ($requestStatus === 'paid') {
            $financeStatus = 'paid';
        } elseif (in_array($approvalStatus, array('approved', 'accepted'), true) || in_array($requestStatus, array('approved', 'accepted', 'completed'), true)) {
            $financeStatus = 'approved';
        } elseif (in_array($approvalStatus, array('rejected', 'declined'), true) || in_array($requestStatus, array('rejected', 'declined'), true)) {
            $financeStatus = 'rejected';
        }

        return array(
            'erp' => $erp,
            'finance_status' => $financeStatus,
            'approval_status' => $approvalStatus,
            'request_status' => $requestStatus,
            'response' => $response,
            'outbound_mir' => $outboundMir,
            'inbound_mir' => $inboundMir
        );
    }

    protected function procurementContext($user)
    {
        return $this->integrationService()->contextFromUser($user);
    }

    protected function integrationService()
    {
        static $service = null;

        if ($service === null) {
            $service = new ProcurementIntegrationModel();
        }

        return $service;
    }

    protected function moduleIntegrationMode($user, $module)
    {
        return $this->integrationService()->integrationMode($this->procurementContext($user), $module);
    }

    protected function dispatchModuleOutbound($user, $targetModule, array $mirData, array $options = array())
    {
        return $this->integrationService()->dispatchOutbound($this->procurementContext($user), $targetModule, $mirData, $options);
    }

    protected function erpBridgeUpdateRequest($erpRequestId, array $data)
    {
        $erpRequestId = (int) $erpRequestId;

        if ($erpRequestId <= 0 || !$this->erpDb || empty($data)) {
            return false;
        }

        try {
            $update = $this->onlyExistingColumns('erp_requests', $data, true);

            if (empty($update)) {
                return false;
            }

            $this->erpDb->table('erp_requests')
                ->where('id', $erpRequestId)
                ->update($update);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
