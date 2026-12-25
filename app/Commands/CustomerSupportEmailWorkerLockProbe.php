<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Retired: global GET_LOCK('cs_email_worker') was replaced by item-level claims.
 *
 * Use: php spark customer-support:item-claim-probe
 */
class CustomerSupportEmailWorkerLockProbe extends BaseCommand
{
    protected $group = 'Customer Support';
    protected $name = 'customer-support:email-worker-lock-probe';
    protected $description = 'Retired. Use customer-support:item-claim-probe instead.';
    protected $usage = 'customer-support:email-worker-lock-probe';
    protected $arguments = array();
    protected $options = array();

    public function run(array $params)
    {
        CLI::write('Global email-worker GET_LOCK has been retired.', 'yellow');
        CLI::write('Item-level claims now own concurrency.', 'yellow');
        CLI::write('Run: php spark customer-support:item-claim-probe', 'green');
        return EXIT_SUCCESS;
    }
}
