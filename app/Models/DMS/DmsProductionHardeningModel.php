<?php

namespace App\Models\Dms;

/**
 * Step 21 — Production Hardening / Final QA / Integration Readiness.
 *
 * This model performs read-safe checks and writes only QA/run/history records.
 * It does not modify business documents or delete files.
 * PHP 7.4.33 compatible.
 */
class DmsProductionHardeningModel extends DmsBaseModel
{
    public function getCenterData()
    {
        return array(
            'stats' => $this->getStats(),
            'checklist' => $this->getChecklistItems(),
            'latest_smoke_results' => $this->getLatestResults('smoke', 25),
            'latest_integration_results' => $this->getLatestResults('integration', 25),
            'findings' => $this->getFindings(30),
            'integration_registry' => $this->getIntegrationRegistry(),
            'events' => $this->getEvents(30),
            'capabilities' => $this->capabilities(),
        );
    }

    public function getStats()
    {
        return array(
            'documents' => $this->safeCount('dms_documents'),
            'workflow_instances' => $this->safeCount('dms_workflow_instances'),
            'ocr_jobs' => $this->safeCount('dms_ocr_jobs'),
            'pdf_jobs' => $this->safeCount('dms_pdf_jobs'),
            'storage_findings' => $this->safeCount('dms_storage_cleanup_items'),
            'qa_runs' => $this->safeCount('dms_qa_test_runs'),
            'open_findings' => $this->safeCountWhere('dms_deployment_readiness_findings', array('finding_status' => 'open')),
            'blocking_findings' => $this->safeCountWhere('dms_deployment_readiness_findings', array('severity' => 'blocker', 'finding_status' => 'open')),
            'integration_modules' => $this->safeCountWhere('dms_module_integration_registry', array('status' => 'active')),
            'checklist_pending' => $this->safeCountWhere('dms_release_checklist_items', array('item_status' => 'pending')),
        );
    }

    public function capabilities()
    {
        return array(
            'php_version' => PHP_VERSION,
            'php_74_compatible_runtime' => version_compare(PHP_VERSION, '7.4.0', '>=') ? 1 : 0,
            'json_available' => function_exists('json_encode') ? 1 : 0,
            'hash_available' => function_exists('hash') ? 1 : 0,
            'openssl_available' => extension_loaded('openssl') ? 1 : 0,
            'file_uploads' => (string) ini_get('file_uploads'),
            'upload_max_filesize' => (string) ini_get('upload_max_filesize'),
            'post_max_size' => (string) ini_get('post_max_size'),
            'memory_limit' => (string) ini_get('memory_limit'),
        );
    }

    public function runSmokeTests()
    {
        $runId = $this->createRun('smoke', 'DMS Smoke Test Run');
        $tests = array();
        $tests[] = $this->assertTable($runId, 'dms_documents', 'Document master table');
        $tests[] = $this->assertColumns($runId, 'dms_documents', array('document_scope', 'source_type', 'lifecycle_status', 'security_level'), 'Lifecycle fields');
        $tests[] = $this->assertTable($runId, 'dms_workflow_instances', 'Workflow engine');
        $tests[] = $this->assertTable($runId, 'dms_document_versions', 'Version control');
        $tests[] = $this->assertTable($runId, 'dms_retention_rules', 'Retention rules');
        $tests[] = $this->assertTable($runId, 'dms_intake_channels', 'Ingestion foundation');
        $tests[] = $this->assertTable($runId, 'dms_processing_queue', 'Processing queue');
        $tests[] = $this->assertTable($runId, 'dms_ocr_results', 'OCR results store');
        $tests[] = $this->assertTable($runId, 'dms_ingestion_jobs', 'Ingestion jobs');
        $tests[] = $this->assertTable($runId, 'dms_erp_record_attachments', 'ERP attachment bridge');
        // Legacy mock OCR table (optional)
        if ($this->tableExists('dms_ocr_jobs')) {
            $tests[] = $this->assertTable($runId, 'dms_ocr_jobs', 'Legacy OCR jobs table');
        }
        $tests[] = $this->assertTable($runId, 'dms_search_events', 'Search tracking');
        $tests[] = $this->assertTable($runId, 'dms_report_catalog', 'Report catalog');
        $tests[] = $this->assertTable($runId, 'dms_roles', 'Role matrix');
        $tests[] = $this->assertTable($runId, 'dms_notification_rules', 'Notification rules');
        $tests[] = $this->assertTable($runId, 'dms_email_queue', 'Email delivery queue');
        $tests[] = $this->assertTable($runId, 'dms_esign_certificates', 'E-sign certificate center');
        $tests[] = $this->assertTable($runId, 'dms_preview_status_cache', 'Document viewer preview cache');
        $tests[] = $this->assertTable($runId, 'dms_pdf_jobs', 'PDF generation pipeline');
        $tests[] = $this->assertTable($runId, 'dms_storage_locations', 'Storage center');
        $tests[] = $this->assertTable($runId, 'dms_qa_test_runs', 'Production QA center');
        $this->finishRun($runId, $tests);
        $this->writeEvent('smoke_tests_completed', 'Smoke tests completed', $this->overallStatus($tests), array('total' => count($tests)));
        return array('success' => true, 'message' => 'Smoke tests completed.', 'data' => array('run_id' => $runId, 'results' => $tests, 'stats' => $this->getStats()));
    }

