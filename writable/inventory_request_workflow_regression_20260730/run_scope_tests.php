<?php
/**
 * Inventory Request Center workflow regression checks (CLI).
 *
 * Covers scope rules, filter normalization, and quick-counter gate assertions
 * without mutating production data.
 *
 * Usage (from project root):
 *   php writable/inventory_request_workflow_regression_20260730/run_scope_tests.php
 */

$root = dirname(__DIR__, 2);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
define('ROOTPATH', $root . DIRECTORY_SEPARATOR);

spl_autoload_register(function ($class) use ($root) {
    $prefixes = array(
        'App\\' => $root . '/app/',
        'Config\\' => $root . '/app/Config/',
        'Api\\' => $root . '/API/',
    );
    foreach ($prefixes as $prefix => $base) {
        if (strpos($class, $prefix) !== 0) {
            continue;
        }
        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = $base . $relative . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
        // API controllers live under API/V1/...
        $alt = $root . '/' . str_replace('\\', '/', $class) . '.php';
        if (is_file($alt)) {
            require_once $alt;
        }
    }
});

use App\Models\Inventory\InventoryRequestsModel;
use App\Models\Inventory\InventoryWorkflowPolicy;

$results = array();
$failed = 0;

function assertTrue($cond, $name, &$results, &$failed)
{
    if ($cond) {
        $results[] = array('name' => $name, 'result' => 'PASS');
        echo "[PASS] {$name}\n";
        return;
    }
    $failed++;
    $results[] = array('name' => $name, 'result' => 'FAIL');
    echo "[FAIL] {$name}\n";
}

$model = new InventoryRequestsModel();
$ref = new ReflectionClass($model);

$isScoped = $ref->getMethod('isInventoryScopedRequest');
$isScoped->setAccessible(true);

$normalize = $ref->getMethod('normalizeRequestListFilter');
$normalize->setAccessible(true);

$assertQci = $ref->getMethod('assertQuickCounterIssueAllowed');
$assertQci->setAccessible(true);

assertTrue(
    !$isScoped->invoke($model, array(
        'source_module' => 'hrms',
        'target_module' => 'finance',
        'request_type' => 'general',
    )),
    'A1 foreign hrms/finance general hidden',
    $results,
    $failed
);

assertTrue(
    !$isScoped->invoke($model, array(
        'source_module' => 'finance',
        'target_module' => '',
        'request_type' => 'purchase',
    )),
    'A2 finance purchase hidden',
    $results,
    $failed
);

assertTrue(
    $isScoped->invoke($model, array(
        'source_module' => 'sales',
        'target_module' => 'inventory',
        'request_type' => 'general',
    )),
    'A3 target inventory visible',
    $results,
    $failed
);

assertTrue(
    $isScoped->invoke($model, array(
        'source_module' => 'inventory',
        'target_module' => 'procurement',
        'request_type' => 'purchase_request',
    )),
    'A4 source inventory visible',
    $results,
    $failed
);

assertTrue(
    $isScoped->invoke($model, array(
        'source_module' => '',
        'target_module' => null,
        'request_type' => 'stock_request',
    )),
    'A5 legacy empty+stock_request visible',
    $results,
    $failed
);

assertTrue(
    !$isScoped->invoke($model, array(
        'source_module' => '',
        'target_module' => '',
        'request_type' => 'payroll',
    )),
    'A6 empty+payroll hidden',
    $results,
    $failed
);

assertTrue($normalize->invoke($model, 'all') === '', 'A8 normalize all', $results, $failed);
assertTrue($normalize->invoke($model, '') === '', 'A8 normalize empty', $results, $failed);
assertTrue($normalize->invoke($model, null) === '', 'A8 normalize null', $results, $failed);
assertTrue($normalize->invoke($model, 'approved') === 'approved', 'A8 normalize value kept', $results, $failed);

assertTrue(
    !$isScoped->invoke($model, array(
        'source_module' => 'finance',
        'target_module' => 'finance',
        'request_type' => 'purchase_request',
    )),
    'A-extra finance+purchase_request not pulled by type whitelist alone',
    $results,
    $failed
);

$policy = new InventoryWorkflowPolicy();
$policyRef = new ReflectionClass($policy);
$defaults = $policyRef->getMethod('defaultReservationPolicy');
$defaults->setAccessible(true);
$settings = $defaults->invoke($policy);
assertTrue(
    empty($settings['auto_reserve_after_approval']),
    'B-policy auto_reserve_after_approval default false',
    $results,
    $failed
);

