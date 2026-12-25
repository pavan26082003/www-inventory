<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Discount / credit / quotation approvals against sales_approval_requests.
 * PHP 7.4 compatible — matches real table columns only.
 */
class SalesApprovalService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;
    /** @var SalesAuditService */
    protected $audit;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
        $this->audit = new SalesAuditService($this->model);
    }

    public function list(array $context, array $filters = array()): array
    {
        // Managers need to see the queue; decide() still requires approve permission.
        if (!$this->access->can($context, 'quotations.approve') && !$this->access->can($context, 'quotations.view')) {
            $this->access->assertCan($context, 'quotations.approve');
        }
        if (!$this->model->tableExists('sales_approval_requests')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_approval_requests');
        $this->model->applyTenant($builder, $context);
        if (!empty($filters['status'])) {
            $builder->where('status', (string) $filters['status']);
        }
        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $items = array();
        foreach ($page['items'] as $row) {
            $items[] = $this->toDto($row);
        }
        $page['items'] = $items;
        return $page;
    }

    /**
     * Create a Pending approval row using only schema columns.
     */
    public function create(array $context, array $payload): array
    {
        if (!$this->model->tableExists('sales_approval_requests')) {
            throw new \RuntimeException('Approvals table is missing. Run php spark sales:install.');
        }
        $entityType = (string) ($payload['entity_type'] ?? 'quotation');
        $entityId = (int) ($payload['entity_id'] ?? 0);
        if ($entityId <= 0) {
            throw new \InvalidArgumentException('Approval entity is required.');
        }
        $title = trim((string) ($payload['title'] ?? 'Approval request'));
        $amount = (float) ($payload['amount'] ?? 0);
        $notes = trim((string) ($payload['notes'] ?? ($payload['impact'] ?? '')));
        $workflow = (string) ($payload['workflow_code'] ?? 'discount_approval');
        $priority = (string) ($payload['priority'] ?? 'High');
        $now = date('Y-m-d H:i:s');

        // Avoid duplicate Pending rows for the same entity.
        $existing = $this->model->db()->table('sales_approval_requests')
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->where('status', 'Pending')
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        if ($existing) {
            $this->model->db()->table('sales_approval_requests')->where('id', (int) $existing['id'])->update(array(
                'title' => $title,
                'amount' => $amount,
                'notes' => $notes !== '' ? $notes : ($existing['notes'] ?? null),
                'workflow_code' => $workflow,
                'priority' => $priority,
                'updated_at' => $now,
            ));
            return $this->toDto($this->model->db()->table('sales_approval_requests')->where('id', (int) $existing['id'])->get()->getRowArray());
        }

        $approvalNo = $this->model->nextNumber($context, 'APR', 'APR-');
        $row = array(
            'approval_no' => $approvalNo,
            'company_id' => (int) ($payload['company_id'] ?? $this->model->companyId($context)),
            'brand_id' => (int) ($payload['brand_id'] ?? $this->model->brandId($context)),
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'workflow_code' => $workflow,
            'title' => $title,
            'amount' => $amount,
            'current_step' => 1,
            'total_steps' => 1,
            'status' => 'Pending',
            'priority' => $priority,
            'requested_by' => $this->model->userId($context),
            'requested_at' => $now,
            'notes' => $notes !== '' ? $notes : null,
            'created_at' => $now,
        );
        $this->model->db()->table('sales_approval_requests')->insert($row);
        $id = (int) $this->model->db()->insertID();
        $this->audit->log($context, 'approval', $id, 'create', null, $row);
        return $this->toDto($this->model->db()->table('sales_approval_requests')->where('id', $id)->get()->getRowArray());
    }

    public function decide(array $context, int $id, string $decision, string $comments = ''): array
    {
        $this->access->assertCan($context, 'quotations.approve');
        $approved = strtolower($decision) !== 'reject' && strtolower($decision) !== 'rejected';
        $status = $approved ? 'Approved' : 'Rejected';
        if (!$this->model->tableExists('sales_approval_requests')) {
            throw new \RuntimeException('Approvals table is missing.');
        }
        $row = $this->model->db()->table('sales_approval_requests')->where('id', $id)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Approval request not found.');
        }
        if (in_array((string) ($row['status'] ?? ''), array('Approved', 'Rejected', 'Cancelled'), true)) {
            return $this->toDto($row);
        }
        $now = date('Y-m-d H:i:s');
        $notes = trim((string) ($row['notes'] ?? ''));
        if ($comments !== '') {
            $notes = ($notes !== '' ? $notes . "\n" : '') . $comments;
        }
        $this->model->db()->table('sales_approval_requests')->where('id', $id)->update(array(
            'status' => $status,
            'final_decision_by' => $this->model->userId($context),
            'completed_at' => $now,
            'notes' => $notes !== '' ? $notes : null,
            'updated_at' => $now,
        ));
        $this->applyDecisionToEntity($context, $row, $approved, $comments);
        $this->audit->log($context, 'approval', $id, 'update', $row, array('status' => $status, 'comments' => $comments));
        $fresh = $this->model->db()->table('sales_approval_requests')->where('id', $id)->get()->getRowArray();
        return $this->toDto($fresh);
    }

    protected function applyDecisionToEntity(array $context, array $approval, $approved, $comments)
    {
        $type = (string) ($approval['entity_type'] ?? '');
        $entityId = (int) ($approval['entity_id'] ?? 0);
        if ($entityId <= 0) {
            return;
        }
        if (in_array($type, array('quotation', 'quote', 'discount_request'), true) && $this->model->tableExists('sales_quotes')) {
            $quote = $this->model->db()->table('sales_quotes')->where('id', $entityId)->get()->getRowArray();
            if (!$quote && $type === 'discount_request') {
                // Seed rows used discount_request entity pointing at discount request ids — try quote by approval title no.
                return;
            }
            if ($quote) {
                $update = array(
                    'approval_status' => $approved ? 'Approved' : 'Rejected',
                    'updated_by' => $this->model->userId($context),
                );
                if ($approved) {
                    $update['status'] = 'Approved';
                    if (strcasecmp((string) ($approval['workflow_code'] ?? ''), 'price_override') === 0
                        && $this->model->db()->fieldExists('manual_total_amount', 'sales_quotes')
                        && $quote['manual_total_amount'] !== null
                        && $quote['manual_total_amount'] !== ''
                        && strcasecmp((string) ($quote['manual_total_status'] ?? ''), 'Pending') === 0
                    ) {
                        $update['total_amount'] = $quote['manual_total_amount'];
                        $update['manual_total_status'] = 'Approved';
                    }
                } else {
                    // Keep commercial conversation open after reject so salesperson can revise again.
                    $update['status'] = 'Under Negotiation';
                    if (strcasecmp((string) ($approval['workflow_code'] ?? ''), 'price_override') === 0
                        && $this->model->db()->fieldExists('manual_total_status', 'sales_quotes')
                    ) {
                        $update['manual_total_status'] = 'Rejected';
                    }
                }
                $this->model->db()->table('sales_quotes')->where('id', (int) $quote['id'])->update($update);
                (new SalesStatusSyncService())->syncFromQuote($context, array_merge($quote, $update));
            }
        }
        if ($type === 'order' && $this->model->tableExists('sales_orders') && $approved) {
            $this->model->db()->table('sales_orders')->where('id', $entityId)->update(array(
                'status' => 'Confirmed',
                'updated_by' => $this->model->userId($context),
            ));
        }
    }

    public function toDto(array $row): array
    {
        $entityType = (string) ($row['entity_type'] ?? '');
        $entityId = (int) ($row['entity_id'] ?? 0);
        $record = (string) ($row['approval_no'] ?? $row['id']);
        $customer = '';
        $impact = (string) ($row['notes'] ?? '');
        $request = (string) ($row['title'] ?? 'Approval');

        if (in_array($entityType, array('quotation', 'quote'), true) && $entityId > 0 && $this->model->tableExists('sales_quotes')) {
            $quote = $this->model->db()->table('sales_quotes')->where('id', $entityId)->get()->getRowArray();
            if ($quote) {
                $record = (string) ($quote['quote_no'] ?? $record);
                $customer = (string) ($quote['title'] ?? '');
                if (!empty($quote['account_id']) && $this->model->tableExists('sales_accounts')) {
                    $acc = $this->model->db()->table('sales_accounts')->where('id', (int) $quote['account_id'])->get()->getRowArray();
                    if ($acc && !empty($acc['name'])) {
                        $customer = (string) $acc['name'];
                    }
                }
                $sub = (float) ($quote['subtotal'] ?? 0);
                $disc = (float) ($quote['discount_amount'] ?? ($row['amount'] ?? 0));
                if ($sub > 0 && $disc > 0) {
                    $pct = round(($disc / $sub) * 100, 1);
                    $impact = $pct . '% discount (₹' . number_format($disc, 2) . ')';
                }
            }
        } elseif ($entityType === 'order' && $entityId > 0 && $this->model->tableExists('sales_orders')) {
            $order = $this->model->db()->table('sales_orders')->where('id', $entityId)->get()->getRowArray();
            if ($order) {
                $record = (string) ($order['order_no'] ?? $record);
            }
        }

        $by = $this->model->personLabel($row['requested_by'] ?? 0);
        if ($by === 'Unassigned') {
            $by = '';
        }
        if ($by === 'Unmapped owner' && $this->model->tableExists('sales_users')) {
            try {
                $u = $this->model->db()->table('sales_users')->where('id', (int) ($row['requested_by'] ?? 0))->get()->getRowArray();
                if (!empty($u['display_name'])) {
                    $by = (string) $u['display_name'];
                } elseif (!empty($u['name'])) {
                    $by = (string) $u['name'];
                }
            } catch (\Throwable $e) {
            }
        }

        $typeLabel = 'Approval';
        if (stripos($request, 'discount') !== false || $entityType === 'discount_request') {
            $typeLabel = 'Discount';
        } elseif (stripos($request, 'credit') !== false || $entityType === 'order') {
            $typeLabel = 'Credit';
        } elseif (in_array($entityType, array('quotation', 'quote'), true)) {
            $typeLabel = 'Quotation';
        }

        return array(
            'id' => (string) ($row['id'] ?? ''),
            'numeric_id' => (int) ($row['id'] ?? 0),
            'approval_no' => (string) ($row['approval_no'] ?? ''),
            'request' => $typeLabel,
            'title' => $request,
            'record' => $record,
            'customer' => $customer,
            'by' => $by,
            'amount' => (float) ($row['amount'] ?? 0),
            'impact' => $impact !== '' ? $impact : $request,
            'level' => 'L' . (string) ($row['current_step'] ?? 1),
            'date' => (string) ($row['requested_at'] ?? ($row['created_at'] ?? '')),
            'status' => (string) ($row['status'] ?? 'Pending'),
            'entity_type' => $entityType,
            'entity_id' => $entityId,
        );
    }
}
