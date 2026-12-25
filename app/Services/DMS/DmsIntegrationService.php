<?php

namespace App\Services\Dms;

use App\Models\Dms\DmsModuleDocumentModel;
use App\Models\Erp\ModuleDocumentRefModel;
use App\Services\Erp\ModuleEntitlementService;
use Config\ErpIntegration;

/**
 * Central optional DMS integration for ERP modules.
 *
 * Business modules must call this service — never scatter DMS checks.
 * If DMS is not entitled for the company, all methods no-op safely.
 * Failures never throw to the caller (non-blocking).
 * PHP 7.4 compatible.
 */
class DmsIntegrationService
{
    /** @var ModuleEntitlementService */
    protected $entitlement;

    /** @var ModuleDocumentRefModel */
    protected $refs;

    public function __construct()
    {
        $this->entitlement = new ModuleEntitlementService();
        $this->refs = new ModuleDocumentRefModel();
    }

    /**
     * @param int $companyId
     * @return bool
     */
    public function isAvailable($companyId, $branchId = 0)
    {
        return $this->entitlement->hasDms((int) $companyId, (int) $branchId);
    }

    /**
     * Store or version a document in DMS when entitled.
     *
     * Expected $input keys:
     *  company_id / brand_id, source_module, source_record_type, source_record_id,
     *  source_record_number, document_type, title, classification/confidentiality,
     *  generated_by / actor_user_id, html_content | file_path | base64_file | binary,
     *  metadata (array), branch_id, department, create_version_if_exists (bool, default true)
     *
     * @param array $input
     * @return array sync result (never throws)
     */
    public function storeDocument(array $input)
    {
        $companyId = (int) ($input['company_id'] ?? $input['brand_id'] ?? 0);
        $branchId = (int) ($input['branch_id'] ?? 0);
        $module = strtoupper(trim((string) ($input['source_module'] ?? $input['module_name'] ?? '')));
        $recordType = trim((string) ($input['source_record_type'] ?? $input['record_type'] ?? ''));
        $recordId = (string) ($input['source_record_id'] ?? $input['record_id'] ?? '');
        $recordNo = trim((string) ($input['source_record_number'] ?? $input['record_no'] ?? $recordId));
        $documentType = trim((string) ($input['document_type'] ?? 'Document'));
        $title = trim((string) ($input['title'] ?? $input['document_title'] ?? $documentType));

        if ($companyId <= 0 || $module === '') {
            return $this->result('failed', 'company_id and source_module are required.', array());
        }

        if (!$this->isAvailable($companyId, $branchId)) {
            return $this->result('not_applicable', 'DMS is not enabled for this company.', array(
                'company_id' => $companyId,
                'dms_enabled' => false,
            ));
        }

        $idem = trim((string) ($input['idempotency_key'] ?? ''));
        if ($idem === '') {
            $idem = ModuleDocumentRefModel::buildIdempotencyKey($companyId, $module, $recordType, $recordId !== '' ? $recordId : $recordNo, $documentType);
        }

        // Idempotent short-circuit: already stored and caller did not request forced re-version
        $existingRef = $this->refs->findByIdempotency($companyId, $idem);
        $forceVersion = !empty($input['force_new_version']);
        if ($existingRef && (int) ($existingRef['dms_document_id'] ?? 0) > 0 && !$forceVersion
            && in_array((string) ($existingRef['sync_status'] ?? ''), array('stored'), true)
            && empty($input['html_content']) && empty($input['file_path']) && empty($input['base64_file']) && empty($input['binary'])) {
            return $this->result('stored', 'Document already synchronized.', array(
                'document_id' => (int) $existingRef['dms_document_id'],
                'document_no' => (string) ($existingRef['dms_document_no'] ?? ''),
                'version' => (string) ($existingRef['dms_version'] ?? ''),
                'status' => 'stored',
                'idempotent' => true,
            ));
        }

        // Carry forward known DMS Document ID for versioning (never create a sibling).
        if (empty($input['existing_document_id']) && empty($input['dms_document_id']) && !empty($existingRef['dms_document_id'])) {
            $input['existing_document_id'] = (int) $existingRef['dms_document_id'];
            $input['dms_document_id'] = (int) $existingRef['dms_document_id'];
        }

        $this->refs->upsert(array(
            'brand_id' => $companyId,
            'source_module' => $module,
            'source_record_type' => $recordType,
            'source_record_id' => $recordId !== '' ? $recordId : $recordNo,
            'document_type' => $documentType,
            'idempotency_key' => $idem,
            'sync_status' => 'pending',
            'last_sync_error' => null,
            'dms_document_id' => $existingRef['dms_document_id'] ?? null,
            'dms_document_no' => $existingRef['dms_document_no'] ?? null,
        ));

        try {
            $payload = $this->buildIngestPayload($input, $companyId, $branchId, $module, $recordType, $recordId, $recordNo, $documentType, $title);
            $file = null;

            // Prefer in-process DMS model (same app) — avoids session/HTTP deadlock.
            // HTTP path remains available for true remote DMS deployments.
            $useHttp = !empty($input['use_http']) || (getenv('DMS_INTEGRATION_HTTP') === '1');
            if ($useHttp) {
                $apiResult = $this->postViaHttp($payload, $input);
                if (empty($apiResult['success'])) {
                    return $this->markFailed($companyId, $idem, $module, $recordType, $recordId, $recordNo, $documentType, (string) ($apiResult['message'] ?? 'DMS API failed'), $apiResult);
                }
                $data = is_array($apiResult['data'] ?? null) ? $apiResult['data'] : $apiResult;
                return $this->markStored($companyId, $idem, $module, $recordType, $recordId, $recordNo, $documentType, $data);
            }

            if (!class_exists(DmsModuleDocumentModel::class)) {
                return $this->markFailed($companyId, $idem, $module, $recordType, $recordId, $recordNo, $documentType, 'DMS module model unavailable.');
            }

            // Temporary binary → temp file for UploadedFile-less path
            if (!empty($input['binary']) && is_string($input['binary'])) {
                $tmp = $this->writeTempBinary((string) $input['binary'], (string) ($input['file_extension'] ?? 'pdf'));
                if ($tmp !== '') {
                    $payload['file_path'] = $tmp;
                }
            }

            $model = new DmsModuleDocumentModel();
            $result = $model->saveFromModule($payload, $file);
            if (empty($result['success'])) {
                return $this->markFailed($companyId, $idem, $module, $recordType, $recordId, $recordNo, $documentType, (string) ($result['message'] ?? 'Unable to store in DMS.'), $result);
            }

            return $this->markStored($companyId, $idem, $module, $recordType, $recordId, $recordNo, $documentType, $result);
        } catch (\Throwable $e) {
            log_message('error', 'DmsIntegrationService::storeDocument failed: ' . $e->getMessage());
            return $this->markFailed($companyId, $idem, $module, $recordType, $recordId, $recordNo, $documentType, $e->getMessage());
        }
    }

