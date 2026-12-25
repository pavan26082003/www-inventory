<?php

namespace App\Services\Sales;

/**
 * Pack → dispatch → POD fulfilment workflow for Sales Orders.
 * PHP 7.4 compatible.
 */
class SalesFulfilmentService
{
    /** @var SalesOrderService */
    protected $orders;
    /** @var \App\Models\Sales\SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;
    /** @var SalesAuditService */
    protected $audit;

    public function __construct()
    {
        $this->orders = new SalesOrderService();
        $this->model = new \App\Models\Sales\SalesBaseModel();
        $this->access = new SalesAccessService();
        $this->audit = new SalesAuditService($this->model);
    }

    public function list(array $context, array $filters = array()): array
    {
        return $this->orders->listDeliveries($context, $filters);
    }

    public function board(array $context): array
    {
        $this->access->assertCan($context, 'orders.view');
        if (!$this->model->tableExists('sales_orders')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_orders');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        $builder->whereNotIn('status', array('Cancelled'));
        $orders = $builder->orderBy('id', 'DESC')->limit(80)->get()->getResultArray();
        $items = array();
        foreach ($orders as $order) {
            $items[] = $this->summary($order, $this->latestDelivery((int) $order['id']));
        }
        return array('items' => $items, 'total' => count($items));
    }

    public function workspace(array $context, string $ref): array
    {
        $this->access->assertCan($context, 'orders.view');
        $found = $this->findDeliveryTarget($context, $ref);
        if (!$found) {
            throw new \InvalidArgumentException('Delivery was not found.');
        }
        return $this->workspaceDto($found['order'], $found['delivery']);
    }

    public function save(array $context, string $ref, array $payload, $file = null): array
    {
        $this->access->assertCan($context, 'orders.edit');
        $found = $this->findDeliveryTarget($context, $ref);
        if (!$found) {
            throw new \InvalidArgumentException('Delivery was not found.');
        }
        $order = $found['order'];
        $status = trim((string) ($payload['status'] ?? 'Pending'));
        $allowed = array('Pending', 'Packed', 'Dispatched', 'In Transit', 'Delivered');
        if (!in_array($status, $allowed, true)) {
            $status = 'Pending';
        }
        if (!$this->model->tableExists('sales_deliveries')) {
            throw new \RuntimeException('Deliveries are not installed.');
        }
        $delivery = $found['delivery'];
        $now = date('Y-m-d H:i:s');
        $fields = array('status' => $status, 'updated_at' => $now);
        $this->putField($fields, 'transporter', (string) ($payload['transporter'] ?? ''));
        $this->putField($fields, 'tracking_no', (string) ($payload['tracking'] ?? $payload['tracking_no'] ?? ''));
        $this->putField($fields, 'challan_no', (string) ($payload['challan'] ?? $payload['challan_no'] ?? ''));
        $this->putField($fields, 'notes', (string) ($payload['notes'] ?? ''));
        if ($status === 'Delivered') {
            $this->putField($fields, 'delivered_at', $now);
        }
        if (!$delivery) {
            $deliveryNo = $this->model->nextNumber($context, 'DLV', 'DLV-');
            $fields['delivery_no'] = $deliveryNo;
            $fields['company_id'] = (int) ($order['company_id'] ?? 1);
            $fields['brand_id'] = (int) ($order['brand_id'] ?? 1);
            $fields['order_id'] = (int) $order['id'];
            $fields['account_id'] = $order['account_id'] ?? null;
            $fields['owner_user_id'] = $this->model->userId($context);
            $fields['created_by'] = $this->model->userId($context);
            $fields['created_at'] = $now;
            $this->model->db()->table('sales_deliveries')->insert($this->onlyColumns($fields));
            $delivery = $this->model->db()->table('sales_deliveries')->where('id', (int) $this->model->db()->insertID())->get()->getRowArray();
        } else {
            $this->model->db()->table('sales_deliveries')->where('id', (int) $delivery['id'])->update($this->onlyColumns($fields));
            $delivery = $this->model->db()->table('sales_deliveries')->where('id', (int) $delivery['id'])->get()->getRowArray();
        }
        if ($file && is_object($file) && $file->isValid() && $file->getSize() > 0) {
            $delivery = $this->storePodFile($delivery, $file);
        } elseif (trim((string) ($payload['pod'] ?? '')) !== '' && !$this->isStoredPod((string) ($delivery['pod_ref'] ?? ''))) {
            $this->model->db()->table('sales_deliveries')->where('id', (int) $delivery['id'])->update($this->onlyColumns(array(
                'pod_ref' => trim((string) $payload['pod']),
            )));
            $delivery = $this->model->db()->table('sales_deliveries')->where('id', (int) $delivery['id'])->get()->getRowArray();
        }
        $orderUpdate = array('fulfilment_status' => $status, 'updated_at' => $now);
        if (!in_array((string) ($order['status'] ?? ''), array('Cancelled', 'Closed'), true)) {
            if ($status === 'Delivered') {
                $orderUpdate['status'] = 'Delivered';
                $orderUpdate['fulfilment_status'] = 'Complete';
            } elseif ($status === 'Dispatched' || $status === 'In Transit') {
                $orderUpdate['status'] = $status === 'In Transit' ? 'In Transit' : 'Dispatched';
                $orderUpdate['fulfilment_status'] = 'Dispatched';
            } elseif ($status === 'Packed' || $status === 'Ready to Pack') {
                $orderUpdate['status'] = $status;
                $orderUpdate['fulfilment_status'] = $status;
            }
        }
        $this->model->db()->table('sales_orders')->where('id', (int) $order['id'])->update($this->onlyOrderColumns($orderUpdate));
        if ($status === 'Delivered' && $this->model->tableExists('sales_order_items') && $this->model->db()->fieldExists('delivered_quantity', 'sales_order_items')) {
            $lines = $this->model->db()->table('sales_order_items')->where('order_id', (int) $order['id'])->get()->getResultArray();
            $seen = array();
            foreach ($lines as $line) {
                $sig = strtolower(trim((string) ($line['product_name'] ?? ''))) . '|' . (string) ($line['quantity'] ?? '');
                if (isset($seen[$sig])) {
                    continue;
                }
                $seen[$sig] = true;
                $this->model->db()->table('sales_order_items')->where('id', (int) $line['id'])->update(array(
                    'delivered_quantity' => (float) ($line['quantity'] ?? 0),
                ));
            }
        }
        $this->audit->log($context, 'delivery', (int) ($delivery['id'] ?? 0), 'update', null, array('status' => $status));
        if ($status === 'Delivered' && (string) ($order['fulfilment_status'] ?? '') !== 'Delivered') {
            try {
                (new SalesPostSaleService())->onCommercialEvent($context, (int) $order['id'], 'delivered');
            } catch (\Throwable $e) {
                log_message('error', 'Post-sale thank-you email was not sent: ' . $e->getMessage());
            }
        }
        return $this->workspaceDto($order, $delivery);
    }

    public function podFile(array $context, string $ref): array
    {
        $found = $this->findDeliveryTarget($context, $ref);
        if (!$found || empty($found['delivery']['pod_ref']) || !$this->isStoredPod((string) $found['delivery']['pod_ref'])) {
            throw new \InvalidArgumentException('No POD file is attached.');
        }
        $relative = str_replace('\\', '/', (string) $found['delivery']['pod_ref']);
        $full = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!is_file($full)) {
            throw new \InvalidArgumentException('POD file is missing.');
        }
        return array('path' => $full, 'name' => basename($full));
    }

