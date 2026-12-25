<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesEmailService;

class SalesEmailApiController extends SalesBaseController
{
    public function compose()
    {
        try {
            $payload = array_merge($this->salesFilters(), $this->salesPayload());
            $payload['opp'] = $payload['opp'] ?? ($this->request->getGet('opp') ?: ($this->request->getGet('opportunity') ?: ''));
            $payload['inquiry'] = $payload['inquiry'] ?? ($this->request->getGet('inquiry') ?: '');
            $payload['quote'] = $payload['quote'] ?? ($this->request->getGet('quote') ?: '');
            $payload['proforma'] = $payload['proforma'] ?? ($this->request->getGet('proforma') ?: '');
            $payload['kind'] = $payload['kind'] ?? ($this->request->getGet('kind') ?: 'quotation');
            $payload['to'] = $payload['to'] ?? ($this->request->getGet('to') ?: '');
            $payload['template_id'] = $payload['template_id'] ?? ($this->request->getGet('template_id') ?: 0);
            return $this->salesJsonSuccess((new SalesEmailService())->compose($this->getSalesContext(), $payload));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function send()
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesEmailService())->send($this->getSalesContext(), $this->salesPayload()),
                'Email sent to the customer.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
