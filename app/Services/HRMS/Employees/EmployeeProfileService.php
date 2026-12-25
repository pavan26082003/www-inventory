<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\Employees\EmployeeBaseModel;

/**
 * Employee create/update/lifecycle via single implementation path.
 * Identity: Factor verify/sync → ERP canonical → HRMS employment.
 * Duplicate name/email/phone on hrms_users are one-way compatibility mirrors only.
 * PHP 7.4 compatible.
 */
class EmployeeProfileService
{
    /** @var HRMSEmployeeModel */
    protected $employees;

    /** @var EmployeeIdentityResolver */
    protected $identity;

    /** @var EmployeeBaseModel */
    protected $base;

    public function __construct(
        ?HRMSEmployeeModel $employees = null,
        ?EmployeeIdentityResolver $identity = null,
        ?EmployeeBaseModel $base = null
    ) {
        $this->employees = $employees !== null ? $employees : new HRMSEmployeeModel();
        $this->identity = $identity !== null ? $identity : new EmployeeIdentityResolver();
        $this->base = $base !== null ? $base : new EmployeeBaseModel();
    }

    /**
     * Idempotent create: brand_id + erp_user_id must not create a second employment row.
     *
     * @param array $data
     * @return array{success:bool,employee_id:int,erp_user_id:int,factor_user_id:int,message:string,created:bool}
     */
    public function createEmployee($brandId, array $data, int $actorEmployeeId = 0, array $options = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return $this->fail('brand_id is required.');
        }

        // Employment is the primary record. Callers that require a verified
        // Factor identity must opt in explicitly; the default is offline-safe.
        $requireVerifiedIdentity = !empty($options['require_verified_identity']);
        $verificationRequested = $requireVerifiedIdentity || !empty($data['verify_factor_identity']);
        $identityStatus = 'unverified';

        if ($verificationRequested) {
            $identity = $this->employees->prepareEfactorEmployeePayload($brandId, $data, 0, $actorEmployeeId);
            if (empty($identity['success'])) {
                return $this->fail((string) ($identity['message'] ?? 'Unable to verify eFactor user.'));
            }
            if (!empty($identity['employee_payload']) && is_array($identity['employee_payload'])) {
                $data = array_merge($data, $identity['employee_payload']);
            }
            // Linking an identity does not provision HRMS application access.
            $data['can_login'] = 0;
            $data['erp_access_required'] = 0;
            $identityStatus = 'verified';
        } else {
            $data = $this->prepareUnverifiedEmployeePayload($data);
        }

        $factorUserId = (int) ($data['factor_user_id'] ?? ($data['efactor_user_id'] ?? 0));
        if ($requireVerifiedIdentity && $factorUserId <= 0) {
            return $this->fail('Please verify an existing eFactor user before saving the employee.');
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($data['branch_id'] ?? '') === '') {
            return $this->fail('Branch is required. Add the company branch in Company settings before creating an employee.');
        }
        if ((int) ($data['department_id'] ?? 0) <= 0) {
            return $this->fail('Department is required.');
        }
        if ((int) ($data['designation_id'] ?? 0) <= 0) {
            return $this->fail('Designation is required.');
        }
        if (trim((string) ($data['joining_date'] ?? '')) === '') {
            return $this->fail('Joining date is required.');
        }
        if (trim((string) ($data['first_name'] ?? '')) === '') {
            return $this->fail('First name is required. Verify the eFactor user or enter the employee first name.');
        }

        $org = $this->identity->assertOrgRefsInBrand($brandId, $data);
        if (empty($org['ok'])) {
            return $this->fail((string) ($org['message'] ?? 'Organization reference is invalid for the current brand.'));
        }

        $managerId = (int) ($data['reporting_manager_id'] ?? ($data['manager_user_id'] ?? 0));
        $assignmentHistory = new EmployeeJobAssignmentService($this->base);
        $managerCheck = $assignmentHistory->validateManager($brandId, 0, $managerId);
        if (empty($managerCheck['ok'])) {
            return $this->fail((string) ($managerCheck['message'] ?? 'Reporting Manager is invalid.'));
        }