    /**
     * Create a new version for an already-synced document (same Document ID).
     *
     * @param array $input must include existing dms_document_id OR source identity fields
     * @return array
     */
    public function createVersion(array $input)
    {
        $input['force_new_version'] = true;
        // saveFromModule already versions by module+type+record_no identity
        return $this->storeDocument($input);
    }

    /**
     * @param int $companyId
     * @param int $documentId
     * @return array|null
     */
    public function getDocument($companyId, $documentId)
    {
        $companyId = (int) $companyId;
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->isAvailable($companyId)) {
            return null;
        }
        try {
            $model = new DmsModuleDocumentModel();
            $doc = $model->getDocument($documentId);
            if (empty($doc)) {
                return null;
            }
            if ((int) ($doc['brand_id'] ?? 0) !== $companyId && (int) ($doc['brand_id'] ?? 0) > 0) {
                return null;
            }
            return $doc;
        } catch (\Throwable $e) {
            log_message('warning', 'DmsIntegrationService::getDocument failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Relative preview URL for existing View actions (session-authenticated).
     *
     * @return string|null
     */
    public function getPreviewReference($companyId, $documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->isAvailable((int) $companyId)) {
            return null;
        }
        return site_url('index.php/api/v1/dms/documents/' . $documentId . '/preview');
    }

    /**
     * @return string|null
     */
    public function getDownloadReference($companyId, $documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->isAvailable((int) $companyId)) {
            return null;
        }
        return site_url('index.php/api/v1/dms/documents/' . $documentId . '/download');
    }

