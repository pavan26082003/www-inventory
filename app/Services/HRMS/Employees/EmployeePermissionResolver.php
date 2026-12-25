<?php

namespace App\Services\HRMS\Employees;

/**
 * Central Employees permission keys (view/write intents).
 * Gate order for callers: Permission → Brand → Scope → Business Rule.
 * PHP 7.4 compatible.
 */
class EmployeePermissionResolver
{
    /**
     * @param array $userPermissions
     * @return bool
     */
    public static function hasWildcard(array $userPermissions): bool
    {
        return in_array('*', $userPermissions, true);
    }

    /**
     * @param array $userPermissions
     * @param array $keys
     * @return bool
     */
    public static function hasAny(array $userPermissions, array $keys): bool
    {
        if (self::hasWildcard($userPermissions)) {
            return true;
        }
        foreach ($keys as $key) {
            if ($key !== '' && in_array($key, $userPermissions, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param string $intent
     * @return array
     */
    public static function keysFor(string $intent): array
    {
        $intent = strtolower(trim($intent));
        $map = array(
            'directory.view' => array('users.view', 'users.manage'),
            'directory.create' => array('users.create', 'users.manage'),
            'directory.update' => array('users.edit', 'users.update', 'users.manage'),
            'directory.deactivate' => array('users.delete', 'users.deactivate', 'users.manage'),
            'lifecycle.update' => array('users.edit', 'users.update', 'users.manage'),
            'movements.manage' => array('users.edit', 'users.update', 'users.manage'),
            'organization.view' => array('departments.view', 'designations.view', 'branches.view', 'departments.manage', 'designations.manage', 'users.view'),
            'organization.manage' => array('departments.manage', 'departments.create', 'departments.edit', 'departments.update', 'departments.delete', 'users.manage'),
            'setup.departments.manage' => array('departments.manage', 'departments.create', 'departments.edit', 'departments.update', 'departments.delete'),
            'setup.designations.manage' => array('designations.manage', 'designations.create', 'designations.edit', 'designations.update', 'designations.delete'),
            'setup.branches.view' => array('branches.view', 'departments.view', 'users.view'),
            'workforce.view' => array(
                'employees.workforce.view',
                'departments.view', 'headcount.view', 'headcount.manage', 'users.view',
                'recruitment.workforce.view', 'recruitment.view',
            ),
            'workforce.manage' => array(
                'employees.workforce.reconcile',
                'departments.manage', 'headcount.manage', 'users.manage', 'users.edit',
                'recruitment.workforce.manage',
            ),
            'workforce.reconcile' => array(
                'employees.workforce.reconcile',
                'departments.manage', 'headcount.manage', 'users.manage', 'users.edit',
            ),
            'workforce.authority.manage' => array(
                'employees.workforce.authority.manage',
                'users.manage',
            ),
            'identity.verify' => array('users.create', 'users.edit', 'users.update', 'users.manage'),
            'identity.relink' => array('users.edit', 'users.update', 'users.manage'),
            'factor_assets.manage' => array('users.create', 'users.edit', 'users.update', 'users.manage'),
            'documents.view' => array('employees.documents.view'),
            'documents.upload' => array('employees.documents.upload'),
            'documents.verify' => array('employees.documents.verify'),
            'bank.view' => array('employees.bank.view'),
            'bank.manage' => array('employees.bank.manage'),
            'statutory.view' => array('employees.statutory.view', 'payroll.view', 'payroll.manage'),
            'statutory.manage' => array('employees.statutory.manage', 'payroll.manage'),
            'salary.view' => array('employees.salary.view', 'payroll.view', 'payroll.salary.manage', 'payroll.manage'),
            'salary.manage' => array('employees.salary.manage', 'payroll.salary.manage', 'payroll.manage'),
        );

        return isset($map[$intent]) ? $map[$intent] : array();
    }

    /**
     * @param array $userPermissions
     * @param string $intent
     * @return bool
     */
    public static function can(array $userPermissions, string $intent): bool
    {
        return self::hasAny($userPermissions, self::keysFor($intent));
    }
}
