<?php

namespace App\Services\Dms;

/**
 * Thin module-facing helpers that wrap ModuleDocumentStorageRouter.
 * Call from finalize/post/approve hooks only — never from UI buttons.
 *
 * DMS enabled  → DMS stores under files/user/{userId}/{brand}/DMS/docs/...
 * DMS disabled → module local path under files/user/{userId}/{brand}/{module}/...
 * PHP 7.4 compatible.
 */
class ModuleDmsAutoSync
{
    /** @var ModuleDocumentStorageRouter */
    protected $router;

    public function __construct()
    {
        $this->router = new ModuleDocumentStorageRouter();
    }

    /**
     * @param array $input
     * @return array
     */
    public function syncFinalDocument(array $input)
    {
        return $this->router->storeDocument($input);
    }

    /**
     * Finance posted voucher → optional DMS archive of voucher summary HTML/PDF.
     *
     * @param array $voucher
     * @param int $actorUserId
     * @return array
     */
    public function syncFinanceVoucher(array $voucher, $actorUserId = 0)
    {
        $companyId = (int) ($voucher['company_id'] ?? $voucher['brand_id'] ?? 0);
        $voucherId = (int) ($voucher['id'] ?? $voucher['voucher_id'] ?? 0);
        $voucherNo = trim((string) ($voucher['voucher_no'] ?? ('VCH-' . $voucherId)));
        if ($companyId <= 0 || $voucherId <= 0) {
            return array('success' => true, 'sync_status' => 'not_applicable', 'dms_sync_status' => 'not_applicable', 'message' => 'Invalid voucher.');
        }

        $html = $this->simpleVoucherHtml($voucher);
        return $this->router->storeDocument(array(
            'company_id' => $companyId,
            'brand_id' => $companyId,
            'source_module' => 'Finance',
            'source_record_type' => 'Voucher',
            'source_record_id' => (string) $voucherId,
            'source_record_number' => $voucherNo,
            'document_type' => 'Journal Voucher',
            'title' => 'Voucher ' . $voucherNo,
            'classification' => 'Internal',
            'generated_by' => (int) $actorUserId,
            'html_content' => $html,
            'metadata' => array(
                'voucher_type' => (string) ($voucher['voucher_type'] ?? ''),
                'status' => (string) ($voucher['status'] ?? ''),
            ),
            'force_new_version' => !empty($voucher['dms_document_id']),
        ));
    }

