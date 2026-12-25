<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsModuleDocumentModel;

/**
 * Multi-module document registry controller.
 *
 * Every ERP module owns generation. DMS receives the final file and governs
 * central storage, preview, download, versioning, exchange log and audit. Access is enforced here but configured from Settings.
 * PHP 7.4.33 compatible.
 */
class DmsModuleDocumentController extends DmsBaseController
{
    /** @var DmsModuleDocumentModel */
    protected $moduleDocumentModel;

    protected function moduleDocumentModel()
    {
        if (!$this->moduleDocumentModel) {
            $this->moduleDocumentModel = new DmsModuleDocumentModel();
        }
        return $this->moduleDocumentModel;
    }

    public function index()
    {
        return $this->data();
    }

    public function catalog()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.view', 'module_documents_view');
            if ($denied !== null) {
                return $denied;
            }

            return $this->jsonSuccess(array(
                'modules' => $this->moduleDocumentModel()->getModules(),
                'catalog' => $this->moduleDocumentModel()->getRegistryData(array())['module_catalog'],
            ), 200, 'DMS module catalog loaded.');
        });
    }

    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.view', 'module_documents_view');
            if ($denied !== null) {
                return $denied;
            }

            $filters = array(
                'search' => trim((string) $this->request->getGet('search')),
                'module' => trim((string) ($this->request->getGet('module') ?: $this->request->getGet('module_name'))),
                'source_module' => trim((string) $this->request->getGet('source_module')),
                'target_module' => trim((string) $this->request->getGet('target_module')),
                'record_type' => trim((string) $this->request->getGet('record_type')),
                'record_no' => trim((string) $this->request->getGet('record_no')),
                'document_type' => trim((string) $this->request->getGet('document_type')),
                'status' => trim((string) $this->request->getGet('status')),
                'confidentiality' => trim((string) $this->request->getGet('confidentiality')),
                'document_scope' => trim((string) $this->request->getGet('document_scope')),
                'from_date' => trim((string) $this->request->getGet('from_date')),
                'to_date' => trim((string) $this->request->getGet('to_date')),
                'visible_document_ids' => $this->visibleDmsDocumentIds(),
            );
            return $this->jsonSuccess($this->moduleDocumentModel()->getRegistryData($filters), 200, 'Module documents loaded.');
        });
    }

    public function document($documentId = null)
    {
        return $this->safeJson(function () use ($documentId) {
            $documentId = (int) $documentId;
            $denied = $this->requireDmsPermission('dms.documents.view', 'module_document_view', $documentId);
            if ($denied !== null) { return $denied; }
            $denied = $this->requireDocumentPermission($documentId, 'view', 'module_document_view');
            if ($denied !== null) { return $denied; }

            $document = $this->moduleDocumentModel()->getDocument($documentId);
            if (empty($document)) {
                return $this->jsonError('Document not found.', 404);
            }
            return $this->jsonSuccess(array('document' => $document), 200, 'Document loaded.');
        });
    }

    public function versions($documentId = null)
    {
        return $this->safeJson(function () use ($documentId) {
            $documentId = (int) $documentId;
            $denied = $this->requireDmsPermission('dms.documents.view', 'module_document_versions', $documentId);
            if ($denied !== null) { return $denied; }
            $denied = $this->requireDocumentPermission($documentId, 'view', 'module_document_versions');
            if ($denied !== null) { return $denied; }

            $document = $this->moduleDocumentModel()->getDocument($documentId);
            if (empty($document)) {
                return $this->jsonError('Document not found.', 404);
            }
            return $this->jsonSuccess(array(
                'document' => $document,
                'versions' => $this->moduleDocumentModel()->getVersions($documentId),
            ), 200, 'Version history loaded.');
        });
    }

    public function exchangeLog()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.view', 'module_documents_view');
            if ($denied !== null) {
                return $denied;
            }

            $filters = array(
                'search' => trim((string) $this->request->getGet('search')),
                'module' => trim((string) $this->request->getGet('module')),
                'source_module' => trim((string) $this->request->getGet('source_module')),
                'target_module' => trim((string) $this->request->getGet('target_module')),
                'document_type' => trim((string) $this->request->getGet('document_type')),
                'transfer_status' => trim((string) $this->request->getGet('transfer_status')),
                'approval_status' => trim((string) $this->request->getGet('approval_status')),
                'visible_document_ids' => $this->visibleDmsDocumentIds(),
            );
            return $this->jsonSuccess(array('exchange_log' => $this->moduleDocumentModel()->getExchangeLog($filters, 150)), 200, 'Module exchange log loaded.');
        });
    }

    public function save()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.upload', 'module_document_save');
            if ($denied !== null) { return $denied; }

            $payload = $this->collectPostPayload();
            $file = $this->request->getFile('file');
            if (!$file || !$file->isValid()) { $file = $this->request->getFile('document_file'); }

            $result = $this->moduleDocumentModel()->saveFromModule($payload, $file);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to save document.'), (int) ($result['status'] ?? 400));
            }
            return $this->jsonSuccess($result, 200, 'Document saved into DMS.');
        });
    }

    public function register()
    {
        return $this->save();
    }



    public function updateMetadata()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? $payload['id'] ?? 0);
            if ($documentId <= 0) { return $this->jsonError('Document ID is required.'); }

            $denied = $this->requireDmsPermission('dms.documents.edit', 'module_document_update_metadata', $documentId);
            if ($denied !== null) { return $denied; }
            $denied = $this->requireDocumentPermission($documentId, 'edit', 'module_document_update_metadata');
            if ($denied !== null) { return $denied; }

            $result = $this->moduleDocumentModel()->updateMetadata($documentId, $payload);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to update document metadata.'), (int) ($result['status'] ?? 400));
            }
            return $this->jsonSuccess($result, 200, 'Document metadata updated.');
        });
    }

    public function newVersion()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? $payload['id'] ?? 0);
            if ($documentId <= 0) { return $this->jsonError('Document ID is required.'); }

            $denied = $this->requireDmsPermission('dms.documents.upload', 'module_document_new_version', $documentId);
            if ($denied !== null) { return $denied; }
            $denied = $this->requireDocumentPermission($documentId, 'edit', 'module_document_new_version');
            if ($denied !== null) { return $denied; }

            $file = $this->request->getFile('file');
            if (!$file || !$file->isValid()) { $file = $this->request->getFile('document_file'); }

            $result = $this->moduleDocumentModel()->uploadNewVersion($documentId, $payload, $file);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to upload new version.'), (int) ($result['status'] ?? 400));
            }
            return $this->jsonSuccess($result, 200, 'New document version uploaded.');
        });
    }

    public function moveToTrash()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? $payload['id'] ?? 0);
            if ($documentId <= 0) { return $this->jsonError('Document ID is required.'); }

            $denied = $this->requireDmsPermission('dms.documents.manage', 'module_document_move_to_trash', $documentId);
            if ($denied !== null) { return $denied; }
            $denied = $this->requireDocumentPermission($documentId, 'manage', 'module_document_move_to_trash');
            if ($denied !== null) { return $denied; }

            $result = $this->moduleDocumentModel()->moveToTrash($documentId, (string) ($payload['reason'] ?? $payload['delete_reason'] ?? ''));
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to move document to trash.'), (int) ($result['status'] ?? 400));
            }
            return $this->jsonSuccess($result, 200, 'Document moved to trash.');
        });
    }

    public function restore()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? $payload['id'] ?? 0);
            if ($documentId <= 0) { return $this->jsonError('Document ID is required.'); }

            $denied = $this->requireDmsPermission('dms.documents.manage', 'module_document_restore', $documentId);
            if ($denied !== null) { return $denied; }
            $denied = $this->requireDocumentPermission($documentId, 'manage', 'module_document_restore');
            if ($denied !== null) { return $denied; }

            $result = $this->moduleDocumentModel()->restoreFromTrash($documentId, (string) ($payload['reason'] ?? ''));
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to restore document.'), (int) ($result['status'] ?? 400));
            }
            return $this->jsonSuccess($result, 200, 'Document restored.');
        });
    }

    public function permanentDelete()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? $payload['id'] ?? 0);
            if ($documentId <= 0) { return $this->jsonError('Document ID is required.'); }

            $denied = $this->requireDmsPermission('dms.documents.manage', 'module_document_permanent_delete', $documentId);
            if ($denied !== null) { return $denied; }
            $denied = $this->requireDocumentPermission($documentId, 'manage', 'module_document_permanent_delete');
            if ($denied !== null) { return $denied; }

            $result = $this->moduleDocumentModel()->permanentDelete($documentId, (string) ($payload['reason'] ?? $payload['delete_reason'] ?? ''));
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to permanently delete document.'), (int) ($result['status'] ?? 400));
            }
            return $this->jsonSuccess($result, 200, 'Document permanently deleted.');
        });
    }














    public function preview($documentId = null)
    {
        $denied = $this->requireDmsPermission('dms.documents.preview', 'module_document_preview', (int) $documentId);
        if ($denied !== null) { return $denied; }
        $denied = $this->requireDocumentPermission((int) $documentId, 'preview', 'module_document_preview');
        if ($denied !== null) { return $denied; }

        $file = $this->moduleDocumentModel()->getReadableFile((int) $documentId);
        if (empty($file['success'])) {
            return $this->jsonError((string) ($file['message'] ?? 'Preview file not found.'), (int) ($file['status'] ?? 404));
        }
        $this->moduleDocumentModel()->auditDocumentView((int) $documentId, 'previewed');
        return $this->response
            ->setHeader('Content-Type', (string) ($file['mime_type'] ?? 'application/octet-stream'))
            ->setHeader('Content-Disposition', 'inline; filename="' . addslashes((string) ($file['file_name'] ?? 'document')) . '"')
            ->setBody(file_get_contents((string) $file['absolute_path']));
    }

    public function download($documentId = null)
    {
        $denied = $this->requireDmsPermission('dms.documents.download', 'module_document_download', (int) $documentId);
        if ($denied !== null) { return $denied; }
        $denied = $this->requireDocumentPermission((int) $documentId, 'download', 'module_document_download');
        if ($denied !== null) { return $denied; }

        $file = $this->moduleDocumentModel()->getReadableFile((int) $documentId);
        if (empty($file['success'])) {
            return $this->jsonError((string) ($file['message'] ?? 'Download file not found.'), (int) ($file['status'] ?? 404));
        }
        $this->moduleDocumentModel()->auditDocumentView((int) $documentId, 'downloaded');
        return $this->response->download((string) $file['absolute_path'], null)->setFileName((string) ($file['file_name'] ?? basename((string) $file['absolute_path'])));
    }
}
