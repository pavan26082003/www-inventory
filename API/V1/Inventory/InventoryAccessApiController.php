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
        } catch (\DomainException $e) {
            return $this->inventoryJsonError($e->getMessage(), 409);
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
        } catch (\DomainException $e) {
            return $this->inventoryJsonError($e->getMessage(), 409);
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
        } catch (\DomainException $e) {
            return $this->inventoryJsonError($e->getMessage(), 409);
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
        return $this->inventoryJsonError(
            'Company branding is managed in Factor Control Center.',
            409
        );
    }

    public function uploadProfilePhoto()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        return $this->inventoryJsonError(
            'Profile photos are managed in Factor. Update the Factor account and reload Inventory.',
            409
        );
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
            $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($selected['canonical_brand_id'] ?? ($selected['brand_id'] ?? ''));
            $branchId = \App\Services\ERP\FactorBranchId::normalize($selected['branch_id'] ?? '');

            if ($brandId !== '' && $branchId !== '') {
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

        return $this->inventoryJsonError(
            'Inventory permissions are code-governed and read-only in Settings.',
            409
        );
    }

    public function saveUserAccess()
    {
        $error = $this->requireAccessManage();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->jsonPayload();
            $context = $this->getInventoryContext();
            $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($context['canonical_brand_id'] ?? ($context['brand_id'] ?? ''));
            $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
            (new \App\Services\Inventory\InventoryEmployeeAccessService())->assignOperationalRole(
                (int) ($context['user_id'] ?? 0),
                $brandId,
                $branchId,
                (int) ($payload['employee_id'] ?? 0),
                (string) ($payload['role_key'] ?? '')
            );
            return $this->inventoryJsonSuccess(
                $this->model()->dashboard($context),
                'Role assigned.'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }
}
