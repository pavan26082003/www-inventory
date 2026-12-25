<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Models\Sales\Connectors\IntegrationRegistry;

class SalesIntegrationsApiController extends SalesBaseController
{
    public function status()
    {
        try {
            $context = $this->getSalesContext();
            $items = IntegrationRegistry::status($context);
            return $this->salesJsonSuccess(array(
                'items' => $items,
                'note' => 'Optional connectors. Failures are retryable and do not block CRM saves.',
            ));
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }
}
