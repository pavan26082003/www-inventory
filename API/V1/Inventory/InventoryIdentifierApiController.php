<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryIdentifierModel;

/**
 * Canonical Inventory barcode/QR/RFID lifecycle API.
 * PHP 7.4 compatible.
 */
class InventoryIdentifierApiController extends InventoryBaseController
{
    protected function model(): InventoryIdentifierModel
    {
        return new InventoryIdentifierModel();
    }

    protected function payload(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    protected function requireIdentifierAccess(bool $write = false)
    {
        $context = $this->getInventoryContext();
        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('You do not have access to Inventory.', 403);
        }

        return $this->requireInventoryPermission(
            $write
                ? array('inventory.identifier.manage', 'inventory.tracking.manage', 'inventory.*')
                : array('inventory.identifier.view', 'inventory.tracking.view', 'inventory.*'),
            $write
                ? 'Identifier management permission is required.'
                : 'Identifier access denied.'
        );
    }

    protected function filters(): array
    {
        return array(
            'identifier_kind' => (string) $this->request->getGet('identifier_kind'),
            'search' => (string) $this->request->getGet('search'),
            'entity_type' => (string) $this->request->getGet('entity_type'),
            'status' => (string) $this->request->getGet('status'),
            'verification_state' => (string) $this->request->getGet('verification_state'),
            'item_id' => (int) ($this->request->getGet('item_id') ?: 0),
            'warehouse_id' => (int) ($this->request->getGet('warehouse_id') ?: 0),
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($this->request->getGet('branch_id') ?: 0),
            'value' => (string) ($this->request->getGet('value') ?: $this->request->getGet('scan')),
            'page' => (int) ($this->request->getGet('page') ?: 1),
            'limit' => (int) ($this->request->getGet('limit') ?: 25),
        );
    }

    public function schemaStatus()
    {
        $error = $this->requireIdentifierAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->schemaStatus());
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function workspace()
    {
        $error = $this->requireIdentifierAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->workspace($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function registry()
    {
        $error = $this->requireIdentifierAccess();
        if ($error) {
            return $error;
        }

        try {
            $filters = $this->filters();
            $filters['assignment'] = (string) $this->request->getGet('assignment');
            return $this->inventoryJsonSuccess(
                $this->model()->finishedGoodsRegistry($this->getInventoryContext(), $filters)
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function targets()
    {
        $error = $this->requireIdentifierAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->searchTargets($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function generate()
    {
        $error = $this->requireIdentifierAccess(true);
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->generateValue($this->getInventoryContext(), $this->payload()),
                'Identifier generated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function save()
    {
        $error = $this->requireIdentifierAccess(true);
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveLifecycleIdentifier($this->getInventoryContext(), $this->payload()),
                'Identifier saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function status()
    {
        $error = $this->requireIdentifierAccess(true);
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->changeStatus($this->getInventoryContext(), $this->payload()),
                'Identifier status updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function verify()
    {
        $error = $this->requireIdentifierAccess(true);
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->verify($this->getInventoryContext(), $this->payload()),
                'Identifier verified.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function replace()
    {
        $error = $this->requireIdentifierAccess(true);
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->replace($this->getInventoryContext(), $this->payload()),
                'Identifier replaced.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function printLabel()
    {
        $error = $this->requireIdentifierAccess(true);
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->markPrinted($this->getInventoryContext(), $this->payload()),
                'Label print recorded.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function events($identifierId = 0)
    {
        $error = $this->requireIdentifierAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->events($this->getInventoryContext(), (int) $identifierId)
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 404);
        }
    }

    public function search()
    {
        $error = $this->requireIdentifierAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->manualSearch($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function resolve()
    {
        $error = $this->requireIdentifierAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->resolveExact($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 404);
        }
    }

    public function entity($entityType = '', $entityId = 0)
    {
        $error = $this->requireIdentifierAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->entityLookup(
                    $this->getInventoryContext(),
                    (string) $entityType,
                    (int) $entityId,
                    \App\Services\ERP\FactorBranchId::normalize($this->request->getGet('branch_id') ?: 0)
                )
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 404);
        }
    }
}
