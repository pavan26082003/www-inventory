<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmLeadConfigService;
use App\Services\Crm\CrmLeadDuplicateService;
use App\Services\Crm\CrmLeadFilterService;
use App\Services\Crm\CrmLeadScoringService;
use App\Services\Crm\CrmPipelineService;
use App\Services\Crm\CrmRequirementService;
use App\Services\Sales\SalesAccessService;

/**
 * Universal CRM lead-management settings + filter APIs.
 */
class CrmLeadManagementApiController extends CrmBaseController
{
    public function catalog()
    {
        try {
            $this->assertCrm();
            return $this->crmJsonSuccess((new CrmLeadConfigService())->catalog($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function index($resource = '')
    {
        try {
            $this->assertCrm();
            $resource = $this->normalizeResource($resource);
            return $this->crmJsonSuccess((new CrmLeadConfigService())->listResource($this->getSalesContext(), $resource));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function create($resource = '')
    {
        try {
            $this->assertCrmManage();
            $resource = $this->normalizeResource($resource);
            $row = (new CrmLeadConfigService())->saveResource($this->getSalesContext(), $resource, $this->crmPayload(), 0);
            return $this->crmJsonSuccess($row, 'Saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function update($resource = '', $id = 0)
    {
        try {
            $this->assertCrmManage();
            $resource = $this->normalizeResource($resource);
            $row = (new CrmLeadConfigService())->saveResource($this->getSalesContext(), $resource, $this->crmPayload(), (int) $id);
            return $this->crmJsonSuccess($row, 'Updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function disable($resource = '', $id = 0)
    {
        try {
            $this->assertCrmManage();
            $resource = $this->normalizeResource($resource);
            $row = (new CrmLeadConfigService())->disableResource($this->getSalesContext(), $resource, (int) $id);
            return $this->crmJsonSuccess($row, 'Disabled.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function filterLeads()
    {
        try {
            $this->assertCrm();
            $payload = $this->crmPayload();
            $group = isset($payload['filters']) && is_array($payload['filters']) ? $payload['filters'] : $payload;
            if (!isset($group['op']) && !isset($group['conditions'])) {
                $group = array('op' => 'AND', 'conditions' => array());
            }
            $options = array(
                'sort' => $payload['sort'] ?? array(),
                'page_size' => $payload['page_size'] ?? 200,
            );
            return $this->crmJsonSuccess((new CrmLeadFilterService())->filterLeads($this->getSalesContext(), $group, $options));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function checkDuplicates()
    {
        try {
            $this->assertCrm();
            return $this->crmJsonSuccess((new CrmLeadDuplicateService())->check($this->getSalesContext(), $this->crmPayload()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function scoreLead($id = 0)
    {
        try {
            $this->assertCrm();
            $leadId = $this->resolveLeadId($id);
            $result = (new CrmLeadScoringService())->recalculate($this->getSalesContext(), $leadId);
            return $this->crmJsonSuccess($result, 'Score updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function scoreHistory($id = 0)
    {
        try {
            $this->assertCrm();
            $leadId = $this->resolveLeadId($id);
            return $this->crmJsonSuccess(array(
                'items' => (new CrmLeadScoringService())->history($this->getSalesContext(), $leadId),
            ));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function pipelines()
    {
        try {
            $this->assertCrm();
            $svc = new CrmPipelineService();
            $ctx = $this->getSalesContext();
            return $this->crmJsonSuccess(array(
                'stages' => $svc->stagesFor($ctx),
                'open_stages' => $svc->openStagesFor($ctx),
                'items' => (new CrmLeadConfigService())->listResource($ctx, 'pipelines')['items'] ?? array(),
            ));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function requirements()
    {
        try {
            $this->assertCrm();
            $q = $this->request->getGet();
            if (!is_array($q)) {
                $q = array();
            }
            if (!empty($q['lead_id'])) {
                $q['lead_id'] = $this->resolveLeadId($q['lead_id']);
            }
            return $this->crmJsonSuccess((new CrmRequirementService())->listFor($this->getSalesContext(), $q));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function saveRequirement($id = 0)
    {
        try {
            $this->assertCrm();
            $payload = $this->crmPayload();
            if (!empty($payload['lead_id'])) {
                $payload['lead_id'] = $this->resolveLeadId($payload['lead_id']);
            }
            $row = (new CrmRequirementService())->save($this->getSalesContext(), $payload, (int) $id);
            return $this->crmJsonSuccess($row, 'Requirement saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    protected function resolveLeadId($id): int
    {
        $row = (new \App\Services\Sales\SalesLeadService())->findByRef($this->getSalesContext(), $id);
        return $row ? (int) $row['id'] : (int) $id;
    }

    protected function normalizeResource($resource): string
    {
        $resource = strtolower(trim((string) $resource));
        $aliases = array(
            'fields' => 'lead-fields',
            'parameters' => 'lead-parameters',
            'statuses' => 'lead-statuses',
            'sources' => 'lead-sources',
            'views' => 'saved-views',
            'filters' => 'saved-filters',
        );
        if (isset($aliases[$resource])) {
            return $aliases[$resource];
        }
        return $resource;
    }

    protected function assertCrm(): void
    {
        (new SalesAccessService())->assertModule($this->getSalesContext(), 'crm');
    }

    protected function assertCrmManage(): void
    {
        $ctx = $this->getSalesContext();
        $access = new SalesAccessService();
        $access->assertModule($ctx, 'crm');
        try {
            $access->assertCan($ctx, 'settings.update');
        } catch (\Throwable $e) {
            try {
                $access->assertCan($ctx, 'leads.update');
            } catch (\Throwable $e2) {
                throw $e;
            }
        }
    }
}
