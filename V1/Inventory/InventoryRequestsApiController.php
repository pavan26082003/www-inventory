<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryRequestsModel;
use App\Models\Inventory\InventoryRequestSupplyPlanningModel;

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

    protected function supplyModel()
    {
        return new InventoryRequestSupplyPlanningModel();
    }

    /**
     * Map foreign / out-of-scope Inventory request errors to HTTP 403.
     */
    protected function inventoryRequestErrorStatus(\Throwable $e, $default = 422)
    {
        $message = trim((string) $e->getMessage());
        if ($message === 'This request does not belong to Inventory.') {
            return 403;
        }
        if (stripos($message, 'not found') !== false) {
            return 404;
        }

        return (int) $default;
    }

    protected function inventoryRequestError(\Throwable $e, $default = 422)
    {
        return $this->inventoryJsonError($e->getMessage(), $this->inventoryRequestErrorStatus($e, $default));
    }

    /**
     * Normalize list/summary filters so literal "all" / empty values do not filter.
     */
    protected function requestListFilters()
    {
        $keys = array(
            'search',
            'request_status',
            'status',
            'source_module',
            'target_module',
            'request_type',
            'priority',
            'page',
            'per_page',
            'limit',
            'supply_route',
            'warehouse_id',
            'queue_view',
            'fulfillment_status',
        );
        $filters = array();
        foreach ($keys as $key) {
            $filters[$key] = $this->request->getGet($key);
        }

        return $filters;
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
            $context = $this->getInventoryContext();
            $filters = $this->requestListFilters();
            if (empty($filters['queue_view'])) {
                $filters['queue_view'] = 'demand';
            }
            $data = $this->model()->getBootstrap($context, $filters);
            $supply = $this->supplyModel();
            $data['summary'] = array_merge($data['summary'] ?? array(), $supply->getRequestCenterSummary($context));
            if (isset($data['requests']['rows']) && is_array($data['requests']['rows'])) {
                $data['requests']['rows'] = $supply->enrichRequestRows($context, $data['requests']['rows']);
            }
            $data['permissions'] = isset($context['permissions']) && is_array($context['permissions']) ? $context['permissions'] : array();
            $data['supply_schema'] = $supply->schemaStatus();

            return $this->inventoryJsonSuccess($data, 'Request Center loaded.');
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
            $context = $this->getInventoryContext();
            $filters = $this->requestListFilters();
            if (empty($filters['queue_view'])) {
                $filters['queue_view'] = 'demand';
            }
            $summary = array_merge(
                $this->model()->getSummary($context, $filters),
                $this->supplyModel()->getRequestCenterSummary($context)
            );
            return $this->inventoryJsonSuccess($summary, 'Request summary loaded.');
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
            $filters = $this->requestListFilters();
            if (empty($filters['queue_view'])) {
                $filters['queue_view'] = 'demand';
            }

            $context = $this->getInventoryContext();
            $supply = $this->supplyModel();
            $route = strtolower(trim((string) ($filters['supply_route'] ?? '')));
            if ($route !== '' && $route !== 'all') {
                $filters['request_ids'] = $supply->requestIdsForRoute($context, $route);
                if (empty($filters['request_ids'])) {
                    return $this->inventoryJsonSuccess(array(
                        'rows' => array(),
                        'pagination' => array('page' => 1, 'per_page' => (int) ($filters['per_page'] ?: 20), 'total' => 0, 'total_pages' => 1),
                    ), 'Requests loaded.');
                }
            }

            $data = $this->model()->getRequests($context, $filters);
            $data['rows'] = $supply->enrichRequestRows($context, $data['rows'] ?? array());

            return $this->inventoryJsonSuccess($data, 'Requests loaded.');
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
            $context = $this->getInventoryContext();
            $data = $this->model()->getRequestDetails($context, (int) $id);
            $supply = $this->supplyModel();
            $data['supply_plan'] = $supply->syncExternalStatuses($context, (int) $id);
            $data['permissions'] = isset($context['permissions']) && is_array($context['permissions']) ? $context['permissions'] : array();

            return $this->inventoryJsonSuccess($data, 'Request details loaded.');
        } catch (\Throwable $e) {
            return $this->inventoryRequestError($e, 404);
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
            return $this->inventoryRequestError($e, 422);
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
            return $this->inventoryRequestError($e, 422);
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
            return $this->inventoryRequestError($e, 422);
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
            return $this->inventoryRequestError($e, 422);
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

        $payload = $this->payload();
        $mode = strtolower(trim((string) ($payload['issue_mode'] ?? '')));
        $confirmed = !empty($payload['handover_confirmed']);
        $reason = trim((string) ($payload['handover_reason'] ?? ''));

        if ($mode !== 'quick_counter_issue' || !$confirmed || $reason === '') {
            return $this->inventoryJsonError(
                'Normal request fulfilment must use Reserve Stock and Create Outbound. '
                . 'Direct issue is restricted to a confirmed Quick Counter Issue with a handover reason.',
                422
            );
        }

        try {
            $context = $this->getInventoryContext();
            $result = $this->model()->issueStock($context, (int) $id, $payload);
            try {
                $this->model()->addComment($context, array(
                    'request_id' => (int) $id,
                    'comment_text' => 'Quick Counter Issue: ' . $reason,
                    'comment_type' => 'operational_audit',
                    'created_by_module' => 'inventory',
                    'is_internal' => 1,
                    'issue_mode' => 'quick_counter_issue',
                ));
            } catch (\Throwable $auditError) {
                log_message('error', 'Quick counter issue audit note failed: ' . $auditError->getMessage());
            }
            return $this->inventoryJsonSuccess($result, 'Quick counter stock issue completed.');
        } catch (\Throwable $e) {
            return $this->inventoryRequestError($e, 422);
        }
    }

    public function supplyPlan($id = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->supplyModel()->getPlan($this->getInventoryContext(), (int) $id, true),
                'Supply plan loaded.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryRequestError($e, 404);
        }
    }

    public function generateSupplyPlan($id = 0)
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
            return $this->inventoryJsonSuccess(
                $this->supplyModel()->generatePlan($this->getInventoryContext(), (int) $id),
                'Finished stock, BOM and component supply checked.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryRequestError($e, 422);
        }
    }

    public function reserveSupplyPlanStock($id = 0)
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
            return $this->inventoryJsonSuccess(
                $this->supplyModel()->reserveFinishedStock($this->getInventoryContext(), (int) $id),
                'Finished stock reserved for the stock-ready portion of the supply plan.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryRequestError($e, 422);
        }
    }

    public function sendManufacturingRequirement($id = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $perm = $this->requireInventoryPermission(array('inventory.requests.approve', 'inventory.requests.send_to_manufacturing', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->supplyModel()->createManufacturingHandoffs($this->getInventoryContext(), (int) $id),
                'Manufacturing requirement sent. Waiting for Manufacturing module.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryRequestError($e, 422);
        }
    }

    public function sendComponentShortages($id = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $perm = $this->requireInventoryPermission(array('inventory.requests.send_to_procurement', 'inventory.requests.approve', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->supplyModel()->createProcurementShortageRequest($this->getInventoryContext(), (int) $id),
                'BOM component shortages sent to Procurement as a linked child request.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryRequestError($e, 422);
        }
    }

    public function createOutboundFromRequest($id = 0)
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
            return $this->inventoryJsonSuccess(
                $this->supplyModel()->createOutboundFromRequest($this->getInventoryContext(), (int) $id, $this->payload()),
                'Outbound delivery created from the original request.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryRequestError($e, 422);
        }
    }

}
