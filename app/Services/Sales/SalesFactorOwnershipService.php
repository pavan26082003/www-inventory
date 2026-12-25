<?php

namespace App\Services\Sales;

use App\Services\ERP\FactorBranchId;

/**
 * Create-time Factor brand/branch ownership for Sales/CRM operational records.
 *
 * Does not replace SalesContextService (read/launch scope) or Factor auth.
 * Prevents silent factor_auth_branch_id stamping under All Branches.
 * PHP 7.4 compatible.
 */
class SalesFactorOwnershipService
{
    /** Tables that are branch-owned operational records (must receive a concrete BH…). */
    protected static $operationalTables = array(
        'sales_leads',
        'sales_deals',
        'sales_quotes',
        'sales_proformas',
        'sales_orders',
        'sales_invoices',
        'sales_payments',
        'sales_accounts',
        'sales_contacts',
        'sales_activities',
        'sales_follow_ups',
        'sales_notes',
        'sales_returns',
        'sales_deliveries',
        'crm_opportunities',
        'crm_sales_handoffs',
        'crm_campaigns',
        'crm_campaign_channels',
        'crm_campaign_tracking_links',
        'crm_field_assignments',
        'crm_communications',
        'crm_follow_ups',
        'crm_expense_claims',
        'crm_field_expense_claims',
    );

    /** Brand-shared / master config — stamp brand only; never force a branch. */
    protected static $sharedTables = array(
        'sales_products',
        'sales_price_books',
        'sales_price_book_items',
        'sales_email_templates',
        'sales_email_mailboxes',
        'sales_document_themes',
        'sales_document_templates',
        'sales_workspace_layouts',
        'sales_table_column_configs',
        'sales_table_column_prefs',
        'sales_module_settings',
        'sales_approval_rules',
        'sales_custom_fields',
        'crm_lead_sources',
        'crm_integration_connections',
        'crm_social_connections',
        'crm_wati_connections',
    );

    public static function isOperationalTable(string $table): bool
    {
        return in_array($table, self::$operationalTables, true);
    }

    public static function isSharedTable(string $table): bool
    {
        return in_array($table, self::$sharedTables, true);
    }

    /**
     * Resolve Factor brand + concrete branch for a new operational row.
     *
     * Options:
     *   parent           array|null  Parent row with factor_* (preferred for child creates)
     *   payload          array       Create body; only destination branch keys are considered
     *   table            string      Target table (operational vs shared)
     *   shared           bool        Force brand-shared (no branch required)
     *   require_branch   bool        Default true for operational tables
     *
     * @return array{factor_brand_id:string,factor_branch_id:string,context:array}
     */
    public function resolveForCreate(array $context, array $options = array()): array
    {
        $table = (string) ($options['table'] ?? '');
        $shared = !empty($options['shared']) || ($table !== '' && self::isSharedTable($table));
        $requireBranch = array_key_exists('require_branch', $options)
            ? !empty($options['require_branch'])
            : (!$shared && ($table === '' || self::isOperationalTable($table)));

        $brand = strtoupper(trim((string) ($context['factor_brand_id'] ?? $context['brand_code'] ?? '')));
        if ($brand === '') {
            throw new \InvalidArgumentException('Authorized Factor brand is required to create this record.');
        }

        $parent = (isset($options['parent']) && is_array($options['parent'])) ? $options['parent'] : null;
        $payload = (isset($options['payload']) && is_array($options['payload'])) ? $options['payload'] : array();
        $allBranches = $this->isAllBranchesLaunch($context);
        $contextBranch = FactorBranchId::normalize($context['factor_branch_id'] ?? '');

        // Parent inheritance wins for child workflows (after caller loaded parent via authorized access).
        if ($parent) {
            $parentBrand = strtoupper(trim((string) ($parent['factor_brand_id'] ?? '')));
            $parentBranch = FactorBranchId::normalize($parent['factor_branch_id'] ?? '');
            if ($parentBrand !== '' && strcasecmp($parentBrand, $brand) !== 0) {
                throw new \RuntimeException('Parent record belongs to a different Factor brand.', 403);
            }
            if ($parentBranch === '' && $requireBranch) {
                throw new \InvalidArgumentException('Parent record has no Factor branch ownership; cannot create a child record.');
            }
            // Specific-branch launch is not All Branches: parent must match the active branch.
            if (!$allBranches && $contextBranch !== '' && $parentBranch !== ''
                && strcasecmp($contextBranch, $parentBranch) !== 0) {
                throw new \InvalidArgumentException(
                    'Parent record belongs to another Factor branch. Open that branch or All Branches to continue.'
                );
            }
            if ($parentBranch !== '') {
                $this->assertUserMayUseBranch($context, $brand, $parentBranch);
                return $this->pack($context, $brand, $parentBranch);
            }
        }

        if ($shared || !$requireBranch) {
            return $this->pack($context, $brand, '');
        }

        // Concrete BH already on context = specific-branch launch OR caller-merged parent.
        // Phase 2 All Branches leaves factor_branch_id empty — never invent from auth/session.
        if ($contextBranch !== '') {
            // Client payload cannot override an already-resolved launch/parent branch.
            $this->assertUserMayUseBranch($context, $brand, $contextBranch);
            return $this->pack($context, $brand, $contextBranch);
        }

        // All Branches independent create: destination must be explicit and authorized.
        $destination = $this->destinationBranchFromPayload($payload);
        if ($destination === '') {
            throw new \InvalidArgumentException('Select an authorized branch before creating this record.');
        }
        $this->assertUserMayUseBranch($context, $brand, $destination);
        return $this->pack($context, $brand, $destination);
    }

