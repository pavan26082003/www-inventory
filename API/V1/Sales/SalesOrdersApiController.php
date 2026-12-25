<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesOrderService;
use App\Services\Sales\SalesFulfilmentService;

class SalesOrdersApiController extends SalesBaseController
{
    public function index()
    {
        try {
            return $this->salesJsonSuccess((new SalesOrderService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function create()
    {
        try {
            return $this->salesJsonSuccess((new SalesOrderService())->create($this->getSalesContext(), $this->salesPayload()), 'Sales order created.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            $svc = new SalesOrderService();
            $row = $svc->findByRef($this->getSalesContext(), $id);
            if (!$row) {
                throw new \InvalidArgumentException('Sales order not found.');
            }
            return $this->salesJsonSuccess($svc->toDto($row));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    protected function orderId($id): int
    {
        $row = (new SalesOrderService())->findByRef($this->getSalesContext(), $id);
        if (!$row) {
            throw new \InvalidArgumentException('Sales order not found.');
        }
        return (int) $row['id'];
    }

    public function confirm($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesOrderService())->confirm($this->getSalesContext(), $this->orderId($id), $this->salesPayload()),
                'Order confirmed.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function handover($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesFulfilmentService())->handover($this->getSalesContext(), $this->orderId($id), $this->salesPayload()),
                'Fulfilment handover recorded.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function requestFulfillment($id = 0)
    {
        return $this->handover($id);
    }

    public function stockRequest($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesOrderService())->requestStock($this->getSalesContext(), $this->orderId($id)),
                'Stock request sent to Inventory.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function pack($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesFulfilmentService())->pack($this->getSalesContext(), $id, $this->salesPayload()), 'Packed.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function dispatch($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesFulfilmentService())->dispatch($this->getSalesContext(), $id, $this->salesPayload()), 'Dispatched.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function inTransit($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesFulfilmentService())->inTransit($this->getSalesContext(), $id, $this->salesPayload()), 'In transit.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function deliver($id = 0)
    {
        try {
            $file = $this->request->getFile('pod_file');
            return $this->salesJsonSuccess(
                (new SalesFulfilmentService())->deliver($this->getSalesContext(), $id, $this->salesPayload(), $file),
                'Delivered.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function requestInvoice($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesOrderService())->createInvoice($this->getSalesContext(), $this->orderId($id), $this->salesPayload()),
                'Invoice generated and emailed.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
