<?php

namespace Config\Messaging;

use CodeIgniter\Database\BaseConnection;
use mysqli;
use RuntimeException;

/**
 * Messaging database connection.
 *
 * Settings live in this file. A server copy may override them with
 * app/Config/Messaging/database.local.php, which is not part of the
 * deployment patch. This class does not read a CodeIgniter database group.
 *
 * PHP 7.4 compatible.
 */
final class Database
{
    /** @var mysqli|null */
    private static $connection = null;

    /** @var BaseConnection|null */
    private static $ciConnection = null;

    /** @var array<string,mixed>|null */
    private static $config = null;

    /** @var string */
    private static $applicationDatabase = '';

    private const DEFAULT_TIMEZONE = '+05:30';

    private function __construct()
    {
    }

    public static function connect(): mysqli
    {
        if (self::$connection instanceof mysqli) {
            try {
                if (@self::$connection->ping()) {
                    return self::$connection;
                }
            } catch (\Throwable $e) {
                self::$connection = null;
            }
        }

        mysqli_report(MYSQLI_REPORT_OFF);

        $group = self::groupConfig();
        $errors = array();
        foreach (self::databaseCandidates($group) as $databaseName) {
            $attempt = $group;
            $attempt['database'] = $databaseName;
            $error = '';
            $db = self::openConnection($attempt, $error);
            if (!$db instanceof mysqli) {
                $errors[] = $databaseName . ': ' . $error;
                continue;
            }
            if (!self::schemaPresent($db)) {
                $errors[] = $databaseName . ': messaging tables were not found.';
                $db->close();
                continue;
            }
            self::$config['database'] = $databaseName;
            self::$connection = $db;
            return self::$connection;
        }

        self::fail('Messaging database connection failed. ' . implode(' | ', $errors));
    }

    public static function ci(): BaseConnection
    {
        if (self::$ciConnection instanceof BaseConnection) {
            return self::$ciConnection;
        }

        try {
            self::$ciConnection = \CodeIgniter\Database\Config::connect(self::groupConfig(), false);
            $charset = self::sqlName((string) self::groupConfig()['charset']);
            $collation = self::sqlName((string) self::groupConfig()['DBCollat']);
            self::$ciConnection->query('SET NAMES ' . $charset . ' COLLATE ' . $collation);
            self::$ciConnection->query('SET time_zone = ?', array(self::timezone()));
        } catch (\Throwable $e) {
            self::$ciConnection = null;
            self::fail('Messaging database connection failed.');
        }

        return self::$ciConnection;
    }

