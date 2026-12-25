<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryManufacturingIntegrationModel;

/**
 * Inventory Manufacturing integration administration/read APIs.
 *
 * These endpoints are Inventory-user endpoints. The module callback transport
 * is intentionally separated into InventoryManufacturingCallbackApiController.
 *
 * PHP 7.4.33 compatible.
 */
class InventoryManufacturingIntegrationApiController extends InventoryBaseController
{
    protected function model(): InventoryManufacturingIntegrationModel
    {
        return new InventoryManufacturingIntegrationModel();
    }

    protected function requireInventoryAccess()
    {
        $context = $this->getInventoryContext();
        if (empty($context['user_id'])) {
            return $this->inventoryJsonError('Inventory access requires a valid user context.', 403);
        }
        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('You do not have access to Inventory.', 403);
        }
        return null;
    }

    protected function requireIntegrationManage()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $context = $this->getInventoryContext();
        $permissions = isset($context['permissions']) && is_array($context['permissions'])
            ? $context['permissions']
            : array();

        if (!in_array('inventory.*', $permissions, true)
            && !in_array('inventory.settings.manage', $permissions, true)
            && !in_array('inventory.integrations.manage', $permissions, true)) {
            return $this->inventoryJsonError('You do not have permission to manage Inventory integrations.', 403);
        }

        return null;
    }

    protected function managedBranchId(array $payload): int
    {
        $context = $this->getInventoryContext();
        $activeBranchId = max(\App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0), 0);
        $requestedBranchId = array_key_exists('branch_id', $payload)
            ? max(\App\Services\ERP\FactorBranchId::normalize($payload['branch_id']), 0)
            : $activeBranchId;
        $permissions = isset($context['permissions']) && is_array($context['permissions'])
            ? $context['permissions']
            : array();

        if ((\App\Services\ERP\FactorBranchId::normalize($requestedBranchId) === '')) {
            if (!in_array('inventory.*', $permissions, true)) {
                throw new \RuntimeException('Only a full Inventory administrator may manage brand-wide integration settings.');
            }
            return 0;
        }

        if ((\App\Services\ERP\FactorBranchId::normalize($activeBranchId) !== '') && $requestedBranchId !== $activeBranchId) {
            throw new \RuntimeException('You may manage Manufacturing integration settings only for the active Inventory branch.');
        }

        return $requestedBranchId;
    }

    protected function jsonPayload(): array
    {
        $payload = $this->request->getJSON(true);
        if (is_array($payload)) {
            return $payload;
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    public function status()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getStatus($this->getInventoryContext())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function links()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $filters = $this->request->getGet();
            return $this->inventoryJsonSuccess(
                $this->model()->listLinks(
                    $this->getInventoryContext(),
                    is_array($filters) ? $filters : array()
                )
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function link($id = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getLink($this->getInventoryContext(), (int) $id)
            );
        } catch (\Throwable $e) {
            $status = stripos($e->getMessage(), 'not found') !== false ? 404 : 500;
            return $this->inventoryJsonError($e->getMessage(), $status);
        }
    }

    public function saveSettings()
    {
        $error = $this->requireIntegrationManage();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->jsonPayload();
            $payload['branch_id'] = $this->managedBranchId($payload);
            return $this->inventoryJsonSuccess(
                $this->model()->saveSettings($this->getInventoryContext(), $payload),
                'Manufacturing integration settings saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function rotateKey()
    {
        $error = $this->requireIntegrationManage();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->jsonPayload();
            $branchId = $this->managedBranchId($payload);

            return $this->inventoryJsonSuccess(
                $this->model()->rotateIntegrationKey($this->getInventoryContext(), $branchId),
                'Manufacturing integration key rotated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function reconcile()
    {
        $error = $this->requireIntegrationManage();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->jsonPayload();
            return $this->inventoryJsonSuccess(
                $this->model()->reconcileHandoffs(
                    $this->getInventoryContext(),
                    (int) ($payload['limit'] ?? 200)
                ),
                'Manufacturing handoffs reconciled.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }
}