    public function handover(array $context, int $orderId, array $payload): array
    {
        $dto = $this->orders->handover($context, $orderId, $payload);
        $this->advanceDelivery($context, $orderId, 'Ready to Pack', $payload);
        return $dto;
    }

    public function pack(array $context, $orderRef, array $payload = array()): array
    {
        $order = $this->orders->findByRef($context, $orderRef);
        if (!$order) {
            throw new \InvalidArgumentException('Sales order not found.');
        }
        $this->advanceDelivery($context, (int) $order['id'], 'Packed', $payload);
        return $this->orders->get($context, (int) $order['id']);
    }

    public function dispatch(array $context, $orderRef, array $payload = array()): array
    {
        $order = $this->orders->findByRef($context, $orderRef);
        if (!$order) {
            throw new \InvalidArgumentException('Sales order not found.');
        }
        $payload['status'] = 'Dispatched';
        $this->advanceDelivery($context, (int) $order['id'], 'Dispatched', $payload);
        try {
            $this->sendDispatchEmail($context, $order, $payload);
        } catch (\Throwable $e) {
        }
        try {
            (new SalesOrderService())->createInvoice($context, (int) $order['id'], array('rule' => 'on_dispatch'));
        } catch (\Throwable $e) {
        }
        return $this->orders->get($context, (int) $order['id']);
    }

