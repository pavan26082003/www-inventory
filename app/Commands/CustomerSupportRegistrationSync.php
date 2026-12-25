<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\CustomerSupport\InvitationMailService;
use App\Services\CustomerSupport\SupportWorkspaceService;

/**
 * Registration reconciliation for pending invitations without a Factor id.
 *
 * Disabled until E-Factor delivers exact email-plus-company lookup.
 * php spark customer-support:registration-sync
 *
 * PHP 7.4.33 compatible.
 */
class CustomerSupportRegistrationSync extends BaseCommand
{
    protected $group = 'Customer Support';
    protected $name = 'customer-support:registration-sync';
    protected $description = 'Reconcile pending invitations when the approved exact email-plus-company API exists.';
    protected $usage = 'customer-support:registration-sync [--dry-run]';
    protected $options = array(
        '--dry-run' => 'Report capability only. Never writes Factor or ERP data.'
    );

    public function run(array $params)
    {
        $lookup = (new InvitationMailService())->registrationLookupCapability();
        $workspaces = (new SupportWorkspaceService())->listEligibleWorkerWorkspaces();

        CLI::write('Customer Support registration sync', 'green');
        CLI::write('Eligible workspaces: ' . count($workspaces));
        CLI::write('Automatic sync: ' . (!empty($lookup['automatic']) ? 'enabled' : 'disabled'));
        CLI::write(
            isset($lookup['missing_capability'])
                ? (string) $lookup['missing_capability']
                : 'Exact email-plus-company lookup is unavailable.'
        );

        if (empty($lookup['automatic'])) {
            CLI::write('No invitations were changed.', 'yellow');
            return EXIT_SUCCESS;
        }

        CLI::error('Automatic sync is marked available but is not implemented. No invitations were changed.');
        return EXIT_ERROR;
    }
}
