<?php

namespace App\Models\CustomerSupport;

/**
 * Read-only E-Factor employee directory.
 *
 * Employees are loaded from the central employee directory API.
 * Eligibility remains user_type = 'User' AND deleted = 0, enforced by that API.
 * Role and team membership stay in customer_support.
 *
 * PHP 7.4.33 compatible.
 */
class EfactorEmployeeDirectoryModel
{
    /**
     * @param int $factorUserId
     * @return array|null
     */
    public function getEligibleEmployeeById($factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return null;
        }

        return (new \App\Services\CustomerSupport\EfactorEmployeeDirectoryApiClient())
            ->findEmployee($factorUserId);
    }

    /**
     * Server-side paginated directory. Does not load the full users table.
     *
     * @param array $filters
     * @param array $accessByFactor keyed by factor_user_id
     * @return array
     */
    public function listEligibleEmployees(array $filters, array $accessByFactor)
    {
        $capability = (new \App\Services\CustomerSupport\EfactorEmployeeDirectoryApiClient())->companyDirectoryCapability();
        if (empty($capability['company_scoped_listing'])) {
            return $this->pageResult(array(), '', 'all', 0, 0, 1, 25, 0);
        }

        $query = isset($filters['q']) ? trim((string) $filters['q']) : '';
        $access = isset($filters['access']) ? strtolower(trim((string) $filters['access'])) : 'all';
        if (!in_array($access, array('all', 'not_granted', 'active', 'inactive', 'provisioned'), true)) {
            $access = 'all';
        }

        $page = isset($filters['page']) ? max(1, (int) $filters['page']) : 1;
        $perPage = isset($filters['per_page']) ? (int) $filters['per_page'] : 25;
        if (!in_array($perPage, array(10, 25, 50, 100), true)) {
            $perPage = 25;
        }

        $roleId = isset($filters['role_id']) ? max(0, (int) $filters['role_id']) : 0;
        $teamId = isset($filters['team_id']) ? max(0, (int) $filters['team_id']) : 0;

        $idLists = $this->factorIdLists($accessByFactor, $roleId, $teamId);
        $include = null;
        $exclude = null;
        if ($access === 'not_granted') {
            $exclude = $idLists['any'];
        } elseif ($access === 'active') {
            $include = $idLists['active'];
        } elseif ($access === 'inactive') {
            $include = $idLists['inactive'];
        } elseif ($access === 'provisioned') {
            $include = $idLists['provisioned'];
        } elseif ($roleId > 0 || $teamId > 0) {
            $include = $idLists['filtered'];
        }

        if (is_array($include) && empty($include)) {
            return $this->pageResult(array(), $query, $access, $roleId, $teamId, 1, $perPage, 0);
        }

        $maxIds = (new \Config\EfactorEmployeeDirectory())->maxIds();
        if ((is_array($include) && count($include) > $maxIds) || (is_array($exclude) && count($exclude) > $maxIds)) {
            throw new \RuntimeException(
                'Employee Directory is unavailable. The selected access filter is too large to search safely.'
            );
        }

        $listed = (new \App\Services\CustomerSupport\EfactorEmployeeDirectoryApiClient())
            ->searchEmployees(array(
                'q' => $query,
                'page' => $page,
                'per_page' => $perPage,
                'include_ids' => $include,
                'exclude_ids' => $exclude
            ));

        $employees = array();
        foreach ($listed['employees'] as $employee) {
            $factorId = (string) $employee['factor_user_id'];
            $accessRow = isset($accessByFactor[$factorId]) ? $accessByFactor[$factorId] : null;
            $employee['cs_access'] = $this->describeAccess($accessRow);
            $employees[] = $employee;
        }

        return $this->pageResult(
            $employees,
            $query,
            $access,
            $roleId,
            $teamId,
            (int) $listed['pagination']['page'],
            $perPage,
            (int) $listed['pagination']['total']
        );
    }

    /**
     * @param array $employees
     * @param string $query
     * @param string $access
     * @param int $roleId
     * @param int $teamId
     * @param int $page
     * @param int $perPage
     * @param int $total
     * @return array
     */
    protected function pageResult(array $employees, $query, $access, $roleId, $teamId, $page, $perPage, $total)
    {
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
        $offset = ($page - 1) * $perPage;
        $from = $total > 0 ? ($offset + 1) : 0;
        $to = $total > 0 ? min($offset + count($employees), $total) : 0;

        return array(
            'employees' => $employees,
            'filters' => array(
                'q' => $query,
                'access' => $access,
                'role_id' => $roleId,
                'team_id' => $teamId,
                'page' => $page,
                'per_page' => $perPage
            ),
            'pagination' => array(
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
                'from' => $from,
                'to' => $to
            )
        );
    }

    /**
     * @param array $accessByFactor
     * @param int $roleId
     * @param int $teamId
     * @return array
     */
    protected function factorIdLists(array $accessByFactor, $roleId, $teamId)
    {
        $any = array();
        $active = array();
        $inactive = array();
        $provisioned = array();
        $filtered = array();

        foreach ($accessByFactor as $factorId => $row) {
            if (!ctype_digit((string) $factorId) || (int) $factorId <= 0) {
                continue;
            }
            $id = (int) $factorId;
            $any[] = $id;
            $state = $this->describeAccess($row);
            if ($state['status'] === 'ACTIVE') {
                $active[] = $id;
            } elseif ($state['status'] === 'INACTIVE') {
                $inactive[] = $id;
            } elseif ($state['status'] === 'PROVISIONED') {
                $provisioned[] = $id;
            }

            $roleOk = $roleId <= 0 || (!empty($row['role_ids']) && in_array($roleId, $row['role_ids'], true));
            $teamOk = $teamId <= 0 || (!empty($row['team_ids']) && in_array($teamId, $row['team_ids'], true));
            if ($roleOk && $teamOk) {
                $filtered[] = $id;
            }
        }

        return array(
            'any' => $any,
            'active' => $active,
            'inactive' => $inactive,
            'provisioned' => $provisioned,
            'filtered' => $filtered
        );
    }

    /**
     * @param array|null $accessRow
     * @return array
     */
    protected function describeAccess($accessRow)
    {
        if (!is_array($accessRow) || empty($accessRow['person_id'])) {
            return array(
                'status' => 'NOT_GRANTED',
                'label' => 'Not Granted',
                'role_name' => '',
                'team_name' => '',
                'person_id' => 0
            );
        }

        $personActive = !empty($accessRow['person_active']);
        $hasRole = !empty($accessRow['role_names']);

        if (!$personActive) {
            $status = 'INACTIVE';
            $label = 'Inactive';
        } elseif (!$hasRole) {
            $status = 'PROVISIONED';
            $label = 'Provisioned';
        } else {
            $status = 'ACTIVE';
            $label = 'Active';
        }

        return array(
            'status' => $status,
            'label' => $label,
            'role_name' => $hasRole ? implode(', ', $accessRow['role_names']) : 'Not Assigned',
            'team_name' => !empty($accessRow['team_names']) ? implode(', ', $accessRow['team_names']) : '',
            'person_id' => (int) $accessRow['person_id']
        );
    }

    /**
     * @param int $workspaceId
     * @return array
     */
    public function listInvitations($workspaceId)
    {
        $db = \Config\CustomerSupport_Database::ci();
        if (!$db->tableExists('cs_employee_invitations')) {
            return array();
        }

        return $db->table('cs_employee_invitations')
            ->where('workspace_id', (int) $workspaceId)
            ->orderBy('id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();
    }

    /**
     * @param int $workspaceId
     * @param string $email
     * @return array|null
     */
    public function findInvitation($workspaceId, $email)
    {
        $db = \Config\CustomerSupport_Database::ci();
        if (!$db->tableExists('cs_employee_invitations')) {
            return null;
        }

        $row = $db->table('cs_employee_invitations')
            ->where('workspace_id', (int) $workspaceId)
            ->where('email', strtolower(trim((string) $email)))
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * @param array $row
     * @return array
     */
    public function saveInvitation(array $row)
    {
        $db = \Config\CustomerSupport_Database::ci();
        if (!$db->tableExists('cs_employee_invitations')) {
            throw new \RuntimeException('Employee invitations are not ready. Apply the Customer Support company workspace migration.');
        }

        $now = date('Y-m-d H:i:s');
        $row['created_at'] = $now;
        $row['updated_at'] = $now;
        $db->table('cs_employee_invitations')->insert($this->invitationColumns($db, $row));
        $row['id'] = (int) $db->insertID();

        return $row;
    }

    /**
     * @param int $invitationId
     * @param int $workspaceId
     * @param array $changes
     * @return void
     */
    public function updateInvitation($invitationId, $workspaceId, array $changes)
    {
        $db = \Config\CustomerSupport_Database::ci();
        if (!$db->tableExists('cs_employee_invitations') || (int) $invitationId <= 0) {
            return;
        }
        $changes['updated_at'] = date('Y-m-d H:i:s');
        $db->table('cs_employee_invitations')
            ->where('id', (int) $invitationId)
            ->where('workspace_id', (int) $workspaceId)
            ->update($this->invitationColumns($db, $changes));
    }

    /**
     * @param \CodeIgniter\Database\BaseConnection $db
     * @param array $row
     * @return array
     */
    protected function invitationColumns($db, array $row)
    {
        $allowed = array();
        foreach ($row as $column => $value) {
            if ($db->fieldExists($column, 'cs_employee_invitations')) {
                $allowed[$column] = $value;
            }
        }
        return $allowed;
    }

    /**
     * Record one ERP provisioning attempt. Repeating the same key increments
     * the attempt count and does not insert a second row.
     *
     * @param array $row
     * @return array
     */
    public function recordAccessOperation(array $row)
    {
        $db = \Config\CustomerSupport_Database::ci();
        if (!$db->tableExists('cs_employee_access_operations')) {
            return array(
                'stored' => false,
                'status' => isset($row['status']) ? (string) $row['status'] : 'blocked'
            );
        }

        $workspaceId = isset($row['workspace_id']) ? (int) $row['workspace_id'] : 0;
        $key = isset($row['idempotency_key']) ? trim((string) $row['idempotency_key']) : '';
        $now = date('Y-m-d H:i:s');
        $existing = $db->table('cs_employee_access_operations')
            ->where('workspace_id', $workspaceId)
            ->where('idempotency_key', $key)
            ->get()
            ->getRowArray();

        if ($existing) {
            $attempts = isset($existing['attempt_count']) ? ((int) $existing['attempt_count'] + 1) : 2;
            $update = array(
                'status' => isset($row['status']) ? (string) $row['status'] : $existing['status'],
                'message' => isset($row['message']) ? (string) $row['message'] : $existing['message'],
                'attempt_count' => $attempts,
                'updated_at' => $now
            );
            $update = $this->accessOperationColumns($db, array_merge($row, $update));
            $db->table('cs_employee_access_operations')
                ->where('id', (int) $existing['id'])
                ->update($update);
            $existing['attempt_count'] = $attempts;
            $existing['stored'] = true;
            $existing['repeated'] = true;

            return $existing;
        }

        $insert = $this->accessOperationColumns($db, array(
            'workspace_id' => $workspaceId,
            'invitation_id' => !empty($row['invitation_id']) ? (int) $row['invitation_id'] : null,
            'factor_user_id' => !empty($row['factor_user_id']) ? (int) $row['factor_user_id'] : null,
            'erp_user_id' => !empty($row['erp_user_id']) ? (int) $row['erp_user_id'] : null,
            'actor_factor_user_id' => !empty($row['actor_factor_user_id']) ? (int) $row['actor_factor_user_id'] : null,
            'brand_code' => isset($row['brand_code']) ? (string) $row['brand_code'] : null,
            'branch_code' => isset($row['branch_code']) ? (string) $row['branch_code'] : null,
            'module_key' => isset($row['module_key']) ? (string) $row['module_key'] : null,
            'correlation_id' => isset($row['correlation_id']) ? (string) $row['correlation_id'] : null,
            'remote_confirmed' => !empty($row['remote_confirmed']) ? 1 : 0,
            'operation' => isset($row['operation']) ? (string) $row['operation'] : 'grant',
            'idempotency_key' => $key,
            'status' => isset($row['status']) ? (string) $row['status'] : 'blocked',
            'message' => isset($row['message']) ? (string) $row['message'] : '',
            'attempt_count' => 1,
            'created_at' => $now,
            'updated_at' => $now
        ));
        $db->table('cs_employee_access_operations')->insert($insert);
        $insert['id'] = (int) $db->insertID();
        $insert['stored'] = true;
        $insert['repeated'] = false;

        return $insert;
    }

    /**
     * @param \CodeIgniter\Database\BaseConnection $db
     * @param array $row
     * @return array
     */
    protected function accessOperationColumns($db, array $row)
    {
        $allowed = array();
        foreach ($row as $column => $value) {
            if ($db->fieldExists($column, 'cs_employee_access_operations')) {
                $allowed[$column] = $value;
            }
        }
        return $allowed;
    }
}
