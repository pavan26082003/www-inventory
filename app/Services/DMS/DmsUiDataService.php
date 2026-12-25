<?php

namespace App\Services\Dms;

use App\Models\Dms\DocumentVaultModel;

/**
 * Builds database-backed DMS page data and renders small reusable UI fragments.
 *
 * This service intentionally has no CodeIgniter helper dependency. It replaces
 * the former dms_demo helper while keeping the existing views and routes stable.
 * PHP 7.4 compatible.
 */
class DmsUiDataService
{
    /**
     * @return array<string, mixed>
     */
    public function getPageData()
    {
        $data = $this->emptyPageData();
        $allDocuments = $this->mergeDocuments(array());
        $governance = $this->splitGovernanceDocuments($allDocuments);
        $data['archived_documents'] = $governance['archived'];
        $data['trash_documents'] = $governance['trash'];
        $data['documents'] = $governance['active'];
        $folderTree = $this->prepareFolderTree($data['documents'], $data['folders']);
        $data['documents'] = $folderTree['documents'];
        $data['folders'] = $folderTree['folders'];
        $data['data_source'] = $this->detectSource($allDocuments);
        $data['stats'] = $this->buildStats($data);
        $data['dashboard_stats'] = array_merge($data['dashboard_stats'], $data['stats']);
        $data['versions'] = $this->loadVersions($governance['active']);
        return $data;
    }

    /**
     * Stable empty page schema used when a table has no rows or a feature is not
     * configured yet. No fake or cross-tenant records are returned.
     *
     * @return array<string,mixed>
     */
    public function emptyPageData()
    {
        return array(
            'documents' => array(),
            'archived_documents' => array(),
            'trash_documents' => array(),
            'folders' => array(),
            'categories' => array(),
            'shares' => array(),
            'approvals' => array(),
            'assigned_tasks' => array(),
            'activity_feed' => array(),
            'notifications' => array(),
            'audit_logs' => array(),
            'reports' => array(),
            'workflows' => array(),
            'versions' => array(),
            'templates' => array(),
            'doc_types' => array(),
            'permission_roles' => array(),
            'accent_presets' => array(),
            'departments' => array(),
            'companies' => array(),
            'branches' => array(),
            'current_user' => array(),
            'dashboard_stats' => array(
                'total' => 0,
                'pending_tasks' => 0,
                'pending_approvals' => 0,
                'approved' => 0,
                'published' => 0,
                'shared' => 0,
                'confidential' => 0,
                'employee_documents' => 0,
                'company_documents' => 0,
                'archived' => 0,
            ),
            'stats' => array(),
            'data_source' => 'database',
        );
    }

    /**
     * Convert document folder labels into the normalized folder objects expected
     * by folders_categories.php. Existing folder metadata is preserved.
     *
     * @param array<int,array<string,mixed>> $documents
     * @param array<int,array<string,mixed>> $existingFolders
     * @return array{documents:array<int,array<string,mixed>>,folders:array<int,array<string,mixed>>}
     */
    public function prepareFolderTree(array $documents, array $existingFolders = array())
    {
        $folderMap = array();
        $sequence = 1;

        foreach ($existingFolders as $folder) {
            if (!is_array($folder)) { continue; }
            $name = trim((string) ($folder['name'] ?? $folder['folder_key'] ?? $folder['dept'] ?? ''));
            if ($name === '') { continue; }
            $key = trim((string) ($folder['folder_key'] ?? $name));
            if ($key === '') { $key = $name; }
            $folderMap[strtolower($key)] = array_merge(array(
                'id' => (string) ($folder['id'] ?? ('f' . $sequence)),
                'name' => $name,
                'folder_key' => $key,
                'dept' => (string) ($folder['dept'] ?? $key),
                'visibility' => (string) ($folder['visibility'] ?? 'Department'),
                'owner' => (string) ($folder['owner'] ?? 'System'),
                'count' => 0,
                'total_size' => '0 B',
                '_bytes' => 0,
            ), $folder);
            $folderMap[strtolower($key)]['count'] = 0;
            $folderMap[strtolower($key)]['_bytes'] = 0;
            $sequence++;
        }

        foreach ($documents as $index => $document) {
            if (!is_array($document)) { continue; }
            $folderKey = trim((string) ($document['folder_key'] ?? $document['folder'] ?? $document['folder_name'] ?? $document['department'] ?? $document['module'] ?? 'General'));
            if ($folderKey === '') { $folderKey = 'General'; }
            $documents[$index]['folder_key'] = $folderKey;
            if (empty($documents[$index]['folder'])) { $documents[$index]['folder'] = $folderKey; }

            $mapKey = strtolower($folderKey);
            if (!isset($folderMap[$mapKey])) {
                $folderMap[$mapKey] = array(
                    'id' => 'f' . $sequence,
                    'name' => $folderKey,
                    'folder_key' => $folderKey,
                    'dept' => (string) ($document['department'] ?? $folderKey),
                    'visibility' => (string) ($document['visibility'] ?? 'Department'),
                    'owner' => (string) ($document['owner'] ?? 'System'),
                    'count' => 0,
                    'total_size' => '0 B',
                    '_bytes' => 0,
                );
                $sequence++;
            }
            $folderMap[$mapKey]['count']++;
            $folderMap[$mapKey]['_bytes'] += $this->fileSizeToBytes($document['file_size'] ?? 0);
        }

        $folders = array_values($folderMap);
        foreach ($folders as $i => $folder) {
            $folders[$i]['total_size'] = $this->formatBytes((int) ($folder['_bytes'] ?? 0));
            unset($folders[$i]['_bytes']);
        }
        usort($folders, function ($a, $b) {
            return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });

        return array('documents' => array_values($documents), 'folders' => $folders);
    }

