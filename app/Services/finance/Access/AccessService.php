<?php

namespace App\Services\Finance\Access;

use App\Models\Finance\FinanceStore;
use App\Services\Finance\FinanceException;

class AccessService
{
    /** @var FinanceStore */
    protected $store;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
    }

    public function syncActor(array $context, $isOwner, $financeScope, $accountingScope)
    {
        $companyId = (int) $context['company_id'];
        $userId = (int) $context['user_id'];
        if ($companyId <= 0 || $userId <= 0) {
            return;
        }
        $employee = $this->store->one(
            'SELECT * FROM fin_employees WHERE company_id = ? AND factor_user_id = ? LIMIT 1',
            'ii',
            array($companyId, $userId)
        );
        $now = $this->store->now();
        if (!$employee) {
            $result = $this->store->exec(
                'INSERT INTO fin_employees (company_id, factor_user_id, display_name, email, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                'iisssss',
                array($companyId, $userId, (string) ($context['display_name'] ?? ''), (string) ($context['email'] ?? ''), 'active', $now, $now)
            );
            $employeeId = (int) $result['id'];
        } else {
            $employeeId = (int) $employee['id'];
            $this->store->exec(
                'UPDATE fin_employees SET display_name = ?, email = ?, updated_at = ? WHERE id = ?',
                'sssi',
                array((string) ($context['display_name'] ?? ''), (string) ($context['email'] ?? ''), $now, $employeeId)
            );
        }
        if (!empty($context['modules']['finance'])) {
            $this->upsertAccess($companyId, $employeeId, 'finance', $isOwner, $financeScope, $now);
        }
        if (!empty($context['modules']['accounting'])) {
            $this->upsertAccess($companyId, $employeeId, 'accounting', $isOwner, $accountingScope, $now);
        }
        if (!$isOwner) {
            $this->store->exec(
                'UPDATE fin_employee_access SET role_key = ?, updated_at = ? WHERE company_id = ? AND employee_id = ? AND role_key = ?',
                'ssiis',
                array('viewer', $now, $companyId, $employeeId, 'owner')
            );
        }
    }

    public function abilities(array $context)
    {
        $rows = $this->store->all(
            'SELECT a.workspace, a.role_key FROM fin_employee_access a
             INNER JOIN fin_employees e ON e.id = a.employee_id
             WHERE a.company_id = ? AND e.factor_user_id = ? AND a.status = ?',
            'iis',
            array((int) $context['company_id'], (int) $context['user_id'], 'active')
        );
        $can = array(
            'finance.read' => !empty($context['modules']['finance']),
            'accounting.read' => !empty($context['modules']['accounting']),
            'finance.write' => false,
            'finance.post' => false,
            'finance.approve' => false,
            'accounting.write' => false,
            'accounting.post' => false,
            'accounting.approve' => false,
            'employees.manage' => false,
            'settings.manage' => false,
        );
        foreach ($rows as $row) {
            $role = (string) $row['role_key'];
            $workspace = (string) $row['workspace'];
            $write = in_array($role, array('owner', 'finance_admin', 'accountant', 'clerk'), true);
            $post = in_array($role, array('owner', 'finance_admin', 'accountant'), true);
            $approve = in_array($role, array('owner', 'finance_admin'), true);
            if ($workspace === 'finance' && !empty($context['modules']['finance'])) {
                $can['finance.write'] = $can['finance.write'] || $write;
                $can['finance.post'] = $can['finance.post'] || $post;
                $can['finance.approve'] = $can['finance.approve'] || $approve;
            }
            if ($workspace === 'accounting' && !empty($context['modules']['accounting'])) {
                $can['accounting.write'] = $can['accounting.write'] || $write;
                $can['accounting.post'] = $can['accounting.post'] || $post;
                $can['accounting.approve'] = $can['accounting.approve'] || $approve;
            }
            if ($role === 'owner' || $role === 'finance_admin' || ($workspace === 'accounting' && $role === 'accountant')) {
                $can['settings.manage'] = true;
            }
            if ($role === 'owner' || $role === 'finance_admin') {
                $can['employees.manage'] = true;
            }
        }
        return $can;
    }

    public function requireAbility(array $context, $ability)
    {
        $abilities = isset($context['abilities']) && is_array($context['abilities']) ? $context['abilities'] : $this->abilities($context);
        if (empty($abilities[$ability])) {
            throw new FinanceException('You do not have permission for this Finance action.', 403);
        }
    }

    public function employees(array $context)
    {
        return $this->store->all(
            'SELECT e.id, e.factor_user_id, e.display_name, e.email, e.status, a.workspace, a.role_key, a.branch_scope, a.branch_id
             FROM fin_employees e
             LEFT JOIN fin_employee_access a ON a.employee_id = e.id AND a.status = ?
             WHERE e.company_id = ?
             ORDER BY e.display_name ASC, a.workspace ASC',
            'si',
            array('active', (int) $context['company_id'])
        );
    }

    public function saveRole(array $context, $employeeId, $workspace, $roleKey, $branchScope, $branchId)
    {
        $this->requireAbility($context, 'employees.manage');
        if (!in_array($workspace, array('finance', 'accounting'), true)) {
            throw new FinanceException('Choose Finance or Accounting for the role.');
        }
        if ($workspace === 'finance' && empty($context['modules']['finance'])) {
            throw new FinanceException('Finance access is not enabled for this company.', 403);
        }
        if ($workspace === 'accounting' && empty($context['modules']['accounting'])) {
            throw new FinanceException('Accounting access is not enabled for this company.', 403);
        }
        if (!in_array($roleKey, array('viewer', 'clerk', 'accountant', 'finance_admin'), true)) {
            throw new FinanceException('That role cannot be assigned here. Owner follows the current Factor owner.');
        }
        if ($workspace === 'finance' && $roleKey === 'accountant') {
            throw new FinanceException('The accountant role belongs to Accounting.');
        }
        $employee = $this->store->one(
            'SELECT * FROM fin_employees WHERE company_id = ? AND id = ? LIMIT 1',
            'ii',
            array((int) $context['company_id'], (int) $employeeId)
        );
        if (!$employee) {
            throw new FinanceException('Employee was not found.', 404);
        }
        $now = $this->store->now();
        $scope = $branchScope === 'branch' ? 'branch' : 'all';
        $branch = $scope === 'all' ? '' : trim((string) $branchId);
        $existing = $this->store->one(
            'SELECT id FROM fin_employee_access WHERE company_id = ? AND employee_id = ? AND workspace = ? AND branch_id = ? LIMIT 1',
            'iiss',
            array((int) $context['company_id'], (int) $employeeId, $workspace, $branch)
        );
        if ($existing) {
            $this->store->exec(
                'UPDATE fin_employee_access SET role_key = ?, branch_scope = ?, status = ?, updated_at = ? WHERE id = ?',
                'ssssi',
                array($roleKey, $scope, 'active', $now, (int) $existing['id'])
            );
            return;
        }
        $this->store->exec(
            'INSERT INTO fin_employee_access (company_id, employee_id, workspace, role_key, branch_scope, branch_id, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'iisssssss',
            array((int) $context['company_id'], (int) $employeeId, $workspace, $roleKey, $scope, $branch, 'active', $now, $now)
        );
    }

    protected function upsertAccess($companyId, $employeeId, $workspace, $isOwner, $scope, $now)
    {
        $branchScope = (string) ($scope['branch_scope'] ?? 'branch');
        $branchId = $branchScope === 'all' ? '' : (string) ($scope['branch_id'] ?? '');
        $existing = $this->store->one(
            'SELECT * FROM fin_employee_access WHERE company_id = ? AND employee_id = ? AND workspace = ? AND branch_id = ? LIMIT 1',
            'iiss',
            array((int) $companyId, (int) $employeeId, $workspace, $branchId)
        );
        if ($isOwner) {
            $role = 'owner';
        } elseif ($existing && (string) $existing['role_key'] !== 'owner') {
            return;
        } elseif ($existing) {
            $role = 'viewer';
        } else {
            $role = 'viewer';
        }
        if ($existing) {
            if ((string) $existing['role_key'] === $role && (string) $existing['branch_scope'] === ($branchScope === 'all' ? 'all' : 'branch')) {
                return;
            }
            $this->store->exec(
                'UPDATE fin_employee_access SET role_key = ?, branch_scope = ?, updated_at = ? WHERE id = ?',
                'sssi',
                array($role, $branchScope === 'all' ? 'all' : 'branch', $now, (int) $existing['id'])
            );
            return;
        }
        $this->store->exec(
            'INSERT INTO fin_employee_access (company_id, employee_id, workspace, role_key, branch_scope, branch_id, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'iisssssss',
            array((int) $companyId, (int) $employeeId, $workspace, $role, $branchScope === 'all' ? 'all' : 'branch', $branchId, 'active', $now, $now)
        );
    }
}
