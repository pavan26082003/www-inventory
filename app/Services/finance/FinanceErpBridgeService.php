<?php

namespace App\Services\finance;

use Config\ERP_Database;
use RuntimeException;

/**
 * Common ERP bridge (erp_db) for all Finance module integrations.
 * Inbound: read pending requests from erp_module_integration_requests / erp_requests.
 * Outbound: write decisions, posting outcomes and bank status back to erp_db.
 */
class FinanceErpBridgeService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $erpDb;

    /** @var array<int, string> */
    protected $inboundModules = array(
        'procurement',
        'inventory',
        'assets',
        'asset_management',
        'hrms',
        'payroll',
        'ems',
    );

    public function __construct()
    {
        $this->erpDb = ERP_Database::ci();
    }

    public function isAvailable()
    {
        try {
            return $this->erpDb->tableExists('erp_module_integration_requests')
                && $this->erpDb->tableExists('erp_requests');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param array $bridgeRow finance_module_bridge_requests row
     * @param array $financeRequest finance_requests row
     * @param string $decision approved|rejected
     */
    public function recordFinanceDecision(array $bridgeRow, array $financeRequest, $decision, $userId = 0, $note = '')
    {
        if (!$this->isAvailable()) {
            return array(
                'updated' => false,
                'skipped' => true,
                'reason' => 'ERP bridge tables are not available.',
            );
        }

        $decision = strtolower(trim((string) $decision));
        if (!in_array($decision, array('approved', 'rejected'), true)) {
            return array('updated' => false, 'skipped' => true, 'reason' => 'Unsupported decision.');
        }

        $erpRequestId = (int) ($bridgeRow['erp_request_id'] ?? 0);
        $referenceType = trim((string) ($bridgeRow['reference_type'] ?? ''));
        $referenceId = (int) ($bridgeRow['reference_id'] ?? 0);
        $brandId = (int) ($bridgeRow['brand_id'] ?? ($financeRequest['company_id'] ?? 0));
        $userId = (int) $userId;
        $now = date('Y-m-d H:i:s');

        $integration = $this->findIntegrationRequest($erpRequestId, $referenceType, $referenceId);
        if (!$integration) {
            return array(
                'updated' => false,
                'skipped' => true,
                'reason' => 'ERP integration request row not found.',
                'erp_request_id' => $erpRequestId,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
            );
        }

        $requestKey = $this->resolveDecisionRequestKey(
            (string) ($bridgeRow['request_key'] ?? ($integration['request_key'] ?? '')),
            $decision
        );
        $integrationStatus = $decision === 'approved' ? 'approved' : 'rejected';
        $targetModule = (string) ($bridgeRow['source_module'] ?? ($integration['source_module'] ?? 'procurement'));
        $eventTitle = $decision === 'approved'
            ? 'Finance approved ' . $targetModule . ' request'
            : 'Finance rejected ' . $targetModule . ' request';

        $responsePayload = array(
            'bridge' => array(
                'request_id' => $erpRequestId,
                'source_module' => 'finance',
                'target_module' => $targetModule,
                'request_key' => $requestKey,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'request_status' => $integrationStatus,
            ),
            'payload' => array(
                'finance_request_id' => (int) ($financeRequest['id'] ?? 0),
                'finance_request_code' => (string) ($financeRequest['request_code'] ?? ''),
                'erp_request_id' => $erpRequestId,
                'original_erp_request_id' => $erpRequestId,
                'decision' => $decision,
                'decision_note' => (string) $note,
                'decided_at' => $now,
                'decided_by' => $userId > 0 ? $userId : null,
            ),
        );

        $this->erpDb->table('erp_module_integration_requests')
            ->where('id', (int) $integration['id'])
            ->update(array(
                'request_key' => $requestKey,
                'request_status' => $integrationStatus,
                'response_json' => json_encode($responsePayload),
                'processed_at' => $now,
                'error_message' => null,
            ));

        if ($erpRequestId > 0) {
            $requestUpdate = array(
                'approval_status' => $decision,
                'request_status' => $decision === 'approved' ? 'approved' : 'rejected',
                'response_payload_json' => json_encode($responsePayload),
                'updated_by_user_id' => $userId > 0 ? $userId : null,
                'updated_at' => $now,
            );
            if ($decision === 'approved') {
                $requestUpdate['approved_at'] = $now;
            } else {
                $requestUpdate['rejected_at'] = $now;
            }

            $this->erpDb->table('erp_requests')
                ->where('id', $erpRequestId)
                ->update($requestUpdate);

            if ($this->erpDb->tableExists('erp_request_events')) {
                $this->erpDb->table('erp_request_events')->insert(array(
                    'request_id' => $erpRequestId,
                    'brand_id' => $brandId > 0 ? $brandId : null,
                    'event_key' => $requestKey,
                    'event_title' => $eventTitle,
                    'event_note' => (string) $note,
                    'old_approval_status' => (string) ($integration['request_status'] ?? 'pending'),
                    'new_approval_status' => $decision,
                    'old_request_status' => null,
                    'new_request_status' => $decision === 'approved' ? 'approved' : 'rejected',
                    'event_payload_json' => json_encode($responsePayload),
                    'created_by_module' => 'finance',
                    'created_by_user_id' => $userId > 0 ? $userId : null,
                    'status' => 'active',
                    'created_at' => $now,
                ));
            }
        }

        return array(
            'updated' => true,
            'skipped' => false,
            'erp_request_id' => $erpRequestId,
            'erp_integration_request_id' => (int) $integration['id'],
            'request_key' => $requestKey,
            'request_status' => $integrationStatus,
        );
    }

    protected function findIntegrationRequest($erpRequestId, $referenceType, $referenceId)
    {
        $builder = $this->erpDb->table('erp_module_integration_requests');

        if ($erpRequestId > 0) {
            $row = $builder->where('request_id', $erpRequestId)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            if ($row) {
                return $row;
            }
        }

        if ($referenceType !== '' && $referenceId > 0) {
            return $this->erpDb->table('erp_module_integration_requests')
                ->where('reference_type', $referenceType)
                ->where('reference_id', $referenceId)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
        }

        return null;
    }

    public function listPendingFinanceIntegrationRequests($financeCompanyId = 0)
    {
        if (!$this->isAvailable()) {
            return array();
        }

        $financeCompanyId = (int) $financeCompanyId;
        $builder = $this->erpDb->table('erp_module_integration_requests')
            ->where('target_module', 'finance')
            ->groupStart()
                ->where('request_status', 'pending')
                ->orWhere('request_status', 'processing')
                ->orWhere('request_status', 'submitted')
            ->groupEnd()
            ->whereIn('source_module', $this->inboundModules)
            ->orderBy('id', 'ASC');

        if ($financeCompanyId > 0) {
            $builder->groupStart()
                ->where('brand_id', $financeCompanyId)
                ->orWhere('brand_id', null)
                ->orWhere('brand_id', 0)
            ->groupEnd();
        }

        return $builder->get()->getResultArray();
    }

    public function buildEnvelopeFromIntegrationRow(array $integration)
    {
        if (!$this->isAvailable()) {
            return null;
        }

        $erpRequest = null;
        $erpRequestId = (int) ($integration['request_id'] ?? 0);
        if ($erpRequestId > 0) {
            $erpRequest = $this->erpDb->table('erp_requests')
                ->where('id', $erpRequestId)
                ->get()
                ->getRowArray();
        }

        $payload = json_decode((string) ($integration['payload_json'] ?? ''), true);
        if (!is_array($payload)) {
            $payload = array();
        }

        if ($erpRequest) {
            $requestPayload = json_decode((string) ($erpRequest['request_payload_json'] ?? ''), true);
            if (is_array($requestPayload)) {
                $payload = array_merge($requestPayload, $payload);
            }

            // AMS lifecycle receipts live under ams_finance_handoff — flatten for Finance.
            $meta = json_decode((string) ($erpRequest['meta_json'] ?? ''), true);
            $handoff = null;
            if (is_array($requestPayload) && isset($requestPayload['ams_finance_handoff']) && is_array($requestPayload['ams_finance_handoff'])) {
                $handoff = $requestPayload['ams_finance_handoff'];
            } elseif (is_array($meta) && isset($meta['ams_finance_handoff']) && is_array($meta['ams_finance_handoff'])) {
                $handoff = $meta['ams_finance_handoff'];
            }
            if (is_array($handoff)) {
                $payload['ams_finance_handoff'] = $handoff;
                foreach (array(
                    'payment_receipt_path',
                    'payment_receipt_name',
                    'payment_receipt_mime',
                    'payment_receipt_size',
                    'payment_receipt_base64',
                    'payment_receipt_finance_path',
                    'payment_receipt_dms_document_id',
                    'payment_receipt_dms_document_no',
                    'payment_receipt_document_storage',
                    'asset_id',
                    'asset_name',
                    'invoice_no',
                    'vendor',
                    'operational_request_no',
                    'documents',
                ) as $hk) {
                    if ((!isset($payload[$hk]) || $payload[$hk] === '' || $payload[$hk] === null)
                        && array_key_exists($hk, $handoff)
                        && $handoff[$hk] !== ''
                        && $handoff[$hk] !== null
                    ) {
                        $payload[$hk] = $handoff[$hk];
                    }
                }
                if (empty($payload['has_payment_receipt'])
                    && (!empty($payload['payment_receipt_path'])
                        || !empty($payload['payment_receipt_base64'])
                        || !empty($payload['payment_receipt_finance_path'])
                        || !empty($payload['payment_receipt_dms_document_id']))
                ) {
                    $payload['has_payment_receipt'] = 1;
                }
            }

            if (empty($payload['request_title'])) {
                $payload['request_title'] = (string) ($erpRequest['request_title'] ?? 'Module finance request');
            }
            if (empty($payload['request_no'])) {
                $payload['request_no'] = (string) ($erpRequest['request_no'] ?? '');
            }
            if (empty($payload['tracking_request_no'])) {
                $payload['tracking_request_no'] = (string) ($erpRequest['request_no'] ?? '');
            }
            if (empty($payload['brand_id']) && !empty($erpRequest['brand_id'])) {
                $payload['brand_id'] = (int) $erpRequest['brand_id'];
            }
            if (empty($payload['branch_id']) && !empty($erpRequest['branch_id'])) {
                $payload['branch_id'] = (int) $erpRequest['branch_id'];
            }
            if (empty($payload['amount']) && !empty($erpRequest['total_estimated_amount'])) {
                $payload['amount'] = (float) $erpRequest['total_estimated_amount'];
            }
            if (empty($payload['currency_code']) && !empty($erpRequest['currency_code'])) {
                $payload['currency_code'] = (string) $erpRequest['currency_code'];
            }
            if (empty($payload['original_erp_request_id'])) {
                $payload['original_erp_request_id'] = $erpRequestId;
            }
        }

        if (empty($payload['request_type'])) {
            $payload['request_type'] = $erpRequest
                ? (string) ($erpRequest['request_type'] ?? 'general')
                : 'general';
        }
        if (empty($payload['source_module'])) {
            $payload['source_module'] = (string) ($integration['source_module'] ?? 'procurement');
        }
        if (empty($payload['target_module'])) {
            $payload['target_module'] = 'finance';
        }
        if (empty($payload['handoff_id']) && !empty($integration['reference_id'])) {
            $payload['handoff_id'] = (int) $integration['reference_id'];
        }
        if (empty($payload['handoff_no'])) {
            $payload['handoff_no'] = (string) ($payload['tracking_request_no'] ?? ($payload['request_no'] ?? ''));
        }

        $sourceModule = (string) ($integration['source_module'] ?? ($payload['source_module'] ?? 'procurement'));
        $requestType = (string) ($payload['request_type'] ?? 'general');
        $bridge = array(
            'request_id' => $erpRequestId,
            'source_module' => $sourceModule,
            'target_module' => (string) ($integration['target_module'] ?? 'finance'),
            'request_key' => (string) ($integration['request_key'] ?? $this->buildRequestedKey($sourceModule, $requestType)),
            'reference_type' => (string) ($integration['reference_type'] ?? ($sourceModule . '_document')),
            'reference_id' => (int) ($integration['reference_id'] ?? ($payload['handoff_id'] ?? 0)),
            'request_status' => (string) ($integration['request_status'] ?? 'pending'),
        );

        return array(
            'bridge' => $bridge,
            'payload' => $payload,
        );
    }

    public function listPendingErpFinanceRequests($financeCompanyId = 0)
    {
        if (!$this->isAvailable()) {
            return array();
        }

        $financeCompanyId = (int) $financeCompanyId;
        $builder = $this->erpDb->table('erp_requests')
            ->where('target_module', 'finance')
            ->whereIn('source_module', $this->inboundModules)
            ->groupStart()
                ->where('approval_status', 'pending')
                ->orWhere('request_status', 'pending')
                ->orWhere('request_status', 'submitted')
                ->orWhere('request_status', 'processing')
            ->groupEnd()
            ->orderBy('id', 'ASC');

        if ($financeCompanyId > 0) {
            $builder->groupStart()
                ->where('brand_id', $financeCompanyId)
                ->orWhere('brand_id', null)
                ->orWhere('brand_id', 0)
            ->groupEnd();
        }

        return $builder->get()->getResultArray();
    }

    public function buildEnvelopeFromErpRequestRow(array $erpRequest)
    {
        if (!$this->isAvailable() || empty($erpRequest['id'])) {
            return null;
        }

        $erpRequestId = (int) $erpRequest['id'];
        $payload = json_decode((string) ($erpRequest['request_payload_json'] ?? ''), true);
        if (!is_array($payload)) {
            $payload = array();
        }

        if (empty($payload['request_title'])) {
            $payload['request_title'] = (string) ($erpRequest['request_title'] ?? 'Module finance request');
        }
        if (empty($payload['request_no'])) {
            $payload['request_no'] = (string) ($erpRequest['request_no'] ?? '');
        }
        if (empty($payload['tracking_request_no'])) {
            $payload['tracking_request_no'] = (string) ($erpRequest['request_no'] ?? '');
        }
        if (empty($payload['brand_id']) && !empty($erpRequest['brand_id'])) {
            $payload['brand_id'] = (int) $erpRequest['brand_id'];
        }
        if (empty($payload['branch_id']) && !empty($erpRequest['branch_id'])) {
            $payload['branch_id'] = (int) $erpRequest['branch_id'];
        }
        if (empty($payload['amount']) && !empty($erpRequest['total_estimated_amount'])) {
            $payload['amount'] = (float) $erpRequest['total_estimated_amount'];
        }
        if (empty($payload['request_type'])) {
            $payload['request_type'] = (string) ($erpRequest['request_type'] ?? 'general');
        }
        if (empty($payload['finance_category']) && !empty($erpRequest['request_category'])) {
            $payload['finance_category'] = (string) $erpRequest['request_category'];
        }
        if (empty($payload['original_erp_request_id'])) {
            $payload['original_erp_request_id'] = $erpRequestId;
        }
        if (empty($payload['handoff_id'])) {
            $payload['handoff_id'] = (int) ($erpRequest['source_reference_id'] ?? ($erpRequest['target_reference_id'] ?? 0));
        }
        if (empty($payload['handoff_no'])) {
            $payload['handoff_no'] = (string) ($erpRequest['source_reference_no'] ?? ($erpRequest['request_no'] ?? ''));
        }
        $payload['source_module'] = (string) ($erpRequest['source_module'] ?? 'procurement');
        $payload['target_module'] = (string) ($erpRequest['target_module'] ?? 'finance');

        $sourceModule = (string) ($erpRequest['source_module'] ?? 'procurement');
        $requestType = (string) ($payload['request_type'] ?? ($erpRequest['request_type'] ?? 'general'));
        $bridge = array(
            'request_id' => $erpRequestId,
            'source_module' => $sourceModule,
            'target_module' => (string) ($erpRequest['target_module'] ?? 'finance'),
            'request_key' => $this->buildRequestedKey($sourceModule, $requestType),
            'reference_type' => (string) ($erpRequest['source_reference_type'] ?? ($erpRequest['target_reference_type'] ?? ($sourceModule . '_document'))),
            'reference_id' => (int) ($erpRequest['source_reference_id'] ?? ($erpRequest['target_reference_id'] ?? ($payload['handoff_id'] ?? 0))),
            'request_status' => (string) ($erpRequest['request_status'] ?? 'pending'),
        );

        return array(
            'bridge' => $bridge,
            'payload' => $payload,
        );
    }

    public function buildRequestedKey($sourceModule, $requestType, $suffix = 'requested')
    {
        $sourceModule = strtolower(trim((string) $sourceModule));
        $requestType = strtolower(trim((string) $requestType));
        if ($requestType === 'procurement_finance_approval') {
            return 'procurement.finance_approval.' . $suffix;
        }
        return $sourceModule . '.' . $requestType . '.' . $suffix;
    }

    public function resolveDecisionRequestKey($originalKey, $decision)
    {
        $originalKey = trim((string) $originalKey);
        $suffix = $decision === 'approved' ? 'accepted' : 'rejected';
        if ($originalKey === '') {
            return 'finance.decision.' . $suffix;
        }
        if (preg_match('/\.(requested|submitted|pending)$/', $originalKey)) {
            return preg_replace('/\.(requested|submitted|pending)$/', '.' . $suffix, $originalKey);
        }
        return $originalKey . '.' . $suffix;
    }

    public function buildEnvelopeFromModulePayload($moduleKey, array $payload)
    {
        $moduleKey = strtolower(trim((string) $moduleKey));
        if ($moduleKey === 'payroll') {
            $moduleKey = 'hrms';
        }

        $requestType = strtolower(trim((string) ($payload['request_type'] ?? 'general')));
        $requestNo = trim((string) ($payload['request_no'] ?? ''));
        $document = isset($payload['document']) && is_array($payload['document']) ? $payload['document'] : array();
        $referenceId = isset($document['document_id']) ? (int) $document['document_id'] : 0;
        if ($referenceId <= 0 && isset($payload['handoff_id'])) {
            $referenceId = (int) $payload['handoff_id'];
        }
        if ($referenceId <= 0 && $requestNo !== '') {
            $referenceId = (int) sprintf('%u', crc32($moduleKey . ':' . $requestNo));
        }

        $referenceType = isset($payload['reference_type'])
            ? (string) $payload['reference_type']
            : ($moduleKey . '_document');
        $amountSummary = isset($payload['amount_summary']) && is_array($payload['amount_summary']) ? $payload['amount_summary'] : array();
        $payrollSummary = isset($payload['payroll_summary']) && is_array($payload['payroll_summary']) ? $payload['payroll_summary'] : array();

        $normalizedPayload = $payload;
        $normalizedPayload['source_module'] = $moduleKey;
        $normalizedPayload['target_module'] = 'finance';
        $normalizedPayload['handoff_id'] = $referenceId;
        $normalizedPayload['tracking_request_no'] = $requestNo;
        if (empty($normalizedPayload['amount']) && !empty($amountSummary['total_amount'])) {
            $normalizedPayload['amount'] = (float) $amountSummary['total_amount'];
        }
        if (empty($normalizedPayload['amount']) && !empty($payrollSummary['net_payable_total'])) {
            $normalizedPayload['amount'] = (float) $payrollSummary['net_payable_total'];
        }

        $bridge = array(
            'request_id' => 0,
            'source_module' => $moduleKey,
            'target_module' => 'finance',
            'request_key' => $this->buildRequestedKey($moduleKey, $requestType),
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'request_status' => 'pending',
        );

        return array(
            'bridge' => $bridge,
            'payload' => $normalizedPayload,
        );
    }

    public function createInboundIntegration($financeCompanyId, array $envelope)
    {
        if (!$this->isAvailable()) {
            throw new RuntimeException('ERP bridge tables are not available.');
        }

        $financeCompanyId = (int) $financeCompanyId;
        $bridge = isset($envelope['bridge']) && is_array($envelope['bridge']) ? $envelope['bridge'] : array();
        $payload = isset($envelope['payload']) && is_array($envelope['payload']) ? $envelope['payload'] : array();
        $sourceModule = strtolower(trim((string) ($bridge['source_module'] ?? ($payload['source_module'] ?? ''))));
        $requestNo = trim((string) ($payload['request_no'] ?? ($payload['tracking_request_no'] ?? '')));
        $referenceType = trim((string) ($bridge['reference_type'] ?? ($sourceModule . '_document')));
        $referenceId = (int) ($bridge['reference_id'] ?? ($payload['handoff_id'] ?? 0));
        $brandId = (int) ($payload['brand_id'] ?? $financeCompanyId);
        $branchId = isset($payload['branch_id']) ? (int) $payload['branch_id'] : null;
        $requestType = strtolower(trim((string) ($payload['request_type'] ?? 'general')));
        $title = trim((string) ($payload['request_title'] ?? ($sourceModule . ' finance request')));
        $amount = (float) ($payload['amount'] ?? 0);
        $now = date('Y-m-d H:i:s');

        if ($requestNo !== '') {
            $existing = $this->erpDb->table('erp_requests')
                ->where('source_module', $sourceModule)
                ->where('target_module', 'finance')
                ->where('request_no', $requestNo)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            if ($existing) {
                $bridge['request_id'] = (int) $existing['id'];
                $envelope['bridge'] = $bridge;
                $payload['original_erp_request_id'] = (int) $existing['id'];
                $envelope['payload'] = $payload;
                return $envelope;
            }
        }

        $erpInsert = array(
            'brand_id' => $brandId > 0 ? $brandId : null,
            'branch_id' => $branchId,
            'request_no' => $requestNo !== '' ? $requestNo : strtoupper($sourceModule) . '-FIN-' . date('YmdHis'),
            'request_title' => $title,
            'request_type' => $requestType,
            'source_module' => $sourceModule,
            'source_reference_type' => $referenceType,
            'source_reference_id' => $referenceId > 0 ? $referenceId : null,
            'source_reference_no' => $requestNo !== '' ? $requestNo : null,
            'target_module' => 'finance',
            'approval_status' => 'pending',
            'request_status' => 'pending',
            'total_estimated_amount' => round($amount, 2),
            'request_payload_json' => json_encode($payload),
            'status' => 'active',
            'created_at' => $now,
        );
        $this->erpDb->table('erp_requests')->insert($erpInsert);
        $erpRequestId = (int) $this->erpDb->insertID();

        $integrationInsert = array(
            'request_id' => $erpRequestId,
            'brand_id' => $brandId > 0 ? $brandId : null,
            'branch_id' => $branchId,
            'source_module' => $sourceModule,
            'target_module' => 'finance',
            'request_key' => (string) ($bridge['request_key'] ?? $this->buildRequestedKey($sourceModule, $requestType)),
            'reference_type' => $referenceType,
            'reference_id' => $referenceId > 0 ? $referenceId : null,
            'request_status' => 'pending',
            'payload_json' => json_encode($payload),
            'created_at' => $now,
        );
        $this->erpDb->table('erp_module_integration_requests')->insert($integrationInsert);

        $bridge['request_id'] = $erpRequestId;
        $payload['original_erp_request_id'] = $erpRequestId;
        $envelope['bridge'] = $bridge;
        $envelope['payload'] = $payload;

        return $envelope;
    }

    public function getIntegrationStatus($sourceModule, $financeCompanyId, array $query)
    {
        if (!$this->isAvailable()) {
            return array('found' => false, 'source_module' => $sourceModule);
        }

        $sourceModule = strtolower(trim((string) $sourceModule));
        if ($sourceModule === 'payroll') {
            $sourceModule = 'hrms';
        }

        $requestNo = isset($query['request_no']) ? trim((string) $query['request_no']) : '';
        $callbackReference = isset($query['callback_reference']) ? trim((string) $query['callback_reference']) : '';
        $handoffId = isset($query['handoff_id']) ? (int) $query['handoff_id'] : 0;
        $referenceType = isset($query['reference_type']) ? trim((string) $query['reference_type']) : '';

        $integration = null;
        if ($handoffId > 0) {
            $builder = $this->erpDb->table('erp_module_integration_requests')
                ->where('source_module', $sourceModule)
                ->where('target_module', 'finance');
            if ($referenceType !== '') {
                $builder->where('reference_type', $referenceType);
            }
            $integration = $builder->where('reference_id', $handoffId)->orderBy('id', 'DESC')->get()->getRowArray();
        }

        if (!$integration && $requestNo !== '') {
            $erpRequest = $this->erpDb->table('erp_requests')
                ->where('source_module', $sourceModule)
                ->where('target_module', 'finance')
                ->where('request_no', $requestNo)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            if ($erpRequest) {
                $integration = $this->findIntegrationRequest((int) $erpRequest['id'], '', 0);
            }
        }

        if (!$integration && $callbackReference !== '') {
            $integration = $this->erpDb->table('erp_module_integration_requests')
                ->where('source_module', $sourceModule)
                ->where('target_module', 'finance')
                ->like('payload_json', $callbackReference, 'both')
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
        }

        if (!$integration) {
            return array('found' => false, 'source_module' => $sourceModule);
        }

        $erpRequestId = (int) ($integration['request_id'] ?? 0);
        $erpRequest = null;
        if ($erpRequestId > 0) {
            $erpRequest = $this->erpDb->table('erp_requests')->where('id', $erpRequestId)->get()->getRowArray();
        }

        return array(
            'found' => true,
            'source_module' => $sourceModule,
            'via' => 'erp_db',
            'erp_request_id' => $erpRequestId,
            'request_no' => $erpRequest ? (string) ($erpRequest['request_no'] ?? '') : '',
            'request_key' => (string) ($integration['request_key'] ?? ''),
            'request_status' => (string) ($integration['request_status'] ?? 'pending'),
            'approval_status' => $erpRequest ? (string) ($erpRequest['approval_status'] ?? '') : '',
            'reference_type' => (string) ($integration['reference_type'] ?? ''),
            'reference_id' => !empty($integration['reference_id']) ? (int) $integration['reference_id'] : null,
            'processed_at' => (string) ($integration['processed_at'] ?? ''),
            'response_json' => json_decode((string) ($integration['response_json'] ?? ''), true),
        );
    }

    /**
     * Finance → module outbound event (posting, bank status, etc.) via erp_db only.
     */
    public function recordOutboundEvent($sourceModule, $targetModule, array $context)
    {
        if (!$this->isAvailable()) {
            return array('updated' => false, 'skipped' => true, 'reason' => 'ERP bridge tables are not available.');
        }

        $sourceModule = strtolower(trim((string) $sourceModule));
        $targetModule = strtolower(trim((string) $targetModule));
        if ($targetModule === 'payroll') {
            $targetModule = 'hrms';
        }

        $eventKey = trim((string) ($context['request_key'] ?? ''));
        if ($eventKey === '') {
            $eventType = trim((string) ($context['event_type'] ?? 'status_update'));
            $eventKey = 'finance.' . $eventType . '.posted';
        }

        $referenceType = trim((string) ($context['reference_type'] ?? 'finance_event'));
        $referenceId = (int) ($context['reference_id'] ?? 0);
        $brandId = (int) ($context['brand_id'] ?? ($context['company_id'] ?? 0));
        $payload = isset($context['payload']) && is_array($context['payload']) ? $context['payload'] : $context;
        $status = trim((string) ($context['request_status'] ?? 'completed'));
        $now = date('Y-m-d H:i:s');

        $erpRequestId = (int) ($context['erp_request_id'] ?? 0);
        if ($erpRequestId <= 0 && $referenceId > 0) {
            $existing = $this->findIntegrationRequest(0, $referenceType, $referenceId);
            if ($existing) {
                $erpRequestId = (int) ($existing['request_id'] ?? 0);
            }
        }

        if ($erpRequestId <= 0) {
            $requestNo = trim((string) ($context['request_no'] ?? ('FIN-OUT-' . date('YmdHis'))));
            $this->erpDb->table('erp_requests')->insert(array(
                'brand_id' => $brandId > 0 ? $brandId : null,
                'request_no' => $requestNo,
                'request_title' => trim((string) ($context['request_title'] ?? 'Finance outbound event')),
                'request_type' => trim((string) ($context['request_type'] ?? 'finance_outbound')),
                'source_module' => 'finance',
                'source_reference_type' => $referenceType,
                'source_reference_id' => $referenceId > 0 ? $referenceId : null,
                'target_module' => $targetModule,
                'approval_status' => $status,
                'request_status' => $status,
                'request_payload_json' => json_encode($payload),
                'status' => 'active',
                'created_at' => $now,
            ));
            $erpRequestId = (int) $this->erpDb->insertID();
        } else {
            $this->erpDb->table('erp_requests')
                ->where('id', $erpRequestId)
                ->update(array(
                    'approval_status' => $status,
                    'request_status' => $status,
                    'response_payload_json' => json_encode($payload),
                    'updated_at' => $now,
                ));
        }

        $integration = $this->findIntegrationRequest($erpRequestId, $referenceType, $referenceId);
        if ($integration) {
            $this->erpDb->table('erp_module_integration_requests')
                ->where('id', (int) $integration['id'])
                ->update(array(
                    'request_key' => $eventKey,
                    'request_status' => in_array($status, array('approved', 'rejected', 'completed', 'failed'), true) ? $status : 'completed',
                    'response_json' => json_encode(array(
                        'bridge' => array(
                            'request_id' => $erpRequestId,
                            'source_module' => 'finance',
                            'target_module' => $targetModule,
                            'request_key' => $eventKey,
                            'reference_type' => $referenceType,
                            'reference_id' => $referenceId,
                            'request_status' => $status,
                        ),
                        'payload' => $payload,
                    )),
                    'processed_at' => $now,
                ));
        } else {
            $this->erpDb->table('erp_module_integration_requests')->insert(array(
                'request_id' => $erpRequestId,
                'brand_id' => $brandId > 0 ? $brandId : null,
                'source_module' => 'finance',
                'target_module' => $targetModule,
                'request_key' => $eventKey,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId > 0 ? $referenceId : null,
                'request_status' => in_array($status, array('approved', 'rejected', 'completed', 'failed'), true) ? $status : 'completed',
                'response_json' => json_encode(array('payload' => $payload)),
                'processed_at' => $now,
                'created_at' => $now,
            ));
        }

        if ($this->erpDb->tableExists('erp_request_events')) {
            $this->erpDb->table('erp_request_events')->insert(array(
                'request_id' => $erpRequestId,
                'brand_id' => $brandId > 0 ? $brandId : null,
                'event_key' => $eventKey,
                'event_title' => trim((string) ($context['event_title'] ?? 'Finance outbound event')),
                'event_note' => trim((string) ($context['event_note'] ?? '')),
                'new_approval_status' => $status,
                'new_request_status' => $status,
                'event_payload_json' => json_encode($payload),
                'created_by_module' => 'finance',
                'status' => 'active',
                'created_at' => $now,
            ));
        }

        return array(
            'updated' => true,
            'skipped' => false,
            'erp_request_id' => $erpRequestId,
            'request_key' => $eventKey,
            'request_status' => $status,
        );
    }
}
