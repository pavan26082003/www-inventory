<?php

namespace App\Controllers\Dms;

use App\Models\Dms\UploadDocumentsModel;

/**
 * DMS Upload Documents page controller.
 * PHP 7.4.33 compatible.
 */
class UploadDocumentsController extends DmsBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        $denied = $this->requireDmsPageAccess('upload-center');
        if ($denied !== null) {
            return $denied;
        }

        return $this->renderPagePartial('dms/pages/upload_documents');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPageAccess('upload-center');
            if ($denied !== null) {
                return $denied;
            }

            $model = new UploadDocumentsModel();
            $fileName = trim((string) $this->request->getGet('file_name'));
            $moduleName = trim((string) $this->request->getGet('module'));
            $recordId = trim((string) $this->request->getGet('record_id'));

            $payload = $model->getUploadBootstrap();

            if ($fileName !== '') {
                $payload['suggestions'] = $model->getSmartMetadataSuggestions($fileName, $moduleName !== '' ? $moduleName : null);
            }

            if ($moduleName !== '' && $recordId !== '') {
                $payload['linked_record'] = $model->getLinkedRecordPreview($moduleName, $recordId);
                $payload['quick_attach'] = $model->getQuickAttachContext($moduleName, $recordId);
            }

            $templateKey = trim((string) $this->request->getGet('template_key'));
            if ($templateKey !== '') {
                $payload['template_preview'] = $model->previewTemplateGeneration(
                    $templateKey,
                    $moduleName,
                    $recordId
                );
            }

            return $this->jsonSuccess($payload);
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function save()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.upload', 'document_metadata_save');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPostPayload();
            if (empty($payload)) {
                return $this->jsonError('No metadata provided.');
            }

            if (!empty($payload['metadata_fields']) && is_string($payload['metadata_fields'])) {
                $decoded = json_decode($payload['metadata_fields'], true);
                if (is_array($decoded)) {
                    $payload['metadata_fields'] = $decoded;
                }
            }

            $model = new UploadDocumentsModel();
            $result = $model->saveDocumentMetadata($payload);

            if (isset($result['success']) && $result['success'] === false) {
                return $this->jsonError(
                    (string) ($result['message'] ?? 'Unable to save document metadata.'),
                    (int) ($result['status'] ?? 400)
                );
            }

            return $this->jsonSuccess(is_array($result) ? $result : array('message' => 'Metadata saved.'));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function upload()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.upload', 'document_upload');
            if ($denied !== null) { return $denied; }
            $payload = $this->request->getPost();
            if (!is_array($payload)) {
                $payload = array();
            }
            if (empty($payload)) {
                $payload = $this->collectPostPayload();
            }

            $file = $this->request->getFile('file');

            if ($file && $file->isValid() && !$file->hasMoved()) {
                $payload['file'] = $file;
            }

            if (!empty($payload['metadata_fields']) && is_string($payload['metadata_fields'])) {
                $decoded = json_decode($payload['metadata_fields'], true);
                if (is_array($decoded)) {
                    $payload['metadata_fields'] = $decoded;
                }
            }

            if (empty($payload) && (!$file || !$file->isValid())) {
                return $this->jsonError('No upload data provided.');
            }

            $model = new UploadDocumentsModel();
            $result = $model->saveUploadedDocument($payload);

            if (isset($result['success']) && $result['success'] === false) {
                return $this->jsonError(
                    (string) ($result['message'] ?? 'Unable to upload document.'),
                    (int) ($result['status'] ?? 400)
                );
            }

            return $this->jsonSuccess(is_array($result) ? $result : array('message' => 'Document uploaded.'));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function metadataFields()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPageAccess('upload-center');
            if ($denied !== null) {
                return $denied;
            }

            $model = new UploadDocumentsModel();
            $documentType = trim((string) $this->request->getGet('document_type'));

            return $this->jsonSuccess($model->getMetadataFields($documentType));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function health()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPageAccess('upload-center');
            if ($denied !== null) {
                return $denied;
            }

            $model = new UploadDocumentsModel();

            return $this->jsonSuccess($model->getDmsHealthStatus());
        });
    }

    /**
     * Generate document from ERP template (no business calculations).
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function generateTemplate()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.upload', 'template_generate');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPostPayload();
            $model = new UploadDocumentsModel();

            if (empty($payload['template_key']) && !empty($payload['template_id'])) {
                $payload['template_key'] = $model->resolveTemplateKey((string) $payload['template_id']);
            }

            if (empty($payload['template_key'])) {
                return $this->jsonError('Template key is required.');
            }

            $result = $model->generateFromTemplate($payload);

            if (isset($result['success']) && $result['success'] === false) {
                return $this->jsonError((string) ($result['message'] ?? 'Template generation failed.'));
            }

            return $this->jsonSuccess(is_array($result) ? $result : array('message' => 'Document generated.'));
        });
    }

    /**
     * Preview merged template HTML (optionally with ERP record data).
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function templatePreview()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPageAccess('upload-center');
            if ($denied !== null) {
                return $denied;
            }

            $model = new UploadDocumentsModel();
            $templateKey = trim((string) ($this->request->getGet('template_key') ?: $this->request->getGet('template_id')));
            $moduleName = trim((string) ($this->request->getGet('module_name') ?: $this->request->getGet('module')));
            $recordId = trim((string) ($this->request->getGet('record_id') ?: $this->request->getGet('linked_record_id')));

            if ($templateKey === '') {
                return $this->jsonError('Template key is required.');
            }

            $result = $model->getTemplatePreviewHtml($templateKey, $moduleName, $recordId);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Template preview failed.'));
            }

            return $this->jsonSuccess($result);
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function suggestMetadata()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPageAccess('upload-center');
            if ($denied !== null) {
                return $denied;
            }

            $fileName = trim((string) $this->request->getGet('file_name'));
            $moduleName = trim((string) $this->request->getGet('module_name'));
            if ($moduleName === '') {
                $moduleName = trim((string) $this->request->getGet('module'));
            }
            $documentType = trim((string) $this->request->getGet('document_type'));

            if ($fileName === '' && $documentType === '') {
                return $this->jsonError('File name or document type is required.');
            }

            $model = new UploadDocumentsModel();
            if ($fileName !== '') {
                $result = $model->getSmartMetadataSuggestions($fileName, $moduleName !== '' ? $moduleName : null);
            } else {
                $result = array_merge(
                    $model->extractMockMetadata('', $documentType),
                    array('metadata_fields' => $model->getMetadataFields($documentType))
                );
            }

            return $this->jsonSuccess($result);
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function applySuggestions()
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

            $denied = $this->requireDmsPermission('dms.documents.edit', 'apply_metadata_suggestions', $documentId);
            if ($denied !== null) {
                return $denied;
            }

            $suggestions = isset($payload['suggestions']) ? $payload['suggestions'] : $payload;

            $model = new UploadDocumentsModel();
            $result = $model->applyAiSuggestions($documentId, is_array($suggestions) ? $suggestions : array());

            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Failed to apply suggestions.'));
            }

            return $this->jsonSuccess($result);
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveMetadata()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            $denied = $this->requireDmsPermission('dms.documents.edit', 'metadata_save', $documentId);
            if ($denied !== null) { return $denied; }

            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.');
            }

            $model = new UploadDocumentsModel();
            $result = $model->saveDocumentMetadataFields($documentId, $payload);

            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Failed to save metadata.'));
            }

            return $this->jsonSuccess($result);
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function linkedRecordPreview()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPageAccess('upload-center');
            if ($denied !== null) {
                return $denied;
            }

            $moduleName = trim((string) $this->request->getGet('module_name'));
            if ($moduleName === '') {
                $moduleName = trim((string) $this->request->getGet('module'));
            }
            $recordId = trim((string) $this->request->getGet('record_id'));

            if ($moduleName === '' || $recordId === '') {
                return $this->jsonError('Module and record_id are required.');
            }

            $model = new UploadDocumentsModel();

            return $this->jsonSuccess($model->getLinkedRecordPreview($moduleName, $recordId));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function bulkUpload()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.upload', 'bulk_upload');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPostPayload();
            $items = isset($payload['items']) && is_array($payload['items']) ? $payload['items'] : array();

            if (empty($items)) {
                $file = $this->request->getFile('file');
                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $single = $payload;
                    $single['file'] = $file;
                    $items = array($single);
                }
            }

            $model = new UploadDocumentsModel();
            return $this->respondModelResult($model->processBulkUpload($items));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function removeUploadQueueItem()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.upload', 'remove_upload_queue_item');
            if ($denied !== null) {
                return $denied;
            }

            $payload = $this->collectPostPayload();
            $index = (int) ($payload['queue_index'] ?? $payload['index'] ?? -1);

            return $this->jsonSuccess(array(
                'message' => 'Queue item removed.',
                'removed_index' => $index,
            ));
        });
    }
}
