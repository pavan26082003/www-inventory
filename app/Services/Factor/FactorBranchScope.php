<?php

namespace App\Services\Factor;

/**
 * Decode/encode Factor branch scope stored in access, user_module_access, subscriptions.
 * Supports JSON arrays, legacy scalar BH ids, comma-separated ids, and legacy "All branches" tokens.
 * PHP 7.4 compatible.
 */
class FactorBranchScope
{
    /**
     * Legacy company-wide markers (subscriptions and older rows).
     *
     * @param mixed $raw
     */
    public static function isLegacyCompanyWideToken($raw)
    {
        $value = strtolower(trim((string) $raw));
        if ($value === '') {
            return false;
        }
        if (strcasecmp(trim((string) $raw), 'All branches') === 0) {
            return true;
        }
        return in_array($value, array(
            '0',
            'all',
            'all_branches',
            'all branches',
            'company',
            'company-wide',
            'company_wide',
        ), true);
    }

    /**
     * @param mixed $raw
     * @return array<int,string> normalized BH ids (empty when none)
     */
    public static function decodeList($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '' || self::isLegacyCompanyWideToken($raw)) {
            return array();
        }
        if ($raw !== '' && $raw[0] === '[') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $out = array();
                foreach ($decoded as $item) {
                    $id = FactorBranchId::normalize($item);
                    if ($id !== '') {
                        $out[$id] = $id;
                    }
                }
                return array_values($out);
            }
        }
        if (strpos($raw, ',') !== false) {
            $out = array();
            foreach (explode(',', $raw) as $part) {
                $id = FactorBranchId::normalize($part);
                if ($id !== '') {
                    $out[$id] = $id;
                }
            }
            return array_values($out);
        }
        $one = FactorBranchId::normalize($raw);
        return $one !== '' ? array($one) : array();
    }

    /**
     * @param mixed $stored
     * @param mixed $branchKey
     */
    public static function containsBranch($stored, $branchKey)
    {
        $branchKey = FactorBranchId::normalize($branchKey);
        if ($branchKey === '') {
            return false;
        }
        if (self::isLegacyCompanyWideToken($stored)) {
            return true;
        }
        $list = self::decodeList($stored);
        return in_array($branchKey, $list, true);
    }

    /**
     * Subscription branch scope (JSON array and legacy All branches).
     *
     * @param mixed $stored
     * @param mixed $branchKey
     */
    public static function subscriptionCoversBranch($stored, $branchKey)
    {
        return self::containsBranch($stored, $branchKey);
    }

    /**
     * @param array<int,string> $branchIds
     */
    public static function encodeList(array $branchIds)
    {
        $normalized = array();
        foreach ($branchIds as $id) {
            $id = FactorBranchId::normalize($id);
            if ($id !== '') {
                $normalized[$id] = $id;
            }
        }
        ksort($normalized);
        return json_encode(array_values($normalized));
    }

    /**
     * @param mixed $stored
     * @param mixed $branchKey
     */
    public static function mergeBranch($stored, $branchKey)
    {
        $branchKey = FactorBranchId::normalize($branchKey);
        if ($branchKey === '') {
            return self::encodeList(self::decodeList($stored));
        }
        if (self::isLegacyCompanyWideToken($stored)) {
            return self::encodeList(array($branchKey));
        }
        $list = self::decodeList($stored);
        $map = array();
        foreach ($list as $id) {
            $map[$id] = $id;
        }
        $map[$branchKey] = $branchKey;
        return self::encodeList(array_values($map));
    }

    /**
     * @param mixed $stored
     * @param mixed $branchKey
     */
    public static function removeBranch($stored, $branchKey)
    {
        $branchKey = FactorBranchId::normalize($branchKey);
        $map = array();
        foreach (self::decodeList($stored) as $id) {
            $map[$id] = $id;
        }
        if ($branchKey !== '') {
            unset($map[$branchKey]);
        }
        return self::encodeList(array_values($map));
    }

    /**
     * Build stored branch_id for grant/write from request scope.
     *
     * @param mixed $branchRequest
     * @param array<int,string> $allActiveBranchIds when grant is company-wide
     */
    public static function storageFromGrantRequest($branchRequest, array $allActiveBranchIds = array())
    {
        $raw = trim((string) $branchRequest);
        if ($raw === '' || self::isLegacyCompanyWideToken($raw) || self::isAllBranchesRequest($raw)) {
            if ($allActiveBranchIds) {
                return self::encodeList($allActiveBranchIds);
            }
            return self::encodeList(array());
        }
        $one = FactorBranchId::normalize($raw);
        return $one !== '' ? self::encodeList(array($one)) : self::encodeList(array());
    }

    /**
     * @param mixed $value
     */
    public static function isAllBranchesRequest($value)
    {
        return self::isLegacyCompanyWideToken($value);
    }
}