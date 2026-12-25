<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceExpensesModel;
use App\Services\finance\FinanceUserFilesStorage;

/**
 * Finance Expenses workspace API.
 * Additive workflow only — does not alter AP payments / Banking / voucher engines.
 * PHP 7.4.33 compatible.
 */
class FinanceExpensesController extends Finance_BaseController
{
    /** @var FinanceExpensesModel */
    private $expensesModel;

    public function __construct()
    {
        parent::__construct();
        $this->expensesModel = new FinanceExpensesModel();
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('expenses', 'view');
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
            'status' => (string) $this->request->getGet('status'),
            'category' => (string) $this->request->getGet('category'),
            'period' => (string) $this->request->getGet('period'),
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'page' => (int) $this->request->getGet('page'),
            'per_page' => (int) $this->request->getGet('per_page'),
            'detail_key' => (string) $this->request->getGet('detail_key'),
        );

        try {
            $data = $this->expensesModel->getPageData($companyId, $filters);
            return $this->financeJsonSuccess($data, 'Expenses data loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Expenses data failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load Expenses data: ' . $e->getMessage(), 500);
        }
    }

    public function show($id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        $permissionCheck = $this->requireFinancePermission('expenses', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = $this->getFinanceCompanyId();
        $claim = $this->expensesModel->getClaim($companyId, (int) $id);
        if (empty($claim)) {
            return $this->financeJsonError('Expense not found.', 404);
        }
        return $this->financeJsonSuccess(array('claim' => $claim), 'Expense loaded.');
    }

    public function save($tab = 'claims')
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
        $permissionCheck = $this->requireFinancePermission('expenses', $id > 0 ? 'edit' : 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }

        try {
            $result = $this->expensesModel->saveRecord($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Save failed.'), 422);
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Saved.'));
        } catch (\Throwable $e) {
            log_message('error', 'Finance Expenses save failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to save expense: ' . $e->getMessage(), 500);
        }
    }

    public function delete($tab = 'claims', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        $permissionCheck = $this->requireFinancePermission('expenses', 'delete');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $result = $this->expensesModel->deleteRecord(
                $this->getFinanceCompanyId(),
                $this->getFinanceUserId(),
                (string) $tab,
                (int) $id
            );
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Delete failed.'), 422);
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Deleted.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to delete: ' . $e->getMessage(), 500);
        }
    }

    public function status($id = 0)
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

        $action = strtolower(trim((string) ($payload['action'] ?? '')));
        $note = (string) ($payload['note'] ?? '');

        $needsApprove = in_array($action, array('manager_approve', 'finance_approve', 'manager_reject', 'finance_reject', 'finance_return'), true);
        $permissionCheck = $this->requireFinancePermission('expenses', $needsApprove ? 'approve' : 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        // Finance approve also needs requests.create so bridge can create employee_reimbursement.
        if ($action === 'finance_approve') {
            $reqPerm = $this->requireFinancePermission('requests', 'create');
            if ($reqPerm !== null) {
                return $reqPerm;
            }
        }

        try {
            $result = $this->expensesModel->transitionStatus(
                $this->getFinanceCompanyId(),
                $this->getFinanceUserId(),
                (int) $id,
                $action,
                $note
            );
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Status update failed.'), 422);
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Updated.'));
        } catch (\Throwable $e) {
            log_message('error', 'Finance Expenses status failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to update status: ' . $e->getMessage(), 500);
        }
    }

    public function uploadReceipt($claimId = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        $permissionCheck = $this->requireFinancePermission('expenses', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $claimId = (int) $claimId;
        if ($claimId <= 0) {
            return $this->financeJsonError('Claim id required.', 422);
        }

        $file = $this->request->getFile('receipt');
        if ($file === null || !$file->isValid()) {
            return $this->financeJsonError('Valid receipt file required (PDF/JPG/PNG).', 422);
        }

        $ext = strtolower((string) $file->getExtension());
        $allowed = array('pdf', 'jpg', 'jpeg', 'png');
        if (!in_array($ext, $allowed, true)) {
            return $this->financeJsonError('Only PDF, JPG, PNG receipts are allowed.', 422);
        }

        try {
            $storage = new FinanceUserFilesStorage();
            $storedName = 'receipt_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $stored = $storage->storeUploadedFile(
                $file,
                $this->getFinanceUserId(),
                'expense_receipts',
                $storedName
            );

            $meta = array(
                'file_name' => (string) $file->getClientName(),
                'stored_name' => (string) ($stored['stored_name'] ?? $storedName),
                'relative_path' => (string) ($stored['relative_path'] ?? ''),
                'mime_type' => (string) $file->getClientMimeType(),
                'file_size' => (int) $file->getSize(),
                'item_id' => (int) $this->request->getPost('item_id'),
            );

            $result = $this->expensesModel->addReceiptMeta(
                $this->getFinanceCompanyId(),
                $this->getFinanceUserId(),
                $claimId,
                $meta
            );
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Receipt save failed.'), 422);
            }
            $result['relative_path'] = $meta['relative_path'];
            return $this->financeJsonSuccess($result, 'Receipt uploaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Expense receipt upload failed: ' . $e->getMessage());
            return $this->financeJsonError('Upload failed: ' . $e->getMessage(), 500);
        }
    }

    public function generateRecurring($id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        $permissionCheck = $this->requireFinancePermission('expenses', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $result = $this->expensesModel->generateRecurringDraft(
                $this->getFinanceCompanyId(),
                $this->getFinanceUserId(),
                (int) $id
            );
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Generate failed.'), 422);
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Draft generated.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to generate draft: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Queue reimbursement via existing bank-payment-from-finance-request helper.
     * Does not invent a new payment engine.
     */
    public function reimburse($id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        // Banking permission required — Expenses must not bypass banking-cash boundaries.
        $bankPerm = $this->requireFinancePermission('banking-cash', 'create');
        if ($bankPerm !== null) {
            return $bankPerm;
        }
        $expPerm = $this->requireFinancePermission('expenses', 'approve');
        if ($expPerm !== null) {
            return $expPerm;
        }

        $companyId = $this->getFinanceCompanyId();
        $claim = $this->expensesModel->getClaim($companyId, (int) $id);
        if (empty($claim)) {
            return $this->financeJsonError('Expense not found.', 404);
        }
        $requestId = (int) ($claim['request_id'] ?? 0);
        if ($requestId <= 0) {
            return $this->financeJsonError('Finance request is not linked yet. Approve the claim first.', 422);
        }
        if (!empty($claim['bank_payment_request_id'])) {
            return $this->financeJsonSuccess(array(
                'idempotent' => true,
                'claim' => $claim,
                'bank_payment_request_id' => (int) $claim['bank_payment_request_id'],
            ), 'Bank payment already linked for this claim.');
        }

        try {
            // Reuse existing BaseController helper — do not invent a second bank payment writer.
            $queued = $this->tryAutoCreateBankPaymentFromFinanceRequest(
                $companyId,
                $requestId,
                $this->getFinanceUserId()
            );

            if (!is_array($queued) || (!empty($queued['skipped']) && empty($queued['created']) && empty($queued['duplicate']))) {
                return $this->financeJsonError(
                    (string) ($queued['reason'] ?? 'Unable to queue bank payment from finance request.'),
                    422
                );
            }

            $bpId = (int) ($queued['bank_payment_request_id'] ?? $queued['id'] ?? 0);
            $paymentRef = (string) ($queued['payment_ref'] ?? $queued['request_no'] ?? '');
            if ($bpId <= 0 && !empty($queued['row']['id'])) {
                $bpId = (int) $queued['row']['id'];
                $paymentRef = (string) ($queued['row']['payment_ref'] ?? $queued['row']['request_no'] ?? $paymentRef);
            }

            if ($bpId > 0) {
                $this->expensesModel->linkBankPaymentRef(
                    $companyId,
                    $this->getFinanceUserId(),
                    (int) $id,
                    $bpId,
                    $paymentRef
                );
            }

            return $this->financeJsonSuccess(array(
                'bank_queue' => $queued,
                'bank_payment_request_id' => $bpId,
                'payment_ref' => $paymentRef,
                'claim' => $this->expensesModel->getClaim($companyId, (int) $id),
            ), 'Reimbursement queued via existing Banking flow. Complete Sent/Paid in Banking & Cash.');
        } catch (\Throwable $e) {
            log_message('error', 'Expense reimburse queue failed: ' . $e->getMessage());
            return $this->financeJsonError('Reimbursement queue failed: ' . $e->getMessage(), 500);
        }
    }
}