    public function runIntegrationChecks()
    {
        $runId = $this->createRun('integration', 'DMS ERP Integration Readiness Run');
        $modules = $this->getIntegrationRegistry();
        if (empty($modules)) {
            $modules = $this->fallbackIntegrationRegistry();
        }
        $results = array();
        foreach ($modules as $module) {
            $moduleKey = (string) ($module['module_key'] ?? 'unknown');
            $requiredTables = $this->requiredIntegrationTables($moduleKey);
            $missing = array();
            foreach ($requiredTables as $table) {
                if (!$this->tableExists($table)) { $missing[] = $table; }
            }
            $status = empty($missing) ? 'passed' : 'warning';
            $message = empty($missing)
                ? 'DMS bridge tables are ready. Add the embed panel inside the module page and test upload/link flows.'
                : 'Missing DMS bridge tables: ' . implode(', ', $missing);
            $results[] = $this->writeResult($runId, 'integration', $moduleKey, (string) ($module['module_name'] ?? $moduleKey), $status, $message, array('missing_tables' => $missing, 'module' => $module));
        }
        $this->finishRun($runId, $results);
        $this->writeEvent('integration_checks_completed', 'Integration readiness checks completed', $this->overallStatus($results), array('total' => count($results)));
        return array('success' => true, 'message' => 'Integration readiness checks completed.', 'data' => array('run_id' => $runId, 'results' => $results));
    }

    public function runSchemaCheck()
    {
        $runId = $this->createRun('schema', 'DMS Schema Readiness Check');
        $checks = array(
            array('dms_documents', array('id', 'document_scope', 'source_type', 'lifecycle_status', 'security_level')),
            array('dms_workflow_instances', array('id', 'document_id', 'workflow_status')),
            array('dms_workflow_tasks', array('id', 'document_id', 'task_status')),
            array('dms_document_versions', array('id', 'document_id', 'version_no')),
            array('dms_erp_record_attachments', array('id', 'module_name', 'record_type', 'record_no', 'document_id')),
            array('dms_pdf_jobs', array('id', 'job_no', 'job_status')),
            array('dms_file_integrity_snapshots', array('id', 'document_id', 'integrity_status')),
            array('dms_qa_test_runs', array('id', 'run_no', 'run_type', 'run_status')),
        );
        $results = array();
        foreach ($checks as $check) {
            $results[] = $this->assertColumns($runId, $check[0], $check[1], 'Schema: ' . $check[0]);
        }
        $this->finishRun($runId, $results);
        $this->writeDeploymentFindingsFromResults('schema', $results);
        $this->writeEvent('schema_check_completed', 'Schema readiness check completed', $this->overallStatus($results), array('total' => count($results)));
        return array('success' => true, 'message' => 'Schema check completed.', 'data' => array('run_id' => $runId, 'results' => $results));
    }

