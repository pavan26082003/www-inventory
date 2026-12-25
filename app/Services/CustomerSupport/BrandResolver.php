<?php

namespace App\Services\CustomerSupport;

/**
 * Read Factor brands through authenticated Factor HTTP only.
 * Canonical Factor brand IDs are BR… strings; CS workspace IDs remain numeric.
 *
 * A legacy numeric Factor brand ID cannot be authoritatively mapped by the
 * supplied Factor API. Such lookups return null rather than guessing.
 *
 * PHP 7.4.33 compatible.
 */
class BrandResolver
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
     * @param mixed $brandId Canonical Factor BR code, NOT CS workspace ID.
     * @return array|null
     */
    public function getBrandById($brandId)
    {
        $code = OrganizationId::normalizeBrand($brandId);
        if ($code === '') {
            return null;
        }
        if (array_key_exists($code, $this->cache)) {
            return $this->cache[$code];
        }

        $actorId = $this->factor->currentFactorUserId();
        $membership = $this->factor->verifiedBrandMembership($actorId, $code);
        if (!is_array($membership)) {
            return $this->cache[$code] = null;
        }

        // Factor's membership/check does not provide a full company profile.
        // Return only known fields; never invent a logo, contact, or owner.
        $name = '';
        $memberships = $this->factor->listMemberships($actorId);
        if (!empty($memberships['ok'])) {
            foreach ($memberships['memberships'] as $row) {
                if (OrganizationId::normalizeBrand(isset($row['brand_id']) ? $row['brand_id'] : '') === $code
                    && isset($row['brand_name']) && trim((string) $row['brand_name']) !== '') {
                    $name = trim((string) $row['brand_name']);
                    break;
                }
            }
        }

        $owner = $this->factor->currentOwnerCheck($actorId, $code);
        if ($name === '' && is_array($owner) && !empty($owner['data']['brand_name'])) {
            $name = trim((string) $owner['data']['brand_name']);
        }

        if ($name === '') {
            $name = $this->localWorkspaceName($code);
        }

        $brand = array(
            'id' => $code,
            'brand_id' => $code,
            'brand_code' => $code,
            'name' => $name !== '' ? $name : $code,
            'status' => 'active',
            'user_id' => is_array($owner) && !empty($owner['current_owner_user_id'])
                ? (int) $owner['current_owner_user_id'] : null,
            'current_owner_user_id' => is_array($owner) && !empty($owner['current_owner_user_id'])
                ? (int) $owner['current_owner_user_id'] : null,
            'brandlogo' => null,
            'website_url' => null,
            'social_media' => null,
            'contact_email' => null,
            'headquarters_location' => null,
            'parent_company' => null,
            'brand_description' => null,
            'key_products' => null,
            'verified_factor_membership' => true,
            'source' => 'factor_membership_http'
        );
        return $this->cache[$code] = $brand;
    }

    /**
     * Membership-scoped existence check; not a global public brand catalogue.
     *
     * @param mixed $brandId
     * @return bool
     */
    public function brandExists($brandId)
    {
        return $this->getBrandById($brandId) !== null;
    }

    /**
     * Resolve the first BR belonging to the requested authenticated Factor user.
     * No legacy brands.user_id SQL or numeric-ID fallback.
     *
     * @param mixed $userId
     * @return array|null
     */
    public function getBrandByUserId($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0 || $this->factor->currentFactorUserId() !== $userId) {
            return null;
        }
        $result = $this->factor->listMemberships($userId);
        if (empty($result['ok'])) {
            return null;
        }
        $seen = array();
        foreach ($result['memberships'] as $membership) {
            if (!is_array($membership)) {
                continue;
            }
            $code = OrganizationId::normalizeBrand(isset($membership['brand_id']) ? $membership['brand_id'] : '');
            if ($code === '' || isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            // Legacy brands.user_id creator is not an Owner decision.
            $owner = $this->factor->currentOwnerCheck($userId, $code);
            if (!is_array($owner) || empty($owner['is_current_owner'])) {
                continue;
            }
            $brand = $this->getBrandById($code);
            if ($brand) {
                return $brand;
            }
        }
        return null;
    }

    /**
     * @param mixed $brandId Factor BR code
     * @return array|null
     */
    public function getCompanyInfo($brandId)
    {
        $brand = $this->getBrandById($brandId);
        if (!$brand) {
            return null;
        }
        return array(
            'brand_id' => $brand['brand_id'],
            'name' => $brand['name'],
            'logo' => $brand['brandlogo'],
            'website_url' => $brand['website_url'],
            'social_media' => $brand['social_media'],
            'contact_email' => $brand['contact_email'],
            'headquarters_location' => $brand['headquarters_location'],
            'parent_company' => $brand['parent_company'],
            'brand_description' => $brand['brand_description'],
            'key_products' => $brand['key_products']
        );
    }

    /**
     * Read local workspace name as display-only fallback, NEVER as permission.
     * @param string $brandCode
     * @return string
     */
    protected function localWorkspaceName($brandCode)
    {
        try {
            $db = \Config\CustomerSupport_Database::ci();
            $row = $db->table('cs_support_workspaces')
                ->select('workspace_name')
                ->where('brand_id', $brandCode)
                ->limit(1)->get()->getRowArray();
            if (is_array($row) && !empty($row['workspace_name'])) {
                return trim((string) $row['workspace_name']);
            }
        } catch (\Throwable $e) {
            // Display enrichment is optional; NEVER fall back to Factor SQL.
        }
        return '';
    }

    /** No database connection is opened; retained for caller compatibility. */
    public function close()
    {
        $this->cache = array();
    }
}
