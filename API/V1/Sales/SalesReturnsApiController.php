<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesReturnService;

class SalesReturnsApiController extends SalesBaseController
{
    public function index()
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function source()
    {
        try {
            $filters = array_merge($this->salesFilters(), array(
                'quote' => (string) ($this->request->getGet('quote') ?: $this->request->getGet('quote_id') ?: ''),
                'order' => (string) ($this->request->getGet('order') ?: $this->request->getGet('order_id') ?: ''),
            ));
            return $this->salesJsonSuccess((new SalesReturnService())->source($this->getSalesContext(), $filters));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function create()
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->create($this->getSalesContext(), $this->salesPayload()), 'Return request created.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->get($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function approve($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->approve($this->getSalesContext(), $id, $this->salesPayload()), 'Return approved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function reject($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->reject($this->getSalesContext(), $id, $this->salesPayload()), 'Return rejected.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function send($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->sendToCustomer($this->getSalesContext(), $id, $this->salesPayload()), 'Return sent to customer.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function customerDecision($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->customerDecision($this->getSalesContext(), $id, $this->salesPayload()), 'Customer decision recorded.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function creditNote($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->issueCreditNote($this->getSalesContext(), $id, $this->salesPayload()), 'Credit note issued.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function verifyCreditNote($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->verifyCreditNote($this->getSalesContext(), $id, $this->salesPayload()), 'Credit note verified.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function receive($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->receiveGoods($this->getSalesContext(), $id, $this->salesPayload()), 'Returned goods received.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function inspect($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->inspect($this->getSalesContext(), $id, $this->salesPayload()), 'Inspection recorded.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function dispatchReplacement($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->dispatchReplacement($this->getSalesContext(), $id, $this->salesPayload()), 'Replacement dispatched.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function receiveReplacement($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->receiveReplacement($this->getSalesContext(), $id, $this->salesPayload()), 'Replacement received.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function close($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesReturnService())->close($this->getSalesContext(), $id, $this->salesPayload()), 'Return closed.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
