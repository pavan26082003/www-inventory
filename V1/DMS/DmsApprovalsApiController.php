<?php
namespace APIs\V1\dms;

class DmsApprovalsApiController extends DmsBaseApiController
{
    private function model() { return new \App\Models\Dms\ApprovalsEsignModel(); }

    public function queue()
    {
        if ($denied = $this->guardPage('approvals')) { return $denied; }
        $data = (new \App\Models\Dms\DmsWorkflowModel())->getPageData('approvals', $this->actorFilters());
        return $this->ok(array(
            'items' => (array) ($data['approvals'] ?? array()),
            'esign_requests' => (array) ($data['esign_requests'] ?? array()),
            'stats' => (array) ($data['stats'] ?? array()),
        ));
    }

    public function details($id)
    {
        if ($denied = $this->guardPage('approvals')) { return $denied; }
        $details = $this->model()->getApprovalDetails((int) $id);
        $documentId = (int) ($details['document_id'] ?? ($details['approval']['document_id'] ?? 0));
        if ($documentId <= 0) { return $this->fail('Approval not found.', 404); }
        if ($denied = $this->guardDocument($documentId, 'view', 'api_approval_details')) { return $denied; }
        return $this->ok($details);
    }

    public function action()
    {
        if ($denied = $this->guardPermission('dms.approvals.approve', 'api_approval_action')) { return $denied; }
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $payload = is_array($payload) ? $payload : array();
        $documentId = (int) ($payload['document_id'] ?? 0);
        if ($documentId <= 0 && !empty($payload['approval_id'])) {
            $details = $this->model()->getApprovalDetails((int) $payload['approval_id']);
            $documentId = (int) ($details['document_id'] ?? ($details['approval']['document_id'] ?? 0));
        }
        if ($documentId <= 0) { return $this->fail('Document is required.', 422); }
        if ($denied = $this->guardDocument($documentId, 'view', 'api_approval_action')) { return $denied; }
        $result = $this->model()->saveApprovalAction($payload);
        return empty($result['success']) ? $this->fail($result['message'] ?? 'Action failed') : $this->ok($result);
    }
}
