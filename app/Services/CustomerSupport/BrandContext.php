<?php

namespace App\Services\CustomerSupport;

/**
 * Customer Support brand context.
 *
 * Runtime isolation key is cs_support_workspaces.id (workspace_id).
 * Canonical Factor brand/branch are brand_id (BR…) / branch_id (BH…).
 * Active authority is workspace_id + brand_id (BR…) / branch_id (BH…).
 * Numeric support_brand_id is archive-only after Build 52.
 *
 * This does not follow ERP current_brand_id.
 * This never writes to factor_db2.
 * PHP 7.4.33 compatible.
 */
class BrandContext
{
    /** @var BrandContext|null */
    protected static $instance = null;

    /** @var int local support isolation key (deprecated dual-read; prefer workspace_id) */
    protected $brandId = 0;

    /** @var int */
    protected $workspaceId = 0;

    /** @var array|null */
    protected $brand = null;

    /** @var array|null */
    protected $workspace = null;

    /**
     * Request-scoped instance.
     *
     * @return BrandContext
     */
    public static function current()
    {
        if (!(self::$instance instanceof self)) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Activate the configured support workspace isolation brand.
     *
     * @param array|null $workspace
     * @return int
     */
    public function activate(array $workspace = null)
    {
        if ($workspace === null) {
            // Never fall back to a global default desk. Prefer an explicit
            // session workspace id; human entry must use WorkspaceResolutionService.
            $sessionWorkspaceId = 0;
            try {
                if (function_exists('session')) {
                    $sessionWorkspaceId = (int) session()->get('cs_workspace_id');
                }
            } catch (\Throwable $ignore) {
                $sessionWorkspaceId = 0;
            }
            if ($sessionWorkspaceId > 0) {
                $workspace = (new SupportWorkspaceService())->requireWorkspaceById($sessionWorkspaceId);
            } else {
                throw new \RuntimeException(
                    'No Factor-authorized Customer Support workspace is active. Select a verified workspace.'
                );
            }
        }

        $workspaceId = isset($workspace['id']) ? (int) $workspace['id'] : 0;
        if ($workspaceId <= 0) {
            throw new \RuntimeException(
                'Customer Support workspace activation requires a stable workspace id.'
            );
        }

        // Build 52: legacy getBrandId() returns workspace id for call-site compat.
        // Active authority is workspace_id + canonical brand_id (BR…) / branch_id (BH…).
        $brandId = $workspaceId;

        // Never look up local workspace ids in factor_db2.brands — not interchangeable.
        $factorBrand = null;
        if (isset($workspace['factor_brand']) && is_array($workspace['factor_brand'])
            && !empty($workspace['factor_brand']['id'])
        ) {
            $factorBrand = $workspace['factor_brand'];
            $workspace['resolved_factor_brand_id'] = (int) $factorBrand['id'];
        }

        $workspaceName = isset($workspace['workspace_name'])
            ? trim((string) $workspace['workspace_name'])
            : '';
        if ($workspaceName === '') {
            $workspaceName = 'Customer Support workspace ' . $workspaceId;
        }

        $brand = array(
            'id' => $workspaceId,
            'name' => $factorBrand && !empty($factorBrand['name'])
                ? (string) $factorBrand['name']
                : $workspaceName,
            'cs_local_brand' => true,
            'workspace_id' => $workspaceId,
        );
        if (!empty($workspace['workspace_key'])) {
            $brand['workspace_key'] = (string) $workspace['workspace_key'];
        }
        if (!empty($workspace['brand_id']) && OrganizationId::isFactorBrandCode($workspace['brand_id'])) {
            $brand['factor_canonical_brand_id'] = OrganizationId::normalizeBrand($workspace['brand_id']);
            $brand['brand_id'] = $brand['factor_canonical_brand_id'];
        }
        if (!empty($workspace['organization_mode'])) {
            $brand['organization_mode'] = (string) $workspace['organization_mode'];
        }
        if (!empty($workspace['primary_branch_id']) && OrganizationId::isFactorBranchCode($workspace['primary_branch_id'])) {
            $brand['primary_branch_id'] = OrganizationId::normalizeBranch($workspace['primary_branch_id']);
        }
        if ($factorBrand) {
            $brand['factor_brand_id'] = (int) $factorBrand['id'];
            // Factor payload may expose brand_id / brand_code / factor_brand_code as BR…
            foreach (array('brand_id', 'brand_code', 'factor_brand_code', 'factor_canonical_brand_id') as $key) {
                if (!empty($factorBrand[$key]) && OrganizationId::isFactorBrandCode($factorBrand[$key])) {
                    $brand['factor_canonical_brand_id'] = OrganizationId::normalizeBrand($factorBrand[$key]);
                    $brand['brand_id'] = $brand['factor_canonical_brand_id'];
                    break;
                }
            }
        }
        if (isset($workspace['company_map']) && is_array($workspace['company_map'])) {
            foreach (array('brand_id', 'factor_brand_code') as $key) {
                if (!empty($workspace['company_map'][$key]) && OrganizationId::isFactorBrandCode($workspace['company_map'][$key])) {
                    $brand['factor_canonical_brand_id'] = OrganizationId::normalizeBrand($workspace['company_map'][$key]);
                    $brand['brand_id'] = $brand['factor_canonical_brand_id'];
                    break;
                }
            }
            if (!empty($workspace['company_map']['primary_branch_id'])
                && OrganizationId::isFactorBranchCode($workspace['company_map']['primary_branch_id'])
            ) {
                $brand['primary_branch_id'] = OrganizationId::normalizeBranch(
                    $workspace['company_map']['primary_branch_id']
                );
            }
        }

        $this->workspace = $workspace;
        $this->brandId = $brandId;
        $this->workspaceId = isset($workspace['id']) ? (int) $workspace['id'] : 0;
        $this->brand = $brand;

        $this->persistSessionBrandId($brandId);
        $this->persistSessionWorkspaceId($this->workspaceId);

        return $this->brandId;
    }

    /**
     * Stable Customer Support workspace id (cs_support_workspaces.id).
     *
     * @return int
     */
    public function getWorkspaceId()
    {
        if ($this->workspaceId > 0) {
            return $this->workspaceId;
        }
        $this->getBrandId();
        if (is_array($this->workspace) && !empty($this->workspace['id'])) {
            $this->workspaceId = (int) $this->workspace['id'];
        }

        return $this->workspaceId;
    }

    /**
     * Activate an explicit workspace for background/CLI mailbox processing.
     * Argument is cs_support_workspaces.id (Build 52). Legacy archived numeric
     * desk keys are resolved via SupportWorkspaceService when needed.
     *
     * @param int $workspaceId
     * @return int workspace id (also exposed via getBrandId() for legacy callers)
     */
    public function activateBrandId($workspaceId)
    {
        return $this->activateWorkspaceId($workspaceId);
    }

    /**
     * @param int $workspaceId
     * @return int
     */
    public function activateWorkspaceId($workspaceId)
    {
        $workspaceId = (int) $workspaceId;
        if ($workspaceId <= 0) {
            throw new \RuntimeException('A valid Customer Support workspace id is required.');
        }

        if ($this->workspaceId === $workspaceId && is_array($this->brand) && (int) $this->workspaceId === $workspaceId) {
            return $this->workspaceId;
        }

        $workspace = (new SupportWorkspaceService())->requireWorkspaceById($workspaceId);
        $this->activate($workspace);

        return $this->workspaceId;
    }

    /**
     * Session is optional for CLI workers; in-memory brand remains authoritative.
     *
     * @param int $brandId
     * @return void
     */
    protected function persistSessionBrandId($brandId)
    {
        try {
            if (function_exists('session')) {
                session()->set('cs_brand_id', (int) $brandId);
            }
        } catch (\Throwable $ignore) {
            // CLI / missing session store must not block mailbox workers.
        }
    }

    /**
     * @param int $workspaceId
     * @return void
     */
    protected function persistSessionWorkspaceId($workspaceId)
    {
        try {
            if (function_exists('session')) {
                session()->set('cs_workspace_id', (int) $workspaceId);
            }
        } catch (\Throwable $ignore) {
        }
    }

    /**
     * @return int
     */
    public function getBrandId()
    {
        if ($this->brandId > 0) {
            return $this->brandId;
        }

        $sessionBrandId = 0;
        try {
            if (function_exists('session')) {
                $sessionBrandId = (int) session()->get('cs_brand_id');
            }
        } catch (\Throwable $ignore) {
            $sessionBrandId = 0;
        }

        if ($sessionBrandId > 0 && $this->workspaceId > 0 && $sessionBrandId === $this->workspaceId) {
            $this->brandId = $sessionBrandId;
            return $this->brandId;
        }

        $sessionWorkspaceId = 0;
        try {
            if (function_exists('session')) {
                $sessionWorkspaceId = (int) session()->get('cs_workspace_id');
            }
        } catch (\Throwable $ignore) {
            $sessionWorkspaceId = 0;
        }
        if ($sessionWorkspaceId > 0) {
            return $this->activateWorkspaceId($sessionWorkspaceId);
        }

        return $this->activate();
    }

    /**
     * @return array|null
     */
    public function getBrand()
    {
        $this->getBrandId();
        return $this->brand;
    }

    /**
     * @deprecated Build 52 — returns workspace id for legacy callers.
     *
     * @return int
     */
    public function getSupportBrandId()
    {
        return $this->getWorkspaceId() > 0 ? $this->getWorkspaceId() : $this->getBrandId();
    }

    /**
     * Canonical Factor brand code (BR…) when the workspace map/entry verified one.
     *
     * @return string
     */
    public function getFactorBrandCode()
    {
        $this->getBrandId();
        if (is_array($this->brand) && !empty($this->brand['factor_canonical_brand_id'])) {
            return OrganizationId::normalizeBrand($this->brand['factor_canonical_brand_id']);
        }
        if (is_array($this->workspace)) {
            foreach (array('brand_id', 'factor_brand_code', 'factor_canonical_brand_id') as $key) {
                if (!empty($this->workspace[$key]) && OrganizationId::isFactorBrandCode($this->workspace[$key])) {
                    return OrganizationId::normalizeBrand($this->workspace[$key]);
                }
            }
            if (isset($this->workspace['company_map']) && is_array($this->workspace['company_map'])) {
                foreach (array('brand_id', 'factor_brand_code') as $key) {
                    if (!empty($this->workspace['company_map'][$key])
                        && OrganizationId::isFactorBrandCode($this->workspace['company_map'][$key])
                    ) {
                        return OrganizationId::normalizeBrand($this->workspace['company_map'][$key]);
                    }
                }
            }
        }

        return '';
    }

    /**
     * @return array|null
     */
    public function getWorkspace()
    {
        $this->getBrandId();
        return $this->workspace;
    }

    /**
     * @return bool
     */
    public function hasBrand()
    {
        try {
            return $this->getBrandId() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Map a legacy support_brand_id (or workspace id) to cs_support_workspaces.id.
     * Preferred org scope for services after Build 51.
     *
     * @param mixed $supportBrandOrWorkspaceId
     * @return int
     */
    public function resolveWorkspaceIdFor($supportBrandOrWorkspaceId = null)
    {
        if ($supportBrandOrWorkspaceId === null || $supportBrandOrWorkspaceId === '') {
            return $this->getWorkspaceId();
        }

        $key = (int) $supportBrandOrWorkspaceId;
        if ($key <= 0) {
            return 0;
        }

        $ctxWs = $this->getWorkspaceId();
        $ctxBrand = (int) $this->brandId;
        if ($ctxWs <= 0) {
            try {
                $ctxBrand = (int) $this->getBrandId();
                $ctxWs = $this->getWorkspaceId();
            } catch (\Throwable $ignore) {
            }
        }
        if ($ctxWs > 0 && ($ctxBrand === $key || $ctxWs === $key)) {
            return $ctxWs;
        }

        try {
            $db = \Config\CustomerSupport_Database::ci();
            $byId = $db->table('cs_support_workspaces')
                ->select('id')
                ->where('id', $key)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();
            if ($byId && !empty($byId['id'])) {
                return (int) $byId['id'];
            }
            if ($db->tableExists('cs_org_legacy_support_brand_archive')) {
                $archived = $db->table('cs_org_legacy_support_brand_archive')
                    ->select('workspace_id')
                    ->where('table_name', 'cs_support_workspaces')
                    ->where('support_brand_id', $key)
                    ->where('workspace_id IS NOT NULL', null, false)
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();
                if ($archived && !empty($archived['workspace_id'])) {
                    return (int) $archived['workspace_id'];
                }
            }
        } catch (\Throwable $ignore) {
        }

        return 0;
    }

    /**
     * Require a resolved workspace id (throws when unavailable).
     *
     * @param mixed $supportBrandOrWorkspaceId
     * @return int
     */
    public function requireWorkspaceId($supportBrandOrWorkspaceId = null)
    {
        $workspaceId = $this->resolveWorkspaceIdFor($supportBrandOrWorkspaceId);
        if ($workspaceId <= 0) {
            throw new \RuntimeException('No Customer Support workspace is currently selected.');
        }

        return $workspaceId;
    }

    public function clear()
    {
        $this->brandId = 0;
        $this->workspaceId = 0;
        $this->brand = null;
        $this->workspace = null;
        try {
            if (function_exists('session')) {
                session()->remove('cs_brand_id');
                session()->remove('cs_workspace_id');
            }
        } catch (\Throwable $ignore) {
        }
    }

    public static function reset()
    {
        if (self::$instance instanceof self) {
            self::$instance->clear();
        }
        self::$instance = null;
    }
}
