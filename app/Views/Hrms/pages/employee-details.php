<?php
/**
 * HRMS Employee Details partial
 * File: app/Views/Hrms/pages/employee-details.php
 *
 * Context page for one employee profile.
 * - No employee_id: loads logged-in HRMS user's own profile.
 * - HR/Admin: can open any employee in brand.
 * - Manager/Supervisor: can open employees in their department.
 * - Employee: own profile only.
 * PHP 7.4 safe.
 */

if (!function_exists('edd_esc')) {
    function edd_esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('edd_label')) {
    function edd_label($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return 'Not set';
        }
        return ucwords(str_replace(array('_', '-'), ' ', $value));
    }
}

if (!function_exists('edd_date')) {
    function edd_date($value)
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
            return 'Not set';
        }
        $ts = strtotime($value);
        return $ts ? date('M d, Y', $ts) : 'Not set';
    }
}

if (!function_exists('edd_time')) {
    function edd_time($value)
    {
        $value = trim((string) $value);
        if ($value === '' || $value === 'Not set' || $value === '0000-00-00 00:00:00') {
            return 'Not set';
        }
        $ts = strtotime($value);
        return $ts ? date('h:i A', $ts) : $value;
    }
}

if (!function_exists('edd_month')) {
    function edd_month($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return 'Not set';
        }
        $ts = strtotime($value);
        return $ts ? date('M Y', $ts) : 'Not set';
    }
}

if (!function_exists('edd_money')) {
    function edd_money($value)
    {
        if ($value === null || $value === '') {
            return 'Not set';
        }
        return '₹' . number_format((float) $value, 2);
    }
}

if (!function_exists('edd_initials')) {
    function edd_initials($name)
    {
        $name = trim((string) $name);
        if ($name === '') {
            return 'NA';
        }
        $parts = preg_split('/\s+/', $name);
        $out = '';
        foreach ($parts as $part) {
            if ($part !== '') {
                $out .= strtoupper(substr($part, 0, 1));
            }
            if (strlen($out) >= 2) {
                break;
            }
        }
        return $out !== '' ? $out : 'NA';
    }
}

if (!function_exists('edd_tenure')) {
    function edd_tenure($date)
    {
        $date = trim((string) $date);
        if ($date === '' || $date === '0000-00-00') {
            return 'Not set';
        }
        try {
            $start = new DateTime($date);
            $now = new DateTime('today');
            if ($start > $now) {
                return 'Upcoming';
            }
            $diff = $start->diff($now);
            if ($diff->y > 0) {
                return $diff->y . 'y ' . $diff->m . 'm';
            }
            if ($diff->m > 0) {
                return $diff->m . 'm ' . $diff->d . 'd';
            }
            return $diff->d . 'd';
        } catch (Exception $e) {
            return 'Not set';
        }
    }
}

if (!function_exists('edd_public_photo')) {
    function edd_public_photo($path)
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }
        if (preg_match('#^(https?:)?//#i', $path) || strpos($path, 'data:') === 0) {
            return $path;
        }
        return function_exists('base_url') ? base_url(ltrim($path, '/')) : '/' . ltrim($path, '/');
    }
}

$employee = is_array($employeeDetails ?? null) ? $employeeDetails : array();
$adminProfileFallback = is_array($adminProfileFallback ?? null) ? $adminProfileFallback : array();
$showAdminProfileFallback = !empty($adminProfileFallback);
$attendance = is_array($attendanceSnapshot ?? null) ? $attendanceSnapshot : array();
$requests = is_array($requestsSnapshot ?? null) ? $requestsSnapshot : array();
$appraisal = is_array($appraisalSnapshot ?? null) ? $appraisalSnapshot : array();
$payroll = is_array($payrollSnapshot ?? null) ? $payrollSnapshot : array();
$profileForm = is_array($profileFormSnapshot ?? null) ? $profileFormSnapshot : array();
$employeeSearchList = is_array($employeeSearchList ?? null) ? $employeeSearchList : array();
$canSwitchEmployee = !empty($canSwitchEmployee);
$isOwnProfile = !empty($isOwnProfile);
$accessDenied = !empty($accessDenied);
$accessMessage = trim((string) ($accessMessage ?? ''));
$viewerScope = trim((string) ($viewerScope ?? 'self'));

$name = trim((string) ($employee['display_name'] ?? 'Employee Profile'));
$employeeId = (int) ($employee['id'] ?? 0);
$employeeCode = trim((string) ($employee['employee_code'] ?? ''));
$photo = trim((string) ($employee['profile_photo_path'] ?? ''));
$department = trim((string) ($employee['department_name'] ?? 'Not Assigned'));
$designation = trim((string) ($employee['designation_name'] ?? 'Not Assigned'));
$branch = trim((string) ($employee['branch_name'] ?? 'Not Assigned'));
$status = trim((string) ($employee['status'] ?? 'active'));
$employmentType = trim((string) ($employee['employment_type'] ?? ''));
$employmentStage = trim((string) ($employee['employment_stage'] ?? ''));
$attendancePercentage = (string) ($attendance['attendance_percentage'] ?? '0');
$latestCheckIn = edd_time($attendance['latest_check_in'] ?? '');
$latestCheckOut = edd_time($attendance['latest_check_out'] ?? '');

$canWorkActions = $canSwitchEmployee && !$isOwnProfile;
$canAdminActions = $viewerScope === 'all' && !$isOwnProfile;
$canLifecycleActions = $canAdminActions && $employeeId > 0;
$canMessageEmployee = $canSwitchEmployee && !$isOwnProfile;
$branchesRaw = is_array($branchesRaw ?? null) ? $branchesRaw : array();
$departmentsRaw = is_array($departmentsRaw ?? null) ? $departmentsRaw : array();
$designationsRaw = is_array($designationsRaw ?? null) ? $designationsRaw : array();
$employeeLifecycleUpdateUrl = trim((string) ($employeeLifecycleUpdateUrl ?? ''));

$heroSubtitle = implode(' · ', array_filter(array($designation, $department, $branch), function ($item) {
    return trim((string) $item) !== '' && strtolower(trim((string) $item)) !== 'not assigned';
}));
if ($heroSubtitle === '') {
    $heroSubtitle = 'Employee profile';
}

$profileRows = array(
    array('Employee Code', $employeeCode !== '' ? $employeeCode : 'Not set'),
    array('Work Email', $employee['work_email'] ?? 'Not set'),
    array('Personal Email', $employee['personal_email'] ?? 'Not set'),
    array('Mobile', $employee['mobile'] ?? 'Not set'),
    array('External Email', $employee['external_email'] ?? 'Not set'),
);

$addressRows = array(
    array('Current Address', $profileForm['current_address'] ?? ($profileForm['address'] ?? '')),
    array('Permanent Address', $profileForm['permanent_address'] ?? ''),
    array('City / State', trim(((string) ($profileForm['city'] ?? '')) . (((string) ($profileForm['city'] ?? '') !== '' && (string) ($profileForm['state'] ?? '') !== '') ? ', ' : '') . ((string) ($profileForm['state'] ?? '')))),
    array('Postal Code', $profileForm['postal_code'] ?? ''),
    array('Self-fill Status', edd_label($profileForm['status'] ?? '')),
    array('Submitted At', edd_date($profileForm['submitted_at'] ?? '')),
);

$workRows = array(
    array('Branch', $branch),
    array('Department', $department),
    array('Department Code', $employee['department_code'] ?? 'Not set'),
    array('Designation', $designation),
    array('Designation Code', $employee['designation_code'] ?? 'Not set'),
    array('Pay Grade / Level', trim(((string) ($employee['pay_grade'] ?? '')) . (((string) ($employee['pay_grade'] ?? '') !== '' && (string) ($employee['level_name'] ?? '') !== '') ? ' · ' : '') . ((string) ($employee['level_name'] ?? ''))) ?: 'Not set'),
    array('Role', $employee['role_names'] ?? 'Employee'),
    array('Biometric Code', $employee['biometric_code'] ?? 'Not set'),
);

