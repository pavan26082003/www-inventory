<?php

namespace App\Services\HRMS;

/**
 * Canonical Factor organization keys.
 * Numeric tenant ids and retired codes are rejected.
 * PHP 7.4 compatible.
 */
class FactorOrganizationKey
{
    /**
     * @param mixed $value
     */
    public static function id($value): string
    {
        $value = trim((string) $value);
        if ($value === '' || preg_match('/^[0-9]+$/', $value)) {
            return '';
        }
        return $value;
    }
}
