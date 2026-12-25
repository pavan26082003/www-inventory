<?php
/**
 * HRMS Manual Attendance — controlled exception-entry workspace.
 * PHP 7.4.33 compatible.
 */

if (!function_exists('hma_manual_esc')) {
    function hma_manual_esc($value): string
    {
        if (function_exists('esc')) {
            return esc($value);
        }
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('hma_manual_selected')) {
    function hma_manual_selected($expected, $actual): string
    {
        return (string) $expected === (string) $actual ? ' selected' : '';
    }
}

$manual = is_array($manual_attendance ?? null) ? $manual_attendance : array();
$filters = is_array($attendance_filters ?? null) ? $attendance_filters : array();
$endpoints = is_array($attendance_endpoints ?? null) ? $attendance_endpoints : array();
$context = is_array($attendance_context ?? null) ? $attendance_context : array();
$selected = is_array($manual['filters'] ?? null) ? $manual['filters'] : array();

$date = (string) ($manual['date'] ?? $selected['date'] ?? $context['today'] ?? date('Y-m-d'));
$canManage = !empty($can_manage_manual_attendance);
$canManageCorrections = !empty($can_manage_attendance_corrections);
$initialJson = json_encode($manual, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

$statusOptions = array(
    'present' => 'Present',
    'late' => 'Late',
    'absent' => 'Absent',
    'half_day' => 'Half Day',
    'on_leave' => 'On Leave',
    'week_off' => 'Week Off',
    'holiday' => 'Holiday',
    'work_from_home' => 'Work From Home',
    'missed_punch' => 'Missed Punch',
);

$reasonOptions = array(
    'Device offline',
    'Missed punch verified',
    'Approved field work',
    'Approved work from home',
    'HR administrative entry',
    'Attendance system unavailable',
    'Other',
);
?>
<section
    class="erp-page ma-page att-v3"
    data-att-manual-page
    data-can-correct="<?= $canManageCorrections ? '1' : '0' ?>"
    data-correction-url="<?= hma_manual_esc($endpoints['correction_store'] ?? '') ?>"
    data-manual-url="<?= hma_manual_esc($endpoints['manual_data'] ?? '') ?>"
    data-save-url="<?= hma_manual_esc($endpoints['manual_save'] ?? '') ?>"
    data-bulk-url="<?= hma_manual_esc($endpoints['manual_bulk_save'] ?? '') ?>"
    data-import-url="<?= hma_manual_esc($endpoints['manual_import'] ?? '') ?>"
    data-can-manage="<?= $canManage ? '1' : '0' ?>"
    data-initial='<?= hma_manual_esc($initialJson ?: '{}') ?>'
>

    <?php $attActiveSlug = 'manual-attendance'; include __DIR__ . '/_att_v3_chrome.php'; ?>

    <header class="att-v3-hero ma-header">
        <div class="att-v3-hero-copy ma-title-wrap">
            <span class="att-v3-hero-icon ma-title-icon"><i data-lucide="clipboard-pen-line"></i></span>
            <div>
                <span class="att-v3-kicker">HRMS / Attendance</span>
                <h1>Manual Attendance</h1>
                <p>Create and correct attendance when needed. Changes are audited and reflected in monthly totals.</p>
            </div>
        </div>
        <div class="att-v3-hero-actions ma-header-actions">
            <button type="button" class="att-v3-btn ma-btn ma-help-btn" data-action="help" aria-expanded="false"><i data-lucide="info"></i><span>How it works</span></button>
            <button type="button" class="att-v3-btn ma-btn" data-action="open-import"><i data-lucide="upload"></i><span>Import CSV</span></button>
            <button type="button" class="att-v3-btn primary ma-btn ma-btn-primary" data-action="refresh"><i data-lucide="refresh-cw"></i><span>Refresh</span></button>
        </div>
    </header>

    <div class="ma-help-inline" data-help hidden><i data-lucide="info"></i><span>Choose a date, edit status and punch times, provide a reason, then Save. Bulk Apply updates selected employees. Every HR override is audited. Existing payroll-locked months require an authorized reopen. Leave and OT approvals continue in Workbench.</span></div>

    <?php if (!$canManage): ?>
        <div class="ma-readonly-note">
            <i data-lucide="lock-keyhole"></i>
            <span>You can review Manual Attendance, but you do not have permission to create or import attendance records.</span>
        </div>
    <?php endif; ?>

    <section class="att-v3-summary ma-kpis" aria-label="Manual attendance metrics">
        <article class="att-v3-metric ma-kpi">
            <span class="att-v3-metric-icon purple ma-kpi-icon blue"><i data-lucide="users"></i></span>
            <div class="att-v3-metric-copy"><span>Employees on date</span><strong data-kpi="employees">—</strong><small>On this date</small></div>
            <span class="att-v3-bars purple" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span>
        </article>
        <article class="att-v3-metric ma-kpi">
            <span class="att-v3-metric-icon amber ma-kpi-icon warning"><i data-lucide="circle-dashed"></i></span>
            <div class="att-v3-metric-copy"><span>Unmarked</span><strong data-kpi="not_marked">—</strong><small>No record yet</small></div>
            <span class="att-v3-bars amber" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span>
        </article>
        <article class="att-v3-metric ma-kpi">
            <span class="att-v3-metric-icon green ma-kpi-icon success"><i data-lucide="shield-check"></i></span>
            <div class="att-v3-metric-copy"><span>Records available</span><strong data-kpi="existing">—</strong><small>Existing records</small></div>
            <span class="att-v3-bars green" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span>
        </article>
        <article class="att-v3-metric ma-kpi">
            <span class="att-v3-metric-icon blue ma-kpi-icon blue"><i data-lucide="pen-line"></i></span>
            <div class="att-v3-metric-copy"><span>Manual updates</span><strong data-kpi="manual">—</strong><small>Created manually</small></div>
            <span class="att-v3-bars blue" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span>
        </article>
    </section>

    <nav class="att-v3-tabs ma-tabs" aria-label="Manual attendance views">
        <button type="button" class="ma-tab is-active" data-tab="entry"><i data-lucide="list-checks"></i><span>Manual Entry</span></button>
        <button type="button" class="ma-tab" data-tab="history"><i data-lucide="history"></i><span>Import &amp; History</span></button>
    </nav>

    <section class="ma-workspace">
        <div class="ma-panel is-active" data-panel="entry">
            <div class="ma-panel-head">
                <div>
                    <h2>Employee Attendance</h2>
                    <p data-summary-caption>Loading employees…</p>
                </div>
                <div class="ma-selection-actions">
                    <span class="att-v3-pill ok" data-table-count>—</span>
                    <span class="ma-selected-label"><strong data-selected-count>0</strong> selected</span>
                    <button type="button" class="att-v3-btn ma-btn" data-action="bulk-apply" disabled><i data-lucide="layers-3"></i><span>Bulk Apply</span></button>
                    <button type="button" class="att-v3-btn primary ma-btn ma-btn-primary" data-action="save-selected" disabled><i data-lucide="save"></i><span>Save Selected</span></button>
                </div>
            </div>
            <div class="ma-direct-note"><i data-lucide="info"></i><span>HR can correct existing daily records directly. Every save is audited; paid payroll months remain locked. Leave and OT approvals still belong to Workbench.</span></div>
            <div data-ma-toolbar-slot>
                <div class="ma-toolbar" data-ma-toolbar>
                    <div class="ma-date-control"><i data-lucide="calendar-days"></i><input type="date" value="<?= hma_manual_esc($date) ?>" data-filter="date" aria-label="Manual attendance date"></div>
                    <div class="ma-search">
                        <i data-lucide="search"></i>
                        <input type="search" data-filter="search" value="<?= hma_manual_esc($selected['search'] ?? '') ?>" placeholder="Employee name, code, email or mobile" aria-label="Search">
                    </div>
                    <select data-filter="branch_id" aria-label="Branch">
                    <option value="">All branches</option>
                    <?php foreach (($filters['branches'] ?? array()) as $item): ?>
                        <option value="<?= hma_manual_esc(\App\Services\HRMS\Authorization\FactorBranchId::normalize($item['id'] ?? '')) ?>"<?= hma_manual_selected($selected['branch_id'] ?? '', $item['id'] ?? '') ?>><?= hma_manual_esc($item['branch_name'] ?? 'Branch') ?></option>
                    <?php endforeach; ?>
                    </select>
                    <select data-filter="department_id" aria-label="Department">
                    <option value="">All departments</option>
                    <?php foreach (($filters['departments'] ?? array()) as $item): ?>
                        <option value="<?= (int) ($item['id'] ?? 0) ?>" data-branch-id="<?= \App\Services\HRMS\FactorOrganizationKey::id($item['branch_id'] ?? '') ?>"<?= hma_manual_selected($selected['department_id'] ?? '', $item['id'] ?? '') ?>><?= hma_manual_esc($item['department_name'] ?? 'Department') ?></option>
                    <?php endforeach; ?>
                    </select>
                    <select data-filter="designation_id" aria-label="Designation">
                    <option value="">All designations</option>
                    <?php foreach (($filters['designations'] ?? array()) as $item): ?>
                        <option value="<?= (int) ($item['id'] ?? 0) ?>" data-branch-id="<?= \App\Services\HRMS\FactorOrganizationKey::id($item['branch_id'] ?? '') ?>" data-department-id="<?= (int) ($item['department_id'] ?? 0) ?>"<?= hma_manual_selected($selected['designation_id'] ?? '', $item['id'] ?? '') ?>><?= hma_manual_esc($item['designation_name'] ?? 'Designation') ?></option>
                    <?php endforeach; ?>
                    </select>
                    <select data-filter="shift_id" aria-label="Shift">
                    <option value="">All shifts</option>
                    <?php foreach (($filters['shifts'] ?? array()) as $item): ?>
                        <option value="<?= (int) ($item['id'] ?? 0) ?>" data-branch-id="<?= \App\Services\HRMS\FactorOrganizationKey::id($item['branch_id'] ?? '') ?>"<?= hma_manual_selected($selected['shift_id'] ?? '', $item['id'] ?? '') ?>><?= hma_manual_esc($item['shift_name'] ?? 'Shift') ?></option>
                    <?php endforeach; ?>
                    </select>
                    <select data-filter="status" aria-label="Current record">
                    <option value="">All employees</option>
                    <option value="not_marked"<?= hma_manual_selected($selected['status'] ?? '', 'not_marked') ?>>Not marked</option>
                    <option value="existing"<?= hma_manual_selected($selected['status'] ?? '', 'existing') ?>>Has attendance record</option>
                    <?php foreach ($statusOptions as $key => $label): ?>
                        <option value="<?= hma_manual_esc($key) ?>"<?= hma_manual_selected($selected['status'] ?? '', $key) ?>><?= hma_manual_esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
                    <button type="button" class="att-v3-btn ma-btn" data-action="clear-filters"><i data-lucide="x"></i><span>Clear</span></button>
                </div>
            </div>

            <div class="ma-table-wrap">
                <table class="ma-table">
                    <thead>
                        <tr>
                            <th class="ma-check-col"><input type="checkbox" data-select-all aria-label="Select employees for HR attendance update"></th>
                            <th>Employee / Current Record</th>
                            <th>Attendance correction <span class="ma-th-hint">Status · Punches · Shift · Reason</span></th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody data-table-body>
                        <tr><td colspan="4"><?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading employees']); ?></td></tr>
                    </tbody>
                </table>
            </div>

            <footer class="ma-table-foot">
                <span>HR changes are audited. Finalized payroll months remain locked until reopened.</span>
            </footer>
        </div>

        <div class="ma-panel" data-panel="history" hidden>
            <div class="ma-panel-head">
                <div>
                    <h2>Import &amp; History</h2>
                    <p>Bring in a CSV or review manual entries for the selected date.</p>
                </div>
            </div>
            <div data-ma-toolbar-slot></div>
            <div class="ma-history-layout">
                <section class="ma-import-card">
                    <div class="ma-section-head">
                        <div>
                            <strong>CSV Import</strong>
                            <span>Use HRMS user_id or employee_code. Per-row attendance_date is supported.</span>
                        </div>
                        <i data-lucide="file-up"></i>
                    </div>

                    <form data-import-form enctype="multipart/form-data">
                        <label class="ma-file-picker">
                            <input type="file" name="attendance_file" accept=".csv,text/csv" data-import-file<?= $canManage ? '' : ' disabled' ?>>
                            <span>
                                <i data-lucide="file-spreadsheet"></i>
                                <strong data-import-file-name>Choose CSV file</strong>
                                <small>CSV only · all rows use the same manual-entry safety validation</small>
                            </span>
                        </label>
                        <input type="hidden" name="attendance_date" value="<?= hma_manual_esc($date) ?>" data-import-date>

                        <div class="ma-import-actions">
                            <a class="ma-btn" href="<?= hma_manual_esc($endpoints['sample_template'] ?? '#') ?>"><i data-lucide="download"></i><span>Sample CSV</span></a>
                            <button type="submit" class="ma-btn ma-btn-primary"<?= $canManage ? '' : ' disabled' ?>><i data-lucide="upload"></i><span>Import Attendance</span></button>
                        </div>
                    </form>

                    <div class="ma-info-note">
                        <i data-lucide="shield-check"></i>
                        <span>Imports cannot overwrite an existing daily attendance record, and every row requires a meaningful reason.</span>
                    </div>
                </section>

                <section class="ma-history-card">
                    <div class="ma-section-head">
                        <div>
                            <strong>Recent Manual Entries</strong>
                            <span>Latest activity for the selected date and organization filters.</span>
                        </div>
                        <span class="ma-chip"><strong data-recent-count>0</strong>&nbsp;rows</span>
                    </div>
                    <div class="ma-history-list" data-history-list>
                        <div class="ma-empty">No recent manual entries.</div>
                    </div>
                </section>
            </div>
        </div>
    </section>

    <div class="ma-backdrop" data-bulk-backdrop hidden></div>
    <section class="ma-modal" data-bulk-modal hidden aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="maBulkTitle">
        <header class="ma-modal-head">
            <div>
                <span class="ma-modal-kicker">Manual Attendance</span>
                <strong id="maBulkTitle">Bulk Apply to Selected Employees</strong>
                <small><span data-bulk-count>0</span> eligible employees selected</small>
            </div>
            <button type="button" class="ma-icon-btn" data-action="close-bulk" aria-label="Close bulk attendance"><i data-lucide="x"></i></button>
        </header>

        <div class="ma-modal-body">
            <div class="ma-modal-grid">
                <label class="ma-field">
                    <span>Status</span>
                    <select data-bulk-field="status">
                        <?php foreach ($statusOptions as $key => $label): ?>
                            <option value="<?= hma_manual_esc($key) ?>"><?= hma_manual_esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="ma-field">
                    <span>Reason</span>
                    <select data-bulk-field="reason_preset">
                        <?php foreach ($reasonOptions as $reason): ?>
                            <option value="<?= hma_manual_esc($reason) ?>"><?= hma_manual_esc($reason) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="ma-field">
                    <span>Check In</span>
                    <input type="time" class="ma-native-time" step="60" data-bulk-field="check_in_time">
                </label>

                <label class="ma-field">
                    <span>Check Out</span>
                    <input type="time" class="ma-native-time" step="60" data-bulk-field="check_out_time">
                </label>

                <label class="ma-field ma-field-wide" data-bulk-custom-wrap hidden>
                    <span>Custom reason</span>
                    <input type="text" data-bulk-field="reason_custom" placeholder="Explain why this manual attendance is required">
                </label>
            </div>

            <div class="ma-info-note">
                <i data-lucide="clock-3"></i>
                <span>Time fields use the browser-native time picker styled for HRMS, while still allowing direct HH:MM typing. For overnight shifts, an earlier checkout time is treated as the next day.</span>
            </div>
        </div>

        <footer class="ma-modal-foot">
            <button type="button" class="ma-btn" data-action="close-bulk">Cancel</button>
            <button type="button" class="ma-btn ma-btn-primary" data-action="apply-bulk"><i data-lucide="save"></i><span>Apply &amp; Save Selected</span></button>
        </footer>
    </section>

        <div class="ma-toast" data-toast hidden role="status" aria-live="polite"></div>

    <div class="ma-correction-panel" data-ma-correction-panel hidden>
        <button type="button" class="ma-correction-overlay" data-ma-correction-close aria-label="Close correction"></button>
        <form class="ma-correction-dialog" data-ma-correction-form role="dialog" aria-modal="true" aria-label="Attendance correction request">
            <h3>Request Attendance Correction</h3>
            <p data-ma-correction-employee></p>
            <p>This submits an audited request for review. The existing system record remains unchanged until approval.</p>
            <label class="ma-correction-field">Correct status<select name="after_status" required><option value="present">Present</option><option value="late">Late</option><option value="half_day">Half Day</option><option value="work_from_home">Work From Home</option><option value="absent">Absent</option></select></label>
            <div class="ma-correction-times"><label class="ma-correction-field">Check in<input type="time" name="after_check_in_at"></label><label class="ma-correction-field">Check out<input type="time" name="after_check_out_at"></label></div>
            <label class="ma-correction-field">Reason<textarea name="reason" minlength="5" maxlength="1000" required placeholder="Explain the evidence for this correction"></textarea></label>
            <p data-ma-emergency-help hidden>Emergency recovery directly replaces an unverified system absence. Only use it after checking the external source. The action is audited and cannot modify a payroll-locked month.</p>
            <label data-ma-emergency-ack-wrap hidden><input type="checkbox" data-ma-emergency-ack> I verified the external source outage and employee attendance.</label>
            <div class="ma-correction-actions"><button type="button" class="ma-action-btn" data-ma-correction-close>Cancel</button><button type="button" class="ma-action-btn is-primary" data-ma-emergency-submit hidden>Apply Emergency Entry</button><button type="submit" class="ma-action-btn is-primary" data-ma-correction-submit>Submit for review</button></div>
        </form>
    </div>
</section>

<style>
.ma-page{--ma-accent:var(--ems-blue);--ma-accent-soft:var(--ems-blue-soft);width:100%;max-width:1440px;min-width:0;margin:0 auto;display:grid;gap:1rem;color:var(--ems-text);overflow-x:hidden}
.ma-page *,.ma-page *::before,.ma-page *::after{box-sizing:border-box}
.ma-page [hidden]{display:none!important}
.ma-page button,.ma-page input,.ma-page select{font:inherit}
.ma-page.is-loading .ma-workspace,.ma-page.is-loading .ma-kpi{opacity:.68}
.ma-title-wrap{display:flex;align-items:center;gap:.875rem;min-width:0}
.ma-title-icon{width:2.5rem;height:2.5rem;flex:0 0 2.5rem;display:grid;place-items:center;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);color:var(--ma-accent)}
.ma-title-icon svg{width:1.05rem;height:1.05rem}
.ma-header-actions{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
.ma-btn,.ma-icon-btn,.ma-date-control{min-height:2.5rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text-deep)}
.ma-btn{padding:0 .875rem;display:inline-flex;align-items:center;justify-content:center;gap:.45rem;font-size:.8125rem;font-weight:600;text-decoration:none;cursor:pointer}
.ma-btn svg,.ma-icon-btn svg,.ma-date-control svg{width:1rem;height:1rem}
.ma-btn:hover,.ma-icon-btn:hover,.ma-date-control:hover{background:var(--ems-control-hover-bg)}
.ma-btn:disabled{opacity:.5;cursor:not-allowed}
.ma-btn-primary{border-color:var(--ems-primary);background:var(--ems-primary);color:var(--ems-on-primary)}
.ma-btn-primary:hover{border-color:var(--ems-primary);background:var(--ems-primary);color:var(--ems-on-primary)}
.ma-icon-btn{width:2.5rem;display:grid;place-items:center;cursor:pointer}
.ma-date-control{display:flex;align-items:center;gap:.45rem;padding:0 .7rem}
.ma-date-control input{border:0;outline:0;background:transparent;color:var(--ems-text);font-size:.8125rem}
.ma-readonly-note,.ma-info-note{min-height:2.8rem;padding:.65rem .75rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:flex;align-items:flex-start;gap:.45rem;color:var(--ems-muted);font-size:.72rem;line-height:1.4}
.ma-readonly-note svg,.ma-info-note svg{width:.95rem;height:.95rem;flex:0 0 .95rem;margin-top:.05rem;color:var(--ma-accent)}

.ma-kpis{grid-template-columns:repeat(4,minmax(0,1fr));gap:.65rem}
.ma-kpi{min-height:5.45rem;position:relative;padding:.8rem .85rem}
.ma-kpi>div{min-width:0;display:grid;gap:.1rem;padding-right:2.45rem}
.ma-kpi .erp-kpi-label{font-size:.65rem;font-weight:600;letter-spacing:.02em;text-transform:uppercase}
.ma-kpi .erp-kpi-value{font-size:1.28rem;font-weight:600;letter-spacing:-.02em;line-height:1.1}
.ma-kpi .erp-kpi-note{margin-top:.12rem;font-size:.67rem;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ma-kpi-icon{position:absolute;top:.82rem;right:.82rem;width:2rem;height:2rem;display:grid;place-items:center;border-radius:8px}
.ma-kpi-icon svg{width:.92rem;height:.92rem}
.ma-kpi-icon.blue{background:var(--ems-blue-soft);color:var(--ems-blue)}
.ma-kpi-icon.success{background:var(--ems-green-soft);color:var(--ems-green)}
.ma-kpi-icon.warning{background:var(--ems-orange-soft);color:var(--ems-orange)}

.ma-filter-panel{padding:.75rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface)}
.ma-filter-grid{display:grid;grid-template-columns:minmax(15rem,1.7fr) repeat(5,minmax(8rem,1fr)) auto;gap:.6rem;align-items:end}
.ma-field{display:grid;gap:.3rem;min-width:0}
.ma-field>span{font-size:.6875rem;color:var(--ems-muted);font-weight:500}
.ma-field select,.ma-field>input,.ma-search,.ma-time-control{height:2.5rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg)}
.ma-field select,.ma-field>input{width:100%;padding:0 .7rem;color:var(--ems-text);outline:0;font-size:.8125rem}
.ma-search,.ma-time-control{display:flex;align-items:center;gap:.45rem;padding:0 .7rem;color:var(--ems-muted)}
.ma-search svg,.ma-time-control svg{width:.95rem;height:.95rem;flex:0 0 auto}
.ma-search input,.ma-time-control input{width:100%;border:0;outline:0;background:transparent;color:var(--ems-text);font-size:.8125rem}
.ma-clear-btn{align-self:end}

