<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesProformaService;

class SalesProformasApiController extends SalesBaseController
{
    public function index()
    {
        try {
            return $this->salesJsonSuccess((new SalesProformaService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesProformaService())->get($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function create()
    {
        try {
            $payload = $this->salesPayload();
            $quote = $payload['quote'] ?? ($payload['quote_id'] ?? '');
            return $this->salesJsonSuccess(
                (new SalesProformaService())->createFromQuote($this->getSalesContext(), $quote),
                'Proforma invoice created from the accepted quotation.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function save($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesProformaService())->save($this->getSalesContext(), $id, $this->salesPayload()),
                'Proforma saved.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function send($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesProformaService())->send($this->getSalesContext(), $id, $this->salesPayload()),
                'Proforma emailed to the customer.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveFields($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesProformaService())->saveFields($this->getSalesContext(), $id, $this->salesPayload()),
                'Proforma fields saved.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
