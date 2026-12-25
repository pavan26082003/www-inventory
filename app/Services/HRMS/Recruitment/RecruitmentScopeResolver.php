<?php

namespace App\Services\HRMS\Recruitment;

/** Central scope resolver for Recruitment data visibility. */
class RecruitmentScopeResolver
{
    public static function candidateScopeMode(array $permissions): string
    {
        // Candidate/Application management does not imply company-wide visibility.
        // All-company scope is granted only by the explicit candidate/application scope
        // intent (plus the resolver's approved admin/legacy compatibility keys).
        if (RecruitmentPermissionResolver::can($permissions,'candidates.scope.all')) {
            return 'all';
        }
        if (RecruitmentPermissionResolver::can($permissions,'candidates.scope.department')) {
            return 'department';
        }
        return 'assigned';
    }
    public static function selectionScopeMode(array $permissions): string
    {
        if (RecruitmentPermissionResolver::can($permissions,'selection.scope.all')) {
            return 'all';
        }
        if (RecruitmentPermissionResolver::can($permissions,'selection.scope.department')) {
            return 'department';
        }
        return 'assigned';
    }
}
