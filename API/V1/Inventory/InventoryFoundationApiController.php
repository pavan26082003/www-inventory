<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryFoundationModel;

/**
 * Phase 1 inventory data-foundation API.
 * PHP 7.4.33 compatible.
 */
class InventoryFoundationApiController extends InventoryBaseController
{
    protected function model(): InventoryFoundationModel
    {
        return new InventoryFoundationModel();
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

    protected function requireAccess()
    {
        $context = $this->getInventoryContext();
        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('You do not have access to Inventory.', 403);
        }
        return null;
    }

    protected function requirePermission($permissions, string $message)
    {
        $error = $this->requireAccess();
        if ($error) {
            return $error;
        }
        return $this->requireInventoryPermission($permissions, $message);
    }

    public function schemaStatus()
    {
        $error = $this->requirePermission(array('inventory.foundation.view', 'inventory.masters.view'), 'Inventory foundation access denied.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->schemaStatus());
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function dashboard()
    {
        $error = $this->requirePermission(array('inventory.foundation.view', 'inventory.masters.view'), 'Inventory foundation access denied.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->dashboard($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function items()
    {
        $error = $this->requirePermission(array('inventory.foundation.view', 'inventory.masters.view'), 'Inventory foundation access denied.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->listItems($this->getInventoryContext(), array(
                'search' => (string) $this->request->getGet('search'),
                'classification' => (string) $this->request->getGet('classification'),
                'readiness' => (string) $this->request->getGet('readiness'),
                'storage_profile_status' => (string) $this->request->getGet('storage_profile_status'),
                'page' => (int) ($this->request->getGet('page') ?: 1),
                'limit' => (int) ($this->request->getGet('limit') ?: 50),
            )));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function itemDetails($itemId)
    {
        $error = $this->requirePermission(array('inventory.foundation.view', 'inventory.masters.view'), 'Inventory foundation access denied.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->itemDetails($this->getInventoryContext(), (int) $itemId));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 404);
        }
    }

    public function saveGovernance()
    {
        $error = $this->requirePermission(array('inventory.foundation.manage', 'inventory.masters.manage'), 'Inventory data review permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->saveGovernance($this->getInventoryContext(), $this->payload()), 'Item governance saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function refreshReadiness()
    {
        $error = $this->requirePermission(array('inventory.bom_readiness.manage', 'inventory.foundation.manage'), 'BOM-readiness management permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->refreshSystemReadiness($this->getInventoryContext()), 'System-derived readiness refreshed.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function effectiveStorageProfile($itemId)
    {
        $error = $this->requirePermission(array('inventory.storage_profile.view', 'inventory.storage_profile.manage', 'inventory.masters.view'), 'Storage profile access denied.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->effectiveStorageProfile($this->getInventoryContext(), (int) $itemId));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 404);
        }
    }

    public function identifiers()
    {
        $error = $this->requirePermission(array('inventory.identifier.view', 'inventory.tracking.view'), 'Identifier access denied.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->listIdentifiers($this->getInventoryContext(), array(
                'search' => (string) $this->request->getGet('search'),
                'identifier_kind' => (string) $this->request->getGet('identifier_kind'),
                'entity_type' => (string) $this->request->getGet('entity_type'),
                'status' => (string) $this->request->getGet('status'),
                'item_id' => (int) ($this->request->getGet('item_id') ?: 0),
                'limit' => (int) ($this->request->getGet('limit') ?: 100),
            )));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveIdentifier()
    {
        $error = $this->requirePermission(array('inventory.identifier.manage', 'inventory.tracking.manage'), 'Identifier management permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->saveIdentifier($this->getInventoryContext(), $this->payload()), 'Identifier saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function toggleIdentifier()
    {
        $error = $this->requirePermission(array('inventory.identifier.manage', 'inventory.tracking.manage'), 'Identifier management permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->toggleIdentifier($this->getInventoryContext(), $this->payload()), 'Identifier status updated.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function resolveIdentifier()
    {
        $error = $this->requirePermission(array('inventory.item_lookup.view', 'inventory.identifier.view', 'inventory.tracking.view'), 'Item lookup permission is required.');
        if ($error) return $error;
        try {
            $value = (string) ($this->request->getGet('value') ?: $this->request->getGet('scan'));
            $kind = (string) $this->request->getGet('identifier_kind');
            return $this->inventoryJsonSuccess($this->model()->resolveIdentifier($this->getInventoryContext(), $value, $kind));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 404);
        }
    }
}
