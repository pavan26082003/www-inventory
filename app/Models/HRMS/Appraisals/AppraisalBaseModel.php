<?php

namespace App\Models\HRMS\Appraisals;

use App\Models\HRMS\HRMSBaseModel;
use Throwable;

/**
 * Shared Appraisals infrastructure and cross-domain read bridges.
 *
 * Final Phase 7 cleanup: domain models inherit this class instead of the legacy
 * HRMSAppraisalsModel monolith. Keep this class focused on shared DB/transaction,
 * workflow guards, audit, common review/result helpers, notification helpers, and
 * compatibility-safe cross-domain read bridges used by multiple appraisal domains.
 * PHP 7.4 compatible.
 */
class AppraisalBaseModel extends HRMSBaseModel
{

    protected $tables = [
            'users'                 => 'hrms_users',
            'departments'           => 'hrms_departments',
            'designations'          => 'hrms_designations',
            'monthly_attendance'    => 'hrms_monthly_attendance_summaries',
            'daily_attendance'      => 'hrms_daily_attendance',
            'corrections'           => 'hrms_attendance_corrections',
            'manual_items'          => 'hrms_manual_attendance_items',
            'leave_balances'        => 'hrms_leave_balances',
            'leave_transactions'    => 'hrms_leave_transactions',
            'snapshots'             => 'hrms_appraisal_leaderboard_snapshots',
            'work_snapshots'        => 'hrms_work_progress_snapshots',
            'settings'              => 'hrms_appraisal_leaderboard_settings',
            'workflow_settings'     => 'hrms_appraisal_settings',
            'workflow_audit_logs'   => 'hrms_appraisal_audit_logs',
            'templates'             => 'hrms_appraisal_templates',
            'questions'             => 'hrms_appraisal_questions',
            'template_questions'    => 'hrms_appraisal_template_questions',
            'cycles'                => 'hrms_appraisal_cycles',
            'assignments'           => 'hrms_appraisal_assignments',
            'reviews'               => 'hrms_appraisal_reviews',
            'review_answers'        => 'hrms_appraisal_review_answers',
            'calibrations'          => 'hrms_appraisal_calibrations',
            'calibration_adjustments' => 'hrms_appraisal_calibration_adjustments',
            'final_results'         => 'hrms_appraisal_final_results',
            'question_bank'         => 'hrms_appraisal_question_bank',
            'template_sections'     => 'hrms_appraisal_template_sections',
            'kra_library'           => 'hrms_appraisal_kra_library',
            'evidence_files'        => 'hrms_appraisal_evidence_files',
            'reviewer_overrides'    => 'hrms_appraisal_reviewer_overrides',
            'approval_steps'       => 'hrms_appraisal_approval_steps',
            'recommendations'      => 'hrms_appraisal_recommendations',
            'letters'              => 'hrms_appraisal_letters',
            'acknowledgements'     => 'hrms_appraisal_acknowledgements',
            'action_requests'      => 'hrms_appraisal_action_requests',
            'outcome_packages'     => 'hrms_appraisal_outcome_packages',
            'outcome_items'        => 'hrms_appraisal_outcome_items',
            'outcome_events'       => 'hrms_appraisal_outcome_events',
            'job_assignments'      => 'hrms_employee_job_assignments',
            'notifications'        => 'hrms_appraisal_notifications',
            'rating_scales'        => 'hrms_appraisal_rating_scales',
            'weight_profiles'      => 'hrms_appraisal_weight_profiles',
        ];

    private $tableExistsCache = [];

    /**
     * Branch names come from the Factor service on the default connection.
     * HRMS queries must not join the Factor schema directly.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    protected function attachFactorBranchNames(array $rows)
    {
        if (!$rows) {
            return $rows;
        }
        $ids = array();
        foreach ($rows as $row) {
            if (!empty($row['branch_id'])) {
                $ids[] = $row['branch_id'];
            }
        }
        $names = (new \App\Services\HRMS\Authorization\FactorApiV1Client())->branchNamesByIds($ids);
        foreach ($rows as $index => $row) {
            $id = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
            $name = ($id !== '' && isset($names[$id])) ? trim((string) $names[$id]) : '';
            $rows[$index]['branch_name'] = $name !== '' ? $name : 'Main Branch';
        }
        return $rows;
    }

    /** @var \App\Models\HRMS\Appraisals\AppraisalDashboardModel|null */
    private $appraisalDashboardDomainModel;
    /** @var \App\Models\HRMS\Appraisals\AppraisalConfigurationModel|null */
    private $appraisalConfigurationDomainModel;
    /** @var \App\Models\HRMS\Appraisals\AppraisalTemplateModel|null */
    private $appraisalTemplateDomainModel;


protected function appraisalDashboardDomainModel(): \App\Models\HRMS\Appraisals\AppraisalDashboardModel
{
    if ($this instanceof \App\Models\HRMS\Appraisals\AppraisalDashboardModel) { return $this; }
    if (!$this->appraisalDashboardDomainModel) { $this->appraisalDashboardDomainModel = new \App\Models\HRMS\Appraisals\AppraisalDashboardModel(); }
    return $this->appraisalDashboardDomainModel;
}

public function getLatestAvailableMonth($brandId): string
{ return $this->appraisalDashboardDomainModel()->getLatestAvailableMonth($brandId); }

public function getLookups($brandId)
{ return $this->appraisalDashboardDomainModel()->getLookups($brandId); }

protected function appraisalConfigurationDomainModel(): \App\Models\HRMS\Appraisals\AppraisalConfigurationModel
    {
        if (!$this->appraisalConfigurationDomainModel) {
            $this->appraisalConfigurationDomainModel = new \App\Models\HRMS\Appraisals\AppraisalConfigurationModel();
        }
        return $this->appraisalConfigurationDomainModel;
    }

public function getAppraisalConfigurationCatalog($brandId): array
    {
        return $this->appraisalConfigurationDomainModel()->getAppraisalConfigurationCatalog($brandId);
    }

public function getSettingsPageData($brandId, array $viewerContext = array()): array
    {
        return $this->appraisalConfigurationDomainModel()->getSettingsPageData($brandId, $viewerContext);
    }

public function getWorkflowSettings($brandId): array
    {
        return $this->appraisalConfigurationDomainModel()->getWorkflowSettings($brandId);
    }

protected function appraisalTemplateDomainModel(): \App\Models\HRMS\Appraisals\AppraisalTemplateModel
    {
        if (!$this->appraisalTemplateDomainModel) {
            $this->appraisalTemplateDomainModel = new \App\Models\HRMS\Appraisals\AppraisalTemplateModel();
        }
        return $this->appraisalTemplateDomainModel;
    }

public function getTemplatePageData($brandId, array $filters = array(), array $viewerContext = array()): array
    {
        return $this->appraisalTemplateDomainModel()->getTemplatePageData($brandId, $filters, $viewerContext);
    }

public function getTemplateDetail($brandId, int $templateId): ?array
    {
        return $this->appraisalTemplateDomainModel()->getTemplateDetail($brandId, $templateId);
    }

protected function runInAppraisalTransaction(callable $callback)
    {
        $started = $this->beginAppraisalTransaction();
        try {
            $result = $callback();
            if ($started) {
                $this->commitAppraisalTransaction();
            }
            return $result;
        } catch (\Throwable $e) {
            if ($started) {
                $this->rollbackAppraisalTransaction();
            }
            throw $e;
        }
    }

protected function beginAppraisalTransaction(): bool
    {
        if (!isset($this->db)) {
            return false;
        }
        if (method_exists($this->db, 'transStart')) {
            $this->db->transStart();
            return true;
        }
        if (method_exists($this->db, 'begin_transaction')) {
            $this->db->begin_transaction();
            return true;
        }
        if (method_exists($this->db, 'beginTransaction')) {
            $this->db->beginTransaction();
            return true;
        }
        return false;
    }

protected function commitAppraisalTransaction(): void
    {
        if (!isset($this->db)) {
            return;
        }
        if (method_exists($this->db, 'transComplete')) {
            $this->db->transComplete();
            if (method_exists($this->db, 'transStatus') && !$this->db->transStatus()) {
                throw new \RuntimeException('Appraisal transaction failed to commit.');
            }
            return;
        }
        if (method_exists($this->db, 'commit')) {
            $this->db->commit();
        }
    }

protected function rollbackAppraisalTransaction(): void
    {
        if (!isset($this->db)) {
            return;
        }
        if (method_exists($this->db, 'transRollback')) {
            $this->db->transRollback();
            return;
        }
        if (method_exists($this->db, 'rollback')) {
            $this->db->rollback();
        }
    }

protected function appraisalStatusTransitionMap(): array
    {
        return array(
            'cycle' => array(
                // NEW writes use lifecycle only: draft → published → results_published → closed/cancelled/archived.
                // Legacy operational values remain readable from-states (historical rows) and count as active/published.
                'draft' => array('draft', 'published', 'cancelled'),
                'published' => array('published', 'results_published', 'closed', 'cancelled', 'archived', 'self_review_open', 'manager_review_open', 'calibration', 'finalized'),
                'self_review_open' => array('self_review_open', 'published', 'manager_review_open', 'calibration', 'finalized', 'results_published', 'closed', 'cancelled', 'archived'),
                'manager_review_open' => array('manager_review_open', 'published', 'calibration', 'finalized', 'results_published', 'closed', 'cancelled', 'archived'),
                'calibration' => array('calibration', 'published', 'finalized', 'results_published', 'closed', 'cancelled', 'archived'),
                'finalized' => array('finalized', 'published', 'results_published', 'closed', 'cancelled', 'archived'),
                'results_published' => array('results_published', 'closed', 'archived'),
                'closed' => array('closed', 'archived', 'published'),
                'cancelled' => array('cancelled', 'archived'),
                'archived' => array('archived'),
            ),
            'assignment' => array(
                'not_started' => array('not_started', 'self_draft', 'self_submitted', 'cancelled'),
                'self_draft' => array('self_draft', 'self_submitted', 'not_started', 'cancelled'),
                'self_submitted' => array('self_submitted', 'manager_draft', 'sent_back_to_employee', 'cancelled'),
                'sent_back_to_employee' => array('sent_back_to_employee', 'self_draft', 'self_submitted', 'cancelled'),
                'manager_draft' => array('manager_draft', 'manager_submitted', 'sent_back_to_employee', 'cancelled'),
                'manager_submitted' => array('manager_submitted', 'hr_calibration', 'sent_back_to_employee', 'manager_draft', 'cancelled'),
                'hr_calibration' => array('hr_calibration', 'finalized', 'manager_submitted', 'manager_draft', 'cancelled'),
                'finalized' => array('finalized', 'published', 'hr_calibration', 'manager_draft', 'cancelled'),
                'published' => array('published', 'manager_draft', 'self_draft'),
                'cancelled' => array('cancelled'),
                'archived' => array('archived'),
            ),
            'review' => array(
                'not_started' => array('not_started', 'draft', 'submitted', 'superseded'),
                'draft' => array('draft', 'submitted', 'sent_back', 'superseded'),
                'submitted' => array('submitted', 'sent_back', 'draft', 'superseded'),
                'sent_back' => array('sent_back', 'draft', 'submitted', 'superseded'),
                'superseded' => array('superseded'),
            ),
            'calibration' => array(
                'pending' => array('pending', 'calibrated', 'finalized', 'superseded'),
                'calibrated' => array('calibrated', 'finalized', 'pending', 'superseded'),
                'finalized' => array('finalized', 'superseded'),
                'superseded' => array('superseded'),
            ),
            'approval_step' => array(
                'pending' => array('pending', 'approved', 'rejected', 'sent_back', 'skipped', 'cancelled'),
                'approved' => array('approved'),
                'rejected' => array('rejected'),
                'sent_back' => array('sent_back'),
                'skipped' => array('skipped'),
                'cancelled' => array('cancelled'),
                'not_ready' => array('not_ready', 'pending'),
            ),
            // Final-result "archived" is not a supported lifecycle state (cycle/document retention owns archive).
            'final_result' => array(
                'draft' => array('draft', 'finalized', 'superseded'),
                'finalized' => array('finalized', 'published', 'superseded'),
                'published' => array('published', 'locked', 'superseded'),
                'locked' => array('locked', 'superseded'),
                'superseded' => array('superseded'),
            ),
            'letter' => array(
                'draft' => array('draft', 'generated', 'cancelled'),
                'generated' => array('generated', 'superseded', 'registered', 'signed', 'cancelled'),
                'registered' => array('registered', 'superseded', 'signed', 'cancelled'),
                'signed' => array('signed', 'superseded', 'cancelled'),
                'superseded' => array('superseded'),
                'cancelled' => array('cancelled'),
            ),
            'acknowledgement' => array(
                'pending' => array('pending', 'acknowledged', 'disputed', 'superseded'),
                'acknowledged' => array('acknowledged', 'superseded'),
                'disputed' => array('disputed', 'acknowledged', 'superseded'),
                'superseded' => array('superseded'),
            ),
            'action_request' => array(
                'pending' => array('pending', 'in_progress', 'cancelled'),
                'queued' => array('queued', 'pending', 'in_progress', 'cancelled'),
                'in_progress' => array('in_progress', 'completed', 'failed', 'cancelled'),
                'processing' => array('processing', 'in_progress', 'completed', 'failed', 'cancelled'),
                'completed' => array('completed'),
                'failed' => array('failed', 'pending', 'in_progress', 'cancelled'),
                'cancelled' => array('cancelled'),
            ),
        );
    }

    /**
     * Cycle statuses treated as live/active lifecycle for Dashboard counts.
     * Includes legacy operational values still present on historical rows.
     * @return string[]
     */
    protected function cycleLifecycleActiveStatuses(): array
    {
        return array('published', 'self_review_open', 'manager_review_open', 'calibration', 'finalized');
    }

    /**
     * Canonical lifecycle status for display/reporting.
     * Legacy operational cycle values map to active "published".
     */
    protected function normalizeCycleLifecycleStatus(string $status): string
    {
        $status = strtolower(trim($status));
        if (in_array($status, array('self_review_open', 'manager_review_open', 'calibration', 'finalized'), true)) {
            return 'published';
        }
        return $status !== '' ? $status : 'draft';
    }

    protected function cycleLifecycleStatusLabel(string $status): string
    {
        $raw = strtolower(trim($status));
        $canonical = $this->normalizeCycleLifecycleStatus($raw);
        $labels = array(
            'draft' => 'Draft',
            'published' => 'Published / Active',
            'results_published' => 'Results published',
            'closed' => 'Closed',
            'cancelled' => 'Cancelled',
            'archived' => 'Archived',
        );
        $label = isset($labels[$canonical]) ? $labels[$canonical] : ucwords(str_replace('_', ' ', $canonical));
        if ($raw !== $canonical && $raw !== '') {
            $label .= ' (legacy: ' . ucwords(str_replace('_', ' ', $raw)) . ')';
        }
        return $label;
    }

    protected function isCycleLifecycleActive(string $status): bool
    {
        return in_array(strtolower(trim($status)), $this->cycleLifecycleActiveStatuses(), true);
    }