.ma-workspace{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:hidden}
.ma-tabs{min-height:3.2rem;padding:.38rem;display:flex;align-items:center;gap:.3rem;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface)}
.ma-tab{min-height:2.35rem;padding:0 .8rem;border:1px solid transparent;border-radius:6px;background:transparent;color:var(--ems-muted);display:inline-flex;align-items:center;gap:.42rem;font-size:.75rem;font-weight:500;cursor:pointer}
.ma-tab svg{width:.92rem;height:.92rem}
.ma-tab:hover{background:var(--ems-control-hover-bg);color:var(--ems-text-deep)}
.ma-tab.is-active{border-color:var(--ems-primary);background:var(--ems-primary);color:var(--ems-on-primary)}
.ma-panel[hidden]{display:none!important}
.ma-panel-head{min-height:3.2rem;padding:.6rem .8rem;border-bottom:1px solid var(--ems-border-light);display:flex;align-items:center;justify-content:space-between;gap:.8rem}
.ma-panel-head strong,.ma-section-head strong{display:block;color:var(--ems-text-deep);font-size:.8125rem;font-weight:600}
.ma-panel-head span,.ma-section-head span{display:block;margin-top:.08rem;color:var(--ems-muted);font-size:.68rem}
.ma-selection-actions{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap}
.ma-selected-label{min-height:2.25rem;padding:0 .55rem;border:1px solid var(--ems-border-light);border-radius:5px;background:var(--ems-surface-soft);display:inline-flex;align-items:center;gap:.25rem;color:var(--ems-muted);font-size:.68rem}
.ma-selected-label strong{font-size:.72rem;color:var(--ems-text-deep)}

