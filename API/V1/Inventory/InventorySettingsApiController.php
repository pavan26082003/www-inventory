<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventorySettingsModel;

/**
 * InventorySettingsApiController
 *
 * JSON endpoints for Inventory Settings pages.
 * PHP 7.4.33 compatible.
 */
class InventorySettingsApiController extends InventoryBaseController
{
    protected function model(): InventorySettingsModel
    {
        return new InventorySettingsModel();
    }

    protected function requireInventoryAccess()
    {
        $context = $this->getInventoryContext();

        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('You do not have access to Inventory settings.', 403);
        }

        return null;
    }

    protected function requireSettingsManage()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $context = $this->getInventoryContext();
        $permissions = isset($context['permissions']) && is_array($context['permissions']) ? $context['permissions'] : array();

        if (!in_array('inventory.*', $permissions, true) && !in_array('inventory.settings.manage', $permissions, true)) {
            return $this->inventoryJsonError('You do not have permission to manage Inventory settings.', 403);
        }

        return null;
    }

    protected function requireSettingsView()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $context = $this->getInventoryContext();
        $permissions = isset($context['permissions']) && is_array($context['permissions']) ? $context['permissions'] : array();
        if (!in_array('inventory.*', $permissions, true) && !in_array('inventory.settings.manage', $permissions, true)) {
            return $this->inventoryJsonError('You do not have permission to view governed Inventory settings.', 403);
        }

        return null;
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

    public function inventorySettings()
    {
        $error = $this->requireSettingsView();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getInventorySettings($this->getInventoryContext())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveInventorySettings()
    {
        $error = $this->requireSettingsManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveInventorySettings($this->getInventoryContext(), $this->jsonPayload()),
                'Inventory settings saved.'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function resetInventorySettings()
    {
        $error = $this->requireSettingsManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->resetInventorySettings($this->getInventoryContext()),
                'Inventory settings reset to defaults.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function numberingRules()
    {
        $error = $this->requireSettingsView();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getNumberingRules($this->getInventoryContext())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveNumberingRule()
    {
        $error = $this->requireSettingsManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveNumberingRule($this->getInventoryContext(), $this->jsonPayload()),
                'Numbering rule saved.'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function resetNumberingRules()
    {
        $error = $this->requireSettingsManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->resetNumberingRules($this->getInventoryContext()),
                'Numbering rules reset to defaults.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function previewNumberingRule()
    {
        $error = $this->requireSettingsView();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->previewNumberingRule($this->getInventoryContext(), $this->jsonPayload()),
                'Preview generated.'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }


    public function valuationMethod()
    {
        $error = $this->requireSettingsView();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getValuationMethod($this->getInventoryContext())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveValuationMethod()
    {
        $error = $this->requireSettingsManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveValuationMethod($this->getInventoryContext(), $this->jsonPayload()),
                'Valuation method saved.'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function resetValuationMethod()
    {
        $error = $this->requireSettingsManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->resetValuationMethod($this->getInventoryContext()),
                'Valuation method reset to default.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }


    public function approvalRules()
    {
        $error = $this->requireSettingsView();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getApprovalRules($this->getInventoryContext())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveApprovalRules()
    {
        $error = $this->requireSettingsManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveApprovalRules($this->getInventoryContext(), $this->jsonPayload()),
                'Approval rules saved.'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function resetApprovalRules()
    {
        $error = $this->requireSettingsManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->resetApprovalRules($this->getInventoryContext()),
                'Approval rules reset to defaults.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function simulateApprovalRule()
    {
        $error = $this->requireSettingsView();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->simulateApprovalRule($this->getInventoryContext(), $this->jsonPayload()),
                'Approval route simulated.'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

}
