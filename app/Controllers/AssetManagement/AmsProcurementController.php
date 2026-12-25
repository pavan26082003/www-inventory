<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AmsProcurementModel;

/** Single-workspace procurement API for physical and digital assets. */
class AmsProcurementController extends AssetManagementBaseController
{
    protected function canManage()
    {
        return $this->requireAccess() && $this->isAdministrator();
    }

    protected function model()
    {
        return new AmsProcurementModel();
    }

    public function meta()
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () {
            return $this->ok($this->model()->meta($this->moduleUser));
        });
    }

    public function index()
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () {
            return $this->ok($this->model()->listCases($this->moduleUser, array(
                'search' => $this->request->getGet('search'),
                'asset_type' => $this->request->getGet('asset_type'),
                'status' => $this->request->getGet('status'),
                'flow' => $this->request->getGet('flow'),
            )));
        });
    }

    public function show($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $row = $this->model()->findCase((int) $id, $this->moduleUser);
            return $row ? $this->ok($row) : $this->fail('Procurement case not found.', 404);
        });
    }

    public function create()
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () {
            return $this->ok($this->model()->createManual($this->moduleUser, $this->payload()), 'Procurement case created.');
        });
    }

    public function update($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->updateDetails((int) $id, $this->moduleUser, $this->payload()), 'Requirement updated.');
        });
    }

    public function createCaseVendor($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            return $this->ok(
                $this->model()->createCaseVendor((int) $id, $this->moduleUser, $this->payload()),
                'Vendor added to this procurement only.'
            );
        });
    }

    public function attachVendors($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $ids = is_array($payload['vendor_ids'] ?? null) ? $payload['vendor_ids'] : array();
            return $this->ok($this->model()->attachVendors((int) $id, $this->moduleUser, $ids), 'Vendors added to procurement.');
        });
    }

    public function removeVendor($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            return $this->ok($this->model()->removeVendor((int) $id, $this->moduleUser, (int) ($payload['vendor_id'] ?? 0)), 'Vendor removed.');
        });
    }

    public function sendRfq($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->sendRfq((int) $id, $this->moduleUser, $this->payload()), 'RFQ sent to selected vendors.');
        });
    }

    public function addQuotation($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $file = $this->request->getFile('quotation_file');
            return $this->ok($this->model()->addManualQuotation(
                (int) $id,
                $this->moduleUser,
                $this->request->getPost(),
                ($file && $file->isValid()) ? $file : null
            ), 'Vendor quotation recorded.');
        });
    }

    public function selectQuotation($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            return $this->ok($this->model()->selectQuotation((int) $id, $this->moduleUser, (int) ($payload['quotation_id'] ?? 0)), 'Quotation selected.');
        });
    }

    public function requestFinance($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $row = $this->model()->requestFinanceAction((int) $id, $this->moduleUser, $this->payload());
            $local = empty($row['has_finance']);
            return $this->ok(
                $row,
                $local ? 'Confirmed. Attach the bill and store it next.' : 'Request sent to Finance.'
            );
        });
    }

    public function syncFinance($id = 0, $linkId = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id, $linkId) {
            $row = $this->model()->syncFinanceLink((int) $id, $this->moduleUser, (int) $linkId);
            $local = empty($row['has_finance']);
            return $this->ok($row, $local ? 'Approval status refreshed.' : 'Finance status refreshed.');
        });
    }

    public function approveFinanceFallback($id = 0, $linkId = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id, $linkId) {
            $row = $this->model()->approveFinanceFallback((int) $id, $this->moduleUser, (int) $linkId);
            return $this->ok($row, 'Approved in Asset Management.');
        });
    }

    public function createPo($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->ensureDraftPo((int) $id, $this->moduleUser), 'Draft PO created.');
        });
    }

    public function savePo($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->savePo((int) $id, $this->moduleUser, $this->payload()), 'Purchase order updated.');
        });
    }

    public function sendPo($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->sendPoToVendor((int) $id, $this->moduleUser), 'Purchase order emailed to vendor.');
        });
    }

    public function recordPayment($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $file = $this->request->getFile('receipt_file');
            return $this->ok(
                $this->model()->recordPayment((int) $id, $this->moduleUser, $this->request->getPost(), $file),
                'Payment recorded and receipt returned to Finance.'
            );
        });
    }

    public function recordGrn($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $files = array(
                'invoice_file' => $this->request->getFile('invoice_file'),
                'challan_file' => $this->request->getFile('challan_file'),
            );
            return $this->ok($this->model()->recordGrn((int) $id, $this->moduleUser, $this->request->getPost(), $files), 'GRN created and documents tagged to the PO.');
        });
    }

    public function activateDigital($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $files = array(
                'invoice_file' => $this->request->getFile('invoice_file'),
                'receipt_file' => $this->request->getFile('receipt_file'),
            );
            return $this->ok($this->model()->activateDigital((int) $id, $this->moduleUser, $this->request->getPost(), $files), 'Digital purchase and activation recorded.');
        });
    }

    public function uploadDocument($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $file = $this->request->getFile('file');
            return $this->ok($this->model()->uploadDocument((int) $id, $this->moduleUser, (string) $this->request->getPost('doc_type'), $file, array(
                'entity_type' => $this->request->getPost('entity_type') ?: 'procurement',
                'entity_id' => (int) $this->request->getPost('entity_id'),
                'po_id' => (int) $this->request->getPost('po_id'),
                'grn_id' => (int) $this->request->getPost('grn_id'),
                'finance_link_id' => (int) $this->request->getPost('finance_link_id'),
                'return_id' => (int) $this->request->getPost('return_id'),
            )), 'Document uploaded.');
        });
    }

    public function printPo($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        try {
            $html = $this->model()->printablePoHtmlById((int) $id, $this->moduleUser);
            if ($html === '') return $this->response->setStatusCode(404)->setBody('Purchase order not found.');
            return $this->response->setHeader('Content-Type', 'text/html; charset=UTF-8')->setBody($html);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setBody($e->getMessage());
        }
    }

    public function downloadDocument($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        $doc = $this->model()->getDocumentForDownload((int) $id, $this->moduleUser);
        if (!$doc) return $this->fail('Document not found.', 404);
        return $this->response->download((string) $doc['absolute_path'], null)->setFileName((string) $doc['file_name']);
    }

    public function saveWarranty($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $file = $this->request->getFile('file');
            return $this->ok($this->model()->saveWarranty((int) $id, $this->moduleUser, $this->request->getPost(), ($file && $file->isValid()) ? $file : null), 'Warranty / claim record saved.');
        });
    }

    public function createReturn($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $file = $this->request->getFile('evidence_file');
            if (!$file || !$file->isValid()) {
                $file = $this->request->getFile('file');
            }
            return $this->ok($this->model()->createReturn((int) $id, $this->moduleUser, $this->request->getPost(), ($file && $file->isValid()) ? $file : null), 'Physical Purchase Return Note created.');
        });
    }

    public function updateReturn($id = 0, $returnId = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id, $returnId) {
            $file = $this->request->getFile('supporting_file');
            return $this->ok(
                $this->model()->updateReturn(
                    (int) $id,
                    $this->moduleUser,
                    (int) $returnId,
                    $this->request->getPost(),
                    ($file && $file->isValid()) ? $file : null
                ),
                'Purchase return updated.'
            );
        });
    }

    public function sendReturn($id = 0,$returnId = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id,$returnId) {
            return $this->ok($this->model()->sendPrnToVendor((int)$id,$this->moduleUser,(int)$returnId),'PRN emailed to vendor.');
        });
    }

    public function recordReturnedGoods($id = 0,$returnId = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id,$returnId) {
            $file=$this->request->getFile('return_proof');
            return $this->ok(
                $this->model()->recordReturnedGoods((int)$id,$this->moduleUser,(int)$returnId,$this->request->getPost(),($file&&$file->isValid())?$file:null),
                'Returned goods and proof recorded.'
            );
        });
    }

    public function completeRefundFallback($id = 0, $returnId = 0, $financeLinkId = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id, $returnId, $financeLinkId) {
            return $this->ok(
                $this->model()->completeRefundFallback((int) $id, $this->moduleUser, (int) $returnId, (int) $financeLinkId),
                'Refund marked completed in Asset Management.'
            );
        });
    }

    public function settleRefund($id = 0, $returnId = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id, $returnId) {
            return $this->ok(
                $this->model()->settleRefundStandalone((int) $id, $this->moduleUser, (int) $returnId),
                'Refund settled and PRN closed.'
            );
        });
    }

    public function completeRefundReturn($id = 0,$returnId = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id,$returnId) {
            return $this->ok($this->model()->completeRefundPrn((int)$id,$this->moduleUser,(int)$returnId),'Refund completed and PRN closed.');
        });
    }

    public function closeReturn($id = 0, $returnId = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id, $returnId) {
            $payload = $this->payload();
            return $this->ok(
                $this->model()->closePrn((int) $id, $this->moduleUser, (int) $returnId, is_array($payload) ? $payload : array()),
                'PRN closed.'
            );
        });
    }

    public function recordReplacementGrn($id = 0, $returnId = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id, $returnId) {
            $files = array(
                'invoice_file' => $this->request->getFile('invoice_file'),
                'challan_file' => $this->request->getFile('challan_file'),
                'inspection_file' => $this->request->getFile('inspection_file'),
            );
            return $this->ok(
                $this->model()->recordReplacementGrn(
                    (int) $id,
                    $this->moduleUser,
                    (int) $returnId,
                    $this->request->getPost(),
                    $files
                ),
                'Replacement GRN recorded against the PRN.'
            );
        });
    }

    public function printPrn($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        try {
            $html = $this->model()->printablePrnHtmlById((int) $id, $this->moduleUser);
            if ($html === '') return $this->response->setStatusCode(404)->setBody('Purchase Return Note not found.');
            return $this->response->setHeader('Content-Type', 'text/html; charset=UTF-8')->setBody($html);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setBody($e->getMessage());
        }
    }

    public function close($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            return $this->ok($this->model()->closeProcurement((int) $id, $this->moduleUser, (string) ($payload['reason'] ?? '')), 'Procurement closed.');
        });
    }

    public function complete($id = 0)
    {
        if (!$this->canManage()) return $this->deniedJson();
        return $this->safe(function () use ($id) {
            return $this->ok($this->model()->completeProcurement((int) $id, $this->moduleUser), 'Procurement completed.');
        });
    }
}
