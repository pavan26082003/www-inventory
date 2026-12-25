<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryLogisticsModel;
use App\Models\Inventory\InventoryMastersModel;
use Config\ErpIntegration;

/**
 * Public cross-module Inventory Item Master + GRN read APIs.
 * Additive aliases; masters/items remains unchanged.
 * PHP 7.4.33 compatible.
 */
class InventoryPublicItemsApiController extends InventoryBaseController
{
    protected function masters(): InventoryMastersModel
    {
        return new InventoryMastersModel();
    }

    protected function logistics(): InventoryLogisticsModel
    {
        return new InventoryLogisticsModel();
    }

    protected function requireInventoryAccess()
    {
        // Allow module API key for Procurement/Finance server-to-server calls.
        $key = trim((string) ($this->request->getHeaderLine('X-Module-API-Key')
            ?: $this->request->getHeaderLine('X-ERP-API-Key')
            ?: $this->request->getGet('api_key')
            ?: ''));
        if ($key !== '' && hash_equals(ErpIntegration::moduleApiKey(), $key)) {
            $this->inventoryApiKeyAuth = true;
            return null;
        }

        $context = $this->getInventoryContext();
        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('Inventory access denied.', 403);
        }
        return null;
    }

    /** @var bool */
    protected $inventoryApiKeyAuth = false;

    protected function filtersFromRequest(): array
    {
        return array(
            'company_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($this->request->getGet('company_id') ?: ''),
            'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($this->request->getGet('brand_id') ?: ''),
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($this->request->getGet('branch_id') ?: ''),
            'item_code' => trim((string) ($this->request->getGet('item_code') ?: '')),
            'item_name' => trim((string) ($this->request->getGet('item_name') ?: '')),
            'category' => trim((string) ($this->request->getGet('category') ?: '')),
            'status' => trim((string) ($this->request->getGet('status') ?: '')),
            'updated_after' => trim((string) ($this->request->getGet('updated_after') ?: '')),
            'page' => max(1, (int) ($this->request->getGet('page') ?: 1)),
            'limit' => min(200, max(1, (int) ($this->request->getGet('limit') ?: 50))),
            'q' => trim((string) ($this->request->getGet('q') ?: '')),
            'barcode' => trim((string) ($this->request->getGet('barcode') ?: '')),
        );
    }

    protected function contextWithFilters(array $filters): array
    {
        if (!empty($this->inventoryApiKeyAuth)) {
            $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($filters['brand_id'] ?? '');
            $branchId = \App\Services\ERP\FactorBranchId::normalize($filters['branch_id'] ?? '');
            $companyId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($filters['company_id'] ?? $brandId);
            if ($brandId === '') {
                throw new \RuntimeException('brand_id is required for module API key access.');
            }
            return array(
                'brand_id' => $brandId,
                'canonical_brand_id' => $brandId,
                'branch_id' => $branchId,
                'company_id' => $companyId !== '' ? $companyId : $brandId,
                'user_id' => 0,
                'can_access' => true,
                'api_key_auth' => true,
            );
        }

        $context = $this->getInventoryContext();
        if (!empty($filters['brand_id'])) {
            $context['brand_id'] = \App\Services\ERP\CanonicalBrandId::grantBrandKey($filters['brand_id']);
            $context['canonical_brand_id'] = $context['brand_id'];
        }
        if (!empty($filters['branch_id'])) {
            $context['branch_id'] = \App\Services\ERP\FactorBranchId::normalize($filters['branch_id']);
        }
        if (!empty($filters['company_id'])) {
            $context['company_id'] = \App\Services\ERP\CanonicalBrandId::grantBrandKey($filters['company_id']);
        }
        return $context;
    }

    public function items()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        try {
            $filters = $this->filtersFromRequest();
            $data = $this->masters()->listItemsPublic($this->contextWithFilters($filters), $filters);
            return $this->inventoryJsonSuccess($data, 'Items loaded.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function item($id = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        try {
            $filters = $this->filtersFromRequest();
            $row = $this->masters()->getItemPublic($this->contextWithFilters($filters), (int) $id);
            if (empty($row)) {
                return $this->inventoryJsonError('Item not found.', 404);
            }
            return $this->inventoryJsonSuccess(array('item' => $row), 'Item loaded.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function lookup()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        try {
            $filters = $this->filtersFromRequest();
            $data = $this->masters()->lookupItemsPublic($this->contextWithFilters($filters), $filters);
            return $this->inventoryJsonSuccess($data, 'Lookup complete.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function changes()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        try {
            $filters = $this->filtersFromRequest();
            $data = $this->masters()->listItemChangesPublic($this->contextWithFilters($filters), $filters);
            return $this->inventoryJsonSuccess($data, 'Item changes loaded.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function grn($id = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        try {
            $filters = $this->filtersFromRequest();
            $context = $this->contextWithFilters($filters);
            $detail = $this->logistics()->getInboundDeliveryDetail($context, (int) $id);
            if (empty($detail) || empty($detail['delivery'])) {
                return $this->inventoryJsonError('GRN / inbound delivery not found.', 404);
            }
            $dto = $this->masters()->mapInboundToGrnDto($detail);
            return $this->inventoryJsonSuccess(array('grn' => $dto), 'GRN loaded.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 404);
        }
    }

    public function poReceipts($poId = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        try {
            $filters = $this->filtersFromRequest();
            $context = $this->contextWithFilters($filters);
            $data = $this->masters()->listPoReceiptsPublic($context, (int) $poId);
            return $this->inventoryJsonSuccess($data, 'PO receipts loaded.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }
}
