<?php

namespace APIs\V1\finance;

use App\Services\finance\FinanceProcurementPaymentService;
use App\Services\finance\FinanceProcurementVendorSyncService;

/**
 * Finance vendor sync + payment-request APIs for Procurement.
 */
class ProcurementVendorApiController extends FinanceApiBaseController
{
    public function sync()
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured('procurement', 'procurement_vendor_sync');
        if ($auth !== null) {
            return $auth;
        }
        try {
            $svc = new FinanceProcurementVendorSyncService();
            $data = $svc->syncFromProcurement($body);
            $msg = !empty($data['duplicate']) ? 'Vendor sync already processed.' : 'Vendor synced into Finance.';
            return $this->jsonSuccess($data, $msg);
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function verify($financePartyId)
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_vendor_verify');
        if ($auth !== null) {
            return $auth;
        }
        $companyId = $this->resolveFinanceCompanyId($body);
        if ($companyId <= 0) {
            $companyId = (int) ($body['company_id'] ?? 1);
        }
        try {
            $svc = new FinanceProcurementVendorSyncService();
            $data = $svc->verify($companyId, (int) $financePartyId, $body);
            return $this->jsonSuccess($data, 'Vendor verified.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function hold($financePartyId)
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_vendor_hold');
        if ($auth !== null) {
            return $auth;
        }
        $companyId = (int) ($body['company_id'] ?? $this->resolveFinanceCompanyId($body) ?: 1);
        try {
            $svc = new FinanceProcurementVendorSyncService();
            $data = $svc->hold($companyId, (int) $financePartyId, $body);
            return $this->jsonSuccess($data, 'Vendor placed on payment hold.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function releaseHold($financePartyId)
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_vendor_hold');
        if ($auth !== null) {
            return $auth;
        }
        $companyId = (int) ($body['company_id'] ?? $this->resolveFinanceCompanyId($body) ?: 1);
        try {
            $svc = new FinanceProcurementVendorSyncService();
            $data = $svc->releaseHold($companyId, (int) $financePartyId, $body);
            return $this->jsonSuccess($data, 'Vendor payment hold released.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function byProcurement($procurementVendorId)
    {
        $auth = $this->requireApiTokenIfConfigured('procurement', 'procurement_vendor_lookup');
        if ($auth !== null) {
            return $auth;
        }
        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0) {
            $companyId = (int) $this->request->getGet('brand_id');
        }
        if ($companyId <= 0) {
            $companyId = 1;
        }
        $svc = new FinanceProcurementVendorSyncService();
        $data = $svc->byProcurementVendor($companyId, (int) $procurementVendorId);
        return $this->jsonSuccess($data, !empty($data['found']) ? 'Mapped party found.' : 'No mapping found.');
    }

    public function paymentEligibility($financePartyId)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_vendor_eligibility');
        if ($auth !== null) {
            return $auth;
        }
        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0) {
            $companyId = 1;
        }
        $svc = new FinanceProcurementVendorSyncService();
        $data = $svc->paymentEligibility($companyId, (int) $financePartyId);
        return $this->jsonSuccess($data, !empty($data['eligible']) ? 'Payment eligible.' : 'Not payment eligible.');
    }

    public function paymentRequests()
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured('procurement', 'procurement_payment_request');
        if ($auth !== null) {
            return $auth;
        }
        try {
            $svc = new FinanceProcurementPaymentService();
            $data = $svc->receivePaymentRequest($body);
            return $this->jsonSuccess($data, !empty($data['duplicate']) ? 'Payment request already received.' : 'Payment request accepted.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function createPaymentBatch()
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_ap_payment_plan');
        if ($auth !== null) {
            return $auth;
        }
        $companyId = (int) ($body['company_id'] ?? 1);
        $userId = (int) ($body['prepared_by'] ?? ($body['user_id'] ?? 0));
        try {
            $svc = new FinanceProcurementPaymentService();
            $data = $svc->createPaymentBatch($companyId, $userId, $body);
            return $this->jsonSuccess($data, 'Payment proposal created (draft). Invoices not marked paid.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function submitPaymentBatch($batchId)
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_ap_payment_plan');
        if ($auth !== null) {
            return $auth;
        }
        try {
            $svc = new FinanceProcurementPaymentService();
            $data = $svc->submitForApproval((int) ($body['company_id'] ?? 1), (int) $batchId, (int) ($body['user_id'] ?? 0));
            return $this->jsonSuccess(array('batch' => $data), 'Payment proposal submitted for approval.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function approvePaymentBatch($batchId)
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_ap_payment_approve');
        if ($auth !== null) {
            return $auth;
        }
        try {
            $svc = new FinanceProcurementPaymentService();
            $data = $svc->approveBatch((int) ($body['company_id'] ?? 1), (int) $batchId, (int) ($body['user_id'] ?? 0));
            return $this->jsonSuccess(array('batch' => $data), 'Payment proposal approved. Ready for Banking.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function bankConfirmPaymentBatch($batchId)
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured('finance', 'finance_ap_payment_banking');
        if ($auth !== null) {
            return $auth;
        }
        try {
            $svc = new FinanceProcurementPaymentService();
            $data = $svc->applyBankConfirmation((int) ($body['company_id'] ?? 1), (int) $batchId, $body);
            return $this->jsonSuccess($data, !empty($data['duplicate']) ? 'Bank confirmation already applied.' : 'Bank confirmation applied. Allocations Applied.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }
}
