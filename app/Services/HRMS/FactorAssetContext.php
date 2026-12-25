<?php

namespace App\Services\HRMS;

/** Request-scoped Factor actor for HRMS to Factor HTTP calls. PHP 7.4.33. */
class FactorAssetContext
{
    /** @var string */
    private static $brandId = '';
    /** @var int */
    private static $actorUserId = 0;
    /** @var array<string,string> */
    private static $branchCache = array();

    public static function remember($brandId, $actorUserId)
    {
        $brand = FactorOrganizationKey::id($brandId);
        if ($brand !== '') {
            self::$brandId = $brand;
        }
        $actorUserId = (int) $actorUserId;
        if ($actorUserId > 0) {
            self::$actorUserId = $actorUserId;
        }
    }

    public static function brandId()
    {
        return self::$brandId;
    }

    public static function actorUserId()
    {
        return self::$actorUserId;
    }

    /**
     * Primary HRMS branch for a linked Factor user. Empty is not company-wide.
     */
    public static function employeeBranch($brandId, $factorUserId)
    {
        $brandId = FactorOrganizationKey::id($brandId);
        $factorUserId = (int) $factorUserId;
        if ($brandId === '' || $factorUserId <= 0) {
            return '';
        }
        $cacheKey = $brandId . '|' . $factorUserId;
        if (isset(self::$branchCache[$cacheKey])) {
            return self::$branchCache[$cacheKey];
        }
        try {
            $row = \Config\HRMS_Database::ci()->table('hrms_users')
                ->select('branch_id')
                ->where('brand_id', $brandId)
                ->where('factor_user_id', $factorUserId)
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
        } catch (\Throwable $e) {
            self::$branchCache[$cacheKey] = '';
            return '';
        }
        $raw = trim((string) ($row['branch_id'] ?? ''));
        $token = strtolower($raw);
        if (in_array($token, array('all', 'all_branches', 'all branches', 'company', 'company-wide', 'company_wide'), true)) {
            self::$branchCache[$cacheKey] = 'all branches';
            return 'all branches';
        }
        self::$branchCache[$cacheKey] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($raw);
        return self::$branchCache[$cacheKey];
    }
}
