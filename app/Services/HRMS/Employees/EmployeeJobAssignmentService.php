<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\EmployeeBaseModel;

/**
 * Simplified Employee Master assignment contract.
 *
 * hrms_users owns the current branch/department/designation values.
 * hrms_employee_job_assignments preserves effective-dated assignment and
 * reporting-manager history for PMS, Field Operations, Exit and audit.
 * Position and Seat records are deliberately not consulted here.
 *
 * PHP 7.4 compatible.
 */
class EmployeeJobAssignmentService
{
    /** @var EmployeeBaseModel */
    private $base;

    public function __construct(?EmployeeBaseModel $base = null)
    {
        $this->base = $base !== null ? $base : new EmployeeBaseModel();
    }

    public function validateManager($brandId, int $employeeId, int $managerId): array
    {
        if ($managerId <= 0) {
            return array('ok' => true, 'message' => '');
        }
        if ($employeeId > 0 && $employeeId === $managerId) {
            return array('ok' => false, 'message' => 'An employee cannot report to themselves.');
        }

        $manager = $this->base->queryOne(
            "SELECT id FROM hrms_users WHERE brand_id = ? AND id = ? AND user_type = 'employee' AND status = 'active' LIMIT 1",
            array($brandId, $managerId)
        );
        if (empty($manager['id'])) {
            return array('ok' => false, 'message' => 'Reporting Manager must be an active employee in the current brand.');
        }

        if ($employeeId <= 0 || !$this->base->hasTable('hrms_employee_job_assignments')) {
            return array('ok' => true, 'message' => '');
        }

        $visited = array();
        $cursor = $managerId;
        for ($depth = 0; $depth < 250 && $cursor > 0; $depth++) {
            if ($cursor === $employeeId) {
                return array('ok' => false, 'message' => 'Reporting Manager would create a circular reporting chain.');
            }
            if (isset($visited[$cursor])) {
                // The chain above this manager is already circular. The employee
                // being assigned is not part of that cycle, so the hire can proceed.
                break;
            }
            $visited[$cursor] = true;
            $row = $this->base->queryOne(
                "SELECT reports_to_user_id
                 FROM hrms_employee_job_assignments
                 WHERE brand_id = ? AND user_id = ? AND status = 'active'
                 ORDER BY effective_from DESC, id DESC LIMIT 1",
                array($brandId, $cursor)
            );
            $cursor = (int) ($row['reports_to_user_id'] ?? 0);
        }

        return array('ok' => true, 'message' => '');
    }

    public function syncCurrent(
        $brandId,
        int $employeeId,
        array $snapshot,
        string $effectiveDate,
        int $actorEmployeeId = 0,
        string $changeType = 'correction',
        string $sourceModule = 'employee_master.profile',
        string $note = 'Employee Master assignment updated.'
    ): array {
        if (!$this->base->hasTable('hrms_employee_job_assignments')) {
            return array('ok' => false, 'message' => 'Employee assignment history table is not installed.');
        }

        $effectiveDate = trim($effectiveDate);
        if ($effectiveDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveDate)) {
            $effectiveDate = date('Y-m-d');
        }
        if (!in_array($changeType, array('hire', 'transfer', 'promotion', 'manager_change', 'correction'), true)) {
            $changeType = 'correction';
        }

        $managerId = (int) ($snapshot['manager_user_id'] ?? ($snapshot['reports_to_user_id'] ?? 0));
        $managerCheck = $this->validateManager($brandId, $employeeId, $managerId);
        if (empty($managerCheck['ok'])) {
            return $managerCheck;
        }

        $current = $this->base->queryOne(
            "SELECT * FROM hrms_employee_job_assignments
             WHERE brand_id = ? AND user_id = ? AND status = 'active'
             ORDER BY effective_from DESC, id DESC LIMIT 1",
            array($brandId, $employeeId)
        );
        $values = array(
            'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($snapshot['branch_id'] ?? '') ?: null,
            'department_id' => (int) ($snapshot['department_id'] ?? 0) ?: null,
            'designation_id' => (int) ($snapshot['designation_id'] ?? 0) ?: null,
            'reports_to_user_id' => $managerId > 0 ? $managerId : null,
        );

        $same = !empty($current['id'])
            && \App\Services\HRMS\FactorOrganizationKey::id($current['branch_id'] ?? '') === \App\Services\HRMS\FactorOrganizationKey::id($values['branch_id'] ?? '')
            && (int) ($current['department_id'] ?? 0) === (int) ($values['department_id'] ?? 0)
            && (int) ($current['designation_id'] ?? 0) === (int) ($values['designation_id'] ?? 0)
            && (int) ($current['reports_to_user_id'] ?? 0) === (int) ($values['reports_to_user_id'] ?? 0);
        if ($same) {
            return array('ok' => true, 'message' => '', 'assignment_id' => (int) $current['id'], 'changed' => false);
        }

        if (!empty($current['id']) && trim((string) ($current['effective_from'] ?? '')) !== ''
            && $effectiveDate < (string) $current['effective_from']) {
            return array(
                'ok' => false,
                'message' => 'Assignment effective date cannot be before the current assignment start date.',
                'assignment_id' => (int) $current['id'],
                'changed' => false,
            );
        }

        $now = date('Y-m-d H:i:s');
        if (!empty($current['id']) && (string) ($current['effective_from'] ?? '') === $effectiveDate) {
            $ok = $this->base->executeStatementPublic(
                "UPDATE hrms_employee_job_assignments
                 SET branch_id=?, department_id=?, designation_id=?, reports_to_user_id=?, change_type=?,
                     source_module=?, change_note=?, updated_by_user_id=?, updated_at=?
                 WHERE brand_id=? AND id=? LIMIT 1",
                array($values['branch_id'], $values['department_id'], $values['designation_id'],
                    $values['reports_to_user_id'], $changeType, $sourceModule, $note,
                    $actorEmployeeId > 0 ? $actorEmployeeId : null, $now, $brandId, (int) $current['id'])
            );
            return array('ok' => $ok, 'message' => $ok ? '' : 'Unable to update employee assignment history.',
                'assignment_id' => (int) $current['id'], 'changed' => $ok);
        }

        if (!empty($current['id'])) {
            $endDate = date('Y-m-d', strtotime($effectiveDate . ' -1 day'));
            $closed = $this->base->executeStatementPublic(
                "UPDATE hrms_employee_job_assignments
                 SET status='inactive', effective_to=?, updated_by_user_id=?, updated_at=?
                 WHERE brand_id=? AND user_id=? AND status='active'",
                array($endDate, $actorEmployeeId > 0 ? $actorEmployeeId : null, $now, $brandId, $employeeId)
            );
            if (!$closed) {
                return array('ok' => false, 'message' => 'Unable to close the previous employee assignment.',
                    'assignment_id' => (int) $current['id'], 'changed' => false);
            }
        }

        $id = $this->base->insertRowPublic('hrms_employee_job_assignments', array(
            'brand_id' => $brandId,
            'user_id' => $employeeId,
            'branch_id' => $values['branch_id'],
            'department_id' => $values['department_id'],
            'designation_id' => $values['designation_id'],
            'reports_to_user_id' => $values['reports_to_user_id'],
            'effective_from' => $effectiveDate,
            'effective_to' => null,
            'change_type' => $changeType,
            'source_module' => $sourceModule,
            'source_reference_id' => null,
            'change_note' => $note,
            'status' => 'active',
            'created_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));

        return array('ok' => $id > 0, 'message' => $id > 0 ? '' : 'Unable to record employee assignment history.',
            'assignment_id' => $id, 'changed' => $id > 0);
    }
}
