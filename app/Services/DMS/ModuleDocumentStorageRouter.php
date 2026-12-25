<?php

namespace App\Services\Dms;

use App\Models\Erp\ModuleDocumentRefModel;

/**
 * Automatic document storage router for ERP modules.
 *
 * DMS enabled  → send file/metadata to DMS; module keeps only Document ID.
 * DMS disabled → module stores under its own company/module path; no DMS ID.
 *
 * Controllers must call this (or ModuleDmsAutoSync) — never mkdir manually.
 * PHP 7.4 compatible.
 */
class ModuleDocumentStorageRouter
{
    /** @var DmsIntegrationService */
    protected $dms;

    /** @var ModuleDocumentRefModel */
    protected $refs;

    public function __construct()
    {
        $this->dms = new DmsIntegrationService();
        $this->refs = new ModuleDocumentRefModel();
    }

    /**
     * @param int $companyId
     * @param int $branchId
     * @return bool
     */
    public function isDmsEnabled($companyId, $branchId = 0)
    {
        return $this->dms->isAvailable((int) $companyId, (int) $branchId);
    }

    /**
     * Store a module document using automatic DMS vs local routing.
     *
     * @param array $input Same keys as DmsIntegrationService::storeDocument
     * @return array{
     *   success:bool,document_storage:string,dms_document_id:?int,local_file_path:?string,
     *   dms_sync_status:string,dms_sync_error:?string,dms_synced_at:?string,message:string
     * }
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

        if ($companyId <= 0 || $module === '') {
            return $this->moduleResult(false, 'local', null, null, 'failed', 'company_id and source_module are required.', null);
        }

        $idem = trim((string) ($input['idempotency_key'] ?? ''));
        if ($idem === '') {
            $idem = ModuleDocumentRefModel::buildIdempotencyKey(
                $companyId,
                $module,
                $recordType,
                $recordId !== '' ? $recordId : $recordNo,
                $documentType
            );
        }

        if ($this->isDmsEnabled($companyId, $branchId)) {
            $result = $this->dms->storeDocument($input);
            $docId = (int) ($result['document_id'] ?? 0);
            $status = (string) ($result['sync_status'] ?? '');
            $ok = !empty($result['success']) && $docId > 0 && in_array($status, array('stored'), true);

            if ($ok) {
                $this->refs->upsert(array(
                    'brand_id' => $companyId,
                    'source_module' => $module,
                    'source_record_type' => $recordType,
                    'source_record_id' => $recordId !== '' ? $recordId : $recordNo,
                    'document_type' => $documentType,
                    'idempotency_key' => $idem,
                    'dms_document_id' => $docId,
                    'dms_document_no' => (string) ($result['document_no'] ?? ''),
                    'dms_version' => (string) ($result['version_no'] ?? $result['version'] ?? ''),
                    'sync_status' => 'synced',
                    'document_storage' => 'dms',
                    'local_file_path' => null,
                    'last_sync_error' => null,
                    'last_sync_at' => date('Y-m-d H:i:s'),
                ));

                return $this->moduleResult(
                    true,
                    'dms',
                    $docId,
                    null,
                    'synced',
                    (string) ($result['message'] ?? 'Document stored in DMS.'),
                    date('Y-m-d H:i:s'),
                    array(
                        'document_id' => $docId,
                        'document_no' => (string) ($result['document_no'] ?? ''),
                        'version' => (string) ($result['version_no'] ?? $result['version'] ?? ''),
                        'dms_enabled' => true,
                    )
                );
            }

            // DMS entitled but store failed — do NOT silently invent local storage as DMS.
            // Leave retry_pending so modules keep their generated temp and can retry.
            $err = (string) ($result['message'] ?? 'DMS store failed.');
            $this->refs->upsert(array(
                'brand_id' => $companyId,
                'source_module' => $module,
                'source_record_type' => $recordType,
                'source_record_id' => $recordId !== '' ? $recordId : $recordNo,
                'document_type' => $documentType,
                'idempotency_key' => $idem,
                'sync_status' => 'retry_pending',
                'document_storage' => 'dms',
                'last_sync_error' => substr($err, 0, 2000),
                'last_sync_at' => date('Y-m-d H:i:s'),
            ));

            return $this->moduleResult(false, 'dms', null, null, 'retry_pending', $err, date('Y-m-d H:i:s'), array(
                'dms_enabled' => true,
            ));
        }

        // DMS disabled / unavailable — source module owns storage.
        $local = $this->storeLocalModuleFile($input, $companyId, $module, $recordType, $recordNo, $documentType);
        if (empty($local['success'])) {
            $this->refs->upsert(array(
                'brand_id' => $companyId,
                'source_module' => $module,
                'source_record_type' => $recordType,
                'source_record_id' => $recordId !== '' ? $recordId : $recordNo,
                'document_type' => $documentType,
                'idempotency_key' => $idem,
                'dms_document_id' => null,
                'sync_status' => 'failed',
                'document_storage' => 'local',
                'last_sync_error' => (string) ($local['message'] ?? 'Local store failed'),
                'last_sync_at' => date('Y-m-d H:i:s'),
            ));
            return $this->moduleResult(false, 'local', null, null, 'failed', (string) ($local['message'] ?? 'Local store failed.'), null, array(
                'dms_enabled' => false,
            ));
        }

        $relative = (string) $local['relative_path'];
        $this->refs->upsert(array(
            'brand_id' => $companyId,
            'source_module' => $module,
            'source_record_type' => $recordType,
            'source_record_id' => $recordId !== '' ? $recordId : $recordNo,
            'document_type' => $documentType,
            'idempotency_key' => $idem,
            'dms_document_id' => null,
            'dms_document_no' => null,
            'dms_version' => null,
            'sync_status' => 'disabled',
            'document_storage' => 'local',
            'local_file_path' => $relative,
            'last_sync_error' => null,
            'last_sync_at' => date('Y-m-d H:i:s'),
        ));

        return $this->moduleResult(true, 'local', null, $relative, 'disabled', 'DMS disabled — stored in module local path.', date('Y-m-d H:i:s'), array(
            'dms_enabled' => false,
            'absolute_path' => (string) ($local['absolute_path'] ?? ''),
        ));
    }

    /**
     * Local fallback when DMS is disabled (same user/brand root, no DMS folder):
     * files/user/{userId}/{brandId}/{module}/{docType}/{recordNo}/{file}
     *
     * @return array{success:bool,relative_path?:string,absolute_path?:string,message?:string}
     */
    protected function storeLocalModuleFile(array $input, $companyId, $module, $recordType, $recordNo, $documentType)
    {
        $userId = (int) ($input['generated_by'] ?? $input['actor_user_id'] ?? $input['owner_user_id'] ?? $input['user_id'] ?? 0);
        if ($userId <= 0) {
            return array('success' => false, 'message' => 'Local module storage requires actor/owner user ID under files/user/{userId}/{brand}/...');
        }

        $moduleSeg = $this->seg($module !== '' ? strtolower($module) : 'general');
        $typeSeg = $this->seg($documentType !== '' ? $documentType : ($recordType !== '' ? $recordType : 'docs'));
        $recordSeg = $this->seg($recordNo !== '' ? $recordNo : ('REC-' . date('YmdHis')));

        $bytes = null;
        $extension = 'bin';
        $originalName = 'document.bin';

        if (!empty($input['file_path']) && is_file((string) $input['file_path'])) {
            $src = (string) $input['file_path'];
            $bytes = @file_get_contents($src);
            $extension = strtolower((string) pathinfo($src, PATHINFO_EXTENSION)) ?: 'bin';
            $originalName = basename($src);
        } elseif (!empty($input['binary']) && is_string($input['binary'])) {
            $bytes = (string) $input['binary'];
            $extension = preg_replace('/[^a-z0-9]+/i', '', (string) ($input['file_extension'] ?? 'pdf')) ?: 'pdf';
            $originalName = (string) ($input['file_name'] ?? ('document.' . $extension));
        } elseif (!empty($input['base64_file'])) {
            $encoded = trim((string) $input['base64_file']);
            if (preg_match('/^data:([^;]+);base64,(.*)$/', $encoded, $m)) {
                $encoded = (string) $m[2];
            }
            $bytes = base64_decode($encoded, true);
            $extension = preg_replace('/[^a-z0-9]+/i', '', (string) ($input['file_extension'] ?? 'pdf')) ?: 'pdf';
            $originalName = (string) ($input['file_name'] ?? ('document.' . $extension));
        } elseif (!empty($input['html_content'])) {
            $materialized = $this->dms->materializeHtmlDocument((string) $input['html_content'], preg_replace('/\s+/', '_', $documentType));
            if (!empty($materialized['path']) && is_file($materialized['path'])) {
                $bytes = @file_get_contents($materialized['path']);
                $extension = (string) ($materialized['extension'] ?? 'html');
                $originalName = basename((string) $materialized['path']);
            }
        }

        if ($bytes === null || $bytes === false || $bytes === '') {
            return array('success' => false, 'message' => 'No file content available for local module storage.');
        }

        $safeFile = preg_replace('/[^A-Za-z0-9._\-]+/', '_', pathinfo($originalName, PATHINFO_FILENAME));
        if ($safeFile === '') {
            $safeFile = 'document';
        }
        $safeFile .= '.' . $extension;

        $relativeDir = 'files/user/' . $userId . '/' . (int) $companyId . '/' . $moduleSeg . '/' . $typeSeg . '/' . $recordSeg;
        $relative = $relativeDir . '/' . $safeFile;
        $absoluteDir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
        if (!is_dir($absoluteDir) && !@mkdir($absoluteDir, 0755, true) && !is_dir($absoluteDir)) {
            return array('success' => false, 'message' => 'Unable to create module local storage directory.');
        }
        $absolute = $absoluteDir . DIRECTORY_SEPARATOR . $safeFile;
        if (@file_put_contents($absolute, $bytes) === false) {
            return array('success' => false, 'message' => 'Unable to write module local file.');
        }

        return array(
            'success' => true,
            'relative_path' => $relative,
            'absolute_path' => $absolute,
        );
    }

    /**
     * @param string $value
     * @return string
     */
    protected function seg($value)
    {
        $value = strtolower(trim(str_replace('\\', '/', (string) $value), '/'));
        $value = preg_replace('/[^a-z0-9._\-]+/i', '-', $value);
        $value = trim((string) $value, '-');
        return $value !== '' ? $value : 'general';
    }

    /**
     * @return array
     */
    protected function moduleResult($success, $storage, $dmsDocumentId, $localPath, $syncStatus, $message, $syncedAt, array $extra = array())
    {
        return array_merge(array(
            'success' => (bool) $success,
            'document_storage' => (string) $storage,
            'dms_document_id' => $dmsDocumentId !== null ? (int) $dmsDocumentId : null,
            'document_id' => $dmsDocumentId !== null ? (int) $dmsDocumentId : null,
            'local_file_path' => $localPath,
            'dms_sync_status' => (string) $syncStatus,
            'sync_status' => (string) $syncStatus,
            'dms_sync_error' => $success ? null : (string) $message,
            'dms_synced_at' => $syncedAt,
            'message' => (string) $message,
        ), $extra);
    }
}
