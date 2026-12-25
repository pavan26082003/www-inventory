<?php

namespace App\Services\Crm\Social;

use App\Models\Crm\CrmInboundAttributionQueueModel;
use App\Models\Sales\SalesBaseModel;
use App\Services\ERP\FactorBranchId;
use App\Services\Sales\SalesFactorOwnershipService;
use App\Services\Sales\SalesLeadService;

/**
 * Brand-level Unattributed Enquiry Inbox.
 * Does not alter SalesAccessService::can() wildcards.
 * PHP 7.4 compatible.
 */
class CrmInboundAttributionService
{
    /** @var CrmInboundAttributionQueueModel */
    protected $queue;
    /** @var SalesBaseModel */
    protected $dbModel;

    public function __construct()
    {
        $this->queue = new CrmInboundAttributionQueueModel();
        $this->dbModel = new SalesBaseModel();
    }

    public function assertReady(): void
    {
        if (!$this->queue->isReady() || !$this->dbModel->tableExists('crm_inbound_attribution_audit')) {
            throw new \RuntimeException(
                'Unattributed enquiry schema is not installed (crm_inbound_attribution_queue / audit missing).',
                503
            );
        }
    }

    /**
     * Dedicated inbox gate — Owners via Factor Owner policy; non-Owners need exact permission keys.
     * sales.* / crm.* wildcards alone do NOT grant access.
     */
    public function assertInboxAccess(array $context, string $action = 'view'): void
    {
        if (empty($context['can_access'])) {
            throw new \RuntimeException('Sales & CRM access is required.', 403);
        }
        $userId = (int) ($context['user_id'] ?? $context['external_user_id'] ?? $context['factor_user_id'] ?? 0);
        if ($userId <= 0) {
            throw new \RuntimeException('Authenticated Factor identity is required.', 401);
        }
        $brand = strtoupper(trim((string) ($context['factor_brand_id'] ?? $context['brand_code'] ?? '')));
        if ($brand === '') {
            throw new \RuntimeException('Authorized Factor brand is required.', 403);
        }
        $modules = isset($context['modules']) && is_array($context['modules']) ? $context['modules'] : array();
        if (empty($modules['crm']) && empty($modules['sales']) && empty($context['is_admin'])) {
            throw new \RuntimeException('CRM module is not enabled for this session.', 403);
        }

        $action = strtolower(trim($action));
        $permMap = array(
            'view' => 'crm.attribution.view',
            'assign' => 'crm.attribution.assign',
            'reject' => 'crm.attribution.reject',
            'merge' => 'crm.attribution.merge',
            'audit' => 'crm.attribution.audit',
        );
        if (!isset($permMap[$action])) {
            throw new \InvalidArgumentException('Unknown attribution action.');
        }

        if ($this->isFactorBrandOwner($context)) {
            return;
        }

        if (!$this->hasBrandWideEligibility($context, $brand)) {
            throw new \RuntimeException('Brand-wide Unattributed Enquiry access is not authorized for this user.', 403);
        }

        $need = $permMap[$action];
        $perms = isset($context['permissions']) && is_array($context['permissions'])
            ? array_map('strtolower', $context['permissions'])
            : array();
        // Exact match only — ignore sales.* / crm.* wildcards for this feature.
        if (!in_array(strtolower($need), $perms, true)) {
            throw new \RuntimeException('You are not authorized for the Unattributed Enquiry Inbox.', 403);
        }
    }

