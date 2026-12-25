<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryLogisticsHandoverModel;

/** Handover register. Stock posting stays inside the handover transaction. */
class InventoryLogisticsHandoverApiController extends InventoryBaseController
{
    private function model(): InventoryLogisticsHandoverModel
    {
        return new InventoryLogisticsHandoverModel();
    }

    private function context(): array
    {
        $context = $this->getInventoryContext();
        $context['authorized_branch_ids'] = $this->authorizedInventoryBranchIds($context);
        $scope = strtolower(trim((string) $this->request->getGet('branch_scope')));
        if ($scope === '') {
            $json = $this->request->getJSON(true);
            if (is_array($json)) {
                $scope = strtolower(trim((string) ($json['branch_scope'] ?? '')));
            }
        }
        if ($scope === 'authorized') {
            $context['branch_scope'] = 'authorized';
        }
        return $context;
    }

    private function guard(array $permissions)
    {
        $context = $this->getInventoryContext();
        if (empty($context['can_access'])) {
            return $this->inventoryJsonError('Inventory access denied by Factor.', 403);
        }
        return $this->requireInventoryPermission($permissions);
    }

    private function data(): array
    {
        $json = $this->request->getJSON(true);
        return is_array($json) ? $json : (array) $this->request->getPost();
    }

    private function reply(callable $fn)
    {
        try {
            return $this->inventoryJsonSuccess($fn());
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function index()
    {
        return $this->inventoryJsonError('Use the current Logistics Challan and Gate Pass workflow.', 410);
    }

    public function ready()
    {
        return $this->inventoryJsonError('Use the current Logistics Challan and Gate Pass workflow.', 410);
    }

    public function outwardLines($id = 0)
    {
        return $this->inventoryJsonError('Use the current Logistics Challan and Gate Pass workflow.', 410);
    }

    public function show($id = 0)
    {
        return $this->inventoryJsonError('Use the current Logistics Challan and Gate Pass workflow.', 410);
    }

    public function create()
    {
        return $this->inventoryJsonError('Use the current Logistics Challan and Gate Pass workflow.', 410);
    }

    public function confirm()
    {
        return $this->inventoryJsonError('Use the current Logistics Challan and Gate Pass workflow.', 410);
    }

    public function cancel()
    {
        return $this->inventoryJsonError('Use the current Logistics Challan and Gate Pass workflow.', 410);
    }

    public function recover()
    {
        return $this->inventoryJsonError('Use the current Logistics Challan and Gate Pass workflow.', 410);
    }

    public function acknowledge()
    {
        $userId = $this->resolveInventoryErpUserId();
        if ($userId <= 0) {
            return $this->inventoryJsonError('Sign in is required.', 401);
        }
        $context = $this->getInventoryContext();
        $context['user_id'] = $userId;
        $context['authorized_branch_ids'] = $this->authorizedInventoryBranchIds($context);
        if (empty($context['can_access'])) {
            $context['assigned_receiver_only'] = true;
            $context['permissions'] = array();
        } else {
            $denied = $this->requireInventoryPermission(array(
                'inventory.logistics.acknowledge',
                'inventory.logistics.handover',
                'inventory.logistics.dispatch',
                'inventory.outwards.manage',
                'inventory.*',
            ));
            if ($denied) {
                $context['assigned_receiver_only'] = true;
                $context['permissions'] = array();
            }
        }
        return $this->reply(function () use ($context) {
            $data = $this->data();
            return $this->model()->acknowledge($context, (int) ($data['id'] ?? 0), (string) ($data['note'] ?? ''));
        });
    }

    public function receiver()
    {
        return $this->inventoryJsonError('Use the current Logistics Challan and Gate Pass workflow.', 410);
    }

}
