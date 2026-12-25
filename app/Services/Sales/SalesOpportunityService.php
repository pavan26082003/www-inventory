<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesOpportunityService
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
        try {
            (new \App\Database\SalesCrmSchemaInstaller())->ensureSalesRefinementSchema();
        } catch (\Throwable $e) {
        }
    }

    public function list(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'opportunities.view');
        if (!$this->model->tableExists('sales_deals')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_deals');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        if (!empty($filters['stage'])) {
            $builder->groupStart()
                ->where('status', $filters['stage'])
                ->orWhere('next_action', $filters['stage'])
                ->groupEnd();
        }
        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $page['items'] = array_map(array($this, 'toDto'), $page['items']);
        $page['pipeline_stages'] = $this->orderedDealStages($context);
        return $page;
    }

    public function create(array $context, array $payload): array
    {
        $this->access->assertModule($context, 'sales');
        $this->access->assertCan($context, 'opportunities.create');
        $name = trim((string) ($payload['name'] ?? ''));
        $company = trim((string) ($payload['company'] ?? $payload['customer'] ?? ''));
        if ($name === '' || $company === '') {
            throw new \InvalidArgumentException('Opportunity name and buyer are required.');
        }
        $typeName = trim((string) ($payload['type'] ?? $payload['sales_type'] ?? ''));
        $settings = new SalesSettingsService();
        $profile = $settings->resolveProfile($context, $typeName);
        $oppCfg = (array) ($profile['opportunity'] ?? array());
        $dealNo = $settings->documentNumber($context, 'DEAL', 'opportunity', 'OPP', $profile['salesType'] ?? $typeName);
        $amount = $this->money($payload['amount'] ?? 0);
        $prob = (int) ($payload['prob'] ?? $payload['probability'] ?? ($oppCfg['defaultProb'] ?? 20));
        $product = trim((string) ($payload['product'] ?? ''));
        if (!empty($oppCfg['requireProduct']) && $product === '') {
            throw new \InvalidArgumentException('Product is required for this sales type.');
        }
        if (!empty($oppCfg['requireCloseDate']) && trim((string) ($payload['close'] ?? $payload['expected_close_date'] ?? '')) === '') {
            throw new \InvalidArgumentException('Expected close date is required for this sales type.');
        }
        if (!empty($oppCfg['requireSource']) && trim((string) ($payload['source'] ?? '')) === '') {
            throw new \InvalidArgumentException('Source is required for this sales type.');
        }
        $stage = trim((string) ($payload['stage'] ?? ''));
        if ($stage === '') {
            $stage = $settings->firstOpenStage($profile);
        }
        $accountId = (int) ($payload['account_id'] ?? 0);
        if ($accountId <= 0) {
            $ref = trim((string) ($payload['customerId'] ?? ($payload['customer_id'] ?? '')));
            if ($ref !== '') {
                if (is_numeric($ref) && strpos($ref, '-') === false) {
                    $accountId = (int) $ref;
                } else {
                    $found = (new SalesCustomerService())->findByRef($context, $ref);
                    $accountId = $found ? (int) $found['id'] : 0;
                }
            }
        }
        $row = array(
            'deal_no' => $dealNo,
            'name' => $name,
            'lead_id' => (int) ($payload['lead_id'] ?? 0) ?: null,
            'account_id' => $accountId ?: null,
            'sales_type_id' => (int) ($payload['sales_type_id'] ?? $profile['sales_type_id'] ?? 1) ?: 1,
            'probability' => $prob,
            'amount' => $amount,
            'expected_revenue' => $this->money(((float) $amount) * $prob / 100),
            'owner_user_id' => (int) ($payload['owner_user_id'] ?? $this->model->userId($context)),
            'territory' => (string) ($payload['territory'] ?? ''),
            'source' => (string) ($payload['source'] ?? 'Manual'),
            'next_action' => $stage,
            'expected_close_date' => $this->dateOrNull($payload['close'] ?? $payload['expected_close_date'] ?? null),
            'status' => 'Open',
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
        try {
            (new SalesFactorTenantScopeService($this->model->db()))->ensure();
        } catch (\Throwable $e) {
        }
        $stampOpts = array('payload' => $payload);
        $own = new SalesFactorOwnershipService();
        // Explicit parent ids must authorize before insert — never swallow ownership failures.
        $leadIdForScope = (int) ($payload['lead_id'] ?? 0);
        if ($leadIdForScope > 0 && $this->model->tableExists('sales_leads')) {
            $stampOpts['parent'] = $own->loadAuthorizedParent($this->model, $context, 'sales_leads', $leadIdForScope);
        }
        $accountIdForScope = (int) ($accountId ?: 0);
        if (empty($stampOpts['parent']) && $accountIdForScope > 0 && $this->model->tableExists('sales_accounts')) {
            $stampOpts['parent'] = $own->loadAuthorizedParent($this->model, $context, 'sales_accounts', $accountIdForScope);
        }
        $handoffId = (int) ($payload['crm_handoff_id'] ?? 0);
        if (empty($stampOpts['parent']) && $handoffId > 0 && $this->model->tableExists('crm_sales_handoffs')) {
            $stampOpts['parent'] = $own->loadAuthorizedParent($this->model, $context, 'crm_sales_handoffs', $handoffId);
        }
        // Resolve ownership before any write so cross-branch parents cannot leave orphans.
        $row = $this->model->stampFactorScope($row, $context, 'sales_deals', $stampOpts);
        if ($this->model->db()->fieldExists('campaign', 'sales_deals')) {
            $row['campaign'] = $company;
        }
        if ($this->model->db()->fieldExists('primary_contact_id', 'sales_deals') && !empty($payload['contact_id'])) {
            $row['primary_contact_id'] = (int) $payload['contact_id'];
        }
        if ($this->model->db()->fieldExists('product_name', 'sales_deals') && !empty($payload['product'])) {
            $row['product_name'] = (string) $payload['product'];
        }
        if ($this->model->db()->fieldExists('account_name', 'sales_deals')) {
            $row['account_name'] = $company;
        }
        // CRM origin / handoff linkage (Sales refinement)
        if ($this->model->db()->fieldExists('origin', 'sales_deals')) {
            $origin = strtolower(trim((string) ($payload['origin'] ?? 'sales')));
            $row['origin'] = in_array($origin, array('crm', 'sales', 'import', 'repeat'), true) ? $origin : 'sales';
            if (!empty($payload['crm_handoff_id']) || stripos((string) ($payload['source'] ?? ''), 'CRM') !== false) {
                $row['origin'] = 'crm';
            }
        }
        if ($this->model->db()->fieldExists('crm_handoff_id', 'sales_deals') && !empty($payload['crm_handoff_id'])) {
            $row['crm_handoff_id'] = (int) $payload['crm_handoff_id'];
        }
        if ($this->model->db()->fieldExists('crm_opportunity_id', 'sales_deals') && !empty($payload['crm_opportunity_id'])) {
            $row['crm_opportunity_id'] = (int) $payload['crm_opportunity_id'];
        }
        if ($this->model->db()->fieldExists('crm_owner_user_id', 'sales_deals') && !empty($payload['crm_owner_user_id'])) {
            $row['crm_owner_user_id'] = (int) $payload['crm_owner_user_id'];
        }
        if (!empty($row['crm_handoff_id']) && $this->model->db()->fieldExists('crm_handoff_id', 'sales_deals')) {
            $dup = $this->model->db()->table('sales_deals')->where('crm_handoff_id', (int) $row['crm_handoff_id']);
            $this->model->applyTenant($dup, $context);
            $existingDeal = $dup->get()->getRowArray();
            if ($existingDeal) {
                return $this->get($context, (int) $existingDeal['id']);
            }
        }

        $db = $this->model->db();
        $db->transStart();
        try {
            $db->table('sales_deals')->insert($row);
            $id = (int) $db->insertID();
            if ($id <= 0) {
                throw new \RuntimeException('Unable to create opportunity.');
            }
            $this->audit->log($context, 'opportunity', $id, 'create', null, $row);
            // Read back with ownership-aligned context so All Branches inheritance is visible.
            $readCtx = $own->isAllBranchesLaunch($context)
                ? $context
                : array_merge($context, array(
                    'factor_branch_id' => (string) ($row['factor_branch_id'] ?? $context['factor_branch_id'] ?? ''),
                    'branch_scope' => 'branch',
                ));
            unset($readCtx['skip_branch_scope']);
            $dto = $this->get($readCtx, $id);
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Unable to create opportunity.');
            }
        } catch (\Throwable $e) {
            if ($db->transStatus() !== false) {
                $db->transRollback();
            }
            throw $e;
        }
        if (!empty($payload['product'])) {
            $dto['product'] = (string) $payload['product'];
        }
        if (!empty($payload['contact'])) {
            $dto['contact'] = (string) $payload['contact'];
        }
        return $dto;
    }

    public function get(array $context, int $id): array
    {
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Opportunity not found.');
        }
        return $this->toDto($row);
    }

    public function changeStage(array $context, int $id, string $stage, array $opts = array()): array
    {
        $this->access->assertCan($context, 'opportunities.edit');
        $stage = trim($stage);
        if ($stage === 'Won' || strcasecmp($stage, 'Closed Won') === 0) {
            throw new \InvalidArgumentException('Use the win action to mark Won.');
        }
        if ($stage === 'Lost' || strcasecmp($stage, 'Closed Lost') === 0) {
            throw new \InvalidArgumentException('Use the lose action to mark Lost.');
        }
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Opportunity not found.');
        }
        $from = $this->stageNameFromRow($row);
        $this->assertAllowedDealTransition($context, $row, $from, $stage, $opts);
        $update = array(
            'next_action' => $stage,
            'updated_by' => $this->model->userId($context),
        );
        if ($this->model->db()->fieldExists('stage_entered_at', 'sales_deals')) {
            $update['stage_entered_at'] = date('Y-m-d H:i:s');
        }
        if ($this->model->db()->fieldExists('updated_at', 'sales_deals')) {
            $update['updated_at'] = date('Y-m-d H:i:s');
        }
        $toStage = $this->findPipelineStage($context, $row, $stage);
        if ($toStage && $this->model->db()->fieldExists('stage_id', 'sales_deals')) {
            $update['stage_id'] = (int) $toStage['id'];
        }
        if ($toStage && !empty($toStage['pipeline_id']) && $this->model->db()->fieldExists('pipeline_id', 'sales_deals')) {
            $update['pipeline_id'] = (int) $toStage['pipeline_id'];
        }
        $this->model->db()->table('sales_deals')->where('id', $id)->update($update);
        $this->recordDealStageHistory($context, $row, $from, $stage, $toStage);
        $this->audit->log($context, 'opportunity', $id, 'update', array('stage' => $from), array('stage' => $stage));
        return $this->get($context, $id);
    }

    public function saveRequirement(array $context, int $id, array $payload): array
    {
        $this->access->assertCan($context, 'opportunities.edit');
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Opportunity not found.');
        }
        $text = trim((string) ($payload['requirement'] ?? $payload['requirement_text'] ?? $payload['req'] ?? $payload['notes'] ?? ''));
        if ($text === '') {
            throw new \InvalidArgumentException('Requirement details are required.');
        }
        $qty = $payload['qty'] ?? $payload['requirement_qty'] ?? $payload['quantity'] ?? null;
        $budget = $payload['budget'] ?? $payload['amount'] ?? null;
        $update = array(
            'updated_by' => $this->model->userId($context),
        );
        if ($this->model->db()->fieldExists('requirement_text', 'sales_deals')) {
            $update['requirement_text'] = $text;
        }
        if ($qty !== null && $qty !== '' && $this->model->db()->fieldExists('requirement_qty', 'sales_deals')) {
            $update['requirement_qty'] = (float) $qty;
        }
        if ($budget !== null && $budget !== '' && $this->model->db()->fieldExists('amount', 'sales_deals')) {
            $update['amount'] = $this->money($budget);
        }
        if ($this->model->db()->fieldExists('updated_at', 'sales_deals')) {
            $update['updated_at'] = date('Y-m-d H:i:s');
        }
        $this->model->db()->table('sales_deals')->where('id', $id)->update($update);
        $this->audit->log($context, 'opportunity', $id, 'update', array('requirement' => (string) ($row['requirement_text'] ?? '')), array('requirement' => $text));
        try {
            if ($this->model->tableExists('sales_activities')) {
                $act = array(
                    'company_id' => $row['company_id'] ?? 1,
                    'brand_id' => $row['brand_id'] ?? 1,
                    'type' => 'note',
                    'subject' => 'Requirement confirmation',
                    'related_entity_type' => 'deal',
                    'related_entity_id' => $id,
                    'notes' => $text,
                    'status' => 'completed',
                    'created_by' => $this->model->userId($context),
                    'created_at' => date('Y-m-d H:i:s'),
                );
                $cols = array();
                foreach ($act as $col => $val) {
                    if ($this->model->db()->fieldExists($col, 'sales_activities')) {
                        $cols[$col] = $val;
                    }
                }
                if (isset($cols['related_entity_id']) || isset($cols['notes'])) {
                    $this->model->db()->table('sales_activities')->insert($cols);
                }
            }
        } catch (\Throwable $e) {
        }
        $fresh = $this->find($context, $id) ?: array_merge($row, $update);
        $from = $this->stageNameFromRow($fresh);
        if (!$this->stageRequiresRequirement($from, $context, $fresh)) {
            return $this->get($context, $id);
        }
        $next = $this->nextAllowedDealStage($context, $fresh, $from);
        if ($next === '') {
            return $this->get($context, $id);
        }
        try {
            return $this->changeStage($context, $id, $next, array('after_requirement' => true));
        } catch (\InvalidArgumentException $e) {
            return $this->get($context, $id);
        }
    }

    public function win(array $context, int $id, array $payload): array
    {
        $this->access->assertCan($context, 'opportunities.edit');
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Opportunity not found.');
        }
        if (strcasecmp((string) ($row['status'] ?? ''), 'Won') === 0) {
            try {
                (new \App\Services\Crm\CrmOpportunityService())->applySalesResult($context, $row, 'won', array(
                    'won_value' => $this->money($payload['final_value'] ?? $payload['offer'] ?? $row['won_amount'] ?? $row['amount']),
                    'final_value' => $this->money($payload['final_value'] ?? $payload['offer'] ?? $row['won_amount'] ?? $row['amount']),
                ));
            } catch (\Throwable $e) {
                log_message('error', 'CRM opportunity sync on Sales win (idempotent) failed: ' . $e->getMessage());
            }
            return $this->get($context, $id);
        }
        $value = $this->money($payload['final_value'] ?? $payload['offer'] ?? $row['amount']);
        $customers = new SalesCustomerService();
        $rawCust = $payload['customer_id'] ?? $payload['customerId'] ?? $payload['account_id'] ?? '';
        $customerId = 0;
        if ($rawCust !== '' && $rawCust !== 'new') {
            if (is_numeric($rawCust) && strpos((string) $rawCust, '-') === false) {
                $customerId = (int) $rawCust;
            } else {
                $found = $customers->findByRef($context, $rawCust);
                $customerId = $found ? (int) $found['id'] : 0;
            }
        }
        if ($customerId <= 0) {
            $customerId = (int) ($row['account_id'] ?? 0);
        }
        if ($customerId > 0) {
            $cust = $customers->get($context, $customerId);
        } else {
            $cust = $customers->create($context, array(
                'name' => (string) ($payload['customer_name'] ?? $row['name']),
                'phone' => (string) ($payload['phone'] ?? ''),
                'email' => (string) ($payload['email'] ?? ''),
                'source_deal_id' => $id,
            ));
            $customerId = (int) $cust['numeric_id'];
        }
        $this->model->db()->table('sales_deals')->where('id', $id)->update(array(
            'status' => 'Won',
            'next_action' => 'Won',
            'probability' => 100,
            'won_amount' => $value,
            'won_at' => date('Y-m-d H:i:s'),
            'won_by' => $this->model->userId($context),
            'account_id' => $customerId,
            'updated_by' => $this->model->userId($context),
        ));
        $this->audit->log($context, 'opportunity', $id, 'update', $row, array('status' => 'Won', 'account_id' => $customerId));
        try {
            (new \App\Services\Crm\CrmOpportunityService())->applySalesResult($context, $row, 'won', array(
                'won_value' => $value,
                'final_value' => $value,
            ));
        } catch (\Throwable $e) {
            log_message('error', 'CRM opportunity sync on Sales win failed: ' . $e->getMessage());
        }
        $dto = $this->get($context, $id);
        $dto['customer'] = $cust;
        return $dto;
    }

    public function lose(array $context, int $id, array $payload): array
    {
        $this->access->assertCan($context, 'opportunities.edit');
        $reason = trim((string) ($payload['lost_reason'] ?? $payload['reason'] ?? ''));
        if ($reason === '') {
            throw new \InvalidArgumentException('Loss reason is required.');
        }
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Opportunity not found.');
        }
        if (strcasecmp((string) ($row['status'] ?? ''), 'Lost') === 0) {
            try {
                (new \App\Services\Crm\CrmOpportunityService())->applySalesResult($context, $row, 'lost', array(
                    'lost_reason' => $reason,
                    'reason' => $reason,
                ));
            } catch (\Throwable $e) {
            }
            return $this->get($context, $id);
        }
        $this->model->db()->table('sales_deals')->where('id', $id)->update(array(
            'status' => 'Lost',
            'next_action' => 'Lost',
            'probability' => 0,
            'lost_notes' => $reason,
            'competitor' => (string) ($payload['competitor'] ?? ''),
            'lost_at' => date('Y-m-d H:i:s'),
            'lost_by' => $this->model->userId($context),
            'account_id' => null,
            'updated_by' => $this->model->userId($context),
        ));
        $this->audit->log($context, 'opportunity', $id, 'update', $row, array('status' => 'Lost', 'reason' => $reason));
        try {
            (new \App\Services\Crm\CrmOpportunityService())->applySalesResult($context, $row, 'lost', array(
                'lost_reason' => $reason,
                'reason' => $reason,
                'competitor' => (string) ($payload['competitor'] ?? ''),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'CRM opportunity sync on Sales lose failed: ' . $e->getMessage());
        }
        return $this->get($context, $id);
    }

    public function find(array $context, int $id): ?array
    {
        if ($id <= 0 || !$this->model->tableExists('sales_deals')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_deals')->where('id', $id);
        $this->model->applyTenant($builder, $context);
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    public function findByRef(array $context, $id): ?array
    {
        if (!$this->model->tableExists('sales_deals')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_deals');
        $this->model->applyTenant($builder, $context);
        if (is_numeric($id) && strpos((string) $id, '-') === false) {
            $builder->where('id', (int) $id);
        } else {
            $builder->groupStart()->where('deal_no', (string) $id)->orWhere('id', (int) $id)->groupEnd();
        }
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    public function toDto(array $row): array
    {
        $stage = (string) ($row['next_action'] ?? '');
        if (($row['status'] ?? '') === 'Won') {
            $stage = 'Won';
        }
        if (($row['status'] ?? '') === 'Lost') {
            $stage = 'Lost';
        }
        if ($stage === '' || $stage === 'Open') {
            $stage = 'New Opportunity';
        }
        $buyer = $this->buyerFromRow($row);
        $origin = (string) ($row['origin'] ?? 'sales');
        if ($origin === '' && !empty($row['crm_handoff_id'])) {
            $origin = 'crm';
        }
        if ($origin === '' && stripos((string) ($row['source'] ?? ''), 'CRM') !== false) {
            $origin = 'crm';
        }
        return array(
            'numeric_id' => (int) $row['id'],
            'id' => (string) $row['deal_no'],
            'name' => (string) $row['name'],
            'company' => $buyer['name'],
            'customer' => $buyer['name'],
            'customerId' => $buyer['id'],
            'account_id' => (int) ($row['account_id'] ?? 0) ?: null,
            'prospect' => empty($row['account_id']),
            'amount' => (float) $row['amount'],
            'offer' => (float) ($row['won_amount'] ?? $row['amount']),
            'prob' => (int) $row['probability'],
            'stage' => $stage,
            'close' => (string) ($row['expected_close_date'] ?? ''),
            'owner' => $this->model->personLabel($row['owner_user_id'] ?? 0),
            'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
            'source' => (string) ($row['source'] ?? ''),
            'origin' => $origin !== '' ? $origin : 'sales',
            'crm_handoff_id' => (int) ($row['crm_handoff_id'] ?? 0) ?: null,
            'crm_opportunity_id' => (int) ($row['crm_opportunity_id'] ?? 0) ?: null,
            'crm_owner_user_id' => (int) ($row['crm_owner_user_id'] ?? 0) ?: null,
            'product' => (string) ($row['product_name'] ?? ''),
            'type' => $this->typeNameFromRow($row),
            'email' => (string) ($buyer['email'] ?? ''),
            'inquiryId' => $row['lead_id'] ? (string) $row['lead_id'] : null,
            'competitor' => (string) ($row['competitor'] ?? ''),
            'next' => (string) ($row['next_action'] ?? ''),
            'req' => (string) ($row['requirement_text'] ?? ''),
            'requirement_text' => (string) ($row['requirement_text'] ?? ''),
            'qty' => isset($row['requirement_qty']) && $row['requirement_qty'] !== null && $row['requirement_qty'] !== ''
                ? (float) $row['requirement_qty'] : null,
            'overdue' => false,
            'territory' => (string) ($row['territory'] ?? ''),
            'status' => (string) ($row['status'] ?? 'Open'),
        );
    }

    protected function typeNameFromRow(array $row): string
    {
        $id = (int) ($row['sales_type_id'] ?? 0);
        if ($id <= 0 || !$this->model->tableExists('sales_types')) {
            return 'B2B Sales';
        }
        static $cache = array();
        if (!isset($cache[$id])) {
            $t = $this->model->db()->table('sales_types')->where('id', $id)->get()->getRowArray();
            $cache[$id] = $t && !empty($t['name']) ? (string) $t['name'] : 'B2B Sales';
        }
        return $cache[$id];
    }

    protected function stageNameFromRow(array $row): string
    {
        $stage = (string) ($row['next_action'] ?? '');
        if (($row['status'] ?? '') === 'Won') {
            $stage = 'Won';
        }
        if (($row['status'] ?? '') === 'Lost') {
            $stage = 'Lost';
        }
        if ($stage === '' || strcasecmp($stage, 'Open') === 0) {
            $stage = 'New Opportunity';
        }
        return $stage;
    }

    public function orderedDealStages(array $context, array $dealRow = array()): array
    {
        $names = array();
        foreach ($this->pipelineStageRows($context, $dealRow) as $st) {
            $name = trim((string) ($st['name'] ?? ''));
            if ($name !== '') {
                $names[] = $name;
            }
        }
        return $names;
    }

    protected function resolveDealPipeline(array $context, array $row = array()): ?array
    {
        if (!$this->model->tableExists('sales_pipelines')) {
            return null;
        }
        $db = $this->model->db();
        if (!empty($row['pipeline_id'])) {
            $b = $db->table('sales_pipelines')->where('id', (int) $row['pipeline_id']);
            $this->model->applyTenant($b, $context);
            $pipe = $b->get()->getRowArray();
            if ($pipe) {
                return $pipe;
            }
        }
        if (!empty($row['sales_type_id'])) {
            $b = $db->table('sales_pipelines')->where('sales_type_id', (int) $row['sales_type_id'])->where('is_active', 1);
            $this->model->applyTenant($b, $context);
            $pipe = $b->orderBy('is_default', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
            if ($pipe) {
                return $pipe;
            }
        }
        $b = $db->table('sales_pipelines')->where('is_active', 1);
        $this->model->applyTenant($b, $context);
        return $b->orderBy('is_default', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray() ?: null;
    }

    protected function pipelineStageRows(array $context, array $dealRow = array()): array
    {
        if (!$this->model->tableExists('sales_pipeline_stages')) {
            return array();
        }
        $pipe = $this->resolveDealPipeline($context, $dealRow);
        if (!$pipe) {
            return array();
        }
        return $this->model->db()->table('sales_pipeline_stages')
            ->where('pipeline_id', (int) $pipe['id'])
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();
    }

    protected function findPipelineStage(array $context, array $dealRow, string $name): ?array
    {
        $want = strtolower(trim($name));
        if ($want === '') {
            return null;
        }
        foreach ($this->pipelineStageRows($context, $dealRow) as $st) {
            if (strtolower(trim((string) ($st['name'] ?? ''))) === $want) {
                return $st;
            }
            if (strtolower(trim((string) ($st['code'] ?? ''))) === $want) {
                return $st;
            }
        }
        return null;
    }

    protected function pipelineTransitions(int $pipelineId): array
    {
        if ($pipelineId <= 0 || !$this->model->tableExists('sales_pipeline_transitions')) {
            return array();
        }
        return $this->model->db()->table('sales_pipeline_transitions')
            ->where('pipeline_id', $pipelineId)
            ->get()->getResultArray();
    }

    protected function isWonOrLostStage(array $stage): bool
    {
        $cat = strtolower((string) ($stage['category'] ?? ''));
        $name = (string) ($stage['name'] ?? '');
        if ($cat === 'won' || $cat === 'lost') {
            return true;
        }
        return (bool) preg_match('/^(won|lost)$/i', $name) || stripos($name, 'closed won') !== false || stripos($name, 'closed lost') !== false;
    }

    protected function configuredTransitionExists(array $fromStage, array $toStage, array $transitions): bool
    {
        $fromId = (int) ($fromStage['id'] ?? 0);
        $toId = (int) ($toStage['id'] ?? 0);
        if ($fromId <= 0 || $toId <= 0) {
            return false;
        }
        $fromOrder = (int) ($fromStage['sort_order'] ?? 0);
        $toOrder = (int) ($toStage['sort_order'] ?? 0);
        foreach ($transitions as $tr) {
            if ((int) ($tr['from_stage_id'] ?? 0) !== $fromId || (int) ($tr['to_stage_id'] ?? 0) !== $toId) {
                continue;
            }
            if ($toOrder < $fromOrder && empty($tr['allow_backward'])) {
                continue;
            }
            return true;
        }
        return false;
    }

    protected function stageRequiresRequirement(string $stage, array $context = array(), array $dealRow = array()): bool
    {
        $from = $this->findPipelineStage($context, $dealRow, $stage);
        if ($from && !empty($from['required_fields_json'])) {
            $req = json_decode((string) $from['required_fields_json'], true);
            if (is_array($req)) {
                foreach ($req as $field) {
                    $key = is_array($field) ? (string) ($field['key'] ?? $field['field'] ?? '') : (string) $field;
                    if (preg_match('/req|requirement|need.?assess/i', $key)) {
                        return true;
                    }
                }
            }
        }
        return (bool) preg_match('/requirement|need assessment/i', $stage);
    }

    protected function dealHasRequirement(array $row): bool
    {
        return trim((string) ($row['requirement_text'] ?? '')) !== '';
    }

    protected function nextAllowedDealStage(array $context, array $row, string $from): string
    {
        $fromStage = $this->findPipelineStage($context, $row, $from);
        $stages = $this->pipelineStageRows($context, $row);
        if (!$fromStage || !$stages) {
            return '';
        }
        $transitions = $this->pipelineTransitions((int) ($fromStage['pipeline_id'] ?? 0));
        $candidates = array();
        if ($transitions) {
            foreach ($stages as $st) {
                if ($this->isWonOrLostStage($st)) {
                    continue;
                }
                if ($this->configuredTransitionExists($fromStage, $st, $transitions)) {
                    $candidates[] = $st;
                }
            }
        } else {
            $fromOrder = (int) ($fromStage['sort_order'] ?? 0);
            foreach ($stages as $st) {
                if ($this->isWonOrLostStage($st)) {
                    continue;
                }
                if ((int) ($st['sort_order'] ?? 0) > $fromOrder) {
                    $candidates[] = $st;
                    break;
                }
            }
        }
        if (!$candidates) {
            return '';
        }
        usort($candidates, function ($a, $b) {
            return ((int) ($a['sort_order'] ?? 0)) - ((int) ($b['sort_order'] ?? 0));
        });
        return trim((string) ($candidates[0]['name'] ?? ''));
    }

    protected function assertAllowedDealTransition(array $context, array $row, string $from, string $to, array $opts = array()): void
    {
        if (strcasecmp($from, $to) === 0) {
            return;
        }
        $status = (string) ($row['status'] ?? 'Open');
        if (strcasecmp($status, 'Won') === 0 || strcasecmp($status, 'Lost') === 0) {
            throw new \InvalidArgumentException('Closed deals cannot change stage.');
        }
        $stages = $this->pipelineStageRows($context, $row);
        $fromStage = $this->findPipelineStage($context, $row, $from);
        $toStage = $this->findPipelineStage($context, $row, $to);
        if (!$stages) {
            $fallback = array(
                'New Opportunity', 'Requirement Confirmation', 'Need Assessment',
                'Solution / Product Selection', 'Quotation', 'Negotiation', 'Decision Pending',
            );
            $fromIdx = array_search($from, $fallback, true);
            $toIdx = array_search($to, $fallback, true);
            if ($toIdx === false) {
                throw new \InvalidArgumentException('Unknown deal stage: ' . $to);
            }
            if ($fromIdx !== false && abs($toIdx - $fromIdx) > 1) {
                throw new \InvalidArgumentException('Stage "' . $to . '" is not allowed from "' . $from . '".');
            }
            if (empty($opts['after_requirement']) && $this->stageRequiresRequirement($from) && !$this->dealHasRequirement($row) && $toIdx > (int) $fromIdx) {
                throw new \InvalidArgumentException('Save requirement confirmation before advancing this deal.');
            }
            return;
        }
        if (!$toStage) {
            throw new \InvalidArgumentException('Unknown deal stage: ' . $to);
        }
        if ($this->isWonOrLostStage($toStage)) {
            throw new \InvalidArgumentException('Use the win or lose action to close this deal.');
        }
        $transitions = $fromStage ? $this->pipelineTransitions((int) ($fromStage['pipeline_id'] ?? $toStage['pipeline_id'] ?? 0)) : array();
        if ($transitions) {
            if (!$fromStage || !$this->configuredTransitionExists($fromStage, $toStage, $transitions)) {
                throw new \InvalidArgumentException('Stage "' . $to . '" is not allowed from "' . $from . '" for this pipeline.');
            }
        } else {
            if (!$fromStage) {
                return;
            }
            $fromIdx = -1;
            $toIdx = -1;
            foreach ($stages as $i => $st) {
                if ((int) ($st['id'] ?? 0) === (int) ($fromStage['id'] ?? 0)) {
                    $fromIdx = (int) $i;
                }
                if ((int) ($st['id'] ?? 0) === (int) ($toStage['id'] ?? 0)) {
                    $toIdx = (int) $i;
                }
            }
            if ($fromIdx >= 0 && $toIdx >= 0 && abs($toIdx - $fromIdx) > 1) {
                throw new \InvalidArgumentException('Stage "' . $to . '" is not allowed from "' . $from . '" for this pipeline.');
            }
        }
        if (empty($opts['after_requirement']) && $this->stageRequiresRequirement($from, $context, $row) && !$this->dealHasRequirement($row)) {
            $fromOrder = (int) ($fromStage['sort_order'] ?? 0);
            $toOrder = (int) ($toStage['sort_order'] ?? 0);
            if ($toOrder > $fromOrder) {
                throw new \InvalidArgumentException('Save requirement confirmation before advancing this deal.');
            }
        }
    }

    protected function recordDealStageHistory(array $context, array $row, string $from, string $to, $toStage = null): void
    {
        if (!$this->model->tableExists('sales_deal_stage_history')) {
            return;
        }
        try {
            $db = $this->model->db();
            $fromStage = $this->findPipelineStage($context, $row, $from);
            $payload = array(
                'deal_id' => (int) $row['id'],
                'changed_at' => date('Y-m-d H:i:s'),
            );
            foreach (array(
                'company_id' => $row['company_id'] ?? null,
                'brand_id' => $row['brand_id'] ?? null,
                'pipeline_id' => $toStage['pipeline_id'] ?? $fromStage['pipeline_id'] ?? $row['pipeline_id'] ?? null,
                'from_stage_id' => $fromStage['id'] ?? null,
                'to_stage_id' => $toStage['id'] ?? null,
                'from_status' => $from,
                'to_status' => $to,
                'reason' => 'Stage change',
                'notes' => 'Stage ' . $from . ' → ' . $to,
                'changed_by' => $this->model->userId($context),
            ) as $col => $val) {
                if ($val === null) {
                    continue;
                }
                if ($db->fieldExists($col, 'sales_deal_stage_history')) {
                    $payload[$col] = $val;
                }
            }
            if ($db->fieldExists('to_stage_id', 'sales_deal_stage_history') && empty($payload['to_stage_id']) && !$db->fieldExists('to_status', 'sales_deal_stage_history')) {
                return;
            }
            $db->table('sales_deal_stage_history')->insert($payload);
        } catch (\Throwable $e) {
        }
    }

    protected function buyerFromRow(array $row): array
    {
        $name = (string) ($row['account_name'] ?? '');
        $no = (string) ($row['account_no'] ?? '');
        $email = '';
        if (!empty($row['account_id']) && $this->model->tableExists('sales_accounts')) {
            $acc = $this->model->db()->table('sales_accounts')->where('id', (int) $row['account_id'])->get()->getRowArray();
            if ($acc) {
                if ($name === '') {
                    $name = (string) ($acc['name'] ?? '');
                }
                if ($no === '') {
                    $no = (string) ($acc['account_no'] ?? '');
                }
                $email = (string) ($acc['email'] ?? '');
            }
        }
        if ($name === '') {
            $name = (string) ($row['campaign'] ?? $row['name'] ?? '');
        }
        return array(
            'name' => $name,
            'id' => $no !== '' ? $no : null,
            'email' => $email,
        );
    }

    protected function money($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    protected function dateOrNull($value): ?string
    {
        $value = trim((string) $value);
        return ($value === '' || $value === '—') ? null : $value;
    }
}
