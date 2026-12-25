<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesQuotationService;

class SalesQuotationsApiController extends SalesBaseController
{
    public function index()
    {
        try {
            return $this->salesJsonSuccess((new SalesQuotationService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesQuotationService())->get($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function create()
    {
        try {
            return $this->salesJsonSuccess((new SalesQuotationService())->create($this->getSalesContext(), $this->salesPayload()), 'Quotation created.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function send($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesQuotationService())->send($this->getSalesContext(), $id, $this->salesPayload()),
                'Quotation emailed to the customer.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function submit($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesQuotationService())->submit($this->getSalesContext(), $id), 'Quotation submitted.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function commercial($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesQuotationService())->updateCommercial($this->getSalesContext(), $id, $this->salesPayload()),
                'Quotation products and price saved.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function discountRequest($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesQuotationService())->requestDiscountApproval($this->getSalesContext(), $id),
                'Discount request sent to the manager.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function revise($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesQuotationService())->revise($this->getSalesContext(), $id, $this->salesPayload()), 'Quotation revised.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function accept($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesQuotationService())->accept($this->getSalesContext(), $id, $this->salesPayload()), 'Quotation accepted.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function reject($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesQuotationService())->reject($this->getSalesContext(), $id, $this->salesPayload()),
                'Quotation rejected.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
