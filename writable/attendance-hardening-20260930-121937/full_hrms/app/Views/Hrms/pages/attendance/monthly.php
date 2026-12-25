<?php
/**
 * HRMS Monthly Attendance — detailed operational monthly review.
 * PHP 7.4.33 compatible.
 */

if (!function_exists('hrms_month_esc')) {
    function hrms_month_esc($value): string
    {
        if (function_exists('esc')) {
            return esc($value);
        }
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('hrms_month_selected')) {
    function hrms_month_selected($expected, $actual): string
    {
        return (string) $expected === (string) $actual ? ' selected' : '';
    }
}

$monthly = is_array($monthly_attendance ?? null) ? $monthly_attendance : array();
$filters = is_array($attendance_filters ?? null) ? $attendance_filters : array();
$endpoints = is_array($attendance_endpoints ?? null) ? $attendance_endpoints : array();
$context = is_array($attendance_context ?? null) ? $attendance_context : array();
$selected = is_array($monthly['filters'] ?? null) ? $monthly['filters'] : array();

$monthStart = (string) ($monthly['month'] ?? $context['month'] ?? date('Y-m-01'));
$monthInput = date('Y-m', strtotime($monthStart ?: date('Y-m-01')));
$initialJson = json_encode($monthly, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$demoModeEnabled = false;
?>
<section class="erp-page hma-page"
    data-att-monthly-page
    data-monthly-url="<?= hrms_month_esc($endpoints['monthly_data'] ?? '') ?>"
    data-detail-url="<?= hrms_month_esc($endpoints['monthly_detail'] ?? '') ?>"
    data-export-url="<?= hrms_month_esc($endpoints['export_monthly'] ?? '') ?>"
    data-lock-url="<?= hrms_month_esc($endpoints['monthly_lock'] ?? '') ?>"
    data-unlock-url="<?= hrms_month_esc($endpoints['monthly_unlock'] ?? '') ?>"
    data-initial='<?= hrms_month_esc($initialJson ?: '{}') ?>'>

    <header class="erp-page-hero hma-header">
        <div class="erp-page-hero-copy hma-title-wrap">
            <span class="hma-title-icon"><i data-lucide="calendar-range"></i></span>
            <div>
                <span class="erp-page-eyebrow">Attendance</span>
                <h1 class="erp-page-title">Monthly Attendance</h1>
                <p class="erp-page-desc">Review employee attendance totals, payable days, worked time, exceptions, and daily records for the selected month.</p>
            </div>
        </div>

        <div class="erp-page-actions hma-actions">
            <label class="hma-month-control">
                <i data-lucide="calendar-days"></i>
                <input type="month" value="<?= hrms_month_esc($monthInput) ?>" data-filter="month" aria-label="Attendance month">
            </label>
            <span class="hma-payroll-state" data-payroll-readiness>Checking payroll readiness…</span>
            <button type="button" class="hma-btn" data-action="export"><i data-lucide="download"></i><span>Export</span></button>
            <button type="button" class="hma-btn" data-action="reopen" hidden><i data-lucide="lock-open"></i><span>Reopen</span></button>
            <button type="button" class="hma-btn hma-btn-primary" data-action="finalize"><i data-lucide="lock-keyhole"></i><span>Finalize for Payroll</span></button>
            <button type="button" class="hma-btn" data-action="refresh"><i data-lucide="refresh-cw"></i><span>Refresh</span></button>
        </div>
    </header>

    <section class="erp-kpi-grid hma-kpis" aria-label="Monthly attendance metrics">
        <article class="erp-kpi hma-kpi">
            <div><span class="erp-kpi-label">Employees</span><strong class="erp-kpi-value" data-kpi="employees">—</strong><span class="erp-kpi-note">Selected workforce population</span></div>
            <span class="hma-kpi-icon blue"><i data-lucide="users"></i></span>
        </article>
        <article class="erp-kpi hma-kpi">
            <div><span class="erp-kpi-label">Avg Attendance</span><strong class="erp-kpi-value" data-kpi="attendance">—</strong><span class="erp-kpi-note">Calculated monthly summaries</span></div>
            <span class="hma-kpi-icon cyan"><i data-lucide="gauge"></i></span>
        </article>
        <article class="erp-kpi hma-kpi">
            <div><span class="erp-kpi-label">Needs Review</span><strong class="erp-kpi-value" data-kpi="review">—</strong><span class="erp-kpi-note">Missing or attention-required summaries</span></div>
            <span class="hma-kpi-icon warning"><i data-lucide="triangle-alert"></i></span>
        </article>
        <article class="erp-kpi hma-kpi">
            <div><span class="erp-kpi-label">Payable Days</span><strong class="erp-kpi-value" data-kpi="payable">—</strong><span class="erp-kpi-note">Current monthly summary output</span></div>
            <span class="hma-kpi-icon success"><i data-lucide="calendar-check"></i></span>
        </article>
        <article class="erp-kpi hma-kpi">
            <div><span class="erp-kpi-label">Work Time</span><strong class="erp-kpi-value" data-kpi="work">—</strong><span class="erp-kpi-note">Total recorded work time</span></div>
            <span class="hma-kpi-icon blue"><i data-lucide="clock-3"></i></span>
        </article>
        <article class="erp-kpi hma-kpi">
            <div><span class="erp-kpi-label">Approved Hourly OT</span><strong class="erp-kpi-value" data-kpi="overtime">—</strong><span class="erp-kpi-note">Payable approved OT (not raw detection)</span></div>
            <span class="hma-kpi-icon warning"><i data-lucide="timer-reset"></i></span>
        </article>
    </section>

    <section class="hma-filter-panel">
        <div class="hma-filter-grid">
            <label class="hma-field hma-search-field">
                <span>Search</span>
                <div class="hma-search"><i data-lucide="search"></i><input type="search" data-filter="search" value="<?= hrms_month_esc($selected['search'] ?? '') ?>" placeholder="Employee name, code, email or mobile"></div>
            </label>

            <label class="hma-field">
                <span>Branch</span>
                <select data-filter="branch_id">
                    <option value="">All branches</option>
                    <?php foreach (($filters['branches'] ?? array()) as $item): ?>
                        <option value="<?= (int) ($item['id'] ?? 0) ?>"<?= hrms_month_selected($selected['branch_id'] ?? '', $item['id'] ?? '') ?>><?= hrms_month_esc($item['branch_name'] ?? 'Branch') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="hma-field">
                <span>Department</span>
                <select data-filter="department_id">
                    <option value="">All departments</option>
                    <?php foreach (($filters['departments'] ?? array()) as $item): ?>
                        <option value="<?= (int) ($item['id'] ?? 0) ?>" data-branch-id="<?= (int) ($item['branch_id'] ?? 0) ?>"<?= hrms_month_selected($selected['department_id'] ?? '', $item['id'] ?? '') ?>><?= hrms_month_esc($item['department_name'] ?? 'Department') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="hma-field">
                <span>Designation</span>
                <select data-filter="designation_id">
                    <option value="">All designations</option>
                    <?php foreach (($filters['designations'] ?? array()) as $item): ?>
                        <option value="<?= (int) ($item['id'] ?? 0) ?>" data-branch-id="<?= (int) ($item['branch_id'] ?? 0) ?>" data-department-id="<?= (int) ($item['department_id'] ?? 0) ?>"<?= hrms_month_selected($selected['designation_id'] ?? '', $item['id'] ?? '') ?>><?= hrms_month_esc($item['designation_name'] ?? 'Designation') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="hma-field">
                <span>Shift</span>
                <select data-filter="shift_id">
                    <option value="">All shifts</option>
                    <?php foreach (($filters['shifts'] ?? array()) as $item): ?>
                        <option value="<?= (int) ($item['id'] ?? 0) ?>" data-branch-id="<?= (int) ($item['branch_id'] ?? 0) ?>"<?= hrms_month_selected($selected['shift_id'] ?? '', $item['id'] ?? '') ?>><?= hrms_month_esc($item['shift_name'] ?? 'Shift') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="hma-field">
                <span>Review status</span>
                <select data-filter="status">
                    <option value="">All summaries</option>
                    <option value="payroll_review"<?= hrms_month_selected($selected['status'] ?? '', 'payroll_review') ?>>Needs review</option>
                    <option value="low_attendance"<?= hrms_month_selected($selected['status'] ?? '', 'low_attendance') ?>>Low attendance</option>
                    <option value="high_late"<?= hrms_month_selected($selected['status'] ?? '', 'high_late') ?>>High late count</option>
                    <option value="not_calculated"<?= hrms_month_selected($selected['status'] ?? '', 'not_calculated') ?>>Not calculated</option>
                    <option value="calculated"<?= hrms_month_selected($selected['status'] ?? '', 'calculated') ?>>Calculated</option>
                    <option value="locked"<?= hrms_month_selected($selected['status'] ?? '', 'locked') ?>>Locked</option>
                </select>
            </label>

            <button type="button" class="hma-btn hma-clear-btn" data-action="clear-filters"><i data-lucide="x"></i><span>Clear</span></button>
        </div>
    </section>

    <section class="hma-workspace">
        <nav class="hma-tabs" aria-label="Monthly attendance views">
            <button type="button" class="hma-tab is-active" data-tab="summary"><i data-lucide="table-2"></i><span>Employee Summary</span></button>
            <button type="button" class="hma-tab" data-tab="calendar"><i data-lucide="calendar-days"></i><span>Daily Coverage</span></button>
        </nav>

        <div class="hma-panel is-active" data-panel="summary">
            <div class="hma-panel-head">
                <div>
                    <strong>Employee Monthly Summary</strong>
                    <span data-summary-caption>Loading monthly summaries…</span>
                </div>
            </div>
            <div class="hma-table-wrap">
                <table class="hma-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Working</th>
                            <th>Present</th>
                            <th>Paid Leave</th>
                            <th>LOP</th>
                            <th>Late</th>
                            <th>Work</th>
                            <th>Hourly OT</th>
                            <th>Full-Day OT</th>
                            <th>Payable</th>
                            <th>Attendance</th>
                            <th>Status</th>
                            <th aria-label="Details"></th>
                        </tr>
                    </thead>
                    <tbody data-summary-body>
                        <tr><td colspan="13" class="hma-empty">Loading monthly attendance…</td></tr>
                    </tbody>
                </table>
            </div>
            <footer class="hma-table-foot"><span data-table-count>—</span><span>Open an employee to review the daily breakdown.</span></footer>
        </div>

        <div class="hma-panel" data-panel="calendar" hidden>
            <div class="hma-panel-head">
                <div>
                    <strong>Daily Record Coverage</strong>
                    <span>Review daily HRMS record coverage against the workforce expected on each date.</span>
                </div>
            </div>

            <div class="hma-coverage-layout">
                <div class="hma-calendar-shell">
                    <div class="hma-weekdays" aria-hidden="true">
                        <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
                    </div>
                    <div class="hma-calendar" data-calendar></div>
                    <div class="hma-calendar-legend">
                        <span><i class="is-good"></i>High</span>
                        <span><i class="is-warning"></i>Partial</span>
                        <span><i class="is-danger"></i>Low / missing</span>
                        <span><i class="is-future"></i>Future date</span>
                    </div>
                </div>

                <aside class="hma-coverage-side">
                    <section class="hma-coverage-card">
                        <div class="hma-coverage-card-head"><strong>Month Coverage</strong><i data-lucide="activity"></i></div>
                        <div class="hma-coverage-stats">
                            <div><span>Average</span><strong data-coverage="average">0%</strong></div>
                            <div><span>High coverage</span><strong data-coverage="high">0</strong></div>
                            <div><span>Partial</span><strong data-coverage="partial">0</strong></div>
                            <div><span>Low / missing</span><strong data-coverage="low">0</strong></div>
                        </div>
                    </section>

                    <section class="hma-coverage-card">
                        <div class="hma-coverage-card-head"><strong>Selected Day</strong><i data-lucide="calendar-search"></i></div>
                        <div class="hma-coverage-day" data-coverage-day>
                            <div class="hma-empty">Select a calendar date to inspect its coverage.</div>
                        </div>
                    </section>
                </aside>
            </div>
        </div>
    </section>

    <div class="hma-drawer-backdrop" data-detail-backdrop hidden></div>
    <aside class="hma-drawer" data-detail-drawer hidden aria-hidden="true">
        <header class="hma-drawer-head">
            <div>
                <span class="hma-drawer-kicker">Monthly Attendance</span>
                <strong data-detail-name>Employee</strong>
                <small data-detail-meta>—</small>
            </div>
            <button type="button" class="hma-icon-btn" data-action="close-detail" aria-label="Close monthly attendance details"><i data-lucide="x"></i></button>
        </header>

        <div class="hma-drawer-body">
            <section class="hma-detail-section">
                <div class="hma-detail-section-head"><strong>Month Summary</strong><span data-detail-status class="hma-chip">—</span></div>
                <div class="hma-detail-grid">
                    <div><span>Working</span><strong data-detail="working_days">0</strong></div>
                    <div><span>Present</span><strong data-detail="present_days">0</strong></div>
                    <div><span>Paid Leave</span><strong data-detail="paid_leave_days">0</strong></div>
                    <div><span>Unpaid Leave</span><strong data-detail="unpaid_leave_days">0</strong></div>
                    <div><span>LOP</span><strong data-detail="lop_days">0</strong></div>
                    <div><span>Payable</span><strong data-detail="payable_days">0</strong></div>
                </div>
            </section>

            <section class="hma-detail-section">
                <div class="hma-detail-section-head"><strong>Time Summary</strong></div>
                <div class="hma-detail-grid hma-detail-grid-time">
                    <div><span>Worked</span><strong data-detail="total_work_minutes">0m</strong></div>
                    <div><span>Late</span><strong data-detail="total_late_minutes">0m</strong></div>
                    <div><span>Detected OT</span><strong data-detail="total_overtime_minutes">0m</strong></div>
                    <div><span>Approved Hourly OT</span><strong data-detail="approved_overtime_minutes">0m</strong></div>
                    <div><span>Approved Full-Day OT</span><strong data-detail="full_day_overtime_days">0</strong></div>
                    <div><span>Attendance</span><strong data-detail="attendance_percentage">0%</strong></div>
                </div>
                <p class="hma-day-note" style="margin-top:.65rem;">Detected OT is raw attendance evidence only. Payroll uses Approved Hourly OT and Approved Full-Day OT. Full-Day OT pays one unit and does not auto-stack Hourly OT on the same request.</p>
            </section>

            <section class="hma-detail-section">
                <div class="hma-detail-section-head"><strong>Calculation</strong></div>
                <div class="hma-meta-list">
                    <div><span>Calculated by</span><strong data-detail="calculated_by_name">—</strong></div>
                    <div><span>Calculated at</span><strong data-detail="calculated_at">—</strong></div>
                    <div><span>Locked by</span><strong data-detail="locked_by_name">—</strong></div>
                    <div><span>Locked at</span><strong data-detail="locked_at">—</strong></div>
                </div>
            </section>

            <section class="hma-detail-section hma-daily-breakdown-section">
                <div class="hma-detail-section-head"><strong>Daily Breakdown</strong><span data-detail-days>—</span></div>
                <div class="hma-day-workspace">
                    <div class="hma-day-list" data-detail-day-list>
                        <div class="hma-empty">Select an employee to load the daily breakdown.</div>
                    </div>
                    <div class="hma-day-inspector" data-detail-day-inspector>
                        <div class="hma-empty">Select a day to inspect its attendance record.</div>
                    </div>
                </div>
            </section>
        </div>
    </aside>

    <div class="hma-toast" data-toast hidden role="status" aria-live="polite"></div>
</section>

<style>
.hma-page{
    --hma-accent:var(--ems-blue);
    --hma-accent-soft:var(--ems-blue-soft);
    width:100%;max-width:1440px;min-width:0;margin:0 auto;
    display:grid;gap:1rem;color:var(--ems-text);overflow-x:hidden
}
.hma-page *,.hma-page *::before,.hma-page *::after{box-sizing:border-box}
.hma-page [hidden]{display:none!important}
.hma-page button,.hma-page input,.hma-page select{font:inherit}
.hma-page.is-loading{pointer-events:none}
.hma-page.is-loading .hma-workspace,.hma-page.is-loading .hma-kpi{opacity:.68}
.hma-demo-badge{
    display:inline-block;margin-left:.45rem;padding:.12rem .45rem;
    font-size:.68rem;font-weight:600;letter-spacing:.02em;vertical-align:middle;
    border-radius:4px;color:#8a5a00;background:#fff6e0;border:1px solid #f0d59a
}

.hma-title-wrap{display:flex;align-items:center;gap:.875rem;min-width:0}
.hma-title-icon{
    width:2.5rem;height:2.5rem;flex:0 0 2.5rem;
    display:grid;place-items:center;border:1px solid var(--ems-border-card);
    border-radius:8px;background:var(--ems-surface);color:var(--hma-accent)
}
.hma-title-icon svg{width:1.05rem;height:1.05rem}

.hma-payroll-state{min-height:2.25rem;display:inline-flex;align-items:center;padding:0 .7rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);font-size:.72rem;font-weight:700;color:var(--ems-text-muted)}
.hma-payroll-state.is-ready{color:var(--ems-success-text,#087443);background:var(--ems-success-soft,#ecfdf5);border-color:var(--ems-success-border,#b7ebd2)}
.hma-payroll-state.is-locked{color:var(--ems-blue);background:var(--ems-blue-soft);border-color:var(--ems-blue-border,var(--ems-border-control))}
.hma-payroll-state.is-warning{color:var(--ems-warning-text,#8a5a00);background:var(--ems-warning-soft,#fff8e7);border-color:var(--ems-warning-border,#f0d59a)}
.hma-actions{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
.hma-btn,.hma-icon-btn,.hma-month-control{
    min-height:2.5rem;border:1px solid var(--ems-border-control);border-radius:6px;
    background:var(--ems-control-bg);color:var(--ems-text-deep)
}
.hma-btn{
    padding:0 .875rem;display:inline-flex;align-items:center;justify-content:center;gap:.45rem;
    font-size:.8125rem;font-weight:600;cursor:pointer
}
.hma-btn svg,.hma-icon-btn svg,.hma-month-control svg{width:1rem;height:1rem}
.hma-btn:hover,.hma-icon-btn:hover,.hma-month-control:hover{background:var(--ems-control-hover-bg)}
.hma-btn-primary{border-color:var(--ems-primary);background:var(--ems-primary);color:var(--ems-on-primary)}
.hma-btn-primary:hover{border-color:var(--ems-primary);background:var(--ems-primary);color:var(--ems-on-primary)}
.hma-icon-btn{width:2.5rem;display:grid;place-items:center;cursor:pointer}
.hma-month-control{position:relative;display:flex;align-items:center;gap:.45rem;padding:0 .7rem}
.hma-month-control input{border:0;outline:0;background:transparent;color:var(--ems-text);font-size:.8125rem}

.hma-kpis{grid-template-columns:repeat(6,minmax(0,1fr));gap:.65rem}
.hma-kpi{min-height:5.45rem;position:relative;padding:.8rem .85rem}
.hma-kpi>div{min-width:0;display:grid;gap:.1rem;padding-right:2.45rem}
.hma-kpi .erp-kpi-label{font-size:.65rem;font-weight:600;letter-spacing:.02em;text-transform:uppercase}
.hma-kpi .erp-kpi-value{font-size:1.28rem;font-weight:600;letter-spacing:-.02em;line-height:1.1}
.hma-kpi .erp-kpi-note{
    margin-top:.12rem;font-size:.67rem;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis
}
.hma-kpi-icon{
    position:absolute;top:.82rem;right:.82rem;width:2rem;height:2rem;
    display:grid;place-items:center;border-radius:8px
}
.hma-kpi-icon svg{width:.92rem;height:.92rem}
.hma-kpi-icon.blue{background:var(--ems-blue-soft);color:var(--ems-blue)}
.hma-kpi-icon.cyan{background:var(--ems-cyan-soft);color:var(--ems-cyan)}
.hma-kpi-icon.success{background:var(--ems-green-soft);color:var(--ems-green)}
.hma-kpi-icon.warning{background:var(--ems-orange-soft);color:var(--ems-orange)}

.hma-filter-panel{
    padding:.75rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface)
}
.hma-filter-grid{
    display:grid;grid-template-columns:minmax(15rem,1.7fr) repeat(5,minmax(8rem,1fr)) auto;
    gap:.6rem;align-items:end
}
.hma-field{display:grid;gap:.3rem;min-width:0}
.hma-field>span{font-size:.6875rem;color:var(--ems-muted);font-weight:500}
.hma-field select,.hma-search{
    height:2.5rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg)
}
.hma-field select{width:100%;padding:0 .7rem;color:var(--ems-text);outline:0;font-size:.8125rem}
.hma-search{display:flex;align-items:center;gap:.45rem;padding:0 .7rem;color:var(--ems-muted)}
.hma-search svg{width:.95rem;height:.95rem;flex:0 0 auto}
.hma-search input{width:100%;border:0;outline:0;background:transparent;color:var(--ems-text);font-size:.8125rem}
.hma-clear-btn{align-self:end}

.hma-workspace{
    border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:hidden
}
.hma-tabs{
    min-height:3.2rem;padding:.38rem;display:flex;align-items:center;gap:.3rem;
    border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface)
}
.hma-tab{
    min-height:2.35rem;padding:0 .8rem;border:1px solid transparent;border-radius:6px;
    background:transparent;color:var(--ems-muted);display:inline-flex;align-items:center;gap:.42rem;
    font-size:.75rem;font-weight:500;cursor:pointer
}
.hma-tab svg{width:.92rem;height:.92rem}
.hma-tab:hover{background:var(--ems-control-hover-bg);color:var(--ems-text-deep)}
.hma-tab.is-active{
    border-color:var(--ems-primary);background:var(--ems-primary);color:var(--ems-on-primary)
}
.hma-panel[hidden]{display:none!important}
.hma-panel-head{
    min-height:3rem;padding:.65rem .8rem;border-bottom:1px solid var(--ems-border-light);
    display:flex;align-items:center;justify-content:space-between;gap:1rem
}
.hma-panel-head strong{display:block;color:var(--ems-text-deep);font-size:.8125rem;font-weight:600}
.hma-panel-head span{display:block;margin-top:.08rem;color:var(--ems-muted);font-size:.7rem}

.hma-table-wrap{max-height:24rem;overflow:auto;scrollbar-width:thin}
.hma-table{width:100%;min-width:68rem;border-collapse:collapse}
.hma-table th{
    position:sticky;top:0;z-index:2;padding:.62rem .65rem;border-bottom:1px solid var(--ems-border-light);
    background:var(--ems-surface-soft);color:var(--ems-muted);font-size:.64rem;font-weight:600;
    text-align:left;text-transform:uppercase;letter-spacing:.02em;white-space:nowrap
}
.hma-table td{
    padding:.62rem .65rem;border-bottom:1px solid var(--ems-border-light);
    color:var(--ems-text);font-size:.72rem;vertical-align:middle;white-space:nowrap
}
.hma-table tbody tr:hover{background:var(--ems-control-hover-bg)}
.hma-table tbody tr:last-child td{border-bottom:0}
.hma-person{display:flex;align-items:center;gap:.55rem;min-width:11rem}
.hma-avatar{
    width:2rem;height:2rem;flex:0 0 2rem;display:grid;place-items:center;
    border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);
    color:var(--ems-text-deep);font-size:.65rem;font-weight:600
}
.hma-person strong{display:block;color:var(--ems-text-deep);font-size:.75rem;font-weight:600}
.hma-person small{display:block;margin-top:.05rem;color:var(--ems-muted);font-size:.65rem}
.hma-number{font-variant-numeric:tabular-nums}
.hma-attendance{
    min-width:4.3rem;display:grid;gap:.2rem
}
.hma-attendance strong{font-size:.75rem;font-weight:600}
.hma-progress{height:.3rem;border-radius:5px;background:var(--ems-border-light);overflow:hidden}
.hma-progress span{display:block;height:100%;border-radius:5px;background:var(--ems-blue)}
.hma-progress.is-warning span{background:var(--ems-orange)}
.hma-progress.is-danger span{background:var(--ems-red)}
.hma-progress .pct-0{width:0}.hma-progress .pct-1{width:10%}.hma-progress .pct-2{width:20%}.hma-progress .pct-3{width:30%}.hma-progress .pct-4{width:40%}.hma-progress .pct-5{width:50%}.hma-progress .pct-6{width:60%}.hma-progress .pct-7{width:70%}.hma-progress .pct-8{width:80%}.hma-progress .pct-9{width:90%}.hma-progress .pct-10{width:100%}
.hma-chip{
    min-height:1.45rem;padding:0 .4rem;border:1px solid var(--ems-border-light);border-radius:5px;
    background:var(--ems-surface-soft);display:inline-flex;align-items:center;
    color:var(--ems-muted);font-size:.64rem;font-weight:600;text-transform:capitalize
}
.hma-chip.is-good{background:var(--ems-green-soft);color:var(--ems-green)}
.hma-chip.is-warning{background:var(--ems-orange-soft);color:var(--ems-orange)}
.hma-chip.is-danger{background:var(--ems-red-soft);color:var(--ems-red)}
.hma-detail-btn{
    width:2rem;height:2rem;border:1px solid var(--ems-border-control);border-radius:6px;
    background:var(--ems-control-bg);color:var(--ems-muted);display:grid;place-items:center;cursor:pointer
}
.hma-detail-btn:hover{background:var(--ems-control-hover-bg);color:var(--hma-accent)}
.hma-detail-btn svg{width:.9rem;height:.9rem}
.hma-empty{padding:1.75rem!important;text-align:center!important;color:var(--ems-muted)!important}
.hma-table-foot{
    min-height:2.6rem;padding:.55rem .8rem;border-top:1px solid var(--ems-border-light);
    display:flex;align-items:center;justify-content:space-between;gap:.7rem;color:var(--ems-muted);font-size:.68rem
}

.hma-coverage-layout{
    display:grid;grid-template-columns:minmax(0,1fr) 17rem;gap:.75rem;padding:.75rem;align-items:start
}
.hma-calendar-shell{
    min-width:0;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);overflow:hidden
}
.hma-weekdays{
    display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:.35rem;
    padding:.45rem .55rem;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface-soft)
}
.hma-weekdays span{text-align:center;color:var(--ems-muted);font-size:.62rem;font-weight:600;text-transform:uppercase}
.hma-calendar{
    padding:.55rem;display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:.35rem
}
.hma-day{
    min-height:3.8rem;padding:.4rem .45rem;border:1px solid var(--ems-border-light);border-radius:8px;
    background:var(--ems-surface);display:grid;align-content:space-between;gap:.25rem;
    color:inherit;text-align:left;cursor:pointer
}
.hma-day:hover{border-color:var(--ems-border-strong);background:var(--ems-control-hover-bg)}
.hma-day.is-selected{box-shadow:inset 0 0 0 1px var(--ems-primary);border-color:var(--ems-primary)}
.hma-day.is-outside{visibility:hidden;pointer-events:none}
.hma-day-head{display:flex;align-items:center;justify-content:space-between;gap:.3rem}
.hma-day-head strong{font-size:.7rem;font-weight:600;color:var(--ems-text-deep)}
.hma-day-head span{font-size:.58rem;color:var(--ems-muted)}
.hma-day-value{font-size:.82rem;font-weight:600;color:var(--ems-text-deep)}
.hma-day small{
    display:block;max-width:100%;font-size:.57rem;color:var(--ems-muted);
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis
}
.hma-day.is-good{border-color:var(--ems-green);background:var(--ems-green-soft)}
.hma-day.is-warning{border-color:var(--ems-orange);background:var(--ems-orange-soft)}
.hma-day.is-danger{border-color:var(--ems-red);background:var(--ems-red-soft)}
.hma-day.is-future{border-color:var(--ems-border-light);background:var(--ems-surface-soft);opacity:.72}
.hma-calendar-legend{
    padding:.5rem .6rem;border-top:1px solid var(--ems-border-light);
    display:flex;align-items:center;gap:.65rem;flex-wrap:wrap;color:var(--ems-muted);font-size:.62rem
}
.hma-calendar-legend span{display:inline-flex;align-items:center;gap:.25rem}
.hma-calendar-legend i{width:.5rem;height:.5rem;border-radius:5px;background:var(--ems-border-light)}
.hma-calendar-legend i.is-good{background:var(--ems-green)}
.hma-calendar-legend i.is-warning{background:var(--ems-orange)}
.hma-calendar-legend i.is-danger{background:var(--ems-red)}
.hma-calendar-legend i.is-future{background:var(--ems-muted-2)}
.hma-coverage-side{display:grid;gap:.65rem}
.hma-coverage-card{
    border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);overflow:hidden
}
.hma-coverage-card-head{
    min-height:2.55rem;padding:.6rem .7rem;border-bottom:1px solid var(--ems-border-light);
    display:flex;align-items:center;justify-content:space-between;gap:.45rem
}
.hma-coverage-card-head strong{font-size:.75rem;font-weight:600;color:var(--ems-text-deep)}
.hma-coverage-card-head svg{width:.9rem;height:.9rem;color:var(--hma-accent)}
.hma-coverage-stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
.hma-coverage-stats>div{
    padding:.6rem .65rem;border-right:1px solid var(--ems-border-light);border-bottom:1px solid var(--ems-border-light)
}
.hma-coverage-stats>div:nth-child(2n){border-right:0}
.hma-coverage-stats span,.hma-coverage-day span{display:block;color:var(--ems-muted);font-size:.62rem}
.hma-coverage-stats strong,.hma-coverage-day strong{
    display:block;margin-top:.08rem;color:var(--ems-text-deep);font-size:.78rem;font-weight:600
}
.hma-coverage-day{padding:.65rem}
.hma-coverage-day-title{display:flex;align-items:center;justify-content:space-between;gap:.45rem;margin-bottom:.55rem}
.hma-coverage-day-title strong{margin:0;font-size:.78rem}
.hma-coverage-day-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));border:1px solid var(--ems-border-light);border-radius:6px;overflow:hidden}
.hma-coverage-day-grid>div{padding:.5rem .55rem;border-right:1px solid var(--ems-border-light);border-bottom:1px solid var(--ems-border-light)}
.hma-coverage-day-grid>div:nth-child(2n){border-right:0}
.hma-coverage-day-note{margin-top:.5rem;color:var(--ems-muted);font-size:.64rem;line-height:1.4}

