<?php

namespace App\Services\procurement;

use Config\Database;
use Config\Procurement_Database;

/**
 * Delayed delivery monitoring for accepted Purchase Orders.
 * Feature-flagged: wf_delayed_delivery_enabled.
 * Never auto-applies vendor rating deductions.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementDeliveryMonitorService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    /** @var ProcurementBrandCapabilityResolver */
    private $caps;

    public function __construct()
    {
        $this->db = Database::connect((new Procurement_Database())->procurement, false);
        $this->caps = new ProcurementBrandCapabilityResolver();
    }

    public function isEnabled($brandId)
    {
        return $this->caps->isWorkflowEnabled((int) $brandId, 'wf_delayed_delivery_enabled');
    }

    /**
     * Open or heal a delivery case after vendor accepts a PO.
     * Safe to call when flag is OFF (no-op).
     *
     * @param int $poId
     * @param array $options vendor_confirmed_date, confirmed_by, backfill, suppress_emails
     */
    public function openCaseForPo($poId, array $options = array())
    {
        $poId = (int) $poId;
        $po = $this->loadPo($poId);
        if (empty($po)) {
            return array('success' => false, 'message' => 'PO not found.');
        }

        $brandId = (int) ($po['brand_id'] ?? 0);
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand missing on PO.');
        }
        if (!$this->isEnabled($brandId) && empty($options['force'])) {
            return array('success' => true, 'skipped' => true, 'message' => 'Delayed delivery workflow disabled.');
        }

        $existing = $this->db->table('proc_pm_po_delivery_cases')
            ->where('brand_id', $brandId)
            ->where('po_id', $poId)
            ->get(1)
            ->getRowArray();

        $dates = $this->resolveDeliveryDates($po, $options);
        $now = date('Y-m-d H:i:s');

        if (!empty($existing)) {
            // Never overwrite original_delivery_date. May set vendor_confirmed / current if empty.
            $upd = array('updated_at' => $now);
            if (empty($existing['vendor_confirmed_date']) && !empty($dates['vendor_confirmed_date'])) {
                $upd['vendor_confirmed_date'] = $dates['vendor_confirmed_date'];
            }
            if (empty($existing['current_delivery_date']) && !empty($dates['current_delivery_date'])) {
                $upd['current_delivery_date'] = $dates['current_delivery_date'];
            }
            $this->db->table('proc_pm_po_delivery_cases')->where('id', (int) $existing['id'])->update($upd);
            $caseId = (int) $existing['id'];
            $this->syncItemStatus($brandId, $caseId, $poId);
            $this->reevaluateCase($caseId, array('from_open' => true));
            return array('success' => true, 'data' => array('case_id' => $caseId, 'created' => false));
        }

        $isBackfill = !empty($options['backfill']);
        $caseStatus = 'scheduled';
        $needsReview = 0;
        $backfillReview = 0;
        if ($isBackfill && !empty($dates['current_delivery_date']) && $dates['current_delivery_date'] < date('Y-m-d')) {
            $caseStatus = 'backfill_review_pending';
            $needsReview = 1;
            $backfillReview = 1;
        }

        $this->db->table('proc_pm_po_delivery_cases')->insert(array(
            'brand_id' => $brandId,
            'po_id' => $poId,
            'vendor_id' => !empty($po['vendor_id']) ? (int) $po['vendor_id'] : null,
            'case_status' => $caseStatus,
            'original_delivery_date' => $dates['original_delivery_date'],
            'current_delivery_date' => $dates['current_delivery_date'],
            'approved_revised_date' => null,
            'vendor_confirmed_date' => $dates['vendor_confirmed_date'],
            'date_source' => $dates['date_source'],
            'is_on_hold' => 0,
            'needs_procurement_review' => $needsReview,
            'backfill_review_pending' => $backfillReview,
            'closed_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $caseId = (int) $this->db->insertID();
        if ($caseId <= 0) {
            return array('success' => false, 'message' => 'Unable to create delivery case.');
        }

        $this->syncItemStatus($brandId, $caseId, $poId);
        if (!$isBackfill) {
            $this->reevaluateCase($caseId, array('from_open' => true));
        }

        $this->addPoActivity($po, 'delivery_case_opened', 'Delivery monitoring started', array(
            'case_id' => $caseId,
            'original_delivery_date' => $dates['original_delivery_date'],
            'current_delivery_date' => $dates['current_delivery_date'],
            'date_source' => $dates['date_source'],
        ));

        return array('success' => true, 'data' => array('case_id' => $caseId, 'created' => true, 'backfill_review' => (bool) $backfillReview));
    }

    /**
     * Priority: vendor confirmed → PO expected_delivery_date → quotation delivery date.
     */
    public function resolveDeliveryDates(array $po, array $options = array())
    {
        $vendorConfirmed = $this->normalizeDate($options['vendor_confirmed_date'] ?? null);
        $poExpected = $this->normalizeDate($po['expected_delivery_date'] ?? null);
        $quoteDate = $this->quotationDeliveryDate($po);

        $source = 'none';
        $current = null;
        if ($vendorConfirmed) {
            $current = $vendorConfirmed;
            $source = 'vendor_confirmed';
        } elseif ($poExpected) {
            $current = $poExpected;
            $source = 'po_expected';
        } elseif ($quoteDate) {
            $current = $quoteDate;
            $source = 'quotation';
        }

        return array(
            'vendor_confirmed_date' => $vendorConfirmed,
            'original_delivery_date' => $current,
            'current_delivery_date' => $current,
            'date_source' => $source,
        );
    }

    public function syncItemStatus($brandId, $caseId, $poId)
    {
        $brandId = (int) $brandId;
        $caseId = (int) $caseId;
        $poId = (int) $poId;

        $items = $this->db->table('proc_pm_purchase_order_items')
            ->where('po_id', $poId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();

        $receivedMap = $this->receivedQtyByPoItem($brandId, $poId);
        $now = date('Y-m-d H:i:s');
        $case = $this->db->table('proc_pm_po_delivery_cases')->where('id', $caseId)->get(1)->getRowArray();
        $due = $this->normalizeDate($case['current_delivery_date'] ?? ($case['approved_revised_date'] ?? null));
        $today = date('Y-m-d');

        foreach ($items as $item) {
            $itemId = (int) ($item['id'] ?? 0);
            if ($itemId <= 0) {
                continue;
            }
            $ordered = (float) ($item['ordered_qty'] ?? ($item['qty'] ?? 0));
            $received = (float) ($receivedMap[$itemId]['received_qty'] ?? 0);
            // Until inspection fields exist on GRN: treat received as accepted.
            $accepted = $received;
            $rejected = 0.0;
            $cancelled = 0.0;
            $waived = 0.0;
            $pending = max(0, $ordered - $accepted - $cancelled - $waived);
            $delayed = 0.0;
            $delayedDays = 0;
            if ($due && $today > $due && $pending > 0) {
                $delayed = $pending;
                $delayedDays = (int) floor((strtotime($today) - strtotime($due)) / 86400);
            }

            $payload = array(
                'brand_id' => $brandId,
                'delivery_case_id' => $caseId,
                'po_id' => $poId,
                'po_item_id' => $itemId,
                'ordered_qty' => $ordered,
                'received_qty' => $received,
                'accepted_qty' => $accepted,
                'rejected_qty' => $rejected,
                'cancelled_qty' => $cancelled,
                'waived_qty' => $waived,
                'pending_qty' => $pending,
                'delayed_qty' => $delayed,
                'last_grn_date' => $receivedMap[$itemId]['last_grn_date'] ?? null,
                'delayed_days' => $delayedDays,
                'updated_at' => $now,
            );

            $existing = $this->db->table('proc_pm_po_delivery_item_status')
                ->where('brand_id', $brandId)
                ->where('po_item_id', $itemId)
                ->get(1)
                ->getRowArray();
            if ($existing) {
                $this->db->table('proc_pm_po_delivery_item_status')->where('id', (int) $existing['id'])->update($payload);
            } else {
                $this->db->table('proc_pm_po_delivery_item_status')->insert($payload);
            }
        }
    }

    public function reevaluateCase($caseId, array $options = array())
    {
        $caseId = (int) $caseId;
        $case = $this->db->table('proc_pm_po_delivery_cases')->where('id', $caseId)->get(1)->getRowArray();
        if (empty($case)) {
            return array('success' => false, 'message' => 'Case not found.');
        }

        // Do not auto-transition backfill review cases.
        if ((int) ($case['backfill_review_pending'] ?? 0) === 1 && empty($options['clear_backfill_review'])) {
            return array('success' => true, 'data' => array('case_status' => $case['case_status'], 'skipped' => 'backfill_review'));
        }

        $brandId = (int) $case['brand_id'];
        $poId = (int) $case['po_id'];
        $this->syncItemStatus($brandId, $caseId, $poId);

        $po = $this->loadPo($poId);
        $poStatus = strtolower((string) ($po['po_status'] ?? ''));
        if (in_array($poStatus, array('cancelled', 'vendor_rejected'), true)) {
            return $this->setCaseStatus($caseId, 'po_cancelled', array('closed' => true));
        }
        if ((int) ($case['is_on_hold'] ?? 0) === 1) {
            return array('success' => true, 'data' => array('case_status' => 'on_hold'));
        }

        $totals = $this->db->table('proc_pm_po_delivery_item_status')
            ->selectSum('ordered_qty', 'ordered_qty')
            ->selectSum('accepted_qty', 'accepted_qty')
            ->selectSum('pending_qty', 'pending_qty')
            ->selectSum('delayed_qty', 'delayed_qty')
            ->where('delivery_case_id', $caseId)
            ->get()
            ->getRowArray();

        $pending = (float) ($totals['pending_qty'] ?? 0);
        $ordered = (float) ($totals['ordered_qty'] ?? 0);
        $accepted = (float) ($totals['accepted_qty'] ?? 0);

        if ($ordered > 0 && $pending <= 0.0001) {
            return $this->setCaseStatus($caseId, 'delivery_completed', array('closed' => true, 'next' => 'delay_closed'));
        }

        $due = $this->effectiveDueDate($case);
        $today = date('Y-m-d');
        $status = (string) $case['case_status'];

        if ($due) {
            if ($today < $due) {
                if (!in_array($status, array('vendor_response_received', 'revised_date_requested', 'revised_date_approved', 'dispatch_confirmed', 'escalated', 'partially_received'), true)) {
                    $status = ($accepted > 0 && $pending > 0) ? 'partially_received' : 'scheduled';
                }
            } elseif ($today === $due) {
                $status = ($accepted > 0 && $pending > 0) ? 'partially_received' : 'due_today';
            } else {
                if ($pending > 0) {
                    $status = in_array($status, array('escalated', 'vendor_response_received', 'revised_date_requested'), true)
                        ? $status
                        : 'overdue';
                }
            }
        }

        if ($accepted > 0 && $pending > 0 && !in_array($status, array('overdue', 'escalated', 'vendor_response_received', 'revised_date_requested'), true)) {
            $status = 'partially_received';
        }

        return $this->setCaseStatus($caseId, $status);
    }

    public function effectiveDueDate(array $case)
    {
        if (!empty($case['approved_revised_date'])) {
            return $this->normalizeDate($case['approved_revised_date']);
        }
        return $this->normalizeDate($case['current_delivery_date'] ?? null);
    }

    public function recordVendorResponse($brandId, $caseId, array $input, array $meta = array())
    {
        $brandId = (int) $brandId;
        $caseId = (int) $caseId;
        if (!$this->isEnabled($brandId)) {
            return array('success' => false, 'message' => 'Delayed delivery workflow disabled for this brand.');
        }

        $case = $this->db->table('proc_pm_po_delivery_cases')
            ->where('id', $caseId)
            ->where('brand_id', $brandId)
            ->get(1)
            ->getRowArray();
        if (empty($case)) {
            return array('success' => false, 'message' => 'Delivery case not found.');
        }

        $type = trim((string) ($input['response_type'] ?? ''));
        $allowed = array(
            'goods_dispatched', 'partial_dispatched', 'request_revised_date', 'material_unavailable',
            'unable_to_fulfil', 'delivery_completed', 'transport_delay', 'other',
        );
        if (!in_array($type, $allowed, true)) {
            return array('success' => false, 'message' => 'Invalid vendor response type.');
        }

        $requestedRevised = $this->normalizeDate($input['requested_revised_date'] ?? null);
        if ($type === 'request_revised_date' && !$requestedRevised) {
            return array('success' => false, 'message' => 'Revised delivery date is required.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('proc_pm_po_delivery_vendor_responses')->insert(array(
            'brand_id' => $brandId,
            'delivery_case_id' => $caseId,
            'po_id' => (int) $case['po_id'],
            'response_type' => $type,
            'response_date' => $now,
            'dispatch_date' => $this->normalizeDate($input['dispatch_date'] ?? null),
            'dispatch_qty' => isset($input['dispatch_qty']) ? (float) $input['dispatch_qty'] : null,
            'delivery_challan_no' => trim((string) ($input['delivery_challan_no'] ?? '')) ?: null,
            'tracking_number' => trim((string) ($input['tracking_number'] ?? '')) ?: null,
            'transporter' => trim((string) ($input['transporter'] ?? '')) ?: null,
            'requested_revised_date' => $requestedRevised,
            'delay_reason' => trim((string) ($input['delay_reason'] ?? '')) ?: null,
            'vendor_remarks' => trim((string) ($input['vendor_remarks'] ?? '')) ?: null,
            'document_id' => !empty($input['document_id']) ? (int) $input['document_id'] : null,
            'recorded_source' => (string) ($meta['recorded_source'] ?? 'vendor_portal'),
            'recorded_by_user_id' => !empty($meta['user_id']) ? (int) $meta['user_id'] : null,
            'created_at' => $now,
        ));

        $newStatus = 'vendor_response_received';
        if ($type === 'request_revised_date') {
            $newStatus = 'revised_date_requested';
            $this->db->table('proc_pm_po_delivery_revisions')->insert(array(
                'brand_id' => $brandId,
                'delivery_case_id' => $caseId,
                'po_id' => (int) $case['po_id'],
                'original_delivery_date' => $case['original_delivery_date'],
                'requested_revised_date' => $requestedRevised,
                'approved_revised_date' => null,
                'revision_reason' => trim((string) ($input['delay_reason'] ?? ($input['vendor_remarks'] ?? ''))),
                'requested_by' => 'vendor',
                'requested_by_user_id' => null,
                'requested_at' => $now,
                'decision_status' => 'pending',
                'created_at' => $now,
            ));
        } elseif ($type === 'goods_dispatched' || $type === 'partial_dispatched') {
            $newStatus = 'dispatch_confirmed';
        } elseif ($type === 'delivery_completed') {
            $newStatus = 'vendor_response_received';
        }

        $this->setCaseStatus($caseId, $newStatus);
        return array('success' => true, 'message' => 'Vendor response recorded.');
    }

    public function decideRevision($brandId, $revisionId, $decision, array $meta = array())
    {
        $brandId = (int) $brandId;
        $revisionId = (int) $revisionId;
        $decision = $decision === 'approve' ? 'approved' : 'rejected';

        $rev = $this->db->table('proc_pm_po_delivery_revisions')
            ->where('id', $revisionId)
            ->where('brand_id', $brandId)
            ->get(1)
            ->getRowArray();
        if (empty($rev)) {
            return array('success' => false, 'message' => 'Revision not found.');
        }
        if (($rev['decision_status'] ?? '') !== 'pending') {
            return array('success' => false, 'message' => 'Revision already decided.');
        }

        $now = date('Y-m-d H:i:s');
        $upd = array(
            'decision_status' => $decision,
            'decided_by' => !empty($meta['user_id']) ? (int) $meta['user_id'] : null,
            'decided_at' => $now,
            'procurement_remarks' => trim((string) ($meta['remarks'] ?? '')),
        );
        if ($decision === 'approved') {
            $upd['approved_revised_date'] = $rev['requested_revised_date'];
        }
        $this->db->table('proc_pm_po_delivery_revisions')->where('id', $revisionId)->update($upd);

        $caseUpd = array(
            'updated_at' => $now,
            'case_status' => $decision === 'approved' ? 'revised_date_approved' : 'revised_date_rejected',
        );
        if ($decision === 'approved') {
            // Keep original_delivery_date forever; only current/approved change.
            $caseUpd['approved_revised_date'] = $rev['requested_revised_date'];
            $caseUpd['current_delivery_date'] = $rev['requested_revised_date'];
        }
        $this->db->table('proc_pm_po_delivery_cases')->where('id', (int) $rev['delivery_case_id'])->update($caseUpd);
        $this->reevaluateCase((int) $rev['delivery_case_id']);

        return array('success' => true, 'message' => 'Revision ' . $decision . '.');
    }

    public function listCases($brandId, array $filters = array())
    {
        $brandId = (int) $brandId;
        $builder = $this->db->table('proc_pm_po_delivery_cases c')
            ->select('c.*, po.po_no, po.po_status, po.vendor_accept_status, v.vendor_name')
            ->join('proc_pm_purchase_orders po', 'po.id = c.po_id', 'left')
            ->join('proc_vendors v', 'v.id = c.vendor_id', 'left')
            ->where('c.brand_id', $brandId);

        if (!empty($filters['status'])) {
            $builder->where('c.case_status', (string) $filters['status']);
        }
        if (!empty($filters['needs_review'])) {
            $builder->groupStart()
                ->where('c.needs_procurement_review', 1)
                ->orWhere('c.backfill_review_pending', 1)
                ->groupEnd();
        }

        return $builder->orderBy('c.id', 'DESC')->get(200)->getResultArray();
    }

    public function getCaseDetail($brandId, $caseId)
    {
        $brandId = (int) $brandId;
        $caseId = (int) $caseId;
        $case = $this->db->table('proc_pm_po_delivery_cases c')
            ->select('c.*, po.po_no, po.po_status, v.vendor_name')
            ->join('proc_pm_purchase_orders po', 'po.id = c.po_id', 'left')
            ->join('proc_vendors v', 'v.id = c.vendor_id', 'left')
            ->where('c.brand_id', $brandId)
            ->where('c.id', $caseId)
            ->get(1)
            ->getRowArray();
        if (empty($case)) {
            return null;
        }
        $case['items'] = $this->db->table('proc_pm_po_delivery_item_status')->where('delivery_case_id', $caseId)->get()->getResultArray();
        $case['responses'] = $this->db->table('proc_pm_po_delivery_vendor_responses')->where('delivery_case_id', $caseId)->orderBy('id', 'DESC')->get()->getResultArray();
        $case['revisions'] = $this->db->table('proc_pm_po_delivery_revisions')->where('delivery_case_id', $caseId)->orderBy('id', 'DESC')->get()->getResultArray();
        return $case;
    }

    public function clearBackfillReview($brandId, $caseId, $userId = 0)
    {
        $brandId = (int) $brandId;
        $caseId = (int) $caseId;
        $this->db->table('proc_pm_po_delivery_cases')
            ->where('brand_id', $brandId)
            ->where('id', $caseId)
            ->update(array(
                'backfill_review_pending' => 0,
                'needs_procurement_review' => 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        return $this->reevaluateCase($caseId, array('clear_backfill_review' => true));
    }

    public function findCaseByPoToken($token)
    {
        $token = trim((string) $token);
        if ($token === '') {
            return null;
        }
        $po = $this->db->table('proc_pm_purchase_orders')
            ->where('vendor_accept_token', $token)
            ->get(1)
            ->getRowArray();
        if (empty($po) || strtolower((string) ($po['vendor_accept_status'] ?? '')) !== 'accepted') {
            return null;
        }
        return $this->db->table('proc_pm_po_delivery_cases')
            ->where('brand_id', (int) $po['brand_id'])
            ->where('po_id', (int) $po['id'])
            ->get(1)
            ->getRowArray();
    }

    private function setCaseStatus($caseId, $status, array $options = array())
    {
        $now = date('Y-m-d H:i:s');
        $upd = array('case_status' => $status, 'updated_at' => $now);
        if (!empty($options['closed']) || $status === 'delay_closed' || $status === 'delivery_completed' || $status === 'po_cancelled') {
            if ($status === 'delivery_completed' && !empty($options['next'])) {
                $upd['case_status'] = 'delay_closed';
            }
            $upd['closed_at'] = $now;
        }
        $this->db->table('proc_pm_po_delivery_cases')->where('id', (int) $caseId)->update($upd);
        return array('success' => true, 'data' => array('case_status' => $upd['case_status']));
    }

    private function receivedQtyByPoItem($brandId, $poId)
    {
        $map = array();
        try {
            $rows = $this->db->table('proc_pm_goods_receipt_items')
                ->select('po_item_id, SUM(received_qty) AS received_qty, MAX(created_at) AS last_at')
                ->where('brand_id', (int) $brandId)
                ->where('po_id', (int) $poId)
                ->groupBy('po_item_id')
                ->get()
                ->getResultArray();
            foreach ($rows as $r) {
                $id = (int) ($r['po_item_id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $map[$id] = array(
                    'received_qty' => (float) ($r['received_qty'] ?? 0),
                    'last_grn_date' => !empty($r['last_at']) ? substr((string) $r['last_at'], 0, 10) : null,
                );
            }
        } catch (\Throwable $e) {
        }

        // Fallback: header-only GRN without line items — allocate proportionally later; for now leave zeros.
        return $map;
    }

    private function quotationDeliveryDate(array $po)
    {
        $quotationId = (int) ($po['quotation_id'] ?? 0);
        if ($quotationId <= 0) {
            return null;
        }
        try {
            $q = $this->db->table('proc_pm_quotations')
                ->select('delivery_days, created_at, submitted_at')
                ->where('id', $quotationId)
                ->get(1)
                ->getRowArray();
            if (empty($q)) {
                return null;
            }
            $days = (int) ($q['delivery_days'] ?? 0);
            if ($days <= 0) {
                return null;
            }
            $base = $this->normalizeDate($q['submitted_at'] ?? ($q['created_at'] ?? null));
            if (!$base) {
                $base = $this->normalizeDate($po['po_date'] ?? null) ?: date('Y-m-d');
            }
            return date('Y-m-d', strtotime($base . ' +' . $days . ' days'));
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function loadPo($poId)
    {
        try {
            return $this->db->table('proc_pm_purchase_orders')->where('id', (int) $poId)->get(1)->getRowArray();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function normalizeDate($value)
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
            return null;
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return null;
        }
        return date('Y-m-d', $ts);
    }

    private function addPoActivity(array $po, $key, $title, array $payload = array())
    {
        try {
            $sourcingId = (int) ($po['sourcing_request_id'] ?? 0);
            if ($sourcingId <= 0) {
                return;
            }
            $this->db->table('proc_pm_activity_logs')->insert(array(
                'sourcing_request_id' => $sourcingId,
                'event_key' => $key,
                'event_title' => $title,
                'event_note' => '',
                'payload_json' => json_encode($payload),
                'created_by_user_id' => null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
        }
    }
}
