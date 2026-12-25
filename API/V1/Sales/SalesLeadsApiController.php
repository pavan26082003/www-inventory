<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesLeadService;

class SalesLeadsApiController extends SalesBaseController
{
    public function index()
    {
        try {
            $context = $this->getSalesContext();
            $filters = $this->salesFilters();
            $origin = strtolower(trim((string) ($filters['origin_module'] ?? $filters['origin'] ?? '')));
            if ($origin === 'crm') {
                $seed = new \App\Services\Sales\SalesCrmSampleService();
                $seed->seedLeadsIfEmpty($context);
                $seed->seedAccountsIfEmpty($context);
            }
            return $this->salesJsonSuccess((new SalesLeadService())->list($context, $filters));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function create()
    {
        try {
            return $this->salesJsonSuccess((new SalesLeadService())->create($this->getSalesContext(), $this->salesPayload()), 'Inquiry created.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            $svc = new SalesLeadService();
            $row = $svc->findByRef($this->getSalesContext(), $id);
            if (!$row) {
                throw new \InvalidArgumentException('Inquiry not found.');
            }
            return $this->salesJsonSuccess($svc->toInquiry($row));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    protected function leadId($id): int
    {
        $row = (new SalesLeadService())->findByRef($this->getSalesContext(), $id);
        if (!$row) {
            throw new \InvalidArgumentException('Inquiry not found.');
        }
        return (int) $row['id'];
    }

    public function updateStatus($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesLeadService())->qualify($this->getSalesContext(), $this->leadId($id), $this->salesPayload()),
                'Inquiry updated.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function allocate($id = 0)
    {
        try {
            $payload = $this->salesPayload();
            $to = (int) ($payload['owner_user_id'] ?? $payload['to_user_id'] ?? $payload['owner'] ?? 0);
            if ($to <= 0) {
                return $this->salesJsonError('Assignee user id is required.', 422);
            }
            return $this->salesJsonSuccess(
                (new SalesLeadService())->assign($this->getSalesContext(), $this->leadId($id), $to, (string) ($payload['reason'] ?? '')),
                'Inquiry assigned.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function qualify($id = 0)
    {
        return $this->updateStatus($id);
    }

    public function convert($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesLeadService())->convertToOpportunity($this->getSalesContext(), $this->leadId($id)),
                'Inquiry converted to opportunity.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function handover($id = 0)
    {
        return $this->allocate($id);
    }

    public function sendToSales($id = 0)
    {
        try {
            $payload = $this->salesPayload();
            $key = (string) ($this->request->getHeaderLine('Idempotency-Key') ?: ($payload['idempotency_key'] ?? ''));
            if ($key !== '') {
                $payload['idempotency_key'] = $key;
            }
            return $this->salesJsonSuccess(
                (new SalesLeadService())->sendToSales($this->getSalesContext(), $this->leadId($id), $payload),
                'Lead sent to Sales.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function temperature($id = 0)
    {
        return $this->updateStatus($id);
    }
}