.hma-drawer-backdrop{
    position:fixed;inset:0;z-index:1160;background:var(--ems-backdrop)
}
.hma-drawer{
    position:fixed;top:0;right:0;bottom:0;z-index:1170;width:min(42rem,96vw);
    border-left:1px solid var(--ems-border-card);background:var(--ems-surface);
    display:grid;grid-template-rows:auto minmax(0,1fr);box-shadow:var(--ems-shadow-card)
}
.hma-drawer-head{
    min-height:4rem;padding:.75rem .85rem;border-bottom:1px solid var(--ems-border-light);
    display:flex;align-items:center;justify-content:space-between;gap:.75rem
}
.hma-drawer-kicker{
    display:block;margin-bottom:.08rem;color:var(--hma-accent);font-size:.62rem;font-weight:600;
    text-transform:uppercase;letter-spacing:.03em
}
.hma-drawer-head strong{display:block;color:var(--ems-text-deep);font-size:.9rem;font-weight:600}
.hma-drawer-head small{display:block;margin-top:.08rem;color:var(--ems-muted);font-size:.68rem}
.hma-drawer-body{padding:.75rem;overflow:hidden;display:grid;grid-template-rows:auto auto auto minmax(16rem,1fr);align-content:stretch;gap:.65rem}
.hma-detail-section{
    border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);overflow:hidden
}
.hma-detail-section-head{
    min-height:2.55rem;padding:.6rem .7rem;border-bottom:1px solid var(--ems-border-light);
    display:flex;align-items:center;justify-content:space-between;gap:.5rem
}
.hma-detail-section-head strong{font-size:.75rem;font-weight:600;color:var(--ems-text-deep)}
.hma-detail-section-head>span:not(.hma-chip){font-size:.65rem;color:var(--ems-muted)}
.hma-detail-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}
.hma-detail-grid-time{grid-template-columns:repeat(2,minmax(0,1fr))}
.hma-detail-grid>div{
    padding:.6rem .7rem;border-right:1px solid var(--ems-border-light);border-bottom:1px solid var(--ems-border-light)
}
.hma-detail-grid>div:nth-child(3n){border-right:0}
.hma-detail-grid-time>div:nth-child(3n){border-right:1px solid var(--ems-border-light)}
.hma-detail-grid-time>div:nth-child(2n){border-right:0}
.hma-detail-grid span,.hma-meta-list span{display:block;color:var(--ems-muted);font-size:.63rem}
.hma-detail-grid strong,.hma-meta-list strong{display:block;margin-top:.08rem;color:var(--ems-text-deep);font-size:.72rem;font-weight:600}
.hma-meta-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
.hma-meta-list>div{padding:.6rem .7rem;border-right:1px solid var(--ems-border-light);border-bottom:1px solid var(--ems-border-light)}
.hma-meta-list>div:nth-child(2n){border-right:0}
.hma-daily-breakdown-section{
    min-height:0;display:grid;grid-template-rows:auto minmax(0,1fr)
}
.hma-day-workspace{
    min-height:0;display:grid;grid-template-columns:15rem minmax(0,1fr)
}
.hma-day-list{
    min-height:0;overflow:auto;scrollbar-width:thin;border-right:1px solid var(--ems-border-light)
}
.hma-day-row{
    width:100%;min-height:3.15rem;padding:.48rem .55rem;border:0;border-bottom:1px solid var(--ems-border-light);
    background:var(--ems-surface);display:grid;grid-template-columns:2.7rem minmax(0,1fr);
    align-items:center;gap:.5rem;color:inherit;text-align:left;cursor:pointer
}
.hma-day-row:last-child{border-bottom:0}
.hma-day-row:hover{background:var(--ems-control-hover-bg)}
.hma-day-row.is-selected{background:var(--hma-accent-soft);box-shadow:inset 2px 0 0 var(--hma-accent)}
.hma-day-date strong{font-size:.7rem;font-weight:600;color:var(--ems-text-deep)}
.hma-day-date small{display:block;margin-top:.03rem;font-size:.6rem;color:var(--ems-muted)}
.hma-day-row-main{min-width:0}
.hma-day-row-main-top{display:flex;align-items:center;justify-content:space-between;gap:.35rem}
.hma-day-row-main strong{font-size:.68rem;font-weight:600;color:var(--ems-text-deep);white-space:nowrap}
.hma-day-row-main small{
    display:block;margin-top:.12rem;color:var(--ems-muted);font-size:.6rem;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis
}
.hma-day-inspector{min-width:0;overflow:auto;padding:.65rem;scrollbar-width:thin}
.hma-day-inspector-head{
    display:flex;align-items:flex-start;justify-content:space-between;gap:.6rem;
    padding-bottom:.55rem;margin-bottom:.6rem;border-bottom:1px solid var(--ems-border-light)
}
.hma-day-inspector-head span{display:block;color:var(--hma-accent);font-size:.61rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.hma-day-inspector-head strong{display:block;margin-top:.08rem;color:var(--ems-text-deep);font-size:.85rem;font-weight:600}
.hma-day-inspector-grid{
    display:grid;grid-template-columns:repeat(2,minmax(0,1fr));
    border:1px solid var(--ems-border-light);border-radius:8px;overflow:hidden
}
.hma-day-inspector-grid>div{
    padding:.55rem .6rem;border-right:1px solid var(--ems-border-light);border-bottom:1px solid var(--ems-border-light)
}
.hma-day-inspector-grid>div:nth-child(2n){border-right:0}
.hma-day-inspector-grid span{display:block;color:var(--ems-muted);font-size:.61rem}
.hma-day-inspector-grid strong{display:block;margin-top:.08rem;color:var(--ems-text-deep);font-size:.7rem;font-weight:600;line-height:1.3}
.hma-day-evidence{
    margin-top:.6rem;padding:.55rem .6rem;border:1px solid var(--ems-border-light);border-radius:6px;
    background:var(--ems-surface-soft);display:grid;gap:.35rem
}
.hma-day-evidence-row{display:flex;align-items:center;justify-content:space-between;gap:.55rem;font-size:.64rem}
.hma-day-evidence-row span{color:var(--ems-muted)}
.hma-day-evidence-row strong{color:var(--ems-text-deep);font-weight:600}
.hma-day-note{
    margin-top:.6rem;padding:.55rem .6rem;border:1px solid var(--ems-border-light);border-radius:6px;
    background:var(--ems-surface-soft);color:var(--ems-muted);font-size:.64rem;line-height:1.4
}
.hma-toast{
    position:fixed;right:1.25rem;bottom:1.25rem;z-index:1200;max-width:24rem;
    padding:.7rem .85rem;border:1px solid var(--ems-border-card);border-radius:8px;
    background:var(--ems-surface);color:var(--ems-text-deep);font-size:.78rem;box-shadow:var(--ems-shadow-card)
}
.hma-toast.is-error{border-color:var(--ems-red)}
.hma-toast.is-success{border-color:var(--ems-green)}

@media(max-width:1180px){
    .hma-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}
    .hma-filter-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
    .hma-search-field{grid-column:1/-1}
    .hma-coverage-layout{grid-template-columns:1fr}
    .hma-coverage-side{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:820px){
    .hma-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
    .hma-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .hma-search-field{grid-column:1/-1}
    .hma-actions,.hma-actions .hma-btn,.hma-actions .hma-month-control{width:100%}
    .hma-coverage-side{grid-template-columns:1fr}
    .hma-drawer-body{overflow-y:auto;display:block}
    .hma-drawer-body>.hma-detail-section{margin-bottom:.65rem}
    .hma-day-workspace{grid-template-columns:1fr}
    .hma-day-list{max-height:16rem;border-right:0;border-bottom:1px solid var(--ems-border-light)}
    .hma-day-inspector{min-height:15rem}
}
@media(max-width:620px){
    .hma-kpis,.hma-filter-grid{grid-template-columns:1fr}
    .hma-weekdays{display:none}
    .hma-calendar{grid-template-columns:repeat(2,minmax(0,1fr))}
    .hma-table-foot{align-items:flex-start;flex-direction:column}
    .hma-detail-grid,.hma-detail-grid-time,.hma-meta-list{grid-template-columns:1fr}
    .hma-detail-grid>div,.hma-detail-grid-time>div,.hma-meta-list>div{border-right:0}
    .hma-day-inspector-grid{grid-template-columns:1fr}
    .hma-day-inspector-grid>div{border-right:0}
}
</style>

<script>
(function(){
    'use strict';
    var root=document.querySelector('[data-att-monthly-page]');
    if(!root)return;

    var monthlyUrl=root.getAttribute('data-monthly-url')||'';
    var detailUrl=root.getAttribute('data-detail-url')||'';
    var exportUrl=root.getAttribute('data-export-url')||'';
    var lockUrl=root.getAttribute('data-lock-url')||'';
    var unlockUrl=root.getAttribute('data-unlock-url')||'';
    var state={data:{},tab:'summary',searchTimer:null,requestId:0,detailDays:[],selectedDetailDay:-1,selectedCoverageDate:''};

    try{state.data=JSON.parse(root.getAttribute('data-initial')||'{}')||{};}catch(e){state.data={};}

    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);});}
    function num(v){var n=Number(v||0);return Number.isFinite(n)?n:0;}
    function clean(v){var n=num(v);return Math.abs(n-Math.round(n))<.001?String(Math.round(n)):n.toFixed(1).replace(/\.0$/,'');}
    function percent(v){return clean(v)+'%';}
    function minutes(v){var m=Math.max(0,Math.round(num(v)));var h=Math.floor(m/60),r=m%60;if(h&&r)return h+'h '+r+'m';if(h)return h+'h';return r+'m';}
    function dateTime(v){if(!v)return'—';var d=new Date(String(v).replace(' ','T'));if(Number.isNaN(d.getTime()))return String(v);return d.toLocaleString([], {year:'numeric',month:'short',day:'numeric',hour:'2-digit',minute:'2-digit'});}
    function timeOnly(v){if(!v)return'—';var d=new Date(String(v).replace(' ','T'));if(Number.isNaN(d.getTime()))return String(v).slice(11,16)||String(v);return d.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});}
    function initials(name){return String(name||'NA').split(/\s+/).filter(Boolean).slice(0,2).map(function(p){return p.charAt(0).toUpperCase();}).join('')||'NA';}
    function label(v){var s=String(v||'').replace(/_/g,' ');return s?s.replace(/\b\w/g,function(m){return m.toUpperCase();}):'—';}
    function tone(row){
        var status=String(row.status||'').toLowerCase(),pct=num(row.attendance_percentage),late=num(row.late_days),absent=num(row.absent_days);
        if(status==='not_calculated'||status==='draft')return'warning';
        if(pct<70)return'danger';
        if(pct<85||late>=3||absent>=2)return'warning';
        return'good';
    }
    function statusChip(status,row){
        var t=row?tone(row):(String(status||'').toLowerCase()==='locked'?'good':'');
        return '<span class="hma-chip'+(t?' is-'+t:'')+'">'+esc(label(status||'not_calculated'))+'</span>';
    }
    function filters(){
        var out={limit:500,offset:0};
        root.querySelectorAll('[data-filter]').forEach(function(el){
            var key=el.getAttribute('data-filter'),value=String(el.value||'').trim();
            if(key==='month'&&value){
                if(/^\d{4}-\d{2}$/.test(value))value+='-01';
            }
            if(value!=='')out[key]=value;
        });
        return out;
    }
    function queryUrl(base,params){
        var url=new URL(base,window.location.origin);
        Object.keys(params||{}).forEach(function(k){if(params[k]!==''&&params[k]!=null)url.searchParams.set(k,params[k]);});
        try{
            var current=new URLSearchParams(window.location.search||'');
            ['user_id','appuser','brand_id','hrms_brand_id'].forEach(function(k){if(current.has(k)&&!url.searchParams.has(k))url.searchParams.set(k,current.get(k));});
        }catch(e){}
        return url.toString();
    }
    function fetchJson(url){
        return fetch(url,{credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
            .then(function(r){return r.json().catch(function(){return{};}).then(function(j){if(!r.ok||j.success===false)throw new Error(j.message||('Request failed with status '+r.status));return j;});});
    }
    function postJson(url,data){
        var body=new FormData();Object.keys(data||{}).forEach(function(k){body.append(k,data[k]);});
        return fetch(queryUrl(url,{}),{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body:body})
            .then(function(r){return r.json().catch(function(){return{};}).then(function(j){if(!r.ok||j.success===false)throw new Error(j.message||('Request failed with status '+r.status));return j;});});
    }

    function payload(j){return j&&j.data?j.data:j||{};}
    function toast(message,toneName){
        var el=root.querySelector('[data-toast]');if(!el)return;
        el.textContent=message||'';el.className='hma-toast'+(toneName?' is-'+toneName:'');el.hidden=false;
        clearTimeout(toast._timer);toast._timer=setTimeout(function(){el.hidden=true;},3000);
    }

    function renderKpis(data){
        var m=data.metrics||{};
        var map={
            employees:String(m.employee_count||0),
            attendance:percent(m.average_attendance_percentage||0),
            review:String(m.needs_review_count||0),
            payable:clean(m.payable_days||0),
            work:minutes(m.total_work_minutes||0),
            overtime:minutes(m.approved_overtime_minutes||m.total_overtime_minutes||0)
        };
        Object.keys(map).forEach(function(key){var el=root.querySelector('[data-kpi="'+key+'"]');if(el)el.textContent=map[key];});
    }

    function renderRows(data){
        var rows=Array.isArray(data.rows)?data.rows:[],body=root.querySelector('[data-summary-body]'),total=num(data.filtered_employee_count||data.total||rows.length);
        var caption=root.querySelector('[data-summary-caption]'),count=root.querySelector('[data-table-count]');
        if(caption)caption.textContent=rows.length+' loaded · '+total+' matching employee'+(total===1?'':'s');
        if(count)count.textContent='Showing '+rows.length+' of '+total;
        if(!body)return;
        if(!rows.length){body.innerHTML='<tr><td colspan="13" class="hma-empty">No monthly summaries match the current filters.</td></tr>';return;}
        body.innerHTML=rows.map(function(r){
            var pct=Math.max(0,Math.min(100,num(r.attendance_percentage))),t=tone(r);
            return '<tr>'+
                '<td><div class="hma-person"><span class="hma-avatar">'+esc(initials(r.display_name))+'</span><div><strong>'+esc(r.display_name||'Employee')+'</strong><small>'+esc((r.employee_code||'')+(r.department_name?' · '+r.department_name:''))+'</small></div></div></td>'+
                '<td class="hma-number">'+esc(clean(r.working_days))+'</td>'+
                '<td class="hma-number">'+esc(clean(r.present_days))+'</td>'+
                '<td class="hma-number">'+esc(clean(r.paid_leave_days||0))+'</td>'+
                '<td class="hma-number">'+esc(clean(r.lop_days||0))+'</td>'+
                '<td class="hma-number">'+esc(clean(r.late_days))+'</td>'+
                '<td class="hma-number">'+esc(minutes(r.total_work_minutes))+'</td>'+
                '<td class="hma-number">'+esc(minutes(r.approved_overtime_minutes||0))+'</td>'+
                '<td class="hma-number">'+esc(clean(r.full_day_overtime_days||0))+'</td>'+
                '<td class="hma-number"><strong>'+esc(clean(r.payable_days))+'</strong></td>'+
                '<td><div class="hma-attendance"><strong>'+esc(percent(pct))+'</strong><span class="hma-progress'+(t==='warning'?' is-warning':(t==='danger'?' is-danger':''))+'"><span class="pct-'+Math.max(0,Math.min(10,Math.round(pct/10)))+'"></span></span></div></td>'+
                '<td>'+statusChip(r.status,r)+'</td>'+
                '<td><button type="button" class="hma-detail-btn" data-open-detail="'+esc(r.user_id)+'" aria-label="Open '+esc(r.display_name||'employee')+' monthly attendance"><i data-lucide="chevron-right"></i></button></td>'+
            '</tr>';
        }).join('');
        body.querySelectorAll('[data-open-detail]').forEach(function(btn){btn.addEventListener('click',function(){openDetail(btn.getAttribute('data-open-detail'));});});
        if(window.lucide)window.lucide.createIcons();
    }

    function renderCoverageDay(day){
        var box=root.querySelector('[data-coverage-day]');if(!box)return;
        if(!day){box.innerHTML='<div class="hma-empty">Select a calendar date to inspect its coverage.</div>';return;}
        var future=!!day.is_future;
        box.innerHTML=
            '<div class="hma-coverage-day-title"><div><span>'+esc(day.weekday||'')+'</span><strong>'+esc(day.date||'')+'</strong></div>'+
            '<span class="hma-chip'+(future?'':(num(day.coverage_percentage)>=90?' is-good':(num(day.coverage_percentage)>=60?' is-warning':' is-danger')))+'">'+
            esc(future?'Future':percent(day.coverage_percentage||0))+'</span></div>'+
            '<div class="hma-coverage-day-grid">'+
                '<div><span>Expected staff</span><strong>'+esc(day.staff_total||0)+'</strong></div>'+
                '<div><span>Recorded</span><strong>'+esc(day.total||0)+'</strong></div>'+
                '<div><span>Attended</span><strong>'+esc(day.attended||0)+'</strong></div>'+
                '<div><span>Absent</span><strong>'+esc(day.absent||0)+'</strong></div>'+
                '<div><span>Leave</span><strong>'+esc(day.leave||0)+'</strong></div>'+
                '<div><span>Half day</span><strong>'+esc(day.half_day||0)+'</strong></div>'+
            '</div>'+
            '<div class="hma-coverage-day-note">'+
            esc(future?'Future dates are not treated as missing attendance.':'Coverage compares recorded HRMS daily rows with employees expected on this date.')+
            '</div>';
    }

    function renderCoverageSummary(rows){
        var elapsed=rows.filter(function(d){return !d.is_future;});
        var high=0,partial=0,low=0,total=0;
        elapsed.forEach(function(d){
            var c=num(d.coverage_percentage);total+=c;
            if(c>=90)high++;else if(c>=60)partial++;else low++;
        });
        var average=elapsed.length?total/elapsed.length:0;
        var values={average:percent(average),high:String(high),partial:String(partial),low:String(low)};
        Object.keys(values).forEach(function(k){var el=root.querySelector('[data-coverage="'+k+'"]');if(el)el.textContent=values[k];});
    }

    function renderCalendar(data){
        var calendar=root.querySelector('[data-calendar]'),rows=Array.isArray(data.heatmap)?data.heatmap:[];
        if(!calendar)return;
        renderCoverageSummary(rows);
        if(!rows.length){
            calendar.innerHTML='<div class="hma-empty">No daily coverage data is available for this month.</div>';
            renderCoverageDay(null);
            return;
        }
        var first=new Date(rows[0].date+'T00:00:00'),offset=(first.getDay()+6)%7,html='';
        for(var i=0;i<offset;i++)html+='<span class="hma-day is-outside"></span>';
        rows.forEach(function(d){
            var coverage=num(d.coverage_percentage),future=!!d.is_future;
            var toneName=future?'future':(coverage>=90?'good':(coverage>=60?'warning':'danger'));
            var selected=state.selectedCoverageDate===String(d.date||'');
            html+='<button type="button" class="hma-day is-'+toneName+(selected?' is-selected':'')+'" data-coverage-date="'+esc(d.date||'')+'" title="'+esc(d.date)+'">'+
                '<div class="hma-day-head"><strong>'+esc(d.day)+'</strong><span>'+esc(d.weekday||'')+'</span></div>'+
                '<div><div class="hma-day-value">'+esc(future?'—':percent(coverage))+'</div><small>'+
                esc(future?'Future date':((d.total||0)+' / '+(d.staff_total||0)+' records · '+(d.attended||0)+' attended'))+
                '</small></div>'+
            '</button>';
        });
        calendar.innerHTML=html;

        calendar.querySelectorAll('[data-coverage-date]').forEach(function(btn){
            btn.addEventListener('click',function(){
                state.selectedCoverageDate=String(btn.getAttribute('data-coverage-date')||'');
                var selectedDay=rows.find(function(d){return String(d.date||'')===state.selectedCoverageDate;})||null;
                renderCalendar(state.data);
                renderCoverageDay(selectedDay);
            });
        });

        var selected=rows.find(function(d){return String(d.date||'')===state.selectedCoverageDate;});
        if(!selected){
            selected=rows.find(function(d){return !d.is_future;})||rows[0];
            state.selectedCoverageDate=selected?String(selected.date||''):'';
        }
        renderCoverageDay(selected||null);
    }

    function renderPayrollReadiness(data){
        var r=data&&data.payroll_readiness?data.payroll_readiness:{};
        var label=root.querySelector('[data-payroll-readiness]');
        var finalize=root.querySelector('[data-action="finalize"]');
        var reopen=root.querySelector('[data-action="reopen"]');
        if(label){
            label.className='hma-payroll-state'+(r.locked?' is-locked':(r.ready?' is-ready':' is-warning'));
            label.textContent=r.locked?'Locked for Payroll':(r.ready?'Ready for Payroll':((r.unresolved_items||0)+' unresolved · '+(r.missing_summaries||0)+' summaries missing'));
            label.title=r.message||'';
        }
        if(finalize){finalize.hidden=!!r.locked;finalize.disabled=!r.ready;}
        if(reopen){reopen.hidden=!r.locked;}
    }

    function render(data){
        state.data=data||{};
        renderKpis(state.data);
        renderPayrollReadiness(state.data);
        renderRows(state.data);
        renderCalendar(state.data);
        if(window.lucide)window.lucide.createIcons();
    }

    function load(showMessage){
        var requestId=++state.requestId;root.classList.add('is-loading');
        var params=filters();
        if(showMessage){params.force_sync='1';}
        return fetchJson(queryUrl(monthlyUrl,params)).then(function(j){
            if(requestId!==state.requestId)return;
            var data=payload(j);
            render(data);
            if(data&&data.sync_warning){
                toast(String(data.sync_warning),'warning');
            }else if(showMessage){
                toast('Monthly attendance refreshed.','success');
            }
        }).catch(function(err){
            if(requestId!==state.requestId)return;
            // Keep any previously rendered HRMS monthly data on screen.
            toast(err.message||'Unable to load monthly attendance.','error');
        })
          .then(function(){if(requestId===state.requestId)root.classList.remove('is-loading');});
    }

    function openTab(name){
        state.tab=name;
        root.querySelectorAll('[data-tab]').forEach(function(btn){btn.classList.toggle('is-active',btn.getAttribute('data-tab')===name);});
        root.querySelectorAll('[data-panel]').forEach(function(panel){var on=panel.getAttribute('data-panel')===name;panel.classList.toggle('is-active',on);panel.hidden=!on;});
    }

    function filterDependentOptions(){
        var branch=String((root.querySelector('[data-filter="branch_id"]')||{}).value||'');
        var department=String((root.querySelector('[data-filter="department_id"]')||{}).value||'');
        ['department_id','designation_id','shift_id'].forEach(function(name){
            var select=root.querySelector('[data-filter="'+name+'"]');if(!select)return;
            Array.prototype.forEach.call(select.options,function(opt,index){
                if(index===0){opt.hidden=false;return;}
                var b=String(opt.getAttribute('data-branch-id')||''),d=String(opt.getAttribute('data-department-id')||'');
                var hidden=(branch&&b&&branch!==b)||(name==='designation_id'&&department&&d&&department!==d);
                opt.hidden=hidden;
                if(hidden&&opt.selected)select.value='';
            });
        });
    }

    function closeDetail(){
        var drawer=root.querySelector('[data-detail-drawer]'),backdrop=root.querySelector('[data-detail-backdrop]');
        drawer.hidden=true;drawer.setAttribute('aria-hidden','true');backdrop.hidden=true;
    }

    function fillDetailField(name,value){
        var el=root.querySelector('[data-detail="'+name+'"]');if(el)el.textContent=value;
    }

    function renderEmployeeDayDetail(day){
        var box=root.querySelector('[data-detail-day-inspector]');if(!box)return;
        if(!day){box.innerHTML='<div class="hma-empty">Select a day to inspect its attendance record.</div>';return;}

        var statusName=String(day.status||'not_marked');
        var future=statusName==='future'||!!day.is_future;
        var unavailable=statusName==='not_applicable';
        var statusTone=(statusName==='present'||statusName==='late'||statusName==='week_off'||statusName==='holiday')?'good':
            ((statusName==='absent'||statusName==='missed_punch')?'danger':
            ((statusName==='not_marked')?'warning':''));

        var note='';
        if(future)note='This date is in the future. It is not treated as missing attendance.';
        else if(unavailable)note='This date falls outside the employee\'s employment period.';
        else if(statusName==='not_marked')note='No daily attendance record has been calculated for this employee on this date.';
        else if(day.notes)note=String(day.notes);

        box.innerHTML=
            '<div class="hma-day-inspector-head"><div><span>'+esc(day.weekday||'Day')+'</span><strong>'+esc(day.attendance_date||'')+'</strong></div>'+
            '<span class="hma-chip'+(statusTone?' is-'+statusTone:'')+'">'+esc(label(statusName))+'</span></div>'+
            '<div class="hma-day-inspector-grid">'+
                '<div><span>Shift</span><strong>'+esc(day.shift_name||'—')+'</strong></div>'+
                '<div><span>Scheduled</span><strong>'+esc((day.scheduled_start_time||'—')+' → '+(day.scheduled_end_time||'—'))+'</strong></div>'+
                '<div><span>Check in</span><strong>'+esc(timeOnly(day.check_in_at))+'</strong></div>'+
                '<div><span>Check out</span><strong>'+esc(timeOnly(day.check_out_at))+'</strong></div>'+
                '<div><span>Work time</span><strong>'+esc(minutes(day.work_minutes||0))+'</strong></div>'+
                '<div><span>Late</span><strong>'+esc(minutes(day.late_minutes||0))+'</strong></div>'+
                '<div><span>Early leave</span><strong>'+esc(minutes(day.early_leave_minutes||0))+'</strong></div>'+
                '<div><span>Detected OT</span><strong>'+esc(minutes(day.overtime_minutes||0))+'</strong></div>'+
                '<div><span>Approved Hourly OT</span><strong>'+esc(minutes(day.approved_overtime_minutes||0))+'</strong></div>'+
                '<div><span>Approved Full-Day OT</span><strong>'+esc(clean(day.approved_full_day_overtime||0))+'</strong></div>'+
            '</div>'+
            '<div class="hma-day-evidence">'+
                '<div class="hma-day-evidence-row"><span>Source</span><strong>'+esc(label(day.source||'—'))+'</strong></div>'+
                '<div class="hma-day-evidence-row"><span>Approval</span><strong>'+esc(label(day.approval_status||'—'))+'</strong></div>'+
                '<div class="hma-day-evidence-row"><span>Manual entry</span><strong>'+esc(num(day.is_manual)?'Yes':'No')+'</strong></div>'+
                '<div class="hma-day-evidence-row"><span>Correction applied</span><strong>'+esc(num(day.is_correction_applied)?'Yes':'No')+'</strong></div>'+
            '</div>'+
            (note?'<div class="hma-day-note">'+esc(note)+'</div>':'');
    }

    function selectDetailDay(index){
        var days=state.detailDays||[];
        if(!days.length)return;
        index=Math.max(0,Math.min(days.length-1,Number(index)||0));
        state.selectedDetailDay=index;
        root.querySelectorAll('[data-detail-day-index]').forEach(function(btn){
            btn.classList.toggle('is-selected',Number(btn.getAttribute('data-detail-day-index'))===index);
        });
        renderEmployeeDayDetail(days[index]||null);
    }

    function renderDetail(data){
        var e=data.employee||{},s=data.summary||{},days=Array.isArray(data.days)?data.days:[];
        state.detailDays=days;

        root.querySelector('[data-detail-name]').textContent=e.display_name||'Employee';
        root.querySelector('[data-detail-meta]').textContent=[e.employee_code,e.department_name,e.designation_name].filter(Boolean).join(' · ')||'—';
        var status=root.querySelector('[data-detail-status]');
        status.textContent=label(s.status||'not_calculated');
        status.className='hma-chip'+((s.status==='calculated'||s.status==='locked')?' is-good':' is-warning');

        ['working_days','present_days','paid_leave_days','unpaid_leave_days','lop_days','payable_days'].forEach(function(k){fillDetailField(k,clean(s[k]||0));});
        fillDetailField('total_work_minutes',minutes(s.total_work_minutes||0));
        fillDetailField('total_late_minutes',minutes(s.total_late_minutes||0));
        fillDetailField('total_overtime_minutes',minutes(s.total_overtime_minutes||0));
        fillDetailField('approved_overtime_minutes',minutes(s.approved_overtime_minutes||0));
        fillDetailField('full_day_overtime_days',clean(s.full_day_overtime_days||0));
        fillDetailField('attendance_percentage',percent(s.attendance_percentage||0));
        fillDetailField('calculated_by_name',s.calculated_by_name||'—');
        fillDetailField('calculated_at',dateTime(s.calculated_at));
        fillDetailField('locked_by_name',s.locked_by_name||'—');
        fillDetailField('locked_at',dateTime(s.locked_at));
        root.querySelector('[data-detail-days]').textContent=days.length+' calendar day'+(days.length===1?'':'s');

        var list=root.querySelector('[data-detail-day-list]');
        list.innerHTML=days.map(function(d,index){
            var statusName=String(d.status||'not_marked');
            var chipTone=(statusName==='present'||statusName==='late'||statusName==='week_off'||statusName==='holiday')?'good':
                ((statusName==='absent'||statusName==='missed_punch')?'danger':
                (statusName==='not_marked'?'warning':''));
            var timeSummary=(d.check_in_at||d.check_out_at)?(timeOnly(d.check_in_at)+' → '+timeOnly(d.check_out_at)):
                (statusName==='future'?'Future date':(statusName==='not_applicable'?'Outside employment':'No attendance record'));
            return '<button type="button" class="hma-day-row" data-detail-day-index="'+index+'">'+
                '<div class="hma-day-date"><strong>'+esc(String(d.attendance_date||'').slice(8,10))+'</strong><small>'+esc(d.weekday||'')+'</small></div>'+
                '<div class="hma-day-row-main"><div class="hma-day-row-main-top"><span class="hma-chip'+(chipTone?' is-'+chipTone:'')+'">'+esc(label(statusName))+'</span><strong>'+esc(minutes(d.work_minutes||0))+'</strong></div>'+
                '<small>'+esc(timeSummary)+'</small></div>'+
            '</button>';
        }).join('')||'<div class="hma-empty">No daily records are available for this month.</div>';

        list.querySelectorAll('[data-detail-day-index]').forEach(function(btn){
            btn.addEventListener('click',function(){selectDetailDay(Number(btn.getAttribute('data-detail-day-index')));});
        });

        var preferredIndex=days.findIndex(function(d){
            var st=String(d.status||'');
            return d.id&&st!=='future'&&st!=='not_applicable';
        });
        if(preferredIndex<0){
            preferredIndex=days.findIndex(function(d){return String(d.status||'')==='not_marked';});
        }
        if(preferredIndex<0)preferredIndex=0;
        selectDetailDay(preferredIndex);

        if(window.lucide)window.lucide.createIcons();
    }

    function openDetail(userId){
        var drawer=root.querySelector('[data-detail-drawer]'),backdrop=root.querySelector('[data-detail-backdrop]');
        drawer.hidden=false;drawer.setAttribute('aria-hidden','false');backdrop.hidden=false;
        root.querySelector('[data-detail-name]').textContent='Loading…';
        state.detailDays=[];state.selectedDetailDay=-1;
        root.querySelector('[data-detail-day-list]').innerHTML='<div class="hma-empty">Loading daily breakdown…</div>';
        root.querySelector('[data-detail-day-inspector]').innerHTML='<div class="hma-empty">Loading day details…</div>';
        var p=filters();p.user_id=userId;
        fetchJson(queryUrl(detailUrl,p)).then(function(j){renderDetail(payload(j));}).catch(function(err){toast(err.message||'Unable to load employee month details.','error');closeDetail();});
    }

    root.querySelectorAll('[data-tab]').forEach(function(btn){btn.addEventListener('click',function(){openTab(btn.getAttribute('data-tab'));});});
    root.querySelector('[data-action="refresh"]').addEventListener('click',function(){load(true);});
    root.querySelector('[data-action="export"]').addEventListener('click',function(){window.location.href=queryUrl(exportUrl,filters());});
    root.querySelector('[data-action="finalize"]').addEventListener('click',function(){
        var month=filters().month||'';if(!confirm('Finalize this attendance month for Payroll? Pending attendance changes will be blocked until the month is reopened.'))return;
        postJson(lockUrl,{month:month}).then(function(j){toast((j&&j.message)||'Attendance finalized.','success');return load(false);}).catch(function(e){toast(e.message||'Unable to finalize attendance.','error');});
    });
    root.querySelector('[data-action="reopen"]').addEventListener('click',function(){
        var month=filters().month||'';if(!confirm('Reopen this attendance month? Payroll must be recalculated after any changes.'))return;
        postJson(unlockUrl,{month:month}).then(function(j){toast((j&&j.message)||'Attendance reopened.','success');return load(false);}).catch(function(e){toast(e.message||'Unable to reopen attendance.','error');});
    });
    root.querySelector('[data-action="clear-filters"]').addEventListener('click',function(){
        root.querySelectorAll('[data-filter]').forEach(function(el){
            if(el.getAttribute('data-filter')==='month')return;
            el.value='';
        });
        filterDependentOptions();load(false);
    });
    root.querySelectorAll('[data-action="close-detail"]').forEach(function(btn){btn.addEventListener('click',closeDetail);});
    root.querySelector('[data-detail-backdrop]').addEventListener('click',closeDetail);

    root.querySelectorAll('[data-filter]').forEach(function(el){
        var key=el.getAttribute('data-filter');
        if(key==='search'){
            el.addEventListener('input',function(){clearTimeout(state.searchTimer);state.searchTimer=setTimeout(function(){load(false);},280);});
        }else{
            el.addEventListener('change',function(){filterDependentOptions();load(false);});
        }
    });

    document.addEventListener('keydown',function(ev){if(ev.key==='Escape')closeDetail();});

    filterDependentOptions();
    render(state.data);
    if(window.lucide)window.lucide.createIcons();
})();
</script>
