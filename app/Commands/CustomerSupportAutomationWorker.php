<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\CustomerSupport\AutomationService;
use App\Services\CustomerSupport\SupportWorkspaceService;
use App\Services\CustomerSupport\TenantContext;

/**
 * Build 12 time-based automation worker.
 *
 * php spark customer-support:automation-worker
 *
 * PHP 7.4.33 compatible.
 */
class CustomerSupportAutomationWorker extends BaseCommand
{
    protected $group = 'Customer Support';
    protected $name = 'customer-support:automation-worker';
    protected $description = 'Evaluate and execute time-based Customer Support automation rules.';
    protected $usage = 'customer-support:automation-worker';
    protected $arguments = array();
    protected $options = array();

    public function run(array $params)
    {
        try {
            $workspaces = (new SupportWorkspaceService())->listEligibleWorkerWorkspaces();
            $processed = 0;
            $matched = 0;
            $failed = 0;
            foreach ($workspaces as $workspace) {
                $brandId = isset($workspace['support_brand_id']) ? (int) $workspace['support_brand_id'] : 0;
                if ($brandId <= 0) {
                    continue;
                }
                \App\Services\CustomerSupport\BrandContext::current()->activate($workspace);
                $tenantId = isset($workspace['tenant_id']) ? (int) $workspace['tenant_id'] : 0;
                if ($tenantId > 0) {
                    (new TenantContext())->resolveSupportWorkspace($tenantId, $brandId);
                }
                $result = (new AutomationService())->processTimeRules(50);
                $processed += isset($result['processed']) ? (int) $result['processed'] : 0;
                $matched += isset($result['matched']) ? (int) $result['matched'] : 0;
                $failed += isset($result['failed']) ? (int) $result['failed'] : 0;
            }
            CLI::write(
                'Automation worker: workspaces=' . count($workspaces)
                . ' processed=' . $processed
                . ' matched=' . $matched
                . ' failed=' . $failed,
                'green'
            );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Automation worker failed: ' . $e->getMessage());
            CLI::error('Automation worker failed: ' . $e->getMessage());
            return EXIT_ERROR;
        }

        return EXIT_SUCCESS;
    }
}
