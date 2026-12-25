<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DocumentVaultModel;

/**
 * DMS Document Vault page controller.
 * PHP 7.4.33 compatible.
 */
class DocumentVaultController extends DmsBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        $denied = $this->requireDmsPageAccess('document-library');
        if ($denied !== null) {
            return $denied;
        }

        return $this->renderPagePartial('dms/pages/document_vault');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPageAccess('document-library');
            if ($denied !== null) {
                return $denied;
            }

            $model = new DocumentVaultModel();
            $filters = $this->collectDocumentFilters();
            $filters['visible_document_ids'] = $this->visibleDmsDocumentIds();

            return $this->jsonSuccess(array(
                'documents' => $model->getDocuments($filters),
                'filters' => $filters,
            ));
        });
    }

    /**
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function document($id)
    {
        return $this->safeJson(function () use ($id) {
            $documentId = (int) $id;
            if ($documentId <= 0) {
                return $this->jsonError('A valid document ID is required.');
            }

            $denied = $this->requireDocumentPermission($documentId, 'view', 'view_document');
            if ($denied !== null) {
                return $denied;
            }

            $model = new DocumentVaultModel();
            $passport = $model->getDocumentPassport($documentId);

            if (empty($passport)) {
                return $this->jsonError('Document not found.', 404);
            }

            $capabilities = $this->documentActionCapabilities($documentId);
            $preview = $model->getDocumentPreview($documentId);
            $preview['can_download'] = $capabilities['can_download'];
            $preview['can_edit'] = $capabilities['can_edit'];
            $preview['can_share'] = $capabilities['can_share'];
            $preview['can_upload_version'] = $capabilities['can_upload_version'] ?? $capabilities['can_edit'];
            $preview['can_delete'] = $capabilities['can_delete'] ?? 0;
            $preview['can_archive'] = $capabilities['can_archive'] ?? 0;
            $preview['view_only'] = $capabilities['can_download'] ? 0 : 1;
            if (!$capabilities['can_download']) {
                $preview['download_url'] = '';
                if (empty($preview['restricted_notice'])) {
                    $preview['restricted_notice'] = 'View only — download, print and edit are disabled for this document.';
                }
            }

            return $this->jsonSuccess(array(
                'passport' => $passport,
                'capabilities' => $capabilities,
                'preview' => $preview,
                'versions' => $model->getVersionHistory($documentId),
                'timeline' => $model->getActivityTimeline($documentId),
                'missing_related' => $model->getMissingRelatedDocuments($documentId),
                'metadata' => $model->getDocumentMetadata($documentId),
                'ai_summary' => $model->getAiExtractionSummary($documentId),
                'smart_next_action' => $model->getSmartNextAction($documentId),
            ));
        });
    }

    /**
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function passport($id)
    {
        return $this->safeJson(function () use ($id) {
            $documentId = (int) $id;
            if ($documentId <= 0) {
                return $this->jsonError('A valid document ID is required.');
            }

            $denied = $this->requireDocumentPermission($documentId, 'view', 'view_passport');
            if ($denied !== null) {
                return $denied;
            }

            $model = new DocumentVaultModel();
            $passport = $model->getDocumentPassport($documentId);

            if (empty($passport['passport'])) {
                return $this->jsonError('Document not found.', 404);
            }

            return $this->jsonSuccess(array(
                'passport' => $passport,
                'metadata' => $model->getDocumentMetadata($documentId),
                'ai_summary' => $model->getAiExtractionSummary($documentId),
                'missing_related' => $model->getMissingRelatedDocuments($documentId),
                'smart_next_action' => $model->getSmartNextAction($documentId),
                'timeline' => $model->getActivityTimeline($documentId),
            ));
        });
    }

    /**
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function metadata($id)
    {
        return $this->safeJson(function () use ($id) {
            $documentId = (int) $id;
            if ($documentId <= 0) {
                return $this->jsonError('A valid document ID is required.');
            }

            $denied = $this->requireDocumentPermission($documentId, 'view', 'view_metadata');
            if ($denied !== null) {
                return $denied;
            }

            $model = new DocumentVaultModel();

            return $this->jsonSuccess(array(
                'metadata' => $model->getDocumentMetadata($documentId),
                'ai_summary' => $model->getAiExtractionSummary($documentId),
            ));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function applyNextAction()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->request->getPost();
            if (empty($payload)) {
                $payload = $this->request->getJSON(true);
            }
            if (!is_array($payload)) {
                $payload = array();
            }

            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.');
            }

            $denied = $this->requireDmsPermission('dms.documents.manage', 'apply_next_action', $documentId);
            if ($denied !== null) {
                return $denied;
            }

            $model = new DocumentVaultModel();
            $result = $model->applyNextAction($payload);

            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Failed to apply action.'));
            }

            return $this->jsonSuccess($result);
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function action()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->request->getPost();
            if (empty($payload)) {
                $payload = $this->request->getJSON(true);
            }
            if (!is_array($payload)) {
                $payload = array();
            }

            $action = trim((string) ($payload['action'] ?? ''));
            if ($action === '') {
                return $this->jsonError('Document action is required.');
            }

            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId > 0) {
                $permMap = array(
                    'download' => 'download',
                    'preview' => 'view',
                    'view' => 'view',
                    'share' => 'share',
                    'archive' => 'manage',
                    'lock' => 'manage',
                    'send_approval' => 'manage',
                    'send_esign' => 'manage',
                    'checkout' => 'manage',
                    'check_out' => 'manage',
                    'checkin' => 'manage',
                    'check_in' => 'manage',
                    'cancel_checkout' => 'manage',
                    'restore_version' => 'manage',
                    'legal_hold' => 'manage',
                    'place_legal_hold' => 'manage',
                    'release_legal_hold' => 'manage',
                    'apply_retention_rule' => 'manage',
                    'request_disposal' => 'manage',
                    'approve_disposal' => 'manage',
                    'reject_disposal' => 'manage',
                    'dispose' => 'manage',
                    'complete_disposal' => 'manage',
                    'legal_hold' => 'manage',
                    'place_legal_hold' => 'manage',
                    'release_legal_hold' => 'manage',
                    'apply_retention_rule' => 'manage',
                    'request_disposal' => 'manage',
                    'approve_disposal' => 'manage',
                    'reject_disposal' => 'manage',
                    'dispose' => 'manage',
                    'complete_disposal' => 'manage',
                );
                $level = isset($permMap[strtolower($action)]) ? $permMap[strtolower($action)] : 'manage';
                $denied = $this->requireDocumentPermission($documentId, $level, $action);
                if ($denied !== null) {
                    return $denied;
                }
            }

            $model = new DocumentVaultModel();
            $result = $model->saveDocumentAction($payload);

            if (isset($result['success']) && $result['success'] === false) {
                return $this->jsonError(
                    (string) ($result['message'] ?? 'Unable to complete document action.'),
                    (int) ($result['status'] ?? 400)
                );
            }

            return $this->jsonSuccess(is_array($result) ? $result : array('message' => 'Action completed.'));
        });
    }

    /**
     * Quick Attach / ERP linked documents context.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function erpLink()
    {
        return $this->safeJson(function () {
            $module = trim((string) $this->request->getGet('module'));
            $recordId = trim((string) $this->request->getGet('record_id'));

            if ($module === '' || $recordId === '') {
                return $this->jsonError('Module and record_id are required.');
            }

            $denied = $this->requireDmsPermission('dms.erp_attachments.view', 'erp_linked_documents');
            if ($denied !== null) {
                return $denied;
            }

            $model = new DocumentVaultModel();
            $result = $model->getQuickAttachContext($module, $recordId);
            $visible = array_flip(array_map('intval', $this->visibleDmsDocumentIds()));

            if (is_array($result)) {
                foreach (array('documents', 'attachments', 'rows') as $key) {
                    if (!isset($result[$key]) || !is_array($result[$key])) {
                        continue;
                    }
                    $result[$key] = array_values(array_filter($result[$key], function ($row) use ($visible) {
                        $documentId = (int) ($row['document_id'] ?? $row['id'] ?? 0);
                        return $documentId > 0 && isset($visible[$documentId]);
                    }));
                }
            }

            return $this->jsonSuccess($result);
        });
    }

    /**
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function versions($id)
    {
        return $this->safeJson(function () use ($id) {
            $documentId = (int) $id;
            if ($documentId <= 0) {
                return $this->jsonError('A valid document ID is required.');
            }
            $denied = $this->requireDocumentPermission($documentId, 'view', 'view_versions');
            if ($denied !== null) {
                return $denied;
            }
            $model = new DocumentVaultModel();
            return $this->jsonSuccess($model->getVersionHistory($documentId));
        });
    }

    /**
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function activity($id)
    {
        return $this->safeJson(function () use ($id) {
            $documentId = (int) $id;
            if ($documentId <= 0) {
                return $this->jsonError('A valid document ID is required.');
            }
            $denied = $this->requireDocumentPermission($documentId, 'view', 'view_activity');
            if ($denied !== null) {
                return $denied;
            }
            $model = new DocumentVaultModel();
            return $this->jsonSuccess($model->getActivityTimeline($documentId));
        });
    }

    /**
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function missingRelated($id)
    {
        return $this->safeJson(function () use ($id) {
            $documentId = (int) $id;
            if ($documentId <= 0) {
                return $this->jsonError('A valid document ID is required.');
            }
            $denied = $this->requireDocumentPermission($documentId, 'view', 'view_related_documents');
            if ($denied !== null) {
                return $denied;
            }
            $model = new DocumentVaultModel();
            return $this->jsonSuccess($model->getMissingRelatedDocuments($documentId));
        });
    }

    /**
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function download($id)
    {
        return $this->safeJson(function () use ($id) {
            $documentId = (int) $id;
            if ($documentId <= 0) {
                return $this->jsonError('A valid document ID is required.');
            }

            $denied = $this->requireDocumentPermission($documentId, 'download', 'download_document');
            if ($denied !== null) {
                return $denied;
            }

            $model = new DocumentVaultModel();
            return $this->respondModelResult($model->getDocumentDownload($documentId));
        });
    }

    /**
     * JSON preview metadata for inline document viewer.
     *
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function preview($id)
    {
        return $this->safeJson(function () use ($id) {
            $documentId = (int) $id;
            if ($documentId <= 0) {
                return $this->jsonError('A valid document ID is required.');
            }

            $denied = $this->requireDocumentPermission($documentId, 'view', 'preview_document');
            if ($denied !== null) {
                return $denied;
            }

            $model = new DocumentVaultModel();
            $preview = $model->getDocumentPreview($documentId);
            if (empty($preview['success'])) {
                return $this->jsonError((string) ($preview['message'] ?? 'Preview unavailable.'), 404);
            }

            $capabilities = $this->documentActionCapabilities($documentId);
            $preview['can_download'] = $capabilities['can_download'];
            $preview['can_edit'] = $capabilities['can_edit'];
            $preview['can_share'] = $capabilities['can_share'];
            $preview['can_upload_version'] = $capabilities['can_upload_version'] ?? $capabilities['can_edit'];
            $preview['can_delete'] = $capabilities['can_delete'] ?? 0;
            $preview['can_archive'] = $capabilities['can_archive'] ?? 0;
            $preview['view_only'] = $capabilities['can_download'] ? 0 : 1;
            if (!$capabilities['can_download']) {
                $preview['download_url'] = '';
                if (empty($preview['restricted_notice'])) {
                    $preview['restricted_notice'] = 'View only — download, print and edit are disabled for this document.';
                }
            }

            return $this->jsonSuccess($preview);
        });
    }

    /**
     * Viewer diagnostics for preview troubleshooting.
     *
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function previewHealth($id)
    {
        return $this->safeJson(function () use ($id) {
            $documentId = (int) $id;
            if ($documentId <= 0) {
                return $this->jsonError('A valid document ID is required.');
            }
            $denied = $this->requireDocumentPermission($documentId, 'view', 'preview_health');
            if ($denied !== null) {
                return $denied;
            }
            $model = new DocumentVaultModel();
            return $this->jsonSuccess($model->getPreviewDiagnostics($documentId));
        });
    }

    /**
     * Refresh cached preview diagnostics.
     *
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function refreshPreview($id)
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () use ($id) {
            $documentId = (int) $id;
            if ($documentId <= 0) {
                return $this->jsonError('A valid document ID is required.');
            }
            $denied = $this->requireDocumentPermission($documentId, 'view', 'refresh_preview');
            if ($denied !== null) {
                return $denied;
            }
            $model = new DocumentVaultModel();
            $result = $model->refreshPreviewState($documentId);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Preview refresh failed.'));
            }
            return $this->jsonSuccess($result);
        });
    }

    /**
     * Stream document inline for browser preview (PDF/HTML/image).
     *
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function view($id)
    {
        $documentId = (int) $id;
        if ($documentId <= 0) {
            return $this->response->setStatusCode(404)->setBody('Document not found.');
        }

        if (!$this->hasDocumentPermission($documentId, 'view')) {
            $this->permissionService()->logAccessDenied('view_document', $documentId, $this->userContext());
            return $this->response->setStatusCode(403)->setBody('You do not have permission to view this document.');
        }
        $vaultDenied = $this->requireConfidentialVaultUnlock($documentId);
        if ($vaultDenied !== null) {
            return $this->response->setStatusCode(403)->setBody('Confidential vault unlock required. Open from DMS after entering your vault code.');
        }

        $model = new DocumentVaultModel();
        $doc = $model->getDocumentById($documentId);
        if (empty($doc)) {
            return $this->response->setStatusCode(404)->setBody('Document not found.');
        }

        $fileName = (string) ($doc['file_name'] ?? 'document-' . $documentId);
        $fileInfo = $model->getDocumentFileInfo($documentId);
        $absolute = (string) ($fileInfo['absolute_path'] ?? '');

        if ($absolute !== '' && is_file($absolute)) {
            if (!$model->validateSecureStoragePath($absolute)) {
                $this->permissionService()->logAccessDenied('view_path_blocked', $documentId, $this->userContext());
                return $this->response->setStatusCode(403)->setBody('File access denied.');
            }

            $servedName = (string) ($fileInfo['resolved_file_name'] ?? basename($absolute));
            $mime = $model->resolveDocumentMimeType($servedName, (string) ($doc['mime_type'] ?? ''));
            $isPdf = strpos($mime, 'pdf') !== false;
            $canDownload = $this->hasDocumentPermission($documentId, 'download');

            // Top-level tabs get the DMS viewer, never the browser's native PDF
            // plugin, whose toolbar exposes download, print and annotation tools
            // regardless of DMS permissions.
            if (!$this->isEmbeddedViewerRequest() && ($isPdf || !$canDownload)) {
                $model->createAuditLog(array(
                    'document_id' => $documentId,
                    'action' => 'viewed',
                    'description' => $canDownload
                        ? 'Document opened in DMS secure viewer'
                        : 'View-only document opened in DMS secure viewer',
                ));
                return $this->response
                    ->setHeader('Content-Type', 'text/html; charset=utf-8')
                    ->setHeader('X-Content-Type-Options', 'nosniff')
                    ->setHeader('X-Frame-Options', 'SAMEORIGIN')
                    ->setHeader('Referrer-Policy', 'same-origin')
                    ->setHeader('Cache-Control', 'private, no-store, max-age=0')
                    ->setBody($this->secureViewerHtml(
                        $documentId,
                        (string) ($doc['title'] ?? $fileName),
                        $servedName,
                        $isPdf,
                        $canDownload,
                        is_array($doc) ? $doc : array()
                    ));
            }

            $model->createAuditLog(array(
                'document_id' => $documentId,
                'action' => 'viewed',
                'description' => 'Document preview opened',
            ));

            if (strpos($mime, 'html') !== false) {
                $mime = 'text/html; charset=utf-8';
            }

            $safeFileName = str_replace(array('\\', '/', '"'), array('', '', ''), basename($servedName));
            $contentSecurityPolicy = strpos($mime, 'html') !== false
                ? "default-src 'self' 'unsafe-inline' data: blob:; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; frame-ancestors 'self'"
                : "default-src 'self' data: blob:; frame-ancestors 'self'";

            return $this->response
                ->setHeader('Content-Type', $mime)
                ->setHeader('Content-Disposition', 'inline; filename="' . $safeFileName . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('X-Frame-Options', 'SAMEORIGIN')
                ->setHeader('Referrer-Policy', 'same-origin')
                ->setHeader('Cache-Control', 'private, no-store, max-age=0')
                ->setHeader('Content-Security-Policy', $contentSecurityPolicy)
                ->setBody(file_get_contents($absolute));
        }

        return $this->response->setStatusCode(404)->setBody('No file attached to this document.');
    }

    /**
     * Action flags the UI uses to hide controls the actor may not use.
     *
     * @param int $documentId
     * @return array<string,int>
     */
    protected function documentActionCapabilities($documentId)
    {
        $documentId = (int) $documentId;
        try {
            $access = new DocumentAccessService();
            $caps = $access->capabilities($documentId, $this->userContext());
            $out = array();
            foreach ($caps as $key => $value) {
                $out[$key] = !empty($value) ? 1 : 0;
            }
            $out['can_manage'] = !empty($caps['can_manage_access']) ? 1 : 0;
            return $out;
        } catch (\Throwable $e) {
            return array(
                'can_view' => $this->hasDocumentPermission($documentId, 'view') ? 1 : 0,
                'can_download' => $this->hasDocumentPermission($documentId, 'download') ? 1 : 0,
                'can_edit' => $this->hasDocumentPermission($documentId, 'edit') ? 1 : 0,
                'can_upload_version' => $this->hasDocumentPermission($documentId, 'edit') ? 1 : 0,
                'can_share' => $this->hasDocumentPermission($documentId, 'share') ? 1 : 0,
                'can_manage' => $this->hasDocumentPermission($documentId, 'manage') ? 1 : 0,
                'can_manage_access' => $this->hasDocumentPermission($documentId, 'manage') ? 1 : 0,
                'can_delete' => $this->hasDocumentPermission($documentId, 'delete') ? 1 : 0,
                'can_archive' => $this->hasDocumentPermission($documentId, 'archive') ? 1 : 0,
                'can_approve' => $this->hasDocumentPermission($documentId, 'approve') ? 1 : 0,
                'can_sign' => $this->hasDocumentPermission($documentId, 'sign') ? 1 : 0,
            );
        }
    }

    /**
     * True when the stream is requested by our own inline viewer frame rather
     * than a top-level tab navigation.
     *
     * @return bool
     */
    protected function isEmbeddedViewerRequest()
    {
        $dest = strtolower(trim((string) $this->request->getHeaderLine('Sec-Fetch-Dest')));
        if ($dest !== '') {
            // Only "document" means a top-level tab. Trusting ?embed=1 on its own
            // would let anyone hand-type the parameter to reach the browser's
            // native PDF plugin and its download/print toolbar.
            return $dest !== 'document';
        }
        return (string) $this->request->getGet('embed') === '1';
    }

    /**
     * Standalone shell that renders the document through the DMS secure viewer
     * (PDF.js) instead of the browser's built-in plugin, so download, print and
     * copy follow DMS permissions. Non-PDF files fall back to a locked frame.
     *
     * @param int    $documentId
     * @param string $title
     * @param string $fileName
     * @param bool   $isPdf
     * @param bool   $canDownload
     * @return string
     */
    protected function secureViewerHtml($documentId, $title, $fileName, $isPdf, $canDownload, array $docMeta = array())
    {
        $documentId = (int) $documentId;
        $canDownload = (bool) $canDownload;
        $assetBase = rtrim(base_url('dms_assets'), '/');
        $streamUrl = base_url('index.php/dms/document-vault/view/' . $documentId) . '?embed=1';
        $downloadUrl = $canDownload ? base_url('index.php/dms/document-vault/file/' . $documentId) : '';

        $ctx = $this->userContext();
        $actor = trim((string) ($ctx['email'] ?? $ctx['display_name'] ?? ''));
        $watermark = $canDownload ? '' : trim('VIEW ONLY · ' . $actor, ' ·');

        $esignStatus = strtolower(trim((string) ($docMeta['esign_status'] ?? '')));
        $isSigned = $esignStatus === 'signed'
            || stripos((string) $fileName, '_signed_') !== false
            || trim((string) ($docMeta['signed_at'] ?? '')) !== '';
        $signerName = trim((string) ($docMeta['signer_name'] ?? $docMeta['signed_by_name'] ?? $docMeta['owner_name'] ?? ''));
        $signedAt = trim((string) ($docMeta['signed_at'] ?? ''));

        $e = function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };

        $body = $isPdf
            ? '<div data-dms-secure-pdf'
                . ' data-src="' . $e($streamUrl) . '"'
                . ' data-download-url="' . $e($downloadUrl) . '"'
                . ' data-file-name="' . $e($fileName) . '"'
                . ' data-can-download="' . ($canDownload ? '1' : '0') . '"'
                . ' data-signed="' . ($isSigned ? '1' : '0') . '"'
                . ' data-signer="' . $e($signerName) . '"'
                . ' data-signed-at="' . $e($signedAt) . '"'
                . ' data-watermark="' . $e($watermark) . '"></div>'
            : '<div class="dms-spdf"><div class="dms-spdf__toolbar">'
                . '<strong style="font-size:13px;">' . $e($title) . '</strong>'
                . '<span class="dms-spdf__spacer"></span>'
                . ($isSigned ? '<span class="dms-spdf__signed-pill"><span aria-hidden="true">✓</span> Signed</span>' : '')
                . '<span class="dms-spdf__badge">View only &middot; download, print &amp; copy disabled</span>'
                . '</div>'
                . '<iframe src="' . $e($streamUrl) . '" style="flex:1 1 auto;border:0;width:100%;background:#fff;" '
                . 'title="' . $e($title) . '"></iframe></div>';

        $guards = $canDownload ? '' :
            'document.addEventListener("contextmenu",function(e){e.preventDefault();});'
            . 'document.addEventListener("keydown",function(e){'
            . 'var k=(e.key||"").toLowerCase();'
            . 'if((e.ctrlKey||e.metaKey)&&(k==="s"||k==="p"||k==="u"||k==="c")){e.preventDefault();}'
            . '});'
            . 'document.body.classList.add("is-noprint");';

        return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<meta name="referrer" content="same-origin">'
            . '<title>' . $e($title) . '</title>'
            . '<link rel="stylesheet" href="' . $e($assetBase . '/css/dms-secure-pdf.css?v=20260807d') . '">'
            . '</head><body class="dms-spdf-standalone">'
            . $body
            . '<script src="' . $e($assetBase . '/js/dms-secure-pdf.js?v=20260807e') . '"></script>'
            . '<script>' . $guards . '</script>'
            . '</body></html>';
    }

    /**
     * Stream document file when stored on disk.
     *
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function file($id)
    {
        $documentId = (int) $id;
        if ($documentId <= 0) {
            return $this->response->setStatusCode(404)->setBody('Document not found.');
        }

        if (!$this->hasDocumentPermission($documentId, 'download')) {
            $this->permissionService()->logAccessDenied('download_document', $documentId, $this->userContext());
            return $this->response->setStatusCode(403)->setBody('You do not have permission to download this document.');
        }
        $vaultDenied = $this->requireConfidentialVaultUnlock($documentId);
        if ($vaultDenied !== null) {
            return $this->response->setStatusCode(403)->setBody('Confidential vault unlock required.');
        }

        $model = new DocumentVaultModel();
        $doc = $model->getDocumentById($documentId);
        if (empty($doc)) {
            return $this->response->setStatusCode(404)->setBody('Document not found.');
        }

        $fileName = (string) ($doc['file_name'] ?? 'document-' . $documentId . '.txt');
        $fileInfo = $model->getDocumentFileInfo($documentId);
        $absolute = (string) ($fileInfo['absolute_path'] ?? '');

        if ($absolute !== '' && is_file($absolute)) {
            if (!$model->validateSecureStoragePath($absolute)) {
                $this->permissionService()->logAccessDenied('download_path_blocked', $documentId, $this->userContext());
                return $this->response->setStatusCode(403)->setBody('File access denied.');
            }
            $model->createAuditLog(array(
                'document_id' => $documentId,
                'action' => 'downloaded',
                'description' => 'File streamed: ' . $fileName,
                'severity' => 'info',
            ));
            $safeFileName = str_replace(array('\\', '/', '"'), array('', '', ''), basename($fileName));
            return $this->response->download($absolute, null)->setFileName($safeFileName);
        }

        $placeholder = "DMS Document Export\nID: {$documentId}\nTitle: " . ($doc['title'] ?? '') . "\n";
        return $this->response
            ->setHeader('Content-Type', 'application/octet-stream')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"')
            ->setBody($placeholder);
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function archive()
    {
        return $this->postDocumentAction('archive');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function share()
    {
        return $this->postDocumentAction('share');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function sendForApproval()
    {
        return $this->postDocumentAction('send_approval');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function sendForEsign()
    {
        return $this->postDocumentAction('send_esign');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function uploadNewVersion()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->request->getPost();
            if (!is_array($payload)) {
                $payload = array();
            }
            if (empty($payload)) {
                $payload = $this->collectPostPayload();
            }
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.');
            }
            $denied = $this->requireDocumentPermission($documentId, 'edit', 'upload_new_version');
            if ($denied !== null) {
                return $denied;
            }

            $file = $this->request->getFile('file');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $payload['file'] = $file;
                $payload['file_name'] = $file->getName();
                $payload['file_size'] = $file->getSize();
                $payload['mime_type'] = $file->getClientMimeType();
            }

            $model = new DocumentVaultModel();
            return $this->respondModelResult($model->createVersion($payload));
        });
    }

    /**
     * Check out a document for editing.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function checkOut()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.');
            }
            $denied = $this->requireDocumentPermission($documentId, 'manage', 'checkout_document');
            if ($denied !== null) { return $denied; }
            $model = new DocumentVaultModel();
            return $this->respondModelResult($model->checkoutDocument($documentId, (string) ($payload['reason'] ?? ''), (string) ($payload['expected_checkin_at'] ?? '')));
        });
    }

    /**
     * Check in a document as a new version.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function checkIn()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->request->getPost();
            if (!is_array($payload)) { $payload = array(); }
            if (empty($payload)) { $payload = $this->collectPostPayload(); }
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.');
            }
            $denied = $this->requireDocumentPermission($documentId, 'manage', 'checkin_document');
            if ($denied !== null) { return $denied; }
            $file = $this->request->getFile('file');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $payload['file'] = $file;
                $payload['file_name'] = $file->getName();
                $payload['original_file_name'] = $file->getClientName();
                $payload['file_size'] = $file->getSize();
                $payload['mime_type'] = $file->getClientMimeType();
            }
            $model = new DocumentVaultModel();
            return $this->respondModelResult($model->checkInDocument($payload));
        });
    }

    /**
     * Cancel the active checkout.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function cancelCheckout()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.');
            }
            $denied = $this->requireDocumentPermission($documentId, 'manage', 'cancel_checkout');
            if ($denied !== null) { return $denied; }
            $model = new DocumentVaultModel();
            return $this->respondModelResult($model->cancelCheckout($documentId, (string) ($payload['reason'] ?? '')));
        });
    }

    /**
     * Restore an older document version.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function restoreVersion()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) { return $this->jsonError('Document ID is required.'); }
            $denied = $this->requireDocumentPermission($documentId, 'manage', 'restore_version');
            if ($denied !== null) { return $denied; }
            $model = new DocumentVaultModel();
            return $this->respondModelResult($model->restoreVersion($documentId, (int) ($payload['version_id'] ?? 0), (string) ($payload['reason'] ?? '')));
        });
    }

    /**
     * Compare two versions.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function compareVersions()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) { return $this->jsonError('Document ID is required.'); }
            $denied = $this->requireDocumentPermission($documentId, 'view', 'compare_versions');
            if ($denied !== null) { return $denied; }
            $model = new DocumentVaultModel();
            return $this->respondModelResult($model->compareVersions($documentId, (int) ($payload['version_a_id'] ?? 0), (int) ($payload['version_b_id'] ?? 0)));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function updateMetadata()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.');
            }

            $denied = $this->requireDocumentPermission($documentId, 'edit', 'update_metadata');
            if ($denied !== null) {
                return $denied;
            }

            $model = new DocumentVaultModel();
            return $this->respondModelResult($model->updateDocumentMetadata($documentId, $payload));
        });
    }

    /**
     * @param string $action
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    private function postDocumentAction($action)
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () use ($action) {
            $payload = $this->collectPostPayload();
            $payload['action'] = $action;
            $documentId = (int) ($payload['document_id'] ?? 0);

            $permMap = array(
                'archive' => 'manage',
                'share' => 'share',
                'send_approval' => 'manage',
                'send_esign' => 'manage',
                'checkout' => 'manage',
                'check_out' => 'manage',
                'checkin' => 'manage',
                'check_in' => 'manage',
                'cancel_checkout' => 'manage',
                'restore_version' => 'manage',
                    'legal_hold' => 'manage',
                    'place_legal_hold' => 'manage',
                    'release_legal_hold' => 'manage',
                    'apply_retention_rule' => 'manage',
                    'request_disposal' => 'manage',
                    'approve_disposal' => 'manage',
                    'reject_disposal' => 'manage',
                    'dispose' => 'manage',
                    'complete_disposal' => 'manage',
            );
            $level = isset($permMap[$action]) ? $permMap[$action] : 'manage';
            if ($documentId > 0) {
                $denied = $this->requireDocumentPermission($documentId, $level, $action);
                if ($denied !== null) {
                    return $denied;
                }
            }

            $model = new DocumentVaultModel();
            return $this->respondModelResult($model->saveDocumentAction($payload));
        });
    }

    /**
     * @return array
     */
    private function collectDocumentFilters()
    {
        return array(
            'search' => trim((string) $this->request->getGet('search')),
            'type' => trim((string) $this->request->getGet('type')),
            'module' => trim((string) $this->request->getGet('module')),
            'status' => trim((string) $this->request->getGet('status')),
            'owner' => trim((string) $this->request->getGet('owner')),
            'date_from' => trim((string) $this->request->getGet('date_from')),
            'date_to' => trim((string) $this->request->getGet('date_to')),
            'document_scope' => trim((string) $this->request->getGet('document_scope')),
            'lifecycle_status' => trim((string) $this->request->getGet('lifecycle_status')),
            'security_level' => trim((string) $this->request->getGet('security_level')),
            'retention_status' => trim((string) $this->request->getGet('retention_status')),
            'company_document_type' => trim((string) $this->request->getGet('company_document_type')),
            'company_document_category' => trim((string) $this->request->getGet('company_document_category')),
            'compliance_area' => trim((string) $this->request->getGet('compliance_area')),
            'renewal_status' => trim((string) $this->request->getGet('renewal_status')),
            'ocr_status' => trim((string) $this->request->getGet('ocr_status')),
            'full_text' => trim((string) $this->request->getGet('full_text')),
        );
    }
}
