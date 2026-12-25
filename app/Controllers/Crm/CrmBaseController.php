<?php
namespace App\Controllers\Crm;

use App\Controllers\Sales\SalesBaseController;
use App\Database\SalesCrmSchemaInstaller;
use App\Services\Sales\SalesFactorTenantScopeService;

/**
 * CRM API / page base — same tenant session as Sales shell.
 * Renders Views/Crm (not Views/Sales).
 * PHP 7.4 compatible.
 */
class CrmBaseController extends SalesBaseController
{
    protected string $salesViewFolder = 'Crm';
    protected string $salesPagesFolder = 'Crm/pages';
    protected string $salesDefaultRoute = 'dashboard';

    public function __construct()
    {
        parent::__construct();
        $this->ensureCrmSchema();
    }

    protected function ensureCrmSchema(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            $installer = new SalesCrmSchemaInstaller();
            $installer->ensureCrmHomeSchema();
            $installer->ensureCrmOpportunitySchema();
            $installer->ensureCrmCampaignSchema();
            if (method_exists($installer, 'ensureCrmReportsSchema')) {
                $installer->ensureCrmReportsSchema();
            }
            if (method_exists($installer, 'ensureCrmCommunicationsSchema')) {
                $installer->ensureCrmCommunicationsSchema();
            }
            if (method_exists($installer, 'ensureCrmAutomationSchema')) {
                $installer->ensureCrmAutomationSchema();
            }
            if (method_exists($installer, 'ensureCrmLeadManagementSchema')) {
                $installer->ensureCrmLeadManagementSchema();
            }
            if (method_exists($installer, 'ensureCrmRelationshipWorkflowSchema')) {
                $installer->ensureCrmRelationshipWorkflowSchema();
            }
            if (method_exists($installer, 'ensureWorkspaceDashboardsSchema')) {
                $installer->ensureWorkspaceDashboardsSchema();
            }
            if (method_exists($installer, 'ensureCrmFieldTrackingSchema')) {
                $installer->ensureCrmFieldTrackingSchema();
            }
        } catch (\Throwable $e) {
            // Schema may already exist; APIs degrade gracefully when tables missing.
        }
        // Schema column ensure only (no historical backfill). Optional; tables already exist in prod.
        try {
            (new SalesFactorTenantScopeService())->ensure();
        } catch (\Throwable $e) {
        }
    }

    protected function renderCrmShell(array $viewData = [])
    {
        return view('Crm/standalone', $viewData);
    }

    protected function crmJsonSuccess($data = array(), string $message = 'Success')
    {
        return $this->salesJsonSuccess($data, $message);
    }

    protected function crmJsonError(string $message = 'Something went wrong', int $statusCode = 400, array $data = array())
    {
        return $this->salesJsonError($message, $statusCode, $data);
    }

    protected function crmFilters(): array
    {
        return $this->salesFilters();
    }

    protected function crmPayload(): array
    {
        return $this->salesPayload();
    }

    protected function handleCrmException(\Throwable $e)
    {
        return $this->handleSalesException($e);
    }
}
