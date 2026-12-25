<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\Employees\EmployeeBaseModel;

/**
 * Employee Master-owned Recruitment conversion contract.
 * Recruitment supplies an immutable Branch -> Department -> Designation
 * placement. Position/seat planning is intentionally not consulted.
 * PHP 7.4 compatible.
 */
class RecruitmentEmployeeHandoffService
{
    public function createEmployeeFromRecruitment($brandId, array $payload, int $actorEmployeeId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $factorUserId = (int) ($payload['factor_user_id'] ?? 0);
        $erpUserId = (int) ($payload['erp_user_id'] ?? 0);
        $candidateId = (int) ($payload['candidate_id'] ?? 0);
        $onboardingId = (int) ($payload['onboarding_id'] ?? 0);
        $handoffId = (int) ($payload['handoff_id'] ?? 0);
        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($payload['branch_id'] ?? '');
        $departmentId = (int) ($payload['department_id'] ?? 0);
        $designationId = (int) ($payload['designation_id'] ?? 0);
        $reportingManagerId = (int) ($payload['reporting_manager_user_id'] ?? ($payload['reporting_manager_id'] ?? 0));
        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $candidateId <= 0 || \App\Services\HRMS\FactorOrganizationKey::id($branchId) === ''
            || $departmentId <= 0 || $designationId <= 0
            || $onboardingId <= 0 || $handoffId <= 0
            || !preg_match('/^[a-f0-9]{64}$/', $idempotencyKey)) {
            return $this->fail('The Recruitment handoff payload is incomplete.');
        }

        $employees = new HRMSEmployeeModel();
        $db = $employees->getMysqli();
        $base = new EmployeeBaseModel($db);
        $identity = new EmployeeIdentityResolver($base);

        $org = $identity->assertOrgRefsInBrand($brandId, array(
            'branch_id' => $branchId,
            'department_id' => $departmentId,
            'designation_id' => $designationId,
        ));
        if (empty($org['ok'])) {
            return $this->fail((string) ($org['message'] ?? 'Employee Master rejected the workforce dimensions.'));
        }

        if ($erpUserId > 0) {
            $resolved = $identity->resolveEmployeeByErpUser($brandId, $erpUserId);
            if (!empty($resolved['found'])) {
                return $this->existingResultOrConflict($base, $brandId, (int) $resolved['employee_id'], $candidateId, $branchId, $departmentId, $designationId, $reportingManagerId, 'ERP identity');
            }
        }

        $candidateEmployee = $base->queryOne(
            "SELECT id FROM hrms_users
             WHERE brand_id = ? AND user_type = 'employee' AND recruited_from_candidate_id = ?
             ORDER BY id ASC LIMIT 1",
            array($brandId, $candidateId)
        );
        if (!empty($candidateEmployee['id'])) {
            return $this->existingResultOrConflict($base, $brandId, (int) $candidateEmployee['id'], $candidateId, $branchId, $departmentId, $designationId, $reportingManagerId, 'Recruitment candidate');
        }

        $employeePayload = array_merge($payload, array(
            'factor_user_id' => $factorUserId > 0 ? $factorUserId : $erpUserId,
            'efactor_user_id' => $factorUserId > 0 ? $factorUserId : $erpUserId,
            'erp_user_id' => $erpUserId,
            'branch_id' => $branchId,
            'department_id' => $departmentId,
            'designation_id' => $designationId,
            'reporting_manager_id' => $reportingManagerId,
            'recruited_from_candidate_id' => $candidateId,
            'status' => 'active',
            'can_login' => 0,
            'erp_access_required' => 0,
        ));

