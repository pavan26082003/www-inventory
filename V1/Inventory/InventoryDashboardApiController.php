<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryDashboardModel;

class InventoryDashboardApiController extends InventoryBaseController
{
    protected function model(): InventoryDashboardModel
    {
        return new InventoryDashboardModel();
    }

    protected function requireInventoryAccess()
    {
        $context = $this->getInventoryContext();

        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('You do not have access to the Inventory dashboard.', 403);
        }

        return null;
    }

    public function overview()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->overview($this->getInventoryContext())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }
}
