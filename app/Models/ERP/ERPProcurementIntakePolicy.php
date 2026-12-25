<?php

namespace App\Models\ERP;

/**
 * Universal ERP request routing rules for Procurement intake.
 *
 * erp_requests / erp_module_integration_requests are shared across
 * inventory, sales, finance, projects, production, etc. Procurement only
 * reads rows where target_module = procurement and the request matches
 * purchase-intake or return-intake policy below.
 *
 * PHP 7.4.33 compatible.
 */
class ERPProcurementIntakePolicy
{
    /**
     * Purchase / sourcing intake (Incoming Requests → sourcing workspace).
     */
    public function purchaseIntakeRequestTypes(): array
    {
        return array(
            'purchase_request',
            'reorder_purchase_request',
            'shortage_to_procurement',
            'stock_request_to_procurement',
            'inventory_purchase_request',
            'inventory_stock_request',
            'inventory_shortage_request',
            'material_purchase',
            'production_material_request',
            'project_material_request',
            'sales_procurement_request',
        );
    }

    public function purchaseIntakeRequestCategories(): array
    {
        return array(
            'material_purchase',
            'planning_reorder',
            'production_material',
            'project_material',
            'vendor_sourcing',
        );
    }

    public function purchaseIntakeRequestKeys(): array
    {
        return array(
            'inventory.purchase_request.procurement_requested',
            'inventory.shortage.procurement_requested',
            'inventory.stock_request.procurement_requested',
            'inventory.pr.procurement_requested',
            'purchase_suggestions',
            'procurement.purchase_intake',
            'sales.purchase_request.procurement_requested',
            'production.material_request.procurement_requested',
            'project.material_request.procurement_requested',
            'finance.purchase_request.procurement_requested',
        );
    }

    public function purchaseIntakeReferenceTypes(): array
    {
        return array(
            'purchase_request',
            'stock_request',
            'erp_request',
            'inventory_purchase_request',
            'inventory_purchase_suggestion',
            'inventory_purchase_suggestions',
            'procurement_incoming_request',
            'material_purchase',
        );
    }

    /**
     * Return / PRN intake (Purchase Returns workspace — not sourcing).
     */
    public function returnIntakeRequestTypes(): array
    {
        return array(
            'purchase_return_request',
            'purchase_return',
            'purchase_return_note',
            'inventory_purchase_return_note',
            'inventory_prn_to_procurement',
            'purchase_return_note_to_procurement',
            'supplier_replacement_prn',
            'inventory_replacement_prn',
        );
    }

    public function returnIntakeRequestKeys(): array
    {
        return array(
            'inventory.purchase_return_request.procurement_requested',
            'inventory.purchase_return.procurement_requested',
            'inventory.purchase_return_note.procurement_requested',
            'inventory.prn.procurement_requested',
            'procurement.return_intake',
        );
    }

    public function returnIntakeReferenceTypes(): array
    {
        return array(
            'purchase_return_request',
            'purchase_return',
            'purchase_return_note',
            'procurement_purchase_return_request',
        );
    }

    public function pendingMirStatuses(): array
    {
        return array('pending', 'processing', 'submitted');
    }

    public function isPurchaseIntakeRow(array $requestRow, array $mirRow = array()): bool
    {
        $requestType = strtolower(trim((string) ($requestRow['request_type'] ?? '')));
        $category = strtolower(trim((string) ($requestRow['request_category'] ?? '')));
        $requestKey = strtolower(trim((string) ($mirRow['request_key'] ?? '')));
        $referenceType = strtolower(trim((string) ($mirRow['reference_type'] ?? ($requestRow['source_reference_type'] ?? ''))));

        if ($this->isReturnIntakeRow($requestRow, $mirRow)) {
            return false;
        }

        if (in_array($requestType, $this->normalizeList($this->purchaseIntakeRequestTypes()), true)) {
            return true;
        }

        if ($category !== '' && in_array($category, $this->normalizeList($this->purchaseIntakeRequestCategories()), true)) {
            return true;
        }

        if ($requestKey !== '' && in_array($requestKey, $this->normalizeList($this->purchaseIntakeRequestKeys()), true)) {
            return true;
        }

        if ($referenceType !== '' && in_array($referenceType, $this->normalizeList($this->purchaseIntakeReferenceTypes()), true)) {
            return true;
        }

        return false;
    }

    public function isReturnIntakeRow(array $requestRow, array $mirRow = array()): bool
    {
        $requestType = strtolower(trim((string) ($requestRow['request_type'] ?? '')));
        $requestKey = strtolower(trim((string) ($mirRow['request_key'] ?? '')));
        $referenceType = strtolower(trim((string) ($mirRow['reference_type'] ?? ($requestRow['source_reference_type'] ?? ''))));

        if (in_array($requestType, $this->normalizeList($this->returnIntakeRequestTypes()), true)) {
            return true;
        }

        if ($requestKey !== '' && in_array($requestKey, $this->normalizeList($this->returnIntakeRequestKeys()), true)) {
            return true;
        }

        if ($referenceType !== '' && in_array($referenceType, $this->normalizeList($this->returnIntakeReferenceTypes()), true)) {
            return true;
        }

        return false;
    }

    public function decodeResponsePayload(array $requestRow, array $mirRow = array()): array
    {
        $payload = $this->decodeJson($requestRow['response_payload_json'] ?? '');
        if (!empty($payload)) {
            return $payload;
        }

        return $this->decodeJson($mirRow['integration_response_json'] ?? ($mirRow['response_json'] ?? ''));
    }

    public function procurementBridgeStatus(array $requestRow, array $mirRow = array()): string
    {
        $targetModule = strtolower(trim((string) ($requestRow['target_module'] ?? '')));
        if ($targetModule !== 'procurement') {
            return '';
        }

        $response = $this->decodeResponsePayload($requestRow, $mirRow);
        $procStatus = strtolower(trim((string) ($response['procurement_status'] ?? '')));
        if ($procStatus !== '') {
            return $procStatus;
        }

        $fulfillment = strtolower(trim((string) ($requestRow['fulfillment_status'] ?? '')));
        $requestStatus = strtolower(trim((string) ($requestRow['request_status'] ?? '')));

        if (in_array($fulfillment, array('procurement_in_progress', 'procurement_accepted', 'accepted_by_procurement'), true)) {
            return 'accepted';
        }

        if (in_array($fulfillment, array('po_sent_to_inventory', 'vendor_invoice_with_finance', 'vendor_invoice_paid'), true)) {
            return 'po_sent_to_inventory';
        }

        if (in_array($fulfillment, array('rejected_by_procurement'), true) || $requestStatus === 'rejected') {
            return 'rejected';
        }

        if (in_array($requestStatus, array('sent_to_procurement', 'submitted'), true)
            || in_array($fulfillment, array('procurement_pending', 'return_requested'), true)) {
            return 'pending';
        }

        return 'pending';
    }

    private function normalizeList(array $values): array
    {
        return array_values(array_unique(array_map(function ($value) {
            return strtolower(trim((string) $value));
        }, $values)));
    }

    private function decodeJson($json): array
    {
        $json = trim((string) $json);
        if ($json === '') {
            return array();
        }

        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : array();
    }
}
