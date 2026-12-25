<?php

namespace App\Commands;

use App\Services\Integration\ModuleIntegrationDiagnosticService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class IntegrationsDiagnose extends BaseCommand
{
    protected $group = 'ERP Integration';
    protected $name = 'integrations:diagnose';
    protected $description = 'Read-only module subscription, entitlement, endpoint, and consumer diagnostic.';
    protected $usage = 'integrations:diagnose --brand 1 [--branch 0]';
    protected $options = array(
        '--brand' => 'Required brand/company ID.',
        '--branch' => 'Optional branch ID; default 0.',
    );

    public function run(array $params)
    {
        $brandId = (int) (CLI::getOption('brand') ?? 0);
        $branchId = (int) (CLI::getOption('branch') ?? 0);
        try {
            $result = (new ModuleIntegrationDiagnosticService())->inspect($brandId, $branchId);
            CLI::write(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable $e) {
            CLI::error($e->getMessage());
        }
    }
}
