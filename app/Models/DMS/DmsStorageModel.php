<?php

namespace App\Models\Dms;

/**
 * Step 20 — Storage Cleanup / File Integrity / Backup Rules / Virus Scan Placeholder.
 *
 * This model deliberately keeps file-integrity, backup, quarantine and scan data
 * in dedicated tables instead of adding more columns to the already-wide
 * dms_documents table.
 *
 * PHP 7.4.33 compatible.
 */
class DmsStorageModel extends DmsBaseModel
{
    public function getCenterData()
    {
        return array(
            'stats' => $this->getStats(),
            'locations' => $this->getStorageLocations(),
            'integrity_snapshots' => $this->getIntegritySnapshots(25),
            'cleanup_jobs' => $this->getCleanupJobs(20),
            'cleanup_items' => $this->getCleanupItems(25),
            'backup_rules' => $this->getBackupRules(),
            'backup_runs' => $this->getBackupRuns(20),
            'virus_scan_jobs' => $this->getVirusScanJobs(25),
            'quarantine' => $this->getQuarantineItems(20),
            'events' => $this->getEvents(30),
            'capabilities' => $this->capabilities(),
        );
    }

    public function getStats()
    {
        $stats = array(
            'locations' => $this->safeCount('dms_storage_locations'),
            'integrity_ok' => $this->safeCountWhere('dms_file_integrity_snapshots', array('integrity_status' => 'verified')),
            'integrity_issues' => 0,
            'missing_files' => $this->safeCountWhere('dms_file_integrity_snapshots', array('exists_status' => 'missing')),
            'cleanup_issues' => $this->safeCountWhere('dms_storage_cleanup_items', array('action_status' => 'pending')),
            'backup_rules' => $this->safeCountWhere('dms_backup_rules', array('status' => 'active')),
            'backup_runs' => $this->safeCount('dms_backup_runs'),
            'virus_pending' => $this->safeCountWhere('dms_virus_scan_jobs', array('scan_status' => 'queued')),
            'virus_clean' => $this->safeCountWhere('dms_virus_scan_jobs', array('scan_status' => 'clean')),
            'threats' => $this->safeCountWhere('dms_virus_scan_jobs', array('threat_found' => 1)),
            'quarantined' => $this->safeCountWhere('dms_file_quarantine', array('quarantine_status' => 'quarantined')),
        );
        if ($this->tableExists('dms_file_integrity_snapshots')) {
            try {
                $stats['integrity_issues'] = (int) $this->dmsDb()->table('dms_file_integrity_snapshots')
                    ->whereNotIn('integrity_status', array('verified', 'pending'))
                    ->countAllResults();
            } catch (\Throwable $e) {
                $stats['integrity_issues'] = 0;
            }
        }
        return $stats;
    }

    public function getStorageLocations()
    {
        return $this->fetchRows('dms_storage_locations', 'storage_role', 'ASC', 50);
    }

    public function getIntegritySnapshots($limit = 25)
    {
        if (!$this->tableExists('dms_file_integrity_snapshots')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_file_integrity_snapshots s')
                ->select('s.*, d.document_title, d.title, d.file_name AS document_file_name')
                ->join('dms_documents d', 'd.id = s.document_id', 'left')
                ->orderBy('s.updated_at', 'DESC')
                ->orderBy('s.id', 'DESC')
                ->limit((int) $limit);
            return $builder->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS integrity snapshot fetch failed: ' . $e->getMessage());
            return array();
        }
    }

    public function getCleanupJobs($limit = 20)
    {
        return $this->fetchRows('dms_storage_cleanup_jobs', 'id', 'DESC', $limit);
    }

    public function getCleanupItems($limit = 25)
    {
        return $this->fetchRows('dms_storage_cleanup_items', 'id', 'DESC', $limit);
    }

    public function getBackupRules()
    {
        return $this->fetchRows('dms_backup_rules', 'rule_name', 'ASC', 50);
    }

    public function getBackupRuns($limit = 20)
    {
        return $this->fetchRows('dms_backup_runs', 'id', 'DESC', $limit);
    }

