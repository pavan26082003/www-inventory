<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\IntegrationClientModel;
use App\Models\CustomerSupport\IntegrationRequestModel;
use Config\CustomerSupportIntegrationModules;

/**
 * Integrations main-page payload: summary, analytics, enriched clients.
 * PHP 7.4.33 compatible.
 */
class IntegrationDashboardService
{
    /** @var IntegrationAuthService */
    protected $auth;

    /** @var IntegrationClientModel */
    protected $clients;

    /** @var IntegrationRequestModel */
    protected $requests;

    public function __construct()
    {
        $this->auth = new IntegrationAuthService();
        $this->clients = new IntegrationClientModel();
        $this->requests = new IntegrationRequestModel();
    }

    /**
     * @param int $brandId
     * @param bool $includeAudit
     * @return array
     */
    public function pageData($brandId, $includeAudit = false)
    {
        $brandId = (int) $brandId;
        $clients = $this->auth->listPublicClients();
        $counts = $this->clients->statusCounts($brandId);
        $activity = $this->requests->dailyActivityForBrand($brandId, 30);
        $byProduct = $this->requests->requestsByProductForBrand($brandId, 30);

        $companyName = 'Customer Support workspace';
        try {
            $workspace = BrandContext::current()->getWorkspace();
            if (is_array($workspace) && !empty($workspace['workspace_name'])) {
                $companyName = (string) $workspace['workspace_name'];
            }
        } catch (\Throwable $e) {
        }

        foreach ($clients as &$client) {
            if (empty($client['company_name'])) {
                $client['company_name'] = $companyName;
            }
        }
        unset($client);

        return array(
            'summary' => array(
                'total' => isset($counts['total']) ? (int) $counts['total'] : count($clients),
                'active' => isset($counts['active']) ? (int) $counts['active'] : 0,
                'pending_setup' => isset($counts['pending_setup']) ? (int) $counts['pending_setup'] : 0,
                'disabled' => isset($counts['disabled']) ? (int) $counts['disabled'] : 0
            ),
            'clients' => $clients,
            'activity' => $activity,
            'requests_by_product' => $byProduct,
            'company_name' => $companyName,
            'api_base_url' => rtrim(site_url('api/v1/customer-support'), '/'),
            'audit' => $includeAudit
                ? $this->requests->listRecentForBrand($brandId, 50)
                : array(),
            'modules' => CustomerSupportIntegrationModules::catalog(),
            'scopes' => array_keys(IntegrationSourceRegistry::approvedUiScopes()),
            'scope_labels' => IntegrationSourceRegistry::approvedUiScopes(),
            'restricted_scopes' => IntegrationSourceRegistry::restrictedScopes(),
            'integration_types' => IntegrationSourceRegistry::integrationTypes()
        );
    }

    /**
     * Detail payload for the right-side panel.
     *
     * @param int $clientId
     * @param int $brandId
     * @return array|null
     */
    public function detail($clientId, $brandId)
    {
        $client = $this->clients->getById((int) $clientId, (int) $brandId);
        if (!$client) {
            return null;
        }

        $public = $this->auth->publicClient($client);
        $logs = $this->requests->listForClient((int) $clientId, 100);
        $probe = $this->auth->testConnection((int) $clientId);

        return array(
            'client' => $public,
            'logs' => $logs,
            'connection_test' => $probe,
            'api_base_url' => rtrim(site_url('api/v1/customer-support'), '/'),
            'permissions' => $this->permissionRows($public)
        );
    }

    /**
     * @param array $client
     * @return array
     */
    protected function permissionRows(array $client)
    {
        $labels = IntegrationSourceRegistry::approvedUiScopes();
        $scopes = isset($client['scopes']) && is_array($client['scopes']) ? $client['scopes'] : array();
        $rows = array();
        foreach ($labels as $key => $label) {
            $rows[] = array(
                'key' => $key,
                'label' => $label,
                'enabled' => in_array($key, $scopes, true)
            );
        }

        return $rows;
    }
}
