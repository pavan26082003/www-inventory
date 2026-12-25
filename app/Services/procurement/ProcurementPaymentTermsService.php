<?php

namespace App\Services\procurement;

use Config\Database;
use Config\Procurement_Database;

/**
 * Structured payment terms + PO payment schedule freeze/amend.
 * Precedence: PO schedule > awarded quotation > vendor contract defaults > vendor master.
 * PHP 7.4.33 compatible.
 */
class ProcurementPaymentTermsService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    public function __construct()
    {
        $this->db = Database::connect((new Procurement_Database())->procurement, false);
    }

    public function validateSchedule(array $stages, $poValue = 0.0)
    {
        $poValue = (float) $poValue;
        $pctTotal = 0.0;
        $amtTotal = 0.0;
        foreach ($stages as $i => $stage) {
            $pct = isset($stage['percentage']) ? (float) $stage['percentage'] : null;
            $amt = isset($stage['scheduled_amount']) ? (float) $stage['scheduled_amount'] : null;
            if ($pct !== null && $pct < 0) {
                return array('success' => false, 'message' => 'Stage ' . ($i + 1) . ' percentage cannot be negative.');
            }
            if ($amt !== null && $amt < 0) {
                return array('success' => false, 'message' => 'Stage ' . ($i + 1) . ' amount cannot be negative.');
            }
            if ($pct !== null) {
                $pctTotal += $pct;
            }
            if ($amt !== null) {
                $amtTotal += $amt;
            }
        }
        if ($pctTotal > 0 && abs($pctTotal - 100.0) > 0.05) {
            return array('success' => false, 'message' => 'Scheduled percentages must total 100% (got ' . $pctTotal . ').');
        }
        if ($poValue > 0 && $amtTotal > 0 && $amtTotal > ($poValue * 1.001)) {
            return array('success' => false, 'message' => 'Scheduled amounts exceed PO value.');
        }
        return array('success' => true);
    }

    public function resolveTermsForPo($brandId, $poId)
    {
        $brandId = (int) $brandId;
        $poId = (int) $poId;
        $po = $this->db->table('proc_pm_purchase_orders')->where('brand_id', $brandId)->where('id', $poId)->get(1)->getRowArray();
        if (empty($po)) {
            return array('success' => false, 'message' => 'PO not found.');
        }
        if (!empty($po['payment_terms_frozen']) && $this->db->tableExists('proc_pm_po_payment_schedule')) {
            $rows = $this->db->table('proc_pm_po_payment_schedule')
                ->where('brand_id', $brandId)->where('po_id', $poId)
                ->where('revision_no', (int) ($po['payment_terms_revision'] ?? 1))
                ->orderBy('stage_no', 'ASC')->get()->getResultArray();
            if (!empty($rows)) {
                return array('success' => true, 'source' => 'po_schedule', 'stages' => $rows, 'po' => $po);
            }
        }
        if (!empty($po['quotation_id']) && $this->db->tableExists('proc_pm_quotations')) {
            $q = $this->db->table('proc_pm_quotations')->where('id', (int) $po['quotation_id'])->get(1)->getRowArray();
            if (!empty($q) && (!empty($q['payment_mode']) || !empty($q['payment_terms_json']))) {
                return array('success' => true, 'source' => 'quotation', 'terms' => $q, 'stages' => $this->stagesFromTermsRow($q, (float) ($po['total_amount'] ?? 0)));
            }
        }
        $vendorId = (int) ($po['vendor_id'] ?? 0);
        if ($vendorId > 0 && $this->db->tableExists('proc_vendor_payment_terms')) {
            $vt = $this->db->table('proc_vendor_payment_terms')
                ->where('brand_id', $brandId)->where('vendor_id', $vendorId)->where('is_active', 1)
                ->orderBy('id', 'DESC')->get(1)->getRowArray();
            if (!empty($vt)) {
                return array('success' => true, 'source' => 'vendor_contract', 'terms' => $vt, 'stages' => $this->stagesFromTermsRow($vt, (float) ($po['total_amount'] ?? 0)));
            }
        }
        if ($vendorId > 0) {
            $v = $this->db->table('proc_vendors')->where('id', $vendorId)->where('brand_id', $brandId)->get(1)->getRowArray();
            if (!empty($v)) {
                return array('success' => true, 'source' => 'vendor_master', 'terms' => $v, 'stages' => $this->stagesFromTermsRow($v, (float) ($po['total_amount'] ?? 0)));
            }
        }
        return array('success' => true, 'source' => 'none', 'stages' => array(), 'po' => $po);
    }

    public function freezePoSchedule($user, $poId, array $stages = array(), $reason = '')
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        $poId = (int) $poId;
        $po = $this->db->table('proc_pm_purchase_orders')->where('brand_id', $brandId)->where('id', $poId)->get(1)->getRowArray();
        if (empty($po)) {
            return array('success' => false, 'message' => 'PO not found.');
        }
        if (empty($stages)) {
            $resolved = $this->resolveTermsForPo($brandId, $poId);
            $stages = $resolved['stages'] ?? array();
        }
        if (empty($stages)) {
            $stages = $this->defaultFullCreditStages((float) ($po['total_amount'] ?? 0), (int) ($po['credit_days'] ?? 0));
        }
        $check = $this->validateSchedule($stages, (float) ($po['total_amount'] ?? 0));
        if (empty($check['success'])) {
            return $check;
        }
        if (!$this->db->tableExists('proc_pm_po_payment_schedule')) {
            return array('success' => false, 'message' => 'PO payment schedule table missing. Run migration.');
        }

        $revision = max(1, (int) ($po['payment_terms_revision'] ?? 1));
        $previous = $this->db->table('proc_pm_po_payment_schedule')
            ->where('brand_id', $brandId)->where('po_id', $poId)->where('revision_no', $revision)
            ->orderBy('stage_no', 'ASC')->get()->getResultArray();

        if (!empty($po['payment_terms_frozen']) && !empty($previous)) {
            $revision++;
            if ($this->db->tableExists('proc_pm_po_payment_schedule_revisions')) {
                $this->db->table('proc_pm_po_payment_schedule_revisions')->insert(array(
                    'brand_id' => $brandId,
                    'po_id' => $poId,
                    'revision_no' => $revision,
                    'previous_json' => json_encode($previous),
                    'new_json' => json_encode($stages),
                    'amendment_reason' => (string) $reason,
                    'approved_by' => (int) ($user['id'] ?? 0) ?: null,
                    'approved_at' => date('Y-m-d H:i:s'),
                    'created_by' => (int) ($user['id'] ?? 0) ?: null,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
            // Keep paid history; cancel only unpaid prior lines.
            foreach ($previous as $row) {
                $paid = (float) ($row['paid_amount'] ?? 0);
                if ($paid <= 0 && !in_array(strtolower((string) ($row['status'] ?? '')), array('paid', 'partially_paid'), true)) {
                    $this->db->table('proc_pm_po_payment_schedule')->where('id', (int) $row['id'])->update(array(
                        'status' => 'cancelled',
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                }
            }
        }

        $now = date('Y-m-d H:i:s');
        $poValue = (float) ($po['total_amount'] ?? 0);
        $inserted = array();
        foreach ($stages as $i => $stage) {
            $pct = isset($stage['percentage']) ? (float) $stage['percentage'] : null;
            $amt = isset($stage['scheduled_amount']) ? (float) $stage['scheduled_amount'] : 0.0;
            if ($amt <= 0 && $pct !== null && $poValue > 0) {
                $amt = round($poValue * ($pct / 100.0), 2);
            }
            $row = array(
                'brand_id' => $brandId,
                'po_id' => $poId,
                'revision_no' => $revision,
                'stage_no' => (int) ($stage['stage_no'] ?? ($i + 1)),
                'stage_code' => (string) ($stage['stage_code'] ?? ('S' . ($i + 1))),
                'stage_name' => (string) ($stage['stage_name'] ?? ('Stage ' . ($i + 1))),
                'stage_type' => (string) ($stage['stage_type'] ?? ($stage['payment_mode'] ?? 'credit')),
                'trigger_type' => (string) ($stage['trigger_type'] ?? 'po_acceptance'),
                'percentage' => $pct,
                'scheduled_amount' => $amt,
                'credit_days' => isset($stage['credit_days']) ? (int) $stage['credit_days'] : null,
                'approval_required' => (int) !empty($stage['approval_required']),
                'bank_guarantee_required' => (int) !empty($stage['bank_guarantee_required']),
                'security_required' => (int) !empty($stage['security_required']),
                'status' => 'pending_trigger',
                'eligible_amount' => 0,
                'requested_amount' => 0,
                'paid_amount' => 0,
                'remaining_amount' => $amt,
                'created_by' => (int) ($user['id'] ?? 0) ?: null,
                'updated_by' => (int) ($user['id'] ?? 0) ?: null,
                'created_at' => $now,
                'updated_at' => $now,
            );
            $this->db->table('proc_pm_po_payment_schedule')->insert($row);
            $row['id'] = (int) $this->db->insertID();
            $inserted[] = $row;
        }

        $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->where('brand_id', $brandId)->update($this->onlyExisting('proc_pm_purchase_orders', array(
            'payment_terms_frozen' => 1,
            'payment_terms_frozen_at' => $now,
            'payment_terms_revision' => $revision,
            'payment_terms_json' => json_encode($inserted),
            'updated_at' => $now,
        )));

        return array('success' => true, 'message' => 'PO payment schedule frozen.', 'data' => array(
            'revision_no' => $revision,
            'stages' => $inserted,
        ));
    }

    public function markTriggerSatisfied($brandId, $scheduleId, $triggerAt = null)
    {
        $row = $this->db->table('proc_pm_po_payment_schedule')
            ->where('brand_id', (int) $brandId)
            ->where('id', (int) $scheduleId)
            ->get(1)->getRowArray();
        if (empty($row)) {
            return array('success' => false, 'message' => 'Schedule line not found.');
        }
        if (in_array(strtolower((string) ($row['status'] ?? '')), array('paid', 'cancelled', 'reversed'), true)) {
            return array('success' => false, 'message' => 'Schedule line cannot become eligible from status ' . $row['status']);
        }
        $remaining = max(0, (float) ($row['scheduled_amount'] ?? 0) - (float) ($row['paid_amount'] ?? 0));
        $this->db->table('proc_pm_po_payment_schedule')->where('id', (int) $scheduleId)->update(array(
            'status' => 'eligible',
            'eligible_amount' => $remaining,
            'remaining_amount' => $remaining,
            'trigger_satisfied_at' => $triggerAt ?: date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return array('success' => true, 'message' => 'Schedule line eligible.', 'data' => array('eligible_amount' => $remaining));
    }

    public function applyPaymentCallback(array $payload)
    {
        $brandId = (int) ($payload['company_id'] ?? ($payload['brand_id'] ?? 0));
        $scheduleId = (int) ($payload['payment_schedule_id'] ?? ($payload['po_schedule_line_id'] ?? 0));
        $status = strtolower(trim((string) ($payload['payment_status'] ?? ($payload['status'] ?? ''))));
        $paidAmount = (float) ($payload['paid_amount'] ?? ($payload['bank_paid_amount'] ?? 0));
        $idem = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'brand/company required.');
        }
        if ($idem !== '' && $this->db->tableExists('proc_api_idempotency_ledger')) {
            $dup = $this->db->table('proc_api_idempotency_ledger')
                ->where('brand_id', $brandId)->where('idempotency_key', $idem)
                ->where('processed_status', 'processed')->get(1)->getRowArray();
            if (!empty($dup['response_json'])) {
                $decoded = json_decode((string) $dup['response_json'], true);
                return array('success' => true, 'message' => 'Duplicate callback ignored.', 'data' => $decoded, 'duplicate' => true);
            }
        }

        $reqId = (int) ($payload['procurement_payment_request_id'] ?? 0);
        if ($reqId > 0 && $this->db->tableExists('proc_pm_finance_payment_requests')) {
            $this->db->table('proc_pm_finance_payment_requests')->where('id', $reqId)->where('brand_id', $brandId)->update(array(
                'status' => $status !== '' ? $status : 'updated',
                'payment_status' => $status,
                'banking_status' => (string) ($payload['banking_status'] ?? ''),
                'approval_status' => (string) ($payload['approval_status'] ?? ''),
                'hold_reason' => (string) ($payload['hold_reason'] ?? ''),
                'last_callback_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }

        if ($scheduleId > 0 && $this->db->tableExists('proc_pm_po_payment_schedule')) {
            $row = $this->db->table('proc_pm_po_payment_schedule')->where('id', $scheduleId)->where('brand_id', $brandId)->get(1)->getRowArray();
            if (!empty($row)) {
                $newPaid = (float) ($row['paid_amount'] ?? 0);
                $lineStatus = (string) ($row['status'] ?? 'eligible');
                if ($status === 'paid' || $status === 'partially_paid') {
                    // Only banking-confirmed paid amounts update paid_amount.
                    $newPaid = min((float) ($row['scheduled_amount'] ?? 0), $newPaid + max(0, $paidAmount));
                    $remaining = max(0, (float) ($row['scheduled_amount'] ?? 0) - $newPaid);
                    $lineStatus = $remaining <= 0.009 ? 'paid' : 'partially_paid';
                    $this->db->table('proc_pm_po_payment_schedule')->where('id', $scheduleId)->update(array(
                        'paid_amount' => $newPaid,
                        'remaining_amount' => $remaining,
                        'status' => $lineStatus,
                        'banking_status' => (string) ($payload['banking_status'] ?? 'paid'),
                        'paid_at' => (string) ($payload['bank_paid_at'] ?? date('Y-m-d H:i:s')),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                } elseif (in_array($status, array('failed', 'cancelled', 'reversed'), true)) {
                    // Failed/cancelled must NOT reduce invoice/schedule paid balances.
                    $this->db->table('proc_pm_po_payment_schedule')->where('id', $scheduleId)->update(array(
                        'status' => $status === 'reversed' ? 'reversed' : (string) ($row['status'] ?? 'eligible'),
                        'banking_status' => $status,
                        'hold_reason' => (string) ($payload['hold_reason'] ?? $payload['reason'] ?? ''),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                } else {
                    $this->db->table('proc_pm_po_payment_schedule')->where('id', $scheduleId)->update(array(
                        'status' => $this->mapCallbackToScheduleStatus($status, (string) ($row['status'] ?? '')),
                        'banking_status' => (string) ($payload['banking_status'] ?? $status),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                }
            }
        }

        $out = array('applied' => true, 'payment_status' => $status, 'payment_schedule_id' => $scheduleId);
        if ($idem !== '' && $this->db->tableExists('proc_api_idempotency_ledger')) {
            $this->db->table('proc_api_idempotency_ledger')->insert(array(
                'brand_id' => $brandId,
                'idempotency_key' => $idem,
                'source_module' => 'finance',
                'source_entity_type' => 'payment_callback',
                'correlation_id' => (string) ($payload['correlation_id'] ?? ''),
                'payload_hash' => sha1(json_encode($payload)),
                'processed_status' => 'processed',
                'response_json' => json_encode($out),
                'created_at' => date('Y-m-d H:i:s'),
                'processed_at' => date('Y-m-d H:i:s'),
            ));
        }
        return array('success' => true, 'message' => 'Payment status applied to Procurement.', 'data' => $out);
    }

    private function mapCallbackToScheduleStatus($status, $current)
    {
        $map = array(
            'accepted' => 'payment_requested',
            'pending_approval' => 'pending_approval',
            'approved' => 'pending_approval',
            'sent_to_banking' => 'sent_to_banking',
            'ready_for_bank' => 'sent_to_banking',
            'on_hold' => 'on_hold',
            'rejected' => 'rejected',
        );
        return isset($map[$status]) ? $map[$status] : ($current !== '' ? $current : 'payment_requested');
    }

    private function stagesFromTermsRow(array $row, $poValue)
    {
        $mode = strtolower(trim((string) ($row['payment_mode'] ?? ($row['default_payment_mode'] ?? 'credit'))));
        $advancePct = (float) ($row['advance_pct'] ?? ($row['default_advance_pct'] ?? 0));
        $advanceAmt = (float) ($row['advance_amount'] ?? 0);
        $creditDays = (int) ($row['credit_days'] ?? ($row['default_credit_days'] ?? 0));
        $balanceTrigger = (string) ($row['balance_trigger'] ?? ($row['payment_trigger'] ?? 'after_grn'));
        $json = trim((string) ($row['payment_terms_json'] ?? ($row['terms_json'] ?? '')));
        if ($json !== '') {
            $decoded = json_decode($json, true);
            if (is_array($decoded) && !empty($decoded['stages']) && is_array($decoded['stages'])) {
                return $decoded['stages'];
            }
            if (is_array($decoded) && isset($decoded[0]) && is_array($decoded[0])) {
                return $decoded;
            }
        }
        if ($mode === 'full_advance' || $advancePct >= 100 || ($poValue > 0 && $advanceAmt >= $poValue)) {
            return array(array(
                'stage_no' => 1, 'stage_code' => 'ADV', 'stage_name' => 'Full Advance',
                'stage_type' => 'advance', 'trigger_type' => 'po_acceptance',
                'percentage' => 100, 'scheduled_amount' => $poValue, 'credit_days' => 0,
            ));
        }
        if ($advancePct > 0 || $advanceAmt > 0) {
            if ($advancePct <= 0 && $poValue > 0 && $advanceAmt > 0) {
                $advancePct = round(($advanceAmt / $poValue) * 100, 2);
            }
            $advAmount = $advanceAmt > 0 ? $advanceAmt : round($poValue * ($advancePct / 100), 2);
            return array(
                array(
                    'stage_no' => 1, 'stage_code' => 'ADV', 'stage_name' => 'Advance',
                    'stage_type' => 'advance', 'trigger_type' => 'po_acceptance',
                    'percentage' => $advancePct, 'scheduled_amount' => $advAmount, 'credit_days' => 0,
                ),
                array(
                    'stage_no' => 2, 'stage_code' => 'BAL', 'stage_name' => 'Balance',
                    'stage_type' => 'balance', 'trigger_type' => $balanceTrigger !== '' ? $balanceTrigger : 'after_grn',
                    'percentage' => max(0, 100 - $advancePct),
                    'scheduled_amount' => max(0, round($poValue - $advAmount, 2)),
                    'credit_days' => $creditDays,
                ),
            );
        }
        return $this->defaultFullCreditStages($poValue, $creditDays);
    }

    private function defaultFullCreditStages($poValue, $creditDays)
    {
        return array(array(
            'stage_no' => 1, 'stage_code' => 'FINAL', 'stage_name' => 'Credit payment',
            'stage_type' => 'credit', 'trigger_type' => 'after_grn',
            'percentage' => 100, 'scheduled_amount' => (float) $poValue, 'credit_days' => (int) $creditDays,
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
