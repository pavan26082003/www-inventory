<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesOpportunityService;

class SalesOpportunitiesApiController extends SalesBaseController
{
    public function index()
    {
        try {
            return $this->salesJsonSuccess((new SalesOpportunityService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function create()
    {
        try {
            return $this->salesJsonSuccess((new SalesOpportunityService())->create($this->getSalesContext(), $this->salesPayload()), 'Opportunity created.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            $svc = new SalesOpportunityService();
            $context = $this->getSalesContext();
            $row = $svc->findByRef($context, $id);
            if (!$row) {
                throw new \InvalidArgumentException('Opportunity not found.');
            }
            return $this->salesJsonSuccess($svc->toDto($row));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function activities($id = 0)
    {
        try {
            $svc = new SalesOpportunityService();
            $context = $this->getSalesContext();
            $row = $svc->findByRef($context, $id);
            if (!$row) {
                throw new \InvalidArgumentException('Opportunity not found.');
            }
            $filters = $this->salesFilters();
            $filters['related_type'] = 'deal';
            $filters['related_id'] = (int) $row['id'];
            return $this->salesJsonSuccess((new \App\Services\Sales\SalesActivityService())->list($context, $filters));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    protected function dealId($id): int
    {
        $svc = new SalesOpportunityService();
        $row = $svc->findByRef($this->getSalesContext(), $id);
        if (!$row) {
            throw new \InvalidArgumentException('Opportunity not found.');
        }
        return (int) $row['id'];
    }

    public function updateStage($id = 0)
    {
        try {
            $payload = $this->salesPayload();
            $stage = (string) ($payload['stage'] ?? '');
            if ($stage === '') {
                return $this->salesJsonError('Stage is required.', 422);
            }
            return $this->salesJsonSuccess(
                (new SalesOpportunityService())->changeStage($this->getSalesContext(), $this->dealId($id), $stage),
                'Opportunity stage updated.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveRequirement($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesOpportunityService())->saveRequirement($this->getSalesContext(), $this->dealId($id), $this->salesPayload()),
                'Requirement saved.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function win($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesOpportunityService())->win($this->getSalesContext(), $this->dealId($id), $this->salesPayload()),
                'Opportunity won.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function lose($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesOpportunityService())->lose($this->getSalesContext(), $this->dealId($id), $this->salesPayload()),
                'Opportunity lost.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
