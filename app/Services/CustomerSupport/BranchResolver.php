<?php

namespace App\Services\CustomerSupport;

/**
 * Factor branch reader backed by authenticated Factor HTTP only.
 *
 * - Factor branch key = BH… (varchar), Factor company key = BR… (varchar).
 * - membership/check proves one specific user/BR/BH match.
 * - No all-branches catalogue exists in the supplied Factor API routes.
 * - findByBrandId therefore discovers only KNOWN BR/BH candidates (CS local
 *   mappings + active Factor module-grant BHs) and rechecks each via HTTP.
 * - None of these methods grants Customer Support roles or module access.
 *
 * PHP 7.4.33 compatible.
 */
class BranchResolver
{
    /** @var FactorModuleAuthHttpClient */
    protected $factor;
    /** @var array */
    protected $cache = array();

    public function __construct(FactorModuleAuthHttpClient $factor = null)
    {
        $this->factor = $factor ?: new FactorModuleAuthHttpClient();
    }

    /**
     * Lookup a BH in the active BR context, or a unique previously verified
     * BR mapping in the local CS DB; always recheck BR/BH via Factor HTTP.
     *
     * @param mixed $branchId Factor BH code
     * @return array|null
     */
    public function findById($branchId)
    {
        $bh = OrganizationId::normalizeBranch($branchId);
        if ($bh === '' || $bh === 'all') {
            return null;
        }
        $brandCode = $this->contextBrandCode();
        if ($brandCode === '') {
            $brandCode = $this->knownBrandForBranch($bh);
        }
        return $brandCode !== '' ? $this->verifiedLookup($brandCode, $bh) : null;
    }

    /**
     * KNOWN active BHs for a brand, not the entire Factor branch catalogue.
     * New/unmapped branches require an approved branch-listing API.
     *
     * @param mixed $brandId Canonical BR
     * @param bool $activeOnly Factor membership returns active branches only.
     * @return array
     */
    public function findByBrandId($brandId, $activeOnly = true)
    {
        $br = OrganizationId::normalizeBrand($brandId);
        $actor = $this->factor->currentFactorUserId();
        if ($br === '' || $actor <= 0 || $this->factor->verifiedBrandMembership($actor, $br) === null) {
            return array();
        }

        $candidates = $this->localCandidateBranches($br);
        $grants = $this->factor->listModuleGrants($actor, $br);
        if (!empty($grants['ok'])) {
            foreach ($grants['access'] as $grant) {
                if (!is_array($grant)
                    || strtolower(trim((string) (isset($grant['module_key']) ? $grant['module_key'] : ''))) !== 'customer_support'
                    || strtolower(trim((string) (isset($grant['access_status']) ? $grant['access_status'] : ''))) !== 'active'
                    || OrganizationId::normalizeBrand(isset($grant['brand_id']) ? $grant['brand_id'] : '') !== $br) {
                    continue;
                }
                $bh = OrganizationId::normalizeBranch(isset($grant['branch_id']) ? $grant['branch_id'] : '');
                if ($bh !== '' && $bh !== 'all') {
                    $candidates[$bh] = true;
                }
            }
        }

        $rows = array();
        foreach (array_keys($candidates) as $bh) {
            $row = $this->verifiedLookup($br, $bh);
            if ($row !== null) {
                $rows[] = $row;
            }
        }
        usort($rows, function ($a, $b) {
            $first = strcmp((string) $a['name'], (string) $b['name']);
            return $first !== 0 ? $first : strcmp((string) $a['id'], (string) $b['id']);
        });
        return $rows;
    }

    /** @param mixed $branchId @param mixed $brandId @return bool */
    public function belongsToBrand($branchId, $brandId)
    {
        return $this->verifiedLookup($brandId, $branchId) !== null;
    }

    /** @param mixed $branchId @param mixed $brandId @return bool */
    public function isValidForBrand($branchId, $brandId)
    {
        return $this->verifiedLookup($brandId, $branchId) !== null;
    }

    /** @param mixed $branchId @return bool */
    public function isActive($branchId)
    {
        return $this->findById($branchId) !== null;
    }

    /**
     * No authoritative 'is_head_office' is returned by the inspected Factor
     * membership API. Never equate 'primary_branch_id' with head office.
     * @param mixed $brandId
     * @return array|null
     */
    public function findHeadOffice($brandId)
    {
        return null;
    }

