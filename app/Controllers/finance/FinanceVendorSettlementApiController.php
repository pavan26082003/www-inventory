<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceVendorRefundModel;
use App\Services\finance\FinanceVendorCreditService;
use App\Services\finance\FinanceVendorSettlementService;

/**
 * Finance Vendor Settlement / Refund / Credit APIs.
 * All operations go through Finance services — no direct SQL in this controller.
 * PHP 7.4 compatible.
 */
class FinanceVendorSettlementApiController extends Finance_BaseController
{
    public function refunds()
    {
        $guard = $this->guardSettlement('view');
        if ($guard !== null) {
            return $guard;
        }
        $companyId = $this->getFinanceCompanyId();
        $model = new FinanceVendorRefundModel();
        $items = $model->listRefunds($companyId, array(
            'status' => (string) ($this->request->getGet('status') ?? ''),
            'vendor_id' => (int) ($this->request->getGet('vendor_id') ?? 0),
        ));
        return $this->financeJsonSuccess(array('items' => $items), 'Vendor refunds loaded.');
    }

    public function refundShow($refundId)
    {
        $guard = $this->guardSettlement('view');
        if ($guard !== null) {
            return $guard;
        }
        $companyId = $this->getFinanceCompanyId();
        $service = new FinanceVendorSettlementService();
        $result = $service->getRefundStatus($companyId, (int) $refundId);
        if (empty($result['success'])) {
            return $this->financeJsonError((string) ($result['message'] ?? 'Not found.'), 404);
        }
        return $this->financeJsonSuccess($result, 'Refund status loaded.');
    }

    public function refundIntake()
    {
        $guard = $this->guardSettlement('validate');
        if ($guard !== null) {
            return $guard;
        }
        $companyId = $this->getFinanceCompanyId();
        $userId = $this->currentUserId();
        $input = $this->readJsonInput();
        $service = new FinanceVendorSettlementService();
        $result = $service->intakeSettlementRequest($companyId, $userId, $input);
        if (empty($result['success'])) {
            return $this->financeJsonError((string) ($result['message'] ?? 'Intake failed.'));
        }
        return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Intake complete.'));
    }