.ma-table-wrap{max-height:25rem;overflow-y:auto;overflow-x:hidden;scrollbar-width:thin}
.ma-table{width:100%;min-width:0;border-collapse:collapse;table-layout:fixed}
.ma-table th{position:sticky;top:0;z-index:2;padding:.62rem .6rem;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface-soft);color:var(--ems-muted);font-size:.63rem;font-weight:600;text-transform:uppercase;letter-spacing:.02em;text-align:left;white-space:nowrap}
.ma-table td{padding:.6rem;border-bottom:1px solid var(--ems-border-light);font-size:.71rem;vertical-align:middle}
.ma-table tbody tr:hover{background:var(--ems-control-hover-bg)}
.ma-table tbody tr:last-child td{border-bottom:0}
.ma-check-col{width:2rem;text-align:center}
.ma-table input[type="checkbox"]{width:1rem;height:1rem}
.ma-person{display:flex;align-items:center;gap:.55rem;min-width:11rem}
.ma-avatar{width:2rem;height:2rem;flex:0 0 2rem;display:grid;place-items:center;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);color:var(--ems-text-deep);font-size:.65rem;font-weight:600}
.ma-person strong{display:block;color:var(--ems-text-deep);font-size:.75rem;font-weight:600}
.ma-person small{display:block;margin-top:.05rem;color:var(--ems-muted);font-size:.64rem}
.ma-existing{min-width:8.5rem;display:grid;gap:.15rem}
.ma-existing-main{display:flex;align-items:center;gap:.3rem}
.ma-existing small{font-size:.62rem;color:var(--ems-muted)}
.ma-chip{min-height:1.45rem;padding:0 .4rem;border:1px solid var(--ems-border-light);border-radius:5px;background:var(--ems-surface-soft);display:inline-flex;align-items:center;color:var(--ems-muted);font-size:.63rem;font-weight:600;text-transform:capitalize;white-space:nowrap}
.ma-chip.is-good{background:var(--ems-green-soft);color:var(--ems-green)}
.ma-chip.is-warning{background:var(--ems-orange-soft);color:var(--ems-orange)}
.ma-chip.is-danger{background:var(--ems-red-soft);color:var(--ems-red)}
.ma-chip.is-blue{background:var(--ems-blue-soft);color:var(--ems-blue)}
.ma-row-select,.ma-reason-select,.ma-reason-custom{width:100%;height:2.25rem;padding:0 .55rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);outline:0;font-size:.72rem}
.ma-punches{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.35rem;min-width:0}
.ma-time-cell{display:grid;gap:.15rem}
.ma-time-cell>span:not(.ma-sr-only){font-size:.59rem;color:var(--ems-muted)}
.ma-time-control.is-row{height:2.25rem;padding:0 .45rem}
.ma-time-control.is-row input{font-size:.72rem}
.ma-next-day{min-height:1rem;color:var(--ems-blue);font-size:.58rem}
.ma-shift{min-width:8rem}
.ma-shift strong{display:block;font-size:.7rem;font-weight:600;color:var(--ems-text-deep)}
.ma-shift small{display:block;margin-top:.06rem;font-size:.61rem;color:var(--ems-muted)}
.ma-reason-stack{display:grid;gap:.3rem;min-width:11rem}
.ma-action-btn{min-height:2.1rem;padding:0 .55rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text-deep);display:inline-flex;align-items:center;gap:.3rem;font-size:.66rem;font-weight:600;text-decoration:none;cursor:pointer;white-space:nowrap}
.ma-action-btn svg{width:.8rem;height:.8rem}
.ma-action-btn:hover{background:var(--ems-control-hover-bg)}
.ma-action-btn.is-primary{border-color:var(--ma-accent);background:var(--ma-accent-soft);color:var(--ma-accent)}
.ma-row-locked{background:var(--ems-surface-soft)}
.ma-row-locked:hover{background:var(--ems-surface-soft)}
.ma-table-foot{min-height:2.6rem;padding:.55rem .8rem;border-top:1px solid var(--ems-border-light);display:flex;align-items:center;justify-content:space-between;gap:.7rem;color:var(--ems-muted);font-size:.67rem}
.ma-empty{padding:1.7rem!important;text-align:center!important;color:var(--ems-muted)!important}

.ma-history-layout{display:grid;grid-template-columns:minmax(18rem,.72fr) minmax(0,1.28fr);gap:.75rem;padding:.75rem}
.ma-import-card,.ma-history-card{border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);overflow:hidden}
.ma-section-head{min-height:3rem;padding:.65rem .75rem;border-bottom:1px solid var(--ems-border-light);display:flex;align-items:center;justify-content:space-between;gap:.7rem}
.ma-section-head>svg{width:1rem;height:1rem;color:var(--ma-accent)}
.ma-import-card form{padding:.75rem;display:grid;gap:.65rem}
.ma-file-picker{min-height:7rem;padding:.75rem;border:1px dashed var(--ems-border-strong);border-radius:8px;background:var(--ems-surface-soft);display:grid;place-items:center;text-align:center;cursor:pointer}
.ma-file-picker input{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}
.ma-file-picker span{display:grid;justify-items:center;gap:.18rem}
.ma-file-picker svg{width:1.2rem;height:1.2rem;color:var(--ma-accent)}
.ma-file-picker strong{font-size:.75rem;font-weight:600;color:var(--ems-text-deep)}
.ma-file-picker small{font-size:.64rem;color:var(--ems-muted)}
.ma-import-actions{display:flex;align-items:center;justify-content:flex-end;gap:.45rem;flex-wrap:wrap}
.ma-import-card>.ma-info-note{margin:0 .75rem .75rem}
.ma-history-list{max-height:23rem;overflow:auto;scrollbar-width:thin}
.ma-history-row{min-height:3.4rem;padding:.55rem .65rem;border-bottom:1px solid var(--ems-border-light);display:grid;grid-template-columns:minmax(0,1.1fr) .7fr .7fr minmax(0,1fr);gap:.55rem;align-items:center}
.ma-history-row:last-child{border-bottom:0}
.ma-history-row strong{display:block;color:var(--ems-text-deep);font-size:.7rem;font-weight:600}
.ma-history-row small{display:block;margin-top:.06rem;color:var(--ems-muted);font-size:.61rem}
.ma-history-reason{font-size:.65rem;color:var(--ems-text);line-height:1.35}

.ma-backdrop{position:fixed;inset:0;z-index:1180;background:var(--ems-backdrop)}
.ma-modal{position:fixed;left:50%;top:50%;z-index:1190;width:min(38rem,calc(100vw - 2rem));max-height:calc(100vh - 2rem);transform:translate(-50%,-50%);border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:grid;grid-template-rows:auto minmax(0,1fr) auto}
.ma-modal-head{min-height:4rem;padding:.75rem .85rem;border-bottom:1px solid var(--ems-border-light);display:flex;align-items:center;justify-content:space-between;gap:.75rem}
.ma-modal-kicker{display:block;margin-bottom:.08rem;color:var(--ma-accent);font-size:.62rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.ma-modal-head strong{display:block;color:var(--ems-text-deep);font-size:.9rem;font-weight:600}
.ma-modal-head small{display:block;margin-top:.08rem;color:var(--ems-muted);font-size:.67rem}
.ma-modal-body{padding:.8rem;overflow:auto;display:grid;gap:.7rem}
.ma-modal-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem}
.ma-field-wide{grid-column:1/-1}
.ma-modal-foot{min-height:3.8rem;padding:.65rem .85rem;border-top:1px solid var(--ems-border-light);display:flex;align-items:center;justify-content:flex-end;gap:.45rem}
.ma-toast{position:fixed;right:1.25rem;bottom:1.25rem;z-index:1220;max-width:25rem;padding:.7rem .85rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);color:var(--ems-text-deep);font-size:.76rem;box-shadow:var(--ems-shadow-card)}
.ma-toast.is-error{border-color:var(--ems-red)}
.ma-toast.is-warning{border-color:var(--ems-orange)}
.ma-toast.is-success{border-color:var(--ems-green)}

@media(max-width:1180px){
    .ma-filter-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
    .ma-search-field{grid-column:1/-1}
    .ma-history-layout{grid-template-columns:1fr}
}
@media(max-width:820px){
    .ma-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
    .ma-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .ma-search-field{grid-column:1/-1}
    .ma-header-actions,.ma-header-actions .ma-btn,.ma-header-actions .ma-date-control{width:100%}
    .ma-panel-head{align-items:flex-start;flex-direction:column}
    .ma-selection-actions{width:100%}
}
@media(max-width:620px){
    .ma-kpis,.ma-filter-grid{grid-template-columns:1fr}
    .ma-table-foot{align-items:flex-start;flex-direction:column}
    .ma-tabs{overflow:visible;flex-wrap:wrap}
    .ma-tab{white-space:nowrap}
    .ma-modal-grid{grid-template-columns:1fr}
    .ma-field-wide{grid-column:auto}
}

/* Manual Attendance V2 — overflow-safe layout + native time picker */
.ma-page,
.ma-page > *,
.ma-workspace,
.ma-panel,
.ma-table-wrap,
.ma-history-layout,
.ma-import-card,
.ma-history-card{
    min-width:0
}
.ma-filter-grid{
    grid-template-columns:minmax(12rem,1.45fr) repeat(5,minmax(0,1fr)) auto;
}
.ma-field,
.ma-field select,
.ma-search,
.ma-search input{
    min-width:0
}

.ma-table-wrap{
    max-height:27rem;
    overflow:auto;
    scrollbar-width:thin;
}
.ma-table{
    width:100%;
    min-width:980px;
    table-layout:fixed;
}
.ma-table th,
.ma-table td{
    min-width:0;
}
.ma-table th:nth-child(1),
.ma-table td:nth-child(1){width:3%}
.ma-table th:nth-child(2),
.ma-table td:nth-child(2){width:19%}
.ma-table th:nth-child(3),
.ma-table td:nth-child(3){width:15%}
.ma-table th:nth-child(4),
.ma-table td:nth-child(4){width:8%}
.ma-table th:nth-child(5),
.ma-table td:nth-child(5){width:17%}
.ma-table th:nth-child(6),
.ma-table td:nth-child(6){width:10%}
.ma-table th:nth-child(7),
.ma-table td:nth-child(7){width:15%}
.ma-table th:nth-child(8),
.ma-table td:nth-child(8){width:13%}

.ma-person,
.ma-existing,
.ma-punches,
.ma-shift,
.ma-reason-stack{
    min-width:0
}
.ma-person>div,
.ma-existing,
.ma-shift,
.ma-reason-stack{
    overflow:hidden
}
.ma-person strong,
.ma-person small,
.ma-existing small,
.ma-shift strong,
.ma-shift small{
    max-width:100%;
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap
}
.ma-row-select,
.ma-reason-select,
.ma-reason-custom{
    min-width:0;
    max-width:100%
}
.ma-punches{
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:.35rem
}
.ma-time-cell{
    min-width:0
}
.ma-native-time{
    width:100%;
    min-width:0;
    height:2.5rem;
    padding:0 .55rem;
    border:1px solid var(--ems-border-control);
    border-radius:6px;
    background:var(--ems-control-bg);
    color:var(--ems-text);
    outline:0;
    font-size:.8125rem;
    font-weight:500
}
.ma-native-time.is-row{
    height:2.25rem;
    padding:0 .4rem;
    font-size:.72rem
}
.ma-native-time:hover{
    background:var(--ems-control-hover-bg)
}
.ma-native-time:focus{
    border-color:var(--ems-primary);
    box-shadow:var(--ems-shadow-focus)
}
.ma-native-time:disabled{
    opacity:.5;
    cursor:not-allowed
}
.ma-native-time::-webkit-calendar-picker-indicator{
    cursor:pointer;
    opacity:.72
}
.ma-next-day{
    display:block;
    margin-top:.12rem
}
.ma-action-btn{
    max-width:100%;
    justify-content:center
}
.ma-row-actions{
    min-width:0
}
.ma-row-actions .ma-action-btn{
    width:100%
}
.ma-info-note{
    min-width:0
}
.ma-info-note span{
    min-width:0;
    overflow-wrap:anywhere
}

