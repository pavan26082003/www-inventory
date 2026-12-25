<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesActivityService;

class SalesFollowUpsApiController extends SalesBaseController
{
    public function index()
    {
        try {
            $filters = $this->salesFilters();
            $filters['type'] = $filters['type'] !== '' ? $filters['type'] : 'follow_up';
            return $this->salesJsonSuccess((new SalesActivityService())->list($this->getSalesContext(), $filters));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function create()
    {
        try {
            $payload = $this->salesPayload();
            if (empty($payload['type'])) {
                $payload['type'] = 'follow_up';
            }
            return $this->salesJsonSuccess(
                (new SalesActivityService())->create($this->getSalesContext(), $payload),
                'Follow-up scheduled.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function complete($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesActivityService())->complete($this->getSalesContext(), (int) $id, $this->salesPayload()),
                'Follow-up marked done.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
