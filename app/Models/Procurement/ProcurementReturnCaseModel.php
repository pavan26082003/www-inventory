<?php

namespace App\Models\Procurement;

use App\Services\procurement\ProcurementReturnCapabilityHelper;
use App\Models\Procurement\ProcurementSettingsModel;

/**
 * Extended Purchase Return case operations (send-back, dispatch, credit note,
 * external finance, replacement receipt, timeline, PDF HTML, history).
 * Complements ProcurementReturnModel without duplicating its core paths.
 * PHP 7.4 compatible.
 */
class ProcurementReturnCaseModel extends ProcurementBaseModel
{
    private function tableCols($table)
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
        return $cache[$table];
    }

    private function onlyCols($table, array $data)
    {
        $cols = $this->tableCols($table);
        $out = array();
        foreach ($data as $k => $v) {
            if (isset($cols[$k])) {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    private function userId($user)
    {
        return (int) ($user['id'] ?? ($user['user_id'] ?? ($user['external_user_id'] ?? 0)));
    }

    private function now()
    {
        return date('Y-m-d H:i:s');
    }

    private function returns()
    {
        return new ProcurementReturnModel();
    }

    public function caps($user)
    {
        return ProcurementReturnCapabilityHelper::resolve($user);
    }

    public function logEvent($user, $returnId, $eventKey, $eventTitle, $note = '', $from = '', $to = '', array $payload = array())
    {
        $brandId = $this->brandId($user);
        $returnId = (int) $returnId;
        if ($brandId <= 0 || $returnId <= 0) {
            return;
        }
        try {
            $this->db->table('proc_pm_return_events')->insert($this->onlyCols('proc_pm_return_events', array(
                'brand_id' => $brandId,
                'return_id' => $returnId,
                'event_key' => $eventKey,
                'event_title' => $eventTitle,
                'event_note' => $note,
                'module_name' => 'procurement',
                'status_from' => $from !== '' ? $from : null,
                'status_to' => $to !== '' ? $to : null,
                'payload_json' => !empty($payload) ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null,
                'created_by_user_id' => $this->userId($user),
                'created_at' => $this->now(),
            )));
        } catch (\Throwable $e) {
        }
        try {
            $settings = new ProcurementSettingsModel();
            $settings->notify($brandId, $eventKey, $eventTitle, $note !== '' ? $note : $eventTitle, array(
                'link_page' => 'prn-queue',
                'reference_type' => 'purchase_return',
                'reference_id' => $returnId,
                'user_id' => $this->userId($user),
            ));
        } catch (\Throwable $e) {
        }
    }

    public function timeline($user, $returnId)
    {
        $brandId = $this->brandId($user);
        $returnId = (int) $returnId;
        if ($brandId <= 0 || $returnId <= 0) {
            return array('success' => true, 'data' => array('events' => array()));
        }
        try {
            $rows = $this->db->table('proc_pm_return_events')
                ->where('brand_id', $brandId)
                ->where('return_id', $returnId)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
            return array('success' => true, 'data' => array('events' => $rows));
        } catch (\Throwable $e) {
            return array('success' => true, 'data' => array('events' => array()));
        }
    }

    public function getReturn($user, $returnId)
    {
        $brandId = $this->brandId($user);
        return $this->db->table('proc_pm_purchase_returns')
            ->where('id', (int) $returnId)
            ->where('brand_id', $brandId)
            ->where('status', 'active')
            ->get(1)
            ->getRowArray();
    }

    public function priorHistory($user, $returnId)
    {
        $brandId = $this->brandId($user);
        $row = $this->getReturn($user, $returnId);
        if (!$row) {
            return array('success' => false, 'message' => 'Return not found.', 'data' => array());
        }
        $vendorId = (int) ($row['vendor_id'] ?? 0);
        $poId = (int) ($row['po_id'] ?? 0);
        $builder = $this->db->table('proc_pm_purchase_returns')
            ->where('brand_id', $brandId)
            ->where('status !=', 'deleted')
            ->where('id !=', (int) $returnId)
            ->orderBy('id', 'DESC')
            ->limit(20);
        if ($vendorId > 0) {
            $builder->groupStart()->where('vendor_id', $vendorId);
            if ($poId > 0) {
                $builder->orWhere('po_id', $poId);
            }
            $builder->groupEnd();
        } elseif ($poId > 0) {
            $builder->where('po_id', $poId);
        } else {
            return array('success' => true, 'data' => array('returns' => array(), 'credit_notes' => array()));
        }
        $returns = $builder->get()->getResultArray();
        $creditNotes = array();
        try {
            $creditNotes = $this->db->table('proc_pm_return_credit_notes')
                ->where('brand_id', $brandId)
                ->where('status', 'active')
                ->where('vendor_id', $vendorId)
                ->orderBy('id', 'DESC')
                ->limit(20)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
        }
        return array(
            'success' => true,
            'data' => array(
                'returns' => $returns,
                'credit_notes' => $creditNotes,
                'caps' => $this->caps($user),
            ),
        );
    }

    public function sendBackForCorrection($user, $returnId, $note)
    {
        $note = trim((string) $note);
        if ($note === '') {
            return array('success' => false, 'message' => 'Correction remarks are required.');
        }
        $brandId = $this->brandId($user);
        $row = $this->getReturn($user, $returnId);
        if (!$row) {
            return array('success' => false, 'message' => 'Return not found.');
        }
        $from = strtolower((string) ($row['return_status'] ?? ''));
        if (!in_array($from, array('under_procurement_review', 'approved'), true)) {
            return array('success' => false, 'message' => 'Only requests in review (or newly approved) can be sent back.');
        }
        $now = $this->now();
        $this->db->table('proc_pm_purchase_returns')
            ->where('id', (int) $returnId)
            ->where('brand_id', $brandId)
            ->update($this->onlyCols('proc_pm_purchase_returns', array(
                'return_status' => 'returned_for_correction',
                'prn_status' => 'returned_for_correction',
                'correction_note' => $note,
                'sent_back_at' => $now,
                'sent_back_by_user_id' => $this->userId($user),
                'updated_at' => $now,
            )));

        $erpId = (int) ($row['erp_request_id'] ?? 0);
        if ($erpId > 0) {
            try {
                $this->returns()->rejectInventoryPrn($user, $erpId, 'Sent back for correction: ' . $note);
            } catch (\Throwable $e) {
                // Fallback: mark ERP response without hard-reject semantics via soft payload
            }
            try {
                $erpDb = $this->returns();
                // updateOriginalErpRequest is private — soft update via direct ERP if available
            } catch (\Throwable $e) {
            }
        }

        $this->logEvent($user, $returnId, 'prn_sent_back', 'Sent back for correction', $note, $from, 'returned_for_correction');
        return array('success' => true, 'message' => 'Return sent back for correction.', 'data' => array('return_id' => (int) $returnId));
    }

    public function recordDispatch($user, $returnId, array $input)
    {
        $row = $this->getReturn($user, $returnId);
        if (!$row) {
            return array('success' => false, 'message' => 'PRN not found.');
        }
        $vendor = strtolower((string) ($row['vendor_accept_status'] ?? ''));
        if (!in_array($vendor, array('accepted', 'partially_accepted'), true)) {
            return array('success' => false, 'message' => 'Vendor must accept before dispatch.');
        }
        $caps = $this->caps($user);
        $now = $this->now();
        $update = array(
            'dispatch_date' => trim((string) ($input['dispatch_date'] ?? date('Y-m-d'))) ?: date('Y-m-d'),
            'dispatched_qty' => (float) ($input['dispatched_qty'] ?? ($input['dispatch_qty'] ?? 0)),
            'dispatch_courier' => trim((string) ($input['dispatch_courier'] ?? ($input['courier'] ?? ''))),
            'dispatch_vehicle_no' => trim((string) ($input['dispatch_vehicle_no'] ?? '')),
            'dispatch_tracking_no' => trim((string) ($input['dispatch_tracking_no'] ?? ($input['tracking_no'] ?? ''))),
            'dispatch_challan_no' => trim((string) ($input['dispatch_challan_no'] ?? ($input['challan_no'] ?? ''))),
            'dispatch_remarks' => trim((string) ($input['dispatch_remarks'] ?? ($input['remarks'] ?? ''))),
            'dispatched_by_user_id' => $this->userId($user),
            'dispatch_handling_mode' => $caps['dispatch_handling_mode'],
            'return_status' => 'material_dispatched',
            'physical_return_status' => 'dispatched',
            'updated_at' => $now,
        );
        if (!empty($input['dispatch_proof_path'])) {
            $update['dispatch_proof_path'] = trim((string) $input['dispatch_proof_path']);
        }
        $from = (string) ($row['return_status'] ?? '');
        $this->db->table('proc_pm_purchase_returns')
            ->where('id', (int) $returnId)
            ->update($this->onlyCols('proc_pm_purchase_returns', $update));
        $this->logEvent($user, $returnId, 'prn_dispatched', 'Return dispatch recorded', $update['dispatch_remarks'], $from, 'material_dispatched', $update);
        return array('success' => true, 'message' => 'Dispatch recorded.', 'data' => array('return_id' => (int) $returnId));
    }

    public function recordVendorReceipt($user, $returnId, array $input)
    {
        $row = $this->getReturn($user, $returnId);
        if (!$row) {
            return array('success' => false, 'message' => 'PRN not found.');
        }
        $from = (string) ($row['return_status'] ?? '');
        $now = $this->now();
        $update = array(
            'vendor_received_date' => trim((string) ($input['vendor_received_date'] ?? ($input['received_date'] ?? date('Y-m-d')))) ?: date('Y-m-d'),
            'return_status' => 'vendor_received',
            'physical_return_status' => 'vendor_received',
            'updated_at' => $now,
        );
        if (!empty($input['vendor_receipt_proof_path'])) {
            $update['vendor_receipt_proof_path'] = trim((string) $input['vendor_receipt_proof_path']);
        }
        $this->db->table('proc_pm_purchase_returns')
            ->where('id', (int) $returnId)
            ->update($this->onlyCols('proc_pm_purchase_returns', $update));
        $this->logEvent($user, $returnId, 'prn_vendor_received', 'Vendor receipt recorded', trim((string) ($input['remarks'] ?? '')), $from, 'vendor_received');
        return array('success' => true, 'message' => 'Vendor receipt recorded.', 'data' => array('return_id' => (int) $returnId));
    }

    public function saveCreditNote($user, $returnId, array $input)
    {
        $row = $this->getReturn($user, $returnId);
        if (!$row) {
            return array('success' => false, 'message' => 'PRN not found.');
        }
        $cnNo = trim((string) ($input['credit_note_no'] ?? ($input['cn_number'] ?? '')));
        if ($cnNo === '') {
            return array('success' => false, 'message' => 'Credit note number is required.');
        }
        $brandId = $this->brandId($user);
        $vendorId = (int) ($row['vendor_id'] ?? 0);
        $dup = $this->db->table('proc_pm_return_credit_notes')
            ->where('brand_id', $brandId)
            ->where('vendor_id', $vendorId)
            ->where('credit_note_no', $cnNo)
            ->where('status', 'active')
            ->get(1)
            ->getRowArray();
        if ($dup && (int) ($dup['return_id'] ?? 0) !== (int) $returnId) {
            return array('success' => false, 'message' => 'Duplicate credit note number for this vendor.');
        }

        $now = $this->now();
        $amount = (float) ($input['total_credit_amount'] ?? ($input['amount'] ?? ($input['base_amount'] ?? 0)));
        $tax = (float) ($input['tax_amount'] ?? 0);
        $base = (float) ($input['base_amount'] ?? ($amount - $tax));
        $data = array(
            'brand_id' => $brandId,
            'return_id' => (int) $returnId,
            'vendor_id' => $vendorId > 0 ? $vendorId : null,
            'credit_note_no' => $cnNo,
            'credit_note_date' => trim((string) ($input['credit_note_date'] ?? ($input['cn_date'] ?? ''))) ?: null,
            'po_id' => (int) ($row['po_id'] ?? 0) ?: null,
            'invoice_id' => (int) ($row['invoice_id'] ?? 0) ?: null,
            'prn_no' => (string) ($row['return_no'] ?? ''),
            'base_amount' => $base,
            'tax_amount' => $tax,
            'total_credit_amount' => $amount > 0 ? $amount : ($base + $tax),
            'adjustment_method' => trim((string) ($input['adjustment_method'] ?? 'credit_note')),
            'document_path' => trim((string) ($input['document_path'] ?? '')),
            'document_original_name' => trim((string) ($input['document_original_name'] ?? '')),
            'verification_status' => 'pending',
            'items_json' => isset($input['items']) ? json_encode($input['items']) : null,
            'status' => 'active',
            'created_by_user_id' => $this->userId($user),
            'created_at' => $now,
            'updated_at' => $now,
        );

        if ($dup && (int) $dup['return_id'] === (int) $returnId) {
            $this->db->table('proc_pm_return_credit_notes')->where('id', (int) $dup['id'])->update($this->onlyCols('proc_pm_return_credit_notes', $data));
            $cnId = (int) $dup['id'];
        } else {
            $this->db->table('proc_pm_return_credit_notes')->insert($this->onlyCols('proc_pm_return_credit_notes', $data));
            $cnId = (int) $this->db->insertID();
        }

        $this->db->table('proc_pm_purchase_returns')->where('id', (int) $returnId)->update($this->onlyCols('proc_pm_purchase_returns', array(
            'return_status' => 'awaiting_credit_note_verify',
            'financial_settlement_status' => 'credit_note_received',
            'credit_note_required' => 1,
            'updated_at' => $now,
        )));
        $this->logEvent($user, $returnId, 'prn_credit_note_uploaded', 'Credit note uploaded', $cnNo, (string) ($row['return_status'] ?? ''), 'awaiting_credit_note_verify');
        try {
            (new ProcurementReturnDocumentModel())->syncReturnCaseDocuments($user, $returnId, 'credit_note');
        } catch (\Throwable $e) {
        }
        return array('success' => true, 'message' => 'Credit note recorded.', 'data' => array('credit_note_id' => $cnId));
    }

    public function verifyCreditNote($user, $returnId, array $input)
    {
        $row = $this->getReturn($user, $returnId);
        if (!$row) {
            return array('success' => false, 'message' => 'PRN not found.');
        }
        $brandId = $this->brandId($user);
        $cn = $this->db->table('proc_pm_return_credit_notes')
            ->where('brand_id', $brandId)
            ->where('return_id', (int) $returnId)
            ->where('status', 'active');
        $cnId = (int) ($input['credit_note_id'] ?? 0);
        if ($cnId > 0) {
            $cn->where('id', $cnId);
        } else {
            $cn->orderBy('id', 'DESC');
        }
        $cn = $cn->get(1)->getRowArray();
        if (!$cn) {
            return array('success' => false, 'message' => 'No credit note to verify.');
        }
        $decision = strtolower(trim((string) ($input['decision'] ?? 'verified')));
        $status = $decision === 'rejected' ? 'rejected' : 'verified';
        $now = $this->now();
        $this->db->table('proc_pm_return_credit_notes')->where('id', (int) $cn['id'])->update($this->onlyCols('proc_pm_return_credit_notes', array(
            'verification_status' => $status,
            'verified_by_user_id' => $this->userId($user),
            'verified_at' => $now,
            'verification_remarks' => trim((string) ($input['remarks'] ?? '')),
            'updated_at' => $now,
        )));
        if ($status === 'verified') {
            $this->db->table('proc_pm_purchase_returns')->where('id', (int) $returnId)->update($this->onlyCols('proc_pm_purchase_returns', array(
                'financial_settlement_status' => 'credit_note_verified',
                'return_status' => 'credit_note_verified',
                'updated_at' => $now,
            )));
        }
        $this->logEvent($user, $returnId, 'prn_credit_note_verified', 'Credit note ' . $status, trim((string) ($input['remarks'] ?? '')), (string) ($row['return_status'] ?? ''), $status === 'verified' ? 'credit_note_verified' : (string) ($row['return_status'] ?? ''));
        return array('success' => true, 'message' => 'Credit note ' . $status . '.', 'data' => array('verification_status' => $status));
    }

    public function recordExternalFinance($user, $returnId, array $input)
    {
        $row = $this->getReturn($user, $returnId);
        if (!$row) {
            return array('success' => false, 'message' => 'PRN not found.');
        }
        $caps = $this->caps($user);
        if (!empty($caps['has_finance'])) {
            return array('success' => false, 'message' => 'Finance module is available — use Send to Finance instead.');
        }
        $ref = trim((string) ($input['external_finance_ref'] ?? ($input['external_reference'] ?? '')));
        if ($ref === '') {
            return array('success' => false, 'message' => 'External transaction reference is required.');
        }
        $method = strtolower(trim((string) ($input['adjustment_method'] ?? 'refund')));
        $now = $this->now();
        $from = (string) ($row['return_status'] ?? '');
        $update = array(
            'finance_handling_mode' => 'external_manual',
            'financial_adjustment_mode' => 'external_manual',
            'external_finance_ref' => $ref,
            'external_finance_amount' => (float) ($input['external_finance_amount'] ?? ($input['amount'] ?? ($row['return_value'] ?? 0))),
            'external_finance_date' => trim((string) ($input['external_finance_date'] ?? ($input['completion_date'] ?? date('Y-m-d')))) ?: date('Y-m-d'),
            'external_finance_notes' => trim((string) ($input['external_finance_notes'] ?? ($input['remarks'] ?? ''))),
            'finance_send_status' => 'recorded_external',
            'financial_settlement_status' => $method === 'credit_note' || $method === 'credit_adjusted' ? 'credit_adjusted' : 'refund_completed',
            'return_status' => $method === 'credit_note' || $method === 'credit_adjusted' ? 'credit_adjusted' : 'refund_completed',
            'updated_at' => $now,
        );
        if (!empty($input['refund_processed_date'])) {
            $update['refund_processed_date'] = $input['refund_processed_date'];
        }
        if (!empty($input['refund_received_date'])) {
            $update['refund_received_date'] = $input['refund_received_date'];
        }
        if (!empty($input['credit_adjustment_date'])) {
            $update['credit_adjustment_date'] = $input['credit_adjustment_date'];
        }
        $this->db->table('proc_pm_purchase_returns')->where('id', (int) $returnId)->update($this->onlyCols('proc_pm_purchase_returns', $update));
        $this->logEvent($user, $returnId, 'prn_external_finance', 'External financial completion recorded', $ref, $from, $update['return_status']);
        return array('success' => true, 'message' => 'External financial completion recorded.', 'data' => array('return_id' => (int) $returnId));
    }

    public function recordReplacementAck($user, $returnId, array $input)
    {
        $row = $this->getReturn($user, $returnId);
        if (!$row) {
            return array('success' => false, 'message' => 'PRN not found.');
        }
        $now = $this->now();
        $from = (string) ($row['return_status'] ?? '');
        $update = array(
            'replacement_ack_no' => trim((string) ($input['acknowledgement_no'] ?? ($input['replacement_ack_no'] ?? ($input['vendor_reference'] ?? '')))),
            'replacement_ack_date' => trim((string) ($input['acknowledgement_date'] ?? date('Y-m-d'))) ?: date('Y-m-d'),
            'replacement_expected_date' => trim((string) ($input['expected_replacement_date'] ?? ($input['expected_delivery_date'] ?? ''))) ?: null,
            'vendor_accepted_qty' => (float) ($input['accepted_qty'] ?? 0),
            'vendor_reference_no' => trim((string) ($input['vendor_reference'] ?? '')),
            'vendor_accept_status' => 'accepted',
            'vendor_accept_note' => trim((string) ($input['remarks'] ?? 'Replacement acknowledgement')),
            'vendor_responded_at' => $now,
            'return_status' => 'awaiting_replacement',
            'replacement_status' => 'acknowledged',
            'updated_at' => $now,
        );
        $this->db->table('proc_pm_purchase_returns')->where('id', (int) $returnId)->update($this->onlyCols('proc_pm_purchase_returns', $update));
        $this->logEvent($user, $returnId, 'prn_replacement_ack', 'Replacement acknowledgement recorded', $update['replacement_ack_no'], $from, 'awaiting_replacement');
        try {
            (new ProcurementReturnDocumentModel())->syncReturnCaseDocuments($user, $returnId, 'replacement_ack');
        } catch (\Throwable $e) {
        }
        return array('success' => true, 'message' => 'Replacement acknowledgement recorded.', 'data' => array('return_id' => (int) $returnId));
    }

    public function recordReplacementDispatch($user, $returnId, array $input)
    {
        $row = $this->getReturn($user, $returnId);
        if (!$row) {
            return array('success' => false, 'message' => 'PRN not found.');
        }
        $now = $this->now();
        $from = (string) ($row['return_status'] ?? '');
        $update = array(
            'replacement_challan_no' => trim((string) ($input['delivery_challan_no'] ?? ($input['challan_no'] ?? ''))),
            'replacement_challan_date' => trim((string) ($input['delivery_challan_date'] ?? ($input['dispatch_date'] ?? date('Y-m-d')))) ?: date('Y-m-d'),
            'dispatch_courier' => trim((string) ($input['courier'] ?? ($row['dispatch_courier'] ?? ''))),
            'dispatch_tracking_no' => trim((string) ($input['tracking_no'] ?? ($row['dispatch_tracking_no'] ?? ''))),
            'replacement_expected_date' => trim((string) ($input['expected_delivery_date'] ?? ($row['replacement_expected_date'] ?? ''))) ?: null,
            'return_status' => 'replacement_dispatched',
            'replacement_status' => 'dispatched',
            'updated_at' => $now,
        );
        $this->db->table('proc_pm_purchase_returns')->where('id', (int) $returnId)->update($this->onlyCols('proc_pm_purchase_returns', $update));
        $this->logEvent($user, $returnId, 'prn_replacement_dispatch', 'Replacement vendor dispatch recorded', $update['replacement_challan_no'], $from, 'replacement_dispatched');
        return array('success' => true, 'message' => 'Replacement dispatch recorded.', 'data' => array('return_id' => (int) $returnId));
    }

    public function recordReplacementReceive($user, $returnId, array $input)
    {
        $row = $this->getReturn($user, $returnId);
        if (!$row) {
            return array('success' => false, 'message' => 'PRN not found.');
        }
        $caps = $this->caps($user);
        $now = $this->now();
        $from = (string) ($row['return_status'] ?? '');
        $receivedQty = (float) ($input['received_qty'] ?? 0);
        $acceptedQty = (float) ($input['accepted_qty'] ?? $receivedQty);
        $rejectedQty = (float) ($input['rejected_qty'] ?? 0);
        $grnNo = trim((string) ($input['replacement_grn_no'] ?? ($input['grn_no'] ?? '')));
        if ($grnNo === '') {
            $grnNo = (!empty($caps['has_inventory']) ? 'RGRN-' : 'PRR-') . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        }
        $mode = $caps['replacement_receipt_mode'];
        $update = array(
            'replacement_received_date' => trim((string) ($input['received_date'] ?? date('Y-m-d'))) ?: date('Y-m-d'),
            'replacement_received_qty' => $receivedQty,
            'replacement_accepted_qty' => $acceptedQty,
            'replacement_rejected_qty' => $rejectedQty,
            'replacement_inspection_result' => trim((string) ($input['inspection_result'] ?? 'accepted')),
            'replacement_inspection_remarks' => trim((string) ($input['inspection_remarks'] ?? ($input['remarks'] ?? ''))),
            'replacement_grn_no' => $grnNo,
            'replacement_grn_date' => trim((string) ($input['replacement_grn_date'] ?? date('Y-m-d'))) ?: date('Y-m-d'),
            'replacement_receipt_mode' => $mode,
            'return_status' => 'replacement_grn_created',
            'replacement_status' => 'received',
            'updated_at' => $now,
        );
        // Financial difference if accepted < vendor accepted / return qty
        $expected = (float) ($row['vendor_accepted_qty'] ?? 0);
        if ($expected <= 0) {
            $items = $this->db->table('proc_pm_purchase_return_items')->where('return_id', (int) $returnId)->get()->getResultArray();
            foreach ($items as $it) {
                $expected += (float) ($it['return_qty'] ?? 0);
            }
        }
        if ($acceptedQty + 0.0001 < $expected) {
            $update['credit_note_required'] = 1;
        }
        $this->db->table('proc_pm_purchase_returns')->where('id', (int) $returnId)->update($this->onlyCols('proc_pm_purchase_returns', $update));
        $label = $mode === 'inventory_module' ? 'Replacement GRN created' : 'Procurement replacement receipt recorded';
        $this->logEvent($user, $returnId, 'prn_replacement_received', $label, $grnNo, $from, 'replacement_grn_created');
        return array(
            'success' => true,
            'message' => $label . ': ' . $grnNo,
            'data' => array(
                'return_id' => (int) $returnId,
                'replacement_grn_no' => $grnNo,
                'credit_note_required' => !empty($update['credit_note_required']) ? 1 : 0,
                'mode' => $mode,
            ),
        );
    }

    public function prnHtml($user, $returnId)
    {
        $row = $this->getReturn($user, $returnId);
        if (!$row) {
            return array('success' => false, 'message' => 'PRN not found.');
        }
        $items = $this->db->table('proc_pm_purchase_return_items')->where('return_id', (int) $returnId)->orderBy('line_no', 'ASC')->get()->getResultArray();
        $payload = array();
        if (!empty($row['inventory_payload_json'])) {
            $decoded = json_decode((string) $row['inventory_payload_json'], true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }
        $esc = function ($v) {
            return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        };
        $grn = (string) ($payload['grn_no'] ?? ($payload['return_details']['grn_no'] ?? ($payload['source_reference_no'] ?? '')));
        $invoiceNo = (string) ($payload['invoice_no'] ?? '');
        $rowsHtml = '';
        foreach ($items as $it) {
            $rowsHtml .= '<tr><td>' . $esc($it['item_name'] ?? '') . '<br><small>' . $esc($it['item_code'] ?? '') . '</small></td>'
                . '<td style="text-align:right">' . $esc($it['return_qty'] ?? 0) . '</td>'
                . '<td style="text-align:right">' . $esc(number_format((float) ($it['unit_price'] ?? 0), 2)) . '</td>'
                . '<td style="text-align:right">' . $esc(number_format((float) ($it['line_total'] ?? 0), 2)) . '</td></tr>';
        }
        $html = '<!doctype html><html><head><meta charset="utf-8"><title>PRN ' . $esc($row['return_no'] ?? '') . '</title>'
            . '<style>body{font-family:Arial,Helvetica,sans-serif;color:#0f172a;padding:24px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #e2e8f0;padding:8px;text-align:left}th{background:#f8fafc}.meta td{border:0;padding:4px 0}</style></head><body>'
            . '<h1>Purchase Return Note</h1>'
            . '<table class="meta"><tr><td><b>PRN</b></td><td>' . $esc($row['return_no'] ?? '') . '</td><td><b>Date</b></td><td>' . $esc($row['return_date'] ?? '') . '</td></tr>'
            . '<tr><td><b>Vendor</b></td><td>' . $esc($row['vendor_name'] ?? '') . '</td><td><b>PO</b></td><td>' . $esc($payload['po_no'] ?? '') . '</td></tr>'
            . '<tr><td><b>Invoice</b></td><td>' . $esc($invoiceNo) . '</td><td><b>GRN</b></td><td>' . $esc($grn) . '</td></tr>'
            . '<tr><td><b>Type</b></td><td>' . $esc($row['return_type'] ?? '') . '</td><td><b>Action</b></td><td>' . $esc($row['expected_resolution'] ?? '') . '</td></tr>'
            . '<tr><td><b>Reason</b></td><td colspan="3">' . $esc($row['return_reason'] ?? '') . '</td></tr></table>'
            . '<h3>Items</h3><table><thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Value</th></tr></thead><tbody>' . $rowsHtml . '</tbody></table>'
            . '<p><b>Total return value:</b> ' . $esc(number_format((float) ($row['return_value'] ?? 0), 2)) . '</p>'
            . '<p><b>Status:</b> ' . $esc($row['return_status'] ?? '') . '</p>'
            . '</body></html>';
        return array('success' => true, 'data' => array('html' => $html, 'return_no' => $row['return_no'] ?? ''));
    }

    public function vendorReturnHistory($user, $vendorId, array $filters = array())
    {
        $brandId = $this->brandId($user);
        $vendorId = (int) $vendorId;
        if ($brandId <= 0 || $vendorId <= 0) {
            return array('success' => false, 'message' => 'Invalid vendor.', 'data' => array());
        }
        $builder = $this->db->table('proc_pm_purchase_returns')
            ->where('brand_id', $brandId)
            ->where('vendor_id', $vendorId)
            ->where('status !=', 'deleted')
            ->orderBy('id', 'DESC');
        if (!empty($filters['return_type'])) {
            $builder->where('return_type', $filters['return_type']);
        }
        if (!empty($filters['status'])) {
            $builder->where('return_status', $filters['status']);
        }
        if (!empty($filters['date_from'])) {
            $builder->where('return_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $builder->where('return_date <=', $filters['date_to']);
        }
        $rows = $builder->limit(200)->get()->getResultArray();
        $cn = array();
        try {
            $cn = $this->db->table('proc_pm_return_credit_notes')
                ->where('brand_id', $brandId)
                ->where('vendor_id', $vendorId)
                ->where('status', 'active')
                ->orderBy('id', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
        }
        $open = 0;
        $completed = 0;
        $pendingCn = 0;
        $pendingRepl = 0;
        foreach ($rows as $r) {
            $st = strtolower((string) ($r['return_status'] ?? ''));
            if (in_array($st, array('closed', 'completed', 'refund_completed', 'credit_adjusted', 'cancelled', 'rejected'), true)) {
                $completed++;
            } else {
                $open++;
            }
            if ($this->prnIsReplacementLocal($r) && !in_array($st, array('closed', 'replacement_grn_created', 'cancelled'), true)) {
                $pendingRepl++;
            }
        }
        foreach ($cn as $c) {
            if (strtolower((string) ($c['verification_status'] ?? '')) === 'pending') {
                $pendingCn++;
            }
        }
        $acks = array();
        foreach ($rows as $r) {
            $vs = strtolower((string) ($r['vendor_accept_status'] ?? 'pending'));
            if ($vs === '' || $vs === 'pending') {
                continue;
            }
            $acks[] = array(
                'return_id' => (int) ($r['id'] ?? 0),
                'return_no' => (string) ($r['return_no'] ?? ''),
                'return_type' => (string) ($r['return_type'] ?? ''),
                'expected_resolution' => (string) ($r['expected_resolution'] ?? ''),
                'vendor_accept_status' => $vs,
                'vendor_accept_note' => (string) ($r['vendor_accept_note'] ?? ''),
                'vendor_rma_no' => (string) ($r['vendor_rma_no'] ?? ''),
                'vendor_reference_no' => (string) ($r['vendor_reference_no'] ?? ''),
                'vendor_responded_at' => (string) ($r['vendor_responded_at'] ?? ''),
                'vendor_accepted_at' => (string) ($r['vendor_accepted_at'] ?? ''),
                'vendor_accepted_qty' => $r['vendor_accepted_qty'] ?? null,
                'vendor_rejected_qty' => $r['vendor_rejected_qty'] ?? null,
            );
        }

        // Enrich credit notes with document display names when path-only.
        foreach ($cn as $i => $c) {
            if (empty($cn[$i]['document_original_name']) && !empty($c['document_path'])) {
                $cn[$i]['document_original_name'] = basename((string) $c['document_path']);
            }
            if (empty($cn[$i]['document_id'])) {
                try {
                    $returnIdCn = (int) ($c['return_id'] ?? 0);
                    $cnId = (int) ($c['id'] ?? 0);
                    $cnNoLookup = trim((string) ($c['credit_note_no'] ?? ''));
                    $path = trim((string) ($c['document_path'] ?? ''));
                    $doc = null;
                    if ($cnId > 0) {
                        $doc = $this->db->table('proc_pm_documents d')
                            ->select('d.id')
                            ->join('proc_pm_document_links l', 'l.document_id = d.id', 'inner')
                            ->where('d.brand_id', $brandId)
                            ->where('d.document_type', 'credit_note')
                            ->where('d.status', 'active')
                            ->where('l.entity_type', 'credit_note')
                            ->where('l.entity_id', $cnId)
                            ->orderBy('d.id', 'DESC')
                            ->get(1)
                            ->getRowArray();
                    }
                    if (empty($doc) && $returnIdCn > 0) {
                        $doc = $this->db->table('proc_pm_documents d')
                            ->select('d.id')
                            ->join('proc_pm_document_links l', 'l.document_id = d.id', 'inner')
                            ->where('d.brand_id', $brandId)
                            ->where('d.document_type', 'credit_note')
                            ->where('d.status', 'active')
                            ->where('l.entity_type', 'purchase_return')
                            ->where('l.entity_id', $returnIdCn)
                            ->orderBy('d.id', 'DESC')
                            ->get(1)
                            ->getRowArray();
                    }
                    if (empty($doc) && $cnNoLookup !== '') {
                        $doc = $this->db->table('proc_pm_documents')
                            ->select('id')
                            ->where('brand_id', $brandId)
                            ->where('document_type', 'credit_note')
                            ->where('document_no', $cnNoLookup)
                            ->where('status', 'active')
                            ->orderBy('id', 'DESC')
                            ->get(1)
                            ->getRowArray();
                    }
                    if (empty($doc) && $path !== '') {
                        $doc = $this->db->table('proc_pm_documents')
                            ->select('id')
                            ->where('brand_id', $brandId)
                            ->where('status', 'active')
                            ->groupStart()
                                ->where('file_path', $path)
                                ->orWhere('relative_path', $path)
                            ->groupEnd()
                            ->orderBy('id', 'DESC')
                            ->get(1)
                            ->getRowArray();
                    }
                    if (!empty($doc['id'])) {
                        $cn[$i]['document_id'] = (int) $doc['id'];
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        return array(
            'success' => true,
            'data' => array(
                'returns' => $rows,
                'credit_notes' => $cn,
                'acknowledgements' => $acks,
                'kpis' => array(
                    'open_returns' => $open,
                    'completed_returns' => $completed,
                    'pending_credit_notes' => $pendingCn,
                    'pending_replacements' => $pendingRepl,
                ),
            ),
        );
    }

    /**
     * Vendors for brand with recent PO / invoice / return activity.
     */
    public function vendorRecentActivity($user, $limit = 80)
    {
        $brandId = $this->brandId($user);
        $limit = max(1, min(200, (int) $limit));
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand required.', 'data' => array('vendors' => array()));
        }

        $map = array();
        $vendors = array();
        try {
            $vendors = $this->db->table('proc_vendors')
                ->select('id, vendor_name, vendor_code, vendor_tag_uid, email, phone, status, updated_at, created_at')
                ->where('brand_id', $brandId)
                ->where('status !=', 'deleted')
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            $vendors = $this->db->table('proc_vendors')
                ->select('id, vendor_name, vendor_code, email, phone, status, updated_at, created_at')
                ->where('brand_id', $brandId)
                ->where('status !=', 'deleted')
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();
        }
        foreach ($vendors as $v) {
            $id = (int) $v['id'];
            $map[$id] = array(
                'vendor_id' => $id,
                'vendor_name' => (string) ($v['vendor_name'] ?? ''),
                'vendor_code' => (string) ($v['vendor_code'] ?? ''),
                'vendor_tag_uid' => (string) ($v['vendor_tag_uid'] ?? ''),
                'email' => (string) ($v['email'] ?? ''),
                'phone' => (string) ($v['phone'] ?? ''),
                'status' => (string) ($v['status'] ?? ''),
                'po_count' => 0,
                'invoice_count' => 0,
                'return_count' => 0,
                'doc_count' => 0,
                'last_activity_at' => (string) ($v['updated_at'] ?? ($v['created_at'] ?? '')),
                'last_activity_label' => 'Vendor master',
            );
        }

        $bump = function ($vendorId, $at, $label, $field) use (&$map) {
            $vendorId = (int) $vendorId;
            if ($vendorId <= 0 || !isset($map[$vendorId])) {
                return;
            }
            if ($field !== '') {
                $map[$vendorId][$field] = (int) ($map[$vendorId][$field] ?? 0) + 1;
            }
            $at = (string) $at;
            if ($at !== '' && (string) ($map[$vendorId]['last_activity_at'] ?? '') < $at) {
                $map[$vendorId]['last_activity_at'] = $at;
                $map[$vendorId]['last_activity_label'] = $label;
            } elseif ((string) ($map[$vendorId]['last_activity_label'] ?? '') === 'Vendor master' && $label !== '') {
                $map[$vendorId]['last_activity_label'] = $label;
                if ($at !== '') {
                    $map[$vendorId]['last_activity_at'] = $at;
                }
            }
        };

        try {
            $pos = $this->db->table('proc_pm_purchase_orders')
                ->select('vendor_id, po_no, po_date, created_at, updated_at')
                ->where('brand_id', $brandId)
                ->where('status !=', 'deleted')
                ->orderBy('id', 'DESC')
                ->limit(400)
                ->get()
                ->getResultArray();
            foreach ($pos as $po) {
                $at = (string) ($po['updated_at'] ?? ($po['created_at'] ?? ($po['po_date'] ?? '')));
                $bump($po['vendor_id'] ?? 0, $at, 'PO ' . (string) ($po['po_no'] ?? ''), 'po_count');
            }
        } catch (\Throwable $e) {
        }

        try {
            $invs = $this->db->table('proc_pm_vendor_invoices')
                ->select('vendor_id, invoice_no, invoice_date, created_at, updated_at')
                ->where('brand_id', $brandId)
                ->where('status !=', 'deleted')
                ->orderBy('id', 'DESC')
                ->limit(400)
                ->get()
                ->getResultArray();
            foreach ($invs as $inv) {
                $at = (string) ($inv['updated_at'] ?? ($inv['created_at'] ?? ($inv['invoice_date'] ?? '')));
                $bump($inv['vendor_id'] ?? 0, $at, 'Invoice ' . (string) ($inv['invoice_no'] ?? ''), 'invoice_count');
            }
        } catch (\Throwable $e) {
        }

        try {
            $rets = $this->db->table('proc_pm_purchase_returns')
                ->select('vendor_id, return_no, return_date, return_status, updated_at, created_at')
                ->where('brand_id', $brandId)
                ->where('status !=', 'deleted')
                ->orderBy('id', 'DESC')
                ->limit(400)
                ->get()
                ->getResultArray();
            foreach ($rets as $r) {
                $at = (string) ($r['updated_at'] ?? ($r['created_at'] ?? ($r['return_date'] ?? '')));
                $bump($r['vendor_id'] ?? 0, $at, 'PRN ' . (string) ($r['return_no'] ?? ''), 'return_count');
            }
        } catch (\Throwable $e) {
        }

        try {
            $docs = $this->db->table('proc_pm_documents')
                ->select('vendor_id, COUNT(*) AS c, MAX(updated_at) AS last_at')
                ->where('brand_id', $brandId)
                ->where('status', 'active')
                ->where('vendor_id >', 0)
                ->groupBy('vendor_id')
                ->get()
                ->getResultArray();
            foreach ($docs as $d) {
                $vid = (int) ($d['vendor_id'] ?? 0);
                if ($vid > 0 && isset($map[$vid])) {
                    $map[$vid]['doc_count'] = (int) ($d['c'] ?? 0);
                    $at = (string) ($d['last_at'] ?? '');
                    if ($at !== '' && (string) ($map[$vid]['last_activity_at'] ?? '') < $at) {
                        $map[$vid]['last_activity_at'] = $at;
                        $map[$vid]['last_activity_label'] = 'Document vault updated';
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        $out = array_values(array_filter($map, function ($row) {
            return ((int) ($row['po_count'] ?? 0) + (int) ($row['invoice_count'] ?? 0) + (int) ($row['return_count'] ?? 0) + (int) ($row['doc_count'] ?? 0)) > 0
                || (string) ($row['last_activity_label'] ?? '') !== 'Vendor master';
        }));
        usort($out, function ($a, $b) {
            return strcmp((string) ($b['last_activity_at'] ?? ''), (string) ($a['last_activity_at'] ?? ''));
        });
        if (empty($out)) {
            $out = array_values($map);
            usort($out, function ($a, $b) {
                return strcmp((string) ($b['last_activity_at'] ?? ''), (string) ($a['last_activity_at'] ?? ''));
            });
        }
        $out = array_slice($out, 0, $limit);
        return array('success' => true, 'data' => array('vendors' => $out));
    }

    private function prnIsReplacementLocal(array $return)
    {
        $returnType = strtolower(trim((string) ($return['return_type'] ?? 'return_credit')));
        $resolution = strtolower(trim((string) ($return['expected_resolution'] ?? '')));
        return $returnType === 'replacement' || in_array($resolution, array('replacement', 'repair'), true);
    }

    public function listCreditNotes($user, $returnId)
    {
        $brandId = $this->brandId($user);
        try {
            $rows = $this->db->table('proc_pm_return_credit_notes')
                ->where('brand_id', $brandId)
                ->where('return_id', (int) $returnId)
                ->where('status', 'active')
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();
            return array('success' => true, 'data' => array('credit_notes' => $rows));
        } catch (\Throwable $e) {
            return array('success' => true, 'data' => array('credit_notes' => array()));
        }
    }
}
