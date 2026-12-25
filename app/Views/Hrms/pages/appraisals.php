<?php
/**
 * HRMS Appraisals partial
 * File: app/Views/Hrms/pages/appraisals.php
 * Current version: performance leaderboard only.
 * PHP 7.4.33 compatible.
 */

if (!function_exists('esc')) {
    function esc($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('hrms_app_num')) {
    function hrms_app_num($value, $decimals = 0) {
        return number_format((float) $value, (int) $decimals);
    }
}

if (!function_exists('hrms_app_hours')) {
    function hrms_app_hours($value) {
        return number_format((float) $value, 1) . 'h';
    }
}

$period = isset($period) && is_array($period) ? $period : [];
$filters = isset($filters) && is_array($filters) ? $filters : [];
$summary = isset($summary) && is_array($summary) ? $summary : [];
$leaderboardRows = isset($leaderboardRows) && is_array($leaderboardRows) ? $leaderboardRows : [];
$podium = isset($podium) && is_array($podium) ? $podium : [];
$categoryWinners = isset($categoryWinners) && is_array($categoryWinners) ? $categoryWinners : [];
$departmentToppers = isset($departmentToppers) && is_array($departmentToppers) ? $departmentToppers : [];
$scoreWeights = isset($scoreWeights) && is_array($scoreWeights) ? $scoreWeights : [];
$lookups = isset($lookups) && is_array($lookups) ? $lookups : [];
$fallback = isset($fallback) && is_array($fallback) ? $fallback : null;
$snapshotInfo = isset($snapshotInfo) && is_array($snapshotInfo) ? $snapshotInfo : [];
$generatedAt = isset($generatedAt) ? $generatedAt : date('Y-m-d H:i:s');
$viewerScope = is_array($viewer_scope ?? null) ? $viewer_scope : [];
$myPerformance = is_array($my_performance ?? null) ? $my_performance : null;
$currentUserId = (int) ($current_user_id ?? 0);
$leaderboardScopeLabel = (string) ($leaderboard_scope_label ?? 'Company-wide rankings');
$viewerAudience = (string) ($viewerScope['audience'] ?? 'admin');

$periodType = $period['type'] ?? 'weekly';
$periodLabel = $period['label'] ?? 'Latest weekly cycle';
$topPerformer = $summary['top_performer'] ?? null;
$performanceRules = is_array($performance_rules ?? null) ? $performance_rules : [];
$workPct = (int) round(((float) ($performanceRules['work_weight'] ?? 0.6)) * 100);
$attPct = (int) round(((float) ($performanceRules['attendance_weight'] ?? 0.4)) * 100);
?>

<section class="erp-page appraisals-page" data-appraisals-page>
    <style>
        .appraisals-page .ap-table-card {
            min-width: 0;
            padding-bottom: 0;
            overflow: visible;
        }

        .appraisals-page .ap-table-card .erp-table-wrap {
            width: 100%;
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .appraisals-page .ap-table-card .erp-table {
            width: max-content;
            min-width: 1100px;
        }

        .appraisals-page .ap-table-card .erp-table th,
        .appraisals-page .ap-table-card .erp-table td {
            white-space: nowrap;
        }

        .appraisals-page .ap-table-card .erp-table td:nth-child(2) {
            white-space: normal;
            min-width: 180px;
        }

        .appraisals-page .ap-side-panels {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            min-width: 0;
        }

        .appraisals-page .ap-side-panels > .erp-card {
            min-width: 0;
        }

        .appraisals-page .erp-toolbar {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .appraisals-page .erp-toolbar-actions {
            grid-column: 1 / -1;
            display: flex;
            gap: 0.5rem;
            align-items: end;
        }

        .appraisals-page .erp-page-actions {
            max-width: 100%;
        }

        .appraisals-page .ap-my-card {
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            background: var(--ems-primary-soft);
            box-shadow: var(--ems-shadow-card);
            padding: 1rem 1.125rem;
            display: grid;
            gap: 0.875rem;
        }

        .appraisals-page .ap-my-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .appraisals-page .ap-my-head h3 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 1rem;
            font-weight: 600;
        }

        .appraisals-page .ap-my-head p {
            margin: 0.25rem 0 0;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
        }

        .appraisals-page .ap-my-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0.625rem;
        }

        .appraisals-page .ap-my-stat {
            padding: 0.75rem;
            border-radius: var(--ems-radius-sm);
            border: 1px solid var(--ems-border-card);
            background: var(--ems-surface);
            display: grid;
            gap: 0.35rem;
        }

        .appraisals-page .ap-my-stat span {
            color: var(--ems-muted);
            font-size: 0.6875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .appraisals-page .ap-my-stat strong {
            color: var(--ems-text-deep);
            font-size: 1.25rem;
            font-weight: 600;
            letter-spacing: -0.02em;
        }

        .appraisals-page .ap-my-stat.accent {
            border-color: transparent;
            background: var(--ems-surface);
        }

        .appraisals-page .ap-podium {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.75rem;
        }

        .appraisals-page .ap-podium-card {
            min-width: 0;
            padding: 0.875rem;
            border-radius: var(--ems-radius-md);
            border: 1px solid var(--ems-border-card);
            background: var(--ems-surface-soft);
            display: grid;
            gap: 0.625rem;
        }

        .appraisals-page .ap-podium-rank {
            width: 2.25rem;
            height: 2.25rem;
            border-radius: var(--ems-radius-sm);
            display: grid;
            place-items: center;
            color: var(--ems-surface);
            background: var(--ems-primary-gradient);
            font-size: 0.8125rem;
            font-weight: 600;
        }

        .appraisals-page .ap-person {
            display: flex;
            align-items: center;
            gap: 0.625rem;
            min-width: 0;
        }

        .appraisals-page .ap-avatar {
            width: 2.25rem;
            height: 2.25rem;
            border-radius: var(--ems-radius-sm);
            display: grid;
            place-items: center;
            color: var(--ems-blue);
            background: var(--ems-primary-soft);
            font-size: 0.75rem;
            font-weight: 600;
            flex: 0 0 auto;
        }

        .appraisals-page .ap-name {
            color: var(--ems-text-deep);
            font-size: 0.8125rem;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .appraisals-page .ap-meta {
            margin-top: 0.15rem;
            color: var(--ems-muted);
            font-size: 0.6875rem;
            font-weight: 500;
            overflow-wrap: anywhere;
        }

        .appraisals-page .ap-score {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.625rem;
            padding-top: 0.625rem;
            border-top: 1px dashed var(--ems-border-light);
        }

        .appraisals-page .ap-score strong {
            color: var(--ems-text-deep);
            font-size: 1.125rem;
            font-weight: 600;
            letter-spacing: -0.02em;
        }

        .appraisals-page .ap-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            width: fit-content;
            max-width: 100%;
            padding: 0.15rem 0.5rem;
            border-radius: 5px;
            color: var(--ems-blue);
            background: var(--ems-primary-soft);
            font-size: 0.6875rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .appraisals-page .ap-badge.warn {
            color: var(--ems-red);
            background: var(--ems-danger-soft);
        }

        .appraisals-page .ap-badge.blue {
            color: var(--ems-blue);
            background: var(--ems-primary-soft);
        }

        .appraisals-page .ap-rank {
            width: 1.875rem;
            height: 1.875rem;
            border-radius: var(--ems-radius-sm);
            display: grid;
            place-items: center;
            color: var(--ems-blue);
            background: var(--ems-primary-soft);
            font-size: 0.75rem;
            font-weight: 600;
        }

        .appraisals-page .ap-metric {
            color: var(--ems-text-deep);
            font-weight: 600;
        }

        .appraisals-page .ap-muted {
            color: var(--ems-muted);
            font-size: 0.6875rem;
            font-weight: 500;
        }

        .appraisals-page .ap-side-list {
            display: grid;
            gap: 0.625rem;
        }

        .appraisals-page .ap-side-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem;
            border-radius: var(--ems-radius-sm);
            border: 1px solid var(--ems-border-card);
            background: var(--ems-surface-soft);
        }

        .appraisals-page .ap-side-item strong {
            color: var(--ems-text-deep);
            font-size: 0.8125rem;
            font-weight: 600;
        }

        .appraisals-page .ap-side-item span {
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
        }

        .appraisals-page .ap-weights {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.625rem;
        }

        .appraisals-page .ap-weight {
            padding: 0.75rem;
            border-radius: var(--ems-radius-sm);
            border: 1px solid var(--ems-border-card);
            background: var(--ems-surface-soft);
            display: grid;
            gap: 0.35rem;
        }

        .appraisals-page .ap-weight span {
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
        }

        .appraisals-page .ap-weight strong {
            color: var(--ems-text-deep);
            font-size: 1rem;
            font-weight: 600;
        }

        .appraisals-page .erp-table tr.is-me td {
            background: var(--ems-primary-soft);
            box-shadow: inset 3px 0 0 var(--ems-blue);
        }

        .appraisals-page .erp-table tr.is-me .ap-name {
            color: var(--ems-blue);
        }

        @media (max-width: 1100px) {
            .appraisals-page .erp-toolbar {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .appraisals-page .ap-side-panels {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 860px) {
            .appraisals-page .ap-podium,
            .appraisals-page .ap-weights,
            .appraisals-page .ap-my-grid {
                grid-template-columns: 1fr;
            }

            .appraisals-page .erp-toolbar {
                grid-template-columns: 1fr;
            }

            .appraisals-page .erp-toolbar-actions .erp-btn {
                flex: 1;
            }

            .appraisals-page .erp-page-actions .erp-pill {
                white-space: normal;
            }
        }
    </style>

    <header class="erp-page-hero">
        <div class="erp-page-hero-copy">
            <span class="erp-page-eyebrow">Performance</span>
            <h2 class="erp-page-title">Appraisals</h2>
            <p class="erp-page-desc">Performance leaderboard combines attendance discipline with Work Hive scores (<?= (int) $workPct; ?>% work + <?= (int) $attPct; ?>% attendance when synced).</p>
        </div>
        <div class="erp-page-actions">
            <a href="#performance-rules" class="erp-btn"><i data-lucide="sliders-horizontal"></i> Rules</a>
            <span class="erp-pill info"><i data-lucide="users"></i> <?= esc($leaderboardScopeLabel); ?></span>
            <span class="erp-pill"><i data-lucide="calendar-clock"></i> Updates every Monday</span>
            <span class="erp-pill"><i data-lucide="timer-reset"></i> <?= esc($periodLabel); ?></span>
            <?php if (!empty($myPerformance['user_id'])): ?>
                <button type="button" class="erp-btn primary" data-ap-jump-rank><i data-lucide="locate-fixed"></i> My rank</button>
            <?php endif; ?>
        </div>
    </header>

    <form class="erp-toolbar" method="get" action="" data-appraisals-filter-form>
        <div class="erp-field">
            <label>Cycle</label>
            <select class="erp-select" name="period_type">
                <?php foreach (['weekly' => 'Weekly', 'monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'half_yearly' => 'Half-Yearly', 'yearly' => 'Yearly', 'custom' => 'Custom'] as $value => $label): ?>
                    <option value="<?= esc($value); ?>" <?= $periodType === $value ? 'selected' : ''; ?>><?= esc($label); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="erp-field">
            <label>Month</label>
            <input class="erp-input" type="month" name="period_month" value="<?= esc(substr((string) ($filters['period_month'] ?? date('Y-m')), 0, 7)); ?>">
        </div>
        <div class="erp-field">
            <label>Department</label>
            <select class="erp-select" name="department_id" <?= in_array($viewerAudience, ['manager'], true) && !empty($viewerScope['department_id']) ? 'disabled' : ''; ?>>
                <option value="0">All departments</option>
                <?php foreach (($lookups['departments'] ?? []) as $item): ?>
                    <?php
                    $selectedDept = (int) ($filters['department_id'] ?? 0);
                    if ($selectedDept <= 0 && in_array($viewerAudience, ['manager'], true)) {
                        $selectedDept = (int) ($viewerScope['department_id'] ?? 0);
                    }
                    ?>
                    <option value="<?= (int) ($item['id'] ?? 0); ?>" <?= $selectedDept === (int) ($item['id'] ?? 0) ? 'selected' : ''; ?>><?= esc($item['label'] ?? 'Department'); ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (in_array($viewerAudience, ['manager'], true) && !empty($viewerScope['department_id'])): ?>
                <input type="hidden" name="department_id" value="<?= (int) $viewerScope['department_id']; ?>">
            <?php endif; ?>
        </div>
        <div class="erp-field">
            <label>Category</label>
            <select class="erp-select" name="category">
                <?php foreach (['overall' => 'Overall', 'attendance' => 'Best Attendance', 'punctuality' => 'Punctuality', 'zero_leave' => 'Zero Leave', 'overtime' => 'Overtime', 'weekly_off' => 'Weekly-off Support', 'reliability' => 'Reliability'] as $value => $label): ?>
                    <option value="<?= esc($value); ?>" <?= ($filters['category'] ?? 'overall') === $value ? 'selected' : ''; ?>><?= esc($label); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="erp-field">
            <label>Top</label>
            <select class="erp-select" name="top_count">
                <?php foreach ([10, 25, 50, 100] as $top): ?>
                    <option value="<?= (int) $top; ?>" <?= (int) ($filters['top_count'] ?? 25) === $top ? 'selected' : ''; ?>>Top <?= (int) $top; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="erp-field">
            <label>Year</label>
            <input class="erp-input" type="number" name="period_year" value="<?= esc($filters['period_year'] ?? date('Y')); ?>" min="2020" max="2100">
        </div>
        <div class="erp-field ap-custom-range" data-ap-custom-range <?= $periodType === 'custom' ? '' : 'hidden'; ?>>
            <label>From</label>
            <input class="erp-input" type="date" name="period_start" value="<?= esc($filters['period_start'] ?? ($period['start'] ?? '')); ?>">
        </div>
        <div class="erp-field ap-custom-range" data-ap-custom-range <?= $periodType === 'custom' ? '' : 'hidden'; ?>>
            <label>To</label>
            <input class="erp-input" type="date" name="period_end" value="<?= esc($filters['period_end'] ?? ($period['end'] ?? '')); ?>">
        </div>
        <div class="erp-toolbar-actions">
            <button type="submit" class="erp-btn primary" data-ap-apply><i data-lucide="filter"></i> Apply</button>
            <button type="button" class="erp-btn" data-ap-reset><i data-lucide="rotate-ccw"></i> Reset</button>
        </div>
    </form>

    <?php if ($fallback): ?>
        <div class="erp-alert"><i data-lucide="info"></i> <?= esc($fallback['message'] ?? 'Showing latest available attendance period.'); ?></div>
    <?php endif; ?>

    <?php if (!empty($myPerformance)): ?>
        <section class="ap-my-card" data-ap-my-card>
            <div class="ap-my-head">
                <div>
                    <h3>My performance</h3>
                    <p><?= esc($myPerformance['display_name'] ?? 'You'); ?> · <?= esc($myPerformance['employee_code'] ?? ''); ?> · <?= esc($myPerformance['department_name'] ?? 'Department'); ?></p>
                </div>
                <span class="ap-badge <?= (($myPerformance['badge']['key'] ?? '') === 'needs_attention') ? 'warn' : ''; ?>"><?= esc($myPerformance['badge']['label'] ?? 'Reliable'); ?></span>
            </div>
            <div class="ap-my-grid">
                <div class="ap-my-stat accent"><span>Company rank</span><strong>#<?= (int) ($myPerformance['company_rank_no'] ?? ($myPerformance['rank_no'] ?? 0)); ?></strong></div>
                <div class="ap-my-stat"><span>Department rank</span><strong>#<?= (int) ($myPerformance['department_rank_no'] ?? 0); ?></strong></div>
                <div class="ap-my-stat"><span>Combined</span><strong><?= hrms_app_num($myPerformance['combined_score'] ?? ($myPerformance['performance_score'] ?? 0), 1); ?></strong></div>
                <div class="ap-my-stat"><span>Work</span><strong><?= hrms_app_num($myPerformance['work_score'] ?? 0, 1); ?></strong></div>
                <div class="ap-my-stat"><span>Attendance</span><strong><?= hrms_app_num($myPerformance['performance_score'] ?? 0, 1); ?></strong></div>
            </div>
            <?php if (empty($myPerformance['has_work_score'])): ?>
                <p class="ap-muted" style="margin:0;">Work score will appear after HR syncs Work Hive for this period.</p>
            <?php endif; ?>
            <?php if (!empty($myPerformance['missing_attendance_data'])): ?>
                <p class="ap-muted" style="margin:0;">No attendance records were found for this cycle yet. Ask HR to sync or enter your attendance so your score can be calculated.</p>
            <?php endif; ?>
        </section>
    <?php elseif ($currentUserId > 0 && $viewerAudience === 'employee'): ?>
        <section class="erp-alert"><i data-lucide="info"></i> Your performance card will appear once attendance is available for the selected cycle.</section>
    <?php endif; ?>

    <section class="erp-kpi-grid">
        <article class="erp-kpi"><span class="erp-kpi-label">Top Combined</span><span class="erp-kpi-value"><?= hrms_app_num($summary['top_score'] ?? 0, 1); ?></span><span class="erp-kpi-note"><?= esc($topPerformer['display_name'] ?? 'No data'); ?></span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Employees Ranked</span><span class="erp-kpi-value"><?= (int) ($summary['employee_count'] ?? 0); ?></span><span class="erp-kpi-note">In selected cycle</span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Perfect Attendance</span><span class="erp-kpi-value"><?= (int) ($summary['perfect_attendance'] ?? 0); ?></span><span class="erp-kpi-note">No absence and no late</span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Zero Leave</span><span class="erp-kpi-value"><?= (int) ($summary['zero_leave'] ?? 0); ?></span><span class="erp-kpi-note">No leave in cycle</span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Overtime Hours</span><span class="erp-kpi-value"><?= hrms_app_num($summary['total_overtime_hours'] ?? 0, 1); ?></span><span class="erp-kpi-note">Total support hours</span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Needs Attention</span><span class="erp-kpi-value"><?= (int) ($summary['needs_attention'] ?? 0); ?></span><span class="erp-kpi-note">Score below 50</span></article>
    </section>

    <section class="erp-card">
        <div class="erp-card-head">
            <div>
                <h3 class="erp-card-title"><i data-lucide="medal"></i> Top 3 Leaderboard</h3>
                <p class="erp-card-note"><?= esc($period['start_label'] ?? ''); ?> to <?= esc($period['end_label'] ?? ''); ?> · Generated <?= esc(date('M d, Y h:i A', strtotime((string) $generatedAt))); ?></p>
            </div>
            <span class="erp-chip blue"><i data-lucide="calendar-days"></i> Next snapshot <?= esc($period['next_snapshot_label'] ?? 'next Monday'); ?></span>
        </div>

        <?php if (!empty($podium)): ?>
            <div class="ap-podium">
                <?php foreach ($podium as $person): ?>
                    <?php $initial = strtoupper(substr((string) ($person['display_name'] ?? 'E'), 0, 1)); ?>
                    <article class="ap-podium-card">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.625rem;">
                            <span class="ap-podium-rank">#<?= (int) ($person['rank_no'] ?? 0); ?></span>
                            <span class="ap-badge <?= (($person['badge']['key'] ?? '') === 'needs_attention') ? 'warn' : ''; ?>"><?= esc($person['badge']['label'] ?? 'Reliable'); ?></span>
                        </div>
                        <div class="ap-person"><span class="ap-avatar"><?= esc($initial); ?></span><div><div class="ap-name"><?= esc($person['display_name'] ?? 'Employee'); ?></div><div class="ap-meta"><?= esc($person['department_name'] ?? 'No Department'); ?> · <?= esc($person['designation_name'] ?? 'Employee'); ?></div></div></div>
                        <div class="ap-score"><span class="ap-muted">Combined score</span><strong><?= hrms_app_num($person['combined_score'] ?? ($person['performance_score'] ?? 0), 1); ?></strong></div>
                        <div class="ap-muted">Work <?= hrms_app_num($person['work_score'] ?? 0, 1); ?> · Attendance <?= hrms_app_num($person['performance_score'] ?? 0, 1); ?></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="erp-empty">No leaderboard data found for this cycle. Add attendance summaries or daily attendance entries to generate ranking.</div>
        <?php endif; ?>
    </section>

    <section class="erp-card ap-table-card">
        <div class="erp-card-head">
            <div>
                <h3 class="erp-card-title"><i data-lucide="list-ordered"></i> <?= $viewerAudience === 'manager' ? 'Team Leaderboard' : 'Employee Leaderboard'; ?></h3>
                <p class="erp-card-note">Overall ranking uses combined score (60% work + 40% attendance). Company rank is shown for every employee.</p>
            </div>
        </div>
        <div class="erp-table-wrap">
                <?php if (!empty($leaderboardRows)): ?>
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th style="width:7%">Rank</th>
                                <th style="width:24%">Employee</th>
                                <th>Present</th>
                                <th>Late</th>
                                <th>Leave</th>
                                <th>Absent</th>
                                <th>OT</th>
                                <th>Sunday</th>
                                <th>Attendance</th>
                                <th>Work</th>
                                <th>Combined</th>
                                <th style="width:14%">Badge</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($leaderboardRows as $row): ?>
                                <?php
                                $initial = strtoupper(substr((string) ($row['display_name'] ?? 'E'), 0, 1));
                                $isMe = $currentUserId > 0 && (int) ($row['user_id'] ?? 0) === $currentUserId;
                                ?>
                                <tr id="ap-row-<?= (int) ($row['user_id'] ?? 0); ?>" class="<?= $isMe ? 'is-me' : ''; ?>">
                                    <td><span class="ap-rank">#<?= (int) ($row['rank_no'] ?? 0); ?></span><?php if ($isMe): ?> <span class="ap-badge blue">You</span><?php endif; ?></td>
                                    <td><div class="ap-person"><span class="ap-avatar"><?= esc($initial); ?></span><div><div class="ap-name"><?= esc($row['display_name'] ?? 'Employee'); ?></div><div class="ap-meta"><?= esc($row['employee_code'] ?? ''); ?> · <?= esc($row['department_name'] ?? 'No Department'); ?></div></div></div></td>
                                    <td><span class="ap-metric"><?= hrms_app_num($row['present_days'] ?? 0, 1); ?></span><div class="ap-muted"><?= hrms_app_num($row['attendance_percentage'] ?? 0, 0); ?>%</div></td>
                                    <td><span class="ap-metric"><?= hrms_app_num($row['late_days'] ?? 0, 1); ?></span></td>
                                    <td><span class="ap-metric"><?= hrms_app_num($row['leave_days'] ?? 0, 1); ?></span></td>
                                    <td><span class="ap-metric"><?= hrms_app_num($row['absent_days'] ?? 0, 1); ?></span></td>
                                    <td><span class="ap-metric"><?= hrms_app_hours($row['overtime_hours'] ?? 0); ?></span></td>
                                    <td><span class="ap-metric"><?= hrms_app_num($row['weekly_off_support_days'] ?? 0, 1); ?></span></td>
                                    <td><strong class="ap-metric"><?= hrms_app_num($row['performance_score'] ?? 0, 1); ?></strong></td>
                                    <td><span class="ap-metric"><?= hrms_app_num($row['work_score'] ?? 0, 1); ?></span></td>
                                    <td><strong class="ap-metric"><?= hrms_app_num($row['combined_score'] ?? ($row['performance_score'] ?? 0), 1); ?></strong></td>
                                    <td><span class="ap-badge <?= (($row['badge']['key'] ?? '') === 'needs_attention') ? 'warn' : ''; ?>"><?= esc($row['badge']['label'] ?? 'Reliable'); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="erp-empty">No employee ranking available for the selected cycle.</div>
                <?php endif; ?>
            </div>
    </section>

    <section class="ap-side-panels">
        <div class="erp-card">
                <div class="erp-card-head"><div><h3 class="erp-card-title"><i data-lucide="award"></i> Category Winners</h3></div></div>
                <div class="ap-side-list">
                    <?php
                    $winnerLabels = [
                        'overall' => 'Overall Performer',
                        'attendance' => 'Best Attendance',
                        'punctuality' => 'Most Punctual',
                        'overtime' => 'Overtime Support',
                        'weekly_off' => 'Weekly-off Support',
                        'reliability' => 'Most Reliable',
                    ];
                    foreach ($winnerLabels as $key => $label):
                        $winner = $categoryWinners[$key] ?? null;
                    ?>
                        <div class="ap-side-item">
                            <div><strong><?= esc($label); ?></strong><br><span><?= esc($winner['display_name'] ?? 'No data'); ?></span></div>
                            <span class="ap-badge"><?= $winner ? hrms_app_num($key === 'overall' ? ($winner['combined_score'] ?? ($winner['performance_score'] ?? 0)) : ($winner['performance_score'] ?? 0), 1) : '0'; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="erp-card">
                <div class="erp-card-head"><div><h3 class="erp-card-title"><i data-lucide="building-2"></i> Department Toppers</h3></div></div>
                <div class="ap-side-list">
                    <?php if (!empty($departmentToppers)): ?>
                        <?php foreach ($departmentToppers as $topper): ?>
                            <div class="ap-side-item">
                                <div><strong><?= esc($topper['department_name'] ?? 'Department'); ?></strong><br><span><?= esc($topper['display_name'] ?? 'Employee'); ?></span></div>
                                <span class="ap-badge"><?= hrms_app_num($topper['combined_score'] ?? ($topper['performance_score'] ?? 0), 1); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="erp-empty">No department toppers yet.</div>
                    <?php endif; ?>
                </div>
            </div>
    </section>

    <section class="erp-card">
        <div class="erp-card-head">
            <div>
                <h3 class="erp-card-title"><i data-lucide="scale"></i> Score Calculation</h3>
                <p class="erp-card-note">Approved leave has limited impact. Absence/LOP, punctuality, punch accuracy, and correction dependency affect reliability more.</p>
            </div>
        </div>
        <div class="ap-weights">
            <?php foreach ($scoreWeights as $weight): ?>
                <div class="ap-weight"><span><?= esc($weight['label'] ?? 'Score'); ?></span><strong><?= (int) ($weight['points'] ?? 0); ?> pts</strong></div>
            <?php endforeach; ?>
        </div>
    </section>

    <script>
    (function () {
    var page = document.querySelector('[data-appraisals-page]');
    if (!page || page.dataset.ready === '1') return;
    page.dataset.ready = '1';

    var form = page.querySelector('[data-appraisals-filter-form]');
    var jumpBtn = page.querySelector('[data-ap-jump-rank]');
    var resetBtn = page.querySelector('[data-ap-reset]');
    var applyBtn = page.querySelector('[data-ap-apply]');
    var periodTypeSelect = form ? form.querySelector('[name="period_type"]') : null;

    function toggleCustomRange() {
        if (!form || !periodTypeSelect) return;
        var show = periodTypeSelect.value === 'custom';
        form.querySelectorAll('[data-ap-custom-range]').forEach(function (el) {
            el.hidden = !show;
        });
    }

    if (periodTypeSelect) {
        periodTypeSelect.addEventListener('change', toggleCustomRange);
        toggleCustomRange();
    }

    function applyFilters() {
        if (!form) return;

        var params = new URLSearchParams(window.location.search || '');
        var formData = new FormData(form);

        [
            'period_type',
            'period_month',
            'department_id',
            'category',
            'top_count',
            'period_year',
            'period_start',
            'period_end'
        ].forEach(function (key) {
            if (formData.has(key)) {
                var value = String(formData.get(key) || '').trim();
                if (value !== '') {
                    params.set(key, value);
                } else {
                    params.delete(key);
                }
            }
        });

        var query = params.toString();
        var nextUrl = window.location.pathname + (query ? '?' + query : '') + '#appraisals';
        window.history.replaceState(null, '', nextUrl);

        if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') {
            window.HRMS_ADMIN.renderCurrentRoute();
        } else {
            window.location.reload();
        }
    }

    if (jumpBtn) {
        jumpBtn.addEventListener('click', function () {
            var target = page.querySelector('tr.is-me');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (applyBtn) {
                applyBtn.disabled = true;
                applyBtn.textContent = 'Loading...';
            }
            applyFilters();
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            var nextUrl = window.location.pathname + '#appraisals';
            window.history.replaceState(null, '', nextUrl);
            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') {
                window.HRMS_ADMIN.renderCurrentRoute();
            } else {
                window.location.reload();
            }
        });
    }

    if (window.lucide) window.lucide.createIcons();
})();
    </script>
</section>
