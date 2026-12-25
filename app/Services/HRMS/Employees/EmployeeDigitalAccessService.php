<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\HRMSBaseModel;
use App\Services\HRMS\Authorization\FactorApiV1Client;
use App\Services\HRMS\Employees\FactorHrmsModuleEligibilityService;

/** Employment, Factor identity and application access are independent. */
class EmployeeDigitalAccessService extends HRMSBaseModel
{
    public function employee($brandId, int $employeeId): array
    {
        return $this->fetchOne(
            "SELECT * FROM hrms_users WHERE id=? AND brand_id=? AND user_type='employee' LIMIT 1",
            array($employeeId, $brandId)
        );
    }

    public function status($brandId, int $employeeId): array
    {
        $employee = $this->employee($brandId, $employeeId);
        if (!$employee) { return array(); }
        $factorId = (int) ($employee['factor_user_id'] ?? 0);
        $invitation = $this->invitation($brandId, $employeeId);
        $linked = $factorId > 0 && !empty($employee['factor_verified_at']);
        $effectiveRole = $this->fetchOne(
            "SELECT r.role_key FROM hrms_user_roles ur JOIN hrms_roles r ON r.id=ur.role_id
             WHERE ur.brand_id=? AND ur.user_id=? AND ur.status='active' AND ur.is_primary=1 AND r.status='active'
             ORDER BY " . \App\Models\HRMS\HRMSBaseModel::effectivePrimaryRankSql('r.role_key') . ", ur.id DESC LIMIT 1",
            array($brandId, $employeeId)
        );
        $roleKey = strtolower((string) ($effectiveRole['role_key'] ?? ''));
        $hr = in_array($roleKey, array('hr', 'hr_manager', 'human_resources'), true);
        $manager = in_array($roleKey, array('manager', 'department_manager'), true);
        $localLogin = (int) ($employee['can_login'] ?? 0) === 1;
        $localRoleValid = $roleKey !== '';
        $accessLevel = $hr ? 'hr' : ($manager ? 'manager' : 'employee');
        $hrmsAccessStatus = !$localLogin ? 'no_access' : ($hr ? 'hr' : ($manager ? 'manager' : 'employee_self_service'));
        $central = $this->centralAccessSnapshot($brandId, $employee);
        $effective = $this->effectiveAccessLabel($linked, $localLogin && $localRoleValid
            && strtolower((string)($employee['status']??''))==='active', $central);
        if ($localLogin && !$localRoleValid) {
            $effective = array('code'=>'local_role_missing','label'=>'HRMS role needs review');
        }
        $enabledMeta = $this->latestAccessEnableMeta($brandId, $employeeId);
        return array(
            'employee_id' => $employeeId,
            'employment_status' => (string) ($employee['status'] ?? ''),
            'identity_status' => $linked ? 'linked' : (!empty($invitation['status']) ? (string) $invitation['status'] : 'not_linked'),
            'hrms_access_status' => $hrmsAccessStatus,
            'access_level' => $accessLevel,
            'local_login_enabled' => $localLogin,
            'local_role_valid' => $localRoleValid,
            'central_access' => $central,
            'effective_status' => $effective['code'],
            'effective_status_label' => $effective['label'],
            'last_login_at' => (string) ($employee['last_login_at'] ?? ''),
            'enabled_by_user_id' => (int) ($enabledMeta['user_id'] ?? 0),
            'enabled_by_name' => (string) ($enabledMeta['name'] ?? ''),
            'enabled_on' => (string) ($enabledMeta['created_at'] ?? ''),
            'invitation' => $invitation,
        );
    }

