<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementRfqModel;

class ProcurementRfqController extends ProcurementBaseController
{
    private function model()
    {
        return new ProcurementRfqModel();
    }

    public function create()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        return $this->jsonResult($this->model()->createRfq($this->procurementUser, array(
            'sourcing_request_id' => $this->request->getPost('sourcing_request_id'),
            'item_ids' => $this->postArray('item_ids'),
            'vendor_ids' => $this->postArray('vendor_ids'),
            'due_date' => $this->request->getPost('due_date'),
            'rfq_title' => $this->request->getPost('rfq_title'),
            'terms' => $this->request->getPost('terms'),
            'email_note' => $this->request->getPost('email_note'),
            'submission_mode' => $this->request->getPost('submission_mode')
        )));
    }

    public function resendVendorMail($rfqVendorId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $rfqVendorId = (int) $rfqVendorId;
        if ($rfqVendorId <= 0) {
            $rfqVendorId = (int) $this->request->getPost('rfq_vendor_id');
        }
        if ($rfqVendorId <= 0) {
            $rfqVendorId = (int) $this->request->getGet('rfq_vendor_id');
        }

        try {
            return $this->jsonResult($this->model()->resendVendorMail($this->procurementUser, $rfqVendorId));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => $e->getMessage()));
        }
    }
}