    /**
     * Procurement finalized PO.
     *
     * @param array $po
     * @param int $actorUserId
     * @return array
     */
    public function syncProcurementPo(array $po, $actorUserId = 0)
    {
        $companyId = (int) ($po['brand_id'] ?? $po['company_id'] ?? 0);
        $poId = (int) ($po['id'] ?? $po['po_id'] ?? 0);
        $poNo = trim((string) ($po['po_no'] ?? $po['purchase_order_no'] ?? ('PO-' . $poId)));
        if ($companyId <= 0 || $poId <= 0) {
            return array('success' => true, 'sync_status' => 'not_applicable', 'dms_sync_status' => 'not_applicable', 'message' => 'Invalid PO.');
        }

        $html = '<h1>Purchase Order ' . htmlspecialchars($poNo, ENT_QUOTES, 'UTF-8') . '</h1>'
            . '<p>Vendor: ' . htmlspecialchars((string) ($po['vendor_name'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>Status: ' . htmlspecialchars((string) ($po['status'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>Generated automatically on PO finalize for DMS archival when DMS is enabled.</p>';

        return $this->router->storeDocument(array(
            'company_id' => $companyId,
            'brand_id' => $companyId,
            'source_module' => 'Procurement',
            'source_record_type' => 'Purchase Order',
            'source_record_id' => (string) $poId,
            'source_record_number' => $poNo,
            'document_type' => 'Purchase Order',
            'title' => 'Purchase Order ' . $poNo,
            'classification' => 'Internal',
            'generated_by' => (int) $actorUserId,
            'html_content' => $html,
            'file_path' => (string) ($po['file_path'] ?? ''),
            'allowed_modules' => array('Finance', 'Inventory'),
            'target_module' => 'Finance',
            'force_new_version' => !empty($po['dms_document_id']),
        ));
    }

    /**
     * Inventory GRN / challan style document.
     *
     * @param array $row
     * @param int $actorUserId
     * @return array
     */
    public function syncInventoryDocument(array $row, $actorUserId = 0)
    {
        $companyId = (int) ($row['brand_id'] ?? $row['company_id'] ?? 0);
        $recordId = (string) ($row['id'] ?? $row['record_id'] ?? '');
        $recordNo = trim((string) ($row['document_no'] ?? $row['grn_no'] ?? ('INV-' . $recordId)));
        $docType = trim((string) ($row['document_type'] ?? 'GRN'));
        if ($companyId <= 0 || $recordId === '') {
            return array('success' => true, 'sync_status' => 'not_applicable', 'dms_sync_status' => 'not_applicable', 'message' => 'Invalid inventory document.');
        }

        $html = '<h1>' . htmlspecialchars($docType . ' ' . $recordNo, ENT_QUOTES, 'UTF-8') . '</h1>'
            . '<p>' . htmlspecialchars((string) ($row['summary'] ?? 'Inventory document'), ENT_QUOTES, 'UTF-8') . '</p>';

        return $this->router->storeDocument(array(
            'company_id' => $companyId,
            'source_module' => 'Inventory',
            'source_record_type' => (string) ($row['record_type'] ?? $docType),
            'source_record_id' => $recordId,
            'source_record_number' => $recordNo,
            'document_type' => $docType,
            'title' => $docType . ' ' . $recordNo,
            'html_content' => !empty($row['html_content']) ? (string) $row['html_content'] : $html,
            'file_path' => (string) ($row['file_path'] ?? ''),
            'generated_by' => (int) $actorUserId,
        ));
    }

    /**
     * Asset Management attachment/finalize.
     *
     * @param array $row
     * @param int $actorUserId
     * @return array
     */
    public function syncAssetDocument(array $row, $actorUserId = 0)
    {
        $companyId = (int) ($row['brand_id'] ?? $row['company_id'] ?? 0);
        $assetId = (string) ($row['asset_id'] ?? $row['id'] ?? '');
        $docType = trim((string) ($row['document_type'] ?? 'Asset Document'));
        if ($companyId <= 0 || $assetId === '') {
            return array('success' => true, 'sync_status' => 'not_applicable', 'dms_sync_status' => 'not_applicable', 'message' => 'Invalid asset document.');
        }
        return $this->router->storeDocument(array(
            'company_id' => $companyId,
            'source_module' => 'AMSERP',
            'source_record_type' => 'Asset',
            'source_record_id' => $assetId,
            'source_record_number' => (string) ($row['asset_no'] ?? ('AST-' . $assetId)),
            'document_type' => $docType,
            'title' => (string) ($row['title'] ?? ($docType . ' - ' . $assetId)),
            'file_path' => (string) ($row['file_path'] ?? ''),
            'html_content' => (string) ($row['html_content'] ?? ''),
            'base64_file' => (string) ($row['base64_file'] ?? ''),
            'generated_by' => (int) $actorUserId,
            'classification' => (string) ($row['classification'] ?? 'Internal'),
        ));
    }

    /**
     * IT / non-ERP source system documents.
     *
     * @param array $row
     * @param int $actorUserId
     * @return array
     */
    public function syncItDocument(array $row, $actorUserId = 0)
    {
        $companyId = (int) ($row['brand_id'] ?? $row['company_id'] ?? 0);
        $recordId = (string) ($row['record_id'] ?? $row['id'] ?? '');
        if ($companyId <= 0) {
            return array('success' => true, 'sync_status' => 'not_applicable', 'dms_sync_status' => 'not_applicable', 'message' => 'Invalid IT document.');
        }
        return $this->router->storeDocument(array(
            'company_id' => $companyId,
            'source_module' => 'IT',
            'source_record_type' => (string) ($row['record_type'] ?? 'IT Document'),
            'source_record_id' => $recordId !== '' ? $recordId : ('IT-' . time()),
            'source_record_number' => (string) ($row['record_no'] ?? $recordId),
            'document_type' => (string) ($row['document_type'] ?? 'IT Document'),
            'title' => (string) ($row['title'] ?? 'IT Document'),
            'file_path' => (string) ($row['file_path'] ?? ''),
            'html_content' => (string) ($row['html_content'] ?? ''),
            'base64_file' => (string) ($row['base64_file'] ?? ''),
            'generated_by' => (int) $actorUserId,
            'document_scope' => (string) ($row['document_scope'] ?? 'company'),
            'source_type' => 'IT',
        ));
    }

    /**
     * @param array $voucher
     * @return string
     */
    protected function simpleVoucherHtml(array $voucher)
    {
        $no = htmlspecialchars((string) ($voucher['voucher_no'] ?? ''), ENT_QUOTES, 'UTF-8');
        $type = htmlspecialchars((string) ($voucher['voucher_type'] ?? ''), ENT_QUOTES, 'UTF-8');
        $date = htmlspecialchars((string) ($voucher['voucher_date'] ?? $voucher['date'] ?? ''), ENT_QUOTES, 'UTF-8');
        $narration = htmlspecialchars((string) ($voucher['narration'] ?? $voucher['remarks'] ?? ''), ENT_QUOTES, 'UTF-8');
        $linesHtml = '';
        $lines = isset($voucher['lines']) && is_array($voucher['lines']) ? $voucher['lines'] : array();
        foreach ($lines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $linesHtml .= '<tr><td>' . htmlspecialchars((string) ($line['account_name'] ?? $line['account_code'] ?? ''), ENT_QUOTES, 'UTF-8')
                . '</td><td>' . htmlspecialchars((string) ($line['debit'] ?? '0'), ENT_QUOTES, 'UTF-8')
                . '</td><td>' . htmlspecialchars((string) ($line['credit'] ?? '0'), ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        return '<h1>Voucher ' . $no . '</h1><p>Type: ' . $type . '</p><p>Date: ' . $date . '</p><p>' . $narration
            . '</p><table border="1" cellpadding="6" cellspacing="0"><thead><tr><th>Account</th><th>Debit</th><th>Credit</th></tr></thead><tbody>'
            . $linesHtml . '</tbody></table>';
    }
}