    /**
     * @return array
     */
    public function getRelatedDocuments($companyId, $contextType, $contextId)
    {
        if (!$this->isAvailable((int) $companyId)) {
            return array();
        }
        try {
            $svc = new DocumentRelationshipService();
            if (method_exists($svc, 'listForContext')) {
                return $svc->listForContext((int) $companyId, (string) $contextType, (string) $contextId);
            }
            if (method_exists($svc, 'getRelated')) {
                return $svc->getRelated(array(
                    'brand_id' => (int) $companyId,
                    'context_type' => (string) $contextType,
                    'context_id' => (string) $contextId,
                ));
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DmsIntegrationService related docs failed: ' . $e->getMessage());
        }
        return array();
    }

    /**
     * Convert HTML letter body to a PDF file path (TCPDF when available).
     * Falls back to writing .html so DMS can still store content.
     *
     * @param string $html
     * @param string $basename
     * @return array{path:string,extension:string,mime:string}
     */
    public function materializeHtmlDocument($html, $basename = 'document')
    {
        $html = (string) $html;
        $basename = preg_replace('/[^a-zA-Z0-9_\-]+/', '_', (string) $basename);
        if ($basename === '') {
            $basename = 'document';
        }
        $dir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'dms_integration_tmp';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $tcpdf = APPPATH . 'ThirdParty/tcpdf/tcpdf.php';
        if (is_file($tcpdf)) {
            try {
                require_once $tcpdf;
                $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
                $pdf->SetCreator('ERP DMS Integration');
                $pdf->SetAuthor('ERP');
                $pdf->SetTitle($basename);
                $pdf->setPrintHeader(false);
                $pdf->setPrintFooter(false);
                $pdf->SetMargins(15, 15, 15);
                $pdf->SetAutoPageBreak(true, 15);
                $pdf->AddPage();
                $pdf->writeHTML($html, true, false, true, false, '');
                $path = $dir . DIRECTORY_SEPARATOR . $basename . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.pdf';
                $pdf->Output($path, 'F');
                if (is_file($path)) {
                    return array('path' => $path, 'extension' => 'pdf', 'mime' => 'application/pdf');
                }
            } catch (\Throwable $e) {
                log_message('warning', 'DMS HTML→PDF failed, falling back to HTML: ' . $e->getMessage());
            }
        }

        $path = $dir . DIRECTORY_SEPARATOR . $basename . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.html';
        file_put_contents($path, $html);
        return array('path' => $path, 'extension' => 'html', 'mime' => 'text/html');
    }

    /**
     * @return array
     */
    protected function buildIngestPayload(array $input, $companyId, $branchId, $module, $recordType, $recordId, $recordNo, $documentType, $title)
    {
        $confidentiality = (string) ($input['classification'] ?? $input['confidentiality'] ?? 'Internal');
        $payload = array(
            'module_name' => $module,
            'source_module' => $module,
            'brand_id' => (int) $companyId,
            'company_id' => (int) $companyId,
            'branch_id' => (int) $branchId,
            'record_type' => $recordType,
            'record_id' => $recordId,
            'record_no' => $recordNo !== '' ? $recordNo : (string) $recordId,
            'record_title' => (string) ($input['record_title'] ?? $title),
            'document_type' => $documentType,
            'document_title' => $title,
            'title' => $title,
            'confidentiality' => $confidentiality,
            'document_scope' => (string) ($input['document_scope'] ?? 'erp_record'),
            'source_type' => (string) ($input['source_type'] ?? 'module_auto_sync'),
            'status' => (string) ($input['status'] ?? 'Active'),
            'approval_status' => (string) ($input['approval_status'] ?? 'Approved'),
            'department' => (string) ($input['department'] ?? ''),
            'branch' => (string) ($input['branch'] ?? ''),
            'description' => (string) ($input['description'] ?? ''),
            'purpose' => (string) ($input['purpose'] ?? 'Official module document'),
            'actor_user_id' => (int) ($input['generated_by'] ?? $input['actor_user_id'] ?? 0),
            'owner_user_id' => (int) ($input['generated_by'] ?? $input['actor_user_id'] ?? $input['owner_user_id'] ?? 0),
            'uploaded_by_user_id' => (int) ($input['generated_by'] ?? $input['actor_user_id'] ?? $input['uploaded_by_user_id'] ?? 0),
            'user_id' => (int) ($input['generated_by'] ?? $input['actor_user_id'] ?? $input['user_id'] ?? 0),
            'subject_user_id' => (int) ($input['subject_user_id'] ?? $input['employee_user_id'] ?? 0),
        );

        $existingDocId = (int) ($input['existing_document_id'] ?? $input['dms_document_id'] ?? $input['document_id'] ?? 0);
        if ($existingDocId > 0) {
            $payload['existing_document_id'] = $existingDocId;
            $payload['dms_document_id'] = $existingDocId;
            $payload['document_id'] = $existingDocId;
        }

        if (!empty($input['html_content'])) {
            // Prefer PDF materialization for permanent archive quality.
            $materialized = $this->materializeHtmlDocument((string) $input['html_content'], preg_replace('/\s+/', '_', $documentType));
            if (($materialized['extension'] ?? '') === 'pdf' && is_file($materialized['path'])) {
                $payload['file_path'] = $materialized['path'];
            } else {
                $payload['html_content'] = (string) $input['html_content'];
            }
        }
        if (!empty($input['file_path'])) {
            $payload['file_path'] = (string) $input['file_path'];
        }
        if (!empty($input['base64_file'])) {
            $payload['base64_file'] = (string) $input['base64_file'];
        }
        if (!empty($input['metadata']) && is_array($input['metadata'])) {
            $payload['metadata'] = $input['metadata'];
        }
        if (!empty($input['allowed_modules']) && is_array($input['allowed_modules'])) {
            $payload['allowed_modules'] = $input['allowed_modules'];
        }
        if (!empty($input['target_module'])) {
            $payload['target_module'] = (string) $input['target_module'];
        }

        return $payload;
    }

    /**
     * @return array
     */
    protected function postViaHttp(array $payload, array $input)
    {
        $client = new DmsV1ApiClient();
        // JSON body with base64 or html; multipart left to future enhancement
        if (!empty($payload['file_path']) && is_file($payload['file_path'])) {
            $payload['base64_file'] = base64_encode((string) file_get_contents($payload['file_path']));
            unset($payload['file_path']);
        }
        $headersExtra = array(
            'X-ERP-API-Key' => ErpIntegration::moduleApiKey(),
            'X-Module-API-Key' => ErpIntegration::moduleApiKey(),
            'X-Dms-Source-Module' => (string) ($payload['source_module'] ?? ''),
        );
        if (method_exists($client, 'postWithHeaders')) {
            return $client->postWithHeaders('module-documents/save', $payload, $headersExtra);
        }
        return $client->post('module-documents/save', $payload);
    }

    /**
     * @return array
     */
    protected function markStored($companyId, $idem, $module, $recordType, $recordId, $recordNo, $documentType, array $data)
    {
        $docId = (int) ($data['document_id'] ?? 0);
        $docNo = (string) ($data['document_no'] ?? '');
        $version = (string) ($data['version_no'] ?? $data['version'] ?? '1');
        $this->refs->upsert(array(
            'brand_id' => $companyId,
            'source_module' => $module,
            'source_record_type' => $recordType,
            'source_record_id' => $recordId !== '' ? $recordId : $recordNo,
            'document_type' => $documentType,
            'idempotency_key' => $idem,
            'dms_document_id' => $docId,
            'dms_document_no' => $docNo,
            'dms_version' => $version,
            'document_storage' => 'dms',
            'local_file_path' => null,
            'sync_status' => 'stored',
            'last_sync_error' => null,
            'last_sync_at' => date('Y-m-d H:i:s'),
        ));

        return $this->result('stored', 'Document stored in DMS.', array(
            'document_id' => $docId,
            'document_no' => $docNo,
            'version' => $version,
            'version_no' => $version,
            'status' => 'stored',
            'document_storage' => 'dms',
            'dms_enabled' => true,
        ));
    }

    /**
     * @return array
     */
    protected function markFailed($companyId, $idem, $module, $recordType, $recordId, $recordNo, $documentType, $error, array $extra = array())
    {
        $this->refs->upsert(array(
            'brand_id' => $companyId,
            'source_module' => $module,
            'source_record_type' => $recordType,
            'source_record_id' => $recordId !== '' ? $recordId : $recordNo,
            'document_type' => $documentType,
            'idempotency_key' => $idem,
            'sync_status' => 'retry_pending',
            'last_sync_error' => substr((string) $error, 0, 2000),
            'last_sync_at' => date('Y-m-d H:i:s'),
        ));

        log_message('error', 'DMS sync retry_pending module=' . $module . ' record=' . $recordNo . ' err=' . $error);

        return $this->result('retry_pending', (string) $error, array_merge(array(
            'dms_enabled' => true,
            'status' => 'retry_pending',
        ), $extra));
    }

    /**
     * @return array
     */
    protected function result($syncStatus, $message, array $data)
    {
        return array_merge(array(
            'success' => in_array($syncStatus, array('stored', 'not_applicable'), true),
            'sync_status' => $syncStatus,
            'message' => $message,
        ), $data);
    }

    /**
     * @return string
     */
    protected function writeTempBinary($binary, $ext)
    {
        $ext = preg_replace('/[^a-z0-9]+/i', '', (string) $ext);
        if ($ext === '') {
            $ext = 'bin';
        }
        $dir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'dms_integration_tmp';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $path = $dir . DIRECTORY_SEPARATOR . 'bin_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (@file_put_contents($path, $binary) === false) {
            return '';
        }
        return $path;
    }
}
