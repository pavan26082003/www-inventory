<?php

namespace App\Services\finance;

/**
 * PO / GRN / Invoice compare display from Finance voucher intake + item snapshots only.
 * PHP 7.4 compatible.
 */
class FinanceVoucherMatchDisplayService
{
    /** @var FinanceThreeWayMatchService */
    protected $matcher;

    /** @var FinanceVoucherItemSnapshotService */
    protected $snapshots;

    public function __construct(
        FinanceThreeWayMatchService $matcher = null,
        FinanceVoucherItemSnapshotService $snapshots = null
    ) {
        $this->matcher = $matcher ?: new FinanceThreeWayMatchService();
        $this->snapshots = $snapshots ?: new FinanceVoucherItemSnapshotService();
    }

    /**
     * @return array{success:bool,match:array,display_rows:array,summary:array}
     */
    public function buildForVoucher(int $companyId, array $voucher, array $itemLines = null): array
    {
        $companyId = (int) $companyId;
        $voucherId = (int) ($voucher['id'] ?? 0);
        if ($itemLines === null && $voucherId > 0) {
            $itemLines = $this->snapshots->listForVoucher($companyId, $voucherId);
        }
        if (!is_array($itemLines)) {
            $itemLines = array();
        }

        $invoicePayload = array(
            'company_id' => $companyId,
            'brand_id' => (int) ($voucher['brand_id'] ?? $companyId),
            'po_id' => (int) ($voucher['po_id'] ?? 0),
            'po_reference' => (string) ($voucher['po_reference'] ?? ''),
            'grn_reference' => (string) ($voucher['grn_reference'] ?? ''),
            'total_amount' => (float) ($voucher['amount'] ?? $voucher['total_debit'] ?? 0),
            'po_total_amount' => (float) ($voucher['po_total_amount'] ?? 0),
            'invoice_type' => (string) ($voucher['invoice_type'] ?? 'final'),
            'lines' => $this->itemLinesToMatchLines($itemLines),
        );

        $match = $this->matcher->match($invoicePayload);
        $displayRows = $this->buildDisplayRows($voucher, $itemLines, $match);

        $summary = array(
            'po_reference' => (string) ($voucher['po_reference'] ?? ''),
            'po_id' => (int) ($voucher['po_id'] ?? 0),
            'grn_reference' => (string) ($voucher['grn_reference'] ?? ''),
            'invoice_amount' => round((float) ($voucher['amount'] ?? 0), 2),
            'po_total_amount' => round((float) ($voucher['po_total_amount'] ?? 0), 2),
            'received_qty' => round((float) ($match['received_qty'] ?? 0), 4),
            'match_status' => (string) ($match['match_status'] ?? 'unknown'),
            'ok' => !empty($match['ok']),
            'message' => (string) ($match['message'] ?? ''),
        );

        return array(
            'success' => true,
            'match' => $match,
            'display_rows' => $displayRows,
            'summary' => $summary,
            'rule' => 'Finance-owned intake only. PO/GRN quantities from voucher snapshots + Inventory API summary when linked.',
        );
    }

    /**
     * @param array<int,array<string,mixed>> $itemLines
     * @return array<int,array<string,mixed>>
     */
    protected function itemLinesToMatchLines(array $itemLines): array
    {
        $out = array();
        foreach ($itemLines as $line) {
            $out[] = array(
                'source_item_id' => (int) ($line['source_item_id'] ?? 0),
                'item_code' => (string) ($line['item_code'] ?? ''),
                'item_name' => (string) ($line['item_name'] ?? ''),
                'quantity' => (float) ($line['quantity'] ?? 0),
                'unit_price' => (float) ($line['unit_rate'] ?? 0),
                'line_amount' => (float) ($line['line_amount'] ?? 0),
                'uom' => (string) ($line['uom'] ?? ''),
                'hsn_sac_code' => (string) ($line['hsn_sac_code'] ?? ''),
            );
        }
        return $out;
    }

    /**
     * @param array<int,array<string,mixed>> $itemLines
     * @param array<string,mixed> $match
     * @return array<int,array<string,mixed>>
     */
    protected function buildDisplayRows(array $voucher, array $itemLines, array $match): array
    {
        $receivedQty = round((float) ($match['received_qty'] ?? 0), 4);
        $rows = array();

        if (empty($itemLines)) {
            $rows[] = array(
                'Item' => '(Header level)',
                'PO Ref' => (string) ($voucher['po_reference'] ?? '—'),
                'GRN Ref' => (string) ($voucher['grn_reference'] ?? '—'),
                'PO Qty' => '—',
                'GRN Qty' => $receivedQty > 0 ? number_format($receivedQty, 4, '.', '') : '—',
                'Inv Qty' => '—',
                'Inv Amount' => number_format((float) ($voucher['amount'] ?? 0), 2, '.', ''),
                'Match' => !empty($match['ok']) ? 'OK' : 'Check',
            );
            return $rows;
        }

        foreach ($itemLines as $idx => $line) {
            $poQty = isset($line['po_qty']) ? (float) $line['po_qty'] : null;
            $grnQty = isset($line['grn_qty']) ? (float) $line['grn_qty'] : null;
            $invQty = (float) ($line['quantity'] ?? 0);
            $lineOk = true;
            if ($poQty !== null && $poQty > 0 && $invQty > $poQty + 0.0001) {
                $lineOk = false;
            }
            if ($grnQty !== null && $grnQty > 0 && $invQty > $grnQty + 0.0001) {
                $lineOk = false;
            }

            $rows[] = array(
                'Line' => (string) ($line['line_no'] ?? ($idx + 1)),
                'Item' => trim((string) ($line['item_code'] ?? '') . ' ' . (string) ($line['item_name'] ?? '')),
                'PO Ref' => (string) ($line['po_reference'] ?? $voucher['po_reference'] ?? '—'),
                'GRN Ref' => (string) ($line['grn_reference'] ?? $voucher['grn_reference'] ?? '—'),
                'PO Qty' => $poQty !== null ? number_format($poQty, 4, '.', '') : '—',
                'GRN Qty' => $grnQty !== null ? number_format($grnQty, 4, '.', '') : ($receivedQty > 0 && count($itemLines) === 1 ? number_format($receivedQty, 4, '.', '') : '—'),
                'Inv Qty' => number_format($invQty, 4, '.', ''),
                'Inv Amount' => number_format((float) ($line['line_amount'] ?? 0), 2, '.', ''),
                'Mapping' => (string) ($line['mapping_status'] ?? 'not_required'),
                'Match' => $lineOk && !empty($match['ok']) ? 'OK' : 'Check',
            );
        }

        return $rows;
    }
}
