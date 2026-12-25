<?php

namespace App\Services\Factor;

/**
 * Name of the Factor database used by Factor APIs.
 *
 * Prefers the CodeIgniter default group, then the Factor API connection name.
 * PHP 7.4 compatible.
 */
final class FactorSchema
{
    /**
     * @return string
     */
    public static function name()
    {
        $value = '';
        try {
            $database = function_exists('config') ? config('Database') : new \Config\Database();
            $value = trim((string) ($database->default['database'] ?? ''));
        } catch (\Throwable $e) {
            $value = '';
        }
        if ($value === '') {
            $env = getenv('database.default.database');
            $value = is_string($env) ? trim($env) : '';
        }
        if ($value === '') {
            $value = 'factor_db2';
        }
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]{0,63}$/D', $value)) {
            throw new \RuntimeException('The Factor database configuration does not name a Factor schema.');
        }
        return $value;
    }
}
