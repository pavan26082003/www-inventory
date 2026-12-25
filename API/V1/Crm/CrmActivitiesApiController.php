<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Models\Crm\CrmActivityModel;
use App\Services\Crm\CrmFollowUpWorkflowService;
use App\Services\Sales\SalesActivityService;

class CrmActivitiesApiController extends CrmBaseController
{
    public function index()
    {
        try {
            $filters = $this->crmFilters();
            if (!empty($filters['bucket']) || !empty($filters['followups'])) {
                $buckets = (new CrmFollowUpWorkflowService())->buckets($this->getSalesContext(), $filters);
                return $this->crmJsonSuccess($buckets);
            }
            $svc = new SalesActivityService();
            try {
                $list = $svc->list($this->getSalesContext(), $filters);
                return $this->crmJsonSuccess($list);
            } catch (\Throwable $e) {
                $items = (new CrmActivityModel())->listActivities($this->getSalesContext(), $filters);
                return $this->crmJsonSuccess(array('items' => $items, 'total' => count($items)));
            }
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function create()
    {
        try {
            $payload = $this->crmPayload();
            if (empty($payload['related_entity_type']) && !empty($payload['related'])) {
                $rel = (string) $payload['related'];
                if (strpos($rel, 'COPP') === 0) {
                    $payload['related_entity_type'] = 'crm_opportunity';
                } elseif (strpos($rel, 'L-') === 0 || strpos($rel, 'INQ') === 0) {
                    $payload['related_entity_type'] = 'lead';
                } elseif (strpos($rel, 'ACC') === 0) {
                    $payload['related_entity_type'] = 'account';
                }
            }
            $dto = (new CrmFollowUpWorkflowService())->create($this->getSalesContext(), $payload);
            return $this->crmJsonSuccess($dto, 'Activity logged.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function complete($id = 0)
    {
        try {
            $dto = (new CrmFollowUpWorkflowService())->complete($this->getSalesContext(), (int) $id, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Follow-up completed.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function reschedule($id = 0)
    {
        try {
            $dto = (new CrmFollowUpWorkflowService())->reschedule($this->getSalesContext(), (int) $id, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Follow-up rescheduled.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function followups()
    {
        try {
            $buckets = (new CrmFollowUpWorkflowService())->buckets($this->getSalesContext(), $this->crmFilters());
            return $this->crmJsonSuccess($buckets);
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
