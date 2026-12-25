<?php

namespace App\Controllers\finance;

use App\Services\finance\FinanceVendorRefundReceiptService;

class FinanceVendorReturnSettlementController extends Finance_BaseController
{
    public function index()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $brandId = $this->getFinanceCompanyId();
        if ($brandId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $service = new FinanceVendorRefundReceiptService();
            $service->ensureSchema();

            $db = \Config\Finance_Database::ci();
            $rows = $db->table('finance_vendor_return_settlements')
                ->where('brand_id', $brandId)
                ->orderBy('id', 'DESC')
                ->limit(200)
                ->get()
                ->getResultArray();

            return $this->financeJsonSuccess(array('items' => $rows), 'Vendor return settlements loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function context($settlementId)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $brandId = $this->getFinanceCompanyId();
        if ($brandId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $service = new FinanceVendorRefundReceiptService();
            $result = $service->getSettlementContext($brandId, (int) $settlementId);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to load settlement context.'), 404);
            }

            return $this->financeJsonSuccess($result, 'Settlement context loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function approve($settlementId)
    {
        return $this->updateSettlement((int) $settlementId, 'finance_review');
    }

    public function refundReceived($settlementId)
    {
        return $this->recordRefundSettlement((int) $settlementId);
    }

    public function creditNoteReceived($settlementId)
    {
        return $this->recordCreditSettlement((int) $settlementId, false);
    }

    public function adjustInvoice($settlementId)
    {
        return $this->recordCreditSettlement((int) $settlementId, true);
    }

    public function reject($settlementId)
    {
        return $this->updateSettlement((int) $settlementId, 'rejected');
    }

    protected function recordRefundSettlement($settlementId)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $brandId = $this->getFinanceCompanyId();
        if ($brandId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        $input = $this->readJsonInput();
        $userId = (int) ($this->getFinanceContext()['external_user_id'] ?? $this->getFinanceContext()['finance_user_id'] ?? 0);

        try {
            $service = new FinanceVendorRefundReceiptService();
            $result = $service->recordRefundReceipt($brandId, $userId, $settlementId, $input);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Refund settlement failed.'));
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Refund recorded.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    protected function recordCreditSettlement($settlementId, $adjustInvoice)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $brandId = $this->getFinanceCompanyId();
        if ($brandId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        $input = $this->readJsonInput();
        $userId = (int) ($this->getFinanceContext()['external_user_id'] ?? $this->getFinanceContext()['finance_user_id'] ?? 0);

        try {
            $service = new FinanceVendorRefundReceiptService();
            $result = $service->recordCreditNoteSettlement($brandId, $userId, $settlementId, $input, $adjustInvoice);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Credit note settlement failed.'));
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Credit note recorded.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    protected function readJsonInput()
    {
        $input = $this->request->getJSON(true);
        if (!is_array($input)) {
            $input = $this->request->getPost() ?: array();
        }

        return is_array($input) ? $input : array();
    }

    protected function updateSettlement($settlementId, $status)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $brandId = $this->getFinanceCompanyId();
        if ($brandId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $db = \Config\Finance_Database::ci();
            $db->table('finance_vendor_return_settlements')
                ->where('id', $settlementId)
                ->where('brand_id', $brandId)
                ->update(array(
                    'settlement_status' => $status,
                    'updated_at' => date('Y-m-d H:i:s'),
                ));

            return $this->financeJsonSuccess(array('settlement_id' => $settlementId), 'Settlement status updated.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }
}
