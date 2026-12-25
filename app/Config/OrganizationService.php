<?php

namespace Config;

/**
 * Server-side settings for ERP calls to the Factor organization API.
 * The shared token lives in OrganizationService.local.php and is not a browser secret.
 * PHP 7.4 compatible.
 */
class OrganizationService
{
    /**
     * @return string
     */
    public static function token()
    {
        $local = __DIR__ . DIRECTORY_SEPARATOR . 'OrganizationService.local.php';
        if (!is_file($local)) {
            return '';
        }
        $token = include $local;
        return is_string($token) ? trim($token) : '';
    }

    /**
     * External Factor organization base URL. This application does not call itself.
     * ERP modules use FactorOrganizationReader. An empty URL fails closed.
     *
     * @return string
     */
    public static function baseUrl()
    {
        $override = getenv('FACTOR_ORGANIZATION_API_BASE');
        if (is_string($override) && trim($override) !== '') {
            return rtrim(trim($override), '/') . '/';
        }
        return '';
    }
}