    public function refundValidate($refundId)
    {
        $guard = $this->guardSettlement('validate');
        if ($guard !== null) {
            return $guard;
        }
        try {
            $service = new FinanceVendorSettlementService();
            $result = $service->validateRefund($this->getFinanceCompanyId(), $this->currentUserId(), (int) $refundId, $this->readJsonInput());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Validation failed.'));
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Validated.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function refundConvertToCredit($refundId)
    {
        $guard = $this->guardSettlement('convert');
        if ($guard !== null) {
            return $guard;
        }
        try {
            $service = new FinanceVendorSettlementService();
            $result = $service->convertToVendorCredit($this->getFinanceCompanyId(), $this->currentUserId(), (int) $refundId, $this->readJsonInput());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Conversion failed.'));
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Converted.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function refundMatchBank($refundId)
    {
        $guard = $this->guardSettlement('match_bank');
        if ($guard !== null) {
            return $guard;
        }
        try {
            $service = new FinanceVendorSettlementService();
            $input = $this->readJsonInput();
            $input['user_id'] = $this->currentUserId();
            $result = $service->matchBankReceiptAndPost($this->getFinanceCompanyId(), $this->currentUserId(), (int) $refundId, $input);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Bank match failed.'));
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Bank matched.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function refundReconcile($refundId)
    {
        $guard = $this->guardSettlement('reconcile');
        if ($guard !== null) {
            return $guard;
        }
        try {
            $service = new FinanceVendorSettlementService();
            $result = $service->reconcileRefund($this->getFinanceCompanyId(), $this->currentUserId(), (int) $refundId);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Reconcile failed.'));
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Reconciled.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function refundNoCashDue($refundId)
    {
        $guard = $this->guardSettlement('validate');
        if ($guard !== null) {
            return $guard;
        }
        try {
            $service = new FinanceVendorSettlementService();
            $result = $service->markNoCashDue($this->getFinanceCompanyId(), $this->currentUserId(), (int) $refundId);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Failed.'));
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'No cash due.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function credits()
    {
        $guard = $this->guardSettlement('view');
        if ($guard !== null) {
            return $guard;
        }
        try {
            $service = new FinanceVendorCreditService();
            $result = $service->listCredits($this->getFinanceCompanyId(), array(
                'status' => (string) ($this->request->getGet('status') ?? ''),
                'vendor_id' => (int) ($this->request->getGet('vendor_id') ?? 0),
            ));
            return $this->financeJsonSuccess($result, 'Vendor credits loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance vendor credits list failed: ' . $e->getMessage());
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function creditShow($creditId)
    {
        $guard = $this->guardSettlement('view');
        if ($guard !== null) {
            return $guard;
        }
        $service = new FinanceVendorCreditService();
        $result = $service->getCredit($this->getFinanceCompanyId(), (int) $creditId);
        if (empty($result['success'])) {
            return $this->financeJsonError((string) ($result['message'] ?? 'Not found.'), 404);
        }
        return $this->financeJsonSuccess($result, 'Vendor credit loaded.');
    }

    public function creditApprove($creditId)
    {
        $guard = $this->guardSettlement('approve_credit');
        if ($guard !== null) {
            return $guard;
        }
        try {
            $service = new FinanceVendorCreditService();
            $result = $service->approveCredit($this->getFinanceCompanyId(), $this->currentUserId(), (int) $creditId);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Approve failed.'));
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Approved.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function creditAllocate($creditId)
    {
        $guard = $this->guardSettlement('allocate');
        if ($guard !== null) {
            return $guard;
        }
        try {
            $input = $this->readJsonInput();
            $invoiceId = (int) ($input['invoice_id'] ?? 0);
            $amount = (float) ($input['amount'] ?? 0);
            $service = new FinanceVendorCreditService();
            $result = $service->allocateToInvoice($this->getFinanceCompanyId(), $this->currentUserId(), (int) $creditId, $invoiceId, $amount, $input);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Allocation failed.'));
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Allocated.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function creditAllocateBatch()
    {
        $guard = $this->guardSettlement('allocate');
        if ($guard !== null) {
            return $guard;
        }
        try {
            $input = $this->readJsonInput();
            $invoiceId = (int) ($input['invoice_id'] ?? 0);
            $allocations = isset($input['allocations']) && is_array($input['allocations']) ? $input['allocations'] : array();
            $service = new FinanceVendorCreditService();
            $result = $service->allocateBatch($this->getFinanceCompanyId(), $this->currentUserId(), $invoiceId, $allocations, $input);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Batch allocation failed.'));
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Credits allocated.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function creditReverseAllocation($allocationId)
    {
        $guard = $this->guardSettlement('reverse');
        if ($guard !== null) {
            return $guard;
        }
        try {
            $input = $this->readJsonInput();
            $service = new FinanceVendorCreditService();
            $result = $service->reverseAllocation(
                $this->getFinanceCompanyId(),
                $this->currentUserId(),
                (int) $allocationId,
                (string) ($input['reason'] ?? '')
            );
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Reversal failed.'));
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Reversed.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function invoiceNetPayment($invoiceId)
    {
        $guard = $this->guardSettlement('view');
        if ($guard !== null) {
            return $guard;
        }
        $service = new FinanceVendorCreditService();
        $result = $service->calculateNetPayment($this->getFinanceCompanyId(), (int) $invoiceId);
        if (empty($result['success'])) {
            return $this->financeJsonError((string) ($result['message'] ?? 'Not found.'), 404);
        }
        return $this->financeJsonSuccess($result, 'Net payment calculated.');
    }

    // ------------------------------------------------------------------

    protected function guardSettlement(string $action)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        if ($this->getFinanceCompanyId() <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        // Prefer dedicated vendor-settlement permission; fall back to accounts-payable / banking.
        $moduleKeys = array('vendor-settlement', 'vendor_settlement', 'accounts-payable', 'accounts_payable', 'banking-cash');
        $actionMap = array(
            'view' => 'view',
            'validate' => 'validate',
            'convert' => 'convert',
            'approve_credit' => 'approve',
            'allocate' => 'allocate',
            'match_bank' => 'match',
            'reconcile' => 'reconcile',
            'reverse' => 'reverse',
        );
        $permAction = $actionMap[$action] ?? 'view';
        $fallbackActions = array($permAction, 'edit', 'approve', 'create', 'view');

        foreach ($moduleKeys as $moduleKey) {
            foreach ($fallbackActions as $tryAction) {
                if ($this->canAccessFinanceModule($moduleKey, $tryAction)) {
                    return null;
                }
            }
        }

        return $this->financeJsonError('Permission denied for vendor settlement action: ' . $action, 403);
    }

    protected function currentUserId(): int
    {
        $ctx = $this->getFinanceContext();
        return (int) ($ctx['external_user_id'] ?? $ctx['finance_user_id'] ?? 0);
    }

    protected function readJsonInput(): array
    {
        $input = $this->request->getJSON(true);
        if (!is_array($input)) {
            $input = $this->request->getPost() ?: array();
        }
        return is_array($input) ? $input : array();
    }
}
