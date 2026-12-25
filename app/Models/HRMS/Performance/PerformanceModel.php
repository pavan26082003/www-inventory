<?php

namespace App\Models\HRMS\Performance;

use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\Employees\EmployeeBaseModel;
use App\Services\HRMS\Employees\EmployeeJobAssignmentService;

/**
 * Persistence layer for Performance Management V1.
 * Additive and intentionally independent from legacy Appraisals V1.
 */
class PerformanceModel extends HRMSBaseModel
{
    private const PERIOD_TYPES = array('annual','quarterly','probation','internship','pip','contract','custom');
    private const PERIOD_STATUSES = array('draft','active','closed');
    private const WEIGHTING_MODES = array('equal','weighted');
    private const REVIEW_TYPES = array('annual','probation','internship','pip','contract','custom');
    private const REVIEW_STATUSES = array('draft','employee_review','manager_review','completed','finalized');
    private const RECOMMENDATION_TYPES = array(
        'increment','promotion','promotion_increment','bonus','role_change','esop','training','pip','recognition','no_action',
        'confirm_probation','extend_probation','do_not_confirm',
        'complete_internship','extend_internship','convert_intern','do_not_continue',
        'contract_renewal','extend_contract','convert_permanent','contract_non_renewal',
        'pip_completed','pip_extend','further_action','other'
    );
    private const OUTCOME_DECISIONS = array('approved','modified','rejected','returned');

    public function foundationStatus($brandId): array
    {
        $tables = array(
            'hrms_performance_periods',
            'hrms_performance_objectives',
            'hrms_performance_objective_updates',
            'hrms_performance_objective_verifications',
            'hrms_performance_bands',
            'hrms_performance_reviews',
            'hrms_performance_review_objectives',
            'hrms_performance_recommendations',
            'hrms_performance_outcomes',
            'hrms_performance_checkins',
            'hrms_performance_development',
            'hrms_performance_review_types',
            'hrms_performance_settings',
            'hrms_performance_kpis',
            'hrms_performance_kpi_updates',
            'hrms_performance_kpi_evidence',
            'hrms_performance_kpi_verifications',
            'hrms_performance_frameworks',
            'hrms_performance_framework_components',
            'hrms_performance_review_models',
            'hrms_performance_review_model_groups',
            'hrms_performance_component_reviewers',
            'hrms_performance_quarterly_reviews',
            'hrms_performance_quarterly_reviewers',
            'hrms_performance_quarterly_ratings',
            'hrms_performance_quarterly_component_snapshots',
            'hrms_performance_outcome_rules',
            'hrms_performance_appraisal_component_scores',
            'hrms_performance_appraisal_questions',
            'hrms_performance_appraisal_answers',
        );
        $status = array();
        $this->primeTableExists($tables);
        foreach ($tables as $table) {
            $status[$table] = $this->tableExists($table);
        }
        return array(
            'brand_id' => $brandId,
            'ready' => !in_array(false, $status, true),
            'tables' => $status,
        );
    }

    public function listPeriods($brandId, array $filters = array()): array
    {
        $where = 'brand_id=?';
        $params = array($brandId);
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '' && in_array($status, self::PERIOD_STATUSES, true)) {
            $where .= ' AND status=?';
            $params[] = $status;
        }
        $type = strtolower(trim((string) ($filters['period_type'] ?? '')));
        if ($type !== '' && in_array($type, self::PERIOD_TYPES, true)) {
            $where .= ' AND period_type=?';
            $params[] = $type;
        }
        return $this->fetchAll(
            "SELECT * FROM hrms_performance_periods WHERE {$where} ORDER BY start_date DESC,id DESC",
            $params
        );
    }

    public function getPeriod($brandId, int $periodId): array
    {
        return $this->fetchOne(
            'SELECT * FROM hrms_performance_periods WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $periodId)
        );
    }

    public function savePeriod($brandId, int $actorId, array $payload, int $periodId = 0): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Performance period name is required.');
        }
        $type = strtolower(trim((string) ($payload['period_type'] ?? 'annual')));
        if (!in_array($type, self::PERIOD_TYPES, true)) {
            throw new \InvalidArgumentException('Invalid performance period type.');
        }
        $weighting = strtolower(trim((string) ($payload['weighting_mode'] ?? 'equal')));
        if (!in_array($weighting, self::WEIGHTING_MODES, true)) {
            throw new \InvalidArgumentException('Invalid objective weighting mode.');
        }
        if ($weighting === 'weighted' && $this->tableExists('hrms_performance_settings') && empty($this->getSettings($brandId)['objective_weighting_enabled'])) {
            throw new \LogicException('Objective weighting is disabled in Performance settings.');
        }
        $status = strtolower(trim((string) ($payload['status'] ?? 'draft')));
        if (!in_array($status, self::PERIOD_STATUSES, true)) {
            throw new \InvalidArgumentException('Invalid performance period status.');
        }
        $start = $this->requireDate($payload['start_date'] ?? null, 'Start date');
        $end = $this->requireDate($payload['end_date'] ?? null, 'End date');
        if ($end < $start) {
            throw new \InvalidArgumentException('End date cannot be before start date.');
        }

        $data = array(
            'name' => $name,
            'description' => $this->nullIfEmpty($payload['description'] ?? ''),
            'period_type' => $type,
            'weighting_mode' => $weighting,
            'start_date' => $start,
            'end_date' => $end,
            'status' => $status,
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        );
        $old = array();
        if ($periodId > 0) {
            $old = $this->getPeriod($brandId, $periodId);
            if (empty($old)) {
                throw new \InvalidArgumentException('Performance period was not found.');
            }
            if (!$this->updateRows('hrms_performance_periods', $data, array('brand_id' => $brandId, 'id' => $periodId))) {
                throw new \RuntimeException('Unable to update performance period.');
            }
        } else {
            $data['brand_id'] = $brandId;
            $data['created_by_user_id'] = $actorId;
            $data['created_at'] = $this->now();
            $periodId = $this->insertRow('hrms_performance_periods', $data);
            if ($periodId <= 0) {
                throw new \RuntimeException('Unable to create performance period.');
            }
        }
        $row = $this->getPeriod($brandId, $periodId);
        $this->audit($brandId, $actorId, $periodId > 0 && !empty($old) ? 'performance.period.updated' : 'performance.period.created', 'hrms_performance_periods', $periodId, $old, $row);
        return $row;
    }

    public function employee($brandId, int $employeeId): array
    {
        return $this->fetchOne(
            "SELECT u.id,u.brand_id,u.display_name,u.employee_code,u.work_email,u.status,u.user_type,u.employment_type,u.employment_stage,u.joining_date,u.probation_end_date,u.contract_end_date,u.department_id,u.designation_id,
                    d.department_name,des.designation_name
             FROM hrms_users u
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=u.brand_id
             WHERE u.brand_id=? AND u.id=? LIMIT 1",
            array($brandId, $employeeId)
        );
    }

    public function listEmployees($brandId, int $limit = 500): array
    {
        $limit = $this->safeLimit($limit, 200, 1000);
        $rows = $this->fetchAll(
            "SELECT u.id,u.display_name,u.employee_code,u.work_email,u.employment_type,u.employment_stage,u.status,u.department_id,u.designation_id,
                    d.department_name,des.designation_name
             FROM hrms_users u
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=u.brand_id
             WHERE u.brand_id=? AND u.user_type IN ('employee','contractor') AND u.status='active'
             ORDER BY u.display_name ASC LIMIT {$limit}",
            array($brandId)
        );
        return $rows;
    }

    public function listDirectReports($brandId, int $managerId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $managerId <= 0) {
            return array();
        }
        return $this->fetchAll(
            "SELECT DISTINCT u.id,u.display_name,u.employee_code,u.employment_type,u.employment_stage,u.status,u.department_id,u.designation_id,
                    d.department_name,des.designation_name
             FROM hrms_users u
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=u.brand_id
             WHERE u.brand_id=? AND u.id<>? AND u.status='active'
               AND EXISTS(
                       SELECT 1
                   FROM hrms_employee_job_assignments ja
                   WHERE ja.brand_id=u.brand_id AND ja.user_id=u.id
                     AND ja.status='active' AND ja.reports_to_user_id=?
               )
             ORDER BY u.display_name ASC",
            array($brandId, $managerId, $managerId)
        );
    }

    public function isReportingManager($brandId, int $employeeId, int $managerId): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0 || $managerId <= 0 || $employeeId === $managerId) {
            return false;
        }
        $jobAssignment = $this->fetchOne(
            "SELECT 1 matched
             FROM hrms_employee_job_assignments ja
             INNER JOIN hrms_users manager ON manager.id=ja.reports_to_user_id AND manager.brand_id=ja.brand_id
             WHERE ja.brand_id=? AND ja.user_id=? AND ja.reports_to_user_id=?
               AND ja.status='active' AND manager.status='active'
             ORDER BY ja.effective_from DESC,ja.id DESC LIMIT 1",
            array($brandId, $employeeId, $managerId)
        );
        return !empty($jobAssignment);
    }

    public function reportingManagerId($brandId, int $employeeId): int
    {
        // Employee Master keeps the effective-dated reporting relationship in
        // the active job assignment. Department HOD is intentionally separate.
        $jobAssignment = $this->fetchOne(
            "SELECT ja.reports_to_user_id AS manager_id
             FROM hrms_employee_job_assignments ja
             INNER JOIN hrms_users manager ON manager.id=ja.reports_to_user_id AND manager.brand_id=ja.brand_id
             WHERE ja.brand_id=? AND ja.user_id=? AND ja.status='active'
               AND ja.reports_to_user_id IS NOT NULL AND manager.status='active'
             ORDER BY ja.effective_from DESC,ja.id DESC LIMIT 1",
            array($brandId, $employeeId)
        );
        return (int) ($jobAssignment['manager_id'] ?? 0);
    }

    public function activePeriod($brandId, string $preferredType = ''): array
    {
        $where = "brand_id=? AND status='active'";
        $params = array($brandId);
        if ($preferredType !== '' && in_array($preferredType, self::PERIOD_TYPES, true)) {
            $where .= ' AND period_type=?';
            $params[] = $preferredType;
        }
        return $this->fetchOne(
            "SELECT * FROM hrms_performance_periods WHERE {$where} ORDER BY (CURDATE() BETWEEN start_date AND end_date) DESC,start_date DESC,id DESC LIMIT 1",
            $params
        );
    }

    public function preferredPeriodType(array $employee): string
    {
        $stage = strtolower((string) ($employee['employment_stage'] ?? ''));
        $employmentType = strtolower((string) ($employee['employment_type'] ?? ''));
        if ($stage === 'probation') { return 'probation'; }
        if ($stage === 'intern' || $employmentType === 'intern') { return 'internship'; }
        if ($stage === 'contract_active' || $employmentType === 'contract') { return 'contract'; }
        return '';
    }

    public function activePeriodForEmployee($brandId, int $employeeId): array
    {
        $employee = $this->employee($brandId, $employeeId);
        $preferred = !empty($employee) ? $this->preferredPeriodType($employee) : '';
        $period = $preferred !== '' ? $this->activePeriod($brandId, $preferred) : array();
        return !empty($period) ? $period : $this->activePeriod($brandId);
    }

    public function listObjectives($brandId, int $employeeId, int $periodId = 0, bool $includeCancelled = false): array
    {
        $where = 'o.brand_id=? AND o.employee_id=?';
        $params = array($brandId, $employeeId);
        if ($periodId > 0) {
            $where .= ' AND o.performance_period_id=?';
            $params[] = $periodId;
        }
        if (!$includeCancelled) {
            $where .= " AND o.status<>'cancelled'";
        }
        return $this->fetchAll(
            "SELECT o.*,p.name AS period_name,p.period_type,p.weighting_mode,p.start_date AS period_start_date,p.end_date AS period_end_date,
                    m.display_name AS manager_name,
                    (SELECT COUNT(*) FROM hrms_performance_kpis k WHERE k.brand_id=o.brand_id AND k.kra_id=o.id AND k.status<>'cancelled') AS kpi_count,
                    (SELECT COUNT(*) FROM hrms_performance_kpis k WHERE k.brand_id=o.brand_id AND k.kra_id=o.id AND k.status='verified') AS verified_kpi_count,
                    (SELECT COUNT(*) FROM hrms_performance_kpis k WHERE k.brand_id=o.brand_id AND k.kra_id=o.id AND k.status='submitted') AS submitted_kpi_count
             FROM hrms_performance_objectives o
             LEFT JOIN hrms_performance_periods p ON p.id=o.performance_period_id AND p.brand_id=o.brand_id
             LEFT JOIN hrms_users m ON m.id=o.manager_id AND m.brand_id=o.brand_id
             WHERE {$where}
             ORDER BY COALESCE(o.due_date,p.end_date) ASC,o.id ASC",
            $params
        );
    }

    public function getObjective($brandId, int $objectiveId): array
    {
        return $this->fetchOne(
            "SELECT o.*,p.name AS period_name,p.period_type,p.weighting_mode,p.status AS period_status,p.start_date AS period_start_date,p.end_date AS period_end_date,
                    (SELECT COUNT(*) FROM hrms_performance_kpis k WHERE k.brand_id=o.brand_id AND k.kra_id=o.id AND k.status<>'cancelled') AS kpi_count,
                    (SELECT COUNT(*) FROM hrms_performance_kpis k WHERE k.brand_id=o.brand_id AND k.kra_id=o.id AND k.status='verified') AS verified_kpi_count
             FROM hrms_performance_objectives o
             LEFT JOIN hrms_performance_periods p ON p.id=o.performance_period_id AND p.brand_id=o.brand_id
             WHERE o.brand_id=? AND o.id=? LIMIT 1",
            array($brandId, $objectiveId)
        );
    }

    public function listObjectivesInTimeframe($brandId, int $employeeId, string $dateFrom, string $dateTo): array
    {
        return $this->fetchAll(
            "SELECT o.*,p.name AS period_name,p.period_type,p.weighting_mode,p.status AS period_status,
                    (SELECT COUNT(*) FROM hrms_performance_kpis k WHERE k.brand_id=o.brand_id AND k.kra_id=o.id AND k.status<>'cancelled') AS kpi_count,
                    (SELECT COUNT(*) FROM hrms_performance_kpis k WHERE k.brand_id=o.brand_id AND k.kra_id=o.id AND k.status='verified') AS verified_kpi_count
             FROM hrms_performance_objectives o
             LEFT JOIN hrms_performance_periods p ON p.id=o.performance_period_id AND p.brand_id=o.brand_id
             WHERE o.brand_id=? AND o.employee_id=? AND o.status<>'cancelled'
               AND DATE(COALESCE(o.start_date,o.created_at)) <= ?
               AND (
                    (o.status='completed' AND DATE(COALESCE(o.completed_at,o.last_verified_at,o.updated_at,o.created_at)) >= ?)
                    OR (o.status<>'completed' AND (o.due_date IS NULL OR DATE(o.due_date) >= ?))
               )
             ORDER BY DATE(COALESCE(o.start_date,o.created_at)),o.id",
            array($brandId,$employeeId,$dateTo,$dateFrom,$dateFrom)
        );
    }

    public function listCompletedObjectivesInTimeframe($brandId, int $employeeId, string $dateFrom, string $dateTo): array
    {
        $rows = $this->listObjectivesInTimeframe($brandId,$employeeId,$dateFrom,$dateTo);
        return array_values(array_filter($rows, static function(array $row) use ($dateFrom,$dateTo): bool {
            if ((string)($row['status'] ?? '') !== 'completed') { return false; }
            $completed = (string)($row['completed_at'] ?? $row['last_verified_at'] ?? $row['updated_at'] ?? $row['created_at'] ?? '');
            if ($completed === '') { return false; }
            $day = substr($completed,0,10);
            return $day >= $dateFrom && $day <= $dateTo;
        }));
    }

    public function saveObjective($brandId, int $actorId, int $employeeId, array $payload, int $objectiveId = 0): array
    {
        $employee = $this->employee($brandId, $employeeId);
        if (empty($employee)) {
            throw new \InvalidArgumentException('Employee was not found.');
        }
        $periodId = (int) ($payload['performance_period_id'] ?? 0);
        $period = $periodId > 0 ? $this->getPeriod($brandId, $periodId) : array();
        if ($periodId > 0 && empty($period)) {
            throw new \InvalidArgumentException('Performance period was not found.');
        }
        if ($periodId > 0 && (string) ($period['status'] ?? '') === 'closed') {
            throw new \LogicException('KRAs cannot be changed in a closed performance period.');
        }
        $title = trim((string) ($payload['title'] ?? ''));
        if ($title === '') {
            throw new \InvalidArgumentException('KRA title is required.');
        }
        $weight = null;
        if (array_key_exists('weight', $payload) && $payload['weight'] !== '' && $payload['weight'] !== null) {
            if (!is_numeric($payload['weight'])) {
                throw new \InvalidArgumentException('KRA weight must be numeric.');
            }
            $weight = round((float) $payload['weight'], 2);
            if ($weight <= 0 || $weight > 100) {
                throw new \InvalidArgumentException('KRA weight must be greater than 0 and no more than 100.');
            }
        }
        if ($periodId > 0 && (string) ($period['weighting_mode'] ?? 'equal') === 'weighted') {
            if ($weight === null) {
                throw new \InvalidArgumentException('A KRA weight is required in a weighted performance period.');
            }
            $weightRow = $this->fetchOne(
                "SELECT COALESCE(SUM(weight),0) total_weight FROM hrms_performance_objectives WHERE brand_id=? AND employee_id=? AND performance_period_id=? AND id<>? AND status<>'cancelled'",
                array($brandId, $employeeId, $periodId, $objectiveId)
            );
            if (round((float) ($weightRow['total_weight'] ?? 0) + $weight, 2) > 100.00) {
                throw new \LogicException('Weighted KRAs cannot exceed a total weight of 100%.');
            }
        }
        $startDate = $this->optionalDate($payload['start_date'] ?? null, 'KRA start date');
        $dueDate = $this->optionalDate($payload['due_date'] ?? null, 'KRA due date');
        if ($startDate !== null && $dueDate !== null && $dueDate < $startDate) {
            throw new \InvalidArgumentException('KRA due date cannot be before its start date.');
        }
        $managerId = (int) ($payload['manager_id'] ?? 0);
        if ($managerId <= 0) {
            $managerId = $this->reportingManagerId($brandId, $employeeId);
        }

        $old = array();
        $existingProgress = 0.0;
        $verification = 'pending';
        $verifiedProgress = null;
        if ($objectiveId > 0) {
            $old = $this->getObjective($brandId, $objectiveId);
            if (empty($old) || (int) ($old['employee_id'] ?? 0) !== $employeeId) {
                throw new \InvalidArgumentException('KRA was not found.');
            }
            if ((string) ($old['status'] ?? '') === 'completed') {
                throw new \LogicException('Completed KRAs are locked. Reopen workflow is not supported in this version.');
            }
            $existingProgress = (float) ($old['employee_progress'] ?? 0);
            $verification = (string) ($old['manager_verification_status'] ?? 'pending');
            $verifiedProgress = $old['manager_verified_progress'] ?? null;
        }

        $data = array(
            'performance_period_id' => $periodId > 0 ? $periodId : null,
            'employee_id' => $employeeId,
            'manager_id' => $managerId > 0 ? $managerId : null,
            'title' => $title,
            'description' => $this->nullIfEmpty($payload['description'] ?? ''),
            'start_date' => $startDate,
            'due_date' => $dueDate,
            'weight' => $weight,
            'employee_progress' => $existingProgress,
            'manager_verified_progress' => $verifiedProgress,
            'status' => $this->objectiveStatus($existingProgress),
            'manager_verification_status' => $verification,
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        );

        if ($objectiveId > 0) {
            if (!$this->updateRows('hrms_performance_objectives', $data, array('brand_id' => $brandId, 'id' => $objectiveId))) {
                throw new \RuntimeException('Unable to update KRA.');
            }
        } else {
            $data['brand_id'] = $brandId;
            $data['created_by_user_id'] = $actorId;
            $data['created_at'] = $this->now();
            $objectiveId = $this->insertRow('hrms_performance_objectives', $data);
            if ($objectiveId <= 0) {
                throw new \RuntimeException('Unable to create KRA.');
            }
        }
        $row = $this->getObjective($brandId, $objectiveId);
        $this->audit($brandId, $actorId, empty($old) ? 'performance.objective.created' : 'performance.objective.updated', 'hrms_performance_objectives', $objectiveId, $old, $row);
        return $row;
    }

    /**
     * Create one KRA together with its initial KPI set in a single transaction.
     * Existing objective storage is preserved; user-facing terminology is KRA.
     */
    public function saveKraWithKpis($brandId, int $actorId, int $employeeId, array $payload): array
    {
        $startDate = trim((string) ($payload['start_date'] ?? ''));
        $dueDate = trim((string) ($payload['due_date'] ?? ''));
        if ($startDate === '' || $dueDate === '') {
            throw new \InvalidArgumentException('KRA start date and due date are required.');
        }
        if ($dueDate < $startDate) {
            throw new \InvalidArgumentException('KRA due date cannot be before its start date.');
        }
        $kpis = isset($payload['kpis']) && is_array($payload['kpis']) ? array_values($payload['kpis']) : array();
        if (empty($kpis)) {
            throw new \InvalidArgumentException('Add at least one KPI before creating the KRA.');
        }

        $clean = array();
        $weightedCount = 0;
        $weightTotal = 0.0;
        foreach ($kpis as $index => $row) {
            if (!is_array($row)) {
                throw new \InvalidArgumentException('Invalid KPI definition.');
            }
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                throw new \InvalidArgumentException('KPI ' . ($index + 1) . ' title is required.');
            }
            $target = trim((string) ($row['target_text'] ?? ''));
            if ($target === '') {
                throw new \InvalidArgumentException('KPI ' . ($index + 1) . ' target / expected result is required.');
            }
            if (trim((string) ($row['due_date'] ?? '')) === '') {
                throw new \InvalidArgumentException('KPI ' . ($index + 1) . ' due date is required.');
            }
            if (array_key_exists('weight', $row) && $row['weight'] !== '' && $row['weight'] !== null) {
                if (!is_numeric($row['weight'])) {
                    throw new \InvalidArgumentException('KPI weights must be numeric.');
                }
                $w = round((float) $row['weight'], 2);
                if ($w <= 0 || $w > 100) {
                    throw new \InvalidArgumentException('Each KPI weight must be greater than 0 and no more than 100%.');
                }
                $row['weight'] = $w;
                $weightedCount++;
                $weightTotal += $w;
            } else {
                $row['weight'] = null;
            }
            $clean[] = $row;
        }
        if ($weightedCount > 0 && $weightedCount !== count($clean)) {
            throw new \InvalidArgumentException('Either weight every KPI or leave all KPI weights blank for equal weighting.');
        }
        if ($weightedCount === count($clean) && abs(round($weightTotal, 2) - 100.0) >= 0.01) {
            throw new \InvalidArgumentException('Weighted KPI values must total exactly 100%.');
        }

        if (!$this->db->begin_transaction()) {
            throw new \RuntimeException('Unable to start KRA transaction.');
        }
        try {
            $kra = $this->saveObjective($brandId, $actorId, $employeeId, $payload, 0);
            $saved = array();
            foreach ($clean as $row) {
                $saved[] = $this->saveKpi($brandId, $actorId, (int) $kra['id'], $row, 0);
            }
            $kra = $this->syncKraFromKpis($brandId, $actorId, (int) $kra['id']);
            $summary = $this->kraKpiSummary($brandId, (int) $kra['id']);
            $this->db->commit();
            return array('kra' => $kra, 'kpis' => $saved, 'summary' => $summary);
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function cancelObjective($brandId, int $actorId, int $objectiveId, string $reason = ''): array
    {
        $old = $this->getObjective($brandId, $objectiveId);
        if (empty($old)) {
            throw new \InvalidArgumentException('KRA was not found.');
        }
        if ((string) ($old['period_status'] ?? '') === 'closed' || (string) ($old['status'] ?? '') === 'completed') {
            throw new \LogicException('Completed KRAs and KRAs in a closed period cannot be cancelled.');
        }
        $this->updateRows('hrms_performance_objectives', array(
            'status' => 'cancelled',
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $objectiveId));
        $row = $this->getObjective($brandId, $objectiveId);
        $newData = $row;
        if ($reason !== '') {
            $newData['cancellation_reason'] = $reason;
        }
        $this->audit($brandId, $actorId, 'performance.objective.cancelled', 'hrms_performance_objectives', $objectiveId, $old, $newData);
        return $row;
    }

    public function recordProgress($brandId, int $actorId, int $objectiveId, float $progress, string $comment = '', ?string $evidenceReference = null): array
    {
        $objective = $this->getObjective($brandId, $objectiveId);
        if (empty($objective)) {
            throw new \InvalidArgumentException('KRA was not found.');
        }
        if ((string) ($objective['period_status'] ?? '') === 'closed' || in_array((string) ($objective['status'] ?? ''), array('completed','cancelled'), true)) {
            throw new \LogicException('This KRA is no longer open for progress updates.');
        }
        $progress = $this->normalizeProgress($progress);
        $now = $this->now();
        $updateId = $this->insertRow('hrms_performance_objective_updates', array(
            'brand_id' => $brandId,
            'objective_id' => $objectiveId,
            'employee_id' => (int) $objective['employee_id'],
            'progress' => $progress,
            'comment' => $this->nullIfEmpty($comment),
            'evidence_reference' => $this->nullIfEmpty($evidenceReference ?? ''),
            'updated_by_user_id' => $actorId,
            'created_at' => $now,
        ));
        if ($updateId <= 0) {
            throw new \RuntimeException('Unable to save objective progress.');
        }
        $this->updateRows('hrms_performance_objectives', array(
            'employee_progress' => $progress,
            'status' => $this->objectiveStatus($progress),
            'manager_verified_progress' => null,
            'manager_verification_status' => 'pending',
            'last_progress_at' => $now,
            'updated_by_user_id' => $actorId,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $objectiveId));
        $row = $this->getObjective($brandId, $objectiveId);
        $this->audit($brandId, $actorId, 'performance.objective.progress_updated', 'hrms_performance_objectives', $objectiveId, $objective, $row);
        return array('objective' => $row, 'update_id' => $updateId);
    }

    public function verifyProgress($brandId, int $managerId, int $objectiveId, float $verifiedProgress, string $comment = ''): array
    {
        $objective = $this->getObjective($brandId, $objectiveId);
        if (empty($objective)) {
            throw new \InvalidArgumentException('KRA was not found.');
        }
        if ((string) ($objective['period_status'] ?? '') === 'closed' || in_array((string) ($objective['status'] ?? ''), array('completed','cancelled'), true)) {
            throw new \LogicException('This KRA is no longer open for verification.');
        }
        $verifiedProgress = $this->normalizeProgress($verifiedProgress);
        $reported = $this->normalizeProgress((float) ($objective['employee_progress'] ?? 0));
        $status = abs($verifiedProgress - $reported) < 0.01 ? 'verified' : 'adjusted';
        $now = $this->now();
        $verificationId = $this->insertRow('hrms_performance_objective_verifications', array(
            'brand_id' => $brandId,
            'objective_id' => $objectiveId,
            'manager_id' => $managerId,
            'employee_reported_progress' => $reported,
            'verified_progress' => $verifiedProgress,
            'verification_status' => $status,
            'comment' => $this->nullIfEmpty($comment),
            'reviewed_at' => $now,
            'created_at' => $now,
        ));
        if ($verificationId <= 0) {
            throw new \RuntimeException('Unable to verify objective progress.');
        }
        $this->updateRows('hrms_performance_objectives', array(
            'manager_verified_progress' => $verifiedProgress,
            'manager_verification_status' => $status,
            'last_verified_at' => $now,
            'updated_by_user_id' => $managerId,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $objectiveId));
        $row = $this->getObjective($brandId, $objectiveId);
        $this->audit($brandId, $managerId, 'performance.objective.verified', 'hrms_performance_objectives', $objectiveId, $objective, $row);
        return array('objective' => $row, 'verification_id' => $verificationId);
    }

    public function objectiveHistory($brandId, int $objectiveId): array
    {
        return array(
            'updates' => $this->fetchAll(
                'SELECT * FROM hrms_performance_objective_updates WHERE brand_id=? AND objective_id=? ORDER BY id DESC',
                array($brandId, $objectiveId)
            ),
            'verifications' => $this->fetchAll(
                'SELECT v.*,u.display_name AS manager_name FROM hrms_performance_objective_verifications v LEFT JOIN hrms_users u ON u.id=v.manager_id AND u.brand_id=v.brand_id WHERE v.brand_id=? AND v.objective_id=? ORDER BY v.id DESC',
                array($brandId, $objectiveId)
            ),
        );
    }

    public function listBands($brandId, bool $activeOnly = true): array
    {
        $this->ensureDefaultBands($brandId, 0);
        $where = 'brand_id=?';
        if ($activeOnly) {
            $where .= ' AND is_active=1';
        }
        return $this->fetchAll(
            "SELECT * FROM hrms_performance_bands WHERE {$where} ORDER BY min_score DESC,sort_order ASC,id ASC",
            array($brandId)
        );
    }

    public function saveBand($brandId, int $actorId, array $payload, int $bandId = 0): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Performance band name is required.');
        }
        if (!is_numeric($payload['min_score'] ?? null) || !is_numeric($payload['max_score'] ?? null)) {
            throw new \InvalidArgumentException('Performance band minimum and maximum scores are required.');
        }
        $min = round((float) $payload['min_score'], 2);
        $max = round((float) $payload['max_score'], 2);
        if ($min < 0 || $max > 100 || $min > $max) {
            throw new \InvalidArgumentException('Performance band range must be between 0 and 100 and minimum cannot exceed maximum.');
        }
        $overlap = $this->fetchOne(
            'SELECT id,name FROM hrms_performance_bands WHERE brand_id=? AND is_active=1 AND id<>? AND NOT (max_score < ? OR min_score > ?) LIMIT 1',
            array($brandId, $bandId, $min, $max)
        );
        if (!empty($overlap)) {
            throw new \LogicException('Performance band overlaps with ' . (string) ($overlap['name'] ?? 'an existing band') . '.');
        }
        $old = $bandId > 0 ? $this->fetchOne('SELECT * FROM hrms_performance_bands WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $bandId)) : array();
        if ($bandId > 0 && empty($old)) {
            throw new \InvalidArgumentException('Performance band was not found.');
        }
        $data = array(
            'name' => $name,
            'min_score' => $min,
            'max_score' => $max,
            'sort_order' => (int) ($payload['sort_order'] ?? 0),
            'is_active' => array_key_exists('is_active', $payload) ? (!empty($payload['is_active']) ? 1 : 0) : 1,
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        );
        if ($bandId > 0) {
            $this->updateRows('hrms_performance_bands', $data, array('brand_id' => $brandId, 'id' => $bandId));
        } else {
            $data['brand_id'] = $brandId;
            $data['created_by_user_id'] = $actorId;
            $data['created_at'] = $this->now();
            $bandId = $this->insertRow('hrms_performance_bands', $data);
        }
        if ($bandId <= 0) {
            throw new \RuntimeException('Unable to save performance band.');
        }
        $row = $this->fetchOne('SELECT * FROM hrms_performance_bands WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $bandId));
        $this->audit($brandId, $actorId, empty($old) ? 'performance.band.created' : 'performance.band.updated', 'hrms_performance_bands', $bandId, $old, $row);
        return $row;
    }

    public function resolveBand($brandId, float $score): array
    {
        $this->ensureDefaultBands($brandId, 0);
        return $this->fetchOne(
            'SELECT * FROM hrms_performance_bands WHERE brand_id=? AND is_active=1 AND ? BETWEEN min_score AND max_score ORDER BY min_score DESC,id ASC LIMIT 1',
            array($brandId, round($score, 2))
        );
    }

    public function ensureDefaultBands($brandId, int $actorId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_performance_bands')) {
            return;
        }
        static $checkedBands = array();
        $checkKey = (string) $brandId;
        if (isset($checkedBands[$checkKey])) { return; }
        $count = $this->fetchOne('SELECT COUNT(*) total FROM hrms_performance_bands WHERE brand_id=?', array($brandId));
        if ((int) ($count['total'] ?? 0) > 0) {
            $checkedBands[$checkKey] = true;
            return;
        }
        $defaults = array(
            array('Outstanding', 90.00, 100.00, 1),
            array('Exceeds Expectations', 80.00, 89.99, 2),
            array('Meets Expectations', 70.00, 79.99, 3),
            array('Needs Improvement', 60.00, 69.99, 4),
            array('Unsatisfactory', 0.00, 59.99, 5),
        );
        foreach ($defaults as $item) {
            $this->insertRow('hrms_performance_bands', array(
                'brand_id' => $brandId,
                'name' => $item[0],
                'min_score' => $item[1],
                'max_score' => $item[2],
                'sort_order' => $item[3],
                'is_active' => 1,
                'created_by_user_id' => $actorId > 0 ? $actorId : null,
                'updated_by_user_id' => $actorId > 0 ? $actorId : null,
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ));
        }
    }

    public function listReviews($brandId, int $employeeId = 0, int $managerId = 0, string $status = ''): array
    {
        $where = 'r.brand_id=?';
        $params = array($brandId);
        if ($employeeId > 0) {
            $where .= ' AND r.employee_id=?';
            $params[] = $employeeId;
        }
        if ($managerId > 0) {
            $where .= ' AND r.manager_id=?';
            $params[] = $managerId;
        }
        if ($status !== '' && in_array($status, self::REVIEW_STATUSES, true)) {
            $where .= ' AND r.status=?';
            $params[] = $status;
        }
        $progress = '';
        if ($this->tableExists('hrms_performance_appraisal_reviewer_assignments')) {
            $progress = ",
                (SELECT COUNT(*) FROM hrms_performance_appraisal_reviewer_assignments a WHERE a.brand_id=r.brand_id AND a.review_id=r.id AND a.reviewer_type='peer' AND a.status NOT IN ('replaced','cancelled')) AS peer_assigned,
                (SELECT COUNT(*) FROM hrms_performance_appraisal_reviewer_assignments a WHERE a.brand_id=r.brand_id AND a.review_id=r.id AND a.reviewer_type='peer' AND a.status='submitted') AS peer_submitted,
                (SELECT COUNT(*) FROM hrms_performance_appraisal_reviewer_assignments a WHERE a.brand_id=r.brand_id AND a.review_id=r.id AND a.reviewer_type='hod' AND a.status NOT IN ('replaced','cancelled')) AS hod_assigned,
                (SELECT COUNT(*) FROM hrms_performance_appraisal_reviewer_assignments a WHERE a.brand_id=r.brand_id AND a.review_id=r.id AND a.reviewer_type='hod' AND a.status='submitted') AS hod_submitted,
                (SELECT COUNT(*) FROM hrms_performance_appraisal_reviewer_assignments a WHERE a.brand_id=r.brand_id AND a.review_id=r.id AND a.reviewer_type='manager' AND a.status NOT IN ('replaced','cancelled')) AS manager_assigned,
                (SELECT COUNT(*) FROM hrms_performance_appraisal_reviewer_assignments a WHERE a.brand_id=r.brand_id AND a.review_id=r.id AND a.reviewer_type='manager' AND a.status='submitted') AS manager_submitted,
                (SELECT COUNT(*) FROM hrms_performance_appraisal_reviewer_assignments a WHERE a.brand_id=r.brand_id AND a.review_id=r.id AND a.reviewer_type='hr' AND a.status NOT IN ('replaced','cancelled')) AS hr_assigned,
                (SELECT COUNT(*) FROM hrms_performance_appraisal_reviewer_assignments a WHERE a.brand_id=r.brand_id AND a.review_id=r.id AND a.reviewer_type='hr' AND a.status='submitted') AS hr_submitted";
        }
        return $this->fetchAll(
            "SELECT r.*,u.display_name AS employee_name,u.employee_code,u.employment_stage,d.department_name,des.designation_name,p.name AS period_name,p.period_type,p.weighting_mode,f.name AS appraisal_cycle_name,m.display_name AS manager_name{$progress}
             FROM hrms_performance_reviews r
             INNER JOIN hrms_users u ON u.id=r.employee_id AND u.brand_id=r.brand_id
             LEFT JOIN hrms_performance_periods p ON p.id=r.performance_period_id AND p.brand_id=r.brand_id
             LEFT JOIN hrms_performance_frameworks f ON f.id=r.framework_id AND f.brand_id=r.brand_id
             LEFT JOIN hrms_users m ON m.id=r.manager_id AND m.brand_id=r.brand_id
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=u.brand_id
             WHERE {$where} ORDER BY COALESCE(r.finalized_at,r.manager_completed_at,r.opened_at,r.created_at) DESC,r.id DESC",
            $params
        );
    }

    public function getReview($brandId, int $reviewId): array
    {
        $row = $this->fetchOne(
            "SELECT r.*,u.display_name AS employee_name,u.employee_code,u.employment_stage,p.name AS period_name,p.period_type,p.weighting_mode,m.display_name AS manager_name,f.name AS appraisal_cycle_name
             FROM hrms_performance_reviews r
             INNER JOIN hrms_users u ON u.id=r.employee_id AND u.brand_id=r.brand_id
             LEFT JOIN hrms_performance_periods p ON p.id=r.performance_period_id AND p.brand_id=r.brand_id
             LEFT JOIN hrms_performance_frameworks f ON f.id=r.framework_id AND f.brand_id=r.brand_id
             LEFT JOIN hrms_users m ON m.id=r.manager_id AND m.brand_id=r.brand_id
             WHERE r.brand_id=? AND r.id=? LIMIT 1",
            array($brandId, $reviewId)
        );
        if (!empty($row)) {
            $row['objectives_snapshot'] = $this->fetchAll('SELECT * FROM hrms_performance_review_objectives WHERE brand_id=? AND review_id=? ORDER BY id ASC', array($brandId, $reviewId));
            $row['appraisal_components'] = $this->listAppraisalComponentScores($brandId, $reviewId);
            $row['appraisal_questions'] = !empty($row['framework_id']) ? $this->listAppraisalQuestions($brandId, (int) $row['framework_id']) : array();
            $row['appraisal_answers'] = $this->listAppraisalAnswers($brandId, $reviewId);
            $row['recommendations'] = $this->listRecommendations($brandId, $reviewId);
            $row['outcomes'] = $this->listOutcomes($brandId, $reviewId, 0);
        }
        return $row;
    }

    protected function appraisalHrVerifierId($brandId, int $employeeId, int $managerId = 0, int $hodId = 0): int
    {
        $excluded = array_values(array_unique(array_filter(array($employeeId,$managerId,$hodId), static function($id){ return (int)$id > 0; })));
        $whereExclude = '';
        $params = array($brandId);
        if (!empty($excluded)) {
            $whereExclude = ' AND u.id NOT IN ('.implode(',',array_fill(0,count($excluded),'?')).')';
            foreach ($excluded as $id) { $params[] = (int)$id; }
        }
        $row = $this->fetchOne(
            "SELECT u.id,MIN(CASE WHEN r.role_key='hr' THEN 0 ELSE 1 END) role_priority
             FROM hrms_user_roles ur
             INNER JOIN hrms_roles r ON r.id=ur.role_id
             INNER JOIN hrms_users u ON u.id=ur.user_id AND u.brand_id=?
             WHERE u.status='active' AND r.role_key IN ('hr','admin'){$whereExclude}
             GROUP BY u.id
             ORDER BY role_priority ASC,u.id ASC
             LIMIT 1",
            $params
        );
        if (!empty($row['id'])) { return (int)$row['id']; }

        // Compatibility fallback: if the only authorized verifier also holds another
        // role in this small/demo organization, still freeze a named HR/Admin instead
        // of creating a shared NULL-reviewer queue.
        $row = $this->fetchOne(
            "SELECT u.id,MIN(CASE WHEN r.role_key='hr' THEN 0 ELSE 1 END) role_priority
             FROM hrms_user_roles ur
             INNER JOIN hrms_roles r ON r.id=ur.role_id
             INNER JOIN hrms_users u ON u.id=ur.user_id AND u.brand_id=?
             WHERE u.status='active' AND r.role_key IN ('hr','admin')
             GROUP BY u.id
             ORDER BY role_priority ASC,u.id ASC
             LIMIT 1",
            array($brandId)
        );
        return (int)($row['id'] ?? 0);
    }

    /**
     * Person who answers a review section when Employee Master has no manager,
     * department head, or peer. Department Head is preferred, then HR.
     */
    protected function appraisalCoverReviewerId($brandId, int $employeeId, int $managerId, int $hodId): int
    {
        if ($hodId > 0 && $hodId !== $employeeId) {
            return $hodId;
        }
        if ($managerId > 0 && $managerId !== $employeeId) {
            return $managerId;
        }
        $hrId = $this->appraisalHrVerifierId($brandId, $employeeId, $managerId, $hodId);
        if ($hrId > 0 && $hrId !== $employeeId) {
            return $hrId;
        }
        return 0;
    }

    public function actorMayCoverAppraisal($brandId, int $actorId, int $reviewId, int $employeeId): bool
    {
        if ($actorId <= 0 || $actorId === $employeeId) {
            return false;
        }
        $hrId = $this->appraisalHrVerifierId($brandId, $employeeId, 0, 0);
        if ($hrId > 0 && $hrId === $actorId) {
            return true;
        }
        if ($reviewId <= 0 || !$this->tableExists('hrms_performance_appraisal_reviewer_assignments')) {
            return false;
        }
        $row = $this->fetchOne(
            "SELECT id FROM hrms_performance_appraisal_reviewer_assignments
             WHERE brand_id=? AND review_id=? AND reviewer_employee_id=?
               AND reviewer_type IN ('hod','hr','manager')
               AND status NOT IN ('replaced','cancelled')
             LIMIT 1",
            array($brandId, $reviewId, $actorId)
        );
        return !empty($row);
    }

    /**
     * Read-only launch preview. Uses exactly the Employee Master reviewer resolution
     * and peer selection that initializeAppraisalWorkflow() will freeze on launch.
     * This returns only reviewer names/codes to authorized managing users (the API
     * enforces employee scope). No private reviewer answers are exposed.
     */
    public function appraisalReviewerLaunchPreview($brandId, int $employeeId, int $frameworkId): array
    {
        $framework = $frameworkId > 0 ? $this->getFramework($brandId, $frameworkId) : array();
        $issues = $this->appraisalLaunchIssues($brandId, $employeeId, $frameworkId, 0);
        $employee = $this->employee($brandId, $employeeId);
        $policy = !empty($framework['id']) ? $this->frameworkReviewerPolicy($brandId, (int) $framework['id']) : array();
        $managerId = !empty($employee) ? $this->reportingManagerId($brandId, $employeeId) : 0;
        $hodId = !empty($employee) ? $this->appraisalDepartmentHeadId($brandId, $employeeId) : 0;
        $peerPool = !empty($employee) ? $this->appraisalPeerPool($brandId, $employee, $managerId, $hodId, $policy) : array();
        $hrMode=(string)($policy['hr_verifier_mode']??'assigned');
        $preferred=(int)($policy['hr_default_verifier_id']??0);
        $hrId=0;
        if(!empty($policy['hr_verification_required'])&&!empty($employee)&&$hrMode!=='shared'){
            $hrId=$preferred>0 && $preferred!==$employeeId && $this->isEligibleHrVerifier($brandId,$preferred)
                ?$preferred:$this->appraisalHrVerifierId($brandId,$employeeId,$managerId,$hodId);
        }
        $name = function (int $id) use ($brandId): array {
            if ($id <= 0) { return array('id'=>0, 'name'=>'Not assigned', 'employee_code'=>''); }
            $row = $this->employee($brandId, $id);
            return array('id'=>$id, 'name'=>(string) ($row['display_name'] ?? 'Not assigned'),
                'employee_code'=>(string) ($row['employee_code'] ?? ''));
        };
        $peers = array();
        foreach ($peerPool as $peer) {
            $peers[] = array('id'=>(int) ($peer['id'] ?? 0),
                'name'=>(string) ($peer['display_name'] ?? ''),
                'employee_code'=>(string) ($peer['employee_code'] ?? ''));
        }
        $warnings = array();
        if ($managerId <= 0 || $managerId === $employeeId) {
            $warnings[] = 'No reporting manager is available. Department Head or HR will answer that section.';
        }
        if ($hodId <= 0 || $hodId === $employeeId) {
            $warnings[] = 'No department head is available. HR will answer that section.';
        }
        if (count($peerPool) < max(1, (int) ($policy['peer_minimum'] ?? 1))) {
            $warnings[] = 'Fewer peers are available than the old minimum. Launch still continues, and Department Head or HR can complete the peer section.';
        }
        if ($managerId > 0 && $managerId === $hodId) {
            $warnings[] = 'Reporting Manager and HOD are the same employee; that reviewer will receive two separate assigned reviews.';
        }
        if ($hrId > 0 && in_array($hrId, array($employeeId, $managerId, $hodId), true)) {
            $warnings[] = 'The HR verifier also has another appraisal role. Confirm this assignment before launch.';
        }
        return array(
            'ready'=>empty($issues), 'issues'=>$issues, 'warnings'=>$warnings,
            'employee'=>$name($employeeId),
            'framework'=>array('id'=>(int) ($framework['id'] ?? 0),
                'name'=>(string) ($framework['name'] ?? ''),
                'evaluation_from'=>(string) ($framework['evaluation_from'] ?? ''),
                'evaluation_to'=>(string) ($framework['evaluation_to'] ?? ''),
                'review_deadline'=>(string) ($framework['review_deadline'] ?? '')),
            'reviewers'=>array('manager'=>$name($managerId), 'hod'=>$name($hodId),
                'peers'=>$peers, 'hr'=>$hrMode==='shared'&& !empty($policy['hr_verification_required']) ? array('id'=>0,'name'=>'Shared HR queue','employee_code'=>'') : $name($hrId)),
            'peer_minimum'=>max(1, (int) ($policy['peer_minimum'] ?? 3)),
            'peer_target'=>max(1, (int) ($policy['peer_target'] ?? 5)),
            'hr_verification_required'=>!empty($policy['hr_verification_required']),
            'hr_verifier_mode'=>$hrMode,
        );
    }

    public function appraisalLaunchIssues($brandId, int $employeeId, int $frameworkId, int $periodId): array
    {
        $issues = array();
        if (!$this->tableExists('hrms_performance_appraisal_reviewer_assignments')) {
            $issues[] = array('code'=>'reviewer_schema_missing','label'=>'Reviewer Storage Missing',
                'detail'=>'Install the Appraisal reviewer-assignment tables before launching reviews.');
        }
        $framework = $frameworkId > 0 ? $this->getFramework($brandId, $frameworkId) : array();
        if (empty($framework) || (string) ($framework['purpose'] ?? '') !== 'appraisal' || (string) ($framework['status'] ?? '') !== 'active') {
            $issues[] = array('code'=>'framework_incomplete','label'=>'Framework Incomplete','detail'=>'No active Appraisal framework is configured.');
            return $issues;
        }
        $from = (string) ($framework['evaluation_from'] ?? '');
        $to = (string) ($framework['evaluation_to'] ?? '');
        $start = (string) ($framework['review_start'] ?? '');
        $deadline = (string) ($framework['review_deadline'] ?? '');
        if ($from === '' || $to === '' || $to < $from || $start === '' || $deadline === '' || $deadline < $start) {
            $issues[] = array('code'=>'timeframe_incomplete','label'=>'Cycle & Timeframe Incomplete','detail'=>'Configure valid evaluation and review dates for this Appraisal cycle.');
        }
        $questions = is_array($framework['questions'] ?? null) ? $framework['questions'] : array();
        $missingRoles = array();
        foreach (array('team_cooperation'=>'Peer Review','learning'=>'Learning / New Skills (Reporting Manager)','manager_rating'=>'HOD Review') as $key => $label) {
            $hasRating = false;
            foreach ($questions as $question) {
                if ((string) ($question['component_key'] ?? $question['section_key'] ?? '') === $key
                    && (string) ($question['question_type'] ?? '') === 'rating'
                    && empty($question['employee_required'])) {
                    $hasRating = true;
                    break;
                }
            }
            if (!$hasRating) { $missingRoles[] = $label; }
        }
        if (!empty($missingRoles)) {
            $issues[] = array('code'=>'framework_incomplete','label'=>'Framework Incomplete','detail'=>'Configure rating questions for '.implode(', ', $missingRoles).'.');
        }
        if (!$this->isEmployeeApplicableToFramework($brandId, (int) $framework['id'], $employeeId)) {
            $issues[] = array('code'=>'employee_not_applicable','label'=>'Not Eligible',
                'detail'=>'The employee is not included in this Appraisal setup.');
        }
        $employee = $this->employee($brandId, $employeeId);
        if (empty($employee) || (string) ($employee['status'] ?? '') !== 'active') {
            $issues[] = array('code'=>'missing_manager','label'=>'Missing Manager','detail'=>'The employee is not an active Employee Master record.');
            return $issues;
        }
        $policy = $this->frameworkReviewerPolicy($brandId, (int) $framework['id']);
        if(!empty($policy['hr_verification_required'])){
            $eligible=array_filter($this->listEligibleHrVerifiers($brandId),static function($u)use($employeeId){return (int)$u['id']!==$employeeId;});
            if(empty($eligible))$issues[]=array('code'=>'missing_hr','label'=>'Missing HR Verifier','detail'=>'An active HR/Admin other than the employee is required for this appraisal.');
        }
        $managerId = $this->reportingManagerId($brandId, $employeeId);
        $hodId = $this->appraisalDepartmentHeadId($brandId, $employeeId);
        if (!empty($policy['hr_verification_required']) || $this->appraisalCoverReviewerId($brandId, $employeeId, $managerId, $hodId) <= 0) {
            $hrVerifierId = $this->appraisalCoverReviewerId($brandId, $employeeId, $managerId, $hodId);
            if ($hrVerifierId <= 0) {
                $issues[] = array('code'=>'missing_hr','label'=>'Missing HR Verifier','detail'=>'No department head, reporting manager, or HR verifier is available to cover this appraisal.');
            }
        }
        return $issues;
    }

    public function appraisalLaunchIssueMessage(array $issues): string
    {
        $parts = array();
        foreach ($issues as $issue) {
            $text = trim((string) ($issue['detail'] ?? $issue['label'] ?? ''));
            if ($text !== '') { $parts[] = $text; }
        }
        return 'Appraisal cannot be launched. '.implode(' ', $parts);
    }

    public function createReview($brandId, int $actorId, array $payload): array
    {
        $employeeId = (int) ($payload['employee_id'] ?? 0);
        if (empty($this->employee($brandId, $employeeId))) {
            throw new \InvalidArgumentException('Employee was not found.');
        }
        $periodId = (int) ($payload['performance_period_id'] ?? 0);
        $period = $periodId > 0 ? $this->getPeriod($brandId, $periodId) : array();
        $type = strtolower(trim((string) ($payload['review_type'] ?? ($period['period_type'] ?? 'annual'))));
        if (!in_array($type, self::REVIEW_TYPES, true)) {
            throw new \InvalidArgumentException('Invalid performance review type.');
        }
        $frameworkId = (int) ($payload['framework_id'] ?? 0);
        $framework = array();
        if ($type === 'annual' && $frameworkId > 0) {
            $framework = $this->getFramework($brandId, $frameworkId);
            if (empty($framework) || (string) ($framework['purpose'] ?? '') !== 'appraisal') {
                throw new \InvalidArgumentException('The selected Appraisal template was not found in this brand.');
            }
            if (!$this->isEmployeeApplicableToFramework($brandId, $frameworkId, $employeeId)) {
                throw new \LogicException('This employee is not eligible for the selected Appraisal template.');
            }
        }
        if ($type !== 'annual' && empty($period)) { throw new \InvalidArgumentException('Performance period was not found for this legacy review type.'); }
        $duplicate = $type === 'annual' && !empty($framework)
            ? $this->fetchOne("SELECT id FROM hrms_performance_reviews WHERE brand_id=? AND employee_id=? AND framework_id=? AND review_type='annual' AND evaluation_from_snapshot=? AND evaluation_to_snapshot=? LIMIT 1", array($brandId,$employeeId,$frameworkId,$framework['evaluation_from'] ?? null,$framework['evaluation_to'] ?? null))
            : $this->fetchOne("SELECT id FROM hrms_performance_reviews WHERE brand_id=? AND employee_id=? AND performance_period_id=? AND review_type=? LIMIT 1", array($brandId,$employeeId,$periodId,$type));
        if (!empty($duplicate)) {
            throw new \LogicException('An appraisal already exists for this employee and appraisal cycle.');
        }
        if ($type === 'annual' && $frameworkId > 0) {
            $issues = $this->appraisalLaunchIssues($brandId, $employeeId, $frameworkId, $periodId);
            if (!empty($issues)) {
                throw new \LogicException($this->appraisalLaunchIssueMessage($issues));
            }
        }
        // Formal Appraisals must freeze the manager resolved from Employee Master.
        // Do not accept a client-supplied manager that disagrees with the preflight
        // reviewer preview. Legacy review types retain their existing behavior.
        $managerId = $type === 'annual' && $frameworkId > 0
            ? $this->reportingManagerId($brandId, $employeeId)
            : (int) ($payload['manager_id'] ?? 0);
        if ($managerId <= 0) {
            $managerId = $this->reportingManagerId($brandId, $employeeId);
        }
        $reviewType = $this->getReviewType($brandId, $type);
        $selfRequired = array_key_exists('self_review_required', $payload)
            ? !empty($payload['self_review_required'])
            : ($type === 'annual' && $frameworkId > 0 ? false : !empty($reviewType['self_review_required']));
        $status = $selfRequired ? 'employee_review' : 'manager_review';
        $now = $this->now();
        $id = $this->insertRow('hrms_performance_reviews', array(
            'brand_id' => $brandId,
            'employee_id' => $employeeId,
            'performance_period_id' => $periodId > 0 ? $periodId : null,
            'framework_id' => !empty($payload['framework_id']) ? (int) $payload['framework_id'] : null,
            'evaluation_from_snapshot' => !empty($framework) ? ($framework['evaluation_from'] ?? null) : null,
            'evaluation_to_snapshot' => !empty($framework) ? ($framework['evaluation_to'] ?? null) : null,
            'review_start_snapshot' => !empty($framework) ? ($framework['review_start'] ?? null) : null,
            'review_deadline_snapshot' => !empty($framework) ? ($framework['review_deadline'] ?? null) : null,
            'review_type' => $type,
            'manager_id' => $managerId > 0 ? $managerId : null,
            'objective_achievement_snapshot' => null,
            'performance_band_snapshot' => null,
            'status' => $status,
            'opened_at' => $now,
            'form_sent_at' => $selfRequired ? $now : null,
            'due_date' => !empty($payload['due_date']) ? $this->optionalDate($payload['due_date'], 'Appraisal due date') : (!empty($framework) ? ($framework['review_deadline'] ?? null) : null),
            'created_by_user_id' => $actorId,
            'updated_by_user_id' => $actorId,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create performance review.');
        }
        if ($type === 'annual' && $frameworkId > 0) {
            try { $this->initializeAppraisalWorkflow($brandId, $actorId, $id); }
            catch (\Throwable $e) {
                if ($this->tableExists('hrms_performance_appraisal_reviewer_assignments')) {
                    $this->executeStatement('DELETE FROM hrms_performance_appraisal_reviewer_assignments WHERE brand_id=? AND review_id=?', array($brandId,$id));
                }
                $this->executeStatement('DELETE FROM hrms_performance_reviews WHERE brand_id=? AND id=?', array($brandId,$id));
                throw $e;
            }
        }
        $row = $this->getReview($brandId, $id);
        $this->audit($brandId, $actorId, 'performance.review.created', 'hrms_performance_reviews', $id, array(), $row);
        return $row;
    }


    public function getReviewForEmployeePeriodType($brandId, int $employeeId, int $periodId, string $reviewType): array
    {
        $reviewType = strtolower(trim($reviewType));
        return $this->fetchOne(
            'SELECT * FROM hrms_performance_reviews WHERE brand_id=? AND employee_id=? AND performance_period_id=? AND review_type=? ORDER BY id DESC LIMIT 1',
            array($brandId, $employeeId, $periodId, $reviewType)
        );
    }

    public function getReviewForEmployeeCycle($brandId, int $employeeId, int $frameworkId, string $from, string $to): array
    {
        return $this->fetchOne("SELECT * FROM hrms_performance_reviews WHERE brand_id=? AND employee_id=? AND framework_id=? AND review_type='annual' AND evaluation_from_snapshot=? AND evaluation_to_snapshot=? ORDER BY id DESC LIMIT 1", array($brandId,$employeeId,$frameworkId,$from,$to));
    }

    /**
     * Create appraisal forms for multiple employees in one atomic transaction.
     * Existing employee/period/type appraisals are skipped rather than duplicated.
     */
    public function createReviewsBulk($brandId, int $actorId, array $employeeIds, array $payload): array
    {
        $employeeIds = array_values(array_unique(array_filter(array_map('intval', $employeeIds), static function ($id) {
            return $id > 0;
        })));
        if (empty($employeeIds)) {
            throw new \InvalidArgumentException('Select at least one employee.');
        }
        if (count($employeeIds) > 500) {
            throw new \InvalidArgumentException('Bulk appraisal sending is limited to 500 employees at a time.');
        }

        $periodId = (int) ($payload['performance_period_id'] ?? 0);
        $type = strtolower(trim((string) ($payload['review_type'] ?? 'annual')));
        if (!in_array($type, self::REVIEW_TYPES, true)) {
            throw new \InvalidArgumentException('Invalid performance review type.');
        }

        $created = array();
        $skipped = array();
        if (!$this->db->begin_transaction()) {
            throw new \RuntimeException('Unable to start bulk appraisal transaction.');
        }
        try {
            foreach ($employeeIds as $employeeId) {
                $frameworkId = (int) ($payload['framework_id'] ?? 0);
                $framework = $type === 'annual' && $frameworkId > 0 ? $this->getFramework($brandId,$frameworkId) : array();
                $existing = $type === 'annual' && !empty($framework)
                    ? $this->getReviewForEmployeeCycle($brandId,$employeeId,$frameworkId,(string)($framework['evaluation_from']??''),(string)($framework['evaluation_to']??''))
                    : $this->getReviewForEmployeePeriodType($brandId, $employeeId, $periodId, $type);
                if (!empty($existing)) {
                    $skipped[] = array(
                        'employee_id' => $employeeId,
                        'review_id' => (int) ($existing['id'] ?? 0),
                        'reason' => 'already_exists',
                        'message' => 'An appraisal already exists for this employee and appraisal cycle.',
                    );
                    continue;
                }
                if ($type === 'annual' && $frameworkId > 0) {
                    $issues = $this->appraisalLaunchIssues($brandId, $employeeId, $frameworkId, $periodId);
                    if (!empty($issues)) {
                        $skipped[] = array(
                            'employee_id' => $employeeId,
                            'reason' => 'blocked',
                            'message' => $this->appraisalLaunchIssueMessage($issues),
                            'issues' => $issues,
                        );
                        continue;
                    }
                }
                $rowPayload = $payload;
                $rowPayload['employee_id'] = $employeeId;
                try {
                    $created[] = $this->createReview($brandId, $actorId, $rowPayload);
                } catch (\LogicException $e) {
                    $skipped[] = array('employee_id'=>$employeeId,'reason'=>'blocked','message'=>$e->getMessage());
                } catch (\InvalidArgumentException $e) {
                    $skipped[] = array('employee_id'=>$employeeId,'reason'=>'invalid','message'=>$e->getMessage());
                }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }

        return array(
            'created' => $created,
            'skipped' => $skipped,
            'created_count' => count($created),
            'skipped_count' => count($skipped),
            'requested_count' => count($employeeIds),
        );
    }

    public function submitSelfReview($brandId, int $actorId, int $reviewId, array $payload): array
    {
        $old = $this->getReview($brandId, $reviewId);
        if (empty($old)) {
            throw new \InvalidArgumentException('Performance review was not found.');
        }
        if ((int) ($old['employee_id'] ?? 0) !== $actorId) {
            throw new \LogicException('Only the employee can submit this appraisal form.');
        }
        if (!in_array((string) ($old['status'] ?? ''), array('employee_review','draft'), true)) {
            throw new \LogicException('This appraisal form is not open for employee submission.');
        }
        $answers = is_array($payload['answers'] ?? null) ? $payload['answers'] : array();
        $questions = !empty($old['framework_id']) ? $this->listAppraisalQuestions($brandId, (int) $old['framework_id']) : array();
        $employeeQuestionIds = array();
        foreach ($questions as $question) {
            if (!empty($question['employee_required'])) {
                $employeeQuestionIds[(int) ($question['id'] ?? 0)] = true;
            }
        }
        $answers = array_values(array_filter($answers, static function ($answer) use ($employeeQuestionIds) {
            return is_array($answer) && !empty($employeeQuestionIds[(int) ($answer['question_id'] ?? 0)]);
        }));
        $answerMap = array();
        foreach ($answers as $answer) {
            if (!is_array($answer)) { continue; }
            $questionId = (int) ($answer['question_id'] ?? 0);
            if ($questionId > 0) { $answerMap[$questionId] = $answer; }
        }
        foreach ($questions as $question) {
            if (empty($question['is_active']) || empty($question['employee_required'])) { continue; }
            $questionId = (int) ($question['id'] ?? 0);
            $answer = $answerMap[$questionId] ?? array();
            $text = trim((string) ($answer['answer_text'] ?? ''));
            $numeric = $answer['answer_numeric'] ?? null;
            if ((string) ($question['question_type'] ?? '') === 'rating') {
                if ($numeric === null || $numeric === '') { throw new \LogicException('Please answer every required appraisal question before submitting.'); }
            } elseif ($text === '') {
                throw new \LogicException('Please answer every required appraisal question before submitting.');
            }
        }

        $this->db->begin_transaction();
        try {
            $this->saveAppraisalAnswers($brandId, $actorId, $reviewId, $answers);
        $this->updateRows('hrms_performance_reviews', array(
            'employee_achievements_comment' => $this->nullIfEmpty($payload['achievements'] ?? $payload['employee_achievements_comment'] ?? ''),
            'employee_challenges_comment' => $this->nullIfEmpty($payload['challenges'] ?? $payload['employee_challenges_comment'] ?? ''),
            'employee_self_comment' => $this->nullIfEmpty($payload['overall_comments'] ?? $payload['comment'] ?? $payload['employee_self_comment'] ?? ''),
            'status' => 'manager_review',
            'employee_submitted_at' => $this->now(),
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $reviewId));
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $row = $this->getReview($brandId, $reviewId);
        $this->audit($brandId, $actorId, 'performance.review.self_submitted', 'hrms_performance_reviews', $reviewId, $old, $row);
        return $row;
    }

    public function completeManagerReview($brandId, int $actorId, int $reviewId, ?float $rating, string $comment): array
    {
        // Prefer PerformanceService::completeManagerReview for annual PMS gating + snapshots.
        // This low-level helper remains for non-annual paths and must not bypass annual quarterly readiness.
        $old = $this->getReview($brandId, $reviewId);
        if (empty($old)) {
            throw new \InvalidArgumentException('Performance review was not found.');
        }
        if ((string) ($old['review_type'] ?? '') === 'annual') {
            throw new \LogicException('Annual appraisals are finalized through the Appraisal form: automatic KRA and Attendance scores plus manager component ratings. Finalized quarterly PMS reviews are not required.');
        }
        if (!in_array((string) ($old['status'] ?? ''), array('manager_review','draft'), true)) {
            throw new \LogicException('This performance review is not open for manager completion.');
        }
        if ($rating !== null && ($rating < 0 || $rating > 10)) {
            throw new \InvalidArgumentException('Manager rating must be between 0 and 10.');
        }
        $this->updateRows('hrms_performance_reviews', array(
            'manager_rating' => $rating !== null ? round($rating, 2) : null,
            'manager_comment' => $this->nullIfEmpty($comment),
            'status' => 'completed',
            'manager_completed_at' => $this->now(),
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $reviewId));
        $row = $this->getReview($brandId, $reviewId);
        $this->audit($brandId, $actorId, 'performance.review.manager_completed', 'hrms_performance_reviews', $reviewId, $old, $row);
        return $row;
    }

    public function completeManagerReviewWithSnapshot($brandId, int $actorId, int $reviewId, ?float $rating, string $comment, float $achievement, string $bandName, array $objectiveRows, float $ratingMax = 10.0): array
    {
        $old = $this->getReview($brandId, $reviewId);
        if (empty($old)) { throw new \InvalidArgumentException('Performance review was not found.'); }
        if (!in_array((string) ($old['status'] ?? ''), array('manager_review','draft'), true)) {
            throw new \LogicException('This performance review is not open for manager completion.');
        }
        if ($rating !== null && ($rating < 0 || $rating > $ratingMax)) { throw new \InvalidArgumentException('Manager rating must fit the configured rating scale.'); }
        $this->db->begin_transaction();
        try {
            $this->updateRows('hrms_performance_reviews', array(
                'manager_rating'=>$rating !== null ? round($rating,2) : null,
                'manager_comment'=>$this->nullIfEmpty($comment),'status'=>'completed','manager_completed_at'=>$this->now(),
                'objective_achievement_snapshot'=>round($achievement,2),'performance_band_snapshot'=>$bandName !== '' ? $bandName : null,
                'updated_by_user_id'=>$actorId,'updated_at'=>$this->now(),
            ), array('brand_id'=>$brandId,'id'=>$reviewId));
            $this->executeStatement('DELETE FROM hrms_performance_review_objectives WHERE brand_id=? AND review_id=?', array($brandId,$reviewId));
            foreach ($objectiveRows as $objective) {
                if ((string) ($objective['status'] ?? '') === 'cancelled') { continue; }
                $employeeProgress=$this->normalizeProgress((float)($objective['employee_progress']??0));
                $verified=$objective['manager_verified_progress']??null;
                $used=($verified!==null&&$verified!=='')?$this->normalizeProgress((float)$verified):$employeeProgress;
                $id=$this->insertRow('hrms_performance_review_objectives', array(
                    'brand_id'=>$brandId,'review_id'=>$reviewId,'objective_id'=>(int)($objective['id']??0),
                    'objective_title_snapshot'=>(string)($objective['title']??'Objective'),
                    'weight_snapshot'=>$objective['weight']!==null&&$objective['weight']!==''?round((float)$objective['weight'],2):null,
                    'employee_progress_snapshot'=>$employeeProgress,
                    'verified_progress_snapshot'=>$verified!==null&&$verified!==''?$this->normalizeProgress((float)$verified):null,
                    'achievement_used'=>$used,'created_at'=>$this->now(),
                ));
                if ($id <= 0) { throw new \RuntimeException('Unable to save the review objective snapshot.'); }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $row=$this->getReview($brandId,$reviewId);
        $this->audit($brandId,$actorId,'performance.review.manager_completed','hrms_performance_reviews',$reviewId,$old,$row);
        return $row;
    }

    public function saveReviewSnapshot($brandId, int $actorId, int $reviewId, float $achievement, string $bandName, array $objectiveRows): array
    {
        $review = $this->getReview($brandId, $reviewId);
        if (empty($review)) {
            throw new \InvalidArgumentException('Performance review was not found.');
        }
        if (!in_array((string) ($review['status'] ?? ''), array('completed','finalized'), true)) {
            throw new \LogicException('The performance review must be completed before its snapshot can be saved.');
        }
        if ((string) ($review['status'] ?? '') === 'finalized') {
            throw new \LogicException('Finalized performance review snapshots cannot be changed.');
        }

        $this->db->begin_transaction();
        try {
            $this->executeStatement('DELETE FROM hrms_performance_review_objectives WHERE brand_id=? AND review_id=?', array($brandId, $reviewId));
            foreach ($objectiveRows as $objective) {
                if ((string) ($objective['status'] ?? '') === 'cancelled') {
                    continue;
                }
                $employeeProgress = $this->normalizeProgress((float) ($objective['employee_progress'] ?? 0));
                $verified = $objective['manager_verified_progress'] ?? null;
                $used = ($verified !== null && $verified !== '') ? $this->normalizeProgress((float) $verified) : $employeeProgress;
                $this->insertRow('hrms_performance_review_objectives', array(
                    'brand_id' => $brandId,
                    'review_id' => $reviewId,
                    'objective_id' => (int) ($objective['id'] ?? 0),
                    'objective_title_snapshot' => (string) ($objective['title'] ?? 'Objective'),
                    'weight_snapshot' => $objective['weight'] !== null && $objective['weight'] !== '' ? round((float) $objective['weight'], 2) : null,
                    'employee_progress_snapshot' => $employeeProgress,
                    'verified_progress_snapshot' => $verified !== null && $verified !== '' ? $this->normalizeProgress((float) $verified) : null,
                    'achievement_used' => $used,
                    'created_at' => $this->now(),
                ));
            }
            $this->updateRows('hrms_performance_reviews', array(
                'objective_achievement_snapshot' => round($achievement, 2),
                'performance_band_snapshot' => $bandName !== '' ? $bandName : null,
                'updated_by_user_id' => $actorId,
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => $reviewId));
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        return $this->getReview($brandId, $reviewId);
    }

    public function finalizeReview($brandId, int $actorId, int $reviewId, float $achievement, string $bandName, array $objectiveRows): array
    {
        $old = $this->getReview($brandId, $reviewId);
        if (empty($old)) {
            throw new \InvalidArgumentException('Performance review was not found.');
        }
        if ((string) ($old['status'] ?? '') === 'finalized') {
            return $old;
        }
        if ((string) ($old['status'] ?? '') !== 'completed') {
            throw new \LogicException('Manager review must be completed before finalization.');
        }

        // The manager-completion snapshot is authoritative. Only backfill it here for
        // older/incomplete records; never rebuild a completed review from later objective edits.
        $snapshotRows = is_array($old['objectives_snapshot'] ?? null) ? $old['objectives_snapshot'] : array();
        if (empty($snapshotRows)) {
            $old = $this->saveReviewSnapshot($brandId, $actorId, $reviewId, $achievement, $bandName, $objectiveRows);
        }

        $this->updateRows('hrms_performance_reviews', array(
            'status' => 'finalized',
            'finalized_at' => $this->now(),
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $reviewId));
        $row = $this->getReview($brandId, $reviewId);
        $this->audit($brandId, $actorId, 'performance.review.finalized', 'hrms_performance_reviews', $reviewId, $old, $row);
        return $row;
    }

    public function attachPmsSnapshot($brandId, int $actorId, int $reviewId, array $annual): array
    {
        $review = $this->getReview($brandId, $reviewId);
        if (empty($review)) { throw new \InvalidArgumentException('Performance review was not found.'); }
        $framework = is_array($annual['framework'] ?? null) ? $annual['framework'] : array();
        $this->updateRows('hrms_performance_reviews', array(
            'framework_id' => !empty($framework['id']) ? (int) $framework['id'] : null,
            'pms_score_snapshot' => $annual['annual_average'] !== null ? (float) $annual['annual_average'] : null,
            'rating_scale_max_snapshot' => isset($annual['rating_scale_max']) ? (float) $annual['rating_scale_max'] : null,
            'quarter_count_snapshot' => isset($annual['completed_quarters']) ? (int) $annual['completed_quarters'] : null,
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $reviewId));
        return $this->getReview($brandId, $reviewId);
    }

    public function listRecommendations($brandId, int $reviewId = 0, int $employeeId = 0): array
    {
        $where = 'r.brand_id=?';
        $params = array($brandId);
        if ($reviewId > 0) {
            $where .= ' AND r.review_id=?';
            $params[] = $reviewId;
        }
        if ($employeeId > 0) {
            $where .= ' AND r.employee_id=?';
            $params[] = $employeeId;
        }
        $rows = $this->fetchAll(
            "SELECT r.*,u.display_name AS employee_name,u.employee_code,u.employment_stage,
                    m.display_name AS manager_name,rv.review_type,rv.status AS review_status,
                    rv.performance_band_snapshot,rv.objective_achievement_snapshot,rv.pms_score_snapshot,
                    rv.rating_scale_max_snapshot,rv.quarter_count_snapshot,rv.framework_id,
                    rv.appraisal_score_snapshot,rv.appraisal_scale_max_snapshot,rv.appraisal_percent_snapshot,
                    rv.appraisal_framework_name_snapshot,
                    COALESCE(NULLIF(rv.appraisal_framework_name_snapshot,''),f.name,'Appraisal') AS appraisal_name,
                    COALESCE(rv.evaluation_from_snapshot,f.evaluation_from) AS evaluation_from,
                    COALESCE(rv.evaluation_to_snapshot,f.evaluation_to) AS evaluation_to,
                    COALESCE(rv.performance_period_id,r.performance_period_id) AS effective_performance_period_id,
                    p.name AS period_name
             FROM hrms_performance_recommendations r
             INNER JOIN hrms_users u ON u.id=r.employee_id AND u.brand_id=r.brand_id
             LEFT JOIN hrms_users m ON m.id=r.manager_id AND m.brand_id=r.brand_id
             LEFT JOIN hrms_performance_reviews rv ON rv.id=r.review_id AND rv.brand_id=r.brand_id
             LEFT JOIN hrms_performance_frameworks f ON f.id=rv.framework_id AND f.brand_id=r.brand_id
             LEFT JOIN hrms_performance_periods p ON p.id=COALESCE(rv.performance_period_id,r.performance_period_id) AND p.brand_id=r.brand_id
             WHERE {$where} ORDER BY r.id DESC",
            $params
        );
        foreach ($rows as &$row) {
            $row['audit_history'] = $this->workbenchAuditHistory($brandId, (int)($row['id'] ?? 0), 0);
        }
        unset($row);
        return $rows;
    }

    public function saveTeamRecommendation($brandId, int $managerId, int $employeeId, int $periodId, array $payload): array
    {
        $employee = $this->employee($brandId, $employeeId);
        if (empty($employee)) { throw new \InvalidArgumentException('Employee was not found.'); }
        if ($periodId > 0 && empty($this->getPeriod($brandId, $periodId))) { throw new \InvalidArgumentException('Performance period was not found.'); }
        $type = strtolower(trim((string) ($payload['recommendation_type'] ?? '')));
        if (!in_array($type, self::RECOMMENDATION_TYPES, true)) { throw new \InvalidArgumentException('Invalid performance recommendation type.'); }
        $allowed = $this->allowedRecommendationsForEmploymentStage((string) ($employee['employment_stage'] ?? ''));
        if (!in_array($type, $allowed, true)) { throw new \LogicException('This recommendation is not appropriate for the employee employment stage.'); }
        $comments = trim((string) ($payload['comments'] ?? ''));
        if ($comments === '') { throw new \InvalidArgumentException('Recommendation reason is required.'); }
        $score = null;
        if ($periodId > 0) {
            $perf = $this->performanceKraSummary($brandId, $employeeId, $periodId);
            if (array_key_exists('verified_achievement', $perf) && $perf['verified_achievement'] !== null) { $score = (float) $perf['verified_achievement']; }
        }
        $existing = $this->fetchOne(
            "SELECT * FROM hrms_performance_recommendations WHERE brand_id=? AND employee_id=? AND source_type='team_performance' AND recommendation_type=? AND status='recommended' AND ((performance_period_id IS NULL AND ?=0) OR performance_period_id=?) ORDER BY id DESC LIMIT 1",
            array($brandId, $employeeId, $type, $periodId, $periodId)
        );
        $activeOther = $this->fetchOne(
            "SELECT * FROM hrms_performance_recommendations WHERE brand_id=? AND employee_id=? AND source_type='team_performance' AND status='recommended' AND recommendation_type<>? AND ((performance_period_id IS NULL AND ?=0) OR performance_period_id=?) ORDER BY id DESC LIMIT 1",
            array($brandId, $employeeId, $type, $periodId, $periodId)
        );
        if (!empty($activeOther) && (int)($existing['id'] ?? 0) !== (int)$activeOther['id']) {
            throw new \LogicException('This employee already has an active team recommendation for the selected period.');
        }
        $detailsJson = $this->recommendationDetailsJson($type, $payload);
        $detailsArr = array();
        if (is_string($detailsJson) && $detailsJson !== '') {
            $decodedDetails = json_decode($detailsJson, true);
            if (is_array($decodedDetails)) { $detailsArr = $decodedDetails; }
        }
        $effectiveDate = $this->optionalDate($payload['effective_date'] ?? '', 'Effective date');
        $summary = $this->buildRecommendationSummary($type, $detailsArr, $effectiveDate, (string)($payload['recommended_value'] ?? ''));
        $data = array(
            'review_id' => null,
            'performance_period_id' => $periodId > 0 ? $periodId : null,
            'source_type' => 'team_performance',
            'employee_id' => $employeeId,
            'manager_id' => $managerId,
            'performance_score_snapshot' => $score,
            'employment_stage_snapshot' => $this->nullIfEmpty($employee['employment_stage'] ?? ''),
            'recommended_value' => $this->nullIfEmpty($summary),
            'details_json' => $detailsJson,
            'effective_date' => $effectiveDate,
            'comments' => $comments,
            'status' => 'recommended',
            'updated_at' => $this->now(),
        );
        $id = (int) ($existing['id'] ?? 0);
        if ($id > 0) {
            $this->updateRows('hrms_performance_recommendations', $data, array('brand_id'=>$brandId,'id'=>$id));
        } else {
            $data['brand_id'] = $brandId;
            $data['recommendation_type'] = $type;
            $data['created_at'] = $this->now();
            $id = $this->insertRow('hrms_performance_recommendations', $data);
        }
        if ($id <= 0) { throw new \RuntimeException('Unable to save manager recommendation.'); }
        $row = $this->fetchOne('SELECT * FROM hrms_performance_recommendations WHERE brand_id=? AND id=? LIMIT 1', array($brandId,$id));
        $this->audit($brandId,$managerId,empty($existing)?'performance.team_recommendation.created':'performance.team_recommendation.updated','hrms_performance_recommendations',$id,$existing,$row);
        return $row;
    }

    public function saveRecommendation($brandId, int $managerId, int $reviewId, array $payload): array
    {
        $review = $this->getReview($brandId, $reviewId);
        if (empty($review)) {
            throw new \InvalidArgumentException('Performance review was not found.');
        }
        $reviewStatus = (string) ($review['status'] ?? '');
        if ((string) ($review['review_type'] ?? '') === 'annual') {
            if ($reviewStatus !== 'finalized') { throw new \LogicException('HR verification and finalization must be complete before submitting an Appraisal recommendation.'); }
        } elseif (!in_array($reviewStatus, array('completed','finalized'), true)) {
            throw new \LogicException('Complete the performance review before submitting recommendations.');
        }
        $type = strtolower(trim((string) ($payload['recommendation_type'] ?? '')));
        if (!in_array($type, self::RECOMMENDATION_TYPES, true)) {
            throw new \InvalidArgumentException('Invalid performance recommendation type.');
        }
        $allowedForReview = $this->allowedRecommendationsForReviewType((string) ($review['review_type'] ?? 'annual'));
        if (!in_array($type, $allowedForReview, true)) {
            throw new \LogicException('This recommendation is not available for the selected review type.');
        }
        // Annual recommendations use the completed Appraisal score when available.
        // Eligibility is guidance only and never auto-executes an HR or Payroll action.
        $eligibilityScore = $review['appraisal_score_snapshot'] ?? $review['pms_score_snapshot'] ?? null;
        if ((string) ($review['review_type'] ?? '') === 'annual' && $eligibilityScore !== null) {
            $eligibility = $this->resolveOutcomeEligibility($brandId, (float) $eligibilityScore, (int) ($review['framework_id'] ?? 0));
            if ($type === 'promotion_increment') {
                $incRule = $eligibility['increment'] ?? null;
                $promoRule = $eligibility['promotion'] ?? null;
                $incBlocked = is_array($incRule) && (string)($incRule['eligibility'] ?? '') === 'not_eligible';
                $promoBlocked = is_array($promoRule) && (string)($promoRule['eligibility'] ?? '') === 'not_eligible';
                if ($incBlocked && $promoBlocked) {
                    throw new \LogicException('The employee is not eligible for promotion or increment under the configured PMS outcome rules.');
                }
                if (trim((string) ($payload['recommended_value'] ?? '')) === '' && is_array($incRule) && !empty($incRule['recommended_value'])) {
                    $payload['recommended_value'] = (string) $incRule['recommended_value'];
                }
            } elseif (isset($eligibility[$type])) {
                $rule = $eligibility[$type];
                if ((string) ($rule['eligibility'] ?? '') === 'not_eligible') {
                    throw new \LogicException('The employee is not eligible for this recommendation under the configured PMS outcome rules.');
                }
                if (trim((string) ($payload['recommended_value'] ?? '')) === '' && !empty($rule['recommended_value'])) {
                    $payload['recommended_value'] = (string) $rule['recommended_value'];
                }
            }
        }
        $existing = $this->fetchOne(
            'SELECT * FROM hrms_performance_recommendations WHERE brand_id=? AND review_id=? AND recommendation_type=? LIMIT 1',
            array($brandId, $reviewId, $type)
        );
        $activeOther = $this->fetchOne(
            "SELECT * FROM hrms_performance_recommendations WHERE brand_id=? AND review_id=? AND status='recommended' AND recommendation_type<>? ORDER BY id DESC LIMIT 1",
            array($brandId, $reviewId, $type)
        );
        if (!empty($activeOther) && (int)($existing['id'] ?? 0) !== (int)$activeOther['id']) {
            throw new \LogicException('This appraisal already has an active recommendation. Review or decide it in Workbench before submitting another.');
        }
        $detailsJson = $this->recommendationDetailsJson($type, $payload);
        $detailsArr = array();
        if (is_string($detailsJson) && $detailsJson !== '') {
            $decodedDetails = json_decode($detailsJson, true);
            if (is_array($decodedDetails)) { $detailsArr = $decodedDetails; }
        }
        $effectiveDate = $this->optionalDate($payload['effective_date'] ?? '', 'Effective date');
        $summary = $this->buildRecommendationSummary($type, $detailsArr, $effectiveDate, (string)($payload['recommended_value'] ?? ''));
        $data = array(
            'employee_id' => (int) $review['employee_id'],
            'manager_id' => $managerId,
            'performance_period_id' => !empty($review['performance_period_id']) ? (int) $review['performance_period_id'] : null,
            'source_type' => 'appraisal',
            'performance_score_snapshot' => $review['appraisal_percent_snapshot'] !== null ? (float) $review['appraisal_percent_snapshot'] : ($review['objective_achievement_snapshot'] !== null ? (float) $review['objective_achievement_snapshot'] : null),
            'employment_stage_snapshot' => null,
            'recommended_value' => $this->nullIfEmpty($summary),
            'details_json' => $detailsJson,
            'effective_date' => $effectiveDate,
            'comments' => $this->nullIfEmpty($payload['comments'] ?? ''),
            'status' => 'recommended',
            'updated_at' => $this->now(),
        );
        $id = (int) ($existing['id'] ?? 0);
        if ($id > 0) {
            $this->updateRows('hrms_performance_recommendations', $data, array('brand_id' => $brandId, 'id' => $id));
        } else {
            $data['brand_id'] = $brandId;
            $data['review_id'] = $reviewId;
            $data['recommendation_type'] = $type;
            $data['created_at'] = $this->now();
            $id = $this->insertRow('hrms_performance_recommendations', $data);
        }
        if ($id <= 0) {
            throw new \RuntimeException('Unable to save performance recommendation.');
        }
        $row = $this->fetchOne('SELECT * FROM hrms_performance_recommendations WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $id));
        $this->audit($brandId, $managerId, empty($existing) ? 'performance.recommendation.created' : 'performance.recommendation.updated', 'hrms_performance_recommendations', $id, $existing, $row);
        return $row;
    }

    public function listOutcomes($brandId, int $reviewId = 0, int $employeeId = 0): array
    {
        $where = 'o.brand_id=?';
        $params = array($brandId);
        if ($reviewId > 0) {
            $where .= ' AND o.review_id=?';
            $params[] = $reviewId;
        }
        if ($employeeId > 0) {
            $where .= ' AND o.employee_id=?';
            $params[] = $employeeId;
        }
        $rows = $this->fetchAll(
            "SELECT o.*,u.display_name AS employee_name,u.employee_code,u.employment_stage,
                    d.display_name AS decided_by_name,x.display_name AS execution_completed_by_name,
                    r.recommendation_type,r.recommended_value,r.comments AS recommendation_comments,r.status AS recommendation_status,
                    r.manager_id,r.source_type,r.performance_period_id AS recommendation_performance_period_id,
                    r.performance_score_snapshot,r.employment_stage_snapshot,
                    m.display_name AS manager_name,rv.review_type,rv.status AS review_status,
                    rv.performance_band_snapshot,rv.objective_achievement_snapshot,rv.pms_score_snapshot,
                    rv.rating_scale_max_snapshot,rv.quarter_count_snapshot,rv.framework_id,
                    rv.appraisal_score_snapshot,rv.appraisal_scale_max_snapshot,rv.appraisal_percent_snapshot,
                    rv.appraisal_framework_name_snapshot,
                    COALESCE(NULLIF(rv.appraisal_framework_name_snapshot,''),f.name,'Appraisal') AS appraisal_name,
                    COALESCE(rv.evaluation_from_snapshot,f.evaluation_from) AS evaluation_from,
                    COALESCE(rv.evaluation_to_snapshot,f.evaluation_to) AS evaluation_to,
                    COALESCE(rv.performance_period_id,r.performance_period_id) AS effective_performance_period_id,
                    p.name AS period_name
             FROM hrms_performance_outcomes o
             INNER JOIN hrms_users u ON u.id=o.employee_id AND u.brand_id=o.brand_id
             LEFT JOIN hrms_users d ON d.id=o.decided_by_user_id AND d.brand_id=o.brand_id
             LEFT JOIN hrms_users x ON x.id=o.execution_completed_by_user_id AND x.brand_id=o.brand_id
             LEFT JOIN hrms_performance_recommendations r ON r.id=o.recommendation_id AND r.brand_id=o.brand_id
             LEFT JOIN hrms_performance_reviews rv ON rv.id=o.review_id AND rv.brand_id=o.brand_id
             LEFT JOIN hrms_performance_frameworks f ON f.id=rv.framework_id AND f.brand_id=o.brand_id
             LEFT JOIN hrms_users m ON m.id=r.manager_id AND m.brand_id=r.brand_id
             LEFT JOIN hrms_performance_periods p ON p.id=COALESCE(rv.performance_period_id,r.performance_period_id) AND p.brand_id=o.brand_id
             WHERE {$where} ORDER BY o.id DESC",
            $params
        );
        foreach ($rows as &$row) {
            $row['audit_history'] = $this->workbenchAuditHistory($brandId, (int)($row['recommendation_id'] ?? 0), (int)($row['id'] ?? 0));
        }
        unset($row);
        return $rows;
    }

    public function decideOutcome($brandId, int $actorId, array $payload): array
    {
        $recommendationId = (int) ($payload['recommendation_id'] ?? 0);
        $recommendation = array();
        if ($recommendationId > 0) {
            $recommendation = $this->fetchOne(
                'SELECT * FROM hrms_performance_recommendations WHERE brand_id=? AND id=? LIMIT 1',
                array($brandId, $recommendationId)
            );
            if (empty($recommendation)) {
                throw new \InvalidArgumentException('Performance recommendation was not found.');
            }
            if ((string) ($recommendation['status'] ?? '') !== 'recommended') {
                throw new \LogicException('Only a pending manager recommendation can be decided.');
            }
        }

        $reviewId = (int) ($payload['review_id'] ?? ($recommendation['review_id'] ?? 0));
        $review = array();
        if ($reviewId > 0) {
            $review = $this->getReview($brandId, $reviewId);
            if (empty($review)) {
                throw new \InvalidArgumentException('Performance appraisal was not found.');
            }
            if (!in_array((string) ($review['status'] ?? ''), array('completed','finalized'), true)) {
                throw new \LogicException('The appraisal must be completed before its recommendation can be decided.');
            }
            if (!empty($recommendation) && !empty($recommendation['review_id']) && (int) $recommendation['review_id'] !== $reviewId) {
                throw new \InvalidArgumentException('Recommendation and appraisal do not match.');
            }
        } elseif (empty($recommendation) || (string) ($recommendation['source_type'] ?? '') !== 'team_performance') {
            throw new \InvalidArgumentException('A Performance recommendation or completed appraisal is required.');
        }

        $employeeId = !empty($recommendation)
            ? (int) ($recommendation['employee_id'] ?? 0)
            : (int) ($review['employee_id'] ?? 0);
        if ($employeeId <= 0 || empty($this->employee($brandId, $employeeId))) {
            throw new \InvalidArgumentException('Employee was not found.');
        }
        if (!empty($review) && (int) ($review['employee_id'] ?? 0) !== $employeeId) {
            throw new \InvalidArgumentException('Recommendation employee and appraisal employee do not match.');
        }

        $decision = strtolower(trim((string) ($payload['decision'] ?? '')));
        if (!in_array($decision, self::OUTCOME_DECISIONS, true)) {
            throw new \InvalidArgumentException('Invalid Performance Workbench decision.');
        }
        $outcomeType = strtolower(trim((string) ($payload['outcome_type'] ?? ($recommendation['recommendation_type'] ?? ''))));
        if ($outcomeType === '' || !in_array($outcomeType, self::RECOMMENDATION_TYPES, true)) {
            throw new \InvalidArgumentException('A valid Workbench action type is required.');
        }
        if (!empty($recommendation) && $outcomeType !== (string) ($recommendation['recommendation_type'] ?? '')) {
            throw new \LogicException('Decision type must match the manager recommendation being reviewed.');
        }
        $decisionComments = trim((string)($payload['comments'] ?? ''));
        if ($decisionComments === '') {
            throw new \InvalidArgumentException('Decision reason or note is required.');
        }
        $decisionEffectiveDate = in_array($decision, array('approved','modified'), true)
            ? $this->optionalDate($payload['effective_date'] ?? ($recommendation['effective_date'] ?? ''), 'Effective date')
            : null;
        if (in_array($decision, array('approved','modified'), true) && in_array($outcomeType, array('increment','promotion_increment','promotion','role_change','bonus'), true) && $decisionEffectiveDate === null) {
            throw new \InvalidArgumentException('Effective date is required for the approved action.');
        }

        $approvedValue = in_array($decision, array('approved','modified'), true)
            ? $this->nullIfEmpty($payload['approved_value'] ?? ($recommendation['recommended_value'] ?? ''))
            : null;
        $approvedDetailsJson = $this->decisionDetailsJson($payload, $recommendation);
        if (in_array($decision, array('approved','modified'), true) && in_array($outcomeType, array('increment','promotion_increment'), true)) {
            $payloadDetails = is_array($payload['approved_details'] ?? null) ? $payload['approved_details'] : array();
            if (!empty($payload['approval_mode'])) { $payloadDetails['approval_mode'] = $payload['approval_mode']; }
            if (!empty($payload['increase_percentage'])) { $payloadDetails['increase_percentage'] = $payload['increase_percentage']; }
            if (!empty($payload['increase_amount'])) { $payloadDetails['increase_amount'] = $payload['increase_amount']; }
            if (!empty($payload['current_ctc'])) { $payloadDetails['current_ctc'] = $payload['current_ctc']; }
            $employeeIdForSalary = $employeeId;
            $ctx = $this->compensationReadiness($brandId, $employeeIdForSalary, $decisionEffectiveDate);
            if (!empty($ctx['monthly_ctc']) && empty($payloadDetails['current_ctc'])) {
                $payloadDetails['current_ctc'] = $ctx['monthly_ctc'];
            }
            $tmpJson = json_encode($payloadDetails, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $terms = $this->approvedIncrementTerms(array('approved_details_json'=>$tmpJson,'approved_value'=>$approvedValue));
            $approvedDetailsJson = json_encode($terms['details'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $approvedValue = $this->buildApprovedIncrementSummary($terms, $decisionEffectiveDate, $ctx);
        }
        $periodId = !empty($review['performance_period_id'])
            ? (int) $review['performance_period_id']
            : (!empty($recommendation['performance_period_id']) ? (int) $recommendation['performance_period_id'] : 0);

        $id = $this->insertRow('hrms_performance_outcomes', array(
            'brand_id' => $brandId,
            'review_id' => $reviewId > 0 ? $reviewId : null,
            'recommendation_id' => $recommendationId > 0 ? $recommendationId : null,
            'employee_id' => $employeeId,
            'outcome_type' => $outcomeType,
            'decision' => $decision,
            'approved_value' => $approvedValue,
            'approved_details_json' => $approvedDetailsJson,
            'effective_date' => $decisionEffectiveDate,
            'comments' => $decisionComments,
            'decided_by_user_id' => $actorId,
            'decided_at' => $this->now(),
            'execution_status' => 'pending',
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($id <= 0) {
            throw new \RuntimeException('Unable to record Performance Workbench decision.');
        }

        if ($recommendationId > 0 && in_array($decision, array('approved','modified','rejected'), true)) {
            $this->updateRows('hrms_performance_recommendations', array('status' => 'decided', 'updated_at' => $this->now()), array('brand_id' => $brandId, 'id' => $recommendationId));
        } elseif ($recommendationId > 0 && $decision === 'returned') {
            $this->updateRows('hrms_performance_recommendations', array('status' => 'withdrawn', 'updated_at' => $this->now()), array('brand_id' => $brandId, 'id' => $recommendationId));
        }

        $row = $this->fetchOne('SELECT * FROM hrms_performance_outcomes WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $id));
        $this->audit($brandId, $actorId, 'performance.workbench.decided', 'hrms_performance_outcomes', $id, array(), $row);
        return $row;
    }

    public function getOutcome($brandId, int $outcomeId): array
    {
        return $this->fetchOne('SELECT * FROM hrms_performance_outcomes WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$outcomeId));
    }

        private function approvedIncrementTerms(array $outcome): array
    {
        $details=json_decode((string)($outcome['approved_details_json']??''),true);
        if(!is_array($details))$details=array();
        $mode=strtolower(trim((string)($details['approval_mode']??$details['authoritative_input']??'')));
        if($mode==='percent')$mode='percentage';
        if($mode==='fixed')$mode='amount';
        $percent=(float)preg_replace('/[^0-9.\-]/','',(string)($details['increase_percentage']??''));
        $amount=(float)preg_replace('/[^0-9.\-]/','',(string)($details['increase_amount']??''));
        $value=trim((string)($outcome['approved_value']??''));
        if($percent<=0&&$amount<=0&&$value!==''){
            $number=(float)preg_replace('/[^0-9.\-]/','',$value);
            if(strpos($value,'%')!==false||($number>0&&$number<=100))$percent=$number;
            elseif($number>0)$amount=$number;
        }
        $baseline=(float)preg_replace('/[^0-9.\-]/','',(string)($details['current_ctc']??$details['current_monthly_ctc']??''));
        if($baseline<=0)$baseline=(float)preg_replace('/[^0-9.\-]/','',(string)($details['baseline_monthly_ctc']??''));

        // One authoritative input may yield a derived companion value for audit.
        if($mode==='percentage'||($mode===''&&$percent>0&&($amount<=0||$baseline>0))){
            if($percent<=0)throw new \InvalidArgumentException('Approved increase percentage is required.');
            if($percent>100)throw new \InvalidArgumentException('Approved salary increment percentage cannot exceed 100%.');
            if($baseline>0){
                $amount=round($baseline*($percent/100),2);
            }
            $mode='percentage';
        }elseif($mode==='amount'||($mode===''&&$amount>0)){
            if($amount<=0)throw new \InvalidArgumentException('Approved increase amount is required.');
            if($baseline>0){
                $percent=round(($amount/$baseline)*100,2);
            }
            $mode='amount';
        }

        if($percent<=0&&$amount<=0){
            throw new \LogicException('Approved salary increment needs a percentage or amount before execution.');
        }

        // Reject only true conflicts (both supplied manually and materially inconsistent).
        if($baseline>0&&$percent>0&&$amount>0){
            $expected=round($baseline*($percent/100),2);
            if(abs($expected-$amount)>0.05 && empty($details['approval_mode']) && empty($details['authoritative_input'])){
                // Legacy payloads without a mode: prefer percentage and recompute amount.
                $amount=$expected;
                $mode='percentage';
            }
        }

        $details['approval_mode']=$mode!==''?$mode:($percent>0?'percentage':'amount');
        $details['authoritative_input']=$details['approval_mode'];
        if($percent>0)$details['increase_percentage']=rtrim(rtrim(number_format($percent,2,'.',''),'0'),'.');
        if($amount>0)$details['increase_amount']=number_format($amount,2,'.','');
        if($baseline>0){
            $details['current_ctc']=number_format($baseline,2,'.','');
            $details['proposed_ctc']=number_format($baseline+$amount,2,'.','');
        }
        return array('percent'=>$percent,'amount'=>$amount,'baseline'=>$baseline,'mode'=>$details['approval_mode'],'details'=>$details);
    }

    public function salaryIncrementPreview($brandId, int $outcomeId): array
    {
        $outcome=$this->getOutcome($brandId,$outcomeId);
        $type=(string)($outcome['outcome_type']??'');
        if(empty($outcome)||!in_array($type,array('increment','promotion_increment'),true))return array();
        $effectiveDate=(string)($outcome['effective_date']??'');
        if($effectiveDate==='')return array('ready'=>false,'salary_status'=>'unknown','message'=>'Effective date is required before salary execution.');
        $readiness=$this->compensationReadiness($brandId,(int)$outcome['employee_id'],$effectiveDate);
        if((string)($readiness['salary_status']??'')!=='active'){
            return array(
                'ready'=>false,
                'salary_status'=>'missing',
                'compensation_execution'=>'blocked',
                'payroll_payment'=>$readiness['payroll_payment']??'blocked',
                'bank_status'=>$readiness['bank_status']??'missing',
                'message'=>'Salary setup required before this compensation change can be executed.',
                'setup_salary_url'=>$readiness['setup_salary_url']??null,
                'current_monthly_ctc'=>null,
                'current_annual_ctc'=>null,
                'increase_amount'=>null,
                'proposed_monthly_ctc'=>null,
            );
        }
        $terms=$this->approvedIncrementTerms($outcome);
        if(!$this->tableExists('hrms_employee_salary_structures'))return array('ready'=>false,'message'=>'Payroll salary structures are not installed.');
        $duplicate=$this->fetchOne('SELECT id FROM hrms_employee_salary_structures WHERE brand_id=? AND user_id=? AND effective_from=? LIMIT 1',array($brandId,(int)$outcome['employee_id'],$effectiveDate));
        if(!empty($duplicate['id']))return array('ready'=>false,'salary_status'=>'active','message'=>'A salary structure already exists on the approved effective date. Review Payroll salary history before applying this increment.');
        $current=$this->fetchOne("SELECT * FROM hrms_employee_salary_structures WHERE brand_id=? AND user_id=? AND status='active' AND effective_from<=? AND (effective_to IS NULL OR effective_to>=?) ORDER BY effective_from DESC,id DESC LIMIT 1",array($brandId,(int)$outcome['employee_id'],$effectiveDate,$effectiveDate));
        if(empty($current['id']))return array('ready'=>false,'salary_status'=>'missing','message'=>'No active salary structure covers the approved effective date.');
        $oldCtc=(float)($current['monthly_ctc']??0);$oldGross=(float)($current['monthly_gross']??0);
        $baseline=$oldCtc>0?$oldCtc:($oldGross>0?$oldGross:0);
        if($baseline<=0)return array('ready'=>false,'salary_status'=>'missing','message'=>'Current salary baseline is missing or zero.');
        $increase=$terms['amount']>0?round((float)$terms['amount'],2):round($baseline*((float)$terms['percent']/100),2);
        $percent=$terms['percent']>0?(float)$terms['percent']:round(($increase/$baseline)*100,2);
        $newCtc=round($baseline+$increase,2);
        return array(
            'ready'=>$newCtc>$baseline,
            'salary_status'=>'active',
            'compensation_execution'=>'ready',
            'payroll_payment'=>$readiness['payroll_payment']??'needs_bank_account',
            'bank_status'=>$readiness['bank_status']??'missing',
            'bank_label'=>$readiness['bank_label']??null,
            'salary_structure_id'=>(int)$current['id'],
            'current_monthly_ctc'=>$baseline,
            'current_annual_ctc'=>round($baseline*12,2),
            'current_monthly_gross'=>$oldGross>0?$oldGross:$baseline,
            'new_monthly_ctc'=>$newCtc,
            'new_annual_ctc'=>round($newCtc*12,2),
            'new_monthly_gross'=>$oldGross>0?round($oldGross*($newCtc/$baseline),2):$newCtc,
            'increase_percentage'=>$percent,
            'increase_amount'=>$increase,
            'effective_date'=>$effectiveDate,
            'approval_mode'=>$terms['mode']??'percentage',
            'setup_salary_url'=>$readiness['setup_salary_url']??null,
            'open_bank_url'=>$readiness['open_bank_url']??null,
        );
    }

    private function applyApprovedSalaryIncrement($brandId, int $actorId, array $outcome): array
    {
        $preview=$this->salaryIncrementPreview($brandId,(int)$outcome['id']);
        if(empty($preview['ready']))throw new \LogicException((string)($preview['message']??'Salary increment is not ready for execution.'));
        $effectiveDate=(string)$preview['effective_date'];
        $employeeId=(int)$outcome['employee_id'];
        $duplicate=$this->fetchOne('SELECT id FROM hrms_employee_salary_structures WHERE brand_id=? AND user_id=? AND effective_from=? LIMIT 1',array($brandId,$employeeId,$effectiveDate));
        if(!empty($duplicate['id']))throw new \LogicException('A salary structure already exists on the approved effective date. Review Payroll salary history before applying this increment.');
        $current=$this->fetchOne("SELECT * FROM hrms_employee_salary_structures WHERE brand_id=? AND user_id=? AND status='active' AND effective_from<? AND (effective_to IS NULL OR effective_to>=?) ORDER BY effective_from DESC,id DESC LIMIT 1",array($brandId,$employeeId,$effectiveDate,$effectiveDate));
        if(empty($current['id']))throw new \LogicException('No active salary structure can be revised on the approved effective date.');
        $oldCtc=(float)($current['monthly_ctc']??0);$oldGross=(float)($current['monthly_gross']??0);
        $baseline=$oldCtc>0?$oldCtc:($oldGross>0?$oldGross:0);
        $newCtc=(float)($preview['new_monthly_ctc']??$preview['new_monthly_gross']??0);
        if($baseline<=0||$newCtc<=$baseline)throw new \LogicException('The approved increment does not produce a higher salary.');
        $ratio=$newCtc/$baseline;
        $newGross=$oldGross>0?round($oldGross*$ratio,2):$newCtc;
        $next=$this->fetchOne("SELECT effective_from FROM hrms_employee_salary_structures WHERE brand_id=? AND user_id=? AND effective_from>? AND status='active' ORDER BY effective_from ASC LIMIT 1",array($brandId,$employeeId,$effectiveDate));
        $newEffectiveTo=!empty($next['effective_from'])?date('Y-m-d',strtotime((string)$next['effective_from'].' -1 day')):null;
        $copyFields=array('salary_template_id','employee_code_snapshot','employee_name_snapshot','structure_name','pf_enabled','esi_enabled','professional_tax_enabled','tds_enabled','bonus_enabled','overtime_enabled','unused_cl_reward_enabled','statutory_config_json','component_config_json','payroll_bank_account_id','payroll_payment_mode','bank_verification_required');
        $row=array();foreach($copyFields as $field){if(array_key_exists($field,$current))$row[$field]=$current[$field];}
        $row['brand_id']=$brandId;$row['user_id']=$employeeId;
        $row['structure_name']=trim((string)($current['structure_name']??'Salary')).' · PMS Increment #'.(int)$outcome['id'];
        $row['monthly_gross']=round($newGross,2);
        $row['monthly_ctc']=round($newCtc,2);
        foreach(array('basic_amount','hra_amount','allowance_amount','other_earnings_amount') as $field){if(array_key_exists($field,$current))$row[$field]=round(((float)$current[$field])*$ratio,2);}
        $row['effective_from']=$effectiveDate;$row['effective_to']=$newEffectiveTo;$row['status']='active';
        $row['created_by_user_id']=$actorId>0?$actorId:null;$row['updated_by_user_id']=$actorId>0?$actorId:null;$row['created_at']=$this->now();$row['updated_at']=$this->now();
        $newId=$this->insertRow('hrms_employee_salary_structures',$row);
        if($newId<=0)throw new \RuntimeException('Unable to create the revised Payroll salary structure.');
        $this->updateRows('hrms_employee_salary_structures',array('effective_to'=>date('Y-m-d',strtotime($effectiveDate.' -1 day')),'updated_by_user_id'=>$actorId>0?$actorId:null,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>(int)$current['id']));
        $result=array(
            'before'=>array(
                'salary_structure_id'=>(int)$current['id'],
                'monthly_ctc'=>$baseline,
                'monthly_gross'=>$oldGross>0?$oldGross:$baseline,
                'annual_ctc'=>round($baseline*12,2),
                'effective_from'=>$current['effective_from']??null,
                'effective_to'=>$current['effective_to']??null
            ),
            'after'=>array(
                'salary_structure_id'=>(int)$newId,
                'monthly_ctc'=>$newCtc,
                'monthly_gross'=>$newGross,
                'annual_ctc'=>round($newCtc*12,2),
                'effective_from'=>$effectiveDate,
                'effective_to'=>$newEffectiveTo
            ),
            'increase_percentage'=>(float)$preview['increase_percentage'],
            'increase_amount'=>round($newCtc-$baseline,2),
            'approval_mode'=>(string)($preview['approval_mode']??'percentage')
        );
        $this->audit($brandId,$actorId,'performance.outcome.salary_applied','hrms_employee_salary_structures',(int)$newId,$result['before'],$result['after']);
        return $result;
    }

    /** Employee Master stage change is executed only for an approved, current probation employee. */
    private function applyApprovedProbationConfirmation($brandId, int $actorId, array $outcome): array
    {
        $employeeId = (int) ($outcome['employee_id'] ?? 0);
        $effective = (string) ($outcome['effective_date'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $effective) || $effective > date('Y-m-d')) {
            throw new \LogicException('Probation confirmation requires an effective date that is not in the future.');
        }
        $before = $this->fetchOne(
            "SELECT id,employment_stage,employment_type,status FROM hrms_users
             WHERE brand_id=? AND id=? AND user_type='employee' FOR UPDATE",
            array($brandId, $employeeId)
        );
        if (empty($before) || strtolower((string) ($before['employment_stage'] ?? '')) !== 'probation'
            || strtolower((string) ($before['status'] ?? '')) !== 'active') {
            throw new \LogicException('Only an active employee currently on probation can be confirmed.');
        }
        if (!$this->updateRows('hrms_users', array(
            'employment_stage' => 'confirmed',
            'confirmation_date' => $effective,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $employeeId))) {
            throw new \RuntimeException('Employee Master probation confirmation update failed.');
        }
        if ($this->tableExists('hrms_employee_lifecycle_events')) {
            $eventId = $this->insertRow('hrms_employee_lifecycle_events', array(
                'brand_id' => $brandId,
                'user_id' => $employeeId,
                'event_type' => 'confirmed_permanent',
                'old_employment_type' => $before['employment_type'] ?? null,
                'new_employment_type' => $before['employment_type'] ?? null,
                'old_employment_stage' => 'probation',
                'new_employment_stage' => 'confirmed',
                'effective_date' => $effective,
                'review_due_date' => null,
                'notes' => 'Applied by approved PMS Workbench outcome #' . (int) ($outcome['id'] ?? 0),
                'created_by_user_id' => $actorId,
                'created_at' => $this->now(),
            ));
            if ($eventId <= 0) { throw new \RuntimeException('Employee Master lifecycle event could not be recorded.'); }
        }
        return array('employee_id' => $employeeId, 'old_employment_stage' => 'probation',
            'new_employment_stage' => 'confirmed', 'effective_date' => $effective);
    }

    public function markOutcomeComplete($brandId, int $actorId, int $outcomeId, string $comments = ''): array
    {
        $old = $this->getOutcome($brandId,$outcomeId);
        if (empty($old)) { throw new \InvalidArgumentException('Performance outcome was not found.'); }
        if (!in_array((string) ($old['decision'] ?? ''), array('approved','modified'), true)) {
            throw new \LogicException('Only an approved or modified outcome can be completed.');
        }
        if ((string)($old['execution_status'] ?? '') === 'completed') { throw new \LogicException('This Workbench action is already completed.'); }
        if (trim($comments) === '') { throw new \InvalidArgumentException('Execution evidence or note is required.'); }
        $started=$this->db->begin_transaction();
        if (!$started) { throw new \RuntimeException('A transactional Workbench execution could not be started.'); }
        try {
            $locked=$this->fetchOne('SELECT id,decision,execution_status FROM hrms_performance_outcomes WHERE brand_id=? AND id=? FOR UPDATE', array($brandId,$outcomeId));
            if (empty($locked) || (string)($locked['execution_status'] ?? '') === 'completed'
                || !in_array((string)($locked['decision'] ?? ''),array('approved','modified'),true)) {
                throw new \LogicException('This outcome is already executed or is no longer approved.');
            }
            $supported=array('increment','promotion_increment','promotion','role_change','confirm_probation','pip','training','recognition','no_action');
            if (!in_array((string)($old['outcome_type'] ?? ''),$supported,true)) {
                throw new \LogicException('This recommendation has no governed execution integration yet. Do not mark it completed without one.');
            }
            $executionNote=trim($comments);
            $approvedDetailsForSave = json_decode((string)($old['approved_details_json'] ?? ''), true);
            if (!is_array($approvedDetailsForSave)) { $approvedDetailsForSave = array(); }
            if (in_array((string)($old['outcome_type'] ?? ''), array('increment','promotion_increment'), true)) {
                $salary=$this->applyApprovedSalaryIncrement($brandId,$actorId,$old);
                $prevCtc=(float)($salary['before']['monthly_ctc']??$salary['before']['monthly_gross']??0);
                $newCtc=(float)($salary['after']['monthly_ctc']??$salary['after']['monthly_gross']??0);
                $eff=(string)($salary['after']['effective_from']??'');
                $structId=(int)($salary['after']['salary_structure_id']??0);
                $executionNote = $this->formatSalaryRevisionNote($prevCtc,$newCtc,$eff,$structId,(string)$comments);
                $approvedDetailsForSave['salary_revision']=array(
                    'previous_monthly_ctc'=>$prevCtc,
                    'previous_annual_ctc'=>round($prevCtc*12,2),
                    'previous_salary_structure_id'=>(int)($salary['before']['salary_structure_id']??0),
                    'increase_percentage'=>(float)($salary['increase_percentage']??0),
                    'increase_amount'=>(float)($salary['increase_amount']??0),
                    'new_monthly_ctc'=>$newCtc,
                    'new_annual_ctc'=>round($newCtc*12,2),
                    'salary_structure_id'=>$structId,
                    'effective_date'=>$eff,
                    'approval_mode'=>(string)($salary['approval_mode']??'percentage'),
                );
            }
            if (in_array((string)($old['outcome_type'] ?? ''), array('promotion','role_change','promotion_increment'), true)) {
                $placement = $this->applyApprovedRoleChange($brandId, $actorId, $old);
                $approvedDetailsForSave['employee_master_placement'] = $placement;
                $executionNote .= ' Employee Master placement updated to ' . (string) ($placement['designation_name'] ?? 'the approved designation') . '.';
            }
            if ((string)($old['outcome_type'] ?? '') === 'confirm_probation') {
                $confirmation=$this->applyApprovedProbationConfirmation($brandId,$actorId,$old);
                $approvedDetailsForSave['employee_master_confirmation']=$confirmation;
                $executionNote .= ' Employee Master employment stage changed to confirmed.';
            }
            if (in_array((string)($old['outcome_type'] ?? ''),array('pip','training'),true)
                && !$this->tableExists('hrms_performance_development')) {
                throw new \LogicException('The Performance development register is unavailable. Execution cannot be completed.');
            }
            // PIP and learning actions are safe internal Performance records, but are
            // created only at explicit execution (never merely because HR approved).
            if (in_array((string)($old['outcome_type'] ?? ''), array('pip','training'), true) && $this->tableExists('hrms_performance_development')) {
                $source = !empty($old['recommendation_id'])
                    ? $this->fetchOne('SELECT * FROM hrms_performance_recommendations WHERE brand_id=? AND id=? LIMIT 1', array($brandId,(int)$old['recommendation_id']))
                    : array();
                $details = json_decode((string)($old['approved_details_json'] ?? ''), true);
                if (!is_array($details)) { $details = array(); }
                $isPip = (string)$old['outcome_type'] === 'pip';
                $this->saveDevelopment($brandId, $actorId, (int)$old['employee_id'], array(
                    'performance_period_id' => !empty($source['performance_period_id']) ? (int)$source['performance_period_id'] : null,
                    'source_review_id' => !empty($old['review_id']) ? (int)$old['review_id'] : null,
                    'type' => $isPip ? 'pip' : 'training',
                    'title' => $isPip ? 'Performance Improvement Plan' : (string)($details['proposed_action'] ?? 'Learning / Development Action'),
                    'description' => trim($comments),
                    'due_date' => $this->optionalDate($details[$isPip?'review_date':'target_date'] ?? '', $isPip?'Review date':'Target date'),
                    'status' => 'active',
                ));
        }
        $data = array(
            'execution_status' => 'completed',
            'execution_completed_at' => $this->now(),
            'execution_completed_by_user_id' => $actorId,
                'execution_notes' => $executionNote,
                'approved_details_json' => !empty($approvedDetailsForSave)
                    ? json_encode($approvedDetailsForSave, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : ($old['approved_details_json'] ?? null),
            'updated_at' => $this->now(),
        );
            if (!$this->updateRows('hrms_performance_outcomes', $data, array('brand_id' => $brandId, 'id' => $outcomeId))) {
                throw new \RuntimeException('Workbench execution state could not be saved.');
            }
            if($started)$this->db->commit();
        } catch (\Throwable $e) {
            if($started)$this->db->rollback();
            throw $e;
        }
        $row = $this->getOutcome($brandId,$outcomeId);
        $this->audit($brandId, $actorId, 'performance.outcome.execution_completed', 'hrms_performance_outcomes', $outcomeId, $old, $row);
        return $row;
    }

    private function applyApprovedRoleChange($brandId, int $actorId, array $outcome): array
    {
        $employeeId = (int) ($outcome['employee_id'] ?? 0);
        $details = json_decode((string) ($outcome['approved_details_json'] ?? ''), true);
        if (!is_array($details)) { $details = array(); }
        $designationRef = trim((string) ($details['proposed_designation'] ?? ''));
        $departmentRef = trim((string) ($details['proposed_department'] ?? ''));
        if ($employeeId <= 0 || $designationRef === '') {
            throw new \LogicException('The approved role change is missing an employee or proposed designation.');
        }

        $employee = $this->fetchOne(
            "SELECT id,branch_id,department_id,designation_id FROM hrms_users
             WHERE brand_id=? AND id=? AND user_type='employee' LIMIT 1 FOR UPDATE",
            array($brandId, $employeeId)
        );
        if (empty($employee)) { throw new \LogicException('Employee Master could not find the employee for this role change.'); }

        $departmentId = (int) ($employee['department_id'] ?? 0);
        if ($departmentRef !== '') {
            $department = $this->fetchOne(
                "SELECT id FROM hrms_departments
                 WHERE brand_id=? AND branch_id=? AND status='active' AND (id=? OR department_name=?) LIMIT 1",
                array($brandId, \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? ''), ctype_digit($departmentRef) ? (int) $departmentRef : 0, $departmentRef)
            );
            if (empty($department['id'])) {
                throw new \LogicException('The approved department is not active in the employee branch.');
            }
            $departmentId = (int) $department['id'];
        }
        $designation = $this->fetchOne(
            "SELECT id,designation_name FROM hrms_designations
             WHERE brand_id=? AND department_id=? AND status='active' AND (id=? OR designation_name=?) LIMIT 1",
            array($brandId, $departmentId, ctype_digit($designationRef) ? (int) $designationRef : 0, $designationRef)
        );
        if (empty($designation['id'])) {
            throw new \LogicException('The approved designation is not an active designation in the selected department.');
        }

        $effectiveDate = trim((string) ($outcome['decision_effective_date'] ?? ($outcome['effective_date'] ?? '')));
        if ($effectiveDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveDate)) {
            throw new \LogicException('The approved role change is missing a valid effective date.');
        }
        $currentAssignment = $this->fetchOne(
            "SELECT reports_to_user_id FROM hrms_employee_job_assignments
             WHERE brand_id=? AND user_id=? AND status='active'
             ORDER BY effective_from DESC,id DESC LIMIT 1",
            array($brandId, $employeeId)
        );
        if (!$this->updateRows('hrms_users', array(
            'department_id' => $departmentId,
            'designation_id' => (int) $designation['id'],
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $employeeId))) {
            throw new \RuntimeException('Employee Master role update failed.');
        }
        $history = (new EmployeeJobAssignmentService(new EmployeeBaseModel($this->db)))->syncCurrent(
            $brandId,
            $employeeId,
            array(
                'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? ''),
                'department_id' => $departmentId,
                'designation_id' => (int) $designation['id'],
                'manager_user_id' => (int) ($currentAssignment['reports_to_user_id'] ?? 0),
            ),
            $effectiveDate,
            $actorId,
            (int) ($employee['designation_id'] ?? 0) !== (int) $designation['id'] ? 'promotion' : 'transfer',
            'performance_workbench',
            'Approved Performance outcome #' . (int) ($outcome['id'] ?? 0) . '.'
        );
        if (empty($history['ok'])) {
            throw new \RuntimeException((string) ($history['message'] ?? 'Employee Master assignment history update failed.'));
        }
        return array(
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? ''),
            'department_id' => $departmentId,
            'designation_id' => (int) $designation['id'],
            'designation_name' => (string) $designation['designation_name'],
            'effective_date' => $effectiveDate,
            'assignment_id' => (int) ($history['assignment_id'] ?? 0),
        );
    }

    public function listCheckins($brandId, int $employeeId, int $periodId = 0): array
    {
        $where = 'c.brand_id=? AND c.employee_id=?';
        $params = array($brandId, $employeeId);
        if ($periodId > 0) { $where .= ' AND c.performance_period_id=?'; $params[] = $periodId; }
        return $this->fetchAll(
            "SELECT c.*,m.display_name manager_name FROM hrms_performance_checkins c LEFT JOIN hrms_users m ON m.id=c.manager_id AND m.brand_id=c.brand_id WHERE {$where} ORDER BY c.checkin_date DESC,c.id DESC",
            $params
        );
    }

    public function saveCheckin($brandId, int $actorId, int $employeeId, array $payload): array
    {
        if (empty($this->employee($brandId, $employeeId))) { throw new \InvalidArgumentException('Employee was not found.'); }
        $periodId = (int) ($payload['performance_period_id'] ?? 0);
        if ($periodId > 0 && empty($this->getPeriod($brandId, $periodId))) { throw new \InvalidArgumentException('Performance period was not found.'); }
        $managerId = (int) ($payload['manager_id'] ?? $actorId);
        $id = $this->insertRow('hrms_performance_checkins', array(
            'brand_id' => $brandId,
            'employee_id' => $employeeId,
            'manager_id' => $managerId,
            'performance_period_id' => $periodId > 0 ? $periodId : null,
            'checkin_date' => $this->requireDate($payload['checkin_date'] ?? date('Y-m-d'), 'Check-in date'),
            'employee_comment' => $this->nullIfEmpty($payload['employee_comment'] ?? ''),
            'manager_comment' => $this->nullIfEmpty($payload['manager_comment'] ?? ''),
            'support_needed' => $this->nullIfEmpty($payload['support_needed'] ?? ''),
            'next_action' => $this->nullIfEmpty($payload['next_action'] ?? ''),
            'created_by_user_id' => $actorId,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($id <= 0) { throw new \RuntimeException('Unable to save performance check-in.'); }
        $row = $this->fetchOne('SELECT * FROM hrms_performance_checkins WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $id));
        $this->audit($brandId, $actorId, 'performance.checkin.created', 'hrms_performance_checkins', $id, array(), $row);
        return $row;
    }

    public function listDevelopment($brandId, int $employeeId, int $periodId = 0): array
    {
        $where = 'brand_id=? AND employee_id=?';
        $params = array($brandId, $employeeId);
        if ($periodId > 0) { $where .= ' AND performance_period_id=?'; $params[] = $periodId; }
        return $this->fetchAll("SELECT * FROM hrms_performance_development WHERE {$where} ORDER BY COALESCE(due_date,'9999-12-31'),id DESC", $params);
    }

    public function saveDevelopment($brandId, int $actorId, int $employeeId, array $payload, int $recordId = 0): array
    {
        $types = array('training','coaching','mentoring','development_goal','pip');
        $statuses = array('planned','active','completed','cancelled');
        if (empty($this->employee($brandId, $employeeId))) { throw new \InvalidArgumentException('Employee was not found.'); }
        $type = strtolower(trim((string) ($payload['type'] ?? '')));
        $status = strtolower(trim((string) ($payload['status'] ?? 'planned')));
        $title = trim((string) ($payload['title'] ?? ''));
        if (!in_array($type, $types, true)) { throw new \InvalidArgumentException('Invalid development type.'); }
        if (!in_array($status, $statuses, true)) { throw new \InvalidArgumentException('Invalid development status.'); }
        if ($title === '') { throw new \InvalidArgumentException('Development title is required.'); }
        $old = $recordId > 0 ? $this->fetchOne('SELECT * FROM hrms_performance_development WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $recordId)) : array();
        if ($recordId > 0 && (empty($old) || (int) $old['employee_id'] !== $employeeId)) { throw new \InvalidArgumentException('Development record was not found.'); }
        $data = array(
            'employee_id' => $employeeId,
            'performance_period_id' => !empty($payload['performance_period_id']) ? (int) $payload['performance_period_id'] : null,
            'source_review_id' => !empty($payload['source_review_id']) ? (int) $payload['source_review_id'] : null,
            'type' => $type,
            'title' => $title,
            'description' => $this->nullIfEmpty($payload['description'] ?? ''),
            'due_date' => $this->optionalDate($payload['due_date'] ?? null, 'Development due date'),
            'status' => $status,
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        );
        if ($recordId > 0) {
            $this->updateRows('hrms_performance_development', $data, array('brand_id' => $brandId, 'id' => $recordId));
        } else {
            $data['brand_id'] = $brandId; $data['created_by_user_id'] = $actorId; $data['created_at'] = $this->now();
            $recordId = $this->insertRow('hrms_performance_development', $data);
        }
        if ($recordId <= 0) { throw new \RuntimeException('Unable to save development record.'); }
        $row = $this->fetchOne('SELECT * FROM hrms_performance_development WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $recordId));
        $this->audit($brandId, $actorId, empty($old) ? 'performance.development.created' : 'performance.development.updated', 'hrms_performance_development', $recordId, $old, $row);
        return $row;
    }

    public function listReviewTypes($brandId): array
    {
        $this->ensureReviewTypes($brandId, 0);
        return $this->fetchAll('SELECT * FROM hrms_performance_review_types WHERE brand_id=? ORDER BY sort_order,id', array($brandId));
    }

    public function getReviewType($brandId, string $type): array
    {
        $this->ensureReviewTypes($brandId, 0);
        return $this->fetchOne('SELECT * FROM hrms_performance_review_types WHERE brand_id=? AND review_type=? LIMIT 1', array($brandId, $type));
    }

    public function saveReviewType($brandId, int $actorId, array $payload): array
    {
        $type = strtolower(trim((string) ($payload['review_type'] ?? '')));
        if (!in_array($type, self::REVIEW_TYPES, true) || $type === 'custom') { throw new \InvalidArgumentException('Invalid built-in review type.'); }
        $this->ensureReviewTypes($brandId, $actorId);
        $old = $this->getReviewType($brandId, $type);
        $this->updateRows('hrms_performance_review_types', array(
            'is_enabled' => !empty($payload['is_enabled']) ? 1 : 0,
            'self_review_required' => !empty($payload['self_review_required']) ? 1 : 0,
            'manager_review_required' => array_key_exists('manager_review_required', $payload) && empty($payload['manager_review_required']) ? 0 : 1,
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'review_type' => $type));
        $row = $this->getReviewType($brandId, $type);
        $this->audit($brandId, $actorId, 'performance.review_type.updated', 'hrms_performance_review_types', (int) ($row['id'] ?? 0), $old, $row);
        return $row;
    }

    public function ensureReviewTypes($brandId, int $actorId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_performance_review_types')) { return; }
        // Seeding only needs to run once per request (it is called from several list/read paths).
        static $seededReviewTypes = array();
        $seedKey = (string) $brandId;
        if (isset($seededReviewTypes[$seedKey])) { return; }
        $seededReviewTypes[$seedKey] = true;
        $defaults = array(
            array('annual','Annual',1,1,1), array('probation','Probation',1,0,1),
            array('internship','Internship',1,0,1), array('contract','Contract',1,0,1),
            array('pip','PIP',1,0,1),
        );
        foreach ($defaults as $index => $item) {
            $existing = $this->fetchOne('SELECT id FROM hrms_performance_review_types WHERE brand_id=? AND review_type=? LIMIT 1', array($brandId, $item[0]));
            if (!empty($existing)) { continue; }
            $this->insertRow('hrms_performance_review_types', array(
                'brand_id'=>$brandId,'review_type'=>$item[0],'label'=>$item[1],'is_enabled'=>$item[2],
                'self_review_required'=>$item[3],'manager_review_required'=>$item[4],'sort_order'=>$index + 1,
                'created_by_user_id'=>$actorId > 0 ? $actorId : null,'updated_by_user_id'=>$actorId > 0 ? $actorId : null,
                'created_at'=>$this->now(),'updated_at'=>$this->now(),
            ));
        }
    }

    public function getSettings($brandId): array
    {
        $defaults = array(
            'employees_can_update_progress'=>true,
            'managers_can_adjust_progress'=>true,
            'objective_weighting_enabled'=>true,
            'manager_verification_required'=>true,
        );
        $rows = $this->fetchAll('SELECT setting_key,setting_value FROM hrms_performance_settings WHERE brand_id=?', array($brandId));
        foreach ($rows as $row) { $defaults[(string) $row['setting_key']] = (string) $row['setting_value'] === '1'; }
        return $defaults;
    }

    public function saveSettings($brandId, int $actorId, array $payload): array
    {
        $allowed = array('employees_can_update_progress','managers_can_adjust_progress','objective_weighting_enabled','manager_verification_required');
        foreach ($allowed as $key) {
            if (!array_key_exists($key, $payload)) { continue; }
            $existing = $this->fetchOne('SELECT id FROM hrms_performance_settings WHERE brand_id=? AND setting_key=? LIMIT 1', array($brandId, $key));
            $data = array('setting_value'=>!empty($payload[$key]) ? '1' : '0','updated_by_user_id'=>$actorId,'updated_at'=>$this->now());
            if (!empty($existing)) { $this->updateRows('hrms_performance_settings', $data, array('brand_id'=>$brandId,'setting_key'=>$key)); }
            else { $data['brand_id']=$brandId; $data['setting_key']=$key; $data['created_by_user_id']=$actorId; $data['created_at']=$this->now(); $this->insertRow('hrms_performance_settings',$data); }
        }
        $settings = $this->getSettings($brandId);
        $this->audit($brandId, $actorId, 'performance.settings.updated', 'hrms_performance_settings', 0, array(), $settings);
        return $settings;
    }


    /* ---------------------------------------------------------------------
     * Performance PMS V2: existing objectives are KRAs; KPIs sit beneath.
     * ------------------------------------------------------------------ */

    public function listKpis($brandId, int $kraId, bool $includeCancelled = false): array
    {
        $kra = $this->getObjective($brandId, $kraId);
        if (empty($kra)) {
            throw new \InvalidArgumentException('KRA was not found.');
        }
        $where = 'k.brand_id=? AND k.kra_id=?';
        $params = array($brandId, $kraId);
        if (!$includeCancelled) {
            $where .= " AND k.status<>'cancelled'";
        }
        return $this->fetchAll(
            "SELECT k.*,
                    (SELECT COUNT(*) FROM hrms_performance_kpi_evidence e WHERE e.brand_id=k.brand_id AND e.kpi_id=k.id) AS evidence_count
             FROM hrms_performance_kpis k
             WHERE {$where}
             ORDER BY COALESCE(k.due_date,'9999-12-31') ASC,k.id ASC",
            $params
        );
    }

    public function getKpi($brandId, int $kpiId): array
    {
        return $this->fetchOne(
            "SELECT k.*,o.employee_id,o.performance_period_id,o.manager_id,o.title AS kra_title,p.status AS period_status
             FROM hrms_performance_kpis k
             INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id AND o.brand_id=k.brand_id
             LEFT JOIN hrms_performance_periods p ON p.id=o.performance_period_id AND p.brand_id=o.brand_id
             WHERE k.brand_id=? AND k.id=? LIMIT 1",
            array($brandId, $kpiId)
        );
    }

    public function saveKpi($brandId, int $actorId, int $kraId, array $payload, int $kpiId = 0): array
    {
        $kra = $this->getObjective($brandId, $kraId);
        if (empty($kra)) { throw new \InvalidArgumentException('KRA was not found.'); }
        if ((string) ($kra['period_status'] ?? '') === 'closed' || in_array((string) ($kra['status'] ?? ''), array('completed','cancelled'), true)) {
            throw new \LogicException('KPIs cannot be changed for a completed, cancelled, or closed-period KRA.');
        }
        $title = trim((string) ($payload['title'] ?? ''));
        if ($title === '') { throw new \InvalidArgumentException('KPI title is required.'); }
        $mode = strtolower(trim((string) ($payload['progress_mode'] ?? 'percentage')));
        if (!in_array($mode, array('percentage','binary'), true)) { throw new \InvalidArgumentException('Invalid KPI progress mode.'); }
        $weight = null;
        if (array_key_exists('weight', $payload) && $payload['weight'] !== '' && $payload['weight'] !== null) {
            if (!is_numeric($payload['weight'])) { throw new \InvalidArgumentException('KPI weight must be numeric.'); }
            $weight = round((float) $payload['weight'], 2);
            if ($weight <= 0 || $weight > 100) { throw new \InvalidArgumentException('KPI weight must be greater than 0 and no more than 100.'); }
            $sum = $this->fetchOne(
                "SELECT COALESCE(SUM(weight),0) total_weight FROM hrms_performance_kpis WHERE brand_id=? AND kra_id=? AND id<>? AND status<>'cancelled'",
                array($brandId, $kraId, $kpiId)
            );
            if (round((float) ($sum['total_weight'] ?? 0) + $weight, 2) > 100.00) {
                throw new \LogicException('KPI weights within one KRA cannot exceed 100%.');
            }
        }
        $due = $this->optionalDate($payload['due_date'] ?? null, 'KPI due date');
        $old = array();
        if ($kpiId > 0) {
            $old = $this->getKpi($brandId, $kpiId);
            if (empty($old) || (int) ($old['kra_id'] ?? 0) !== $kraId) { throw new \InvalidArgumentException('KPI was not found.'); }
            if (in_array((string) ($old['status'] ?? ''), array('submitted','verified'), true)) {
                throw new \LogicException('Submitted or verified KPIs cannot be edited. Return the KPI before changing its definition.');
            }
        }
        $data = array(
            'kra_id'=>$kraId,'title'=>$title,'description'=>$this->nullIfEmpty($payload['description'] ?? ''),
            'target_text'=>$this->nullIfEmpty($payload['target_text'] ?? ''),'progress_mode'=>$mode,'weight'=>$weight,'due_date'=>$due,
            'updated_by_user_id'=>$actorId,'updated_at'=>$this->now(),
        );
        if ($kpiId > 0) {
            if (!$this->updateRows('hrms_performance_kpis',$data,array('brand_id'=>$brandId,'id'=>$kpiId))) throw new \RuntimeException('Unable to update KPI.');
        } else {
            $data['brand_id']=$brandId;$data['employee_progress']=0;$data['status']='not_started';$data['verification_status']='pending';
            $data['created_by_user_id']=$actorId;$data['created_at']=$this->now();
            $kpiId=$this->insertRow('hrms_performance_kpis',$data);
            if ($kpiId<=0) throw new \RuntimeException('Unable to create KPI.');
        }
        $row=$this->getKpi($brandId,$kpiId);
        $this->syncKraFromKpis($brandId,$actorId,$kraId);
        $this->audit($brandId,$actorId,empty($old)?'performance.kpi.created':'performance.kpi.updated','hrms_performance_kpis',$kpiId,$old,$row);
        return $row;
    }

    public function updateKpiProgress($brandId, int $actorId, int $kpiId, float $progress, string $comment = '', string $evidenceReference = ''): array
    {
        $kpi=$this->getKpi($brandId,$kpiId);
        if (empty($kpi)) throw new \InvalidArgumentException('KPI was not found.');
        $currentStatus = (string) ($kpi['status'] ?? 'not_started');
        if ((string)($kpi['period_status']??'')==='closed' || in_array($currentStatus, array('cancelled','submitted','verified'), true)) {
            throw new \LogicException('This KPI is locked. Submitted KPIs can only be changed after the manager returns them.');
        }
        $progress=$this->normalizeProgress($progress);
        if ((string)($kpi['progress_mode']??'percentage')==='binary' && !in_array($progress,array(0.0,100.0),true)) {
            throw new \InvalidArgumentException('Binary KPIs must be 0% or 100%.');
        }
        $status=$progress<=0?'not_started':'in_progress';
        $now=$this->now();
        $updateId=$this->insertRow('hrms_performance_kpi_updates',array(
            'brand_id'=>$brandId,'kpi_id'=>$kpiId,'employee_id'=>(int)$kpi['employee_id'],'progress'=>$progress,
            'comment'=>$this->nullIfEmpty($comment),'evidence_reference'=>$this->nullIfEmpty($evidenceReference),'status_after'=>$status,
            'updated_by_user_id'=>$actorId,'created_at'=>$now,
        ));
        if ($updateId<=0) throw new \RuntimeException('Unable to save KPI progress.');
        if (trim($evidenceReference)!=='') {
            $this->addKpiEvidence($brandId,$actorId,$kpiId,array('reference_type'=>'text','reference_value'=>$evidenceReference,'label'=>'Progress evidence'));
        }
        $this->updateRows('hrms_performance_kpis',array(
            'employee_progress'=>$progress,'manager_verified_progress'=>null,'status'=>$status,'verification_status'=>'pending',
            'submitted_at'=>null,'verified_at'=>null,'updated_by_user_id'=>$actorId,'updated_at'=>$now,
        ),array('brand_id'=>$brandId,'id'=>$kpiId));
        $this->syncKraFromKpis($brandId,$actorId,(int)$kpi['kra_id']);
        return array('kpi'=>$this->getKpi($brandId,$kpiId),'update_id'=>$updateId);
    }

    public function addKpiEvidence($brandId, int $actorId, int $kpiId, array $payload): array
    {
        $kpi=$this->getKpi($brandId,$kpiId);
        if (empty($kpi)) throw new \InvalidArgumentException('KPI was not found.');
        $currentStatus = (string) ($kpi['status'] ?? 'not_started');
        if ((string)($kpi['period_status']??'')==='closed' || in_array($currentStatus, array('cancelled','submitted','verified'), true)) {
            throw new \LogicException('Evidence cannot be changed while this KPI is locked for review or already verified.');
        }
        $type=strtolower(trim((string)($payload['reference_type']??'text')));
        if (!in_array($type,array('file_ref','link','text'),true)) throw new \InvalidArgumentException('Invalid evidence type.');
        $value=trim((string)($payload['reference_value']??''));
        if ($value==='') throw new \InvalidArgumentException('Evidence reference is required.');
        $id=$this->insertRow('hrms_performance_kpi_evidence',array(
            'brand_id'=>$brandId,'kpi_id'=>$kpiId,'employee_id'=>(int)$kpi['employee_id'],'label'=>$this->nullIfEmpty($payload['label']??''),
            'reference_type'=>$type,'reference_value'=>$value,'created_by_user_id'=>$actorId,'created_at'=>$this->now(),
        ));
        if ($id<=0) throw new \RuntimeException('Unable to save KPI evidence.');
        return $this->fetchOne('SELECT * FROM hrms_performance_kpi_evidence WHERE brand_id=? AND id=?',array($brandId,$id));
    }

    public function getKpiEvidence($brandId, int $evidenceId): array
    {
        return $this->fetchOne(
            "SELECT e.*,k.kra_id,o.employee_id AS kra_employee_id,o.performance_period_id,o.manager_id
             FROM hrms_performance_kpi_evidence e
             INNER JOIN hrms_performance_kpis k ON k.id=e.kpi_id AND k.brand_id=e.brand_id
             INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id AND o.brand_id=k.brand_id
             WHERE e.brand_id=? AND e.id=? LIMIT 1",
            array($brandId,$evidenceId)
        );
    }

    public function submitKpi($brandId, int $actorId, int $kpiId, string $comment = ''): array
    {
        $kpi=$this->getKpi($brandId,$kpiId);
        if (empty($kpi)) throw new \InvalidArgumentException('KPI was not found.');
        if ((string)($kpi['period_status']??'')==='closed') throw new \LogicException('This Performance period is closed.');
        if (in_array((string)($kpi['status']??''), array('submitted','verified','cancelled'), true)) throw new \LogicException('This KPI cannot be submitted in its current status.');
        if ((float)($kpi['employee_progress']??0) < 100.0) throw new \LogicException('Complete the KPI to 100% before submitting it for manager review.');
        $evidence=$this->fetchOne('SELECT COUNT(*) cnt FROM hrms_performance_kpi_evidence WHERE brand_id=? AND kpi_id=?',array($brandId,$kpiId));
        if ((int)($evidence['cnt']??0)<=0) throw new \LogicException('Add proof/evidence before submitting this KPI.');
        $now=$this->now();
        $this->insertRow('hrms_performance_kpi_updates',array(
            'brand_id'=>$brandId,'kpi_id'=>$kpiId,'employee_id'=>(int)$kpi['employee_id'],'progress'=>100.0,
            'comment'=>$this->nullIfEmpty($comment),'evidence_reference'=>null,'status_after'=>'submitted','updated_by_user_id'=>$actorId,'created_at'=>$now,
        ));
        $this->updateRows('hrms_performance_kpis',array('status'=>'submitted','verification_status'=>'pending','submitted_at'=>$now,'updated_by_user_id'=>$actorId,'updated_at'=>$now),array('brand_id'=>$brandId,'id'=>$kpiId));
        $this->syncKraFromKpis($brandId,$actorId,(int)$kpi['kra_id']);
        return $this->getKpi($brandId,$kpiId);
    }

    public function verifyKpi($brandId, int $managerId, int $kpiId, string $decision, ?float $verifiedProgress, string $comment = ''): array
    {
        $kpi=$this->getKpi($brandId,$kpiId);
        if (empty($kpi)) throw new \InvalidArgumentException('KPI was not found.');
        if ((int)($kpi['employee_id'] ?? 0) === $managerId) {
            throw new \LogicException('You cannot verify your own KPI.');
        }
        if ((string)($kpi['status']??'')!=='submitted') throw new \LogicException('Only submitted KPIs can be reviewed.');
        $decision=strtolower(trim($decision));
        if (!in_array($decision,array('verified','adjusted','returned'),true)) throw new \InvalidArgumentException('Invalid KPI review decision.');
        $reported=$this->normalizeProgress((float)($kpi['employee_progress']??0));
        $verified=$decision==='returned'?$reported:$this->normalizeProgress($verifiedProgress===null?$reported:$verifiedProgress);
        if ($decision==='verified') $verified=$reported;
        if ($decision==='adjusted' && abs($verified-$reported)<0.01) $decision='verified';
        $now=$this->now();
        $id=$this->insertRow('hrms_performance_kpi_verifications',array(
            'brand_id'=>$brandId,'kpi_id'=>$kpiId,'manager_id'=>$managerId,'employee_reported_progress'=>$reported,
            'verified_progress'=>$verified,'decision'=>$decision,'comment'=>$this->nullIfEmpty($comment),'reviewed_at'=>$now,'created_at'=>$now,
        ));
        if ($id<=0) throw new \RuntimeException('Unable to save KPI verification.');
        if ($decision==='returned') {
            $update=array('status'=>'returned','verification_status'=>'returned','manager_verified_progress'=>null,'verified_at'=>null);
        } else {
            $update=array('status'=>'verified','verification_status'=>$decision,'manager_verified_progress'=>$verified,'verified_at'=>$now);
        }
        $update['updated_by_user_id']=$managerId;$update['updated_at']=$now;
        $this->updateRows('hrms_performance_kpis',$update,array('brand_id'=>$brandId,'id'=>$kpiId));
        $this->syncKraFromKpis($brandId,$managerId,(int)$kpi['kra_id']);
        return array('kpi'=>$this->getKpi($brandId,$kpiId),'verification_id'=>$id);
    }

    public function kpiHistory($brandId, int $kpiId): array
    {
        return array(
            'updates'=>$this->fetchAll('SELECT * FROM hrms_performance_kpi_updates WHERE brand_id=? AND kpi_id=? ORDER BY id DESC',array($brandId,$kpiId)),
            'evidence'=>$this->fetchAll('SELECT * FROM hrms_performance_kpi_evidence WHERE brand_id=? AND kpi_id=? ORDER BY id DESC',array($brandId,$kpiId)),
            'verifications'=>$this->fetchAll('SELECT v.*,u.display_name AS manager_name FROM hrms_performance_kpi_verifications v LEFT JOIN hrms_users u ON u.id=v.manager_id AND u.brand_id=v.brand_id WHERE v.brand_id=? AND v.kpi_id=? ORDER BY v.id DESC',array($brandId,$kpiId)),
        );
    }

    public function kraKpiSummary($brandId, int $kraId): array
    {
        $rows=$this->listKpis($brandId,$kraId,false);
        if (empty($rows)) return array('kra_id'=>$kraId,'kpi_count'=>0,'reported_achievement'=>null,'verified_achievement'=>null,'all_verified'=>false,'completed'=>false,'weighting_ready'=>true,'weight_total'=>0,'kpis'=>array());
        $allWeighted=true;$weightTotal=0.0;
        foreach($rows as $r){ if($r['weight']===null||$r['weight']===''){$allWeighted=false;} else {$weightTotal+=(float)$r['weight'];} }
        $weightTotal=round($weightTotal,2);$weighted=$allWeighted&&abs($weightTotal-100.0)<0.01;
        $reported=0.0;$effective=0.0;$allVerified=true;$allComplete=true;
        foreach($rows as $r){
            $rp=$this->normalizeProgress((float)($r['employee_progress']??0));
            $vs=(string)($r['verification_status']??'pending');
            $hasVerified=in_array($vs,array('verified','adjusted'),true)&&$r['manager_verified_progress']!==null&&$r['manager_verified_progress']!=='';
            $ep=$hasVerified?$this->normalizeProgress((float)$r['manager_verified_progress']):$rp;
            $factor=$weighted?((float)$r['weight']/100.0):(1.0/count($rows));
            $reported+=$rp*$factor;$effective+=$ep*$factor;
            if(!$hasVerified)$allVerified=false;
            if(!$hasVerified||$ep<100.0||(string)($r['status']??'')!=='verified')$allComplete=false;
        }
        return array('kra_id'=>$kraId,'kpi_count'=>count($rows),'reported_achievement'=>round($reported,2),'verified_achievement'=>round($effective,2),'all_verified'=>$allVerified,'completed'=>$allComplete,'weighting_ready'=>!$allWeighted||$weighted,'weight_total'=>$weightTotal,'kpis'=>$rows);
    }

    public function syncKraFromKpis($brandId, int $actorId, int $kraId): array
    {
        $kra=$this->getObjective($brandId,$kraId);
        if (empty($kra)) return array();
        $summary=$this->kraKpiSummary($brandId,$kraId);
        if ((int)$summary['kpi_count']<=0) return $kra;

        // A KRA is NOT auto-completed when its KPIs reach 100%.
        // All KPIs verified at 100% means the KRA is ready for the manager's final completion action.
        // Once explicitly completed, preserve that state during later summary refreshes.
        $alreadyCompleted=(string)($kra['status']??'')==='completed';
        $status=$alreadyCompleted?'completed':(((float)$summary['reported_achievement']>0)?'in_progress':'not_started');
        $verification='pending';
        if ($summary['all_verified']) {
            $verification='verified';
            foreach($summary['kpis'] as $r){ if((string)($r['verification_status']??'')==='adjusted'){$verification='adjusted';break;} }
        }
        $this->updateRows('hrms_performance_objectives',array(
            'employee_progress'=>(float)$summary['reported_achievement'],
            'manager_verified_progress'=>$summary['all_verified']?(float)$summary['verified_achievement']:null,
            'status'=>$status,'manager_verification_status'=>$verification,
            'last_progress_at'=>$this->now(),'last_verified_at'=>$summary['all_verified']?$this->now():null,
            'updated_by_user_id'=>$actorId,'updated_at'=>$this->now(),
        ),array('brand_id'=>$brandId,'id'=>$kraId));
        return $this->getObjective($brandId,$kraId);
    }

    public function completeKra($brandId, int $managerId, int $kraId, string $comment = ''): array
    {
        $kra=$this->getObjective($brandId,$kraId);
        if (empty($kra)) throw new \InvalidArgumentException('KRA was not found.');
        if ((int)($kra['employee_id']??0)===$managerId) throw new \LogicException('You cannot complete your own KRA.');
        if ((string)($kra['period_status']??'')==='closed') throw new \LogicException('This Performance period is closed.');
        if ((string)($kra['status']??'')==='cancelled') throw new \LogicException('Cancelled KRAs cannot be completed.');
        if ((string)($kra['status']??'')==='completed') return $kra;

        $summary=$this->kraKpiSummary($brandId,$kraId);
        if ((int)($summary['kpi_count']??0)<=0) throw new \LogicException('Add KPIs before completing this KRA.');
        if (empty($summary['weighting_ready'])) throw new \LogicException('KPI weights must be valid before completing this KRA.');
        if (empty($summary['completed'])) throw new \LogicException('Every KPI must be manager-verified at 100% before the KRA can be completed.');

        $verification='verified';
        foreach($summary['kpis'] as $r){ if((string)($r['verification_status']??'')==='adjusted'){$verification='adjusted';break;} }
        $now=$this->now();
        $old=$kra;
        $verificationId=$this->insertRow('hrms_performance_objective_verifications',array(
            'brand_id'=>$brandId,'objective_id'=>$kraId,'manager_id'=>$managerId,
            'employee_reported_progress'=>(float)$summary['reported_achievement'],
            'verified_progress'=>(float)$summary['verified_achievement'],
            'verification_status'=>$verification,'comment'=>$this->nullIfEmpty($comment),
            'reviewed_at'=>$now,'created_at'=>$now,
        ));
        if($verificationId<=0) throw new \RuntimeException('Unable to save KRA completion verification.');
        $this->updateRows('hrms_performance_objectives',array(
            'employee_progress'=>(float)$summary['reported_achievement'],
            'manager_verified_progress'=>(float)$summary['verified_achievement'],
            'status'=>'completed','manager_verification_status'=>$verification,
            'last_progress_at'=>$now,'last_verified_at'=>$now,'completed_at'=>$now,
            'updated_by_user_id'=>$managerId,'updated_at'=>$now,
        ),array('brand_id'=>$brandId,'id'=>$kraId));
        $row=$this->getObjective($brandId,$kraId);
        $this->audit($brandId,$managerId,'performance.kra.completed','hrms_performance_objectives',$kraId,$old,array('kra'=>$row,'manager_comment'=>$this->nullIfEmpty($comment)));
        return $row;
    }

    public function ensureDefaultFramework($brandId, int $actorId): array
    {
        $row=$this->fetchOne("SELECT * FROM hrms_performance_frameworks WHERE brand_id=? AND is_default=1 AND status='active' ORDER BY id ASC LIMIT 1",array($brandId));
        if (!empty($row)) return $row;
        $id=$this->insertRow('hrms_performance_frameworks',array(
            'brand_id'=>$brandId,'name'=>'Default Quarterly PMS','rating_scale_max'=>10.0,'review_frequency'=>'quarterly','annual_period_count'=>4,'is_default'=>1,'status'=>'active',
            'created_by_user_id'=>$actorId>0?$actorId:null,'updated_by_user_id'=>$actorId>0?$actorId:null,'created_at'=>$this->now(),'updated_at'=>$this->now(),
        ));
        if ($id<=0) throw new \RuntimeException('Unable to create default PMS framework.');
        $components=array(
            array('technical','Technical / KRA Performance',60.0,'kra_kpi',1),
            array('behavioural','Behavioural',20.0,'reviewer',2),
            array('organization_systems','Dedication to Organization & Systems',10.0,'reviewer',3),
            array('cross_functional','Cross-functional Contribution',10.0,'reviewer',4),
        );
        foreach($components as $c){$this->insertRow('hrms_performance_framework_components',array('brand_id'=>$brandId,'framework_id'=>$id,'component_key'=>$c[0],'name'=>$c[1],'weight'=>$c[2],'source_type'=>$c[3],'sort_order'=>$c[4],'is_active'=>1,'created_by_user_id'=>$actorId>0?$actorId:null,'updated_by_user_id'=>$actorId>0?$actorId:null,'created_at'=>$this->now(),'updated_at'=>$this->now()));}
        $this->ensureDefaultOutcomeRules($brandId,$actorId,$id);
        return $this->fetchOne('SELECT * FROM hrms_performance_frameworks WHERE brand_id=? AND id=?',array($brandId,$id));
    }

    /**
     * $withReadiness=false skips the per-employee launch-readiness scan (the slowest part of this call).
     * Only the PMS Settings builder reads framework launch_readiness; every other page can omit it.
     */
    public function listFrameworks($brandId, bool $withReadiness = true): array
    {
        $this->ensureDefaultFramework($brandId,0);
        $rows=$this->fetchAll('SELECT * FROM hrms_performance_frameworks WHERE brand_id=? ORDER BY is_default DESC,id ASC',array($brandId));
        foreach($rows as &$r){if($withReadiness&&(string)($r['purpose']??'periodic')==='appraisal'){$r['launch_readiness']=$this->appraisalLaunchReadiness($brandId,(int)$r['id']);}$r['components']=$this->listFrameworkComponents($brandId,(int)$r['id']);$r['questions']=$this->listAppraisalQuestions($brandId,(int)$r['id']);$r['applicability']=$this->frameworkApplicability($brandId,(int)$r['id']);$r['reviewer_policy']=$this->frameworkReviewerPolicy($brandId,(int)$r['id']);}
        unset($r); return $rows;
    }

    public function getFramework($brandId, int $frameworkId): array
    {
        $row = $this->fetchOne('SELECT * FROM hrms_performance_frameworks WHERE brand_id=? AND id=? LIMIT 1', array($brandId,$frameworkId));
        if (!empty($row)) { $row['components'] = $this->listFrameworkComponents($brandId,$frameworkId); $row['questions'] = $this->listAppraisalQuestions($brandId,$frameworkId); $row['applicability'] = $this->frameworkApplicability($brandId,$frameworkId); $row['reviewer_policy'] = $this->frameworkReviewerPolicy($brandId,$frameworkId); }
        return $row;
    }

    public function listFrameworkComponents($brandId, int $frameworkId): array
    {
        $rows = $this->fetchAll('SELECT * FROM hrms_performance_framework_components WHERE brand_id=? AND framework_id=? AND is_active=1 ORDER BY sort_order,id',array($brandId,$frameworkId));
        foreach ($rows as &$row) {
            if ((string)($row['component_key']??'') === 'learning') { $row['name'] = 'Learning / New Skills'; }
            if ((string)($row['component_key']??'') === 'manager_rating') { $row['name'] = 'HOD Review'; }
            $row['reviewer_groups'] = array_map(function ($r) { return (string) $r['reviewer_group']; }, $this->fetchAll('SELECT reviewer_group FROM hrms_performance_component_reviewers WHERE brand_id=? AND framework_component_id=? ORDER BY id', array($brandId,(int)$row['id'])));
        }
        unset($row);
        return $rows;
    }


    public function listAppraisalFrameworks($brandId): array
    {
        $rows = $this->fetchAll("SELECT * FROM hrms_performance_frameworks WHERE brand_id=? AND purpose='appraisal' AND status<>'archived' ORDER BY is_default DESC,id ASC", array($brandId));
        foreach ($rows as &$row) { $row['components'] = $this->listFrameworkComponents($brandId, (int) $row['id']); $row['questions'] = $this->listAppraisalQuestions($brandId, (int) $row['id']); $row['applicability'] = $this->frameworkApplicability($brandId, (int) $row['id']); $row['reviewer_policy'] = $this->frameworkReviewerPolicy($brandId, (int) $row['id']); }
        unset($row);
        return $rows;
    }

    public function defaultAppraisalFramework($brandId): array
    {
        $row = $this->fetchOne("SELECT * FROM hrms_performance_frameworks WHERE brand_id=? AND purpose='appraisal' AND status='active' ORDER BY is_default DESC,id ASC LIMIT 1", array($brandId));
        if (empty($row)) {
            $id = $this->insertRow('hrms_performance_frameworks', array(
                'brand_id'=>$brandId,'name'=>'Standard Appraisal Framework','purpose'=>'appraisal','rating_scale_max'=>10.0,
                'review_frequency'=>'annual','annual_period_count'=>1,'is_default'=>1,'status'=>'active',
                'created_by_user_id'=>null,'updated_by_user_id'=>null,'created_at'=>$this->now(),'updated_at'=>$this->now(),
            ));
            if ($id>0) {
                $components=array(
                    array('performance','KRA / Performance',40.0,'kra_kpi',1),
                    array('attendance','Attendance',20.0,'attendance',2),
                    array('team_cooperation','Team Cooperation / Behaviour',20.0,'manual',3),
                    array('learning','Learning / New Skills',10.0,'learning',4),
                    array('manager_rating','HOD Review',10.0,'manual',5),
                );
                foreach($components as $c){$this->insertRow('hrms_performance_framework_components',array('brand_id'=>$brandId,'framework_id'=>$id,'component_key'=>$c[0],'name'=>$c[1],'weight'=>$c[2],'source_type'=>$c[3],'sort_order'=>$c[4],'is_active'=>1,'created_by_user_id'=>null,'updated_by_user_id'=>null,'created_at'=>$this->now(),'updated_at'=>$this->now()));}
                $this->ensureDefaultOutcomeRules($brandId,0,$id);
            }
            $row = $id>0 ? $this->fetchOne('SELECT * FROM hrms_performance_frameworks WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$id)) : array();
        }
        if (!empty($row)) {
            $this->ensureDefaultOutcomeRules($brandId,0,(int)$row['id']);
            $row['components'] = $this->listFrameworkComponents($brandId, (int) $row['id']);
            $row['questions'] = $this->listAppraisalQuestions($brandId, (int) $row['id']);
            $row['applicability'] = $this->frameworkApplicability($brandId, (int) $row['id']);
            $row['reviewer_policy'] = $this->frameworkReviewerPolicy($brandId, (int) $row['id']);
        }
        return $row;
    }

    /**
     * Appraisal applicability is an Employee Master reference, never a copied
     * employee catalogue. Missing rows retain the backward-compatible all-active
     * behavior until the additive schema is installed.
     */
    public function frameworkApplicability($brandId, int $frameworkId): array
    {
        $default = array('scope_type' => 'all_active', 'employee_ids' => array(), 'employees' => array());
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $frameworkId <= 0 || !$this->tableExists('hrms_performance_framework_applicability')) {
            return $default;
        }
        $rows = $this->fetchAll(
            "SELECT a.scope_type,a.employee_id,u.display_name,u.employee_code,u.work_email,u.department_id,u.designation_id,u.employment_stage,u.employment_type,u.status,
                    d.department_name,des.designation_name
             FROM hrms_performance_framework_applicability a
             LEFT JOIN hrms_users u ON u.id=a.employee_id AND u.brand_id=a.brand_id
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=u.brand_id
             WHERE a.brand_id=? AND a.framework_id=? ORDER BY u.display_name,a.id",
            array($brandId, $frameworkId)
        );
        if (empty($rows)) { return $default; }
        $scope = (string) ($rows[0]['scope_type'] ?? 'all_active');
        if ($scope !== 'selected_employee') { return $default; }
        $ids = array();
        $employees = array();
        foreach ($rows as $row) {
            $employeeId = (int) ($row['employee_id'] ?? 0);
            if ($employeeId <= 0) { continue; }
            $ids[] = $employeeId;
            unset($row['scope_type']);
            $employees[] = $row;
        }
        return array('scope_type' => 'selected_employee', 'employee_ids' => array_values(array_unique($ids)), 'employees' => $employees);
    }

    protected function normalizeFrameworkApplicability($brandId, array $payload): array
    {
        if (!$this->tableExists('hrms_performance_framework_applicability')) {
            throw new \RuntimeException('Appraisal applicability storage is not installed. Run the reviewed Performance applicability SQL first.');
        }
        $scope = strtolower(trim((string) ($payload['scope_type'] ?? 'all_active')));
        if (!in_array($scope, array('all_active','selected_employee'), true)) {
            throw new \InvalidArgumentException('Invalid Appraisal applicability mode.');
        }
        if ($scope === 'all_active') {
            return array('scope_type' => $scope, 'employee_ids' => array());
        }
        $ids = is_array($payload['employee_ids'] ?? null) ? $payload['employee_ids'] : array();
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static function ($id) { return $id > 0; })));
        if (empty($ids)) { throw new \InvalidArgumentException('Select at least one applicable employee.'); }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge(array($brandId), $ids);
        $valid = $this->fetchAll(
            "SELECT id FROM hrms_users WHERE brand_id=? AND status='active' AND user_type IN ('employee','contractor') AND id IN ({$placeholders})",
            $params
        );
        $validIds = array_map(static function ($row) { return (int) $row['id']; }, $valid);
        sort($ids); sort($validIds);
        if ($ids !== $validIds) {
            throw new \InvalidArgumentException('One or more selected employees are inactive or outside the current brand.');
        }
        return array('scope_type' => $scope, 'employee_ids' => $ids);
    }

    public function saveFrameworkApplicability($brandId, int $actorId, int $frameworkId, array $payload): array
    {
        $normalized = $this->normalizeFrameworkApplicability($brandId, $payload);
        $framework = $this->fetchOne('SELECT id FROM hrms_performance_frameworks WHERE brand_id=? AND id=? AND purpose=\'appraisal\' LIMIT 1', array($brandId,$frameworkId));
        if (empty($framework)) { throw new \InvalidArgumentException('Appraisal template was not found.'); }
        if (!$this->db->begin_transaction()) { throw new \RuntimeException('Unable to start Appraisal applicability update.'); }
        try {
            $this->executeStatement('DELETE FROM hrms_performance_framework_applicability WHERE brand_id=? AND framework_id=?', array($brandId,$frameworkId));
            if ($normalized['scope_type'] === 'all_active') {
                $this->insertRow('hrms_performance_framework_applicability', array(
                    'brand_id'=>$brandId,'framework_id'=>$frameworkId,'scope_type'=>'all_active','employee_id'=>null,
                    'created_by_user_id'=>$actorId,'created_at'=>$this->now(),
                ));
            } else {
                foreach ($normalized['employee_ids'] as $employeeId) {
                    $this->insertRow('hrms_performance_framework_applicability', array(
                        'brand_id'=>$brandId,'framework_id'=>$frameworkId,'scope_type'=>'selected_employee','employee_id'=>$employeeId,
                        'created_by_user_id'=>$actorId,'created_at'=>$this->now(),
                    ));
                }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        return $this->frameworkApplicability($brandId,$frameworkId);
    }

    public function isEmployeeApplicableToFramework($brandId, int $frameworkId, int $employeeId): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $frameworkId <= 0 || $employeeId <= 0) { return false; }
        $employee = $this->fetchOne("SELECT id FROM hrms_users WHERE brand_id=? AND id=? AND status='active' AND user_type IN ('employee','contractor') LIMIT 1", array($brandId,$employeeId));
        if (empty($employee)) { return false; }
        $applicability = $this->frameworkApplicability($brandId,$frameworkId);
        if ((string) ($applicability['scope_type'] ?? 'all_active') === 'all_active') { return true; }
        return in_array($employeeId, array_map('intval', $applicability['employee_ids'] ?? array()), true);
    }

    public function defaultAppraisalReviewerPolicy(): array
    {
        return array(
            'peer_strategy'=>'same_department','peer_target'=>5,'peer_minimum'=>3,'peer_aggregation'=>'average',
            'peer_identity_visible_to_employee'=>0,'allow_admin_override'=>1,'exclude_manager'=>1,'exclude_hod'=>1,
            'hr_verification_required'=>1,'hr_verifier_mode'=>'assigned','hr_default_verifier_id'=>0,'component_sources'=>array(
                'performance'=>'hrms_performance','attendance'=>'hrms_attendance','team_cooperation'=>'peer_review',
                // Employee Master owns both relationships, but they are deliberately different roles:
                // Reporting Manager evaluates Learning / New Skills; Department HOD owns the final HOD Review.
                'learning'=>'reporting_manager','manager_rating'=>'department_head',
            ),
        );
    }

    /**
     * Core Appraisal ownership is intentionally fixed to the simplified Employee Master model.
     * Existing launched appraisals keep their frozen policy snapshot; current/future frameworks
     * always expose the new ownership model even when an older stored policy row still contains
     * the previous HOD/Reporting-Manager mapping.
     */
    protected function normalizeAppraisalComponentSources(array $sources): array
    {
        $sources['performance'] = 'hrms_performance';
        $sources['attendance'] = 'hrms_attendance';
        $sources['team_cooperation'] = 'peer_review';
        $sources['learning'] = 'reporting_manager';
        $sources['manager_rating'] = 'department_head';
        return $sources;
    }

    protected function appraisalReviewerComponentKeyForPolicy(string $reviewerType, array $policy): string
    {
        $sources = is_array($policy['component_sources'] ?? null) ? $policy['component_sources'] : array();
        $wantedSource = array('peer'=>'peer_review','manager'=>'reporting_manager','hod'=>'department_head')[$reviewerType] ?? '';
        if ($wantedSource !== '') {
            foreach (array('team_cooperation','learning','manager_rating') as $key) {
                if ((string) ($sources[$key] ?? '') === $wantedSource) { return $key; }
            }
        }
        // Historical compatibility when a very old frozen snapshot has no component source map.
        return $reviewerType === 'peer' ? 'team_cooperation' : ($reviewerType === 'hod' ? 'learning' : ($reviewerType === 'manager' ? 'manager_rating' : ''));
    }

    protected function appraisalFrozenPolicy(array $assignments, array $fallback): array
    {
        foreach ($assignments as $assignment) {
            $snapshot = json_decode((string) ($assignment['policy_snapshot'] ?? ''), true);
            if (!is_array($snapshot) || !is_array($snapshot['policy'] ?? null)) { continue; }
            $frozen = $snapshot['policy'];
            if (!is_array($frozen['component_sources'] ?? null)) {
                // Very old launched appraisals predate component_sources_json. Their
                // historical reviewer meaning was HOD -> Learning and Reporting Manager
                // -> Manager Rating. Preserve that meaning rather than applying today's
                // ownership to an already-launched appraisal.
                $frozen['component_sources'] = array(
                    'performance'=>'hrms_performance','attendance'=>'hrms_attendance','team_cooperation'=>'peer_review',
                    'learning'=>'department_head','manager_rating'=>'reporting_manager',
                );
            }
            return array_merge($fallback, $frozen);
        }
        return $fallback;
    }

    public function frameworkReviewerPolicy($brandId, int $frameworkId): array
    {
        $default = $this->defaultAppraisalReviewerPolicy();
        if ($frameworkId <= 0 || !$this->tableExists('hrms_performance_appraisal_reviewer_policies')) { return $default; }
        $row = $this->fetchOne('SELECT * FROM hrms_performance_appraisal_reviewer_policies WHERE brand_id=? AND framework_id=? LIMIT 1', array($brandId,$frameworkId));
        if (empty($row)) { return $default; }
        $sources = json_decode((string)($row['component_sources_json'] ?? ''), true);
        if (!is_array($sources)) { $sources = $default['component_sources']; }
        $sources = $this->normalizeAppraisalComponentSources($sources);
        return array(
            'peer_strategy'=>(string)$row['peer_strategy'],'peer_target'=>(int)$row['peer_target'],'peer_minimum'=>(int)$row['peer_minimum'],
            'peer_aggregation'=>(string)$row['peer_aggregation'],'peer_identity_visible_to_employee'=>(int)$row['peer_identity_visible_to_employee'],
            'allow_admin_override'=>(int)$row['allow_admin_override'],'exclude_manager'=>(int)$row['exclude_manager'],
            'exclude_hod'=>(int)$row['exclude_hod'],'hr_verification_required'=>(int)$row['hr_verification_required'],
            'hr_verifier_mode'=>in_array((string)($row['hr_verifier_mode']??'assigned'),array('assigned','shared'),true)?(string)$row['hr_verifier_mode']:'assigned',
            'hr_default_verifier_id'=>(int)($row['hr_default_verifier_id']??0),
            'component_sources'=>$sources,
        );
    }

    public function saveFrameworkReviewerPolicy($brandId, int $actorId, int $frameworkId, array $payload): array
    {
        if (!$this->tableExists('hrms_performance_appraisal_reviewer_policies')) {
            throw new \RuntimeException('Final Appraisal reviewer workflow storage is not installed. Run the reviewed final workflow SQL first.');
        }
        $framework=$this->fetchOne("SELECT id FROM hrms_performance_frameworks WHERE brand_id=? AND id=? AND purpose='appraisal' LIMIT 1",array($brandId,$frameworkId));
        if(empty($framework))throw new \InvalidArgumentException('Appraisal template was not found.');
        $strategy=strtolower(trim((string)($payload['peer_strategy']??'same_department')));
        if(!in_array($strategy,array('same_department','same_reporting_team','all_department_peers','auto_select_n'),true))throw new \InvalidArgumentException('Invalid peer reviewer strategy.');
        $target=max(1,min(50,(int)($payload['peer_target']??5)));$minimum=max(1,min($target,(int)($payload['peer_minimum']??3)));
        $sources=is_array($payload['component_sources']??null)?$payload['component_sources']:array();
        $allowedSources=array('hrms_performance','hrms_attendance','peer_review','department_head','reporting_manager','employee_self','manual');
        foreach($sources as $key=>$source){$source=strtolower(trim((string)$source));if(!in_array($source,$allowedSources,true))throw new \InvalidArgumentException('Invalid Appraisal component source.');$sources[(string)$key]=$source;}
        $sources=$this->normalizeAppraisalComponentSources($sources);
        $previousPolicy=$this->frameworkReviewerPolicy($brandId,$frameworkId);
        $hrMode=(string)($payload['hr_verifier_mode']??$previousPolicy['hr_verifier_mode']??'assigned');
        if(!in_array($hrMode,array('assigned','shared'),true))throw new \InvalidArgumentException('Invalid HR verifier assignment mode.');
        $defaultHrId=(int)($payload['hr_default_verifier_id']??$previousPolicy['hr_default_verifier_id']??0);
        if($hrMode==='shared')$defaultHrId=0;
        if($defaultHrId>0&&!$this->isEligibleHrVerifier($brandId,$defaultHrId))throw new \InvalidArgumentException('The selected HR verifier is not an active HR/Admin in this brand.');
        if(!$this->hrVerifierPolicyColumnsInstalled())throw new \RuntimeException('Install the HR verifier policy SQL migration before saving Appraisal reviewer settings.');
        $data=array('peer_strategy'=>$strategy,'peer_target'=>$target,'peer_minimum'=>$minimum,'peer_aggregation'=>'average',
            'peer_identity_visible_to_employee'=>!empty($payload['peer_identity_visible_to_employee'])?1:0,'allow_admin_override'=>array_key_exists('allow_admin_override',$payload)?(!empty($payload['allow_admin_override'])?1:0):1,
            'exclude_manager'=>array_key_exists('exclude_manager',$payload)?(!empty($payload['exclude_manager'])?1:0):1,'exclude_hod'=>array_key_exists('exclude_hod',$payload)?(!empty($payload['exclude_hod'])?1:0):1,
            'hr_verification_required'=>array_key_exists('hr_verification_required',$payload)?(!empty($payload['hr_verification_required'])?1:0):1,
            'hr_verifier_mode'=>$hrMode,'hr_default_verifier_id'=>$defaultHrId>0?$defaultHrId:null,
            'component_sources_json'=>json_encode($sources),'updated_by_user_id'=>$actorId,'updated_at'=>$this->now());
        $existing=$this->fetchOne('SELECT id FROM hrms_performance_appraisal_reviewer_policies WHERE brand_id=? AND framework_id=? LIMIT 1',array($brandId,$frameworkId));
        if(!empty($existing))$this->updateRows('hrms_performance_appraisal_reviewer_policies',$data,array('brand_id'=>$brandId,'id'=>(int)$existing['id']));
        else{$data['brand_id']=$brandId;$data['framework_id']=$frameworkId;$data['created_by_user_id']=$actorId;$data['created_at']=$this->now();$this->insertRow('hrms_performance_appraisal_reviewer_policies',$data);}
        return $this->frameworkReviewerPolicy($brandId,$frameworkId);
    }

    protected function hrVerifierPolicyColumnsInstalled(): bool
    {
        $row=$this->fetchOne("SELECT COUNT(*) AS total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_performance_appraisal_reviewer_policies' AND COLUMN_NAME IN ('hr_verifier_mode','hr_default_verifier_id')");
        return (int)($row['total']??0)===2;
    }

    public function listEligibleHrVerifiers($brandId): array
    {
        return $this->fetchAll("SELECT u.id,u.display_name,u.employee_code,MIN(CASE WHEN r.role_key='hr' THEN 0 ELSE 1 END) AS role_priority
            FROM hrms_users u INNER JOIN hrms_user_roles ur ON ur.user_id=u.id
            INNER JOIN hrms_roles r ON r.id=ur.role_id
            WHERE u.brand_id=? AND u.status='active' AND r.role_key IN ('hr','admin')
            GROUP BY u.id,u.display_name,u.employee_code ORDER BY role_priority,u.display_name,u.id",array($brandId));
    }

    protected function isEligibleHrVerifier($brandId, int $userId): bool
    {
        if($userId<=0)return false;
        $row=$this->fetchOne("SELECT u.id FROM hrms_users u INNER JOIN hrms_user_roles ur ON ur.user_id=u.id
            INNER JOIN hrms_roles r ON r.id=ur.role_id WHERE u.brand_id=? AND u.id=? AND u.status='active'
            AND r.role_key IN ('hr','admin') LIMIT 1",array($brandId,$userId));
        return !empty($row);
    }

    protected function appraisalDepartmentHeadId($brandId, int $employeeId): int
    {
        $row=$this->fetchOne('SELECT d.manager_user_id FROM hrms_users u INNER JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id WHERE u.brand_id=? AND u.id=? AND u.status=\'active\' LIMIT 1',array($brandId,$employeeId));
        $id=(int)($row['manager_user_id']??0);if($id<=0)return 0;
        $active=$this->fetchOne("SELECT id FROM hrms_users WHERE brand_id=? AND id=? AND status='active' LIMIT 1",array($brandId,$id));return empty($active)?0:$id;
    }

    protected function appraisalPeerPool($brandId, array $employee, int $managerId, int $hodId, array $policy): array
    {
        $strategy = (string) ($policy['peer_strategy'] ?? 'same_department');
        $rows = array();

        if ($strategy === 'same_reporting_team' && $managerId > 0) {
            $rows = $this->listDirectReports($brandId, $managerId);
        } else {
            $departmentId = (int) ($employee['department_id'] ?? 0);
            if ($departmentId <= 0) { return array(); }

            $rows = $this->fetchAll(
                "SELECT id,display_name,employee_code,department_id,designation_id,employment_stage,status
                 FROM hrms_users
                 WHERE brand_id=? AND department_id=? AND status='active'
                   AND user_type IN ('employee','contractor')
                 ORDER BY id",
                array($brandId, $departmentId)
            );
        }

        // Self is always excluded. Manager/HOD exclusions remain template-configurable.
        $excluded = array((int) ($employee['id'] ?? 0));
        if (!empty($policy['exclude_manager']) && $managerId > 0) { $excluded[] = $managerId; }
        if (!empty($policy['exclude_hod']) && $hodId > 0) { $excluded[] = $hodId; }

        $rows = array_values(array_filter($rows, static function ($row) use ($excluded) {
            return !in_array((int) ($row['id'] ?? 0), $excluded, true);
        }));

        if ($strategy === 'all_department_peers') { return $rows; }

        // Do not always burden the first N employee IDs. Rotate the stable Employee Master
        // pool by the employee ID, then freeze the selected reviewers when assignments are created.
        $count = count($rows);
        if ($count > 1) {
            $offset = ((int) ($employee['id'] ?? 0)) % $count;
            if ($offset > 0) {
                $rows = array_merge(array_slice($rows, $offset), array_slice($rows, 0, $offset));
            }
        }

        return array_slice($rows, 0, max(1, (int) ($policy['peer_target'] ?? 5)));
    }

    protected function insertAppraisalReviewerAssignment($brandId, int $actorId, int $reviewId, int $employeeId, ?int $reviewerId, string $type, array $snapshot): void
    {
        $this->insertRow('hrms_performance_appraisal_reviewer_assignments',array('brand_id'=>$brandId,'review_id'=>$reviewId,'employee_id'=>$employeeId,
            'reviewer_employee_id'=>$reviewerId&&$reviewerId>0?$reviewerId:null,'reviewer_type'=>$type,'status'=>'pending','assigned_at'=>$this->now(),'due_at'=>null,
            'is_manual_override'=>0,'policy_snapshot'=>json_encode($snapshot),'created_by_user_id'=>$actorId,'updated_by_user_id'=>$actorId,'created_at'=>$this->now(),'updated_at'=>$this->now()));
    }

    public function initializeAppraisalWorkflow($brandId, int $actorId, int $reviewId): array
    {
        if(!$this->tableExists('hrms_performance_appraisal_reviewer_assignments'))return array('available'=>false,'reason'=>'schema_not_installed');
        $review=$this->getReview($brandId,$reviewId);if(empty($review)||(string)($review['review_type']??'')!=='annual')return array();
        $existing=$this->fetchOne('SELECT id FROM hrms_performance_appraisal_reviewer_assignments WHERE brand_id=? AND review_id=? LIMIT 1',array($brandId,$reviewId));if(!empty($existing))return $this->appraisalWorkflowSummary($brandId,$reviewId,true);
        $employee=$this->employee($brandId,(int)$review['employee_id']);$policy=$this->frameworkReviewerPolicy($brandId,(int)$review['framework_id']);
        $framework=$this->getFramework($brandId,(int)$review['framework_id']);
        $managerId=(int)($review['manager_id']??0);if($managerId<=0)$managerId=$this->reportingManagerId($brandId,(int)$review['employee_id']);
        $hodId=$this->appraisalDepartmentHeadId($brandId,(int)$review['employee_id']);
        // Freeze the launch-time template/reviewer configuration. Reviewer tasks must not
        // silently change when Settings are edited after the appraisal has been sent.
        $snapshot=array(
            'policy'=>$policy,
            'framework_id'=>(int)$review['framework_id'],
            'framework_name'=>(string)($framework['name']??''),
            'rating_scale_max'=>(float)($framework['rating_scale_max']??10),
            'components'=>$framework['components']??array(),
            'questions'=>$framework['questions']??($review['appraisal_questions']??array())
        );
        $started=$this->db->begin_transaction();try{
            $employeeId=(int)$review['employee_id'];
            $coverId=$this->appraisalCoverReviewerId($brandId,$employeeId,$managerId,$hodId);
            if($coverId<=0){throw new \LogicException('Appraisal cannot be launched. No department head or HR verifier is available to cover missing reviewers.');}
            $peers=$this->appraisalPeerPool($brandId,$employee,$managerId,$hodId,$policy);
            foreach($peers as $peer)$this->insertAppraisalReviewerAssignment($brandId,$actorId,$reviewId,$employeeId,(int)$peer['id'],'peer',$snapshot);
            if(empty($peers)){$this->insertAppraisalReviewerAssignment($brandId,$actorId,$reviewId,$employeeId,$coverId,'peer',$snapshot);}
            $hodReviewer=($hodId>0 && $hodId!==$employeeId)?$hodId:$coverId;
            $managerReviewer=($managerId>0 && $managerId!==$employeeId)?$managerId:$coverId;
            $this->insertAppraisalReviewerAssignment($brandId,$actorId,$reviewId,$employeeId,$hodReviewer,'hod',$snapshot);
            $this->insertAppraisalReviewerAssignment($brandId,$actorId,$reviewId,$employeeId,$managerReviewer,'manager',$snapshot);
            if(!empty($policy['hr_verification_required'])){
                $available=array_filter($this->listEligibleHrVerifiers($brandId),static function($u)use($employeeId){return (int)$u['id']!==$employeeId;});
                if(empty($available))throw new \LogicException('No active HR/Admin other than the employee is available to verify this appraisal.');
                $hrVerifierId=0;
                if((string)($policy['hr_verifier_mode']??'assigned')!=='shared'){
                    $preferred=(int)($policy['hr_default_verifier_id']??0);
                    $hrVerifierId=$preferred>0 && $preferred!==$employeeId && $this->isEligibleHrVerifier($brandId,$preferred)
                        ?$preferred:$this->appraisalHrVerifierId($brandId,$employeeId,$managerId,$hodId);
                    if($hrVerifierId<=0)$hrVerifierId=$coverId;
                    if($hrVerifierId===$employeeId || !$this->isEligibleHrVerifier($brandId,$hrVerifierId))
                        throw new \LogicException('No valid HR verifier could be assigned for this appraisal.');
                }
                $this->insertAppraisalReviewerAssignment($brandId,$actorId,$reviewId,$employeeId,$hrVerifierId,'hr',$snapshot);
            }
            if($started)$this->db->commit();
        }catch(\Throwable $e){if($started)$this->db->rollback();throw $e;}
        return $this->appraisalWorkflowSummary($brandId,$reviewId,true);
    }

    public function listAppraisalReviewerTasks($brandId, int $actorId, bool $includeHrQueue=false): array
    {
        if(!$this->tableExists('hrms_performance_appraisal_reviewer_assignments'))return array();
        $where='a.brand_id=? AND a.reviewer_employee_id=?';$params=array($brandId,$actorId);
        $rows=$this->fetchAll("SELECT a.*,u.display_name AS employee_name,u.employee_code,u.department_id,d.department_name,r.due_date,p.name AS period_name,
                COALESCE(NULLIF(r.appraisal_framework_name_snapshot,''),f.name,'Appraisal') AS appraisal_name,
                COALESCE(r.evaluation_from_snapshot,f.evaluation_from) AS evaluation_from,
                COALESCE(r.evaluation_to_snapshot,f.evaluation_to) AS evaluation_to
            FROM hrms_performance_appraisal_reviewer_assignments a INNER JOIN hrms_performance_reviews r ON r.id=a.review_id AND r.brand_id=a.brand_id
            INNER JOIN hrms_users u ON u.id=a.employee_id AND u.brand_id=a.brand_id LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
            LEFT JOIN hrms_performance_periods p ON p.id=r.performance_period_id AND p.brand_id=r.brand_id
            LEFT JOIN hrms_performance_frameworks f ON f.id=r.framework_id AND f.brand_id=r.brand_id
            WHERE {$where} ORDER BY FIELD(a.status,'pending','clarification_requested','submitted'),a.id DESC",$params);
        foreach($rows as &$row){
            $snapshot=json_decode((string)($row['policy_snapshot']??''),true);
            $snapshotPolicy=is_array($snapshot['policy']??null)?$snapshot['policy']:array();
            $row['component_key']=$this->appraisalReviewerComponentKeyForPolicy((string)($row['reviewer_type']??''),$snapshotPolicy);
        }
        unset($row);
        return $rows;
    }

    public function getAppraisalReviewerAssignment($brandId, int $assignmentId): array
    {
        if(!$this->tableExists('hrms_performance_appraisal_reviewer_assignments'))return array();
        $row=$this->fetchOne("SELECT a.*,u.display_name AS employee_name,u.employee_code,u.department_id,d.department_name,r.framework_id,r.performance_period_id,r.due_date,r.appraisal_scale_max_snapshot,p.name AS period_name,f.rating_scale_max,
                COALESCE(NULLIF(r.appraisal_framework_name_snapshot,''),f.name,'Appraisal') AS appraisal_name,
                COALESCE(r.evaluation_from_snapshot,f.evaluation_from) AS evaluation_from,
                COALESCE(r.evaluation_to_snapshot,f.evaluation_to) AS evaluation_to
            FROM hrms_performance_appraisal_reviewer_assignments a INNER JOIN hrms_performance_reviews r ON r.id=a.review_id AND r.brand_id=a.brand_id INNER JOIN hrms_users u ON u.id=a.employee_id AND u.brand_id=a.brand_id
            LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id LEFT JOIN hrms_performance_periods p ON p.id=r.performance_period_id AND p.brand_id=r.brand_id
            INNER JOIN hrms_performance_frameworks f ON f.id=r.framework_id AND f.brand_id=r.brand_id WHERE a.brand_id=? AND a.id=? LIMIT 1",array($brandId,$assignmentId));
        if(empty($row))return array();$snapshot=json_decode((string)($row['policy_snapshot']??''),true);$questions=is_array($snapshot['questions']??null)?$snapshot['questions']:array();
        $snapshotPolicy=is_array($snapshot['policy']??null)?$snapshot['policy']:$this->frameworkReviewerPolicy($brandId,(int)($row['framework_id']??0));
        $wanted=$this->appraisalReviewerComponentKeyForPolicy((string)($row['reviewer_type']??''),$snapshotPolicy);
        $row['component_key']=$wanted;
        // Reviewer questions, ownership, and rating scale are frozen together on
        // appraisal launch. Framework Settings may change after the task was sent.
        $frozenMax = $snapshot['rating_scale_max'] ?? null;
        $reviewMax = $row['appraisal_scale_max_snapshot'] ?? null;
        $liveMax = $row['rating_scale_max'] ?? null;
        $effectiveMax = 0.0;
        foreach (array($frozenMax, $reviewMax, $liveMax) as $candidate) {
            if (is_numeric($candidate) && is_finite((float)$candidate)
                && (float)$candidate > 0 && (float)$candidate <= 100) {
                $effectiveMax = (float)$candidate;
                break;
            }
        }
        $row['rating_scale_max'] = $effectiveMax > 0 ? $effectiveMax : 10.0;
        $row['rating_scale_source'] = is_numeric($frozenMax) && (float)$frozenMax > 0 ? 'launch_snapshot'
            : (is_numeric($reviewMax) && (float)$reviewMax > 0 ? 'review_snapshot' : 'legacy_fallback');
        $row['questions']=array_values(array_filter($questions,static function($q)use($wanted){return (string)($q['component_key']??$q['section_key']??'')===$wanted;}));
        $row['answers']=$this->fetchAll('SELECT * FROM hrms_performance_appraisal_reviewer_answers WHERE brand_id=? AND assignment_id=? ORDER BY id',array($brandId,$assignmentId));return $row;
    }

    public function submitAppraisalReviewerTask($brandId, int $actorId, int $assignmentId, array $answers): array
    {
        $assignment = $this->getAppraisalReviewerAssignment($brandId, $assignmentId);
        if (empty($assignment)) { throw new \InvalidArgumentException('Appraisal review task was not found.'); }
        $assignedReviewer = (int) ($assignment['reviewer_employee_id'] ?? 0);
        // An HR user must explicitly take over the task, recording a reason and
        // replacement assignment. Never silently submit in somebody else's name.
        if ($assignedReviewer !== $actorId) { throw new \LogicException('This Appraisal review task is not assigned to you. Use HR Take Over for an unfinished task.'); }
        if ((int) $assignment['employee_id'] === $actorId) { throw new \LogicException('Employees cannot review themselves.'); }
        if (!in_array((string) $assignment['status'], array('pending','clarification_requested'), true)) { throw new \LogicException('This Appraisal review task is no longer open.'); }

        $scale = (float) ($assignment['rating_scale_max'] ?? 10);
        if ($scale <= 0) { $scale = 10; }
        $questionMap = array();
        foreach (($assignment['questions'] ?? array()) as $question) {
            $questionId = (int) ($question['id'] ?? 0);
            if ($questionId > 0) { $questionMap[$questionId] = $question; }
        }
        if (empty($questionMap)) { throw new \LogicException('No reviewer questions are configured for this assignment.'); }

        $submitted = array();
        foreach ($answers as $answer) {
            if (!is_array($answer)) { continue; }
            $questionId = (int) ($answer['question_id'] ?? 0);
            if ($questionId > 0 && isset($questionMap[$questionId])) { $submitted[$questionId] = $answer; }
        }

        // Every configured rating question is part of the frozen reviewer score. Text
        // questions remain optional comments. Enforce this on the server so Peer/HOD/
        // Manager source scores cannot be produced from a partial rating questionnaire.
        foreach ($questionMap as $questionId => $question) {
            if ((string) ($question['question_type'] ?? '') !== 'rating') { continue; }
            $answer = $submitted[$questionId] ?? array();
            if (($answer['rating'] ?? '') === '' || ($answer['rating'] ?? null) === null) {
                throw new \InvalidArgumentException('Complete every reviewer rating before submitting this review.');
            }
        }

        $ratings = array();
        foreach ($questionMap as $questionId => $question) {
            $answer = $submitted[$questionId] ?? array();
            $type = (string) ($question['question_type'] ?? 'long_text');
            $rating = null;
            if ($type === 'rating') {
                $rawRating = $answer['rating'] ?? null;
                if (!is_scalar($rawRating) || !is_numeric($rawRating) || !is_finite((float)$rawRating)) {
                    throw new \InvalidArgumentException('Enter a valid numeric rating for every rating question.');
                }
                $rating = (float)$rawRating;
                if ($rating < 0 || $rating > $scale) { throw new \InvalidArgumentException('Reviewer ratings must be between 0 and '.$scale.'.'); }
                $ratings[] = $rating;
            }
            $data = array(
                'component_key'=>(string)($question['component_key'] ?? ($assignment['component_key'] ?? '')),
                'question_text_snapshot'=>(string)($question['question_text'] ?? 'Overall rating'),
                'question_type_snapshot'=>$type,
                'rating'=>$rating,
                'answer_text'=>$this->nullIfEmpty($answer['answer_text'] ?? ''),
                'updated_at'=>$this->now(),
            );
            $old = $this->fetchOne(
                'SELECT id FROM hrms_performance_appraisal_reviewer_answers WHERE brand_id=? AND assignment_id=? AND question_id=? LIMIT 1',
                array($brandId,$assignmentId,$questionId)
            );
            if (!empty($old)) {
                $this->updateRows('hrms_performance_appraisal_reviewer_answers',$data,array('brand_id'=>$brandId,'id'=>(int)$old['id']));
            } else {
                $data['brand_id']=$brandId;
                $data['assignment_id']=$assignmentId;
                $data['question_id']=$questionId;
                $data['created_at']=$this->now();
                $this->insertRow('hrms_performance_appraisal_reviewer_answers',$data);
            }
        }
        if (empty($ratings)) { throw new \InvalidArgumentException('Provide at least one valid reviewer rating.'); }

        $this->updateRows('hrms_performance_appraisal_reviewer_assignments',array(
            'status'=>'submitted','submitted_at'=>$this->now(),'updated_by_user_id'=>$actorId,'updated_at'=>$this->now()
        ),array('brand_id'=>$brandId,'id'=>$assignmentId));
        $this->recalculateReviewerSourceScores($brandId,(int)$assignment['review_id']);
        return $this->getAppraisalReviewerAssignment($brandId,$assignmentId);
    }

    public function replaceAppraisalReviewer($brandId, int $actorId, int $assignmentId, int $newReviewerId, string $reason): array
    {
        $old=$this->getAppraisalReviewerAssignment($brandId,$assignmentId);if(empty($old))throw new \InvalidArgumentException('Appraisal reviewer assignment was not found.');
        if(!in_array((string)$old['reviewer_type'],array('peer','hod','manager'),true))throw new \LogicException('This reviewer assignment cannot be replaced.');
        if(!in_array((string)$old['status'],array('pending','clarification_requested'),true))throw new \LogicException('Only an open reviewer assignment can be replaced.');
        if($newReviewerId<1||(int)$old['employee_id']===$newReviewerId)throw new \InvalidArgumentException('A valid different reviewer is required.');
        if((int)($old['reviewer_employee_id']??0)===$newReviewerId)throw new \InvalidArgumentException('The replacement reviewer must be different from the current reviewer.');
        $replacement=$this->fetchOne("SELECT id FROM hrms_users WHERE brand_id=? AND id=? AND status='active' LIMIT 1",array($brandId,$newReviewerId));if(empty($replacement))throw new \InvalidArgumentException('The replacement reviewer is inactive or outside the current brand.');
        $reason=trim($reason);if($reason==='')throw new \InvalidArgumentException('A reviewer replacement reason is required.');
        $this->db->begin_transaction();try{
            $locked=$this->fetchOne('SELECT id,status,review_id FROM hrms_performance_appraisal_reviewer_assignments WHERE brand_id=? AND id=? FOR UPDATE',array($brandId,$assignmentId));
            if(empty($locked) || !in_array((string)$locked['status'],array('pending','clarification_requested'),true))throw new \LogicException('This review has already been submitted or taken over. Refresh the page.');
            $review=$this->fetchOne('SELECT status FROM hrms_performance_reviews WHERE brand_id=? AND id=?',array($brandId,(int)$locked['review_id']));
            if(empty($review)||in_array((string)$review['status'],array('completed','finalized'),true))throw new \LogicException('Appraisal review is no longer open.');
            $this->updateRows('hrms_performance_appraisal_reviewer_assignments',array('status'=>'replaced','replacement_reason'=>$reason,'updated_by_user_id'=>$actorId,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>$assignmentId));
            $id=$this->insertRow('hrms_performance_appraisal_reviewer_assignments',array('brand_id'=>$brandId,'review_id'=>(int)$old['review_id'],'employee_id'=>(int)$old['employee_id'],'reviewer_employee_id'=>$newReviewerId,'reviewer_type'=>(string)$old['reviewer_type'],'status'=>'pending','assigned_at'=>$this->now(),'due_at'=>$old['due_at']??null,'submitted_at'=>null,'is_manual_override'=>1,'replaced_assignment_id'=>$assignmentId,'replacement_reason'=>$reason,'policy_snapshot'=>$old['policy_snapshot']??null,'created_by_user_id'=>$actorId,'updated_by_user_id'=>$actorId,'created_at'=>$this->now(),'updated_at'=>$this->now()));if($id<=0)throw new \RuntimeException('Unable to create replacement reviewer assignment.');$this->db->commit();}catch(\Throwable $e){$this->db->rollback();throw $e;}
        $row=$this->getAppraisalReviewerAssignment($brandId,$id);$this->audit($brandId,$actorId,'performance.appraisal.reviewer_replaced','hrms_performance_appraisal_reviewer_assignments',$id,$old,$row);return $row;
    }

    public function recalculateReviewerSourceScores($brandId, int $reviewId): array
    {
        if (!$this->tableExists('hrms_performance_appraisal_source_scores')) { return array(); }

        $review = $this->getReview($brandId, $reviewId);
        if (empty($review)) { return array(); }

        $framework = $this->getFramework($brandId, (int) $review['framework_id']);
        $currentPolicy = $this->frameworkReviewerPolicy($brandId, (int) $review['framework_id']);
        $frozenAssignments = $this->fetchAll('SELECT reviewer_type,policy_snapshot FROM hrms_performance_appraisal_reviewer_assignments WHERE brand_id=? AND review_id=? ORDER BY id', array($brandId,$reviewId));
        $policy = $this->appraisalFrozenPolicy($frozenAssignments,$currentPolicy);
        $scale = (float) ($framework['rating_scale_max'] ?? 10);
        if ($scale <= 0) { $scale = 10; }

        $result = array();
        $sourceMap = array();
        foreach (array('peer'=>'peer_review','manager'=>'reporting_manager','hod'=>'department_head') as $reviewerType => $sourceType) {
            $componentKey=$this->appraisalReviewerComponentKeyForPolicy($reviewerType,$policy);
            if($componentKey!=='')$sourceMap[$reviewerType]=array('component_key'=>$componentKey,'source_type'=>$sourceType);
        }

        foreach ($sourceMap as $reviewerType => $source) {
            // First calculate one score per submitted reviewer assignment, then average those
            // reviewer scores. This prevents a reviewer with more rating questions carrying
            // more weight than another reviewer.
            $rows = $this->fetchAll(
                "SELECT a.id AS assignment_id, AVG(ans.rating) AS reviewer_score
                 FROM hrms_performance_appraisal_reviewer_assignments a
                 INNER JOIN hrms_performance_appraisal_reviewer_answers ans
                   ON ans.assignment_id=a.id AND ans.brand_id=a.brand_id
                 WHERE a.brand_id=? AND a.review_id=? AND a.reviewer_type=?
                   AND a.status='submitted' AND ans.rating IS NOT NULL
                 GROUP BY a.id
                 ORDER BY a.id",
                array($brandId,$reviewId,$reviewerType)
            );

            $ratings = array();
            foreach ($rows as $row) {
                if ($row['reviewer_score'] !== null && $row['reviewer_score'] !== '') {
                    $ratings[] = round((float) $row['reviewer_score'], 2);
                }
            }
            $requiredResponses = 1;
            if (count($ratings) < $requiredResponses) {
                // A partial peer average is not an official Appraisal component. Remove
                // any previously calculated row as well, otherwise an old 2/3 score can
                // continue to appear after a clarification or reviewer replacement.
                $this->executeStatement(
                    'DELETE FROM hrms_performance_appraisal_source_scores WHERE brand_id=? AND review_id=? AND component_key=?',
                    array($brandId,$reviewId,$source['component_key'])
                );
                continue;
            }

            $raw=array_sum($ratings)/count($ratings);
            $component = array();
            foreach ($framework['components'] ?? array() as $candidate) {
                if ((string) ($candidate['component_key'] ?? '') === $source['component_key']) {
                    $component = $candidate;
                    break;
                }
            }

            $data = array(
                'framework_component_id'=>(int)($component['id']??0) ?: null,
                'source_type'=>$source['source_type'],
                'raw_score'=>round($raw,2),
                'normalized_score'=>round($raw,2),
                'rating_scale_max'=>$scale,
                'response_count'=>count($ratings),
                'calculation_snapshot'=>json_encode(array(
                    'aggregation'=>'average_of_reviewer_averages',
                    'reviewer_scores'=>$ratings,
                    'required_responses'=>$requiredResponses,
                    'minimum_met'=>true,
                )),
                'calculated_at'=>$this->now(),
            );

            $old = $this->fetchOne(
                'SELECT id FROM hrms_performance_appraisal_source_scores WHERE brand_id=? AND review_id=? AND component_key=?',
                array($brandId,$reviewId,$source['component_key'])
            );
            if (!empty($old)) {
                $this->updateRows('hrms_performance_appraisal_source_scores',$data,array('brand_id'=>$brandId,'id'=>(int)$old['id']));
            } else {
                $data['brand_id']=$brandId;
                $data['review_id']=$reviewId;
                $data['component_key']=$source['component_key'];
                $this->insertRow('hrms_performance_appraisal_source_scores',$data);
            }
            $result[$source['component_key']]=$data;
        }

        return $result;
    }

    public function appraisalWorkflowSummary($brandId, int $reviewId, bool $includeIdentities=false): array
    {
        if(!$this->tableExists('hrms_performance_appraisal_reviewer_assignments'))return array('available'=>false,'reason'=>'schema_not_installed');
        $review=$this->getReview($brandId,$reviewId);
        if(empty($review))return array();
        $currentPolicy=$this->frameworkReviewerPolicy($brandId,(int)$review['framework_id']);
        $assignments=$this->fetchAll('SELECT a.*,u.display_name AS reviewer_name,u.employee_code AS reviewer_employee_code FROM hrms_performance_appraisal_reviewer_assignments a LEFT JOIN hrms_users u ON u.id=a.reviewer_employee_id AND u.brand_id=a.brand_id WHERE a.brand_id=? AND a.review_id=? ORDER BY a.reviewer_type,a.id',array($brandId,$reviewId));
        $policy=$this->appraisalFrozenPolicy($assignments,$currentPolicy);
        $counts=array();
        foreach(array('peer','hod','manager','hr') as $type)$counts[$type]=array('assigned'=>0,'submitted'=>0);
        foreach($assignments as &$a){
            $t=(string)$a['reviewer_type'];
            if(!isset($counts[$t]))continue;
            if(!in_array((string)$a['status'],array('replaced','cancelled'),true))$counts[$t]['assigned']++;
            if((string)$a['status']==='submitted')$counts[$t]['submitted']++;
            if($includeIdentities){
                $snapshot=json_decode((string)($a['policy_snapshot']??''),true);
                $questions=is_array($snapshot['questions']??null)?$snapshot['questions']:array();
                $snapshotPolicy=is_array($snapshot['policy']??null)?$snapshot['policy']:$policy;
                $wanted=$this->appraisalReviewerComponentKeyForPolicy($t,$snapshotPolicy);
                if($wanted!=='')$questions=array_values(array_filter($questions,static function($q)use($wanted){return (string)($q['component_key']??$q['section_key']??'')===$wanted;}));
                else $questions=array();
                $a['questions']=$questions;
                $a['answers']=$this->fetchAll('SELECT * FROM hrms_performance_appraisal_reviewer_answers WHERE brand_id=? AND assignment_id=? ORDER BY id',array($brandId,(int)$a['id']));
            } elseif($t==='peer'&&empty($policy['peer_identity_visible_to_employee'])){
                unset($a['reviewer_name'],$a['reviewer_employee_id'],$a['reviewer_employee_code']);
            }
        }
        unset($a);
        $peerMinimum=max(0,(int)($policy['peer_minimum']??0));
        $peerReady=$counts['peer']['assigned']<=0 || $counts['peer']['submitted']>=1;
        $hodReady=$counts['hod']['assigned']<=0 || $counts['hod']['submitted']>=1;
        $managerReady=$counts['manager']['assigned']<=0 || $counts['manager']['submitted']>=1;
        $hrReady=$counts['hr']['assigned']>0&&$counts['hr']['submitted']>0;
        $employeeSelfReady=(string)($review['status']??'')!=='employee_review';
        $scores=$this->tableExists('hrms_performance_appraisal_source_scores')?$this->fetchAll('SELECT * FROM hrms_performance_appraisal_source_scores WHERE brand_id=? AND review_id=? ORDER BY id',array($brandId,$reviewId)):array();
        $scoreMap=array();foreach($scores as $score)$scoreMap[(string)$score['component_key']]=$score;
        $indicators=array();
        if($counts['peer']['assigned']>0 && $counts['peer']['submitted']<$counts['peer']['assigned'])$indicators[]=array('key'=>'peer_response_count_low','message'=>'Some peer reviews are still open. Submitted responses are enough to continue, and Department Head or HR can complete a missing section.','tone'=>'warning');
        if($counts['hod']['assigned']<=0)$indicators[]=array('key'=>'hod_not_configured','message'=>'Department Head is not configured for this employee in Employee Master.','tone'=>'warning');
        if($counts['manager']['assigned']<=0)$indicators[]=array('key'=>'manager_not_configured','message'=>'Reporting Manager is not configured for this employee in Employee Master.','tone'=>'warning');
        if(!empty($policy['hr_verification_required'])&&$counts['hr']['assigned']<=0)$indicators[]=array('key'=>'hr_not_configured','message'=>'No HR verification assignment exists for this appraisal.','tone'=>'warning');
        $peerScore=$scoreMap['team_cooperation']??array();
        $peerSnapshot=json_decode((string)($peerScore['calculation_snapshot']??''),true);
        $peerRatings=is_array($peerSnapshot['reviewer_scores']??null)?$peerSnapshot['reviewer_scores']:array();
        $peerAverage=(float)($peerScore['normalized_score']??0);
        foreach($peerRatings as $rating){if(abs((float)$rating-$peerAverage)>=2.0){$indicators[]=array('key'=>'peer_rating_outlier','message'=>'One peer rating differs significantly from the peer average.','tone'=>'review');break;}}
        $hodComponentKey=$this->appraisalReviewerComponentKeyForPolicy('hod',$policy);
        $managerComponentKey=$this->appraisalReviewerComponentKeyForPolicy('manager',$policy);
        $hodReviewScore=(float)(($scoreMap[$hodComponentKey]['normalized_score']??0));
        if($hodReviewScore>0&&$peerAverage>0&&abs($hodReviewScore-$peerAverage)>=2.0){
            $hodLabel=$hodComponentKey==='learning'?'HOD learning score':'HOD Review score';
            $indicators[]=array('key'=>'hod_peer_difference','message'=>$hodLabel.' differs significantly from the peer average.','tone'=>'review');
        }
        $managerReviewScore=(float)(($scoreMap[$managerComponentKey]['normalized_score']??0));
        if($managerReviewScore>0&&$peerAverage>0&&abs($managerReviewScore-$peerAverage)>=2.0){
            $managerLabel=$managerComponentKey==='manager_rating'?'Reporting Manager review score':'Reporting Manager learning score';
            $indicators[]=array('key'=>'learning_peer_difference','message'=>$managerLabel.' differs significantly from the peer source.','tone'=>'review');
        }
        foreach($assignments as $assignment){if((string)$assignment['status']==='replaced'||!empty($assignment['is_manual_override'])){$indicators[]=array('key'=>'reviewer_replacement','message'=>'A reviewer assignment was replaced manually.','tone'=>'review');break;}}
        $verification=$this->appraisalVerification($brandId,$reviewId);
        if(!empty($verification['adjusted_final_score'])&&abs((float)$verification['adjusted_final_score']-(float)$verification['original_final_score'])>.0001)$indicators[]=array('key'=>'calibration_adjustment','message'=>'The calculated score was adjusted during HR calibration.','tone'=>'review');
        return array('available'=>true,'policy'=>$policy,'counts'=>$counts,'peer_minimum_met'=>$peerReady,'hod_ready'=>$hodReady,'manager_ready'=>$managerReady,'hr_ready'=>$hrReady,'employee_self_ready'=>$employeeSelfReady,'ready_for_hr'=>$employeeSelfReady&&$peerReady&&$hodReady&&$managerReady,'assignments'=>$assignments,'source_scores'=>$scores,'indicators'=>$indicators);
    }

    public function appraisalVerification($brandId, int $reviewId): array
    {
        if (!$this->tableExists('hrms_performance_appraisal_verifications')) { return array(); }
        return $this->fetchOne(
            'SELECT v.*,u.display_name AS verifier_name,u.display_name AS verified_by_name,u.employee_code AS verifier_employee_code FROM hrms_performance_appraisal_verifications v LEFT JOIN hrms_users u ON u.id=v.verifier_employee_id AND u.brand_id=v.brand_id WHERE v.brand_id=? AND v.review_id=? LIMIT 1',
            array($brandId,$reviewId)
        );
    }

    public function listAppraisalVerificationQueue($brandId, int $actorId = 0, bool $includeAll = false): array
    {
        if (!$this->tableExists('hrms_performance_appraisal_reviewer_assignments')) { return array(); }
        $scores = '';
        if ($this->tableExists('hrms_performance_appraisal_component_scores')) {
            $scores = ",
                (SELECT score FROM hrms_performance_appraisal_component_scores s WHERE s.brand_id=r.brand_id AND s.review_id=r.id AND s.component_key='performance' LIMIT 1) AS performance_score,
                (SELECT score FROM hrms_performance_appraisal_component_scores s WHERE s.brand_id=r.brand_id AND s.review_id=r.id AND s.component_key='attendance' LIMIT 1) AS attendance_score,
                (SELECT score FROM hrms_performance_appraisal_component_scores s WHERE s.brand_id=r.brand_id AND s.review_id=r.id AND s.component_key='team_cooperation' LIMIT 1) AS peer_score,
                (SELECT score FROM hrms_performance_appraisal_component_scores s WHERE s.brand_id=r.brand_id AND s.review_id=r.id AND s.component_key='learning' LIMIT 1) AS learning_score,
                (SELECT score FROM hrms_performance_appraisal_component_scores s WHERE s.brand_id=r.brand_id AND s.review_id=r.id AND s.component_key='manager_rating' LIMIT 1) AS manager_score";
        }
        $where = "r.brand_id=? AND r.review_type='annual' AND r.status IN ('employee_review','manager_review','draft','completed','finalized')";
        $params = array($brandId);
        if (!$includeAll && $actorId > 0) {
            $where .= " AND EXISTS (SELECT 1 FROM hrms_performance_appraisal_reviewer_assignments hra WHERE hra.brand_id=r.brand_id AND hra.review_id=r.id AND hra.reviewer_type='hr' AND (hra.reviewer_employee_id=? OR hra.reviewer_employee_id IS NULL) AND hra.status NOT IN ('replaced','cancelled'))";
            $params[] = $actorId;
        }
        $rows=$this->fetchAll("SELECT r.id AS review_id,r.status AS review_status,r.appraisal_score_snapshot,r.appraisal_scale_max_snapshot{$scores},
            u.id AS employee_id,u.display_name AS employee_name,u.employee_code,d.department_name,
            COALESCE(NULLIF(r.appraisal_framework_name_snapshot,''),f.name,'Appraisal') AS appraisal_name,
            COALESCE(r.evaluation_from_snapshot,f.evaluation_from) AS evaluation_from,
            COALESCE(r.evaluation_to_snapshot,f.evaluation_to) AS evaluation_to,
            v.status AS verification_status,v.verified_at,hru.display_name AS assigned_hr_name,hra.reviewer_employee_id AS assigned_hr_id,hra.id AS hr_assignment_id,hra.policy_snapshot AS hr_policy_snapshot
            FROM hrms_performance_reviews r INNER JOIN hrms_users u ON u.id=r.employee_id AND u.brand_id=r.brand_id
            LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
            LEFT JOIN hrms_performance_frameworks f ON f.id=r.framework_id AND f.brand_id=r.brand_id
            LEFT JOIN hrms_performance_appraisal_verifications v ON v.review_id=r.id AND v.brand_id=r.brand_id
            LEFT JOIN hrms_performance_appraisal_reviewer_assignments hra ON hra.brand_id=r.brand_id AND hra.review_id=r.id AND hra.reviewer_type='hr' AND hra.status NOT IN ('replaced','cancelled')
            LEFT JOIN hrms_users hru ON hru.id=hra.reviewer_employee_id AND hru.brand_id=hra.brand_id
            WHERE {$where}
            ORDER BY (v.status='verified') ASC,r.updated_at DESC,r.id DESC", $params);
        $filtered=array();
        foreach($rows as $row){
            $snapshot=json_decode((string)($row['hr_policy_snapshot']??''),true);
            $policy=is_array($snapshot['policy']??null)?$snapshot['policy']:array();
            $mode=(string)($policy['hr_verifier_mode']??'assigned');
            $row['hr_verifier_mode']=$mode==='shared'?'shared':'assigned';
            $row['can_claim']=$row['hr_verifier_mode']==='shared'&&(int)($row['assigned_hr_id']??0)===0
                &&(string)$row['review_status']!=='finalized'&&$actorId>0;
            unset($row['hr_policy_snapshot']);
            if(!$includeAll&&$actorId>0&&(int)($row['assigned_hr_id']??0)!==$actorId&&!$row['can_claim'])continue;
            $filtered[]=$row;
        }
        return $filtered;
    }

    public function activeHrVerificationAssignment($brandId, int $reviewId): array
    {
        return $this->fetchOne("SELECT * FROM hrms_performance_appraisal_reviewer_assignments
            WHERE brand_id=? AND review_id=? AND reviewer_type='hr' AND status NOT IN ('replaced','cancelled')
            ORDER BY id DESC LIMIT 1",array($brandId,$reviewId));
    }

    public function claimHrVerification($brandId, int $actorId, int $reviewId): array
    {
        if(!$this->isEligibleHrVerifier($brandId,$actorId))throw new \LogicException('An active HR/Admin role is required.');
        $this->db->begin_transaction();
        try{
            $review=$this->fetchOne("SELECT id,employee_id,status FROM hrms_performance_reviews WHERE brand_id=? AND id=? FOR UPDATE",array($brandId,$reviewId));
            if(empty($review)||in_array((string)$review['status'],array('finalized'),true))throw new \LogicException('A finalized appraisal cannot be claimed.');
            if((int)$review['employee_id']===$actorId)throw new \LogicException('You cannot verify your own appraisal.');
            $a=$this->fetchOne("SELECT * FROM hrms_performance_appraisal_reviewer_assignments
                WHERE brand_id=? AND review_id=? AND reviewer_type='hr' AND status NOT IN ('replaced','cancelled') ORDER BY id DESC LIMIT 1 FOR UPDATE",array($brandId,$reviewId));
            if(empty($a))throw new \LogicException('This appraisal has no active HR verification assignment.');
            $snap=json_decode((string)($a['policy_snapshot']??''),true);
            if((string)($snap['policy']['hr_verifier_mode']??'assigned')!=='shared')throw new \LogicException('This appraisal uses a named HR verifier, not the shared queue.');
            if((int)($a['reviewer_employee_id']??0)>0)throw new \LogicException('This appraisal has already been claimed. Refresh the verification queue.');
            $v=$this->appraisalVerification($brandId,$reviewId);
            if((string)($v['status']??'')==='verified')throw new \LogicException('This appraisal is already verified.');
            $this->updateRows('hrms_performance_appraisal_reviewer_assignments',array('reviewer_employee_id'=>$actorId,'updated_by_user_id'=>$actorId,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>(int)$a['id']));
            $this->db->commit();
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
        $row=$this->activeHrVerificationAssignment($brandId,$reviewId);
        $this->audit($brandId,$actorId,'performance.appraisal.hr_verification_claimed','hrms_performance_appraisal_reviewer_assignments',(int)$row['id'],$a,$row);
        return $row;
    }

    public function reassignHrVerification($brandId, int $actorId, int $reviewId, int $newVerifierId, string $reason): array
    {
        $reason=trim($reason);
        if($reason==='')throw new \InvalidArgumentException('A reassignment reason is required.');
        if(!$this->isEligibleHrVerifier($brandId,$newVerifierId))throw new \InvalidArgumentException('Choose an active HR/Admin user in this brand.');
        $this->db->begin_transaction();
        try{
            $review=$this->fetchOne('SELECT id,employee_id,status FROM hrms_performance_reviews WHERE brand_id=? AND id=? FOR UPDATE',array($brandId,$reviewId));
            if(empty($review)||in_array((string)$review['status'],array('finalized'),true))throw new \LogicException('This appraisal cannot be reassigned.');
            if((int)$review['employee_id']===$newVerifierId)throw new \InvalidArgumentException('Employees cannot verify their own appraisal.');
            $a=$this->fetchOne("SELECT * FROM hrms_performance_appraisal_reviewer_assignments
                WHERE brand_id=? AND review_id=? AND reviewer_type='hr' AND status NOT IN ('replaced','cancelled') ORDER BY id DESC LIMIT 1 FOR UPDATE",array($brandId,$reviewId));
            if(empty($a))throw new \LogicException('This appraisal has no HR verification assignment.');
            if((int)($a['reviewer_employee_id']??0)===$newVerifierId)throw new \InvalidArgumentException('That verifier is already assigned.');
            $v=$this->appraisalVerification($brandId,$reviewId);
            if((string)($v['status']??'')==='verified')throw new \LogicException('A verified appraisal cannot be reassigned.');
            $this->updateRows('hrms_performance_appraisal_reviewer_assignments',array('status'=>'replaced','replacement_reason'=>$reason,'updated_by_user_id'=>$actorId,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>(int)$a['id']));
            $data=array('brand_id'=>$brandId,'review_id'=>$reviewId,'employee_id'=>(int)$a['employee_id'],
                'reviewer_employee_id'=>$newVerifierId,'reviewer_type'=>'hr','status'=>'pending','assigned_at'=>$this->now(),'due_at'=>$a['due_at']??null,
                'submitted_at'=>null,'is_manual_override'=>1,'replaced_assignment_id'=>(int)$a['id'],
                'replacement_reason'=>$reason,'policy_snapshot'=>$a['policy_snapshot']??null,
                'created_by_user_id'=>$actorId,'updated_by_user_id'=>$actorId,'created_at'=>$this->now(),'updated_at'=>$this->now());
            $newId=$this->insertRow('hrms_performance_appraisal_reviewer_assignments',$data);
            if($newId<=0)throw new \RuntimeException('Unable to save HR reassignment.');
            $this->db->commit();
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
        $row=$this->activeHrVerificationAssignment($brandId,$reviewId);
        $this->audit($brandId,$actorId,'performance.appraisal.hr_verifier_reassigned','hrms_performance_appraisal_reviewer_assignments',(int)$row['id'],$a,$row);
        return $row;
    }

    public function verifyAppraisal($brandId, int $actorId, int $reviewId, array $payload, array $trustedOptions = array()): array
    {
        if(!$this->tableExists('hrms_performance_appraisal_verifications'))throw new \RuntimeException('Final Appraisal verification storage is not installed.');
        $review=$this->getReview($brandId,$reviewId);
        if(empty($review))throw new \InvalidArgumentException('Appraisal was not found.');
        if((string)($review['status']??'')==='finalized'||(string)($this->appraisalVerification($brandId,$reviewId)['status']??'')==='verified')
            throw new \LogicException('HR verification has already been finalized and cannot be edited.');
        $workflow=$this->appraisalWorkflowSummary($brandId,$reviewId,true);
        // Only the controller can authorize this flag. Never trust a request
        // body alone to bypass the named HR verifier assignment.
        $adminOverride=!empty($trustedOptions['admin_override']);
        $adminReason=trim((string)($payload['admin_override_reason']??''));
        $assignedHr=0;
        if($adminOverride && empty($workflow['available']))
            throw new \LogicException('Administrator override requires a valid launched appraisal with an active named HR verifier.');
        if(!empty($workflow['available'])){
            foreach(($workflow['assignments']??array()) as $assignment){
                if((string)($assignment['reviewer_type']??'')==='hr'&&!in_array((string)($assignment['status']??''),array('replaced','cancelled'),true)){
                    $assignedHr=(int)($assignment['reviewer_employee_id']??0);
                    break;
                }
            }
            if($assignedHr<=0 || ($assignedHr!==$actorId && !$adminOverride))throw new \LogicException('This appraisal must be assigned or claimed by you before HR verification.');
            if($adminOverride && ($assignedHr===$actorId || strlen($adminReason)<8))
                throw new \LogicException('Administrator override is only for another assigned verifier and requires a reason of at least eight characters.');
            if(!$this->isEligibleHrVerifier($brandId,$actorId))throw new \LogicException('Current HR/Admin role is required to verify.');
            if((int)$review['employee_id']===$actorId)throw new \LogicException('An employee cannot verify their own appraisal.');
        }
        $action=strtolower(trim((string)($payload['action']??'verify_finalize')));if(!in_array($action,array('verify_finalize','save','return_manager','request_peer_clarification','request_hod_clarification'),true))throw new \InvalidArgumentException('Invalid HR verification action.');
        if($action==='verify_finalize'&&(empty($workflow['ready_for_hr'])||(string)($review['status']??'')!=='completed'))throw new \LogicException('Required peer, HOD and manager reviews must be complete before HR verification.');
        $original=(float)($review['appraisal_score_snapshot']??0);$adjusted=($payload['adjusted_final_score']??'')===''?null:(float)$payload['adjusted_final_score'];$reason=trim((string)($payload['adjustment_reason']??''));
        $componentAdjustments=$payload['component_adjustments']??array();if(is_string($componentAdjustments)){$decoded=json_decode($componentAdjustments,true);$componentAdjustments=is_array($decoded)?$decoded:array();}if(!is_array($componentAdjustments))$componentAdjustments=array();
        $normalizedAdjustments=array();$components=$this->listAppraisalComponentScores($brandId,$reviewId);$componentMap=array();foreach($components as $component)$componentMap[(string)$component['component_key']]=$component;
        foreach($componentAdjustments as $key=>$change){if(!is_array($change))continue;$componentKey=is_string($key)?$key:(string)($change['component_key']??'');if($componentKey===''||empty($componentMap[$componentKey]))throw new \InvalidArgumentException('A calibrated component was not found.');$originalComponent=(float)$componentMap[$componentKey]['score'];$adjustedComponent=(float)($change['adjusted_score']??$originalComponent);$componentReason=trim((string)($change['reason']??$reason));$scale=(float)($componentMap[$componentKey]['rating_scale_max']??10);if($adjustedComponent<0||$adjustedComponent>$scale)throw new \InvalidArgumentException('A calibrated component score is outside its rating scale.');if(abs($adjustedComponent-$originalComponent)>.0001&&$componentReason==='')throw new \InvalidArgumentException('A reason is required for every calibrated component.');if(abs($adjustedComponent-$originalComponent)>.0001)$normalizedAdjustments[$componentKey]=array('component_key'=>$componentKey,'component_name'=>$componentMap[$componentKey]['component_name'],'original_score'=>$originalComponent,'adjusted_score'=>$adjustedComponent,'rating_scale_max'=>$scale,'weight'=>(float)$componentMap[$componentKey]['weight'],'reason'=>$componentReason);}
        if(!empty($normalizedAdjustments)){$weightedPercent=0.0;foreach($components as $component){$componentKey=(string)$component['component_key'];$componentScore=isset($normalizedAdjustments[$componentKey])?(float)$normalizedAdjustments[$componentKey]['adjusted_score']:(float)$component['score'];$componentScale=(float)($component['rating_scale_max']??10);$weightedPercent+=($componentScale>0?($componentScore/$componentScale):0)*(float)$component['weight'];}$reviewScale=(float)($review['appraisal_scale_max_snapshot']??10);if($reviewScale<=0)$reviewScale=10;$adjusted=round(($weightedPercent/100)*$reviewScale,2);if($reason==='')$reason='One or more appraisal components were calibrated by HR.';}
        if($adjusted!==null&&abs($adjusted-$original)>.0001&&$reason==='')throw new \InvalidArgumentException('A calibration adjustment reason is required.');
        if($adminOverride){
            if(!in_array($action,array('save','verify_finalize'),true))throw new \LogicException('Administrator override is only available for saving or finalizing verification.');
            $indicators=$payload['indicators']??array();
            if(!is_array($indicators))$indicators=array();
            $indicators[]=array('type'=>'hr_admin_override','message'=>'PMS administrator acted in place of the unavailable assigned HR verifier.','assigned_verifier_id'=>$assignedHr,'acting_verifier_id'=>$actorId,'reason'=>$adminReason);
            $payload['indicators']=$indicators;
        }
        $status=$action==='verify_finalize'?'verified':($action==='return_manager'?'returned':($action==='save'?'pending':'clarification_requested'));
        // A no-calibration verification is still an explicit approval. Persist the
        // approved final value instead of leaving it NULL so original vs approved is
        // unambiguous to the audit trail and UI.
        if($status==='verified'&&$adjusted===null)$adjusted=$original;
        $data=array('verifier_employee_id'=>$actorId,'status'=>$status,'comments'=>$this->nullIfEmpty($payload['comments']??''),'indicators_json'=>json_encode($payload['indicators']??array()),'original_final_score'=>$original,'adjusted_final_score'=>$adjusted,'component_adjustments_json'=>empty($normalizedAdjustments)?null:json_encode($normalizedAdjustments,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),'adjustment_reason'=>$this->nullIfEmpty($reason),'verified_at'=>$status==='verified'?$this->now():null,'updated_by_user_id'=>$actorId,'updated_at'=>$this->now());$old=$this->fetchOne('SELECT * FROM hrms_performance_appraisal_verifications WHERE brand_id=? AND review_id=? LIMIT 1',array($brandId,$reviewId));if(!empty($old))$this->updateRows('hrms_performance_appraisal_verifications',$data,array('brand_id'=>$brandId,'id'=>(int)$old['id']));else{$data['brand_id']=$brandId;$data['review_id']=$reviewId;$data['created_by_user_id']=$actorId;$data['created_at']=$this->now();$this->insertRow('hrms_performance_appraisal_verifications',$data);}
        if($status==='verified'&&$adjusted!==null&&abs($adjusted-$original)>.0001){$scale=(float)($review['appraisal_scale_max_snapshot']??10);if($scale<=0)$scale=10;$percent=round(($adjusted/$scale)*100,2);$band=$this->resolveBand($brandId,$percent);$this->updateRows('hrms_performance_reviews',array('appraisal_score_snapshot'=>$adjusted,'appraisal_percent_snapshot'=>$percent,'performance_band_snapshot'=>$this->nullIfEmpty($band['name']??''),'updated_by_user_id'=>$actorId,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>$reviewId));}
        if($action==='return_manager'){
            $this->updateRows('hrms_performance_reviews',array('status'=>'manager_review','manager_completed_at'=>null,'updated_by_user_id'=>$actorId,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>$reviewId));
            if($this->tableExists('hrms_performance_appraisal_reviewer_assignments')){
                $this->executeStatement("UPDATE hrms_performance_appraisal_reviewer_assignments SET status='clarification_requested',submitted_at=NULL,updated_by_user_id=?,updated_at=? WHERE brand_id=? AND review_id=? AND reviewer_type='manager' AND status='submitted'",array($actorId,$this->now(),$brandId,$reviewId));
            }
        }
        if($action==='request_peer_clarification'||$action==='request_hod_clarification'){$type=$action==='request_peer_clarification'?'peer':'hod';$this->executeStatement("UPDATE hrms_performance_appraisal_reviewer_assignments SET status='clarification_requested',submitted_at=NULL,updated_by_user_id=?,updated_at=? WHERE brand_id=? AND review_id=? AND reviewer_type=? AND status='submitted'",array($actorId,$this->now(),$brandId,$reviewId,$type));}
        if($status==='verified'&&$this->tableExists('hrms_performance_appraisal_reviewer_assignments')){
            $this->executeStatement("UPDATE hrms_performance_appraisal_reviewer_assignments SET status='submitted',submitted_at=?,updated_by_user_id=?,updated_at=? WHERE brand_id=? AND review_id=? AND reviewer_type='hr' AND reviewer_employee_id=? AND status IN ('pending','clarification_requested')",array($this->now(),$actorId,$this->now(),$brandId,$reviewId,$actorId));
        }
        $saved=$this->fetchOne('SELECT * FROM hrms_performance_appraisal_verifications WHERE brand_id=? AND review_id=? LIMIT 1',array($brandId,$reviewId));
        $this->audit($brandId,$actorId,!empty($normalizedAdjustments)?'performance.appraisal.calibrated':'performance.appraisal.verified','hrms_performance_appraisal_verifications',(int)($saved['id']??0),$old,$saved);
        if($adminOverride){
            // Leave the original named HR assignment intact; the verified_by
            // identity and this separate event identify the actual admin.
            $this->audit($brandId,$actorId,'performance.appraisal.hr_admin_override','hrms_performance_appraisal_verifications',(int)($saved['id']??0),
                array('assigned_verifier_id'=>$assignedHr),array('acting_verifier_id'=>$actorId,'reason'=>$adminReason,'action'=>$action));
        }
        return $this->getReview($brandId,$reviewId);
    }

    public function listAppraisalQuestions($brandId, int $frameworkId): array
    {
        if (!$this->tableExists('hrms_performance_appraisal_questions') || $frameworkId <= 0) { return array(); }
        return $this->fetchAll("SELECT * FROM hrms_performance_appraisal_questions WHERE brand_id=? AND framework_id=? AND is_active=1 ORDER BY sort_order,id", array($brandId,$frameworkId));
    }

    public function saveAppraisalQuestions($brandId, int $actorId, int $frameworkId, array $questions): array
    {
        if (!$this->tableExists('hrms_performance_appraisal_questions')) { return array(); }
        $framework = $this->getFramework($brandId, $frameworkId);
        if (empty($framework) || (string)($framework['purpose'] ?? '') !== 'appraisal') { throw new \InvalidArgumentException('Appraisal setup was not found.'); }
        $allowedTypes = array('short_text','long_text','rating','yes_no');
        foreach ($questions as $question) {
            if (!is_array($question) || trim((string)($question['question_text'] ?? '')) === '') {
                throw new \InvalidArgumentException('Every appraisal question needs text.');
            }
        }
        $this->executeStatement('UPDATE hrms_performance_appraisal_questions SET is_active=0,updated_by_user_id=?,updated_at=? WHERE brand_id=? AND framework_id=?', array($actorId,$this->now(),$brandId,$frameworkId));
        $saved = array();
        foreach ($questions as $index => $question) {
            if (!is_array($question)) { continue; }
            $text = trim((string)($question['question_text'] ?? ''));
            $type = strtolower(trim((string)($question['question_type'] ?? 'long_text')));
            if (!in_array($type,$allowedTypes,true)) { $type='long_text'; }
            $componentKey = trim((string)($question['component_key'] ?? ''));
            $section = trim((string)($question['section_key'] ?? $componentKey));
            if ($section === '') { $section='self_reflection'; }
            $id = (int)($question['id'] ?? 0);
            $reviewerOwned = in_array($componentKey, array('team_cooperation','learning','manager_rating'), true);
            $data = array(
                'component_key'=>$this->nullIfEmpty($componentKey),'section_key'=>$section,'question_text'=>$text,'question_type'=>$type,
                // Official Team/Behaviour, Learning and Manager questions belong to their
                // assigned reviewer source and must never be required from the employee.
                'employee_required'=>$reviewerOwned?0:(array_key_exists('employee_required',$question)?(!empty($question['employee_required'])?1:0):1),
                'sort_order'=>(int)($question['sort_order'] ?? ($index+1)),'is_active'=>1,'updated_by_user_id'=>$actorId,'updated_at'=>$this->now(),
            );
            if ($id>0) {
                $old=$this->fetchOne('SELECT id FROM hrms_performance_appraisal_questions WHERE brand_id=? AND framework_id=? AND id=? LIMIT 1',array($brandId,$frameworkId,$id));
                if (!empty($old)) { $this->updateRows('hrms_performance_appraisal_questions',$data,array('brand_id'=>$brandId,'framework_id'=>$frameworkId,'id'=>$id)); } else { $id=0; }
            }
            if ($id<=0) { $data['brand_id']=$brandId;$data['framework_id']=$frameworkId;$data['created_by_user_id']=$actorId;$data['created_at']=$this->now();$id=$this->insertRow('hrms_performance_appraisal_questions',$data); }
            if ($id>0) { $saved[]=$id; }
        }
        return $this->listAppraisalQuestions($brandId,$frameworkId);
    }

    public function ensureDefaultAppraisalQuestions($brandId, int $frameworkId, int $actorId): void
    {
        if (!$this->tableExists('hrms_performance_appraisal_questions') || $frameworkId<=0) { return; }
        $defaults = array(
            array('team_cooperation','How effectively does this employee collaborate with teammates?','rating',1),
            array('team_cooperation','How consistently does this employee communicate, support colleagues and share information?','rating',2),
            array('team_cooperation','How effectively does this employee handle teamwork, blockers or disagreements?','rating',3),
            array('team_cooperation','Share a brief example or comment about this employee\'s teamwork and behaviour.','long_text',4),
            array('learning','How effectively has this employee developed relevant skills or knowledge during the appraisal period?','rating',5),
            array('learning','How effectively has the employee applied new learning in their role?','rating',6),
            array('learning','How ready is the employee for the next level of development in their role?','rating',7),
            array('learning','Recommended learning or development focus for the next period.','long_text',8),
            array('manager_rating','Overall contribution during the appraisal period.','rating',9),
            array('manager_rating','Ownership, consistency and reliability in assigned responsibilities.','rating',10),
            array('manager_rating','Quality and impact of the employee\'s work.','rating',11),
            array('manager_rating','Manager summary and justification.','long_text',12),
        );
        foreach ($defaults as $question) {
            $found = $this->fetchOne(
                'SELECT id FROM hrms_performance_appraisal_questions WHERE brand_id=? AND framework_id=? AND question_text=? LIMIT 1',
                array($brandId, $frameworkId, $question[1])
            );
            if (!empty($found)) {
                $this->updateRows('hrms_performance_appraisal_questions', array(
                    'component_key'=>$question[0],'section_key'=>$question[0],'question_type'=>$question[2],
                    'employee_required'=>0,'is_active'=>1,'sort_order'=>$question[3],
                    'updated_by_user_id'=>$actorId>0?$actorId:null,'updated_at'=>$this->now(),
                ), array('brand_id'=>$brandId,'id'=>(int)$found['id']));
                continue;
            }
            $this->insertRow('hrms_performance_appraisal_questions', array(
                'brand_id'=>$brandId,'framework_id'=>$frameworkId,'component_key'=>$question[0],'section_key'=>$question[0],
                'question_text'=>$question[1],'question_type'=>$question[2],'employee_required'=>0,'sort_order'=>$question[3],
                'is_active'=>1,'created_by_user_id'=>$actorId>0?$actorId:null,'updated_by_user_id'=>$actorId>0?$actorId:null,
                'created_at'=>$this->now(),'updated_at'=>$this->now(),
            ));
        }
        // Older self-reflection prompts stay in the table so any historical answers remain, but they
        // are not employee questions and are not the official reviewer form.
        $legacy = array(
            'Describe how you collaborated with your team during this appraisal period.',
            'Give one example where you supported a colleague or worked across teams.',
            'How did you handle communication, blockers or disagreements within the team?',
            'What new skill, tool or knowledge did you learn during this appraisal period?',
            'How did you apply that learning in your work?',
            'What skill or development area would you like to focus on next?',
            'Collaborates effectively with colleagues and contributes to shared team outcomes.',
            'Supports colleagues and works constructively across the team.',
            'Communicates professionally and handles blockers or disagreements constructively.',
            'Demonstrates measurable growth in role-relevant skills or knowledge.',
            'Applies newly learned skills or knowledge effectively in day-to-day work.',
            'Shows initiative in continued learning and development.',
        );
        foreach ($legacy as $text) {
            $this->executeStatement(
                'UPDATE hrms_performance_appraisal_questions SET is_active=0,employee_required=0,updated_at=? WHERE brand_id=? AND framework_id=? AND question_text=? AND is_active=1',
                array($this->now(), $brandId, $frameworkId, $text)
            );
        }
    }

    public function appraisalLaunchReadiness($brandId, int $frameworkId): array
    {
        $framework = $this->getFramework($brandId, $frameworkId);
        $policy = $this->frameworkReviewerPolicy($brandId, $frameworkId);
        $minimum = max(1, (int) ($policy['peer_minimum'] ?? 3));
        $applicability = $this->frameworkApplicability($brandId, $frameworkId);
        $employees = $this->listEmployees($brandId, 1000);
        if ((string) ($applicability['scope_type'] ?? '') === 'selected_employee') {
            $allowed = array_map('intval', $applicability['employee_ids'] ?? array());
            $employees = array_values(array_filter($employees, static function ($row) use ($allowed) {
                return in_array((int) ($row['id'] ?? 0), $allowed, true);
            }));
        }
        $hr = $this->fetchOne(
            "SELECT COUNT(*) cnt FROM hrms_user_roles ur
             INNER JOIN hrms_roles r ON r.id=ur.role_id
             INNER JOIN hrms_users u ON u.id=ur.user_id AND u.brand_id=?
             WHERE u.status='active' AND r.role_key IN ('hr','admin')",
            array($brandId)
        );
        $hrReady = (int) ($hr['cnt'] ?? 0) > 0 || empty($policy['hr_verification_required']);
        $missingManager = array();
        $missingHod = array();
        $insufficientPeers = array();
        foreach ($employees as $employee) {
            $employeeId = (int) $employee['id'];
            $name = (string) ($employee['display_name'] ?? ('Employee '.$employeeId));
            $managerId = $this->reportingManagerId($brandId, $employeeId);
            $hodId = $this->appraisalDepartmentHeadId($brandId, $employeeId);
            if ($managerId <= 0 || $managerId === $employeeId) { $missingManager[] = array('id'=>$employeeId,'name'=>$name); }
            if ($hodId <= 0 || $hodId === $employeeId) { $missingHod[] = array('id'=>$employeeId,'name'=>$name); }
            $peers = $this->appraisalPeerPool($brandId, $employee, $managerId, $hodId, $policy);
            if (count($peers) < $minimum) { $insufficientPeers[] = array('id'=>$employeeId,'name'=>$name,'eligible_peers'=>count($peers)); }
        }
        $ready = $hrReady ? count($employees) : 0;
        return array(
            'framework_id'=>$frameworkId,
            'framework_name'=>(string) ($framework['name'] ?? ''),
            'applicable'=>count($employees),
            'ready'=>$ready,
            'missing_manager'=>$missingManager,
            'missing_hod'=>$missingHod,
            'insufficient_peers'=>$insufficientPeers,
            'missing_hr'=>$hrReady ? array() : array(array('id'=>0,'name'=>'No active HR or Admin user is available for verification')),
            'peer_minimum'=>$minimum,
            'structural_blockers'=>!$hrReady,
        );
    }

    public function listAppraisalAnswers($brandId, int $reviewId): array
    {
        if (!$this->tableExists('hrms_performance_appraisal_answers') || $reviewId<=0) { return array(); }
        return $this->fetchAll("SELECT a.*,q.component_key,q.section_key,q.question_text,q.question_type FROM hrms_performance_appraisal_answers a INNER JOIN hrms_performance_appraisal_questions q ON q.id=a.question_id AND q.brand_id=a.brand_id WHERE a.brand_id=? AND a.review_id=? ORDER BY q.sort_order,q.id",array($brandId,$reviewId));
    }

    public function saveAppraisalAnswers($brandId, int $actorId, int $reviewId, array $answers): array
    {
        if (!$this->tableExists('hrms_performance_appraisal_answers')) { return array(); }
        $review=$this->getReview($brandId,$reviewId);
        if (empty($review)) { throw new \InvalidArgumentException('Appraisal was not found.'); }
        $questionRows=!empty($review['framework_id'])?$this->listAppraisalQuestions($brandId,(int)$review['framework_id']):array();
        $allowed=array(); foreach($questionRows as $q){$allowed[(int)$q['id']]=$q;}
        $framework=!empty($review['framework_id'])?$this->getFramework($brandId,(int)$review['framework_id']):array();
        $ratingScale=(float)($framework['rating_scale_max']??10); if($ratingScale<=0){$ratingScale=10;}
        foreach($answers as $answer){
            if(!is_array($answer))continue;$qid=(int)($answer['question_id']??0);if($qid<=0||!isset($allowed[$qid]))continue;
            $type=(string)($allowed[$qid]['question_type']??'long_text');$text=$this->nullIfEmpty($answer['answer_text']??'');$numeric=null;
            if($type==='rating' && ($answer['answer_numeric']??'')!=='' && ($answer['answer_numeric']??null)!==null){
                $numeric=round((float)$answer['answer_numeric'],2);
                if($numeric<0 || $numeric>$ratingScale){throw new \InvalidArgumentException('Employee self-rating must fit the configured rating scale.');}
            }
            $existing=$this->fetchOne('SELECT id FROM hrms_performance_appraisal_answers WHERE brand_id=? AND review_id=? AND question_id=? LIMIT 1',array($brandId,$reviewId,$qid));
            $data=array('answer_text'=>$text,'answer_numeric'=>$numeric,'updated_by_user_id'=>$actorId,'updated_at'=>$this->now());
            if(!empty($existing)){$this->updateRows('hrms_performance_appraisal_answers',$data,array('brand_id'=>$brandId,'id'=>(int)$existing['id']));}
            else{$data['brand_id']=$brandId;$data['review_id']=$reviewId;$data['question_id']=$qid;$data['created_by_user_id']=$actorId;$data['created_at']=$this->now();$this->insertRow('hrms_performance_appraisal_answers',$data);}
        }
        return $this->listAppraisalAnswers($brandId,$reviewId);
    }

    public function listAppraisalComponentScores($brandId, int $reviewId): array
    {
        if (!$this->tableExists('hrms_performance_appraisal_component_scores')) { return array(); }
        return $this->fetchAll('SELECT * FROM hrms_performance_appraisal_component_scores WHERE brand_id=? AND review_id=? ORDER BY sort_order,id', array($brandId,$reviewId));
    }

    public function completeAppraisalWithComponents($brandId, int $actorId, int $reviewId, array $snapshot, array $components, array $objectiveRows, string $comment, bool $preparedByHr = false): array
    {
        $old = $this->getReview($brandId, $reviewId);
        if (empty($old)) { throw new \InvalidArgumentException('Performance review was not found.'); }
        if (!in_array((string) ($old['status'] ?? ''), array('manager_review','draft'), true)) {
            throw new \LogicException('This appraisal is not open for manager completion.');
        }
        $this->db->begin_transaction();
        try {
            $this->executeStatement('DELETE FROM hrms_performance_appraisal_component_scores WHERE brand_id=? AND review_id=?', array($brandId,$reviewId));
            foreach ($components as $component) {
                $sourceType = strtolower(trim((string) ($component['source_type'] ?? 'manual')));
                $sourceTypeMap = array(
                    'hrms_performance'=>'kra_kpi',
                    'hrms_attendance'=>'attendance',
                    'peer_review'=>'reviewer',
                    'department_head'=>'reviewer',
                    'reporting_manager'=>'reviewer',
                    'employee_self'=>'manual',
                );
                if (isset($sourceTypeMap[$sourceType])) { $sourceType = $sourceTypeMap[$sourceType]; }
                if (!in_array($sourceType, array('kra_kpi','reviewer','manual','attendance','learning','mixed'), true)) {
                    throw new \InvalidArgumentException('Invalid Appraisal component snapshot source.');
                }
                $id = $this->insertRow('hrms_performance_appraisal_component_scores', array(
                    'brand_id'=>$brandId,'review_id'=>$reviewId,
                    'framework_component_id'=>!empty($component['framework_component_id'])?(int)$component['framework_component_id']:null,
                    'component_key'=>(string)$component['component_key'],'component_name'=>(string)$component['component_name'],
                    'source_type'=>$sourceType,'weight'=>round((float)$component['weight'],2),
                    'score'=>round((float)$component['score'],2),'rating_scale_max'=>round((float)$component['rating_scale_max'],2),
                    'weighted_percent'=>round((float)$component['weighted_percent'],2),'is_auto'=>!empty($component['is_auto'])?1:0,
                    'comment'=>$this->nullIfEmpty($component['comment'] ?? ''),'source_note'=>$this->nullIfEmpty($component['source_note'] ?? ''),
                    'sort_order'=>(int)($component['sort_order']??0),'created_by_user_id'=>$actorId,'updated_by_user_id'=>$actorId,
                    'created_at'=>$this->now(),'updated_at'=>$this->now(),
                ));
                if ($id<=0) { throw new \RuntimeException('Unable to save appraisal component score.'); }
            }
            $this->executeStatement('DELETE FROM hrms_performance_review_objectives WHERE brand_id=? AND review_id=?', array($brandId,$reviewId));
            foreach ($objectiveRows as $objective) {
                if ((string) ($objective['status'] ?? '') === 'cancelled') { continue; }
                $employeeProgress=$this->normalizeProgress((float)($objective['employee_progress']??0));
                $verified=$objective['manager_verified_progress']??null;
                $used=($verified!==null&&$verified!=='')?$this->normalizeProgress((float)$verified):$employeeProgress;
                $this->insertRow('hrms_performance_review_objectives', array(
                    'brand_id'=>$brandId,'review_id'=>$reviewId,'objective_id'=>(int)($objective['id']??0),
                    'objective_title_snapshot'=>(string)($objective['title']??'KRA'),
                    'weight_snapshot'=>$objective['weight']!==null&&$objective['weight']!==''?round((float)$objective['weight'],2):null,
                    'employee_progress_snapshot'=>$employeeProgress,
                    'verified_progress_snapshot'=>$verified!==null&&$verified!==''?$this->normalizeProgress((float)$verified):null,
                    'achievement_used'=>$used,'created_at'=>$this->now(),
                ));
            }
            $this->updateRows('hrms_performance_reviews', array(
                'framework_id'=>(int)($snapshot['framework_id']??0) ?: null,
                'objective_achievement_snapshot'=>round((float)($snapshot['kra_performance_percent']??0),2),
                'appraisal_score_snapshot'=>round((float)($snapshot['final_score']??0),2),
                'appraisal_scale_max_snapshot'=>round((float)($snapshot['rating_scale_max']??10),2),
                'appraisal_percent_snapshot'=>round((float)($snapshot['final_percent']??0),2),
                'appraisal_framework_name_snapshot'=>$this->nullIfEmpty($snapshot['framework_name']??''),
                'performance_band_snapshot'=>$this->nullIfEmpty($snapshot['band_name']??''),
                'manager_rating'=>isset($snapshot['manager_rating'])&&$snapshot['manager_rating']!==null?round((float)$snapshot['manager_rating'],2):round((float)($snapshot['final_score']??0),2),
                'manager_comment'=>$preparedByHr?($old['manager_comment']??null):$this->nullIfEmpty($comment),'status'=>'completed','manager_completed_at'=>$preparedByHr?($old['manager_completed_at']??null):$this->now(),'finalized_at'=>null,
                'updated_by_user_id'=>$actorId,'updated_at'=>$this->now(),
            ), array('brand_id'=>$brandId,'id'=>$reviewId));
            if ($this->tableExists('hrms_performance_appraisal_reviewer_assignments')) {
                $this->executeStatement("UPDATE hrms_performance_appraisal_reviewer_assignments SET status='submitted',submitted_at=?,updated_by_user_id=?,updated_at=? WHERE brand_id=? AND review_id=? AND reviewer_type='manager' AND reviewer_employee_id=? AND status IN ('pending','clarification_requested')", array($this->now(),$actorId,$this->now(),$brandId,$reviewId,$actorId));
            }
            if (!$preparedByHr && $this->tableExists('hrms_performance_appraisal_source_scores') && isset($snapshot['manager_rating']) && $snapshot['manager_rating'] !== null) {
                $managerComponent=array();foreach($components as $component){if((string)($component['component_key']??'')==='manager_rating'){$managerComponent=$component;break;}}
                $managerScore=round((float)$snapshot['manager_rating'],2);
                $sourceData=array('framework_component_id'=>(int)($managerComponent['framework_component_id']??0)?:null,'source_type'=>'reporting_manager','raw_score'=>$managerScore,'normalized_score'=>$managerScore,'rating_scale_max'=>round((float)($snapshot['rating_scale_max']??10),2),'response_count'=>1,'calculation_snapshot'=>json_encode(array('reviewer_employee_id'=>$actorId,'frozen_assignment'=>true)),'calculated_at'=>$this->now());
                $sourceOld=$this->fetchOne('SELECT id FROM hrms_performance_appraisal_source_scores WHERE brand_id=? AND review_id=? AND component_key=?',array($brandId,$reviewId,'manager_rating'));
                if(!empty($sourceOld)){$this->updateRows('hrms_performance_appraisal_source_scores',$sourceData,array('brand_id'=>$brandId,'id'=>(int)$sourceOld['id']));}else{$sourceData['brand_id']=$brandId;$sourceData['review_id']=$reviewId;$sourceData['component_key']='manager_rating';$this->insertRow('hrms_performance_appraisal_source_scores',$sourceData);}
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $row=$this->getReview($brandId,$reviewId);
        $this->recalculateReviewerSourceScores($brandId,$reviewId);
        $this->audit($brandId,$actorId,$preparedByHr?'performance.appraisal.hr_assessment_prepared':'performance.appraisal.manager_completed','hrms_performance_reviews',$reviewId,$old,$row);
        return $row;
    }

    public function saveFramework($brandId, int $actorId, array $payload, int $frameworkId = 0): array
    {
        $name=trim((string)($payload['name']??'')); if($name==='') throw new \InvalidArgumentException('Framework name is required.');
        $existing=$frameworkId>0?$this->fetchOne('SELECT * FROM hrms_performance_frameworks WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$frameworkId)):array();
        $purpose=strtolower(trim((string)($payload['purpose']??($existing['purpose']??'periodic'))));
        if(!in_array($purpose,array('periodic','appraisal'),true)) throw new \InvalidArgumentException('Invalid framework purpose.');
        $scale=isset($payload['rating_scale_max'])?(float)$payload['rating_scale_max']:10.0; if($scale<=0||$scale>100) throw new \InvalidArgumentException('Rating scale must be greater than 0 and no more than 100.');
        $frequency=strtolower(trim((string)($payload['review_frequency']??($purpose==='appraisal'?'annual':'quarterly')))); if(!in_array($frequency,array('quarterly','half_yearly','annual','custom'),true)) throw new \InvalidArgumentException('Invalid review frequency.');
        $count=max(1,min(12,(int)($payload['annual_period_count']??($frequency==='quarterly'?4:1))));
        if($purpose==='appraisal'){$count=1;}
        if($purpose==='appraisal' && isset($payload['reviewer_policy']) && !$this->hrVerifierPolicyColumnsInstalled())
            throw new \RuntimeException('Apply the HR verifier policy schema migration before saving this appraisal framework.');
        // Validate component configuration before mutating the framework row. This
        // prevents a failed 100% weight check from leaving an empty active setup.
        if (isset($payload['components']) && is_array($payload['components'])) {
            $componentTotal = 0.0;
            $componentKeys = array();
            foreach ($payload['components'] as $component) {
                $componentKey = strtolower(preg_replace('/[^a-z0-9_]+/', '_', trim((string) ($component['component_key'] ?? $component['name'] ?? ''))));
                $componentName = trim((string) ($component['name'] ?? ''));
                $componentWeight = round((float) ($component['weight'] ?? 0), 2);
                $componentSource = strtolower(trim((string) ($component['source_type'] ?? 'reviewer')));
                if ($componentKey === '' || $componentName === '') throw new \InvalidArgumentException('Every PMS component needs a name and key.');
                if (isset($componentKeys[$componentKey])) throw new \InvalidArgumentException('PMS component keys must be unique.');
                if ($componentWeight <= 0 || $componentWeight > 100) throw new \InvalidArgumentException('Each PMS component weight must be greater than 0 and no more than 100.');
                if (!in_array($componentSource, array('kra_kpi','reviewer','manual','attendance','learning','mixed'), true)) throw new \InvalidArgumentException('Invalid PMS component source.');
                $componentKeys[$componentKey] = true;
                $componentTotal += $componentWeight;
            }
            if (abs(round($componentTotal, 2) - 100.0) >= 0.01) throw new \LogicException('PMS framework component weights must total exactly 100%.');
        }
        if ($purpose === 'appraisal' && isset($payload['questions']) && is_array($payload['questions'])) {
            foreach ($payload['questions'] as $question) {
                if (!is_array($question) || trim((string)($question['question_text'] ?? '')) === '') {
                    throw new \InvalidArgumentException('Every appraisal question needs text.');
                }
            }
        }
        $applicability = null;
        if ($purpose === 'appraisal' && array_key_exists('applicability', $payload)) {
            if (!is_array($payload['applicability'])) { throw new \InvalidArgumentException('Invalid Appraisal applicability payload.'); }
            $applicability = $this->normalizeFrameworkApplicability($brandId, $payload['applicability']);
        }
        $evaluationFrom=$this->optionalDate($payload['evaluation_from']??($existing['evaluation_from']??null),'Evaluation start');
        $evaluationTo=$this->optionalDate($payload['evaluation_to']??($existing['evaluation_to']??null),'Evaluation end');
        $reviewStart=$this->optionalDate($payload['review_start']??($existing['review_start']??null),'Review start');
        $reviewDeadline=$this->optionalDate($payload['review_deadline']??($existing['review_deadline']??null),'Review deadline');
        if($purpose==='appraisal' && ($evaluationFrom===null||$evaluationTo===null||$reviewStart===null||$reviewDeadline===null)) throw new \InvalidArgumentException('Appraisal evaluation and review dates are required.');
        if($evaluationFrom!==null&&$evaluationTo!==null&&$evaluationTo<$evaluationFrom) throw new \InvalidArgumentException('Evaluation end cannot be before evaluation start.');
        if($reviewStart!==null&&$reviewDeadline!==null&&$reviewDeadline<$reviewStart) throw new \InvalidArgumentException('Review deadline cannot be before review start.');
        $kraWeighting=in_array(($payload['kra_weighting_mode']??($existing['kra_weighting_mode']??'equal')),array('equal','weighted'),true)?($payload['kra_weighting_mode']??($existing['kra_weighting_mode']??'equal')):'equal';
        $data=array('name'=>$name,'purpose'=>$purpose,'rating_scale_max'=>$scale,'review_frequency'=>$frequency,'annual_period_count'=>$count,'evaluation_from'=>$evaluationFrom,'evaluation_to'=>$evaluationTo,'review_start'=>$reviewStart,'review_deadline'=>$reviewDeadline,'kra_weighting_mode'=>$kraWeighting,'status'=>in_array(($payload['status']??'active'),array('draft','active','archived'),true)?$payload['status']:'active','is_default'=>!empty($payload['is_default'])?1:0,'updated_by_user_id'=>$actorId,'updated_at'=>$this->now());
        if($data['is_default']) $this->executeStatement('UPDATE hrms_performance_frameworks SET is_default=0 WHERE brand_id=? AND purpose=?',array($brandId,$purpose));
        if($frameworkId>0){$this->updateRows('hrms_performance_frameworks',$data,array('brand_id'=>$brandId,'id'=>$frameworkId));}else{$data['brand_id']=$brandId;$data['created_by_user_id']=$actorId;$data['created_at']=$this->now();$frameworkId=$this->insertRow('hrms_performance_frameworks',$data);}
        if($frameworkId<=0) throw new \RuntimeException('Unable to save Performance framework.');
        if(isset($payload['components'])&&is_array($payload['components'])) $this->saveFrameworkComponents($brandId,$actorId,$frameworkId,$payload['components']);
        if($purpose==='appraisal' && isset($payload['questions']) && is_array($payload['questions'])) $this->saveAppraisalQuestions($brandId,$actorId,$frameworkId,$payload['questions']);
        if($purpose==='appraisal' && is_array($applicability)) $this->saveFrameworkApplicability($brandId,$actorId,$frameworkId,$applicability);
        if($purpose==='appraisal' && isset($payload['reviewer_policy']) && is_array($payload['reviewer_policy'])) $this->saveFrameworkReviewerPolicy($brandId,$actorId,$frameworkId,$payload['reviewer_policy']);
        $row=$this->fetchOne('SELECT * FROM hrms_performance_frameworks WHERE brand_id=? AND id=?',array($brandId,$frameworkId));
        if(!empty($row)){$row['components']=$this->listFrameworkComponents($brandId,$frameworkId);$row['questions']=$this->listAppraisalQuestions($brandId,$frameworkId);$row['applicability']=$this->frameworkApplicability($brandId,$frameworkId);$row['reviewer_policy']=$this->frameworkReviewerPolicy($brandId,$frameworkId);}
        return $row;
    }

    public function saveFrameworkComponents($brandId, int $actorId, int $frameworkId, array $components): array
    {
        $total=0.0;$normalized=array();$seen=array();$order=0;
        foreach($components as $c){
            $key=strtolower(preg_replace('/[^a-z0-9_]+/','_',trim((string)($c['component_key']??$c['name']??''))));
            $name=trim((string)($c['name']??''));$weight=round((float)($c['weight']??0),2);$source=strtolower(trim((string)($c['source_type']??'reviewer')));
            if($key===''||$name==='') throw new \InvalidArgumentException('Every PMS component needs a name and key.');
            if(isset($seen[$key])) throw new \InvalidArgumentException('PMS component keys must be unique.'); $seen[$key]=1;
            if($weight<=0||$weight>100) throw new \InvalidArgumentException('Each PMS component weight must be greater than 0 and no more than 100.');
            if(!in_array($source,array('kra_kpi','reviewer','manual','attendance','learning','mixed'),true)) throw new \InvalidArgumentException('Invalid PMS component source.');
            $groups = array();
            if (isset($c['reviewer_groups']) && is_array($c['reviewer_groups'])) {
                foreach ($c['reviewer_groups'] as $g) {
                    $g = strtolower(trim((string) $g));
                    if (in_array($g, array('self','manager','hod','team','cross_functional','management','hr','custom'), true)) { $groups[] = $g; }
                }
                $groups = array_values(array_unique($groups));
            }
            $total+=$weight;$normalized[]=array('component_key'=>$key,'name'=>$name,'weight'=>$weight,'source_type'=>$source,'sort_order'=>++$order,'reviewer_groups'=>$groups);
        }
        if(abs(round($total,2)-100.0)>=0.01) throw new \LogicException('PMS framework component weights must total exactly 100%.');
        foreach($normalized as $c){
            $existing=$this->fetchOne('SELECT id FROM hrms_performance_framework_components WHERE brand_id=? AND framework_id=? AND component_key=?',array($brandId,$frameworkId,$c['component_key']));
            $groups = $c['reviewer_groups'] ?? array();
            $data=$c; unset($data['reviewer_groups']);
            $data += array('is_active'=>1,'updated_by_user_id'=>$actorId,'updated_at'=>$this->now());
            if(!empty($existing)){$componentId=(int)$existing['id'];$this->updateRows('hrms_performance_framework_components',$data,array('brand_id'=>$brandId,'id'=>$componentId));}
            else{$data['brand_id']=$brandId;$data['framework_id']=$frameworkId;$data['created_by_user_id']=$actorId;$data['created_at']=$this->now();$componentId=$this->insertRow('hrms_performance_framework_components',$data);}
            if ($componentId > 0 && is_array($groups)) {
                $this->executeStatement('DELETE FROM hrms_performance_component_reviewers WHERE brand_id=? AND framework_component_id=?', array($brandId,$componentId));
                foreach ($groups as $group) {
                    $this->insertRow('hrms_performance_component_reviewers', array('brand_id'=>$brandId,'framework_component_id'=>$componentId,'reviewer_group'=>$group,'created_at'=>$this->now()));
                }
            }
        }
        $keys=array_keys($seen);
        $existingRows=$this->fetchAll('SELECT id,component_key FROM hrms_performance_framework_components WHERE brand_id=? AND framework_id=?',array($brandId,$frameworkId));
        foreach($existingRows as $r){if(!in_array((string)$r['component_key'],$keys,true))$this->updateRows('hrms_performance_framework_components',array('is_active'=>0,'updated_by_user_id'=>$actorId,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>(int)$r['id']));}
        return $this->listFrameworkComponents($brandId,$frameworkId);
    }

    public function listReviewModels($brandId): array
    {
        $rows=$this->fetchAll("SELECT * FROM hrms_performance_review_models WHERE brand_id=? AND status='active' ORDER BY is_default DESC,id",array($brandId));
        foreach($rows as &$r){$r['groups']=$this->fetchAll('SELECT * FROM hrms_performance_review_model_groups WHERE brand_id=? AND review_model_id=? ORDER BY sort_order,id',array($brandId,(int)$r['id']));}unset($r);return $rows;
    }

    public function saveReviewModel($brandId, int $actorId, array $payload, int $modelId = 0): array
    {
        $name=trim((string)($payload['name']??''));if($name==='')throw new \InvalidArgumentException('Review model name is required.');
        $degree=(string)($payload['review_degree']??'180');if(!in_array($degree,array('180','360','custom'),true))throw new \InvalidArgumentException('Invalid review degree.');
        $data=array('name'=>$name,'review_degree'=>$degree,'employee_level'=>$this->nullIfEmpty($payload['employee_level']??''),'is_default'=>!empty($payload['is_default'])?1:0,'status'=>!empty($payload['status'])?$payload['status']:'active','updated_by_user_id'=>$actorId,'updated_at'=>$this->now());
        if($data['is_default'])$this->executeStatement('UPDATE hrms_performance_review_models SET is_default=0 WHERE brand_id=?',array($brandId));
        if($modelId>0)$this->updateRows('hrms_performance_review_models',$data,array('brand_id'=>$brandId,'id'=>$modelId));else{$data['brand_id']=$brandId;$data['created_by_user_id']=$actorId;$data['created_at']=$this->now();$modelId=$this->insertRow('hrms_performance_review_models',$data);}if($modelId<=0)throw new \RuntimeException('Unable to save review model.');
        if(isset($payload['groups'])&&is_array($payload['groups'])){
            $this->executeStatement('DELETE FROM hrms_performance_review_model_groups WHERE brand_id=? AND review_model_id=?',array($brandId,$modelId));$i=0;
            foreach($payload['groups'] as $g){$group=is_array($g)?($g['reviewer_group']??''):$g;$group=strtolower(trim((string)$group));if(!in_array($group,array('self','manager','hod','team','cross_functional','management','hr','custom'),true))continue;$this->insertRow('hrms_performance_review_model_groups',array('brand_id'=>$brandId,'review_model_id'=>$modelId,'reviewer_group'=>$group,'label'=>is_array($g)?$this->nullIfEmpty($g['label']??''):null,'is_required'=>is_array($g)&&array_key_exists('is_required',$g)?(!empty($g['is_required'])?1:0):1,'sort_order'=>++$i,'created_at'=>$this->now()));}
        }
        return $this->fetchOne('SELECT * FROM hrms_performance_review_models WHERE brand_id=? AND id=?',array($brandId,$modelId));
    }

    public function createQuarterlyReview($brandId, int $actorId, array $payload): array
    {
        $employeeId=(int)($payload['employee_id']??0);
        $periodId=(int)($payload['performance_period_id']??0);
        $quarter=max(1,min(12,(int)($payload['quarter_no']??1)));
        $employee=$this->employee($brandId,$employeeId);
        if(empty($employee))throw new \InvalidArgumentException('Employee was not found.');
        $period=$this->getPeriod($brandId,$periodId);
        if(empty($period))throw new \InvalidArgumentException('Performance period was not found.');
        if((string)($period['status']??'')==='closed')throw new \LogicException('A quarterly PMS review cannot be created in a closed Performance period.');

        $frameworkId=(int)($payload['framework_id']??0);
        if($frameworkId<=0){
            $framework=$this->ensureDefaultFramework($brandId,$actorId);
            $frameworkId=(int)$framework['id'];
        }else{
            $framework=$this->fetchOne('SELECT * FROM hrms_performance_frameworks WHERE brand_id=? AND id=?',array($brandId,$frameworkId));
        }
        if(empty($framework))throw new \InvalidArgumentException('PMS framework was not found.');
        $maxPeriods=max(1,min(12,(int)($framework['annual_period_count']??4)));
        if($quarter>$maxPeriods)throw new \InvalidArgumentException('Quarter/period number exceeds the selected PMS framework configuration.');

        $reviewModelId=(int)($payload['review_model_id']??0);
        if($reviewModelId<=0){
            $defaultModel=$this->fetchOne("SELECT * FROM hrms_performance_review_models WHERE brand_id=? AND is_default=1 AND status='active' ORDER BY id ASC LIMIT 1",array($brandId));
            if(!empty($defaultModel))$reviewModelId=(int)$defaultModel['id'];
        }
        if($reviewModelId>0){
            $reviewModel=$this->fetchOne("SELECT * FROM hrms_performance_review_models WHERE brand_id=? AND id=? AND status='active'",array($brandId,$reviewModelId));
            if(empty($reviewModel))throw new \InvalidArgumentException('Review model was not found or is inactive.');
        }

        $existing=$this->fetchOne('SELECT * FROM hrms_performance_quarterly_reviews WHERE brand_id=? AND employee_id=? AND performance_period_id=? AND quarter_no=?',array($brandId,$employeeId,$periodId,$quarter));
        if(!empty($existing))return $this->getQuarterlyReview($brandId,(int)$existing['id']);

        $managerId=(int)($payload['manager_id']??0);
        if($managerId<=0)$managerId=$this->reportingManagerId($brandId,$employeeId);
        $id=$this->insertRow('hrms_performance_quarterly_reviews',array(
            'brand_id'=>$brandId,
            'employee_id'=>$employeeId,
            'performance_period_id'=>$periodId,
            'framework_id'=>$frameworkId,
            'review_model_id'=>$reviewModelId>0?$reviewModelId:null,
            'quarter_no'=>$quarter,
            'quarter_label'=>'Q'.$quarter,
            'quarter_start_date'=>$this->optionalDate($payload['quarter_start_date']??null,'Quarter start date'),
            'quarter_end_date'=>$this->optionalDate($payload['quarter_end_date']??null,'Quarter end date'),
            'rating_scale_max'=>(float)$framework['rating_scale_max'],
            'status'=>'in_progress',
            'manager_id'=>$managerId>0?$managerId:null,
            'created_by_user_id'=>$actorId,
            'updated_by_user_id'=>$actorId,
            'created_at'=>$this->now(),
            'updated_at'=>$this->now(),
        ));
        if($id<=0)throw new \RuntimeException('Unable to create quarterly PMS review.');
        $this->autoAssignQuarterlyCoreReviewers($brandId,$id);
        return $this->getQuarterlyReview($brandId,$id);
    }

    public function getQuarterlyReview($brandId, int $reviewId): array
    {
        $row=$this->fetchOne(
            'SELECT q.*,u.display_name AS employee_name,f.name AS framework_name,rm.name AS review_model_name,rm.review_degree '
            .'FROM hrms_performance_quarterly_reviews q '
            .'INNER JOIN hrms_users u ON u.id=q.employee_id AND u.brand_id=q.brand_id '
            .'INNER JOIN hrms_performance_frameworks f ON f.id=q.framework_id AND f.brand_id=q.brand_id '
            .'LEFT JOIN hrms_performance_review_models rm ON rm.id=q.review_model_id AND rm.brand_id=q.brand_id '
            .'WHERE q.brand_id=? AND q.id=?',
            array($brandId,$reviewId)
        );
        if(!empty($row)){
            $row['components']=$this->listFrameworkComponents($brandId,(int)$row['framework_id']);
            $row['review_model_groups']=$row['review_model_id']? $this->fetchAll('SELECT * FROM hrms_performance_review_model_groups WHERE brand_id=? AND review_model_id=? ORDER BY sort_order,id',array($brandId,(int)$row['review_model_id'])) : array();
            $row['reviewers']=$this->fetchAll('SELECT qr.*,u.display_name AS reviewer_name FROM hrms_performance_quarterly_reviewers qr LEFT JOIN hrms_users u ON u.id=qr.reviewer_user_id AND u.brand_id=qr.brand_id WHERE qr.brand_id=? AND qr.quarterly_review_id=? ORDER BY qr.reviewer_group,qr.id',array($brandId,$reviewId));
            $row['ratings']=$this->fetchAll('SELECT * FROM hrms_performance_quarterly_ratings WHERE brand_id=? AND quarterly_review_id=? ORDER BY framework_component_id,reviewer_group,id',array($brandId,$reviewId));
        }
        return $row;
    }

    public function listQuarterlyReviews($brandId, int $employeeId = 0, int $periodId = 0): array
    {
        $where='q.brand_id=?';$params=array($brandId);
        if($employeeId>0){$where.=' AND q.employee_id=?';$params[]=$employeeId;}
        if($periodId>0){$where.=' AND q.performance_period_id=?';$params[]=$periodId;}
        return $this->fetchAll(
            "SELECT q.*,u.display_name AS employee_name,f.name AS framework_name,rm.name AS review_model_name,rm.review_degree "
            ."FROM hrms_performance_quarterly_reviews q "
            ."INNER JOIN hrms_users u ON u.id=q.employee_id AND u.brand_id=q.brand_id "
            ."INNER JOIN hrms_performance_frameworks f ON f.id=q.framework_id AND f.brand_id=q.brand_id "
            ."LEFT JOIN hrms_performance_review_models rm ON rm.id=q.review_model_id AND rm.brand_id=q.brand_id "
            ."WHERE {$where} ORDER BY q.performance_period_id DESC,q.employee_id,q.quarter_no,q.id",
            $params
        );
    }

    public function listQuarterlyReviewsForReviewer($brandId, int $reviewerUserId, int $periodId = 0): array
    {
        if($brandId<=0||$reviewerUserId<=0)return array();
        $where='q.brand_id=? AND qr.reviewer_user_id=?';$params=array($brandId,$reviewerUserId);
        if($periodId>0){$where.=' AND q.performance_period_id=?';$params[]=$periodId;}
        return $this->fetchAll(
            "SELECT q.*,u.display_name AS employee_name,f.name AS framework_name,rm.name AS review_model_name,rm.review_degree,"
            ."GROUP_CONCAT(DISTINCT qr.reviewer_group ORDER BY qr.reviewer_group SEPARATOR ',') AS assigned_groups "
            ."FROM hrms_performance_quarterly_reviewers qr "
            ."INNER JOIN hrms_performance_quarterly_reviews q ON q.id=qr.quarterly_review_id AND q.brand_id=qr.brand_id "
            ."INNER JOIN hrms_users u ON u.id=q.employee_id AND u.brand_id=q.brand_id "
            ."INNER JOIN hrms_performance_frameworks f ON f.id=q.framework_id AND f.brand_id=q.brand_id "
            ."LEFT JOIN hrms_performance_review_models rm ON rm.id=q.review_model_id AND rm.brand_id=q.brand_id "
            ."WHERE {$where} GROUP BY q.id ORDER BY q.performance_period_id DESC,q.quarter_no DESC,q.id DESC",
            $params
        );
    }

    public function actorQuarterlyReviewerGroups($brandId, int $reviewId, int $actorId): array
    {
        if($brandId<=0||$reviewId<=0||$actorId<=0)return array();
        $groups=array();
        foreach($this->fetchAll('SELECT reviewer_group FROM hrms_performance_quarterly_reviewers WHERE brand_id=? AND quarterly_review_id=? AND reviewer_user_id=? ORDER BY reviewer_group',array($brandId,$reviewId,$actorId)) as $row){
            $g=strtolower(trim((string)($row['reviewer_group']??'')));if($g!=='')$groups[]=$g;
        }
        $review=$this->fetchOne('SELECT employee_id,manager_id FROM hrms_performance_quarterly_reviews WHERE brand_id=? AND id=?',array($brandId,$reviewId));
        if(!empty($review)&&$actorId===(int)($review['manager_id']??0))$groups[]='manager';
        if(!empty($review)&&$actorId===(int)($review['employee_id']??0)){
            $selfAssigned=$this->fetchOne("SELECT id FROM hrms_performance_quarterly_reviewers WHERE brand_id=? AND quarterly_review_id=? AND reviewer_group='self' AND reviewer_user_id=?",array($brandId,$reviewId,$actorId));
            if(!empty($selfAssigned))$groups[]='self';
        }
        return array_values(array_unique($groups));
    }

    public function canActorRateQuarterlyReview($brandId, int $reviewId, int $actorId, string $reviewerGroup): bool
    {
        $group=strtolower(trim($reviewerGroup));
        if(!in_array($group,array('self','manager','hod','team','cross_functional','management','hr','custom'),true))return false;
        return in_array($group,$this->actorQuarterlyReviewerGroups($brandId,$reviewId,$actorId),true);
    }

    public function assignQuarterlyReviewer($brandId, int $actorId, int $reviewId, string $group, int $reviewerUserId): array
    {
        $review=$this->getQuarterlyReview($brandId,$reviewId);
        if(empty($review))throw new \InvalidArgumentException('Quarterly review was not found.');
        if(in_array((string)$review['status'],array('completed','finalized'),true))throw new \LogicException('Reviewers cannot be changed after a quarterly review is completed.');
        $group=strtolower(trim($group));
        if(!in_array($group,array('self','manager','hod','team','cross_functional','management','hr','custom'),true))throw new \InvalidArgumentException('Invalid reviewer group.');
        if(empty($this->employee($brandId,$reviewerUserId)))throw new \InvalidArgumentException('Reviewer was not found.');
        if($group==='self'&&$reviewerUserId!==(int)$review['employee_id'])throw new \LogicException('The Self reviewer must be the employee being reviewed.');
        if($group!=='self'&&$reviewerUserId===(int)$review['employee_id'])throw new \LogicException('The employee can only be assigned to the Self reviewer group.');
        if($group==='manager'&&!empty($review['manager_id'])&&$reviewerUserId!==(int)$review['manager_id'])throw new \LogicException('The Manager reviewer must be the reporting manager recorded on the quarterly review.');
        $existing=$this->fetchOne('SELECT id FROM hrms_performance_quarterly_reviewers WHERE brand_id=? AND quarterly_review_id=? AND reviewer_group=? AND reviewer_user_id=?',array($brandId,$reviewId,$group,$reviewerUserId));
        if(empty($existing))$this->insertRow('hrms_performance_quarterly_reviewers',array('brand_id'=>$brandId,'quarterly_review_id'=>$reviewId,'reviewer_group'=>$group,'reviewer_user_id'=>$reviewerUserId,'status'=>'pending','created_at'=>$this->now(),'updated_at'=>$this->now()));
        return $this->getQuarterlyReview($brandId,$reviewId);
    }

    public function removeQuarterlyReviewer($brandId, int $actorId, int $reviewId, int $reviewerAssignmentId): array
    {
        $review=$this->getQuarterlyReview($brandId,$reviewId);
        if(empty($review))throw new \InvalidArgumentException('Quarterly review was not found.');
        if(in_array((string)$review['status'],array('completed','finalized'),true))throw new \LogicException('Reviewers cannot be changed after a quarterly review is completed.');
        $assignment=$this->fetchOne('SELECT * FROM hrms_performance_quarterly_reviewers WHERE brand_id=? AND quarterly_review_id=? AND id=?',array($brandId,$reviewId,$reviewerAssignmentId));
        if(empty($assignment))throw new \InvalidArgumentException('Reviewer assignment was not found.');
        $rating=$this->fetchOne('SELECT id FROM hrms_performance_quarterly_ratings WHERE brand_id=? AND quarterly_review_id=? AND reviewer_group=? AND reviewer_user_id=? LIMIT 1',array($brandId,$reviewId,(string)$assignment['reviewer_group'],(int)$assignment['reviewer_user_id']));
        if(!empty($rating))throw new \LogicException('A reviewer who already submitted ratings cannot be removed.');
        $this->executeStatement('DELETE FROM hrms_performance_quarterly_reviewers WHERE brand_id=? AND quarterly_review_id=? AND id=?',array($brandId,$reviewId,$reviewerAssignmentId));
        return $this->getQuarterlyReview($brandId,$reviewId);
    }

    private function autoAssignQuarterlyCoreReviewers($brandId, int $reviewId): void
    {
        $review=$this->getQuarterlyReview($brandId,$reviewId);if(empty($review))return;
        $groups=array();
        foreach($review['review_model_groups']??array() as $g)$groups[]=(string)($g['reviewer_group']??'');
        if(empty($groups)){
            foreach($review['components']??array() as $c){foreach($c['reviewer_groups']??array() as $g)$groups[]=(string)$g;}
        }
        $groups=array_values(array_unique(array_filter($groups)));
        if(in_array('self',$groups,true)&&!empty($review['employee_id']))$this->assignQuarterlyReviewer($brandId,0,$reviewId,'self',(int)$review['employee_id']);
        if(in_array('manager',$groups,true)&&!empty($review['manager_id']))$this->assignQuarterlyReviewer($brandId,0,$reviewId,'manager',(int)$review['manager_id']);
    }

    private function quarterlyComponentGroupRules(array $review, array $component): array
    {
        $componentGroups=array_values(array_unique(array_filter(array_map('strval',$component['reviewer_groups']??array()))));
        $modelGroups=array();$requiredModel=array();
        foreach($review['review_model_groups']??array() as $g){
            $key=(string)($g['reviewer_group']??'');if($key==='')continue;
            $modelGroups[]=$key;if(!empty($g['is_required']))$requiredModel[]=$key;
        }
        if(empty($componentGroups))$componentGroups=array('manager');
        if(!empty($modelGroups)){
            $applicable=array_values(array_intersect($componentGroups,$modelGroups));
            $required=array_values(array_intersect($applicable,$requiredModel));
            if(empty($required)&&!empty($applicable)&&empty($requiredModel))$required=$applicable;
        }else{
            $applicable=$componentGroups;
            $required=$applicable;
        }
        return array('applicable'=>array_values(array_unique($applicable)),'required'=>array_values(array_unique($required)));
    }

    public function quarterlyReviewerProgress($brandId, int $reviewId): array
    {
        $review=$this->getQuarterlyReview($brandId,$reviewId);if(empty($review))return array();
        $ratings=$review['ratings']??array();$out=array();
        foreach($review['reviewers']??array() as $assignment){
            $group=(string)($assignment['reviewer_group']??'');$uid=(int)($assignment['reviewer_user_id']??0);$requiredComponents=array();$submitted=array();
            foreach($review['components']??array() as $component){
                if((string)($component['source_type']??'')==='kra_kpi')continue;
                $rules=$this->quarterlyComponentGroupRules($review,$component);
                if(!in_array($group,$rules['applicable'],true))continue;
                $requiredComponents[]=(int)$component['id'];
            }
            foreach($ratings as $rating){
                if((string)($rating['reviewer_group']??'')===$group&&(int)($rating['reviewer_user_id']??0)===$uid)$submitted[]=(int)$rating['framework_component_id'];
            }
            $requiredComponents=array_values(array_unique($requiredComponents));$submitted=array_values(array_unique($submitted));
            $status=empty($requiredComponents)?'not_required':(count(array_intersect($requiredComponents,$submitted))>=count($requiredComponents)?'submitted':'pending');
            $out[]=array(
                'assignment_id'=>(int)($assignment['id']??0),
                'reviewer_group'=>$group,
                'reviewer_user_id'=>$uid,
                'reviewer_name'=>(string)($assignment['reviewer_name']??''),
                'status'=>$status,
                'required_components'=>count($requiredComponents),
                'submitted_components'=>count(array_intersect($requiredComponents,$submitted)),
            );
        }
        return $out;
    }

    private function syncQuarterlyReviewerStatus($brandId, int $reviewId): void
    {
        foreach($this->quarterlyReviewerProgress($brandId,$reviewId) as $row){
            if(empty($row['assignment_id']))continue;
            $this->updateRows('hrms_performance_quarterly_reviewers',array('status'=>$row['status'],'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>(int)$row['assignment_id']));
        }
    }

    public function saveQuarterlyRating($brandId, int $actorId, int $reviewId, int $componentId, string $reviewerGroup, float $score, string $comments = ''): array
    {
        $review=$this->getQuarterlyReview($brandId,$reviewId);if(empty($review))throw new \InvalidArgumentException('Quarterly review was not found.');
        if(in_array((string)$review['status'],array('completed','finalized'),true))throw new \LogicException('This quarterly review is already completed.');
        $component=$this->fetchOne('SELECT * FROM hrms_performance_framework_components WHERE brand_id=? AND framework_id=? AND id=? AND is_active=1',array($brandId,(int)$review['framework_id'],$componentId));if(empty($component))throw new \InvalidArgumentException('PMS component was not found.');
        if((string)($component['source_type']??'')==='kra_kpi')throw new \LogicException('KRA/KPI components are calculated automatically and cannot be manually rated.');
        $max=(float)$review['rating_scale_max'];if($score<0||$score>$max)throw new \InvalidArgumentException('Rating must be between 0 and '.$max.'.');
        $reviewerGroup=strtolower(trim($reviewerGroup));if(!$this->canActorRateQuarterlyReview($brandId,$reviewId,$actorId,$reviewerGroup))throw new \LogicException('You are not assigned to this quarterly PMS review.');
        $componentFull=$component;
        $componentFull['reviewer_groups']=array_map(function($r){return(string)$r['reviewer_group'];},$this->fetchAll('SELECT reviewer_group FROM hrms_performance_component_reviewers WHERE brand_id=? AND framework_component_id=? ORDER BY id',array($brandId,$componentId)));
        $rules=$this->quarterlyComponentGroupRules($review,$componentFull);
        if(!in_array($reviewerGroup,$rules['applicable'],true))throw new \LogicException('This reviewer group is not configured for the selected PMS component.');
        $existing=$this->fetchOne('SELECT id FROM hrms_performance_quarterly_ratings WHERE brand_id=? AND quarterly_review_id=? AND framework_component_id=? AND reviewer_group=? AND reviewer_user_id=?',array($brandId,$reviewId,$componentId,$reviewerGroup,$actorId));
        $data=array('score'=>round($score,2),'comments'=>$this->nullIfEmpty($comments),'submitted_at'=>$this->now(),'updated_at'=>$this->now());
        if(!empty($existing))$this->updateRows('hrms_performance_quarterly_ratings',$data,array('brand_id'=>$brandId,'id'=>(int)$existing['id']));
        else{$data+=array('brand_id'=>$brandId,'quarterly_review_id'=>$reviewId,'framework_component_id'=>$componentId,'reviewer_group'=>$reviewerGroup,'reviewer_user_id'=>$actorId,'created_at'=>$this->now());$this->insertRow('hrms_performance_quarterly_ratings',$data);}
        $this->syncQuarterlyReviewerStatus($brandId,$reviewId);
        return $this->getQuarterlyReview($brandId,$reviewId);
    }

    public function calculateQuarterlyReview($brandId, int $reviewId): array
    {
        $review=$this->getQuarterlyReview($brandId,$reviewId);if(empty($review))throw new \InvalidArgumentException('Quarterly review was not found.');
        $scale=(float)$review['rating_scale_max'];
        $snapshotRows=array();
        if(in_array((string)$review['status'],array('completed','finalized'),true)&&$this->tableExists('hrms_performance_quarterly_component_snapshots')){
            $snapshotRows=$this->fetchAll('SELECT * FROM hrms_performance_quarterly_component_snapshots WHERE brand_id=? AND quarterly_review_id=? ORDER BY sort_order,id',array($brandId,$reviewId));
        }
        if(!empty($snapshotRows)){
            $components=array();
            foreach($snapshotRows as $snap){
                $groups=json_decode((string)($snap['group_scores_json']??''),true);if(!is_array($groups))$groups=array();
                $required=json_decode((string)($snap['required_groups_json']??''),true);if(!is_array($required))$required=array();
                $components[]=array('component'=>array('id'=>(int)$snap['framework_component_id'],'component_key'=>$snap['component_key'],'name'=>$snap['component_name'],'weight'=>(float)$snap['weight'],'source_type'=>$snap['source_type'],'sort_order'=>(int)$snap['sort_order']),'score'=>$snap['score']===null?null:(float)$snap['score'],'group_scores'=>$groups,'required_groups'=>$required,'missing_groups'=>array(),'snapshot'=>true);
            }
            return array('review'=>$review,'kra_summary'=>array('verified_achievement'=>$review['kra_achievement_snapshot'],'reported_achievement'=>$review['kra_achievement_snapshot'],'kra_count'=>null,'snapshot'=>true),'components'=>$components,'ready'=>true,'final_score'=>$review['final_score']===null?null:(float)$review['final_score'],'rating_scale_max'=>$scale,'reviewer_progress'=>$this->quarterlyReviewerProgress($brandId,$reviewId),'snapshot'=>true);
        }

        $components=$review['components']??array();
        $kraSummary=$this->performanceKraSummary($brandId,(int)$review['employee_id'],(int)$review['performance_period_id']);
        $ratings=$review['ratings']??array();$componentScores=array();$final=0.0;$ready=true;
        foreach($components as $c){
            $score=null;$source=(string)$c['source_type'];$groupScores=array();$missing=array();$requiredGroups=array();$rules=array('applicable'=>array(),'required'=>array());
            if($source==='kra_kpi'){
                $pct=$kraSummary['verified_achievement'];
                if($pct!==null)$score=round(((float)$pct/100.0)*$scale,2);
            }else{
                $rules=$this->quarterlyComponentGroupRules($review,$c);$requiredGroups=$rules['required'];$applicable=$rules['applicable'];
                if(empty($applicable)){
                    $missing=array('reviewer_configuration');
                }else{
                    foreach($applicable as $group){
                        $values=array();
                        foreach($ratings as $rating){if((int)($rating['framework_component_id']??0)===(int)$c['id']&&(string)($rating['reviewer_group']??'')===$group)$values[]=(float)$rating['score'];}
                        if(!empty($values))$groupScores[$group]=round(array_sum($values)/count($values),2);
                    }
                    foreach($requiredGroups as $group){if(!array_key_exists($group,$groupScores))$missing[]=$group;}
                    if(!empty($groupScores))$score=round(array_sum($groupScores)/count($groupScores),2);
                }
            }
            if($score===null||!empty($missing))$ready=false;else $final+=$score*((float)$c['weight']/100.0);
            $componentScores[]=array('component'=>$c,'score'=>$score,'group_scores'=>$groupScores,'required_groups'=>$requiredGroups,'applicable_groups'=>isset($rules['applicable'])?$rules['applicable']:array(),'missing_groups'=>$missing,'snapshot'=>false);
        }
        return array('review'=>$review,'kra_summary'=>$kraSummary,'components'=>$componentScores,'ready'=>$ready,'final_score'=>$ready?round($final,2):null,'rating_scale_max'=>$scale,'reviewer_progress'=>$this->quarterlyReviewerProgress($brandId,$reviewId),'snapshot'=>false);
    }

    private function writeQuarterlyComponentSnapshots($brandId, int $reviewId, array $calc): void
    {
        if(!$this->tableExists('hrms_performance_quarterly_component_snapshots'))throw new \RuntimeException('Quarterly component snapshot table is not installed. Run Databases/performance_pms_v2/09-quarterly-review-v1.sql.');
        $this->executeStatement('DELETE FROM hrms_performance_quarterly_component_snapshots WHERE brand_id=? AND quarterly_review_id=?',array($brandId,$reviewId));
        $i=0;
        foreach($calc['components']??array() as $row){
            $c=$row['component']??array();$i++;
            $this->insertRow('hrms_performance_quarterly_component_snapshots',array(
                'brand_id'=>$brandId,'quarterly_review_id'=>$reviewId,'framework_component_id'=>(int)($c['id']??0),
                'component_key'=>(string)($c['component_key']??('component_'.$i)),'component_name'=>(string)($c['name']??'PMS Component'),
                'weight'=>(float)($c['weight']??0),'source_type'=>(string)($c['source_type']??'reviewer'),'sort_order'=>(int)($c['sort_order']??$i),
                'score'=>$row['score']===null?null:(float)$row['score'],'rating_scale_max'=>(float)($calc['rating_scale_max']??10),
                'group_scores_json'=>json_encode($row['group_scores']??array()),'required_groups_json'=>json_encode($row['required_groups']??array()),'captured_at'=>$this->now()
            ));
        }
    }

    public function completeQuarterlyReview($brandId, int $actorId, int $reviewId): array
    {
        $existing=$this->getQuarterlyReview($brandId,$reviewId);
        if(empty($existing))throw new \InvalidArgumentException('Quarterly review was not found.');
        if(in_array((string)($existing['status']??''),array('completed','finalized'),true)){
            throw new \LogicException('This quarterly PMS review is already completed and cannot be recalculated.');
        }
        $calc=$this->calculateQuarterlyReview($brandId,$reviewId);
        if(empty($calc['ready']))throw new \LogicException('Every required PMS component and reviewer group must be completed before the quarterly review can be completed.');
        $this->beginTransaction();
        try{
            $this->writeQuarterlyComponentSnapshots($brandId,$reviewId,$calc);
            $this->updateRows('hrms_performance_quarterly_reviews',array('kra_achievement_snapshot'=>$calc['kra_summary']['verified_achievement']??$calc['kra_summary']['reported_achievement'],'final_score'=>$calc['final_score'],'status'=>'completed','completed_at'=>$this->now(),'updated_by_user_id'=>$actorId,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>$reviewId));
            $this->commitTransaction();
        }catch(\Throwable $e){$this->rollbackTransaction();throw $e;}
        return $this->getQuarterlyReview($brandId,$reviewId);
    }

    public function finalizeQuarterlyReview($brandId, int $actorId, int $reviewId): array
    {
        $review=$this->getQuarterlyReview($brandId,$reviewId);if(empty($review))throw new \InvalidArgumentException('Quarterly review was not found.');
        if((string)$review['status']!=='completed')throw new \LogicException('Quarterly review must be completed before finalization.');
        $snapshots=$this->tableExists('hrms_performance_quarterly_component_snapshots')?$this->fetchAll('SELECT id FROM hrms_performance_quarterly_component_snapshots WHERE brand_id=? AND quarterly_review_id=? LIMIT 1',array($brandId,$reviewId)):array();
        if(empty($snapshots))throw new \LogicException('Quarterly review component snapshot is missing. Complete the review again after installing the quarterly snapshot migration.');
        $this->updateRows('hrms_performance_quarterly_reviews',array('status'=>'finalized','finalized_at'=>$this->now(),'updated_by_user_id'=>$actorId,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>$reviewId));
        return $this->getQuarterlyReview($brandId,$reviewId);
    }

    public function annualPmsSummary($brandId, int $employeeId, int $periodId): array
    {
        $framework=$this->ensureDefaultFramework($brandId,0);
        $rows=$this->fetchAll("SELECT * FROM hrms_performance_quarterly_reviews WHERE brand_id=? AND employee_id=? AND performance_period_id=? AND status='finalized' AND final_score IS NOT NULL ORDER BY quarter_no",array($brandId,$employeeId,$periodId));
        if(!empty($rows)){$framework=$this->fetchOne('SELECT * FROM hrms_performance_frameworks WHERE brand_id=? AND id=?',array($brandId,(int)$rows[0]['framework_id']))?:$framework;}
        $required=(int)($framework['annual_period_count']??4);$sum=0.0;$frameworkIds=array();
        foreach($rows as $r){$sum+=(float)$r['final_score'];$frameworkIds[]=(int)$r['framework_id'];}
        $frameworkIds=array_values(array_unique($frameworkIds));$mixed=count($frameworkIds)>1;
        $avg=count($rows)>0?round($sum/count($rows),2):null;
        return array('employee_id'=>$employeeId,'performance_period_id'=>$periodId,'framework'=>$framework,'quarters'=>$rows,'completed_quarters'=>count($rows),'finalized_quarters'=>count($rows),'required_quarters'=>$required,'ready'=>count($rows)>=$required&&!$mixed,'annual_average'=>$avg,'rating_scale_max'=>(float)($framework['rating_scale_max']??10),'mixed_frameworks'=>$mixed);
    }

    public function performanceKraSummary($brandId, int $employeeId, int $periodId): array
    {
        $period=$this->getPeriod($brandId,$periodId);if(empty($period))throw new \InvalidArgumentException('Performance period was not found.');$kras=$this->listObjectives($brandId,$employeeId,$periodId,false);
        if(empty($kras))return array('reported_achievement'=>null,'verified_achievement'=>null,'kra_count'=>0,'calculation_ready'=>false,'kras'=>array());
        foreach($kras as &$kra){$summary=$this->kraKpiSummary($brandId,(int)$kra['id']);$kra['kpi_summary']=$summary;if((int)$summary['kpi_count']>0){$kra['employee_progress']=$summary['reported_achievement'];$kra['manager_verified_progress']=$summary['all_verified']?$summary['verified_achievement']:null;$kra['manager_verification_status']=$summary['all_verified']?'verified':'pending';}}unset($kra);
        $calc=(new \App\Services\HRMS\Performance\PerformanceAchievementService())->summarize($kras,(string)($period['weighting_mode']??'equal'));
        return array('reported_achievement'=>$calc['current_achievement'],'verified_achievement'=>$calc['manager_adjusted_achievement'],'kra_count'=>count($kras),'calculation_ready'=>$calc['calculation_ready'],'kras'=>$kras,'summary'=>$calc);
    }

    public function ensureDefaultOutcomeRules($brandId, int $actorId, int $frameworkId): void
    {
        $row=$this->fetchOne('SELECT COUNT(*) cnt FROM hrms_performance_outcome_rules WHERE brand_id=? AND framework_id=?',array($brandId,$frameworkId));if((int)($row['cnt']??0)>0)return;
        $rules=array(
            array('increment',0,5.99,'not_eligible',null,0,1),array('increment',6,6.99,'eligible','5%',0,2),array('increment',7,7.99,'eligible','7%',0,3),array('increment',8,8.99,'eligible','7.5%',0,4),array('increment',9,9.99,'eligible','15%',0,5),array('increment',10,10,'eligible','15%',1,6),
            array('promotion',0,7.99,'not_eligible',null,0,10),array('promotion',8,10,'consideration',null,0,11),
            array('esop',0,7.99,'not_eligible',null,0,12),array('esop',8,10,'consideration',null,0,13)
        );
        foreach($rules as $r)$this->insertRow('hrms_performance_outcome_rules',array('brand_id'=>$brandId,'framework_id'=>$frameworkId,'rule_type'=>$r[0],'min_score'=>$r[1],'max_score'=>$r[2],'eligibility'=>$r[3],'recommended_value'=>$r[4],'management_quota'=>$r[5],'sort_order'=>$r[6],'is_active'=>1,'created_by_user_id'=>$actorId>0?$actorId:null,'updated_by_user_id'=>$actorId>0?$actorId:null,'created_at'=>$this->now(),'updated_at'=>$this->now()));
    }

    public function listOutcomeRules($brandId, int $frameworkId = 0): array
    {
        if($frameworkId<=0){$f=$this->ensureDefaultFramework($brandId,0);$frameworkId=(int)$f['id'];}$this->ensureDefaultOutcomeRules($brandId,0,$frameworkId);
        return $this->fetchAll('SELECT * FROM hrms_performance_outcome_rules WHERE brand_id=? AND framework_id=? AND is_active=1 ORDER BY rule_type,sort_order,id',array($brandId,$frameworkId));
    }

    public function resolveOutcomeEligibility($brandId, float $score, int $frameworkId = 0): array
    {
        $rules=$this->listOutcomeRules($brandId,$frameworkId);$out=array();foreach($rules as $r){if($score>=(float)$r['min_score']&&$score<=(float)$r['max_score']){$out[(string)$r['rule_type']]=$r;}}return $out;
    }

    public function saveOutcomeRules($brandId, int $actorId, int $frameworkId, array $rules): array
    {
        $framework = $this->fetchOne('SELECT * FROM hrms_performance_frameworks WHERE brand_id=? AND id=?', array($brandId,$frameworkId));
        if (empty($framework)) { throw new \InvalidArgumentException('PMS framework was not found.'); }
        $scale = (float) ($framework['rating_scale_max'] ?? 10);
        $normalized = array();
        $byType = array();
        foreach ($rules as $index => $r) {
            $type = strtolower(trim((string) ($r['rule_type'] ?? '')));
            if (!in_array($type,array('increment','promotion','esop','pip','training'),true)) { throw new \InvalidArgumentException('Invalid PMS outcome rule type.'); }
            $min = round((float) ($r['min_score'] ?? 0),2); $max = round((float) ($r['max_score'] ?? 0),2);
            if ($min < 0 || $max < $min || $max > $scale) { throw new \InvalidArgumentException('Outcome rule score range must fit the configured rating scale.'); }
            $elig = strtolower(trim((string) ($r['eligibility'] ?? 'consideration')));
            if (!in_array($elig,array('not_eligible','eligible','consideration'),true)) { throw new \InvalidArgumentException('Invalid outcome eligibility value.'); }
            $row = array('rule_type'=>$type,'min_score'=>$min,'max_score'=>$max,'eligibility'=>$elig,'recommended_value'=>$this->nullIfEmpty($r['recommended_value'] ?? ''),'management_quota'=>!empty($r['management_quota'])?1:0,'sort_order'=>(int)($r['sort_order'] ?? ($index+1)),'is_active'=>1);
            if (!isset($byType[$type])) { $byType[$type]=array(); }
            $byType[$type][]=$row; $normalized[]=$row;
        }
        foreach ($byType as $type => $items) {
            usort($items,function($a,$b){return $a['min_score']<=>$b['min_score'];});
            $lastMax = null;
            foreach ($items as $item) {
                if ($lastMax !== null && $item['min_score'] <= $lastMax) { throw new \LogicException('Outcome rule ranges cannot overlap for '.$type.'.'); }
                $lastMax = $item['max_score'];
            }
        }
        $this->executeStatement('UPDATE hrms_performance_outcome_rules SET is_active=0,updated_by_user_id=?,updated_at=? WHERE brand_id=? AND framework_id=?',array($actorId,$this->now(),$brandId,$frameworkId));
        foreach ($normalized as $row) {
            $row += array('brand_id'=>$brandId,'framework_id'=>$frameworkId,'created_by_user_id'=>$actorId,'updated_by_user_id'=>$actorId,'created_at'=>$this->now(),'updated_at'=>$this->now());
            $this->insertRow('hrms_performance_outcome_rules',$row);
        }
        return $this->listOutcomeRules($brandId,$frameworkId);
    }

    private function allowedRecommendationsForEmploymentStage(string $stage): array
    {
        $stage = strtolower(trim($stage));
        if (strpos($stage, 'probation') !== false) {
            return array('confirm_probation','extend_probation','do_not_confirm','training','pip','recognition','other');
        }
        if (strpos($stage, 'intern') !== false) {
            return array('complete_internship','extend_internship','convert_intern','do_not_continue','training','recognition','other');
        }
        if (strpos($stage, 'contract') !== false) {
            return array('contract_renewal','extend_contract','convert_permanent','contract_non_renewal','training','recognition','other');
        }
        return array('increment','promotion','promotion_increment','bonus','role_change','esop','training','pip','recognition','no_action','other');
    }

    private function allowedRecommendationsForReviewType(string $reviewType): array
    {
        $reviewType = strtolower(trim($reviewType));
        if ($reviewType === 'probation') {
            return array('confirm_probation','extend_probation','training','pip','do_not_confirm','other');
        }
        if ($reviewType === 'internship') {
            return array('complete_internship','extend_internship','convert_intern','do_not_continue');
        }
        if ($reviewType === 'contract') {
            return array('contract_renewal','extend_contract','convert_permanent','contract_non_renewal');
        }
        if ($reviewType === 'pip') {
            return array('pip_completed','pip_extend','further_action');
        }
        return array('increment','promotion','promotion_increment','bonus','role_change','esop','training','pip','recognition','no_action','other');
    }

    /**
     * Store type-specific Workbench inputs with the recommendation instead of
     * flattening important workflow data into a display-only comment.
     */
    private function recommendationDetailsJson(string $type, array $payload): ?string
    {
        $details = $payload['recommendation_details'] ?? array();
        if (is_string($details) && trim($details) !== '') {
            $decoded = json_decode($details, true);
            $details = is_array($decoded) ? $decoded : array();
        }
        if (!is_array($details)) { $details = array(); }

        $typeKeys = array(
            'increment' => array('increase_percentage','increase_amount','current_ctc','proposed_ctc'),
            'promotion_increment' => array('increase_percentage','increase_amount','current_ctc','proposed_ctc','current_designation','proposed_designation','department','proposed_department'),
            'promotion' => array('current_designation','proposed_designation','department','proposed_department'),
            'role_change' => array('current_designation','proposed_designation','department','proposed_department'),
            'pip' => array('duration','expectations','review_date','pip_start_date'),
            'training' => array('development_area','proposed_action','target_date'),
            'bonus' => array('bonus_amount','recognition_value'),
            'recognition' => array('bonus_amount','recognition_value'),
            'no_action' => array(),
        );
        $allowed = isset($typeKeys[$type]) ? $typeKeys[$type] : array();
        $clean = array();
        foreach ($allowed as $key) {
            $raw = '';
            if (array_key_exists($key, $payload)) { $raw = trim((string)$payload[$key]); }
            elseif (array_key_exists($key, $details)) { $raw = trim((string)$details[$key]); }
            if ($raw !== '') { $clean[$key] = $raw; }
        }
        $details = $clean;

        $reason = trim((string)($payload['comments'] ?? ''));
        if ($reason === '') { throw new \InvalidArgumentException('Manager justification is required.'); }

        $effectiveDate = $this->optionalDate($payload['effective_date'] ?? '', 'Effective date');
        $this->assertRecommendationNumbers($type, $details);

        if (in_array($type, array('increment','promotion_increment'), true)) {
            if (empty($details['increase_percentage']) && empty($details['increase_amount'])) {
                throw new \InvalidArgumentException('Recommended increase percentage or amount is required.');
            }
            if ($effectiveDate === null) {
                throw new \InvalidArgumentException('Effective date is required for this recommendation.');
            }
        }
        if (in_array($type, array('promotion','role_change','promotion_increment'), true)) {
            if (empty($details['proposed_designation'])) {
                throw new \InvalidArgumentException('Proposed designation is required.');
            }
            if ($type !== 'promotion_increment' && $effectiveDate === null) {
                throw new \InvalidArgumentException('Effective date is required for this recommendation.');
            }
        }
        if ($type === 'pip' && (empty($details['duration']) || empty($details['expectations']) || empty($details['review_date']))) {
            throw new \InvalidArgumentException('PIP duration, expectations and review date are required.');
        }
        if ($type === 'training' && (empty($details['development_area']) || empty($details['proposed_action']) || empty($details['target_date']))) {
            throw new \InvalidArgumentException('Development area, proposed action and target date are required.');
        }
        if (in_array($type, array('bonus','recognition'), true)) {
            $value = trim((string)($payload['recommended_value'] ?? ''));
            if ($value === '' && empty($details['bonus_amount']) && empty($details['recognition_value'])) {
                throw new \InvalidArgumentException('Recognition value or bonus amount is required.');
            }
        }

        return empty($details) ? null : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function assertRecommendationNumbers(string $type, array $details): void
    {
        if (!in_array($type, array('increment','promotion_increment'), true)) { return; }
        if (isset($details['increase_percentage']) && $details['increase_percentage'] !== '') {
            $pct = (float)preg_replace('/[^0-9.+-]/', '', (string)$details['increase_percentage']);
            if (!is_finite($pct) || $pct <= 0 || $pct > 100) {
                throw new \InvalidArgumentException('Recommended increase percentage must be greater than 0 and at most 100.');
            }
        }
        if (isset($details['increase_amount']) && $details['increase_amount'] !== '') {
            $amt = (float)preg_replace('/[^0-9.+-]/', '', (string)$details['increase_amount']);
            if (!is_finite($amt) || $amt <= 0) {
                throw new \InvalidArgumentException('Recommended increase amount must be greater than 0.');
            }
        }
        if (isset($details['current_ctc']) && $details['current_ctc'] !== '') {
            $ctc = (float)preg_replace('/[^0-9.+-]/', '', (string)$details['current_ctc']);
            if (!is_finite($ctc) || $ctc < 0) {
                throw new \InvalidArgumentException('Current CTC is invalid.');
            }
        }
    }

    private function buildRecommendationSummary(string $type, array $details, ?string $effectiveDate, string $existing = ''): string
    {
        $existing = trim($existing);
        if ($existing !== '') { return $existing; }
        $pct = isset($details['increase_percentage']) ? trim((string)$details['increase_percentage']) : '';
        $pct = $pct !== '' ? rtrim($pct, '% ') : '';
        $amt = isset($details['increase_amount']) ? trim((string)$details['increase_amount']) : '';
        $desig = isset($details['proposed_designation']) ? trim((string)$details['proposed_designation']) : '';
        $from = isset($details['current_designation']) ? trim((string)$details['current_designation']) : '';
        $eff = $effectiveDate ? date('d M Y', strtotime($effectiveDate)) : '';
        if ($type === 'increment') {
            if ($pct !== '') { return $pct.'% salary increment'.($eff !== '' ? ' effective '.$eff : ''); }
            if ($amt !== '') { return 'Salary increment of '.$amt.($eff !== '' ? ' effective '.$eff : ''); }
        }
        if ($type === 'promotion' || $type === 'role_change') {
            if ($desig !== '' && $from !== '') { return 'Promotion from '.$from.' to '.$desig.($eff !== '' ? ' effective '.$eff : ''); }
            if ($desig !== '') { return 'Promotion to '.$desig.($eff !== '' ? ' effective '.$eff : ''); }
        }
        if ($type === 'promotion_increment') {
            $bits = array();
            if ($desig !== '') { $bits[] = 'Promotion to '.$desig; }
            if ($pct !== '') { $bits[] = $pct.'% compensation revision'; }
            elseif ($amt !== '') { $bits[] = 'compensation revision of '.$amt; }
            if (!empty($bits)) { return implode(' with ', $bits).($eff !== '' ? ' effective '.$eff : ''); }
        }
        if ($type === 'pip') {
            $dur = isset($details['duration']) ? trim((string)$details['duration']) : '';
            $review = !empty($details['review_date']) ? date('d M Y', strtotime((string)$details['review_date'])) : '';
            return ($dur !== '' ? $dur.' Performance Improvement Plan' : 'Performance Improvement Plan').($review !== '' ? ' with review on '.$review : '');
        }
        if ($type === 'training') {
            $area = isset($details['development_area']) ? trim((string)$details['development_area']) : '';
            $action = isset($details['proposed_action']) ? trim((string)$details['proposed_action']) : '';
            $target = !empty($details['target_date']) ? date('d M Y', strtotime((string)$details['target_date'])) : '';
            $text = $action !== '' ? $action : ($area !== '' ? $area : 'Learning / development plan');
            if ($area !== '' && $action !== '') { $text .= ' ('.$area.')'; }
            return $text.($target !== '' ? ' target completion '.$target : '');
        }
        if ($type === 'bonus' || $type === 'recognition') {
            $bonus = isset($details['bonus_amount']) ? trim((string)$details['bonus_amount']) : '';
            $recog = isset($details['recognition_value']) ? trim((string)$details['recognition_value']) : '';
            if ($bonus !== '' && $recog !== '') { return $recog.' with ₹'.$bonus.' recommended bonus'; }
            if ($bonus !== '') { return 'Performance recognition with ₹'.$bonus.' recommended bonus'; }
            if ($recog !== '') { return 'Recognition: '.$recog.($eff !== '' ? ' effective '.$eff : ''); }
        }
        if ($type === 'no_action') { return 'No change / continue in current role'; }
        return $existing;
    }

    
    /**
     * Compensation readiness for Workbench decisions / execution.
     * Salary baseline and bank payment readiness are separate concerns.
     */
    
    private function formatSalaryRevisionNote(float $previousCtc, float $newCtc, string $effectiveDate, int $structureId, string $userNote = ''): string
    {
        $userNote = trim($userNote);
        // Keep operator evidence, but never leave contradictory test/gross-only revision lines.
        $userNote = preg_replace('/\n?Salary revision applied:.*$/mi', '', $userNote);
        $userNote = trim((string)$userNote);
        $eff = $effectiveDate !== '' ? date('d M Y', strtotime($effectiveDate)) : $effectiveDate;
        $line = 'Salary revision applied: ₹'.number_format($previousCtc, 2, '.', ',').' → ₹'.number_format($newCtc, 2, '.', ',').' effective '.$eff.' (salary structure #'.$structureId.').';
        if ($userNote === '' || strcasecmp($userNote, 'test') === 0) {
            return $line;
        }
        return $userNote."\n".$line;
    }

    /**
     * Authoritative post-execution salary revision summary for Workbench.
     * Prefers persisted salary_revision details, then reconstructs from the created structure.
     */
    public function salaryExecutionSummary($brandId, array $outcome): array
    {
        $outcomeId = (int)($outcome['id'] ?? 0);
        $employeeId = (int)($outcome['employee_id'] ?? 0);
        $details = json_decode((string)($outcome['approved_details_json'] ?? ''), true);
        if (!is_array($details)) { $details = array(); }
        $rev = is_array($details['salary_revision'] ?? null) ? $details['salary_revision'] : array();

        if (empty($rev) && $outcomeId > 0 && $employeeId > 0 && $this->tableExists('hrms_employee_salary_structures')) {
            $created = $this->fetchOne(
                "SELECT * FROM hrms_employee_salary_structures
                 WHERE brand_id=? AND user_id=? AND structure_name LIKE ?
                 ORDER BY id DESC LIMIT 1",
                array($brandId, $employeeId, '%PMS Increment #'.$outcomeId.'%')
            );
            if (!empty($created['id'])) {
                $prev = $this->fetchOne(
                    "SELECT * FROM hrms_employee_salary_structures
                     WHERE brand_id=? AND user_id=? AND id<>? AND effective_from<=?
                     ORDER BY effective_from DESC, id DESC LIMIT 1",
                    array($brandId, $employeeId, (int)$created['id'], (string)($created['effective_from'] ?? date('Y-m-d')))
                );
                $prevCtc = !empty($prev['monthly_ctc']) && (float)$prev['monthly_ctc'] > 0
                    ? (float)$prev['monthly_ctc']
                    : (float)($prev['monthly_gross'] ?? 0);
                $newCtc = !empty($created['monthly_ctc']) && (float)$created['monthly_ctc'] > 0
                    ? (float)$created['monthly_ctc']
                    : (float)($created['monthly_gross'] ?? 0);
                $rev = array(
                    'previous_monthly_ctc' => $prevCtc,
                    'previous_annual_ctc' => round($prevCtc * 12, 2),
                    'previous_salary_structure_id' => (int)($prev['id'] ?? 0),
                    'increase_amount' => round($newCtc - $prevCtc, 2),
                    'increase_percentage' => $prevCtc > 0 ? round((($newCtc - $prevCtc) / $prevCtc) * 100, 2) : (float)($details['increase_percentage'] ?? 0),
                    'new_monthly_ctc' => $newCtc,
                    'new_annual_ctc' => round($newCtc * 12, 2),
                    'salary_structure_id' => (int)$created['id'],
                    'effective_date' => (string)($created['effective_from'] ?? ''),
                    'approval_mode' => (string)($details['approval_mode'] ?? 'percentage'),
                );
            }
        }

        if (empty($rev)) {
            return array('available' => false);
        }

        return array(
            'available' => true,
            'previous_monthly_ctc' => (float)($rev['previous_monthly_ctc'] ?? 0),
            'previous_annual_ctc' => (float)($rev['previous_annual_ctc'] ?? 0),
            'approved_percentage' => (float)($rev['increase_percentage'] ?? 0),
            'increase_amount' => (float)($rev['increase_amount'] ?? 0),
            'new_monthly_ctc' => (float)($rev['new_monthly_ctc'] ?? 0),
            'new_annual_ctc' => (float)($rev['new_annual_ctc'] ?? 0),
            'effective_date' => (string)($rev['effective_date'] ?? ($outcome['effective_date'] ?? '')),
            'salary_structure_id' => (int)($rev['salary_structure_id'] ?? 0),
            'previous_salary_structure_id' => (int)($rev['previous_salary_structure_id'] ?? 0),
            'execution_note' => $this->formatSalaryRevisionNote(
                (float)($rev['previous_monthly_ctc'] ?? 0),
                (float)($rev['new_monthly_ctc'] ?? 0),
                (string)($rev['effective_date'] ?? ($outcome['effective_date'] ?? '')),
                (int)($rev['salary_structure_id'] ?? 0),
                ''
            ),
        );
    }

public function compensationReadiness($brandId, int $employeeId, ?string $effectiveDate = null): array
    {
        $effectiveDate = $effectiveDate !== null && trim($effectiveDate) !== '' ? trim($effectiveDate) : date('Y-m-d');
        $employee = $this->employee($brandId, $employeeId);
        $out = array(
            'employee_id' => $employeeId,
            'employee_name' => (string)($employee['display_name'] ?? ''),
            'salary_status' => 'missing',
            'salary_structure_id' => null,
            'monthly_ctc' => null,
            'annual_ctc' => null,
            'monthly_gross' => null,
            'effective_from' => null,
            'bank_status' => 'missing',
            'bank_label' => null,
            'compensation_execution' => 'blocked',
            'payroll_payment' => 'needs_bank_account',
            'messages' => array(),
            'setup_salary_url' => '#salary-structure?user_id='.(int)$employeeId,
            'open_bank_url' => '#employee-details?id='.(int)$employeeId.'&tab=bank',
        );

        if ($employeeId <= 0 || empty($employee)) {
            $out['messages'][] = 'Employee was not found.';
            return $out;
        }

        if (!$this->tableExists('hrms_employee_salary_structures')) {
            $out['messages'][] = 'Payroll salary structures are not installed.';
            return $out;
        }

        $current = $this->fetchOne(
            "SELECT * FROM hrms_employee_salary_structures
             WHERE brand_id=? AND user_id=? AND status='active'
               AND effective_from<=?
               AND (effective_to IS NULL OR effective_to>=?)
             ORDER BY effective_from DESC, id DESC LIMIT 1",
            array($brandId, $employeeId, $effectiveDate, $effectiveDate)
        );

        $monthlyCtc = null;
        $monthlyGross = null;
        if (!empty($current['id'])) {
            $ctc = (float)($current['monthly_ctc'] ?? 0);
            $gross = (float)($current['monthly_gross'] ?? 0);
            if ($ctc > 0) { $monthlyCtc = round($ctc, 2); }
            if ($gross > 0) { $monthlyGross = round($gross, 2); }
            // Zero / 0.00 is not a valid baseline.
            if ($monthlyCtc !== null || $monthlyGross !== null) {
                $out['salary_status'] = 'active';
                $out['salary_structure_id'] = (int)$current['id'];
                $out['monthly_ctc'] = $monthlyCtc !== null ? $monthlyCtc : $monthlyGross;
                $out['monthly_gross'] = $monthlyGross;
                $out['annual_ctc'] = $out['monthly_ctc'] !== null ? round(((float)$out['monthly_ctc']) * 12, 2) : null;
                $out['effective_from'] = (string)($current['effective_from'] ?? '');
                $out['compensation_execution'] = 'ready';
            } else {
                $out['messages'][] = 'Active salary structure exists but monthly CTC/gross is zero or invalid.';
                $out['messages'][] = 'Salary setup required before this compensation change can be executed.';
            }
            if (!empty($current['payroll_bank_account_id'])) {
                $out['bank_status'] = 'linked';
                $out['bank_label'] = 'Payroll bank account linked on salary structure';
            }
        } else {
            $out['messages'][] = 'Salary setup required before this compensation change can be executed.';
        }

        // Bank accounts are sourced from eFactor (' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.user_bank_accounts), not a local PMS table.
        $bank = $this->employeePayrollBankSnapshot($brandId, $employeeId);
        if (!empty($bank['status'])) {
            $out['bank_status'] = (string)$bank['status'];
            $out['bank_label'] = $bank['label'] ?? $out['bank_label'];
        }

        if ($out['salary_status'] === 'active') {
            if (in_array($out['bank_status'], array('verified','linked','pending'), true)) {
                $out['payroll_payment'] = $out['bank_status'] === 'verified' || $out['bank_status'] === 'linked' ? 'ready' : 'needs_bank_verification';
            } else {
                $out['payroll_payment'] = 'needs_bank_account';
                $out['messages'][] = 'Bank account is missing for payroll disbursement. Compensation revision can still proceed.';
            }
        } else {
            $out['compensation_execution'] = 'blocked';
            $out['payroll_payment'] = $out['bank_status'] === 'missing' ? 'blocked' : 'needs_salary_setup';
        }

        return $out;
    }

    private function employeePayrollBankSnapshot($brandId, int $employeeId): array
    {
        $row = $this->fetchOne(
            "SELECT id, factor_user_id FROM hrms_users WHERE brand_id=? AND id=? LIMIT 1",
            array($brandId, $employeeId)
        );
        $factorUserId = (int)($row['factor_user_id'] ?? 0);
        if ($factorUserId <= 0) {
            return array('status' => 'missing', 'label' => 'No eFactor identity linked for bank lookup');
        }
        try {
            $result = (new \App\Services\HRMS\FactorAssetHttpClient())->bankList(
                $factorUserId,
                \App\Services\HRMS\FactorAssetContext::actorUserId(),
                \App\Services\HRMS\FactorOrganizationKey::id($brandId)
            );
            $accounts = $result['data']['accounts'] ?? array();
            $bank = array();
            if (!empty($result['success']) && is_array($accounts)) {
                foreach ($accounts as $account) {
                    if (!empty($account['is_primary_payroll']) || !empty($account['allow_payroll_credit'])) {
                        $bank = $account;
                        if (!empty($account['is_primary_payroll'])) {
                            break;
                        }
                    }
                }
            }
            if (empty($bank['id'])) {
                return array('status' => 'missing', 'label' => 'No payroll bank account found in eFactor');
            }
            $status = strtolower((string)($bank['verification_status'] ?? 'pending'));
            if ($status === 'verified') { $mapped = 'verified'; }
            elseif ($status === '') { $mapped = 'pending'; }
            else { $mapped = $status; }
            $label = trim((string)($bank['bank_name'] ?? 'Bank'));
            if (!empty($bank['account_number_last4'])) { $label .= ' · •••• '.$bank['account_number_last4']; }
            $label .= ' ('.$mapped.')';
            return array('status' => $mapped === 'verified' ? 'verified' : 'pending', 'label' => $label, 'bank_account_id' => (int)$bank['id']);
        } catch (\Throwable $e) {
            return array('status' => 'unknown', 'label' => 'Bank lookup failed: '.$e->getMessage());
        }
    }

    private function buildApprovedIncrementSummary(array $terms, ?string $effectiveDate, array $readiness = array()): string
    {
        $percent = (float)($terms['percent'] ?? 0);
        $amount = (float)($terms['amount'] ?? 0);
        $eff = $effectiveDate ? date('d M Y', strtotime($effectiveDate)) : '';
        $salaryMissing = empty($readiness['salary_status']) || (string)$readiness['salary_status'] !== 'active';
        $parts = array();
        if ($percent > 0) { $parts[] = rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.').'% salary increment'; }
        elseif ($amount > 0) { $parts[] = 'Salary increment of ₹'.number_format($amount, 2, '.', ','); }
        else { $parts[] = 'Salary increment'; }
        if ($amount > 0 && $percent > 0) {
            $parts[0] .= ' (₹'.number_format($amount, 2, '.', ',').'/month)';
        }
        $text = $parts[0];
        if ($eff !== '') { $text .= ' effective '.$eff; }
        if ($salaryMissing) { $text .= ' — salary setup required before execution'; }
        return $text;
    }

    public function activeSalaryBaseline($brandId, int $employeeId, ?string $effectiveDate = null): array
    {
        $ready = $this->compensationReadiness($brandId, $employeeId, $effectiveDate);
        return array(
            'ready' => (string)($ready['salary_status'] ?? '') === 'active',
            'monthly_ctc' => $ready['monthly_ctc'] ?? null,
            'annual_ctc' => $ready['annual_ctc'] ?? null,
            'monthly_gross' => $ready['monthly_gross'] ?? null,
            'salary_structure_id' => $ready['salary_structure_id'] ?? null,
            'message' => (string)($ready['salary_status'] ?? '') === 'active' ? '' : 'Salary status = MISSING',
        );
    }

public function employeeRecommendationContext($brandId, int $employeeId): array
    {
        $employee = $this->employee($brandId, $employeeId);
        $ctx = array(
            'designation_name' => (string)($employee['designation_name'] ?? ''),
            'department_name' => (string)($employee['department_name'] ?? ''),
            'current_ctc' => null,
            'current_ctc_basis' => null,
        );
        $ready = $this->compensationReadiness($brandId, $employeeId, date('Y-m-d'));
        if ((string)($ready['salary_status'] ?? '') === 'active') {
            $ctx['current_ctc'] = $ready['monthly_ctc'];
            $ctx['current_ctc_basis'] = !empty($ready['monthly_ctc']) ? 'monthly_ctc' : 'monthly_gross';
            $ctx['annual_ctc'] = $ready['annual_ctc'];
            $ctx['salary_status'] = 'active';
        } else {
            $ctx['salary_status'] = 'missing';
            $ctx['current_ctc'] = null;
        }
        $ctx['bank_status'] = $ready['bank_status'] ?? 'missing';
        $ctx['compensation_readiness'] = $ready;
        return $ctx;
    }

    public function activeRecommendationForReview($brandId, int $reviewId): array
    {
        if ($reviewId <= 0) { return array(); }
        return $this->fetchOne(
            "SELECT * FROM hrms_performance_recommendations
             WHERE brand_id=? AND review_id=? AND status='recommended'
             ORDER BY id DESC LIMIT 1",
            array($brandId, $reviewId)
        );
    }

    private function decisionDetailsJson(array $payload, array $recommendation): ?string
    {
        $details = $payload['approved_details'] ?? array();
        if (is_string($details) && trim($details) !== '') {
            $decoded = json_decode($details, true);
            $details = is_array($decoded) ? $decoded : array();
        }
        if (!is_array($details)) { $details = array(); }
        if (empty($details) && !empty($recommendation['details_json'])) {
            $decoded = json_decode((string)$recommendation['details_json'], true);
            if (is_array($decoded)) { $details = $decoded; }
        }
        return empty($details) ? null : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function objectiveStatus(float $progress): string
    {
        if ($progress <= 0.0) {
            return 'not_started';
        }
        if ($progress >= 100.0) {
            return 'completed';
        }
        return 'in_progress';
    }

    private function normalizeProgress(float $progress): float
    {
        if ($progress < 0.0 || $progress > 100.0) {
            throw new \InvalidArgumentException('Objective progress must be between 0 and 100.');
        }
        return round($progress, 2);
    }

    private function requireDate($value, string $label): string
    {
        $date = $this->optionalDate($value, $label);
        if ($date === null) {
            throw new \InvalidArgumentException($label . ' is required.');
        }
        return $date;
    }

    private function optionalDate($value, string $label): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $dt = \DateTime::createFromFormat('Y-m-d', $value);
        if (!$dt || $dt->format('Y-m-d') !== $value) {
            throw new \InvalidArgumentException($label . ' must use YYYY-MM-DD.');
        }
        return $value;
    }

    private function workbenchAuditHistory($brandId, int $recommendationId, int $outcomeId): array
    {
        if (!$this->tableExists('hrms_audit_logs') || ($recommendationId <= 0 && $outcomeId <= 0)) { return array(); }
        $clauses = array();
        $params = array($brandId);
        if ($recommendationId > 0) {
            $clauses[] = "(a.record_table='hrms_performance_recommendations' AND a.record_id=?)";
            $params[] = $recommendationId;
        }
        if ($outcomeId > 0) {
            $clauses[] = "(a.record_table='hrms_performance_outcomes' AND a.record_id=?)";
            $params[] = $outcomeId;
        }
        return $this->fetchAll(
            "SELECT a.action_key,a.old_data,a.new_data,a.created_at,u.display_name AS actor_name
             FROM hrms_audit_logs a
             LEFT JOIN hrms_users u ON u.id=a.user_id AND u.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.module_key='performance' AND (" . implode(' OR ', $clauses) . ")
             ORDER BY a.created_at,a.id LIMIT 100",
            $params
        );
    }

    /** Per-request memo of table presence. This module never creates tables at runtime. */
    private static $tableExistsCache = array();

    private function tableExists(string $table): bool
    {
        if (array_key_exists($table, self::$tableExistsCache)) {
            return self::$tableExistsCache[$table];
        }
        $row = $this->fetchOne(
            'SELECT COUNT(*) total FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',
            array($table)
        );
        return self::$tableExistsCache[$table] = ((int) ($row['total'] ?? 0) > 0);
    }

    /** Resolve many table names with one information_schema query and prime the memo. */
    private function primeTableExists(array $tables): void
    {
        $missing = array();
        foreach ($tables as $table) {
            if (!array_key_exists($table, self::$tableExistsCache)) { $missing[] = (string) $table; }
        }
        if (empty($missing)) { return; }
        $rows = $this->fetchAll(
            'SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (' . implode(',', array_fill(0, count($missing), '?')) . ')',
            $missing
        );
        $found = array();
        foreach ($rows as $row) { $found[strtolower((string) ($row['name'] ?? ''))] = true; }
        foreach ($missing as $table) { self::$tableExistsCache[$table] = isset($found[strtolower($table)]); }
    }

    private function audit($brandId, int $actorId, string $actionKey, string $table, int $recordId, array $oldData, array $newData): void
    {
        if (!$this->tableExists('hrms_audit_logs')) {
            return;
        }
        try {
            $this->insertRow('hrms_audit_logs', array(
                'brand_id' => $brandId,
                'branch_id' => null,
                'user_id' => $actorId > 0 ? $actorId : null,
                'action_key' => $actionKey,
                'module_key' => 'performance',
                'record_table' => $table,
                'record_id' => $recordId > 0 ? $recordId : null,
                'old_data' => !empty($oldData) ? json_encode($oldData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'new_data' => !empty($newData) ? json_encode($newData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'ip_address' => null,
                'user_agent' => null,
                'created_at' => $this->now(),
            ));
        } catch (\Throwable $e) {
            log_message('warning', 'Performance audit write failed: ' . $e->getMessage());
        }
    }
}
