<?php
namespace APIs\V1\dms;

use App\Models\Dms\SharingAccessModel;
use App\Services\Dms\DocumentAccessService;
use App\Services\Dms\DocumentRelationshipService;

/**
 * Enterprise sharing API façade (wraps existing SharingAccessModel).
 * PHP 7.4 compatible.
 */
class DmsSharingApiController extends DmsBaseApiController
{
    public function index()
    {
        if ($denied = $this->guardPage('shared-documents')) { return $denied; }
        $model = new SharingAccessModel();
        return $this->jsonSuccess($model->getSharingData(), 200, 'Sharing data loaded.');
    }

    public function createShare($documentId = null)
    {
        return $this->safeJson(function () use ($documentId) {
            if ($denied = $this->guardPermission('dms.sharing.share', 'api_share_create')) { return $denied; }
            $payload = $this->collectPayload();
            if ((int) ($payload['document_id'] ?? 0) <= 0 && (int) $documentId > 0) {
                $payload['document_id'] = (int) $documentId;
            }
            $docId = (int) ($payload['document_id'] ?? 0);
            if ($docId <= 0) {
                return $this->jsonError('Document ID is required.', 400);
            }
            if ($denied = $this->guardDocument($docId, 'share', 'api_share_create')) { return $denied; }
            $model = new SharingAccessModel();
            $result = $model->saveShare($payload);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Share failed.'), (int) ($result['status'] ?? 400), $result);
            }
            return $this->jsonSuccess($result, 200, (string) ($result['message'] ?? 'Shared.'));
        });
    }

    public function createExternalShare($documentId = null)
    {
        return $this->safeJson(function () use ($documentId) {
            if ($denied = $this->guardPermission('dms.sharing.share', 'api_external_share')) { return $denied; }
            $payload = $this->collectPayload();
            if ((int) ($payload['document_id'] ?? 0) <= 0 && (int) $documentId > 0) {
                $payload['document_id'] = (int) $documentId;
            }
            $payload['share_type'] = 'external';
            $payload['external_link'] = 1;
            $docId = (int) ($payload['document_id'] ?? 0);
            if ($docId <= 0) {
                return $this->jsonError('Document ID is required.', 400);
            }
            if ($denied = $this->guardDocument($docId, 'share', 'api_external_share')) { return $denied; }
            $model = new SharingAccessModel();
            if (method_exists($model, 'createShareLink') && !empty($payload['shared_with_email'])) {
                $result = $model->createShareLink($payload);
            } else {
                $result = $model->saveShare($payload);
            }
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'External share failed.'), (int) ($result['status'] ?? 400), $result);
            }
            return $this->jsonSuccess($result, 200, (string) ($result['message'] ?? 'External share created.'));
        });
    }

    public function revokeShare()
    {
        return $this->safeJson(function () {
            if ($denied = $this->guardPermission('dms.sharing.share', 'api_share_revoke')) { return $denied; }
            $payload = $this->collectPayload();
            $shareId = (int) ($payload['share_id'] ?? $payload['id'] ?? 0);
            if ($shareId <= 0) {
                return $this->jsonError('Share ID is required.', 400);
            }
            $model = new SharingAccessModel();
            $result = $model->revokeShare($shareId);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Revoke failed.'), 400, $result);
            }
            try {
                (new \App\Services\Dms\DocumentEventService())->emit('document.access.revoked', array(
                    'share_id' => $shareId,
                    'document_id' => (int) ($result['document_id'] ?? 0),
                ));
            } catch (\Throwable $e) { /* ignore */ }
            return $this->jsonSuccess($result, 200, (string) ($result['message'] ?? 'Access revoked.'));
        });
    }

    public function updateSharePermission()
    {
        return $this->safeJson(function () {
            if ($denied = $this->guardPermission('dms.sharing.share', 'api_share_permission')) { return $denied; }
            $payload = $this->collectPayload();
            $shareId = (int) ($payload['share_id'] ?? $payload['id'] ?? 0);
            if ($shareId <= 0) {
                return $this->jsonError('Share ID is required.', 400);
            }
            $model = new SharingAccessModel();
            $result = $model->updatePermission(array_merge($payload, array(
                'share_id' => $shareId,
                'permission' => (string) ($payload['permission'] ?? $payload['permission_level'] ?? ''),
                'action' => 'update',
            )));
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Update failed.'), 400, $result);
            }
            return $this->jsonSuccess($result, 200, (string) ($result['message'] ?? 'Permission updated.'));
        });
    }

    public function requestAccess($documentId = null)
    {
        return $this->safeJson(function () use ($documentId) {
            $denied = $this->requireDmsLogin();
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPayload();
            if ((int) ($payload['document_id'] ?? 0) <= 0 && (int) $documentId > 0) {
                $payload['document_id'] = (int) $documentId;
            }
            $ctx = $this->userContext();
            $payload['requester_user_id'] = (int) ($ctx['user_id'] ?? 0);
            $payload['requester_name'] = (string) ($ctx['display_name'] ?? $ctx['name'] ?? 'Website User');
            $payload['requester_email'] = (string) ($ctx['email'] ?? '');
            $payload['brand_id'] = (int) ($ctx['brand_id'] ?? 0);
            $model = new SharingAccessModel();
            $result = $model->createAccessRequest($payload);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Request failed.'), 400, $result);
            }
            return $this->jsonSuccess($result, 200, (string) ($result['message'] ?? 'Access requested.'));
        });
    }

    public function documentAccess($documentId)
    {
        return $this->safeJson(function () use ($documentId) {
            $documentId = (int) $documentId;
            if ($denied = $this->guardPermission('dms.documents.view', 'api_document_access')) { return $denied; }
            if ($denied = $this->guardDocument($documentId, 'view', 'api_document_access')) { return $denied; }
            $access = new DocumentAccessService();
            return $this->jsonSuccess(array(
                'document_id' => $documentId,
                'capabilities' => $access->capabilities($documentId, $this->userContext()),
            ), 200, 'Capabilities loaded.');
        });
    }

    public function contextDocuments($module, $recordType, $recordId)
    {
        return $this->safeJson(function () use ($module, $recordType, $recordId) {
            if ($denied = $this->guardPermission('dms.documents.view', 'api_context_documents')) { return $denied; }
            $visibleIds = method_exists($this, 'visibleDmsDocumentIds') ? $this->visibleDmsDocumentIds() : array();
            $svc = new DocumentRelationshipService();
            $items = $svc->listForContext($module, $recordType, $recordId, $visibleIds);
            return $this->jsonSuccess(array(
                'module' => (string) $module,
                'record_type' => (string) $recordType,
                'record_id' => (string) $recordId,
                'documents' => $items,
                'total' => count($items),
            ), 200, 'Context documents loaded.');
        });
    }
}
