<?php

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

$failed = 0;
function verifyIdentityAlignment(string $name, bool $ok, string $detail = ''): void
{
    global $failed;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
    if (!$ok) {
        $failed++;
    }
}

$userId = 177;
$brandId = 224;
$canonicalBrandId = 'BR26W3Z5V8AD';
$branchId = 'BH26NDX76FG5';
$context = array(
    'user_id' => $userId,
    'brand_id' => $brandId,
    'canonical_brand_id' => $canonicalBrandId,
    'branch_id' => $branchId,
    'access_level' => 'owner',
);

verifyIdentityAlignment(
    'numeric Inventory brand resolves to canonical ERP brand',
    \App\Services\ERP\CanonicalBrandId::code($brandId) === $canonicalBrandId
);
verifyIdentityAlignment(
    'Factor branch string is preserved',
    \App\Services\ERP\FactorBranchId::normalize($branchId) === $branchId
);

$erp = new \App\Models\ERP\ERPBaseModel();
$ownerGrant = $erp->getModuleAccess($userId, $canonicalBrandId, $branchId, 'inventory');
verifyIdentityAlignment('valid owner grant resolves', !empty($ownerGrant), (string) ($ownerGrant['access_level'] ?? 'missing'));
$staleGrant = $erp->getModuleAccess(219, $canonicalBrandId, $branchId, 'inventory');
verifyIdentityAlignment('Factor-ineligible grant fails closed', empty($staleGrant));

try {
    $access = (new \App\Models\Inventory\InventoryAccessModel())->dashboard($context);
    verifyIdentityAlignment(
        'Inventory access dashboard loads without legacy ERP tables',
        (string) ($access['meta']['brand_id'] ?? '') === (string) $brandId
            && (string) ($access['meta']['branch_id'] ?? '') === $branchId
    );
    verifyIdentityAlignment(
        'only valid active branch grants are listed',
        (int) ($access['summary']['active_users'] ?? -1) === 1,
        'active_users=' . (string) ($access['summary']['active_users'] ?? 'missing')
    );
} catch (Throwable $e) {
    verifyIdentityAlignment('Inventory access dashboard loads without legacy ERP tables', false, $e->getMessage());
}

try {
    $dashboard = (new \App\Models\Inventory\InventoryDashboardModel())->overview($context);
    verifyIdentityAlignment(
        'Inventory dashboard resolves canonical grant from numeric business brand',
        (string) ($dashboard['meta']['access_level'] ?? '') === 'owner'
            && (string) ($dashboard['meta']['branch_id'] ?? '') === $branchId,
        (string) ($dashboard['meta']['access_level'] ?? 'missing')
    );
} catch (Throwable $e) {
    verifyIdentityAlignment('Inventory dashboard resolves canonical grant from numeric business brand', false, $e->getMessage());
}

try {
    $warehouse = (new \App\Models\Inventory\InventoryWarehouseSetupModel())->workspace($context);
    $managerIds = array_map('intval', array_column((array) ($warehouse['managers'] ?? array()), 'id'));
    verifyIdentityAlignment(
        'warehouse manager lookup uses branch-exact current grants',
        in_array(177, $managerIds, true) && !in_array(219, $managerIds, true),
        'managers=' . implode(',', $managerIds)
    );
} catch (Throwable $e) {
    verifyIdentityAlignment('warehouse manager lookup uses branch-exact current grants', false, $e->getMessage());
}

echo 'FAILED ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
