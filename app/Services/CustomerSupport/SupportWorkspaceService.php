<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\SupportWorkspaceModel;

/**
 * SupportWorkspaceService
 *
 * Resolves the central E-Factor support workspace independently from any
 * customer-company context.
 *
 * PHP 7.4.33 compatible.
 */
class SupportWorkspaceService
{
    /** @var SupportWorkspaceModel */
    protected $workspaceModel;

    public function __construct()
    {
        $this->workspaceModel = new SupportWorkspaceModel();
    }

    /**
     * Require the configured active default support workspace.
     *
     * Prefer a verified canonical Factor-mapped workspace (BR…).
     * Active isolation key is workspace id + canonical brand_id — never numeric
     * support_brand_id (retired Build 52).
     */
    public function requireDefaultWorkspace()
    {
        // Background workers only. Never selects is_default legacy/fixture desks.
        // Human entry must use WorkspaceResolutionService (Factor user + BR… + grant).
        $canonical = array();
        foreach ($this->workspaceModel->listActiveWorkspaces() as $row) {
            $mode = isset($row['organization_mode']) ? (string) $row['organization_mode'] : '';
            if ($mode !== 'canonical') {
                continue;
            }
            if (empty($row['brand_id']) || !OrganizationId::isFactorBrandCode($row['brand_id'])) {
                continue;
            }
            $canonical[] = $row;
        }

        if (count($canonical) === 1) {
            return $this->hydrateWorkspace($canonical[0]);
        }
        if (count($canonical) === 0) {
            throw new \RuntimeException(
                'No canonical Customer Support workspace is configured for background processing.'
            );
        }

        throw new \RuntimeException(
            'Multiple canonical Customer Support workspaces exist; workers require an explicit workspace id.'
        );
    }

    /**
     * Open a verified canonical workspace by Factor brand code.
     *
     * @param string $factorBrandCode
     * @return array
     */
    public function requireCanonicalWorkspaceByFactorBrand($factorBrandCode)
    {
        $factorBrandCode = OrganizationId::normalizeBrand($factorBrandCode);
        if ($factorBrandCode === '') {
            throw new \RuntimeException('A canonical Factor brand code (BR…) is required.');
        }

        $workspace = $this->workspaceModel->getActiveCanonicalByFactorBrandCode($factorBrandCode);
        if (!$workspace) {
            throw new \RuntimeException(
                'No verified Customer Support workspace is configured for Factor brand ' . $factorBrandCode . '.'
            );
        }

        $hydrated = $this->hydrateWorkspace($workspace);
        if (!$this->workspaceModel->isFactorMapVerified(
            isset($hydrated['company_map']) ? $hydrated['company_map'] : null
        )) {
            throw new \RuntimeException(
                'Customer Support workspace for ' . $factorBrandCode . ' is not verified for Factor authorization.'
            );
        }

        return $hydrated;
    }

    /**
     * @param array $workspace
     * @return array
     */
    protected function hydrateWorkspace(array $workspace)
    {
        $workspaceId = isset($workspace['id']) ? (int) $workspace['id'] : 0;
        if ($workspaceId <= 0) {
            throw new \RuntimeException(
                'Customer Support workspace is incomplete: workspace id is required.'
            );
        }

        $workspace['factor_brand'] = $this->resolveFactorBrandForWorkspace($workspace);
        $workspace['company_map'] = $this->workspaceModel->getCompanyMap($workspaceId);
        $workspace['support_brand_is_not_factor_brand'] = true;
        $workspace['is_legacy_unresolved'] = $this->workspaceModel->isLegacyUnresolvedWorkspace($workspace);
        $workspace['is_canonical'] = $this->workspaceModel->isCanonicalWorkspace($workspace);
        if (is_array($workspace['company_map']) && !empty($workspace['company_map']['primary_branch_id'])) {
            $workspace['primary_branch_id'] = OrganizationId::normalizeBranch(
                $workspace['company_map']['primary_branch_id']
            );
        } elseif (!empty($workspace['brand_id']) && OrganizationId::isFactorBrandCode($workspace['brand_id'])) {
            $workspace['factor_canonical_brand_id'] = OrganizationId::normalizeBrand($workspace['brand_id']);
        }

        return $workspace;
    }

    /**
     * Open a support workspace by stable cs_support_workspaces.id.
     *
     * @param int $workspaceId
     * @return array
     */
    public function requireWorkspaceById($workspaceId)
    {
        $workspaceId = (int) $workspaceId;
        $workspace = $this->workspaceModel->getWorkspaceById($workspaceId);
        if (!$workspace || (isset($workspace['status']) ? (string) $workspace['status'] : '') !== 'Active') {
            throw new \RuntimeException(
                'No active Customer Support workspace is configured for this id.'
            );
        }

        $mode = isset($workspace['organization_mode']) ? (string) $workspace['organization_mode'] : '';
        // Fixtures must never open through id/session fallback even if marked Active.
        if ($mode === 'fixture') {
            throw new \RuntimeException(
                'Fixture Customer Support workspaces are not available for application entry.'
            );
        }

        return $this->hydrateWorkspace($workspace);
    }

    /**
     * @deprecated Build 52 — use requireWorkspaceById(). Kept for call-site migration.
     * Resolves by workspace id (preferred) or archived legacy support_brand snapshot.
     *
     * @param int $supportBrandOrWorkspaceId
     * @return array
     */
    public function requireWorkspaceBySupportBrand($supportBrandOrWorkspaceId)
    {
        $key = (int) $supportBrandOrWorkspaceId;
        if ($key <= 0) {
            throw new \RuntimeException('A valid Customer Support workspace id is required.');
        }

        try {
            return $this->requireWorkspaceById($key);
        } catch (\Throwable $e) {
            // Historical callers may still pass archived numeric desk keys.
            $mapped = $this->workspaceModel->findWorkspaceIdByArchivedSupportBrand($key);
            if ($mapped > 0) {
                return $this->requireWorkspaceById($mapped);
            }
            throw $e;
        }
    }

