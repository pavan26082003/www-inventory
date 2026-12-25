<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\RestCustomerModel;
use Throwable;

require_once APPPATH . 'Models/RestCustomerModel.php';

final class RestCustomerController extends RestBaseController
{
    private const VIEW_PATH = APPPATH . 'Views/restaurant-system/customer.php';

    protected RestCustomerModel $customerModel;
    protected string $defaultTableCode = 'T01';

    public function __construct()
    {
        parent::__construct();
        $this->customerModel = new RestCustomerModel();
    }

    public function index(): void
    {
        $input = $this->requestData();
        $context = $this->resolveContext($input);

        $pageData = $this->customerModel->getCustomerPageData(
            $context['brand_id'],
            $context['branch_id'],
            $context['table_code']
        );

        $this->renderView(self::VIEW_PATH, $pageData);
    }

    public function api(): void
    {
        try {
            $input  = $this->requestData();
            $action = trim((string)($_GET['action'] ?? $input['action'] ?? ''));

            if ($action === '') {
                $this->error('Action is required.', 400);
            }

            /*match ($action) {
                'order_status'     => $this->orderStatus($input),
                'cart_summary'     => $this->cartSummary($input),
                'menu_item'        => $this->menuItem($input),
                'change_table'     => $this->changeTable($input),
                'service_request'  => $this->serviceRequest($input),
                'add_to_cart'      => $this->addToCart($input),
                'update_cart_qty'  => $this->updateCartQty($input),
                'remove_from_cart' => $this->removeFromCart($input),
                'clear_cart'       => $this->clearCart($input),
                'place_order'      => $this->placeOrder($input),
                'request_bill'     => $this->requestBill($input),
                'realtime_events'  => $this->realtimeEvents($input),
                default            => $this->error('Unknown action.', 404),
            };*/
            
            
            
            
             switch ($action) {
                case 'order_status':
                    $this->orderStatus($input);
                    break;
                case 'cart_summary':
                    $this->cartSummary($input);
                    break;
                case 'menu_item':
                    $this->menuItem($input);
                    break;
                case 'change_table':
                    $this->changeTable($input);
                    break;
                case 'service_request':
                    $this->serviceRequest($input);
                    break;
                case 'add_to_cart':
                    $this->addToCart($input);
                    break;
                case 'update_cart_qty':
                    $this->updateCartQty($input);
                    break;
                case 'remove_from_cart':
                    $this->removeFromCart($input);
                    break;
                case 'clear_cart':
                    $this->clearCart($input);
                    break;
                case 'place_order':
                    $this->placeOrder($input);
                    break;
                case 'request_bill':
                    $this->requestBill($input);
                    break;
                case 'realtime_events':
                    $this->realtimeEvents($input);
                    break;
                default:
                    $this->error('Unknown action.', 404);
                    break;
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage(), 500);
        }
    }

    protected function success(string $message, array $data = [], int $status = 200): void
    {
        $this->json([
            'ok'      => true,
            'message' => $message,
            'data'    => $data,
        ], $status);
    }

    protected function error(string $message, int $status = 400, array $extra = []): void
    {
        $this->json(array_merge([
            'ok'      => false,
            'message' => $message,
        ], $extra), $status);
    }

