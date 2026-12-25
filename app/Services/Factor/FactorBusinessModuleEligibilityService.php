<?php

namespace App\Services\Factor;

/**
 * Factor module eligibility for Finance and Sales/CRM (sales_crm), matching HRMS:
 * verified Factor identities, existing company membership, then Mutator JSON grant.
 * Does not create Factor membership or write erp_user_module_access.
 * PHP 7.4 compatible.
 */
class FactorBusinessModuleEligibilityService
{
    /**
     * @param int $actorFactorId
     * @param int $employeeFactorId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey finance|sales_crm (sales/crm aliases accepted)
     * @param string $erpAccessLevel unused by Factor JSON; kept for call-site parity with HRMS
     * @param array<string,mixed> $options
     * @return array{ok:bool,message:string,modules:array,reason_code:string}
     */
    public function ensureModule($actorFactorId, $employeeFactorId, $brandId, $branchId = '', $moduleKey = '', $erpAccessLevel = 'viewer', array $options = array())
    {
        unset($erpAccessLevel);
        $actorFactorId = (int) $actorFactorId;
        $employeeFactorId = (int) $employeeFactorId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $branchKey = FactorBranchId::normalize($branchId);
        $moduleKey = $this->normalizeBusinessModuleKey($moduleKey);
        $adminLocal = !empty($options['module_admin_local'])
            || !empty($options['finance_admin_local'])
            || !empty($options['sales_crm_admin_local']);

        if ($actorFactorId <= 0 || $employeeFactorId <= 0 || $brandKey === '' || $branchKey === '' || $moduleKey === '') {
            return $this->fail('INVALID_INPUT', 'Actor, employee, Factor brand, Factor branch, and module are required.');
        }

        $actorProof = (new FactorIdentityProof())->verify($actorFactorId);
        if (empty($actorProof['verified'])) {
            return $this->fail('ACTOR_UNVERIFIED', 'Acting administrator Factor identity is not verified.');
        }
        $employeeProof = (new FactorIdentityProof())->verify($employeeFactorId);
        if (empty($employeeProof['verified'])) {
            return $this->fail('TARGET_UNVERIFIED', 'Employee Factor identity is not verified.');
        }

        $factorAuth = new FactorAuthorizationService();
        if (!$this->actorMayManage($factorAuth, $actorFactorId, $brandKey, $branchKey, $moduleKey, $adminLocal)) {
            return $this->fail(
                'ACTOR_FORBIDDEN',
                'Only an authorized Factor brand owner or module administrator may assign this eligibility.'
            );
        }

        if (!$factorAuth->isBrandOwner($actorFactorId, $brandKey)
            && !$factorAuth->isControlCenterSuperAdmin($actorFactorId)
            && !$factorAuth->hasBrandMembership($actorFactorId, $brandKey)) {
            return $this->fail('ACTOR_COMPANY', 'Administrator is not authorized for this Factor company.');
        }

        if (!$factorAuth->hasBrandMembership($employeeFactorId, $brandKey)) {
            return $this->fail(
                'MEMBERSHIP_REQUIRED',
                'Employee must already have Factor company membership before module access can be granted.'
            );
        }

        $mutatorOptions = array(
            'delegated_module' => $moduleKey,
            'module_admin_local' => $adminLocal,
        );
        if ($moduleKey === 'finance') {
            $mutatorOptions['finance_admin_local'] = $adminLocal;
        }
        if ($moduleKey === 'sales_crm') {
            $mutatorOptions['sales_crm_admin_local'] = $adminLocal;
        }

        $result = (new FactorModuleAccessMutator($factorAuth))->grantModule(
            $actorFactorId,
            $employeeFactorId,
            $brandKey,
            $moduleKey,
            $branchKey,
            $mutatorOptions
        );
        if (empty($result['ok'])) {
            return array(
                'ok' => false,
                'message' => (string) ($result['message'] ?? 'Factor module eligibility could not be established.'),
                'modules' => isset($result['modules']) && is_array($result['modules']) ? $result['modules'] : array(),
                'reason_code' => (string) ($result['reason_code'] ?? 'GRANT_FAILED'),
            );
        }

        $modules = $this->readModules($employeeFactorId, $brandKey);
        if (!in_array($moduleKey, $modules, true)) {
            return $this->fail(
                'GRANT_NOT_VISIBLE',
                'Factor access.module_access still lacks ' . $moduleKey . ' after grant.',
                $modules
            );
        }

        return array(
            'ok' => true,
            'message' => 'Factor ' . $moduleKey . ' module eligibility is active.',
            'modules' => $modules,
            'reason_code' => (string) ($result['reason_code'] ?? 'UPDATED'),
        );
    }