    public function runDeploymentChecklist()
    {
        $runId = $this->createRun('deployment', 'DMS Deployment Readiness Checklist');
        $results = array();
        foreach ($this->deploymentChecks() as $check) {
            $status = call_user_func($check['callback']) ? 'passed' : $check['failure_status'];
            $message = $status === 'passed' ? $check['passed'] : $check['failed'];
            $results[] = $this->writeResult($runId, 'deployment', $check['key'], $check['label'], $status, $message, array('criticality' => $check['criticality']));
            $this->upsertFinding($check['area'], $status === 'passed' ? 'info' : $check['severity'], $message, $status === 'passed' ? 'closed' : 'open', $check['key']);
        }
        $this->finishRun($runId, $results);
        $this->syncChecklistFromResults($results);
        $this->writeEvent('deployment_checklist_completed', 'Deployment checklist evaluated', $this->overallStatus($results), array('total' => count($results)));
        return array('success' => true, 'message' => 'Deployment checklist completed.', 'data' => array('run_id' => $runId, 'results' => $results, 'checklist' => $this->getChecklistItems(), 'findings' => $this->getFindings(30)));
    }

    public function createReleaseSnapshot(array $payload = array())
    {
        $snapshotNo = 'DMS-REL-' . date('Ymd-His');
        $data = array(
            'snapshot_no' => $snapshotNo,
            'release_label' => (string) ($payload['release_label'] ?? 'DMS Step 21 Readiness Release'),
            'snapshot_status' => 'created',
            'document_count' => $this->safeCount('dms_documents'),
            'open_findings' => $this->safeCountWhere('dms_deployment_readiness_findings', array('finding_status' => 'open')),
            'blocking_findings' => $this->safeCountWhere('dms_deployment_readiness_findings', array('severity' => 'blocker', 'finding_status' => 'open')),
            'snapshot_json' => json_encode(array('stats' => $this->getStats(), 'capabilities' => $this->capabilities())),
            'created_by_name' => $this->currentUserNameSafe(),
            'created_at' => date('Y-m-d H:i:s'),
        );
        if ($this->tableExists('dms_release_snapshots')) {
            try { $this->dmsDb()->table('dms_release_snapshots')->insert($data); } catch (\Throwable $e) { log_message('error', 'DMS release snapshot insert failed: ' . $e->getMessage()); }
        }
        $this->writeEvent('release_snapshot_created', 'Release snapshot created', 'completed', $data);
        return array('success' => true, 'message' => 'Release snapshot created.', 'data' => $data);
    }

    public function getChecklistItems()
    {
        if ($this->tableExists('dms_release_checklist_items')) {
            try {
                return $this->dmsDb()->table('dms_release_checklist_items')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
            } catch (\Throwable $e) { log_message('warning', 'DMS checklist fetch failed: ' . $e->getMessage()); }
        }
        return array();
    }

    public function getIntegrationRegistry()
    {
        if ($this->tableExists('dms_module_integration_registry')) {
            try {
                return $this->dmsDb()->table('dms_module_integration_registry')->where('status', 'active')->orderBy('sort_order', 'ASC')->get()->getResultArray();
            } catch (\Throwable $e) { log_message('warning', 'DMS integration registry fetch failed: ' . $e->getMessage()); }
        }
        return $this->fallbackIntegrationRegistry();
    }

