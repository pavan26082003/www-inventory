<?php

namespace App\Services\Factor;

use mysqli;

/**
 * Opens the Factor mysqli connection.
 * Standalone Factor API scripts use the API bootstrap connection.
 * CodeIgniter requests use Database.php's default group.
 * PHP 7.4.33 compatible.
 */
class FactorConnection
{
    /**
     * @return mysqli
     */
    public static function mysqli()
    {
        if (function_exists('factor_api_db') && function_exists('factor_api_config')) {
            return factor_api_db(factor_api_config());
        }
        try {
            $db = \Config\Database::connect();
            $native = $db->connID ?? null;
            if ($native instanceof \mysqli) {
                return $native;
            }
        } catch (\Throwable $e) {
        }
        try {
            $group = self::defaultGroup();
        } catch (\Throwable $e) {
            $group = self::localFallback();
        }
        \mysqli_report(MYSQLI_REPORT_OFF);
        $hosts = array((string) ($group['hostname'] ?? 'localhost'));
        if ($hosts[0] === 'localhost') {
            $hosts[] = '127.0.0.1';
        } elseif ($hosts[0] === '127.0.0.1') {
            $hosts[] = 'localhost';
        }
        $native = null;
        foreach ($hosts as $host) {
            $try = @new \mysqli(
                $host,
                (string) ($group['username'] ?? ''),
                (string) ($group['password'] ?? ''),
                (string) ($group['database'] ?? ''),
                (int) ($group['port'] ?? 3306)
            );
            if (!$try->connect_errno) {
                $native = $try;
                break;
            }
        }
        if (!($native instanceof \mysqli)) {
            throw new \RuntimeException('Database connection failed.');
        }
        $native->set_charset('utf8mb4');
        $native->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        return $native;
    }

    /**
     * Default group from app/Config/Database.php. That file is not changed here.
     *
     * @return array
     */
    public static function defaultGroup()
    {
        if (!function_exists('\\config')) {
            return self::localFallback();
        }
        $config = \config('Database');
        $group = (isset($config->default) && is_array($config->default)) ? $config->default : array();
        return $group ? $group : self::localFallback();
    }

    /**
     * Used when CodeIgniter has not booted. Matches the local module defaults.
     *
     * @return array<string,mixed>
     */
    private static function localFallback()
    {
        $password = getenv('database.default.password');
        return array(
            'hostname' => getenv('database.default.hostname') ?: '127.0.0.1',
            'username' => getenv('database.default.username') ?: 'root',
            'password' => $password === false ? 'mysql' : $password,
            'database' => getenv('database.default.database') ?: 'factor_db2',
            'port' => (int) (getenv('database.default.port') ?: 3306),
        );
    }
}