    /**
     * Lightweight Factor HRMS grant/subscription check for display.
     * Does not mutate Factor data.
     *
     * @return array{ok:bool,state:string,detail:string}
     */
    private function centralAccessSnapshot($brandId, array $employee): array
    {
        $targetId = (int) ($employee['factor_user_id'] ?? 0);
        if ($targetId <= 0 || empty($employee['factor_verified_at'])) {
            return array('ok' => false, 'state' => 'unlinked', 'detail' => 'Link an E-Factor account first.');
        }
        $client = new FactorApiV1Client();
        $brand = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $branch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? '');
        if ($brand === '' || $branch === '') {
            return array('ok' => false, 'state' => 'invalid_scope', 'detail' => 'A valid employee company and branch are required.');
        }
        $membership = $client->membership($targetId, $brand);
        if (empty($membership['ok'])) {
            $code = (string) ($membership['reason_code'] ?? '');
            $message = (string) ($membership['message'] ?? '');
            $state = $code === 'FACTOR_UNAVAILABLE' ? 'unavailable'
                : ($message === 'Membership not found.' ? 'membership_missing' : 'membership_inactive');
            return array('ok' => false, 'state' => $state,
                'detail' => $state === 'membership_missing' ? 'Company membership is not yet established.'
                    : ($state === 'unavailable' ? 'Factor verification is unavailable.' : 'Membership requires administrator review.'));
        }
        // Module access is the active user_module_access grant.
        $decision = $client->authorize($targetId, $brand, $branch, 'hrms');
        if (!empty($decision['allowed'])) {
            return array('ok' => true, 'state' => 'active', 'detail' => 'Factor HRMS authorization is active.');
        }
        $code = (string) ($decision['reason_code'] ?? 'AUTHORIZATION_FAILED');
        if ($code === 'MODULE_NOT_ASSIGNED') {
            return array('ok' => false, 'state' => 'grant_missing', 'detail' => 'HRMS module assignment is not yet active.');
        }
        return array('ok' => false, 'state' => $code === 'FACTOR_UNAVAILABLE' ? 'unavailable' : 'central_denied',
            'reason_code' => $code, 'detail' => 'Factor HRMS authorization: ' . $code);
    }

    /**
     * @return array{code:string,label:string}
     */
    private function effectiveAccessLabel(bool $linked, bool $localLogin, array $central): array
    {
        if (!$linked) {
            return array('code' => 'not_linked', 'label' => 'Not enabled');
        }
        $centralOk = !empty($central['ok']);
        $centralState = (string) ($central['state'] ?? '');
        if ($localLogin && !$centralOk && in_array($centralState, array('central_unavailable', 'membership_inactive', 'grant_missing', 'unavailable'), true)) {
            return array('code' => 'central_unavailable', 'label' => 'Central access unavailable');
        }
        if (!$localLogin) {
            return array('code' => 'login_disabled', 'label' => 'HRMS login disabled');
        }
        if ($centralOk) {
            return array('code' => 'enabled', 'label' => 'Enabled');
        }
        return array('code' => 'not_enabled', 'label' => 'Not enabled');
    }

    /**
     * @return array{user_id?:int,name?:string,created_at?:string}
     */
    private function latestAccessEnableMeta($brandId, int $employeeId): array
    {
        $auditTable = $this->tableName('audit_logs');
        $usersTable = $this->tableName('users');
        $row = $this->fetchOne(
            "SELECT a.user_id, a.created_at,
                    TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) AS actor_name,
                    COALESCE(NULLIF(u.display_name,''), '') AS display_name
             FROM {$auditTable} a
             LEFT JOIN {$usersTable} u ON u.id = a.user_id
             WHERE a.brand_id=? AND a.record_table='hrms_users' AND a.record_id=?
               AND a.action_key IN ('employee.access.enabled','employee.access.reinstated')
             ORDER BY a.id DESC LIMIT 1",
            array($brandId, $employeeId)
        );
        if (!$row) {
            return array();
        }
        $name = trim((string) (($row['display_name'] ?? '') !== '' ? $row['display_name'] : ($row['actor_name'] ?? '')));
        return array(
            'user_id' => (int) ($row['user_id'] ?? 0),
            'name' => $name !== '' ? $name : ('User #' . (int) ($row['user_id'] ?? 0)),
            'created_at' => (string) ($row['created_at'] ?? ''),
        );
    }

    public function invitation($brandId, int $employeeId): array
    {
        if (!$this->hasInvitationTable()) { return array(); }
        return $this->fetchOne(
            'SELECT status,invitation_email,sent_at,sent_by_user_id,resend_count,last_sent_at,linked_at
             FROM hrms_employee_invitations WHERE brand_id=? AND employee_id=? LIMIT 1',
            array($brandId, $employeeId)
        );
    }

    public function invitationStorageAvailable(): bool
    {
        return $this->hasInvitationTable();
    }

    public function recordInvitation($brandId, int $employeeId, string $email, int $actorId): array
    {
        if (!$this->hasInvitationTable()) { throw new \RuntimeException('Employee invitation storage is not installed.'); }
        if (!$this->employee($brandId, $employeeId)) { throw new \InvalidArgumentException('Employee was not found in this company.'); }
        $before = $this->invitation($brandId, $employeeId);
        $now = $this->now();
        $status = $before ? 'resent' : 'sent';
        if ($before) {
            $ok = $this->updateRows('hrms_employee_invitations', array(
                'status' => $status,
                'invitation_email' => $email,
                'resend_count' => (int) ($before['resend_count'] ?? 0) + 1,
                'last_sent_at' => $now,
                'sent_by_user_id' => $actorId > 0 ? $actorId : null,
                'updated_at' => $now,
            ), array('brand_id' => $brandId, 'employee_id' => $employeeId));
        } else {
            $ok = $this->insertRow('hrms_employee_invitations', array(
                'brand_id' => $brandId,
                'employee_id' => $employeeId,
                'status' => $status,
                'invitation_email' => $email,
                'sent_at' => $now,
                'sent_by_user_id' => $actorId > 0 ? $actorId : null,
                'resend_count' => 0,
                'last_sent_at' => $now,
                'created_at' => $now,
            )) > 0;
        }
        if (!$ok) { throw new \RuntimeException('Unable to record the employee invitation.'); }
        $this->audit($brandId, $employeeId, $actorId, $before ? 'employee.invitation.resent' : 'employee.invitation.sent', $before, $this->invitation($brandId, $employeeId));
        return $this->status($brandId, $employeeId);
    }

    /** Explicitly save only missing employee contact fields for a registration invitation. */
    public function saveMissingInvitationContacts($brandId, int $employeeId, string $email, string $mobile, int $actorId): array
    {
        $employee = $this->employee($brandId, $employeeId);
        if (!$employee) { throw new \InvalidArgumentException('Employee not found in this company.'); }
        $email = strtolower(trim($email));
        $mobile = trim($mobile);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) preg_replace('/\D+/', '', $mobile)) < 8) {
            throw new \InvalidArgumentException('A valid email and mobile number are required.');
        }
        $storedEmail = strtolower(trim((string) (($employee['work_email'] ?? '') ?: ($employee['personal_email'] ?? ''))));
        $storedMobile = trim((string) ($employee['mobile'] ?? ''));
        if (($storedEmail !== '' && $storedEmail !== $email)
            || ($storedMobile !== '' && preg_replace('/\D+/', '', $storedMobile) !== preg_replace('/\D+/', '', $mobile))) {
            throw new \InvalidArgumentException('Saved employee contact information differs. Edit the employee record before inviting.');
        }
        $updates = array();
        if ($storedEmail === '') { $updates['work_email'] = $email; }
        if ($storedMobile === '') { $updates['mobile'] = $mobile; }
        if ($updates) {
            $updates['updated_at'] = $this->now();
            if (!$this->updateRows('hrms_users', $updates,
                array('id' => $employeeId, 'brand_id' => $brandId, 'user_type' => 'employee'))) {
                throw new \RuntimeException('Unable to save employee contact information.');
            }
            $this->audit($brandId, $employeeId, $actorId, 'employee.invitation.contacts.saved',
                array('had_email' => $storedEmail !== '', 'had_mobile' => $storedMobile !== ''),
                array('email_saved' => isset($updates['work_email']), 'mobile_saved' => isset($updates['mobile'])));
        }
        return $this->employee($brandId, $employeeId);
    }

    public function markRegistered($brandId, int $employeeId): void
    {
        if ($this->invitation($brandId, $employeeId)) {
            $this->updateRows('hrms_employee_invitations', array('status' => 'registered', 'updated_at' => $this->now()),
                array('brand_id' => $brandId, 'employee_id' => $employeeId));
        }
    }

    public function markLinked($brandId, int $employeeId): void
    {
        if ($this->invitation($brandId, $employeeId)) {
            $this->updateRows('hrms_employee_invitations', array('status' => 'linked', 'linked_at' => $this->now(), 'updated_at' => $this->now()),
                array('brand_id' => $brandId, 'employee_id' => $employeeId));
        }
    }

    /**
     * Guided setup: identity -> Factor membership -> Factor HRMS grant -> local HRMS login.
     * Give Access always ensures the Factor HRMS module grant so Control Center reflects it.
     * Disable Login turns off local can_login and suspends the Factor HRMS grant for this brand/branch.
     * Employee, HR, and Manager stay local-only (never mapped to a Factor Owner grant).
     */
    public function setAccess($brandId, int $employeeId, string $level, int $actorHrmsId,
        bool $reinstate = false, EmployeeAccessDiagnostics $diagnostics = null,
        bool $onboardMembership = false, bool $grantConfirmed = false): array
    {
        $diagnostics = $diagnostics ?: new EmployeeAccessDiagnostics();
        if (!in_array($level, array('none','employee','hr','manager'), true)) {
            throw new \InvalidArgumentException('Choose Employee, HR, or Manager access, or disable HRMS login.');
        }
        if ($reinstate) {
            throw new \DomainException('Previously revoked central access requires separate Control Center review.', 409);
        }
        $employee = $this->employee($brandId, $employeeId);
        if (!$employee) { throw new \InvalidArgumentException('Employee not found in this company.'); }
        $branch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? '');
        if ($branch === '') { throw new \InvalidArgumentException('Assign an employee branch first.'); }
        $brand = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brand === '') { throw new \InvalidArgumentException('Verified Factor company is required.'); }
        (new EmployeeBranchAuthorizationService())->assertAllowed($brandId, $actorHrmsId, array($branch));
        $actor = $this->fetchOne('SELECT factor_user_id, user_type, grid_id FROM hrms_users WHERE id=? AND brand_id=? LIMIT 1',
            array($actorHrmsId, $brandId));
        $actorFactorId = (int) ($actor['factor_user_id'] ?? 0);
        $actorGridId = trim((string) ($actor['grid_id'] ?? ''));
        if ($actorFactorId <= 0) { throw new \DomainException('The administrator needs a verified Factor account.', 403); }
        $client = new FactorApiV1Client();
        $actorDecision = $client->authorize($actorFactorId, $brand, $branch, 'hrms');
        if (empty($actorDecision['allowed'])) {
            throw new \DomainException('Administrator Factor authorization: ' .
                (string) ($actorDecision['reason_code'] ?? 'ACCESS_DENIED'), 403);
        }
        $before = $this->status($brandId, $employeeId);
        $localAdmin = (new EmployeeBranchAuthorizationService())->isLocalHrmsAdministrator($actorHrmsId, $brandId, $actor);
        if ($level === 'none') {
            $targetId = (int) ($employee['factor_user_id'] ?? 0);
            $factorRevoke = array('ok' => true, 'skipped' => true, 'message' => 'No linked Factor identity to revoke.');
            if ($targetId > 0) {
                $factorRevoke = (new FactorHrmsModuleEligibilityService())->revokeHrmsModule(
                    $actorFactorId,
                    $targetId,
                    $brand,
                    $branch,
                    array('hrms_admin_local' => $localAdmin, 'actor_grid_id' => $actorGridId)
                );
                if (empty($factorRevoke['ok'])) {
                    throw new \DomainException(
                        'Factor HRMS grant could not be revoked: ' . (string) ($factorRevoke['message'] ?? 'review in Control Center'),
                        409
                    );
                }
            }
            if (!$this->updateRows('hrms_users', array('can_login'=>0,'updated_at'=>$this->now()),
                array('id'=>$employeeId,'brand_id'=>$brandId,'user_type'=>'employee'))) {
                throw new \RuntimeException('Unable to disable HRMS login.');
            }
            $this->audit($brandId,$employeeId,$actorHrmsId,'employee.access.disabled',$before,array(
                'can_login' => 0,
                'factor_revoke' => $factorRevoke,
            ));
            $after=$this->status($brandId,$employeeId);
            $after['login_enabled']=false;
            $after['factor_revoke']=$factorRevoke;
            return $after;
        }
        if (strtolower((string) ($employee['status'] ?? '')) !== 'active') {
            throw new \DomainException('Inactive or blocked employees cannot be enabled.',409);
        }
        $targetId = (int) ($employee['factor_user_id'] ?? 0);
        if ($targetId <= 0 || empty($employee['factor_verified_at'])) {
            throw new \DomainException('Complete E-Factor identity linking first.',409);
        }
        $dupe=$this->fetchOne('SELECT id FROM hrms_users WHERE brand_id=? AND id<>? AND factor_user_id=? LIMIT 1',
            array($brandId,$employeeId,$targetId));
        if (!empty($dupe['id'])) { throw new \DomainException('This Factor account is already linked to another employee in this company.',409); }
        $targetProof=(new \App\Services\HRMS\Authorization\ErpFactorIdentityVerifier())->verify($targetId);
        if (empty($targetProof['verified'])) { throw new \DomainException('Factor account is not verified for login.',409); }
        $branchStatus=$client->branchStatus($brand,$branch);
        if (empty($branchStatus['ok'])) { throw new \RuntimeException('Factor branch verification is unavailable.'); }
        if (empty($branchStatus['active'])) { throw new \DomainException('Employee branch is not active in this Factor company.',403); }

        $listed=$client->membership($targetId,$brand);
        if (empty($listed['ok'])) {
            $reason=(string) ($listed['reason_code'] ?? '');
            $message=(string) ($listed['message'] ?? '');
            if ($reason === 'FACTOR_UNAVAILABLE') { throw new \RuntimeException('Factor membership verification unavailable.'); }
            if (!$onboardMembership || $message !== 'Membership not found.') {
                throw new \DomainException('Company membership requires Owner or HR approval.',409);
            }
            $onboard=$client->ensureMembership($actorFactorId,$targetId,$brand,$branch,array(
                'module_key'=>'hrms',
                'module_admin_local'=>$localAdmin,
                'hrms_admin_local'=>$localAdmin,
            ));
            if (empty($onboard['ok'])) {
                throw new \DomainException((string)($onboard['message'] ?? 'Company membership onboarding denied.'),409);
            }
            $listed=$client->membership($targetId,$brand);
            if (empty($listed['ok']) || strtolower((string)($listed['access_status'] ?? ''))!=='active') {
                throw new \RuntimeException('Membership was not confirmed after onboarding.');
            }
        }
        // A missing grant must never be used to widen the target's Factor branch membership.
        // Check the exact branch BEFORE any central module-grant mutation.
        $targetScope=$client->membershipBranchStatus($targetId,$brand,$branch);
        if (empty($targetScope['allowed'])) {
            if ((string)($targetScope['reason_code']??'')==='FACTOR_UNAVAILABLE') {
                throw new \RuntimeException('Factor branch membership verification is unavailable.');
            }
            throw new \DomainException('The linked Factor user has no membership for this branch. Review their branch in Control Center.',409);
        }
        $decision=$client->authorize($targetId,$brand,$branch,'hrms');
        if (empty($decision['allowed'])) {
            $reason = strtoupper((string) ($decision['reason_code'] ?? 'AUTHORIZATION_FAILED'));
            // Membership already verified above. Missing / inactive module grant → ensure Factor HRMS.
            // Do not attempt grant on identity/branch denials (those need Control Center).
            $grantable = in_array($reason, array(
                'MODULE_NOT_ASSIGNED',
                'MODULE_ACCESS_DENIED',
                'ACCESS_DENIED_MODULE_GRANT_MISSING',
                'AUTHORIZATION_FAILED',
                'ACCESS_DENIED',
            ), true) || $grantConfirmed;
            if (!$grantable) {
                throw new \DomainException('Factor HRMS authorization: ' . $reason, 409);
            }
            $grant = $client->grantHrms($actorFactorId, $targetId, $brand, $branch, $localAdmin, $level, $actorGridId);
            if (empty($grant['ok'])) {
                throw new \DomainException('Factor HRMS grant: ' . (string) ($grant['message'] ?? 'not authorized'), 409);
            }
            $decision = $client->authorize($targetId, $brand, $branch, 'hrms');
            if (empty($decision['allowed'])) {
                throw new \DomainException('Factor HRMS authorization: ' . (string) ($decision['reason_code'] ?? 'ACCESS_DENIED'), 409);
            }
        }
        // Factor module access_level is NOT Employee/Manager role authority.
        // Only local HRMS roles change here, in the HRMS transaction.
        if (!$this->db->begin_transaction()) { throw new \RuntimeException('Could not start HRMS login transaction.'); }
        try {
            $this->setLocalAccessRole($brandId,$employeeId,$level);
            if (!$this->updateRows('hrms_users',array('can_login'=>1,'updated_at'=>$this->now()),
                array('id'=>$employeeId,'brand_id'=>$brandId,'user_type'=>'employee'))) {
                throw new \RuntimeException('Unable to save HRMS login permission.');
            }
            if (!$this->db->commit()) { throw new \RuntimeException('HRMS login transaction did not commit.'); }
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->audit($brandId,$employeeId,$actorHrmsId,'employee.access.enabled',$before,
            array('can_login'=>1,'level'=>$level,'factor_reason'=>'ACCESS_GRANTED'));
        $after=$this->status($brandId,$employeeId);
        $after['login_enabled'] = (string) ($after['effective_status'] ?? '') === 'enabled';
        if (!$after['login_enabled']) {
            // Central authorization changed or became unavailable after saving.
            // Deny the employee's local login rather than returning false success.
            $this->updateRows('hrms_users',array('can_login'=>0,'updated_at'=>$this->now()),
                array('id'=>$employeeId,'brand_id'=>$brandId,'user_type'=>'employee'));
            throw new \RuntimeException('Factor re-verification did not confirm enabled access. Local login has been disabled.');
        }
        return $after;
    }

    /** Retired legacy repair: explicit central review is required. */
    public function repairLegacyBranchScope($brandId, int $employeeId, int $actorId): array
    {
        throw new \DomainException('Legacy HRMS branch repair is retired. Review branch scope in Factor/Control Center.',410);
    }

    /** Changing identity never silently revokes the old account's central Factor grants. */
    public function detachPreviousEmployeeAccess($brandId, int $oldFactorId, int $actorId): void
    {
        throw new \DomainException('Account replacement requires a separate reviewed transfer; automatic Factor revocation is retired.',409);
    }

    private function setLocalAccessRole($brandId, int $employeeId, string $level): void
    {
        $key = $level === 'manager' ? 'manager' : ($level === 'hr' ? 'hr' : 'employee');
        // Deactivate every active assignment so permissions cannot union stale roles.
        if (!$this->executeStatement("UPDATE hrms_user_roles
            SET status='inactive', is_primary=0, updated_at=NOW()
            WHERE brand_id=? AND user_id=? AND status='active'",
            array($brandId,$employeeId))) {
            throw new \RuntimeException('Unable to update HRMS access roles.');
        }
        $role=$this->fetchOne("SELECT id FROM hrms_roles WHERE role_key=? AND status='active' LIMIT 1",array($key));
        if (!$role) { throw new \DomainException('The selected HRMS role is not configured.',409); }
        $existing=$this->fetchOne('SELECT id FROM hrms_user_roles WHERE brand_id=? AND user_id=? AND role_id=? ORDER BY id DESC LIMIT 1',
            array($brandId,$employeeId,(int)$role['id']));
        if ($existing) {
            if (!$this->updateRows('hrms_user_roles',array('status'=>'active','is_primary'=>1,'branch_id'=>'All branches','updated_at'=>$this->now()),
                array('id'=>(int)$existing['id'],'brand_id'=>$brandId))) {
                throw new \RuntimeException('Unable to activate HRMS role.');
            }
        } else {
            $id=$this->insertRow('hrms_user_roles',array('brand_id'=>$brandId,'branch_id'=>'All branches','user_id'=>$employeeId,
                'role_id'=>(int)$role['id'],'is_primary'=>1,'status'=>'active','created_at'=>$this->now()));
            if ($id<=0) { throw new \RuntimeException('Unable to assign HRMS role.'); }
        }
    }

    private function hasInvitationTable(): bool
    {
        $row=$this->fetchOne("SELECT COUNT(*) total FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_employee_invitations'");
        return (int)($row['total']??0)===1;
    }

    private function audit($brandId, int $employeeId, int $actorId, string $action, array $before, array $after): void
    {
        $this->addAuditLog(array('brand_id'=>$brandId,'user_id'=>$actorId?:null,'action_key'=>$action,
            'module_key'=>'employees','record_table'=>'hrms_users','record_id'=>$employeeId,
            'old_data'=>$before,'new_data'=>$after));
    }
}
