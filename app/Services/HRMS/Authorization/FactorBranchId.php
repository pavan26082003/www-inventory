<?php

namespace App\Services\HRMS\Authorization;

/**
 * Canonical Factor branch id. Numeric ERP branch ids are rejected.
 * An empty result is not company-wide permission.
 * PHP 7.4 compatible.
 */
class FactorBranchId
{
    /**
     * @param mixed $value
     * @return string
     */
    public static function normalize($value)
    {
        $value = trim((string) $value);
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]{3,59}$/', $value)) {
            return '';
        }
        return $value;
    }
}
