<?php
require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/config/database.php';
requireOwner();
header('Content-Type: application/json; charset=utf-8');

try {
    $conn = getDBConnection();

    $brands = [];
    $result = $conn->query("SELECT id, brand_code, brand_name, timezone FROM brands WHERE status='active' ORDER BY brand_name, id");
    while ($row = $result->fetch_assoc()) {
        $brands[] = [
            'id' => (int)$row['id'],
            'brand_code' => $row['brand_code'],
            'brand_name' => $row['brand_name'],
            'timezone' => $row['timezone'],
        ];
    }

    $branches = [];
    $result = $conn->query("SELECT id, brand_id, branch_code, branch_name, timezone FROM branches WHERE status='active' ORDER BY brand_id, branch_name, id");
    while ($row = $result->fetch_assoc()) {
        $branches[] = [
            'id' => (int)$row['id'],
            'brand_id' => (int)$row['brand_id'],
            'branch_code' => $row['branch_code'],
            'branch_name' => $row['branch_name'],
            'timezone' => $row['timezone'],
        ];
    }

    $conn->close();
    echo json_encode(['success' => true, 'brands' => $brands, 'branches' => $branches]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
