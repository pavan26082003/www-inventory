<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesLeadService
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
        $this->access->assertCan($context, 'leads.view');
        if (!$this->model->tableExists('sales_leads')) {
            return array('items' => array(), 'total' => 0, 'page' => 1, 'per_page' => 25);
        }
        $this->ensureCrmLeadColumns();
        $this->ensureFactorTenantColumns();
        $builder = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        $this->applyOriginFilter($builder, $filters);
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $builder->where('status', $filters['status']);
        }
        if (!empty($filters['q'])) {
            $q = $filters['q'];
            $builder->groupStart()
                ->like('lead_no', $q)
                ->orLike('name', $q)
                ->orLike('company_name', $q)
                ->orLike('email', $q)
                ->orLike('phone', $q)
                ->groupEnd();
        }
        if (!empty($filters['source'])) {
            $builder->where('source', $filters['source']);
        }
        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 25));
        $page['items'] = array_map(array($this, 'toInquiry'), $page['items']);
        return $page;
    }

    public function create(array $context, array $payload): array
    {
        $origin = strtolower(trim((string) ($payload['origin_module'] ?? $payload['origin'] ?? 'sales')));
        $fromSocial = !empty($payload['from_social']) || !empty($payload['campaign_id']);
        $trustedRule = !empty($context['_instagram_rule_lead']) && $fromSocial;
        if (!$trustedRule) {
            $this->access->assertCan($context, 'leads.create');
        }
        if ($origin === 'crm') {
            if (!$trustedRule) {
                $this->access->assertModule($context, 'crm');
            }
            $fromField = !empty($payload['field_session_id']) || !empty($payload['from_field']);
            if (!$fromField && !$fromSocial && empty($context['is_admin']) && !$this->access->isFieldAgent($context)) {
                throw new \RuntimeException('CRM leads can only be created by field staff from Field Work.', 403);
            }
            if ($this->access->isFieldAgent($context) && empty($context['is_admin']) && !$fromSocial) {
                if (empty($payload['field_session_id']) || empty($payload['latitude'])) {
                    throw new \InvalidArgumentException('Start Field Work tracking and capture GPS before creating a lead.');
                }
            }
        } else {
            $this->access->assertModule($context, 'sales');
            $origin = 'sales';
        }
        // Attribution assign and other trusted callers may skip runtime DDL ensure.
        // Ordinary create paths keep existing ensure behavior unchanged.
        $skipSchemaEnsure = !empty($payload['_skip_schema_ensure'])
            || !empty($context['_attribution_assign_trusted']);
        if ($skipSchemaEnsure) {
            $this->leadColumnCache = $this->loadLeadColumns();
        } else {
            $this->ensureCrmLeadColumns();
        }
        $company = trim((string) ($payload['company'] ?? $payload['company_name'] ?? ''));
        $contact = trim((string) ($payload['contact'] ?? $payload['name'] ?? ''));
        if ($company === '' && $contact === '') {
            throw new \InvalidArgumentException('Buyer / company name is required.');
        }
        $email = trim((string) ($payload['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Enter a valid email address.');
        }
        $phone = preg_replace('/\s+/', '', (string) ($payload['phone'] ?? ''));
        if ($phone !== '' && !preg_match('/^[0-9+\-]{8,16}$/', $phone)) {
            throw new \InvalidArgumentException('Enter a valid mobile number.');
        }
        $prefix = $origin === 'crm' ? 'LD-' : 'INQ-';
        $leadNo = $this->model->nextNumber($context, $origin === 'crm' ? 'CRMLEAD' : 'LEAD', $prefix);
        $row = array(
            'lead_no' => $leadNo,
            'name' => $contact !== '' ? $contact : $company,
            'company_name' => $company !== '' ? $company : $contact,
            'phone' => (string) ($payload['phone'] ?? ''),
            'email' => (string) ($payload['email'] ?? ''),
            'product_interest' => (string) ($payload['product'] ?? $payload['product_interest'] ?? ''),
            'estimated_value' => $this->money($payload['budget'] ?? $payload['estimated_value'] ?? 0),
            'expected_purchase_date' => $this->dateOrNull($payload['purchase'] ?? $payload['expected_purchase_date'] ?? null),
            'source' => (string) ($payload['source'] ?? ($origin === 'crm' ? 'CRM' : 'Manual')),
            'territory' => (string) ($payload['territory'] ?? ''),
            'status' => 'New',
            'qualification_status' => 'Pending',
            'sales_type_id' => (int) ($payload['sales_type_id'] ?? $this->defaultTypeId($context)),
            'owner_user_id' => (int) ($payload['owner_user_id'] ?? ($origin === 'crm' ? 0 : $this->model->userId($context))),
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
        if (!$skipSchemaEnsure) {
            $this->ensureFactorTenantColumns();
        }
        $stampOpts = array('payload' => $payload);
        $campaignIdForScope = (int) ($payload['campaign_id'] ?? 0);
        if ($campaignIdForScope > 0 && $this->model->tableExists('crm_campaigns')) {
            try {
                $stampOpts['parent'] = (new \App\Services\Sales\SalesFactorOwnershipService())
                    ->loadAuthorizedParent($this->model, $context, 'crm_campaigns', $campaignIdForScope);
            } catch (\Throwable $e) {
                // Fall through to launch / destination resolution.
            }
        }
        $fieldAssignId = (int) ($payload['field_assignment_id'] ?? $payload['assignment_id'] ?? 0);
        if (empty($stampOpts['parent']) && $fieldAssignId > 0 && $this->model->tableExists('crm_field_assignments')) {
            try {
                $stampOpts['parent'] = (new \App\Services\Sales\SalesFactorOwnershipService())
                    ->loadAuthorizedParent($this->model, $context, 'crm_field_assignments', $fieldAssignId);
            } catch (\Throwable $e) {
            }
        }
        $row = $this->model->stampFactorScope($row, $context, 'sales_leads', $stampOpts);
        if ($this->leadHasColumn('capture_lat') && isset($payload['latitude']) && $payload['latitude'] !== '') {
            $row['capture_lat'] = (float) $payload['latitude'];
        }
        if ($this->leadHasColumn('capture_lng') && isset($payload['longitude']) && $payload['longitude'] !== '') {
            $row['capture_lng'] = (float) $payload['longitude'];
        }
        if ($this->leadHasColumn('field_session_id') && !empty($payload['field_session_id'])) {
            $row['field_session_id'] = (int) $payload['field_session_id'];
        }
        if (!empty($payload['from_field']) && empty($payload['source'])) {
            $row['source'] = 'Field';
        }
        foreach (array(
            'industry' => array('industry'),
            'company_type' => array('company_type'),
            'gstin' => array('gstin', 'tax_id'),
            'website' => array('website'),
            'designation' => array('designation'),
            'city' => array('city'),
            'state' => array('state'),
            'country' => array('country'),
            'pincode' => array('postal', 'pincode'),
            'address_line1' => array('address', 'address_line1'),
        ) as $col => $keys) {
            if (!$this->leadHasColumn($col)) {
                continue;
            }
            foreach ($keys as $k) {
                if (isset($payload[$k]) && trim((string) $payload[$k]) !== '') {
                    $row[$col] = trim((string) $payload[$k]);
                    break;
                }
            }
        }
        if ($this->leadHasColumn('origin_module')) {
            $row['origin_module'] = $origin;
        } else {
            $row['sub_source'] = $origin === 'crm' ? 'crm_workspace' : 'sales_workspace';
        }
        if ($origin === 'crm' && empty($row['owner_user_id']) && $this->leadHasColumn('allocation_status')) {
            $row['allocation_status'] = 'Unallocated';
        }
        // Campaign / source linkage (Phase 4)
        $campaignId = (int) ($payload['campaign_id'] ?? 0);
        $campaignName = trim((string) ($payload['campaign'] ?? $payload['campaign_name'] ?? ''));
        if ($campaignId > 0 && $this->leadHasColumn('campaign_id')) {
            $camp = (new \App\Services\Crm\CrmCampaignService())->assertAttributable($context, $campaignId);
            $row['campaign_id'] = $campaignId;
            if ($this->leadHasColumn('campaign')) {
                $row['campaign'] = (string) ($camp['name'] ?? $campaignName);
            }
        } elseif ($campaignName !== '' && $this->leadHasColumn('campaign')) {
            $row['campaign'] = $campaignName;
        }
        $sourceId = (int) ($payload['source_id'] ?? 0);
        if ($sourceId > 0 && $this->leadHasColumn('source_id')) {
            $row['source_id'] = $sourceId;
            if ($this->model->tableExists('crm_lead_sources')) {
                $src = $this->model->db()->table('crm_lead_sources')->where('id', $sourceId)->get()->getRowArray();
                if ($src && empty($payload['source'])) {
                    $row['source'] = (string) ($src['name'] ?? $row['source']);
                }
            }
        }
        foreach (array('utm_source', 'utm_medium', 'utm_campaign') as $utm) {
            if ($this->leadHasColumn($utm) && isset($payload[$utm])) {
                $row[$utm] = trim((string) $payload[$utm]);
            }
        }
        if ($this->leadHasColumn('contact_status')) {
            $cs = \App\Services\Crm\CrmOpportunityLifecycle::normalizeContactStatus($payload['contact_status'] ?? '');
            $row['contact_status'] = $cs !== '' ? $cs : 'not_contacted';
        }
        if ($origin === 'crm' && empty($payload['skip_duplicate_check'])) {
            (new \App\Services\Crm\CrmLeadDuplicateService())->assertCreatable($context, $payload);
        }
        $this->model->db()->table('sales_leads')->insert($row);
        $id = (int) $this->model->db()->insertID();
        $skipSideEffects = !empty($payload['_skip_crm_side_effects'])
            || !empty($context['_attribution_assign_trusted']);
        if ($origin === 'crm' && !$skipSideEffects) {
            try {
                (new \App\Services\Crm\CrmLeadConfigService())->saveLeadFieldValues($context, $id, $payload);
            } catch (\Throwable $e) {
            }
        }
        $this->audit->log($context, 'lead', $id, 'create', null, $row);
        if (!$skipSideEffects && ($campaignId > 0 || $sourceId > 0 || !empty($row['source']))) {
            try {
                (new \App\Services\Crm\CrmAttributionService())->recordTouch($context, $id, array(
                    'campaign_id' => $campaignId ?: null,
                    'source_id' => $sourceId ?: null,
                    'source_name' => $row['source'] ?? '',
                    'touch_type' => 'lead_create',
                ));
            } catch (\Throwable $e) {
            }
        }
        $dto = $this->get($context, $id);
        if ($origin === 'crm' && !$skipSideEffects) {
            try {
                (new \App\Services\Crm\CrmAutomationEngine())->dispatch(
                    $context,
                    'lead_created',
                    'lead',
                    $id,
                    array_merge($row, is_array($dto) ? $dto : array()),
                    array()
                );
                $dto = $this->get($context, $id);
            } catch (\Throwable $e) {
            }
            try {
                $leadRow = $this->find($context, $id) ?: $row;
                $leadRow['qualification'] = array();
                (new \App\Services\Crm\CrmLeadScoringService())->recalculate($context, $id, $leadRow, 'lead_created');
                $dto = $this->get($context, $id);
            } catch (\Throwable $e) {
            }
        }
        return $dto;
    }

    /**
     * Optional CRM create side effects — AFTER successful commit only.
     * Failures are logged and must not invalidate an already committed lead.
     *
     * Classification (attribution-trusted path):
     * - REQUIRED in-transaction: sales_leads insert, lead audit log, Factor stamp, queue/audit writes
     * - OPTIONAL / installer-backed (skipped on attribution path to stay SalesCrmSchemaInstaller-free):
     *     saveLeadFieldValues, recordTouch, automation dispatch, lead scoring
     *   Those remain available through normal CRM workflows after the lead exists.
     * - DEFERRED post-commit (non-attribution callers): same optional hooks, logged on failure
     */
    public function runDeferredCrmCreateSideEffects(array $context, int $leadId, array $payload): void
    {
        if ($leadId <= 0) {
            return;
        }
        $origin = strtolower(trim((string) ($payload['origin_module'] ?? $payload['origin'] ?? 'crm')));
        if ($origin !== 'crm') {
            return;
        }
        // Attribution assign must not invoke SalesCrmSchemaInstaller-backed CRM helpers.
        if (!empty($context['_attribution_assign_trusted']) || !empty($payload['_skip_crm_side_effects'])) {
            if (function_exists('log_message')) {
                log_message(
                    'info',
                    'Attribution lead ' . $leadId
                    . ': optional CRM side effects deferred/skipped on installer-free path'
                    . ' (field values, attribution touch, automation, scoring).'
                );
            }
            return;
        }
        $steps = array(
            'saveLeadFieldValues' => function () use ($context, $leadId, $payload) {
                (new \App\Services\Crm\CrmLeadConfigService())->saveLeadFieldValues($context, $leadId, $payload);
            },
            'recordTouch' => function () use ($context, $leadId, $payload) {
                $campaignId = (int) ($payload['campaign_id'] ?? 0);
                $sourceId = (int) ($payload['source_id'] ?? 0);
                $sourceName = trim((string) ($payload['source'] ?? ''));
                if ($campaignId <= 0 && $sourceId <= 0 && $sourceName === '') {
                    return;
                }
                (new \App\Services\Crm\CrmAttributionService())->recordTouch($context, $leadId, array(
                    'campaign_id' => $campaignId > 0 ? $campaignId : null,
                    'source_id' => $sourceId > 0 ? $sourceId : null,
                    'source_name' => $sourceName,
                    'touch_type' => 'lead_create',
                ));
            },
            'automation' => function () use ($context, $leadId) {
                $dto = $this->get($context, $leadId);
                (new \App\Services\Crm\CrmAutomationEngine())->dispatch(
                    $context,
                    'lead_created',
                    'lead',
                    $leadId,
                    is_array($dto) ? $dto : array(),
                    array()
                );
            },
            'scoring' => function () use ($context, $leadId) {
                $leadRow = $this->find($context, $leadId);
                if (!$leadRow) {
                    return;
                }
                $leadRow['qualification'] = array();
                (new \App\Services\Crm\CrmLeadScoringService())->recalculate($context, $leadId, $leadRow, 'lead_created');
            },
        );
        foreach ($steps as $name => $fn) {
            try {
                $fn();
            } catch (\Throwable $e) {
                if (function_exists('log_message')) {
                    log_message(
                        'error',
                        'Deferred CRM lead side effect failed step=' . $name
                        . ' lead_id=' . $leadId
                        . ' err=' . $e->getMessage()
                    );
                }
            }
        }
    }

    public function get(array $context, int $id): array
    {
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Inquiry not found.');
        }
        return $this->toInquiry($row);
    }

    public function assign(array $context, int $id, int $toUserId, string $reason = ''): array
    {
        $this->access->assertCan($context, 'leads.assign');
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Inquiry not found.');
        }
        $old = $row['owner_user_id'];
        $upd = array(
            'owner_user_id' => $toUserId,
            'previous_owner_id' => $old,
            'allocation_status' => 'Allocated',
            'status' => $row['status'] === 'New' ? 'Assigned' : $row['status'],
            'updated_by' => $this->model->userId($context),
        );
        // Manual UI/API assignment sets override so automation does not thrash
        if ($this->leadHasColumn('manual_override') && stripos($reason, 'Assignment rule') === false && stripos($reason, 'Automation') === false) {
            $upd['manual_override'] = 1;
        }
        $this->model->db()->table('sales_leads')->where('id', $id)->update($upd);
        if ($this->model->tableExists('sales_lead_assignments')) {
            $this->model->db()->table('sales_lead_assignments')->insert(array(
                'company_id' => $row['company_id'],
                'brand_id' => $row['brand_id'],
                'lead_id' => $id,
                'from_user_id' => $old,
                'to_user_id' => $toUserId,
                'assigned_by' => $this->model->userId($context),
                'assignment_rule' => 'manual',
                'reason' => $reason,
                'assigned_at' => date('Y-m-d H:i:s'),
            ));
        }
        $this->audit->log($context, 'lead', $id, 'assign', array('owner_user_id' => $old), array('owner_user_id' => $toUserId));
        return $this->get($context, $id);
    }

    public function qualify(array $context, int $id, array $payload): array
    {
        $this->access->assertCan($context, 'leads.edit');
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Inquiry not found.');
        }
        $status = (string) ($payload['status'] ?? 'Qualification in Progress');
        $update = array(
            'status' => $status,
            'qualification_status' => (string) ($payload['qualification_status'] ?? 'In Progress'),
            'estimated_value' => $this->money($payload['expected_value'] ?? $row['estimated_value']),
            'product_interest' => (string) ($payload['product'] ?? $row['product_interest']),
            'updated_by' => $this->model->userId($context),
        );
        if (!empty($payload['disqualify_reason'])) {
            $update['status'] = 'Disqualified';
            $update['lost_notes'] = (string) $payload['disqualify_reason'];
        }
        $this->model->db()->table('sales_leads')->where('id', $id)->update($update);
        $this->audit->log($context, 'lead', $id, 'update', $row, $update);
        return $this->get($context, $id);
    }

    public function convertToOpportunity(array $context, int $id): array
    {
        $this->access->assertCan($context, 'leads.edit');
        $this->access->assertModule($context, 'sales');
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Inquiry not found.');
        }
        if ($this->isCrmOnlyLead($row)) {
            throw new \InvalidArgumentException('Send this CRM lead to Sales before converting to an opportunity.');
        }
        if (!empty($row['converted_deal_id'])) {
            $existing = (new SalesOpportunityService())->find($context, (int) $row['converted_deal_id']);
            if ($existing) {
                $inquiry = $this->get($context, $id);
                $inquiry['opportunity'] = (new SalesOpportunityService())->get($context, (int) $row['converted_deal_id']);
                $inquiry['already_converted'] = true;
                return $inquiry;
            }
        }
        $opp = new SalesOpportunityService();
        $deal = $opp->create($context, array(
            'name' => trim(($row['product_interest'] ?: 'Opportunity') . ' · ' . ($row['company_name'] ?: $row['name'])),
            'company' => $row['company_name'] ?: $row['name'],
            'contact' => $row['name'],
            'phone' => $row['phone'],
            'email' => $row['email'],
            'product' => $row['product_interest'],
            'amount' => $row['estimated_value'],
            'source' => $row['source'],
            'lead_id' => $id,
            'stage' => 'New Opportunity',
        ));
        $this->model->db()->table('sales_leads')->where('id', $id)->update(array(
            'status' => 'Converted to Opportunity',
            'converted_at' => date('Y-m-d H:i:s'),
            'converted_by' => $this->model->userId($context),
            'converted_deal_id' => (int) $deal['numeric_id'],
        ));
        $this->audit->log($context, 'lead', $id, 'convert', null, array('deal_id' => $deal['numeric_id']));
        $inquiry = $this->get($context, $id);
        $inquiry['opportunity'] = $deal;
        return $inquiry;
    }

    /**
     * Legacy CRM → Sales inquiry handoff — retired in Phase 3.
     * Commercial entry is CRM Opportunity Won → crm_sales_handoffs → Accept.
     */
    public function sendToSales(array $context, int $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'leads.send_to_sales');
        $this->ensureCrmLeadColumns();

        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('CRM lead not found.');
        }
        if (!$this->isCrmOrigin($row)) {
            throw new \InvalidArgumentException('Only CRM leads used this handoff path. Use Sales inquiry convert for Sales-origin records.');
        }

        throw new \InvalidArgumentException(
            'CRM leads no longer send directly to Sales. Qualify the lead, Create a CRM Opportunity, Mark Won, then Accept the Sales Handoff.'
        );
    }

    protected function socialFormFromRow(array $row): array
    {
        if (empty($row['custom_json'])) {
            return array();
        }
        $decoded = json_decode((string) $row['custom_json'], true);
        if (!is_array($decoded) || empty($decoded['social_form']) || !is_array($decoded['social_form'])) {
            return array();
        }
        return $decoded['social_form'];
    }

    public function toInquiry(array $row, bool $resolveOwner = true): array
    {
        $oppId = null;
        if (!empty($row['converted_deal_id']) && $this->model->tableExists('sales_deals')) {
            $deal = $this->model->db()->table('sales_deals')->select('deal_no')->where('id', (int) $row['converted_deal_id'])->get()->getRowArray();
            $oppId = $deal ? (string) $deal['deal_no'] : (string) $row['converted_deal_id'];
        }
        $origin = $this->resolveOrigin($row);
        $score = (int) ($row['score'] ?? $row['lead_score'] ?? 0);
        $contactKey = \App\Services\Crm\CrmOpportunityLifecycle::inferContactStatus($row);
        $socialForm = $this->socialFormFromRow($row);
        $dto = array(
            'numeric_id' => (int) $row['id'],
            'id' => (string) $row['lead_no'],
            'company' => (string) ($row['company_name'] ?? ''),
            'contact' => (string) ($row['name'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'type' => 'B2B Sales',
            'product' => (string) ($row['product_interest'] ?? ''),
            'qty' => 1,
            'budget' => (float) ($row['estimated_value'] ?? 0),
            'estimated_value' => (float) ($row['estimated_value'] ?? 0),
            'purchase' => (string) ($row['expected_purchase_date'] ?? ''),
            'territory' => (string) ($row['territory'] ?? ''),
            'source' => (string) ($row['source'] ?? ''),
            'source_type' => (string) ($row['source_type'] ?? ''),
            'source_provider' => (string) ($row['source_provider'] ?? ''),
            'requirement' => trim((string) ($row['product_interest'] ?? '')) !== ''
                ? (string) $row['product_interest']
                : (string) ($socialForm['message'] ?? ''),
            'social_form' => $socialForm,
            'latest_source' => (string) ($socialForm['source'] ?? ''),
            'source_id' => (int) ($row['source_id'] ?? 0) ?: null,
            'campaign' => (string) ($row['campaign'] ?? ''),
            'campaign_id' => (int) ($row['campaign_id'] ?? 0) ?: null,
            'utm_source' => (string) ($row['utm_source'] ?? ''),
            'utm_medium' => (string) ($row['utm_medium'] ?? ''),
            'utm_campaign' => (string) ($row['utm_campaign'] ?? ''),
            'owner' => $resolveOwner ? $this->model->personLabel($row['owner_user_id'] ?? 0) : '',
            'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
            'contacted_by' => (int) ($row['contacted_by'] ?? 0),
            'contacted_at' => (string) ($row['contacted_at'] ?? ''),
            'is_available' => ((int) ($row['contacted_by'] ?? 0) <= 0),
            'next_follow_up' => (string) ($row['next_follow_up_at'] ?? ''),
            'last_activity' => (string) ($row['last_activity_at'] ?? ''),
            'manual_override' => !empty($row['manual_override']),
            'last_assignment_rule_id' => (int) ($row['last_assignment_rule_id'] ?? 0) ?: null,
            'last_assigned_at' => (string) ($row['last_assigned_at'] ?? ''),
            'status' => (string) ($row['status'] ?? 'New'),
            'contact_status' => $contactKey,
            'contact_status_label' => \App\Services\Crm\CrmOpportunityLifecycle::contactStatusLabel($contactKey),
            'qualification_status' => (string) ($row['qualification_status'] ?? ''),
            'buying_intent' => (string) ($row['buying_intent'] ?? ''),
            'lead_score' => $score,
            'score' => $score,
            'created' => (string) ($row['created_at'] ?? ''),
            'oppId' => $oppId,
            'origin_module' => $origin,
            'handed_to_sales' => $this->isHandedToSales($row),
            'sales_inquiry_lead_id' => (int) ($row['sales_inquiry_lead_id'] ?? 0),
            'handed_to_sales_at' => (string) ($row['handed_to_sales_at'] ?? ''),
            'crm_opportunity_id' => $this->resolveCrmOpportunityRef($row),
            'qualification' => array(),
            'industry' => (string) ($row['industry'] ?? ''),
            'gstin' => (string) ($row['gstin'] ?? ''),
            'website' => (string) ($row['website'] ?? ''),
            'designation' => (string) ($row['designation'] ?? ''),
            'city' => (string) ($row['city'] ?? ''),
            'state' => (string) ($row['state'] ?? ''),
            'country' => (string) ($row['country'] ?? ''),
            'temperature' => (string) ($row['temperature'] ?? ''),
            'custom_fields' => array(),
            'brand_id' => (string) ($row['factor_brand_id'] ?? ''),
            'branch_id' => (string) ($row['factor_branch_id'] ?? ''),
            'factor_brand_id' => (string) ($row['factor_brand_id'] ?? ''),
            'factor_branch_id' => (string) ($row['factor_branch_id'] ?? ''),
        );
        return $dto;
    }

    /**
     * Enrich CRM lead DTO with qualification criteria and timeline.
     */
    public function enrichCrmLeadDto(array $context, array $dto, bool $withTimeline = true): array
    {
        $leadId = (int) ($dto['numeric_id'] ?? 0);
        if ($leadId <= 0) {
            return $dto;
        }
        if (!$withTimeline) {
            if (!isset($dto['custom_fields']) || !is_array($dto['custom_fields'])) {
                $dto['custom_fields'] = array();
            }
            if (!isset($dto['contacted_by_name'])) {
                $dto['contacted_by_name'] = '';
            }
            return $dto;
        }
        if ($this->model->tableExists('crm_qualifications')) {
            $q = $this->model->db()->table('crm_qualifications')
                ->where('lead_id', $leadId)
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()->getRowArray();
            if ($q) {
                $criteria = json_decode((string) ($q['criteria_json'] ?? '{}'), true);
                if (!is_array($criteria)) {
                    $criteria = array();
                }
                $dto['qualification'] = $criteria;
                $dto['lead_score'] = (int) ($q['score_pct'] ?? $dto['lead_score'] ?? 0);
                $dto['score'] = $dto['lead_score'];
                if (!empty($q['status'])) {
                    $dto['qualification_status'] = (string) $q['status'];
                }
                if (!empty($q['buying_intent'])) {
                    $dto['buying_intent'] = (string) $q['buying_intent'];
                }
            }
            if ($this->model->tableExists('crm_qualification_history')) {
                $hist = $this->model->db()->table('crm_qualification_history')
                    ->where('lead_id', $leadId)
                    ->orderBy('id', 'DESC')
                    ->limit(12)
                    ->get()->getResultArray();
                $ids = array();
                foreach ($hist as $h) {
                    $ids[] = (int) ($h['changed_by'] ?? 0);
                }
                $names = $this->model->personLabels($ids);
                $dto['qualification_history'] = array();
                foreach ($hist as $h) {
                    $uid = (int) ($h['changed_by'] ?? 0);
                    $who = $names[$uid] ?? '';
                    if ($who === '' || strcasecmp($who, 'Unmapped owner') === 0) {
                        $who = $uid > 0 ? ('Unmapped user (ID ' . $uid . ')') : '';
                    }
                    $dto['qualification_history'][] = array(
                        'when' => (string) ($h['created_at'] ?? ''),
                        'score' => (int) ($h['score_pct'] ?? 0),
                        'status' => (string) ($h['status'] ?? ''),
                        'changed_by' => $who,
                        'comment' => (string) ($h['comment'] ?? ''),
                    );
                }
            }
        }
        try {
            $dto['custom_fields'] = (new \App\Services\Crm\CrmLeadConfigService())->loadLeadFieldValues($context, $leadId);
        } catch (\Throwable $e) {
            $dto['custom_fields'] = array();
        }
        if (!empty($dto['contacted_by'])) {
            try {
                $dto['contacted_by_name'] = (new \App\Services\Crm\CrmSalesPerformanceService())->userName($context, (int) $dto['contacted_by']);
            } catch (\Throwable $e) {
                $dto['contacted_by_name'] = 'User #' . (int) $dto['contacted_by'];
            }
        } else {
            $dto['contacted_by_name'] = '';
        }
        if ($withTimeline && $this->model->tableExists('crm_timeline_events')) {
            try {
                $dto['timeline'] = (new \App\Services\Crm\CrmTimelineService())->list($context, 'lead', $leadId);
            } catch (\Throwable $e) {
                $dto['timeline'] = array();
            }
        }
        return $dto;
    }

    public function updateStatus(array $context, int $id, array $payload): array
    {
        $this->access->assertCan($context, 'leads.edit');
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Lead not found.');
        }
        $status = trim((string) ($payload['status'] ?? ''));
        if ($status === '') {
            throw new \InvalidArgumentException('Status is required.');
        }
        // Normalize legacy spelling
        if (strcasecmp($status, 'Need Assessment') === 0) {
            $status = 'Needs Assessment';
        }
        $this->assertAllowedLeadStatusTransition($row, $status);
        $update = array(
            'status' => $status,
            'updated_by' => $this->model->userId($context),
        );
        if (!empty($payload['qualification_status'])) {
            $update['qualification_status'] = (string) $payload['qualification_status'];
        }
        if (!empty($payload['contact_status']) && $this->model->db()->fieldExists('contact_status', 'sales_leads')) {
            $update['contact_status'] = \App\Services\Crm\CrmOpportunityLifecycle::normalizeContactStatus($payload['contact_status']);
        } elseif ($this->model->db()->fieldExists('contact_status', 'sales_leads')) {
            $update['contact_status'] = \App\Services\Crm\CrmOpportunityLifecycle::inferContactStatus(array_merge($row, $update));
        }
        $this->model->db()->table('sales_leads')->where('id', $id)->update($update);
        $this->audit->log($context, 'lead', $id, 'status', $row, $update);
        try {
            (new \App\Services\Crm\CrmTimelineService())->add(
                $context,
                'lead',
                $id,
                'stage',
                'Stage → ' . $status
            );
        } catch (\Throwable $e) {
        }
        $fresh = $this->find($context, $id);
        $dto = $this->toInquiry($fresh ?: array_merge($row, $update));
        return $this->enrichCrmLeadDto($context, $dto, false);
    }

    protected function leadWorkingStatuses(): array
    {
        return array(
            'New',
            'Assigned',
            'Contacted',
            'Needs Assessment',
            'Demo Scheduled',
            'Demo Completed',
            'Qualified',
        );
    }

    protected function leadStatusIndex(string $status): int
    {
        $norm = strtolower(trim($status));
        if ($norm === 'need assessment') {
            $norm = 'needs assessment';
        }
        foreach ($this->leadWorkingStatuses() as $i => $st) {
            if (strtolower($st) === $norm) {
                return (int) $i;
            }
        }
        return -1;
    }

    protected function leadRowIsQualified(array $row): bool
    {
        $qs = (string) ($row['qualification_status'] ?? '');
        $st = (string) ($row['status'] ?? '');
        if (stripos($qs, 'Qualified') !== false || stripos($st, 'Qualified') !== false) {
            return true;
        }
        return false;
    }

    protected function assertAllowedLeadStatusTransition(array $row, string $to): void
    {
        $from = trim((string) ($row['status'] ?? 'New'));
        if (strcasecmp($from, 'Need Assessment') === 0) {
            $from = 'Needs Assessment';
        }
        if (strcasecmp($from, $to) === 0) {
            return;
        }
        if (preg_match('/converted/i', $to)) {
            throw new \InvalidArgumentException('Converted is set when a CRM Opportunity is created — it cannot be set from the board.');
        }
        if (preg_match('/unqualified|nurture|not interested/i', $to)) {
            return;
        }
        if (preg_match('/^qualified$/i', $to)) {
            if (!$this->leadRowIsQualified($row)) {
                throw new \InvalidArgumentException('Qualify this lead before moving it to Qualified.');
            }
            return;
        }
        $fromIdx = $this->leadStatusIndex($from);
        $toIdx = $this->leadStatusIndex($to);
        if ($toIdx < 0) {
            return;
        }
        if ($fromIdx < 0) {
            return;
        }
        $delta = $toIdx - $fromIdx;
        if ($fromIdx <= 1 && $toIdx === 2) {
            return;
        }
        if ($delta > 1) {
            throw new \InvalidArgumentException('Leads must move one status at a time. Next allowed status is ' . $this->leadWorkingStatuses()[$fromIdx + 1] . '.');
        }
        if ($delta < -1) {
            throw new \InvalidArgumentException('Leads can only move back one status at a time.');
        }
    }

    public function find(array $context, int $id): ?array
    {
        if ($id <= 0 || !$this->model->tableExists('sales_leads')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_leads')->where('id', $id);
        $this->model->applyTenant($builder, $context);
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    public function findByRef(array $context, $id): ?array
    {
        if (!$this->model->tableExists('sales_leads')) {
            return null;
        }
        $raw = trim((string) $id);
        if ($raw === '') {
            return null;
        }
        if (strpos($raw, ' · ') !== false) {
            $raw = trim(explode(' · ', $raw)[0]);
        }
        $builder = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($builder, $context);
        if (is_numeric($raw) && strpos($raw, '-') === false) {
            $builder->where('id', (int) $raw);
        } else {
            $builder->groupStart()->where('lead_no', $raw)->orWhere('id', (int) $raw)->groupEnd();
        }
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    protected function applyOriginFilter($builder, array $filters): void
    {
        $origin = strtolower(trim((string) ($filters['origin_module'] ?? $filters['origin'] ?? '')));
        $workspace = strtolower(trim((string) ($filters['workspace'] ?? '')));
        if ($origin === '' && $workspace !== '') {
            $origin = $workspace;
        }
        // Default for Sales inquiries list: sales-origin only (CRM leads stay in CRM until handoff creates a new inquiry)
        if ($origin === '' || $origin === 'sales') {
            if ($this->leadHasColumn('origin_module')) {
                $builder->groupStart()
                    ->where('origin_module', 'sales')
                    ->orWhere('origin_module', null)
                    ->orWhere('origin_module', '')
                ->groupEnd();
            } elseif ($this->leadHasColumn('sub_source')) {
                $builder->groupStart()
                    ->where('sub_source !=', 'crm_workspace')
                    ->orWhere('sub_source', null)
                    ->orWhere('sub_source', '')
                    ->orWhere('sub_source', 'sales_workspace')
                ->groupEnd();
                $builder->where('sub_source !=', 'crm_sent');
            }
            return;
        }
        if ($origin === 'crm') {
            if ($this->leadHasColumn('origin_module')) {
                $builder->where('origin_module', 'crm');
            } elseif ($this->leadHasColumn('sub_source')) {
                $builder->groupStart()
                    ->where('sub_source', 'crm_workspace')
                    ->orWhere('sub_source', 'crm_sent')
                ->groupEnd();
            }
        }
    }

    protected function isCrmOrigin(array $row): bool
    {
        return $this->resolveOrigin($row) === 'crm';
    }

    protected function isCrmOnlyLead(array $row): bool
    {
        return $this->isCrmOrigin($row) && !$this->isHandedToSales($row);
    }

    protected function isHandedToSales(array $row): bool
    {
        if (!empty($row['handed_to_sales_at'])) {
            return true;
        }
        if (!empty($row['sales_inquiry_lead_id'])) {
            return true;
        }
        if (strcasecmp((string) ($row['qualification_status'] ?? ''), 'HandedToSales') === 0) {
            return true;
        }
        if (strcasecmp((string) ($row['status'] ?? ''), 'Sent to Sales') === 0) {
            return true;
        }
        if (strcasecmp((string) ($row['sub_source'] ?? ''), 'crm_sent') === 0) {
            return true;
        }
        return false;
    }

    protected function resolveCrmOpportunityRef(array $row): ?string
    {
        $oid = (int) ($row['crm_opportunity_id'] ?? 0);
        if ($oid <= 0 || !$this->model->tableExists('crm_opportunities')) {
            return null;
        }
        $opp = $this->model->db()->table('crm_opportunities')->select('opp_no')->where('id', $oid)->get()->getRowArray();
        return $opp ? (string) $opp['opp_no'] : (string) $oid;
    }

    protected function resolveOrigin(array $row): string
    {
        if (!empty($row['origin_module'])) {
            return strtolower((string) $row['origin_module']) === 'crm' ? 'crm' : 'sales';
        }
        $sub = strtolower((string) ($row['sub_source'] ?? ''));
        if ($sub === 'crm_workspace' || $sub === 'crm_sent') {
            return 'crm';
        }
        return 'sales';
    }

    protected function leadHasColumn(string $column): bool
    {
        if ($this->leadColumnCache === null) {
            $this->leadColumnCache = $this->loadLeadColumns();
        }
        return !empty($this->leadColumnCache[strtolower($column)]);
    }

    protected function loadLeadColumns(): array
    {
        $cols = array();
        try {
            if ($this->model->tableExists('sales_leads')) {
                foreach ($this->model->db()->query('SHOW COLUMNS FROM `sales_leads`')->getResultArray() as $c) {
                    $cols[strtolower((string) $c['Field'])] = true;
                }
            }
        } catch (\Throwable $e) {
            $cols = array();
        }
        return $cols;
    }

    protected function ensureCrmLeadColumns(): void
    {
        static $done = false;
        if ($done || !$this->model->tableExists('sales_leads')) {
            return;
        }
        $done = true;
        $this->leadColumnCache = $this->loadLeadColumns();
        $alters = array(
            'origin_module' => "ALTER TABLE `sales_leads` ADD COLUMN `origin_module` VARCHAR(20) NOT NULL DEFAULT 'sales'",
            'handed_to_sales_at' => "ALTER TABLE `sales_leads` ADD COLUMN `handed_to_sales_at` DATETIME NULL",
            'handed_to_sales_by' => "ALTER TABLE `sales_leads` ADD COLUMN `handed_to_sales_by` INT UNSIGNED NULL",
            'sales_inquiry_lead_id' => "ALTER TABLE `sales_leads` ADD COLUMN `sales_inquiry_lead_id` INT UNSIGNED NULL",
            'contacted_by' => "ALTER TABLE `sales_leads` ADD COLUMN `contacted_by` INT UNSIGNED NULL DEFAULT NULL",
            'contacted_at' => "ALTER TABLE `sales_leads` ADD COLUMN `contacted_at` DATETIME NULL DEFAULT NULL",
            'company_type' => "ALTER TABLE `sales_leads` ADD COLUMN `company_type` VARCHAR(80) NULL",
        );
        foreach ($alters as $col => $sql) {
            if (empty($this->leadColumnCache[strtolower($col)])) {
                try {
                    $this->model->db()->query($sql);
                } catch (\Throwable $e) {
                    // Column may already exist under race; continue
                }
            }
        }
        $this->leadColumnCache = $this->loadLeadColumns();
    }

    protected function ensureFactorTenantColumns(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            (new SalesFactorTenantScopeService($this->model->db()))->ensure();
            $this->leadColumnCache = null;
        } catch (\Throwable $e) {
        }
    }

    /** @var array|null */
    protected $leadColumnCache = null;

    protected function defaultTypeId(array $context): int
    {
        if (!$this->model->tableExists('sales_types')) {
            return 1;
        }
        $row = $this->model->db()->table('sales_types')
            ->where('company_id', max(1, $this->model->companyId($context)))
            ->orderBy('is_default', 'DESC')
            ->get()
            ->getRowArray();
        return (int) ($row['id'] ?? 1);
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
