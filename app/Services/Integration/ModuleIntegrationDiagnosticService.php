<?php

namespace App\Services\Integration;

use App\Models\Procurement\ProcurementIntegrationModel;
use Config\ERP_Database;

/** Read-only entitlement, endpoint, and consumer availability diagnostic. */
class ModuleIntegrationDiagnosticService
{
    public function inspect(int $brandId, int $branchId = 0): array
    {
        if ($brandId <= 0) {
            throw new \InvalidArgumentException('brand_id must be greater than zero.');
        }

        $db = ERP_Database::ci();
        $registry = new IntegrationConsumerRegistry();
        $policy = new ProcurementIntegrationModel();
        $ctx = array('brand_id' => $brandId, 'branch_id' => max(0, $branchId), 'user_id' => 0);
        $modules = array('INVENTORY', 'PROCUREMENT', 'FINANCE');
        $out = array();

        foreach ($modules as $moduleCode) {
            $global = $db->table('erp_modules')
                ->where('module_key', strtolower($moduleCode))
                ->get(1)->getRowArray();
            $subscription = $policy->moduleSubscription($ctx, $moduleCode);
            $dispatch = $policy->canDispatchToModule($ctx, $moduleCode);
            $endpoint = $this->endpointAvailability($moduleCode);
            $consumer = $registry->targetAvailability($moduleCode);
            $fallback = strtolower((string) ($subscription['fallback_behavior'] ?? 'manual_queue'));

            $out[$moduleCode] = array(
                'brand_id' => $brandId,
                'branch_id' => max(0, $branchId),
                'module' => $moduleCode,
                'global_module_status' => (string) ($global['status'] ?? 'missing'),
                'subscription_state' => (string) ($subscription['subscription_status'] ?? 'missing'),
                'subscribed' => !empty($subscription['subscribed']),
                'entitlement_source' => (string) ($subscription['source'] ?? 'unknown'),
                'integration_mode' => (string) ($dispatch['mode'] ?? 'manual'),
                'integration_enabled' => !empty($dispatch['can_dispatch']),
                'manual_fallback_allowed' => in_array($fallback, array('manual', 'manual_queue', 'allow_manual'), true),
                'fallback_behavior' => $fallback,
                'endpoint' => $endpoint,
                'consumer' => $consumer,
            );
        }

        return array(
            'ok' => true,
            'read_only' => true,
            'brand_id' => $brandId,
            'branch_id' => max(0, $branchId),
            'source_of_truth' => 'erp_db.erp_modules + erp_db.erp_company_module_subscriptions',
            'modules' => $out,
        );
    }

    private function endpointAvailability(string $module): array
    {
        $map = array(
            'INVENTORY' => array('Api\\V1\\Inventory\\InventoryApiController', 'health', '/index.php/api/v1/inventory/health'),
            'PROCUREMENT' => array('App\\Controllers\\Procurement\\ProcurementController', 'testDb', '/index.php/procurement/health'),
            'FINANCE' => array('Api\\V1\\finance\\FinanceHealthApiController', 'index', '/index.php/api/v1/finance/health'),
        );
        $target = $map[$module];
        return array(
            'path' => $target[2],
            'class' => $target[0],
            'method' => $target[1],
            'class_available' => class_exists($target[0]),
            'method_available' => class_exists($target[0]) && method_exists($target[0], $target[1]),
        );
    }
}
