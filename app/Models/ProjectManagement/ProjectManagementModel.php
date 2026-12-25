<?php

namespace App\Models\ProjectManagement;

use App\Models\ERP\ERPProfileModel;
use App\Services\ProjectManagement\ProjectManagementNotificationService;

/**
 * ProjectManagementModel
 * Core backend model for PMS Phase 1.
 *
 * Scope intentionally excludes HRMS appraisal, employee performance evidence,
 * and all-module work tracking. PMS stores project-related work only.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementModel extends ProjectManagementBaseModel
{
    public function readiness(): array
    {
        $missingTables = array();
        foreach ($this->pmTables as $table) {
            if (!$this->tableExists($table)) {
                $missingTables[] = $table;
            }
        }

        // Table-only checks are not enough for PMS upgrades. Older Phase 11/12
        // databases can contain the table while still missing columns required by
        // the current workflow, Agile, release, document and permission features.
        $requiredColumns = array(
            'projects' => array('template_key', 'health', 'priority', 'owner_user_id', 'deleted_at'),
            'project_members' => array('people_id', 'project_role_id', 'access_level', 'allocation_percent', 'member_source'),
            'brand_template_settings' => array('meeting_types_json', 'project_statuses_json', 'tab_visibility_json'),
            'project_configurations' => array('workflow_columns_json', 'work_item_types_json', 'feature_flags_json', 'meeting_types_json', 'field_rules_json', 'configuration_version'),
            'work_items' => array('story_points', 'backlog_rank', 'ready_for_sprint', 'acceptance_summary', 'type_fields_json', 'blocked_reason', 'completion_note', 'reopen_reason', 'assigned_team_id', 'assigned_team_name'),
            'work_item_relationships' => array('source_work_item_id', 'target_work_item_id', 'relationship_type', 'created_by_id', 'created_by_name', 'created_at'),
            'custom_field_definitions' => array('brand_id', 'project_id', 'entity_type', 'field_key', 'label', 'field_type', 'is_required', 'default_value_json', 'sort_order', 'is_active', 'archived_at'),
            'custom_field_options' => array('brand_id', 'field_id', 'option_value', 'option_label', 'sort_order', 'is_active'),
            'custom_field_values' => array('brand_id', 'project_id', 'field_id', 'entity_type', 'entity_id', 'value_json'),
            'meetings' => array('sprint_id', 'ceremony_data_json'),
            'timesheets' => array('submitted_at', 'reviewed_by_id', 'reviewed_by_name', 'reviewed_at', 'rejection_reason'),
            'documents' => array('root_document_id', 'version_no', 'is_current', 'file_name', 'original_file_name', 'mime_type', 'file_size', 'checksum_sha256'),
            'comments' => array('thread_root_id', 'thread_status', 'resolved_by_id', 'resolved_by_name', 'resolved_at'),
            'message_threads' => array('thread_type', 'direct_key', 'source_id', 'last_message_id', 'last_message_at', 'last_message_preview', 'status'),
            'message_thread_members' => array('thread_id', 'user_id', 'last_read_message_id', 'last_read_at', 'unread_count', 'status'),
            'messages' => array('thread_id', 'sender_id', 'parent_message_id', 'message_type', 'body', 'has_attachments', 'edited_at', 'deleted_at'),
            'message_attachments' => array('thread_id', 'message_id', 'storage_reference', 'original_file_name', 'size_bytes', 'deleted_at'),
            'message_mentions' => array('thread_id', 'message_id', 'mention_type', 'mention_entity_id', 'recipient_user_id', 'read_at'),
            'message_contexts' => array('thread_id', 'message_id', 'project_id', 'context_type', 'context_id', 'context_key', 'relation_type', 'snapshot_json', 'created_by_user_id'),
            'notifications' => array('recipient_user_id', 'notification_type', 'category', 'project_id', 'context_type', 'context_id', 'context_sub_id', 'target_page', 'source_key', 'read_at', 'deleted_at'),
            'saved_views' => array('user_id', 'page_key', 'view_name', 'filters_json', 'sort_json', 'layout_key', 'is_default'),
            'sprints' => array('planned_points_snapshot', 'completed_points_snapshot', 'carryover_points_snapshot', 'completion_note'),
            'sprint_work_items' => array('carryover_from_sprint_id', 'removed_at'),
            'sprint_burndown' => array('planned_points', 'completed_points', 'remaining_points'),
            'releases' => array('version_label', 'status', 'target_date', 'release_notes', 'planned_points_snapshot', 'completed_points_snapshot', 'item_count_snapshot', 'completed_item_count_snapshot'),
            'release_work_items' => array('removed_at'),
            'project_roles' => array('default_access_level', 'is_system', 'status'),
            'project_role_permissions' => array('allowed'),
            'permission_audit_logs' => array('target_user_id', 'target_role_id', 'permission_key', 'old_value', 'new_value'),
        );

        $missingColumns = array();
        foreach ($requiredColumns as $tableKey => $columns) {
            $table = $this->tableName($tableKey);
            if (in_array($table, $missingTables, true)) {
                continue;
            }
            foreach ($columns as $column) {
                if (!$this->columnExists($table, $column)) {
                    $missingColumns[] = $table . '.' . $column;
                }
            }
        }

        $ready = empty($missingTables) && empty($missingColumns);

        $patchByTable = array(
            'pm_message_threads' => 'PMS_Phase14D_Messaging_Schema_Reconciliation_Patch.sql',
            'pm_message_thread_members' => 'PMS_Phase14D_Messaging_Schema_Reconciliation_Patch.sql',
            'pm_messages' => 'PMS_Phase14D_Messaging_Schema_Reconciliation_Patch.sql',
            'pm_message_attachments' => 'PMS_Phase14D_Messaging_Schema_Reconciliation_Patch.sql',
            'pm_message_mentions' => 'PMS_Phase14D_Messaging_Schema_Reconciliation_Patch.sql',
            'pm_message_contexts' => 'PMS_Phase14D_Messaging_Schema_Reconciliation_Patch.sql',
            'pm_notifications' => 'PMS_Phase14E1_Notifications_Inbox_Completion_Patch.sql',
            'pm_work_item_relationships' => 'PMS_Phase14F_Work_Item_Relationships_Patch.sql',
            'pm_custom_field_definitions' => 'PMS_Phase14G_Custom_Fields_Patch.sql',
            'pm_custom_field_options' => 'PMS_Phase14G_Custom_Fields_Patch.sql',
            'pm_custom_field_values' => 'PMS_Phase14G_Custom_Fields_Patch.sql',
            'pm_saved_views' => 'PMS_Phase14H_Global_Search_Saved_Views_Patch.sql',
        );
        $requiredPatches = array();
        foreach ($missingTables as $table) {
            if (!empty($patchByTable[$table])) $requiredPatches[$patchByTable[$table]] = true;
        }
        foreach ($missingColumns as $missingColumn) {
            $parts = explode('.', (string) $missingColumn, 2);
            $table = $parts[0] ?? '';
            if (!empty($patchByTable[$table])) $requiredPatches[$patchByTable[$table]] = true;
        }

        return array(
            'ready' => $ready,
            'database' => 'project_management_db',
            'schema_target' => 'phase_14j_core_complete',
            'missing_tables' => $missingTables,
            'missing_columns' => $missingColumns,
            'upgrade_required' => !$ready,
            'required_patches' => array_values(array_keys($requiredPatches)),
            'upgrade_file' => null,
            'note' => $ready
                ? 'PMS core schema is aligned through Phase 14J.'
                : 'Install only the incremental patch(es) for the reported missing tables/columns; do not rerun the full PMS database dump.',
        );
    }

    public function getLookups(array $context): array
    {
        // Permission/catalog reads must not repair-write ERP/PMS security tables.
        $brandId = $this->brandId($context);
        $projectStatuses = $this->getBrandSettingValue($brandId, 'project_statuses', array('Draft','Planned','Active','On Hold','At Risk','Delayed','Completed','Cancelled'));
        $workTypes = $this->getBrandSettingValue($brandId, 'work_item_types', array('Task','Sub-task','Story','Bug','Feature','Issue','Change Request','Risk Action','Meeting Action','Checklist Item'));
        $companyDefaults = array_merge(array('default_template_key'=>'internal_company','default_project_status'=>'active','default_priority'=>'normal','project_code_prefix'=>'PM','default_health'=>'healthy'), $this->getBrandSettingValue($brandId, 'company_general', array()));
        $presets = $this->getTemplates(true, $brandId);
        return array(
            'presets' => $presets,
            // Backward-compatible alias while the UI/API migrates from template terminology.
            'templates' => $presets,
            'projects' => $this->getProjects($context, array('limit' => 200, 'active_only' => 1)),
            'people' => $this->getPeopleOptions($context),
            'project_roles' => array_values(array_filter($this->getProjectRoles($context), function ($role) { return (string) ($role['status'] ?? 'active') === 'active'; })),
            'company_defaults' => $companyDefaults,
            'statuses' => $projectStatuses,
            'health' => array('healthy', 'watch', 'at_risk', 'blocked', 'delayed'),
            'priorities' => array('critical', 'high', 'normal', 'low'),
            'work_statuses' => array('Backlog', 'To Do', 'In Progress', 'Review', 'QA Review', 'Blocked', 'Done', 'Completed'),
            'work_types' => $workTypes,
        );
    }

    public function getTemplates(bool $activeOnly = true, ?int $brandId = null): array
    {
        if ($brandId !== null && $brandId > 0 && $this->tableExists($this->tableName('brand_template_settings'))) {
            $configured = $this->getBrandTemplateConfigurations($brandId);
            if ($activeOnly) {
                $configured = array_values(array_filter($configured, function ($row) {
                    return !empty($row['is_enabled']);
                }));
            }
            return $configured;
        }

        $where = $activeOnly ? 'WHERE is_active = 1' : '';
        $rows = $this->fetchAll(
            'SELECT * FROM ' . $this->tableName('templates') . ' ' . $where . ' ORDER BY sort_order ASC, template_name ASC'
        );

        $templates = array();
        foreach ($rows as $row) {
            $templates[] = $this->normalizeTemplateRow($row);
        }

        return $templates;
    }

    public function getDashboard(array $context): array
    {
        $brandId = $this->brandId($context);
        $scope = $this->getDashboardProjectScope($context);
        $projectIds = is_array($scope['project_ids'] ?? null) ? $scope['project_ids'] : array();
        // Planning is forward-looking: archived projects stay readable elsewhere
        // but must not inflate planning counts, lists or the hero.
        $projectIds = $this->activePlanningProjectIds($brandId, $projectIds);
        $scope['project_ids'] = $projectIds;
        $scope['project_count'] = count($projectIds);
        $scope['excludes_archived'] = true;
        $displayName = $this->safeString($context['display_name'] ?? 'ERP User');

        $emptySummary = array(
            'total_projects' => 0,
            'active_projects' => 0,
            'at_risk_projects' => 0,
            'blocked_work' => 0,
            'pending_reviews' => 0,
            'due_this_week' => 0,
            'overdue_work' => 0,
            'at_risk_milestones' => 0,
            'completed_this_month' => 0,
            'upcoming_meetings' => 0,
            'timesheet_minutes_week' => 0,
            'current_documents' => 0,
            'decisions_required' => 0,
        );

        // Inclusive 7-day window: today plus the next six days. This must match
        // the BETWEEN CURDATE() AND CURDATE()+6 predicate used by due_this_week.
        $planningWindow = array(
            'label' => 'Next 7 days',
            'start_date' => $this->today(),
            'end_date' => date('Y-m-d', strtotime($this->today() . ' +6 days')),
            'days' => 7,
        );

        if (empty($projectIds)) {
            return array(
                'identity' => array('display_name' => $displayName),
                'scope' => $scope,
                'summary' => $emptySummary,
                'planning_window' => $planningWindow,
                'projects' => array(),
                'priority_work' => array(),
                'milestones' => array(),
                'activity' => array(),
                'template_usage' => array(),
                'health_snapshot' => array(),
            );
        }

        $projectPlaceholders = implode(',', array_fill(0, count($projectIds), '?'));
        $projectParams = array_merge(array($brandId), $projectIds);
        $terminalWorkPredicate = $this->projectAwareWorkStatusPredicate('w.project_id', 'w.status', $brandId, $projectIds, true);
        $completionWorkPredicate = $this->projectAwareWorkStatusPredicate('w.project_id', 'w.status', $brandId, $projectIds, false);
        $reviewWorkSql = "LOWER(TRIM(w.status)) IN ('review','qa review','inspection','quality check','customer review','validation','comparison','approval')";

        $summary = $emptySummary;
        $summary['total_projects'] = count($projectIds);
        $summary['active_projects'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('projects') . ' p WHERE p.brand_id = ? AND p.id IN (' . $projectPlaceholders . ") AND p.deleted_at IS NULL AND LOWER(TRIM(COALESCE(p.status,''))) = 'active'",
            $projectParams,
            0
        );
        $summary['at_risk_projects'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('projects') . " p WHERE p.brand_id = ? AND p.id IN (" . $projectPlaceholders . ") AND p.deleted_at IS NULL AND LOWER(TRIM(COALESCE(p.status,''))) NOT IN ('completed','cancelled','archived') AND LOWER(p.health) IN ('at_risk','at risk','blocked','delayed')",
            $projectParams,
            0
        );
        $summary['blocked_work'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('work_items') . " w WHERE w.brand_id = ? AND w.project_id IN (" . $projectPlaceholders . ") AND w.deleted_at IS NULL AND (LOWER(w.status) LIKE '%blocked%' OR LOWER(w.status) LIKE '%rework%' OR LOWER(w.status) LIKE '%exception%')",
            $projectParams,
            0
        );
        $summary['pending_reviews'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' w WHERE w.brand_id = ? AND w.project_id IN (' . $projectPlaceholders . ') AND w.deleted_at IS NULL AND ' . $reviewWorkSql,
            $projectParams,
            0
        );
        $summary['due_this_week'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' w WHERE w.brand_id = ? AND w.project_id IN (' . $projectPlaceholders . ') AND w.deleted_at IS NULL AND w.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 6 DAY) AND NOT (' . $terminalWorkPredicate['sql'] . ')',
            array_merge($projectParams, $terminalWorkPredicate['params']),
            0
        );
        $summary['overdue_work'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' w WHERE w.brand_id = ? AND w.project_id IN (' . $projectPlaceholders . ') AND w.deleted_at IS NULL AND w.due_date IS NOT NULL AND w.due_date < CURDATE() AND NOT (' . $terminalWorkPredicate['sql'] . ')',
            array_merge($projectParams, $terminalWorkPredicate['params']),
            0
        );
        $summary['at_risk_milestones'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('milestones') . " m WHERE m.brand_id = ? AND m.project_id IN (" . $projectPlaceholders . ") AND m.status NOT IN ('completed','cancelled') AND (LOWER(m.health) IN ('at_risk','at risk','blocked','delayed') OR (m.due_date IS NOT NULL AND m.due_date < CURDATE()))",
            $projectParams,
            0
        );
        $summary['completed_this_month'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' w WHERE w.brand_id = ? AND w.project_id IN (' . $projectPlaceholders . ') AND w.deleted_at IS NULL AND ' . $completionWorkPredicate['sql'] . " AND COALESCE(w.updated_at, w.created_at) >= DATE_FORMAT(CURDATE(), '%Y-%m-01')",
            array_merge($projectParams, $completionWorkPredicate['params']),
            0
        );
        $summary['upcoming_meetings'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('meetings') . " mt WHERE mt.brand_id = ? AND mt.project_id IN (" . $projectPlaceholders . ") AND mt.scheduled_at >= NOW() AND LOWER(mt.status) NOT IN ('completed','cancelled')",
            $projectParams,
            0
        );
        $summary['timesheet_minutes_week'] = (int) $this->scalar(
            'SELECT COALESCE(SUM(minutes), 0) FROM ' . $this->tableName('timesheets') . " ts WHERE ts.brand_id = ? AND ts.project_id IN (" . $projectPlaceholders . ") AND ts.work_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND LOWER(TRIM(COALESCE(ts.status,''))) = 'approved'",
            $projectParams,
            0
        );
        if ($this->tableExists($this->tableName('documents'))) {
            $summary['current_documents'] = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('documents') . " d WHERE d.brand_id = ? AND d.project_id IN (" . $projectPlaceholders . ") AND LOWER(d.status) NOT IN ('deleted','archived') AND COALESCE(d.is_current, 1) = 1",
                $projectParams,
                0
            );
        }
        $summary['decisions_required'] = $summary['at_risk_projects']
            + $summary['blocked_work']
            + $summary['pending_reviews']
            + $summary['at_risk_milestones'];

        $projectRows = $this->fetchAll(
            'SELECT p.*, t.template_name, COALESCE(bts.features_json, t.features_json) AS features_json, COALESCE(bts.board_columns_json, t.board_columns_json) AS board_columns_json, COALESCE(bts.work_item_types_json, t.work_item_types_json) AS work_item_types_json, t.milestone_labels_json, ' .
            '       (SELECT COUNT(*) FROM ' . $this->tableName('project_members') . " pm WHERE pm.project_id = p.id AND pm.brand_id = p.brand_id AND pm.status = 'active') AS member_count, " .
            '       (SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' wi WHERE wi.project_id = p.id AND wi.brand_id = p.brand_id AND wi.deleted_at IS NULL) AS work_count, ' .
            '       0 AS open_work_count, ' .
            '       (SELECT COUNT(*) FROM ' . $this->tableName('work_items') . " wi WHERE wi.project_id = p.id AND wi.brand_id = p.brand_id AND wi.deleted_at IS NULL AND (LOWER(wi.status) LIKE '%blocked%' OR LOWER(wi.status) LIKE '%rework%' OR LOWER(wi.status) LIKE '%exception%')) AS blocked_count, " .
            '       (SELECT COUNT(*) FROM ' . $this->tableName('milestones') . ' m WHERE m.project_id = p.id AND m.brand_id = p.brand_id) AS milestone_count, ' .
            '       (SELECT COUNT(*) FROM ' . $this->tableName('meetings') . ' mt WHERE mt.project_id = p.id AND mt.brand_id = p.brand_id) AS meeting_count, ' .
            '       (SELECT COUNT(*) FROM ' . $this->tableName('documents') . " d WHERE d.project_id = p.id AND d.brand_id = p.brand_id AND LOWER(d.status) NOT IN ('deleted','archived') AND COALESCE(d.is_current, 1) = 1) AS document_count, " .
            '       (SELECT m2.title FROM ' . $this->tableName('milestones') . " m2 WHERE m2.project_id = p.id AND m2.brand_id = p.brand_id AND m2.status NOT IN ('completed','cancelled') ORDER BY m2.due_date IS NULL, m2.due_date ASC, m2.id ASC LIMIT 1) AS next_milestone " .
            'FROM ' . $this->tableName('projects') . ' p ' .
            'LEFT JOIN ' . $this->tableName('templates') . ' t ON t.template_key = p.template_key ' .
            'LEFT JOIN ' . $this->tableName('brand_template_settings') . ' bts ON bts.brand_id = p.brand_id AND bts.template_key = p.template_key ' .
            'WHERE p.brand_id = ? AND p.id IN (' . $projectPlaceholders . ') AND p.deleted_at IS NULL ' .
            "ORDER BY CASE WHEN LOWER(p.health) IN ('blocked','delayed','at_risk','at risk') THEN 0 ELSE 1 END ASC, p.due_date IS NULL ASC, p.due_date ASC, p.updated_at DESC LIMIT 8",
            $projectParams
        );
        $dashboardWorkStateCounts = $this->projectWorkStateCounts($brandId, $projectIds);
        $projects = array();
        foreach ($projectRows as $row) {
            $rowProjectId = (int) ($row['id'] ?? 0);
            if (isset($dashboardWorkStateCounts[$rowProjectId])) {
                $row['open_work_count'] = (int) ($dashboardWorkStateCounts[$rowProjectId]['open'] ?? 0);
                $row['work_count'] = (int) ($dashboardWorkStateCounts[$rowProjectId]['total'] ?? ($row['work_count'] ?? 0));
            }
            $projects[] = $this->normalizeProjectRow($row);
        }

        $priorityRows = $this->fetchAll(
            'SELECT w.*, p.title AS project_title, p.project_code, p.template_key, t.template_name, ' .
            '       m.id AS project_member_id, m.people_id AS owner_people_id ' .
            'FROM ' . $this->tableName('work_items') . ' w ' .
            'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = w.project_id AND p.brand_id = w.brand_id AND p.deleted_at IS NULL ' .
            'LEFT JOIN ' . $this->tableName('templates') . ' t ON t.template_key = p.template_key ' .
            'LEFT JOIN ' . $this->tableName('brand_template_settings') . ' bts ON bts.brand_id = p.brand_id AND bts.template_key = p.template_key ' .
            'LEFT JOIN ' . $this->tableName('project_members') . " m ON m.brand_id = w.brand_id AND m.project_id = w.project_id AND m.user_id = w.owner_user_id AND m.status = 'active' " .
            'WHERE w.brand_id = ? AND w.project_id IN (' . $projectPlaceholders . ') AND w.deleted_at IS NULL AND NOT (' . $terminalWorkPredicate['sql'] . ') ' .
            "AND ((LOWER(w.status) LIKE '%blocked%' OR LOWER(w.status) LIKE '%rework%' OR LOWER(w.status) LIKE '%exception%') OR LOWER(w.priority) IN ('critical','high') OR (w.due_date IS NOT NULL AND w.due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY))) " .
            "ORDER BY CASE WHEN (LOWER(w.status) LIKE '%blocked%' OR LOWER(w.status) LIKE '%rework%' OR LOWER(w.status) LIKE '%exception%') THEN 0 ELSE 1 END ASC, " .
            'CASE WHEN w.due_date IS NOT NULL AND w.due_date < CURDATE() THEN 0 ELSE 1 END ASC, ' .
            "FIELD(LOWER(w.priority), 'critical', 'high', 'normal', 'low') ASC, w.due_date IS NULL ASC, w.due_date ASC, w.updated_at DESC LIMIT 8",
            array_merge($projectParams, $terminalWorkPredicate['params'])
        );
        $priorityWork = array();
        $today = $this->today();
        foreach ($priorityRows as $row) {
            $item = $this->normalizeWorkItemRow($row);
            $statusKey = strtolower(trim((string) ($item['status'] ?? '')));
            $item['is_blocked'] = strpos($statusKey, 'blocked') !== false || strpos($statusKey, 'rework') !== false || strpos($statusKey, 'exception') !== false;
            $item['is_overdue'] = !empty($item['due_date']) && (string) $item['due_date'] < $today;
            $priorityWork[] = $item;
        }

        $linkingAvailable = $this->tableExists($this->tableName('milestone_work_items'));
        $linkStatsSql = '0 AS linked_items, 0 AS linked_completed_items, 0 AS linked_cancelled_items, 0 AS linked_resolved_items, 0 AS linked_blocked_items, 0 AS linked_overdue_items';
        $milestoneRows = $this->fetchAll(
            'SELECT m.*, p.title AS project_title, p.project_code, ' . $linkStatsSql . ' ' .
            'FROM ' . $this->tableName('milestones') . ' m ' .
            'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = m.project_id AND p.brand_id = m.brand_id AND p.deleted_at IS NULL ' .
            'WHERE m.brand_id = ? AND m.project_id IN (' . $projectPlaceholders . ") AND m.status NOT IN ('completed','cancelled') " .
            'ORDER BY CASE WHEN m.due_date IS NOT NULL AND m.due_date < CURDATE() THEN 0 ELSE 1 END ASC, m.due_date IS NULL ASC, m.due_date ASC, m.id DESC LIMIT 6',
            $projectParams
        );
        $dashboardMilestoneIds = array_values(array_filter(array_map(static function (array $row): int {
            return (int) ($row['id'] ?? 0);
        }, $milestoneRows)));
        $dashboardMilestoneStats = $this->milestoneWorkStateStats($brandId, $dashboardMilestoneIds);
        $milestones = array();
        foreach ($milestoneRows as $row) {
            $milestoneId = (int) ($row['id'] ?? 0);
            if (isset($dashboardMilestoneStats[$milestoneId])) {
                $row = array_merge($row, $dashboardMilestoneStats[$milestoneId]);
            }
            $row['linking_available'] = $linkingAvailable ? 1 : 0;
            $milestones[] = $this->normalizeMilestoneRow($row);
        }

        $activityRows = $this->fetchAll(
            'SELECT a.*, p.title AS project_title, p.project_code FROM ' . $this->tableName('activity_logs') . ' a ' .
            'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = a.project_id AND p.brand_id = a.brand_id AND p.deleted_at IS NULL ' .
            'WHERE a.brand_id = ? AND a.project_id IN (' . $projectPlaceholders . ') ' .
            'ORDER BY a.created_at DESC, a.id DESC LIMIT 10',
            $projectParams
        );
        $activity = array();
        foreach ($activityRows as $row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['project_id'] = !empty($row['project_id']) ? (int) $row['project_id'] : null;
            $row['object_id'] = !empty($row['object_id']) ? (int) $row['object_id'] : null;
            $row['metadata'] = $this->jsonDecode($row['metadata_json'] ?? '[]');
            $activity[] = $row;
        }

        return array(
            'identity' => array('display_name' => $displayName),
            'scope' => $scope,
            'summary' => $summary,
            'planning_window' => $planningWindow,
            'projects' => $projects,
            'priority_work' => $priorityWork,
            'milestones' => $milestones,
            'activity' => $activity,
            'template_usage' => $this->getTemplateUsage($brandId, $projectIds),
            'health_snapshot' => $this->getHealthSnapshot($brandId, $projectIds),
        );
    }

    public function getMyProjectWork(array $context): array
    {
        $brandId = $this->brandId($context);
        $userId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $displayName = $this->safeString($context['display_name'] ?? '');

        $empty = array(
            'identity' => array(
                'user_id' => $userId,
                'display_name' => $displayName,
                'project_count' => 0,
            ),
            'summary' => array(
                'assigned_open' => 0,
                'due_today' => 0,
                'overdue' => 0,
                'blocked' => 0,
                'this_week_minutes' => 0,
                'this_week_hours' => 0,
                'upcoming_meetings' => 0,
                'open_actions' => 0,
                'owned_milestones' => 0,
                'draft_timesheets' => 0,
                'rejected_timesheets' => 0,
                'review_queue' => 0,
            ),
            'projects' => array(),
            'work_items' => array(),
            'milestones' => array(),
            'meetings' => array(),
            'meeting_actions' => array(),
            'timesheets' => array(),
            'review_queue' => array(),
            'activity' => array(),
        );

        if ($userId <= 0 && $displayName === '') {
            return $empty;
        }

        $memberWhere = '';
        $memberIdentityParam = null;
        if ($userId > 0) {
            $memberWhere = 'pm.user_id = ?';
            $memberIdentityParam = $userId;
        } else {
            $memberWhere = 'LOWER(pm.display_name) = ?';
            $memberIdentityParam = strtolower($displayName);
        }

        $memberships = $this->fetchAll(
            'SELECT pm.id AS project_member_id, pm.project_id, pm.role_name, pm.access_level, pm.allocation_percent, pm.display_name, ' .
            '       p.project_code, p.title AS project_title, p.status AS project_status, p.health AS project_health, p.template_key ' .
            'FROM ' . $this->tableName('project_members') . ' pm ' .
            'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = pm.project_id AND p.brand_id = pm.brand_id AND p.deleted_at IS NULL ' .
            "WHERE pm.brand_id = ? AND pm.status = 'active' AND " . $memberWhere . ' ' .
            'ORDER BY p.title ASC, pm.id ASC',
            array($brandId, $memberIdentityParam)
        );

        $projectIds = array();
        $projectIdMap = array();
        foreach ($memberships as &$membership) {
            $projectId = (int) ($membership['project_id'] ?? 0);
            $membership['project_member_id'] = (int) ($membership['project_member_id'] ?? 0);
            $membership['project_id'] = $projectId;
            $membership['allocation_percent'] = (int) ($membership['allocation_percent'] ?? 0);
            if ($projectId > 0 && !isset($projectIdMap[$projectId])) {
                $projectIds[] = $projectId;
                $projectIdMap[$projectId] = true;
            }
        }
        unset($membership);

        $empty['identity']['project_count'] = count($projectIds);
        $empty['projects'] = $memberships;
        if (empty($projectIds)) {
            return $empty;
        }

        // Team-assigned work also belongs in My Project Work for selected Team
        // participants. getWorkItems annotates the current-user assignment state
        // without changing the responsible-individual owner field.
        $workFilters = array('limit' => 300, 'sort' => 'due');
        $allAssignedWork = $this->getWorkItems($context, $workFilters);
        $workItems = array();
        $today = $this->today();
        foreach ($allAssignedWork as $workItem) {
            $projectId = (int) ($workItem['project_id'] ?? 0);
            if (!isset($projectIdMap[$projectId])) {
                continue;
            }
            if ($userId > 0 && empty($workItem['is_assigned_to_current_user'])) {
                continue;
            }
            if ($userId <= 0 && strtolower((string) ($workItem['owner_name'] ?? '')) !== strtolower($displayName)) {
                continue;
            }
            $status = strtolower(trim((string) ($workItem['status'] ?? '')));
            $isClosed = $this->isProjectTerminalWorkStatus($brandId, $projectId, $status);
            $isBlocked = strpos($status, 'blocked') !== false || strpos($status, 'rework') !== false || strpos($status, 'exception') !== false;
            $dueDate = (string) ($workItem['due_date'] ?? '');
            $workItem['is_closed'] = $isClosed;
            $workItem['is_blocked'] = $isBlocked;
            $workItem['is_due_today'] = !$isClosed && $dueDate !== '' && $dueDate === $today;
            $workItem['is_overdue'] = !$isClosed && $dueDate !== '' && $dueDate < $today;
            $workItems[] = $workItem;
        }

        usort($workItems, function (array $a, array $b): int {
            $aClosed = !empty($a['is_closed']);
            $bClosed = !empty($b['is_closed']);
            if ($aClosed !== $bClosed) {
                return $aClosed ? 1 : -1;
            }
            $aOverdue = !empty($a['is_overdue']);
            $bOverdue = !empty($b['is_overdue']);
            if ($aOverdue !== $bOverdue) {
                return $aOverdue ? -1 : 1;
            }
            $aDue = (string) ($a['due_date'] ?? '9999-12-31');
            $bDue = (string) ($b['due_date'] ?? '9999-12-31');
            if ($aDue !== $bDue) {
                return strcmp($aDue, $bDue);
            }
            return strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? ''));
        });
        $assignedOpen = 0;
        $dueToday = 0;
        $overdue = 0;
        $blocked = 0;
        foreach ($workItems as $workItem) {
            if (empty($workItem['is_closed'])) {
                $assignedOpen++;
            }
            if (!empty($workItem['is_due_today'])) {
                $dueToday++;
            }
            if (!empty($workItem['is_overdue'])) {
                $overdue++;
            }
            if (!empty($workItem['is_blocked']) && empty($workItem['is_closed'])) {
                $blocked++;
            }
        }
        $workItems = array_slice($workItems, 0, 120);

        $milestoneFilters = array('limit' => 250, 'due' => 'upcoming');
        if ($userId > 0) {
            $milestoneFilters['owner_user_id'] = $userId;
        } else {
            $milestoneFilters['owner'] = $displayName;
        }
        $milestonesAll = $this->getMilestones($context, $milestoneFilters);
        $milestones = array();
        foreach ($milestonesAll as $milestone) {
            $projectId = (int) ($milestone['project_id'] ?? 0);
            if (!isset($projectIdMap[$projectId])) {
                continue;
            }
            $matchesOwner = $userId > 0
                ? (int) ($milestone['owner_user_id'] ?? 0) === $userId
                : strtolower((string) ($milestone['owner_name'] ?? '')) === strtolower($displayName);
            if (!$matchesOwner) {
                continue;
            }
            $dueDate = (string) ($milestone['due_date'] ?? '');
            $status = strtolower((string) ($milestone['status'] ?? ''));
            $isClosed = in_array($status, array('completed', 'cancelled'), true);
            $milestone['is_overdue'] = !$isClosed && $dueDate !== '' && $dueDate < $today;
            $milestones[] = $milestone;
        }
        $milestones = array_slice($milestones, 0, 30);

        $meetingIdentitySql = $userId > 0
            ? '(mt.created_by_id = ? OR EXISTS (SELECT 1 FROM ' . $this->tableName('meeting_attendees') . ' ma WHERE ma.brand_id = mt.brand_id AND ma.meeting_id = mt.id AND ma.user_id = ?))'
            : '(LOWER(mt.created_by_name) = ? OR EXISTS (SELECT 1 FROM ' . $this->tableName('meeting_attendees') . ' ma WHERE ma.brand_id = mt.brand_id AND ma.meeting_id = mt.id AND LOWER(ma.display_name) = ?))';
        $meetingIdentityValue = $userId > 0 ? $userId : strtolower($displayName);
        $meetings = $this->fetchAll(
            'SELECT mt.*, p.project_code, p.title AS project_title, ' .
            '       (SELECT COUNT(*) FROM ' . $this->tableName('meeting_actions') . " ax WHERE ax.brand_id = mt.brand_id AND ax.meeting_id = mt.id AND ax.status NOT IN ('done','converted','cancelled')) AS open_action_count\n" .
            'FROM ' . $this->tableName('meetings') . ' mt ' .
            'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = mt.project_id AND p.brand_id = mt.brand_id AND p.deleted_at IS NULL ' .
            'WHERE mt.brand_id = ? AND mt.project_id IN (' . implode(',', array_fill(0, count($projectIds), '?')) . ")\n" .
            "  AND mt.status <> 'cancelled' AND mt.scheduled_at IS NOT NULL AND mt.scheduled_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)\n" .
            '  AND ' . $meetingIdentitySql . ' ' .
            'ORDER BY mt.scheduled_at ASC, mt.id ASC LIMIT 30',
            array_merge(array($brandId), $projectIds, array($meetingIdentityValue, $meetingIdentityValue))
        );
        foreach ($meetings as &$meeting) {
            $meeting['id'] = (int) ($meeting['id'] ?? 0);
            $meeting['project_id'] = (int) ($meeting['project_id'] ?? 0);
            $meeting['duration_minutes'] = (int) ($meeting['duration_minutes'] ?? 0);
            $meeting['open_action_count'] = (int) ($meeting['open_action_count'] ?? 0);
        }
        unset($meeting);

        $actionIdentityColumn = $userId > 0 ? 'ma.owner_user_id = ?' : 'LOWER(ma.owner_name) = ?';
        $actionIdentityValue = $userId > 0 ? $userId : strtolower($displayName);
        $meetingActions = $this->fetchAll(
            'SELECT ma.*, mt.title AS meeting_title, mt.scheduled_at, p.project_code, p.title AS project_title, wi.item_code AS work_item_code, wi.status AS work_item_status ' .
            'FROM ' . $this->tableName('meeting_actions') . ' ma ' .
            'INNER JOIN ' . $this->tableName('meetings') . ' mt ON mt.id = ma.meeting_id AND mt.brand_id = ma.brand_id ' .
            'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = ma.project_id AND p.brand_id = ma.brand_id AND p.deleted_at IS NULL ' .
            'LEFT JOIN ' . $this->tableName('work_items') . ' wi ON wi.id = ma.work_item_id AND wi.brand_id = ma.brand_id AND wi.deleted_at IS NULL ' .
            'WHERE ma.brand_id = ? AND ma.project_id IN (' . implode(',', array_fill(0, count($projectIds), '?')) . ') AND ' . $actionIdentityColumn . " AND ma.status NOT IN ('done','converted','cancelled')\n" .
            'ORDER BY ma.due_date IS NULL ASC, ma.due_date ASC, ma.id DESC LIMIT 40',
            array_merge(array($brandId), $projectIds, array($actionIdentityValue))
        );
        foreach ($meetingActions as &$action) {
            $action['id'] = (int) ($action['id'] ?? 0);
            $action['meeting_id'] = (int) ($action['meeting_id'] ?? 0);
            $action['project_id'] = (int) ($action['project_id'] ?? 0);
            $action['work_item_id'] = (int) ($action['work_item_id'] ?? 0);
            $dueDate = (string) ($action['due_date'] ?? '');
            $action['is_overdue'] = $dueDate !== '' && $dueDate < $today;
        }
        unset($action);

        $timesheetFilters = array('limit' => 120);
        if ($userId > 0) {
            $timesheetFilters['user_id'] = $userId;
        }
        $timesheetRows = $this->getTimesheets($context, $timesheetFilters);
        $timesheets = array();
        foreach ($timesheetRows as $timesheet) {
            if (empty($timesheet['is_own'])) {
                continue;
            }
            if (!isset($projectIdMap[(int) ($timesheet['project_id'] ?? 0)])) {
                continue;
            }
            $timesheets[] = $timesheet;
        }
        $timesheets = array_slice($timesheets, 0, 40);

        $submittedRows = $this->getTimesheets($context, array('status' => 'submitted', 'limit' => 200));
        $reviewQueue = array();
        foreach ($submittedRows as $timesheet) {
            if (empty($timesheet['can_review']) || !empty($timesheet['is_own'])) {
                continue;
            }
            $reviewQueue[] = $timesheet;
            if (count($reviewQueue) >= 40) {
                break;
            }
        }

        $activity = $this->fetchAll(
            'SELECT a.*, p.project_code, p.title AS project_title ' .
            'FROM ' . $this->tableName('activity_logs') . ' a ' .
            'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = a.project_id AND p.brand_id = a.brand_id AND p.deleted_at IS NULL ' .
            'WHERE a.brand_id = ? AND a.project_id IN (' . implode(',', array_fill(0, count($projectIds), '?')) . ') ' .
            'ORDER BY a.created_at DESC, a.id DESC LIMIT 40',
            array_merge(array($brandId), $projectIds)
        );
        foreach ($activity as &$event) {
            $event['id'] = (int) ($event['id'] ?? 0);
            $event['project_id'] = (int) ($event['project_id'] ?? 0);
            $event['object_id'] = !empty($event['object_id']) ? (int) $event['object_id'] : null;
            $event['metadata'] = $this->jsonDecode($event['metadata_json'] ?? '[]');
        }
        unset($event);

        $timesheetIdentitySql = $userId > 0 ? 'ts.user_id = ?' : 'LOWER(ts.display_name) = ?';
        $timesheetIdentityValue = $userId > 0 ? $userId : strtolower($displayName);
        $timesheetAggregate = $this->fetchOne(
            'SELECT COALESCE(SUM(CASE WHEN ts.work_date BETWEEN DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY) AND DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 6 DAY) THEN ts.minutes ELSE 0 END), 0) AS this_week_minutes, ' .
            "       SUM(CASE WHEN ts.status = 'draft' THEN 1 ELSE 0 END) AS draft_count,\n" .
            "       SUM(CASE WHEN ts.status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count\n" .
            'FROM ' . $this->tableName('timesheets') . ' ts ' .
            "WHERE ts.brand_id = ? AND LOWER(TRIM(COALESCE(ts.status,''))) <> 'rejected' AND " . $timesheetIdentitySql,
            array($brandId, $timesheetIdentityValue)
        );
        $thisWeekMinutes = (int) ($timesheetAggregate['this_week_minutes'] ?? 0);
        $draftTimesheets = (int) ($timesheetAggregate['draft_count'] ?? 0);
        $rejectedTimesheets = (int) ($timesheetAggregate['rejected_count'] ?? 0);

        return array(
            'identity' => array(
                'user_id' => $userId,
                'display_name' => $displayName,
                'project_count' => count($projectIds),
            ),
            'summary' => array(
                'assigned_open' => $assignedOpen,
                'due_today' => $dueToday,
                'overdue' => $overdue,
                'blocked' => $blocked,
                'this_week_minutes' => $thisWeekMinutes,
                'this_week_hours' => round($thisWeekMinutes / 60, 2),
                'upcoming_meetings' => count($meetings),
                'open_actions' => count($meetingActions),
                'owned_milestones' => count($milestones),
                'draft_timesheets' => $draftTimesheets,
                'rejected_timesheets' => $rejectedTimesheets,
                'review_queue' => count($reviewQueue),
            ),
            'projects' => $memberships,
            'work_items' => $workItems,
            'milestones' => $milestones,
            'meetings' => $meetings,
            'meeting_actions' => $meetingActions,
            'timesheets' => $timesheets,
            'review_queue' => $reviewQueue,
            'activity' => $activity,
        );
    }

    public function getReports(array $context, array $filters = array()): array
    {
        // The HTML page is gated on reports.view, but the JSON endpoint was
        // login-only, so any authenticated PMS user could read the whole
        // readable scope (including per-person timesheet data) by calling it
        // directly. The gate belongs here, next to the data.
        if (!$this->hasContextPermission($context, array('project_management.reports.view', '*'))) {
            return array(
                'error' => 'You do not have permission to view PMS reports.',
                'scope' => array('mode' => 'denied', 'label' => 'No report access', 'project_ids' => array(), 'project_count' => 0),
                'report_type' => 'project_health',
                'report_types' => array(),
                'filters' => array(),
                'filter_options' => array('projects' => array(), 'templates' => array(), 'owners' => array()),
                'summary' => array(),
                'rows' => array(),
                'generated_at' => $this->now(),
            );
        }

        $brandId = $this->brandId($context);
        $scope = $this->getDashboardProjectScope($context);
        $scopeIds = is_array($scope['project_ids'] ?? null) ? array_values(array_filter(array_map('intval', $scope['project_ids']), static function ($id) {
            return $id > 0;
        })) : array();
        // Delivery reporting excludes archived projects for the same reason
        // Planning does: an archived project must not keep contributing overdue
        // and blocked counts. Historical access to the project itself is
        // unaffected.
        $scopeIds = $this->activePlanningProjectIds($brandId, $scopeIds);
        $scope['project_ids'] = $scopeIds;
        $scope['project_count'] = count($scopeIds);
        $scope['excludes_archived'] = true;
        $allowedTypes = array(
            'project_health',
            'delayed_work',
            'milestone_progress',
            'workload',
            'template_usage',
            'work_completion',
            'timesheet_summary',
            'blocked_work',
        );
        $reportType = strtolower($this->safeString($filters['report_type'] ?? 'project_health'));
        if (!in_array($reportType, $allowedTypes, true)) {
            $reportType = 'project_health';
        }

        $requestedProjectId = $this->safeInt($filters['project_id'] ?? 0, 0);

        $templateKey = strtolower($this->safeString($filters['template_key'] ?? ''));
        $status = strtolower($this->safeString($filters['status'] ?? ''));
        $ownerUserId = $this->safeInt($filters['owner_user_id'] ?? 0, 0);
        $dateFrom = $this->reportDate($filters['date_from'] ?? null);
        $dateTo = $this->reportDate($filters['date_to'] ?? null);
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            $swap = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $swap;
        }

        $emptySummary = array(
            'healthy_projects' => 0,
            'delayed_items' => 0,
            'blocked_items' => 0,
            'at_risk_milestones' => 0,
            'pending_timesheet_minutes' => 0,
            'pending_timesheet_hours' => 0,
            'people_with_open_work' => 0,
            'total_logged_minutes' => 0,
            'total_logged_hours' => 0,
        );

        $reportTypes = array(
            array('key' => 'project_health', 'label' => 'Project Health', 'description' => 'Status, health, owner, delivery progress and exception counts.'),
            array('key' => 'delayed_work', 'label' => 'Delayed Work', 'description' => 'Overdue or blocked project work requiring delivery attention.'),
            array('key' => 'milestone_progress', 'label' => 'Milestone Progress', 'description' => 'Milestone progress, health, due dates and linked-work completion.'),
            array('key' => 'workload', 'label' => 'Workload Summary', 'description' => 'Open assignments, due-soon, overdue, blocked work and logged time by person.'),
            array('key' => 'template_usage', 'label' => 'Starting Preset Usage', 'description' => 'Project volume and execution state grouped by the preset each project started from.'),
            array('key' => 'work_completion', 'label' => 'Completed vs Pending', 'description' => 'Completed, pending, blocked and overdue work grouped by project.'),
            array('key' => 'timesheet_summary', 'label' => 'Timesheet Summary', 'description' => 'Logged time and approval status grouped by member and project.'),
            array('key' => 'blocked_work', 'label' => 'Blocked Work', 'description' => 'Current blocked, rework and exception items with blocker context.'),
        );

        if (empty($scopeIds)) {
            return array(
                'scope' => $scope,
                'report_type' => $reportType,
                'report_types' => $reportTypes,
                'filters' => array('project_id' => $requestedProjectId, 'template_key' => $templateKey, 'status' => $status, 'owner_user_id' => $ownerUserId, 'date_from' => $dateFrom, 'date_to' => $dateTo),
                'filter_options' => array('projects' => array(), 'templates' => array(), 'owners' => array()),
                'summary' => $emptySummary,
                'rows' => array(),
                'generated_at' => $this->now(),
            );
        }

        $projectPlaceholders = implode(',', array_fill(0, count($scopeIds), '?'));
        $optionParams = array_merge(array($brandId), $scopeIds);
        $optionProjectRows = $this->fetchAll(
            'SELECT p.id, p.project_code, p.title, p.template_key, p.status, p.health, p.owner_user_id, p.owner_name, COALESCE(t.template_name, p.template_key) AS template_name ' .
            'FROM ' . $this->tableName('projects') . ' p LEFT JOIN ' . $this->tableName('templates') . ' t ON t.template_key = p.template_key ' .
            'LEFT JOIN ' . $this->tableName('brand_template_settings') . ' bts ON bts.brand_id = p.brand_id AND bts.template_key = p.template_key ' .
            'WHERE p.brand_id = ? AND p.id IN (' . $projectPlaceholders . ') AND p.deleted_at IS NULL ORDER BY p.title ASC',
            $optionParams
        );
        $filteredProjectIds = array();
        $projectOptions = array();
        $templateMap = array();
        foreach ($optionProjectRows as $project) {
            $projectId = (int) ($project['id'] ?? 0);
            if ($projectId <= 0) {
                continue;
            }
            $projectOptions[] = array(
                'id' => $projectId,
                'code' => (string) ($project['project_code'] ?? ''),
                'title' => (string) ($project['title'] ?? ''),
            );
            $key = strtolower((string) ($project['template_key'] ?? 'custom'));
            if (!isset($templateMap[$key])) {
                $templateMap[$key] = array('key' => $key, 'label' => (string) ($project['template_name'] ?? $key));
            }
            if ($requestedProjectId > 0 && $projectId !== $requestedProjectId) {
                continue;
            }
            if ($templateKey !== '' && $key !== $templateKey) {
                continue;
            }
            $filteredProjectIds[] = $projectId;
        }

        $owners = $this->fetchAll(
            'SELECT user_id, display_name, MAX(role_name) AS role_name FROM ' . $this->tableName('project_members') . " WHERE brand_id = ? AND project_id IN (" . $projectPlaceholders . ") AND status = 'active' GROUP BY user_id, display_name ORDER BY display_name ASC",
            $optionParams
        );
        $ownerOptions = array();
        foreach ($owners as $owner) {
            $ownerOptions[] = array(
                'user_id' => (int) ($owner['user_id'] ?? 0),
                'display_name' => (string) ($owner['display_name'] ?? ''),
                'role_name' => (string) ($owner['role_name'] ?? ''),
            );
        }

        if (empty($filteredProjectIds)) {
            return array(
                'scope' => $scope,
                'report_type' => $reportType,
                'report_types' => $reportTypes,
                'filters' => array('project_id' => $requestedProjectId, 'template_key' => $templateKey, 'status' => $status, 'owner_user_id' => $ownerUserId, 'date_from' => $dateFrom, 'date_to' => $dateTo),
                'filter_options' => array('projects' => $projectOptions, 'templates' => array_values($templateMap), 'owners' => $ownerOptions),
                'summary' => $emptySummary,
                'rows' => array(),
                'generated_at' => $this->now(),
            );
        }

        $filteredPlaceholders = implode(',', array_fill(0, count($filteredProjectIds), '?'));
        $filteredParams = array_merge(array($brandId), $filteredProjectIds);
        $terminalWorkPredicate = $this->projectAwareWorkStatusPredicate('w.project_id', 'w.status', $brandId, $filteredProjectIds, true);
        $blockedWork = "(LOWER(w.status) LIKE '%blocked%' OR LOWER(w.status) LIKE '%rework%' OR LOWER(w.status) LIKE '%exception%')";

        $summary = $emptySummary;
        $summary['healthy_projects'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('projects') . " p WHERE p.brand_id = ? AND p.id IN (" . $filteredPlaceholders . ") AND p.deleted_at IS NULL AND LOWER(p.health) = 'healthy'",
            $filteredParams,
            0
        );
        $summary['delayed_items'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' w WHERE w.brand_id = ? AND w.project_id IN (' . $filteredPlaceholders . ') AND w.deleted_at IS NULL AND NOT (' . $terminalWorkPredicate['sql'] . ') AND ((w.due_date IS NOT NULL AND w.due_date < CURDATE()) OR ' . $blockedWork . ')',
            array_merge($filteredParams, $terminalWorkPredicate['params']),
            0
        );
        $summary['blocked_items'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' w WHERE w.brand_id = ? AND w.project_id IN (' . $filteredPlaceholders . ') AND w.deleted_at IS NULL AND ' . $blockedWork,
            $filteredParams,
            0
        );
        $summary['at_risk_milestones'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('milestones') . " m WHERE m.brand_id = ? AND m.project_id IN (" . $filteredPlaceholders . ") AND LOWER(m.status) NOT IN ('completed','cancelled') AND (LOWER(m.health) IN ('at_risk','at risk','blocked','delayed') OR (m.due_date IS NOT NULL AND m.due_date < CURDATE()))",
            $filteredParams,
            0
        );
        $summary['pending_timesheet_minutes'] = (int) $this->scalar(
            'SELECT COALESCE(SUM(ts.minutes), 0) FROM ' . $this->tableName('timesheets') . " ts WHERE ts.brand_id = ? AND ts.project_id IN (" . $filteredPlaceholders . ") AND LOWER(ts.status) = 'submitted'",
            $filteredParams,
            0
        );
        $summary['pending_timesheet_hours'] = round($summary['pending_timesheet_minutes'] / 60, 2);
        $summary['people_with_open_work'] = (int) $this->scalar(
            'SELECT COUNT(DISTINCT COALESCE(NULLIF(w.owner_user_id, 0), CONCAT(\'name:\', LOWER(COALESCE(w.owner_name, \'Unassigned\'))))) FROM ' . $this->tableName('work_items') . ' w WHERE w.brand_id = ? AND w.project_id IN (' . $filteredPlaceholders . ') AND w.deleted_at IS NULL AND NOT (' . $terminalWorkPredicate['sql'] . ')',
            array_merge($filteredParams, $terminalWorkPredicate['params']),
            0
        );
        // Approved-only: this is the official actual effort figure.
        $summary['total_logged_minutes'] = (int) $this->scalar(
            'SELECT COALESCE(SUM(ts.minutes), 0) FROM ' . $this->tableName('timesheets') . " ts WHERE ts.brand_id = ? AND ts.project_id IN (" . $filteredPlaceholders . ") AND LOWER(TRIM(COALESCE(ts.status,''))) = 'approved'",
            $filteredParams,
            0
        );
        $summary['total_logged_hours'] = round($summary['total_logged_minutes'] / 60, 2);
        $summary['actual_effort_basis'] = 'approved_timesheets';

        $rows = array();
        switch ($reportType) {
            case 'delayed_work':
                $rows = $this->reportDelayedWork($brandId, $filteredProjectIds, $status, $ownerUserId, $dateFrom, $dateTo);
                break;
            case 'milestone_progress':
                $rows = $this->reportMilestoneProgress($brandId, $filteredProjectIds, $status, $ownerUserId, $dateFrom, $dateTo);
                break;
            case 'workload':
                $rows = $this->reportWorkload($brandId, $filteredProjectIds, $ownerUserId, $dateFrom, $dateTo);
                break;
            case 'template_usage':
                $rows = $this->reportTemplateUsage($brandId, $filteredProjectIds, $status, $ownerUserId, $dateFrom, $dateTo);
                break;
            case 'work_completion':
                $rows = $this->reportWorkCompletion($brandId, $filteredProjectIds, $status, $ownerUserId, $dateFrom, $dateTo);
                break;
            case 'timesheet_summary':
                $rows = $this->reportTimesheetSummary($brandId, $filteredProjectIds, $status, $ownerUserId, $dateFrom, $dateTo);
                break;
            case 'blocked_work':
                $rows = $this->reportBlockedWork($brandId, $filteredProjectIds, $status, $ownerUserId, $dateFrom, $dateTo);
                break;
            case 'project_health':
            default:
                $rows = $this->reportProjectHealth($brandId, $filteredProjectIds, $status, $ownerUserId, $dateFrom, $dateTo);
                break;
        }

        // Every report SQL carries LIMIT 500. Returning the ceiling and a
        // truncated flag lets the UI say "showing the first 500" instead of
        // presenting a clipped set as if it were complete.
        $rowLimit = 500;
        $truncated = count($rows) >= $rowLimit;

        return array(
            'scope' => $scope,
            'report_type' => $reportType,
            'report_types' => $reportTypes,
            'row_limit' => $rowLimit,
            'truncated' => $truncated,
            'row_count' => count($rows),
            'filters' => array(
                'project_id' => $requestedProjectId,
                'template_key' => $templateKey,
                'status' => $status,
                'owner_user_id' => $ownerUserId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ),
            'filter_options' => array(
                'projects' => $projectOptions,
                'templates' => array_values($templateMap),
                'owners' => $ownerOptions,
            ),
            'summary' => $summary,
            'rows' => $rows,
            'generated_at' => $this->now(),
        );
    }

    public function getProjects(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $limit = $this->safeLimit($filters['limit'] ?? 80, 80, 250);
        $where = array('p.brand_id = ?', 'p.deleted_at IS NULL');
        $params = array($brandId);

        $this->appendLikeFilter($where, $params, $filters, 'search', array('p.title', 'p.project_code', 'p.owner_name', 'p.summary'));
        $this->appendEqualsFilter($where, $params, $filters, 'template_key', 'p.template_key');
        $this->appendTemplateFilter($where, $params, $filters, 'template', 'p.template_key');
        $this->appendEqualsFilter($where, $params, $filters, 'status', 'p.status');
        $this->appendEqualsFilter($where, $params, $filters, 'health', 'p.health');
        $this->appendEqualsFilter($where, $params, $filters, 'priority', 'p.priority');
        $this->appendEqualsFilter($where, $params, $filters, 'owner_user_id', 'p.owner_user_id');

        // Archived projects remain readable via detail/history when permitted, but must
        // not appear in default operational lists. active_only also hides completed/cancelled.
        $statusFilter = trim((string) ($filters['status'] ?? ''));
        $includeClosed = !empty($filters['include_closed']) || !empty($filters['include_archived']);
        if ($statusFilter === '' && !$includeClosed) {
            if (!empty($filters['active_only'])) {
                $where[] = "LOWER(TRIM(COALESCE(p.status,''))) NOT IN ('archived','completed','cancelled')";
            } else {
                $where[] = "LOWER(TRIM(COALESCE(p.status,''))) <> 'archived'";
            }
        }

        // Project lists are always permission scoped. Portfolio administrators can
        // see the full brand portfolio; normal PMS users only see projects where
        // they are an active member/owner.
        $scope = $this->getDashboardProjectScope($context);
        $scopeIds = is_array($scope['project_ids'] ?? null) ? array_values(array_filter(array_map('intval', $scope['project_ids']))) : array();
        if (empty($scopeIds)) {
            return array();
        }
        if ((string) ($scope['mode'] ?? '') !== 'portfolio') {
            $where[] = 'p.id IN (' . implode(',', array_fill(0, count($scopeIds), '?')) . ')';
            $params = array_merge($params, $scopeIds);
        }

        $sql = "SELECT p.*, t.template_name, COALESCE(bts.features_json, t.features_json) AS features_json, COALESCE(bts.board_columns_json, t.board_columns_json) AS board_columns_json, COALESCE(bts.work_item_types_json, t.work_item_types_json) AS work_item_types_json, t.milestone_labels_json,
                    (SELECT COUNT(*) FROM " . $this->tableName('project_members') . " pm WHERE pm.project_id = p.id AND pm.brand_id = p.brand_id AND pm.status = 'active') AS member_count,
                    (SELECT COUNT(*) FROM " . $this->tableName('work_items') . " wi WHERE wi.project_id = p.id AND wi.brand_id = p.brand_id AND wi.deleted_at IS NULL) AS work_count,
                    0 AS open_work_count,
                    (SELECT COUNT(*) FROM " . $this->tableName('work_items') . " wi WHERE wi.project_id = p.id AND wi.brand_id = p.brand_id AND wi.deleted_at IS NULL AND wi.status IN ('Blocked','Exception Fix','Rework')) AS blocked_count,
                    (SELECT COUNT(*) FROM " . $this->tableName('milestones') . " m WHERE m.project_id = p.id AND m.brand_id = p.brand_id) AS milestone_count,
                    (SELECT COUNT(*) FROM " . $this->tableName('meetings') . " mt WHERE mt.project_id = p.id AND mt.brand_id = p.brand_id) AS meeting_count,
                    (SELECT COUNT(*) FROM " . $this->tableName('documents') . " d WHERE d.project_id = p.id AND d.brand_id = p.brand_id AND d.status NOT IN ('deleted','archived') AND d.is_current = 1) AS document_count,
                    (SELECT m2.title FROM " . $this->tableName('milestones') . " m2 WHERE m2.project_id = p.id AND m2.brand_id = p.brand_id AND m2.status NOT IN ('completed','cancelled') ORDER BY m2.due_date IS NULL, m2.due_date ASC, m2.id ASC LIMIT 1) AS next_milestone
                FROM " . $this->tableName('projects') . " p
                LEFT JOIN " . $this->tableName('templates') . " t ON t.template_key = p.template_key
                LEFT JOIN " . $this->tableName('brand_template_settings') . " bts ON bts.brand_id = p.brand_id AND bts.template_key = p.template_key
                WHERE " . implode(' AND ', $where) . "
                ORDER BY p.updated_at DESC, p.created_at DESC, p.id DESC
                LIMIT " . $limit;

        $rows = $this->fetchAll($sql, $params);
        $rowProjectIds = array_values(array_filter(array_map(static function (array $row): int {
            return (int) ($row['id'] ?? 0);
        }, $rows)));
        $workStateCounts = $this->projectWorkStateCounts($brandId, $rowProjectIds);
        $projects = array();
        foreach ($rows as $row) {
            $rowProjectId = (int) ($row['id'] ?? 0);
            if (isset($workStateCounts[$rowProjectId])) {
                $row['open_work_count'] = (int) ($workStateCounts[$rowProjectId]['open'] ?? 0);
                $row['work_count'] = (int) ($workStateCounts[$rowProjectId]['total'] ?? ($row['work_count'] ?? 0));
            }
            $projects[] = $this->normalizeProjectRow($row);
        }

        return $projects;
    }

    public function getProjectDetail(array $context, int $projectId): array
    {
        $brandId = $this->brandId($context);
        if ($projectId <= 0) {
            return array();
        }
        $exists = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $projectId)
        );
        if (empty($exists) || !$this->canProject($context, $projectId, 'project.view')) {
            return array();
        }
        $row = $this->fetchOne(
            "SELECT p.*, t.template_name, COALESCE(bts.features_json, t.features_json) AS features_json, COALESCE(bts.board_columns_json, t.board_columns_json) AS board_columns_json, COALESCE(bts.work_item_types_json, t.work_item_types_json) AS work_item_types_json, t.milestone_labels_json,
                    (SELECT COUNT(*) FROM " . $this->tableName('project_members') . " pm WHERE pm.project_id = p.id AND pm.brand_id = p.brand_id AND pm.status = 'active') AS member_count,
                    (SELECT COUNT(*) FROM " . $this->tableName('work_items') . " wi WHERE wi.project_id = p.id AND wi.brand_id = p.brand_id AND wi.deleted_at IS NULL) AS work_count,
                    0 AS open_work_count,
                    (SELECT COUNT(*) FROM " . $this->tableName('work_items') . " wi WHERE wi.project_id = p.id AND wi.brand_id = p.brand_id AND wi.deleted_at IS NULL AND wi.status IN ('Blocked','Exception Fix','Rework')) AS blocked_count,
                    (SELECT COUNT(*) FROM " . $this->tableName('milestones') . " m WHERE m.project_id = p.id AND m.brand_id = p.brand_id) AS milestone_count,
                    (SELECT COUNT(*) FROM " . $this->tableName('meetings') . " mt WHERE mt.project_id = p.id AND mt.brand_id = p.brand_id) AS meeting_count,
                    (SELECT COUNT(*) FROM " . $this->tableName('documents') . " d WHERE d.project_id = p.id AND d.brand_id = p.brand_id AND d.status NOT IN ('deleted','archived') AND d.is_current = 1) AS document_count,
                    (SELECT m2.title FROM " . $this->tableName('milestones') . " m2 WHERE m2.project_id = p.id AND m2.brand_id = p.brand_id AND m2.status NOT IN ('completed','cancelled') ORDER BY m2.due_date IS NULL, m2.due_date ASC, m2.id ASC LIMIT 1) AS next_milestone
             FROM " . $this->tableName('projects') . " p
             LEFT JOIN " . $this->tableName('templates') . " t ON t.template_key = p.template_key
             LEFT JOIN " . $this->tableName('brand_template_settings') . " bts ON bts.brand_id = p.brand_id AND bts.template_key = p.template_key
             WHERE p.brand_id = ? AND p.id = ? AND p.deleted_at IS NULL",
            array($brandId, $projectId)
        );

        if (empty($row)) {
            return array();
        }
        $workStateCounts = $this->projectWorkStateCounts($brandId, array($projectId));
        if (isset($workStateCounts[$projectId])) {
            $row['open_work_count'] = (int) ($workStateCounts[$projectId]['open'] ?? 0);
            $row['work_count'] = (int) ($workStateCounts[$projectId]['total'] ?? ($row['work_count'] ?? 0));
        }

        // A project workspace is an aggregate of several independently evolving PMS
        // features. During incremental deployments, one optional feature table/column must
        // not make the entire project unreadable. Keep the core project available, log the
        // exact failure server-side, and return a small section warning to the UI.
        $sectionWarnings = array();
        $safeSection = function (string $sectionKey, $fallback, callable $callback) use (&$sectionWarnings) {
            try {
                return $callback();
            } catch (\Throwable $e) {
                log_message('error', 'PMS project workspace section [' . $sectionKey . '] failed: ' . $e->getMessage());
                $sectionWarnings[$sectionKey] = 'This project section is temporarily unavailable. Check the latest incremental PMS schema patch and application log.';
                return $fallback;
            }
        };

        $detail = array(
            'project' => $this->normalizeProjectRow($row),
            'configuration' => $safeSection('configuration', array(), function () use ($context, $projectId) {
                return $this->getProjectRuntimeConfiguration($context, $projectId);
            }),
            'plan' => $safeSection('plan', array(), function () use ($context, $projectId) {
                return $this->getProjectPlan($context, $projectId);
            }),
            'members' => $safeSection('members', array(), function () use ($context, $projectId) {
                return $this->getProjectMembers($context, $projectId);
            }),
            'teams' => $safeSection('teams', array(), function () use ($context, $projectId) {
                return $this->getProjectTeams($context, $projectId);
            }),
            'work_items' => $safeSection('work_items', array(), function () use ($context, $projectId) {
                return $this->getWorkItems($context, array('project_id' => $projectId, 'limit' => 80));
            }),
            'milestones' => $safeSection('milestones', array(), function () use ($context, $projectId) {
                return $this->getMilestones($context, array('project_id' => $projectId, 'limit' => 40));
            }),
            'meetings' => $safeSection('meetings', array(), function () use ($context, $projectId) {
                return $this->getMeetings($context, array('project_id' => $projectId, 'limit' => 30));
            }),
            'documents' => $safeSection('documents', array(), function () use ($context, $projectId) {
                // The document_count above excludes archived documents, so the
                // workspace register has to as well - otherwise the Documents tab
                // lists a document the project header says is not there. The
                // global Documents page keeps its own status filter and is
                // unaffected, since it calls getDocuments() directly.
                $documents = $this->getDocuments($context, array('project_id' => $projectId, 'limit' => 30));

                return array_values(array_filter($documents, static function ($document) {
                    return strtolower(trim((string) ($document['status'] ?? ''))) !== 'archived';
                }));
            }),
            'comments' => $safeSection('comments', array(), function () use ($context, $projectId) {
                return $this->getComments($context, 'project', $projectId);
            }),
            'activity' => $safeSection('activity', array(), function () use ($context, $projectId) {
                return $this->getActivity($context, array('project_id' => $projectId, 'limit' => 60));
            }),
            'timesheet_summary' => $safeSection('timesheet_summary', array(
                'entry_count' => 0,
                'total_minutes' => 0,
                'this_week_minutes' => 0,
                'draft_minutes' => 0,
                'submitted_minutes' => 0,
                'approved_minutes' => 0,
                'rejected_minutes' => 0,
                'by_project' => array(),
            ), function () use ($context, $projectId) {
                return $this->getTimesheetSummary($context, array('project_id' => $projectId));
            }),
            'permissions' => $safeSection('permissions', array(), function () use ($context, $projectId) {
                return $this->getEffectiveProjectPermissions($context, $projectId);
            }),
            'custom_fields' => $safeSection('custom_fields', array('fields' => array(), 'values' => array(), 'lookup' => array()), function () use ($brandId, $projectId) {
                return $this->customFieldEntityContext($brandId, 'project', $projectId, $projectId);
            }),
            'project_statuses' => $safeSection('project_statuses', array('Draft','Planned','Active','On Hold','At Risk','Delayed','Completed','Cancelled'), function () use ($brandId) {
                return $this->getBrandSettingValue($brandId, 'project_statuses', array('Draft','Planned','Active','On Hold','At Risk','Delayed','Completed','Cancelled'));
            }),
        );
        if (!empty($sectionWarnings)) {
            $detail['section_warnings'] = $sectionWarnings;
        }
        return $detail;
    }

    public function getProjectPlan(array $context, int $projectId): array
    {
        $brandId = $this->brandId($context);
        if ($projectId <= 0) {
            return $this->defaultProjectPlan(array());
        }

        if (!$this->tableExists($this->tableName('project_plans'))) {
            return $this->defaultProjectPlan(array());
        }

        $row = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('project_plans') . ' WHERE brand_id = ? AND project_id = ? LIMIT 1',
            array($brandId, $projectId)
        );

        if (empty($row)) {
            return $this->defaultProjectPlan(array());
        }

        return $this->normalizeProjectPlanRow($row);
    }

    public function saveProjectPlan(array $context, int $projectId, array $input): array
    {
        $brandId = $this->brandId($context);
        if ($projectId <= 0) {
            return $this->fail('Project id is required.');
        }

        $project = $this->fetchOne(
            'SELECT id, title FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $projectId)
        );
        if (empty($project)) {
            return $this->fail('Project not found.');
        }
        if (!$this->canProject($context, $projectId, 'project.edit')) {
            return $this->fail('You do not have permission to edit this project plan.');
        }

        if (!$this->tableExists($this->tableName('project_plans'))) {
            return $this->fail('Project plan schema is incomplete. Install the incremental PMS database patch for Project Plans.');
        }

        $now = $this->now();
        $actorId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $data = array(
            'scope_summary' => $this->nullIfEmpty($input['scope_summary'] ?? ''),
            'primary_goal' => $this->nullIfEmpty($input['primary_goal'] ?? ''),
            'success_criteria' => $this->nullIfEmpty($input['success_criteria'] ?? ''),
            'review_cadence' => $this->nullIfEmpty($input['review_cadence'] ?? ''),
            'deliverables_json' => $this->jsonEncode($this->stringListFromInput($input['deliverables'] ?? array())),
            'risks_json' => $this->jsonEncode($this->stringListFromInput($input['risks'] ?? array())),
            'dependencies_json' => $this->jsonEncode($this->stringListFromInput($input['dependencies'] ?? array())),
            'assumptions_json' => $this->jsonEncode($this->stringListFromInput($input['assumptions'] ?? array())),
            'constraints_json' => $this->jsonEncode($this->stringListFromInput($input['constraints'] ?? array())),
            'updated_by_id' => $actorId,
            'updated_at' => $now,
        );

        $existing = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('project_plans') . ' WHERE brand_id = ? AND project_id = ? LIMIT 1',
            array($brandId, $projectId)
        );

        if (!empty($existing['id'])) {
            $ok = $this->updateRows($this->tableName('project_plans'), $data, array('brand_id' => $brandId, 'project_id' => $projectId));
            if (!$ok) {
                return $this->fail('Unable to save project plan.');
            }
        } else {
            $data['brand_id'] = $brandId;
            $data['project_id'] = $projectId;
            $data['created_by_id'] = $actorId;
            $data['created_at'] = $now;
            $id = $this->insertRow($this->tableName('project_plans'), $data);
            if ($id <= 0) {
                return $this->fail('Unable to create project plan.');
            }
        }

        $this->addActivity($context, $projectId, 'project', $projectId, 'project_plan_updated', 'Project plan updated.', array('sections' => array('scope', 'goals', 'deliverables', 'risks', 'dependencies')));

        return $this->ok(array('plan' => $this->getProjectPlan($context, $projectId)), 'Project plan saved.');
    }

    public function createProject(array $context, array $input): array
    {
        if (!$this->hasContextPermission($context, array('project_management.projects.create', 'project_management.projects.manage', 'project_management.admin', '*'))) {
            return $this->fail('You do not have permission to create projects.');
        }
        $brandId = $this->brandId($context);
        $title = $this->safeString($input['title'] ?? ($input['project_name'] ?? ''));
        if ($title === '') {
            return $this->fail('Project title is required.');
        }
        if (mb_strlen($title) > 180) {
            return $this->fail('Project title cannot exceed 180 characters.');
        }
        $startDate = $this->dateOrNull($input['start_date'] ?? null);
        $dueDate = $this->dateOrNull($input['due_date'] ?? null);
        if ($startDate && $dueDate && $dueDate < $startDate) {
            return $this->fail('Project due date cannot be before the start date.');
        }

        $companyDefaults = array_merge(array(
            'default_template_key' => 'internal_company',
            'default_project_status' => 'active',
            'default_priority' => 'normal',
            'project_code_prefix' => 'PM',
            'default_health' => 'healthy',
        ), $this->getBrandSettingValue($brandId, 'company_general', array()));
        $templateInput = $input['template_key'] ?? ($input['template'] ?? ($companyDefaults['default_template_key'] ?? 'internal_company'));
        $templateKey = $this->templateKeyFromInput($templateInput);
        $enabledTemplates = $this->getTemplates(true, $brandId);
        $selectedTemplate = array();
        foreach ($enabledTemplates as $candidateTemplate) {
            if ((string) ($candidateTemplate['template_key'] ?? '') === $templateKey) {
                $selectedTemplate = $candidateTemplate;
                break;
            }
        }
        if (empty($selectedTemplate)) {
            return $this->fail('The selected project preset is disabled or unavailable for this company.');
        }

        $code = strtoupper($this->safeString($input['project_code'] ?? ($input['code'] ?? '')));
        if ($code === '') {
            $code = $this->generateProjectCode($brandId, $templateKey, $this->safeString($companyDefaults['project_code_prefix'] ?? 'PM'));
        }
        if (strlen($code) > 50 || !preg_match('/^[A-Z0-9][A-Z0-9._\/-]*$/', $code)) {
            return $this->fail('Project code may contain only letters, numbers, dots, dashes, underscores and slashes, up to 50 characters.');
        }

        if ($this->projectCodeExists($brandId, $code)) {
            return $this->fail('Project code already exists for this brand.');
        }

        $ownerPerson = array();
        $ownerPeopleId = $this->positiveIntOrNull($input['owner_people_id'] ?? ($input['people_id'] ?? null));
        $requestedOwnerUserId = $this->safeInt($input['owner_user_id'] ?? 0, 0);

        if ($ownerPeopleId && $this->tableExists($this->tableName('people'))) {
            $ownerPerson = $this->fetchOne(
                "SELECT * FROM " . $this->tableName('people') . " WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
                array($brandId, $ownerPeopleId)
            );
            if (empty($ownerPerson)) {
                return $this->fail('Selected project owner is not an active PMS person for this brand.');
            }
        } elseif ($requestedOwnerUserId > 0 && $this->tableExists($this->tableName('people'))) {
            $ownerPerson = $this->fetchOne(
                "SELECT * FROM " . $this->tableName('people') . " WHERE brand_id = ? AND erp_user_id = ? AND status = 'active' LIMIT 1",
                array($brandId, $requestedOwnerUserId)
            );
            if (!empty($ownerPerson)) {
                $ownerPeopleId = $this->positiveIntOrNull($ownerPerson['id'] ?? null);
            }
        }

        if (empty($ownerPerson)) {
            return $this->fail('Choose an active verified PMS person with an ERP/eFactor login as Project Owner.');
        }
        $ownerUserId = $this->safeInt($ownerPerson['erp_user_id'] ?? 0, 0);
        $ownerName = $this->safeString($ownerPerson['display_name'] ?? '');
        $ownerPeopleId = $this->positiveIntOrNull($ownerPerson['id'] ?? $ownerPeopleId);
        if ($ownerUserId <= 0 || $ownerName === '') {
            return $this->fail('Selected project owner does not have an active ERP/eFactor login identity.');
        }

        $status = $this->configuredProjectStatusKey($brandId, $input['status'] ?? ($companyDefaults['default_project_status'] ?? 'active'));
        if ($status === '') {
            return $this->fail('Selected project status is not enabled in Company Settings.');
        }
        $health = $this->configuredProjectHealthKey($input['health'] ?? ($companyDefaults['default_health'] ?? 'healthy'));
        if ($health === '') {
            return $this->fail('Invalid project health value.');
        }
        $priority = $this->configuredProjectPriorityKey($input['priority'] ?? ($companyDefaults['default_priority'] ?? 'normal'));
        if ($priority === '') {
            return $this->fail('Invalid project priority value.');
        }

        $this->ensureProjectRoleCatalog($brandId, $context);
        $ownerRole = $this->findProjectRoleByName($brandId, 'Project Owner');

        $customFieldValidation = $this->validateCustomFieldInput($brandId, 'project', 0, 0, $input['custom_fields'] ?? array(), true);
        if (empty($customFieldValidation['success'])) return $customFieldValidation;
        $customFieldValues = is_array($customFieldValidation['data']['values'] ?? null) ? $customFieldValidation['data']['values'] : array();

        $now = $this->now();
        $projectId = 0;

        $this->beginTransaction();
        try {
            $projectId = $this->insertRow($this->tableName('projects'), array(
                'brand_id' => $brandId,
                'project_code' => $code,
                'title' => $title,
                'summary' => $this->nullIfEmpty($input['summary'] ?? ''),
                'template_key' => $templateKey,
                'status' => $status,
                'health' => $health,
                'priority' => $priority,
                'owner_user_id' => $ownerUserId > 0 ? $ownerUserId : null,
                'owner_name' => $ownerName,
                'start_date' => $startDate,
                'due_date' => $dueDate,
                'progress' => $this->clampInt($input['progress'] ?? 0, 0, 100, 0),
                'created_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
                'created_by_name' => $this->safeString($context['display_name'] ?? 'ERP User'),
                'created_at' => $now,
            ));

            if ($projectId <= 0) {
                throw new \RuntimeException('Project insert failed.');
            }

            if (!$this->snapshotProjectConfiguration($context, $projectId, $templateKey, $selectedTemplate)) {
                throw new \RuntimeException('Unable to create the project configuration snapshot.');
            }

            $ownerMemberId = $this->insertRow($this->tableName('project_members'), array(
                'brand_id' => $brandId,
                'project_id' => $projectId,
                'people_id' => $ownerPeopleId,
                'user_id' => $ownerUserId > 0 ? $ownerUserId : null,
                'employee_id' => $this->positiveIntOrNull($ownerPerson['hrms_employee_id'] ?? null),
                'display_name' => $ownerName,
                'email' => $this->nullIfEmpty($ownerPerson['work_email'] ?? ($input['owner_email'] ?? '')),
                'department_name' => $this->nullIfEmpty($ownerPerson['department_name'] ?? ''),
                'designation_name' => $this->nullIfEmpty($ownerPerson['designation_name'] ?? ''),
                'role_name' => 'Project Owner',
                'project_role_id' => (int) ($ownerRole['id'] ?? 0) ?: null,
                'access_level' => 'full',
                'allocation_percent' => 100,
                'member_source' => $this->safeString($ownerPerson['source'] ?? 'pms') ?: 'pms',
                'status' => 'active',
                'joined_on' => $this->dateOrNull($input['start_date'] ?? $this->today()),
                'created_at' => $now,
            ));

            if ($ownerMemberId <= 0) {
                throw new \RuntimeException('Project owner membership insert failed.');
            }

            if (!empty($input['members']) && is_array($input['members'])) {
                foreach ($input['members'] as $member) {
                    if (!is_array($member)) {
                        continue;
                    }
                    $memberPeopleId = $this->positiveIntOrNull($member['people_id'] ?? null);
                    $memberUserId = $this->safeInt($member['user_id'] ?? 0, 0);
                    if (($ownerPeopleId && $memberPeopleId === $ownerPeopleId) || ($ownerUserId > 0 && $memberUserId === $ownerUserId)) {
                        continue;
                    }
                    $result = $this->addProjectMember($context, $projectId, $member, false);
                    if (empty($result['success'])) {
                        throw new \RuntimeException((string) ($result['message'] ?? 'Unable to add initial project member.'));
                    }
                }
            }

            $customSave = $this->customFieldModel()->saveEntityValues($brandId, 'project', $projectId, $projectId, $customFieldValues, $this->safeInt($context['external_user_id'] ?? 0, 0), $this->safeString($context['display_name'] ?? 'ERP User'));
            if (empty($customSave['success'])) throw new \RuntimeException((string) ($customSave['message'] ?? 'Unable to save project custom fields.'));

            $this->addActivity($context, $projectId, 'project', $projectId, 'project_created', 'Project created: ' . $title, array('project_code' => $code, 'owner_user_id' => $ownerUserId));
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS project create failed: ' . $e->getMessage());
            return $this->fail($e->getMessage() !== '' ? $e->getMessage() : 'Unable to create project.');
        }

        return $this->ok(array('project_id' => $projectId, 'project' => $this->getProjectDetail($context, $projectId)['project'] ?? array()), 'Project created.');
    }

    public function updateProject(array $context, int $projectId, array $input): array
    {
        $brandId = $this->brandId($context);
        $existing = $this->getProjectDetail($context, $projectId);
        if (empty($existing)) {
            return $this->fail('Project not found.');
        }
        if (!$this->canProject($context, $projectId, 'project.edit')) {
            return $this->fail('You do not have permission to edit this project.');
        }
        $currentLifecycle = strtolower(trim((string) (($existing['project']['status'] ?? $existing['status'] ?? ''))));
        if ($currentLifecycle === 'archived') {
            return $this->fail('Archived projects are read-only. Historical records remain available to permitted users.');
        }

        $data = array('updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0));
        $map = array(
            'title' => 'title',
            'summary' => 'summary',
            'status' => 'status',
            'health' => 'health',
            'priority' => 'priority',
            'start_date' => 'start_date',
            'due_date' => 'due_date',
            'progress' => 'progress',
        );

        foreach ($map as $inputKey => $column) {
            if (!array_key_exists($inputKey, $input)) {
                continue;
            }
            if ($column === 'status') {
                $value = $this->configuredProjectStatusKey($brandId, $input[$inputKey]);
                if ($value === '') return $this->fail('Selected project status is not enabled in Company Settings.');
                $data[$column] = $value;
            } elseif ($column === 'health') {
                $value = $this->configuredProjectHealthKey($input[$inputKey]);
                if ($value === '') return $this->fail('Invalid project health value.');
                $data[$column] = $value;
            } elseif ($column === 'priority') {
                $value = $this->configuredProjectPriorityKey($input[$inputKey]);
                if ($value === '') return $this->fail('Invalid project priority value.');
                $data[$column] = $value;
            } elseif (in_array($column, array('start_date', 'due_date'), true)) {
                $data[$column] = $this->dateOrNull($input[$inputKey]);
            } elseif ($column === 'progress') {
                $data[$column] = $this->clampInt($input[$inputKey], 0, 100, 0);
            } else {
                $data[$column] = $this->nullIfEmpty($input[$inputKey]);
            }
        }

        if (array_key_exists('title', $data)) {
            if ($data['title'] === null || trim((string) $data['title']) === '') return $this->fail('Project title is required.');
            if (mb_strlen((string) $data['title']) > 180) return $this->fail('Project title cannot exceed 180 characters.');
        }
        $currentProject = is_array($existing['project'] ?? null) ? $existing['project'] : array();
        $effectiveStart = array_key_exists('start_date', $data) ? $data['start_date'] : ($currentProject['start_date'] ?? null);
        $effectiveDue = array_key_exists('due_date', $data) ? $data['due_date'] : ($currentProject['due_date'] ?? null);
        if ($effectiveStart && $effectiveDue && $effectiveDue < $effectiveStart) {
            return $this->fail('Project due date cannot be before the start date.');
        }
        $currentStatus = $this->normalizeEnum($currentProject['status'] ?? '');
        $targetStatus = array_key_exists('status', $data) ? (string) $data['status'] : $currentStatus;
        if ($targetStatus === 'completed' && $currentStatus !== 'completed') {
            $blockers = $this->projectCompletionBlockers($context, $projectId);
            if (!empty($blockers)) {
                return $this->fail('Project cannot be completed yet: ' . implode('; ', $blockers) . '.');
            }
            if (!array_key_exists('progress', $data)) $data['progress'] = 100;
        }
        if ($targetStatus === 'cancelled' && $currentStatus !== 'cancelled') {
            $note = trim((string) ($input['lifecycle_note'] ?? ''));
            if (mb_strlen($note) < 3) return $this->fail('Add a cancellation reason before cancelling the project.');
        }

        $ownerChange = array_key_exists('owner_people_id', $input) || array_key_exists('owner_user_id', $input);
        $ownerPerson = array();
        $ownerUserId = 0;
        $ownerName = '';

        if ($ownerChange) {
            if (!$this->canProject($context, $projectId, 'project.owner.transfer')) {
                return $this->fail('You do not have permission to transfer project ownership.');
            }
            $ownerPeopleId = $this->positiveIntOrNull($input['owner_people_id'] ?? null);
            $ownerUserId = $this->safeInt($input['owner_user_id'] ?? 0, 0);

            if ($ownerPeopleId && $this->tableExists($this->tableName('people'))) {
                $ownerPerson = $this->fetchOne(
                    "SELECT * FROM " . $this->tableName('people') . " WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
                    array($brandId, $ownerPeopleId)
                );
            } elseif ($ownerUserId > 0 && $this->tableExists($this->tableName('people'))) {
                $ownerPerson = $this->fetchOne(
                    "SELECT * FROM " . $this->tableName('people') . " WHERE brand_id = ? AND erp_user_id = ? AND status = 'active' LIMIT 1",
                    array($brandId, $ownerUserId)
                );
            }

            if (empty($ownerPerson)) {
                return $this->fail('Choose an active verified PMS person as project owner.');
            }
            $ownerUserId = $this->safeInt($ownerPerson['erp_user_id'] ?? $ownerUserId, 0);
            $ownerName = $this->safeString($ownerPerson['display_name'] ?? '');
            if ($ownerUserId <= 0 || $ownerName === '') {
                return $this->fail('Choose an active ERP/eFactor project member as project owner.');
            }

            $member = $this->fetchOne(
                "SELECT id FROM " . $this->tableName('project_members') . " WHERE brand_id = ? AND project_id = ? AND user_id = ? AND status = 'active' LIMIT 1",
                array($brandId, $projectId, $ownerUserId)
            );
            if (empty($member)) {
                return $this->fail('The new owner must already be an active member of this project. Add the person in Members first.');
            }

            $data['owner_user_id'] = $ownerUserId;
            $data['owner_name'] = $ownerName;
        }

        $customFieldValues = null;
        if (array_key_exists('custom_fields', $input)) {
            $customFieldValidation = $this->validateCustomFieldInput($brandId, 'project', $projectId, $projectId, is_array($input['custom_fields']) ? $input['custom_fields'] : array(), false);
            if (empty($customFieldValidation['success'])) return $customFieldValidation;
            $customFieldValues = is_array($customFieldValidation['data']['values'] ?? null) ? $customFieldValidation['data']['values'] : array();
        }

        if (count($data) === 1 && $customFieldValues === null) {
            return $this->fail('No project changes supplied.');
        }

        $this->beginTransaction();
        try {
            $ok = $this->updateRows($this->tableName('projects'), $data, array('brand_id' => $brandId, 'id' => $projectId));
            if (!$ok) {
                throw new \RuntimeException('Unable to update project.');
            }

            if ($ownerChange) {
                $this->syncProjectOwnerMembership($context, $projectId, $ownerUserId, $ownerName);
            }
            if ($customFieldValues !== null) {
                $customSave = $this->customFieldModel()->saveEntityValues($brandId, 'project', $projectId, $projectId, $customFieldValues, $this->safeInt($context['external_user_id'] ?? 0, 0), $this->safeString($context['display_name'] ?? 'ERP User'));
                if (empty($customSave['success'])) throw new \RuntimeException((string) ($customSave['message'] ?? 'Unable to save project custom fields.'));
            }

            $activityMeta = array('changed_fields' => array_keys($data));
            if ($customFieldValues !== null) $activityMeta['changed_fields'][] = 'custom_fields';
            if (!empty($input['lifecycle_note'])) $activityMeta['lifecycle_note'] = trim((string) $input['lifecycle_note']);
            $this->addActivity($context, $projectId, 'project', $projectId, 'project_updated', 'Project updated.', $activityMeta);
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS project update failed: ' . $e->getMessage());
            return $this->fail($e->getMessage() !== '' ? $e->getMessage() : 'Unable to update project.');
        }

        return $this->ok($this->getProjectDetail($context, $projectId), 'Project updated.');
    }

    public function archiveProject(array $context, int $projectId, array $input = array()): array
    {
        $brandId = $this->brandId($context);
        if ($projectId <= 0) return $this->fail('Project id is required.');
        if (!$this->canProject($context, $projectId, 'project.archive')) return $this->fail('You do not have permission to archive this project.');
        $project = $this->fetchOne('SELECT id, project_code, title, status FROM ' . $this->tableName('projects') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1', array($brandId, $projectId));
        if (empty($project)) return $this->fail('Project not found.');
        $status = $this->normalizeEnum($project['status'] ?? '');
        if (!in_array($status, array('completed','cancelled'), true)) {
            return $this->fail('Only Completed or Cancelled projects can be archived.');
        }
        $reason = trim((string) ($input['reason'] ?? $input['lifecycle_note'] ?? ''));
        if (mb_strlen($reason) < 3) return $this->fail('Add an archive reason before archiving the project.');
        $now = $this->now();
        $this->beginTransaction();
        try {
            $this->addActivity($context, $projectId, 'project', $projectId, 'project_archived', 'Project archived: ' . (string) ($project['title'] ?? ''), array('reason'=>$reason,'project_code'=>$project['project_code'] ?? '','previous_status'=>$status));
            // Archive is a lifecycle status, not a soft-delete. Historical detail/docs/work
            // remain readable to permitted users; active lists exclude status=archived.
            if (!$this->updateRows($this->tableName('projects'), array(
                'status' => 'archived',
                'updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
                'updated_at' => $now,
            ), array('brand_id'=>$brandId,'id'=>$projectId))) {
                throw new \RuntimeException('Unable to archive project.');
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            return $this->fail($e->getMessage() !== '' ? $e->getMessage() : 'Unable to archive project.');
        }
        $this->syncProjectChannelMembership($context, $projectId);
        return $this->ok(array('project_id'=>$projectId,'status'=>'archived'), 'Project archived.');
    }

    public function getWorkItems(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        if (!$this->hasContextPermission($context, array('project_management.work_items.view', '*'))) {
            return array();
        }
        $limit = $this->safeLimit($filters['limit'] ?? 100, 100, 500);
        $where = array('w.brand_id = ?', 'w.deleted_at IS NULL');
        $params = array($brandId);

        // Work-item APIs are project-scoped. A caller may never widen a normal
        // member's visibility by omitting project_id or by passing another project's id.
        $requestedProjectId = $this->safeInt($filters['project_id'] ?? 0, 0);
        if ($requestedProjectId > 0) {
            if (!$this->canProject($context, $requestedProjectId, 'work_items.view')) {
                return array();
            }
            $where[] = 'w.project_id = ?';
            $params[] = $requestedProjectId;
        } else {
            $scope = $this->getDashboardProjectScope($context);
            $scopeIds = is_array($scope['project_ids'] ?? null) ? array_values(array_filter(array_map('intval', $scope['project_ids']))) : array();
            $scopeIds = array_values(array_filter($scopeIds, function ($scopeId) use ($context) {
                return $scopeId > 0 && $this->canProject($context, (int) $scopeId, 'work_items.view');
            }));
            if (empty($scopeIds)) {
                return array();
            }
            $where[] = 'w.project_id IN (' . implode(',', array_fill(0, count($scopeIds), '?')) . ')';
            foreach ($scopeIds as $scopeId) {
                $params[] = $scopeId;
            }
        }

        $this->appendEqualsFilter($where, $params, $filters, 'id', 'w.id');
        $this->appendEqualsFilter($where, $params, $filters, 'parent_id', 'w.parent_id');
        $this->appendLikeFilter($where, $params, $filters, 'search', array('w.title', 'w.item_code', 'w.description', 'w.owner_name', 'w.assigned_team_name', 'p.title'));
        $this->appendEqualsFilter($where, $params, $filters, 'assigned_team_id', 'w.assigned_team_id');
        $this->appendEqualsFilter($where, $params, $filters, 'work_type', 'w.work_type');
        $this->appendEqualsFilter($where, $params, $filters, 'type', 'w.work_type');
        $this->appendEqualsFilter($where, $params, $filters, 'status', 'w.status');
        $this->appendEqualsFilter($where, $params, $filters, 'priority', 'w.priority');
        $this->appendEqualsFilter($where, $params, $filters, 'owner_user_id', 'w.owner_user_id');

        $sort = (string) ($filters['sort'] ?? 'recent');
        $order = 'w.updated_at DESC, w.created_at DESC, w.id DESC';
        if ($sort === 'priority') {
            $order = "FIELD(LOWER(w.priority), 'critical', 'high', 'normal', 'low') ASC, w.due_date IS NULL ASC, w.due_date ASC, w.updated_at DESC";
        } elseif ($sort === 'due') {
            $order = 'w.due_date IS NULL ASC, w.due_date ASC, w.updated_at DESC';
        }

        $sql = 'SELECT w.*, p.title AS project_title, p.project_code, p.template_key, t.template_name,
                       m.id AS project_member_id, m.people_id AS owner_people_id
                FROM ' . $this->tableName('work_items') . ' w
                INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = w.project_id AND p.brand_id = w.brand_id AND p.deleted_at IS NULL
                LEFT JOIN ' . $this->tableName('templates') . ' t ON t.template_key = p.template_key
                LEFT JOIN ' . $this->tableName('project_members') . ' m
                       ON m.brand_id = w.brand_id
                      AND m.project_id = w.project_id
                      AND m.user_id = w.owner_user_id
                      AND m.status = \'active\'
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY ' . $order . '
                LIMIT ' . $limit;

        $rows = $this->fetchAll($sql, $params);
        $teamAssignmentMap = array();
        $currentUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        if ($currentUserId > 0 && $this->tableExists($this->tableName('project_team_members'))) {
            $teamAssignments = $this->fetchAll(
                'SELECT project_id,team_id FROM ' . $this->tableName('project_team_members') . " WHERE brand_id=? AND user_id=? AND status='active'",
                array($brandId, $currentUserId)
            );
            foreach ($teamAssignments as $teamAssignment) {
                $projectKey = (int) ($teamAssignment['project_id'] ?? 0);
                $teamKey = (int) ($teamAssignment['team_id'] ?? 0);
                if ($projectKey > 0 && $teamKey > 0) $teamAssignmentMap[$projectKey . ':' . $teamKey] = true;
            }
        }

        $items = array();
        foreach ($rows as $row) {
            $item = $this->normalizeWorkItemRow($row);
            $assignedToCurrentUser = $currentUserId > 0 && (int) ($item['owner_user_id'] ?? 0) === $currentUserId;
            if (!$assignedToCurrentUser && $currentUserId > 0 && !empty($item['assigned_team_id'])) {
                $assignmentKey = (int) ($item['project_id'] ?? 0) . ':' . (int) ($item['assigned_team_id'] ?? 0);
                $assignedToCurrentUser = isset($teamAssignmentMap[$assignmentKey]);
            }
            $item['is_assigned_to_current_user'] = $assignedToCurrentUser ? 1 : 0;
            $items[] = $item;
        }

        try {
            $items = (new ProjectManagementWorkItemRelationshipModel())->enrichWorkItems($context, $items);
        } catch (\Throwable $ignore) {
            // Relationship enrichment must never widen or break an otherwise valid work-item list.
        }

        return $items;
    }

    public function getWorkItemDetail(array $context, int $workItemId): array
    {
        $rows = $this->getWorkItems($context, array('id' => $workItemId, 'limit' => 1));
        if (empty($rows)) {
            return array();
        }

        $item = $rows[0];
        $parent = array();
        $parentId = (int) ($item['parent_id'] ?? 0);
        if ($parentId > 0) {
            $parentRows = $this->getWorkItems($context, array('id' => $parentId, 'limit' => 1));
            $parent = $parentRows[0] ?? array();
        }

        $projectId = (int) ($item['project_id'] ?? 0);
        $children = $this->getWorkItems($context, array(
            'project_id' => $projectId,
            'parent_id' => $workItemId,
            'limit' => 100,
            'sort' => 'due',
        ));
        $isAssigned = $this->isUserAssignedToWorkItem($context, $item);
        $canUpdate = $this->canProject($context, $projectId, 'work_items.update_all') || ($isAssigned && $this->canProject($context, $projectId, 'work_items.update_assigned'));
        $canMove = $this->canProject($context, $projectId, 'work_items.move_all') || ($isAssigned && $this->canProject($context, $projectId, 'work_items.move_assigned'));
        $permissions = array(
            'can_update' => $canUpdate ? 1 : 0,
            'can_move' => $canMove ? 1 : 0,
            'can_archive' => $this->canProject($context, $projectId, 'work_items.delete') ? 1 : 0,
            'can_comment' => $this->canProject($context, $projectId, 'discussions.post') ? 1 : 0,
            'can_log_time' => $this->canProject($context, $projectId, 'timesheets.log') ? 1 : 0,
            'can_upload_document' => $this->canProject($context, $projectId, 'documents.upload') ? 1 : 0,
            'can_manage_relationships' => $canUpdate ? 1 : 0,
        );
        $itemStatus = (string) ($item['status'] ?? '');
        $item['is_completed'] = $this->isProjectCompletionWorkStatus($this->brandId($context), $projectId, $itemStatus) ? 1 : 0;
        $item['is_cancelled'] = strtolower(trim($itemStatus)) === 'cancelled' ? 1 : 0;
        $item['is_terminal'] = $this->isProjectTerminalWorkStatus($this->brandId($context), $projectId, $itemStatus) ? 1 : 0;

        $relationshipData = array('relationships'=>array(),'relationship_summary'=>array(),'completion_blockers'=>array(),'relationship_candidates'=>array(),'can_manage_relationships'=>$canUpdate?1:0);
        try {
            $relationshipData = (new ProjectManagementWorkItemRelationshipModel())->getWorkItemRelationships($context, $workItemId, true);
        } catch (\RuntimeException $e) {
            // The dedicated relationships endpoint reports the exact schema error. Keep the
            // existing work-item detail readable during staged deployment of the Phase 14F patch.
            $relationshipData['schema_error'] = $e->getMessage();
        } catch (\Throwable $ignore) {
        }

        return array(
            'work_item' => $item,
            'permissions' => $permissions,
            'configuration' => $this->getProjectRuntimeConfiguration($context, (int) ($item['project_id'] ?? 0)),
            'teams' => $this->getProjectTeams($context, $projectId),
            'parent' => $parent,
            'children' => $children,
            'relationships' => $relationshipData['relationships'] ?? array(),
            'relationship_summary' => $relationshipData['relationship_summary'] ?? array(),
            'completion_blockers' => $relationshipData['completion_blockers'] ?? array(),
            'relationship_candidates' => $relationshipData['relationship_candidates'] ?? array(),
            'relationship_schema_error' => $relationshipData['schema_error'] ?? '',
            'custom_fields' => $this->customFieldEntityContext($this->brandId($context), 'work_item', $workItemId, $projectId),
            'checklist' => $this->getChecklist($this->brandId($context), $workItemId),
            'acceptance_criteria' => $this->getAcceptanceCriteria($this->brandId($context), $workItemId),
            'definition_of_done' => $this->getDefinitionOfDone($this->brandId($context), $workItemId),
            'sprint' => $this->getWorkItemSprintMeta($this->brandId($context), (int) ($item['project_id'] ?? 0), $workItemId),
            'release' => $this->getWorkItemReleaseMeta($this->brandId($context), (int) ($item['project_id'] ?? 0), $workItemId),
            'comments' => $this->getComments($context, 'work_item', $workItemId),
            'time_logs' => $this->getTimesheets($context, array('work_item_id' => $workItemId, 'limit' => 20)),
            'documents' => $this->getDocuments($context, array('work_item_id' => $workItemId, 'limit' => 50)),
            'activity' => $this->getActivity($context, array('object_type' => 'work_item', 'object_id' => $workItemId, 'limit' => 20)),
        );
    }

    public function createWorkItem(array $context, array $input): array
    {
        $brandId = $this->brandId($context);
        $projectId = $this->safeInt($input['project_id'] ?? 0, 0);
        if ($projectId <= 0) {
            return $this->fail('Project is required.');
        }

        $project = $this->getProjectDetail($context, $projectId);
        if (empty($project)) {
            return $this->fail('Project not found.');
        }
        $lifecycleBlock = $this->projectLifecycleWorkMutationBlock($project);
        if ($lifecycleBlock !== null) {
            return $this->fail($lifecycleBlock);
        }
        if (!$this->canProject($context, $projectId, 'work_items.create')) {
            return $this->fail('You do not have permission to create work items in this project.');
        }
        $projectConfig = $this->getProjectRuntimeConfiguration($context, $projectId);

        $title = $this->safeString($input['title'] ?? '');
        if ($title === '') {
            return $this->fail('Work item title is required.');
        }
        if ((function_exists('mb_strlen') ? mb_strlen($title) : strlen($title)) > 220) {
            return $this->fail('Work item title cannot exceed 220 characters.');
        }

        $code = strtoupper($this->safeString($input['item_code'] ?? ($input['code'] ?? '')));
        if ($code === '') {
            $code = $this->generateWorkItemCode($brandId);
        }
        if ($this->workItemCodeExists($brandId, $code)) {
            return $this->fail('Work item code already exists for this brand.');
        }

        $workType = $this->safeString($input['work_type'] ?? ($input['type'] ?? 'Task')) ?: 'Task';
        if (!$this->isAllowedProjectWorkType($projectConfig, $workType)) {
            return $this->fail('This work item type is not enabled for the project.');
        }
        $initialStatus = $this->safeString($input['status'] ?? '');
        if ($initialStatus === '') {
            $initialStatus = (string) (($projectConfig['workflow_columns'][0] ?? 'To Do'));
        }
        if (!$this->isAllowedProjectWorkflowStatus($projectConfig, $initialStatus)) {
            return $this->fail('This workflow status is not enabled for the project.');
        }
        if ($this->isProjectTerminalWorkStatus($brandId, $projectId, $initialStatus)) {
            return $this->fail('Create the work item in an active workflow state, then complete/cancel it through the normal workflow.');
        }
        if (!empty($input['story_points']) && empty($projectConfig['feature_flags']['story_points'])) {
            return $this->fail('Story Points are not enabled for this project.');
        }
        $storyPoints = $this->positiveIntOrNull($input['story_points'] ?? null);
        if ($storyPoints !== null && !in_array($storyPoints, array(1,2,3,5,8,13,21), true)) {
            return $this->fail('Story Points must use the Agile scale: 1, 2, 3, 5, 8, 13, 21.');
        }
        if (in_array(strtolower($workType), array('epic', 'sub-task', 'subtask'), true)) { $storyPoints = null; }
        $parentId = $this->positiveIntOrNull($input['parent_id'] ?? null);
        $hierarchy = $this->validateWorkItemHierarchy($brandId, $projectId, 0, $workType, $parentId, $projectConfig);
        if (empty($hierarchy['success'])) {
            return $hierarchy;
        }
        $parentId = $hierarchy['data']['parent_id'] ?? null;

        $dateValidation = $this->validateWorkItemDates($input['start_date'] ?? null, $input['due_date'] ?? null);
        if (empty($dateValidation['success'])) {
            return $dateValidation;
        }
        $priority = $this->safeString($input['priority'] ?? 'Normal') ?: 'Normal';
        if (!in_array(strtolower($priority), array('critical','high','normal','low'), true)) {
            return $this->fail('Priority must be Critical, High, Normal or Low.');
        }

        $assignee = $this->resolveProjectAssignee($context, $projectId, $input, false);
        if (empty($assignee['success'])) {
            return $assignee;
        }
        $assigneeData = is_array($assignee['data'] ?? null) ? $assignee['data'] : array();

        $teamAssignment = $this->resolveProjectWorkTeam($context, $projectId, $input, false);
        if (empty($teamAssignment['success'])) {
            return $teamAssignment;
        }
        $teamData = is_array($teamAssignment['data'] ?? null) ? $teamAssignment['data'] : array();
        if (!empty($teamData['assigned_team_id']) && !empty($assigneeData['owner_user_id'])
            && !in_array((int) $assigneeData['owner_user_id'], array_map('intval', $teamData['selected_user_ids'] ?? array()), true)) {
            return $this->fail('The responsible individual must be one of the selected members of the assigned Team.');
        }

        $customFieldValidation = $this->validateCustomFieldInput($brandId, 'work_item', $projectId, 0, $input['custom_fields'] ?? array(), true);
        if (empty($customFieldValidation['success'])) return $customFieldValidation;
        $customFieldValues = is_array($customFieldValidation['data']['values'] ?? null) ? $customFieldValidation['data']['values'] : array();

        $now = $this->now();
        $workItemId = 0;

        $this->beginTransaction();
        try {
            $workData = array(
                'brand_id' => $brandId,
                'project_id' => $projectId,
                'parent_id' => $parentId,
                'item_code' => $code,
                'title' => $title,
                'description' => $this->nullIfEmpty($input['description'] ?? ''),
                'work_type' => $workType,
                'status' => $initialStatus,
                'priority' => $priority,
                'owner_user_id' => $assigneeData['owner_user_id'] ?? null,
                'owner_name' => $assigneeData['owner_name'] ?? null,
                'assigned_team_id' => $teamData['assigned_team_id'] ?? null,
                'assigned_team_name' => $teamData['assigned_team_name'] ?? null,
                'reporter_user_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
                'reporter_name' => $this->safeString($context['display_name'] ?? 'ERP User'),
                'start_date' => $dateValidation['data']['start_date'] ?? null,
                'due_date' => $dateValidation['data']['due_date'] ?? null,
                'estimate_text' => $this->nullIfEmpty($input['estimate_text'] ?? ($input['estimate'] ?? '')),
                // Work-item logged time is derived exclusively from pm_timesheets.
                'logged_minutes' => 0,
                'story_points' => $storyPoints,
                'severity' => $this->nullIfEmpty($input['severity'] ?? ''),
                'environment' => $this->nullIfEmpty($input['environment'] ?? ''),
                'acceptance_summary' => $this->nullIfEmpty($input['acceptance_summary'] ?? ''),
                'type_fields_json' => $this->jsonEncode(is_array($input['type_fields'] ?? null) ? $input['type_fields'] : array()),
                'created_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
                'created_by_name' => $this->safeString($context['display_name'] ?? 'ERP User'),
                'created_at' => $now,
            );
            if ($this->columnExists($this->tableName('work_items'), 'backlog_rank')) {
                $workData['backlog_rank'] = (int) $this->scalar('SELECT COALESCE(MAX(backlog_rank),0)+10 FROM '.$this->tableName('work_items').' WHERE brand_id=? AND project_id=? AND deleted_at IS NULL', array($brandId,$projectId), 10);
            }
            $workItemId = $this->insertRow($this->tableName('work_items'), $workData);

            if ($workItemId <= 0) {
                throw new \RuntimeException('Work item insert failed.');
            }

            $this->syncChecklist($brandId, $workItemId, is_array($input['checklist'] ?? null) ? $input['checklist'] : array());
            $this->syncAcceptanceCriteria($brandId, $workItemId, is_array($input['acceptance_criteria'] ?? null) ? $input['acceptance_criteria'] : array());
            if (!empty($projectConfig['feature_flags']['agile_scrum'])) { $this->seedDefinitionOfDone($brandId, $workItemId, $workType); }
            $customSave = $this->customFieldModel()->saveEntityValues($brandId, 'work_item', $workItemId, $projectId, $customFieldValues, $this->safeInt($context['external_user_id'] ?? 0, 0), $this->safeString($context['display_name'] ?? 'ERP User'));
            if (empty($customSave['success'])) throw new \RuntimeException((string) ($customSave['message'] ?? 'Unable to save Work Item custom fields.'));
            $this->addActivity($context, $projectId, 'work_item', $workItemId, 'work_item_created', 'Work item created: ' . $title, array('item_code' => $code, 'work_type' => $workType, 'assigned_team_id' => $teamData['assigned_team_id'] ?? null, 'assigned_team_name' => $teamData['assigned_team_name'] ?? null));
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS work item create failed: ' . $e->getMessage());
            return $this->fail('Unable to create work item.');
        }

        $createdDetail = $this->getWorkItemDetail($context, $workItemId);
        try { (new ProjectManagementNotificationService())->notifyWorkAssignment($context, is_array($createdDetail['work_item'] ?? null) ? $createdDetail['work_item'] : array()); } catch (\Throwable $ignore) {}
        return $this->ok($createdDetail, 'Work item created.');
    }

    public function updateWorkItem(array $context, int $workItemId, array $input): array
    {
        $brandId = $this->brandId($context);
        $detail = $this->getWorkItemDetail($context, $workItemId);
        if (empty($detail['work_item'])) {
            return $this->fail('Work item not found.');
        }

        $current = $detail['work_item'];
        $projectId = (int) ($current['project_id'] ?? 0);
        $project = $this->getProjectDetail($context, $projectId);
        if (empty($project)) {
            return $this->fail('Project not found.');
        }
        $lifecycleBlock = $this->projectLifecycleWorkMutationBlock($project);
        if ($lifecycleBlock !== null) {
            return $this->fail($lifecycleBlock);
        }
        $projectConfig = $this->getProjectRuntimeConfiguration($context, $projectId);
        $isAssigned = $this->isUserAssignedToWorkItem($context, $current);
        if (!$this->canProject($context, $projectId, 'work_items.update_all') && !($isAssigned && $this->canProject($context, $projectId, 'work_items.update_assigned'))) {
            return $this->fail('You do not have permission to update this work item.');
        }
        $requestedStatus = array_key_exists('status', $input) ? $this->safeString($input['status']) : (string) ($current['status'] ?? '');
        $currentIsTerminal = $this->isProjectTerminalWorkStatus($brandId, $projectId, (string) ($current['status'] ?? ''));
        $requestedIsTerminal = $requestedStatus !== '' && $this->isProjectTerminalWorkStatus($brandId, $projectId, $requestedStatus);
        $reopeningCompletedItem = $currentIsTerminal && $requestedStatus !== '' && !$requestedIsTerminal;
        if ($reopeningCompletedItem && (int) ($current['parent_id'] ?? 0) > 0) {
            $parentStatus = (string) $this->scalar(
                "SELECT COALESCE(status, '') FROM " . $this->tableName('work_items') . ' WHERE brand_id = ? AND project_id = ? AND id = ? AND deleted_at IS NULL',
                array($brandId, $projectId, (int) ($current['parent_id'] ?? 0)),
                ''
            );
            if ($parentStatus !== '' && $this->isProjectTerminalWorkStatus($brandId, $projectId, $parentStatus)) {
                return $this->fail('Reopen the parent work item before reopening this child.');
            }
        }
        if ($currentIsTerminal && !$reopeningCompletedItem) {
            $definitionFields = array('title','description','work_type','priority','start_date','due_date','estimate_text','story_points','severity','environment','acceptance_summary','type_fields','parent_id','project_member_id','owner_user_id','people_id','owner_name','clear_assignee','assigned_team_id','work_team_id','clear_team_assignment','checklist','acceptance_criteria','custom_fields');
            foreach ($definitionFields as $definitionField) {
                if (array_key_exists($definitionField, $input)) {
                    return $this->fail('Terminal work is locked. Reopen the work item before changing its definition, hierarchy or assignee.');
                }
            }
        }
        if (array_key_exists('title', $input)) {
            $newTitle = $this->safeString($input['title']);
            if ($newTitle === '') return $this->fail('Work item title is required.');
            if ((function_exists('mb_strlen') ? mb_strlen($newTitle) : strlen($newTitle)) > 220) return $this->fail('Work item title cannot exceed 220 characters.');
        }
        if (array_key_exists('priority', $input)) {
            $newPriority = $this->safeString($input['priority']);
            if (!in_array(strtolower($newPriority), array('critical','high','normal','low'), true)) return $this->fail('Priority must be Critical, High, Normal or Low.');
        }
        if (array_key_exists('start_date', $input) || array_key_exists('due_date', $input)) {
            $dateValidation = $this->validateWorkItemDates(
                array_key_exists('start_date', $input) ? $input['start_date'] : ($current['start_date'] ?? null),
                array_key_exists('due_date', $input) ? $input['due_date'] : ($current['due_date'] ?? null)
            );
            if (empty($dateValidation['success'])) return $dateValidation;
        }
        if (array_key_exists('work_type', $input) && !$this->isAllowedProjectWorkType($projectConfig, $this->safeString($input['work_type']))) {
            return $this->fail('This work item type is not enabled for the project.');
        }
        if (!empty($input['story_points']) && empty($projectConfig['feature_flags']['story_points'])) {
            return $this->fail('Story Points are not enabled for this project.');
        }
        if (array_key_exists('story_points',$input) && $input['story_points'] !== '' && $input['story_points'] !== null) {
            $points=$this->positiveIntOrNull($input['story_points']);
            if($points!==null&&!in_array($points,array(1,2,3,5,8,13,21),true)) return $this->fail('Story Points must use the Agile scale: 1, 2, 3, 5, 8, 13, 21.');
        }
        if (array_key_exists('status', $input)
            && strcasecmp($this->safeString($input['status']), $this->safeString($current['status'] ?? '')) !== 0
            && !$this->isAllowedProjectWorkflowStatus($projectConfig, $this->safeString($input['status']))) {
            return $this->fail('This workflow status is not enabled for the project.');
        }
        if (array_key_exists('status',$input) && $this->isProjectCompletionWorkStatus($brandId, $projectId, $this->safeString($input['status']))) {
            try {
                $relationshipGate = (new ProjectManagementWorkItemRelationshipModel())->validateCompletion($context, $workItemId);
                if (empty($relationshipGate['success'])) return $relationshipGate;
            } catch (\RuntimeException $e) {
                return $this->fail($e->getMessage());
            }
            $gate=$this->validateAgileCompletion($brandId,$projectId,$workItemId,(string)($input['work_type']??($current['work_type']??'')),$projectConfig);
            if(empty($gate['success'])) return $gate;
        }
        $data = array('updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0));
        $fields = array(
            'title', 'description', 'work_type', 'priority',
            'start_date', 'due_date', 'estimate_text', 'story_points', 'severity',
            'environment', 'acceptance_summary', 'blocked_reason', 'completion_note', 'reopen_reason'
        );

        foreach ($fields as $field) {
            if (!array_key_exists($field, $input)) {
                continue;
            }
            if (in_array($field, array('start_date', 'due_date'), true)) {
                $data[$field] = $this->dateOrNull($input[$field]);
            } elseif ($field === 'story_points') {
                $data[$field] = $this->positiveIntOrNull($input[$field]);
            } else {
                $data[$field] = $this->nullIfEmpty($input[$field]);
            }
        }

        if (array_key_exists('parent_id', $input)) {
            $data['parent_id'] = $this->positiveIntOrNull($input['parent_id']);
        }

        if (array_key_exists('type_fields', $input)) {
            $data['type_fields_json'] = $this->jsonEncode(is_array($input['type_fields']) ? $input['type_fields'] : array());
        }

        if ($this->assignmentInputSupplied($input)) {
            $assignee = $this->resolveProjectAssignee($context, $projectId, $input, true);
            if (empty($assignee['success'])) {
                return $assignee;
            }
            $assigneeData = is_array($assignee['data'] ?? null) ? $assignee['data'] : array();
            $data['owner_user_id'] = $assigneeData['owner_user_id'] ?? null;
            $data['owner_name'] = $assigneeData['owner_name'] ?? null;
        }

        $teamData = array(
            'assigned_team_id' => (int) ($current['assigned_team_id'] ?? 0) ?: null,
            'assigned_team_name' => $this->nullIfEmpty($current['assigned_team_name'] ?? ''),
            'selected_user_ids' => array(),
        );
        if ($this->workTeamAssignmentInputSupplied($input)) {
            $teamAssignment = $this->resolveProjectWorkTeam($context, $projectId, $input, false);
            if (empty($teamAssignment['success'])) {
                return $teamAssignment;
            }
            $teamData = is_array($teamAssignment['data'] ?? null) ? $teamAssignment['data'] : $teamData;
            $data['assigned_team_id'] = $teamData['assigned_team_id'] ?? null;
            $data['assigned_team_name'] = $teamData['assigned_team_name'] ?? null;
        } elseif (!empty($teamData['assigned_team_id'])) {
            $existingTeamAssignment = $this->resolveProjectWorkTeam($context, $projectId, array('assigned_team_id' => $teamData['assigned_team_id']), false);
            if (empty($existingTeamAssignment['success'])) {
                return $existingTeamAssignment;
            }
            $teamData = is_array($existingTeamAssignment['data'] ?? null) ? $existingTeamAssignment['data'] : $teamData;
        }

        $targetOwnerUserId = array_key_exists('owner_user_id', $data)
            ? (int) ($data['owner_user_id'] ?? 0)
            : (int) ($current['owner_user_id'] ?? 0);
        if (!empty($teamData['assigned_team_id']) && $targetOwnerUserId > 0
            && !in_array($targetOwnerUserId, array_map('intval', $teamData['selected_user_ids'] ?? array()), true)) {
            return $this->fail('The responsible individual must be one of the selected members of the assigned Team.');
        }

        $oldStatus = (string) ($current['status'] ?? '');
        $newStatus = array_key_exists('status', $input) ? $this->safeString($input['status']) : $oldStatus;
        $statusChanged = $newStatus !== '' && strcasecmp($newStatus, $oldStatus) !== 0;
        if ($statusChanged) {
            $canMove = $this->canProject($context, $projectId, 'work_items.move_all') || ($isAssigned && $this->canProject($context, $projectId, 'work_items.move_assigned'));
            if (!$canMove) return $this->fail('You do not have permission to move this work item through the workflow.');
        }
        $movementMessage = '';
        if ($statusChanged) {
            $data['status'] = $newStatus;
            $note = $this->safeString($input['movement_note'] ?? ($input['note'] ?? ''));
            if (stripos($newStatus, 'blocked') !== false || stripos($newStatus, 'exception') !== false || stripos($newStatus, 'rework') !== false) {
                $reason = $this->safeString($input['blocked_reason'] ?? ($input['reason'] ?? $note));
                if ($reason === '') {
                    return $this->fail('Blocked/rework movement requires a reason.');
                }
                $data['blocked_reason'] = $reason;
                $movementMessage = ' Reason: ' . $reason;
            } elseif ($this->isProjectCompletionWorkStatus($brandId, $projectId, $newStatus)) {
                $completion = $this->safeString($input['completion_note'] ?? $note);
                if ($completion === '') {
                    return $this->fail('Completion movement requires a completion note.');
                }
                $data['completion_note'] = $completion;
                $movementMessage = ' Completion note: ' . $completion;
            } elseif ($this->isProjectTerminalWorkStatus($brandId, $projectId, $oldStatus) && !$this->isProjectTerminalWorkStatus($brandId, $projectId, $newStatus)) {
                $reopen = $this->safeString($input['reopen_reason'] ?? ($input['reason'] ?? $note));
                if ($reopen === '') {
                    return $this->fail('Reopen movement requires a reopen reason.');
                }
                $data['reopen_reason'] = $reopen;
                $movementMessage = ' Reopen reason: ' . $reopen;
            } elseif ($note !== '') {
                $movementMessage = ' Note: ' . $note;
            }
        }

        $targetType = array_key_exists('work_type', $data) ? (string) $data['work_type'] : (string) ($current['work_type'] ?? 'Task');
        $targetParent = array_key_exists('parent_id', $data) ? $data['parent_id'] : ($current['parent_id'] ?? null);
        $hierarchy = $this->validateWorkItemHierarchy($brandId, $projectId, $workItemId, $targetType, $targetParent, $projectConfig);
        if (empty($hierarchy['success'])) return $hierarchy;
        if (array_key_exists('parent_id', $data)) $data['parent_id'] = $hierarchy['data']['parent_id'] ?? null;
        if (in_array(strtolower($targetType),array('epic','sub-task','subtask'),true) && (array_key_exists('story_points',$data) || array_key_exists('work_type',$data))) $data['story_points']=null;

        $customFieldValues = null;
        if (array_key_exists('custom_fields', $input)) {
            $customFieldValidation = $this->validateCustomFieldInput($brandId, 'work_item', $projectId, $workItemId, is_array($input['custom_fields']) ? $input['custom_fields'] : array(), false);
            if (empty($customFieldValidation['success'])) return $customFieldValidation;
            $customFieldValues = is_array($customFieldValidation['data']['values'] ?? null) ? $customFieldValidation['data']['values'] : array();
        }

        if (count($data) === 1 && !array_key_exists('checklist', $input) && !array_key_exists('acceptance_criteria', $input) && $customFieldValues === null) {
            return $this->fail('No work item changes supplied.');
        }

        $this->beginTransaction();
        try {
            if (count($data) > 1) {
                $this->updateRows($this->tableName('work_items'), $data, array('brand_id' => $brandId, 'id' => $workItemId));
            }
            if (array_key_exists('checklist', $input)) {
                $this->syncChecklist($brandId, $workItemId, is_array($input['checklist']) ? $input['checklist'] : array());
            }
            if (array_key_exists('acceptance_criteria', $input)) {
                $this->syncAcceptanceCriteria($brandId, $workItemId, is_array($input['acceptance_criteria']) ? $input['acceptance_criteria'] : array());
            }
            if ($customFieldValues !== null) {
                $customSave = $this->customFieldModel()->saveEntityValues($brandId, 'work_item', $workItemId, $projectId, $customFieldValues, $this->safeInt($context['external_user_id'] ?? 0, 0), $this->safeString($context['display_name'] ?? 'ERP User'));
                if (empty($customSave['success'])) throw new \RuntimeException((string) ($customSave['message'] ?? 'Unable to save Work Item custom fields.'));
            }
            if (!empty($projectConfig['feature_flags']['agile_scrum'])) {
                $this->seedDefinitionOfDone($brandId,$workItemId,$targetType);
            }
            if ($statusChanged) {
                $this->addActivity($context, $projectId, 'work_item', $workItemId, 'work_item_moved', 'Moved ' . (string) ($current['item_code'] ?? 'work item') . ' from ' . $oldStatus . ' to ' . $newStatus . '.' . $movementMessage, array('from' => $oldStatus, 'to' => $newStatus));
            } else {
                $this->addActivity($context, $projectId, 'work_item', $workItemId, 'work_item_updated', 'Work item updated.', array_keys($data));
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS work item update failed: ' . $e->getMessage());
            return $this->fail('Unable to update work item.');
        }

        $this->recordSprintSnapshotForWorkItem($brandId,$projectId,$workItemId);
        $updatedDetail = $this->getWorkItemDetail($context, $workItemId);
        try { (new ProjectManagementNotificationService())->notifyWorkAssignment($context, is_array($updatedDetail['work_item'] ?? null) ? $updatedDetail['work_item'] : array(), $current); } catch (\Throwable $ignore) {}
        return $this->ok($updatedDetail, 'Work item updated.');
    }

    public function addChecklistItem(array $context, int $workItemId, array $input): array
    {
        $brandId = $this->brandId($context);
        $detail = $this->getWorkItemDetail($context, $workItemId);
        if (empty($detail['work_item'])) {
            return $this->fail('Work item not found.');
        }
        if (!$this->canUpdateWorkItemRecord($context, $detail['work_item'])) {
            return $this->fail('You do not have permission to update this work item checklist.');
        }
        if ($this->isCompletedWorkItem($detail['work_item'])) {
            return $this->fail('Terminal work is locked. Reopen the work item before changing its checklist.');
        }

        $text = $this->safeString($input['item_text'] ?? ($input['text'] ?? ($input['title'] ?? '')));
        if ($text === '') {
            return $this->fail('Checklist text is required.');
        }

        $sort = (int) $this->scalar(
            'SELECT COALESCE(MAX(sort_order), 0) + 10 FROM ' . $this->tableName('checklists') . ' WHERE brand_id = ? AND work_item_id = ?',
            array($brandId, $workItemId),
            10
        );

        $id = $this->insertRow($this->tableName('checklists'), array(
            'brand_id' => $brandId,
            'work_item_id' => $workItemId,
            'item_text' => $text,
            'is_done' => !empty($input['is_done']) ? 1 : 0,
            'sort_order' => $sort,
            'created_at' => $this->now(),
        ));

        if ($id <= 0) {
            return $this->fail('Unable to add checklist item.');
        }

        $projectId = (int) ($detail['work_item']['project_id'] ?? 0);
        $this->addActivity($context, $projectId, 'work_item', $workItemId, 'checklist_added', 'Checklist item added: ' . $text, array('checklist_id' => $id));

        return $this->ok($this->getWorkItemDetail($context, $workItemId), 'Checklist item added.');
    }

    public function toggleChecklistItem(array $context, int $checklistId, array $input): array
    {
        $brandId = $this->brandId($context);
        $row = $this->fetchOne('SELECT * FROM ' . $this->tableName('checklists') . ' WHERE brand_id = ? AND id = ?', array($brandId, $checklistId));
        if (empty($row)) {
            return $this->fail('Checklist item not found.');
        }

        $workItemId = (int) ($row['work_item_id'] ?? 0);
        $detail = $this->getWorkItemDetail($context, $workItemId);
        if (empty($detail['work_item'])) return $this->fail('Work item not found.');
        if (!$this->canUpdateWorkItemRecord($context, $detail['work_item'])) return $this->fail('You do not have permission to update this work item checklist.');
        if ($this->isCompletedWorkItem($detail['work_item'])) return $this->fail('Terminal work is locked. Reopen the work item before changing its checklist.');
        $done = array_key_exists('is_done', $input) ? ($this->safeInt($input['is_done'], 0) > 0 ? 1 : 0) : ((int) ($row['is_done'] ?? 0) ? 0 : 1);
        $ok = $this->updateRows($this->tableName('checklists'), array('is_done' => $done, 'updated_at' => $this->now()), array('brand_id' => $brandId, 'id' => $checklistId));
        if (!$ok) {
            return $this->fail('Unable to update checklist item.');
        }

        $projectId = (int) ($detail['work_item']['project_id'] ?? 0);
        $this->addActivity($context, $projectId, 'work_item', $workItemId, 'checklist_toggled', 'Checklist item marked ' . ($done ? 'done' : 'open') . '.', array('checklist_id' => $checklistId, 'is_done' => $done));

        return $this->ok($detail, 'Checklist item updated.');
    }

    public function addAcceptanceCriterion(array $context, int $workItemId, array $input): array
    {
        $brandId = $this->brandId($context);
        $detail = $this->getWorkItemDetail($context, $workItemId);
        if (empty($detail['work_item'])) {
            return $this->fail('Work item not found.');
        }
        if (!$this->canUpdateWorkItemRecord($context, $detail['work_item'])) {
            return $this->fail('You do not have permission to update Acceptance Criteria.');
        }
        if ($this->isCompletedWorkItem($detail['work_item'])) {
            return $this->fail('Terminal work is locked. Reopen the work item before changing Acceptance Criteria.');
        }

        $text = $this->safeString($input['criteria_text'] ?? ($input['text'] ?? ($input['title'] ?? '')));
        if ($text === '') {
            return $this->fail('Acceptance criterion text is required.');
        }

        $sort = (int) $this->scalar(
            'SELECT COALESCE(MAX(sort_order), 0) + 10 FROM ' . $this->tableName('acceptance_criteria') . ' WHERE brand_id = ? AND work_item_id = ?',
            array($brandId, $workItemId),
            10
        );

        $id = $this->insertRow($this->tableName('acceptance_criteria'), array(
            'brand_id' => $brandId,
            'work_item_id' => $workItemId,
            'criteria_text' => $text,
            'is_done' => !empty($input['is_done']) ? 1 : 0,
            'sort_order' => $sort,
            'created_at' => $this->now(),
        ));

        if ($id <= 0) {
            return $this->fail('Unable to add acceptance criterion.');
        }

        $projectId = (int) ($detail['work_item']['project_id'] ?? 0);
        $this->addActivity($context, $projectId, 'work_item', $workItemId, 'acceptance_criterion_added', 'Acceptance criterion added: ' . $text, array('criterion_id' => $id));

        return $this->ok($this->getWorkItemDetail($context, $workItemId), 'Acceptance criterion added.');
    }

    public function toggleAcceptanceCriterion(array $context, int $criterionId, array $input): array
    {
        $brandId = $this->brandId($context);
        $row = $this->fetchOne('SELECT * FROM ' . $this->tableName('acceptance_criteria') . ' WHERE brand_id = ? AND id = ?', array($brandId, $criterionId));
        if (empty($row)) {
            return $this->fail('Acceptance criterion not found.');
        }

        $workItemId = (int) ($row['work_item_id'] ?? 0);
        $detail = $this->getWorkItemDetail($context, $workItemId);
        if (empty($detail['work_item'])) return $this->fail('Work item not found.');
        if (!$this->canUpdateWorkItemRecord($context, $detail['work_item'])) return $this->fail('You do not have permission to update Acceptance Criteria.');
        if ($this->isCompletedWorkItem($detail['work_item'])) return $this->fail('Terminal work is locked. Reopen the work item before changing Acceptance Criteria.');
        $done = array_key_exists('is_done', $input) ? ($this->safeInt($input['is_done'], 0) > 0 ? 1 : 0) : ((int) ($row['is_done'] ?? 0) ? 0 : 1);
        $ok = $this->updateRows($this->tableName('acceptance_criteria'), array('is_done' => $done, 'updated_at' => $this->now()), array('brand_id' => $brandId, 'id' => $criterionId));
        if (!$ok) {
            return $this->fail('Unable to update acceptance criterion.');
        }

        $projectId = (int) ($detail['work_item']['project_id'] ?? 0);
        $this->addActivity($context, $projectId, 'work_item', $workItemId, 'acceptance_criterion_toggled', 'Acceptance criterion marked ' . ($done ? 'done' : 'open') . '.', array('criterion_id' => $criterionId, 'is_done' => $done));

        return $this->ok($detail, 'Acceptance criterion updated.');
    }

    public function moveWorkItem(array $context, int $workItemId, array $input): array
    {
        $newStatus = $this->safeString($input['status'] ?? ($input['target_status'] ?? ''));
        if ($newStatus === '') {
            return $this->fail('Target status is required.');
        }

        $detail = $this->getWorkItemDetail($context, $workItemId);
        if (empty($detail['work_item'])) {
            return $this->fail('Work item not found.');
        }

        $item = $detail['work_item'];
        $projectId = (int) ($item['project_id'] ?? 0);
        $project = $this->getProjectDetail($context, $projectId);
        if (empty($project)) {
            return $this->fail('Project not found.');
        }
        $lifecycleBlock = $this->projectLifecycleWorkMutationBlock($project);
        if ($lifecycleBlock !== null) {
            return $this->fail($lifecycleBlock);
        }
        $projectConfig = $this->getProjectRuntimeConfiguration($context, $projectId);
        if (!$this->isAllowedProjectWorkflowStatus($projectConfig, $newStatus)) {
            return $this->fail('Target status is not part of this project workflow.');
        }
        $isAssigned = $this->isUserAssignedToWorkItem($context, $item);
        if (!$this->canProject($context, $projectId, 'work_items.move_all') && !($isAssigned && $this->canProject($context, $projectId, 'work_items.move_assigned'))) {
            return $this->fail('You do not have permission to move this work item.');
        }
        $oldStatus = (string) ($item['status'] ?? '');
        if (strcasecmp($oldStatus, $newStatus) === 0) {
            return $this->ok($detail, 'Work item is already in this status.');
        }
        if ($this->isProjectCompletionWorkStatus($this->brandId($context), $projectId, $newStatus)) {
            try {
                $relationshipGate = (new ProjectManagementWorkItemRelationshipModel())->validateCompletion($context, $workItemId);
                if (empty($relationshipGate['success'])) return $relationshipGate;
            } catch (\RuntimeException $e) {
                return $this->fail($e->getMessage());
            }
            $gate=$this->validateAgileCompletion($this->brandId($context),$projectId,$workItemId,(string)($item['work_type']??''),$projectConfig);
            if(empty($gate['success'])) return $gate;
        }

        $genericNote = $this->safeString($input['movement_note'] ?? ($input['note'] ?? ''));
        $data = array('status' => $newStatus, 'updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0));
        $messageExtra = '';

        if (stripos($newStatus, 'blocked') !== false || stripos($newStatus, 'exception') !== false || stripos($newStatus, 'rework') !== false) {
            $reason = $this->safeString($input['blocked_reason'] ?? ($input['reason'] ?? $genericNote));
            if ($reason === '') {
                return $this->fail('Blocked/rework movement requires a reason.');
            }
            $data['blocked_reason'] = $reason;
            $messageExtra = ' Reason: ' . $reason;
        } elseif ($this->isProjectCompletionWorkStatus($this->brandId($context), $projectId, $newStatus)) {
            $note = $this->safeString($input['completion_note'] ?? $genericNote);
            if ($note === '') {
                return $this->fail('Completion movement requires a completion note.');
            }
            $data['completion_note'] = $note;
            $messageExtra = ' Completion note: ' . $note;
        } elseif ($this->isProjectTerminalWorkStatus($this->brandId($context), $projectId, $oldStatus) && !$this->isProjectTerminalWorkStatus($this->brandId($context), $projectId, $newStatus)) {
            $reason = $this->safeString($input['reopen_reason'] ?? ($input['reason'] ?? $genericNote));
            if ($reason === '') {
                return $this->fail('Reopen movement requires a reopen reason.');
            }
            $data['reopen_reason'] = $reason;
            $messageExtra = ' Reopen reason: ' . $reason;
        } elseif ($genericNote !== '') {
            $messageExtra = ' Note: ' . $genericNote;
        }

        $ok = $this->updateRows($this->tableName('work_items'), $data, array('brand_id' => $this->brandId($context), 'id' => $workItemId));
        if (!$ok) {
            return $this->fail('Unable to move work item.');
        }

        $this->addActivity(
            $context,
            (int) ($item['project_id'] ?? 0),
            'work_item',
            $workItemId,
            'work_item_moved',
            'Moved ' . (string) ($item['item_code'] ?? 'work item') . ' from ' . $oldStatus . ' to ' . $newStatus . '.' . $messageExtra,
            array('from' => $oldStatus, 'to' => $newStatus)
        );

        $this->recordSprintSnapshotForWorkItem($this->brandId($context),$projectId,$workItemId);
        return $this->ok($this->getWorkItemDetail($context, $workItemId), 'Work item moved.');
    }

    public function archiveWorkItem(array $context, int $workItemId, array $input = array()): array
    {
        $brandId = $this->brandId($context);
        $detail = $this->getWorkItemDetail($context, $workItemId);
        if (empty($detail['work_item'])) return $this->fail('Work item not found.');
        $item = $detail['work_item'];
        $projectId = (int) ($item['project_id'] ?? 0);
        if (!$this->canProject($context, $projectId, 'work_items.delete')) {
            return $this->fail('You do not have permission to archive this work item.');
        }
        if (!$this->isProjectTerminalWorkStatus($brandId, $projectId, (string) ($item['status'] ?? ''))) {
            return $this->fail('Only completed or cancelled work items can be archived.');
        }
        $reason = $this->safeString($input['reason'] ?? ($input['archive_reason'] ?? ''));
        if ((function_exists('mb_strlen') ? mb_strlen($reason) : strlen($reason)) < 3) {
            return $this->fail('Add an archive reason before archiving this work item.');
        }
        $childCount = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' WHERE brand_id = ? AND project_id = ? AND parent_id = ? AND deleted_at IS NULL',
            array($brandId, $projectId, $workItemId),
            0
        );
        if ($childCount > 0) {
            return $this->fail('Archive or detach child work items before archiving this parent item.');
        }
        if ($this->tableExists($this->tableName('work_item_relationships'))) {
            try {
                $relationshipCount = (new ProjectManagementWorkItemRelationshipModel())->countStoredRelationships($brandId, $workItemId);
                if ($relationshipCount > 0) return $this->fail('Remove linked work-item dependencies/relationships before archiving this item.');
            } catch (\Throwable $ignore) {
            }
        }
        if ($this->tableExists($this->tableName('milestone_work_items'))) {
            $links = (int) $this->scalar('SELECT COUNT(*) FROM ' . $this->tableName('milestone_work_items') . ' WHERE brand_id = ? AND work_item_id = ?', array($brandId, $workItemId), 0);
            if ($links > 0) return $this->fail('Remove this work item from linked milestones before archiving it.');
        }
        if ($this->agileTablesReady()) {
            $sprintLinks = (int) $this->scalar('SELECT COUNT(*) FROM ' . $this->tableName('sprint_work_items') . ' WHERE brand_id = ? AND work_item_id = ? AND removed_at IS NULL', array($brandId, $workItemId), 0);
            if ($sprintLinks > 0) return $this->fail('Remove this work item from Sprint history/planning before archiving it.');
        }
        if ($this->releaseTablesReady()) {
            $releaseLinks = (int) $this->scalar('SELECT COUNT(*) FROM ' . $this->tableName('release_work_items') . ' WHERE brand_id = ? AND work_item_id = ? AND removed_at IS NULL', array($brandId, $workItemId), 0);
            if ($releaseLinks > 0) return $this->fail('Remove this work item from Release history/planning before archiving it.');
        }

        $this->beginTransaction();
        try {
            $this->addActivity($context, $projectId, 'work_item', $workItemId, 'work_item_archived', 'Work item archived: ' . (string) ($item['item_code'] ?? '') . ' · ' . (string) ($item['title'] ?? ''), array('reason' => $reason));
            $ok = $this->updateRows(
                $this->tableName('work_items'),
                array('deleted_at' => $this->now(), 'updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0)),
                array('brand_id' => $brandId, 'id' => $workItemId)
            );
            if (!$ok) throw new \RuntimeException('Unable to archive work item.');
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS work item archive failed: ' . $e->getMessage());
            return $this->fail($e->getMessage() !== '' ? $e->getMessage() : 'Unable to archive work item.');
        }
        return $this->ok(array('work_item_id' => $workItemId), 'Work item archived.');
    }

    public function getBoard(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $projectId = $this->safeInt($filters['project_id'] ?? 0, 0);
        $projects = $this->getProjects($context, array('limit' => 120));
        $project = array();
        $projectPermissions = array();
        $config = $this->normalizeProjectConfiguration(array(), $brandId, 'internal_company');
        if ($projectId > 0) {
            $detail = $this->getProjectDetail($context, $projectId);
            if (empty($detail['project'])) {
                return array('project'=>array(), 'permissions'=>array(), 'configuration'=>$config, 'columns'=>$config['workflow_columns'], 'items'=>array(), 'grouped'=>array(), 'projects'=>$projects, 'activity'=>array());
            }
            $project = $detail['project'];
            $projectPermissions = is_array($detail['permissions'] ?? null) ? array_values($detail['permissions']) : array();
            $config = !empty($detail['configuration']) ? $detail['configuration'] : $this->getProjectRuntimeConfiguration($context, $projectId);
        }

        $columns = $config['workflow_columns'] ?? array('To Do', 'In Progress', 'Review', 'Done');
        $items = $this->getWorkItems($context, array('project_id' => $projectId > 0 ? $projectId : null, 'limit' => 300));

        // A board can display universal exception states without changing the project's
        // configured happy-path workflow.
        $known = array();
        foreach ($columns as $column) {
            $known[strtolower(trim((string) $column))] = true;
        }
        foreach ($items as $item) {
            $status = trim((string) ($item['status'] ?? ''));
            if ($status === '') continue;
            $key = strtolower($status);
            if (!isset($known[$key])) {
                $columns[] = $status;
                $known[$key] = true;
            }
        }

        $grouped = array();
        foreach ($columns as $column) $grouped[$column] = array();
        foreach ($items as $item) {
            $status = (string) ($item['status'] ?? ($columns[0] ?? 'To Do'));
            if (!isset($grouped[$status])) $grouped[$status] = array();
            $grouped[$status][] = $item;
        }

        return array(
            'project' => $project,
            'permissions' => $projectPermissions,
            'configuration' => $config,
            // Backward-compatible alias for the existing Board page.
            'template' => array(
                'template_key' => $config['source_preset_key'] ?? '',
                'template_name' => $config['source_preset_name'] ?? 'Project Configuration',
                'board_columns' => $config['workflow_columns'] ?? $columns,
                'work_item_types' => $config['work_item_types'] ?? array(),
                'meeting_types' => $config['meeting_types'] ?? array(),
                'configuration_mode' => 'project_owned',
            ),
            'columns' => $columns,
            'items' => $items,
            'grouped' => $grouped,
            'projects' => $projects,
            'activity' => $this->getActivity($context, array('project_id' => $projectId > 0 ? $projectId : null, 'limit' => 12)),
        );
    }

    public function getAgileWorkspace(array $context, int $projectId): array
    {
        $brandId = $this->brandId($context);
        $projectDetail = $this->getProjectDetail($context, $projectId);
        if (empty($projectDetail['project'])) return $this->fail('Project not found.');
        $config = $projectDetail['configuration'] ?? $this->getProjectRuntimeConfiguration($context, $projectId);
        if (empty($config['feature_flags']['agile_scrum'])) return $this->fail('Agile / Scrum is not enabled for this project.');
        if (!$this->canProject($context, $projectId, 'agile.view')) return $this->fail('You do not have permission to view Agile planning for this project.');
        if (!$this->agileTablesReady()) return $this->fail('Agile database schema is incomplete. Install the incremental PMS database patch for Agile.');

        $epics = $this->getWorkItems($context, array('project_id'=>$projectId,'work_type'=>'Epic','limit'=>200,'sort'=>'priority'));
        foreach ($epics as &$epic) {
            $children = $this->fetchAll(
                'SELECT id, item_code, title, work_type, status, COALESCE(story_points,0) AS story_points FROM '.$this->tableName('work_items').' WHERE brand_id=? AND project_id=? AND parent_id=? AND deleted_at IS NULL ORDER BY id ASC',
                array($brandId,$projectId,(int)$epic['id'])
            );
            $totalPoints=0;$donePoints=0;$cancelledPoints=0;$doneCount=0;$cancelledCount=0;
            foreach($children as &$child){
                $pts=max(0,(int)($child['story_points']??0));$totalPoints+=$pts;
                $status=(string)($child['status']??'');
                if($this->isProjectCompletionWorkStatus($brandId,$projectId,$status)){$donePoints+=$pts;$doneCount++;}
                elseif($this->isProjectCancelledWorkStatus($status)){$cancelledPoints+=$pts;$cancelledCount++;}
                $child['id']=(int)($child['id']??0);$child['story_points']=$pts;
                $child['release']=$this->getWorkItemReleaseMeta($brandId,$projectId,(int)$child['id']);
            }
            unset($child);
            $effectivePoints=max(0,$totalPoints-$cancelledPoints);
            $effectiveChildren=max(0,count($children)-$cancelledCount);
            $epic['child_count']=count($children);$epic['completed_child_count']=$doneCount;$epic['cancelled_child_count']=$cancelledCount;$epic['total_points']=$totalPoints;$epic['completed_points']=$donePoints;$epic['cancelled_points']=$cancelledPoints;$epic['effective_points']=$effectivePoints;
            $epic['progress']=$effectivePoints>0?(int)round(($donePoints/$effectivePoints)*100):($effectiveChildren>0?(int)round(($doneCount/$effectiveChildren)*100):(count($children)>0?100:0));
            $epic['children']=$children;
        }
        unset($epic);

        $readySelect=$this->columnExists($this->tableName('work_items'),'ready_for_sprint')?', w.ready_for_sprint':'';
        $backlogTerminalKeys=$this->projectTerminalWorkStatusKeys($brandId,$projectId);
        $backlogTerminalPh=implode(',',array_fill(0,count($backlogTerminalKeys),'?'));
        $backlogRows = $this->fetchAll(
            "SELECT w.*, p.title AS project_title, p.project_code, p.template_key, t.template_name, parent.title AS parent_title, parent.item_code AS parent_code".$readySelect."
             FROM ".$this->tableName('work_items')." w
             INNER JOIN ".$this->tableName('projects')." p ON p.id=w.project_id AND p.brand_id=w.brand_id
             LEFT JOIN ".$this->tableName('templates')." t ON t.template_key=p.template_key
             LEFT JOIN ".$this->tableName('work_items')." parent ON parent.id=w.parent_id AND parent.brand_id=w.brand_id
             WHERE w.brand_id=? AND w.project_id=? AND w.deleted_at IS NULL
               AND LOWER(w.work_type) NOT IN ('epic','sub-task')
               AND LOWER(TRIM(w.status)) NOT IN (".$backlogTerminalPh.")
               AND NOT EXISTS (
                    SELECT 1 FROM ".$this->tableName('sprint_work_items')." swi
                    INNER JOIN ".$this->tableName('sprints')." sp ON sp.id=swi.sprint_id AND sp.brand_id=swi.brand_id
                    WHERE swi.brand_id=w.brand_id AND swi.project_id=w.project_id AND swi.work_item_id=w.id AND swi.removed_at IS NULL AND sp.status IN ('planned','active')
               )
             ORDER BY w.backlog_rank ASC, FIELD(LOWER(w.priority),'critical','high','normal','low') ASC, w.created_at ASC, w.id ASC",
            array_merge(array($brandId,$projectId),$backlogTerminalKeys)
        );
        $backlog=array();$backlogPoints=0;$backlogReady=0;$backlogUnestimated=0;
        foreach($backlogRows as $row){
            $item=$this->normalizeWorkItemRow($row);$item['parent_title']=(string)($row['parent_title']??'');$item['parent_code']=(string)($row['parent_code']??'');
            $item['release']=$this->getWorkItemReleaseMeta($brandId,$projectId,(int)$item['id']);
            $pts=$item['story_points'];if($pts===null||$pts<=0)$backlogUnestimated++;else $backlogPoints+=(int)$pts;
            if(!empty($item['ready_for_sprint']))$backlogReady++;
            $backlog[]=$item;
        }

        $sprintRows=$this->fetchAll('SELECT * FROM '.$this->tableName('sprints').' WHERE brand_id=? AND project_id=? ORDER BY CASE status WHEN \'active\' THEN 0 WHEN \'planned\' THEN 1 WHEN \'completed\' THEN 2 ELSE 3 END, COALESCE(start_date,\'9999-12-31\') DESC, id DESC',array($brandId,$projectId));
        $sprints=array();$activeSprint=array();
        foreach($sprintRows as $row){
            $sprint=$this->normalizeSprintRow($row);
            $stats=$this->getSprintStats($brandId,(int)$sprint['id']);
            $sprint=array_merge($sprint,$stats);
            if($sprint['status']==='completed'){
                $sprint['planned_points']=(int)$sprint['planned_points_snapshot'];
                $sprint['completed_points']=(int)$sprint['completed_points_snapshot'];
                $sprint['remaining_points']=(int)$sprint['carryover_points_snapshot'];
            }
            $sprint['days_remaining']=$this->daysRemaining($sprint['end_date']??null);
            $sprints[]=$sprint;
            if($sprint['status']==='active'&&empty($activeSprint))$activeSprint=$sprint;
        }
        if(!empty($activeSprint))$this->recordSprintSnapshot($brandId,$projectId,(int)$activeSprint['id']);

        $velocityRows=$this->fetchAll("SELECT id,sprint_code,sprint_name,completed_points_snapshot,planned_points_snapshot,carryover_points_snapshot,completed_at FROM ".$this->tableName('sprints')." WHERE brand_id=? AND project_id=? AND status='completed' ORDER BY completed_at DESC,id DESC LIMIT 8",array($brandId,$projectId));
        $velocityValues=array_map(function($r){return max(0,(int)($r['completed_points_snapshot']??0));},$velocityRows);
        $velocity=!empty($velocityValues)?round(array_sum($velocityValues)/count($velocityValues),1):0;
        $velocityHistory=array();foreach(array_reverse($velocityRows) as $vr){$velocityHistory[]=array('id'=>(int)$vr['id'],'sprint_code'=>(string)$vr['sprint_code'],'sprint_name'=>(string)$vr['sprint_name'],'planned_points'=>(int)$vr['planned_points_snapshot'],'completed_points'=>(int)$vr['completed_points_snapshot'],'carryover_points'=>(int)$vr['carryover_points_snapshot'],'completed_at'=>$vr['completed_at']??null);}
        $burndown=array();if(!empty($activeSprint))$burndown=$this->fetchAll('SELECT snapshot_date,planned_points,completed_points,remaining_points,open_items,completed_items FROM '.$this->tableName('sprint_burndown').' WHERE brand_id=? AND sprint_id=? ORDER BY snapshot_date ASC',array($brandId,(int)$activeSprint['id']));

        $releaseEnabled=!empty($config['feature_flags']['releases']);
        $releases=array();$releaseCandidates=array();
        if($releaseEnabled&&$this->releaseTablesReady()&&$this->canProject($context,$projectId,'releases.view')){
            $releases=$this->getProjectReleases($brandId,$projectId);
            $candidateRows=$this->getWorkItems($context,array('project_id'=>$projectId,'limit'=>500,'sort'=>'priority'));
            foreach($candidateRows as $candidate){
                if(in_array(strtolower(trim((string)($candidate['work_type']??''))),array('epic','sub-task','checklist item'),true))continue;
                $candidate['release']=$this->getWorkItemReleaseMeta($brandId,$projectId,(int)($candidate['id']??0));
                $releaseCandidates[]=$candidate;
            }
        }

        return $this->ok(array(
            'project'=>$projectDetail['project'],
            'configuration'=>$config,
            'can_manage'=>$this->canProject($context,$projectId,'agile.manage')?1:0,
            'can_manage_releases'=>($releaseEnabled&&$this->canProject($context,$projectId,'releases.manage'))?1:0,
            'epics'=>$epics,
            'backlog'=>$backlog,
            'backlog_summary'=>array('items'=>count($backlog),'ready'=>$backlogReady,'unestimated'=>$backlogUnestimated,'estimated_points'=>$backlogPoints),
            'sprints'=>$sprints,
            'active_sprint'=>$activeSprint,
            'velocity'=>$velocity,
            'velocity_history'=>$velocityHistory,
            'burndown'=>$burndown,
            'release_enabled'=>$releaseEnabled?1:0,
            'release_ready'=>$this->releaseTablesReady()?1:0,
            'releases'=>$releases,
            'release_candidates'=>$releaseCandidates,
            'story_point_scale'=>array(1,2,3,5,8,13,21),
        ),'Agile workspace loaded.');
    }

    public function createSprint(array $context, int $projectId, array $input): array
    {
        $guard=$this->agileManageGuard($context,$projectId); if(empty($guard['success']))return $guard;
        $brandId=$this->brandId($context);$name=$this->safeString($input['sprint_name']??($input['name']??''));if($name==='')return $this->fail('Sprint name is required.');
        $start=$this->dateOrNull($input['start_date']??null);$end=$this->dateOrNull($input['end_date']??null);if($start&&$end&&$end<$start)return $this->fail('Sprint end date cannot be before start date.');
        $code=$this->generateSprintCode($brandId,$projectId);
        $id=$this->insertRow($this->tableName('sprints'),array('brand_id'=>$brandId,'project_id'=>$projectId,'sprint_code'=>$code,'sprint_name'=>$name,'goal'=>$this->nullIfEmpty($input['goal']??''),'status'=>'planned','start_date'=>$start,'end_date'=>$end,'created_by_id'=>$this->safeInt($context['external_user_id']??0,0),'created_by_name'=>$this->safeString($context['display_name']??'ERP User'),'created_at'=>$this->now()));
        if($id<=0)return $this->fail('Unable to create sprint.');
        $this->addActivity($context,$projectId,'sprint',$id,'sprint_created','Sprint created: '.$name,array('sprint_code'=>$code));
        return $this->ok(array('sprint'=>$this->normalizeSprintRow($this->fetchOne('SELECT * FROM '.$this->tableName('sprints').' WHERE id=? AND brand_id=?',array($id,$brandId)))),'Sprint created.');
    }

    public function updateSprint(array $context, int $sprintId, array $input): array
    {
        $brandId=$this->brandId($context);$row=$this->fetchOne('SELECT * FROM '.$this->tableName('sprints').' WHERE id=? AND brand_id=? LIMIT 1',array($sprintId,$brandId));if(empty($row))return $this->fail('Sprint not found.');
        $projectId=(int)$row['project_id'];$guard=$this->agileManageGuard($context,$projectId);if(empty($guard['success']))return $guard;if((string)$row['status']==='completed')return $this->fail('Completed sprint details are locked.');
        $data=array('updated_by_id'=>$this->safeInt($context['external_user_id']??0,0));
        if(array_key_exists('sprint_name',$input)||array_key_exists('name',$input)){$name=$this->safeString($input['sprint_name']??$input['name']);if($name==='')return $this->fail('Sprint name is required.');$data['sprint_name']=$name;}
        if(array_key_exists('goal',$input))$data['goal']=$this->nullIfEmpty($input['goal']);
        if(array_key_exists('start_date',$input))$data['start_date']=$this->dateOrNull($input['start_date']);
        if(array_key_exists('end_date',$input))$data['end_date']=$this->dateOrNull($input['end_date']);
        $start=$data['start_date']??($row['start_date']??null);$end=$data['end_date']??($row['end_date']??null);if($start&&$end&&$end<$start)return $this->fail('Sprint end date cannot be before start date.');
        if(!$this->updateRows($this->tableName('sprints'),$data,array('id'=>$sprintId,'brand_id'=>$brandId)))return $this->fail('Unable to update sprint.');
        $this->addActivity($context,$projectId,'sprint',$sprintId,'sprint_updated','Sprint details updated.',array());
        return $this->ok(array('sprint'=>$this->normalizeSprintRow($this->fetchOne('SELECT * FROM '.$this->tableName('sprints').' WHERE id=? AND brand_id=?',array($sprintId,$brandId)))),'Sprint updated.');
    }

    public function assignWorkItemToSprint(array $context, int $sprintId, int $workItemId): array
    {
        $brandId=$this->brandId($context);$sprint=$this->fetchOne('SELECT * FROM '.$this->tableName('sprints').' WHERE id=? AND brand_id=? LIMIT 1',array($sprintId,$brandId));if(empty($sprint))return $this->fail('Sprint not found.');
        $projectId=(int)$sprint['project_id'];$guard=$this->agileManageGuard($context,$projectId);if(empty($guard['success']))return $guard;if(!in_array((string)$sprint['status'],array('planned','active'),true))return $this->fail('Work can only be assigned to a planned or active sprint.');
        $item=$this->fetchOne('SELECT * FROM '.$this->tableName('work_items').' WHERE id=? AND brand_id=? AND project_id=? AND deleted_at IS NULL LIMIT 1',array($workItemId,$brandId,$projectId));if(empty($item))return $this->fail('Work item must belong to the sprint project.');
        if(!$this->isSprintEligibleWorkType((string)($item['work_type']??'')))return $this->fail('Epics and Sub-tasks are not assigned directly to Sprints.');
        if(empty($item['ready_for_sprint']))return $this->fail('Mark the work item Ready for Sprint before adding it to Sprint Planning.');
        if($this->isProjectTerminalWorkStatus($brandId,$projectId,(string)($item['status']??'')))return $this->fail('Terminal work cannot be added to a planned or active Sprint. Reopen it first if more work is required.');
        $current=$this->fetchOne("SELECT swi.*,sp.status AS sprint_status FROM ".$this->tableName('sprint_work_items')." swi INNER JOIN ".$this->tableName('sprints')." sp ON sp.id=swi.sprint_id AND sp.brand_id=swi.brand_id WHERE swi.brand_id=? AND swi.project_id=? AND swi.work_item_id=? AND swi.removed_at IS NULL AND sp.status IN ('planned','active') ORDER BY swi.id DESC LIMIT 1",array($brandId,$projectId,$workItemId));
        if(!empty($current)&&((int)$current['sprint_id']===$sprintId))return $this->ok(array(),'Work item is already in this sprint.');
        if(!empty($current)&&(string)($current['sprint_status']??'')==='active')return $this->fail('Remove the item from its active sprint before moving it to another sprint.');
        if(!empty($current))$this->updateRows($this->tableName('sprint_work_items'),array('removed_by_id'=>$this->safeInt($context['external_user_id']??0,0),'removed_at'=>$this->now()),array('id'=>(int)$current['id'],'brand_id'=>$brandId));
        $sort=(int)$this->scalar('SELECT COALESCE(MAX(sort_order),0)+10 FROM '.$this->tableName('sprint_work_items').' WHERE brand_id=? AND sprint_id=? AND removed_at IS NULL',array($brandId,$sprintId),10);
        $id=$this->insertRow($this->tableName('sprint_work_items'),array('brand_id'=>$brandId,'project_id'=>$projectId,'sprint_id'=>$sprintId,'work_item_id'=>$workItemId,'sort_order'=>$sort,'added_by_id'=>$this->safeInt($context['external_user_id']??0,0),'added_at'=>$this->now()));if($id<=0)return $this->fail('Unable to add work to sprint.');
        $this->addActivity($context,$projectId,'sprint',$sprintId,'sprint_work_added','Added '.(string)($item['item_code']??'work item').' to '.(string)$sprint['sprint_name'].'.',array('work_item_id'=>$workItemId));
        if((string)$sprint['status']==='active')$this->recordSprintSnapshot($brandId,$projectId,$sprintId);
        return $this->ok(array(),'Work item added to sprint.');
    }

    public function removeWorkItemFromSprint(array $context, int $sprintId, int $workItemId): array
    {
        $brandId=$this->brandId($context);$sprint=$this->fetchOne('SELECT * FROM '.$this->tableName('sprints').' WHERE id=? AND brand_id=? LIMIT 1',array($sprintId,$brandId));if(empty($sprint))return $this->fail('Sprint not found.');$projectId=(int)$sprint['project_id'];$guard=$this->agileManageGuard($context,$projectId);if(empty($guard['success']))return $guard;if((string)$sprint['status']==='completed')return $this->fail('Completed sprint scope is locked.');
        $map=$this->fetchOne('SELECT id FROM '.$this->tableName('sprint_work_items').' WHERE brand_id=? AND sprint_id=? AND work_item_id=? AND removed_at IS NULL ORDER BY id DESC LIMIT 1',array($brandId,$sprintId,$workItemId));if(empty($map))return $this->fail('Work item is not currently in this sprint.');
        $this->updateRows($this->tableName('sprint_work_items'),array('removed_by_id'=>$this->safeInt($context['external_user_id']??0,0),'removed_at'=>$this->now()),array('id'=>(int)$map['id'],'brand_id'=>$brandId));
        $this->addActivity($context,$projectId,'sprint',$sprintId,'sprint_work_removed','Work item removed from sprint and returned to backlog.',array('work_item_id'=>$workItemId));if((string)$sprint['status']==='active')$this->recordSprintSnapshot($brandId,$projectId,$sprintId);return $this->ok(array(),'Work item returned to backlog.');
    }

    public function startSprint(array $context, int $sprintId, array $input=array()): array
    {
        $brandId=$this->brandId($context);$sprint=$this->fetchOne('SELECT * FROM '.$this->tableName('sprints').' WHERE id=? AND brand_id=? LIMIT 1',array($sprintId,$brandId));if(empty($sprint))return $this->fail('Sprint not found.');$projectId=(int)$sprint['project_id'];$guard=$this->agileManageGuard($context,$projectId);if(empty($guard['success']))return $guard;if((string)$sprint['status']!=='planned')return $this->fail('Only a planned sprint can be started.');
        $other=(int)$this->scalar("SELECT COUNT(*) FROM ".$this->tableName('sprints')." WHERE brand_id=? AND project_id=? AND status='active'",array($brandId,$projectId),0);if($other>0)return $this->fail('Complete the current active sprint before starting another one.');
        $stats=$this->getSprintStats($brandId,$sprintId);if((int)$stats['item_count']<=0)return $this->fail('Add at least one backlog item before starting the sprint.');if((int)($stats['ready_count']??0)<(int)$stats['item_count'])return $this->fail('All Sprint items must be marked Ready for Sprint before the Sprint can start.');
        $start=$this->dateOrNull($input['start_date']??($sprint['start_date']??null))?:$this->today();$end=$this->dateOrNull($input['end_date']??($sprint['end_date']??null));if($end&&$end<$start)return $this->fail('Sprint end date cannot be before start date.');
        $this->updateRows($this->tableName('sprints'),array('status'=>'active','start_date'=>$start,'end_date'=>$end,'started_at'=>$this->now(),'planned_points_snapshot'=>(int)$stats['planned_points'],'updated_by_id'=>$this->safeInt($context['external_user_id']??0,0)),array('id'=>$sprintId,'brand_id'=>$brandId));
        $this->recordSprintSnapshot($brandId,$projectId,$sprintId);
        $this->addActivity($context,$projectId,'sprint',$sprintId,'sprint_started','Sprint started: '.(string)$sprint['sprint_name'].'.',array('planned_points'=>(int)$stats['planned_points']));
        $startedSprint=$this->normalizeSprintRow($this->fetchOne('SELECT * FROM '.$this->tableName('sprints').' WHERE id=? AND brand_id=? LIMIT 1',array($sprintId,$brandId)));
        try { (new ProjectManagementNotificationService())->notifySprintLifecycle($context,$startedSprint,'started'); } catch (\Throwable $ignore) {}
        return $this->ok(array('sprint'=>$startedSprint),'Sprint started.');
    }

    public function completeSprint(array $context, int $sprintId, array $input=array()): array
    {
        $brandId=$this->brandId($context);$sprint=$this->fetchOne('SELECT * FROM '.$this->tableName('sprints').' WHERE id=? AND brand_id=? LIMIT 1',array($sprintId,$brandId));if(empty($sprint))return $this->fail('Sprint not found.');$projectId=(int)$sprint['project_id'];$guard=$this->agileManageGuard($context,$projectId);if(empty($guard['success']))return $guard;if((string)$sprint['status']!=='active')return $this->fail('Only the active sprint can be completed.');
        $stats=$this->getSprintStats($brandId,$sprintId);$nextSprintId=$this->safeInt($input['next_sprint_id']??0,0);$nextSprint=array();if($nextSprintId>0){$nextSprint=$this->fetchOne("SELECT * FROM ".$this->tableName('sprints')." WHERE id=? AND brand_id=? AND project_id=? AND status='planned' LIMIT 1",array($nextSprintId,$brandId,$projectId));if(empty($nextSprint))return $this->fail('Carryover sprint must be a planned sprint in the same project.');}
        $openMaps=$this->fetchAll("SELECT swi.id,swi.work_item_id,w.status,w.story_points FROM ".$this->tableName('sprint_work_items')." swi INNER JOIN ".$this->tableName('work_items')." w ON w.id=swi.work_item_id AND w.brand_id=swi.brand_id WHERE swi.brand_id=? AND swi.sprint_id=? AND swi.removed_at IS NULL AND w.deleted_at IS NULL",array($brandId,$sprintId));
        foreach($openMaps as $map){if($this->isProjectTerminalWorkStatus($brandId,$projectId,(string)($map['status']??'')))continue;$this->updateRows($this->tableName('sprint_work_items'),array('removed_by_id'=>$this->safeInt($context['external_user_id']??0,0),'removed_at'=>$this->now()),array('id'=>(int)$map['id'],'brand_id'=>$brandId));if($nextSprintId>0){$sort=(int)$this->scalar('SELECT COALESCE(MAX(sort_order),0)+10 FROM '.$this->tableName('sprint_work_items').' WHERE brand_id=? AND sprint_id=? AND removed_at IS NULL',array($brandId,$nextSprintId),10);$this->insertRow($this->tableName('sprint_work_items'),array('brand_id'=>$brandId,'project_id'=>$projectId,'sprint_id'=>$nextSprintId,'work_item_id'=>(int)$map['work_item_id'],'carryover_from_sprint_id'=>$sprintId,'sort_order'=>$sort,'added_by_id'=>$this->safeInt($context['external_user_id']??0,0),'added_at'=>$this->now()));}}
        $planned=(int)($sprint['planned_points_snapshot']??0);
        if($planned<=0)$planned=(int)$stats['planned_points'];
        $completed=(int)$stats['completed_points'];
        $carry=0;
        foreach($openMaps as $map){
            if(!$this->isProjectTerminalWorkStatus($brandId,$projectId,(string)($map['status']??'')))$carry+=max(0,(int)($map['story_points']??0));
        }
        $this->updateRows($this->tableName('sprints'),array('status'=>'completed','completed_at'=>$this->now(),'planned_points_snapshot'=>$planned,'completed_points_snapshot'=>$completed,'carryover_points_snapshot'=>$carry,'completion_note'=>$this->nullIfEmpty($input['completion_note']??''),'updated_by_id'=>$this->safeInt($context['external_user_id']??0,0)),array('id'=>$sprintId,'brand_id'=>$brandId));
        $this->recordSprintSnapshot($brandId,$projectId,$sprintId);
        $this->addActivity($context,$projectId,'sprint',$sprintId,'sprint_completed','Sprint completed: '.(string)$sprint['sprint_name'].'.',array('planned_points'=>$planned,'completed_points'=>$completed,'carryover_points'=>$carry,'next_sprint_id'=>$nextSprintId));
        $completedSprint=$this->normalizeSprintRow($this->fetchOne('SELECT * FROM '.$this->tableName('sprints').' WHERE id=? AND brand_id=? LIMIT 1',array($sprintId,$brandId)));
        try { (new ProjectManagementNotificationService())->notifySprintLifecycle($context,$completedSprint,'completed'); } catch (\Throwable $ignore) {}
        return $this->ok(array('planned_points'=>$planned,'completed_points'=>$completed,'carryover_points'=>$carry,'sprint'=>$completedSprint),'Sprint completed.');
    }

    public function setBacklogReadiness(array $context, int $workItemId, array $input): array
    {
        $brandId=$this->brandId($context);
        $item=$this->fetchOne('SELECT id,project_id,work_type,item_code,title,status FROM '.$this->tableName('work_items').' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1',array($brandId,$workItemId));
        if(empty($item))return $this->fail('Work item not found.');
        $projectId=(int)$item['project_id'];$guard=$this->agileManageGuard($context,$projectId);if(empty($guard['success']))return $guard;
        if($this->isProjectTerminalWorkStatus($brandId,$projectId,(string)($item['status']??'')))return $this->fail('Terminal work cannot be marked Ready for Sprint. Reopen it first if more planning is required.');
        if(!$this->columnExists($this->tableName('work_items'),'ready_for_sprint'))return $this->fail('Backlog readiness field is not installed. Install the incremental PMS database patch for Agile backlog readiness.');
        if(!$this->isSprintEligibleWorkType((string)($item['work_type']??'')))return $this->fail('Epic and Sub-task readiness is not managed in the Product Backlog.');
        $ready=!empty($input['ready_for_sprint'])?1:0;
        $this->updateRows($this->tableName('work_items'),array('ready_for_sprint'=>$ready,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>$workItemId));
        $this->addActivity($context,$projectId,'work_item',$workItemId,'backlog_readiness_changed',(string)($item['item_code']??'Work item').' marked '.($ready?'Ready for Sprint':'Not Ready for Sprint').'.',array('ready_for_sprint'=>$ready));
        return $this->ok(array('work_item_id'=>$workItemId,'ready_for_sprint'=>$ready),'Backlog readiness updated.');
    }

    public function moveBacklogItem(array $context, int $workItemId, array $input): array
    {
        $brandId=$this->brandId($context);
        $item=$this->fetchOne('SELECT id,project_id,backlog_rank,item_code,status FROM '.$this->tableName('work_items').' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1',array($brandId,$workItemId));
        if(empty($item))return $this->fail('Work item not found.');
        $projectId=(int)$item['project_id'];$guard=$this->agileManageGuard($context,$projectId);if(empty($guard['success']))return $guard;
        if($this->isProjectTerminalWorkStatus($brandId,$projectId,(string)($item['status']??'')))return $this->fail('Terminal work cannot be reordered in the Product Backlog. Reopen it first if more planning is required.');
        $direction=strtolower($this->safeString($input['direction']??''));if(!in_array($direction,array('up','down'),true))return $this->fail('Backlog move direction must be up or down.');
        $rank=(int)($item['backlog_rank']??1000);$op=$direction==='up'?'<': '>';$order=$direction==='up'?'DESC':'ASC';
        $terminalKeys=$this->projectTerminalWorkStatusKeys($brandId,$projectId);$terminalPh=implode(',',array_fill(0,count($terminalKeys),'?'));
        $neighbor=$this->fetchOne("SELECT w.id,w.backlog_rank FROM ".$this->tableName('work_items')." w WHERE w.brand_id=? AND w.project_id=? AND w.deleted_at IS NULL AND LOWER(w.work_type) NOT IN ('epic','sub-task') AND LOWER(TRIM(w.status)) NOT IN (".$terminalPh.") AND w.backlog_rank ".$op." ? AND NOT EXISTS (SELECT 1 FROM ".$this->tableName('sprint_work_items')." swi INNER JOIN ".$this->tableName('sprints')." sp ON sp.id=swi.sprint_id AND sp.brand_id=swi.brand_id WHERE swi.brand_id=w.brand_id AND swi.project_id=w.project_id AND swi.work_item_id=w.id AND swi.removed_at IS NULL AND sp.status IN ('planned','active')) ORDER BY w.backlog_rank ".$order.",w.id ".$order." LIMIT 1",array_merge(array($brandId,$projectId),$terminalKeys,array($rank)));
        if(empty($neighbor))return $this->ok(array(),'Work item is already at the '.($direction==='up'?'top':'bottom').' of the backlog.');
        $otherRank=(int)($neighbor['backlog_rank']??$rank);if($otherRank===$rank){$otherRank=$direction==='up'?$rank-1:$rank+1;}
        $this->beginTransaction();
        try{
            $this->updateRows($this->tableName('work_items'),array('backlog_rank'=>$otherRank),array('brand_id'=>$brandId,'id'=>$workItemId));
            $this->updateRows($this->tableName('work_items'),array('backlog_rank'=>$rank),array('brand_id'=>$brandId,'id'=>(int)$neighbor['id']));
            $this->commit();
        }catch(\Throwable $e){$this->rollback();return $this->fail('Unable to reorder Product Backlog.');}
        return $this->ok(array(),'Product Backlog order updated.');
    }

    public function createRelease(array $context, int $projectId, array $input): array
    {
        $guard=$this->releaseManageGuard($context,$projectId);if(empty($guard['success']))return $guard;
        $brandId=$this->brandId($context);$name=$this->safeString($input['release_name']??($input['name']??''));if($name==='')return $this->fail('Release name is required.');
        $target=$this->dateOrNull($input['target_date']??null);$code=$this->generateReleaseCode($brandId,$projectId);
        $id=$this->insertRow($this->tableName('releases'),array(
            'brand_id'=>$brandId,'project_id'=>$projectId,'release_code'=>$code,'release_name'=>$name,
            'version_label'=>$this->nullIfEmpty($input['version_label']??''),'goal'=>$this->nullIfEmpty($input['goal']??''),'status'=>'planned','target_date'=>$target,
            'created_by_id'=>$this->safeInt($context['external_user_id']??0,0),'created_by_name'=>$this->safeString($context['display_name']??'ERP User'),'created_at'=>$this->now()
        ));
        if($id<=0)return $this->fail('Unable to create release.');
        $this->addActivity($context,$projectId,'release',$id,'release_created','Release created: '.$name,array('release_code'=>$code,'version_label'=>$input['version_label']??''));
        return $this->ok(array('release'=>$this->getReleaseById($brandId,$id)),'Release created.');
    }

    public function updateRelease(array $context, int $releaseId, array $input): array
    {
        $brandId=$this->brandId($context);$release=$this->fetchOne('SELECT * FROM '.$this->tableName('releases').' WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$releaseId));if(empty($release))return $this->fail('Release not found.');
        $projectId=(int)$release['project_id'];$guard=$this->releaseManageGuard($context,$projectId);if(empty($guard['success']))return $guard;
        if(in_array((string)$release['status'],array('released','cancelled'),true))return $this->fail('Released or cancelled release details are locked.');
        $data=array('updated_by_id'=>$this->safeInt($context['external_user_id']??0,0));
        if(array_key_exists('release_name',$input)||array_key_exists('name',$input)){$name=$this->safeString($input['release_name']??$input['name']);if($name==='')return $this->fail('Release name is required.');$data['release_name']=$name;}
        if(array_key_exists('version_label',$input))$data['version_label']=$this->nullIfEmpty($input['version_label']);
        if(array_key_exists('goal',$input))$data['goal']=$this->nullIfEmpty($input['goal']);
        if(array_key_exists('target_date',$input))$data['target_date']=$this->dateOrNull($input['target_date']);
        if(array_key_exists('release_notes',$input))$data['release_notes']=$this->nullIfEmpty($input['release_notes']);
        if(count($data)<=1)return $this->fail('No release changes supplied.');
        if(!$this->updateRows($this->tableName('releases'),$data,array('brand_id'=>$brandId,'id'=>$releaseId)))return $this->fail('Unable to update release.');
        $this->addActivity($context,$projectId,'release',$releaseId,'release_updated','Release details updated: '.(string)$release['release_name'].'.',array_keys($data));
        return $this->ok(array('release'=>$this->getReleaseById($brandId,$releaseId)),'Release updated.');
    }

    public function assignWorkItemToRelease(array $context, int $releaseId, int $workItemId): array
    {
        $brandId=$this->brandId($context);$release=$this->fetchOne('SELECT * FROM '.$this->tableName('releases').' WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$releaseId));if(empty($release))return $this->fail('Release not found.');
        $projectId=(int)$release['project_id'];$guard=$this->releaseManageGuard($context,$projectId);if(empty($guard['success']))return $guard;
        if(!in_array((string)$release['status'],array('planned','in_progress'),true))return $this->fail('Work can only be assigned to a Planned or In Progress release.');
        $item=$this->fetchOne('SELECT id,item_code,title,work_type,status FROM '.$this->tableName('work_items').' WHERE brand_id=? AND project_id=? AND id=? AND deleted_at IS NULL LIMIT 1',array($brandId,$projectId,$workItemId));if(empty($item))return $this->fail('Work item must belong to the release project.');
        if(in_array(strtolower(trim((string)$item['work_type'])),array('epic','sub-task','checklist item'),true))return $this->fail('Assign Stories, Bugs, Features, Tasks or Issues to a release; Epics and Sub-tasks are derived through their execution work.');
        if($this->isProjectTerminalWorkStatus($brandId,$projectId,(string)($item['status']??'')))return $this->fail('Completed or cancelled work cannot be newly assigned to a release.');
        $current=$this->fetchOne("SELECT rwi.*,r.status AS release_status,r.release_name FROM ".$this->tableName('release_work_items')." rwi INNER JOIN ".$this->tableName('releases')." r ON r.id=rwi.release_id AND r.brand_id=rwi.brand_id WHERE rwi.brand_id=? AND rwi.project_id=? AND rwi.work_item_id=? AND rwi.removed_at IS NULL AND r.status IN ('planned','in_progress','ready','released') ORDER BY CASE r.status WHEN 'planned' THEN 0 WHEN 'in_progress' THEN 1 WHEN 'ready' THEN 2 WHEN 'released' THEN 3 ELSE 4 END,rwi.id DESC LIMIT 1",array($brandId,$projectId,$workItemId));
        if(!empty($current)&&(int)$current['release_id']===$releaseId)return $this->ok(array(),'Work item is already assigned to this release.');
        if(!empty($current))return $this->fail('Work item is already targeted to release '.(string)($current['release_name']??'another release').'. Remove it there first.');
        $sort=(int)$this->scalar('SELECT COALESCE(MAX(sort_order),0)+10 FROM '.$this->tableName('release_work_items').' WHERE brand_id=? AND release_id=? AND removed_at IS NULL',array($brandId,$releaseId),10);
        $id=$this->insertRow($this->tableName('release_work_items'),array('brand_id'=>$brandId,'project_id'=>$projectId,'release_id'=>$releaseId,'work_item_id'=>$workItemId,'sort_order'=>$sort,'added_by_id'=>$this->safeInt($context['external_user_id']??0,0),'added_at'=>$this->now()));if($id<=0)return $this->fail('Unable to add work to release.');
        $this->addActivity($context,$projectId,'release',$releaseId,'release_work_added','Added '.(string)($item['item_code']??'work item').' to release '.(string)$release['release_name'].'.',array('work_item_id'=>$workItemId));
        return $this->ok(array(),'Work item added to release.');
    }

    public function removeWorkItemFromRelease(array $context, int $releaseId, int $workItemId): array
    {
        $brandId=$this->brandId($context);$release=$this->fetchOne('SELECT * FROM '.$this->tableName('releases').' WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$releaseId));if(empty($release))return $this->fail('Release not found.');
        $projectId=(int)$release['project_id'];$guard=$this->releaseManageGuard($context,$projectId);if(empty($guard['success']))return $guard;if(!in_array((string)$release['status'],array('planned','in_progress'),true))return $this->fail('Ready, Released or Cancelled release scope is locked.');
        $map=$this->fetchOne('SELECT id FROM '.$this->tableName('release_work_items').' WHERE brand_id=? AND release_id=? AND work_item_id=? AND removed_at IS NULL ORDER BY id DESC LIMIT 1',array($brandId,$releaseId,$workItemId));if(empty($map))return $this->fail('Work item is not in this release.');
        $this->updateRows($this->tableName('release_work_items'),array('removed_by_id'=>$this->safeInt($context['external_user_id']??0,0),'removed_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>(int)$map['id']));
        $this->addActivity($context,$projectId,'release',$releaseId,'release_work_removed','Work item removed from release '.(string)$release['release_name'].'.',array('work_item_id'=>$workItemId));
        return $this->ok(array(),'Work item removed from release.');
    }

    public function transitionRelease(array $context, int $releaseId, array $input): array
    {
        $brandId=$this->brandId($context);$release=$this->fetchOne('SELECT * FROM '.$this->tableName('releases').' WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$releaseId));if(empty($release))return $this->fail('Release not found.');
        $projectId=(int)$release['project_id'];$guard=$this->releaseManageGuard($context,$projectId);if(empty($guard['success']))return $guard;
        $from=(string)$release['status'];$to=$this->normalizeEnum($input['status']??'');$allowed=array('planned','in_progress','ready','released','cancelled');if(!in_array($to,$allowed,true))return $this->fail('Invalid release status.');if($to===$from)return $this->ok(array('release'=>$this->getReleaseById($brandId,$releaseId)),'Release status is unchanged.');
        $transitions=array('planned'=>array('in_progress','cancelled'),'in_progress'=>array('planned','ready','cancelled'),'ready'=>array('in_progress','released','cancelled'),'released'=>array(),'cancelled'=>array());
        if(!in_array($to,$transitions[$from]??array(),true))return $this->fail('Release cannot move from '.ucwords(str_replace('_',' ',$from)).' to '.ucwords(str_replace('_',' ',$to)).'.');
        $stats=$this->getReleaseStats($brandId,$releaseId);
        if(in_array($to,array('ready','released'),true)){
            if((int)$stats['item_count']<=0)return $this->fail('Add at least one work item before marking a release Ready or Released.');
            if((int)$stats['open_item_count']>0)return $this->fail('Resolve all release work before marking this release '.ucfirst($to).'.');
        }
        $data=array('status'=>$to,'updated_by_id'=>$this->safeInt($context['external_user_id']??0,0));
        if(array_key_exists('release_notes',$input))$data['release_notes']=$this->nullIfEmpty($input['release_notes']);
        if($to==='released'){
            $data['released_at']=$this->now();$data['planned_points_snapshot']=(int)$stats['planned_points'];$data['completed_points_snapshot']=(int)$stats['completed_points'];$data['item_count_snapshot']=(int)$stats['item_count'];$data['completed_item_count_snapshot']=(int)$stats['completed_item_count'];
        }
        $this->updateRows($this->tableName('releases'),$data,array('brand_id'=>$brandId,'id'=>$releaseId));
        $this->addActivity($context,$projectId,'release',$releaseId,'release_status_changed','Release '.(string)$release['release_name'].' moved from '.ucwords(str_replace('_',' ',$from)).' to '.ucwords(str_replace('_',' ',$to)).'.',array('from'=>$from,'to'=>$to,'completed_points'=>(int)$stats['completed_points']));
        $updatedRelease=$this->getReleaseById($brandId,$releaseId);
        try { (new ProjectManagementNotificationService())->notifyReleaseTransition($context,$updatedRelease,$from,$to); } catch (\Throwable $ignore) {}
        return $this->ok(array('release'=>$updatedRelease),'Release status updated.');
    }

    public function addDefinitionOfDoneItem(array $context, int $workItemId, array $input): array
    {
        $brandId=$this->brandId($context);$detail=$this->getWorkItemDetail($context,$workItemId);if(empty($detail['work_item']))return $this->fail('Work item not found.');$projectId=(int)$detail['work_item']['project_id'];
        $isAssigned=$this->isUserAssignedToWorkItem($context,$detail['work_item']);if(!$this->canProject($context,$projectId,'work_items.update_all')&&!($isAssigned&&$this->canProject($context,$projectId,'work_items.update_assigned')))return $this->fail('You do not have permission to update Definition of Done.');
        if($this->isCompletedWorkItem($detail['work_item']))return $this->fail('Terminal work is locked. Reopen the work item before changing Definition of Done.');
        $text=$this->safeString($input['item_text']??($input['text']??''));if($text==='')return $this->fail('Definition of Done item is required.');$sort=(int)$this->scalar('SELECT COALESCE(MAX(sort_order),0)+10 FROM '.$this->tableName('definition_of_done').' WHERE brand_id=? AND work_item_id=?',array($brandId,$workItemId),10);
        $id=$this->insertRow($this->tableName('definition_of_done'),array('brand_id'=>$brandId,'work_item_id'=>$workItemId,'item_text'=>$text,'is_done'=>0,'sort_order'=>$sort,'created_at'=>$this->now()));if($id<=0)return $this->fail('Unable to add Definition of Done item.');$this->addActivity($context,$projectId,'work_item',$workItemId,'dod_added','Definition of Done item added: '.$text,array('dod_id'=>$id));return $this->ok($this->getWorkItemDetail($context,$workItemId),'Definition of Done item added.');
    }

    public function toggleDefinitionOfDoneItem(array $context, int $itemId, array $input): array
    {
        $brandId=$this->brandId($context);$row=$this->fetchOne('SELECT * FROM '.$this->tableName('definition_of_done').' WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$itemId));if(empty($row))return $this->fail('Definition of Done item not found.');$detail=$this->getWorkItemDetail($context,(int)$row['work_item_id']);if(empty($detail['work_item']))return $this->fail('Work item not found.');$projectId=(int)$detail['work_item']['project_id'];
        $isAssigned=$this->isUserAssignedToWorkItem($context,$detail['work_item']);if(!$this->canProject($context,$projectId,'work_items.update_all')&&!($isAssigned&&$this->canProject($context,$projectId,'work_items.update_assigned')))return $this->fail('You do not have permission to update Definition of Done.');
        if($this->isCompletedWorkItem($detail['work_item']))return $this->fail('Terminal work is locked. Reopen the work item before changing Definition of Done.');
        $done=array_key_exists('is_done',$input)?($this->safeInt($input['is_done'],0)>0?1:0):((int)($row['is_done']??0)?0:1);$this->updateRows($this->tableName('definition_of_done'),array('is_done'=>$done,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>$itemId));$this->addActivity($context,$projectId,'work_item',(int)$row['work_item_id'],'dod_toggled','Definition of Done item marked '.($done?'done':'open').'.',array('dod_id'=>$itemId,'is_done'=>$done));return $this->ok($this->getWorkItemDetail($context,(int)$row['work_item_id']),'Definition of Done updated.');
    }

    public function getPeopleDirectory(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        if (!$this->tableExists($this->tableName('people'))) {
            $fallback = array();
            foreach ($this->getPeopleOptions($context) as $person) {
                $fallback[] = array(
                    'id' => 0,
                    'people_id' => 0,
                    'factor_user_id' => (int) ($person['user_id'] ?? 0),
                    'erp_user_id' => (int) ($person['user_id'] ?? 0),
                    'hrms_employee_id' => 0,
                    'employee_code' => '',
                    'display_name' => (string) ($person['display_name'] ?? 'ERP User'),
                    'work_email' => (string) ($person['email'] ?? ''),
                    'department_name' => '',
                    'designation_name' => '',
                    'efactor_email' => (string) ($person['email'] ?? ''),
                    'efactor_mobile' => '',
                    'source' => 'erp_fallback',
                    'status' => 'active',
                    'can_login' => 1,
                );
            }
            return $fallback;
        }

        $limit = $this->safeLimit($filters['limit'] ?? 120, 120, 300);
        $where = array('brand_id = ?', "status <> 'archived'");
        $params = array($brandId);

        $query = $this->safeString($filters['q'] ?? ($filters['search'] ?? ''));
        if ($query !== '') {
            $like = '%' . $query . '%';
            $where[] = '(display_name LIKE ? OR employee_code LIKE ? OR work_email LIKE ? OR efactor_email LIKE ? OR department_name LIKE ? OR designation_name LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $source = $this->safeString($filters['source'] ?? '');
        if ($source !== '') {
            $where[] = 'source = ?';
            $params[] = $source;
        }

        $status = $this->safeString($filters['status'] ?? '');
        if ($status !== '') {
            $where[] = 'status = ?';
            $params[] = $status;
        }

        $rows = $this->fetchAll(
            'SELECT * FROM ' . $this->tableName('people') . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY status = \'active\' DESC, display_name ASC LIMIT ' . $limit,
            $params
        );

        $people = array();
        foreach ($rows as $row) {
            $people[] = $this->normalizePersonRow($row);
        }

        return $people;
    }

    public function verifyEfactorPerson(array $context, array $input): array
    {
        if (!$this->hasContextPermission($context, array('project_management.people.manage', '*'))) {
            return $this->fail('People management permission is required.');
        }
        $brandId = $this->brandId($context);
        $actorUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $prepared = $this->preparePmsEfactorPersonPayload($brandId, $input, $actorUserId, false);
        if (empty($prepared['success'])) {
            return $prepared;
        }

        return $this->ok(array(
            'factor_user' => $prepared['factor_user'],
            'erp_user_id' => (int) ($prepared['erp_user_id'] ?? 0),
            'suggested_person' => $prepared['person_payload'],
        ), 'eFactor user verified for PMS access.');
    }

    public function createPerson(array $context, array $input): array
    {
        if (!$this->hasContextPermission($context, array('project_management.people.manage', '*'))) {
            return $this->fail('People management permission is required.');
        }
        if (!$this->tableExists($this->tableName('people'))) {
            return $this->fail('PMS people schema is incomplete. Install the incremental PMS database patch for People.');
        }

        $brandId = $this->brandId($context);
        $actorUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $prepared = $this->preparePmsEfactorPersonPayload($brandId, $input, $actorUserId, true);
        if (empty($prepared['success'])) {
            return $prepared;
        }

        $payload = $prepared['person_payload'];
        $factorUserId = (int) ($payload['factor_user_id'] ?? 0);
        $erpUserId = (int) ($payload['erp_user_id'] ?? 0);

        $duplicate = array();
        if ($factorUserId > 0) {
            $duplicate = $this->fetchOne('SELECT id, display_name FROM ' . $this->tableName('people') . ' WHERE brand_id = ? AND factor_user_id = ? LIMIT 1', array($brandId, $factorUserId));
        }
        if (empty($duplicate) && $erpUserId > 0) {
            $duplicate = $this->fetchOne('SELECT id, display_name FROM ' . $this->tableName('people') . ' WHERE brand_id = ? AND erp_user_id = ? LIMIT 1', array($brandId, $erpUserId));
        }
        if (!empty($duplicate)) {
            return $this->fail('This eFactor / ERP user is already added to PMS directory as ' . (string) ($duplicate['display_name'] ?? 'an employee') . '.');
        }

        $personId = $this->insertRow($this->tableName('people'), $payload);

        if ($personId <= 0) {
            return $this->fail('Unable to create PMS employee/user. Check duplicate employee code, eFactor ID, or ERP user.');
        }

        return $this->ok(array('person_id' => $personId, 'people' => $this->getPeopleDirectory($context, array('limit' => 200))), 'Employee/user added to PMS directory and PMS access enabled.');
    }

    public function syncPeopleDirectory(array $context): array
    {
        if (!$this->hasContextPermission($context, array('project_management.people.manage', '*'))) {
            return $this->fail('People management permission is required.');
        }
        if (!$this->tableExists($this->tableName('people'))) {
            return $this->fail('PMS people schema is incomplete. Install the incremental PMS database patch for People.');
        }

        $brandId = $this->brandId($context);
        $stats = array('erp_imported' => 0, 'updated' => 0, 'skipped' => 0, 'messages' => array());

        $erpRows = $this->readErpPeopleRows($brandId);
        foreach ($erpRows as $row) {
            $result = $this->upsertPersonFromSource($brandId, $row);
            $stats[$result === 'inserted' ? 'erp_imported' : ($result === 'updated' ? 'updated' : 'skipped')]++;
        }
        if (empty($erpRows)) {
            $stats['messages'][] = 'No ERP/eFactor users with active PMS brand access were available for sync.';
        }

        return $this->ok(array('stats' => $stats, 'people' => $this->getPeopleDirectory($context, array('limit' => 200))), 'PMS people directory synced from ERP/eFactor users.');
    }

    public function getPersonProfile(array $context, int $personId): array
    {
        if (!$this->hasContextPermission($context, array('project_management.people.view', 'project_management.people.manage', '*'))) {
            return $this->fail('People directory permission is required.');
        }
        if ($personId <= 0 || !$this->tableExists($this->tableName('people'))) {
            return $this->fail('PMS person not found.');
        }

        $brandId = $this->brandId($context);
        $person = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('people') . ' WHERE brand_id=? AND id=? AND status<>\'archived\' LIMIT 1',
            array($brandId, $personId)
        );
        if (empty($person)) {
            return $this->fail('PMS person not found.');
        }

        $erpUserId = $this->safeInt($person['erp_user_id'] ?? 0, 0);
        if ($erpUserId <= 0) {
            return $this->fail('This PMS person is not linked to a shared ERP user profile.');
        }

        try {
            $bundle = (new ERPProfileModel())->getProfileBundle($erpUserId, $brandId);
        } catch (\Throwable $e) {
            log_message('error', 'PMS managed profile load failed: ' . $e->getMessage());
            return $this->fail('Unable to load the shared ERP user profile.');
        }
        if (empty($bundle['user'])) {
            return $this->fail('Shared ERP user profile was not found.');
        }

        return $this->ok(array(
            'person' => $this->normalizePersonRow($person),
            'user' => $bundle['user'],
            'profile_source' => 'erp_shared_master',
        ), 'Shared ERP profile loaded.');
    }

    public function updatePersonProfile(array $context, int $personId, array $input): array
    {
        if (!$this->hasContextPermission($context, array('project_management.people.manage', '*'))) {
            return $this->fail('People management permission is required.');
        }
        if ($personId <= 0 || !$this->tableExists($this->tableName('people'))) {
            return $this->fail('PMS person not found.');
        }

        $brandId = $this->brandId($context);
        $person = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('people') . ' WHERE brand_id=? AND id=? AND status<>\'archived\' LIMIT 1',
            array($brandId, $personId)
        );
        if (empty($person)) {
            return $this->fail('PMS person not found.');
        }
        $erpUserId = $this->safeInt($person['erp_user_id'] ?? 0, 0);
        if ($erpUserId <= 0) {
            return $this->fail('This PMS person is not linked to a shared ERP user profile.');
        }

        try {
            $result = (new ERPProfileModel())->updateMyProfile($erpUserId, $input);
        } catch (\Throwable $e) {
            log_message('error', 'PMS managed profile save failed: ' . $e->getMessage());
            return $this->fail('Unable to update the shared ERP user profile.');
        }
        if (empty($result['success'])) {
            return $this->fail((string) ($result['message'] ?? 'Unable to update the shared ERP user profile.'));
        }

        $user = is_array($result['data']['user'] ?? null) ? $result['data']['user'] : array();
        $profileMeta = array(
            'department_name' => $this->safeString($input['department_name'] ?? ($person['department_name'] ?? '')),
            'designation_name' => $this->safeString($input['designation_name'] ?? ($person['designation_name'] ?? '')),
        );
        $this->syncErpUserProfileShadow($brandId, $erpUserId, $user, $profileMeta);

        $freshPerson = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('people') . ' WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $personId)
        );
        return $this->ok(array(
            'person' => $this->normalizePersonRow($freshPerson),
            'user' => $user,
        ), 'Shared ERP profile and PMS identity data updated.');
    }

    public function syncCurrentUserProfileShadow(array $context, array $user): void
    {
        $erpUserId = $this->safeInt($context['erp_user_id'] ?? ($context['external_user_id'] ?? 0), 0);
        if ($erpUserId <= 0 || empty($user)) {
            return;
        }
        $this->syncErpUserProfileShadow($this->brandId($context), $erpUserId, $user, array());
    }

    public function getTeamDirectoryUsers(array $context): array
    {
        $brandId = $this->brandId($context);
        $rows = $this->readErpPeopleRows($brandId);
        $users = array();
        $seen = array();
        foreach ($rows as $row) {
            $userId = $this->safeInt($row['erp_user_id'] ?? 0, 0);
            if ($userId <= 0 || isset($seen[$userId])) {
                continue;
            }
            // A user may have more than one branch-access row. Teams are brand scoped,
            // so expose each ERP identity only once in the selector.
            $seen[$userId] = true;
            $users[] = array(
                'user_id' => $userId,
                'display_name' => $this->safeString($row['display_name'] ?? ('User #' . $userId)),
                'email' => $this->safeString($row['work_email'] ?? ''),
                'branch_id' => $this->safeInt($row['branch_id'] ?? 0, 0),
                'status' => $this->safeString($row['status'] ?? 'active') ?: 'active',
            );
        }
        return $users;
    }

    private function getTeamOperationalWorkStatsMap(array $context, array $teamIds): array
    {
        $teamIds = array_values(array_unique(array_filter(array_map('intval', $teamIds), static function ($id) {
            return $id > 0;
        })));
        $stats = array();
        foreach ($teamIds as $teamId) {
            $stats[$teamId] = array(
                'open_work_count' => 0,
                'overdue_work_count' => 0,
                'blocked_work_count' => 0,
                'due_soon_work_count' => 0,
                'member_workload' => array(),
                'status_counts' => array(),
            );
        }
        if (empty($teamIds) || !$this->tableExists($this->tableName('work_items')) || !$this->columnExists($this->tableName('work_items'), 'assigned_team_id')) {
            return $stats;
        }

        $brandId = $this->brandId($context);
        $projectIds = $this->getReadableProjectIds($context);
        if (empty($projectIds)) {
            return $stats;
        }
        $terminal = $this->projectAwareWorkStatusPredicate('w.project_id', 'w.status', $brandId, $projectIds, true);
        $teamPh = implode(',', array_fill(0, count($teamIds), '?'));
        $projectPh = implode(',', array_fill(0, count($projectIds), '?'));
        $params = array_merge(array($brandId), $teamIds, $projectIds, $terminal['params']);
        $rows = $this->fetchAll(
            'SELECT w.assigned_team_id, w.owner_user_id, w.status, w.due_date, w.blocked_reason ' .
            'FROM ' . $this->tableName('work_items') . ' w ' .
            'WHERE w.brand_id=? AND w.assigned_team_id IN (' . $teamPh . ') AND w.project_id IN (' . $projectPh . ') ' .
            'AND w.deleted_at IS NULL AND NOT (' . $terminal['sql'] . ')',
            $params
        );
        $today = date('Y-m-d');
        $soon = date('Y-m-d', strtotime('+7 days'));
        foreach ($rows as $row) {
            $teamId = (int) ($row['assigned_team_id'] ?? 0);
            if (!isset($stats[$teamId])) {
                continue;
            }
            $status = trim((string) ($row['status'] ?? ''));
            $statusKey = strtolower($status !== '' ? $status : 'Unspecified');
            $stats[$teamId]['open_work_count']++;
            if (!isset($stats[$teamId]['status_counts'][$statusKey])) {
                $stats[$teamId]['status_counts'][$statusKey] = array('label' => $status !== '' ? $status : 'Unspecified', 'count' => 0);
            }
            $stats[$teamId]['status_counts'][$statusKey]['count']++;

            $dueDate = trim((string) ($row['due_date'] ?? ''));
            if ($dueDate !== '' && $dueDate < $today) {
                $stats[$teamId]['overdue_work_count']++;
            } elseif ($dueDate !== '' && $dueDate >= $today && $dueDate <= $soon) {
                $stats[$teamId]['due_soon_work_count']++;
            }
            $normalizedStatus = strtolower($status);
            $blocked = strpos($normalizedStatus, 'blocked') !== false
                || strpos($normalizedStatus, 'rework') !== false
                || strpos($normalizedStatus, 'exception') !== false
                || trim((string) ($row['blocked_reason'] ?? '')) !== '';
            if ($blocked) {
                $stats[$teamId]['blocked_work_count']++;
            }

            $ownerUserId = (int) ($row['owner_user_id'] ?? 0);
            if ($ownerUserId > 0) {
                if (!isset($stats[$teamId]['member_workload'][$ownerUserId])) {
                    $stats[$teamId]['member_workload'][$ownerUserId] = array('open_work_count' => 0, 'overdue_work_count' => 0, 'blocked_work_count' => 0);
                }
                $stats[$teamId]['member_workload'][$ownerUserId]['open_work_count']++;
                if ($dueDate !== '' && $dueDate < $today) {
                    $stats[$teamId]['member_workload'][$ownerUserId]['overdue_work_count']++;
                }
                if ($blocked) {
                    $stats[$teamId]['member_workload'][$ownerUserId]['blocked_work_count']++;
                }
            }
        }
        foreach ($stats as &$teamStats) {
            $teamStats['status_counts'] = array_values($teamStats['status_counts']);
            usort($teamStats['status_counts'], static function ($a, $b) {
                return ((int) ($b['count'] ?? 0)) <=> ((int) ($a['count'] ?? 0));
            });
        }
        unset($teamStats);
        return $stats;
    }

    private function normalizeCapacityWeekStart(string $value = ''): string
    {
        $timestamp = $value !== '' ? strtotime($value) : time();
        if ($timestamp === false) {
            $timestamp = time();
        }
        $dayNumber = (int) date('N', $timestamp);
        $monday = strtotime('-' . max(0, $dayNumber - 1) . ' days', $timestamp);
        return date('Y-m-d', $monday ?: $timestamp);
    }

    private function estimateTextMinutes(string $estimate): int
    {
        $estimate = strtolower(trim($estimate));
        if ($estimate === '' || strpos($estimate, 'pt') !== false || strpos($estimate, 'story') !== false) {
            return 0;
        }
        $total = 0.0;
        if (preg_match_all('/([0-9]+(?:\.[0-9]+)?)\s*(weeks?|w|days?|d|hours?|hrs?|hr|h|minutes?|mins?|min|m)\b/i', $estimate, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $value = (float) ($match[1] ?? 0);
                $unit = strtolower((string) ($match[2] ?? ''));
                if ($value <= 0) {
                    continue;
                }
                if ($unit === 'w' || strpos($unit, 'week') === 0) {
                    $total += $value * 2400;
                } elseif ($unit === 'd' || strpos($unit, 'day') === 0) {
                    $total += $value * 480;
                } elseif ($unit === 'h' || $unit === 'hr' || $unit === 'hrs' || strpos($unit, 'hour') === 0) {
                    $total += $value * 60;
                } else {
                    $total += $value;
                }
            }
        }
        return max(0, (int) round($total));
    }

    private function capacityStatus(float $utilization): array
    {
        if ($utilization > 100.0) {
            return array('key' => 'overloaded', 'label' => 'Overloaded');
        }
        if ($utilization >= 86.0) {
            return array('key' => 'high', 'label' => 'High');
        }
        if ($utilization >= 61.0) {
            return array('key' => 'balanced', 'label' => 'Balanced');
        }
        return array('key' => 'available', 'label' => 'Available');
    }

    private function workItemMinutesForWeek(array $row, string $weekStart, string $weekEnd, int $estimateMinutes): array
    {
        $result = array('allocated_minutes' => 0, 'is_unscheduled' => 0, 'is_carryover' => 0);
        if ($estimateMinutes <= 0) {
            return $result;
        }
        $startDate = trim((string) ($row['start_date'] ?? ''));
        $dueDate = trim((string) ($row['due_date'] ?? ''));

        if ($dueDate !== '' && $dueDate < $weekStart) {
            $result['allocated_minutes'] = $estimateMinutes;
            $result['is_carryover'] = 1;
            return $result;
        }

        if ($startDate === '' && $dueDate === '') {
            $result['is_unscheduled'] = 1;
            return $result;
        }

        if ($startDate === '' && $dueDate !== '') {
            if ($dueDate >= $weekStart && $dueDate <= $weekEnd) {
                $result['allocated_minutes'] = $estimateMinutes;
            }
            return $result;
        }

        if ($startDate !== '' && $dueDate === '') {
            $result['is_unscheduled'] = 1;
            return $result;
        }

        if ($startDate > $weekEnd || $dueDate < $weekStart) {
            return $result;
        }

        $startTs = strtotime($startDate);
        $dueTs = strtotime($dueDate);
        if ($startTs === false || $dueTs === false) {
            $result['is_unscheduled'] = 1;
            return $result;
        }
        if ($dueTs < $startTs) {
            $dueTs = $startTs;
        }
        $startMonday = strtotime('monday this week', $startTs);
        if ((int) date('N', $startTs) === 1) {
            $startMonday = $startTs;
        }
        $dueMonday = strtotime('monday this week', $dueTs);
        if ((int) date('N', $dueTs) === 1) {
            $dueMonday = $dueTs;
        }
        $weekCount = max(1, (int) floor((($dueMonday ?: $dueTs) - ($startMonday ?: $startTs)) / 604800) + 1);
        $result['allocated_minutes'] = max(1, (int) round($estimateMinutes / $weekCount));
        return $result;
    }

    public function getTeamCapacity(array $context, int $teamId, string $week = ''): array
    {
        $brandId = $this->brandId($context);
        $weekStart = $this->normalizeCapacityWeekStart($week);
        $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));
        $capacityTableAvailable = $this->tableExists($this->tableName('resource_capacity_weeks'));

        $team = $this->fetchOne(
            'SELECT id, team_name, status FROM ' . $this->tableName('teams') . ' WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $teamId)
        );
        if (empty($team)) {
            return array();
        }

        $members = $this->getTeamMembers($context, $teamId);
        $memberMap = array();
        $memberUserIds = array();
        foreach ($members as $member) {
            $userId = (int) ($member['user_id'] ?? 0);
            if ($userId <= 0) {
                continue;
            }
            $memberUserIds[] = $userId;
            $memberMap[$userId] = array(
                'team_member_id' => (int) ($member['id'] ?? 0),
                'user_id' => $userId,
                'display_name' => (string) ($member['display_name'] ?? ('User #' . $userId)),
                'email' => (string) ($member['email'] ?? ''),
                'team_member_role' => (string) ($member['team_member_role'] ?? 'member'),
                'capacity_minutes' => null,
                'capacity_is_set' => 0,
                'allocated_minutes' => 0,
                'available_minutes' => 0,
                'utilization_percent' => 0.0,
                'capacity_status' => 'unset',
                'capacity_status_label' => 'Not set',
                'scheduled_work_count' => 0,
                'unscheduled_work_count' => 0,
                'unestimated_work_count' => 0,
                'carryover_work_count' => 0,
                'overdue_work_count' => 0,
                'blocked_work_count' => 0,
                'project_allocations' => array(),
            );
        }

        if ($capacityTableAvailable && !empty($memberUserIds)) {
            $ph = implode(',', array_fill(0, count($memberUserIds), '?'));
            $capacityRows = $this->fetchAll(
                'SELECT user_id, capacity_minutes FROM ' . $this->tableName('resource_capacity_weeks') .
                " WHERE brand_id=? AND week_start_date=? AND status='active' AND user_id IN (" . $ph . ')',
                array_merge(array($brandId, $weekStart), $memberUserIds)
            );
            foreach ($capacityRows as $capacityRow) {
                $userId = (int) ($capacityRow['user_id'] ?? 0);
                if (isset($memberMap[$userId])) {
                    $memberMap[$userId]['capacity_minutes'] = max(0, (int) ($capacityRow['capacity_minutes'] ?? 0));
                    $memberMap[$userId]['capacity_is_set'] = 1;
                }
            }
        }

        $projectDistribution = array();
        $projectIds = $this->getReadableProjectIds($context);
        if (!empty($memberMap) && !empty($projectIds) && $this->tableExists($this->tableName('work_items')) && $this->columnExists($this->tableName('work_items'), 'assigned_team_id')) {
            $terminal = $this->projectAwareWorkStatusPredicate('w.project_id', 'w.status', $brandId, $projectIds, true);
            $projectPh = implode(',', array_fill(0, count($projectIds), '?'));
            $rows = $this->fetchAll(
                'SELECT w.id, w.project_id, w.owner_user_id, w.title, w.item_code, w.estimate_text, w.logged_minutes, w.start_date, w.due_date, w.status, w.blocked_reason, ' .
                'p.project_code, p.title AS project_title ' .
                'FROM ' . $this->tableName('work_items') . ' w ' .
                'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id=w.project_id AND p.brand_id=w.brand_id AND p.deleted_at IS NULL ' .
                'WHERE w.brand_id=? AND w.assigned_team_id=? AND w.project_id IN (' . $projectPh . ') AND w.deleted_at IS NULL AND NOT (' . $terminal['sql'] . ')',
                array_merge(array($brandId, $teamId), $projectIds, $terminal['params'])
            );
            $today = date('Y-m-d');
            foreach ($rows as $row) {
                $userId = (int) ($row['owner_user_id'] ?? 0);
                if ($userId <= 0 || !isset($memberMap[$userId])) {
                    continue;
                }
                $estimateMinutes = $this->estimateTextMinutes((string) ($row['estimate_text'] ?? ''));
                if ($estimateMinutes <= 0) {
                    $memberMap[$userId]['unestimated_work_count']++;
                    continue;
                }
                $allocation = $this->workItemMinutesForWeek($row, $weekStart, $weekEnd, $estimateMinutes);
                if (!empty($allocation['is_unscheduled'])) {
                    $memberMap[$userId]['unscheduled_work_count']++;
                    continue;
                }
                $allocatedMinutes = max(0, (int) ($allocation['allocated_minutes'] ?? 0));
                if ($allocatedMinutes <= 0) {
                    continue;
                }
                $memberMap[$userId]['scheduled_work_count']++;
                $memberMap[$userId]['allocated_minutes'] += $allocatedMinutes;
                if (!empty($allocation['is_carryover'])) {
                    $memberMap[$userId]['carryover_work_count']++;
                }
                $dueDate = trim((string) ($row['due_date'] ?? ''));
                if ($dueDate !== '' && $dueDate < $today) {
                    $memberMap[$userId]['overdue_work_count']++;
                }
                $status = strtolower(trim((string) ($row['status'] ?? '')));
                if (strpos($status, 'blocked') !== false || strpos($status, 'rework') !== false || strpos($status, 'exception') !== false || trim((string) ($row['blocked_reason'] ?? '')) !== '') {
                    $memberMap[$userId]['blocked_work_count']++;
                }
                $projectId = (int) ($row['project_id'] ?? 0);
                if ($projectId > 0) {
                    if (!isset($memberMap[$userId]['project_allocations'][$projectId])) {
                        $memberMap[$userId]['project_allocations'][$projectId] = 0;
                    }
                    $memberMap[$userId]['project_allocations'][$projectId] += $allocatedMinutes;
                    if (!isset($projectDistribution[$projectId])) {
                        $projectDistribution[$projectId] = array(
                            'project_id' => $projectId,
                            'project_code' => (string) ($row['project_code'] ?? ''),
                            'project_title' => (string) ($row['project_title'] ?? 'Project'),
                            'allocated_minutes' => 0,
                            'work_item_count' => 0,
                        );
                    }
                    $projectDistribution[$projectId]['allocated_minutes'] += $allocatedMinutes;
                    $projectDistribution[$projectId]['work_item_count']++;
                }
            }
        }

        $totalCapacity = 0;
        $totalAllocated = 0;
        $overloadedMembers = 0;
        $highMembers = 0;
        $availableMembers = 0;
        $unscheduledCount = 0;
        $unestimatedCount = 0;
        $unsetMembers = 0;
        foreach ($memberMap as &$member) {
            $capacityIsSet = !empty($member['capacity_is_set']) && $member['capacity_minutes'] !== null;
            $capacityMinutes = $capacityIsSet ? max(0, (int) $member['capacity_minutes']) : 0;
            $allocatedMinutes = max(0, (int) ($member['allocated_minutes'] ?? 0));
            if (!$capacityIsSet) {
                $utilization = 0.0;
                $member['capacity_status'] = 'unset';
                $member['capacity_status_label'] = 'Not set';
                $member['available_minutes'] = 0;
                $unsetMembers++;
            } else {
                $utilization = $capacityMinutes > 0 ? round(($allocatedMinutes / $capacityMinutes) * 100, 1) : ($allocatedMinutes > 0 ? 999.0 : 0.0);
                $status = $this->capacityStatus($utilization);
                $member['capacity_status'] = (string) ($status['key'] ?? 'available');
                $member['capacity_status_label'] = (string) ($status['label'] ?? 'Available');
                $member['available_minutes'] = max(0, $capacityMinutes - $allocatedMinutes);
            }
            $member['capacity_minutes'] = $capacityIsSet ? $capacityMinutes : null;
            $member['utilization_percent'] = $utilization;
            $member['capacity_hours'] = $capacityIsSet ? round($capacityMinutes / 60, 1) : null;
            $member['allocated_hours'] = round($allocatedMinutes / 60, 1);
            $member['available_hours'] = $capacityIsSet ? round($member['available_minutes'] / 60, 1) : null;
            $member['project_allocations'] = array_values(array_map(static function ($projectId, $minutes) {
                return array('project_id' => (int) $projectId, 'allocated_minutes' => (int) $minutes, 'allocated_hours' => round(((int) $minutes) / 60, 1));
            }, array_keys($member['project_allocations']), array_values($member['project_allocations'])));
            if ($capacityIsSet) {
                $totalCapacity += $capacityMinutes;
            }
            $totalAllocated += $allocatedMinutes;
            $unscheduledCount += (int) ($member['unscheduled_work_count'] ?? 0);
            $unestimatedCount += (int) ($member['unestimated_work_count'] ?? 0);
            if ($member['capacity_status'] === 'overloaded') {
                $overloadedMembers++;
            } elseif ($member['capacity_status'] === 'high') {
                $highMembers++;
            } elseif ($member['capacity_status'] === 'available') {
                $availableMembers++;
            }
        }
        unset($member);

        // Zero capacity with positive allocation is overloaded (same signal as members).
        $teamUtilization = $totalCapacity > 0
            ? round(($totalAllocated / $totalCapacity) * 100, 1)
            : ($totalAllocated > 0 ? 999.0 : 0.0);
        $projectDistribution = array_values($projectDistribution);
        usort($projectDistribution, static function ($a, $b) {
            return ((int) ($b['allocated_minutes'] ?? 0)) <=> ((int) ($a['allocated_minutes'] ?? 0));
        });
        foreach ($projectDistribution as &$project) {
            $project['allocated_hours'] = round(((int) ($project['allocated_minutes'] ?? 0)) / 60, 1);
            $project['allocation_percent'] = $totalAllocated > 0 ? round((((int) ($project['allocated_minutes'] ?? 0)) / $totalAllocated) * 100, 1) : 0.0;
        }
        unset($project);

        return array(
            'week_start' => $weekStart,
            'week_end' => $weekEnd,
            'default_capacity_minutes' => null,
            'persistence_available' => $capacityTableAvailable ? 1 : 0,
            'members' => array_values($memberMap),
            'summary' => array(
                'member_count' => count($memberMap),
                'capacity_unset_members' => $unsetMembers,
                'total_capacity_minutes' => $totalCapacity,
                'total_capacity_hours' => round($totalCapacity / 60, 1),
                'allocated_minutes' => $totalAllocated,
                'allocated_hours' => round($totalAllocated / 60, 1),
                'available_minutes' => max(0, $totalCapacity - $totalAllocated),
                'available_hours' => round(max(0, $totalCapacity - $totalAllocated) / 60, 1),
                'utilization_percent' => $teamUtilization,
                'overloaded_members' => $overloadedMembers,
                'high_members' => $highMembers,
                'available_members' => $availableMembers,
                'unscheduled_work_count' => $unscheduledCount,
                'unestimated_work_count' => $unestimatedCount,
            ),
            'project_distribution' => $projectDistribution,
            'can_manage' => ($capacityTableAvailable && $this->canModule($context, 'project_management.teams.manage')) ? 1 : 0,
        );
    }

    public function updateTeamMemberCapacity(array $context, int $teamId, int $userId, array $input): array
    {
        if (!$this->canModule($context, 'project_management.teams.manage')) {
            return $this->fail('You do not have permission to manage Team capacity.');
        }
        $brandId = $this->brandId($context);
        if (!$this->tableExists($this->tableName('resource_capacity_weeks'))) {
            return $this->fail('Capacity planning database patch is not installed yet.');
        }
        $member = $this->fetchOne(
            'SELECT tm.id, tm.display_name, t.team_name FROM ' . $this->tableName('team_members') . ' tm ' .
            'INNER JOIN ' . $this->tableName('teams') . ' t ON t.id=tm.team_id AND t.brand_id=tm.brand_id ' .
            "WHERE tm.brand_id=? AND tm.team_id=? AND tm.user_id=? AND tm.status='active' LIMIT 1",
            array($brandId, $teamId, $userId)
        );
        if (empty($member)) {
            return $this->fail('Active Team member not found.');
        }
        $weekStart = $this->normalizeCapacityWeekStart($this->safeString($input['week_start'] ?? ($input['week'] ?? '')));
        $hoursRaw = $input['capacity_hours'] ?? null;
        if ($hoursRaw === null || $hoursRaw === '' || !is_numeric($hoursRaw)) {
            return $this->fail('Weekly capacity hours are required.');
        }
        $hours = (float) $hoursRaw;
        if ($hours < 0 || $hours > 168) {
            return $this->fail('Weekly capacity must be between 0 and 168 hours.');
        }
        $minutes = (int) round($hours * 60);
        $actor = $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null;
        $now = $this->now();
        $sql = 'INSERT INTO ' . $this->tableName('resource_capacity_weeks') .
            ' (brand_id,user_id,week_start_date,capacity_minutes,status,created_by_id,updated_by_id,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?) ' .
            'ON DUPLICATE KEY UPDATE capacity_minutes=VALUES(capacity_minutes), status=VALUES(status), updated_by_id=VALUES(updated_by_id), updated_at=VALUES(updated_at)';
        if (!$this->executeStatement($sql, array($brandId, $userId, $weekStart, $minutes, 'active', $actor, $actor, $now, $now))) {
            return $this->fail('Unable to update weekly capacity.');
        }
        $this->addActivity(
            $context,
            0,
            'team',
            $teamId,
            'team_capacity_updated',
            (string) ($member['display_name'] ?? 'Team member') . ' weekly capacity set to ' . rtrim(rtrim(number_format($hours, 1, '.', ''), '0'), '.') . 'h for week of ' . $weekStart . '.',
            array('user_id' => $userId, 'week_start' => $weekStart, 'capacity_minutes' => $minutes)
        );
        return $this->ok($this->getTeamCapacity($context, $teamId, $weekStart), 'Weekly capacity updated.');
    }

    private function getTeamOpenWorkItems(array $context, int $teamId, int $limit = 80): array
    {
        if ($teamId <= 0 || !$this->tableExists($this->tableName('work_items')) || !$this->columnExists($this->tableName('work_items'), 'assigned_team_id')) {
            return array();
        }
        $brandId = $this->brandId($context);
        $projectIds = $this->getReadableProjectIds($context);
        if (empty($projectIds)) {
            return array();
        }
        $terminal = $this->projectAwareWorkStatusPredicate('w.project_id', 'w.status', $brandId, $projectIds, true);
        $projectPh = implode(',', array_fill(0, count($projectIds), '?'));
        $limit = max(1, min(200, $limit));
        $rows = $this->fetchAll(
            'SELECT w.id, w.project_id, w.item_code, w.title, w.work_type, w.status, w.priority, w.owner_user_id, w.owner_name, w.due_date, w.blocked_reason, ' .
            'p.project_code, p.title AS project_title ' .
            'FROM ' . $this->tableName('work_items') . ' w ' .
            'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id=w.project_id AND p.brand_id=w.brand_id AND p.deleted_at IS NULL ' .
            'WHERE w.brand_id=? AND w.assigned_team_id=? AND w.project_id IN (' . $projectPh . ') AND w.deleted_at IS NULL AND NOT (' . $terminal['sql'] . ') ' .
            'ORDER BY CASE WHEN w.due_date IS NOT NULL AND w.due_date < CURDATE() THEN 0 ELSE 1 END, w.due_date IS NULL, w.due_date ASC, w.updated_at DESC, w.id DESC LIMIT ' . $limit,
            array_merge(array($brandId, $teamId), $projectIds, $terminal['params'])
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['project_id'] = (int) ($row['project_id'] ?? 0);
            $row['owner_user_id'] = (int) ($row['owner_user_id'] ?? 0);
            $status = strtolower(trim((string) ($row['status'] ?? '')));
            $row['is_blocked'] = strpos($status, 'blocked') !== false || strpos($status, 'rework') !== false || strpos($status, 'exception') !== false || trim((string) ($row['blocked_reason'] ?? '')) !== '' ? 1 : 0;
            $due = trim((string) ($row['due_date'] ?? ''));
            $today = date('Y-m-d');
            $soon = date('Y-m-d', strtotime('+7 days'));
            $row['is_overdue'] = $due !== '' && $due < $today ? 1 : 0;
            $row['is_due_soon'] = $due !== '' && $due >= $today && $due <= $soon ? 1 : 0;
        }
        unset($row);
        return $rows;
    }

    private function getTeamRecentActivity(array $context, int $teamId, int $limit = 12): array
    {
        if ($teamId <= 0 || !$this->tableExists($this->tableName('activity_logs'))) {
            return array();
        }
        $limit = max(1, min(100, $limit));
        $rows = $this->fetchAll(
            'SELECT id, object_type, object_id, action_key, message, actor_user_id, actor_name, created_at FROM ' . $this->tableName('activity_logs') .
            " WHERE brand_id=? AND object_type='team' AND object_id=? ORDER BY id DESC LIMIT " . $limit,
            array($this->brandId($context), $teamId)
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['object_id'] = (int) ($row['object_id'] ?? 0);
            $row['actor_user_id'] = (int) ($row['actor_user_id'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    private function getTeamUpcomingMilestones(array $context, int $teamId, int $limit = 6): array
    {
        if ($teamId <= 0 || !$this->tableExists($this->tableName('milestones')) || !$this->tableExists($this->tableName('project_teams'))) {
            return array();
        }
        $brandId = $this->brandId($context);
        $projectIds = $this->getReadableProjectIds($context);
        if (empty($projectIds)) {
            return array();
        }
        $projectPh = implode(',', array_fill(0, count($projectIds), '?'));
        $limit = max(1, min(30, $limit));
        $rows = $this->fetchAll(
            'SELECT m.id, m.project_id, m.title, m.status, m.health, m.due_date, m.progress, p.project_code, p.title AS project_title ' .
            'FROM ' . $this->tableName('milestones') . ' m ' .
            'INNER JOIN ' . $this->tableName('project_teams') . " pt ON pt.brand_id=m.brand_id AND pt.project_id=m.project_id AND pt.team_id=? AND pt.status='active' " .
            'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id=m.project_id AND p.brand_id=m.brand_id AND p.deleted_at IS NULL ' .
            'WHERE m.brand_id=? AND m.project_id IN (' . $projectPh . ") AND (m.completed_at IS NULL) AND LOWER(COALESCE(m.status,'')) NOT IN ('completed','cancelled') " .
            'ORDER BY m.due_date IS NULL, m.due_date ASC, m.id ASC LIMIT ' . $limit,
            array_merge(array($teamId, $brandId), $projectIds)
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['project_id'] = (int) ($row['project_id'] ?? 0);
            $row['progress'] = (int) ($row['progress'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    public function getTeams(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        if (!$this->tableExists($this->tableName('teams')) || !$this->tableExists($this->tableName('team_members')) || !$this->tableExists($this->tableName('project_teams'))) {
            return array();
        }

        $where = array('t.brand_id = ?');
        $params = array($brandId);
        $status = strtolower($this->safeString($filters['status'] ?? ''));
        if ($status !== '') {
            $where[] = 'LOWER(t.status) = ?';
            $params[] = $status;
        } elseif (empty($filters['include_archived'])) {
            $where[] = "LOWER(t.status) <> 'archived'";
        }
        $query = $this->safeString($filters['q'] ?? ($filters['search'] ?? ''));
        if ($query !== '') {
            $like = '%' . $query . '%';
            $where[] = '(t.team_name LIKE ? OR t.team_code LIKE ? OR t.description LIKE ? OR t.lead_name LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $rows = $this->fetchAll(
            'SELECT t.*, ' .
            '(SELECT COUNT(*) FROM ' . $this->tableName('team_members') . " tm WHERE tm.brand_id=t.brand_id AND tm.team_id=t.id AND tm.status='active') AS member_count " .
            'FROM ' . $this->tableName('teams') . ' t WHERE ' . implode(' AND ', $where) . " ORDER BY CASE WHEN t.status='active' THEN 0 WHEN t.status='inactive' THEN 1 ELSE 2 END, t.team_name ASC",
            $params
        );
        if (empty($rows)) {
            return array();
        }

        $teamIds = array_values(array_filter(array_map(static function ($row) {
            return (int) ($row['id'] ?? 0);
        }, $rows)));
        $projectIdsByTeam = array();
        $memberPreviewByTeam = array();
        foreach ($teamIds as $teamId) {
            $projectIdsByTeam[$teamId] = array();
            $memberPreviewByTeam[$teamId] = array();
        }

        $readableProjects = $this->getReadableProjectIds($context);
        if (!empty($teamIds) && !empty($readableProjects)) {
            $teamPh = implode(',', array_fill(0, count($teamIds), '?'));
            $projectPh = implode(',', array_fill(0, count($readableProjects), '?'));
            $links = $this->fetchAll(
                'SELECT pt.team_id, pt.project_id FROM ' . $this->tableName('project_teams') . ' pt ' .
                'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id=pt.project_id AND p.brand_id=pt.brand_id AND p.deleted_at IS NULL ' .
                "WHERE pt.brand_id=? AND pt.team_id IN (" . $teamPh . ") AND pt.project_id IN (" . $projectPh . ") AND pt.status='active'",
                array_merge(array($brandId), $teamIds, $readableProjects)
            );
            foreach ($links as $link) {
                $teamId = (int) ($link['team_id'] ?? 0);
                $projectId = (int) ($link['project_id'] ?? 0);
                if (isset($projectIdsByTeam[$teamId]) && $projectId > 0) {
                    $projectIdsByTeam[$teamId][] = $projectId;
                }
            }
        }

        if (!empty($teamIds)) {
            $teamPh = implode(',', array_fill(0, count($teamIds), '?'));
            $memberRows = $this->fetchAll(
                'SELECT team_id, user_id, display_name, team_member_role FROM ' . $this->tableName('team_members') .
                " WHERE brand_id=? AND team_id IN (" . $teamPh . ") AND status='active' ORDER BY CASE WHEN team_member_role='lead' THEN 0 ELSE 1 END, display_name ASC",
                array_merge(array($brandId), $teamIds)
            );
            foreach ($memberRows as $member) {
                $teamId = (int) ($member['team_id'] ?? 0);
                if (!isset($memberPreviewByTeam[$teamId]) || count($memberPreviewByTeam[$teamId]) >= 5) {
                    continue;
                }
                $memberPreviewByTeam[$teamId][] = array(
                    'user_id' => (int) ($member['user_id'] ?? 0),
                    'display_name' => (string) ($member['display_name'] ?? 'ERP User'),
                    'team_member_role' => (string) ($member['team_member_role'] ?? 'member'),
                );
            }
        }

        $workStats = $this->getTeamOperationalWorkStatsMap($context, $teamIds);
        foreach ($rows as &$row) {
            $teamId = (int) ($row['id'] ?? 0);
            $row['id'] = $teamId;
            $row['brand_id'] = (int) ($row['brand_id'] ?? 0);
            $row['lead_user_id'] = (int) ($row['lead_user_id'] ?? 0);
            $row['member_count'] = (int) ($row['member_count'] ?? 0);
            $row['project_ids'] = array_values(array_unique($projectIdsByTeam[$teamId] ?? array()));
            $row['project_count'] = count($row['project_ids']);
            $row['member_preview'] = $memberPreviewByTeam[$teamId] ?? array();
            $row['open_work_count'] = (int) ($workStats[$teamId]['open_work_count'] ?? 0);
            $row['overdue_work_count'] = (int) ($workStats[$teamId]['overdue_work_count'] ?? 0);
            $row['blocked_work_count'] = (int) ($workStats[$teamId]['blocked_work_count'] ?? 0);
            $row['due_soon_work_count'] = (int) ($workStats[$teamId]['due_soon_work_count'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    public function getTeamDetail(array $context, int $teamId): array
    {
        $brandId = $this->brandId($context);
        if ($teamId <= 0 || !$this->tableExists($this->tableName('teams'))) {
            return array();
        }
        $team = $this->fetchOne('SELECT * FROM ' . $this->tableName('teams') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $teamId));
        if (empty($team)) {
            return array();
        }
        $team['id'] = (int) ($team['id'] ?? 0);
        $team['lead_user_id'] = (int) ($team['lead_user_id'] ?? 0);
        $members = $this->getTeamMembers($context, $teamId);
        $projects = $this->getTeamProjects($context, $teamId);
        $workStatsMap = $this->getTeamOperationalWorkStatsMap($context, array($teamId));
        $workStats = $workStatsMap[$teamId] ?? array(
            'open_work_count' => 0,
            'overdue_work_count' => 0,
            'blocked_work_count' => 0,
            'due_soon_work_count' => 0,
            'member_workload' => array(),
            'status_counts' => array(),
        );
        $memberWorkload = is_array($workStats['member_workload'] ?? null) ? $workStats['member_workload'] : array();
        foreach ($members as &$member) {
            $userId = (int) ($member['user_id'] ?? 0);
            $load = $memberWorkload[$userId] ?? array();
            $member['open_work_count'] = (int) ($load['open_work_count'] ?? 0);
            $member['overdue_work_count'] = (int) ($load['overdue_work_count'] ?? 0);
            $member['blocked_work_count'] = (int) ($load['blocked_work_count'] ?? 0);
        }
        unset($member);
        unset($workStats['member_workload']);

        $capacity = $this->getTeamCapacity($context, $teamId);
        $capacityByUser = array();
        foreach (($capacity['members'] ?? array()) as $capacityMember) {
            $capacityUserId = (int) ($capacityMember['user_id'] ?? 0);
            if ($capacityUserId > 0) {
                $capacityByUser[$capacityUserId] = $capacityMember;
            }
        }
        foreach ($members as &$member) {
            $capacityUserId = (int) ($member['user_id'] ?? 0);
            if ($capacityUserId > 0 && isset($capacityByUser[$capacityUserId])) {
                foreach (array(
                    'capacity_minutes','capacity_hours','allocated_minutes','allocated_hours','available_minutes','available_hours',
                    'utilization_percent','capacity_status','capacity_status_label','scheduled_work_count','unscheduled_work_count',
                    'unestimated_work_count','carryover_work_count'
                ) as $capacityKey) {
                    if (array_key_exists($capacityKey, $capacityByUser[$capacityUserId])) {
                        $member[$capacityKey] = $capacityByUser[$capacityUserId][$capacityKey];
                    }
                }
            }
        }
        unset($member);

        return array(
            'team' => $team,
            'members' => $members,
            'projects' => $projects,
            'work_stats' => $workStats,
            'work_items' => $this->getTeamOpenWorkItems($context, $teamId, 100),
            'upcoming_milestones' => $this->getTeamUpcomingMilestones($context, $teamId, 6),
            'activity' => $this->getTeamRecentActivity($context, $teamId, 50),
            'capacity' => $capacity,
            'can_manage' => $this->canModule($context, 'project_management.teams.manage') ? 1 : 0,
            'can_assign_projects' => ($this->canModule($context, 'project_management.teams.assign') || $this->canModule($context, 'project_management.teams.manage')) ? 1 : 0,
        );
    }

    public function createTeam(array $context, array $input): array
    {
        if (!$this->canModule($context, 'project_management.teams.manage')) {
            return $this->fail('You do not have permission to manage PMS teams.');
        }
        if (!$this->tableExists($this->tableName('teams'))) {
            return $this->fail('PMS Teams schema is incomplete. Install the incremental PMS database patch for Teams.');
        }
        $brandId = $this->brandId($context);
        $name = $this->safeString($input['team_name'] ?? ($input['name'] ?? ''));
        if ($name === '') {
            return $this->fail('Team name is required.');
        }
        if ((function_exists('mb_strlen') ? mb_strlen($name) : strlen($name)) > 160) {
            return $this->fail('Team name cannot exceed 160 characters.');
        }
        $code = strtoupper($this->safeString($input['team_code'] ?? ($input['code'] ?? '')));
        $code = preg_replace('/[^A-Z0-9_-]+/', '-', $code);
        $code = trim((string) $code, '-_');
        if ($code === '') {
            $base = strtoupper((string) preg_replace('/[^A-Z0-9]+/i', '-', $name));
            $base = trim($base, '-');
            $base = substr($base !== '' ? $base : 'TEAM', 0, 24);
            $code = $base;
            $n = 2;
            while ((int) $this->scalar('SELECT COUNT(*) FROM ' . $this->tableName('teams') . ' WHERE brand_id=? AND team_code=?', array($brandId, $code), 0) > 0) {
                $code = substr($base, 0, 20) . '-' . $n;
                $n++;
            }
        } elseif ((int) $this->scalar('SELECT COUNT(*) FROM ' . $this->tableName('teams') . ' WHERE brand_id=? AND team_code=?', array($brandId, $code), 0) > 0) {
            return $this->fail('Team code is already in use.');
        }

        $lead = $this->resolveTeamDirectoryUser($context, $this->safeInt($input['lead_user_id'] ?? 0, 0), false);
        if (empty($lead['success'])) {
            return $lead;
        }
        $leadData = is_array($lead['data'] ?? null) ? $lead['data'] : array();
        $now = $this->now();
        $this->beginTransaction();
        try {
            $teamId = $this->insertRow($this->tableName('teams'), array(
                'brand_id' => $brandId,
                'team_code' => $code,
                'team_name' => $name,
                'description' => $this->nullIfEmpty($input['description'] ?? ''),
                'lead_user_id' => !empty($leadData['user_id']) ? (int) $leadData['user_id'] : null,
                'lead_name' => $this->nullIfEmpty($leadData['display_name'] ?? ''),
                'status' => 'active',
                'created_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null,
                'updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($teamId <= 0) {
                throw new \RuntimeException('Unable to create team.');
            }
            if (!empty($leadData['user_id'])) {
                $memberId = $this->upsertTeamMemberRecord($context, $teamId, $leadData, 'lead');
                if ($memberId <= 0) {
                    throw new \RuntimeException('Unable to add the Team Lead as a team member.');
                }
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            return $this->fail($e->getMessage() !== '' ? $e->getMessage() : 'Unable to create team.');
        }
        $this->addActivity($context, 0, 'team', $teamId, 'team_created', 'Team created: ' . $name, array('team_code' => $code));
        return $this->ok($this->getTeamDetail($context, $teamId), 'Team created.');
    }

    public function updateTeam(array $context, int $teamId, array $input): array
    {
        if (!$this->canModule($context, 'project_management.teams.manage')) {
            return $this->fail('You do not have permission to manage PMS teams.');
        }
        $brandId = $this->brandId($context);
        $team = $this->fetchOne('SELECT * FROM ' . $this->tableName('teams') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $teamId));
        if (empty($team)) {
            return $this->fail('Team not found.');
        }
        if (strtolower((string) ($team['status'] ?? 'active')) === 'archived') {
            return $this->fail('Archived teams cannot be edited.');
        }
        $data = array('updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null, 'updated_at' => $this->now());
        if (array_key_exists('team_name', $input) || array_key_exists('name', $input)) {
            $name = $this->safeString($input['team_name'] ?? ($input['name'] ?? ''));
            if ($name === '') return $this->fail('Team name is required.');
            if ((function_exists('mb_strlen') ? mb_strlen($name) : strlen($name)) > 160) {
                return $this->fail('Team name cannot exceed 160 characters.');
            }
            $data['team_name'] = $name;
        }
        if (array_key_exists('description', $input)) {
            $data['description'] = $this->nullIfEmpty($input['description']);
        }
        if (array_key_exists('status', $input)) {
            $status = strtolower($this->safeString($input['status']));
            if (!in_array($status, array('active', 'inactive'), true)) return $this->fail('Team status must be active or inactive.');
            $data['status'] = $status;
        }
        if (array_key_exists('lead_user_id', $input)) {
            $lead = $this->resolveTeamDirectoryUser($context, $this->safeInt($input['lead_user_id'] ?? 0, 0), false);
            if (empty($lead['success'])) return $lead;
            $leadData = is_array($lead['data'] ?? null) ? $lead['data'] : array();
            $data['lead_user_id'] = !empty($leadData['user_id']) ? (int) $leadData['user_id'] : null;
            $data['lead_name'] = $this->nullIfEmpty($leadData['display_name'] ?? '');
            if (!empty($leadData['user_id'])) {
                $this->upsertTeamMemberRecord($context, $teamId, $leadData, 'lead');
            }
            $oldLead = (int) ($team['lead_user_id'] ?? 0);
            if ($oldLead > 0 && $oldLead !== (int) ($leadData['user_id'] ?? 0)) {
                $oldMember = $this->fetchOne('SELECT id FROM ' . $this->tableName('team_members') . " WHERE brand_id=? AND team_id=? AND user_id=? AND status='active' LIMIT 1", array($brandId, $teamId, $oldLead));
                if (!empty($oldMember['id'])) {
                    $this->updateRows($this->tableName('team_members'), array('team_member_role' => 'member', 'updated_at' => $this->now()), array('id' => (int) $oldMember['id'], 'brand_id' => $brandId));
                }
            }
        }
        if (!$this->updateRows($this->tableName('teams'), $data, array('brand_id' => $brandId, 'id' => $teamId))) {
            return $this->fail('Unable to update team.');
        }
        $this->addActivity($context, 0, 'team', $teamId, 'team_updated', 'Team updated: ' . (string) ($data['team_name'] ?? $team['team_name']), array());
        return $this->ok($this->getTeamDetail($context, $teamId), 'Team updated.');
    }

    public function archiveTeam(array $context, int $teamId): array
    {
        if (!$this->canModule($context, 'project_management.teams.manage')) {
            return $this->fail('You do not have permission to manage PMS teams.');
        }
        $brandId = $this->brandId($context);
        $team = $this->fetchOne('SELECT * FROM ' . $this->tableName('teams') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $teamId));
        if (empty($team)) return $this->fail('Team not found.');

        $projectLinks = $this->fetchAll(
            'SELECT project_id FROM ' . $this->tableName('project_teams') . " WHERE brand_id=? AND team_id=? AND status='active'",
            array($brandId, $teamId)
        );
        $openWork = 0;
        foreach ($projectLinks as $projectLink) {
            $openWork += $this->countOpenWorkItemsForTeam($brandId, (int) ($projectLink['project_id'] ?? 0), $teamId);
        }
        if ($openWork > 0) {
            return $this->fail(
                'Reassign or clear this Team from ' . $openWork . ' active work item(s) before archiving it.',
                array('open_work_items' => $openWork)
            );
        }

        $actor = $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null;
        $now = $this->now();
        $this->beginTransaction();
        try {
            $this->updateRows(
                $this->tableName('teams'),
                array('status' => 'archived', 'updated_by_id' => $actor, 'updated_at' => $now),
                array('brand_id' => $brandId, 'id' => $teamId)
            );
            $this->executeStatement(
                'UPDATE ' . $this->tableName('project_teams') . " SET status='removed', removed_by_id=?, removed_at=?, updated_at=? WHERE brand_id=? AND team_id=? AND status='active'",
                array($actor, $now, $now, $brandId, $teamId)
            );
            if ($this->tableExists($this->tableName('project_team_members'))) {
                $this->executeStatement(
                    'UPDATE ' . $this->tableName('project_team_members') . " SET status='removed', removed_by_id=?, removed_at=?, updated_at=? WHERE brand_id=? AND team_id=? AND status='active'",
                    array($actor, $now, $now, $brandId, $teamId)
                );
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            return $this->fail('Unable to archive Team.');
        }
        $this->addActivity($context, 0, 'team', $teamId, 'team_archived', 'Team archived: ' . (string) ($team['team_name'] ?? 'Team'), array());
        $this->syncTeamChannelMembership($context, $teamId);
        return $this->ok(array('team_id' => $teamId), 'Team archived. Historical project/member records were preserved.');
    }

    public function getTeamMembers(array $context, int $teamId): array
    {
        $brandId = $this->brandId($context);
        if (!$this->tableExists($this->tableName('team_members'))) return array();
        $rows = $this->fetchAll('SELECT * FROM ' . $this->tableName('team_members') . " WHERE brand_id=? AND team_id=? AND status='active' ORDER BY CASE WHEN team_member_role='lead' THEN 0 ELSE 1 END, display_name ASC", array($brandId, $teamId));
        $fresh = array();
        foreach ($this->getTeamDirectoryUsers($context) as $user) $fresh[(int) $user['user_id']] = $user;
        foreach ($rows as &$row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['team_id'] = (int) ($row['team_id'] ?? 0);
            $row['user_id'] = (int) ($row['user_id'] ?? 0);
            if (isset($fresh[$row['user_id']])) {
                $row['display_name'] = $fresh[$row['user_id']]['display_name'];
                $row['email'] = $fresh[$row['user_id']]['email'];
            }
        }
        unset($row);
        return $rows;
    }

    public function addTeamMember(array $context, int $teamId, array $input): array
    {
        if (!$this->canModule($context, 'project_management.teams.manage')) {
            return $this->fail('You do not have permission to manage PMS teams.');
        }
        $brandId = $this->brandId($context);
        $team = $this->fetchOne('SELECT * FROM ' . $this->tableName('teams') . " WHERE brand_id=? AND id=? AND status<>'archived' LIMIT 1", array($brandId, $teamId));
        if (empty($team)) return $this->fail('Team not found or archived.');
        $userId = $this->safeInt($input['user_id'] ?? 0, 0);
        $resolved = $this->resolveTeamDirectoryUser($context, $userId, true);
        if (empty($resolved['success'])) return $resolved;
        $user = is_array($resolved['data'] ?? null) ? $resolved['data'] : array();
        $memberId = $this->upsertTeamMemberRecord($context, $teamId, $user, 'member');
        if ($memberId <= 0) return $this->fail('Unable to add team member.');
        $this->addActivity($context, 0, 'team', $teamId, 'team_member_added', (string) ($user['display_name'] ?? 'User') . ' added to ' . (string) ($team['team_name'] ?? 'team') . '.', array('user_id' => $userId));
        return $this->ok($this->getTeamDetail($context, $teamId), 'Team member added.');
    }

    public function removeTeamMember(array $context, int $memberId): array
    {
        if (!$this->canModule($context, 'project_management.teams.manage')) {
            return $this->fail('You do not have permission to manage PMS teams.');
        }
        $brandId = $this->brandId($context);
        $member = $this->fetchOne('SELECT tm.*, t.team_name, t.lead_user_id FROM ' . $this->tableName('team_members') . ' tm INNER JOIN ' . $this->tableName('teams') . ' t ON t.id=tm.team_id AND t.brand_id=tm.brand_id WHERE tm.brand_id=? AND tm.id=? LIMIT 1', array($brandId, $memberId));
        if (empty($member)) return $this->fail('Team member not found.');
        if ((int) ($member['lead_user_id'] ?? 0) > 0 && (int) ($member['lead_user_id'] ?? 0) === (int) ($member['user_id'] ?? 0)) {
            return $this->fail('Change the Team Lead before removing this member.');
        }

        $teamId = (int) ($member['team_id'] ?? 0);
        $userId = (int) ($member['user_id'] ?? 0);
        $assignmentBlock = $this->teamMemberRemovalWorkBlock($brandId, $teamId, $userId);
        if (!empty($assignmentBlock['blocked'])) {
            return $this->fail((string) ($assignmentBlock['message'] ?? 'Reassign active Team work before removing this member.'), $assignmentBlock);
        }

        $actor = $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null;
        $now = $this->now();
        $this->beginTransaction();
        try {
            if (!$this->updateRows(
                $this->tableName('team_members'),
                array('status' => 'removed', 'removed_by_id' => $actor, 'removed_at' => $now, 'updated_at' => $now),
                array('brand_id' => $brandId, 'id' => $memberId)
            )) {
                throw new \RuntimeException('Unable to remove Team member.');
            }
            if ($this->tableExists($this->tableName('project_team_members'))) {
                $this->executeStatement(
                    'UPDATE ' . $this->tableName('project_team_members') . " SET status='removed', removed_by_id=?, removed_at=?, updated_at=? WHERE brand_id=? AND team_id=? AND user_id=? AND status='active'",
                    array($actor, $now, $now, $brandId, $teamId, $userId)
                );
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS Team member removal failed: ' . $e->getMessage());
            return $this->fail('Unable to remove Team member.');
        }
        $this->addActivity($context, 0, 'team', $teamId, 'team_member_removed', (string) ($member['display_name'] ?? 'User') . ' removed from ' . (string) ($member['team_name'] ?? 'team') . '.', array('user_id' => $userId));
        $this->syncTeamChannelMembership($context, $teamId);
        return $this->ok($this->getTeamDetail($context, $teamId), 'Team member removed. Project membership and historical work were preserved.');
    }

    public function getTeamProjects(array $context, int $teamId): array
    {
        $brandId = $this->brandId($context);
        if (!$this->tableExists($this->tableName('project_teams'))) return array();
        $readable = $this->getReadableProjectIds($context);
        if (empty($readable)) return array();
        $ph = implode(',', array_fill(0, count($readable), '?'));
        $params = array_merge(array($brandId, $teamId), $readable);
        $rows = $this->fetchAll(
            'SELECT pt.id AS project_team_id, pt.project_id, pt.default_project_role_id, pt.allocation_percent, pt.status, pt.added_at, ' .
            'p.project_code, p.title AS project_title, p.status AS project_status, p.health AS project_health, p.priority AS project_priority, ' .
            'p.due_date AS project_due_date, p.progress AS project_progress, p.owner_name AS project_owner_name, r.role_name AS default_project_role_name ' .
            'FROM ' . $this->tableName('project_teams') . ' pt ' .
            'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id=pt.project_id AND p.brand_id=pt.brand_id AND p.deleted_at IS NULL ' .
            'LEFT JOIN ' . $this->tableName('project_roles') . ' r ON r.id=pt.default_project_role_id AND r.brand_id=pt.brand_id ' .
            'WHERE pt.brand_id=? AND pt.team_id=? AND pt.status=\'active\' AND pt.project_id IN (' . $ph . ') ORDER BY p.title ASC',
            $params
        );
        foreach ($rows as &$row) {
            $row['project_team_id'] = (int) ($row['project_team_id'] ?? 0);
            $row['project_id'] = (int) ($row['project_id'] ?? 0);
            $row['default_project_role_id'] = (int) ($row['default_project_role_id'] ?? 0);
            $row['allocation_percent'] = (int) ($row['allocation_percent'] ?? 100);
            $selected = $this->getProjectTeamSelectedMembers($context, (int) $row['project_id'], $teamId);
            $row['selected_members'] = $selected;
            $row['selected_member_count'] = count($selected);
            $row['selected_member_user_ids'] = array_values(array_map(function ($member) {
                return (int) ($member['user_id'] ?? 0);
            }, $selected));
        }
        unset($row);
        return $rows;
    }

    public function getProjectTeams(array $context, int $projectId): array
    {
        if ($projectId <= 0 || !$this->canProject($context, $projectId, 'members.view')) return array();
        $brandId = $this->brandId($context);
        $rows = $this->fetchAll(
            'SELECT pt.id AS project_team_id, pt.default_project_role_id, pt.allocation_percent, pt.status AS project_team_status, ' .
            'r.role_name AS default_project_role_name, t.*, ' .
            '(SELECT COUNT(*) FROM ' . $this->tableName('team_members') . " tm WHERE tm.brand_id=t.brand_id AND tm.team_id=t.id AND tm.status='active') AS member_count " .
            'FROM ' . $this->tableName('project_teams') . ' pt ' .
            'INNER JOIN ' . $this->tableName('teams') . " t ON t.id=pt.team_id AND t.brand_id=pt.brand_id " .
            'LEFT JOIN ' . $this->tableName('project_roles') . ' r ON r.id=pt.default_project_role_id AND r.brand_id=pt.brand_id ' .
            "WHERE pt.brand_id=? AND pt.project_id=? AND pt.status='active' AND t.status<>'archived' ORDER BY t.team_name ASC",
            array($brandId, $projectId)
        );
        foreach ($rows as &$row) {
            $row['project_team_id'] = (int) ($row['project_team_id'] ?? 0);
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['member_count'] = (int) ($row['member_count'] ?? 0);
            $row['lead_user_id'] = (int) ($row['lead_user_id'] ?? 0);
            $row['default_project_role_id'] = (int) ($row['default_project_role_id'] ?? 0);
            $row['allocation_percent'] = (int) ($row['allocation_percent'] ?? 100);
            $selected = $this->getProjectTeamSelectedMembers($context, $projectId, (int) $row['id']);
            $row['selected_members'] = $selected;
            $row['selected_member_count'] = count($selected);
            $row['selected_member_user_ids'] = array_values(array_map(function ($member) {
                return (int) ($member['user_id'] ?? 0);
            }, $selected));
        }
        unset($row);
        return $rows;
    }

    public function assignTeamToProject(array $context, int $teamId, array $input): array
    {
        if (!$this->canModule($context, 'project_management.teams.assign') && !$this->canModule($context, 'project_management.teams.manage')) {
            return $this->fail('You do not have permission to assign PMS teams to projects.');
        }
        $brandId = $this->brandId($context);
        $projectId = $this->safeInt($input['project_id'] ?? 0, 0);
        if ($projectId <= 0) return $this->fail('Select a project.');
        if (!$this->canProject($context, $projectId, 'members.manage')) return $this->fail('You do not have permission to manage members for this project.');
        if (!$this->tableExists($this->tableName('project_team_members'))) {
            return $this->fail('Team assignment schema is incomplete. Install the incremental PMS database patch for Teams.');
        }

        $team = $this->fetchOne('SELECT * FROM ' . $this->tableName('teams') . " WHERE brand_id=? AND id=? AND status='active' LIMIT 1", array($brandId, $teamId));
        if (empty($team)) return $this->fail('Only active teams can be assigned to projects.');
        $project = $this->fetchOne('SELECT id,title FROM ' . $this->tableName('projects') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1', array($brandId, $projectId));
        if (empty($project)) return $this->fail('Project not found.');

        $roleId = $this->safeInt($input['project_role_id'] ?? 0, 0);
        $this->ensureProjectRoleCatalog($brandId, $context);
        $role = $roleId > 0
            ? $this->fetchOne('SELECT * FROM ' . $this->tableName('project_roles') . " WHERE id=? AND brand_id=? AND status='active' LIMIT 1", array($roleId, $brandId))
            : $this->findProjectRoleByName($brandId, 'Contributor');
        if (empty($role)) return $this->fail('Select a valid active project role.');
        if (strtolower((string) ($role['role_key'] ?? '')) === 'project_owner' || strtolower((string) ($role['role_name'] ?? '')) === 'project owner') {
            return $this->fail('Project Owner cannot be assigned through a Team. Transfer project ownership separately.');
        }
        if (!$this->canAssignProjectRole($context, $projectId, $role)) {
            return $this->fail('You cannot assign a project role with permissions above your own project authority.');
        }

        $roleId = (int) ($role['id'] ?? 0);
        $allocation = $this->clampInt($input['allocation_percent'] ?? 100, 0, 100, 100);
        $teamMembers = $this->getTeamMembers($context, $teamId);
        if (empty($teamMembers)) {
            return $this->fail('Add at least one active member to the Team before assigning it to a project.');
        }

        $teamMemberMap = array();
        foreach ($teamMembers as $teamMember) {
            $uid = (int) ($teamMember['user_id'] ?? 0);
            if ($uid > 0) $teamMemberMap[$uid] = $teamMember;
        }
        $selectionSupplied = array_key_exists('member_user_ids', $input) || array_key_exists('selected_member_user_ids', $input);
        $selectedUserIds = $selectionSupplied
            ? $this->normalizePositiveIdList($input['member_user_ids'] ?? ($input['selected_member_user_ids'] ?? array()))
            : array_keys($teamMemberMap);
        if (empty($selectedUserIds)) {
            return $this->fail('Select at least one Team member for this project.');
        }
        foreach ($selectedUserIds as $selectedUserId) {
            if (!isset($teamMemberMap[(int) $selectedUserId])) {
                return $this->fail('Every selected project Team member must currently belong to the Team.');
            }
        }
        $selectionWorkBlock = $this->projectTeamSelectionWorkBlock($brandId, $projectId, $teamId, $selectedUserIds);
        if (!empty($selectionWorkBlock['blocked'])) {
            return $this->fail((string) ($selectionWorkBlock['message'] ?? 'Reassign active Team work before changing the selected project members.'), $selectionWorkBlock);
        }

        $existing = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('project_teams') . ' WHERE brand_id=? AND project_id=? AND team_id=? ORDER BY id DESC LIMIT 1',
            array($brandId, $projectId, $teamId)
        );
        $wasActive = !empty($existing['id']) && strtolower((string) ($existing['status'] ?? '')) === 'active';

        $this->beginTransaction();
        try {
            if (!empty($existing['id'])) {
                $projectTeamId = (int) $existing['id'];
                $this->updateRows($this->tableName('project_teams'), array(
                    'status' => 'active',
                    'default_project_role_id' => $roleId > 0 ? $roleId : null,
                    'allocation_percent' => $allocation,
                    'added_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null,
                    'added_at' => $this->now(),
                    'removed_by_id' => null,
                    'removed_at' => null,
                    'updated_at' => $this->now(),
                ), array('brand_id' => $brandId, 'id' => $projectTeamId));
            } else {
                $projectTeamId = $this->insertRow($this->tableName('project_teams'), array(
                    'brand_id' => $brandId,
                    'project_id' => $projectId,
                    'team_id' => $teamId,
                    'default_project_role_id' => $roleId > 0 ? $roleId : null,
                    'allocation_percent' => $allocation,
                    'status' => 'active',
                    'added_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null,
                    'added_at' => $this->now(),
                    'created_at' => $this->now(),
                    'updated_at' => $this->now(),
                ));
                if ($projectTeamId <= 0) {
                    throw new \RuntimeException('Unable to create project Team assignment.');
                }
            }

            $this->syncProjectTeamMemberSelection($context, $projectTeamId, $projectId, $teamId, $selectedUserIds, $teamMemberMap);

            $added = 0;
            $existingMembers = 0;
            $skipped = 0;
            foreach ($selectedUserIds as $uid) {
                $uid = (int) $uid;
                $already = $this->fetchOne(
                    'SELECT id,status FROM ' . $this->tableName('project_members') . ' WHERE brand_id=? AND project_id=? AND user_id=? ORDER BY CASE WHEN status=\'active\' THEN 0 ELSE 1 END,id DESC LIMIT 1',
                    array($brandId, $projectId, $uid)
                );
                if (!empty($already['id']) && strtolower((string) ($already['status'] ?? 'active')) === 'active') {
                    $existingMembers++;
                    continue;
                }

                $resolved = $this->resolveTeamDirectoryUser($context, $uid, true);
                if (empty($resolved['success'])) {
                    $skipped++;
                    continue;
                }
                $user = is_array($resolved['data'] ?? null) ? $resolved['data'] : array();
                $source = array(
                    'erp_user_id' => $uid,
                    'factor_user_id' => $uid,
                    'display_name' => $user['display_name'] ?? '',
                    'work_email' => $user['email'] ?? '',
                    'branch_id' => $user['branch_id'] ?? null,
                    'status' => 'active',
                    'can_login' => 1,
                    'source' => 'erp',
                );
                $this->upsertPersonFromSource($brandId, $source);
                $person = $this->fetchOne(
                    'SELECT id FROM ' . $this->tableName('people') . " WHERE brand_id=? AND erp_user_id=? AND status='active' LIMIT 1",
                    array($brandId, $uid)
                );
                if (empty($person['id'])) {
                    $skipped++;
                    continue;
                }
                $result = $this->addProjectMember($context, $projectId, array(
                    'people_id' => (int) $person['id'],
                    'project_role_id' => $roleId,
                    'role_name' => $roleId > 0 ? '' : 'Project Member',
                    'allocation_percent' => $allocation,
                ), false);
                if (!empty($result['success'])) $added++; else $skipped++;
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS team project assignment failed: ' . $e->getMessage());
            return $this->fail('Unable to assign Team to project.');
        }

        $action = $wasActive ? 'team_project_assignment_updated' : 'team_assigned_to_project';
        $message = $wasActive ? 'Team project assignment updated: ' : 'Team assigned to project: ';
        $this->addActivity(
            $context,
            $projectId,
            'team',
            $teamId,
            $action,
            $message . (string) ($team['team_name'] ?? 'Team'),
            array(
                'selected_member_count' => count($selectedUserIds),
                'members_added' => $added,
                'members_existing' => $existingMembers,
                'members_skipped' => $skipped,
                'project_role_id' => $roleId,
                'allocation_percent' => $allocation,
            )
        );

        return $this->ok(array(
            'team' => $this->getTeamDetail($context, $teamId),
            'project_teams' => $this->getProjectTeams($context, $projectId),
            'selected_member_count' => count($selectedUserIds),
            'members_added' => $added,
            'members_existing' => $existingMembers,
            'members_skipped' => $skipped,
        ), $wasActive ? 'Team project assignment updated.' : 'Team assigned to project.');
    }

    public function removeTeamFromProject(array $context, int $teamId, array $input): array
    {
        if (!$this->canModule($context, 'project_management.teams.assign') && !$this->canModule($context, 'project_management.teams.manage')) return $this->fail('You do not have permission to assign PMS teams to projects.');
        $brandId = $this->brandId($context);
        $projectId = $this->safeInt($input['project_id'] ?? 0, 0);
        if ($projectId <= 0) return $this->fail('Project id is required.');
        if (!$this->canProject($context, $projectId, 'members.manage')) return $this->fail('You do not have permission to manage members for this project.');

        $row = $this->fetchOne(
            'SELECT pt.id,t.team_name FROM ' . $this->tableName('project_teams') . ' pt ' .
            'INNER JOIN ' . $this->tableName('teams') . ' t ON t.id=pt.team_id AND t.brand_id=pt.brand_id ' .
            'WHERE pt.brand_id=? AND pt.project_id=? AND pt.team_id=? AND pt.status=\'active\' LIMIT 1',
            array($brandId, $projectId, $teamId)
        );
        if (empty($row)) return $this->fail('Team is not assigned to this project.');

        $openTeamWork = $this->countOpenWorkItemsForTeam($brandId, $projectId, $teamId);
        if ($openTeamWork > 0) {
            return $this->fail(
                'Reassign or clear the Team from ' . $openTeamWork . ' active work item(s) before removing this Team from the project.',
                array('open_work_items' => $openTeamWork)
            );
        }

        $now = $this->now();
        $actor = $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null;
        $this->beginTransaction();
        try {
            $this->updateRows(
                $this->tableName('project_teams'),
                array('status' => 'removed', 'removed_by_id' => $actor, 'removed_at' => $now, 'updated_at' => $now),
                array('brand_id' => $brandId, 'id' => (int) $row['id'])
            );
            if ($this->tableExists($this->tableName('project_team_members'))) {
                $this->executeStatement(
                    'UPDATE ' . $this->tableName('project_team_members') . " SET status='removed', removed_by_id=?, removed_at=?, updated_at=? WHERE brand_id=? AND project_id=? AND team_id=? AND status='active'",
                    array($actor, $now, $now, $brandId, $projectId, $teamId)
                );
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            return $this->fail('Unable to remove Team from project.');
        }

        $this->addActivity($context, $projectId, 'team', $teamId, 'team_removed_from_project', 'Team removed from project: ' . (string) ($row['team_name'] ?? 'Team'), array());
        return $this->ok(array('project_teams' => $this->getProjectTeams($context, $projectId)), 'Team removed from project. Existing project members and work history were preserved.');
    }

    private function getProjectTeamSelectedMembers(array $context, int $projectId, int $teamId): array
    {
        $brandId = $this->brandId($context);
        if ($projectId <= 0 || $teamId <= 0) return array();

        if ($this->tableExists($this->tableName('project_team_members'))) {
            $rows = $this->fetchAll(
                'SELECT ptm.user_id, tm.id AS team_member_id, tm.display_name, tm.email, tm.team_member_role ' .
                'FROM ' . $this->tableName('project_team_members') . ' ptm ' .
                'LEFT JOIN ' . $this->tableName('team_members') . " tm ON tm.brand_id=ptm.brand_id AND tm.team_id=ptm.team_id AND tm.user_id=ptm.user_id AND tm.status='active' " .
                "WHERE ptm.brand_id=? AND ptm.project_id=? AND ptm.team_id=? AND ptm.status='active' ORDER BY COALESCE(tm.display_name, CONCAT('User #',ptm.user_id)) ASC",
                array($brandId, $projectId, $teamId)
            );
            $selected = array();
            foreach ($rows as $row) {
                $selected[] = array(
                    'user_id' => (int) ($row['user_id'] ?? 0),
                    'team_member_id' => (int) ($row['team_member_id'] ?? 0),
                    'display_name' => (string) (($row['display_name'] ?? '') ?: ('User #' . (int) ($row['user_id'] ?? 0))),
                    'email' => (string) ($row['email'] ?? ''),
                    'team_member_role' => (string) ($row['team_member_role'] ?? 'member'),
                );
            }
            return $selected;
        }

        $link = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('project_teams') . " WHERE brand_id=? AND project_id=? AND team_id=? AND status='active' LIMIT 1",
            array($brandId, $projectId, $teamId)
        );
        if (empty($link)) return array();
        return $this->getTeamMembers($context, $teamId);
    }

    private function syncProjectTeamMemberSelection(array $context, int $projectTeamId, int $projectId, int $teamId, array $selectedUserIds, array $teamMemberMap): void
    {
        if (!$this->tableExists($this->tableName('project_team_members'))) {
            throw new \RuntimeException('Project Team member selection table is missing.');
        }

        $brandId = $this->brandId($context);
        $actor = $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null;
        $now = $this->now();

        $this->executeStatement(
            'UPDATE ' . $this->tableName('project_team_members') . " SET status='removed', removed_by_id=?, removed_at=?, updated_at=? WHERE brand_id=? AND project_id=? AND team_id=? AND status='active'",
            array($actor, $now, $now, $brandId, $projectId, $teamId)
        );

        foreach ($selectedUserIds as $userId) {
            $userId = (int) $userId;
            $member = $teamMemberMap[$userId] ?? array();
            if ($userId <= 0 || empty($member)) continue;
            $existing = $this->fetchOne(
                'SELECT id FROM ' . $this->tableName('project_team_members') . ' WHERE brand_id=? AND project_id=? AND team_id=? AND user_id=? LIMIT 1',
                array($brandId, $projectId, $teamId, $userId)
            );
            $data = array(
                'project_team_id' => $projectTeamId,
                'team_member_id' => (int) ($member['id'] ?? 0) ?: null,
                'status' => 'active',
                'added_by_id' => $actor,
                'added_at' => $now,
                'removed_by_id' => null,
                'removed_at' => null,
                'updated_at' => $now,
            );
            if (!empty($existing['id'])) {
                $this->updateRows($this->tableName('project_team_members'), $data, array('brand_id' => $brandId, 'id' => (int) $existing['id']));
            } else {
                $data += array(
                    'brand_id' => $brandId,
                    'project_id' => $projectId,
                    'team_id' => $teamId,
                    'user_id' => $userId,
                    'created_at' => $now,
                );
                $id = $this->insertRow($this->tableName('project_team_members'), $data);
                if ($id <= 0) {
                    throw new \RuntimeException('Unable to save selected Team members for the project.');
                }
            }
        }
    }

    private function projectMemberTeamSelectionBlockers(int $brandId, int $projectId, int $userId): array
    {
        $result = array('blocked' => false, 'team_count' => 0, 'team_ids' => array());
        if ($brandId <= 0 || $projectId <= 0 || $userId <= 0 || !$this->tableExists($this->tableName('project_team_members'))) {
            return $result;
        }
        $rows = $this->fetchAll(
            'SELECT DISTINCT team_id FROM ' . $this->tableName('project_team_members') . " WHERE brand_id=? AND project_id=? AND user_id=? AND status='active'",
            array($brandId, $projectId, $userId)
        );
        foreach ($rows as $row) {
            $teamId = (int) ($row['team_id'] ?? 0);
            if ($teamId <= 0 || $this->countOpenWorkItemsForTeam($brandId, $projectId, $teamId) <= 0) continue;
            $remaining = $this->fetchOne(
                'SELECT COUNT(*) AS total FROM ' . $this->tableName('project_team_members') . " WHERE brand_id=? AND project_id=? AND team_id=? AND status='active' AND user_id<>?",
                array($brandId, $projectId, $teamId, $userId)
            );
            if ((int) ($remaining['total'] ?? 0) <= 0) {
                $result['team_ids'][] = $teamId;
            }
        }
        $result['team_count'] = count($result['team_ids']);
        if ($result['team_count'] > 0) {
            $result['blocked'] = true;
            $result['message'] = 'This member is the last selected participant for ' . $result['team_count'] . ' project Team assignment(s) that still own active work. Select another Team member or clear/reassign that Team work first.';
        }
        return $result;
    }

    private function projectTeamSelectionWorkBlock(int $brandId, int $projectId, int $teamId, array $selectedUserIds): array
    {
        $result = array('blocked' => false, 'responsible_work_items' => 0, 'responsible_user_ids' => array());
        if ($brandId <= 0 || $projectId <= 0 || $teamId <= 0 || !$this->columnExists($this->tableName('work_items'), 'assigned_team_id')) {
            return $result;
        }
        $selected = array_fill_keys(array_map('intval', $selectedUserIds), true);
        $rows = $this->fetchAll(
            'SELECT status,owner_user_id FROM ' . $this->tableName('work_items') . ' WHERE brand_id=? AND project_id=? AND assigned_team_id=? AND owner_user_id IS NOT NULL AND owner_user_id>0 AND deleted_at IS NULL',
            array($brandId, $projectId, $teamId)
        );
        foreach ($rows as $row) {
            if ($this->isProjectTerminalWorkStatus($brandId, $projectId, (string) ($row['status'] ?? ''))) continue;
            $ownerUserId = (int) ($row['owner_user_id'] ?? 0);
            if ($ownerUserId > 0 && !isset($selected[$ownerUserId])) {
                $result['responsible_work_items']++;
                $result['responsible_user_ids'][$ownerUserId] = $ownerUserId;
            }
        }
        $result['responsible_user_ids'] = array_values($result['responsible_user_ids']);
        if ($result['responsible_work_items'] > 0) {
            $result['blocked'] = true;
            $result['message'] = 'Keep the current responsible individual selected, or reassign ' . $result['responsible_work_items'] . ' active Team work item(s) before changing this project Team selection.';
        }
        return $result;
    }

    private function teamMemberRemovalWorkBlock(int $brandId, int $teamId, int $userId): array
    {
        $result = array('blocked' => false, 'responsible_work_items' => 0, 'projects_without_remaining_selected_members' => 0);
        if ($brandId <= 0 || $teamId <= 0 || $userId <= 0 || !$this->columnExists($this->tableName('work_items'), 'assigned_team_id')) {
            return $result;
        }

        $ownedRows = $this->fetchAll(
            'SELECT project_id,status FROM ' . $this->tableName('work_items') . ' WHERE brand_id=? AND assigned_team_id=? AND owner_user_id=? AND deleted_at IS NULL',
            array($brandId, $teamId, $userId)
        );
        foreach ($ownedRows as $row) {
            $projectId = (int) ($row['project_id'] ?? 0);
            if ($projectId > 0 && !$this->isProjectTerminalWorkStatus($brandId, $projectId, (string) ($row['status'] ?? ''))) {
                $result['responsible_work_items']++;
            }
        }
        if ($result['responsible_work_items'] > 0) {
            $result['blocked'] = true;
            $result['message'] = 'Reassign ' . $result['responsible_work_items'] . ' active Team work item(s) where this user is the responsible individual before removing them from the Team.';
            return $result;
        }

        if (!$this->tableExists($this->tableName('project_team_members'))) {
            return $result;
        }
        $selectedProjects = $this->fetchAll(
            'SELECT DISTINCT project_id FROM ' . $this->tableName('project_team_members') . " WHERE brand_id=? AND team_id=? AND user_id=? AND status='active'",
            array($brandId, $teamId, $userId)
        );
        foreach ($selectedProjects as $selectedProject) {
            $projectId = (int) ($selectedProject['project_id'] ?? 0);
            if ($projectId <= 0 || $this->countOpenWorkItemsForTeam($brandId, $projectId, $teamId) <= 0) continue;
            $remaining = $this->fetchOne(
                'SELECT COUNT(*) AS total FROM ' . $this->tableName('project_team_members') . " WHERE brand_id=? AND project_id=? AND team_id=? AND status='active' AND user_id<>?",
                array($brandId, $projectId, $teamId, $userId)
            );
            if ((int) ($remaining['total'] ?? 0) <= 0) {
                $result['projects_without_remaining_selected_members']++;
            }
        }
        if ($result['projects_without_remaining_selected_members'] > 0) {
            $result['blocked'] = true;
            $result['message'] = 'This user is the last selected Team member on ' . $result['projects_without_remaining_selected_members'] . ' project(s) with active Team-assigned work. Select another Team member for those projects before removing this user.';
        }
        return $result;
    }

    private function countOpenWorkItemsForTeam(int $brandId, int $projectId, int $teamId): int
    {
        if ($brandId <= 0 || $projectId <= 0 || $teamId <= 0 || !$this->columnExists($this->tableName('work_items'), 'assigned_team_id')) {
            return 0;
        }
        $rows = $this->fetchAll(
            'SELECT status FROM ' . $this->tableName('work_items') . ' WHERE brand_id=? AND project_id=? AND assigned_team_id=? AND deleted_at IS NULL',
            array($brandId, $projectId, $teamId)
        );
        $open = 0;
        foreach ($rows as $row) {
            if (!$this->isProjectTerminalWorkStatus($brandId, $projectId, (string) ($row['status'] ?? ''))) {
                $open++;
            }
        }
        return $open;
    }

    private function workTeamAssignmentInputSupplied(array $input): bool
    {
        return array_key_exists('assigned_team_id', $input)
            || array_key_exists('work_team_id', $input)
            || array_key_exists('clear_team_assignment', $input);
    }

    private function resolveProjectWorkTeam(array $context, int $projectId, array $input, bool $required): array
    {
        if ($projectId <= 0) return $this->fail('Project is required before selecting a Team.');
        if (!empty($input['clear_team_assignment'])) {
            return $this->ok(array('assigned_team_id' => null, 'assigned_team_name' => null, 'selected_user_ids' => array()), 'Work Team cleared.');
        }

        $teamId = $this->safeInt($input['assigned_team_id'] ?? ($input['work_team_id'] ?? 0), 0);
        if ($teamId <= 0) {
            return $required
                ? $this->fail('Select a Team assigned to this project.')
                : $this->ok(array('assigned_team_id' => null, 'assigned_team_name' => null, 'selected_user_ids' => array()), 'No Work Team selected.');
        }
        if (!$this->columnExists($this->tableName('work_items'), 'assigned_team_id')) {
            return $this->fail('Work Team assignment schema is incomplete. Install the incremental PMS database patch for Teams.');
        }

        $brandId = $this->brandId($context);
        $row = $this->fetchOne(
            'SELECT t.id,t.team_name FROM ' . $this->tableName('project_teams') . ' pt ' .
            'INNER JOIN ' . $this->tableName('teams') . " t ON t.id=pt.team_id AND t.brand_id=pt.brand_id AND t.status='active' " .
            "WHERE pt.brand_id=? AND pt.project_id=? AND pt.team_id=? AND pt.status='active' LIMIT 1",
            array($brandId, $projectId, $teamId)
        );
        if (empty($row)) {
            return $this->fail('Work can only be assigned to an active Team already assigned to this project.');
        }

        $selected = $this->getProjectTeamSelectedMembers($context, $projectId, $teamId);
        $selectedUserIds = array_values(array_filter(array_map(function ($member) {
            return (int) ($member['user_id'] ?? 0);
        }, $selected)));
        if (empty($selectedUserIds)) {
            return $this->fail('This project Team has no selected active members. Update the Team project assignment first.');
        }

        return $this->ok(array(
            'assigned_team_id' => (int) ($row['id'] ?? 0),
            'assigned_team_name' => (string) ($row['team_name'] ?? 'Team'),
            'selected_user_ids' => $selectedUserIds,
        ), 'Project Team resolved.');
    }

    private function isUserAssignedToWorkItem(array $context, array $item): bool
    {
        $userId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        if ($userId <= 0) return false;
        if ((int) ($item['owner_user_id'] ?? 0) === $userId) return true;

        $teamId = (int) ($item['assigned_team_id'] ?? 0);
        $projectId = (int) ($item['project_id'] ?? 0);
        if ($teamId <= 0 || $projectId <= 0) return false;

        foreach ($this->getProjectTeamSelectedMembers($context, $projectId, $teamId) as $member) {
            if ((int) ($member['user_id'] ?? 0) === $userId) return true;
        }
        return false;
    }

    private function resolveTeamDirectoryUser(array $context, int $userId, bool $required): array
    {
        if ($userId <= 0) {
            return $required ? $this->fail('Select an ERP user with active PMS module access.') : $this->ok(array(), 'No Team Lead selected.');
        }
        foreach ($this->getTeamDirectoryUsers($context) as $user) {
            if ((int) ($user['user_id'] ?? 0) === $userId) {
                return $this->ok($user, 'ERP user resolved.');
            }
        }
        return $this->fail('Selected user is not an active ERP user with PMS module access for this brand.');
    }

    private function upsertTeamMemberRecord(array $context, int $teamId, array $user, string $memberRole): int
    {
        $brandId = $this->brandId($context);
        $userId = (int) ($user['user_id'] ?? 0);
        if ($teamId <= 0 || $userId <= 0) return 0;
        $existing = $this->fetchOne('SELECT id FROM ' . $this->tableName('team_members') . ' WHERE brand_id=? AND team_id=? AND user_id=? ORDER BY id DESC LIMIT 1', array($brandId, $teamId, $userId));
        $data = array(
            'display_name' => $this->safeString($user['display_name'] ?? ('User #' . $userId)),
            'email' => $this->nullIfEmpty($user['email'] ?? ''),
            'team_member_role' => $memberRole === 'lead' ? 'lead' : 'member',
            'status' => 'active',
            'removed_by_id' => null,
            'removed_at' => null,
            'updated_at' => $this->now(),
        );
        if (!empty($existing['id'])) {
            $this->updateRows($this->tableName('team_members'), $data, array('brand_id' => $brandId, 'id' => (int) $existing['id']));
            return (int) $existing['id'];
        }
        $data += array('brand_id' => $brandId, 'team_id' => $teamId, 'user_id' => $userId, 'added_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null, 'added_at' => $this->now(), 'created_at' => $this->now());
        return $this->insertRow($this->tableName('team_members'), $data);
    }

    public function getProjectMembers(array $context, int $projectId): array
    {
        $brandId = $this->brandId($context);
        $memberTable = $this->tableName('project_members');
        $peopleTable = $this->tableName('people');
        $roleTable = $this->tableName('project_roles');
        $hasPeopleLink = $this->tableExists($peopleTable) && $this->columnExists($memberTable, 'people_id');
        $hasRoleLink = $this->tableExists($roleTable) && $this->columnExists($memberTable, 'project_role_id');

        $select = array('m.*');
        if ($hasPeopleLink) {
            $peopleColumns = array(
                'employee_code' => array('employee_code'),
                'factor_user_id' => array('factor_user_id', 'erp_user_id'),
                'department_name' => array('department_name'),
                'designation_name' => array('designation_name'),
                'person_email' => array('work_email', 'email'),
                'mobile' => array('mobile', 'phone'),
                'person_source' => array('source'),
                'person_can_login' => array('can_login'),
                'person_status' => array('status'),
            );
            foreach ($peopleColumns as $alias => $candidates) {
                $source = '';
                foreach ($candidates as $candidate) {
                    if ($this->columnExists($peopleTable, $candidate)) { $source = $candidate; break; }
                }
                $select[] = $source !== '' ? ('p.' . $source . ' AS ' . $alias) : ('NULL AS ' . $alias);
            }
        } else {
            foreach (array('employee_code','factor_user_id','department_name','designation_name','person_email','mobile','person_source','person_can_login','person_status') as $alias) {
                $select[] = $alias === 'person_status' ? "'active' AS person_status" : ('NULL AS ' . $alias);
            }
        }

        if ($hasRoleLink) {
            $select[] = $this->columnExists($roleTable, 'role_key') ? 'r.role_key AS catalog_role_key' : 'NULL AS catalog_role_key';
            $select[] = $this->columnExists($roleTable, 'role_name') ? 'r.role_name AS catalog_role_name' : 'NULL AS catalog_role_name';
            $select[] = $this->columnExists($roleTable, 'default_access_level') ? 'r.default_access_level AS catalog_access_level' : 'NULL AS catalog_access_level';
            $select[] = $this->columnExists($roleTable, 'status') ? 'r.status AS catalog_role_status' : 'NULL AS catalog_role_status';
        } else {
            $select[] = 'NULL AS catalog_role_key';
            $select[] = 'NULL AS catalog_role_name';
            $select[] = 'NULL AS catalog_access_level';
            $select[] = 'NULL AS catalog_role_status';
        }

        $sql = 'SELECT ' . implode(', ', $select) . ' FROM ' . $memberTable . ' m ';
        if ($hasPeopleLink) $sql .= 'LEFT JOIN ' . $peopleTable . ' p ON p.id=m.people_id AND p.brand_id=m.brand_id ';
        if ($hasRoleLink) $sql .= 'LEFT JOIN ' . $roleTable . ' r ON r.id=m.project_role_id AND r.brand_id=m.brand_id ';
        $sql .= "WHERE m.brand_id=? AND m.project_id=? AND m.status<>'removed' ";
        if ($hasRoleLink && $this->columnExists($roleTable, 'role_key')) {
            $sql .= "ORDER BY CASE COALESCE(r.role_key,'') WHEN 'project_owner' THEN 10 WHEN 'project_manager' THEN 20 WHEN 'team_lead' THEN 30 WHEN 'contributor' THEN 40 WHEN 'reviewer' THEN 50 WHEN 'viewer' THEN 60 ELSE 100 END, m.display_name ASC";
        } else {
            $sql .= 'ORDER BY m.display_name ASC';
        }
        $rows = $this->fetchAll($sql, array($brandId, $projectId));

        $members = array();
        foreach ($rows as $row) {
            $roleName = (string) (($row['catalog_role_name'] ?? '') ?: ($row['role_name'] ?? 'Project Member'));
            $roleKey = (string) ($row['catalog_role_key'] ?? '');
            $accessLevel = strtolower($roleKey) === 'project_owner' || strcasecmp($roleName, 'Project Owner') === 0
                ? 'full'
                : (string) (($row['catalog_access_level'] ?? '') ?: ($row['access_level'] ?? 'contribute'));
            $members[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'people_id' => (int) ($row['people_id'] ?? 0),
                'user_id' => (int) ($row['user_id'] ?? 0),
                'employee_id' => (int) ($row['employee_id'] ?? 0),
                'factor_user_id' => (int) ($row['factor_user_id'] ?? 0),
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'display_name' => (string) ($row['display_name'] ?? 'Project Member'),
                'email' => (string) (($row['email'] ?? '') ?: ($row['person_email'] ?? '')),
                'department_name' => (string) ($row['department_name'] ?? ''),
                'designation_name' => (string) ($row['designation_name'] ?? ''),
                'person_status' => (string) (($row['person_status'] ?? '') ?: 'active'),
                'role_name' => $roleName,
                'role_key' => $roleKey,
                'project_role_id' => (int) ($row['project_role_id'] ?? 0),
                'role_status' => (string) (($row['catalog_role_status'] ?? '') ?: 'active'),
                'access_level' => $accessLevel,
                'allocation_percent' => (int) ($row['allocation_percent'] ?? 100),
                'status' => (string) ($row['status'] ?? 'active'),
                'joined_on' => (string) ($row['joined_on'] ?? ''),
                'source' => (string) ($row['member_source'] ?? ($row['person_source'] ?? 'pms')),
                'can_login' => isset($row['person_can_login']) ? (int) $row['person_can_login'] : ((int) ($row['user_id'] ?? 0) > 0 ? 1 : 0),
            );
        }

        if (!empty($members)
            && $this->tableExists($this->tableName('project_teams'))
            && $this->tableExists($this->tableName('team_members'))
            && $this->tableExists($this->tableName('teams'))) {
            if ($this->tableExists($this->tableName('project_team_members'))) {
                $teamRows = $this->fetchAll(
                    'SELECT ptm.user_id, t.id AS team_id, t.team_code, t.team_name FROM ' . $this->tableName('project_teams') . ' pt ' .
                    'INNER JOIN ' . $this->tableName('teams') . " t ON t.id=pt.team_id AND t.brand_id=pt.brand_id AND t.status<>'archived' " .
                    'INNER JOIN ' . $this->tableName('project_team_members') . " ptm ON ptm.project_team_id=pt.id AND ptm.brand_id=pt.brand_id AND ptm.status='active' " .
                    "WHERE pt.brand_id=? AND pt.project_id=? AND pt.status='active' ORDER BY t.team_name ASC",
                    array($brandId, $projectId)
                );
            } else {
                $teamRows = $this->fetchAll(
                    'SELECT tm.user_id, t.id AS team_id, t.team_code, t.team_name FROM ' . $this->tableName('project_teams') . ' pt ' .
                    'INNER JOIN ' . $this->tableName('teams') . " t ON t.id=pt.team_id AND t.brand_id=pt.brand_id AND t.status<>'archived' " .
                    'INNER JOIN ' . $this->tableName('team_members') . " tm ON tm.team_id=t.id AND tm.brand_id=t.brand_id AND tm.status='active' " .
                    "WHERE pt.brand_id=? AND pt.project_id=? AND pt.status='active' ORDER BY t.team_name ASC",
                    array($brandId, $projectId)
                );
            }
            $teamMap = array();
            foreach ($teamRows as $teamRow) {
                $uid = (int) ($teamRow['user_id'] ?? 0);
                if ($uid <= 0) continue;
                if (!isset($teamMap[$uid])) $teamMap[$uid] = array();
                $teamMap[$uid][] = array(
                    'id' => (int) ($teamRow['team_id'] ?? 0),
                    'team_code' => (string) ($teamRow['team_code'] ?? ''),
                    'team_name' => (string) ($teamRow['team_name'] ?? ''),
                );
            }
            foreach ($members as &$member) {
                $uid = (int) ($member['user_id'] ?? 0);
                $member['teams'] = $uid > 0 && isset($teamMap[$uid]) ? $teamMap[$uid] : array();
                $member['team_names'] = array_values(array_filter(array_map(function ($team) {
                    return (string) ($team['team_name'] ?? '');
                }, $member['teams'])));
            }
            unset($member);
        } else {
            foreach ($members as &$member) {
                $member['teams'] = array();
                $member['team_names'] = array();
            }
            unset($member);
        }

        return $members;
    }

    public function getProjectAssignableMembers(array $context, int $projectId): array
    {
        $members = $this->getProjectMembers($context, $projectId);
        $assignable = array();
        $erpActiveCache = array();
        foreach ($members as $member) {
            $status = strtolower((string) ($member['status'] ?? 'active'));
            $roleStatus = strtolower((string) ($member['role_status'] ?? 'active'));
            $personStatus = strtolower((string) ($member['person_status'] ?? 'active'));
            if ($status === 'removed' || $status === 'inactive' || $roleStatus !== 'active' || $personStatus !== 'active' || empty($member['can_login'])) {
                continue;
            }
            $userId = (int) ($member['user_id'] ?? 0);
            if ($userId > 0) {
                if (!array_key_exists($userId, $erpActiveCache)) {
                    $erpActiveCache[$userId] = $this->isActiveErpLoginUser($userId);
                }
                if (!$erpActiveCache[$userId]) {
                    continue;
                }
            }
            $assignable[] = array(
                'project_member_id' => (int) ($member['id'] ?? 0),
                'member_id' => (int) ($member['id'] ?? 0),
                'people_id' => (int) ($member['people_id'] ?? 0),
                'user_id' => $userId,
                'employee_id' => (int) ($member['employee_id'] ?? 0),
                'display_name' => (string) ($member['display_name'] ?? 'Project Member'),
                'email' => (string) ($member['email'] ?? ''),
                'department_name' => (string) ($member['department_name'] ?? ''),
                'designation_name' => (string) ($member['designation_name'] ?? ''),
                'role_name' => (string) ($member['role_name'] ?? 'Project Member'),
                'project_role_id' => (int) ($member['project_role_id'] ?? 0),
                'access_level' => (string) ($member['access_level'] ?? 'contribute'),
                'allocation_percent' => (int) ($member['allocation_percent'] ?? 100),
                'teams' => is_array($member['teams'] ?? null) ? $member['teams'] : array(),
                'team_names' => is_array($member['team_names'] ?? null) ? $member['team_names'] : array(),
            );
        }
        return $assignable;
    }

    public function addProjectMember(array $context, int $projectId, array $input, bool $withActivity = true): array
    {
        $brandId = $this->brandId($context);
        if ($projectId <= 0) {
            return $this->fail('Project id is required.');
        }

        $project = $this->fetchOne(
            'SELECT id, owner_user_id FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $projectId)
        );
        if (empty($project)) {
            return $this->fail('Project not found.');
        }
        if ($withActivity && !$this->canProject($context, $projectId, 'members.manage')) {
            return $this->fail('You do not have permission to manage members for this project.');
        }

        $peopleId = $this->positiveIntOrNull($input['people_id'] ?? null);
        if (!$peopleId || !$this->tableExists($this->tableName('people'))) {
            return $this->fail('Project members must be selected from the active PMS People / ERP user directory.');
        }

        $person = $this->fetchOne(
            "SELECT * FROM " . $this->tableName('people') . " WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
            array($brandId, $peopleId)
        );
        if (empty($person)) {
            return $this->fail('Selected person is not active in the PMS People directory.');
        }

        $userId = $this->positiveIntOrNull($person['erp_user_id'] ?? null);
        if (!$userId || (isset($person['can_login']) && (int) $person['can_login'] !== 1)) {
            return $this->fail('Project members must have an active ERP/eFactor login with PMS access.');
        }

        $name = $this->safeString($person['display_name'] ?? '');
        if ($name === '') {
            return $this->fail('Selected ERP/eFactor user does not have a valid display name.');
        }

        $this->ensureProjectRoleCatalog($brandId, $context);
        $requestedRoleId = $this->safeInt($input['project_role_id'] ?? 0, 0);
        $role = $requestedRoleId > 0
            ? $this->fetchOne('SELECT * FROM ' . $this->tableName('project_roles') . " WHERE id=? AND brand_id=? AND status='active' LIMIT 1", array($requestedRoleId, $brandId))
            : $this->findProjectRoleByName($brandId, $this->safeString($input['role_name'] ?? ($input['role'] ?? 'Project Member')) ?: 'Project Member');
        if (empty($role)) {
            return $this->fail('Select a valid active project role.');
        }

        $roleName = (string) ($role['role_name'] ?? 'Project Member');
        if (strtolower((string) ($role['role_key'] ?? '')) === 'project_owner' || strtolower($roleName) === 'project owner') {
            return $this->fail('Project Owner is managed from Project Settings. Add the person with another role, then transfer ownership.');
        }
        if ($withActivity && !$this->canAssignProjectRole($context, $projectId, $role)) {
            return $this->fail('You cannot assign a project role with permissions above your own project authority.');
        }

        $accessLevel = $this->normalizeProjectAccessLevel($role['default_access_level'] ?? 'contribute');

        $existing = $this->fetchOne(
            "SELECT * FROM " . $this->tableName('project_members') . " WHERE brand_id = ? AND project_id = ? AND (people_id = ? OR user_id = ?) ORDER BY CASE WHEN status='active' THEN 0 ELSE 1 END, id DESC LIMIT 1",
            array($brandId, $projectId, $peopleId, $userId)
        );
        if (!empty($existing) && strtolower((string) ($existing['status'] ?? 'active')) === 'active') {
            return $this->fail('This employee is already active on the selected project.');
        }

        $memberData = array(
            'people_id' => $peopleId,
            'user_id' => $userId,
            'employee_id' => $this->positiveIntOrNull($person['hrms_employee_id'] ?? null),
            'display_name' => $name,
            'email' => $this->nullIfEmpty($person['work_email'] ?? ''),
            'department_name' => $this->nullIfEmpty($person['department_name'] ?? ''),
            'designation_name' => $this->nullIfEmpty($person['designation_name'] ?? ''),
            'role_name' => $roleName,
            'project_role_id' => (int) ($role['id'] ?? 0) ?: null,
            'access_level' => $accessLevel,
            'allocation_percent' => $this->clampInt($input['allocation_percent'] ?? 100, 0, 100, 100),
            'member_source' => $this->safeString($person['source'] ?? 'erp') ?: 'erp',
            'status' => 'active',
            'joined_on' => $this->dateOrNull($input['joined_on'] ?? $this->today()),
            'updated_at' => $this->now(),
        );

        $memberId = 0;
        $reactivated = false;
        if (!empty($existing['id'])) {
            $memberId = (int) $existing['id'];
            $this->updateRows($this->tableName('project_members'), $memberData, array('id' => $memberId, 'brand_id' => $brandId, 'project_id' => $projectId));
            $reactivated = true;
        } else {
            $memberData += array(
                'brand_id' => $brandId,
                'project_id' => $projectId,
                'created_at' => $this->now(),
            );
            $memberId = $this->insertRow($this->tableName('project_members'), $memberData);
        }

        if ($memberId <= 0) {
            return $this->fail('Unable to add project member.');
        }

        if ($withActivity) {
            $this->addActivity(
                $context,
                $projectId,
                'project_member',
                $memberId,
                $reactivated ? 'member_reactivated' : 'member_added',
                ($reactivated ? 'Project member reactivated: ' : 'Project member added: ') . $name,
                array('role' => $roleName, 'project_role_id' => (int) ($role['id'] ?? 0), 'allocation_percent' => $memberData['allocation_percent'])
            );
        }

        return $this->ok(
            array('member_id' => $memberId, 'members' => $this->getProjectMembers($context, $projectId)),
            $reactivated ? 'Project member reactivated.' : 'Project member added.'
        );
    }

    public function updateProjectMember(array $context, int $memberId, array $input): array
    {
        $brandId = $this->brandId($context);
        $row = $this->fetchOne(
            "SELECT * FROM " . $this->tableName('project_members') . " WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
            array($brandId, $memberId)
        );
        if (empty($row)) {
            return $this->fail('Active project member not found.');
        }

        $projectId = (int) ($row['project_id'] ?? 0);
        if (!$this->canProject($context, $projectId, 'members.manage')) {
            return $this->fail('You do not have permission to manage members for this project.');
        }

        $this->ensureProjectRoleCatalog($brandId, $context);
        $currentRoleRow = !empty($row['project_role_id'])
            ? $this->fetchOne('SELECT * FROM ' . $this->tableName('project_roles') . ' WHERE id=? AND brand_id=? LIMIT 1', array((int) $row['project_role_id'], $brandId))
            : $this->findProjectRoleByName($brandId, (string) ($row['role_name'] ?? 'Project Member'));
        $currentRoleKey = strtolower((string) ($currentRoleRow['role_key'] ?? ''));
        $currentRoleName = strtolower((string) (($currentRoleRow['role_name'] ?? '') ?: ($row['role_name'] ?? '')));

        $requestedRoleId = $this->safeInt($input['project_role_id'] ?? 0, 0);
        $requestedRoleRow = $requestedRoleId > 0
            ? $this->fetchOne('SELECT * FROM ' . $this->tableName('project_roles') . " WHERE id=? AND brand_id=? AND status='active' LIMIT 1", array($requestedRoleId, $brandId))
            : $this->findProjectRoleByName($brandId, $this->safeString($input['role_name'] ?? ($input['role'] ?? ($row['role_name'] ?? 'Project Member'))));
        if (empty($requestedRoleRow)) {
            return $this->fail('Select a valid active project role.');
        }

        $requestedRole = (string) ($requestedRoleRow['role_name'] ?? 'Project Member');
        $requestedRoleKey = strtolower((string) ($requestedRoleRow['role_key'] ?? ''));

        if ($currentRoleKey === 'project_owner' || $currentRoleName === 'project owner') {
            if ($requestedRoleKey !== 'project_owner' && strtolower($requestedRole) !== 'project owner') {
                return $this->fail('Transfer project ownership from Project Settings before changing the current owner role.');
            }
        } elseif ($requestedRoleKey === 'project_owner' || strtolower($requestedRole) === 'project owner') {
            return $this->fail('Project Owner is managed from Project Settings.');
        }

        $actorUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        if ($actorUserId > 0 && (int) ($row['user_id'] ?? 0) === $actorUserId
            && !$this->hasContextPermission($context, array('project_management.projects.manage', 'project_management.admin', '*'))
            && $currentRoleKey !== 'project_owner') {
            return $this->fail('You cannot change your own project role. Ask the Project Owner or another authorized manager.');
        }

        if (!$this->canAssignProjectRole($context, $projectId, $requestedRoleRow)) {
            return $this->fail('You cannot assign a project role with permissions above your own project authority.');
        }

        $data = array(
            'role_name' => $requestedRole,
            'project_role_id' => (int) ($requestedRoleRow['id'] ?? 0) ?: null,
            'access_level' => ($currentRoleKey === 'project_owner' || $currentRoleName === 'project owner')
                ? 'full'
                : $this->normalizeProjectAccessLevel($requestedRoleRow['default_access_level'] ?? 'contribute'),
            'allocation_percent' => $this->clampInt($input['allocation_percent'] ?? ($row['allocation_percent'] ?? 100), 0, 100, 100),
            'updated_at' => $this->now(),
        );

        $this->updateRows($this->tableName('project_members'), $data, array('id' => $memberId, 'brand_id' => $brandId));
        $this->addActivity(
            $context,
            $projectId,
            'project_member',
            $memberId,
            'member_updated',
            'Project member role/allocation updated: ' . (string) ($row['display_name'] ?? 'Member'),
            array(
                'previous_role' => (string) ($row['role_name'] ?? ''),
                'role' => $requestedRole,
                'project_role_id' => (int) ($requestedRoleRow['id'] ?? 0),
                'allocation_percent' => $data['allocation_percent'],
            )
        );

        return $this->ok(array('members' => $this->getProjectMembers($context, $projectId)), 'Project member updated.');
    }

    public function removeProjectMember(array $context, int $memberId): array
    {
        $brandId = $this->brandId($context);
        $row = $this->fetchOne(
            "SELECT * FROM " . $this->tableName('project_members') . " WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
            array($brandId, $memberId)
        );
        if (empty($row)) {
            return $this->fail('Active project member not found.');
        }

        $projectId = (int) ($row['project_id'] ?? 0);
        if (!$this->canProject($context, $projectId, 'members.manage')) {
            return $this->fail('You do not have permission to manage members for this project.');
        }

        $roleKey = '';
        if (!empty($row['project_role_id'])) {
            $role = $this->fetchOne('SELECT role_key, role_name FROM ' . $this->tableName('project_roles') . ' WHERE id=? AND brand_id=? LIMIT 1', array((int) $row['project_role_id'], $brandId));
            $roleKey = strtolower((string) ($role['role_key'] ?? ''));
        }
        if ($roleKey === 'project_owner' || strtolower((string) ($row['role_name'] ?? '')) === 'project owner') {
            return $this->fail('The current Project Owner cannot be removed. Transfer ownership first from Project Settings.');
        }

        $actorUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        if ($actorUserId > 0 && (int) ($row['user_id'] ?? 0) === $actorUserId
            && !$this->hasContextPermission($context, array('project_management.projects.manage', 'project_management.admin', '*'))) {
            return $this->fail('You cannot remove your own project membership from the member-management action.');
        }

        $blockers = $this->projectMemberResponsibilityBlockers($brandId, $projectId, (int) ($row['user_id'] ?? 0));
        if (!empty($blockers['total'])) {
            $parts = array();
            if (!empty($blockers['open_work'])) $parts[] = $blockers['open_work'] . ' open work item(s)';
            if (!empty($blockers['open_milestones'])) $parts[] = $blockers['open_milestones'] . ' open milestone(s)';
            if (!empty($blockers['open_actions'])) $parts[] = $blockers['open_actions'] . ' open meeting action(s)';
            return $this->fail(
                'Reassign this member\'s active responsibilities before removal: ' . implode(', ', $parts) . '.',
                array('blockers' => $blockers)
            );
        }

        $teamSelectionBlockers = $this->projectMemberTeamSelectionBlockers($brandId, $projectId, (int) ($row['user_id'] ?? 0));
        if (!empty($teamSelectionBlockers['blocked'])) {
            return $this->fail((string) ($teamSelectionBlockers['message'] ?? 'Update Team project assignments before removing this member.'), $teamSelectionBlockers);
        }

        $actor = $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null;
        $now = $this->now();
        $this->beginTransaction();
        try {
            if (!$this->updateRows(
                $this->tableName('project_members'),
                array('status' => 'removed', 'updated_at' => $now),
                array('id' => $memberId, 'brand_id' => $brandId)
            )) {
                throw new \RuntimeException('Unable to remove project member.');
            }
            if ($this->tableExists($this->tableName('project_team_members'))) {
                $this->executeStatement(
                    'UPDATE ' . $this->tableName('project_team_members') . " SET status='removed', removed_by_id=?, removed_at=?, updated_at=? WHERE brand_id=? AND project_id=? AND user_id=? AND status='active'",
                    array($actor, $now, $now, $brandId, $projectId, (int) ($row['user_id'] ?? 0))
                );
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS project member removal failed: ' . $e->getMessage());
            return $this->fail('Unable to remove project member.');
        }
        $this->addActivity(
            $context,
            $projectId,
            'project_member',
            $memberId,
            'member_removed',
            'Project member removed: ' . (string) ($row['display_name'] ?? 'Member'),
            array('previous_role' => (string) ($row['role_name'] ?? ''))
        );

        $this->syncProjectChannelMembership($context, $projectId);
        return $this->ok(array('members' => $this->getProjectMembers($context, $projectId)), 'Project member removed.');
    }

    /**
     * @param array<string,mixed>|null $meta Receives row_limit / total / truncated
     *                                       so callers can disclose clipping
     *                                       instead of presenting a capped list
     *                                       as if it were the whole set.
     */
    public function getMilestones(array $context, array $filters = array(), array &$meta = null): array
    {
        $meta = array('row_limit' => 0, 'total' => 0, 'returned' => 0, 'truncated' => false);
        $brandId = $this->brandId($context);
        $projectIds = $this->getReadableProjectIds($context);
        if (empty($projectIds)) {
            return array();
        }
        $requestedProjectId = $this->safeInt($filters['project_id'] ?? 0, 0);
        if ($requestedProjectId > 0 && !in_array($requestedProjectId, $projectIds, true)) {
            return array();
        }
        $limit = $this->safeLimit($filters['limit'] ?? 80, 80, 250);
        $where = array('m.brand_id = ?', 'm.project_id IN (' . implode(',', array_fill(0, count($projectIds), '?')) . ')');
        $params = array($brandId);
        $params = array_merge($params, $projectIds);
        $this->appendEqualsFilter($where, $params, $filters, 'project_id', 'm.project_id');
        $this->appendEqualsFilter($where, $params, $filters, 'milestone_id', 'm.id');
        $this->appendEqualsFilter($where, $params, $filters, 'status', 'm.status');
        $this->appendEqualsFilter($where, $params, $filters, 'owner_user_id', 'm.owner_user_id');

        $owner = $this->safeString($filters['owner'] ?? '');
        if ($owner !== '') {
            $where[] = 'm.owner_name = ?';
            $params[] = $owner;
        }

        $risk = $this->normalizeEnum($filters['risk'] ?? '');
        if ($risk !== '') {
            $where[] = 'm.health = ?';
            $params[] = $risk;
        }

        $search = $this->safeString($filters['search'] ?? ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = '(m.title LIKE ? OR m.description LIKE ? OR p.title LIKE ? OR p.project_code LIKE ? OR m.owner_name LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $due = (string) ($filters['due'] ?? '');
        if ($due === 'upcoming') {
            $where[] = "m.status NOT IN ('completed','cancelled')";
        } elseif ($due === 'overdue') {
            $where[] = "m.due_date < CURDATE() AND m.status NOT IN ('completed','cancelled')";
        } elseif ($due === '7' || $due === '30') {
            $where[] = "m.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL " . (int) $due . " DAY)";
        } elseif ($due === 'future') {
            $where[] = "m.due_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        }

        $linkingAvailable = $this->tableExists($this->tableName('milestone_work_items'));
        $linkStatsSql = '0 AS linked_items, 0 AS linked_completed_items, 0 AS linked_cancelled_items, 0 AS linked_resolved_items, 0 AS linked_blocked_items, 0 AS linked_overdue_items';

        $rows = $this->fetchAll(
            'SELECT m.*, p.title AS project_title, p.project_code, ' . $linkStatsSql . ' ' .
            ' FROM ' . $this->tableName('milestones') . ' m' .
            ' INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = m.project_id AND p.brand_id = m.brand_id' .
            ' WHERE ' . implode(' AND ', $where) .
            ' ORDER BY m.due_date IS NULL ASC, m.due_date ASC, m.id DESC LIMIT ' . $limit,
            $params
        );

        $total = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('milestones') . ' m'
            . ' INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = m.project_id AND p.brand_id = m.brand_id'
            . ' WHERE ' . implode(' AND ', $where),
            $params,
            0
        );
        $meta = array(
            'row_limit' => $limit,
            'total' => $total,
            'returned' => count($rows),
            'truncated' => $total > count($rows),
        );

        $milestoneIds = array_values(array_filter(array_map(static function (array $row): int {
            return (int) ($row['id'] ?? 0);
        }, $rows)));
        $milestoneStats = $this->milestoneWorkStateStats($brandId, $milestoneIds);
        $data = array();
        foreach ($rows as $row) {
            $milestoneId = (int) ($row['id'] ?? 0);
            if (isset($milestoneStats[$milestoneId])) {
                $row = array_merge($row, $milestoneStats[$milestoneId]);
            }
            $row['linking_available'] = $linkingAvailable ? 1 : 0;
            $data[] = $this->normalizeMilestoneRow($row);
        }
        return $data;
    }

    public function getMilestoneDetail(array $context, int $milestoneId): array
    {
        if ($milestoneId <= 0) {
            return array();
        }

        $rows = $this->getMilestones($context, array('milestone_id' => $milestoneId, 'limit' => 1));
        if (empty($rows)) {
            return array();
        }

        $milestone = $rows[0];
        $projectId = (int) ($milestone['project_id'] ?? 0);
        $linkedIds = array();
        $linkingAvailable = !empty($milestone['linking_available']);

        if ($linkingAvailable) {
            $links = $this->fetchAll(
                'SELECT work_item_id FROM ' . $this->tableName('milestone_work_items') . ' WHERE brand_id = ? AND milestone_id = ? ORDER BY id ASC',
                array($this->brandId($context), $milestoneId)
            );
            foreach ($links as $link) {
                $workItemId = (int) ($link['work_item_id'] ?? 0);
                if ($workItemId > 0) {
                    $linkedIds[$workItemId] = true;
                }
            }
        }

        $projectWorkItems = $projectId > 0 ? $this->getWorkItems($context, array('project_id' => $projectId, 'limit' => 300)) : array();
        $linkedWorkItems = array();
        foreach ($projectWorkItems as &$workItem) {
            $workItemId = (int) ($workItem['id'] ?? 0);
            $isLinked = isset($linkedIds[$workItemId]);
            $workItem['is_milestone_linked'] = $isLinked;
            if ($isLinked) {
                $linkedWorkItems[] = $workItem;
            }
        }
        unset($workItem);

        return array(
            'milestone' => $milestone,
            'linked_work_items' => $linkedWorkItems,
            'project_work_items' => $projectWorkItems,
            'members' => $projectId > 0 ? $this->getProjectAssignableMembers($context, $projectId) : array(),
            'documents' => $this->getDocuments($context, array('milestone_id' => $milestoneId, 'limit' => 50)),
            'activity' => $this->getActivity($context, array('object_type' => 'milestone', 'object_id' => $milestoneId, 'limit' => 25)),
            'linking_available' => $linkingAvailable,
        );
    }

    public function createMilestone(array $context, array $input): array
    {
        $brandId = $this->brandId($context);
        $projectId = $this->safeInt($input['project_id'] ?? 0, 0);
        $title = $this->safeString($input['title'] ?? '');
        if ($projectId <= 0 || $title === '') {
            return $this->fail('Project and milestone title are required.');
        }

        if (!$this->canProject($context, $projectId, 'milestones.manage')) {
            return $this->fail('You do not have permission to manage milestones in this project.');
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'milestones', 'Milestones');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        $lifecycleBlock = $this->projectLifecycleMutationBlockById($brandId, $projectId, 'Milestones');
        if ($lifecycleBlock !== null) {
            return $this->fail($lifecycleBlock);
        }

        $project = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $projectId)
        );
        if (empty($project)) {
            return $this->fail('Selected project was not found.');
        }

        $status = $this->normalizeEnum($input['status'] ?? 'planned');
        $health = $this->normalizeEnum($input['health'] ?? 'healthy');
        $allowedStatuses = array('planned', 'in_progress', 'at_risk', 'delayed', 'completed', 'cancelled');
        $allowedHealth = array('healthy', 'at_risk', 'delayed', 'blocked');
        if (!in_array($status, $allowedStatuses, true)) {
            return $this->fail('Invalid milestone status.');
        }
        if (!in_array($health, $allowedHealth, true)) {
            return $this->fail('Invalid milestone health.');
        }

        $startDate = $this->dateOrNull($input['start_date'] ?? null);
        $dueDate = $this->dateOrNull($input['due_date'] ?? null);
        if ($startDate && $dueDate && $dueDate < $startDate) {
            return $this->fail('Milestone due date cannot be before its start date.');
        }

        $ownerData = array('owner_user_id' => null, 'owner_name' => null);
        if ($this->assignmentInputSupplied($input)) {
            $owner = $this->resolveProjectAssignee($context, $projectId, $input, false);
            if (empty($owner['success'])) {
                return $owner;
            }
            $ownerData = is_array($owner['data'] ?? null) ? $owner['data'] : $ownerData;
        }

        $hasWorkLinks = array_key_exists('work_item_ids', $input);
        $workItemIds = $this->normalizePositiveIdList($input['work_item_ids'] ?? array());
        if ($hasWorkLinks && !$this->tableExists($this->tableName('milestone_work_items'))) {
            return $this->fail('Milestone work-item linking schema is incomplete. Install the incremental PMS database patch for Milestone work-item linking.');
        }
        if ($hasWorkLinks) {
            $validation = $this->validateMilestoneWorkItemIds($context, $projectId, $workItemIds);
            if (empty($validation['success'])) {
                return $validation;
            }
        }
        if ($status === 'completed' && !empty($workItemIds)) {
            $completionValidation = $this->validateMilestoneCompletionScope($brandId, $projectId, $workItemIds);
            if (empty($completionValidation['success'])) {
                return $completionValidation;
            }
        }

        $progress = $status === 'completed' ? 100 : $this->clampInt($input['progress'] ?? 0, 0, 100, 0);
        $id = 0;
        $this->beginTransaction();
        try {
            $id = $this->insertRow($this->tableName('milestones'), array(
                'brand_id' => $brandId,
                'project_id' => $projectId,
                'title' => $title,
                'description' => $this->nullIfEmpty($input['description'] ?? ''),
                'owner_user_id' => $ownerData['owner_user_id'] ?? null,
                'owner_name' => $ownerData['owner_name'] ?? null,
                'status' => $status,
                'health' => $health,
                'start_date' => $startDate,
                'due_date' => $dueDate,
                'completed_at' => $status === 'completed' ? $this->now() : null,
                'progress' => $progress,
                'created_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
                'created_at' => $this->now(),
            ));
            if ($id <= 0) {
                throw new \RuntimeException('Milestone insert failed.');
            }

            if ($hasWorkLinks) {
                $this->replaceMilestoneWorkItemLinks($brandId, $projectId, $id, $workItemIds, $this->safeInt($context['external_user_id'] ?? 0, 0));
            }
            $this->addActivity($context, $projectId, 'milestone', $id, 'milestone_created', 'Milestone created: ' . $title, array('linked_work_items' => count($workItemIds)));
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS milestone create failed: ' . $e->getMessage());
            return $this->fail('Unable to create milestone.');
        }

        $createdMilestoneDetail = $this->getMilestoneDetail($context, $id);
        try {
            (new ProjectManagementNotificationService())->notifyMilestoneEvent(
                $context,
                is_array($createdMilestoneDetail['milestone'] ?? null) ? $createdMilestoneDetail['milestone'] : array()
            );
        } catch (\Throwable $ignore) {}
        return $this->ok($createdMilestoneDetail, 'Milestone created.');
    }

    public function updateMilestone(array $context, int $milestoneId, array $input): array
    {
        $brandId = $this->brandId($context);
        $row = $this->fetchOne('SELECT * FROM ' . $this->tableName('milestones') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $milestoneId));
        if (empty($row)) {
            return $this->fail('Milestone not found.');
        }

        $projectId = (int) ($row['project_id'] ?? 0);
        if (!$this->canProject($context, $projectId, 'milestones.manage')) {
            return $this->fail('You do not have permission to manage milestones in this project.');
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'milestones', 'Milestones');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        $lifecycleBlock = $this->projectLifecycleMutationBlockById($brandId, $projectId, 'Milestones');
        if ($lifecycleBlock !== null) {
            return $this->fail($lifecycleBlock);
        }
        $data = array('updated_at' => $this->now());
        if (array_key_exists('title', $input)) {
            $title = $this->safeString($input['title']);
            if ($title === '') {
                return $this->fail('Milestone title cannot be empty.');
            }
            $data['title'] = $title;
        }
        if (array_key_exists('description', $input)) {
            $data['description'] = $this->nullIfEmpty($input['description']);
        }

        if ($this->assignmentInputSupplied($input)) {
            $owner = $this->resolveProjectAssignee($context, $projectId, $input, false);
            if (empty($owner['success'])) {
                return $owner;
            }
            $ownerData = is_array($owner['data'] ?? null) ? $owner['data'] : array();
            $data['owner_user_id'] = $ownerData['owner_user_id'] ?? null;
            $data['owner_name'] = $ownerData['owner_name'] ?? null;
        }

        if (array_key_exists('status', $input)) {
            $status = $this->normalizeEnum($input['status']);
            if (!in_array($status, array('planned', 'in_progress', 'at_risk', 'delayed', 'completed', 'cancelled'), true)) {
                return $this->fail('Invalid milestone status.');
            }
            $data['status'] = $status;
            if ($status === 'completed') {
                $data['completed_at'] = $row['completed_at'] ?: $this->now();
                $data['progress'] = 100;
            } elseif ((string) ($row['status'] ?? '') === 'completed') {
                $data['completed_at'] = null;
            }
        }
        if (array_key_exists('health', $input)) {
            $health = $this->normalizeEnum($input['health']);
            if (!in_array($health, array('healthy', 'at_risk', 'delayed', 'blocked'), true)) {
                return $this->fail('Invalid milestone health.');
            }
            $data['health'] = $health;
        }
        if (array_key_exists('start_date', $input)) {
            $data['start_date'] = $this->dateOrNull($input['start_date']);
        }
        if (array_key_exists('due_date', $input)) {
            $data['due_date'] = $this->dateOrNull($input['due_date']);
        }

        $targetStart = array_key_exists('start_date', $data) ? $data['start_date'] : ($row['start_date'] ?? null);
        $targetDue = array_key_exists('due_date', $data) ? $data['due_date'] : ($row['due_date'] ?? null);
        if ($targetStart && $targetDue && $targetDue < $targetStart) {
            return $this->fail('Milestone due date cannot be before its start date.');
        }

        if (array_key_exists('progress', $input) && (($data['status'] ?? $row['status'] ?? '') !== 'completed')) {
            $data['progress'] = $this->clampInt($input['progress'], 0, 100, (int) ($row['progress'] ?? 0));
        }

        $hasWorkLinks = array_key_exists('work_item_ids', $input);
        $workItemIds = $this->normalizePositiveIdList($input['work_item_ids'] ?? array());
        if ($hasWorkLinks && !$this->tableExists($this->tableName('milestone_work_items'))) {
            return $this->fail('Milestone work-item linking schema is incomplete. Install the incremental PMS database patch for Milestone work-item linking.');
        }
        if ($hasWorkLinks) {
            $validation = $this->validateMilestoneWorkItemIds($context, $projectId, $workItemIds);
            if (empty($validation['success'])) {
                return $validation;
            }
        }
        $targetMilestoneStatus = (string) ($data['status'] ?? ($row['status'] ?? 'planned'));
        if ($targetMilestoneStatus === 'completed' && $this->tableExists($this->tableName('milestone_work_items'))) {
            $completionWorkItemIds = $hasWorkLinks ? $workItemIds : array_map(function ($link) {
                return (int) ($link['work_item_id'] ?? 0);
            }, $this->fetchAll(
                'SELECT work_item_id FROM ' . $this->tableName('milestone_work_items') . ' WHERE brand_id = ? AND milestone_id = ? ORDER BY id ASC',
                array($brandId, $milestoneId)
            ));
            $completionWorkItemIds = $this->normalizePositiveIdList($completionWorkItemIds);
            if (!empty($completionWorkItemIds)) {
                $completionValidation = $this->validateMilestoneCompletionScope($brandId, $projectId, $completionWorkItemIds);
                if (empty($completionValidation['success'])) {
                    return $completionValidation;
                }
            }
        }
        if (count($data) === 1 && !$hasWorkLinks) {
            return $this->fail('No milestone changes supplied.');
        }

        $this->beginTransaction();
        try {
            if (count($data) > 1) {
                $this->updateRows($this->tableName('milestones'), $data, array('id' => $milestoneId, 'brand_id' => $brandId));
            }
            if ($hasWorkLinks) {
                $this->replaceMilestoneWorkItemLinks($brandId, $projectId, $milestoneId, $workItemIds, $this->safeInt($context['external_user_id'] ?? 0, 0));
            }
            $this->addActivity(
                $context,
                $projectId,
                'milestone',
                $milestoneId,
                'milestone_updated',
                'Milestone updated: ' . (string) ($data['title'] ?? $row['title'] ?? 'Milestone'),
                array('changes' => array_keys($data), 'linked_work_items' => $hasWorkLinks ? count($workItemIds) : null)
            );
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS milestone update failed: ' . $e->getMessage());
            return $this->fail('Unable to update milestone.');
        }

        $updatedMilestoneDetail = $this->getMilestoneDetail($context, $milestoneId);
        try {
            (new ProjectManagementNotificationService())->notifyMilestoneEvent(
                $context,
                is_array($updatedMilestoneDetail['milestone'] ?? null) ? $updatedMilestoneDetail['milestone'] : array(),
                $row
            );
        } catch (\Throwable $ignore) {}
        return $this->ok($updatedMilestoneDetail, 'Milestone updated.');
    }

    public function getMeetings(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $projectIds = $this->getReadableProjectIds($context);
        if (empty($projectIds)) {
            return array();
        }
        $requestedProjectId = $this->safeInt($filters['project_id'] ?? 0, 0);
        if ($requestedProjectId > 0 && !in_array($requestedProjectId, $projectIds, true)) {
            return array();
        }
        $limit = $this->safeLimit($filters['limit'] ?? 80, 80, 250);
        $where = array('mt.brand_id = ?', 'mt.project_id IN (' . implode(',', array_fill(0, count($projectIds), '?')) . ')');
        $params = array($brandId);
        $params = array_merge($params, $projectIds);
        $this->appendEqualsFilter($where, $params, $filters, 'project_id', 'mt.project_id');
        $this->appendEqualsFilter($where, $params, $filters, 'meeting_id', 'mt.id');
        $this->appendEqualsFilter($where, $params, $filters, 'id', 'mt.id');
        $this->appendEqualsFilter($where, $params, $filters, 'status', 'mt.status');
        $this->appendEqualsFilter($where, $params, $filters, 'meeting_type', 'mt.meeting_type');
        $this->appendLikeFilter($where, $params, $filters, 'search', array('mt.title', 'mt.agenda', 'mt.minutes', 'mt.decisions', 'p.title', 'mt.created_by_name'));

        $rows = $this->fetchAll(
            'SELECT mt.*, p.title AS project_title, p.project_code, p.template_key, t.template_name,
                    (SELECT COUNT(*) FROM ' . $this->tableName('meeting_attendees') . ' ma2 WHERE ma2.meeting_id = mt.id AND ma2.brand_id = mt.brand_id) AS attendee_count,
                    (SELECT COUNT(*) FROM ' . $this->tableName('meeting_actions') . ' ma WHERE ma.meeting_id = mt.id AND ma.brand_id = mt.brand_id) AS action_count,
                    (SELECT COUNT(*) FROM ' . $this->tableName('meeting_actions') . " ma WHERE ma.meeting_id = mt.id AND ma.brand_id = mt.brand_id AND ma.status NOT IN ('done','converted','cancelled')) AS open_action_count," .
                    '(SELECT COUNT(*) FROM ' . $this->tableName('meeting_actions') . " ma WHERE ma.meeting_id = mt.id AND ma.brand_id = mt.brand_id AND ma.due_date IS NOT NULL AND ma.due_date < CURDATE() AND ma.status NOT IN ('done','converted','cancelled')) AS overdue_action_count," .
                    '(SELECT COUNT(*) FROM ' . $this->tableName('meeting_actions') . " ma WHERE ma.meeting_id = mt.id AND ma.brand_id = mt.brand_id AND ma.work_item_id IS NOT NULL) AS converted_action_count
             FROM " . $this->tableName('meetings') . ' mt
             INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = mt.project_id AND p.brand_id = mt.brand_id AND p.deleted_at IS NULL
             LEFT JOIN ' . $this->tableName('templates') . ' t ON t.template_key = p.template_key
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY mt.scheduled_at IS NULL ASC, mt.scheduled_at DESC, mt.id DESC LIMIT ' . $limit,
            $params
        );

        foreach ($rows as &$row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['project_id'] = (int) ($row['project_id'] ?? 0);
            $row['duration_minutes'] = (int) ($row['duration_minutes'] ?? 30);
            $row['attendee_count'] = (int) ($row['attendee_count'] ?? 0);
            $row['action_count'] = (int) ($row['action_count'] ?? 0);
            $row['open_action_count'] = (int) ($row['open_action_count'] ?? 0);
            $row['overdue_action_count'] = (int) ($row['overdue_action_count'] ?? 0);
            $row['converted_action_count'] = (int) ($row['converted_action_count'] ?? 0);
            $row['sprint_id'] = isset($row['sprint_id']) ? (int) $row['sprint_id'] : 0;
            $row['ceremony_data'] = isset($row['ceremony_data_json']) ? $this->jsonDecode($row['ceremony_data_json']) : array();
        }
        unset($row);

        return $rows;
    }

    public function getMeetingDetail(array $context, int $meetingId): array
    {
        if ($meetingId <= 0) {
            return array();
        }

        $brandId = $this->brandId($context);
        $rows = $this->getMeetings($context, array('meeting_id' => $meetingId, 'limit' => 1));
        if (empty($rows)) {
            return array();
        }

        $meeting = $rows[0];
        $projectId = (int) ($meeting['project_id'] ?? 0);
        $attendees = $this->fetchAll(
            'SELECT id, meeting_id, user_id, display_name, email, attendance_status, created_at
             FROM ' . $this->tableName('meeting_attendees') . '
             WHERE brand_id = ? AND meeting_id = ? ORDER BY display_name ASC, id ASC',
            array($brandId, $meetingId)
        );
        foreach ($attendees as &$attendee) {
            $attendee['id'] = (int) ($attendee['id'] ?? 0);
            $attendee['meeting_id'] = (int) ($attendee['meeting_id'] ?? 0);
            $attendee['user_id'] = isset($attendee['user_id']) ? (int) $attendee['user_id'] : 0;
        }
        unset($attendee);

        $actions = $this->fetchAll(
            'SELECT ma.*, wi.item_code AS work_item_code, wi.title AS work_item_title, wi.status AS work_item_status
             FROM ' . $this->tableName('meeting_actions') . ' ma
             LEFT JOIN ' . $this->tableName('work_items') . ' wi ON wi.id = ma.work_item_id AND wi.brand_id = ma.brand_id AND wi.deleted_at IS NULL
             WHERE ma.brand_id = ? AND ma.meeting_id = ?
             ORDER BY CASE WHEN ma.status IN (\'done\',\'converted\',\'cancelled\') THEN 1 ELSE 0 END ASC,
                      ma.due_date IS NULL ASC, ma.due_date ASC, ma.id DESC',
            array($brandId, $meetingId)
        );
        foreach ($actions as &$action) {
            $action['id'] = (int) ($action['id'] ?? 0);
            $action['meeting_id'] = (int) ($action['meeting_id'] ?? 0);
            $action['project_id'] = (int) ($action['project_id'] ?? 0);
            $action['work_item_id'] = isset($action['work_item_id']) ? (int) $action['work_item_id'] : 0;
            $action['owner_user_id'] = isset($action['owner_user_id']) ? (int) $action['owner_user_id'] : 0;
        }
        unset($action);

        $sprint = array();
        if (!empty($meeting['sprint_id']) && $this->tableExists($this->tableName('sprints'))) {
            $sprintRow = $this->fetchOne('SELECT * FROM '.$this->tableName('sprints').' WHERE brand_id=? AND project_id=? AND id=? LIMIT 1',array($brandId,$projectId,(int)$meeting['sprint_id']));
            if (!empty($sprintRow)) $sprint = $this->normalizeSprintRow($sprintRow);
        }

        // The standalone Meetings page can only gate on module permissions unless
        // the per-project effective permissions travel with the detail payload.
        $canManage = $projectId > 0 && $this->canProject($context, $projectId, 'meetings.manage');
        $lifecycleBlock = $this->projectLifecycleMutationBlockById($brandId, $projectId, 'Meetings');

        return array(
            'meeting' => $meeting,
            'can_manage' => $canManage && $lifecycleBlock === null,
            'can_convert_action' => $canManage && $lifecycleBlock === null && $projectId > 0 && $this->canProject($context, $projectId, 'work_items.create'),
            'project_locked' => $lifecycleBlock !== null,
            'project_locked_reason' => (string) $lifecycleBlock,
            'sprint' => $sprint,
            'ceremony_data' => is_array($meeting['ceremony_data'] ?? null) ? $meeting['ceremony_data'] : array(),
            'attendees' => $attendees,
            'actions' => $actions,
            'members' => $projectId > 0 ? $this->getProjectAssignableMembers($context, $projectId) : array(),
            'configuration' => $projectId > 0 ? $this->getProjectRuntimeConfiguration($context, $projectId) : array(),
            'documents' => $this->getDocuments($context, array('meeting_id' => $meetingId, 'limit' => 50)),
            'activity' => $this->getActivity($context, array('project_id' => $projectId, 'limit' => 30)),
        );
    }

    public function createMeeting(array $context, array $input): array
    {
        $brandId = $this->brandId($context);
        $projectId = $this->safeInt($input['project_id'] ?? 0, 0);
        $title = $this->safeString($input['title'] ?? '');
        if ($projectId <= 0 || $title === '') {
            return $this->fail('Project and meeting title are required.');
        }

        if (!$this->canProject($context, $projectId, 'meetings.manage')) {
            return $this->fail('You do not have permission to manage meetings in this project.');
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'meetings', 'Meetings');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        $lifecycleBlock = $this->projectLifecycleMutationBlockById($brandId, $projectId, 'Meetings');
        if ($lifecycleBlock !== null) {
            return $this->fail($lifecycleBlock);
        }

        $projectDetail = $this->getProjectDetail($context, $projectId);
        if (empty($projectDetail['project'])) {
            return $this->fail('Project not found.');
        }

        $status = $this->normalizeMeetingStatus($input['status'] ?? 'scheduled');
        if ($status === '') {
            return $this->fail('Invalid meeting status.');
        }
        $projectConfig = $this->getProjectRuntimeConfiguration($context, $projectId);
        $meetingType = $this->safeString($input['meeting_type'] ?? 'General Meeting') ?: 'General Meeting';
        if (!$this->isAllowedProjectMeetingType($projectConfig, $meetingType)) {
            return $this->fail('This meeting type is not enabled for the project.');
        }
        $duration = $this->clampInt($input['duration_minutes'] ?? 30, 5, 1440, 30);
        $attendeeIds = $this->normalizePositiveIdList($input['attendee_member_ids'] ?? ($input['attendees'] ?? array()));
        $validatedAttendees = $this->validateMeetingAttendeeMemberIds($context, $projectId, $attendeeIds);
        if (empty($validatedAttendees['success'])) {
            return $validatedAttendees;
        }
        $attendeeMembers = is_array($validatedAttendees['data']['members'] ?? null) ? $validatedAttendees['data']['members'] : array();
        $selectableMembers = is_array($validatedAttendees['data']['selectable'] ?? null) ? $validatedAttendees['data']['selectable'] : array();
        $agileContext = $this->resolveMeetingAgileContext($brandId,$projectId,$meetingType,$projectConfig,$input);
        if (empty($agileContext['success'])) {
            return $agileContext;
        }
        $agileMeetingData = is_array($agileContext['data'] ?? null) ? $agileContext['data'] : array();

        $id = 0;
        $this->beginTransaction();
        try {
            $meetingData = array(
                'brand_id' => $brandId,
                'project_id' => $projectId,
                'title' => $title,
                'meeting_type' => $meetingType,
                'agenda' => $this->nullIfEmpty($input['agenda'] ?? ''),
                'minutes' => $this->nullIfEmpty($input['minutes'] ?? ''),
                'decisions' => $this->nullIfEmpty($input['decisions'] ?? ''),
                'scheduled_at' => $this->dateTimeOrNull($input['scheduled_at'] ?? null),
                'duration_minutes' => $duration,
                'status' => $status,
                'created_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
                'created_by_name' => $this->safeString($context['display_name'] ?? 'ERP User'),
                'created_at' => $this->now(),
            );
            if ($this->columnExists($this->tableName('meetings'),'sprint_id')) {
                $meetingData['sprint_id'] = !empty($agileMeetingData['sprint_id']) ? (int)$agileMeetingData['sprint_id'] : null;
            }
            if ($this->columnExists($this->tableName('meetings'),'ceremony_data_json')) {
                $meetingData['ceremony_data_json'] = $this->jsonEncode(is_array($agileMeetingData['ceremony_data'] ?? null) ? $agileMeetingData['ceremony_data'] : array());
            }
            $id = $this->insertRow($this->tableName('meetings'), $meetingData);
            if ($id <= 0) {
                throw new \RuntimeException('Meeting insert failed.');
            }

            $this->replaceMeetingAttendees($brandId, $id, $attendeeMembers, $selectableMembers);
            $this->addActivity($context, $projectId, 'meeting', $id, 'meeting_created', 'Meeting created: ' . $title, array('meeting_type' => $meetingType, 'attendee_count' => count($attendeeMembers)));
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS meeting create failed: ' . $e->getMessage());
            return $this->fail('Unable to create meeting.');
        }

        return $this->ok($this->getMeetingDetail($context, $id), 'Meeting created.');
    }

    public function updateMeeting(array $context, int $meetingId, array $input): array
    {
        $brandId = $this->brandId($context);
        $detail = $this->getMeetingDetail($context, $meetingId);
        if (empty($detail['meeting'])) {
            return $this->fail('Meeting not found.');
        }

        $meeting = $detail['meeting'];
        $projectId = (int) ($meeting['project_id'] ?? 0);
        if (!$this->canProject($context, $projectId, 'meetings.manage')) {
            return $this->fail('You do not have permission to manage meetings in this project.');
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'meetings', 'Meetings');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        $lifecycleBlock = $this->projectLifecycleMutationBlockById($brandId, $projectId, 'Meetings');
        if ($lifecycleBlock !== null) {
            return $this->fail($lifecycleBlock);
        }
        if (array_key_exists('project_id', $input) && (int) $input['project_id'] !== $projectId) {
            return $this->fail('Meeting project cannot be changed after creation.');
        }

        $projectConfig = $this->getProjectRuntimeConfiguration($context, $projectId);
        if (array_key_exists('meeting_type', $input)
            && strcasecmp($this->safeString($input['meeting_type']), $this->safeString($meeting['meeting_type'] ?? '')) !== 0
            && !$this->isAllowedProjectMeetingType($projectConfig, $this->safeString($input['meeting_type']))) {
            return $this->fail('This meeting type is not enabled for the project.');
        }
        $data = array('updated_at' => $this->now());
        foreach (array('title', 'meeting_type', 'agenda', 'minutes', 'decisions') as $field) {
            if (!array_key_exists($field, $input)) {
                continue;
            }
            if ($field === 'title' && $this->safeString($input[$field]) === '') {
                return $this->fail('Meeting title is required.');
            }
            $data[$field] = $field === 'title' || $field === 'meeting_type'
                ? $this->safeString($input[$field])
                : $this->nullIfEmpty($input[$field]);
        }
        if (array_key_exists('scheduled_at', $input)) {
            $data['scheduled_at'] = $this->dateTimeOrNull($input['scheduled_at']);
        }
        if (array_key_exists('duration_minutes', $input)) {
            $data['duration_minutes'] = $this->clampInt($input['duration_minutes'], 5, 1440, 30);
        }
        if (array_key_exists('status', $input)) {
            $status = $this->normalizeMeetingStatus($input['status']);
            if ($status === '') {
                return $this->fail('Invalid meeting status.');
            }
            $data['status'] = $status;
        }

        $hasAttendees = array_key_exists('attendee_member_ids', $input) || array_key_exists('attendees', $input);
        $attendeeMembers = array();
        $selectableMembers = array();
        if ($hasAttendees) {
            $attendeeIds = $this->normalizePositiveIdList($input['attendee_member_ids'] ?? ($input['attendees'] ?? array()));
            $validatedAttendees = $this->validateMeetingAttendeeMemberIds($context, $projectId, $attendeeIds);
            if (empty($validatedAttendees['success'])) {
                return $validatedAttendees;
            }
            $attendeeMembers = is_array($validatedAttendees['data']['members'] ?? null) ? $validatedAttendees['data']['members'] : array();
            $selectableMembers = is_array($validatedAttendees['data']['selectable'] ?? null) ? $validatedAttendees['data']['selectable'] : array();
        }
        $targetMeetingType = (string)($data['meeting_type'] ?? ($meeting['meeting_type'] ?? 'General Meeting'));
        $agileInput = $input;
        if (!array_key_exists('sprint_id',$agileInput)) $agileInput['sprint_id'] = (int)($meeting['sprint_id'] ?? 0);
        if (!array_key_exists('ceremony_data',$agileInput)) $agileInput['ceremony_data'] = is_array($meeting['ceremony_data'] ?? null) ? $meeting['ceremony_data'] : array();
        $agileContext = $this->resolveMeetingAgileContext($brandId,$projectId,$targetMeetingType,$projectConfig,$agileInput);
        if (empty($agileContext['success'])) return $agileContext;
        $agileMeetingData = is_array($agileContext['data'] ?? null) ? $agileContext['data'] : array();
        if ($this->columnExists($this->tableName('meetings'),'sprint_id')) $data['sprint_id'] = !empty($agileMeetingData['sprint_id']) ? (int)$agileMeetingData['sprint_id'] : null;
        if ($this->columnExists($this->tableName('meetings'),'ceremony_data_json')) $data['ceremony_data_json'] = $this->jsonEncode(is_array($agileMeetingData['ceremony_data'] ?? null) ? $agileMeetingData['ceremony_data'] : array());

        $this->beginTransaction();
        try {
            $this->updateRows($this->tableName('meetings'), $data, array('brand_id' => $brandId, 'id' => $meetingId));
            if ($hasAttendees) {
                $this->replaceMeetingAttendees($brandId, $meetingId, $attendeeMembers, $selectableMembers);
            }
            $this->addActivity($context, $projectId, 'meeting', $meetingId, 'meeting_updated', 'Meeting updated: ' . (string) ($data['title'] ?? $meeting['title'] ?? 'Meeting'), array('changes' => array_keys($data), 'attendee_count' => $hasAttendees ? count($attendeeMembers) : null));
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS meeting update failed: ' . $e->getMessage());
            return $this->fail('Unable to update meeting.');
        }

        $this->refreshMeetingFollowUpStatus($brandId, $meetingId);
        return $this->ok($this->getMeetingDetail($context, $meetingId), 'Meeting updated.');
    }

    public function createMeetingActionItem(array $context, array $input): array
    {
        $brandId = $this->brandId($context);
        $meetingId = $this->safeInt($input['meeting_id'] ?? 0, 0);
        $title = $this->safeString($input['title'] ?? '');
        if ($meetingId <= 0 || $title === '') {
            return $this->fail('Meeting and action title are required.');
        }

        $meetingDetail = $this->getMeetingDetail($context, $meetingId);
        if (empty($meetingDetail['meeting'])) {
            return $this->fail('Meeting not found.');
        }
        $meeting = $meetingDetail['meeting'];
        $projectId = (int) ($meeting['project_id'] ?? 0);
        if (!$this->canProject($context, $projectId, 'meetings.manage')) {
            return $this->fail('You do not have permission to manage meeting actions in this project.');
        }
        $lifecycleBlock = $this->projectLifecycleMutationBlockById($brandId, $projectId, 'Meeting action items');
        if ($lifecycleBlock !== null) {
            return $this->fail($lifecycleBlock);
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'meetings', 'Meetings');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        if (!empty($input['project_id']) && (int) $input['project_id'] !== $projectId) {
            return $this->fail('Action item project must match its meeting project.');
        }

        $assignee = $this->resolveProjectAssignee($context, $projectId, $input, false);
        if (empty($assignee['success'])) {
            return $assignee;
        }
        $assigneeData = is_array($assignee['data'] ?? null) ? $assignee['data'] : array();
        $status = $this->normalizeMeetingActionStatus($input['status'] ?? 'open');
        if ($status === '') {
            return $this->fail('Invalid meeting action status.');
        }

        $id = $this->insertRow($this->tableName('meeting_actions'), array(
            'brand_id' => $brandId,
            'meeting_id' => $meetingId,
            'project_id' => $projectId,
            'work_item_id' => null,
            'title' => $title,
            'description' => $this->nullIfEmpty($input['description'] ?? ''),
            'priority' => $this->normalizeMeetingActionPriority($input['priority'] ?? 'normal'),
            'owner_user_id' => $assigneeData['owner_user_id'] ?? null,
            'owner_name' => $assigneeData['owner_name'] ?? null,
            'due_date' => $this->dateOrNull($input['due_date'] ?? null),
            'status' => $status,
            'created_at' => $this->now(),
        ));

        if ($id <= 0) {
            return $this->fail('Unable to create meeting action item.');
        }

        $this->addActivity($context, $projectId, 'meeting_action', $id, 'meeting_action_created', 'Meeting action item created: ' . $title, array('meeting_id' => $meetingId, 'owner_name' => $assigneeData['owner_name'] ?? null));
        $this->refreshMeetingFollowUpStatus($brandId, $meetingId);
        $createdAction = $this->fetchOne('SELECT * FROM ' . $this->tableName('meeting_actions') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $id));
        try { (new ProjectManagementNotificationService())->notifyMeetingActionAssignment($context, $createdAction); } catch (\Throwable $ignore) {}
        return $this->ok($this->getMeetingDetail($context, $meetingId), 'Action item created.');
    }

    public function updateMeetingActionItem(array $context, int $actionItemId, array $input): array
    {
        $brandId = $this->brandId($context);
        $action = $this->fetchOne('SELECT * FROM ' . $this->tableName('meeting_actions') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $actionItemId));
        if (empty($action)) {
            return $this->fail('Action item not found.');
        }
        if (!$this->canProject($context, (int) ($action['project_id'] ?? 0), 'meetings.manage')) {
            return $this->fail('You do not have permission to manage meeting actions in this project.');
        }
        if (!empty($action['work_item_id']) && array_key_exists('status', $input) && $this->normalizeMeetingActionStatus($input['status']) !== 'converted') {
            return $this->fail('Converted action status is controlled by its linked work item.');
        }

        $projectId = (int) ($action['project_id'] ?? 0);
        $lifecycleBlock = $this->projectLifecycleMutationBlockById($brandId, $projectId, 'Meeting action items');
        if ($lifecycleBlock !== null) {
            return $this->fail($lifecycleBlock);
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'meetings', 'Meetings');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        $meetingId = (int) ($action['meeting_id'] ?? 0);
        $data = array('updated_at' => $this->now());
        foreach (array('title', 'description') as $field) {
            if (array_key_exists($field, $input)) {
                if ($field === 'title' && $this->safeString($input[$field]) === '') {
                    return $this->fail('Action item title is required.');
                }
                $data[$field] = $field === 'title' ? $this->safeString($input[$field]) : $this->nullIfEmpty($input[$field]);
            }
        }
        if (array_key_exists('priority', $input)) {
            $data['priority'] = $this->normalizeMeetingActionPriority($input['priority']);
        }
        if (array_key_exists('due_date', $input)) {
            $data['due_date'] = $this->dateOrNull($input['due_date']);
        }
        if (array_key_exists('status', $input)) {
            $status = $this->normalizeMeetingActionStatus($input['status']);
            if ($status === '') {
                return $this->fail('Invalid meeting action status.');
            }
            $data['status'] = $status;
        }
        if ($this->assignmentInputSupplied($input)) {
            $assignee = $this->resolveProjectAssignee($context, $projectId, $input, false);
            if (empty($assignee['success'])) {
                return $assignee;
            }
            $assigneeData = is_array($assignee['data'] ?? null) ? $assignee['data'] : array();
            $data['owner_user_id'] = $assigneeData['owner_user_id'] ?? null;
            $data['owner_name'] = $assigneeData['owner_name'] ?? null;
        }

        $this->updateRows($this->tableName('meeting_actions'), $data, array('brand_id' => $brandId, 'id' => $actionItemId));
        $this->addActivity($context, $projectId, 'meeting_action', $actionItemId, 'meeting_action_updated', 'Meeting action item updated: ' . (string) ($data['title'] ?? $action['title'] ?? 'Action'), array('changes' => array_keys($data), 'meeting_id' => $meetingId));
        $this->refreshMeetingFollowUpStatus($brandId, $meetingId);
        $updatedAction = $this->fetchOne('SELECT * FROM ' . $this->tableName('meeting_actions') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $actionItemId));
        try { (new ProjectManagementNotificationService())->notifyMeetingActionAssignment($context, $updatedAction, $action); } catch (\Throwable $ignore) {}
        return $this->ok($this->getMeetingDetail($context, $meetingId), 'Action item updated.');
    }

    public function convertMeetingActionToWorkItem(array $context, int $actionItemId): array
    {
        $brandId = $this->brandId($context);
        $action = $this->fetchOne('SELECT * FROM ' . $this->tableName('meeting_actions') . ' WHERE brand_id = ? AND id = ?', array($brandId, $actionItemId));
        if (empty($action)) {
            return $this->fail('Action item not found.');
        }
        if (!empty($action['work_item_id'])) {
            return $this->ok(array('work_item_id' => (int) $action['work_item_id'], 'meeting_id' => (int) $action['meeting_id']), 'Action item already has a linked work item.');
        }
        if (in_array(strtolower((string) ($action['status'] ?? 'open')), array('done', 'cancelled'), true)) {
            return $this->fail('Completed or cancelled action items do not need conversion.');
        }
        $projectId = (int) ($action['project_id'] ?? 0);
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'meetings', 'Meetings');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        if (!$this->canProject($context, $projectId, 'work_items.create')) {
            return $this->fail('You do not have permission to convert this meeting action into project work.');
        }

        $meeting = $this->fetchOne(
            'SELECT mt.title AS meeting_title, mt.decisions AS meeting_decisions, mt.minutes AS meeting_minutes, p.template_key, COALESCE(bts.board_columns_json, t.board_columns_json) AS board_columns_json
             FROM ' . $this->tableName('meetings') . ' mt
             INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = mt.project_id AND p.brand_id = mt.brand_id AND p.deleted_at IS NULL
             LEFT JOIN ' . $this->tableName('templates') . ' t ON t.template_key = p.template_key
             LEFT JOIN ' . $this->tableName('brand_template_settings') . ' bts ON bts.brand_id = mt.brand_id AND bts.template_key = p.template_key
             WHERE mt.brand_id = ? AND mt.id = ? LIMIT 1',
            array($brandId, (int) ($action['meeting_id'] ?? 0))
        );
        $columns = $this->jsonDecode($meeting['board_columns_json'] ?? '[]');
        $initialStatus = !empty($columns) ? $this->safeString($columns[0]) : 'To Do';
        if ($initialStatus === '') {
            $initialStatus = 'To Do';
        }
        $description = $this->safeString($action['description'] ?? '');
        if ($description === '') {
            $description = 'Action captured during meeting: ' . (string) ($meeting['meeting_title'] ?? 'Project Meeting') . '.';
        }

        $result = $this->createWorkItem($context, array(
            'project_id' => (int) $action['project_id'],
            'title' => (string) $action['title'],
            'work_type' => 'Meeting Action',
            'status' => $initialStatus,
            'priority' => $this->meetingActionPriorityToWorkPriority((string) ($action['priority'] ?? 'normal')),
            'owner_user_id' => $action['owner_user_id'] ?? null,
            'owner_name' => $action['owner_name'] ?? '',
            'due_date' => $action['due_date'] ?? null,
            'description' => $description,
            'type_fields' => array(
                'source' => 'meeting_action',
                'meeting_id' => (int) ($action['meeting_id'] ?? 0),
                'meeting_action_id' => $actionItemId,
                'meeting_title' => (string) ($meeting['meeting_title'] ?? ''),
                'meeting' => (string) ($meeting['meeting_title'] ?? ''),
                'action_context' => (string) ($action['title'] ?? ''),
                'meeting_note' => (string) (($meeting['meeting_decisions'] ?? '') ?: ($meeting['meeting_minutes'] ?? '')),
            ),
        ));

        if (empty($result['success'])) {
            return $result;
        }

        $workItemId = (int) ($result['data']['work_item']['id'] ?? 0);
        if ($workItemId > 0) {
            $this->updateRows($this->tableName('meeting_actions'), array('work_item_id' => $workItemId, 'status' => 'converted', 'updated_at' => $this->now()), array('brand_id' => $brandId, 'id' => $actionItemId));
            $this->addActivity($context, (int) $action['project_id'], 'meeting_action', $actionItemId, 'meeting_action_converted', 'Meeting action converted to work item: ' . (string) $action['title'], array('meeting_id' => (int) $action['meeting_id'], 'work_item_id' => $workItemId));
        }
        $this->refreshMeetingFollowUpStatus($brandId, (int) ($action['meeting_id'] ?? 0));

        return $this->ok(array('work_item_id' => $workItemId, 'meeting_id' => (int) ($action['meeting_id'] ?? 0)), 'Action item converted to work item.');
    }

    private function isAgileCeremonyType(string $meetingType): bool
    {
        foreach ($this->agileMeetingTypes() as $type) {
            if (strcasecmp(trim($meetingType),trim($type))===0) return true;
        }
        return false;
    }

    private function resolveMeetingAgileContext(int $brandId, int $projectId, string $meetingType, array $projectConfig, array $input): array
    {
        if (!$this->isAgileCeremonyType($meetingType)) {
            return $this->ok(array('sprint_id'=>0,'ceremony_data'=>array()),'Standard meeting context.');
        }
        if (empty($projectConfig['feature_flags']['agile_scrum'])) {
            return $this->fail('Agile ceremony meeting types require Agile / Scrum to be enabled for the project.');
        }
        if (!$this->agileTablesReady()) {
            return $this->fail('Agile database schema is incomplete. Install the incremental PMS database patch for Agile.');
        }
        $sprintId=$this->safeInt($input['sprint_id']??0,0);
        $requiresSprint=strcasecmp($meetingType,'Backlog Refinement')!==0;
        if ($requiresSprint && $sprintId<=0) {
            return $this->fail($meetingType.' requires a linked Sprint.');
        }
        if ($sprintId>0) {
            $sprint=$this->fetchOne('SELECT id,status FROM '.$this->tableName('sprints').' WHERE brand_id=? AND project_id=? AND id=? LIMIT 1',array($brandId,$projectId,$sprintId));
            if (empty($sprint)) return $this->fail('The selected Sprint does not belong to this project.');
            $status=(string)($sprint['status']??'planned');
            if (strcasecmp($meetingType,'Sprint Planning')===0 && $status!=='planned') return $this->fail('Sprint Planning must link to a planned Sprint.');
            if (strcasecmp($meetingType,'Daily Standup')===0 && $status!=='active') return $this->fail('Daily Standup must link to the active Sprint.');
            if (strcasecmp($meetingType,'Retrospective')===0 && !in_array($status,array('active','completed'),true)) return $this->fail('Retrospective must link to an active or completed Sprint.');
            if (strcasecmp($meetingType,'Sprint Review')===0 && !in_array($status,array('active','completed'),true)) return $this->fail('Sprint Review must link to an active or completed Sprint.');
        }
        $raw=is_array($input['ceremony_data']??null)?$input['ceremony_data']:array();
        $allowed=array('planning_notes','capacity_notes','yesterday','today','blockers','refinement_notes','stories_to_clarify','demo_notes','stakeholder_feedback','went_well','didnt_go_well','improvements');
        $data=array();
        foreach($allowed as $key){if(array_key_exists($key,$raw)){$value=$this->safeString($raw[$key]);if($value!=='')$data[$key]=$value;}}
        return $this->ok(array('sprint_id'=>$sprintId,'ceremony_data'=>$data),'Agile ceremony context validated.');
    }

    private function normalizeMeetingStatus($value): string
    {
        $status = $this->normalizeEnum($value);
        $allowed = array('scheduled', 'in_progress', 'completed', 'follow_up_due', 'cancelled');
        return in_array($status, $allowed, true) ? $status : '';
    }

    private function normalizeMeetingActionStatus($value): string
    {
        $status = $this->normalizeEnum($value);
        $allowed = array('open', 'in_progress', 'done', 'converted', 'cancelled');
        return in_array($status, $allowed, true) ? $status : '';
    }

    private function normalizeMeetingActionPriority($value): string
    {
        $priority = $this->normalizeEnum($value);
        $allowed = array('critical', 'high', 'normal', 'low');
        return in_array($priority, $allowed, true) ? $priority : 'normal';
    }

    private function meetingActionPriorityToWorkPriority(string $priority): string
    {
        $priority = $this->normalizeMeetingActionPriority($priority);
        return ucfirst($priority);
    }

    private function validateMeetingAttendeeMemberIds(array $context, int $projectId, array $memberIds): array
    {
        if (empty($memberIds)) {
            // Still report who the picker could have offered, so an empty selection
            // clears only selectable attendees and leaves historical ones intact.
            return $this->ok(
                array('members' => array(), 'selectable' => $this->getProjectAssignableMembers($context, $projectId)),
                'No meeting attendees selected.'
            );
        }

        $members = $this->getProjectAssignableMembers($context, $projectId);
        $memberMap = array();
        foreach ($members as $member) {
            $id = (int) ($member['project_member_id'] ?? ($member['member_id'] ?? 0));
            if ($id > 0) {
                $memberMap[$id] = $member;
            }
        }

        $selected = array();
        foreach ($memberIds as $memberId) {
            $memberId = (int) $memberId;
            if (!isset($memberMap[$memberId])) {
                return $this->fail('Every attendee must be an active member of the selected project.');
            }
            $selected[] = $memberMap[$memberId];
        }

        return $this->ok(array('members' => $selected, 'selectable' => array_values($memberMap)), 'Meeting attendees validated.');
    }

    /**
     * The attendee picker can only offer people who are still active project
     * members, so a blind delete-and-reinsert silently erased historical
     * attendees (removed members, and rows stored without an ERP user_id) every
     * time an unrelated field such as the minutes was edited. Only rows the
     * picker could actually represent are replaced; the rest are retained, as is
     * each attendee's recorded attendance_status.
     */
    private function replaceMeetingAttendees(int $brandId, int $meetingId, array $members, array $selectableMembers = array()): void
    {
        $existing = $this->fetchAll(
            'SELECT id, user_id, display_name, attendance_status FROM ' . $this->tableName('meeting_attendees') . ' WHERE brand_id = ? AND meeting_id = ?',
            array($brandId, $meetingId)
        );

        $selectableUserIds = array();
        $selectableNames = array();
        foreach ($selectableMembers as $member) {
            $userId = (int) ($member['user_id'] ?? 0);
            if ($userId > 0) {
                $selectableUserIds[$userId] = true;
            }
            $name = strtolower(trim((string) ($member['display_name'] ?? '')));
            if ($name !== '') {
                $selectableNames[$name] = true;
            }
        }

        $priorStatus = array();
        foreach ($existing as $row) {
            $userId = (int) ($row['user_id'] ?? 0);
            $name = strtolower(trim((string) ($row['display_name'] ?? '')));
            $key = $userId > 0 ? 'u:' . $userId : 'n:' . $name;
            $priorStatus[$key] = (string) ($row['attendance_status'] ?? 'invited');

            $representable = ($userId > 0 && isset($selectableUserIds[$userId]))
                || ($userId <= 0 && $name !== '' && isset($selectableNames[$name]));
            if (empty($selectableMembers) || $representable) {
                $this->deleteRows($this->tableName('meeting_attendees'), array('brand_id' => $brandId, 'id' => (int) ($row['id'] ?? 0)));
            }
        }

        foreach ($members as $member) {
            $userId = !empty($member['user_id']) ? (int) $member['user_id'] : 0;
            $name = $this->safeString($member['display_name'] ?? 'Project Member') ?: 'Project Member';
            $key = $userId > 0 ? 'u:' . $userId : 'n:' . strtolower(trim($name));
            $this->insertRow($this->tableName('meeting_attendees'), array(
                'brand_id' => $brandId,
                'meeting_id' => $meetingId,
                'user_id' => $userId > 0 ? $userId : null,
                'display_name' => $name,
                'email' => $this->nullIfEmpty($member['email'] ?? ''),
                'attendance_status' => isset($priorStatus[$key]) && $priorStatus[$key] !== '' ? $priorStatus[$key] : 'invited',
                'created_at' => $this->now(),
            ));
        }
    }

    private function refreshMeetingFollowUpStatus(int $brandId, int $meetingId): void
    {
        if ($meetingId <= 0) {
            return;
        }
        $meeting = $this->fetchOne('SELECT status FROM ' . $this->tableName('meetings') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $meetingId));
        if (empty($meeting)) {
            return;
        }
        $status = strtolower((string) ($meeting['status'] ?? ''));
        if (!in_array($status, array('completed', 'follow_up_due'), true)) {
            return;
        }
        $pending = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('meeting_actions') . " WHERE brand_id = ? AND meeting_id = ? AND status NOT IN ('done','converted','cancelled')",
            array($brandId, $meetingId),
            0
        );
        $next = $pending > 0 ? 'follow_up_due' : 'completed';
        if ($next !== $status) {
            $this->updateRows($this->tableName('meetings'), array('status' => $next, 'updated_at' => $this->now()), array('brand_id' => $brandId, 'id' => $meetingId));
        }
    }

    /**
     * @param array<string,mixed>|null $meta Receives row_limit / total / truncated.
     */
    public function getTimesheets(array $context, array $filters = array(), array &$meta = null): array
    {
        $meta = array('row_limit' => 0, 'total' => 0, 'returned' => 0, 'truncated' => false);
        $brandId = $this->brandId($context);
        $projectIds = $this->getReadableProjectIds($context);
        if (empty($projectIds)) {
            return array();
        }
        $requestedProjectId = $this->safeInt($filters['project_id'] ?? 0, 0);
        if ($requestedProjectId > 0 && !in_array($requestedProjectId, $projectIds, true)) {
            return array();
        }
        // The register is capped at 250 rows for the on-screen table. An export
        // must not silently ship a clipped file, so it is allowed a much larger
        // ceiling while still remaining bounded.
        $isExport = !empty($filters['export']) && !in_array((string) $filters['export'], array('0', 'false', 'no'), true);
        $limit = $isExport
            ? $this->safeLimit($filters['limit'] ?? 5000, 5000, 5000)
            : $this->safeLimit($filters['limit'] ?? 120, 120, 250);
        $where = array('ts.brand_id = ?', 'ts.project_id IN (' . implode(',', array_fill(0, count($projectIds), '?')) . ')');
        $params = array($brandId);
        $params = array_merge($params, $projectIds);
        $this->appendEqualsFilter($where, $params, $filters, 'project_id', 'ts.project_id');
        $this->appendEqualsFilter($where, $params, $filters, 'work_item_id', 'ts.work_item_id');
        $this->appendEqualsFilter($where, $params, $filters, 'user_id', 'ts.user_id');
        $this->appendEqualsFilter($where, $params, $filters, 'status', 'ts.status');

        // A draft is unsubmitted personal time. Anyone holding timesheets.view on
        // a project could previously read every colleague's draft rows and their
        // free-text notes. Drafts are now visible only to their own author;
        // submitted, approved and rejected entries remain visible as before.
        $viewerUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $viewerName = strtolower(trim($this->safeString($context['display_name'] ?? '')));
        if ($viewerUserId > 0) {
            $where[] = "(LOWER(TRIM(COALESCE(ts.status,''))) <> 'draft' OR ts.user_id = ?)";
            $params[] = $viewerUserId;
        } elseif ($viewerName !== '') {
            $where[] = "(LOWER(TRIM(COALESCE(ts.status,''))) <> 'draft' OR LOWER(TRIM(COALESCE(ts.display_name,''))) = ?)";
            $params[] = $viewerName;
        } else {
            $where[] = "LOWER(TRIM(COALESCE(ts.status,''))) <> 'draft'";
        }

        $dateFrom = $this->dateOrNull($filters['date_from'] ?? null);
        $dateTo = $this->dateOrNull($filters['date_to'] ?? null);
        if ($dateFrom) {
            $where[] = 'ts.work_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo) {
            $where[] = 'ts.work_date <= ?';
            $params[] = $dateTo;
        }
        $search = $this->safeString($filters['search'] ?? '');
        if ($search !== '') {
            $where[] = '(ts.display_name LIKE ? OR ts.notes LIKE ? OR p.title LIKE ? OR p.project_code LIKE ? OR w.item_code LIKE ? OR w.title LIKE ?)';
            $like = '%' . $search . '%';
            for ($i = 0; $i < 6; $i++) {
                $params[] = $like;
            }
        }

        $rows = $this->fetchAll(
            'SELECT ts.*, p.title AS project_title, p.project_code, w.item_code, w.title AS work_item_title, w.estimate_text, w.logged_minutes
             FROM ' . $this->tableName('timesheets') . ' ts
             INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = ts.project_id AND p.brand_id = ts.brand_id AND p.deleted_at IS NULL
             LEFT JOIN ' . $this->tableName('work_items') . ' w ON w.id = ts.work_item_id AND w.brand_id = ts.brand_id AND w.deleted_at IS NULL
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY ts.work_date DESC, ts.created_at DESC, ts.id DESC LIMIT ' . $limit,
            $params
        );

        $total = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('timesheets') . ' ts'
            . ' INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = ts.project_id AND p.brand_id = ts.brand_id AND p.deleted_at IS NULL'
            . ' LEFT JOIN ' . $this->tableName('work_items') . ' w ON w.id = ts.work_item_id AND w.brand_id = ts.brand_id AND w.deleted_at IS NULL'
            . ' WHERE ' . implode(' AND ', $where),
            $params,
            0
        );
        $meta = array(
            'row_limit' => $limit,
            'total' => $total,
            'returned' => count($rows),
            'truncated' => $total > count($rows),
        );

        foreach ($rows as &$row) {
            $minutes = max(0, (int) ($row['minutes'] ?? 0));
            $row['hours'] = round($minutes / 60, 2);
            $row['is_own'] = $this->isOwnTimesheetIdentity(
                $context,
                $this->positiveIntOrNull($row['user_id'] ?? null),
                (string) ($row['display_name'] ?? '')
            );
            // Separation of duties: reviewTimesheet() rejects self-review, so the
            // capability flag must not advertise it either. Without the is_own
            // guard the Approve/Reject buttons rendered on the reviewer's own
            // rows and inflated the review-queue counter.
            $row['can_review'] = !$row['is_own'] && $this->canReviewTimesheet($context, (int) ($row['project_id'] ?? 0));
        }
        unset($row);

        return $rows;
    }

    public function getTimesheetSummary(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $projectIds = $this->getReadableProjectIds($context);
        if (empty($projectIds)) {
            return array(
                'entry_count' => 0,
                'total_minutes' => 0,
                'this_week_minutes' => 0,
                'draft_minutes' => 0,
                'submitted_minutes' => 0,
                'approved_minutes' => 0,
                'rejected_minutes' => 0,
                'by_project' => array(),
            );
        }
        $requestedProjectId = $this->safeInt($filters['project_id'] ?? 0, 0);
        if ($requestedProjectId > 0 && !in_array($requestedProjectId, $projectIds, true)) {
            return array(
                'entry_count' => 0,
                'total_minutes' => 0,
                'this_week_minutes' => 0,
                'draft_minutes' => 0,
                'submitted_minutes' => 0,
                'approved_minutes' => 0,
                'rejected_minutes' => 0,
                'by_project' => array(),
            );
        }
        $where = array('ts.brand_id = ?', 'ts.project_id IN (' . implode(',', array_fill(0, count($projectIds), '?')) . ')');
        $params = array($brandId);
        $params = array_merge($params, $projectIds);
        $this->appendEqualsFilter($where, $params, $filters, 'project_id', 'ts.project_id');
        $this->appendEqualsFilter($where, $params, $filters, 'user_id', 'ts.user_id');
        $this->appendEqualsFilter($where, $params, $filters, 'status', 'ts.status');

        // Mirror the draft-privacy scope used by getTimesheets() so the summary
        // totals describe exactly the rows the viewer is allowed to see.
        $viewerUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $viewerName = strtolower(trim($this->safeString($context['display_name'] ?? '')));
        if ($viewerUserId > 0) {
            $where[] = "(LOWER(TRIM(COALESCE(ts.status,''))) <> 'draft' OR ts.user_id = ?)";
            $params[] = $viewerUserId;
        } elseif ($viewerName !== '') {
            $where[] = "(LOWER(TRIM(COALESCE(ts.status,''))) <> 'draft' OR LOWER(TRIM(COALESCE(ts.display_name,''))) = ?)";
            $params[] = $viewerName;
        } else {
            $where[] = "LOWER(TRIM(COALESCE(ts.status,''))) <> 'draft'";
        }

        $dateFrom = $this->dateOrNull($filters['date_from'] ?? null);
        $dateTo = $this->dateOrNull($filters['date_to'] ?? null);
        if ($dateFrom) {
            $where[] = 'ts.work_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo) {
            $where[] = 'ts.work_date <= ?';
            $params[] = $dateTo;
        }
        $search = $this->safeString($filters['search'] ?? '');
        if ($search !== '') {
            $where[] = '(ts.display_name LIKE ? OR ts.notes LIKE ? OR p.title LIKE ? OR p.project_code LIKE ? OR w.item_code LIKE ? OR w.title LIKE ?)';
            $like = '%' . $search . '%';
            for ($i = 0; $i < 6; $i++) {
                $params[] = $like;
            }
        }

        $join = ' FROM ' . $this->tableName('timesheets') . ' ts
                  INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = ts.project_id AND p.brand_id = ts.brand_id AND p.deleted_at IS NULL
                  LEFT JOIN ' . $this->tableName('work_items') . ' w ON w.id = ts.work_item_id AND w.brand_id = ts.brand_id AND w.deleted_at IS NULL
                  WHERE ' . implode(' AND ', $where);
        $aggregate = $this->fetchOne(
            'SELECT COUNT(*) AS entry_count,
                    COALESCE(SUM(ts.minutes), 0) AS total_minutes,
                    COALESCE(SUM(CASE WHEN ts.work_date BETWEEN DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY) AND DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 6 DAY) THEN ts.minutes ELSE 0 END), 0) AS this_week_minutes,
                    COALESCE(SUM(CASE WHEN ts.status = \'draft\' THEN ts.minutes ELSE 0 END), 0) AS draft_minutes,
                    COALESCE(SUM(CASE WHEN ts.status = \'submitted\' THEN ts.minutes ELSE 0 END), 0) AS submitted_minutes,
                    COALESCE(SUM(CASE WHEN ts.status = \'approved\' THEN ts.minutes ELSE 0 END), 0) AS approved_minutes,
                    COALESCE(SUM(CASE WHEN ts.status = \'rejected\' THEN ts.minutes ELSE 0 END), 0) AS rejected_minutes'
            . $join,
            $params
        );

        $byProject = $this->fetchAll(
            'SELECT ts.project_id, p.project_code, p.title AS project_title, COALESCE(SUM(ts.minutes), 0) AS minutes, COUNT(*) AS entry_count'
            . $join . '
             GROUP BY ts.project_id, p.project_code, p.title
             ORDER BY minutes DESC, p.title ASC LIMIT 12',
            $params
        );
        foreach ($byProject as &$project) {
            $project['hours'] = round(max(0, (int) ($project['minutes'] ?? 0)) / 60, 2);
        }
        unset($project);

        return array(
            'entry_count' => (int) ($aggregate['entry_count'] ?? 0),
            'total_minutes' => (int) ($aggregate['total_minutes'] ?? 0),
            'this_week_minutes' => (int) ($aggregate['this_week_minutes'] ?? 0),
            'draft_minutes' => (int) ($aggregate['draft_minutes'] ?? 0),
            'submitted_minutes' => (int) ($aggregate['submitted_minutes'] ?? 0),
            'approved_minutes' => (int) ($aggregate['approved_minutes'] ?? 0),
            'rejected_minutes' => (int) ($aggregate['rejected_minutes'] ?? 0),
            'by_project' => $byProject,
        );
    }

    public function createTimesheet(array $context, array $input): array
    {
        $brandId = $this->brandId($context);
        $projectId = $this->safeInt($input['project_id'] ?? 0, 0);
        $minutes = $this->timesheetMinutesFromInput($input);
        if ($projectId <= 0 || $minutes <= 0) {
            return $this->fail('Project and positive time value are required.');
        }
        if (!$this->canProject($context, $projectId, 'timesheets.log')) {
            return $this->fail('You do not have permission to log time in this project.');
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'timesheets', 'Timesheets');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        $timesheetRules = array_merge(array('approval_required' => true, 'max_hours_per_day' => 24, 'allow_future_dates' => false), $this->getBrandSettingValue($brandId, 'timesheet_rules', array()));
        $maxHours = max(0.25, min(24, (float) ($timesheetRules['max_hours_per_day'] ?? 24)));
        if ($minutes > (int) round($maxHours * 60)) {
            return $this->fail('A single timesheet entry cannot exceed ' . $maxHours . ' hours under company PMS settings.');
        }

        $project = $this->fetchOne(
            'SELECT id, title FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $projectId)
        );
        if (empty($project)) {
            return $this->fail('Selected project was not found.');
        }

        $memberResult = $this->resolveTimesheetMember($context, $projectId, $input);
        if (empty($memberResult['success'])) {
            return $memberResult;
        }
        $member = $memberResult['data'] ?? array();
        if (!$this->isOwnTimesheetIdentity($context, $this->positiveIntOrNull($member['user_id'] ?? null), (string) ($member['display_name'] ?? ''))) {
            return $this->fail('You can only log your own project time.');
        }

        $workItemId = $this->positiveIntOrNull($input['work_item_id'] ?? null);
        if ($workItemId) {
            $workItem = $this->fetchOne(
                'SELECT id FROM ' . $this->tableName('work_items') . ' WHERE brand_id = ? AND id = ? AND project_id = ? AND deleted_at IS NULL LIMIT 1',
                array($brandId, $workItemId, $projectId)
            );
            if (empty($workItem)) {
                return $this->fail('Selected work item does not belong to the selected project.');
            }
        }

        $workDate = $this->dateOrNull($input['work_date'] ?? null) ?: $this->today();
        if ($workDate > $this->today() && empty($timesheetRules['allow_future_dates'])) {
            return $this->fail('Company PMS settings do not allow time against a future work date.');
        }
        $dailyLimit = $this->validateTimesheetDailyLimit(
            $brandId,
            $this->positiveIntOrNull($member['user_id'] ?? null),
            (string) ($member['display_name'] ?? ''),
            $workDate,
            $minutes,
            $maxHours
        );
        if (empty($dailyLimit['success'])) {
            return $dailyLimit;
        }
        $status = $this->normalizeEnum($input['status'] ?? 'draft');
        if (!in_array($status, array('draft', 'submitted'), true)) {
            $status = 'draft';
        }
        if ($status === 'submitted' && empty($timesheetRules['approval_required'])) {
            $status = 'approved';
        }

        $now = $this->now();
        $this->beginTransaction();
        $id = $this->insertRow($this->tableName('timesheets'), array(
            'brand_id' => $brandId,
            'project_id' => $projectId,
            'work_item_id' => $workItemId,
            'user_id' => $this->positiveIntOrNull($member['user_id'] ?? null),
            'display_name' => $this->safeString($member['display_name'] ?? 'Project Member') ?: 'Project Member',
            'work_date' => $workDate,
            'minutes' => $minutes,
            'notes' => $this->nullIfEmpty($input['notes'] ?? ''),
            'status' => $status,
            'submitted_at' => in_array($status, array('submitted', 'approved'), true) ? $now : null,
            'reviewed_by_id' => $status === 'approved' ? $this->safeInt($context['external_user_id'] ?? 0, 0) : null,
            'reviewed_by_name' => $status === 'approved' ? $this->safeString($context['display_name'] ?? 'ERP User') : null,
            'reviewed_at' => $status === 'approved' ? $now : null,
            'approved_by_id' => $status === 'approved' ? $this->safeInt($context['external_user_id'] ?? 0, 0) : null,
            'approved_at' => $status === 'approved' ? $now : null,
            'created_at' => $now,
        ));
        if ($id <= 0) {
            $this->rollback();
            return $this->fail('Unable to save timesheet entry.');
        }

        if ($workItemId) {
            $this->refreshWorkItemLoggedMinutes($brandId, $workItemId);
        }
        $this->addActivity(
            $context,
            $projectId,
            'timesheet',
            $id,
            $status === 'approved' ? 'timesheet_auto_approved' : ($status === 'submitted' ? 'timesheet_submitted' : 'timesheet_logged'),
            'Timesheet ' . ($status === 'approved' ? 'approved automatically' : ($status === 'submitted' ? 'submitted' : 'logged')) . ': ' . round($minutes / 60, 2) . 'h by ' . (string) ($member['display_name'] ?? 'Project Member') . '.',
            array('work_item_id' => $workItemId, 'status' => $status)
        );
        $this->commit();

        // Submitting straight from the create form must reach reviewers, exactly
        // as submitTimesheet() does. Notification is deliberately outside the
        // transaction so a notification failure cannot discard a saved entry.
        if ($status === 'submitted') {
            $submittedTimesheet = array(
                'id' => $id,
                'brand_id' => $brandId,
                'project_id' => $projectId,
                'work_item_id' => $workItemId,
                'user_id' => $this->positiveIntOrNull($member['user_id'] ?? null),
                'display_name' => $this->safeString($member['display_name'] ?? 'Project Member') ?: 'Project Member',
                'work_date' => $workDate,
                'minutes' => $minutes,
                'status' => $status,
                'submitted_at' => $now,
            );
            try { (new ProjectManagementNotificationService())->notifyTimesheetSubmitted($context, $submittedTimesheet); } catch (\Throwable $ignore) {}
        }

        return $this->ok(array('timesheet_id' => $id, 'status' => $status), $status === 'approved' ? 'Timesheet logged and approved under company settings.' : ($status === 'submitted' ? 'Timesheet logged and submitted.' : 'Timesheet saved as draft.'));
    }

    public function updateTimesheet(array $context, int $timesheetId, array $input): array
    {
        $brandId = $this->brandId($context);
        $row = $this->fetchOne('SELECT * FROM ' . $this->tableName('timesheets') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $timesheetId));
        if (empty($row)) {
            return $this->fail('Timesheet entry not found.');
        }
        if (!$this->isOwnTimesheetIdentity($context, $this->positiveIntOrNull($row['user_id'] ?? null), (string) ($row['display_name'] ?? ''))) {
            return $this->fail('You can only edit your own timesheet entries.');
        }
        $currentStatus = $this->normalizeEnum($row['status'] ?? 'draft');
        if (!in_array($currentStatus, array('draft', 'rejected'), true)) {
            return $this->fail('Only Draft or Rejected timesheets can be edited.');
        }

        $projectId = $this->safeInt($input['project_id'] ?? ($row['project_id'] ?? 0), 0);
        $minutes = array_key_exists('minutes', $input) || array_key_exists('hours', $input)
            ? $this->timesheetMinutesFromInput($input)
            : (int) ($row['minutes'] ?? 0);
        $timesheetRules = array_merge(array('approval_required' => true, 'max_hours_per_day' => 24, 'allow_future_dates' => false), $this->getBrandSettingValue($brandId, 'timesheet_rules', array()));
        $maxHours = max(0.25, min(24, (float) ($timesheetRules['max_hours_per_day'] ?? 24)));
        if ($projectId <= 0 || $minutes <= 0 || $minutes > (int) round($maxHours * 60)) {
            return $this->fail('Project and a time value between 0 and ' . $maxHours . ' hours are required.');
        }
        if (!$this->canProject($context, $projectId, 'timesheets.log')) {
            return $this->fail('You do not have permission to log time in this project.');
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'timesheets', 'Timesheets');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        $project = $this->fetchOne('SELECT id FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1', array($brandId, $projectId));
        if (empty($project)) {
            return $this->fail('Selected project was not found.');
        }

        $memberInput = $input;
        if (!isset($memberInput['project_member_id']) && !isset($memberInput['member_id']) && !isset($memberInput['user_id']) && !isset($memberInput['display_name'])) {
            $memberInput['user_id'] = $row['user_id'] ?? null;
            $memberInput['display_name'] = $row['display_name'] ?? '';
        }
        $memberResult = $this->resolveTimesheetMember($context, $projectId, $memberInput);
        if (empty($memberResult['success'])) {
            return $memberResult;
        }
        $member = $memberResult['data'] ?? array();
        if (!$this->isOwnTimesheetIdentity($context, $this->positiveIntOrNull($member['user_id'] ?? null), (string) ($member['display_name'] ?? ''))) {
            return $this->fail('You can only log your own project time.');
        }

        $workItemId = array_key_exists('work_item_id', $input)
            ? $this->positiveIntOrNull($input['work_item_id'])
            : $this->positiveIntOrNull($row['work_item_id'] ?? null);
        if ($workItemId) {
            $workItem = $this->fetchOne('SELECT id FROM ' . $this->tableName('work_items') . ' WHERE brand_id = ? AND id = ? AND project_id = ? AND deleted_at IS NULL LIMIT 1', array($brandId, $workItemId, $projectId));
            if (empty($workItem)) {
                return $this->fail('Selected work item does not belong to the selected project.');
            }
        }

        $workDate = $this->dateOrNull($input['work_date'] ?? ($row['work_date'] ?? null)) ?: $this->today();
        if ($workDate > $this->today() && empty($timesheetRules['allow_future_dates'])) {
            return $this->fail('Company PMS settings do not allow time against a future work date.');
        }
        $dailyLimit = $this->validateTimesheetDailyLimit(
            $brandId,
            $this->positiveIntOrNull($member['user_id'] ?? null),
            (string) ($member['display_name'] ?? ''),
            $workDate,
            $minutes,
            $maxHours,
            $timesheetId
        );
        if (empty($dailyLimit['success'])) {
            return $dailyLimit;
        }

        $oldWorkItemId = $this->positiveIntOrNull($row['work_item_id'] ?? null);
        $data = array(
            'project_id' => $projectId,
            'work_item_id' => $workItemId,
            'user_id' => $this->positiveIntOrNull($member['user_id'] ?? null),
            'display_name' => $this->safeString($member['display_name'] ?? 'Project Member') ?: 'Project Member',
            'work_date' => $workDate,
            'minutes' => $minutes,
            'notes' => $this->nullIfEmpty($input['notes'] ?? ($row['notes'] ?? '')),
            'status' => 'draft',
            'submitted_at' => null,
            'reviewed_by_id' => null,
            'reviewed_by_name' => null,
            'reviewed_at' => null,
            'rejection_reason' => null,
            'approved_by_id' => null,
            'approved_at' => null,
            'updated_at' => $this->now(),
        );
        $this->beginTransaction();
        $this->updateRows($this->tableName('timesheets'), $data, array('brand_id' => $brandId, 'id' => $timesheetId));
        if ($oldWorkItemId) {
            $this->refreshWorkItemLoggedMinutes($brandId, $oldWorkItemId);
        }
        if ($workItemId && $workItemId !== $oldWorkItemId) {
            $this->refreshWorkItemLoggedMinutes($brandId, $workItemId);
        }
        $this->addActivity($context, $projectId, 'timesheet', $timesheetId, 'timesheet_updated', 'Timesheet draft updated: ' . round($minutes / 60, 2) . 'h.', array('work_item_id' => $workItemId));
        $this->commit();
        return $this->ok(array('timesheet_id' => $timesheetId, 'status' => 'draft'), 'Timesheet draft updated.');
    }

    public function submitTimesheet(array $context, int $timesheetId): array
    {
        $brandId = $this->brandId($context);
        $row = $this->fetchOne('SELECT * FROM ' . $this->tableName('timesheets') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $timesheetId));
        if (empty($row)) {
            return $this->fail('Timesheet entry not found.');
        }
        if (!$this->isOwnTimesheetIdentity($context, $this->positiveIntOrNull($row['user_id'] ?? null), (string) ($row['display_name'] ?? ''))) {
            return $this->fail('You can only submit your own timesheet entries.');
        }
        $projectId = (int) ($row['project_id'] ?? 0);
        if (!$this->canProject($context, $projectId, 'timesheets.log')) {
            return $this->fail('You do not have permission to submit time in this project.');
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'timesheets', 'Timesheets');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        $status = $this->normalizeEnum($row['status'] ?? 'draft');
        if (!in_array($status, array('draft', 'rejected'), true)) {
            return $this->fail('Only Draft or Rejected timesheets can be submitted.');
        }
        $timesheetRules = array_merge(array('approval_required' => true), $this->getBrandSettingValue($brandId, 'timesheet_rules', array()));
        $autoApprove = empty($timesheetRules['approval_required']);
        $nextStatus = $autoApprove ? 'approved' : 'submitted';
        $now = $this->now();
        $this->beginTransaction();
        $this->updateRows($this->tableName('timesheets'), array(
            'status' => $nextStatus,
            'submitted_at' => $now,
            'reviewed_by_id' => $autoApprove ? $this->safeInt($context['external_user_id'] ?? 0, 0) : null,
            'reviewed_by_name' => $autoApprove ? $this->safeString($context['display_name'] ?? 'ERP User') : null,
            'reviewed_at' => $autoApprove ? $now : null,
            'rejection_reason' => null,
            'approved_by_id' => $autoApprove ? $this->safeInt($context['external_user_id'] ?? 0, 0) : null,
            'approved_at' => $autoApprove ? $now : null,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $timesheetId));
        $workItemId = $this->positiveIntOrNull($row['work_item_id'] ?? null);
        if ($workItemId) {
            $this->refreshWorkItemLoggedMinutes($brandId, $workItemId);
        }
        $hoursLabel = round(((int) ($row['minutes'] ?? 0)) / 60, 2) . 'h.';
        $activityMessage = ($autoApprove ? 'Timesheet approved automatically: ' : 'Timesheet submitted for review: ') . $hoursLabel;
        $this->addActivity($context, (int) ($row['project_id'] ?? 0), 'timesheet', $timesheetId, $autoApprove ? 'timesheet_auto_approved' : 'timesheet_submitted', $activityMessage, array('work_item_id' => $workItemId));
        $this->commit();
        if (!$autoApprove) {
            $submittedTimesheet = array_merge($row, array('status' => $nextStatus, 'submitted_at' => $now));
            try { (new ProjectManagementNotificationService())->notifyTimesheetSubmitted($context, $submittedTimesheet); } catch (\Throwable $ignore) {}
        }
        return $this->ok(array('timesheet_id' => $timesheetId, 'status' => $nextStatus), $autoApprove ? 'Timesheet approved under company settings.' : 'Timesheet submitted for review.');
    }

    public function reviewTimesheet(array $context, int $timesheetId, array $input): array
    {
        $brandId = $this->brandId($context);
        $row = $this->fetchOne('SELECT * FROM ' . $this->tableName('timesheets') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $timesheetId));
        if (empty($row)) {
            return $this->fail('Timesheet entry not found.');
        }
        if ($this->normalizeEnum($row['status'] ?? '') !== 'submitted') {
            return $this->fail('Only Submitted timesheets can be approved or rejected.');
        }
        $projectId = (int) ($row['project_id'] ?? 0);
        if ($this->isOwnTimesheetIdentity($context, $this->positiveIntOrNull($row['user_id'] ?? null), (string) ($row['display_name'] ?? ''))) {
            return $this->fail('You cannot approve or reject your own timesheet.');
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'timesheets', 'Timesheets');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        if (!$this->canReviewTimesheet($context, $projectId)) {
            return $this->fail('Your PMS module access and Project Role do not permit timesheet review for this project.');
        }

        $decision = $this->normalizeEnum($input['decision'] ?? ($input['status'] ?? ''));
        if (!in_array($decision, array('approved', 'rejected'), true)) {
            return $this->fail('Review decision must be Approved or Rejected.');
        }
        $reason = $this->safeString($input['reason'] ?? ($input['rejection_reason'] ?? ''));
        if ($decision === 'rejected' && $reason === '') {
            return $this->fail('A rejection reason is required.');
        }

        $reviewerId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $reviewerName = $this->safeString($context['display_name'] ?? 'ERP User') ?: 'ERP User';
        $now = $this->now();
        $data = array(
            'status' => $decision,
            'reviewed_by_id' => $reviewerId > 0 ? $reviewerId : null,
            'reviewed_by_name' => $reviewerName,
            'reviewed_at' => $now,
            'rejection_reason' => $decision === 'rejected' ? $reason : null,
            'approved_by_id' => $decision === 'approved' && $reviewerId > 0 ? $reviewerId : null,
            'approved_at' => $decision === 'approved' ? $now : null,
            'updated_at' => $now,
        );
        // Approval changes official actual effort, so the status change and the
        // work-item rollup must land together or not at all.
        $this->beginTransaction();
        $this->updateRows($this->tableName('timesheets'), $data, array('brand_id' => $brandId, 'id' => $timesheetId));
        $workItemId = $this->positiveIntOrNull($row['work_item_id'] ?? null);
        if ($workItemId) {
            $this->refreshWorkItemLoggedMinutes($brandId, $workItemId);
        }
        $this->addActivity(
            $context,
            $projectId,
            'timesheet',
            $timesheetId,
            'timesheet_' . $decision,
            'Timesheet ' . $decision . ': ' . round(((int) ($row['minutes'] ?? 0)) / 60, 2) . 'h for ' . (string) ($row['display_name'] ?? 'Project Member') . '.',
            array('work_item_id' => $workItemId, 'review_reason' => $reason)
        );
        $this->commit();
        try { (new ProjectManagementNotificationService())->notifyTimesheetDecision($context, $row, $decision, $reason, $now); } catch (\Throwable $ignore) {}
        return $this->ok(array('timesheet_id' => $timesheetId, 'status' => $decision), 'Timesheet ' . $decision . '.');
    }

    private function timesheetMinutesFromInput(array $input): int
    {
        if (isset($input['minutes']) && is_numeric($input['minutes'])) {
            return max(0, (int) round((float) $input['minutes']));
        }
        if (isset($input['hours']) && is_numeric($input['hours'])) {
            return max(0, (int) round(((float) $input['hours']) * 60));
        }
        return 0;
    }

    private function isOwnTimesheetIdentity(array $context, ?int $userId, string $displayName = ''): bool
    {
        $currentUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $currentName = strtolower(trim($this->safeString($context['display_name'] ?? '')));
        $entryName = strtolower(trim($displayName));

        if ($currentUserId > 0) {
            if ($userId && $userId > 0) {
                return $userId === $currentUserId;
            }
            // Compatibility for legacy rows created before ERP user IDs were consistently stored.
            return $currentName !== '' && $entryName !== '' && $entryName === $currentName;
        }
        return $currentName !== '' && $entryName !== '' && $entryName === $currentName;
    }

    private function validateTimesheetDailyLimit(int $brandId, ?int $userId, string $displayName, string $workDate, int $minutes, float $maxHours, int $excludeTimesheetId = 0): array
    {
        $maxMinutes = max(15, (int) round($maxHours * 60));
        $where = array('brand_id = ?', 'work_date = ?', "status <> 'rejected'");
        $params = array($brandId, $workDate);
        $normalizedName = strtolower(trim($displayName));

        if ($userId && $userId > 0) {
            if ($normalizedName !== '') {
                $where[] = '(user_id = ? OR (user_id IS NULL AND LOWER(display_name) = ?))';
                $params[] = $userId;
                $params[] = $normalizedName;
            } else {
                $where[] = 'user_id = ?';
                $params[] = $userId;
            }
        } elseif ($normalizedName !== '') {
            $where[] = 'LOWER(display_name) = ?';
            $params[] = $normalizedName;
        } else {
            return $this->fail('Unable to identify the project member for daily timesheet validation.');
        }

        if ($excludeTimesheetId > 0) {
            $where[] = 'id <> ?';
            $params[] = $excludeTimesheetId;
        }
        $existingMinutes = (int) $this->scalar(
            'SELECT COALESCE(SUM(minutes), 0) FROM ' . $this->tableName('timesheets') . ' WHERE ' . implode(' AND ', $where),
            $params,
            0
        );
        if (($existingMinutes + $minutes) > $maxMinutes) {
            $remaining = max(0, $maxMinutes - $existingMinutes);
            return $this->fail(
                'This entry would exceed the company maximum of ' . $maxHours . ' hours for ' . $workDate
                . '. You already have ' . round($existingMinutes / 60, 2) . 'h recorded; ' . round($remaining / 60, 2) . 'h remains.'
            );
        }
        return $this->ok(array('existing_minutes' => $existingMinutes, 'remaining_minutes' => max(0, $maxMinutes - $existingMinutes - $minutes)), 'Daily timesheet limit validated.');
    }

    private function resolveTimesheetMember(array $context, int $projectId, array $input): array
    {
        $members = $this->getProjectAssignableMembers($context, $projectId);
        if (empty($members)) {
            return $this->fail('Add active members to this project before logging project time.');
        }
        $projectMemberId = $this->positiveIntOrNull($input['project_member_id'] ?? ($input['member_id'] ?? null));
        $userId = $this->positiveIntOrNull($input['user_id'] ?? null);
        $displayName = $this->safeString($input['display_name'] ?? ($input['member_name'] ?? ''));
        $currentUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $currentName = $this->safeString($context['display_name'] ?? '');

        if (!$projectMemberId && !$userId && $displayName === '') {
            $userId = $currentUserId > 0 ? $currentUserId : null;
            $displayName = $currentName;
        }
        $nameLower = strtolower($displayName);
        foreach ($members as $member) {
            $memberId = (int) ($member['project_member_id'] ?? ($member['member_id'] ?? 0));
            $memberUserId = (int) ($member['user_id'] ?? 0);
            $memberName = (string) ($member['display_name'] ?? '');
            $matches = false;
            if ($projectMemberId && $memberId === (int) $projectMemberId) {
                $matches = true;
            } elseif ($userId && $memberUserId > 0 && $memberUserId === (int) $userId) {
                $matches = true;
            } elseif ($nameLower !== '' && strtolower($memberName) === $nameLower) {
                $matches = true;
            }
            if ($matches) {
                return $this->ok(array(
                    'project_member_id' => $memberId > 0 ? $memberId : null,
                    'user_id' => $memberUserId > 0 ? $memberUserId : ($userId ?: null),
                    'display_name' => $memberName !== '' ? $memberName : $displayName,
                ), 'Project member resolved.');
            }
        }
        return $this->fail('Time can only be logged for an active member of the selected project.');
    }

    private function projectFeatureGuard(array $context, int $projectId, string $featureKey, string $featureLabel): array
    {
        if ($projectId <= 0) {
            return $this->fail('Project is required.');
        }
        $config = $this->getProjectRuntimeConfiguration($context, $projectId);
        if (empty($config)) {
            return $this->fail('Project not found.');
        }
        if (empty($config['feature_flags'][$featureKey])) {
            return $this->fail($featureLabel . ' is not enabled for this project.');
        }
        return $this->ok(array('configuration' => $config), $featureLabel . ' is enabled.');
    }

    private function canReviewTimesheet(array $context, int $projectId): bool
    {
        // Reviewer authorization is intentionally owned by the PMS permission chain.
        // Separation of duties (no self-review) is enforced in reviewTimesheet().
        return $projectId > 0 && $this->canProject($context, $projectId, 'timesheets.review');
    }

    private function refreshWorkItemLoggedMinutes(int $brandId, int $workItemId): void
    {
        if ($brandId <= 0 || $workItemId <= 0) {
            return;
        }
        // Official actual effort is APPROVED time only. A negative filter
        // (status <> 'rejected') let unreviewed drafts inflate a work item's
        // actual effort with no manager involvement.
        $minutes = (int) $this->scalar(
            'SELECT COALESCE(SUM(minutes), 0) FROM ' . $this->tableName('timesheets') . " WHERE brand_id = ? AND work_item_id = ? AND LOWER(TRIM(COALESCE(status,''))) = 'approved'",
            array($brandId, $workItemId),
            0
        );
        $this->updateRows($this->tableName('work_items'), array('logged_minutes' => max(0, $minutes), 'updated_at' => $this->now()), array('brand_id' => $brandId, 'id' => $workItemId));
    }

    public function getDocuments(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $projectIds = $this->getReadableProjectIds($context);
        if (empty($projectIds)) {
            return array();
        }
        $requestedProjectId = $this->safeInt($filters['project_id'] ?? 0, 0);
        if ($requestedProjectId > 0 && !in_array($requestedProjectId, $projectIds, true)) {
            return array();
        }
        $limit = $this->safeLimit($filters['limit'] ?? 80, 80, 250);
        $where = array('d.brand_id = ?', "d.status <> 'deleted'", 'd.project_id IN (' . implode(',', array_fill(0, count($projectIds), '?')) . ')');
        $params = array($brandId);
        $params = array_merge($params, $projectIds);
        $this->appendEqualsFilter($where, $params, $filters, 'id', 'd.id');
        $this->appendEqualsFilter($where, $params, $filters, 'project_id', 'd.project_id');
        $this->appendEqualsFilter($where, $params, $filters, 'work_item_id', 'd.work_item_id');
        $this->appendEqualsFilter($where, $params, $filters, 'milestone_id', 'd.milestone_id');
        $this->appendEqualsFilter($where, $params, $filters, 'meeting_id', 'd.meeting_id');
        $this->appendEqualsFilter($where, $params, $filters, 'root_document_id', 'd.root_document_id');

        $currentOnly = !isset($filters['current_only']) || !in_array((string) $filters['current_only'], array('0', 'false', 'no'), true);
        if ($currentOnly) {
            $where[] = 'd.is_current = 1';
        }

        $status = $this->normalizeEnum($filters['status'] ?? '');
        if ($status !== '') {
            $where[] = 'd.status = ?';
            $params[] = $status;
        }

        $type = $this->safeString($filters['document_type'] ?? ($filters['type'] ?? ''));
        if ($type !== '') {
            $where[] = 'd.document_type = ?';
            $params[] = $type;
        }

        $query = $this->safeString($filters['q'] ?? ($filters['search'] ?? ''));
        if ($query !== '') {
            $like = '%' . $query . '%';
            $where[] = '(d.document_title LIKE ? OR d.document_type LIKE ? OR d.original_file_name LIKE ? OR p.title LIKE ? OR w.title LIKE ? OR ms.title LIKE ? OR mt.title LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like);
        }

        $rows = $this->fetchAll(
            'SELECT d.*, p.title AS project_title, p.project_code,
                    w.item_code, w.title AS work_item_title,
                    ms.title AS milestone_title,
                    mt.title AS meeting_title
             FROM ' . $this->tableName('documents') . ' d
             INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = d.project_id AND p.brand_id = d.brand_id
             LEFT JOIN ' . $this->tableName('work_items') . ' w ON w.id = d.work_item_id AND w.brand_id = d.brand_id
             LEFT JOIN ' . $this->tableName('milestones') . ' ms ON ms.id = d.milestone_id AND ms.brand_id = d.brand_id
             LEFT JOIN ' . $this->tableName('meetings') . ' mt ON mt.id = d.meeting_id AND mt.brand_id = d.brand_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY d.created_at DESC, d.id DESC LIMIT ' . $limit,
            $params
        );

        $documents = array();
        foreach ($rows as $row) {
            $documents[] = $this->normalizeDocumentRow($row);
        }
        return $documents;
    }

    public function getDocumentDetail(array $context, int $documentId): array
    {
        if ($documentId <= 0) {
            return array();
        }

        $rows = $this->getDocuments($context, array('id' => $documentId, 'current_only' => 0, 'limit' => 1));
        $selected = $rows[0] ?? array();
        if (empty($selected)) {
            return array();
        }

        $rootId = (int) ($selected['root_document_id'] ?? 0);
        if ($rootId <= 0) {
            $rootId = (int) ($selected['id'] ?? 0);
        }
        $versions = $this->getDocuments($context, array('root_document_id' => $rootId, 'current_only' => 0, 'limit' => 100));
        usort($versions, static function ($a, $b) {
            return ((int) ($b['version_no'] ?? 0)) <=> ((int) ($a['version_no'] ?? 0));
        });

        $current = $selected;
        foreach ($versions as $version) {
            if (!empty($version['is_current'])) {
                $current = $version;
                break;
            }
        }

        return array(
            'document' => $current,
            'selected_version' => $selected,
            'versions' => $versions,
            'project_members' => $this->getProjectAssignableMembers($context, (int) ($current['project_id'] ?? 0)),
        );
    }

    public function createDocument(array $context, array $input, array $file = array()): array
    {
        $brandId = $this->brandId($context);
        $projectId = $this->safeInt($input['project_id'] ?? 0, 0);
        $title = $this->safeString($input['document_title'] ?? ($input['title'] ?? ''));
        if ($projectId <= 0 || $title === '') {
            return $this->fail('Project and document title are required.');
        }
        if (empty($file['storage_reference']) || empty($file['original_file_name'])) {
            return $this->fail('Choose a file to upload.');
        }

        $access = $this->validateDocumentProjectAccess($context, $projectId);
        if (empty($access['success'])) {
            return $access;
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'documents', 'Documents');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }

        $links = $this->validateDocumentLinks($context, $projectId, $input);
        if (empty($links['success'])) {
            return $links;
        }
        $linkData = $links['data'] ?? array();

        $status = $this->normalizeDocumentStatus($input['status'] ?? 'draft');
        if ($status === '') {
            return $this->fail('Invalid document status.');
        }

        $id = $this->insertRow($this->tableName('documents'), array(
            'brand_id' => $brandId,
            'project_id' => $projectId,
            'work_item_id' => $linkData['work_item_id'] ?? null,
            'milestone_id' => $linkData['milestone_id'] ?? null,
            'meeting_id' => $linkData['meeting_id'] ?? null,
            'root_document_id' => null,
            'version_no' => 1,
            'is_current' => 1,
            'document_title' => $title,
            'document_type' => $this->safeString($input['document_type'] ?? 'Project Document') ?: 'Project Document',
            'storage_provider' => $this->safeString($input['storage_provider'] ?? 'local') ?: 'local',
            'storage_reference' => $this->safeString($file['storage_reference'] ?? ''),
            'file_name' => $this->safeString($file['file_name'] ?? ''),
            'original_file_name' => $this->safeString($file['original_file_name'] ?? ''),
            'mime_type' => $this->safeString($file['mime_type'] ?? ''),
            'file_size' => max(0, (int) ($file['file_size'] ?? 0)),
            'checksum_sha256' => $this->nullIfEmpty($file['checksum_sha256'] ?? ''),
            'status' => $status,
            'notes' => $this->nullIfEmpty($input['notes'] ?? ''),
            'uploaded_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
            'uploaded_by_name' => $this->safeString($context['display_name'] ?? 'ERP User'),
            'created_at' => $this->now(),
        ));

        if ($id <= 0) {
            return $this->fail('Unable to save document metadata.');
        }
        // Every version chain is keyed on root_document_id. A row left with a NULL
        // root can never be superseded by a new version (SQL never matches NULL),
        // which would leave two rows flagged is_current. Verify the backfill.
        $this->updateRows($this->tableName('documents'), array('root_document_id' => $id), array('brand_id' => $brandId, 'id' => $id));
        $rootCheck = $this->fetchOne(
            'SELECT root_document_id FROM ' . $this->tableName('documents') . ' WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $id)
        );
        if ((int) ($rootCheck['root_document_id'] ?? 0) !== $id) {
            $this->updateRows($this->tableName('documents'), array('root_document_id' => $id), array('brand_id' => $brandId, 'id' => $id));
            $rootCheck = $this->fetchOne(
                'SELECT root_document_id FROM ' . $this->tableName('documents') . ' WHERE brand_id=? AND id=? LIMIT 1',
                array($brandId, $id)
            );
            if ((int) ($rootCheck['root_document_id'] ?? 0) !== $id) {
                log_message('error', 'PMS document #' . $id . ' stored without a root_document_id; versioning for this document is degraded.');
            }
        }

        $this->addActivity($context, $projectId, 'document', $id, 'document_uploaded', 'Document uploaded: ' . $title, array(
            'document_id' => $id,
            'version_no' => 1,
            'work_item_id' => $linkData['work_item_id'] ?? null,
            'milestone_id' => $linkData['milestone_id'] ?? null,
            'meeting_id' => $linkData['meeting_id'] ?? null,
        ));

        // Metadata is already committed. Detail enrichment must never convert a
        // successful upload into a failure that would delete committed bytes.
        $document = array();
        try {
            $document = $this->getDocumentDetail($context, $id)['document'] ?? array();
        } catch (\Throwable $e) {
            log_message('error', 'PMS document detail enrichment failed after create: ' . $e->getMessage());
        }
        if (empty($document)) {
            $document = array(
                'id' => $id,
                'document_id' => $id,
                'project_id' => $projectId,
                'document_title' => $title,
                'version_no' => 1,
                'is_current' => 1,
                'storage_reference' => $this->safeString($file['storage_reference'] ?? ''),
            );
        }
        return $this->ok(array('document_id' => $id, 'document' => $document), 'Document uploaded.');
    }

    public function updateDocument(array $context, int $documentId, array $input): array
    {
        $brandId = $this->brandId($context);
        $detail = $this->getDocumentDetail($context, $documentId);
        $document = $detail['document'] ?? array();
        if (empty($document)) {
            return $this->fail('Document not found.');
        }
        if ((int) ($document['id'] ?? 0) !== $documentId && empty($document['is_current'])) {
            return $this->fail('Update the current document version.');
        }

        $projectId = (int) ($document['project_id'] ?? 0);
        $access = $this->validateDocumentProjectAccess($context, $projectId);
        if (empty($access['success'])) {
            return $access;
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'documents', 'Documents');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }

        $links = $this->validateDocumentLinks($context, $projectId, array(
            'work_item_id' => array_key_exists('work_item_id', $input) ? $input['work_item_id'] : ($document['work_item_id'] ?? null),
            'milestone_id' => array_key_exists('milestone_id', $input) ? $input['milestone_id'] : ($document['milestone_id'] ?? null),
            'meeting_id' => array_key_exists('meeting_id', $input) ? $input['meeting_id'] : ($document['meeting_id'] ?? null),
        ));
        if (empty($links['success'])) {
            return $links;
        }
        $linkData = $links['data'] ?? array();

        $status = array_key_exists('status', $input) ? $this->normalizeDocumentStatus($input['status']) : (string) ($document['status'] ?? 'draft');
        if ($status === '') {
            return $this->fail('Invalid document status.');
        }
        $title = array_key_exists('document_title', $input) || array_key_exists('title', $input)
            ? $this->safeString($input['document_title'] ?? ($input['title'] ?? ''))
            : (string) ($document['document_title'] ?? '');
        if ($title === '') {
            return $this->fail('Document title is required.');
        }

        $this->updateRows($this->tableName('documents'), array(
            'work_item_id' => $linkData['work_item_id'] ?? null,
            'milestone_id' => $linkData['milestone_id'] ?? null,
            'meeting_id' => $linkData['meeting_id'] ?? null,
            'document_title' => $title,
            'document_type' => $this->safeString($input['document_type'] ?? ($document['document_type'] ?? 'Project Document')) ?: 'Project Document',
            'status' => $status,
            'notes' => $this->nullIfEmpty($input['notes'] ?? ($document['notes'] ?? '')),
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => (int) ($document['id'] ?? $documentId)));

        $this->addActivity($context, $projectId, 'document', (int) ($document['id'] ?? $documentId), 'document_updated', 'Document metadata updated: ' . $title, array());
        return $this->ok(array('document_id' => (int) ($document['id'] ?? $documentId), 'document' => $this->getDocumentDetail($context, (int) ($document['id'] ?? $documentId))['document'] ?? array()), 'Document updated.');
    }

    public function createDocumentVersion(array $context, int $documentId, array $input, array $file = array()): array
    {
        $brandId = $this->brandId($context);
        if (empty($file['storage_reference']) || empty($file['original_file_name'])) {
            return $this->fail('Choose a file for the new version.');
        }

        $documentRules = array_merge(array('versioning_enabled' => true), $this->getBrandSettingValue($brandId, 'document_rules', array()));
        if (empty($documentRules['versioning_enabled'])) {
            return $this->fail('Document versioning is disabled in company PMS settings.');
        }

        $detail = $this->getDocumentDetail($context, $documentId);
        $current = $detail['document'] ?? array();
        if (empty($current)) {
            return $this->fail('Document not found.');
        }
        $projectId = (int) ($current['project_id'] ?? 0);
        $access = $this->validateDocumentProjectAccess($context, $projectId);
        if (empty($access['success'])) {
            return $access;
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'documents', 'Documents');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }

        $links = $this->validateDocumentLinks($context, $projectId, array(
            'work_item_id' => array_key_exists('work_item_id', $input) ? $input['work_item_id'] : ($current['work_item_id'] ?? null),
            'milestone_id' => array_key_exists('milestone_id', $input) ? $input['milestone_id'] : ($current['milestone_id'] ?? null),
            'meeting_id' => array_key_exists('meeting_id', $input) ? $input['meeting_id'] : ($current['meeting_id'] ?? null),
        ));
        if (empty($links['success'])) {
            return $links;
        }
        $linkData = $links['data'] ?? array();

        $rootId = (int) ($current['root_document_id'] ?? 0);
        if ($rootId <= 0) {
            $rootId = (int) ($current['id'] ?? 0);
        }
        $status = $this->normalizeDocumentStatus($input['status'] ?? 'draft');
        if ($status === '') {
            return $this->fail('Invalid document status.');
        }

        $nextVersion = 0;
        $this->beginTransaction();
        try {
            // The version number must be allocated inside the transaction under a
            // row lock. Reading it from the pre-transaction detail snapshot let two
            // concurrent uploads allocate the same version_no.
            $highest = $this->fetchOne(
                'SELECT MAX(version_no) AS max_version FROM ' . $this->tableName('documents')
                . ' WHERE brand_id=? AND root_document_id=? FOR UPDATE',
                array($brandId, $rootId)
            );
            $nextVersion = max(1, (int) ($highest['max_version'] ?? 0)) + 1;
            $this->updateRows($this->tableName('documents'), array('is_current' => 0, 'updated_at' => $this->now()), array('brand_id' => $brandId, 'root_document_id' => $rootId, 'is_current' => 1));
            $newId = $this->insertRow($this->tableName('documents'), array(
                'brand_id' => $brandId,
                'project_id' => $projectId,
                'work_item_id' => $linkData['work_item_id'] ?? null,
                'milestone_id' => $linkData['milestone_id'] ?? null,
                'meeting_id' => $linkData['meeting_id'] ?? null,
                'root_document_id' => $rootId,
                'version_no' => $nextVersion,
                'is_current' => 1,
                'document_title' => $this->safeString($input['document_title'] ?? ($current['document_title'] ?? 'Document')) ?: 'Document',
                'document_type' => $this->safeString($input['document_type'] ?? ($current['document_type'] ?? 'Project Document')) ?: 'Project Document',
                'storage_provider' => 'local',
                'storage_reference' => $this->safeString($file['storage_reference'] ?? ''),
                'file_name' => $this->safeString($file['file_name'] ?? ''),
                'original_file_name' => $this->safeString($file['original_file_name'] ?? ''),
                'mime_type' => $this->safeString($file['mime_type'] ?? ''),
                'file_size' => max(0, (int) ($file['file_size'] ?? 0)),
                'checksum_sha256' => $this->nullIfEmpty($file['checksum_sha256'] ?? ''),
                'status' => $status,
                'notes' => $this->nullIfEmpty($input['notes'] ?? ($current['notes'] ?? '')),
                'uploaded_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
                'uploaded_by_name' => $this->safeString($context['display_name'] ?? 'ERP User'),
                'created_at' => $this->now(),
            ));
            if ($newId <= 0) {
                throw new \RuntimeException('Unable to create document version.');
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            return $this->fail($e->getMessage());
        }

        // Post-commit: never return fail / never invite controller cleanup of the new bytes.
        $this->addActivity($context, $projectId, 'document', $newId, 'document_version_uploaded', 'New document version uploaded: ' . ($current['document_title'] ?? 'Document') . ' v' . $nextVersion, array('root_document_id' => $rootId, 'version_no' => $nextVersion));
        $document = array();
        try {
            $document = $this->getDocumentDetail($context, $newId)['document'] ?? array();
        } catch (\Throwable $e) {
            log_message('error', 'PMS document detail enrichment failed after version create: ' . $e->getMessage());
        }
        if (empty($document)) {
            $document = array(
                'id' => $newId,
                'document_id' => $newId,
                'root_document_id' => $rootId,
                'project_id' => $projectId,
                'version_no' => $nextVersion,
                'is_current' => 1,
                'storage_reference' => $this->safeString($file['storage_reference'] ?? ''),
            );
        }
        return $this->ok(array('document_id' => $newId, 'root_document_id' => $rootId, 'version_no' => $nextVersion, 'document' => $document), 'New document version uploaded.');
    }

    public function archiveDocument(array $context, int $documentId): array
    {
        $brandId = $this->brandId($context);
        $detail = $this->getDocumentDetail($context, $documentId);
        $document = $detail['document'] ?? array();
        if (empty($document)) {
            return $this->fail('Document not found.');
        }
        $projectId = (int) ($document['project_id'] ?? 0);
        $access = $this->validateDocumentProjectAccess($context, $projectId);
        if (empty($access['success'])) {
            return $access;
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'documents', 'Documents');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        $currentId = (int) ($document['id'] ?? 0);
        $this->updateRows($this->tableName('documents'), array('status' => 'archived', 'updated_at' => $this->now()), array('brand_id' => $brandId, 'id' => $currentId));
        $this->addActivity($context, $projectId, 'document', $currentId, 'document_archived', 'Document archived: ' . ($document['document_title'] ?? 'Document'), array());
        return $this->ok(array('document_id' => $currentId), 'Document archived.');
    }

    /** True when a document row already owns this storage key (committed upload). */
    public function documentStorageReferenceExists(string $storageReference): bool
    {
        $storageReference = trim($storageReference);
        if ($storageReference === '' || !$this->tableExists($this->tableName('documents'))) {
            return false;
        }
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('documents') . ' WHERE storage_reference = ? LIMIT 1',
            array($storageReference),
            0
        ) > 0;
    }

    /** True when a comment attachment row already owns this storage key. */
    public function commentAttachmentStorageReferenceExists(string $storageReference): bool
    {
        $storageReference = trim($storageReference);
        if ($storageReference === '' || !$this->tableExists($this->tableName('comment_attachments'))) {
            return false;
        }
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('comment_attachments') . ' WHERE storage_reference = ? LIMIT 1',
            array($storageReference),
            0
        ) > 0;
    }

    private function validateDocumentProjectAccess(array $context, int $projectId): array
    {
        $brandId = $this->brandId($context);
        $project = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $projectId)
        );
        if (empty($project)) {
            return $this->fail('Selected project was not found.');
        }

        if ($this->hasContextPermission($context, array('project_management.projects.manage', 'project_management.settings.manage', '*'))
            || $this->canProject($context, $projectId, 'documents.upload')) {
            return $this->ok(array(), 'Project document access granted.');
        }
        return $this->fail('You do not have permission to manage files for this project.');
    }

    private function validateDocumentLinks(array $context, int $projectId, array $input): array
    {
        $brandId = $this->brandId($context);
        $links = array(
            'work_item_id' => $this->positiveIntOrNull($input['work_item_id'] ?? null),
            'milestone_id' => $this->positiveIntOrNull($input['milestone_id'] ?? null),
            'meeting_id' => $this->positiveIntOrNull($input['meeting_id'] ?? null),
        );

        $checks = array(
            'work_item_id' => array('table' => $this->tableName('work_items'), 'label' => 'work item'),
            'milestone_id' => array('table' => $this->tableName('milestones'), 'label' => 'milestone'),
            'meeting_id' => array('table' => $this->tableName('meetings'), 'label' => 'meeting'),
        );
        foreach ($checks as $key => $meta) {
            if (empty($links[$key])) {
                continue;
            }
            $row = $this->fetchOne(
                'SELECT id FROM ' . $meta['table'] . ' WHERE brand_id = ? AND project_id = ? AND id = ? LIMIT 1',
                array($brandId, $projectId, (int) $links[$key])
            );
            if (empty($row)) {
                return $this->fail('Selected ' . $meta['label'] . ' does not belong to this project.');
            }
        }

        return $this->ok($links, 'Document links validated.');
    }

    private function normalizeDocumentStatus($value): string
    {
        $status = $this->normalizeEnum($value);
        if ($status === 'active') {
            return 'draft';
        }
        $allowed = array('draft', 'review', 'approved', 'archived');
        return in_array($status, $allowed, true) ? $status : '';
    }

    private function normalizeDocumentRow(array $row): array
    {
        $status = (string) ($row['status'] ?? 'draft');
        if ($status === 'active') {
            $status = 'draft';
        }
        $linkedTo = 'Project';
        if (!empty($row['work_item_id'])) {
            $linkedTo = trim((string) ($row['item_code'] ?? '') . ' ' . (string) ($row['work_item_title'] ?? '')) ?: 'Work Item';
        } elseif (!empty($row['milestone_id'])) {
            $linkedTo = (string) ($row['milestone_title'] ?? 'Milestone');
        } elseif (!empty($row['meeting_id'])) {
            $linkedTo = (string) ($row['meeting_title'] ?? 'Meeting');
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'brand_id' => (int) ($row['brand_id'] ?? 0),
            'project_id' => (int) ($row['project_id'] ?? 0),
            'project_title' => (string) ($row['project_title'] ?? ''),
            'project_code' => (string) ($row['project_code'] ?? ''),
            'work_item_id' => isset($row['work_item_id']) ? (int) $row['work_item_id'] : 0,
            'work_item_code' => (string) ($row['item_code'] ?? ''),
            'work_item_title' => (string) ($row['work_item_title'] ?? ''),
            'milestone_id' => isset($row['milestone_id']) ? (int) $row['milestone_id'] : 0,
            'milestone_title' => (string) ($row['milestone_title'] ?? ''),
            'meeting_id' => isset($row['meeting_id']) ? (int) $row['meeting_id'] : 0,
            'meeting_title' => (string) ($row['meeting_title'] ?? ''),
            'root_document_id' => isset($row['root_document_id']) && $row['root_document_id'] !== null ? (int) $row['root_document_id'] : (int) ($row['id'] ?? 0),
            'version_no' => max(1, (int) ($row['version_no'] ?? 1)),
            'is_current' => !empty($row['is_current']) ? 1 : 0,
            'document_title' => (string) ($row['document_title'] ?? ''),
            'title' => (string) ($row['document_title'] ?? ''),
            'document_type' => (string) ($row['document_type'] ?? 'Project Document'),
            'type' => (string) ($row['document_type'] ?? 'Project Document'),
            'storage_provider' => (string) ($row['storage_provider'] ?? 'local'),
            'storage_reference' => (string) ($row['storage_reference'] ?? ''),
            'file_name' => (string) ($row['file_name'] ?? ''),
            'original_file_name' => (string) ($row['original_file_name'] ?? ''),
            'mime_type' => (string) ($row['mime_type'] ?? ''),
            'file_size' => max(0, (int) ($row['file_size'] ?? 0)),
            'checksum_sha256' => (string) ($row['checksum_sha256'] ?? ''),
            'status' => $status,
            'notes' => (string) ($row['notes'] ?? ''),
            'uploaded_by_id' => isset($row['uploaded_by_id']) ? (int) $row['uploaded_by_id'] : 0,
            'uploaded_by_name' => (string) ($row['uploaded_by_name'] ?? ''),
            'linked_to' => $linkedTo,
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    public function getComments(array $context, string $objectType, int $objectId): array
    {
        $objectType = strtolower($this->safeString($objectType));
        $objectId = max(0, $objectId);
        if ($objectId <= 0 || !$this->isSupportedDiscussionObject($objectType)) {
            return array();
        }

        $projectId = $this->resolveCommentProjectId($context, $objectType, $objectId);
        if ($projectId <= 0) {
            return array();
        }
        $access = $this->validateProjectCommunicationAccess($context, $projectId);
        if (empty($access['success'])) {
            return array();
        }

        $brandId = $this->brandId($context);
        $rows = $this->fetchAll(
            'SELECT * FROM ' . $this->tableName('comments') . ' WHERE brand_id = ? AND project_id = ? AND object_type = ? AND object_id = ? AND deleted_at IS NULL ORDER BY created_at ASC, id ASC LIMIT 250',
            array($brandId, $projectId, $objectType, $objectId)
        );

        $canManage = $this->canManageProjectCommunication($context, $projectId);
        $canPost = $this->canPostProjectCommunication($context, $projectId);
        $currentUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $readState = $this->commentReadStateForContext($brandId, $projectId, $objectType, $objectId, $currentUserId);
        $lastReadAt = trim((string) ($readState['last_read_at'] ?? ''));
        $lastReadCommentId = $this->safeInt($readState['last_read_comment_id'] ?? 0, 0);

        $byId = array();
        $commentIds = array();
        foreach ($rows as $row) {
            $commentId = (int) ($row['id'] ?? 0);
            if ($commentId > 0) {
                $byId[$commentId] = $row;
                $commentIds[] = $commentId;
            }
        }

        $attachmentsByComment = array();
        $mentionsByComment = array();
        $mentionedCurrentUser = array();
        if (!empty($commentIds)) {
            $placeholders = implode(',', array_fill(0, count($commentIds), '?'));

            if ($this->tableExists($this->tableName('comment_attachments'))) {
                $attachmentRows = $this->fetchAll(
                    'SELECT id, comment_id, original_file_name, mime_type, file_size, uploaded_by_id, uploaded_by_name, created_at ' .
                    'FROM ' . $this->tableName('comment_attachments') . ' WHERE brand_id = ? AND project_id = ? AND comment_id IN (' . $placeholders . ') AND deleted_at IS NULL ORDER BY created_at ASC, id ASC',
                    array_merge(array($brandId, $projectId), $commentIds)
                );
                foreach ($attachmentRows as $attachment) {
                    $commentId = (int) ($attachment['comment_id'] ?? 0);
                    if ($commentId <= 0) {
                        continue;
                    }
                    $attachmentsByComment[$commentId][] = array(
                        'id' => (int) ($attachment['id'] ?? 0),
                        'comment_id' => $commentId,
                        'original_file_name' => (string) ($attachment['original_file_name'] ?? 'Attachment'),
                        'mime_type' => (string) ($attachment['mime_type'] ?? ''),
                        'file_size' => max(0, (int) ($attachment['file_size'] ?? 0)),
                        'uploaded_by_id' => $this->safeInt($attachment['uploaded_by_id'] ?? 0, 0),
                        'uploaded_by_name' => (string) ($attachment['uploaded_by_name'] ?? ''),
                        'created_at' => (string) ($attachment['created_at'] ?? ''),
                    );
                }
            }

            if ($this->tableExists($this->tableName('comment_mentions'))) {
                $mentionRows = $this->fetchAll(
                    'SELECT comment_id, mention_key, mention_type, mentioned_user_id, mentioned_team_id, recipient_user_id, mentioned_name, read_at ' .
                    'FROM ' . $this->tableName('comment_mentions') . ' WHERE brand_id = ? AND project_id = ? AND comment_id IN (' . $placeholders . ') ORDER BY id ASC',
                    array_merge(array($brandId, $projectId), $commentIds)
                );
                foreach ($mentionRows as $mention) {
                    $commentId = (int) ($mention['comment_id'] ?? 0);
                    $key = (string) ($mention['mention_key'] ?? '');
                    if ($commentId <= 0 || $key === '') {
                        continue;
                    }
                    if (!isset($mentionsByComment[$commentId])) {
                        $mentionsByComment[$commentId] = array();
                    }
                    if (!isset($mentionsByComment[$commentId][$key])) {
                        $type = strtolower((string) ($mention['mention_type'] ?? 'user'));
                        $targetId = $type === 'team'
                            ? $this->safeInt($mention['mentioned_team_id'] ?? 0, 0)
                            : $this->safeInt($mention['mentioned_user_id'] ?? 0, 0);
                        $mentionsByComment[$commentId][$key] = array(
                            'key' => $key,
                            'type' => $type,
                            'id' => $targetId,
                            'name' => (string) ($mention['mentioned_name'] ?? ''),
                        );
                    }
                    if ($currentUserId > 0 && $this->safeInt($mention['recipient_user_id'] ?? 0, 0) === $currentUserId) {
                        $mentionedCurrentUser[$commentId] = true;
                    }
                }
            }
        }

        $replyCounts = array();
        foreach ($rows as $row) {
            $parentId = !empty($row['parent_comment_id']) ? (int) $row['parent_comment_id'] : 0;
            if ($parentId > 0) {
                $replyCounts[$parentId] = ($replyCounts[$parentId] ?? 0) + 1;
            }
        }

        foreach ($rows as &$row) {
            $id = (int) ($row['id'] ?? 0);
            $createdById = $this->safeInt($row['created_by_id'] ?? 0, 0);
            $isOwner = $currentUserId > 0 && $createdById === $currentUserId;
            $parentId = !empty($row['parent_comment_id']) ? (int) $row['parent_comment_id'] : null;
            $threadRootId = !empty($row['thread_root_id']) ? (int) $row['thread_root_id'] : 0;
            $storedRoot = $threadRootId > 0 ? ($byId[$threadRootId] ?? null) : null;
            if ($threadRootId <= 0 || empty($storedRoot) || !empty($storedRoot['parent_comment_id'])) {
                $threadRootId = $this->commentThreadRootFromRows($id, $parentId, $byId);
            }
            $rootRow = $byId[$threadRootId] ?? $row;
            $threadStatus = strtolower($this->safeString($rootRow['thread_status'] ?? 'open'));
            if (!in_array($threadStatus, array('open', 'resolved'), true)) {
                $threadStatus = 'open';
            }
            $rootCreatorId = $this->safeInt($rootRow['created_by_id'] ?? 0, 0);
            $canResolve = $canManage || ($canPost && $currentUserId > 0 && $rootCreatorId === $currentUserId);
            $createdAt = trim((string) ($row['created_at'] ?? ''));
            $isUnread = $currentUserId > 0 && $createdById !== $currentUserId && (
                $lastReadCommentId > 0
                    ? $id > $lastReadCommentId
                    : ($lastReadAt === '' || ($createdAt !== '' && $createdAt > $lastReadAt))
            );

            $row['id'] = $id;
            $row['project_id'] = (int) ($row['project_id'] ?? 0);
            $row['object_id'] = (int) ($row['object_id'] ?? 0);
            $row['parent_comment_id'] = $parentId;
            $row['thread_root_id'] = $threadRootId;
            $row['is_thread_root'] = $threadRootId === $id ? 1 : 0;
            $row['thread_status'] = $threadStatus;
            $row['is_resolved'] = $threadStatus === 'resolved' ? 1 : 0;
            $row['reply_count'] = (int) ($replyCounts[$id] ?? 0);
            $row['can_edit'] = (($isOwner && $canPost) || $canManage) ? 1 : 0;
            $row['can_delete'] = (($isOwner && $canPost) || $canManage) ? 1 : 0;
            $row['can_reply'] = ($canPost && $threadStatus !== 'resolved') ? 1 : 0;
            $row['can_resolve'] = ($threadRootId === $id && $canResolve) ? 1 : 0;
            $row['can_attach'] = (($isOwner && $canPost) || $canManage) ? 1 : 0;
            $row['is_edited'] = !empty($row['updated_at']) ? 1 : 0;
            $row['is_unread'] = $isUnread ? 1 : 0;
            $row['is_mentioned'] = !empty($mentionedCurrentUser[$id]) ? 1 : 0;
            $row['attachments'] = $attachmentsByComment[$id] ?? array();
            $row['attachment_count'] = count($row['attachments']);
            $row['mentions'] = array_values($mentionsByComment[$id] ?? array());
            $row['reference_key'] = 'comment:' . $id;
            $row['share_reference'] = array(
                'reference_type' => 'comment',
                'reference_id' => $id,
                'project_id' => $projectId,
                'context_key' => $objectType . ':' . $objectId,
                'object_type' => $objectType,
                'object_id' => $objectId,
                'thread_root_id' => $threadRootId,
            );
        }
        unset($row);

        return $rows;
    }

    public function getCommentContext(array $context, string $objectType, int $objectId): array
    {
        $objectType = strtolower($this->safeString($objectType));
        $objectId = max(0, $objectId);
        if ($objectId <= 0 || !$this->isSupportedDiscussionObject($objectType)) {
            return array();
        }

        $projectId = $this->resolveCommentProjectId($context, $objectType, $objectId);
        if ($projectId <= 0) {
            return array();
        }
        $access = $this->validateProjectCommunicationAccess($context, $projectId);
        if (empty($access['success'])) {
            return array();
        }

        $brandId = $this->brandId($context);
        $project = $this->fetchOne(
            'SELECT id, project_code, title FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $projectId)
        );
        if (empty($project)) {
            return array();
        }

        $title = '';
        $code = '';
        $page = 'projects';
        $subtitle = '';

        if ($objectType === 'project') {
            $title = (string) ($project['title'] ?? 'Project');
            $code = (string) ($project['project_code'] ?? '');
        } elseif ($objectType === 'work_item') {
            $row = $this->fetchOne('SELECT item_code, title FROM ' . $this->tableName('work_items') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1', array($brandId, $objectId));
            $title = (string) ($row['title'] ?? 'Work Item');
            $code = (string) ($row['item_code'] ?? '');
            $page = 'work-items';
        } elseif ($objectType === 'milestone') {
            $row = $this->fetchOne('SELECT title, due_date FROM ' . $this->tableName('milestones') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $objectId));
            $title = (string) ($row['title'] ?? 'Milestone');
            $subtitle = !empty($row['due_date']) ? 'Due ' . (string) $row['due_date'] : '';
            $page = 'milestones';
        } elseif ($objectType === 'meeting') {
            $row = $this->fetchOne('SELECT title, meeting_type, scheduled_at FROM ' . $this->tableName('meetings') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $objectId));
            $title = (string) ($row['title'] ?? 'Meeting');
            $subtitle = trim((string) ($row['meeting_type'] ?? 'Project Meeting') . (!empty($row['scheduled_at']) ? ' · ' . (string) $row['scheduled_at'] : ''));
            $page = 'meetings';
        } elseif ($objectType === 'meeting_action') {
            $row = $this->fetchOne('SELECT title, meeting_id, status FROM ' . $this->tableName('meeting_actions') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $objectId));
            $title = (string) ($row['title'] ?? 'Meeting Action');
            $subtitle = !empty($row['status']) ? 'Action · ' . ucfirst(str_replace('_', ' ', (string) $row['status'])) : 'Meeting Action';
            $page = 'meetings';
        } elseif ($objectType === 'sprint') {
            $row = $this->fetchOne('SELECT sprint_code, sprint_name, status FROM ' . $this->tableName('sprints') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $objectId));
            $title = (string) ($row['sprint_name'] ?? 'Sprint');
            $code = (string) ($row['sprint_code'] ?? '');
            $subtitle = 'Agile Sprint';
            $page = 'projects';
        } elseif ($objectType === 'release') {
            $row = $this->fetchOne('SELECT release_code, release_name, version_label, status FROM ' . $this->tableName('releases') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $objectId));
            $title = (string) ($row['release_name'] ?? 'Release');
            $code = (string) ($row['version_label'] ?? ($row['release_code'] ?? ''));
            $subtitle = 'Release';
            $page = 'projects';
        } elseif ($objectType === 'document') {
            $row = $this->fetchOne('SELECT document_title, document_type, version_no FROM ' . $this->tableName('documents') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $objectId));
            $title = (string) ($row['document_title'] ?? 'Document');
            $subtitle = trim((string) ($row['document_type'] ?? 'Document') . (!empty($row['version_no']) ? ' · v' . (string) $row['version_no'] : ''));
            $page = 'documents';
        } elseif ($objectType === 'timesheet') {
            $row = $this->fetchOne('SELECT display_name, work_date, minutes, status FROM ' . $this->tableName('timesheets') . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $objectId));
            $title = (string) ($row['display_name'] ?? 'Timesheet') . ' · ' . (string) ($row['work_date'] ?? 'Time Entry');
            $subtitle = 'Timesheet Entry';
            $page = 'timesheets';
        }

        if ($title === '') {
            return array();
        }

        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'project_discussions', 'Project Discussions');
        $canPost = !empty($featureGuard['success']) && $this->canPostProjectCommunication($context, $projectId);

        $contextKey = $objectType . ':' . $objectId;
        return array(
            'context_key' => $contextKey,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'project_id' => $projectId,
            'project_code' => (string) ($project['project_code'] ?? ''),
            'project_title' => (string) ($project['title'] ?? 'Project'),
            'code' => $code,
            'title' => $title,
            'subtitle' => $subtitle,
            'page' => $page,
            'can_post' => $canPost ? 1 : 0,
            'can_manage' => $this->canManageProjectCommunication($context, $projectId) ? 1 : 0,
            'feature_enabled' => !empty($featureGuard['success']) ? 1 : 0,
            'deep_link' => array(
                'page' => $page,
                'context_type' => $objectType,
                'context_id' => $objectId,
                'project_id' => $projectId,
            ),
            'share_reference' => array(
                'reference_type' => 'pms_context',
                'reference_id' => $objectId,
                'context_key' => $contextKey,
                'object_type' => $objectType,
                'object_id' => $objectId,
                'project_id' => $projectId,
                'project_code' => (string) ($project['project_code'] ?? ''),
                'project_title' => (string) ($project['title'] ?? 'Project'),
                'title' => $title,
                'code' => $code,
                'subtitle' => $subtitle,
                'target_page' => $page,
            ),
        );
    }

    public function getProjectCommunication(array $context, int $projectId): array
    {
        if ($projectId <= 0) {
            return array();
        }
        $access = $this->validateProjectCommunicationAccess($context, $projectId);
        if (empty($access['success'])) {
            return array();
        }

        $comments = $this->getComments($context, 'project', $projectId);
        $activity = $this->getActivity($context, array('project_id' => $projectId, 'limit' => 120));
        $summary = array(
            'discussion_count' => count($comments),
            'decision_count' => 0,
            'blocker_count' => 0,
            'update_count' => 0,
            'resolved_thread_count' => 0,
            'open_thread_count' => 0,
            'activity_count' => count($activity),
        );
        foreach ($comments as $comment) {
            $type = strtolower((string) ($comment['comment_type'] ?? 'comment'));
            if ($type === 'decision') {
                $summary['decision_count']++;
            } elseif ($type === 'blocker') {
                $summary['blocker_count']++;
            } elseif ($type === 'update') {
                $summary['update_count']++;
            }
            if (!empty($comment['is_thread_root'])) {
                if (!empty($comment['is_resolved'])) {
                    $summary['resolved_thread_count']++;
                } else {
                    $summary['open_thread_count']++;
                }
            }
        }

        return array(
            'comments' => $comments,
            'context' => $this->getCommentContext($context, 'project', $projectId),
            'activity' => $activity,
            'summary' => $summary,
            'can_manage' => $this->canManageProjectCommunication($context, $projectId) ? 1 : 0,
        );
    }

    public function createComment(array $context, array $input): array
    {
        $brandId = $this->brandId($context);
        $objectType = strtolower($this->safeString($input['object_type'] ?? 'project'));
        $objectId = $this->safeInt($input['object_id'] ?? 0, 0);
        $body = trim((string) ($input['body'] ?? ($input['comment'] ?? '')));
        if ($objectId <= 0 || $body === '') {
            return $this->fail('Object and comment are required.');
        }
        if (!$this->isSupportedDiscussionObject($objectType)) {
            return $this->fail('Unsupported discussion object.');
        }
        $bodyLength = function_exists('mb_strlen') ? mb_strlen($body) : strlen($body);
        if ($bodyLength > 8000) {
            return $this->fail('Comments cannot exceed 8000 characters.');
        }

        $projectId = $this->resolveCommentProjectId($context, $objectType, $objectId);
        if ($projectId <= 0) {
            return $this->fail('The linked project record was not found.');
        }
        $access = $this->validateProjectCommunicationAccess($context, $projectId);
        if (empty($access['success'])) {
            return $access;
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'project_discussions', 'Project Discussions');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        if (!$this->canPostProjectCommunication($context, $projectId)) {
            return $this->fail('You do not have permission to post in this project discussion.');
        }

        $commentType = strtolower($this->safeString($input['comment_type'] ?? 'comment'));
        $allowedTypes = array('comment', 'update', 'decision', 'blocker', 'question');
        if (!in_array($commentType, $allowedTypes, true)) {
            $commentType = 'comment';
        }

        $mentionResult = $this->validateCommentMentionTargets($context, $projectId, $body, $input['mentions'] ?? array());
        if (empty($mentionResult['success'])) {
            return $mentionResult;
        }
        $mentionTargets = is_array($mentionResult['data']['targets'] ?? null) ? $mentionResult['data']['targets'] : array();

        $parentCommentId = $this->positiveIntOrNull($input['parent_comment_id'] ?? null);
        $threadRootId = null;
        if ($parentCommentId) {
            $parent = $this->fetchOne(
                'SELECT * FROM ' . $this->tableName('comments') . ' WHERE brand_id = ? AND project_id = ? AND object_type = ? AND object_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
                array($brandId, $projectId, $objectType, $objectId, $parentCommentId)
            );
            if (empty($parent)) {
                return $this->fail('The discussion reply target was not found.');
            }
            $threadRootId = $this->findCommentThreadRootId($brandId, (int) $parent['id']);
            if ($threadRootId <= 0) {
                $threadRootId = (int) $parent['id'];
            }
            $root = $this->fetchOne(
                'SELECT id, parent_comment_id, thread_status FROM ' . $this->tableName('comments') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
                array($brandId, $threadRootId)
            );
            if (empty($root)) {
                $threadRootId = (int) $parent['id'];
                $root = $parent;
            }
            if (strtolower((string) ($root['thread_status'] ?? 'open')) === 'resolved') {
                return $this->fail('This discussion thread is resolved. Reopen it before replying.');
            }
        }

        $id = 0;
        $this->beginTransaction();
        try {
            $id = $this->insertRow($this->tableName('comments'), array(
                'brand_id' => $brandId,
                'project_id' => $projectId,
                'object_type' => $objectType,
                'object_id' => $objectId,
                'parent_comment_id' => $parentCommentId,
                'thread_root_id' => $threadRootId,
                'thread_status' => 'open',
                'comment_type' => $commentType,
                'body' => $body,
                'created_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
                'created_by_name' => $this->safeString($context['display_name'] ?? 'ERP User'),
                'created_at' => $this->now(),
            ));
            if ($id <= 0) {
                throw new \RuntimeException('Unable to insert discussion post.');
            }
            if (!$parentCommentId) {
                $threadRootId = $id;
                if (!$this->updateRows($this->tableName('comments'), array('thread_root_id' => $id), array('brand_id' => $brandId, 'id' => $id))) {
                    throw new \RuntimeException('Unable to initialize discussion thread.');
                }
            }
            if (!$this->syncCommentMentions($context, $projectId, $id, $mentionTargets)) {
                throw new \RuntimeException('Unable to store discussion mentions.');
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS comment create failed: ' . $e->getMessage());
            return $this->fail('Unable to save the discussion post.');
        }

        $mentionKeys = array_values(array_map(function ($target) {
            return (string) ($target['key'] ?? '');
        }, $mentionTargets));
        $action = $parentCommentId ? 'comment_replied' : ($commentType === 'comment' ? 'comment_added' : 'discussion_' . $commentType . '_posted');
        $message = $parentCommentId ? 'Discussion reply added.' : ucfirst($commentType) . ' posted to contextual discussion.';
        $this->addActivity($context, $projectId, $objectType, $objectId, $action, $message, array(
            'comment_id' => $id,
            'comment_type' => $commentType,
            'parent_comment_id' => $parentCommentId,
            'thread_root_id' => $threadRootId ?: $id,
            'mention_keys' => $mentionKeys,
        ));
        try { (new ProjectManagementNotificationService())->notifyComment($context, $id); } catch (\Throwable $ignore) {}

        return $this->ok(array(
            'comment_id' => $id,
            'context' => $this->getCommentContext($context, $objectType, $objectId),
            'comments' => $this->getComments($context, $objectType, $objectId),
        ), $parentCommentId ? 'Reply posted.' : 'Discussion updated.');
    }

    public function updateComment(array $context, int $commentId, array $input): array
    {
        if ($commentId <= 0) {
            return $this->fail('Comment id is required.');
        }
        $brandId = $this->brandId($context);
        $row = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('comments') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $commentId)
        );
        if (empty($row)) {
            return $this->fail('Discussion post was not found.');
        }
        $projectId = (int) ($row['project_id'] ?? 0);
        $access = $this->validateProjectCommunicationAccess($context, $projectId);
        if (empty($access['success'])) {
            return $access;
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'project_discussions', 'Project Discussions');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        if (!$this->canModifyComment($context, $row, $projectId)) {
            return $this->fail('You can only edit your own discussion posts unless you manage this project.');
        }

        $body = trim((string) ($input['body'] ?? $row['body'] ?? ''));
        if ($body === '') {
            return $this->fail('Comment text is required.');
        }
        $bodyLength = function_exists('mb_strlen') ? mb_strlen($body) : strlen($body);
        if ($bodyLength > 8000) {
            return $this->fail('Comments cannot exceed 8000 characters.');
        }
        $commentType = strtolower($this->safeString($input['comment_type'] ?? ($row['comment_type'] ?? 'comment')));
        if (!in_array($commentType, array('comment', 'update', 'decision', 'blocker', 'question'), true)) {
            $commentType = 'comment';
        }

        $syncMentions = array_key_exists('mentions', $input);
        $mentionTargets = array();
        if ($syncMentions) {
            $mentionResult = $this->validateCommentMentionTargets($context, $projectId, $body, $input['mentions']);
            if (empty($mentionResult['success'])) {
                return $mentionResult;
            }
            $mentionTargets = is_array($mentionResult['data']['targets'] ?? null) ? $mentionResult['data']['targets'] : array();
        }

        $this->beginTransaction();
        try {
            if (!$this->updateRows($this->tableName('comments'), array(
                'body' => $body,
                'comment_type' => $commentType,
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => $commentId))) {
                throw new \RuntimeException('Unable to update discussion post.');
            }
            if ($syncMentions && !$this->syncCommentMentions($context, $projectId, $commentId, $mentionTargets)) {
                throw new \RuntimeException('Unable to update discussion mentions.');
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            log_message('error', 'PMS comment update failed: ' . $e->getMessage());
            return $this->fail('Unable to update the discussion post.');
        }

        $this->addActivity($context, $projectId, (string) ($row['object_type'] ?? 'project'), (int) ($row['object_id'] ?? $projectId), 'comment_updated', 'Discussion post edited.', array(
            'comment_id' => $commentId,
            'comment_type' => $commentType,
            'mention_keys' => $syncMentions ? array_values(array_map(function ($target) { return (string) ($target['key'] ?? ''); }, $mentionTargets)) : null,
        ));
        if ($syncMentions) { try { (new ProjectManagementNotificationService())->notifyComment($context, $commentId); } catch (\Throwable $ignore) {} }
        return $this->ok(array(
            'comment_id' => $commentId,
            'context' => $this->getCommentContext($context, (string) ($row['object_type'] ?? 'project'), (int) ($row['object_id'] ?? 0)),
            'comments' => $this->getComments($context, (string) ($row['object_type'] ?? 'project'), (int) ($row['object_id'] ?? 0)),
        ), 'Discussion post updated.');
    }

    public function deleteComment(array $context, int $commentId): array
    {
        if ($commentId <= 0) {
            return $this->fail('Comment id is required.');
        }
        $brandId = $this->brandId($context);
        $row = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('comments') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $commentId)
        );
        if (empty($row)) {
            return $this->fail('Discussion post was not found.');
        }
        $projectId = (int) ($row['project_id'] ?? 0);
        $access = $this->validateProjectCommunicationAccess($context, $projectId);
        if (empty($access['success'])) {
            return $access;
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'project_discussions', 'Project Discussions');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        if (!$this->canModifyComment($context, $row, $projectId)) {
            return $this->fail('You can only delete your own discussion posts unless you manage this project.');
        }

        $childCount = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('comments') . ' WHERE brand_id = ? AND parent_comment_id = ? AND deleted_at IS NULL',
            array($brandId, $commentId),
            0
        );
        if ($childCount > 0) {
            return $this->fail('This discussion post has replies. Remove the replies first or edit the original post.');
        }

        $deletedAt = $this->now();
        $this->updateRows($this->tableName('comments'), array('deleted_at' => $deletedAt, 'updated_at' => $deletedAt), array('brand_id' => $brandId, 'id' => $commentId));
        if ($this->tableExists($this->tableName('comment_attachments'))) {
            $this->updateRows($this->tableName('comment_attachments'), array('deleted_at' => $deletedAt), array('brand_id' => $brandId, 'comment_id' => $commentId));
        }
        $this->addActivity($context, $projectId, (string) ($row['object_type'] ?? 'project'), (int) ($row['object_id'] ?? $projectId), 'comment_deleted', 'Discussion post removed.', array('comment_id' => $commentId));
        return $this->ok(array(
            'comment_id' => $commentId,
            'context' => $this->getCommentContext($context, (string) ($row['object_type'] ?? 'project'), (int) ($row['object_id'] ?? 0)),
            'comments' => $this->getComments($context, (string) ($row['object_type'] ?? 'project'), (int) ($row['object_id'] ?? 0)),
        ), 'Discussion post removed.');
    }

    public function setCommentThreadStatus(array $context, int $commentId, string $status): array
    {
        if ($commentId <= 0) {
            return $this->fail('Comment id is required.');
        }
        $status = strtolower($this->safeString($status));
        if (!in_array($status, array('open', 'resolved'), true)) {
            return $this->fail('Thread status must be open or resolved.');
        }

        $brandId = $this->brandId($context);
        $row = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('comments') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $commentId)
        );
        if (empty($row)) {
            return $this->fail('Discussion post was not found.');
        }
        $projectId = (int) ($row['project_id'] ?? 0);
        $access = $this->validateProjectCommunicationAccess($context, $projectId);
        if (empty($access['success'])) {
            return $access;
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'project_discussions', 'Project Discussions');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }

        $rootId = !empty($row['thread_root_id']) ? (int) $row['thread_root_id'] : (int) $row['id'];
        if (!empty($row['parent_comment_id']) && empty($row['thread_root_id'])) {
            $rootId = $this->findCommentThreadRootId($brandId, (int) $row['id']);
        }
        $root = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('comments') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $rootId)
        );
        if (empty($root)) {
            return $this->fail('Discussion thread root was not found.');
        }

        $currentUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $rootCreatorId = $this->safeInt($root['created_by_id'] ?? 0, 0);
        if (!$this->canManageProjectCommunication($context, $projectId)
            && (!$this->canPostProjectCommunication($context, $projectId) || $currentUserId <= 0 || $currentUserId !== $rootCreatorId)) {
            return $this->fail('Only the thread author with posting access or a project communication manager can change thread status.');
        }

        $updates = array(
            'thread_status' => $status,
            'updated_at' => $this->now(),
        );
        if ($status === 'resolved') {
            $updates['resolved_by_id'] = $currentUserId ?: null;
            $updates['resolved_by_name'] = $this->safeString($context['display_name'] ?? 'ERP User');
            $updates['resolved_at'] = $this->now();
        } else {
            $updates['resolved_by_id'] = null;
            $updates['resolved_by_name'] = null;
            $updates['resolved_at'] = null;
        }
        $this->updateRows($this->tableName('comments'), $updates, array('brand_id' => $brandId, 'id' => $rootId));

        $objectType = (string) ($root['object_type'] ?? 'project');
        $objectId = (int) ($root['object_id'] ?? $projectId);
        $this->addActivity(
            $context,
            $projectId,
            $objectType,
            $objectId,
            $status === 'resolved' ? 'discussion_thread_resolved' : 'discussion_thread_reopened',
            $status === 'resolved' ? 'Discussion thread resolved.' : 'Discussion thread reopened.',
            array('comment_id' => $rootId, 'thread_status' => $status)
        );

        return $this->ok(array(
            'comment_id' => $rootId,
            'context' => $this->getCommentContext($context, $objectType, $objectId),
            'comments' => $this->getComments($context, $objectType, $objectId),
        ), $status === 'resolved' ? 'Discussion thread resolved.' : 'Discussion thread reopened.');
    }

    public function getCommentMentionables(array $context, int $projectId): array
    {
        if ($projectId <= 0) {
            return array('users' => array(), 'teams' => array());
        }
        $access = $this->validateProjectCommunicationAccess($context, $projectId);
        if (empty($access['success'])) {
            return array('users' => array(), 'teams' => array());
        }

        $users = array();
        $seenUsers = array();
        foreach ($this->getProjectMembers($context, $projectId) as $member) {
            $userId = $this->safeInt($member['user_id'] ?? 0, 0);
            $status = strtolower($this->safeString($member['status'] ?? 'active'));
            if ($userId <= 0 || $status !== 'active' || isset($seenUsers[$userId])) {
                continue;
            }
            $seenUsers[$userId] = true;
            $users[] = array(
                'type' => 'user',
                'id' => $userId,
                'name' => $this->safeString($member['display_name'] ?? ('User #' . $userId)),
                'detail' => $this->safeString($member['role_name'] ?? 'Project Member'),
                'email' => $this->safeString($member['email'] ?? ''),
            );
        }

        $teams = array();
        if ($this->tableExists($this->tableName('teams'))
            && $this->tableExists($this->tableName('project_teams'))
            && $this->tableExists($this->tableName('project_team_members'))) {
            $brandId = $this->brandId($context);
            $rows = $this->fetchAll(
                'SELECT t.id, t.team_code, t.team_name, COUNT(DISTINCT ptm.user_id) AS selected_member_count ' .
                'FROM ' . $this->tableName('project_teams') . ' pt ' .
                'INNER JOIN ' . $this->tableName('teams') . " t ON t.id=pt.team_id AND t.brand_id=pt.brand_id AND t.status='active' " .
                'INNER JOIN ' . $this->tableName('project_team_members') . " ptm ON ptm.project_team_id=pt.id AND ptm.brand_id=pt.brand_id AND ptm.status='active' " .
                "WHERE pt.brand_id=? AND pt.project_id=? AND pt.status='active' GROUP BY t.id,t.team_code,t.team_name ORDER BY t.team_name ASC",
                array($brandId, $projectId)
            );
            foreach ($rows as $row) {
                $teamId = $this->safeInt($row['id'] ?? 0, 0);
                $memberCount = max(0, (int) ($row['selected_member_count'] ?? 0));
                if ($teamId <= 0 || $memberCount <= 0) {
                    continue;
                }
                $teams[] = array(
                    'type' => 'team',
                    'id' => $teamId,
                    'name' => $this->safeString($row['team_name'] ?? ('Team #' . $teamId)),
                    'detail' => ($this->safeString($row['team_code'] ?? '') !== '' ? $this->safeString($row['team_code']) . ' · ' : '') . $memberCount . ' project member' . ($memberCount === 1 ? '' : 's'),
                    'member_count' => $memberCount,
                );
            }
        }

        return array('users' => $users, 'teams' => $teams);
    }

    public function getCommentReadState(array $context, string $objectType, int $objectId): array
    {
        $objectType = strtolower($this->safeString($objectType));
        $objectId = max(0, $objectId);
        if ($objectId <= 0 || !$this->isSupportedDiscussionObject($objectType)) {
            return array();
        }
        $projectId = $this->resolveCommentProjectId($context, $objectType, $objectId);
        if ($projectId <= 0) {
            return array();
        }
        $access = $this->validateProjectCommunicationAccess($context, $projectId);
        if (empty($access['success'])) {
            return array();
        }
        return $this->commentReadStateForContext(
            $this->brandId($context),
            $projectId,
            $objectType,
            $objectId,
            $this->safeInt($context['external_user_id'] ?? 0, 0)
        );
    }

    public function markCommentContextRead(array $context, array $input): array
    {
        $objectType = strtolower($this->safeString($input['object_type'] ?? 'project'));
        $objectId = $this->safeInt($input['object_id'] ?? 0, 0);
        if ($objectId <= 0 || !$this->isSupportedDiscussionObject($objectType)) {
            return $this->fail('Valid discussion context is required.');
        }
        $projectId = $this->resolveCommentProjectId($context, $objectType, $objectId);
        if ($projectId <= 0) {
            return $this->fail('Discussion context was not found.');
        }
        $access = $this->validateProjectCommunicationAccess($context, $projectId);
        if (empty($access['success'])) {
            return $access;
        }
        $userId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        if ($userId <= 0) {
            return $this->fail('Authenticated ERP user is required.');
        }
        if (!$this->tableExists($this->tableName('comment_context_reads'))) {
            return $this->fail('Comment read-state schema is not installed. Apply the Phase 14C2 database patch.');
        }

        $brandId = $this->brandId($context);
        $latestId = (int) $this->scalar(
            'SELECT COALESCE(MAX(id),0) FROM ' . $this->tableName('comments') . ' WHERE brand_id=? AND project_id=? AND object_type=? AND object_id=? AND deleted_at IS NULL',
            array($brandId, $projectId, $objectType, $objectId),
            0
        );
        $now = $this->now();
        $existing = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('comment_context_reads') . ' WHERE brand_id=? AND project_id=? AND object_type=? AND object_id=? AND user_id=? LIMIT 1',
            array($brandId, $projectId, $objectType, $objectId, $userId)
        );
        if (!empty($existing['id'])) {
            $this->updateRows($this->tableName('comment_context_reads'), array(
                'last_read_comment_id' => $latestId > 0 ? $latestId : null,
                'last_read_at' => $now,
                'updated_at' => $now,
            ), array('id' => (int) $existing['id']));
        } else {
            $this->insertRow($this->tableName('comment_context_reads'), array(
                'brand_id' => $brandId,
                'project_id' => $projectId,
                'object_type' => $objectType,
                'object_id' => $objectId,
                'user_id' => $userId,
                'last_read_comment_id' => $latestId > 0 ? $latestId : null,
                'last_read_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }

        if ($this->tableExists($this->tableName('comment_mentions'))) {
            $this->executeStatement(
                'UPDATE ' . $this->tableName('comment_mentions') . ' m ' .
                'INNER JOIN ' . $this->tableName('comments') . ' c ON c.id=m.comment_id AND c.brand_id=m.brand_id ' .
                'SET m.read_at=? WHERE m.brand_id=? AND m.project_id=? AND m.recipient_user_id=? AND m.read_at IS NULL ' .
                'AND c.object_type=? AND c.object_id=? AND c.deleted_at IS NULL',
                array($now, $brandId, $projectId, $userId, $objectType, $objectId)
            );
        }

        return $this->ok(array(
            'read_state' => $this->commentReadStateForContext($brandId, $projectId, $objectType, $objectId, $userId),
        ), 'Discussion marked as read.');
    }

    public function validateCommentAttachmentUpload(array $context, int $commentId): array
    {
        if ($commentId <= 0) {
            return $this->fail('Comment id is required.');
        }
        if (!$this->tableExists($this->tableName('comment_attachments'))) {
            return $this->fail('Comment attachment schema is not installed. Apply the Phase 14C2 database patch.');
        }
        $brandId = $this->brandId($context);
        $comment = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('comments') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $commentId)
        );
        if (empty($comment)) {
            return $this->fail('Discussion post was not found.');
        }
        $projectId = (int) ($comment['project_id'] ?? 0);
        $access = $this->validateProjectCommunicationAccess($context, $projectId);
        if (empty($access['success'])) {
            return $access;
        }
        $featureGuard = $this->projectFeatureGuard($context, $projectId, 'project_discussions', 'Project Discussions');
        if (empty($featureGuard['success'])) {
            return $featureGuard;
        }
        if (!$this->canModifyComment($context, $comment, $projectId)) {
            return $this->fail('You can only attach files to your own discussion posts unless you manage this project.');
        }
        $attachmentCount = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('comment_attachments') . ' WHERE brand_id=? AND project_id=? AND comment_id=? AND deleted_at IS NULL',
            array($brandId, $projectId, $commentId),
            0
        );
        if ($attachmentCount >= 5) {
            return $this->fail('A discussion post can contain up to 5 active attachments.');
        }
        return $this->ok(array(
            'comment_id' => $commentId,
            'project_id' => $projectId,
            'object_type' => (string) ($comment['object_type'] ?? 'project'),
            'object_id' => (int) ($comment['object_id'] ?? $projectId),
        ), 'Attachment target validated.');
    }

    public function createCommentAttachment(array $context, int $commentId, array $file): array
    {
        $target = $this->validateCommentAttachmentUpload($context, $commentId);
        if (empty($target['success'])) {
            return $target;
        }
        $data = is_array($target['data'] ?? null) ? $target['data'] : array();
        $projectId = (int) ($data['project_id'] ?? 0);
        $brandId = $this->brandId($context);
        $attachmentId = $this->insertRow($this->tableName('comment_attachments'), array(
            'brand_id' => $brandId,
            'project_id' => $projectId,
            'comment_id' => $commentId,
            'storage_reference' => (string) ($file['storage_reference'] ?? ''),
            'file_name' => (string) ($file['file_name'] ?? ''),
            'original_file_name' => (string) ($file['original_file_name'] ?? 'Attachment'),
            'mime_type' => $this->nullIfEmpty($file['mime_type'] ?? ''),
            'file_size' => max(0, (int) ($file['file_size'] ?? 0)),
            'checksum_sha256' => $this->nullIfEmpty($file['checksum_sha256'] ?? ''),
            'uploaded_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null,
            'uploaded_by_name' => $this->safeString($context['display_name'] ?? 'ERP User'),
            'created_at' => $this->now(),
        ));
        if ($attachmentId <= 0) {
            return $this->fail('Unable to save the comment attachment.');
        }
        $this->addActivity(
            $context,
            $projectId,
            (string) ($data['object_type'] ?? 'project'),
            (int) ($data['object_id'] ?? $projectId),
            'comment_attachment_added',
            'Attachment added to discussion.',
            array('comment_id' => $commentId, 'attachment_id' => $attachmentId, 'file_name' => (string) ($file['original_file_name'] ?? 'Attachment'))
        );
        return $this->ok(array(
            'attachment_id' => $attachmentId,
            'comment_id' => $commentId,
        ), 'Attachment added.');
    }

    public function getCommentAttachmentDetail(array $context, int $attachmentId): array
    {
        if ($attachmentId <= 0 || !$this->tableExists($this->tableName('comment_attachments'))) {
            return array();
        }
        $brandId = $this->brandId($context);
        $row = $this->fetchOne(
            'SELECT a.*, c.object_type, c.object_id, c.deleted_at AS comment_deleted_at FROM ' . $this->tableName('comment_attachments') . ' a ' .
            'INNER JOIN ' . $this->tableName('comments') . ' c ON c.id=a.comment_id AND c.brand_id=a.brand_id ' .
            'WHERE a.brand_id=? AND a.id=? AND a.deleted_at IS NULL AND c.deleted_at IS NULL LIMIT 1',
            array($brandId, $attachmentId)
        );
        if (empty($row)) {
            return array();
        }
        $projectId = (int) ($row['project_id'] ?? 0);
        $access = $this->validateProjectCommunicationAccess($context, $projectId);
        if (empty($access['success'])) {
            return array();
        }
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['comment_id'] = (int) ($row['comment_id'] ?? 0);
        $row['project_id'] = $projectId;
        $row['object_id'] = (int) ($row['object_id'] ?? 0);
        $row['file_size'] = max(0, (int) ($row['file_size'] ?? 0));
        return $row;
    }

    public function getActivity(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $projectIds = $this->getReadableProjectIds($context);
        if (empty($projectIds)) {
            return array();
        }
        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 250);
        $where = array('brand_id = ?', 'project_id IN (' . implode(',', array_fill(0, count($projectIds), '?')) . ')');
        $params = array($brandId);
        $params = array_merge($params, $projectIds);

        $projectId = $this->safeInt($filters['project_id'] ?? 0, 0);
        if ($projectId > 0) {
            if (!in_array($projectId, $projectIds, true)) {
                return array();
            }
            $access = $this->validateProjectCommunicationAccess($context, $projectId);
            if (empty($access['success'])) {
                return array();
            }
        }

        $this->appendEqualsFilter($where, $params, $filters, 'project_id', 'project_id');
        $this->appendEqualsFilter($where, $params, $filters, 'object_type', 'object_type');
        $this->appendEqualsFilter($where, $params, $filters, 'object_id', 'object_id');
        $this->appendEqualsFilter($where, $params, $filters, 'action_key', 'action_key');

        $rows = $this->fetchAll(
            'SELECT * FROM ' . $this->tableName('activity_logs') . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC, id DESC LIMIT ' . $limit,
            $params
        );

        foreach ($rows as &$row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['project_id'] = !empty($row['project_id']) ? (int) $row['project_id'] : null;
            $row['object_id'] = !empty($row['object_id']) ? (int) $row['object_id'] : null;
            $row['metadata'] = $this->jsonDecode($row['metadata_json'] ?? '[]');
        }
        unset($row);

        return $rows;
    }

    private function commentReadStateForContext(int $brandId, int $projectId, string $objectType, int $objectId, int $userId): array
    {
        $state = array(
            'last_read_comment_id' => 0,
            'last_read_at' => '',
            'unread_count' => 0,
            'unread_mention_count' => 0,
        );
        if ($brandId <= 0 || $projectId <= 0 || $objectId <= 0 || $userId <= 0) {
            return $state;
        }

        if ($this->tableExists($this->tableName('comment_context_reads'))) {
            $row = $this->fetchOne(
                'SELECT last_read_comment_id,last_read_at FROM ' . $this->tableName('comment_context_reads') . ' WHERE brand_id=? AND project_id=? AND object_type=? AND object_id=? AND user_id=? LIMIT 1',
                array($brandId, $projectId, $objectType, $objectId, $userId)
            );
            if (!empty($row)) {
                $state['last_read_comment_id'] = $this->safeInt($row['last_read_comment_id'] ?? 0, 0);
                $state['last_read_at'] = (string) ($row['last_read_at'] ?? '');
            }
        }

        if ($state['last_read_comment_id'] > 0) {
            $state['unread_count'] = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('comments') . ' WHERE brand_id=? AND project_id=? AND object_type=? AND object_id=? AND deleted_at IS NULL AND COALESCE(created_by_id,0)<>? AND id>?',
                array($brandId, $projectId, $objectType, $objectId, $userId, $state['last_read_comment_id']),
                0
            );
        } elseif ($state['last_read_at'] !== '') {
            $state['unread_count'] = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('comments') . ' WHERE brand_id=? AND project_id=? AND object_type=? AND object_id=? AND deleted_at IS NULL AND COALESCE(created_by_id,0)<>? AND created_at>?',
                array($brandId, $projectId, $objectType, $objectId, $userId, $state['last_read_at']),
                0
            );
        } else {
            $state['unread_count'] = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('comments') . ' WHERE brand_id=? AND project_id=? AND object_type=? AND object_id=? AND deleted_at IS NULL AND COALESCE(created_by_id,0)<>?',
                array($brandId, $projectId, $objectType, $objectId, $userId),
                0
            );
        }

        if ($this->tableExists($this->tableName('comment_mentions'))) {
            $state['unread_mention_count'] = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('comment_mentions') . ' m ' .
                'INNER JOIN ' . $this->tableName('comments') . ' c ON c.id=m.comment_id AND c.brand_id=m.brand_id ' .
                'WHERE m.brand_id=? AND m.project_id=? AND m.recipient_user_id=? AND m.read_at IS NULL AND c.object_type=? AND c.object_id=? AND c.deleted_at IS NULL',
                array($brandId, $projectId, $userId, $objectType, $objectId),
                0
            );
        }

        return $state;
    }

    private function normalizeCommentMentionInput($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : array();
        }
        if (!is_array($raw)) {
            return array();
        }
        $result = array();
        $seen = array();
        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $type = strtolower($this->safeString($entry['type'] ?? ($entry['mention_type'] ?? '')));
            $id = $this->safeInt($entry['id'] ?? ($entry['target_id'] ?? 0), 0);
            if (!in_array($type, array('user', 'team'), true) || $id <= 0) {
                continue;
            }
            $key = $type . ':' . $id;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $result[] = array('type' => $type, 'id' => $id, 'key' => $key);
        }
        return $result;
    }

    private function validateCommentMentionTargets(array $context, int $projectId, string $body, $raw): array
    {
        $requested = $this->normalizeCommentMentionInput($raw);
        if (empty($requested)) {
            return $this->ok(array('targets' => array()), 'No mentions supplied.');
        }
        if (!$this->tableExists($this->tableName('comment_mentions'))) {
            return $this->fail('Comment mention schema is not installed. Apply the Phase 14C2 database patch.');
        }

        $mentionables = $this->getCommentMentionables($context, $projectId);
        $allowed = array();
        foreach (array_merge($mentionables['users'] ?? array(), $mentionables['teams'] ?? array()) as $item) {
            $type = strtolower($this->safeString($item['type'] ?? ''));
            $id = $this->safeInt($item['id'] ?? 0, 0);
            if ($id > 0 && in_array($type, array('user', 'team'), true)) {
                $allowed[$type . ':' . $id] = $item;
            }
        }

        $targets = array();
        foreach ($requested as $request) {
            $key = (string) ($request['key'] ?? '');
            if (!isset($allowed[$key])) {
                return $this->fail('One or more mentioned users/teams are not available in this project.');
            }
            $target = $allowed[$key];
            $name = $this->safeString($target['name'] ?? '');
            if ($name === '') {
                continue;
            }
            // If the visible @Name marker was removed before save, do not leave a
            // hidden notification target behind.
            if (stripos($body, '@' . $name) === false) {
                continue;
            }
            $targets[] = array(
                'type' => (string) $request['type'],
                'id' => (int) $request['id'],
                'key' => $key,
                'name' => $name,
            );
        }

        return $this->ok(array('targets' => $targets), 'Mentions validated.');
    }

    private function syncCommentMentions(array $context, int $projectId, int $commentId, array $targets): bool
    {
        if (!$this->tableExists($this->tableName('comment_mentions'))) {
            return empty($targets);
        }
        $brandId = $this->brandId($context);
        $this->deleteRows($this->tableName('comment_mentions'), array('brand_id' => $brandId, 'comment_id' => $commentId));
        if (empty($targets)) {
            return true;
        }

        $actorId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $now = $this->now();
        foreach ($targets as $target) {
            $type = strtolower((string) ($target['type'] ?? ''));
            $targetId = $this->safeInt($target['id'] ?? 0, 0);
            if ($targetId <= 0 || !in_array($type, array('user', 'team'), true)) {
                continue;
            }
            $recipientIds = array();
            if ($type === 'user') {
                $recipientIds[] = $targetId;
            } else {
                $recipientRows = $this->fetchAll(
                    'SELECT DISTINCT ptm.user_id FROM ' . $this->tableName('project_teams') . ' pt ' .
                    'INNER JOIN ' . $this->tableName('project_team_members') . " ptm ON ptm.project_team_id=pt.id AND ptm.brand_id=pt.brand_id AND ptm.status='active' " .
                    "WHERE pt.brand_id=? AND pt.project_id=? AND pt.team_id=? AND pt.status='active'",
                    array($brandId, $projectId, $targetId)
                );
                foreach ($recipientRows as $recipient) {
                    $recipientId = $this->safeInt($recipient['user_id'] ?? 0, 0);
                    if ($recipientId > 0) {
                        $recipientIds[$recipientId] = $recipientId;
                    }
                }
                $recipientIds = array_values($recipientIds);
            }

            foreach ($recipientIds as $recipientId) {
                $insertId = $this->insertRow($this->tableName('comment_mentions'), array(
                    'brand_id' => $brandId,
                    'project_id' => $projectId,
                    'comment_id' => $commentId,
                    'mention_key' => (string) ($target['key'] ?? ($type . ':' . $targetId)),
                    'mention_type' => $type,
                    'mentioned_user_id' => $type === 'user' ? $targetId : null,
                    'mentioned_team_id' => $type === 'team' ? $targetId : null,
                    'recipient_user_id' => (int) $recipientId,
                    'mentioned_name' => (string) ($target['name'] ?? ''),
                    'created_at' => $now,
                    'read_at' => $actorId > 0 && (int) $recipientId === $actorId ? $now : null,
                ));
                if ($insertId <= 0) {
                    return false;
                }
            }
        }
        return true;
    }

    private function isSupportedDiscussionObject(string $objectType): bool
    {
        return in_array($objectType, array(
            'project',
            'work_item',
            'milestone',
            'meeting',
            'meeting_action',
            'sprint',
            'release',
            'document',
            'timesheet',
        ), true);
    }

    private function resolveCommentProjectId(array $context, string $objectType, int $objectId): int
    {
        if ($objectId <= 0 || !$this->isSupportedDiscussionObject($objectType)) {
            return 0;
        }
        $brandId = $this->brandId($context);
        if ($objectType === 'project') {
            $project = $this->fetchOne('SELECT id FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1', array($brandId, $objectId));
            return !empty($project['id']) ? (int) $project['id'] : 0;
        }

        $tableKeyMap = array(
            'work_item' => 'work_items',
            'milestone' => 'milestones',
            'meeting' => 'meetings',
            'meeting_action' => 'meeting_actions',
            'sprint' => 'sprints',
            'release' => 'releases',
            'timesheet' => 'timesheets',
            'document' => 'documents',
        );
        $tableKey = $tableKeyMap[$objectType] ?? '';
        if ($tableKey === '') {
            return 0;
        }

        $deletedFilter = $objectType === 'work_item' ? ' AND deleted_at IS NULL' : '';
        $row = $this->fetchOne(
            'SELECT project_id FROM ' . $this->tableName($tableKey) . ' WHERE brand_id = ? AND id = ?' . $deletedFilter . ' LIMIT 1',
            array($brandId, $objectId)
        );
        return !empty($row['project_id']) ? (int) $row['project_id'] : 0;
    }

    private function validateProjectCommunicationAccess(array $context, int $projectId): array
    {
        if ($projectId <= 0) {
            return $this->fail('Project is required.');
        }
        $brandId = $this->brandId($context);
        $project = $this->fetchOne('SELECT id FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1', array($brandId, $projectId));
        if (empty($project)) {
            return $this->fail('Project was not found.');
        }

        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        foreach (array('*', 'project_management.admin', 'project_management.discussions.manage', 'project_management.projects.manage', 'project_management.settings.manage') as $permission) {
            if (in_array($permission, $permissions, true)) {
                return $this->ok(array(), 'Project communication access granted.');
            }
        }
        if (!$this->hasContextPermission($context, array('project_management.discussions.view', 'project_management.discussions.post'))) {
            return $this->fail('You do not have PMS discussion access.');
        }

        $userId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        if ($userId <= 0) {
            return $this->fail('Authenticated ERP user is required.');
        }
        $member = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('project_members') . " WHERE brand_id = ? AND project_id = ? AND user_id = ? AND status = 'active' LIMIT 1",
            array($brandId, $projectId, $userId)
        );
        if (empty($member)) {
            return $this->fail('Only active project members can access project discussions.');
        }
        return $this->ok(array('project_member_id' => (int) ($member['id'] ?? 0)), 'Project communication access granted.');
    }

    private function canPostProjectCommunication(array $context, int $projectId): bool
    {
        if ($this->hasContextPermission($context, array('project_management.discussions.manage', 'project_management.projects.manage', 'project_management.settings.manage', '*'))) {
            return true;
        }
        return $projectId > 0 && $this->canProject($context, $projectId, 'discussions.post');
    }

    private function canManageProjectCommunication(array $context, int $projectId): bool
    {
        if ($this->hasContextPermission($context, array('*', 'project_management.discussions.manage', 'project_management.projects.manage', 'project_management.settings.manage'))) {
            return true;
        }
        return $projectId > 0 && $this->canProject($context, $projectId, 'members.manage');
    }

    private function canModifyComment(array $context, array $comment, int $projectId): bool
    {
        $currentUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $createdById = $this->safeInt($comment['created_by_id'] ?? 0, 0);
        if ($currentUserId > 0 && $createdById === $currentUserId && $this->canPostProjectCommunication($context, $projectId)) {
            return true;
        }
        return $this->canManageProjectCommunication($context, $projectId);
    }

    private function commentThreadRootFromRows(int $commentId, ?int $parentId, array $byId): int
    {
        if ($commentId <= 0) {
            return 0;
        }
        if (!$parentId) {
            return $commentId;
        }
        $cursor = $parentId;
        $root = $parentId;
        $seen = array();
        for ($i = 0; $i < 20 && $cursor > 0; $i++) {
            if (isset($seen[$cursor])) {
                break;
            }
            $seen[$cursor] = true;
            $row = $byId[$cursor] ?? null;
            if (empty($row)) {
                break;
            }
            $root = (int) ($row['id'] ?? $root);
            $next = !empty($row['parent_comment_id']) ? (int) $row['parent_comment_id'] : 0;
            if ($next <= 0) {
                break;
            }
            $cursor = $next;
        }
        return $root > 0 ? $root : $commentId;
    }

    private function findCommentThreadRootId(int $brandId, int $commentId): int
    {
        if ($brandId <= 0 || $commentId <= 0) {
            return 0;
        }
        $cursor = $commentId;
        $root = $commentId;
        $seen = array();
        for ($i = 0; $i < 20 && $cursor > 0; $i++) {
            if (isset($seen[$cursor])) {
                break;
            }
            $seen[$cursor] = true;
            $row = $this->fetchOne(
                'SELECT id, parent_comment_id, thread_root_id FROM ' . $this->tableName('comments') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
                array($brandId, $cursor)
            );
            if (empty($row)) {
                break;
            }
            if (!empty($row['thread_root_id'])) {
                $candidateId = (int) $row['thread_root_id'];
                $candidate = $this->fetchOne(
                    'SELECT id, parent_comment_id FROM ' . $this->tableName('comments') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
                    array($brandId, $candidateId)
                );
                if (!empty($candidate) && empty($candidate['parent_comment_id'])) {
                    return (int) $candidate['id'];
                }
            }
            $root = (int) ($row['id'] ?? $root);
            $parentId = !empty($row['parent_comment_id']) ? (int) $row['parent_comment_id'] : 0;
            if ($parentId <= 0) {
                break;
            }
            $cursor = $parentId;
        }
        return $root;
    }

    public function getSettingsCenter(array $context): array
    {
        $brandId = $this->brandId($context);
        $userId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $canManage = $this->hasContextPermission($context, array('project_management.settings.manage', 'project_management.admin', '*'));

        $generalDefaults = array(
            'default_template_key' => 'internal_company',
            'default_project_status' => 'active',
            'default_priority' => 'normal',
            'project_code_prefix' => 'PM',
            'default_health' => 'healthy',
        );
        $timesheetDefaults = array(
            'approval_required' => true,
            'max_hours_per_day' => 24,
            'allow_future_dates' => false,
        );
        $documentDefaults = array(
            'max_file_mb' => 25,
            'versioning_enabled' => true,
            'allowed_extensions' => array('pdf','doc','docx','xls','xlsx','ppt','pptx','csv','txt','md','png','jpg','jpeg','webp'),
        );
        $userDefaults = array(
            'default_landing_page' => 'dashboard',
            'projects_view' => 'cards',
            'work_items_view' => 'issue_list',
            'density' => 'comfortable',
            'items_per_page' => 25,
            'theme_preference' => 'light',
            'remember_filters' => true,
        );

        $featureCatalog = $this->pmsFeatureCatalog();
        $savedFlags = $this->getBrandSettingValue($brandId, 'feature_flags', array());
        $featureFlags = array();
        foreach ($featureCatalog as $key => $meta) {
            $implemented = !empty($meta['implemented']);
            $featureFlags[] = array(
                'key' => $key,
                'label' => (string) ($meta['label'] ?? $key),
                'group' => (string) ($meta['group'] ?? 'Core'),
                'implemented' => $implemented ? 1 : 0,
                'locked' => !empty($meta['locked']) ? 1 : 0,
                'status' => $implemented ? 'available' : 'planned',
                'enabled' => $implemented ? (!empty($meta['locked']) ? true : (array_key_exists($key, $savedFlags) ? !empty($savedFlags[$key]) : !empty($meta['default_enabled']))) : false,
            );
        }

        $timesheetSettings = array_intersect_key(
            array_merge($timesheetDefaults, $this->getBrandSettingValue($brandId, 'timesheet_rules', array())),
            $timesheetDefaults
        );
        $documentSettings = array_intersect_key(
            array_merge($documentDefaults, $this->getBrandSettingValue($brandId, 'document_rules', array())),
            $documentDefaults
        );

        return array(
            'scope' => array(
                'brand_id' => $brandId,
                'brand_name' => $this->safeString($context['brand_name'] ?? ''),
                'user_id' => $userId,
                'display_name' => $this->safeString($context['display_name'] ?? 'ERP User'),
                'can_manage_company' => $canManage ? 1 : 0,
            ),
            'company' => array(
                'general' => array_merge($generalDefaults, $this->getBrandSettingValue($brandId, 'company_general', array())),
                'project_statuses' => $this->getBrandSettingValue($brandId, 'project_statuses', array('Draft','Planned','Active','On Hold','At Risk','Delayed','Completed','Cancelled')),
                'work_item_types' => $this->getBrandSettingValue($brandId, 'work_item_types', array('Task','Sub-task','Story','Bug','Feature','Issue','Change Request','Risk Action','Meeting Action','Checklist Item')),
                'feature_flags' => $featureFlags,
                'custom_fields' => $this->customFieldDefinitionsForSettings($brandId),
                'timesheets' => $timesheetSettings,
                'documents' => $documentSettings,
                'presets' => $this->getBrandTemplateConfigurations($brandId),
                'templates' => $this->getBrandTemplateConfigurations($brandId), // Backward-compatible alias for existing UI/API consumers.
            ),
            'my_settings' => array_merge($userDefaults, $this->getUserSettingValue($brandId, $userId, 'preferences', array())),
        );
    }

    public function saveCompanySettings(array $context, string $section, $value): array
    {
        if (!$this->hasContextPermission($context, array('project_management.settings.manage', 'project_management.admin', '*'))) {
            return $this->fail('Company PMS settings require Settings Manage permission.');
        }
        $brandId = $this->brandId($context);
        $section = strtolower($this->safeString($section));
        $map = array(
            'general' => 'company_general',
            'project_statuses' => 'project_statuses',
            'work_item_types' => 'work_item_types',
            'feature_flags' => 'feature_flags',
            'timesheets' => 'timesheet_rules',
            'documents' => 'document_rules',
        );
        if ($section === 'custom_fields') {
            return $this->fail('Custom fields are database-backed in Phase 14G. Use the Custom Fields controls instead of the legacy settings payload.');
        }
        if (!isset($map[$section])) {
            return $this->fail('Unknown company settings section.');
        }

        if ($section === 'feature_flags') {
            $incoming = is_array($value) ? $value : array();
            $normalized = array();
            foreach ($this->pmsFeatureCatalog() as $key => $meta) {
                $normalized[$key] = !empty($meta['implemented']) && (!empty($meta['locked']) || !empty($incoming[$key]));
            }
            $value = $normalized;
        } elseif (in_array($section, array('project_statuses','work_item_types'), true)) {
            $value = array_values(array_unique(array_filter(array_map(function ($item) {
                return trim((string) $item);
            }, is_array($value) ? $value : array()))));
            if (empty($value)) {
                return $this->fail('Keep at least one configured value in this section.');
            }
        } elseif ($section === 'timesheets') {
            if (!is_array($value)) {
                return $this->fail('Timesheet policy must be an object.');
            }
            $value = array(
                'approval_required' => !empty($value['approval_required']),
                'max_hours_per_day' => max(0.25, min(24, (float) ($value['max_hours_per_day'] ?? 24))),
                'allow_future_dates' => !empty($value['allow_future_dates']),
            );
        } elseif ($section === 'documents') {
            if (!is_array($value)) {
                return $this->fail('Document policy must be an object.');
            }
            $allowedInput = $value['allowed_extensions'] ?? array('pdf','doc','docx','xls','xlsx','ppt','pptx','csv','txt','md','png','jpg','jpeg','webp');
            if (is_string($allowedInput)) {
                $allowedInput = preg_split('/[\s,]+/', $allowedInput) ?: array();
            }
            $allowed = $this->cleanStringArray($allowedInput);
            $allowed = array_values(array_unique(array_filter(array_map(function ($ext) {
                return strtolower(ltrim(trim((string) $ext), '.'));
            }, $allowed), function ($ext) {
                return $ext !== '' && preg_match('/^[a-z0-9]{1,10}$/', $ext);
            })));
            if (empty($allowed)) {
                return $this->fail('Keep at least one allowed document extension.');
            }
            $value = array(
                'max_file_mb' => max(1, min(100, (int) ($value['max_file_mb'] ?? 25))),
                'versioning_enabled' => !empty($value['versioning_enabled']),
                'allowed_extensions' => $allowed,
            );
        } elseif (!is_array($value)) {
            return $this->fail('Settings payload must be an object or list.');
        }

        $result = $this->saveBrandSettingValue($context, $map[$section], $value);
        if (empty($result['success'])) {
            return $result;
        }
        $this->permissionAudit($context, 0, 0, '', 'settings.' . $section . '.update', 'company_setting', '', $this->jsonEncode($value), 'PMS company settings updated.');
        return $this->ok(array('settings' => $this->getSettingsCenter($context)), 'Company settings saved.');
    }

    public function saveMySettings(array $context, array $input): array
    {
        $brandId = $this->brandId($context);
        $userId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        if ($userId <= 0) {
            return $this->fail('Authenticated ERP user is required.');
        }
        $allowedLanding = array('dashboard','my-project-work','projects','work-items','board');
        $allowedDensity = array('compact','comfortable');
        $allowedTheme = array('system','light','dark');
        $data = array(
            'default_landing_page' => in_array((string) ($input['default_landing_page'] ?? ''), $allowedLanding, true) ? (string) $input['default_landing_page'] : 'dashboard',
            'projects_view' => (string) ($input['projects_view'] ?? '') === 'table' ? 'table' : 'cards',
            'work_items_view' => (string) ($input['work_items_view'] ?? '') === 'backlog' ? 'backlog' : 'issue_list',
            'density' => in_array((string) ($input['density'] ?? ''), $allowedDensity, true) ? (string) $input['density'] : 'comfortable',
            'items_per_page' => $this->clampInt($input['items_per_page'] ?? 25, 10, 100, 25),
            'theme_preference' => in_array((string) ($input['theme_preference'] ?? ''), $allowedTheme, true) ? (string) $input['theme_preference'] : 'light',
            'remember_filters' => !empty($input['remember_filters']),
        );
        $existing = $this->fetchOne('SELECT id FROM ' . $this->tableName('user_settings') . ' WHERE brand_id = ? AND user_id = ? AND setting_key = ?', array($brandId, $userId, 'preferences'));
        $row = array('setting_value_json' => $this->jsonEncode($data), 'updated_by_id' => $userId, 'updated_at' => $this->now());
        if (!empty($existing['id'])) {
            $this->updateRows($this->tableName('user_settings'), $row, array('id' => (int) $existing['id']));
        } else {
            $row['brand_id'] = $brandId;
            $row['user_id'] = $userId;
            $row['setting_key'] = 'preferences';
            $row['created_at'] = $this->now();
            $this->insertRow($this->tableName('user_settings'), $row);
        }
        return $this->ok(array('my_settings' => $data), 'My PMS settings saved.');
    }

    public function saveTemplateConfiguration(array $context, string $templateKey, array $input): array
    {
        if (!$this->hasContextPermission($context, array('project_management.settings.manage', '*'))) {
            return $this->fail('Project preset configuration requires Settings Manage permission.');
        }
        $brandId = $this->brandId($context);
        $templateKey = $this->templateKeyFromInput($templateKey);
        $template = $this->fetchOne('SELECT * FROM ' . $this->tableName('templates') . ' WHERE template_key = ? LIMIT 1', array($templateKey));
        if (empty($template)) {
            return $this->fail('Project preset not found.');
        }
        $features = $this->cleanStringArray($input['features'] ?? $this->jsonDecode($template['features_json'] ?? '[]'));
        $boardColumns = $this->cleanStringArray($input['board_columns'] ?? $this->jsonDecode($template['board_columns_json'] ?? '[]'));
        $workTypes = $this->cleanStringArray($input['work_item_types'] ?? $this->jsonDecode($template['work_item_types_json'] ?? '[]'));
        $meetingTypes = $this->cleanStringArray($input['meeting_types'] ?? $this->defaultMeetingTypes());
        if (empty($boardColumns) || empty($workTypes) || empty($meetingTypes)) {
            return $this->fail('Each enabled preset needs at least one workflow column, work item type, and meeting type.');
        }
        $projectStatuses = $this->cleanStringArray($input['project_statuses'] ?? array('Draft','Planned','Active','On Hold','At Risk','Delayed','Completed','Cancelled'));
        $tabVisibility = is_array($input['tab_visibility'] ?? null) ? $input['tab_visibility'] : array();
        $data = array(
            'template_id' => (int) ($template['id'] ?? 0),
            'template_key' => $templateKey,
            'is_enabled' => !empty($input['is_enabled']) ? 1 : 0,
            'features_json' => $this->jsonEncode($features),
            'board_columns_json' => $this->jsonEncode($boardColumns),
            'work_item_types_json' => $this->jsonEncode($workTypes),
            'meeting_types_json' => $this->jsonEncode($meetingTypes),
            'project_statuses_json' => $this->jsonEncode($projectStatuses),
            'tab_visibility_json' => $this->jsonEncode($tabVisibility),
            'updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
            'updated_at' => $this->now(),
        );
        $existing = $this->fetchOne('SELECT id FROM ' . $this->tableName('brand_template_settings') . ' WHERE brand_id = ? AND template_key = ?', array($brandId, $templateKey));
        if (!empty($existing['id'])) {
            $this->updateRows($this->tableName('brand_template_settings'), $data, array('id' => (int) $existing['id'], 'brand_id' => $brandId));
        } else {
            $data['brand_id'] = $brandId;
            $data['created_at'] = $this->now();
            $this->insertRow($this->tableName('brand_template_settings'), $data);
        }
        $this->permissionAudit($context, 0, 0, '', 'preset.configure', 'project_preset', '', $this->jsonEncode($data), 'Project preset configuration updated.');
        return $this->ok(array('templates' => $this->getBrandTemplateConfigurations($brandId)), 'Project preset configuration saved.');
    }

    public function getRolesPermissionsCenter(array $context): array
    {
        if (!$this->hasContextPermission($context, array('project_management.roles.view', 'project_management.roles.manage', '*'))) {
            return array('access_denied' => 1);
        }
        $brandId = $this->brandId($context);

        $module = $this->loadErpPmsSecurityData($context);
        $projectRoles = $this->getProjectRoles($context);
        $projectRolePermissions = $this->getProjectRolePermissionMap($brandId);
        $audit = array();
        $schemaWarnings = array();

        if ($this->tableExists($this->tableName('permission_audit_logs'))) {
            try {
                $audit = $this->fetchAll(
                    'SELECT * FROM ' . $this->tableName('permission_audit_logs') . ' WHERE brand_id = ? ORDER BY created_at DESC, id DESC LIMIT 100',
                    array($brandId)
                );
            } catch (\Throwable $e) {
                log_message('warning', 'PMS permission audit load failed: ' . $e->getMessage());
                $schemaWarnings[] = 'Permission audit history is temporarily unavailable.';
            }
        } else {
            $schemaWarnings[] = 'Permission audit table is not installed yet.';
        }

        if (!$this->tableExists($this->tableName('project_roles')) || !$this->tableExists($this->tableName('project_role_permissions'))) {
            $schemaWarnings[] = 'Project role tables are not installed yet.';
        }
        if (!empty($module['error'])) {
            $schemaWarnings[] = 'ERP role data is partially unavailable. Check the ERP security schema and application log.';
        }

        return array(
            'can_manage' => $this->hasContextPermission($context, array('project_management.roles.manage', '*')) ? 1 : 0,
            'module_roles' => $module['roles'],
            'module_permissions' => $module['permissions'],
            'module_role_permission_map' => $module['role_permission_map'],
            'users' => $module['users'],
            'user_overrides' => $module['user_overrides'],
            'project_roles' => $projectRoles,
            'project_permissions' => $this->projectPermissionCatalog(),
            'project_role_permission_map' => $projectRolePermissions,
            'audit_logs' => $audit,
            'schema_warnings' => array_values(array_unique($schemaWarnings)),
        );
    }

    public function saveModuleRole(array $context, array $input): array
    {
        if (!$this->hasContextPermission($context, array('project_management.roles.manage', '*'))) {
            return $this->fail('Role management permission is required.');
        }

        $db = $this->erpDb();
        if (!$db) return $this->fail('ERP role database is unavailable.');

        $brandId = $this->brandId($context);
        $roleId = $this->safeInt($input['id'] ?? 0, 0);
        $name = $this->safeString($input['role_name'] ?? '');
        $description = substr($this->safeString($input['description'] ?? ''), 0, 500);
        $status = (string) ($input['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        if ($name === '') return $this->fail('Role name is required.');

        $reservedNames = array();
        foreach ($this->defaultModuleRoles() as $def) {
            $reservedNames[strtolower((string) $def['name'])] = true;
        }

        if ($roleId > 0) {
            $role = $this->erpFetchOne(
                $db,
                "SELECT * FROM erp_roles WHERE id = ? AND module_key = 'project_management' AND (brand_id = ? OR brand_id IS NULL) LIMIT 1",
                array($roleId, $brandId)
            );
            if (empty($role)) return $this->fail('PMS module role not found.');

            $isSystem = !empty($role['is_system']);
            if ($isSystem && $status !== 'active') {
                return $this->fail('System PMS roles cannot be disabled.');
            }

            if (!$isSystem) {
                if (isset($reservedNames[strtolower($name)])) {
                    return $this->fail('That role name is reserved for a protected PMS system role.');
                }
                $duplicate = $this->erpFetchOne(
                    $db,
                    "SELECT id FROM erp_roles WHERE module_key='project_management' AND id<>? AND (brand_id=? OR brand_id IS NULL) AND LOWER(role_name)=LOWER(?) LIMIT 1",
                    array($roleId, $brandId, $name)
                );
                if (!empty($duplicate)) {
                    return $this->fail('A PMS module role with this name already exists.');
                }

                if ($status === 'inactive') {
                    $assigned = (int) (($this->erpFetchOne(
                        $db,
                        "SELECT COUNT(DISTINCT user_id) AS c FROM erp_user_roles WHERE role_id=? AND brand_id=? AND module_key='project_management' AND status='active'",
                        array($roleId, \App\Services\ERP\CanonicalBrandId::code($brandId) ?: (string) $brandId)
                    )['c'] ?? 0));
                    if ($assigned > 0) {
                        return $this->fail('Reassign ' . $assigned . ' active PMS user(s) before disabling this module role.');
                    }
                }
            }

            $data = array(
                'description' => $description,
                'status' => $isSystem ? 'active' : $status,
                'updated_by_user_id' => $this->actorErpUserId($context),
                'updated_at' => $this->now(),
            );
            if (!$isSystem) $data['role_name'] = $name;

            $this->erpUpdate($db, 'erp_roles', $data, array('id' => $roleId));
            $this->permissionAudit($context, 0, $roleId, '', 'module_role.update', 'module_role', $this->jsonEncode($role), $this->jsonEncode($data), 'PMS module role updated.');
            return $this->ok(array(), 'Module role updated.');
        }

        if (isset($reservedNames[strtolower($name)])) {
            return $this->fail('That role name is reserved for a protected PMS system role.');
        }

        $key = 'pms_custom_' . $brandId . '_' . preg_replace('/[^a-z0-9]+/', '_', strtolower($name));
        $key = trim($key, '_');
        $existing = $this->erpFetchOne(
            $db,
            "SELECT id FROM erp_roles WHERE module_key = 'project_management' AND brand_id = ? AND (role_key = ? OR LOWER(role_name)=LOWER(?)) LIMIT 1",
            array($brandId, $key, $name)
        );
        if (!empty($existing)) return $this->fail('A PMS module role with this name already exists.');

        $id = $this->erpInsert($db, 'erp_roles', array(
            'brand_id' => $brandId,
            'module_key' => 'project_management',
            'role_key' => $key,
            'role_name' => $name,
            'description' => $description,
            'is_system' => 0,
            'status' => $status,
            'created_by_user_id' => $this->actorErpUserId($context),
            'updated_by_user_id' => $this->actorErpUserId($context),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($id <= 0) return $this->fail('Unable to create PMS module role.');

        // A usable module role must at least be able to enter PMS.
        $accessPermission = $this->erpFetchOne($db, "SELECT id FROM erp_permissions WHERE permission_key='project_management.access' LIMIT 1", array());
        if (!empty($accessPermission['id'])) {
            $this->erpInsert($db, 'erp_role_permissions', array(
                'role_id' => $id,
                'permission_id' => (int) $accessPermission['id'],
                'created_at' => $this->now(),
            ));
        }

        $this->permissionAudit($context, 0, $id, '', 'module_role.create', 'module_role', '', $name, 'PMS module role created.');
        return $this->ok(array('role_id' => $id), 'Module role created.');
    }

    public function saveModuleRolePermissions(array $context, int $roleId, array $permissionKeys): array
    {
        if (!$this->hasContextPermission($context, array('project_management.roles.manage', '*'))) {
            return $this->fail('Role management permission is required.');
        }

        $this->ensureErpPmsSecurityCatalog($context);
        $db = $this->erpDb();
        if (!$db) return $this->fail('ERP role database is unavailable.');

        $brandId = $this->brandId($context);
        $role = $this->erpFetchOne(
            $db,
            "SELECT * FROM erp_roles WHERE id = ? AND module_key = 'project_management' AND (brand_id = ? OR brand_id IS NULL) LIMIT 1",
            array($roleId, $brandId)
        );
        if (empty($role)) return $this->fail('PMS module role not found.');

        $catalog = $this->modulePermissionCatalog();
        $oldRows = $this->erpFetchAll(
            $db,
            'SELECT p.permission_key FROM erp_role_permissions rp INNER JOIN erp_permissions p ON p.id=rp.permission_id WHERE rp.role_id=? AND p.module_key=? ORDER BY p.permission_key',
            array($roleId, 'project_management')
        );
        $oldKeys = array_values(array_filter(array_map(function ($row) {
            return trim((string) ($row['permission_key'] ?? ''));
        }, $oldRows)));

        if (strtolower((string) ($role['role_key'] ?? '')) === 'pms_admin') {
            $keys = array_keys($catalog);
        } else {
            $keys = array_values(array_unique(array_filter(
                array_map('strval', $permissionKeys),
                function ($key) use ($catalog) { return isset($catalog[$key]); }
            )));
            if (!in_array('project_management.access', $keys, true)) {
                $keys[] = 'project_management.access';
            }
        }

        $db->begin_transaction();
        try {
            if (!$this->erpExecute($db, 'DELETE FROM erp_role_permissions WHERE role_id = ?', array($roleId))) {
                throw new \RuntimeException('Unable to clear existing module role permissions.');
            }
            foreach ($keys as $key) {
                $permission = $this->erpFetchOne($db, 'SELECT id FROM erp_permissions WHERE permission_key = ? LIMIT 1', array($key));
                if (empty($permission['id'])) {
                    throw new \RuntimeException('Missing ERP permission catalog entry: ' . $key);
                }
                $insertId = $this->erpInsert($db, 'erp_role_permissions', array(
                    'role_id' => $roleId,
                    'permission_id' => (int) $permission['id'],
                    'created_at' => $this->now(),
                ));
                if ($insertId <= 0) {
                    throw new \RuntimeException('Unable to save module role permission: ' . $key);
                }
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            return $this->fail($e->getMessage() !== '' ? $e->getMessage() : 'Unable to save module role permissions.');
        }

        $this->permissionAudit(
            $context,
            0,
            $roleId,
            '',
            'module_role.permissions',
            'module_role',
            $this->jsonEncode($oldKeys),
            $this->jsonEncode($keys),
            strtolower((string) ($role['role_key'] ?? '')) === 'pms_admin'
                ? 'PMS Admin permissions verified as full module authority.'
                : 'PMS module role permissions updated.'
        );

        return $this->ok(
            array('permission_keys' => $keys),
            strtolower((string) ($role['role_key'] ?? '')) === 'pms_admin'
                ? 'PMS Admin is protected and retains full module permissions.'
                : 'Module role permissions saved.'
        );
    }

    private function moduleAccessLevelForRole($db, array $role): string
    {
        $roleKey = strtolower(trim((string) ($role['role_key'] ?? '')));
        $defaults = array(
            'pms_admin' => 'admin',
            'pmo_manager' => 'manager',
            'project_manager' => 'manager',
            'pms_user' => 'operator',
            'project_member' => 'operator',
            'project_user' => 'operator',
            'member' => 'operator',
            'pms_viewer' => 'viewer',
        );
        if (isset($defaults[$roleKey])) {
            return $defaults[$roleKey];
        }

        $roleId = (int) ($role['id'] ?? 0);
        if ($roleId <= 0) return 'viewer';

        $rows = $this->erpFetchAll(
            $db,
            "SELECT p.permission_key FROM erp_role_permissions rp INNER JOIN erp_permissions p ON p.id=rp.permission_id WHERE rp.role_id=? AND p.module_key='project_management' AND p.status='active'",
            array($roleId)
        );
        $keys = array();
        foreach ($rows as $row) {
            $key = trim((string) ($row['permission_key'] ?? ''));
            if ($key !== '') $keys[$key] = true;
        }

        // Custom roles never receive the special ERP 'admin' classification merely
        // from individual permissions; only the protected PMS Administrator role
        // maps to admin. This prevents the controller's admin recovery bypass from
        // expanding a custom role beyond its explicit permission matrix.
        foreach (array(
            'project_management.roles.manage', 'project_management.permissions.manage',
            'project_management.projects.create', 'project_management.projects.update',
            'project_management.teams.assign', 'project_management.agile.manage',
            'project_management.releases.manage', 'project_management.milestones.manage',
            'project_management.meetings.manage', 'project_management.timesheets.review'
        ) as $key) {
            if (isset($keys[$key])) return 'manager';
        }
        foreach (array(
            'project_management.work_items.create', 'project_management.work_items.update',
            'project_management.board.move', 'project_management.timesheets.log',
            'project_management.documents.upload', 'project_management.discussions.post',
            'project_management.messages.send'
        ) as $key) {
            if (isset($keys[$key])) return 'operator';
        }
        return 'viewer';
    }

    private function isProtectedErpAuthorityUser($db, int $userId, int $brandId): bool
    {
        if ($userId <= 0 || $brandId <= 0) return false;
        $grantBrand = \App\Services\ERP\CanonicalBrandId::code($brandId);
        if ($grantBrand === '') {
            $grantBrand = (string) $brandId;
        }

        $brandOwner = $this->erpFetchOne(
            $db,
            'SELECT id FROM erp_brands WHERE id=? AND current_owner_user_id=? LIMIT 1',
            array($brandId, $userId)
        );
        if (!empty($brandOwner['id'])) return true;

        $globalAuthority = $this->erpFetchOne(
            $db,
            "SELECT ur.id FROM erp_user_roles ur INNER JOIN erp_roles r ON r.id=ur.role_id WHERE ur.user_id=? AND ur.brand_id=? AND ur.status='active' AND ur.module_key IS NULL AND r.status='active' AND r.role_key IN ('erp_owner','brand_admin') ORDER BY ur.is_primary DESC,ur.assigned_at DESC,ur.id DESC LIMIT 1",
            array($userId, $grantBrand)
        );
        return !empty($globalAuthority['id']);
    }

    public function assignModuleUserRole(array $context, int $targetUserId, int $roleId): array
    {
        if (!$this->hasContextPermission($context, array('project_management.roles.manage', '*'))) {
            return $this->fail('User access management permission is required.');
        }
        if ($targetUserId <= 0 || $roleId <= 0) {
            return $this->fail('Choose a valid PMS user and role.');
        }

        $this->ensureErpPmsSecurityCatalog($context);
        $db = $this->erpDb();
        if (!$db) return $this->fail('ERP role database is unavailable.');

        $brandId = $this->brandId($context);
        $grantBrand = \App\Services\ERP\CanonicalBrandId::code($brandId);
        if ($grantBrand === '') {
            $grantBrand = (string) $brandId;
        }
        $branchKey = \App\Services\ERP\FactorBranchId::normalize($this->branchId($context));
        if ($branchKey === '') {
            $branchList = (new \App\Services\Factor\FactorAuthorizationService())->listAuthorizedBranches($targetUserId, $grantBrand);
            $branches = (!empty($branchList['ok']) && is_array($branchList['branches'])) ? $branchList['branches'] : array();
            if (!empty($branches[0]['id'])) {
                $branchKey = \App\Services\ERP\FactorBranchId::normalize($branches[0]['id']);
            }
        }
        $grant = (new \App\Services\Factor\FactorAuthorizationService())
            ->authorizeAsGrant($targetUserId, $grantBrand, $branchKey, 'project_management');
        $user = array();
        if (!empty($grant)) {
            $user = array(
                'id' => $targetUserId,
                'display_name' => 'User #' . $targetUserId,
                'branch_id' => $grant['branch_id'] ?? $branchKey,
                'access_level' => $grant['access_level'] ?? 'viewer',
                'access_status' => 'active',
            );
        }
        $role = $this->erpFetchOne(
            $db,
            "SELECT id, role_key, role_name, status
             FROM erp_roles
             WHERE id=? AND module_key='project_management' AND status='active' AND (brand_id=? OR brand_id IS NULL)
             ORDER BY CASE WHEN brand_id=? THEN 0 ELSE 1 END
             LIMIT 1",
            array($roleId, $brandId, $brandId)
        );

        if (empty($user)) return $this->fail('User does not have active PMS module access.');
        $proof = (new \App\Services\ERP\ErpFactorIdentityVerifier())->verify((int) $user['id']);
        if (empty($proof['verified'])) return $this->fail('PMS user is not a verified Factor identity.');
        if (empty($role)) return $this->fail('PMS role is not active in this company scope.');

        if ($this->isProtectedErpAuthorityUser($db, $targetUserId, $brandId)) {
            return $this->fail('ERP Owner/Brand Admin authority is authoritative and cannot be downgraded or replaced from PMS.');
        }
        $newAccessLevel = $this->moduleAccessLevelForRole($db, $role);

        $oldRole = $this->erpFetchOne(
            $db,
            "SELECT ur.id, ur.role_id, r.role_key, r.role_name
             FROM erp_user_roles ur
             INNER JOIN erp_roles r ON r.id=ur.role_id
             WHERE ur.user_id=? AND ur.brand_id=? AND ur.module_key='project_management'
               AND ur.status='active' AND ur.is_primary=1
             ORDER BY ur.assigned_at DESC, ur.id DESC
             LIMIT 1",
            array($targetUserId, $grantBrand)
        );

        $now = $this->now();
        $actor = $this->actorErpUserId($context);
        $targetAssignmentId = 0;

        try {
            $db->begin_transaction();

            // Reactivate/upsert the requested assignment first. This guarantees a
            // failed write cannot leave the user with no active PMS role.
            $existing = $this->erpFetchOne(
                $db,
                "SELECT id FROM erp_user_roles
                 WHERE user_id=? AND brand_id=? AND module_key='project_management' AND role_id=?
                 ORDER BY id DESC LIMIT 1",
                array($targetUserId, $grantBrand, $roleId)
            );

            $row = array(
                'branch_id' => !empty($user['branch_id']) ? (int) $user['branch_id'] : null,
                'is_primary' => 1,
                'status' => 'active',
                'assigned_by_user_id' => $actor > 0 ? $actor : null,
                'assigned_at' => $now,
                'updated_at' => $now,
            );

            if (!empty($existing['id'])) {
                $targetAssignmentId = (int) $existing['id'];
                if (!$this->erpUpdate($db, 'erp_user_roles', $row, array('id' => $targetAssignmentId))) {
                    throw new \RuntimeException('Unable to reactivate the selected PMS role assignment.');
                }
            } else {
                $row += array(
                    'user_id' => $targetUserId,
                    'brand_id' => $grantBrand,
                    'module_key' => 'project_management',
                    'role_id' => $roleId,
                    'created_at' => $now,
                );
                $targetAssignmentId = $this->erpInsert($db, 'erp_user_roles', $row);
                if ($targetAssignmentId <= 0) {
                    throw new \RuntimeException('Unable to create the selected PMS role assignment.');
                }
            }

            if (!$this->erpExecute(
                $db,
                "UPDATE erp_user_roles
                 SET is_primary=0, status='removed', updated_at=?
                 WHERE user_id=? AND brand_id=? AND module_key='project_management' AND id<>?",
                array($now, $targetUserId, $grantBrand, $targetAssignmentId)
            )) {
                throw new \RuntimeException('Unable to retire the previous PMS role assignment.');
            }

            // Re-assert the selected assignment after deactivating duplicates so
            // there is exactly one active primary PMS role for this user/brand.
            if (!$this->erpExecute(
                $db,
                "UPDATE erp_user_roles SET is_primary=1, status='active', updated_at=? WHERE id=?",
                array($now, $targetAssignmentId)
            )) {
                throw new \RuntimeException('Unable to finalize the PMS role assignment.');
            }

            $db->commit();
        } catch (\Throwable $e) {
            try { $db->rollback(); } catch (\Throwable $ignore) {}
            log_message('error', 'PMS module role assignment failed: ' . $e->getMessage());
            return $this->fail('Unable to change the PMS role. No access changes were applied.');
        }

        $oldLabel = (string) ($oldRole['role_name'] ?? '');
        $newLabel = (string) ($role['role_name'] ?? '');
        $this->permissionAudit(
            $context,
            $targetUserId,
            $roleId,
            '',
            'user.module_role.assign',
            'user_access',
            $oldLabel,
            $newLabel,
            'Primary PMS module role changed.'
        );

        return $this->ok(array(
            'user_id' => $targetUserId,
            'role_id' => $roleId,
            'role_key' => (string) ($role['role_key'] ?? ''),
            'role_name' => $newLabel,
            'erp_access_level' => $newAccessLevel,
        ), 'User PMS role updated.');
    }

    public function saveModuleUserOverrides(array $context, int $targetUserId, array $overrides): array
    {
        if (!$this->hasContextPermission($context, array('project_management.roles.manage', '*'))) {
            return $this->fail('User access management permission is required.');
        }

        $db = $this->erpDb();
        if (!$db) return $this->fail('ERP role database is unavailable.');

        $brandId = $this->brandId($context);
        $grantBrand = \App\Services\ERP\CanonicalBrandId::code($brandId);
        if ($grantBrand === '') {
            $grantBrand = (string) $brandId;
        }
        $branchKey = \App\Services\ERP\FactorBranchId::normalize($this->branchId($context));
        $grant = (new \App\Services\Factor\FactorAuthorizationService())
            ->authorizeAsGrant($targetUserId, $grantBrand, $branchKey, 'project_management');
        if (empty($grant)) {
            return $this->fail('User does not have active PMS module access.');
        }
        $user = array(
            'branch_id' => $grant['branch_id'] ?? $branchKey,
            'access_level' => $grant['access_level'] ?? 'viewer',
            'access_status' => 'active',
        );

        if ($this->isProtectedErpAuthorityUser($db, $targetUserId, $brandId)) {
            return $this->fail('ERP Owner/Brand Admin permissions are authoritative and cannot be overridden from PMS.');
        }

        $catalog = $this->modulePermissionCatalog();
        foreach ($overrides as $key => $state) {
            if (!isset($catalog[$key])) continue;
            $state = strtolower(trim((string) $state));
            if (!in_array($state, array('', 'inherit', 'allow', 'deny'), true)) {
                return $this->fail('Invalid permission override state for ' . $key . '.');
            }
            if ($key === 'project_management.access' && !in_array($state, array('', 'inherit'), true)) {
                return $this->fail('PMS module access is controlled by ERP module access and cannot be overridden here.');
            }

            $permission = $this->erpFetchOne($db, 'SELECT id FROM erp_permissions WHERE permission_key=? LIMIT 1', array($key));
            $permissionId = (int) ($permission['id'] ?? 0);
            if ($permissionId <= 0) continue;

            if ($state === 'inherit' || $state === '') {
                $this->erpExecute(
                    $db,
                    'DELETE FROM erp_user_permission_overrides WHERE user_id=? AND brand_id=? AND permission_id=?',
                    array($targetUserId, $grantBrand, $permissionId)
                );
                continue;
            }

            $allowed = $state === 'allow' ? 1 : 0;
            $existing = $this->erpFetchOne(
                $db,
                'SELECT id FROM erp_user_permission_overrides WHERE user_id=? AND brand_id=? AND permission_id=? LIMIT 1',
                array($targetUserId, $grantBrand, $permissionId)
            );
            $row = array(
                'branch_id' => !empty($user['branch_id']) ? (int) $user['branch_id'] : null,
                'allowed' => $allowed,
                'reason' => 'Configured from PMS Roles & Permissions.',
                'updated_at' => $this->now(),
            );
            if (!empty($existing['id'])) {
                $this->erpUpdate($db, 'erp_user_permission_overrides', $row, array('id' => (int) $existing['id']));
            } else {
                $row += array(
                    'user_id' => $targetUserId,
                    'brand_id' => $grantBrand,
                    'permission_id' => $permissionId,
                    'created_by_user_id' => $this->actorErpUserId($context),
                    'created_at' => $this->now(),
                );
                $this->erpInsert($db, 'erp_user_permission_overrides', $row);
            }
        }

        $this->permissionAudit($context, $targetUserId, 0, '', 'user.permission_overrides', 'user_access', '', $this->jsonEncode($overrides), 'PMS user permission overrides updated.');
        return $this->ok(array(), 'User permission overrides saved.');
    }

    public function saveProjectRole(array $context, array $input): array
    {
        if (!$this->hasContextPermission($context, array('project_management.roles.manage', '*'))) {
            return $this->fail('Project role management permission is required.');
        }

        $brandId = $this->brandId($context);
        $this->ensureProjectRoleCatalog($brandId, $context);
        $roleId = $this->safeInt($input['id'] ?? 0, 0);
        $name = $this->safeString($input['role_name'] ?? '');
        $description = substr($this->safeString($input['description'] ?? ''), 0, 500);
        $access = $this->normalizeProjectAccessLevel($input['default_access_level'] ?? 'contribute');
        $status = (string) ($input['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name === '') {
            return $this->fail('Project role name is required.');
        }

        $reservedNames = array();
        foreach ($this->defaultProjectRoleDefinitions() as $def) {
            $reservedNames[strtolower((string) $def['name'])] = true;
        }

        if ($roleId > 0) {
            $role = $this->fetchOne(
                'SELECT * FROM ' . $this->tableName('project_roles') . ' WHERE id=? AND brand_id=? LIMIT 1',
                array($roleId, $brandId)
            );
            if (empty($role)) {
                return $this->fail('Project role not found.');
            }

            $roleKey = strtolower((string) ($role['role_key'] ?? ''));
            $isSystem = !empty($role['is_system']);
            if ($isSystem && $status !== 'active') {
                return $this->fail('System project roles cannot be disabled.');
            }
            if ($roleKey === 'project_owner') {
                $access = 'full';
                $status = 'active';
            }

            if (!$isSystem) {
                if (isset($reservedNames[strtolower($name)])) {
                    return $this->fail('That role name is reserved for a protected system project role.');
                }
                $duplicate = $this->fetchOne(
                    'SELECT id FROM ' . $this->tableName('project_roles') . ' WHERE brand_id=? AND id<>? AND LOWER(role_name)=LOWER(?) LIMIT 1',
                    array($brandId, $roleId, $name)
                );
                if (!empty($duplicate)) {
                    return $this->fail('A project role with this name already exists.');
                }

                if ($status === 'inactive') {
                    $assigned = (int) $this->scalar(
                        "SELECT COUNT(*) FROM " . $this->tableName('project_members') . " WHERE brand_id=? AND project_role_id=? AND status='active'",
                        array($brandId, $roleId),
                        0
                    );
                    if ($assigned > 0) {
                        return $this->fail('Reassign ' . $assigned . ' active project member(s) before disabling this project role.');
                    }
                }
            }

            $data = array(
                'description' => $description,
                'default_access_level' => $access,
                'status' => $status,
                'updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
                'updated_at' => $this->now(),
            );
            if (!$isSystem) {
                $data['role_name'] = $name;
            }

            $this->updateRows($this->tableName('project_roles'), $data, array('id' => $roleId, 'brand_id' => $brandId));

            $effectiveRoleName = $isSystem ? (string) ($role['role_name'] ?? $name) : $name;
            $this->executeStatement(
                'UPDATE ' . $this->tableName('project_members') . ' SET role_name=?, access_level=?, updated_at=? WHERE brand_id=? AND project_role_id=?',
                array($effectiveRoleName, $access, $this->now(), $brandId, $roleId)
            );

            $this->permissionAudit(
                $context,
                0,
                $roleId,
                '',
                'project_role.update',
                'project_role',
                $this->jsonEncode($role),
                $this->jsonEncode($data),
                'Project role updated.'
            );
            return $this->ok(array(), 'Project role updated.');
        }

        if (isset($reservedNames[strtolower($name)])) {
            return $this->fail('That role name is reserved for a protected system project role.');
        }

        $key = preg_replace('/[^a-z0-9]+/', '_', strtolower($name));
        $key = trim((string) $key, '_');
        if ($key === '') {
            return $this->fail('Project role key could not be generated.');
        }
        if (!empty($this->fetchOne(
            'SELECT id FROM ' . $this->tableName('project_roles') . ' WHERE brand_id=? AND (role_key=? OR LOWER(role_name)=LOWER(?)) LIMIT 1',
            array($brandId, $key, $name)
        ))) {
            return $this->fail('A project role with this name already exists.');
        }

        $id = $this->insertRow($this->tableName('project_roles'), array(
            'brand_id' => $brandId,
            'role_key' => $key,
            'role_name' => $name,
            'description' => $description,
            'default_access_level' => $access,
            'is_system' => 0,
            'status' => $status,
            'sort_order' => 100,
            'created_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
            'updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
            'created_at' => $this->now(),
        ));
        if ($id <= 0) {
            return $this->fail('Unable to create project role.');
        }

        // Every project role needs project visibility as its minimum usable grant.
        $this->insertRow($this->tableName('project_role_permissions'), array(
            'role_id' => $id,
            'permission_key' => 'project.view',
            'allowed' => 1,
            'created_at' => $this->now(),
        ));

        $this->permissionAudit($context, 0, $id, '', 'project_role.create', 'project_role', '', $name, 'Project role created.');
        return $this->ok(array('role_id' => $id), 'Project role created.');
    }

    public function saveProjectRolePermissions(array $context, int $roleId, array $permissionKeys): array
    {
        if (!$this->hasContextPermission($context, array('project_management.roles.manage', '*'))) {
            return $this->fail('Project role management permission is required.');
        }

        $brandId = $this->brandId($context);
        $role = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('project_roles') . ' WHERE id=? AND brand_id=? LIMIT 1',
            array($roleId, $brandId)
        );
        if (empty($role)) {
            return $this->fail('Project role not found.');
        }

        $catalog = $this->projectPermissionCatalog();
        $allowed = array();
        foreach ($catalog as $group) {
            foreach (($group['items'] ?? array()) as $item) {
                $key = (string) ($item['key'] ?? '');
                if ($key !== '') $allowed[$key] = true;
            }
        }

        $oldKeys = $this->projectRolePermissionKeys($roleId);
        $roleKey = strtolower((string) ($role['role_key'] ?? ''));

        if ($roleKey === 'project_owner') {
            $keys = array_keys($allowed);
        } else {
            $keys = array_values(array_unique(array_filter(
                array_map('strval', $permissionKeys),
                function ($key) use ($allowed) { return isset($allowed[$key]); }
            )));
            if (!in_array('project.view', $keys, true)) {
                $keys[] = 'project.view';
            }
        }

        $this->beginTransaction();
        try {
            $this->deleteRows($this->tableName('project_role_permissions'), array('role_id' => $roleId));
            foreach ($keys as $key) {
                $permId = $this->insertRow($this->tableName('project_role_permissions'), array(
                    'role_id' => $roleId,
                    'permission_key' => $key,
                    'allowed' => 1,
                    'created_at' => $this->now(),
                ));
                if ($permId <= 0) {
                    throw new \RuntimeException('Unable to save project role permission: ' . $key);
                }
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            return $this->fail($e->getMessage() !== '' ? $e->getMessage() : 'Unable to save project role permissions.');
        }

        $this->permissionAudit(
            $context,
            0,
            $roleId,
            '',
            'project_role.permissions',
            'project_role',
            $this->jsonEncode($oldKeys),
            $this->jsonEncode($keys),
            $roleKey === 'project_owner' ? 'Project Owner permissions verified as full project authority.' : 'Project role permissions updated.'
        );

        return $this->ok(
            array('permission_keys' => $keys),
            $roleKey === 'project_owner' ? 'Project Owner permissions are protected and remain fully enabled.' : 'Project role permissions saved.'
        );
    }

    public function getProjectRoles(array $context): array
    {
        $brandId = $this->brandId($context);
        $roleTable = $this->tableName('project_roles');
        $memberTable = $this->tableName('project_members');
        $permissionTable = $this->tableName('project_role_permissions');
        if (!$this->tableExists($roleTable)) {
            return array();
        }

        $memberCountSql = '0 AS member_count, ';
        if ($this->tableExists($memberTable) && $this->columnExists($memberTable, 'project_role_id')) {
            $memberCountSql = "(SELECT COUNT(*) FROM " . $memberTable . " pm WHERE pm.brand_id=r.brand_id AND pm.project_role_id=r.id AND pm.status='active') AS member_count, ";
        }
        $permissionCountSql = '0 AS permission_count ';
        if ($this->tableExists($permissionTable)) {
            $allowedClause = $this->columnExists($permissionTable, 'allowed') ? ' AND rp.allowed=1' : '';
            $permissionCountSql = '(SELECT COUNT(*) FROM ' . $permissionTable . ' rp WHERE rp.role_id=r.id' . $allowedClause . ') AS permission_count ';
        }
        $orderSql = $this->columnExists($roleTable, 'sort_order') ? 'r.sort_order ASC, r.role_name ASC' : 'r.role_name ASC, r.id ASC';
        $rows = $this->fetchAll(
            'SELECT r.*, ' . $memberCountSql . $permissionCountSql .
            'FROM ' . $roleTable . ' r WHERE r.brand_id=? ORDER BY ' . $orderSql,
            array($brandId)
        );

        foreach ($rows as &$row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['is_system'] = (int) ($row['is_system'] ?? 0);
            $row['member_count'] = (int) ($row['member_count'] ?? 0);
            $row['permission_count'] = (int) ($row['permission_count'] ?? 0);
            $row['permission_locked'] = strtolower((string) ($row['role_key'] ?? '')) === 'project_owner' ? 1 : 0;
        }
        unset($row);

        return $rows;
    }

    public function getEffectiveProjectPermissions(array $context, int $projectId): array
    {
        $catalogKeys = array();
        foreach ($this->projectPermissionCatalog() as $group) {
            foreach (($group['items'] ?? array()) as $item) {
                $key = trim((string) ($item['key'] ?? ''));
                if ($key !== '') $catalogKeys[$key] = true;
            }
        }

        if ($this->hasContextPermission($context, array('project_management.admin', '*'))) {
            return array_keys($catalogKeys);
        }

        $brandId = $this->brandId($context);
        $userId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        if ($projectId <= 0 || $userId <= 0 || !$this->tableExists($this->tableName('project_roles'))) {
            return array();
        }

        // Permission reads must remain SELECT-only (no catalog repair writes).
        $moduleMap = $this->projectPermissionModuleMap();
        $portfolioScope = $this->hasContextPermission($context, array('project_management.projects.manage'));

        if ($portfolioScope) {
            $effective = array();
            foreach (array_keys($catalogKeys) as $projectPermission) {
                $modulePermission = (string) ($moduleMap[$projectPermission] ?? '');
                if ($modulePermission === '' || $this->hasContextPermission($context, array($modulePermission, '*'))) {
                    $effective[] = $projectPermission;
                }
            }
            return array_values(array_unique($effective));
        }

        $member = $this->fetchOne(
            'SELECT pm.project_role_id, pm.role_name, pr.status AS role_status ' .
            'FROM ' . $this->tableName('project_members') . ' pm ' .
            'LEFT JOIN ' . $this->tableName('project_roles') . ' pr ON pr.id = pm.project_role_id AND pr.brand_id = pm.brand_id ' .
            "WHERE pm.brand_id=? AND pm.project_id=? AND pm.user_id=? AND pm.status='active' LIMIT 1",
            array($brandId, $projectId, $userId)
        );
        if (empty($member)) {
            return array();
        }
        if (!empty($member['role_status']) && strtolower((string) $member['role_status']) !== 'active') {
            return array();
        }

        $roleId = (int) ($member['project_role_id'] ?? 0);
        if ($roleId <= 0) {
            $role = $this->findProjectRoleByName($brandId, (string) ($member['role_name'] ?? ''));
            if (!empty($role) && strtolower((string) ($role['status'] ?? 'active')) !== 'active') {
                return array();
            }
            $roleId = (int) ($role['id'] ?? 0);
        }
        if ($roleId <= 0) {
            return array();
        }

        $rolePermissions = $this->projectRolePermissionKeys($roleId);
        $effective = array();
        foreach ($rolePermissions as $projectPermission) {
            if (!isset($catalogKeys[$projectPermission])) {
                continue;
            }
            $modulePermission = (string) ($moduleMap[$projectPermission] ?? '');
            if ($modulePermission !== '' && !$this->hasContextPermission($context, array($modulePermission, '*'))) {
                continue;
            }
            $effective[] = $projectPermission;
        }

        return array_values(array_unique($effective));
    }

    public function canModule(array $context, string $permissionKey): bool
    {
        $permissionKey = trim($permissionKey);
        if ($permissionKey === '') {
            return false;
        }
        return $this->hasContextPermission($context, array($permissionKey, '*'));
    }

    /** Phase 14F integration wrapper for project-specific terminal workflow semantics. */
    public function isTerminalWorkStatusForProject(array $context, int $projectId, string $status): bool
    {
        return $projectId > 0 && $this->isProjectTerminalWorkStatus($this->brandId($context), $projectId, $status);
    }

    public function canProject(array $context, int $projectId, string $permissionKey): bool
    {
        if ($projectId <= 0 || $permissionKey === '') {
            return false;
        }
        if ($this->hasContextPermission($context, array('project_management.admin', '*'))) {
            return true;
        }

        $moduleMap = $this->projectPermissionModuleMap();
        $modulePermission = (string) ($moduleMap[$permissionKey] ?? '');
        if ($modulePermission !== '' && !$this->hasContextPermission($context, array($modulePermission, '*'))) {
            return false;
        }

        // projects.manage expands the project scope to every project in the company,
        // but it does not bypass feature-specific module permissions.
        if ($this->hasContextPermission($context, array('project_management.projects.manage'))) {
            return true;
        }

        return in_array($permissionKey, $this->getEffectiveProjectPermissions($context, $projectId), true);
    }

    public function saveSetting(array $context, string $key, $value): array
    {
        if (!$this->hasContextPermission($context, array('project_management.settings.manage', '*'))) {
            return $this->fail('Company PMS settings require Settings Manage permission.');
        }
        $brandId = $this->brandId($context);
        $key = $this->safeString($key);
        if ($key === '') {
            return $this->fail('Setting key is required.');
        }

        $json = $this->jsonEncode($value);
        $existing = $this->fetchOne('SELECT id FROM ' . $this->tableName('settings') . ' WHERE brand_id = ? AND setting_key = ?', array($brandId, $key));
        if (!empty($existing['id'])) {
            $this->updateRows($this->tableName('settings'), array('setting_value_json' => $json, 'updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0)), array('id' => (int) $existing['id']));
        } else {
            $this->insertRow($this->tableName('settings'), array('brand_id' => $brandId, 'setting_key' => $key, 'setting_value_json' => $json, 'updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0), 'created_at' => $this->now()));
        }

        return $this->ok(array('setting_key' => $key), 'Setting saved.');
    }

    protected function addActivity(array $context, int $projectId, string $objectType, int $objectId, string $actionKey, string $message, $metadata = array()): void
    {
        try {
            $this->insertRow($this->tableName('activity_logs'), array(
                'brand_id' => $this->brandId($context),
                'project_id' => $projectId > 0 ? $projectId : null,
                'object_type' => $objectType,
                'object_id' => $objectId > 0 ? $objectId : null,
                'action_key' => $actionKey,
                'message' => $message,
                'actor_user_id' => $this->safeInt($context['external_user_id'] ?? 0, 0),
                'actor_name' => $this->safeString($context['display_name'] ?? 'ERP User'),
                'metadata_json' => $this->jsonEncode($metadata),
                'created_at' => $this->now(),
            ));
        } catch (\Throwable $e) {
            log_message('warning', 'PMS activity log failed: ' . $e->getMessage());
        }
    }

    private function normalizeProjectAccessLevel($value): string
    {
        $value = $this->safeString($value);
        $allowed = array('full', 'manage_work', 'contribute', 'review_only', 'view_only');
        return in_array($value, $allowed, true) ? $value : 'contribute';
    }

    private function syncProjectOwnerMembership(array $context, int $projectId, int $ownerUserId, string $ownerName): void
    {
        $brandId = $this->brandId($context);
        if ($projectId <= 0 || $ownerUserId <= 0) {
            throw new \RuntimeException('A valid project owner is required.');
        }
        if (!$this->canProject($context, $projectId, 'project.owner.transfer')) {
            throw new \RuntimeException('You do not have permission to transfer project ownership.');
        }

        $this->ensureProjectRoleCatalog($brandId, $context);
        $ownerRole = $this->findProjectRoleByName($brandId, 'Project Owner');
        $managerRole = $this->findProjectRoleByName($brandId, 'Project Manager');
        $ownerRoleId = (int) ($ownerRole['id'] ?? 0);
        $managerRoleId = (int) ($managerRole['id'] ?? 0);

        $currentOwners = $this->fetchAll(
            "SELECT id, user_id FROM " . $this->tableName('project_members') . " WHERE brand_id = ? AND project_id = ? AND status = 'active' AND role_name = 'Project Owner'",
            array($brandId, $projectId)
        );
        foreach ($currentOwners as $currentOwner) {
            if ((int) ($currentOwner['user_id'] ?? 0) === $ownerUserId) {
                continue;
            }
            $this->updateRows(
                $this->tableName('project_members'),
                array('role_name' => 'Project Manager', 'project_role_id' => $managerRoleId > 0 ? $managerRoleId : null, 'access_level' => 'manage_work', 'updated_at' => $this->now()),
                array('id' => (int) ($currentOwner['id'] ?? 0), 'brand_id' => $brandId)
            );
        }

        $newOwnerMember = $this->fetchOne(
            "SELECT id FROM " . $this->tableName('project_members') . " WHERE brand_id = ? AND project_id = ? AND user_id = ? AND status = 'active' LIMIT 1",
            array($brandId, $projectId, $ownerUserId)
        );
        if (empty($newOwnerMember)) {
            throw new \RuntimeException('The selected owner is not an active project member.');
        }

        $this->updateRows(
            $this->tableName('project_members'),
            array('role_name' => 'Project Owner', 'project_role_id' => $ownerRoleId > 0 ? $ownerRoleId : null, 'access_level' => 'full', 'display_name' => $ownerName, 'updated_at' => $this->now()),
            array('id' => (int) $newOwnerMember['id'], 'brand_id' => $brandId)
        );

        $this->addActivity($context, $projectId, 'project_member', (int) $newOwnerMember['id'], 'project_owner_changed', 'Project owner changed to ' . $ownerName . '.', array('owner_user_id' => $ownerUserId));
    }

    private function reportDate($value): string
    {
        $value = trim((string) ($value ?? ''));
        if ($value === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return '';
        }
        return $value;
    }

    private function reportProjectHealth(int $brandId, array $projectIds, string $status, int $ownerUserId, string $dateFrom, string $dateTo): array
    {
        $ph = implode(',', array_fill(0, count($projectIds), '?'));
        $where = array('p.brand_id = ?', 'p.id IN (' . $ph . ')', 'p.deleted_at IS NULL');
        $params = array_merge(array($brandId), $projectIds);
        if ($status !== '') {
            $where[] = 'LOWER(p.status) = ?';
            $params[] = $status;
        }
        if ($ownerUserId > 0) {
            $where[] = 'p.owner_user_id = ?';
            $params[] = $ownerUserId;
        }
        if ($dateFrom !== '') {
            $where[] = '(p.due_date IS NULL OR p.due_date >= ?)';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where[] = '(p.due_date IS NULL OR p.due_date <= ?)';
            $params[] = $dateTo;
        }

        $terminal = $this->projectAwareWorkStatusPredicate('wi.project_id', 'wi.status', $brandId, $projectIds, true);
        $sql = 'SELECT p.id, p.project_code, p.title AS project_title, COALESCE(t.template_name, p.template_key) AS template_name, p.status, p.health, p.owner_user_id, p.owner_name, p.due_date, p.progress, ' .
            '(SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' wi WHERE wi.brand_id = p.brand_id AND wi.project_id = p.id AND wi.deleted_at IS NULL AND NOT (' . $terminal['sql'] . ')) AS open_work, ' .
            '(SELECT COUNT(*) FROM ' . $this->tableName('work_items') . " wi WHERE wi.brand_id = p.brand_id AND wi.project_id = p.id AND wi.deleted_at IS NULL AND (LOWER(wi.status) LIKE '%blocked%' OR LOWER(wi.status) LIKE '%rework%' OR LOWER(wi.status) LIKE '%exception%')) AS blocked_work, " .
            '(SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' wi WHERE wi.brand_id = p.brand_id AND wi.project_id = p.id AND wi.deleted_at IS NULL AND wi.due_date IS NOT NULL AND wi.due_date < CURDATE() AND NOT (' . $terminal['sql'] . ')) AS overdue_work, ' .
            '(SELECT COUNT(*) FROM ' . $this->tableName('milestones') . " m WHERE m.brand_id = p.brand_id AND m.project_id = p.id AND LOWER(m.status) NOT IN ('completed','cancelled') AND (LOWER(m.health) IN ('at_risk','at risk','blocked','delayed') OR (m.due_date IS NOT NULL AND m.due_date < CURDATE()))) AS risk_milestones " .
            'FROM ' . $this->tableName('projects') . ' p LEFT JOIN ' . $this->tableName('templates') . ' t ON t.template_key = p.template_key ' .
            'LEFT JOIN ' . $this->tableName('brand_template_settings') . ' bts ON bts.brand_id = p.brand_id AND bts.template_key = p.template_key ' .
            'WHERE ' . implode(' AND ', $where) . ' ORDER BY FIELD(LOWER(p.health), \'blocked\',\'delayed\',\'at_risk\',\'at risk\',\'watch\',\'healthy\'), p.due_date IS NULL, p.due_date ASC, p.title ASC LIMIT 500';
        $rows = $this->fetchAll($sql, array_merge($terminal['params'], $terminal['params'], $params));
        foreach ($rows as &$row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['owner_user_id'] = (int) ($row['owner_user_id'] ?? 0);
            $row['progress'] = (int) ($row['progress'] ?? 0);
            $row['open_work'] = (int) ($row['open_work'] ?? 0);
            $row['blocked_work'] = (int) ($row['blocked_work'] ?? 0);
            $row['overdue_work'] = (int) ($row['overdue_work'] ?? 0);
            $row['risk_milestones'] = (int) ($row['risk_milestones'] ?? 0);
        }
        unset($row);

        $this->attachPlannedVsActual($brandId, $rows);

        return $rows;
    }

    /**
     * Planned estimate -> approved actual -> variance, per project.
     *
     * Planned effort comes from the work item estimate text, parsed by
     * estimateTextMinutes(), which deliberately returns 0 for story-point
     * estimates: points are a sizing unit and are never converted into hours.
     * Actual effort is APPROVED timesheet minutes only. Variance is
     * actual - planned, so a positive value means over the estimate.
     *
     * @param array<int,array<string,mixed>> $rows
     */
    private function attachPlannedVsActual(int $brandId, array &$rows): void
    {
        if (empty($rows)) {
            return;
        }

        $projectIds = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $projectIds[$id] = $id;
            }
        }
        if (empty($projectIds)) {
            return;
        }
        $projectIds = array_values($projectIds);
        $ph = implode(',', array_fill(0, count($projectIds), '?'));
        $params = array_merge(array($brandId), $projectIds);

        $plannedMinutes = array();
        $pointsOnly = array();
        $estimateRows = $this->fetchAll(
            'SELECT project_id, estimate_text FROM ' . $this->tableName('work_items')
            . ' WHERE brand_id = ? AND project_id IN (' . $ph . ") AND deleted_at IS NULL AND COALESCE(estimate_text,'') <> ''",
            $params
        );
        foreach ($estimateRows as $estimateRow) {
            $projectId = (int) ($estimateRow['project_id'] ?? 0);
            if ($projectId <= 0) {
                continue;
            }
            $minutes = $this->estimateTextMinutes((string) ($estimateRow['estimate_text'] ?? ''));
            if ($minutes > 0) {
                $plannedMinutes[$projectId] = ($plannedMinutes[$projectId] ?? 0) + $minutes;
            } else {
                // Sized in points (or unparseable). Counted separately so the
                // report can disclose that planned effort is incomplete instead
                // of silently reporting a smaller estimate.
                $pointsOnly[$projectId] = ($pointsOnly[$projectId] ?? 0) + 1;
            }
        }

        $actualMinutes = array();
        $actualRows = $this->fetchAll(
            'SELECT project_id, COALESCE(SUM(minutes), 0) AS approved_minutes FROM ' . $this->tableName('timesheets')
            . ' WHERE brand_id = ? AND project_id IN (' . $ph . ") AND LOWER(TRIM(COALESCE(status,''))) = 'approved' GROUP BY project_id",
            $params
        );
        foreach ($actualRows as $actualRow) {
            $projectId = (int) ($actualRow['project_id'] ?? 0);
            if ($projectId > 0) {
                $actualMinutes[$projectId] = (int) ($actualRow['approved_minutes'] ?? 0);
            }
        }

        foreach ($rows as &$row) {
            $projectId = (int) ($row['id'] ?? 0);
            $planned = (int) ($plannedMinutes[$projectId] ?? 0);
            $actual = (int) ($actualMinutes[$projectId] ?? 0);
            $row['planned_minutes'] = $planned;
            $row['planned_hours'] = round($planned / 60, 2);
            $row['approved_actual_minutes'] = $actual;
            $row['approved_actual_hours'] = round($actual / 60, 2);
            $row['variance_minutes'] = $actual - $planned;
            $row['variance_hours'] = round(($actual - $planned) / 60, 2);
            $row['variance_percent'] = $planned > 0 ? round((($actual - $planned) / $planned) * 100, 1) : null;
            $row['planned_unestimated_items'] = (int) ($pointsOnly[$projectId] ?? 0);
            $row['planned_is_partial'] = $planned <= 0 || !empty($pointsOnly[$projectId]);
        }
        unset($row);
    }

    private function reportDelayedWork(int $brandId, array $projectIds, string $status, int $ownerUserId, string $dateFrom, string $dateTo): array
    {
        $ph = implode(',', array_fill(0, count($projectIds), '?'));
        $terminal = $this->projectAwareWorkStatusPredicate('w.project_id', 'w.status', $brandId, $projectIds, true);
        $blocked = "(LOWER(w.status) LIKE '%blocked%' OR LOWER(w.status) LIKE '%rework%' OR LOWER(w.status) LIKE '%exception%')";
        $where = array('w.brand_id = ?', 'w.project_id IN (' . $ph . ')', 'w.deleted_at IS NULL', 'NOT (' . $terminal['sql'] . ')', '((w.due_date IS NOT NULL AND w.due_date < CURDATE()) OR ' . $blocked . ')');
        $params = array_merge(array($brandId), $projectIds, $terminal['params']);
        if ($status !== '') {
            $where[] = 'LOWER(w.status) = ?';
            $params[] = $status;
        }
        if ($ownerUserId > 0) {
            $where[] = 'w.owner_user_id = ?';
            $params[] = $ownerUserId;
        }
        if ($dateFrom !== '') {
            $where[] = 'w.due_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where[] = 'w.due_date <= ?';
            $params[] = $dateTo;
        }
        $rows = $this->fetchAll(
            'SELECT w.id, w.item_code, w.title, w.work_type, w.status, w.priority, w.owner_user_id, w.owner_name, w.due_date, w.blocked_reason, p.project_code, p.title AS project_title, ' .
            'CASE WHEN w.due_date IS NOT NULL AND w.due_date < CURDATE() THEN DATEDIFF(CURDATE(), w.due_date) ELSE 0 END AS days_late, ' .
            'CASE WHEN ' . $blocked . " THEN 'Blocked' WHEN w.due_date IS NOT NULL AND w.due_date < CURDATE() THEN 'Overdue' ELSE 'Attention' END AS attention_reason " .
            'FROM ' . $this->tableName('work_items') . ' w INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = w.project_id AND p.brand_id = w.brand_id AND p.deleted_at IS NULL ' .
            'WHERE ' . implode(' AND ', $where) . ' ORDER BY days_late DESC, FIELD(LOWER(w.priority), \'critical\',\'high\',\'normal\',\'medium\',\'low\'), w.due_date ASC, w.id DESC LIMIT 500',
            $params
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['owner_user_id'] = (int) ($row['owner_user_id'] ?? 0);
            $row['days_late'] = (int) ($row['days_late'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    private function reportMilestoneProgress(int $brandId, array $projectIds, string $status, int $ownerUserId, string $dateFrom, string $dateTo): array
    {
        $ph = implode(',', array_fill(0, count($projectIds), '?'));
        $where = array('m.brand_id = ?', 'm.project_id IN (' . $ph . ')');
        $params = array_merge(array($brandId), $projectIds);
        if ($status !== '') {
            // Milestone statuses are stored with underscores ('in_progress',
            // 'at_risk') while the filter control sends spaced labels, so an
            // exact comparison never matched and the report rendered a normal
            // empty state instead of signalling a broken filter.
            $where[] = "REPLACE(LOWER(TRIM(m.status)), ' ', '_') = ?";
            $params[] = str_replace(' ', '_', $status);
        }
        if ($ownerUserId > 0) {
            $where[] = 'm.owner_user_id = ?';
            $params[] = $ownerUserId;
        }
        if ($dateFrom !== '') {
            $where[] = 'm.due_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where[] = 'm.due_date <= ?';
            $params[] = $dateTo;
        }

        $linked = '0 AS linked_items, 0 AS linked_completed_items, 0 AS linked_cancelled_items, 0 AS linked_resolved_items, 0 AS linked_blocked_items, 0 AS linked_overdue_items';
        $rows = $this->fetchAll(
            'SELECT m.id, m.title, m.status, m.health, m.owner_user_id, m.owner_name, m.start_date, m.due_date, m.progress, p.project_code, p.title AS project_title, ' . $linked . ' ' .
            'FROM ' . $this->tableName('milestones') . ' m INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = m.project_id AND p.brand_id = m.brand_id AND p.deleted_at IS NULL ' .
            'WHERE ' . implode(' AND ', $where) . ' ORDER BY m.due_date IS NULL, m.due_date ASC, m.id DESC LIMIT 500',
            $params
        );
        $reportMilestoneIds = array_values(array_filter(array_map(static function (array $row): int {
            return (int) ($row['id'] ?? 0);
        }, $rows)));
        $reportMilestoneStats = $this->milestoneWorkStateStats($brandId, $reportMilestoneIds);
        foreach ($rows as &$row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            if (isset($reportMilestoneStats[$row['id']])) {
                $row = array_merge($row, $reportMilestoneStats[$row['id']]);
            }
            $row['owner_user_id'] = (int) ($row['owner_user_id'] ?? 0);
            $row['linked_items'] = (int) ($row['linked_items'] ?? 0);
            $row['linked_completed_items'] = (int) ($row['linked_completed_items'] ?? 0);
            $row['linked_cancelled_items'] = (int) ($row['linked_cancelled_items'] ?? 0);
            $row['linked_resolved_items'] = (int) ($row['linked_resolved_items'] ?? 0);
            $row['linked_blocked_items'] = (int) ($row['linked_blocked_items'] ?? 0);
            $row['linked_overdue_items'] = (int) ($row['linked_overdue_items'] ?? 0);
            $denominator = max(0, $row['linked_items'] - $row['linked_cancelled_items']);
            $row['progress'] = $row['linked_items'] > 0
                ? ($denominator > 0 ? (int) round(($row['linked_completed_items'] / $denominator) * 100) : ($row['linked_resolved_items'] >= $row['linked_items'] ? 100 : (int) ($row['progress'] ?? 0)))
                : (int) ($row['progress'] ?? 0);
            $row['is_overdue'] = !in_array(strtolower((string) ($row['status'] ?? '')), array('completed', 'cancelled'), true) && !empty($row['due_date']) && (string) $row['due_date'] < date('Y-m-d');
        }
        unset($row);
        return $rows;
    }

    private function reportWorkload(int $brandId, array $projectIds, int $ownerUserId, string $dateFrom, string $dateTo): array
    {
        $ph = implode(',', array_fill(0, count($projectIds), '?'));
        $terminal = $this->projectAwareWorkStatusPredicate('w.project_id', 'w.status', $brandId, $projectIds, true);
        $blocked = "(LOWER(w.status) LIKE '%blocked%' OR LOWER(w.status) LIKE '%rework%' OR LOWER(w.status) LIKE '%exception%')";
        $where = array('w.brand_id = ?', 'w.project_id IN (' . $ph . ')', 'w.deleted_at IS NULL');
        $params = array_merge(array($brandId), $projectIds);
        if ($ownerUserId > 0) {
            $where[] = 'w.owner_user_id = ?';
            $params[] = $ownerUserId;
        }
        if ($dateFrom !== '') {
            $where[] = '(w.due_date IS NULL OR w.due_date >= ?)';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where[] = '(w.due_date IS NULL OR w.due_date <= ?)';
            $params[] = $dateTo;
        }
        $rows = $this->fetchAll(
            // Group by one identity per person. Grouping by (owner_user_id,
            // owner_name) split a single person into several rows whenever the
            // denormalized owner_name differed between work items, and each of
            // those rows then claimed that person's full logged time.
            'SELECT COALESCE(w.owner_user_id, 0) AS owner_user_id, MAX(COALESCE(NULLIF(w.owner_name, \'\'), \'Unassigned\')) AS owner_name, COUNT(DISTINCT w.project_id) AS project_count, COUNT(*) AS assigned_total, ' .
            'SUM(CASE WHEN NOT (' . $terminal['sql'] . ') THEN 1 ELSE 0 END) AS open_work, ' .
            'SUM(CASE WHEN ' . $blocked . ' THEN 1 ELSE 0 END) AS blocked_work, ' .
            'SUM(CASE WHEN w.due_date IS NOT NULL AND w.due_date < CURDATE() AND NOT (' . $terminal['sql'] . ') THEN 1 ELSE 0 END) AS overdue_work, ' .
            'SUM(CASE WHEN w.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND NOT (' . $terminal['sql'] . ') THEN 1 ELSE 0 END) AS due_soon ' .
            'FROM ' . $this->tableName('work_items') . ' w WHERE ' . implode(' AND ', $where) . " GROUP BY COALESCE(w.owner_user_id, 0), CASE WHEN COALESCE(w.owner_user_id, 0) > 0 THEN '' ELSE LOWER(COALESCE(NULLIF(w.owner_name, ''), 'Unassigned')) END" .
            ' ORDER BY overdue_work DESC, blocked_work DESC, open_work DESC, owner_name ASC LIMIT 500',
            array_merge($terminal['params'], $terminal['params'], $terminal['params'], $params)
        );

        // Approved-only: the Workload report's Logged Hours column is official actual effort.
        $timeWhere = array('ts.brand_id = ?', 'ts.project_id IN (' . $ph . ')', "LOWER(TRIM(COALESCE(ts.status,''))) = 'approved'");
        $timeParams = array_merge(array($brandId), $projectIds);
        if ($ownerUserId > 0) {
            $timeWhere[] = 'ts.user_id = ?';
            $timeParams[] = $ownerUserId;
        }
        if ($dateFrom !== '') {
            $timeWhere[] = 'ts.work_date >= ?';
            $timeParams[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $timeWhere[] = 'ts.work_date <= ?';
            $timeParams[] = $dateTo;
        }
        $timeRows = $this->fetchAll(
            'SELECT COALESCE(ts.user_id, 0) AS user_id, LOWER(ts.display_name) AS display_key, SUM(ts.minutes) AS logged_minutes FROM ' . $this->tableName('timesheets') . ' ts WHERE ' . implode(' AND ', $timeWhere) . ' GROUP BY ts.user_id, LOWER(ts.display_name)',
            $timeParams
        );
        // Index each timesheet group under exactly one key. Populating both an id
        // key and a name key meant one person's minutes were reported twice when
        // GROUP BY owner_user_id, owner_name produced both an id row and a
        // name-only row for the same human.
        $timeByUser = array();
        $timeByName = array();
        foreach ($timeRows as $timeRow) {
            $uid = (int) ($timeRow['user_id'] ?? 0);
            $minutes = (int) ($timeRow['logged_minutes'] ?? 0);
            if ($uid > 0) {
                $timeByUser[$uid] = ($timeByUser[$uid] ?? 0) + $minutes;
                continue;
            }
            $nameKey = (string) ($timeRow['display_key'] ?? '');
            if ($nameKey !== '') {
                $timeByName[$nameKey] = ($timeByName[$nameKey] ?? 0) + $minutes;
            }
        }
        foreach ($rows as &$row) {
            $uid = (int) ($row['owner_user_id'] ?? 0);
            $nameKey = strtolower((string) ($row['owner_name'] ?? ''));
            $minutes = $uid > 0 ? (int) ($timeByUser[$uid] ?? 0) : (int) ($timeByName[$nameKey] ?? 0);
            foreach (array('project_count', 'assigned_total', 'open_work', 'blocked_work', 'overdue_work', 'due_soon') as $key) {
                $row[$key] = (int) ($row[$key] ?? 0);
            }
            $row['owner_user_id'] = $uid;
            $row['logged_minutes'] = $minutes;
            $row['logged_hours'] = round($minutes / 60, 2);
        }
        unset($row);
        return $rows;
    }

    private function reportTemplateUsage(int $brandId, array $projectIds, string $status, int $ownerUserId, string $dateFrom, string $dateTo): array
    {
        $ph = implode(',', array_fill(0, count($projectIds), '?'));
        $where = array('p.brand_id = ?', 'p.id IN (' . $ph . ')', 'p.deleted_at IS NULL');
        $params = array_merge(array($brandId), $projectIds);
        if ($status !== '') {
            $where[] = 'LOWER(p.status) = ?';
            $params[] = $status;
        }
        if ($ownerUserId > 0) {
            $where[] = 'p.owner_user_id = ?';
            $params[] = $ownerUserId;
        }
        if ($dateFrom !== '') {
            $where[] = 'DATE(p.created_at) >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where[] = 'DATE(p.created_at) <= ?';
            $params[] = $dateTo;
        }
        $rows = $this->fetchAll(
            'SELECT p.template_key, COALESCE(t.template_name, p.template_key) AS template_name, COUNT(*) AS project_count, GROUP_CONCAT(p.id ORDER BY p.id ASC) AS project_ids_csv, ' .
            "SUM(CASE WHEN LOWER(p.status) = 'active' THEN 1 ELSE 0 END) AS active_projects, " .
            "SUM(CASE WHEN LOWER(p.health) IN ('at_risk','at risk','blocked','delayed') THEN 1 ELSE 0 END) AS attention_projects " .
            'FROM ' . $this->tableName('projects') . ' p LEFT JOIN ' . $this->tableName('templates') . ' t ON t.template_key = p.template_key ' .
            'LEFT JOIN ' . $this->tableName('brand_template_settings') . ' bts ON bts.brand_id = p.brand_id AND bts.template_key = p.template_key WHERE ' . implode(' AND ', $where) . ' GROUP BY p.template_key, t.template_name ORDER BY project_count DESC, template_name ASC',
            $params
        );
        foreach ($rows as &$row) {
            $ids = array_values(array_filter(array_map('intval', explode(',', (string) ($row['project_ids_csv'] ?? '')))));
            unset($row['project_ids_csv']);
            $row['project_count'] = (int) ($row['project_count'] ?? 0);
            $row['active_projects'] = (int) ($row['active_projects'] ?? 0);
            $row['attention_projects'] = (int) ($row['attention_projects'] ?? 0);
            $row['open_work'] = 0;
            $row['blocked_work'] = 0;
            if (!empty($ids)) {
                $iph = implode(',', array_fill(0, count($ids), '?'));
                $ip = array_merge(array($brandId), $ids);
                $terminal = $this->projectAwareWorkStatusPredicate('w.project_id', 'w.status', $brandId, $ids, true);
                $row['open_work'] = (int) $this->scalar('SELECT COUNT(*) FROM ' . $this->tableName('work_items') . " w WHERE w.brand_id = ? AND w.project_id IN (" . $iph . ") AND w.deleted_at IS NULL AND NOT (" . $terminal['sql'] . ")", array_merge($ip, $terminal['params']), 0);
                $row['blocked_work'] = (int) $this->scalar('SELECT COUNT(*) FROM ' . $this->tableName('work_items') . " w WHERE w.brand_id = ? AND w.project_id IN (" . $iph . ") AND w.deleted_at IS NULL AND (LOWER(w.status) LIKE '%blocked%' OR LOWER(w.status) LIKE '%rework%' OR LOWER(w.status) LIKE '%exception%')", $ip, 0);
            }
        }
        unset($row);
        return $rows;
    }

    private function reportWorkCompletion(int $brandId, array $projectIds, string $status, int $ownerUserId, string $dateFrom, string $dateTo): array
    {
        $ph = implode(',', array_fill(0, count($projectIds), '?'));
        $terminal = $this->projectAwareWorkStatusPredicate('w.project_id', 'w.status', $brandId, $projectIds, true);
        $completion = $this->projectAwareWorkStatusPredicate('w.project_id', 'w.status', $brandId, $projectIds, false);
        $blocked = "(LOWER(w.status) LIKE '%blocked%' OR LOWER(w.status) LIKE '%rework%' OR LOWER(w.status) LIKE '%exception%')";
        $where = array('w.brand_id = ?', 'w.project_id IN (' . $ph . ')', 'w.deleted_at IS NULL');
        $params = array_merge(array($brandId), $projectIds);
        if ($status !== '') {
            $where[] = 'LOWER(w.status) = ?';
            $params[] = $status;
        }
        if ($ownerUserId > 0) {
            $where[] = 'w.owner_user_id = ?';
            $params[] = $ownerUserId;
        }
        if ($dateFrom !== '') {
            $where[] = '(w.due_date IS NULL OR w.due_date >= ?)';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where[] = '(w.due_date IS NULL OR w.due_date <= ?)';
            $params[] = $dateTo;
        }
        $rows = $this->fetchAll(
            'SELECT p.id AS project_id, p.project_code, p.title AS project_title, COUNT(*) AS total_work, ' .
            'SUM(CASE WHEN ' . $completion['sql'] . ' THEN 1 ELSE 0 END) AS completed_work, ' .
            'SUM(CASE WHEN NOT (' . $terminal['sql'] . ') THEN 1 ELSE 0 END) AS pending_work, ' .
            'SUM(CASE WHEN ' . $blocked . ' THEN 1 ELSE 0 END) AS blocked_work, ' .
            'SUM(CASE WHEN w.due_date IS NOT NULL AND w.due_date < CURDATE() AND NOT (' . $terminal['sql'] . ') THEN 1 ELSE 0 END) AS overdue_work, ' .
            "SUM(CASE WHEN LOWER(TRIM(w.status)) = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_work " .
            'FROM ' . $this->tableName('work_items') . ' w INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = w.project_id AND p.brand_id = w.brand_id AND p.deleted_at IS NULL ' .
            'WHERE ' . implode(' AND ', $where) . ' GROUP BY p.id, p.project_code, p.title ORDER BY overdue_work DESC, blocked_work DESC, pending_work DESC, p.title ASC LIMIT 500',
            array_merge($completion['params'], $terminal['params'], $terminal['params'], $params)
        );
        foreach ($rows as &$row) {
            foreach (array('project_id', 'total_work', 'completed_work', 'cancelled_work', 'pending_work', 'blocked_work', 'overdue_work') as $key) {
                $row[$key] = (int) ($row[$key] ?? 0);
            }
            $completionDenominator = max(0, $row['total_work'] - $row['cancelled_work']);
            $row['completion_percent'] = $completionDenominator > 0 ? (int) round(($row['completed_work'] / $completionDenominator) * 100) : 0;
        }
        unset($row);
        return $rows;
    }

    private function reportTimesheetSummary(int $brandId, array $projectIds, string $status, int $ownerUserId, string $dateFrom, string $dateTo): array
    {
        $ph = implode(',', array_fill(0, count($projectIds), '?'));
        $where = array('ts.brand_id = ?', 'ts.project_id IN (' . $ph . ')');
        $params = array_merge(array($brandId), $projectIds);
        if ($status !== '') {
            $where[] = 'LOWER(ts.status) = ?';
            $params[] = $status;
        }
        if ($ownerUserId > 0) {
            $where[] = 'ts.user_id = ?';
            $params[] = $ownerUserId;
        }
        if ($dateFrom !== '') {
            $where[] = 'ts.work_date >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where[] = 'ts.work_date <= ?';
            $params[] = $dateTo;
        }
        $rows = $this->fetchAll(
            'SELECT COALESCE(ts.user_id, 0) AS user_id, ts.display_name, p.project_code, p.title AS project_title, COUNT(*) AS entry_count, SUM(ts.minutes) AS total_minutes, ' .
            "SUM(CASE WHEN LOWER(ts.status) = 'draft' THEN ts.minutes ELSE 0 END) AS draft_minutes, " .
            "SUM(CASE WHEN LOWER(ts.status) = 'submitted' THEN ts.minutes ELSE 0 END) AS submitted_minutes, " .
            "SUM(CASE WHEN LOWER(ts.status) = 'approved' THEN ts.minutes ELSE 0 END) AS approved_minutes, " .
            "SUM(CASE WHEN LOWER(ts.status) = 'rejected' THEN ts.minutes ELSE 0 END) AS rejected_minutes " .
            'FROM ' . $this->tableName('timesheets') . ' ts INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = ts.project_id AND p.brand_id = ts.brand_id AND p.deleted_at IS NULL ' .
            'WHERE ' . implode(' AND ', $where) . ' GROUP BY ts.user_id, ts.display_name, p.project_code, p.title ORDER BY total_minutes DESC, ts.display_name ASC LIMIT 500',
            $params
        );
        foreach ($rows as &$row) {
            foreach (array('user_id', 'entry_count', 'total_minutes', 'draft_minutes', 'submitted_minutes', 'approved_minutes', 'rejected_minutes') as $key) {
                $row[$key] = (int) ($row[$key] ?? 0);
            }
            foreach (array('total', 'draft', 'submitted', 'approved', 'rejected') as $prefix) {
                $row[$prefix . '_hours'] = round(((int) ($row[$prefix . '_minutes'] ?? 0)) / 60, 2);
            }
        }
        unset($row);
        return $rows;
    }

    private function reportBlockedWork(int $brandId, array $projectIds, string $status, int $ownerUserId, string $dateFrom, string $dateTo): array
    {
        $ph = implode(',', array_fill(0, count($projectIds), '?'));
        $blocked = "(LOWER(w.status) LIKE '%blocked%' OR LOWER(w.status) LIKE '%rework%' OR LOWER(w.status) LIKE '%exception%')";
        $where = array('w.brand_id = ?', 'w.project_id IN (' . $ph . ')', 'w.deleted_at IS NULL', $blocked);
        $params = array_merge(array($brandId), $projectIds);
        if ($status !== '') {
            $where[] = 'LOWER(w.status) = ?';
            $params[] = $status;
        }
        if ($ownerUserId > 0) {
            $where[] = 'w.owner_user_id = ?';
            $params[] = $ownerUserId;
        }
        if ($dateFrom !== '') {
            $where[] = '(w.due_date IS NULL OR w.due_date >= ?)';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '') {
            $where[] = '(w.due_date IS NULL OR w.due_date <= ?)';
            $params[] = $dateTo;
        }
        $rows = $this->fetchAll(
            'SELECT w.id, w.item_code, w.title, w.work_type, w.status, w.priority, w.owner_user_id, w.owner_name, w.due_date, w.blocked_reason, p.project_code, p.title AS project_title, ' .
            'CASE WHEN w.due_date IS NOT NULL AND w.due_date < CURDATE() THEN DATEDIFF(CURDATE(), w.due_date) ELSE 0 END AS days_late ' .
            'FROM ' . $this->tableName('work_items') . ' w INNER JOIN ' . $this->tableName('projects') . ' p ON p.id = w.project_id AND p.brand_id = w.brand_id AND p.deleted_at IS NULL ' .
            'WHERE ' . implode(' AND ', $where) . ' ORDER BY days_late DESC, FIELD(LOWER(w.priority), \'critical\',\'high\',\'normal\',\'medium\',\'low\'), w.due_date ASC, w.id DESC LIMIT 500',
            $params
        );
        foreach ($rows as &$row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['owner_user_id'] = (int) ($row['owner_user_id'] ?? 0);
            $row['days_late'] = (int) ($row['days_late'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    private function getDashboardProjectScope(array $context): array
    {
        $brandId = $this->brandId($context);
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        $portfolioPermissions = array(
            '*',
            'project_management.projects.manage',
            'project_management.settings.manage',
            'project_management.dashboard.portfolio',
        );
        $portfolio = false;
        foreach ($portfolioPermissions as $permission) {
            if (in_array($permission, $permissions, true)) {
                $portfolio = true;
                break;
            }
        }

        if ($portfolio) {
            $rows = $this->fetchAll(
                'SELECT id FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND deleted_at IS NULL ORDER BY id ASC',
                array($brandId)
            );
            $ids = array();
            foreach ($rows as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
            return array(
                'mode' => 'portfolio',
                'label' => 'Portfolio view',
                'project_ids' => $ids,
                'project_count' => count($ids),
            );
        }

        $userId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $displayName = strtolower($this->safeString($context['display_name'] ?? ''));
        if ($userId <= 0 && $displayName === '') {
            return array('mode' => 'member', 'label' => 'My project view', 'project_ids' => array(), 'project_count' => 0);
        }

        $whereIdentity = $userId > 0 ? '(pm.user_id = ? OR p.owner_user_id = ?)' : '(LOWER(pm.display_name) = ? OR LOWER(p.owner_name) = ?)';
        $identityValue = $userId > 0 ? $userId : $displayName;
        $rows = $this->fetchAll(
            'SELECT DISTINCT p.id FROM ' . $this->tableName('projects') . ' p ' .
            'LEFT JOIN ' . $this->tableName('project_members') . " pm ON pm.brand_id = p.brand_id AND pm.project_id = p.id AND pm.status = 'active' " .
            'WHERE p.brand_id = ? AND p.deleted_at IS NULL AND ' . $whereIdentity . ' ORDER BY p.id ASC',
            array($brandId, $identityValue, $identityValue)
        );
        $ids = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array(
            'mode' => 'member',
            'label' => 'My project view',
            'project_ids' => $ids,
            'project_count' => count($ids),
        );
    }

    /**
     * Return the project ids that the current ERP/PMS identity may read.
     * API/module permissions remain the capability ceiling; this helper
     * enforces the project boundary so reads cannot cross projects in a brand.
     */
    private function getReadableProjectIds(array $context): array
    {
        $scope = $this->getDashboardProjectScope($context);
        $ids = is_array($scope['project_ids'] ?? null) ? $scope['project_ids'] : array();
        $readable = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0 && !in_array($id, $readable, true)) {
                $readable[] = $id;
            }
        }
        return $readable;
    }

    private function getTemplateUsage(int $brandId, array $projectIds): array
    {
        if (empty($projectIds)) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($projectIds), '?'));
        $rows = $this->fetchAll(
            'SELECT COALESCE(t.template_name, p.template_key) AS template_name, p.template_key, COUNT(*) AS project_count ' .
            'FROM ' . $this->tableName('projects') . ' p ' .
            'LEFT JOIN ' . $this->tableName('templates') . ' t ON t.template_key = p.template_key ' .
            'LEFT JOIN ' . $this->tableName('brand_template_settings') . ' bts ON bts.brand_id = p.brand_id AND bts.template_key = p.template_key ' .
            'WHERE p.brand_id = ? AND p.id IN (' . $placeholders . ') AND p.deleted_at IS NULL ' .
            'GROUP BY p.template_key, t.template_name ORDER BY project_count DESC, template_name ASC',
            array_merge(array($brandId), $projectIds)
        );
        foreach ($rows as &$row) {
            $row['project_count'] = (int) ($row['project_count'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    private function getHealthSnapshot(int $brandId, array $projectIds): array
    {
        if (empty($projectIds)) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($projectIds), '?'));
        $rows = $this->fetchAll(
            'SELECT health, COUNT(*) AS project_count FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id IN (' . $placeholders . ') AND deleted_at IS NULL GROUP BY health ORDER BY project_count DESC',
            array_merge(array($brandId), $projectIds)
        );
        foreach ($rows as &$row) {
            $row['project_count'] = (int) ($row['project_count'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    private function getPeopleOptions(array $context): array
    {
        $brandId = $this->brandId($context);
        if ($this->tableExists($this->tableName('people'))) {
            $people = $this->getPeopleDirectory($context, array('limit' => 160, 'status' => 'active'));
            $options = array();
            foreach ($people as $person) {
                $options[] = array(
                    'people_id' => (int) ($person['id'] ?? 0),
                    'user_id' => (int) ($person['erp_user_id'] ?? 0),
                    'employee_id' => (int) ($person['hrms_employee_id'] ?? 0),
                    'display_name' => (string) ($person['display_name'] ?? 'Employee'),
                    'email' => (string) ($person['work_email'] ?? ''),
                    'employee_code' => (string) ($person['employee_code'] ?? ''),
                    'department_name' => (string) ($person['department_name'] ?? ''),
                    'designation_name' => (string) ($person['designation_name'] ?? ''),
                );
            }
            if (!empty($options)) {
                return $options;
            }
        }

        $people = array();
        $externalUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        $displayName = $this->safeString($context['display_name'] ?? 'ERP User');
        if ($externalUserId > 0) {
            $people[] = array('user_id' => $externalUserId, 'display_name' => $displayName, 'email' => $context['email'] ?? '');
        }

        foreach ($this->readErpPeopleRows($brandId) as $row) {
            $people[] = array(
                'user_id' => (int) ($row['erp_user_id'] ?? 0),
                'display_name' => (string) ($row['display_name'] ?? 'User'),
                'email' => (string) ($row['work_email'] ?? ''),
                'department_name' => (string) ($row['department_name'] ?? ''),
                'designation_name' => (string) ($row['designation_name'] ?? ''),
            );
        }

        $deduped = array();
        foreach ($people as $person) {
            $key = (string) ($person['user_id'] ?? '') . '|' . strtolower((string) ($person['display_name'] ?? ''));
            $deduped[$key] = $person;
        }

        return array_values($deduped);
    }

    private function syncErpUserProfileShadow(int $brandId, int $erpUserId, array $user, array $profileMeta = array()): void
    {
        if ($brandId <= 0 || $erpUserId <= 0 || empty($user)) {
            return;
        }

        $displayName = $this->safeString($user['display_name'] ?? '');
        if ($displayName === '') {
            $displayName = trim($this->safeString($user['first_name'] ?? '') . ' ' . $this->safeString($user['last_name'] ?? ''));
        }
        if ($displayName === '') {
            $displayName = 'User #' . $erpUserId;
        }
        $email = $this->safeString($user['email'] ?? ($user['external_email'] ?? ''));
        $phone = $this->safeString($user['phone'] ?? '');
        $now = $this->now();

        if ($this->tableExists($this->tableName('people'))) {
            $personData = array(
                'display_name' => $displayName,
                'work_email' => $email !== '' ? $email : null,
                'mobile' => $phone !== '' ? $phone : null,
                'last_synced_at' => $now,
                'updated_at' => $now,
            );
            if (array_key_exists('department_name', $profileMeta)) {
                $personData['department_name'] = $this->nullIfEmpty($profileMeta['department_name']);
            }
            if (array_key_exists('designation_name', $profileMeta)) {
                $personData['designation_name'] = $this->nullIfEmpty($profileMeta['designation_name']);
            }
            $this->updateRows(
                $this->tableName('people'),
                $personData,
                array('brand_id' => $brandId, 'erp_user_id' => $erpUserId)
            );
        }

        if ($this->tableExists($this->tableName('project_members'))) {
            $memberData = array(
                'display_name' => $displayName,
                'email' => $email !== '' ? $email : null,
                'updated_at' => $now,
            );
            if (array_key_exists('department_name', $profileMeta) && $this->columnExists($this->tableName('project_members'), 'department_name')) {
                $memberData['department_name'] = $this->nullIfEmpty($profileMeta['department_name']);
            }
            if (array_key_exists('designation_name', $profileMeta) && $this->columnExists($this->tableName('project_members'), 'designation_name')) {
                $memberData['designation_name'] = $this->nullIfEmpty($profileMeta['designation_name']);
            }
            $this->updateRows(
                $this->tableName('project_members'),
                $memberData,
                array('brand_id' => $brandId, 'user_id' => $erpUserId)
            );
        }

        if ($this->tableExists($this->tableName('team_members'))) {
            $this->updateRows(
                $this->tableName('team_members'),
                array(
                    'display_name' => $displayName,
                    'email' => $email !== '' ? $email : null,
                    'updated_at' => $now,
                ),
                array('brand_id' => $brandId, 'user_id' => $erpUserId)
            );
        }

        // Keep current assignment labels in sync with the shared identity master.
        // Historical comments/activity retain their original display snapshot.
        if ($this->tableExists($this->tableName('projects'))
            && $this->columnExists($this->tableName('projects'), 'owner_user_id')
            && $this->columnExists($this->tableName('projects'), 'owner_name')) {
            $this->updateRows(
                $this->tableName('projects'),
                array('owner_name' => $displayName, 'updated_at' => $now),
                array('brand_id' => $brandId, 'owner_user_id' => $erpUserId)
            );
        }
        if ($this->tableExists($this->tableName('work_items'))
            && $this->columnExists($this->tableName('work_items'), 'owner_user_id')
            && $this->columnExists($this->tableName('work_items'), 'owner_name')) {
            $this->updateRows(
                $this->tableName('work_items'),
                array('owner_name' => $displayName, 'updated_at' => $now),
                array('brand_id' => $brandId, 'owner_user_id' => $erpUserId)
            );
        }
    }

    private function normalizePersonRow(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'people_id' => (int) ($row['id'] ?? 0),
            'brand_id' => (int) ($row['brand_id'] ?? 0),
            'branch_id' => (int) ($row['branch_id'] ?? 0),
            'factor_user_id' => (int) ($row['factor_user_id'] ?? 0),
            'erp_user_id' => (int) ($row['erp_user_id'] ?? 0),
            'hrms_employee_id' => 0,
            'employee_code' => (string) ($row['employee_code'] ?? ''),
            'display_name' => (string) ($row['display_name'] ?? 'Employee'),
            'work_email' => (string) ($row['work_email'] ?? ($row['efactor_email'] ?? '')),
            'mobile' => (string) ($row['mobile'] ?? ($row['efactor_mobile'] ?? '')),
            'efactor_email' => (string) ($row['efactor_email'] ?? ($row['work_email'] ?? '')),
            'efactor_mobile' => (string) ($row['efactor_mobile'] ?? ($row['mobile'] ?? '')),
            'department_name' => (string) ($row['department_name'] ?? ''),
            'designation_name' => (string) ($row['designation_name'] ?? ''),
            'employment_type' => (string) ($row['employment_type'] ?? 'employee'),
            'source' => (string) ($row['source'] ?? 'pms'),
            'can_login' => (int) ($row['can_login'] ?? 1),
            'status' => (string) ($row['status'] ?? 'active'),
            'identity_status' => (string) ($row['identity_status'] ?? 'verified'),
            'factor_verified_at' => (string) ($row['factor_verified_at'] ?? ''),
            'last_synced_at' => (string) ($row['last_synced_at'] ?? ''),
        );
    }

    private function upsertPersonFromSource(int $brandId, array $sourceRow): string
    {
        $name = $this->safeString($sourceRow['display_name'] ?? '');
        $erpUserId = $this->safeInt($sourceRow['erp_user_id'] ?? 0, 0);
        if ($name === '' || $erpUserId <= 0) {
            return 'skipped';
        }

        $factorUserId = $this->safeInt($sourceRow['factor_user_id'] ?? ($sourceRow['external_user_id'] ?? $erpUserId), 0);
        $email = $this->safeString($sourceRow['work_email'] ?? ($sourceRow['efactor_email'] ?? ''));
        $mobile = $this->safeString($sourceRow['mobile'] ?? ($sourceRow['efactor_mobile'] ?? ''));

        $existing = $this->fetchOne('SELECT id, employee_code, department_name, designation_name, source FROM ' . $this->tableName('people') . ' WHERE brand_id = ? AND erp_user_id = ? LIMIT 1', array($brandId, $erpUserId));
        if (empty($existing) && $factorUserId > 0) {
            $existing = $this->fetchOne('SELECT id, employee_code, department_name, designation_name, source FROM ' . $this->tableName('people') . ' WHERE brand_id = ? AND factor_user_id = ? LIMIT 1', array($brandId, $factorUserId));
        }
        if (empty($existing) && $email !== '') {
            $existing = $this->fetchOne('SELECT id, employee_code, department_name, designation_name, source FROM ' . $this->tableName('people') . ' WHERE brand_id = ? AND work_email = ? LIMIT 1', array($brandId, $email));
        }

        $employeeCode = $this->safeString($sourceRow['employee_code'] ?? '');
        if (!empty($existing['employee_code'])) {
            // Employee codes are PMS identity metadata. A generic ERP sync must not
            // replace an already assigned/verified PMS code (for example PME-184).
            $employeeCode = $this->safeString($existing['employee_code']);
        } elseif ($employeeCode === '') {
            $employeeCode = 'ERP-' . $erpUserId;
        }

        $departmentName = $this->safeString($sourceRow['department_name'] ?? '');
        if ($departmentName === '' && !empty($existing['department_name'])) {
            $departmentName = $this->safeString($existing['department_name']);
        }
        $designationName = $this->safeString($sourceRow['designation_name'] ?? '');
        if ($designationName === '' && !empty($existing['designation_name'])) {
            $designationName = $this->safeString($existing['designation_name']);
        }
        $source = $this->safeString($sourceRow['source'] ?? 'erp') ?: 'erp';
        if (!empty($existing['source'])) {
            // Preserve whether this person was explicitly added/verified through
            // eFactor/PMS instead of relabeling them as a generic ERP sync record.
            $source = $this->safeString($existing['source']);
        }

        $data = array(
            'branch_id' => $this->positiveIntOrNull($sourceRow['branch_id'] ?? null),
            'factor_user_id' => $factorUserId > 0 ? $factorUserId : null,
            'erp_user_id' => $erpUserId,
            'hrms_employee_id' => null,
            'employee_code' => $employeeCode,
            'display_name' => $name,
            'work_email' => $email !== '' ? $email : null,
            'mobile' => $mobile !== '' ? $mobile : null,
            'efactor_email' => $email !== '' ? $email : null,
            'efactor_mobile' => $mobile !== '' ? $mobile : null,
            'department_name' => $this->nullIfEmpty($departmentName),
            'designation_name' => $this->nullIfEmpty($designationName),
            'employment_type' => $this->safeString($sourceRow['employment_type'] ?? 'employee') ?: 'employee',
            'source' => $source,
            'can_login' => 1,
            'identity_status' => 'verified',
            'status' => $this->safeString($sourceRow['status'] ?? 'active') ?: 'active',
            'last_synced_at' => $this->now(),
            'updated_at' => $this->now(),
        );

        if (!empty($existing)) {
            $this->updateRows($this->tableName('people'), $data, array('id' => (int) ($existing['id'] ?? 0), 'brand_id' => $brandId));
            return 'updated';
        }

        $data['brand_id'] = $brandId;
        $data['created_at'] = $this->now();
        $insertId = $this->insertRow($this->tableName('people'), $data);
        return $insertId > 0 ? 'inserted' : 'skipped';
    }

    private function readHrmsPeopleRows(int $brandId): array
    {
        // PMS people directory is intentionally standalone from HRMS.
        // HRMS is not required and is not queried here.
        return array();
    }

    private function readErpPeopleRows(int $brandId): array
    {
        $rows = array();
        try {
            if (!class_exists('\\Config\\ERP_Database')) {
                return array();
            }
            $erp = \Config\ERP_Database::connect();
            $grantBrand = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
            if ($grantBrand === '') {
                return array();
            }
            $schema = \App\Services\ERP\FactorSchema::name();
            $stmt = $erp->prepare(
                "SELECT
                    u.id AS erp_user_id,
                    u.id AS factor_user_id,
                    a.branch_id,
                    COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))), ''), CONCAT('User #', u.id)) AS display_name,
                    COALESCE(NULLIF(TRIM(u.email), ''), '') AS work_email,
                    u.phone AS mobile,
                    'employee' AS employment_type,
                    u.status,
                    1 AS can_login
                 FROM `{$schema}`.access a
                 INNER JOIN `{$schema}`.users u ON u.id = a.user_id
                 WHERE a.brand_id = ?
                   AND a.access_status = 'active'
                   AND u.status = 'active'
                   AND u.deleted = 0
                   AND u.disable_login = 0
                   AND a.module_access LIKE '%\"project_management\"%'
                 ORDER BY display_name ASC
                 LIMIT 400"
            );
            if (!$stmt) {
                return array();
            }
            $factorAuth = new \App\Services\Factor\FactorAuthorizationService();
            $stmt->bind_param('s', $grantBrand);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                if ($result) {
                    while ($row = $result->fetch_assoc()) {
                        $factorUserId = (int) ($row['factor_user_id'] ?? 0);
                        $branchKey = \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? '');
                        if ($factorUserId <= 0) {
                            continue;
                        }
                        if ($branchKey === '') {
                            $branchList = $factorAuth->listAuthorizedBranches($factorUserId, $grantBrand);
                            $branches = (!empty($branchList['ok']) && is_array($branchList['branches'])) ? $branchList['branches'] : array();
                            if (!empty($branches[0]['id'])) {
                                $branchKey = \App\Services\ERP\FactorBranchId::normalize($branches[0]['id']);
                            }
                        }
                        if ($branchKey === '' || empty($factorAuth->authorizeAsGrant($factorUserId, $grantBrand, $branchKey, 'project_management'))) {
                            continue;
                        }
                        $row['branch_id'] = $branchKey;
                        $row['source'] = 'factor';
                        $row['hrms_employee_id'] = 0;
                        $row['employee_code'] = 'ERP-' . $factorUserId;
                        $row['department_name'] = '';
                        $row['designation_name'] = '';
                        $rows[] = $row;
                    }
                }
            }
            $stmt->close();
        } catch (\Throwable $e) {
            log_message('warning', 'PMS ERP/eFactor people sync skipped: ' . $e->getMessage());
        }
        return $rows;
    }

    private function preparePmsEfactorPersonPayload(int $brandId, array $input, int $actorUserId = 0, bool $grantAccess = true): array
    {
        $factorUserId = $this->safeInt($input['factor_user_id'] ?? ($input['efactor_user_id'] ?? 0), 0);
        $email = $this->safeString($input['efactor_email'] ?? ($input['work_email'] ?? ($input['email'] ?? '')));
        $mobile = $this->safeString($input['efactor_mobile'] ?? ($input['mobile'] ?? ($input['phone'] ?? '')));

        $validation = $this->validateEfactorIdentityInput($factorUserId, $email, $mobile);
        if (empty($validation['success'])) {
            return $this->fail((string) ($validation['message'] ?? 'Enter valid eFactor User ID, email, and mobile.'));
        }

        $factorUser = $this->findEfactorUser($factorUserId, $email, $mobile);
        if (empty($factorUser)) {
            return $this->fail('The entered eFactor User ID, email, and mobile number do not belong to the same active eFactor account.');
        }
        if (!$this->isEfactorUserUsable($factorUser)) {
            return $this->fail('The matched eFactor user is inactive, deleted, or login-disabled.');
        }

        $erpUserId = $grantAccess ? $this->syncEfactorUserToErpForPms($brandId, $factorUser, $input, $actorUserId) : $this->findExistingErpUserForFactor((int) ($factorUser['id'] ?? 0));
        if ($grantAccess && $erpUserId <= 0) {
            return $this->fail('The eFactor user was verified, but ERP/PMS access could not be enabled.');
        }
        if (!$grantAccess && $erpUserId <= 0) {
            $erpUserId = (int) ($factorUser['id'] ?? 0);
        }

        $firstName = $this->safeString($factorUser['first_name'] ?? '');
        $lastName = $this->safeString($factorUser['last_name'] ?? '');
        $displayName = $this->safeString($input['display_name'] ?? ($input['name'] ?? trim($firstName . ' ' . $lastName)));
        if ($displayName === '') {
            $displayName = 'User #' . (int) ($factorUser['id'] ?? 0);
        }

        $code = $this->safeString($input['employee_code'] ?? '');
        if ($code === '') {
            $code = 'PME-' . (int) ($factorUser['id'] ?? 0);
        }

        return array(
            'success' => true,
            'factor_user' => array(
                'id' => (int) ($factorUser['id'] ?? 0),
                'display_name' => $displayName,
                'email' => (string) ($factorUser['email'] ?? ''),
                'phone' => (string) ($factorUser['phone'] ?? ''),
                'status' => (string) ($factorUser['status'] ?? ''),
            ),
            'erp_user_id' => $erpUserId,
            'person_payload' => array(
                'brand_id' => $brandId,
                'branch_id' => $this->positiveIntOrNull($input['branch_id'] ?? null),
                'factor_user_id' => (int) ($factorUser['id'] ?? 0),
                'erp_user_id' => $erpUserId,
                'hrms_employee_id' => null,
                'employee_code' => $code,
                'display_name' => $displayName,
                'work_email' => $this->nullIfEmpty($factorUser['email'] ?? $email),
                'mobile' => $this->nullIfEmpty($factorUser['phone'] ?? $mobile),
                'efactor_email' => $this->nullIfEmpty($factorUser['email'] ?? $email),
                'efactor_mobile' => $this->nullIfEmpty($factorUser['phone'] ?? $mobile),
                'department_name' => $this->nullIfEmpty($input['department_name'] ?? ($input['department'] ?? '')),
                'designation_name' => $this->nullIfEmpty($input['designation_name'] ?? ($input['designation'] ?? '')),
                'employment_type' => $this->safeString($input['employment_type'] ?? 'employee') ?: 'employee',
                'source' => 'efactor',
                'can_login' => 1,
                'identity_status' => 'verified',
                'status' => $this->safeString($input['status'] ?? 'active') ?: 'active',
                'factor_verified_at' => $this->now(),
                'created_by_id' => $actorUserId ?: null,
                'created_at' => $this->now(),
            ),
        );
    }

    private function validateEfactorIdentityInput(int $factorUserId, string $email = '', string $mobile = ''): array
    {
        $email = trim((string) $email);
        $digits = $this->normalizePhoneDigits($mobile);
        if ($factorUserId <= 0 || $email === '' || $digits === '') {
            return array('success' => false, 'message' => 'Enter all three eFactor details: User ID, email, and mobile number. PMS verifies that all three belong to the same account.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Enter a valid eFactor email address.');
        }
        if (strlen($digits) < 8) {
            return array('success' => false, 'message' => 'Enter a valid eFactor mobile number.');
        }
        return array('success' => true);
    }

    private function findEfactorUser(int $factorUserId = 0, string $email = '', string $mobile = ''): array
    {
        $mobileDigits = $this->normalizePhoneDigits($mobile);
        if ($factorUserId <= 0 || trim($email) === '' || $mobileDigits === '') {
            return array();
        }
        try {
            $db = \Config\Database::connect();
            $query = $db->query(
                'SELECT id, first_name, last_name, email, phone, status, disable_login, deleted, client_id, user_type, user_type_1, role_id, image, created_at FROM users WHERE id = ? AND LOWER(email) = LOWER(?) LIMIT 1',
                array($factorUserId, $email)
            );
            $row = $query ? $query->getRowArray() : array();
            if (!is_array($row) || empty($row)) {
                return array();
            }
            $storedDigits = $this->normalizePhoneDigits((string) ($row['phone'] ?? ''));
            if (!$this->phoneDigitsMatch($mobileDigits, $storedDigits)) {
                return array();
            }
            return $row;
        } catch (\Throwable $e) {
            log_message('error', 'PMS eFactor user lookup failed: ' . $e->getMessage());
            return array();
        }
    }

    private function normalizePhoneDigits(string $value): string
    {
        return preg_replace('/\D+/', '', (string) $value) ?: '';
    }

    private function phoneDigitsMatch(string $inputDigits, string $storedDigits): bool
    {
        $inputDigits = $this->normalizePhoneDigits($inputDigits);
        $storedDigits = $this->normalizePhoneDigits($storedDigits);
        if ($inputDigits === '' || $storedDigits === '') {
            return false;
        }
        if ($inputDigits === $storedDigits) {
            return true;
        }
        if (strlen($inputDigits) >= 10 && strlen($storedDigits) >= 10) {
            return substr($inputDigits, -10) === substr($storedDigits, -10);
        }
        return false;
    }

    private function isEfactorUserUsable(array $user): bool
    {
        return (int) ($user['id'] ?? 0) > 0
            && strtolower((string) ($user['status'] ?? '')) === 'active'
            && (int) ($user['deleted'] ?? 0) === 0
            && (int) ($user['disable_login'] ?? 0) === 0;
    }

    private function findExistingErpUserForFactor(int $factorUserId): int
    {
        if ($factorUserId <= 0) {
            return 0;
        }
        $proof = (new \App\Services\ERP\ErpFactorIdentityVerifier())->verify($factorUserId);
        return !empty($proof['verified']) ? $factorUserId : 0;
    }

    private function syncEfactorUserToErpForPms(int $brandId, array $factorUser, array $data, int $actorUserId = 0): int
    {
        $factorUserId = (int) ($factorUser['id'] ?? 0);
        if ($factorUserId <= 0 || !class_exists('\\Config\\ERP_Database')) {
            return 0;
        }
        $proof = (new \App\Services\ERP\ErpFactorIdentityVerifier())->verify($factorUserId);
        if (empty($proof['verified']) || (int) ($proof['factor_user_id'] ?? 0) !== $factorUserId) {
            return 0;
        }

        try {
            $db = \Config\ERP_Database::connect();
            $erpUserId = $this->findExistingErpUserForFactor($factorUserId);
            if ($erpUserId <= 0) {
                return 0;
            }

            $branchId = !empty($data['branch_id']) ? (int) $data['branch_id'] : null;
            $this->ensureErpBrandMember($db, $erpUserId, $brandId, $actorUserId);
            $this->ensureErpBrandAccess($db, $erpUserId, $brandId, $branchId, $actorUserId);
            $this->ensureErpModuleAccess($db, $erpUserId, $brandId, $branchId, 'project_management', 'viewer', $actorUserId);
            $this->ensureErpPmsRole($db, $erpUserId, $brandId, $branchId, $actorUserId);

            return $erpUserId;
        } catch (\Throwable $e) {
            log_message('error', 'PMS ERP user sync from eFactor failed: ' . $e->getMessage());
            return 0;
        }
    }

    private function ensureErpBrandMember(\mysqli $db, int $erpUserId, int $brandId, int $actorUserId = 0): void
    {
        // Soft-fail when legacy ERP membership tables are absent; Factor membership is authority.
        $now = $this->now();
        $stmt = $db->prepare("SELECT id FROM erp_brand_members WHERE brand_id = ? AND user_id = ? LIMIT 1");
        if (!$stmt) { return; }
        $stmt->bind_param('ii', $brandId, $erpUserId);
        $stmt->execute();
        $res = $stmt->get_result();
        $existing = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            $stmt = $db->prepare("UPDATE erp_brand_members SET member_type = 'staff', member_status = 'active', left_at = NULL, updated_by_user_id = ?, updated_at = ? WHERE id = ?");
            if ($stmt) { $stmt->bind_param('isi', $actorUserId, $now, $id); $stmt->execute(); $stmt->close(); }
            return;
        }
        $stmt = $db->prepare("INSERT INTO erp_brand_members (brand_id, user_id, member_type, member_status, joined_at, created_by_user_id, updated_by_user_id, created_at, updated_at) VALUES (?, ?, 'staff', 'active', ?, ?, ?, ?, ?)");
        if ($stmt) { $stmt->bind_param('iisiiss', $brandId, $erpUserId, $now, $actorUserId, $actorUserId, $now, $now); $stmt->execute(); $stmt->close(); }
    }

    private function ensureErpBrandAccess(\mysqli $db, int $erpUserId, int $brandId, ?int $branchId, int $actorUserId = 0): void
    {
        // Factor company membership is the brand-access authority.
        // erp_user_brand_access upserts are retired — do not require that table.
        unset($db, $branchId, $actorUserId);
        $grantBrand = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        if ($grantBrand === '' || $erpUserId <= 0) {
            return;
        }
        try {
            (new \App\Services\Factor\FactorAuthorizationService())
                ->listAssignedModules($erpUserId, $grantBrand);
        } catch (\Throwable $e) {
            // Soft-fail: Factor membership remains the runtime gate elsewhere.
        }
    }

    private function ensureErpModuleAccess(\mysqli $db, int $erpUserId, int $brandId, ?int $branchId, string $moduleKey, string $accessLevel, int $actorUserId = 0): void
    {
        unset($db, $accessLevel);
        $grantBrand = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        if ($grantBrand === '' || $erpUserId <= 0) {
            return;
        }
        $branchKey = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($branchKey === '') {
            $branchList = (new \App\Services\Factor\FactorAuthorizationService())->listAuthorizedBranches($erpUserId, $grantBrand);
            $branches = (!empty($branchList['ok']) && is_array($branchList['branches'])) ? $branchList['branches'] : array();
            if (!empty($branches[0]['id'])) {
                $branchKey = \App\Services\ERP\FactorBranchId::normalize($branches[0]['id']);
            }
        }
        if ($branchKey === '') {
            return;
        }
        $actor = $actorUserId > 0 ? $actorUserId : $erpUserId;
        $existing = (new \App\Services\Factor\FactorAuthorizationService())
            ->authorizeAsGrant($erpUserId, $grantBrand, $branchKey, $moduleKey);
        if (!empty($existing)) {
            return;
        }
        (new \App\Services\Factor\FactorModuleAccessMutator())->grantModule($actor, $erpUserId, $grantBrand, $moduleKey, $branchKey);
    }

    private function ensureErpPmsRole(\mysqli $db, int $erpUserId, int $brandId, ?int $branchId, int $actorUserId = 0): void
    {
        // Never overwrite an existing active PMS role. This helper is only a
        // default assignment for newly enabled users.
        $grantBrand = \App\Services\ERP\CanonicalBrandId::code($brandId);
        if ($grantBrand === '') {
            return;
        }
        $existingActive = $this->erpFetchOne(
            $db,
            "SELECT ur.id
             FROM erp_user_roles ur
             INNER JOIN erp_roles r ON r.id=ur.role_id
             WHERE ur.user_id=? AND ur.brand_id=? AND ur.module_key='project_management'
               AND ur.status='active' AND ur.is_primary=1
               AND r.module_key='project_management' AND r.status='active'
             ORDER BY ur.assigned_at DESC, ur.id DESC
             LIMIT 1",
            array($erpUserId, $grantBrand)
        );
        if (!empty($existingActive['id'])) {
            return;
        }

        // New PMS users enter with the modern read-only module role. Older role
        // keys are retained strictly as a compatibility fallback.
        $role = $this->erpFetchOne(
            $db,
            "SELECT id
             FROM erp_roles
             WHERE module_key='project_management'
               AND role_key IN ('pms_viewer','pms_user','project_member','project_user','member')
               AND status='active'
               AND (brand_id=? OR brand_id IS NULL)
             ORDER BY
               CASE WHEN brand_id=? THEN 0 ELSE 1 END,
               CASE role_key
                 WHEN 'pms_viewer' THEN 0
                 WHEN 'pms_user' THEN 1
                 WHEN 'project_member' THEN 2
                 WHEN 'project_user' THEN 3
                 ELSE 4
               END,
               id DESC
             LIMIT 1",
            array($brandId, $brandId)
        );
        $roleId = (int) ($role['id'] ?? 0);
        if ($roleId <= 0) { return; }

        $now = $this->now();
        $existing = $this->erpFetchOne(
            $db,
            "SELECT id FROM erp_user_roles
             WHERE user_id=? AND brand_id=? AND module_key='project_management' AND role_id=?
             ORDER BY id DESC LIMIT 1",
            array($erpUserId, $grantBrand, $roleId)
        );

        $row = array(
            'branch_id' => $branchId,
            'is_primary' => 1,
            'status' => 'active',
            'assigned_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'assigned_at' => $now,
            'updated_at' => $now,
        );
        if (!empty($existing['id'])) {
            $this->erpUpdate($db, 'erp_user_roles', $row, array('id' => (int) $existing['id']));
            return;
        }

        $row += array(
            'user_id' => $erpUserId,
            'brand_id' => $grantBrand,
            'module_key' => 'project_management',
            'role_id' => $roleId,
            'created_at' => $now,
        );
        $this->erpInsert($db, 'erp_user_roles', $row);
    }

    private function generatePersonCode(int $brandId): string
    {
        $prefix = 'PME-' . date('Ym') . '-';
        $count = (int) $this->scalar('SELECT COUNT(*) FROM ' . $this->tableName('people') . ' WHERE brand_id = ? AND employee_code LIKE ?', array($brandId, $prefix . '%'), 0);
        return $prefix . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
    }

    private function normalizeTemplateRow(array $row): array
    {
        $meetingTypes = array_key_exists('meeting_types_json', $row)
            ? $this->jsonDecode($row['meeting_types_json'] ?? '[]')
            : $this->defaultMeetingTypes();
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'template_key' => (string) ($row['template_key'] ?? ''),
            'preset_key' => (string) ($row['template_key'] ?? ''),
            'template_name' => (string) ($row['template_name'] ?? ''),
            'preset_name' => (string) ($row['template_name'] ?? ''),
            'label' => (string) ($row['template_name'] ?? ''),
            'category' => (string) ($row['category'] ?? ''),
            'summary' => (string) ($row['summary'] ?? ''),
            'features' => $this->jsonDecode($row['features_json'] ?? '[]'),
            'board_columns' => $this->jsonDecode($row['board_columns_json'] ?? '[]'),
            'workflow_columns' => $this->jsonDecode($row['board_columns_json'] ?? '[]'),
            'work_item_types' => $this->jsonDecode($row['work_item_types_json'] ?? '[]'),
            'meeting_types' => !empty($meetingTypes) ? $meetingTypes : $this->defaultMeetingTypes(),
            'milestone_labels' => $this->jsonDecode($row['milestone_labels_json'] ?? '[]'),
            'is_active' => (int) ($row['is_active'] ?? 0),
            'is_preset' => 1,
            'configuration_mode' => 'seed_only',
        );
    }

    private function normalizeProjectPlanRow(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'project_id' => (int) ($row['project_id'] ?? 0),
            'scope_summary' => (string) ($row['scope_summary'] ?? ''),
            'primary_goal' => (string) ($row['primary_goal'] ?? ''),
            'success_criteria' => (string) ($row['success_criteria'] ?? ''),
            'review_cadence' => (string) ($row['review_cadence'] ?? ''),
            'deliverables' => $this->jsonDecode($row['deliverables_json'] ?? '[]'),
            'risks' => $this->jsonDecode($row['risks_json'] ?? '[]'),
            'dependencies' => $this->jsonDecode($row['dependencies_json'] ?? '[]'),
            'assumptions' => $this->jsonDecode($row['assumptions_json'] ?? '[]'),
            'constraints' => $this->jsonDecode($row['constraints_json'] ?? '[]'),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    private function defaultProjectPlan(array $project): array
    {
        return array(
            'id' => 0,
            'project_id' => (int) ($project['id'] ?? 0),
            'scope_summary' => '',
            'primary_goal' => '',
            'success_criteria' => '',
            'review_cadence' => '',
            'deliverables' => array(),
            'risks' => array(),
            'dependencies' => array(),
            'assumptions' => array(),
            'constraints' => array(),
            'created_at' => '',
            'updated_at' => '',
        );
    }

    private function stringListFromInput($value): array
    {
        if (is_string($value)) {
            $value = preg_split('/\r\n|\r|\n/', $value);
        }
        if (!is_array($value)) {
            return array();
        }
        $out = array();
        foreach ($value as $item) {
            $text = $this->safeString($item);
            if ($text !== '') {
                $out[] = substr($text, 0, 240);
            }
        }
        return array_values(array_unique($out));
    }

    private function normalizeProjectRow(array $row): array
    {
        $template = $this->normalizeTemplateRow(array(
            'id' => $row['template_id'] ?? 0,
            'template_key' => $row['template_key'] ?? '',
            'template_name' => $row['template_name'] ?? $this->templateNameFromKey((string) ($row['template_key'] ?? '')),
            'features_json' => $row['features_json'] ?? '[]',
            'board_columns_json' => $row['board_columns_json'] ?? '[]',
            'work_item_types_json' => $row['work_item_types_json'] ?? '[]',
            'milestone_labels_json' => $row['milestone_labels_json'] ?? '[]',
            'is_active' => 1,
        ));

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'brand_id' => (int) ($row['brand_id'] ?? 0),
            'project_code' => (string) ($row['project_code'] ?? ''),
            'code' => (string) ($row['project_code'] ?? ''),
            'title' => (string) ($row['title'] ?? ''),
            'summary' => (string) ($row['summary'] ?? ''),
            'template_key' => (string) ($row['template_key'] ?? ''),
            'template' => (string) ($template['template_name'] ?? $this->templateNameFromKey((string) ($row['template_key'] ?? ''))),
            'template_meta' => $template,
            'status' => (string) ($row['status'] ?? ''),
            'status_label' => $this->labelize((string) ($row['status'] ?? '')),
            'health' => (string) ($row['health'] ?? ''),
            'health_label' => $this->labelize((string) ($row['health'] ?? '')),
            'priority' => (string) ($row['priority'] ?? ''),
            'priority_label' => $this->labelize((string) ($row['priority'] ?? '')),
            'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
            'owner_name' => (string) ($row['owner_name'] ?? ''),
            'owner' => (string) ($row['owner_name'] ?? ''),
            'start_date' => $row['start_date'] ?? null,
            'due_date' => $row['due_date'] ?? null,
            'start' => $this->formatDateLabel($row['start_date'] ?? null),
            'due' => $this->formatDateLabel($row['due_date'] ?? null),
            'progress' => (int) ($row['progress'] ?? 0),
            'member_count' => (int) ($row['member_count'] ?? 0),
            'members' => (int) ($row['member_count'] ?? 0),
            'work_count' => (int) ($row['work_count'] ?? 0),
            'open_work_count' => (int) ($row['open_work_count'] ?? ($row['work_count'] ?? 0)),
            'open' => (int) ($row['open_work_count'] ?? ($row['work_count'] ?? 0)),
            'blocked_count' => (int) ($row['blocked_count'] ?? 0),
            'blocked' => (int) ($row['blocked_count'] ?? 0),
            'milestone_count' => (int) ($row['milestone_count'] ?? 0),
            'milestones' => (int) ($row['milestone_count'] ?? 0),
            'meeting_count' => (int) ($row['meeting_count'] ?? 0),
            'meetings' => (int) ($row['meeting_count'] ?? 0),
            'document_count' => (int) ($row['document_count'] ?? 0),
            'docs' => (int) ($row['document_count'] ?? 0),
            // Empty means "no open milestone". The subquery returns NULL for a
            // project that has none, and substituting a placeholder title here
            // made the portfolio card assert a milestone that does not exist.
            'next_milestone' => (string) ($row['next_milestone'] ?? ''),
            'next' => (string) ($row['next_milestone'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    /**
     * Prompt 2 made archiving a lifecycle status (status='archived', deleted_at
     * left NULL) so history stays readable. Forward-looking surfaces — Planning
     * and the delivery-risk reports — must still exclude those projects, or a
     * closed-out project keeps contributing overdue/blocked counts forever.
     * Access checks deliberately do NOT use this: historical readability for
     * documents and records is preserved by keeping the scope resolvers intact.
     *
     * @param array<int,int> $projectIds
     * @return array<int,int>
     */
    private function activePlanningProjectIds(int $brandId, array $projectIds): array
    {
        $projectIds = array_values(array_unique(array_filter(array_map('intval', $projectIds), static function ($id) {
            return $id > 0;
        })));
        if (empty($projectIds)) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($projectIds), '?'));
        $rows = $this->fetchAll(
            'SELECT id FROM ' . $this->tableName('projects')
            . ' WHERE brand_id = ? AND id IN (' . $placeholders . ')'
            . " AND LOWER(TRIM(COALESCE(status,''))) <> 'archived' ORDER BY id ASC",
            array_merge(array($brandId), $projectIds)
        );

        $ids = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    private function projectLifecycleWorkMutationBlock(array $project, string $subject = 'Work items'): ?string
    {
        // Callers pass one of two shapes: a flat project row (from
        // projectLifecycleMutationBlockById) or the whole nested payload
        // returned by getProjectDetail(), which carries the row under
        // 'project'. Reading only the top level silently disabled this guard
        // for every work item call site.
        $status = strtolower(trim((string) ($project['status'] ?? ($project['project']['status'] ?? ''))));
        if (in_array($status, array('completed', 'cancelled', 'archived'), true)) {
            return 'This project is ' . $status . '. ' . $subject . ' cannot be created or edited until the project is reopened.';
        }
        return null;
    }

    /**
     * Same lifecycle rule, resolved from the project id. Meetings and meeting
     * action items must honour it too: without this a user could keep adding
     * follow-up actions on a closed project that could never be converted,
     * because createWorkItem() rejects them.
     */
    private function projectLifecycleMutationBlockById(int $brandId, int $projectId, string $subject): ?string
    {
        if ($projectId <= 0) {
            return null;
        }
        $row = $this->fetchOne(
            'SELECT status FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $projectId)
        );
        if (empty($row)) {
            return null;
        }
        return $this->projectLifecycleWorkMutationBlock($row, $subject);
    }

    private function isActiveErpLoginUser(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }
        $db = $this->erpDb();
        if (!$db) {
            // ERP unavailable: trust PMS people.can_login already checked by caller.
            return true;
        }
        $proof = (new \App\Services\ERP\ErpFactorIdentityVerifier())->verify($userId);
        return !empty($proof['verified']);
    }

    private function syncProjectChannelMembership(array $context, int $projectId): void
    {
        if ($projectId <= 0) {
            return;
        }
        try {
            (new ProjectManagementMessagingModel())->syncSourceChannelMembers($context, 'project', $projectId);
        } catch (\Throwable $e) {
            log_message('warning', 'PMS project channel sync skipped: ' . $e->getMessage());
        }
    }

    private function syncTeamChannelMembership(array $context, int $teamId): void
    {
        if ($teamId <= 0) {
            return;
        }
        try {
            (new ProjectManagementMessagingModel())->syncSourceChannelMembers($context, 'team', $teamId);
        } catch (\Throwable $e) {
            log_message('warning', 'PMS team channel sync skipped: ' . $e->getMessage());
        }
    }

    private function assignmentInputSupplied(array $input): bool
    {
        if (array_key_exists('clear_assignee', $input) && !empty($input['clear_assignee'])) {
            return true;
        }
        foreach (array('project_member_id', 'member_id', 'people_id', 'person_id', 'owner_user_id', 'assignee_user_id', 'owner_name', 'assignee_name', 'owner') as $key) {
            if (array_key_exists($key, $input)) {
                $value = $input[$key];
                if (is_array($value) || trim((string) $value) !== '') {
                    return true;
                }
            }
        }
        return false;
    }

    private function resolveProjectAssignee(array $context, int $projectId, array $input, bool $required): array
    {
        if ($projectId <= 0) {
            return $this->fail('Project is required before selecting an assignee.');
        }

        if (!empty($input['clear_assignee'])) {
            return $this->ok(array(
                'owner_user_id' => null,
                'owner_name' => null,
                'project_member_id' => null,
                'people_id' => null,
            ), 'Work item unassigned.');
        }

        $members = $this->getProjectAssignableMembers($context, $projectId);
        $projectMemberId = $this->positiveIntOrNull($input['project_member_id'] ?? ($input['member_id'] ?? null));
        $peopleId = $this->positiveIntOrNull($input['people_id'] ?? ($input['person_id'] ?? null));
        $ownerUserId = $this->positiveIntOrNull($input['owner_user_id'] ?? ($input['assignee_user_id'] ?? null));
        $ownerName = $this->safeString($input['owner_name'] ?? ($input['assignee_name'] ?? ($input['owner'] ?? '')));
        $hasAssigneeHint = ($projectMemberId !== null) || ($peopleId !== null) || ($ownerUserId !== null) || ($ownerName !== '');

        if (empty($members)) {
            if ($hasAssigneeHint || $required) {
                return $this->fail('Add active project members before assigning work.');
            }
            return $this->ok(array(
                'owner_user_id' => null,
                'owner_name' => null,
                'project_member_id' => null,
                'people_id' => null,
            ), 'Work item is unassigned.');
        }

        if (!$hasAssigneeHint) {
            if ($required) {
                return $this->fail('Select a project member as assignee.');
            }
            return $this->ok(array(
                'owner_user_id' => null,
                'owner_name' => null,
                'project_member_id' => null,
                'people_id' => null,
            ), 'Work item is unassigned.');
        }

        $ownerNameLower = strtolower($ownerName);
        $matches = array();
        foreach ($members as $member) {
            $memberId = (int) ($member['project_member_id'] ?? ($member['member_id'] ?? 0));
            $memberPeopleId = (int) ($member['people_id'] ?? 0);
            $memberUserId = (int) ($member['user_id'] ?? 0);
            $memberName = (string) ($member['display_name'] ?? '');

            // All supplied assignee keys must agree on the same project member.
            if ($projectMemberId !== null && $memberId !== (int) $projectMemberId) {
                continue;
            }
            if ($peopleId !== null && $memberPeopleId !== (int) $peopleId) {
                continue;
            }
            if ($ownerUserId !== null && ($memberUserId <= 0 || $memberUserId !== (int) $ownerUserId)) {
                continue;
            }
            if ($ownerNameLower !== '' && strtolower($memberName) !== $ownerNameLower) {
                continue;
            }
            $matches[] = $member;
        }

        if (count($matches) === 0) {
            return $this->fail('Assignee must be an active member of the selected project. Add the employee/user to the project team first.');
        }
        if (count($matches) > 1) {
            return $this->fail('Assignee is ambiguous. Select a specific project member.');
        }

        $member = $matches[0];
        $memberId = (int) ($member['project_member_id'] ?? ($member['member_id'] ?? 0));
        $memberPeopleId = (int) ($member['people_id'] ?? 0);
        $memberUserId = (int) ($member['user_id'] ?? 0);
        $memberName = (string) ($member['display_name'] ?? '');
        return $this->ok(array(
            'owner_user_id' => $memberUserId > 0 ? $memberUserId : null,
            'owner_name' => $memberName !== '' ? $memberName : null,
            'project_member_id' => $memberId > 0 ? $memberId : null,
            'people_id' => $memberPeopleId > 0 ? $memberPeopleId : null,
        ), 'Project assignee resolved.');
    }

    private function validateWorkItemDates($startDate, $dueDate): array
    {
        $start = $this->dateOrNull($startDate);
        $due = $this->dateOrNull($dueDate);
        if ($start !== null && $due !== null && $due < $start) {
            return $this->fail('Work item Due Date cannot be before Start Date.');
        }
        return $this->ok(array('start_date' => $start, 'due_date' => $due), 'Work item dates are valid.');
    }

    private function isValidWorkItemParentType(string $childType, string $parentType, bool $agileEnabled): bool
    {
        $child = strtolower(trim($childType));
        $parent = strtolower(trim($parentType));
        if ($child === 'epic' || $parent === 'sub-task') {
            return false;
        }
        if ($child === 'sub-task') {
            return $parent !== '' && $parent !== 'epic' && $parent !== 'sub-task';
        }
        if ($agileEnabled) {
            if (in_array($child, array('story', 'bug', 'feature'), true)) {
                return $parent === 'epic';
            }
            if ($parent === 'epic') {
                return in_array($child, array('story', 'bug', 'feature'), true);
            }
            if (in_array($parent, array('story', 'bug', 'feature'), true)) {
                return $child === 'task' || $child === 'sub-task';
            }
        }
        // Universal PMS keeps arbitrary execution types top-level. Nested execution
        // is intentionally limited to Sub-task unless Agile explicitly defines it.
        return $child === 'sub-task';
    }

    private function validateWorkItemHierarchy(int $brandId, int $projectId, int $workItemId, string $workType, $parentId, array $projectConfig): array
    {
        $parentId = $parentId ? (int) $parentId : 0;
        $type = trim($workType) !== '' ? trim($workType) : 'Task';
        $lowerType = strtolower($type);
        $agileEnabled = !empty($projectConfig['feature_flags']['agile_scrum']);

        if ($lowerType === 'epic' && $parentId > 0) {
            return $this->fail('Epic is a top-level Agile work item and cannot have a parent.');
        }
        if ($lowerType === 'sub-task' && $parentId <= 0) {
            return $this->fail('Sub-task requires a parent execution work item.');
        }

        if ($parentId > 0) {
            if ($workItemId > 0 && $parentId === $workItemId) {
                return $this->fail('A work item cannot be its own parent.');
            }
            $parent = $this->fetchOne(
                'SELECT id, parent_id, work_type, status FROM ' . $this->tableName('work_items') . ' WHERE brand_id = ? AND project_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
                array($brandId, $projectId, $parentId)
            );
            if (empty($parent)) {
                return $this->fail('Parent work item must belong to the same project.');
            }
            if ($this->isProjectTerminalWorkStatus($brandId, $projectId, (string) ($parent['status'] ?? ''))) {
                $alreadyAttachedToParent = false;
                if ($workItemId > 0) {
                    $existingParentId = (int) $this->scalar(
                        'SELECT COALESCE(parent_id, 0) FROM ' . $this->tableName('work_items') . ' WHERE brand_id = ? AND project_id = ? AND id = ? AND deleted_at IS NULL',
                        array($brandId, $projectId, $workItemId),
                        0
                    );
                    $alreadyAttachedToParent = $existingParentId === $parentId;
                }
                if (!$alreadyAttachedToParent) {
                    return $this->fail('Terminal parent work is locked. Reopen the parent before attaching another child work item.');
                }
            }
            if (!$this->isValidWorkItemParentType($type, (string) ($parent['work_type'] ?? ''), $agileEnabled)) {
                if ($lowerType === 'sub-task') {
                    return $this->fail('Sub-task must belong to a Story, Task, Bug, Feature or another execution item; Epic/Sub-task cannot be its parent.');
                }
                if ($agileEnabled && in_array($lowerType, array('story', 'bug', 'feature'), true)) {
                    return $this->fail('Agile Story, Bug or Feature can only use an Epic as its parent.');
                }
                return $this->fail('This parent/child combination is not valid for the project work hierarchy.');
            }

            // Walk ancestors to prevent indirect cycles such as A -> B -> C -> A.
            if ($workItemId > 0) {
                $cursor = $parentId;
                $seen = array();
                for ($depth = 0; $depth < 100 && $cursor > 0; $depth++) {
                    if ($cursor === $workItemId) {
                        return $this->fail('This parent change would create a circular work-item hierarchy.');
                    }
                    if (isset($seen[$cursor])) {
                        return $this->fail('The existing work-item hierarchy contains a cycle and must be corrected first.');
                    }
                    $seen[$cursor] = true;
                    $ancestor = $this->fetchOne(
                        'SELECT parent_id FROM ' . $this->tableName('work_items') . ' WHERE brand_id = ? AND project_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1',
                        array($brandId, $projectId, $cursor)
                    );
                    if (empty($ancestor)) break;
                    $cursor = (int) ($ancestor['parent_id'] ?? 0);
                }
            }
        }

        if ($workItemId > 0) {
            $children = $this->fetchAll(
                'SELECT id, work_type FROM ' . $this->tableName('work_items') . ' WHERE brand_id = ? AND project_id = ? AND parent_id = ? AND deleted_at IS NULL ORDER BY id ASC',
                array($brandId, $projectId, $workItemId)
            );
            foreach ($children as $child) {
                if (!$this->isValidWorkItemParentType((string) ($child['work_type'] ?? 'Task'), $type, $agileEnabled)) {
                    return $this->fail('Change or detach child work items before changing this item type; the new type would make the hierarchy invalid.');
                }
            }
        }

        return $this->ok(array('parent_id' => $parentId > 0 ? $parentId : null), 'Work-item hierarchy is valid.');
    }

    private function canUpdateWorkItemRecord(array $context, array $item): bool
    {
        $projectId = (int) ($item['project_id'] ?? 0);
        $isAssigned = $this->isUserAssignedToWorkItem($context, $item);
        return $projectId > 0 && ($this->canProject($context, $projectId, 'work_items.update_all') || ($isAssigned && $this->canProject($context, $projectId, 'work_items.update_assigned')));
    }

    private function isCompletedWorkItem(array $item): bool
    {
        return $this->isProjectTerminalWorkStatus(
            (int) ($item['brand_id'] ?? 0),
            (int) ($item['project_id'] ?? 0),
            (string) ($item['status'] ?? '')
        );
    }

    private function normalizeWorkItemRow(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'brand_id' => (int) ($row['brand_id'] ?? 0),
            'project_id' => (int) ($row['project_id'] ?? 0),
            'parent_id' => isset($row['parent_id']) ? (int) $row['parent_id'] : 0,
            'project_title' => (string) ($row['project_title'] ?? ''),
            'project' => (string) ($row['project_title'] ?? ''),
            'project_code' => (string) ($row['project_code'] ?? ''),
            'template_key' => (string) ($row['template_key'] ?? ''),
            'template' => (string) ($row['template_name'] ?? $this->templateNameFromKey((string) ($row['template_key'] ?? ''))),
            'item_code' => (string) ($row['item_code'] ?? ''),
            'code' => (string) ($row['item_code'] ?? ''),
            'title' => (string) ($row['title'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'work_type' => (string) ($row['work_type'] ?? 'Task'),
            'type' => (string) ($row['work_type'] ?? 'Task'),
            'status' => (string) ($row['status'] ?? 'To Do'),
            'priority' => (string) ($row['priority'] ?? 'Normal'),
            'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
            'project_member_id' => (int) ($row['project_member_id'] ?? 0),
            'people_id' => (int) ($row['owner_people_id'] ?? 0),
            'owner_name' => (string) ($row['owner_name'] ?? ''),
            'owner' => (string) ($row['owner_name'] ?? ''),
            'assigned_team_id' => (int) ($row['assigned_team_id'] ?? 0),
            'assigned_team_name' => (string) ($row['assigned_team_name'] ?? ''),
            'team_id' => (int) ($row['assigned_team_id'] ?? 0),
            'team_name' => (string) ($row['assigned_team_name'] ?? ''),
            'reporter_user_id' => (int) ($row['reporter_user_id'] ?? 0),
            'reporter_name' => (string) ($row['reporter_name'] ?? ''),
            'start_date' => $row['start_date'] ?? null,
            'due_date' => $row['due_date'] ?? null,
            'due' => $this->formatDateLabel($row['due_date'] ?? null),
            'estimate_text' => (string) ($row['estimate_text'] ?? ''),
            'estimate' => (string) ($row['estimate_text'] ?? ''),
            'logged_minutes' => (int) ($row['logged_minutes'] ?? 0),
            'logged' => $this->formatMinutes((int) ($row['logged_minutes'] ?? 0)),
            'story_points' => isset($row['story_points']) && $row['story_points'] !== null ? (int) $row['story_points'] : null,
            'backlog_rank' => (int) ($row['backlog_rank'] ?? 1000),
            'ready_for_sprint' => (int) ($row['ready_for_sprint'] ?? 0),
            'severity' => (string) ($row['severity'] ?? ''),
            'environment' => (string) ($row['environment'] ?? ''),
            'acceptance_summary' => (string) ($row['acceptance_summary'] ?? ''),
            'type_fields' => $this->jsonDecode($row['type_fields_json'] ?? '[]'),
            'blocked_reason' => (string) ($row['blocked_reason'] ?? ''),
            'completion_note' => (string) ($row['completion_note'] ?? ''),
            'reopen_reason' => (string) ($row['reopen_reason'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    private function normalizePositiveIdList($value): array
    {
        if (is_string($value)) {
            $value = preg_split('/\s*,\s*/', trim($value), -1, PREG_SPLIT_NO_EMPTY);
        }
        if (!is_array($value)) {
            return array();
        }

        $ids = array();
        foreach ($value as $item) {
            $id = $this->safeInt($item, 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        return array_values($ids);
    }

    private function validateMilestoneWorkItemIds(array $context, int $projectId, array $workItemIds): array
    {
        if (empty($workItemIds)) {
            return $this->ok(array('work_item_ids' => array()), 'No work items linked.');
        }

        $brandId = $this->brandId($context);
        $placeholders = implode(',', array_fill(0, count($workItemIds), '?'));
        $params = array_merge(array($brandId, $projectId), $workItemIds);
        $rows = $this->fetchAll(
            'SELECT id FROM ' . $this->tableName('work_items') . ' WHERE brand_id = ? AND project_id = ? AND deleted_at IS NULL AND id IN (' . $placeholders . ')',
            $params
        );

        $found = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $found[$id] = true;
            }
        }
        foreach ($workItemIds as $id) {
            if (!isset($found[(int) $id])) {
                return $this->fail('Every linked work item must belong to the selected project.');
            }
        }

        return $this->ok(array('work_item_ids' => $workItemIds), 'Milestone work items validated.');
    }

    private function validateMilestoneCompletionScope(int $brandId, int $projectId, array $workItemIds): array
    {
        if (empty($workItemIds)) {
            return $this->ok(array(), 'Milestone has no linked work-item completion blockers.');
        }
        $placeholders = implode(',', array_fill(0, count($workItemIds), '?'));
        $params = array_merge(array($brandId, $projectId), $workItemIds);
        $rows = $this->fetchAll(
            'SELECT id, item_code, title, status FROM ' . $this->tableName('work_items')
            . ' WHERE brand_id = ? AND project_id = ? AND deleted_at IS NULL AND id IN (' . $placeholders . ')',
            $params
        );
        $open = array();
        foreach ($rows as $row) {
            if (!$this->isProjectTerminalWorkStatus($brandId, $projectId, (string) ($row['status'] ?? ''))) {
                $open[] = (string) ($row['item_code'] ?? ('#' . (int) ($row['id'] ?? 0)));
            }
        }
        if (!empty($open)) {
            $preview = implode(', ', array_slice($open, 0, 5));
            if (count($open) > 5) {
                $preview .= ' +' . (count($open) - 5) . ' more';
            }
            return $this->fail('Resolve the linked work items before completing this milestone: ' . $preview . '.');
        }
        return $this->ok(array(), 'Linked work items are resolved.');
    }

    private function replaceMilestoneWorkItemLinks(int $brandId, int $projectId, int $milestoneId, array $workItemIds, int $createdById): void
    {
        $this->deleteRows($this->tableName('milestone_work_items'), array('brand_id' => $brandId, 'milestone_id' => $milestoneId));
        foreach ($workItemIds as $workItemId) {
            $this->insertRow($this->tableName('milestone_work_items'), array(
                'brand_id' => $brandId,
                'project_id' => $projectId,
                'milestone_id' => $milestoneId,
                'work_item_id' => (int) $workItemId,
                'created_by_id' => $createdById > 0 ? $createdById : null,
                'created_at' => $this->now(),
            ));
        }
    }

    private function milestoneWorkStateStats(int $brandId, array $milestoneIds): array
    {
        $milestoneIds = array_values(array_unique(array_filter(array_map('intval', $milestoneIds), static function ($id) {
            return $id > 0;
        })));
        $out = array();
        foreach ($milestoneIds as $milestoneId) {
            $out[$milestoneId] = array(
                'linked_items' => 0,
                'linked_completed_items' => 0,
                'linked_cancelled_items' => 0,
                'linked_resolved_items' => 0,
                'linked_blocked_items' => 0,
                'linked_overdue_items' => 0,
            );
        }
        if (empty($milestoneIds) || !$this->tableExists($this->tableName('milestone_work_items'))) {
            return $out;
        }

        $rows = $this->fetchAll(
            'SELECT mw.milestone_id, wi.project_id, wi.status, wi.due_date FROM ' . $this->tableName('milestone_work_items') . ' mw '
            . 'INNER JOIN ' . $this->tableName('work_items') . ' wi ON wi.id = mw.work_item_id AND wi.brand_id = mw.brand_id '
            . 'WHERE mw.brand_id = ? AND mw.milestone_id IN (' . implode(',', array_fill(0, count($milestoneIds), '?')) . ') AND wi.deleted_at IS NULL',
            array_merge(array($brandId), $milestoneIds)
        );
        $today = $this->today();
        foreach ($rows as $row) {
            $milestoneId = (int) ($row['milestone_id'] ?? 0);
            if (!isset($out[$milestoneId])) {
                continue;
            }
            $projectId = (int) ($row['project_id'] ?? 0);
            $status = (string) ($row['status'] ?? '');
            $normalized = strtolower(trim($status));
            $completed = $this->isProjectCompletionWorkStatus($brandId, $projectId, $status);
            $terminal = $this->isProjectTerminalWorkStatus($brandId, $projectId, $status);
            $cancelled = $normalized === 'cancelled';
            $blocked = strpos($normalized, 'blocked') !== false || strpos($normalized, 'rework') !== false || strpos($normalized, 'exception') !== false;
            $dueDate = (string) ($row['due_date'] ?? '');

            $out[$milestoneId]['linked_items']++;
            if ($completed) {
                $out[$milestoneId]['linked_completed_items']++;
            }
            if ($cancelled) {
                $out[$milestoneId]['linked_cancelled_items']++;
            }
            if ($terminal) {
                $out[$milestoneId]['linked_resolved_items']++;
            } else {
                if ($blocked) {
                    $out[$milestoneId]['linked_blocked_items']++;
                }
                if ($dueDate !== '' && $dueDate < $today) {
                    $out[$milestoneId]['linked_overdue_items']++;
                }
            }
        }
        return $out;
    }

    private function normalizeMilestoneRow(array $row): array
    {
        $linkedItems = (int) ($row['linked_items'] ?? 0);
        $linkedCompleted = (int) ($row['linked_completed_items'] ?? 0);
        $linkedCancelled = (int) ($row['linked_cancelled_items'] ?? 0);
        $linkedResolved = (int) ($row['linked_resolved_items'] ?? ($linkedCompleted + $linkedCancelled));
        $linkedBlocked = (int) ($row['linked_blocked_items'] ?? 0);
        $linkedOverdue = (int) ($row['linked_overdue_items'] ?? 0);
        $manualProgress = (int) ($row['progress'] ?? 0);
        $completionDenominator = max(0, $linkedItems - $linkedCancelled);
        $derivedProgress = $linkedItems > 0
            ? ($completionDenominator > 0 ? (int) round(($linkedCompleted / $completionDenominator) * 100) : ($linkedResolved >= $linkedItems ? 100 : $manualProgress))
            : $manualProgress;
        $storedHealth = (string) ($row['health'] ?? 'healthy');
        $effectiveHealth = $storedHealth;
        $status = (string) ($row['status'] ?? 'planned');
        $isClosed = in_array(strtolower($status), array('completed', 'cancelled'), true);

        if (!$isClosed && !empty($row['due_date']) && (string) $row['due_date'] < date('Y-m-d')) {
            $effectiveHealth = 'delayed';
        } elseif (!$isClosed && $linkedBlocked > 0 && !in_array($storedHealth, array('delayed', 'blocked'), true)) {
            $effectiveHealth = 'at_risk';
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'code' => 'M-' . str_pad((string) ((int) ($row['id'] ?? 0)), 3, '0', STR_PAD_LEFT),
            'project_id' => (int) ($row['project_id'] ?? 0),
            'project_title' => (string) ($row['project_title'] ?? ''),
            'project' => (string) ($row['project_title'] ?? ''),
            'project_code' => (string) ($row['project_code'] ?? ''),
            'title' => (string) ($row['title'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
            'owner_name' => (string) ($row['owner_name'] ?? ''),
            'owner' => (string) ($row['owner_name'] ?? ''),
            'status' => $status,
            'health' => $effectiveHealth,
            'stored_health' => $storedHealth,
            'start_date' => $row['start_date'] ?? null,
            'due_date' => $row['due_date'] ?? null,
            'due' => $this->formatDateLabel($row['due_date'] ?? null),
            'progress' => $derivedProgress,
            'manual_progress' => $manualProgress,
            'progress_source' => $linkedItems > 0 ? 'linked_work' : 'manual',
            'linked_items' => $linkedItems,
            'linked_completed_items' => $linkedCompleted,
            'linked_cancelled_items' => $linkedCancelled,
            'linked_resolved_items' => $linkedResolved,
            'linked_blocked_items' => $linkedBlocked,
            'linked_overdue_items' => $linkedOverdue,
            'linking_available' => !empty($row['linking_available']),
            'completed_at' => $row['completed_at'] ?? null,
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    private function getChecklist(int $brandId, int $workItemId): array
    {
        return $this->fetchAll('SELECT * FROM ' . $this->tableName('checklists') . ' WHERE brand_id = ? AND work_item_id = ? ORDER BY sort_order ASC, id ASC', array($brandId, $workItemId));
    }

    private function getAcceptanceCriteria(int $brandId, int $workItemId): array
    {
        return $this->fetchAll('SELECT * FROM ' . $this->tableName('acceptance_criteria') . ' WHERE brand_id = ? AND work_item_id = ? ORDER BY sort_order ASC, id ASC', array($brandId, $workItemId));
    }

    private function syncChecklist(int $brandId, int $workItemId, array $items): void
    {
        if (empty($items)) {
            return;
        }
        $this->deleteRows($this->tableName('checklists'), array('brand_id' => $brandId, 'work_item_id' => $workItemId));
        $sort = 10;
        foreach ($items as $item) {
            $text = is_array($item) ? $this->safeString($item['item_text'] ?? ($item['text'] ?? '')) : $this->safeString($item);
            if ($text === '') {
                continue;
            }
            $this->insertRow($this->tableName('checklists'), array(
                'brand_id' => $brandId,
                'work_item_id' => $workItemId,
                'item_text' => $text,
                'is_done' => is_array($item) && !empty($item['is_done']) ? 1 : 0,
                'sort_order' => $sort,
                'created_at' => $this->now(),
            ));
            $sort += 10;
        }
    }

    private function syncAcceptanceCriteria(int $brandId, int $workItemId, array $items): void
    {
        if (empty($items)) {
            return;
        }
        $this->deleteRows($this->tableName('acceptance_criteria'), array('brand_id' => $brandId, 'work_item_id' => $workItemId));
        $sort = 10;
        foreach ($items as $item) {
            $text = is_array($item) ? $this->safeString($item['criteria_text'] ?? ($item['text'] ?? '')) : $this->safeString($item);
            if ($text === '') {
                continue;
            }
            $this->insertRow($this->tableName('acceptance_criteria'), array(
                'brand_id' => $brandId,
                'work_item_id' => $workItemId,
                'criteria_text' => $text,
                'is_done' => is_array($item) && !empty($item['is_done']) ? 1 : 0,
                'sort_order' => $sort,
                'created_at' => $this->now(),
            ));
            $sort += 10;
        }
    }

    private function releaseTablesReady(): bool
    {
        return $this->tableExists($this->tableName('releases')) && $this->tableExists($this->tableName('release_work_items'));
    }

    private function releaseManageGuard(array $context, int $projectId): array
    {
        if($projectId<=0)return $this->fail('Project is required.');
        $project=$this->getProjectDetail($context,$projectId);if(empty($project['project']))return $this->fail('Project not found.');
        $config=$project['configuration']??$this->getProjectRuntimeConfiguration($context,$projectId);
        if(empty($config['feature_flags']['agile_scrum'])||empty($config['feature_flags']['releases']))return $this->fail('Release Management is not enabled for this project.');
        if(!$this->canProject($context,$projectId,'releases.manage'))return $this->fail('You do not have permission to manage releases for this project.');
        if(!$this->releaseTablesReady())return $this->fail('Release database schema is incomplete. Install the incremental PMS database patch for Release Management.');
        return $this->ok(array('project'=>$project['project'],'configuration'=>$config),'Release access confirmed.');
    }

    private function normalizeReleaseRow(array $row): array
    {
        return array(
            'id'=>(int)($row['id']??0),'brand_id'=>(int)($row['brand_id']??0),'project_id'=>(int)($row['project_id']??0),
            'release_code'=>(string)($row['release_code']??''),'release_name'=>(string)($row['release_name']??''),'version_label'=>(string)($row['version_label']??''),
            'goal'=>(string)($row['goal']??''),'status'=>(string)($row['status']??'planned'),'target_date'=>$row['target_date']??null,'released_at'=>$row['released_at']??null,
            'release_notes'=>(string)($row['release_notes']??''),'planned_points_snapshot'=>(int)($row['planned_points_snapshot']??0),'completed_points_snapshot'=>(int)($row['completed_points_snapshot']??0),
            'item_count_snapshot'=>(int)($row['item_count_snapshot']??0),'completed_item_count_snapshot'=>(int)($row['completed_item_count_snapshot']??0),
            'created_at'=>(string)($row['created_at']??''),'updated_at'=>(string)($row['updated_at']??''),
        );
    }

    private function getReleaseStats(int $brandId, int $releaseId): array
    {
        if(!$this->releaseTablesReady())return array('item_count'=>0,'completed_item_count'=>0,'cancelled_item_count'=>0,'terminal_item_count'=>0,'open_item_count'=>0,'planned_points'=>0,'completed_points'=>0,'cancelled_points'=>0,'terminal_points'=>0,'remaining_points'=>0,'unestimated_count'=>0,'items'=>array());
        $rows=$this->fetchAll("SELECT w.id,w.item_code,w.title,w.work_type,w.status,w.priority,w.owner_name,w.story_points,w.due_date,rwi.sort_order FROM ".$this->tableName('release_work_items')." rwi INNER JOIN ".$this->tableName('work_items')." w ON w.id=rwi.work_item_id AND w.brand_id=rwi.brand_id WHERE rwi.brand_id=? AND rwi.release_id=? AND rwi.removed_at IS NULL AND w.deleted_at IS NULL ORDER BY rwi.sort_order ASC,rwi.id ASC",array($brandId,$releaseId));
        $projectId=(int)$this->scalar('SELECT project_id FROM '.$this->tableName('releases').' WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$releaseId),0);
        $planned=0;$completed=0;$completedItems=0;$terminalItems=0;$cancelledItems=0;$terminalPoints=0;$cancelledPoints=0;$unestimated=0;$items=array();
        foreach($rows as $row){$points=max(0,(int)($row['story_points']??0));if($points<=0)$unestimated++;$planned+=$points;$status=(string)($row['status']??'');$done=$this->isProjectCompletionWorkStatus($brandId,$projectId,$status);$terminal=$this->isProjectTerminalWorkStatus($brandId,$projectId,$status);$cancelled=strtolower(trim($status))==='cancelled';if($done){$completed+=$points;$completedItems++;}if($terminal){$terminalItems++;$terminalPoints+=$points;}if($cancelled){$cancelledItems++;$cancelledPoints+=$points;}$items[]=array('id'=>(int)$row['id'],'code'=>(string)$row['item_code'],'title'=>(string)$row['title'],'type'=>(string)$row['work_type'],'status'=>(string)$row['status'],'priority'=>(string)$row['priority'],'owner'=>(string)($row['owner_name']??''),'story_points'=>$points,'due_date'=>$row['due_date']??null);}
        return array('item_count'=>count($rows),'completed_item_count'=>$completedItems,'cancelled_item_count'=>$cancelledItems,'terminal_item_count'=>$terminalItems,'open_item_count'=>max(0,count($rows)-$terminalItems),'planned_points'=>$planned,'completed_points'=>$completed,'terminal_points'=>$terminalPoints,'cancelled_points'=>$cancelledPoints,'remaining_points'=>max(0,$planned-$terminalPoints),'unestimated_count'=>$unestimated,'items'=>$items);
    }

    private function releaseProgress(array $stats): int
    {
        $itemCount = max(0, (int) ($stats['item_count'] ?? 0));
        $cancelledItems = max(0, (int) ($stats['cancelled_item_count'] ?? 0));
        $completedItems = max(0, (int) ($stats['completed_item_count'] ?? 0));
        $effectiveItems = max(0, $itemCount - $cancelledItems);

        $plannedPoints = max(0, (int) ($stats['planned_points'] ?? 0));
        $cancelledPoints = max(0, (int) ($stats['cancelled_points'] ?? 0));
        $completedPoints = max(0, (int) ($stats['completed_points'] ?? 0));
        $effectivePlannedPoints = max(0, $plannedPoints - $cancelledPoints);

        if ((int) ($stats['unestimated_count'] ?? 0) <= 0 && $effectivePlannedPoints > 0) {
            return (int) round(($completedPoints / $effectivePlannedPoints) * 100);
        }
        if ($effectiveItems > 0) {
            return (int) round(($completedItems / $effectiveItems) * 100);
        }
        return 0;
    }

    private function getProjectReleases(int $brandId, int $projectId): array
    {
        if(!$this->releaseTablesReady())return array();
        $rows=$this->fetchAll("SELECT * FROM ".$this->tableName('releases')." WHERE brand_id=? AND project_id=? ORDER BY CASE status WHEN 'in_progress' THEN 0 WHEN 'ready' THEN 1 WHEN 'planned' THEN 2 WHEN 'released' THEN 3 ELSE 4 END,COALESCE(target_date,'9999-12-31') ASC,id DESC",array($brandId,$projectId));
        $out=array();
        foreach($rows as $row){
            $release=$this->normalizeReleaseRow($row);
            $stats=$this->getReleaseStats($brandId,(int)$release['id']);
            if($release['status']==='released'){
                $stats['planned_points']=(int)$release['planned_points_snapshot'];
                $stats['completed_points']=(int)$release['completed_points_snapshot'];
                $stats['item_count']=(int)$release['item_count_snapshot'];
                $stats['completed_item_count']=(int)$release['completed_item_count_snapshot'];
                $stats['cancelled_item_count']=max(0,$stats['item_count']-$stats['completed_item_count']);
                $stats['terminal_item_count']=$stats['item_count'];
                $stats['cancelled_points']=max(0,$stats['planned_points']-$stats['completed_points']);
                $stats['terminal_points']=$stats['planned_points'];
                $stats['open_item_count']=0;
                $stats['remaining_points']=0;
            }
            $release=array_merge($release,$stats);
            $release['progress']=$this->releaseProgress($stats);
            $release['days_remaining']=$this->daysRemaining($release['target_date']??null);
            $out[]=$release;
        }
        return $out;
    }

    private function getReleaseById(int $brandId, int $releaseId): array
    {
        if(!$this->releaseTablesReady())return array();
        $row=$this->fetchOne('SELECT * FROM '.$this->tableName('releases').' WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$releaseId));
        if(empty($row))return array();
        $release=$this->normalizeReleaseRow($row);
        $stats=$this->getReleaseStats($brandId,$releaseId);
        if($release['status']==='released'){
            $stats['planned_points']=(int)$release['planned_points_snapshot'];
            $stats['completed_points']=(int)$release['completed_points_snapshot'];
            $stats['item_count']=(int)$release['item_count_snapshot'];
            $stats['completed_item_count']=(int)$release['completed_item_count_snapshot'];
            $stats['cancelled_item_count']=max(0,$stats['item_count']-$stats['completed_item_count']);
            $stats['terminal_item_count']=$stats['item_count'];
            $stats['cancelled_points']=max(0,$stats['planned_points']-$stats['completed_points']);
            $stats['terminal_points']=$stats['planned_points'];
            $stats['open_item_count']=0;
            $stats['remaining_points']=0;
        }
        $progress=$this->releaseProgress($stats);
        return array_merge($release,$stats,array('progress'=>$progress,'days_remaining'=>$this->daysRemaining($release['target_date']??null)));
    }

    private function getWorkItemReleaseMeta(int $brandId, int $projectId, int $workItemId): array
    {
        if(!$this->releaseTablesReady())return array();
        $row=$this->fetchOne("SELECT r.id,r.release_code,r.release_name,r.version_label,r.status,r.target_date FROM ".$this->tableName('release_work_items')." rwi INNER JOIN ".$this->tableName('releases')." r ON r.id=rwi.release_id AND r.brand_id=rwi.brand_id WHERE rwi.brand_id=? AND rwi.project_id=? AND rwi.work_item_id=? AND rwi.removed_at IS NULL AND r.status IN ('planned','in_progress','ready','released') ORDER BY CASE r.status WHEN 'planned' THEN 0 WHEN 'in_progress' THEN 1 WHEN 'ready' THEN 2 WHEN 'released' THEN 3 ELSE 4 END,rwi.id DESC LIMIT 1",array($brandId,$projectId,$workItemId));
        if(empty($row))return array();return array('id'=>(int)$row['id'],'release_code'=>(string)$row['release_code'],'release_name'=>(string)$row['release_name'],'version_label'=>(string)($row['version_label']??''),'status'=>(string)$row['status'],'target_date'=>$row['target_date']??null);
    }

    private function generateReleaseCode(int $brandId, int $projectId): string
    {
        $next=(int)$this->scalar('SELECT COALESCE(MAX(id),0)+1 FROM '.$this->tableName('releases').' WHERE brand_id=? AND project_id=?',array($brandId,$projectId),1);return 'REL-'.str_pad((string)$next,3,'0',STR_PAD_LEFT);
    }

    private function daysRemaining($date): ?int
    {
        $date=$this->dateOrNull($date);if(!$date)return null;try{$target=new \DateTime($date);$today=new \DateTime($this->today());$diff=(int)$today->diff($target)->format('%r%a');return $diff;}catch(\Throwable $e){return null;}
    }

    private function agileTablesReady(): bool
    {
        return $this->tableExists($this->tableName('sprints'))
            && $this->tableExists($this->tableName('sprint_work_items'))
            && $this->tableExists($this->tableName('definition_of_done'))
            && $this->tableExists($this->tableName('sprint_burndown'));
    }

    private function agileManageGuard(array $context, int $projectId): array
    {
        if ($projectId <= 0) return $this->fail('Project is required.');
        $project = $this->getProjectDetail($context,$projectId);
        if (empty($project['project'])) return $this->fail('Project not found.');
        $config = $project['configuration'] ?? $this->getProjectRuntimeConfiguration($context,$projectId);
        if (empty($config['feature_flags']['agile_scrum'])) return $this->fail('Agile / Scrum is not enabled for this project.');
        if (!$this->canProject($context,$projectId,'agile.manage')) return $this->fail('You do not have permission to manage Agile planning for this project.');
        if (!$this->agileTablesReady()) return $this->fail('Agile database schema is incomplete. Install the incremental PMS database patch for Agile.');
        return $this->ok(array('project'=>$project['project'],'configuration'=>$config),'Agile access confirmed.');
    }

    private function projectCompletionWorkStatusKeys(int $brandId, int $projectId): array
    {
        $keys = array('done','completed','closed','released','deployed','delivered','accepted','verified','customer sign-off','customer signoff');
        $workflowTerminal = $this->projectWorkflowTerminalStatus($brandId, $projectId);
        if ($workflowTerminal !== '' && $workflowTerminal !== 'cancelled' && !in_array($workflowTerminal, $keys, true)) {
            $keys[] = $workflowTerminal;
        }
        return $keys;
    }

    private function projectWorkflowTerminalStatus(int $brandId, int $projectId): string
    {
        // Runtime configuration is stable for the duration of one request. Cache the
        // project terminal column so sprint/release/backlog loops do not create N+1 queries.
        static $terminalCache = array();
        $cacheKey = $brandId . ':' . $projectId;
        if (!array_key_exists($cacheKey, $terminalCache)) {
            $config = $this->getProjectRuntimeConfiguration(array('brand_id' => $brandId), $projectId);
            $columns = is_array($config['workflow_columns'] ?? null) ? $config['workflow_columns'] : array();
            $terminalCache[$cacheKey] = !empty($columns) ? strtolower(trim((string) end($columns))) : '';
        }
        return (string) $terminalCache[$cacheKey];
    }

    private function projectTerminalWorkStatusKeys(int $brandId, int $projectId): array
    {
        $keys = $this->projectCompletionWorkStatusKeys($brandId, $projectId);
        if (!in_array('cancelled', $keys, true)) {
            $keys[] = 'cancelled';
        }
        return $keys;
    }

    private function isProjectCompletionWorkStatus(int $brandId, int $projectId, string $status): bool
    {
        $normalized = strtolower(trim($status));
        return $normalized !== '' && in_array($normalized, $this->projectCompletionWorkStatusKeys($brandId, $projectId), true);
    }

    private function isProjectTerminalWorkStatus(int $brandId, int $projectId, string $status): bool
    {
        $normalized = strtolower(trim($status));
        return $normalized === 'cancelled' || $this->isProjectCompletionWorkStatus($brandId, $projectId, $status);
    }

    private function projectAwareWorkStatusPredicate(string $projectColumn, string $statusColumn, int $brandId, array $projectIds, bool $terminal): array
    {
        $projectIds = array_values(array_unique(array_filter(array_map('intval', $projectIds), static function ($id) {
            return $id > 0;
        })));
        if (empty($projectIds)) {
            return array('sql' => '0=1', 'params' => array());
        }

        $groups = array();
        foreach ($projectIds as $projectId) {
            $keys = $terminal
                ? $this->projectTerminalWorkStatusKeys($brandId, $projectId)
                : $this->projectCompletionWorkStatusKeys($brandId, $projectId);
            $groupKey = implode("\x1F", $keys);
            if (!isset($groups[$groupKey])) {
                $groups[$groupKey] = array('keys' => $keys, 'project_ids' => array());
            }
            $groups[$groupKey]['project_ids'][] = $projectId;
        }

        $clauses = array();
        $params = array();
        foreach ($groups as $group) {
            $ids = $group['project_ids'];
            $keys = $group['keys'];
            $clauses[] = '(' . $projectColumn . ' IN (' . implode(',', array_fill(0, count($ids), '?')) . ') AND LOWER(TRIM(' . $statusColumn . ')) IN (' . implode(',', array_fill(0, count($keys), '?')) . '))';
            $params = array_merge($params, $ids, $keys);
        }

        return array('sql' => '(' . implode(' OR ', $clauses) . ')', 'params' => $params);
    }

    private function projectWorkStateCounts(int $brandId, array $projectIds): array
    {
        $projectIds = array_values(array_unique(array_filter(array_map('intval', $projectIds), static function ($id) {
            return $id > 0;
        })));
        $out = array();
        foreach ($projectIds as $projectId) {
            $out[$projectId] = array('total' => 0, 'completed' => 0, 'cancelled' => 0, 'terminal' => 0, 'open' => 0);
        }
        if (empty($projectIds)) {
            return $out;
        }

        $rows = $this->fetchAll(
            'SELECT project_id, LOWER(TRIM(status)) AS status_key, COUNT(*) AS item_count FROM ' . $this->tableName('work_items') .
            ' WHERE brand_id = ? AND project_id IN (' . implode(',', array_fill(0, count($projectIds), '?')) . ') AND deleted_at IS NULL GROUP BY project_id, LOWER(TRIM(status))',
            array_merge(array($brandId), $projectIds)
        );
        foreach ($rows as $row) {
            $projectId = (int) ($row['project_id'] ?? 0);
            if (!isset($out[$projectId])) {
                continue;
            }
            $count = max(0, (int) ($row['item_count'] ?? 0));
            $status = (string) ($row['status_key'] ?? '');
            $out[$projectId]['total'] += $count;
            if ($this->isProjectCompletionWorkStatus($brandId, $projectId, $status)) {
                $out[$projectId]['completed'] += $count;
                $out[$projectId]['terminal'] += $count;
            } elseif (strtolower(trim($status)) === 'cancelled') {
                $out[$projectId]['cancelled'] += $count;
                $out[$projectId]['terminal'] += $count;
            } else {
                $out[$projectId]['open'] += $count;
            }
        }
        return $out;
    }

    private function isSprintEligibleWorkType(string $workType): bool
    {
        return !in_array(strtolower(trim($workType)),array('epic','sub-task','checklist item'),true);
    }

    private function normalizeSprintRow(array $row): array
    {
        return array(
            'id'=>(int)($row['id']??0),'brand_id'=>(int)($row['brand_id']??0),'project_id'=>(int)($row['project_id']??0),
            'sprint_code'=>(string)($row['sprint_code']??''),'sprint_name'=>(string)($row['sprint_name']??''),'goal'=>(string)($row['goal']??''),
            'status'=>(string)($row['status']??'planned'),'start_date'=>$row['start_date']??null,'end_date'=>$row['end_date']??null,
            'started_at'=>$row['started_at']??null,'completed_at'=>$row['completed_at']??null,
            'planned_points_snapshot'=>(int)($row['planned_points_snapshot']??0),'completed_points_snapshot'=>(int)($row['completed_points_snapshot']??0),'carryover_points_snapshot'=>(int)($row['carryover_points_snapshot']??0),
            'completion_note'=>(string)($row['completion_note']??''),'created_at'=>(string)($row['created_at']??''),'updated_at'=>(string)($row['updated_at']??''),
        );
    }

    private function getSprintStats(int $brandId, int $sprintId): array
    {
        $readyColumn=$this->columnExists($this->tableName('work_items'),'ready_for_sprint')?',w.ready_for_sprint':'';
        $rows=$this->fetchAll("SELECT w.id,w.item_code,w.title,w.work_type,w.status,w.priority,w.owner_name,w.story_points,w.due_date".$readyColumn.",swi.sort_order,swi.carryover_from_sprint_id
            FROM ".$this->tableName('sprint_work_items')." swi
            INNER JOIN ".$this->tableName('work_items')." w ON w.id=swi.work_item_id AND w.brand_id=swi.brand_id
            WHERE swi.brand_id=? AND swi.sprint_id=? AND swi.removed_at IS NULL AND w.deleted_at IS NULL
            ORDER BY swi.sort_order ASC,swi.id ASC",array($brandId,$sprintId));
        $projectId=(int)$this->scalar('SELECT project_id FROM '.$this->tableName('sprints').' WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$sprintId),0);
        $planned=0;$completed=0;$completedItems=0;$cancelledItems=0;$terminalItems=0;$cancelledPoints=0;$terminalPoints=0;$unestimated=0;$ready=0;$items=array();
        foreach($rows as $row){$rawPoints=$row['story_points']??null;$points=max(0,(int)$rawPoints);if($rawPoints===null||(int)$rawPoints<=0)$unestimated++;$planned+=$points;$status=(string)($row['status']??'');$done=$this->isProjectCompletionWorkStatus($brandId,$projectId,$status);$cancelled=strtolower(trim($status))==='cancelled';$terminal=$this->isProjectTerminalWorkStatus($brandId,$projectId,$status);if($done){$completed+=$points;$completedItems++;}if($cancelled){$cancelledPoints+=$points;$cancelledItems++;}if($terminal){$terminalPoints+=$points;$terminalItems++;}if(!empty($row['ready_for_sprint']))$ready++;$items[]=array('id'=>(int)$row['id'],'code'=>(string)$row['item_code'],'title'=>(string)$row['title'],'type'=>(string)$row['work_type'],'status'=>(string)$row['status'],'priority'=>(string)$row['priority'],'owner'=>(string)($row['owner_name']??''),'story_points'=>$points,'ready_for_sprint'=>(int)($row['ready_for_sprint']??0),'due_date'=>$row['due_date']??null,'carryover_from_sprint_id'=>(int)($row['carryover_from_sprint_id']??0));}
        return array('item_count'=>count($rows),'completed_item_count'=>$completedItems,'cancelled_item_count'=>$cancelledItems,'terminal_item_count'=>$terminalItems,'open_item_count'=>max(0,count($rows)-$terminalItems),'planned_points'=>$planned,'completed_points'=>$completed,'cancelled_points'=>$cancelledPoints,'terminal_points'=>$terminalPoints,'remaining_points'=>max(0,$planned-$terminalPoints),'unestimated_count'=>$unestimated,'ready_count'=>$ready,'items'=>$items);
    }

    private function generateSprintCode(int $brandId, int $projectId): string
    {
        $next=(int)$this->scalar('SELECT COALESCE(MAX(id),0)+1 FROM '.$this->tableName('sprints').' WHERE brand_id=? AND project_id=?',array($brandId,$projectId),1);
        return 'SPR-'.str_pad((string)$next,3,'0',STR_PAD_LEFT);
    }

    private function getDefinitionOfDone(int $brandId, int $workItemId): array
    {
        if(!$this->tableExists($this->tableName('definition_of_done')))return array();
        $rows=$this->fetchAll('SELECT * FROM '.$this->tableName('definition_of_done').' WHERE brand_id=? AND work_item_id=? ORDER BY sort_order ASC,id ASC',array($brandId,$workItemId));
        foreach($rows as &$row){$row['id']=(int)($row['id']??0);$row['work_item_id']=(int)($row['work_item_id']??0);$row['is_done']=(int)($row['is_done']??0);}unset($row);return $rows;
    }

    private function seedDefinitionOfDone(int $brandId, int $workItemId, string $workType): void
    {
        if(!$this->tableExists($this->tableName('definition_of_done')))return;
        if(!in_array(strtolower(trim($workType)),array('story','bug','feature','task','issue','change request','meeting action'),true))return;
        $existing=(int)$this->scalar('SELECT COUNT(*) FROM '.$this->tableName('definition_of_done').' WHERE brand_id=? AND work_item_id=?',array($brandId,$workItemId),0);if($existing>0)return;
        $items=array('Acceptance criteria satisfied','Implementation completed','Review / QA completed','Required documentation updated','No unresolved blocker for this work item');$sort=10;
        foreach($items as $text){$this->insertRow($this->tableName('definition_of_done'),array('brand_id'=>$brandId,'work_item_id'=>$workItemId,'item_text'=>$text,'is_done'=>0,'sort_order'=>$sort,'created_at'=>$this->now()));$sort+=10;}
    }

    private function validateAgileCompletion(int $brandId, int $projectId, int $workItemId, string $workType, array $config): array
    {
        if(empty($config['feature_flags']['agile_scrum']))return $this->ok(array(),'Agile completion rules not enabled.');
        if(in_array(strtolower(trim($workType)),array('epic','sub-task'),true))return $this->ok(array(),'No Agile completion gate required.');
        $criteria=(int)$this->scalar('SELECT COUNT(*) FROM '.$this->tableName('acceptance_criteria').' WHERE brand_id=? AND work_item_id=?',array($brandId,$workItemId),0);
        $openCriteria=(int)$this->scalar('SELECT COUNT(*) FROM '.$this->tableName('acceptance_criteria').' WHERE brand_id=? AND work_item_id=? AND is_done=0',array($brandId,$workItemId),0);
        if($criteria>0&&$openCriteria>0)return $this->fail('Complete all Acceptance Criteria before moving this Agile work item to Done.');
        if($this->tableExists($this->tableName('definition_of_done'))){$dod=(int)$this->scalar('SELECT COUNT(*) FROM '.$this->tableName('definition_of_done').' WHERE brand_id=? AND work_item_id=?',array($brandId,$workItemId),0);$openDod=(int)$this->scalar('SELECT COUNT(*) FROM '.$this->tableName('definition_of_done').' WHERE brand_id=? AND work_item_id=? AND is_done=0',array($brandId,$workItemId),0);if($dod>0&&$openDod>0)return $this->fail('Complete the Definition of Done before moving this Agile work item to Done.');}
        return $this->ok(array(),'Agile completion requirements satisfied.');
    }

    private function getWorkItemSprintMeta(int $brandId, int $projectId, int $workItemId): array
    {
        if(!$this->agileTablesReady())return array();
        $row=$this->fetchOne("SELECT sp.id,sp.sprint_code,sp.sprint_name,sp.status,sp.start_date,sp.end_date,swi.carryover_from_sprint_id FROM ".$this->tableName('sprint_work_items')." swi INNER JOIN ".$this->tableName('sprints')." sp ON sp.id=swi.sprint_id AND sp.brand_id=swi.brand_id WHERE swi.brand_id=? AND swi.project_id=? AND swi.work_item_id=? AND swi.removed_at IS NULL AND sp.status IN ('planned','active') ORDER BY CASE sp.status WHEN 'active' THEN 0 ELSE 1 END,swi.id DESC LIMIT 1",array($brandId,$projectId,$workItemId));
        if(empty($row))return array();return array('id'=>(int)$row['id'],'sprint_code'=>(string)$row['sprint_code'],'sprint_name'=>(string)$row['sprint_name'],'status'=>(string)$row['status'],'start_date'=>$row['start_date']??null,'end_date'=>$row['end_date']??null,'carryover_from_sprint_id'=>(int)($row['carryover_from_sprint_id']??0));
    }

    private function recordSprintSnapshot(int $brandId, int $projectId, int $sprintId): void
    {
        if(!$this->agileTablesReady()||$sprintId<=0)return;
        $stats=$this->getSprintStats($brandId,$sprintId);
        $sprint=$this->fetchOne('SELECT status,planned_points_snapshot,completed_points_snapshot,carryover_points_snapshot FROM '.$this->tableName('sprints').' WHERE brand_id=? AND project_id=? AND id=? LIMIT 1',array($brandId,$projectId,$sprintId));
        if(empty($sprint))return;
        $status=(string)($sprint['status']??'planned');
        $planned=(int)$stats['planned_points'];
        $completed=(int)$stats['completed_points'];
        $remaining=(int)$stats['remaining_points'];
        if(in_array($status,array('active','completed'),true)&&(int)($sprint['planned_points_snapshot']??0)>0){
            $planned=(int)$sprint['planned_points_snapshot'];
            $remaining=max(0,$planned-(int)($stats['terminal_points']??$completed));
        }
        if($status==='completed'){
            $completed=(int)$sprint['completed_points_snapshot'];
            $remaining=(int)$sprint['carryover_points_snapshot'];
        }
        $date=$this->today();
        $existing=$this->fetchOne('SELECT id FROM '.$this->tableName('sprint_burndown').' WHERE brand_id=? AND sprint_id=? AND snapshot_date=? LIMIT 1',array($brandId,$sprintId,$date));
        $data=array('project_id'=>$projectId,'planned_points'=>$planned,'completed_points'=>$completed,'remaining_points'=>$remaining,'open_items'=>(int)$stats['open_item_count'],'completed_items'=>(int)$stats['completed_item_count'],'updated_at'=>$this->now());
        if(!empty($existing)){$this->updateRows($this->tableName('sprint_burndown'),$data,array('id'=>(int)$existing['id'],'brand_id'=>$brandId));}
        else{$data['brand_id']=$brandId;$data['sprint_id']=$sprintId;$data['snapshot_date']=$date;$data['created_at']=$this->now();$this->insertRow($this->tableName('sprint_burndown'),$data);}
    }

    private function recordSprintSnapshotForWorkItem(int $brandId, int $projectId, int $workItemId): void
    {
        if(!$this->agileTablesReady())return;$row=$this->fetchOne("SELECT sp.id FROM ".$this->tableName('sprint_work_items')." swi INNER JOIN ".$this->tableName('sprints')." sp ON sp.id=swi.sprint_id AND sp.brand_id=swi.brand_id WHERE swi.brand_id=? AND swi.project_id=? AND swi.work_item_id=? AND swi.removed_at IS NULL AND sp.status='active' ORDER BY swi.id DESC LIMIT 1",array($brandId,$projectId,$workItemId));if(!empty($row['id']))$this->recordSprintSnapshot($brandId,$projectId,(int)$row['id']);
    }

    private function defaultMeetingTypes(): array
    {
        return array('General Meeting', 'Planning Meeting', 'Review Meeting', 'Client/Vendor Meeting', 'Internal Sync');
    }

    private function agileMeetingTypes(): array
    {
        return array('Sprint Planning', 'Daily Standup', 'Backlog Refinement', 'Sprint Review', 'Retrospective');
    }

    private function universalBaseWorkItemTypes(): array
    {
        return array('Task', 'Sub-task', 'Issue', 'Change Request', 'Meeting Action');
    }

    private function buildPresetProjectConfiguration(int $brandId, string $presetKey, array $preset = array()): array
    {
        if (empty($preset)) {
            $preset = $this->findTemplate($this->getTemplates(false, $brandId), $presetKey);
        }
        $presetKey = (string) ($preset['preset_key'] ?? ($preset['template_key'] ?? $presetKey));
        $companyFlags = $this->getBrandSettingValue($brandId, 'feature_flags', array());
        $flagEnabled = function (string $key, bool $default = true) use ($companyFlags): bool {
            return array_key_exists($key, $companyFlags) ? !empty($companyFlags[$key]) : $default;
        };

        $presetFeatures = array_map('strtolower', $this->cleanStringArray($preset['features'] ?? array()));
        $presetHasFeature = function (array $labels) use ($presetFeatures): bool {
            foreach ($labels as $label) {
                if (in_array(strtolower(trim((string) $label)), $presetFeatures, true)) {
                    return true;
                }
            }
            return false;
        };

        $featureFlags = array(
            'project_core' => true,
            'work_items' => true,
            'milestones' => $flagEnabled('milestones', true),
            'meetings' => $flagEnabled('meetings', true),
            'timesheets' => $flagEnabled('timesheets', true),
            'documents' => $flagEnabled('documents', true),
            'project_discussions' => $flagEnabled('project_discussions', true),
            'bugs' => $presetKey === 'software_it' && $presetHasFeature(array('Bugs')) && $flagEnabled('bugs', true),
            'story_points' => $presetKey === 'software_it' && $presetHasFeature(array('Story Points')) && $flagEnabled('story_points', true),
            'quality_checks' => $presetKey === 'manufacturing' && $presetHasFeature(array('Quality checks')) && $flagEnabled('quality_checks', true),
            'manufacturing_stages' => $presetKey === 'manufacturing' && $presetHasFeature(array('Production stages')) && $flagEnabled('manufacturing_stages', true),
            'site_inspections' => $presetKey === 'construction_site' && $presetHasFeature(array('Inspections')) && $flagEnabled('site_inspections', true),
            'custom_fields' => true,
            // Agile is an optional capability pack on the universal PMS.
            'agile_scrum' => $presetKey === 'software_it' && $presetHasFeature(array('Agile / Scrum', 'Product Backlog', 'Sprints')) && $flagEnabled('agile_scrum', true),
            'epics' => $presetKey === 'software_it' && $presetHasFeature(array('Epics')) && $flagEnabled('epics', true),
            'sprints' => $presetKey === 'software_it' && $presetHasFeature(array('Sprints')) && $flagEnabled('sprints', true),
            'releases' => $presetKey === 'software_it' && $presetHasFeature(array('Release Management')) && $flagEnabled('releases', true),
        );

        $workflow = $this->cleanStringArray($preset['workflow_columns'] ?? ($preset['board_columns'] ?? array()));
        if (empty($workflow)) {
            $workflow = array('To Do', 'In Progress', 'Review', 'Done');
        }

        $workTypes = array_merge($this->universalBaseWorkItemTypes(), $this->cleanStringArray($preset['work_item_types'] ?? array()));
        if (empty($featureFlags['epics'])) {
            $workTypes = array_values(array_filter($workTypes, function ($type) {
                return strcasecmp(trim((string) $type), 'Epic') !== 0;
            }));
        }
        if (empty($featureFlags['bugs'])) {
            $workTypes = array_values(array_filter($workTypes, function ($type) {
                return strcasecmp(trim((string) $type), 'Bug') !== 0;
            }));
        }
        $workTypes = array_values(array_unique($this->cleanStringArray($workTypes)));

        $meetingTypes = $this->cleanStringArray($preset['meeting_types'] ?? array());
        if (empty($meetingTypes)) {
            $meetingTypes = $this->defaultMeetingTypes();
        }
        if (!empty($featureFlags['agile_scrum'])) {
            $meetingTypes = array_merge($meetingTypes, $this->agileMeetingTypes());
        }

        return array(
            'source_preset_key' => $presetKey,
            'source_preset_name' => (string) ($preset['preset_name'] ?? ($preset['template_name'] ?? $this->templateNameFromKey($presetKey))),
            'workflow_columns' => $workflow,
            'board_columns' => $workflow,
            'work_item_types' => $workTypes,
            'feature_flags' => $featureFlags,
            'meeting_types' => array_values(array_unique($meetingTypes)),
            'field_rules' => array(),
            'configuration_version' => 1,
            'is_snapshot' => 0,
            'configuration_mode' => 'project_owned',
        );
    }

    private function normalizeProjectConfiguration(array $config, int $brandId = 0, string $presetKey = ''): array
    {
        $fallback = $brandId > 0 ? $this->buildPresetProjectConfiguration($brandId, $presetKey ?: (string) ($config['source_preset_key'] ?? 'internal_company')) : array(
            'source_preset_key' => $presetKey ?: 'internal_company',
            'source_preset_name' => $this->templateNameFromKey($presetKey ?: 'internal_company'),
            'workflow_columns' => array('To Do', 'In Progress', 'Review', 'Done'),
            'work_item_types' => $this->universalBaseWorkItemTypes(),
            'feature_flags' => array('project_core'=>true,'work_items'=>true,'milestones'=>true,'meetings'=>true,'timesheets'=>true,'documents'=>true,'project_discussions'=>true,'custom_fields'=>true),
            'meeting_types' => $this->defaultMeetingTypes(),
            'field_rules' => array(),
            'configuration_version' => 1,
            'configuration_mode' => 'project_owned',
        );
        $workflow = $this->cleanStringArray($config['workflow_columns'] ?? ($config['board_columns'] ?? ($fallback['workflow_columns'] ?? array())));
        $workTypes = $this->cleanStringArray($config['work_item_types'] ?? ($fallback['work_item_types'] ?? array()));
        $meetingTypes = $this->cleanStringArray($config['meeting_types'] ?? ($fallback['meeting_types'] ?? array()));
        $featureFlags = is_array($config['feature_flags'] ?? null) ? $config['feature_flags'] : ($fallback['feature_flags'] ?? array());
        foreach ($this->pmsFeatureCatalog() as $key => $meta) {
            if (!empty($meta['locked'])) {
                $featureFlags[$key] = true;
            } elseif (empty($meta['implemented'])) {
                $featureFlags[$key] = false;
            } elseif (!array_key_exists($key, $featureFlags)) {
                $featureFlags[$key] = !empty($fallback['feature_flags'][$key]);
            } else {
                $featureFlags[$key] = !empty($featureFlags[$key]);
            }
        }
        if (!empty($featureFlags['agile_scrum'])) {
            $featureFlags['epics'] = true;
            $featureFlags['sprints'] = true;
            $featureFlags['story_points'] = true;
        } else {
            $featureFlags['epics'] = false;
            $featureFlags['sprints'] = false;
            $featureFlags['releases'] = false;
        }
        $workTypes = array_values(array_unique(array_merge($this->universalBaseWorkItemTypes(), $workTypes)));
        if (!empty($featureFlags['agile_scrum'])) {
            $workTypes = array_merge($workTypes, array('Epic','Story','Bug','Feature'));
        }
        $workTypes = array_values(array_unique($this->cleanStringArray($workTypes)));
        if (empty($featureFlags['epics'])) {
            $workTypes = array_values(array_filter($workTypes, function ($type) { return strcasecmp(trim((string) $type), 'Epic') !== 0; }));
        }
        if (empty($featureFlags['bugs'])) {
            $workTypes = array_values(array_filter($workTypes, function ($type) { return strcasecmp(trim((string) $type), 'Bug') !== 0; }));
        } elseif (!in_array('Bug', $workTypes, true)) {
            $workTypes[] = 'Bug';
        }
        if (!empty($featureFlags['agile_scrum'])) {
            $meetingTypes = array_values(array_unique(array_merge($meetingTypes, $this->agileMeetingTypes())));
        }
        return array(
            'source_preset_key' => (string) ($config['source_preset_key'] ?? ($fallback['source_preset_key'] ?? $presetKey)),
            'source_preset_name' => (string) ($config['source_preset_name'] ?? ($fallback['source_preset_name'] ?? 'Project Preset')),
            'workflow_columns' => !empty($workflow) ? $workflow : array('To Do', 'In Progress', 'Review', 'Done'),
            'board_columns' => !empty($workflow) ? $workflow : array('To Do', 'In Progress', 'Review', 'Done'),
            'work_item_types' => !empty($workTypes) ? $workTypes : $this->universalBaseWorkItemTypes(),
            'feature_flags' => $featureFlags,
            'meeting_types' => !empty($meetingTypes) ? array_values(array_unique($meetingTypes)) : $this->defaultMeetingTypes(),
            'field_rules' => is_array($config['field_rules'] ?? null) ? $config['field_rules'] : ($fallback['field_rules'] ?? array()),
            'configuration_version' => max(1, (int) ($config['configuration_version'] ?? 1)),
            'is_snapshot' => !empty($config['is_snapshot']) ? 1 : 0,
            'configuration_mode' => 'project_owned',
        );
    }

    public function getProjectRuntimeConfiguration(array $context, int $projectId): array
    {
        $brandId = $this->brandId($context);
        if ($projectId <= 0) {
            return $this->normalizeProjectConfiguration(array(), $brandId, 'internal_company');
        }
        $project = $this->fetchOne('SELECT id, template_key FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1', array($brandId, $projectId));
        if (empty($project)) {
            return array();
        }
        $presetKey = (string) ($project['template_key'] ?? 'internal_company');
        if (!$this->tableExists($this->tableName('project_configurations'))) {
            return $this->normalizeProjectConfiguration($this->buildPresetProjectConfiguration($brandId, $presetKey), $brandId, $presetKey);
        }
        $row = $this->fetchOne('SELECT * FROM ' . $this->tableName('project_configurations') . ' WHERE brand_id = ? AND project_id = ? LIMIT 1', array($brandId, $projectId));
        if (empty($row)) {
            return $this->normalizeProjectConfiguration($this->buildPresetProjectConfiguration($brandId, $presetKey), $brandId, $presetKey);
        }
        return $this->normalizeProjectConfiguration(array(
            'source_preset_key' => $row['source_preset_key'] ?? $presetKey,
            'workflow_columns' => $this->jsonDecode($row['workflow_columns_json'] ?? '[]'),
            'work_item_types' => $this->jsonDecode($row['work_item_types_json'] ?? '[]'),
            'feature_flags' => $this->jsonDecode($row['feature_flags_json'] ?? '{}'),
            'meeting_types' => $this->jsonDecode($row['meeting_types_json'] ?? '[]'),
            'field_rules' => $this->jsonDecode($row['field_rules_json'] ?? '{}'),
            'configuration_version' => (int) ($row['configuration_version'] ?? 1),
            'is_snapshot' => 1,
        ), $brandId, $presetKey);
    }

    private function snapshotProjectConfiguration(array $context, int $projectId, string $presetKey, array $preset): bool
    {
        if (!$this->tableExists($this->tableName('project_configurations'))) {
            return false;
        }
        $brandId = $this->brandId($context);
        $config = $this->normalizeProjectConfiguration($this->buildPresetProjectConfiguration($brandId, $presetKey, $preset), $brandId, $presetKey);
        $data = array(
            'brand_id' => $brandId,
            'project_id' => $projectId,
            'source_preset_key' => $presetKey,
            'workflow_columns_json' => $this->jsonEncode($config['workflow_columns']),
            'work_item_types_json' => $this->jsonEncode($config['work_item_types']),
            'feature_flags_json' => $this->jsonEncode($config['feature_flags']),
            'meeting_types_json' => $this->jsonEncode($config['meeting_types']),
            'field_rules_json' => $this->jsonEncode($config['field_rules']),
            'configuration_version' => 1,
            'updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null,
            'created_at' => $this->now(),
        );
        return $this->insertRow($this->tableName('project_configurations'), $data) > 0;
    }

    public function saveProjectConfiguration(array $context, int $projectId, array $input): array
    {
        $brandId = $this->brandId($context);
        $project = $this->fetchOne('SELECT id, template_key FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND id = ? AND deleted_at IS NULL LIMIT 1', array($brandId, $projectId));
        if (empty($project)) {
            return $this->fail('Project not found.');
        }
        if (!$this->canProject($context, $projectId, 'project.edit')) {
            return $this->fail('You do not have permission to configure this project.');
        }
        // updateProject() already refuses archived projects; configuration is
        // part of the same project record and has to honour the same contract,
        // otherwise a closed project's workflow can still be rewritten.
        $lifecycleBlock = $this->projectLifecycleMutationBlockById($brandId, $projectId, 'Project configuration');
        if ($lifecycleBlock !== null) {
            return $this->fail($lifecycleBlock);
        }
        if (!$this->tableExists($this->tableName('project_configurations'))) {
            return $this->fail('Project configuration storage is incomplete. Install the incremental PMS database patch for Project Configuration.');
        }
        $current = $this->getProjectRuntimeConfiguration($context, $projectId);
        $candidate = array(
            'source_preset_key' => $current['source_preset_key'] ?? ($project['template_key'] ?? 'internal_company'),
            'workflow_columns' => array_key_exists('workflow_columns', $input) ? $input['workflow_columns'] : ($current['workflow_columns'] ?? array()),
            'work_item_types' => array_key_exists('work_item_types', $input) ? $input['work_item_types'] : ($current['work_item_types'] ?? array()),
            'feature_flags' => array_key_exists('feature_flags', $input) && is_array($input['feature_flags']) ? array_merge($current['feature_flags'] ?? array(), $input['feature_flags']) : ($current['feature_flags'] ?? array()),
            'meeting_types' => array_key_exists('meeting_types', $input) ? $input['meeting_types'] : ($current['meeting_types'] ?? array()),
            'field_rules' => array_key_exists('field_rules', $input) && is_array($input['field_rules']) ? $input['field_rules'] : ($current['field_rules'] ?? array()),
            'configuration_version' => (int) ($current['configuration_version'] ?? 1) + 1,
            'is_snapshot' => 1,
        );
        $config = $this->normalizeProjectConfiguration($candidate, $brandId, (string) ($project['template_key'] ?? 'internal_company'));
        if (count($config['workflow_columns']) < 2) {
            return $this->fail('Keep at least two workflow columns.');
        }
        if (empty($config['work_item_types']) || empty($config['meeting_types'])) {
            return $this->fail('Keep at least one work item type and meeting type.');
        }
        $data = array(
            'source_preset_key' => $config['source_preset_key'],
            'workflow_columns_json' => $this->jsonEncode($config['workflow_columns']),
            'work_item_types_json' => $this->jsonEncode($config['work_item_types']),
            'feature_flags_json' => $this->jsonEncode($config['feature_flags']),
            'meeting_types_json' => $this->jsonEncode($config['meeting_types']),
            'field_rules_json' => $this->jsonEncode($config['field_rules']),
            'configuration_version' => $config['configuration_version'],
            'updated_by_id' => $this->safeInt($context['external_user_id'] ?? 0, 0) ?: null,
            'updated_at' => $this->now(),
        );
        $existing = $this->fetchOne('SELECT id FROM ' . $this->tableName('project_configurations') . ' WHERE brand_id = ? AND project_id = ? LIMIT 1', array($brandId, $projectId));
        if (!empty($existing['id'])) {
            $ok = $this->updateRows($this->tableName('project_configurations'), $data, array('brand_id' => $brandId, 'project_id' => $projectId));
        } else {
            $data['brand_id'] = $brandId;
            $data['project_id'] = $projectId;
            $data['created_at'] = $this->now();
            $ok = $this->insertRow($this->tableName('project_configurations'), $data) > 0;
        }
        if (!$ok) {
            return $this->fail('Unable to save project configuration.');
        }
        $this->addActivity($context, $projectId, 'project', $projectId, 'project_configuration_updated', 'Project workflow configuration updated.', array('configuration_version' => $config['configuration_version']));
        return $this->ok(array('configuration' => $this->getProjectRuntimeConfiguration($context, $projectId)), 'Project configuration saved.');
    }

    private function isAllowedProjectWorkType(array $config, string $workType): bool
    {
        foreach ($config['work_item_types'] ?? array() as $allowed) {
            if (strcasecmp(trim((string) $allowed), trim($workType)) === 0) {
                return true;
            }
        }
        return false;
    }

    private function isAllowedProjectWorkflowStatus(array $config, string $status): bool
    {
        foreach ($config['workflow_columns'] ?? array() as $allowed) {
            if (strcasecmp(trim((string) $allowed), trim($status)) === 0) {
                return true;
            }
        }
        foreach (array('Blocked','Rework','Cancelled') as $systemStatus) {
            if (strcasecmp($systemStatus, trim($status)) === 0) {
                return true;
            }
        }
        return false;
    }

    private function isAllowedProjectMeetingType(array $config, string $meetingType): bool
    {
        foreach ($config['meeting_types'] ?? array() as $allowed) {
            if (strcasecmp(trim((string) $allowed), trim($meetingType)) === 0) {
                return true;
            }
        }
        return false;
    }

    private function findTemplate(array $templates, string $key): array
    {
        foreach ($templates as $template) {
            if ((string) ($template['template_key'] ?? '') === $key || (string) ($template['template_name'] ?? '') === $key) {
                return $template;
            }
        }
        return $templates[0] ?? array('template_key' => 'internal_company', 'template_name' => 'Internal Company Project', 'board_columns' => array('To Do', 'In Progress', 'Review', 'Done'));
    }

    private function projectCodeExists(int $brandId, string $code): bool
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM ' . $this->tableName('projects') . ' WHERE brand_id = ? AND project_code = ?', array($brandId, $code), 0) > 0;
    }

    private function workItemCodeExists(int $brandId, string $code): bool
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' WHERE brand_id = ? AND item_code = ?', array($brandId, $code), 0) > 0;
    }

    private function generateProjectCode(int $brandId, string $templateKey, string $configuredPrefix = 'PM'): string
    {
        $basePrefix = strtoupper(preg_replace('/[^A-Z0-9]+/', '-', trim($configuredPrefix)) ?? 'PM');
        $basePrefix = trim($basePrefix, '-');
        if ($basePrefix === '') {
            $basePrefix = 'PM';
        }
        // Presets must not create separate numbering systems. All projects use the
        // same company project-code sequence unless an administrator changes the prefix.
        $next = (int) $this->scalar('SELECT COUNT(*) + 1 FROM ' . $this->tableName('projects') . ' WHERE brand_id = ?', array($brandId), 1);
        return $basePrefix . '-' . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    private function generateWorkItemCode(int $brandId): string
    {
        $next = (int) $this->scalar('SELECT COUNT(*) + 1 FROM ' . $this->tableName('work_items') . ' WHERE brand_id = ?', array($brandId), 1);
        return 'WI-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function templateKeyFromInput($value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return 'internal_company';
        }

        $map = array(
            'Software / IT' => 'software_it',
            'software' => 'software_it',
            'software_it' => 'software_it',
            'Manufacturing' => 'manufacturing',
            'manufacturing' => 'manufacturing',
            'Construction / Site' => 'construction_site',
            'construction' => 'construction_site',
            'construction_site' => 'construction_site',
            'Installation / Field Service' => 'installation_field_service',
            'field' => 'installation_field_service',
            'installation_field_service' => 'installation_field_service',
            'Internal Company Project' => 'internal_company',
            'Internal Company' => 'internal_company',
            'internal' => 'internal_company',
            'internal_company' => 'internal_company',
            'HR / Admin Project' => 'hr_admin',
            'hr_admin' => 'hr_admin',
            'Finance / Compliance' => 'finance_compliance',
            'finance' => 'finance_compliance',
            'finance_compliance' => 'finance_compliance',
            'Procurement / Vendor' => 'procurement_vendor',
            'procurement' => 'procurement_vendor',
            'procurement_vendor' => 'procurement_vendor',
            'Asset / Maintenance' => 'asset_maintenance',
            'asset' => 'asset_maintenance',
            'asset_maintenance' => 'asset_maintenance',
            'Custom Project' => 'custom_project',
            'custom' => 'custom_project',
            'custom_project' => 'custom_project',
        );

        if (isset($map[$value])) {
            return $map[$value];
        }

        return preg_replace('/[^a-z0-9_]/', '', strtolower(str_replace(array(' ', '/', '-'), '_', $value))) ?: 'internal_company';
    }

    private function templateNameFromKey(string $key): string
    {
        $names = array(
            'software_it' => 'Software / IT',
            'manufacturing' => 'Manufacturing',
            'construction_site' => 'Construction / Site',
            'installation_field_service' => 'Installation / Field Service',
            'internal_company' => 'Internal Company Project',
            'hr_admin' => 'HR / Admin Project',
            'finance_compliance' => 'Finance / Compliance',
            'procurement_vendor' => 'Procurement / Vendor',
            'asset_maintenance' => 'Asset / Maintenance',
            'custom_project' => 'Custom Project',
        );
        return $names[$key] ?? $this->labelize($key);
    }

    private function configuredProjectStatusKey(int $brandId, $value): string
    {
        $key = $this->normalizeEnum($value);
        if ($key === 'planning') $key = 'planned';
        $allowed = $this->getBrandSettingValue($brandId, 'project_statuses', array('Draft','Planned','Active','On Hold','At Risk','Delayed','Completed','Cancelled'));
        foreach ((array) $allowed as $label) {
            $candidate = $this->normalizeEnum($label);
            if ($candidate === 'planning') $candidate = 'planned';
            if ($candidate === $key) return $candidate;
        }
        return '';
    }

    private function configuredProjectHealthKey($value): string
    {
        $key = $this->normalizeEnum($value);
        return in_array($key, array('healthy','watch','at_risk','blocked','delayed'), true) ? $key : '';
    }

    private function configuredProjectPriorityKey($value): string
    {
        $key = $this->normalizeEnum($value);
        return in_array($key, array('critical','high','normal','low'), true) ? $key : '';
    }

    private function projectCompletionBlockers(array $context, int $projectId): array
    {
        $brandId = $this->brandId($context);
        $terminalKnown = $this->projectTerminalWorkStatusKeys($brandId, $projectId);
        $ph = implode(',', array_fill(0, count($terminalKnown), '?'));
        $params = array_merge(array($brandId, $projectId), $terminalKnown);
        $openWork = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' WHERE brand_id=? AND project_id=? AND deleted_at IS NULL AND LOWER(TRIM(status)) NOT IN (' . $ph . ')',
            $params,
            0
        );
        $openMilestones = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('milestones') . " WHERE brand_id=? AND project_id=? AND LOWER(TRIM(status)) NOT IN ('completed','cancelled','closed')",
            array($brandId, $projectId),
            0
        );

        $openSprints = 0;
        if ($this->tableExists($this->tableName('sprints'))) {
            $openSprints = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('sprints') . " WHERE brand_id=? AND project_id=? AND LOWER(TRIM(status)) IN ('planned','active')",
                array($brandId, $projectId),
                0
            );
        }

        $openReleases = 0;
        if ($this->tableExists($this->tableName('releases'))) {
            $openReleases = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('releases') . " WHERE brand_id=? AND project_id=? AND LOWER(TRIM(status)) IN ('planned','in_progress','ready')",
                array($brandId, $projectId),
                0
            );
        }

        $openActions = 0;
        if ($this->tableExists($this->tableName('meeting_actions'))) {
            $openActions = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('meeting_actions') . " WHERE brand_id=? AND project_id=? AND LOWER(TRIM(status)) NOT IN ('done','completed','converted','cancelled','closed')",
                array($brandId, $projectId),
                0
            );
        }

        $out = array();
        if ($openWork > 0) $out[] = $openWork . ' open work item' . ($openWork === 1 ? '' : 's');
        if ($openMilestones > 0) $out[] = $openMilestones . ' open milestone' . ($openMilestones === 1 ? '' : 's');
        if ($openSprints > 0) $out[] = $openSprints . ' open sprint' . ($openSprints === 1 ? '' : 's');
        if ($openReleases > 0) $out[] = $openReleases . ' unfinished release' . ($openReleases === 1 ? '' : 's');
        if ($openActions > 0) $out[] = $openActions . ' open meeting action' . ($openActions === 1 ? '' : 's');
        return $out;
    }

    private function normalizeEnum($value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        return strtolower(str_replace(array(' ', '-'), '_', $value));
    }

    private function labelize(string $value): string
    {
        $value = trim(str_replace('_', ' ', $value));
        return $value !== '' ? ucwords($value) : '';
    }

    private function formatMinutes(int $minutes): string
    {
        if ($minutes <= 0) {
            return '0h';
        }
        $hours = floor($minutes / 60);
        $remaining = $minutes % 60;
        if ($hours > 0 && $remaining > 0) {
            return $hours . 'h ' . $remaining . 'm';
        }
        if ($hours > 0) {
            return $hours . 'h';
        }
        return $remaining . 'm';
    }

    private function dateOrNull($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d', $timestamp) : null;
    }

    private function dateTimeOrNull($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
    }

    private function positiveIntOrNull($value): ?int
    {
        $value = is_numeric($value) ? (int) $value : 0;
        return $value > 0 ? $value : null;
    }

    private function brandId(array $context): int
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        if ($brandId > 0) {
            return $brandId;
        }

        // Sibling PMS models throw here rather than defaulting. Silently falling
        // back to brand 1 would report another brand's portfolio as the
        // caller's if a context ever reached a reader unresolved.
        throw new \RuntimeException('Project Management brand context could not be resolved.');
    }

    private function appendEqualsFilter(array &$where, array &$params, array $filters, string $key, string $column): void
    {
        if (!array_key_exists($key, $filters) || $filters[$key] === null || $filters[$key] === '') {
            return;
        }
        $where[] = $column . ' = ?';
        $params[] = $filters[$key];
    }

    private function appendTemplateFilter(array &$where, array &$params, array $filters, string $key, string $column): void
    {
        if (!array_key_exists($key, $filters) || $filters[$key] === null || $filters[$key] === '') {
            return;
        }
        $where[] = $column . ' = ?';
        $params[] = $this->templateKeyFromInput($filters[$key]);
    }

    private function appendLikeFilter(array &$where, array &$params, array $filters, string $key, array $columns): void
    {
        if (!array_key_exists($key, $filters) || trim((string) $filters[$key]) === '') {
            return;
        }
        $parts = array();
        foreach ($columns as $column) {
            $parts[] = $column . ' LIKE ?';
            $params[] = '%' . trim((string) $filters[$key]) . '%';
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    private function getBrandSettingValue(int $brandId, string $key, array $default): array
    {
        if (!$this->tableExists($this->tableName('settings'))) return $default;
        $row = $this->fetchOne('SELECT setting_value_json FROM ' . $this->tableName('settings') . ' WHERE brand_id=? AND setting_key=? LIMIT 1', array($brandId,$key));
        if (empty($row)) return $default;
        $decoded = $this->jsonDecode($row['setting_value_json'] ?? '[]');
        return is_array($decoded) ? $decoded : $default;
    }

    private function saveBrandSettingValue(array $context, string $key, array $value): array
    {
        $brandId=$this->brandId($context); $actor=$this->safeInt($context['external_user_id']??0,0);
        $existing=$this->fetchOne('SELECT id FROM '.$this->tableName('settings').' WHERE brand_id=? AND setting_key=? LIMIT 1',array($brandId,$key));
        $row=array('setting_value_json'=>$this->jsonEncode($value),'updated_by_id'=>$actor,'updated_at'=>$this->now());
        if(!empty($existing['id'])) $this->updateRows($this->tableName('settings'),$row,array('id'=>(int)$existing['id'],'brand_id'=>$brandId));
        else { $row += array('brand_id'=>$brandId,'setting_key'=>$key,'created_at'=>$this->now()); if($this->insertRow($this->tableName('settings'),$row)<=0) return $this->fail('Unable to save PMS company settings.'); }
        return $this->ok(array('setting_key'=>$key),'Setting saved.');
    }

    private function getUserSettingValue(int $brandId, int $userId, string $key, array $default): array
    {
        if ($userId<=0 || !$this->tableExists($this->tableName('user_settings'))) return $default;
        $row=$this->fetchOne('SELECT setting_value_json FROM '.$this->tableName('user_settings').' WHERE brand_id=? AND user_id=? AND setting_key=? LIMIT 1',array($brandId,$userId,$key));
        if(empty($row)) return $default;
        $decoded=$this->jsonDecode($row['setting_value_json']??'[]'); return is_array($decoded)?$decoded:$default;
    }

    private function getBrandTemplateConfigurations(int $brandId): array
    {
        $templates=$this->fetchAll('SELECT * FROM '.$this->tableName('templates').' ORDER BY sort_order ASC, template_name ASC');
        $overrides=array();
        if($this->tableExists($this->tableName('brand_template_settings'))){
            foreach($this->fetchAll('SELECT * FROM '.$this->tableName('brand_template_settings').' WHERE brand_id=?',array($brandId)) as $row){$overrides[(string)($row['template_key']??'')]=$row;}
        }
        $out=array();
        foreach($templates as $row){
            $key=(string)($row['template_key']??''); $ov=$overrides[$key]??array();
            $enabled=array_key_exists('is_enabled',$ov)?(int)$ov['is_enabled']:(int)($row['is_active']??1);
            $out[]=array(
                'id'=>(int)($row['id']??0),'template_key'=>$key,'template_name'=>(string)($row['template_name']??''),'label'=>(string)($row['template_name']??''),'category'=>(string)($row['category']??''),'summary'=>(string)($row['summary']??''),
                'is_enabled'=>$enabled,'is_active'=>$enabled,
                'features'=>$this->jsonDecode($ov['features_json']??($row['features_json']??'[]')),
                'board_columns'=>$this->jsonDecode($ov['board_columns_json']??($row['board_columns_json']??'[]')),
                'workflow_columns'=>$this->jsonDecode($ov['board_columns_json']??($row['board_columns_json']??'[]')),
                'work_item_types'=>$this->jsonDecode($ov['work_item_types_json']??($row['work_item_types_json']??'[]')),
                'meeting_types'=>$this->jsonDecode($ov['meeting_types_json']??$this->jsonEncode($this->defaultMeetingTypes())),
                'preset_key'=>$key,'preset_name'=>(string)($row['template_name']??''),'is_preset'=>1,'configuration_mode'=>'seed_only',
                'milestone_labels'=>$this->jsonDecode($row['milestone_labels_json']??'[]'),
                'project_statuses'=>$this->jsonDecode($ov['project_statuses_json']??'[]'),
                'tab_visibility'=>$this->jsonDecode($ov['tab_visibility_json']??'[]'),
                'has_override'=>!empty($ov)?1:0,
            );
        }
        return $out;
    }

    private function customFieldModel(): ProjectManagementCustomFieldModel
    {
        return new ProjectManagementCustomFieldModel($this->db);
    }

    private function customFieldEntityContext(int $brandId, string $entityType, int $entityId, int $projectId): array
    {
        try {
            return $this->customFieldModel()->getEntityContext($brandId, $entityType, $entityId, $projectId);
        } catch (\Throwable $e) {
            return array('fields'=>array(),'values'=>array(),'lookup'=>array('users'=>array(),'teams'=>array()),'schema_error'=>$e->getMessage());
        }
    }

    private function customFieldDefinitionsForSettings(int $brandId): array
    {
        try {
            return $this->customFieldModel()->listDefinitions($brandId, '', 0, true, true);
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function validateCustomFieldInput(int $brandId, string $entityType, int $projectId, int $entityId, $input, bool $applyDefaults): array
    {
        if (!is_array($input)) $input = array();
        try {
            return $this->customFieldModel()->validateEntityValues($brandId, $entityType, $projectId, $input, $entityId, $applyDefaults);
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'PMS custom field validation failed: ' . $e->getMessage());
            return $this->fail('Unable to validate custom fields.');
        }
    }

    private function pmsFeatureCatalog(): array
    {
        return array(
            'project_core'=>array('label'=>'Project Core','group'=>'Core','implemented'=>1,'default_enabled'=>1,'locked'=>1),
            'work_items'=>array('label'=>'Work Items','group'=>'Core','implemented'=>1,'default_enabled'=>1,'locked'=>1),
            'milestones'=>array('label'=>'Milestones','group'=>'Execution','implemented'=>1,'default_enabled'=>1),
            'meetings'=>array('label'=>'Meetings','group'=>'Execution','implemented'=>1,'default_enabled'=>1),
            'timesheets'=>array('label'=>'Timesheets','group'=>'Execution','implemented'=>1,'default_enabled'=>1),
            'documents'=>array('label'=>'Documents','group'=>'Execution','implemented'=>1,'default_enabled'=>1),
            'project_discussions'=>array('label'=>'Project Discussions','group'=>'Communication','implemented'=>1,'default_enabled'=>1),
            'bugs'=>array('label'=>'Bug Work Type','group'=>'Software','implemented'=>1,'default_enabled'=>1),
            'story_points'=>array('label'=>'Story Points','group'=>'Software','implemented'=>1,'default_enabled'=>1),
            'quality_checks'=>array('label'=>'Quality Checks','group'=>'Operations','implemented'=>1,'default_enabled'=>1),
            'manufacturing_stages'=>array('label'=>'Manufacturing Stages','group'=>'Operations','implemented'=>1,'default_enabled'=>1),
            'site_inspections'=>array('label'=>'Site Inspections','group'=>'Operations','implemented'=>1,'default_enabled'=>1),
            'custom_fields'=>array('label'=>'Custom Fields','group'=>'Configuration','implemented'=>1,'default_enabled'=>1,'locked'=>1),
            'agile_scrum'=>array('label'=>'Agile / Scrum','group'=>'Agile','implemented'=>1,'default_enabled'=>0),
            'epics'=>array('label'=>'Epics','group'=>'Agile','implemented'=>1,'default_enabled'=>0),
            'sprints'=>array('label'=>'Sprints','group'=>'Agile','implemented'=>1,'default_enabled'=>0),
            'releases'=>array('label'=>'Release Management','group'=>'Agile','implemented'=>1,'default_enabled'=>0),
            'material_requests'=>array('label'=>'Material Requests','group'=>'Planned Integration','implemented'=>0,'default_enabled'=>0),
            'procurement_requests'=>array('label'=>'Procurement Requests','group'=>'Planned Integration','implemented'=>0,'default_enabled'=>0),
            'finance_budget'=>array('label'=>'Finance / Budget','group'=>'Planned Integration','implemented'=>0,'default_enabled'=>0),
            'customer_signoff'=>array('label'=>'Customer Sign-off','group'=>'Planned Integration','implemented'=>0,'default_enabled'=>0),
        );
    }

    private function cleanStringArray($value): array
    {
        $out=array(); foreach(is_array($value)?$value:array() as $item){$item=trim((string)$item); if($item!==''&&!in_array($item,$out,true))$out[]=$item;} return $out;
    }

    private function hasContextPermission(array $context, array $keys): bool
    {
        $accessLevel = strtolower(trim((string) ($context['access_level'] ?? '')));
        if (in_array($accessLevel, array('owner','admin','administrator','full'), true)) return true;
        $permissions=is_array($context['permissions']??null)?$context['permissions']:array();
        foreach($keys as $key){ if($key==='*'&&in_array('*',$permissions,true))return true; if(in_array($key,$permissions,true))return true; }
        return false;
    }

    private function projectPermissionModuleMap(): array
    {
        return array(
            'project.view' => 'project_management.projects.view',
            'project.edit' => 'project_management.projects.update',
            'project.archive' => 'project_management.projects.update',
            'project.owner.transfer' => 'project_management.projects.update',
            'members.view' => 'project_management.projects.view',
            'members.manage' => 'project_management.projects.update',
            'work_items.view' => 'project_management.work_items.view',
            'work_items.create' => 'project_management.work_items.create',
            'work_items.update_assigned' => 'project_management.work_items.update',
            'work_items.update_all' => 'project_management.work_items.update',
            'work_items.move_assigned' => 'project_management.board.move',
            'work_items.move_all' => 'project_management.board.move',
            'work_items.delete' => 'project_management.work_items.update',
            'agile.view' => 'project_management.agile.view',
            'agile.manage' => 'project_management.agile.manage',
            'releases.view' => 'project_management.releases.view',
            'releases.manage' => 'project_management.releases.manage',
            'milestones.manage' => 'project_management.milestones.manage',
            'meetings.manage' => 'project_management.meetings.manage',
            'timesheets.log' => 'project_management.timesheets.log',
            'timesheets.review' => 'project_management.timesheets.review',
            'documents.upload' => 'project_management.documents.upload',
            'discussions.post' => 'project_management.discussions.post',
            'reports.view' => 'project_management.reports.view',
            'project.settings' => 'project_management.projects.update',
        );
    }

    private function projectRolePermissionKeys(int $roleId): array
    {
        if ($roleId <= 0 || !$this->tableExists($this->tableName('project_role_permissions'))) {
            return array();
        }
        $rows = $this->fetchAll(
            'SELECT permission_key FROM ' . $this->tableName('project_role_permissions') . ' WHERE role_id = ? AND allowed = 1 ORDER BY permission_key',
            array($roleId)
        );
        $keys = array();
        foreach ($rows as $row) {
            $key = trim((string) ($row['permission_key'] ?? ''));
            if ($key !== '') $keys[$key] = true;
        }
        return array_keys($keys);
    }

    private function canAssignProjectRole(array $context, int $projectId, array $targetRole): bool
    {
        if ($this->hasContextPermission($context, array('project_management.admin', '*'))) {
            return true;
        }

        // Company-wide project managers may manage memberships across projects,
        // but the target user's module role will still cap what those project
        // permissions can actually do at runtime.
        if ($this->hasContextPermission($context, array('project_management.projects.manage'))) {
            return true;
        }

        $brandId = $this->brandId($context);
        $actorUserId = $this->safeInt($context['external_user_id'] ?? 0, 0);
        if ($actorUserId <= 0 || $projectId <= 0) {
            return false;
        }

        $actorMember = $this->fetchOne(
            'SELECT pm.project_role_id, pm.role_name, pr.role_key ' .
            'FROM ' . $this->tableName('project_members') . ' pm ' .
            'LEFT JOIN ' . $this->tableName('project_roles') . ' pr ON pr.id = pm.project_role_id AND pr.brand_id = pm.brand_id ' .
            "WHERE pm.brand_id = ? AND pm.project_id = ? AND pm.user_id = ? AND pm.status = 'active' LIMIT 1",
            array($brandId, $projectId, $actorUserId)
        );
        if (empty($actorMember)) {
            return false;
        }

        $actorRoleKey = strtolower((string) ($actorMember['role_key'] ?? ''));
        if ($actorRoleKey === 'project_owner' || strtolower((string) ($actorMember['role_name'] ?? '')) === 'project owner') {
            return true;
        }

        $targetRoleId = (int) ($targetRole['id'] ?? 0);
        if ($targetRoleId <= 0) {
            return false;
        }

        $actorPermissions = array_fill_keys($this->getEffectiveProjectPermissions($context, $projectId), true);
        foreach ($this->projectRolePermissionKeys($targetRoleId) as $permissionKey) {
            // Only compare project grants that the target role would receive.
            // Module-level denies are already excluded from actor effective permissions.
            if (!isset($actorPermissions[$permissionKey])) {
                return false;
            }
        }
        return true;
    }

    private function projectMemberResponsibilityBlockers(int $brandId, int $projectId, int $userId): array
    {
        $out = array('open_work' => 0, 'open_milestones' => 0, 'open_actions' => 0, 'total' => 0);
        if ($brandId <= 0 || $projectId <= 0 || $userId <= 0) {
            return $out;
        }

        $terminalKeys = $this->projectTerminalWorkStatusKeys($brandId, $projectId);
        $terminalPh = implode(',', array_fill(0, count($terminalKeys), '?'));
        $out['open_work'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('work_items') . ' WHERE brand_id=? AND project_id=? AND owner_user_id=? AND deleted_at IS NULL AND LOWER(TRIM(status)) NOT IN (' . $terminalPh . ')',
            array_merge(array($brandId, $projectId, $userId), $terminalKeys),
            0
        );
        $out['open_milestones'] = (int) $this->scalar(
            "SELECT COUNT(*) FROM " . $this->tableName('milestones') . " WHERE brand_id=? AND project_id=? AND owner_user_id=? AND LOWER(TRIM(status)) NOT IN ('completed','cancelled','closed')",
            array($brandId, $projectId, $userId),
            0
        );
        $out['open_actions'] = (int) $this->scalar(
            "SELECT COUNT(*) FROM " . $this->tableName('meeting_actions') . " WHERE brand_id=? AND project_id=? AND owner_user_id=? AND LOWER(TRIM(status)) NOT IN ('done','completed','converted','cancelled','closed')",
            array($brandId, $projectId, $userId),
            0
        );
        $out['total'] = $out['open_work'] + $out['open_milestones'] + $out['open_actions'];
        return $out;
    }

    private function projectPermissionCatalog(): array
    {
        return array(
            array('group'=>'Project','label'=>'Project', 'items'=>array(
                array('key'=>'project.view','label'=>'View project'),array('key'=>'project.edit','label'=>'Edit project'),array('key'=>'project.archive','label'=>'Archive project'),array('key'=>'project.owner.transfer','label'=>'Transfer ownership'))),
            array('group'=>'Members','label'=>'Members', 'items'=>array(
                array('key'=>'members.view','label'=>'View members'),array('key'=>'members.manage','label'=>'Add / change / remove members'))),
            array('group'=>'Work','label'=>'Work Items & Board', 'items'=>array(
                array('key'=>'work_items.view','label'=>'View work'),array('key'=>'work_items.create','label'=>'Create work'),array('key'=>'work_items.update_assigned','label'=>'Update assigned work'),array('key'=>'work_items.update_all','label'=>'Update all work'),array('key'=>'work_items.move_assigned','label'=>'Move assigned cards'),array('key'=>'work_items.move_all','label'=>'Move all cards'),array('key'=>'work_items.delete','label'=>'Delete work'))),
            array('group'=>'Agile','label'=>'Agile', 'items'=>array(
                array('key'=>'agile.view','label'=>'View Agile workspace'),array('key'=>'agile.manage','label'=>'Manage backlog and sprints'),array('key'=>'releases.view','label'=>'View releases'),array('key'=>'releases.manage','label'=>'Manage releases'))),
            array('group'=>'Execution','label'=>'Execution', 'items'=>array(
                array('key'=>'milestones.manage','label'=>'Manage milestones'),array('key'=>'meetings.manage','label'=>'Manage meetings'),array('key'=>'timesheets.log','label'=>'Log own time'),array('key'=>'timesheets.review','label'=>'Review timesheets'),array('key'=>'documents.upload','label'=>'Upload documents'),array('key'=>'discussions.post','label'=>'Post discussion'))),
            array('group'=>'Governance','label'=>'Governance', 'items'=>array(
                array('key'=>'reports.view','label'=>'View project reports'),array('key'=>'project.settings','label'=>'Manage project settings'))),
        );
    }

    private function defaultProjectRoleDefinitions(): array
    {
        return array(
            'project_owner'=>array('name'=>'Project Owner','description'=>'Owns the project, membership, delivery and project-level governance.','access'=>'full','sort'=>10),
            'project_manager'=>array('name'=>'Project Manager','description'=>'Runs day-to-day project delivery, members, work, milestones and meetings.','access'=>'manage_work','sort'=>20),
            'team_lead'=>array('name'=>'Team Lead','description'=>'Leads execution and manages team work without ownership authority.','access'=>'manage_work','sort'=>30),
            'contributor'=>array('name'=>'Project Member','description'=>'Normal project contributor who performs assigned work, collaborates and logs time.','access'=>'contribute','sort'=>40),
            'reviewer'=>array('name'=>'Reviewer','description'=>'Reviews work, checkpoints and timesheets where assigned.','access'=>'review_only','sort'=>50),
            'viewer'=>array('name'=>'Viewer','description'=>'Read-only project visibility.','access'=>'view_only','sort'=>60),
        );
    }

    private function defaultProjectRolePermissions(): array
    {
        $all=array(); foreach($this->projectPermissionCatalog() as $group)foreach($group['items'] as $item)$all[]=$item['key'];
        return array(
            'project_owner'=>$all,
            'project_manager'=>array_values(array_diff($all,array('project.owner.transfer'))),
            'team_lead'=>array('project.view','members.view','work_items.view','work_items.create','work_items.update_assigned','work_items.update_all','work_items.move_assigned','work_items.move_all','agile.view','agile.manage','releases.view','releases.manage','milestones.manage','meetings.manage','timesheets.log','documents.upload','discussions.post','reports.view'),
            'contributor'=>array('project.view','members.view','work_items.view','work_items.create','work_items.update_assigned','work_items.move_assigned','agile.view','releases.view','timesheets.log','documents.upload','discussions.post'),
            'reviewer'=>array('project.view','members.view','work_items.view','work_items.update_assigned','work_items.move_assigned','agile.view','releases.view','timesheets.log','timesheets.review','documents.upload','discussions.post','reports.view'),
            'viewer'=>array('project.view','members.view','work_items.view','agile.view','releases.view','reports.view'),
        );
    }

    private function ensureProjectRoleCatalog(int $brandId, array $context): void
    {
        if (!$this->tableExists($this->tableName('project_roles')) || !$this->tableExists($this->tableName('project_role_permissions'))) {
            return;
        }

        $definitions = $this->defaultProjectRoleDefinitions();
        $permissionDefaults = $this->defaultProjectRolePermissions();
        $actor = $this->safeInt($context['external_user_id'] ?? 0, 0);

        foreach ($definitions as $key => $def) {
            $role = $this->fetchOne(
                'SELECT * FROM ' . $this->tableName('project_roles') . ' WHERE brand_id=? AND role_key=? LIMIT 1',
                array($brandId, $key)
            );
            $created = false;
            if (empty($role)) {
                $id = $this->insertRow($this->tableName('project_roles'), array(
                    'brand_id' => $brandId,
                    'role_key' => $key,
                    'role_name' => $def['name'],
                    'description' => $def['description'],
                    'default_access_level' => $def['access'],
                    'is_system' => 1,
                    'status' => 'active',
                    'sort_order' => $def['sort'],
                    'created_by_id' => $actor,
                    'updated_by_id' => $actor,
                    'created_at' => $this->now(),
                ));
                if ($id > 0) {
                    $role = array('id' => $id, 'role_key' => $key);
                    $created = true;
                }
            }

            $roleId = (int) ($role['id'] ?? 0);
            if ($roleId <= 0) {
                continue;
            }

            // Do not rewrite saved system-role metadata on ensure. Catalog repair is
            // insert-missing only so admin edits and timestamps stay stable.

            // Seed defaults only when a role is first created or has an empty matrix.
            // Never force-reseed project_owner (or any role) on every ensure call.
            $permissionCount = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('project_role_permissions') . ' WHERE role_id=? AND allowed=1',
                array($roleId),
                0
            );
            $seedDefaults = $created || $permissionCount === 0;
            if ($seedDefaults) {
                foreach ($permissionDefaults[$key] ?? array() as $permissionKey) {
                    $exists = (int) $this->scalar(
                        'SELECT COUNT(*) FROM ' . $this->tableName('project_role_permissions') . ' WHERE role_id=? AND permission_key=? AND allowed=1',
                        array($roleId, $permissionKey),
                        0
                    );
                    if ($exists === 0) {
                        $this->insertRow($this->tableName('project_role_permissions'), array(
                            'role_id' => $roleId,
                            'permission_key' => $permissionKey,
                            'allowed' => 1,
                            'created_at' => $this->now(),
                        ));
                    }
                }
            }
        }

        // Member project_role_id backfill is intentionally not done on ensure/read paths.
    }

    private function columnExists(string $table, string $column): bool
    {
        $table = trim($table);
        $column = trim($column);
        if ($table === '' || $column === '') {
            return false;
        }

        // MySQL 8 does not allow a parameter marker in `SHOW COLUMNS ... LIKE ?`
        // when the statement is prepared through mysqli. Use INFORMATION_SCHEMA
        // instead so schema compatibility checks remain safely parameterized.
        $schema = '';
        $tableName = $table;
        if (strpos($tableName, '.') !== false) {
            $parts = explode('.', $tableName, 2);
            $schema = trim((string) ($parts[0] ?? ''), "` \t\n\r\0\x0B");
            $tableName = trim((string) ($parts[1] ?? ''), "` \t\n\r\0\x0B");
        } else {
            $tableName = trim($tableName, "` \t\n\r\0\x0B");
        }

        if ($tableName === '') {
            return false;
        }

        if ($schema !== '') {
            $row = $this->fetchOne(
                'SELECT 1 AS column_exists FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1',
                array($schema, $tableName, $column)
            );
        } else {
            $row = $this->fetchOne(
                'SELECT 1 AS column_exists FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1',
                array($tableName, $column)
            );
        }

        return !empty($row);
    }

    private function findProjectRoleByName(int $brandId, string $name): array
    {
        $name = trim($name);
        $normalized = strtolower($name);
        if (in_array($normalized, array('member', 'contributor', 'project member'), true)) {
            return $this->fetchOne(
                'SELECT * FROM ' . $this->tableName('project_roles') . " WHERE brand_id=? AND role_key='contributor' AND status='active' LIMIT 1",
                array($brandId)
            );
        }
        if (in_array($normalized, array('observer', 'viewer'), true)) {
            return $this->fetchOne(
                'SELECT * FROM ' . $this->tableName('project_roles') . " WHERE brand_id=? AND role_key='viewer' AND status='active' LIMIT 1",
                array($brandId)
            );
        }
        return $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('project_roles') . " WHERE brand_id=? AND LOWER(role_name)=LOWER(?) AND status='active' LIMIT 1",
            array($brandId, $name)
        );
    }

    private function getProjectRolePermissionMap(int $brandId): array
    {
        $roleTable = $this->tableName('project_roles');
        $permissionTable = $this->tableName('project_role_permissions');
        if (!$this->tableExists($roleTable) || !$this->tableExists($permissionTable)) {
            return array();
        }
        $allowedJoin = $this->columnExists($permissionTable, 'allowed') ? ' AND rp.allowed=1' : '';
        $order = $this->columnExists($roleTable, 'sort_order') ? 'r.sort_order,r.role_name,rp.permission_key' : 'r.role_name,r.id,rp.permission_key';
        $rows=$this->fetchAll('SELECT r.id AS role_id, rp.permission_key FROM '.$roleTable.' r LEFT JOIN '.$permissionTable.' rp ON rp.role_id=r.id'.$allowedJoin.' WHERE r.brand_id=? ORDER BY '.$order,array($brandId));
        $map=array(); foreach($rows as $row){$id=(string)((int)($row['role_id']??0));if($id==='0')continue;if(!isset($map[$id]))$map[$id]=array();$key=(string)($row['permission_key']??'');if($key!=='')$map[$id][]=$key;} return $map;
    }

    private function modulePermissionCatalog(): array
    {
        $defs=array(
            array('group'=>'Access','key'=>'project_management.access','name'=>'Access PMS','description'=>'Open the Project Management module.'),
            array('group'=>'Security','key'=>'project_management.admin','name'=>'PMS Administrative Authority','description'=>'Full PMS administrative bypass. Reserved for trusted PMS administrators.'),
            array('group'=>'Dashboard','key'=>'project_management.dashboard.view','name'=>'View Dashboard','description'=>'View PMS dashboards.'),
            array('group'=>'Dashboard','key'=>'project_management.dashboard.portfolio','name'=>'Portfolio Dashboard','description'=>'View brand-wide portfolio dashboard.'),
            array('group'=>'Projects','key'=>'project_management.projects.view','name'=>'View Projects','description'=>'View accessible projects.'),
            array('group'=>'Projects','key'=>'project_management.projects.create','name'=>'Create Projects','description'=>'Create projects.'),
            array('group'=>'Projects','key'=>'project_management.projects.update','name'=>'Update Projects','description'=>'Update project data.'),
            array('group'=>'Projects','key'=>'project_management.projects.manage','name'=>'Manage All Projects','description'=>'Manage projects across the company scope.'),
            array('group'=>'People','key'=>'project_management.people.view','name'=>'View PMS People','description'=>'View PMS people directory.'),
            array('group'=>'People','key'=>'project_management.people.manage','name'=>'Manage PMS People','description'=>'Sync and manage PMS users.'),
            array('group'=>'Teams','key'=>'project_management.teams.view','name'=>'View Teams','description'=>'View PMS teams, team members and project assignments.'),
            array('group'=>'Teams','key'=>'project_management.teams.manage','name'=>'Manage Teams','description'=>'Create, edit, archive and manage company PMS teams.'),
            array('group'=>'Teams','key'=>'project_management.teams.assign','name'=>'Assign Teams to Projects','description'=>'Assign or remove existing Teams on projects the user is authorized to manage.'),
            array('group'=>'Work','key'=>'project_management.work_items.view','name'=>'View Work Items','description'=>'View project work.'),
            array('group'=>'Work','key'=>'project_management.work_items.create','name'=>'Create Work Items','description'=>'Create project work.'),
            array('group'=>'Work','key'=>'project_management.work_items.update','name'=>'Update Work Items','description'=>'Update permitted project work.'),
            array('group'=>'Work','key'=>'project_management.board.view','name'=>'View Board','description'=>'View project boards.'),
            array('group'=>'Work','key'=>'project_management.board.move','name'=>'Move Board Work','description'=>'Move permitted work through workflow.'),
            array('group'=>'Agile','key'=>'project_management.agile.view','name'=>'View Agile Workspace','description'=>'View project epics, backlog, sprints and Agile metrics.'),
            array('group'=>'Agile','key'=>'project_management.agile.manage','name'=>'Manage Agile Planning','description'=>'Create and manage sprints and sprint backlog.'),
            array('group'=>'Agile','key'=>'project_management.releases.view','name'=>'View Releases','description'=>'View project release plans and release progress.'),
            array('group'=>'Agile','key'=>'project_management.releases.manage','name'=>'Manage Releases','description'=>'Create, plan, ready and publish project releases.'),
            array('group'=>'Execution','key'=>'project_management.milestones.view','name'=>'View Milestones','description'=>'View project milestones.'),
            array('group'=>'Execution','key'=>'project_management.milestones.manage','name'=>'Manage Milestones','description'=>'Create and update milestones.'),
            array('group'=>'Execution','key'=>'project_management.meetings.view','name'=>'View Meetings','description'=>'View project meetings.'),
            array('group'=>'Execution','key'=>'project_management.meetings.manage','name'=>'Manage Meetings','description'=>'Create and update meetings/actions.'),
            array('group'=>'Time','key'=>'project_management.timesheets.view','name'=>'View Timesheets','description'=>'View permitted timesheets.'),
            array('group'=>'Time','key'=>'project_management.timesheets.log','name'=>'Log Time','description'=>'Log project time.'),
            array('group'=>'Time','key'=>'project_management.timesheets.review','name'=>'Review Timesheets','description'=>'Approve or reject submitted time.'),
            array('group'=>'Documents','key'=>'project_management.documents.view','name'=>'View Documents','description'=>'View project documents.'),
            array('group'=>'Documents','key'=>'project_management.documents.upload','name'=>'Upload Documents','description'=>'Upload project documents.'),
            array('group'=>'Communication','key'=>'project_management.discussions.view','name'=>'View Discussions','description'=>'View project discussions.'),
            array('group'=>'Communication','key'=>'project_management.discussions.post','name'=>'Post Discussions','description'=>'Post project communication.'),
            array('group'=>'Communication','key'=>'project_management.discussions.manage','name'=>'Moderate Discussions','description'=>'Moderate project communication.'),
            array('group'=>'Communication','key'=>'project_management.messages.view','name'=>'View Messages','description'=>'View PMS direct messages, Team channels and Project channels.'),
            array('group'=>'Communication','key'=>'project_management.notifications.view','name'=>'View Notifications','description'=>'View the PMS Inbox and notification center.'),
            array('group'=>'Communication','key'=>'project_management.messages.send','name'=>'Send Messages','description'=>'Send and manage your own PMS messages and attachments.'),
            array('group'=>'Reports','key'=>'project_management.reports.view','name'=>'View Reports','description'=>'View PMS reports.'),
            array('group'=>'Settings','key'=>'project_management.settings.view','name'=>'View Settings','description'=>'View personal PMS settings.'),
            array('group'=>'Settings','key'=>'project_management.settings.manage','name'=>'Manage Company Settings','description'=>'Manage company PMS configuration.'),
            array('group'=>'Security','key'=>'project_management.roles.view','name'=>'View Roles & Permissions','description'=>'View PMS access administration.'),
            array('group'=>'Security','key'=>'project_management.roles.manage','name'=>'Manage Roles & Permissions','description'=>'Manage PMS module roles, users and project roles.'),
        );
        $out=array();foreach($defs as $d)$out[$d['key']]=$d;return $out;
    }

    private function defaultModuleRoles(): array
    {
        $catalog = array_keys($this->modulePermissionCatalog());
        return array(
            // Stable key retained for backward compatibility. Display name is the
            // product-facing role agreed for PMS administration.
            'pms_admin'=>array(
                'name'=>'PMS Administrator',
                'description'=>'Full PMS company administration, security, configuration and delivery authority.',
                'permissions'=>$catalog,
            ),
            // Keep pmo_manager as the stored role_key so existing ERP assignments
            // remain valid; the product-facing role is Project Manager.
            'pmo_manager'=>array(
                'name'=>'Project Manager',
                'description'=>'Creates projects and manages delivery inside projects where the user has a Project Manager or Project Owner role.',
                'permissions'=>array(
                    'project_management.access',
                    'project_management.dashboard.view',
                    'project_management.projects.view',
                    'project_management.projects.create',
                    'project_management.projects.update',
                    'project_management.people.view',
                    'project_management.teams.view',
                    'project_management.teams.assign',
                    'project_management.work_items.view',
                    'project_management.work_items.create',
                    'project_management.work_items.update',
                    'project_management.board.view',
                    'project_management.board.move',
                    'project_management.agile.view',
                    'project_management.agile.manage',
                    'project_management.releases.view',
                    'project_management.releases.manage',
                    'project_management.milestones.view',
                    'project_management.milestones.manage',
                    'project_management.meetings.view',
                    'project_management.meetings.manage',
                    'project_management.timesheets.view',
                    'project_management.timesheets.log',
                    'project_management.timesheets.review',
                    'project_management.documents.view',
                    'project_management.documents.upload',
                    'project_management.discussions.view',
                    'project_management.discussions.post',
                    'project_management.messages.view',
                    'project_management.messages.send',
                    'project_management.notifications.view',
                    'project_management.reports.view',
                    'project_management.settings.view',
                ),
            ),
            // Stable pms_user key retained; display name is now PMS Member.
            'pms_user'=>array(
                'name'=>'PMS Member',
                'description'=>'Normal project contributor. Project membership and project role determine what this user may change inside each project.',
                'permissions'=>array(
                    'project_management.access',
                    'project_management.dashboard.view',
                    'project_management.projects.view',
                    'project_management.people.view',
                    'project_management.teams.view',
                    'project_management.work_items.view',
                    'project_management.work_items.create',
                    'project_management.work_items.update',
                    'project_management.board.view',
                    'project_management.board.move',
                    'project_management.agile.view',
                    'project_management.releases.view',
                    'project_management.milestones.view',
                    'project_management.meetings.view',
                    'project_management.timesheets.view',
                    'project_management.timesheets.log',
                    'project_management.documents.view',
                    'project_management.documents.upload',
                    'project_management.discussions.view',
                    'project_management.discussions.post',
                    'project_management.messages.view',
                    'project_management.messages.send',
                    'project_management.notifications.view',
                    'project_management.reports.view',
                    'project_management.settings.view',
                ),
            ),
            'pms_viewer'=>array(
                'name'=>'PMS Viewer',
                'description'=>'Read-only stakeholder access to explicitly permitted projects, planning, documents and reports.',
                'permissions'=>array(
                    'project_management.access',
                    'project_management.dashboard.view',
                    'project_management.projects.view',
                    'project_management.work_items.view',
                    'project_management.board.view',
                    'project_management.agile.view',
                    'project_management.releases.view',
                    'project_management.milestones.view',
                    'project_management.meetings.view',
                    'project_management.documents.view',
                    'project_management.discussions.view',
                    'project_management.messages.view',
                    'project_management.messages.send',
                    'project_management.notifications.view',
                    'project_management.reports.view',
                    'project_management.settings.view',
                ),
            ),
        );
    }

    private function erpDb()
    {
        if(!class_exists('\\Config\\ERP_Database'))return null; try{return \Config\ERP_Database::connect();}catch(\Throwable $e){log_message('warning','PMS ERP security connection failed: '.$e->getMessage());return null;}
    }

    private function ensureErpPmsSecurityCatalog(array $context): void
    {
        $db = $this->erpDb();
        if (!$db) return;

        $brandId = $this->brandId($context);
        $grantBrand = \App\Services\ERP\CanonicalBrandId::code($brandId);
        if ($grantBrand === '') {
            $grantBrand = (string) $brandId;
        }
        $actor = $this->actorErpUserId($context);

        foreach ($this->modulePermissionCatalog() as $key => $def) {
            $p = $this->erpFetchOne($db, 'SELECT id FROM erp_permissions WHERE permission_key=? LIMIT 1', array($key));
            if (empty($p)) {
                $this->erpInsert($db, 'erp_permissions', array(
                    'module_key' => 'project_management',
                    'permission_key' => $key,
                    'permission_name' => $def['name'],
                    'description' => $def['description'],
                    'status' => 'active',
                    'created_at' => $this->now(),
                    'updated_at' => $this->now(),
                ));
            }
        }

        foreach ($this->defaultModuleRoles() as $key => $def) {
            $role = $this->erpFetchOne(
                $db,
                "SELECT * FROM erp_roles WHERE module_key='project_management' AND role_key=? AND (brand_id=? OR brand_id IS NULL) ORDER BY CASE WHEN brand_id=? THEN 0 ELSE 1 END LIMIT 1",
                array($key, $brandId, $brandId)
            );
            $created = false;
            if (empty($role)) {
                $id = $this->erpInsert($db, 'erp_roles', array(
                    'brand_id' => $brandId,
                    'module_key' => 'project_management',
                    'role_key' => $key,
                    'role_name' => $def['name'],
                    'description' => $def['description'],
                    'is_system' => 1,
                    'status' => 'active',
                    'created_by_user_id' => $actor,
                    'updated_by_user_id' => $actor,
                    'created_at' => $this->now(),
                    'updated_at' => $this->now(),
                ));
                if ($id > 0) {
                    $role = array('id' => $id, 'role_key' => $key);
                    $created = true;
                }
            }

            $roleId = (int) ($role['id'] ?? 0);
            if ($roleId <= 0) continue;

            if (!$created && !empty($role['is_system'])) {
                $systemRoleMeta = array(
                    'role_name' => $def['name'],
                    'description' => $def['description'],
                    'status' => 'active',
                    'updated_by_user_id' => $actor ?: null,
                    'updated_at' => $this->now(),
                );
                $this->erpUpdate($db, 'erp_roles', $systemRoleMeta, array('id' => $roleId));
                $role = array_merge($role, $systemRoleMeta);
            }

            $permissionCount = (int) (($this->erpFetchOne(
                $db,
                "SELECT COUNT(*) AS c FROM erp_role_permissions rp INNER JOIN erp_permissions p ON p.id=rp.permission_id WHERE rp.role_id=? AND p.module_key='project_management'",
                array($roleId)
            )['c'] ?? 0));

            // Preserve intentional matrix changes. Seed only brand-new/legacy-empty
            // roles; PMS Admin is the protected recovery role and always remains full.
            $seedDefaults = $created || $permissionCount === 0 || $key === 'pms_admin';

            // Messages are a common PMS capability, not an optional module-role
            // feature. Repair older system-role matrices that predate Messaging
            // without overwriting any other intentional permission choices.
            if (!empty($role['is_system'])) {
                foreach (array('project_management.messages.view', 'project_management.messages.send') as $commonPermissionKey) {
                    $commonPerm = $this->erpFetchOne($db, 'SELECT id FROM erp_permissions WHERE permission_key=? LIMIT 1', array($commonPermissionKey));
                    $commonPermId = (int) ($commonPerm['id'] ?? 0);
                    if ($commonPermId <= 0) continue;
                    $commonHas = (int) (($this->erpFetchOne(
                        $db,
                        'SELECT COUNT(*) AS c FROM erp_role_permissions WHERE role_id=? AND permission_id=?',
                        array($roleId, $commonPermId)
                    )['c'] ?? 0));
                    if ($commonHas === 0) {
                        $this->erpInsert($db, 'erp_role_permissions', array(
                            'role_id' => $roleId,
                            'permission_id' => $commonPermId,
                            'created_at' => $this->now(),
                        ));
                    }
                }
            }

            if ($seedDefaults) {
                foreach ($def['permissions'] as $permissionKey) {
                    $perm = $this->erpFetchOne($db, 'SELECT id FROM erp_permissions WHERE permission_key=? LIMIT 1', array($permissionKey));
                    $permId = (int) ($perm['id'] ?? 0);
                    if ($permId <= 0) continue;
                    $has = (int) (($this->erpFetchOne(
                        $db,
                        'SELECT COUNT(*) AS c FROM erp_role_permissions WHERE role_id=? AND permission_id=?',
                        array($roleId, $permId)
                    )['c'] ?? 0));
                    if ($has === 0) {
                        $this->erpInsert($db, 'erp_role_permissions', array(
                            'role_id' => $roleId,
                            'permission_id' => $permId,
                            'created_at' => $this->now(),
                        ));
                    }
                }
            }
        }

        $roleIds = array();
        foreach (array_keys($this->defaultModuleRoles()) as $roleKey) {
            $r = $this->erpFetchOne(
                $db,
                "SELECT id FROM erp_roles WHERE module_key='project_management' AND role_key=? AND status='active' AND (brand_id=? OR brand_id IS NULL) ORDER BY CASE WHEN brand_id=? THEN 0 ELSE 1 END LIMIT 1",
                array($roleKey, $brandId, $brandId)
            );
            $roleIds[$roleKey] = (int) ($r['id'] ?? 0);
        }

        // Normalize the old global `project_manager` module role into the
        // canonical brand-scoped `pmo_manager` role. The legacy role had an older
        // 17-permission matrix and appeared as a second identical "Project Manager"
        // option in User Access, which made role changes look inconsistent.
        $canonicalManagerRoleId = (int) ($roleIds['pmo_manager'] ?? 0);
        if ($canonicalManagerRoleId > 0) {
            $legacyManagers = $this->erpFetchAll(
                $db,
                "SELECT id FROM erp_roles WHERE module_key='project_management' AND role_key='project_manager' AND id<>?",
                array($canonicalManagerRoleId)
            );
            foreach ($legacyManagers as $legacyRole) {
                $legacyRoleId = (int) ($legacyRole['id'] ?? 0);
                if ($legacyRoleId <= 0) continue;
                $legacyAssignments = $this->erpFetchAll(
                    $db,
                    "SELECT id,user_id,branch_id,is_primary FROM erp_user_roles WHERE brand_id=? AND module_key='project_management' AND role_id=? AND status='active'",
                    array($grantBrand, $legacyRoleId)
                );
                foreach ($legacyAssignments as $legacyAssignment) {
                    $assignmentId = (int) ($legacyAssignment['id'] ?? 0);
                    $userId = (int) ($legacyAssignment['user_id'] ?? 0);
                    if ($assignmentId <= 0 || $userId <= 0) continue;

                    $branchId = !empty($legacyAssignment['branch_id']) ? (int) $legacyAssignment['branch_id'] : null;
                    $existingCanonical = $this->erpFetchOne(
                        $db,
                        "SELECT id FROM erp_user_roles WHERE user_id=? AND brand_id=? AND module_key='project_management' AND role_id=? AND ((branch_id=? ) OR (branch_id IS NULL AND ? IS NULL)) ORDER BY id DESC LIMIT 1",
                        array($userId, $grantBrand, $canonicalManagerRoleId, $branchId, $branchId)
                    );
                    if (!empty($existingCanonical['id'])) {
                        $canonicalAssignmentId = (int) $existingCanonical['id'];
                        $this->erpUpdate($db, 'erp_user_roles', array(
                            'is_primary' => !empty($legacyAssignment['is_primary']) ? 1 : 0,
                            'status' => 'active',
                            'updated_at' => $this->now(),
                        ), array('id' => $canonicalAssignmentId));
                        $this->erpUpdate($db, 'erp_user_roles', array(
                            'is_primary' => 0,
                            'status' => 'removed',
                            'updated_at' => $this->now(),
                        ), array('id' => $assignmentId));
                    } else {
                        $this->erpUpdate($db, 'erp_user_roles', array(
                            'role_id' => $canonicalManagerRoleId,
                            'updated_at' => $this->now(),
                        ), array('id' => $assignmentId));
                    }
                }
            }
        }

        $userRoleId = (int) ($roleIds['pms_user'] ?? 0);
        if ($userRoleId > 0) {
            $userDefaults = $this->defaultModuleRoles()['pms_user']['permissions'];
            foreach (array('project_member', 'project_user', 'member') as $legacyKey) {
                $legacy = $this->erpFetchOne(
                    $db,
                    "SELECT id FROM erp_roles WHERE module_key='project_management' AND role_key=? AND (brand_id=? OR brand_id IS NULL) ORDER BY CASE WHEN brand_id=? THEN 0 ELSE 1 END LIMIT 1",
                    array($legacyKey, $brandId, $brandId)
                );
                $legacyId = (int) ($legacy['id'] ?? 0);
                if ($legacyId <= 0) continue;

                $count = (int) (($this->erpFetchOne(
                    $db,
                    "SELECT COUNT(*) AS c FROM erp_role_permissions rp INNER JOIN erp_permissions p ON p.id=rp.permission_id WHERE rp.role_id=? AND p.module_key='project_management'",
                    array($legacyId)
                )['c'] ?? 0));
                if ($count === 0) {
                    foreach ($userDefaults as $permissionKey) {
                        $perm = $this->erpFetchOne($db, 'SELECT id FROM erp_permissions WHERE permission_key=? LIMIT 1', array($permissionKey));
                        if (!empty($perm['id'])) {
                            $this->erpInsert($db, 'erp_role_permissions', array(
                                'role_id' => $legacyId,
                                'permission_id' => (int) $perm['id'],
                                'created_at' => $this->now(),
                            ));
                        }
                    }
                }
            }

            $schema = \App\Services\ERP\FactorSchema::name();
            $unassigned = $this->erpFetchAll(
                $db,
                "SELECT a.user_id, a.branch_id, 'viewer' AS access_level
                 FROM `{$schema}`.access a
                 WHERE a.brand_id = ?
                   AND a.access_status = 'active'
                   AND a.module_access LIKE '%\"project_management\"%'
                   AND NOT EXISTS (
                       SELECT 1 FROM erp_user_roles ur
                       WHERE ur.user_id = a.user_id AND ur.brand_id = a.brand_id
                         AND ur.module_key = 'project_management' AND ur.status = 'active' AND ur.is_primary = 1
                   )",
                array($grantBrand)
            );
            foreach ($unassigned as $u) {
                $level = strtolower(trim((string) ($u['access_level'] ?? '')));
                if (in_array($level, array('owner', 'admin', 'administrator', 'full'), true)) {
                    $defaultRoleId = (int) ($roleIds['pms_admin'] ?? $userRoleId);
                } elseif (in_array($level, array('manager', 'manage', 'pm_manager', 'pmo_manager'), true)) {
                    $defaultRoleId = (int) ($roleIds['pmo_manager'] ?? $userRoleId);
                } elseif (in_array($level, array('viewer', 'view', 'read_only', 'readonly', 'restricted'), true)) {
                    $defaultRoleId = (int) ($roleIds['pms_viewer'] ?? $userRoleId);
                } else {
                    $defaultRoleId = $userRoleId;
                }
                if ($defaultRoleId <= 0) $defaultRoleId = $userRoleId;

                $this->erpInsert($db, 'erp_user_roles', array(
                    'user_id' => (int) $u['user_id'],
                    'brand_id' => $grantBrand,
                    'branch_id' => !empty($u['branch_id']) ? (int) $u['branch_id'] : null,
                    'module_key' => 'project_management',
                    'role_id' => $defaultRoleId,
                    'is_primary' => 1,
                    'status' => 'active',
                    'assigned_by_user_id' => $actor,
                    'assigned_at' => $this->now(),
                    'created_at' => $this->now(),
                    'updated_at' => $this->now(),
                ));
            }
        }

    }

    private function loadErpPmsSecurityData(array $context): array
    {
        $empty = array(
            'roles' => array(),
            'permissions' => array(),
            'role_permission_map' => array(),
            'users' => array(),
            'user_overrides' => array(),
        );
        $db = $this->erpDb();
        if (!$db) return $empty;

        $brandId = $this->brandId($context);
        $grantBrand = \App\Services\ERP\CanonicalBrandId::code($brandId);
        if ($grantBrand === '') {
            $grantBrand = (string) $brandId;
        }
        try {
            $roles = $this->erpFetchAll(
                $db,
                "SELECT r.id,r.brand_id,r.role_key,r.role_name,r.description,r.is_system,r.status,r.created_at,r.updated_at," .
                "(SELECT COUNT(DISTINCT ur.user_id) FROM erp_user_roles ur WHERE ur.role_id=r.id AND ur.brand_id=? AND ur.module_key='project_management' AND ur.status='active') AS user_count," .
                "(SELECT COUNT(*) FROM erp_role_permissions rp WHERE rp.role_id=r.id) AS permission_count " .
                "FROM erp_roles r WHERE r.module_key='project_management' AND (r.brand_id=? OR r.brand_id IS NULL) AND r.role_key<>'project_manager' ORDER BY r.is_system DESC,r.role_name ASC",
                array($grantBrand, $brandId)
            );

            $permRows = $this->erpFetchAll(
                $db,
                "SELECT id,permission_key,permission_name,module_key,description,status FROM erp_permissions WHERE module_key='project_management' AND status='active' ORDER BY permission_key",
                array()
            );
            $groups = array();
            $allPermissionKeys = array();
            foreach ($permRows as $row) {
                $key = (string) ($row['permission_key'] ?? '');
                if ($key !== '') $allPermissionKeys[$key] = true;
                $meta = $this->modulePermissionCatalog()[$key] ?? array('group' => 'Other');
                $g = (string) ($meta['group'] ?? 'Other');
                if (!isset($groups[$g])) {
                    $groups[$g] = array('group' => $g, 'label' => $g, 'items' => array());
                }
                $row['id'] = (int) ($row['id'] ?? 0);
                $groups[$g]['items'][] = $row;
            }

            $rp = $this->erpFetchAll(
                $db,
                "SELECT rp.role_id,p.permission_key FROM erp_role_permissions rp INNER JOIN erp_permissions p ON p.id=rp.permission_id WHERE p.module_key='project_management'",
                array()
            );
            $map = array();
            foreach ($rp as $r) {
                $id = (string) ((int) ($r['role_id'] ?? 0));
                if (!isset($map[$id])) $map[$id] = array();
                $key = trim((string) ($r['permission_key'] ?? ''));
                if ($key !== '' && !in_array($key, $map[$id], true)) $map[$id][] = $key;
            }

            $schema = \App\Services\ERP\FactorSchema::name();
            $factorRows = $this->erpFetchAll(
                $db,
                "SELECT u.id,
                        COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,''))), ''), CONCAT('User #', u.id)) AS display_name,
                        u.email,
                        u.email AS external_email,
                        u.status,
                        a.branch_id,
                        'viewer' AS access_level,
                        a.access_status
                 FROM `{$schema}`.access a
                 INNER JOIN `{$schema}`.users u ON u.id = a.user_id
                 WHERE a.brand_id = ?
                   AND a.access_status = 'active'
                   AND u.status = 'active'
                   AND a.module_access LIKE '%\"project_management\"%'
                 ORDER BY display_name ASC, u.id ASC",
                array($grantBrand)
            );
            $factorAuth = new \App\Services\Factor\FactorAuthorizationService();
            $users = array();
            foreach ($factorRows as $row) {
                $factorUserId = (int) ($row['id'] ?? 0);
                $branchKey = \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? '');
                if ($factorUserId <= 0) {
                    continue;
                }
                if ($branchKey === '') {
                    $branchList = $factorAuth->listAuthorizedBranches($factorUserId, $grantBrand);
                    $branches = (!empty($branchList['ok']) && is_array($branchList['branches'])) ? $branchList['branches'] : array();
                    if (!empty($branches[0]['id'])) {
                        $branchKey = \App\Services\ERP\FactorBranchId::normalize($branches[0]['id']);
                    }
                }
                $grant = ($branchKey !== '') ? $factorAuth->authorizeAsGrant($factorUserId, $grantBrand, $branchKey, 'project_management') : array();
                if (empty($grant)) {
                    continue;
                }
                $row['branch_id'] = $branchKey;
                $row['access_level'] = (string) ($grant['access_level'] ?? 'viewer');
                $roleRow = $this->erpFetchOne(
                    $db,
                    "SELECT ur.role_id, r.role_key, r.role_name
                     FROM erp_user_roles ur
                     INNER JOIN erp_roles r ON r.id = ur.role_id
                     WHERE ur.user_id = ? AND ur.brand_id = ? AND ur.module_key = 'project_management'
                       AND ur.status = 'active' AND ur.is_primary = 1
                       AND r.module_key = 'project_management' AND r.status = 'active'
                     ORDER BY ur.assigned_at DESC, ur.id DESC
                     LIMIT 1",
                    array($factorUserId, $grantBrand)
                );
                $row['role_id'] = (int) ($roleRow['role_id'] ?? 0);
                $row['role_key'] = (string) ($roleRow['role_key'] ?? '');
                $row['role_name'] = (string) ($roleRow['role_name'] ?? '');
                $users[] = $row;
            }

            $ovRows = $this->erpFetchAll(
                $db,
                "SELECT o.user_id,o.allowed,p.permission_key FROM erp_user_permission_overrides o INNER JOIN erp_permissions p ON p.id=o.permission_id WHERE o.brand_id=? AND p.module_key='project_management' ORDER BY o.user_id,p.permission_key",
                array($grantBrand)
            );
            $overrides = array();
            foreach ($ovRows as $r) {
                $id = (string) ((int) ($r['user_id'] ?? 0));
                if (!isset($overrides[$id])) $overrides[$id] = array();
                $overrides[$id][(string) $r['permission_key']] = ((int) ($r['allowed'] ?? 0) === 1 ? 'allow' : 'deny');
            }

            foreach ($roles as &$r) {
                $r['id'] = (int) ($r['id'] ?? 0);
                $r['is_system'] = (int) ($r['is_system'] ?? 0);
                $r['user_count'] = (int) ($r['user_count'] ?? 0);
                $r['permission_count'] = (int) ($r['permission_count'] ?? 0);
                $r['permission_locked'] = strtolower((string) ($r['role_key'] ?? '')) === 'pms_admin' ? 1 : 0;
            }
            unset($r);

            foreach ($users as &$u) {
                $u['id'] = (int) ($u['id'] ?? 0);
                $u['role_id'] = (int) ($u['role_id'] ?? 0);
                $accessLevel = strtolower(trim((string) ($u['access_level'] ?? '')));
                $protected = $this->isProtectedErpAuthorityUser($db, (int) $u['id'], $brandId);
                $u['is_erp_admin'] = $protected ? 1 : 0;
                $u['protected_access'] = $protected ? 1 : 0;

                if ($protected) {
                    $effective = array_keys($allPermissionKeys);
                } else {
                    $effectiveMap = array();
                    foreach ($map[(string) $u['role_id']] ?? array() as $key) {
                        $effectiveMap[$key] = true;
                    }
                    foreach ($overrides[(string) $u['id']] ?? array() as $key => $state) {
                        if ($key === 'project_management.access') continue;
                        if ($state === 'deny') unset($effectiveMap[$key]);
                        elseif ($state === 'allow' && isset($allPermissionKeys[$key])) $effectiveMap[$key] = true;
                    }
                    // Active ERP module access is the authority for entering PMS.
                    $effectiveMap['project_management.access'] = true;
                    $effective = array_keys($effectiveMap);
                }
                sort($effective);
                $u['effective_permissions'] = $effective;
                $u['effective_permission_count'] = count($effective);
            }
            unset($u);

            return array(
                'roles' => $roles,
                'permissions' => array_values($groups),
                'role_permission_map' => $map,
                'users' => $users,
                'user_overrides' => $overrides,
            );
        } catch (\Throwable $e) {
            log_message('warning', 'PMS ERP security data load failed: ' . $e->getMessage());
            $empty['error'] = $e->getMessage();
            return $empty;
        }
    }

    private function actorErpUserId(array $context): int { return $this->safeInt($context['erp_user_id']??($context['external_user_id']??0),0); }

    private function permissionAudit(array $context,int $targetUserId,int $targetRoleId,string $permissionKey,string $actionKey,string $entityType,string $oldValue,string $newValue,string $note): void
    {
        if(!$this->tableExists($this->tableName('permission_audit_logs')))return;try{$this->insertRow($this->tableName('permission_audit_logs'),array('brand_id'=>$this->brandId($context),'actor_user_id'=>$this->safeInt($context['external_user_id']??0,0),'target_user_id'=>$targetUserId>0?$targetUserId:null,'target_role_id'=>$targetRoleId>0?$targetRoleId:null,'permission_key'=>$permissionKey!==''?$permissionKey:null,'entity_type'=>$entityType,'action_key'=>$actionKey,'old_value'=>$oldValue!==''?$oldValue:null,'new_value'=>$newValue!==''?$newValue:null,'note'=>$note,'created_at'=>$this->now()));}catch(\Throwable $e){log_message('warning','PMS permission audit failed: '.$e->getMessage());}
    }

    private function erpFetchAll($db,string $sql,array $params=array()): array
    {
        $stmt=$db->prepare($sql);if(!$stmt)return array();if($params){$types=$this->erpTypes($params);$stmt->bind_param($types,...$params);}if(!$stmt->execute()){$stmt->close();return array();}$res=$stmt->get_result();$rows=$res?$res->fetch_all(MYSQLI_ASSOC):array();$stmt->close();return is_array($rows)?$rows:array();
    }
    private function erpFetchOne($db,string $sql,array $params=array()): array { $rows=$this->erpFetchAll($db,$sql,$params);return $rows[0]??array(); }
    private function erpExecute($db,string $sql,array $params=array()): bool { $stmt=$db->prepare($sql);if(!$stmt)return false;if($params){$types=$this->erpTypes($params);$stmt->bind_param($types,...$params);} $ok=$stmt->execute();$stmt->close();return (bool)$ok; }
    private function erpInsert($db,string $table,array $data): int { if(!$data)return 0;$cols=array_keys($data);$sql='INSERT INTO `'.$table.'` (`'.implode('`,`',$cols).'`) VALUES ('.implode(',',array_fill(0,count($cols),'?')).')';$stmt=$db->prepare($sql);if(!$stmt)return 0;$vals=array_values($data);$types=$this->erpTypes($vals);$stmt->bind_param($types,...$vals);if(!$stmt->execute()){$stmt->close();return 0;}$id=(int)$db->insert_id;$stmt->close();return $id; }
    private function erpUpdate($db,string $table,array $data,array $where): bool { if(!$data||!$where)return false;$set=array();foreach(array_keys($data) as $c)$set[]='`'.$c.'`=?';$cond=array();foreach(array_keys($where) as $c)$cond[]='`'.$c.'`=?';return $this->erpExecute($db,'UPDATE `'.$table.'` SET '.implode(',',$set).' WHERE '.implode(' AND ',$cond),array_merge(array_values($data),array_values($where))); }
    private function erpTypes(array $params): string { $types='';foreach($params as $p)$types.=is_int($p)?'i':(is_float($p)?'d':'s');return $types; }

    private function ok(array $data = array(), string $message = 'Success'): array
    {
        return array('success' => true, 'message' => $message, 'data' => $data);
    }

    private function fail(string $message, array $data = array()): array
    {
        return array('success' => false, 'message' => $message, 'data' => $data);
    }
}
