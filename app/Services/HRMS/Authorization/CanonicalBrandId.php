<?php

namespace App\Services\HRMS\Authorization;



/**
 * Maps Factor's private brands.id to the canonical brands.brand_id code.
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
     * ERP grant key. A current Factor brand code is returned as itself.
     * Numeric 203 is the previous Artic Fox HRMS/ERP tenant, not factor brands.id 203.
     * METRONIX, SW-DEMO, and any other missing brand return an empty string.
     *
     * @param mixed $value
     * @return string
     */
    public static function grantBrandKey($value)
    {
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
            // The existing CodeIgniter default connection already selects Factor
            // (factor_db2 locally, factor_db1 on production).
            $rows = \Config\Database::connect()->table('brands')
                ->select('id, brand_id')->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Factor brand mapping unavailable: ' . $e->getMessage());
            return;
        }
        foreach ($rows as $row) {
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