.ma-tabs{
    flex-wrap:wrap;
    overflow:visible
}
.ma-tab{
    white-space:nowrap
}

.ma-history-layout{
    grid-template-columns:minmax(16rem,.72fr) minmax(0,1.28fr);
    align-items:stretch
}
.ma-import-card,
.ma-history-card{
    min-height:18rem
}
.ma-history-card{
    display:grid;
    grid-template-rows:auto minmax(0,1fr)
}
.ma-history-list{
    max-height:none;
    min-height:0;
    overflow-y:auto;
    overflow-x:hidden
}
.ma-file-picker{
    width:100%;
    min-width:0
}

@media(max-width:1180px){
    .ma-filter-grid{
        grid-template-columns:repeat(3,minmax(0,1fr))
    }
    .ma-search-field{
        grid-column:1/-1
    }
    .ma-history-layout{
        grid-template-columns:1fr
    }
}

@media(max-width:900px){
    .ma-table-wrap{
        max-height:none;
        overflow:visible
    }
    .ma-table,
    .ma-table tbody{
        display:block;
        width:100%
    }
    .ma-table thead{
        display:none
    }
    .ma-table tbody tr{
        display:grid;
        grid-template-columns:2rem minmax(0,1fr);
        gap:.4rem .6rem;
        padding:.65rem;
        border-bottom:1px solid var(--ems-border-light)
    }
    .ma-table tbody tr td{
        width:auto!important;
        padding:.12rem 0;
        border:0;
        min-width:0
    }
    .ma-table tbody tr td:first-child{
        grid-column:1;
        grid-row:1
    }
    .ma-table tbody tr td:not(:first-child){
        grid-column:2
    }
    .ma-table tbody tr td[colspan]{
        grid-column:2!important
    }
    .ma-person,
    .ma-existing,
    .ma-shift,
    .ma-reason-stack{
        width:100%
    }
    .ma-row-actions .ma-action-btn{
        width:auto
    }
    .ma-punches{
        grid-template-columns:repeat(2,minmax(0,1fr))
    }
}

@media(max-width:620px){
    .ma-kpis,
    .ma-filter-grid{
        grid-template-columns:1fr
    }
    .ma-selection-actions{
        display:grid;
        grid-template-columns:1fr
    }
    .ma-selection-actions>*{
        width:100%
    }
    .ma-tabs{
        overflow:visible
    }
    .ma-tab{
        flex:1 1 auto;
        justify-content:center
    }
    .ma-punches{
        grid-template-columns:1fr
    }
    .ma-history-layout{
        padding:.55rem
    }
    .ma-modal-grid{
        grid-template-columns:1fr
    }
    .ma-field-wide{
        grid-column:auto
    }
}


/* Manual Attendance V3 — row alignment and select text visibility */
.ma-sr-only{
    position:absolute!important;
    width:1px!important;
    height:1px!important;
    padding:0!important;
    margin:-1px!important;
    overflow:hidden!important;
    clip:rect(0,0,0,0)!important;
    white-space:nowrap!important;
    border:0!important
}

.ma-table th:nth-child(1),
.ma-table td:nth-child(1){width:3%}
.ma-table th:nth-child(2),
.ma-table td:nth-child(2){width:19%}
.ma-table th:nth-child(3),
.ma-table td:nth-child(3){width:15%}
.ma-table th:nth-child(4),
.ma-table td:nth-child(4){width:10%}
.ma-table th:nth-child(5),
.ma-table td:nth-child(5){width:20%}
.ma-table th:nth-child(6),
.ma-table td:nth-child(6){width:10%}
.ma-table th:nth-child(7),
.ma-table td:nth-child(7){width:18%}
.ma-table th:nth-child(8),
.ma-table td:nth-child(8){width:6%}

.ma-table tbody tr{
    min-height:4.4rem
}
.ma-table td{
    vertical-align:middle
}

.ma-row-select,
.ma-reason-select{
    height:2.25rem;
    min-width:0;
    padding-left:.55rem;
    padding-right:1.7rem;
    text-overflow:ellipsis;
    white-space:nowrap;
    overflow:hidden
}
.ma-row-select{
    font-size:.7rem
}
.ma-reason-select{
    font-size:.7rem
}

.ma-punches{
    align-items:center
}
.ma-time-cell{
    position:relative;
    display:block;
    min-width:0
}
.ma-native-time.is-row{
    display:block;
    width:100%;
    min-width:0;
    height:2.25rem;
    margin:0
}
.ma-next-day{
    position:absolute;
    left:.15rem;
    top:calc(100% + .08rem);
    min-height:0;
    margin:0;
    font-size:.56rem;
    white-space:nowrap
}

.ma-existing,
.ma-shift,
.ma-reason-stack,
.ma-row-actions{
    align-self:center
}
.ma-shift{
    display:grid;
    align-content:center;
    min-height:2.25rem
}
.ma-reason-stack{
    align-content:center
}
.ma-row-actions{
    justify-content:center
}
.ma-row-actions .ma-action-btn,
.ma-table td:last-child>.ma-action-btn{
    min-width:0;
    width:100%;
    padding-left:.35rem;
    padding-right:.35rem
}
.ma-table td:last-child .ma-action-btn span{
    overflow:hidden;
    text-overflow:ellipsis
}

@media(max-width:1080px){
    .ma-table th:nth-child(2),
    .ma-table td:nth-child(2){width:17%}
    .ma-table th:nth-child(3),
    .ma-table td:nth-child(3){width:13%}
    .ma-table th:nth-child(4),
    .ma-table td:nth-child(4){width:10%}
    .ma-table th:nth-child(5),
    .ma-table td:nth-child(5){width:21%}
    .ma-table th:nth-child(6),
    .ma-table td:nth-child(6){width:11%}
    .ma-table th:nth-child(7),
    .ma-table td:nth-child(7){width:19%}
    .ma-table th:nth-child(8),
    .ma-table td:nth-child(8){width:6%}
}


.ma-correction-panel{position:fixed;inset:0;z-index:2500;display:grid;place-items:center;padding:1rem}
.ma-correction-panel[hidden]{display:none!important}
.ma-correction-overlay{position:absolute;inset:0;border:0;background:var(--ems-overlay, var(--ems-surface-soft));opacity:.94;cursor:default}
.ma-correction-dialog{position:relative;width:min(520px,100%);max-height:calc(100dvh - 2rem);overflow:auto;display:grid;gap:.8rem;padding:1.1rem;background:var(--ems-surface);border:1px solid var(--ems-border-card);border-radius:8px;box-shadow:var(--ems-shadow-lg);color:var(--ems-text)}
.ma-correction-dialog h3{font-size:1rem;font-weight:600;margin:0;color:var(--ems-text-deep)}
.ma-correction-dialog p{font-size:.75rem;margin:0;color:var(--ems-muted);line-height:1.5}
.ma-correction-field{display:grid;gap:.3rem;font-size:.75rem;color:var(--ems-muted)}
.ma-correction-field input,.ma-correction-field select,.ma-correction-field textarea{width:100%;min-height:2.45rem;padding:.55rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);font:inherit}
.ma-correction-field textarea{min-height:4.5rem;resize:vertical}
.ma-correction-times{display:grid;grid-template-columns:1fr 1fr;gap:.65rem}
.ma-correction-actions{display:flex;gap:.5rem;justify-content:flex-end;flex-wrap:wrap}
.ma-correction-dialog [data-ma-emergency-help]{padding:.65rem .75rem;border:1px solid var(--ems-border-card);border-radius:6px;background:var(--ems-orange-soft);color:var(--ems-text);line-height:1.45}
.ma-correction-dialog [data-ma-emergency-ack-wrap]:not([hidden]){display:flex;align-items:start;gap:.5rem;font-size:.74rem;color:var(--ems-text)}
.ma-correction-launch{min-width:8.75rem;justify-content:center}
@media(max-width:520px){.ma-correction-times{grid-template-columns:1fr}}

/* Attendance 2026 approved visual system - Manual Attendance */
.ma-page .ma-help-inline{display:flex;align-items:flex-start;gap:.5rem;padding:.7rem .95rem;border-radius:8px;border:1px solid var(--ems-border-control);background:var(--ems-blue-soft);color:var(--ems-text);font-size:.75rem}
.ma-page .ma-help-inline[hidden]{display:none!important}.ma-page .ma-help-inline svg{width:17px;height:17px;color:var(--ems-blue);flex:none}
.ma-page .ma-date-control{display:flex;align-items:center;gap:.4rem;border:1px solid var(--ems-border-control);border-radius:6px;padding:0 .5rem;min-height:39px;color:var(--ems-muted);background:var(--ems-control-bg)}
.ma-page .ma-date-control input{border:0!important;min-width:0;width:100%;background:transparent;color:var(--ems-text)}
.ma-page .ma-date-control svg{width:17px;height:17px}

.ma-page{font-family:'Outfit',var(--ems-font,system-ui);gap:.85rem;max-width:none!important}
.ma-page .ma-header{background:var(--ems-surface);border:1px solid var(--ems-border-card);border-radius:8px;padding:1rem 1.2rem}
.ma-page .ma-title-icon{background:var(--ems-purple-soft);color:var(--ems-purple);border-radius:8px}
.ma-page .ma-kpis{grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem}
.ma-page .ma-kpi{min-width:0;border-radius:8px;padding:.85rem 1rem;border:1px solid var(--ems-border-card);box-shadow:var(--ems-shadow-xs,none)}
.ma-page .ma-kpi:nth-child(1){background:linear-gradient(110deg,var(--ems-surface),var(--ems-purple-soft))}
.ma-page .ma-kpi:nth-child(2){background:linear-gradient(110deg,var(--ems-surface),var(--ems-orange-soft))}
.ma-page .ma-kpi:nth-child(3){background:linear-gradient(110deg,var(--ems-surface),var(--ems-blue-soft))}
.ma-page .ma-kpi:nth-child(4){background:linear-gradient(110deg,var(--ems-surface),var(--ems-green-soft))}
.ma-page .ma-filter-panel,.ma-page .ma-workspace{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface)}
.ma-page .ma-filter-panel{padding:.8rem 1rem}
.ma-page .ma-filter-grid{display:grid;grid-template-columns:minmax(145px,1fr) minmax(180px,1.45fr) repeat(5,minmax(100px,1fr)) auto;gap:.6rem;align-items:end}
.ma-page .ma-table{table-layout:auto}
.ma-page .ma-table :is(th,td){width:auto}
@media(max-width:1260px){.ma-page .ma-filter-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:780px){.ma-page .ma-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}

