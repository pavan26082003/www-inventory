<?php

namespace Api\V1\DMS;

use App\Controllers\DMS\DMSBaseController;
use App\Services\DMS\DocumentVaultService;

/**
 * DocumentVaultApiController — universal document vault HTTP API.
 */
class DocumentVaultApiController extends DMSBaseController
{
    protected DocumentVaultService $vault;

    public function __construct()
    {
        parent::__construct();
        $this->vault = new DocumentVaultService();
    }

    public function user_documents($userId = 0)
    {
        $guard = $this->requireDmsView();
        if ($guard) {
            return $guard;
        }

        $brandId = $this->getDmsBrandId();
        $userId = (int) $userId;
        if ($brandId <= 0 || $userId <= 0) {
            return $this->dmsJsonError('Invalid user document request.', 422);
        }

        $filters = array(
            'source_module' => $this->request->getGet('source_module'),
            'verification_status' => $this->request->getGet('verification_status'),
        );

        $rows = $this->vault->getUserDocuments($brandId, $userId, $filters);
        return $this->dmsJsonSuccess(array('rows' => $rows, 'count' => count($rows)), 'User documents loaded.');
    }

    public function record_documents()
    {
        $guard = $this->requireDmsView();
        if ($guard) {
            return $guard;
        }

        $brandId = $this->getDmsBrandId();
        $module = trim((string) $this->request->getGet('linked_module'));
        $refType = trim((string) $this->request->getGet('reference_type'));
        $refId = (int) $this->request->getGet('reference_id');

        if ($brandId <= 0 || $module === '' || $refType === '' || $refId <= 0) {
            return $this->dmsJsonError('linked_module, reference_type and reference_id are required.', 422);
        }

        $rows = $this->vault->getRecordDocuments($brandId, $module, $refType, $refId);
        return $this->dmsJsonSuccess(array('rows' => $rows, 'count' => count($rows)), 'Record documents loaded.');
    }

