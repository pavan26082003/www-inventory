<?php

namespace Config;

use CodeIgniter\Database\BaseConnection;
use mysqli;
use RuntimeException;

/**
 * APIGuide_Database
 *
 * Dedicated API catalogue/documentation database.
 * Mirrors the separate-domain-database pattern used by PMS.
 *
 * PHP 7.4.33 compatible.
 */
final class APIGuide_Database
{
    private static $connection = null;
    private static $ciConnection = null;

    private const DEFAULT_HOST     = '127.0.0.1';
    private const DEFAULT_PORT     = 3306;
    private const DEFAULT_DATABASE = 'api_guide_db';
    private const DEFAULT_USERNAME = 'root';
    private const DEFAULT_PASSWORD = 'mysql';
    private const DEFAULT_CHARSET  = 'utf8mb4';
    private const DEFAULT_TIMEZONE = '+05:30';

    private function __construct()
    {
    }

    public static function connect(): mysqli
    {
        if (self::$connection instanceof mysqli && @self::$connection->ping()) {
            return self::$connection;
        }

        mysqli_report(MYSQLI_REPORT_OFF);

        $db = @new mysqli(
            self::envString('API_GUIDE_DB_HOST', self::DEFAULT_HOST),
            self::envString('API_GUIDE_DB_USERNAME', self::DEFAULT_USERNAME),
            self::envString('API_GUIDE_DB_PASSWORD', self::DEFAULT_PASSWORD),
            self::envString('API_GUIDE_DB_DATABASE', self::DEFAULT_DATABASE),
            self::envInt('API_GUIDE_DB_PORT', self::DEFAULT_PORT)
        );

        if ($db->connect_errno) {
            throw new RuntimeException(
                'API Guide database connection failed: ' .
                ($db->connect_error ?: 'Unknown error.')
            );
        }

        $charset = self::envString('API_GUIDE_DB_CHARSET', self::DEFAULT_CHARSET);
        if (!$db->set_charset($charset)) {
            $error = $db->error;
            $db->close();
            throw new RuntimeException(
                'Unable to set API Guide DB charset: ' .
                ($error !== '' ? $error : 'Unknown error.')
            );
        }

        $timezone = $db->real_escape_string(
            self::envString('API_GUIDE_DB_TIMEZONE', self::DEFAULT_TIMEZONE)
        );
        $db->query("SET time_zone = '{$timezone}'");

        self::$connection = $db;
        return self::$connection;
    }

    public static function ci(): BaseConnection
    {
        if (self::$ciConnection instanceof BaseConnection) {
            return self::$ciConnection;
        }

        $config = array(
            'DSN'      => '',
            'hostname' => self::envString('API_GUIDE_DB_HOST', self::DEFAULT_HOST),
            'username' => self::envString('API_GUIDE_DB_USERNAME', self::DEFAULT_USERNAME),
            'password' => self::envString('API_GUIDE_DB_PASSWORD', self::DEFAULT_PASSWORD),
            'database' => self::envString('API_GUIDE_DB_DATABASE', self::DEFAULT_DATABASE),
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug'  => (defined('ENVIRONMENT') && ENVIRONMENT !== 'production'),
            'charset'  => self::envString('API_GUIDE_DB_CHARSET', self::DEFAULT_CHARSET),
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre'  => '',
            'encrypt'  => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port'     => self::envInt('API_GUIDE_DB_PORT', self::DEFAULT_PORT),
        );

        self::$ciConnection = \Config\Database::connect($config, false);
        return self::$ciConnection;
    }

    private static function envString($key, $default)
    {
        $value = getenv($key);

        if ($value !== false) {
            if (substr($key, -9) === '_PASSWORD') {
                return (string) $value;
            }

            $value = trim((string) $value);
            if ($value !== '') {
                return $value;
            }
        }

        return $default;
    }

    private static function envInt($key, $default)
    {
        $value = getenv($key);

        if ($value === false) {
            return (int) $default;
        }

        $validated = filter_var($value, FILTER_VALIDATE_INT);

        return $validated !== false ? (int) $validated : (int) $default;
    }
}