    protected function cycleLifecycleActiveSqlList(): string
    {
        $parts = array();
        foreach ($this->cycleLifecycleActiveStatuses() as $status) {
            $parts[] = "'" . str_replace("'", "''", $status) . "'";
        }
        return implode(',', $parts);
    }

protected function assertAppraisalStatusTransition(string $entity, string $from, string $to, bool $allowSame = true): void
    {
        $from = strtolower(trim($from));
        $to = strtolower(trim($to));
        if ($from === '') {
            $from = 'draft';
        }
        if ($to === '') {
            throw new \RuntimeException('Target status is required.');
        }
        if ($allowSame && $from === $to) {
            return;
        }
        $map = $this->appraisalStatusTransitionMap();
        if (!isset($map[$entity])) {
            throw new \RuntimeException('Unknown appraisal status entity: ' . $entity);
        }
        $allowed = isset($map[$entity][$from]) ? $map[$entity][$from] : array();
        if (!in_array($to, $allowed, true)) {
            throw new \RuntimeException(
                'Invalid ' . $entity . ' status transition from "' . $from . '" to "' . $to . '".'
            );
        }
    }

protected function assertAppraisalDateWindow(array $cycle, string $window, bool $isSubmit, array $viewerContext = array()): void
    {
        $window = $window === 'manager' ? 'manager' : 'self';
        $rules = $this->appraisalDeadlineRulesFromCycleBrand(\App\Services\HRMS\FactorOrganizationKey::id($cycle['brand_id'] ?? ''));
        $today = strtotime(date('Y-m-d'));
        $startKey = $window === 'self' ? 'self_review_start' : 'manager_review_start';
        $dueKey = $window === 'self' ? 'self_review_due' : 'manager_review_due';
        $start = trim((string) ($cycle[$startKey] ?? ''));
        $due = trim((string) ($cycle[$dueKey] ?? ''));

        if ($start !== '' && strtotime($start) !== false && $today < strtotime($start)) {
            if (!$this->canBypassAppraisalDeadline($viewerContext, $rules)) {
                throw new \RuntimeException(
                    ($window === 'self' ? 'Self-review' : 'Manager review') . ' is not open yet. Opens on ' . date('M d, Y', strtotime($start)) . '.'
                );
            }
        }

        if ($due === '' || strtotime($due) === false) {
            return;
        }

        $dueTs = strtotime($due);
        $grace = max(0, (int) ($rules['grace_days'] ?? 0));
        $graceEnd = strtotime('+' . $grace . ' days', $dueTs);
        $hard = !empty($rules['hard_deadline']);

        if ($today <= $dueTs) {
            return;
        }

        // Within grace days after due: still allowed (soft window).
        if ($today <= $graceEnd) {
            return;
        }

        // Past grace (or past due when grace_days = 0).
        if ($this->canBypassAppraisalDeadline($viewerContext, $rules)) {
            return;
        }
        // Soft deadline: still allow draft saves after grace; hard deadline blocks both save and submit.
        if (!$isSubmit && !$hard && !empty($rules['soft_deadline'])) {
            return;
        }
        throw new \RuntimeException(
            ($window === 'self' ? 'Self-review' : 'Manager review') . ' window is closed'
            . ($due !== '' ? ' (due ' . date('M d, Y', $dueTs) . ')' : '')
            . '. Ask HR to reopen with a reason if changes are required.'
        );
    }

protected function canBypassAppraisalDeadline(array $viewerContext, array $rules): bool
    {
        if (empty($rules['allow_hr_override'])) {
            return false;
        }
        $permissions = is_array($viewerContext['permissions'] ?? null) ? $viewerContext['permissions'] : array();
        return in_array('*', $permissions, true)
            || in_array('appraisals.manage', $permissions, true)
            || in_array('appraisals.cycles.manage', $permissions, true)
            || in_array('appraisals.calibration.manage', $permissions, true);
    }

protected function appraisalDeadlineRulesFromCycleBrand($brandId): array
    {
        $defaults = array(
            'hard_deadline' => 0,
            'soft_deadline' => 1,
            'soft_deadline_only' => 0,
            'grace_days' => 3,
            'allow_hr_override' => 1,
            'reopen_requires_reason' => 1,
        );
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !method_exists($this, 'getWorkflowSettings')) {
            return $defaults;
        }
        try {
            $settings = $this->getWorkflowSettings($brandId);
            $rules = is_array($settings['reminder_rules'] ?? null) ? $settings['reminder_rules'] : array();
            return array(
                'hard_deadline' => !empty($rules['hard_deadline']) ? 1 : 0,
                'soft_deadline' => array_key_exists('soft_deadline', $rules) ? (!empty($rules['soft_deadline']) ? 1 : 0) : 1,
                'soft_deadline_only' => !empty($rules['soft_deadline_only']) ? 1 : 0,
                'grace_days' => max(0, (int) ($rules['grace_days'] ?? 3)),
                'allow_hr_override' => array_key_exists('allow_hr_override', $rules) ? (!empty($rules['allow_hr_override']) ? 1 : 0) : 1,
                'reopen_requires_reason' => array_key_exists('reopen_requires_reason', $rules) ? (!empty($rules['reopen_requires_reason']) ? 1 : 0) : 1,
            );
        } catch (\Throwable $e) {
            return $defaults;
        }
    }

protected function extractVersionedWeights(array $configuration): array
    {
        $source = is_array($configuration['weights'] ?? null) ? $configuration['weights'] : $configuration;
        $allowed = array(
            'self_review','manager_review','kra_target','competency','attendance','behavior','hr_calibration',
            'quality','team_performance','leadership','process_control','people_development'
        );
        $weights = array();
        foreach ($allowed as $key) {
            if (array_key_exists($key, $source) && is_numeric($source[$key])) {
                $weights[$key] = round(max(0.0, (float) $source[$key]), 2);
            }
        }
        return $weights;
    }

