<?php

namespace App\Services\HRMS\ExitManagement;

/** Explicit Exit permission intents. View-only permissions never authorize mutations. */
class ExitPermissionResolver
{
    public static function hasAny(array $permissions, array $keys): bool
    {
        if (in_array('*', $permissions, true)) { return true; }
        foreach ($keys as $key) {
            if (in_array($key, $permissions, true)) { return true; }
        }
        return false;
    }

    public static function keysFor(string $intent): array
    {
        $map = array(
            'exit.view' => array(
                'exit.view', 'exit.manage', 'exit.cases.create', 'exit.cases.approve',
                'exit.clearance.manage', 'exit.tasks.manage', 'exit.settlement.manage',
                'exit.cases.complete', 'exit.settings.view', 'exit.settings.manage',
                'exit.department_tasks.view', 'exit.department_tasks.manage',
                'exit.self.view', 'exit.self.create', 'exit.self.withdraw',
                'exit.manager.view', 'exit.manager.review', 'exit.cases.view',
                'exit.workbench.view',
            ),
            'exit.cases.create' => array('exit.cases.create', 'exit.manage'),
            'exit.cases.approve' => array('exit.cases.approve', 'exit.manage'),
            'exit.clearance.manage' => array('exit.clearance.manage', 'exit.manage'),
            'exit.tasks.manage' => array('exit.tasks.manage', 'exit.department_tasks.manage', 'exit.manage'),
            'exit.settlement.manage' => array('exit.settlement.manage', 'exit.manage'),
            'exit.cases.complete' => array('exit.cases.complete', 'exit.manage'),
            'exit.settings.view' => array('exit.settings.view', 'exit.settings.manage', 'exit.manage'),
            'exit.settings.manage' => array('exit.settings.manage', 'exit.manage'),
            'exit.department_tasks.view' => array('exit.department_tasks.view', 'exit.department_tasks.manage', 'exit.manage'),
            'exit.department_tasks.manage' => array('exit.department_tasks.manage', 'exit.manage'),
            'exit.intake.convert' => array(
                'exit.intake.convert',
                'exit.cases.create',
                'requests.manage',
                'requests.approve.assigned',
                'exit.manage',
            ),
            'exit.self.view' => array('exit.self.view', 'exit.self.create', 'exit.self.withdraw', 'exit.manage'),
            'exit.self.create' => array('exit.self.create', 'exit.cases.create', 'exit.manage'),
            'exit.self.withdraw' => array('exit.self.withdraw', 'exit.manage'),
            'exit.manager.view' => array('exit.manager.view', 'exit.manager.review', 'exit.manage'),
            'exit.manager.review' => array('exit.manager.review', 'exit.cases.approve', 'exit.manage'),
            'exit.v2.view' => array('exit.view', 'exit.manage', 'exit.cases.view', 'exit.cases.approve', 'exit.cases.complete', 'exit.workbench.view', 'exit.clearance.manage', 'exit.settlement.manage', 'exit.settings.view', 'exit.settings.manage', 'exit.insights.view'),
            'exit.cases.view' => array('exit.cases.view', 'exit.cases.approve', 'exit.cases.complete', 'exit.manage'),
            'exit.confidential.view' => array('exit.confidential.view', 'exit.manage'),
            'exit.workbench.view' => array('exit.workbench.view', 'exit.clearance.manage', 'exit.manage'),
            'exit.waivers.approve' => array('exit.waivers.approve', 'exit.manage'),
            'exit.documents.view' => array('exit.documents.view', 'exit.settlement.manage', 'exit.manage'),
            'exit.audit.view' => array('exit.audit.view', 'exit.manage'),
            'exit.insights.view' => array('exit.insights.view', 'exit.manage'),
            'exit.cases.reverse' => array('exit.cases.reverse', 'exit.manage'),
        );
        return isset($map[$intent]) ? $map[$intent] : array();
    }

    public static function can(array $permissions, string $intent): bool
    {
        $owned = array();
        foreach ($permissions as $permission) {
            $key = strtolower(trim((string) $permission));
            if ($key !== '') { $owned[$key] = true; }
        }
        if (isset($owned['*'])) { return true; }
        foreach (self::keysFor($intent) as $key) {
            if (isset($owned[strtolower($key)])) { return true; }
        }
        return false;
    }
}
