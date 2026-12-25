<?php

namespace App\Services\finance;

use App\Services\integration\ModuleApiClient;
use Config\Finance_Database;

/**
 * Finance-side procurement vendor sync + financial profile.
 * Owns finance_parties / finance_vendor_financial_profiles / finance_party_module_links only.
 * PHP 7.4.33 compatible.
 */
class FinanceProcurementVendorSyncService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    public function __construct()
    {
        $this->db = Finance_Database::ci();
    }

    public function syncFromProcurement(array $payload)
    {
        $companyId = (int) ($payload['company_id'] ?? ($payload['brand_id'] ?? 0));
        $procVendorId = (int) ($payload['procurement_vendor_id'] ?? 0);
        $idem = trim((string) ($payload['idempotency_key'] ?? ''));
        $corr = trim((string) ($payload['correlation_id'] ?? ''));
        if ($companyId <= 0 || $procVendorId <= 0) {
            throw new \RuntimeException('company_id and procurement_vendor_id are required.');
        }
        if ($idem === '') {
            $idem = 'fin-vendor-sync-' . $companyId . '-' . $procVendorId . '-' . substr(sha1(json_encode($payload)), 0, 12);
        }

        $dup = $this->idempotentGet($companyId, $idem);
        if (!empty($dup)) {
            $dup['duplicate'] = true;
            return $dup;
        }

        $this->ensureSchema();
        $match = $this->resolveOrCreateParty($companyId, $procVendorId, $payload);
        $partyId = (int) ($match['party_id'] ?? 0);
        if ($partyId <= 0) {
            throw new \RuntimeException('Unable to resolve Finance party.');
        }

        $profile = $this->upsertFinancialProfile($companyId, $partyId, $procVendorId, $payload, (int) ($payload['verified_by'] ?? 0));
        $this->upsertModuleLink($companyId, $procVendorId, $partyId, (string) ($match['match_method'] ?? 'created'), $corr);

        $out = array(
            'company_id' => $companyId,
            'finance_party_id' => $partyId,
            'party_id' => $partyId,
            'procurement_vendor_id' => $procVendorId,
            'match_method' => (string) ($match['match_method'] ?? 'created'),
            'verification_status' => (string) ($profile['verification_status'] ?? 'pending_verification'),
            'payment_eligibility_status' => (string) ($profile['payment_eligibility_status'] ?? 'pending_verification'),
            'bank_verification_status' => (string) ($profile['bank_verification_status'] ?? 'unverified'),
            'correlation_id' => $corr,
            'idempotency_key' => $idem,
            'review_queued' => !empty($match['review_queued']),
        );
        $this->idempotentStore($companyId, $idem, 'processed', $payload, $out, $corr);
        return $out;
    }

    public function verify($companyId, $partyId, array $input = array())
    {
        $companyId = (int) $companyId;
        $partyId = (int) $partyId;
        $this->ensureSchema();
        $profile = $this->getProfile($companyId, $partyId);
        if (empty($profile)) {
            throw new \RuntimeException('Financial profile not found.');
        }
        $now = date('Y-m-d H:i:s');
        $decision = strtolower(trim((string) ($input['decision'] ?? 'verified')));
        $eligible = in_array($decision, array('verified', 'payment_eligible'), true);
        $update = array(
            'verification_status' => $eligible ? 'verified' : ($decision === 'rejected' ? 'rejected' : $decision),
            'payment_eligibility_status' => $eligible ? 'payment_eligible' : ($decision === 'rejected' ? 'rejected' : 'pending_verification'),
            'bank_verification_status' => trim((string) ($input['bank_verification_status'] ?? 'verified')),
            'beneficiary_verification_status' => trim((string) ($input['beneficiary_verification_status'] ?? 'verified')),
            'payable_ledger_id' => !empty($input['payable_ledger_id']) ? (int) $input['payable_ledger_id'] : ($profile['payable_ledger_id'] ?? null),
            'advance_ledger_id' => !empty($input['advance_ledger_id']) ? (int) $input['advance_ledger_id'] : ($profile['advance_ledger_id'] ?? null),
            'tds_section' => trim((string) ($input['tds_section'] ?? ($profile['tds_section'] ?? ''))),
            'tds_rate' => isset($input['tds_rate']) ? (float) $input['tds_rate'] : ($profile['tds_rate'] ?? null),
            'credit_days' => isset($input['credit_days']) ? (int) $input['credit_days'] : ($profile['credit_days'] ?? null),
            'maximum_advance_pct' => isset($input['maximum_advance_pct']) ? (float) $input['maximum_advance_pct'] : ($profile['maximum_advance_pct'] ?? null),
            'maximum_advance_amount' => isset($input['maximum_advance_amount']) ? (float) $input['maximum_advance_amount'] : ($profile['maximum_advance_amount'] ?? null),
            'advance_payment_allowed' => isset($input['advance_payment_allowed']) ? (int) !empty($input['advance_payment_allowed']) : (int) ($profile['advance_payment_allowed'] ?? 1),
            'verified_by' => (int) ($input['verified_by'] ?? 0) ?: null,
            'verified_at' => $now,
            'reverification_required' => 0,
            'notes' => trim((string) ($input['notes'] ?? ($profile['notes'] ?? ''))),
            'updated_at' => $now,
        );
        if (!$eligible && $decision === 'rejected') {
            $update['payment_hold_status'] = 1;
            $update['payment_hold_reason'] = trim((string) ($input['reason'] ?? 'Rejected by Finance'));
        }
        $this->db->table('finance_vendor_financial_profiles')->where('id', (int) $profile['id'])->update($update);
        $profile = array_merge($profile, $update);
        $callback = $this->callbackProcurement($companyId, $profile, $input);
        return array('profile' => $profile, 'callback' => $callback);
    }

    public function hold($companyId, $partyId, array $input = array())
    {
        return $this->setHold($companyId, $partyId, true, $input);
    }

    public function releaseHold($companyId, $partyId, array $input = array())
    {
        return $this->setHold($companyId, $partyId, false, $input);
    }

    public function byProcurementVendor($companyId, $procurementVendorId)
    {
        $companyId = (int) $companyId;
        $procurementVendorId = (int) $procurementVendorId;
        $this->ensureSchema();
        $link = $this->db->table('finance_party_module_links')
            ->where('company_id', $companyId)
            ->where('source_module', 'procurement')
            ->where('source_vendor_id', $procurementVendorId)
            ->where('mapping_status', 'active')
            ->get(1)->getRowArray();
        if (empty($link)) {
            return array('found' => false);
        }
        $party = $this->db->table('finance_parties')->where('id', (int) $link['party_id'])->where('company_id', $companyId)->get(1)->getRowArray();
        $profile = $this->getProfile($companyId, (int) $link['party_id']);
        return array(
            'found' => true,
            'finance_party_id' => (int) $link['party_id'],
            'party' => $party,
            'profile' => $profile,
            'link' => $link,
        );
    }

    public function paymentEligibility($companyId, $partyId)
    {
        $profile = $this->getProfile((int) $companyId, (int) $partyId);
        if (empty($profile)) {
            return array('eligible' => false, 'reason' => 'Financial profile missing.');
        }
        $reasons = array();
        if (!empty($profile['payment_hold_status'])) {
            $reasons[] = 'Payment hold: ' . (string) ($profile['payment_hold_reason'] ?? 'on hold');
        }
        if (strtolower((string) ($profile['verification_status'] ?? '')) !== 'verified'
            && strtolower((string) ($profile['payment_eligibility_status'] ?? '')) !== 'payment_eligible') {
            $reasons[] = 'Vendor not Finance-verified.';
        }
        if (!in_array(strtolower((string) ($profile['bank_verification_status'] ?? '')), array('verified'), true)) {
            $reasons[] = 'Bank account not verified.';
        }
        if (!empty($profile['reverification_required'])) {
            $reasons[] = 'Bank reverification required.';
        }
        return array(
            'eligible' => empty($reasons),
            'reasons' => $reasons,
            'profile' => $profile,
            'payment_eligibility_status' => (string) ($profile['payment_eligibility_status'] ?? ''),
        );
    }

    private function setHold($companyId, $partyId, $hold, array $input)
    {
        $companyId = (int) $companyId;
        $partyId = (int) $partyId;
        $this->ensureSchema();
        $profile = $this->getProfile($companyId, $partyId);
        if (empty($profile)) {
            throw new \RuntimeException('Financial profile not found.');
        }
        $now = date('Y-m-d H:i:s');
        $reason = trim((string) ($input['reason'] ?? ($input['payment_hold_reason'] ?? '')));
        if ($hold && $reason === '') {
            throw new \RuntimeException('Hold reason is required.');
        }
        $update = array(
            'payment_hold_status' => $hold ? 1 : 0,
            'payment_hold_reason' => $hold ? $reason : null,
            'payment_eligibility_status' => $hold ? 'payment_hold' : (strtolower((string) ($profile['verification_status'] ?? '')) === 'verified' ? 'payment_eligible' : 'pending_verification'),
            'updated_by' => (int) ($input['acted_by'] ?? 0) ?: null,
            'updated_at' => $now,
        );
        $this->db->table('finance_vendor_financial_profiles')->where('id', (int) $profile['id'])->update($update);
        $profile = array_merge($profile, $update);
        $callback = $this->callbackProcurement($companyId, $profile, $input);
        return array('profile' => $profile, 'callback' => $callback);
    }

    private function resolveOrCreateParty($companyId, $procVendorId, array $payload)
    {
        $link = $this->db->table('finance_party_module_links')
            ->where('company_id', $companyId)
            ->where('source_module', 'procurement')
            ->where('source_vendor_id', $procVendorId)
            ->get(1)->getRowArray();
        if (!empty($link['party_id'])) {
            return array('party_id' => (int) $link['party_id'], 'match_method' => 'existing_link');
        }

        $gstin = strtoupper(trim((string) ($payload['gstin'] ?? '')));
        $pan = strtoupper(trim((string) ($payload['pan'] ?? '')));
        $code = trim((string) ($payload['vendor_code'] ?? ''));
        $candidates = array();

        if ($gstin !== '' && $this->db->tableExists('finance_parties')) {
            $rows = $this->db->table('finance_parties')->where('company_id', $companyId)->where('gstin', $gstin)->get(5)->getResultArray();
            foreach ($rows as $r) {
                $candidates[] = array('party' => $r, 'score' => 100, 'signal' => 'gstin');
            }
        }
        if ($pan !== '' && empty($candidates)) {
            try {
                $rows = $this->db->table('finance_parties')->where('company_id', $companyId)->where('pan_no', $pan)->get(5)->getResultArray();
                foreach ($rows as $r) {
                    $candidates[] = array('party' => $r, 'score' => 90, 'signal' => 'pan');
                }
            } catch (\Throwable $e) {
            }
        }
        if ($code !== '' && empty($candidates)) {
            $rows = $this->db->table('finance_parties')->where('company_id', $companyId)->where('party_code', $code)->get(5)->getResultArray();
            foreach ($rows as $r) {
                $candidates[] = array('party' => $r, 'score' => 85, 'signal' => 'party_code');
            }
        }

        if (count($candidates) === 1) {
            return array('party_id' => (int) $candidates[0]['party']['id'], 'match_method' => $candidates[0]['signal']);
        }
        if (count($candidates) > 1) {
            $this->queueMatchReview($companyId, $procVendorId, $candidates);
            // Create dedicated party to avoid wrong merge; review queue for operators.
        }

        $now = date('Y-m-d H:i:s');
        $party = array(
            'company_id' => $companyId,
            'party_type' => 'vendor',
            'party_code' => $code !== '' ? $code : ('PV-' . $procVendorId),
            'party_name' => (string) ($payload['legal_name'] ?? ($payload['display_name'] ?? ('Vendor #' . $procVendorId))),
            'gstin' => $gstin !== '' ? $gstin : null,
            'status' => 'active',
            'source_type' => 'procurement_sync',
            'source_module' => 'procurement',
            'created_at' => $now,
            'updated_at' => $now,
        );
        if ($pan !== '') {
            $party['pan_no'] = $pan;
        }
        if (!empty($payload['payment_defaults']['credit_days'])) {
            $party['credit_days'] = (int) $payload['payment_defaults']['credit_days'];
        }
        if (!empty($payload['payment_defaults']['payment_mode'])) {
            $party['payment_terms'] = (string) $payload['payment_defaults']['payment_mode'];
        }
        $party = $this->onlyExisting('finance_parties', $party);
        $this->db->table('finance_parties')->insert($party);
        $partyId = (int) $this->db->insertID();
        return array(
            'party_id' => $partyId,
            'match_method' => count($candidates) > 1 ? 'created_pending_review' : 'created',
            'review_queued' => count($candidates) > 1,
        );
    }

    private function upsertFinancialProfile($companyId, $partyId, $procVendorId, array $payload, $userId)
    {
        $now = date('Y-m-d H:i:s');
        $defaults = isset($payload['payment_defaults']) && is_array($payload['payment_defaults']) ? $payload['payment_defaults'] : array();
        $bank = isset($payload['bank']) && is_array($payload['bank']) ? $payload['bank'] : array();
        $existing = $this->getProfile($companyId, $partyId);
        $row = array(
            'company_id' => $companyId,
            'party_id' => $partyId,
            'procurement_vendor_id' => $procVendorId,
            'credit_days' => (int) ($defaults['credit_days'] ?? 0) ?: null,
            'currency' => 'INR',
            'tds_section' => (string) ($defaults['tds_section'] ?? ''),
            'maximum_advance_pct' => (float) ($defaults['max_advance_pct'] ?? 0) ?: null,
            'maximum_advance_amount' => (float) ($defaults['max_advance_amount'] ?? 0) ?: null,
            'bank_guarantee_required' => (int) !empty($defaults['bank_guarantee_required']),
            'performance_security_required' => (int) !empty($defaults['performance_security_required']),
            'retention_pct' => (float) ($defaults['retention_pct'] ?? 0) ?: null,
            'bank_verification_status' => !empty($payload['bank_change']) ? 'reverification_required' : (empty($existing) ? 'unverified' : (string) ($existing['bank_verification_status'] ?? 'unverified')),
            'verification_status' => !empty($payload['bank_change']) ? 'reverification_required' : (empty($existing) ? 'pending_verification' : (string) ($existing['verification_status'] ?? 'pending_verification')),
            'payment_eligibility_status' => !empty($payload['bank_change']) ? 'reverification_required' : (empty($existing) ? 'pending_verification' : (string) ($existing['payment_eligibility_status'] ?? 'pending_verification')),
            'reverification_required' => !empty($payload['bank_change']) ? 1 : 0,
            'last_bank_change_at' => !empty($payload['bank_change']) || !empty($bank) ? $now : ($existing['last_bank_change_at'] ?? null),
            'notes' => trim((string) ($payload['reason'] ?? '')),
            'updated_by' => $userId > 0 ? $userId : null,
            'updated_at' => $now,
        );
        if (empty($existing)) {
            $row['created_at'] = $now;
            $row['created_by'] = $userId > 0 ? $userId : null;
            $this->db->table('finance_vendor_financial_profiles')->insert($row);
            $row['id'] = (int) $this->db->insertID();
            return $row;
        }
        $this->db->table('finance_vendor_financial_profiles')->where('id', (int) $existing['id'])->update($row);
        return array_merge($existing, $row);
    }

    private function upsertModuleLink($companyId, $procVendorId, $partyId, $method, $corr)
    {
        $now = date('Y-m-d H:i:s');
        $existing = $this->db->table('finance_party_module_links')
            ->where('company_id', $companyId)
            ->where('source_module', 'procurement')
            ->where('source_vendor_id', $procVendorId)
            ->get(1)->getRowArray();
        $row = array(
            'company_id' => $companyId,
            'source_module' => 'procurement',
            'source_vendor_id' => $procVendorId,
            'party_id' => $partyId,
            'match_method' => $method,
            'mapping_status' => 'active',
            'last_sync_at' => $now,
            'last_correlation_id' => (string) $corr,
            'updated_at' => $now,
        );
        if (empty($existing)) {
            $row['created_at'] = $now;
            $this->db->table('finance_party_module_links')->insert($row);
        } else {
            $this->db->table('finance_party_module_links')->where('id', (int) $existing['id'])->update($row);
        }
    }

    private function queueMatchReview($companyId, $procVendorId, array $candidates)
    {
        if (!$this->db->tableExists('finance_party_match_review_queue')) {
            return;
        }
        foreach ($candidates as $c) {
            $this->db->table('finance_party_match_review_queue')->insert(array(
                'company_id' => $companyId,
                'procurement_vendor_id' => $procVendorId,
                'candidate_party_id' => (int) ($c['party']['id'] ?? 0),
                'match_score' => (float) ($c['score'] ?? 0),
                'match_signals_json' => json_encode($c),
                'review_status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    private function callbackProcurement($companyId, array $profile, array $input)
    {
        $payload = array(
            'company_id' => (int) $companyId,
            'brand_id' => (int) $companyId,
            'procurement_vendor_id' => (int) ($profile['procurement_vendor_id'] ?? 0),
            'finance_party_id' => (int) ($profile['party_id'] ?? 0),
            'finance_verification_status' => (string) ($profile['verification_status'] ?? ''),
            'bank_verification_status' => (string) ($profile['bank_verification_status'] ?? ''),
            'payment_eligibility' => (string) ($profile['payment_eligibility_status'] ?? ''),
            'hold_status' => !empty($profile['payment_hold_status']) ? 1 : 0,
            'reason' => (string) ($profile['payment_hold_reason'] ?? ($input['reason'] ?? '')),
            'verified_by' => (int) ($profile['verified_by'] ?? ($input['verified_by'] ?? 0)),
            'verified_at' => (string) ($profile['verified_at'] ?? date('c')),
            'correlation_id' => (string) ($input['correlation_id'] ?? ('fin-cb-' . bin2hex(random_bytes(6)))),
            'idempotency_key' => (string) ($input['idempotency_key'] ?? ('fin-vendor-cb-' . (int) ($profile['party_id'] ?? 0) . '-' . time())),
        );
        return ModuleApiClient::post(ModuleApiClient::procurementBase() . '/vendors/finance-status-callback', $payload);
    }

    private function getProfile($companyId, $partyId)
    {
        if (!$this->db->tableExists('finance_vendor_financial_profiles')) {
            return array();
        }
        return $this->db->table('finance_vendor_financial_profiles')
            ->where('company_id', (int) $companyId)
            ->where('party_id', (int) $partyId)
            ->get(1)->getRowArray() ?: array();
    }

    private function ensureSchema()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $sqlFile = APPPATH . 'Database/Migrations/20260731_finance_vendor_payment_workflow.sql';
        if (is_file($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
                if ($stmt === '' || strpos($stmt, '--') === 0) {
                    continue;
                }
                try {
                    $this->db->query($stmt);
                } catch (\Throwable $e) {
                }
            }
        }
        $done = true;
    }

    private function idempotentGet($companyId, $key)
    {
        if (!$this->db->tableExists('finance_api_idempotency_ledger')) {
            return null;
        }
        $row = $this->db->table('finance_api_idempotency_ledger')
            ->where('company_id', (int) $companyId)
            ->where('idempotency_key', $key)
            ->where('processed_status', 'processed')
            ->get(1)->getRowArray();
        if (empty($row['response_json'])) {
            return null;
        }
        $decoded = json_decode((string) $row['response_json'], true);
        return is_array($decoded) ? $decoded : null;
    }

    private function idempotentStore($companyId, $key, $status, array $payload, $response, $corr)
    {
        if (!$this->db->tableExists('finance_api_idempotency_ledger')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $existing = $this->db->table('finance_api_idempotency_ledger')
            ->where('company_id', (int) $companyId)
            ->where('idempotency_key', $key)
            ->get(1)->getRowArray();
        $row = array(
            'company_id' => (int) $companyId,
            'idempotency_key' => $key,
            'source_module' => 'finance',
            'source_entity_type' => 'vendor_sync',
            'correlation_id' => (string) $corr,
            'payload_hash' => sha1(json_encode($payload)),
            'processed_status' => (string) $status,
            'response_json' => json_encode($response),
            'processed_at' => $status === 'processed' ? $now : null,
            'created_at' => $now,
        );
        if (empty($existing)) {
            $this->db->table('finance_api_idempotency_ledger')->insert($row);
        } else {
            unset($row['created_at']);
            $this->db->table('finance_api_idempotency_ledger')->where('id', (int) $existing['id'])->update($row);
        }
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
