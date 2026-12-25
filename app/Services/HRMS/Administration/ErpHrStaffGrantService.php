<?php

namespace App\Services\HRMS\Administration;

use App\Services\HRMS\Authorization\CanonicalBrandId;
use App\Services\HRMS\Authorization\ErpFactorIdentityVerifier;
use App\Services\HRMS\Authorization\ErpOrganizationService;
use App\Services\HRMS\Authorization\FactorBranchId;
use App\Services\HRMS\Employees\EmployeeBranchAuthorizationService;
use App\Services\HRMS\Employees\FactorHrmsModuleEligibilityService;
use Config\ERP_Database;

/**
 * Explicit company-scoped Owner/Admin HRMS staff grant via Factor only.
 * Factor membership + JSON module eligibility via FactorHrmsModuleEligibilityService /
 * FactorModuleAccessMutator. Does not write erp_users or erp_user_module_access.
 * PHP 7.4 compatible.
 */
final class ErpHrStaffGrantService
{
    public function grant(int $actorFactorId, int $actorErpId, $erpBrandId, $hrmsBrandId, int $targetFactorId, string $staffRole): array
    {
        $level = $staffRole === 'hr_admin' ? 'admin' : ($staffRole === 'hr_manager' ? 'operator' : '');
        if ($level === '' || !$targetFactorId || !$actorFactorId || !$actorErpId || !$erpBrandId || !$hrmsBrandId) {
            throw new \InvalidArgumentException('An authorized HRMS company, verified eFactor user and approved HR role are required.');
        }
        if ($actorFactorId === $targetFactorId) {
            throw new \InvalidArgumentException('Manage your own administrator access in Factor, not by delegating to yourself.');
        }
        if ((string) $erpBrandId !== (string) $hrmsBrandId) {
            throw new \RuntimeException('HRMS company does not match the Factor company.');
        }
        $grantBrand = CanonicalBrandId::grantBrandKey($erpBrandId);
        if ($grantBrand === '') {
            throw new \RuntimeException('Factor company has no canonical Brand ID.');
        }
        if ($actorErpId !== $actorFactorId) {
            throw new \RuntimeException('Signed-in eFactor identity does not match the acting Factor actor.');
        }

        $actorProof = (new ErpFactorIdentityVerifier())->verify($actorFactorId);
        if (empty($actorProof['verified'])) {
            throw new \RuntimeException('Signed-in eFactor identity does not match an active Factor actor.');
        }

        $company = (new ErpOrganizationService())->getCompany($actorFactorId, $grantBrand);
        if (empty($company['ok'])) {
            throw new \RuntimeException('Factor company is not available for this user.');
        }

        $door = new \App\Services\HRMS\Authorization\FactorApiV1Client();
        $branchId = '';
        foreach ($door->contexts($actorFactorId, 'hrms') as $branchRow) {
            if (strcasecmp((string) ($branchRow['brand_id'] ?? ''), $grantBrand) !== 0) {
                continue;
            }
            $candidate = FactorBranchId::normalize($branchRow['branch_id'] ?? '');
            $lvl = strtolower((string) ($branchRow['access_level'] ?? ''));
            if ($candidate !== '' && in_array($lvl, array('owner', 'admin'), true)) {
                $branchId = $candidate;
                break;
            }
        }
        if ($branchId === '') {
            throw new \InvalidArgumentException('An HRMS owner or administrator grant on an active branch is required.');
        }

        if (!$door->mayOnboardMembership($actorFactorId, $grantBrand, $branchId, 'hrms')) {
            throw new \RuntimeException('Only an HRMS owner or administrator on this branch can delegate HRMS access.');
        }

        $targetProof = (new ErpFactorIdentityVerifier())->verify($targetFactorId);
        if (empty($targetProof['verified'])) {
            throw new \InvalidArgumentException('This eFactor ID is not a verified Factor identity. Register or link it through Factor first.');
        }

        $eligibility = (new FactorHrmsModuleEligibilityService())->ensureHrmsModule(
            $actorFactorId,
            $targetFactorId,
            $grantBrand,
            $branchId,
            $level,
            array()
        );
        if (empty($eligibility['ok'])) {
            throw new \RuntimeException((string) ($eligibility['message'] ?? 'Factor HRMS eligibility failed.'));
        }

        $now = date('Y-m-d H:i:s');
        try {
            $erp = ERP_Database::ci();
            $erp->table('erp_audit_logs')->insert(array(
                'brand_id' => 0,
                'branch_id' => $branchId,
                'module_key' => 'hrms',
                'user_id' => $actorFactorId,
                'action_key' => 'hrms.staff_access.delegated',
                'record_table' => 'factor_access',
                'record_id' => $targetFactorId,
                'old_data_json' => json_encode(array('previous_level' => 'none')),
                'new_data_json' => json_encode(array(
                    'target_factor_user_id' => $targetFactorId,
                    'canonical_brand_id' => $grantBrand,
                    'access_level' => $level,
                    'branch_id' => $branchId,
                    'source' => 'factor',
                )),
                'created_at' => $now,
            ));
        } catch (\Throwable $e) {
            log_message('warning', 'Factor HR staff grant audit write failed: ' . $e->getMessage());
        }

        return array(
            'ok' => true,
            'target_erp_user_id' => $targetFactorId,
            'target_factor_user_id' => $targetFactorId,
            'brand_id' => $grantBrand,
            'branch_id' => $branchId,
            'access_level' => $level,
            'module_grant_id' => 0,
        );
    }
}
