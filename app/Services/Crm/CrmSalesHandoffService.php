<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Crm\CrmOpportunityModel;
use App\Models\Crm\CrmSalesHandoffModel;
use App\Services\Sales\SalesAccessService;
use App\Services\Sales\SalesOpportunityService;

/**
 * CRM Send to Sales → crm_sales_handoffs (Pending) → Sales accept creates sales_deals.
 *
 * Invariant: status Accepted requires a valid sales_record_id + sales_record_ref.
 * Handoff Accepted ≠ Sales Won.
 */
class CrmSalesHandoffService
{
    /** @var CrmSalesHandoffModel */
    protected $model;
    /** @var CrmOpportunityModel */
    protected $oppModel;
    /** @var CrmTimelineService */
    protected $timeline;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmOpportunitySchema();
        $this->model = new CrmSalesHandoffModel();
        $this->oppModel = new CrmOpportunityModel();
        $this->timeline = new CrmTimelineService();
    }

    public function list(array $context, array $filters = array()): array
    {
        if (!$this->model->tableExists('crm_sales_handoffs')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('crm_sales_handoffs');
        $this->model->applyTenant($builder, $context);
        if (!empty($filters['status'])) {
            $builder->where('status', $filters['status']);
        }
        $builder->orderBy('id', 'DESC')->limit(200);
        $rows = $builder->get()->getResultArray();
        $items = array_map(array($this, 'toDto'), $rows);
        return array('items' => $items, 'total' => count($items));
    }

    public function get(array $context, int $id): array
    {
        $row = $this->model->findById($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Handoff not found.');
        }
        return $this->toDto($row);
    }

    public function createFromWonOpportunity(array $context, int $opportunityId, array $payload = array()): array
    {
        return $this->createFromOpportunity($context, $opportunityId, $payload);
    }

    /**
     * Create (or reuse) a Pending Sales handoff from an open CRM opportunity.
     * Requires the Sales module. Does not mark the CRM opportunity Won.
     */
    public function createFromOpportunity(array $context, int $opportunityId, array $payload = array()): array
    {
        (new SalesAccessService())->assertModule($context, 'sales');
        if ($opportunityId <= 0) {
            throw new \InvalidArgumentException('Opportunity id required.');
        }
        $existing = $this->model->findByOpportunity($context, $opportunityId);
        if ($existing) {
            $st = (string) ($existing['status'] ?? '');
            if (in_array($st, array('Rejected', 'Failed'), true)) {
                $this->model->updateRow($context, (int) $existing['id'], array(
                    'status' => 'Pending',
                    'reject_reason' => null,
                    'rejected_at' => null,
                    'sales_record_id' => null,
                    'sales_record_ref' => null,
                    'sales_record_type' => null,
                    'accepted_at' => null,
                ));
                $this->timeline->add($context, 'handoff', (int) $existing['id'], 'reopened', 'Handoff reopened as Pending');
                return $this->get($context, (int) $existing['id']);
            }
            return $this->toDto($existing);
        }

        $opp = $this->oppModel->findById($context, $opportunityId);
        if (!$opp) {
            throw new \InvalidArgumentException('Opportunity not found.');
        }
        $oppStatus = (string) ($opp['status'] ?? '');
        if ($oppStatus === 'Lost') {
            throw new \InvalidArgumentException('Lost opportunities cannot create a Sales handoff.');
        }

        $handoffNo = $this->model->nextNumber($context, 'CRM_HO', 'HO-');
        $finalValue = (float) ($payload['won_value'] ?? $payload['final_value'] ?? $opp['won_value'] ?? $opp['expected_value'] ?? 0);
        $data = array(
            'handoff_no' => $handoffNo,
            'opportunity_id' => $opportunityId,
            'account_id' => !empty($opp['account_id']) ? (int) $opp['account_id'] : null,
            'contact_id' => !empty($opp['contact_id']) ? (int) $opp['contact_id'] : null,
            'lead_id' => !empty($opp['lead_id']) ? (int) $opp['lead_id'] : null,
            'products_json' => json_encode(array(array(
                'product' => (string) ($opp['product'] ?? ''),
                'qty' => (float) ($opp['quantity'] ?? 1),
                'value' => $finalValue,
            ))),
            'quantity' => (float) ($opp['quantity'] ?? 1),
            'final_value' => $finalValue,
            'billing_contact' => (string) ($payload['billing_contact'] ?? $opp['contact_name'] ?? ''),
            'shipping_contact' => (string) ($payload['shipping_contact'] ?? ''),
            'customer_requirement' => (string) ($payload['customer_requirement'] ?? $opp['notes'] ?? ''),
            'expected_delivery' => $this->dateOrNull($payload['expected_delivery'] ?? null),
            'po_reference' => (string) ($payload['po_reference'] ?? ''),
            'commercial_notes' => (string) ($payload['commercial_notes'] ?? ''),
            'crm_owner_user_id' => (int) ($opp['owner_user_id'] ?? $this->model->userId($context)),
            'status' => 'Pending',
            'created_by' => $this->model->userId($context),
        );
        $handoffCtx = $context;
        $handoffCtx['_ownership_parent'] = $opp;
        $id = $this->model->insertRow($handoffCtx, $data);
        $this->oppModel->updateRow($context, $opportunityId, array(
            'sales_handoff_id' => $id,
            'updated_by' => $this->model->userId($context),
        ));
        $this->timeline->add($context, 'opportunity', $opportunityId, 'handoff_created', 'Sales handoff ' . $handoffNo . ' created (Pending)');
        $this->timeline->add($context, 'handoff', $id, 'created', 'Handoff Pending for opportunity ' . ($opp['opp_no'] ?? $opportunityId));
        return $this->get($context, $id);
    }

    /**
     * Accept handoff → create sales_deals via SalesOpportunityService (idempotent).
     * Never leaves Accepted without a Sales record reference.
     */
    public function accept(array $context, int $id, array $payload = array()): array
    {
        (new SalesAccessService())->assertModule($context, 'sales');
        $row = $this->model->findById($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Handoff not found.');
        }

        $status = (string) ($row['status'] ?? '');
        if ($status === 'Rejected') {
            throw new \InvalidArgumentException('Rejected handoff cannot be accepted.');
        }

        // Idempotent: already Accepted with a valid Sales link
        if ($this->hasValidSalesLink($row) && in_array($status, array('Accepted', 'Completed', 'Processing'), true)) {
            $dto = $this->toDto($row);
            $dto['already_accepted'] = true;
            $dto['success'] = true;
            return $dto;
        }

        // Incomplete Accepted (no Sales ref) — try reconnect, else complete via normal create path
        if (in_array($status, array('Accepted', 'Completed', 'Processing'), true) && !$this->hasValidSalesLink($row)) {
            $reconnected = $this->tryReconnectExistingDeal($context, $row);
            if ($reconnected) {
                $dto = $this->toDto($reconnected);
                $dto['already_accepted'] = true;
                $dto['repaired'] = true;
                $dto['success'] = true;
                return $dto;
            }
            // Reset to retryable Pending before creating a deal (same domain accept path)
            $this->model->updateRow($context, $id, array(
                'status' => 'Pending',
                'accepted_at' => null,
                'sales_record_id' => null,
                'sales_record_ref' => null,
                'sales_record_type' => null,
            ));
            $row = $this->model->findById($context, $id);
            if (!$row) {
                throw new \InvalidArgumentException('Handoff not found after repair reset.');
            }
        }

        $opp = $this->oppModel->findById($context, (int) $row['opportunity_id']);
        if (!$opp) {
            throw new \InvalidArgumentException('Linked opportunity not found.');
        }
        if ((string) ($opp['status'] ?? '') === 'Lost') {
            throw new \InvalidArgumentException('Cannot accept a handoff for a Lost opportunity.');
        }

        $db = $this->model->db();
        $db->transStart();
        try {
            $sales = new SalesOpportunityService();
            // Inherit CRM opportunity / handoff ownership — not the operator's All Branches session.
            $dealCtx = $context;
            $parentBranch = trim((string) ($row['factor_branch_id'] ?? $opp['factor_branch_id'] ?? ''));
            $parentBrand = trim((string) ($row['factor_brand_id'] ?? $opp['factor_brand_id'] ?? ''));
            if ($parentBranch !== '') {
                $dealCtx['factor_branch_id'] = $parentBranch;
                $dealCtx['branch_scope'] = 'branch';
            }
            if ($parentBrand !== '') {
                $dealCtx['factor_brand_id'] = $parentBrand;
            }
            $deal = $sales->create($dealCtx, array(
                'name' => (string) ($opp['name'] ?? 'CRM Opportunity'),
                'company' => (string) ($opp['account_name'] ?? 'Account'),
                'contact' => (string) ($opp['contact_name'] ?? ''),
                'contact_id' => (int) ($row['contact_id'] ?? $opp['contact_id'] ?? 0),
                'product' => (string) ($opp['product'] ?? ''),
                'amount' => (float) ($row['final_value'] ?? $opp['won_value'] ?? $opp['expected_value'] ?? 0),
                'prob' => 80,
                'account_id' => (int) ($row['account_id'] ?? $opp['account_id'] ?? 0),
                'lead_id' => (int) ($row['lead_id'] ?? $opp['lead_id'] ?? 0),
                'source' => 'CRM Sales Handoff',
                'territory' => (string) ($opp['territory'] ?? ''),
                'stage' => 'New Opportunity',
                'owner_user_id' => (int) ($payload['sales_owner_user_id'] ?? $row['sales_owner_user_id'] ?? $this->model->userId($context)),
                'close' => $opp['expected_close'] ?? null,
                'origin' => 'crm',
                'crm_handoff_id' => $id,
                'crm_opportunity_id' => (int) ($row['opportunity_id'] ?? $opp['id'] ?? 0),
                'crm_owner_user_id' => (int) ($row['crm_owner_user_id'] ?? $opp['owner_user_id'] ?? 0),
            ));

            $dealId = (int) ($deal['numeric_id'] ?? 0);
            $dealRef = trim((string) ($deal['id'] ?? ''));
            if ($dealId <= 0 || $dealRef === '' || $dealRef === '0') {
                throw new \RuntimeException('Sales deal creation did not return a valid record reference.');
            }

            $this->model->updateRow($context, $id, array(
                'status' => 'Accepted',
                'sales_record_id' => $dealId,
                'sales_record_type' => 'deal',
                'sales_record_ref' => $dealRef,
                'sales_owner_user_id' => (int) ($payload['sales_owner_user_id'] ?? $this->model->userId($context)),
                'sales_owner_name' => (string) ($payload['sales_owner_name'] ?? ($context['display_name'] ?? '')),
                'accepted_at' => date('Y-m-d H:i:s'),
            ));

            $this->timeline->add($context, 'handoff', $id, 'accepted', 'Accepted · Sales deal ' . $dealRef, array(
                'sales_record_id' => $dealId,
                'sales_record_ref' => $dealRef,
            ));
            $this->timeline->add($context, 'opportunity', (int) $row['opportunity_id'], 'handoff_accepted', 'Handoff accepted · Sales deal ' . $dealRef . ' (Open)');

            $handed = 'Handed to Sales';
            $oppStatus = (string) ($opp['status'] ?? '');
            if ($oppStatus !== 'Won' && $oppStatus !== 'Lost' && strcasecmp((string) ($opp['stage'] ?? ''), $handed) !== 0) {
                $this->oppModel->updateRow($context, (int) $row['opportunity_id'], array(
                    'stage' => $handed,
                    'status' => 'Open',
                    'updated_by' => $this->model->userId($context),
                ));
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Handoff accept transaction failed.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        $dto = $this->get($context, $id);
        if (!$this->hasValidSalesLink(array(
            'sales_record_id' => $dto['sales_record_id'] ?? 0,
            'sales_record_ref' => $dto['sales_record_ref'] ?? '',
        ))) {
            throw new \RuntimeException('Handoff accept did not persist a Sales record reference.');
        }
        $dto['sales_deal'] = $deal;
        $dto['already_accepted'] = false;
        $dto['success'] = true;
        return $dto;
    }

    public function reject(array $context, int $id, array $payload = array()): array
    {
        (new SalesAccessService())->assertModule($context, 'sales');
        $row = $this->model->findById($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Handoff not found.');
        }
        if ($this->hasValidSalesLink($row)) {
            throw new \InvalidArgumentException('Already linked to a Sales record.');
        }
        $reason = trim((string) ($payload['reject_reason'] ?? $payload['reason'] ?? ''));
        if ($reason === '') {
            throw new \InvalidArgumentException('Reject reason is required.');
        }
        $this->model->updateRow($context, $id, array(
            'status' => 'Rejected',
            'reject_reason' => $reason,
            'rejected_at' => date('Y-m-d H:i:s'),
        ));
        $this->timeline->add($context, 'handoff', $id, 'rejected', 'Handoff rejected · ' . $reason);
        return $this->get($context, $id);
    }

    /**
     * Repair Accepted handoffs missing Sales refs (seeded/E2E corruption).
     * Uses reconnect or domain accept — never fabricates deal IDs.
     *
     * @return array{repaired:int,items:array}
     */
    public function repairIncompleteAccepted(array $context): array
    {
        if (!$this->model->tableExists('crm_sales_handoffs')) {
            return array('repaired' => 0, 'items' => array());
        }
        $builder = $this->model->db()->table('crm_sales_handoffs');
        $this->model->applyTenant($builder, $context);
        $builder->whereIn('status', array('Accepted', 'Completed', 'Processing'));
        $builder->groupStart()
            ->where('sales_record_id IS NULL', null, false)
            ->orWhere('sales_record_id', 0)
            ->orWhere('sales_record_ref IS NULL', null, false)
            ->orWhere('sales_record_ref', '')
            ->groupEnd();
        $rows = $builder->get()->getResultArray();
        $items = array();
        foreach ($rows as $row) {
            $items[] = $this->accept($context, (int) $row['id'], array());
        }
        return array('repaired' => count($items), 'items' => $items);
    }

    public function toDto(array $row): array
    {
        $dealId = (int) ($row['sales_record_id'] ?? 0);
        $dealRef = trim((string) ($row['sales_record_ref'] ?? ''));
        $valid = $dealId > 0 && $dealRef !== '' && $dealRef !== '0';
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'handoff_no' => (string) ($row['handoff_no'] ?? ''),
            'opportunity_id' => (int) ($row['opportunity_id'] ?? 0),
            'account_id' => (int) ($row['account_id'] ?? 0),
            'contact_id' => (int) ($row['contact_id'] ?? 0),
            'lead_id' => (int) ($row['lead_id'] ?? 0),
            'final_value' => (float) ($row['final_value'] ?? 0),
            'quantity' => (float) ($row['quantity'] ?? 1),
            'status' => (string) ($row['status'] ?? 'Pending'),
            'sales_record_id' => $valid ? $dealId : null,
            'sales_record_type' => $valid ? (string) ($row['sales_record_type'] ?? 'deal') : null,
            'sales_record_ref' => $valid ? $dealRef : null,
            'billing_contact' => (string) ($row['billing_contact'] ?? ''),
            'po_reference' => (string) ($row['po_reference'] ?? ''),
            'commercial_notes' => (string) ($row['commercial_notes'] ?? ''),
            'reject_reason' => (string) ($row['reject_reason'] ?? ''),
            'accepted_at' => (string) ($row['accepted_at'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'open_in_sales' => $valid ? $this->openInSalesHref($dealRef) : null,
        );
    }

    protected function hasValidSalesLink(array $row): bool
    {
        $dealId = (int) ($row['sales_record_id'] ?? 0);
        $dealRef = trim((string) ($row['sales_record_ref'] ?? ''));
        return $dealId > 0 && $dealRef !== '' && $dealRef !== '0';
    }

    protected function openInSalesHref(string $dealRef): string
    {
        return '#sales/opportunities/' . rawurlencode($dealRef);
    }

    /**
     * If a matching Sales deal already exists for this handoff's lead/opportunity, link it.
     */
    protected function tryReconnectExistingDeal(array $context, array $row): ?array
    {
        if (!$this->model->tableExists('sales_deals')) {
            return null;
        }
        $leadId = (int) ($row['lead_id'] ?? 0);
        $accountId = (int) ($row['account_id'] ?? 0);
        $oppId = (int) ($row['opportunity_id'] ?? 0);
        $opp = $oppId > 0 ? $this->oppModel->findById($context, $oppId) : null;
        $oppName = $opp ? trim((string) ($opp['name'] ?? '')) : '';

        $builder = $this->model->db()->table('sales_deals');
        $this->model->applyTenant($builder, $context);
        $builder->groupStart();
        $hasClause = false;
        if ($leadId > 0) {
            $builder->where('lead_id', $leadId);
            $hasClause = true;
        }
        if ($oppName !== '') {
            if ($hasClause) {
                $builder->orWhere('name', $oppName);
            } else {
                $builder->where('name', $oppName);
                $hasClause = true;
            }
        }
        if ($accountId > 0 && $this->model->db()->fieldExists('source', 'sales_deals')) {
            if ($hasClause) {
                $builder->orGroupStart()
                    ->where('account_id', $accountId)
                    ->like('source', 'CRM')
                    ->groupEnd();
            } else {
                $builder->where('account_id', $accountId)->like('source', 'CRM');
                $hasClause = true;
            }
        }
        $builder->groupEnd();
        if (!$hasClause) {
            return null;
        }
        $builder->orderBy('id', 'DESC')->limit(1);
        $deal = $builder->get()->getRowArray();
        if (!$deal) {
            return null;
        }

        $dealId = (int) ($deal['id'] ?? 0);
        $dealRef = trim((string) ($deal['deal_no'] ?? ''));
        if ($dealId <= 0 || $dealRef === '') {
            return null;
        }

        $this->model->updateRow($context, (int) $row['id'], array(
            'status' => 'Accepted',
            'sales_record_id' => $dealId,
            'sales_record_type' => 'deal',
            'sales_record_ref' => $dealRef,
            'accepted_at' => $row['accepted_at'] ?: date('Y-m-d H:i:s'),
        ));
        $this->timeline->add($context, 'handoff', (int) $row['id'], 'repaired', 'Reconnected Sales deal ' . $dealRef);
        return $this->model->findById($context, (int) $row['id']);
    }

    protected function dateOrNull($value): ?string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        $ts = strtotime($v);
        return $ts ? date('Y-m-d', $ts) : null;
    }
}