    public function upload()
    {
        $guard = $this->requireDmsView();
        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getDmsBrandId();
            $file = $this->request->getFile('file');
            if (!$file) {
                $file = $this->request->getFile('document');
            }

            $meta = array(
                'source_module' => $this->request->getPost('source_module') ?: 'dms',
                'document_type_id' => (int) $this->request->getPost('document_type_id'),
                'document_code' => $this->request->getPost('document_code'),
                'title' => $this->request->getPost('title'),
                'description' => $this->request->getPost('description'),
                'subject_user_id' => (int) $this->request->getPost('subject_user_id') ?: null,
                'owner_user_id' => (int) $this->request->getPost('owner_user_id') ?: null,
                'uploaded_by_user_id' => $this->getErpUserId() ?: null,
                'document_number' => $this->request->getPost('document_number'),
                'issue_date' => $this->request->getPost('issue_date'),
                'expiry_date' => $this->request->getPost('expiry_date'),
                'branch_id' => (int) $this->request->getPost('branch_id') ?: null,
            );

            $link = array();
            if ($this->request->getPost('linked_module')) {
                $link = array(
                    'linked_module' => $this->request->getPost('linked_module'),
                    'reference_type' => $this->request->getPost('reference_type'),
                    'reference_id' => (int) $this->request->getPost('reference_id'),
                    'relation_type' => $this->request->getPost('relation_type') ?: 'attachment',
                );
            }

            $document = $this->vault->createDocument($brandId, $meta, $file, $link);

            $checklistId = (int) $this->request->getPost('checklist_id');
            if ($checklistId > 0) {
                $onboardingDocs = new \App\Models\HRMS\HRMSOnboardingDocumentsModel();
                $onboardingDocs->attachUploadedDocument(
                    $brandId,
                    $checklistId,
                    (int) ($document['id'] ?? 0),
                    (int) $this->request->getPost('onboarding_id')
                );
            }

            return $this->dmsJsonSuccess(array('document' => $document), 'Document uploaded.');
        } catch (\Throwable $e) {
            return $this->dmsJsonError($e->getMessage(), 422);
        }
    }

    public function upload_version($documentId = 0)
    {
        $guard = $this->requireDmsView();
        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getDmsBrandId();
            $documentId = (int) $documentId;
            $file = $this->request->getFile('file') ?: $this->request->getFile('document');
            $document = $this->vault->uploadNewVersion($brandId, $documentId, $file, $this->getErpUserId());

            $checklistId = (int) $this->request->getPost('checklist_id');
            if ($checklistId > 0) {
                $onboardingDocs = new \App\Models\HRMS\HRMSOnboardingDocumentsModel();
                $onboardingDocs->markChecklistSubmitted($checklistId, $documentId);
            }

            return $this->dmsJsonSuccess(array('document' => $document), 'New document version uploaded.');
        } catch (\Throwable $e) {
            return $this->dmsJsonError($e->getMessage(), 422);
        }
    }

    public function view($documentId = 0)
    {
        $guard = $this->requireDmsView();
        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getDmsBrandId();
            $stream = $this->vault->streamDocumentFile($brandId, (int) $documentId);
            if (!$this->canViewDocument($stream['document'])) {
                return $this->dmsJsonError('You do not have permission to view this document.', 403);
            }

            return $this->response
                ->setHeader('Content-Type', $stream['mime'])
                ->setHeader('Content-Disposition', 'inline; filename="' . rawurlencode($stream['download_name']) . '"')
                ->setBody(file_get_contents($stream['absolute_path']));
        } catch (\Throwable $e) {
            return $this->dmsJsonError($e->getMessage(), 404);
        }
    }

    public function download($documentId = 0)
    {
        $guard = $this->requireDmsView();
        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getDmsBrandId();
            $stream = $this->vault->streamDocumentFile($brandId, (int) $documentId);
            if (!$this->canViewDocument($stream['document'])) {
                return $this->dmsJsonError('You do not have permission to download this document.', 403);
            }

            return $this->response->download($stream['absolute_path'], null)->setFileName($stream['download_name']);
        } catch (\Throwable $e) {
            return $this->dmsJsonError($e->getMessage(), 404);
        }
    }

    public function verify($documentId = 0)
    {
        $guard = $this->requireDmsManage();
        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getDmsBrandId();
            $documentId = (int) $documentId;
            $document = $this->vault->verifyDocument($brandId, $documentId, $this->getErpUserId());

            $checklistId = (int) $this->request->getPost('checklist_id');
            if ($checklistId > 0) {
                $onboardingDocs = new \App\Models\HRMS\HRMSOnboardingDocumentsModel();
                $onboardingDocs->markChecklistVerified($checklistId);
            }

            return $this->dmsJsonSuccess(array('document' => $document), 'Document verified.');
        } catch (\Throwable $e) {
            return $this->dmsJsonError($e->getMessage(), 422);
        }
    }

    public function reject($documentId = 0)
    {
        $guard = $this->requireDmsManage();
        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getDmsBrandId();
            $documentId = (int) $documentId;
            $reason = (string) ($this->request->getPost('rejected_reason') ?: $this->request->getPost('reason'));
            $document = $this->vault->rejectDocument($brandId, $documentId, $this->getErpUserId(), $reason);

            $checklistId = (int) $this->request->getPost('checklist_id');
            if ($checklistId > 0) {
                $onboardingDocs = new \App\Models\HRMS\HRMSOnboardingDocumentsModel();
                $onboardingDocs->markChecklistRejected($checklistId);
            }

            return $this->dmsJsonSuccess(array('document' => $document), 'Document rejected.');
        } catch (\Throwable $e) {
            return $this->dmsJsonError($e->getMessage(), 422);
        }
    }

    public function document_types()
    {
        $guard = $this->requireDmsView();
        if ($guard) {
            return $guard;
        }

        $brandId = $this->getDmsBrandId();
        $filters = array(
            'module_key' => $this->request->getGet('module_key'),
            'is_active' => $this->request->getGet('is_active') !== '0',
        );

        $rows = $this->vault->listDocumentTypes($brandId, $filters);
        return $this->dmsJsonSuccess(array('rows' => $rows), 'Document types loaded.');
    }

    public function save_document_type()
    {
        $guard = $this->requireDmsManage();
        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getDmsBrandId();
            $type = $this->vault->saveDocumentType($brandId, $this->request->getPost());
            return $this->dmsJsonSuccess(array('document_type' => $type), 'Document type saved.');
        } catch (\Throwable $e) {
            return $this->dmsJsonError($e->getMessage(), 422);
        }
    }
}
