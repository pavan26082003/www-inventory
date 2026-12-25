<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesCustomerService;

class SalesAccountsApiController extends SalesBaseController
{
    public function index()
    {
        try {
            $context = $this->getSalesContext();
            $filters = $this->salesFilters();
            $origin = strtolower(trim((string) ($filters['origin_module'] ?? $filters['origin'] ?? '')));
            if ($origin === 'crm') {
                (new \App\Services\Sales\SalesCrmSampleService())->seedAccountsIfEmpty($context);
            }
            return $this->salesJsonSuccess((new SalesCustomerService())->list($context, $filters));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function create()
    {
        try {
            return $this->salesJsonSuccess((new SalesCustomerService())->create($this->getSalesContext(), $this->salesPayload()), 'Customer created.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            $svc = new SalesCustomerService();
            $context = $this->getSalesContext();
            $row = $svc->findByRef($context, $id);
            if (!$row) {
                throw new \InvalidArgumentException('Customer not found.');
            }
            return $this->salesJsonSuccess($svc->toDto($row));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function view360($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesCustomerService())->view360($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
