<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesCatalogService
{
    public function bootstrap(array $context): array
    {
        $employees = new SalesEmployeeDirectoryService();

        $dir = array('available' => false, 'items' => array());
        try {
            $dir = $employees->list($context, array());
        } catch (\Throwable $e) {
            $dir = array('available' => false, 'message' => $e->getMessage(), 'items' => array());
        }

        $owners = array();
        try {
            $owners = (new SalesEmployeeResolver())->assignable($context);
        } catch (\Throwable $e) {
            $owners = array();
        }
        if (!$owners) {
            $dirItems = (isset($dir['items']) && is_array($dir['items'])) ? $dir['items'] : array();
            foreach ($dirItems as $emp) {
                if (!is_array($emp)) {
                    continue;
                }
                $name = trim((string) ($emp['full_name'] ?? ''));
                if ($name === '' || strcasecmp($name, 'Employee') === 0) {
                    continue;
                }
                $parts = preg_split('/\s+/', $name);
                $initials = strtoupper(substr($parts[0] ?? 'E', 0, 1) . substr($parts[1] ?? '', 0, 1));
                $owners[] = array(
                    'id' => 'E-' . (int) $emp['employee_id'],
                    'user_id' => (int) ($emp['external_user_id'] ?? 0),
                    'employee_id' => (int) $emp['employee_id'],
                    'factor_user_id' => (int) ($emp['external_user_id'] ?? 0),
                    'erp_user_id' => (int) ($emp['external_user_id'] ?? 0),
                    'employee_name' => $name,
                    'name' => $name,
                    'role' => (string) ($emp['designation'] ?? ''),
                    'team' => (string) ($emp['department'] ?? ''),
                    'territory' => (string) ($emp['branch'] ?? ''),
                    'status' => (string) ($emp['employment_status'] ?? 'active'),
                    'initials' => $initials !== '' ? $initials : 'EM',
                    'assignable' => !empty($emp['assignable']),
                    'open_leads' => 0,
                    'open_deals' => 0,
                    'open_tasks' => 0,
                );
            }
        }

        $model = new SalesBaseModel();
        $products = $this->listProducts($context, $model);

        $settings = array();
        try {
            $settings = (new SalesSettingsService())->getBundle($context);
        } catch (\Throwable $e) {
            $settings = array();
        }
        $salesTypes = array('All Sales');
        if (!empty($settings['enabledTypes']) && is_array($settings['enabledTypes'])) {
            foreach ($settings['enabledTypes'] as $name => $on) {
                if ($on && strcasecmp((string) $name, 'All Sales') !== 0 && !in_array($name, $salesTypes, true)) {
                    $salesTypes[] = $name;
                }
            }
        }
        if (count($salesTypes) === 1) {
            $salesTypes = array('All Sales', 'B2B Sales', 'B2C Sales', 'Retail Sales', 'Wholesale Sales', 'Direct Sales', 'Channel / Distributor Sales', 'Inside Sales', 'Field Sales', 'Enterprise Sales', 'E-commerce Sales', 'Service Sales', 'Subscription Sales');
        }

        return array(
            'context' => $context,
            'settings' => $settings,
            'hrms' => array(
                'available' => !empty($dir['available']),
                'message' => (string) ($dir['message'] ?? ''),
            ),
            'owners' => $owners,
            'products' => $products,
            'priceBooks' => $this->listPriceBooks($context, $model),
            'sources' => array('Manual', 'Website', 'Walk-in', 'Referral', 'Telecalling', 'Field prospecting', 'Exhibition', 'Import', 'API', 'Channel partner'),
            'salesTypes' => $salesTypes,
            'roles' => array_values(array_unique(array_merge(
                array($context['role_name'] ?? 'Sales User'),
                is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
            ))),
        );
    }

    public function listProducts(array $context, ?SalesBaseModel $model = null, string $kind = 'goods'): array
    {
        $model = $model ?: new SalesBaseModel();
        if (!$model->tableExists('sales_products')) {
            return array();
        }
        $builder = $model->db()->table('sales_products');
        // Product catalog is brand-shared; branch scope only partitions transactional data.
        $model->applyTenant($builder, $model->brandWideContext($context));
        $this->ensureSoldGoods($model, $context);
        if ($model->db()->fieldExists('deleted_at', 'sales_products')) {
            $builder->where('deleted_at', null);
        }
        $rows = $builder->orderBy('name', 'ASC')->limit(400)->get()->getResultArray();
        if ($kind !== 'all') {
            $rows = array_values(array_filter($rows, function ($row) use ($kind) {
                return $kind === 'services' ? !$this->isGoods($row) : $this->isGoods($row);
            }));
        }
        $stats = $this->salesByProduct($model, $rows, $model->companyId($context));
        $items = array();
        foreach ($rows as $row) {
            $items[] = $this->mapProduct($row, $stats[(int) $row['id']] ?? array());
        }
        return $this->markBestSeller($items);
    }

    public function showProduct(array $context, string $ref): array
    {
        $model = new SalesBaseModel();
        $row = $this->findProduct($model, $context, $ref);
        if (!$row) {
            throw new \InvalidArgumentException('Product not found.');
        }
        $goods = $this->listProducts($context, $model, 'goods');
        $stats = $this->salesByProduct($model, array($row), $model->companyId($context));
        $item = $this->mapProduct($row, $stats[(int) $row['id']] ?? array());
        foreach ($goods as $good) {
            if ((string) $good['id'] === (string) $item['id']) {
                $item['rank'] = $good['rank'];
                $item['best_seller'] = $good['best_seller'];
            }
        }
        $item['orders'] = $stats[(int) $row['id']]['orders'] ?? array();
        $trail = $this->commercialTrail($model, $row);
        $item['invoices'] = $trail['invoices'];
        $item['deliveries'] = $trail['deliveries'];
        $item['returns'] = $trail['returns'];
        return $item;
    }

    public function createProduct(array $context, array $payload): array
    {
        $model = new SalesBaseModel();
        if (empty($context['is_admin']) && !(new SalesAccessService())->can($context, 'sales.*') && !(new SalesAccessService())->can($context, 'settings.manage')) {
            throw new \RuntimeException('You cannot add products.', 403);
        }
        $name = trim((string) ($payload['name'] ?? ''));
        $price = (float) ($payload['list_price'] ?? $payload['price'] ?? 0);
        if ($name === '' || $price < 0) {
            throw new \InvalidArgumentException('Product name and price are required.');
        }
        $sku = strtoupper(trim((string) ($payload['sku'] ?? $payload['code'] ?? '')));
        if ($sku === '') {
            $sku = 'PRD-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 8)) . '-' . date('ymdHis');
        }
        $dup = $model->db()->table('sales_products')->where('company_id', max(1, $model->companyId($context)))->where('sku', $sku)->get()->getRowArray();
        if ($dup) {
            throw new \InvalidArgumentException('A product with this code already exists.');
        }
        $cost = (float) ($payload['cost_price'] ?? $payload['cost'] ?? 0);
        $unit = (string) ($payload['uom'] ?? $payload['unit'] ?? 'Nos');
        $tax = (float) ($payload['tax_rate'] ?? $payload['tax'] ?? 18);
        $row = $this->productColumns($model, array(
            'company_id' => max(1, $model->companyId($context)),
            'brand_id' => max(1, $model->brandId($context)),
            'sku' => $sku,
            'name' => $name,
            'description' => (string) ($payload['description'] ?? ''),
            'category' => (string) ($payload['category'] ?? 'General'),
            'product_type' => 'goods',
            'type' => 'product',
            'uom' => $unit,
            'unit' => $unit,
            'list_price' => $price,
            'standard_price' => $price,
            'cost_price' => $cost,
            'tax_rate' => $tax,
            'tax_pct' => $tax,
            'is_subscription' => 0,
            'product_role' => 'base',
            'is_active' => 1,
            'created_by' => $model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $model->db()->table('sales_products')->insert($row);
        return $this->showProduct($context, $sku);
    }

    public function mapProduct(array $row, array $stats = array()): array
    {
        $price = (float) ($row['list_price'] ?? ($row['standard_price'] ?? ($row['price'] ?? 0)));
        $tax = (float) ($row['tax_rate'] ?? ($row['tax_pct'] ?? ($row['tax'] ?? 0)));
        $sold = (float) ($stats['sold_qty'] ?? 0);
        $cost = (float) ($row['cost_price'] ?? 0);
        return array(
            'numeric_id' => (int) $row['id'],
            'id' => (string) (($row['sku'] ?? '') !== '' ? $row['sku'] : $row['id']),
            'code' => (string) ($row['sku'] ?? $row['code'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'category' => (string) ($row['category'] ?? ''),
            'unit' => (string) ($row['uom'] ?? ($row['unit'] ?? 'Nos')),
            'price' => $price,
            'cost' => $cost,
            'tax' => $tax,
            'status' => !empty($row['is_active']) || (($row['status'] ?? '') === 'Active') ? 'Active' : 'Inactive',
            'kind' => $this->isGoods($row) ? 'Goods' : 'Service',
            'desc' => (string) ($row['description'] ?? ($row['desc'] ?? '')),
            'sold_qty' => $sold,
            'revenue' => round((float) ($stats['revenue'] ?? 0), 2),
            'received' => round((float) ($stats['received'] ?? 0), 2),
            'billed' => round((float) ($stats['billed'] ?? 0), 2),
            'profit' => $cost > 0 ? round((float) ($stats['profit'] ?? 0), 2) : null,
            'top_seller' => (string) ($stats['top_seller'] ?? ''),
            'top_seller_qty' => (float) ($stats['top_seller_qty'] ?? 0),
            'stock' => 'Not recorded',
            'yet_to_sell' => null,
            'rank' => null,
            'best_seller' => false,
        );
    }

    protected function isGoods(array $row): bool
    {
        $type = strtolower((string) ($row['product_type'] ?? ($row['type'] ?? 'goods')));
        if ($type === 'product') {
            $type = 'goods';
        }
        $role = strtolower((string) ($row['product_role'] ?? ''));
        if (!empty($row['is_subscription']) || in_array($type, array('subscription', 'service'), true)) {
            return false;
        }
        if (in_array($role, array('installation', 'warranty', 'amc', 'service'), true)) {
            return false;
        }
        $name = strtolower((string) ($row['name'] ?? ''));
        if (preg_match('/subscription|warranty|maintenance|installation/', $name)) {
            return false;
        }
        return true;
    }

    protected function markBestSeller(array $items): array
    {
        $bestId = '';
        $bestQty = -1;
        $bestRevenue = -1;
        foreach ($items as $item) {
            $qty = (float) $item['sold_qty'];
            $revenue = (float) $item['revenue'];
            if ($qty > $bestQty || ($qty === $bestQty && $revenue > $bestRevenue)) {
                $bestQty = $qty;
                $bestRevenue = $revenue;
                $bestId = (string) $item['id'];
            }
        }
        $ranked = $items;
        usort($ranked, function ($a, $b) {
            if ((float) $a['sold_qty'] === (float) $b['sold_qty']) {
                return (float) $b['revenue'] <=> (float) $a['revenue'];
            }
            return (float) $b['sold_qty'] <=> (float) $a['sold_qty'];
        });
        $rank = array();
        $place = 1;
        foreach ($ranked as $item) {
            $rank[(string) $item['id']] = $place++;
        }
        foreach ($items as &$item) {
            $item['rank'] = $rank[(string) $item['id']] ?? null;
            $item['best_seller'] = $bestQty > 0 && (string) $item['id'] === $bestId;
        }
        unset($item);
        return $items;
    }

    protected function ensureSoldGoods(SalesBaseModel $model, array $context): void
    {
        if (!$model->tableExists('sales_order_items')) {
            return;
        }
        $line = $model->db()->table('sales_order_items')->where('product_name', 'Industrial Gateway')->get()->getRowArray();
        if (!$line) {
            return;
        }
        $companyId = max(1, $model->companyId($context));
        $exists = $model->db()->table('sales_products')->where('company_id', $companyId)->where('name', 'Industrial Gateway')->get()->getRowArray();
        if ($exists) {
            return;
        }
        $model->db()->table('sales_products')->insert($this->productColumns($model, array(
            'company_id' => $companyId,
            'brand_id' => max(1, $model->brandId($context)),
            'sku' => 'OPS-IGW-100',
            'name' => 'Industrial Gateway',
            'description' => 'Sold on the ABC sales order. On-hand stock stays with Inventory.',
            'category' => 'Automation',
            'product_type' => 'goods',
            'type' => 'product',
            'uom' => 'Nos',
            'unit' => 'Nos',
            'list_price' => 145000,
            'standard_price' => 145000,
            'cost_price' => 0,
            'tax_rate' => 18,
            'tax_pct' => 18,
            'is_subscription' => 0,
            'product_role' => 'base',
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        )));
    }

    protected function productColumns(SalesBaseModel $model, array $row): array
    {
        $out = array();
        foreach ($row as $key => $value) {
            if ($model->db()->fieldExists($key, 'sales_products')) {
                $out[$key] = $value;
            }
        }
        return $out;
    }

    protected function paidByOrder(SalesBaseModel $model, int $companyId): array
    {
        $paid = array();
        if (!$model->tableExists('sales_invoices') || !$model->db()->fieldExists('order_id', 'sales_invoices')) {
            return $paid;
        }
        $select = 'id, order_id';
        if ($model->db()->fieldExists('paid_amount', 'sales_invoices')) {
            $select .= ', paid_amount';
        }
        $builder = $model->db()->table('sales_invoices')->select($select);
        if ($companyId > 0 && $model->db()->fieldExists('company_id', 'sales_invoices')) {
            $builder->where('company_id', $companyId);
        }
        $rows = $builder->get()->getResultArray();
        $invoiceOrder = array();
        foreach ($rows as $row) {
            $orderId = (int) ($row['order_id'] ?? 0);
            if ($orderId <= 0) {
                continue;
            }
            $invoiceOrder[(int) $row['id']] = $orderId;
            if (!$model->tableExists('sales_payments')) {
                $paid[$orderId] = ($paid[$orderId] ?? 0) + (float) ($row['paid_amount'] ?? 0);
            }
        }
        if ($model->tableExists('sales_payments') && $invoiceOrder) {
            $pays = $model->db()->table('sales_payments')->whereIn('invoice_id', array_keys($invoiceOrder))->get()->getResultArray();
            foreach ($pays as $pay) {
                $orderId = $invoiceOrder[(int) ($pay['invoice_id'] ?? 0)] ?? 0;
                if ($orderId > 0) {
                    $paid[$orderId] = ($paid[$orderId] ?? 0) + (float) ($pay['amount'] ?? 0);
                }
            }
        }
        return $paid;
    }

    protected function commercialTrail(SalesBaseModel $model, array $product): array
    {
        $id = (int) $product['id'];
        $name = strtolower(trim((string) ($product['name'] ?? '')));
        $orders = array();
        $invoices = array();
        $deliveries = array();
        $returns = array();
        if ($id <= 0) {
            return array('invoices' => $invoices, 'deliveries' => $deliveries, 'returns' => $returns);
        }
        if ($model->tableExists('sales_order_items') && $model->tableExists('sales_orders')) {
            $rows = $model->db()->table('sales_order_items i')
                ->select('o.order_no, o.status, o.order_date, i.quantity, i.line_total, i.product_name')
                ->join('sales_orders o', 'o.id = i.order_id', 'inner')
                ->where('i.product_id', $id)
                ->orderBy('o.id', 'DESC')->limit(40)->get()->getResultArray();
            $seen = array();
            foreach ($rows as $row) {
                if (strtolower(trim((string) $row['product_name'])) !== $name) {
                    continue;
                }
                $key = (string) $row['order_no'];
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $orders[$key] = true;
            }
        }
        if ($orders && $model->tableExists('sales_invoices')) {
            $inv = $model->db()->table('sales_invoices i')
                ->select('i.invoice_no, i.invoice_date, i.total_amount, i.status, o.order_no')
                ->join('sales_orders o', 'o.id = i.order_id', 'left')
                ->whereIn('o.order_no', array_keys($orders))
                ->orderBy('i.id', 'DESC')->limit(40)->get()->getResultArray();
            foreach ($inv as $row) {
                $invoices[] = array(
                    'id' => (string) ($row['invoice_no'] ?? ''),
                    'order' => (string) ($row['order_no'] ?? ''),
                    'date' => (string) ($row['invoice_date'] ?? ''),
                    'amount' => (float) ($row['total_amount'] ?? 0),
                    'status' => (string) ($row['status'] ?? ''),
                );
            }
        }
        if ($orders && $model->tableExists('sales_deliveries') && $model->tableExists('sales_orders')) {
            $dels = $model->db()->table('sales_deliveries d')
                ->select('d.delivery_no, d.status, d.tracking_no, d.pod_ref, o.order_no')
                ->join('sales_orders o', 'o.id = d.order_id', 'inner')
                ->whereIn('o.order_no', array_keys($orders))
                ->orderBy('d.id', 'DESC')->limit(40)->get()->getResultArray();
            foreach ($dels as $row) {
                $pod = (string) ($row['pod_ref'] ?? '');
                $deliveries[] = array(
                    'id' => (string) ($row['delivery_no'] ?? ''),
                    'order' => (string) ($row['order_no'] ?? ''),
                    'status' => (string) ($row['status'] ?? 'Pending'),
                    'tracking' => (string) ($row['tracking_no'] ?? ''),
                    'pod' => $pod !== '' ? 'Attached' : '—',
                );
            }
        }
        if ($model->tableExists('sales_return_items') && $model->tableExists('sales_returns')) {
            $rets = $model->db()->table('sales_return_items i')
                ->select('r.return_no, r.created_at, r.resolution, r.inventory_status, r.credit_note_no, r.order_no, i.sold_qty, i.return_qty, i.product_name')
                ->join('sales_returns r', 'r.id = i.return_id', 'inner')
                ->where('i.product_id', $id)
                ->orderBy('r.id', 'DESC')->limit(40)->get()->getResultArray();
            $seen = array();
            foreach ($rets as $row) {
                if (strtolower(trim((string) $row['product_name'])) !== $name) {
                    continue;
                }
                $key = (string) $row['return_no'];
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $sold = (float) ($row['sold_qty'] ?? 0);
                $asked = (float) ($row['return_qty'] ?? 0);
                $state = (string) ($row['inventory_status'] ?? '');
                $goods = $state === 'Received' && $asked + 0.001 >= $sold ? 'All returned' : ($state === 'Partial' || ($asked > 0 && $asked + 0.001 < $sold) ? 'Partial' : 'Not received');
                $returns[] = array(
                    'id' => $key,
                    'order' => (string) ($row['order_no'] ?? ''),
                    'asked_on' => substr((string) ($row['created_at'] ?? ''), 0, 10),
                    'resolution' => (string) ($row['resolution'] ?? ''),
                    'goods' => $goods,
                    'credit_note' => (string) ($row['credit_note_no'] ?? '') !== '' ? (string) $row['credit_note_no'] : 'Not sent',
                );
            }
        }
        return array('invoices' => $invoices, 'deliveries' => $deliveries, 'returns' => $returns);
    }

    protected function findProduct(SalesBaseModel $model, array $context, string $ref): ?array
    {
        $ref = trim($ref);
        if ($ref === '' || !$model->tableExists('sales_products')) {
            return null;
        }
        $builder = $model->db()->table('sales_products');
        $model->applyTenant($builder, $model->brandWideContext($context));
        if (ctype_digit($ref)) {
            $builder->where('id', (int) $ref);
        } else {
            $builder->where('sku', $ref);
        }
        return $builder->get()->getRowArray() ?: null;
    }

    protected function salesByProduct(SalesBaseModel $model, array $products, int $companyId): array
    {
        $out = array();
        $byName = array();
        foreach ($products as $product) {
            $id = (int) $product['id'];
            $out[$id] = array('sold_qty' => 0, 'revenue' => 0, 'received' => 0, 'billed' => 0, 'profit' => 0, 'owners' => array(), 'orders' => array());
            $byName[strtolower(trim((string) $product['name']))] = $id;
        }
        if (!$products || !$model->tableExists('sales_order_items') || !$model->tableExists('sales_orders')) {
            return $out;
        }
        $paidByOrder = $this->paidByOrder($model, $companyId);
        $select = 'i.order_id, i.product_id, i.product_name, i.quantity, i.line_total, o.order_no, o.status, o.owner_user_id';
        if ($model->db()->fieldExists('tax_amount', 'sales_order_items')) {
            $select .= ', i.tax_amount';
        }
        if ($model->db()->fieldExists('total_amount', 'sales_orders')) {
            $select .= ', o.total_amount';
        }
        $builder = $model->db()->table('sales_order_items i')
            ->select($select)
            ->join('sales_orders o', 'o.id = i.order_id', 'inner')
            ->whereNotIn('o.status', array('Cancelled', 'Draft', 'Rejected'));
        if ($companyId > 0 && $model->db()->fieldExists('company_id', 'sales_orders')) {
            $builder->where('o.company_id', $companyId);
        }
        $lines = $builder->get()->getResultArray();
        $seen = array();
        $ownerIds = array();
        foreach ($lines as $line) {
            $name = strtolower(trim((string) ($line['product_name'] ?? '')));
            $pid = (int) ($line['product_id'] ?? 0);
            $match = $byName[$name] ?? 0;
            if ($match <= 0 && $pid > 0 && isset($out[$pid])) {
                $productName = '';
                foreach ($products as $product) {
                    if ((int) $product['id'] === $pid) {
                        $productName = strtolower(trim((string) $product['name']));
                    }
                }
                if ($name === '' || $name === $productName) {
                    $match = $pid;
                }
            }
            if ($match <= 0) {
                continue;
            }
            $sig = (int) $line['order_id'] . '|' . $match . '|' . $name . '|' . (string) $line['quantity'] . '|' . (string) $line['line_total'];
            if (isset($seen[$sig])) {
                continue;
            }
            $seen[$sig] = true;
            $qty = (float) ($line['quantity'] ?? 0);
            $billed = (float) ($line['line_total'] ?? 0);
            $net = max(0, $billed - (float) ($line['tax_amount'] ?? 0));
            $orderTotal = (float) ($line['total_amount'] ?? 0);
            $orderPaid = (float) ($paidByOrder[(int) $line['order_id']] ?? 0);
            $received = $orderTotal > 0 ? round($orderPaid * ($net / $orderTotal), 2) : 0;
            $cost = 0.0;
            foreach ($products as $product) {
                if ((int) $product['id'] === $match) {
                    $cost = (float) ($product['cost_price'] ?? 0) * $qty;
                }
            }
            $owner = (int) ($line['owner_user_id'] ?? 0);
            $out[$match]['sold_qty'] += $qty;
            $out[$match]['billed'] += $billed;
            $out[$match]['revenue'] += $net;
            $out[$match]['received'] += $received;
            $out[$match]['profit'] += $net - $cost;
            if ($owner > 0) {
                $ownerIds[] = $owner;
                if (!isset($out[$match]['owners'][$owner])) {
                    $out[$match]['owners'][$owner] = 0;
                }
                $out[$match]['owners'][$owner] += $qty;
            }
            $out[$match]['orders'][] = array(
                'order' => (string) ($line['order_no'] ?? ''),
                'qty' => $qty,
                'amount' => $billed,
                'received' => $received,
                'owner_user_id' => $owner,
                'status' => (string) ($line['status'] ?? ''),
            );
        }
        $names = $model->personLabels($ownerIds);
        foreach ($out as &$stat) {
            $topId = 0;
            $topQty = 0;
            foreach ($stat['owners'] as $uid => $qty) {
                if ($qty > $topQty) {
                    $topQty = $qty;
                    $topId = (int) $uid;
                }
            }
            $stat['top_seller'] = $topId > 0 ? ($names[$topId] ?? 'Unmapped owner') : '';
            $stat['top_seller_qty'] = $topQty;
            foreach ($stat['orders'] as &$order) {
                $oid = (int) ($order['owner_user_id'] ?? 0);
                $order['owner'] = $oid > 0 ? ($names[$oid] ?? 'Unmapped owner') : 'Unassigned';
                unset($order['owner_user_id']);
            }
            unset($order);
            unset($stat['owners']);
        }
        unset($stat);
        return $out;
    }

    public function listPriceBooks(array $context, ?SalesBaseModel $model = null): array
    {
        $model = $model ?: new SalesBaseModel();
        $table = $model->tableExists('sales_price_books') ? 'sales_price_books' : '';
        if ($table === '') {
            return array();
        }
        $builder = $model->db()->table($table);
        $model->applyTenant($builder, $model->brandWideContext($context));
        $rows = $builder->orderBy('id', 'DESC')->limit(200)->get()->getResultArray();
        $items = array();
        foreach ($rows as $row) {
            $book = $this->mapPriceBook($row);
            $book['items'] = $this->priceBookItems($model, (int) ($row['id'] ?? 0));
            $book['skus'] = count($book['items']);
            $items[] = $book;
        }
        return $items;
    }

    public function priceBookItems(SalesBaseModel $model, int $bookId): array
    {
        if ($bookId <= 0 || !$model->tableExists('sales_price_book_items')) {
            return array();
        }
        $rows = $model->db()->table('sales_price_book_items i')
            ->select('i.product_id, i.unit_price, i.min_quantity, i.max_discount_pct, i.discount_pct, p.name, p.tax_rate')
            ->join('sales_products p', 'p.id = i.product_id', 'left')
            ->where('i.price_book_id', $bookId)
            ->where('i.is_active', 1)
            ->orderBy('p.name', 'ASC')
            ->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'product_id' => (int) ($row['product_id'] ?? 0),
                'name' => (string) ($row['name'] ?? 'Product'),
                'unit_price' => (float) ($row['unit_price'] ?? 0),
                'min_quantity' => (float) ($row['min_quantity'] ?? 1),
                'max_discount_pct' => (float) ($row['max_discount_pct'] ?? 0),
                'gst' => (float) ($row['tax_rate'] ?? 18),
            );
        }
        return $out;
    }

    public function savePriceBook(array $context, $ref, array $payload): array
    {
        $access = new SalesAccessService();
        if (empty($context['is_admin']) && !$access->can($context, 'sales.*') && !$access->can($context, 'settings.manage') && !$access->can($context, 'products.edit')) {
            throw new \RuntimeException('You cannot edit price books.', 403);
        }
        $model = new SalesBaseModel();
        if (!$model->tableExists('sales_price_books') || !$model->tableExists('sales_price_book_items')) {
            throw new \RuntimeException('Price books are not available.');
        }
        $ref = trim((string) $ref);
        $builder = $model->db()->table('sales_price_books');
        $model->applyTenant($builder, $model->brandWideContext($context));
        $builder->groupStart()->where('code', $ref)->orWhere('id', (int) $ref)->groupEnd();
        $book = $builder->get()->getRowArray();
        if (!$book) {
            throw new \InvalidArgumentException('Price book not found.');
        }
        $lines = $payload['items'] ?? $payload['lines'] ?? array();
        if (!is_array($lines) || !$lines) {
            throw new \InvalidArgumentException('Add at least one price.');
        }
        $bookId = (int) $book['id'];
        $companyId = max(1, $model->companyId($context));
        $brandId = max(1, $model->brandId($context));
        foreach ($lines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $productId = (int) ($line['product_id'] ?? 0);
            if ($productId <= 0) {
                continue;
            }
            $price = round((float) ($line['unit_price'] ?? $line['price'] ?? 0), 2);
            if ($price < 0) {
                throw new \InvalidArgumentException('Price cannot be negative.');
            }
            $cap = round((float) ($line['max_discount_pct'] ?? $line['discount_cap'] ?? 0), 2);
            if ($cap < 0 || $cap > 100) {
                throw new \InvalidArgumentException('Discount cap must be between 0 and 100.');
            }
            $minQty = (float) ($line['min_quantity'] ?? 1);
            if ($minQty <= 0) {
                $minQty = 1;
            }
            $gst = round((float) ($line['gst'] ?? $line['tax_rate'] ?? 18), 2);
            $existing = $model->db()->table('sales_price_book_items')->where('price_book_id', $bookId)->where('product_id', $productId)->get()->getRowArray();
            $row = array(
                'unit_price' => number_format($price, 2, '.', ''),
                'max_discount_pct' => number_format($cap, 2, '.', ''),
                'min_quantity' => $minQty,
                'is_active' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            );
            if ($existing) {
                $model->db()->table('sales_price_book_items')->where('id', (int) $existing['id'])->update($row);
            } else {
                $row['company_id'] = $companyId;
                $row['brand_id'] = $brandId;
                $row['price_book_id'] = $bookId;
                $row['product_id'] = $productId;
                $row['discount_pct'] = 0;
                $row['created_at'] = date('Y-m-d H:i:s');
                $model->db()->table('sales_price_book_items')->insert($row);
            }
            if ($model->db()->fieldExists('list_price', 'sales_products')) {
                $productUpdate = array('list_price' => number_format($price, 2, '.', ''));
                if ($model->db()->fieldExists('tax_rate', 'sales_products')) {
                    $productUpdate['tax_rate'] = number_format($gst, 2, '.', '');
                }
                $model->db()->table('sales_products')->where('id', $productId)->update($productUpdate);
            }
        }
        $books = $this->listPriceBooks($context, $model);
        foreach ($books as $item) {
            if ((string) $item['id'] === (string) ($book['code'] ?? '') || (int) ($item['numeric_id'] ?? 0) === $bookId) {
                return $item;
            }
        }
        $mapped = $this->mapPriceBook($book);
        $mapped['items'] = $this->priceBookItems($model, $bookId);
        return $mapped;
    }

    public function mapPriceBook(array $row): array
    {
        $status = (string) ($row['status'] ?? '');
        if ($status === '' && isset($row['is_active'])) {
            $status = !empty($row['is_active']) ? 'Active' : 'Inactive';
        }
        if ($status === '') {
            $status = 'Active';
        }
        return array(
            'id' => (string) ($row['code'] ?? ($row['id'] ?? '')),
            'numeric_id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'currency' => (string) ($row['currency'] ?? 'INR'),
            'skus' => (int) ($row['sku_count'] ?? ($row['skus'] ?? 0)),
            'from' => (string) ($row['valid_from'] ?? ($row['effective_from'] ?? ($row['from'] ?? ''))),
            'until' => (string) ($row['valid_until'] ?? ($row['effective_to'] ?? ($row['until'] ?? ''))),
            'status' => $status,
        );
    }

    public function mapTarget(array $row): array
    {
        $target = (float) ($row['target_value'] ?? ($row['target_amount'] ?? ($row['target'] ?? 0)));
        $achieved = (float) ($row['achieved_value'] ?? ($row['achieved_amount'] ?? ($row['achieved'] ?? 0)));
        $metric = strtolower((string) ($row['metric'] ?? ($row['type'] ?? 'revenue')));
        $money = !in_array($metric, array('call', 'calls', 'visit', 'visits', 'meeting', 'meetings', 'deals_won', 'leads_created', 'quotes'), true);
        $level = (string) ($row['target_level'] ?? ($row['scope'] ?? 'user'));
        $period = trim((string) ($row['period_type'] ?? 'monthly'));
        if (!empty($row['period_start'])) {
            $period = ucfirst($period) . ' · ' . (string) $row['period_start'];
        }
        return array(
            'id' => (string) ($row['id'] ?? ''),
            'scope' => ucfirst($level),
            'name' => (string) ($row['owner_name'] ?? ($row['name'] ?? '')),
            'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
            'period' => $period !== '' ? $period : 'Monthly',
            'type' => (string) ($row['metric'] ?? ($row['type'] ?? 'revenue')),
            'unit' => $money ? 'currency' : 'count',
            'target' => $target,
            'achieved' => $achieved,
            'collection' => (float) ($row['collection_amount'] ?? ($row['collection'] ?? 0)),
            'status' => (string) ($row['status'] ?? 'Active'),
        );
    }

    public function mapApproval(array $row): array
    {
        return array(
            'id' => (string) ($row['id'] ?? ''),
            'request' => (string) ($row['request_type'] ?? ($row['type'] ?? ($row['title'] ?? 'Approval'))),
            'record' => (string) ($row['record_no'] ?? ($row['record_id'] ?? ($row['quote_no'] ?? ''))),
            'customer' => (string) ($row['customer'] ?? ($row['account_name'] ?? '')),
            'by' => (string) ($row['requested_by_name'] ?? ($row['requested_by'] ?? ($row['created_by'] ?? ''))),
            'amount' => (float) ($row['amount'] ?? ($row['total_amount'] ?? 0)),
            'impact' => (string) ($row['impact'] ?? ($row['reason'] ?? '')),
            'level' => (string) ($row['level'] ?? ($row['approval_level'] ?? 'L1')),
            'date' => (string) ($row['created_at'] ?? ($row['requested_at'] ?? '')),
            'status' => (string) ($row['status'] ?? 'Pending'),
        );
    }
}
