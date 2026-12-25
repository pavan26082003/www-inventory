<?php

namespace App\Services\HRMS\Employees;

/**
 * Employee directory/manager scope helpers.
 * Scope is a separate gate after Permission and Brand.
 * PHP 7.4 compatible.
 */
class EmployeeScopeResolver
{
    /**
     * Build list filters from request + actor context.
     * Does not grant access — only shapes WHERE clauses for callers that already passed Permission+Brand.
     *
     * @param array $request
     * @param array $actorContext keys: employee_id, is_manager_scope, managed_department_ids
     * @return array
     */
    public static function directoryFilters(array $request, array $actorContext = array()): array
    {
        $filters = array(
            'q' => isset($request['q']) ? trim((string) $request['q']) : '',
            'status' => isset($request['status']) ? trim((string) $request['status']) : 'all',
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize(isset($request['branch_id']) ? $request['branch_id'] : ''),
            'department_id' => isset($request['department_id']) ? (int) $request['department_id'] : 0,
            'designation_id' => isset($request['designation_id']) ? (int) $request['designation_id'] : 0,
            'employee_id' => isset($request['employee_id']) ? (int) $request['employee_id'] : (isset($request['id']) ? (int) $request['id'] : 0),
        );

        if (!empty($actorContext['is_manager_scope']) && !empty($actorContext['managed_department_ids']) && is_array($actorContext['managed_department_ids'])) {
            $filters['scope_department_ids'] = array_values(array_filter(array_map('intval', $actorContext['managed_department_ids'])));
        }

        return $filters;
    }
}