    /**
     * Merge parent ownership into a stamp context (caller must have authorized parent access).
     */
    public function inheritFromParent(array $context, array $parent): array
    {
        $resolved = $this->resolveForCreate($context, array(
            'parent' => $parent,
            'require_branch' => true,
            'table' => '',
        ));
        return $resolved['context'];
    }

    /**
     * Stamp a row for create. Shared tables get brand only.
     */
    public function stampRow(array $row, array $context, string $table = '', array $options = array()): array
    {
        $options['table'] = $table !== '' ? $table : (string) ($options['table'] ?? '');
        $resolved = $this->resolveForCreate($context, $options);
        if ($resolved['factor_brand_id'] !== '') {
            $row['factor_brand_id'] = $resolved['factor_brand_id'];
        }
        if ($resolved['factor_branch_id'] !== '') {
            $row['factor_branch_id'] = $resolved['factor_branch_id'];
        } elseif (!empty($options['shared']) || self::isSharedTable($options['table'])) {
            // Brand-shared: do not invent a branch.
            unset($row['factor_branch_id']);
        }
        return $row;
    }

    /**
     * Strip ownership fields from update payloads so edits cannot retarget another branch.
     */
    public function stripOwnershipFromUpdate(array $data): array
    {
        unset(
            $data['factor_brand_id'],
            $data['factor_branch_id'],
            $data['brand_code'],
            $data['branch_code']
        );
        return $data;
    }

    /**
     * Load parent by id under authorized tenant read scope; reject missing/unauthorized.
     *
     * Brand-wide retry is only for All Branches launches. A Corporate-scoped request
     * does not become All Branches merely because the user is also authorized for Main.
     *
     * @param \App\Models\Sales\SalesBaseModel $model
     */
    public function loadAuthorizedParent($model, array $context, string $table, int $id): array
    {
        if ($id <= 0 || !$model->tableExists($table)) {
            throw new \InvalidArgumentException('Related record not found.');
        }
        $builder = $model->db()->table($table);
        $model->applyTenant($builder, $context);
        $builder->where('id', $id);
        $row = $builder->get()->getRowArray();
        if (!$row && $this->isAllBranchesLaunch($context)) {
            // All Branches only: read brand-wide so inheritance can resolve a concrete BH.
            $allCtx = $context;
            $allCtx['factor_branch_id'] = '';
            $allCtx['branch_scope'] = 'all';
            $allCtx['skip_branch_scope'] = 1;
            $builder = $model->db()->table($table);
            $model->applyTenant($builder, $allCtx);
            $builder->where('id', $id);
            $row = $builder->get()->getRowArray();
        }
        if (!$row) {
            throw new \InvalidArgumentException('Related record not found or not accessible in this branch.');
        }
        $parentBrand = strtoupper(trim((string) ($row['factor_brand_id'] ?? '')));
        $ctxBrand = strtoupper(trim((string) ($context['factor_brand_id'] ?? $context['brand_code'] ?? '')));
        if ($parentBrand !== '' && $ctxBrand !== '' && strcasecmp($parentBrand, $ctxBrand) !== 0) {
            throw new \RuntimeException('Related record belongs to another Factor brand.', 403);
        }
        $parentBranch = FactorBranchId::normalize($row['factor_branch_id'] ?? '');
        $contextBranch = FactorBranchId::normalize($context['factor_branch_id'] ?? '');
        if (!$this->isAllBranchesLaunch($context) && $contextBranch !== '' && $parentBranch !== ''
            && strcasecmp($contextBranch, $parentBranch) !== 0) {
            throw new \InvalidArgumentException(
                'Parent record belongs to another Factor branch. Open that branch or All Branches to continue.'
            );
        }
        if ($parentBranch !== '') {
            $this->assertUserMayUseBranch($context, $ctxBrand !== '' ? $ctxBrand : $parentBrand, $parentBranch);
        }
        return $row;
    }