    public function getVirusScanJobs($limit = 25)
    {
        if (!$this->tableExists('dms_virus_scan_jobs')) { return array(); }
        try {
            return $this->dmsDb()->table('dms_virus_scan_jobs v')
                ->select('v.*, d.document_title, d.title, d.file_name AS document_file_name')
                ->join('dms_documents d', 'd.id = v.document_id', 'left')
                ->orderBy('v.id', 'DESC')
                ->limit((int) $limit)
                ->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS virus scan jobs fetch failed: ' . $e->getMessage());
            return array();
        }
    }

    public function getQuarantineItems($limit = 20)
    {
        return $this->fetchRows('dms_file_quarantine', 'id', 'DESC', $limit);
    }

    public function getEvents($limit = 30)
    {
        return $this->fetchRows('dms_storage_events', 'id', 'DESC', $limit);
    }

    public function capabilities()
    {
        return array(
            'hash_file_available' => function_exists('hash_file') ? 1 : 0,
            'recursive_iterator_available' => class_exists('RecursiveIteratorIterator') ? 1 : 0,
            'fileinfo_available' => function_exists('finfo_open') ? 1 : 0,
            'mock_virus_scanner' => 1,
            'real_virus_scanner' => 0,
            'backup_manifest_mode' => 1,
            'safe_cleanup_mode' => 'dry_run_by_default',
        );
    }