    private function deploymentChecks()
    {
        return array(
            array('key' => 'schema_core_tables', 'label' => 'Core DMS schema imported', 'area' => 'database', 'criticality' => 'critical', 'severity' => 'blocker', 'failure_status' => 'failed', 'passed' => 'Core DMS tables are available.', 'failed' => 'Core DMS tables are missing. Import all DMS SQL files in order.', 'callback' => function () { return $this->tableExists('dms_documents') && $this->tableExists('dms_qa_test_runs'); }),
            array('key' => 'lifecycle_columns', 'label' => 'Lifecycle columns available', 'area' => 'database', 'criticality' => 'critical', 'severity' => 'blocker', 'failure_status' => 'failed', 'passed' => 'Lifecycle columns are available on dms_documents.', 'failed' => 'Lifecycle columns are missing on dms_documents. Re-run Step 1 SQL.', 'callback' => function () { return $this->hasColumns('dms_documents', array('document_scope', 'source_type', 'lifecycle_status', 'security_level')); }),
            array('key' => 'workflow_ready', 'label' => 'Workflow engine ready', 'area' => 'workflow', 'criticality' => 'high', 'severity' => 'warning', 'failure_status' => 'warning', 'passed' => 'Workflow tables are ready.', 'failed' => 'Workflow engine tables are missing or incomplete. Re-run Step 5 SQL.', 'callback' => function () { return $this->tableExists('dms_workflow_instances') && $this->tableExists('dms_workflow_tasks'); }),
            array('key' => 'permissions_ready', 'label' => 'Permission matrix ready', 'area' => 'security', 'criticality' => 'critical', 'severity' => 'blocker', 'failure_status' => 'failed', 'passed' => 'Permission matrix tables are ready.', 'failed' => 'Permission tables are missing. Re-run Step 13 SQL.', 'callback' => function () { return $this->tableExists('dms_permission_actions') && $this->tableExists('dms_role_permissions'); }),
            array('key' => 'email_mock_or_smtp', 'label' => 'Email delivery configured', 'area' => 'email', 'criticality' => 'medium', 'severity' => 'warning', 'failure_status' => 'warning', 'passed' => 'Email delivery foundation is available.', 'failed' => 'Email queue/profile tables are missing. Re-run Step 15 SQL.', 'callback' => function () { return $this->tableExists('dms_email_queue') && $this->tableExists('dms_smtp_profiles'); }),
            array('key' => 'pdf_ready', 'label' => 'PDF pipeline ready', 'area' => 'pdf', 'criticality' => 'high', 'severity' => 'warning', 'failure_status' => 'warning', 'passed' => 'PDF generation pipeline is available.', 'failed' => 'PDF pipeline tables are missing. Re-run Step 19 SQL.', 'callback' => function () { return $this->tableExists('dms_pdf_jobs') && $this->tableExists('dms_pdf_outputs'); }),
            array('key' => 'storage_ready', 'label' => 'Storage integrity ready', 'area' => 'storage', 'criticality' => 'high', 'severity' => 'warning', 'failure_status' => 'warning', 'passed' => 'Storage integrity tables are available.', 'failed' => 'Storage integrity tables are missing. Re-run Step 20 SQL.', 'callback' => function () { return $this->tableExists('dms_storage_locations') && $this->tableExists('dms_file_integrity_snapshots'); }),
            array('key' => 'erp_bridge_ready', 'label' => 'ERP attachment bridge ready', 'area' => 'integration', 'criticality' => 'high', 'severity' => 'warning', 'failure_status' => 'warning', 'passed' => 'ERP bridge tables are ready.', 'failed' => 'ERP bridge tables are missing. Re-run Step 9 SQL.', 'callback' => function () { return $this->tableExists('dms_erp_record_attachments') && $this->tableExists('dms_required_document_rules'); }),
        );
    }

    private function assertTable($runId, $table, $label)
    {
        $ok = $this->tableExists($table);
        return $this->writeResult($runId, 'smoke', 'table_' . $table, $label, $ok ? 'passed' : 'failed', $ok ? 'Table exists: ' . $table : 'Missing table: ' . $table, array('table' => $table));
    }

    private function assertColumns($runId, $table, array $columns, $label)
    {
        if (!$this->tableExists($table)) {
            return $this->writeResult($runId, 'schema', 'columns_' . $table, $label, 'failed', 'Missing table: ' . $table, array('table' => $table));
        }
        $missing = array();
        foreach ($columns as $column) {
            if (!$this->hasColumn($table, $column)) { $missing[] = $column; }
        }
        $status = empty($missing) ? 'passed' : 'failed';
        $message = empty($missing) ? 'Required columns are available.' : 'Missing columns: ' . implode(', ', $missing);
        return $this->writeResult($runId, 'schema', 'columns_' . $table, $label, $status, $message, array('table' => $table, 'missing_columns' => $missing));
    }

