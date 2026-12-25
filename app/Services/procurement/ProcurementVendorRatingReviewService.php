<?php

namespace App\Services\procurement;

use Config\Database;
use Config\Procurement_Database;

/**
 * Event-based vendor rating reviews.
 * Overdue / PRN reject never auto-apply deductions — only propose for review.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementVendorRatingReviewService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    public function __construct()
    {
        $this->db = Database::connect((new Procurement_Database())->procurement, false);
    }

    public function propose(array $input)
    {
        $brandId = (int) ($input['brand_id'] ?? 0);
        $vendorId = (int) ($input['vendor_id'] ?? 0);
        if ($brandId <= 0 || $vendorId <= 0) {
            return array('success' => false, 'message' => 'Brand and vendor required.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('proc_pm_vendor_rating_events')->insert(array(
            'brand_id' => $brandId,
            'vendor_id' => $vendorId,
            'rating_category' => (string) ($input['rating_category'] ?? 'delivery'),
            'event_status' => 'proposed',
            'previous_score' => isset($input['previous_score']) ? (float) $input['previous_score'] : null,
            'deduction' => isset($input['deduction']) ? (float) $input['deduction'] : 0,
            'updated_score' => null,
            'delay_days' => isset($input['delay_days']) ? (int) $input['delay_days'] : null,
            'delayed_qty' => isset($input['delayed_qty']) ? (float) $input['delayed_qty'] : null,
            'reason' => (string) ($input['reason'] ?? ''),
            'related_entity_type' => (string) ($input['related_entity_type'] ?? ''),
            'related_entity_id' => !empty($input['related_entity_id']) ? (int) $input['related_entity_id'] : null,
            'related_po_id' => !empty($input['related_po_id']) ? (int) $input['related_po_id'] : null,
            'rejection_classification' => isset($input['rejection_classification']) ? (string) $input['rejection_classification'] : null,
            'responsibility' => (string) ($input['responsibility'] ?? 'not_determined'),
            'evidence_document_id' => !empty($input['evidence_document_id']) ? (int) $input['evidence_document_id'] : null,
            'created_at' => $now,
        ));

        return array('success' => true, 'data' => array('event_id' => (int) $this->db->insertID(), 'event_status' => 'proposed'));
    }

    public function apply($brandId, $eventId, $userId, array $meta = array())
    {
        $brandId = (int) $brandId;
        $eventId = (int) $eventId;
        $event = $this->db->table('proc_pm_vendor_rating_events')
            ->where('id', $eventId)
            ->where('brand_id', $brandId)
            ->get(1)
            ->getRowArray();
        if (empty($event)) {
            return array('success' => false, 'message' => 'Rating event not found.');
        }
        if (!in_array((string) $event['event_status'], array('proposed', 'under_review'), true)) {
            return array('success' => false, 'message' => 'Event is not reviewable.');
        }
        if (($event['responsibility'] ?? '') !== 'vendor' && empty($meta['force'])) {
            return array('success' => false, 'message' => 'Only vendor-responsible events may be applied (or force with override).');
        }

        $vendor = $this->db->table('proc_vendors')
            ->where('id', (int) $event['vendor_id'])
            ->where('brand_id', $brandId)
            ->get(1)
            ->getRowArray();
        if (empty($vendor)) {
            // Some installs may not scope vendors by brand_id
            $vendor = $this->db->table('proc_vendors')->where('id', (int) $event['vendor_id'])->get(1)->getRowArray();
        }
        if (empty($vendor)) {
            return array('success' => false, 'message' => 'Vendor not found.');
        }

        $category = (string) ($event['rating_category'] ?? 'delivery');
        $field = $category === 'quality' ? 'quality_rating' : ($category === 'price' ? 'price_rating' : 'delivery_rating');
        $previous = isset($event['previous_score']) ? (float) $event['previous_score'] : (float) ($vendor[$field] ?? 0);
        $deduction = (float) ($event['deduction'] ?? 0);
        // Bound score 0..5
        $updated = max(0, min(5, $previous - $deduction));

        $this->db->table('proc_vendors')->where('id', (int) $vendor['id'])->update(array(
            $field => $updated,
            'overall_rating' => $this->recalcOverall($vendor, $field, $updated),
        ));

        $this->db->table('proc_pm_vendor_rating_events')->where('id', $eventId)->update(array(
            'event_status' => 'applied',
            'previous_score' => $previous,
            'updated_score' => $updated,
            'reviewed_by' => (int) $userId,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'review_remarks' => (string) ($meta['remarks'] ?? ''),
            'override_status' => !empty($meta['force']) ? 'forced' : null,
            'override_reason' => !empty($meta['force']) ? (string) ($meta['override_reason'] ?? '') : null,
        ));

        return array('success' => true, 'message' => 'Rating applied.', 'data' => array('previous_score' => $previous, 'updated_score' => $updated));
    }

    public function reject($brandId, $eventId, $userId, $remarks = '')
    {
        $this->db->table('proc_pm_vendor_rating_events')
            ->where('id', (int) $eventId)
            ->where('brand_id', (int) $brandId)
            ->whereIn('event_status', array('proposed', 'under_review'))
            ->update(array(
                'event_status' => 'rejected',
                'reviewed_by' => (int) $userId,
                'reviewed_at' => date('Y-m-d H:i:s'),
                'review_remarks' => (string) $remarks,
            ));
        return array('success' => true, 'message' => 'Rating proposal rejected.');
    }

    public function reverse($brandId, $eventId, $userId, $remarks = '')
    {
        $event = $this->db->table('proc_pm_vendor_rating_events')
            ->where('id', (int) $eventId)
            ->where('brand_id', (int) $brandId)
            ->get(1)
            ->getRowArray();
        if (empty($event) || ($event['event_status'] ?? '') !== 'applied') {
            return array('success' => false, 'message' => 'Only applied events can be reversed.');
        }

        $category = (string) ($event['rating_category'] ?? 'delivery');
        $field = $category === 'quality' ? 'quality_rating' : ($category === 'price' ? 'price_rating' : 'delivery_rating');
        $vendor = $this->db->table('proc_vendors')->where('id', (int) $event['vendor_id'])->get(1)->getRowArray();
        if (!empty($vendor) && isset($event['previous_score'])) {
            $this->db->table('proc_vendors')->where('id', (int) $vendor['id'])->update(array(
                $field => (float) $event['previous_score'],
                'overall_rating' => $this->recalcOverall($vendor, $field, (float) $event['previous_score']),
            ));
        }

        $this->db->table('proc_pm_vendor_rating_events')->where('id', (int) $eventId)->update(array(
            'event_status' => 'reversed',
            'reversed_by' => (int) $userId,
            'reversed_at' => date('Y-m-d H:i:s'),
            'review_remarks' => trim((string) ($event['review_remarks'] ?? '') . ' | reverse: ' . $remarks),
        ));

        return array('success' => true, 'message' => 'Rating change reversed.');
    }

    public function listEvents($brandId, array $filters = array())
    {
        $q = $this->db->table('proc_pm_vendor_rating_events')->where('brand_id', (int) $brandId);
        if (!empty($filters['vendor_id'])) {
            $q->where('vendor_id', (int) $filters['vendor_id']);
        }
        if (!empty($filters['event_status'])) {
            $q->where('event_status', (string) $filters['event_status']);
        }
        return $q->orderBy('id', 'DESC')->get(200)->getResultArray();
    }

    private function recalcOverall(array $vendor, $changedField, $changedValue)
    {
        $q = (float) ($changedField === 'quality_rating' ? $changedValue : ($vendor['quality_rating'] ?? 0));
        $d = (float) ($changedField === 'delivery_rating' ? $changedValue : ($vendor['delivery_rating'] ?? 0));
        $p = (float) ($changedField === 'price_rating' ? $changedValue : ($vendor['price_rating'] ?? 0));
        return round(($q + $d + $p) / 3, 2);
    }
}