        $erpUserId = (int) ($data['external_user_id'] ?? ($data['erp_user_id'] ?? 0));
        if ($erpUserId > 0) {
            $existing = $this->identity->resolveEmployeeByErpUser($brandId, $erpUserId);
            if (!empty($existing['found']) && (int) $existing['employee_id'] > 0) {
                $this->audit($brandId, $actorEmployeeId, 'employee.identity.linked', (int) $existing['employee_id'], array(), array(
                    'employee_id' => (int) $existing['employee_id'],
                    'erp_user_id' => $erpUserId,
                    'idempotent' => true,
                ));
                return array(
                    'success' => true,
                    'employee_id' => (int) $existing['employee_id'],
                    'erp_user_id' => $erpUserId,
                    'factor_user_id' => (int) ($existing['factor_user_id'] ?? ($data['factor_user_id'] ?? 0)),
                    'message' => 'Employee already exists for this ERP identity in the current brand.',
                    'created' => false,
                );
            }
        }

        // HRMS employee + default role + initial job history must commit together.
        // Use the SAME mysqli connection; separate EmployeeBaseModel connections
        // would otherwise be outside this transaction and could not see the row.
        // The brand lock also stops a second click from inserting another row.
        if (!$this->employees->lockEmployeeCreate($brandId)) {
            return $this->fail('Another employee create is still finishing. Wait a moment and try again.');
        }
        $connection = $this->employees->getMysqli();
        try {
            $conflict = $this->employees->findEmployeeCreateConflict($brandId, $data);
            if ((int) ($conflict['employee_id'] ?? 0) > 0) {
                if (!empty($conflict['reuse'])) {
                    $existingId = (int) $conflict['employee_id'];
                    $resolvedExisting = $this->identity->assertEmployeeInBrand($brandId, $existingId);
                    $this->employees->unlockEmployeeCreate($brandId);
                    return array(
                        'success' => true,
                        'employee_id' => $existingId,
                        'erp_user_id' => (int) ($resolvedExisting['erp_user_id'] ?? ($conflict['external_user_id'] ?? 0)),
                        'factor_user_id' => (int) ($resolvedExisting['factor_user_id'] ?? 0),
                        'identity_status' => $identityStatus,
                        'message' => (string) ($conflict['message'] ?? 'This employee was already created.'),
                        'created' => false,
                    );
                }
                $this->employees->unlockEmployeeCreate($brandId);
                return $this->fail((string) ($conflict['message'] ?? 'An employee with these details already exists in this company.'));
            }
        } catch (\Throwable $e) {
            $this->employees->unlockEmployeeCreate($brandId);
            log_message('error', 'Employee create duplicate check failed: ' . $e->getMessage());
            return $this->fail('Unable to check for an existing employee.');
        }
        if (!$this->employees->beginTransaction()) {
            $this->employees->unlockEmployeeCreate($brandId);
            return $this->fail('Unable to start employee onboarding transaction.');
        }
        $employeeId = 0;
        try {
            $employeeId = (int) $this->employees->createEmployee($brandId, $data, $actorEmployeeId);
            if ($employeeId <= 0) {
                throw new \RuntimeException('Unable to create employee. Please check required fields.');
            }
            $transactionAssignments = new EmployeeJobAssignmentService(new EmployeeBaseModel($connection));
            $assignment = $transactionAssignments->syncCurrent(
                $brandId,
                $employeeId,
                array(
                    'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($data['branch_id'] ?? ''),
                    'department_id' => (int) ($data['department_id'] ?? 0),
                    'designation_id' => (int) ($data['designation_id'] ?? 0),
                    'manager_user_id' => $managerId,
                ),
                (string) ($data['joining_date'] ?? date('Y-m-d')),
                $actorEmployeeId,
                'hire',
                'employee_master.create',
                'Initial Employee Master assignment.'
            );
            if (empty($assignment['ok'])) {
                throw new \RuntimeException((string) ($assignment['message'] ?? 'Initial job assignment failed.'));
            }
            $branchAssignments = (new EmployeeBranchAssignmentService(new EmployeeBaseModel($connection)))
                ->shareConnectionTransaction();
            $primarySync = $branchAssignments->syncPrimary(
                $brandId,
                $employeeId,
                \App\Services\HRMS\FactorOrganizationKey::id($data['branch_id'] ?? ''),
                $actorEmployeeId,
                (string) ($data['joining_date'] ?? date('Y-m-d'))
            );
            if (empty($primarySync['ok'])) {
                throw new \RuntimeException((string) ($primarySync['message'] ?? 'Primary branch assignment failed.'));
            }
            if (array_key_exists('additional_branch_ids', $data)) {
                $additionalSync = $branchAssignments->syncAdditional(
                    $brandId,
                    $employeeId,
                    $data['additional_branch_ids'],
                    $actorEmployeeId,
                    (string) ($data['joining_date'] ?? date('Y-m-d'))
                );
                if (empty($additionalSync['ok'])) {
                    throw new \RuntimeException((string) ($additionalSync['message'] ?? 'Additional branch assignment failed.'));
                }
            }
            if (!$this->employees->commitTransaction()) {
                throw new \RuntimeException('Unable to commit employee onboarding transaction.');
            }
        } catch (\Throwable $e) {
            $this->employees->rollbackTransaction();
            $this->employees->unlockEmployeeCreate($brandId);
            log_message('error', 'Employee onboarding transaction rolled back: ' . $e->getMessage());
            return $this->fail('Employee was not created because its initial assignment could not be saved: ' . $e->getMessage());
        }