    /**
     * True when launch/read scope is All Branches (no concrete active BH).
     */
    public function isAllBranchesLaunch(array $context): bool
    {
        $scope = strtolower(trim((string) ($context['branch_scope'] ?? '')));
        if ($scope === 'all' || !empty($context['skip_branch_scope'])) {
            return true;
        }
        return FactorBranchId::normalize($context['factor_branch_id'] ?? '') === '';
    }

    /**
     * Destination BH from create/import payload keys (not Excel ownership columns).
     */
    public function destinationFromPayload(array $payload): string
    {
        return $this->destinationBranchFromPayload($payload);
    }

    /**
     * Authorize an explicit staff-selected destination branch.
     * Clears live Applist BH so the destination is validated through Factor, not session inheritance.
     *
     * @return array{factor_brand_id:string,factor_branch_id:string,context:array}
     */
    public function authorizeExplicitDestination(array $context, string $destinationBranchId): array
    {
        $destinationBranchId = FactorBranchId::normalize($destinationBranchId);
        if ($destinationBranchId === '') {
            throw new \InvalidArgumentException('Select an authorized branch before creating this record.');
        }
        $ctx = $context;
        $ctx['factor_branch_id'] = '';
        $ctx['branch_scope'] = 'all';
        $ctx['skip_branch_scope'] = 1;
        return $this->resolveForCreate($ctx, array(
            'payload' => array('destination_branch_id' => $destinationBranchId),
            'require_branch' => true,
            'table' => 'sales_leads',
        ));
    }

    protected function destinationBranchFromPayload(array $payload): string
    {
        foreach (array('factor_branch_id', 'destination_branch_id', 'branch_id', 'branch_code') as $key) {
            if (!isset($payload[$key])) {
                continue;
            }
            $raw = trim((string) $payload[$key]);
            if ($raw === '' || preg_match('/^(ALL|ALL BRANCHES|ALL_BRANCHES)$/i', $raw)) {
                continue;
            }
            $norm = FactorBranchId::normalize($raw);
            if ($norm !== '') {
                return $norm;
            }
        }
        return '';
    }

    protected function assertUserMayUseBranch(array $context, string $brand, string $branch): void
    {
        $brand = strtoupper(trim($brand));
        $branch = FactorBranchId::normalize($branch);
        if ($brand === '' || $branch === '') {
            throw new \InvalidArgumentException('Authorized Factor brand and branch are required.');
        }
        $userId = (int) ($context['user_id'] ?? $context['external_user_id'] ?? $context['factor_user_id'] ?? 0);
        if ($userId <= 0) {
            throw new \RuntimeException('Authenticated Factor identity is required.', 401);
        }

        $listed = (new SalesFactorApiClient())->listBranches($userId, $brand);
        $inMembership = false;
        $membershipKnown = !empty($listed['ok']) && is_array($listed['branches'] ?? null);
        if ($membershipKnown) {
            foreach ($listed['branches'] as $row) {
                $id = FactorBranchId::normalize(is_array($row) ? ($row['id'] ?? $row['branch_id'] ?? '') : $row);
                if ($id !== '' && strcasecmp($id, $branch) === 0) {
                    $inMembership = true;
                    break;
                }
            }
        }
        $doorAllowed = false;
        try {
            $door = (new SalesFactorApiClient())->checkModuleAccess($userId, $brand, 'sales_crm', $branch);
            $doorAllowed = !empty($door['allowed']);
        } catch (\Throwable $e) {
            $doorAllowed = false;
        }
        if ($membershipKnown && !$inMembership && !$doorAllowed) {
            throw new \RuntimeException('You are not authorized for the selected Factor branch.', 403);
        }

        $auth = (new SalesFactorApiClient())->authorizeModule($userId, $brand, $branch, 'sales_crm');
        if (empty($auth['allowed']) && !$doorAllowed) {
            $msg = (string) ($auth['message'] ?? 'Factor branch authorization failed.');
            throw new \RuntimeException($msg !== '' ? $msg : 'Factor branch authorization failed.', 403);
        }
    }

    /**
     * @return array{factor_brand_id:string,factor_branch_id:string,context:array}
     */
    protected function pack(array $context, string $brand, string $branch): array
    {
        $ctx = $context;
        $ctx['factor_brand_id'] = $brand;
        if ($branch !== '') {
            $ctx['factor_branch_id'] = $branch;
            $ctx['branch_scope'] = 'branch';
            unset($ctx['skip_branch_scope']);
        } else {
            // Shared / brand-only stamp context: do not invent a BH from auth branch.
            $ctx['factor_branch_id'] = '';
        }
        return array(
            'factor_brand_id' => $brand,
            'factor_branch_id' => $branch,
            'context' => $ctx,
        );
    }

}
