<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Database\BaseConnection;
use mysqli;
use RuntimeException;

/**
 * Sales module database (sales_db).
 * Env: SALES_DB_HOST / PORT / DATABASE / USERNAME / PASSWORD / CHARSET / TIMEZONE
 * PHP 7.4 compatible. Mirrors HRMS_Database.
 */
final class Sales_Database
{
    private static ?mysqli $connection = null;
    private static ?BaseConnection $ciConnection = null;
    private static bool $creatingDatabase = false;

    private const DEFAULT_HOST     = 'localhost';
    private const DEFAULT_PORT     = 3306;
    private const DEFAULT_DATABASE = 'sales_db';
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

        $cfg = self::settings();
        $db = @new mysqli($cfg['hostname'], $cfg['username'], $cfg['password'], $cfg['database'], $cfg['port']);

        if (!($db instanceof mysqli) || (int) $db->connect_errno !== 0) {
            $error = ($db instanceof mysqli) ? (string) ($db->connect_error ?: 'Unknown error.') : 'mysqli init failed.';
            if ($db instanceof mysqli) {
                @$db->close();
            }
            if (!self::$creatingDatabase && stripos($error, 'Unknown database') !== false) {
                self::$creatingDatabase = true;
                try {
                    self::ensureDatabase();
                    return self::connect();
                } catch (\Throwable $e) {
                    throw new RuntimeException(
                        'Sales database connection failed for "' . $cfg['database'] . '" at ' . $cfg['hostname']
                        . ' (user ' . $cfg['username'] . '). ' . $error
                    );
                } finally {
                    self::$creatingDatabase = false;
                }
            }
            throw new RuntimeException(
                'Sales database connection failed for "' . $cfg['database'] . '" at ' . $cfg['hostname']
                . ' (user ' . $cfg['username'] . '). ' . $error
            );
        }

        if (!$db->set_charset($cfg['charset'])) {
            $error = $db->error;
            $db->close();
            throw new RuntimeException('Unable to set Sales database charset: ' . ($error !== '' ? $error : 'Unknown error.'));
        }
        @$db->query('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

        $escapedTimezone = $db->real_escape_string($cfg['timezone']);
        if (!$db->query("SET time_zone = '{$escapedTimezone}'")) {
            if (function_exists('log_message')) {
                log_message('warning', 'Unable to set Sales database timezone: ' . $db->error);
            }
        }

        self::$connection = $db;
        return self::$connection;
    }

    public static function ci(): BaseConnection
    {
        if (self::$ciConnection instanceof BaseConnection) {
            return self::$ciConnection;
        }

        $cfg = self::settings();
        self::connect();

        $config = array(
            'DSN'      => '',
            'hostname' => $cfg['hostname'],
            'username' => $cfg['username'],
            'password' => $cfg['password'],
            'database' => $cfg['database'],
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug'  => (ENVIRONMENT !== 'production'),
            'charset'  => $cfg['charset'],
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre'  => '',
            'encrypt'  => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port'     => $cfg['port'],
        );

        self::$ciConnection = \Config\Database::connect($config, false);

        try {
            self::$ciConnection->query('SET time_zone = ?', array($cfg['timezone']));
        } catch (\Throwable $e) {
            log_message('warning', 'Unable to set Sales CI DB timezone: ' . $e->getMessage());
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
        try {
            $db = self::connect();
            return $db instanceof mysqli && @self::$connection->ping();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function ensureDatabase(): void
    {
        $cfg = self::settings();

        mysqli_report(MYSQLI_REPORT_OFF);
        $db = @new mysqli($cfg['hostname'], $cfg['username'], $cfg['password'], '', $cfg['port']);
        if (!($db instanceof mysqli) || (int) $db->connect_errno !== 0) {
            $error = ($db instanceof mysqli) ? (string) ($db->connect_error ?: 'Unknown error.') : 'mysqli init failed.';
            throw new RuntimeException('Sales server connection failed: ' . $error);
        }
        $safe = str_replace('`', '', $cfg['database']);
        $db->query("CREATE DATABASE IF NOT EXISTS `{$safe}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $db->close();
    }

    /**
     * @return array{hostname:string,username:string,password:string,database:string,port:int,charset:string,timezone:string}
     */
    private static function settings(): array
    {
        $shared = self::sharedAppDefaults();

        return array(
            'hostname' => self::envString('SALES_DB_HOST', (string) ($shared['hostname'] ?? self::DEFAULT_HOST)),
            'username' => self::envString('SALES_DB_USERNAME', (string) ($shared['username'] ?? self::DEFAULT_USERNAME)),
            'password' => self::envString('SALES_DB_PASSWORD', (string) ($shared['password'] ?? self::DEFAULT_PASSWORD)),
            'database' => self::envString('SALES_DB_DATABASE', self::DEFAULT_DATABASE),
            'port'     => self::envInt('SALES_DB_PORT', (int) ($shared['port'] ?? self::DEFAULT_PORT)),
            'charset'  => self::envString('SALES_DB_CHARSET', self::DEFAULT_CHARSET),
            'timezone' => self::envString('SALES_DB_TIMEZONE', self::DEFAULT_TIMEZONE),
        );
    }

    /**
     * @return array<string,mixed>
     */
    private static function sharedAppDefaults(): array
    {
        try {
            if (function_exists('config')) {
                $dbConfig = config('Database');
                if (is_object($dbConfig) && isset($dbConfig->default) && is_array($dbConfig->default)) {
                    return $dbConfig->default;
                }
            }
        } catch (\Throwable $e) {
        }

        return array();
    }

    private static function envString(string $key, string $default): string
    {
        $value = self::readEnv($key);
        if ($value === null) {
            return $default;
        }
        $value = trim((string) $value);
        return $value !== '' ? $value : $default;
    }

    private static function envInt(string $key, int $default): int
    {
        $value = self::readEnv($key);
        if ($value === null) {
            return $default;
        }
        $validated = filter_var($value, FILTER_VALIDATE_INT);
        return $validated !== false ? (int) $validated : $default;
    }

    /**
     * @return string|null
     */
    private static function readEnv(string $key)
    {
        $fromGetenv = getenv($key);
        if ($fromGetenv !== false && trim((string) $fromGetenv) !== '') {
            return (string) $fromGetenv;
        }
        if (isset($_ENV[$key]) && trim((string) $_ENV[$key]) !== '') {
            return (string) $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && trim((string) $_SERVER[$key]) !== '') {
            return (string) $_SERVER[$key];
        }
        if (function_exists('env')) {
            $fromHelper = env($key, null);
            if ($fromHelper !== null && trim((string) $fromHelper) !== '') {
                return (string) $fromHelper;
            }
        }
        return null;
    }
}
