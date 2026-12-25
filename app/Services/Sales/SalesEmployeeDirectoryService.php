<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Sales profile overlay on HRMS identity. Stores only employee_id references.
 */
class SalesEmployeeDirectoryService
{
    /** @var HrmsEmployeeService */
    protected $hrms;

    /** @var SalesBaseModel */
    protected $model;

    public function __construct(?HrmsEmployeeService $hrms = null, ?SalesBaseModel $model = null)
    {
        $this->hrms = $hrms ?: new HrmsEmployeeService();
        $this->model = $model ?: new SalesBaseModel();
    }

    public function list(array $context, array $filters = array()): array
    {
        $directory = $this->hrms->directory($context, $filters);
        if (!is_array($directory)) {
            $directory = array('available' => false, 'message' => 'Employee directory unavailable.', 'items' => array());
        }
        if (!isset($directory['items']) || !is_array($directory['items'])) {
            $directory['items'] = array();
        }
        $profiles = $this->loadProfiles($context);
        foreach ($directory['items'] as &$item) {
            if (!is_array($item)) {
                continue;
            }
            $eid = (int) ($item['employee_id'] ?? 0);
            $item['sales_profile'] = $profiles[$eid] ?? array();
            $item['sales_roles'] = $profiles[$eid]['roles'] ?? array();
        }
        unset($item);
        return $directory;
    }

    public function assertAssignableEmployeeId(int $employeeId, array $context): void
    {
        if ($employeeId <= 0) {
            throw new \InvalidArgumentException('Employee is required.');
        }
        $directory = $this->hrms->directory($context, array());
        if (empty($directory['available'])) {
            throw new \RuntimeException($directory['message'] ?: 'HRMS is unavailable.', 503);
        }
        foreach ($directory['items'] as $item) {
            if ((int) $item['employee_id'] === $employeeId) {
                if (empty($item['assignable'])) {
                    throw new \InvalidArgumentException('Inactive or exited employees cannot receive new assignments.');
                }
                return;
            }
        }
        throw new \InvalidArgumentException('Employee was not found in HRMS.');
    }

    protected function loadProfiles(array $context): array
    {
        if (!$this->model->tableExists('sales_employee_profiles')) {
            return array();
        }
        $builder = $this->model->db()->table('sales_employee_profiles');
        $this->model->applyTenant($builder, $context);
        $rows = $builder->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[(int) $row['employee_id']] = $row;
        }
        return $out;
    }
}
