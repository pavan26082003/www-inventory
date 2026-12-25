<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceAccountsPayableModel;
use App\Services\finance\FinanceApPaymentRunService;
use App\Services\finance\FinanceStandaloneApWorkflowService;

/**
 * FinanceAccountsPayableController
 * DB API for the Accounts Payable page.
 * PHP 7.4.33 compatible.
 */
class FinanceAccountsPayableController extends Finance_BaseController
{
    private FinanceAccountsPayableModel $accountsPayableModel;

    public function __construct()
    {
        parent::__construct();
        $this->accountsPayableModel = new FinanceAccountsPayableModel();
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounts-payable', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }

        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        $filters = array(
            'tab' => (string) $this->request->getGet('tab'),
            'search' => (string) $this->request->getGet('search'),
            'branch_id' => (int) $this->request->getGet('branch_id'),
            'period' => (string) $this->request->getGet('period'),
            'status' => (string) $this->request->getGet('status'),
            'priority' => (string) $this->request->getGet('priority'),
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'page' => (int) $this->request->getGet('page'),
            'per_page' => (int) $this->request->getGet('per_page'),
            'detail_key' => (string) $this->request->getGet('detail_key'),
        );

        try {
            $data = $this->accountsPayableModel->getPageData($companyId, $filters);
            return $this->financeJsonSuccess($data, 'Accounts Payable data loaded from database.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance AP data failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load Accounts Payable data: ' . $e->getMessage(), 500);
        }
    }

    public function save($tab = 'payable')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $id = (int) ($payload['id'] ?? 0);
        $permissionCheck = $this->requireFinancePermission('accounts-payable', $id > 0 ? 'edit' : 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->accountsPayableModel->saveRecord($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to save Accounts Payable record.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Accounts Payable record saved.'));
        } catch (\Throwable $e) {
            log_message('error', 'Finance AP save failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to save Accounts Payable record: ' . $e->getMessage(), 500);
        }
    }