$stockReq = array('request_type' => 'stock_request', 'approval_status' => 'approved', 'request_status' => 'approved');
try {
    $assertQci->invoke($model, $stockReq, array());
    assertTrue(false, 'E1 missing confirmation blocked', $results, $failed);
} catch (Throwable $e) {
    assertTrue(true, 'E1 missing confirmation blocked', $results, $failed);
}

try {
    $assertQci->invoke($model, $stockReq, array(
        'issue_mode' => 'quick_counter_issue',
        'handover_confirmed' => true,
        'handover_reason' => '',
    ));
    assertTrue(false, 'E2 missing reason blocked', $results, $failed);
} catch (Throwable $e) {
    assertTrue(true, 'E2 missing reason blocked', $results, $failed);
}

try {
    $assertQci->invoke($model, array('request_type' => 'sales_dispatch'), array(
        'issue_mode' => 'quick_counter_issue',
        'handover_confirmed' => true,
        'handover_reason' => 'Counter pickup',
    ));
    assertTrue(false, 'E-extra dispatch type blocked', $results, $failed);
} catch (Throwable $e) {
    assertTrue(true, 'E-extra dispatch type blocked', $results, $failed);
}

try {
    $assertQci->invoke($model, $stockReq, array(
        'issue_mode' => 'quick_counter_issue',
        'handover_confirmed' => true,
        'handover_reason' => 'Walk-in handover',
    ));
    assertTrue(true, 'E4 valid quick counter payload accepted by gate', $results, $failed);
} catch (Throwable $e) {
    assertTrue(false, 'E4 valid quick counter payload accepted by gate: ' . $e->getMessage(), $results, $failed);
}

try {
    $erp = \Config\ERP_Database::connect();
    $res = $erp->query(
        "SELECT id, brand_id, source_module, target_module, request_type
         FROM erp_requests
         WHERE status != 'deleted'
           AND LOWER(COALESCE(source_module,'')) NOT IN ('','inventory')
           AND LOWER(COALESCE(target_module,'')) NOT IN ('','inventory')
         ORDER BY id DESC LIMIT 1"
    );
    $row = $res ? $res->fetch_assoc() : null;
    if ($row) {
        try {
            $model->findInventoryScopedRequestOrFail(
                array('brand_id' => (int) $row['brand_id']),
                (int) $row['id']
            );
            assertTrue(false, 'A7 foreign findOrFail blocked', $results, $failed);
        } catch (Throwable $e) {
            assertTrue(
                $e->getMessage() === 'This request does not belong to Inventory.',
                'A7 foreign findOrFail blocked with clear message',
                $results,
                $failed
            );
        }
    } else {
        $results[] = array('name' => 'A7 foreign findOrFail blocked', 'result' => 'SKIP (no foreign row found)');
        echo "[SKIP] A7 foreign findOrFail blocked (no foreign row found)\n";
    }

    // A9 KPI vs list scope: counts for demand queue should match list total for same brand sample
    $brandRes = $erp->query("SELECT id FROM erp_brands ORDER BY id ASC LIMIT 1");
    $brand = $brandRes ? $brandRes->fetch_assoc() : null;
    if ($brand) {
        $ctx = array('brand_id' => (int) $brand['id'], 'user_id' => 1);
        $summary = $model->getSummary($ctx, array('queue_view' => 'demand'));
        $list = $model->getRequests($ctx, array('queue_view' => 'demand', 'page' => 1, 'per_page' => 1));
        $listTotal = (int) (($list['pagination']['total'] ?? 0));
        assertTrue(
            (int) ($summary['total_requests'] ?? -1) === $listTotal,
            'A9 KPI total_requests matches list total under demand scope',
            $results,
            $failed
        );
    }
} catch (Throwable $e) {
    $results[] = array('name' => 'A7/A9 live DB probe', 'result' => 'SKIP (' . $e->getMessage() . ')');
    echo "[SKIP] live DB probe: " . $e->getMessage() . "\n";
}

$reportPath = __DIR__ . '/RESULTS.json';
file_put_contents($reportPath, json_encode(array(
    'ran_at' => date('c'),
    'failed' => $failed,
    'results' => $results,
), JSON_PRETTY_PRINT));

echo "\nFailed: {$failed}\nReport: {$reportPath}\n";
exit($failed > 0 ? 1 : 0);
