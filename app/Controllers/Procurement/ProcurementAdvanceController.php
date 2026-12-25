<?php

namespace App\Controllers\Procurement;

use App\Services\procurement\ProcurementAdvancePaymentService;
use App\Services\procurement\ProcurementBrandCapabilityResolver;

/**
 * Advance payment workflow APIs.
 * Gated by wf_advance_payment_enabled.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementAdvanceController extends ProcurementBaseController
{
    private function inputArray()
    {
        $json = $this->request->getJSON(true);
        $input = is_array($json) ? $json : $this->request->getPost();
        return is_array($input) ? $input : array();
    }

    private function guard()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        $caps = new ProcurementBrandCapabilityResolver();
        if (!$caps->isWorkflowEnabled($brandId, 'wf_advance_payment_enabled')) {
            return $this->jsonResult(array('success' => false, 'message' => 'Advance payment workflow is disabled for this brand.'));
        }
        return null;
    }

    private function svc()
    {
        return new ProcurementAdvancePaymentService();
    }

    public function listAdvances()
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        $brandId = (int) $this->procurementUser['brand_id'];
        $rows = $this->svc()->listForBrand($brandId, array(
            'status' => (string) ($this->request->getGet('status') ?? ''),
            'po_id' => (int) ($this->request->getGet('po_id') ?? 0),
        ));
        return $this->jsonResult(array('success' => true, 'data' => $rows));
    }

    public function detail($advanceId)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        $brandId = (int) $this->procurementUser['brand_id'];
        $row = $this->svc()->getDetail($brandId, (int) $advanceId);
        if (empty($row)) {
            return $this->jsonResult(array('success' => false, 'message' => 'Advance payment not found.'));
        }
        return $this->jsonResult(array('success' => true, 'data' => $row));
    }

    public function requestForPo($poId)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        return $this->jsonResult($this->svc()->requestAdvance($this->procurementUser, (int) $poId, $this->inputArray()));
    }

    public function attachProforma($advanceId)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        return $this->jsonResult($this->svc()->attachProforma($this->procurementUser, (int) $advanceId, $this->inputArray()));
    }

    public function markUnderReview($advanceId)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        return $this->jsonResult($this->svc()->markUnderReview($this->procurementUser, (int) $advanceId, $this->inputArray()));
    }

    public function submitForPayment($advanceId)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        return $this->jsonResult($this->svc()->submitForPayment($this->procurementUser, (int) $advanceId, $this->inputArray()));
    }

    public function recordPayment($advanceId)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        return $this->jsonResult($this->svc()->recordPayment($this->procurementUser, (int) $advanceId, $this->inputArray()));
    }

    public function sendProof($advanceId)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        return $this->jsonResult($this->svc()->sendProofToVendor($this->procurementUser, (int) $advanceId, $this->inputArray()));
    }

    /**
     * Printable PO-theme advance receipt (browser Print → Save as PDF).
     */
    public function receipt($advanceId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->response->setStatusCode(403)->setBody('Access denied.');
        }
        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        $caps = new ProcurementBrandCapabilityResolver();
        if (!$caps->isWorkflowEnabled($brandId, 'wf_advance_payment_enabled')) {
            return $this->response->setStatusCode(403)->setBody('Advance payment workflow is disabled for this brand.');
        }

        $doc = $this->svc()->getReceiptDocument($brandId, (int) $advanceId);
        if (empty($doc['success'])) {
            return $this->response->setStatusCode(404)->setBody((string) ($doc['message'] ?? 'Receipt not found.'));
        }

        $html = (string) ($doc['html'] ?? '');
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

    /**
     * Public vendor acknowledge page (no procurement login).
     * GET shows form; POST records acknowledgement and auto-updates status.
     */
    public function vendorAckPublic($token)
    {
        $svc = $this->svc();
        $method = strtolower((string) $this->request->getMethod());
        if ($method === 'post') {
            $result = $svc->acknowledgeByToken($token, $this->request->getPost());
            if (empty($result['success'])) {
                $context = $svc->publicAckContext($token);
                if (empty($context['success'])) {
                    return view('procurement/po-expired', array(
                        'message' => (string) ($result['message'] ?? 'Acknowledgement link unavailable.'),
                    ));
                }
                $context['error_message'] = (string) ($result['message'] ?? 'Unable to acknowledge.');
                return view('procurement/advance-ack', $context);
            }
            return view('procurement/po-success', array(
                'title' => !empty($result['already_acknowledged']) ? 'Already acknowledged' : 'Payment acknowledged',
                'message' => (string) ($result['message'] ?? 'Advance payment acknowledgement recorded.'),
                'po_no' => (string) ($result['data']['po_no'] ?? ''),
                'tone' => 'accept',
            ));
        }

        $context = $svc->publicAckContext($token);
        if (empty($context['success'])) {
            return view('procurement/po-expired', array(
                'message' => (string) ($context['message'] ?? 'Acknowledgement link unavailable.'),
            ));
        }
        return view('procurement/advance-ack', $context);
    }

    public function vendorAck($advanceId)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        return $this->jsonResult($this->svc()->vendorAcknowledge($this->procurementUser, (int) $advanceId, $this->inputArray()));
    }

    public function attachFinal($advanceId)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        return $this->jsonResult($this->svc()->attachFinalInvoice($this->procurementUser, (int) $advanceId, $this->inputArray()));
    }

    public function requestFinalInvoice($advanceId)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        return $this->jsonResult($this->svc()->requestFinalTaxInvoice($this->procurementUser, (int) $advanceId, $this->inputArray()));
    }

    public function adjust($advanceId)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        return $this->jsonResult($this->svc()->adjustAgainstFinal($this->procurementUser, (int) $advanceId, $this->inputArray()));
    }

    public function reject($advanceId)
    {
        if ($denied = $this->guard()) {
            return $denied;
        }
        return $this->jsonResult($this->svc()->rejectAdvance($this->procurementUser, (int) $advanceId, $this->inputArray()));
    }
}
