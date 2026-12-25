<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryPlanningModel;

class InventoryPlanningApiController extends InventoryBaseController
{
    protected function model(): InventoryPlanningModel
    {
        return new InventoryPlanningModel();
    }

    protected function requireInventoryAccess()
    {
        $context = $this->getInventoryContext();

        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('You do not have access to Inventory.', 403);
        }

        return null;
    }

    protected function filters(): array
    {
        return array(
            'search' => (string) $this->request->getGet('search'),
            'warehouse_id' => (int) ($this->request->getGet('warehouse_id') ?: 0),
            'item_id' => (int) ($this->request->getGet('item_id') ?: 0),
            'status' => (string) $this->request->getGet('status'),
        );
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

    public function reorderRules()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $model = $this->model();
            $context = $this->getInventoryContext();
            $filters = $this->filters();

            return $this->inventoryJsonSuccess(array(
                'summary' => $model->getReorderRulesSummary($context),
                'dropdowns' => $model->getDropdowns($context),
                'rows' => $model->getReorderRules($context, $filters),
            ));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveReorderRule()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->saveReorderRule($this->getInventoryContext(), $this->payload()), 'Reorder rule saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function toggleReorderRule()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->toggleReorderRule($this->getInventoryContext(), $this->payload()), 'Reorder rule updated.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function lowStock()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $model = $this->model();
            $context = $this->getInventoryContext();
            $filters = $this->filters();

            return $this->inventoryJsonSuccess(array(
                'summary' => $model->getLowStockSummary($context, $filters),
                'dropdowns' => $model->getDropdowns($context),
                'rows' => $model->getLowStock($context, $filters),
            ));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function createSuggestionsFromLowStock()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->createSuggestionsFromLowStock($this->getInventoryContext(), $this->payload()),
                'Purchase suggestions created.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function purchaseSuggestions()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getPurchaseSuggestionsBootstrap($this->getInventoryContext(), $this->filters()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function generatePurchaseSuggestions()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->createSuggestionsFromLowStock($this->getInventoryContext(), $this->payload()),
                'Purchase suggestions generated from low stock alerts.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function updatePurchaseSuggestion()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->updatePurchaseSuggestion($this->getInventoryContext(), $this->payload()),
                'Purchase suggestion updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function sendPurchaseSuggestions()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->sendPurchaseSuggestionsToProcurement($this->getInventoryContext(), $this->payload()),
                'ERP request created and sent to Procurement.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }
}