    /**
     * @param int $actorFactorId
     * @param int $employeeFactorId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @param array<string,mixed> $options
     * @return array{ok:bool,message:string,reason_code:string}
     */
    public function revokeModule($actorFactorId, $employeeFactorId, $brandId, $branchId = '', $moduleKey = '', array $options = array())
    {
        $actorFactorId = (int) $actorFactorId;
        $employeeFactorId = (int) $employeeFactorId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $branchKey = FactorBranchId::normalize($branchId);
        $moduleKey = $this->normalizeBusinessModuleKey($moduleKey);
        $adminLocal = !empty($options['module_admin_local'])
            || !empty($options['finance_admin_local'])
            || !empty($options['sales_crm_admin_local']);

        if ($actorFactorId <= 0 || $employeeFactorId <= 0 || $brandKey === '' || $branchKey === '' || $moduleKey === '') {
            return array(
                'ok' => false,
                'message' => 'Actor, employee, brand, branch, and module are required to revoke Factor eligibility.',
                'reason_code' => 'INVALID_INPUT',
            );
        }

        $factorAuth = new FactorAuthorizationService();
        if (!$this->actorMayManage($factorAuth, $actorFactorId, $brandKey, $branchKey, $moduleKey, $adminLocal)) {
            return array(
                'ok' => false,
                'message' => 'Only an authorized Factor brand owner or module administrator may revoke this eligibility.',
                'reason_code' => 'ACTOR_FORBIDDEN',
            );
        }

        $mutatorOptions = array(
            'delegated_module' => $moduleKey,
            'module_admin_local' => $adminLocal,
        );
        if ($moduleKey === 'finance') {
            $mutatorOptions['finance_admin_local'] = $adminLocal;
        }
        if ($moduleKey === 'sales_crm') {
            $mutatorOptions['sales_crm_admin_local'] = $adminLocal;
        }

        $result = (new FactorModuleAccessMutator($factorAuth))->revokeModule(
            $actorFactorId,
            $employeeFactorId,
            $brandKey,
            $moduleKey,
            $branchKey,
            $mutatorOptions
        );
        if (empty($result['ok'])) {
            return array(
                'ok' => false,
                'message' => (string) ($result['message'] ?? 'Factor module eligibility revoke failed.'),
                'reason_code' => (string) ($result['reason_code'] ?? 'REVOKE_FAILED'),
            );
        }
        if (in_array($moduleKey, $this->readModules($employeeFactorId, $brandKey), true)) {
            return array(
                'ok' => false,
                'message' => 'Factor ' . $moduleKey . ' module eligibility is still active after revocation.',
                'reason_code' => 'STILL_ACTIVE',
            );
        }
        return array(
            'ok' => true,
            'message' => 'Factor ' . $moduleKey . ' module eligibility removed.',
            'reason_code' => (string) ($result['reason_code'] ?? 'UPDATED'),
        );
    }

    /**
     * @param int $factorUserId
     * @param string $brandId
     * @return string[]
     */
    public function readModules($factorUserId, $brandId)
    {
        $listed = (new FactorAuthorizationService())->listAssignedModules($factorUserId, $brandId);
        if (empty($listed['ok']) || strtolower((string) ($listed['access_status'] ?? '')) !== 'active') {
            return array();
        }
        return isset($listed['modules']) && is_array($listed['modules']) ? $listed['modules'] : array();
    }

    /**
     * @param string $moduleKey
     * @return string
     */
    public function normalizeBusinessModuleKey($moduleKey)
    {
        $canonical = FactorModuleKeys::canonicalize($moduleKey);
        if ($canonical === FactorModuleKeys::FINANCE || $canonical === FactorModuleKeys::SALES_CRM) {
            return $canonical;
        }
        return '';
    }

    /**
     * @param FactorAuthorizationService $factorAuth
     * @param int $actorFactorId
     * @param string $brandKey
     * @param string $branchKey
     * @param string $moduleKey
     * @param bool $adminLocal
     * @return bool
     */
    private function actorMayManage(FactorAuthorizationService $factorAuth, $actorFactorId, $brandKey, $branchKey, $moduleKey, $adminLocal)
    {
        if ($moduleKey === 'finance') {
            return $factorAuth->actorMayManageFinanceAccess($actorFactorId, $brandKey, $branchKey, array(
                'finance_admin_local' => $adminLocal,
            ));
        }
        if ($moduleKey === 'sales_crm') {
            return $factorAuth->actorMayManageSalesCrmAccess($actorFactorId, $brandKey, $branchKey, array(
                'sales_crm_admin_local' => $adminLocal,
            ));
        }
        return false;
    }

    /**
     * @param string $code
     * @param string $message
     * @param array $modules
     * @return array{ok:bool,message:string,modules:array,reason_code:string}
     */
    private function fail($code, $message, array $modules = array())
    {
        return array(
            'ok' => false,
            'message' => $message,
            'modules' => $modules,
            'reason_code' => $code,
        );
    }
}
