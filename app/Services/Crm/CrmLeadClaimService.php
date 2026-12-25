<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesAccessService;
use App\Services\Sales\SalesAuditService;

/**
 * First-contact claim for CRM leads. Distinct from manager customer assignment.
 */
class CrmLeadClaimService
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

    public function applyVisibility($builder, array $context)
    {
        if ($this->access->isCrmManager($context)) {
            return $builder;
        }
        $userId = (int) ($context['user_id'] ?? 0);
        $hasContacted = $this->hasColumn('contacted_by');
        $builder->groupStart();
        if ($hasContacted) {
            $builder->where('(contacted_by IS NULL OR contacted_by = 0)', null, false);
            $builder->orWhere('contacted_by', $userId);
        } else {
            $builder->where('(owner_user_id IS NULL OR owner_user_id = 0)', null, false);
        }
        $builder->orWhere('owner_user_id', $userId);
        $builder->groupEnd();
        return $builder;
    }

    public function isAvailable(array $row): bool
    {
        if ($this->hasColumn('contacted_by')) {
            return (int) ($row['contacted_by'] ?? 0) <= 0;
        }
        return (int) ($row['owner_user_id'] ?? 0) <= 0;
    }

    /**
     * Atomically claim an uncontacted CRM lead.
     *
     * @return array{success:bool,message:string,row?:array}
     */
    public function contactLead(array $context, int $leadId): array
    {
        $this->access->assertCan($context, 'leads.edit');
        if ($leadId <= 0 || !$this->model->tableExists('sales_leads')) {
            throw new \InvalidArgumentException('Lead not found.');
        }
        $userId = (int) ($context['user_id'] ?? 0);
        if ($userId <= 0) {
            throw new \RuntimeException('Not allowed: authenticated user required.', 403);
        }
        $now = date('Y-m-d H:i:s');
        $db = $this->model->db();
        $db->transStart();
        try {
            $locked = $db->query(
                'SELECT * FROM `sales_leads` WHERE `id` = ? AND `company_id` = ? LIMIT 1 FOR UPDATE',
                array($leadId, max(1, $this->model->companyId($context)))
            )->getRowArray();
            if (!$locked) {
                $db->transComplete();
                throw new \InvalidArgumentException('Lead not found.');
            }
            $contactedBy = (int) ($locked['contacted_by'] ?? 0);
            if ($this->hasColumn('contacted_by') && $contactedBy > 0 && $contactedBy !== $userId) {
                $db->transComplete();
                return array(
                    'success' => false,
                    'message' => 'This lead is already being handled by another salesperson.',
                    'contacted_by' => $contactedBy,
                );
            }
            if ($this->hasColumn('contacted_by') && $contactedBy === $userId) {
                $db->transComplete();
                return array('success' => true, 'message' => 'You already contacted this lead.', 'row' => $locked);
            }

            $update = array(
                'owner_user_id' => $userId,
                'updated_at' => $now,
            );
            if ($this->hasColumn('contacted_by')) {
                $update['contacted_by'] = $userId;
                $update['contacted_at'] = $now;
            }
            if ($this->hasColumn('contact_status')) {
                $update['contact_status'] = 'contacted';
            }
            if ($this->hasColumn('allocation_status')) {
                $update['allocation_status'] = 'Allocated';
            }
            $status = strtolower((string) ($locked['status'] ?? ''));
            if (in_array($status, array('new', 'unallocated', 'available', 'open', ''), true)) {
                $update['status'] = 'Contacted';
            }
            $where = $db->table('sales_leads')->where('id', $leadId);
            $this->model->applyTenant($where, $context);
            if ($this->hasColumn('contacted_by')) {
                $where->groupStart()->where('contacted_by', null)->orWhere('contacted_by', 0)->groupEnd();
            }
            $where->update($update);
            $affected = $db->affectedRows();
            if ($affected < 1 && $this->hasColumn('contacted_by')) {
                $db->transComplete();
                return array(
                    'success' => false,
                    'message' => 'This lead is already being handled by another salesperson.',
                );
            }

            $actor = trim((string) ($context['display_name'] ?? ($context['name'] ?? 'Salesperson')));
            $this->timeline->add($context, 'lead', $leadId, 'lead_contacted', 'Contacted by ' . $actor, array(
                'contacted_by' => $userId,
                'contacted_at' => $now,
            ));
            $this->audit->log($context, 'lead', $leadId, 'contacted', array('contacted_by' => 0), $update);

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Lead contact transaction failed.');
            }
        } catch (\InvalidArgumentException $e) {
            throw $e;
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $ignore) {
            }
            throw $e;
        }

        $saved = $db->table('sales_leads')->where('id', $leadId)->get()->getRowArray();
        return array('success' => true, 'message' => 'Lead contacted.', 'row' => $saved ?: $locked);
    }

    protected function hasColumn(string $col): bool
    {
        try {
            return $this->model->db()->fieldExists($col, 'sales_leads');
        } catch (\Throwable $e) {
            return false;
        }
    }
}
