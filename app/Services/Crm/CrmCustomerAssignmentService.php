<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Crm\CrmAccountModel;
use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesAccessService;
use App\Services\Sales\SalesAuditService;

/**
 * Manager/Admin assigns companies to salespeople. Does not create a lead.
 */
class CrmCustomerAssignmentService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;
    /** @var SalesAuditService */
    protected $audit;
    /** @var CrmTimelineService */
    protected $timeline;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmRelationshipWorkflowSchema();
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
        $this->audit = new SalesAuditService($this->model);
        $this->timeline = new CrmTimelineService();
    }

    public function assertManager(array $context): void
    {
        if (!$this->access->isCrmManager($context) && !$this->access->can($context, 'crm.assign_customer')) {
            throw new \RuntimeException('Not allowed: customer assignment', 403);
        }
    }

    public function currentForAccount(array $context, int $accountId): array
    {
        if ($accountId <= 0 || !$this->model->tableExists('crm_customer_assignments')) {
            return array();
        }
        $b = $this->model->db()->table('crm_customer_assignments');
        $this->model->applyTenant($b, $context);
        $row = $b->where('account_id', $accountId)->where('status', 'active')->orderBy('id', 'DESC')->get()->getRowArray();
        return $row ? $this->present($row, $context) : array();
    }

    public function historyForAccount(array $context, int $accountId): array
    {
        if ($accountId <= 0 || !$this->model->tableExists('crm_customer_assignments')) {
            return array();
        }
        $b = $this->model->db()->table('crm_customer_assignments');
        $this->model->applyTenant($b, $context);
        $rows = $b->where('account_id', $accountId)->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->present($row, $context);
        }
        return $out;
    }

    public function listForUser(array $context, int $userId): array
    {
        if ($userId <= 0 || !$this->model->tableExists('crm_customer_assignments')) {
            return array();
        }
        $b = $this->model->db()->table('crm_customer_assignments');
        $this->model->applyTenant($b, $context);
        $b->where('salesperson_user_id', $userId)
            ->where('status', 'active')
            ->orderBy('id', 'DESC');
        $out = array();
        $accountIds = array();
        $rows = $b->get()->getResultArray();
        foreach ($rows as $row) {
            $accountIds[] = (int) $row['account_id'];
        }
        $accounts = array();
        if ($accountIds && $this->model->tableExists('sales_accounts')) {
            $ab = $this->model->db()->table('sales_accounts');
            $this->model->applyTenant($ab, $context);
            $ab->whereIn('id', $accountIds);
            foreach ($ab->get()->getResultArray() as $acc) {
                $accounts[(int) $acc['id']] = $acc;
            }
        }
        foreach ($rows as $row) {
            $item = $this->present($row, $context);
            $acc = $accounts[(int) $row['account_id']] ?? array();
            $item['account_name'] = (string) ($acc['name'] ?? '');
            $item['industry'] = (string) ($acc['industry'] ?? '');
            $item['phone'] = (string) ($acc['phone'] ?? '');
            $item['email'] = (string) ($acc['email'] ?? '');
            $item['account_status'] = (string) ($acc['status'] ?? '');
            $out[] = $item;
        }
        return $out;
    }

    public function historyForUser(array $context, int $userId): array
    {
        if ($userId <= 0 || !$this->model->tableExists('crm_customer_assignments')) {
            return array();
        }
        $b = $this->model->db()->table('crm_customer_assignments');
        $this->model->applyTenant($b, $context);
        $b->groupStart()
            ->where('salesperson_user_id', $userId)
            ->orWhere('previous_salesperson_user_id', $userId)
            ->groupEnd()
            ->orderBy('id', 'DESC')
            ->limit(50);
        $out = array();
        foreach ($b->get()->getResultArray() as $row) {
            $out[] = $this->present($row, $context);
        }
        return $out;
    }

    public function assign(array $context, int $accountId, int $salespersonId, string $notes = ''): array
    {
        $this->assertManager($context);
        if ($accountId <= 0 || $salespersonId <= 0) {
            throw new \InvalidArgumentException('Customer and salesperson are required.');
        }
        $account = (new CrmAccountModel())->findById($context, $accountId);
        if (!$account) {
            throw new \InvalidArgumentException('Company not found.');
        }
        if (!$this->model->tableExists('crm_customer_assignments')) {
            throw new \RuntimeException('Customer assignment table is not installed.');
        }
        $now = date('Y-m-d H:i:s');
        $actor = (int) ($context['user_id'] ?? 0);
        $db = $this->model->db();
        $db->transStart();
        try {
            $current = $this->currentForAccount($context, $accountId);
            $previous = (int) ($current['salesperson_user_id'] ?? ($account['owner_user_id'] ?? 0));
            if (!empty($current['id'])) {
                $db->table('crm_customer_assignments')->where('id', (int) $current['id'])->update(array(
                    'status' => 'ended',
                    'ended_at' => $now,
                    'updated_at' => $now,
                ));
            }
            $row = array(
                'company_id' => max(1, $this->model->companyId($context)),
                'brand_id' => max(1, $this->model->brandId($context)),
                'account_id' => $accountId,
                'salesperson_user_id' => $salespersonId,
                'previous_salesperson_user_id' => $previous ?: null,
                'assigned_by' => $actor,
                'assigned_at' => $now,
                'status' => 'active',
                'notes' => $notes,
                'created_at' => $now,
            );
            $db->table('crm_customer_assignments')->insert($row);
            $id = (int) $db->insertID();
            if ($this->model->db()->fieldExists('owner_user_id', 'sales_accounts')) {
                $db->table('sales_accounts')->where('id', $accountId)->update(array(
                    'owner_user_id' => $salespersonId,
                    'updated_at' => $now,
                ));
            }
            $event = ($previous > 0 && $previous !== $salespersonId) ? 'customer_reassigned' : 'customer_assigned';
            $desc = ($previous > 0 && $previous !== $salespersonId)
                ? 'Customer reassigned'
                : 'Customer assigned to salesperson';
            $this->timeline->add($context, 'account', $accountId, $event, $desc, array(
                'salesperson_user_id' => $salespersonId,
                'previous_salesperson_user_id' => $previous,
                'assigned_by' => $actor,
                'notes' => $notes,
            ));
            $this->audit->log($context, 'account', $accountId, $event, array('owner_user_id' => $previous), array('owner_user_id' => $salespersonId));
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Customer assignment failed.');
            }
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $ignore) {
            }
            throw $e;
        }
        return $this->present(array_merge($row, array('id' => $id)), $context);
    }

    protected function present(array $row, array $context = array()): array
    {
        $salesperson = (int) ($row['salesperson_user_id'] ?? 0);
        $assignedBy = (int) ($row['assigned_by'] ?? 0);
        $previous = (int) ($row['previous_salesperson_user_id'] ?? 0);
        $names = new CrmSalesPerformanceService();
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'account_id' => (int) ($row['account_id'] ?? 0),
            'salesperson_user_id' => $salesperson,
            'salesperson_name' => $salesperson ? $names->userName($context, $salesperson) : '',
            'previous_salesperson_user_id' => $previous,
            'previous_salesperson_name' => $previous ? $names->userName($context, $previous) : '',
            'assigned_by' => $assignedBy,
            'assigned_by_name' => $assignedBy ? $names->userName($context, $assignedBy) : '',
            'assigned_at' => (string) ($row['assigned_at'] ?? ''),
            'ended_at' => (string) ($row['ended_at'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'notes' => (string) ($row['notes'] ?? ''),
        );
    }
}
