<?php

namespace App\Services\procurement;

use App\Services\integration\ModuleApiClient;
use Config\Database;
use Config\Procurement_Database;

/**
 * Procurement-owned vendor → Finance sync (API only).
 * PHP 7.4.33 compatible.
 */
class ProcurementVendorFinanceSyncService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    public function __construct()
    {
        $this->db = Database::connect((new Procurement_Database())->procurement, false);
    }

    public function submitToFinance($user, $vendorId, array $input = array())
    {
        $brandId = (int) ($user['brand_id'] ?? ($input['brand_id'] ?? 0));
        $vendorId = (int) $vendorId;
        if ($brandId <= 0 || $vendorId <= 0) {
            return array('success' => false, 'message' => 'Brand and vendor are required.');
        }

        $vendor = $this->db->table('proc_vendors')
            ->where('brand_id', $brandId)
            ->where('id', $vendorId)
            ->get(1)
            ->getRowArray();
        if (empty($vendor)) {
            return array('success' => false, 'message' => 'Vendor not found.');
        }

        $idem = trim((string) ($input['idempotency_key'] ?? ''));
        if ($idem === '') {
            $idem = 'proc-vendor-submit-' . $brandId . '-' . $vendorId . '-' . substr(sha1((string) ($vendor['updated_at'] ?? date('c'))), 0, 12);
        }
        $corr = trim((string) ($input['correlation_id'] ?? ('corr-' . bin2hex(random_bytes(8)))));

        $existing = $this->idempotentGet($brandId, $idem);
        if (!empty($existing)) {
            return array('success' => true, 'message' => 'Duplicate submit ignored.', 'data' => $existing, 'duplicate' => true);
        }

        $payload = $this->buildSubmitPayload($vendor, $brandId, $idem, $corr);
        $url = ModuleApiClient::financeBase() . '/vendors/sync';
        $resp = ModuleApiClient::post($url, $payload);

        if (empty($resp['success'])) {
            $this->audit($brandId, (int) ($user['id'] ?? 0), 'vendor.submit_finance.failed', 'vendor', (string) $vendorId, null, $resp, (string) ($resp['message'] ?? ''), $corr);
            $this->idempotentStore($brandId, $idem, 'failed', $payload, $resp, $corr);
            return array('success' => false, 'message' => 'Finance sync failed: ' . (string) ($resp['message'] ?? 'Unknown error'), 'data' => $resp);
        }

        $financePartyId = (int) ($resp['data']['finance_party_id'] ?? ($resp['data']['party_id'] ?? 0));
        $now = date('Y-m-d H:i:s');
        if ($financePartyId > 0) {
            $this->upsertMap($brandId, $vendorId, $financePartyId, (int) ($resp['data']['company_id'] ?? $brandId), $corr, (string) ($resp['data']['match_method'] ?? 'api_sync'));
            $this->db->table('proc_vendors')->where('id', $vendorId)->where('brand_id', $brandId)->update($this->onlyExisting('proc_vendors', array(
                'lifecycle_status' => 'pending_finance_verification',
                'finance_party_id' => $financePartyId,
                'finance_verification_status' => (string) ($resp['data']['verification_status'] ?? 'pending_verification'),
                'finance_payment_eligibility' => (string) ($resp['data']['payment_eligibility_status'] ?? 'pending_verification'),
                'finance_last_sync_at' => $now,
                'updated_at' => $now,
            )));
        }

        $out = array(
            'procurement_vendor_id' => $vendorId,
            'finance_party_id' => $financePartyId,
            'verification_status' => (string) ($resp['data']['verification_status'] ?? 'pending_verification'),
            'payment_eligibility_status' => (string) ($resp['data']['payment_eligibility_status'] ?? 'pending_verification'),
            'correlation_id' => $corr,
            'idempotency_key' => $idem,
            'finance_response' => $resp['data'],
        );
        $this->idempotentStore($brandId, $idem, 'processed', $payload, $out, $corr);
        $this->audit($brandId, (int) ($user['id'] ?? 0), 'vendor.submit_finance', 'vendor', (string) $vendorId, $vendor, $out, 'Submitted to Finance', $corr);
        return array('success' => true, 'message' => 'Vendor submitted to Finance for verification.', 'data' => $out);
    }

    public function financeStatus($brandId, $vendorId)
    {
        $brandId = (int) $brandId;
        $vendorId = (int) $vendorId;
        $vendor = $this->db->table('proc_vendors')->where('brand_id', $brandId)->where('id', $vendorId)->get(1)->getRowArray();
        if (empty($vendor)) {
            return array('success' => false, 'message' => 'Vendor not found.');
        }
        $map = $this->db->table('proc_vendor_finance_map')
            ->where('brand_id', $brandId)
            ->where('procurement_vendor_id', $vendorId)
            ->get(1)->getRowArray();
        return array('success' => true, 'data' => array(
            'procurement_vendor_id' => $vendorId,
            'finance_party_id' => (int) ($map['finance_party_id'] ?? ($vendor['finance_party_id'] ?? 0)),
            'lifecycle_status' => (string) ($vendor['lifecycle_status'] ?? ($vendor['status'] ?? '')),
            'finance_verification_status' => (string) ($vendor['finance_verification_status'] ?? 'not_submitted'),
            'finance_payment_eligibility' => (string) ($vendor['finance_payment_eligibility'] ?? 'not_eligible'),
            'finance_payment_hold' => (int) ($vendor['finance_payment_hold'] ?? 0),
            'finance_hold_reason' => (string) ($vendor['finance_hold_reason'] ?? ''),
            'bank_verification_status' => (string) ($vendor['bank_verification_status'] ?? 'unverified'),
            'last_sync_at' => (string) ($vendor['finance_last_sync_at'] ?? ($map['last_sync_at'] ?? '')),
        ));
    }

    public function paymentProfile($brandId, $vendorId)
    {
        $status = $this->financeStatus($brandId, $vendorId);
        if (empty($status['success'])) {
            return $status;
        }
        $terms = array();
        try {
            $terms = $this->db->table('proc_vendor_payment_terms')
                ->where('brand_id', (int) $brandId)
                ->where('vendor_id', (int) $vendorId)
                ->where('is_active', 1)
                ->orderBy('id', 'DESC')
                ->get(1)->getRowArray() ?: array();
        } catch (\Throwable $e) {
        }
        $status['data']['default_payment_terms'] = $terms;
        return $status;
    }

    public function bankChange($user, $vendorId, array $input = array())
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        $vendorId = (int) $vendorId;
        $vendor = $this->db->table('proc_vendors')->where('brand_id', $brandId)->where('id', $vendorId)->get(1)->getRowArray();
        if (empty($vendor)) {
            return array('success' => false, 'message' => 'Vendor not found.');
        }
        $before = $vendor;
        $now = date('Y-m-d H:i:s');
        $update = array(
            'account_holder_name' => trim((string) ($input['account_holder_name'] ?? ($vendor['account_holder_name'] ?? ''))),
            'bank_name' => trim((string) ($input['bank_name'] ?? ($vendor['bank_name'] ?? ''))),
            'bank_branch' => trim((string) ($input['bank_branch'] ?? ($vendor['bank_branch'] ?? ''))),
            'account_number' => trim((string) ($input['account_number'] ?? ($vendor['account_number'] ?? ''))),
            'ifsc_code' => trim((string) ($input['ifsc_code'] ?? ($vendor['ifsc_code'] ?? ''))),
            'swift_code' => trim((string) ($input['swift_code'] ?? ($vendor['swift_code'] ?? ''))),
            'upi_id' => trim((string) ($input['upi_id'] ?? ($vendor['upi_id'] ?? ''))),
            'bank_verification_status' => 'reverification_required',
            'bank_reverification_status' => 'pending',
            'bank_last_changed_at' => $now,
            'finance_payment_eligibility' => 'reverification_required',
            'updated_at' => $now,
        );
        if (!empty($input['bank_proof_document_id'])) {
            $update['bank_proof_document_id'] = (int) $input['bank_proof_document_id'];
        }
        $this->db->table('proc_vendors')->where('id', $vendorId)->where('brand_id', $brandId)->update($this->onlyExisting('proc_vendors', $update));

        $corr = 'bank-chg-' . bin2hex(random_bytes(6));
        $idem = trim((string) ($input['idempotency_key'] ?? ('bank-chg-' . $brandId . '-' . $vendorId . '-' . time())));
        $payload = array(
            'company_id' => $brandId,
            'procurement_vendor_id' => $vendorId,
            'bank' => $update,
            'idempotency_key' => $idem,
            'correlation_id' => $corr,
            'reason' => trim((string) ($input['reason'] ?? 'Vendor bank details changed')),
        );
        $resp = ModuleApiClient::post(ModuleApiClient::financeBase() . '/vendors/sync', array_merge($this->buildSubmitPayload(
            array_merge($vendor, $update),
            $brandId,
            $idem,
            $corr
        ), array('bank_change' => true, 'reason' => $payload['reason'])));

        $this->audit($brandId, (int) ($user['id'] ?? 0), 'vendor.bank_change', 'vendor', (string) $vendorId, $before, $update, (string) ($input['reason'] ?? ''), $corr);
        return array(
            'success' => true,
            'message' => 'Bank details updated. Finance reverification required before payment eligibility.',
            'data' => array(
                'finance_sync' => $resp,
                'bank_verification_status' => 'reverification_required',
                'correlation_id' => $corr,
            ),
        );
    }

    public function applyFinanceStatusCallback(array $payload)
    {
        $brandId = (int) ($payload['company_id'] ?? ($payload['brand_id'] ?? 0));
        $vendorId = (int) ($payload['procurement_vendor_id'] ?? 0);
        $idem = trim((string) ($payload['idempotency_key'] ?? ''));
        $corr = trim((string) ($payload['correlation_id'] ?? ''));
        if ($brandId <= 0 || $vendorId <= 0) {
            return array('success' => false, 'message' => 'company_id and procurement_vendor_id required.');
        }
        if ($idem === '') {
            $idem = 'fin-status-' . $brandId . '-' . $vendorId . '-' . substr(sha1(json_encode($payload)), 0, 12);
        }
        $dup = $this->idempotentGet($brandId, $idem);
        if (!empty($dup)) {
            return array('success' => true, 'message' => 'Callback already applied.', 'data' => $dup, 'duplicate' => true);
        }

        $financePartyId = (int) ($payload['finance_party_id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        if ($financePartyId > 0) {
            $this->upsertMap($brandId, $vendorId, $financePartyId, (int) ($payload['company_id'] ?? $brandId), $corr, 'callback');
        }

        $verification = strtolower(trim((string) ($payload['finance_verification_status'] ?? ($payload['verification_status'] ?? ''))));
        $eligibility = strtolower(trim((string) ($payload['payment_eligibility'] ?? ($payload['payment_eligibility_status'] ?? ''))));
        $hold = !empty($payload['hold_status']) || !empty($payload['payment_hold_status']) || $eligibility === 'payment_hold';
        $lifecycle = 'pending_finance_verification';
        if (in_array($verification, array('verified', 'payment_eligible'), true) && !$hold) {
            $lifecycle = 'active';
        } elseif ($verification === 'rejected') {
            $lifecycle = 'rejected';
        } elseif ($hold) {
            $lifecycle = 'on_hold';
        }

        $update = array(
            'finance_party_id' => $financePartyId > 0 ? $financePartyId : null,
            'finance_verification_status' => $verification !== '' ? $verification : 'pending_verification',
            'finance_payment_eligibility' => $eligibility !== '' ? $eligibility : 'not_eligible',
            'finance_payment_hold' => $hold ? 1 : 0,
            'finance_hold_reason' => trim((string) ($payload['reason'] ?? ($payload['hold_reason'] ?? ''))),
            'bank_verification_status' => trim((string) ($payload['bank_verification_status'] ?? 'unverified')),
            'finance_verified_at' => !empty($payload['verified_at']) ? (string) $payload['verified_at'] : $now,
            'finance_last_sync_at' => $now,
            'lifecycle_status' => $lifecycle,
            'updated_at' => $now,
        );
        $this->db->table('proc_vendors')->where('brand_id', $brandId)->where('id', $vendorId)->update($this->onlyExisting('proc_vendors', $update));
        $out = array('procurement_vendor_id' => $vendorId, 'applied' => $update, 'correlation_id' => $corr);
        $this->idempotentStore($brandId, $idem, 'processed', $payload, $out, $corr);
        $this->audit($brandId, (int) ($payload['verified_by'] ?? 0), 'vendor.finance_status_callback', 'vendor', (string) $vendorId, null, $out, (string) ($payload['reason'] ?? ''), $corr);
        return array('success' => true, 'message' => 'Finance status applied.', 'data' => $out);
    }

    private function buildSubmitPayload(array $vendor, $brandId, $idem, $corr)
    {
        return array(
            'company_id' => (int) $brandId,
            'brand_id' => (int) $brandId,
            'procurement_vendor_id' => (int) ($vendor['id'] ?? 0),
            'vendor_code' => (string) ($vendor['vendor_code'] ?? ''),
            'legal_name' => (string) ($vendor['legal_entity_name'] ?? ($vendor['vendor_name'] ?? '')),
            'display_name' => (string) ($vendor['display_name'] ?? ($vendor['vendor_name'] ?? '')),
            'gstin' => (string) ($vendor['gstin'] ?? ''),
            'pan' => (string) ($vendor['pan_no'] ?? ''),
            'cin' => (string) ($vendor['cin_no'] ?? ''),
            'msme' => array(
                'registered' => (int) ($vendor['msme_registered'] ?? 0),
                'udyam_no' => (string) ($vendor['msme_udyam_no'] ?? ''),
                'expiry_date' => (string) ($vendor['msme_expiry_date'] ?? ''),
            ),
            'contacts' => array(
                'email' => (string) ($vendor['email'] ?? ($vendor['primary_contact_email'] ?? '')),
                'phone' => (string) ($vendor['phone'] ?? ''),
            ),
            'bank' => array(
                'account_holder_name' => (string) ($vendor['account_holder_name'] ?? ''),
                'bank_name' => (string) ($vendor['bank_name'] ?? ''),
                'branch' => (string) ($vendor['bank_branch'] ?? ''),
                'account_number' => (string) ($vendor['account_number'] ?? ''),
                'ifsc' => (string) ($vendor['ifsc_code'] ?? ''),
                'swift' => (string) ($vendor['swift_code'] ?? ''),
                'upi' => (string) ($vendor['upi_id'] ?? ''),
                'proof_document_id' => (int) ($vendor['bank_proof_document_id'] ?? 0),
            ),
            'payment_defaults' => array(
                'payment_mode' => (string) ($vendor['default_payment_mode'] ?? ''),
                'advance_pct' => (float) ($vendor['default_advance_pct'] ?? 0),
                'credit_days' => (int) ($vendor['default_credit_days'] ?? 0),
                'max_advance_pct' => (float) ($vendor['max_advance_pct'] ?? 0),
                'max_advance_amount' => (float) ($vendor['max_advance_amount'] ?? 0),
                'bank_guarantee_required' => (int) ($vendor['bank_guarantee_required'] ?? 0),
                'performance_security_required' => (int) ($vendor['performance_security_required'] ?? 0),
                'retention_pct' => (float) ($vendor['retention_pct'] ?? 0),
                'tds_section' => (string) ($vendor['tds_section'] ?? ''),
            ),
            'contract_status' => (string) ($vendor['contract_status'] ?? 'none'),
            'compliance_status' => (string) ($vendor['compliance_status'] ?? 'pending'),
            'document_refs' => array(
                'bank_proof_document_id' => (int) ($vendor['bank_proof_document_id'] ?? 0),
            ),
            'updated_at' => (string) ($vendor['updated_at'] ?? date('c')),
            'idempotency_key' => $idem,
            'correlation_id' => $corr,
        );
    }

    private function upsertMap($brandId, $vendorId, $partyId, $financeCompanyId, $corr, $method)
    {
        if (!$this->db->tableExists('proc_vendor_finance_map')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $existing = $this->db->table('proc_vendor_finance_map')
            ->where('brand_id', (int) $brandId)
            ->where('procurement_vendor_id', (int) $vendorId)
            ->get(1)->getRowArray();
        $row = array(
            'brand_id' => (int) $brandId,
            'procurement_vendor_id' => (int) $vendorId,
            'finance_party_id' => (int) $partyId,
            'finance_company_id' => (int) $financeCompanyId,
            'mapping_status' => 'active',
            'match_method' => (string) $method,
            'last_sync_at' => $now,
            'last_correlation_id' => (string) $corr,
            'updated_at' => $now,
        );
        if (empty($existing)) {
            $row['created_at'] = $now;
            $this->db->table('proc_vendor_finance_map')->insert($row);
        } else {
            $this->db->table('proc_vendor_finance_map')->where('id', (int) $existing['id'])->update($row);
        }
    }

    private function idempotentGet($brandId, $key)
    {
        if ($key === '' || !$this->db->tableExists('proc_api_idempotency_ledger')) {
            return null;
        }
        $row = $this->db->table('proc_api_idempotency_ledger')
            ->where('brand_id', (int) $brandId)
            ->where('idempotency_key', $key)
            ->where('processed_status', 'processed')
            ->get(1)->getRowArray();
        if (empty($row['response_json'])) {
            return null;
        }
        $decoded = json_decode((string) $row['response_json'], true);
        return is_array($decoded) ? $decoded : null;
    }

    private function idempotentStore($brandId, $key, $status, array $payload, $response, $corr)
    {
        if ($key === '' || !$this->db->tableExists('proc_api_idempotency_ledger')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $existing = $this->db->table('proc_api_idempotency_ledger')
            ->where('brand_id', (int) $brandId)
            ->where('idempotency_key', $key)
            ->get(1)->getRowArray();
        $row = array(
            'brand_id' => (int) $brandId,
            'idempotency_key' => $key,
            'source_module' => 'procurement',
            'source_entity_type' => 'vendor',
            'correlation_id' => (string) $corr,
            'payload_hash' => sha1(json_encode($payload)),
            'processed_status' => (string) $status,
            'response_json' => json_encode($response),
            'processed_at' => $status === 'processed' ? $now : null,
            'created_at' => $now,
        );
        if (empty($existing)) {
            $this->db->table('proc_api_idempotency_ledger')->insert($row);
        } else {
            unset($row['created_at']);
            $this->db->table('proc_api_idempotency_ledger')->where('id', (int) $existing['id'])->update($row);
        }
    }

    private function audit($brandId, $userId, $action, $entityType, $entityId, $before, $after, $reason, $corr)
    {
        if (!$this->db->tableExists('proc_finance_integration_audit')) {
            return;
        }
        $this->db->table('proc_finance_integration_audit')->insert(array(
            'brand_id' => (int) $brandId,
            'actor_user_id' => $userId > 0 ? (int) $userId : null,
            'action' => (string) $action,
            'entity_type' => (string) $entityType,
            'entity_id' => (string) $entityId,
            'before_json' => $before !== null ? json_encode($before) : null,
            'after_json' => $after !== null ? json_encode($after) : null,
            'reason' => (string) $reason,
            'correlation_id' => (string) $corr,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    private function onlyExisting($table, array $data)
    {
        static $cache = array();
        if (!isset($cache[$table])) {
            $cache[$table] = array();
            try {
                foreach ($this->db->getFieldNames($table) as $f) {
                    $cache[$table][$f] = true;
                }
            } catch (\Throwable $e) {
            }
        }
        $out = array();
        foreach ($data as $k => $v) {
            if (isset($cache[$table][$k])) {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
