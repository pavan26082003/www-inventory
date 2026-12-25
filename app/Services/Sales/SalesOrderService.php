<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesOrderService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAuditService */
    protected $audit;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->audit = new SalesAuditService($this->model);
        $this->access = new SalesAccessService();
    }

    public function list(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'orders.view');
        if (!$this->model->tableExists('sales_orders')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_orders');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $page['items'] = array_map(array($this, 'toDto'), $page['items']);
        return $page;
    }

    public function get(array $context, int $id): array
    {
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Sales order not found.');
        }
        return $this->toDto($row);
    }

    public function create(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'orders.create');
        $quoteRef = trim((string) ($payload['quote'] ?? $payload['quote_id'] ?? ''));
        if ($quoteRef !== '' && stripos($quoteRef, 'none') !== 0) {
            $quote = (new SalesQuotationService())->findByRef($context, $quoteRef);
            if ($quote) {
                $order = $this->createFromQuote($context, (int) $quote['id']);
                $extra = array();
                if (!empty($payload['po'])) {
                    $extra['customer_po_no'] = (string) $payload['po'];
                }
                $delivery = $this->dateOrNull($payload['del'] ?? $payload['delivery'] ?? null);
                if ($delivery) {
                    $extra['expected_delivery_date'] = $delivery;
                }
                if (!empty($payload['pay'] ?? $payload['payment'] ?? '')) {
                    $extra['payment_terms'] = (string) ($payload['pay'] ?? $payload['payment']);
                }
                if ($extra) {
                    $this->model->db()->table('sales_orders')->where('id', (int) $order['numeric_id'])->update($extra);
                    return $this->get($context, (int) $order['numeric_id']);
                }
                return $order;
            }
        }

        $accountId = $this->resolveAccountId($context, $payload);
        if ($accountId <= 0) {
            throw new \InvalidArgumentException('Customer is required for a direct sales order.');
        }
        $dealId = 0;
        $dealRef = $payload['deal_id'] ?? $payload['opp'] ?? $payload['opportunity'] ?? '';
        if ($dealRef !== '' && $dealRef !== null) {
            $deal = (new SalesOpportunityService())->findByRef($context, $dealRef);
            $dealId = $deal ? (int) $deal['id'] : 0;
        }
        $total = $this->money($payload['value'] ?? $payload['amount'] ?? $payload['total'] ?? 0);
        $typeName = $deal ? (new SalesSettingsService())->typeNameById($context, (int) ($deal['sales_type_id'] ?? 0)) : '';
        $orderNo = (new SalesSettingsService())->documentNumber($context, 'SO', 'order', 'SO', $typeName);
        $row = array(
            'order_no' => $orderNo,
            'customer_po_no' => (string) ($payload['po'] ?? ''),
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'account_id' => $accountId,
            'deal_id' => $dealId ?: null,
            'order_date' => date('Y-m-d'),
            'subtotal' => $total,
            'total_amount' => $total,
            'balance_amount' => $total,
            'payment_terms' => (string) ($payload['pay'] ?? $payload['payment'] ?? ''),
            'expected_delivery_date' => $this->dateOrNull($payload['del'] ?? $payload['delivery'] ?? null),
            'status' => 'Draft',
            'owner_user_id' => $this->model->userId($context),
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
        $stampOpts = array('payload' => $payload);
        $own = new SalesFactorOwnershipService();
        if ($dealId > 0) {
            try {
                $stampOpts['parent'] = $own->loadAuthorizedParent($this->model, $context, 'sales_deals', $dealId);
            } catch (\Throwable $e) {
            }
        }
        if (empty($stampOpts['parent']) && $accountId > 0) {
            try {
                $stampOpts['parent'] = $own->loadAuthorizedParent($this->model, $context, 'sales_accounts', $accountId);
            } catch (\Throwable $e) {
            }
        }
        $row = $this->model->stampFactorScope($row, $context, 'sales_orders', $stampOpts);
        $this->model->db()->table('sales_orders')->insert($row);
        $id = (int) $this->model->db()->insertID();
        $this->audit->log($context, 'order', $id, 'create', null, $row);
        return $this->get($context, $id);
    }

    public function createFromQuote(array $context, int $quoteId): array
    {
        $this->access->assertCan($context, 'orders.create');
        $quote = (new SalesFactorOwnershipService())
            ->loadAuthorizedParent($this->model, $context, 'sales_quotes', $quoteId);

        $existing = $this->findActiveOrderForQuote($quoteId);
        if ($existing) {
            $orderNo = (string) ($existing['order_no'] ?? ('SO#' . $existing['id']));
            throw new \InvalidArgumentException(
                'Already in Sales Order ' . $orderNo . '. This quotation was already converted — open that order instead of creating a duplicate.'
            );
        }

        $totals = $this->frozenQuoteTotals($quote);
        $orderNo = $this->model->nextNumber($context, 'SO', 'SO-');
        $row = array(
            'order_no' => $orderNo,
            'company_id' => $quote['company_id'],
            'brand_id' => $quote['brand_id'],
            'account_id' => $quote['account_id'] ?? null,
            'deal_id' => $quote['deal_id'] ?? null,
            'quote_id' => $quoteId,
            'order_date' => date('Y-m-d'),
            'subtotal' => $totals['subtotal'],
            'discount_amount' => $totals['discount_amount'],
            'tax_amount' => $totals['tax_amount'],
            'shipping_amount' => $totals['shipping_amount'],
            'total_amount' => $totals['total_amount'],
            'balance_amount' => $totals['total_amount'],
            'payment_terms' => $quote['payment_terms'],
            'delivery_terms' => $quote['delivery_terms'],
            'status' => 'Draft',
            'owner_user_id' => $this->model->userId($context) ?: (int) ($quote['owner_user_id'] ?? 0),
            'created_by' => $this->model->userId($context) ?: (int) ($quote['created_by'] ?? ($quote['owner_user_id'] ?? 0)),
            'created_at' => date('Y-m-d H:i:s'),
        );
        $row = $this->model->stampFactorScope($row, $context, 'sales_orders', array('parent' => $quote));
        $this->model->db()->table('sales_orders')->insert($row);
        $id = (int) $this->model->db()->insertID();
        if ($this->model->tableExists('sales_quote_items') && $this->model->tableExists('sales_order_items')) {
            $quoteItems = $this->model->db()->table('sales_quote_items')->where('quote_id', $quoteId)->orderBy('sort_order', 'ASC')->get()->getResultArray();
            foreach ($quoteItems as $item) {
                $this->model->db()->table('sales_order_items')->insert(array(
                    'company_id' => $quote['company_id'],
                    'brand_id' => $quote['brand_id'],
                    'order_id' => $id,
                    'quote_item_id' => (int) $item['id'],
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => (string) ($item['product_name'] ?? 'Item'),
                    'sku' => $item['sku'] ?? null,
                    'description' => $item['description'] ?? null,
                    'quantity' => $item['quantity'] ?? 1,
                    'uom' => $item['uom'] ?? 'Nos',
                    'unit_price' => $item['unit_price'] ?? 0,
                    'discount_amount' => $item['discount_amount'] ?? 0,
                    'tax_amount' => $item['tax_amount'] ?? 0,
                    'line_total' => $item['line_total'] ?? 0,
                    'sort_order' => (int) ($item['sort_order'] ?? 0),
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
        $this->model->db()->table('sales_quotes')->where('id', $quoteId)->update(array('status' => 'Converted to Order'));
        $this->audit->log($context, 'order', $id, 'create', null, $row);
        return $this->get($context, $id);
    }

    protected function findActiveOrderForQuote(int $quoteId): ?array
    {
        if ($quoteId <= 0 || !$this->model->tableExists('sales_orders')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_orders')->where('quote_id', $quoteId);
        try {
            $builder->whereNotIn('status', array('Cancelled', 'Canceled'));
        } catch (\Throwable $e) {
        }
        $row = $builder->orderBy('id', 'ASC')->get(1)->getRowArray();
        return $row ?: null;
    }

    /**
     * Recompute quote money so discount/total cannot drift (fixes ₹1 totals after % revise).
     */
    /**
     * Copy the accepted quotation amounts. Do not reprice from today's product master.
     *
     * @param array<string,mixed> $quote
     * @return array<string,string>
     */
    protected function frozenQuoteTotals(array $quote): array
    {
        $source = $quote;
        if ($this->model->tableExists('sales_quote_versions')) {
            $versionId = (int) ($quote['accepted_version_id'] ?? 0);
            if ($versionId <= 0) {
                $versionId = (int) ($quote['current_version_id'] ?? 0);
            }
            if ($versionId > 0) {
                $version = $this->model->db()->table('sales_quote_versions')->where('id', $versionId)->get()->getRowArray();
                if ($version) {
                    $source = $version;
                }
            }
        }
        $calc = new SalesQuotationCalculationService();
        $versionCheck = $calc->reconcileCommercial($source);
        $headerCheck = $calc->reconcileCommercial($quote);
        if ($source !== $quote && $versionCheck['identity'] === 'unreconciled' && $headerCheck['identity'] !== 'unreconciled') {
            $source = $quote;
        }
        $subtotal = (float) ($source['subtotal'] ?? 0);
        $discount = (float) ($source['discount_amount'] ?? 0);
        $tax = (float) ($source['tax_amount'] ?? 0);
        $ship = (float) ($source['shipping_amount'] ?? 0);
        $stored = (float) ($source['total_amount'] ?? 0);
        return array(
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'discount_amount' => number_format($discount, 2, '.', ''),
            'tax_amount' => number_format($tax, 2, '.', ''),
            'shipping_amount' => number_format($ship, 2, '.', ''),
            'total_amount' => number_format($stored, 2, '.', ''),
        );
    }

    protected function normalizedQuoteTotals(array $quote): array
    {
        $subtotal = (float) ($quote['subtotal'] ?? 0);
        $discount = (float) ($quote['discount_amount'] ?? 0);
        $tax = (float) ($quote['tax_amount'] ?? 0);
        $ship = (float) ($quote['shipping_amount'] ?? 0);
        $stored = (float) ($quote['total_amount'] ?? 0);
        if ($subtotal <= 0 && $stored > 0 && $discount <= 0) {
            $subtotal = $stored;
        }
        if ($discount < 0) {
            $discount = 0;
        }
        if ($discount > $subtotal && $subtotal > 0) {
            $discount = $subtotal;
        }
        $computed = max(0, $subtotal - $discount + $tax + $ship);
        // Replace nonsense stored totals (e.g. ₹1 while subtotal is lakhs).
        if ($subtotal > 100 && $stored > 0 && $stored < ($computed * 0.5) && $stored < ($subtotal * 0.25)) {
            $stored = $computed;
        }
        if ($stored <= 0 || abs($stored - $computed) > 0.05) {
            $stored = $computed;
        }
        return array(
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'discount_amount' => number_format($discount, 2, '.', ''),
            'tax_amount' => number_format($tax, 2, '.', ''),
            'shipping_amount' => number_format($ship, 2, '.', ''),
            'total_amount' => number_format($stored, 2, '.', ''),
        );
    }

    public function confirm(array $context, int $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'orders.edit');
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Sales order not found.');
        }
        if ((string) ($row['status'] ?? '') === 'Confirmed') {
            return $this->get($context, $id);
        }
        $terms = strtolower((string) ($row['payment_terms'] ?? ($payload['payment_terms'] ?? '')));
        $total = (float) ($row['total_amount'] ?? 0);
        $paid = (float) ($row['paid_amount'] ?? 0);
        $creditBlocked = false;
        $creditMessage = '';

        if (!empty($row['account_id']) && $this->model->tableExists('sales_accounts')) {
            $acc = $this->model->db()->table('sales_accounts')->where('id', (int) $row['account_id'])->get()->getRowArray();
            $limit = (float) ($acc['credit_limit'] ?? 0);
            if ($limit > 0 && (stripos($terms, 'credit') !== false || stripos($terms, 'net') !== false)) {
                $open = 0.0;
                if ($this->model->tableExists('sales_orders')) {
                    $openRow = $this->model->db()->table('sales_orders')
                        ->selectSum('balance_amount', 'open_bal')
                        ->where('account_id', (int) $row['account_id'])
                        ->whereNotIn('status', array('Cancelled', 'Closed'))
                        ->get()->getRowArray();
                    $open = (float) ($openRow['open_bal'] ?? 0);
                }
                if (($open + $total) > $limit && empty($payload['finance_approved'])) {
                    $creditBlocked = true;
                    $creditMessage = 'Credit limit exceeded. Finance approval is required before confirmation.';
                    if ($this->model->tableExists('sales_approval_requests')) {
                        try {
                            (new SalesApprovalService())->create($context, array(
                                'company_id' => $row['company_id'],
                                'brand_id' => $row['brand_id'],
                                'entity_type' => 'order',
                                'entity_id' => $id,
                                'workflow_code' => 'credit_limit',
                                'title' => 'Credit approval for ' . $row['order_no'],
                                'amount' => $total,
                                'notes' => $creditMessage,
                                'priority' => 'High',
                            ));
                        } catch (\Throwable $e) {
                        }
                    }
                    throw new \InvalidArgumentException($creditMessage);
                }
            }
        }

        if ((stripos($terms, 'advance') !== false || stripos($terms, '100%') !== false) && $paid < ($total * 0.01) && empty($payload['skip_advance_check'])) {
            // Soft gate: still confirm but mark payment_status awaiting advance
            $this->model->db()->table('sales_orders')->where('id', $id)->update(array(
                'payment_status' => 'Unpaid',
                'notes' => trim((string) ($row['notes'] ?? '') . "\nAwaiting advance payment before dispatch."),
            ));
        }

        $this->model->db()->table('sales_orders')->where('id', $id)->update(array(
            'status' => 'Confirmed',
            'confirmed_at' => date('Y-m-d H:i:s'),
            'confirmed_by' => $this->model->userId($context),
            'updated_by' => $this->model->userId($context),
        ));
        $this->audit->log($context, 'order', $id, 'update', array('status' => $row['status']), array('status' => 'Confirmed'));
        $this->requestStock($context, $id);
        return $this->get($context, $id);
    }

    public function requestStock(array $context, int $id): array
    {
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Sales order not found.');
        }
        $requestNo = $this->model->nextNumber($context, 'STK', 'STK-');
        $status = 'Pending';
        $availability = 'Unknown';
        $inventoryRef = null;
        $note = 'Inventory not connected — Sales continues without reservation.';
        $blocker = 'inventory_unavailable';

        // Attempt real Inventory bridge when model is present and item lines resolve
        try {
            if (class_exists('\\App\\Models\\Inventory\\InventoryRequestsModel')) {
                $items = $this->inventoryLinesForOrder($context, $row);
                if ($items) {
                    $inv = new \App\Models\Inventory\InventoryRequestsModel();
                    $invResult = $inv->createFromSalesOrder($context, array(
                        'sales_order_id' => $id,
                        'sales_order_no' => (string) ($row['order_no'] ?? ''),
                        'request_title' => 'Sales fulfillment ' . ($row['order_no'] ?? $id),
                        'items' => $items,
                    ));
                    $inventoryRef = is_array($invResult) ? ($invResult['request_no'] ?? $invResult['id'] ?? null) : null;
                    $status = 'Submitted';
                    $availability = (string) ($invResult['availability'] ?? 'Pending');
                    $note = 'Submitted to Inventory' . ($inventoryRef ? (' · ' . $inventoryRef) : '');
                    $blocker = null;
                } else {
                    $note = 'Inventory available but order has no resolvable inventory item lines — logged locally.';
                    $blocker = 'missing_item_lines';
                }
            }
        } catch (\Throwable $e) {
            $note = 'Inventory request failed: ' . $e->getMessage();
            $status = 'Failed';
            $blocker = 'inventory_error';
            // Do not rethrow — Sales must degrade gracefully
        }

        if ($this->model->tableExists('sales_stock_requests')) {
            $this->model->db()->table('sales_stock_requests')->insert(array(
                'request_no' => $requestNo,
                'company_id' => $row['company_id'],
                'brand_id' => $row['brand_id'],
                'order_id' => $id,
                'status' => $status,
                'availability' => $availability,
                'reserved_qty' => 0,
                'missing_qty' => 0,
                'notes' => $note,
                'created_by' => $this->model->userId($context),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
        $fulfilment = $blocker ? 'Pending Stock' : 'Processing';
        $upd = array(
            'updated_by' => $this->model->userId($context),
        );
        if ($this->model->db()->fieldExists('fulfilment_status', 'sales_orders')) {
            $upd['fulfilment_status'] = $fulfilment;
        }
        $this->model->db()->table('sales_orders')->where('id', $id)->update($upd);
        return array(
            'request_no' => $requestNo,
            'status' => $status,
            'availability' => $availability,
            'order_id' => $row['order_no'],
            'inventory_ref' => $inventoryRef,
            'blocker' => $blocker,
            'notes' => $note,
            'fulfilment_status' => $fulfilment,
        );
    }

    /**
     * Best-effort map of order lines to inventory item ids (optional).
     */
    protected function inventoryLinesForOrder(array $context, array $order): array
    {
        $orderId = (int) ($order['id'] ?? 0);
        if ($orderId <= 0 || !$this->model->tableExists('sales_order_items')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_order_items')->where('order_id', $orderId)->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $itemId = (int) ($r['product_id'] ?? $r['item_id'] ?? $r['inventory_item_id'] ?? 0);
            $qty = (float) ($r['qty'] ?? $r['quantity'] ?? 0);
            if ($itemId > 0 && $qty > 0) {
                $out[] = array(
                    'item_reference_id' => $itemId,
                    'requested_qty' => $qty,
                    'description' => (string) ($r['description'] ?? $r['product_name'] ?? ''),
                );
            }
        }
        return $out;
    }

    public function createInvoice(array $context, int $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'orders.edit');
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Sales order not found.');
        }
        if (!$this->model->tableExists('sales_invoices')) {
            throw new \RuntimeException('Invoices table is not installed.');
        }
        $existing = $this->model->db()->table('sales_invoices')->where('order_id', $id)->orderBy('id', 'DESC')->get()->getRowArray();
        if ($existing) {
            return array(
                'numeric_id' => (int) $existing['id'],
                'id' => (string) $existing['invoice_no'],
                'order' => (string) $row['order_no'],
                'amount' => (float) ($existing['total_amount'] ?? 0),
                'status' => (string) ($existing['status'] ?? ''),
                'already' => true,
            );
        }
        $rule = strtolower((string) ($payload['rule'] ?? 'on_dispatch'));
        $typeName = $row ? (new SalesSettingsService())->typeNameById($context, (int) ($row['sales_type_id'] ?? 0)) : '';
        if ($typeName === '' && !empty($row['deal_id'])) {
            $dealRow = (new SalesOpportunityService())->find($context, (int) $row['deal_id']);
            $typeName = $dealRow ? (new SalesSettingsService())->typeNameById($context, (int) ($dealRow['sales_type_id'] ?? 0)) : '';
        }
        $invNo = (new SalesSettingsService())->documentNumber($context, 'INV', 'invoice', 'INV', $typeName);
        $dueDays = 30;
        $terms = strtolower((string) ($row['payment_terms'] ?? ''));
        if (preg_match('/net\s*(\d+)/', $terms, $m)) {
            $dueDays = (int) $m[1];
        }
        if (stripos($terms, 'advance') !== false) {
            $dueDays = 0;
        }
        $invoice = array(
            'invoice_no' => $invNo,
            'company_id' => $row['company_id'],
            'brand_id' => $row['brand_id'],
            'order_id' => $id,
            'account_id' => $row['account_id'] ?? null,
            'deal_id' => $row['deal_id'] ?? null,
            'invoice_date' => date('Y-m-d'),
            'due_date' => date('Y-m-d', strtotime('+' . $dueDays . ' days')),
            'subtotal' => $row['subtotal'],
            'discount_amount' => $row['discount_amount'],
            'tax_amount' => $row['tax_amount'],
            'shipping_amount' => $row['shipping_amount'],
            'total_amount' => $row['total_amount'],
            'paid_amount' => 0,
            'balance_amount' => $row['total_amount'],
            'status' => 'Issued',
            'payment_status' => 'Unpaid',
            'owner_user_id' => $this->model->userId($context),
            'issued_at' => date('Y-m-d H:i:s'),
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
            'notes' => 'Invoice rule: ' . $rule,
        );
        $invoice = $this->model->stampFactorScope($invoice, $context, 'sales_invoices', array('parent' => $row));
        $this->model->db()->table('sales_invoices')->insert($invoice);
        $invoiceId = (int) $this->model->db()->insertID();
        $invoice['id'] = $invoiceId;
        $frozen = $this->freezeInvoiceItems($invoice, $row, false);
        if (isset($payload['custom_fields']) && is_array($payload['custom_fields'])) {
            (new SalesDocumentFieldService())->saveValues($context, 'invoice', $invoiceId, $payload['custom_fields']);
        }
        $fieldLines = (new SalesDocumentFieldService())->pdfLines($context, 'invoice', $invoiceId);
        $pdf = (new SalesDocumentService())->invoicePdf($invoice, $row, $frozen, $fieldLines);
        $invoice['pdf_path'] = $pdf['pdf_path'];
        $this->model->db()->table('sales_invoices')->where('id', $invoiceId)->update(array('pdf_path' => $pdf['pdf_path']));
        $this->model->db()->table('sales_orders')->where('id', $id)->update(array(
            'invoice_status' => 'Invoiced',
            'invoiced_amount' => $row['total_amount'],
            'updated_by' => $this->model->userId($context),
        ));

        $to = '';
        if (!empty($row['account_id']) && $this->model->tableExists('sales_accounts')) {
            $acc = $this->model->db()->table('sales_accounts')->where('id', (int) $row['account_id'])->get()->getRowArray();
            $to = strtolower(trim((string) ($acc['email'] ?? '')));
        }
        if ($to !== '') {
            $mail = new SalesMailService();
            $html = '<p>Tax invoice <strong>' . htmlspecialchars($invNo) . '</strong> for order '
                . htmlspecialchars((string) $row['order_no']) . '.</p><p>Amount due: INR '
                . number_format((float) $row['total_amount'], 2) . '</p><p>Due date: '
                . htmlspecialchars((string) $invoice['due_date']) . '</p>';
            $sent = $mail->sendHtml((int) $row['brand_id'], $to, 'Invoice ' . $invNo, $html, strip_tags($html), array($pdf['pdf_path']), array('from_name' => (string) ($context['display_name'] ?? 'Sales')));
            (new SalesEmailLogService())->log($context, array(
                'entity_type' => 'invoice', 'entity_id' => $invoiceId, 'entity_ref' => $invNo,
                'kind' => 'invoice', 'to_email' => $to, 'subject' => 'Invoice ' . $invNo,
                'body_html' => $html, 'pdf_path' => $pdf['pdf_path'],
                'delivery_status' => !empty($sent['success']) ? 'Sent' : 'Failed',
                'from_email' => (string) ($sent['data']['from_email'] ?? ''),
            ));
            if (!empty($sent['success'])) {
                $this->model->db()->table('sales_invoices')->where('id', $invoiceId)->update(array('sent_at' => date('Y-m-d H:i:s'), 'status' => 'Sent'));
            }
        }
        $this->audit->log($context, 'invoice', $invoiceId, 'create', null, $invoice);
        return array(
            'numeric_id' => $invoiceId,
            'id' => $invNo,
            'order' => (string) $row['order_no'],
            'amount' => (float) $row['total_amount'],
            'status' => 'Issued',
            'pdf_path' => $pdf['pdf_path'],
            'rule' => $rule,
        );
    }

    /**
     * Copy order lines onto the invoice once. Later order edits do not change this copy.
     * When the order lines no longer match the invoice total, store one line from the invoice header.
     */
    public function freezeInvoiceItems(array $invoice, array $order, bool $requireMatch = true): array
    {
        $invoiceId = (int) ($invoice['id'] ?? 0);
        if ($invoiceId <= 0 || !$this->model->tableExists('sales_invoice_items')) {
            return array();
        }
        $existing = $this->model->db()->table('sales_invoice_items')->where('invoice_id', $invoiceId)->countAllResults();
        if ($existing > 0) {
            return $this->model->db()->table('sales_invoice_items')->where('invoice_id', $invoiceId)->orderBy('id', 'ASC')->get()->getResultArray();
        }
        $orderLines = array();
        if (!empty($order['id']) && $this->model->tableExists('sales_order_items')) {
            $orderLines = $this->model->db()->table('sales_order_items')->where('order_id', (int) $order['id'])->orderBy('id', 'ASC')->get()->getResultArray();
        }
        $sum = 0.0;
        foreach ($orderLines as $line) {
            $sum += (float) ($line['line_total'] ?? 0);
        }
        $invoiceTotal = (float) ($invoice['total_amount'] ?? 0);
        $useOrderLines = $orderLines && (!$requireMatch || abs($sum - $invoiceTotal) <= 0.05);
        $now = date('Y-m-d H:i:s');
        if ($useOrderLines) {
            $sort = 0;
            foreach ($orderLines as $line) {
                $this->model->db()->table('sales_invoice_items')->insert(array(
                    'company_id' => (int) ($invoice['company_id'] ?? ($line['company_id'] ?? 1)),
                    'brand_id' => (int) ($invoice['brand_id'] ?? ($line['brand_id'] ?? 1)),
                    'invoice_id' => $invoiceId,
                    'order_item_id' => (int) ($line['id'] ?? 0) ?: null,
                    'product_id' => (int) ($line['product_id'] ?? 0) ?: null,
                    'product_name' => (string) ($line['product_name'] ?? 'Item'),
                    'sku' => (string) ($line['sku'] ?? ''),
                    'description' => (string) ($line['description'] ?? ''),
                    'hsn_sac' => (string) ($line['hsn_sac'] ?? ''),
                    'quantity' => $line['quantity'] ?? 1,
                    'uom' => (string) ($line['uom'] ?? 'Nos'),
                    'unit_price' => $line['unit_price'] ?? 0,
                    'discount_pct' => $line['discount_pct'] ?? 0,
                    'discount_amount' => $line['discount_amount'] ?? 0,
                    'tax_rate' => $line['tax_rate'] ?? 0,
                    'tax_amount' => $line['tax_amount'] ?? 0,
                    'line_total' => $line['line_total'] ?? 0,
                    'sort_order' => $sort++,
                    'created_at' => $now,
                ));
            }
        } else {
            $sub = (float) ($invoice['subtotal'] ?? 0);
            $tax = (float) ($invoice['tax_amount'] ?? 0);
            if ($sub <= 0) {
                $sub = max(0, $invoiceTotal - $tax);
            }
            $orderNo = (string) ($order['order_no'] ?? '');
            $this->model->db()->table('sales_invoice_items')->insert(array(
                'company_id' => (int) ($invoice['company_id'] ?? 1),
                'brand_id' => (int) ($invoice['brand_id'] ?? 1),
                'invoice_id' => $invoiceId,
                'product_name' => $orderNo !== '' ? ('As per sales order ' . $orderNo) : 'Invoice charges',
                'quantity' => 1,
                'uom' => 'Nos',
                'unit_price' => $sub,
                'discount_amount' => $invoice['discount_amount'] ?? 0,
                'tax_amount' => $tax,
                'line_total' => $invoiceTotal,
                'sort_order' => 0,
                'created_at' => $now,
            ));
        }
        return $this->model->db()->table('sales_invoice_items')->where('invoice_id', $invoiceId)->orderBy('id', 'ASC')->get()->getResultArray();
    }

    public function handover(array $context, int $id, array $payload): array
    {
        $this->access->assertCan($context, 'orders.edit');
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Sales order not found.');
        }
        $to = (string) ($payload['handover_to'] ?? 'warehouse');
        $deliveryNo = $this->model->nextNumber($context, 'DLV', 'DLV-');
        if ($this->model->tableExists('sales_deliveries')) {
            $this->model->db()->table('sales_deliveries')->insert(array(
                'delivery_no' => $deliveryNo,
                'company_id' => $row['company_id'],
                'brand_id' => $row['brand_id'],
                'order_id' => $id,
                'account_id' => $row['account_id'] ?? null,
                'handover_to' => $to,
                'status' => 'Handover',
                'owner_user_id' => $this->model->userId($context),
                'created_by' => $this->model->userId($context),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
        $this->model->db()->table('sales_orders')->where('id', $id)->update(array(
            'fulfilment_status' => 'Processing',
            'status' => 'In Production',
            'updated_by' => $this->model->userId($context),
        ));
        $this->audit->log($context, 'order', $id, 'update', $row, array('handover_to' => $to));
        $dto = $this->get($context, $id);
        $dto['delivery_no'] = $deliveryNo;
        $dto['handover_to'] = $to;
        return $dto;
    }

    public function listDeliveries(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'orders.view');
        if (!$this->model->tableExists('sales_deliveries')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_deliveries');
        $this->model->applyTenant($builder, $context);
        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $items = array();
        foreach ($page['items'] as $row) {
            $orderNo = (string) ($row['order_id'] ?? '');
            if (!empty($row['order_id']) && $this->model->tableExists('sales_orders')) {
                $ord = $this->model->db()->table('sales_orders')->select('order_no')->where('id', (int) $row['order_id'])->get()->getRowArray();
                if ($ord) {
                    $orderNo = (string) $ord['order_no'];
                }
            }
            $items[] = array(
                'numeric_id' => (int) $row['id'],
                'id' => (string) $row['delivery_no'],
                'order' => $orderNo,
                'status' => (string) ($row['status'] ?? ''),
                'handover_to' => (string) ($row['handover_to'] ?? ''),
                'transporter' => (string) ($row['transporter'] ?? ''),
                'tracking' => (string) ($row['tracking_no'] ?? ''),
                'challan' => (string) ($row['challan_no'] ?? ''),
                'pod' => (string) ($row['pod_ref'] ?? ''),
                'scheduled' => (string) ($row['scheduled_date'] ?? ''),
                'delivered_at' => (string) ($row['delivered_at'] ?? ''),
            );
        }
        $page['items'] = $items;
        return $page;
    }

    public function find(array $context, int $id): ?array
    {
        if ($id <= 0 || !$this->model->tableExists('sales_orders')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_orders')->where('id', $id);
        $this->model->applyTenant($builder, $context);
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    public function findByRef(array $context, $id): ?array
    {
        if (!$this->model->tableExists('sales_orders')) {
            return null;
        }
        $raw = trim((string) $id);
        if ($raw === '') {
            return null;
        }
        if (strpos($raw, ' · ') !== false) {
            $raw = trim(explode(' · ', $raw)[0]);
        }
        $builder = $this->model->db()->table('sales_orders');
        $this->model->applyTenant($builder, $context);
        if (is_numeric($raw) && strpos($raw, '-') === false) {
            $builder->where('id', (int) $raw);
        } else {
            $builder->groupStart()->where('order_no', $raw)->orWhere('id', (int) $raw)->groupEnd();
        }
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    public function toDto(array $row): array
    {
        $customerName = (string) ($row['account_id'] ?? '');
        $customerId = !empty($row['account_id']) ? (string) $row['account_id'] : null;
        if (!empty($row['account_id']) && $this->model->tableExists('sales_accounts')) {
            $acc = $this->model->db()->table('sales_accounts')->where('id', (int) $row['account_id'])->get()->getRowArray();
            if ($acc) {
                $customerName = (string) ($acc['name'] ?? '');
                $customerId = (string) ($acc['account_no'] ?? $row['account_id']);
            }
        }
        $dealNo = (string) ($row['deal_id'] ?? '');
        if (!empty($row['deal_id']) && $this->model->tableExists('sales_deals')) {
            $deal = $this->model->db()->table('sales_deals')->select('deal_no')->where('id', (int) $row['deal_id'])->get()->getRowArray();
            if ($deal) {
                $dealNo = (string) $deal['deal_no'];
            }
        }
        $quoteNo = (string) ($row['quote_id'] ?? '');
        if (!empty($row['quote_id']) && $this->model->tableExists('sales_quotes')) {
            $quote = $this->model->db()->table('sales_quotes')->select('quote_no')->where('id', (int) $row['quote_id'])->get()->getRowArray();
            if ($quote) {
                $quoteNo = (string) $quote['quote_no'];
            }
        }
        return array(
            'numeric_id' => (int) $row['id'],
            'id' => (string) $row['order_no'],
            'customer' => $customerName,
            'customerId' => $customerId,
            'deal' => $dealNo !== '' ? $dealNo : '—',
            'quote' => $quoteNo !== '' ? $quoteNo : '—',
            'po' => (string) ($row['customer_po_no'] ?? ''),
            'date' => (string) ($row['order_date'] ?? $row['created_at'] ?? ''),
            'value' => (float) ($row['total_amount'] ?? 0),
            'delivery' => (string) ($row['expected_delivery_date'] ?? ''),
            'owner' => (string) ($row['owner_user_id'] ?? ''),
            'status' => (string) ($row['status'] ?? 'Draft'),
            'fulfilment' => (string) ($row['fulfilment_status'] ?? ''),
            'invoice' => '—',
            'paid' => (float) ($row['paid_amount'] ?? 0),
            'outstanding' => (float) ($row['balance_amount'] ?? 0),
        );
    }

    protected function resolveAccountId(array $context, array $payload): int
    {
        $ref = $payload['account_id'] ?? $payload['customer_id'] ?? $payload['customerId'] ?? $payload['customer'] ?? '';
        if ($ref === '' || $ref === null) {
            return 0;
        }
        if (is_numeric($ref) && strpos((string) $ref, '-') === false) {
            return (int) $ref;
        }
        $row = (new SalesCustomerService())->findByRef($context, $ref);
        return $row ? (int) $row['id'] : 0;
    }

    protected function money($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    protected function dateOrNull($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '—') {
            return null;
        }
        return $value;
    }
}