    public function canSeeNav(array $context): bool
    {
        try {
            $this->assertInboxAccess($context, 'view');
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Enqueue from verified Instagram webhook fail-closed path. No auth gate (system ingest).
     */
    public function enqueueFromWebhook(array $connection, array $piece, array $contact, int $webhookEventId = 0): ?array
    {
        $this->assertReady();
        $kind = strtolower(trim((string) ($piece['kind'] ?? '')));
        if ($kind !== 'message' && $kind !== 'comment') {
            return null;
        }
        $connectionId = (int) ($connection['id'] ?? 0);
        $externalAccount = trim((string) ($connection['external_account_id'] ?? ''));
        $eventId = trim((string) ($piece['event_id'] ?? ''));
        if ($connectionId <= 0 || $externalAccount === '' || $eventId === '') {
            return null;
        }
        $ctx = array(
            'company_id' => (int) ($connection['company_id'] ?? 0),
            'brand_id' => (int) ($connection['brand_id'] ?? 0),
        );
        $factorBrand = $this->dbModel->factorBrandId($ctx);
        if ($factorBrand === '') {
            return null;
        }
        $existing = $this->queue->findExisting($factorBrand, $connectionId, $eventId);
        if ($existing) {
            return $existing;
        }
        $handle = trim((string) ($contact['handle'] ?? $contact['username'] ?? $contact['name'] ?? ''));
        $name = trim((string) ($contact['name'] ?? $handle));
        $fromId = trim((string) ($contact['from_id'] ?? $contact['external_contact_id'] ?? ''));
        $snippet = mb_substr(trim((string) ($contact['text'] ?? $contact['snippet'] ?? '')), 0, 500);
        $now = date('Y-m-d H:i:s');
        $row = array(
            'company_id' => (int) $ctx['company_id'],
            'brand_id' => (int) $ctx['brand_id'],
            'factor_brand_id' => $factorBrand,
            'provider_key' => 'instagram',
            'social_connection_id' => $connectionId,
            'external_account_id' => mb_substr($externalAccount, 0, 80),
            'external_event_id' => mb_substr($eventId, 0, 120),
            'event_type' => mb_substr((string) ($piece['event_type'] ?? ('instagram_' . $kind)), 0, 80),
            'event_kind' => $kind,
            'webhook_event_id' => $webhookEventId > 0 ? $webhookEventId : null,
            'eligibility' => 'enquiry_candidate',
            'attribution_status' => 'pending',
            'attribution_reason' => 'missing_campaign_branch_mapping',
            'contact_name' => $name !== '' ? mb_substr($name, 0, 160) : null,
            'contact_handle' => $handle !== '' ? mb_substr($handle, 0, 160) : null,
            'external_contact_id' => $fromId !== '' ? mb_substr($fromId, 0, 120) : null,
            'snippet' => $snippet !== '' ? $snippet : null,
            'received_at' => $now,
            'created_at' => $now,
        );
        try {
            $this->dbModel->db()->table('crm_inbound_attribution_queue')->insert($row);
            $id = (int) $this->dbModel->db()->insertID();
            if ($id <= 0) {
                $existingAfter = $this->queue->findExisting($factorBrand, $connectionId, $eventId);
                if ($existingAfter) {
                    return $existingAfter;
                }
                throw new \RuntimeException('Unattributed enquiry queue insert returned no id.');
            }
            $this->writeAudit($id, $row['company_id'], $row['brand_id'], $factorBrand, 'enqueued', null, 'pending', 0, array(
                'provider' => 'instagram',
                'event_id' => $eventId,
            ));
            return $this->queue->findExisting($factorBrand, $connectionId, $eventId);
        } catch (\Throwable $e) {
            // Idempotent recovery: unique key collision means the row already exists.
            $existingAfter = $this->queue->findExisting($factorBrand, $connectionId, $eventId);
            if ($existingAfter) {
                return $existingAfter;
            }
            if (function_exists('log_message')) {
                log_message('error', 'CrmInboundAttribution enqueue failed: ' . $e->getMessage());
            }
            throw $e;
        }
    }

    public function summary(array $context): array
    {
        $this->assertReady();
        $this->assertInboxAccess($context, 'view');
        $statuses = array('pending', 'assigned', 'rejected', 'merged');
        $out = array();
        foreach ($statuses as $st) {
            $b = $this->dbModel->db()->table('crm_inbound_attribution_queue');
            $this->queue->applyBrandTenant($b, $context);
            $b->where('attribution_status', $st);
            $out[$st] = (int) $b->countAllResults();
        }
        $out['total'] = array_sum($out);
        return $out;
    }

    public function list(array $context, array $filters = array()): array
    {
        $this->assertReady();
        $this->assertInboxAccess($context, 'view');
        $b = $this->dbModel->db()->table('crm_inbound_attribution_queue');
        $this->queue->applyBrandTenant($b, $context);
        if (!empty($filters['status']) && strcasecmp((string) $filters['status'], 'all') !== 0) {
            $b->where('attribution_status', strtolower(trim((string) $filters['status'])));
        }
        if (!empty($filters['provider'])) {
            $b->where('provider_key', strtolower(trim((string) $filters['provider'])));
        }
        if (!empty($filters['event_kind'])) {
            $b->where('event_kind', strtolower(trim((string) $filters['event_kind'])));
        }
        if (!empty($filters['social_connection_id'])) {
            $b->where('social_connection_id', (int) $filters['social_connection_id']);
        }
        if (!empty($filters['date_from'])) {
            $b->where('received_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $b->where('received_at <=', $filters['date_to'] . ' 23:59:59');
        }
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $b->groupStart()
                ->like('contact_name', $q)
                ->orLike('contact_handle', $q)
                ->orLike('snippet', $q)
                ->orLike('external_event_id', $q)
                ->groupEnd();
        }
        $page = max(1, (int) ($filters['page'] ?? 1));
        $per = max(1, min(100, (int) ($filters['per_page'] ?? 50)));
        $total = (clone $b)->countAllResults(false);
        $b->orderBy('received_at', 'DESC')->orderBy('id', 'DESC');
        $b->limit($per, ($page - 1) * $per);
        $items = $b->get()->getResultArray();
        return array(
            'items' => array_map(array($this, 'publicRow'), $items),
            'total' => $total,
            'page' => $page,
            'per_page' => $per,
            'can_access' => true,
        );
    }

    public function get(array $context, $id): array
    {
        $this->assertReady();
        $this->assertInboxAccess($context, 'view');
        $row = $this->queue->findByIdForBrand($context, (int) $id);
        if (!$row) {
            throw new \InvalidArgumentException('Enquiry not found.');
        }
        $out = $this->publicRow($row);
        $out['audit'] = array();
        $out['audit_available'] = false;
        try {
            $this->assertInboxAccess($context, 'audit');
            $out['audit'] = $this->auditList($context, (int) $row['id'], false);
            $out['audit_available'] = true;
        } catch (\Throwable $e) {
            // View-only callers must not receive protected audit history.
            $out['audit'] = array();
            $out['audit_available'] = false;
        }
        return $out;
    }

    public function eligibleBranches(array $context, $id): array
    {
        $this->assertReady();
        $this->assertInboxAccess($context, 'assign');
        $row = $this->queue->findByIdForBrand($context, (int) $id);
        if (!$row) {
            throw new \InvalidArgumentException('Enquiry not found.');
        }
        $brand = strtoupper(trim((string) ($context['factor_brand_id'] ?? '')));
        $userId = (int) ($context['user_id'] ?? 0);
        $listed = (new \App\Services\Sales\SalesFactorApiClient())->listBranches($userId, $brand);
        $branches = array();
        $seen = array();
        $addBranch = function ($id, $name) use (&$branches, &$seen) {
            $idBh = FactorBranchId::normalize($id);
            if ($idBh === '' || isset($seen[$idBh])) {
                return;
            }
            $seen[$idBh] = true;
            $branches[] = array(
                'id' => $idBh,
                'name' => trim((string) $name) !== '' ? trim((string) $name) : $idBh,
            );
        };
        if (!empty($listed['ok']) && is_array($listed['branches'] ?? null)) {
            foreach ($listed['branches'] as $b) {
                $rawId = is_array($b) ? ($b['id'] ?? $b['branch_id'] ?? '') : $b;
                $rawName = is_array($b) ? (string) ($b['branch_name'] ?? $b['name'] ?? '') : '';
                $addBranch($rawId, $rawName);
            }
        }
        try {
            foreach ((new \App\Services\Sales\SalesFactorApiClient())->listModuleAccess($userId, $brand) as $row) {
                if (!is_array($row) || strtoupper(trim((string) ($row['brand_id'] ?? ''))) !== $brand) {
                    continue;
                }
                $addBranch($row['branch_id'] ?? '', $row['branch_name'] ?? '');
            }
        } catch (\Throwable $e) {
            // Membership branches above still stand when the module door is unavailable.
        }
        return array('items' => $branches, 'factor_brand_id' => $brand);
    }

    public function assign(array $context, $id, array $payload): array
    {
        $this->assertReady();
        $this->assertInboxAccess($context, 'assign');
        $own = new SalesFactorOwnershipService();
        $dest = $own->destinationFromPayload($payload);
        if ($dest === '') {
            throw new \InvalidArgumentException('Select an authorized destination branch.');
        }
        // Authorize destination before opening the write transaction.
        $resolved = $own->authorizeExplicitDestination($context, $dest);
        $dest = $resolved['factor_branch_id'];
        // Narrow trusted server-side create context for this authorized attribution assign only.
        // Does not mutate the caller's session permissions and does not inject sales.*.
        $createCtx = $resolved['context'];
        $createCtx['permissions'] = array('leads.create', 'leads.view', 'crm.view');
        $createCtx['modules'] = array('crm' => true, 'sales' => true);
        $createCtx['can_access'] = true;
        $createCtx['_attribution_assign_trusted'] = true;

        // Read-only schema assert — no CREATE/ALTER/DROP/backfill on the HTTP path.
        $this->assertLeadCreateSchemaReady();

        $db = $this->dbModel->db();
        $db->transBegin();
        try {
            $locked = $this->lockQueueRow($context, (int) $id);
            if (!$locked) {
                throw new \InvalidArgumentException('Enquiry not found.');
            }
            if (strtolower((string) ($locked['attribution_status'] ?? '')) !== 'pending') {
                $db->transRollback();
                return $this->publicRow($locked);
            }
            $name = trim((string) ($payload['name'] ?? $locked['contact_name'] ?? $locked['contact_handle'] ?? 'Social enquiry'));
            $company = trim((string) ($payload['company'] ?? $name));
            $phone = preg_replace('/\s+/', '', (string) ($payload['phone'] ?? ''));
            $email = trim((string) ($payload['email'] ?? ''));
            $interest = trim((string) ($payload['message'] ?? $payload['product_interest'] ?? $locked['snippet'] ?? ''));
            $leadPayload = array(
                'origin_module' => 'crm',
                'from_social' => 1,
                'name' => $name !== '' ? $name : 'Social enquiry',
                'company' => $company !== '' ? $company : 'Social enquiry',
                'phone' => $phone,
                'email' => $email,
                'product_interest' => $interest,
                'source' => 'Instagram',
                'owner_user_id' => (int) ($context['user_id'] ?? 0),
                'skip_duplicate_check' => true,
                'destination_branch_id' => $dest,
                'factor_branch_id' => $dest,
                // In-transaction: skip optional CRM hooks so they cannot poison commit.
                // Required lead row + lead audit log still run inside create().
                '_skip_crm_side_effects' => true,
                '_skip_schema_ensure' => true,
            );
            $leadSvc = new SalesLeadService();
            $dto = $leadSvc->create($createCtx, $leadPayload);
            $leadId = (int) ($dto['numeric_id'] ?? $dto['id'] ?? 0);
            if ($leadId <= 0) {
                throw new \RuntimeException('Lead creation did not return an id.');
            }
            $now = date('Y-m-d H:i:s');
            $db->table('crm_inbound_attribution_queue')->where('id', (int) $locked['id'])->update(array(
                'attribution_status' => 'assigned',
                'assigned_factor_branch_id' => $dest,
                'assigned_by_user_id' => (int) ($context['user_id'] ?? 0),
                'assigned_at' => $now,
                'resulting_lead_id' => $leadId,
                'updated_at' => $now,
            ));
            $this->writeAudit(
                (int) $locked['id'],
                (int) $locked['company_id'],
                (int) $locked['brand_id'],
                (string) $locked['factor_brand_id'],
                'assigned',
                'pending',
                'assigned',
                (int) ($context['user_id'] ?? 0),
                array('lead_id' => $leadId, 'branch' => $dest)
            );
            if (!empty($locked['webhook_event_id']) && $this->dbModel->tableExists('crm_social_webhook_events')) {
                $db->table('crm_social_webhook_events')->where('id', (int) $locked['webhook_event_id'])->update(array(
                    'processing_status' => 'processed',
                    'processed_at' => $now,
                ));
            }
            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new \RuntimeException('Attribution assign transaction failed before commit.');
            }
            $db->transCommit();
            // Optional CRM effects after commit — failures must not undo the lead.
            $leadSvc->runDeferredCrmCreateSideEffects($createCtx, $leadId, $leadPayload);
            $fresh = $this->queue->findByIdForBrand($context, (int) $locked['id']);
            $out = $this->publicRow($fresh ?: $locked);
            try {
                $out['lead'] = $leadSvc->get($createCtx, $leadId);
            } catch (\Throwable $e) {
                $out['lead'] = $dto;
            }
            return $out;
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $ignore) {
            }
            throw $e;
        }
    }

