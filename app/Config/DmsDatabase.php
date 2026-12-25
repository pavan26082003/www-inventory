<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Database\BaseConnection;
use mysqli;
use RuntimeException;

/**
 * Dedicated DMS database connector.
 * Default database: dms_db. Override with DMS_DB_* env vars.
 * PHP 7.4.33 compatible.
 */
final class DmsDatabase
{
    private static ?mysqli $connection = null;
    private static ?BaseConnection $ciConnection = null;

    private const DEFAULT_HOST     = '127.0.0.1';
    private const DEFAULT_PORT     = 3306;
    private const DEFAULT_DATABASE = 'dms_db';
    // Built-in defaults so writable/*.env is not required on the server.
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

        $host     = self::envString('DMS_DB_HOST', self::DEFAULT_HOST);
        $port     = self::envInt('DMS_DB_PORT', self::DEFAULT_PORT);
        $database = self::envString('DMS_DB_DATABASE', self::DEFAULT_DATABASE);
        $username = self::envString('DMS_DB_USERNAME', self::DEFAULT_USERNAME);
        $password = self::credentialPassword();
        $charset  = self::envString('DMS_DB_CHARSET', self::DEFAULT_CHARSET);
        $timezone = self::envString('DMS_DB_TIMEZONE', self::DEFAULT_TIMEZONE);

        if ($username === '') {
            throw new RuntimeException('DMS database username is not configured. Set DMS_DB_USERNAME.');
        }

        $db = @new mysqli($host, $username, $password, $database, $port);
        if ($db->connect_errno) {
            throw new RuntimeException('DMS database connection failed: ' . ($db->connect_error ?: 'Unknown error.'));
        }

        if (!$db->set_charset($charset)) {
            $error = $db->error;
            $db->close();
            throw new RuntimeException('Unable to set DMS database charset: ' . ($error !== '' ? $error : 'Unknown error.'));
        }
        if (!$db->query('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci')) {
            $error = $db->error;
            $db->close();
            throw new RuntimeException('Unable to set DMS database collation: ' . ($error !== '' ? $error : 'Unknown error.'));
        }

        $escapedTimezone = $db->real_escape_string($timezone);
        if (!$db->query("SET time_zone = '{$escapedTimezone}'")) {
            $error = $db->error;
            $db->close();
            throw new RuntimeException('Unable to set DMS database timezone: ' . ($error !== '' ? $error : 'Unknown error.'));
        }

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
            'hostname' => self::envString('DMS_DB_HOST', self::DEFAULT_HOST),
            'username' => self::envString('DMS_DB_USERNAME', self::DEFAULT_USERNAME),
            'password' => self::credentialPassword(),
            'database' => self::envString('DMS_DB_DATABASE', self::DEFAULT_DATABASE),
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug'  => (ENVIRONMENT !== 'production'),
            'charset'  => self::envString('DMS_DB_CHARSET', self::DEFAULT_CHARSET),
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre'  => '',
            'encrypt'  => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port'     => self::envInt('DMS_DB_PORT', self::DEFAULT_PORT),
        );
        if ($config['username'] === '') {
            throw new RuntimeException('DMS database username is not configured. Set DMS_DB_USERNAME.');
        }

        self::$ciConnection = \Config\Database::connect($config, false);

        try {
            self::$ciConnection->query('SET time_zone = ?', array(self::envString('DMS_DB_TIMEZONE', self::DEFAULT_TIMEZONE)));
        } catch (\Throwable $e) {
            log_message('warning', 'Unable to set DMS CI DB timezone: ' . $e->getMessage());
        }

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

    public static function reconnect(): mysqli
    {
        self::close();
        return self::connect();
    }

    public static function isConnected(): bool
    {
        return self::$connection instanceof mysqli && @self::$connection->ping();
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

    private static function credentialPassword(): string
    {
        $password = getenv('DMS_DB_PASSWORD');
        if ($password !== false && (string) $password !== '') {
            return (string) $password;
        }
        $factor = getenv('FACTOR_DB_PASSWORD');
        if ($factor !== false && (string) $factor !== '') {
            return (string) $factor;
        }
        return self::DEFAULT_PASSWORD;
    }
}
