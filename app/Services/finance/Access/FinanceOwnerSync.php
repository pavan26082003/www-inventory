<?php

namespace App\Services\Finance\Access;

use App\Models\Finance\FinanceStore;
use App\Services\Finance\Masters\CompanyService;

/**
 * Local owner role for a Factor owner who already holds the module grant.
 */
class FinanceOwnerSync
{
    public function ensure($userId, $brandId, $branchId, $moduleKey)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $moduleKey = $moduleKey === 'accounting' ? 'accounting' : 'finance';
        if ($userId <= 0 || $brandId === '') {
            return array('applied' => false, 'module' => $moduleKey, 'message' => 'Owner sync needs a user and brand.');
        }
        try {
            $company = (new CompanyService())->ensure($brandId, array('brand_name' => $brandId));
        } catch (\Throwable $e) {
            return array('applied' => false, 'module' => $moduleKey, 'message' => $e->getMessage());
        }
        $store = new FinanceStore();
        $now = $store->now();
        $employee = $store->one('SELECT id FROM fin_employees WHERE company_id = ? AND factor_user_id = ? LIMIT 1', 'ii', array((int) $company['id'], $userId));
        if (!$employee) {
            $created = $store->exec(
                'INSERT INTO fin_employees (company_id, factor_user_id, display_name, email, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                'iisssss',
                array((int) $company['id'], $userId, 'Owner', '', 'active', $now, $now)
            );
            $employeeId = (int) $created['id'];
        } else {
            $employeeId = (int) $employee['id'];
        }
        $branch = trim((string) $branchId);
        $scope = $branch === '' ? 'all' : 'branch';
        $existing = $store->one(
            'SELECT id FROM fin_employee_access WHERE company_id = ? AND employee_id = ? AND workspace = ? AND branch_id = ? LIMIT 1',
            'iiss',
            array((int) $company['id'], $employeeId, $moduleKey, $scope === 'all' ? '' : $branch)
        );
        if ($existing) {
            $store->exec(
                'UPDATE fin_employee_access SET role_key = ?, branch_scope = ?, status = ?, updated_at = ? WHERE id = ?',
                'ssssi',
                array('owner', $scope, 'active', $now, (int) $existing['id'])
            );
        } else {
            $store->exec(
                'INSERT INTO fin_employee_access (company_id, employee_id, workspace, role_key, branch_scope, branch_id, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'iisssssss',
                array((int) $company['id'], $employeeId, $moduleKey, 'owner', $scope, $scope === 'all' ? '' : $branch, 'active', $now, $now)
            );
        }
        return array('applied' => true, 'module' => $moduleKey, 'local_user_id' => $employeeId);
    }

    public function demote($userId, $brandId, $branchId, $moduleKey)
    {
        $moduleKey = $moduleKey === 'accounting' ? 'accounting' : 'finance';
        try {
            $store = new FinanceStore();
        } catch (\Throwable $e) {
            return array('demoted' => false, 'module' => $moduleKey, 'message' => $e->getMessage());
        }
        $company = $store->one('SELECT id FROM fin_companies WHERE brand_id = ? LIMIT 1', 's', array(strtoupper(trim((string) $brandId))));
        if (!$company) {
            return array('demoted' => false, 'module' => $moduleKey);
        }
        $employee = $store->one(
            'SELECT id FROM fin_employees WHERE company_id = ? AND factor_user_id = ? LIMIT 1',
            'ii',
            array((int) $company['id'], (int) $userId)
        );
        if (!$employee) {
            return array('demoted' => false, 'module' => $moduleKey);
        }
        $store->exec(
            'UPDATE fin_employee_access SET role_key = ?, updated_at = ? WHERE company_id = ? AND employee_id = ? AND workspace = ? AND role_key = ?',
            'ssiiss',
            array('viewer', $store->now(), (int) $company['id'], (int) $employee['id'], $moduleKey, 'owner')
        );
        return array('demoted' => true, 'module' => $moduleKey);
    }
}
