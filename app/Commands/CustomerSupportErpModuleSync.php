<?php

namespace App\Commands;

use App\Services\CustomerSupport\ErpModuleSyncService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\CustomerSupportErpSync;

/**
 * Synchronize the verified ERP module registry into the local snapshot.
 *
 * php spark customer-support:erp-module-sync
 *
 * Recommended schedule: every 30 minutes.
 * This command does not install or change a server scheduler.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerSupportErpModuleSync extends BaseCommand
{
    protected $group = 'Customer Support';
    protected $name = 'customer-support:erp-module-sync';
    protected $description = 'Synchronize verified ERP modules without activating Customer Support products.';
    protected $usage = 'customer-support:erp-module-sync';

    /**
     * @param array $params
     * @return int
     */
    public function run(array $params)
    {
        unset($params);
        try {
            $result = (new ErpModuleSyncService())->synchronize();
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support ERP module sync failed.');
            CLI::error('ERP module sync failed.');

            return EXIT_ERROR;
        }

        if (empty($result['ok'])) {
            CLI::error(isset($result['message']) ? (string) $result['message'] : 'ERP module sync failed.');

            return EXIT_ERROR;
        }

        CLI::write(
            'Synchronized '
            . (int) $result['module_count']
            . ' modules. Discovered '
            . (int) $result['discovered_count']
            . '. Changed '
            . (int) $result['changed_count']
            . '. Recommended interval: '
            . CustomerSupportErpSync::intervalMinutes()
            . ' minutes.',
            'green'
        );

        return EXIT_SUCCESS;
    }
}
