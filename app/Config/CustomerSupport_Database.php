<?php

namespace Config;

use CodeIgniter\Database\BaseConnection;
use mysqli;
use RuntimeException;

/**
 * CustomerSupport_Database
 * Common Customer Support database connection.
 *
 * Connection settings are hardcoded for local AMPPS.
 * Do not read CUSTOMER_SUPPORT_DB_* environment variables.
 *
 * Used for:
 * - Customer companies
 * - Customers / contacts
 * - Products
 * - Categories
 * - Teams
 * - Team members
 * - Tickets
 * - Ticket messages
 * - Ticket assignments
 * - Ticket activity
 * - Ticket attachments
 * - SLA
 * - Automation
 * - Knowledge Base
 * - CSAT
 * - Support settings
 *
 * ERP_Database remains responsible for:
 * - ERP users
 * - Login / authentication
 * - Companies / brands / branches
 * - Module access
 * - ERP roles / permissions
 *
 * PHP 7.4.33 compatible.
 */
final class CustomerSupport_Database
{
    private static ?mysqli $connection = null;
    private static ?BaseConnection $ciConnection = null;

    /*
     * ------------------------------------------------------------------
     * Hardcoded Customer Support Database Configuration
     * ------------------------------------------------------------------
     *
     * Local phpMyAdmin database name is customer_support.
     */
    private const DEFAULT_HOST     = '127.0.0.1';
    private const DEFAULT_PORT     = 3306;
    private const DEFAULT_DATABASE = 'customer_support';
    private const DEFAULT_USERNAME = 'root';
    private const DEFAULT_PASSWORD = 'mysql';
    private const DEFAULT_CHARSET  = 'utf8mb4';
    private const DEFAULT_TIMEZONE = '+05:30';

    private function __construct()
    {
    }

    /**
     * ------------------------------------------------------------------
     * Native mysqli connection
     * ------------------------------------------------------------------
     */
    public static function connect(): mysqli
    {
        if (
            self::$connection instanceof mysqli
            && @self::$connection->ping()
        ) {
            self::applyMysqlTimezone(self::$connection, false);
            self::alignPhpTimezone(self::DEFAULT_TIMEZONE);
            return self::$connection;
        }

        self::$connection = self::createMysqliConnection();
        return self::$connection;
    }

    /**
     * Dedicated mysqli connection that is NOT cached/shared.
     * Use for GET_LOCK ownership that must survive for a full worker run.
     *
     * @return mysqli
     */
    public static function connectDedicated(): mysqli
    {
        return self::createMysqliConnection();
    }

    /**
     * Connection identity for lock diagnostics (no credentials).
     *
     * @param mysqli $db
     * @return array
     */
    public static function connectionIdentity(mysqli $db): array
    {
        $hostname = '';
        $port = 0;
        $database = '';
        $connectionId = 0;

        $result = @$db->query(
            'SELECT @@hostname AS hostname, @@port AS port, DATABASE() AS dbname, CONNECTION_ID() AS connection_id'
        );
        if ($result) {
            $row = $result->fetch_assoc();
            $result->free();
            if (is_array($row)) {
                $hostname = isset($row['hostname']) ? (string) $row['hostname'] : '';
                $port = isset($row['port']) ? (int) $row['port'] : 0;
                $database = isset($row['dbname']) ? (string) $row['dbname'] : '';
                $connectionId = isset($row['connection_id']) ? (int) $row['connection_id'] : 0;
            }
        }

        return array(
            'hostname' => $hostname,
            'port' => $port,
            'database' => $database,
            'connection_id' => $connectionId,
            'configured_host' => self::DEFAULT_HOST,
            'configured_port' => self::DEFAULT_PORT,
            'configured_database' => self::DEFAULT_DATABASE
        );
    }

    /**
     * @return mysqli
     */
    private static function createMysqliConnection(): mysqli
    {
        mysqli_report(MYSQLI_REPORT_OFF);

        $db = @new mysqli(
            self::DEFAULT_HOST,
            self::DEFAULT_USERNAME,
            self::DEFAULT_PASSWORD,
            self::DEFAULT_DATABASE,
            self::DEFAULT_PORT
        );

        if ($db->connect_errno) {
            throw new RuntimeException(
                'Customer Support database connection failed: '
                . (
                    $db->connect_error
                    ?: 'Unknown error.'
                )
            );
        }

        if (!$db->set_charset(self::DEFAULT_CHARSET)) {
            $error = $db->error;
            $db->close();

            throw new RuntimeException(
                'Unable to set Customer Support database charset: '
                . (
                    $error !== ''
                    ? $error
                    : 'Unknown error.'
                )
            );
        }

        self::applyMysqlTimezone($db, false);
        self::alignPhpTimezone(self::DEFAULT_TIMEZONE);

        return $db;
    }

