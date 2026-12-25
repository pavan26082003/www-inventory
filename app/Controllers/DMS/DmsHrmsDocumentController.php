<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsHrmsDocumentModel;

/**
 * Backward-compatible HRMS document registry controller.
 *
 * HRMS owns offer/appointment/onboarding generation. DMS remains multi-module and
 * this endpoint keeps HRMS-specific save/inspect calls working.
 * PHP 7.4.33 compatible.
 */
class DmsHrmsDocumentController extends DmsBaseController
{
    /** @var DmsHrmsDocumentModel */
    protected $hrmsDocumentModel;

    protected function hrmsDocumentModel()
    {
        if (!$this->hrmsDocumentModel) {
            $this->hrmsDocumentModel = new DmsHrmsDocumentModel();
        }
        return $this->hrmsDocumentModel;
    }

    public function index()
    {
        return $this->data();
    }

    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.view', 'hrms_documents_view');
            if ($denied !== null) {
                return $denied;
            }

            $filters = array(
                'search' => trim((string) $this->request->getGet('search')),
                'record_type' => trim((string) $this->request->getGet('record_type')),
                'record_no' => trim((string) ($this->request->getGet('record_no') ?: $this->request->getGet('employee_code'))),
                'document_type' => trim((string) $this->request->getGet('document_type')),
                'status' => trim((string) $this->request->getGet('status')),
                'from_date' => trim((string) $this->request->getGet('from_date')),
                'to_date' => trim((string) $this->request->getGet('to_date')),
                'visible_document_ids' => $this->visibleDmsDocumentIds(),
            );

            return $this->jsonSuccess($this->hrmsDocumentModel()->getRegistryData($filters), 200, 'HRMS documents loaded.');
        });
    }

    public function document($documentId = null)
    {
        return $this->safeJson(function () use ($documentId) {
            $documentId = (int) $documentId;
            $denied = $this->requireDmsPermission('dms.documents.view', 'hrms_document_view', $documentId);
            if ($denied !== null) {
                return $denied;
            }

            $document = $this->hrmsDocumentModel()->getDocument($documentId);
            if (empty($document)) {
                return $this->jsonError('HRMS document not found.', 404);
            }

            return $this->jsonSuccess(array('document' => $document), 200, 'HRMS document loaded.');
        });
    }

    public function versions($documentId = null)
    {
        return $this->safeJson(function () use ($documentId) {
            $documentId = (int) $documentId;
            $denied = $this->requireDmsPermission('dms.versions.view', 'hrms_document_versions', $documentId);
            if ($denied !== null) {
                return $denied;
            }

            $document = $this->hrmsDocumentModel()->getDocument($documentId);
            if (empty($document)) {
                return $this->jsonError('HRMS document not found.', 404);
            }

            return $this->jsonSuccess(array(
                'document' => $document,
                'versions' => $this->hrmsDocumentModel()->getVersions($documentId),
            ), 200, 'Version history loaded.');
        });
    }

    public function save()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.upload', 'hrms_document_save');
            if ($denied !== null) { return $denied; }

            $payload = $this->collectPostPayload();
            $file = $this->request->getFile('file');
            if (!$file || !$file->isValid()) {
                $file = $this->request->getFile('document_file');
            }

            $result = $this->hrmsDocumentModel()->saveFromHrms($payload, $file);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to save HRMS document.'), (int) ($result['status'] ?? 400));
            }

            return $this->jsonSuccess($result, 200, 'HRMS document saved into DMS.');
        });
    }

    public function register()
    {
        return $this->save();
    }

    public function preview($documentId = null)
    {
        $documentId = (int) $documentId;
        $denied = $this->requireDmsPermission('dms.documents.preview', 'hrms_document_preview', $documentId);
        if ($denied !== null) {
            return $denied;
        }

        $file = $this->hrmsDocumentModel()->getReadableFile($documentId);
        if (empty($file['success'])) {
            return $this->jsonError((string) ($file['message'] ?? 'Preview file not found.'), (int) ($file['status'] ?? 404));
        }

        $this->hrmsDocumentModel()->auditDocumentView($documentId, 'previewed');

        return $this->response
            ->setHeader('Content-Type', (string) ($file['mime_type'] ?? 'application/octet-stream'))
            ->setHeader('Content-Disposition', 'inline; filename="' . addslashes((string) ($file['file_name'] ?? 'document')) . '"')
            ->setBody(file_get_contents((string) $file['absolute_path']));
    }

    public function download($documentId = null)
    {
        $documentId = (int) $documentId;
        $denied = $this->requireDmsPermission('dms.documents.download', 'hrms_document_download', $documentId);
        if ($denied !== null) {
            return $denied;
        }

        $file = $this->hrmsDocumentModel()->getReadableFile($documentId);
        if (empty($file['success'])) {
            return $this->jsonError((string) ($file['message'] ?? 'Download file not found.'), (int) ($file['status'] ?? 404));
        }

        $this->hrmsDocumentModel()->auditDocumentView($documentId, 'downloaded');

        return $this->response->download((string) $file['absolute_path'], null)->setFileName((string) ($file['file_name'] ?? basename((string) $file['absolute_path'])));
    }
}
