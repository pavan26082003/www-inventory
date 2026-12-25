<?php

namespace Config;

use mysqli;
use RuntimeException;

/**
 * Native mysqli connection for procrument_db reads from Inventory logistics.
 * Mirrors ERP_Database so PO/vendor resolution works without full CI bootstrap.
 */
final class Procurement_Native_Database
{
    private static ?mysqli $connection = null;

    private const DEFAULT_HOST     = '127.0.0.1';
    private const DEFAULT_PORT     = 3306;
    private const DEFAULT_DATABASE = 'procrument_db';
    private const DEFAULT_USERNAME = 'root';
    private const DEFAULT_PASSWORD = 'mysql';
    private const DEFAULT_CHARSET  = 'utf8mb4';

    private function __construct()
    {
    }

    public static function connect(): mysqli
    {
        if (self::$connection instanceof mysqli && @self::$connection->ping()) {
            return self::$connection;
        }

        mysqli_report(MYSQLI_REPORT_OFF);

        $shared = array();
        try {
            if (function_exists('config')) {
                $dbConfig = config('Database');
                if (is_object($dbConfig) && isset($dbConfig->default) && is_array($dbConfig->default)) {
                    $shared = $dbConfig->default;
                }
            }
        } catch (\Throwable $e) {
        }

        $host     = self::envString('PROCUREMENT_DB_HOST', (string) ($shared['hostname'] ?? 'localhost'));
        $port     = self::envInt('PROCUREMENT_DB_PORT', (int) ($shared['port'] ?? self::DEFAULT_PORT));
        $username = self::envString('PROCUREMENT_DB_USERNAME', (string) ($shared['username'] ?? self::DEFAULT_USERNAME));
        $password = self::envString('PROCUREMENT_DB_PASSWORD', (string) ($shared['password'] ?? self::DEFAULT_PASSWORD));
        $charset  = self::envString('PROCUREMENT_DB_CHARSET', self::DEFAULT_CHARSET);
        $preferred = self::envString('PROCUREMENT_DB_DATABASE', self::DEFAULT_DATABASE);

        $names = array();
        foreach (array($preferred, 'procrument_db', 'procurement_db') as $name) {
            if ($name !== '' && !in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        $db = null;
        $lastError = 'Unknown error.';
        foreach ($names as $name) {
            $probe = @new mysqli($host, $username, $password, $name, $port);
            if ($probe instanceof mysqli && (int) $probe->connect_errno === 0) {
                $db = $probe;
                break;
            }
            $lastError = ($probe instanceof mysqli && (string) $probe->connect_error !== '')
                ? ($name . ' at ' . $host . ': ' . $probe->connect_error)
                : ($name . ': mysqli init failed.');
            if ($probe instanceof mysqli) {
                @$probe->close();
            }
        }

        if (!($db instanceof mysqli)) {
            throw new RuntimeException('Procurement database connection failed: ' . $lastError);
        }

        if (!$db->set_charset($charset)) {
            $error = $db->error;
            $db->close();
            throw new RuntimeException('Unable to set procurement database charset: ' . ($error !== '' ? $error : 'Unknown error.'));
        }
        @$db->query('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

        self::$connection = $db;

        return self::$connection;
    }

    private static function envString(string $key, string $default): string
    {
        $value = getenv($key);
        if ($value === false) {
            return $default;
        }
        $value = trim((string) $value);
        return $value !== '' ? $value : $default;
    }

    private static function envInt(string $key, int $default): int
    {
        $value = getenv($key);
        if ($value === false) {
            return $default;
        }
        $validated = filter_var($value, FILTER_VALIDATE_INT);
        return $validated !== false ? (int) $validated : $default;
    }
}
