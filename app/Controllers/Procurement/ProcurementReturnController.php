<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementReturnModel;
use App\Models\Procurement\ProcurementReturnCaseModel;
use App\Models\Procurement\ProcurementReturnDocumentModel;

class ProcurementReturnController extends ProcurementBaseController
{
    private function model()
    {
        return new ProcurementReturnModel();
    }

    private function caseModel()
    {
        return new ProcurementReturnCaseModel();
    }

    private function docs()
    {
        return new ProcurementReturnDocumentModel();
    }

    private function inputArray()
    {
        $input = $this->request->getPost() ?: array();
        if (empty($input)) {
            $json = $this->request->getJSON(true);
            if (is_array($json)) {
                $input = $json;
            }
        }
        return is_array($input) ? $input : array();
    }

    private function safeJson($callback)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            $result = $callback();

            if (!is_array($result)) {
                $result = array(
                    'success' => false,
                    'message' => 'Invalid server response.'
                );
            }

            return $this->response->setJSON($result);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'success' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    public function sync()
    {
        return $this->safeJson(function () {
            return $this->model()->syncStatus($this->procurementUser);
        });
    }

    public function reviewFromInventory($erpRequestId)
    {
        return $this->safeJson(function () use ($erpRequestId) {
            return $this->model()->reviewInventoryPrn(
                $this->procurementUser,
                (int) $erpRequestId
            );
        });
    }

    public function rejectFromInventory($erpRequestId)
    {
        return $this->safeJson(function () use ($erpRequestId) {
            return $this->model()->rejectInventoryPrn(
                $this->procurementUser,
                (int) $erpRequestId,
                $this->request->getPost('note')
            );
        });
    }

