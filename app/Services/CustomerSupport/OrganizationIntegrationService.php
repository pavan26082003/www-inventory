<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\SupportWorkspaceModel;

/**
 * Connects Customer Support workspace mapping to approved ERP/Factor HTTP APIs.
 * Never marks ownership verified without an authoritative API response.
 * Does not open factor_db2 or erp_db.
 * PHP 7.4.33 compatible.
 */
class OrganizationIntegrationService
{
    /** @var SupportWorkspaceModel */
    protected $workspaces;

    /** @var AuthorizationService|null */
    protected $authorization;

    public function __construct(AuthorizationService $authorization = null)
    {
        $this->workspaces = new SupportWorkspaceModel();
        $this->authorization = $authorization;
    }

    /**
     * Status payload for directory / roles UI and appointment gates.
     *
     * @return array
     */
    public function status()
    {
        $workspace = $this->workspaces->getDefaultActiveWorkspace();
        $workspaceId = $workspace && isset($workspace['id']) ? (int) $workspace['id'] : 0;
        $supportBrandId = $workspace && isset($workspace['support_brand_id'])
            ? (int) $workspace['support_brand_id']
            : 0;
        $map = $workspaceId > 0 ? $this->workspaces->getCompanyMap($workspaceId) : null;

        $factorBrandId = is_array($map) && isset($map['factor_brand_id']) ? (int) $map['factor_brand_id'] : 0;
        $erpBrandId = is_array($map) && isset($map['erp_brand_id']) ? (int) $map['erp_brand_id'] : 0;
        $ownership = is_array($map) && isset($map['ownership_status'])
            ? (string) $map['ownership_status']
            : 'missing';

        $factorIdentity = new EfactorIdentityApiClient();
        $erpAccess = new ErpCustomerSupportAccessClient();
        $erpBranches = new ErpBranchAccessApiClient();

        $brandLookup = $factorBrandId > 0
            ? $factorIdentity->getBrandById($factorBrandId)
            : array('available' => false, 'skipped' => true, 'message' => 'No verified Factor brand id is stored for this workspace.');

        $branchLookup = $factorBrandId > 0
            ? $factorIdentity->listBranchesByBrandId($factorBrandId, true)
            : array('available' => false, 'skipped' => true, 'branches' => array());

        $companyMapContract = $erpAccess->companyMapCapability();
        $identityContract = $erpAccess->identityResolveCapability();
        $grantContract = $erpAccess->contract();
        $branchContract = $erpBranches->contract();

        $verified = ($ownership === 'verified' && $factorBrandId > 0 && $erpBrandId > 0);
        $branchesReady = $verified && !empty($branchLookup['available']);
        $canAppointBranchAdmin = $branchesReady;
        $canReconcile = $this->authorization
            ? $this->authorization->can('permission.manage')
            : false;

        $blockers = array();
        if ($supportBrandId > 0 && $factorBrandId <= 0) {
            $blockers[] = 'support_brand_id ' . $supportBrandId . ' is the Customer Support workspace key and is not treated as a Factor brand id.';
        }
        if ($ownership !== 'verified') {
            $blockers[] = 'Company ownership remains ' . $ownership . ' until ERP companies/map verifies Factor and ERP brand ids.';
        }
        if (empty($companyMapContract['available'])) {
            $blockers[] = isset($companyMapContract['missing_capability'])
                ? (string) $companyMapContract['missing_capability']
                : 'ERP company map API is not configured.';
        }
        if ($factorBrandId > 0 && empty($branchLookup['available'])) {
            $blockers[] = isset($branchLookup['missing_capability'])
                ? (string) $branchLookup['missing_capability']
                : 'Factor branches-by-brand API is unavailable.';
        }
        if (empty($grantContract['available'])) {
            $blockers[] = 'ERP customer_support module grant/update/revoke API is not available.';
        }

        return array(
            'workspace' => array(
                'id' => $workspaceId,
                'name' => $workspace && isset($workspace['workspace_name'])
                    ? (string) $workspace['workspace_name']
                    : '',
                'support_brand_id' => $supportBrandId,
                'support_brand_is_not_factor_brand' => true
            ),
            'company_map' => array(
                'ownership_status' => $ownership,
                'factor_brand_id' => $factorBrandId > 0 ? $factorBrandId : null,
                'erp_brand_id' => $erpBrandId > 0 ? $erpBrandId : null,
                'verified' => $verified,
                'note' => is_array($map) && isset($map['note']) ? (string) $map['note'] : ''
            ),
            'capabilities' => array(
                'factor_brand_lookup' => !empty($brandLookup['available']),
                'factor_branches' => !empty($branchLookup['available']),
                'erp_company_map' => !empty($companyMapContract['available']),
                'erp_identity_resolve' => !empty($identityContract['available']),
                'erp_module_grant' => !empty($grantContract['available']),
                'erp_branch_access' => !empty($branchContract['available']),
                'can_appoint_branch_admin' => $canAppointBranchAdmin,
                'can_list_authoritative_branches' => $branchesReady
            ),
            'erp_module_access' => array(
                'available' => !empty($grantContract['available']),
                'write_available' => !empty($grantContract['available']) && !empty($grantContract['write_available']),
                'contract' => $grantContract
            ),
            'can_reconcile' => $canReconcile ? true : false,
            'branches' => $branchesReady && !empty($branchLookup['branches'])
                ? $branchLookup['branches']
                : array(),
            'blockers' => $blockers,
            'contracts' => array(
                'erp_company_map' => $companyMapContract,
                'erp_identity_resolve' => $identityContract,
                'erp_module_grant' => $grantContract,
                'erp_branch_access' => $branchContract,
                'factor_identity' => $factorIdentity->contract()
            )
        );
    }

