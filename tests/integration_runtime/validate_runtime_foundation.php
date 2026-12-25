<?php

/** Read-only Phase 1 runtime foundation validation. */

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}

$root = dirname(__DIR__, 2);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

$result = array(
    'run_at' => date('Y-m-d H:i:s'),
    'php_version' => PHP_VERSION,
    'read_only' => true,
    'checks' => array(),
);

$check = static function ($name, callable $callback) use (&$result): void {
    try {
        $data = $callback();
        $result['checks'][$name] = array('status' => 'PASS', 'data' => $data);
    } catch (\Throwable $e) {
        $result['checks'][$name] = array(
            'status' => 'FAIL',
            'error_type' => get_class($e),
            'error' => $e->getMessage(),
        );
    }
};

$check('procurement_database_group', static function (): array {
    $db = Config\Database::connect(Config\Procurement_Database::GROUP, false);
    $row = $db->query('SELECT DATABASE() AS database_name, 1 AS query_proof')->getRowArray();
    return array(
        'group' => Config\Procurement_Database::GROUP,
        'database' => (string) ($row['database_name'] ?? ''),
        'query_proof' => (int) ($row['query_proof'] ?? 0),
    );
});

$check('procurement_workflow_model_reads', static function (): array {
    $brandId = 1;
    return array(
        'sourcing_requests' => count((new App\Models\Procurement\ProcurementSourcingModel())->sourcingRequests($brandId)),
        'rfqs' => count((new App\Models\Procurement\ProcurementRfqModel())->rfqs($brandId)),
        'quotations' => count((new App\Models\Procurement\ProcurementQuotationModel())->quotations($brandId)),
        'purchase_orders' => count((new App\Models\Procurement\ProcurementPurchaseOrderModel())->purchaseOrders($brandId)),
        'vendor_invoices' => count((new App\Models\Procurement\ProcurementInvoiceModel())->vendorInvoices($brandId)),
        'health' => (new App\Services\Procurement\ProcurementRuntimeDiagnosticService())->inspect($brandId),
    );
});

$check('finance_api_controller_autoload', static function (): array {
    $files = glob(FCPATH . 'API/V1/finance/*ApiController.php');
    $classes = array();
    foreach ($files as $file) {
        $class = 'Api\\V1\\finance\\' . basename($file, '.php');
        $classes[$class] = class_exists($class);
    }
    if (empty($classes) || in_array(false, $classes, true)) {
        throw new RuntimeException('One or more Finance API controllers cannot be autoloaded.');
    }
    return array('controller_count' => count($classes), 'classes' => $classes);
});

$check('finance_api_route_targets', static function (): array {
    $text = file_get_contents(APPPATH . 'Config/FinanceRoutes.php');
    $start = strpos($text, "group('api/v1/finance'");
    $end = $start !== false ? strpos($text, "\n});", $start) : false;
    if ($start === false || $end === false) {
        throw new RuntimeException('Finance API route group could not be parsed.');
    }
    $group = substr($text, $start, $end - $start);
    preg_match_all("/'([A-Za-z0-9_]+)::([A-Za-z0-9_]+)(?:\\/[^']*)?'/", $group, $matches, PREG_SET_ORDER);
    $targets = array();
    foreach ($matches as $match) {
        $class = 'Api\\V1\\finance\\' . $match[1];
        $key = $class . '::' . $match[2];
        $targets[$key] = false;
        if (class_exists($class) && method_exists($class, $match[2])) {
            $targets[$key] = (new ReflectionMethod($class, $match[2]))->isPublic();
        }
    }
    if (empty($targets) || in_array(false, $targets, true)) {
        throw new RuntimeException('One or more Finance API route targets cannot be resolved.');
    }
    return array('target_count' => count($targets), 'targets' => $targets);
});

$check('finance_integration_configuration', static function (): array {
    return array(
        'class_available' => class_exists('Config\\ErpIntegration'),
        'api_only' => Config\ErpIntegration::apiOnly(),
        'consumers_enabled' => Config\ErpIntegration::consumersEnabled(),
        'historical_replay_enabled' => Config\ErpIntegration::historicalReplayEnabled(),
        'new_message_boundary' => array(
            'min_message_id' => Config\ErpIntegration::consumerMinMessageId(),
            'not_before' => Config\ErpIntegration::consumerNotBefore(),
        ),
    );
});

$check('finance_integration_service_instantiation', static function (): array {
    $classes = array(
        'App\\Services\\finance\\FinanceModuleErpBridgeService',
        'App\\Services\\finance\\FinanceItemMirConsumerService',
        'App\\Services\\finance\\FinanceThreeWayMatchService',
        'App\\Services\\finance\\FinanceVoucherModuleSyncService',
        'App\\Services\\finance\\FinanceBankPaymentCallbackService',
    );
    $out = array();
    foreach ($classes as $class) {
        $instance = new $class();
        $out[$class] = get_class($instance);
    }
    return $out;
});

$check('module_subscription_diagnostic', static function (): array {
    return (new App\Services\Integration\ModuleIntegrationDiagnosticService())->inspect(1, 0);
});

$check('consumer_runtime_schema', static function (): array {
    $db = Config\ERP_Database::ci();
    $tables = array('erp_integration_runtime_states', 'erp_integration_attempt_history');
    foreach ($tables as $table) {
        if (!$db->tableExists($table)) {
            throw new RuntimeException('Missing runtime table: ' . $table);
        }
    }
    return array(
        'runtime_state_rows' => (int) $db->table('erp_integration_runtime_states')->countAllResults(),
        'attempt_history_rows' => (int) $db->table('erp_integration_attempt_history')->countAllResults(),
        'procurement_item_reference_table' => Config\Database::connect(Config\Procurement_Database::GROUP, false)->tableExists('proc_item_references'),
    );
});

$failed = 0;
foreach ($result['checks'] as $row) {
    if ($row['status'] !== 'PASS') {
        $failed++;
    }
}
$result['summary'] = array(
    'passed' => count($result['checks']) - $failed,
    'failed' => $failed,
    'status' => $failed === 0 ? 'PASS' : 'FAIL',
);

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
