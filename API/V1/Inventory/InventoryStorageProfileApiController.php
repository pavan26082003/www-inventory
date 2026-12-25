<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryStorageProfileModel;

class InventoryStorageProfileApiController extends InventoryBaseController
{
    protected function model(): InventoryStorageProfileModel
    {
        return new InventoryStorageProfileModel();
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

    protected function filters(): array
    {
        return array(
            'search' => (string) $this->request->getGet('search'),
            'status' => (string) $this->request->getGet('status'),
            'scope_type' => (string) $this->request->getGet('scope_type'),
            'assignment_state' => (string) $this->request->getGet('assignment_state'),
            'storage_profile_status' => (string) $this->request->getGet('storage_profile_status'),
            'page' => (int) ($this->request->getGet('page') ?: 1),
            'limit' => (int) ($this->request->getGet('limit') ?: 25),
        );
    }

    protected function requireView()
    {
        return $this->requireInventoryPermission(
            array('inventory.storage_profile.view', 'inventory.storage_profile.manage', 'inventory.masters.view'),
            'Storage profile access is required.'
        );
    }

    protected function requireProfileManage()
    {
        return $this->requireInventoryPermission(
            array('inventory.storage_profile.manage'),
            'Storage profile management permission is required.'
        );
    }

    protected function requireAssign()
    {
        return $this->requireInventoryPermission(
            array('inventory.storage_profile.manage', 'inventory.storage_profile.assign'),
            'Storage profile assignment permission is required.'
        );
    }

    protected function requireConfirm()
    {
        return $this->requireInventoryPermission(
            array('inventory.storage_profile.manage', 'inventory.storage_profile.confirm'),
            'Storage profile confirmation permission is required.'
        );
    }

    public function workspace()
    {
        $error = $this->requireView();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->workspace($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function profiles()
    {
        $error = $this->requireView();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->listProfiles($this->getInventoryContext(), $this->filters()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveProfile()
    {
        $error = $this->requireProfileManage();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->saveProfile($this->getInventoryContext(), $this->payload()), 'Storage profile saved.');
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function toggleProfile()
    {
        $error = $this->requireProfileManage();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->toggleProfile($this->getInventoryContext(), $this->payload()), 'Storage profile status updated.');
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function recommendedProfiles()
    {
        $error = $this->requireProfileManage();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->createRecommendedProfiles($this->getInventoryContext()), 'Draft starter profiles prepared.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function assignments()
    {
        $error = $this->requireView();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->listAssignments($this->getInventoryContext(), $this->filters()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function previewAssignment()
    {
        $error = $this->requireAssign();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->previewAssignment($this->getInventoryContext(), $this->payload()));
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveAssignment()
    {
        $error = $this->requireAssign();
        if ($error) return $error;
        $payload = $this->payload();
        $context = $this->getInventoryContext();
        $model = $this->model();
        if ($model->assignmentRequiresConfirmationPermission($context, $payload)) {
            $error = $this->requireConfirm();
            if ($error) return $error;
        }
        try {
            return $this->inventoryJsonSuccess($model->saveAssignment($context, $payload), 'Storage-profile assignment saved.');
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function toggleAssignment()
    {
        $error = $this->requireAssign();
        if ($error) return $error;
        $payload = $this->payload();
        $context = $this->getInventoryContext();
        $model = $this->model();
        if ($model->assignmentRequiresConfirmationPermission($context, $payload)) {
            $error = $this->requireConfirm();
            if ($error) return $error;
        }
        try {
            return $this->inventoryJsonSuccess($model->toggleAssignment($context, $payload), 'Storage-profile assignment status updated.');
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function coverage()
    {
        $error = $this->requireView();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->coverage($this->getInventoryContext(), $this->filters()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveItemOverride()
    {
        $error = $this->requireInventoryPermission(
            array('inventory.storage_profile.manage', 'inventory.storage_profile.override'),
            'Item storage override permission is required.'
        );
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->saveItemOverride($this->getInventoryContext(), $this->payload()), 'Item storage override saved.');
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function clearItemOverride()
    {
        $error = $this->requireInventoryPermission(
            array('inventory.storage_profile.manage', 'inventory.storage_profile.override'),
            'Item storage override permission is required.'
        );
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->clearItemOverride($this->getInventoryContext(), $this->payload()), 'Item storage override cleared.');
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }
}
