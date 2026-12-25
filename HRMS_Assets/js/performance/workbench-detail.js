(function (window, document) {
    'use strict';

    var P = window.HRMSPerformance;
    var root = document.querySelector('[data-performance-v1][data-initial-section="workbench-detail"]');
    if (!P || !root || root.dataset.pageReady === '1') return;
    root.dataset.pageReady = '1';

    var page = {tab: 'overview', item: null, canManageOutcomes: false};

    function parsed(value) {
        if (!value) return {};
        if (typeof value === 'object') return value;
        try { return JSON.parse(value) || {}; } catch (error) { return {}; }
    }

    function typeLabel(type) {
        return ({increment: 'Salary Increment', promotion: 'Promotion', promotion_increment: 'Promotion + Increment', bonus: 'Bonus / Reward', role_change: 'Role / Designation Change', training: 'Learning / Development Plan', pip: 'Performance Improvement Plan', recognition: 'Reward / Recognition', confirm_probation: 'Confirm Probation', extend_probation: 'Extend Probation', do_not_confirm: 'Do Not Confirm', contract_renewal: 'Contract Renewal', contract_non_renewal: 'Contract Non-renewal', no_action: 'No Action'})[type] || P.label(type);
    }

    function isSalaryType(type) {
        return type === 'increment' || type === 'promotion_increment';
    }

    function executionBlocker(outcome, recommendationType) {
        if (!isSalaryType(recommendationType) || String(outcome.execution_status || '') === 'completed') return null;
        if (!String(outcome.effective_date || '').trim()) return {
            type: 'date', title: 'Approved effective date is missing',
            message: 'This approved record has no effective date. A salary revision cannot be executed until an authorized, audited correction is recorded.'
        };
        var preview = outcome.salary_execution_preview || {};
        if (preview.ready) return null;
        if (String(preview.salary_status || '') === 'missing') return {
            type: 'salary', title: 'Salary structure needs attention',
            message: String(preview.message || 'An active salary structure covering the approved date is required.')
        };
        return {type: 'review', title: 'Execution prerequisites are not ready',
            message: String(preview.message || 'Review the approved date and salary history before executing.')};
    }
    function executionChecklist(outcome, recommendationType, blocker) {
        if (!isSalaryType(recommendationType)) return '';
        var preview = outcome.salary_execution_preview || {};
        var hasDate = !!String(outcome.effective_date || '').trim();
        var salaryStatus = String(preview.salary_status || (outcome.compensation_readiness || {}).salary_status || 'unknown');
        var hasSalary = salaryStatus === 'active';
        var steps = [
            ['Approved effective date', hasDate ? outcome.effective_date : 'Not recorded', hasDate],
            ['Salary structure for that date', hasDate ? (hasSalary ? 'Available' : salaryStatus === 'missing' ? 'Not ready' : 'Needs verification') : 'Check after date correction', hasDate && hasSalary],
            ['Execution readiness', preview.ready ? 'Ready to apply' : (blocker ? blocker.title : 'Not yet confirmed'), !!preview.ready]
        ];
        return '<div class="pv-work-checklist">' + steps.map(function(step){ return '<div><span class="' + (step[2] ? 'is-done' : 'is-pending') + '">' + P.icon(step[2] ? 'check' : 'circle-alert') + '</span><div><strong>' + P.esc(step[0]) + '</strong><small>' + P.esc(step[1]) + '</small></div></div>'; }).join('') + '</div>';
    }

    function details(rows) {
        return '<div class="pv-detail-list">' + rows.filter(function (row) {
            return row[1] !== undefined && row[1] !== null && String(row[1]) !== '';
        }).map(function (row) {
            return '<div class="pv-detail-row"><span>' + P.esc(row[0]) + '</span><strong>' + P.esc(row[1]) + '</strong></div>';
        }).join('') + '</div>';
    }

    function stats(rows) {
        return '<div class="pv-detail-stat-grid">' + rows.map(function (row) {
            return '<section class="pv-detail-stat"><span>' + P.esc(row[0]) + '</span><strong>' + P.esc(row[1]) + '</strong><small>' + P.esc(row[2] || '') + '</small></section>';
        }).join('') + '</div>';
    }

    function money(value) {
        return P.money ? P.money(value) : (value == null ? '—' : String(value));
    }

    function readinessPanel(source, options) {
        options = options || {};
        var ready = source.compensation_readiness || {};
        var salaryStatus = String(ready.salary_status || 'missing');
        var bankStatus = String(ready.bank_status || 'missing');
        var exec = String(ready.compensation_execution || (salaryStatus === 'active' ? 'ready' : 'blocked'));
        var pay = String(ready.payroll_payment || 'needs_bank_account');
        var monthly = ready.monthly_ctc != null ? ready.monthly_ctc : ready.current_monthly_ctc;
        var annual = ready.annual_ctc != null ? ready.annual_ctc : ready.current_annual_ctc;
        var employeeId = Number((page.item.recommendation || page.item.outcome || {}).employee_id || 0);
        var setupUrl = ready.setup_salary_url || ('#salary-structure?user_id=' + employeeId);
        var bankUrl = '#employee-details?id=' + employeeId + '&tab=bank';
        var badge = options.executed ? 'Executed' : (exec === 'ready' ? 'Compensation Ready' : 'Compensation Blocked');
        var bankLabel = bankStatus === 'verified' ? 'Verified' : (bankStatus === 'pending' || bankStatus === 'linked' ? P.label(bankStatus) : 'Missing');
        if (ready.bank_label && bankStatus !== 'missing') {
            bankLabel = String(ready.bank_label);
        }
        return '<section class="pv-card"><div class="pv-card-head"><h3>Compensation Readiness</h3>' +
            P.chip(badge, exec === 'ready' || options.executed ? 'good' : 'bad') +
            '</div><div class="pv-card-body"><div class="pv-ready-grid">' +
            '<div class="pv-ready-row"><span>Salary structure</span><strong>' + P.esc(salaryStatus === 'active' ? 'Active' : 'MISSING') + '</strong></div>' +
            '<div class="pv-ready-row"><span>Current monthly CTC</span><strong>' + P.esc(salaryStatus === 'active' ? money(monthly) : 'Not configured') + '</strong></div>' +
            '<div class="pv-ready-row"><span>Current annual CTC</span><strong>' + P.esc(salaryStatus === 'active' && annual != null ? money(annual) : '—') + '</strong></div>' +
            '<div class="pv-ready-row"><span>Bank account</span><strong>' + P.esc(bankLabel) + '</strong></div>' +
            '<div class="pv-ready-row"><span>Compensation execution</span><strong>' + P.esc(options.executed ? 'Completed' : (exec === 'ready' ? 'Ready' : 'Blocked')) + '</strong></div>' +
            '<div class="pv-ready-row"><span>Payroll payment</span><strong>' + P.esc(pay === 'ready' ? 'Ready' : (String(pay).indexOf('bank') >= 0 ? 'Needs bank account' : P.label(pay))) + '</strong></div>' +
            '</div>' +
            (!options.executed && salaryStatus !== 'active' && String(source.effective_date || '').trim() ? '<div class="pv-notice">A salary structure must cover the approved effective date before execution.</div><div class="pv-ready-actions"><a class="pv-btn" href="' + P.esc(setupUrl) + '" data-pv-setup-salary>Open Salary Setup</a></div>' : '') +
            (salaryStatus === 'active' && bankStatus === 'missing' ? '<div class="pv-notice" style="margin-top:10px">Compensation revision is allowed. Payroll disbursement needs a bank account.</div><div class="pv-ready-actions"><a class="pv-btn" href="' + P.esc(bankUrl) + '">Open Bank Details</a></div>' : '') +
            '</div></section>';
    }

    function executionAuditBlock(summary) {
        if (!summary || !summary.available) return '';
        return '<section class="pv-card"><div class="pv-card-head"><h3>Salary Revision Result</h3>' + P.chip('Completed', 'good') + '</div><div class="pv-card-body">' + details([
            ['Previous monthly CTC', money(summary.previous_monthly_ctc)],
            ['Approved %', summary.approved_percentage != null ? (Number(summary.approved_percentage).toFixed(2) + '%') : '—'],
            ['Increase amount', money(summary.increase_amount)],
            ['New monthly CTC', money(summary.new_monthly_ctc)],
            ['New annual CTC', money(summary.new_annual_ctc)],
            ['Effective date', summary.effective_date || '—'],
            ['Salary structure / revision ID', summary.salary_structure_id ? ('#' + summary.salary_structure_id) : '—']
        ]) + '</div></section>';
    }

    function timeline(item) {
        var outcome = item.outcome || {};
        var recommendation = item.recommendation || {};
        var events = [
            ['Manager recommendation', recommendation.created_at || recommendation.updated_at, recommendation.manager_name || 'Manager'],
            ['Authorized decision', outcome.decided_at, outcome.decided_by_name || P.label(outcome.decision)],
            ['Execution completed', outcome.execution_completed_at, outcome.execution_completed_by_name || 'Authorized user']
        ];
        return '<div class="pv-detail-history">' + events.filter(function (event) { return event[1]; }).map(function (event) {
            return '<div><time>' + P.esc(event[1]) + '</time><span><strong>' + P.esc(event[0]) + '</strong><small>' + P.esc(event[2]) + '</small></span></div>';
        }).join('') + '</div>';
    }

    function findItem(data) {
        var kind = String(root.dataset.initialDetailKind || '');
        var id = Number(root.dataset.initialDetailId || 0);
        var recommendations = data.recommendations || [];
        var outcomes = data.outcomes || data.rows || [];
        if (kind === 'recommendation') {
            var recommendation = recommendations.find(function (row) { return Number(row.id) === id; });
            var previous = outcomes.filter(function (row) { return Number(row.recommendation_id) === id; }).sort(function (left, right) { return Number(right.id) - Number(left.id); })[0] || null;
            return recommendation ? {kind: kind, recommendation: recommendation, outcome: previous} : null;
        }
        var outcome = outcomes.find(function (row) { return Number(row.id) === id; });
        if (!outcome) return null;
        return {kind: 'outcome', outcome: outcome, recommendation: recommendations.find(function (row) { return Number(row.id) === Number(outcome.recommendation_id || 0); }) || outcome};
    }

    function renderBody(context) {
        var item = page.item;
        var recommendation = item.recommendation || {};
        var outcome = item.outcome || {};
        var type = recommendation.recommendation_type || outcome.outcome_type;
        var decision = item.kind === 'recommendation' && !item.outcome ? 'pending' : String(outcome.decision || 'pending');
        var execution = item.outcome ? String(outcome.execution_status || 'not_started') : 'not_started';
        var body = '';
        var readinessSource = outcome.id ? outcome : recommendation;

        if (page.tab === 'overview') {
            body = stats([
                ['Source Appraisal', recommendation.appraisal_name || recommendation.appraisal_framework_name_snapshot || 'Appraisal', 'Evaluation ' + (recommendation.evaluation_from || '—') + ' to ' + (recommendation.evaluation_to || '—')],
                ['Final Score', recommendation.appraisal_score_snapshot == null ? 'Not recorded' : Number(recommendation.appraisal_score_snapshot).toFixed(2), recommendation.performance_band_snapshot || 'Result'],
                ['Recommendation', typeLabel(type), recommendation.recommended_value || 'No value'],
                ['Decision', P.label(decision), outcome.decided_at || 'Waiting for HR/Admin'],
                ['Execution', P.label(execution), outcome.execution_completed_at || 'Separate from approval']
            ]) + '<div class="pv-notice">System guidance, manager recommendation, authorized decision and execution are separate. Approval never changes Payroll by itself; an approved salary increment is applied only from the explicit Execution action.</div>' +
                (isSalaryType(type) ? readinessPanel(readinessSource, {executed: execution === 'completed'}) : '');
        } else if (page.tab === 'performance') {
            body = '<section class="pv-card"><div class="pv-card-head"><h3>Source Appraisal</h3></div><div class="pv-card-body">' + details([
                ['Appraisal', recommendation.appraisal_name || recommendation.appraisal_framework_name_snapshot || 'Appraisal'],
                ['Evaluation from', recommendation.evaluation_from || '—'], ['Evaluation to', recommendation.evaluation_to || '—'],
                ['Final score', recommendation.appraisal_score_snapshot == null ? '—' : recommendation.appraisal_score_snapshot], ['Rating', recommendation.performance_band_snapshot || 'Not recorded']
            ]) + '</div></section>';
        } else if (page.tab === 'recommendation') {
            var proposal = parsed(recommendation.details_json);
            body = '<section class="pv-card"><div class="pv-card-head"><h3>Manager Recommendation</h3>' + P.chip(recommendation.recommendation_status || recommendation.status || 'recommended', P.tone(recommendation.recommendation_status || recommendation.status)) + '</div><div class="pv-card-body">' + details([
                ['Type', typeLabel(type)], ['Recommended value', recommendation.recommended_value || 'Not specified'], ['Effective date', recommendation.effective_date || 'Not specified'],
                ['Recommended by', recommendation.manager_name || 'Manager'], ['Reason', recommendation.comments || recommendation.recommendation_comments || 'No reason recorded'],
                ['Proposed designation', proposal.proposed_designation], ['Increase', proposal.increase_percentage || proposal.increase_amount], ['Duration', proposal.duration], ['Development area', proposal.development_area]
            ]) + '</div></section>' + (isSalaryType(type) ? readinessPanel(recommendation) : '');
        } else if (page.tab === 'decision') {
            body = '<section class="pv-card"><div class="pv-card-head"><h3>Authorized Decision</h3>' + P.chip(decision, P.tone(decision)) + '</div><div class="pv-card-body">' + details([
                ['Status', P.label(decision)], ['Approved / modified value', outcome.approved_value || 'Not recorded'], ['Effective date', outcome.effective_date || 'Not recorded'],
                ['Decided by', outcome.decided_by_name || 'Not decided'], ['Decided at', outcome.decided_at || '—'], ['Decision note', outcome.comments || 'No decision note recorded']
            ]) + (item.kind === 'recommendation' && context.state.canManageWorkbench ? '<div class="pv-actions"><button class="pv-btn primary" data-detail-decide>Review Decision</button></div>' : '') + '</div></section>';
        } else if (page.tab === 'execution') {
            var supportedExecution = /^(increment|promotion_increment|promotion|role_change|confirm_probation|pip|training|recognition|no_action)$/.test(String(type || ''));
            var executable = supportedExecution && item.outcome && context.state.canManageWorkbench && /^(approved|modified)$/.test(decision) && execution !== 'completed';
            var preview = outcome.salary_execution_preview || {};
            var summary = outcome.salary_execution_summary || {};
            var completed = execution === 'completed';
            var salaryReady = !isSalaryType(type) || !!preview.ready;
            var executionRows = [
                ['Approved action', typeLabel(type)], ['Approved value', outcome.approved_value || 'Not recorded'], ['Effective date', outcome.effective_date || 'Not recorded'],
                ['Execution status', P.label(execution)], ['Completed by', outcome.execution_completed_by_name || 'Not completed'], ['Completed at', outcome.execution_completed_at || '—']
            ];
            if (completed && summary.available) {
                executionRows.push(['Execution note', summary.execution_note || outcome.execution_notes || 'Salary revision completed.']);
            } else if (completed) {
                executionRows.push(['Execution note', outcome.execution_notes || 'Salary revision completed.']);
            } else if (isSalaryType(type) && preview.ready) {
                executionRows.splice(3, 0,
                    ['Current monthly CTC', money(preview.current_monthly_ctc)],
                    ['Increase amount', money(preview.increase_amount)],
                    ['Proposed monthly CTC', money(preview.new_monthly_ctc)]
                );
            }
            var executionNotice = '';
            if (completed) {
                executionNotice = isSalaryType(type)
                    ? 'Salary revision completed. Values below are taken from the salary structure that was created.'
                    : 'Execution recorded as complete.';
            } else if (isSalaryType(type)) {
                executionNotice = preview.ready
                    ? 'Applying this action creates a new effective-dated Payroll salary structure and closes the previous structure on the day before the approved effective date.'
                    : (preview.message || 'Salary revision is not ready to apply.');
            } else {
                executionNotice = !supportedExecution ? 'Execution integration is not yet available for this recommendation. HR must not mark it completed without the required downstream action.' : type === 'confirm_probation' ? 'Execution confirms a current probation employee in Employee Master and records the stage transition. Future effective dates must wait.' : /^(promotion|role_change)$/.test(type) ? 'Execution updates Employee Master placement using its governed assignment history.' : /^(pip|training)$/.test(type) ? 'Execution creates a Performance development action.' : 'The authorized action is recorded with an execution audit.';
            }
            var buttonLabel = isSalaryType(type) ? 'Apply Salary Revision' : 'Record Approved Action as Completed';
            body = (isSalaryType(type) ? readinessPanel(outcome, {executed: completed}) : '') +
                (completed && isSalaryType(type) ? executionAuditBlock(summary) : '') +
                '<section class="pv-card"><div class="pv-card-head"><h3>Execution</h3>' + P.chip(execution, P.tone(execution)) + '</div><div class="pv-card-body">' + details(executionRows) + '<div class="pv-notice">' + P.esc(executionNotice) + '</div>' +
                (executable && salaryReady ? '<button class="pv-btn primary" data-detail-complete>' + P.esc(buttonLabel) + '</button>' : '') +
                (executable && isSalaryType(type) && !salaryReady ? '<div class="pv-ready-actions"><a class="pv-btn primary" href="' + P.esc(preview.setup_salary_url || ('#salary-structure?user_id=' + Number(outcome.employee_id || 0))) + '">Setup Salary</a></div>' : '') +
                '</div></section>';
        } else {
            body = '<section class="pv-card"><div class="pv-card-head"><h3>History / Audit</h3></div><div class="pv-card-body">' + timeline(item) + '</div></section>';
        }

        var tabs = ['overview', 'performance', 'recommendation', 'decision', 'execution', 'history'];
        context.content.innerHTML = '<div class="pv-detail-page"><header class="pv-detail-page-head"><div><div class="pv-detail-back"><a class="pv-btn" href="#performance-workbench">' + P.icon('arrow-left') + ' Back</a></div><span class="pv-detail-eyebrow">HRMS / PERFORMANCE / WORKBENCH</span><h1>' + P.esc(recommendation.employee_name || outcome.employee_name || 'Employee') + '</h1><p>' + P.esc(typeLabel(type)) + '</p></div><div class="pv-actions">' + P.chip(decision, P.tone(decision)) + '</div></header><nav class="pv-detail-tabs">' +
            tabs.map(function (tab) { return '<button type="button" class="' + (page.tab === tab ? 'active' : '') + '" data-detail-tab="' + tab + '">' + P.esc(P.label(tab)) + '</button>'; }).join('') +
            '</nav>' + body + '</div>';
    }

    function renderActionView(context) {
        var item = page.item, recommendation = item.recommendation || {}, outcome = item.outcome || {};
        var type = String(recommendation.recommendation_type || outcome.outcome_type || '');
        var decision = String(outcome.decision || (recommendation.status && recommendation.status !== 'recommended' ? recommendation.status : 'pending'));
        var execution = String(outcome.execution_status || 'not_started');
        var pending = item.kind === 'recommendation' && !outcome.id && String(recommendation.status || 'recommended') === 'recommended';
        var approved = /^(approved|modified)$/.test(decision);
        var completed = execution === 'completed';
        var supported = /^(increment|promotion_increment|promotion|role_change|confirm_probation|pip|training|recognition|no_action)$/.test(type);
        var preview = outcome.salary_execution_preview || {};
        var canDecide = pending && page.canManageOutcomes;
        var canExecute = approved && !completed && supported && page.canManageOutcomes;
        var blocker = approved && !completed ? (!supported ? {
            type: 'unsupported', title: 'Manual follow-up required',
            message: 'There is no governed execution integration for this recommendation type. The system must not mark it completed without the downstream action.'
        } : executionBlocker(outcome, type)) : null;
        var executionReady = !isSalaryType(type) || (!blocker && !!preview.ready);
        var action = canDecide ? '<button class="pv-btn primary" type="button" data-detail-decide>Record authorized decision ' + P.icon('arrow-right') + '</button>' :
            canExecute && executionReady ? '<button class="pv-btn primary" type="button" data-detail-complete>' + P.esc(isSalaryType(type) ? 'Apply salary revision' : 'Execute approved action') + ' ' + P.icon('arrow-right') + '</button>' :
            canExecute && blocker && blocker.type === 'salary' ? '<a class="pv-btn primary" href="' + P.esc(preview.setup_salary_url || ('#salary-structure?user_id=' + Number(outcome.employee_id || 0))) + '" data-pv-setup-salary>Open Salary Setup</a>' : '';
        var stage = pending ? 'decision' : completed ? 'completed' : approved ? 'execution' : 'closed';
        var nextTitle = pending ? (page.canManageOutcomes ? 'Decision required' : 'Awaiting authorized decision') : completed ? 'Execution completed' : blocker ? blocker.title : approved ? (page.canManageOutcomes ? 'Ready for execution' : 'Awaiting execution') : 'Decision recorded';
        var nextText = pending ? (page.canManageOutcomes ? 'Review the manager proposal and record an authorized decision.' : 'The manager proposal is awaiting an authorized reviewer.') :
            completed ? 'The change has been executed and its audit record is available below.' :
            blocker ? blocker.message :
            approved ? (page.canManageOutcomes ? 'Approval is recorded. Execute the approved action separately once its prerequisites are verified.' : 'An authorized user must execute the decision before it takes effect.') :
            'This record has no outstanding execution step.';
        var proposal = parsed(recommendation.details_json);
        var source = String(recommendation.source_type || 'appraisal') === 'team_performance' ? 'Team Performance' : (recommendation.appraisal_name || recommendation.appraisal_framework_name_snapshot || 'Appraisal');
        var performance = recommendation.performance_score_snapshot != null ? Number(recommendation.performance_score_snapshot).toFixed(1) + '%' : recommendation.appraisal_score_snapshot != null ? Number(recommendation.appraisal_score_snapshot).toFixed(2) : 'No verified score';
        var decisionDetails = outcome.id ? details([
            ['Decision', P.label(decision)], ['Approved value', outcome.approved_value || 'Not recorded'], ['Effective date', outcome.effective_date || 'Not recorded'],
            ['Decided by', outcome.decided_by_name || 'Authorized reviewer'], ['Decision note', outcome.comments || 'No note recorded']
        ]) : '<p class="pv-muted">No authorized decision has been recorded yet.</p>';
        var executionDetails = completed ? details([
            ['Status', 'Completed'], ['Completed by', outcome.execution_completed_by_name || 'Authorized user'], ['Completed at', outcome.execution_completed_at || 'Not recorded'], ['Execution note', outcome.execution_notes || 'Not recorded']
        ]) : approved ? details([['Status', P.label(execution)], ['Approved action', typeLabel(type)], ['Effective date', outcome.effective_date || 'Not recorded']]) : '<p class="pv-muted">Execution is available only after an authorized approval.</p>';
        var readiness = isSalaryType(type) && (!approved || completed || String(outcome.effective_date || '').trim()) ? readinessPanel(outcome.id ? outcome : recommendation, {executed: completed}) : '';
        var salaryResult = completed && isSalaryType(type) ? executionAuditBlock(outcome.salary_execution_summary || {}) : '';
        context.content.innerHTML = '<div class="pv-detail-page pv-work-record pv-work-v3"><header class="pv-detail-page-head"><div><div class="pv-detail-back"><a class="pv-btn" href="#performance-workbench">' + P.icon('arrow-left') + ' Workbench</a></div><span class="pv-detail-eyebrow">HRMS / PERFORMANCE / WORKBENCH</span><h1>' + P.esc(recommendation.employee_name || outcome.employee_name || 'Employee') + '</h1><p>' + P.esc(typeLabel(type)) + '</p></div>' + P.chip(pending ? 'Pending decision' : completed ? 'Completed' : P.label(decision), P.tone(pending ? 'pending' : completed ? 'completed' : decision)) + '</header>' +
            '<div class="pv-work-steps" aria-label="Recommendation workflow"><div class="done"><span>1</span><strong>Recommended</strong><small>Manager proposal</small></div><div class="' + (pending ? 'current' : 'done') + '"><span>2</span><strong>Decision</strong><small>Authorized review</small></div><div class="' + (approved && !completed ? 'current' : completed ? 'done' : '') + '"><span>3</span><strong>Execution</strong><small>Apply approved action</small></div></div>' +
            '<section class="pv-card pv-work-primary"><div><span class="pv-ref-eyebrow">NEXT STEP</span><h2>' + P.esc(nextTitle) + '</h2><p>' + P.esc(nextText) + '</p>' + (!supported && approved && !completed ? '<p class="pv-muted">This action does not have a governed execution integration. It cannot be marked complete here.</p>' : '') + (blocker ? '<p class="pv-work-blocker-note">' + P.icon('circle-alert') + ' ' + P.esc(blocker.type === 'date' ? 'An authorized correction workflow is required for this older/incomplete decision; salary setup alone cannot resolve the missing date.' : blocker.message) + '</p>' : '') + '</div><div class="pv-work-primary-actions">' + action + '</div></section>' +
            (approved && !completed ? executionChecklist(outcome, type, blocker) : '') +
            '<div class="pv-work-record-grid"><section class="pv-card"><div class="pv-card-head"><h3>Manager proposal</h3></div><div class="pv-card-body">' + details([['Source', source], ['Performance result', performance], ['Recommended action', typeLabel(type)], ['Proposed value', recommendation.recommended_value || 'Not specified'], ['Effective date', recommendation.effective_date || 'Not specified'], ['Recommended by', recommendation.manager_name || 'Manager'], ['Reason', recommendation.comments || recommendation.recommendation_comments || 'No reason recorded'], ['Proposed designation', proposal.proposed_designation], ['Increase', proposal.increase_percentage || proposal.increase_amount], ['Development area', proposal.development_area]]) + '</div></section>' +
            '<section class="pv-card"><div class="pv-card-head"><h3>Authorized decision</h3>' + P.chip(pending ? 'Pending' : P.label(decision), P.tone(decision)) + '</div><div class="pv-card-body">' + decisionDetails + '</div></section></div>' +
            readiness + salaryResult + '<section class="pv-card"><div class="pv-card-head"><h3>Execution</h3>' + P.chip(P.label(execution), P.tone(execution)) + '</div><div class="pv-card-body">' + executionDetails + '</div></section>' +
            '<section class="pv-card"><div class="pv-card-head"><h3>Activity & audit</h3></div><div class="pv-card-body">' + timeline(item) + '</div></section><p class="pv-work-safety">' + P.icon('shield-check') + ' Recommendation, decision and execution remain separate. No approved change is applied until execution succeeds.</p></div>';
        P.lucide();
    }

    function load(context) {
        return context.request('/outcomes').then(function (data) {
            page.canManageOutcomes = !!data.can_manage_outcomes;
            page.item = findItem(data);
            if (!page.item) throw new Error('This Workbench item is unavailable or outside your scope.');
            renderActionView(context);
        });
    }

    function formatDate(value) {
        if (!value) return '';
        var parts = String(value).split('-');
        if (parts.length !== 3) return value;
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        return Number(parts[2]) + ' ' + (months[Number(parts[1]) - 1] || parts[1]) + ' ' + parts[0];
    }

    function buildDecisionSummary(mode, pct, amt, eff, salaryMissing) {
        var text = '';
        if (mode === 'percentage' && pct) text = String(pct).replace(/%/g, '') + '% salary increment';
        else if (amt) text = 'Salary increment of ₹' + Number(amt).toLocaleString('en-IN', {maximumFractionDigits: 2});
        else text = 'Salary increment';
        if (mode === 'percentage' && amt) text += ' (₹' + Number(amt).toLocaleString('en-IN', {maximumFractionDigits: 2}) + '/month)';
        if (eff) text += ' effective ' + formatDate(eff);
        if (salaryMissing) text += ' — salary setup required before execution';
        return text;
    }

    function syncDecisionCalc(fieldsRoot) {
        var modeEl = fieldsRoot.querySelector('[name=approval_mode]');
        var mode = modeEl ? modeEl.value : 'percentage';
        var ctc = Number(fieldsRoot.querySelector('[name=current_ctc]') && fieldsRoot.querySelector('[name=current_ctc]').value || 0);
        var pctEl = fieldsRoot.querySelector('[name=increase_percentage]');
        var amtEl = fieldsRoot.querySelector('[name=increase_amount]');
        var calcAmt = fieldsRoot.querySelector('[data-calc-amount]');
        var calcPct = fieldsRoot.querySelector('[data-calc-percentage]');
        var proposed = fieldsRoot.querySelector('[data-calc-proposed]');
        var proposedAnnual = fieldsRoot.querySelector('[data-calc-proposed-annual]');
        var summary = fieldsRoot.querySelector('[name=approved_value]');
        var eff = fieldsRoot.querySelector('[name=effective_date]');
        fieldsRoot.querySelectorAll('[data-mode-panel]').forEach(function (panel) {
            panel.hidden = panel.getAttribute('data-mode-panel') !== mode;
        });
        var pct = pctEl ? Number(pctEl.value) : 0;
        var amt = amtEl ? Number(amtEl.value) : 0;
        var derivedAmt = null;
        var derivedPct = null;
        if (ctc > 0 && mode === 'percentage' && pct > 0) {
            derivedAmt = Math.round(ctc * pct) / 100;
            if (calcAmt) calcAmt.value = derivedAmt.toFixed(2);
            if (proposed) proposed.value = (ctc + derivedAmt).toFixed(2);
            if (proposedAnnual) proposedAnnual.value = ((ctc + derivedAmt) * 12).toFixed(2);
        } else if (ctc > 0 && mode === 'amount' && amt > 0) {
            derivedPct = Math.round((amt / ctc) * 10000) / 100;
            if (calcPct) calcPct.value = String(derivedPct);
            if (proposed) proposed.value = (ctc + amt).toFixed(2);
            if (proposedAnnual) proposedAnnual.value = ((ctc + amt) * 12).toFixed(2);
        } else {
            if (calcAmt) calcAmt.value = ctc > 0 ? '' : 'Cannot calculate';
            if (calcPct) calcPct.value = ctc > 0 ? '' : 'Cannot calculate';
            if (proposed) proposed.value = ctc > 0 ? '' : 'Cannot calculate';
            if (proposedAnnual) proposedAnnual.value = ctc > 0 ? '' : 'Cannot calculate';
        }
        if (summary) {
            summary.value = buildDecisionSummary(mode, pct || derivedPct, derivedAmt || amt, eff && eff.value, !(ctc > 0));
        }
    }

    function openSalaryDecisionModal(context, recommendation, readiness) {
        var proposal = parsed(recommendation.details_json);
        var defaultMode = proposal.approval_mode || proposal.authoritative_input || (proposal.increase_percentage ? 'percentage' : (proposal.increase_amount ? 'amount' : 'percentage'));
        if (defaultMode === 'percent') defaultMode = 'percentage';
        if (defaultMode === 'fixed') defaultMode = 'amount';
        var ctc = readiness && readiness.monthly_ctc != null ? Number(readiness.monthly_ctc) : (proposal.current_ctc ? Number(proposal.current_ctc) : 0);
        var annual = readiness && readiness.annual_ctc != null ? Number(readiness.annual_ctc) : (ctc > 0 ? ctc * 12 : null);
        var salaryMissing = !(ctc > 0);
        var html = '<div class="pv-form">' +
            '<div class="pv-notice full">Original manager recommendation<br><strong>' + P.esc(typeLabel(recommendation.recommendation_type) + ' · ' + (recommendation.recommended_value || 'No value')) + '</strong><br>' + P.esc(recommendation.comments || 'No reason') + '</div>' +
            '<label class="pv-field"><span>Decision *</span><select class="pv-input" name="decision" required>' +
            ['approved', 'modified', 'returned', 'rejected'].map(function (value) { return '<option value="' + value + '">' + P.esc(P.label(value)) + '</option>'; }).join('') +
            '</select></label>' +
            '<label class="pv-field"><span>Approval method *</span><select class="pv-input" name="approval_mode" data-approval-mode>' +
            '<option value="percentage"' + (defaultMode === 'percentage' ? ' selected' : '') + '>Percentage</option>' +
            '<option value="amount"' + (defaultMode === 'amount' ? ' selected' : '') + '>Fixed amount</option>' +
            '</select></label>' +
            '<label class="pv-field"><span>Current monthly CTC</span><input class="pv-input pv-money-readonly" name="current_ctc" value="' + P.esc(salaryMissing ? '' : ctc.toFixed(2)) + '" readonly placeholder="Not configured"></label>' +
            '<label class="pv-field"><span>Current annual CTC</span><input class="pv-input pv-money-readonly" value="' + P.esc(annual != null && !salaryMissing ? annual.toFixed(2) : '') + '" readonly placeholder="—"></label>' +
            '<div class="pv-field full" data-mode-panel="percentage">' +
            '<div class="pv-form"><label class="pv-field"><span>Approved increase % *</span><input class="pv-input" name="increase_percentage" data-decision-sync inputmode="decimal" value="' + P.esc(proposal.increase_percentage || '') + '"></label>' +
            '<label class="pv-field"><span>Calculated increase amount</span><input class="pv-input pv-money-readonly" data-calc-amount readonly></label>' +
            '<label class="pv-field"><span>Proposed monthly CTC</span><input class="pv-input pv-money-readonly" data-calc-proposed readonly></label>' +
            '<label class="pv-field"><span>Proposed annual CTC</span><input class="pv-input pv-money-readonly" data-calc-proposed-annual readonly></label></div></div>' +
            '<div class="pv-field full" data-mode-panel="amount" hidden>' +
            '<div class="pv-form"><label class="pv-field"><span>Approved increase amount *</span><input class="pv-input" name="increase_amount" data-decision-sync inputmode="decimal" value="' + P.esc(proposal.increase_amount || '') + '"></label>' +
            '<label class="pv-field"><span>Calculated percentage</span><input class="pv-input pv-money-readonly" data-calc-percentage readonly></label>' +
            '<label class="pv-field"><span>Proposed monthly CTC</span><input class="pv-input pv-money-readonly" data-calc-proposed readonly></label>' +
            '<label class="pv-field"><span>Proposed annual CTC</span><input class="pv-input pv-money-readonly" data-calc-proposed-annual readonly></label></div></div>' +
            (salaryMissing ? '<div class="pv-notice full">Salary status = MISSING. Decision can still be recorded, but execution will stay blocked until salary is configured.</div>' : '') +
            '<label class="pv-field full"><span>Approved / modified summary</span><input class="pv-input pv-money-readonly" name="approved_value" readonly></label>' +
            '<label class="pv-field"><span>Effective date *</span><input class="pv-input" type="date" name="effective_date" value="' + P.esc(recommendation.effective_date || '') + '" required></label>' +
            '<label class="pv-field full"><span>Decision reason *</span><textarea class="pv-input" name="comments" required></textarea></label>' +
            '</div>';

        context.openCustomModal('Authorized Workbench Decision', html, function (values) {
            var mode = values.approval_mode || 'percentage';
            var approvedDetails = parsed(recommendation.details_json);
            approvedDetails.approval_mode = mode;
            approvedDetails.authoritative_input = mode;
            if (values.current_ctc) approvedDetails.current_ctc = values.current_ctc;
            if (mode === 'percentage') {
                approvedDetails.increase_percentage = values.increase_percentage;
                var calcAmtEl = root.querySelector('[data-pv-fields] [data-calc-amount]');
                if (calcAmtEl && calcAmtEl.value && calcAmtEl.value.indexOf('Cannot') < 0) approvedDetails.increase_amount = calcAmtEl.value;
                delete values.increase_amount;
            } else {
                approvedDetails.increase_amount = values.increase_amount;
                var calcPctEl = root.querySelector('[data-pv-fields] [data-calc-percentage]');
                if (calcPctEl && calcPctEl.value && calcPctEl.value.indexOf('Cannot') < 0) approvedDetails.increase_percentage = calcPctEl.value;
            }
            var proposedEl = root.querySelector('[data-pv-fields] [data-calc-proposed]');
            if (proposedEl && proposedEl.value && proposedEl.value.indexOf('Cannot') < 0) approvedDetails.proposed_ctc = proposedEl.value;
            values.approved_details = approvedDetails;
            values.recommendation_id = recommendation.id;
            values.review_id = Number(recommendation.review_id || 0);
            values.outcome_type = recommendation.recommendation_type;
            values.approved_value = values.approved_value || buildDecisionSummary(mode, values.increase_percentage, values.increase_amount, values.effective_date, salaryMissing);
            return context.request('/outcomes/decide', {method: 'POST', body: values}).then(function () {
                context.closeModal();
                return load(context);
            });
        }, 'Record Decision');

        var fieldsRoot = root.querySelector('[data-pv-fields]');
        syncDecisionCalc(fieldsRoot);
        fieldsRoot.addEventListener('change', function (event) {
            if (event.target.matches('[name=approval_mode],[name=increase_percentage],[name=increase_amount],[name=effective_date],[name=decision]')) syncDecisionCalc(fieldsRoot);
        });
        fieldsRoot.addEventListener('input', function (event) {
            if (event.target.matches('[name=increase_percentage],[name=increase_amount],[name=effective_date]')) syncDecisionCalc(fieldsRoot);
        });
    }

    var context = P.create(root);
    root.addEventListener('click', function (event) {
        var setup = event.target.closest('[data-pv-setup-salary]');
        if (setup) {
            var href = setup.getAttribute('href') || '';
            var match = href.match(/user_id=(\d+)/);
            if (match) {
                try { sessionStorage.setItem('hrms_salary_preselect_user_id', match[1]); } catch (ignored) {}
            }
        }
        var tab = event.target.closest('[data-detail-tab]');
        if (tab) { renderActionView(context); return; }
        if (event.target.closest('[data-detail-decide]')) {
            var recommendation = page.item.recommendation || {};
            var recommendationType = String(recommendation.recommendation_type || '');
            var readiness = recommendation.compensation_readiness || {};
            if (isSalaryType(recommendationType)) {
                openSalaryDecisionModal(context, recommendation, readiness);
                return;
            }
            var proposal = parsed(recommendation.details_json);
            var decisionFields = [
                {name: 'decision', label: 'Decision', type: 'select', options: ['approved', 'modified', 'returned', 'rejected'].map(function (value) { return '<option value="' + value + '">' + P.esc(P.label(value)) + '</option>'; }).join(''), required: true},
                {name: 'approved_value', label: 'Approved / modified value', value: recommendation.recommended_value || ''},
                {name: 'effective_date', label: 'Effective date', type: 'date', value: recommendation.effective_date || ''}
            ];
            if (recommendationType === 'promotion' || recommendationType === 'role_change') {
                decisionFields.push({name: 'proposed_designation', label: 'Approved designation', value: proposal.proposed_designation || ''});
            }
            decisionFields.push({name: 'comments', label: 'Decision reason / note', type: 'textarea', full: true, required: true});
            context.openModal('Authorized Workbench Decision', decisionFields, function (values) {
                values.recommendation_id = recommendation.id; values.review_id = Number(recommendation.review_id || 0); values.outcome_type = recommendation.recommendation_type;
                var approvedDetails = parsed(recommendation.details_json);
                if ((recommendationType === 'promotion' || recommendationType === 'role_change') && values.proposed_designation !== '') approvedDetails.proposed_designation = values.proposed_designation;
                values.approved_details = approvedDetails;
                return context.request('/outcomes/decide', {method: 'POST', body: values}).then(function () { context.closeModal(); return load(context); });
            }, 'Record Decision');
            return;
        }
        if (event.target.closest('[data-detail-complete]')) {
            var outcome = page.item.outcome || {};
            var preview = outcome.salary_execution_preview || {};
            if (isSalaryType(String(outcome.outcome_type || '')) && !preview.ready) {
                context.notify(preview.message || 'Salary setup required before this compensation change can be executed.', 'warn', 'Execution blocked');
                return;
            }
            context.openModal(isSalaryType(String(outcome.outcome_type || '')) ? 'Apply Approved Salary Revision' : 'Record Approved Action Execution', [{name: 'comments', label: 'Execution evidence / note', type: 'textarea', full: true, required: true}], function (values) {
                values.outcome_id = Number(outcome.id || 0);
                return context.request('/outcomes/complete', {method: 'POST', body: values}).then(function () { context.closeModal(); return load(context); });
            }, 'Record Completion');
        }
    });
    context.boot(load);
})(window, document);
