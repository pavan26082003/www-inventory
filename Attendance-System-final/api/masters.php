<?php
// Legacy endpoint retained for compatibility; all suggestions come from users IDs.
require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/config/database.php';
header('Content-Type: application/json; charset=utf-8');
requireOwner();
try {
    $conn = getDBConnection();
    $result = $conn->query("SELECT DISTINCT brand_id, branch_id FROM users WHERE brand_id IS NOT NULL AND brand_id <> '' AND branch_id IS NOT NULL AND branch_id <> '' ORDER BY brand_id, branch_id");
    $brands = []; $branches = []; $seen = [];
    while ($row = $result->fetch_assoc()) {
        $brandId = (string)$row['brand_id'];
        $branchId = (string)$row['branch_id'];
        if (!isset($seen[$brandId])) { $seen[$brandId] = true; $brands[] = ['brand_id'=>$brandId]; }
        $branches[] = ['brand_id'=>$brandId, 'branch_id'=>$branchId];
    }
    $result->free(); $conn->close();
    echo json_encode(['success'=>true,'brands'=>$brands,'branches'=>$branches]);
} catch (Throwable $e) {
    error_log('Brand/branch ID lookup failed: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Unable to load stored identifiers.']);
}
