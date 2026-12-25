<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\HRMSBaseModel;

/**
 * Employee Master-owned handoff used when Exit completes a governed case.
 *
 * The employee lifecycle row and any active job assignment are changed
 * on one database connection and in one transaction. Exit remains the workflow
 * owner; this service is the only cutover boundary allowed to mutate Employee
 * Master state for an Exit completion.
 *
 * PHP 7.4 compatible.
 */
class ExitEmployeeHandoffService extends HRMSBaseModel
{
    public function completeExit(
        $brandId,
        int $employeeId,
        int $actorEmployeeId,
        string $lastWorkingDate,
        int $exitRecordId,
        string $exitType = 'resignation',
        bool $manageTransaction = true
    ): array {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0 || $exitRecordId <= 0) {
            return $this->fail('Employee Master rejected an incomplete Exit handoff.');
        }

        $timestamp = strtotime($lastWorkingDate);
        if (!$timestamp) {
            return $this->fail('Employee Master rejected the invalid last working date.');
        }
        $lastWorkingDate = date('Y-m-d', $timestamp);

        $employee = $this->fetchOne(
            "SELECT * FROM hrms_users WHERE brand_id = ? AND id = ? AND user_type = 'employee' LIMIT 1",
            array($brandId, $employeeId)
        );
        if (empty($employee)) {
            return $this->fail('Employee Master could not find the employee in the current brand.');
        }

        $now = date('Y-m-d H:i:s');
        $employeeStatus = $this->employeeStatusForExitType($exitType);
        $employeeUpdate = array(
            'status' => $employeeStatus,
            'updated_at' => $now,
        );
        if ($this->columnExists('hrms_users', 'employment_stage')) {
            $employeeUpdate['employment_stage'] = 'exited';
        }
        if ($this->columnExists('hrms_users', 'can_login')) {
            $employeeUpdate['can_login'] = 0;
        }
        if ($this->columnExists('hrms_users', 'exit_date')) {
            $employeeUpdate['exit_date'] = $lastWorkingDate;
        }

        $assignments = array();
        try {
            if ($manageTransaction) {
                $this->beginTransaction();
            }
            if ($this->tableExists('hrms_employee_job_assignments')) {
                $assignments = $this->fetchAll(
                    "SELECT * FROM hrms_employee_job_assignments
                     WHERE brand_id = ? AND user_id = ? AND status = 'active'
                     FOR UPDATE",
                    array($brandId, $employeeId)
                );
                foreach ($assignments as $assignment) {
                    $effectiveFrom = trim((string) ($assignment['effective_from'] ?? ''));
                    if ($effectiveFrom !== '' && $lastWorkingDate < $effectiveFrom) {
                        throw new \InvalidArgumentException('Employee Master rejected a last working date before the active assignment began.');
                    }
                }
            }
            if (!$this->updateRows('hrms_users', $employeeUpdate, array('id' => $employeeId, 'brand_id' => $brandId))) {
                throw new \RuntimeException('Employee lifecycle update failed.');
            }

            if ($this->tableExists('hrms_employee_employment_periods')) {
                $this->executeStatement(
                    "UPDATE hrms_employee_employment_periods SET exit_date=?,employment_stage='exited',status='closed',updated_at=?
                     WHERE brand_id=? AND user_id=? AND status='active'",
                    array($lastWorkingDate, $now, $brandId, $employeeId)
                );
            }

            foreach ($assignments as $assignment) {
                $assignmentId = (int) ($assignment['id'] ?? 0);
                if ($assignmentId <= 0 || !$this->updateRows('hrms_employee_job_assignments', array(
                    'status' => 'inactive',
                    'effective_to' => $lastWorkingDate,
                    'change_note' => 'Employee exit completed by Exit Management case #' . $exitRecordId . '.',
                    'source_module' => 'exit_management_v2',
                    'source_reference_id' => $exitRecordId,
                    'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
                    'updated_at' => $now,
                ), array('id' => $assignmentId, 'brand_id' => $brandId))) {
                    throw new \RuntimeException('Employee assignment release failed.');
                }

                $this->addAuditLog(array(
                    'brand_id' => $brandId,
                    'user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
                    'action_key' => 'employee.job_assignment_ended',
                    'module_key' => 'employees.assignments',
                    'record_table' => 'hrms_employee_job_assignments',
                    'record_id' => $assignmentId,
                    'old_data' => $assignment,
                    'new_data' => array(
                        'status' => 'inactive',
                        'effective_to' => $lastWorkingDate,
                        'source_module' => 'exit_management_v2',
                        'source_reference_id' => $exitRecordId,
                    ),
                ));
            }

            $this->addAuditLog(array(
                'brand_id' => $brandId,
                'user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
                'action_key' => 'employee.lifecycle.exited',
                'module_key' => 'employees',
                'record_table' => 'hrms_users',
                'record_id' => $employeeId,
                'old_data' => $employee,
                'new_data' => array_merge($employeeUpdate, array(
                    'source_type' => 'exit_record',
                    'source_id' => $exitRecordId,
                )),
            ));

            if ($manageTransaction) {
                $this->commitTransaction();
            }
        } catch (\Throwable $e) {
            if ($manageTransaction) {
                $this->rollbackTransaction();
            }
            log_message('error', 'Employee Master Exit handoff failed: ' . $e->getMessage());
            return $this->fail('Employee Master could not complete the governed Exit handoff.');
        }

        return array(
            'success' => true,
            'employee_id' => $employeeId,
            'released_assignment_ids' => array_map(function (array $row): int {
                return (int) ($row['id'] ?? 0);
            }, $assignments),
            'message' => 'Employee Master completed the employee lifecycle handoff.',
            'employee_status' => $employeeStatus,
        );
    }

    private function employeeStatusForExitType(string $exitType): string
    {
        $exitType = strtolower(trim($exitType));
        $map = array(
            'resignation' => 'resigned',
            'termination' => 'terminated',
            'management_separation' => 'terminated',
            'retirement' => 'retired',
            'contract_end' => 'contract_completed',
            'contract_completion' => 'contract_completed',
            'internship_end' => 'internship_completed',
            'internship_completion' => 'internship_completed',
            'absconding' => 'separated_absconding',
            'mutual_separation' => 'mutually_separated',
            'death_in_service' => 'deceased',
            'redundancy' => 'terminated',
            // Administrative correction closes an erroneously active employment record
            // without misclassifying the employee as resigned or terminated.
            'administrative_correction' => 'inactive',
        );
        if (!isset($map[$exitType])) {
            throw new \InvalidArgumentException('Employee Master does not have an approved status mapping for this Exit type.');
        }
        return $map[$exitType];
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            array($table)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            array($table, $column)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    private function fail(string $message): array
    {
        return array('success' => false, 'employee_id' => 0, 'released_assignment_ids' => array(), 'message' => $message);
    }
}
