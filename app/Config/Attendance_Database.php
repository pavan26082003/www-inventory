<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Database\BaseConnection;
use mysqli;
use RuntimeException;

/** Dedicated connection for the Attendance operational database. */
final class Attendance_Database
{
    private const ENABLED = true;

    private const DEFAULT_HOST = '127.0.0.1';
    private const DEFAULT_PORT = 3306;
    private const DEFAULT_DATABASE = 'attendance_db';
    private const DEFAULT_USERNAME = 'root';
    private const DEFAULT_PASSWORD = 'mysql';
    private const DEFAULT_CHARSET = 'utf8mb4';
    private const DEFAULT_COLLATION = 'utf8mb4_unicode_ci';
    private const DEFAULT_TIMEZONE = '+05:30';

    private static ?BaseConnection $ciConnection = null;
    private static ?mysqli $nativeConnection = null;

    private function __construct()
    {
    }

    public static function enabled(): bool
    {
        return self::ENABLED;
    }

    public static function ci(): BaseConnection
    {
        if (!self::enabled()) {
            throw new RuntimeException('Attendance database integration is disabled.');
        }

        if (self::$ciConnection instanceof BaseConnection) {
            return self::$ciConnection;
        }

        $config = array(
            'DSN' => '',
            'hostname' => self::DEFAULT_HOST,
            'username' => self::DEFAULT_USERNAME,
            'password' => self::DEFAULT_PASSWORD,
            'database' => self::DEFAULT_DATABASE,
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug' => false,
            'charset' => self::DEFAULT_CHARSET,
            'DBCollat' => self::DEFAULT_COLLATION,
            'swapPre' => '',
            'encrypt' => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port' => self::DEFAULT_PORT,
        );

        try {
            $connection = \Config\Database::connect($config, false);
            $connection->query('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
            $connection->query("SET time_zone = '" . self::DEFAULT_TIMEZONE . "'");
            self::$ciConnection = $connection;
        } catch (\Throwable $e) {
            throw new RuntimeException('Attendance database connection or initialization failed.', 0, $e);
        }

        return self::$ciConnection;
    }

    public static function connect(): mysqli
    {
        if (!self::enabled()) {
            throw new RuntimeException('Attendance database integration is disabled.');
        }

        if (self::$nativeConnection instanceof mysqli) {
            return self::$nativeConnection;
        }

        mysqli_report(MYSQLI_REPORT_OFF);
        $db = mysqli_init();
        if (!$db instanceof mysqli) {
            throw new RuntimeException('Attendance database initialization failed.');
        }

        if (!$db->options(MYSQLI_INIT_COMMAND, 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci')) {
            throw new RuntimeException('Unable to initialize Attendance database character set.');
        }
        $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);

        if (!@$db->real_connect(
            self::DEFAULT_HOST,
            self::DEFAULT_USERNAME,
            self::DEFAULT_PASSWORD,
            self::DEFAULT_DATABASE,
            self::DEFAULT_PORT
        )) {
            throw new RuntimeException('Attendance database connection failed.');
        }

        if (!$db->query('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci') ||
            !$db->query("SET time_zone = '" . self::DEFAULT_TIMEZONE . "'")) {
            $db->close();
            throw new RuntimeException('Attendance database session initialization failed.');
        }

        self::$nativeConnection = $db;
        return $db;
    }

    public static function close(): void
    {
        if (self::$ciConnection instanceof BaseConnection) {
            self::$ciConnection->close();
        }
        self::$ciConnection = null;

        if (self::$nativeConnection instanceof mysqli) {
            @self::$nativeConnection->close();
        }
        self::$nativeConnection = null;
    }
}