    public function inTransit(array $context, $orderRef, array $payload = array()): array
    {
        $order = $this->orders->findByRef($context, $orderRef);
        if (!$order) {
            throw new \InvalidArgumentException('Sales order not found.');
        }
        return $this->advanceDelivery($context, (int) $order['id'], 'In Transit', $payload);
    }

    public function deliver(array $context, $orderRef, array $payload = array(), $file = null): array
    {
        $order = $this->orders->findByRef($context, $orderRef);
        if (!$order) {
            throw new \InvalidArgumentException('Sales order not found.');
        }
        if ($file && is_object($file) && method_exists($file, 'getError') && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (!$file->isValid()) {
                throw new \InvalidArgumentException('The proof file could not be read. Choose it again.');
            }
        } else {
            $file = null;
        }
        $payload['delivered_at'] = date('Y-m-d H:i:s');
        $this->advanceDelivery($context, (int) $order['id'], 'Delivered', $payload);
        if ($file) {
            $delivery = $this->latestDelivery((int) $order['id']);
            if (!$delivery) {
                throw new \RuntimeException('Delivery record was not created.');
            }
            $this->storePodFile($delivery, $file);
        }
        $this->model->db()->table('sales_orders')->where('id', (int) $order['id'])->update($this->onlyOrderColumns(array(
            'status' => 'Delivered',
            'fulfilment_status' => 'Complete',
            'updated_by' => $this->model->userId($context),
        )));
        try {
            $this->sendDeliveryEmail($context, $order, $payload);
        } catch (\Throwable $e) {
        }
        return $this->orders->get($context, (int) $order['id']);
    }

    protected function advanceDelivery(array $context, int $orderId, $status, array $payload): array
    {
        $this->access->assertCan($context, 'orders.edit');
        $this->ensureDeliveryColumns();
        if (!$this->model->tableExists('sales_deliveries')) {
            throw new \RuntimeException('Deliveries table is not installed.');
        }
        $delivery = $this->model->db()->table('sales_deliveries')->where('order_id', $orderId)->orderBy('id', 'DESC')->get()->getRowArray();
        $order = $this->model->db()->table('sales_orders')->where('id', $orderId)->get()->getRowArray();
        if (!$delivery) {
            $deliveryNo = $this->model->nextNumber($context, 'DLV', 'DLV-');
            $insert = array(
                'delivery_no' => $deliveryNo,
                'company_id' => $order['company_id'] ?? 1,
                'brand_id' => $order['brand_id'] ?? 1,
                'order_id' => $orderId,
                'account_id' => $order['account_id'] ?? null,
                'status' => $status,
                'owner_user_id' => $this->model->userId($context),
                'created_by' => $this->model->userId($context),
                'created_at' => date('Y-m-d H:i:s'),
            );
            $this->applyDeliveryFields($insert, $payload);
            $this->model->db()->table('sales_deliveries')->insert($this->onlyColumns($insert));
            $delivery = $this->model->db()->table('sales_deliveries')->where('id', (int) $this->model->db()->insertID())->get()->getRowArray();
        } else {
            $update = array('status' => $status, 'updated_at' => date('Y-m-d H:i:s'));
            $this->applyDeliveryFields($update, $payload);
            $this->model->db()->table('sales_deliveries')->where('id', (int) $delivery['id'])->update($this->onlyColumns($update));
            $delivery = $this->model->db()->table('sales_deliveries')->where('id', (int) $delivery['id'])->get()->getRowArray();
        }
        $this->syncOrderStatus($context, $orderId, $status);
        $this->audit->log($context, 'delivery', (int) $delivery['id'], 'update', null, array('status' => $status));
        return $this->deliveryDto($delivery, $order);
    }

