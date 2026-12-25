<?php

namespace App\Services\Sales;

use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\HRMSBaseModel;

/**
 * Read-only adapter over HRMS. Does not copy employee records into Sales.
 * PHP 7.4 compatible.
 */
class HrmsEmployeeService
{
    /** @var HRMSBaseModel|null */
    protected $hrms;

    /** @var HRMSEmployeeModel|null */
    protected $employees;

    public function __construct()
    {
        try {
            $this->hrms = new HRMSBaseModel();
            $this->employees = new HRMSEmployeeModel();
        } catch (\Throwable $e) {
            log_message('error', 'HRMS adapter init failed: ' . $e->getMessage());
            $this->hrms = null;
            $this->employees = null;
        }
    }

    public function isAvailable(): bool
    {
        return $this->hrms !== null && $this->employees !== null;
    }

    /**
     * @return array{available:bool,message:string,items:array,total:int}
     */
    public function directory(array $context, array $filters = array()): array
    {
        if (!$this->isAvailable()) {
            return array(
                'available' => false,
                'message' => 'HRMS is temporarily unavailable. Employee directory cannot be loaded.',
                'items' => array(),
                'total' => 0,
            );
        }

        $brandId = (int) ($context['hrms_brand_id'] ?? $context['brand_id'] ?? 0);
        if ($brandId <= 0) {
            $brandId = 1;
        }

        try {
            $list = $this->employees->getEmployeesForList($brandId, $filters);
            if (!is_array($list)) {
                $list = array();
            }
            $items = array();
            foreach ($list as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $status = strtolower((string) ($row['status'] ?? ''));
                $canLogin = (string) ($row['can_login'] ?? '1') !== '0';
                $items[] = $this->mapEmployee($row, $status === 'active' && $canLogin);
            }
            return array(
                'available' => true,
                'message' => 'OK',
                'items' => $items,
                'total' => count($items),
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee directory failed: ' . $e->getMessage());
            return array(
                'available' => false,
                'message' => 'HRMS employee directory failed: ' . $e->getMessage(),
                'items' => array(),
                'total' => 0,
            );
        }
    }

    public function findByExternalUserId(int $externalUserId, array $context = array()): array
    {
        if (!$this->isAvailable() || $externalUserId <= 0) {
            return array();
        }
        try {
            $brandId = (int) ($context['hrms_brand_id'] ?? 0);
            return $this->hrms->getHrmsUserByExternalId($externalUserId, '', $brandId);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee lookup failed: ' . $e->getMessage());
            return array();
        }
    }

    public function isAssignable(array $employee): bool
    {
        $status = strtolower((string) ($employee['status'] ?? $employee['employment_status'] ?? ''));
        $canLogin = !empty($employee['can_login']) || !empty($employee['assignable']);
        if ($status !== '' && !in_array($status, array('active', '1'), true)) {
            return false;
        }
        if (isset($employee['assignable'])) {
            return (bool) $employee['assignable'];
        }
        return $canLogin || $status === 'active' || $status === '';
    }

    protected function mapEmployee(array $row, bool $assignable): array
    {
        $first = trim((string) ($row['first_name'] ?? ''));
        $last = trim((string) ($row['last_name'] ?? ''));
        $display = trim((string) ($row['display_name'] ?? ($first . ' ' . $last)));
        return array(
            'employee_id' => (int) ($row['id'] ?? $row['hrms_user_id'] ?? 0),
            'external_user_id' => (int) ($row['external_user_id'] ?? $row['factor_user_id'] ?? 0),
            'employee_code' => (string) ($row['employee_code'] ?? ''),
            'full_name' => $display,
            'official_email' => (string) ($row['work_email'] ?? $row['external_email'] ?? ''),
            'phone' => (string) ($row['mobile'] ?? $row['phone'] ?? ''),
            'profile_image' => (string) ($row['profile_photo_path'] ?? $row['profile_photo'] ?? $row['photo'] ?? ''),
            'employment_status' => (string) ($row['status'] ?? ''),
            'designation' => (string) ($row['designation_name'] ?? $row['designation'] ?? ''),
            'department' => (string) ($row['department_name'] ?? $row['department'] ?? ''),
            'branch' => (string) ($row['branch_name'] ?? $row['branch'] ?? ''),
            'company' => (string) ($row['company_name'] ?? ''),
            'brand' => (string) ($row['brand_name'] ?? ''),
            'reporting_manager' => (string) ($row['reporting_manager_name'] ?? $row['manager_name'] ?? ''),
            'joining_date' => (string) ($row['joining_date'] ?? ''),
            'work_location' => (string) ($row['work_location'] ?? $row['city'] ?? ''),
            'active' => $assignable,
            'assignable' => $assignable,
        );
    }
}
