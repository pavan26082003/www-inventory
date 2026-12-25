<?php

namespace App\Models\HRMS\Appraisals;

/**
 * Appraisal Outcome Actions read model.
 * Owns approved-outcome packages, execution items, history, and preparation lookups.
 * PHP 7.4 compatible.
 */
class AppraisalOutcomeModel extends AppraisalBaseModel
{
    public function getOutcomeActionsPageData($brandId, int $viewerUserId, array $filters = array(), array $viewerContext = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->canViewOutcomeActionsFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to view appraisal outcome actions.');
        }

        $schema = $this->outcomeSchemaStatus();
        $base = array(
            'schema_ready' => $schema['schema_ready'],
            'missing_tables' => $schema['missing_tables'],
            'rows' => array(),
            'summary' => $this->emptyOutcomeSummary(),
            'selected_package' => null,
            'cycle_options' => $this->outcomeCycleOptions($brandId),
            'designations' => $this->outcomeDesignationOptions($brandId),
            'departments' => $this->outcomeDepartmentOptions($brandId),
            'people' => $this->outcomePeopleOptions($brandId),
            'permissions' => array(
                'can_view' => true,
                'can_prepare' => $this->canPrepareOutcomeActionsFromContext($viewerContext),
                'can_apply_salary' => $this->canApplySalaryOutcomeFromContext($viewerContext),
                'can_apply_job' => $this->canApplyJobOutcomeFromContext($viewerContext),
                'can_override' => $this->canOverrideOutcomeDecisionFromContext($viewerContext),
                'can_sync' => $this->canManageOutcomeActionsFromContext($viewerContext),
            ),
        );
        if (!$schema['schema_ready']) {
            return $base;
        }

        $rows = $this->fetchOutcomePackageRows($brandId, $filters);
        $base['rows'] = $rows;
        $base['summary'] = $this->summariseOutcomePackages($rows);

        $packageId = (int) ($filters['package_id'] ?? 0);
        if ($packageId <= 0 && !empty($filters['assignment_id'])) {
            $candidate = $this->fetchOne(
                "SELECT id FROM {$this->tables['outcome_packages']} WHERE brand_id = ? AND assignment_id = ? AND status = 'active' LIMIT 1",
                array($brandId, (int) $filters['assignment_id'])
            );
            $packageId = (int) ($candidate['id'] ?? 0);
        }
        if ($packageId > 0) {
            $base['selected_package'] = $this->getOutcomePackageDetail($brandId, $packageId, $viewerContext);
        }

