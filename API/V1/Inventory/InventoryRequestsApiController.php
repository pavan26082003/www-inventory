<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryRequestsModel;

/**
 * InventoryRequestsApiController
 *
 * API for common ERP Request Center inside Inventory shell.
 * PHP 7.4.33 compatible.
 */
class InventoryRequestsApiController extends InventoryBaseController
{

    /**
     * Local access guard for API calls.
     * InventoryBaseController in this project resolves context/permissions,
     * but it does not define requireInventoryAccess(). Keep this here so
     * request APIs do not fatal before returning JSON.
     */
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

    protected function model()
    {
        return new InventoryRequestsModel();
    }

    protected function payload()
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
            return $this->inventoryJsonSuccess($this->model()->getBootstrap($this->getInventoryContext()), 'Request Center loaded.');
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
            return $this->inventoryJsonSuccess($this->model()->getSummary($this->getInventoryContext()), 'Request summary loaded.');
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
            return $this->inventoryJsonSuccess($this->model()->getDropdowns($this->getInventoryContext()), 'Request dropdowns loaded.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function list()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $filters = array(
                'search' => $this->request->getGet('search'),
                'request_status' => $this->request->getGet('request_status'),
                'status' => $this->request->getGet('status'),
                'source_module' => $this->request->getGet('source_module'),
                'target_module' => $this->request->getGet('target_module'),
                'request_type' => $this->request->getGet('request_type'),
                'priority' => $this->request->getGet('priority'),
                'page' => $this->request->getGet('page'),
                'per_page' => $this->request->getGet('per_page'),
                'limit' => $this->request->getGet('limit'),
            );

            return $this->inventoryJsonSuccess($this->model()->getRequests($this->getInventoryContext(), $filters), 'Requests loaded.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function show($id = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getRequestDetails($this->getInventoryContext(), (int) $id), 'Request details loaded.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 404);
        }
    }

    public function create()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $perm = $this->requireInventoryPermission(array('inventory.requests.create', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            $result = $this->model()->createRequest($this->getInventoryContext(), $this->payload());
            return $this->inventoryJsonSuccess($result, 'Request created.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function createFromSales()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $perm = $this->requireInventoryPermission(array('inventory.requests.create', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            $result = $this->model()->createFromSalesOrder($this->getInventoryContext(), $this->payload());
            return $this->inventoryJsonSuccess($result, 'Sales fulfillment request created in Inventory.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function status()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $payload = $this->payload();
        $action = isset($payload['action']) ? (string) $payload['action'] : '';
        $permMap = array(
            'approve' => array('inventory.requests.approve', 'inventory.*'),
            'reject' => array('inventory.requests.approve', 'inventory.*'),
            'start' => array('inventory.requests.approve', 'inventory.*'),
            'shortage' => array('inventory.requests.approve', 'inventory.*'),
            'send_to_procurement' => array('inventory.requests.send_to_procurement', 'inventory.*'),
            'close' => array('inventory.requests.approve', 'inventory.requests.issue', 'inventory.*'),
            'cancel' => array('inventory.requests.create', 'inventory.requests.approve', 'inventory.*'),
            'assign' => array('inventory.requests.approve', 'inventory.*'),
        );

        if (isset($permMap[$action])) {
            $perm = $this->requireInventoryPermission($permMap[$action]);
            if ($perm) {
                return $perm;
            }
        }

        try {
            $result = $this->model()->updateRequestStatus($this->getInventoryContext(), $payload);
            return $this->inventoryJsonSuccess($result, 'Request updated.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function comment()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $result = $this->model()->addComment($this->getInventoryContext(), $this->payload());
            return $this->inventoryJsonSuccess($result, 'Comment added.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function checkStock($id = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $perm = $this->requireInventoryPermission(array('inventory.requests.approve', 'inventory.stock.view', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            $result = $this->model()->checkStock($this->getInventoryContext(), (int) $id);
            return $this->inventoryJsonSuccess($result, 'Stock checked.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function reserveStock($id = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $perm = $this->requireInventoryPermission(array('inventory.requests.issue', 'inventory.requests.approve', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            $result = $this->model()->reserveStock($this->getInventoryContext(), (int) $id);
            return $this->inventoryJsonSuccess($result, 'Stock reserved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function issueStock($id = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $perm = $this->requireInventoryPermission(array('inventory.requests.issue', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            $result = $this->model()->issueStock($this->getInventoryContext(), (int) $id);
            return $this->inventoryJsonSuccess($result, 'Stock issued.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

}
