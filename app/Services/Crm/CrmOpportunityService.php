<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Crm\CrmOpportunityModel;
use App\Models\Crm\CrmSalesHandoffModel;
use App\Services\Sales\SalesAccessService;

class CrmOpportunityService
{
    /** @var CrmOpportunityModel */
    protected $model;
    /** @var CrmTimelineService */
    protected $timeline;
    /** @var array */
    protected $openStages = array(
        'Qualification',
        'Discovery',
        'Demo',
        'Evaluation',
        'Proposal Requested',
        'Negotiation',
        'Decision',
        'Sales Ready',
        'Handed to Sales',
    );

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmOpportunitySchema();
        $this->model = new CrmOpportunityModel();
        $this->timeline = new CrmTimelineService();
    }

    protected function resolveOpenStages(array $context): array
    {
        try {
            $stages = (new CrmPipelineService())->openStagesFor($context);
            if ($stages) {
                return $stages;
            }
        } catch (\Throwable $e) {
        }
        return $this->openStages;
    }

    public function list(array $context, array $filters = array()): array
    {
        $rows = $this->model->listOpportunities($context, $filters);
        $salesOn = $this->salesEnabled($context);
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) ($row['id'] ?? 0);
        }
        $handoffs = $this->handoffsByOpportunityIds($context, $ids);
        $leadIds = array();
        foreach ($rows as $row) {
            $lid = (int) ($row['lead_id'] ?? 0);
            if ($lid > 0) {
                $leadIds[] = $lid;
            }
        }
        $leads = $this->leadsByIds($context, $leadIds);
        $readinessMap = array();
        try {
            $readinessMap = (new CrmPipelineService())->readinessMap($context);
        } catch (\Throwable $e) {
        }
        $dealIds = array();
        foreach ($handoffs as $h) {
            $did = (int) ($h['sales_record_id'] ?? 0);
            if ($did > 0) {
                $dealIds[] = $did;
            }
        }
        $deals = $this->dealsByIds($context, $dealIds);
        $quotes = $this->latestQuotesByDealIds($context, $dealIds);
        $items = array();
        foreach ($rows as $row) {
            $dto = $this->model->toDto($row);
            $hid = (int) ($row['id'] ?? 0);
            $items[] = $this->withCommercial($dto, $row, $handoffs[$hid] ?? null, $deals, $quotes, $salesOn, $leads, $readinessMap);
        }
        return array(
            'items' => $items,
            'total' => count($items),
            'stages' => $this->allStages($context),
            'sales_enabled' => $salesOn,
            'mode' => $salesOn ? 'integrated' : 'crm_only',
        );
    }

    protected function allStages(array $context): array
    {
        try {
            $stages = (new CrmPipelineService())->stagesFor($context);
            if ($stages) {
                return $stages;
            }
        } catch (\Throwable $e) {
        }
        return CrmOpportunityModel::stages();
    }

    public function get(array $context, $id): array
    {
        $row = $this->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Opportunity not found.');
        }
        $dto = $this->model->toDto($row);
        $handoff = (new CrmSalesHandoffModel())->findByOpportunity($context, (int) $row['id']);
        $dealIds = array();
        if ($handoff && (int) ($handoff['sales_record_id'] ?? 0) > 0) {
            $dealIds[] = (int) $handoff['sales_record_id'];
        }
        $deals = $this->dealsByIds($context, $dealIds);
        $quotes = $this->latestQuotesByDealIds($context, $dealIds);
        $leads = array();
        $leadId = (int) ($row['lead_id'] ?? 0);
        if ($leadId > 0) {
            $leads = $this->leadsByIds($context, array($leadId));
        }
        $readinessMap = array();
        try {
            $readinessMap = (new CrmPipelineService())->readinessMap($context);
        } catch (\Throwable $e) {
        }
        $dto = $this->withCommercial($dto, $row, $handoff, $deals, $quotes, $this->salesEnabled($context), $leads, $readinessMap);
        $dto['timeline'] = $this->timeline->list($context, 'opportunity', (int) $row['id']);
        return $dto;
    }

    public function create(array $context, array $payload): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Opportunity name is required.');
        }
        $oppNo = $this->model->nextNumber($context, 'CRM_OPP', 'COPP-');
        $value = (float) ($payload['expected_value'] ?? $payload['amount'] ?? 0);
        $prob = (int) ($payload['probability'] ?? $payload['prob'] ?? 20);
        $stage = (string) ($payload['stage'] ?? 'Qualification');
        $allowed = $this->allStages($context);
        if (!in_array($stage, $allowed, true)) {
            $stage = $allowed[0] ?? 'Qualification';
        }
        $prob = (int) ($payload['probability'] ?? $payload['prob'] ?? 20);
        try {
            $p = (new CrmPipelineService())->probabilityFor($context, $stage);
            if ($p !== null && !isset($payload['probability']) && !isset($payload['prob'])) {
                $prob = $p;
            }
        } catch (\Throwable $e) {
        }
        $data = array(
            'opp_no' => $oppNo,
            'name' => $name,
            'lead_id' => !empty($payload['lead_id']) ? (int) $payload['lead_id'] : null,
            'account_id' => !empty($payload['account_id']) ? (int) $payload['account_id'] : null,
            'contact_id' => !empty($payload['contact_id']) ? (int) $payload['contact_id'] : null,
            'account_name' => (string) ($payload['account_name'] ?? $payload['company'] ?? ''),
            'contact_name' => (string) ($payload['contact_name'] ?? $payload['contact'] ?? ''),
            'product' => (string) ($payload['product'] ?? ''),
            'quantity' => (float) ($payload['quantity'] ?? $payload['qty'] ?? 1),
            'expected_value' => $value,
            'probability' => $prob,
            'expected_close' => $this->dateOrNull($payload['expected_close'] ?? $payload['close'] ?? null),
            'stage' => $stage,
            'status' => 'Open',
            'owner_user_id' => (int) ($payload['owner_user_id'] ?? $this->model->userId($context)),
            'owner_name' => (string) ($payload['owner_name'] ?? ($context['display_name'] ?? '')),
            'team_name' => (string) ($payload['team_name'] ?? $payload['team'] ?? ''),
            'territory' => (string) ($payload['territory'] ?? ''),
            'sales_type' => (string) ($payload['sales_type'] ?? $payload['type'] ?? 'B2B Sales'),
            'source' => (string) ($payload['source'] ?? ''),
            'campaign' => (string) ($payload['campaign'] ?? ''),
            'campaign_id' => !empty($payload['campaign_id']) ? (int) $payload['campaign_id'] : null,
            'competitors' => (string) ($payload['competitors'] ?? $payload['competitor'] ?? ''),
            'next_step' => (string) ($payload['next_step'] ?? $payload['next'] ?? ''),
            'notes' => (string) ($payload['notes'] ?? ''),
            'created_by' => $this->model->userId($context),
            'updated_by' => $this->model->userId($context),
        );
        if (!$this->model->db()->fieldExists('campaign_id', 'crm_opportunities')) {
            unset($data['campaign_id']);
        }
        $createCtx = $context;
        $createCtx['_ownership_payload'] = $payload;
        $own = new \App\Services\Sales\SalesFactorOwnershipService();
        // Explicit lead parent must authorize in the active launch scope before insert.
        if (!empty($data['lead_id'])) {
            $createCtx['_ownership_parent'] = $own->loadAuthorizedParent(
                $this->model,
                $context,
                'sales_leads',
                (int) $data['lead_id']
            );
        }

        $db = $this->model->db();
        $db->transStart();
        try {
            $id = $this->model->insertRow($createCtx, $data);
            if ($id <= 0) {
                throw new \RuntimeException('Unable to create opportunity.');
            }
            $this->timeline->add($context, 'opportunity', $id, 'created', 'Opportunity created: ' . $name);
            if (!empty($data['lead_id'])) {
                $this->timeline->add($context, 'lead', (int) $data['lead_id'], 'opportunity_created', 'CRM opportunity ' . $oppNo . ' created', array(
                    'opportunity_id' => $id,
                    'opp_no' => $oppNo,
                ));
            }
            $readCtx = $context;
            if (!empty($createCtx['_ownership_parent']['factor_branch_id']) && $own->isAllBranchesLaunch($context)) {
                // Keep All Branches launch; get() uses brand-wide tenant when scope=all.
                $readCtx = $context;
            }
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
        try {
            (new CrmAutomationEngine())->dispatch($context, 'opportunity_created', 'opportunity', $id, is_array($dto) ? $dto : $data, array());
        } catch (\Throwable $e) {
        }
        return $dto;
    }

    public function updateStage(array $context, $id, string $stage, array $payload = array()): array
    {
        $row = $this->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Opportunity not found.');
        }
        if (in_array((string) ($row['status'] ?? ''), array('Won', 'Lost'), true)) {
            throw new \InvalidArgumentException('Closed opportunities cannot change stage.');
        }
        if ($this->hasAcceptedHandoff($context, $row)) {
            throw new \InvalidArgumentException('This opportunity is with Sales. Update the Sales deal instead.');
        }
        $stage = trim($stage);
        $open = $this->resolveOpenStages($context);
        if (!in_array($stage, $open, true)) {
            throw new \InvalidArgumentException('Invalid stage. Use win/lose endpoints for Won/Lost.');
        }
        $from = (string) ($row['stage'] ?? '');
        (new CrmPipelineService())->assertCanMove($context, $row, $from, $stage);

        $update = array(
            'stage' => $stage,
            'updated_by' => $this->model->userId($context),
        );
        if (isset($payload['probability'])) {
            $update['probability'] = (int) $payload['probability'];
        }
        if (!empty($payload['next_step'])) {
            $update['next_step'] = (string) $payload['next_step'];
        }
        $this->model->updateRow($context, (int) $row['id'], $update);
        try {
            (new CrmPipelineService())->recordHistory($context, (int) $row['id'], $from, $stage);
        } catch (\Throwable $e) {
        }
        $this->timeline->add($context, 'opportunity', (int) $row['id'], 'stage', 'Stage ' . $from . ' → ' . $stage);
        $dto = $this->get($context, (int) $row['id']);
        try {
            (new CrmAutomationEngine())->dispatch($context, 'opportunity_stage_changed', 'opportunity', (int) $row['id'], is_array($dto) ? $dto : $row, array(
                'from_stage' => $from,
                'to_stage' => $stage,
            ));
        } catch (\Throwable $e) {
        }
        return $dto;
    }

    public function win(array $context, $id, array $payload = array()): array
    {
        $row = $this->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Opportunity not found.');
        }
        if ((string) ($row['status'] ?? '') === 'Won') {
            return $this->get($context, (int) $row['id']);
        }
        if ((string) ($row['status'] ?? '') === 'Lost') {
            throw new \InvalidArgumentException('Lost opportunity cannot be marked Won.');
        }
        if ($this->salesEnabled($context)) {
            throw new \InvalidArgumentException('Sales is enabled. Send this opportunity to Sales instead of marking Won in CRM.');
        }
        $wonValue = (float) ($payload['won_value'] ?? $payload['final_value'] ?? $row['expected_value'] ?? 0);
        if ($wonValue <= 0) {
            throw new \InvalidArgumentException('Won value is required.');
        }
        $closeRow = $row;
        $closeRow['won_value'] = $wonValue;
        $this->assertStandaloneClose($context, $closeRow);

        $db = $this->model->db();
        $db->transStart();
        try {
            $this->model->updateRow($context, (int) $row['id'], array(
                'stage' => 'Won',
                'status' => 'Won',
                'won_value' => $wonValue,
                'won_at' => date('Y-m-d H:i:s'),
                'probability' => 100,
                'updated_by' => $this->model->userId($context),
            ));
            $this->timeline->add($context, 'opportunity', (int) $row['id'], 'won', 'Opportunity marked Won · value ' . $wonValue);
            try {
                (new CrmPipelineService())->recordHistory($context, (int) $row['id'], (string) ($row['stage'] ?? ''), 'Won');
            } catch (\Throwable $e) {
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Opportunity win transaction failed.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
        $dto = $this->get($context, (int) $row['id']);
        try {
            (new CrmAutomationEngine())->dispatch($context, 'opportunity_won', 'opportunity', (int) $row['id'], $dto, array());
        } catch (\Throwable $e) {
        }
        return $dto;
    }

    /**
     * CRM + Sales: create a Pending Sales handoff without closing the CRM opportunity.
     */
    public function sendToSales(array $context, $id, array $payload = array()): array
    {
        if (!$this->salesEnabled($context)) {
            throw new \RuntimeException('Sales module is not enabled for this company.', 403);
        }
        $row = $this->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Opportunity not found.');
        }
        $status = (string) ($row['status'] ?? '');
        if ($status === 'Lost') {
            throw new \InvalidArgumentException('Lost opportunity cannot be sent to Sales.');
        }
        if ($status === 'Won') {
            throw new \InvalidArgumentException('Closed opportunities cannot be sent to Sales.');
        }
        $this->assertSendReady($context, $row);

        $existing = (new CrmSalesHandoffModel())->findByOpportunity($context, (int) $row['id']);
        if ($existing && !in_array((string) ($existing['status'] ?? ''), array('Rejected', 'Failed'), true)) {
            return $this->get($context, (int) $row['id']);
        }

        $from = (string) ($row['stage'] ?? '');
        $handed = $this->handoffStageName($context);
        if ($handed !== '' && strcasecmp($from, $handed) !== 0) {
            try {
                (new CrmPipelineService())->assertCanMove($context, $row, $from, $handed);
                $prob = (int) ($row['probability'] ?? 80);
                $p = (new CrmPipelineService())->probabilityFor($context, $handed);
                if ($p !== null) {
                    $prob = $p;
                }
                $this->model->updateRow($context, (int) $row['id'], array(
                    'stage' => $handed,
                    'status' => 'Open',
                    'probability' => $prob,
                    'updated_by' => $this->model->userId($context),
                ));
                try {
                    (new CrmPipelineService())->recordHistory($context, (int) $row['id'], $from, $handed);
                } catch (\Throwable $e) {
                }
                $this->timeline->add($context, 'opportunity', (int) $row['id'], 'stage', 'Stage ' . $from . ' → ' . $handed);
            } catch (\InvalidArgumentException $e) {
                // Keep configured CRM stage if the pipeline forbids the jump.
            }
        }
        $handoff = (new CrmSalesHandoffService())->createFromOpportunity($context, (int) $row['id'], $payload);
        $dto = $this->get($context, (int) $row['id']);
        $dto['handoff'] = $handoff;
        return $dto;
    }

    public function lose(array $context, $id, array $payload = array()): array
    {
        $row = $this->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Opportunity not found.');
        }
        if ((string) ($row['status'] ?? '') === 'Lost') {
            return $this->get($context, (int) $row['id']);
        }
        if ((string) ($row['status'] ?? '') === 'Won') {
            throw new \InvalidArgumentException('Won opportunity cannot be marked Lost.');
        }
        if ($this->hasAcceptedHandoff($context, $row)) {
            throw new \InvalidArgumentException('This opportunity is with Sales. Mark Lost on the Sales deal.');
        }
        $reason = trim((string) ($payload['lost_reason'] ?? $payload['reason'] ?? ''));
        if ($reason === '') {
            throw new \InvalidArgumentException('Lost reason is required.');
        }
        $pending = (new CrmSalesHandoffModel())->findByOpportunity($context, (int) $row['id']);
        if ($pending && in_array((string) ($pending['status'] ?? ''), array('Pending'), true)) {
            try {
                (new CrmSalesHandoffService())->reject($context, (int) $pending['id'], array(
                    'reject_reason' => 'Opportunity marked Lost in CRM · ' . $reason,
                ));
            } catch (\Throwable $e) {
            }
        }
        $this->model->updateRow($context, (int) $row['id'], array(
            'stage' => 'Lost',
            'status' => 'Lost',
            'lost_reason' => $reason,
            'lost_competitor' => (string) ($payload['lost_competitor'] ?? $payload['competitor'] ?? ''),
            'lost_notes' => (string) ($payload['lost_notes'] ?? $payload['notes'] ?? ''),
            'lost_at' => date('Y-m-d H:i:s'),
            'probability' => 0,
            'updated_by' => $this->model->userId($context),
        ));
        $this->timeline->add($context, 'opportunity', (int) $row['id'], 'lost', 'Opportunity Lost · ' . $reason);
        try {
            (new CrmPipelineService())->recordHistory($context, (int) $row['id'], (string) ($row['stage'] ?? ''), 'Lost');
        } catch (\Throwable $e) {
        }
        return $this->get($context, (int) $row['id']);
    }

    /**
     * @param int|string $id
     */
    public function resolve(array $context, $id): ?array
    {
        if (is_numeric($id) && (int) $id > 0 && strpos((string) $id, '-') === false) {
            return $this->model->findById($context, (int) $id);
        }
        $ref = trim((string) $id);
        if ($ref === '' || !$this->model->tableExists('crm_opportunities')) {
            return null;
        }
        $builder = $this->model->db()->table('crm_opportunities');
        $this->model->applyTenant($builder, $context);
        $builder->where('opp_no', $ref);
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    protected function assertStageAdvance(string $from, string $to): void
    {
        if ($from === '' || $from === $to) {
            return;
        }
        $iFrom = array_search($from, $this->openStages, true);
        $iTo = array_search($to, $this->openStages, true);
        if ($iFrom === false || $iTo === false) {
            return;
        }
        // Allow forward by 1 or backward any; block large forward jumps
        if ($iTo > $iFrom + 1) {
            throw new \InvalidArgumentException('Invalid stage jump from ' . $from . ' to ' . $to . '. Advance one stage at a time.');
        }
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

    /**
     * Sales Mark Deal Won/Lost → CRM opportunity commercial result.
     *
     * @param array $dealRow sales_deals row
     */
    public function applySalesResult(array $context, array $dealRow, string $result, array $payload = array()): void
    {
        $result = strtolower(trim($result));
        if (!in_array($result, array('won', 'lost'), true)) {
            return;
        }
        $oppId = (int) ($dealRow['crm_opportunity_id'] ?? 0);
        if ($oppId <= 0 && !empty($dealRow['crm_handoff_id']) && $this->model->tableExists('crm_sales_handoffs')) {
            $h = $this->model->db()->table('crm_sales_handoffs')
                ->where('id', (int) $dealRow['crm_handoff_id'])
                ->get()->getRowArray();
            if ($h) {
                $oppId = (int) ($h['opportunity_id'] ?? 0);
            }
        }
        if ($oppId <= 0 && $this->model->tableExists('crm_sales_handoffs')) {
            $dealId = (int) ($dealRow['id'] ?? 0);
            if ($dealId > 0) {
                $h = $this->model->db()->table('crm_sales_handoffs')
                    ->where('sales_record_id', $dealId)
                    ->get()->getRowArray();
                if ($h) {
                    $oppId = (int) ($h['opportunity_id'] ?? 0);
                }
            }
        }
        if ($oppId <= 0) {
            return;
        }
        $row = $this->model->findById($context, $oppId);
        if (!$row) {
            return;
        }
        $from = (string) ($row['stage'] ?? '');
        if ($result === 'won') {
            if (strcasecmp((string) ($row['status'] ?? ''), 'Won') === 0 && strcasecmp($from, 'Won') === 0) {
                return;
            }
            $wonValue = (float) ($payload['won_value'] ?? $payload['final_value'] ?? $dealRow['won_amount'] ?? $dealRow['amount'] ?? $row['expected_value'] ?? 0);
            $this->model->updateRow($context, $oppId, array(
                'stage' => 'Won',
                'status' => 'Won',
                'won_value' => $wonValue,
                'won_at' => date('Y-m-d H:i:s'),
                'probability' => 100,
                'updated_by' => $this->model->userId($context),
            ));
            $this->timeline->add($context, 'opportunity', $oppId, 'won', 'Sales deal Won · value ' . $wonValue);
            try {
                (new CrmPipelineService())->recordHistory($context, $oppId, $from, 'Won');
            } catch (\Throwable $e) {
            }
            return;
        }
        if (strcasecmp((string) ($row['status'] ?? ''), 'Lost') === 0) {
            return;
        }
        $reason = trim((string) ($payload['lost_reason'] ?? $payload['reason'] ?? $dealRow['lost_notes'] ?? 'Lost in Sales'));
        $this->model->updateRow($context, $oppId, array(
            'stage' => 'Lost',
            'status' => 'Lost',
            'lost_reason' => $reason,
            'lost_competitor' => (string) ($payload['lost_competitor'] ?? $payload['competitor'] ?? $dealRow['competitor'] ?? ''),
            'lost_at' => date('Y-m-d H:i:s'),
            'probability' => 0,
            'updated_by' => $this->model->userId($context),
        ));
        $this->timeline->add($context, 'opportunity', $oppId, 'lost', 'Sales deal Lost · ' . $reason);
        try {
            (new CrmPipelineService())->recordHistory($context, $oppId, $from, 'Lost');
        } catch (\Throwable $e) {
        }
    }

    protected function salesEnabled(array $context): bool
    {
        try {
            return (new SalesAccessService())->isSalesModuleEnabled($context);
        } catch (\Throwable $e) {
            return !empty($context['modules']['sales']);
        }
    }

    protected function hasAcceptedHandoff(array $context, array $row): bool
    {
        $h = (new CrmSalesHandoffModel())->findByOpportunity($context, (int) ($row['id'] ?? 0));
        if (!$h) {
            return false;
        }
        $status = (string) ($h['status'] ?? '');
        $dealId = (int) ($h['sales_record_id'] ?? 0);
        return $dealId > 0 && in_array($status, array('Accepted', 'Completed', 'Processing'), true);
    }

    protected function assertStandaloneClose(array $context, array $opportunity): void
    {
        $need = array();
        $value = (float) ($opportunity['won_value'] ?? $opportunity['expected_value'] ?? $opportunity['amount'] ?? 0);
        if ($value <= 0) {
            $need[] = 'won value';
        }
        if (empty($opportunity['contact_id']) && trim((string) ($opportunity['contact_name'] ?? '')) === '') {
            $need[] = 'primary contact';
        }
        if (empty($opportunity['expected_value']) && empty($opportunity['won_value'])) {
            $need[] = 'opportunity value';
        }
        if ($need) {
            throw new \InvalidArgumentException('Cannot mark Won. Missing: ' . implode(', ', $need) . '.');
        }
        try {
            (new CrmPipelineService())->assertWonReady($context, $opportunity, 'Won', 'won', array());
        } catch (\InvalidArgumentException $e) {
            throw $e;
        } catch (\Throwable $e) {
        }
    }

    protected function assertSendReady(array $context, array $row): void
    {
        $need = array();
        $value = (float) ($row['expected_value'] ?? $row['amount'] ?? $row['won_value'] ?? 0);
        if ($value <= 0) {
            $need[] = 'opportunity value';
        }
        if (empty($row['contact_id']) && trim((string) ($row['contact_name'] ?? '')) === '') {
            $need[] = 'primary contact';
        }
        if (empty($row['account_id']) && trim((string) ($row['account_name'] ?? '')) === '') {
            $need[] = 'account';
        }
        if ($need) {
            throw new \InvalidArgumentException('Cannot send to Sales. Missing: ' . implode(', ', $need) . '.');
        }
        $readyKey = 'in_progress';
        try {
            $readyKey = (new CrmPipelineService())->readinessFor($context, (string) ($row['stage'] ?? ''));
        } catch (\Throwable $e) {
            $readyKey = CrmOpportunityLifecycle::inferReadinessFromStage((string) ($row['stage'] ?? ''), '');
        }
        if ($readyKey !== 'sales_ready') {
            throw new \InvalidArgumentException('Opportunity is not Sales Ready. Advance the CRM pipeline before sending to Sales.');
        }
    }

    protected function handoffStageName(array $context): string
    {
        $preferred = array('Sales Handoff', 'Handed to Sales');
        $open = $this->resolveOpenStages($context);
        foreach ($preferred as $name) {
            foreach ($open as $existing) {
                if (strcasecmp($existing, $name) === 0) {
                    return $existing;
                }
            }
        }
        return '';
    }

    protected function handedToSalesStageName(array $context): string
    {
        $name = $this->handoffStageName($context);
        return $name !== '' ? $name : 'Handed to Sales';
    }

    /**
     * @param int[] $ids
     * @return array<int,array>
     */
    protected function handoffsByOpportunityIds(array $context, array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids || !$this->model->tableExists('crm_sales_handoffs')) {
            return array();
        }
        $builder = $this->model->db()->table('crm_sales_handoffs');
        $this->model->applyTenant($builder, $context);
        $builder->whereIn('opportunity_id', $ids);
        $out = array();
        foreach ($builder->get()->getResultArray() as $h) {
            $out[(int) $h['opportunity_id']] = $h;
        }
        return $out;
    }

    /**
     * @param int[] $ids
     * @return array<int,array>
     */
    protected function dealsByIds(array $context, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids || !$this->model->tableExists('sales_deals')) {
            return array();
        }
        $builder = $this->model->db()->table('sales_deals');
        $this->model->applyTenant($builder, $context);
        $builder->whereIn('id', $ids);
        $out = array();
        foreach ($builder->get()->getResultArray() as $d) {
            $out[(int) $d['id']] = $d;
        }
        return $out;
    }

    /**
     * @param int[] $dealIds
     * @return array<int,array>
     */
    protected function latestQuotesByDealIds(array $context, array $dealIds): array
    {
        $dealIds = array_values(array_unique(array_filter(array_map('intval', $dealIds))));
        if (!$dealIds || !$this->model->tableExists('sales_quotes')) {
            return array();
        }
        $builder = $this->model->db()->table('sales_quotes');
        $this->model->applyTenant($builder, $context);
        $builder->whereIn('deal_id', $dealIds)->orderBy('id', 'DESC');
        $out = array();
        foreach ($builder->get()->getResultArray() as $q) {
            $did = (int) ($q['deal_id'] ?? 0);
            if ($did > 0 && !isset($out[$did])) {
                $out[$did] = $q;
            }
        }
        return $out;
    }

    /**
     * @param int[] $ids
     * @return array<int,array>
     */
    protected function leadsByIds(array $context, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids || !$this->model->tableExists('sales_leads')) {
            return array();
        }
        $builder = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($builder, $context);
        $builder->whereIn('id', $ids);
        $out = array();
        foreach ($builder->get()->getResultArray() as $lead) {
            $out[(int) $lead['id']] = $lead;
        }
        return $out;
    }

    protected function withCommercial(array $dto, array $row, $handoffRow, array $deals, array $quotes, bool $salesOn, array $leads = array(), array $readinessMap = array()): array
    {
        $dto['sales_enabled'] = $salesOn;
        $dto['mode'] = $salesOn ? 'integrated' : 'crm_only';
        $crmStatus = (string) ($row['status'] ?? $dto['status'] ?? 'Open');
        $crmStage = (string) ($row['stage'] ?? $dto['stage'] ?? '');
        $dto['crm_stage'] = $crmStage;

        $readyKey = '';
        if (isset($readinessMap[$crmStage])) {
            $readyKey = $readinessMap[$crmStage];
        } elseif (isset($readinessMap[strtolower($crmStage)])) {
            $readyKey = $readinessMap[strtolower($crmStage)];
        } else {
            $readyKey = CrmOpportunityLifecycle::inferReadinessFromStage($crmStage, '');
        }
        if (in_array(strtolower($crmStage), array('won', 'lost'), true) || in_array(strtolower($crmStatus), array('won', 'lost'), true)) {
            $readyKey = '';
        }
        $dto['sales_readiness'] = $readyKey;
        $dto['sales_readiness_label'] = CrmOpportunityLifecycle::readinessLabel($readyKey);

        $leadId = (int) ($row['lead_id'] ?? 0);
        $lead = ($leadId > 0 && isset($leads[$leadId])) ? $leads[$leadId] : array();
        $contactKey = is_array($lead) && $lead ? CrmOpportunityLifecycle::inferContactStatus($lead) : '';
        $dto['contact_status'] = $contactKey !== '' ? $contactKey : null;
        $dto['contact_status_label'] = $contactKey !== ''
            ? CrmOpportunityLifecycle::contactStatusLabel($contactKey)
            : '—';

        $handoffDto = null;
        $handoffStatus = '';
        $dealId = 0;
        $dealRef = '';
        $dealStatus = '';
        $dealStage = '';
        $quoteStatus = '';
        $dto['handoff'] = null;
        $dto['sales_deal'] = null;
        $dto['quotation'] = null;
        if (is_array($handoffRow)) {
            $handoffDto = (new CrmSalesHandoffService())->toDto($handoffRow);
            $handoffStatus = (string) ($handoffDto['status'] ?? '');
            $dealId = (int) ($handoffDto['sales_record_id'] ?? 0);
            $dealRef = (string) ($handoffDto['sales_record_ref'] ?? '');
            $dto['handoff'] = array(
                'id' => (int) ($handoffDto['id'] ?? 0),
                'status' => $handoffStatus,
                'handoff_no' => (string) ($handoffDto['handoff_no'] ?? ''),
                'sales_record_id' => $handoffDto['sales_record_id'] ?? null,
                'sales_record_ref' => $handoffDto['sales_record_ref'] ?? null,
                'open_in_sales' => $handoffDto['open_in_sales'] ?? null,
            );
        }
        $deal = ($dealId > 0 && isset($deals[$dealId])) ? $deals[$dealId] : null;
        if (is_array($deal)) {
            $dealStatus = (string) ($deal['status'] ?? '');
            $dealStage = (string) ($deal['next_action'] ?? '');
            if ($dealStatus === 'Won') {
                $dealStage = 'Won';
            } elseif ($dealStatus === 'Lost') {
                $dealStage = 'Lost';
            }
            $ref = $dealRef !== '' ? $dealRef : (string) ($deal['deal_no'] ?? $dealId);
            $dto['sales_deal'] = array(
                'id' => $dealId,
                'ref' => $ref,
                'status' => $dealStatus,
                'stage' => $dealStage,
                'numeric_id' => $dealId,
            );
        }
        $quote = ($dealId > 0 && isset($quotes[$dealId])) ? $quotes[$dealId] : null;
        if (is_array($quote)) {
            $quoteStatus = (string) ($quote['status'] ?? '');
            $qRef = (string) ($quote['quote_no'] ?? $quote['id'] ?? '');
            $dto['quotation'] = array(
                'id' => (int) ($quote['id'] ?? 0),
                'ref' => $qRef,
                'status' => $quoteStatus,
            );
        }

        $final = CrmOpportunityLifecycle::finalOutcome($salesOn, $crmStatus, $dealStatus);
        $dto['commercial_status'] = $final;
        $dto['final_outcome'] = $final;
        $dto['sales_status_label'] = CrmOpportunityLifecycle::salesStatusLabel($salesOn, $crmStatus, $handoffStatus, $dealStatus, $dealStage, $quoteStatus);
        $dto['sales_deal_status'] = $dealStatus !== '' ? $dealStatus : null;
        $dto['quotation_status'] = $quoteStatus !== '' ? $quoteStatus : null;
        $dto['handoff_status'] = $handoffStatus !== '' ? $handoffStatus : null;

        $hasHandoff = is_array($handoffRow);
        $accepted = $dealId > 0 && in_array($handoffStatus, array('Accepted', 'Completed', 'Processing'), true);
        $activeHandoff = $hasHandoff && $handoffStatus !== 'Rejected' && $handoffStatus !== 'Failed';
        $dto['can_send_to_sales'] = CrmOpportunityLifecycle::canSendToSales($salesOn, $crmStatus, $readyKey, $activeHandoff);
        $dto['can_mark_won'] = CrmOpportunityLifecycle::canMarkWon($salesOn, $crmStatus, $activeHandoff);
        $dto['can_mark_lost'] = CrmOpportunityLifecycle::canMarkLost($crmStatus, $accepted);
        $dto['can_update_stage'] = $crmStatus === 'Open' && !$accepted;
        return $dto;
    }
}
