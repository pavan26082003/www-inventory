<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsStorageModel;

/**
 * Step 20 — Storage Cleanup / File Integrity / Backup Rules / Virus Scan Placeholder.
 * PHP 7.4.33 compatible.
 */
class DmsStorageController extends DmsBaseController
{
    /** @var DmsStorageModel */
    protected $storageModel;

    public function __construct()
    {
        $this->storageModel = new DmsStorageModel();
    }

    public function data()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('storage_center', 'View Storage Integrity Center')) { return $deny; }
            return $this->jsonSuccess($this->storageModel->getCenterData());
        });
    }

    public function integrityCheck()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('storage_integrity', 'Run File Integrity Check')) { return $deny; }
            $payload = $this->collectPayload();
            $limit = (int) ($payload['limit'] ?? 50);
            return $this->respondModelResult($this->storageModel->runIntegrityCheck($limit));
        });
    }

    public function orphanScan()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('storage_cleanup', 'Run Orphan File Scan')) { return $deny; }
            $payload = $this->collectPayload();
            $limit = (int) ($payload['limit'] ?? 200);
            return $this->respondModelResult($this->storageModel->runOrphanScan($limit));
        });
    }

    public function virusScan()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('storage_virus_scan', 'Run Virus Scan Placeholder')) { return $deny; }
            $payload = $this->collectPayload();
            $limit = (int) ($payload['limit'] ?? 50);
            return $this->respondModelResult($this->storageModel->runVirusScan($limit));
        });
    }

    public function backupRun()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('storage_backup', 'Run Backup Manifest')) { return $deny; }
            $payload = $this->collectPayload();
            $ruleKey = (string) ($payload['rule_key'] ?? '');
            return $this->respondModelResult($this->storageModel->runBackupManifest($ruleKey));
        });
    }

    public function quarantine()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('storage_quarantine', 'Quarantine Document')) { return $deny; }
            $payload = $this->collectPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            $reason = (string) ($payload['reason'] ?? 'Manual storage center quarantine');
            if ($documentId <= 0) {
                return $this->jsonError('Valid document ID is required.', 422);
            }
            if ($deny = $this->requireDocumentPermission($documentId, 'manage', 'Quarantine Document')) { return $deny; }
            return $this->respondModelResult($this->storageModel->quarantineDocument($documentId, $reason));
        });
    }
}
