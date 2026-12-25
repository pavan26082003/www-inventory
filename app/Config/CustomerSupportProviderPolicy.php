<?php

namespace Config;

/**
 * Provider enforcement for module ticket requests.
 * ERP authorization defaults to disabled.
 * PHP 7.4.33 compatible.
 */
class CustomerSupportProviderPolicy
{
    /**
     * Unset or blank stays disabled.
     * An explicit unknown value is invalid and must not be treated as disabled.
     *
     * @return string disabled, observe, enforce, or invalid
     */
    public static function erpAuthorizationMode()
    {
        $value = getenv('CS_ERP_AUTHORIZATION_MODE');
        if (!is_string($value) || trim($value) === '') {
            return 'disabled';
        }
        $value = strtolower(trim($value));
        if ($value === 'disabled' || $value === 'observe' || $value === 'enforce') {
            return $value;
        }

        return 'invalid';
    }
}
