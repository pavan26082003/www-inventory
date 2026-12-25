<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesCollectionService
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

    public function listInvoices(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'invoices.view');
        $page = $this->paged('sales_invoices', $context, $filters);
        $orderIds = array();
        $invoiceIds = array();
        foreach ($page['items'] as $row) {
            $orderIds[] = (int) ($row['order_id'] ?? 0);
            $invoiceIds[] = (int) $row['id'];
        }
        $orders = $this->rowsById('sales_orders', $orderIds);
        $dealIds = array();
        foreach ($orders as $order) {
            $dealIds[] = (int) ($order['deal_id'] ?? 0);
        }
        $deals = $this->rowsById('sales_deals', $dealIds);
        $payments = array();
        if ($invoiceIds && $this->model->tableExists('sales_payments')) {
            $payRows = $this->model->db()->table('sales_payments')->whereIn('invoice_id', $invoiceIds)->orderBy('id', 'DESC')->get()->getResultArray();
            foreach ($payRows as $pay) {
                $key = (int) $pay['invoice_id'];
                if (!isset($payments[$key])) {
                    $payments[$key] = $pay;
                }
            }
        }
        $items = array();
        foreach ($page['items'] as $row) {
            $account = $this->accountDto($row);
            $order = $orders[(int) ($row['order_id'] ?? 0)] ?? array();
            $deal = $deals[(int) ($order['deal_id'] ?? 0)] ?? array();
            $pay = $payments[(int) $row['id']] ?? array();
            $outstanding = (float) ($row['balance_amount'] ?? $row['outstanding_amount'] ?? 0);
            $status = (string) ($row['status'] ?? '');
            if ($outstanding <= 0.009 && stripos($status, 'paid') === false) {
                $status = 'Paid';
            }
            $due = (string) ($row['due_date'] ?? '');
            $overdueDays = 0;
            if ($outstanding > 0.009 && $due !== '' && strtotime($due) && strtotime($due) < strtotime(date('Y-m-d'))) {
                $overdueDays = (int) floor((time() - strtotime($due)) / 86400);
            }
            $items[] = array(
                'numeric_id' => (int) $row['id'],
                'id' => (string) $row['invoice_no'],
                'customer' => $account['name'],
                'customerId' => $account['id'],
                'order' => (string) ($order['order_no'] ?? ''),
                'deal' => (string) ($deal['deal_no'] ?? ''),
                'po' => (string) ($order['customer_po_no'] ?? ''),
                'date' => (string) ($row['invoice_date'] ?? $row['created_at'] ?? ''),
                'due' => $due,
                'amount' => (float) ($row['total_amount'] ?? 0),
                'paid' => (float) ($row['paid_amount'] ?? 0),
                'outstanding' => $outstanding,
                'status' => $status,
                'days_overdue' => $overdueDays,
                'owner' => $this->model->personLabel($row['owner_user_id'] ?? ($order['owner_user_id'] ?? 0)),
                'finance_status' => !empty($context['integrations']['finance']) ? 'Synced' : 'Sync Pending',
                'payment_date' => (string) ($pay['payment_date'] ?? ''),
                'payment_ref' => (string) ($pay['reference_no'] ?? $pay['payment_no'] ?? ''),
                'collection_allowed' => $outstanding > 0.009,
            );
        }
        $page['items'] = $items;
        return $page;
    }

    public function listPayments(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'collections.view');
        $page = $this->paged('sales_payments', $context, $filters);
        $items = array();
        foreach ($page['items'] as $row) {
            $account = $this->accountDto($row);
            $items[] = array(
                'numeric_id' => (int) $row['id'],
                'id' => (string) ($row['payment_no'] ?? $row['id']),
                'invoice' => (string) ($row['invoice_id'] ?? ''),
                'customer' => $account['name'],
                'amount' => (float) ($row['amount'] ?? 0),
                'date' => (string) ($row['payment_date'] ?? $row['created_at'] ?? ''),
                'mode' => (string) ($row['payment_mode'] ?? $row['mode'] ?? ''),
                'txn' => (string) ($row['reference_no'] ?? $row['reference'] ?? ''),
                'status' => 'Collected',
            );
        }
        $page['items'] = $items;
        return $page;
    }

    public function recordPayment(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'collections.create');
        $invoiceId = (int) ($payload['invoice_id'] ?? 0);
        $inv = null;
        if ($invoiceId > 0) {
            $inv = $this->model->db()->table('sales_invoices')->where('id', $invoiceId)->get()->getRowArray();
        }
        if (!$inv) {
            $ref = trim((string) ($payload['invoice'] ?? $payload['invoice_no'] ?? ''));
            if ($ref !== '' && $this->model->tableExists('sales_invoices')) {
                $builder = $this->model->db()->table('sales_invoices');
                if (is_numeric($ref) && strpos($ref, '-') === false) {
                    $builder->where('id', (int) $ref);
                } else {
                    $builder->groupStart()->where('invoice_no', $ref)->orWhere('id', (int) $ref)->groupEnd();
                }
                $inv = $builder->get()->getRowArray();
            }
        }
        if (!$inv) {
            throw new \InvalidArgumentException('Invoice not found.');
        }
        $invoiceId = (int) $inv['id'];
        $amount = number_format((float) ($payload['amount'] ?? 0), 2, '.', '');
        if ((float) $amount <= 0) {
            throw new \InvalidArgumentException('Invoice and amount are required.');
        }
        $payNo = (new SalesSettingsService())->documentNumber($context, 'PAY', 'payment', 'PAY');
        $own = new SalesFactorOwnershipService();
        // Re-load invoice under authorized access before inheriting ownership.
        $inv = $own->loadAuthorizedParent($this->model, $context, 'sales_invoices', $invoiceId);
        $payRow = array(
            'payment_no' => $payNo,
            'company_id' => $inv['company_id'],
            'brand_id' => $inv['brand_id'],
            'invoice_id' => $invoiceId,
            'account_id' => $inv['account_id'] ?? null,
            'amount' => $amount,
            'payment_date' => date('Y-m-d'),
            'payment_mode' => (string) ($payload['mode'] ?? $payload['payment_mode'] ?? 'Bank Transfer'),
            'reference_no' => (string) ($payload['reference'] ?? $payload['reference_no'] ?? ''),
            'owner_user_id' => $this->model->userId($context),
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
        $payRow = $this->model->stampFactorScope($payRow, $context, 'sales_payments', array('parent' => $inv));
        $this->model->db()->transStart();
        $this->model->db()->table('sales_payments')->insert($payRow);
        $paid = (float) $inv['paid_amount'] + (float) $amount;
        $balance = max(0, (float) $inv['total_amount'] - $paid);
        $status = $balance <= 0.009 ? 'Paid' : 'Partially Paid';
        $this->model->db()->table('sales_invoices')->where('id', $invoiceId)->update(array(
            'paid_amount' => number_format($paid, 2, '.', ''),
            'balance_amount' => number_format($balance, 2, '.', ''),
            'status' => $status,
            'payment_status' => $status,
        ));
        $this->model->db()->transComplete();
        $payId = (int) $this->model->db()->insertID();
        $this->audit->log($context, 'payment', $payId, 'create', null, array('amount' => $amount, 'invoice_id' => $invoiceId));
        if ($status === 'Paid' && !empty($inv['order_id'])) {
            try {
                (new SalesPostSaleService())->onCommercialEvent($context, (int) $inv['order_id'], 'invoice_paid');
            } catch (\Throwable $e) {
                log_message('error', 'Post-sale thank-you email was not sent: ' . $e->getMessage());
            }
        }
        return array('id' => $payId, 'payment_no' => $payNo, 'invoice_status' => $status, 'balance' => $balance);
    }

    public function remindOverdue(array $context, array $payload = array()): array
    {
        $this->access->assertCan($context, 'collections.view');
        if (!$this->model->tableExists('sales_invoices')) {
            return array('sent' => 0);
        }
        $builder = $this->model->db()->table('sales_invoices');
        $this->model->applyTenant($builder, $context);
        $builder->where('balance_amount >', 0)
            ->where('due_date <', date('Y-m-d'))
            ->whereNotIn('status', array('Paid', 'Cancelled', 'Written Off'));
        $rows = $builder->orderBy('due_date', 'ASC')->limit(50)->get()->getResultArray();
        $sent = 0;
        $mail = new SalesMailService();
        foreach ($rows as $inv) {
            $to = '';
            if (!empty($inv['account_id']) && $this->model->tableExists('sales_accounts')) {
                $acc = $this->model->db()->table('sales_accounts')->where('id', (int) $inv['account_id'])->get()->getRowArray();
                $to = strtolower(trim((string) ($acc['email'] ?? '')));
            }
            if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $html = '<p>Overdue invoice <strong>' . htmlspecialchars((string) $inv['invoice_no']) . '</strong>.</p>'
                . '<p>Balance: INR ' . number_format((float) $inv['balance_amount'], 2) . '<br>Due: '
                . htmlspecialchars((string) $inv['due_date']) . '</p>';
            $result = $mail->sendHtml((int) $inv['brand_id'], $to, 'Payment reminder: ' . $inv['invoice_no'], $html, strip_tags($html));
            if (!empty($result['success'])) {
                $sent++;
                $this->model->db()->table('sales_invoices')->where('id', (int) $inv['id'])->update(array(
                    'status' => 'Overdue',
                    'payment_status' => 'Overdue',
                    'days_overdue' => max(1, (int) ((time() - strtotime((string) $inv['due_date'])) / 86400)),
                ));
                if ($this->model->tableExists('sales_payment_reminders')) {
                    $this->model->db()->table('sales_payment_reminders')->insert(array(
                        'company_id' => $inv['company_id'],
                        'brand_id' => $inv['brand_id'],
                        'invoice_id' => (int) $inv['id'],
                        'order_id' => $inv['order_id'] ?? null,
                        'reminder_level' => 1,
                        'sent_to' => $to,
                        'sent_at' => date('Y-m-d H:i:s'),
                        'escalated_to' => (string) ($inv['owner_user_id'] ?? ''),
                        'status' => 'Sent',
                        'created_by' => $this->model->userId($context),
                        'created_at' => date('Y-m-d H:i:s'),
                    ));
                }
                (new SalesEmailLogService())->log($context, array(
                    'entity_type' => 'invoice', 'entity_id' => (int) $inv['id'], 'entity_ref' => (string) $inv['invoice_no'],
                    'kind' => 'payment_reminder', 'to_email' => $to, 'subject' => 'Payment reminder',
                    'body_html' => $html, 'delivery_status' => 'Sent',
                ));
            }
        }
        return array('sent' => $sent, 'checked' => count($rows));
    }

    protected function paged(string $table, array $context, array $filters): array
    {
        if (!$this->model->tableExists($table)) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table($table);
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        $builder->orderBy('id', 'DESC');
        return $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
    }

    public function saveFields(array $context, string $ref, array $payload): array
    {
        $row = $this->findInvoice($context, $ref);
        if (!$row) {
            throw new \InvalidArgumentException('Invoice not found.');
        }
        $input = isset($payload['custom_fields']) && is_array($payload['custom_fields']) ? $payload['custom_fields'] : $payload;
        (new SalesDocumentFieldService())->saveValues($context, 'invoice', (int) $row['id'], $input);
        $order = array();
        if (!empty($row['order_id']) && $this->model->tableExists('sales_orders')) {
            $order = $this->model->db()->table('sales_orders')->where('id', (int) $row['order_id'])->get()->getRowArray() ?: array();
        }
        (new SalesOrderService())->freezeInvoiceItems($row, $order, true);
        $lines = $this->model->db()->table('sales_invoice_items')->where('invoice_id', (int) $row['id'])->orderBy('id', 'ASC')->get()->getResultArray();
        $pdf = (new SalesDocumentService())->invoicePdf(
            $row,
            $order,
            $lines,
            (new SalesDocumentFieldService())->pdfLines($context, 'invoice', (int) $row['id'])
        );
        $this->model->db()->table('sales_invoices')->where('id', (int) $row['id'])->update(array('pdf_path' => $pdf['pdf_path']));
        return $this->document($context, $ref);
    }

    public function document(array $context, string $ref): array
    {
        $this->access->assertCan($context, 'invoices.view');
        $row = $this->findInvoice($context, $ref);
        if (!$row) {
            throw new \InvalidArgumentException('Invoice not found.');
        }
        $order = array();
        if (!empty($row['order_id']) && $this->model->tableExists('sales_orders')) {
            $order = $this->model->db()->table('sales_orders')->where('id', (int) $row['order_id'])->get()->getRowArray() ?: array();
        }
        $dealNo = '';
        $dealId = (int) ($row['deal_id'] ?? ($order['deal_id'] ?? 0));
        if ($dealId > 0 && $this->model->tableExists('sales_deals')) {
            $deal = $this->model->db()->table('sales_deals')->select('deal_no')->where('id', $dealId)->get()->getRowArray();
            $dealNo = (string) ($deal['deal_no'] ?? '');
        }
        $accountId = (int) ($row['account_id'] ?? ($order['account_id'] ?? 0));
        $buyer = $this->party($accountId, (string) ($row['gstin'] ?? ''));
        $seller = $this->seller((int) ($row['brand_id'] ?? $this->model->brandId($context)));
        (new SalesOrderService())->freezeInvoiceItems($row, $order, true);
        $lines = $this->documentLines($row, $order);
        $total = (float) ($row['total_amount'] ?? 0);
        $tax = (float) ($row['tax_amount'] ?? 0);
        $subtotal = (float) ($row['subtotal'] ?? 0);
        if ($subtotal <= 0 && $lines) {
            $subtotal = 0.0;
            $lineTax = 0.0;
            foreach ($lines as $line) {
                $subtotal += max(0, (float) $line['amount'] - (float) $line['tax_amount']);
                $lineTax += (float) $line['tax_amount'];
            }
            if ($tax <= 0) {
                $tax = $lineTax;
            }
        }
        if ($subtotal <= 0) {
            $subtotal = max(0, $total - $tax);
        }
        $paid = (float) ($row['paid_amount'] ?? 0);
        $outstanding = (float) ($row['balance_amount'] ?? $row['outstanding_amount'] ?? 0);
        $status = (string) ($row['status'] ?? '');
        if ($outstanding <= 0.009 && stripos($status, 'paid') === false && $paid > 0) {
            $status = 'Paid';
        }
        $pay = array();
        if ($this->model->tableExists('sales_payments')) {
            $pay = $this->model->db()->table('sales_payments')->where('invoice_id', (int) $row['id'])->orderBy('id', 'DESC')->get()->getRowArray() ?: array();
        }
        return array(
            'numeric_id' => (int) $row['id'],
            'id' => (string) $row['invoice_no'],
            'customer' => (string) ($buyer['name'] ?? ''),
            'customerId' => (string) ($buyer['ref'] ?? ''),
            'order' => (string) ($order['order_no'] ?? ''),
            'deal' => $dealNo,
            'po' => (string) ($order['customer_po_no'] ?? ''),
            'date' => (string) ($row['invoice_date'] ?? ''),
            'due' => (string) ($row['due_date'] ?? ''),
            'amount' => $total,
            'paid' => $paid,
            'outstanding' => $outstanding,
            'status' => $status,
            'currency' => (string) ($row['currency'] ?? 'INR'),
            'seller' => $seller,
            'buyer' => $buyer,
            'lines' => $lines,
            'subtotal' => round($subtotal, 2),
            'discount' => (float) ($row['discount_amount'] ?? 0),
            'tax' => round($tax, 2),
            'shipping' => (float) ($row['shipping_amount'] ?? 0),
            'payment_date' => (string) ($pay['payment_date'] ?? ''),
            'payment_ref' => (string) ($pay['reference_no'] ?? ''),
            'payment_mode' => (string) ($pay['payment_mode'] ?? $pay['mode'] ?? ''),
            'payment_no' => (string) ($pay['payment_no'] ?? ''),
            'finance_status' => !empty($context['integrations']['finance']) ? 'Synced' : 'Sync Pending',
            'collection_allowed' => $outstanding > 0.009,
            'custom_fields' => (new SalesDocumentFieldService())->valuesFor($context, 'invoice', (int) $row['id'], 'staff'),
        );
    }

    protected function findInvoice(array $context, string $ref): ?array
    {
        $ref = trim($ref);
        if ($ref === '' || !$this->model->tableExists('sales_invoices')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_invoices');
        $this->model->applyTenant($builder, $context);
        if (ctype_digit($ref)) {
            $builder->groupStart()->where('id', (int) $ref)->orWhere('invoice_no', $ref)->groupEnd();
        } else {
            $builder->where('invoice_no', $ref);
        }
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    protected function documentLines(array $invoice, array $order): array
    {
        $rows = array();
        if ($this->model->tableExists('sales_invoice_items')) {
            $rows = $this->model->db()->table('sales_invoice_items')->where('invoice_id', (int) $invoice['id'])->orderBy('id', 'ASC')->get()->getResultArray();
        }
        $lines = array();
        $seen = array();
        foreach ($rows as $row) {
            $sig = strtolower(trim((string) ($row['product_name'] ?? ''))) . '|' . (string) ($row['quantity'] ?? '') . '|' . (string) ($row['unit_price'] ?? '') . '|' . (string) ($row['line_total'] ?? '');
            if (isset($seen[$sig])) {
                continue;
            }
            $seen[$sig] = true;
            $lines[] = array(
                'product' => (string) ($row['product_name'] ?? 'Item'),
                'sku' => (string) ($row['sku'] ?? ''),
                'hsn' => (string) ($row['hsn_sac'] ?? ''),
                'qty' => (float) ($row['quantity'] ?? 1),
                'uom' => (string) ($row['uom'] ?? ''),
                'rate' => (float) ($row['unit_price'] ?? 0),
                'discount' => (float) ($row['discount_amount'] ?? 0),
                'tax_rate' => (float) ($row['tax_rate'] ?? 0),
                'tax_amount' => (float) ($row['tax_amount'] ?? 0),
                'amount' => (float) ($row['line_total'] ?? 0),
            );
        }
        if (!$lines) {
            $total = (float) ($invoice['total_amount'] ?? 0);
            $tax = (float) ($invoice['tax_amount'] ?? 0);
            $sub = (float) ($invoice['subtotal'] ?? 0);
            if ($sub <= 0) {
                $sub = max(0, $total - $tax);
            }
            $orderNo = (string) ($order['order_no'] ?? '');
            $lines[] = array(
                'product' => $orderNo !== '' ? ('As per sales order ' . $orderNo) : 'Invoice charges',
                'sku' => '',
                'hsn' => '',
                'qty' => 1,
                'uom' => '',
                'rate' => $sub,
                'discount' => (float) ($invoice['discount_amount'] ?? 0),
                'tax_rate' => $sub > 0 ? round($tax / $sub * 100, 2) : 0,
                'tax_amount' => $tax,
                'amount' => $total,
            );
        }
        return $lines;
    }

    protected function party(int $accountId, string $gstin): array
    {
        $account = null;
        if ($accountId > 0 && $this->model->tableExists('sales_accounts')) {
            $account = $this->model->db()->table('sales_accounts')->where('id', $accountId)->get()->getRowArray();
        }
        if (!$account && $gstin !== '' && $this->model->tableExists('sales_accounts') && $this->model->db()->fieldExists('gstin', 'sales_accounts')) {
            $account = $this->model->db()->table('sales_accounts')->where('gstin', $gstin)->get()->getRowArray();
        }
        if (!$account) {
            return array('name' => '', 'ref' => '', 'gstin' => $gstin, 'address' => '', 'phone' => '', 'email' => '');
        }
        $address = trim((string) ($account['billing_address'] ?? ''));
        if ($address === '') {
            $address = trim(implode(', ', array_filter(array(
                (string) ($account['address'] ?? ''),
                (string) ($account['city'] ?? ''),
                (string) ($account['state'] ?? ''),
                (string) ($account['pincode'] ?? ''),
            ))));
        }
        return array(
            'name' => (string) ($account['name'] ?? ''),
            'ref' => (string) ($account['account_no'] ?? ''),
            'gstin' => (string) ($account['gstin'] ?? $gstin),
            'address' => $address,
            'phone' => (string) ($account['phone'] ?? ''),
            'email' => (string) ($account['email'] ?? ''),
        );
    }

    protected function seller(int $brandId): array
    {
        $brand = array();
        if ($brandId > 0) {
            try {
                $brand = \Config\ERP_Database::ci()->table('erp_brands')->where('id', $brandId)->get()->getRowArray() ?: array();
            } catch (\Throwable $e) {
                $brand = array();
            }
        }
        $address = trim((string) ($brand['address'] ?? ''));
        if ($address === '') {
            $address = trim(implode(', ', array_filter(array(
                (string) ($brand['address_line1'] ?? ''),
                (string) ($brand['address_line2'] ?? ''),
                (string) ($brand['city'] ?? ''),
                (string) ($brand['state'] ?? ''),
                (string) ($brand['pincode'] ?? ''),
            ))));
        }
        return array(
            'name' => (string) ($brand['legal_name'] ?? $brand['brand_name'] ?? ''),
            'brand' => (string) ($brand['brand_name'] ?? ''),
            'address' => $address,
            'phone' => (string) ($brand['phone'] ?? ''),
            'email' => (string) ($brand['email'] ?? ''),
        );
    }

    public function documentsForOrder(array $context, int $orderId): array
    {
        if ($orderId <= 0 || !$this->model->tableExists('sales_invoices')) {
            return array();
        }
        $this->access->assertCan($context, 'invoices.view');
        $rows = $this->model->db()->table('sales_invoices')->where('order_id', $orderId)->orderBy('id', 'ASC')->get()->getResultArray();
        $out = array();
        $seen = array();
        foreach ($rows as $row) {
            $no = (string) ($row['invoice_no'] ?? '');
            if ($no === '' || isset($seen[$no])) {
                continue;
            }
            $seen[$no] = true;
            $out[] = $this->document($context, $no);
        }
        return $out;
    }

    public function documentsForAccount(array $context, string $ref): array
    {
        $this->access->assertCan($context, 'invoices.view');
        $ref = trim($ref);
        if ($ref === '' || !$this->model->tableExists('sales_accounts') || !$this->model->tableExists('sales_invoices')) {
            return array('items' => array());
        }
        $builder = $this->model->db()->table('sales_accounts');
        if (ctype_digit($ref)) {
            $builder->groupStart()->where('id', (int) $ref)->orWhere('account_no', $ref)->groupEnd();
        } else {
            $builder->where('account_no', $ref);
        }
        $account = $builder->get()->getRowArray();
        if (!$account) {
            return array('items' => array());
        }
        $accountId = (int) $account['id'];
        $numbers = array();
        $direct = $this->model->db()->table('sales_invoices')->select('invoice_no')->where('account_id', $accountId)->orderBy('id', 'ASC')->get()->getResultArray();
        foreach ($direct as $row) {
            $no = (string) ($row['invoice_no'] ?? '');
            if ($no !== '') {
                $numbers[$no] = true;
            }
        }
        if ($this->model->tableExists('sales_orders')) {
            $orders = $this->model->db()->table('sales_orders')->select('id')->where('account_id', $accountId)->get()->getResultArray();
            $orderIds = array();
            foreach ($orders as $order) {
                $orderIds[] = (int) $order['id'];
            }
            if ($orderIds) {
                $linked = $this->model->db()->table('sales_invoices')->select('invoice_no')->whereIn('order_id', $orderIds)->orderBy('id', 'ASC')->get()->getResultArray();
                foreach ($linked as $row) {
                    $no = (string) ($row['invoice_no'] ?? '');
                    if ($no !== '') {
                        $numbers[$no] = true;
                    }
                }
            }
        }
        $items = array();
        foreach (array_keys($numbers) as $no) {
            $items[] = $this->document($context, (string) $no);
        }
        return array('items' => $items);
    }

    protected function accountDto(array $row): array
    {
        $name = '';
        $id = null;
        if (!empty($row['account_id']) && $this->model->tableExists('sales_accounts')) {
            $acc = $this->model->db()->table('sales_accounts')->where('id', (int) $row['account_id'])->get()->getRowArray();
            if ($acc) {
                $name = (string) ($acc['name'] ?? '');
                $id = (string) ($acc['account_no'] ?? '');
            }
        }
        return array('name' => $name, 'id' => $id);
    }

    protected function rowsById(string $table, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids || !$this->model->tableExists($table)) {
            return array();
        }
        $rows = $this->model->db()->table($table)->whereIn('id', $ids)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[(int) $row['id']] = $row;
        }
        return $out;
    }
}
