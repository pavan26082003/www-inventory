<?php

namespace App\Services\HRMS\Performance;

use App\Models\HRMS\Performance\PerformanceModel;

/**
 * Data-scope and permission helper for Performance V1.
 * Access follows the Roles & Permissions matrix. A wildcard grant still
 * opens the whole module. Company-wide actions use the settings, period,
 * and outcome keys. Team actions use the team, objective, and review keys.
 */
class PerformancePermissionService
{
    /** @var PerformanceModel */
    private $model;

    public function __construct(PerformanceModel $model)
    {
        $this->model = $model;
    }

    public function canOpenModule(array $context): bool
    {
        return $this->hasAnyPermission($context, array(
            '*',
            'performance.view',
            'performance.team.view',
            'performance.objectives.manage',
            'performance.objectives.verify',
            'performance.reviews.manage',
            'performance.recommendations.manage',
            'performance.settings.manage',
            'performance.periods.manage',
            'performance.outcomes.manage',
        ));
    }

    public function isHrOrAdmin(array $context): bool
    {
        return $this->hasAnyPermission($context, array(
            '*',
            'performance.settings.manage',
            'performance.periods.manage',
            'performance.outcomes.manage',
        ));
    }

    public function isManager(array $context): bool
    {
        if ($this->isHrOrAdmin($context)) {
            return true;
        }
        return $this->hasAnyPermission($context, array(
            'performance.team.view',
            'performance.objectives.manage',
            'performance.objectives.verify',
            'performance.reviews.manage',
            'performance.recommendations.manage',
        ));
    }

    public function canViewEmployee(array $context, int $employeeId): bool
    {
        $actorId = (int) ($context['hrms_user_id'] ?? 0);
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        if ($actorId <= 0 || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return false;
        }
        if ($employeeId === $actorId || $this->isHrOrAdmin($context)) {
            return true;
        }
        if (!$this->isManager($context)) {
            return false;
        }
        return $this->model->isReportingManager($brandId, $employeeId, $actorId);
    }

    public function canManageEmployeeObjectives(array $context, int $employeeId): bool
    {
        if ($this->isHrOrAdmin($context)) {
            return true;
        }
        if (!$this->isManager($context)) {
            return false;
        }
        if (!$this->hasAnyPermission($context, array('performance.objectives.manage', 'performance.team.view'))) {
            return false;
        }
        return $this->model->isReportingManager(
            \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''),
            $employeeId,
            (int) ($context['hrms_user_id'] ?? 0)
        );
    }

    public function canVerifyEmployeeObjective(array $context, int $employeeId): bool
    {
        $actorId = (int) ($context['hrms_user_id'] ?? 0);
        if ($actorId <= 0 || $employeeId <= 0 || $actorId === $employeeId) {
            // Nobody, including HR/Admin, can verify their own KRA/KPI evidence.
            return false;
        }
        if ($this->isHrOrAdmin($context)) {
            return true;
        }
        if (!$this->isManager($context)) {
            return false;
        }
        if (!$this->hasAnyPermission($context, array('performance.objectives.verify', 'performance.objectives.manage'))) {
            return false;
        }
        return $this->model->isReportingManager(
            \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''),
            $employeeId,
            (int) ($context['hrms_user_id'] ?? 0)
        );
    }

    public function canUpdateOwnProgress(array $context, int $employeeId): bool
    {
        $actorId = (int) ($context['hrms_user_id'] ?? 0);
        if ($actorId <= 0 || $employeeId <= 0) {
            return false;
        }
        if ($actorId === $employeeId) {
            return true;
        }
        // HR/managers may also correct progress through manager verification, not employee progress update.
        return false;
    }

    public function canManagePeriods(array $context): bool
    {
        return $this->hasAnyPermission($context, array('*', 'performance.periods.manage'));
    }

    public function canManageBands(array $context): bool
    {
        return $this->hasAnyPermission($context, array('*', 'performance.settings.manage'));
    }

    public function canManageSettings(array $context): bool
    {
        return $this->hasAnyPermission($context, array('*', 'performance.settings.manage'));
    }

    public function canRecordCheckin(array $context, int $employeeId): bool
    {
        return $this->canManageReview($context, $employeeId);
    }

    public function canManageDevelopment(array $context, int $employeeId): bool
    {
        return $this->canManageReview($context, $employeeId);
    }

    public function canManageReview(array $context, int $employeeId): bool
    {
        if ($this->isHrOrAdmin($context)) {
            return true;
        }
        if (!$this->isManager($context)) {
            return false;
        }
        if (!$this->hasPermission($context, 'performance.reviews.manage')) {
            return false;
        }
        return $this->model->isReportingManager(
            \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''),
            $employeeId,
            (int) ($context['hrms_user_id'] ?? 0)
        );
    }

    public function canRecommend(array $context, int $employeeId): bool
    {
        if ($this->isHrOrAdmin($context)) {
            return true;
        }
        if (!$this->hasPermission($context, 'performance.recommendations.manage')) {
            return false;
        }
        return $this->model->isReportingManager(
            \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''),
            $employeeId,
            (int) ($context['hrms_user_id'] ?? 0)
        );
    }

    public function canManageOutcomes(array $context): bool
    {
        return $this->hasAnyPermission($context, array('*', 'performance.outcomes.manage'));
    }

    public function hasPermission(array $context, string $permission): bool
    {
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        return in_array('*', $permissions, true) || in_array($permission, $permissions, true);
    }

    private function hasAnyPermission(array $context, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($context, (string) $permission)) {
                return true;
            }
        }
        return false;
    }

    private function roleKeys(array $context): array
    {
        $roles = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();
        if (empty($roles) && !empty($context['role_key'])) {
            $roles[] = (string) $context['role_key'];
        }
        $normalized = array();
        foreach ($roles as $role) {
            $key = strtolower(trim((string) $role));
            if ($key === '') { continue; }
            if (in_array($key, array('hr_admin','human_resources','hr_manager'), true)) { $key = 'hr'; }
            if (in_array($key, array('hrms_manager','department_manager','reporting_manager'), true)) { $key = 'manager'; }
            $normalized[] = $key;
        }
        return array_values(array_unique($normalized));
    }
}