protected function dbInsertRow($table, array $data): int
    {
        $table = $this->safeTableName($table);
        if (empty($data)) {
            throw new \RuntimeException('No data supplied for insert.');
        }

        if (isset($this->db) && method_exists($this->db, 'table')) {
            $this->db->table($table)->insert($data);
            if (method_exists($this->db, 'insertID')) {
                return (int) $this->db->insertID();
            }
            return 0;
        }

        $columns = array_keys($data);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', array_map(array($this, 'safeColumnName'), $columns)) . '`) VALUES (' . $placeholders . ')';
        $params = array_values($data);
        $stmt = $this->mysqliExecute($sql, $params);
        $insertId = isset($this->db->insert_id) ? (int) $this->db->insert_id : 0;
        if ($stmt && method_exists($stmt, 'close')) {
            $stmt->close();
        }
        return $insertId;
    }

protected function dbUpdateRow($table, array $data, array $where): int
    {
        $table = $this->safeTableName($table);
        if (empty($data) || empty($where)) {
            throw new \RuntimeException('Invalid update request.');
        }

        if (isset($this->db) && method_exists($this->db, 'table')) {
            $builder = $this->db->table($table);
            foreach ($where as $key => $value) {
                $builder->where($key, $value);
            }
            $builder->update($data);
            return method_exists($this->db, 'affectedRows') ? (int) $this->db->affectedRows() : 0;
        }

        $sets = array();
        foreach (array_keys($data) as $column) {
            $sets[] = '`' . $this->safeColumnName($column) . '` = ?';
        }
        $clauses = array();
        foreach (array_keys($where) as $column) {
            $clauses[] = '`' . $this->safeColumnName($column) . '` = ?';
        }

        $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $sets) . ' WHERE ' . implode(' AND ', $clauses);
        $params = array_merge(array_values($data), array_values($where));
        $stmt = $this->mysqliExecute($sql, $params);
        $affected = $stmt ? (int) $stmt->affected_rows : 0;
        if ($stmt && method_exists($stmt, 'close')) {
            $stmt->close();
        }
        return $affected;
    }

protected function dbDeleteRow($table, array $where): int
    {
        $table = $this->safeTableName($table);
        if (empty($where)) {
            throw new \RuntimeException('Invalid delete request.');
        }

        if (isset($this->db) && method_exists($this->db, 'table')) {
            $builder = $this->db->table($table);
            foreach ($where as $key => $value) {
                $builder->where($key, $value);
            }
            $builder->delete();
            return method_exists($this->db, 'affectedRows') ? (int) $this->db->affectedRows() : 0;
        }

        $clauses = array();
        foreach (array_keys($where) as $column) {
            $clauses[] = '`' . $this->safeColumnName($column) . '` = ?';
        }
        $sql = 'DELETE FROM `' . $table . '` WHERE ' . implode(' AND ', $clauses);
        $stmt = $this->mysqliExecute($sql, array_values($where));
        $affected = $stmt ? (int) $stmt->affected_rows : 0;
        if ($stmt && method_exists($stmt, 'close')) {
            $stmt->close();
        }
        return $affected;
    }

protected function executeAffectedStatement(string $sql, array $params = []): int
    {
        $stmt = $this->mysqliExecute($sql, $params);
        $affected = $stmt ? (int) $stmt->affected_rows : 0;
        if ($stmt && method_exists($stmt, 'close')) {
            $stmt->close();
        }
        return $affected;
    }

private function mysqliExecute($sql, array $params)
    {
        if (!isset($this->db) || !method_exists($this->db, 'prepare')) {
            throw new \RuntimeException('Database connection does not support prepared statements.');
        }

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            $message = isset($this->db->error) ? (string) $this->db->error : 'Unable to prepare SQL statement.';
            throw new \RuntimeException($message);
        }

        if (!empty($params)) {
            $types = '';
            foreach ($params as $value) {
                if (is_int($value)) {
                    $types .= 'i';
                } elseif (is_float($value)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
            $bind = array($types);
            foreach ($params as $index => $value) {
                $params[$index] = $value;
                $bind[] = &$params[$index];
            }
            call_user_func_array(array($stmt, 'bind_param'), $bind);
        }

        if (!$stmt->execute()) {
            $message = method_exists($stmt, 'error') ? (string) $stmt->error : 'Unable to execute SQL statement.';
            $stmt->close();
            throw new \RuntimeException($message);
        }

        return $stmt;
    }

private function safeTableName($name): string
    {
        $name = (string) $name;
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new \RuntimeException('Invalid table name.');
        }
        return $name;
    }

private function safeColumnName($name): string
    {
        $name = (string) $name;
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new \RuntimeException('Invalid column name.');
        }
        return $name;
    }

protected function hasTable($table)
    {
        $table = (string) $table;
        if (array_key_exists($table, $this->tableExistsCache)) {
            return $this->tableExistsCache[$table];
        }

        try {
            if (isset($this->db) && method_exists($this->db, 'tableExists')) {
                $this->tableExistsCache[$table] = (bool) $this->db->tableExists($table);
                return $this->tableExistsCache[$table];
            }
        } catch (Throwable $e) {
            // fallback below
        }

        try {
            $row = $this->fetchOne(
                "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1",
                [$table]
            );
            $this->tableExistsCache[$table] = !empty($row);
            return $this->tableExistsCache[$table];
        } catch (Throwable $e) {
            $this->tableExistsCache[$table] = false;
            return false;
        }
    }

protected function hasAppraisalColumn(string $table, string $column): bool
    {
        static $cache = array();
        $key = $table . '.' . $column;
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }
        try {
            $row = $this->fetchOne(
                "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1",
                array($table, $column)
            );
            $cache[$key] = !empty($row);
        } catch (Throwable $e) {
            $cache[$key] = false;
        }
        return $cache[$key];
    }

protected function defaultWorkflowSettings(): array
    {
        return array(
            'schema_ready' => true,
            'exists' => false,
            'id' => 0,
            'brand_id' => 0,
            'status' => 'active',
            'updated_at' => '',
            'rating_scale' => array(
                'type' => 'rating_5',
                'min' => 1,
                'max' => 5,
                'labels' => array(
                    '1' => 'Needs Improvement',
                    '2' => 'Developing',
                    '3' => 'Meets Expectations',
                    '4' => 'Exceeds Expectations',
                    '5' => 'Outstanding',
                ),
                'anchors' => array(
                    array('value' => 1, 'label' => 'Needs Improvement', 'description' => 'Does not consistently meet role expectations and needs a clear improvement plan.', 'score_pct' => 25),
                    array('value' => 2, 'label' => 'Developing', 'description' => 'Partially meets expectations but needs manager support and closer follow-up.', 'score_pct' => 50),
                    array('value' => 3, 'label' => 'Meets Expectations', 'description' => 'Reliably meets expectations for the role and review period.', 'score_pct' => 70),
                    array('value' => 4, 'label' => 'Exceeds Expectations', 'description' => 'Often exceeds role expectations with clear positive impact.', 'score_pct' => 85),
                    array('value' => 5, 'label' => 'Outstanding', 'description' => 'Consistently delivers exceptional measurable impact beyond expectations.', 'score_pct' => 100),
                ),
            ),
            'weightage' => array(
                'self_review' => 15,
                'manager_review' => 40,
                'kra_target' => 25,
                'attendance' => 10,
                'behavior' => 5,
                'hr_calibration' => 5,
                'total' => 100,
                'default_profile_key' => 'general_staff',
                'section_types' => array(
                    array('key' => 'kra_goals', 'label' => 'KRA / Goals', 'active' => 1, 'default_weight' => 35, 'scoring_mode' => 'target_vs_actual'),
                    array('key' => 'competency', 'label' => 'Competency', 'active' => 1, 'default_weight' => 20, 'scoring_mode' => 'rating'),
                    array('key' => 'behavior', 'label' => 'Behavior & Discipline', 'active' => 1, 'default_weight' => 10, 'scoring_mode' => 'rating'),
                    array('key' => 'attendance', 'label' => 'Attendance Evidence', 'active' => 1, 'default_weight' => 10, 'scoring_mode' => 'system_score'),
                    array('key' => 'manager_feedback', 'label' => 'Manager Feedback', 'active' => 1, 'default_weight' => 15, 'scoring_mode' => 'rating_comment'),
                    array('key' => 'hr_calibration', 'label' => 'HR Calibration', 'active' => 1, 'default_weight' => 10, 'scoring_mode' => 'calibration'),
                ),
                'profiles' => array(
                    array(
                        'profile_key' => 'general_staff',
                        'profile_name' => 'General Staff',
                        'applies_to' => array('user_types' => array('employee'), 'employment_types' => array('full_time', 'part_time', 'intern', 'consultant'), 'employment_stages' => array('intern', 'trainee', 'probation', 'confirmed')),
                        'weights' => array('kra_target' => 30, 'manager_review' => 35, 'competency' => 15, 'attendance' => 10, 'hr_calibration' => 10),
                    ),
                    array(
                        'profile_key' => 'production_staff',
                        'profile_name' => 'Production / Field Staff',
                        'applies_to' => array('user_types' => array('employee', 'contractor'), 'employment_types' => array('full_time', 'contract'), 'employment_stages' => array('probation', 'confirmed', 'contract_active')),
                        'weights' => array('kra_target' => 40, 'quality' => 20, 'attendance' => 15, 'behavior' => 10, 'manager_review' => 15),
                    ),
                    array(
                        'profile_key' => 'managerial',
                        'profile_name' => 'Managers / Leads',
                        'applies_to' => array('user_types' => array('employee', 'brand_admin'), 'employment_types' => array('full_time'), 'employment_stages' => array('probation', 'confirmed')),
                        'weights' => array('team_performance' => 35, 'leadership' => 25, 'process_control' => 20, 'people_development' => 20),
                    ),
                ),
            ),
            'grade_mapping' => array(
                array('grade' => 'A+', 'label' => 'Outstanding', 'min_score' => 90, 'max_score' => 100),
                array('grade' => 'A', 'label' => 'Exceeds Expectations', 'min_score' => 80, 'max_score' => 89.99),
                array('grade' => 'B', 'label' => 'Meets Expectations', 'min_score' => 65, 'max_score' => 79.99),
                array('grade' => 'C', 'label' => 'Needs Improvement', 'min_score' => 50, 'max_score' => 64.99),
                array('grade' => 'PIP', 'label' => 'Performance Improvement Plan', 'min_score' => 0, 'max_score' => 49.99),
            ),
            'visibility_rules' => array(
                'employee_can_view_after_publish' => 1,
                'manager_can_view_team_results' => 1,
                'show_score_breakdown' => 1,
                'allow_employee_download' => 1,
                'pip_threshold' => 50,
                'promotion_threshold' => 85,
                'lock_after_publish' => 1,
                'appraisable_rules' => array(
                    'include_user_types' => array('brand_admin', 'employee', 'contractor'),
                    'include_employment_types' => array('full_time', 'part_time', 'contract', 'intern', 'consultant'),
                    'include_employment_stages' => array('intern', 'trainee', 'probation', 'confirmed', 'contract_active', 'notice_period'),
                    'exclude_statuses' => array('inactive', 'blocked', 'resigned'),
                    'minimum_service_days' => 30,
                    'include_brand_admins' => 1,
                    'include_contractors' => 1,
                    'exclude_joined_after_cycle_start' => 1,
                    'require_login_enabled' => 0,
                ),
                'attendance_rules' => array(
                    'enabled' => 1,
                    'exclude_when_missing' => 1,
                    'approved_leave_penalty' => 'low',
                    'late_penalty_pct' => 1.5,
                    'absence_penalty_pct' => 8,
                    'missed_punch_penalty_pct' => 2,
                    'manual_correction_penalty_pct' => 1,
                    'overtime_bonus_enabled' => 1,
                    'week_off_support_bonus_enabled' => 1,
                    'max_attendance_score' => 100,
                ),
                'reviewer_rules' => array(
                    'primary_reviewer_rule' => 'department_manager',
                    'hr_owner_rule' => 'cycle_creator',
                    'require_reviewer_before_publish' => 1,
                    'allow_manual_reviewer_override' => 1,
                    'allow_second_reviewer' => 0,
                    'block_self_review_by_manager' => 1,
                ),
                'final_score_rules' => array(
                    'final_score_source' => 'weighted_formula',
                    'require_hr_change_reason' => 1,
                    'max_hr_adjustment_pct' => 15,
                    'publish_requires_finalized' => 1,
                    'employee_acknowledgement_required' => 0,
                    'allow_result_appeal' => 0,
                ),
            ),
            'reminder_rules' => array(
                'self_review_due_days' => 7,
                'manager_review_due_days' => 7,
                'first_reminder_days_before_due' => 3,
                'overdue_escalation_days' => 2,
                'hard_deadline' => 0,
                'soft_deadline' => 1,
                'grace_days' => 3,
                'allow_hr_override' => 1,
                'reopen_requires_reason' => 1,
            ),
        );
    }

protected function cleanSettingKey($value, int $max = 80): string
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9_\-]+/', '_', $value);
        $value = trim((string) $value, '_-');
        return $this->cleanString($value, $max);
    }

protected function decodeJsonArray($json): array
    {
        if (is_array($json)) {
            return $json;
        }
        $json = trim((string) $json);
        if ($json === '') {
            return array();
        }
        $data = json_decode($json, true);
        return is_array($data) ? $data : array();
    }

protected function mergeRecursiveSettings(array $defaults, array $incoming): array
    {
        foreach ($incoming as $key => $value) {
            if (is_array($value) && isset($defaults[$key]) && is_array($defaults[$key])) {
                $defaults[$key] = $this->mergeRecursiveSettings($defaults[$key], $value);
            } else {
                $defaults[$key] = $value;
            }
        }
        return $defaults;
    }

protected function encodeJson(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

protected function cleanString($value, int $maxLength): string
    {
        $value = trim(strip_tags((string) $value));
        if ($maxLength > 0 && strlen($value) > $maxLength) {
            $value = substr($value, 0, $maxLength);
        }
        return $value;
    }

protected function decimalBetween($value, float $min, float $max): float
    {
        $value = is_numeric($value) ? (float) $value : $min;
        if ($value < $min) {
            $value = $min;
        }
        if ($value > $max) {
            $value = $max;
        }
        return round($value, 2);
    }

protected function intBetween($value, int $min, int $max): int
    {
        $value = is_numeric($value) ? (int) $value : $min;
        if ($value < $min) {
            $value = $min;
        }
        if ($value > $max) {
            $value = $max;
        }
        return $value;
    }

protected function truthyInt($value): int
    {
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }
        $value = strtolower(trim((string) $value));
        return in_array($value, array('1', 'true', 'yes', 'on'), true) ? 1 : 0;
    }

protected function writeAppraisalAudit($brandId, int $actorUserId, string $actionKey, $oldValue, $newValue, array $meta = []): void
    {
        $table = $this->tables['workflow_audit_logs'];
        if (!$this->hasTable($table)) {
            return;
        }

        try {
            $this->dbInsertRow($table, array(
                'brand_id' => $brandId,
                'actor_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'action_key' => $actionKey,
                'old_value' => $this->encodeJson(is_array($oldValue) ? $oldValue : array()),
                'new_value' => $this->encodeJson(is_array($newValue) ? $newValue : array()),
                'ip_address' => substr((string) ($meta['ip_address'] ?? ''), 0, 80),
                'user_agent' => substr((string) ($meta['user_agent'] ?? ''), 0, 255),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (Throwable $e) {
            // Settings save should not fail only because audit logging failed.
        }
    }

protected function positiveIntList($value): array
    {
        if (!is_array($value)) {
            $value = array($value);
        }
        $out = array();
        foreach ($value as $item) {
            $id = (int) $item;
            if ($id > 0) {
                $out[$id] = $id;
            }
        }
        return array_values($out);
    }

protected function cleanStringList($value, int $maxLength): array
    {
        if (!is_array($value)) {
            $value = array($value);
        }
        $out = array();
        foreach ($value as $item) {
            $item = $this->cleanString($item, $maxLength);
            if ($item !== '') {
                $out[$item] = $item;
            }
        }
        return array_values($out);
    }

protected function decodeTemplateQuestionOptions($json): array
    {
        $decoded = $this->decodeJsonArray($json ?? '');
        if (isset($decoded['choices']) || isset($decoded['meta'])) {
            $choices = is_array($decoded['choices'] ?? null) ? $decoded['choices'] : array();
            $meta = is_array($decoded['meta'] ?? null) ? $decoded['meta'] : array();
        } else {
            $choices = is_array($decoded) ? $decoded : array();
            $meta = array();
        }
        $cleanChoices = array();
        foreach ($choices as $choice) {
            if (is_array($choice)) { $choice = $choice['label'] ?? ''; }
            $choice = $this->cleanString($choice, 120);
            if ($choice !== '') { $cleanChoices[] = $choice; }
        }
        return array('choices' => $cleanChoices, 'meta' => $meta);
    }

protected function inferSectionTypeFromQuestionType($type): string
    {
        $type = strtolower(trim((string) $type));
        if (in_array($type, array('kra', 'goal', 'numeric'), true)) { return 'kra_goals'; }
        if (in_array($type, array('competency', 'behavior', 'leadership'), true)) { return $type; }
        if ($type === 'attendance') { return 'attendance'; }
        if ($type === 'manager_only') { return 'manager_feedback'; }
        if ($type === 'hr_only') { return 'hr_calibration'; }
        if ($type === 'evidence') { return 'evidence'; }
        return 'general';
    }

protected function validDateOrNull($value) { $value=trim((string)$value); if($value===''){return null;} $ts=strtotime($value); return $ts ? date('Y-m-d',$ts) : null; }

protected function assertRequiredAnswersComplete(array $sections, array $answersPayload, string $ownerLabel): void
    {
        $missing = array();
        foreach ($sections as $section) {
            $questions = is_array($section['questions'] ?? null) ? $section['questions'] : array();
            foreach ($questions as $question) {
                if (empty($question['is_required'])) { continue; }
                $qid = (int) ($question['question_id'] ?? 0);
                if ($qid <= 0) { continue; }
                $answer = is_array($answersPayload[$qid] ?? null)
                    ? $answersPayload[$qid]
                    : (is_array($answersPayload[(string) $qid] ?? null) ? $answersPayload[(string) $qid] : array());
                $rating = trim((string) ($answer['rating_value'] ?? ''));
                $text = trim((string) ($answer['answer_text'] ?? ''));
                $json = is_array($answer['answer_json'] ?? null) ? $answer['answer_json'] : array();
                $type = strtolower((string) ($question['question_type'] ?? 'text'));
                $meta = is_array($question['meta'] ?? null) ? $question['meta'] : array();
                $answered = false;

                if (in_array($type, array('rating_5','rating_10','competency','behavior','leadership','manager_only','hr_only'), true)) {
                    $answered = $rating !== '';
                } elseif (in_array($type, array('kra','goal','numeric'), true)) {
                    // A configured target is context, not an employee answer.
                    $actual = trim((string) ($json['actual_value'] ?? ''));
                    $answered = $actual !== '' || $rating !== '' || $text !== '';
                } elseif (in_array($type, array('yes_no','dropdown'), true)) {
                    $answered = $text !== '';
                } elseif ($type === 'evidence') {
                    $files = is_array($json['evidence_files'] ?? null) ? $json['evidence_files'] : array();
                    $answered = $text !== '' || !empty($files);
                } elseif ($type === 'attendance') {
                    $requiresExplanation = (int) ($meta['attendance_explanation_required'] ?? 0) === 1;
                    $answered = !$requiresExplanation || $text !== '';
                } else {
                    $answered = $text !== '' || $rating !== '';
                }

                if (!$answered) {
                    $missing[] = (string) ($question['question_text'] ?? 'Required question');
                }
            }
        }
        if (!empty($missing)) {
            $list = implode(', ', array_slice($missing, 0, 3));
            $more = count($missing) > 3 ? ' and ' . (count($missing) - 3) . ' more' : '';
            throw new \RuntimeException($ownerLabel . ' required answers are missing: ' . $list . $more . '.');
        }
    }

protected function fetchSelfReviewAssignments($brandId, int $viewerUserId): array
    {
        $assignments = $this->tables['assignments'];
        $cycles = $this->tables['cycles'];
        $templates = $this->tables['templates'];
        $users = $this->tables['users'];
        $departments = $this->tables['departments'];
        $designations = $this->tables['designations'];
        $rows = $this->fetchAll(
            "SELECT a.*, c.cycle_code, c.cycle_name, c.cycle_type, c.review_period_start, c.review_period_end,
                    c.self_review_start, c.self_review_due, c.status AS cycle_status, c.template_id,
                    t.template_code, t.template_name,
                    r.display_name AS reviewer_name,
                    COALESCE(d.department_name, 'No Department') AS department_name,
                    COALESCE(des.designation_name, 'Employee') AS designation_name
             FROM {$assignments} a
             INNER JOIN {$cycles} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
             LEFT JOIN {$templates} t ON t.id = c.template_id AND t.brand_id = c.brand_id
             LEFT JOIN {$users} r ON r.id = a.reviewer_user_id AND r.brand_id = a.brand_id
             LEFT JOIN {$departments} d ON d.id = a.department_id AND d.brand_id = a.brand_id
             LEFT JOIN {$designations} des ON des.id = a.designation_id AND des.brand_id = a.brand_id
             WHERE a.brand_id = ? AND a.employee_user_id = ? AND a.status NOT IN ('cancelled','archived') AND c.status NOT IN ('cancelled','archived')
             ORDER BY FIELD(a.status, 'sent_back_to_employee','not_started','self_draft','self_submitted','manager_draft','manager_submitted','hr_calibration','finalized','published'), c.review_period_end DESC, a.id DESC",
            array($brandId, $viewerUserId)
        );
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->formatSelfAssignmentRow($row);
        }
        return $out;
    }

protected function selfReviewCanEdit(string $assignmentStatus): bool
{
    return in_array($assignmentStatus, array('not_started','self_draft','sent_back_to_employee'), true);
}

    /**
     * Resolve the rating scale that belongs to this assignment's cycle.
     * Published / non-draft cycles MUST use the frozen snapshot or versioned
     * scale. Silent max=5 fallback is only allowed for draft setup editors.
     */
protected function effectiveRatingScaleForCycle($brandId, int $cycleId, string $templateScaleJson = ''): array
    {
        $fallback = $this->decodeJsonArray($templateScaleJson);
        $source = !empty($fallback) ? 'template' : 'default';
        $cycleStatus = 'draft';
        $requiresFrozen = false;

        if ($cycleId > 0 && $this->hasTable($this->tables['cycles'])) {
            $columns = array('id', 'status');
            foreach (array('rating_scale_id', 'config_snapshot_json') as $column) {
                if ($this->hasAppraisalColumn($this->tables['cycles'], $column)) {
                    $columns[] = $column;
                }
            }
            $cycle = $this->fetchOne(
                'SELECT ' . implode(', ', $columns) . " FROM {$this->tables['cycles']} WHERE brand_id = ? AND id = ? LIMIT 1",
                array($brandId, $cycleId)
            );
            $cycleStatus = strtolower(trim((string) ($cycle['status'] ?? 'draft')));
            $requiresFrozen = !in_array($cycleStatus, array('draft', ''), true);

            $snapshot = $this->decodeJsonArray($cycle['config_snapshot_json'] ?? '');
            $snapshotScale = is_array($snapshot['rating_scale']['configuration'] ?? null)
                ? $snapshot['rating_scale']['configuration']
                : (is_array($snapshot['rating_scale'] ?? null) && isset($snapshot['rating_scale']['max'])
                    ? $snapshot['rating_scale']
                    : array());
            if (!empty($snapshotScale)) {
                $fallback = $snapshotScale;
                $source = 'cycle_snapshot';
            } elseif (!empty($cycle['rating_scale_id']) && $this->hasTable($this->tables['rating_scales'])) {
                $row = $this->fetchOne(
                    "SELECT configuration_json FROM {$this->tables['rating_scales']} WHERE brand_id = ? AND id = ? LIMIT 1",
                    array($brandId, (int) $cycle['rating_scale_id'])
                );
                $versioned = $this->decodeJsonArray($row['configuration_json'] ?? '');
                if (!empty($versioned)) {
                    $fallback = $versioned;
                    $source = 'cycle_rating_version';
                }
            } elseif ($requiresFrozen) {
                return $this->invalidRatingScalePayload(
                    'This published cycle has no usable frozen rating scale. Restore the cycle snapshot or rating scale version before continuing.'
                );
            }
        }

        if (empty($fallback)) {
            if ($requiresFrozen) {
                return $this->invalidRatingScalePayload(
                    'This published cycle rating scale could not be resolved. Silent defaults are blocked for published cycles.'
                );
            }
            $defaults = $this->defaultWorkflowSettings();
            $fallback = is_array($defaults['rating_scale'] ?? null) ? $defaults['rating_scale'] : array();
            $source = 'default';
        }

        $min = isset($fallback['min']) && is_numeric($fallback['min']) ? (int) $fallback['min'] : 1;
        $max = isset($fallback['max']) && is_numeric($fallback['max']) ? (int) $fallback['max'] : 0;
        if ($min < 0) { $min = 1; }
        if ($max <= $min || $max > 10) {
            if ($requiresFrozen) {
                return $this->invalidRatingScalePayload(
                    'This published cycle has an invalid frozen rating scale range. Historical scoring is blocked until the scale is repaired.'
                );
            }
            // Draft / setup editors only: safe UI default 1–5.
            $max = 5;
            if ($source === 'default' || $source === 'template') {
                $source = $source . '_ui_default';
            }
        }
        $labels = is_array($fallback['labels'] ?? null) ? $fallback['labels'] : array();
        $anchors = is_array($fallback['anchors'] ?? null) ? $fallback['anchors'] : array();
        $byValue = array();
        foreach ($anchors as $anchor) {
            if (!is_array($anchor) || !isset($anchor['value']) || !is_numeric($anchor['value'])) { continue; }
            $value = (int) $anchor['value'];
            $byValue[$value] = array(
                'value' => $value,
                'label' => $this->cleanString($anchor['label'] ?? ($labels[(string) $value] ?? ('Rating ' . $value)), 120),
                'description' => $this->cleanString($anchor['description'] ?? '', 500),
                'score_pct' => isset($anchor['score_pct']) && is_numeric($anchor['score_pct']) ? (float) $anchor['score_pct'] : null,
            );
        }
        $normalized = array();
        for ($value = $min; $value <= $max; $value++) {
            $normalized[] = $byValue[$value] ?? array(
                'value' => $value,
                'label' => $this->cleanString($labels[(string) $value] ?? ('Rating ' . $value), 120),
                'description' => '',
                'score_pct' => null,
            );
        }

        return array(
            'type' => (string) ($fallback['type'] ?? ('rating_' . $max)),
            'min' => $min,
            'max' => $max,
            'labels' => $labels,
            'anchors' => $normalized,
            'source' => $source,
            'valid' => true,
            'error' => '',
            'cycle_status' => $cycleStatus,
        );
    }

    protected function invalidRatingScalePayload(string $error): array
    {
        return array(
            'type' => 'invalid',
            'min' => 0,
            'max' => 0,
            'labels' => array(),
            'anchors' => array(),
            'source' => 'missing',
            'valid' => false,
            'error' => $this->cleanString($error, 500),
            'cycle_status' => '',
        );
    }

    protected function assertValidRatingScale(array $scale, string $actionLabel = 'this action'): void
    {
        if (!empty($scale['valid']) && (int) ($scale['max'] ?? 0) > (int) ($scale['min'] ?? 0)) {
            return;
        }
        $message = trim((string) ($scale['error'] ?? ''));
        if ($message === '') {
            $message = 'A usable frozen rating scale is required before ' . $actionLabel . '.';
        }
        throw new \RuntimeException($message);
    }


protected function formatSelfAssignmentRow(array $row): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['cycle_id'] = (int) ($row['cycle_id'] ?? 0);
        $row['template_id'] = (int) ($row['template_id'] ?? 0);
        $row['status'] = (string) ($row['status'] ?? 'not_started');
        $row['status_label'] = $this->labelText($row['status']);
        $row['cycle_type_label'] = $this->labelText($row['cycle_type'] ?? 'yearly');
        $row['can_edit'] = $this->selfReviewCanEdit($row['status']);
        foreach (array('review_period_start','review_period_end','self_review_start','self_review_due','manager_review_start','manager_review_due','self_submitted_at','manager_submitted_at','published_at','created_at','updated_at') as $field) {
            $value = (string) ($row[$field] ?? '');
            $row[$field . '_label'] = $value !== '' ? date(strpos($value, ':') !== false ? 'M d, Y h:i A' : 'M d, Y', strtotime($value)) : 'Not set';
        }
        $row['is_overdue'] = !empty($row['self_review_due']) && $this->selfReviewCanEdit($row['status']) && strtotime((string) $row['self_review_due']) < strtotime(date('Y-m-d'));
        return $row;
    }

protected function formatSelfReviewQuestion(array $row, array $answer): array
    {
        $decodedOptions = $this->decodeTemplateQuestionOptions($row['options_json'] ?? null);
        $options = $decodedOptions['choices'];
        $meta = $decodedOptions['meta'];
        $question = array(
            'template_question_id' => (int) ($row['template_question_id'] ?? 0),
            'question_id' => (int) ($row['question_id'] ?? 0),
            'section_name' => (string) ($row['section_name'] ?? 'General'),
            'question_key' => (string) ($row['question_key'] ?? ''),
            'question_text' => (string) ($row['question_text'] ?? ''),
            'question_type' => (string) ($row['question_type'] ?? 'text'),
            'question_type_label' => $this->labelText($row['question_type'] ?? 'text'),
            'audience' => (string) ($row['audience'] ?? 'all'),
            'is_required' => (int) ($row['is_required'] ?? 1),
            'weight_pct' => round((float) ($row['weight_pct'] ?? 0), 2),
            'sort_order' => (int) ($row['sort_order'] ?? 0),
            'options' => $options,
            'meta' => $meta,
            'section_type' => $this->cleanString($meta['section_type'] ?? $this->inferSectionTypeFromQuestionType($row['question_type'] ?? 'text'), 80),
            'evidence_required' => (int) ($meta['evidence_required'] ?? 0),
            'answer' => array(
                'rating_value' => isset($answer['rating_value']) && $answer['rating_value'] !== null ? (float) $answer['rating_value'] : null,
                'answer_text' => (string) ($answer['answer_text'] ?? ''),
                'answer_json' => is_array($answer['answer_json'] ?? null) ? $answer['answer_json'] : array(),
            ),
        );
        $question['is_answered'] = $this->isSelfQuestionAnswered($question);
        return $question;
    }

protected function getSelfReviewRow($brandId, int $assignmentId): ?array
    {
        if (!$this->hasTable($this->tables['reviews'])) { return null; }
        $row = $this->fetchOne("SELECT * FROM {$this->tables['reviews']} WHERE brand_id = ? AND assignment_id = ? AND review_type = 'self' AND COALESCE(status,'') <> 'superseded' ORDER BY id DESC LIMIT 1", array($brandId, $assignmentId));
        if (empty($row)) { return null; }
        return $row;
    }

protected function selfReviewAnswersByQuestion($brandId, int $reviewId): array
    {
        $rows = $this->fetchAll("SELECT * FROM {$this->tables['review_answers']} WHERE brand_id = ? AND review_id = ?", array($brandId, $reviewId));
        $out = array();
        foreach ($rows as $row) {
            $qid = (int) ($row['question_id'] ?? 0);
            if ($qid <= 0) { continue; }
            $row['answer_json'] = $this->decodeJsonArray($row['answer_json'] ?? null);
            $out[$qid] = $row;
        }
        return $out;
    }

protected function upsertSelfReviewAnswer($brandId, int $cycleId, int $assignmentId, int $reviewId, int $questionId, array $answer): void
    {
        $rating = isset($answer['rating_value']) && $answer['rating_value'] !== '' ? $this->decimalBetween($answer['rating_value'], 0, 10) : null;
        $text = $this->cleanString($answer['answer_text'] ?? '', 5000);
        $json = is_array($answer['answer_json'] ?? null) ? $answer['answer_json'] : array();
        $table = $this->tables['review_answers'];
        $existing = $this->fetchOne("SELECT id FROM {$table} WHERE brand_id = ? AND review_id = ? AND question_id = ? LIMIT 1", array($brandId, $reviewId, $questionId));
        $data = array(
            'brand_id' => $brandId,
            'cycle_id' => $cycleId,
            'assignment_id' => $assignmentId,
            'review_id' => $reviewId,
            'question_id' => $questionId,
            'rating_value' => $rating,
            'answer_text' => $text,
            'answer_json' => $this->encodeJson($json),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if (!empty($existing['id'])) {
            unset($data['brand_id'], $data['cycle_id'], $data['assignment_id'], $data['review_id'], $data['question_id']);
            $this->dbUpdateRow($table, $data, array('brand_id' => $brandId, 'id' => (int) $existing['id']));
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->dbInsertRow($table, $data);
        }
    }

protected function calculateSelfOverallRating(array $answers): ?float
    {
        $total = 0.0; $count = 0;
        foreach ($answers as $answer) {
            if (is_array($answer) && isset($answer['rating_value']) && $answer['rating_value'] !== '' && is_numeric($answer['rating_value'])) {
                $total += (float) $answer['rating_value']; $count++;
            }
        }
        return $count > 0 ? round($total / $count, 2) : null;
    }

protected function countSelfQuestions(array $sections): int
    {
        $count = 0;
        foreach ($sections as $section) { $count += count($section['questions'] ?? array()); }
        return $count;
    }

protected function countAnsweredQuestions(array $sections): int
    {
        $count = 0;
        foreach ($sections as $section) {
            foreach (($section['questions'] ?? array()) as $question) { if (!empty($question['is_answered'])) { $count++; } }
        }
        return $count;
    }

private function isSelfQuestionAnswered(array $question): bool
    {
        $answer = is_array($question['answer'] ?? null) ? $question['answer'] : array();
        $type = strtolower((string) ($question['question_type'] ?? 'text'));
        $text = trim((string) ($answer['answer_text'] ?? ''));
        $ratingPresent = isset($answer['rating_value']) && $answer['rating_value'] !== null && $answer['rating_value'] !== '';
        $json = is_array($answer['answer_json'] ?? null) ? $answer['answer_json'] : array();

        if (in_array($type, array('kra','goal','numeric'), true)) {
            // Target values come from the template/cycle and must not count as an employee response.
            $actual = trim((string) ($json['actual_value'] ?? ''));
            return $ratingPresent || $text !== '' || $actual !== '';
        }
        if (in_array($type, array('rating_5','rating_10','competency','behavior','leadership','manager_only','hr_only'), true)) {
            return $ratingPresent;
        }
        if (in_array($type, array('yes_no','dropdown'), true)) {
            return $text !== '';
        }
        if ($type === 'evidence') {
            $files = is_array($json['evidence_files'] ?? null) ? $json['evidence_files'] : array();
            return $text !== '' || !empty($files);
        }
        if ($type === 'attendance') {
            $meta = is_array($question['meta'] ?? null) ? $question['meta'] : array();
            if ((int) ($meta['attendance_explanation_required'] ?? 0) !== 1) { return true; }
            return $text !== '';
        }
        return $text !== '' || $ratingPresent;
    }

protected function attachEvidenceFilesToSections($brandId, int $assignmentId, int $reviewId, array $sections): array
    {
        $filesByQuestion = $this->evidenceFilesByQuestion($brandId, $assignmentId, $reviewId);

        foreach ($sections as $sectionIndex => $section) {
            $questions = is_array($section['questions'] ?? null) ? $section['questions'] : array();
            foreach ($questions as $questionIndex => $question) {
                $questionId = (int) ($question['question_id'] ?? 0);
                $files = $questionId > 0 && isset($filesByQuestion[$questionId]) ? $filesByQuestion[$questionId] : array();
                $sections[$sectionIndex]['questions'][$questionIndex]['evidence_files'] = $files;
                $sections[$sectionIndex]['questions'][$questionIndex]['evidence_count'] = count($files);

                if (isset($sections[$sectionIndex]['questions'][$questionIndex]['answer']) && is_array($sections[$sectionIndex]['questions'][$questionIndex]['answer'])) {
                    $answerJson = $sections[$sectionIndex]['questions'][$questionIndex]['answer']['answer_json'] ?? array();
                    if (!is_array($answerJson)) {
                        $answerJson = array();
                    }
                    $answerJson['evidence_files'] = $files;
                    $answerJson['evidence_count'] = count($files);
                    $sections[$sectionIndex]['questions'][$questionIndex]['answer']['answer_json'] = $answerJson;
                }
            }
        }

        return $sections;
    }

protected function evidenceFilesByQuestion($brandId, int $assignmentId, int $reviewId = 0): array
    {
        if (!$this->hasTable($this->tables['evidence_files'])) {
            return array();
        }

        $where = 'brand_id = ? AND assignment_id = ? AND status = ? AND deleted = 0';
        $params = array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $assignmentId, 'active');

        /*
         * Keep the assignment as the primary scope. Review id is optional because
         * evidence may be uploaded before the draft review row exists or after it is recreated.
         */
        if ($reviewId > 0) {
            $where .= ' AND (review_id = ? OR review_id IS NULL OR review_id = 0)';
            $params[] = (int) $reviewId;
        }

        try {
            $rows = $this->fetchAll(
                "SELECT * FROM {$this->tables['evidence_files']} WHERE {$where} ORDER BY uploaded_at DESC, id DESC",
                $params
            );
        } catch (Throwable $e) {
            return array();
        }

        $out = array();
        foreach ($rows as $row) {
            $questionId = (int) ($row['question_id'] ?? 0);
            if ($questionId <= 0) {
                continue;
            }
            if (!isset($out[$questionId])) {
                $out[$questionId] = array();
            }
            $out[$questionId][] = $this->formatEvidenceFileRow($row);
        }

        return $out;
    }

protected function formatEvidenceFileRow(array $row): array
    {
        $filePath = str_replace('\\', '/', (string) ($row['file_path'] ?? ''));
        $fileUrl = str_replace('\\', '/', (string) ($row['file_url'] ?? $filePath));
        if ($fileUrl === '') {
            $fileUrl = $filePath;
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''),
            'cycle_id' => (int) ($row['cycle_id'] ?? 0),
            'assignment_id' => (int) ($row['assignment_id'] ?? 0),
            'review_id' => (int) ($row['review_id'] ?? 0),
            'employee_user_id' => (int) ($row['employee_user_id'] ?? 0),
            'factor_user_id' => (int) ($row['factor_user_id'] ?? 0),
            'question_id' => (int) ($row['question_id'] ?? 0),
            'file_uuid' => (string) ($row['file_uuid'] ?? ''),
            'original_name' => (string) ($row['original_name'] ?? ''),
            'stored_name' => (string) ($row['stored_name'] ?? ''),
            'file_path' => $filePath,
            'file_url' => $fileUrl,
            'mime_type' => (string) ($row['mime_type'] ?? ''),
            'extension' => (string) ($row['extension'] ?? ''),
            'size_bytes' => (int) ($row['size_bytes'] ?? 0),
            'size_label' => $this->formatBytes((int) ($row['size_bytes'] ?? 0)),
            'uploaded_by_user_id' => (int) ($row['uploaded_by_user_id'] ?? 0),
            'uploaded_at' => (string) ($row['uploaded_at'] ?? ''),
            'status' => (string) ($row['status'] ?? 'active'),
        );
    }

private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = array('B', 'KB', 'MB', 'GB');
        $size = (float) $bytes;
        $unitIndex = 0;
        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }
        return round($size, $unitIndex === 0 ? 0 : 1) . ' ' . $units[$unitIndex];
    }

protected function getManagerReviewRow($brandId, int $assignmentId): ?array
    {
        if (!$this->hasTable($this->tables['reviews'])) { return null; }
        $row = $this->fetchOne("SELECT * FROM {$this->tables['reviews']} WHERE brand_id = ? AND assignment_id = ? AND review_type = 'manager' AND COALESCE(status,'') <> 'superseded' ORDER BY id DESC LIMIT 1", array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $assignmentId));
        if (empty($row)) { return null; }
        $row['recommendation_json'] = $this->decodeJsonArray($row['recommendation_json'] ?? null);
        return $row;
    }

protected function reviewAnswersForType($brandId, int $assignmentId, string $reviewType): array
    {
        if ($assignmentId <= 0 || !$this->hasTable($this->tables['review_answers'])) { return array(); }
        $reviews = $this->tables['reviews'];
        $answers = $this->tables['review_answers'];
        $questions = $this->tables['questions'];
        $assignments = $this->tables['assignments'];
        $cycles = $this->tables['cycles'];
        $templateQuestions = $this->tables['template_questions'];
        $sql = "SELECT ans.question_id, q.question_text, q.question_type, ans.rating_value, ans.answer_text, ans.answer_json,
                       COALESCE((
                           SELECT tq.section_name
                           FROM {$templateQuestions} tq
                           WHERE tq.brand_id = ans.brand_id
                             AND tq.template_id = c.template_id
                             AND tq.question_id = ans.question_id
                           ORDER BY tq.sort_order ASC, tq.id ASC
                           LIMIT 1
                       ), 'Review responses') AS section_name
                FROM {$reviews} r
                INNER JOIN {$answers} ans ON ans.review_id = r.id AND ans.brand_id = r.brand_id
                LEFT JOIN {$questions} q ON q.id = ans.question_id AND q.brand_id = ans.brand_id
                LEFT JOIN {$assignments} a ON a.id = r.assignment_id AND a.brand_id = r.brand_id
                LEFT JOIN {$cycles} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
                WHERE r.brand_id = ? AND r.assignment_id = ? AND r.review_type = ?
                  AND COALESCE(r.status,'') <> 'superseded'
                ORDER BY ans.id ASC";
        try { return $this->fetchAll($sql, array($brandId, $assignmentId, $reviewType)); }
        catch (\Throwable $e) {
            // Legacy fallback: preserve result rendering even if template metadata is unavailable.
            try {
                $fallbackSql = "SELECT ans.question_id, q.question_text, q.question_type, ans.rating_value, ans.answer_text, ans.answer_json,
                                       'Review responses' AS section_name
                                FROM {$reviews} r
                                INNER JOIN {$answers} ans ON ans.review_id = r.id AND ans.brand_id = r.brand_id
                                LEFT JOIN {$questions} q ON q.id = ans.question_id AND q.brand_id = ans.brand_id
                                WHERE r.brand_id = ? AND r.assignment_id = ? AND r.review_type = ?
                                  AND COALESCE(r.status,'') <> 'superseded'
                                ORDER BY ans.id ASC";
                return $this->fetchAll($fallbackSql, array($brandId, $assignmentId, $reviewType));
            } catch (\Throwable $fallbackError) {
                return array();
            }
        }
    }

protected function attachEvidenceFilesToAnswerRows($brandId, int $assignmentId, array $answers): array
    {
        if ($assignmentId <= 0 || empty($answers)) { return $answers; }
        $filesByQuestion = $this->evidenceFilesByQuestion($brandId, $assignmentId, 0);
        foreach ($answers as $index => $answer) {
            $questionId = (int) ($answer['question_id'] ?? 0);
            $files = $questionId > 0 && isset($filesByQuestion[$questionId]) ? $filesByQuestion[$questionId] : array();
            $answers[$index]['question_id'] = $questionId;
            $answers[$index]['evidence_files'] = $files;
            $answers[$index]['evidence_count'] = count($files);
        }
        return $answers;
    }

protected function evidenceCountForAssignment($brandId, int $assignmentId): int
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $assignmentId <= 0 || !$this->hasTable($this->tables['evidence_files'])) { return 0; }
        try {
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM {$this->tables['evidence_files']} WHERE brand_id = ? AND assignment_id = ? AND status = 'active' AND deleted = 0",
                array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $assignmentId)
            );
            return (int) ($row['total'] ?? 0);
        } catch (Throwable $e) {
            return 0;
        }
    }

protected function buildWeightedScoreBreakdown(array $settings, array $componentScores, bool $attendanceHasData): array
    {
        $weightage = is_array($settings['weightage'] ?? null) ? $settings['weightage'] : array();
        $attendanceRules = is_array($settings['visibility_rules']['attendance_rules'] ?? null)
            ? $settings['visibility_rules']['attendance_rules']
            : array();
        $attendanceEnabled = !empty($attendanceRules['enabled']);
        $excludeWhenMissing = !array_key_exists('exclude_when_missing', $attendanceRules)
            || !empty($attendanceRules['exclude_when_missing']);

        $defaults = array(
            'self_review' => array('label' => 'Self Review', 'weight' => 15),
            'manager_review' => array('label' => 'Manager Review', 'weight' => 35),
            'attendance' => array('label' => 'Attendance Evidence', 'weight' => 10),
            'hr_calibration' => array('label' => 'HR Calibration', 'weight' => 40),
        );
        $rows = array();
        foreach ($defaults as $key => $meta) {
            $weight = (float) ($weightage[$key] ?? $meta['weight']);
            $score = array_key_exists($key, $componentScores) ? $componentScores[$key] : 0.0;
            $rows[] = array(
                'key' => $key,
                'label' => $meta['label'],
                'score' => $score === null ? 0.0 : (float) $score,
                'weight' => $weight,
                'included' => true,
            );
        }

        $attendanceExcluded = false;
        $exclusionReason = '';
        if (!$attendanceEnabled) {
            $attendanceExcluded = true;
            $exclusionReason = 'Attendance is disabled in Appraisal Settings, so its weight was redistributed.';
        } elseif (!$attendanceHasData && $excludeWhenMissing) {
            $attendanceExcluded = true;
            $exclusionReason = 'No attendance data for this review period, so attendance weight was redistributed across other components.';
        } elseif (!$attendanceHasData && !$excludeWhenMissing) {
            $exclusionReason = 'No attendance data for this review period. Attendance was scored as 0 and still counted in the formula.';
        }

        if ($attendanceExcluded) {
            $attendanceWeight = 0.0;
            $otherWeight = 0.0;
            foreach ($rows as $i => $row) {
                if ($row['key'] === 'attendance') {
                    $attendanceWeight = (float) $row['weight'];
                    $rows[$i]['included'] = false;
                    $rows[$i]['weight'] = 0.0;
                    $rows[$i]['score'] = 0.0;
                    $rows[$i]['note'] = 'Excluded — weight redistributed';
                } else {
                    $otherWeight += (float) $row['weight'];
                }
            }
            if ($attendanceWeight > 0 && $otherWeight > 0) {
                foreach ($rows as $i => $row) {
                    if (empty($row['included'])) {
                        continue;
                    }
                    $share = ((float) $row['weight'] / $otherWeight) * $attendanceWeight;
                    $rows[$i]['weight'] = round((float) $row['weight'] + $share, 2);
                }
            }
        }

        $breakdown = array();
        $weightedTotal = 0.0;
        $weightTotal = 0.0;
        foreach ($rows as $row) {
            if (empty($row['included']) && (float) ($row['weight'] ?? 0) <= 0) {
                $breakdown[] = array(
                    'key' => $row['key'],
                    'label' => $row['label'],
                    'score' => 0.0,
                    'weight' => 0.0,
                    'excluded' => true,
                    'note' => (string) ($row['note'] ?? $exclusionReason),
                );
                continue;
            }
            $weight = (float) $row['weight'];
            $score = (float) $row['score'];
            $breakdown[] = array(
                'key' => $row['key'],
                'label' => $row['label'],
                'score' => round($score, 2),
                'weight' => round($weight, 2),
                'excluded' => false,
            );
            $weightedTotal += $score * $weight;
            $weightTotal += $weight;
        }

        return array(
            'breakdown' => $breakdown,
            'weighted_score' => $weightTotal > 0 ? round($weightedTotal / $weightTotal, 2) : 0.0,
            'attendance_excluded' => $attendanceExcluded,
            'attendance_exclusion_reason' => $exclusionReason,
        );
    }

protected function ratingToPercent(float $rating, int $scaleMax): float
    {
        if ($scaleMax <= 0 || $rating <= 0) { return 0.0; }
        return round(min(100, max(0, ($rating / $scaleMax) * 100)), 2);
    }

protected function gradeForScore(float $score, array $gradeRows): array
    {
        if (empty($gradeRows)) { $gradeRows = $this->defaultWorkflowSettings()['grade_mapping']; }
        foreach ($gradeRows as $row) {
            $min = (float) ($row['min_score'] ?? 0);
            $max = (float) ($row['max_score'] ?? 100);
            if ($score >= $min && $score <= $max) { return $row; }
        }
        return !empty($gradeRows[count($gradeRows)-1]) ? $gradeRows[count($gradeRows)-1] : array('grade' => '', 'label' => '', 'min_score' => 0, 'max_score' => 100);
    }

protected function canManageCalibrationFromContext(array $context): bool
    {
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        $roleKeys = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();
        $roleKey = strtolower(trim((string) ($context['role_key'] ?? '')));
        if ($roleKey !== '') { $roleKeys[] = $roleKey; }
        foreach ($roleKeys as $key) {
            $key = strtolower(trim((string) $key));
            if (in_array($key, array('admin','brand_admin','owner','hr','hr_admin','human_resources'), true)) { return true; }
        }
        return in_array('*', $permissions, true)
            || in_array('appraisals.calibration.manage', $permissions, true)
            || in_array('appraisals.calibration.adjust_rating', $permissions, true);
    }

protected function ensureApprovalDeskSteps($brandId, int $cycleId, int $assignmentId, int $employeeUserId, int $actorUserId = 0): void
    {
        if (!$this->hasTable($this->tables['approval_steps']) || $assignmentId <= 0) {
            return;
        }
        $this->ensureApprovalStepRow($brandId, $cycleId, $assignmentId, $employeeUserId, 'department_head', 'Department / Functional Head Review', 1, $actorUserId);
    }

protected function ensureManagementApprovalStep($brandId, int $cycleId, int $assignmentId, int $employeeUserId, int $actorUserId = 0): void
    {
        if (!$this->hasTable($this->tables['approval_steps']) || $assignmentId <= 0) {
            return;
        }
        $this->ensureApprovalStepRow($brandId, $cycleId, $assignmentId, $employeeUserId, 'management', 'Management Final Approval', 2, $actorUserId);
    }

protected function ensureApprovalStepRow($brandId, int $cycleId, int $assignmentId, int $employeeUserId, string $stepKey, string $stepLabel, int $level, int $actorUserId = 0, string $initialStatus = 'pending', ?string $remarks = null): bool
    {
        $steps = $this->tables['approval_steps'];
        $existing = $this->fetchOne(
            "SELECT id, status FROM {$steps} WHERE brand_id = ? AND assignment_id = ? AND step_key = ? AND status IN ('pending','approved','skipped') ORDER BY id DESC LIMIT 1",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $assignmentId, $stepKey)
        );
        if (!empty($existing)) {
            return false;
        }

        if (!in_array($initialStatus, array('pending','approved','rejected','sent_back','skipped','cancelled'), true)) {
            $initialStatus = 'pending';
        }

        $now = date('Y-m-d H:i:s');
        $acted = in_array($initialStatus, array('approved','rejected','sent_back','skipped','cancelled'), true);
        $this->dbInsertRow($steps, array(
            'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($brandId),
            'cycle_id' => (int) $cycleId,
            'assignment_id' => (int) $assignmentId,
            'employee_user_id' => (int) $employeeUserId,
            'approval_level' => (int) $level,
            'step_key' => $stepKey,
            'step_label' => $stepLabel,
            'approver_user_id' => null,
            'approver_role' => $stepKey === 'management' ? 'management' : 'department_head',
            'status' => $initialStatus,
            'remarks' => $remarks !== null && trim($remarks) !== '' ? trim($remarks) : null,
            'acted_by_user_id' => $acted && $actorUserId > 0 ? $actorUserId : null,
            'acted_at' => $acted ? $now : null,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));

        return true;
    }

protected function syncManagerRecommendations($brandId, int $cycleId, int $assignmentId, int $employeeUserId, array $recommendation, int $actorUserId = 0): void
    {
        if (!$this->hasTable($this->tables['recommendations']) || $assignmentId <= 0) {
            return;
        }
        $types = array();
        if (($recommendation['promotion'] ?? 'none') !== 'none') { $types[] = array('promotion', 'recommended'); }
        if (($recommendation['pip'] ?? 'none') !== 'none') { $types[] = array('pip', 'recommended'); }
        if (trim((string) ($recommendation['hike_band'] ?? '')) !== '') { $types[] = array('salary_increment', 'recommended'); }
        if (($recommendation['confirmation'] ?? 'none') !== 'none') { $types[] = array('confirmation', 'recommended'); }
        if (($recommendation['transfer'] ?? 'none') !== 'none') { $types[] = array('transfer', 'recommended'); }
        if (($recommendation['training'] ?? 'none') !== 'none') { $types[] = array('training', 'recommended'); }
        if (empty($types)) { $types[] = array('no_change', 'recommended'); }
        $desiredTypes = array_map(function ($row) { return (string) ($row[0] ?? ''); }, $types);
        foreach ($types as $typeRow) {
            $payload = $recommendation;
            $payload['source'] = 'manager_review';
            $this->upsertRecommendationRecord($brandId, $cycleId, $assignmentId, $employeeUserId, 'manager', $typeRow[0], $typeRow[1], $payload, $actorUserId);
        }
        $this->archiveObsoleteRecommendationTypes($brandId, $assignmentId, 'manager', $desiredTypes);
    }

protected function syncCalibrationRecommendations($brandId, int $cycleId, int $assignmentId, int $employeeUserId, string $promotion, string $pip, array $payload, int $actorUserId = 0): void
    {
        if (!$this->hasTable($this->tables['recommendations']) || $assignmentId <= 0) {
            return;
        }

        $hasAction = false;
        $desiredTypes = array();
        $add = function (string $type, string $status) use (&$hasAction, &$desiredTypes, $brandId, $cycleId, $assignmentId, $employeeUserId, $payload, $actorUserId): void {
            $hasAction = true;
            $desiredTypes[] = $type;
            $payload['source'] = 'hr_calibration';
            $this->upsertRecommendationRecord($brandId, $cycleId, $assignmentId, $employeeUserId, 'hr', $type, $status, $payload, $actorUserId);
        };

        if ($promotion === 'recommended') {
            $add('promotion', 'recommended');
        } elseif ($promotion === 'defer') {
            $add('promotion', 'deferred');
        }

        if ($pip === 'recommended') {
            $add('pip', 'recommended');
        }

        $salaryIncrement = (string) ($payload['salary_increment_recommendation'] ?? 'none');
        if ($salaryIncrement === 'recommended') {
            $add('salary_increment', 'recommended');
        } elseif ($salaryIncrement === 'defer') {
            $add('salary_increment', 'deferred');
        }

        $confirmation = (string) ($payload['confirmation_recommendation'] ?? 'none');
        if ($confirmation === 'recommended') {
            $add('confirmation', 'recommended');
        } elseif ($confirmation === 'defer') {
            $add('confirmation', 'deferred');
        }

        $transfer = (string) ($payload['transfer_recommendation'] ?? 'none');
        if ($transfer === 'recommended') {
            $add('transfer', 'recommended');
        } elseif ($transfer === 'defer') {
            $add('transfer', 'deferred');
        }

        $training = (string) ($payload['training_recommendation'] ?? 'none');
        if ($training === 'recommended') {
            $add('training', 'recommended');
        } elseif ($training === 'defer') {
            $add('training', 'deferred');
        }

        if (!$hasAction) {
            $add('no_change', 'recommended');
        }
        $this->archiveObsoleteRecommendationTypes($brandId, $assignmentId, 'hr', array_values(array_unique($desiredTypes)));
    }

protected function archiveObsoleteRecommendationTypes($brandId, int $assignmentId, string $sourceKey, array $desiredTypes): void
    {
        if (!$this->hasTable($this->tables['recommendations']) || $assignmentId <= 0) { return; }
        $desired = array_fill_keys(array_filter(array_map('strval', $desiredTypes)), true);
        $rows = $this->fetchAll(
            "SELECT id, recommendation_type FROM {$this->tables['recommendations']} WHERE brand_id = ? AND assignment_id = ? AND source_key = ? AND status = 'active'",
            array($brandId, $assignmentId, $sourceKey)
        );
        foreach ($rows as $row) {
            $type = (string) ($row['recommendation_type'] ?? '');
            if ($type !== '' && !isset($desired[$type])) {
                $this->dbUpdateRow($this->tables['recommendations'], array(
                    'recommendation_status' => 'not_required',
                    'approved_by_user_id' => null,
                    'status' => 'archived',
                    'updated_at' => date('Y-m-d H:i:s'),
                ), array('brand_id' => $brandId, 'id' => (int) ($row['id'] ?? 0)));
            }
        }
    }

protected function upsertRecommendationRecord($brandId, int $cycleId, int $assignmentId, int $employeeUserId, string $sourceKey, string $type, string $status, array $payload, int $actorUserId = 0): void
    {
        $table = $this->tables['recommendations'];
        $now = date('Y-m-d H:i:s');
        $existing = $this->fetchOne(
            "SELECT id FROM {$table} WHERE brand_id = ? AND assignment_id = ? AND source_key = ? AND recommendation_type = ? AND status <> 'deleted' ORDER BY id DESC LIMIT 1",
            array($brandId, $assignmentId, $sourceKey, $type)
        );
        $effectiveDate = trim((string) ($payload['recommendation_effective_date'] ?? ($payload['effective_date'] ?? '')));
        if ($effectiveDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveDate)) { $effectiveDate = ''; }
        $row = array(
            'brand_id' => $brandId,
            'cycle_id' => $cycleId,
            'assignment_id' => $assignmentId,
            'employee_user_id' => $employeeUserId,
            'source_key' => $sourceKey,
            'recommendation_type' => $type,
            'recommendation_status' => $status,
            'recommendation_payload' => $this->encodeJson($payload),
            'recommended_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'approved_by_user_id' => null,
            'effective_date' => $effectiveDate !== '' ? $effectiveDate : null,
            'status' => 'active',
            'updated_at' => $now,
        );
        if (!empty($existing['id'])) {
            $this->dbUpdateRow($table, $row, array('brand_id' => $brandId, 'id' => (int) $existing['id']));
        } else {
            $row['created_at'] = $now;
            $this->dbInsertRow($table, $row);
        }
    }

protected function fetchRecommendationRecords($brandId, int $assignmentId): array
    {
        if (!$this->hasTable($this->tables['recommendations']) || $assignmentId <= 0) {
            return array();
        }
        $table = $this->tables['recommendations'];
        $rows = $this->fetchAll(
            "SELECT * FROM {$table} WHERE brand_id = ? AND assignment_id = ? AND status = 'active' ORDER BY FIELD(source_key, 'hr','manager','system'), id DESC",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $assignmentId)
        );
        foreach ($rows as $i => $row) {
            $payload = $this->decodeJsonArray($row['recommendation_payload'] ?? null);
            $rows[$i]['recommendation_type_label'] = $this->recommendationTypeLabel((string) ($row['recommendation_type'] ?? ''));
            $rows[$i]['recommendation_status_label'] = $this->labelText($row['recommendation_status'] ?? '');
            $rows[$i]['source_label'] = $this->labelText($row['source_key'] ?? '');
            $rows[$i]['recommendation_payload_array'] = $payload;
            $rows[$i]['recommendation_detail_label'] = $this->recommendationDetailLabel((string) ($row['recommendation_type'] ?? ''), $payload);
            $rows[$i]['created_at_label'] = !empty($row['created_at']) ? date('M d, Y h:i A', strtotime((string) $row['created_at'])) : 'Not set';
            $rows[$i]['updated_at_label'] = !empty($row['updated_at']) ? date('M d, Y h:i A', strtotime((string) $row['updated_at'])) : $rows[$i]['created_at_label'];
        }
        return $rows;
    }


/**
 * Returns one authoritative recommendation per type for a management decision.
 * HR recommendations supersede manager recommendations for the same type, while
 * preserving lower-level rows as historical suggestions.
 */
protected function authoritativeRecommendationRecords($brandId, int $assignmentId): array
{
    $rows = $this->fetchRecommendationRecords($brandId, $assignmentId);
    $priority = array('hr' => 1, 'manager' => 2, 'management' => 3, 'system' => 4);
    $picked = array();
    foreach ($rows as $row) {
        $type = (string) ($row['recommendation_type'] ?? '');
        if ($type === '') { continue; }
        $source = (string) ($row['source_key'] ?? 'system');
        $rank = $priority[$source] ?? 99;
        if (!isset($picked[$type]) || $rank < $picked[$type]['_rank']) {
            $row['_rank'] = $rank;
            $picked[$type] = $row;
        }
    }
    foreach ($picked as $type => $row) { unset($picked[$type]['_rank']); }
    return array_values($picked);
}

/**
 * Creates/updates the business-facing outcome package from final management
 * decisions. The legacy action_requests table remains a technical integration/outbox.
 */
protected function syncOutcomePackageFromApprovedRecommendations($brandId, int $assignmentId, int $actorUserId = 0, array $meta = array()): array
{
    $required = array('outcome_packages','outcome_items','outcome_events');
    $missing = array();
    foreach ($required as $key) {
        if (empty($this->tables[$key]) || !$this->hasTable($this->tables[$key])) {
            $missing[] = $this->tables[$key] ?? $key;
        }
    }
    if (!empty($missing)) {
        return array('synced' => false, 'warning' => 'Outcome Actions schema is not installed.', 'missing_tables' => $missing);
    }

    $assignment = $this->fetchOne(
        "SELECT a.id AS assignment_id, a.cycle_id, a.employee_user_id, fr.id AS final_result_id
         FROM {$this->tables['assignments']} a
         LEFT JOIN {$this->tables['final_results']} fr ON fr.brand_id = a.brand_id AND fr.assignment_id = a.id AND fr.status <> 'archived'
         WHERE a.brand_id = ? AND a.id = ? ORDER BY fr.id DESC LIMIT 1",
        array($brandId, $assignmentId)
    );
    if (empty($assignment)) {
        return array('synced' => false, 'warning' => 'Appraisal assignment was not found.');
    }

    $authoritative = $this->authoritativeRecommendationRecords($brandId, $assignmentId);
    $approved = array_values(array_filter($authoritative, function ($row) {
        return (string) ($row['recommendation_status'] ?? '') === 'approved'
            && (string) ($row['recommendation_type'] ?? '') !== 'no_change';
    }));

    $pTable = $this->tables['outcome_packages'];
    $iTable = $this->tables['outcome_items'];
    $eTable = $this->tables['outcome_events'];
    $now = date('Y-m-d H:i:s');
    $package = $this->fetchOne(
        "SELECT * FROM {$pTable} WHERE brand_id = ? AND assignment_id = ? AND status = 'active' LIMIT 1",
        array($brandId, $assignmentId)
    );

    if (empty($approved)) {
        if (!empty($package['id'])) {
            $this->dbUpdateRow($pTable, array('package_status' => 'cancelled', 'updated_at' => $now), array('brand_id' => $brandId, 'id' => (int) $package['id']));
            $items = $this->fetchAll("SELECT id, execution_status FROM {$iTable} WHERE brand_id = ? AND package_id = ? AND status = 'active'", array($brandId, (int) $package['id']));
            foreach ($items as $item) {
                if ((string) ($item['execution_status'] ?? '') !== 'applied') {
                    $this->dbUpdateRow($iTable, array('execution_status' => 'cancelled', 'updated_at' => $now), array('brand_id' => $brandId, 'id' => (int) $item['id']));
                }
            }
        }
        return array('synced' => true, 'package_id' => (int) ($package['id'] ?? 0), 'items' => 0, 'message' => 'No approved executable outcomes.');
    }

    if (empty($package['id'])) {
        $packageId = $this->dbInsertRow($pTable, array(
            'brand_id' => $brandId,
            'cycle_id' => (int) ($assignment['cycle_id'] ?? 0),
            'assignment_id' => $assignmentId,
            'final_result_id' => !empty($assignment['final_result_id']) ? (int) $assignment['final_result_id'] : null,
            'employee_user_id' => (int) ($assignment['employee_user_id'] ?? 0),
            'package_status' => 'pending_hr',
            'owner_user_id' => null,
            'status' => 'active',
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));
    } else {
        $packageId = (int) $package['id'];
        $this->dbUpdateRow($pTable, array(
            'cycle_id' => (int) ($assignment['cycle_id'] ?? 0),
            'final_result_id' => !empty($assignment['final_result_id']) ? (int) $assignment['final_result_id'] : null,
            'employee_user_id' => (int) ($assignment['employee_user_id'] ?? 0),
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $packageId));
    }

    $approvedTypes = array();
    $createdOrUpdated = 0;
    foreach ($approved as $rec) {
        $type = (string) $rec['recommendation_type'];
        $approvedTypes[$type] = true;
        $payload = is_array($rec['recommendation_payload_array'] ?? null)
            ? $rec['recommendation_payload_array']
            : $this->decodeJsonArray($rec['recommendation_payload'] ?? null);
        $effectiveDate = trim((string) ($rec['effective_date'] ?? ($payload['recommendation_effective_date'] ?? ($payload['effective_date'] ?? ''))));
        if ($effectiveDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveDate)) { $effectiveDate = ''; }
        $existing = $this->fetchOne(
            "SELECT * FROM {$iTable} WHERE brand_id = ? AND package_id = ? AND action_type = ? AND status = 'active' LIMIT 1",
            array($brandId, $packageId, $type)
        );
        $data = array(
            'recommendation_id' => (int) ($rec['id'] ?? 0),
            'decision_status' => 'approved',
            'recommended_payload_json' => $this->encodeJson($payload),
            'approved_payload_json' => $this->encodeJson($payload),
            'effective_date' => $effectiveDate !== '' ? $effectiveDate : null,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        );
        if (!empty($existing['id'])) {
            if (in_array((string) ($existing['execution_status'] ?? ''), array('cancelled','failed','blocked'), true)) {
                $data['execution_status'] = 'pending';
                $data['failure_code'] = null;
                $data['failure_message'] = null;
            }
            $this->dbUpdateRow($iTable, $data, array('brand_id' => $brandId, 'id' => (int) $existing['id']));
        } else {
            $data = array_merge($data, array(
                'brand_id' => $brandId,
                'package_id' => $packageId,
                'action_type' => $type,
                'execution_status' => 'pending',
                'target_module' => $type === 'salary_increment' ? 'payroll' : ($type === 'promotion' ? 'employee_master' : 'hrms'),
                'override_required' => 0,
                'status' => 'active',
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'created_at' => $now,
            ));
            $this->dbInsertRow($iTable, $data);
        }
        $createdOrUpdated++;
    }

    $existingItems = $this->fetchAll(
        "SELECT id, action_type, execution_status FROM {$iTable} WHERE brand_id = ? AND package_id = ? AND status = 'active'",
        array($brandId, $packageId)
    );
    foreach ($existingItems as $existingItem) {
        $type = (string) ($existingItem['action_type'] ?? '');
        if (!isset($approvedTypes[$type]) && (string) ($existingItem['execution_status'] ?? '') !== 'applied') {
            $this->dbUpdateRow($iTable, array('decision_status' => 'rejected', 'execution_status' => 'cancelled', 'updated_at' => $now), array('brand_id' => $brandId, 'id' => (int) $existingItem['id']));
        }
    }

    $this->recordOutcomeEvent($brandId, $packageId, null, $actorUserId, 'outcome_package.synced', 'Approved appraisal outcomes synchronized', array('assignment_id' => $assignmentId, 'approved_types' => array_keys($approvedTypes)));
    $this->refreshOutcomePackageStatus($brandId, $packageId);
    $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_outcome.synced', array(), array('package_id' => $packageId, 'assignment_id' => $assignmentId, 'approved_types' => array_keys($approvedTypes)), $meta);
    return array('synced' => true, 'package_id' => $packageId, 'items' => $createdOrUpdated, 'approved_types' => array_keys($approvedTypes));
}

protected function recordOutcomeEvent($brandId, int $packageId, ?int $itemId, int $actorUserId, string $eventKey, string $label, array $payload = array()): void
{
    if (!$this->hasTable($this->tables['outcome_events'])) { return; }
    try {
        $this->dbInsertRow($this->tables['outcome_events'], array(
            'brand_id' => $brandId,
            'package_id' => $packageId,
            'item_id' => $itemId && $itemId > 0 ? $itemId : null,
            'event_key' => substr($eventKey, 0, 100),
            'event_label' => substr($label, 0, 180),
            'event_payload_json' => $this->encodeJson($payload),
            'actor_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    } catch (\Throwable $e) {
        // Audit/event display should never roll back the authoritative change.
    }
}

protected function refreshOutcomePackageStatus($brandId, int $packageId): string
{
    if (!$this->hasTable($this->tables['outcome_packages']) || !$this->hasTable($this->tables['outcome_items'])) { return 'pending_hr'; }
    $rows = $this->fetchAll(
        "SELECT execution_status FROM {$this->tables['outcome_items']} WHERE brand_id = ? AND package_id = ? AND status = 'active' AND decision_status = 'approved'",
        array($brandId, $packageId)
    );
    $statuses = array_map(function ($row) { return (string) ($row['execution_status'] ?? 'pending'); }, $rows);
    if (empty($statuses)) { $next = 'cancelled'; }
    elseif (count(array_filter($statuses, function ($s) { return $s === 'applied'; })) === count($statuses)) { $next = 'applied'; }
    elseif (in_array('failed', $statuses, true) || in_array('blocked', $statuses, true)) { $next = in_array('applied', $statuses, true) ? 'partially_applied' : 'blocked'; }
    elseif (in_array('applied', $statuses, true)) { $next = 'partially_applied'; }
    elseif (count(array_filter($statuses, function ($s) { return $s === 'scheduled'; })) === count($statuses)) { $next = 'scheduled'; }
    elseif (count(array_filter($statuses, function ($s) { return in_array($s, array('ready','scheduled'), true); })) === count($statuses)) { $next = 'ready'; }
    elseif (in_array('preparing', $statuses, true) || in_array('ready', $statuses, true) || in_array('scheduled', $statuses, true)) { $next = 'in_preparation'; }
    else { $next = 'pending_hr'; }
    $now = date('Y-m-d H:i:s');
    $updates = array('package_status' => $next, 'updated_at' => $now);
    if ($next === 'ready') { $updates['ready_at'] = $now; }
    if ($next === 'scheduled') { $updates['scheduled_at'] = $now; }
    if ($next === 'applied') { $updates['completed_at'] = $now; }
    $this->dbUpdateRow($this->tables['outcome_packages'], $updates, array('brand_id' => $brandId, 'id' => $packageId));
    return $next;
}

protected function recommendationTypeLabel(string $type): string
    {
        $map = array(
            'salary_increment' => 'Salary Increment',
            'promotion' => 'Promotion',
            'confirmation' => 'Confirmation',
            'transfer' => 'Transfer',
            'pip' => 'Performance Improvement Plan',
            'training' => 'Training & Development',
            'no_change' => 'No Change',
        );
        return isset($map[$type]) ? $map[$type] : $this->labelText($type);
    }

protected function recommendationDetailLabel(string $type, array $payload): string
    {
        $type = trim($type);
        if ($type === 'salary_increment') {
            $pieces = array();
            if (trim((string) ($payload['salary_increment_percent'] ?? '')) !== '') { $pieces[] = trim((string) $payload['salary_increment_percent']) . '%'; }
            if (trim((string) ($payload['salary_increment_amount'] ?? '')) !== '') { $pieces[] = trim((string) $payload['salary_increment_amount']); }
            if (trim((string) ($payload['hike_band'] ?? '')) !== '') { $pieces[] = trim((string) $payload['hike_band']); }
            return !empty($pieces) ? implode(' · ', $pieces) : 'Increment action recommended';
        }
        if ($type === 'promotion') {
            return trim((string) ($payload['promotion_note'] ?? ($payload['manager_note'] ?? 'Promotion action recommended')));
        }
        if ($type === 'confirmation') {
            return trim((string) ($payload['confirmation_note'] ?? 'Confirmation action recommended'));
        }
        if ($type === 'transfer') {
            return trim((string) ($payload['transfer_department'] ?? '')) !== '' ? 'Target: ' . trim((string) $payload['transfer_department']) : 'Transfer action recommended';
        }
        if ($type === 'training') {
            return trim((string) ($payload['training_area'] ?? '')) !== '' ? trim((string) $payload['training_area']) : 'Training and development recommended';
        }
        if ($type === 'pip') {
            return trim((string) ($payload['recommendation_note'] ?? ($payload['manager_note'] ?? 'Performance improvement plan recommended')));
        }
        if ($type === 'no_change') {
            return trim((string) ($payload['recommendation_note'] ?? 'No employment action recommended'));
        }
        return trim((string) ($payload['recommendation_note'] ?? ''));
    }

protected function summariseRecommendationRecords(array $records): array
    {
        $summary = array(
            'total' => count($records),
            'labels' => array(),
            'primary_label' => 'No recommendation',
            'approved_count' => 0,
            'pending_count' => 0,
        );

        foreach ($records as $record) {
            $label = (string) ($record['recommendation_type_label'] ?? $this->labelText($record['recommendation_type'] ?? ''));
            $status = (string) ($record['recommendation_status_label'] ?? $this->labelText($record['recommendation_status'] ?? ''));
            if ($label !== '') {
                $summary['labels'][] = trim($label . ' · ' . $status);
            }
            if (($record['recommendation_status'] ?? '') === 'approved') { $summary['approved_count']++; }
            if (in_array((string) ($record['recommendation_status'] ?? ''), array('recommended','deferred'), true)) { $summary['pending_count']++; }
        }

        if (!empty($summary['labels'])) {
            $summary['primary_label'] = implode(', ', array_slice($summary['labels'], 0, 3));
            if (count($summary['labels']) > 3) { $summary['primary_label'] .= ' +' . (count($summary['labels']) - 3); }
        }

        return $summary;
    }

protected function departmentApprovalBlocksCalibration($brandId, int $assignmentId): bool
    {
        if ($assignmentId <= 0) {
            return false;
        }
        // Missing approval schema must never soft-open calibration.
        if (!$this->hasTable($this->tables['approval_steps'])) {
            return true;
        }

        $assignments = $this->tables['assignments'];
        $assignment = $this->fetchOne(
            "SELECT status FROM {$assignments} WHERE brand_id = ? AND id = ? LIMIT 1",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $assignmentId)
        );
        $assignmentStatus = (string) ($assignment['status'] ?? '');
        if (!in_array($assignmentStatus, array('manager_submitted','hr_calibration'), true)) {
            return false;
        }

        $steps = $this->tables['approval_steps'];
        $row = $this->fetchOne(
            "SELECT status FROM {$steps} WHERE brand_id = ? AND assignment_id = ? AND step_key = 'department_head' ORDER BY id DESC LIMIT 1",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $assignmentId)
        );

        if (empty($row)) {
            return $assignmentStatus === 'manager_submitted';
        }

        return !in_array((string) ($row['status'] ?? 'pending'), array('approved','skipped'), true);
    }

protected function managementApprovalBlocksPublish($brandId, int $assignmentId): bool
    {
        if ($assignmentId <= 0) {
            return false;
        }
        // Missing approval schema must never soft-open publish.
        if (!$this->hasTable($this->tables['approval_steps'])) {
            return true;
        }
        $steps = $this->tables['approval_steps'];
        $row = $this->fetchOne(
            "SELECT status FROM {$steps} WHERE brand_id = ? AND assignment_id = ? AND step_key = 'management' ORDER BY id DESC LIMIT 1",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $assignmentId)
        );
        if (empty($row)) {
            return true;
        }
        return !in_array((string) ($row['status'] ?? 'pending'), array('approved','skipped'), true);
    }

protected function assertApprovalStepsTableReady(string $forAction): void
    {
        if ($this->hasTable($this->tables['approval_steps'])) {
            return;
        }
        throw new \RuntimeException(
            'Required appraisal approval table is missing (hrms_appraisal_approval_steps). Import database/hrms_appraisal_enterprise_workflow_schema.sql before ' . $forAction . '.'
        );
    }

protected function countRecommendationRecords($brandId, int $assignmentId): int
    {
        if (!$this->hasTable($this->tables['recommendations']) || $assignmentId <= 0) {
            return 0;
        }

        try {
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM {$this->tables['recommendations']} WHERE brand_id = ? AND assignment_id = ? AND status <> 'deleted'",
                array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $assignmentId)
            );
            return (int) ($row['total'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

protected function canManageApprovalDeskFromContext(array $context): bool
    {
        return $this->canManageDepartmentApprovalFromContext($context)
            || $this->canManageManagementApprovalFromContext($context)
            || $this->hasPermissionInContext($context, array('appraisals.calibration.manage'));
    }

protected function canManageDepartmentApprovalFromContext(array $context): bool
    {
        if ($this->hasAppraisalWorkflowAdminRoleFromContext($context)) {
            return true;
        }
        return $this->hasPermissionInContext($context, array(
            '*',
            'appraisals.approvals.manage',
            'appraisals.approvals.department.manage',
            'appraisals.manage',
        ));
    }

protected function canManageManagementApprovalFromContext(array $context): bool
    {
        if ($this->hasAppraisalWorkflowAdminRoleFromContext($context)) {
            return true;
        }
        return $this->hasPermissionInContext($context, array(
            '*',
            'appraisals.approvals.manage',
            'appraisals.approvals.management.manage',
            'appraisals.results.manage',
            'appraisals.results.publish',
            'appraisals.manage',
        ));
    }

protected function hasAppraisalWorkflowAdminRoleFromContext(array $context): bool
    {
        $roleKeys = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();
        $roleKey = strtolower(trim((string) ($context['role_key'] ?? '')));
        if ($roleKey !== '') {
            $roleKeys[] = $roleKey;
        }
        foreach ($roleKeys as $key) {
            $key = strtolower(trim((string) $key));
            if (in_array($key, array('admin', 'brand_admin', 'owner', 'hr', 'hr_admin', 'human_resources', 'super_admin', 'hrms_admin'), true)) {
                return true;
            }
        }
        return false;
    }

protected function countFinalResultLetters($brandId, int $finalResultId): int
{
    return (new \App\Models\HRMS\Appraisals\AppraisalResultModel())->countFinalResultLettersShared($brandId, $finalResultId);
}

protected function attendanceEvidenceForAssignment($brandId, int $assignmentId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $assignmentId = (int) $assignmentId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $assignmentId <= 0 || !$this->hasTable($this->tables['assignments']) || !$this->hasTable($this->tables['cycles'])) {
            return $this->emptyAttendanceEvidence('Attendance evidence is not available.');
        }

        try {
            $assignments = $this->tables['assignments'];
            $cycles = $this->tables['cycles'];
            $row = $this->fetchOne(
                "SELECT a.employee_user_id, c.review_period_start, c.review_period_end
                 FROM {$assignments} a
                 INNER JOIN {$cycles} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
                 WHERE a.brand_id = ? AND a.id = ? LIMIT 1",
                array($brandId, $assignmentId)
            );
            if (empty($row)) {
                return $this->emptyAttendanceEvidence('Assignment period was not found.');
            }
            return $this->attendanceEvidenceForUserPeriod(
                $brandId,
                (int) ($row['employee_user_id'] ?? 0),
                (string) ($row['review_period_start'] ?? ''),
                (string) ($row['review_period_end'] ?? '')
            );
        } catch (\Throwable $e) {
            return $this->emptyAttendanceEvidence($e->getMessage());
        }
    }

private function attendanceEvidenceForUserPeriod($brandId, int $userId, string $startDate, string $endDate): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId = (int) $userId;
        $startDate = $this->validDateOrNull($startDate) ?: '';
        $endDate = $this->validDateOrNull($endDate) ?: '';
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0 || $startDate === '' || $endDate === '') {
            return $this->emptyAttendanceEvidence('Attendance period is not configured for this cycle.');
        }

        if (!$this->hasTable($this->tables['daily_attendance'])) {
            return $this->attendanceEvidenceFromSnapshot($brandId, $userId, $startDate, $endDate);
        }

        $daily = $this->tables['daily_attendance'];
        $row = $this->fetchOne(
            "SELECT
                COUNT(*) AS total_days,
                SUM(CASE WHEN status NOT IN ('week_off','holiday') THEN 1 ELSE 0 END) AS working_days,
                SUM(CASE WHEN status IN ('present','late','half_day','work_from_home') THEN 1 ELSE 0 END) AS present_days,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late_days,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_days,
                SUM(CASE WHEN status = 'on_leave' THEN 1 ELSE 0 END) AS leave_days,
                SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) AS half_day_days,
                SUM(CASE WHEN status = 'missed_punch' THEN 1 ELSE 0 END) AS missed_punch_days,
                SUM(CASE WHEN status = 'week_off' THEN 1 ELSE 0 END) AS week_off_days,
                SUM(CASE WHEN status = 'holiday' THEN 1 ELSE 0 END) AS holiday_days,
                SUM(CASE WHEN is_manual = 1 THEN 1 ELSE 0 END) AS manual_days,
                SUM(CASE WHEN is_correction_applied = 1 THEN 1 ELSE 0 END) AS correction_days,
                SUM(work_minutes) AS work_minutes,
                SUM(overtime_minutes) AS overtime_minutes,
                SUM(late_minutes) AS late_minutes
             FROM {$daily}
             WHERE brand_id = ? AND user_id = ? AND attendance_date >= ? AND attendance_date <= ?",
            array($brandId, $userId, $startDate, $endDate)
        );

        $totalDays = (int) ($row['total_days'] ?? 0);
        if ($totalDays <= 0) {
            $fallback = $this->attendanceEvidenceFromSnapshot($brandId, $userId, $startDate, $endDate);
            if (!empty($fallback['has_data'])) { return $fallback; }
            return $this->emptyAttendanceEvidence('No attendance records found for this appraisal period.', $startDate, $endDate);
        }

        $workingDays = (int) ($row['working_days'] ?? 0);
        $presentDays = (int) ($row['present_days'] ?? 0);
        $lateDays = (int) ($row['late_days'] ?? 0);
        $absentDays = (int) ($row['absent_days'] ?? 0);
        $missedPunch = (int) ($row['missed_punch_days'] ?? 0);
        $manualDays = (int) ($row['manual_days'] ?? 0);
        $correctionDays = (int) ($row['correction_days'] ?? 0);
        $denom = $workingDays > 0 ? $workingDays : $totalDays;
        $attendancePct = $denom > 0 ? round(($presentDays / $denom) * 100, 2) : 0.0;
        $punctualityScore = $denom > 0 ? round(max(0, 100 - (($lateDays / $denom) * 100)), 2) : 0.0;
        $absenceScore = $denom > 0 ? round(max(0, 100 - (($absentDays / $denom) * 100)), 2) : 0.0;
        $punchAccuracy = $totalDays > 0 ? round(max(0, 100 - ((($missedPunch + $manualDays + $correctionDays) / $totalDays) * 100)), 2) : 0.0;
        $score = round(($attendancePct * 0.55) + ($punctualityScore * 0.20) + ($punchAccuracy * 0.15) + ($absenceScore * 0.10), 2);

        return array(
            'has_data' => true,
            'source' => 'daily_attendance',
            'period_start' => $startDate,
            'period_end' => $endDate,
            'period_label' => date('M d, Y', strtotime($startDate)) . ' – ' . date('M d, Y', strtotime($endDate)),
            'working_days' => $workingDays,
            'total_days' => $totalDays,
            'present_days' => $presentDays,
            'late_days' => $lateDays,
            'absent_days' => $absentDays,
            'leave_days' => (int) ($row['leave_days'] ?? 0),
            'half_day_days' => (int) ($row['half_day_days'] ?? 0),
            'missed_punch_days' => $missedPunch,
            'manual_days' => $manualDays,
            'correction_days' => $correctionDays,
            'week_off_days' => (int) ($row['week_off_days'] ?? 0),
            'holiday_days' => (int) ($row['holiday_days'] ?? 0),
            'work_hours' => round(((int) ($row['work_minutes'] ?? 0)) / 60, 1),
            'overtime_hours' => round(((int) ($row['overtime_minutes'] ?? 0)) / 60, 1),
            'late_hours' => round(((int) ($row['late_minutes'] ?? 0)) / 60, 1),
            'attendance_percentage' => $attendancePct,
            'punctuality_score' => $punctualityScore,
            'absence_score' => $absenceScore,
            'punch_accuracy_score' => $punchAccuracy,
            'attendance_evidence_score' => $score,
            'risk_level' => $score >= 85 ? 'healthy' : ($score >= 65 ? 'watch' : 'risk'),
            'message' => '',
        );
    }

private function attendanceEvidenceFromSnapshot($brandId, int $userId, string $startDate, string $endDate): array
    {
        if (!$this->hasTable($this->tables['snapshots'])) {
            return $this->emptyAttendanceEvidence('No attendance snapshot table available.', $startDate, $endDate);
        }
        try {
            $snapshots = $this->tables['snapshots'];
            $row = $this->fetchOne(
                "SELECT * FROM {$snapshots}
                 WHERE brand_id = ? AND user_id = ? AND period_start <= ? AND period_end >= ?
                 ORDER BY is_current DESC, period_end DESC, id DESC LIMIT 1",
                array($brandId, $userId, $endDate, $startDate)
            );
            if (empty($row)) {
                return $this->emptyAttendanceEvidence('No attendance snapshot found for this period.', $startDate, $endDate);
            }
            return array(
                'has_data' => true,
                'source' => 'leaderboard_snapshot',
                'period_start' => (string) ($row['period_start'] ?? $startDate),
                'period_end' => (string) ($row['period_end'] ?? $endDate),
                'period_label' => date('M d, Y', strtotime((string) ($row['period_start'] ?? $startDate))) . ' – ' . date('M d, Y', strtotime((string) ($row['period_end'] ?? $endDate))),
                'working_days' => (float) ($row['working_days'] ?? 0),
                'total_days' => (float) ($row['working_days'] ?? 0),
                'present_days' => (float) ($row['present_days'] ?? 0),
                'late_days' => (float) ($row['late_days'] ?? 0),
                'absent_days' => (float) ($row['absent_days'] ?? 0),
                'leave_days' => (float) ($row['leave_days'] ?? 0),
                'half_day_days' => 0,
                'missed_punch_days' => (float) ($row['missed_punch_days'] ?? 0),
                'manual_days' => (float) ($row['manual_entry_days'] ?? 0),
                'correction_days' => (float) ($row['correction_count'] ?? 0),
                'week_off_days' => (float) ($row['week_off_work_days'] ?? 0),
                'holiday_days' => (float) ($row['holiday_work_days'] ?? 0),
                'work_hours' => round(((int) ($row['total_work_minutes'] ?? 0)) / 60, 1),
                'overtime_hours' => round(((int) ($row['total_overtime_minutes'] ?? 0)) / 60, 1),
                'late_hours' => 0,
                'attendance_percentage' => (float) ($row['attendance_percentage'] ?? $row['attendance_score'] ?? 0),
                'punctuality_score' => (float) ($row['punctuality_score'] ?? 0),
                'absence_score' => (float) ($row['absence_score'] ?? 0),
                'punch_accuracy_score' => (float) ($row['punch_accuracy_score'] ?? 0),
                'attendance_evidence_score' => (float) ($row['performance_score'] ?? $row['attendance_score'] ?? 0),
                'risk_level' => ((float) ($row['performance_score'] ?? 0)) >= 85 ? 'healthy' : (((float) ($row['performance_score'] ?? 0)) >= 65 ? 'watch' : 'risk'),
                'message' => 'Using existing appraisal attendance snapshot.',
            );
        } catch (\Throwable $e) {
            return $this->emptyAttendanceEvidence($e->getMessage(), $startDate, $endDate);
        }
    }

private function emptyAttendanceEvidence(string $message = '', string $startDate = '', string $endDate = ''): array
    {
        return array(
            'has_data' => false,
            'source' => '',
            'period_start' => $startDate,
            'period_end' => $endDate,
            'period_label' => ($startDate !== '' && $endDate !== '') ? date('M d, Y', strtotime($startDate)) . ' – ' . date('M d, Y', strtotime($endDate)) : 'Review period',
            'working_days' => 0,
            'total_days' => 0,
            'present_days' => 0,
            'late_days' => 0,
            'absent_days' => 0,
            'leave_days' => 0,
            'half_day_days' => 0,
            'missed_punch_days' => 0,
            'manual_days' => 0,
            'correction_days' => 0,
            'week_off_days' => 0,
            'holiday_days' => 0,
            'work_hours' => 0,
            'overtime_hours' => 0,
            'late_hours' => 0,
            'attendance_percentage' => 0,
            'punctuality_score' => 0,
            'absence_score' => 0,
            'punch_accuracy_score' => 0,
            'attendance_evidence_score' => 0,
            'risk_level' => 'none',
            'message' => $message,
        );
    }

protected function canViewFinalResultsFromContext(array $context): bool
    {
        return $this->canViewAllResultsFromContext($context) || $this->canViewTeamResultsFromContext($context) || $this->canPublishResultsFromContext($context) || $this->hasPermissionInContext($context, array('appraisals.results.view', 'appraisals.results.view_own'));
    }

protected function canManageResultsFromContext(array $context): bool
    {
        return $this->canPublishResultsFromContext($context) || $this->hasPermissionInContext($context, array('appraisals.results.manage'));
    }

protected function canPublishResultsFromContext(array $context): bool
    {
        $roleKeys = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();
        $roleKey = strtolower(trim((string) ($context['role_key'] ?? '')));
        if ($roleKey !== '') { $roleKeys[] = $roleKey; }
        foreach ($roleKeys as $key) {
            $key = strtolower(trim((string) $key));
            if (in_array($key, array('admin','brand_admin','owner','hr','hr_admin','human_resources'), true)) { return true; }
        }
        return $this->hasPermissionInContext($context, array('*','appraisals.results.publish','appraisals.results.manage','appraisals.results.view_all'));
    }

protected function canViewAllResultsFromContext(array $context): bool
    {
        return $this->canPublishResultsFromContext($context) || $this->hasPermissionInContext($context, array('appraisals.results.view_all'));
    }

protected function canViewTeamResultsFromContext(array $context): bool
    {
        return $this->hasPermissionInContext($context, array('appraisals.results.view_team','appraisals.team_reviews.view','appraisals.team_reviews.manage'));
    }

private function hasPermissionInContext(array $context, array $keys): bool
    {
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        foreach ($keys as $key) { if (in_array($key, $permissions, true)) { return true; } }
        return false;
    }

protected function finalResultsScopeLabel(array $context): string
    {
        if ($this->canViewAllResultsFromContext($context)) { return 'All company results'; }
        if ($this->canViewTeamResultsFromContext($context)) { return 'My result and team published results'; }
        return 'My published / locked result';
    }

public function getAppraisalNotificationsData($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->hasTable($this->tables['notifications'])) {
            return $this->emptyAppraisalNotificationsData(false);
        }

        $limit = (int) ($filters['limit'] ?? 12);
        if ($limit <= 0) { $limit = 12; }
        if ($limit > 30) { $limit = 30; }
        $rows = $this->fetchAppraisalNotificationRows($brandId, $viewerUserId, $viewerContext, $limit);
        $unread = 0;
        foreach ($rows as $row) {
            if (empty($row['read_at'])) { $unread++; }
        }

        return array(
            'enabled' => true,
            'rows' => $rows,
            'unread_count' => $this->countUnreadAppraisalNotifications($brandId, $viewerUserId, $viewerContext),
            'visible_count' => count($rows),
            'can_view_hr_broadcasts' => $this->canPublishResultsFromContext($viewerContext) || $this->canManageResultsFromContext($viewerContext),
        );
    }

public function markAppraisalNotificationsRead($brandId, int $viewerUserId, array $payload, array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->hasTable($this->tables['notifications'])) {
            return $this->emptyAppraisalNotificationsData(false);
        }
        if ($viewerUserId <= 0) {
            throw new \RuntimeException('No HRMS user context is available for notification updates.');
        }

        $table = $this->tables['notifications'];
        $notificationId = (int) ($payload['notification_id'] ?? ($payload['id'] ?? 0));
        $markAll = !empty($payload['mark_all']);
        $now = date('Y-m-d H:i:s');
        $canManage = $this->canPublishResultsFromContext($viewerContext) || $this->canManageResultsFromContext($viewerContext);

        if ($markAll) {
            if ($canManage) {
                $sql = "UPDATE {$table} SET read_at = ?, updated_at = ? WHERE brand_id = ? AND read_at IS NULL AND (recipient_user_id = ? OR recipient_user_id IS NULL OR recipient_user_id = 0)";
                $this->executeAffectedStatement($sql, array($now, $now, $brandId, $viewerUserId));
            } else {
                $this->executeAffectedStatement("UPDATE {$table} SET read_at = ?, updated_at = ? WHERE brand_id = ? AND recipient_user_id = ? AND read_at IS NULL", array($now, $now, $brandId, $viewerUserId));
            }
        } elseif ($notificationId > 0) {
            if ($canManage) {
                $this->executeAffectedStatement("UPDATE {$table} SET read_at = ?, updated_at = ? WHERE brand_id = ? AND id = ? AND (recipient_user_id = ? OR recipient_user_id IS NULL OR recipient_user_id = 0)", array($now, $now, $brandId, $notificationId, $viewerUserId));
            } else {
                $this->executeAffectedStatement("UPDATE {$table} SET read_at = ?, updated_at = ? WHERE brand_id = ? AND id = ? AND recipient_user_id = ?", array($now, $now, $brandId, $notificationId, $viewerUserId));
            }
        }

        return $this->getAppraisalNotificationsData($brandId, $viewerUserId, array('limit' => 12), $viewerContext);
    }

protected function emptyAppraisalNotificationsData(bool $enabled = true): array
    {
        return array(
            'enabled' => $enabled,
            'rows' => array(),
            'unread_count' => 0,
            'visible_count' => 0,
            'can_view_hr_broadcasts' => false,
        );
    }

private function fetchAppraisalNotificationRows($brandId, int $viewerUserId, array $viewerContext, int $limit): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->hasTable($this->tables['notifications'])) {
            return array();
        }
        $table = $this->tables['notifications'];
        $params = array($brandId);
        $where = "brand_id = ?";
        $canManage = $this->canPublishResultsFromContext($viewerContext) || $this->canManageResultsFromContext($viewerContext);
        if ($viewerUserId > 0) {
            if ($canManage) {
                $where .= " AND (recipient_user_id = ? OR recipient_user_id IS NULL OR recipient_user_id = 0)";
                $params[] = $viewerUserId;
            } else {
                $where .= " AND recipient_user_id = ?";
                $params[] = $viewerUserId;
            }
        } elseif (!$canManage) {
            return array();
        }

        $limit = max(1, min(30, (int) $limit));
        $rows = $this->fetchAll("SELECT * FROM {$table} WHERE {$where} ORDER BY created_at DESC, id DESC LIMIT {$limit}", $params);
        foreach ($rows as $i => $row) {
            $rows[$i] = $this->formatAppraisalNotificationRow($row);
        }
        return $rows;
    }

private function countUnreadAppraisalNotifications($brandId, int $viewerUserId, array $viewerContext): int
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->hasTable($this->tables['notifications'])) {
            return 0;
        }
        $table = $this->tables['notifications'];
        $params = array($brandId);
        $where = "brand_id = ? AND read_at IS NULL";
        $canManage = $this->canPublishResultsFromContext($viewerContext) || $this->canManageResultsFromContext($viewerContext);
        if ($viewerUserId > 0) {
            if ($canManage) {
                $where .= " AND (recipient_user_id = ? OR recipient_user_id IS NULL OR recipient_user_id = 0)";
                $params[] = $viewerUserId;
            } else {
                $where .= " AND recipient_user_id = ?";
                $params[] = $viewerUserId;
            }
        } elseif (!$canManage) {
            return 0;
        }
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM {$table} WHERE {$where}", $params);
        return (int) ($row['total'] ?? 0);
    }

private function formatAppraisalNotificationRow(array $row): array
    {
        foreach (array('id','cycle_id','assignment_id','final_result_id','recipient_user_id','actor_user_id') as $key) {
            $row[$key] = !empty($row[$key]) ? (int) $row[$key] : 0;
        }
        $row['brand_id'] = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
        $row['notification_type'] = (string) ($row['notification_type'] ?? 'workflow');
        $row['notification_type_label'] = $this->labelText($row['notification_type']);
        $row['title'] = (string) ($row['title'] ?? 'Appraisal update');
        $row['message'] = (string) ($row['message'] ?? '');
        $row['action_url'] = (string) ($row['action_url'] ?? '');
        $row['payload'] = $this->decodeJsonArray($row['payload_json'] ?? null);
        foreach (array('read_at','created_at','updated_at') as $f) {
            $v = trim((string) ($row[$f] ?? ''));
            $row[$f . '_label'] = $v !== '' ? date('M d, Y h:i A', strtotime($v)) : 'Not set';
        }
        $row['is_read'] = !empty($row['read_at']);
        return $row;
    }

protected function notifyFinalResultEvent($brandId, int $actorUserId, array $detail, string $type, string $title, string $message, $recipientUserId = '__employee'): void
    {
        if (!$this->hasTable($this->tables['notifications'])) {
            return;
        }
        if ($recipientUserId === '__employee') {
            $recipientUserId = (int) ($detail['employee_user_id'] ?? 0);
        } elseif ($recipientUserId === null) {
            $recipientUserId = null;
        } else {
            $recipientUserId = (int) $recipientUserId;
        }
        $this->createAppraisalNotification($brandId, $recipientUserId, $actorUserId, $type, $title, $message, array(
            'cycle_id' => (int) ($detail['cycle_id'] ?? 0),
            'assignment_id' => (int) ($detail['assignment_id'] ?? 0),
            'final_result_id' => (int) ($detail['id'] ?? 0),
            'employee_user_id' => (int) ($detail['employee_user_id'] ?? 0),
            'employee_name' => (string) ($detail['employee_name'] ?? ''),
            'cycle_name' => (string) ($detail['cycle_name'] ?? ''),
            'status' => (string) ($detail['status'] ?? ''),
        ));
    }

protected function createAppraisalNotification($brandId, $recipientUserId, int $actorUserId, string $type, string $title, string $message, array $payload = []): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->hasTable($this->tables['notifications'])) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->dbInsertRow($this->tables['notifications'], array(
            'brand_id' => $brandId,
            'cycle_id' => !empty($payload['cycle_id']) ? (int) $payload['cycle_id'] : null,
            'assignment_id' => !empty($payload['assignment_id']) ? (int) $payload['assignment_id'] : null,
            'final_result_id' => !empty($payload['final_result_id']) ? (int) $payload['final_result_id'] : null,
            'recipient_user_id' => !empty($recipientUserId) ? (int) $recipientUserId : null,
            'actor_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'notification_type' => $this->cleanString($type, 80),
            'title' => $this->cleanString($title, 180),
            'message' => $this->cleanString($message, 2000),
            'action_url' => $this->appraisalNotificationActionUrl($payload),
            'payload_json' => $this->encodeJson($payload),
            'created_at' => $now,
            'updated_at' => $now,
        ));
    }

private function appraisalNotificationActionUrl(array $payload): string
    {
        $resultId = (int) ($payload['final_result_id'] ?? 0);
        if ($resultId > 0) {
            return '/index.php/hrms/admin#appraisal-final-results?result_id=' . $resultId;
        }
        $assignmentId = (int) ($payload['assignment_id'] ?? 0);
        if ($assignmentId > 0) {
            return '/index.php/hrms/admin#appraisal-approval-desk?assignment_id=' . $assignmentId;
        }
        return '/index.php/hrms/admin#appraisal-overview';
    }

protected function finalResultsSchemaStatus(): array
    {
        $missing = array();
        foreach (array('final_results','assignments','cycles','users','reviews','review_answers','calibrations') as $key) {
            if (!$this->hasTable($this->tables[$key])) { $missing[] = $this->tables[$key]; }
        }
        return array('schema_ready' => empty($missing), 'missing_tables' => $missing);
    }

protected function labelText($value): string
    {
        return ucwords(str_replace('_', ' ', trim((string) $value)));
    }
}
