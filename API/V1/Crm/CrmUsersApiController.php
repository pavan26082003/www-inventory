<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmCustomerAssignmentService;
use App\Services\Crm\CrmSalesPerformanceService;

class CrmUsersApiController extends CrmBaseController
{
    public function index()
    {
        try {
            return $this->crmJsonSuccess((new CrmSalesPerformanceService())->users($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            $userId = (int) $id;
            $perf = new CrmSalesPerformanceService();
            $asg = new CrmCustomerAssignmentService();
            $data = $perf->forUser($this->getSalesContext(), $userId);
            $data['related'] = $perf->relatedWork($this->getSalesContext(), $userId);
            $data['customers'] = $asg->listForUser($this->getSalesContext(), $userId);
            $data['assignment_history'] = $asg->historyForUser($this->getSalesContext(), $userId);
            $follow = (new \App\Services\Crm\CrmFollowUpWorkflowService())->buckets(
                $this->getSalesContext(),
                array('user_id' => $userId)
            );
            $data['followups'] = $follow;
            return $this->crmJsonSuccess($data);
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function assignCustomer($id = 0)
    {
        try {
            $payload = $this->crmPayload();
            $accountId = (int) ($payload['account_id'] ?? ($payload['customer_id'] ?? 0));
            $salesperson = (int) $id ?: (int) ($payload['salesperson_user_id'] ?? 0);
            $notes = trim((string) ($payload['notes'] ?? ($payload['assignment_notes'] ?? '')));
            $row = (new CrmCustomerAssignmentService())->assign($this->getSalesContext(), $accountId, $salesperson, $notes);
            return $this->crmJsonSuccess($row, 'Customer assigned.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function saveTargets($id = 0)
    {
        try {
            $data = (new CrmSalesPerformanceService())->saveTargets($this->getSalesContext(), (int) $id, $this->crmPayload());
            return $this->crmJsonSuccess($data, 'Daily targets saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function workspace()
    {
        try {
            return $this->crmJsonSuccess((new CrmSalesPerformanceService())->dashboard($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
