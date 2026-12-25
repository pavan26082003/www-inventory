<?php
/**
 * Field Operations sidebar visibility matrix (static logic mirror).
 * PHP 7.4 compatible. No DB.
 */
$root = dirname(__DIR__, 2);
$pass = 0;
$fail = 0;

function fo_nav_assert($cond, $name, &$pass, &$fail)
{
    if ($cond) {
        $pass++;
        echo "PASS  {$name}\n";
    } else {
        $fail++;
        echo "FAIL  {$name}\n";
    }
}

/**
 * Mirror of app/Views/Hrms/index.php FO nav conditions.
 *
 * @param array $access
 * @param array $permissions
 * @return array
 */
function fo_nav_decide(array $access, array $permissions)
{
    $hasPerm = function ($need) use ($permissions) {
        foreach ($need as $p) {
            if (in_array('*', $permissions, true) || in_array($p, $permissions, true)) {
                return true;
            }
        }
        return false;
    };

    $employee = !empty($access['is_field_agent']) || !empty($access['has_assigned_work']);
    $manager = !empty($access['can_manage'])
        || !empty($access['can_create_assignments'])
        || !empty($access['can_review'])
        || !empty($access['has_managed_work'])
        || $hasPerm(array('field_operations.view', 'field_operations.manage'));
    $settings = !empty($access['can_manage'])
        || !empty($access['can_configure_profiles'])
        || $hasPerm(array('field_operations.manage'));
    $group = $employee || $manager || $settings;

    return array(
        'group' => $group,
        'employee' => $employee,
        'manager' => $manager,
        'settings' => $settings,
        'dual' => $employee && $manager,
    );
}

// A. normal employee not field-enabled
$a = fo_nav_decide(array('is_field_agent' => false, 'has_assigned_work' => false), array());
fo_nav_assert(!$a['group'], 'A_no_fo_access_hides_group', $pass, $fail);

// B. field employee
$b = fo_nav_decide(array('is_field_agent' => true, 'has_assigned_work' => true), array());
fo_nav_assert($b['group'] && $b['employee'] && !$b['manager'] && !$b['settings'], 'B_field_employee_self_only', $pass, $fail);

// C. FO manager, not field employee (review via managed work)
$c = fo_nav_decide(array(
    'is_field_agent' => false,
    'has_assigned_work' => false,
    'has_managed_work' => true,
    'can_review' => true,
    'can_manage' => false,
), array());
fo_nav_assert($c['group'] && !$c['employee'] && $c['manager'] && !$c['settings'], 'C_manager_no_self', $pass, $fail);

// D. FO manager + manage
$d = fo_nav_decide(array(
    'is_field_agent' => false,
    'has_assigned_work' => false,
    'can_manage' => true,
    'can_configure_profiles' => true,
    'can_create_assignments' => true,
    'can_review' => true,
), array('field_operations.manage'));
fo_nav_assert($d['group'] && !$d['employee'] && $d['manager'] && $d['settings'], 'D_manage_with_settings_no_self', $pass, $fail);

// E. manager + field employee
$e = fo_nav_decide(array(
    'is_field_agent' => true,
    'has_assigned_work' => true,
    'can_manage' => true,
    'can_configure_profiles' => true,
    'can_review' => true,
), array('field_operations.manage'));
fo_nav_assert($e['dual'] && $e['employee'] && $e['manager'] && $e['settings'], 'E_dual_role_both_groups', $pass, $fail);

// F. admin not field-enabled (* / manage)
$f = fo_nav_decide(array(
    'is_field_agent' => false,
    'has_assigned_work' => false,
    'can_manage' => true,
    'can_configure_profiles' => true,
    // legacy flag that previously leaked employee nav
    'can_start_own_tracking' => true,
), array('*'));
fo_nav_assert($f['manager'] && $f['settings'] && !$f['employee'], 'F_admin_no_self_despite_can_start_own_tracking', $pass, $fail);

// G. admin + field employee
$g = fo_nav_decide(array(
    'is_field_agent' => true,
    'has_assigned_work' => false,
    'can_manage' => true,
    'can_configure_profiles' => true,
    'can_start_own_tracking' => true,
), array('*'));
fo_nav_assert($g['dual'] && $g['employee'] && $g['manager'] && $g['settings'], 'G_admin_plus_field_employee', $pass, $fail);

$index = file_get_contents($root . '/app/Views/Hrms/index.php');
$ctrl = file_get_contents($root . '/API/V1/HRMS/HRMSFieldOperationsApiController.php');
fo_nav_assert(strpos($index, 'foShowDualFoNav') !== false, 'INDEX_DUAL_FLAG', $pass, $fail);
fo_nav_assert(strpos($index, 'nav-sub-label') !== false, 'INDEX_SECTION_LABELS', $pass, $fail);
fo_nav_assert((bool) preg_match('/foShowEmployeeSelfNav\s*=\s*!empty\(\$fieldOperationsAccess\[\'is_field_agent\'\]\)/', $index), 'INDEX_EMPLOYEE_USES_IS_FIELD_AGENT', $pass, $fail);
fo_nav_assert(!preg_match('/foShowEmployeeSelfNav\s*=[\s\S]{0,240}can_start_own_tracking/', $index), 'INDEX_EMPLOYEE_NOT_CAN_START_OWN', $pass, $fail);
fo_nav_assert(strpos($ctrl, 'function guardEmployeeSelfService') !== false, 'CTRL_EMPLOYEE_SELF_GUARD', $pass, $fail);
fo_nav_assert((bool) preg_match('/employeeModes[\s\S]{0,200}guardEmployeeSelfService/', $ctrl), 'CTRL_MYWORK_USES_EMPLOYEE_GUARD', $pass, $fail);

echo "\nRESULT pass={$pass} fail={$fail}\n";
exit($fail > 0 ? 1 : 0);
