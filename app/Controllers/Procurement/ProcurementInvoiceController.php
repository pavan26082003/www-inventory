<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementInvoiceModel;

class ProcurementInvoiceController extends ProcurementBaseController
{
    private function model()
    {
        return new ProcurementInvoiceModel();
    }

    public function requestAdvance($poId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            return $this->jsonResult($this->model()->requestInvoiceFromVendor($this->procurementUser, (int) $poId, 'advance'));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => 'Advance invoice request failed: ' . $e->getMessage()));
        }
    }

    public function requestFinal($poId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            return $this->jsonResult($this->model()->requestInvoiceFromVendor($this->procurementUser, (int) $poId, 'final'));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => 'Final invoice request failed: ' . $e->getMessage()));
        }
    }

    public function receive()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            $file = $this->request->getFile('invoice_file');
            return $this->jsonResult($this->model()->receiveInvoice($this->procurementUser, $this->request->getPost(), $file));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => 'Invoice receive failed: ' . $e->getMessage()));
        }
    }

    public function verify($invoiceId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            return $this->jsonResult($this->model()->verifyInvoice($this->procurementUser, (int) $invoiceId));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => 'Invoice verification failed: ' . $e->getMessage()));
        }
    }

    public function sendFinance($invoiceId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            return $this->jsonResult($this->model()->sendInvoiceToFinance($this->procurementUser, (int) $invoiceId));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => 'Finance handoff failed: ' . $e->getMessage()));
        }
    }

    public function requestCorrection($invoiceId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            $reason = (string) $this->request->getPost('reason');
            return $this->jsonResult($this->model()->requestCorrection($this->procurementUser, (int) $invoiceId, $reason));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => 'Correction request failed: ' . $e->getMessage()));
        }
    }

    public function syncFinancePayments()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            return $this->jsonResult($this->model()->syncFinancePaymentStatusesFromErp($this->procurementUser));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => 'Invoice payment sync failed: ' . $e->getMessage()));
        }
    }

    public function paymentEmailPreview($invoiceId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        try {
            return $this->jsonResult($this->model()->getPaymentReceiptEmailPreview($this->procurementUser, (int) $invoiceId));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => $e->getMessage()));
        }
    }

    /**
     * Printable PO-theme invoice document (browser Print → Save as PDF).
     */
    public function document($invoiceId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->response->setStatusCode(403)->setBody('Access denied.');
        }
        try {
            $html = $this->model()->printableDocumentHtml($this->procurementUser, (int) $invoiceId);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setBody('Invoice document error: ' . $e->getMessage());
        }
        if ($html === '') {
            return $this->response->setStatusCode(404)->setBody('Invoice not found.');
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

    public function sendPaymentReceipt($invoiceId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        // #region agent log
        $logPayload = json_encode(array(
            'sessionId' => '784a57',
            'hypothesisId' => 'D',
            'location' => 'ProcurementInvoiceController::sendPaymentReceipt',
            'message' => 'endpoint_hit',
            'data' => array('invoice_id' => (int) $invoiceId),
            'timestamp' => (int) round(microtime(true) * 1000),
        )) . PHP_EOL;
        $root = defined('FCPATH') ? FCPATH : (WRITEPATH . '..' . DIRECTORY_SEPARATOR);
        @file_put_contents($root . 'debug-784a57.log', $logPayload, FILE_APPEND);
        $logFile = (defined('WRITEPATH') ? WRITEPATH : (FCPATH . 'writable' . DIRECTORY_SEPARATOR)) . 'logs' . DIRECTORY_SEPARATOR . 'debug-784a57.log';
        @file_put_contents($logFile, $logPayload, FILE_APPEND);
        // #endregion
        try {
            return $this->jsonResult($this->model()->sendPaymentReceiptToVendor($this->procurementUser, (int) $invoiceId));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => $e->getMessage()));
        }
    }

    public function resendPaymentReceipt($invoiceId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        try {
            return $this->jsonResult($this->model()->resendPaymentReceiptToVendor($this->procurementUser, (int) $invoiceId));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => $e->getMessage()));
        }
    }

    public function paymentMailLog($invoiceId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        try {
            return $this->jsonResult($this->model()->getPaymentAdviceMailLogs($this->procurementUser, (int) $invoiceId));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => $e->getMessage()));
        }
    }

    public function toggleAutoPaymentAdvice($invoiceId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        try {
            $enabled = (int) $this->request->getPost('enabled');
            return $this->jsonResult($this->model()->toggleAutoPaymentAdvice($this->procurementUser, (int) $invoiceId, $enabled === 1));
        } catch (\Throwable $e) {
            return $this->jsonResult(array('success' => false, 'message' => $e->getMessage()));
        }
    }
}
