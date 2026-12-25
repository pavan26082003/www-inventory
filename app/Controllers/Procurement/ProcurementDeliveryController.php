<?php

namespace App\Controllers\Procurement;

use App\Services\procurement\ProcurementBrandCapabilityResolver;
use App\Services\procurement\ProcurementDeliveryMonitorService;
use App\Services\procurement\ProcurementDeliveryReminderService;
use App\Services\procurement\ProcurementVendorRatingReviewService;

/**
 * Delayed delivery monitoring admin APIs.
 * Gated by wf_delayed_delivery_enabled.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementDeliveryController extends ProcurementBaseController
{
    private function guard()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        $caps = new ProcurementBrandCapabilityResolver();
        if (!$caps->isWorkflowEnabled($brandId, 'wf_delayed_delivery_enabled')) {
            return $this->jsonResult(array('success' => false, 'message' => 'Delayed delivery workflow is disabled for this brand.'));
        }
        return null;
    }

    public function listCases()
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        $brandId = (int) $this->procurementUser['brand_id'];
        $monitor = new ProcurementDeliveryMonitorService();
        $rows = $monitor->listCases($brandId, array(
            'status' => $this->requestString('status'),
            'needs_review' => (int) $this->request->getGet('needs_review'),
        ));
        return $this->jsonResult(array('success' => true, 'data' => $rows));
    }

    public function detail($caseId = 0)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        $monitor = new ProcurementDeliveryMonitorService();
        $row = $monitor->getCaseDetail((int) $this->procurementUser['brand_id'], (int) $caseId);
        if (empty($row)) {
            return $this->jsonResult(array('success' => false, 'message' => 'Case not found.'));
        }
        return $this->jsonResult(array('success' => true, 'data' => $row));
    }

    public function decideRevision($revisionId = 0)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        $decision = strtolower(trim((string) $this->request->getPost('decision')));
        $monitor = new ProcurementDeliveryMonitorService();
        $result = $monitor->decideRevision(
            (int) $this->procurementUser['brand_id'],
            (int) $revisionId,
            $decision === 'approve' ? 'approve' : 'reject',
            array(
                'user_id' => (int) ($this->procurementUser['id'] ?? 0),
                'remarks' => (string) $this->request->getPost('remarks'),
            )
        );
        return $this->jsonResult($result);
    }

    public function clearBackfillReview($caseId = 0)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        $monitor = new ProcurementDeliveryMonitorService();
        $result = $monitor->clearBackfillReview(
            (int) $this->procurementUser['brand_id'],
            (int) $caseId,
            (int) ($this->procurementUser['id'] ?? 0)
        );
        return $this->jsonResult($result);
    }

    public function proposeRating($caseId = 0)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        $monitor = new ProcurementDeliveryMonitorService();
        $case = $monitor->getCaseDetail((int) $this->procurementUser['brand_id'], (int) $caseId);
        if (empty($case)) {
            return $this->jsonResult(array('success' => false, 'message' => 'Case not found.'));
        }

        $responsibility = trim((string) $this->request->getPost('responsibility'));
        if ($responsibility === '') {
            $responsibility = 'not_determined';
        }

        $rating = new ProcurementVendorRatingReviewService();
        $result = $rating->propose(array(
            'brand_id' => (int) $this->procurementUser['brand_id'],
            'vendor_id' => (int) ($case['vendor_id'] ?? 0),
            'rating_category' => 'delivery',
            'deduction' => (float) $this->request->getPost('deduction'),
            'delay_days' => (int) $this->request->getPost('delay_days'),
            'delayed_qty' => (float) $this->request->getPost('delayed_qty'),
            'reason' => (string) $this->request->getPost('reason'),
            'related_entity_type' => 'po_delivery_case',
            'related_entity_id' => (int) $caseId,
            'related_po_id' => (int) ($case['po_id'] ?? 0),
            'responsibility' => $responsibility,
        ));
        return $this->jsonResult($result);
    }

    public function applyRating($eventId = 0)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        $rating = new ProcurementVendorRatingReviewService();
        return $this->jsonResult($rating->apply(
            (int) $this->procurementUser['brand_id'],
            (int) $eventId,
            (int) ($this->procurementUser['id'] ?? 0),
            array(
                'remarks' => (string) $this->request->getPost('remarks'),
                'force' => (int) $this->request->getPost('force') === 1,
                'override_reason' => (string) $this->request->getPost('override_reason'),
            )
        ));
    }

    public function runReminders()
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        $svc = new ProcurementDeliveryReminderService();
        return $this->jsonResult($svc->processBrand((int) $this->procurementUser['brand_id']));
    }
}
