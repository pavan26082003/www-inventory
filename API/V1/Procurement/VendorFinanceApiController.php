<?php

namespace Api\V1\Procurement;

use App\Controllers\BaseController;
use App\Services\procurement\ProcurementPaymentRequestService;
use App\Services\procurement\ProcurementPaymentTermsService;
use App\Services\procurement\ProcurementVendorFinanceSyncService;
use Config\ErpIntegration;

/**
 * Versioned Procurement APIs for Finance callbacks and vendor finance sync.
 * Auth: session (UI) OR X-ERP-API-Key / X-Module-API-Key.
 */
class VendorFinanceApiController extends BaseController
{
    protected function requireModuleOrSession()
    {
        $key = trim((string) ($this->request->getHeaderLine('X-ERP-API-Key')
            ?: $this->request->getHeaderLine('X-Module-API-Key')
            ?: $this->request->getHeaderLine('X-Finance-Api-Key')));
        if ($key !== '' && hash_equals(ErpIntegration::moduleApiKey(), $key)) {
            return null;
        }
        // Fallback: allow authenticated procurement session users for UI actions.
        if (function_exists('session') && session()->get('user_id')) {
            return null;
        }
        return $this->response->setStatusCode(401)->setJSON(array(
            'success' => false,
            'message' => 'Unauthorized. Provide module API key or signed-in session.',
            'data' => array(),
        ));
    }

    protected function readJson()
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    protected function ok($data, $message = 'Success.')
    {
        return $this->response->setJSON(array('success' => true, 'message' => $message, 'data' => $data));
    }

    protected function fail($message, $code = 422)
    {
        return $this->response->setStatusCode($code)->setJSON(array('success' => false, 'message' => $message, 'data' => array()));
    }

    public function submitToFinance($vendorId)
    {
        if ($denied = $this->requireModuleOrSession()) {
            return $denied;
        }
        $body = $this->readJson();
        $user = array(
            'id' => (int) (session()->get('user_id') ?? ($body['user_id'] ?? 0)),
            'brand_id' => (int) ($body['brand_id'] ?? ($body['company_id'] ?? session()->get('brand_id') ?? 0)),
        );
        $svc = new ProcurementVendorFinanceSyncService();
        $res = $svc->submitToFinance($user, (int) $vendorId, $body);
        return !empty($res['success']) ? $this->ok($res['data'] ?? array(), $res['message'] ?? 'OK') : $this->fail($res['message'] ?? 'Failed');
    }

    public function financeStatus($vendorId)
    {
        if ($denied = $this->requireModuleOrSession()) {
            return $denied;
        }
        $brandId = (int) ($this->request->getGet('brand_id') ?: $this->request->getGet('company_id') ?: session()->get('brand_id') ?: 0);
        $svc = new ProcurementVendorFinanceSyncService();
        $res = $svc->financeStatus($brandId, (int) $vendorId);
        return !empty($res['success']) ? $this->ok($res['data'] ?? array(), 'OK') : $this->fail($res['message'] ?? 'Failed');
    }

    public function paymentProfile($vendorId)
    {
        if ($denied = $this->requireModuleOrSession()) {
            return $denied;
        }
        $brandId = (int) ($this->request->getGet('brand_id') ?: $this->request->getGet('company_id') ?: session()->get('brand_id') ?: 0);
        $svc = new ProcurementVendorFinanceSyncService();
        $res = $svc->paymentProfile($brandId, (int) $vendorId);
        return !empty($res['success']) ? $this->ok($res['data'] ?? array(), 'OK') : $this->fail($res['message'] ?? 'Failed');
    }

    public function bankChange($vendorId)
    {
        if ($denied = $this->requireModuleOrSession()) {
            return $denied;
        }
        $body = $this->readJson();
        $user = array(
            'id' => (int) (session()->get('user_id') ?? ($body['user_id'] ?? 0)),
            'brand_id' => (int) ($body['brand_id'] ?? ($body['company_id'] ?? session()->get('brand_id') ?? 0)),
        );
        $svc = new ProcurementVendorFinanceSyncService();
        $res = $svc->bankChange($user, (int) $vendorId, $body);
        return !empty($res['success']) ? $this->ok($res['data'] ?? array(), $res['message'] ?? 'OK') : $this->fail($res['message'] ?? 'Failed');
    }

    public function financeStatusCallback()
    {
        if ($denied = $this->requireModuleOrSession()) {
            return $denied;
        }
        $svc = new ProcurementVendorFinanceSyncService();
        $res = $svc->applyFinanceStatusCallback($this->readJson());
        return !empty($res['success']) ? $this->ok($res['data'] ?? array(), $res['message'] ?? 'OK') : $this->fail($res['message'] ?? 'Failed');
    }

    public function paymentStatusCallback()
    {
        if ($denied = $this->requireModuleOrSession()) {
            return $denied;
        }
        $svc = new ProcurementPaymentTermsService();
        $res = $svc->applyPaymentCallback($this->readJson());
        return !empty($res['success']) ? $this->ok($res['data'] ?? array(), $res['message'] ?? 'OK') : $this->fail($res['message'] ?? 'Failed');
    }

    public function createPaymentRequest()
    {
        if ($denied = $this->requireModuleOrSession()) {
            return $denied;
        }
        $body = $this->readJson();
        $user = array(
            'id' => (int) (session()->get('user_id') ?? ($body['requested_by'] ?? 0)),
            'brand_id' => (int) ($body['company_id'] ?? ($body['brand_id'] ?? session()->get('brand_id') ?? 0)),
        );
        $svc = new ProcurementPaymentRequestService();
        $res = $svc->create($user, $body);
        return !empty($res['success']) ? $this->ok($res['data'] ?? array(), $res['message'] ?? 'OK') : $this->fail($res['message'] ?? 'Failed');
    }

    public function freezePoSchedule($poId)
    {
        if ($denied = $this->requireModuleOrSession()) {
            return $denied;
        }
        $body = $this->readJson();
        $user = array(
            'id' => (int) (session()->get('user_id') ?? ($body['user_id'] ?? 0)),
            'brand_id' => (int) ($body['brand_id'] ?? ($body['company_id'] ?? session()->get('brand_id') ?? 0)),
        );
        $svc = new ProcurementPaymentTermsService();
        $stages = isset($body['stages']) && is_array($body['stages']) ? $body['stages'] : array();
        $res = $svc->freezePoSchedule($user, (int) $poId, $stages, (string) ($body['reason'] ?? ''));
        return !empty($res['success']) ? $this->ok($res['data'] ?? array(), $res['message'] ?? 'OK') : $this->fail($res['message'] ?? 'Failed');
    }
}