    public function runIntegrityCheck($limit = 50)
    {
        $limit = max(1, min(250, (int) $limit));
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'dms_documents table is missing.');
        }
        $job = $this->startJob('integrity_check', 1);
        $checked = 0;
        $issues = 0;
        try {
            $rows = $this->dmsDb()->table('dms_documents')
                ->orderBy('id', 'DESC')
                ->limit($limit)
                ->get()->getResultArray();
            foreach ($rows as $doc) {
                $paths = $this->documentCandidatePaths($doc);
                if (empty($paths)) {
                    $this->insertCleanupItem($job['id'], array(
                        'document_id' => (int) ($doc['id'] ?? 0),
                        'source_table' => 'dms_documents',
                        'issue_type' => 'no_file_path_available',
                        'issue_severity' => 'low',
                        'recommended_action' => 'Review document metadata and attach a physical file if required.',
                    ));
                    $issues++;
                    continue;
                }
                foreach ($paths as $path) {
                    $checked++;
                    $result = $this->verifyPath((int) ($doc['id'] ?? 0), $path);
                    if (!empty($result['issue'])) {
                        $issues++;
                        $this->insertCleanupItem($job['id'], array(
                            'document_id' => (int) ($doc['id'] ?? 0),
                            'source_table' => 'dms_documents',
                            'file_path' => $path,
                            'issue_type' => (string) $result['issue'],
                            'issue_severity' => (string) ($result['severity'] ?? 'medium'),
                            'recommended_action' => (string) ($result['recommended_action'] ?? 'Review file storage path.'),
                            'details_json' => json_encode($result),
                        ));
                    }
                }
            }
            $this->finishJob($job['id'], 'completed', $checked, $issues, 0, array('mode' => 'integrity_check', 'limit' => $limit));
            $this->logStorageEvent('integrity_check_completed', 'File integrity check completed', 'info', null, $job['job_no'], null, array('checked' => $checked, 'issues' => $issues));
            return array('success' => true, 'message' => 'Integrity check completed.', 'job_no' => $job['job_no'], 'checked' => $checked, 'issues' => $issues);
        } catch (\Throwable $e) {
            $this->finishJob($job['id'], 'failed', $checked, $issues, 0, array('error' => $e->getMessage()));
            log_message('error', 'DMS integrity check failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Integrity check failed: ' . $e->getMessage());
        }
    }

    public function runOrphanScan($limit = 200)
    {
        $limit = max(1, min(1000, (int) $limit));
        $job = $this->startJob('orphan_file_scan', 1);
        $checked = 0;
        $issues = 0;
        try {
            $known = $this->knownPathHashes();
            $files = $this->scanKnownDirectories($limit);
            foreach ($files as $file) {
                $checked++;
                $hash = $this->normalizePathHash($file);
                if (!isset($known[$hash])) {
                    $issues++;
                    $this->insertCleanupItem($job['id'], array(
                        'document_id' => null,
                        'source_table' => 'filesystem',
                        'file_path' => $file,
                        'issue_type' => 'orphan_file',
                        'issue_severity' => 'medium',
                        'recommended_action' => 'Link to a DMS document or move to quarantine/archive after approval.',
                        'details_json' => json_encode(array('bytes' => is_file($file) ? filesize($file) : 0)),
                    ));
                }
            }
            $this->finishJob($job['id'], 'completed', $checked, $issues, 0, array('mode' => 'dry_run_orphan_scan'));
            $this->logStorageEvent('orphan_scan_completed', 'Orphan file scan completed', 'warning', null, $job['job_no'], null, array('checked' => $checked, 'issues' => $issues));
            return array('success' => true, 'message' => 'Orphan scan completed in dry-run mode.', 'job_no' => $job['job_no'], 'checked' => $checked, 'issues' => $issues);
        } catch (\Throwable $e) {
            $this->finishJob($job['id'], 'failed', $checked, $issues, 0, array('error' => $e->getMessage()));
            return array('success' => false, 'message' => 'Orphan scan failed: ' . $e->getMessage());
        }
    }

    public function runVirusScan($limit = 50)
    {
        $limit = max(1, min(250, (int) $limit));
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'dms_documents table is missing.');
        }

        $malwareEnabled = false;
        $clamBinary = '';
        try {
            if (class_exists('\\Config\\DmsProcessing')) {
                $malwareEnabled = (bool) \Config\DmsProcessing::get('malware_scan_enabled', false);
                $clamBinary = trim((string) \Config\DmsProcessing::get('clamav_binary', ''));
            }
        } catch (\Throwable $e) {
            $malwareEnabled = false;
        }
        if (!$malwareEnabled || $clamBinary === '' || !is_file($clamBinary)) {
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'not_configured',
                'message' => 'Malware scanning is disabled or ClamAV is not configured. Mock clean scans are not allowed.',
            );
        }

        return array(
            'success' => false,
            'disabled' => true,
            'status' => 'use_processing_pipeline',
            'message' => 'Use the DMS processing queue malware step (DmsClamAvScanner) instead of the legacy storage mock scanner.',
        );
    }

    public function runBackupManifest($ruleKey = '')
    {
        $ruleKey = trim((string) $ruleKey);
        $rule = $this->backupRule($ruleKey);
        if (empty($rule)) {
            return array('success' => false, 'message' => 'Backup rule not found. Import Step 20 SQL first.');
        }
        $runNo = $this->newNumber('BKP');
        $now = $this->nowDateTime();
        $runId = 0;
        try {
            if ($this->tableExists('dms_backup_runs')) {
                $this->dmsDb()->table('dms_backup_runs')->insert(array(
                    'run_no' => $runNo,
                    'rule_key' => (string) $rule['rule_key'],
                    'run_status' => 'processing',
                    'started_at' => $now,
                    'requested_by_user_id' => $this->currentUserId(),
                    'requested_by_name' => $this->currentUserName(),
                    'created_at' => $now,
                ));
                $runId = (int) $this->dmsDb()->insertID();
            }

            $manifest = $this->buildBackupManifest((string) $rule['source_scope']);
            $dir = $this->storageWritablePath('dms_backups/manifests');
            $this->ensureDir($dir);
            $relative = 'writable/dms_backups/manifests/' . $runNo . '.json';
            $absolute = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $runNo . '.json';
            file_put_contents($absolute, json_encode($manifest, JSON_PRETTY_PRINT));
            $manifestHash = hash_file('sha256', $absolute);
            $totalFiles = count($manifest['files']);
            $totalBytes = (int) ($manifest['total_bytes'] ?? 0);

            if ($runId > 0) {
                $this->dmsDb()->table('dms_backup_runs')->where('id', $runId)->update(array(
                    'run_status' => 'completed',
                    'total_files' => $totalFiles,
                    'total_bytes' => $totalBytes,
                    'manifest_path' => $relative,
                    'manifest_hash' => $manifestHash,
                    'verification_status' => 'verified',
                    'completed_at' => $this->nowDateTime(),
                    'result_json' => json_encode(array('mode' => 'manifest_only', 'not_copied' => true)),
                    'updated_at' => $this->nowDateTime(),
                ));
            }
            if ($this->tableExists('dms_backup_rules')) {
                $this->dmsDb()->table('dms_backup_rules')->where('rule_key', (string) $rule['rule_key'])->update(array('last_run_at' => $this->nowDateTime(), 'updated_at' => $this->nowDateTime()));
            }
            $this->logStorageEvent('backup_manifest_created', 'Backup manifest created', 'info', null, null, $runNo, array('files' => $totalFiles, 'bytes' => $totalBytes, 'manifest_hash' => $manifestHash));
            return array('success' => true, 'message' => 'Backup manifest created. Production backup copy target can be configured later.', 'run_no' => $runNo, 'files' => $totalFiles, 'bytes' => $totalBytes, 'manifest_hash' => $manifestHash);
        } catch (\Throwable $e) {
            if ($runId > 0 && $this->tableExists('dms_backup_runs')) {
                $this->dmsDb()->table('dms_backup_runs')->where('id', $runId)->update(array('run_status' => 'failed', 'completed_at' => $this->nowDateTime(), 'result_json' => json_encode(array('error' => $e->getMessage()))));
            }
            return array('success' => false, 'message' => 'Backup manifest failed: ' . $e->getMessage());
        }
    }

    /**
     * Create manifest and copy files into writable/dms_backups/copies/{runNo}.
     *
     * @param string $ruleKey
     * @return array
     */
    public function runBackupCopy($ruleKey = '')
    {
        $manifestResult = $this->runBackupManifest($ruleKey);
        if (empty($manifestResult['success'])) {
            return $manifestResult;
        }
        $runNo = (string) ($manifestResult['run_no'] ?? '');
        if ($runNo === '') {
            return array('success' => false, 'message' => 'Backup run number missing.');
        }
        $manifestPath = $this->storageWritablePath('dms_backups/manifests') . DIRECTORY_SEPARATOR . $runNo . '.json';
        if (!is_file($manifestPath)) {
            return array('success' => false, 'message' => 'Backup manifest file not found.');
        }
        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (!is_array($manifest) || empty($manifest['files']) || !is_array($manifest['files'])) {
            return array('success' => false, 'message' => 'Backup manifest is empty or invalid.');
        }

        $copyRoot = $this->storageWritablePath('dms_backups/copies/' . $runNo);
        $this->ensureDir($copyRoot);
        $copied = 0;
        $failed = 0;
        $failures = array();
        foreach ($manifest['files'] as $fileMeta) {
            $rel = (string) ($fileMeta['path'] ?? $fileMeta['file_path'] ?? $fileMeta['storage_path'] ?? '');
            if ($rel === '') {
                $failed++;
                continue;
            }
            $src = $this->absolutePath($rel);
            if (!is_file($src)) {
                $failed++;
                $failures[] = $rel;
                continue;
            }
            $destRel = ltrim(str_replace(array('..', '\\'), array('', '/'), $rel), '/');
            $dest = rtrim($copyRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $destRel);
            $destDir = dirname($dest);
            $this->ensureDir($destDir);
            if (@copy($src, $dest)) {
                $copied++;
            } else {
                $failed++;
                $failures[] = $rel;
            }
        }

        if ($this->tableExists('dms_backup_runs')) {
            $this->dmsDb()->table('dms_backup_runs')->where('run_no', $runNo)->update(array(
                'verification_status' => $failed === 0 ? 'verified' : 'partial',
                'result_json' => json_encode(array(
                    'mode' => 'copy',
                    'not_copied' => false,
                    'copied' => $copied,
                    'failed' => $failed,
                    'copy_root' => 'writable/dms_backups/copies/' . $runNo,
                    'failures' => array_slice($failures, 0, 25),
                )),
                'updated_at' => $this->nowDateTime(),
            ));
        }

        return array(
            'success' => $copied > 0 || $failed === 0,
            'message' => 'Backup copy finished.',
            'run_no' => $runNo,
            'copied' => $copied,
            'failed' => $failed,
            'copy_root' => 'writable/dms_backups/copies/' . $runNo,
        );
    }

    public function quarantineDocument($documentId, $reason = '')
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Valid document ID is required.');
        }
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'dms_documents table is missing.');
        }
        try {
            $doc = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) { return array('success' => false, 'message' => 'Document not found.'); }
            $paths = $this->documentCandidatePaths($doc);
            $path = !empty($paths) ? $paths[0] : '';
            $absolute = $this->absolutePath($path);
            $quarantineNo = $this->newNumber('QRN');
            $quarantinePath = '';
            if ($path !== '' && is_file($absolute)) {
                $dir = $this->storageWritablePath('dms_quarantine');
                $this->ensureDir($dir);
                $target = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $quarantineNo . '_' . basename($absolute);
                if (@copy($absolute, $target)) {
                    $quarantinePath = 'writable/dms_quarantine/' . basename($target);
                }
            }
            if ($this->tableExists('dms_file_quarantine')) {
                $this->dmsDb()->table('dms_file_quarantine')->insert(array(
                    'quarantine_no' => $quarantineNo,
                    'document_id' => $documentId,
                    'original_path' => $path,
                    'quarantine_path' => $quarantinePath,
                    'quarantine_reason' => $reason !== '' ? $reason : 'Manual DMS quarantine action',
                    'quarantine_status' => 'quarantined',
                    'details_json' => json_encode(array('copied' => $quarantinePath !== '', 'source_exists' => is_file($absolute))),
                    'created_by_user_id' => $this->currentUserId(),
                    'created_by_name' => $this->currentUserName(),
                    'created_at' => $this->nowDateTime(),
                ));
            }
            $this->logStorageEvent('document_quarantined', 'Document quarantine record created', 'critical', $documentId, null, null, array('quarantine_no' => $quarantineNo, 'reason' => $reason));
            return array('success' => true, 'message' => 'Document quarantine record created.', 'quarantine_no' => $quarantineNo, 'quarantine_path' => $quarantinePath);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Unable to quarantine document: ' . $e->getMessage());
        }
    }

    private function fetchRows($table, $orderBy = 'id', $direction = 'DESC', $limit = 50)
    {
        if (!$this->tableExists($table)) { return array(); }
        try {
            return $this->dmsDb()->table($table)->orderBy($orderBy, $direction)->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS fetch rows failed for ' . $table . ': ' . $e->getMessage());
            return array();
        }
    }

    private function safeCount($table)
    {
        if (!$this->tableExists($table)) { return 0; }
        try { return (int) $this->dmsDb()->table($table)->countAllResults(); } catch (\Throwable $e) { return 0; }
    }

    private function safeCountWhere($table, array $where)
    {
        if (!$this->tableExists($table)) { return 0; }
        try { return (int) $this->dmsDb()->table($table)->where($where)->countAllResults(); } catch (\Throwable $e) { return 0; }
    }

    private function startJob($type, $dryRun = 1)
    {
        $jobNo = $this->newNumber('STG');
        $id = 0;
        if ($this->tableExists('dms_storage_cleanup_jobs')) {
            $this->dmsDb()->table('dms_storage_cleanup_jobs')->insert(array(
                'job_no' => $jobNo,
                'job_type' => $type,
                'job_status' => 'processing',
                'dry_run' => $dryRun ? 1 : 0,
                'started_at' => $this->nowDateTime(),
                'requested_by_user_id' => $this->currentUserId(),
                'requested_by_name' => $this->currentUserName(),
                'created_at' => $this->nowDateTime(),
            ));
            $id = (int) $this->dmsDb()->insertID();
        }
        return array('id' => $id, 'job_no' => $jobNo);
    }

    private function finishJob($jobId, $status, $checked, $issues, $fixed, array $summary)
    {
        if ($jobId <= 0 || !$this->tableExists('dms_storage_cleanup_jobs')) { return; }
        try {
            $this->dmsDb()->table('dms_storage_cleanup_jobs')->where('id', (int) $jobId)->update(array(
                'job_status' => $status,
                'total_checked' => (int) $checked,
                'issue_count' => (int) $issues,
                'fixed_count' => (int) $fixed,
                'completed_at' => $this->nowDateTime(),
                'summary_json' => json_encode($summary),
                'updated_at' => $this->nowDateTime(),
            ));
        } catch (\Throwable $e) { log_message('warning', 'DMS storage job finish failed: ' . $e->getMessage()); }
    }

    private function insertCleanupItem($jobId, array $data)
    {
        if ($jobId <= 0 || !$this->tableExists('dms_storage_cleanup_items')) { return false; }
        $payload = array(
            'job_id' => (int) $jobId,
            'document_id' => isset($data['document_id']) && (int) $data['document_id'] > 0 ? (int) $data['document_id'] : null,
            'item_type' => (string) ($data['item_type'] ?? 'file'),
            'source_table' => (string) ($data['source_table'] ?? ''),
            'file_path' => (string) ($data['file_path'] ?? ''),
            'issue_type' => (string) ($data['issue_type'] ?? 'unknown'),
            'issue_severity' => (string) ($data['issue_severity'] ?? 'medium'),
            'recommended_action' => (string) ($data['recommended_action'] ?? ''),
            'action_status' => (string) ($data['action_status'] ?? 'pending'),
            'details_json' => isset($data['details_json']) ? (string) $data['details_json'] : null,
            'created_at' => $this->nowDateTime(),
        );
        try { $this->dmsDb()->table('dms_storage_cleanup_items')->insert($payload); return true; }
        catch (\Throwable $e) { log_message('warning', 'DMS cleanup item insert failed: ' . $e->getMessage()); return false; }
    }

    private function verifyPath($documentId, $path)
    {
        $absolute = $this->absolutePath($path);
        $exists = is_file($absolute);
        $size = $exists ? (int) filesize($absolute) : 0;
        $hash = $exists && function_exists('hash_file') ? (string) hash_file('sha256', $absolute) : null;
        $ext = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        $mime = $exists ? $this->detectMime($absolute) : '';
        $status = $exists ? 'verified' : 'missing';
        $snapshot = array(
            'document_id' => $documentId > 0 ? $documentId : null,
            'storage_location_key' => $this->guessLocationKey($path),
            'file_path' => $path,
            'normalized_path_hash' => $this->normalizePathHash($path),
            'file_name' => basename((string) $path),
            'file_extension' => $ext,
            'mime_type' => $mime,
            'file_size_bytes' => $size,
            'sha256_hash' => $hash,
            'exists_status' => $exists ? 'exists' : 'missing',
            'integrity_status' => $status,
            'last_verified_at' => $this->nowDateTime(),
            'details_json' => json_encode(array('absolute_path_checked' => $absolute)),
            'updated_at' => $this->nowDateTime(),
        );
        $this->upsertSnapshot($snapshot);
        if (!$exists) {
            return array('issue' => 'missing_file', 'severity' => 'high', 'recommended_action' => 'Restore file from backup or update DMS file path.', 'path' => $path);
        }
        if ($size <= 0) {
            return array('issue' => 'zero_byte_file', 'severity' => 'high', 'recommended_action' => 'Replace corrupted file with a valid copy.', 'path' => $path);
        }
        return array('issue' => '', 'path' => $path, 'sha256_hash' => $hash, 'bytes' => $size);
    }

    private function upsertSnapshot(array $payload)
    {
        if (!$this->tableExists('dms_file_integrity_snapshots')) { return false; }
        try {
            $hash = (string) ($payload['normalized_path_hash'] ?? '');
            $existing = $this->dmsDb()->table('dms_file_integrity_snapshots')->select('id')->where('normalized_path_hash', $hash)->get()->getRowArray();
            if (!empty($existing)) {
                $this->dmsDb()->table('dms_file_integrity_snapshots')->where('id', (int) $existing['id'])->update($payload);
            } else {
                $payload['created_at'] = $this->nowDateTime();
                $this->dmsDb()->table('dms_file_integrity_snapshots')->insert($payload);
            }
            return true;
        } catch (\Throwable $e) {
            log_message('warning', 'DMS snapshot upsert failed: ' . $e->getMessage());
            return false;
        }
    }

    private function updateSnapshotScanStatus($documentId, $path, $status)
    {
        if (!$this->tableExists('dms_file_integrity_snapshots') || $path === '') { return; }
        try {
            $this->dmsDb()->table('dms_file_integrity_snapshots')
                ->where('normalized_path_hash', $this->normalizePathHash($path))
                ->update(array('scan_status' => $status, 'last_scan_at' => $this->nowDateTime(), 'updated_at' => $this->nowDateTime()));
        } catch (\Throwable $e) { /* ignore */ }
    }

    private function documentCandidatePaths(array $doc)
    {
        $keys = array('file_path', 'stored_file_path', 'storage_path', 'relative_path', 'preview_path', 'generated_html_path', 'generated_pdf_path');
        $paths = array();
        foreach ($keys as $key) {
            if (!empty($doc[$key])) { $paths[] = (string) $doc[$key]; }
        }
        if (!empty($doc['file_name'])) { $paths[] = (string) $doc['file_name']; }
        $out = array();
        foreach ($paths as $path) {
            $path = trim((string) $path);
            if ($path !== '' && !isset($out[$path])) { $out[$path] = $path; }
        }
        return array_values($out);
    }

    private function absolutePath($path)
    {
        $path = trim((string) $path);
        if ($path === '') { return ''; }
        if (preg_match('/^[A-Za-z]:[\\\/]/', $path) || strpos($path, '/') === 0 || strpos($path, '\\') === 0) { return $path; }
        $path = str_replace(array('\\', '/'), DIRECTORY_SEPARATOR, $path);
        $candidates = array();
        if (defined('FCPATH')) { $candidates[] = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $path; }
        if (defined('WRITEPATH')) { $candidates[] = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . preg_replace('/^writable[\\\/]/', '', $path); }
        $candidates[] = getcwd() . DIRECTORY_SEPARATOR . $path;
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) { return $candidate; }
        }
        return $candidates[0];
    }

    private function scanKnownDirectories($limit)
    {
        $dirs = array(
            $this->storageWritablePath('uploads/dms'),
            $this->storageWritablePath('dms/generated'),
            $this->storageWritablePath('dms_pdf'),
            $this->storageWritablePath('dms_backups/manifests'),
        );
        $files = array();
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) { continue; }
            try {
                $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
                foreach ($iterator as $file) {
                    if (count($files) >= $limit) { break 2; }
                    if ($file->isFile()) { $files[] = $file->getPathname(); }
                }
            } catch (\Throwable $e) { log_message('warning', 'DMS directory scan failed: ' . $e->getMessage()); }
        }
        return $files;
    }

    private function knownPathHashes()
    {
        $known = array();
        if (!$this->tableExists('dms_documents')) { return $known; }
        try {
            $rows = $this->dmsDb()->table('dms_documents')->select('id,file_path,stored_file_path,storage_path,relative_path,preview_path,generated_html_path,generated_pdf_path,file_name')->limit(5000)->get()->getResultArray();
            foreach ($rows as $doc) {
                foreach ($this->documentCandidatePaths($doc) as $path) {
                    $known[$this->normalizePathHash($path)] = true;
                    $known[$this->normalizePathHash($this->absolutePath($path))] = true;
                }
            }
        } catch (\Throwable $e) { log_message('warning', 'DMS known paths fetch failed: ' . $e->getMessage()); }
        return $known;
    }

    private function buildBackupManifest($sourceScope)
    {
        $rows = array();
        $totalBytes = 0;
        if ($this->tableExists('dms_file_integrity_snapshots')) {
            try {
                $snapshots = $this->dmsDb()->table('dms_file_integrity_snapshots')->where('exists_status', 'exists')->limit(5000)->get()->getResultArray();
                foreach ($snapshots as $s) {
                    $rows[] = array(
                        'document_id' => (int) ($s['document_id'] ?? 0),
                        'file_path' => (string) ($s['file_path'] ?? ''),
                        'sha256_hash' => (string) ($s['sha256_hash'] ?? ''),
                        'file_size_bytes' => (int) ($s['file_size_bytes'] ?? 0),
                    );
                    $totalBytes += (int) ($s['file_size_bytes'] ?? 0);
                }
            } catch (\Throwable $e) { /* fallback below */ }
        }
        if (empty($rows) && $this->tableExists('dms_documents')) {
            try {
                $docs = $this->dmsDb()->table('dms_documents')->orderBy('id', 'DESC')->limit(500)->get()->getResultArray();
                foreach ($docs as $doc) {
                    foreach ($this->documentCandidatePaths($doc) as $path) {
                        $absolute = $this->absolutePath($path);
                        $size = is_file($absolute) ? (int) filesize($absolute) : 0;
                        $rows[] = array('document_id' => (int) ($doc['id'] ?? 0), 'file_path' => $path, 'sha256_hash' => is_file($absolute) ? hash_file('sha256', $absolute) : '', 'file_size_bytes' => $size);
                        $totalBytes += $size;
                    }
                }
            } catch (\Throwable $e) { /* ignore */ }
        }
        return array('generated_at' => $this->nowDateTime(), 'source_scope' => $sourceScope, 'total_files' => count($rows), 'total_bytes' => $totalBytes, 'files' => $rows);
    }

    private function backupRule($ruleKey)
    {
        if (!$this->tableExists('dms_backup_rules')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_backup_rules')->where('status', 'active');
            if ($ruleKey !== '') { $builder->where('rule_key', $ruleKey); }
            return $builder->orderBy('id', 'ASC')->get()->getRowArray() ?: array();
        } catch (\Throwable $e) { return array(); }
    }

    private function logStorageEvent($key, $title, $severity = 'info', $documentId = null, $jobNo = null, $runNo = null, array $payload = array())
    {
        if (!$this->tableExists('dms_storage_events')) { return false; }
        try {
            $json = json_encode($payload);
            $this->dmsDb()->table('dms_storage_events')->insert(array(
                'event_key' => $key,
                'event_title' => $title,
                'document_id' => $documentId ? (int) $documentId : null,
                'job_no' => $jobNo,
                'run_no' => $runNo,
                'severity' => $severity,
                'status' => 'logged',
                'event_json' => $json,
                'event_hash' => hash('sha256', $key . $title . $json . $this->nowDateTime()),
                'created_by_user_id' => $this->currentUserId(),
                'created_by_name' => $this->currentUserName(),
                'created_at' => $this->nowDateTime(),
            ));
            return true;
        } catch (\Throwable $e) { return false; }
    }

    private function detectMime($absolute)
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $absolute);
                finfo_close($finfo);
                return (string) $mime;
            }
        }
        return 'application/octet-stream';
    }

    private function guessLocationKey($path)
    {
        $p = strtolower((string) $path);
        if (strpos($p, 'quarantine') !== false) { return 'local_quarantine'; }
        if (strpos($p, 'backup') !== false) { return 'local_backup_manifest'; }
        if (strpos($p, 'generated') !== false || strpos($p, 'pdf') !== false) { return 'local_generated'; }
        return 'local_primary';
    }

    private function normalizePathHash($path)
    {
        $normalized = strtolower(str_replace('\\', '/', trim((string) $path)));
        return hash('sha256', $normalized);
    }

    private function storageWritablePath($relative)
    {
        $relative = trim((string) $relative, '/\\');
        if (defined('WRITEPATH')) { return rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $relative); }
        return getcwd() . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $relative);
    }

    private function ensureDir($dir)
    {
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    }

    private function newNumber($prefix)
    {
        try { $rand = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8)); }
        catch (\Throwable $e) { $rand = strtoupper(substr(md5(uniqid('', true)), 0, 8)); }
        return $prefix . '-' . date('Ymd-His') . '-' . $rand;
    }
}
