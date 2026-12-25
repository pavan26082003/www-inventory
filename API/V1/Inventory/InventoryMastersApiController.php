<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryMastersModel;
use App\Models\Inventory\InventoryItemMasterModel;

class InventoryMastersApiController extends InventoryBaseController
{
    protected function model(): InventoryMastersModel
    {
        return new InventoryMastersModel();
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

    /**
     * Local API access guard.
     * InventoryBaseController in the current module resolves demo/admin roles,
     * but older copies do not expose requireInventoryAccess().
     */
    protected function requireInventoryAccess()
    {
        $context = $this->getInventoryContext();

        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('Inventory access denied.', 403);
        }

        return null;
    }

    public function bootstrap()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getBootstrap($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function summary()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getSummary($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function dropdowns()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getDropdowns($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function categories()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getCategories($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveCategory()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $result = $this->model()->saveCategory($this->getInventoryContext(), $this->payload());
            return $this->inventoryJsonSuccess($result, 'Category saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function toggleCategory()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->payload();
            $result = $this->model()->toggleCategory($this->getInventoryContext(), (int) ($payload['id'] ?? 0));
            return $this->inventoryJsonSuccess($result, 'Category status updated.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function units()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getUnits($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveUnit()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $result = $this->model()->saveUnit($this->getInventoryContext(), $this->payload());
            return $this->inventoryJsonSuccess($result, 'Unit saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function toggleUnit()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->payload();
            $result = $this->model()->toggleUnit($this->getInventoryContext(), (int) ($payload['id'] ?? 0));
            return $this->inventoryJsonSuccess($result, 'Unit status updated.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function items()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getItems($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveItem()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $result = $this->model()->saveItem($this->getInventoryContext(), $this->payload());
            return $this->inventoryJsonSuccess($result, 'Item saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function toggleItem()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->payload();
            $result = $this->model()->toggleItem($this->getInventoryContext(), (int) ($payload['id'] ?? 0));
            return $this->inventoryJsonSuccess($result, 'Item status updated.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }


    public function warehouses()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getWarehousesList($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveWarehouse()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $result = $this->model()->saveWarehouse($this->getInventoryContext(), $this->payload());
            return $this->inventoryJsonSuccess($result, 'Warehouse saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function toggleWarehouse()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->payload();
            $result = $this->model()->toggleWarehouse($this->getInventoryContext(), (int) ($payload['id'] ?? 0));
            return $this->inventoryJsonSuccess($result, 'Warehouse status updated.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function locations()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getLocationsList($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveLocation()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $result = $this->model()->saveLocation($this->getInventoryContext(), $this->payload());
            return $this->inventoryJsonSuccess($result, 'Location saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function toggleLocation()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->payload();
            $result = $this->model()->toggleLocation($this->getInventoryContext(), (int) ($payload['id'] ?? 0));
            return $this->inventoryJsonSuccess($result, 'Location status updated.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }


    protected function itemMasterModel(): InventoryItemMasterModel
    {
        return new InventoryItemMasterModel();
    }

    public function itemDetails($itemId)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getItemDetails($this->getInventoryContext(), (int) $itemId));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function itemUoms($itemId)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->itemMasterModel()->getItemUoms($this->getInventoryContext(), (int) $itemId));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveItemUom()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $result = $this->itemMasterModel()->saveItemUom($this->getInventoryContext(), $this->payload());
            return $this->inventoryJsonSuccess($result, 'Item UOM saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function importTemplate()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $format = strtolower(trim((string) $this->request->getGet('format')));
        if ($format !== 'csv') {
            $format = 'xlsx';
        }

        try {
            $schema = $this->itemMasterModel()->importTemplateSchema($this->getInventoryContext());
            $builder = new \App\Services\Inventory\InventoryItemImportTemplate();
            $fileName = (string) ($schema['file_name'] ?? 'Inventory_Items_Import_Template');
            if ($format === 'csv') {
                $body = $builder->csv($schema);
                $mime = 'text/csv; charset=UTF-8';
                $download = $fileName . '.csv';
            } else {
                $body = $builder->xlsx($schema);
                $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
                $download = $fileName . '.xlsx';
            }

            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', $mime)
                ->setHeader('Content-Disposition', 'attachment; filename="' . $download . '"')
                ->setHeader('Cache-Control', 'no-store')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody($body);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function importPreview()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $denied = $this->requireInventoryPermission(
            array('inventory.masters.manage', 'inventory.masters.items.manage'),
            'You do not have permission to import item masters.'
        );
        if ($denied) {
            return $denied;
        }

        try {
            return $this->inventoryJsonSuccess($this->itemMasterModel()->previewImport($this->getInventoryContext(), $this->payload()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function importCommit()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $denied = $this->requireInventoryPermission(
            array('inventory.masters.manage', 'inventory.masters.items.manage'),
            'You do not have permission to import item masters.'
        );
        if ($denied) {
            return $denied;
        }

        try {
            return $this->inventoryJsonSuccess($this->itemMasterModel()->commitImport($this->getInventoryContext(), $this->payload()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function importMaps()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->itemMasterModel()->getImportMaps($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveImportMap()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $result = $this->itemMasterModel()->saveImportMap($this->getInventoryContext(), $this->payload());
            return $this->inventoryJsonSuccess($result, 'Import mapping saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function openingStock()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getOpeningStockRows($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveOpeningStock()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $result = $this->model()->saveOpeningStock($this->getInventoryContext(), $this->payload());
            return $this->inventoryJsonSuccess($result, 'Opening stock posted.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }
}
