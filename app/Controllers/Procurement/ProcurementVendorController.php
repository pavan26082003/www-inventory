<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementVendorModel;

class ProcurementVendorController extends ProcurementBaseController
{
    private function model()
    {
        return new ProcurementVendorModel();
    }

    private function input()
    {
        return array(
            'vendor_id' => $this->request->getPost('vendor_id') ?: $this->request->getPost('id'),
            'id' => $this->request->getPost('id'),
            'vendor_code' => $this->request->getPost('vendor_code'),
            'vendor_name' => $this->request->getPost('vendor_name'),
            'legal_entity_name' => $this->request->getPost('legal_entity_name'),
            'vendor_tier' => $this->request->getPost('vendor_tier'),
            'vendor_type' => $this->request->getPost('vendor_type'),
            'contact_person' => $this->request->getPost('contact_person'),
            'primary_contact_name' => $this->request->getPost('primary_contact_name'),
            'primary_contact_email' => $this->request->getPost('primary_contact_email'),
            'primary_contact_phone' => $this->request->getPost('primary_contact_phone'),
            'email' => $this->request->getPost('email'),
            'phone' => $this->request->getPost('phone'),
            'official_website_url' => $this->request->getPost('official_website_url'),
            'city' => $this->request->getPost('city'),
            'state' => $this->request->getPost('state'),
            'country' => $this->request->getPost('country'),
            'address' => $this->request->getPost('address'),
            'gstin' => $this->request->getPost('gstin'),
            'pan_no' => $this->request->getPost('pan_no'),
            'tax_id' => $this->request->getPost('tax_id'),
            'certifications' => $this->request->getPost('certifications'),
            'compliance_status' => $this->request->getPost('compliance_status'),
            'contract_status' => $this->request->getPost('contract_status'),
            'contract_renewal_date' => $this->request->getPost('contract_renewal_date'),
            'payment_terms' => $this->request->getPost('payment_terms'),
            'terms_conditions' => $this->request->getPost('terms_conditions'),
            'supply_keywords' => $this->request->getPost('supply_keywords'),
            'quality_rating' => $this->request->getPost('quality_rating'),
            'delivery_rating' => $this->request->getPost('delivery_rating'),
            'price_rating' => $this->request->getPost('price_rating'),
            'overall_rating' => $this->request->getPost('overall_rating') ?: $this->request->getPost('rating'),
            'rating' => $this->request->getPost('rating'),
            'total_spend_to_date' => $this->request->getPost('total_spend_to_date'),
            'open_po_count' => $this->request->getPost('open_po_count'),
            'active_invoice_count' => $this->request->getPost('active_invoice_count'),
            'bank_verification_status' => $this->request->getPost('bank_verification_status'),
            'sla_uptime' => $this->request->getPost('sla_uptime'),
            'delivery_reliability' => $this->request->getPost('delivery_reliability'),
            'quality_score' => $this->request->getPost('quality_score'),
            'incident_count' => $this->request->getPost('incident_count'),
            'security_risk_score' => $this->request->getPost('security_risk_score'),
            'integration_key_status' => $this->request->getPost('integration_key_status'),
            'communication_log' => $this->request->getPost('communication_log'),
            'status' => $this->request->getPost('status'),
            'vendor_status' => $this->request->getPost('vendor_status'),
            'vendor_tag_uid' => $this->request->getPost('vendor_tag_uid')
        );
    }

