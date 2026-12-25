<?php
/**
 * HRMS Requests Page
 * Universal request center: Inbox, My Requests, Create Request, Archive.
 * PHP 7.4 compatible.
 */

$requestsData = isset($requests_data) && is_array($requests_data) ? $requests_data : array();
$rows = isset($requestsData['rows']) && is_array($requestsData['rows']) ? $requestsData['rows'] : array();
$requestTypes = isset($request_types) && is_array($request_types) ? $request_types : array();
$canManageRequests = !empty($can_manage_requests);
$leaveTypeChoices = isset($leave_type_options) && is_array($leave_type_options) && $leave_type_options ? $leave_type_options : array(array('value' => 'casual_leave', 'label' => 'Casual Leave'), array('value' => 'sick_leave', 'label' => 'Sick Leave'), array('value' => 'earned_leave', 'label' => 'Earned Leave'), array('value' => 'unpaid_leave', 'label' => 'Unpaid Leave'));
$endpoints = isset($endpoints) && is_array($endpoints) ? $endpoints : array();

if (!function_exists('hrms_req_e')) {
    function hrms_req_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>

<section class="rq-page"
    data-rq-root
    data-endpoints='<?= hrms_req_e(json_encode($endpoints)); ?>'
    data-can-manage="<?= $canManageRequests ? '1' : '0'; ?>">

    <div class="rq-card rq-hero">
        <span class="rq-icon"><i data-lucide="inbox"></i></span>
        <div class="rq-grow">
            <span class="rq-kicker">HRMS / Requests</span>
            <h1>Request Center</h1>
            <p>Create, track and review employee requests from one place.</p>
        </div>
        <div class="rq-actions">
            <button class="rq-btn" type="button" data-rq-refresh><i data-lucide="refresh-cw"></i>Refresh</button>
            <button class="rq-btn rq-btn-primary" type="button" data-rq-create-open><i data-lucide="plus"></i>Create Request</button>
        </div>
    </div>

    <div class="rq-kpis" data-rq-summary></div>

    <div class="rq-card rq-tabs-card">
        <div class="rq-tabs" role="tablist" aria-label="Request center views">
            <button type="button" class="rq-tab active" data-rq-tab="inbox"><span class="rq-tab-icon"><i data-lucide="inbox"></i></span><span class="rq-tab-copy"><strong>Inbox</strong><small data-rq-tab-note="inbox">Needs your review</small></span></button>
            <button type="button" class="rq-tab" data-rq-tab="mine"><span class="rq-tab-icon"><i data-lucide="user-round"></i></span><span class="rq-tab-copy"><strong>My Requests</strong><small data-rq-tab-note="mine">Submitted by me</small></span></button>
            <button type="button" class="rq-tab" data-rq-tab="create"><span class="rq-tab-icon"><i data-lucide="file-plus-2"></i></span><span class="rq-tab-copy"><strong>Create Request</strong><small data-rq-tab-note="create">Raise a new request</small></span></button>
            <button type="button" class="rq-tab" data-rq-tab="archive"><span class="rq-tab-icon"><i data-lucide="archive"></i></span><span class="rq-tab-copy"><strong>Archive</strong><small data-rq-tab-note="archive">Reviewed and closed</small></span></button>
        </div>
    </div>

    <div class="rq-panel" data-rq-list-panel>
        <div class="rq-toolbar" data-rq-toolbar>
            <div class="rq-search-wrap"><i data-lucide="search"></i><input class="rq-input" type="search" data-rq-search placeholder="Search request, employee, code..." aria-label="Search requests"></div>
            <select class="rq-select" data-rq-type aria-label="Request type"><option value="">All types</option></select>
            <select class="rq-select" data-rq-status aria-label="Status"><option value="">All status</option><option value="pending">Submitted / Pending</option><option value="under_intake_review">Under intake review</option><option value="returned_for_information">Returned for information</option><option value="converted_to_exit">Converted to Exit</option><option value="converted_to_hr_case">Converted to Employee Relations</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="cancelled">Cancelled</option></select>
            <button class="rq-btn" type="button" data-rq-clear><i data-lucide="x"></i>Clear</button>
        </div>
        <div class="rq-table-wrap" data-rq-list></div>
    </div>

    <div class="rq-split" data-rq-create-panel hidden>
        <aside class="rq-panel rq-pane" aria-label="Request types">
            <div class="rq-pane-head">
                <div class="rq-grow"><h3>Request Types</h3><p>Choose what you want to request.</p></div>
            </div>
            <div class="rq-pane-filters"><div class="rq-search-wrap"><i data-lucide="search"></i><input class="rq-input" type="search" data-rq-type-search placeholder="Search request types" aria-label="Search request types"></div></div>
            <div class="rq-scroll rq-type-list" data-rq-type-picker data-erp-scroll="compact" tabindex="0" role="listbox" aria-label="Available request types"></div>
            <div class="rq-pane-foot"><span data-rq-type-count>Request types</span><span>Based on your permissions</span></div>
        </aside>
        <form class="rq-panel rq-pane rq-form-panel" data-rq-form>
            <div class="rq-pane-head">
                <span class="rq-mini-icon"><i data-lucide="file-plus-2"></i></span>
                <div class="rq-grow">
                    <h3 data-rq-form-title>Leave Request</h3>
                    <p data-rq-form-note>Request planned leave or absence.</p>
                </div>
                <div class="rq-actions">
                    <button type="button" class="rq-btn" data-rq-reset><i data-lucide="rotate-ccw"></i>Reset</button>
                    <button type="submit" class="rq-btn rq-btn-primary" data-rq-submit>Submit Request</button>
                </div>
            </div>
            <div class="rq-scroll rq-form-body" data-erp-scroll="compact" tabindex="0" aria-label="Request form">

                    <section class="rq-fsec" data-section-details>
                        <div class="rq-fsec-head"><b></b><div><h4>Request Details</h4><p>What you are asking for, in your own words.</p></div></div>
                        <div class="rq-fields">
                            <input type="hidden" name="request_type" data-rq-request-type value="leave">
                            <div class="rq-field"><label>Title</label><input name="title" data-rq-field="title" placeholder="Short request title"></div>
                            <div class="rq-field"><label>Request type</label><input data-rq-type-readonly readonly tabindex="-1" value="Leave Request"></div>
                            <div class="rq-field rq-field-full"><label data-rq-desc-label>Reason / Details</label><textarea name="description" data-rq-field="description" data-rq-desc-input placeholder="Explain the request clearly"></textarea></div>
                        </div>
                    </section>
                    <section class="rq-fsec" data-section-period>
                        <div class="rq-fsec-head"><b></b><div><h4>Request Period</h4><p>The dates this request covers.</p></div></div>
                        <div class="rq-fields">
                            <div class="rq-field" data-field-from-date><label>From date</label><input type="date" name="from_date" data-rq-field="from_date"></div>
                            <div class="rq-field" data-field-to-date><label>To date</label><input type="date" name="to_date" data-rq-field="to_date"></div>
                        </div>
                    </section>
                    <section class="rq-fsec" data-section-extra>
                        <div class="rq-fsec-head"><b></b><div><h4>Request-Specific Details</h4><p>Information the reviewer needs for this request type.</p></div></div>
                        <div class="rq-fields">
                        <div class="rq-field" data-extra="leave"><label>Leave type</label><select name="leave_type" data-rq-field="leave_type"><?php foreach ($leaveTypeChoices as $lt): ?><option value="<?= hrms_req_e($lt['value']); ?>" data-half="<?= !empty($lt['allow_half_day']) ? '1' : '0'; ?>" data-doc="<?= !empty($lt['document_required']) ? '1' : '0'; ?>"><?= hrms_req_e($lt['label']); ?></option><?php endforeach; ?></select></div>
                        <div class="rq-field rq-field-full" data-extra="leave"><label>Supporting document / reference (required for some leave types)</label><input name="attachment_note" data-rq-field="attachment_note" placeholder="Reference of the supporting document, if the leave type asks for one"></div>
                            <div class="rq-field" data-extra="leave"><label>Duration</label><select name="leave_session" data-rq-field="leave_session" data-leave-session><option value="full_day">Full Day</option><option value="first_half">First Half</option><option value="second_half">Second Half</option></select></div>
                            <div class="rq-field rq-field-full" data-extra="leave"><p class="rq-empty-note" style="margin:0;" data-leave-session-help>Half-day options apply only when the selected leave policy allows half-day leave. Half-day leave is not the same as attendance half-day status.</p></div>
                            <div class="rq-field" data-extra="overtime"><label>Overtime type</label><select name="overtime_type" data-rq-field="overtime_type"><option value="hourly">Hourly Overtime</option><option value="full_day">Full-Day OT (Holiday / Weekly Off)</option></select></div>
                            <div class="rq-field" data-extra="overtime"><label>Overtime date</label><input type="date" name="overtime_date" data-rq-field="overtime_date"></div>
                            <div class="rq-field" data-extra="overtime" data-overtime-hourly><label>Requested OT hours</label><input type="number" min="0.5" max="24" step="0.5" name="requested_overtime_hours" data-rq-field="requested_overtime_hours" placeholder="Example: 2"></div>
                            <div class="rq-field" data-extra="overtime"><label>Expected start (optional)</label><input type="time" name="expected_start_time" data-rq-field="expected_start_time"></div>
                            <div class="rq-field" data-extra="overtime"><label>Expected end (optional)</label><input type="time" name="expected_end_time" data-rq-field="expected_end_time"></div>
                            <div class="rq-field rq-field-full" data-extra="overtime"><p class="rq-empty-note" style="margin:0;">Overtime becomes payable only after manager/HR authorization and Attendance Workbench verification against actual attendance. Full-Day OT pays one configured Full-Day OT unit only — long worked hours on the same request do not automatically add Hourly OT.</p></div>
                        <div class="rq-field" data-extra="attendance_correction"><label>Correction date</label><input type="date" name="attendance_date" data-rq-field="attendance_date"></div>
                        <div class="rq-field" data-extra="attendance_correction"><label>Correction type</label><select name="correction_type" data-rq-field="correction_type"><option value="missed_check_in">Missed Check-In</option><option value="missed_check_out">Missed Check-Out</option><option value="wrong_time">Wrong Time</option><option value="status_change">Status Change</option></select></div>
                        <div class="rq-field" data-extra="attendance_correction"><label>Requested check-in</label><input type="time" name="requested_check_in" data-rq-field="requested_check_in"></div>
                        <div class="rq-field" data-extra="attendance_correction"><label>Requested check-out</label><input type="time" name="requested_check_out" data-rq-field="requested_check_out"></div>
                            <div class="rq-field" data-extra="attendance_correction"><label>Requested status</label><select name="requested_status" data-rq-field="requested_status"><option value="">Keep current status</option><option value="present">Present</option><option value="late">Late</option><option value="absent">Absent</option><option value="half_day">Half Day</option><option value="on_leave">On Leave</option><option value="week_off">Week Off</option><option value="holiday">Holiday</option><option value="work_from_home">Work From Home</option><option value="missed_punch">Missed Punch</option></select></div>
                            <div class="rq-field rq-field-full" data-extra="attendance_correction"><label>Evidence / reference (optional)</label><input name="attachment_note" data-rq-field="attachment_note" placeholder="Optional document, message, device issue reference, or evidence note"></div>
                        <div class="rq-field" data-extra="work_from_home"><label>Work mode</label><select name="work_mode" data-rq-field="work_mode"><option value="full_day">Full day</option><option value="half_day">Half day</option></select></div>
                        <div class="rq-field" data-extra="work_from_home"><label>Contact during WFH</label><input name="contact_during_wfh" data-rq-field="contact_during_wfh" placeholder="Mobile / email"></div>
                        <div class="rq-field" data-extra="hiring_request"><label>Branch</label><select name="branch_id" data-rq-field="branch_id" data-rq-branches><option value="">All branches / not decided</option></select></div>
                        <div class="rq-field" data-extra="hiring_request"><label>Department</label><select name="department_id" data-rq-field="department_id" data-rq-departments><option value="">Select department</option></select></div>
                        <div class="rq-field" data-extra="hiring_request"><label>Designation</label><select name="designation_id" data-rq-field="designation_id" data-rq-designations><option value="">Select designation</option></select></div>
                        <div class="rq-field" data-extra="hiring_request"><label>Vacancies</label><input type="number" min="1" name="vacancies" data-rq-field="vacancies" value="1"></div>
                        <div class="rq-field" data-extra="hiring_request"><label>Hiring type</label><select name="hiring_type" data-rq-field="hiring_type"><option value="new_position">New Position</option><option value="replacement">Replacement</option><option value="temporary">Temporary</option><option value="internship">Internship</option></select></div>
                        <div class="rq-field" data-extra="hiring_request"><label>Required by</label><input type="date" name="required_by_date" data-rq-field="required_by_date"></div>
                        <div class="rq-field" data-extra="hiring_request"><label>Experience required</label><input name="experience_required" data-rq-field="experience_required" placeholder="Example: 2-4 years"></div>
                        <div class="rq-field rq-field-full" data-extra="hiring_request"><label>Skills required</label><textarea name="skills_required" data-rq-field="skills_required" placeholder="Key skills, tools, machine experience, etc."></textarea></div>
                        <div class="rq-field" data-extra="exit_request"><label>Requested last working day</label><input type="date" name="requested_last_working_date" data-rq-field="requested_last_working_date"></div>
                            <div class="rq-field rq-field-full" data-extra="exit_request"><label>Attachment / reference (optional)</label><input name="attachment_note" data-rq-field="attachment_note" placeholder="Optional attachment reference"></div>
                            <input type="hidden" name="exit_type" value="resignation" data-rq-field="exit_type" data-extra="exit_request">
                            <div class="rq-field" data-extra="hr_case_request,grievance_request,complaint_request"><label>Person involved (optional)</label><select name="subject_user_id" data-rq-field="subject_user_id" data-rq-employees><option value="">Not specified</option></select></div>
                            <div class="rq-field rq-field-full" data-extra="hr_case_request,grievance_request,complaint_request"><label>Attachment / reference (optional)</label><input name="attachment_note" data-rq-field="attachment_note" placeholder="Optional document, message, or evidence reference"></div>
                        <div class="rq-field" data-extra="payroll_query"><label>Payroll month</label><input type="month" name="payroll_month" data-rq-field="payroll_month"></div>
                        <div class="rq-field" data-extra="document_request"><label>Document type</label><input name="document_type" data-rq-field="document_type" placeholder="Experience letter, salary certificate..."></div>
                        <div class="rq-field" data-extra="profile_update"><label>Profile field</label><input name="profile_field" data-rq-field="profile_field" placeholder="Address, bank, phone..."></div>
                        </div>
                    </section>
                    <section class="rq-fsec rq-impact-section" data-rq-request-impact>
                        <div class="rq-fsec-head"><b></b><div><h4>What happens after submission?</h4><p>How this request moves once you send it.</p></div></div>
                        <div class="rq-stage">
                            <span class="is-current"><b>1</b><em>Submitted</em><small>Your request enters the appropriate manager / HR queue.</small></span>
                            <span><b>2</b><em>Reviewed</em><small data-rq-impact-review>Final approval follows the existing HRMS workflow.</small></span>
                            <span><b>3</b><em>Effect</em><small data-rq-impact-effect>The related attendance record is updated only after final review.</small></span>
                        </div>
                        <p class="rq-impact-help" data-rq-impact-help>Submission does not automatically deduct leave, create payable overtime, or change payroll.</p>
                    </section>
                    <section class="rq-fsec" data-section-routing>
                        <div class="rq-fsec-head"><b></b><div><h4 data-rq-route-title>Routing</h4><p>Who reviews this request.</p></div></div>
                        <div class="rq-fields">
                            <div class="rq-field">
                                <label>Send request to</label>
                                <select name="assigned_to_type" data-rq-field="assigned_to_type" data-rq-route-target>
                                    <option value="hr">Auto HR Queue</option>
                                    <option value="specific_hr">Specific HR Person</option>
                                    <option value="department_manager">Department Manager</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="rq-field" data-rq-reviewer-field hidden>
                                <label>Specific HR reviewer</label>
                                <select name="assigned_to_user_id" data-rq-field="assigned_to_user_id" data-rq-reviewers>
                                    <option value="">Select HR reviewer</option>
                                </select>
                            </div>
                            <div class="rq-route-help" data-rq-route-help>
                                This request will be routed according to the selected request type and your organization permissions.
                            </div>
                        </div>
                    </section>
            </div>
            <div class="rq-pane-foot"><span>Request Center</span><span>Submitted via existing HRMS APIs</span></div>
        </form>
    </div>
    <div class="rq-drawer" data-rq-drawer aria-hidden="true">
        <div class="rq-backdrop" data-rq-close></div>
        <aside class="rq-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="rq-drawer-title">
            <div class="rq-drawer-head"><div class="rq-grow"><span class="rq-eyebrow">Request</span><h3 id="rq-drawer-title" data-rq-drawer-title>Request</h3><p data-rq-drawer-subtitle></p></div><button class="rq-close" type="button" data-rq-close aria-label="Close"><i data-lucide="x"></i></button></div>
            <div class="rq-drawer-body" data-rq-drawer-body data-erp-scroll="compact" tabindex="0"></div>
            <div class="rq-drawer-foot" data-rq-drawer-foot></div>
        </aside>
    </div>

    <div class="rq-drawer rq-drawer-top" data-rq-review-modal aria-hidden="true">
        <div class="rq-backdrop" data-rq-review-close></div>
        <aside class="rq-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="rq-review-title">
            <div class="rq-drawer-head"><div class="rq-grow"><span class="rq-eyebrow">Request decision</span><h3 id="rq-review-title" data-rq-review-title>Review Request</h3><p data-rq-review-subtitle></p></div><button class="rq-close" type="button" data-rq-review-close aria-label="Close"><i data-lucide="x"></i></button></div>
            <form class="rq-drawer-form" data-rq-review-form>
                <input type="hidden" name="id" data-rq-review-id>
                <input type="hidden" name="action" data-rq-review-action>
                <div class="rq-drawer-body" data-erp-scroll="compact" tabindex="0">
                    <section class="rq-fsec" data-rq-er-referral-fields hidden>
                        <div class="rq-fsec-head"><b></b><div><h4>Employee Relations category</h4><p>How the new case is classified.</p></div></div>
                        <div class="rq-fields">
                            <div class="rq-field rq-field-full">
                                <label>Category</label>
                                <select data-rq-er-case-type>
                                    <option value="workplace_environment">Workplace Environment</option>
                                    <option value="workplace_conflict">Workplace Conflict</option>
                                    <option value="manager_conduct">Manager Conduct</option>
                                    <option value="bullying">Bullying</option>
                                    <option value="harassment">Harassment</option>
                                    <option value="other_hr_concern">Other HR Concern</option>
                                </select>
                                <small>The subject employee can remain unknown. HR can identify participants later during triage or investigation.</small>
                            </div>
                        </div>
                    </section>
                    <section class="rq-fsec">
                        <div class="rq-fsec-head"><b></b><div><h4>Note</h4><p>Recorded on the request and in the audit trail.</p></div></div>
                        <div class="rq-fields">
                            <div class="rq-field rq-field-full"><label data-rq-review-note-label>Note</label><textarea name="note" data-rq-review-note placeholder="Add a short note for audit trail"></textarea></div>
                        </div>
                    </section>
                </div>
                <div class="rq-drawer-foot"><button type="button" class="rq-btn" data-rq-review-close>Cancel</button><button type="submit" class="rq-btn rq-btn-primary" data-rq-review-submit>Confirm</button></div>
            </form>
        </aside>
    </div>

    <div class="rq-toast" data-rq-toast></div>

    <script>
    (function () {
        'use strict';
        var root = document.querySelector('[data-rq-root]');
        if (!root || root.dataset.ready === '1') return;
        root.dataset.ready = '1';

        var endpoints = {};
        try { endpoints = JSON.parse(root.getAttribute('data-endpoints') || '{}') || {}; } catch (e) { endpoints = {}; }
        var canManage = root.getAttribute('data-can-manage') === '1';
        var state = { rows: <?= json_encode($rows); ?> || [], tab: 'inbox', summary: 'all', search: '', type: '', status: '', currentType: 'leave', lookupsLoaded: false, lookups: { branches: [], departments: [], designations: [], employees: [], reviewers: [] } };
        var requestTypes = <?= json_encode($requestTypes); ?> || {};
        var typeMeta = {
            leave: { label: 'Leave Request', note: 'Request planned leave or absence.', icon: 'calendar-days' },
            overtime: { label: 'Overtime Request', note: 'Request hourly OT or approved full-day work on a holiday / weekly off.', icon: 'timer' },
            attendance_correction: { label: 'Attendance Correction', note: 'Fix missed punch or status.', icon: 'clock-3' },
            work_from_home: { label: 'Work From Home', note: 'Ask for remote work approval.', icon: 'home' },
            hiring_request: { label: 'Hiring Request', note: 'Request new/replacement manpower.', icon: 'user-plus' },
            exit_request: { label: 'Exit / Resignation', note: 'Submit a resignation request for Manager/HR intake. Exit case is created after conversion.', icon: 'log-out' },
            hr_case_request: { label: 'Workplace / HR Concern', note: 'Raise a workplace concern for HR Case intake.', icon: 'shield-alert' },
            grievance_request: { label: 'Grievance Request', note: 'Submit a formal grievance for HR Case intake.', icon: 'message-circle-warning' },
            complaint_request: { label: 'Complaint Request', note: 'Submit a complaint for HR Case intake.', icon: 'flag' },
            payroll_query: { label: 'Payroll Query', note: 'Raise salary or payroll concern.', icon: 'wallet' },
            document_request: { label: 'Document Request', note: 'Ask HR for official document.', icon: 'file-text' },
            profile_update: { label: 'Profile Update', note: 'Request update to employee details.', icon: 'id-card' },
            other: { label: 'Other Request', note: 'General HR/admin request.', icon: 'message-square' }
        };

        var els = {
            summary: root.querySelector('[data-rq-summary]'), list: root.querySelector('[data-rq-list]'), toolbar: root.querySelector('[data-rq-toolbar]'), tabs: root.querySelectorAll('[data-rq-tab]'), search: root.querySelector('[data-rq-search]'), type: root.querySelector('[data-rq-type]'), status: root.querySelector('[data-rq-status]'), clear: root.querySelector('[data-rq-clear]'), refresh: root.querySelector('[data-rq-refresh]'), createOpen: root.querySelector('[data-rq-create-open]'), createPanel: root.querySelector('[data-rq-create-panel]'), typePicker: root.querySelector('[data-rq-type-picker]'), typeSearch: root.querySelector('[data-rq-type-search]'), form: root.querySelector('[data-rq-form]'), formTitle: root.querySelector('[data-rq-form-title]'), formNote: root.querySelector('[data-rq-form-note]'), typeReadonly: root.querySelector('[data-rq-type-readonly]'), requestTypeInput: root.querySelector('[data-rq-request-type]'), drawer: root.querySelector('[data-rq-drawer]'), drawerTitle: root.querySelector('[data-rq-drawer-title]'), drawerSubtitle: root.querySelector('[data-rq-drawer-subtitle]'), drawerBody: root.querySelector('[data-rq-drawer-body]'), drawerFoot: root.querySelector('[data-rq-drawer-foot]'), modal: root.querySelector('[data-rq-review-modal]'), reviewForm: root.querySelector('[data-rq-review-form]'), routeTarget: root.querySelector('[data-rq-route-target]'), reviewerField: root.querySelector('[data-rq-reviewer-field]'), reviewerSelect: root.querySelector('[data-rq-reviewers]'), routeHelp: root.querySelector('[data-rq-route-help]'), routeTitle: root.querySelector('[data-rq-route-title]'), erReferralFields: root.querySelector('[data-rq-er-referral-fields]'), erCaseType: root.querySelector('[data-rq-er-case-type]'), reviewNoteLabel: root.querySelector('[data-rq-review-note-label]'), toast: root.querySelector('[data-rq-toast]')
        };

        function esc(v) { return String(v == null ? '' : v).replace(/[&<>'"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]; }); }
        function num(v) { var n = parseInt(v, 10); return isNaN(n) ? 0 : n; }
        function isLifecycleType(t) { return t === 'hiring_request' || t === 'exit_request'; }
        function isAttendanceCorrectionType(t) { return t === 'attendance_correction'; }
        function isAttendanceWorkbenchType(t) { return t === 'attendance_correction' || t === 'leave' || t === 'overtime'; }
        function isHrCaseIntakeType(t) { return t === 'hr_case_request' || t === 'grievance_request' || t === 'complaint_request'; }
        function isManagedWorkflowType(t) { return isLifecycleType(t) || isHrCaseIntakeType(t) || isAttendanceWorkbenchType(t); }
        function extraMatches(el, type) {
            var raw = String(el.getAttribute('data-extra') || '');
            if (!raw) return false;
            return raw.split(',').map(function(v){ return v.trim(); }).indexOf(type) !== -1;
        }
        function labelType(t) { return (typeMeta[t] && typeMeta[t].label) || String(t || 'other').replace(/_/g, ' ').replace(/\b\w/g, function (m) { return m.toUpperCase(); }); }
        function displayStatusLabel(r) { return r && r.is_mine && r.status === 'cancelled' ? 'Withdrawn' : ((r && (r.status_label || r.status)) || ''); }
        function toast(msg, type) { if (!els.toast) return; els.toast.textContent = msg; els.toast.className = 'rq-toast show ' + (type || ''); clearTimeout(toast.t); toast.t = setTimeout(function(){ els.toast.className = 'rq-toast'; }, 2800); }
        function fsec(title, desc, bodyHtml) { return '<section class="rq-fsec"><div class="rq-fsec-head"><b></b><div><h4>'+esc(title)+'</h4><p>'+esc(desc)+'</p></div></div><div class="rq-fsec-body">'+bodyHtml+'</div></section>'; }
        function icon(name) { return '<i data-lucide="' + esc(name) + '"></i>'; }
        function renderLucide() { if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons(); }

        function filteredRows() {
            var rows = state.rows.slice();
            if (state.tab === 'mine') rows = rows.filter(function (r) { return !!r.is_mine; });
            if (state.tab === 'inbox') rows = rows.filter(function (r) { return !!r.is_inbox; });
            if (state.tab === 'archive') rows = rows.filter(function (r) { return r.status !== 'pending'; });
            if (state.summary === 'pending') rows = rows.filter(function (r) { return r.status === 'pending'; });
            if (state.summary === 'mine') rows = rows.filter(function (r) { return !!r.is_mine; });
            if (state.summary === 'assigned') rows = rows.filter(function (r) { return !!r.is_inbox; });
            if (state.summary === 'lifecycle') rows = rows.filter(function (r) { return isLifecycleType(r.request_type); });
            if (state.summary === 'approved') rows = rows.filter(function (r) { return r.status === 'approved'; });
            if (state.summary === 'rejected') rows = rows.filter(function (r) { return r.status === 'rejected' || r.status === 'cancelled'; });
            if (state.type) rows = rows.filter(function (r) { return r.request_type === state.type; });
            if (state.status) rows = rows.filter(function (r) { return r.status === state.status; });
            if (state.search) {
                var s = state.search.toLowerCase();
                rows = rows.filter(function (r) { return [r.title, r.request_code, r.display_name, r.employee_code, r.description, r.request_type_label].join(' ').toLowerCase().indexOf(s) !== -1; });
            }
            return rows;
        }

        function counts() {
            var rows = state.rows;
            return { pending: rows.filter(function(r){return r.status === 'pending';}).length, mine: rows.filter(function(r){return !!r.is_mine;}).length, assigned: rows.filter(function(r){return !!r.is_inbox;}).length, lifecycle: rows.filter(function(r){return isManagedWorkflowType(r.request_type);}).length, approved: rows.filter(function(r){return r.status === 'approved';}).length, rejected: rows.filter(function(r){return r.status === 'rejected' || r.status === 'cancelled';}).length };
        }

        function renderSummary() {
            var c = counts();
            var cards = [
                ['pending', c.pending, 'Pending Review', 'Awaiting action', 'rq-tone-orange', 'hourglass'],
                ['mine', c.mine, 'My Requests', 'Submitted by me', 'rq-tone-blue', 'user-round'],
                ['assigned', c.assigned, 'Assigned Inbox', 'Needs my review', '', 'inbox'],
                ['lifecycle', c.lifecycle, 'Linked Workflows', 'Recruitment · Exit · ER', 'rq-tone-pink', 'workflow'],
                ['approved', c.approved, 'Approved', 'Completed', 'rq-tone-green', 'circle-check'],
                ['rejected', c.rejected, 'Closed / Rejected', 'Rejected or cancelled', 'rq-tone-red', 'circle-x']
            ];
            els.summary.innerHTML = cards.map(function(card){ return '<button type="button" class="rq-card rq-kpi '+(state.summary===card[0]?'active':'')+'" data-rq-summary-key="'+card[0]+'" aria-pressed="'+(state.summary===card[0]?'true':'false')+'"><span class="rq-mini-icon '+card[4]+'">'+icon(card[5])+'</span><span><strong>'+card[1]+'</strong><em>'+esc(card[2])+'</em><small>'+esc(card[3])+'</small></span></button>'; }).join('');
        }

        function updateTabNotes() {
            var rows = state.rows;
            var inbox = rows.filter(function(r){ return !!r.is_inbox; }).length;
            var mine = rows.filter(function(r){ return !!r.is_mine; }).length;
            var archived = rows.filter(function(r){ return r.status !== 'pending'; }).length;
            var notes = { inbox: inbox + (inbox === 1 ? ' needs review' : ' need review'), mine: mine + ' submitted by me', create: 'Raise a new request', archive: archived + ' reviewed or closed' };
            Object.keys(notes).forEach(function(key){
                var el = root.querySelector('[data-rq-tab-note="' + key + '"]');
                if (el) el.textContent = notes[key];
            });
        }

        function renderTypeOptions() {
            var html = '<option value="">All types</option>';
            Object.keys(requestTypes).forEach(function (key) { html += '<option value="'+esc(key)+'">'+esc(requestTypes[key])+'</option>'; });
            els.type.innerHTML = html;
        }

        function syncCreateView() {
            var isCreate = state.tab === 'create';
            if (els.createPanel) els.createPanel.hidden = !isCreate;
            var listPanel = root.querySelector('[data-rq-list-panel]');
            if (listPanel) listPanel.hidden = isCreate;
            if (!isCreate && els.typeSearch && els.typeSearch.value) {
                els.typeSearch.value = '';
            }
        }

        function preferredTypeOrder() {
            return ['leave','overtime','attendance_correction','work_from_home','hiring_request','exit_request','hr_case_request','grievance_request','complaint_request','payroll_query','document_request','profile_update','other'];
        }

        function authorizedTypeKeys() {
            var configured = requestTypes && typeof requestTypes === 'object' ? Object.keys(requestTypes) : [];
            if (!configured.length) {
                return preferredTypeOrder().slice();
            }
            var ordered = [];
            preferredTypeOrder().forEach(function (key) {
                if (configured.indexOf(key) !== -1) ordered.push(key);
            });
            configured.forEach(function (key) {
                if (ordered.indexOf(key) === -1) ordered.push(key);
            });
            return ordered;
        }

        function renderTypePicker() {
            var keys = authorizedTypeKeys();
            var q = els.typeSearch ? String(els.typeSearch.value || '').trim().toLowerCase() : '';
            var html = keys.map(function(key){
                var meta = typeMeta[key] || { label: requestTypes[key] || labelType(key), note: '', icon: 'message-square' };
                var label = requestTypes[key] || meta.label || labelType(key);
                var note = meta.note || '';
                if (q) {
                    var hay = (label + ' ' + note + ' ' + key).toLowerCase();
                    if (hay.indexOf(q) === -1) return '';
                }
                var active = state.currentType === key;
                return '<button type="button" class="rq-type-card '+(active?'active':'')+'" data-rq-type-key="'+esc(key)+'" role="option" aria-selected="'+(active?'true':'false')+'"><span class="rq-type-icon">'+icon(meta.icon || 'message-square')+'</span><span><strong>'+esc(label)+'</strong><small>'+esc(note)+'</small></span></button>';
            }).join('');
            els.typePicker.innerHTML = html || '<div class="rq-empty">No request types match your search.</div>';
            var countEl = root.querySelector('[data-rq-type-count]');
            if (countEl) countEl.textContent = (html ? (html.match(/data-rq-type-key=/g) || []).length : 0) + ' of ' + keys.length + ' request types';
            renderLucide();
        }

        function renderList() {
            syncCreateView();
            if (state.tab === 'create') {
                renderTypePicker();
                return;
            }
            var rows = filteredRows();
            if (!rows.length) {
                var emptyMsg = 'No requests found for this view.';
                if (state.tab === 'inbox') emptyMsg = 'No requests need your attention.';
                else if (state.tab === 'mine') emptyMsg = "You haven't submitted any requests yet.";
                else if (state.tab === 'archive') emptyMsg = 'No archived requests.';
                els.list.innerHTML = '<div class="rq-empty-inline"><span class="rq-mini-icon rq-tone-blue">'+icon('inbox')+'</span><strong>'+esc(emptyMsg)+'</strong><span>Try another tab or clear the filters.</span></div>';
                renderLucide();
                return;
            }
            els.list.innerHTML = '<table class="rq-table"><colgroup><col><col class="rq-col-requester"><col class="rq-col-status"><col class="rq-col-date"><col class="rq-col-actions"></colgroup><thead><tr><th>Request</th><th>Requester</th><th>Status</th><th>Submitted</th><th><span class="rq-sr">Actions</span></th></tr></thead><tbody>' + rows.map(function(r){
                var statusClass = 'rq-badge-' + esc(r.status || 'pending');
                var openLifecycle = isLifecycleType(r.request_type) && r.linked_record_id;
                var openHrCase = isHrCaseIntakeType(r.request_type) && r.linked_record_id && ['hr_cases','employee_relations_v2'].indexOf(String(r.linked_module || '')) !== -1;
                var openAttendanceCorrection = isAttendanceCorrectionType(r.request_type) && r.linked_record_id;
                var canReviewRow = !!r.can_review && r.request_type !== 'exit_request' && !isHrCaseIntakeType(r.request_type) && !isAttendanceWorkbenchType(r.request_type);
                var canConvert = !!r.can_convert_to_exit;
                var canConvertHr = !!r.can_convert_to_hr_case;
                var canOpenErFromExit = !!r.can_open_er_from_exit_request;
                var activeErCaseId = num(r.hr_case_id);
                var cancelledErCaseId = num(r.cancelled_hr_case_id);
                var canReturn = !!r.can_return_for_information;
                var canCancelMine = !!r.is_mine && ['pending','under_intake_review','returned_for_information'].indexOf(r.status) !== -1 && (!r.linked_record_id || isAttendanceCorrectionType(r.request_type));
                var lifecycleLabel = r.request_type === 'exit_request' ? 'Exit' : 'Recruitment';
                var workflowLabel = isAttendanceWorkbenchType(r.request_type) ? 'Attendance Workbench' : (isHrCaseIntakeType(r.request_type) ? 'Employee Relations' : lifecycleLabel);
                var showWorkflowBadge = isManagedWorkflowType(r.request_type) && !r.is_mine;
                var showRoutingBadge = !!r.assignment_label && !r.is_mine;
                var actions = '';
                if (!r.is_mine && (r.request_type === 'leave' || r.request_type === 'overtime')) {
                    actions += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle="attendance_workbench" data-request-id="'+num(r.id)+'" data-workbench-tab="'+esc(r.request_type)+'">Open Attendance Workbench</button>';
                } else if (openAttendanceCorrection && !r.is_mine) {
                    actions += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle="attendance_correction" data-record-id="'+num(r.linked_record_id)+'">Open Attendance Workbench</button>';
                } else if (openHrCase && !r.is_mine) {
                    actions += '<button type="button" class="rq-btn" data-rq-lifecycle="'+(String(r.linked_module||'')==='employee_relations_v2'?'er_v2_case':'hr_case')+'" data-record-id="'+num(r.linked_record_id)+'">Open Employee Relations</button>';
                } else if (openLifecycle && r.request_type === 'exit_request' && String(r.linked_module || '') === 'exit_management_v2' && !r.is_mine) {
                    actions += '<button type="button" class="rq-btn" data-rq-lifecycle="exit_v2_case" data-record-id="'+num(r.linked_record_id)+'">Open Exit Case</button>';
                } else if (openLifecycle && r.request_type === 'exit_request' && String(r.linked_module || '') !== 'exit_management_v2') {
                    actions += '<button type="button" class="rq-btn" data-rq-lifecycle="exit_case" data-record-id="'+num(r.linked_record_id)+'">Open Exit Case</button>';
                } else if (openLifecycle) {
                    actions += '<button type="button" class="rq-btn" data-rq-lifecycle="'+esc(r.request_type)+'">Open in '+lifecycleLabel+'</button>';
                }
                if (!r.is_mine && r.request_type === 'exit_request' && activeErCaseId) {
                    actions += '<button type="button" class="rq-btn" data-rq-lifecycle="'+(String(r.hr_case_module||'')==='employee_relations_v2'?'er_v2_case':'hr_case')+'" data-record-id="'+activeErCaseId+'">Open Employee Relations</button>';
                }
                if (canConvert) actions += '<button type="button" class="rq-btn rq-btn-primary" data-rq-review="convert_to_exit" data-id="'+num(r.id)+'">Take into Exit Management</button>';
                if (canConvertHr) actions += '<button type="button" class="rq-btn rq-btn-primary" data-rq-review="convert_to_hr_case" data-id="'+num(r.id)+'">Take into Employee Relations</button>';
                if (canOpenErFromExit) actions += '<button type="button" class="rq-btn" data-rq-review="open_er_from_exit_request" data-id="'+num(r.id)+'">'+(cancelledErCaseId?'Open replacement ER Case':'Open Employee Relations Case')+'</button>';
                if (canReturn) actions += '<button type="button" class="rq-btn" data-rq-review="return_for_information" data-id="'+num(r.id)+'">Return for Information</button>';
                if (canReviewRow) actions += '<button type="button" class="rq-btn rq-btn-primary" data-rq-review="approve" data-id="'+num(r.id)+'">Approve</button><button type="button" class="rq-btn rq-btn-danger" data-rq-review="reject" data-id="'+num(r.id)+'">Reject</button>';
                if (canCancelMine) actions += '<button type="button" class="rq-btn rq-btn-danger" data-rq-review="cancel" data-id="'+num(r.id)+'">Withdraw Request</button>';
                var shortLabels = { 'Open Attendance Workbench': 'Workbench', 'Open Employee Relations': 'Open ER', 'Open Employee Relations Case': 'Open ER Case', 'Open replacement ER Case': 'Open ER Case', 'Take into Exit Management': 'Take into Exit', 'Take into Employee Relations': 'Take into ER', 'Return for Information': 'Return', 'Withdraw Request': 'Withdraw', 'Open in Recruitment': 'Recruitment', 'Open Exit Case': 'Open Exit' };
                var actionButtons = (actions.match(/<button[\s\S]*?<\/button>/g) || []).map(function(btn){
                    btn = btn.replace(/class="rq-btn( |")/, 'class="rq-btn small$1');
                    return btn.replace(/>([^<>]+)<\/button>$/, function(m, text){ return ' title="' + esc(text) + '">' + esc(shortLabels[text] || text) + '</button>'; });
                });
                var rowActions = actionButtons.slice(0, 2).join('') + (actionButtons.length > 2 ? '<span class="rq-badge" title="More actions are available in the request">+' + (actionButtons.length - 2) + '</span>' : '');
                var typeIcon = (typeMeta[r.request_type] && typeMeta[r.request_type].icon) || 'message-square';
                var typeLabel = r.request_type_label || labelType(r.request_type);
                var requesterSub = [r.employee_code, r.department_name].filter(function(v){ return !!v; }).join(' · ');
                var statusSub = [showWorkflowBadge ? workflowLabel : '', showRoutingBadge ? r.assignment_label : ''].filter(function(v){ return !!v; }).join(' · ');
                var created = String(r.created_label || '');
                var dm = created.match(/^(.*?\d{4})\s+(.+)$/);
                var dateMain = dm ? dm[1] : created;
                var dateTime = dm ? dm[2] : '';
                var subline = (r.request_code || '') + (typeLabel ? ' · ' + typeLabel : '');
                return '<tr class="rq-row-link" data-rq-open="'+num(r.id)+'" tabindex="0" aria-label="Open '+esc(r.title)+'">'
                    + '<td><div class="rq-person"><span class="rq-glyph">'+icon(typeIcon)+'</span><div class="rq-person-copy"><strong title="'+esc(r.title)+'">'+esc(r.title)+'</strong><small title="'+esc(subline)+'">'+esc(subline)+'</small></div></div></td>'
                    + '<td><div class="rq-person"><span class="rq-avatar">'+esc(r.initials || 'RQ')+'</span><div class="rq-person-copy"><strong title="'+esc(r.display_name || 'User')+'">'+esc(r.display_name || 'User')+'</strong><small title="'+esc(requesterSub)+'">'+esc(requesterSub || '—')+'</small></div></div></td>'
                    + '<td><div class="rq-status-cell"><span class="rq-badge '+statusClass+'" title="'+esc(displayStatusLabel(r))+'">'+esc(displayStatusLabel(r))+'</span><small title="'+esc(statusSub)+'">'+esc(statusSub || ' ')+'</small></div></td>'
                    + '<td><div class="rq-date"><strong>'+esc(dateMain || '—')+'</strong><small>'+esc(dateTime || ' ')+'</small></div></td>'
                    + '<td class="rq-actions-cell"><div class="rq-row-actions">'+rowActions+'<span class="rq-icon-btn" aria-hidden="true">'+icon('chevron-right')+'</span></div></td>'
                    + '</tr>';
            }).join('') + '</tbody></table>';
            renderLucide();
        }

        function renderAll() { renderSummary(); updateTabNotes(); renderList(); renderLucide(); }


        function fillLookupSelect(selector, rows, firstLabel, formatter) {
            root.querySelectorAll(selector).forEach(function (select) {
                var current = select.value;
                var html = '<option value="">' + esc(firstLabel || 'Select') + '</option>';
                (rows || []).forEach(function (row) {
                    var label = formatter ? formatter(row) : (row.name || row.display_name || row.department_name || row.designation_name || row.branch_name || ('#' + row.id));
                    html += '<option value="' + esc(row.id) + '">' + esc(label) + '</option>';
                });
                select.innerHTML = html;
                if (current) select.value = current;
            });
        }

        function populateLookups() {
            fillLookupSelect('[data-rq-branches]', state.lookups.branches, 'All branches / not decided', function (row) {
                return row.branch_name || row.name || ('Branch #' + row.id);
            });
            fillLookupSelect('[data-rq-departments]', state.lookups.departments, 'Select department', function (row) {
                return row.department_name || row.name || ('Department #' + row.id);
            });
            fillLookupSelect('[data-rq-designations]', state.lookups.designations, 'Select designation', function (row) {
                return row.designation_name || row.name || ('Designation #' + row.id);
            });
            fillLookupSelect('[data-rq-employees]', state.lookups.employees, 'Not specified', function (row) {
                var code = row.employee_code ? (' · ' + row.employee_code) : '';
                var dept = row.department_name ? (' · ' + row.department_name) : '';
                return (row.display_name || row.name || row.employee_code || 'Employee') + code + dept;
            });
            fillLookupSelect('[data-rq-reviewers]', state.lookups.reviewers, 'Select HR reviewer', function (row) {
                var code = row.employee_code ? (' · ' + row.employee_code) : '';
                var dept = row.department_name ? (' · ' + row.department_name) : '';
                var roles = row.role_keys ? (' · ' + String(row.role_keys).replace(/,/g, ', ')) : '';
                return (row.display_name || row.name || ('Reviewer #' + row.id)) + code + dept + roles;
            });
        }

        function appendAuthUrl(url) {
            if (!url) return '';
            try {
                var out = new URL(url, window.location.origin);
                var current = new URLSearchParams(window.location.search || '');
                current.forEach(function(value, key) {
                    if (!out.searchParams.has(key)) out.searchParams.set(key, value);
                });
                return out.toString();
            } catch (e) {
                return url;
            }
        }

        function loadLookupsIfNeeded() {
            if (state.lookupsLoaded || !endpoints.lookups) {
                populateLookups();
                return Promise.resolve(state.lookups);
            }

            return fetch(appendAuthUrl(endpoints.lookups), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) {
                    return res.json().catch(function () { return {}; }).then(function (json) {
                        if (!res.ok || json.success === false) {
                            throw new Error(json.message || 'Unable to load request lookups.');
                        }
                        return json;
                    });
                })
                .then(function (json) {
                    state.lookups = json.data || state.lookups;
                    state.lookupsLoaded = true;
                    populateLookups();
                    return state.lookups;
                })
                .catch(function (err) {
                    toast(err.message || 'Unable to load departments/designations.', 'error');
                    populateLookups();
                    return state.lookups;
                });
        }

        root.addEventListener('change',function(e){if(e.target && e.target.matches('[data-rq-field="leave_type"]'))updateRequestImpact();});
        function updateRequestImpact(){
            var review=root.querySelector('[data-rq-impact-review]');
            var effect=root.querySelector('[data-rq-impact-effect]');
            var help=root.querySelector('[data-rq-impact-help]');
            if(!review||!effect||!help)return;
            var t=state.currentType;
            var map={
                leave:['Manager / HR reviews the leave request in Attendance Workbench.','If finally approved, Leave / LOP and the relevant daily attendance dates are evaluated.','Balances and payable treatment depend on the applicable leave policy and any worked-attendance conflicts.'],
                overtime:['A manager / HR first authorizes OT; finalization happens in Attendance Workbench.','Only verified eligible OT is finalized for payroll.','Requested OT hours are not automatically payable. Full-day OT and hourly OT follow separate rules.'],
                attendance_correction:['A permitted reviewer checks the evidence in the Attendance correction workflow.','After approval, an audited correction updates the affected daily attendance.','Submitting a missed-punch request does not create a punch or change attendance until approved.'],
                work_from_home:['The assigned manager / HR reviews the WFH request.','Authorization is recorded; attendance treatment still follows the company WFH policy.','Approval alone does not prove hours worked or guarantee a Present status.']
            };
            var d=map[t]||['A reviewer assesses the request under the organization workflow.','The relevant HRMS team applies the final approved change.','No attendance, leave or payroll change is promised by submitting the request.'];
            if(t==='leave'){
                var sel=root.querySelector('[data-rq-field="leave_type"]');
                var name=sel&&sel.selectedOptions[0]?sel.selectedOptions[0].textContent:'Leave';
                d=[d[0],name+': '+d[1],d[2]];
            }
            review.textContent=d[0];effect.textContent=d[1];help.textContent=d[2];
        }
        function setType(type) {
            state.currentType = type || 'other';
            els.requestTypeInput.value = state.currentType;
            var meta = typeMeta[state.currentType] || typeMeta.other;
            if (els.formTitle) els.formTitle.textContent = meta.label;
            if (els.formNote) els.formNote.textContent = meta.note;
            if (els.typeReadonly) els.typeReadonly.value = meta.label;
            root.querySelectorAll('[data-extra]').forEach(function(el){ el.hidden = !extraMatches(el, state.currentType); });
            var needsRange = ['leave','work_from_home'].indexOf(state.currentType) !== -1;
            var isExit = state.currentType === 'exit_request';
            var isHrCaseIntake = isHrCaseIntakeType(state.currentType);
            var fromField = root.querySelector('[data-field-from-date]');
            var toField = root.querySelector('[data-field-to-date]');
            if (fromField) fromField.hidden = isExit || !needsRange;
            if (toField) toField.hidden = isExit || !needsRange;
            var periodSection = root.querySelector('[data-section-period]');
            if (periodSection) {
                var showPeriod = (fromField && !fromField.hidden) || (toField && !toField.hidden);
                periodSection.hidden = !showPeriod;
            }
            var extraSection = root.querySelector('[data-section-extra]');
            if (extraSection) {
                var anyExtra = false;
                extraSection.querySelectorAll('[data-extra]').forEach(function(el){
                    if (!el.hidden) anyExtra = true;
                });
                extraSection.hidden = !anyExtra;
            }
            var overtimeHourly = root.querySelector('[data-overtime-hourly]');
            var overtimeType = root.querySelector('[data-rq-field="overtime_type"]');
            if (overtimeHourly) {
                overtimeHourly.hidden = state.currentType !== 'overtime' || (overtimeType && overtimeType.value === 'full_day');
            }
            var leaveSession = root.querySelector('[data-leave-session]');
            if (leaveSession && state.currentType === 'leave') {
                var isHalf = leaveSession.value === 'first_half' || leaveSession.value === 'second_half';
                if (toField) toField.hidden = isHalf;
                if (isHalf) {
                    var fromInput = root.querySelector('[data-rq-field="from_date"]');
                    var toInput = root.querySelector('[data-rq-field="to_date"]');
                    if (fromInput && toInput && fromInput.value) toInput.value = fromInput.value;
                }
            }
            var descLabel = root.querySelector('[data-rq-desc-label]');
            var descInput = root.querySelector('[data-rq-desc-input]');
            if (descLabel) {
                descLabel.textContent = isExit ? 'Reason for resignation' : (isHrCaseIntake ? 'Concern / grievance details' : 'Reason / Details');
            }
            if (descInput) {
                descInput.placeholder = isExit ? 'Why are you resigning?' : (isHrCaseIntake ? 'Describe what happened and the context HR should know. You can provide further details later.' : 'Explain the request clearly');
            }
            if (els.routeTarget && (isExit || state.currentType === 'leave' || state.currentType === 'overtime') && !els.routeTarget.dataset.userTouched) {
                els.routeTarget.value = 'department_manager';
            } else if (els.routeTarget && isHrCaseIntake) {
                els.routeTarget.value = 'hr';
            }
            renderTypePicker();
            syncRouteFields();
            updateRequestImpact();
            if (state.currentType === 'hiring_request' || state.currentType === 'exit_request' || isHrCaseIntake) {
                loadLookupsIfNeeded();
            }
        }

        function syncRouteFields() {
            var isHrCaseIntake = isHrCaseIntakeType(state.currentType);
            if (els.routeTarget) {
                Array.prototype.forEach.call(els.routeTarget.options || [], function(option) {
                    var allowed = !isHrCaseIntake || option.value === 'hr' || option.value === 'specific_hr';
                    option.hidden = !allowed;
                    option.disabled = !allowed;
                });
                if (isHrCaseIntake && ['hr','specific_hr'].indexOf(els.routeTarget.value) === -1) {
                    els.routeTarget.value = 'hr';
                }
            }
            var target = els.routeTarget ? els.routeTarget.value : 'hr';
            var needsSpecific = target === 'specific_hr';
            if (els.reviewerField) els.reviewerField.hidden = !needsSpecific;
            if (els.routeTitle) els.routeTitle.textContent = isHrCaseIntake ? 'Confidential HR Routing' : 'Routing';
            if (els.routeHelp) {
                var copy = 'Auto HR Queue is visible to HR reviewers. Specific HR Person keeps the request visible only to the selected reviewer and admin.';
                if (isHrCaseIntake) copy = 'Employee Relations concerns are routed only to HR. Choose the HR queue or a specific eligible HR reviewer.';
                if (target === 'specific_hr') copy = 'Only the selected HR reviewer and authorized administrators can view or act on this request.';
                if (!isHrCaseIntake && target === 'department_manager') copy = 'The request will be routed to the requester department manager. Admin can still view it.';
                if (!isHrCaseIntake && target === 'admin') copy = 'The request will be routed directly to admin. Admin can view all requests.';
                els.routeHelp.textContent = copy;
            }
            if (needsSpecific) {
                loadLookupsIfNeeded().then(function () {
                    if (els.reviewerSelect && (!state.lookups.reviewers || !state.lookups.reviewers.length)) {
                        els.reviewerSelect.innerHTML = '<option value="">No HR reviewers found</option>';
                    }
                });
            }
        }

        function readCreatePayload() {
            var payload = { request_type: state.currentType };
            root.querySelectorAll('[data-rq-form] [data-rq-field]').forEach(function(field){ var name = field.getAttribute('name'); if (!name) return; var wrapper = field.closest('[data-extra]'); if (wrapper && !extraMatches(wrapper, state.currentType)) return; if (field.offsetParent === null && !wrapper) return; payload[name] = field.value || ''; });
            if (!payload.title) payload.title = labelType(state.currentType);
            if (!payload.description && payload.reason) payload.description = payload.reason;
            if (payload.request_type === 'attendance_correction' && payload.attendance_date) {
                payload.from_date = payload.attendance_date;
                payload.to_date = payload.attendance_date;
            }
            if (payload.request_type === 'overtime' && payload.overtime_date) {
                payload.from_date = payload.overtime_date;
                payload.to_date = payload.overtime_date;
                if (payload.overtime_type === 'full_day') {
                    payload.requested_overtime_hours = '';
                }
            }
            return payload;
        }

        function request(url, data) {
            return fetch(appendAuthUrl(url), { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'}, body: JSON.stringify(data || {}) }).then(function(res){ return res.json().catch(function(){ return {}; }).then(function(json){ if (!res.ok || json.success === false) throw new Error(json.message || 'Request failed.'); return json; }); });
        }

        function load() {
            var qs = new URLSearchParams();
            if (state.type) qs.set('request_type', state.type);
            if (state.status) qs.set('status', state.status);
            if (state.search) qs.set('search', state.search);
            var url = appendAuthUrl(endpoints.data || '');
            try {
                var out = new URL(url, window.location.origin);
                qs.forEach(function(value, key) { out.searchParams.set(key, value); });
                url = out.toString();
            } catch (e) {
                url = (endpoints.data || '') + (qs.toString() ? ('?' + qs.toString()) : '');
            }
            return fetch(url, { credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} }).then(function(res){ return res.json(); }).then(function(json){ if (json && json.success && json.data) { state.rows = json.data.rows || []; requestTypes = json.data.request_types || requestTypes; renderTypeOptions(); renderAll(); } });
        }

        function lookupLabel(kind, id) {
            var target = num(id);
            if (!target) return '';
            var rows = (state.lookups && state.lookups[kind]) || [];
            var row = rows.find(function(item){ return num(item.id) === target; });
            if (!row) return '';
            if (kind === 'employees' || kind === 'reviewers') return row.display_name || row.name || row.employee_code || '';
            if (kind === 'departments') return row.department_name || row.name || '';
            if (kind === 'designations') return row.designation_name || row.name || '';
            if (kind === 'branches') return row.branch_name || row.name || '';
            return row.name || '';
        }

        function humanizeValue(value) {
            var raw = String(value == null ? '' : value).trim();
            if (!raw) return '';
            return raw.replace(/_/g, ' ').replace(/\b\w/g, function(m){ return m.toUpperCase(); });
        }

        function submittedDetailsHtml(r) {
            var payload = r.payload || {};
            var rows = [];
            function add(label, value) {
                var clean = String(value == null ? '' : value).trim();
                if (!clean || clean === '0') return;
                rows.push('<div class="rq-kv-cell"><span>'+esc(label)+'</span><strong>'+esc(clean)+'</strong></div>');
            }

            if (isHrCaseIntakeType(r.request_type)) {
                var subjectId = num(payload.subject_user_id || payload.primary_subject_user_id);
                if (subjectId) add('Person involved', lookupLabel('employees', subjectId) || 'Selected employee');
                else add('Person involved', 'Not specified');
                add('Attachment / reference', payload.attachment_note || payload.attachment_reference);
                return rows.join('');
            }

            var labels = {
                leave_type: 'Leave type', leave_session: 'Leave duration', overtime_type: 'Overtime type', overtime_date: 'Overtime date', requested_overtime_hours: 'Requested OT hours', expected_start_time: 'Expected start', expected_end_time: 'Expected end', attendance_date: 'Correction date', correction_type: 'Correction type',
                requested_check_in: 'Requested check-in', requested_check_out: 'Requested check-out', requested_status: 'Requested status',
                overtime_hours: 'Overtime hours', document_type: 'Document type', payroll_month: 'Payroll month',
                profile_field: 'Profile field', profile_changes: 'Requested changes', correction_area: 'Correction area',
                current_value: 'Current value', requested_value: 'Requested value', work_mode: 'Work mode',
                contact_during_wfh: 'Contact during WFH', attachment_note: 'Attachment / reference', vacancies: 'Vacancies',
                hiring_type: 'Hiring type', employment_type: 'Employment type', required_by_date: 'Required by',
                experience_required: 'Experience required', skills_required: 'Skills required', exit_type: 'Exit type',
                requested_last_working_date: 'Requested last working day', replacement_required: 'Replacement required'
            };
            Object.keys(payload).forEach(function(k){
                if (k === 'submitted_from' || k === 'subject_user_id' || k === 'primary_subject_user_id' || k === 'assigned_to_user_id' || k === 'assigned_to_role_key') return;
                var value = payload[k];
                if (k === 'branch_id') return add('Branch', lookupLabel('branches', value) || (num(value) ? 'Selected branch' : ''));
                if (k === 'department_id') return add('Department', lookupLabel('departments', value) || (num(value) ? 'Selected department' : ''));
                if (k === 'designation_id') return add('Designation', lookupLabel('designations', value) || (num(value) ? 'Selected designation' : ''));
                if (value && typeof value === 'object' && !Array.isArray(value)) {
                    Object.keys(value).forEach(function(nestedKey){ add(humanizeValue(nestedKey), value[nestedKey]); });
                    return;
                }
                var displayValue = Array.isArray(value) ? value.join(', ') : value;
                if (['leave_type','leave_session','overtime_type','correction_type','requested_status','work_mode','hiring_type','employment_type','exit_type','replacement_required'].indexOf(k) !== -1) displayValue = humanizeValue(displayValue);
                add(labels[k] || humanizeValue(k), displayValue);
            });
            return rows.join('');
        }

        function requesterDetailsHtml(r) {
            var parts = [];
            function row(label, value) {
                var clean = String(value == null ? '' : value).trim();
                if (!clean) return;
                parts.push('<div class="rq-kv-cell"><span>'+esc(label)+'</span><strong>'+esc(clean)+'</strong></div>');
            }
            row('Name', r.display_name);
            row('Employee code', r.employee_code);
            row('Department', r.department_name);
            row('Role', r.designation_name);
            row('Status', displayStatusLabel(r));
            return parts.join('');
        }

        function selfNextStepHtml(r) {
            var copy = 'Your request has been submitted and is waiting for review. You will be contacted if more information is needed.';
            if (isHrCaseIntakeType(r.request_type)) {
                copy = 'Your request has been sent confidentially to HR for review. HR will contact you if more information is needed.';
                if (r.status === 'converted_to_hr_case' || r.converted_message) copy = 'HR has taken this concern into a confidential Employee Relations review. You will be contacted if further information or participation is required.';
            } else if (r.request_type === 'exit_request') {
                copy = 'Your resignation request has been submitted for Manager/HR intake. An Exit case will be created after it is taken into Exit Management.';
                if (r.status === 'converted_to_exit' || r.linked_record_id) copy = 'Your resignation request is now being handled by HR in Exit Management.';
            } else if (r.request_type === 'leave') {
                copy = 'Your leave request is waiting in Attendance Workbench. Approval will apply the leave policy, balance, paid leave / LOP treatment, and attendance result.';
                if (r.status === 'approved') copy = 'Your leave was approved and applied to attendance.';
                if (r.status === 'rejected') copy = 'Your leave request was reviewed and rejected.';
            } else if (r.request_type === 'overtime') {
                copy = 'Your overtime request is waiting for manager/HR authorization. Payable overtime is finalized only after actual attendance is verified.';
                if (r.status === 'approved') copy = 'Your overtime request is authorized. Attendance Workbench will reconcile actual attendance before payable OT is finalized.';
                if (r.status === 'rejected') copy = 'Your overtime request was reviewed and rejected.';
            } else if (isAttendanceCorrectionType(r.request_type)) {
                copy = 'Your attendance correction has been sent directly to Attendance Workbench for review.';
                if (r.status === 'approved') copy = 'Your attendance correction was approved and applied to attendance.';
                if (r.status === 'rejected') copy = 'Your attendance correction was reviewed and rejected. See the request note for the decision.';
                if (r.status === 'cancelled') copy = 'You withdrew this attendance correction request.';
            } else if (r.status === 'returned_for_information') {
                copy = 'More information is required before this request can continue. Review the latest note and update the request as instructed.';
            }
            return '<div class="rq-callout">'+icon('info')+'<div><strong>What happens next</strong><p>'+esc(copy)+'</p></div></div>';
        }

        function renderRequestDrawer(r) {
            els.drawerTitle.textContent = r.title || 'Request';
            els.drawerSubtitle.textContent = (r.request_code || '') + ' · ' + (r.request_type_label || labelType(r.request_type));
            var payloadHtml = submittedDetailsHtml(r);
            var lifecycleLink = '';
            if (!r.is_mine && (r.request_type === 'leave' || r.request_type === 'overtime')) {
                lifecycleLink += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle-open="attendance_workbench" data-request-id="'+num(r.id)+'" data-workbench-tab="'+esc(r.request_type)+'">Open Attendance Workbench</button>';
            } else if (!r.is_mine && isAttendanceCorrectionType(r.request_type) && r.linked_record_id) {
                lifecycleLink += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle-open="attendance_correction" data-record-id="'+num(r.linked_record_id)+'">Open Attendance Workbench</button>';
            } else if (r.request_type === 'exit_request' && r.linked_record_id && String(r.linked_module || '') === 'exit_management_v2' && !r.is_mine) {
                lifecycleLink += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle-open="exit_v2_case" data-record-id="'+num(r.linked_record_id)+'">Open Exit Case</button>';
            } else if (r.request_type === 'exit_request' && r.linked_record_id && String(r.linked_module || '') !== 'exit_management_v2') {
                lifecycleLink += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle-open="exit_case" data-record-id="'+num(r.linked_record_id)+'">Open Exit Case</button>';
            } else if (!r.is_mine && isHrCaseIntakeType(r.request_type) && r.linked_record_id && ['hr_cases','employee_relations_v2'].indexOf(String(r.linked_module || '')) !== -1) {
                lifecycleLink += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle-open="'+(String(r.linked_module||'')==='employee_relations_v2'?'er_v2_case':'hr_case')+'" data-record-id="'+num(r.linked_record_id)+'">Open Employee Relations</button>';
            } else if (r.request_type === 'hiring_request' && r.linked_record_id) {
                lifecycleLink += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle-open="hiring_request">Open in Recruitment</button>';
            }
            if (!r.is_mine && r.request_type === 'exit_request' && num(r.hr_case_id)) {
                lifecycleLink += '<button type="button" class="rq-btn" data-rq-lifecycle-open="'+(String(r.hr_case_module||'')==='employee_relations_v2'?'er_v2_case':'hr_case')+'" data-record-id="'+num(r.hr_case_id)+'">Open Employee Relations</button>';
            }
            var canReviewRow = !!r.can_review && r.request_type !== 'exit_request' && !isHrCaseIntakeType(r.request_type) && !isAttendanceWorkbenchType(r.request_type);
            var canConvert = !!r.can_convert_to_exit;
            var canConvertHr = !!r.can_convert_to_hr_case;
            var canOpenErFromExit = !!r.can_open_er_from_exit_request;
            var canReturn = !!r.can_return_for_information;
            var canCancelMine = !!r.is_mine && ['pending','under_intake_review','returned_for_information'].indexOf(r.status) !== -1 && (!r.linked_record_id || isAttendanceCorrectionType(r.request_type));
            var convertedNote = r.converted_message ? '<div class="rq-callout">'+icon('info')+'<div><p>'+esc(r.converted_message)+(r.linked_record_id && !r.is_mine ? ' Linked case is available from this request.' : '')+'</p></div></div>' : '';
            var actionHtml = lifecycleLink
                +(canConvert?'<button class="rq-btn rq-btn-primary" data-rq-review="convert_to_exit" data-id="'+num(r.id)+'">Take into Exit Management</button>':'')
                +(canConvertHr?'<button class="rq-btn rq-btn-primary" data-rq-review="convert_to_hr_case" data-id="'+num(r.id)+'">Take into Employee Relations</button>':'')
                +(canOpenErFromExit?'<button class="rq-btn" data-rq-review="open_er_from_exit_request" data-id="'+num(r.id)+'">'+(num(r.cancelled_hr_case_id)?'Open replacement ER Case':'Open Employee Relations Case')+'</button>':'')
                +(canReturn?'<button class="rq-btn" data-rq-review="return_for_information" data-id="'+num(r.id)+'">Return for Information</button>':'')
                +(canReviewRow?'<button class="rq-btn rq-btn-primary" data-rq-review="approve" data-id="'+num(r.id)+'">Approve</button><button class="rq-btn rq-btn-danger" data-rq-review="reject" data-id="'+num(r.id)+'">Reject</button>':'')
                +(canCancelMine?'<button class="rq-btn rq-btn-danger" data-rq-review="cancel" data-id="'+num(r.id)+'">Withdraw Request</button>':'');

            var typeIcon = (typeMeta[r.request_type] && typeMeta[r.request_type].icon) || 'message-square';
            var hero = '<div class="rq-request-hero"><span class="rq-mini-icon">'+icon(typeIcon)+'</span><div class="rq-grow"><h3>'+esc(r.request_type_label || labelType(r.request_type))+'</h3><div class="rq-chips"><span class="rq-badge rq-badge-'+esc(r.status || 'pending')+'">'+esc(displayStatusLabel(r))+'</span>'+(r.assignment_label && !r.is_mine ? '<span class="rq-badge rq-badge-route">'+esc(r.assignment_label)+'</span>' : '')+'</div><small>'+esc(r.created_label ? 'Submitted ' + r.created_label : '')+'</small></div></div>';
            var requesterSection = fsec(r.is_mine ? 'Your request' : 'Requester', r.is_mine ? 'Details of the request you submitted.' : 'Who raised this request.', '<div class="rq-kv-grid">'+requesterDetailsHtml(r)+'</div>'+convertedNote);
            var routingSection = r.is_mine
                ? fsec('What happens next', 'Where this request is now.', selfNextStepHtml(r))
                : fsec('Routing', 'Who is assigned to review it.', '<div class="rq-kv-grid"><div class="rq-kv-cell"><span>Assigned to</span><strong>'+esc(r.assignment_label || 'HR Queue')+'</strong></div><div class="rq-kv-cell"><span>Reviewer</span><strong>'+esc(r.assigned_to_name || (r.assigned_to_role_key ? humanizeValue(r.assigned_to_role_key) : 'Queue'))+'</strong></div></div>');
            var descriptionSection = fsec('Description', 'What was asked, in the requester’s words.', '<p>'+esc(r.description || '—')+'</p>');
            var detailsSection = fsec('Submitted details', 'Information specific to this request type.', payloadHtml ? '<div class="rq-kv-grid">'+payloadHtml+'</div>' : '<p class="rq-empty-note">No additional details were submitted.</p>');
            els.drawerBody.innerHTML = hero+requesterSection+routingSection+descriptionSection+detailsSection;
            if (els.drawerFoot) els.drawerFoot.innerHTML = actionHtml || '<span class="rq-help">No actions are available for your role on this request.</span>';
            els.drawer.classList.add('open'); els.drawer.setAttribute('aria-hidden','false'); renderLucide();
        }

        function openDrawer(id) {
            var r = state.rows.find(function(row){ return num(row.id) === num(id); });
            if (!r) return;
            var payload = r.payload || {};
            var needsEmployeeLookup = isHrCaseIntakeType(r.request_type) && num(payload.subject_user_id || payload.primary_subject_user_id) > 0;
            var needsOrgLookup = !!(num(payload.branch_id) || num(payload.department_id) || num(payload.designation_id));
            if (!state.lookupsLoaded && (needsEmployeeLookup || needsOrgLookup)) {
                els.drawerTitle.textContent = r.title || 'Request';
                els.drawerSubtitle.textContent = (r.request_code || '') + ' · ' + (r.request_type_label || labelType(r.request_type));
                els.drawerBody.innerHTML = (typeof window.hrmsLoadingHtml === 'function') ? window.hrmsLoadingHtml('inline', 'Loading request details') : '<div class="rq-empty">Loading request details…</div>';
                if (els.drawerFoot) els.drawerFoot.innerHTML = '';
                els.drawer.classList.add('open'); els.drawer.setAttribute('aria-hidden','false');
                loadLookupsIfNeeded().then(function(){ renderRequestDrawer(r); });
                return;
            }
            renderRequestDrawer(r);
        }

        function closeDrawer() { if (document.activeElement && els.drawer.contains(document.activeElement)) document.activeElement.blur(); els.drawer.classList.remove('open'); els.drawer.setAttribute('aria-hidden','true'); }
        function openReview(id, action) {
            var r = state.rows.find(function(row){return num(row.id)===num(id);});
            if (!r) return;
            var titles = {
                approve: 'Approve Request',
                reject: 'Reject Request',
                cancel: 'Withdraw Request',
                convert_to_exit: 'Take into Exit Management',
                convert_to_hr_case: 'Take into Employee Relations',
                open_er_from_exit_request: 'Open Employee Relations Case',
                return_for_information: 'Return for Information'
            };
            var subs = {
                convert_to_exit: 'Creates an Exit case for review. This is not resignation approval.',
                convert_to_hr_case: 'Creates a governed Employee Relations case from this intake request. This is an intake handoff, not a finding or disciplinary decision.',
                open_er_from_exit_request: 'Opens a separate confidential Employee Relations case. The resignation Request and any Exit case continue independently.',
                return_for_information: 'Ask the employee for more information before conversion.',
                cancel: 'Withdraw this request while it is still in intake. HR will stop processing this intake unless it has already moved into a governed downstream workflow.'
            };
            els.modal.classList.add('open');
            els.modal.setAttribute('aria-hidden','false');
            els.modal.querySelector('[data-rq-review-id]').value = id;
            els.modal.querySelector('[data-rq-review-action]').value = action;
            els.modal.querySelector('[data-rq-review-title]').textContent = titles[action] || (action.charAt(0).toUpperCase()+action.slice(1)+' Request');
            els.modal.querySelector('[data-rq-review-subtitle]').textContent = subs[action] || (r.title || '');
            var submitBtn = els.modal.querySelector('[data-rq-review-submit]');
            if (submitBtn) submitBtn.classList.toggle('rq-btn-danger', ['reject', 'cancel'].indexOf(action) !== -1);
            var erReferral = action === 'open_er_from_exit_request';
            if (els.erReferralFields) els.erReferralFields.hidden = !erReferral;
            if (els.erCaseType) els.erCaseType.value = 'workplace_environment';
            var noteField = els.modal.querySelector('[data-rq-review-note]');
            if (noteField) {
                noteField.value = '';
                noteField.required = erReferral;
                noteField.placeholder = erReferral ? 'Confidential HR intake note. Do not copy this into the Exit reason.' : 'Add a short note for audit trail';
            }
            if (els.reviewNoteLabel) els.reviewNoteLabel.textContent = erReferral ? 'Confidential HR intake note' : 'Note';
        }
        function closeReview() { if (document.activeElement && els.modal.contains(document.activeElement)) document.activeElement.blur(); els.modal.classList.remove('open'); els.modal.setAttribute('aria-hidden','true'); }

        function openLifecycle(type, recordId, requestId, workbenchTab) {
            if (type === 'exit_v2_case') {
                if (recordId && window.sessionStorage) window.sessionStorage.setItem('hrmsExitV2OpenCaseId', String(recordId));
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
                    window.HRMS_ADMIN.navigate('exit-management-v2');
                } else {
                    window.location.hash = 'exit-management-v2';
                }
                return;
            }
            if (type === 'exit_case') {
                // Exit Management V1 was retired; legacy case links open the single Exit workspace.
                window.location.hash = 'exit-management-v2';
                return;
            }
            if (type === 'exit_request') {
                // The My Exit page was part of V1. The request stays visible here.
                return;
            }
            if (type === 'er_v2_case') {
                if (recordId && window.sessionStorage) window.sessionStorage.setItem('hrmsErV2OpenCaseId', String(recordId));
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
                    window.HRMS_ADMIN.navigate('employee-relations-v2');
                } else {
                    window.location.hash = 'employee-relations-v2';
                }
                return;
            }
            if (type === 'hr_case') {
                if (recordId && window.sessionStorage) {
                    window.sessionStorage.setItem('hrms.hrCases.openCaseId', String(recordId));
                }
                window.location.hash = 'hr-cases-cases';
                return;
            }
            if (type === 'attendance_workbench') {
                var wbQuery = { request_id: requestId || null, tab: workbenchTab || null };
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
                    window.HRMS_ADMIN.navigate('attendance-workbench', wbQuery);
                } else {
                    var wbUrl = new URL(window.location.href);
                    if (requestId) wbUrl.searchParams.set('request_id', String(requestId));
                    if (workbenchTab) wbUrl.searchParams.set('tab', String(workbenchTab));
                    wbUrl.hash = 'attendance-workbench';
                    window.location.href = wbUrl.toString();
                }
                return;
            }
            if (type === 'attendance_correction') {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
                    window.HRMS_ADMIN.navigate('attendance-workbench', { correction_id: recordId || null, tab: 'attendance' });
                } else {
                    var url = new URL(window.location.href);
                    if (recordId) url.searchParams.set('correction_id', String(recordId));
                    url.searchParams.set('tab', 'attendance');
                    url.hash = 'attendance-workbench';
                    window.location.href = url.toString();
                }
                return;
            }
            window.location.hash = 'recruitment-hiring-jobs';
        }

        root.addEventListener('click', function(e){
            var summary = e.target.closest('[data-rq-summary-key]'); if (summary) { state.summary = state.summary === summary.dataset.rqSummaryKey ? 'all' : summary.dataset.rqSummaryKey; renderAll(); return; }
            var tab = e.target.closest('[data-rq-tab]'); if (tab) {
                state.tab = tab.dataset.rqTab;
                els.tabs.forEach(function(t){t.classList.toggle('active', t===tab);});
                renderList();
                if (state.tab === 'create') { syncRouteFields(); loadLookupsIfNeeded(); }
                return;
            }
            var typeBtn = e.target.closest('[data-rq-type-key]'); if (typeBtn) { setType(typeBtn.dataset.rqTypeKey); return; }
            if (e.target.closest('[data-rq-refresh]')) {
                load();
                return;
            }
            if (e.target.closest('[data-rq-create-open]')) { state.tab='create'; els.tabs.forEach(function(t){t.classList.toggle('active', t.dataset.rqTab==='create');}); renderList(); syncRouteFields(); loadLookupsIfNeeded(); if (els.createPanel) els.createPanel.scrollIntoView({behavior:'smooth', block:'nearest'}); return; }
            if (e.target.closest('[data-rq-clear]')) { state.search='';state.type='';state.status='';els.search.value='';els.type.value='';els.status.value='';load(); return; }
            var review = e.target.closest('[data-rq-review]'); if (review) { e.stopPropagation(); openReview(review.dataset.id, review.dataset.rqReview); return; }
            var lifecycle = e.target.closest('[data-rq-lifecycle], [data-rq-lifecycle-open]'); if (lifecycle) { e.stopPropagation(); openLifecycle(
                    lifecycle.getAttribute('data-rq-lifecycle') || lifecycle.getAttribute('data-rq-lifecycle-open'),
                    num(lifecycle.getAttribute('data-record-id')),
                    num(lifecycle.getAttribute('data-request-id')),
                    lifecycle.getAttribute('data-workbench-tab') || ''
                ); return; }
            var row = e.target.closest('[data-rq-open]'); if (row) { openDrawer(row.dataset.rqOpen); return; }
            if (e.target.closest('[data-rq-close]')) closeDrawer();
            if (e.target.closest('[data-rq-review-close]')) closeReview();
            if (e.target.closest('[data-rq-reset]')) { els.form.reset(); setType(state.currentType); syncRouteFields(); }
        });

        ['input','change'].forEach(function(evt){
            els.search.addEventListener(evt, function(){ state.search = els.search.value.trim(); renderList(); });
            els.type.addEventListener(evt, function(){ state.type = els.type.value; renderList(); });
            els.status.addEventListener(evt, function(){ state.status = els.status.value; renderList(); });
        });

        if (els.typeSearch) {
            els.typeSearch.addEventListener('input', function(){ renderTypePicker(); });
        }

        if (els.routeTarget) {
            els.routeTarget.addEventListener('change', syncRouteFields);
        }
        var overtimeTypeField = root.querySelector('[data-rq-field="overtime_type"]');
        if (overtimeTypeField) {
            overtimeTypeField.addEventListener('change', function(){ setType(state.currentType); });
        }
        var leaveSessionField = root.querySelector('[data-leave-session]');
        if (leaveSessionField) {
            leaveSessionField.addEventListener('change', function(){ setType(state.currentType); });
        }
        var leaveFromField = root.querySelector('[data-rq-field="from_date"]');
        if (leaveFromField) {
            leaveFromField.addEventListener('change', function(){
                var session = root.querySelector('[data-leave-session]');
                var toInput = root.querySelector('[data-rq-field="to_date"]');
                if (session && toInput && (session.value === 'first_half' || session.value === 'second_half') && leaveFromField.value) {
                    toInput.value = leaveFromField.value;
                }
            });
        }

        els.form.addEventListener('submit', function(e){
            e.preventDefault();
            var btn = root.querySelector('[data-rq-submit]');
            var payload = readCreatePayload();
            if (!payload.description && payload.request_type !== 'hiring_request') { toast('Please enter request details.', 'error'); return; }
            if (payload.request_type === 'overtime' && !payload.overtime_date) { toast('Please select the overtime date.', 'error'); return; }
            if (payload.request_type === 'overtime' && payload.overtime_type === 'hourly' && (!payload.requested_overtime_hours || parseFloat(payload.requested_overtime_hours) <= 0)) { toast('Enter requested overtime hours.', 'error'); return; }
            if (payload.request_type === 'attendance_correction' && !payload.attendance_date) { toast('Please select the correction date.', 'error'); return; }
            if (payload.request_type === 'attendance_correction' && payload.correction_type === 'missed_check_in' && !payload.requested_check_in) { toast('Enter the requested check-in time.', 'error'); return; }
            if (payload.request_type === 'attendance_correction' && payload.correction_type === 'missed_check_out' && !payload.requested_check_out) { toast('Enter the requested check-out time.', 'error'); return; }
            if (payload.request_type === 'attendance_correction' && payload.correction_type === 'wrong_time' && !payload.requested_check_in && !payload.requested_check_out) { toast('Enter at least one corrected time.', 'error'); return; }
            if (payload.request_type === 'attendance_correction' && payload.correction_type === 'status_change' && !payload.requested_status) { toast('Select the requested attendance status.', 'error'); return; }
            if (payload.request_type === 'exit_request' && !payload.requested_last_working_date) { toast('Please select the requested last working day.', 'error'); return; }
            if (payload.assigned_to_type === 'specific_hr' && !payload.assigned_to_user_id) { toast('Please select the HR reviewer.', 'error'); return; }
            btn.disabled = true; btn.textContent = 'Submitting...';
            request(endpoints.store || '', payload).then(function(json){ toast(json.message || 'Request submitted.', 'success'); els.form.reset(); setType(state.currentType); syncRouteFields(); state.tab='inbox'; els.tabs.forEach(function(t){t.classList.toggle('active', t.dataset.rqTab==='inbox');}); return load(); }).catch(function(err){ toast(err.message || 'Unable to submit.', 'error'); }).finally(function(){ btn.disabled=false; btn.textContent='Submit Request'; });
        });

        els.reviewForm.addEventListener('submit', function(e){
            e.preventDefault();
            var id = els.modal.querySelector('[data-rq-review-id]').value;
            var action = els.modal.querySelector('[data-rq-review-action]').value;
            var note = els.modal.querySelector('[data-rq-review-note]').value || '';
            var url = action === 'cancel' ? endpoints.cancel
                : (action === 'approve' ? endpoints.approve
                : (action === 'reject' ? endpoints.reject
                : (action === 'convert_to_exit' ? endpoints.convert_to_exit
                : (action === 'convert_to_hr_case' ? endpoints.convert_to_hr_case
                : (action === 'open_er_from_exit_request' ? endpoints.open_er_from_exit_request
                : (action === 'return_for_information' ? endpoints.return_for_information : ''))))));
            if (action === 'open_er_from_exit_request' && !note.trim()) { toast('Add a short confidential HR intake note.', 'error'); return; }
            var reviewPayload = { id:id, request_id:id, note:note, admin_note:note };
            if (action === 'open_er_from_exit_request') reviewPayload.case_type_key = els.erCaseType ? els.erCaseType.value : 'workplace_environment';
            request(url || '', reviewPayload).then(function(json){ toast(json.message || 'Updated.', 'success'); closeReview(); closeDrawer(); return load(); }).catch(function(err){ toast(err.message || 'Unable to update.', 'error'); });
        });

        root.addEventListener('keydown', function(e){
            if (e.key !== 'Enter' && e.key !== ' ') return;
            var row = e.target.closest ? e.target.closest('tr[data-rq-open]') : null;
            if (!row || e.target !== row) return;
            e.preventDefault();
            openDrawer(row.dataset.rqOpen);
        });
        if (window.__rqEscHandler) document.removeEventListener('keydown', window.__rqEscHandler);
        window.__rqEscHandler = function(e){
            if (e.key !== 'Escape' || !document.body.contains(root)) return;
            if (els.modal.classList.contains('open')) { closeReview(); return; }
            if (els.drawer.classList.contains('open')) closeDrawer();
        };
        document.addEventListener('keydown', window.__rqEscHandler);

        renderTypeOptions(); renderTypePicker(); setType('leave'); syncRouteFields(); renderAll();
        var noticeRequestId = 0;
        try {
            noticeRequestId = parseInt(new URLSearchParams(window.location.search || '').get('request_id') || '0', 10) || 0;
        } catch (noticeErr) {
            noticeRequestId = 0;
        }
        if (noticeRequestId) openDrawer(noticeRequestId);
    })();
    </script>
</section>
