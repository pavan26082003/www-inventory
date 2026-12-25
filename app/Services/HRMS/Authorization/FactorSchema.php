<?php

namespace App\Services\HRMS\Authorization;

/**
 * Name of the Factor database already selected by the CodeIgniter default group.
 *
 * Local AMPPS and production each set that name in the existing default group.
 * This reads app/Config/Database.php only. It does not add a connection group,
 * environment variable, or fallback schema name.
 *
 * Factor-owned services should query unqualified tables on
 * \Config\Database::connect(). This name exists for the remaining same-server
 * reads that still qualify a table while connected to another schema.
 *
 * PHP 7.4 compatible.
 */
final class FactorSchema
{
    public static function name(): string
    {
        $database = function_exists('config') ? config('Database') : new \Config\Database();
        $value = trim((string) ($database->default['database'] ?? ''));
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]{0,63}$/D', $value)) {
            throw new \RuntimeException('The default database configuration does not name a Factor schema.');
        }
        return $value;
    }
}