    protected function requestMethod(): string
    {
        return strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    protected function contextSessionKey(): string
    {
        return 'rest_customer_context';
    }

    protected function resolveContext(array $input = []): array
    {
        $sessionContext = $_SESSION[$this->contextSessionKey()] ?? [];

        $brandId = (string)($input['brand_id'] ?? $_GET['brand_id'] ?? $sessionContext['brand_id'] ?? $this->brandId);
        $branchId = (string)($input['branch_id'] ?? $_GET['branch_id'] ?? $sessionContext['branch_id'] ?? $this->branchId);
        $tableId = (string)($input['table_id'] ?? $_GET['table_id'] ?? $sessionContext['table_id'] ?? '');
        $tableCode = (string)($input['table_code'] ?? $input['table'] ?? $_GET['table_code'] ?? $_GET['table'] ?? $sessionContext['table_code'] ?? $this->defaultTableCode);

        $brandId = $this->customerModel->normalizeEntityIdOrDefault($brandId, $this->brandId);
        $branchId = $this->customerModel->normalizeEntityIdOrDefault($branchId, $this->branchId);

        $tableId = $this->customerModel->entityIdOrNull($tableId) ?? '';
        $tableCode = $this->customerModel->normalizeTableCode($tableCode, $this->defaultTableCode);

        if ($tableId === '' && $tableCode !== '') {
            $table = $this->customerModel->getTableByCode($brandId, $branchId, $tableCode);
            if (!empty($table)) {
                $tableId = (string)($table['id'] ?? '');
                $tableCode = (string)($table['table_code'] ?? $table['table_number'] ?? $tableCode);
            }
        }

        $context = [
            'brand_id'   => $brandId,
            'branch_id'  => $branchId,
            'table_id'   => $tableId,
            'table_code' => $tableCode,
        ];

        $_SESSION[$this->contextSessionKey()] = $context;
        $_SESSION['rest_brand_id'] = $brandId;
        $_SESSION['rest_branch_id'] = $branchId;

        return $context;
    }

    protected function refreshSessionContext(string $brandId, string $branchId, string $tableId, string $tableCode): void
    {
        $_SESSION[$this->contextSessionKey()] = [
            'brand_id'   => $brandId,
            'branch_id'  => $branchId,
            'table_id'   => $tableId,
            'table_code' => $tableCode,
        ];
    }

    protected function resolvedTable(array $context): array
    {
        $brandId = (string)$context['brand_id'];
        $branchId = (string)$context['branch_id'];
        $tableId = (string)$context['table_id'];
        $tableCode = (string)$context['table_code'];

        $table = [];

        if ($tableId !== '') {
            $table = $this->customerModel->getTableById($brandId, $branchId, $tableId) ?? [];
        }

        if (empty($table) && $tableCode !== '') {
            $table = $this->customerModel->getTableByCode($brandId, $branchId, $tableCode) ?? [];
            if (!empty($table)) {
                $this->refreshSessionContext(
                    $brandId,
                    $branchId,
                    (string)($table['id'] ?? ''),
                    (string)($table['table_code'] ?? $table['table_number'] ?? $tableCode)
                );
            }
        }

        return $table;
    }

    protected function orderStatus(array $input): void
    {
        if ($this->requestMethod() !== 'GET') {
            $this->error('Invalid request method.', 405);
        }

        $context = $this->resolveContext($input);
        $table = $this->resolvedTable($context);

        $order = [];
        $items = [];
        $bill = [];
        $latestServiceRequest = [];

        if (!empty($table['id'])) {
            $tableId = (string)$table['id'];
            $order = $this->customerModel->getActiveOrderForTable($context['brand_id'], $context['branch_id'], $tableId) ?? [];
            $latestServiceRequest = $this->customerModel->getLatestServiceRequest($context['brand_id'], $context['branch_id'], $tableId) ?? [];
        }

        if (!empty($order['id'])) {
            $items = $this->customerModel->getOrderItemsForTracking((string)$order['id']);
            $bill = $this->customerModel->getBillByOrderId((string)$order['id']) ?? [];
        }

        $cart = $this->customerModel->getCart($context['brand_id'], $context['branch_id'], $context['table_code']);

        $this->success('Order status loaded', [
            'context' => [
                'brand_id'   => $context['brand_id'],
                'branch_id'  => $context['branch_id'],
                'table_id'   => (string)($table['id'] ?? ''),
                'table_code' => (string)($table['table_code'] ?? $context['table_code']),
            ],
            'order'                  => $order,
            'order_items'            => $items,
            'bill'                   => $bill,
            'latest_service_request' => $latestServiceRequest,
            'cart'                   => $this->customerModel->rebuildCartSummary($cart),
        ]);
    }

    protected function cartSummary(array $input): void
    {
        if ($this->requestMethod() !== 'GET') {
            $this->error('Invalid request method.', 405);
        }

        $context = $this->resolveContext($input);
        $cart = $this->customerModel->getCart($context['brand_id'], $context['branch_id'], $context['table_code']);

        $this->success('Cart summary loaded', [
            'context' => $context,
            'cart'    => $this->customerModel->rebuildCartSummary($cart),
        ]);
    }

    protected function menuItem(array $input): void
    {
        if ($this->requestMethod() !== 'GET') {
            $this->error('Invalid request method.', 405);
        }

        $context = $this->resolveContext($input);
        $menuItemId = trim((string)($_GET['menu_item_id'] ?? $input['menu_item_id'] ?? ''));

        if ($menuItemId === '') {
            $this->error('menu_item_id is required.', 400);
        }

        $item = $this->customerModel->getMenuItemDetail($context['brand_id'], $context['branch_id'], $menuItemId);
        if (!$item) {
            $this->error('Menu item not found.', 404);
        }

        $this->success('Menu item loaded', ['item' => $item]);
    }

    protected function changeTable(array $input): void
    {
        if ($this->requestMethod() !== 'POST') {
            $this->error('Invalid request method.', 405);
        }

        $context = $this->resolveContext($input);
        $newTableCode = $this->customerModel->normalizeTableCode((string)($input['table'] ?? $input['table_code'] ?? ''), '');

        if ($newTableCode === '') {
            $this->error('Please select a table.', 400);
        }

        $newTable = $this->customerModel->getTableByCode($context['brand_id'], $context['branch_id'], $newTableCode);
        if (!$newTable) {
            $this->error('Selected table was not found.', 404);
        }

        $newTableId = (string)($newTable['id'] ?? '');
        $newTableCode = (string)($newTable['table_code'] ?? $newTable['table_number'] ?? $newTableCode);

        $this->refreshSessionContext($context['brand_id'], $context['branch_id'], $newTableId, $newTableCode);

        $this->success('Table changed successfully.', [
            'table' => $newTable,
            'cart'  => $this->customerModel->rebuildCartSummary([]),
        ]);
    }

    protected function serviceRequest(array $input): void
    {
        if ($this->requestMethod() !== 'POST') {
            $this->error('Invalid request method.', 405);
        }

        $context = $this->resolveContext($input);
        $table = $this->resolvedTable($context);

        if (empty($table['id'])) {
            $this->error('Table not found for the selected context.', 404);
        }

        $type = strtolower(trim((string)($input['type'] ?? $input['request_type'] ?? 'waiter')));
        $message = trim((string)($input['message'] ?? ''));

        $allowedTypes = ['waiter', 'water', 'bill', 'cleaning', 'assistance'];
        if (!in_array($type, $allowedTypes, true)) {
            $type = 'waiter';
        }

        $tableId = (string)$table['id'];
        $activeOrder = $this->customerModel->getActiveOrderForTable($context['brand_id'], $context['branch_id'], $tableId) ?? [];
        $orderId = (string)($activeOrder['id'] ?? '');

        $requestId = $this->customerModel->createServiceRequest(
            $context['brand_id'],
            $context['branch_id'],
            $tableId,
            $orderId !== '' ? $orderId : null,
            $type,
            $message !== '' ? $message : $this->customerModel->defaultServiceMessage($type)
        );

        if ($requestId === null) {
            $this->error('Unable to create service request.', 500);
        }

        $latest = $this->customerModel->getLatestServiceRequest($context['brand_id'], $context['branch_id'], $tableId);

        $this->customerModel->pushRealtimeEvent(
            $context['brand_id'],
            $context['branch_id'],
            'service_request.created',
            'service_request',
            $requestId,
            [
                'table_id'     => $tableId,
                'order_id'     => $orderId,
                'request_type' => $type,
                'message'      => $message,
            ]
        );

        $this->success(ucfirst($type) . ' request sent.', [
            'request_id'      => $requestId,
            'service_request' => $latest,
        ]);
    }

    protected function addToCart(array $input): void
    {
        if ($this->requestMethod() !== 'POST') {
            $this->error('Invalid request method.', 405);
        }

        $context = $this->resolveContext($input);
        $menuItemId = trim((string)($input['menu_item_id'] ?? $input['item_id'] ?? ''));
        $quantity = max(1, (int)($input['quantity'] ?? 1));

        if ($menuItemId === '') {
            $this->error('menu_item_id is required.', 400);
        }

        $item = $this->customerModel->getMenuItemDetail($context['brand_id'], $context['branch_id'], $menuItemId);
        if (!$item) {
            $this->error('Menu item not found.', 404);
        }

        $cart = $this->customerModel->getCart($context['brand_id'], $context['branch_id'], $context['table_code']);

        if (!isset($cart[$menuItemId])) {
            $price = (float)($item['selling_price'] ?? $item['base_price'] ?? 0);
            $cart[$menuItemId] = [
                'menu_item_id'  => (string)($item['id'] ?? $menuItemId),
                'name'          => (string)($item['name'] ?? 'Menu Item'),
                'description'   => (string)($item['description'] ?? ''),
                'price'         => $price,
                'unit_price'    => $price,
                'quantity'      => 0,
                'category_name' => (string)($item['category_name'] ?? ''),
                'image_url'     => (string)($item['image_url'] ?? ''),
                'tax_rate'      => (float)($item['tax_rate'] ?? 0),
            ];
        }

        $cart[$menuItemId]['quantity'] = max(0, (int)($cart[$menuItemId]['quantity'] ?? 0)) + $quantity;
        $this->customerModel->setCart($context['brand_id'], $context['branch_id'], $context['table_code'], $cart);

        $this->success('Item added to cart.', [
            'cart' => $this->customerModel->rebuildCartSummary($cart),
        ]);
    }

    protected function updateCartQty(array $input): void
    {
        if ($this->requestMethod() !== 'POST') {
            $this->error('Invalid request method.', 405);
        }

        $context = $this->resolveContext($input);
        $menuItemId = trim((string)($input['menu_item_id'] ?? $input['item_id'] ?? ''));
        $quantity = (int)($input['quantity'] ?? 1);

        if ($menuItemId === '') {
            $this->error('menu_item_id is required.', 400);
        }

        $cart = $this->customerModel->getCart($context['brand_id'], $context['branch_id'], $context['table_code']);

        if (!isset($cart[$menuItemId])) {
            $this->error('Cart item not found.', 404);
        }

        if ($quantity <= 0) {
            unset($cart[$menuItemId]);
        } else {
            $cart[$menuItemId]['quantity'] = $quantity;
        }

        $this->customerModel->setCart($context['brand_id'], $context['branch_id'], $context['table_code'], $cart);

        $this->success('Cart updated.', [
            'cart' => $this->customerModel->rebuildCartSummary($cart),
        ]);
    }

    protected function removeFromCart(array $input): void
    {
        if ($this->requestMethod() !== 'POST') {
            $this->error('Invalid request method.', 405);
        }

        $context = $this->resolveContext($input);
        $menuItemId = trim((string)($input['menu_item_id'] ?? $input['item_id'] ?? ''));

        if ($menuItemId === '') {
            $this->error('menu_item_id is required.', 400);
        }

        $cart = $this->customerModel->getCart($context['brand_id'], $context['branch_id'], $context['table_code']);

        if (!isset($cart[$menuItemId])) {
            $this->error('Cart item not found.', 404);
        }

        unset($cart[$menuItemId]);
        $this->customerModel->setCart($context['brand_id'], $context['branch_id'], $context['table_code'], $cart);

        $this->success('Item removed from cart.', [
            'cart' => $this->customerModel->rebuildCartSummary($cart),
        ]);
    }

    protected function clearCart(array $input): void
    {
        if ($this->requestMethod() !== 'POST') {
            $this->error('Invalid request method.', 405);
        }

        $context = $this->resolveContext($input);
        $this->customerModel->clearCart($context['brand_id'], $context['branch_id'], $context['table_code']);

        $this->success('Cart cleared.', [
            'cart' => $this->customerModel->rebuildCartSummary([]),
        ]);
    }

    protected function placeOrder(array $input): void
    {
        if ($this->requestMethod() !== 'POST') {
            $this->error('Invalid request method.', 405);
        }

        $context = $this->resolveContext($input);
        $table = $this->resolvedTable($context);

        if (empty($table['id'])) {
            $this->error('Table not found for the selected context.', 404);
        }

        $tableId = (string)$table['id'];
        $cart = $this->customerModel->getCart($context['brand_id'], $context['branch_id'], $context['table_code']);

        if (empty($cart)) {
            $this->error('Cart is empty.', 400);
        }

        $notes = trim((string)($input['notes'] ?? ''));
        $customerCount = max(1, (int)($input['customer_count'] ?? 1));

        $this->customerModel->begin();

        try {
            $existingOrder = $this->customerModel->getActiveOrderForTable(
                $context['brand_id'],
                $context['branch_id'],
                $tableId
            ) ?? [];

            if (!empty($existingOrder['id'])) {
                $orderId = (string)$existingOrder['id'];
            } else {
                $orderId = $this->customerModel->createOrder(
                    $context['brand_id'],
                    $context['branch_id'],
                    $tableId,
                    'customer_pad',
                    'dine_in',
                    $customerCount,
                    $notes !== '' ? $notes : null
                );

                if ($orderId === null) {
                    throw new \RuntimeException('Unable to create order.');
                }

                if (!$this->customerModel->assignOrderToTable($tableId, $orderId)) {
                    throw new \RuntimeException('Unable to link order to table.');
                }
            }

            foreach ($cart as $cartItem) {
                $menuItemId = (string)($cartItem['menu_item_id'] ?? '');
                $menuItem = $this->customerModel->getMenuItemDetail($context['brand_id'], $context['branch_id'], $menuItemId);

                if (!$menuItem) {
                    throw new \RuntimeException('One or more cart items are invalid.');
                }

                $price = (float)($menuItem['selling_price'] ?? $menuItem['base_price'] ?? 0);
                $qty = max(1, (int)($cartItem['quantity'] ?? 1));
                $stationId = !empty($menuItem['default_kitchen_station_id'])
                    ? (string)$menuItem['default_kitchen_station_id']
                    : null;

                $itemId = $this->customerModel->createOrderItem(
                    $context['brand_id'],
                    $context['branch_id'],
                    $orderId,
                    $menuItemId,
                    (string)($menuItem['name'] ?? 'Menu Item'),
                    $price,
                    $qty,
                    $stationId,
                    trim((string)($cartItem['special_instructions'] ?? ''))
                );

                if ($itemId === null) {
                    throw new \RuntimeException('Unable to create order item.');
                }
            }

            if (!$this->customerModel->recalculateOrderTotals($orderId)) {
                throw new \RuntimeException('Unable to recalculate order totals.');
            }

            if (!$this->customerModel->markTableOccupied($tableId, $orderId)) {
                throw new \RuntimeException('Unable to mark table occupied.');
            }

            $this->customerModel->clearCart($context['brand_id'], $context['branch_id'], $context['table_code']);

            $order = $this->customerModel->getOrderById($orderId) ?? [];
            $items = $this->customerModel->getOrderItemsForTracking($orderId);

            $this->customerModel->pushRealtimeEvent(
                $context['brand_id'],
                $context['branch_id'],
                'order.placed',
                'order',
                $orderId,
                [
                    'table_id'    => $tableId,
                    'table_code'  => (string)($table['table_code'] ?? ''),
                    'order_number'=> (string)($order['order_number'] ?? ''),
                    'item_count'  => count($items),
                    'grand_total' => (float)($order['grand_total'] ?? 0),
                ]
            );

            $this->customerModel->commit();

            $this->success('Order placed successfully.', [
                'order'       => $order,
                'order_items' => $items,
                'cart'        => $this->customerModel->rebuildCartSummary([]),
            ]);
        } catch (Throwable $e) {
            $this->customerModel->rollback();
            log_message('error', 'RestCustomerController::placeOrder failed: ' . $e->getMessage());
            $this->error('Unable to place order right now.', 500);
        }
    }

    protected function requestBill(array $input): void
    {
        if ($this->requestMethod() !== 'POST') {
            $this->error('Invalid request method.', 405);
        }

        $context = $this->resolveContext($input);
        $table = $this->resolvedTable($context);

        if (empty($table['id'])) {
            $this->error('Table not found for the selected context.', 404);
        }

        $tableId = (string)$table['id'];
        $activeOrder = $this->customerModel->getActiveOrderForTable($context['brand_id'], $context['branch_id'], $tableId);

        if (empty($activeOrder['id'])) {
            $this->error('No active order found for this table.', 404);
        }

        $orderId = (string)$activeOrder['id'];
        $existingBill = $this->customerModel->getBillByOrderId($orderId);

        if (!empty($existingBill['id'])) {
            $this->success('Bill already exists.', [
                'bill' => $existingBill,
            ]);
        }

        $this->customerModel->begin();

        try {
            $billId = $this->customerModel->createBillFromOrder(
                $context['brand_id'],
                $context['branch_id'],
                $tableId,
                $orderId
            );

            if ($billId === null) {
                throw new \RuntimeException('Unable to create bill.');
            }

            if (!$this->customerModel->markOrderBillRequested($orderId, $billId)) {
                throw new \RuntimeException('Unable to update order bill request.');
            }

            if (!$this->customerModel->assignBillToTable($tableId, $billId)) {
                throw new \RuntimeException('Unable to update table bill reference.');
            }

            $serviceRequestId = $this->customerModel->createServiceRequest(
                $context['brand_id'],
                $context['branch_id'],
                $tableId,
                $orderId,
                'bill',
                'Customer requested bill.'
            );

            $bill = $this->customerModel->getBillById($billId) ?? [];

            $this->customerModel->pushRealtimeEvent(
                $context['brand_id'],
                $context['branch_id'],
                'bill.requested',
                'bill',
                $billId,
                [
                    'table_id'           => $tableId,
                    'table_code'         => (string)($table['table_code'] ?? ''),
                    'order_id'           => $orderId,
                    'service_request_id' => $serviceRequestId,
                    'total_amount'       => (float)($bill['total_amount'] ?? 0),
                ]
            );

            $this->customerModel->commit();

            $this->success('Bill requested successfully.', [
                'bill' => $bill,
            ]);
        } catch (Throwable $e) {
            $this->customerModel->rollback();
            log_message('error', 'RestCustomerController::requestBill failed: ' . $e->getMessage());
            $this->error('Unable to request bill right now.', 500);
        }
    }

    protected function realtimeEvents(array $input): void
    {
        if ($this->requestMethod() !== 'GET') {
            $this->error('Invalid request method.', 405);
        }

        $context = $this->resolveContext($input);
        $afterId = max(0, (int)($_GET['after_id'] ?? $input['after_id'] ?? 0));

        $events = $this->customerModel->getRealtimeEvents(
            $context['brand_id'],
            $context['branch_id'],
            $afterId,
            100
        );

        $this->success('Realtime events loaded', [
            'events' => $events,
        ]);
    }
}
