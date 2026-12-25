<?php

namespace App\Services\HRMS\Employees;

use App\Services\HRMS\Authorization\CanonicalBrandId;
use App\Services\HRMS\Authorization\ErpFactorIdentityVerifier;
use App\Services\HRMS\Authorization\FactorApiV1Client;
use App\Services\HRMS\Authorization\FactorBranchId;

/**
 * Factor HRMS module eligibility via Factor authorization services.
 * Does not use erp_users or erp_user_module_access.
 * PHP 7.4 compatible.
 */
class FactorHrmsModuleEligibilityService
{
    /**
     * @return array{ok:bool,message:string,modules:array}
     */
    public function ensureHrmsModule($actorFactorId, $employeeFactorId, $brandId, $branchId = '', $erpAccessLevel = 'employee', array $options = array())
    {
        $actorFactorId = (int) $actorFactorId;
        $employeeFactorId = (int) $employeeFactorId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $branchKey = FactorBranchId::normalize($branchId);

        if ($actorFactorId <= 0 || $employeeFactorId <= 0 || $brandKey === '' || $branchKey === '') {
            return array('ok' => false, 'message' => 'Actor, employee, canonical brand, and Factor branch are required.', 'modules' => array());
        }

        $actorProof = (new ErpFactorIdentityVerifier())->verify($actorFactorId);
        if (empty($actorProof['verified'])) {
            return array('ok' => false, 'message' => 'Acting administrator Factor identity is not verified.', 'modules' => array());
        }
        $employeeProof = (new ErpFactorIdentityVerifier())->verify($employeeFactorId);
        if (empty($employeeProof['verified'])) {
            return array('ok' => false, 'message' => 'Employee Factor identity is not verified.', 'modules' => array());
        }

        $door = new FactorApiV1Client();
        if (!$door->mayOnboardMembership($actorFactorId, $brandKey, $branchKey, 'hrms')) {
            return array('ok' => false, 'message' => 'Only an HRMS owner or administrator on this branch may assign HRMS.', 'modules' => array());
        }

        $result = $door->grantHrms(
            $actorFactorId,
            $employeeFactorId,
            $brandKey,
            $branchKey,
            false,
            $this->factorLevel($erpAccessLevel),
            $actorProof['grid_id'] ?? ($options['actor_grid_id'] ?? null)
        );
        if (empty($result['ok'])) {
            return array(
                'ok' => false,
                'message' => (string) ($result['message'] ?? 'Factor HRMS eligibility could not be established.'),
                'modules' => array(),
            );
        }

        $modules = $this->readModules($employeeFactorId, $brandKey);
        if (!in_array('hrms', $modules, true)) {
            return array('ok' => false, 'message' => 'HRMS grant was not confirmed for this brand.', 'modules' => $modules);
        }

        return array('ok' => true, 'message' => 'Factor HRMS module eligibility is active.', 'modules' => $modules);
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function revokeHrmsModule($actorFactorId, $employeeFactorId, $brandId, $branchId = '', array $options = array())
    {
        $actorFactorId = (int) $actorFactorId;
        $employeeFactorId = (int) $employeeFactorId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $branchKey = FactorBranchId::normalize($branchId);
        if ($actorFactorId <= 0 || $employeeFactorId <= 0 || $brandKey === '' || $branchKey === '') {
            return array('ok' => false, 'message' => 'Actor, employee, brand, and branch are required to revoke Factor HRMS eligibility.');
        }

        $door = new FactorApiV1Client();
        if (!$door->mayOnboardMembership($actorFactorId, $brandKey, $branchKey, 'hrms')) {
            return array('ok' => false, 'message' => 'Only an HRMS owner or administrator on this branch may revoke HRMS.');
        }

        $result = $door->revokeHrms(
            $actorFactorId,
            $employeeFactorId,
            $brandKey,
            $branchKey,
            $options['actor_grid_id'] ?? null
        );
        if (empty($result['ok'])) {
            return array('ok' => false, 'message' => (string) ($result['message'] ?? 'Factor HRMS eligibility revoke failed.'));
        }
        if (in_array('hrms', $this->readModules($employeeFactorId, $brandKey), true)) {
            return array('ok' => false, 'message' => 'Factor HRMS module eligibility is still active after revocation.');
        }
        return array('ok' => true, 'message' => 'Factor HRMS module eligibility removed.');
    }

    /**
     * @return string[]
     */
    public function readModules($factorUserId, $brandId)
    {
        $modules = array();
        foreach ((new FactorApiV1Client())->listGrants((int) $factorUserId, $brandId) as $grant) {
            if (strtolower((string) ($grant['access_status'] ?? '')) !== 'active') {
                continue;
            }
            $key = strtolower((string) ($grant['module_key'] ?? ''));
            if ($key !== '' && !in_array($key, $modules, true)) {
                $modules[] = $key;
            }
        }
        return $modules;
    }

    /**
     * @param mixed $level
     * @return string
     */
    private function factorLevel($level)
    {
        $level = strtolower(trim((string) $level));
        if ($level === 'manager') {
            return 'manager';
        }
        if (in_array($level, array('owner', 'admin', 'operator', 'restricted'), true)) {
            return $level;
        }
        return 'employee';
    }
}
