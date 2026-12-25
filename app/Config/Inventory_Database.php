<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Database\BaseConnection;
use mysqli;
use RuntimeException;

final class Inventory_Database
{
    private static ?mysqli $connection = null;
    private static ?BaseConnection $ciConnection = null;

    private const DEFAULT_HOST     = '127.0.0.1';
    private const DEFAULT_PORT     = 3306;
    private const DEFAULT_DATABASE = 'inventory_db';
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

        $host     = self::envString('INVENTORY_DB_HOST', self::DEFAULT_HOST);
        $port     = self::envInt('INVENTORY_DB_PORT', self::DEFAULT_PORT);
        $database = self::envString('INVENTORY_DB_DATABASE', self::DEFAULT_DATABASE);
        $username = self::envString('INVENTORY_DB_USERNAME', self::DEFAULT_USERNAME);
        $password = self::envString('INVENTORY_DB_PASSWORD', self::DEFAULT_PASSWORD);
        $charset  = self::envString('INVENTORY_DB_CHARSET', self::DEFAULT_CHARSET);
        $timezone = self::envString('INVENTORY_DB_TIMEZONE', self::DEFAULT_TIMEZONE);

        $db = @new mysqli($host, $username, $password, $database, $port);

        if ($db->connect_errno) {
            throw new RuntimeException('Inventory database connection failed: ' . ($db->connect_error ?: 'Unknown error.'));
        }

        if (!$db->set_charset($charset)) {
            $error = $db->error;
            $db->close();
            throw new RuntimeException('Unable to set Inventory database charset: ' . ($error !== '' ? $error : 'Unknown error.'));
        }

        $escapedTimezone = $db->real_escape_string($timezone);
        if (!$db->query("SET time_zone = '{$escapedTimezone}'")) {
            $error = $db->error;
            $db->close();
            throw new RuntimeException('Unable to set Inventory database timezone: ' . ($error !== '' ? $error : 'Unknown error.'));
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
            'hostname' => self::envString('INVENTORY_DB_HOST', self::DEFAULT_HOST),
            'username' => self::envString('INVENTORY_DB_USERNAME', self::DEFAULT_USERNAME),
            'password' => self::envString('INVENTORY_DB_PASSWORD', self::DEFAULT_PASSWORD),
            'database' => self::envString('INVENTORY_DB_DATABASE', self::DEFAULT_DATABASE),
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug'  => (ENVIRONMENT !== 'production'),
            'charset'  => self::envString('INVENTORY_DB_CHARSET', self::DEFAULT_CHARSET),
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre'  => '',
            'encrypt'  => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port'     => self::envInt('INVENTORY_DB_PORT', self::DEFAULT_PORT),
        );

        self::$ciConnection = \Config\Database::connect($config, false);

        try {
            self::$ciConnection->query('SET time_zone = ?', array(self::envString('INVENTORY_DB_TIMEZONE', self::DEFAULT_TIMEZONE)));
        } catch (\Throwable $e) {
            log_message('warning', 'Unable to set Inventory CI DB timezone: ' . $e->getMessage());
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

    private static function envString(string $key, string $default): string
    {
        if ($key === 'INVENTORY_DB_DATABASE') {
            $overrideDb = self::uiE2eOverrideDatabase();
            if ($overrideDb !== null) {
                return $overrideDb;
            }
        }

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

    /**
     * Disposable Inventory UI E2E override.
     * Active only while writable/inventory_ui_e2e_override.json exists and names an inventory_ui_e2e_* database.
     * Apache cannot inherit CLI putenv, so browser tests use this file bridge.
     */
    private static function uiE2eOverrideDatabase(): ?string
    {
        $path = self::uiE2eOverridePath();
        if ($path === '' || !is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            return null;
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return null;
        }

        $token = isset($data['token']) ? (string) $data['token'] : '';
        $database = isset($data['database']) ? trim((string) $data['database']) : '';

        if ($token !== 'INV-UI-E2E') {
            return null;
        }

        if ($database === '' || !preg_match('/^inventory_ui_e2e_[a-zA-Z0-9_]+$/', $database)) {
            return null;
        }

        return $database;
    }

    public static function uiE2eOverridePath(): string
    {
        // Prefer absolute path from this config file so Apache and CLI resolve identically.
        $fromConfig = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'inventory_ui_e2e_override.json';
        if (is_file($fromConfig) || is_dir(dirname($fromConfig))) {
            return $fromConfig;
        }

        if (defined('WRITEPATH') && WRITEPATH) {
            return rtrim(str_replace('\\', '/', (string) WRITEPATH), '/') . '/inventory_ui_e2e_override.json';
        }

        if (defined('FCPATH') && FCPATH) {
            return rtrim(str_replace('\\', '/', (string) FCPATH), '/') . '/writable/inventory_ui_e2e_override.json';
        }

        return $fromConfig;
    }
}
