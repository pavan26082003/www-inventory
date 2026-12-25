<?php

namespace App\Models\AssetManagement;

use CodeIgniter\Model;
class AssetManagementErpCoreModel extends Model
{
    public function __construct()
    {
        parent::__construct(AmsErpConnection::connect());
    }

    /** Expose ERP DB connection for safe cross-module handoffs (MIR inserts). */
    public function getErpDbConnection()
    {
        return $this->db;
    }

    /**
     * Queue a Finance-bound MIR so FinanceModuleErpBridgeService can import the
     * shared erp_requests row into the Finance inbox (same pattern as Procurement).
     *
     * @param array{
     *   erp_request_id:int,
     *   brand_id:int,
     *   branch_id?:int,
     *   request_key:string,
     *   reference_type:string,
     *   reference_id?:int,
     *   payload?:array,
     *   actor_user_id?:int
     * } $opts
     * @return int MIR id (0 when skipped)
     */
    public function queueFinanceMirHandoff(array $opts)
    {
        $erpRequestId = (int) ($opts['erp_request_id'] ?? 0);
        $brandId = (int) ($opts['brand_id'] ?? 0);
        $requestKey = trim((string) ($opts['request_key'] ?? ''));
        $referenceType = trim((string) ($opts['reference_type'] ?? 'ams_finance_handoff'));
        $referenceId = (int) ($opts['reference_id'] ?? $erpRequestId);
        $branchId = (int) ($opts['branch_id'] ?? 0);
        $actorId = (int) ($opts['actor_user_id'] ?? 0);
        $payload = isset($opts['payload']) && is_array($opts['payload']) ? $opts['payload'] : array();

        if ($erpRequestId <= 0 || $brandId <= 0 || $requestKey === '') {
            return 0;
        }

        try {
            if (!$this->db->tableExists('erp_module_integration_requests')) {
                return 0;
            }
        } catch (\Throwable $e) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($payloadJson)) {
            $payloadJson = '{}';
        }

        $existing = $this->db->table('erp_module_integration_requests')
            ->select('id, request_status')
            ->where('request_id', $erpRequestId)
            ->where('source_module', 'asset_management')
            ->where('target_module', 'finance')
            ->where('reference_type', $referenceType)
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();

        $data = array(
            'request_id' => $erpRequestId,
            'brand_id' => $brandId,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'source_module' => 'asset_management',
            'target_module' => 'finance',
            'request_key' => $requestKey,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId > 0 ? $referenceId : $erpRequestId,
            'request_status' => 'pending',
            'payload_json' => $payloadJson,
            'request_json' => $payloadJson,
            'response_json' => null,
            'error_message' => null,
            'processed_at' => null,
            'updated_at' => $now,
        );

        $fields = array();
        try {
            $fields = $this->db->getFieldNames('erp_module_integration_requests');
        } catch (\Throwable $e) {
            $fields = array();
        }
        if (!empty($fields)) {
            $clean = array();
            foreach ($data as $k => $v) {
                if (in_array($k, $fields, true)) {
                    $clean[$k] = $v;
                }
            }
            $data = $clean;
        }

        if ($existing) {
            $status = strtolower((string) ($existing['request_status'] ?? ''));
            // Re-open only when Finance has not finished the handoff.
            if (in_array($status, array('pending', 'processing', 'submitted', 'received', 'failed', 'error'), true) || $status === '') {
                $this->db->table('erp_module_integration_requests')
                    ->where('id', (int) $existing['id'])
                    ->update($data);
                return (int) $existing['id'];
            }
            return (int) $existing['id'];
        }

        if (empty($fields) || in_array('created_at', $fields, true)) {
            $data['created_at'] = $now;
        }
        if (empty($fields) || in_array('created_by_user_id', $fields, true)) {
            $data['created_by_user_id'] = $actorId > 0 ? $actorId : null;
        }

        $ok = $this->db->table('erp_module_integration_requests')->insert($data);
        return $ok ? (int) $this->db->insertID() : 0;
    }
}
