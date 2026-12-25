<?php

namespace App\Controllers\Dms;

use App\Models\Dms\ApprovalsEsignModel;

/**
 * DMS Approvals & E-Sign page controller.
 *
 * All queue reads are scoped to documents visible to the authenticated ERP user.
 * Mutating actions are additionally protected by the global DMS permission and
 * document ownership/share/assignment checks in DmsBaseController.
 *
 * PHP 7.4.33 compatible.
 */
class ApprovalsEsignController extends DmsBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        $denied = $this->requireDmsPageAccess('approvals');
        if ($denied !== null) {
            return $denied;
        }

        return $this->renderPagePartial('dms/pages/approvals_esign');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPageAccess('approvals');
            if ($denied !== null) {
                return $denied;
            }

            $model = new ApprovalsEsignModel();
            $documentId = (int) $this->request->getGet('document_id');
            if ($documentId > 0) {
                $denied = $this->requireDocumentPermission($documentId, 'view', 'approval_details');
                if ($denied !== null) {
                    return $denied;
                }
            }

            $approvalQueue = $this->scopeQueuePayload($model->getApprovalQueue());
            $signatureQueue = $this->scopeQueuePayload($model->getSignatureQueue());
            $approved = $this->scopeQueuePayload($model->getApprovedDocuments());
            $signed = $this->scopeQueuePayload($model->getSignedDocuments());
            $locked = $this->scopeQueuePayload($model->getLockedDocuments());
            $rejected = $this->scopeQueuePayload($model->getRejectedDeclined());

            $payload = array(
                'stats' => $this->buildScopedStats($approvalQueue, $signatureQueue, $approved, $signed, $rejected),
                'approval_queue' => $approvalQueue,
                'signature_queue' => $signatureQueue,
                'approved' => $approved,
                'signed' => $signed,
                'locked' => $locked,
                'rejected' => $rejected,
            );

            if ($documentId > 0) {
                $payload['details'] = $model->getApprovalDetails($documentId);
            }

            return $this->jsonSuccess($payload);
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function queue()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPageAccess('approvals');
            if ($denied !== null) {
                return $denied;
            }

            $model = new ApprovalsEsignModel();
            $tab = strtolower(trim((string) $this->request->getGet('tab')));
            $filters = array(
                'module' => trim((string) $this->request->getGet('module')),
                'search' => trim((string) $this->request->getGet('search')),
            );

            switch ($tab) {
                case 'signatures':
                case 'pending-signatures':
                    $result = $model->getSignatureQueue();
                    break;
                case 'approved':
                    $result = $model->getApprovedDocuments();
                    break;
                case 'signed':
                    $result = $model->getSignedDocuments();
                    break;
                case 'locked':
                    $result = $model->getLockedDocuments();
                    break;
                case 'rejected':
                case 'declined':
                    $result = $model->getRejectedDeclined();
                    break;
                default:
                    $result = $model->getApprovalQueue($filters);
                    break;
            }

            return $this->jsonSuccess($this->scopeQueuePayload($result));
        });
    }

    /**
     * @param int|string $documentId
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function details($documentId)
    {
        return $this->safeJson(function () use ($documentId) {
            $denied = $this->requireDmsPageAccess('approvals');
            if ($denied !== null) {
                return $denied;
            }

            $id = (int) $documentId;
            if ($id <= 0) {
                return $this->jsonError('Document ID is required.');
            }

            $denied = $this->requireDocumentPermission($id, 'view', 'approval_details');
            if ($denied !== null) {
                return $denied;
            }

            $model = new ApprovalsEsignModel();
            $details = $model->getApprovalDetails($id);
            if (!empty($details['workflow_engine']['timeline']) && is_array($details['workflow_engine']['timeline'])) {
                $details['timeline'] = $details['workflow_engine']['timeline'];
            } else {
                $details['timeline'] = $model->buildWorkflowTimeline($details);
            }

            return $this->jsonSuccess($details);
        });
    }

    public function action()
    {
        return $this->postWorkflowAction(null);
    }

    public function approve()
    {
        return $this->postWorkflowAction('approve');
    }

    public function reject()
    {
        return $this->postWorkflowAction('reject');
    }

    public function requestChanges()
    {
        return $this->postWorkflowAction('request_changes');
    }

    public function sign()
    {
        return $this->postWorkflowAction('sign');
    }

    public function sendReminder()
    {
        return $this->postWorkflowAction('send_reminder');
    }

    public function lock()
    {
        return $this->postWorkflowAction('lock');
    }

    /**
     * @param string|null $forcedAction
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    private function postWorkflowAction($forcedAction)
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () use ($forcedAction) {
            $payload = $this->collectPostPayload();
            if ($forcedAction !== null) {
                $payload['action'] = $forcedAction;
                $payload['action_type'] = $forcedAction;
            }

            $actionType = strtolower(trim((string) ($payload['action_type'] ?? $payload['action'] ?? '')));
            if ($actionType === '') {
                return $this->jsonError('Action type is required.');
            }

            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.');
            }

            $permLevel = 'manage';
            if (in_array($actionType, array('approve', 'reject', 'request_changes'), true)) {
                $permLevel = 'approve';
            } elseif (in_array($actionType, array('sign', 'esign'), true)) {
                $permLevel = 'sign';
            }

            $permissionKey = 'dms.documents.manage';
            if (in_array($actionType, array('approve', 'reject', 'request_changes'), true)) {
                $permissionKey = 'dms.approvals.approve';
            } elseif (in_array($actionType, array('sign', 'esign'), true)) {
                $permissionKey = 'dms.esign.sign';
            } elseif (in_array($actionType, array('send_reminder', 'reminder'), true)) {
                $permissionKey = 'dms.esign.send';
            } elseif (in_array($actionType, array('lock', 'lock_version'), true)) {
                $permissionKey = 'dms.versions.lock';
            }

            $denied = $this->requireDmsPermission($permissionKey, $actionType, $documentId);
            if ($denied !== null) {
                return $denied;
            }

            $denied = $this->requireDocumentPermission($documentId, $permLevel, $actionType);
            if ($denied !== null) {
                return $denied;
            }

            $model = new ApprovalsEsignModel();
            $esignActions = array('send_reminder', 'reminder', 'decline_signature');
            $lockActions = array('lock', 'lock_version');

            if (in_array($actionType, array('sign', 'esign'), true)) {
                if (empty($payload['consent_confirmed'])) {
                    return $this->jsonError('Signer consent is required before signing.');
                }

                $signPayload = array_merge($payload, array(
                    'document_id' => $documentId,
                    'request_id' => (int) ($payload['esign_id'] ?? $payload['request_id'] ?? 0),
                    'consent_confirmed' => 1,
                    'consent_text' => (string) ($payload['consent_text'] ?? 'I agree to electronically sign this document.'),
                ));
                $sigModel = new \App\Models\Dms\DmsSignatureModel();

                return $this->respondModelResult($sigModel->signDocument($signPayload));
            }

            if (in_array($actionType, $lockActions, true)) {
                $result = $model->saveLockAction($payload);
            } elseif (in_array($actionType, $esignActions, true)) {
                $result = $model->saveEsignAction($payload);
            } else {
                $result = $model->saveApprovalAction($payload);
            }

            return $this->respondModelResult($result);
        });
    }

    /**
     * Remove rows for documents outside the authenticated actor's scope.
     * Mock/demo queues are never returned to an authenticated ERP user.
     *
     * @param array $payload
     * @return array
     */
    private function scopeQueuePayload(array $payload)
    {
        $visibleIds = array_flip(array_map('intval', $this->visibleDmsDocumentIds()));
        $rows = array();

        if (isset($payload['queue']) && is_array($payload['queue'])) {
            $rows = $payload['queue'];
        } elseif (isset($payload['rows']) && is_array($payload['rows'])) {
            $rows = $payload['rows'];
        } elseif (array_values($payload) === $payload) {
            $rows = $payload;
        }

        $rows = array_values(array_filter($rows, function ($row) use ($visibleIds) {
            $documentId = (int) ($row['document_id'] ?? $row['id'] ?? 0);
            return $documentId > 0 && isset($visibleIds[$documentId]);
        }));

        return array(
            'source' => 'database',
            'queue' => $rows,
            'total' => count($rows),
        );
    }

    /**
     * @return array
     */
    private function buildScopedStats(array $approvalQueue, array $signatureQueue, array $approved, array $signed, array $rejected)
    {
        return array(
            'source' => 'database',
            'stats' => array(
                'pending' => (int) ($approvalQueue['total'] ?? 0) + (int) ($signatureQueue['total'] ?? 0),
                'in_review' => (int) ($approvalQueue['total'] ?? 0),
                'approved' => (int) ($approved['total'] ?? 0),
                'rejected' => (int) ($rejected['total'] ?? 0),
                'signed' => (int) ($signed['total'] ?? 0),
                'overdue_sla' => 0,
            ),
        );
    }
}
