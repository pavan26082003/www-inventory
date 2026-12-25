<?php
/**
 * Attendance System database connection.
 *
 * All employee, face, recognition and attendance data lives in attendance_db. Owner/admin credentials are stored in users.password per current project requirements.
 */

function getDBConnection(): mysqli
{
    $host = getenv('ATTENDANCE_DB_HOST') ?: '127.0.0.1';
    $user = getenv('ATTENDANCE_DB_USER') ?: 'root';
    $pass = getenv('ATTENDANCE_DB_PASSWORD') ?: 'mysql';
    $db   = getenv('ATTENDANCE_DB_NAME') ?: 'attendance_db';
    $port = (int)(getenv('ATTENDANCE_DB_PORT') ?: 3306);

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli($host, $user, $pass, $db, $port);
    $conn->set_charset('utf8mb4');
    return $conn;
}
