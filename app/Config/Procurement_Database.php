<?php

namespace Config;

use CodeIgniter\Database\Config;

/**
 * Procurement Database Configuration
 *
 * Main website DB: factor_db2
 * ERP Core DB: erp_db
 * Procurement DB: procrument_db (live operational data)
 *
 * MySQL 5.7+ / 8.x compatible (utf8mb4_unicode_ci).
 * PHP 7.4.33 compatible.
 */
class Procurement_Database extends Config
{
    public $defaultGroup = 'procurement';

    public $procurement = array();
    public $erp_core = array();

    /** MySQL error from the last failed procurement probe. Empty when a database accepted the login. */
    public $lastConnectError = '';

    public function __construct()
    {
        parent::__construct();

        $shared = self::sharedAppDefaults();
        $host = self::envString('PROCUREMENT_DB_HOST', (string) ($shared['hostname'] ?? 'localhost'));
        $user = self::envString('PROCUREMENT_DB_USERNAME', (string) ($shared['username'] ?? 'root'));
        $pass = self::envString('PROCUREMENT_DB_PASSWORD', (string) ($shared['password'] ?? 'mysql'));
        $port = self::envInt('PROCUREMENT_DB_PORT', (int) ($shared['port'] ?? 3306));
        $charset = self::envString('PROCUREMENT_DB_CHARSET', 'utf8mb4');
        $preferred = self::envString('PROCUREMENT_DB_DATABASE', 'procrument_db');

        $names = array();
        foreach (array($preferred, 'procrument_db', 'procurement_db') as $name) {
            if ($name !== '' && !in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        mysqli_report(MYSQLI_REPORT_OFF);
        $database = $preferred;
        $this->lastConnectError = '';
        foreach ($names as $name) {
            $probe = @new \mysqli($host, $user, $pass, $name, $port);
            if ($probe instanceof \mysqli && (int) $probe->connect_errno === 0) {
                $database = $name;
                $this->lastConnectError = '';
                @$probe->close();
                break;
            }
            $detail = ($probe instanceof \mysqli && (string) $probe->connect_error !== '')
                ? (string) $probe->connect_error
                : 'mysqli init failed.';
            $this->lastConnectError = $name . ' at ' . $host . ' (user ' . $user . '): ' . $detail;
            if ($probe instanceof \mysqli) {
                @$probe->close();
            }
        }

        $this->procurement = array(
            'DSN'      => '',
            'hostname' => $host,
            'username' => $user,
            'password' => $pass,
            'database' => $database,
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug'  => (ENVIRONMENT !== 'production'),
            'charset'  => $charset,
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre'  => '',
            'encrypt'  => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port'     => $port,
        );

        $this->erp_core = array(
            'DSN'      => '',
            'hostname' => self::envString('ERP_DB_HOST', '127.0.0.1'),
            'username' => self::envString('ERP_DB_USERNAME', 'root'),
            'password' => self::envString('ERP_DB_PASSWORD', 'mysql'),
            'database' => self::envString('ERP_DB_DATABASE', 'erp_db'),
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug'  => (ENVIRONMENT !== 'production'),
            'charset'  => self::envString('ERP_DB_CHARSET', 'utf8mb4'),
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre'  => '',
            'encrypt'  => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port'     => self::envInt('ERP_DB_PORT', 3306),
        );
    }

    private static function sharedAppDefaults()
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

    private static function envString($key, $default)
    {
        $value = self::readEnv($key);
        if ($value === null) {
            return $default;
        }
        $value = trim((string) $value);
        return $value !== '' ? $value : $default;
    }

    private static function envInt($key, $default)
    {
        $value = self::readEnv($key);
        if ($value === null) {
            return (int) $default;
        }
        $validated = filter_var($value, FILTER_VALIDATE_INT);
        return $validated !== false ? (int) $validated : (int) $default;
    }

    private static function readEnv($key)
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
