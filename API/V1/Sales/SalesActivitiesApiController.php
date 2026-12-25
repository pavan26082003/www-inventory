<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesActivityService;

class SalesActivitiesApiController extends SalesBaseController
{
    public function index()
    {
        try {
            return $this->salesJsonSuccess((new SalesActivityService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function create()
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesActivityService())->create($this->getSalesContext(), $this->salesPayload()),
                'Activity saved.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesActivityService())->get($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function complete($id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesActivityService())->complete($this->getSalesContext(), (int) $id, $this->salesPayload()),
                'Activity completed.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function notes()
    {
        try {
            return $this->salesJsonSuccess((new SalesActivityService())->listNotes($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function createNote()
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesActivityService())->createNote($this->getSalesContext(), $this->salesPayload()),
                'Note added.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
