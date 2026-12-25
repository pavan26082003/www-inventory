<?php

namespace Config;

/**
 * Optional E-Factor identity HTTP API (brands / branches / users / membership).
 * When unset, callers treat identity reads as unavailable and use verified
 * Factor map fallbacks. Does not open Factor databases.
 * PHP 7.4.33 compatible.
 */
class EfactorIdentityClient
{
    /**
     * Base URL for the approved identity API (no trailing slash).
     * Example: https://identity.example/api/v1
     * Paths appended by the client: /brands/{id}, /branches, /users/{id}, /membership.
     *
     * @return string
     */
    public static function baseUrl()
    {
        $fromEnv = self::env('EFACTOR_IDENTITY_API_URL');
        if ($fromEnv !== '') {
            return rtrim($fromEnv, '/');
        }

        // Optional alias used in some deploy docs.
        $fromEnv = self::env('EFACTOR_IDENTITY_BASE_URL');
        if ($fromEnv !== '') {
            return rtrim($fromEnv, '/');
        }

        return '';
    }

    /**
     * Shared server credential for X-EFactor-Api-Key.
     *
     * @return string
     */
    public static function apiKey()
    {
        if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            $key = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
            if ($key !== '') {
                return $key;
            }
        }

        $key = self::env('EFACTOR_IDENTITY_API_KEY');
        if ($key !== '') {
            return $key;
        }

        $key = self::env('FACTOR_API_KEY');
        if ($key !== '') {
            return $key;
        }

        return self::env('MAIN_USER_API_KEY');
    }

    /**
     * @param string $name
     * @return string
     */
    protected static function env($name)
    {
        $value = getenv($name);
        if ($value === false || $value === null) {
            return '';
        }

        return trim((string) $value);
    }
}