    /**
     * @return array{database:string,tables:array<int,string>}
     */
    public static function status(): array
    {
        $db = self::connect();
        $required = array(
            'msg_directory_profiles',
            'msg_conversations',
            'msg_conversation_members',
            'msg_messages',
            'msg_message_attachments',
            'msg_message_reactions',
        );
        $present = array();
        foreach ($required as $table) {
            $safe = self::sqlName($table);
            $result = $db->query("SHOW TABLES LIKE '" . $safe . "'");
            if ($result && $result->num_rows > 0) {
                $present[] = $table;
            }
            if ($result) {
                $result->free();
            }
        }
        if (count($present) !== count($required)) {
            self::fail('Messaging database schema is unavailable.');
        }

        return array(
            'database' => self::databaseName(),
            'tables' => $present,
        );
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

    public static function databaseName(): string
    {
        return (string) self::groupConfig()['database'];
    }

    /**
     * @return array<string,mixed>
     */
    private static function groupConfig(): array
    {
        if (is_array(self::$config)) {
            return self::$config;
        }

        $config = array(
            'DSN' => '',
            'hostname' => '127.0.0.1',
            'username' => '',
            'password' => '',
            'database' => 'messaging_db',
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug' => false,
            'charset' => 'utf8mb4',
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre' => '',
            'encrypt' => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port' => 3306,
        );

        $config = self::applyApplicationCredentials($config);
        $applicationUsername = trim((string) $config['username']);

        $local = self::localOverride();
        foreach ($local as $key => $value) {
            if (!array_key_exists($key, $config) || $key === 'failover') {
                continue;
            }
            if ($applicationUsername !== '' && in_array($key, array('hostname', 'username', 'password', 'port'), true)) {
                continue;
            }
            if ($key === 'port') {
                $config[$key] = (int) $value;
                continue;
            }
            if ($key === 'pConnect' || $key === 'DBDebug' || $key === 'encrypt' || $key === 'compress' || $key === 'strictOn') {
                $config[$key] = (bool) $value;
                continue;
            }
            $config[$key] = (string) $value;
        }

        $config['hostname'] = self::environmentValue('MESSAGING_DB_HOST', (string) $config['hostname']);
        $config['username'] = self::environmentValue('MESSAGING_DB_USERNAME', (string) $config['username']);
        $password = getenv('MESSAGING_DB_PASSWORD');
        if ($password !== false) {
            $config['password'] = (string) $password;
        }
        $config['database'] = self::environmentValue('MESSAGING_DB_DATABASE', (string) $config['database']);
        $config['charset'] = self::environmentValue('MESSAGING_DB_CHARSET', (string) $config['charset']);
        $config['DBCollat'] = self::environmentValue('MESSAGING_DB_COLLATION', (string) $config['DBCollat']);
        $port = getenv('MESSAGING_DB_PORT');
        if ($port !== false && trim((string) $port) !== '') {
            $config['port'] = (int) $port;
        }

        self::sqlName((string) $config['charset']);
        self::sqlName((string) $config['DBCollat']);
        self::sqlName((string) $config['database']);

        self::$config = $config;
        return self::$config;
    }

    /**
     * Messaging tables may live in messaging_db or in the default application
     * database when the server uses another database name.
     *
     * @param array<string,mixed> $group
     * @return string[]
     */
    private static function databaseCandidates(array $group): array
    {
        $names = array();
        foreach (array(
            (string) ($group['database'] ?? ''),
            self::$applicationDatabase,
        ) as $name) {
            $name = trim($name);
            if ($name === '' || !preg_match('/^[A-Za-z0-9_]+$/', $name) || in_array($name, $names, true)) {
                continue;
            }
            $names[] = $name;
        }
        if (empty($names)) {
            $names[] = 'messaging_db';
        }
        return $names;
    }

    /**
     * @param array<string,mixed> $config
     * @return array<string,mixed>
     */
    private static function applyApplicationCredentials(array $config): array
    {
        try {
            if (!class_exists('\\Config\\Database')) {
                return $config;
            }
            $database = new \Config\Database();
            $group = isset($database->default) && is_array($database->default) ? $database->default : array();
            if (!empty($group['hostname'])) {
                $config['hostname'] = (string) $group['hostname'];
            }
            if (!empty($group['username'])) {
                $config['username'] = (string) $group['username'];
            }
            if (array_key_exists('password', $group)) {
                $config['password'] = (string) $group['password'];
            }
            if (!empty($group['port'])) {
                $config['port'] = (int) $group['port'];
            }
            self::$applicationDatabase = trim((string) ($group['database'] ?? ''));
        } catch (\Throwable $e) {
            self::$applicationDatabase = '';
        }
        return $config;
    }

    /**
     * @param array<string,mixed> $group
     */
    private static function openConnection(array $group, &$error): ?mysqli
    {
        $error = '';
        $db = mysqli_init();
        if (!$db instanceof mysqli) {
            $error = 'mysqli init failed';
            return null;
        }
        $connected = @$db->real_connect(
            (string) $group['hostname'],
            (string) $group['username'],
            (string) $group['password'],
            (string) $group['database'],
            (int) $group['port']
        );
        if (!$connected) {
            $error = self::safeDriverError(mysqli_connect_error());
            return null;
        }
        $charset = self::sqlName((string) $group['charset']);
        $collation = self::sqlName((string) $group['DBCollat']);
        $namesSql = 'SET NAMES ' . $charset . ' COLLATE ' . $collation;
        if (!$db->set_charset($charset) || !$db->query($namesSql)) {
            $error = self::safeDriverError($db->error);
            $db->close();
            return null;
        }
        $timezone = self::timezone();
        $escapedTimezone = $db->real_escape_string($timezone);
        if (!$db->query("SET time_zone = '{$escapedTimezone}'")) {
            $error = self::safeDriverError($db->error);
            $db->close();
            return null;
        }
        return $db;
    }

    private static function schemaPresent(mysqli $db): bool
    {
        $result = $db->query("SHOW TABLES LIKE 'msg_conversations'");
        $present = $result instanceof \mysqli_result && $result->num_rows > 0;
        if ($result instanceof \mysqli_result) {
            $result->free();
        }
        return $present;
    }

    private static function safeDriverError($error): string
    {
        $error = trim((string) $error);
        if ($error === '') {
            return 'connection failed';
        }
        if (strlen($error) > 240) {
            $error = substr($error, 0, 240);
        }
        return $error;
    }

    /**
     * @return array<string,mixed>
     */
    private static function localOverride(): array
    {
        $path = __DIR__ . DIRECTORY_SEPARATOR . 'database.local.php';
        if (!is_file($path)) {
            return array();
        }

        $loaded = include $path;
        return is_array($loaded) ? $loaded : array();
    }

    private static function timezone(): string
    {
        $timezone = self::environmentValue('MESSAGING_DB_TIMEZONE', self::DEFAULT_TIMEZONE);
        if (!preg_match('/^[+-][0-9]{2}:[0-9]{2}$/', $timezone)) {
            return self::DEFAULT_TIMEZONE;
        }
        return $timezone;
    }

    private static function environmentValue(string $key, string $default): string
    {
        $value = getenv($key);
        if ($value === false || trim((string) $value) === '') {
            return $default;
        }
        return trim((string) $value);
    }

    private static function sqlName(string $value): string
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $value)) {
            self::fail('Messaging database connection failed.');
        }
        return $value;
    }

    private static function fail(string $message): void
    {
        if (function_exists('log_message')) {
            log_message('error', $message);
        }
        throw new RuntimeException($message);
    }
}
