<?php

namespace APIs\V1\finance;

use App\Services\finance\FinanceApPaymentRunService;

/**
 * Bill-wise AP payment run APIs.
 */
class ApPaymentRunApiController extends FinanceApiBaseController
{
    /** @var FinanceApPaymentRunService */
    private $svc;

    public function __construct()
    {
        parent::__construct();
        $this->svc = new FinanceApPaymentRunService();
    }

    public function openInvoices()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_ap_payment_plan');
        if ($auth !== null) {
            return $auth;
        }
        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0) {
            $companyId = 1;
        }
        $filters = array(
            'vendor_id' => (int) $this->request->getGet('vendor_id'),
            'vendor_name' => (string) $this->request->getGet('vendor_name'),
            'currency' => (string) $this->request->getGet('currency'),
            'branch_id' => (int) $this->request->getGet('branch_id'),
            'overdue_only' => $this->request->getGet('overdue_only'),
            'due_from' => (string) $this->request->getGet('due_from'),
            'due_to' => (string) $this->request->getGet('due_to'),
            'include_hold' => $this->request->getGet('include_hold'),
        );
        $rows = $this->svc->listOpenInvoices($companyId, $filters);
        return $this->jsonSuccess(array('invoices' => $rows), 'Open payables loaded.');
    }

    public function createBatch()
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_ap_payment_plan');
        if ($auth !== null) {
            return $auth;
        }
        try {
            $companyId = (int) ($body['company_id'] ?? $this->resolveFinanceCompanyId($body) ?: 1);
            $userId = (int) ($body['prepared_by'] ?? ($body['user_id'] ?? 0));
            $data = $this->svc->createBatch($companyId, $userId, $body);
            return $this->jsonSuccess($data, !empty($data['duplicate']) ? 'Payment proposal already exists.' : 'Payment proposal created (Draft). Invoices not marked Paid.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function getBatch($id)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_ap_payment_plan');
        if ($auth !== null) {
            return $auth;
        }
        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0) {
            $companyId = 1;
        }
        $data = $this->svc->getBatchDetail($companyId, (int) $id);
        if (empty($data['found'])) {
            return $this->jsonError('Payment batch not found.', 404);
        }
        return $this->jsonSuccess($data, 'Payment batch loaded.');
    }

    public function listBatches()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_ap_payment_plan');
        if ($auth !== null) {
            return $auth;
        }
        $companyId = (int) $this->request->getGet('company_id') ?: 1;
        $rows = $this->svc->listBatches($companyId, array(
            'status' => (string) $this->request->getGet('status'),
            'party_id' => (int) $this->request->getGet('party_id'),
        ));
        return $this->jsonSuccess(array('batches' => $rows), 'Payment batches loaded.');
    }

    public function autoAllocate($id = 0)
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_ap_payment_plan');
        if ($auth !== null) {
            return $auth;
        }
        try {
            $companyId = (int) ($body['company_id'] ?? 1);
            $userId = (int) ($body['user_id'] ?? ($body['prepared_by'] ?? 0));
            // id unused — auto-allocate creates a new batch
            $data = $this->svc->autoAllocateOldestDue($companyId, $userId, $body);
            return $this->jsonSuccess($data, 'Auto-allocated oldest due into a draft payment proposal.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function submit($id)
    {
        return $this->act($id, 'submit');
    }

    public function approve($id)
    {
        return $this->act($id, 'approve');
    }

    public function reject($id)
    {
        return $this->act($id, 'reject');
    }

    public function sendToBanking($id)
    {
        return $this->act($id, 'send');
    }

    public function cancel($id)
    {
        return $this->act($id, 'cancel');
    }

    public function reverse($id)
    {
        return $this->act($id, 'reverse');
    }

    public function bankConfirm($id)
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_ap_payment_banking');
        if ($auth !== null) {
            return $auth;
        }
        try {
            $companyId = (int) ($body['company_id'] ?? 1);
            $userId = (int) ($body['user_id'] ?? 0);
            $status = strtolower(trim((string) ($body['status'] ?? 'paid')));
            if ($status === 'failed') {
                $data = $this->svc->applyBankFailed($companyId, (int) $id, (string) ($body['reason'] ?? 'Banking failed'), $userId);
                return $this->jsonSuccess(array('batch' => $data), 'Banking failed recorded. Invoice balances unchanged.');
            }
            $data = $this->svc->applyBankPaid($companyId, (int) $id, $body, $userId);
            return $this->jsonSuccess($data, !empty($data['duplicate']) ? 'Bank confirmation already applied.' : 'Bank Paid applied. Allocations Applied. Invoice balances updated.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    private function act($id, $op)
    {
        $body = $this->readJsonBody();
        $scope = in_array($op, array('approve', 'reject'), true) ? 'finance_ap_payment_approve' : 'finance_ap_payment_plan';
        if ($op === 'send') {
            $scope = 'finance_ap_payment_banking';
        }
        if ($op === 'reverse') {
            $scope = 'finance_ap_payment_reverse';
        }
        $auth = $this->requireApiTokenIfConfigured('finance', $scope);
        if ($auth !== null) {
            return $auth;
        }
        try {
            $companyId = (int) ($body['company_id'] ?? 1);
            $userId = (int) ($body['user_id'] ?? ($body['acted_by'] ?? 0));
            if ($op === 'submit') {
                $data = $this->svc->submit($companyId, (int) $id, $userId);
            } elseif ($op === 'approve') {
                $data = $this->svc->approve($companyId, (int) $id, $userId);
            } elseif ($op === 'reject') {
                $data = $this->svc->reject($companyId, (int) $id, $userId, (string) ($body['reason'] ?? ($body['rejection_reason'] ?? '')));
            } elseif ($op === 'send') {
                $data = $this->svc->sendToBanking($companyId, (int) $id, $userId, $body);
            } elseif ($op === 'cancel') {
                $data = $this->svc->cancel($companyId, (int) $id, $userId, (string) ($body['reason'] ?? ($body['cancellation_reason'] ?? '')));
            } elseif ($op === 'reverse') {
                $data = $this->svc->reverse($companyId, (int) $id, $userId, (string) ($body['reason'] ?? ($body['reversal_reason'] ?? '')));
            } else {
                return $this->jsonError('Unknown operation.', 400);
            }
            return $this->jsonSuccess(is_array($data) && isset($data['batch']) ? $data : array('batch' => $data), 'OK');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }
}