    private function hasColumns($table, array $columns)
    {
        foreach ($columns as $column) { if (!$this->hasColumn($table, $column)) { return false; } }
        return true;
    }

    private function hasColumn($table, $column)
    {
        if (!$this->tableExists($table)) { return false; }
        try {
            $fields = $this->dmsDb()->getFieldNames($table);
            return in_array($column, $fields, true);
        } catch (\Throwable $e) { return false; }
    }

    private function createRun($type, $title)
    {
        $runNo = 'DMS-QA-' . strtoupper($type) . '-' . date('Ymd-His');
        if ($this->tableExists('dms_qa_test_runs')) {
            try {
                $this->dmsDb()->table('dms_qa_test_runs')->insert(array(
                    'run_no' => $runNo,
                    'run_type' => $type,
                    'run_title' => $title,
                    'run_status' => 'running',
                    'started_at' => date('Y-m-d H:i:s'),
                    'created_by_name' => $this->currentUserNameSafe(),
                    'created_at' => date('Y-m-d H:i:s'),
                ));
                return (int) $this->dmsDb()->insertID();
            } catch (\Throwable $e) { log_message('error', 'DMS QA run create failed: ' . $e->getMessage()); }
        }
        return 0;
    }

    private function finishRun($runId, array $results)
    {
        if ($runId <= 0 || !$this->tableExists('dms_qa_test_runs')) { return; }
        $failed = 0; $warning = 0; $passed = 0;
        foreach ($results as $result) {
            $status = (string) ($result['status'] ?? $result['result_status'] ?? 'warning');
            if ($status === 'passed') { $passed++; }
            elseif ($status === 'failed') { $failed++; }
            else { $warning++; }
        }
        $runStatus = $failed > 0 ? 'failed' : ($warning > 0 ? 'warning' : 'passed');
        try {
            $this->dmsDb()->table('dms_qa_test_runs')->where('id', $runId)->update(array(
                'run_status' => $runStatus,
                'passed_count' => $passed,
                'warning_count' => $warning,
                'failed_count' => $failed,
                'total_count' => count($results),
                'completed_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) { log_message('error', 'DMS QA run finish failed: ' . $e->getMessage()); }
    }

    private function writeResult($runId, $type, $key, $label, $status, $message, array $details = array())
    {
        $row = array(
            'run_id' => (int) $runId,
            'result_type' => $type,
            'result_key' => $key,
            'result_label' => $label,
            'result_status' => $status,
            'result_message' => $message,
            'details_json' => json_encode($details),
            'created_at' => date('Y-m-d H:i:s'),
        );
        if ($this->tableExists('dms_qa_test_results')) {
            try { $this->dmsDb()->table('dms_qa_test_results')->insert($row); } catch (\Throwable $e) { log_message('warning', 'DMS QA result insert failed: ' . $e->getMessage()); }
        }
        $row['status'] = $status;
        $row['label'] = $label;
        $row['message'] = $message;
        return $row;
    }

    private function getLatestResults($type, $limit)
    {
        if (!$this->tableExists('dms_qa_test_results')) { return array(); }
        try {
            return $this->dmsDb()->table('dms_qa_test_results')
                ->where('result_type', $type)
                ->orderBy('id', 'DESC')
                ->limit((int) $limit)
                ->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    private function getFindings($limit)
    {
        if (!$this->tableExists('dms_deployment_readiness_findings')) { return array(); }
        try {
            return $this->dmsDb()->table('dms_deployment_readiness_findings')->orderBy('id', 'DESC')->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    private function getEvents($limit)
    {
        if (!$this->tableExists('dms_qa_event_logs')) { return array(); }
        try { return $this->dmsDb()->table('dms_qa_event_logs')->orderBy('id', 'DESC')->limit((int) $limit)->get()->getResultArray(); }
        catch (\Throwable $e) { return array(); }
    }

    private function writeEvent($eventKey, $eventTitle, $status, array $payload = array())
    {
        if (!$this->tableExists('dms_qa_event_logs')) { return; }
        try {
            $this->dmsDb()->table('dms_qa_event_logs')->insert(array(
                'event_key' => $eventKey,
                'event_title' => $eventTitle,
                'event_status' => $status,
                'event_payload_json' => json_encode($payload),
                'created_by_name' => $this->currentUserNameSafe(),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) { log_message('warning', 'DMS QA event insert failed: ' . $e->getMessage()); }
    }

    private function upsertFinding($area, $severity, $message, $status, $key)
    {
        if (!$this->tableExists('dms_deployment_readiness_findings')) { return; }
        $data = array(
            'finding_key' => $key,
            'finding_area' => $area,
            'severity' => $severity,
            'finding_title' => ucwords(str_replace('_', ' ', $key)),
            'finding_message' => $message,
            'finding_status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        try {
            $exists = $this->dmsDb()->table('dms_deployment_readiness_findings')->where('finding_key', $key)->get()->getRowArray();
            if ($exists) { $this->dmsDb()->table('dms_deployment_readiness_findings')->where('finding_key', $key)->update($data); }
            else { $data['created_at'] = date('Y-m-d H:i:s'); $this->dmsDb()->table('dms_deployment_readiness_findings')->insert($data); }
        } catch (\Throwable $e) { log_message('warning', 'DMS finding upsert failed: ' . $e->getMessage()); }
    }

    private function writeDeploymentFindingsFromResults($area, array $results)
    {
        foreach ($results as $result) {
            if (($result['status'] ?? '') !== 'passed') {
                $this->upsertFinding($area, 'blocker', (string) ($result['message'] ?? $result['result_message'] ?? 'Schema issue'), 'open', (string) ($result['result_key'] ?? uniqid('finding_', true)));
            }
        }
    }

    private function syncChecklistFromResults(array $results)
    {
        if (!$this->tableExists('dms_release_checklist_items')) { return; }
        foreach ($results as $result) {
            $key = (string) ($result['result_key'] ?? '');
            if ($key === '') { continue; }
            $status = (($result['status'] ?? '') === 'passed') ? 'completed' : 'pending';
            try {
                $this->dmsDb()->table('dms_release_checklist_items')->where('checklist_key', $key)->update(array('item_status' => $status, 'last_checked_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
            } catch (\Throwable $e) { /* ignore */ }
        }
    }

    private function overallStatus(array $results)
    {
        $warning = false;
        foreach ($results as $result) {
            $status = (string) ($result['status'] ?? $result['result_status'] ?? 'warning');
            if ($status === 'failed') { return 'failed'; }
            if ($status !== 'passed') { $warning = true; }
        }
        return $warning ? 'warning' : 'passed';
    }

    private function requiredIntegrationTables($moduleKey)
    {
        return array('dms_documents', 'dms_erp_record_attachments', 'dms_required_document_rules');
    }

    private function fallbackIntegrationRegistry()
    {
        return array(
            array('module_key' => 'hrms', 'module_name' => 'HRMS', 'status' => 'active'),
            array('module_key' => 'finance', 'module_name' => 'Finance', 'status' => 'active'),
            array('module_key' => 'procurement', 'module_name' => 'Procurement', 'status' => 'active'),
            array('module_key' => 'inventory', 'module_name' => 'Inventory', 'status' => 'active'),
            array('module_key' => 'amserp', 'module_name' => 'AMSERP', 'status' => 'active'),
        );
    }

    private function safeCount($table)
    {
        if (!$this->tableExists($table)) { return 0; }
        try { return (int) $this->dmsDb()->table($table)->countAllResults(); }
        catch (\Throwable $e) { return 0; }
    }

    private function safeCountWhere($table, array $where)
    {
        if (!$this->tableExists($table)) { return 0; }
        try { return (int) $this->dmsDb()->table($table)->where($where)->countAllResults(); }
        catch (\Throwable $e) { return 0; }
    }

    private function currentUserNameSafe()
    {
        try { return $this->currentUserName(); } catch (\Throwable $e) { return 'System'; }
    }
}
