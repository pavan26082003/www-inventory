<?php

namespace App\Services\HRMS\HrCases;

/** Explicit HR Cases permission intents. View-only permissions never authorize mutations. */
class HrCasePermissionResolver
{
    public static function hasAny(array $permissions, array $keys): bool
    {
        if (in_array('*', $permissions, true)) {
            return true;
        }
        foreach ($keys as $key) {
            if (in_array($key, $permissions, true)) {
                return true;
            }
        }
        return false;
    }

    public static function keysFor(string $intent): array
    {
        $map = array(
            'hr_cases.view' => array(
                'hr_cases.view', 'hr_cases.manage', 'hr_cases.self.create', 'hr_cases.self.view',
                'hr_cases.manager.create', 'hr_cases.manager.view', 'hr_cases.triage',
                'hr_cases.investigate', 'hr_cases.assign', 'hr_cases.confidential.view',
                'hr_cases.evidence.manage', 'hr_cases.findings.manage', 'hr_cases.decide',
                'hr_cases.approve', 'hr_cases.escalate', 'hr_cases.settings.manage',
                'hr_cases.insights.view', 'hr_cases.audit.view', 'hr_cases.exit_referral',
                'hr_cases.pip_referral',
            ),
            'hr_cases.manage' => array('hr_cases.manage'),
            'hr_cases.self.create' => array('hr_cases.self.create', 'hr_cases.manage'),
            'hr_cases.self.view' => array('hr_cases.self.view', 'hr_cases.self.create', 'hr_cases.manage'),
            'hr_cases.manager.create' => array('hr_cases.manager.create', 'hr_cases.manage'),
            'hr_cases.manager.view' => array('hr_cases.manager.view', 'hr_cases.manager.create', 'hr_cases.manage'),
            'hr_cases.triage' => array('hr_cases.triage', 'hr_cases.manage'),
            'hr_cases.investigate' => array('hr_cases.investigate', 'hr_cases.manage'),
            'hr_cases.assign' => array('hr_cases.assign', 'hr_cases.triage', 'hr_cases.manage'),
            'hr_cases.confidential.view' => array('hr_cases.confidential.view', 'hr_cases.manage'),
            'hr_cases.evidence.manage' => array('hr_cases.evidence.manage', 'hr_cases.investigate', 'hr_cases.manage'),
            'hr_cases.findings.manage' => array('hr_cases.findings.manage', 'hr_cases.investigate', 'hr_cases.manage'),
            'hr_cases.decide' => array('hr_cases.decide', 'hr_cases.manage'),
            'hr_cases.approve' => array('hr_cases.approve', 'hr_cases.manage'),
            'hr_cases.escalate' => array('hr_cases.escalate', 'hr_cases.manage'),
            'hr_cases.settings.manage' => array('hr_cases.settings.manage', 'hr_cases.manage'),
            'hr_cases.insights.view' => array('hr_cases.insights.view', 'hr_cases.manage'),
            'hr_cases.audit.view' => array('hr_cases.audit.view', 'hr_cases.manage'),
            'hr_cases.exit_referral' => array('hr_cases.exit_referral', 'hr_cases.manage'),
            'hr_cases.pip_referral' => array('hr_cases.pip_referral', 'hr_cases.manage'),
        );
        return isset($map[$intent]) ? $map[$intent] : array();
    }

    public static function can(array $permissions, string $intent): bool
    {
        $owned = array();
        foreach ($permissions as $permission) {
            $key = strtolower(trim((string) $permission));
            if ($key !== '') {
                $owned[$key] = true;
            }
        }
        if (isset($owned['*'])) {
            return true;
        }
        foreach (self::keysFor($intent) as $key) {
            if (isset($owned[strtolower($key)])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Resolve the actor's default data scope. Capability permissions and data scope are
     * intentionally separate: having an investigation or approval capability must not
     * grant brand-wide case visibility.
     *
     * full         - HR Cases administrators.
     * operations   - HR intake/triage/assignment users with broad brand operational scope.
     * investigator - assigned owner/investigator cases only.
     * approver     - cases with an approval explicitly assigned to the actor.
     * decision     - decision work owned by the actor.
     * manager      - manager-scoped team cases.
     * self         - employee-safe own cases.
     * none         - no case-content scope.
     */
    public static function scopeMode(array $permissions): string
    {
        if (self::hasAny($permissions, array('*', 'hr_cases.manage'))) {
            return 'full';
        }

        if (self::hasAny($permissions, array(
            'hr_cases.triage', 'hr_cases.assign', 'hr_cases.escalate',
            'hr_cases.exit_referral', 'hr_cases.pip_referral',
        ))) {
            return 'operations';
        }

        // Investigators commonly also carry hr_cases.view and hr_cases.decide. Keep
        // their case-content scope assignment-bound unless they have an operations key.
        if (self::hasAny($permissions, array(
            'hr_cases.investigate', 'hr_cases.evidence.manage', 'hr_cases.findings.manage',
        ))) {
            return 'investigator';
        }

        // Approval users often carry hr_cases.view for workspace rendering. That must
        // not turn into brand-wide visibility.
        if (self::hasAny($permissions, array('hr_cases.approve'))) {
            return 'approver';
        }

        if (self::hasAny($permissions, array('hr_cases.decide'))) {
            return 'decision';
        }

        // Bare hr_cases.view is a UI/workspace capability flag only. Alone it must not
        // unlock brand-wide case content. Operational scope requires triage/assign/etc.
        // Approvers/investigators already resolved above when they also carry view.
        if (self::hasAny($permissions, array('hr_cases.manager.view', 'hr_cases.manager.create'))) {
            return 'manager';
        }
        if (self::hasAny($permissions, array('hr_cases.self.view', 'hr_cases.self.create'))) {
            return 'self';
        }
        return 'none';
    }
}
