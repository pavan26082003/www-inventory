<?php

namespace App\Services\finance;

use App\Models\finance\FinanceItemAccountingMappingModel;
use App\Services\Integration\InventoryModuleApiClient;
use Config\ErpIntegration;
use RuntimeException;

/**
 * Finance-owned three-way match: PO ↔ GRN (Inventory API) ↔ Vendor Invoice.
 * PHP 7.4.33 compatible.
 */
class FinanceThreeWayMatchService
{
    /** @var InventoryModuleApiClient */
    protected $inventoryApi;

    /** @var FinanceItemAccountingMappingModel */
    protected $mappings;

    public function __construct(?InventoryModuleApiClient $inventoryApi = null, ?FinanceItemAccountingMappingModel $mappings = null)
    {
        $this->inventoryApi = $inventoryApi ?: new InventoryModuleApiClient();
        $this->mappings = $mappings ?: new FinanceItemAccountingMappingModel();
    }

    /**
     * @param array $invoice Payload/snapshot with brand_id, po_id, total_amount, invoice_type, lines[]
     * @return array{ok:bool,match_status:string,message:string,issues:array,received_qty:float,mapping_gaps:array,snapshots:array}
     */
    public function match(array $invoice): array
    {
        $brandId = (int) ($invoice['brand_id'] ?? $invoice['company_id'] ?? 0);
        $poId = (int) ($invoice['po_id'] ?? $invoice['purchase_order_id'] ?? 0);
        $invoiceAmount = (float) ($invoice['total_amount'] ?? $invoice['invoice_amount'] ?? 0);
        $poAmount = (float) ($invoice['po_total_amount'] ?? $invoice['po_amount'] ?? 0);
        $invoiceType = strtolower(trim((string) ($invoice['invoice_type'] ?? 'final')));
        $paymentStage = strtolower(trim((string) ($invoice['payment_stage'] ?? '')));
        $isAdvance = in_array($invoiceType, array('advance', 'down_payment'), true) || $paymentStage === 'before_delivery';
        $grnReference = trim((string) ($invoice['grn_reference'] ?? ''));
        $issues = array();
        $mappingGaps = array(); // informational only under Option A (never blocks match)
        $snapshots = array();
        $receivedQty = 0.0;

        if ($poId <= 0) {
            $issues[] = 'Purchase order is not linked to this invoice.';
        }
        if ($invoiceAmount <= 0) {
            $issues[] = 'Invoice amount must be greater than zero.';
        }
        if ($poAmount > 0 && $invoiceAmount > ($poAmount * 1.05)) {
            $issues[] = 'Invoice amount exceeds PO total by more than 5%.';
        }

        $lines = array();
        if (!empty($invoice['lines']) && is_array($invoice['lines'])) {
            $lines = $invoice['lines'];
        } elseif (!empty($invoice['items']) && is_array($invoice['items'])) {
            $lines = $invoice['items'];
        }

        foreach ($lines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $sourceItemId = (int) ($line['source_item_id'] ?? $line['item_id'] ?? $line['inventory_item_id'] ?? 0);
            $itemCode = (string) ($line['item_code'] ?? '');
            // Option A: enrich line snapshot with Finance item reference if present.
            // Missing / legacy mapping_required does NOT block three-way match or posting;
            // vouchers use default Purchase / Inventory / Payable / GST ledgers.
            $snap = array(
                'source_item_id' => $sourceItemId,
                'item_code' => $itemCode,
                'item_name' => (string) ($line['item_name'] ?? ''),
                'quantity' => (float) ($line['quantity'] ?? $line['qty'] ?? 0),
                'unit_price' => (float) ($line['unit_price'] ?? $line['rate'] ?? 0),
                'line_amount' => (float) ($line['line_amount'] ?? $line['amount'] ?? 0),
                'uom' => (string) ($line['uom'] ?? ''),
                'mapping_status' => 'not_required',
                'hsn_sac_code' => (string) ($line['hsn_sac_code'] ?? $line['hsn_code'] ?? ''),
            );

            if ($sourceItemId > 0 && $brandId > 0) {
                $map = $this->mappings->findBySource($brandId, $brandId, $sourceItemId);
                if (empty($map)) {
                    $map = $this->mappings->findBySource(1, $brandId, $sourceItemId);
                }
                if (empty($map)) {
                    $snap['mapping_status'] = 'reference_missing';
                    $mappingGaps[] = $itemCode !== '' ? $itemCode : ('item#' . $sourceItemId);
                } else {
                    $rawStatus = strtolower(trim((string) ($map['mapping_status'] ?? 'synced')));
                    if ($rawStatus === 'mapping_required') {
                        $rawStatus = 'synced';
                    }
                    $snap['mapping_status'] = $rawStatus !== '' ? $rawStatus : 'synced';
                    $snap['finance_mapping_id'] = (int) ($map['id'] ?? 0);
                    if ($snap['hsn_sac_code'] === '' && !empty($map['hsn_sac_code'])) {
                        $snap['hsn_sac_code'] = (string) $map['hsn_sac_code'];
                    }
                    if ($snap['uom'] === '' && !empty($map['uom'])) {
                        $snap['uom'] = (string) $map['uom'];
                    }
                }
            }
            $snapshots[] = $snap;
        }

        if (!$isAdvance) {
            $caps = null;
            try {
                $caps = (new FinanceHybridCapabilityService())->resolve(
                    (int) ($invoice['company_id'] ?? $brandId),
                    $brandId
                );
            } catch (\Throwable $e) {
                $caps = array('call_inventory_api' => true, 'skip_grn_when_no_inventory' => false);
            }

            $callInventory = !array_key_exists('call_inventory_api', (array) $caps) || !empty($caps['call_inventory_api']);
            $skipGrnNoInv = !empty($caps['skip_grn_when_no_inventory']);
            $acceptManualGrn = !empty($caps['accept_manual_grn_reference']) || !empty($invoice['skip_grn_check']);

            if ($callInventory && $brandId > 0 && $poId > 0) {
                try {
                    $summary = $this->inventoryApi->summarizePoReceipts($poId, array('brand_id' => $brandId));
                    $receivedQty = (float) ($summary['total_received'] ?? 0);
                } catch (\Throwable $e) {
                    if ($skipGrnNoInv || $acceptManualGrn) {
                        // Inventory unavailable / offline — do not block invoice when manual receipt is allowed.
                        log_message('warning', 'Inventory GRN lookup skipped (hybrid fallback): ' . $e->getMessage());
                    } elseif (ErpIntegration::apiOnly()) {
                        $issues[] = 'Unable to load Inventory GRN receipts via API: ' . $e->getMessage();
                    } else {
                        $issues[] = 'Inventory GRN lookup failed: ' . $e->getMessage();
                    }
                }
            }

            if ($poId > 0 && $receivedQty <= 0 && $grnReference === '') {
                if ($skipGrnNoInv || $acceptManualGrn) {
                    // No Inventory module (or caller waived GRN): accept Procurement/Finance manual receipt path.
                } else {
                    $issues[] = 'No goods have been received in Inventory for this PO yet.';
                }
            }
        }

        // Option A: reference gaps are informational only — do not add to $issues.

        $ok = empty($issues);
        $matchStatus = $ok
            ? ($isAdvance ? 'advance_waived' : 'matched')
            : 'mismatch';

        return array(
            'ok' => $ok,
            'match_status' => $matchStatus,
            'message' => $ok
                ? ($isAdvance ? 'Advance invoice: GRN not required.' : 'Three-way match passed.')
                : implode(' ', $issues),
            'issues' => $issues,
            'received_qty' => $receivedQty,
            'mapping_gaps' => array_values(array_unique($mappingGaps)),
            'reference_notes' => !empty($mappingGaps)
                ? ('Item reference not yet synced for: ' . implode(', ', array_unique($mappingGaps)) . ' (informational; posting uses default ledgers).')
                : '',
            'snapshots' => $snapshots,
            'is_advance' => $isAdvance,
            'api_only' => ErpIntegration::apiOnly(),
            'item_mapping_mode' => 'option_a_reference_only',
        );
    }

    /**
     * Hard-fail helper for callers that must not proceed on mismatch.
     */
    public function assertMatched(array $invoice): array
    {
        $result = $this->match($invoice);
        if (empty($result['ok'])) {
            throw new RuntimeException((string) ($result['message'] ?? 'Three-way match failed.'));
        }
        return $result;
    }
}