    /**
     * Merge controller/model page payloads into the stable view schema used by
     * the existing DMS PHP views. This is the database-backed replacement for
     * the former demo helper. Empty secondary queries never erase a populated,
     * permission-scoped document set.
     *
     * @param array<string,mixed> $demo
     * @param array<string,mixed> $viewData
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function mergeControllerPageData(array $demo, array $viewData, array $context = array())
    {
        $pageSlug = strtolower(trim((string) ($viewData['page_slug'] ?? '')));
        $workspace = isset($viewData['workspace_page_data']) && is_array($viewData['workspace_page_data'])
            ? $viewData['workspace_page_data'] : array();
        $workflow = isset($viewData['workflow_page_data']) && is_array($viewData['workflow_page_data'])
            ? $viewData['workflow_page_data'] : array();
        $governance = isset($viewData['governance_page_data']) && is_array($viewData['governance_page_data'])
            ? $viewData['governance_page_data'] : array();
        $reports = isset($viewData['reportPageData']) && is_array($viewData['reportPageData'])
            ? $viewData['reportPageData'] : array();
        $settings = isset($viewData['settings_page_data']) && is_array($viewData['settings_page_data'])
            ? $viewData['settings_page_data'] : array();

        if (!empty($workspace)) {
            $workspaceDocs = $this->normalizeDocumentRows((array) ($workspace['documents'] ?? array()));
            $demo['documents'] = $this->mergeVisibleDocumentRows((array) ($demo['documents'] ?? array()), $workspaceDocs);
            if (!empty($workspace['activity'])) { $demo['activity_feed'] = array_values((array) $workspace['activity']); }
            if (!empty($workspace['folders'])) { $demo['folders'] = array_values((array) $workspace['folders']); }
            if (!empty($workspace['categories'])) { $demo['categories'] = array_values((array) $workspace['categories']); }
            if (!empty($workspace['document_types'])) { $demo['doc_types'] = $this->normalizeDocumentTypeRows((array) $workspace['document_types']); }
            foreach (array('upload_queue','metadata_fields','ai_suggestions','company_document_catalog','ocr','company_documents','missing_radar','completeness') as $key) {
                if (array_key_exists($key, $workspace)) { $demo[$key] = $workspace[$key]; }
            }
            if (!empty($workspace['stats']) && is_array($workspace['stats'])) {
                // Workspace dashboard queries exclude vault docs, so their
                // "confidential" count is always ~0. Preserve the vault-aware
                // count already set by the controller.
                $normalized = $this->normalizeDashboardStats($workspace['stats']);
                unset($normalized['confidential']);
                $demo['dashboard_stats'] = array_merge((array) ($demo['dashboard_stats'] ?? array()), $normalized);
            }
        }

        if (!empty($workflow)) {
            if (isset($workflow['workflows']) && is_array($workflow['workflows'])) {
                $demo['workflows'] = $this->normalizeWorkflowRows($workflow['workflows']);
            }
            if (isset($workflow['versions']) && is_array($workflow['versions'])) {
                $demo['versions'] = $this->normalizeVersionRows($workflow['versions']);
            }
            if (isset($workflow['approvals']) && is_array($workflow['approvals'])) {
                $demo['approvals'] = $this->normalizeApprovalRows($workflow['approvals'], (array) ($demo['documents'] ?? array()));
                $demo['assigned_tasks'] = $this->approvalRowsAsTasks($demo['approvals']);
            }
            if (isset($workflow['esign_requests']) && is_array($workflow['esign_requests'])) {
                $demo['esign_requests'] = array_values($workflow['esign_requests']);
            }
            if (isset($workflow['permission_roles']) && is_array($workflow['permission_roles']) && !empty($workflow['permission_roles'])) {
                $demo['permission_roles'] = array_values($workflow['permission_roles']);
            }
            if (!empty($workflow['stats']) && is_array($workflow['stats'])) {
                $demo['workflow_stats'] = $workflow['stats'];
                $demo['dashboard_stats']['pending_tasks'] = (int) (($workflow['stats']['pending'] ?? 0) + ($workflow['stats']['esign_pending'] ?? 0));
                $demo['dashboard_stats']['pending_approvals'] = (int) ($workflow['stats']['pending'] ?? 0);
            }
        }

        if (!empty($governance)) {
            // Never replace a populated actor-scoped share list with an empty
            // governance query. Also re-normalize safely so doc_id-only rows
            // (from databaseSharesForContext) are not wiped to Document #0.
            if (isset($governance['shares']) && is_array($governance['shares']) && !empty($governance['shares'])) {
                $demo['shares'] = $this->normalizeShareRows(
                    $governance['shares'],
                    (int) ($context['user_id'] ?? 0),
                    (string) ($context['email'] ?? '')
                );
            } elseif (isset($demo['shares']) && is_array($demo['shares']) && !empty($demo['shares'])) {
                $demo['shares'] = $this->normalizeShareRows(
                    $demo['shares'],
                    (int) ($context['user_id'] ?? 0),
                    (string) ($context['email'] ?? '')
                );
            }
            if ($pageSlug === 'expiry-retention' && isset($governance['documents']) && is_array($governance['documents'])) {
                $demo['documents'] = $this->mergeVisibleDocumentRows(
                    (array) ($demo['documents'] ?? array()),
                    $this->normalizeDocumentRows($governance['documents'])
                );
            }
            if ($pageSlug === 'archive' && isset($governance['documents']) && is_array($governance['documents'])) {
                $demo['archived_documents'] = $this->normalizeDocumentRows($governance['documents']);
            }
            if ($pageSlug === 'trash' && isset($governance['documents']) && is_array($governance['documents'])) {
                $demo['trash_documents'] = $this->normalizeDocumentRows($governance['documents']);
            }
            if (isset($governance['retention_rules']) && is_array($governance['retention_rules'])) {
                $demo['categories'] = $this->normalizeRetentionRules($governance['retention_rules']);
            }
            if (isset($governance['logs']) && is_array($governance['logs'])) {
                $demo['audit_logs'] = $this->normalizeAuditRows($governance['logs']);
            }
            if (isset($governance['access_requests']) && is_array($governance['access_requests'])) {
                $demo['access_requests'] = array_values($governance['access_requests']);
            }
        }

        if (!empty($reports)) {
            if (isset($reports['report_catalog']) && is_array($reports['report_catalog'])) {
                $demo['reports'] = array_values($reports['report_catalog']);
            }
            $demo['report_page_data'] = $reports;
        }

        if (!empty($settings)) {
            if (isset($settings['document_types']) && is_array($settings['document_types'])) {
                $demo['doc_types'] = $this->normalizeDocumentTypeRows($settings['document_types']);
            }
            if (isset($settings['retention_rules']) && is_array($settings['retention_rules'])) {
                $settingsRules = $this->normalizeRetentionRules($settings['retention_rules']);
                if ($pageSlug === 'settings' || empty($demo['categories'])) { $demo['categories'] = $settingsRules; }
            }
            if (isset($settings['permission_matrix']['roles']) && is_array($settings['permission_matrix']['roles'])) {
                $demo['permission_roles'] = $this->normalizeRoleRows($settings['permission_matrix']['roles']);
            }
            $demo['settings_page_data'] = $settings;
        }

        // Page-specific direct values passed by controllers take precedence.
        if (isset($viewData['reportCatalog']) && is_array($viewData['reportCatalog'])) {
            $demo['reports'] = array_values($viewData['reportCatalog']);
        }

        $documents = isset($demo['documents']) && is_array($demo['documents']) ? $demo['documents'] : array();
        $folderTree = $this->prepareFolderTree($documents, isset($demo['folders']) && is_array($demo['folders']) ? $demo['folders'] : array());
        $demo['documents'] = $folderTree['documents'];
        $demo['folders'] = $folderTree['folders'];

        if (empty($demo['departments'])) {
            $departments = array();
            foreach ($demo['documents'] as $document) {
                $department = trim((string) ($document['department'] ?? ''));
                if ($department !== '') { $departments[$department] = true; }
            }
            $demo['departments'] = array_values(array_keys($departments));
            natcasesort($demo['departments']);
            $demo['departments'] = array_values($demo['departments']);
        }

        if (empty($demo['categories'])) {
            $categories = array();
            foreach ($demo['documents'] as $document) {
                $name = trim((string) ($document['category'] ?? $document['type'] ?? ''));
                if ($name !== '') { $categories[$name] = true; }
            }
            foreach (array_keys($categories) as $name) {
                $demo['categories'][] = array(
                    'name' => $name,
                    'code' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]+/', '', $name), 0, 8)) ?: 'CAT',
                    'dept' => 'Company-wide',
                    'retention' => 'Policy not set',
                    'approval' => 0,
                    'status' => 'Active',
                );
            }
        }

        // Keep one stable schema for every view. contextualDemoData() may
        // derive document types as plain strings, while Settings/Upload Center
        // expect rows with name/code/dept/approval/retention/status keys.
        // Always normalize the existing value instead of normalizing only when
        // it is empty. This prevents PHP 8 from throwing "Cannot access offset
        // of type string on string" when the document-types table is empty.
        if (!empty($demo['doc_types'])) {
            $demo['doc_types'] = $this->normalizeDocumentTypeRows((array) $demo['doc_types']);
        } else {
            $types = array();
            foreach ($demo['documents'] as $document) {
                $label = trim((string) ($document['type'] ?? $document['document_type'] ?? ''));
                if ($label !== '') { $types[] = $label; }
            }
            $demo['doc_types'] = $this->normalizeDocumentTypeRows($types);
        }

        if (empty($demo['permission_roles'])) {
            $demo['permission_roles'] = $this->loadPermissionRoleLabels();
        }

        if (empty($demo['versions']) && !empty($demo['documents'])) {
            $demo['versions'] = $this->loadVersions($demo['documents']);
        }

        $computed = $this->buildStats($demo);
        $existingStats = (array) ($demo['dashboard_stats'] ?? array());
        foreach (array('pending_tasks','pending_approvals','shared','confidential','approved','published','company_documents','employee_documents') as $key) {
            if (isset($existingStats[$key])) {
                $computed[$key] = max((int) ($computed[$key] ?? 0), (int) $existingStats[$key]);
            }
        }
        $demo['stats'] = array_merge((array) ($demo['stats'] ?? array()), $computed);
        $demo['dashboard_stats'] = array_merge($existingStats, $computed);
        $demo['data_source'] = !empty($demo['documents']) || !empty($demo['shares']) || !empty($demo['workflows']) || !empty($demo['versions'])
            ? 'database' : 'empty';

        return $demo;
    }

    /** @return array<int,array<string,mixed>> */
    public function mergeVisibleDocumentRows(array $baseRows, array $extraRows)
    {
        $base = $this->normalizeDocumentRows($baseRows);
        $extra = $this->normalizeDocumentRows($extraRows);
        if (empty($base)) { return array_values($extra); }
        if (empty($extra)) { return array_values($base); }

        $extraById = array();
        foreach ($extra as $row) {
            $id = (int) ($row['db_id'] ?? $row['id'] ?? 0);
            if ($id > 0) { $extraById[$id] = $row; }
        }
        $out = array();
        foreach ($base as $row) {
            $id = (int) ($row['db_id'] ?? $row['id'] ?? 0);
            $out[] = $id > 0 && isset($extraById[$id]) ? array_merge($row, $extraById[$id]) : $row;
            unset($extraById[$id]);
        }
        // Secondary page queries are already actor/tenant scoped; append records
        // that are not in the limited shell registry (for example older versions).
        foreach ($extraById as $row) { $out[] = $row; }
        return array_values($out);
    }

