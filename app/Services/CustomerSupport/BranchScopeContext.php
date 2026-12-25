<?php

namespace App\Services\CustomerSupport;

/**
 * BranchScopeContext
 *
 * Optional subordinate scope inside the already-established BrandContext.
 * Active Factor branch id is a BH… string (or null = all authorized).
 *
 * PHP 7.4.33 compatible.
 */
class BranchScopeContext
{
    /** @var BranchScopeContext|null */
    protected static $instance = null;

    /** @var string|null BH… or null = all authorized branches */
    protected $branchId = null;

    /** @var array|null */
    protected $branch = null;

    /** @var bool */
    protected $resolved = false;

    /**
     * @return BranchScopeContext
     */
    public static function current()
    {
        if (!(self::$instance instanceof self)) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * @return void
     */
    public static function reset()
    {
        self::$instance = null;
    }

    /**
     * Activate branch scope for the current BrandContext Factor brand.
     *
     * @param mixed $requestedBranchId BH… / null / empty = all authorized
     * @param string|int|null $factorUserId
     * @return string|null
     */
    public function activate($requestedBranchId = null, $factorUserId = null)
    {
        $workspaceId = (int) BrandContext::current()->getWorkspaceId();
        if ($workspaceId <= 0) {
            throw new \RuntimeException(
                'Branch scope requires an active Customer Support workspace.'
            );
        }

        $brandCode = $this->currentFactorBrandCode();
        $requested = OrganizationId::normalizeBranch($requestedBranchId);
        if ($requested === 'all') {
            $requested = '';
        }

        if ($requested === '') {
            $this->branchId = null;
            $this->branch = null;
            $this->resolved = true;
            try {
                if (function_exists('session')) {
                    session()->remove('cs_branch_id');
                }
            } catch (\Throwable $e) {
            }
            return null;
        }

        if ($brandCode === '') {
            throw new \RuntimeException(
                'Branch scope requires a verified Factor brand code (BR…) on the active workspace.'
            );
        }

        $actor = (int) $factorUserId;
        if ($actor <= 0) {
            $actor = (new FactorModuleAuthHttpClient())->currentFactorUserId();
        }
        $validation = (new BranchValidationService())->validateWritableBranch(
            $workspaceId,
            $requested,
            $actor
        );

        if (empty($validation['ok'])) {
            throw new \RuntimeException(
                isset($validation['message'])
                    ? (string) $validation['message']
                    : 'The selected branch is not authorized for this workspace.'
            );
        }

        $resolver = new BranchResolver();
        $branch = $resolver->findById($requested);
        if (!is_array($branch) || OrganizationId::normalizeBrand(isset($branch['brand_id']) ? $branch['brand_id'] : '') !== $brandCode) {
            throw new \RuntimeException('The requested BH branch could not be verified for this BR workspace.');
        }

        $this->branchId = $requested;
        $this->branch = $branch;
        $this->resolved = true;
        try {
            if (function_exists('session')) {
                session()->set('cs_branch_id', $requested);
            }
        } catch (\Throwable $e) {
        }

        return $this->branchId;
    }

    /**
     * @param string|int|null $factorUserId
     * @return string|null
     */
    public function restoreFromSession($factorUserId = null)
    {
        $sessionBranchId = '';
        try {
            if (function_exists('session')) {
                $sessionBranchId = OrganizationId::normalizeBranch(session()->get('cs_branch_id'));
            }
        } catch (\Throwable $e) {
            $sessionBranchId = '';
        }

        if ($sessionBranchId === '' || $sessionBranchId === 'all') {
            $this->branchId = null;
            $this->branch = null;
            $this->resolved = true;
            return null;
        }

        try {
            return $this->activate($sessionBranchId, $factorUserId);
        } catch (\Throwable $e) {
            try {
                if (function_exists('session')) {
                    session()->remove('cs_branch_id');
                }
            } catch (\Throwable $ignore) {
            }
            $this->branchId = null;
            $this->branch = null;
            $this->resolved = true;
            log_message(
                'warning',
                'Customer Support discarded invalid branch scope: ' . $e->getMessage()
            );
            return null;
        }
    }

    /**
     * @return string|null
     */
    public function getBranchId()
    {
        if (!$this->resolved) {
            $this->restoreFromSession();
        }

        return $this->branchId;
    }

    /**
     * @return array|null
     */
    public function getBranch()
    {
        $this->getBranchId();
        return $this->branch;
    }

    /**
     * @return string
     */
    protected function currentFactorBrandCode()
    {
        $workspace = BrandContext::current()->getWorkspace();
        if (is_array($workspace)) {
            if (!empty($workspace['brand_id']) && OrganizationId::isFactorBrandCode($workspace['brand_id'])) {
                return OrganizationId::normalizeBrand($workspace['brand_id']);
            }
            if (!empty($workspace['company_map']['brand_id']) && OrganizationId::isFactorBrandCode($workspace['company_map']['brand_id'])) {
                return OrganizationId::normalizeBrand($workspace['company_map']['brand_id']);
            }
        }

        $brand = BrandContext::current()->getBrand();
        if (is_array($brand)) {
            foreach (array('factor_canonical_brand_id', 'brand_id') as $key) {
                if (!empty($brand[$key]) && OrganizationId::isFactorBrandCode($brand[$key])) {
                    return OrganizationId::normalizeBrand($brand[$key]);
                }
            }
        }

        return '';
    }
}
