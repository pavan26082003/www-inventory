<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryBomModel;
use Throwable;

class InventoryBomApiController extends InventoryBaseController
{
    protected function model(): InventoryBomModel
    {
        return new InventoryBomModel();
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

    protected function requireBomView()
    {
        $context = $this->getInventoryContext();
        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('Inventory access denied.', 403);
        }

        return $this->requireInventoryPermission(
            array('inventory.masters.view', 'inventory.masters.manage', 'inventory.*'),
            'You do not have permission to view BOM Master.'
        );
    }

    protected function requireBomManage()
    {
        $context = $this->getInventoryContext();
        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('Inventory access denied.', 403);
        }

        return $this->requireInventoryPermission(
            array('inventory.masters.manage', 'inventory.masters.items.manage', 'inventory.*'),
            'You do not have permission to manage BOMs.'
        );
    }

    public function schemaStatus()
    {
        $error = $this->requireBomView();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->schemaStatus(), 'BOM schema status loaded.');
        } catch (Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function workspace()
    {
        $error = $this->requireBomView();
        if ($error) {
            return $error;
        }

        try {
            $filters = array(
                'search' => (string) $this->request->getGet('search'),
                'status' => (string) $this->request->getGet('status'),
                'version_status' => (string) $this->request->getGet('version_status'),
                'category_id' => (int) $this->request->getGet('category_id'),
                'family_id' => (int) $this->request->getGet('family_id'),
                'output_item_id' => (int) $this->request->getGet('output_item_id'),
            );
            return $this->inventoryJsonSuccess(
                $this->model()->getWorkspace($this->getInventoryContext(), $filters),
                'BOM workspace loaded.'
            );
        } catch (Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function details($bomId)
    {
        $error = $this->requireBomView();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getBomDetails(
                    $this->getInventoryContext(),
                    (int) $bomId,
                    (int) $this->request->getGet('version_id')
                ),
                'BOM details loaded.'
            );
        } catch (Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function itemSummary($itemId)
    {
        $error = $this->requireBomView();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getItemBomSummary($this->getInventoryContext(), (int) $itemId),
                'Item BOM summary loaded.'
            );
        } catch (Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function save()
    {
        $error = $this->requireBomManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveBom($this->getInventoryContext(), $this->payload()),
                'Draft BOM saved.'
            );
        } catch (Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function submit()
    {
        $error = $this->requireBomManage();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->payload();
            return $this->inventoryJsonSuccess(
                $this->model()->submitVersion(
                    $this->getInventoryContext(),
                    (int) ($payload['bom_id'] ?? 0),
                    (int) ($payload['version_id'] ?? 0)
                ),
                'BOM submitted for review.'
            );
        } catch (Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function returnToDraft()
    {
        $error = $this->requireBomManage();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->payload();
            return $this->inventoryJsonSuccess(
                $this->model()->returnVersionToDraft(
                    $this->getInventoryContext(),
                    (int) ($payload['bom_id'] ?? 0),
                    (int) ($payload['version_id'] ?? 0)
                ),
                'BOM version returned to draft.'
            );
        } catch (Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function approve()
    {
        $error = $this->requireBomManage();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->payload();
            return $this->inventoryJsonSuccess(
                $this->model()->approveVersion(
                    $this->getInventoryContext(),
                    (int) ($payload['bom_id'] ?? 0),
                    (int) ($payload['version_id'] ?? 0)
                ),
                'BOM version approved.'
            );
        } catch (Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function createVersion()
    {
        $error = $this->requireBomManage();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->payload();
            return $this->inventoryJsonSuccess(
                $this->model()->createVersion(
                    $this->getInventoryContext(),
                    (int) ($payload['bom_id'] ?? 0),
                    (int) ($payload['source_version_id'] ?? 0)
                ),
                'New BOM version created.'
            );
        } catch (Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function cloneBom()
    {
        $error = $this->requireBomManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->cloneBom($this->getInventoryContext(), $this->payload()),
                'BOM cloned as a new draft.'
            );
        } catch (Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function toggle()
    {
        $error = $this->requireBomManage();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->payload();
            return $this->inventoryJsonSuccess(
                $this->model()->toggleBom($this->getInventoryContext(), (int) ($payload['bom_id'] ?? $payload['id'] ?? 0)),
                'BOM status updated.'
            );
        } catch (Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }
}
