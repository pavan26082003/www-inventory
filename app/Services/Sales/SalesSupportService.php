<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesSupportService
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
        $this->access->assertCan($context, 'activities.view');
        if (!$this->model->tableExists('sales_support_tickets')) {
            return array('items' => array(), 'total' => 0);
        }
        $b = $this->model->db()->table('sales_support_tickets');
        $this->model->applyTenant($b, $context);
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $b->where('status', $filters['status']);
        }
        $b->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($b, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $page['items'] = array_map(array($this, 'toDto'), $page['items']);
        return $page;
    }

    public function get(array $context, $ref): array
    {
        $row = $this->findByRef($context, $ref);
        if (!$row) {
            throw new \InvalidArgumentException('Support case not found.');
        }
        return $this->toDto($row);
    }

    public function create(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'activities.create');
        if (!$this->model->tableExists('sales_support_tickets')) {
            throw new \RuntimeException('Support tickets table is not installed.');
        }
        $subject = trim((string) ($payload['subject'] ?? $payload['issue'] ?? ''));
        if ($subject === '') {
            throw new \InvalidArgumentException('Issue subject is required.');
        }
        $accountId = (int) ($payload['account_id'] ?? 0);
        if ($accountId <= 0 && !empty($payload['customerId'])) {
            $acc = (new SalesCustomerService())->findByRef($context, $payload['customerId']);
            $accountId = $acc ? (int) $acc['id'] : 0;
        }
        $ticketNo = $this->model->nextNumber($context, 'SUP', 'SUP-');
        $row = array(
            'ticket_no' => $ticketNo,
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'account_id' => $accountId ?: null,
            'order_id' => (int) ($payload['order_id'] ?? 0) ?: null,
            'subject' => $subject,
            'priority' => (string) ($payload['priority'] ?? 'Medium'),
            'status' => 'Open',
            'owner_user_id' => (int) ($payload['owner_user_id'] ?? $this->model->userId($context)),
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
        $this->model->db()->table('sales_support_tickets')->insert($row);
        $id = (int) $this->model->db()->insertID();
        $this->audit->log($context, 'support', $id, 'create', null, $row);
        return $this->get($context, $id);
    }

    public function updateStatus(array $context, $ref, array $payload): array
    {
        $this->access->assertCan($context, 'activities.edit');
        $row = $this->findByRef($context, $ref);
        if (!$row) {
            throw new \InvalidArgumentException('Support case not found.');
        }
        $status = trim((string) ($payload['status'] ?? ''));
        $allowed = array('Open', 'Assigned', 'In Progress', 'Waiting on Customer', 'Resolved', 'Closed');
        if ($status === '' || !in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid support status.');
        }
        $id = (int) $row['id'];
        $update = array('status' => $status, 'updated_at' => date('Y-m-d H:i:s'));
        $this->model->db()->table('sales_support_tickets')->where('id', $id)->update($update);
        $this->audit->log($context, 'support', $id, 'status', array('status' => $row['status']), $update);
        return $this->get($context, $id);
    }

    public function resolve(array $context, $ref, array $payload = array()): array
    {
        return $this->updateStatus($context, $ref, array('status' => 'Resolved'));
    }

    public function findByRef(array $context, $ref): ?array
    {
        if (!$this->model->tableExists('sales_support_tickets')) {
            return null;
        }
        $raw = trim((string) $ref);
        if ($raw === '') {
            return null;
        }
        $b = $this->model->db()->table('sales_support_tickets');
        $this->model->applyTenant($b, $context);
        if (is_numeric($raw) && strpos($raw, '-') === false) {
            $b->where('id', (int) $raw);
        } else {
            $b->groupStart()->where('ticket_no', $raw)->orWhere('id', (int) $raw)->groupEnd();
        }
        $row = $b->get()->getRowArray();
        return $row ?: null;
    }

    public function toDto(array $row): array
    {
        $customer = '';
        $customerId = null;
        if (!empty($row['account_id']) && $this->model->tableExists('sales_accounts')) {
            $acc = $this->model->db()->table('sales_accounts')->select('account_no, name')->where('id', (int) $row['account_id'])->get()->getRowArray();
            if ($acc) {
                $customer = (string) ($acc['name'] ?? '');
                $customerId = (string) ($acc['account_no'] ?? '');
            }
        }
        $orderRef = null;
        if (!empty($row['order_id']) && $this->model->tableExists('sales_orders')) {
            $ord = $this->model->db()->table('sales_orders')->select('order_no')->where('id', (int) $row['order_id'])->get()->getRowArray();
            $orderRef = $ord ? (string) ($ord['order_no'] ?? '') : (string) $row['order_id'];
        }
        return array(
            'numeric_id' => (int) ($row['id'] ?? 0),
            'id' => (string) ($row['ticket_no'] ?? $row['id']),
            'customer' => $customer,
            'customerId' => $customerId,
            'order' => $orderRef,
            'order_id' => (int) ($row['order_id'] ?? 0) ?: null,
            'issue' => (string) ($row['subject'] ?? ''),
            'subject' => (string) ($row['subject'] ?? ''),
            'issue_type' => (string) ($row['issue_type'] ?? 'Product Issue'),
            'priority' => (string) ($row['priority'] ?? 'Medium'),
            'status' => (string) ($row['status'] ?? 'Open'),
            'owner' => (string) ($row['owner_user_id'] ?? ''),
            'opened' => (string) ($row['created_at'] ?? ''),
            'updated' => (string) ($row['updated_at'] ?? ''),
        );
    }
}
