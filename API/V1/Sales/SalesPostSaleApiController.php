<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesPostSaleService;

class SalesPostSaleApiController extends SalesBaseController
{
    public function desk()
    {
        try {
            return $this->salesJsonSuccess((new SalesPostSaleService())->desk($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveSettings()
    {
        try {
            return $this->salesJsonSuccess((new SalesPostSaleService())->saveSettings($this->getSalesContext(), $this->salesPayload()), 'After-sales settings saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function resend($orderNo = '')
    {
        try {
            $payload = $this->salesPayload();
            return $this->salesJsonSuccess((new SalesPostSaleService())->resend($this->getSalesContext(), (string) $orderNo, (string) ($payload['reason'] ?? '')));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function ingest()
    {
        try {
            return $this->salesJsonSuccess((new SalesPostSaleService())->ingestReply($this->getSalesContext(), $this->salesPayload()), 'Reply added to the thank-you conversation.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function reply($ref = '')
    {
        try {
            $payload = $this->salesPayload();
            return $this->salesJsonSuccess((new SalesPostSaleService())->replyToQuery($this->getSalesContext(), (string) $ref, (string) ($payload['body'] ?? '')));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function note($ref = '')
    {
        try {
            $payload = $this->salesPayload();
            return $this->salesJsonSuccess((new SalesPostSaleService())->noteQuery($this->getSalesContext(), (string) $ref, (string) ($payload['note'] ?? '')));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function assign($ref = '')
    {
        try {
            $payload = $this->salesPayload();
            return $this->salesJsonSuccess((new SalesPostSaleService())->assignQuery($this->getSalesContext(), (string) $ref, (int) ($payload['assigned_user_id'] ?? 0)));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function resolve($ref = '')
    {
        try {
            $payload = $this->salesPayload();
            return $this->salesJsonSuccess((new SalesPostSaleService())->resolveTicket($this->getSalesContext(), (string) $ref, (string) ($payload['resolution'] ?? '')));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
