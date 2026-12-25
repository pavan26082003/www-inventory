<?php
// Suggestions come only from users. This API intentionally has no brand/branch master-table dependencies.
require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/config/database.php';
header('Content-Type: application/json; charset=utf-8');
requireOwner();
try {
    $conn = getDBConnection();
    $result = $conn->query("SELECT DISTINCT brand, branch, brand_id, branch_id FROM users WHERE brand IS NOT NULL AND brand <> '' AND branch IS NOT NULL AND branch <> '' ORDER BY brand, branch");
    $brands = []; $branches = []; $seenBrands = []; $seenBranches = [];
    while ($item = $result->fetch_assoc()) {
        $b = (string)$item['brand']; $br = (string)$item['branch'];
        $brandId = (string)($item['brand_id'] ?? $b);
        $branchId = (string)($item['branch_id'] ?? $br);
        $key = strtolower($b) . "\0" . $brandId;
        if (!isset($seenBrands[$key])) {
            $seenBrands[$key] = true;
            $brands[] = ['brand'=>$b, 'brand_id'=>$brandId];
        }
        $key = strtolower($b) . "\0" . strtolower($br) . "\0" . $branchId;
        if (!isset($seenBranches[$key])) {
            $seenBranches[$key] = true;
            $branches[] = ['brand'=>$b, 'branch'=>$br, 'brand_id'=>$brandId, 'branch_id'=>$branchId];
        }
    }
    $result->free(); $conn->close();
    echo json_encode(['success'=>true,'brands'=>$brands,'branches'=>$branches]);
} catch (Throwable $e) {
    error_log('Unable to load brand suggestions: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Could not load existing brand/branch suggestions.']);
}
