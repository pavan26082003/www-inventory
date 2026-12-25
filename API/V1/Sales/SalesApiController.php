<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesCatalogService;
use App\Models\Sales\Connectors\IntegrationRegistry;

class SalesApiController extends SalesBaseController
{
    public function health()
    {
        return $this->salesJsonSuccess(array(
            'module' => 'sales',
            'status' => 'ok',
            'crm_required' => false,
            'time' => date('c'),
        ));
    }

    public function bootstrap()
    {
        try {
            $context = $this->getSalesContext();
            $catalog = new SalesCatalogService();
            $data = $catalog->bootstrap($context);
            $data['integrations'] = IntegrationRegistry::status($context);
            $data['flow'] = \App\Models\Sales\SalesWorkflowConfig::flowLabels();
            return $this->salesJsonSuccess($data, 'Sales bootstrap loaded.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    /**
     * Local entry decision after Factor has already been asked by getSalesContext.
     * This is the Sales API the page shell calls. It does not call itself.
     */
    public function access()
    {
        try {
            return $this->salesJsonSuccess($this->getSalesContext(), 'Sales access loaded.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