    /**
     * Attempt verification only when an authoritative ERP company-map API answers.
     * Does not invent Factor brand ids from support_brand_id.
     *
     * @param int $candidateFactorBrandId optional known Factor brand to verify
     * @return array
     */
    public function attemptReconciliation($candidateFactorBrandId = 0)
    {
        if ($this->authorization && !$this->authorization->can('permission.manage')) {
            throw new \RuntimeException(
                'Access denied. Only a Brand Owner or company administrator may reconcile company ownership.'
            );
        }

        $status = $this->status();
        $workspaceId = isset($status['workspace']['id']) ? (int) $status['workspace']['id'] : 0;
        if ($workspaceId <= 0) {
            throw new \RuntimeException('Customer Support workspace is not configured.');
        }

        $map = $this->workspaces->getCompanyMap($workspaceId);
        $storedFactor = is_array($map) && isset($map['factor_brand_id']) ? (int) $map['factor_brand_id'] : 0;
        $factorBrandId = (int) $candidateFactorBrandId > 0 ? (int) $candidateFactorBrandId : $storedFactor;

        if ($factorBrandId <= 0) {
            return array(
                'ok' => false,
                'verified' => false,
                'changed' => false,
                'message' => 'Reconciliation is blocked. Provide a verified Factor brand id from an authoritative source. The Customer Support support_brand_id is not assumed to be that Factor brand id.',
                'status' => $this->status()
            );
        }

        $erp = new ErpCustomerSupportAccessClient();
        $mapped = $erp->mapCompany($factorBrandId);
        if (empty($mapped['available'])) {
            return array(
                'ok' => false,
                'verified' => false,
                'changed' => false,
                'message' => isset($mapped['message'])
                    ? (string) $mapped['message']
                    : 'ERP company map API is not available.',
                'status' => $this->status()
            );
        }

        if (empty($mapped['verified']) || (int) $mapped['erp_brand_id'] <= 0) {
            $this->workspaces->recordCompanyMapAttempt(
                $workspaceId,
                $factorBrandId,
                isset($mapped['erp_brand_id']) ? (int) $mapped['erp_brand_id'] : null,
                'pending_reconciliation',
                'ERP company map did not verify ownership for Factor brand ' . $factorBrandId . '.'
            );

            return array(
                'ok' => true,
                'verified' => false,
                'changed' => true,
                'message' => 'ERP responded but did not verify company ownership. Mapping stays pending.',
                'status' => $this->status()
            );
        }

        $this->workspaces->recordCompanyMapAttempt(
            $workspaceId,
            (int) $mapped['factor_brand_id'] > 0 ? (int) $mapped['factor_brand_id'] : $factorBrandId,
            (int) $mapped['erp_brand_id'],
            'verified',
            'Verified by approved ERP companies/map API.'
        );

        return array(
            'ok' => true,
            'verified' => true,
            'changed' => true,
            'message' => 'Company ownership was verified through the approved ERP company map API.',
            'status' => $this->status()
        );
    }
}
