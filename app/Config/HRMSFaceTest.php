<?php

declare(strict_types=1);

namespace Config;

/**
 * Local/staging-only, admin-authorized HRMS face attendance terminal.
 *
 * Opt-in (file-replace hosts without writable/ access):
 *   app/Config/HRMSFaceTest.local.php
 *     return array('enabled' => true, 'scope' => 'staging'); // or 'local'
 *
 * Legacy opt-in when CI ENVIRONMENT=production:
 *   writable/hrms-face-test.scope containing "local" or "staging"
 *   ("local" additionally requires loopback HTTP)
 */
final class HRMSFaceTest
{
    public const ENABLED = false;
    public const MAX_DISTANCE = 0.48; // Face-api descriptor Euclidean distance; conservative, NOT calibrated for production.
    public const MIN_WINNER_MARGIN = 0.08;
    public const MAX_COMPANY_TEMPLATES = 500;

    private const ENABLE_SCOPE_FILE = 'hrms-face-test.scope';
    private const NON_PRODUCTION_ENVIRONMENTS = array('development', 'testing', 'staging');

    public static function enabled(): bool
    {
        $local = self::localOptIn();
        if ($local !== null) {
            if (empty($local['enabled'])) {
                return false;
            }
            $scope = (string) ($local['scope'] ?? '');
            if ($scope === 'staging') {
                return true;
            }
            return $scope === 'local' && self::isLoopbackHttpConnection();
        }

        if (!self::ENABLED) {
            return false;
        }

        $environment = defined('ENVIRONMENT') ? strtolower(trim((string) ENVIRONMENT)) : '';
        if (in_array($environment, self::NON_PRODUCTION_ENVIRONMENTS, true)) {
            return true;
        }

        if ($environment !== 'production') {
            return false;
        }

        $scope = self::trustedEnableScope();
        if ($scope === 'staging') {
            return true;
        }

        return $scope === 'local' && self::isLoopbackHttpConnection();
    }

    /**
     * Private Config opt-in for file-replace deploys (no writable/ required).
     * @return array{enabled:bool,scope:string}|null
     */
    private static function localOptIn(): ?array
    {
        if (!defined('APPPATH')) {
            return null;
        }
        $path = APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'HRMSFaceTest.local.php';
        if (!is_file($path) || is_link($path) || !is_readable($path)) {
            return null;
        }
        $config = include $path;
        if (!is_array($config)) {
            return null;
        }
        $scope = strtolower(trim((string) ($config['scope'] ?? '')));
        if (!in_array($scope, array('local', 'staging'), true)) {
            return null;
        }
        return array(
            'enabled' => !empty($config['enabled']),
            'scope' => $scope,
        );
    }

    private static function trustedEnableScope(): string
    {
        if (!defined('WRITEPATH')) {
            return '';
        }

        $path = rtrim((string) WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . self::ENABLE_SCOPE_FILE;
        if (!is_file($path) || is_link($path) || !is_readable($path)) {
            return '';
        }

        $value = @file_get_contents($path);
        if ($value === false) {
            return '';
        }

        $scope = strtolower(trim((string) $value));

        return in_array($scope, array('local', 'staging'), true) ? $scope : '';
    }

    private static function isLoopbackHttpConnection(): bool
    {
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
            return false;
        }

        $serverAddress = isset($_SERVER['SERVER_ADDR']) ? trim((string) $_SERVER['SERVER_ADDR']) : '';
        $remoteAddress = isset($_SERVER['REMOTE_ADDR']) ? trim((string) $_SERVER['REMOTE_ADDR']) : '';

        return self::isLoopbackAddress($serverAddress) && self::isLoopbackAddress($remoteAddress);
    }

    private static function isLoopbackAddress(string $address): bool
    {
        $address = strtolower(trim($address, "[] \t\n\r\0\x0B"));
        if ($address === '::1' || $address === '127.0.0.1') {
            return true;
        }

        return strpos($address, '127.') === 0;
    }
}
