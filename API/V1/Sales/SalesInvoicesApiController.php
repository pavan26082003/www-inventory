<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesCollectionService;

class SalesInvoicesApiController extends SalesBaseController
{
    public function index()
    {
        try {
            $account = trim((string) ($this->request->getGet('account') ?: ''));
            if ($account !== '') {
                return $this->salesJsonSuccess((new SalesCollectionService())->documentsForAccount($this->getSalesContext(), rawurldecode($account)));
            }
            return $this->salesJsonSuccess((new SalesCollectionService())->listInvoices($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function recordPayment()
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesCollectionService())->recordPayment($this->getSalesContext(), $this->salesPayload()),
                'Payment recorded.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveFields($ref = '')
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesCollectionService())->saveFields($this->getSalesContext(), rawurldecode((string) $ref), $this->salesPayload()),
                'Invoice fields saved.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function show($ref = '')
    {
        try {
            return $this->salesJsonSuccess((new SalesCollectionService())->document($this->getSalesContext(), rawurldecode((string) $ref)));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function payments()
    {
        try {
            return $this->salesJsonSuccess((new SalesCollectionService())->listPayments($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function remindOverdue()
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesCollectionService())->remindOverdue($this->getSalesContext(), $this->salesPayload()),
                'Overdue payment reminders sent.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
