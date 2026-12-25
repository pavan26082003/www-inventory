<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Sales return / replacement workflow.
 * Mirrors Procurement PRN: raise from sold quotation/order, then
 * review → approve → customer confirm → credit-note or replacement → close.
 * PHP 7.4 compatible.
 */
class SalesReturnService
{
    const STATUS_REVIEW = 'Under Review';
    const STATUS_APPROVED = 'Approved';
    const STATUS_REJECTED = 'Rejected';
    const STATUS_SENT = 'Sent to Customer';
    const STATUS_CUSTOMER_ACCEPTED = 'Customer Accepted';
    const STATUS_CUSTOMER_REJECTED = 'Customer Rejected';
    const STATUS_CN_ISSUED = 'Credit Note Issued';
    const STATUS_CN_VERIFIED = 'Credit Note Verified';
    const STATUS_REPL_DISPATCHED = 'Replacement Dispatched';
    const STATUS_REPL_RECEIVED = 'Replacement Received';
    const STATUS_CLOSED = 'Closed';
    const STATUS_CANCELLED = 'Cancelled';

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
        $this->access->assertCan($context, 'returns.view');
        if (!$this->model->tableExists('sales_returns')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_returns');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $builder->where('status', $filters['status']);
        }
        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $page['items'] = array_map(array($this, 'toDto'), $page['items']);
        return $page;
    }

    public function get(array $context, $id): array
    {
        $this->access->assertCan($context, 'returns.view');
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Return not found.');
        }
        $dto = $this->toDto($row);
        $dto['items'] = $this->items((int) $row['id']);
        $dto['events'] = $this->events((int) $row['id']);
        $dto['credit_notes'] = $this->creditNotes((int) $row['id']);
        return $dto;
    }

    /**
     * Line items available to return from an accepted quotation or sales order.
     */
    public function source(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'returns.view');
        $quote = $this->resolveQuote($context, $filters['quote_id'] ?? ($filters['quote'] ?? 0));
        $order = $this->resolveOrder($context, $filters['order_id'] ?? ($filters['order'] ?? 0));

        if (!$quote && !$order) {
            throw new \InvalidArgumentException('Select an accepted quotation or a sales order.');
        }
        if (!$order && $quote) {
            $order = $this->orderForQuote($context, (int) $quote['id']);
        }
        if (!$quote && $order && !empty($order['quote_id'])) {
            $quote = $this->resolveQuote($context, (int) $order['quote_id']);
        }

        $items = $this->sourceItems($context, $quote, $order);
        return array(
            'quote' => $quote ? $this->quoteSummary($quote) : null,
            'order' => $order ? $this->orderSummary($order) : null,
            'items' => $items,
        );
    }

    public function create(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'returns.create');
        if (!$this->model->tableExists('sales_returns')) {
            throw new \RuntimeException('Returns table is not installed. Run php spark sales:install.');
        }

        $reason = trim((string) ($payload['reason'] ?? ($payload['return_reason'] ?? '')));
        if ($reason === '') {
            throw new \InvalidArgumentException('Return reason is mandatory.');
        }

        $resolution = $this->normalizeResolution($payload['resolution'] ?? ($payload['expected_resolution'] ?? 'credit_note'));
        $returnType = in_array($resolution, array('replacement', 'repair'), true) ? 'replacement' : 'return_credit';
        $condition = trim((string) ($payload['condition'] ?? ($payload['condition_note'] ?? '')));

        $quote = $this->resolveQuote($context, $payload['quote_id'] ?? ($payload['quote'] ?? ($payload['quote_no'] ?? 0)));
        $order = $this->resolveOrder($context, $payload['order_id'] ?? ($payload['order'] ?? ($payload['order_no'] ?? 0)));
        if (!$order && $quote) {
            $order = $this->orderForQuote($context, (int) $quote['id']);
        }
        if (!$quote && $order && !empty($order['quote_id'])) {
            $quote = $this->resolveQuote($context, (int) $order['quote_id']);
        }
        if (!$quote && !$order) {
            throw new \InvalidArgumentException('Raise the return from an accepted quotation or a sales order.');
        }
        if ($quote && !$this->quoteAllowsReturn($quote)) {
            throw new \InvalidArgumentException('Returns can be raised after the quotation is accepted or converted to an order.');
        }

        $sourceItems = $this->sourceItems($context, $quote, $order);
        $cleanItems = $this->buildReturnItems($payload, $sourceItems, $returnType, $reason);
        if (empty($cleanItems)) {
            throw new \InvalidArgumentException('Add at least one return item with quantity.');
        }

        $qty = 0.0;
        $amount = 0.0;
        foreach ($cleanItems as $item) {
            $qty += (float) $item['return_qty'];
            $amount += (float) $item['line_total'];
        }

        $accountId = 0;
        if ($order && !empty($order['account_id'])) {
            $accountId = (int) $order['account_id'];
        } elseif ($quote && !empty($quote['account_id'])) {
            $accountId = (int) $quote['account_id'];
        }

        $invoice = $this->latestInvoiceForOrder($context, $order);
        $now = date('Y-m-d H:i:s');
        $returnNo = (new SalesSettingsService())->documentNumber($context, 'RET', 'return', 'CN');

        $row = array(
            'return_no' => $returnNo,
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'quote_id' => $quote ? (int) $quote['id'] : null,
            'quote_no' => $quote ? (string) $quote['quote_no'] : null,
            'order_id' => $order ? (int) $order['id'] : null,
            'order_no' => $order ? (string) $order['order_no'] : null,
            'invoice_id' => $invoice ? (int) $invoice['id'] : null,
            'invoice_no' => $invoice ? (string) ($invoice['invoice_no'] ?? '') : null,
            'account_id' => $accountId > 0 ? $accountId : null,
            'amount' => $this->money($amount),
            'qty' => $this->money($qty),
            'reason' => $reason,
            'condition_note' => $condition,
            'return_type' => $returnType,
            'resolution' => $resolution,
            'status' => self::STATUS_REVIEW,
            'next_action' => 'approve',
            'owner_user_id' => $this->model->userId($context),
            'created_by' => $this->model->userId($context),
            'created_at' => $now,
            'notes' => trim((string) ($payload['notes'] ?? '')),
        );
        $row = $this->onlyExisting('sales_returns', $row);

        $db = $this->model->db();
        $db->transStart();
        $db->table('sales_returns')->insert($row);
        $id = (int) $db->insertID();

        if ($this->model->tableExists('sales_return_items')) {
            foreach ($cleanItems as $item) {
                $item['return_id'] = $id;
                $item['company_id'] = $row['company_id'];
                $item['brand_id'] = $row['brand_id'];
                $item['created_at'] = $now;
                $db->table('sales_return_items')->insert($this->onlyExisting('sales_return_items', $item));
            }
        }

        $this->addEvent($context, $id, 'created', null, self::STATUS_REVIEW, $reason);
        $db->transComplete();

        $this->audit->log($context, 'return', $id, 'create', null, $row);
        return $this->get($context, $id);
    }

    public function approve(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'returns.approve');
        $row = $this->requireRow($context, $id);
        $status = (string) ($row['status'] ?? '');
        if ($this->isPast($status, self::STATUS_APPROVED) && $status !== self::STATUS_REJECTED) {
            return $this->get($context, (int) $row['id']);
        }
        $this->assertStatus($row, array(self::STATUS_REVIEW));
        if ($this->model->tableExists('sales_return_items') && empty($this->items((int) $row['id']))) {
            throw new \InvalidArgumentException('Cannot approve a return with no line items.');
        }
        $now = date('Y-m-d H:i:s');
        $this->updateReturn($context, (int) $row['id'], array(
            'status' => self::STATUS_APPROVED,
            'next_action' => 'send_to_customer',
            'approved_at' => $now,
            'approved_by' => $this->model->userId($context),
        ));
        $note = trim((string) ($payload['note'] ?? ($payload['remarks'] ?? 'Approved')));
        $this->addEvent($context, (int) $row['id'], 'approved', $status, self::STATUS_APPROVED, $note);
        $this->audit->log($context, 'return', (int) $row['id'], 'approve', array('status' => $status), array('status' => self::STATUS_APPROVED));
        return $this->get($context, (int) $row['id']);
    }

    public function reject(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'returns.approve');
        $row = $this->requireRow($context, $id);
        $status = (string) ($row['status'] ?? '');
        if (in_array($status, array(self::STATUS_CLOSED, self::STATUS_CANCELLED, self::STATUS_REJECTED), true)) {
            throw new \InvalidArgumentException('This return can no longer be rejected.');
        }
        $note = trim((string) ($payload['note'] ?? ($payload['reason'] ?? '')));
        if ($note === '') {
            throw new \InvalidArgumentException('Rejection reason is mandatory.');
        }
        $this->updateReturn($context, (int) $row['id'], array(
            'status' => self::STATUS_REJECTED,
            'next_action' => 'none',
            'closure_note' => $note,
            'closed_at' => date('Y-m-d H:i:s'),
            'closed_by' => $this->model->userId($context),
        ));
        $this->addEvent($context, (int) $row['id'], 'rejected', $status, self::STATUS_REJECTED, $note);
        $this->audit->log($context, 'return', (int) $row['id'], 'reject', array('status' => $status), array('status' => self::STATUS_REJECTED));
        return $this->get($context, (int) $row['id']);
    }

    public function sendToCustomer(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'returns.edit');
        $row = $this->requireRow($context, $id);
        $this->assertStatus($row, array(self::STATUS_APPROVED));
        $this->updateReturn($context, (int) $row['id'], array(
            'status' => self::STATUS_SENT,
            'next_action' => 'customer_decision',
        ));
        $note = trim((string) ($payload['note'] ?? 'Sent to customer'));
        $this->addEvent($context, (int) $row['id'], 'sent_to_customer', self::STATUS_APPROVED, self::STATUS_SENT, $note);
        $this->audit->log($context, 'return', (int) $row['id'], 'update', array('status' => $row['status']), array('status' => self::STATUS_SENT));
        return $this->get($context, (int) $row['id']);
    }

    public function customerDecision(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'returns.edit');
        $row = $this->requireRow($context, $id);
        $this->assertStatus($row, array(self::STATUS_SENT));
        $decision = strtolower(trim((string) ($payload['decision'] ?? 'accept')));
        $accepted = in_array($decision, array('accept', 'accepted', 'yes', '1'), true);
        $next = $accepted
            ? ($this->isReplacement($row) ? 'dispatch_replacement' : 'issue_credit_note')
            : 'close';
        $to = $accepted ? self::STATUS_CUSTOMER_ACCEPTED : self::STATUS_CUSTOMER_REJECTED;
        $this->updateReturn($context, (int) $row['id'], array(
            'status' => $to,
            'customer_decision' => $accepted ? 'accepted' : 'rejected',
            'next_action' => $next,
        ));
        $note = trim((string) ($payload['note'] ?? ($accepted ? 'Customer accepted' : 'Customer rejected')));
        $this->addEvent($context, (int) $row['id'], $accepted ? 'customer_accepted' : 'customer_rejected', self::STATUS_SENT, $to, $note);
        return $this->get($context, (int) $row['id']);
    }

    public function issueCreditNote(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'returns.edit');
        $row = $this->requireRow($context, $id);
        if ($this->isReplacement($row)) {
            throw new \InvalidArgumentException('This return is a replacement. Record dispatch instead of a credit note.');
        }
        $this->assertStatus($row, array(self::STATUS_CUSTOMER_ACCEPTED, self::STATUS_APPROVED, self::STATUS_SENT));
        $cnNo = trim((string) ($payload['credit_note_no'] ?? ($payload['number'] ?? '')));
        if ($cnNo === '') {
            $cnNo = $this->model->nextNumber($context, 'CN', 'CN-');
        }
        $amount = $this->money($payload['amount'] ?? ($row['amount'] ?? 0));
        $now = date('Y-m-d H:i:s');
        $this->updateReturn($context, (int) $row['id'], array(
            'status' => self::STATUS_CN_ISSUED,
            'next_action' => 'verify_credit_note',
            'credit_note_no' => $cnNo,
            'credit_note_amount' => $amount,
            'credit_note_date' => date('Y-m-d'),
        ));
        if ($this->model->tableExists('sales_return_credit_notes')) {
            $this->model->db()->table('sales_return_credit_notes')->insert($this->onlyExisting('sales_return_credit_notes', array(
                'company_id' => (int) $row['company_id'],
                'brand_id' => (int) $row['brand_id'],
                'return_id' => (int) $row['id'],
                'credit_note_no' => $cnNo,
                'amount' => $amount,
                'issued_date' => date('Y-m-d'),
                'status' => 'Issued',
                'notes' => trim((string) ($payload['note'] ?? '')),
                'created_by' => $this->model->userId($context),
                'created_at' => $now,
            )));
        }
        $this->addEvent($context, (int) $row['id'], 'credit_note_issued', (string) $row['status'], self::STATUS_CN_ISSUED, $cnNo);
        return $this->get($context, (int) $row['id']);
    }

    public function verifyCreditNote(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'returns.edit');
        $row = $this->requireRow($context, $id);
        $this->assertStatus($row, array(self::STATUS_CN_ISSUED));
        $now = date('Y-m-d H:i:s');
        $this->updateReturn($context, (int) $row['id'], array(
            'status' => self::STATUS_CN_VERIFIED,
            'next_action' => 'close',
        ));
        if ($this->model->tableExists('sales_return_credit_notes')) {
            $this->model->db()->table('sales_return_credit_notes')
                ->where('return_id', (int) $row['id'])
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->update(array(
                    'status' => 'Verified',
                    'verified_at' => $now,
                    'verified_by' => $this->model->userId($context),
                ));
        }
        $this->addEvent($context, (int) $row['id'], 'credit_note_verified', self::STATUS_CN_ISSUED, self::STATUS_CN_VERIFIED, (string) ($payload['note'] ?? ''));
        return $this->get($context, (int) $row['id']);
    }

    public function receiveGoods(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'returns.edit');
        $row = $this->requireRow($context, $id);
        $this->assertStatus($row, array(self::STATUS_APPROVED, self::STATUS_SENT, self::STATUS_CUSTOMER_ACCEPTED));
        $qty = (float) ($payload['received_qty'] ?? ($payload['qty'] ?? ($row['qty'] ?? 0)));
        $this->updateReturn($context, (int) $row['id'], array(
            'status' => 'Received',
            'received_at' => date('Y-m-d H:i:s'),
            'qty' => $qty,
            'next_action' => 'inspect',
            'condition_note' => (string) ($payload['condition'] ?? ($row['condition_note'] ?? '')),
        ));
        $this->addEvent($context, (int) $row['id'], 'goods_received', (string) $row['status'], 'Received', (string) ($payload['note'] ?? 'Warehouse received returned goods'));
        return $this->get($context, (int) $row['id']);
    }

    public function inspect(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'returns.edit');
        $row = $this->requireRow($context, $id);
        $this->assertStatus($row, array('Received', self::STATUS_APPROVED, self::STATUS_CUSTOMER_ACCEPTED));
        $result = strtolower(trim((string) ($payload['result'] ?? ($payload['inspection_result'] ?? 'restockable'))));
        $allowed = array('restockable', 'repairable', 'damaged', 'scrap', 'supplier_return');
        if (!in_array($result, $allowed, true)) {
            $result = 'restockable';
        }
        $this->updateReturn($context, (int) $row['id'], array(
            'status' => 'Inspected',
            'inspection_result' => $result,
            'restock_status' => $result,
            'next_action' => $this->isReplacement($row) ? 'dispatch_replacement' : 'credit_note',
        ));
        $this->addEvent($context, (int) $row['id'], 'inspected', (string) $row['status'], 'Inspected', 'Inspection: ' . $result . '. ' . (string) ($payload['note'] ?? ''));
        return $this->get($context, (int) $row['id']);
    }

    public function dispatchReplacement(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'returns.edit');
        $row = $this->requireRow($context, $id);
        if (!$this->isReplacement($row)) {
            throw new \InvalidArgumentException('This return is a credit/refund. Issue a credit note instead.');
        }
        $this->assertStatus($row, array(self::STATUS_CUSTOMER_ACCEPTED, self::STATUS_APPROVED, self::STATUS_SENT, 'Inspected'));
        $note = trim((string) ($payload['note'] ?? ($payload['tracking'] ?? 'Replacement dispatched')));
        $replacementOrderId = 0;
        if (!empty($row['order_id'])) {
            try {
                $replacement = (new SalesOrderService())->create($context, array(
                    'customer' => $row['account_id'] ?? '',
                    'account_id' => $row['account_id'] ?? 0,
                    'quote' => $row['quote_no'] ?? '',
                    'po' => 'RMA-' . ($row['return_no'] ?? $id),
                    'notes' => 'Replacement order for return ' . ($row['return_no'] ?? ''),
                ));
                $replacementOrderId = (int) ($replacement['numeric_id'] ?? 0);
            } catch (\Throwable $e) {
            }
        }
        $update = array(
            'status' => self::STATUS_REPL_DISPATCHED,
            'replacement_status' => 'dispatched',
            'next_action' => 'receive_replacement',
        );
        if ($replacementOrderId > 0) {
            $update['replacement_order_id'] = $replacementOrderId;
        }
        $this->updateReturn($context, (int) $row['id'], $update);
        $this->addEvent($context, (int) $row['id'], 'replacement_dispatched', (string) $row['status'], self::STATUS_REPL_DISPATCHED, $note);
        return $this->get($context, (int) $row['id']);
    }

    public function receiveReplacement(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'returns.edit');
        $row = $this->requireRow($context, $id);
        $this->assertStatus($row, array(self::STATUS_REPL_DISPATCHED));
        $this->updateReturn($context, (int) $row['id'], array(
            'status' => self::STATUS_REPL_RECEIVED,
            'replacement_status' => 'received',
            'next_action' => 'close',
        ));
        $this->addEvent($context, (int) $row['id'], 'replacement_received', self::STATUS_REPL_DISPATCHED, self::STATUS_REPL_RECEIVED, (string) ($payload['note'] ?? ''));
        return $this->get($context, (int) $row['id']);
    }

    public function close(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'returns.edit');
        $row = $this->requireRow($context, $id);
        $allowed = array(self::STATUS_CN_VERIFIED, self::STATUS_REPL_RECEIVED, self::STATUS_CUSTOMER_REJECTED);
        $this->assertStatus($row, $allowed);
        $note = trim((string) ($payload['note'] ?? 'Closed'));
        $this->updateReturn($context, (int) $row['id'], array(
            'status' => self::STATUS_CLOSED,
            'next_action' => 'none',
            'closed_at' => date('Y-m-d H:i:s'),
            'closed_by' => $this->model->userId($context),
            'closure_note' => $note,
        ));
        $this->addEvent($context, (int) $row['id'], 'closed', (string) $row['status'], self::STATUS_CLOSED, $note);
        $this->audit->log($context, 'return', (int) $row['id'], 'update', array('status' => $row['status']), array('status' => self::STATUS_CLOSED));
        return $this->get($context, (int) $row['id']);
    }

    public function find(array $context, $id): ?array
    {
        if (!$this->model->tableExists('sales_returns')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_returns');
        $this->model->applyTenant($builder, $context);
        if (is_numeric($id) && (int) $id > 0 && strpos((string) $id, '-') === false) {
            $builder->where('id', (int) $id);
        } else {
            $builder->groupStart()->where('return_no', (string) $id)->orWhere('id', (int) $id)->groupEnd();
        }
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    protected function linkedOrderNo(array $row): string
    {
        $no = trim((string) ($row['order_no'] ?? ''));
        if ($no !== '') {
            return $no;
        }
        $id = (int) ($row['order_id'] ?? 0);
        if ($id <= 0 || !$this->model->tableExists('sales_orders')) {
            return '';
        }
        $order = $this->model->db()->table('sales_orders')->select('order_no')->where('id', $id)->get()->getRowArray();
        return (string) ($order['order_no'] ?? '');
    }

    protected function linkedInvoiceNo(array $row): string
    {
        $no = trim((string) ($row['invoice_no'] ?? ''));
        if ($no !== '') {
            return $no;
        }
        $id = (int) ($row['invoice_id'] ?? 0);
        if ($id <= 0 && !empty($row['order_id']) && $this->model->tableExists('sales_invoices')) {
            $inv = $this->model->db()->table('sales_invoices')->select('invoice_no')->where('order_id', (int) $row['order_id'])->orderBy('id', 'DESC')->get()->getRowArray();
            return (string) ($inv['invoice_no'] ?? '');
        }
        if ($id > 0 && $this->model->tableExists('sales_invoices')) {
            $inv = $this->model->db()->table('sales_invoices')->select('invoice_no')->where('id', $id)->get()->getRowArray();
            return (string) ($inv['invoice_no'] ?? '');
        }
        return '';
    }

    public function toDto(array $row): array
    {
        $account = $this->accountLookup((int) ($row['account_id'] ?? 0));
        $resolution = (string) ($row['resolution'] ?? 'credit_note');
        return array(
            'numeric_id' => (int) $row['id'],
            'id' => (string) ($row['return_no'] ?? $row['id']),
            'customer' => $account ? (string) $account['name'] : (string) ($row['quote_no'] ?? $row['order_no'] ?? ''),
            'customerId' => $account ? (string) ($account['account_no'] ?? $account['id']) : null,
            'quote' => (string) ($row['quote_no'] ?? ''),
            'quoteId' => !empty($row['quote_id']) ? (int) $row['quote_id'] : null,
            'order' => $this->linkedOrderNo($row),
            'orderId' => !empty($row['order_id']) ? (int) $row['order_id'] : null,
            'invoice' => $this->linkedInvoiceNo($row),
            'reason' => (string) ($row['reason'] ?? ''),
            'condition' => (string) ($row['condition_note'] ?? ''),
            'qty' => (float) ($row['qty'] ?? 0),
            'amount' => (float) ($row['amount'] ?? 0),
            'return_type' => (string) ($row['return_type'] ?? 'return_credit'),
            'resolution' => $this->resolutionLabel((string) ($row['resolution'] ?? $resolution)),
            'inventory_status' => (string) ($row['inventory_status'] ?? 'Awaiting Receipt'),
            'credit_note_status' => (string) ($row['credit_note_status'] ?? ((string) ($row['credit_note_no'] ?? '') !== '' ? 'Issued' : 'Awaiting Finance')),
            'resolution_key' => $resolution,
            'status' => (string) ($row['status'] ?? self::STATUS_REVIEW),
            'next_action' => (string) ($row['next_action'] ?? ''),
            'credit_note_no' => (string) ($row['credit_note_no'] ?? ''),
            'credit_note_amount' => (float) ($row['credit_note_amount'] ?? 0),
            'date' => substr((string) ($row['created_at'] ?? ''), 0, 10),
            'asked_on' => substr((string) ($row['created_at'] ?? ''), 0, 10),
            'owner' => $this->model->personLabel($row['owner_user_id'] ?? 0),
            'replacement' => stripos($this->resolutionLabel((string) ($row['resolution'] ?? $resolution)), 'replace') !== false,
            'credit_note_sent' => trim((string) ($row['credit_note_no'] ?? '')) !== '',
            'goods_back' => $this->goodsBackLabel($row),
        );
    }

    protected function goodsBackLabel(array $row): string
    {
        $items = $this->items((int) ($row['id'] ?? 0));
        $sold = 0.0;
        $asked = 0.0;
        foreach ($items as $item) {
            $sold += (float) ($item['sold_qty'] ?? 0);
            $asked += (float) ($item['qty'] ?? 0);
        }
        if ($sold <= 0) {
            $sold = (float) ($row['qty'] ?? 0);
            $asked = $sold;
        }
        $state = strtolower((string) ($row['inventory_status'] ?? ''));
        if ($state === '' || strpos($state, 'await') !== false || strpos($state, 'not received') !== false) {
            return 'Not received';
        }
        if (strpos($state, 'partial') !== false || ($asked > 0 && $asked + 0.001 < $sold)) {
            return 'Partial — ' . $this->qtyText($asked) . ' of ' . $this->qtyText($sold);
        }
        return 'All products returned';
    }

    protected function qtyText(float $qty): string
    {
        return abs($qty - round($qty)) < 0.001 ? (string) (int) round($qty) : (string) $qty;
    }

    protected function items(int $returnId): array
    {
        if (!$this->model->tableExists('sales_return_items')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_return_items')->where('return_id', $returnId)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'id' => (int) $row['id'],
                'product' => (string) ($row['product_name'] ?? ''),
                'sku' => (string) ($row['sku'] ?? ''),
                'sold_qty' => (float) ($row['sold_qty'] ?? 0),
                'qty' => (float) ($row['return_qty'] ?? 0),
                'replacement_qty' => (float) ($row['replacement_qty'] ?? 0),
                'unit_price' => (float) ($row['unit_price'] ?? 0),
                'amount' => (float) ($row['line_total'] ?? 0),
            );
        }
        return $out;
    }

    protected function events(int $returnId): array
    {
        if (!$this->model->tableExists('sales_return_events')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_return_events')->where('return_id', $returnId)->orderBy('id', 'ASC')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'type' => (string) ($row['event_type'] ?? ''),
                'from' => (string) ($row['from_status'] ?? ''),
                'to' => (string) ($row['to_status'] ?? ''),
                'note' => (string) ($row['note'] ?? ''),
                'at' => (string) ($row['created_at'] ?? ''),
            );
        }
        return $out;
    }

    protected function creditNotes(int $returnId): array
    {
        if (!$this->model->tableExists('sales_return_credit_notes')) {
            return array();
        }
        return $this->model->db()->table('sales_return_credit_notes')->where('return_id', $returnId)->orderBy('id', 'DESC')->get()->getResultArray();
    }

    protected function addEvent(array $context, int $returnId, string $type, $from, $to, $note = ''): void
    {
        if (!$this->model->tableExists('sales_return_events')) {
            return;
        }
        try {
            $this->model->db()->table('sales_return_events')->insert(array(
                'company_id' => max(1, $this->model->companyId($context)),
                'brand_id' => max(1, $this->model->brandId($context)),
                'return_id' => $returnId,
                'event_type' => $type,
                'from_status' => $from ? (string) $from : null,
                'to_status' => $to ? (string) $to : null,
                'note' => $note !== '' ? substr((string) $note, 0, 500) : null,
                'created_by' => $this->model->userId($context),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
        }
    }

    protected function updateReturn(array $context, int $id, array $fields): void
    {
        $fields['updated_by'] = $this->model->userId($context);
        $this->model->db()->table('sales_returns')->where('id', $id)->update($this->onlyExisting('sales_returns', $fields));
    }

    protected function requireRow(array $context, $id): array
    {
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Return not found.');
        }
        return $row;
    }

    protected function assertStatus(array $row, array $allowed): void
    {
        $status = (string) ($row['status'] ?? '');
        if (!in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException('This action is not available from status "' . $status . '".');
        }
    }

    protected function isPast(string $status, string $after): bool
    {
        $order = array(
            self::STATUS_REVIEW,
            self::STATUS_APPROVED,
            self::STATUS_SENT,
            self::STATUS_CUSTOMER_ACCEPTED,
            self::STATUS_CN_ISSUED,
            self::STATUS_CN_VERIFIED,
            self::STATUS_REPL_DISPATCHED,
            self::STATUS_REPL_RECEIVED,
            self::STATUS_CLOSED,
        );
        $a = array_search($status, $order, true);
        $b = array_search($after, $order, true);
        return $a !== false && $b !== false && $a >= $b;
    }

    protected function isReplacement(array $row): bool
    {
        $type = strtolower((string) ($row['return_type'] ?? ''));
        $resolution = strtolower((string) ($row['resolution'] ?? ''));
        return $type === 'replacement' || in_array($resolution, array('replacement', 'repair'), true);
    }

    protected function normalizeResolution($value): string
    {
        $raw = strtolower(trim(str_replace(array(' ', '-'), '_', (string) $value)));
        $map = array(
            'replacement' => 'replacement',
            'repair' => 'repair',
            'credit_note' => 'credit_note',
            'creditnote' => 'credit_note',
            'credit' => 'credit_note',
            'refund' => 'refund',
        );
        if (!isset($map[$raw])) {
            throw new \InvalidArgumentException('Select a valid resolution: replacement, repair, credit note, or refund.');
        }
        return $map[$raw];
    }

    protected function resolutionLabel(string $key): string
    {
        $map = array(
            'replacement' => 'Replacement',
            'repair' => 'Repair',
            'credit_note' => 'Credit Note',
            'refund' => 'Refund',
        );
        return isset($map[$key]) ? $map[$key] : $key;
    }

    protected function quoteAllowsReturn(array $quote): bool
    {
        $status = strtolower(trim((string) ($quote['status'] ?? '')));
        return in_array($status, array(
            'accepted',
            'converted to order',
            'converted',
        ), true);
    }

    protected function resolveQuote(array $context, $id): ?array
    {
        $id = is_string($id) ? trim($id) : $id;
        if ($id === '' || $id === null || $id === 0 || $id === '0') {
            return null;
        }
        if (!$this->model->tableExists('sales_quotes')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_quotes');
        $this->model->applyTenant($builder, $context);
        if (is_numeric($id) && strpos((string) $id, '-') === false) {
            $builder->where('id', (int) $id);
        } else {
            $builder->groupStart()->where('quote_no', (string) $id)->orWhere('id', (int) $id)->groupEnd();
        }
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    protected function resolveOrder(array $context, $id): ?array
    {
        $id = is_string($id) ? trim($id) : $id;
        if ($id === '' || $id === null || $id === 0 || $id === '0' || $id === 'None · direct order') {
            return null;
        }
        if (!$this->model->tableExists('sales_orders')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_orders');
        $this->model->applyTenant($builder, $context);
        if (is_numeric($id) && strpos((string) $id, '-') === false) {
            $builder->where('id', (int) $id);
        } else {
            $builder->groupStart()->where('order_no', (string) $id)->orWhere('id', (int) $id)->groupEnd();
        }
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    protected function orderForQuote(array $context, int $quoteId): ?array
    {
        if ($quoteId <= 0 || !$this->model->tableExists('sales_orders')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_orders')->where('quote_id', $quoteId);
        $this->model->applyTenant($builder, $context);
        $row = $builder->orderBy('id', 'DESC')->get()->getRowArray();
        return $row ?: null;
    }

    protected function latestInvoiceForOrder(array $context, $order): ?array
    {
        if (!$order || !$this->model->tableExists('sales_invoices')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_invoices')->where('order_id', (int) $order['id']);
        $this->model->applyTenant($builder, $context);
        $row = $builder->orderBy('id', 'DESC')->get()->getRowArray();
        return $row ?: null;
    }

    protected function quoteSummary(array $quote): array
    {
        $account = $this->accountLookup((int) ($quote['account_id'] ?? 0));
        return array(
            'numeric_id' => (int) $quote['id'],
            'id' => (string) $quote['quote_no'],
            'customer' => $account ? (string) $account['name'] : (string) ($quote['title'] ?? ''),
            'status' => (string) ($quote['status'] ?? ''),
            'total' => (float) ($quote['total_amount'] ?? 0),
        );
    }

    protected function orderSummary(array $order): array
    {
        return array(
            'numeric_id' => (int) $order['id'],
            'id' => (string) $order['order_no'],
            'status' => (string) ($order['status'] ?? ''),
            'value' => (float) ($order['total_amount'] ?? 0),
        );
    }

    protected function sourceItems(array $context, $quote, $order): array
    {
        $items = array();
        if ($order && $this->model->tableExists('sales_order_items')) {
            $rows = $this->model->db()->table('sales_order_items')->where('order_id', (int) $order['id'])->orderBy('sort_order', 'ASC')->get()->getResultArray();
            foreach ($rows as $row) {
                $sold = (float) ($row['quantity'] ?? 0);
                $items[] = $this->sourceItemRow('order_item', $row, $sold, (int) ($row['quote_item_id'] ?? 0));
            }
        }
        if (empty($items) && $quote && $this->model->tableExists('sales_quote_items')) {
            $rows = $this->model->db()->table('sales_quote_items')->where('quote_id', (int) $quote['id'])->orderBy('sort_order', 'ASC')->get()->getResultArray();
            foreach ($rows as $row) {
                $sold = (float) ($row['quantity'] ?? 0);
                $items[] = $this->sourceItemRow('quote_item', $row, $sold, (int) $row['id']);
            }
        }
        if (empty($items)) {
            $sold = 1.0;
            $price = $order ? (float) ($order['total_amount'] ?? 0) : (float) ($quote['total_amount'] ?? 0);
            $name = $quote ? (string) ($quote['title'] ?? 'Quoted item') : 'Order item';
            $items[] = array(
                'key' => 'header',
                'source' => 'header',
                'quote_item_id' => null,
                'order_item_id' => null,
                'product_id' => null,
                'product' => $name,
                'sku' => '',
                'uom' => 'Nos',
                'sold_qty' => $sold,
                'returned_qty' => 0,
                'available_qty' => $sold,
                'unit_price' => $price,
            );
        }

        foreach ($items as $i => $item) {
            $returned = $this->alreadyReturnedQty($context, $item);
            $items[$i]['returned_qty'] = $returned;
            $items[$i]['available_qty'] = max(0, (float) $item['sold_qty'] - $returned);
        }
        return $items;
    }

    protected function sourceItemRow(string $source, array $row, float $sold, int $quoteItemId): array
    {
        return array(
            'key' => $source . ':' . (int) $row['id'],
            'source' => $source,
            'quote_item_id' => $quoteItemId > 0 ? $quoteItemId : null,
            'order_item_id' => $source === 'order_item' ? (int) $row['id'] : null,
            'product_id' => !empty($row['product_id']) ? (int) $row['product_id'] : null,
            'product' => (string) ($row['product_name'] ?? 'Item'),
            'sku' => (string) ($row['sku'] ?? ''),
            'uom' => (string) ($row['uom'] ?? 'Nos'),
            'sold_qty' => $sold,
            'returned_qty' => 0,
            'available_qty' => $sold,
            'unit_price' => (float) ($row['unit_price'] ?? 0),
        );
    }

    protected function alreadyReturnedQty(array $context, array $item): float
    {
        if (!$this->model->tableExists('sales_return_items') || !$this->model->tableExists('sales_returns')) {
            return 0;
        }
        try {
            $builder = $this->model->db()->table('sales_return_items sri');
            $builder->selectSum('sri.return_qty', 'qty');
            $builder->join('sales_returns sr', 'sr.id = sri.return_id');
            $companyId = $this->model->companyId($context);
            $brandId = $this->model->brandId($context);
            if ($companyId > 0) {
                $builder->where('sr.company_id', $companyId);
            }
            if ($brandId > 0) {
                $builder->where('sr.brand_id', $brandId);
            }
            $builder->where('sr.deleted_at', null);
            $builder->whereNotIn('sr.status', array(self::STATUS_REJECTED, self::STATUS_CANCELLED));
            if (!empty($item['order_item_id'])) {
                $builder->where('sri.order_item_id', (int) $item['order_item_id']);
            } elseif (!empty($item['quote_item_id'])) {
                $builder->where('sri.quote_item_id', (int) $item['quote_item_id']);
            } else {
                return 0;
            }
            $row = $builder->get()->getRowArray();
            return (float) ($row['qty'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function buildReturnItems(array $payload, array $sourceItems, string $returnType, string $reason): array
    {
        $requested = isset($payload['items']) && is_array($payload['items']) ? $payload['items'] : array();
        $headerQty = (float) ($payload['qty'] ?? ($payload['return_qty'] ?? 0));
        $map = array();
        foreach ($sourceItems as $src) {
            $map[$src['key']] = $src;
            if (!empty($src['order_item_id'])) {
                $map['order_item:' . $src['order_item_id']] = $src;
            }
            if (!empty($src['quote_item_id'])) {
                $map['quote_item:' . $src['quote_item_id']] = $src;
            }
        }

        $picked = array();
        foreach ($requested as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $qty = (float) ($raw['return_qty'] ?? ($raw['qty'] ?? 0));
            if ($qty <= 0) {
                continue;
            }
            $src = null;
            if (!empty($raw['key']) && isset($map[$raw['key']])) {
                $src = $map[$raw['key']];
            } elseif (!empty($raw['order_item_id']) && isset($map['order_item:' . (int) $raw['order_item_id']])) {
                $src = $map['order_item:' . (int) $raw['order_item_id']];
            } elseif (!empty($raw['quote_item_id']) && isset($map['quote_item:' . (int) $raw['quote_item_id']])) {
                $src = $map['quote_item:' . (int) $raw['quote_item_id']];
            }
            if (!$src) {
                continue;
            }
            $picked[] = array('src' => $src, 'qty' => $qty);
        }

        if (empty($picked) && $headerQty > 0) {
            $remaining = $headerQty;
            foreach ($sourceItems as $src) {
                if ($remaining <= 0) {
                    break;
                }
                $avail = (float) $src['available_qty'];
                if ($avail <= 0) {
                    continue;
                }
                $take = min($remaining, $avail);
                $picked[] = array('src' => $src, 'qty' => $take);
                $remaining -= $take;
            }
            if ($remaining > 0.0001 && count($sourceItems) === 1 && $sourceItems[0]['source'] === 'header') {
                $picked = array(array('src' => $sourceItems[0], 'qty' => $headerQty));
            } elseif ($remaining > 0.0001) {
                throw new \InvalidArgumentException('Return quantity cannot exceed quoted or ordered quantity.');
            }
        }

        $clean = array();
        $lineNo = 0;
        foreach ($picked as $pick) {
            $src = $pick['src'];
            $qty = (float) $pick['qty'];
            $avail = (float) $src['available_qty'];
            if ($src['source'] !== 'header' && $qty > $avail + 0.0001) {
                throw new \InvalidArgumentException('Return quantity cannot exceed remaining quantity for ' . $src['product'] . '.');
            }
            $lineNo++;
            $unit = (float) $src['unit_price'];
            $clean[] = array(
                'quote_item_id' => $src['quote_item_id'],
                'order_item_id' => $src['order_item_id'],
                'product_id' => $src['product_id'],
                'product_name' => $src['product'],
                'sku' => $src['sku'],
                'uom' => $src['uom'],
                'sold_qty' => $src['sold_qty'],
                'return_qty' => $qty,
                'replacement_qty' => $returnType === 'replacement' ? $qty : 0,
                'unit_price' => $unit,
                'line_total' => $qty * $unit,
                'action_type' => $returnType,
                'return_reason' => $reason,
                'sort_order' => $lineNo,
            );
        }
        return $clean;
    }

    protected function accountLookup(int $accountId): ?array
    {
        if ($accountId <= 0 || !$this->model->tableExists('sales_accounts')) {
            return null;
        }
        $row = $this->model->db()->table('sales_accounts')->where('id', $accountId)->get()->getRowArray();
        return $row ?: null;
    }

    protected function onlyExisting(string $table, array $row): array
    {
        $out = array();
        foreach ($row as $key => $value) {
            try {
                if ($this->model->db()->fieldExists($key, $table)) {
                    $out[$key] = $value;
                }
            } catch (\Throwable $e) {
                $out[$key] = $value;
            }
        }
        return $out;
    }

    protected function money($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