$employmentRows = array(
    array('Employment Type', edd_label($employmentType)),
    array('Employment Stage', edd_label($employmentStage)),
    array('Joining Date', edd_date($employee['joining_date'] ?? '')),
    array('Tenure', edd_tenure($employee['joining_date'] ?? '')),
    array('Probation Start', edd_date($employee['probation_start_date'] ?? '')),
    array('Probation End', edd_date($employee['probation_end_date'] ?? '')),
    array('Confirmation Date', edd_date($employee['confirmation_date'] ?? '')),
    array('Contract Start', edd_date($employee['contract_start_date'] ?? '')),
    array('Contract End', edd_date($employee['contract_end_date'] ?? '')),
    array('Exit Date', edd_date($employee['exit_date'] ?? '')),
);

$appRows = array(
    array('Login Access', !empty($employee['can_login']) ? 'Enabled' : 'Disabled'),
    array('External User ID', !empty($employee['external_user_id']) ? $employee['external_user_id'] : 'Not linked'),
    array('Main Sync Status', edd_label($employee['main_user_sync_status'] ?? 'pending')),
    array('Sync Error', $employee['main_user_sync_error'] ?? 'Not set'),
    array('Synced At', edd_date($employee['main_user_synced_at'] ?? '')),
    array('Last Login', edd_date($employee['last_login_at'] ?? '')),
);

$searchJson = array();
foreach ($employeeSearchList as $item) {
    $itemId = (int) ($item['id'] ?? 0);
    if ($itemId <= 0) {
        continue;
    }
    $itemName = trim((string) ($item['display_name'] ?? 'Employee'));
    $itemMeta = trim(implode(' · ', array_filter(array($item['employee_code'] ?? '', $item['department_name'] ?? '', $item['designation_name'] ?? ''))));
    $searchJson[] = array(
        'id' => $itemId,
        'name' => $itemName,
        'meta' => $itemMeta !== '' ? $itemMeta : 'Employee',
        'email' => (string) ($item['work_email'] ?? ''),
        'photo' => edd_public_photo($item['profile_photo_path'] ?? ''),
        'initials' => edd_initials($itemName),
        'search' => strtolower($itemName . ' ' . $itemMeta . ' ' . ($item['work_email'] ?? '') . ' ' . ($item['mobile'] ?? '')),
    );
}
?>

