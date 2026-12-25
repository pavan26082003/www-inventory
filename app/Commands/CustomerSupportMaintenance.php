<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\CustomerSupport\RetentionService;
use App\Services\CustomerSupport\SupportWorkspaceService;
use App\Services\CustomerSupport\TenantContext;
use App\Services\CustomerSupport\WorkerHealthService;

/**
 * php spark customer-support:maintenance
 * php spark customer-support:maintenance --dry-run
 *
 * PHP 7.4.33 compatible.
 */
class CustomerSupportMaintenance extends BaseCommand
{
    protected $group = 'Customer Support';
    protected $name = 'customer-support:maintenance';
    protected $description = 'Purge approved Customer Support operational logs using retention settings.';
    protected $usage = 'customer-support:maintenance [--dry-run]';
    protected $options = array(
        '--dry-run' => 'Count rows that would be deleted without deleting them.'
    );

    public function run(array $params)
    {
        $health = new WorkerHealthService();
        $runId = 0;

        try {
            $workspace = (new SupportWorkspaceService())->requireDefaultWorkspace();
            // Retention deletes only rows with a company ownership column.
            // Shared tables without ownership evidence are never purged.
            \App\Services\CustomerSupport\BrandContext::current()->activate($workspace);
            if (!empty($workspace['tenant_id'])) {
                (new TenantContext())->resolveSupportWorkspace(
                    (int) $workspace['tenant_id'],
                    (int) $workspace['support_brand_id']
                );
            }

            $runId = $health->start('maintenance');
            $dryRun = CLI::getOption('dry-run') !== null;
            $service = new RetentionService();
            $result = $dryRun ? $service->preview() : $service->purge();

            CLI::write($dryRun ? 'Retention dry-run (no deletions).' : 'Retention cleanup completed.', 'green');
            foreach ($result['items'] as $item) {
                CLI::write(
                    '  ' . $item['table']
                    . ' older than ' . $item['days'] . ' days: '
                    . $item['count']
                    . ($dryRun ? ' would delete' : ' / deleted ' . $item['deleted'])
                );
            }
            CLI::write('Total: ' . (int) $result['total']);

            $health->finish($runId, 'SUCCESS', array(
                'processed' => (int) $result['total'],
                'success' => (int) $result['total'],
                'failed' => 0
            ));
        } catch (\Throwable $e) {
            $health->finish($runId, 'FAILED', array(), $e->getMessage());
            CLI::error('Maintenance failed: ' . $e->getMessage());
            return EXIT_ERROR;
        }

        return EXIT_SUCCESS;
    }
}
