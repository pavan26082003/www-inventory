<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Server-side Sales authorization. Never trust client role switches.
 * Module on/off comes from the Factor grant already stored on the context.
 * PHP 7.4 compatible.
 */
class SalesAccessService
{
    /** @var object|null */
    protected $entitlement;

    public function __construct($entitlement = null)
    {
        $this->entitlement = $entitlement;
    }

    protected function entitlementEnabled($companyId, $code)
    {
        if (!$this->entitlement || (int) $companyId <= 0) {
            return false;
        }
        try {
            return $this->entitlement->isModuleEnabled($companyId, $code);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function isModuleSubscribed(array $context): bool
    {
        $companyId = (int) ($context['brand_id'] ?? $context['company_id'] ?? 0);
        if (!empty($context['modules']['sales']) || !empty($context['modules']['crm'])) {
            return true;
        }
        if ($companyId <= 0) {
            return false;
        }
        if ($this->entitlementEnabled($companyId, 'SALES')
            || $this->entitlementEnabled($companyId, 'sales')) {
            return true;
        }
        if ($this->entitlementEnabled($companyId, 'CRM')
            || $this->entitlementEnabled($companyId, 'crm')) {
            return true;
        }
        return !empty($context['erp_can_access']) || !empty($context['is_admin']);
    }

    /** Whether the tenant has the Sales commercial module enabled. */
    public function isSalesModuleEnabled(array $context): bool
    {
        if (isset($context['modules']['sales'])) {
            return !empty($context['modules']['sales']);
        }
        $companyId = (int) ($context['brand_id'] ?? $context['company_id'] ?? 0);
        if ($companyId <= 0) {
            return !empty($context['is_admin']);
        }
        return $this->entitlementEnabled($companyId, 'SALES')
            || $this->entitlementEnabled($companyId, 'sales')
            || !empty($context['can_access'])
            || !empty($context['is_admin']);
    }

    /** Whether the tenant has the CRM module enabled (independently of Sales). */
    public function isCrmModuleEnabled(array $context): bool
    {
        if (isset($context['modules']['crm'])) {
            return !empty($context['modules']['crm']);
        }
        $companyId = (int) ($context['brand_id'] ?? $context['company_id'] ?? 0);
        if ($companyId <= 0) {
            return false;
        }
        return $this->entitlementEnabled($companyId, 'CRM')
            || $this->entitlementEnabled($companyId, 'crm')
            || !empty($context['modules']['crm']);
    }

    public function assertModule(array $context, string $module): void
    {
        $module = strtolower(trim($module));
        if ($module === 'sales' && !$this->isSalesModuleEnabled($context)) {
            throw new \RuntimeException('Sales module is not enabled for this company.', 403);
        }
        if ($module === 'crm' && !$this->isCrmModuleEnabled($context)) {
            throw new \RuntimeException('CRM module is not enabled for this company.', 403);
        }
    }

    public function can(array $context, string $permission): bool
    {
        if (empty($context['can_access'])) {
            return false;
        }
        $permission = strtolower(trim($permission));
        // Module-scoped permissions: crm.* requires CRM entitlement
        if (strpos($permission, 'crm.') === 0 || $permission === 'crm.*') {
            if (!$this->isCrmModuleEnabled($context)) {
                return false;
            }
        }
        if (strpos($permission, 'leads.send_to_sales') === 0) {
            if (!$this->isCrmModuleEnabled($context) || !$this->isSalesModuleEnabled($context)) {
                return false;
            }
        }
        $perms = $context['permissions'] ?? array();
        if (!is_array($perms)) {
            $perms = array();
        }
        $perms = array_map('strtolower', $perms);
        if (in_array('sales.*', $perms, true) || in_array('*', $perms, true)) {
            return true;
        }
        if ((strpos($permission, 'crm.') === 0 || $permission === 'crm.*') && in_array('crm.*', $perms, true)) {
            return true;
        }
        foreach ($this->aliases($permission) as $code) {
            if (in_array($code, $perms, true)) {
                return true;
            }
            $parts = explode('.', $code);
            if (count($parts) === 2 && in_array($parts[0] . '.*', $perms, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Services use resource.action (leads.view). Seeded catalogue uses lead.view.
     */
    protected function aliases(string $permission): array
    {
        $map = array(
            'dashboard.view' => array('dashboard.view', 'report.view'),
            'leads.view' => array('leads.view', 'lead.view'),
            'leads.create' => array('leads.create', 'lead.create'),
            'leads.edit' => array('leads.edit', 'lead.edit'),
            'leads.assign' => array('leads.assign', 'lead.assign'),
            'leads.send_to_sales' => array('leads.send_to_sales', 'lead.send_to_sales', 'leads.edit', 'lead.edit', 'crm.handoff'),
            'crm.view' => array('crm.view', 'crm.dashboard', 'leads.view', 'lead.view'),
            'crm.leads' => array('crm.leads', 'leads.view', 'lead.view'),
            'crm.accounts' => array('crm.accounts', 'accounts.view', 'account.view'),
            'crm.contacts' => array('crm.contacts', 'contacts.view', 'contact.view', 'accounts.view'),
            'customers.view' => array('customers.view', 'account.view', 'accounts.view'),
            'customers.create' => array('customers.create', 'account.create'),
            'opportunities.view' => array('opportunities.view', 'deal.view'),
            'opportunities.create' => array('opportunities.create', 'deal.create'),
            'opportunities.edit' => array('opportunities.edit', 'deal.edit', 'deal.stage_move', 'deal.close'),
            'quotations.view' => array('quotations.view', 'quote.view'),
            'quotations.create' => array('quotations.create', 'quote.create'),
            'quotations.edit' => array('quotations.edit', 'quote.send'),
            'quotations.approve' => array('quotations.approve', 'quote.approve'),
            'orders.view' => array('orders.view', 'order.view'),
            'orders.create' => array('orders.create', 'order.create'),
            'orders.edit' => array('orders.edit', 'order.create'),
            'invoices.view' => array('invoices.view', 'invoice.view'),
            'collections.view' => array('collections.view', 'payment.view'),
            'collections.create' => array('collections.create', 'payment.record'),
            'visits.view' => array('visits.view', 'visit.view'),
            'visits.create' => array('visits.create', 'visit.create'),
            'visits.edit' => array('visits.edit', 'visit.create'),
            'activities.view' => array('activities.view', 'followup.manage'),
            'activities.create' => array('activities.create', 'followup.manage'),
            'reports.view' => array('reports.view', 'report.view'),
            'reports.export' => array('reports.export', 'report.export'),
            'targets.view' => array('targets.view', 'target.manage', 'report.view'),
            'crm.users' => array('crm.users', 'leads.assign', 'roles.manage', 'settings.manage', 'crm.*', 'sales.*'),
            'crm.assign_customer' => array('crm.assign_customer', 'leads.assign', 'crm.users', 'crm.*', 'sales.*'),
            'forecasts.view' => array('forecasts.view', 'report.view'),
            'returns.view' => array('returns.view', 'return.view'),
            'returns.create' => array('returns.create', 'return.create'),
            'returns.approve' => array('returns.approve', 'return.approve'),
            'returns.edit' => array('returns.edit', 'return.edit', 'returns.approve', 'return.approve'),
            'settings.manage' => array('settings.manage', 'sales.settings.manage'),
            'sales.settings.manage' => array('sales.settings.manage', 'settings.manage'),
            'roles.manage' => array('roles.manage', 'settings.manage'),
            'audit.view' => array('audit.view'),
            'employees.view' => array('employees.view', 'sales.access'),
            'automation.view' => array('automation.view', 'settings.manage', 'crm.view', 'crm.settings'),
            'automation.manage' => array('automation.manage', 'settings.manage', 'crm.settings'),
            'assignment.view' => array('assignment.view', 'automation.view', 'settings.manage', 'crm.view'),
            'assignment.manage' => array('assignment.manage', 'automation.manage', 'settings.manage'),
            'sla.view' => array('sla.view', 'automation.view', 'settings.manage', 'crm.view'),
            'sla.manage' => array('sla.manage', 'automation.manage', 'settings.manage'),
            'support.sla.manage' => array('support.sla.manage', 'sla.manage', 'settings.manage'),
        );
        $out = array($permission);
        if (isset($map[$permission])) {
            $out = array_merge($out, $map[$permission]);
        }
        return array_values(array_unique($out));
    }

    public function assertCan(array $context, string $permission): void
    {
        if (!$this->can($context, $permission)) {
            throw new \RuntimeException('Not allowed: ' . $permission, 403);
        }
    }

    public function canViewRecord(array $context, array $record): bool
    {
        $scope = (string) ($context['access_scope'] ?? 'own');
        $userId = (int) ($context['user_id'] ?? 0);
        $ownerId = (int) ($record['owner_user_id'] ?? $record['created_by'] ?? 0);

        if ($this->can($context, 'sales.*') || $scope === 'organisation' || $scope === 'company' || $scope === 'all') {
            return true;
        }
        if ($scope === 'team') {
            $teamIds = $context['team_ids'] ?? array();
            $recordTeam = (int) ($record['team_id'] ?? 0);
            return $recordTeam > 0 && in_array($recordTeam, $teamIds, true);
        }
        if ($scope === 'territory') {
            $territories = $context['territories'] ?? array();
            $recordTerritory = (string) ($record['territory'] ?? '');
            return $recordTerritory !== '' && in_array($recordTerritory, $territories, true);
        }
        return $ownerId === $userId;
    }

    public function applyOwnership($builder, array $context)
    {
        if ($this->can($context, 'sales.*')) {
            return $builder;
        }
        $scope = (string) ($context['access_scope'] ?? 'own');
        $userId = (int) ($context['user_id'] ?? 0);
        if (!empty($context['preview_active']) && !empty($context['preview_subject_user_id'])) {
            $userId = (int) $context['preview_subject_user_id'];
        }
        if ($scope === 'organisation' || $scope === 'company' || $scope === 'all' || $scope === 'admin') {
            return $builder;
        }
        if ($scope === 'team') {
            $teamIds = array_values(array_filter(array_map('intval', (array) ($context['team_ids'] ?? array()))));
            $table = $this->builderTable($builder);
            $hasTeam = $table !== '' && $this->modelColumn($table, 'team_id');
            $hasOwner = $table === '' || $this->modelColumn($table, 'owner_user_id');
            $members = $this->teamMemberIds($teamIds, $userId);
            $builder->groupStart();
            $open = false;
            if ($hasTeam && $teamIds) {
                $builder->whereIn('team_id', $teamIds);
                $open = true;
            }
            if ($hasOwner && $members) {
                $open ? $builder->orWhereIn('owner_user_id', $members) : $builder->whereIn('owner_user_id', $members);
                $open = true;
            }
            if ($hasOwner) {
                $open ? $builder->orGroupStart() : $builder->groupStart();
                $builder->where('(owner_user_id IS NULL OR owner_user_id = 0)', null, false);
                if ($hasTeam && $teamIds) {
                    $builder->groupStart()
                        ->where('(team_id IS NULL OR team_id = 0)', null, false)
                        ->orWhereIn('team_id', $teamIds)
                        ->groupEnd();
                }
                $builder->groupEnd();
            } elseif (!$open) {
                $builder->where('owner_user_id', $userId);
            }
            $builder->groupEnd();
            return $builder;
        }
        $table = $this->builderTable($builder);
        if ($table === 'sales_leads' && $userId > 0 && $this->modelColumn($table, 'contacted_by')) {
            $builder->groupStart()
                ->where('owner_user_id', $userId)
                ->orWhere('contacted_by', $userId)
                ->groupEnd();
            return $builder;
        }
        $builder->where('owner_user_id', $userId);
        return $builder;
    }

    /**
     * Own-scope users see dashboard rows they own. Managers and administrators
     * keep the company view. Tables without an owner column are left unchanged.
     */
    public function scopeOwnRecords($builder, array $context)
    {
        if ($this->can($context, 'sales.*') || !empty($context['is_admin'])) {
            return $builder;
        }
        $scope = strtolower((string) ($context['access_scope'] ?? 'own'));
        if (in_array($scope, array('organisation', 'company', 'all', 'admin', 'team', 'territory'), true)) {
            return $builder;
        }
        $userId = (int) ($context['user_id'] ?? 0);
        if (!empty($context['preview_active']) && !empty($context['preview_subject_user_id'])) {
            $userId = (int) $context['preview_subject_user_id'];
        }
        if ($userId <= 0) {
            return $builder;
        }
        $table = $this->builderTable($builder);
        if ($table !== '' && $this->modelColumn($table, 'owner_user_id')) {
            $builder->where('owner_user_id', $userId);
        }
        return $builder;
    }

    protected function builderTable($builder): string
    {
        try {
            $ref = new \ReflectionObject($builder);
            if (!$ref->hasProperty('QBFrom')) {
                return '';
            }
            $prop = $ref->getProperty('QBFrom');
            $prop->setAccessible(true);
            $from = $prop->getValue($builder);
            if (!is_array($from) || !$from) {
                return '';
            }
            $first = array_values($from)[0];
            if (is_string($first)) {
                return trim(str_replace('`', '', $first));
            }
            if (is_array($first)) {
                $name = (string) ($first['table'] ?? ($first['name'] ?? ''));
                return trim(str_replace('`', '', $name));
            }
        } catch (\Throwable $e) {
            return '';
        }
        return '';
    }

    protected function modelColumn(string $table, string $column): bool
    {
        try {
            return (new SalesBaseModel())->db()->fieldExists($column, $table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function teamMemberIds(array $teamIds, int $userId): array
    {
        $ids = $userId > 0 ? array($userId) : array();
        if (!$teamIds) {
            return $ids;
        }
        try {
            $model = new SalesBaseModel();
            if (!$model->tableExists('sales_team_members')) {
                return $ids;
            }
            $rows = $model->db()->table('sales_team_members')->select('user_id')
                ->whereIn('team_id', $teamIds)->where('status', 'active')->get()->getResultArray();
            foreach ($rows as $row) {
                $ids[] = (int) $row['user_id'];
            }
        } catch (\Throwable $e) {
        }
        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * CRM Admin / Sales Manager: organisation-wide lead and customer visibility.
     */
    public function isFieldAgent(array $context): bool
    {
        $keys = array_map('strtolower', (array) ($context['role_keys'] ?? array()));
        $keys[] = strtolower((string) ($context['role_key'] ?? ''));
        $keys[] = strtolower((string) ($context['role_name'] ?? ''));
        foreach ($keys as $key) {
            if ($key !== '' && strpos($key, 'field') !== false) {
                return true;
            }
        }
        return false;
    }

    public function isCrmManager(array $context): bool
    {
        if (!empty($context['preview_active'])) {
            $scope = strtolower((string) ($context['access_scope'] ?? 'own'));
            return in_array($scope, array('organisation', 'company', 'all', 'team', 'territory'), true);
        }
        if ($this->can($context, 'sales.*') || $this->can($context, 'crm.*') || $this->can($context, 'leads.assign')) {
            return true;
        }
        if (!empty($context['is_admin'])) {
            return true;
        }
        $scope = strtolower((string) ($context['access_scope'] ?? 'own'));
        return in_array($scope, array('organisation', 'company', 'all', 'admin'), true);
    }
}
