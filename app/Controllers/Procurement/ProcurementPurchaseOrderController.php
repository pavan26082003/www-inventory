<?php
namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementPurchaseOrderModel;

class ProcurementPurchaseOrderController extends ProcurementBaseController
{
    private function model()
    {
        return new ProcurementPurchaseOrderModel();
    }

    public function create($handoffId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        return $this->jsonResult($this->model()->generatePo($this->procurementUser, (int)$handoffId));
    }

    public function email($poId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        return $this->jsonResult($this->model()->resendPoEmail($this->procurementUser, (int)$poId));
    }

    public function document($poId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $html = $this->model()->printableDocumentHtml($this->procurementUser, (int) $poId);
        if ($html === '') {
            return $this->response->setStatusCode(404)->setBody('Purchase order not found.');
        }

        $print = $this->request->getGet('print');
        if ($print) {
            if (stripos($html, '</body>') !== false) {
                $html = str_replace('</body>', '<script>window.onload=function(){window.print();}</script></body>', $html);
            } else {
                $html .= '<script>window.onload=function(){window.print();}</script>';
            }
        }

        return $this->response
            ->setHeader('Content-Type', 'text/html; charset=UTF-8')
            ->setBody($html);
    }

    public function resendEmail($poId)
    {
        return $this->email($poId);
    }

    public function requestAdvancePayment($poId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $json = $this->request->getJSON(true);
        $input = is_array($json) ? $json : $this->request->getPost();
        if (!is_array($input)) {
            $input = array();
        }

        $svc = new \App\Services\procurement\ProcurementAdvancePaymentService();
        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        if ($svc->isEnabled($brandId)) {
            return $this->jsonResult($svc->requestAdvance($this->procurementUser, (int) $poId, $input));
        }

        return $this->jsonResult($this->model()->requestAdvancePaymentToFinance($this->procurementUser, (int) $poId, $input));
    }

    public function recordGrn($poId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $json = $this->request->getJSON(true);
        $input = is_array($json) ? $json : $this->request->getPost();
        if (!is_array($input)) {
            $input = array();
        }
        // Prefer Goods Received module create (tags PO + emails vendor) when available.
        try {
            $grnModel = new \App\Models\Procurement\ProcurementGoodsReceivedModel();
            if ($grnModel->isAvailableForUser($this->procurementUser)) {
                return $this->jsonResult($grnModel->createGrn($this->procurementUser, (int) $poId, $input));
            }
        } catch (\Throwable $e) {
        }
        return $this->jsonResult($this->model()->recordLocalGrn($this->procurementUser, (int) $poId, $input));
    }
}
