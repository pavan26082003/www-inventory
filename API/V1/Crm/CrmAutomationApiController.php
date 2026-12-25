<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmAssignmentService;
use App\Services\Crm\CrmAutomationEngine;
use App\Services\Crm\CrmSlaService;

class CrmAutomationApiController extends CrmBaseController
{
    public function assignmentIndex()
    {
        try {
            return $this->crmJsonSuccess((new CrmAssignmentService())->listRules($this->getSalesContext(), $this->crmFilters()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function assignmentCreate()
    {
        try {
            return $this->crmJsonSuccess((new CrmAssignmentService())->save($this->getSalesContext(), $this->crmPayload()), 'Assignment rule saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function assignmentShow($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmAssignmentService())->get($this->getSalesContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function assignmentUpdate($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmAssignmentService())->save($this->getSalesContext(), $this->crmPayload(), (int) $id), 'Updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function assignmentEnable($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmAssignmentService())->setEnabled($this->getSalesContext(), (int) $id, true));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function assignmentDisable($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmAssignmentService())->setEnabled($this->getSalesContext(), (int) $id, false));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function assignmentTest($id = 0)
    {
        try {
            $p = $this->crmPayload();
            return $this->crmJsonSuccess((new CrmAssignmentService())->test($this->getSalesContext(), (int) $id, $p['record'] ?? $p));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function assignmentClone($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmAssignmentService())->cloneRule($this->getSalesContext(), (int) $id), 'Cloned.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function automationIndex()
    {
        try {
            return $this->crmJsonSuccess((new CrmAutomationEngine())->listRules($this->getSalesContext(), $this->crmFilters()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function automationCreate()
    {
        try {
            return $this->crmJsonSuccess((new CrmAutomationEngine())->saveRule($this->getSalesContext(), $this->crmPayload()), 'Automation rule saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function automationShow($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmAutomationEngine())->getRule($this->getSalesContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function automationUpdate($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmAutomationEngine())->saveRule($this->getSalesContext(), $this->crmPayload(), (int) $id), 'Updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function automationEnable($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmAutomationEngine())->setEnabled($this->getSalesContext(), (int) $id, true));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function automationDisable($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmAutomationEngine())->setEnabled($this->getSalesContext(), (int) $id, false));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function automationTest($id = 0)
    {
        try {
            $p = $this->crmPayload();
            return $this->crmJsonSuccess((new CrmAutomationEngine())->testRule($this->getSalesContext(), (int) $id, $p['record'] ?? $p));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function automationClone($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmAutomationEngine())->cloneRule($this->getSalesContext(), (int) $id), 'Cloned.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function executions()
    {
        try {
            return $this->crmJsonSuccess((new CrmAutomationEngine())->listExecutions($this->getSalesContext(), $this->crmFilters()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function slaIndex()
    {
        try {
            return $this->crmJsonSuccess((new CrmSlaService())->listRules($this->getSalesContext(), $this->crmFilters()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function slaCreate()
    {
        try {
            return $this->crmJsonSuccess((new CrmSlaService())->save($this->getSalesContext(), $this->crmPayload()), 'SLA rule saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function slaUpdate($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmSlaService())->save($this->getSalesContext(), $this->crmPayload(), (int) $id), 'Updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function slaEnable($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmSlaService())->setEnabled($this->getSalesContext(), (int) $id, true));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function slaDisable($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmSlaService())->setEnabled($this->getSalesContext(), (int) $id, false));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