    public function reject(array $context, $id, array $payload): array
    {
        $this->assertReady();
        $this->assertInboxAccess($context, 'reject');
        $reason = trim((string) ($payload['reason'] ?? $payload['reject_reason'] ?? ''));
        if ($reason === '') {
            throw new \InvalidArgumentException('A rejection reason is required.');
        }
        $db = $this->dbModel->db();
        $db->transBegin();
        try {
            $locked = $this->lockQueueRow($context, (int) $id);
            if (!$locked) {
                throw new \InvalidArgumentException('Enquiry not found.');
            }
            if (strtolower((string) ($locked['attribution_status'] ?? '')) !== 'pending') {
                $db->transRollback();
                return $this->publicRow($locked);
            }
            $now = date('Y-m-d H:i:s');
            $db->table('crm_inbound_attribution_queue')->where('id', (int) $locked['id'])->update(array(
                'attribution_status' => 'rejected',
                'rejected_by_user_id' => (int) ($context['user_id'] ?? 0),
                'rejected_at' => $now,
                'reject_reason' => mb_substr($reason, 0, 255),
                'updated_at' => $now,
            ));
            $this->writeAudit(
                (int) $locked['id'],
                (int) $locked['company_id'],
                (int) $locked['brand_id'],
                (string) $locked['factor_brand_id'],
                'rejected',
                'pending',
                'rejected',
                (int) ($context['user_id'] ?? 0),
                array('reason' => $reason)
            );
            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new \RuntimeException('Attribution reject transaction failed before commit.');
            }
            $db->transCommit();
            return $this->publicRow($this->queue->findByIdForBrand($context, (int) $locked['id']) ?: $locked);
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $ignore) {
            }
            throw $e;
        }
    }

    public function merge(array $context, $id, array $payload): array
    {
        $this->assertReady();
        $this->assertInboxAccess($context, 'merge');
        $leadId = (int) ($payload['lead_id'] ?? $payload['merged_lead_id'] ?? 0);
        if ($leadId <= 0) {
            throw new \InvalidArgumentException('Select an existing CRM lead to merge into.');
        }
        $own = new SalesFactorOwnershipService();
        $parent = $own->loadAuthorizedParent($this->dbModel, $context, 'sales_leads', $leadId);
        $parentBrand = strtoupper(trim((string) ($parent['factor_brand_id'] ?? '')));
        $ctxBrand = strtoupper(trim((string) ($context['factor_brand_id'] ?? '')));
        if ($parentBrand === '' || strcasecmp($parentBrand, $ctxBrand) !== 0) {
            throw new \RuntimeException('Target lead belongs to another Factor brand.', 403);
        }
        $parentBranch = FactorBranchId::normalize($parent['factor_branch_id'] ?? '');
        if ($parentBranch === '') {
            throw new \InvalidArgumentException('Target lead has no Factor branch ownership.');
        }
        // Reviewer must be Factor-authorized for the lead's existing branch (do not rewrite it).
        $own->authorizeExplicitDestination($context, $parentBranch);

        $db = $this->dbModel->db();
        $db->transBegin();
        try {
            $locked = $this->lockQueueRow($context, (int) $id);
            if (!$locked) {
                throw new \InvalidArgumentException('Enquiry not found.');
            }
            if (strtolower((string) ($locked['attribution_status'] ?? '')) !== 'pending') {
                $db->transRollback();
                return $this->publicRow($locked);
            }
            $now = date('Y-m-d H:i:s');
            $db->table('crm_inbound_attribution_queue')->where('id', (int) $locked['id'])->update(array(
                'attribution_status' => 'merged',
                'merged_lead_id' => $leadId,
                'resulting_lead_id' => $leadId,
                'assigned_factor_branch_id' => $parentBranch,
                'assigned_by_user_id' => (int) ($context['user_id'] ?? 0),
                'assigned_at' => $now,
                'updated_at' => $now,
            ));
            $this->writeAudit(
                (int) $locked['id'],
                (int) $locked['company_id'],
                (int) $locked['brand_id'],
                (string) $locked['factor_brand_id'],
                'merged',
                'pending',
                'merged',
                (int) ($context['user_id'] ?? 0),
                array(
                    'lead_id' => $leadId,
                    'preserved_branch' => $parentBranch,
                )
            );
            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new \RuntimeException('Attribution merge transaction failed before commit.');
            }
            $db->transCommit();
            $fresh = $this->queue->findByIdForBrand($context, (int) $locked['id']);
            $out = $this->publicRow($fresh ?: $locked);
            $out['merged_lead_branch'] = $parentBranch;
            return $out;
        } catch (\Throwable $e) {
            try {
                $db->transRollback();
            } catch (\Throwable $ignore) {
            }
            throw $e;
        }
    }

    public function audit(array $context, $id): array
    {
        $this->assertReady();
        $this->assertInboxAccess($context, 'audit');
        $row = $this->queue->findByIdForBrand($context, (int) $id);
        if (!$row) {
            throw new \InvalidArgumentException('Enquiry not found.');
        }
        return array('items' => $this->auditList($context, (int) $row['id'], false));
    }

    /**
     * Read-only readiness check for attribution lead create.
     * Never runs CREATE/ALTER/DROP/backfill — offline migrations own schema.
     */
    protected function assertLeadCreateSchemaReady(): void
    {
        if (!$this->dbModel->tableExists('sales_leads')) {
            throw new \RuntimeException('Lead schema is not available (sales_leads missing).', 503);
        }
        $required = array('factor_brand_id', 'factor_branch_id', 'origin_module', 'company_name', 'name');
        $missing = array();
        foreach ($required as $col) {
            if (!$this->dbModel->db()->fieldExists($col, 'sales_leads')) {
                $missing[] = $col;
            }
        }
        if ($missing) {
            throw new \RuntimeException(
                'Lead schema is incomplete for attribution assign (missing: ' . implode(', ', $missing) . '). Apply approved offline migrations.',
                503
            );
        }
    }

    protected function lockQueueRow(array $context, int $id): ?array
    {
        $brand = strtoupper(trim((string) ($context['factor_brand_id'] ?? '')));
        $companyId = $this->queue->companyId($context);
        $brandId = $this->queue->brandId($context);
        $sql = 'SELECT * FROM crm_inbound_attribution_queue WHERE id = ? AND factor_brand_id = ?';
        $binds = array($id, $brand);
        if ($companyId > 0) {
            $sql .= ' AND company_id = ?';
            $binds[] = $companyId;
        }
        if ($brandId > 0) {
            $sql .= ' AND brand_id = ?';
            $binds[] = $brandId;
        }
        $sql .= ' LIMIT 1 FOR UPDATE';
        return $this->dbModel->db()->query($sql, $binds)->getRowArray() ?: null;
    }

    protected function auditList(array $context, int $queueId, bool $limited): array
    {
        if (!$this->dbModel->tableExists('crm_inbound_attribution_audit')) {
            return array();
        }
        $b = $this->dbModel->db()->table('crm_inbound_attribution_audit');
        $b->where('queue_id', $queueId);
        $brand = strtoupper(trim((string) ($context['factor_brand_id'] ?? '')));
        if ($brand !== '') {
            $b->where('factor_brand_id', $brand);
        }
        $b->orderBy('id', 'ASC');
        if ($limited) {
            $b->limit(20);
        }
        return $b->get()->getResultArray();
    }

    protected function writeAudit(
        int $queueId,
        int $companyId,
        int $brandId,
        string $factorBrand,
        string $action,
        $from,
        $to,
        int $actor,
        array $detail = array()
    ): void {
        if (!$this->dbModel->tableExists('crm_inbound_attribution_audit') || $queueId <= 0) {
            return;
        }
        $this->dbModel->db()->table('crm_inbound_attribution_audit')->insert(array(
            'queue_id' => $queueId,
            'company_id' => $companyId,
            'brand_id' => $brandId,
            'factor_brand_id' => strtoupper($factorBrand),
            'action' => mb_substr($action, 0, 40),
            'from_status' => $from,
            'to_status' => $to,
            'actor_user_id' => $actor > 0 ? $actor : null,
            'detail_json' => $detail ? mb_substr(json_encode($detail), 0, 4000) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function publicRow(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'provider' => (string) ($row['provider_key'] ?? ''),
            'provider_key' => (string) ($row['provider_key'] ?? ''),
            'social_connection_id' => (int) ($row['social_connection_id'] ?? 0),
            'external_account_id' => (string) ($row['external_account_id'] ?? ''),
            'external_event_id' => (string) ($row['external_event_id'] ?? ''),
            'event_type' => (string) ($row['event_type'] ?? ''),
            'event_kind' => (string) ($row['event_kind'] ?? ''),
            'eligibility' => (string) ($row['eligibility'] ?? ''),
            'status' => (string) ($row['attribution_status'] ?? ''),
            'attribution_status' => (string) ($row['attribution_status'] ?? ''),
            'attribution_reason' => (string) ($row['attribution_reason'] ?? ''),
            'contact_name' => (string) ($row['contact_name'] ?? ''),
            'contact_handle' => (string) ($row['contact_handle'] ?? ''),
            'snippet' => (string) ($row['snippet'] ?? ''),
            'received_at' => (string) ($row['received_at'] ?? ''),
            'factor_brand_id' => (string) ($row['factor_brand_id'] ?? ''),
            'assigned_factor_branch_id' => (string) ($row['assigned_factor_branch_id'] ?? ''),
            'assigned_by_user_id' => (int) ($row['assigned_by_user_id'] ?? 0),
            'assigned_at' => (string) ($row['assigned_at'] ?? ''),
            'reject_reason' => (string) ($row['reject_reason'] ?? ''),
            'resulting_lead_id' => (int) ($row['resulting_lead_id'] ?? 0),
            'merged_lead_id' => (int) ($row['merged_lead_id'] ?? 0),
            'webhook_event_id' => (int) ($row['webhook_event_id'] ?? 0),
        );
    }

    protected function isFactorBrandOwner(array $context): bool
    {
        $roles = isset($context['roles']) && is_array($context['roles']) ? $context['roles'] : array();
        foreach ($roles as $role) {
            if (!is_array($role)) {
                continue;
            }
            $code = strtolower(trim((string) ($role['code'] ?? '')));
            $source = strtolower(trim((string) ($role['source'] ?? '')));
            if ($code === 'owner' && $source === 'factor_owner') {
                return true;
            }
        }
        $userId = (int) ($context['user_id'] ?? 0);
        $brand = strtoupper(trim((string) ($context['factor_brand_id'] ?? '')));
        if ($userId <= 0 || $brand === '') {
            return false;
        }
        $branch = FactorBranchId::normalize($context['factor_branch_id'] ?? '');
        if ($branch === '') {
            $branch = FactorBranchId::normalize($context['factor_auth_branch_id'] ?? '');
        }
        if ($branch === '') {
            $listed = (new \App\Services\Sales\SalesFactorApiClient())->listBranches($userId, $brand);
            if (!empty($listed['ok']) && is_array($listed['branches'] ?? null) && $listed['branches']) {
                $first = $listed['branches'][0];
                $branch = FactorBranchId::normalize(is_array($first) ? ($first['id'] ?? $first['branch_id'] ?? '') : $first);
            }
        }
        if ($branch === '') {
            try {
                foreach ((new \App\Services\Sales\SalesFactorApiClient())->listModuleAccess($userId, $brand) as $row) {
                    if (!is_array($row) || strtoupper(trim((string) ($row['brand_id'] ?? ''))) !== $brand) {
                        continue;
                    }
                    $branch = FactorBranchId::normalize($row['branch_id'] ?? '');
                    if ($branch !== '') {
                        break;
                    }
                }
            } catch (\Throwable $e) {
                $branch = '';
            }
        }
        if ($branch === '') {
            return false;
        }
        try {
            $factorApi = new \App\Services\Sales\SalesFactorApiClient();
            $moduleDoor = $factorApi->checkModuleAccess($userId, $brand, 'sales_crm', $branch);
            if (!empty($moduleDoor['allowed']) && $factorApi->isCurrentOwner($userId, $brand)) {
                return true;
            }
        } catch (\Throwable $e) {
            // Fall through to the membership grant door.
        }
        try {
            $decision = (new \App\Services\Sales\SalesFactorApiClient())->authorizeEntry($userId, '', $brand, $branch, 'sales_crm');
            return !empty($decision['allowed']) && !empty($decision['is_current_owner']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Local brand-wide scope plus a company-wide Factor grant.
     * A nonempty branch list is not proof of brand-wide eligibility.
     * An active All-branches membership still qualifies. A user_module_access
     * grant stored as All branches qualifies as well.
     */
    protected function hasBrandWideEligibility(array $context, string $brand): bool
    {
        $scope = strtolower(trim((string) ($context['access_scope'] ?? '')));
        if (!in_array($scope, array('organisation', 'company', 'brand', 'all'), true)) {
            return false;
        }
        $userId = (int) ($context['user_id'] ?? 0);
        if ($userId <= 0 || $brand === '') {
            return false;
        }
        try {
            $membership = (new \App\Services\Sales\SalesFactorApiClient())->checkMembership($userId, $brand, '');
            $membershipBranch = strtolower(trim((string) ($membership['membership_branch_id'] ?? '')));
            $companyWide = in_array($membershipBranch, array('', '0', 'all', 'all branches', 'all_branches', 'company', 'company-wide', 'company_wide'), true);
            if (!empty($membership['belongs']) && $companyWide && strtolower((string) ($membership['access_status'] ?? '')) === 'active') {
                return true;
            }
        } catch (\Throwable $e) {
            // Module-door check below still applies.
        }
        try {
            $door = (new \App\Services\Sales\SalesFactorApiClient())->checkModuleAccess($userId, $brand, 'sales_crm', '');
            return !empty($door['allowed']);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
