<?php
header('Content-Type: application/json; charset=utf-8');
try {
    require_once dirname(__DIR__) . '/config/database.php';
    $conn = getDBConnection();
    $result = $conn->query("SELECT DATABASE() AS db_name, COUNT(*) AS admin_count FROM users WHERE user_type IN ('owner','admin') AND status='active'");
    $row = $result->fetch_assoc();
    $conn->close();
    echo json_encode([
        'success' => true,
        'database' => $row['db_name'],
        'active_owner_admin_users' => (int)$row['admin_count'],
        'message' => 'Attendance database connection is working.'
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Attendance database connection failed.',
        'error' => $e->getMessage()
    ]);
}
