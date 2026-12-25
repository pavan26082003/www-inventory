<?php

namespace Config;

use CodeIgniter\Database\BaseConnection;
use mysqli;
use RuntimeException;

/**
 * ProjectManagement_Database
 * Dedicated PMS database connection.
 *
 * Keep PMS domain data in project_management_db. The common ERP database is
 * authoritative only for authenticated users, brand/branch scope, module access,
 * and ERP-level roles/permissions. PMS does not require HRMS or other business modules.
 *
 * PHP 7.4 compatible.
 */
final class ProjectManagement_Database
{
    private static ?mysqli $connection = null;
    private static ?BaseConnection $ciConnection = null;

    private const DEFAULT_HOST     = '127.0.0.1';
    private const DEFAULT_PORT     = 3306;
    private const DEFAULT_DATABASE = 'project_management_db';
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

        $host     = self::envString('PROJECT_MANAGEMENT_DB_HOST', self::DEFAULT_HOST);
        $port     = self::envInt('PROJECT_MANAGEMENT_DB_PORT', self::DEFAULT_PORT);
        $database = self::envString('PROJECT_MANAGEMENT_DB_DATABASE', self::DEFAULT_DATABASE);
        $username = self::envString('PROJECT_MANAGEMENT_DB_USERNAME', self::DEFAULT_USERNAME);
        $password = self::envString('PROJECT_MANAGEMENT_DB_PASSWORD', self::DEFAULT_PASSWORD);
        $charset  = self::envString('PROJECT_MANAGEMENT_DB_CHARSET', self::DEFAULT_CHARSET);
        $timezone = self::envString('PROJECT_MANAGEMENT_DB_TIMEZONE', self::DEFAULT_TIMEZONE);

        $db = @new mysqli($host, $username, $password, $database, $port);

        if ($db->connect_errno) {
            throw new RuntimeException('Project Management database connection failed: ' . ($db->connect_error ?: 'Unknown error.'));
        }

        if (!$db->set_charset($charset)) {
            $error = $db->error;
            $db->close();
            throw new RuntimeException('Unable to set PMS database charset: ' . ($error !== '' ? $error : 'Unknown error.'));
        }

        $escapedTimezone = $db->real_escape_string($timezone);
        $db->query("SET time_zone = '{$escapedTimezone}'");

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
            'hostname' => self::envString('PROJECT_MANAGEMENT_DB_HOST', self::DEFAULT_HOST),
            'username' => self::envString('PROJECT_MANAGEMENT_DB_USERNAME', self::DEFAULT_USERNAME),
            'password' => self::envString('PROJECT_MANAGEMENT_DB_PASSWORD', self::DEFAULT_PASSWORD),
            'database' => self::envString('PROJECT_MANAGEMENT_DB_DATABASE', self::DEFAULT_DATABASE),
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug'  => (ENVIRONMENT !== 'production'),
            'charset'  => self::envString('PROJECT_MANAGEMENT_DB_CHARSET', self::DEFAULT_CHARSET),
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre'  => '',
            'encrypt'  => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port'     => self::envInt('PROJECT_MANAGEMENT_DB_PORT', self::DEFAULT_PORT),
        );

        self::$ciConnection = \Config\Database::connect($config, false);

        try {
            self::$ciConnection->query('SET time_zone = ?', array(self::envString('PROJECT_MANAGEMENT_DB_TIMEZONE', self::DEFAULT_TIMEZONE)));
        } catch (\Throwable $e) {
            log_message('warning', 'Unable to set PMS CI DB timezone: ' . $e->getMessage());
        }

        return self::$ciConnection;
    }

    /**
     * Session timezone applied to every PMS connection. PHP-side date helpers
     * must use the same zone, otherwise CURDATE() in SQL and date() in PHP
     * resolve to different calendar days for part of every day.
     */
    public static function timezone(): string
    {
        return self::envString('PROJECT_MANAGEMENT_DB_TIMEZONE', self::DEFAULT_TIMEZONE);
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

    public static function reconnect(): mysqli
    {
        self::close();

        return self::connect();
    }

    private static function envString(string $key, string $default): string
    {
        $value = getenv($key);
        if ($value !== false) {
            // An explicitly empty password is valid; other string settings fall
            // back only outside production.
            if (substr($key, -9) === '_PASSWORD') {
                return (string) $value;
            }
            $value = trim((string) $value);
            if ($value !== '') {
                return $value;
            }
        }

        if (defined('ENVIRONMENT') && ENVIRONMENT === 'production'
            && in_array($key, array('PROJECT_MANAGEMENT_DB_HOST', 'PROJECT_MANAGEMENT_DB_DATABASE', 'PROJECT_MANAGEMENT_DB_USERNAME', 'PROJECT_MANAGEMENT_DB_PASSWORD'), true)) {
            $strict = strtolower(trim((string) getenv('PROJECT_MANAGEMENT_DB_REQUIRE_ENV')));
            if (in_array($strict, array('1', 'true', 'yes', 'on'), true)) {
                throw new RuntimeException('Production database configuration is incomplete. Set environment variable ' . $key . ' explicitly.');
            }

            // Keep existing local/demo deployments working while making the
            // fallback visible. Live production should set all DB variables and
            // enable PROJECT_MANAGEMENT_DB_REQUIRE_ENV=1 after verification.
            static $warned = array();
            if (empty($warned[$key])) {
                $warning = 'PMS production database configuration is using a built-in fallback for ' . $key . '. Set the environment variable before live deployment.';
                if (function_exists('log_message')) {
                    log_message('warning', $warning);
                } else {
                    error_log($warning);
                }
                $warned[$key] = true;
            }
        }

        return $default;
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