<section class="edd-page" data-edd-page data-current-employee-id="<?= (int) $employeeId; ?>" data-viewer-scope="<?= edd_esc($viewerScope); ?>" data-can-switch="<?= $canSwitchEmployee ? '1' : '0'; ?>" data-lifecycle-url="<?= edd_esc($employeeLifecycleUpdateUrl); ?>">
    <style>
        .edd-page,
        .edd-page * { box-sizing: border-box; }

        .edd-page {
            --edd-surface: var(--ems-surface);
            --edd-surface-soft: var(--ems-surface-soft);
            --edd-control: var(--ems-control-bg);
            --edd-control-hover: var(--ems-control-hover-bg);
            --edd-text: var(--ems-text);
            --edd-text-deep: var(--ems-text-deep);
            --edd-muted: var(--ems-muted);
            --edd-muted-2: var(--ems-muted-2);
            --edd-border: var(--ems-border-card);
            --edd-border-soft: var(--ems-border-light);
            --edd-primary: var(--ems-primary);
            --edd-primary-soft: var(--ems-primary-soft);
            --edd-green: var(--ems-green);
            --edd-blue: var(--ems-blue);
            --edd-orange: var(--ems-orange);
            --edd-red: var(--ems-red);
            --edd-purple: var(--ems-purple);
            --edd-pink: var(--ems-pink);
            --edd-blue-soft: color-mix(in srgb, var(--ems-blue) 12%, var(--ems-surface));
            --edd-orange-soft: color-mix(in srgb, var(--ems-orange) 14%, var(--ems-surface));
            --edd-purple-soft: color-mix(in srgb, var(--ems-purple) 13%, var(--ems-surface));
            --edd-pink-soft: color-mix(in srgb, var(--ems-pink) 11%, var(--ems-surface));
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
            color: var(--edd-text);
            font-weight: 550;
        }

        .edd-page button,
        .edd-page input { font: inherit; }

        .edd-shell { display: grid; gap: 16px; }

        .edd-topbar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
            padding: 6px 2px 2px;
        }

        .edd-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--edd-primary);
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .01em;
        }

        .edd-title {
            margin-top: 7px;
            color: var(--edd-text-deep);
            font-size: clamp(23px, 2.5vw, 34px);
            line-height: 1.05;
            letter-spacing: -0.035em;
            font-weight: 600;
        }

        .edd-subtitle {
            margin-top: 7px;
            color: var(--edd-muted);
            font-size: 13px;
            line-height: 1.55;
            font-weight: 550;
        }

        .edd-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
        .edd-actions-center { justify-content: center; margin-top: 16px; grid-column: 1 / -1; }

        .edd-btn {
            min-height: 40px;
            padding: 0 14px;
            border-radius: 6px;
            border: 1px solid var(--ems-border-control);
            background: var(--edd-surface);
            color: var(--edd-text-deep);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background .18s ease, border-color .18s ease, transform .18s ease;
        }

        .edd-btn:hover { background: var(--edd-control-hover); border-color: var(--ems-border-control-hover); transform: translateY(-1px); }
        .edd-btn svg { width: 16px; height: 16px; }
        .edd-icon-btn { width: 34px; height: 34px; border-radius: 6px; border: 1px solid var(--ems-border-control); background: var(--edd-surface); color: var(--edd-muted); display: inline-flex; align-items: center; justify-content: center; cursor: pointer; }
        .edd-icon-btn:hover { background: var(--edd-control-hover); }
        .edd-btn-primary { color: var(--ems-surface); border-color: transparent; background: var(--ems-primary-gradient); }
        .edd-btn-blue { color: var(--edd-blue); background: var(--edd-blue-soft); border-color: color-mix(in srgb, var(--edd-blue) 24%, var(--edd-border)); }
        .edd-btn-orange { color: color-mix(in srgb, var(--edd-orange) 84%, var(--edd-text-deep)); background: var(--edd-orange-soft); border-color: color-mix(in srgb, var(--edd-orange) 26%, var(--edd-border)); }

        .edd-profile-card,
        .edd-card,
        .edd-shortcut,
        .edd-insight {
            background: var(--edd-surface);
            border: 1px solid var(--edd-border);
            border-radius: var(--ems-radius-xl);
            box-shadow: var(--ems-shadow-card);
        }

        .edd-profile-card {
            position: relative;
            overflow: hidden;
            display: grid;
            grid-template-columns: 180px minmax(0, 1fr) 292px;
            gap: 22px;
            align-items: stretch;
            padding: 22px;
            background:
                radial-gradient(circle at 0 0, color-mix(in srgb, var(--edd-primary) 14%, transparent), transparent 34%),
                linear-gradient(135deg, var(--edd-surface), var(--edd-surface-soft));
        }

        .edd-photo-wrap { display: grid; align-content: start; gap: 10px; }

        .edd-avatar {
            width: 154px;
            height: 192px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--ems-surface);
            background: var(--ems-primary-gradient);
            font-size: 34px;
            font-weight: 600;
            overflow: hidden;
            box-shadow: 0 16px 34px color-mix(in srgb, var(--edd-primary) 22%, transparent);
            border: 1px solid color-mix(in srgb, var(--edd-primary) 28%, var(--edd-border));
        }

        .edd-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .edd-photo-caption { color: var(--edd-muted); font-size: 11px; font-weight: 550; line-height: 1.45; }

        .edd-profile-main { min-width: 0; display: flex; flex-direction: column; justify-content: center; }
        .edd-name-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .edd-name { color: var(--edd-text-deep); font-size: clamp(25px, 2.8vw, 40px); font-weight: 600; letter-spacing: -0.04em; line-height: 1.05; }
        .edd-status { min-height: 26px; padding: 0 10px; border-radius: 5px; display: inline-flex; align-items: center; background: var(--edd-primary-soft); color: var(--edd-primary); font-size: 12px; font-weight: 600; }
        .edd-hero-sub { margin-top: 9px; color: var(--edd-muted); font-size: 13px; font-weight: 550; line-height: 1.45; }
        .edd-tags { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 14px; }
        .edd-tag { min-height: 28px; padding: 0 10px; border-radius: 5px; border: 1px solid var(--edd-border-soft); background: var(--edd-surface); color: var(--edd-muted); font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; }
        .edd-tag-blue { color: var(--edd-blue); background: var(--edd-blue-soft); }
        .edd-tag-orange { color: color-mix(in srgb, var(--edd-orange) 82%, var(--edd-text-deep)); background: var(--edd-orange-soft); }
        .edd-tag-purple { color: var(--edd-purple); background: var(--edd-purple-soft); }

        .edd-hero-metrics { display: grid; gap: 10px; align-content: center; }
        .edd-hero-metric { padding: 13px; border-radius: 8px; border: 1px solid var(--edd-border-soft); background: var(--edd-surface); }
        .edd-hero-metric strong { display: block; color: var(--edd-text-deep); font-size: 20px; font-weight: 600; letter-spacing: -0.03em; }
        .edd-hero-metric span { display: block; margin-top: 4px; color: var(--edd-muted); font-size: 12px; font-weight: 550; }
        .edd-hero-metric.is-blue { background: var(--edd-blue-soft); }
        .edd-hero-metric.is-orange { background: var(--edd-orange-soft); }
        .edd-hero-metric.is-purple { background: var(--edd-purple-soft); }

        .edd-self-note {
            padding: 14px 16px;
            border-radius: var(--ems-radius-lg);
            background: var(--edd-blue-soft);
            border: 1px solid color-mix(in srgb, var(--edd-blue) 20%, var(--edd-border));
            color: var(--edd-muted);
            font-size: 12.5px;
            line-height: 1.55;
            font-weight: 550;
        }
        .edd-self-note strong { color: var(--edd-text-deep); font-weight: 600; }
        .edd-self-note-spaced { margin-top: 16px; }

        .edd-shortcuts { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; }
        .edd-shortcut { min-width: 0; padding: 14px; display: flex; flex-direction: column; gap: 10px; cursor: pointer; text-align: left; transition: transform .18s ease, box-shadow .18s ease; }
        .edd-shortcut:hover { transform: translateY(-1px); box-shadow: var(--ems-shadow-card-hover); }
        .edd-shortcut-top { display: flex; justify-content: space-between; gap: 10px; align-items: flex-start; }
        .edd-shortcut-icon { width: 36px; height: 36px; border-radius: 8px; display: grid; place-items: center; color: var(--edd-primary); background: var(--edd-primary-soft); }
        .edd-shortcut-icon svg { width: 17px; height: 17px; }
        .edd-shortcut.is-blue .edd-shortcut-icon { color: var(--edd-blue); background: var(--edd-blue-soft); }
        .edd-shortcut.is-orange .edd-shortcut-icon { color: color-mix(in srgb, var(--edd-orange) 82%, var(--edd-text-deep)); background: var(--edd-orange-soft); }
        .edd-shortcut.is-purple .edd-shortcut-icon { color: var(--edd-purple); background: var(--edd-purple-soft); }
        .edd-shortcut.is-pink .edd-shortcut-icon { color: var(--edd-pink); background: var(--edd-pink-soft); }
        .edd-shortcut strong { color: var(--edd-text-deep); font-size: 14px; font-weight: 600; }
        .edd-shortcut span { color: var(--edd-muted); font-size: 12px; font-weight: 550; line-height: 1.45; }
        .edd-shortcut small { color: var(--edd-primary); font-size: 12px; font-weight: 600; }

        .edd-layout { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(340px, .85fr); gap: 16px; }
        .edd-card { padding: 16px; min-width: 0; }
        .edd-card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 12px; }
        .edd-card-title { color: var(--edd-text-deep); font-size: 15px; font-weight: 600; letter-spacing: -0.015em; }
        .edd-card-note { margin-top: 4px; color: var(--edd-muted); font-size: 12px; font-weight: 550; line-height: 1.45; }
        .edd-row-list { display: grid; gap: 8px; }
        .edd-info-row { min-height: 40px; display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 9px 10px; border-radius: 8px; background: var(--edd-surface-soft); border: 1px solid var(--edd-border-soft); }
        .edd-info-row span { color: var(--edd-muted); font-size: 12px; font-weight: 550; }
        .edd-info-row strong { color: var(--edd-text-deep); font-size: 13px; font-weight: 600; text-align: right; word-break: break-word; }
        .edd-info-row.is-wide { align-items: flex-start; flex-direction: column; }
        .edd-info-row.is-wide strong { text-align: left; line-height: 1.5; }

        .edd-card-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .edd-metric-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .edd-metric { padding: 12px; border-radius: 8px; background: var(--edd-surface-soft); border: 1px solid var(--edd-border-soft); }
        .edd-metric strong { display: block; color: var(--edd-text-deep); font-size: 20px; font-weight: 600; letter-spacing: -0.03em; }
        .edd-metric span { display: block; margin-top: 4px; color: var(--edd-muted); font-size: 12px; font-weight: 550; }
        .edd-metric.is-blue { background: var(--edd-blue-soft); }
        .edd-metric.is-orange { background: var(--edd-orange-soft); }
        .edd-metric.is-purple { background: var(--edd-purple-soft); }

        .edd-insights { display: grid; gap: 12px; }
        .edd-insight { padding: 14px; display: grid; gap: 8px; }
        .edd-insight-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .edd-insight h3 { color: var(--edd-text-deep); font-size: 14px; font-weight: 600; }
        .edd-insight-icon { width: 34px; height: 34px; border-radius: 8px; display: grid; place-items: center; color: var(--edd-primary); background: var(--edd-primary-soft); }
        .edd-insight-icon svg { width: 17px; height: 17px; }

        .edd-denied { min-height: 420px; display: grid; place-items: center; }
        .edd-denied-card { max-width: 560px; padding: 28px; text-align: center; background: var(--edd-surface); border: 1px solid var(--edd-border); border-radius: var(--ems-radius-xl); box-shadow: var(--ems-shadow-card); }
        .edd-denied-icon { width: 54px; height: 54px; margin: 0 auto 14px; border-radius: 8px; display: grid; place-items: center; background: var(--edd-primary-soft); color: var(--edd-primary); }
        .edd-denied-icon svg { width: 24px; height: 24px; }
        .edd-denied-card h2 { color: var(--edd-text-deep); font-size: 23px; font-weight: 600; letter-spacing: -0.03em; }
        .edd-denied-card p { margin-top: 8px; color: var(--edd-muted); font-size: 13px; font-weight: 550; line-height: 1.6; }

        .edd-global-results {
            position: fixed;
            z-index: 10020;
            display: none;
            max-height: 360px;
            overflow: auto;
            padding: 8px;
            border-radius: 8px;
            background: var(--edd-surface);
            border: 1px solid var(--edd-border);
            box-shadow: var(--ems-shadow-card-hover);
        }
        .edd-global-results.is-open { display: grid; gap: 6px; }
        .edd-global-item { width: 100%; display: grid; grid-template-columns: 34px minmax(0, 1fr) auto; align-items: center; gap: 10px; padding: 9px; border: 0; border-radius: 8px; color: var(--edd-text); background: transparent; text-align: left; cursor: pointer; }
        .edd-global-item:hover { background: var(--edd-control-hover); }
        .edd-global-avatar { width: 34px; height: 34px; border-radius: 8px; display: grid; place-items: center; color: var(--ems-surface); background: var(--ems-primary-gradient); font-size: 12px; font-weight: 600; overflow: hidden; }
        .edd-global-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .edd-global-copy { min-width: 0; }
        .edd-global-chevron { width: 15px; height: 15px; }
        .edd-global-name { color: var(--edd-text-deep); font-size: 13px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .edd-global-meta { margin-top: 3px; color: var(--edd-muted); font-size: 11px; font-weight: 550; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }


        .edd-admin-card {
            width: min(780px, calc(100vw - 40px));
            display: grid;
            grid-template-columns: 108px minmax(0, 1fr);
            gap: 22px;
            align-items: center;
            text-align: left;
        }
        .edd-admin-avatar {
            width: 108px;
            height: 132px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            overflow: hidden;
            color: var(--ems-surface);
            background: var(--ems-primary-gradient);
            box-shadow: var(--ems-shadow-card);
            font-size: 30px;
            font-weight: 650;
        }
        .edd-admin-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .edd-admin-kicker { display: inline-flex; align-items: center; gap: 8px; color: var(--edd-primary); font-size: 13px; font-weight: 650; margin-bottom: 8px; }
        .edd-admin-title { margin: 0; color: var(--edd-text-deep); font-size: clamp(26px, 3vw, 38px); line-height: 1.05; letter-spacing: -.04em; font-weight: 650; }
        .edd-admin-subtitle { margin: 8px 0 0; color: var(--edd-muted); font-size: 14px; font-weight: 550; line-height: 1.6; }
        .edd-admin-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .edd-admin-chip { display: inline-flex; align-items: center; gap: 7px; padding: 8px 11px; border-radius: 5px; background: var(--edd-primary-soft); color: var(--edd-primary); font-size: 12px; font-weight: 650; border: 1px solid var(--edd-border-soft); }
        .edd-admin-grid { grid-column: 1 / -1; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-top: 2px; }
        .edd-admin-field { padding: 13px 14px; border-radius: 8px; border: 1px solid var(--edd-border); background: var(--edd-surface); }
        .edd-admin-field span { display: block; color: var(--edd-muted); font-size: 11px; font-weight: 650; text-transform: uppercase; letter-spacing: .04em; }
        .edd-admin-field strong { display: block; margin-top: 5px; color: var(--edd-text-deep); font-size: 14px; font-weight: 650; word-break: break-word; }


        .edd-shortcut.is-cyan .edd-shortcut-icon { color: var(--edd-blue); background: var(--edd-blue-soft); }
        .edd-card-head-actions { display: flex; align-items: center; gap: 8px; }
        .edd-btn-mini { min-height: 32px; padding: 0 10px; font-size: 12px; border-radius: 6px; }
        .edd-empty-text { color: var(--edd-muted); font-size: 12px; font-weight: 550; line-height: 1.5; }
        .edd-modal-backdrop { position: fixed; inset: 0; z-index: 2600; display: none; align-items: center; justify-content: center; padding: 18px; background: var(--ems-backdrop-bg); }
        .edd-modal-backdrop.is-open { display: flex; }
        .edd-modal { width: min(760px, 100%); max-height: calc(100vh - 36px); display: flex; flex-direction: column; overflow: hidden; border-radius: 8px; background: var(--edd-surface); border: 1px solid var(--edd-border); box-shadow: var(--ems-shadow-card-hover); }
        .edd-modal-head, .edd-modal-foot { flex: 0 0 auto; display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding: 14px 16px; border-bottom: 1px solid var(--edd-border-soft); }
        .edd-modal-foot { border-bottom: 0; border-top: 1px solid var(--edd-border-soft); justify-content: flex-end; }
        .edd-modal-title { margin: 0; color: var(--edd-text-deep); font-size: 16px; font-weight: 600; letter-spacing: -0.015em; }
        .edd-modal-note { margin-top: 4px; color: var(--edd-muted); font-size: 12px; font-weight: 550; line-height: 1.5; }
        .edd-modal-body { flex: 1 1 auto; overflow: auto; padding: 16px; }
        .edd-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .edd-field { display: grid; gap: 6px; min-width: 0; }
        .edd-field.is-wide { grid-column: 1 / -1; }
        .edd-field label { color: var(--edd-muted); font-size: 12px; font-weight: 600; }
        .edd-input, .edd-select, .edd-textarea { width: 100%; min-height: 40px; border-radius: 6px; border: 1px solid var(--ems-border-control); background: var(--edd-control); color: var(--edd-text-deep); padding: 0 11px; font-size: 13px; font-weight: 550; outline: 0; }
        .edd-textarea { min-height: 84px; padding: 10px 11px; resize: vertical; }
        .edd-input:focus, .edd-select:focus, .edd-textarea:focus { border-color: var(--ems-border-focus); box-shadow: var(--ems-shadow-focus); background: var(--edd-surface); }
        .edd-inline-message { display: none; margin-top: 10px; padding: 10px 11px; border-radius: 6px; font-size: 12px; font-weight: 550; line-height: 1.45; }
        .edd-inline-message.is-open { display: block; }
        .edd-inline-message.is-error { color: var(--edd-red); background: var(--ems-red-soft); }
        .edd-inline-message.is-success { color: var(--edd-green); background: var(--ems-green-soft); }

        @media (max-width: 1240px) {
            .edd-profile-card { grid-template-columns: 170px minmax(0, 1fr); }
            .edd-hero-metrics { grid-column: 1 / -1; grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .edd-shortcuts { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .edd-layout { grid-template-columns: 1fr; }
        }
        @media (max-width: 820px) {
            .edd-topbar { flex-direction: column; }
            .edd-actions { justify-content: flex-start; width: 100%; }
            .edd-profile-card { grid-template-columns: 1fr; }
            .edd-avatar { width: 144px; height: 178px; }
            .edd-hero-metrics { grid-template-columns: 1fr; }
            .edd-shortcuts { grid-template-columns: 1fr; }
            .edd-card-grid { grid-template-columns: 1fr; }
            .edd-metric-grid { grid-template-columns: 1fr 1fr; }
            .edd-info-row { align-items: flex-start; flex-direction: column; gap: 4px; }
            .edd-info-row strong { text-align: left; }
            .edd-admin-card { grid-template-columns: 1fr; }
            .edd-admin-grid { grid-template-columns: 1fr; }
            .edd-form-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 480px) {
            .edd-metric-grid { grid-template-columns: 1fr; }
        }
    </style>

    <?php if ($showAdminProfileFallback): ?>
        <?php
            $adminName = trim((string) ($adminProfileFallback['name'] ?? 'Admin Profile'));
            $adminEmail = trim((string) ($adminProfileFallback['email'] ?? ''));
            $adminPhoto = edd_public_photo($adminProfileFallback['photo'] ?? '');
            $adminRoleText = edd_label($adminProfileFallback['access_level'] ?? ($adminProfileFallback['user_type'] ?? 'Admin'));
            $adminRoleNames = is_array($adminProfileFallback['role_names'] ?? null) ? $adminProfileFallback['role_names'] : array();
            $adminRoleLabel = !empty($adminRoleNames) ? implode(', ', $adminRoleNames) : $adminRoleText;
            $adminStatus = edd_label($adminProfileFallback['status'] ?? 'active');
        ?>
        <div class="edd-denied">
            <article class="edd-denied-card edd-admin-card">
                <div class="edd-admin-avatar">
                    <?php if ($adminPhoto !== ''): ?>
                        <img src="<?= edd_esc($adminPhoto); ?>" alt="<?= edd_esc($adminName); ?>">
                    <?php else: ?>
                        <?= edd_esc(edd_initials($adminName)); ?>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="edd-admin-kicker"><i data-lucide="shield-check"></i> Admin Profile</div>
                    <h2 class="edd-admin-title"><?= edd_esc($adminName); ?></h2>
                    <p class="edd-admin-subtitle">
                        <?= edd_esc($adminProfileFallback['note'] ?? 'This user has HRMS admin access from ERP. Full attendance/payroll details are available only for normal employee profiles.'); ?>
                    </p>
                    <div class="edd-admin-chips">
                        <span class="edd-admin-chip"><i data-lucide="badge-check"></i><?= edd_esc($adminRoleLabel); ?></span>
                        <span class="edd-admin-chip"><i data-lucide="activity"></i><?= edd_esc($adminStatus); ?></span>
                        <?php if ($adminEmail !== ''): ?>
                            <span class="edd-admin-chip"><i data-lucide="mail"></i><?= edd_esc($adminEmail); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="edd-admin-grid">
                    <div class="edd-admin-field">
                        <span>ERP User ID</span>
                        <strong><?= (int) ($adminProfileFallback['erp_user_id'] ?? 0); ?></strong>
                    </div>
                    <div class="edd-admin-field">
                        <span>HRMS Profile ID</span>
                        <strong><?= (int) ($adminProfileFallback['hrms_profile_id'] ?? 0); ?></strong>
                    </div>
                    <div class="edd-admin-field">
                        <span>Access Type</span>
                        <strong><?= edd_esc(edd_label($adminProfileFallback['user_type'] ?? 'admin')); ?></strong>
                    </div>
                    <div class="edd-admin-field">
                        <span>Brand</span>
                        <strong><?= edd_esc($adminProfileFallback['brand_name'] ?: 'Current HRMS brand'); ?></strong>
                    </div>
                    <div class="edd-admin-field">
                        <span>Branch</span>
                        <strong><?= edd_esc($adminProfileFallback['branch_name'] ?: 'Not assigned'); ?></strong>
                    </div>
                    <div class="edd-admin-field">
                        <span>Designation</span>
                        <strong><?= edd_esc($adminProfileFallback['designation_name'] ?: 'Admin / Owner'); ?></strong>
                    </div>
                </div>

                <div class="edd-actions edd-actions-center">
                    <button type="button" class="edd-btn" data-edd-route="employee-list"><i data-lucide="arrow-left"></i>Employee List</button>
                    <button type="button" class="edd-btn edd-btn-primary" data-edd-route="settings"><i data-lucide="settings"></i>Settings</button>
                    <button type="button" class="edd-btn" data-edd-route="roles-permissions"><i data-lucide="shield-check"></i>Roles</button>
                </div>
            </article>
        </div>
    <?php elseif ($accessDenied || empty($employee)): ?>
        <div class="edd-denied">
            <article class="edd-denied-card">
                <div class="edd-denied-icon"><i data-lucide="shield-alert"></i></div>
                <h2>Employee details unavailable</h2>
                <p><?= edd_esc($accessMessage !== '' ? $accessMessage : 'You can only open your own employee profile unless your role has access to other employees.'); ?></p>
                <div class="edd-actions edd-actions-center">
                    <button type="button" class="edd-btn edd-btn-primary" data-edd-route="employee-details" data-edd-clear-employee="1"><i data-lucide="user-round"></i>Open my profile</button>
                    <?php if ($canSwitchEmployee): ?>
                        <button type="button" class="edd-btn" data-edd-route="employee-list"><i data-lucide="arrow-left"></i>Back to list</button>
                    <?php endif; ?>
                </div>
            </article>
        </div>
    <?php else: ?>
        <script type="application/json" data-edd-global-search-data><?= json_encode($searchJson, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?></script>

        <div class="edd-shell">
            <header class="edd-topbar">
                <div>
                    <div class="edd-kicker"><i data-lucide="user-round-check"></i><?= $isOwnProfile ? 'My Profile' : 'Employee Profile'; ?></div>
                    <h1 class="edd-title">Employee Details</h1>
                    <p class="edd-subtitle"><?= $isOwnProfile ? 'Profile record for the logged-in employee.' : 'Employee profile record with work, access, attendance, payroll, and review snapshots.'; ?></p>
                </div>
                <div class="edd-actions">
                    <?php if ($canSwitchEmployee): ?>
                        <button type="button" class="edd-btn" data-edd-route="employee-list"><i data-lucide="arrow-left"></i>Employee List</button>
                    <?php endif; ?>
                    <?php if ($canMessageEmployee): ?>
                        <button type="button" class="edd-btn edd-btn-blue" data-edd-route="messages"><i data-lucide="message-circle"></i>Message</button>
                    <?php endif; ?>
                    <?php if ($canWorkActions): ?>
                        <button type="button" class="edd-btn" data-edd-route="daily-attendance"><i data-lucide="calendar-check"></i>Daily</button>
                        <button type="button" class="edd-btn" data-edd-route="work-hive"><i data-lucide="workflow"></i>WorkHive</button>
                    <?php endif; ?>
                    <?php if ($canLifecycleActions): ?>
                        <button type="button" class="edd-btn edd-btn-orange" data-edd-open-lifecycle><i data-lucide="repeat-2"></i>Change Position</button>
                    <?php endif; ?>
                    <?php if ($canAdminActions): ?>
                        <button type="button" class="edd-btn edd-btn-primary" data-edd-route="salary-structure"><i data-lucide="wallet-cards"></i>Salary</button>
                    <?php endif; ?>
                </div>
            </header>

            <article class="edd-profile-card">
                <div class="edd-photo-wrap">
                    <div class="edd-avatar">
                        <?php if ($photo !== ''): ?>
                            <img src="<?= edd_esc(edd_public_photo($photo)); ?>" alt="<?= edd_esc($name); ?> profile photo">
                        <?php else: ?>
                            <?= edd_esc(edd_initials($name)); ?>
                        <?php endif; ?>
                    </div>
                    <div class="edd-photo-caption">Employee profile photo</div>
                </div>

                <div class="edd-profile-main">
                    <div class="edd-name-row">
                        <h2 class="edd-name"><?= edd_esc($name); ?></h2>
                        <span class="edd-status"><?= edd_esc(edd_label($status)); ?></span>
                    </div>
                    <p class="edd-hero-sub"><?= edd_esc($heroSubtitle); ?></p>
                    <div class="edd-tags">
                        <span class="edd-tag edd-tag-blue"><?= edd_esc($employeeCode !== '' ? $employeeCode : 'No employee code'); ?></span>
                        <span class="edd-tag"><?= edd_esc(edd_label($employmentType)); ?></span>
                        <span class="edd-tag edd-tag-orange"><?= edd_esc(edd_label($employmentStage)); ?></span>
                        <span class="edd-tag edd-tag-purple"><?= !empty($employee['can_login']) ? 'Login enabled' : 'Login disabled'; ?></span>
                    </div>
                    <?php if ($isOwnProfile): ?>
                        <div class="edd-self-note edd-self-note-spaced">
                            <strong>Employee self-view:</strong> shortcuts are kept on the Employee Dashboard. This page stays as the complete profile record.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="edd-hero-metrics">
                    <div class="edd-hero-metric is-blue"><strong><?= edd_esc($attendancePercentage); ?>%</strong><span>Attendance</span></div>
                    <div class="edd-hero-metric is-orange"><strong><?= edd_esc(edd_tenure($employee['joining_date'] ?? '')); ?></strong><span>Tenure</span></div>
                    <div class="edd-hero-metric is-purple"><strong><?= !empty($employee['external_user_id']) ? 'Linked' : 'Pending'; ?></strong><span>Main app access</span></div>
                </div>
            </article>

            <?php if ($canWorkActions): ?>
                <section class="edd-shortcuts" aria-label="Employee actions">
                    <?php if ($canMessageEmployee): ?>
                        <button type="button" class="edd-shortcut is-blue" data-edd-route="messages">
                            <span class="edd-shortcut-top"><span class="edd-shortcut-icon"><i data-lucide="message-circle"></i></span><small>Start</small></span>
                            <strong>Message</strong>
                            <span>Open conversation context for this employee.</span>
                        </button>
                    <?php endif; ?>
                    <button type="button" class="edd-shortcut" data-edd-route="monthly-attendance">
                        <span class="edd-shortcut-top"><span class="edd-shortcut-icon"><i data-lucide="calendar-days"></i></span><small>Open</small></span>
                        <strong>Attendance</strong>
                        <span><?= edd_esc(($attendance['present_days'] ?? '0') . ' present · ' . ($attendance['late_days'] ?? '0') . ' late'); ?></span>
                    </button>
                    <button type="button" class="edd-shortcut is-cyan" data-edd-route="work-hive">
                        <span class="edd-shortcut-top"><span class="edd-shortcut-icon"><i data-lucide="workflow"></i></span><small>Open</small></span>
                        <strong>WorkHive</strong>
                        <span>Open work activity, productivity, and task context.</span>
                    </button>
                    <button type="button" class="edd-shortcut is-purple" data-edd-route="requests">
                        <span class="edd-shortcut-top"><span class="edd-shortcut-icon"><i data-lucide="inbox"></i></span><small>Open</small></span>
                        <strong>Requests</strong>
                        <span><?= edd_esc(($requests['pending'] ?? 0) . ' pending · ' . ($requests['approved'] ?? 0) . ' approved'); ?></span>
                    </button>
                    <button type="button" class="edd-shortcut is-orange" data-edd-route="appraisals">
                        <span class="edd-shortcut-top"><span class="edd-shortcut-icon"><i data-lucide="trophy"></i></span><small>Open</small></span>
                        <strong>Appraisal</strong>
                        <span><?= edd_esc(($appraisal['performance_score'] ?? '0') . ' score · Rank ' . ($appraisal['rank_no'] ?? '—')); ?></span>
                    </button>
                    <?php if ($canAdminActions): ?>
                        <button type="button" class="edd-shortcut is-pink" data-edd-route="salary-structure">
                            <span class="edd-shortcut-top"><span class="edd-shortcut-icon"><i data-lucide="wallet-cards"></i></span><small>Open</small></span>
                            <strong>Salary</strong>
                            <span><?= edd_esc(edd_money($payroll['monthly_ctc'] ?? null)); ?> monthly CTC</span>
                        </button>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <section class="edd-layout">
                <div class="edd-card-grid">
                    <article class="edd-card">
                        <div class="edd-card-head"><div><div class="edd-card-title">Profile & Contact</div><p class="edd-card-note">Identity and reachable contact details</p></div></div>
                        <div class="edd-row-list">
                            <?php foreach ($profileRows as $row): ?>
                                <div class="edd-info-row"><span><?= edd_esc($row[0]); ?></span><strong><?= edd_esc($row[1] !== '' ? $row[1] : 'Not set'); ?></strong></div>
                            <?php endforeach; ?>
                        </div>
                    </article>

                    <article class="edd-card">
                        <div class="edd-card-head"><div><div class="edd-card-title">Address & Self-filled Data</div><p class="edd-card-note">Pulled from latest employee verification/onboarding form when available</p></div></div>
                        <div class="edd-row-list">
                            <?php foreach ($addressRows as $row): ?>
                                <?php $isWide = in_array($row[0], array('Current Address', 'Permanent Address'), true); ?>
                                <div class="edd-info-row<?= $isWide ? ' is-wide' : ''; ?>"><span><?= edd_esc($row[0]); ?></span><strong><?= edd_esc(trim((string) $row[1]) !== '' ? $row[1] : 'Not available'); ?></strong></div>
                            <?php endforeach; ?>
                        </div>
                    </article>

                    <article class="edd-card">
                        <div class="edd-card-head"><div><div class="edd-card-title">Work Mapping</div><p class="edd-card-note">Organization placement</p></div><?php if ($canLifecycleActions): ?><div class="edd-card-head-actions"><button type="button" class="edd-btn edd-btn-mini" data-edd-open-lifecycle><i data-lucide="repeat-2"></i>Change</button></div><?php endif; ?></div>
                        <div class="edd-row-list">
                            <?php foreach ($workRows as $row): ?>
                                <div class="edd-info-row"><span><?= edd_esc($row[0]); ?></span><strong><?= edd_esc($row[1] !== '' ? $row[1] : 'Not set'); ?></strong></div>
                            <?php endforeach; ?>
                        </div>
                    </article>

                    <article class="edd-card">
                        <div class="edd-card-head"><div><div class="edd-card-title">Employment Lifecycle</div><p class="edd-card-note">Type, stage, joining and exit dates</p></div><?php if ($canLifecycleActions): ?><div class="edd-card-head-actions"><button type="button" class="edd-btn edd-btn-mini edd-btn-orange" data-edd-open-lifecycle><i data-lucide="repeat-2"></i>Update</button></div><?php endif; ?></div>
                        <div class="edd-row-list">
                            <?php foreach ($employmentRows as $row): ?>
                                <div class="edd-info-row"><span><?= edd_esc($row[0]); ?></span><strong><?= edd_esc($row[1]); ?></strong></div>
                            <?php endforeach; ?>
                        </div>
                    </article>
                </div>

                <aside class="edd-insights">
                    <article class="edd-insight">
                        <div class="edd-insight-head"><h3>Attendance Snapshot</h3><span class="edd-insight-icon"><i data-lucide="calendar-check"></i></span></div>
                        <div class="edd-metric-grid">
                            <div class="edd-metric is-blue"><strong><?= edd_esc($attendance['present_days'] ?? '0'); ?></strong><span>Present</span></div>
                            <div class="edd-metric is-orange"><strong><?= edd_esc($attendance['late_days'] ?? '0'); ?></strong><span>Late</span></div>
                            <div class="edd-metric"><strong><?= edd_esc($attendance['absent_days'] ?? '0'); ?></strong><span>Absent</span></div>
                            <div class="edd-metric"><strong><?= edd_esc($attendance['leave_days'] ?? '0'); ?></strong><span>Leave</span></div>
                            <div class="edd-metric"><strong><?= edd_esc($attendance['payable_days'] ?? '0'); ?></strong><span>Payable</span></div>
                            <div class="edd-metric is-purple"><strong><?= edd_esc($attendancePercentage); ?>%</strong><span>Month</span></div>
                        </div>
                    </article>

                    <article class="edd-insight">
                        <div class="edd-insight-head"><h3>Latest Punch</h3><span class="edd-insight-icon"><i data-lucide="clock-3"></i></span></div>
                        <div class="edd-row-list">
                            <div class="edd-info-row"><span>Date</span><strong><?= edd_esc(edd_date($attendance['latest_date'] ?? '')); ?></strong></div>
                            <div class="edd-info-row"><span>Status</span><strong><?= edd_esc(edd_label($attendance['latest_status'] ?? '')); ?></strong></div>
                            <div class="edd-info-row"><span>Check In</span><strong><?= edd_esc($latestCheckIn); ?></strong></div>
                            <div class="edd-info-row"><span>Check Out</span><strong><?= edd_esc($latestCheckOut); ?></strong></div>
                        </div>
                    </article>

                    <article class="edd-insight">
                        <div class="edd-insight-head"><h3>Requests & Appraisal</h3><span class="edd-insight-icon"><i data-lucide="sparkles"></i></span></div>
                        <div class="edd-row-list">
                            <div class="edd-info-row"><span>Requests</span><strong><?= edd_esc(($requests['total'] ?? 0) . ' total · ' . ($requests['pending'] ?? 0) . ' pending'); ?></strong></div>
                            <div class="edd-info-row"><span>Latest Request</span><strong><?= edd_esc(trim((string) ($requests['latest_title'] ?? '')) !== '' && strtolower((string) ($requests['latest_title'] ?? '')) !== 'not set' ? $requests['latest_title'] : 'No request found'); ?></strong></div>
                            <div class="edd-info-row"><span>Appraisal Score</span><strong><?= edd_esc((float) ($appraisal['performance_score'] ?? 0) > 0 ? (($appraisal['performance_score'] ?? '0') . ' / 100') : 'No appraisal recorded'); ?></strong></div>
                            <div class="edd-info-row"><span>Rank</span><strong><?= edd_esc(trim((string) ($appraisal['rank_no'] ?? '')) !== '' && (string) ($appraisal['rank_no'] ?? '') !== '—' ? $appraisal['rank_no'] : 'No rank yet'); ?></strong></div>
                        </div>
                    </article>

                    <article class="edd-insight">
                        <div class="edd-insight-head"><h3>Payroll & App Access</h3><span class="edd-insight-icon"><i data-lucide="shield-check"></i></span></div>
                        <div class="edd-row-list">
                            <div class="edd-info-row"><span>Monthly CTC</span><strong><?= edd_esc($canAdminActions ? edd_money($payroll['monthly_ctc'] ?? null) : 'Restricted'); ?></strong></div>
                            <div class="edd-info-row"><span>Latest Payslip</span><strong><?= edd_esc(trim((string) ($payroll['payslip_number'] ?? '')) !== '' && strtolower((string) ($payroll['payslip_number'] ?? '')) !== 'not set' ? (($payroll['payslip_number'] ?? '') . ' · ' . edd_month($payroll['payslip_month'] ?? '')) : 'No payslip generated'); ?></strong></div>
                            <?php foreach ($appRows as $row): ?>
                                <div class="edd-info-row"><span><?= edd_esc($row[0]); ?></span><strong><?= edd_esc($row[1] !== '' ? $row[1] : 'Not set'); ?></strong></div>
                            <?php endforeach; ?>
                        </div>
                    </article>
                </aside>
            </section>
        </div>
    <?php endif; ?>


        <?php if ($canLifecycleActions): ?>
            <div class="edd-modal-backdrop" data-edd-lifecycle-modal hidden>
                <form class="edd-modal" data-edd-lifecycle-form method="post">
                    <div class="edd-modal-head">
                        <div>
                            <h3 class="edd-modal-title">Change Position / Stage</h3>
                            <p class="edd-modal-note">Update the employee lifecycle or organization mapping. This writes an HRMS audit log.</p>
                        </div>
                        <button type="button" class="edd-icon-btn" data-edd-close-lifecycle aria-label="Close"><i data-lucide="x"></i></button>
                    </div>
                    <div class="edd-modal-body">
                        <input type="hidden" name="employee_id" value="<?= (int) $employeeId; ?>">
                        <div class="edd-form-grid">
                            <div class="edd-field">
                                <label for="eddEmploymentType">Employment Type</label>
                                <select class="edd-select" id="eddEmploymentType" name="employment_type">
                                    <?php foreach (array('full_time' => 'Full Time', 'part_time' => 'Part Time', 'contract' => 'Contract', 'intern' => 'Intern', 'consultant' => 'Consultant') as $value => $label): ?>
                                        <option value="<?= edd_esc($value); ?>" <?= $employmentType === $value ? 'selected' : ''; ?>><?= edd_esc($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="edd-field">
                                <label for="eddEmploymentStage">Employment Stage</label>
                                <select class="edd-select" id="eddEmploymentStage" name="employment_stage">
                                    <?php foreach (array('onboarding' => 'Onboarding', 'intern' => 'Intern', 'trainee' => 'Trainee', 'probation' => 'Probation', 'confirmed' => 'Confirmed', 'contract_active' => 'Contract Active', 'notice_period' => 'Notice Period', 'exited' => 'Exited') as $value => $label): ?>
                                        <option value="<?= edd_esc($value); ?>" <?= $employmentStage === $value ? 'selected' : ''; ?>><?= edd_esc($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="edd-field">
                                <label for="eddBranchId">Branch</label>
                                <select class="edd-select" id="eddBranchId" name="branch_id">
                                    <option value="">Not assigned</option>
                                    <?php foreach ($branchesRaw as $branchRow): ?>
                                        <?php $optionId = (int) ($branchRow['id'] ?? 0); ?>
                                        <?php if ($optionId > 0): ?>
                                            <option value="<?= $optionId; ?>" <?= (int) ($employee['branch_id'] ?? 0) === $optionId ? 'selected' : ''; ?>><?= edd_esc($branchRow['branch_name'] ?? ('Branch #' . $optionId)); ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="edd-field">
                                <label for="eddDepartmentId">Department</label>
                                <select class="edd-select" id="eddDepartmentId" name="department_id">
                                    <option value="">Not assigned</option>
                                    <?php foreach ($departmentsRaw as $departmentRow): ?>
                                        <?php $optionId = (int) ($departmentRow['id'] ?? 0); ?>
                                        <?php if ($optionId > 0): ?>
                                            <option value="<?= $optionId; ?>" <?= (int) ($employee['department_id'] ?? 0) === $optionId ? 'selected' : ''; ?>><?= edd_esc($departmentRow['department_name'] ?? ('Department #' . $optionId)); ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="edd-field">
                                <label for="eddDesignationId">Designation</label>
                                <select class="edd-select" id="eddDesignationId" name="designation_id">
                                    <option value="">Not assigned</option>
                                    <?php foreach ($designationsRaw as $designationRow): ?>
                                        <?php $optionId = (int) ($designationRow['id'] ?? 0); ?>
                                        <?php if ($optionId > 0): ?>
                                            <option value="<?= $optionId; ?>" <?= (int) ($employee['designation_id'] ?? 0) === $optionId ? 'selected' : ''; ?>><?= edd_esc($designationRow['designation_name'] ?? ('Designation #' . $optionId)); ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="edd-field">
                                <label for="eddEmployeeStatus">Employee Status</label>
                                <select class="edd-select" id="eddEmployeeStatus" name="status">
                                    <?php foreach (array('active' => 'Active', 'inactive' => 'Inactive', 'blocked' => 'Blocked', 'resigned' => 'Resigned') as $value => $label): ?>
                                        <option value="<?= edd_esc($value); ?>" <?= $status === $value ? 'selected' : ''; ?>><?= edd_esc($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="edd-field">
                                <label for="eddEffectiveDate">Effective Date</label>
                                <input class="edd-input" id="eddEffectiveDate" type="date" name="effective_date" value="<?= edd_esc(date('Y-m-d')); ?>">
                            </div>
                            <div class="edd-field">
                                <label for="eddJoiningDate">Joining Date</label>
                                <input class="edd-input" id="eddJoiningDate" type="date" name="joining_date" value="<?= edd_esc((string) ($employee['joining_date'] ?? '')); ?>">
                            </div>
                            <div class="edd-field">
                                <label for="eddProbationStart">Probation Start</label>
                                <input class="edd-input" id="eddProbationStart" type="date" name="probation_start_date" value="<?= edd_esc((string) ($employee['probation_start_date'] ?? '')); ?>">
                            </div>
                            <div class="edd-field">
                                <label for="eddProbationEnd">Probation End</label>
                                <input class="edd-input" id="eddProbationEnd" type="date" name="probation_end_date" value="<?= edd_esc((string) ($employee['probation_end_date'] ?? '')); ?>">
                            </div>
                            <div class="edd-field">
                                <label for="eddConfirmationDate">Confirmation Date</label>
                                <input class="edd-input" id="eddConfirmationDate" type="date" name="confirmation_date" value="<?= edd_esc((string) ($employee['confirmation_date'] ?? '')); ?>">
                            </div>
                            <div class="edd-field">
                                <label for="eddExitDate">Exit Date</label>
                                <input class="edd-input" id="eddExitDate" type="date" name="exit_date" value="<?= edd_esc((string) ($employee['exit_date'] ?? '')); ?>">
                            </div>
                            <div class="edd-field is-wide">
                                <label for="eddChangeReason">Reason / Notes</label>
                                <textarea class="edd-textarea" id="eddChangeReason" name="change_reason" placeholder="Example: Probation completed and HR confirmed the employee."></textarea>
                            </div>
                        </div>
                        <div class="edd-inline-message" data-edd-lifecycle-message></div>
                    </div>
                    <div class="edd-modal-foot">
                        <button type="button" class="edd-btn" data-edd-close-lifecycle>Cancel</button>
                        <button type="submit" class="edd-btn edd-btn-primary" data-edd-lifecycle-submit><i data-lucide="save"></i>Save Change</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

    <script>
        (function() {
            var root = document.querySelector('[data-edd-page]');
            if (!root) return;

            function refreshIcons() {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.refreshIcons === 'function') {
                    window.HRMS_ADMIN.refreshIcons();
                } else if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            }

            function navigateTo(route, employeeId, clearEmployee) {
                route = route || 'employee-details';
                var url = new URL(window.location.href);
                if (clearEmployee) {
                    url.searchParams.delete('employee_id');
                } else if (employeeId) {
                    url.searchParams.set('employee_id', String(employeeId));
                } else if (root.dataset.currentEmployeeId && route !== 'employee-list') {
                    url.searchParams.set('employee_id', String(root.dataset.currentEmployeeId));
                }
                url.hash = route;
                window.history.pushState(null, '', url.pathname + url.search + url.hash);
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') {
                    window.HRMS_ADMIN.renderCurrentRoute();
                } else {
                    window.location.href = url.toString();
                }
            }

            root.addEventListener('click', function(event) {
                var routeBtn = event.target.closest('[data-edd-route]');
                if (routeBtn && root.contains(routeBtn)) {
                    event.preventDefault();
                    navigateTo(routeBtn.getAttribute('data-edd-route'), null, routeBtn.getAttribute('data-edd-clear-employee') === '1');
                }
            });


            function showToast(message, type) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') {
                    window.HRMS_ADMIN.showToast(message, type || 'info');
                    return;
                }
                var host = document.getElementById('hrmsSoftToastHost');
                if (!host) {
                    host = document.createElement('div');
                    host.id = 'hrmsSoftToastHost';
                    host.style.cssText = 'position:fixed;top:18px;right:18px;z-index:99999;display:grid;gap:8px;width:min(360px,calc(100vw - 28px));pointer-events:none;';
                    document.body.appendChild(host);
                }
                var el = document.createElement('div');
                var bg = (type === 'error' || type === 'danger') ? '#b91c1c' : (type === 'success' ? '#047857' : '#0f172a');
                el.style.cssText = 'background:' + bg + ';color:#fff;border-radius:10px;padding:10px 12px;font:600 12.5px/1.4 Outfit,system-ui,sans-serif;box-shadow:0 10px 30px rgba(15,23,42,.18);';
                el.textContent = String(message || '');
                host.appendChild(el);
                setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 3200);
            }

            function appendAuthQuery(url) {
                var out = new URL(url, window.location.origin);
                var current = new URLSearchParams(window.location.search || '');
                current.forEach(function(value, key) {
                    if (!out.searchParams.has(key) && (key === 'user_id' || key === 'appuser')) {
                        out.searchParams.set(key, value);
                    }
                });
                return out.toString();
            }

            function openLifecycleModal() {
                var modal = root.querySelector('[data-edd-lifecycle-modal]');
                if (!modal) return;
                modal.hidden = false;
                modal.classList.add('is-open');
                modal.setAttribute('aria-hidden', 'false');
                clearLifecycleMessage();
                refreshIcons();
            }

            function closeLifecycleModal() {
                var modal = root.querySelector('[data-edd-lifecycle-modal]');
                if (!modal) return;
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
                modal.hidden = true;
            }

            function setLifecycleMessage(message, type) {
                var box = root.querySelector('[data-edd-lifecycle-message]');
                if (!box) return;
                box.textContent = message || '';
                box.className = 'edd-inline-message is-open ' + (type === 'error' ? 'is-error' : 'is-success');
            }

            function clearLifecycleMessage() {
                var box = root.querySelector('[data-edd-lifecycle-message]');
                if (!box) return;
                box.textContent = '';
                box.className = 'edd-inline-message';
            }

            function lifecycleEndpoint() {
                var base = root.getAttribute('data-lifecycle-url') || '';
                var employeeId = root.getAttribute('data-current-employee-id') || '';
                if (!base || !employeeId) return '';
                return appendAuthQuery(base.replace('{id}', encodeURIComponent(employeeId)));
            }

            function bindLifecycleForm() {
                root.addEventListener('click', function(event) {
                    var openBtn = event.target.closest('[data-edd-open-lifecycle]');
                    if (openBtn && root.contains(openBtn)) {
                        event.preventDefault();
                        openLifecycleModal();
                        return;
                    }

                    var closeBtn = event.target.closest('[data-edd-close-lifecycle]');
                    if (closeBtn && root.contains(closeBtn)) {
                        event.preventDefault();
                        closeLifecycleModal();
                    }
                });

                var backdrop = root.querySelector('[data-edd-lifecycle-modal]');
                if (backdrop) {
                    backdrop.addEventListener('mousedown', function(event) {
                        if (event.target === backdrop) closeLifecycleModal();
                    });
                }

                var form = root.querySelector('[data-edd-lifecycle-form]');
                if (!form) return;

                form.addEventListener('submit', function(event) {
                    event.preventDefault();
                    var endpoint = lifecycleEndpoint();
                    if (!endpoint) {
                        setLifecycleMessage('Lifecycle endpoint is missing. Refresh HRMS and try again.', 'error');
                        return;
                    }

                    var submitBtn = root.querySelector('[data-edd-lifecycle-submit]');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<i data-lucide="loader-2"></i> Saving...';
                        refreshIcons();
                    }
                    clearLifecycleMessage();

                    fetch(endpoint, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: new FormData(form)
                    })
                    .then(function(response) {
                        return response.text().then(function(text) {
                            var data = null;
                            try { data = text ? JSON.parse(text) : {}; } catch (e) { data = null; }
                            if (!response.ok || !data || data.success === false) {
                                throw new Error((data && data.message) || ('Request failed with status ' + response.status));
                            }
                            return data;
                        });
                    })
                    .then(function(data) {
                        setLifecycleMessage((data && data.message) || 'Employee updated successfully.', 'success');
                        showToast((data && data.message) || 'Employee updated successfully.', 'success');
                        setTimeout(function() {
                            closeLifecycleModal();
                            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') {
                                window.HRMS_ADMIN.renderCurrentRoute();
                            } else {
                                window.location.reload();
                            }
                        }, 650);
                    })
                    .catch(function(error) {
                        setLifecycleMessage(error && error.message ? error.message : 'Unable to save employee change.', 'error');
                        showToast(error && error.message ? error.message : 'Unable to save employee change.', 'error');
                    })
                    .finally(function() {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i data-lucide="save"></i>Save Change';
                            refreshIcons();
                        }
                    });
                });
            }

            function readSearchData() {
                var node = root.querySelector('[data-edd-global-search-data]');
                if (!node) return [];
                try {
                    var data = JSON.parse(node.textContent || '[]');
                    return Array.isArray(data) ? data : [];
                } catch (e) {
                    return [];
                }
            }

            function activeEmployeeDetailsPage() {
                return !!document.querySelector('[data-edd-page]') && (window.location.hash || '').replace(/^#/, '').split('?')[0] === 'employee-details';
            }

            function ensureGlobalResultBox() {
                var box = document.getElementById('eddGlobalEmployeeResults');
                if (!box) {
                    box = document.createElement('div');
                    box.id = 'eddGlobalEmployeeResults';
                    box.className = 'edd-global-results';
                    document.body.appendChild(box);
                }
                return box;
            }

            function positionGlobalResults(box, input) {
                var searchBox = input.closest('.search-box') || input;
                var rect = searchBox.getBoundingClientRect();
                box.style.left = rect.left + 'px';
                box.style.top = (rect.bottom + 8) + 'px';
                box.style.width = Math.max(rect.width, 360) + 'px';
            }

            function renderGlobalResults(input) {
                var context = window.HRMS_EMPLOYEE_DETAILS_SEARCH || {};
                var employees = Array.isArray(context.employees) ? context.employees : [];
                var box = ensureGlobalResultBox();
                var q = String(input.value || '').toLowerCase().trim();

                if (!activeEmployeeDetailsPage() || !context.canSwitch || q.length < 2) {
                    box.classList.remove('is-open');
                    box.innerHTML = '';
                    return;
                }

                var results = employees.filter(function(item) {
                    return String(item.search || '').indexOf(q) !== -1;
                }).slice(0, 8);

                if (!results.length) {
                    box.innerHTML = '<div class="edd-global-item"><span></span><span><span class="edd-global-name">No employee found</span><span class="edd-global-meta">Try name, code, email, or mobile</span></span></div>';
                } else {
                    box.innerHTML = results.map(function(item) {
                        var avatar = item.photo ? '<img src="' + escapeHtml(item.photo) + '" alt="">' : escapeHtml(item.initials || 'EM');
                        return '<button type="button" class="edd-global-item" data-edd-global-employee="' + escapeHtml(item.id) + '">' +
                            '<span class="edd-global-avatar">' + avatar + '</span>' +
                            '<span class="edd-global-copy"><span class="edd-global-name">' + escapeHtml(item.name || 'Employee') + '</span><span class="edd-global-meta">' + escapeHtml(item.meta || '') + '</span></span>' +
                            '<i data-lucide="chevron-right" class="edd-global-chevron"></i>' +
                            '</button>';
                    }).join('');
                }

                positionGlobalResults(box, input);
                box.classList.add('is-open');
                refreshIcons();
            }

            function bindGlobalSearch() {
                var employees = readSearchData();
                window.HRMS_EMPLOYEE_DETAILS_SEARCH = {
                    canSwitch: root.getAttribute('data-can-switch') === '1',
                    employees: employees
                };

                var input = document.querySelector('.main-navbar .search-box input');
                if (!input || input.dataset.eddEmployeeGlobalBound === '1') {
                    if (input) input.placeholder = 'Search employees...';
                    return;
                }

                input.dataset.eddEmployeeGlobalBound = '1';
                input.placeholder = 'Search employees...';

                input.addEventListener('input', function() { renderGlobalResults(input); });
                input.addEventListener('focus', function() { renderGlobalResults(input); });
                window.addEventListener('resize', function() {
                    var box = document.getElementById('eddGlobalEmployeeResults');
                    if (box && box.classList.contains('is-open')) positionGlobalResults(box, input);
                });
                document.addEventListener('mousedown', function(event) {
                    var box = document.getElementById('eddGlobalEmployeeResults');
                    if (!box) return;

                    var employeeBtn = event.target.closest('[data-edd-global-employee]');
                    if (employeeBtn && box.contains(employeeBtn)) {
                        event.preventDefault();
                        input.value = '';
                        box.classList.remove('is-open');
                        navigateTo('employee-details', employeeBtn.getAttribute('data-edd-global-employee'));
                        return;
                    }

                    if (!event.target.closest('.search-box') && !box.contains(event.target)) {
                        box.classList.remove('is-open');
                    }
                });
            }

            function escapeHtml(v) {
                return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
            }

            bindLifecycleForm();
            bindGlobalSearch();
            refreshIcons();
        })();
    </script>
</section>
