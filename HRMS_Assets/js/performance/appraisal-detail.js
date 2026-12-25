(function (window, document) {
    'use strict';

    var P = window.HRMSPerformance;
    var root = document.querySelector('[data-performance-v1][data-initial-section="appraisal-detail"]');
    if (!P || !root || root.dataset.pageReady === '1') return;
    root.dataset.pageReady = '1';

    var page = {tab: 'summary', data: null, actionError: '', adminOverrideEnabled: false};

    function workflowStageLabel(data) {
        var workflow = data.appraisal_workflow || (data.appraisal || {}).workflow || {};
        var labels = {
            finalized: 'Finalized',
            hr_verification: 'HR Verification',
            ready_to_finalize: 'Ready to Finalize',
            employee_review: 'Employee Review',
            waiting_for_reviews: 'Waiting for Reviews',
            manager_review: 'Manager Review',
            pending_sources: 'Pending Sources',
            ready_for_manager_completion: 'Ready for HR Verification'
        };
        return labels[String(workflow.stage || '')] || P.label((data.review || {}).status || 'in_progress');
    }

    function detailList(rows) {
        return '<div class="pv-detail-list">' + rows.filter(function (row) { return row[1] !== undefined && row[1] !== null && String(row[1]) !== ''; }).map(function (row) {
            return '<div class="pv-detail-row"><span>' + P.esc(row[0]) + '</span><strong>' + P.esc(row[1]) + '</strong></div>';
        }).join('') + '</div>';
    }

    function componentOwner(component) {
        var key = String(component.component_key || '');
        var source = String(component.source_type || '');
        if (key === 'performance' || source === 'kra_kpi' || source === 'hrms_performance') return 'Automatic · completed KRAs';
        if (key === 'attendance' || source === 'attendance' || source === 'hrms_attendance') return 'Automatic · HRMS Attendance';
        if (key === 'team_cooperation' || source === 'peer_review') return 'Peer reviewers';
        if (key === 'learning' || source === 'reporting_manager') return 'Reporting Manager · Learning / New Skills';
        if (key === 'manager_rating' || source === 'department_head') return 'Department HOD · HOD Review';
        return P.label(source || 'Configured source');
    }

    function components(appraisal) {
        var max = Number(appraisal.rating_scale_max || 10);
        var rows = appraisal.components || [];
        if (!rows.length) return P.empty('No appraisal components are available.');
        return '<div class="pv-component-grid">' + rows.map(function (component) {
            var scoreText = component.display_status || (component.score == null ? 'Pending' : Number(component.score).toFixed(2) + ' / ' + max);
            return '<div class="pv-component-item"><div><strong>' + P.esc(component.component_name || P.label(component.component_key)) + '</strong><small>' + P.esc(componentOwner(component)) + '</small></div>' +
                '<div><small>Score</small><strong>' + P.esc(scoreText) + '</strong></div>' +
                '<div><small>Weight</small><strong>' + P.esc(component.weight || 0) + '%</strong></div><div><small>Contribution</small><strong>' +
                (component.weighted_percent == null ? '—' : Number(component.weighted_percent).toFixed(2) + '%') + '</strong></div></div>';
        }).join('') + '</div>';
    }

    function answerMap(appraisal) {
        var map = {};
        (appraisal.answers || []).forEach(function (answer) { map[Number(answer.question_id)] = answer; });
        return map;
    }

    function assignmentAnswerMap(assignment) {
        var map = {};
        (assignment.answers || []).forEach(function (answer) { map[Number(answer.question_id || 0)] = answer; });
        return map;
    }

    function assignmentQuestions(assignment, max) {
        var map = assignmentAnswerMap(assignment);
        var questions = assignment.questions || [];
        if (!questions.length) return P.empty('No reviewer questions are configured for this assignment.');
        return '<div class="pv-list">' + questions.map(function (question) {
            var answer = map[Number(question.id || 0)] || {};
            var value = String(question.question_type || '') === 'rating' ? answer.rating : answer.answer_text;
            var suffix = String(question.question_type || '') === 'rating' && value !== undefined && value !== null && value !== '' ? ' / ' + max : '';
            return '<div class="pv-notice"><strong>' + P.esc(question.question_text || 'Reviewer question') + '</strong><br><span class="pv-muted">' + P.esc(value === undefined || value === null || value === '' ? 'Not submitted' : String(value) + suffix) + '</span></div>';
        }).join('') + '</div>';
    }

    function reviewerGroup(title, assignments, max, allowHrTakeover, subjectId, actorId) {
        if (!assignments.length) return '<section class="pv-card"><div class="pv-card-head"><h3>' + P.esc(title) + '</h3></div><div class="pv-card-body">' + P.empty('No ' + title.toLowerCase() + ' assignment is available.') + '</div></section>';
        return '<section class="pv-card"><div class="pv-card-head"><h3>' + P.esc(title) + '</h3><span class="pv-muted">' + assignments.filter(function (a) { return String(a.status) === 'submitted'; }).length + ' / ' + assignments.length + ' submitted</span></div><div class="pv-card-body pv-list">' + assignments.map(function (assignment, index) {
            var name = assignment.reviewer_name || (title === 'Peer Review' ? 'Peer Reviewer ' + (index + 1) : title.replace(' Review', ''));
            var pending=/^(pending|clarification_requested)$/.test(String(assignment.status||''));
            var takeover=allowHrTakeover && actorId>0 && subjectId!==actorId && pending && Number(assignment.reviewer_employee_id||0)!==actorId
                ? '<div class="pv-hr-takeover"><p class="pv-muted">Reviewer has not submitted. HR may take responsibility with a recorded reason; the original assignment is preserved.</p><label class="pv-field"><span>Reason for HR takeover *</span><textarea class="pv-input" data-hr-takeover-reason="'+Number(assignment.id||0)+'" rows="2" placeholder="For example, reviewer unavailable after deadline"></textarea></label><button type="button" class="pv-btn" data-hr-takeover="'+Number(assignment.id||0)+'">Take over this review</button></div>' : '';
            var ownReview=allowHrTakeover && actorId>0 && pending && Number(assignment.reviewer_employee_id||0)===actorId ? '<button type="button" class="pv-btn" data-hr-open-task="'+Number(assignment.id||0)+'">Open my assigned review</button>' : '';
            return '<div class="pv-card"><div class="pv-card-head"><div><strong>' + P.esc(name) + '</strong><p class="pv-muted">' + P.esc(P.label(assignment.status || 'pending')) + '</p></div>' + P.chip(assignment.status || 'pending', P.tone(assignment.status)) + '</div><div class="pv-card-body">' + assignmentQuestions(assignment, max) + ownReview + takeover + '</div></div>';
        }).join('') + '</div></section>';
    }

    function reviewerBlocks(data) {
        var appraisal = data.appraisal || {};
        var workflow = data.appraisal_workflow || appraisal.workflow || {};
        var assignments = workflow.assignments || [];
        var max = Number(appraisal.rating_scale_max || 10);
        var peer = assignments.filter(function (a) { return String(a.reviewer_type) === 'peer' && !/^(replaced|cancelled)$/.test(String(a.status || '')); });
        var hod = assignments.filter(function (a) { return String(a.reviewer_type) === 'hod' && !/^(replaced|cancelled)$/.test(String(a.status || '')); });
        var manager = assignments.filter(function (a) { return String(a.reviewer_type) === 'manager' && !/^(replaced|cancelled)$/.test(String(a.status || '')); });
        var selfMap = answerMap(appraisal);
        var selfQuestions = (appraisal.questions || []).filter(function (q) { return !/^(team_cooperation|learning|manager_rating)$/.test(String(q.component_key || q.section_key || '')); });
        var selfBody = selfQuestions.length ? '<div class="pv-list">' + selfQuestions.map(function (q) {
            var answer = selfMap[Number(q.id)] || {};
            var value = String(q.question_type || '') === 'rating' ? answer.answer_numeric : answer.answer_text;
            return '<div class="pv-notice"><strong>' + P.esc(q.question_text) + '</strong><br><span class="pv-muted">' + P.esc(value == null || value === '' ? 'Not submitted' : value) + '</span></div>';
        }).join('') + '</div>' : P.empty('No employee self-input is configured for this appraisal.');
        var perms=data.appraisal_permissions||{},canTakeOver=!!perms.can_view_hr_verification,actor=Number(data.current_actor_id||0);
        return '<div class="pv-grid two">' + reviewerGroup('Peer Review', peer, max, canTakeOver, Number((data.review||{}).employee_id||0), actor) + reviewerGroup('HOD Review', hod, max, canTakeOver, Number((data.review||{}).employee_id||0), actor) + reviewerGroup('Manager Review', manager, max, canTakeOver, Number((data.review||{}).employee_id||0), actor) + '<section class="pv-card"><div class="pv-card-head"><h3>Employee Self-input</h3></div><div class="pv-card-body">' + selfBody + '</div></section></div>';
    }

    function currentManagerAssignment(data, context) {
        var workflow = data.appraisal_workflow || (data.appraisal || {}).workflow || {};
        return (workflow.assignments || []).find(function (assignment) {
            return String(assignment.reviewer_type || '') === 'manager' && Number(assignment.reviewer_employee_id || 0) === Number(context.state.actor || 0) && !/^(replaced|cancelled)$/.test(String(assignment.status || ''));
        }) || null;
    }

    function reviewerReadinessNotice(data) {
        var workflow = data.appraisal_workflow || (data.appraisal || {}).workflow || {};
        var blockers = workflow.blockers || [];
        if (blockers.length) {
            return '<div class="pv-notice pv-workflow-blocker"><strong>Complete required inputs before HR can verify.</strong><ul>' + blockers.map(function (blocker) {
                return '<li><strong>' + P.esc(blocker.label || 'Pending requirement') + ':</strong> ' + P.esc(blocker.detail || 'This requirement is incomplete.') + '</li>';
            }).join('') + '</ul></div>';
        }
        var missing = [];
        if (!workflow.peer_minimum_met) missing.push('minimum peer responses');
        if (!workflow.hod_ready) missing.push('HOD review');
        if (!workflow.manager_ready) missing.push('Manager Review');
        if (!missing.length) return '<div class="pv-notice"><strong>Ready for HR verification.</strong><br><span class="pv-muted">HR can now verify and finalize without a manager handoff.</span></div>';
        return '<div class="pv-notice"><strong>Still collecting required inputs.</strong><br><span class="pv-muted">Waiting for ' + P.esc(missing.join(', ')) + '.</span></div>';
    }

    function actionForm(context, review, appraisal, data) {
        var max = Number(appraisal.rating_scale_max || 10);
        if (Number(review.employee_id) === Number(context.state.actor || 0) && String(review.status) === 'employee_review') {
            var employeeQuestions = (appraisal.questions || []).filter(function (question) { return !/^(team_cooperation|learning|manager_rating)$/.test(String(question.component_key || question.section_key || '')); });
            return '<section class="pv-card"><div class="pv-card-head"><h3>Complete Self-appraisal</h3></div><div class="pv-card-body"><div class="pv-detail-form">' +
                '<label class="pv-field full"><span>Key achievements</span><textarea class="pv-input" data-detail-achievements>' + P.esc(review.employee_achievements_comment || '') + '</textarea></label>' +
                '<label class="pv-field full"><span>Challenges</span><textarea class="pv-input" data-detail-challenges>' + P.esc(review.employee_challenges_comment || '') + '</textarea></label>' +
                employeeQuestions.map(function (question) { return '<label class="pv-field full"><span>' + P.esc(question.question_text) + '</span><textarea class="pv-input" data-detail-question="' + Number(question.id) + '"></textarea></label>'; }).join('') +
                '<label class="pv-field full"><span>Overall comments</span><textarea class="pv-input" data-detail-overall></textarea></label></div><button class="pv-btn primary" data-detail-self>Submit to Manager</button></div></section>';
        }
        var managerAssignment = currentManagerAssignment(data, context);
        if (String(review.status) === 'manager_review' && managerAssignment) {
            if (String(managerAssignment.status || '') !== 'submitted') {
                var saved = assignmentAnswerMap(managerAssignment);
                return '<section class="pv-card"><div class="pv-card-head"><div><h3>Manager Review</h3><p class="pv-muted">Complete the frozen manager questions before the appraisal can be completed.</p></div>' + P.chip(managerAssignment.status || 'pending', P.tone(managerAssignment.status)) + '</div><div class="pv-card-body"><div class="pv-detail-form">' + (managerAssignment.questions || []).map(function (question) {
                    var answer = saved[Number(question.id || 0)] || {};
                    if (String(question.question_type || '') === 'rating') return '<label class="pv-field"><span>' + P.esc(question.question_text) + '</span><input class="pv-input" type="number" min="0" max="' + max + '" step="0.1" value="' + P.esc(answer.rating == null ? '' : answer.rating) + '" data-manager-question="' + Number(question.id || 0) + '" data-question-type="rating" required></label>';
                    return '<label class="pv-field full"><span>' + P.esc(question.question_text) + '</span><textarea class="pv-input" data-manager-question="' + Number(question.id || 0) + '" data-question-type="text">' + P.esc(answer.answer_text || '') + '</textarea></label>';
                }).join('') + '</div><button class="pv-btn primary" data-detail-manager-submit data-assignment-id="' + Number(managerAssignment.id || 0) + '">Submit Manager Review</button></div></section>';
            }
            return '<section class="pv-card"><div class="pv-card-head"><h3>Manager Review Submitted</h3></div><div class="pv-card-body"><div class="pv-notice"><strong>Your reviewer input has been recorded.</strong><br><span class="pv-muted">No separate manager-to-HR handoff is required. HR can monitor this appraisal from launch and verify it once the remaining required inputs are complete.</span></div></div></section>';
        }
        return '';
    }

    function hrVerificationWorkspace(review, appraisal, verification, data, context) {
        var workflow = data.appraisal_workflow || appraisal.workflow || {};
        var max = Number(appraisal.rating_scale_max || 10);
        var adjustments = {};
        try { adjustments = verification.component_adjustments_json ? JSON.parse(verification.component_adjustments_json) : {}; }
        catch (error) { adjustments = {}; }
        if (String(review.status || '') === 'finalized' || String(verification.status || '') === 'verified') {
            var adjustmentRows = Object.keys(adjustments).map(function (key) {
                var item = adjustments[key] || {};
                return [item.component_name || P.label(key), Number(item.original_score || 0).toFixed(2) + ' → ' + Number(item.adjusted_score || 0).toFixed(2) + (item.reason ? ' · ' + item.reason : '')];
            });
            return '<section class="pv-card"><div class="pv-card-head"><h3>HR Verification</h3>' + P.chip(verification.status || 'verified', P.tone(verification.status || 'verified')) + '</div><div class="pv-card-body">' + detailList([
                ['Verifier', verification.verified_by_name || verification.verifier_name || 'Not verified'],
                ['Verified at', verification.verified_at || '—'],
                ['Original final score', verification.original_final_score == null ? '—' : Number(verification.original_final_score).toFixed(2)],
                ['Approved final score', verification.adjusted_final_score == null ? (verification.original_final_score == null ? '—' : Number(verification.original_final_score).toFixed(2)) : Number(verification.adjusted_final_score).toFixed(2)],
                ['HR comments', verification.comments || 'No comments recorded'],
                ['Calibration reason', verification.adjustment_reason || 'No calibration applied']
            ].concat(adjustmentRows)) + '</div></section>';
        }
        // HR can see every launched appraisal immediately. Verification is a separate
        // authorization decision, not an invisible stage behind manager handoff.
        if (String(review.status || '') !== 'completed' && !workflow.ready_for_manager_completion) {
            return '<section class="pv-card"><div class="pv-card-head"><h3>HR Verification</h3>' + P.chip('Inputs pending', 'warning') + '</div><div class="pv-card-body">' +
                '<div class="pv-notice"><strong>HR can review this appraisal now.</strong><br><span class="pv-muted">Missing manager, HOD or peer reviews can be taken over with a reason in Reviewer Inputs. Final verification will be available when mandatory component scores are ready; no manager handoff is required.</span></div>' + reviewerReadinessNotice(data) + '</div></section>';
        }
        var activeAssignment=(workflow.assignments||[]).find(function(x){return String(x.reviewer_type)==='hr' && !/^(replaced|cancelled)$/.test(String(x.status||''))})||{};
        var owner=Number(activeAssignment.reviewer_employee_id||0),actor=Number(data.current_actor_id||context.state.actor||0);
        var canAdminOverride=!!((data.appraisal_permissions||{}).can_admin_hr_override) && owner>0 && actor>0 && owner!==actor;
        var frozenPolicy=workflow.policy||{},shared=String(frozenPolicy.hr_verifier_mode||'assigned')==='shared';
        if(!owner || (actor>0&&owner!==actor&&!page.adminOverrideEnabled)){
            return '<section class="pv-card"><div class="pv-card-head"><h3>HR Verification</h3></div><div class="pv-card-body">'+
                '<div class="pv-notice">'+(owner?'This appraisal is assigned to another HR verifier.':'This appraisal is waiting for an HR verifier.')+'</div>'+
                (!owner&&shared?'<button class="pv-btn primary" data-detail-hr-claim type="button">Claim verification</button>':'')+
                (canAdminOverride?'<div class="pv-detail-form"><p class="pv-muted">If the assigned HR verifier is unavailable, an authorized PMS administrator can complete HR Verification with a documented reason. The original assignment stays in the history.</p><button class="pv-btn" type="button" data-detail-admin-override>Continue as Admin</button></div>':'')+
                '</div></section>';
        }
        if(owner!==actor&&!canAdminOverride){page.adminOverrideEnabled=false;return '<section class="pv-card"><div class="pv-card-head"><h3>HR Verification</h3></div><div class="pv-card-body"><div class="pv-notice">Only the assigned HR verifier can submit this appraisal.</div></div></section>';}
        var rows = appraisal.components || [];
        return '<section class="pv-card"><div class="pv-card-head"><div><h3>HR Verification & Calibration</h3><p class="pv-muted">Original scores remain immutable. Enter an approved score only when calibration is required.</p></div>' + P.chip('HR Verification', 'warning') + '</div><div class="pv-card-body">' +
            '<div class="pv-notice"><strong>HR verification can finish this appraisal directly.</strong><br><span class="pv-muted">The calculated scores are prepared automatically from submitted reviewer inputs. No separate reporting-manager handoff is required.</span></div><div class="pv-hr-calibration-grid">' + rows.map(function (component) {
                var score = component.score == null ? '' : Number(component.score).toFixed(2);
                var saved = adjustments[String(component.component_key || '')] || {};
                var approved = saved.adjusted_score == null ? score : Number(saved.adjusted_score).toFixed(2);
                return '<div class="pv-hr-calibration-row" data-hr-component-row data-component-key="' + P.esc(component.component_key || '') + '" data-original-score="' + P.esc(score) + '">' +
                    '<div><strong>' + P.esc(component.component_name || P.label(component.component_key)) + '</strong><small>' + P.esc(componentOwner(component)) + ' · Weight ' + P.esc(component.weight || 0) + '%</small></div>' +
                    '<label class="pv-field"><span>Original</span><input class="pv-input" value="' + P.esc(score) + '" readonly></label>' +
                    '<label class="pv-field"><span>Approved</span><input class="pv-input" type="number" min="0" max="' + max + '" step="0.01" value="' + P.esc(approved) + '" data-hr-approved-score></label>' +
                    '<label class="pv-field"><span>Calibration reason</span><input class="pv-input" value="' + P.esc(saved.reason || '') + '" placeholder="Required only if changed" data-hr-component-reason></label>' +
                '</div>';
            }).join('') + '</div>' +
            (page.adminOverrideEnabled && canAdminOverride ? '<div class="pv-notice"><strong>Administrator override</strong><br>The assigned HR verifier remains unchanged. Your identity, reason and verification action will be recorded in the audit trail.</div><label class="pv-field"><span>Reason for admin override *</span><textarea class="pv-input" data-detail-admin-reason rows="3" placeholder="Explain why the assigned HR verifier is unavailable"></textarea></label>' : '') +
            '<div class="pv-detail-form"><label class="pv-field full"><span>HR comments</span><textarea class="pv-input" data-hr-comments>' + P.esc(verification.comments || '') + '</textarea></label>' +
            '<label class="pv-field full"><span>Overall calibration reason</span><textarea class="pv-input" data-hr-adjustment-reason>' + P.esc(verification.adjustment_reason || '') + '</textarea></label></div>' +
            '<div class="pv-actions"><button class="pv-btn" data-detail-hr-save>Save Draft</button><button class="pv-btn primary" data-detail-hr-verify>Verify & Finalize</button></div>' +
            '</div></section>';
    }

    function renderBody(context) {
        var data = page.data;
        var review = data.review || {};
        var appraisal = data.appraisal || {};
        var verification = data.verification || {};
        var max = Number(appraisal.rating_scale_max || 10);
        var score = review.appraisal_score_snapshot == null ? appraisal.final_score : review.appraisal_score_snapshot;
        var body = '';

        if (page.tab === 'summary') {
            var summary = [['Final Score', score == null ? 'Pending' : Number(score).toFixed(2) + ' / ' + max, review.performance_band_snapshot || 'Not finalized']].concat((appraisal.components || []).slice(0, 3).map(function (component) {
                return [component.component_name || P.label(component.component_key), component.display_status || (component.score == null ? 'Pending' : Number(component.score).toFixed(2) + ' / ' + max), component.source_note || componentOwner(component)];
            }));
            body = '<div class="pv-detail-stat-grid">' + summary.map(function (item) { return '<section class="pv-detail-stat"><span>' + P.esc(item[0]) + '</span><strong>' + P.esc(item[1]) + '</strong><small>' + P.esc(item[2]) + '</small></section>'; }).join('') + '</div>' +
                '<section class="pv-card"><div class="pv-card-head"><h3>Official Components</h3></div><div class="pv-card-body">' + components(appraisal) + '</div></section>';
        } else if (page.tab === 'components') {
            body = '<section class="pv-card"><div class="pv-card-head"><h3>Components & Weighting</h3></div><div class="pv-card-body">' + components(appraisal) + '</div></section>' + actionForm(context, review, appraisal, data);
        } else if (page.tab === 'reviewers') {
            body = reviewerBlocks(data) + actionForm(context, review, appraisal, data);
        } else if (page.tab === 'verification') {
            body = hrVerificationWorkspace(review, appraisal, verification, data, context);
        } else {
            var events = [['Appraisal launched', review.created_at], ['Employee submission', review.employee_submitted_at], ['Manager submission', review.manager_completed_at], ['HR verification', verification.verified_at], ['Finalized', review.finalized_at]];
            body = '<section class="pv-card"><div class="pv-card-head"><h3>Timeline</h3></div><div class="pv-card-body pv-detail-history">' + events.filter(function (item) { return item[1]; }).map(function (item) { return '<div><time>' + P.esc(item[1]) + '</time><strong>' + P.esc(item[0]) + '</strong></div>'; }).join('') + '</div></section>';
        }

        var permissions = data.appraisal_permissions || {};
        var tabs = [['summary', 'Summary'], ['components', 'Components']];
        if (permissions.can_view_reviewer_inputs) tabs.push(['reviewers', 'Reviewer Inputs']);
        if (permissions.can_view_hr_verification) tabs.push(['verification', 'HR Verification']);
        tabs.push(['timeline', 'Timeline']);
        if (!tabs.some(function (item) { return item[0] === page.tab; })) page.tab = 'summary';
        var actionError = page.actionError ? '<div class="pv-notice pv-inline-action-error" role="alert"><strong>Appraisal action blocked</strong><br><span>' + P.esc(page.actionError) + '</span></div>' : '';
        var stageLabel = workflowStageLabel(data);
        context.content.innerHTML = '<div class="pv-detail-page"><header class="pv-detail-page-head"><div><div class="pv-detail-back"><a class="pv-btn" href="#performance-appraisals">' + P.icon('arrow-left') + ' Back</a></div><span class="pv-detail-eyebrow">HRMS / PERFORMANCE / APPRAISAL</span><h1>' + P.esc(review.employee_name || 'Appraisal Details') + '</h1><p>' + P.esc(review.appraisal_framework_name_snapshot || (appraisal.framework || {}).name || 'Appraisal') + '</p><div class="pv-detail-meta"><span>Evaluation: ' + P.esc(review.evaluation_from_snapshot || (appraisal.framework || {}).evaluation_from || '—') + ' to ' + P.esc(review.evaluation_to_snapshot || (appraisal.framework || {}).evaluation_to || '—') + '</span></div></div><div class="pv-actions">' + P.chip(stageLabel, P.tone(review.status)) + '</div></header><nav class="pv-detail-tabs">' + tabs.map(function (item) { return '<button type="button" class="' + (page.tab === item[0] ? 'active' : '') + '" data-detail-tab="' + item[0] + '">' + item[1] + '</button>'; }).join('') + '</nav>' + actionError + body + '</div>';
    }

    function load(context) {
        var id = Number(root.dataset.initialDetailId || 0);
        if (!id) return Promise.reject(new Error('Appraisal detail ID is missing.'));
        return context.request('/reviews/' + id).then(function (data) { data.current_actor_id=Number(context.state.actor||0); page.data = data; page.actionError = ''; renderBody(context); });
    }

    function hrVerificationPayload(context, action) {
        var adjustments = {};
        var changed = false;
        var missingReason = false;
        context.content.querySelectorAll('[data-hr-component-row]').forEach(function (row) {
            var key = String(row.dataset.componentKey || '');
            var before = Number(row.dataset.originalScore || 0);
            var scoreInput = row.querySelector('[data-hr-approved-score]');
            var reasonInput = row.querySelector('[data-hr-component-reason]');
            var after = scoreInput ? Number(scoreInput.value) : before;
            var reason = reasonInput ? String(reasonInput.value || '').trim() : '';
            if (key && Math.abs(before - after) > 0.0001) {
                changed = true;
                if (!reason) missingReason = true;
                adjustments[key] = {component_key: key, adjusted_score: after, reason: reason};
            }
        });
        var overallReason = String((context.content.querySelector('[data-hr-adjustment-reason]') || {}).value || '').trim();
        if (changed && !overallReason && missingReason) {
            throw new Error('Add a calibration reason for every component whose approved score was changed.');
        }
        var overrideReason='';
        if(page.adminOverrideEnabled){
            overrideReason=String((context.content.querySelector('[data-detail-admin-reason]')||{}).value||'').trim();
            if(overrideReason.length<8)throw new Error('Enter an administrator override reason of at least eight characters.');
        }
        return {
            action: action,
            admin_override: page.adminOverrideEnabled?1:0,
            admin_override_reason: overrideReason,
            component_adjustments: adjustments,
            adjustment_reason: overallReason,
            comments: String((context.content.querySelector('[data-hr-comments]') || {}).value || '').trim(),
            indicators: ((page.data.appraisal_workflow || {}).indicators || [])
        };
    }

    function submitHrVerification(context, action) {
        var id = Number((page.data.review || {}).id || 0);
        var payload;
        try { payload = hrVerificationPayload(context, action); }
        catch (error) {
            page.actionError = error && error.message ? error.message : 'The HR Verification form is incomplete.';
            renderBody(context);
            P.lucide();
            return;
        }
        context.request('/hr-verifications/' + id + '/verify', {method: 'POST', body: payload})
            .then(function () { page.tab = action === 'return_manager' ? 'summary' : 'verification'; return load(context); })
            .catch(function (error) {
                page.actionError = error && error.message ? error.message : String(error || 'Unable to save HR Verification.');
                renderBody(context);
                P.lucide();
            });
    }

    var context = P.create(root);
    root.addEventListener('click', function (event) {
        var tab = event.target.closest('[data-detail-tab]');
        if (tab) { page.tab = tab.dataset.detailTab; renderBody(context); P.lucide(); return; }
        if (event.target.closest('[data-detail-self]')) {
            var answers = [];
            context.content.querySelectorAll('[data-detail-question]').forEach(function (question) { answers.push({question_id: Number(question.dataset.detailQuestion), answer_text: question.value, answer_numeric: null}); });
            context.request('/reviews/self-submit', {method: 'POST', body: {
                review_id: Number((page.data.review || {}).id || 0), achievements: (context.content.querySelector('[data-detail-achievements]') || {}).value || '',
                challenges: (context.content.querySelector('[data-detail-challenges]') || {}).value || '', overall_comments: (context.content.querySelector('[data-detail-overall]') || {}).value || '', answers: answers
            }}).then(function () { return load(context); }).catch(context.showError);
            return;
        }
        var managerSubmit = event.target.closest('[data-detail-manager-submit]');
        if (managerSubmit) {
            var answers = [];
            var invalid = false;
            context.content.querySelectorAll('[data-manager-question]').forEach(function (input) {
                var type = String(input.dataset.questionType || 'text');
                var value = String(input.value || '').trim();
                if (type === 'rating' && value === '') invalid = true;
                answers.push({question_id: Number(input.dataset.managerQuestion || 0), rating: type === 'rating' && value !== '' ? Number(value) : null, answer_text: type === 'rating' ? '' : value});
            });
            if (invalid) { page.actionError='Complete all required Manager Review ratings before submitting.';renderBody(context);P.lucide();return; }
            context.request('/reviewer-tasks/' + Number(managerSubmit.dataset.assignmentId || 0) + '/submit', {method: 'POST', body: {answers: answers}})
                .then(function () { return load(context); }).catch(context.showError);
            return;
        }
        if (event.target.closest('[data-detail-manager-complete]')) {
            context.request('/reviews/manager-complete', {method: 'POST', body: {review_id: Number((page.data.review || {}).id || 0), manager_comment: (context.content.querySelector('[data-detail-manager-comment]') || {}).value || '', component_scores: []}})
                .then(function () { return load(context); }).catch(function (error) {
                    page.actionError = error && error.message ? error.message : String(error || 'Unable to complete this appraisal.');
                    renderBody(context);
                    P.lucide();
                });
            return;
        }
        var ownTask=event.target.closest('[data-hr-open-task]');if(ownTask){window.location.hash='performance-review-task-'+Number(ownTask.dataset.hrOpenTask||0);return;}
        var takeover=event.target.closest('[data-hr-takeover]');
        if(takeover){
            var taskId=Number(takeover.dataset.hrTakeover||0),field=context.content.querySelector('[data-hr-takeover-reason="'+taskId+'"]');
            var reason=field?String(field.value||'').trim():'';
            if(reason.length<8){page.actionError='Enter a reason of at least eight characters to document HR takeover.';renderBody(context);P.lucide();return;}
            takeover.disabled=true;
            context.request('/reviewer-tasks/'+taskId+'/hr-takeover',{method:'POST',body:{reason:reason}})
                .then(function(d){var newId=Number(((d||{}).task||{}).id||0);if(!newId)throw new Error('New reviewer task ID was not returned.'); window.location.hash='performance-review-task-'+newId;})
                .catch(function(error){page.actionError=error&&error.message?error.message:'Unable to take over reviewer task.';renderBody(context);P.lucide()});
            return;
        }
        if(event.target.closest('[data-detail-admin-override]')){page.adminOverrideEnabled=true;page.actionError='';renderBody(context);P.lucide();return;}
        if (event.target.closest('[data-detail-hr-claim]')) {
            var claim=event.target.closest('[data-detail-hr-claim]');
            claim.disabled=true;
            context.request('/hr-verifications/'+Number((page.data.review||{}).id||0)+'/claim',{method:'POST',body:{}})
                .then(function(){return load(context)})
                .catch(function(error){page.actionError=error&&error.message?error.message:'Unable to claim verification.';renderBody(context);P.lucide()});
            return;
        }
        if (event.target.closest('[data-detail-hr-return]')) { submitHrVerification(context, 'return_manager'); return; }
        if (event.target.closest('[data-detail-hr-save]')) { submitHrVerification(context, 'save'); return; }
        if (event.target.closest('[data-detail-hr-verify]')) { submitHrVerification(context, 'verify_finalize'); }
    });
    context.boot(load);
})(window, document);