    public function save()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            return $this->jsonResult($this->model()->saveVendor($this->procurementUser, $this->input()));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Vendor save failed: ' . $e->getMessage()
            ));
        }
    }

    public function update()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            return $this->jsonResult($this->model()->updateVendor($this->procurementUser, $this->input()));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Vendor update failed: ' . $e->getMessage()
            ));
        }
    }

    public function submitToFinance($vendorId = 0)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $vendorId = (int) ($vendorId ?: $this->request->getPost('vendor_id') ?: $this->request->getPost('id'));
        $svc = new \App\Services\procurement\ProcurementVendorFinanceSyncService();
        return $this->jsonResult($svc->submitToFinance($this->procurementUser, $vendorId, $this->request->getPost() ?: array()));
    }

    public function financeStatus($vendorId = 0)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $vendorId = (int) ($vendorId ?: $this->request->getGet('vendor_id'));
        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        $svc = new \App\Services\procurement\ProcurementVendorFinanceSyncService();
        return $this->jsonResult($svc->financeStatus($brandId, $vendorId));
    }

    public function delete($id = null)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $vendorId = (int)($id ?: ($this->request->getPost('vendor_id') ?: $this->request->getPost('id')));

        if ($vendorId <= 0) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Vendor ID is required.'
            ));
        }

        try {
            return $this->jsonResult($this->model()->deleteVendor($this->procurementUser, $vendorId));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Vendor delete failed: ' . $e->getMessage()
            ));
        }
    }

    public function batchStatus()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $ids = $this->request->getPost('vendor_ids');
        $status = $this->request->getPost('status');

        try {
            return $this->jsonResult($this->model()->batchStatus($this->procurementUser, $ids, $status));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Batch update failed: ' . $e->getMessage()
            ));
        }
    }

    public function purchaseHistory($vendorId = 0)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $vendorId = (int) ($vendorId ?: $this->request->getGet('vendor_id') ?: $this->request->getPost('vendor_id'));
        $period = $this->request->getGet('period') ?: $this->request->getPost('period') ?: 'month';
        $from = $this->request->getGet('from') ?: $this->request->getPost('from');
        $to = $this->request->getGet('to') ?: $this->request->getPost('to');

        try {
            return $this->jsonResult($this->model()->purchaseHistory($this->procurementUser, $vendorId, $period, $from, $to));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Unable to load purchase history: ' . $e->getMessage(),
                'data' => array(),
            ));
        }
    }

    public function returnHistory($vendorId = 0)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $vendorId = (int) ($vendorId ?: $this->request->getGet('vendor_id'));
        $filters = array(
            'return_type' => $this->request->getGet('return_type'),
            'status' => $this->request->getGet('status'),
            'date_from' => $this->request->getGet('date_from'),
            'date_to' => $this->request->getGet('date_to'),
        );
        try {
            return $this->jsonResult((new \App\Models\Procurement\ProcurementReturnCaseModel())->vendorReturnHistory($this->procurementUser, $vendorId, $filters));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array('success' => false, 'message' => $e->getMessage(), 'data' => array()));
        }
    }

    public function returnKpis($vendorId = 0)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $vendorId = (int) ($vendorId ?: $this->request->getGet('vendor_id'));
        try {
            $hist = (new \App\Models\Procurement\ProcurementReturnCaseModel())->vendorReturnHistory($this->procurementUser, $vendorId, array());
            $kpis = isset($hist['data']['kpis']) ? $hist['data']['kpis'] : array();
            return $this->jsonResult(array('success' => true, 'data' => $kpis));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array('success' => false, 'message' => $e->getMessage()));
        }
    }

    public function documents($vendorId = 0)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $vendorId = (int) ($vendorId ?: $this->request->getGet('vendor_id'));
        try {
            $rows = (new \App\Models\Procurement\ProcurementReturnDocumentModel())->listForVendor($this->procurementUser, $vendorId);
            return $this->jsonResult(array('success' => true, 'data' => array('documents' => $rows)));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array('success' => false, 'message' => $e->getMessage()));
        }
    }

    public function recentActivity()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        try {
            return $this->jsonResult((new \App\Models\Procurement\ProcurementReturnCaseModel())->vendorRecentActivity($this->procurementUser, 80));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array('success' => false, 'message' => $e->getMessage(), 'data' => array('vendors' => array())));
        }
    }
}
