<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Models\Sales\SalesWorkflowService;

class SalesWorkflowApiController extends SalesBaseController
{
    protected function service(): SalesWorkflowService
    {
        return new SalesWorkflowService();
    }

    public function overview()
    {
        try {
            return $this->salesJsonSuccess($this->service()->overview($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function timeline($entityType = '', $entityId = 0)
    {
        try {
            return $this->salesJsonSuccess(
                $this->service()->getTimeline((string) $entityType, (int) $entityId)
            );
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }
}