    /**
     * @param mixed $brandId
     * @param mixed $branchId
     * @return array|null
     */
    protected function verifiedLookup($brandId, $branchId)
    {
        $br = OrganizationId::normalizeBrand($brandId);
        $bh = OrganizationId::normalizeBranch($branchId);
        $actor = $this->factor->currentFactorUserId();
        if ($actor <= 0 || $br === '' || $bh === '' || $bh === 'all') {
            return null;
        }
        $key = $actor . '|' . $br . '|' . $bh;
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }
        $branch = $this->factor->verifiedBranch($actor, $br, $bh);
        if (!is_array($branch)) {
            return $this->cache[$key] = null;
        }

        $name = isset($branch['branch_name']) ? trim((string) $branch['branch_name']) : '';
        $code = isset($branch['branch_code']) ? trim((string) $branch['branch_code']) : '';
        return $this->cache[$key] = array(
            'id' => $bh,
            'branch_id' => $bh,
            'brand_id' => $br,
            'branch_code' => $code !== '' ? $code : $bh,
            'name' => $name !== '' ? $name : $bh,
            'branch_name' => $name !== '' ? $name : $bh,
            'status' => 'active',
            'is_head_office' => null,
            'contact_email' => null,
            'contact_phone' => null,
            'address_line1' => null,
            'city' => null,
            'state' => null,
            'country' => null,
            'postal_code' => null,
            'created_at' => null,
            'updated_at' => null,
            'verified_factor_membership' => true,
            'source' => 'factor_membership_http'
        );
    }

    /**
     * Prefer the already Factor-authorized local workspace context.
     * @return string
     */
    protected function contextBrandCode()
    {
        try {
            return BrandContext::current()->getFactorBrandCode();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Read-only local BR association for a BH, never identity authority.
     * Ambiguous mappings cannot be guessed.
     *
     * @param string $bh
     * @return string
     */
    protected function knownBrandForBranch($bh)
    {
        $brands = array();
        try {
            $db = \Config\CustomerSupport_Database::ci();
            $ws = $db->table('cs_support_workspaces')
                ->select('brand_id')->where('primary_branch_id', $bh)->get()->getResultArray();
            foreach ($ws as $row) {
                $br = OrganizationId::normalizeBrand(isset($row['brand_id']) ? $row['brand_id'] : '');
                if ($br !== '') { $brands[$br] = true; }
            }
        } catch (\Throwable $e) {
            // Optional local mapping; an API check is always required below.
        }
        try {
            $db = \Config\CustomerSupport_Database::ci();
            $access = $db->table('cs_people_branch_access')
                ->select('brand_id')->where('branch_id', $bh)->get()->getResultArray();
            foreach ($access as $row) {
                $br = OrganizationId::normalizeBrand(isset($row['brand_id']) ? $row['brand_id'] : '');
                if ($br !== '') { $brands[$br] = true; }
            }
        } catch (\Throwable $e) {
        }
        return count($brands) === 1 ? (string) key($brands) : '';
    }

    /**
     * Find candidate BH values previously stored in CS for this BR.
     * ONLY Factor HTTP may approve them as valid branches.
     *
     * @param string $br
     * @return array<string,bool>
     */
    protected function localCandidateBranches($br)
    {
        $candidates = array();
        $tables = array(
            array('cs_support_workspaces', 'brand_id', 'primary_branch_id'),
            array('cs_company_workspaces', 'brand_id', 'primary_branch_id'),
            array('cs_people_branch_access', 'brand_id', 'branch_id'),
            array('cs_user_roles', 'brand_id', 'branch_id')
        );
        try {
            $db = \Config\CustomerSupport_Database::ci();
            foreach ($tables as $table) {
                try {
                    $rows = $db->table($table[0])->select($table[2])
                        ->where($table[1], $br)->get()->getResultArray();
                    foreach ($rows as $row) {
                        $bh = OrganizationId::normalizeBranch(isset($row[$table[2]]) ? $row[$table[2]] : '');
                        if ($bh !== '' && $bh !== 'all') {
                            $candidates[$bh] = true;
                        }
                    }
                } catch (\Throwable $ignored) {
                    // Not every optional mapping table exists in every deployment.
                }
            }
        } catch (\Throwable $e) {
            // Remote module-grant candidates may still be available.
        }
        return $candidates;
    }

    /** No Factor DB connection exists; retained for source compatibility. */
    public function close()
    {
        $this->cache = array();
    }
}