.ma-page .ma-tabs{padding:.45rem .65rem;border-bottom:1px solid var(--ems-border-light)}
.ma-page .ma-tab{border-radius:6px;font-weight:500}
.ma-page .ma-panel-head{padding:.8rem 1rem}
.ma-page .ma-direct-note{display:flex;align-items:center;gap:.55rem;background:var(--ems-blue-soft);color:var(--ems-text);padding:.55rem .95rem;font-size:.75rem;border-bottom:1px solid var(--ems-border-light)}
.ma-page .ma-direct-note svg{color:var(--ems-blue);width:16px;height:16px;flex:none}
.ma-page .ma-table-wrap{overflow:auto;max-height:min(61vh,610px);min-height:330px;scrollbar-width:thin}
.ma-page .ma-table{min-width:1160px;width:100%;border-collapse:collapse}
.ma-page .ma-table thead th{position:sticky;top:0;z-index:2;background:var(--ems-surface-soft);white-space:nowrap;padding:.65rem .65rem}
.ma-page .ma-table td{padding:.48rem .6rem;vertical-align:middle}
.ma-page .ma-person{min-width:142px}.ma-page .ma-person strong{font-weight:600}
.ma-page .ma-avatar{background:var(--ems-purple-soft);color:var(--ems-purple);border-radius:8px}
.ma-page .ma-row-select,.ma-page .ma-reason-select,.ma-page .ma-reason-custom,.ma-page .ma-native-time.is-row{min-height:36px;width:100%;max-width:none;border-radius:6px;background:var(--ems-control-bg);border:1px solid var(--ems-border-control);color:var(--ems-text);padding:.4rem .45rem;font:inherit;font-size:.74rem}
.ma-page .ma-time-cell{display:block;min-width:105px}
.ma-page .ma-shift{min-width:122px;display:grid;gap:3px}.ma-page .ma-shift small{font-size:.65rem;color:var(--ems-muted)}
.ma-page .ma-reason-stack{min-width:135px}.ma-page .ma-reason-custom:not([hidden]){margin-top:.3rem}
.ma-page .ma-row-actions{display:flex;gap:5px;align-items:center}.ma-page .ma-row-actions button{flex:none}
.ma-page .ma-reset-btn{width:34px;height:33px;padding:6px;display:grid;place-items:center}
.ma-page .ma-action-btn.is-primary,.ma-page .ma-btn-primary{background:var(--ems-primary-gradient);border-color:var(--ems-primary);color:var(--ems-on-primary)}
.ma-page .ma-table tbody tr:hover{background:var(--ems-surface-soft)}
.ma-page .ma-table td:nth-child(1),.ma-page .ma-table th:nth-child(1){width:32px}
.ma-page .ma-table td:nth-child(8){max-width:185px}
.ma-page .ma-row-locked{background:transparent}
.ma-page .ma-chip{border-radius:5px}
.ma-page .ma-field select,.ma-page .ma-field input{border-radius:6px}
.ma-page :is(input,select,button):focus-visible{outline:2px solid var(--ems-primary);outline-offset:2px}
@media(max-width:1000px){.ma-page .ma-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.ma-page .ma-table-wrap{max-height:56vh}}
@media(max-width:590px){.ma-page .ma-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.ma-page .ma-header{padding:.8rem}.ma-page .ma-filter-grid{grid-template-columns:1fr 1fr}.ma-page .ma-table-wrap{min-height:300px}}

/* V4: compact, no-horizontal-scroll Manual Attendance register. */
.ma-page{min-width:0;max-width:100%;overflow-x:clip}
.ma-page .ma-panel,.ma-page .ma-table-wrap{min-width:0;width:100%}
.ma-page .ma-table-wrap{overflow-x:hidden;overflow-y:auto;min-height:340px;max-height:min(62vh,650px);overscroll-behavior:contain}
.ma-page .ma-table{width:100%;min-width:0;table-layout:fixed;border-collapse:collapse}
.ma-page .ma-table th:nth-child(n),.ma-page .ma-table td:nth-child(n){max-width:none;width:auto}
.ma-page .ma-table th:nth-child(1),.ma-page .ma-table td:nth-child(1){width:3.2%;text-align:center;padding-left:.25rem;padding-right:.25rem}
.ma-page .ma-table th:nth-child(2),.ma-page .ma-table td:nth-child(2){width:21%}
.ma-page .ma-table th:nth-child(3),.ma-page .ma-table td:nth-child(3){width:66%}
.ma-page .ma-table th:nth-child(4),.ma-page .ma-table td:nth-child(4){width:9.8%}
.ma-page .ma-table th{font-size:.68rem;line-height:1.35;white-space:normal;padding:.65rem .55rem}
.ma-page .ma-th-hint{font-weight:400;text-transform:none;letter-spacing:normal;color:var(--ems-muted);margin-left:.6rem}
.ma-page .ma-table td{padding:.6rem .5rem;vertical-align:middle;overflow:visible}
.ma-page .ma-person{min-width:0;align-items:flex-start;gap:.5rem}.ma-page .ma-person>div{min-width:0}
.ma-page .ma-person strong,.ma-page .ma-person small{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%}
.ma-page .ma-current-inline{margin-top:.3rem}
.ma-page .ma-current-inline .ma-existing{min-width:0;gap:.1rem}
.ma-page .ma-current-inline .ma-existing-main{display:flex;gap:.2rem;flex-wrap:wrap}
.ma-page .ma-current-inline .ma-existing small{font-size:.64rem}
.ma-page .ma-edit-grid{display:grid;grid-template-columns:minmax(100px,1.02fr) minmax(88px,.91fr) minmax(88px,.91fr) minmax(100px,1fr) minmax(130px,1.5fr);gap:.38rem;align-items:start;min-width:0}
.ma-page .ma-edit-field{display:grid;gap:.28rem;min-width:0}
.ma-page .ma-edit-field>span{font-size:.63rem;color:var(--ems-muted);font-weight:500}
.ma-page .ma-edit-field .ma-row-select,.ma-page .ma-edit-field .ma-reason-select,.ma-page .ma-edit-field .ma-reason-custom,.ma-page .ma-edit-field .ma-native-time{min-width:0;width:100%;height:36px;min-height:36px;max-width:100%;padding:.3rem .32rem;border:1px solid var(--ems-border-control);border-radius:6px;font-size:.71rem;box-sizing:border-box;background:var(--ems-control-bg);color:var(--ems-text)}
.ma-page .ma-edit-field .ma-row-select,.ma-page .ma-edit-field .ma-reason-select{padding-right:1.1rem}
.ma-page .ma-edit-field .ma-next-day{position:static;display:block;font-size:.61rem;white-space:normal}
.ma-page .ma-edit-reason .ma-reason-stack{width:100%;min-width:0}
.ma-page .ma-row-actions{display:flex;justify-content:flex-end;align-items:center;flex-wrap:nowrap;gap:.2rem;min-width:0}
.ma-page .ma-row-actions .ma-action-btn{width:auto;min-width:0;padding:.4rem .42rem;border-radius:6px;white-space:nowrap;font-size:.69rem;flex:0 0 auto}
.ma-page .ma-row-actions .ma-reset-btn{width:30px;height:34px;padding:.36rem}
.ma-page .ma-row-actions .ma-action-btn svg{width:14px;height:14px}
.ma-page .ma-filter-grid{grid-template-columns:minmax(150px,1fr) minmax(185px,1.2fr) repeat(5,minmax(100px,1fr)) auto;gap:.5rem}
.ma-page .ma-filter-grid>*,.ma-page .ma-filter-grid .ma-field{min-width:0}
.ma-page .ma-field select{min-width:0;max-width:100%;text-overflow:ellipsis}
.ma-page .ma-panel-head{gap:.5rem;flex-wrap:wrap}
.ma-page .ma-direct-note{padding:.45rem .85rem;font-size:.72rem}
.ma-page .ma-table-foot{flex-wrap:wrap;gap:.5rem}
@media(max-width:1350px){
.ma-page .ma-edit-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:.35rem}
.ma-page .ma-edit-field:nth-child(4){grid-column:span 1}
.ma-page .ma-edit-reason{grid-column:span 2}
.ma-page .ma-table th:nth-child(2),.ma-page .ma-table td:nth-child(2){width:22%}
.ma-page .ma-table th:nth-child(3),.ma-page .ma-table td:nth-child(3){width:65%}
.ma-page .ma-filter-grid{grid-template-columns:repeat(4,minmax(0,1fr))}
}
@media(max-width:900px){
.ma-page .ma-table-wrap{max-height:min(65vh,720px);overflow-x:hidden;overflow-y:auto}
.ma-page .ma-table{display:block;width:100%;min-width:0}
.ma-page .ma-table tbody{display:block;width:100%}
.ma-page .ma-table thead{display:none}
.ma-page .ma-table tbody tr{display:grid;grid-template-columns:28px minmax(0,1fr) auto;gap:.45rem;padding:.65rem;border-bottom:1px solid var(--ems-border-light);min-height:0}
.ma-page .ma-table tbody tr td:nth-child(n){width:auto;max-width:none;padding:0;border:0}
.ma-page .ma-table tbody tr td:nth-child(1){grid-column:1;grid-row:1}
.ma-page .ma-table tbody tr td:nth-child(2){grid-column:2/4;grid-row:1}
.ma-page .ma-table tbody tr td:nth-child(3){grid-column:1/4;grid-row:2}
.ma-page .ma-table tbody tr td:nth-child(4){grid-column:1/4;grid-row:3}
.ma-page .ma-row-actions{justify-content:flex-end}
.ma-page .ma-edit-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
.ma-page .ma-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:540px){
.ma-page .ma-edit-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.ma-page .ma-edit-reason{grid-column:1/-1}
.ma-page .ma-edit-field:nth-child(4){grid-column:span 1}
.ma-page .ma-selected-label{display:none}
.ma-page .ma-panel-head{align-items:flex-start}
}

