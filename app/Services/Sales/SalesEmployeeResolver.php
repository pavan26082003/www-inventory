<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * One place that turns a Sales user id into a real ERP employee name.
 * PHP 7.4 compatible.
 */
class SalesEmployeeResolver
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    /**
     * Assignable people for dropdowns. Skips unresolved identities.
     *
     * @return array<int,array<string,mixed>>
     */
    public function assignable(array $context): array
    {
        $company = max(1, $this->model->companyId($context));
        if (!$this->model->tableExists('sales_user_roles')) {
            return array();
        }
        $roles = $this->model->db()->table('sales_user_roles ur')
            ->select('ur.user_id, r.name role_name, r.code role_code')
            ->join('sales_roles r', 'r.code = ur.role_key', 'inner')
            ->where('ur.status', 'active')
            ->get()->getResultArray();

        $byUser = array();
        foreach ($roles as $role) {
            $uid = (int) ($role['user_id'] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            if (!isset($byUser[$uid])) {
                $byUser[$uid] = $role;
            }
        }
        if (!$byUser) {
            return array();
        }

        $ids = array_keys($byUser);
        $names = $this->model->personLabels($ids);
        $teams = $this->teamsFor($ids);

        $out = array();
        foreach ($byUser as $uid => $role) {
            $name = trim((string) ($names[$uid] ?? ''));
            if ($name === '' || strcasecmp($name, 'Unmapped owner') === 0 || strcasecmp($name, 'Employee') === 0) {
                continue;
            }
            $openLeads = $this->countOpen('sales_leads', 'owner_user_id', $uid, array('Converted', 'Unqualified', 'Lost'));
            $openDeals = $this->countOpen('sales_deals', 'owner_user_id', $uid, array('Won', 'Lost', 'Cancelled', 'Closed Won', 'Closed Lost'));
            $openTasks = $this->countOpen('sales_work_tasks', 'assigned_to', $uid, array('Completed', 'Cancelled'));
            $parts = preg_split('/\s+/', $name);
            $initials = strtoupper(substr((string) ($parts[0] ?? 'U'), 0, 1) . substr((string) ($parts[1] ?? ''), 0, 1));
            $out[] = array(
                'id' => 'U-' . $uid,
                'user_id' => $uid,
                'employee_id' => 0,
                'factor_user_id' => $uid,
                'erp_user_id' => $uid,
                'employee_name' => $name,
                'name' => $name,
                'role' => (string) ($role['role_name'] ?? ''),
                'role_code' => (string) ($role['role_code'] ?? ''),
                'team' => (string) ($teams[$uid] ?? ''),
                'territory' => '',
                'status' => 'active',
                'initials' => $initials !== '' ? $initials : 'U',
                'assignable' => true,
                'open_leads' => $openLeads,
                'open_deals' => $openDeals,
                'open_tasks' => $openTasks,
            );
        }
        usort($out, function ($a, $b) {
            return strcasecmp((string) $a['name'], (string) $b['name']);
        });
        return $out;
    }

    /**
     * @param array<int,int> $ids
     * @return array<int,string>
     */
    protected function teamsFor(array $ids): array
    {
        if (!$ids || !$this->model->tableExists('sales_team_members') || !$this->model->tableExists('sales_teams')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_team_members m')
            ->select('m.user_id, t.name')
            ->join('sales_teams t', 't.id = m.team_id', 'inner')
            ->whereIn('m.user_id', $ids)
            ->where('m.status', 'active')
            ->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $uid = (int) $row['user_id'];
            if (!isset($out[$uid])) {
                $out[$uid] = (string) $row['name'];
            }
        }
        return $out;
    }

    protected function countOpen(string $table, string $column, int $uid, array $closed): int
    {
        if (!$this->model->tableExists($table)) {
            return 0;
        }
        try {
            return (int) $this->model->db()->table($table)
                ->where($column, $uid)
                ->whereNotIn('status', $closed)
                ->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
