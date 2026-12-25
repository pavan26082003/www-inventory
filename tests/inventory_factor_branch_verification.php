<?php

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

use App\Models\Inventory\InventoryAccessModel;
use App\Models\Inventory\InventoryRequestsModel;
use App\Models\Inventory\InventoryStockControlModel;
use App\Models\Inventory\InventoryWarehousePutawayModel;
use App\Models\Inventory\InventoryWarehouseSystemLocationService;
use App\Services\ERP\ErpOrganizationService;
use App\Services\ERP\FactorBranchId;
use App\Services\ERP\OrganizationApiClient;

$branchA = 'BH26NDX76FG5';
$branchB = 'BH26E6Y2K6KY';
$userId = 74;
$companyId = 203;
$results = array();

function check($name, $ok, $detail = '')
{
    global $results;
    $results[] = array($ok ? 'PASS' : 'FAIL', $name, $detail);
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

$contextA = array('user_id' => $userId, 'brand_id' => $companyId, 'branch_id' => $branchA);
$contextB = array('user_id' => $userId, 'brand_id' => $companyId, 'branch_id' => $branchB);

check('factor branch kept', FactorBranchId::normalize($branchA) === $branchA);
check('numeric branch rejected', FactorBranchId::normalize('1') === '');
check('empty is not company-wide', FactorBranchId::normalize('') === '');

$org = new ErpOrganizationService();
$company = $org->getCompany($userId, $companyId);
check('in-process company 203', !empty($company['ok']), isset($company['error']['code']) ? $company['error']['code'] : 'ok');
$other = $org->branchBelongsToCompany($userId, $companyId, 'BH26S39BAKRY');
check('other company branch rejected', empty($other['ok']));
$sameCompanyOtherBranch = $org->branchBelongsToCompany($userId, $companyId, $branchB);
check('second branch belongs to company 203', !empty($sameCompanyOtherBranch['ok']));

$client = new OrganizationApiClient();
$unavailable = $client->get($userId, '/companies');
check('unset API base is unavailable', isset($unavailable['error']['code']) && $unavailable['error']['code'] === 'organization_unavailable', isset($unavailable['error']['code']) ? $unavailable['error']['code'] : '');

class InventoryBranchProbe extends InventoryStockControlModel
{
    public function insertBalance(array $params)
    {
        return $this->executeStatement(
            "INSERT INTO inventory_stock_balances (brand_id, branch_id, warehouse_id, location_id, item_id, quantity_on_hand, reserved_quantity, available_quantity, average_cost, total_value, status, created_at)
             VALUES (?, ?, ?, ?, ?, 5, 0, 5, 1, 5, 'active', NOW())",
            $params
        );
    }
}

$putaway = new InventoryWarehousePutawayModel();
$access = new InventoryAccessModel();
$stock = new InventoryBranchProbe();
$staging = new InventoryWarehouseSystemLocationService();

try {
    $savedA = $putaway->saveWarehouse($contextA, array(
        'warehouse_name' => 'Factor Main Factory Test',
        'warehouse_code' => 'WH-FACTOR-A',
        'warehouse_type' => 'main',
        'status' => 'active',
        'is_default' => 1,
        'branch_id' => $branchA,
    ));
    check('warehouse created on branch A', (int) ($savedA['id'] ?? 0) > 0, (string) ($savedA['id'] ?? ''));
} catch (Throwable $e) {
    check('warehouse created on branch A', false, $e->getMessage());
    $savedA = array('id' => 0);
}

try {
    $savedB = $putaway->saveWarehouse($contextB, array(
        'warehouse_name' => 'Factor Manufacturing Test',
        'warehouse_code' => 'WH-FACTOR-B',
        'warehouse_type' => 'production',
        'status' => 'active',
        'is_default' => 1,
        'branch_id' => $branchB,
    ));
    check('warehouse created on branch B', (int) ($savedB['id'] ?? 0) > 0, (string) ($savedB['id'] ?? ''));
} catch (Throwable $e) {
    check('warehouse created on branch B', false, $e->getMessage());
    $savedB = array('id' => 0);
}

$warehouseA = (int) ($savedA['id'] ?? 0);
$warehouseB = (int) ($savedB['id'] ?? 0);

if ($warehouseA > 0) {
    try {
        $stageA = $staging->ensureForWarehouse($contextA, $warehouseA);
        check('receiving route created for branch A', (int) ($stageA['receiving_location_id'] ?? 0) > 0);
    } catch (Throwable $e) {
        check('receiving route created for branch A', false, $e->getMessage());
    }
}
if ($warehouseB > 0) {
    try {
        $staging->ensureForWarehouse($contextB, $warehouseB);
        check('receiving route created for branch B', true);
    } catch (Throwable $e) {
        check('receiving route created for branch B', false, $e->getMessage());
    }
}

$listedA = array();
try {
    $listedA = $putaway->listWarehouses($contextA);
    $ids = array();
    $foreign = false;
    foreach ($listedA as $row) {
        $ids[] = (int) $row['id'];
        if (FactorBranchId::normalize($row['branch_id'] ?? '') !== $branchA) {
            $foreign = true;
        }
    }
    check('branch A listing stays on branch A', !$foreign && in_array($warehouseA, $ids, true) && !in_array($warehouseB, $ids, true));
} catch (Throwable $e) {
    check('branch A listing stays on branch A', false, $e->getMessage());
}

try {
    $listedB = $putaway->listWarehouses($contextB);
    $ids = array();
    foreach ($listedB as $row) {
        $ids[] = (int) $row['id'];
    }
    check('branch B listing does not include branch A', in_array($warehouseB, $ids, true) && !in_array($warehouseA, $ids, true));
} catch (Throwable $e) {
    check('branch B listing does not include branch A', false, $e->getMessage());
}

try {
    $putaway->listWarehouses(array('user_id' => $userId, 'brand_id' => $companyId, 'branch_id' => '1'));
    check('invalid branch listing fails closed', false, 'listing returned');
} catch (Throwable $e) {
    check('invalid branch listing fails closed', true, $e->getMessage());
}

try {
    $routes = $putaway->getInboundRoutingOptions($contextA);
    $routeIds = array();
    foreach ($routes['routes'] as $route) {
        $routeIds[] = (int) $route['warehouse_id'];
    }
    check('inbound routing stays on branch A', ($routes['branch_id'] ?? '') === $branchA && in_array($warehouseA, $routeIds, true) && !in_array($warehouseB, $routeIds, true), (string) ($routes['message'] ?? ''));
} catch (Throwable $e) {
    check('inbound routing stays on branch A', false, $e->getMessage());
}

try {
    $access->switchContext($contextA, array('brand_id' => $companyId, 'branch_id' => $branchB));
    check('cross-branch context switch denied', false, 'switch succeeded');
} catch (Throwable $e) {
    check('cross-branch context switch denied', strpos($e->getMessage(), 'do not have Inventory access') !== false, $e->getMessage());
}

try {
    $switched = $access->switchContext($contextA, array('brand_id' => $companyId, 'branch_id' => $branchA));
    check('authorized branch context switch', (string) ($switched['selected']['branch_id'] ?? '') === $branchA);
} catch (Throwable $e) {
    check('authorized branch context switch', false, $e->getMessage());
}

$binA = 0;
$binA2 = 0;
if ($warehouseA > 0) {
    try {
        $bin = $putaway->saveLocation($contextA, array(
            'warehouse_id' => $warehouseA,
            'location_name' => 'Factor Bin A',
            'location_code' => 'BIN-FACTOR-A',
            'location_type' => 'bin',
            'status' => 'active',
        ));
        $binA = (int) ($bin['id'] ?? 0);
        $bin2 = $putaway->saveLocation($contextA, array(
            'warehouse_id' => $warehouseA,
            'location_name' => 'Factor Bin A2',
            'location_code' => 'BIN-FACTOR-A2',
            'location_type' => 'bin',
            'status' => 'active',
        ));
        $binA2 = (int) ($bin2['id'] ?? 0);
        check('storage locations created on branch A', $binA > 0 && $binA2 > 0);
    } catch (Throwable $e) {
        check('storage locations created on branch A', false, $e->getMessage());
    }
}

if ($warehouseB > 0) {
    try {
        $putaway->saveLocation($contextA, array(
            'warehouse_id' => $warehouseB,
            'location_name' => 'Should Fail',
            'location_code' => 'BIN-CROSS',
            'location_type' => 'bin',
        ));
        check('cross-branch location create denied', false, 'create succeeded');
    } catch (Throwable $e) {
        check('cross-branch location create denied', true, $e->getMessage());
    }
}

$itemId = 90;
if ($warehouseA > 0 && $binA > 0 && $binA2 > 0) {
    $stock->insertBalance(array($companyId, $branchA, $warehouseA, $binA, $itemId));
    try {
        $rows = $stock->getWarehouseStockRows($contextA, array());
        $seenB = false;
        $seenA = false;
        foreach ($rows['rows'] as $row) {
            if ((string) ($row['branch_id'] ?? '') === $branchB) {
                $seenB = true;
            }
            if ((int) ($row['warehouse_id'] ?? 0) === $warehouseA) {
                $seenA = true;
            }
        }
        check('stock rows stay on branch A', $seenA && !$seenB);
    } catch (Throwable $e) {
        check('stock rows stay on branch A', false, $e->getMessage());
    }

    try {
        $emptyRows = $stock->getWarehouseStockRows(array('user_id' => $userId, 'brand_id' => $companyId, 'branch_id' => ''), array());
        check('stock query without branch fails closed', empty($emptyRows['rows']), 'rows ' . count($emptyRows['rows']));
    } catch (Throwable $e) {
        check('stock query without branch fails closed', true, $e->getMessage());
    }

    try {
        $moved = $stock->saveStockTransfer($contextA, array(
            'item_id' => $itemId,
            'from_warehouse_id' => $warehouseA,
            'to_warehouse_id' => $warehouseA,
            'from_location_id' => $binA,
            'to_location_id' => $binA2,
            'quantity' => 1,
            'idempotency_key' => 'factor-branch-transfer-' . $binA,
        ));
        $ledger = $stock->getStockLedgerRows($contextA, array());
        $ledgerForeign = false;
        foreach ($ledger['rows'] as $ledgerRow) {
            if (isset($ledgerRow['branch_id']) && $ledgerRow['branch_id'] !== '' && $ledgerRow['branch_id'] !== $branchA) {
                $ledgerForeign = true;
            }
        }
        check('stock transfer inside branch A', !empty($moved) && !$ledgerForeign, 'ledger ' . count($ledger['rows']));
    } catch (Throwable $e) {
        check('stock transfer inside branch A', false, $e->getMessage());
    }

    if ($warehouseB > 0) {
        try {
            $stock->saveStockTransfer($contextA, array(
                'item_id' => $itemId,
                'from_warehouse_id' => $warehouseA,
                'to_warehouse_id' => $warehouseB,
                'from_location_id' => $binA2,
                'to_location_id' => $binA,
                'quantity' => 1,
            ));
            check('cross-branch transfer denied', false, 'transfer succeeded');
        } catch (Throwable $e) {
            check('cross-branch transfer denied', true, $e->getMessage());
        }
    }
}

$requests = new InventoryRequestsModel();
try {
    $requests->reserveStock($contextB, 1);
    check('reservation on another branch denied', false, 'reservation succeeded');
} catch (Throwable $e) {
    check('reservation on another branch denied', true, $e->getMessage());
}

$failed = 0;
foreach ($results as $result) {
    if ($result[0] === 'FAIL') {
        $failed++;
    }
}
echo 'FAILED ' . $failed . ' OF ' . count($results) . PHP_EOL;
exit($failed > 0 ? 1 : 0);