    /**
     * Current clock for Customer Support writes.
     * Uses the CS MySQL session timezone (+05:30 / Asia/Kolkata),
     * not App.php America/Chicago and not php.ini UTC.
     *
     * @return string
     */
    public static function now()
    {
        self::ci();
        return date('Y-m-d H:i:s');
    }

    /**
     * ------------------------------------------------------------------
     * CodeIgniter database connection
     * ------------------------------------------------------------------
     *
     * This is the connection that our Customer Support
     * Models and Services should normally use.
     */
    public static function ci(): BaseConnection
    {
        if (
            self::$ciConnection instanceof BaseConnection
        ) {
            self::applyMysqlTimezone(self::$ciConnection, true);
            self::alignPhpTimezone(self::DEFAULT_TIMEZONE);
            return self::$ciConnection;
        }

        $config = array(
            'DSN'      => '',
            'hostname' => self::DEFAULT_HOST,
            'username' => self::DEFAULT_USERNAME,
            'password' => self::DEFAULT_PASSWORD,
            'database' => self::DEFAULT_DATABASE,
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug' => (
                defined('ENVIRONMENT')
                    ? ENVIRONMENT !== 'production'
                    : true
            ),
            'charset' => self::DEFAULT_CHARSET,
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre' => '',
            'encrypt' => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port' => self::DEFAULT_PORT,
        );

        self::$ciConnection = \Config\Database::connect(
            $config,
            false
        );

        self::applyMysqlTimezone(self::$ciConnection, true);
        self::alignPhpTimezone(self::DEFAULT_TIMEZONE);

        return self::$ciConnection;
    }

    /**
     * ------------------------------------------------------------------
     * Close connections
     * ------------------------------------------------------------------
     */
    public static function close(): void
    {
        if (
            self::$connection instanceof mysqli
        ) {
            @self::$connection->close();
        }

        if (
            self::$ciConnection instanceof BaseConnection
        ) {
            self::$ciConnection->close();
        }

        self::$connection = null;
        self::$ciConnection = null;
    }

    /**
     * One MySQL session timezone for every Customer Support connection.
     * Uses a numeric offset because mysql.time_zone_name is empty here,
     * so SET time_zone = 'Asia/Kolkata' would fail.
     *
     * @param \mysqli|\CodeIgniter\Database\BaseConnection $connection
     * @param bool $isCi
     * @return void
     */
    private static function applyMysqlTimezone($connection, $isCi)
    {
        $timezone = self::DEFAULT_TIMEZONE;
        if ($timezone === '') {
            return;
        }

        if ($isCi) {
            $escapedTimezone = str_replace("'", "''", $timezone);
            try {
                $connection->query("SET time_zone = '{$escapedTimezone}'");
            } catch (\Throwable $e) {
                log_message('error', 'Unable to set Customer Support CI database timezone.');
            }
            return;
        }

        $escapedTimezone = $connection->real_escape_string($timezone);
        $connection->query("SET time_zone = '{$escapedTimezone}'");
    }

    /**
     * Keep PHP date() on the same clock as the Customer Support
     * MySQL session time_zone for new writes in this request.
     */
    private static function alignPhpTimezone($timezone)
    {
        $timezone = trim((string) $timezone);
        if ($timezone === '') {
            return;
        }

        if ($timezone === '+05:30' || $timezone === '05:30') {
            $timezone = 'Asia/Kolkata';
        } elseif (preg_match('/^([+-])(\d{2}):(\d{2})$/', $timezone, $m)) {
            $sign = $m[1] === '+' ? 1 : -1;
            $offsetSeconds = $sign * (((int) $m[2] * 3600) + ((int) $m[3] * 60));
            $name = timezone_name_from_abbr('', $offsetSeconds, 0);
            if (!is_string($name) || $name === '') {
                $name = timezone_name_from_abbr('', $offsetSeconds, 1);
            }
            if (!is_string($name) || $name === '') {
                return;
            }
            $timezone = $name;
        }

        try {
            date_default_timezone_set($timezone);
        } catch (\Throwable $e) {
        }
    }

    /**
     * Safe production diagnostic. Names and presence only.
     * Never returns host, database, username, or password values.
     *
     * @return array{environment:string,mode:string,variables:array<string,array{present:bool,empty:bool,source:string}>}
     */
    public static function debugConfiguration(): array
    {
        $keys = array(
            'host',
            'port',
            'database',
            'username',
            'password',
            'charset',
            'timezone',
        );
        $variables = array();
        foreach ($keys as $key) {
            $variables[$key] = array(
                'present' => true,
                'empty' => false,
                'source' => 'hardcoded',
            );
        }

        return array(
            'environment' => defined('ENVIRONMENT') ? (string) ENVIRONMENT : 'undefined',
            'mode' => 'hardcoded',
            'variables' => $variables,
        );
    }
}
