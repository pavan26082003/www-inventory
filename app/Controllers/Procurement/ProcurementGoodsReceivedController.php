<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementGoodsReceivedModel;

class ProcurementGoodsReceivedController extends ProcurementBaseController
{
    private function model()
    {
        return new ProcurementGoodsReceivedModel();
    }

    public function create($poId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        // Prefer classic form POST (Create GRN sends FormData). Only fall back to JSON body.
        $input = $this->request->getPost();
        if (!is_array($input)) {
            $input = array();
        }
        if (empty($input['lines'])) {
            $json = null;
            try {
                $json = $this->request->getJSON(true);
            } catch (\Throwable $e) {
                $json = null;
            }
            if (is_array($json) && !empty($json)) {
                $input = array_merge($input, $json);
            }
        }

        // Stamp brand from request/user so createGrn never relies on a closed session.
        if (!is_array($this->procurementUser)) {
            $this->procurementUser = array();
        }
        if ((int) ($this->procurementUser['brand_id'] ?? 0) <= 0) {
            $brandFromReq = (int) $this->request->getPost('brand_id');
            if ($brandFromReq <= 0) {
                $brandFromReq = (int) $this->request->getGet('brand_id');
            }
            if ($brandFromReq > 0) {
                $this->procurementUser['brand_id'] = $brandFromReq;
            }
        }

        $bufferLevel = ob_get_level();
        ob_start();
        try {
            $result = $this->model()->createGrn($this->procurementUser, (int) $poId, $input);
        } catch (\Throwable $e) {
            while (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }
            return $this->response->setStatusCode(500)->setJSON(array(
                'success' => false,
                'message' => 'Unable to create GRN: ' . $e->getMessage(),
            ));
        }
        while (ob_get_level() > $bufferLevel) {
            ob_end_clean();
        }

        return $this->jsonResult($result);
    }

    public function resendEmail($grnId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        return $this->jsonResult($this->model()->resendGrnEmail($this->procurementUser, (int) $grnId));
    }
}