    protected function syncOrderStatus(array $context, int $orderId, $status): void
    {
        $map = array(
            'Ready to Pack' => array('Ready to Pack', 'Ready to Pack'),
            'Packed' => array('Packed', 'Packed'),
            'Dispatched' => array('Dispatched', 'Dispatched'),
            'In Transit' => array('In Transit', 'Dispatched'),
            'Delivered' => array('Delivered', 'Complete'),
        );
        if (!isset($map[$status])) {
            return;
        }
        $order = $this->model->db()->table('sales_orders')->where('id', $orderId)->get()->getRowArray();
        if (!$order) {
            return;
        }
        if (in_array((string) ($order['status'] ?? ''), array('Cancelled', 'Closed'), true)) {
            return;
        }
        $update = array(
            'status' => $map[$status][0],
            'fulfilment_status' => $map[$status][1],
            'updated_at' => date('Y-m-d H:i:s'),
            'updated_by' => $this->model->userId($context),
        );
        $this->model->db()->table('sales_orders')->where('id', $orderId)->update($this->onlyOrderColumns($update));
    }

    protected function ensureDeliveryColumns(): void
    {
        if (!$this->model->tableExists('sales_deliveries')) {
            return;
        }
        $cols = array(
            'transporter' => 'VARCHAR(120) NULL',
            'tracking_no' => 'VARCHAR(120) NULL',
            'challan_no' => 'VARCHAR(80) NULL',
            'pod_ref' => 'VARCHAR(255) NULL',
            'notes' => 'TEXT NULL',
            'updated_at' => 'DATETIME NULL',
        );
        foreach ($cols as $name => $ddl) {
            try {
                if (!$this->model->db()->fieldExists($name, 'sales_deliveries')) {
                    $this->model->db()->query('ALTER TABLE `sales_deliveries` ADD COLUMN `' . $name . '` ' . $ddl);
                }
            } catch (\Throwable $e) {
            }
        }
    }

    protected function applyDeliveryFields(array &$row, array $payload): void
    {
        $map = array(
            'transporter' => 'transporter',
            'tracking' => 'tracking_no',
            'tracking_no' => 'tracking_no',
            'challan' => 'challan_no',
            'challan_no' => 'challan_no',
            'pod' => 'pod_ref',
            'pod_ref' => 'pod_ref',
            'note' => 'notes',
            'notes' => 'notes',
            'delivered_at' => 'delivered_at',
            'handover_to' => 'handover_to',
        );
        foreach ($map as $from => $col) {
            if (isset($payload[$from]) && $payload[$from] !== '') {
                $row[$col] = $payload[$from];
            }
        }
    }

