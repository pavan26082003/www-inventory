<?php

namespace App\Services\ERP;

/**
 * Maps Factor's private brands.id to the canonical brands.brand_id code.
 * The map is read from the default Factor connection, the same connection
 * Factor authorization uses for access, branches, and subscriptions.
 * PHP 7.4 compatible. The map is loaded once per request.
 */
class CanonicalBrandId
{
    /** @var array<int, string>|null */
    private static $codeById = null;

    /** @var array<string, int>|null */
    private static $idByCode = null;

    public static function reset()
    {
        self::$codeById = null;
        self::$idByCode = null;
    }

    /**
     * @param mixed $value Surrogate id or canonical code.
     * @return string
     */
    public static function code($value)
    {
        self::warm();
        $value = trim((string) $value);
        if ($value === '' || $value === '0') {
            return '';
        }
        if (preg_match('/^[1-9][0-9]{0,17}$/', $value)) {
            return isset(self::$codeById[(int) $value]) ? self::$codeById[(int) $value] : '';
        }
        $key = strtoupper($value);
        if (!isset(self::$idByCode[$key])) {
            return '';
        }
        $id = (int) self::$idByCode[$key];
        return isset(self::$codeById[$id]) ? self::$codeById[$id] : '';
    }

    /**
     * @param mixed $value Surrogate id or canonical code.
     * @return int
     */
    public static function surrogate($value)
    {
        self::warm();
        $value = trim((string) $value);
        if ($value === '' || $value === '0') {
            return 0;
        }
        if (preg_match('/^[1-9][0-9]{0,17}$/', $value) && isset(self::$codeById[(int) $value])) {
            return (int) $value;
        }
        $key = strtoupper($value);
        return isset(self::$idByCode[$key]) ? (int) self::$idByCode[$key] : 0;
    }

    /**
     * Factor grant key. A current Factor brand code is returned as itself.
     * Numeric ids map through Factor brands.id on the default Factor connection.
     *
     * @param mixed $value
     * @return string
     */
    public static function grantBrandKey($value)
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0') {
            return '';
        }
        if (preg_match('/^[1-9][0-9]{0,17}$/', $value)) {
            return self::code($value);
        }
        $key = strtoupper($value);
        if (preg_match('/^[A-Z][A-Z0-9_-]{3,59}$/', $key)) {
            return $key;
        }
        return self::code($value);
    }

    private static function warm()
    {
        if (self::$codeById !== null) {
            return;
        }
        self::$codeById = array();
        self::$idByCode = array();
        try {
            $db = \Config\Database::connect();
            if (method_exists($db, 'initialize')) {
                $db->initialize();
            }
            $conn = isset($db->connID) ? $db->connID : null;
            if (!$conn instanceof \mysqli) {
                log_message('error', 'Factor brand code map unavailable: default database connection is missing.');
                return;
            }
            $result = $conn->query('SELECT id, brand_id FROM brands');
            if (!$result) {
                log_message('error', 'Factor brand code map unavailable: ' . $conn->error);
                return;
            }
        } catch (\Throwable $e) {
            log_message('error', 'Factor brand code map unavailable: ' . $e->getMessage());
            return;
        }
        while ($row = $result->fetch_assoc()) {
            $id = (int) ($row['id'] ?? 0);
            $code = trim((string) ($row['brand_id'] ?? ''));
            if ($id <= 0 || $code === '' || $code === (string) $id) {
                continue;
            }
            self::$codeById[$id] = $code;
            self::$idByCode[strtoupper($code)] = $id;
        }
    }
}