        $profile = new EmployeeProfileService($employees, $identity, $base);
        try {
            $employees->beginTransaction();
            $created = $profile->createEmployee($brandId, $employeePayload, $actorEmployeeId, array(
                'require_verified_identity' => ($factorUserId > 0 && $erpUserId > 0),
            ));
            if (empty($created['success']) || (int) ($created['employee_id'] ?? 0) <= 0) {
                throw new \RuntimeException((string) ($created['message'] ?? 'Employee Master creation failed.'));
            }
            if (empty($created['created'])) {
                throw new \RuntimeException('Employee Master refused an ambiguous duplicate identity handoff.');
            }
            $assignment = $this->assertCurrentAssignment(
                $base,
                $brandId,
                (int) $created['employee_id'],
                $branchId,
                $departmentId,
                $designationId,
                $reportingManagerId
            );
            $employees->commitTransaction();
            return array(
                'success' => true,
                'employee_id' => (int) $created['employee_id'],
                'factor_user_id' => (int) ($created['factor_user_id'] ?? $factorUserId),
                'erp_user_id' => (int) ($created['erp_user_id'] ?? $erpUserId),
                'assignment_id' => (int) $assignment['id'],
                'created' => true,
                'idempotent' => false,
                'identity_status' => (string) ($created['identity_status'] ?? 'unverified'),
                'message' => 'Employee Master created the employee using the approved Branch, Department and Designation. Digital access can be managed separately.',
            );
        } catch (\Throwable $e) {
            $employees->rollbackTransaction();
            log_message('error', 'Employee Master Recruitment handoff failed: ' . $e->getMessage());
            return $this->fail('Employee Master could not complete the governed employee handoff.');
        }
    }

    private function existingResultOrConflict(EmployeeBaseModel $base, $brandId, int $employeeId, int $candidateId, $branchId, int $departmentId, int $designationId, int $reportingManagerId, string $source): array
    {
        $row = $base->queryOne(
            'SELECT id,recruited_from_candidate_id,branch_id,department_id,designation_id,factor_user_id FROM hrms_users WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $employeeId)
        );
        $same = !empty($row)
            && (int) ($row['recruited_from_candidate_id'] ?? 0) === $candidateId
            && \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? '') === $branchId
            && (int) ($row['department_id'] ?? 0) === $departmentId
            && (int) ($row['designation_id'] ?? 0) === $designationId;
        if (!$same) {
            return $this->fail('The ' . $source . ' is already linked to a different employee placement.');
        }
        try {
            $assignment = $this->assertCurrentAssignment(
                $base,
                $brandId,
                $employeeId,
                $branchId,
                $departmentId,
                $designationId,
                $reportingManagerId
            );
        } catch (\Throwable $e) {
            return $this->fail('The ' . $source . ' is already linked, but its current Employee Master assignment does not match this Recruitment handoff.');
        }
        return array(
            'success' => true,
            'employee_id' => $employeeId,
            'factor_user_id' => (int) ($row['factor_user_id'] ?? 0),
            'erp_user_id' => (int) ($row['external_user_id'] ?? 0),
            'assignment_id' => (int) $assignment['id'],
            'created' => false,
            'idempotent' => true,
            'identity_status' => (int) ($row['factor_user_id'] ?? 0) > 0 ? 'verified' : 'unverified',
            'message' => 'Employee Master already completed this Recruitment handoff.',
        );
    }

    private function assertCurrentAssignment(EmployeeBaseModel $base, $brandId, int $employeeId, $branchId, int $departmentId, int $designationId, int $reportingManagerId): array
    {
        if (!$base->hasTable('hrms_employee_job_assignments')) {
            throw new \RuntimeException('Employee assignment history is not installed.');
        }
        $assignment = $base->queryOne(
            "SELECT id,branch_id,department_id,designation_id,reports_to_user_id
             FROM hrms_employee_job_assignments
             WHERE brand_id = ? AND user_id = ? AND status = 'active'
             ORDER BY effective_from DESC, id DESC LIMIT 1",
            array($brandId, $employeeId)
        );
        $matches = !empty($assignment['id'])
            && \App\Services\HRMS\FactorOrganizationKey::id($assignment['branch_id'] ?? '') === $branchId
            && (int) ($assignment['department_id'] ?? 0) === $departmentId
            && (int) ($assignment['designation_id'] ?? 0) === $designationId
            && (int) ($assignment['reports_to_user_id'] ?? 0) === $reportingManagerId;
        if (!$matches) {
            throw new \RuntimeException('Employee assignment history does not match the Recruitment placement.');
        }
        return $assignment;
    }

    private function fail(string $message): array
    {
        return array(
            'success' => false,
            'employee_id' => 0,
            'factor_user_id' => 0,
            'erp_user_id' => 0,
            'assignment_id' => 0,
            'created' => false,
            'idempotent' => false,
            'message' => $message,
        );
    }
}