        return $base;
    }

    public function getOutcomePackageDetail($brandId, int $packageId, array $viewerContext = array()): ?array
    {
        if (!$this->outcomeSchemaStatus()['schema_ready'] || $packageId <= 0) {
            return null;
        }
        $p = $this->tables['outcome_packages'];
        $u = $this->tables['users'];
        $c = $this->tables['cycles'];
        $fr = $this->tables['final_results'];
        $d = $this->tables['departments'];
        $g = $this->tables['designations'];
        $row = $this->fetchOne(
            "SELECT p.*, u.display_name AS employee_name, u.employee_code, u.branch_id AS current_branch_id,
                    u.department_id AS current_department_id, u.designation_id AS current_designation_id,
                    d.department_name AS current_department_name, g.designation_name AS current_designation_name,
                    c.cycle_name, c.cycle_code, fr.final_score, fr.final_grade, fr.status AS final_result_status, fr.published_at
             FROM {$p} p
             INNER JOIN {$u} u ON u.id = p.employee_user_id AND u.brand_id = p.brand_id
             INNER JOIN {$c} c ON c.id = p.cycle_id AND c.brand_id = p.brand_id
             LEFT JOIN {$fr} fr ON fr.id = p.final_result_id AND fr.brand_id = p.brand_id
             LEFT JOIN {$d} d ON d.id = u.department_id AND d.brand_id = u.brand_id
             LEFT JOIN {$g} g ON g.id = u.designation_id AND g.brand_id = u.brand_id
             WHERE p.brand_id = ? AND p.id = ? AND p.status = 'active' LIMIT 1",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $packageId)
        );
        if (empty($row)) {
            return null;
        }
        $row = $this->formatOutcomePackageRow($row);
        $row['items'] = $this->fetchOutcomeItems(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $packageId, $viewerContext);
        $row['events'] = $this->fetchOutcomeEvents(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $packageId);
        $row['current_salary'] = $this->currentSalarySnapshot(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $row['employee_user_id']);
        $row['current_job'] = $this->currentJobSnapshot(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $row['employee_user_id']);
        return $row;
    }

    protected function fetchOutcomePackageRows($brandId, array $filters = array()): array
    {
        $p = $this->tables['outcome_packages'];
        $i = $this->tables['outcome_items'];
        $u = $this->tables['users'];
        $c = $this->tables['cycles'];
        $d = $this->tables['departments'];
        $where = array("p.brand_id = ?", "p.status = 'active'", "p.package_status <> 'cancelled'");
        $params = array(\App\Services\HRMS\FactorOrganizationKey::id($brandId));

        $q = trim((string) ($filters['q'] ?? ($filters['search'] ?? '')));
        if ($q !== '') {
            $where[] = '(u.display_name LIKE ? OR u.employee_code LIKE ? OR c.cycle_name LIKE ? OR c.cycle_code LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $cycleId = (int) ($filters['cycle_id'] ?? 0);
        if ($cycleId > 0) { $where[] = 'p.cycle_id = ?'; $params[] = $cycleId; }
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '' && $status !== 'all') { $where[] = 'p.package_status = ?'; $params[] = $status; }
        $type = strtolower(trim((string) ($filters['action_type'] ?? ($filters['type'] ?? ''))));
        if ($type !== '' && $type !== 'all') {
            $where[] = "EXISTS (SELECT 1 FROM {$i} oi WHERE oi.brand_id = p.brand_id AND oi.package_id = p.id AND oi.status = 'active' AND oi.decision_status = 'approved' AND oi.action_type = ?)";
            $params[] = $type;
        }
        if (!empty($filters['assignment_id'])) { $where[] = 'p.assignment_id = ?'; $params[] = (int) $filters['assignment_id']; }

        $rows = $this->fetchAll(
            "SELECT p.*, u.display_name AS employee_name, u.employee_code,
                    d.department_name, c.cycle_name, c.cycle_code,
                    COUNT(i.id) AS item_count,
                    SUM(CASE WHEN i.execution_status = 'applied' THEN 1 ELSE 0 END) AS applied_count,
                    SUM(CASE WHEN i.execution_status = 'failed' THEN 1 ELSE 0 END) AS failed_count,
                    GROUP_CONCAT(DISTINCT i.action_type ORDER BY i.id SEPARATOR ',') AS action_types
             FROM {$p} p
             INNER JOIN {$u} u ON u.id = p.employee_user_id AND u.brand_id = p.brand_id
             INNER JOIN {$c} c ON c.id = p.cycle_id AND c.brand_id = p.brand_id
             LEFT JOIN {$d} d ON d.id = u.department_id AND d.brand_id = u.brand_id
             LEFT JOIN {$i} i ON i.package_id = p.id AND i.brand_id = p.brand_id AND i.status = 'active' AND i.decision_status = 'approved'
             WHERE " . implode(' AND ', $where) . "
             GROUP BY p.id
             ORDER BY FIELD(p.package_status,'pending_hr','in_preparation','ready','scheduled','blocked','partially_applied','applied','cancelled'),
                      COALESCE(MIN(i.effective_date),'9999-12-31') ASC, p.id DESC
             LIMIT 300",
            $params
        );
        foreach ($rows as $idx => $row) { $rows[$idx] = $this->formatOutcomePackageRow($row); }
        return $rows;
    }

    protected function fetchOutcomeItems($brandId, int $packageId, array $viewerContext = array()): array
    {
        $table = $this->tables['outcome_items'];
        $rows = $this->fetchAll(
            "SELECT * FROM {$table} WHERE brand_id = ? AND package_id = ? AND status = 'active' AND decision_status = 'approved' ORDER BY FIELD(action_type,'salary_increment','promotion','confirmation','transfer','pip','training'), id ASC",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $packageId)
        );
        foreach ($rows as $idx => $row) {
            $rows[$idx] = $this->formatOutcomeItemRow($row, $viewerContext);
        }
        return $rows;
    }

    protected function fetchOutcomeEvents($brandId, int $packageId): array
    {
        $table = $this->tables['outcome_events'];
        $users = $this->tables['users'];
        $rows = $this->fetchAll(
            "SELECT e.*, u.display_name AS actor_name
             FROM {$table} e
             LEFT JOIN {$users} u ON u.id = e.actor_user_id AND u.brand_id = e.brand_id
             WHERE e.brand_id = ? AND e.package_id = ? ORDER BY e.created_at DESC, e.id DESC LIMIT 100",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $packageId)
        );
        foreach ($rows as $idx => $row) {
            $rows[$idx]['id'] = (int) ($row['id'] ?? 0);
            $rows[$idx]['item_id'] = !empty($row['item_id']) ? (int) $row['item_id'] : 0;
            $rows[$idx]['event_payload'] = $this->decodeJsonArray($row['event_payload_json'] ?? null);
            $rows[$idx]['created_at_label'] = !empty($row['created_at']) ? date('M d, Y h:i A', strtotime((string) $row['created_at'])) : 'Not set';
        }
        return $rows;
    }

    protected function formatOutcomePackageRow(array $row): array
    {
        foreach (array('id','cycle_id','assignment_id','final_result_id','employee_user_id','owner_user_id','item_count','applied_count','failed_count') as $key) {
            $row[$key] = !empty($row[$key]) ? (int) $row[$key] : 0;
        }
        $row['brand_id'] = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
        $row['package_status'] = (string) ($row['package_status'] ?? 'pending_hr');
        $row['package_status_label'] = $this->outcomePackageStatusLabel($row['package_status']);
        $types = array_filter(array_map('trim', explode(',', (string) ($row['action_types'] ?? ''))));
        $row['action_types_array'] = array_values($types);
        $row['outcome_label'] = empty($types) ? 'No executable outcomes' : implode(' + ', array_map(function ($type) { return $this->recommendationTypeLabel($type); }, $types));
        foreach (array('prepared_at','ready_at','scheduled_at','completed_at','created_at','updated_at','published_at') as $field) {
            $value = trim((string) ($row[$field] ?? ''));
            $row[$field . '_label'] = $value !== '' ? date('M d, Y h:i A', strtotime($value)) : 'Not set';
        }
        return $row;
    }

    protected function formatOutcomeItemRow(array $row, array $viewerContext = array()): array
    {
        foreach (array('id','package_id','recommendation_id','prepared_by_user_id','applied_by_user_id') as $key) {
            $row[$key] = !empty($row[$key]) ? (int) $row[$key] : 0;
        }
        $row['brand_id'] = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
        $row['override_required'] = !empty($row['override_required']);
        $row['action_type'] = (string) ($row['action_type'] ?? '');
        $row['action_type_label'] = $this->recommendationTypeLabel($row['action_type']);
        $row['decision_status_label'] = $this->labelText($row['decision_status'] ?? 'approved');
        $row['execution_status_label'] = $this->outcomeExecutionStatusLabel((string) ($row['execution_status'] ?? 'pending'));
        $row['recommended_payload'] = $this->decodeJsonArray($row['recommended_payload_json'] ?? null);
        $row['approved_payload'] = $this->decodeJsonArray($row['approved_payload_json'] ?? null);
        $row['execution_payload'] = $this->decodeJsonArray($row['execution_payload_json'] ?? null);
        $row['before_snapshot'] = $this->decodeJsonArray($row['before_snapshot_json'] ?? null);
        $row['after_snapshot'] = $this->decodeJsonArray($row['after_snapshot_json'] ?? null);
        $row['effective_date_label'] = !empty($row['effective_date']) ? date('M d, Y', strtotime((string) $row['effective_date'])) : 'Not set';
        $row['prepared_at_label'] = !empty($row['prepared_at']) ? date('M d, Y h:i A', strtotime((string) $row['prepared_at'])) : 'Not prepared';
        $row['applied_at_label'] = !empty($row['applied_at']) ? date('M d, Y h:i A', strtotime((string) $row['applied_at'])) : 'Not applied';
        $row['handler_mode'] = in_array($row['action_type'], array('salary_increment','promotion'), true) ? 'system_apply' : 'record_only';
        $row['can_prepare'] = $this->canPrepareOutcomeActionsFromContext($viewerContext)
            && in_array((string) ($row['execution_status'] ?? ''), array('pending','preparing','ready','scheduled','failed','blocked'), true);
        $row['can_apply'] = false;
        if ($row['action_type'] === 'salary_increment') {
            $row['can_apply'] = $this->canApplySalaryOutcomeFromContext($viewerContext);
        } elseif ($row['action_type'] === 'promotion') {
            $row['can_apply'] = $this->canApplyJobOutcomeFromContext($viewerContext);
        }
        $row['is_due'] = !empty($row['effective_date']) && (string) $row['effective_date'] <= date('Y-m-d');
        $row['can_apply_now'] = $row['can_apply'] && $row['is_due'] && in_array((string) ($row['execution_status'] ?? ''), array('ready','scheduled','failed','blocked'), true);
        $row['can_record'] = $this->canPrepareOutcomeActionsFromContext($viewerContext) && $row['handler_mode'] === 'record_only';
        $row['can_override'] = $this->canOverrideOutcomeDecisionFromContext($viewerContext);
        return $row;
    }

    protected function currentSalarySnapshot($brandId, int $employeeUserId, ?string $asOfDate = null): array
    {
        $table = 'hrms_employee_salary_structures';
        if (!$this->hasTable($table) || $employeeUserId <= 0) { return array(); }
        $date = $asOfDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $asOfDate) ? $asOfDate : date('Y-m-d');
        $row = $this->fetchOne(
            "SELECT * FROM {$table}
             WHERE brand_id = ? AND user_id = ? AND status = 'active' AND effective_from <= ?
               AND (effective_to IS NULL OR effective_to >= ?)
             ORDER BY effective_from DESC, id DESC LIMIT 1",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $employeeUserId, $date, $date)
        );
        if (empty($row)) { return array(); }
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['user_id'] = (int) ($row['user_id'] ?? 0);
        $row['brand_id'] = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
        foreach (array('monthly_gross','monthly_ctc','basic_amount','hra_amount','allowance_amount','other_earnings_amount') as $key) { $row[$key] = (float) ($row[$key] ?? 0); }
        $row['effective_from_label'] = !empty($row['effective_from']) ? date('M d, Y', strtotime((string) $row['effective_from'])) : 'Not set';
        return $row;
    }

    protected function currentJobSnapshot($brandId, int $employeeUserId, ?string $asOfDate = null): array
    {
        $date = $asOfDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $asOfDate) ? $asOfDate : date('Y-m-d');
        if ($this->hasTable($this->tables['job_assignments'])) {
            $j = $this->tables['job_assignments'];
            $d = $this->tables['departments'];
            $g = $this->tables['designations'];
            $u = $this->tables['users'];
            $row = $this->fetchOne(
                "SELECT j.*, d.department_name, g.designation_name, m.display_name AS reports_to_name
                 FROM {$j} j
                 LEFT JOIN {$d} d ON d.id = j.department_id AND d.brand_id = j.brand_id
                 LEFT JOIN {$g} g ON g.id = j.designation_id AND g.brand_id = j.brand_id
                 LEFT JOIN {$u} m ON m.id = j.reports_to_user_id AND m.brand_id = j.brand_id
                 WHERE j.brand_id = ? AND j.user_id = ? AND j.status = 'active' AND j.effective_from <= ?
                   AND (j.effective_to IS NULL OR j.effective_to >= ?)
                 ORDER BY j.effective_from DESC, j.id DESC LIMIT 1",
                array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $employeeUserId, $date, $date)
            );
            if (!empty($row)) { return $row; }
        }
        return $this->fetchOne(
            "SELECT u.id AS user_id, u.branch_id, u.department_id, u.designation_id,
                    d.department_name, g.designation_name, g.level_name AS job_level, g.pay_grade
             FROM {$this->tables['users']} u
             LEFT JOIN {$this->tables['departments']} d ON d.id = u.department_id AND d.brand_id = u.brand_id
             LEFT JOIN {$this->tables['designations']} g ON g.id = u.designation_id AND g.brand_id = u.brand_id
             WHERE u.brand_id = ? AND u.id = ? LIMIT 1",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $employeeUserId)
        ) ?: array();
    }

    protected function outcomeCycleOptions($brandId): array
    {
        if (!$this->hasTable($this->tables['cycles'])) { return array(); }
        $rows = $this->fetchAll("SELECT id, cycle_name, cycle_code, status FROM {$this->tables['cycles']} WHERE brand_id = ? ORDER BY review_period_end DESC, id DESC LIMIT 100", array(\App\Services\HRMS\FactorOrganizationKey::id($brandId)));
        foreach ($rows as $idx => $row) {
            $rows[$idx]['id'] = (int) ($row['id'] ?? 0);
            $rows[$idx]['label'] = trim((string) ($row['cycle_name'] ?? 'Cycle')) . (!empty($row['cycle_code']) ? ' · ' . (string) $row['cycle_code'] : '');
        }
        return $rows;
    }

    protected function outcomeDesignationOptions($brandId): array
    {
        if (!$this->hasTable($this->tables['designations'])) { return array(); }
        return $this->fetchAll("SELECT id, department_id, designation_name, designation_code, level_name, pay_grade FROM {$this->tables['designations']} WHERE brand_id = ? AND status = 'active' ORDER BY designation_name ASC", array(\App\Services\HRMS\FactorOrganizationKey::id($brandId)));
    }

    protected function outcomeDepartmentOptions($brandId): array
    {
        if (!$this->hasTable($this->tables['departments'])) { return array(); }
        return $this->fetchAll("SELECT id, branch_id, department_name, department_code, manager_user_id FROM {$this->tables['departments']} WHERE brand_id = ? AND status = 'active' ORDER BY department_name ASC", array(\App\Services\HRMS\FactorOrganizationKey::id($brandId)));
    }


    protected function outcomePeopleOptions($brandId): array
    {
        if (!$this->hasTable($this->tables['users'])) { return array(); }
        return $this->fetchAll(
            "SELECT id, display_name, employee_code, department_id, designation_id FROM {$this->tables['users']} WHERE brand_id = ? AND status = 'active' ORDER BY display_name ASC LIMIT 1000",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId))
        );
    }

    protected function summariseOutcomePackages(array $rows): array
    {
        $summary = $this->emptyOutcomeSummary();
        foreach ($rows as $row) {
            $summary['total']++;
            $status = (string) ($row['package_status'] ?? 'pending_hr');
            if (in_array($status, array('pending_hr','in_preparation'), true)) { $summary['pending_hr']++; }
            if ($status === 'ready') { $summary['ready']++; }
            if ($status === 'scheduled') { $summary['scheduled']++; }
            if ($status === 'applied') { $summary['applied']++; }
            if (in_array($status, array('blocked','partially_applied'), true) || !empty($row['failed_count'])) { $summary['exceptions']++; }
        }
        return $summary;
    }

    protected function emptyOutcomeSummary(): array
    {
        return array('total' => 0, 'pending_hr' => 0, 'ready' => 0, 'scheduled' => 0, 'applied' => 0, 'exceptions' => 0);
    }

    protected function outcomePackageStatusLabel(string $status): string
    {
        $map = array('pending_hr'=>'Pending HR Action','in_preparation'=>'HR Preparation','ready'=>'Ready to Apply','scheduled'=>'Scheduled','partially_applied'=>'Partially Applied','applied'=>'Applied','blocked'=>'Exception','cancelled'=>'Cancelled');
        return $map[$status] ?? $this->labelText($status);
    }

    protected function outcomeExecutionStatusLabel(string $status): string
    {
        $map = array('pending'=>'Pending Preparation','preparing'=>'Preparing','ready'=>'Ready to Apply','scheduled'=>'Scheduled','applied'=>'Applied','failed'=>'Failed','cancelled'=>'Cancelled','blocked'=>'Blocked');
        return $map[$status] ?? $this->labelText($status);
    }

    protected function outcomeSchemaStatus(): array
    {
        $missing = array();
        foreach (array('outcome_packages','outcome_items','outcome_events','job_assignments') as $key) {
            if (empty($this->tables[$key]) || !$this->hasTable($this->tables[$key])) { $missing[] = $this->tables[$key] ?? $key; }
        }
        return array('schema_ready' => empty($missing), 'missing_tables' => $missing);
    }

    protected function canViewOutcomeActionsFromContext(array $context): bool
    {
        return $this->canPrepareOutcomeActionsFromContext($context)
            || $this->hasPermissionInContext($context, array('*','appraisals.results.view_all','appraisals.results.view','appraisals.approvals.view'));
    }

    protected function canPrepareOutcomeActionsFromContext(array $context): bool
    {
        if ($this->hasAppraisalWorkflowAdminRoleFromContext($context)) { return true; }
        return $this->hasPermissionInContext($context, array('*','appraisals.manage','appraisals.results.manage','appraisals.calibration.manage','appraisals.outcomes.manage'));
    }

    protected function canManageOutcomeActionsFromContext(array $context): bool
    {
        return $this->canPrepareOutcomeActionsFromContext($context);
    }

    protected function canApplySalaryOutcomeFromContext(array $context): bool
    {
        if ($this->hasAppraisalWorkflowAdminRoleFromContext($context)) { return true; }
        return $this->hasPermissionInContext($context, array('*','appraisals.manage','appraisals.outcomes.apply_salary','hrms.payroll.manage','hrms.payroll.salary.manage','payroll.manage','payroll.salary_structure.manage'));
    }

    protected function canApplyJobOutcomeFromContext(array $context): bool
    {
        if ($this->hasAppraisalWorkflowAdminRoleFromContext($context)) { return true; }
        return $this->hasPermissionInContext($context, array('*','appraisals.manage','appraisals.outcomes.apply_job','users.manage','employees.manage'));
    }

    protected function canOverrideOutcomeDecisionFromContext(array $context): bool
    {
        if ($this->hasAppraisalWorkflowAdminRoleFromContext($context)) { return true; }
        return $this->hasPermissionInContext($context, array('*','appraisals.manage','appraisals.outcomes.override'));
    }
}
