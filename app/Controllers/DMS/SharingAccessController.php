<?php

namespace App\Controllers\Dms;

use App\Models\Dms\SharingAccessModel;

/**
 * DMS Sharing & Access page controller.
 * PHP 7.4.33 compatible.
 */
class SharingAccessController extends DmsBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        $denied = $this->requireDmsPermission('dms.sharing.view', 'sharing_index');
        if ($denied !== null) { return $denied; }
        return $this->renderPagePartial('dms/pages/sharing_access');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function data()
    {
        $denied = $this->requireDmsPermission('dms.sharing.view', 'sharing_data');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new SharingAccessModel();

            return $this->jsonSuccess(array(
                'sharing' => $model->getSharingData(),
                'internal' => $model->getInternalShares(),
                'external' => $model->getExternalShares(),
                'share_links' => $model->getShareLinks(),
                'access_requests' => $model->getAccessRequests(),
                'confidential' => $model->getConfidentialDocuments(),
                'documents' => $model->getShareableDocuments(),
            ));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function internalShares()
    {
        $denied = $this->requireDmsPermission('dms.sharing.view', 'sharing_internalShares');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new SharingAccessModel();
            return $this->jsonSuccess($model->getInternalShares());
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function externalShares()
    {
        $denied = $this->requireDmsPermission('dms.sharing.view', 'sharing_externalShares');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new SharingAccessModel();
            return $this->jsonSuccess($model->getExternalShares());
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function accessRequests()
    {
        $denied = $this->requireDmsPermission('dms.sharing.view', 'sharing_accessRequests');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new SharingAccessModel();
            return $this->jsonSuccess($model->getAccessRequests());
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function share()
    {
        $denied = $this->requireDmsPermission('dms.sharing.share', 'sharing_share');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            if (empty($payload)) {
                return $this->jsonError('Share details are required.');
            }

            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId > 0) {
                $denied = $this->requireDocumentPermission($documentId, 'share', 'share_document');
                if ($denied !== null) {
                    return $denied;
                }
            }

            $model = new SharingAccessModel();
            return $this->respondModelResult($model->saveShare($payload));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function revokeShare()
    {
        $denied = $this->requireDmsPermission('dms.sharing.share', 'sharing_revokeShare');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $shareId = (int) ($payload['share_id'] ?? 0);
            if ($shareId <= 0) {
                return $this->jsonError('Share ID is required.');
            }
            $documentId = $this->documentIdForShare($shareId);
            if ($documentId <= 0) { return $this->jsonError('Share record not found.', 404); }
            $denied = $this->requireDocumentPermission($documentId, 'share', 'revoke_share');
            if ($denied !== null) { return $denied; }

            $model = new SharingAccessModel();
            return $this->respondModelResult($model->revokeShare($shareId));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function permission()
    {
        $denied = $this->requireDmsPermission('dms.sharing.share', 'sharing_permission');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            if (empty($payload)) {
                return $this->jsonError('Permission details are required.');
            }
            $shareId = (int) ($payload['share_id'] ?? $payload['id'] ?? 0);
            $documentId = $this->documentIdForShare($shareId);
            if ($documentId <= 0) { return $this->jsonError('Share record not found.', 404); }
            $denied = $this->requireDocumentPermission($documentId, 'share', 'update_share_permission');
            if ($denied !== null) { return $denied; }

            $model = new SharingAccessModel();
            return $this->respondModelResult($model->updatePermission($payload));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function createShareLink()
    {
        $denied = $this->requireDmsPermission('dms.sharing.share', 'sharing_createShareLink');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            if (empty($payload['document_id'])) {
                return $this->jsonError('Document ID is required.');
            }

            $documentId = (int) $payload['document_id'];
            $denied = $this->requireDocumentPermission($documentId, 'share', 'create_share_link');
            if ($denied !== null) {
                return $denied;
            }

            $model = new SharingAccessModel();
            return $this->respondModelResult($model->createShareLink($payload));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function copyShareLink()
    {
        $denied = $this->requireDmsPermission('dms.sharing.share', 'sharing_copyShareLink');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $shareId = (int) ($payload['share_id'] ?? 0);
            $token = trim((string) ($payload['share_token'] ?? $payload['access_code'] ?? ''));

            if ($shareId <= 0 && $token === '') {
                return $this->jsonError('Share ID or token is required.');
            }
            if ($shareId > 0) {
                $documentId = $this->documentIdForShare($shareId);
                if ($documentId <= 0) { return $this->jsonError('Share record not found.', 404); }
                $denied = $this->requireDocumentPermission($documentId, 'share', 'copy_share_link');
                if ($denied !== null) { return $denied; }
            }

            $link = base_url('dms/share/' . ($token !== '' ? $token : 'share-' . $shareId));

            return $this->jsonSuccess(array(
                'message' => 'Share link ready to copy.',
                'share_link' => $link,
                'access_code' => $token,
            ));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function approveAccessRequest()
    {
        $denied = $this->requireDmsPermission('dms.sharing.share', 'sharing_approveAccessRequest');
        if ($denied !== null) { return $denied; }
        return $this->updateAccessRequestStatus('Approved');
    }

    /**
     * Create access request (Request Access).
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function createAccessRequest()
    {
        $denied = $this->requireDmsLogin();
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.');
            }
            // Requester should generally NOT already have access — but allow request anyway for audit.
            $ctx = $this->userContext();
            $payload['requester_user_id'] = (int) ($ctx['user_id'] ?? 0);
            $payload['requester_name'] = (string) ($ctx['display_name'] ?? $ctx['name'] ?? 'Website User');
            $payload['requester_email'] = (string) ($ctx['email'] ?? '');
            $payload['brand_id'] = (int) ($ctx['brand_id'] ?? 0);
            $model = new SharingAccessModel();
            return $this->respondModelResult($model->createAccessRequest($payload));
        });
    }

    /**
     * People with access for a document (permission-aware for managers/owners).
     */
    public function documentAccess($documentId = 0)
    {
        $documentId = (int) ($documentId ?: $this->request->getGet('document_id'));
        $denied = $this->requireDmsPermission('dms.documents.view', 'sharing_documentAccess', $documentId);
        if ($denied !== null) { return $denied; }
        $denied = $this->requireDocumentPermission($documentId, 'view', 'sharing_documentAccess');
        if ($denied !== null) { return $denied; }

        return $this->safeJson(function () use ($documentId) {
            $access = new \App\Services\Dms\DocumentAccessService();
            $caps = $access->capabilities($documentId, $this->userContext());
            $shares = array();
            if ($this->tableExists('dms_document_shares')) {
                $rows = $this->dmsDb()->table('dms_document_shares')
                    ->where('document_id', $documentId)
                    ->orderBy('id', 'DESC')
                    ->limit(100)
                    ->get()->getResultArray();
                foreach ($rows as $row) {
                    if (!empty($row['share_status']) && !in_array(strtolower((string) $row['share_status']), array('active', 'pending_approval', ''), true)) {
                        continue;
                    }
                    $shares[] = array(
                        'id' => (int) ($row['id'] ?? 0),
                        'target_type' => (string) ($row['shared_with_type'] ?? ''),
                        'target_id' => (int) ($row['shared_with_id'] ?? 0),
                        'target_name' => (string) ($row['shared_with_name'] ?? ''),
                        'permission_level' => (string) ($row['permission_level'] ?? 'Viewer'),
                        'download_allowed' => !empty($row['allow_download']) ? 1 : 0,
                        'reshare_allowed' => !empty($row['allow_reshare']) ? 1 : 0,
                        'expires_at' => (string) ($row['expires_at'] ?? ''),
                        'status' => (string) ($row['share_status'] ?? 'active'),
                        'external' => !empty($row['external_link_enabled']) ? 1 : 0,
                    );
                }
            }
            return $this->jsonSuccess(array(
                'document_id' => $documentId,
                'capabilities' => $caps,
                'people_with_access' => $shares,
            ), 200, 'Document access loaded.');
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function rejectAccessRequest()
    {
        $denied = $this->requireDmsPermission('dms.sharing.share', 'sharing_rejectAccessRequest');
        if ($denied !== null) { return $denied; }
        return $this->updateAccessRequestStatus('Rejected');
    }

    /**
     * @param string $status
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    private function updateAccessRequestStatus($status)
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () use ($status) {
            $payload = $this->collectPostPayload();
            $requestId = (int) ($payload['request_id'] ?? 0);
            if ($requestId <= 0) {
                return $this->jsonError('Request ID is required.');
            }
            $documentId = $this->documentIdForAccessRequest($requestId);
            if ($documentId <= 0) { return $this->jsonError('Access request not found.', 404); }
            $denied = $this->requireDocumentPermission($documentId, 'share', 'review_access_request');
            if ($denied !== null) { return $denied; }

            $model = new SharingAccessModel();
            return $this->respondModelResult($model->updateAccessRequest($requestId, $status));
        });
    }

    private function documentIdForShare($shareId)
    {
        if ((int) $shareId <= 0 || !$this->tableExists('dms_document_shares')) { return 0; }
        try {
            $row = $this->dmsDb()->table('dms_document_shares')->select('document_id')->where('id', (int) $shareId)->get()->getRowArray();
            return (int) ($row['document_id'] ?? 0);
        } catch (\Throwable $e) { return 0; }
    }

    private function documentIdForAccessRequest($requestId)
    {
        if ((int) $requestId <= 0 || !$this->tableExists('dms_access_requests')) { return 0; }
        try {
            $row = $this->dmsDb()->table('dms_access_requests')->select('document_id')->where('id', (int) $requestId)->get()->getRowArray();
            return (int) ($row['document_id'] ?? 0);
        } catch (\Throwable $e) { return 0; }
    }

}
