<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsPdfModel;

/**
 * Step 19 — PDF generation/export endpoints.
 * PHP 7.4.33 compatible.
 */
class DmsPdfController extends DmsBaseController
{
    /** @var DmsPdfModel */
    protected $pdfModel;

    public function __construct()
    {
        $this->pdfModel = new DmsPdfModel();
    }

    public function data()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('pdf_generation_center', 'View PDF Generation Center')) { return $deny; }
            return $this->jsonSuccess($this->pdfModel->getCenterData());
        });
    }

    public function generateDocument()
    {
        return $this->safeJson(function () {
            $payload = $this->collectPayload();
            $documentId = (int) ($payload['document_id'] ?? $payload['id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Valid document ID is required.', 422);
            }
            if ($deny = $this->requireDocumentPermission($documentId, 'download', 'Generate PDF')) { return $deny; }
            if ($deny = $this->requireDmsPermission('generate_pdf', 'Generate PDF', $documentId)) { return $deny; }

            $result = $this->pdfModel->generateDocumentPdf($documentId, array(
                'provider_key' => (string) ($payload['provider_key'] ?? ''),
                'queue_only' => !empty($payload['queue_only']) ? 1 : 0,
                'requested_from' => (string) ($payload['requested_from'] ?? 'document_library'),
            ));
            return $this->respondModelResult($result);
        });
    }

    public function generateCertificate()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('generate_pdf', 'Generate certificate PDF')) { return $deny; }
            $payload = $this->collectPayload();
            $certificateNo = (string) ($payload['certificate_no'] ?? $payload['signature_certificate_no'] ?? '');
            $result = $this->pdfModel->generateCertificatePdf($certificateNo, array(
                'provider_key' => (string) ($payload['provider_key'] ?? ''),
                'requested_from' => 'esign_certificate_center',
            ));
            return $this->respondModelResult($result);
        });
    }

    public function generateDisposalCertificate()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('generate_pdf', 'Generate disposal certificate PDF')) { return $deny; }
            $payload = $this->collectPayload();
            $requestId = (int) ($payload['disposal_request_id'] ?? $payload['request_id'] ?? 0);
            $result = $this->pdfModel->generateDisposalCertificatePdf($requestId, array(
                'provider_key' => (string) ($payload['provider_key'] ?? ''),
                'requested_from' => 'disposal_certificate_center',
            ));
            return $this->respondModelResult($result);
        });
    }

    public function processQueue()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('process_pdf_queue', 'Process PDF queue')) { return $deny; }
            $payload = $this->collectPayload();
            $limit = (int) ($payload['limit'] ?? 10);
            return $this->respondModelResult($this->pdfModel->processPendingJobs($limit));
        });
    }

    public function job($identifier)
    {
        return $this->safeJson(function () use ($identifier) {
            if ($deny = $this->requireDmsPermission('pdf_generation_center', 'View PDF job')) { return $deny; }
            $output = $this->pdfModel->getOutputByIdentifier($identifier);
            if (empty($output)) {
                return $this->jsonError('PDF job not found.', 404);
            }
            return $this->jsonSuccess(array('job' => $output));
        });
    }

    public function download($identifier)
    {
        $output = $this->pdfModel->getOutputByIdentifier($identifier);
        if (empty($output)) {
            return $this->response->setStatusCode(404)->setBody('PDF output not found.');
        }
        $documentId = (int) ($output['document_id'] ?? 0);
        if ($documentId > 0 && !$this->hasDocumentPermission($documentId, 'download')) {
            $this->logAccessDenied('download_pdf', $documentId, $this->userContext());
            return $this->response->setStatusCode(403)->setBody('Access denied.');
        }
        if (!$this->hasDmsPermission('download_pdf', $documentId)) {
            $this->logAccessDenied('download_pdf', $documentId, $this->userContext());
            return $this->response->setStatusCode(403)->setBody('Access denied.');
        }
        $absolute = $this->pdfModel->absoluteOutputPath($output);
        if ($absolute === '' || !is_file($absolute)) {
            return $this->response->setStatusCode(404)->setBody('PDF file is missing from storage.');
        }
        $name = preg_replace('/[^a-zA-Z0-9._-]+/', '_', (string) ($output['job_no'] ?? 'dms_document')) . '.pdf';
        return $this->response->download($absolute, null)->setFileName($name)->setContentType('application/pdf');
    }

    public function printView($identifier)
    {
        $output = $this->pdfModel->getOutputByIdentifier($identifier);
        if (empty($output)) {
            return $this->response->setStatusCode(404)->setBody('Print preview not found.');
        }
        $documentId = (int) ($output['document_id'] ?? 0);
        if ($documentId > 0 && !$this->hasDocumentPermission($documentId, 'preview')) {
            $this->logAccessDenied('print_pdf_preview', $documentId, $this->userContext());
            return $this->response->setStatusCode(403)->setBody('Access denied.');
        }
        $html = $this->pdfModel->printableHtml($output);
        return view('dms/pdf_print', array(
            'output' => $output,
            'html' => $html,
            'downloadUrl' => function_exists('base_url') ? base_url('dms/pdf-generation/download/' . rawurlencode((string) ($output['job_no'] ?? $identifier))) : '',
        ));
    }
}
