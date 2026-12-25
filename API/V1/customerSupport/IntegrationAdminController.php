<?php

namespace Api\V1\customerSupport;

use App\Models\CustomerSupport\IntegrationProductMappingModel;
use App\Models\CustomerSupport\ProductModel;
use App\Services\CustomerSupport\BrandContext;
use App\Services\CustomerSupport\IntegrationAuditService;
use App\Services\CustomerSupport\IntegrationAuthService;
use App\Services\CustomerSupport\IntegrationProductResolver;
use App\Services\CustomerSupport\IntegrationSourceRegistry;
use Config\CustomerSupportIntegrationModules;

/**
 * Internal integration credential administration.
 * PHP 7.4.33 compatible.
 */
class IntegrationAdminController extends CustomerSupportBaseController
{
    public function index()
    {
        if (!$this->canCustomerSupport('integration.view') && !$this->canCustomerSupport('integration.manage')) {
            return $this->customerSupportAccessDeniedResponse(
                'INTEGRATION_ACCESS_DENIED',
                'You do not have permission to view Customer Support integrations.'
            );
        }

        $this->requireCustomerSupportBrandId();

        $payload = $this->pagePayload();

        return $this->customerSupportUiResponse(array(
            'page' => 'integrations',
            'pageTitle' => 'Integrations',
            'integrationClients' => $payload['clients'],
            'integrationModules' => $payload['modules'],
            'integrationScopes' => $payload['scopes'],
            'integrationScopeLabels' => $payload['scope_labels'],
            'integrationTypes' => $payload['integration_types'],
            'integrationApiBase' => $payload['api_base_url'],
            'integrationAudit' => $payload['audit'],
            'integrationProducts' => $payload['products'],
            'integrationMappings' => $payload['mappings'],
            'integrationModuleSummary' => $payload['module_summary'],
            'canManageIntegrations' => $payload['can_manage'],
            'issuedSecret' => session()->getFlashdata('cs_integration_secret'),
            'issuedClientKey' => session()->getFlashdata('cs_integration_client_key'),
            'customer_support_success' => session()->getFlashdata('customer_support_success'),
            'customer_support_error' => session()->getFlashdata('customer_support_error'),
            'authorization' => $this->getCustomerSupportAuthorizationContext()
        ));
    }

    /**
     * @return array
     */
    public function pagePayload()
    {
        $brandId = $this->requireCustomerSupportBrandId();
        $dashboard = new \App\Services\CustomerSupport\IntegrationDashboardService();
        $includeAudit = $this->canCustomerSupport('api.integration.audit')
            || $this->canCustomerSupport('integration.view')
            || $this->canCustomerSupport('integration.manage');
        $data = $dashboard->pageData(
            $brandId,
            $includeAudit
        );
        $clients = isset($data['clients']) ? $data['clients'] : array();
        $modules = isset($data['modules']) ? $data['modules'] : CustomerSupportIntegrationModules::catalog();

        return array(
            'clients' => $clients,
            'summary' => isset($data['summary']) ? $data['summary'] : array(),
            'activity' => isset($data['activity']) ? $data['activity'] : array(),
            'requests_by_product' => isset($data['requests_by_product']) ? $data['requests_by_product'] : array(),
            'company_name' => isset($data['company_name']) ? $data['company_name'] : '',
            'modules' => $modules,
            'scopes' => isset($data['scopes']) ? $data['scopes'] : array_keys(IntegrationSourceRegistry::approvedUiScopes()),
            'scope_labels' => isset($data['scope_labels']) ? $data['scope_labels'] : IntegrationSourceRegistry::approvedUiScopes(),
            'restricted_scopes' => isset($data['restricted_scopes']) ? $data['restricted_scopes'] : IntegrationSourceRegistry::restrictedScopes(),
            'integration_types' => isset($data['integration_types']) ? $data['integration_types'] : IntegrationSourceRegistry::integrationTypes(),
            'api_base_url' => isset($data['api_base_url']) ? $data['api_base_url'] : rtrim(site_url('api/v1/customer-support'), '/'),
            'audit' => isset($data['audit']) ? $data['audit'] : array(),
            'products' => \Api\V1\customerSupport\IntegrationAdminApiController::activeProducts($brandId),
            'mappings' => \Api\V1\customerSupport\IntegrationAdminApiController::mappingsForBrand($brandId),
            'module_summary' => $this->moduleMappingSummary($modules, $clients, $brandId),
            'can_manage' => $this->canCustomerSupport('integration.manage'),
            'workspace_brand_id' => $brandId,
            'module_mapping_url' => site_url('customer-support/integrations/module-mapping'),
            'recent_requests_url' => site_url('customer-support/integrations/recent-requests'),
            'legacy_url' => site_url('customer-support/integrations/module-mapping')
        );
    }


    /**
     * Credential status is separate from product mapping.
     *
     * @param array $modules
     * @param array $clients
     * @param int $brandId
     * @return array
     */
    protected function moduleMappingSummary(array $modules, array $clients, $brandId)
    {
        $rows = array();
        foreach ($modules as $code => $meta) {
            $credential = 'Not configured';
            foreach ($clients as $client) {
                if (!isset($client['module_code']) || $client['module_code'] !== $code) {
                    continue;
                }
                if (isset($client['status']) && $client['status'] === 'active') {
                    $credential = 'Active';
                    break;
                }
                $credential = 'Disabled';
            }
            $mapping = \Api\V1\customerSupport\IntegrationAdminApiController::activeMapping((int) $brandId, $code);
            $productLabel = 'Not configured';
            if ($mapping) {
                $product = \Api\V1\customerSupport\IntegrationAdminApiController::productForBrand(
                    isset($mapping['product_id']) ? (int) $mapping['product_id'] : 0,
                    (int) $brandId
                );
                $productLabel = $product && !empty($product['product_name'])
                    ? (string) $product['product_name']
                    : 'Not configured';
            }
            $rows[] = array(
                'module_code' => $code,
                'module_name' => isset($meta['name']) ? $meta['name'] : $code,
                'credential' => $credential,
                'mapping' => $productLabel
            );
        }

        return $rows;
    }

    protected function setStatus($id, $status)
    {
        if (!$this->canCustomerSupport('integration.manage') || strtolower((string) $this->request->getMethod()) !== 'post') {
            return redirect()->to(site_url('customer-support/integrations'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();
        (new IntegrationAuthService())->setStatus((int) $id, $status);

        return redirect()->to(site_url('customer-support/integrations'))
            ->with('customer_support_success', 'Integration client updated.');
    }
}
