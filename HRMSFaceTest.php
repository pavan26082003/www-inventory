<?php

declare(strict_types=1);

namespace Config;

/** Temporary, admin-only HRMS face comparison; never creates an attendance event. */
final class HRMSFaceTest
{
    public const ENABLED = true;
    public const MAX_DISTANCE = 0.48; // Face-api descriptor Euclidean distance; conservative, NOT calibrated for production.
    public const MIN_WINNER_MARGIN = 0.08;
    public const MAX_COMPANY_TEMPLATES = 500;

    /**
     * The normal CI environment is the primary deployment classification.
     *
     * Some local AMPPS installations intentionally run CI with its safe
     * default ENVIRONMENT=production. Those installations may opt in by
     * creating the non-public file below with the single value "local".
     * The file is deliberately kept under WRITEPATH and is additionally
     * accepted only while both ends of the HTTP connection are loopback.
     * Host, forwarded headers, query parameters and request bodies are never
     * consulted, so a browser cannot turn this experiment on.
     */
    private const LOCAL_ENABLE_FILE = 'hrms-face-test.local';
    private const NON_PRODUCTION_ENVIRONMENTS = array('development', 'testing', 'staging');

    public static function enabled(): bool
    {
        if (!self::ENABLED) {
            return false;
        }

        $environment = defined('ENVIRONMENT') ? strtolower(trim((string) ENVIRONMENT)) : '';
        if (in_array($environment, self::NON_PRODUCTION_ENVIRONMENTS, true)) {
            return true;
        }

        // Production is always disabled by default. The explicit local file
        // only corrects a locally bound server whose CI label was left at the
        // framework's production default.
        return $environment === 'production'
            && self::hasTrustedLocalEnableFile()
            && self::isLoopbackHttpConnection();
    }

    private static function hasTrustedLocalEnableFile(): bool
    {
        if (!defined('WRITEPATH')) {
            return false;
        }

        $path = rtrim((string) WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . self::LOCAL_ENABLE_FILE;
        if (!is_file($path) || is_link($path) || !is_readable($path)) {
            return false;
        }

        $value = @file_get_contents($path);

        return $value !== false && strtolower(trim((string) $value)) === 'local';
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
