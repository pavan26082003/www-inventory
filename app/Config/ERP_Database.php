<?php

namespace Config;

use CodeIgniter\Database\BaseConnection;
use mysqli;
use RuntimeException;

/**
 * ERP_Database
 * Common ERP database connection.
 *
 * Used for:
 * - ERP users
 * - Brands / companies
 * - Branches
 * - Module access
 * - Roles / permissions
 * - Fiscal year / financial periods
 *
 * PHP 7.4.33 compatible.
 */
final class ERP_Database
{
    private static ?mysqli $connection = null;
    private static ?BaseConnection $ciConnection = null;

    /*
     * Change these values based on your local database.
     *
     * If your MySQL has no password, keep DEFAULT_PASSWORD = '';
     * If your MySQL password is mysql, keep DEFAULT_PASSWORD = 'mysql';
     */
    private const DEFAULT_HOST     = '127.0.0.1';
    private const DEFAULT_PORT     = 3306;
    private const DEFAULT_DATABASE = 'erp_db';
    private const DEFAULT_USERNAME = 'root';
    private const DEFAULT_PASSWORD = 'mysql';
    private const DEFAULT_CHARSET  = 'utf8mb4';
    private const DEFAULT_TIMEZONE = '+05:30';

    private function __construct()
    {
    }

    /**
     * Native mysqli connection.
     */
    public static function connect(): mysqli
    {
        if (self::$connection instanceof mysqli && @self::$connection->ping()) {
            return self::$connection;
        }

        mysqli_report(MYSQLI_REPORT_OFF);

        $host     = self::envString('ERP_DB_HOST', self::DEFAULT_HOST);
        $port     = self::envInt('ERP_DB_PORT', self::DEFAULT_PORT);
        $database = self::envString('ERP_DB_DATABASE', self::DEFAULT_DATABASE);
        $username = self::envString('ERP_DB_USERNAME', self::DEFAULT_USERNAME);
        $password = self::envString('ERP_DB_PASSWORD', self::DEFAULT_PASSWORD);
        $charset  = self::envString('ERP_DB_CHARSET', self::DEFAULT_CHARSET);
        $timezone = self::envString('ERP_DB_TIMEZONE', self::DEFAULT_TIMEZONE);

        $db = @new mysqli($host, $username, $password, $database, $port);

        if ($db->connect_errno) {
            throw new RuntimeException('ERP database connection failed: ' . ($db->connect_error ?: 'Unknown error.'));
        }

        if (!$db->set_charset($charset)) {
            $error = $db->error;
            $db->close();

            throw new RuntimeException('Unable to set ERP database charset: ' . ($error !== '' ? $error : 'Unknown error.'));
        }
        if (!$db->query('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci')) {
            $error = $db->error;
            $db->close();
            throw new RuntimeException('Unable to set ERP database collation: ' . ($error !== '' ? $error : 'Unknown error.'));
        }

        $escapedTimezone = $db->real_escape_string($timezone);
        $db->query("SET time_zone = '{$escapedTimezone}'");

        self::$connection = $db;

        return self::$connection;
    }

    /**
     * CodeIgniter database connection.
     */
    public static function ci(): BaseConnection
    {
        if (self::$ciConnection instanceof BaseConnection) {
            return self::$ciConnection;
        }

        $config = array(
            'DSN'      => '',
            'hostname' => self::envString('ERP_DB_HOST', self::DEFAULT_HOST),
            'username' => self::envString('ERP_DB_USERNAME', self::DEFAULT_USERNAME),
            'password' => self::envString('ERP_DB_PASSWORD', self::DEFAULT_PASSWORD),
            'database' => self::envString('ERP_DB_DATABASE', self::DEFAULT_DATABASE),
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug'  => (ENVIRONMENT !== 'production'),
            'charset'  => self::envString('ERP_DB_CHARSET', self::DEFAULT_CHARSET),
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre'  => '',
            'encrypt'  => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port'     => self::envInt('ERP_DB_PORT', self::DEFAULT_PORT),
        );

        self::$ciConnection = \Config\Database::connect($config, false);

        return self::$ciConnection;
    }

    public static function close(): void
    {
        if (self::$connection instanceof mysqli) {
            @self::$connection->close();
        }

        if (self::$ciConnection instanceof BaseConnection) {
            self::$ciConnection->close();
        }

        self::$connection = null;
        self::$ciConnection = null;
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