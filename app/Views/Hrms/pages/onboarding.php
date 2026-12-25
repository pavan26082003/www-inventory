<?php
if (!function_exists('hrms_rec_e')) { function hrms_rec_e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('hrms_rec_json')) { function hrms_rec_json($value) { return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); } }
$candidates = $candidates ?? [];
$tasks = $tasks ?? [];
$documents = $documents ?? [];
$reviews = $reviews ?? [];
$lookups = $lookups ?? [];
$endpoints = $endpoints ?? [];
if (!function_exists('hrms_rec_site_url')) { function hrms_rec_site_url($path) { return function_exists('site_url') ? site_url($path) : '/' . ltrim((string) $path, '/'); } }
$employeeIntakeLinkUrl = $employeeIntakeLinkUrl ?? hrms_rec_site_url('hrms/admin/talent/public-forms/create-link');
?>
<section class="rec-page rec-onboarding" data-rec-onboarding-page>
    <style>
        .rec-page{color:var(--ems-text);display:grid;gap:18px;max-width:100%;overflow:hidden}.rec-head{border:1px solid var(--ems-border-card);border-radius:var(--ems-radius-xl);background:linear-gradient(135deg,var(--ems-surface),var(--ems-surface-soft));box-shadow:var(--ems-shadow-card);padding:22px;display:flex;align-items:flex-start;justify-content:space-between;gap:16px}.rec-head h2{color:var(--ems-text-deep);font-size:clamp(24px,3vw,34px);font-weight:950;letter-spacing:-.05em;line-height:1}.rec-head p{margin-top:7px;color:var(--ems-muted);font-size:14px;font-weight:650;line-height:1.6}.rec-btn{height:40px;padding:0 13px;border-radius:14px;border:1px solid var(--ems-border-control);background:var(--ems-surface);color:var(--ems-text-deep);display:inline-flex;align-items:center;justify-content:center;gap:8px;font-size:12.5px;font-weight:850;white-space:nowrap}.rec-btn.primary{background:var(--ems-primary-gradient);border-color:transparent;color:#fff;box-shadow:var(--ems-shadow-pro)}.rec-btn.warn{color:var(--ems-orange);background:var(--ems-warning-soft)}.rec-btn svg{width:16px;height:16px}.rec-tabs{display:flex;gap:8px;flex-wrap:wrap}.rec-tab{height:36px;padding:0 12px;border-radius:999px;background:var(--ems-surface);border:1px solid var(--ems-border-control);color:var(--ems-muted);font-size:12px;font-weight:850}.rec-tab.is-active{color:#fff;background:var(--ems-primary-gradient);border-color:transparent}.rec-panel{display:none}.rec-panel.active{display:grid;gap:14px}.rec-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.rec-card{min-width:0;border:1px solid var(--ems-border-card);border-radius:20px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);padding:16px;display:grid;gap:12px}.rec-card h3{color:var(--ems-text-deep);font-size:15px;font-weight:950;letter-spacing:-.03em}.rec-card p,.rec-card small{color:var(--ems-muted);font-size:12.5px;font-weight:650;line-height:1.55}.rec-badge{display:inline-flex;align-items:center;justify-content:center;min-height:26px;padding:0 10px;border-radius:999px;font-size:11px;font-weight:900;text-transform:capitalize;color:var(--ems-primary);background:var(--ems-primary-soft);white-space:nowrap}.rec-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px;border:1px solid var(--ems-border-light);border-radius:16px;background:var(--ems-surface-soft)}.rec-row-main{min-width:0}.rec-row strong{display:block;color:var(--ems-text-deep);font-size:13.5px;font-weight:900;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.rec-row small{display:block;margin-top:3px}.rec-actions{display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end}.rec-empty{padding:30px;border:1px dashed var(--ems-border-control);border-radius:20px;background:var(--ems-surface-soft);text-align:center;color:var(--ems-muted);font-weight:750}.rec-modal{position:fixed;inset:0;z-index:2200;display:none;place-items:center;padding:20px;background:var(--ems-backdrop-bg);backdrop-filter:blur(4px)}.rec-modal.open{display:grid}.rec-dialog{width:min(760px,100%);max-height:min(90vh,760px);overflow:auto;border:1px solid var(--ems-border-card);border-radius:24px;background:var(--ems-surface);box-shadow:var(--ems-modal-shadow);padding:22px}.rec-dialog-head{display:flex;justify-content:space-between;gap:14px;align-items:flex-start;margin-bottom:16px}.rec-dialog-head strong{color:var(--ems-text-deep);font-size:20px;font-weight:950}.rec-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.rec-field{display:grid;gap:6px}.rec-field.full{grid-column:1/-1}.rec-field label{font-size:12px;font-weight:850;color:var(--ems-muted)}.rec-field input,.rec-field select,.rec-field textarea{width:100%;min-height:42px;border:1px solid var(--ems-border-control);border-radius:13px;background:var(--ems-control-bg);color:var(--ems-text-deep);padding:0 12px;outline:0}.rec-field textarea{min-height:90px;padding:11px 12px;resize:vertical}.rec-form-actions{grid-column:1/-1;display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-top:6px}.rec-toast{position:fixed;right:20px;bottom:20px;z-index:2600;max-width:360px;padding:12px 14px;border-radius:14px;background:#0f172a;color:#fff;box-shadow:0 16px 40px rgba(0,0,0,.22);font-size:13px;font-weight:750;opacity:0;transform:translateY(10px);pointer-events:none;transition:.2s}.rec-toast.show{opacity:1;transform:translateY(0)}@media(max-width:900px){.rec-grid{grid-template-columns:1fr}.rec-row{display:grid}.rec-actions{justify-content:flex-start}.rec-form{grid-template-columns:1fr}.rec-head{display:grid}}
    </style>

    <header class="rec-head">
        <div><h2>Onboarding</h2><p>Manage checklist, document metadata, joining setup, training/probation reviews and candidate-to-employee conversion.</p></div>
        <div class="rec-actions">
            <button class="rec-btn primary" type="button" data-open-intake><i data-lucide="link"></i> Send Employee Details Form</button>
            <a class="rec-btn" href="#recruitment-candidates"><i data-lucide="users"></i> Candidates</a>
        </div>
    </header>

    <div class="rec-tabs">
        <button class="rec-tab is-active" type="button" data-panel-tab="joiners">New Joiners</button>
        <button class="rec-tab" type="button" data-panel-tab="tasks">Checklist</button>
        <button class="rec-tab" type="button" data-panel-tab="documents">Documents</button>
        <button class="rec-tab" type="button" data-panel-tab="reviews">Probation Reviews</button>
    </div>

    <section class="rec-panel active" data-panel="joiners">
        <div class="rec-grid">
            <?php if (empty($candidates)): ?><div class="rec-empty">No onboarding candidates found.</div><?php endif; ?>
            <?php foreach ($candidates as $candidate): ?>
                <article class="rec-card">
                    <div class="rec-row">
                        <div class="rec-row-main"><strong><?= hrms_rec_e($candidate['full_name'] ?? 'Candidate'); ?></strong><small><?= hrms_rec_e($candidate['job_title'] ?? 'No job'); ?> · <?= hrms_rec_e(str_replace('_',' ', $candidate['stage'] ?? '')); ?></small></div>
                        <span class="rec-badge"><?= hrms_rec_e(str_replace('_',' ', $candidate['stage'] ?? '')); ?></span>
                    </div>
                    <p>Email: <?= hrms_rec_e($candidate['email'] ?? '—'); ?> · Phone: <?= hrms_rec_e($candidate['phone'] ?? '—'); ?></p>
                    <div class="rec-actions">
                        <button class="rec-btn" data-start-onboarding data-candidate-id="<?= (int)($candidate['id'] ?? 0); ?>" type="button"><i data-lucide="list-checks"></i> Start Checklist</button>
                        <?php if (($candidate['stage'] ?? '') !== 'converted_to_employee'): ?>
                            <button class="rec-btn primary" data-open-convert data-candidate-id="<?= (int)($candidate['id'] ?? 0); ?>" type="button"><i data-lucide="user-check"></i> Convert</button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="rec-panel" data-panel="tasks">
        <?php if (empty($tasks)): ?><div class="rec-empty">No onboarding tasks found. Start onboarding for a candidate.</div><?php endif; ?>
        <?php foreach ($tasks as $task): ?>
            <div class="rec-row">
                <div class="rec-row-main"><strong><?= hrms_rec_e($task['task_title'] ?? 'Task'); ?></strong><small><?= hrms_rec_e($task['candidate_name'] ?? 'Candidate'); ?> · Due <?= hrms_rec_e($task['due_date'] ?? 'not set'); ?></small></div>
                <div class="rec-actions"><span class="rec-badge"><?= hrms_rec_e(str_replace('_',' ', $task['status'] ?? 'pending')); ?></span><button class="rec-btn" type="button" data-task-status="completed" data-task-id="<?= (int)($task['id'] ?? 0); ?>">Complete</button><button class="rec-btn warn" type="button" data-task-status="not_required" data-task-id="<?= (int)($task['id'] ?? 0); ?>">Not Required</button></div>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="rec-panel" data-panel="documents">
        <div class="rec-row"><div class="rec-row-main"><strong>Document metadata</strong><small>For V1 this records file path/details. Real upload can be added after storage rules are finalized.</small></div><button class="rec-btn primary" type="button" data-open-document><i data-lucide="file-plus"></i> Add Document Record</button></div>
        <?php if (empty($documents)): ?><div class="rec-empty">No document records found.</div><?php endif; ?>
        <?php foreach ($documents as $doc): ?>
            <div class="rec-row"><div class="rec-row-main"><strong><?= hrms_rec_e($doc['document_name'] ?? 'Document'); ?></strong><small><?= hrms_rec_e($doc['candidate_name'] ?? 'Candidate'); ?> · <?= hrms_rec_e($doc['document_type'] ?? 'other'); ?> · <?= hrms_rec_e($doc['verification_status'] ?? 'pending'); ?></small></div><span class="rec-badge"><?= hrms_rec_e($doc['verification_status'] ?? 'pending'); ?></span></div>
        <?php endforeach; ?>
    </section>

    <section class="rec-panel" data-panel="reviews">
        <?php if (empty($reviews)): ?><div class="rec-empty">No probation/training reviews due yet.</div><?php endif; ?>
        <?php foreach ($reviews as $review): ?>
            <div class="rec-row"><div class="rec-row-main"><strong><?= hrms_rec_e($review['employee_name'] ?? 'Employee'); ?></strong><small><?= hrms_rec_e($review['review_type'] ?? 'review'); ?> due <?= hrms_rec_e($review['review_due_date'] ?? 'not set'); ?> · <?= hrms_rec_e($review['decision'] ?? 'hold'); ?></small></div><div class="rec-actions"><span class="rec-badge"><?= hrms_rec_e($review['status'] ?? 'pending'); ?></span><button class="rec-btn primary" type="button" data-confirm-employee data-user-id="<?= (int)($review['user_id'] ?? 0); ?>">Confirm</button></div></div>
        <?php endforeach; ?>
    </section>

    <div class="rec-modal" data-intake-modal><div class="rec-dialog"><div class="rec-dialog-head"><div><strong>Send Employee Details Form</strong><small>Verify the existing eFactor user and assign work details before sending the public intake form.</small></div><button class="rec-btn" type="button" data-close-modal><i data-lucide="x"></i></button></div>
        <form class="rec-form" method="post" action="<?= hrms_rec_e($employeeIntakeLinkUrl); ?>" data-intake-form>
            <input type="hidden" name="form_type" value="employee_intake">
            <input type="hidden" name="relation_mode" value="general">
            <input type="hidden" name="reference_type" value="employee_intake">
            <input type="hidden" name="is_reusable" value="0">
            <input type="hidden" name="max_submissions" value="1">
            <div class="rec-field full"><label>Form Title</label><input name="form_title" value="Employee Intake Form" placeholder="Employee Intake Form"></div>
            <div class="rec-field"><label>eFactor Registered Email *</label><input name="prefill_email" type="email" placeholder="name@company.com" required></div>
            <div class="rec-field"><label>eFactor Mobile Number</label><input name="prefill_mobile" placeholder="+91 98765 43210"></div>
            <div class="rec-field"><label>Branch *</label><select name="intended_branch_id" required><option value="">Select Branch</option><?php foreach (($lookups['branches'] ?? []) as $b): ?><option value="<?= (int)$b['id']; ?>"><?= hrms_rec_e($b['branch_name'] ?? ''); ?></option><?php endforeach; ?></select></div>
            <div class="rec-field"><label>Department *</label><select name="intended_department_id" required><option value="">Select Department</option><?php foreach (($lookups['departments'] ?? []) as $d): ?><option value="<?= (int)$d['id']; ?>"><?= hrms_rec_e($d['department_name'] ?? ''); ?></option><?php endforeach; ?></select></div>
            <div class="rec-field"><label>Designation *</label><select name="intended_designation_id" required><option value="">Select Designation</option><?php foreach (($lookups['designations'] ?? []) as $des): ?><option value="<?= (int)$des['id']; ?>"><?= hrms_rec_e($des['designation_name'] ?? ''); ?></option><?php endforeach; ?></select></div>
            <div class="rec-field"><label>Expected Joining Date *</label><input name="intended_joining_date" type="date" required></div>
            <div class="rec-field"><label>Expiry Date *</label><input name="expires_on" type="date" required></div>
            <div class="rec-field full"><label>Description</label><textarea name="form_description" placeholder="Please complete your employee intake details. This link is attached to your registered eFactor account."></textarea></div>
            <div class="rec-field full"><label>Generated Link</label><small data-intake-result>After eFactor verification, the secure public form link will appear here.</small></div>
            <div class="rec-form-actions"><button class="rec-btn" type="button" data-close-modal>Cancel</button><button class="rec-btn primary" type="submit" data-intake-submit>Generate Link</button></div>
        </form>
    </div></div>

    <div class="rec-modal" data-convert-modal><div class="rec-dialog"><div class="rec-dialog-head"><strong>Convert Candidate to Employee</strong><button class="rec-btn" type="button" data-close-modal><i data-lucide="x"></i></button></div>
        <form class="rec-form" data-convert-form><input type="hidden" name="candidate_id"><div class="rec-field"><label>Employee Code</label><input name="employee_code" placeholder="AUTO if empty"></div><div class="rec-field"><label>Joining Type</label><select name="joining_type"><option value="probation">Probation</option><option value="trainee">Trainee</option><option value="permanent">Permanent</option><option value="intern">Intern</option><option value="contract">Contract</option></select></div><div class="rec-field"><label>Joining Date</label><input name="joining_date" type="date"></div><div class="rec-field"><label>Reporting Manager</label><select name="reporting_manager_id"><option value="">None</option><?php foreach (($lookups['managers'] ?? []) as $m): ?><option value="<?= (int)$m['id']; ?>"><?= hrms_rec_e($m['display_name'] ?? ''); ?></option><?php endforeach; ?></select></div><div class="rec-field"><label>Branch</label><select name="branch_id"><option value="">Select</option><?php foreach (($lookups['branches'] ?? []) as $b): ?><option value="<?= (int)$b['id']; ?>"><?= hrms_rec_e($b['branch_name'] ?? ''); ?></option><?php endforeach; ?></select></div><div class="rec-field"><label>Department</label><select name="department_id"><option value="">Select</option><?php foreach (($lookups['departments'] ?? []) as $d): ?><option value="<?= (int)$d['id']; ?>"><?= hrms_rec_e($d['department_name'] ?? ''); ?></option><?php endforeach; ?></select></div><div class="rec-field"><label>Designation</label><select name="designation_id"><option value="">Select</option><?php foreach (($lookups['designations'] ?? []) as $des): ?><option value="<?= (int)$des['id']; ?>"><?= hrms_rec_e($des['designation_name'] ?? ''); ?></option><?php endforeach; ?></select></div><div class="rec-field"><label>Salary Template</label><select name="salary_template_id"><option value="">None</option><?php foreach (($lookups['salary_templates'] ?? []) as $t): ?><option value="<?= (int)$t['id']; ?>"><?= hrms_rec_e($t['template_name'] ?? ''); ?></option><?php endforeach; ?></select></div><div class="rec-field"><label>Monthly Gross</label><input name="monthly_gross" type="number" min="0"></div><div class="rec-field"><label>Training Months</label><input name="training_months" type="number" min="0" value="0"></div><div class="rec-field"><label>Probation Months</label><input name="probation_months" type="number" min="0" value="6"></div><div class="rec-form-actions"><button class="rec-btn" type="button" data-close-modal>Cancel</button><button class="rec-btn primary" type="submit">Convert Employee</button></div></form>
    </div></div>

    <div class="rec-modal" data-document-modal><div class="rec-dialog"><div class="rec-dialog-head"><strong>Add Document Record</strong><button class="rec-btn" type="button" data-close-modal><i data-lucide="x"></i></button></div>
        <form class="rec-form" data-document-form><div class="rec-field"><label>Candidate</label><select name="candidate_id" required><option value="">Select</option><?php foreach ($candidates as $c): ?><option value="<?= (int)$c['id']; ?>"><?= hrms_rec_e($c['full_name'] ?? ''); ?></option><?php endforeach; ?></select></div><div class="rec-field"><label>Document Type</label><input name="document_type" placeholder="pan, id_proof, bank"></div><div class="rec-field"><label>Document Name</label><input name="document_name" required></div><div class="rec-field"><label>File Path</label><input name="file_path" placeholder="uploads/hrms/..."></div><div class="rec-field"><label>Verification</label><select name="verification_status"><option value="pending">Pending</option><option value="verified">Verified</option><option value="rejected">Rejected</option></select></div><div class="rec-field full"><label>Remarks</label><textarea name="remarks"></textarea></div><div class="rec-form-actions"><button class="rec-btn" type="button" data-close-modal>Cancel</button><button class="rec-btn primary" type="submit">Save Document</button></div></form>
    </div></div>

    <div class="rec-toast" data-toast></div>
    <script>
        (function(){
            var root=document.currentScript.closest('[data-rec-onboarding-page]'); if(!root) return; var endpoints=<?= hrms_rec_json($endpoints); ?>; var toast=root.querySelector('[data-toast]');
            function showToast(msg,err){toast.textContent=msg||'';toast.style.background=err?'#b91c1c':'#0f172a';toast.classList.add('show');clearTimeout(root.__toast);root.__toast=setTimeout(function(){toast.classList.remove('show');},2600)}
            function post(url,data){return fetch(url,{method:'POST',credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json','Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams(data)}).then(function(r){return r.text().then(function(t){var j={};try{j=JSON.parse(t||'{}')}catch(e){throw new Error(t||'Invalid response')} if(!r.ok||j.success===false) throw new Error(j.message||'Request failed'); return j;});});}
            function closeAll(){root.querySelectorAll('.rec-modal').forEach(function(m){m.classList.remove('open')})}
            var employeeIntakeLinkUrl = <?= hrms_rec_json($employeeIntakeLinkUrl); ?>;
            var intakeModal=root.querySelector('[data-intake-modal]'), intakeForm=root.querySelector('[data-intake-form]'), intakeResult=root.querySelector('[data-intake-result]'), intakeSubmit=root.querySelector('[data-intake-submit]');
            var openIntakeBtn=root.querySelector('[data-open-intake]');
            if(openIntakeBtn){openIntakeBtn.addEventListener('click',function(){if(intakeForm) intakeForm.reset(); if(intakeResult) intakeResult.textContent='After eFactor verification, the secure public form link will appear here.'; if(intakeModal) intakeModal.classList.add('open');});}
            if(intakeForm){intakeForm.addEventListener('submit',function(e){e.preventDefault(); if(typeof intakeForm.reportValidity==='function'&&!intakeForm.reportValidity()) return; var original=intakeSubmit?intakeSubmit.textContent:''; if(intakeSubmit){intakeSubmit.disabled=true; intakeSubmit.textContent='Generating...';} var fd=new FormData(intakeForm); var expiresOn=fd.get('expires_on'); if(expiresOn&&!fd.get('expires_at')) fd.set('expires_at',expiresOn+' 23:59:59'); var data={}; Array.from(fd.entries()).forEach(function(p){data[p[0]]=p[1];}); post(employeeIntakeLinkUrl||intakeForm.action,data).then(function(payload){var d=payload.data||payload; var url=d.public_url||d.form_url||d.link||''; if(intakeResult) intakeResult.textContent=url||'Employee intake link generated.'; if(url&&navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(url).catch(function(){});} showToast(url?'Employee intake form link generated and copied.':'Employee intake form link generated.');}).catch(function(e){showToast(e.message,true)}).finally(function(){if(intakeSubmit){intakeSubmit.disabled=false; intakeSubmit.textContent=original||'Generate Link';}});});}
            root.querySelectorAll('[data-close-modal]').forEach(function(b){b.addEventListener('click',closeAll)}); root.querySelectorAll('.rec-modal').forEach(function(m){m.addEventListener('click',function(e){if(e.target===m) closeAll()})});
            root.querySelectorAll('[data-panel-tab]').forEach(function(btn){btn.addEventListener('click',function(){root.querySelectorAll('.rec-tab').forEach(function(t){t.classList.remove('is-active')});btn.classList.add('is-active');root.querySelectorAll('[data-panel]').forEach(function(p){p.classList.toggle('active',p.dataset.panel===btn.dataset.panelTab)})})});
            root.querySelectorAll('[data-start-onboarding]').forEach(function(btn){btn.addEventListener('click',function(){post(endpoints.start_onboarding,{candidate_id:btn.dataset.candidateId}).then(function(){showToast('Onboarding checklist started.');setTimeout(function(){window.renderCurrentRoute&&window.renderCurrentRoute()},500)}).catch(function(e){showToast(e.message,true)})})});
            var cModal=root.querySelector('[data-convert-modal]'), cForm=root.querySelector('[data-convert-form]'); root.querySelectorAll('[data-open-convert]').forEach(function(btn){btn.addEventListener('click',function(){cForm.reset();cForm.elements.candidate_id.value=btn.dataset.candidateId;cModal.classList.add('open')})}); cForm.addEventListener('submit',function(e){e.preventDefault(); if(!confirm('Convert this candidate to employee?')) return; var data={};Array.from(new FormData(cForm).entries()).forEach(function(p){data[p[0]]=p[1]});post(endpoints.convert_candidate,data).then(function(){showToast('Candidate converted.');closeAll();setTimeout(function(){window.renderCurrentRoute&&window.renderCurrentRoute()},500)}).catch(function(e){showToast(e.message,true)})});
            root.querySelectorAll('[data-task-status]').forEach(function(btn){btn.addEventListener('click',function(){post(endpoints.task_status,{task_id:btn.dataset.taskId,status:btn.dataset.taskStatus}).then(function(){showToast('Task updated.');setTimeout(function(){window.renderCurrentRoute&&window.renderCurrentRoute()},500)}).catch(function(e){showToast(e.message,true)})})});
            var dModal=root.querySelector('[data-document-modal]'), dForm=root.querySelector('[data-document-form]'); var openDocBtn=root.querySelector('[data-open-document]'); if(openDocBtn){openDocBtn.addEventListener('click',function(){dForm.reset();dModal.classList.add('open')});} dForm.addEventListener('submit',function(e){e.preventDefault();var data={};Array.from(new FormData(dForm).entries()).forEach(function(p){data[p[0]]=p[1]});post(endpoints.store_document,data).then(function(){showToast('Document record saved.');closeAll();setTimeout(function(){window.renderCurrentRoute&&window.renderCurrentRoute()},500)}).catch(function(e){showToast(e.message,true)})});
            root.querySelectorAll('[data-confirm-employee]').forEach(function(btn){btn.addEventListener('click',function(){if(!confirm('Confirm this employee as permanent?')) return;post(endpoints.confirm_employee,{user_id:btn.dataset.userId}).then(function(){showToast('Employee confirmed.');setTimeout(function(){window.renderCurrentRoute&&window.renderCurrentRoute()},500)}).catch(function(e){showToast(e.message,true)})})});
            if(window.lucide) window.lucide.createIcons();
        })();
    </script>
</section>