    public function delete($tab = 'payable', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounts-payable', 'delete');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = (int) $this->request->getPost('company_id');
        if ($companyId <= 0) {
            $companyId = (int) $this->request->getGet('company_id');
        }
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->accountsPayableModel->deleteRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to delete record.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, 'Accounts Payable record deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance AP delete failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to delete Accounts Payable record: ' . $e->getMessage(), 500);
        }
    }

    public function duplicate($tab = 'payable', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounts-payable', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = (int) $this->request->getPost('company_id');
        if ($companyId <= 0) {
            $companyId = (int) $this->request->getGet('company_id');
        }
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->accountsPayableModel->duplicateRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to duplicate record.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, 'Accounts Payable record duplicated.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance AP duplicate failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to duplicate Accounts Payable record: ' . $e->getMessage(), 500);
        }
    }

    public function import($tab = 'payable')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounts-payable', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->accountsPayableModel->importRecords($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to import records.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, 'Accounts Payable records imported.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance AP import failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to import Accounts Payable records: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Plan Payment (maker) — never posts voucher or updates invoice balances.
     * Banking & Cash confirmation is authoritative for Paid.
     */
    public function settlePayment($invoiceId = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounts-payable', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        $invoiceId = (int) $invoiceId;
        if ($invoiceId <= 0) {
            $invoiceId = (int) ($payload['invoice_id'] ?? ($payload['bill_id'] ?? 0));
        }
        if ($invoiceId <= 0) {
            return $this->financeJsonError('invoice_id is required.', 400);
        }

        try {
            // Force plan-only: never allow UI to direct-post or mark Paid.
            unset($payload['allow_direct_post'], $payload['direct_post'], $payload['post_immediately']);
            $payload['plan_payment_only'] = 1;
            $service = new FinanceStandaloneApWorkflowService();
            $result = $service->settleInvoicePayment($companyId, $invoiceId, $payload, $this->getFinanceUserId(), false);
            return $this->financeJsonSuccess($result, 'Payment proposal created. Submit → Approve → Banking Paid before invoice balances update.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance AP plan payment failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to plan invoice payment: ' . $e->getMessage(), 500);
        }
    }

    public function openInvoices()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        $permissionCheck = $this->requireFinancePermission('accounts-payable', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }
        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        $svc = new FinanceApPaymentRunService();
        $rows = $svc->listOpenInvoices($companyId, array(
            'vendor_id' => (int) $this->request->getGet('vendor_id'),
            'vendor_name' => (string) $this->request->getGet('vendor_name'),
            'currency' => (string) $this->request->getGet('currency'),
            'branch_id' => (int) $this->request->getGet('branch_id'),
            'overdue_only' => $this->request->getGet('overdue_only'),
            'due_from' => (string) $this->request->getGet('due_from'),
            'due_to' => (string) $this->request->getGet('due_to'),
            'include_hold' => $this->request->getGet('include_hold'),
        ));
        return $this->financeJsonSuccess(array('invoices' => $rows), 'Open payables loaded.');
    }

    public function paymentBatches()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        $permissionCheck = $this->requireFinancePermission('accounts-payable', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }
        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        $svc = new FinanceApPaymentRunService();
        $id = (int) $this->request->getGet('id');
        if ($id > 0) {
            return $this->financeJsonSuccess($svc->getBatchDetail($companyId, $id), 'Payment batch loaded.');
        }
        $rows = $svc->listBatches($companyId, array(
            'status' => (string) $this->request->getGet('status'),
            'party_id' => (int) $this->request->getGet('party_id'),
        ));
        return $this->financeJsonSuccess(array('batches' => $rows), 'Payment batches loaded.');
    }

    public function createPaymentBatch()
    {
        return $this->paymentBatchAction('create');
    }

    public function autoAllocatePaymentBatch()
    {
        return $this->paymentBatchAction('auto');
    }

    public function submitPaymentBatch($id = 0)
    {
        return $this->paymentBatchAction('submit', (int) $id);
    }

    public function approvePaymentBatch($id = 0)
    {
        return $this->paymentBatchAction('approve', (int) $id);
    }

    public function rejectPaymentBatch($id = 0)
    {
        return $this->paymentBatchAction('reject', (int) $id);
    }

    public function sendPaymentBatchToBanking($id = 0)
    {
        return $this->paymentBatchAction('send', (int) $id);
    }

    public function cancelPaymentBatch($id = 0)
    {
        return $this->paymentBatchAction('cancel', (int) $id);
    }

    public function reversePaymentBatch($id = 0)
    {
        return $this->paymentBatchAction('reverse', (int) $id);
    }

    private function paymentBatchAction($op, $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        $perm = 'create';
        if (in_array($op, array('approve', 'reject'), true)) {
            $perm = 'approve';
        }
        $permissionCheck = $this->requireFinancePermission('accounts-payable', $perm);
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }
        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        $userId = $this->getFinanceUserId();
        $svc = new FinanceApPaymentRunService();
        try {
            if ($op === 'create') {
                $data = $svc->createBatch($companyId, $userId, $payload);
            } elseif ($op === 'auto') {
                $data = $svc->autoAllocateOldestDue($companyId, $userId, $payload);
            } elseif ($op === 'submit') {
                $data = array('batch' => $svc->submit($companyId, $id, $userId));
            } elseif ($op === 'approve') {
                $data = array('batch' => $svc->approve($companyId, $id, $userId));
            } elseif ($op === 'reject') {
                $data = array('batch' => $svc->reject($companyId, $id, $userId, (string) ($payload['reason'] ?? ($payload['rejection_reason'] ?? ''))));
            } elseif ($op === 'send') {
                $data = $svc->sendToBanking($companyId, $id, $userId, $payload);
            } elseif ($op === 'cancel') {
                $data = array('batch' => $svc->cancel($companyId, $id, $userId, (string) ($payload['reason'] ?? ($payload['cancellation_reason'] ?? ''))));
            } elseif ($op === 'reverse') {
                $data = array('batch' => $svc->reverse($companyId, $id, $userId, (string) ($payload['reason'] ?? ($payload['reversal_reason'] ?? ''))));
            } else {
                return $this->financeJsonError('Unknown payment-batch action.', 400);
            }
            return $this->financeJsonSuccess($data, 'OK');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }
}