        $this->employees->unlockEmployeeCreate($brandId);
        $resolved = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
        $this->audit($brandId, $actorEmployeeId, 'employee.created', $employeeId, array(), array(
            'employee_id' => $employeeId,
            'erp_user_id' => (int) ($resolved['erp_user_id'] ?? $erpUserId),
            'factor_user_id' => (int) ($resolved['factor_user_id'] ?? ($data['factor_user_id'] ?? 0)),
            'identity_status' => $identityStatus,
        ));
        if ($identityStatus === 'unverified') {
            $this->audit($brandId, $actorEmployeeId, 'employee.created.unverified_identity', $employeeId, array(), array(
                'employee_id' => $employeeId,
                'identity_status' => 'unverified',
                'factor_user_id' => 0,
                'erp_user_id' => 0,
            ));
        }

        return array(
            'success' => true,
            'employee_id' => $employeeId,
            'erp_user_id' => (int) ($resolved['erp_user_id'] ?? $erpUserId),
            'factor_user_id' => (int) ($resolved['factor_user_id'] ?? ($data['factor_user_id'] ?? 0)),
            'identity_status' => $identityStatus,
            'message' => $identityStatus === 'verified'
                ? 'Employee created successfully with a verified eFactor identity.'
                : 'Employee created successfully without a linked eFactor identity.',
            'created' => true,
        );
    }

    /**
     * HR/Admin-only controller path for linking an existing unverified record.
     * The browser preview is never trusted; identifiers are resolved again here.
     */
    public function linkEfactorIdentity(
        $brandId,
        int $employeeId,
        array $data,
        int $actorEmployeeId = 0
    ): array {
        $before = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
        if (empty($before['found'])) {
            return $this->fail((string) ($before['message'] ?? 'Employee not found in the current brand.'), $employeeId);
        }
        $currentFactorId = (int) ($before['factor_user_id'] ?? ($before['row']['factor_user_id'] ?? 0));
        $confirmReplace = !empty($data['confirm_replace']);
        $requestedFactorId = (int) ($data['factor_user_id'] ?? ($data['efactor_user_id'] ?? 0));
        if ($currentFactorId > 0 && $requestedFactorId > 0
            && $currentFactorId !== $requestedFactorId && !$confirmReplace) {
            return $this->fail('Confirm identity replacement before changing this employee account.', $employeeId);
        }

        $identity = $this->employees->prepareEfactorEmployeePayload(
            $brandId,
            $data,
            $employeeId,
            $actorEmployeeId
        );
        if (empty($identity['success'])) {
            return $this->fail((string) ($identity['message'] ?? 'Unable to verify eFactor user.'), $employeeId);
        }

        $payload = is_array($identity['employee_payload'] ?? null)
            ? $identity['employee_payload']
            : array();
        $factorUserId = (int) ($payload['factor_user_id'] ?? 0);
        if ($factorUserId <= 0) {
            return $this->fail('Verified eFactor identity did not return a canonical Factor User ID.', $employeeId);
        }
        if ($currentFactorId > 0 && $currentFactorId === $factorUserId) {
            $grid = (string) ($identity['factor_user']['grid_id'] ?? '');
            if ($grid !== '' && !$this->employees->fillVerifiedEmployeeGrid($brandId, $employeeId, $factorUserId, $grid)) {
                return $this->fail('Unable to synchronize the verified GRID ID.', $employeeId);
            }
            return array(
                'success' => true,
                'employee_id' => $employeeId,
                'erp_user_id' => (int) ($before['erp_user_id'] ?? ($payload['external_user_id'] ?? 0)),
                'factor_user_id' => $factorUserId,
                'grid_id' => $identity['factor_user']['grid_id'] ?? null,
                'identity_status' => 'verified',
                'factor_verified_at' => (string) ($before['row']['factor_verified_at'] ?? ($payload['factor_verified_at'] ?? '')),
                'message' => 'This employee is already linked to that eFactor account.',
                'created' => false,
            );
        }
        if ($currentFactorId > 0 && !$confirmReplace) {
            return $this->fail('This employee already has a verified eFactor identity. Verify the new account, then confirm the replacement.', $employeeId);
        }
        if ($currentFactorId > 0) {
            if ((int)($before['row']['can_login'] ?? 0) === 1) {
                return $this->fail('Disable local HRMS login before changing the linked Factor account.', $employeeId);
            }
            $payload['allow_replace'] = 1;
            unset($payload['work_email'], $payload['mobile']);
        }
        if (!$this->employees->linkVerifiedEfactorIdentity($brandId, $employeeId, $payload, $actorEmployeeId)) {
            return $this->fail('Unable to save the verified eFactor identity. Factor module grants were not changed.', $employeeId);
        }
        // Relinking is an explicit local identity operation. It resets local can_login
        // in HRMSEmployeeModel::linkVerifiedEfactorIdentity and must NOT revoke
        // the old Factor account's central company/module assignments.
        // Those are reviewed and revoked separately by Factor/Control Center.
        (new EmployeeDigitalAccessService())->markLinked($brandId, $employeeId);

        $after = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
        $this->audit(
            $brandId,
            $actorEmployeeId,
            $currentFactorId > 0 ? 'employee.identity.relinked' : 'employee.identity.linked',
            $employeeId,
            $before['row'] ?? array(),
            array(
                'employee_id' => $employeeId,
                'old_factor_user_id' => $currentFactorId,
                'old_erp_user_id' => (int) ($before['row']['external_user_id'] ?? 0),
                'factor_user_id' => $factorUserId,
                'erp_user_id' => (int) ($after['erp_user_id'] ?? ($payload['external_user_id'] ?? 0)),
                'identity_status' => 'verified',
                'factor_verified_at' => (string) ($payload['factor_verified_at'] ?? ''),
            )
        );

        return array(
            'success' => true,
            'employee_id' => $employeeId,
            'erp_user_id' => (int) ($after['erp_user_id'] ?? ($payload['external_user_id'] ?? 0)),
            'factor_user_id' => $factorUserId,
            'grid_id' => $identity['factor_user']['grid_id'] ?? null,
            'identity_status' => 'verified',
            'factor_verified_at' => (string) ($payload['factor_verified_at'] ?? ''),
            'message' => 'eFactor identity verified and linked successfully.',
            'created' => false,
        );
    }

    /**
     * @param array $data
     * @return array{success:bool,employee_id:int,erp_user_id:int,message:string}
     */
    public function updateEmployee($brandId, int $employeeId, array $data, int $actorEmployeeId = 0): array
    {
        // Identity and application access have dedicated, audited workflows.
        // Never let a general employee-edit request set them directly.
        foreach (array('can_login', 'factor_user_id', 'factor_verified_at', 'external_user_id',
            'erp_user_id', 'external_email', 'main_user_sync_status', 'main_user_sync_error',
            'main_user_synced_at') as $protectedField) {
            unset($data[$protectedField]);
        }
        $check = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
        if (empty($check['found'])) {
            return $this->fail((string) ($check['message'] ?? 'Employee not found in the current brand.'), $employeeId);
        }

        $changedOrg = array_intersect_key($data, array('branch_id' => true, 'department_id' => true, 'designation_id' => true));
        if (!empty($changedOrg)) {
            $orgCandidate = array_merge(
                array(
                    'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($check['row']['branch_id'] ?? ''),
                    'department_id' => (int) ($check['row']['department_id'] ?? 0),
                    'designation_id' => (int) ($check['row']['designation_id'] ?? 0),
                ),
                $changedOrg
            );
            $org = $this->identity->assertOrgRefsInBrand($brandId, $orgCandidate);
            if (empty($org['ok'])) {
                return $this->fail((string) ($org['message'] ?? 'Organization reference is invalid for the current brand.'), $employeeId);
            }
        }
        $placement = $this->activeDepartmentRequired($brandId, $check['row'], $data);
        if ($placement !== '') {
            return $this->fail($placement, $employeeId);
        }

        $nextCode = trim((string) ($data['employee_code'] ?? ''));
        if ($nextCode !== '' && !empty($this->employees->findGlobalEmployeeCode($nextCode, $employeeId)['id'])) {
            return $this->fail('This employee code is already used by another company. Choose a different code.', $employeeId);
        }

        $currentAssignment = $this->currentAssignment($brandId, $employeeId);
        $managerId = array_key_exists('reporting_manager_id', $data)
            ? (int) $data['reporting_manager_id']
            : (array_key_exists('manager_user_id', $data)
                ? (int) $data['manager_user_id']
                : (int) ($currentAssignment['reports_to_user_id'] ?? 0));
        // Pre-flight manager check can use the default connection; the write
        // path below rebinds every writer to the employee transaction connection.
        $managerCheck = (new EmployeeJobAssignmentService($this->base))
            ->validateManager($brandId, $employeeId, $managerId);
        if (empty($managerCheck['ok'])) {
            return $this->fail((string) ($managerCheck['message'] ?? 'Reporting Manager is invalid.'), $employeeId);
        }

        if (!$this->employees->beginTransaction()) {
            return $this->fail('Unable to begin employee update.', $employeeId);
        }
        $connection = $this->employees->getMysqli();
        $sharedBase = new EmployeeBaseModel($connection);
        $assignmentHistory = new EmployeeJobAssignmentService($sharedBase);
        $branchAssignments = (new EmployeeBranchAssignmentService($sharedBase))->shareConnectionTransaction();
        $txnIdentity = new EmployeeIdentityResolver($sharedBase);
        try {
            $ok = $this->employees->updateEmployee($brandId, $employeeId, $data, $actorEmployeeId);
            if (!$ok) {
                throw new \RuntimeException('Unable to update employee.');
            }
            $afterCore = $txnIdentity->assertEmployeeInBrand($brandId, $employeeId);
            if (empty($afterCore['found'])) {
                throw new \RuntimeException('Updated employee could not be verified.');
            }
            $afterBranch = \App\Services\HRMS\FactorOrganizationKey::id($afterCore['row']['branch_id'] ?? '');
            $afterDepartment = (int) ($afterCore['row']['department_id'] ?? 0);
            $afterDesignation = (int) ($afterCore['row']['designation_id'] ?? 0);
            if ($afterBranch === '' || $afterDepartment <= 0 || $afterDesignation <= 0) {
                throw new \RuntimeException('Employee update is missing branch, department, or designation required for assignment history.');
            }
            $assignment = $assignmentHistory->syncCurrent(
                $brandId,
                $employeeId,
                array(
                    'branch_id' => $afterBranch,
                    'department_id' => $afterDepartment,
                    'designation_id' => $afterDesignation,
                    'manager_user_id' => $managerId,
                ),
                (string) ($data['assignment_effective_from'] ?? date('Y-m-d')),
                $actorEmployeeId,
                $this->assignmentChangeType($check['row'] ?? array(), $afterCore['row'] ?? array(), $currentAssignment, $managerId),
                'employee_master.edit',
                trim((string) ($data['assignment_change_note'] ?? 'Employee Master assignment updated.'))
            );
            if (empty($assignment['ok'])) {
                throw new \RuntimeException((string) ($assignment['message'] ?? 'Employee assignment history could not be recorded.'));
            }
            $primarySync = $branchAssignments->syncPrimary(
                $brandId,
                $employeeId,
                $afterBranch,
                $actorEmployeeId,
                (string) ($data['assignment_effective_from'] ?? date('Y-m-d'))
            );
            if (empty($primarySync['ok'])) {
                throw new \RuntimeException((string) ($primarySync['message'] ?? 'Primary branch assignment failed.'));
            }
            if (array_key_exists('additional_branch_ids', $data)) {
                $additionalSync = $branchAssignments->syncAdditional(
                    $brandId,
                    $employeeId,
                    $data['additional_branch_ids'],
                    $actorEmployeeId,
                    (string) ($data['assignment_effective_from'] ?? date('Y-m-d')),
                    $afterBranch
                );
                if (empty($additionalSync['ok'])) {
                    throw new \RuntimeException((string) ($additionalSync['message'] ?? 'Additional branch assignment failed.'));
                }
            }
            if (!$this->employees->commitTransaction()) {
                throw new \RuntimeException('Employee update could not be committed.');
            }
        } catch (\Throwable $error) {
            $this->employees->rollbackTransaction();
            return $this->fail($error->getMessage(), $employeeId);
        }

        $after = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
        $this->audit($brandId, $actorEmployeeId, 'employee.updated', $employeeId, $check['row'], $after['row']);

        return array(
            'success' => true,
            'employee_id' => $employeeId,
            'erp_user_id' => (int) ($after['erp_user_id'] ?? $check['erp_user_id']),
            'message' => 'Employee updated successfully.',
        );
    }

    /**
     * Employment status / lifecycle fields (not Exit/Onboarding workflows).
     *
     * @param array $data
     * @return array{success:bool,employee_id:int,message:string}
     */
    public function updateLifecycle($brandId, int $employeeId, array $data, int $actorEmployeeId = 0): array
    {
        $check = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
        if (empty($check['found'])) {
            return $this->fail((string) ($check['message'] ?? 'Employee not found in the current brand.'), $employeeId);
        }

        $requestedStatus = strtolower(trim((string) ($data['status'] ?? '')));
        $requestedStage = strtolower(trim((string) ($data['employment_stage'] ?? '')));
        if (in_array($requestedStatus, array('resigned', 'terminated', 'exited'), true)
            || in_array($requestedStage, array('notice_period', 'exited', 'terminated'), true)) {
            return $this->fail('Exit-related lifecycle changes must be completed through Exit Management V2.', $employeeId);
        }

        $org = $this->identity->assertOrgRefsInBrand($brandId, $data);
        if (empty($org['ok'])) {
            return $this->fail((string) ($org['message'] ?? 'Organization reference is invalid for the current brand.'), $employeeId);
        }
        $placement = $this->activeDepartmentRequired($brandId, $check['row'], $data);
        if ($placement !== '') {
            return $this->fail($placement, $employeeId);
        }

        $beforeStatus = isset($check['row']['status']) ? (string) $check['row']['status'] : '';
        $ok = $this->employees->updateEmployeeLifecycle($brandId, $employeeId, $data, $actorEmployeeId);
        if (!$ok) {
            return $this->fail('Unable to update employee lifecycle.', $employeeId);
        }

        $after = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
        $afterStatus = isset($after['row']['status']) ? (string) $after['row']['status'] : '';
        $action = ($beforeStatus !== '' && $afterStatus !== '' && $beforeStatus !== $afterStatus)
            ? 'employee.status.changed'
            : 'employee.updated';
        $this->audit($brandId, $actorEmployeeId, $action, $employeeId, $check['row'], $after['row']);

        return array(
            'success' => true,
            'employee_id' => $employeeId,
            'erp_user_id' => (int) ($after['erp_user_id'] ?? $check['erp_user_id']),
            'message' => 'Employee lifecycle updated successfully.',
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function verifyEfactorUser($brandId, array $data, int $employeeId = 0): array
    {
        if ($employeeId > 0) {
            $check = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
            if (empty($check['found'])) {
                return array(
                    'found' => false,
                    'message' => (string) ($check['message'] ?? 'Employee not found in the current brand.'),
                );
            }
        }
        return $this->employees->verifyEfactorUser($brandId, $data, $employeeId);
    }

    /**
     * Shared identity for directory/details via ERP layer (not Factor per-row).
     *
     * @return array
     */
    public function getCanonicalIdentity($brandId, int $employeeId): array
    {
        return $this->identity->resolveErpUserByEmployee($brandId, $employeeId);
    }

    /**
     * @param array<string,mixed> $existing
     * @param array<string,mixed> $data
     */
    private function activeDepartmentRequired($brandId, array $existing, array $data): string
    {
        $requested = strtolower(trim((string) ($data['status'] ?? '')));
        if ($requested !== 'active' || strtolower((string) ($existing['status'] ?? '')) === 'active') {
            return '';
        }
        $departmentId = array_key_exists('department_id', $data)
            ? (int) $data['department_id']
            : (int) ($existing['department_id'] ?? 0);
        if ($departmentId <= 0) {
            return '';
        }
        $department = $this->base->queryOne(
            "SELECT id FROM hrms_departments WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($departmentId, $brandId)
        );
        if (empty($department['id'])) {
            return 'Activate the department before activating this employee.';
        }
        return '';
    }

    private function currentAssignment($brandId, int $employeeId): array
    {
        if (!$this->base->hasTable('hrms_employee_job_assignments')) {
            return array();
        }
        return $this->base->queryOne(
            "SELECT * FROM hrms_employee_job_assignments
             WHERE brand_id = ? AND user_id = ? AND status = 'active'
             ORDER BY effective_from DESC, id DESC LIMIT 1",
            array($brandId, $employeeId)
        );
    }

    private function assignmentChangeType(array $before, array $after, array $assignment, int $managerId): string
    {
        if ((int) ($before['designation_id'] ?? 0) !== (int) ($after['designation_id'] ?? 0)) {
            return 'promotion';
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($before['branch_id'] ?? '') !== \App\Services\HRMS\FactorOrganizationKey::id($after['branch_id'] ?? '')
            || (int) ($before['department_id'] ?? 0) !== (int) ($after['department_id'] ?? 0)) {
            return 'transfer';
        }
        if ((int) ($assignment['reports_to_user_id'] ?? 0) !== $managerId) {
            return 'manager_change';
        }
        return 'correction';
    }

    /**
     * Remove every browser-supplied identity link when manual creation is
     * intentionally unverified. Contact values remain normal HRMS employee
     * data, but no Factor or ERP identity is fabricated.
     */
    private function prepareUnverifiedEmployeePayload(array $data): array
    {
        $email = strtolower(trim((string) ($data['efactor_email'] ?? '')));
        $mobile = trim((string) ($data['efactor_mobile'] ?? ''));

        if (empty($data['work_email']) && $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $data['work_email'] = $email;
        }
        if (empty($data['mobile']) && $mobile !== '') {
            $data['mobile'] = $mobile;
        }

        foreach (array(
            'factor_user_id', 'efactor_user_id', 'external_user_id', 'erp_user_id',
            'external_email', 'factor_verified_at', 'main_user_sync_status',
            'main_user_sync_error', 'main_user_synced_at',
        ) as $field) {
            unset($data[$field]);
        }

        $data['can_login'] = 0;
        $data['erp_access_required'] = 0;

        return $data;
    }

    /**
     * @param string $message
     * @param int $employeeId
     * @return array
     */
    private function fail(string $message, int $employeeId = 0): array
    {
        return array(
            'success' => false,
            'employee_id' => (int) $employeeId,
            'erp_user_id' => 0,
            'factor_user_id' => 0,
            'message' => $message,
            'created' => false,
        );
    }

    /**
     * @param mixed $oldData
     * @param mixed $newData
     */
    private function audit($brandId, int $actorEmployeeId, string $actionKey, int $recordId, $oldData, $newData): void
    {
        try {
            $this->base->addAuditLog(array(
                'brand_id' => $brandId,
                'user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
                'action_key' => $actionKey,
                'module_key' => 'employees',
                'record_table' => 'hrms_users',
                'record_id' => $recordId,
                'old_data' => $oldData,
                'new_data' => $newData,
            ));
        } catch (\Throwable $e) {
            // Audit must not break primary mutation.
        }
    }
}
