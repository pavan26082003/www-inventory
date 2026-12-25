<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Database\BaseConnection;
use mysqli;

/**
 * @deprecated Compatibility proxy for older scripts. Production HRMS code uses
 * Attendance_Database so CI4 resolves app/Config/Attendance_Database.php.
 */
final class HRMS_AttendanceDatabase
{
    private function __construct()
    {
    }

    public static function enabled(): bool
    {
        return Attendance_Database::enabled();
    }

    public static function ci(): BaseConnection
    {
        return Attendance_Database::ci();
    }

    public static function connect(): mysqli
    {
        return Attendance_Database::connect();
    }

    public static function close(): void
    {
        Attendance_Database::close();
    }
}
