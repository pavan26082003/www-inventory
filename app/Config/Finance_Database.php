<?php

namespace Config;

use mysqli;
use RuntimeException;

/**
 * finance_db connection. Does not create or alter tables.
 * PHP 7.4 compatible.
 */
final class Finance_Database
{
    /** @var mysqli|null */
    private static $connection = null;

    /** @var int */
    private static $txDepth = 0;

    private const DEFAULT_HOST = 'localhost';
    private const DEFAULT_PORT = 3306;
    private const DEFAULT_DATABASE = 'finance_db';
    private const DEFAULT_USERNAME = 'root';
    private const DEFAULT_PASSWORD = 'mysql';
    private const DEFAULT_CHARSET = 'utf8mb4';
    private const DEFAULT_TIMEZONE = '+05:30';

    private function __construct()
    {
    }

    public static function connect()
    {
        if (self::$connection instanceof mysqli) {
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
            throw new RuntimeException(
                'Finance database "' . $cfg['database'] . '" is not available. ' . $error
                . ' Install it with php db/finance/install.php before opening Finance.'
            );
        }
        if (!$db->set_charset($cfg['charset'])) {
            $error = $db->error;
            $db->close();
            throw new RuntimeException('Unable to set Finance database charset: ' . $error);
        }
        @$db->query("SET time_zone = '" . $db->real_escape_string($cfg['timezone']) . "'");
        self::$connection = $db;
        return self::$connection;
    }

    public static function server()
    {
        mysqli_report(MYSQLI_REPORT_OFF);
        $cfg = self::settings();
        $db = @new mysqli($cfg['hostname'], $cfg['username'], $cfg['password'], '', $cfg['port']);
        if (!($db instanceof mysqli) || (int) $db->connect_errno !== 0) {
            $error = ($db instanceof mysqli) ? (string) ($db->connect_error ?: 'Unknown error.') : 'mysqli init failed.';
            throw new RuntimeException('Finance server connection failed: ' . $error);
        }
        return $db;
    }

    public static function databaseName()
    {
        return self::settings()['database'];
    }

    /**
     * @param callable $fn
     * @return mixed
     */
    public static function transaction($fn)
    {
        $db = self::connect();
        $outer = self::$txDepth === 0;
        if ($outer && !$db->begin_transaction()) {
            throw new RuntimeException('Finance transaction could not start: ' . $db->error);
        }
        self::$txDepth++;
        try {
            $result = $fn($db);
            self::$txDepth--;
            if ($outer && !$db->commit()) {
                throw new RuntimeException('Finance transaction could not commit: ' . $db->error);
            }
            return $result;
        } catch (\Throwable $e) {
            self::$txDepth--;
            if ($outer) {
                $db->rollback();
            }
            throw $e;
        }
    }

    public static function reset()
    {
        if (self::$connection instanceof mysqli) {
            @self::$connection->close();
        }
        self::$connection = null;
        self::$txDepth = 0;
    }

    /**
     * @return array{hostname:string,username:string,password:string,database:string,port:int,charset:string,timezone:string}
     */
    public static function settings()
    {
        return array(
            'hostname' => self::envString('FINANCE_DB_HOST', self::DEFAULT_HOST),
            'username' => self::envString('FINANCE_DB_USERNAME', self::DEFAULT_USERNAME),
            'password' => self::envString('FINANCE_DB_PASSWORD', self::DEFAULT_PASSWORD),
            'database' => self::envString('FINANCE_DB_DATABASE', self::DEFAULT_DATABASE),
            'port' => self::envInt('FINANCE_DB_PORT', self::DEFAULT_PORT),
            'charset' => self::envString('FINANCE_DB_CHARSET', self::DEFAULT_CHARSET),
            'timezone' => self::envString('FINANCE_DB_TIMEZONE', self::DEFAULT_TIMEZONE),
        );
    }

    private static function envString($key, $default)
    {
        $value = getenv($key);
        if (!is_string($value) || trim($value) === '') {
            return $default;
        }
        return trim($value);
    }

    private static function envInt($key, $default)
    {
        $value = getenv($key);
        if (!is_string($value) || trim($value) === '' || !ctype_digit(trim($value))) {
            return (int) $default;
        }
        return (int) trim($value);
    }
}