    protected function deliveryDto(array $row, $order = null): array
    {
        return array(
            'numeric_id' => (int) $row['id'],
            'id' => (string) ($row['delivery_no'] ?? ''),
            'order' => $order ? (string) ($order['order_no'] ?? $row['order_id']) : (string) ($row['order_id'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'transporter' => (string) ($row['transporter'] ?? ''),
            'tracking' => (string) ($row['tracking_no'] ?? ''),
            'challan' => (string) ($row['challan_no'] ?? ''),
            'pod' => (string) ($row['pod_ref'] ?? ''),
            'delivered_at' => (string) ($row['delivered_at'] ?? ''),
        );
    }

    protected function sendDispatchEmail(array $context, array $order, array $payload): void
    {
        $to = $this->customerEmail($order);
        if ($to === '') {
            return;
        }
        $tracking = (string) ($payload['tracking'] ?? ($payload['tracking_no'] ?? ''));
        $challan = (string) ($payload['challan'] ?? ($payload['challan_no'] ?? ''));
        $html = '<p>Your order <strong>' . htmlspecialchars((string) $order['order_no']) . '</strong> has been dispatched.</p>'
            . '<p>Challan: ' . htmlspecialchars($challan) . '<br>Tracking: ' . htmlspecialchars($tracking) . '</p>';
        $mail = new SalesMailService();
        $sent = $mail->sendHtml((int) $order['brand_id'], $to, 'Order ' . $order['order_no'] . ' dispatched', $html, strip_tags($html), array(), array('from_name' => (string) ($context['display_name'] ?? 'Sales')));
        (new SalesEmailLogService())->log($context, array(
            'entity_type' => 'order', 'entity_id' => (int) $order['id'], 'entity_ref' => (string) $order['order_no'],
            'kind' => 'dispatch', 'to_email' => $to, 'subject' => 'Order dispatched',
            'body_html' => $html, 'delivery_status' => !empty($sent['success']) ? 'Sent' : 'Failed',
        ));
    }

    protected function sendDeliveryEmail(array $context, array $order, array $payload): void
    {
        $to = $this->customerEmail($order);
        if ($to === '') {
            return;
        }
        $html = '<p>Delivery confirmed for order <strong>' . htmlspecialchars((string) $order['order_no']) . '</strong>.</p>'
            . '<p>POD: ' . htmlspecialchars((string) ($payload['pod'] ?? ($payload['pod_ref'] ?? ''))) . '</p>';
        $mail = new SalesMailService();
        $sent = $mail->sendHtml((int) $order['brand_id'], $to, 'Order ' . $order['order_no'] . ' delivered', $html, strip_tags($html));
        (new SalesEmailLogService())->log($context, array(
            'entity_type' => 'order', 'entity_id' => (int) $order['id'], 'entity_ref' => (string) $order['order_no'],
            'kind' => 'delivery', 'to_email' => $to, 'subject' => 'Order delivered',
            'body_html' => $html, 'delivery_status' => !empty($sent['success']) ? 'Sent' : 'Failed',
        ));
    }

    protected function summary(array $order, ?array $delivery): array
    {
        $lines = $this->orderLines((int) $order['id']);
        $names = array();
        $qty = 0.0;
        foreach ($lines as $line) {
            $names[] = $line['product'];
            $qty += (float) $line['qty'];
        }
        $names = array_values(array_unique(array_filter($names)));
        $productLabel = implode(', ', array_slice($names, 0, 3));
        if (count($names) > 3) {
            $productLabel .= ' +' . (count($names) - 3) . ' more';
        }
        $account = !empty($order['account_id']) && $this->model->tableExists('sales_accounts')
            ? $this->model->db()->table('sales_accounts')->select('name')->where('id', (int) $order['account_id'])->get()->getRowArray()
            : null;
        $status = $this->salesStatus($delivery ? (string) ($delivery['status'] ?? '') : (string) ($order['fulfilment_status'] ?? ''));
        $pod = (string) ($delivery['pod_ref'] ?? '');
        return array(
            'id' => (string) ($order['order_no'] ?? ''),
            'delivery_no' => (string) ($delivery['delivery_no'] ?? ''),
            'order' => (string) ($order['order_no'] ?? ''),
            'customer' => (string) ($account['name'] ?? ''),
            'products' => $productLabel,
            'qty' => $qty,
            'status' => $status,
            'transporter' => (string) ($delivery['transporter'] ?? ''),
            'tracking' => (string) ($delivery['tracking_no'] ?? ''),
            'challan' => (string) ($delivery['challan_no'] ?? ''),
            'pod' => $this->isStoredPod($pod) ? 'Attached' : $pod,
            'delivered_at' => (string) ($delivery['delivered_at'] ?? ''),
        );
    }

    protected function workspaceDto(array $order, ?array $delivery): array
    {
        $row = $this->summary($order, $delivery);
        $pod = (string) ($delivery['pod_ref'] ?? '');
        $row['lines'] = $this->orderLines((int) $order['id']);
        $row['notes'] = (string) ($delivery['notes'] ?? '');
        $row['pod_file'] = $this->isStoredPod($pod);
        $row['pod_name'] = $row['pod_file'] ? basename(str_replace('\\', '/', $pod)) : $pod;
        $row['pod'] = $row['pod_name'];
        return $row;
    }

    protected function orderLines(int $orderId): array
    {
        if ($orderId <= 0 || !$this->model->tableExists('sales_order_items')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_order_items')->where('order_id', $orderId)->orderBy('id', 'ASC')->get()->getResultArray();
        $out = array();
        $seen = array();
        foreach ($rows as $row) {
            $sig = strtolower(trim((string) ($row['product_name'] ?? ''))) . '|' . (string) ($row['quantity'] ?? '') . '|' . (string) ($row['line_total'] ?? '');
            if (isset($seen[$sig])) {
                continue;
            }
            $seen[$sig] = true;
            $out[] = array(
                'product' => (string) ($row['product_name'] ?? 'Item'),
                'qty' => (float) ($row['quantity'] ?? 0),
                'uom' => (string) ($row['uom'] ?? ''),
            );
        }
        return $out;
    }

    protected function latestDelivery(int $orderId): ?array
    {
        if ($orderId <= 0 || !$this->model->tableExists('sales_deliveries')) {
            return null;
        }
        $row = $this->model->db()->table('sales_deliveries')->where('order_id', $orderId)->orderBy('id', 'DESC')->get()->getRowArray();
        return $row ?: null;
    }

    protected function findDeliveryTarget(array $context, string $ref): ?array
    {
        $ref = trim(rawurldecode($ref));
        if ($ref === '') {
            return null;
        }
        $order = $this->orders->findByRef($context, $ref);
        $delivery = null;
        if (!$order && $this->model->tableExists('sales_deliveries')) {
            $builder = $this->model->db()->table('sales_deliveries')->where('delivery_no', $ref);
            $this->model->applyTenant($builder, $context);
            $delivery = $builder->get()->getRowArray() ?: null;
            if ($delivery && !empty($delivery['order_id'])) {
                $order = $this->orders->find($context, (int) $delivery['order_id']);
            }
        }
        if (!$order) {
            return null;
        }
        if (!$delivery) {
            $delivery = $this->latestDelivery((int) $order['id']);
        }
        return array('order' => $order, 'delivery' => $delivery);
    }

    protected function salesStatus(string $status): string
    {
        $status = trim($status);
        $map = array(
            'Handover' => 'Pending',
            'Ready to Pack' => 'Pending',
            'Processing' => 'Pending',
            'Partial' => 'Dispatched',
            'Complete' => 'Delivered',
            'Awaiting Inventory' => 'Pending',
        );
        if (isset($map[$status])) {
            return $map[$status];
        }
        if (in_array($status, array('Pending', 'Packed', 'Dispatched', 'In Transit', 'Delivered'), true)) {
            return $status;
        }
        return $status !== '' ? $status : 'Pending';
    }

    protected function putField(array &$row, string $column, string $value): void
    {
        if ($value === '' || !$this->model->db()->fieldExists($column, 'sales_deliveries')) {
            return;
        }
        $row[$column] = $value;
    }

    protected function onlyColumns(array $row): array
    {
        $out = array();
        foreach ($row as $key => $value) {
            if ($this->model->db()->fieldExists($key, 'sales_deliveries')) {
                $out[$key] = $value;
            }
        }
        return $out;
    }

    protected function onlyOrderColumns(array $row): array
    {
        $out = array();
        foreach ($row as $key => $value) {
            if ($this->model->db()->fieldExists($key, 'sales_orders')) {
                $out[$key] = $value;
            }
        }
        return $out;
    }

    protected function isStoredPod(string $ref): bool
    {
        return strpos(str_replace('\\', '/', $ref), 'uploads/sales/pod/') === 0;
    }

    protected function storePodFile(array $delivery, $file): array
    {
        if ((int) $file->getSize() > 8 * 1024 * 1024) {
            throw new \InvalidArgumentException('POD file must be 8 MB or smaller.');
        }
        $extension = strtolower((string) $file->getClientExtension());
        if ($extension === '') {
            $extension = strtolower((string) pathinfo((string) $file->getClientName(), PATHINFO_EXTENSION));
        }
        $allowed = array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'doc', 'docx');
        if (!in_array($extension, $allowed, true)) {
            throw new \InvalidArgumentException('Proof must be a photo, PDF, or Word document.');
        }
        $company = (int) ($delivery['company_id'] ?? 1);
        $relativeDir = 'uploads/sales/pod/' . $company;
        $directory = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to store the POD.');
        }
        $original = preg_replace('/[^A-Za-z0-9._-]/', '', (string) $file->getClientName());
        if ($original === '' || $original === null) {
            $original = 'pod.' . $extension;
        }
        $stored = (string) ($delivery['delivery_no'] ?? 'DLV') . '-' . date('YmdHis') . '-' . $original;
        $file->move($directory, $stored, true);
        $relative = $relativeDir . '/' . $stored;
        $this->model->db()->table('sales_deliveries')->where('id', (int) $delivery['id'])->update($this->onlyColumns(array(
            'pod_ref' => $relative,
        )));
        return $this->model->db()->table('sales_deliveries')->where('id', (int) $delivery['id'])->get()->getRowArray() ?: $delivery;
    }

    protected function customerEmail(array $order): string
    {
        if (empty($order['account_id']) || !$this->model->tableExists('sales_accounts')) {
            return '';
        }
        $acc = $this->model->db()->table('sales_accounts')->where('id', (int) $order['account_id'])->get()->getRowArray();
        $email = strtolower(trim((string) ($acc['email'] ?? '')));
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }
}
