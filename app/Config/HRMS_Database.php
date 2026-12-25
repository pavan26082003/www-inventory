<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Database\BaseConnection;
use mysqli;
use RuntimeException;

final class HRMS_Database
{
    private static ?mysqli $connection = null;
    private static ?BaseConnection $ciConnection = null;

    private const DEFAULT_HOST     = '127.0.0.1';
    private const DEFAULT_PORT     = 3306;
    private const DEFAULT_DATABASE = 'hrms_db';
    private const DEFAULT_USERNAME = 'root';
    private const DEFAULT_PASSWORD = 'mysql';
    private const DEFAULT_CHARSET   = 'utf8mb4';
    private const DEFAULT_COLLATION = 'utf8mb4_unicode_ci';
    private const DEFAULT_TIMEZONE  = '+05:30';

    private function __construct()
    {
    }

    /**
     * Raw mysqli connection for older HRMS components.
     */
    public static function connect(): mysqli
    {
        // See ERP_Database::connect(). A class-static mysqli is shared by every
        // Apache worker thread and blocks the next request inside the client.
        $slot = &self::nativeSlot();
        if ($slot instanceof mysqli) {
            return $slot;
        }

        mysqli_report(MYSQLI_REPORT_OFF);

        $host     = self::envString('HRMS_DB_HOST', self::DEFAULT_HOST);
        $port     = self::envInt('HRMS_DB_PORT', self::DEFAULT_PORT);
        $database = self::envString('HRMS_DB_DATABASE', self::DEFAULT_DATABASE);
        $username = self::envString('HRMS_DB_USERNAME', self::DEFAULT_USERNAME);
        $password = self::envString('HRMS_DB_PASSWORD', self::DEFAULT_PASSWORD);
        $charset   = self::envString('HRMS_DB_CHARSET', self::DEFAULT_CHARSET);
        $collation = self::envString('HRMS_DB_COLLATION', self::DEFAULT_COLLATION);
        $timezone  = self::envString('HRMS_DB_TIMEZONE', self::DEFAULT_TIMEZONE);

        $charset = self::sqlName($charset, 'charset');
        $collation = self::sqlName($collation, 'collation');
        $namesSql = 'SET NAMES ' . $charset . ' COLLATE ' . $collation;

        $db = mysqli_init();
        if (!$db instanceof mysqli) {
            throw new RuntimeException('HRMS database connection failed.');
        }

        // One charset command, including the collation. set_charset('utf8mb4')
        // followed by a separate collation_connection leaves prepared-statement
        // strings on the charset default (often utf8mb4_general_ci) while SQL
        // literals use utf8mb4_unicode_ci. Date comparisons then fail as an
        // illegal mix of two coercible collations.
        if (!$db->options(MYSQLI_INIT_COMMAND, $namesSql)) {
            throw new RuntimeException('Unable to set HRMS database charset.');
        }

        $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
        if (!@$db->real_connect($host, $username, $password, $database, $port)) {
            throw new RuntimeException(
                'HRMS database connection failed: ' . ($db->connect_error ?: 'Unknown error.')
            );
        }

        if (!$db->query($namesSql)) {
            $error = $db->error;
            $db->close();

            throw new RuntimeException(
                'Unable to set HRMS database collation: ' . ($error !== '' ? $error : 'Unknown error.')
            );
        }

        // Ampps/MySQL 8 defaults collation_connection to utf8mb4_0900_ai_ci.
        // Force unicode_ci so session literals match table/column collation.
        if (!$db->query('SET collation_connection = \'' . $collation . '\'')) {
            $error = $db->error;
            $db->close();

            throw new RuntimeException(
                'Unable to set HRMS collation_connection: ' . ($error !== '' ? $error : 'Unknown error.')
            );
        }

        $escapedTimezone = $db->real_escape_string($timezone);

        if (!$db->query("SET time_zone = '{$escapedTimezone}'")) {
            $error = $db->error;
            $db->close();

            throw new RuntimeException(
                'Unable to set HRMS database timezone: ' . ($error !== '' ? $error : 'Unknown error.')
            );
        }

        $slot = $db;

        return $db;
    }

    /**
     * @return mysqli|null
     */
    private static function &nativeSlot()
    {
        static $connection = null;

        return $connection;
    }

    /**
     * CodeIgniter Query Builder connection for models/controllers.
     * Use this in HRMS models instead of \Config\Database::connect().
     */
    public static function ci(): BaseConnection
    {
        $slot = &self::ciSlot();
        if ($slot instanceof BaseConnection) {
            return $slot;
        }

        $config = array(
            'DSN'      => '',
            'hostname' => self::envString('HRMS_DB_HOST', self::DEFAULT_HOST),
            'username' => self::envString('HRMS_DB_USERNAME', self::DEFAULT_USERNAME),
            'password' => self::envString('HRMS_DB_PASSWORD', self::DEFAULT_PASSWORD),
            'database' => self::envString('HRMS_DB_DATABASE', self::DEFAULT_DATABASE),
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug'  => (ENVIRONMENT !== 'production'),
            'charset'  => self::envString('HRMS_DB_CHARSET', self::DEFAULT_CHARSET),
            'DBCollat' => self::envString('HRMS_DB_COLLATION', self::DEFAULT_COLLATION),
            'swapPre'  => '',
            'encrypt'  => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port'     => self::envInt('HRMS_DB_PORT', self::DEFAULT_PORT),
        );

        $slot = \Config\Database::connect($config, false);

        try {
            $charset = self::sqlName(self::envString('HRMS_DB_CHARSET', self::DEFAULT_CHARSET), 'charset');
            $collation = self::sqlName(self::envString('HRMS_DB_COLLATION', self::DEFAULT_COLLATION), 'collation');
            $namesSql = 'SET NAMES ' . $charset . ' COLLATE ' . $collation;
            $slot->query($namesSql);
            $slot->query('SET collation_connection = \'' . $collation . '\'');
            $slot->query('SET time_zone = ?', array(self::envString('HRMS_DB_TIMEZONE', self::DEFAULT_TIMEZONE)));
        } catch (\Throwable $e) {
            log_message('warning', 'Unable to set HRMS CI DB charset/collation/timezone: ' . $e->getMessage());
        }

        return $slot;
    }

    /**
     * @return BaseConnection|null
     */
    private static function &ciSlot()
    {
        static $connection = null;

        return $connection;
    }

    public static function close(): void
    {
        $native = &self::nativeSlot();
        if ($native instanceof mysqli) {
            @$native->close();
        }

        $ci = &self::ciSlot();
        if ($ci instanceof BaseConnection) {
            $ci->close();
        }

        $native = null;
        $ci = null;
        self::$connection = null;
        self::$ciConnection = null;
    }

    public static function reconnect(): mysqli
    {
        self::close();

        return self::connect();
    }

    public static function isConnected(): bool
    {
        $native = &self::nativeSlot();

        return $native instanceof mysqli;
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

    private static function sqlName(string $value, string $label): string
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $value)) {
            throw new RuntimeException('Invalid HRMS database ' . $label . '.');
        }

        return $value;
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