    /** @return array<int,array<string,mixed>> */
    public function normalizeWorkflowRows(array $rows)
    {
        $items = array();
        foreach ($rows as $row) {
            if (!is_array($row)) { continue; }
            $id = (int) ($row['id'] ?? 0);
            $name = trim((string) (($row['name'] ?? '') ?: ($row['workflow_name'] ?? '') ?: ($row['rule_name'] ?? '')));
            $module = trim((string) (($row['dept'] ?? '') ?: ($row['module_name'] ?? '') ?: 'DMS'));
            $applies = trim((string) (($row['applies'] ?? '') ?: trim((string) ($row['document_scope'] ?? '') . ' ' . (string) ($row['document_type'] ?? ''))));
            $items[] = array_merge($row, array(
                'id' => $id,
                'name' => $name !== '' ? $name : ($id > 0 ? 'Workflow #' . $id : 'Workflow'),
                'dept' => $module !== '' ? $module : 'DMS',
                'steps' => (int) ($row['steps'] ?? $row['step_count'] ?? 0),
                'applies' => $applies !== '' ? $applies : 'All documents',
                'status' => (string) (($row['status'] ?? '') ?: ($row['workflow_status'] ?? 'Active')),
            ));
        }
        return array_values($items);
    }

    /** @return array<int,array<string,mixed>> */
    public function normalizeVersionRows(array $rows)
    {
        $items = array();
        foreach ($rows as $row) {
            if (!is_array($row)) { continue; }
            $documentId = (int) ($row['document_id'] ?? $row['doc_id'] ?? 0);
            $items[] = array_merge($row, array(
                'id' => (int) ($row['id'] ?? $row['version_id'] ?? 0),
                'version_id' => (int) ($row['version_id'] ?? $row['id'] ?? 0),
                'doc_id' => $documentId,
                'document_id' => $documentId,
                'doc' => (string) (($row['doc'] ?? '') ?: ($row['document_title'] ?? '') ?: ($row['title'] ?? '') ?: ($row['file_name'] ?? 'Document')),
                'version' => (string) (($row['version'] ?? '') ?: ($row['version_no'] ?? '1.0')),
                'uploadedBy' => (string) (($row['uploadedBy'] ?? '') ?: ($row['uploaded_by_name'] ?? '') ?: ($row['created_by_name'] ?? '') ?: ($row['uploaded_by'] ?? 'System')),
                'uploadedAt' => (string) (($row['uploadedAt'] ?? '') ?: ($row['uploaded_at'] ?? '') ?: ($row['created_at'] ?? '')),
                'note' => (string) (($row['note'] ?? '') ?: ($row['change_reason'] ?? '')),
                'status' => (string) (($row['status'] ?? '') ?: ($row['version_status'] ?? 'Active')),
            ));
        }
        return array_values($items);
    }