    public function approve($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $input = $this->request->getPost() ?: array();
            if (empty($input)) {
                $json = $this->request->getJSON(true);
                if (is_array($json)) {
                    $input = $json;
                }
            }
            return $this->model()->approvePrn(
                $this->procurementUser,
                (int) $returnId,
                is_array($input) ? $input : array()
            );
        });
    }

    public function rejectLocal($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $note = $this->request->getPost('note');
            if ($note === null || $note === '') {
                $json = $this->request->getJSON(true);
                if (is_array($json) && isset($json['note'])) {
                    $note = $json['note'];
                }
            }
            return $this->model()->rejectLocalPrn(
                $this->procurementUser,
                (int) $returnId,
                $note
            );
        });
    }

    public function createLocal()
    {
        return $this->safeJson(function () {
            $input = $this->request->getPost() ?: array();
            if (empty($input)) {
                $json = $this->request->getJSON(true);
                if (is_array($json)) {
                    $input = $json;
                }
            }
            if (isset($input['items']) && is_string($input['items'])) {
                $decoded = json_decode($input['items'], true);
                if (is_array($decoded)) {
                    $input['items'] = $decoded;
                }
            }
            return $this->model()->createLocalReturnFromPo(
                $this->procurementUser,
                is_array($input) ? $input : array()
            );
        });
    }

    public function poItems($poId)
    {
        return $this->safeJson(function () use ($poId) {
            return $this->model()->poItemsForReturn($this->procurementUser, (int) $poId);
        });
    }

    public function sendVendor($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $input = $this->request->getPost() ?: array();
            if (empty($input)) {
                $json = $this->request->getJSON(true);
                if (is_array($json)) {
                    $input = $json;
                }
            }

            return $this->model()->sendPrnToVendor(
                $this->procurementUser,
                (int) $returnId,
                is_array($input) ? $input : array()
            );
        });
    }

    public function sendInventory($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->model()->sendUpdatedPrnToInventory(
                $this->procurementUser,
                (int) $returnId
            );
        });
    }

    public function sendFinance($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->model()->sendPrnToFinanceSettlement(
                $this->procurementUser,
                (int) $returnId,
                $this->request->getPost() ?: array()
            );
        });
    }

    public function vendorResponse($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $input = $this->request->getPost() ?: array();
            if (empty($input)) {
                $input = $this->request->getJSON(true) ?: array();
            }
            if (!is_array($input)) {
                $input = array();
            }
            $file = $this->request->getFile('document');
            if (!$file || (method_exists($file, 'getError') && $file->getError() === UPLOAD_ERR_NO_FILE)) {
                $file = $this->request->getFile('replacement_document');
            }
            if (!$file || (method_exists($file, 'getError') && $file->getError() === UPLOAD_ERR_NO_FILE)) {
                $file = $this->request->getFile('evidence');
            }
            $cnFile = $this->request->getFile('credit_note_file');
            if ($file && method_exists($file, 'isValid') && $file->isValid()) {
                $input['_document_file'] = $file;
                $input['_evidence_file'] = $file;
            }
            if ($cnFile && method_exists($cnFile, 'isValid') && $cnFile->isValid()) {
                $input['_credit_note_file'] = $cnFile;
            }
            return $this->model()->recordVendorResponse(
                $this->procurementUser,
                (int) $returnId,
                $input
            );
        });
    }

    public function createReplacementInbound($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->model()->createReplacementInboundFromPrn(
                $this->procurementUser,
                (int) $returnId
            );
        });
    }

    public function markVendorReceived($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->model()->markVendorReceivedReturn(
                $this->procurementUser,
                (int) $returnId,
                $this->request->getPost() ?: array()
            );
        });
    }

    public function close($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->model()->closePrn(
                $this->procurementUser,
                (int) $returnId,
                $this->request->getPost('note')
            );
        });
    }

    public function createFromInventory($erpRequestId)
    {
        return $this->reviewFromInventory($erpRequestId);
    }

    public function sendBack($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $input = $this->inputArray();
            return $this->caseModel()->sendBackForCorrection(
                $this->procurementUser,
                (int) $returnId,
                $input['note'] ?? ($input['correction_note'] ?? '')
            );
        });
    }

    public function priorHistory($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->caseModel()->priorHistory($this->procurementUser, (int) $returnId);
        });
    }

    public function recordDispatch($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->caseModel()->recordDispatch($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function recordVendorReceipt($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->caseModel()->recordVendorReceipt($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function saveCreditNote($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->caseModel()->saveCreditNote($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function verifyCreditNote($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->caseModel()->verifyCreditNote($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function listCreditNotes($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->caseModel()->listCreditNotes($this->procurementUser, (int) $returnId);
        });
    }

    public function externalFinance($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->caseModel()->recordExternalFinance($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function replacementAck($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->caseModel()->recordReplacementAck($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function replacementDispatch($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->caseModel()->recordReplacementDispatch($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function replacementReceive($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->caseModel()->recordReplacementReceive($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function timeline($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            return $this->caseModel()->timeline($this->procurementUser, (int) $returnId);
        });
    }

    public function pdf($returnId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $result = $this->caseModel()->prnHtml($this->procurementUser, (int) $returnId);
        if (empty($result['success'])) {
            return $this->response->setStatusCode(404)->setJSON($result);
        }
        $print = $this->request->getGet('print');
        $html = (string) ($result['data']['html'] ?? '');
        if ($print) {
            $html = str_replace('</body>', '<script>window.onload=function(){window.print();}</script></body>', $html);
        }
        return $this->response->setHeader('Content-Type', 'text/html; charset=UTF-8')->setBody($html);
    }

    public function uploadDocument()
    {
        return $this->safeJson(function () {
            $meta = $this->inputArray();
            $file = $this->request->getFile('file');
            if (!$file) {
                $file = $this->request->getFile('document');
            }
            return $this->docs()->uploadAndLink($this->procurementUser, $meta, $file);
        });
    }

    public function listDocuments($entityType, $entityId)
    {
        return $this->safeJson(function () use ($entityType, $entityId) {
            $rows = $this->docs()->listForEntity($this->procurementUser, $entityType, (int) $entityId);
            return array('success' => true, 'data' => array('documents' => $rows));
        });
    }

    public function downloadDocument($documentId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $row = $this->docs()->getDownloadable($this->procurementUser, (int) $documentId);
        if (!$row) {
            return $this->response->setStatusCode(404)->setJSON(array('success' => false, 'message' => 'Document not found.'));
        }
        $basePath = defined('FCPATH') ? rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR : rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $abs = $basePath . str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, ltrim((string) $row['file_path'], '/\\'));
        if (!is_file($abs)) {
            return $this->response->setStatusCode(404)->setJSON(array('success' => false, 'message' => 'File missing on disk.'));
        }
        return $this->response->download($abs, null)->setFileName((string) ($row['original_name'] ?? $row['file_name']));
    }

    public function viewDocument($documentId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $row = $this->docs()->getDownloadable($this->procurementUser, (int) $documentId);
        if (!$row) {
            return $this->response->setStatusCode(404)->setBody('Document not found.');
        }

        $docType = strtolower(trim((string) ($row['document_type'] ?? '')));
        if ($docType === 'purchase_order') {
            $poModel = new \App\Models\Procurement\ProcurementPurchaseOrderModel();
            $html = $poModel->printableDocumentHtmlByPoNo($this->procurementUser, (string) ($row['document_no'] ?? ''));
            if ($html === '') {
                $poId = 0;
                try {
                    $db = \Config\Database::connect();
                    $link = $db->table('proc_pm_document_links')
                        ->where('document_id', (int) $documentId)
                        ->where('entity_type', 'po')
                        ->orderBy('id', 'DESC')
                        ->get(1)
                        ->getRowArray();
                    $poId = (int) ($link['entity_id'] ?? 0);
                } catch (\Throwable $e) {
                }
                if ($poId > 0) {
                    $html = $poModel->printableDocumentHtml($this->procurementUser, $poId);
                }
            }
            if ($html !== '') {
                return $this->response
                    ->setHeader('Content-Type', 'text/html; charset=UTF-8')
                    ->setHeader('Content-Disposition', 'inline; filename="' . str_replace('"', '', (string) ($row['document_no'] ?? 'purchase-order')) . '.html"')
                    ->setBody($html);
            }
        }

        if (in_array($docType, array('vendor_invoice', 'invoice', 'advance_invoice'), true)) {
            $invModel = new \App\Models\Procurement\ProcurementInvoiceModel();
            $html = $invModel->printableDocumentHtmlByInvoiceNo($this->procurementUser, (string) ($row['document_no'] ?? ''));
            if ($html === '') {
                $invoiceId = 0;
                try {
                    $db = \Config\Database::connect();
                    $link = $db->table('proc_pm_document_links')
                        ->where('document_id', (int) $documentId)
                        ->where('entity_type', 'invoice')
                        ->orderBy('id', 'DESC')
                        ->get(1)
                        ->getRowArray();
                    $invoiceId = (int) ($link['entity_id'] ?? 0);
                } catch (\Throwable $e) {
                }
                if ($invoiceId > 0) {
                    $html = $invModel->printableDocumentHtml($this->procurementUser, $invoiceId);
                }
            }
            if ($html !== '') {
                return $this->response
                    ->setHeader('Content-Type', 'text/html; charset=UTF-8')
                    ->setHeader('Content-Disposition', 'inline; filename="' . str_replace('"', '', (string) ($row['document_no'] ?? 'invoice')) . '.html"')
                    ->setBody($html);
            }
        }

        if ($docType === 'advance_payment_receipt') {
            $advanceId = 0;
            try {
                $db = \Config\Database::connect();
                $link = $db->table('proc_pm_document_links')
                    ->where('document_id', (int) $documentId)
                    ->where('entity_type', 'advance_payment')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                $advanceId = (int) ($link['entity_id'] ?? 0);
            } catch (\Throwable $e) {
            }
            if ($advanceId > 0) {
                $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
                $svc = new \App\Services\procurement\ProcurementAdvancePaymentService();
                $doc = $svc->getReceiptDocument($brandId, $advanceId);
                if (!empty($doc['success']) && !empty($doc['html'])) {
                    return $this->response
                        ->setHeader('Content-Type', 'text/html; charset=UTF-8')
                        ->setHeader('Content-Disposition', 'inline; filename="' . str_replace('"', '', (string) ($row['document_no'] ?? 'advance-receipt')) . '.html"')
                        ->setBody((string) $doc['html']);
                }
            }
        }

        $basePath = defined('FCPATH') ? rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR : rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $abs = $basePath . str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, ltrim((string) $row['file_path'], '/\\'));
        if (!is_file($abs)) {
            return $this->response->setStatusCode(404)->setBody('File missing on disk.');
        }
        $mime = trim((string) ($row['mime_type'] ?? ''));
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        if ($mime === '') {
            if ($ext === 'pdf') {
                $mime = 'application/pdf';
            } elseif (in_array($ext, array('html', 'htm'), true)) {
                $mime = 'text/html; charset=UTF-8';
            } elseif (in_array($ext, array('png', 'jpg', 'jpeg', 'gif', 'webp'), true)) {
                $mime = 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext);
            } else {
                $mime = 'application/octet-stream';
            }
        }
        $inline = in_array($ext, array('pdf', 'html', 'htm', 'png', 'jpg', 'jpeg', 'gif', 'webp'), true)
            || stripos($mime, 'pdf') !== false
            || stripos($mime, 'html') !== false
            || stripos($mime, 'image/') === 0;
        if (!$inline) {
            return $this->response->download($abs, null)->setFileName((string) ($row['original_name'] ?? $row['file_name']));
        }
        $body = file_get_contents($abs);
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . str_replace('"', '', (string) ($row['original_name'] ?? $row['file_name'])) . '"')
            ->setBody($body === false ? '' : $body);
    }

    public function vendorAccept($token)
    {
        $method = strtolower((string) $this->request->getMethod());
        if ($method === 'post') {
            $ackFile = $this->request->getFile('acknowledgement');
            if (!$ackFile || (method_exists($ackFile, 'getError') && $ackFile->getError() === UPLOAD_ERR_NO_FILE)) {
                $ackFile = $this->request->getFile('document');
            }
            $cnFile = $this->request->getFile('credit_note');
            if (!$cnFile || (method_exists($cnFile, 'getError') && $cnFile->getError() === UPLOAD_ERR_NO_FILE)) {
                $cnFile = null;
            }
            $result = $this->model()->vendorDecision($token, 'accepted', $ackFile, array(
                'remarks' => (string) ($this->request->getPost('remarks') ?? ''),
                'credit_note_no' => (string) ($this->request->getPost('credit_note_no') ?? ''),
                'credit_note_date' => (string) ($this->request->getPost('credit_note_date') ?? ''),
                'amount' => $this->request->getPost('amount'),
                '_cn_file' => $cnFile,
            ));
            if (empty($result['success']) && !empty($result['data']['needs_upload'])) {
                return $this->vendorAcceptForm($token, (string) ($result['message'] ?? 'Upload required.'));
            }
            return $this->vendorPage($result, 'accepted');
        }

        return $this->vendorAcceptForm($token);
    }

    public function vendorReject($token)
    {
        $method = strtolower((string) $this->request->getMethod());
        if ($method === 'post') {
            $evidence = $this->request->getFile('evidence');
            if (!$evidence || (method_exists($evidence, 'getError') && $evidence->getError() === UPLOAD_ERR_NO_FILE)) {
                $evidence = $this->request->getFile('document');
            }
            $options = array(
                'rejection_reason' => (string) ($this->request->getPost('rejection_reason') ?? ''),
                'rejection_explanation' => (string) ($this->request->getPost('rejection_explanation') ?? ($this->request->getPost('remarks') ?? '')),
                'disputed_item' => (string) ($this->request->getPost('disputed_item') ?? ''),
                'disputed_qty' => $this->request->getPost('disputed_qty'),
                'vendor_contact_person' => (string) ($this->request->getPost('vendor_contact_person') ?? ''),
                'remarks' => (string) ($this->request->getPost('remarks') ?? ''),
                '_evidence_file' => $evidence,
            );
            $result = $this->model()->vendorDecision($token, 'rejected', $evidence, $options);
            if (empty($result['success']) && !empty($result['data']['needs_reject_form'])) {
                return $this->vendorRejectForm($token, (string) ($result['message'] ?? 'Rejection details required.'));
            }
            return $this->vendorPage($result, 'rejected');
        }

        // When dispute workflow is on, require the form; otherwise keep one-click reject.
        $ctx = $this->model()->vendorTokenContext($token);
        $brandId = (int) (($ctx['data']['brand_id'] ?? 0));
        $disputeOn = false;
        try {
            $disputeOn = (new \App\Services\procurement\ProcurementPrnDisputeService())->isEnabled($brandId);
        } catch (\Throwable $e) {
        }
        if ($disputeOn) {
            return $this->vendorRejectForm($token);
        }

        $result = $this->model()->vendorDecision($token, 'rejected');
        return $this->vendorPage($result, 'rejected');
    }

    private function vendorRejectForm($token, $error = '')
    {
        $ctx = $this->model()->vendorTokenContext($token);
        if (empty($ctx['success'])) {
            return $this->vendorPage($ctx, 'rejected');
        }
        $data = $ctx['data'] ?? array();
        if (!empty($data['already_responded'])) {
            return $this->vendorPage(array(
                'success' => true,
                'message' => 'Vendor response is already recorded.',
                'data' => array('return_no' => $data['return_no'] ?? ''),
            ), (string) ($data['vendor_accept_status'] ?? 'rejected'));
        }
        $prnNo = htmlspecialchars((string) ($data['return_no'] ?? ''), ENT_QUOTES, 'UTF-8');
        $poNo = htmlspecialchars((string) ($data['po_no'] ?? ''), ENT_QUOTES, 'UTF-8');
        $vendor = htmlspecialchars((string) ($data['vendor_name'] ?? 'Vendor'), ENT_QUOTES, 'UTF-8');
        $err = trim((string) $error);
        $actionUrl = htmlspecialchars(site_url('procurement/returns/vendor/reject/' . rawurlencode((string) $token)), ENT_QUOTES, 'UTF-8');
        $errorHtml = $err !== ''
            ? '<div style="background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;padding:10px 12px;border-radius:8px;margin:0 0 14px;font-size:14px;">' . htmlspecialchars($err, ENT_QUOTES, 'UTF-8') . '</div>'
            : '';

        return '<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reject PRN ' . $prnNo . '</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:24px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px;max-width:560px;margin:40px auto;box-shadow:0 10px 30px rgba(15,23,42,.08)}
h1{margin:0 0 6px;font-size:22px;color:#dc2626}
.meta{color:#64748b;font-size:14px;margin:0 0 18px;line-height:1.5}
label{display:block;font-size:12px;font-weight:700;color:#475569;margin:0 0 6px}
input,textarea{width:100%;box-sizing:border-box;border:1px solid #cbd5e1;border-radius:8px;padding:10px;font:inherit;margin:0 0 14px;background:#fff}
textarea{min-height:90px;resize:vertical}
.btn{appearance:none;border:0;border-radius:10px;padding:12px 16px;font-weight:800;cursor:pointer;font-size:14px;background:#dc2626;color:#fff}
</style>
</head>
<body>
<div class="card">
<h1>Reject PRN ' . $prnNo . '</h1>
<p class="meta">Vendor: ' . $vendor . '<br>PO: ' . $poNo . '<br>Provide rejection details and evidence. Procurement will review before closing.</p>
' . $errorHtml . '
<form method="post" enctype="multipart/form-data" action="' . $actionUrl . '">
<label for="rejection_reason">Rejection reason *</label>
<input id="rejection_reason" name="rejection_reason" type="text" required>
<label for="rejection_explanation">Detailed explanation *</label>
<textarea id="rejection_explanation" name="rejection_explanation" required></textarea>
<label for="disputed_item">Disputed item *</label>
<input id="disputed_item" name="disputed_item" type="text" required>
<label for="disputed_qty">Disputed quantity *</label>
<input id="disputed_qty" name="disputed_qty" type="number" min="0.01" step="0.01" required>
<label for="vendor_contact_person">Contact person *</label>
<input id="vendor_contact_person" name="vendor_contact_person" type="text" required>
<label for="evidence">Supporting evidence (PDF/image) *</label>
<input id="evidence" name="evidence" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" required>
<label for="remarks">Additional remarks</label>
<textarea id="remarks" name="remarks"></textarea>
<button class="btn" type="submit">Submit rejection</button>
</form>
</div>
</body>
</html>';
    }

    public function disputeThread($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
            $svc = new \App\Services\procurement\ProcurementPrnDisputeService();
            $thread = $svc->getDisputeThread($brandId, (int) $returnId);
            return array('success' => true, 'data' => $thread);
        });
    }

    public function disputeList()
    {
        return $this->safeJson(function () {
            $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
            $svc = new \App\Services\procurement\ProcurementPrnDisputeService();
            if (!$svc->isEnabled($brandId)) {
                return array('success' => false, 'message' => 'PRN dispute workflow is disabled for this brand. Enable wf_prn_dispute_enabled after testing.');
            }
            $rows = $svc->listOpenDisputes($brandId, array(
                'dispute_status' => (string) ($this->request->getGet('dispute_status') ?? ''),
            ));
            return array('success' => true, 'data' => $rows);
        });
    }

    public function disputeAcceptRejection($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $svc = new \App\Services\procurement\ProcurementPrnDisputeService();
            return $svc->acceptVendorRejection($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function disputeRequestClarification($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $svc = new \App\Services\procurement\ProcurementPrnDisputeService();
            return $svc->requestClarification($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function disputeRejection($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $svc = new \App\Services\procurement\ProcurementPrnDisputeService();
            return $svc->disputeRejection($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function disputeNegotiatePartial($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $svc = new \App\Services\procurement\ProcurementPrnDisputeService();
            return $svc->negotiatePartial($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function disputeEscalate($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $svc = new \App\Services\procurement\ProcurementPrnDisputeService();
            return $svc->escalate($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function disputeClassify($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $svc = new \App\Services\procurement\ProcurementPrnDisputeService();
            return $svc->classifyRejection($this->procurementUser, (int) $returnId, $this->inputArray());
        });
    }

    public function disputeVendorClarification($returnId)
    {
        return $this->safeJson(function () use ($returnId) {
            $input = $this->inputArray();
            $file = $this->request->getFile('document');
            if (!$file || (method_exists($file, 'getError') && $file->getError() === UPLOAD_ERR_NO_FILE)) {
                $file = $this->request->getFile('evidence');
            }
            $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
            $svc = new \App\Services\procurement\ProcurementPrnDisputeService();
            return $svc->vendorClarificationReply($brandId, (int) $returnId, $input, $file);
        });
    }

    /**
     * Public vendor clarification reply form (token from email CTA).
     */
    public function vendorClarify($token)
    {
        $svc = new \App\Services\procurement\ProcurementPrnDisputeService();
        if (strtolower((string) $this->request->getMethod()) === 'post') {
            $input = $this->inputArray();
            $file = $this->request->getFile('evidence');
            if (!$file || (method_exists($file, 'getError') && $file->getError() === UPLOAD_ERR_NO_FILE)) {
                $file = $this->request->getFile('document');
            }
            $result = $svc->vendorClarificationReplyByToken($token, $input, $file);
            if (empty($result['success'])) {
                return $this->vendorClarifyForm($token, (string) ($result['message'] ?? 'Unable to submit clarification.'));
            }
            return $this->vendorPage($result, 'clarified');
        }
        return $this->vendorClarifyForm($token);
    }

    private function vendorClarifyForm($token, $error = '')
    {
        $svc = new \App\Services\procurement\ProcurementPrnDisputeService();
        $ctx = $svc->getClarifyContextByToken($token);
        if (empty($ctx['success'])) {
            return $this->vendorPage($ctx, 'clarified');
        }
        $data = $ctx['data'] ?? array();
        $prnNo = htmlspecialchars((string) ($data['return_no'] ?? ''), ENT_QUOTES, 'UTF-8');
        $poNo = htmlspecialchars((string) ($data['po_no'] ?? ''), ENT_QUOTES, 'UTF-8');
        $vendor = htmlspecialchars((string) ($data['vendor_name'] ?? 'Vendor'), ENT_QUOTES, 'UTF-8');
        $ask = htmlspecialchars((string) ($data['procurement_message'] ?? ''), ENT_QUOTES, 'UTF-8');
        $err = trim((string) $error);
        $actionUrl = htmlspecialchars(site_url('procurement/returns/vendor/clarify/' . rawurlencode((string) $token)), ENT_QUOTES, 'UTF-8');
        $errorHtml = $err !== ''
            ? '<div style="background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;padding:10px 12px;border-radius:8px;margin:0 0 14px;font-size:14px;">' . htmlspecialchars($err, ENT_QUOTES, 'UTF-8') . '</div>'
            : '';
        $askHtml = $ask !== ''
            ? '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin:0 0 16px;white-space:pre-wrap;font-size:14px;"><div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.04em;margin-bottom:6px;">Procurement asked</div>' . $ask . '</div>'
            : '';

        return '<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Clarify PRN ' . $prnNo . '</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:24px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px;max-width:560px;margin:40px auto;box-shadow:0 10px 30px rgba(15,23,42,.08)}
h1{margin:0 0 6px;font-size:22px;color:#25346f}
.meta{color:#64748b;font-size:14px;margin:0 0 18px;line-height:1.5}
label{display:block;font-size:12px;font-weight:700;color:#475569;margin:0 0 6px}
input,textarea{width:100%;box-sizing:border-box;border:1px solid #cbd5e1;border-radius:8px;padding:10px;font:inherit;margin:0 0 14px;background:#fff}
textarea{min-height:110px;resize:vertical}
.btn{appearance:none;border:0;border-radius:10px;padding:12px 16px;font-weight:800;cursor:pointer;font-size:14px;background:#25346f;color:#fff}
</style>
</head>
<body>
<div class="card">
<h1>Clarify PRN ' . $prnNo . '</h1>
<p class="meta">Vendor: ' . $vendor . '<br>PO: ' . $poNo . '<br>Reply with the details Procurement requested. Your answer returns the dispute to Procurement review.</p>
' . $errorHtml . $askHtml . '
<form method="post" enctype="multipart/form-data" action="' . $actionUrl . '">
<label for="message">Your clarification *</label>
<textarea id="message" name="message" required placeholder="Explain why the rejection stands, or provide missing evidence details…"></textarea>
<label for="evidence">Supporting evidence (optional)</label>
<input id="evidence" name="evidence" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx">
<button class="btn" type="submit">Submit clarification</button>
</form>
</div>
</body>
</html>';
    }

    private function vendorAcceptForm($token, $error = '')
    {
        $ctx = $this->model()->vendorTokenContext($token);
        if (empty($ctx['success'])) {
            return $this->vendorPage($ctx, 'accepted');
        }
        $data = $ctx['data'] ?? array();
        $prnNo = htmlspecialchars((string) ($data['return_no'] ?? ''), ENT_QUOTES, 'UTF-8');
        $poNo = htmlspecialchars((string) ($data['po_no'] ?? ''), ENT_QUOTES, 'UTF-8');
        $vendor = htmlspecialchars((string) ($data['vendor_name'] ?? 'Vendor'), ENT_QUOTES, 'UTF-8');
        $action = htmlspecialchars((string) ($data['expected_resolution'] ?: ($data['return_type'] ?? 'return')), ENT_QUOTES, 'UTF-8');
        $err = trim((string) $error);
        $actionUrl = htmlspecialchars(site_url('procurement/returns/vendor/accept/' . rawurlencode((string) $token)), ENT_QUOTES, 'UTF-8');
        $rejectUrl = htmlspecialchars(site_url('procurement/returns/vendor/reject/' . rawurlencode((string) $token)), ENT_QUOTES, 'UTF-8');
        $isRepl = !empty($data['is_replacement']);
        $defaultAmt = htmlspecialchars((string) ($data['return_value'] ?? ''), ENT_QUOTES, 'UTF-8');

        if (!empty($data['already_responded'])) {
            return $this->vendorPage(array(
                'success' => true,
                'message' => 'Vendor response is already recorded.',
                'data' => array('return_no' => $data['return_no'] ?? ''),
            ), (string) ($data['vendor_accept_status'] ?? 'accepted'));
        }

        $errorHtml = $err !== ''
            ? '<div style="background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;padding:10px 12px;border-radius:8px;margin:0 0 14px;font-size:14px;">' . htmlspecialchars($err, ENT_QUOTES, 'UTF-8') . '</div>'
            : '';

        if ($isRepl) {
            $uploadFields =
                '<label for="acknowledgement">Acknowledgement document (PDF) *</label>
<input id="acknowledgement" name="acknowledgement" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" required>
<p class="hint">Stored in vendor activity. PRN + acknowledgement are sent to Inventory automatically.</p>';
            $heading = 'Accept replacement PRN';
            $submitLabel = 'Submit acknowledgement';
        } else {
            $uploadFields =
                '<label for="acknowledgement">Acknowledgement document (PDF) *</label>
<input id="acknowledgement" name="acknowledgement" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" required>
<p class="hint">Stored in vendor activity with this acceptance.</p>
<label for="credit_note_no">Credit note number *</label>
<input id="credit_note_no" name="credit_note_no" type="text" required placeholder="CN number">
<label for="credit_note_date">Credit note date</label>
<input id="credit_note_date" name="credit_note_date" type="date" value="' . htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') . '">
<label for="amount">Credit note amount</label>
<input id="amount" name="amount" type="number" min="0" step="0.01" value="' . $defaultAmt . '">
<label for="credit_note">Credit note document (PDF) *</label>
<input id="credit_note" name="credit_note" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" required>
<p class="hint">Acknowledgement + credit note are stored in vendor activity. PRN + CN are sent to Inventory and Finance automatically.</p>';
            $heading = 'Accept return PRN';
            $submitLabel = 'Submit &amp; accept';
        }

        return '<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Accept PRN ' . $prnNo . '</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:24px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px;max-width:560px;margin:40px auto;box-shadow:0 10px 30px rgba(15,23,42,.08)}
h1{margin:0 0 6px;font-size:22px;color:#16a34a}
.meta{color:#64748b;font-size:14px;margin:0 0 18px;line-height:1.5}
label{display:block;font-size:12px;font-weight:700;color:#475569;margin:0 0 6px}
input[type=file],input[type=text],input[type=date],input[type=number],textarea{width:100%;box-sizing:border-box;border:1px solid #cbd5e1;border-radius:8px;padding:10px;font:inherit;margin:0 0 14px;background:#fff}
textarea{min-height:80px;resize:vertical}
.hint{color:#64748b;font-size:12px;margin:-8px 0 14px}
.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:8px}
.btn{appearance:none;border:0;border-radius:10px;padding:12px 16px;font-weight:800;cursor:pointer;font-size:14px}
.btn-primary{background:#16a34a;color:#fff}
.btn-ghost{background:#fff;color:#dc2626;border:1px solid #fecaca;text-decoration:none;display:inline-block}
</style>
</head>
<body>
<div class="card">
<h1>' . $heading . '</h1>
<p class="meta"><b>PRN:</b> ' . $prnNo . ($poNo !== '' ? '<br><b>PO:</b> ' . $poNo : '') . '<br><b>Vendor:</b> ' . $vendor . '<br><b>Required action:</b> ' . $action . '</p>
' . $errorHtml . '
<form method="post" action="' . $actionUrl . '" enctype="multipart/form-data">
' . $uploadFields . '
<label for="remarks">Remarks (optional)</label>
<textarea id="remarks" name="remarks" placeholder="Optional note"></textarea>
<div class="actions">
<button class="btn btn-primary" type="submit">' . $submitLabel . '</button>
<a class="btn btn-ghost" href="' . $rejectUrl . '">Reject PRN instead</a>
</div>
</form>
</div>
</body>
</html>';
    }

    private function vendorPage($result, $decision)
    {
        $ok = !empty($result['success']);
        $title = $ok
            ? ($decision === 'clarified' ? 'Clarification submitted' : ('PRN ' . ucfirst($decision)))
            : 'Invalid PRN Link';
        $message = isset($result['message']) ? $result['message'] : 'Unable to update PRN.';
        $prnNo = isset($result['data']['return_no']) ? $result['data']['return_no'] : '';
        $color = !$ok ? '#334155' : ($decision === 'accepted' || $decision === 'clarified' ? '#16a34a' : '#dc2626');

        return '<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>
<style>body{font-family:Arial,Helvetica,sans-serif;background:#f8fafc;color:#0f172a;display:grid;place-items:center;min-height:100vh;margin:0}.card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;max-width:480px;box-shadow:0 10px 30px rgba(15,23,42,.08)}h1{margin:0 0 8px;color:' . $color . '}p{line-height:1.6;color:#475569}</style>
</head>
<body><div class="card"><h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>' . ($prnNo !== '' ? '<p><b>PRN:</b> ' . htmlspecialchars($prnNo, ENT_QUOTES, 'UTF-8') . '</p>' : '') . '</div></body></html>';
    }
}
