<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryAccessModel;

/**
 * InventoryAccessApiController
 *
 * JSON endpoints for Inventory Users & Roles / access control.
 * PHP 7.4.33 compatible.
 */
class InventoryAccessApiController extends InventoryBaseController
{
    protected function model(): InventoryAccessModel
    {
        return new InventoryAccessModel();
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

    protected function requireInventoryAccess()
    {
        $context = $this->getInventoryContext();
        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('You do not have access to Inventory.', 403);
        }

        return null;
    }

    protected function requireAccessManage()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $context = $this->getInventoryContext();
        $permissions = isset($context['permissions']) && is_array($context['permissions']) ? $context['permissions'] : array();
        $level = isset($context['access_level']) ? strtolower((string) $context['access_level']) : '';

        if (!in_array('inventory.*', $permissions, true)
            && !in_array('inventory.access_control.manage', $permissions, true)
            && !in_array($level, array('owner', 'admin'), true)) {
            return $this->inventoryJsonError('You do not have permission to manage users and roles.', 403);
        }

        return null;
    }

    protected function requireCompanyManage()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $context = $this->getInventoryContext();
        $permissions = isset($context['permissions']) && is_array($context['permissions']) ? $context['permissions'] : array();
        $level = isset($context['access_level']) ? strtolower((string) $context['access_level']) : '';

        if (!in_array('inventory.*', $permissions, true)
            && !in_array('inventory.company.manage', $permissions, true)
            && !in_array('inventory.settings.manage', $permissions, true)
            && !in_array($level, array('owner', 'admin'), true)) {
            return $this->inventoryJsonError('You do not have permission to manage company settings.', 403);
        }

        return null;
    }

    public function contextOptions()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->contextOptions($this->getInventoryContext())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function myProfile()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->myProfile($this->getInventoryContext())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveMyProfile()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveMyProfile($this->getInventoryContext(), $this->jsonPayload()),
                'Profile saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function companyBranches()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->companyBranches($this->getInventoryContext())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveBrand()
    {
        $error = $this->requireCompanyManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveBrand($this->getInventoryContext(), $this->jsonPayload()),
                'Company saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveBranch()
    {
        $error = $this->requireCompanyManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveBranch($this->getInventoryContext(), $this->jsonPayload()),
                'Branch saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }


    public function uploadCompanyLogo()
    {
        $error = $this->requireCompanyManage();
        if ($error) {
            return $error;
        }

        try {
            $context = $this->getInventoryContext();
            $brandId = isset($context['brand_id']) ? (int) $context['brand_id'] : 0;
            if ($brandId <= 0) {
                throw new \RuntimeException('Company context is required.');
            }

            $file = $this->request->getFile('company_logo');
            if (!$file || !$file->isValid()) {
                throw new \RuntimeException('Please select a valid company logo image.');
            }

            if ($file->getSize() > 3 * 1024 * 1024) {
                throw new \RuntimeException('Company logo must be 3 MB or smaller.');
            }

            $extension = strtolower((string) $file->getClientExtension());
            if (!in_array($extension, array('jpg', 'jpeg', 'png', 'webp', 'svg'), true)) {
                throw new \RuntimeException('Only JPG, PNG, WEBP, or SVG logo files are allowed.');
            }

            $directory = FCPATH . 'uploads/erp_brands/' . $brandId;
            if (!is_dir($directory)) {
                mkdir($directory, 0775, true);
            }

            $newName = 'company_logo_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
            $file->move($directory, $newName, true);
            $relativePath = 'uploads/erp_brands/' . $brandId . '/' . $newName;

            return $this->inventoryJsonSuccess(
                $this->model()->saveCompanyLogoPath($context, $relativePath),
                'Company logo updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function uploadProfilePhoto()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $context = $this->getInventoryContext();
            $userId = isset($context['user_id']) ? (int) $context['user_id'] : 0;
            if ($userId <= 0) {
                throw new \RuntimeException('User context is required.');
            }

            $file = $this->request->getFile('profile_photo');
            if (!$file || !$file->isValid()) {
                throw new \RuntimeException('Please select a valid profile image.');
            }

            if ($file->getSize() > 3 * 1024 * 1024) {
                throw new \RuntimeException('Profile image must be 3 MB or smaller.');
            }

            $extension = strtolower((string) $file->getClientExtension());
            if (!in_array($extension, array('jpg', 'jpeg', 'png', 'webp'), true)) {
                throw new \RuntimeException('Only JPG, PNG, or WEBP images are allowed.');
            }

            $directory = FCPATH . 'uploads/erp_profiles/' . $userId;
            if (!is_dir($directory)) {
                mkdir($directory, 0775, true);
            }

            $newName = 'profile_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
            $file->move($directory, $newName, true);
            $relativePath = 'uploads/erp_profiles/' . $userId . '/' . $newName;

            return $this->inventoryJsonSuccess(
                $this->model()->saveProfilePhotoPath($context, $relativePath),
                'Profile photo updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function switchContext()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $result = $this->model()->switchContext($this->getInventoryContext(), $this->jsonPayload());
            $selected = isset($result['selected']) && is_array($result['selected']) ? $result['selected'] : array();
            $brandId = isset($selected['brand_id']) ? (int) $selected['brand_id'] : 0;
            $branchId = isset($selected['branch_id']) ? (int) $selected['branch_id'] : 0;

            if ($brandId > 0 && $branchId > 0) {
                $session = service('session');
                $session->set('inventory_active_brand_id', $brandId);
                $session->set('inventory_active_branch_id', $branchId);
            }

            return $this->inventoryJsonSuccess($result, 'Company context switched.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 403);
        }
    }

    public function rolesPermissions()
    {
        $error = $this->requireAccessManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->dashboard($this->getInventoryContext())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveRolePermissions()
    {
        $error = $this->requireAccessManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveRolePermissions($this->getInventoryContext(), $this->jsonPayload()),
                'Role permissions saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveUserAccess()
    {
        $error = $this->requireAccessManage();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveUserAccess($this->getInventoryContext(), $this->jsonPayload()),
                'User access saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }
}
