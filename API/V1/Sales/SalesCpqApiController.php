<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;
use App\Services\Sales\SalesCpqReferenceCatalog;
use App\Services\Sales\SalesCpqService;

/**
 * CPQ formula, pricing and configuration APIs.
 * PHP 7.4 compatible.
 */
class SalesCpqApiController extends SalesBaseController
{
    public function calculate()
    {
        try {
            $service = new SalesCpqService();
            $context = $this->getSalesContext();
            $result = $service->calculate($context, $this->salesPayload());
            return $this->salesJsonSuccess($service->calculationForClient($context, $result));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function formulas()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->listFormulas($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveFormula()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->saveFormula($this->getSalesContext(), $this->salesPayload()), 'Formula saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function testFormula()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->testFormula($this->getSalesContext(), $this->salesPayload()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function rates()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->listRates($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveRate()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->saveRate($this->getSalesContext(), $this->salesPayload()), 'Rate saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function pricingRules()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->listPricingRules($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function savePricingRule()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->savePricingRule($this->getSalesContext(), $this->salesPayload()), 'Pricing rule saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function configuration($productId = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->configuration($this->getSalesContext(), $productId));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveConfiguration($productId = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesCpqService())->saveConfiguration($this->getSalesContext(), $productId, $this->salesPayload()),
                'Product configuration saved.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function parameters()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->listParameters($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveParameter()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->saveParameter($this->getSalesContext(), $this->salesPayload()), 'Parameter saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function templates()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->listTemplates($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveTemplate()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->saveTemplate($this->getSalesContext(), $this->salesPayload()), 'Template saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function families()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->listFamilies($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveFamily()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->saveFamily($this->getSalesContext(), $this->salesPayload()), 'Family saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function assignments()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->listAssignments($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function bulkAssign()
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->bulkAssign($this->getSalesContext(), $this->salesPayload()), 'Assignment checked.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveProductAssignment($productId = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesCpqService())->saveProductAssignment($this->getSalesContext(), $productId, $this->salesPayload()), 'Product assignment saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function reference($case = 'almirah')
    {
        try {
            (new SalesCpqService())->listFormulas($this->getSalesContext());
            $catalog = new SalesCpqReferenceCatalog();
            $case = strtolower(trim((string) $case));
            if ($case === 'trading') {
                $data = $catalog->trading();
            } elseif ($case === 'service') {
                $data = $catalog->service();
            } else {
                $data = $catalog->almirah();
            }
            return $this->salesJsonSuccess($data);
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