.ma-page.att-v3{gap:14px!important;overflow:visible!important}
.ma-page.att-v3 .att-v3-summary{grid-template-columns:repeat(4,minmax(0,1fr))!important}
.ma-page.att-v3 .att-v3-metric,
.ma-page.att-v3 .ma-kpi{
    height:83px!important;min-height:83px!important;padding:14px 16px!important;
    background:var(--ems-surface)!important;box-shadow:none!important;
    grid-template-columns:46px minmax(0,1fr) 34px!important;gap:12px!important;
}
.ma-page.att-v3 .att-v3-bars{display:flex!important}
.ma-page.att-v3 .att-v3-metric-copy small{white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important}
.ma-page.att-v3 .ma-tabs{
    min-height:49px!important;padding:5px 7px!important;border:1px solid var(--ems-border)!important;
    border-radius:8px!important;background:var(--ems-surface)!important;gap:5px!important;
}
.ma-page.att-v3 .ma-tab{height:38px!important;min-height:38px!important;border:0!important;border-radius:7px!important;font-size:12px!important;font-weight:650!important}
.ma-page.att-v3 .ma-tab.is-active{background:#23276b!important;border-color:#23276b!important;color:#fff!important}
.ma-page.att-v3 .ma-workspace{display:block!important;border:0!important;background:transparent!important;overflow:visible!important;box-shadow:none!important;border-radius:0!important}
.ma-page.att-v3 .ma-panel:not([hidden]){background:var(--ems-surface);border:1px solid var(--ems-border);border-radius:8px;overflow:hidden}
.ma-page.att-v3 .ma-panel-head{min-height:76px!important;padding:15px 18px!important;border-bottom:1px solid var(--ems-border)!important;align-items:center!important}
.ma-page.att-v3 .ma-panel-head h2{margin:0!important;font-size:20px!important;line-height:1.2!important;font-weight:650!important;color:var(--ems-text-deep)!important}
.ma-page.att-v3 .ma-panel-head p{margin:5px 0 0!important;color:var(--ems-muted)!important;font-size:11.5px!important}
.ma-page.att-v3 .ma-panel-head .ma-selection-actions{display:flex!important;align-items:center;gap:8px;flex-wrap:wrap}
.ma-page.att-v3 .ma-panel-head .ma-selection-actions span{display:inline-flex!important;margin:0!important}
.ma-page.att-v3 .ma-selected-label{min-height:28px!important;border-radius:7px!important;font-size:11px!important}
.ma-page.att-v3 .ma-toolbar{display:grid;grid-template-columns:minmax(148px,.7fr) minmax(180px,1.2fr) repeat(5,minmax(108px,.7fr)) auto;gap:8px;align-items:center;padding:10px 16px;border-bottom:1px solid var(--ems-border)}
.ma-page.att-v3 .ma-toolbar select,
.ma-page.att-v3 .ma-toolbar .ma-date-control,
.ma-page.att-v3 .ma-toolbar .ma-search{height:39px!important;min-height:39px!important;width:100%;border:1px solid var(--ems-border)!important;border-radius:8px!important;background:var(--ems-surface)!important;color:var(--ems-text);font-size:11.5px}
.ma-page.att-v3 .ma-toolbar select{padding:0 11px}
.ma-page.att-v3 .ma-toolbar .att-v3-btn{min-width:max-content}
.ma-page.att-v3 .ma-table th{font-size:10px!important;font-weight:700!important;letter-spacing:.03em!important;text-transform:uppercase!important;color:var(--ems-muted)!important;background:var(--ems-surface-soft)!important}
.ma-page.att-v3 .ma-table td{font-size:11.5px!important;border-bottom:1px solid var(--ems-border)!important}
.ma-page.att-v3 .ma-table tbody tr:hover{background:var(--ems-primary-soft)!important}
.ma-page.att-v3 .ma-direct-note{background:var(--ems-surface-soft)!important;border-bottom:1px solid var(--ems-border)!important;color:var(--ems-text)!important}
.ma-page.att-v3 .ma-section-head strong{font-size:16px!important;font-weight:650!important}
@media(max-width:1250px){
    .ma-page.att-v3 .ma-toolbar{grid-template-columns:minmax(160px,1fr) repeat(3,minmax(120px,1fr))!important}
}
@media(max-width:900px){
    .ma-page.att-v3 .att-v3-summary{grid-template-columns:repeat(2,minmax(0,1fr))!important}
}
@media(max-width:720px){
    .ma-page.att-v3 .att-v3-summary,.ma-page.att-v3 .ma-toolbar{grid-template-columns:1fr!important}
}
.ma-page.att-v3 .att-v3-hero{min-height:106px!important;height:auto!important;overflow:visible!important;padding:20px 22px!important;align-items:center!important}
.ma-page.att-v3 .ma-selection-actions{align-items:center!important;flex-wrap:nowrap!important}
.ma-page.att-v3 .ma-selection-actions .att-v3-pill,
.ma-page.att-v3 .ma-selection-actions .ma-selected-label,
.ma-page.att-v3 .ma-selection-actions .att-v3-btn{
    height:39px!important;min-height:39px!important;max-height:39px!important;
    padding:0 13px!important;border-radius:8px!important;line-height:1!important;
    display:inline-flex!important;align-items:center!important;justify-content:center!important;gap:7px!important;
}
.ma-page.att-v3 .ma-selection-actions .att-v3-btn svg{width:15px!important;height:15px!important;flex:none;display:block}
.ma-page.att-v3 .ma-selection-actions .ma-selected-label strong{display:inline!important;margin:0!important;font-size:12px!important}
.ma-page.att-v3 .ma-selection-actions .att-v3-btn.primary,
.ma-page.att-v3 .ma-btn-primary{background:var(--ems-primary)!important;border-color:var(--ems-primary)!important;color:#fff!important}
.ma-page.att-v3 .ma-toolbar{align-items:center!important}
.ma-page.att-v3 .ma-toolbar .ma-date-control,
.ma-page.att-v3 .ma-toolbar .ma-search,
.ma-page.att-v3 .ma-toolbar select,
.ma-page.att-v3 .ma-toolbar .att-v3-btn{height:39px!important;min-height:39px!important;max-height:39px!important}
.ma-page.att-v3 .ma-toolbar .ma-date-control,
.ma-page.att-v3 .ma-toolbar .ma-search{display:flex!important;align-items:center!important;gap:8px!important;padding:0 11px!important}
.ma-page.att-v3 .ma-toolbar input{height:100%!important;min-height:0!important;min-width:0!important;border:0!important;padding:0!important;background:transparent!important}
.ma-page.att-v3 .ma-toolbar svg{width:15px!important;height:15px!important;flex:none}
.ma-page.att-v3 .ma-history-layout{grid-template-columns:minmax(0,1fr) minmax(0,1fr)!important;gap:12px!important;padding:16px!important;align-items:stretch!important}
.ma-page.att-v3 .ma-import-card,
.ma-page.att-v3 .ma-history-card{border:1px solid var(--ems-border)!important;border-radius:8px!important;min-height:100%;display:flex;flex-direction:column}
.ma-page.att-v3 .ma-section-head{min-height:64px!important;padding:14px 16px!important;align-items:center!important}
.ma-page.att-v3 .ma-section-head>div{min-width:0}
.ma-page.att-v3 .ma-section-head>svg{flex:none!important;width:16px!important;height:16px!important;margin-left:12px!important}
.ma-page.att-v3 .ma-section-head .ma-chip{display:inline-flex!important;align-items:center!important;margin:0!important;flex:none}
.ma-page.att-v3 .ma-import-actions{align-items:center!important}
.ma-page.att-v3 .ma-import-actions .ma-btn{height:39px!important;min-height:39px!important;border-radius:8px!important;display:inline-flex!important;align-items:center!important}
@media(max-width:900px){
    .ma-page.att-v3 .ma-history-layout{grid-template-columns:1fr!important}
    .ma-page.att-v3 .ma-selection-actions{flex-wrap:wrap!important}
}
</style>


<script>
(function(){
    'use strict';

    var root=document.querySelector('[data-att-manual-page]');
    if(!root)return;

    var state={
        data:{},
        tab:'entry',
        searchTimer:null,
        requestId:0,
        selected:{},
        canManage:root.getAttribute('data-can-manage')==='1'
    };

    try{state.data=JSON.parse(root.getAttribute('data-initial')||'{}')||{};}catch(e){state.data={};}

    var manualUrl=root.getAttribute('data-manual-url')||'';
    var correctionUrl=root.getAttribute('data-correction-url')||'';
    var canCorrect=root.getAttribute('data-can-correct')==='1'&&!!correctionUrl;
    var saveUrl=root.getAttribute('data-save-url')||'';
    var bulkUrl=root.getAttribute('data-bulk-url')||'';
    var importUrl=root.getAttribute('data-import-url')||'';

    var statusLabels={
        present:'Present',
        late:'Late',
        absent:'Absent',
        half_day:'Half Day',
        on_leave:'On Leave',
        week_off:'Week Off',
        holiday:'Holiday',
        work_from_home:'Work From Home',
        missed_punch:'Missed Punch'
    };

    var reasonOptions=[
        'Device offline',
        'Missed punch verified',
        'Approved field work',
        'Approved work from home',
        'HR administrative entry',
        'Attendance system unavailable',
        'Other'
    ];

    function esc(v){
        return String(v==null?'':v).replace(/[&<>"']/g,function(c){
            return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);
        });
    }
    function num(v){var n=Number(v||0);return Number.isFinite(n)?n:0;}
    function label(v){
        var s=String(v||'').replace(/_/g,' ');
        return s?s.replace(/\b\w/g,function(m){return m.toUpperCase();}):'—';
    }
    function initials(name){
        return String(name||'NA').split(/\s+/).filter(Boolean).slice(0,2).map(function(part){
            return part.charAt(0).toUpperCase();
        }).join('')||'NA';
    }
    function timeFromDateTime(v){
        var match=String(v||'').match(/(?:\s|T)(\d{2}:\d{2})/);
        return match?match[1]:'';
    }
    function dateLabel(v){
        if(!v)return'—';
        var d=new Date(String(v)+'T00:00:00');
        return Number.isNaN(d.getTime())?String(v):d.toLocaleDateString([], {year:'numeric',month:'short',day:'numeric'});
    }
    function strictTime(v){
        v=String(v||'').trim();
        if(v==='')return'';
        return /^(?:[01]\d|2[0-3]):[0-5]\d$/.test(v)?v:null;
    }
    function noPunchStatus(status){
        return ['absent','on_leave','week_off','holiday'].indexOf(String(status||''))>=0;
    }
    function fullPunchStatus(status){
        return ['present','late','half_day','work_from_home'].indexOf(String(status||''))>=0;
    }
    function queryUrl(base,params){
        var url=new URL(base,window.location.origin);
        Object.keys(params||{}).forEach(function(key){
            if(params[key]!==''&&params[key]!=null)url.searchParams.set(key,params[key]);
        });
        return url.toString();
    }
    function fetchJson(url,options){
        return fetch(url,Object.assign({
            credentials:'same-origin',
            headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
        },options||{})).then(function(response){
            return response.json().catch(function(){return{};}).then(function(json){
                if(!response.ok||json.success===false)throw new Error(json.message||'Request failed.');
                return json;
            });
        });
    }
    function postJson(url,data){
        return fetchJson(url,{
            method:'POST',
            headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','Content-Type':'application/json'},
            body:JSON.stringify(data||{})
        });
    }
    function payload(json){return json&&json.data?json.data:json||{};}
    function toast(message,tone){
        var el=root.querySelector('[data-toast]');
        if(!el)return;
        el.textContent=message||'';
        el.className='ma-toast'+(tone?' is-'+tone:'');
        el.hidden=false;
        clearTimeout(toast._timer);
        toast._timer=setTimeout(function(){el.hidden=true;},3400);
    }
    function filters(){
        var out={limit:500,offset:0};
        root.querySelectorAll('[data-filter]').forEach(function(el){
            var key=el.getAttribute('data-filter');
            var value=String(el.value||'').trim();
            if(value!=='')out[key]=value;
        });
        return out;
    }
    function openTab(name){
        state.tab=name;
        root.querySelectorAll('[data-tab]').forEach(function(btn){
            btn.classList.toggle('is-active',btn.getAttribute('data-tab')===name);
        });
        root.querySelectorAll('[data-panel]').forEach(function(panel){
            var active=panel.getAttribute('data-panel')===name;
            panel.hidden=!active;
            if(active){
                var toolbar=root.querySelector('[data-ma-toolbar]');
                var slot=panel.querySelector('[data-ma-toolbar-slot]');
                if(toolbar&&slot&&toolbar.parentNode!==slot)slot.appendChild(toolbar);
            }
        });
    }
    function renderKpis(data){
        var metrics=data.metrics||{};
        var values={
            employees:String(metrics.employee_count||0),
            not_marked:String(metrics.not_marked_count||0),
            existing:String(metrics.existing_record_count||0),
            manual:String(metrics.manual_record_count||0)
        };
        Object.keys(values).forEach(function(key){
            var el=root.querySelector('[data-kpi="'+key+'"]');
            if(el)el.textContent=values[key];
        });
    }
    function statusOptionsHtml(selected){
        return Object.keys(statusLabels).map(function(key){
            return '<option value="'+esc(key)+'"'+(key===selected?' selected':'')+'>'+esc(statusLabels[key])+'</option>';
        }).join('');
    }
    function reasonOptionsHtml(){
        return reasonOptions.map(function(value){
            return '<option value="'+esc(value)+'">'+esc(value)+'</option>';
        }).join('');
    }
    function sourceTone(source,isManual){
        if(num(isManual))return'blue';
        source=String(source||'').toLowerCase();
        return ['device','attendance_api','api','self_service'].indexOf(source)>=0?'good':'';
    }
    function rowReason(row){
        var preset=row.querySelector('[data-row-reason-preset]');
        var custom=row.querySelector('[data-row-reason-custom]');
        var value=preset?String(preset.value||''):'';
        if(value==='Other')value=custom?String(custom.value||'').trim():'';
        return value.trim();
    }
    function updateNextDay(row){
        var note=row.querySelector('[data-next-day]');
        var checkIn=row.querySelector('[data-row-field="check_in_time"]');
        var checkOut=row.querySelector('[data-row-field="check_out_time"]');
        if(!note||!checkIn||!checkOut)return;
        var inValue=strictTime(checkIn.value);
        var outValue=strictTime(checkOut.value);
        note.textContent=(row.getAttribute('data-shift-overnight')==='1'&&inValue&&outValue&&outValue<=inValue)
            ? 'Checkout +1 day'
            : '';
    }
    function updateRowControls(row){
        var statusEl=row.querySelector('[data-row-field="status"]');
        if(!statusEl)return;
        var disabled=noPunchStatus(statusEl.value);
        var checkIn=row.querySelector('[data-row-field="check_in_time"]');
        var checkOut=row.querySelector('[data-row-field="check_out_time"]');
        if(checkIn)checkIn.disabled=disabled;
        if(checkOut)checkOut.disabled=disabled;
        if(disabled){
            if(checkIn)checkIn.value='';
            if(checkOut)checkOut.value='';
        }
        updateNextDay(row);
    }
    function renderRows(data){
        var rows=Array.isArray(data.employees)?data.employees:[];
        var body=root.querySelector('[data-table-body]');
        var total=num(data.filtered_employee_count||data.total||rows.length);
        var caption=root.querySelector('[data-summary-caption]');
        var count=root.querySelector('[data-table-count]');

        if(caption)caption.textContent=rows.length+' loaded · '+total+' matching employee'+(total===1?'':'s');
        if(count)count.textContent='Showing '+rows.length+' of '+total;

        state.selected={};
        updateSelectedCount();

        if(!rows.length){
            body.innerHTML='<tr><td colspan="4" class="ma-empty">No employees match this date or your filters.</td></tr>';
            return;
        }

        body.innerHTML=rows.map(function(row){
            var existing=num(row.daily_attendance_id)>0;
            var current=String(row.current_status||'not_marked');
            var source=String(row.current_source||'');
            var tone=sourceTone(source,row.current_is_manual);
            var emergencyEligible=state.canManage&&canCorrect&&source.toLowerCase()==='system'&&current==='absent'&&String(row.current_approval_status||'')!=='locked'&&!num(row.current_is_manual)&&!num(row.current_is_correction_applied)&&!row.check_in_at&&!row.check_out_at;
            var currentBlock=existing
                ? '<div class="ma-existing"><div class="ma-existing-main"><span class="ma-chip '+(tone?'is-'+tone:'')+'">'+esc(label(current))+'</span><span class="ma-chip">'+esc(label(source||'record'))+'</span></div><small>'+esc(timeFromDateTime(row.check_in_at)||'—')+' → '+esc(timeFromDateTime(row.check_out_at)||'—')+'</small></div>'
                : '<div class="ma-existing"><div class="ma-existing-main"><span class="ma-chip is-warning">Not Marked</span></div><small>No daily attendance record</small></div>';

            // Every unlocked HR row is editable, including system and device records.
            // Historical month locks remain enforced by the backend (including bulk updates).
            var shiftName=row.shift_name||'Inherited shift';
            var shiftTimes=(row.shift_start_time||row.shift_end_time)
                ? ((row.shift_start_time||'—')+' → '+(row.shift_end_time||'—')) : 'Company schedule';
            var shiftOptions='<option value="">Use resolved shift</option>'+
                Array.prototype.map.call(root.querySelector('[data-filter="shift_id"]').options,function(o,i){
                    return i?'<option value="'+esc(o.value)+'"'+(String(row.shift_id||'')===String(o.value)?' selected':'')+'>'+esc(o.textContent)+'</option>':'';
                }).join('');
            var currentReason=String(row.current_manual_reason||'');
            return '<tr data-user-id="'+esc(row.user_id)+'" data-shift-overnight="'+(num(row.shift_overnight)?'1':'0')+'" data-original-status="'+esc(current)+'">'+
                '<td class="ma-check-col"><input type="checkbox" data-row-check aria-label="Select '+esc(row.display_name||'employee')+'"></td>'+
                '<td class="ma-employee-cell"><div class="ma-person"><span class="ma-avatar">'+esc(initials(row.display_name))+'</span><div><strong>'+esc(row.display_name||'Employee')+'</strong><small>'+esc((row.employee_code||'')+(row.department_name?' · '+row.department_name:''))+'</small><div class="ma-current-inline">'+currentBlock+'</div></div></div></td>'+ 
                '<td class="ma-edit-cell"><div class="ma-edit-grid">'+
                    '<label class="ma-edit-field"><span>Status</span><select class="ma-row-select" data-row-field="status" aria-label="Attendance status">'+statusOptionsHtml(existing?current:'present')+'</select></label>'+
                    '<label class="ma-edit-field"><span>Check in</span><input type="time" class="ma-native-time is-row" step="60" aria-label="Check in time" data-row-field="check_in_time" value="'+esc(timeFromDateTime(row.check_in_at)||'')+'"></label>'+
                    '<label class="ma-edit-field"><span>Check out</span><input type="time" class="ma-native-time is-row" step="60" aria-label="Check out time" data-row-field="check_out_time" value="'+esc(timeFromDateTime(row.check_out_at)||'')+'"><small class="ma-next-day" data-next-day></small></label>'+
                    '<label class="ma-edit-field"><span>Shift</span><select class="ma-row-select" data-row-field="shift_id" aria-label="Shift">'+shiftOptions+'</select></label>'+
                    '<label class="ma-edit-field ma-edit-reason"><span>Reason</span><div class="ma-reason-stack"><select class="ma-reason-select" data-row-reason-preset aria-label="Reason for change">'+reasonOptionsHtml()+'</select><input type="text" class="ma-reason-custom" data-row-reason-custom placeholder="Describe reason" aria-label="Custom reason" hidden></div></label>'+
                '</div></td>'+
                '<td class="ma-save-cell"><div class="ma-row-actions"><button type="button" class="ma-action-btn is-primary" data-action="save-row" title="Save attendance"><i data-lucide="save"></i><span>Save</span></button><button type="button" class="ma-action-btn ma-reset-btn" data-action="reset-row" title="Reset unsaved changes" aria-label="Reset unsaved changes"><i data-lucide="rotate-ccw"></i></button></div></td>'+ 
            '</tr>';
        }).join('');

        body.querySelectorAll('tr[data-user-id]').forEach(function(el){
            var match=rows.find(function(item){return String(item.user_id)===el.getAttribute('data-user-id');});
            var original=match?String(match.current_manual_reason||''):'';
            if(original){var preset=el.querySelector('[data-row-reason-preset]'),custom=el.querySelector('[data-row-reason-custom]');
                var known=Array.prototype.some.call(preset.options,function(option){return option.value===original;});
                preset.value=known?original:'Other';custom.hidden=known;custom.value=known?'':original;
            }
            updateRowControls(el);
        });
        if(window.lucide)window.lucide.createIcons();
    }
    function renderHistory(data){
        var rows=Array.isArray(data.recent_entries)?data.recent_entries:[];
        var list=root.querySelector('[data-history-list]');
        var count=root.querySelector('[data-recent-count]');
        if(count)count.textContent=String(rows.length);

        if(!rows.length){
            list.innerHTML='<div class="ma-empty">No recent manual entries for the current filters.</div>';
            return;
        }

        list.innerHTML=rows.map(function(row){
            return '<article class="ma-history-row">'+
                '<div><strong>'+esc(row.display_name||'Employee')+'</strong><small>'+esc(row.employee_code||'')+'</small></div>'+
                '<div><span class="ma-chip">'+esc(label(row.attendance_status||''))+'</span><small>'+esc(dateLabel(row.attendance_date))+'</small></div>'+
                '<div><span class="ma-chip '+(String(row.validation_status||'')==='applied'?'is-good':'is-warning')+'">'+esc(label(row.validation_status||'pending'))+'</span><small>'+esc(row.created_by_name||'—')+'</small></div>'+
                '<div class="ma-history-reason">'+esc(row.reason||'—')+'</div>'+
            '</article>';
        }).join('');
    }
    function render(data){
        state.data=data||{};
        renderKpis(state.data);
        renderRows(state.data);
        renderHistory(state.data);
        if(window.lucide)window.lucide.createIcons();
    }
    function load(showMessage){
        var id=++state.requestId;
        root.classList.add('is-loading');

        return fetchJson(queryUrl(manualUrl,filters())).then(function(json){
            if(id!==state.requestId)return;
            render(payload(json));
            if(showMessage)toast('Manual attendance refreshed.','success');
        }).catch(function(error){
            if(id===state.requestId)toast(error.message||'Unable to load manual attendance.','error');
        }).then(function(){
            if(id===state.requestId)root.classList.remove('is-loading');
        });
    }
    function updateSelectedCount(){
        var count=Object.keys(state.selected).length;
        var labelEl=root.querySelector('[data-selected-count]');
        if(labelEl)labelEl.textContent=String(count);

        ['bulk-apply','save-selected'].forEach(function(action){
            var button=root.querySelector('[data-action="'+action+'"]');
            if(button)button.disabled=!state.canManage||count===0;
        });
    }
    function rowPayload(row){
        var status=row.querySelector('[data-row-field="status"]');
        var checkIn=row.querySelector('[data-row-field="check_in_time"]');
        var checkOut=row.querySelector('[data-row-field="check_out_time"]');
        var shift=row.querySelector('[data-row-field="shift_id"]');
        var reason=rowReason(row);

        return {
            user_id:Number(row.getAttribute('data-user-id')||0),
            status:status?String(status.value||''):'present',
            check_in_time:checkIn&&!checkIn.disabled?String(checkIn.value||'').trim():'',
            check_out_time:checkOut&&!checkOut.disabled?String(checkOut.value||'').trim():'',
            shift_id:shift?Number(shift.value||0):0,
            reason:reason,
            manual_reason:reason
        };
    }
    function validatePayload(item,row){
        if(!item.user_id)return'Employee is required.';
        if(!item.reason||item.reason.length<5)return'A meaningful reason is required.';
        if(item.check_in_time&&strictTime(item.check_in_time)===null)return'Check in must use HH:MM.';
        if(item.check_out_time&&strictTime(item.check_out_time)===null)return'Check out must use HH:MM.';
        if(fullPunchStatus(item.status)&&(!item.check_in_time||!item.check_out_time))return'Check in and check out are required for '+label(item.status)+'.';
        if(item.status==='missed_punch'&&!item.check_in_time&&!item.check_out_time)return'Missed Punch requires at least one known punch time.';
        if(row&&row.getAttribute('data-shift-overnight')!=='1'&&item.check_in_time&&item.check_out_time&&item.check_out_time<=item.check_in_time)return'Check out must be later than check in for this shift.';
        return'';
    }
    function selectedRows(){
        return Array.prototype.slice.call(root.querySelectorAll('[data-table-body] tr[data-user-id]')).filter(function(row){
            return !!state.selected[String(row.getAttribute('data-user-id')||'')];
        });
    }
    function saveRows(rows){
        if(!state.canManage){
            toast('You do not have permission to create manual attendance.','error');
            return;
        }
        if(!rows.length){
            toast('Select at least one eligible employee.','warning');
            return;
        }

        var items=[];
        var errors=[];

        rows.forEach(function(row){
            var item=rowPayload(row);
            var error=validatePayload(item,row);
            if(error)errors.push(error);else items.push(item);
        });

        if(errors.length){
            toast(errors[0],'error');
            return;
        }

        var date=String((root.querySelector('[data-filter="date"]')||{}).value||'');
        var request=items.length===1
            ? postJson(saveUrl,Object.assign({attendance_date:date},items[0]))
            : postJson(bulkUrl,{attendance_date:date,entry_mode:'bulk',source:'manual',items:items});

        request.then(function(json){
            var result=payload(json);
            var partial=!!result.partial_failure;
            toast(json.message||(partial?'Manual attendance partially applied.':'Manual attendance saved.'),partial?'warning':'success');
            state.selected={};
            updateSelectedCount();
            load(false);
        }).catch(function(error){
            toast(error.message||'Unable to save manual attendance.','error');
        });
    }
    function filterDependentOptions(){
        var branch=String((root.querySelector('[data-filter="branch_id"]')||{}).value||'');
        var department=String((root.querySelector('[data-filter="department_id"]')||{}).value||'');

        ['department_id','designation_id','shift_id'].forEach(function(name){
            var select=root.querySelector('[data-filter="'+name+'"]');
            if(!select)return;

            Array.prototype.forEach.call(select.options,function(option,index){
                if(index===0){option.hidden=false;return;}
                var optionBranch=String(option.getAttribute('data-branch-id')||'');
                var optionDepartment=String(option.getAttribute('data-department-id')||'');
                var hidden=(branch&&optionBranch&&optionBranch!==branch)
                    ||(name==='designation_id'&&department&&optionDepartment&&optionDepartment!==department);

                option.hidden=hidden;
                if(hidden&&option.selected)select.value='';
            });
        });
    }
    function openBulk(){
        var rows=selectedRows();
        if(!rows.length){
            toast('Select at least one eligible employee.','warning');
            return;
        }

        root.querySelector('[data-bulk-count]').textContent=String(rows.length);
        root.querySelector('[data-bulk-backdrop]').hidden=false;

        var modal=root.querySelector('[data-bulk-modal]');
        modal.hidden=false;
        modal.setAttribute('aria-hidden','false');
    }
    function closeBulk(){
        root.querySelector('[data-bulk-backdrop]').hidden=true;
        var modal=root.querySelector('[data-bulk-modal]');
        modal.hidden=true;
        modal.setAttribute('aria-hidden','true');
    }
    function bulkReason(){
        var preset=root.querySelector('[data-bulk-field="reason_preset"]');
        var custom=root.querySelector('[data-bulk-field="reason_custom"]');
        var value=preset?String(preset.value||''):'';
        if(value==='Other')value=custom?String(custom.value||'').trim():'';
        return value.trim();
    }
    function applyBulkAndSave(){
        var rows=selectedRows();
        var status=String(root.querySelector('[data-bulk-field="status"]').value||'present');
        var checkIn=String(root.querySelector('[data-bulk-field="check_in_time"]').value||'').trim();
        var checkOut=String(root.querySelector('[data-bulk-field="check_out_time"]').value||'').trim();
        var reason=bulkReason();

        if(!reason||reason.length<5){toast('A meaningful bulk reason is required.','error');return;}
        if(checkIn&&strictTime(checkIn)===null){toast('Bulk check in must use HH:MM.','error');return;}
        if(checkOut&&strictTime(checkOut)===null){toast('Bulk check out must use HH:MM.','error');return;}
        if(fullPunchStatus(status)&&(!checkIn||!checkOut)){toast('Check in and check out are required for '+label(status)+'.','error');return;}
        if(status==='missed_punch'&&!checkIn&&!checkOut){toast('Missed Punch requires at least one known punch time.','error');return;}

        rows.forEach(function(row){
            var statusEl=row.querySelector('[data-row-field="status"]');
            var checkInEl=row.querySelector('[data-row-field="check_in_time"]');
            var checkOutEl=row.querySelector('[data-row-field="check_out_time"]');
            var preset=row.querySelector('[data-row-reason-preset]');
            var custom=row.querySelector('[data-row-reason-custom]');

            if(statusEl)statusEl.value=status;
            updateRowControls(row);

            if(checkInEl&&!checkInEl.disabled)checkInEl.value=checkIn;
            if(checkOutEl&&!checkOutEl.disabled)checkOutEl.value=checkOut;

            var matching=Array.prototype.find.call(preset.options,function(option){return option.value===reason;});
            if(matching){
                preset.value=reason;
                custom.hidden=true;
            }else{
                preset.value='Other';
                custom.hidden=false;
                custom.value=reason;
            }
            updateNextDay(row);
        });

        closeBulk();
        saveRows(rows);
    }

    root.querySelectorAll('[data-tab]').forEach(function(button){
        button.addEventListener('click',function(){openTab(button.getAttribute('data-tab'));});
    });

    root.querySelector('[data-action="refresh"]').addEventListener('click',function(){load(true);});
    root.querySelector('[data-action="help"]').addEventListener('click',function(){
        var help=root.querySelector('[data-help]');help.hidden=!help.hidden;
        this.setAttribute('aria-expanded',help.hidden?'false':'true');
    });
    root.querySelector('[data-action="open-import"]').addEventListener('click',function(){openTab('history');});
    root.querySelector('[data-action="bulk-apply"]').addEventListener('click',openBulk);
    root.querySelector('[data-action="save-selected"]').addEventListener('click',function(){saveRows(selectedRows());});
    root.addEventListener('click',function(ev){if(ev.target.closest('[data-action="reset-row"]'))load(false);});
    root.querySelector('[data-action="apply-bulk"]').addEventListener('click',applyBulkAndSave);
    root.querySelectorAll('[data-action="close-bulk"]').forEach(function(button){button.addEventListener('click',closeBulk);});
    root.querySelector('[data-bulk-backdrop]').addEventListener('click',closeBulk);

    root.querySelector('[data-action="clear-filters"]').addEventListener('click',function(){
        root.querySelectorAll('[data-filter]').forEach(function(el){
            if(el.getAttribute('data-filter')!=='date')el.value='';
        });
        filterDependentOptions();
        load(false);
    });

    root.querySelector('[data-bulk-field="reason_preset"]').addEventListener('change',function(){
        root.querySelector('[data-bulk-custom-wrap]').hidden=this.value!=='Other';
    });

    root.querySelector('[data-bulk-field="status"]').addEventListener('change',function(){
        var disabled=noPunchStatus(this.value);
        var checkIn=root.querySelector('[data-bulk-field="check_in_time"]');
        var checkOut=root.querySelector('[data-bulk-field="check_out_time"]');
        checkIn.disabled=disabled;
        checkOut.disabled=disabled;
        if(disabled){checkIn.value='';checkOut.value='';}
    });

    var body=root.querySelector('[data-table-body]');

    body.addEventListener('change',function(event){
        var row=event.target.closest('tr[data-user-id]');
        if(!row)return;

        if(event.target.matches('[data-row-check]')){
            var id=String(row.getAttribute('data-user-id')||'');
            if(event.target.checked)state.selected[id]=true;else delete state.selected[id];
            updateSelectedCount();
            return;
        }

        if(event.target.matches('[data-row-field="status"]')){
            updateRowControls(row);
            return;
        }

        if(event.target.matches('[data-row-reason-preset]')){
            var custom=row.querySelector('[data-row-reason-custom]');
            if(custom)custom.hidden=event.target.value!=='Other';
        }
    });

    body.addEventListener('input',function(event){
        var row=event.target.closest('tr[data-user-id]');
        if(row&&(event.target.matches('[data-row-field="check_in_time"]')||event.target.matches('[data-row-field="check_out_time"]'))){
            updateNextDay(row);
        }
    });

    body.addEventListener('click',function(event){
        var button=event.target.closest('[data-action="save-row"]');
        if(!button)return;
        var row=button.closest('tr[data-user-id]');
        if(row)saveRows([row]);
    });

    root.querySelector('[data-select-all]').addEventListener('change',function(){
        var checked=this.checked;

        root.querySelectorAll('[data-row-check]:not(:disabled)').forEach(function(checkbox){
            checkbox.checked=checked;
            var row=checkbox.closest('tr[data-user-id]');
            var id=row?String(row.getAttribute('data-user-id')||''):'';
            if(!id)return;
            if(checked)state.selected[id]=true;else delete state.selected[id];
        });

        updateSelectedCount();
    });

    root.querySelectorAll('[data-filter]').forEach(function(el){
        var key=el.getAttribute('data-filter');

        if(key==='search'){
            el.addEventListener('input',function(){
                clearTimeout(state.searchTimer);
                state.searchTimer=setTimeout(function(){load(false);},280);
            });
        }else{
            el.addEventListener('change',function(){
                if(key==='date'){
                    var importDate=root.querySelector('[data-import-date]');
                    if(importDate)importDate.value=el.value;
                }
                filterDependentOptions();
                load(false);
            });
        }
    });

    var fileInput=root.querySelector('[data-import-file]');
    if(fileInput){
        fileInput.addEventListener('change',function(){
            var name=root.querySelector('[data-import-file-name]');
            if(name)name.textContent=(fileInput.files&&fileInput.files[0])?fileInput.files[0].name:'Choose CSV file';
        });
    }

    var importForm=root.querySelector('[data-import-form]');
    if(importForm){
        importForm.addEventListener('submit',function(event){
            event.preventDefault();

            if(!state.canManage){
                toast('You do not have permission to import manual attendance.','error');
                return;
            }
            if(!fileInput||!fileInput.files||!fileInput.files.length){
                toast('Choose a CSV file first.','warning');
                return;
            }

            var formData=new FormData(importForm);
            formData.set('attendance_date',String(root.querySelector('[data-filter="date"]').value||''));

            fetch(importUrl,{
                method:'POST',
                credentials:'same-origin',
                headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
                body:formData
            }).then(function(response){
                return response.json().catch(function(){return{};}).then(function(json){
                    if(!response.ok||json.success===false)throw new Error(json.message||'Import failed.');
                    return json;
                });
            }).then(function(json){
                var result=payload(json);
                var partial=!!result.partial_failure;
                toast(json.message||(partial?'Import partially completed.':'Attendance import completed.'),partial?'warning':'success');
                importForm.reset();
                root.querySelector('[data-import-file-name]').textContent='Choose CSV file';
                load(false);
            }).catch(function(error){
                toast(error.message||'Unable to import manual attendance.','error');
            });
        });
    }

    document.addEventListener('keydown',function(event){
        if(event.key==='Escape')closeBulk();
    });

    filterDependentOptions();
    render(state.data);
    // HR direct saves are audited; the correction request dialog remains available for other authorized flows.
    var correctionPanel=root.querySelector('[data-ma-correction-panel]');
    var correctionForm=root.querySelector('[data-ma-correction-form]');
    var correctionEmployeeId=0;
    var emergencyAllowed=false;
    root.addEventListener('click',function(ev){
        var trigger=ev.target.closest('[data-ma-open-correction]');
        if(trigger&&canCorrect&&correctionPanel&&correctionForm){
            correctionEmployeeId=Number(trigger.getAttribute('data-ma-open-correction'))||0;
            emergencyAllowed=trigger.getAttribute('data-emergency-eligible')==='1'&&state.canManage&&canCorrect;
            correctionForm.reset();
            root.querySelector('[data-ma-emergency-submit]').hidden=!emergencyAllowed;
            root.querySelector('[data-ma-emergency-help]').hidden=!emergencyAllowed;
            root.querySelector('[data-ma-emergency-ack-wrap]').hidden=!emergencyAllowed;
            root.querySelector('[data-ma-correction-employee]').textContent=(trigger.getAttribute('data-employee-name')||'Employee')+' · '+String((root.querySelector('[data-filter="date"]')||{}).value||'');
            correctionPanel.hidden=false;
            correctionForm.querySelector('[name="after_status"]').focus();
        }
        if(correctionPanel&&ev.target.closest('[data-ma-correction-close]'))correctionPanel.hidden=true;
    });
    function submitCorrectionOrEmergency(emergency){
        if(!canCorrect||!correctionEmployeeId||!correctionForm.reportValidity())return;
        if(emergency&&(!emergencyAllowed||!root.querySelector('[data-ma-emergency-ack]').checked)){
            toast('Confirm that you verified the attendance source and the employee record.','error');return;
        }
        var status=correctionForm.elements.after_status.value;
        var checkIn=correctionForm.elements.after_check_in_at.value;
        var checkOut=correctionForm.elements.after_check_out_at.value;
        if(['present','late','half_day','work_from_home'].indexOf(status)>=0&&(!checkIn||!checkOut)){
            toast('Both check-in and check-out are required for this corrected status.','error');return;
        }
        if(checkIn&&checkOut&&checkOut<=checkIn){toast('Check-out must be after check-in. Overnight shift corrections should be reviewed in Workbench.','error');return;}
        var submit=correctionForm.querySelector(emergency?'[data-ma-emergency-submit]':'[data-ma-correction-submit]');submit.disabled=true;
        var date=(root.querySelector('[data-filter="date"]')||{}).value;
        var request=emergency
            ? postJson(saveUrl,{user_id:correctionEmployeeId,attendance_date:date,status:status,check_in_time:checkIn||null,check_out_time:checkOut||null,reason:correctionForm.elements.reason.value.trim(),emergency_override:1})
            : postJson(correctionUrl,{user_id:correctionEmployeeId,attendance_date:date,correction_type:'full_day',after_status:status,after_check_in_at:checkIn||null,after_check_out_at:checkOut||null,reason:correctionForm.elements.reason.value.trim()});
        request.then(function(j){correctionPanel.hidden=true;toast(j.message||(emergency?'Emergency attendance saved.':'Correction request submitted for review.'),'success');return load(false);})
        .catch(function(e){toast(e.message||'Unable to update attendance.','error');})
        .finally(function(){submit.disabled=false;});
    }
    if(correctionForm){
        correctionForm.addEventListener('submit',function(ev){ev.preventDefault();submitCorrectionOrEmergency(false);});
    }
    var emergencySubmit=root.querySelector('[data-ma-emergency-submit]');
    if(emergencySubmit){
        emergencySubmit.addEventListener('click',function(){submitCorrectionOrEmergency(true);});
    }
    root.addEventListener('keydown',function(ev){if(correctionPanel&&ev.key==='Escape'&&!correctionPanel.hidden)correctionPanel.hidden=true;});
    if(window.lucide)window.lucide.createIcons();
})();
</script>
