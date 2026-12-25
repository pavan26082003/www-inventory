<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(
        '127.0.0.1',
        'root',
        '',
        'attendance_db',
        3306
    );

    $conn->set_charset('utf8mb4');

    echo "<h2>Database connection successful</h2>";

    $result = $conn->query("SHOW TABLES");

    echo "<pre>";

    while ($row = $result->fetch_array()) {
        echo $row[0] . PHP_EOL;
    }

    echo "</pre>";

    $conn->close();

} catch (Throwable $e) {

    http_response_code(500);

    echo "<h2>Database connection failed</h2>";
    echo "<pre>";
    echo $e->getMessage();
    echo "</pre>";
}