    /** @return array<int,string> */
    private function loadPermissionRoleLabels()
    {
        $roles = array();
        try {
            if (class_exists('\\Config\\DmsDatabase')) {
                $db = \Config\DmsDatabase::ci();
                if ($db->tableExists('dms_roles')) {
                    $rows = $db->table('dms_roles')->orderBy($db->fieldExists('sort_order', 'dms_roles') ? 'sort_order' : 'id', 'ASC')->get()->getResultArray();
                    foreach ($rows as $row) {
                        $label = trim((string) (($row['role_name'] ?? '') ?: ($row['role_key'] ?? '')));
                        if ($label !== '') { $roles[$label] = true; }
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS role label lookup failed: ' . $e->getMessage());
        }
        return array_values(array_keys($roles));
    }


    /** @return array<int,array<string,mixed>> */
    public function normalizeAuditRows(array $rows)
    {
        $items = array();
        foreach ($rows as $row) {
            if (!is_array($row)) { continue; }
            $status = trim((string) ($row['status'] ?? 'Success')) ?: 'Success';
            $items[] = array_merge($row, array(
                'id' => (int) ($row['id'] ?? 0),
                'time' => (string) (($row['time'] ?? '') ?: ($row['created_at'] ?? '') ?: ($row['event_time'] ?? '') ?: ($row['updated_at'] ?? '')),
                'user' => (string) (($row['user'] ?? '') ?: ($row['user_name'] ?? '') ?: ($row['created_by_name'] ?? '') ?: 'System'),
                'action' => (string) (($row['action'] ?? '') ?: ($row['event_type'] ?? '') ?: 'activity'),
                'doc' => (string) (($row['doc'] ?? '') ?: ($row['document_no'] ?? '') ?: ($row['document_title'] ?? '') ?: (!empty($row['document_id']) ? ('Document #' . (string) $row['document_id']) : '—')),
                'module' => (string) (($row['module'] ?? '') ?: ($row['module_name'] ?? '') ?: 'DMS'),
                'ref' => (string) (($row['ref'] ?? '') ?: ($row['reference_no'] ?? '') ?: ($row['document_id'] ?? '') ?: ($row['id'] ?? '')),
                'status' => $status,
                'severity' => (string) (($row['severity'] ?? '') ?: 'info'),
                'description' => (string) (($row['description'] ?? '') ?: ($row['action_reason'] ?? '')),
                'source' => (string) (($row['source'] ?? '') ?: ($row['event_source'] ?? '') ?: 'dms_audit_logs'),
            ));
        }
        return array_values($items);
    }

    /** @return array<int,array<string,mixed>> */
    public function normalizeApprovalRows(array $rows, array $documents = array())
    {
        $docsById = array();
        foreach ($this->normalizeDocumentRows($documents) as $doc) {
            $id = (int) ($doc['db_id'] ?? $doc['id'] ?? 0);
            if ($id > 0) { $docsById[$id] = $doc; }
        }
        $items = array();
        foreach ($rows as $row) {
            if (!is_array($row)) { continue; }
            $documentId = (int) ($row['document_id'] ?? $row['doc_id'] ?? 0);
            $doc = $docsById[$documentId] ?? array();
            $status = (string) (($row['approval_status'] ?? '') ?: ($row['status'] ?? 'Pending Approval'));
            $items[] = array_merge($doc, $row, array(
                'id' => (int) ($row['id'] ?? 0),
                'approval_id' => (int) ($row['id'] ?? 0),
                'document_id' => $documentId,
                'db_id' => $documentId,
                'doc_id' => $documentId,
                'title' => (string) (($row['document_title'] ?? '') ?: ($doc['title'] ?? '') ?: ('Document #' . $documentId)),
                'document_no' => (string) (($row['document_no'] ?? '') ?: ($doc['document_no'] ?? '')),
                'department' => (string) (($row['department_name'] ?? '') ?: ($doc['department'] ?? 'DMS')),
                'owner' => (string) (($row['owner_name'] ?? '') ?: ($doc['owner'] ?? 'DMS User')),
                'module' => (string) (($row['module_name'] ?? '') ?: ($doc['module'] ?? 'DMS')),
                'type' => (string) (($row['document_type'] ?? '') ?: ($row['type'] ?? '') ?: ($doc['type'] ?? '') ?: ($doc['document_type'] ?? 'Document')),
                'document_type' => (string) (($row['document_type'] ?? '') ?: ($row['type'] ?? '') ?: ($doc['document_type'] ?? '') ?: ($doc['type'] ?? 'Document')),
                'approval_status' => $status,
                'status' => $status,
                'submitted_at' => (string) (($row['created_at'] ?? '') ?: ($doc['updated_at'] ?? '')),
                'updated_at' => (string) (($row['updated_at'] ?? '') ?: ($row['created_at'] ?? '') ?: ($doc['updated_at'] ?? '')),
                'priority' => (string) (($row['priority'] ?? '') ?: 'normal'),
                'approver_name' => (string) ($row['approver_name'] ?? ''),
                'approval_stage' => (string) ($row['approval_stage'] ?? ''),
            ));
        }
        return array_values($items);
    }

    /** @return array<int,array<string,mixed>> */
    public function approvalRowsAsTasks(array $approvals)
    {
        $tasks = array();
        foreach ($approvals as $row) {
            $status = strtolower((string) ($row['approval_status'] ?? $row['status'] ?? ''));
            if (!$this->isPendingApproval($status)) { continue; }
            $tasks[] = array(
                'id' => (int) ($row['approval_id'] ?? $row['id'] ?? 0),
                'document_id' => (int) ($row['document_id'] ?? $row['doc_id'] ?? 0),
                'title' => (string) ($row['title'] ?? 'Document'),
                'kind' => 'approval',
                'status' => (string) ($row['approval_status'] ?? 'Pending Approval'),
                'assigned_to' => (string) ($row['approver_name'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
            );
        }
        return $tasks;
    }

    /** @return array<string,int> */
    private function normalizeDashboardStats(array $stats)
    {
        return array(
            'total' => (int) ($stats['total_documents'] ?? $stats['total'] ?? 0),
            'pending_tasks' => (int) ($stats['pending_tasks'] ?? $stats['pending_approvals'] ?? 0),
            'pending_approvals' => (int) ($stats['pending_approvals'] ?? $stats['pending'] ?? 0),
            'approved' => (int) ($stats['approved_documents'] ?? $stats['approved'] ?? 0),
            'published' => (int) ($stats['published'] ?? $stats['signed_documents'] ?? 0),
            'shared' => (int) ($stats['active_shares'] ?? $stats['shared'] ?? 0),
            'confidential' => (int) ($stats['confidential'] ?? 0),
            'archived' => (int) ($stats['archived_documents'] ?? $stats['archived'] ?? 0),
        );
    }

    /** @return array<int,string> */
    private function normalizeDocumentTypeRows(array $rows)
    {
        $types = array();
        foreach ($rows as $row) {
            if (is_string($row)) {
                $label = trim($row);
                $source = array();
            } elseif (is_array($row)) {
                $source = $row;
                $label = trim((string) (($row['type_name'] ?? '') ?: ($row['document_type'] ?? '') ?: ($row['name'] ?? '')));
            } else {
                $label = '';
                $source = array();
            }
            if ($label === '') { continue; }

            $key = strtolower($label);
            $retentionYears = (int) ($source['retention_years'] ?? $source['retention_period_years'] ?? 0);
            $retention = trim((string) ($source['retention'] ?? $source['retention_label'] ?? ''));
            if ($retention === '' && $retentionYears > 0) { $retention = $retentionYears . ' years'; }
            if ($retention === '') { $retention = 'Policy not set'; }

            $types[$key] = array(
                'id' => (int) ($source['id'] ?? 0),
                'name' => $label,
                'type_name' => $label,
                'document_type' => $label,
                'code' => trim((string) (($source['type_code'] ?? '') ?: ($source['code'] ?? ''))) ?: (strtoupper(substr(preg_replace('/[^A-Za-z0-9]+/', '', $label), 0, 12)) ?: 'DOC'),
                'module' => trim((string) (($source['module_name'] ?? '') ?: ($source['module'] ?? ''))),
                'dept' => trim((string) (($source['department_name'] ?? '') ?: ($source['department'] ?? '') ?: ($source['dept'] ?? 'Company-wide'))),
                'approval' => !empty($source['requires_approval']) || !empty($source['approval_required']) || !empty($source['approval']),
                'retention' => $retention,
                'retention_years' => $retentionYears,
                'status' => trim((string) ($source['status'] ?? 'Active')) ?: 'Active',
            );
        }
        $types = array_values($types);
        usort($types, function ($a, $b) {
            return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });
        return $types;
    }

    /** @return array<int,string> */
    private function normalizeRoleRows(array $rows)
    {
        $roles = array();
        foreach ($rows as $row) {
            if (is_string($row)) { $label = trim($row); }
            elseif (is_array($row)) { $label = trim((string) (($row['role_name'] ?? '') ?: ($row['name'] ?? '') ?: ($row['role_key'] ?? ''))); }
            else { $label = ''; }
            if ($label !== '') { $roles[$label] = true; }
        }
        return array_values(array_keys($roles));
    }

    public function escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public function pageHeader($eyebrow, $title, $description, $actions = '')
    {
        $html = '<div class="dms-page-header"><div>'
            . '<div class="dms-page-header-eyebrow">' . $this->escape($eyebrow) . '</div>'
            . '<h1 class="dms-page-header-title">' . $this->escape($title) . '</h1>'
            . '<p class="dms-page-header-sub">' . $this->escape($description) . '</p>'
            . '</div>';
        if (trim((string) $actions) !== '') {
            $html .= '<div class="dms-page-header-actions">' . (string) $actions . '</div>';
        }
        return $html . '</div>';
    }

    public function kpiCard($label, $value, $delta = '', $tone = '', $page = '', array $filters = array(), $action = '')
    {
        $classes = 'dms-kpi-card';
        $tone = strtolower(trim((string) $tone));
        if ($tone !== '') { $classes .= ' dms-kpi-card--' . preg_replace('/[^a-z0-9_-]/', '', $tone); }
        $attributes = '';
        if (trim((string) $page) !== '') {
            $classes .= ' is-clickable';
            $attributes .= ' role="button" tabindex="0" data-dms-goto="' . $this->escape($page) . '"';
        }
        if (!empty($filters)) {
            $json = json_encode($filters, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $attributes .= ' data-dms-filters="' . $this->escape($json === false ? '{}' : $json) . '"';
        }
        if (trim((string) $action) !== '') {
            $attributes .= ' data-dms-kpi-action="' . $this->escape($action) . '"';
            if (strtolower(trim((string) $action)) === 'confidential') {
                $attributes .= ' data-dms-vault-kpi="1"';
            }
        }
        return '<div class="' . $classes . '"' . $attributes . '>'
            . '<div class="dms-kpi-card-label">' . $this->escape($label) . '</div>'
            . '<div class="dms-kpi-card-value">' . $this->escape($value) . '</div>'
            . (trim((string) $delta) !== '' ? '<div class="dms-kpi-card-delta">' . $this->escape($delta) . '</div>' : '')
            . '</div>';
    }

    public function chip($status)
    {
        $label = trim((string) $status);
        if ($label === '') { $label = '—'; }
        $value = strtolower($label);
        $tone = 'muted';
        if (preg_match('/approved|active|published|complete|completed|success|clear|stored|signed/', $value)) { $tone = 'success'; }
        elseif (preg_match('/rejected|failed|expired|deleted|blocked|danger|overdue/', $value)) { $tone = 'rejected'; }
        elseif (preg_match('/pending|review|warning|expiring|changes requested|retry/', $value)) { $tone = 'pending'; }
        elseif (preg_match('/draft|queued|processing|incoming|outgoing|info/', $value)) { $tone = 'draft'; }
        $class = 'dms-chip dms-chip--' . $tone;
        return '<span class="' . $class . '">' . $this->escape($label) . '</span>';
    }

    public function documentActions($documentId)
    {
        $id = $this->escape($documentId);
        return '<div class="dms-table-actions">'
            . '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="preview" data-doc-id="' . $id . '">Preview</button>'
            . '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="download" data-doc-id="' . $id . '">Download</button>'
            . '</div>';
    }

    public function isPendingApproval($status)
    {
        $value = strtolower(trim((string) $status));
        return in_array($value, array('pending','pending approval','awaiting approval','awaiting review','in review','submitted','changes requested'), true);
    }

    public function folderDocuments(array $documents, array $folder)
    {
        $key = strtolower(trim((string) ($folder['folder_key'] ?? $folder['dept'] ?? $folder['name'] ?? '')));
        if ($key === '') { return array(); }
        return array_values(array_filter($documents, function ($document) use ($key) {
            $candidate = strtolower(trim((string) ($document['folder_key'] ?? $document['folder'] ?? $document['folder_name'] ?? $document['department'] ?? '')));
            return $candidate === $key;
        }));
    }

    public function archiveView(array $data)
    {
        $documents = isset($data['archived_documents']) && is_array($data['archived_documents'])
            ? $data['archived_documents'] : array();
        if (empty($documents)) {
            $documents = array_values(array_filter((array) ($data['documents'] ?? array()), function ($document) {
                $status = strtolower((string) ($document['status'] ?? ''));
                $lifecycle = strtolower((string) ($document['lifecycle_status'] ?? ''));
                $retention = strtolower((string) ($document['retention_status'] ?? ''));
                return !empty($document['archived_at']) || strpos($status, 'archive') !== false || $lifecycle === 'archived' || $retention === 'archived';
            }));
        }
        $bytes = 0;
        foreach ($documents as $document) { $bytes += $this->fileSizeToBytes($document['file_size'] ?? 0); }
        return array('documents' => $documents, 'count' => count($documents), 'total_size' => $this->formatBytes($bytes));
    }

    public function trashView(array $data)
    {
        $documents = isset($data['trash_documents']) && is_array($data['trash_documents'])
            ? $data['trash_documents'] : array();
        if (empty($documents)) {
            $documents = array_values(array_filter((array) ($data['documents'] ?? array()), function ($document) {
                $status = strtolower((string) ($document['status'] ?? ''));
                $lifecycle = strtolower((string) ($document['lifecycle_status'] ?? ''));
                $retention = strtolower((string) ($document['retention_status'] ?? ''));
                return !empty($document['deleted_at'])
                    || in_array($status, array('deleted','trashed','disposed','disposal pending'), true)
                    || in_array($lifecycle, array('deleted','trashed','disposed','disposal_pending'), true)
                    || in_array($retention, array('trash','disposed','disposal_due','disposal_pending'), true);
            }));
        }
        return array('documents' => $documents, 'count' => count($documents));
    }

    public function documentDaysUntilExpiry(array $document)
    {
        $date = $this->documentExpiryDate($document);
        if ($date === '') { return null; }
        $timestamp = strtotime($date);
        if ($timestamp === false) { return null; }
        $today = strtotime(date('Y-m-d'));
        return (int) floor(($timestamp - $today) / 86400);
    }

    public function documentExpiryStatus(array $document, $thresholdDays = 60)
    {
        $days = $this->documentDaysUntilExpiry($document);
        if ($days === null) { return 'No Expiry'; }
        if ($days < 0) { return 'Expired'; }
        if ($days <= (int) $thresholdDays) { return 'Expiring Soon'; }
        return 'Active';
    }

    public function documentIsExpiringSoon(array $document, $thresholdDays = 60)
    {
        return $this->documentExpiryStatus($document, $thresholdDays) === 'Expiring Soon';
    }

    public function expiryRetentionView(array $data, $thresholdDays = 60)
    {
        $documents = isset($data['documents']) && is_array($data['documents']) ? $data['documents'] : array();
        $withExpiry = array();
        $withoutExpiry = array();
        $expiringSoon = array();
        $expired = array();

        foreach ($documents as $document) {
            $date = $this->documentExpiryDate($document);
            $document['expiry_date'] = $date;
            $document['expiry_status'] = $this->documentExpiryStatus($document, $thresholdDays);

            if ($date === '') {
                $withoutExpiry[] = $document;
                continue;
            }

            $withExpiry[] = $document;
            if ($document['expiry_status'] === 'Expired') { $expired[] = $document; }
            elseif ($document['expiry_status'] === 'Expiring Soon') { $expiringSoon[] = $document; }
        }

        usort($withExpiry, function ($a, $b) {
            return strcmp((string) ($a['expiry_date'] ?? ''), (string) ($b['expiry_date'] ?? ''));
        });
        usort($withoutExpiry, function ($a, $b) {
            return strcasecmp((string) ($a['title'] ?? ''), (string) ($b['title'] ?? ''));
        });

        $categories = isset($data['categories']) && is_array($data['categories']) ? $data['categories'] : array();
        return array(
            'documents' => array_merge($withExpiry, $withoutExpiry),
            'expiringSoon' => $expiringSoon,
            'expired' => $expired,
            'withExpiry' => $withExpiry,
            'withoutExpiry' => $withoutExpiry,
            'categories' => $categories,
            'noExpiryCount' => count($withoutExpiry),
        );
    }

    public function expiryRetentionLabel(array $categories, array $document)
    {
        $needles = array_filter(array_unique(array_map('strtolower', array_map('trim', array(
            (string) ($document['category'] ?? ''),
            (string) ($document['type'] ?? ''),
            (string) ($document['module'] ?? $document['linked_module'] ?? ''),
            (string) ($document['department'] ?? ''),
        )))));
        $default = '';
        foreach ($categories as $category) {
            if (!is_array($category)) { continue; }
            $candidate = strtolower(trim((string) ($category['name'] ?? '')));
            $department = strtolower(trim((string) ($category['dept'] ?? '')));
            if ($candidate !== '' && (strpos($candidate, 'default') !== false || $department === 'company-wide')) {
                $default = (string) ($category['retention'] ?? '');
            }
            if (($candidate !== '' && in_array($candidate, $needles, true))
                || ($department !== '' && in_array($department, $needles, true))) {
                return (string) ($category['retention'] ?? 'Policy not set');
            }
        }
        $explicit = trim((string) ($document['retention_policy'] ?? $document['retention_label'] ?? ''));
        if ($explicit !== '') { return $explicit; }
        return $default !== '' ? $default : 'Policy not set';
    }

    public function formatBytes($bytes)
    {
        $bytes = max(0, (int) $bytes);
        if ($bytes === 0) { return '0 B'; }
        $units = array('B','KB','MB','GB','TB');
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);
        $value = $bytes / pow(1024, $power);
        return number_format($value, $power === 0 ? 0 : 1) . ' ' . $units[$power];
    }

    public function relativeTime($dateTime)
    {
        $timestamp = strtotime((string) $dateTime);
        if ($timestamp === false) { return (string) $dateTime; }
        $seconds = time() - $timestamp;
        if ($seconds < 0) { return date('Y-m-d H:i', $timestamp); }
        if ($seconds < 60) { return 'Just now'; }
        if ($seconds < 3600) { return (int) floor($seconds / 60) . ' min ago'; }
        if ($seconds < 86400) { return (int) floor($seconds / 3600) . ' hr ago'; }
        if ($seconds < 604800) { return (int) floor($seconds / 86400) . ' days ago'; }
        return date('Y-m-d', $timestamp);
    }

    /**
     * Normalize raw dms_documents rows for the existing DMS views.
     * No demo records are created and no helper functions are required.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    public function normalizeDocumentRows(array $rows)
    {
        $documents = array();
        foreach ($rows as $row) {
            if (!is_array($row)) { continue; }
            $id = (int) ($row['id'] ?? $row['document_id'] ?? 0);
            $title = trim((string) (($row['title'] ?? '') ?: ($row['document_title'] ?? '') ?: ($row['file_name'] ?? 'Untitled')));
            $module = trim((string) (($row['module_name'] ?? '') ?: ($row['business_module'] ?? '') ?: ($row['source_module'] ?? 'DMS')));
            $department = trim((string) (($row['department_name'] ?? '') ?: ($row['department'] ?? '') ?: $module));
            $documentType = trim((string) (($row['document_type'] ?? '') ?: ($row['company_document_type'] ?? '') ?: 'Document'));
            $category = trim((string) (($row['category_name'] ?? '') ?: ($row['company_document_category'] ?? '') ?: $documentType));
            $folder = trim((string) (($row['folder_name'] ?? '') ?: ($row['folder'] ?? '') ?: $module));
            $status = trim((string) (($row['status'] ?? '') ?: ($row['lifecycle_status'] ?? 'Active')));
            $expiryDate = trim((string) (($row['expiry_date'] ?? '') ?: ($row['valid_to'] ?? '')));

            $documents[] = array_merge($row, array(
                'id' => $id > 0 ? (string) $id : (string) ($row['document_no'] ?? ''),
                'db_id' => $id,
                'source' => 'database',
                'document_no' => (string) (($row['document_no'] ?? '') ?: ($id > 0 ? 'DMS-' . $id : '')),
                'title' => $title !== '' ? $title : 'Untitled',
                'type' => $documentType,
                'category' => $category !== '' ? $category : '—',
                'folder' => $folder !== '' ? $folder : 'General',
                'department' => $department !== '' ? $department : 'DMS',
                'module' => $module !== '' ? $module : 'DMS',
                'owner' => (string) (($row['owner_name'] ?? '') ?: ($row['uploaded_by_label'] ?? '') ?: 'System'),
                'status' => $status !== '' ? $status : 'Active',
                'version' => (string) (($row['version_no'] ?? '') ?: ($row['current_version'] ?? '1.0')),
                'file_size' => $row['file_size'] ?? 0,
                'file_name' => (string) ($row['file_name'] ?? ''),
                'mime_type' => (string) (($row['mime_type'] ?? '') ?: ($row['file_type'] ?? '')),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'updated_at' => (string) (($row['updated_at'] ?? '') ?: ($row['created_at'] ?? '')),
                'expiry_date' => $expiryDate,
                'valid_to' => (string) ($row['valid_to'] ?? ''),
                'retention_due_date' => (string) ($row['retention_due_date'] ?? ''),
                'archive_due_date' => (string) ($row['archive_due_date'] ?? ''),
                'archived_at' => (string) ($row['archived_at'] ?? ''),
                'archived_by_name' => (string) ($row['archived_by_name'] ?? ''),
                'archive_reason' => (string) ($row['archive_reason'] ?? ''),
                'retention_status' => (string) ($row['retention_status'] ?? ''),
                'lifecycle_status' => (string) ($row['lifecycle_status'] ?? ''),
                'legal_hold_flag' => !empty($row['legal_hold_flag']) ? 1 : 0,
                'legal_hold_reason' => (string) ($row['legal_hold_reason'] ?? ''),
                'purge_after_date' => (string) ($row['purge_after_date'] ?? ''),
                'deleted_at' => (string) ($row['deleted_at'] ?? ''),
                'deleted_by' => (string) ($row['deleted_by'] ?? ''),
                'deleted_by_name' => (string) ($row['deleted_by_name'] ?? ''),
                'delete_reason' => (string) ($row['delete_reason'] ?? ''),
                'original_status' => (string) ($row['original_status'] ?? ''),
                'disposal_reason' => (string) ($row['disposal_reason'] ?? ''),
                'disposal_approval_status' => (string) ($row['disposal_approval_status'] ?? ''),
            ));
        }
        return $documents;
    }

    /**
     * Normalize retention-rule rows for expiry_retention.php.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    public function normalizeRetentionRules(array $rows)
    {
        $items = array();
        foreach ($rows as $row) {
            if (!is_array($row)) { continue; }
            $months = (int) ($row['retention_period_months'] ?? 0);
            if ($months <= 0 && !empty($row['retention_days'])) {
                $months = (int) max(1, round(((int) $row['retention_days']) / 30));
            }
            if ($months > 0 && $months % 12 === 0) {
                $retention = (int) ($months / 12) . ' years';
            } elseif ($months > 0) {
                $retention = $months . ' months';
            } else {
                $retention = 'Policy not set';
            }
            $name = trim((string) (($row['document_type'] ?? '') ?: ($row['company_document_type'] ?? '') ?: ($row['module_name'] ?? '') ?: ($row['rule_name'] ?? 'Retention rule')));
            $department = trim((string) (($row['module_name'] ?? '') ?: 'Company-wide'));
            $items[] = array_merge($row, array(
                'name' => $name !== '' ? $name : 'Retention rule',
                'dept' => $department !== '' ? $department : 'Company-wide',
                'retention' => $retention,
                'approval' => !empty($row['requires_archive_approval']) ? 1 : 0,
                'status' => (string) (($row['status'] ?? '') ?: 'active'),
            ));
        }
        return $items;
    }

    /**
     * Normalize raw share rows and resolve document labels without a helper.
     *
     * @param array<int,array<string,mixed>> $rows
     * @param int $currentUserId
     * @param string $currentEmail
     * @return array<int,array<string,mixed>>
     */
    public function normalizeShareRows(array $rows, $currentUserId = 0, $currentEmail = '')
    {
        $docIds = array();
        foreach ($rows as $row) {
            if (!is_array($row)) { continue; }
            $id = (int) ($row['document_id'] ?? $row['doc_id'] ?? 0);
            if ($id > 0) { $docIds[$id] = true; }
        }
        $documents = array();
        if (!empty($docIds) && class_exists('\\Config\\DmsDatabase')) {
            try {
                $db = \Config\DmsDatabase::ci();
                if ($db->tableExists('dms_documents')) {
                    foreach ($db->table('dms_documents')->select('id, document_title, title, file_name, owner_name')->whereIn('id', array_keys($docIds))->get()->getResultArray() as $doc) {
                        $documents[(int) ($doc['id'] ?? 0)] = $doc;
                    }
                }
            } catch (\Throwable $e) {
                log_message('warning', 'DMS share label lookup failed: ' . $e->getMessage());
            }
        }

        $items = array();
        $email = strtolower(trim((string) $currentEmail));
        foreach ($rows as $row) {
            if (!is_array($row)) { continue; }
            $documentId = (int) ($row['document_id'] ?? $row['doc_id'] ?? 0);
            $doc = $documents[$documentId] ?? array();
            $recipientId = (int) ($row['shared_with_id'] ?? 0);
            $recipientEmail = strtolower(trim((string) ($row['shared_with_email'] ?? '')));
            $recipientName = strtolower(trim((string) ($row['shared_with_name'] ?? $row['with'] ?? '')));
            $createdBy = (int) ($row['created_by'] ?? 0);
            $isIncoming = !empty($row['shared_with_me'])
                || (isset($row['direction']) && $row['direction'] === 'in')
                || ($currentUserId > 0 && $recipientId === (int) $currentUserId)
                || ($email !== '' && (
                    ($recipientEmail !== '' && $recipientEmail === $email)
                    || ($recipientName !== '' && $recipientName === $email)
                ));
            $isOutgoing = !empty($row['shared_by_me'])
                || ($createdBy > 0 && $createdBy === (int) $currentUserId);
            $expires = trim((string) (($row['expires_at'] ?? '') ?: ($row['expiry'] ?? '')));
            if (strcasecmp($expires, 'No expiry') === 0) { $expires = ''; }
            $status = trim((string) (($row['share_status'] ?? '') ?: ($row['status'] ?? '') ?: 'Active'));
            if ($expires !== '' && strtotime($expires) !== false) {
                if (strtotime($expires) < time()) { $status = 'Expired'; }
                elseif (strtotime($expires) <= strtotime('+30 days')) { $status = 'Expiring'; }
            }
            $title = (string) (($row['doc'] ?? '')
                ?: ($row['document_title'] ?? '')
                ?: ($doc['document_title'] ?? '')
                ?: ($doc['title'] ?? '')
                ?: ($doc['file_name'] ?? '')
                ?: ($documentId > 0 ? ('Document #' . $documentId) : 'Untitled document'));
            // Avoid treating a previous bad normalize ("Document #0") as authoritative.
            if ($documentId > 0 && preg_match('/^Document #0$/i', $title)) {
                $title = (string) (($doc['document_title'] ?? '') ?: ($doc['title'] ?? '') ?: ($doc['file_name'] ?? '') ?: ('Document #' . $documentId));
            }
            $sharedBy = (string) (($row['by'] ?? '')
                ?: ($row['created_by_name'] ?? '')
                ?: ($row['shared_by_name'] ?? '')
                ?: ($row['shared_by'] ?? '')
                ?: ($doc['owner_name'] ?? '')
                ?: ($createdBy > 0 ? ('User #' . $createdBy) : 'DMS User'));
            if ($sharedBy === 'DMS User' && $documentId > 0 && !empty($doc['owner_name'])) {
                $sharedBy = (string) $doc['owner_name'];
            }
            $sharedWith = (string) (($row['with'] ?? '')
                ?: ($row['shared_with_name'] ?? '')
                ?: ($row['shared_with_email'] ?? '')
                ?: ($row['shared_with_type'] ?? 'DMS User'));
            $direction = $isIncoming ? 'in' : (($isOutgoing || !$isIncoming) ? 'out' : 'out');
            $items[] = array_merge($row, array(
                'id' => (int) ($row['id'] ?? 0),
                'document_id' => $documentId,
                'doc_id' => $documentId,
                'doc' => $title,
                'document_title' => $title,
                'title' => $title,
                'by' => $sharedBy,
                'shared_by' => $sharedBy,
                'shared_by_name' => $sharedBy,
                'with' => $sharedWith,
                'shared_with_name' => (string) (($row['shared_with_name'] ?? '') ?: $sharedWith),
                'shared_with_email' => (string) (($row['shared_with_email'] ?? '') ?: (strpos($sharedWith, '@') !== false ? $sharedWith : '')),
                'access' => (string) (($row['permission_level'] ?? '') ?: ($row['access'] ?? '') ?: 'View'),
                'permission_level' => (string) (($row['permission_level'] ?? '') ?: ($row['access'] ?? '') ?: 'View'),
                'expires_at' => $expires,
                'expiry' => $expires !== '' ? $expires : 'No expiry',
                'status' => $status,
                'direction' => $direction,
                'shared_with_me' => $isIncoming ? 1 : 0,
                'shared_by_me' => $isOutgoing ? 1 : 0,
                'created_by' => $createdBy,
                'allow_download' => isset($row['allow_download']) ? (int) $row['allow_download'] : 1,
                'allow_reshare' => isset($row['allow_reshare']) ? (int) $row['allow_reshare'] : 0,
            ));
        }
        return $items;
    }

    private function documentExpiryDate(array $document)
    {
        foreach (array('expiry_date','valid_to','renewal_date','retention_due_date','document_expiry_date') as $key) {
            $value = trim((string) ($document[$key] ?? ''));
            if ($value !== '' && $value !== '0000-00-00') { return substr($value, 0, 10); }
        }
        return '';
    }

    private function fileSizeToBytes($value)
    {
        if (is_int($value) || is_float($value) || ctype_digit((string) $value)) { return (int) $value; }
        $value = trim((string) $value);
        if ($value === '') { return 0; }
        if (!preg_match('/([0-9]+(?:\.[0-9]+)?)\s*(B|KB|MB|GB|TB)?/i', $value, $matches)) { return 0; }
        $number = (float) $matches[1];
        $unit = strtoupper((string) ($matches[2] ?? 'B'));
        $powers = array('B'=>0,'KB'=>1,'MB'=>2,'GB'=>3,'TB'=>4);
        return (int) round($number * pow(1024, $powers[$unit] ?? 0));
    }

    /**
     * @param array<int, array<string, mixed>> $documents
     * @return array{active: array<int, array<string, mixed>>, archived: array<int, array<string, mixed>>, trash: array<int, array<string, mixed>>}
     */
    private function splitGovernanceDocuments(array $documents)
    {
        $active = array();
        $archived = array();
        $trash = array();

        foreach ($documents as $doc) {
            $status = strtolower(trim((string) ($doc['status'] ?? '')));
            $lifecycle = strtolower(trim((string) ($doc['lifecycle_status'] ?? '')));
            $retention = strtolower(trim((string) ($doc['retention_status'] ?? '')));
            $deletedAt = trim((string) ($doc['deleted_at'] ?? ''));
            $archivedAt = trim((string) ($doc['archived_at'] ?? ''));

            if ($archivedAt !== '' || strpos($status, 'archive') !== false || $lifecycle === 'archived' || $retention === 'archived') {
                $archived[] = $doc;
                continue;
            }
            if ($deletedAt !== ''
                || in_array($status, array('deleted','trashed','disposed','disposal pending'), true)
                || in_array($lifecycle, array('deleted','trashed','disposed','disposal_pending'), true)
                || in_array($retention, array('trash','disposed','disposal_due','disposal_pending'), true)) {
                $trash[] = $doc;
                continue;
            }

            $active[] = $doc;
        }

        usort($archived, function ($a, $b) {
            return strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? ''));
        });
        usort($trash, function ($a, $b) {
            return strcmp((string) ($b['deleted_at'] ?? $b['updated_at'] ?? ''), (string) ($a['deleted_at'] ?? $a['updated_at'] ?? ''));
        });

        return array(
            'active' => $active,
            'archived' => $archived,
            'trash' => $trash,
        );
    }

    /**
     * @param string $idOrNo
     * @return array|null
     */
    public function findDocument($idOrNo)
    {
        $idOrNo = trim((string) $idOrNo);
        if ($idOrNo === '') {
            return null;
        }

        $pageData = $this->getPageData();
        foreach ($pageData['documents'] as $doc) {
            if ((string) ($doc['id'] ?? '') === $idOrNo
                || (string) ($doc['document_no'] ?? '') === $idOrNo
                || (string) ($doc['db_id'] ?? '') === $idOrNo) {
                return $doc;
            }
        }

        foreach (array_merge(
            $pageData['archived_documents'] ?? array(),
            $pageData['trash_documents'] ?? array()
        ) as $doc) {
            if ((string) ($doc['id'] ?? '') === $idOrNo
                || (string) ($doc['document_no'] ?? '') === $idOrNo
                || (string) ($doc['db_id'] ?? '') === $idOrNo) {
                return $doc;
            }
        }

        if (ctype_digit($idOrNo)) {
            $model = new DocumentVaultModel();
            $passport = $model->getDocumentPassport((int) $idOrNo);
            if (!empty($passport['passport'])) {
                return $this->mapVaultRowToUi($passport['passport'], true);
            }
            if (!empty($passport) && isset($passport['id'])) {
                return $this->mapVaultRowToUi($passport, true);
            }
        }

        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $demoDocuments
     * @return array<int, array<string, mixed>>
     */
    private function mergeDocuments(array $demoDocuments)
    {
        $merged = array();

        try {
            $vault = new DocumentVaultModel();
            $result = $vault->getDocuments(array('limit' => 200));
            foreach (($result['documents'] ?? array()) as $row) {
                $isDb = ($result['source'] ?? '') === 'database';
                $ui = $this->mapVaultRowToUi($row, $isDb);
                if (empty($ui['has_file'])) {
                    continue;
                }
                if ($this->isHtmlDocument($ui)) {
                    continue;
                }
                if (!$this->isFileDmsDocument($ui)) {
                    continue;
                }
                $merged[] = $ui;
            }
        } catch (\Throwable $e) {
            log_message('error', 'DmsUiDataService::mergeDocuments: ' . $e->getMessage());
        }

        return $merged;
    }

    /**
     * @param array<string, mixed> $doc
     * @return bool
     */
    private function isHtmlDocument(array $doc)
    {
        $fileName = strtolower((string) ($doc['file_name'] ?? ''));
        $mime = strtolower((string) ($doc['mime_type'] ?? ''));
        return substr($fileName, -5) === '.html'
            || substr($fileName, -4) === '.htm'
            || strpos($mime, 'html') !== false;
    }

    /**
     * @param array<string, mixed> $doc
     * @return bool
     */
    private function isFileDmsDocument(array $doc)
    {
        $dbId = (int) ($doc['db_id'] ?? $doc['id'] ?? 0);
        if ($dbId <= 0) {
            return false;
        }

        try {
            $vault = new DocumentVaultModel();
            $fileInfo = $vault->getDocumentFileInfo($dbId);
            $relative = str_replace('\\', '/', ltrim((string) ($fileInfo['file_path'] ?? ''), '/'));
            $absolute = (string) ($fileInfo['absolute_path'] ?? '');
            $isDmsPath = $relative !== '' && (
                strpos(strtolower($relative), 'file/dms/') === 0
                || strpos(strtolower($relative), 'files/user/') === 0
                || strpos(strtolower($relative), 'files/users/') === 0
                || strpos(strtolower($relative), 'files/companies/') === 0
                || strpos(strtolower($relative), '/dms/') !== false
            );
            if ($isDmsPath && $absolute !== '' && is_file($absolute)) {
                return true;
            }
        } catch (\Throwable $e) {
            return false;
        }

        return false;
    }

    /**
     * @param array<string, mixed> $row
     * @param bool                 $fromDb
     * @return array<string, mixed>
     */
    private function mapVaultRowToUi(array $row, $fromDb = false)
    {
        $dbId = (int) ($row['id'] ?? 0);
        $fileName = (string) ($row['file_name'] ?? '');
        $ext = pathinfo($fileName, PATHINFO_EXTENSION);
        $fileType = $ext !== '' ? strtoupper($ext) : 'PDF';
        $hasFile = false;
        $mimeType = 'application/pdf';

        if ($dbId > 0) {
            try {
                $vault = new DocumentVaultModel();
                $fileInfo = $vault->getDocumentFileInfo($dbId);
                $absolute = (string) ($fileInfo['absolute_path'] ?? '');
                $hasFile = $absolute !== '' && is_file($absolute);
                if ($hasFile) {
                    $fileName = (string) ($fileInfo['resolved_file_name'] ?? $fileInfo['file_name'] ?? $fileName);
                    $mimeType = $vault->resolveDocumentMimeType($fileName, (string) ($row['mime_type'] ?? $row['file_type'] ?? ''));
                    $ext = pathinfo($fileName, PATHINFO_EXTENSION);
                    if ($ext !== '') {
                        $fileType = strtoupper($ext);
                    }
                }
            } catch (\Throwable $e) {
                $hasFile = false;
            }
        }

        $meta = array();
        if (!empty($row['metadata_json'])) {
            $decoded = json_decode((string) $row['metadata_json'], true);
            if (is_array($decoded)) {
                $meta = $decoded;
            }
        }

        $deletedAt = substr((string) ($row['deleted_at'] ?? ''), 0, 10);

        return array(
            'id' => $fromDb && $dbId > 0 ? (string) $dbId : (string) ($row['document_no'] ?? $row['id'] ?? ''),
            'db_id' => $dbId > 0 ? $dbId : null,
            'is_demo' => false,
            'source' => $fromDb && $dbId > 0 ? 'database' : 'unavailable',
            'document_no' => (string) ($row['document_no'] ?? ($dbId > 0 ? 'DOC-' . $dbId : $row['id'] ?? '')),
            'title' => (string) ($row['title'] ?? $row['file_name'] ?? 'Untitled'),
            'description' => (string) ($row['description'] ?? ($row['title'] ?? '') . ' — stored in DMS vault.'),
            'type' => (string) ($row['document_type'] ?? $row['type'] ?? 'General'),
            'category' => (string) ($row['category'] ?? $meta['category'] ?? $row['document_type'] ?? 'General'),
            'folder' => (string) ($row['folder'] ?? $row['module'] ?? 'General'),
            'department' => (string) ($row['department'] ?? $row['module'] ?? 'Administration'),
            'owner' => (string) ($row['owner'] ?? $row['created_by'] ?? 'System'),
            'version' => strpos((string) ($row['version'] ?? ''), 'v') === 0
                ? (string) $row['version']
                : 'v' . (string) ($row['version'] ?? '1.0'),
            'status' => (string) ($row['status'] ?? 'Draft'),
            'approval_status' => (string) ($row['approval_status'] ?? '—'),
            'visibility' => (string) ($row['classification'] ?? $row['confidentiality'] ?? $row['visibility'] ?? 'Department'),
            'file_type' => $fileType,
            'file_size' => (string) ($row['file_size'] ?? '—'),
            'created_at' => substr((string) ($row['created_at'] ?? ''), 0, 10),
            'updated_at' => substr((string) ($row['updated_at'] ?? ''), 0, 10),
            'expiry_date' => substr((string) ($row['expiry_date'] ?? $meta['expiry_date'] ?? ''), 0, 10),
            'linked_module' => (string) ($row['module'] ?? $row['linked_module'] ?? ''),
            'linked_reference' => (string) ($row['linked_record_label'] ?? $row['linked_reference'] ?? $row['erp_record_no'] ?? ''),
            'tags' => isset($row['tags']) && is_array($row['tags']) ? $row['tags'] : array(),
            'mime_type' => $mimeType,
            'file_name' => $fileName,
            'has_file' => $hasFile,
            'preview_mode' => $hasFile ? $this->resolvePreviewMode($mimeType, $fileName) : 'missing',
            'deleted_at' => $deletedAt !== '' ? $deletedAt : null,
            'original_status' => (string) ($meta['original_status'] ?? ''),
            'deleted_by' => (string) ($meta['deleted_by'] ?? ''),
            'archived_by' => (string) ($meta['archived_by'] ?? ''),
            'archived_at' => substr((string) ($meta['archived_at'] ?? ''), 0, 10),
        );
    }

    /**
     * @param string $mime
     * @param string $fileName
     * @return string
     */
    private function resolvePreviewMode($mime, $fileName)
    {
        $mime = strtolower((string) $mime);
        $fileName = strtolower((string) $fileName);
        if (strpos($mime, 'pdf') !== false || substr($fileName, -4) === '.pdf') {
            return 'pdf';
        }
        if (strpos($mime, 'image/') === 0) {
            return 'image';
        }
        if (strpos($mime, 'text/') === 0 || substr($fileName, -5) === '.html' || substr($fileName, -4) === '.htm') {
            return 'iframe';
        }
        return 'iframe';
    }

    /**
     * @param array<int, array<string, mixed>> $documents
     * @return string
     */
    private function detectSource(array $documents)
    {
        return !empty($documents) ? 'database' : 'empty';
    }

    /**
     * @param array<string, mixed> $demo
     * @return array<string, mixed>
     */
    private function buildStats(array $demo)
    {
        $docs = isset($demo['documents']) && is_array($demo['documents']) ? $demo['documents'] : array();
        $tasks = isset($demo['assigned_tasks']) && is_array($demo['assigned_tasks']) ? $demo['assigned_tasks'] : array();
        $stats = array(
            'total' => count($docs),
            'pending_tasks' => count($tasks),
            'pending_approvals' => 0,
            'expiring' => 0,
            'published' => 0,
            'approved' => 0,
            'archived' => count(isset($demo['archived_documents']) && is_array($demo['archived_documents']) ? $demo['archived_documents'] : array()),
            'shared' => count(isset($demo['shares']) && is_array($demo['shares']) ? $demo['shares'] : array()),
            'confidential' => 0,
            'company_documents' => 0,
            'employee_documents' => 0,
        );

        foreach ($docs as $d) {
            if (!is_array($d)) { continue; }
            if ($this->isPendingApproval($d['approval_status'] ?? '')) { $stats['pending_approvals']++; }
            $status = strtolower(trim((string) ($d['status'] ?? '')));
            $approval = strtolower(trim((string) ($d['approval_status'] ?? '')));
            if ($this->documentIsExpiringSoon($d) || in_array($status, array('expiring soon','expired'), true)) { $stats['expiring']++; }
            if (in_array($status, array('published','approved','signed'), true) || $approval === 'approved') {
                $stats['published']++;
                $stats['approved']++;
            }
            $security = strtolower((string) ($d['security_level'] ?? $d['visibility'] ?? $d['confidentiality'] ?? ''));
            $scope = strtolower((string) ($d['document_scope'] ?? ''));
            if (strpos($security, 'confidential') !== false || strpos($security, 'restricted') !== false || $scope === 'confidential') {
                $stats['confidential']++;
            }
            if ($scope === 'company_general' || strtolower((string) ($d['business_scope'] ?? '')) === 'company general') {
                $stats['company_documents']++;
            }
            $module = strtolower((string) ($d['module'] ?? $d['business_module'] ?? ''));
            $type = strtolower((string) ($d['type'] ?? $d['document_type'] ?? ''));
            if (in_array($module, array('hr','hrms','human resources'), true)
                || preg_match('/employee|offer|appointment|payslip|appraisal/', $type)) {
                $stats['employee_documents']++;
            }
        }

        return $stats;
    }

    /**
     * @param array<int, array<string, mixed>> $documents
     * @return array<int, array<string, mixed>>
     */
    private function loadVersions(array $documents)
    {
        $docById = array();
        foreach ($documents as $doc) {
            $id = (int) ($doc['db_id'] ?? $doc['id'] ?? 0);
            if ($id > 0) {
                $docById[$id] = $doc;
            }
        }

        if (empty($docById)) {
            return array();
        }

        $rows = array();
        $coveredDocIds = array();

        try {
            if (class_exists('\\Config\\DmsDatabase')) {
                $db = \Config\DmsDatabase::ci();
                if ($db->tableExists('dms_document_versions') && $db->tableExists('dms_documents')) {
                    $result = $db->table('dms_document_versions v')
                        ->select('v.*, d.document_title, d.owner_name, d.created_by')
                        ->join('dms_documents d', 'd.id = v.document_id', 'inner')
                        ->whereIn('v.document_id', array_keys($docById))
                        ->orderBy('v.uploaded_at', 'DESC')
                        ->get()
                        ->getResultArray();
                    if (is_array($result)) {
                        $rows = $result;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'DmsUiDataService::loadVersions: ' . $e->getMessage());
        }

        $versions = array();
        foreach ($rows as $row) {
            $docId = (int) ($row['document_id'] ?? 0);
            if ($docId <= 0 || !isset($docById[$docId])) {
                continue;
            }
            $coveredDocIds[$docId] = true;
            $versions[] = $this->mapVersionRowToUi($row, $docById[$docId]);
        }

        foreach ($docById as $docId => $doc) {
            if (isset($coveredDocIds[$docId])) {
                continue;
            }
            $versions[] = $this->mapDocumentAsVersion($doc);
        }

        usort($versions, function ($a, $b) {
            $aTime = strtotime((string) ($a['uploadedAt'] ?? '')) ?: 0;
            $bTime = strtotime((string) ($b['uploadedAt'] ?? '')) ?: 0;
            if ($aTime === $bTime) {
                return strcmp((string) ($b['version'] ?? ''), (string) ($a['version'] ?? ''));
            }

            return $bTime <=> $aTime;
        });

        return $versions;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $doc
     * @return array<string, mixed>
     */
    private function mapVersionRowToUi(array $row, array $doc)
    {
        $versionNo = (string) ($row['version_no'] ?? $row['version'] ?? '1.0');
        $status = (string) ($row['status'] ?? '');
        if ($status === '') {
            $status = !empty($row['is_current']) ? 'Active' : 'Archived';
        }
        $bytes = (int) ($row['file_size'] ?? 0);
        if ($bytes <= 0) {
            $bytes = (int) preg_replace('/[^0-9]/', '', (string) ($doc['file_size'] ?? '0'));
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'doc_id' => (string) ($doc['id'] ?? $row['document_id'] ?? ''),
            'doc' => (string) ($row['document_title'] ?? $doc['title'] ?? 'Untitled'),
            'version' => strpos($versionNo, 'v') === 0 ? $versionNo : 'v' . $versionNo,
            'uploadedBy' => $this->resolveVersionUploader($row, $doc),
            'uploadedAt' => substr((string) ($row['uploaded_at'] ?? $row['created_at'] ?? $doc['updated_at'] ?? ''), 0, 10),
            'note' => (string) ($row['change_reason'] ?? $row['change_notes'] ?? 'Version uploaded'),
            'size' => $bytes > 0 ? $this->formatBytes($bytes) : (string) ($doc['file_size'] ?? '—'),
            'status' => $status,
            'is_current' => !empty($row['is_current']) || strtolower($status) === 'active',
        );
    }

    /**
     * @param array<string, mixed> $doc
     * @return array<string, mixed>
     */
    private function mapDocumentAsVersion(array $doc)
    {
        $versionNo = (string) ($doc['version'] ?? 'v1.0');
        $bytes = (int) preg_replace('/[^0-9]/', '', (string) ($doc['file_size'] ?? '0'));

        return array(
            'id' => 0,
            'doc_id' => (string) ($doc['id'] ?? ''),
            'doc' => (string) ($doc['title'] ?? 'Untitled'),
            'version' => strpos($versionNo, 'v') === 0 ? $versionNo : 'v' . $versionNo,
            'uploadedBy' => (string) ($doc['owner'] ?? 'System'),
            'uploadedAt' => (string) ($doc['updated_at'] ?? $doc['created_at'] ?? ''),
            'note' => 'Current document version',
            'size' => $bytes > 0 ? $this->formatBytes($bytes) : (string) ($doc['file_size'] ?? '—'),
            'status' => 'Active',
            'is_current' => true,
        );
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $doc
     * @return string
     */
    private function resolveVersionUploader(array $row, array $doc)
    {
        $uploadedBy = trim((string) ($row['uploaded_by'] ?? ''));
        if ($uploadedBy !== '' && !ctype_digit($uploadedBy)) {
            return $uploadedBy;
        }

        $ownerName = trim((string) ($row['owner_name'] ?? $doc['owner'] ?? ''));
        if ($ownerName !== '') {
            return $ownerName;
        }

        $userMap = array(
            '1' => 'ERP User',
            '2' => 'HR Team',
            '3' => 'Sales Lead',
        );

        return isset($userMap[$uploadedBy]) ? $userMap[$uploadedBy] : 'System';
    }
}
