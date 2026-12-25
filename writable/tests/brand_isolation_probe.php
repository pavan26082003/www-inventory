<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';

$db = Config\HRMS_Database::connect();
$erp = new mysqli('127.0.0.1', 'root', 'mysql', 'erp_db');

echo "=== HRMS BRANDS ===\n";
$r = $db->query('SELECT id, brand_name, brand_code, status FROM hrms_brands ORDER BY id');
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}

echo "\n=== TALENT DATA BY BRAND ===\n";
$tables = array('hrms_hiring_requests', 'hrms_recruitment_jobs', 'hrms_recruitment_candidates', 'hrms_recruitment_offers', 'hrms_onboarding_records', 'hrms_exit_records');
foreach ($tables as $t) {
    $r = $db->query("SELECT brand_id, COUNT(*) AS c FROM {$t} GROUP BY brand_id ORDER BY brand_id");
    echo $t . ":\n";
    while ($row = $r->fetch_assoc()) {
        echo '  brand ' . $row['brand_id'] . ' => ' . $row['c'] . "\n";
    }
}

echo "\n=== ERP BRANDS ===\n";
if (!$erp->connect_error) {
    $r = $erp->query('SELECT id, brand_name, brand_code FROM erp_brands ORDER BY id');
    while ($row = $r->fetch_assoc()) {
        echo json_encode($row) . "\n";
    }

    echo "\n=== ERP USER BRAND ACCESS (multi-brand users) ===\n";
    $r = $erp->query("SELECT uba.user_id, u.email, uba.brand_id, eb.brand_name, uba.status
        FROM erp_user_brand_access uba
        INNER JOIN erp_users u ON u.id = uba.user_id
        LEFT JOIN erp_brands eb ON eb.id = uba.brand_id
        WHERE uba.user_id IN (
            SELECT user_id FROM erp_user_brand_access GROUP BY user_id HAVING COUNT(DISTINCT brand_id) > 1
        )
        ORDER BY uba.user_id, uba.brand_id
        LIMIT 30");
    if ($r) {
        while ($row = $r->fetch_assoc()) {
            echo json_encode($row) . "\n";
        }
    }
}

echo "\n=== HRMS USERS SAME external_user_id MULTI BRAND ===\n";
$r = $db->query("SELECT external_user_id, GROUP_CONCAT(CONCAT(brand_id, ':', display_name) ORDER BY brand_id) AS brands
    FROM hrms_users WHERE external_user_id IS NOT NULL AND external_user_id > 0
    GROUP BY external_user_id HAVING COUNT(DISTINCT brand_id) > 1 LIMIT 20");
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}

echo "\n=== HRMS_BRANDS COLUMNS ===\n";
$r = $db->query('SHOW COLUMNS FROM hrms_brands');
while ($row = $r->fetch_assoc()) {
    echo $row['Field'] . ' ' . $row['Type'] . "\n";
}

echo "\n=== BRAND CODE MAPPING ERP vs HRMS ===\n";
if (!$erp->connect_error) {
    $r = $erp->query('SELECT id AS erp_id, brand_name, brand_code FROM erp_brands ORDER BY id');
    $erpBrands = array();
    while ($row = $r->fetch_assoc()) {
        $erpBrands[] = $row;
    }
    $r2 = $db->query('SELECT id AS hrms_id, brand_name, brand_code FROM hrms_brands ORDER BY id');
    $hrmsBrands = array();
    while ($row = $r2->fetch_assoc()) {
        $hrmsBrands[] = $row;
    }
    foreach ($erpBrands as $eb) {
        $match = 'NO MATCH';
        foreach ($hrmsBrands as $hb) {
            if (strcasecmp($eb['brand_code'], $hb['brand_code']) === 0
                || stripos($eb['brand_name'], $hb['brand_name']) !== false
                || stripos($hb['brand_name'], $eb['brand_name']) !== false) {
                $match = 'hrms_id=' . $hb['hrms_id'] . ' code=' . $hb['brand_code'];
                break;
            }
        }
        echo 'ERP id ' . $eb['erp_id'] . ' ' . $eb['brand_name'] . ' (' . $eb['brand_code'] . ') => ' . $match . "\n";
    }
}

echo "\n=== SIMULATE HRMS CONTEXT (external_user_id=177, erp brand hint 3=Metronix) ===\n";
$model = new App\Models\HRMS\HRMSBaseModel();
$erpModel = new App\Models\ERP\ERPBaseModel();
foreach (array(177, 1, 2, 3) as $uid) {
    $access = $erpModel->getUserBrandAccess($uid);
    echo "ERP user {$uid} brand access: " . json_encode(array_map(function ($r) {
        return array('brand_id' => $r['brand_id'] ?? 0, 'brand_name' => $r['brand_name'] ?? '', 'is_default' => $r['is_default'] ?? 0);
    }, $access)) . "\n";
}
$erpCtx = $model->buildHrmsErpContext(177, 'admin@demo.com', 3);
echo 'ERP context brand_id: ' . ($erpCtx['brand_id'] ?? 0) . ' name=' . ($erpCtx['brand_name'] ?? '') . "\n";
$userWithHint = $model->getHrmsUserByExternalId(177, 'admin@demo.com', (int) ($erpCtx['brand_id'] ?? 0));
echo 'HRMS user with ERP brand hint: ' . (empty($userWithHint) ? 'NOT FOUND' : json_encode(array('hrms_user_id'=>$userWithHint['hrms_user_id']??0,'brand_id'=>$userWithHint['brand_id']??0,'brand_name'=>$userWithHint['brand_name']??''))) . "\n";
$userFallback = $model->getHrmsUserByExternalId(177, 'admin@demo.com', 0);
echo 'HRMS user fallback (brand 0): ' . (empty($userFallback) ? 'NOT FOUND' : json_encode(array('hrms_user_id'=>$userFallback['hrms_user_id']??0,'brand_id'=>$userFallback['brand_id']??0,'brand_name'=>$userFallback['brand_name']??''))) . "\n";
$userHrms2 = $model->getHrmsUserByExternalId(177, 'admin@demo.com', 2);
echo 'HRMS user with hrms brand 2: ' . (empty($userHrms2) ? 'NOT FOUND' : json_encode(array('hrms_user_id'=>$userHrms2['hrms_user_id']??0,'brand_id'=>$userHrms2['brand_id']??0,'brand_name'=>$userHrms2['brand_name']??''))) . "\n";

echo "\n=== HRMS USERS brand 2 (Metronix) ===\n";
$r = $db->query("SELECT id, external_user_id, display_name, user_type, can_login FROM hrms_users WHERE brand_id = 2 LIMIT 10");
while ($row = $r->fetch_assoc()) echo json_encode($row) . "\n";

echo "\n=== METRONIX ERP USERS (brand access id 3) ===\n";
if (!$erp->connect_error) {
    $r = $erp->query("SELECT uba.user_id, u.email, u.display_name, uba.brand_id, uba.is_default
        FROM erp_user_brand_access uba
        INNER JOIN erp_users u ON u.id = uba.user_id
        WHERE uba.brand_id = 3 AND uba.access_status = 'active'
        LIMIT 15");
    while ($row = $r->fetch_assoc()) echo json_encode($row) . "\n";
}

echo "\n=== SIMULATE Metronix admin (external 331) ===\n";
$access331 = $erpModel->getUserBrandAccess(331);
echo 'ERP access: ' . json_encode(array_map(function ($r) {
    return array('brand_id' => $r['brand_id'] ?? 0, 'brand_name' => $r['brand_name'] ?? '');
}, $access331)) . "\n";
$ctx331 = $model->buildHrmsErpContext(331, '', 0);
echo 'ERP ctx erp_brand_id=' . ($ctx331['brand_id'] ?? 0) . ' hrms_brand_id=' . ($ctx331['hrms_brand_id'] ?? 0) . ' (' . ($ctx331['brand_name'] ?? '') . ")\n";
$hrmsScope = $model->resolveHrmsBrandIdForScope($ctx331, 0, 0);
echo 'resolveHrmsBrandIdForScope => ' . $hrmsScope . "\n";
$u331mapped = $model->getHrmsUserByExternalId(331, '', $hrmsScope);
echo 'HRMS user with mapped scope: ' . json_encode(array('brand_id'=>$u331mapped['brand_id']??0,'name'=>$u331mapped['brand_name']??'')) . "\n";
$talent = new App\Models\HRMS\HRMSTalentModel();
echo 'Talent candidates brand ' . $hrmsScope . ': ' . count($talent->getCandidates($hrmsScope)) . "\n";
echo 'mapErpBrandToHrmsBrandId(3) alone => ' . $model->mapErpBrandToHrmsBrandId(3) . "\n";
echo 'resolveHrmsBrandIdForScope with session hint 3 only => ' . $model->resolveHrmsBrandIdForScope(array(), 3, 0) . "\n";
