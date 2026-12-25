<?php

namespace Config;

/**
 * HRMS-only verified company onboarding.
 * Default OFF. A module secret is not company authorization.
 * PHP 7.4.33 compatible.
 */
class CustomerSupportOnboarding
{
    /**
     * @return bool
     */
    public static function hrmsVerifiedOnboardingEnabled()
    {
        $value = getenv('HRMS_ONLY_VERIFIED_ONBOARDING');
        if (!is_string($value)) {
            return false;
        }
        $value = strtolower(trim($value));
        return $value === '1' || $value === 'true' || $value === 'on';
    }

    /**
     * Fixed server-side consume URL. Not taken from the ticket request.
     *
     * @return string
     */
    public static function hrmsIntentVerifyUrl()
    {
        $url = getenv('HRMS_SUPPORT_INTENT_VERIFY_URL');
        if (!is_string($url)) {
            return '';
        }
        return trim($url);
    }

    /**
     * Server credential for the HRMS consume call. Not the Customer Support module secret.
     *
     * @return string
     */
    public static function hrmsIntentCredential()
    {
        $fromEnv = getenv('HRMS_SUPPORT_INTENT_KEY');
        if (is_string($fromEnv) && trim($fromEnv) !== '') {
            return trim($fromEnv);
        }

        $path = '';
        if (defined('WRITEPATH')) {
            $path = rtrim((string) WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'hrms_support_intent.key';
        }
        if ($path === '' || !is_file($path) || !is_readable($path)) {
            return '';
        }

        return trim((string) @file_get_contents($path));
    }
}