    /**
     * Resolve Factor brand details only from verified map + approved HTTP API.
     *
     * @param array $workspace
     * @return array|null
     */
    protected function resolveFactorBrandForWorkspace(array $workspace)
    {
        $map = $this->workspaceModel->getCompanyMap(
            isset($workspace['id']) ? (int) $workspace['id'] : 0
        );
        $factorBrandId = is_array($map) && isset($map['factor_brand_id']) ? (int) $map['factor_brand_id'] : 0;
        $ownership = is_array($map) && isset($map['ownership_status']) ? (string) $map['ownership_status'] : '';
        $factorBrandCode = $this->workspaceModel->factorBrandCodeFromMap($map);
        if ($factorBrandCode === '' && !empty($workspace['brand_id']) && OrganizationId::isFactorBrandCode($workspace['brand_id'])) {
            $factorBrandCode = OrganizationId::normalizeBrand($workspace['brand_id']);
        }
        if ($ownership !== 'verified' || ($factorBrandCode === '' && $factorBrandId <= 0)) {
            return null;
        }

        if ($factorBrandId > 0) {
            try {
                $api = (new EfactorIdentityApiClient())->getBrandById($factorBrandId);
                if (!empty($api['available']) && !empty($api['ok']) && !empty($api['brand']) && is_array($api['brand'])) {
                    $brand = $api['brand'];
                    if ($factorBrandCode !== '') {
                        $brand['brand_code'] = $factorBrandCode;
                        $brand['factor_brand_code'] = $factorBrandCode;
                        $brand['brand_id'] = $factorBrandCode;
                    }
                    return $brand;
                }
            } catch (\Throwable $e) {
                // Optional identity API must not block verified map entry.
                log_message('warning', 'Factor brand identity lookup skipped: ' . $e->getMessage());
            }
        }

        return array(
            'id' => $factorBrandId,
            'brand_id' => $factorBrandCode,
            'brand_code' => $factorBrandCode,
            'factor_brand_code' => $factorBrandCode,
            'name' => $factorBrandCode !== ''
                ? ('Verified Factor brand ' . $factorBrandCode)
                : ('Verified Factor brand ' . $factorBrandId),
            'verified_map_only' => true
        );
    }

    /**
     * Open one verified company workspace.
     * The ERP read API must report an active customer_support grant.
     * A request parameter cannot select the company.
     *
     * @param int $erpBrandId
     * @param mixed $factorUserId
     * @return array
     */
    public function requireVerifiedCompanyWorkspace($erpBrandId, $factorUserId)
    {
        $map = $this->workspaceModel->getVerifiedMapByErpBrand($erpBrandId);
        if (!$map) {
            throw new \RuntimeException(
                'This company is not verified for a Customer Support workspace.'
            );
        }

        $workspace = $this->workspaceModel->getWorkspaceById(
            isset($map['workspace_id']) ? (int) $map['workspace_id'] : 0
        );
        if (!$workspace || (isset($workspace['status']) ? $workspace['status'] : '') !== 'Active') {
            throw new \RuntimeException(
                'The verified Customer Support workspace is not active.'
            );
        }

        $workspace = $this->requireWorkspaceById(
            isset($workspace['id']) ? (int) $workspace['id'] : 0
        );
        $decision = (new ApplicationEntryService())->decideForWorkspace(
            $workspace,
            $factorUserId,
            array()
        );
        if (empty($decision['allowed'])) {
            throw new \RuntimeException(
                isset($decision['message'])
                    ? (string) $decision['message']
                    : 'Customer Support entry was not authorized for this company.'
            );
        }
        $workspace['entry'] = $decision;
        $workspace['erp_entry'] = $decision;

        return $workspace;
    }

    /**
     * Workspaces a background worker may process.
     * The historical default desk stays eligible.
     * Another workspace is eligible only when its stored company map is verified
     * and its support brand exists. A request cannot supply the company id.
     * Pending reconciliation is not production authorization.
     *
     * @return array
     */
    public function listEligibleWorkerWorkspaces()
    {
        $eligible = array();
        foreach ($this->workspaceModel->listActiveWorkspaces() as $row) {
            $workspaceId = isset($row['id']) ? (int) $row['id'] : 0;
            $isDefault = !empty($row['is_default']);
            $mode = isset($row['organization_mode']) ? (string) $row['organization_mode'] : '';
            $map = $this->workspaceModel->getCompanyMap($workspaceId);
            $verified = $this->workspaceModel->isFactorMapVerified($map);
            $legacy = $mode === 'legacy_unresolved'
                || (is_array($map) && isset($map['ownership_status'])
                    && (string) $map['ownership_status'] === 'legacy_unresolved');
            $fixture = ($mode === 'fixture');

            if ($fixture) {
                continue;
            }
            // Workers may touch verified canonical or isolated legacy desks only.
            // is_default alone never authorizes a workspace.
            if (!$verified && !$legacy) {
                continue;
            }

            try {
                $workspace = $this->requireWorkspaceById($workspaceId);
            } catch (\Throwable $e) {
                continue;
            }
            if ($verified) {
                $workspace['worker_eligible_reason'] = 'verified_company_map';
            } else {
                $workspace['worker_eligible_reason'] = 'legacy_isolated_desk';
            }
            $eligible[] = $workspace;
        }

        return $eligible;
    }
}
