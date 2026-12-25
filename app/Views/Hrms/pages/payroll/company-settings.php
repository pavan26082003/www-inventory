<?php
/** HRMS-owned payroll company configuration only. No individual salary or bank payloads. */
$cfgComponents = is_array($payrollConfigComponents ?? null) ? $payrollConfigComponents : array();
$cfgTemplates = is_array($payrollConfigTemplates ?? null) ? $payrollConfigTemplates : array();
$cfgPolicy = is_array($payrollCompanyPolicy ?? null) ? $payrollCompanyPolicy : array();
$cfgMonth = (string) ($payrollConfigMonth ?? date('Y-m-01'));
$cfgCanEdit = !empty($canEditPayrollConfig);
$cfgEsc = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
$cfgGroups = array(
    'fixed_earning' => 'Fixed earnings',
    'variable_earning' => 'Variable earnings',
    'employee_deduction' => 'Employee deductions',
    'employer_cost' => 'Employer costs',
    'reimbursement' => 'Reimbursements',
);
$cfgSaveUrl = function_exists('site_url') ? site_url('hrms/admin/payroll/components/save') : '/index.php/hrms/admin/payroll/components/save';
$cfgJson = json_encode($cfgComponents, JSON_HEX_TAG | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_APOS);
?>
<div class="pay-company" data-payroll-company-settings data-save-url="<?= $cfgEsc($cfgSaveUrl); ?>" data-csrf-name="<?= function_exists('csrf_token') ? $cfgEsc(csrf_token()) : ''; ?>" data-csrf-hash="<?= function_exists('csrf_hash') ? $cfgEsc(csrf_hash()) : ''; ?>">
<style>
.pay-company{padding:16px;display:grid;gap:14px;color:var(--ems-text);font-family:Outfit,var(--ems-font,system-ui)}
.pay-company *{box-sizing:border-box}.pay-company-head{display:flex;justify-content:space-between;align-items:start;gap:12px;flex-wrap:wrap}
.pay-company h2,.pay-company h3{margin:0;color:var(--ems-text-deep)}.pay-company h2{font-size:18px}.pay-company h3{font-size:14px}
.pay-company p{margin:4px 0 0;color:var(--ems-muted);font-size:12px;line-height:1.5}
.pay-company-panel{border:1px solid var(--ems-border);border-radius:8px;background:var(--ems-surface);overflow:hidden}
.pay-company-panel>header{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:13px 14px;border-bottom:1px solid var(--ems-border-light)}
.pay-company-body{padding:12px 14px}.pay-company-count{font-size:12px;color:var(--ems-muted)}
.pay-company-table-wrap{overflow-x:auto}.pay-company table{border-collapse:collapse;width:100%;font-size:12px;min-width:640px}
.pay-company th,.pay-company td{text-align:left;padding:11px 10px;border-bottom:1px solid var(--ems-border-light);vertical-align:middle}
.pay-company th{background:var(--ems-surface-soft);font-weight:600;font-size:11px;color:var(--ems-muted)}
.pay-company tr:last-child td{border-bottom:0}.pay-company small{display:block;color:var(--ems-muted);margin-top:3px}
.pay-company-amount{text-align:right!important;white-space:nowrap}.pay-company-btn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);padding:7px 11px;font:inherit;font-size:12px;font-weight:600;cursor:pointer}
.pay-company-btn:hover{background:var(--ems-control-hover-bg)}.pay-company-btn.primary{color:var(--ems-on-primary);background:var(--ems-primary);border-color:var(--ems-primary)}
.pay-company-btn:disabled{opacity:.5;cursor:not-allowed}.pay-company-pill{border-radius:5px;padding:3px 6px;background:var(--ems-surface-soft);color:var(--ems-muted);display:inline-flex;font-size:11px}
.pay-company-search{width:min(320px,100%);min-height:36px;background:var(--ems-control-bg);border:1px solid var(--ems-border-control);border-radius:6px;color:var(--ems-text);font:inherit;font-size:12px;padding:6px 10px}
.pay-company-subsection{display:grid;gap:8px}.pay-company-policy{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.pay-company-info{border:1px solid var(--ems-border-light);border-radius:6px;padding:10px;background:var(--ems-surface-soft)}.pay-company-info span{display:block;color:var(--ems-muted);font-size:11px}.pay-company-info strong{display:block;margin-top:4px;font-size:14px}
.pay-company-empty{padding:20px;text-align:center;color:var(--ems-muted);font-size:12px}
.pay-company-overlay[hidden]{display:none!important}.pay-company-overlay{position:fixed;inset:0;z-index:1900;display:grid;place-items:center;padding:16px;background:var(--ems-overlay-bg,var(--ems-surface-soft))}
.pay-company-dialog{width:min(670px,100%);max-height:90vh;overflow:auto;border:1px solid var(--ems-border);border-radius:8px;padding:16px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.pay-company-dialog header,.pay-company-dialog footer{display:flex;align-items:center;justify-content:space-between;gap:10px}.pay-company-dialog footer{margin-top:14px;justify-content:flex-end}
.pay-company-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:14px}.pay-company-field{display:grid;gap:4px;min-width:0}
.pay-company-field label{font-size:11px;color:var(--ems-muted)}.pay-company-field input,.pay-company-field select{width:100%;padding:9px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);font:inherit;font-size:12px}
.pay-company-feedback{font-size:12px;min-height:15px;color:var(--ems-muted)}.pay-company-feedback.error{color:var(--ems-red)}
@media(max-width:900px){.pay-company-policy{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:640px){.pay-company-fields,.pay-company-policy{grid-template-columns:1fr}}
</style>
<div class="pay-company-head">
    <div><h2>Company Payroll Settings</h2><p>Reusable salary components, company templates and effective statutory policy. Individual salary assignments remain under Employee Details.</p></div>
</div>
<section class="pay-company-panel">
    <header><div><h3>Salary Components</h3><p>Company-level definitions used by payroll, grouped by purpose.</p></div><div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap"><span class="pay-company-count"><?= count($cfgComponents); ?> definitions</span><?php if ($cfgCanEdit): ?><button type="button" class="pay-company-btn primary" data-config-edit="new"><i data-lucide="plus"></i> Add Component</button><?php endif; ?></div></header>
    <div class="pay-company-body pay-company-subsection">
        <input type="search" class="pay-company-search" data-config-filter placeholder="Search component name, key or group" aria-label="Search salary components">
        <div class="pay-company-table-wrap"><table><thead><tr><th>Component</th><th>Group</th><th>Calculation</th><th>Status</th><th class="pay-company-amount">Value</th><?php if ($cfgCanEdit): ?><th>Action</th><?php endif; ?></tr></thead><tbody>
        <?php foreach ($cfgComponents as $row): ?>
        <?php
            $group = (string) ($row['component_group'] ?? 'variable_earning');
            $mode = (string) ($row['calculation_type'] ?? 'fixed');
            $pct = (float) ($row['percentage_value'] ?? 0);
            $amount = (float) ($row['amount'] ?? 0);
            $value = $mode === 'percentage' ? number_format($pct, 2) . '%' : ($mode === 'fixed' ? '₹' . number_format($amount, 2) : 'Source / rule');
        ?>
        <tr data-config-row data-search="<?= $cfgEsc(strtolower(($row['component_name'] ?? '') . ' ' . ($row['component_key'] ?? '') . ' ' . $group)); ?>">
            <td><strong><?= $cfgEsc($row['component_name'] ?? 'Unnamed'); ?></strong><small><?= $cfgEsc($row['component_key'] ?? ''); ?></small></td>
            <td><?= $cfgEsc($cfgGroups[$group] ?? $group); ?></td><td><?= $cfgEsc(ucwords(str_replace('_', ' ', $mode))); ?></td>
            <td><span class="pay-company-pill"><?= $cfgEsc(ucfirst((string) ($row['status'] ?? 'active'))); ?></span></td>
            <td class="pay-company-amount"><?= $cfgEsc($value); ?></td>
            <?php if ($cfgCanEdit): ?><td><button type="button" class="pay-company-btn" data-config-edit="<?= (int) ($row['id'] ?? 0); ?>" <?= empty($row['schema_ready']) ? 'disabled title="Database definition not available"' : ''; ?>>Edit</button></td><?php endif; ?>
        </tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php if (!$cfgComponents): ?><div class="pay-company-empty">No salary components are available for this company.</div><?php endif; ?>
    </div>
</section>
<section class="pay-company-panel">
    <header><div><h3>Salary Templates</h3><p>Reusable structures for Employee Setup. Assign or revise an individual employee's salary in their profile.</p></div><span class="pay-company-count"><?= count($cfgTemplates); ?> templates</span></header>
    <?php if ($cfgTemplates): ?>
    <div class="pay-company-table-wrap"><table><thead><tr><th>Template</th><th>Status</th><th class="pay-company-amount">Monthly gross</th><th class="pay-company-amount">Assigned employees</th></tr></thead><tbody>
    <?php foreach ($cfgTemplates as $template): ?><tr><td><strong><?= $cfgEsc($template['template_name'] ?? 'Template'); ?></strong><small><?= $cfgEsc($template['template_code'] ?? ''); ?></small></td><td><?= $cfgEsc(ucfirst((string) ($template['status'] ?? 'active'))); ?></td><td class="pay-company-amount">₹<?= number_format((float) ($template['monthly_gross'] ?? 0), 2); ?></td><td class="pay-company-amount"><?= number_format((int) ($template['assigned_employees'] ?? 0)); ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><div class="pay-company-empty">No reusable salary templates have been defined.</div><?php endif; ?>
</section>
<section class="pay-company-panel">
    <header><div><h3>Effective Statutory Policy</h3><p>Company policy used for <?= $cfgEsc(date('F Y', strtotime($cfgMonth))); ?>. Actual deductions also depend on each employee's applicable setup.</p></div><span class="pay-company-pill">Read-only policy summary</span></header>
    <?php if ($cfgPolicy): ?>
        <div class="pay-company-body pay-company-policy">
            <?php foreach (array(
                array('PF', 'pf_enabled', 'pf_employee_percent', 'pf_employer_percent'),
                array('ESI', 'esi_enabled', 'esi_employee_percent', 'esi_employer_percent'),
                array('Professional Tax', 'professional_tax_enabled', null, null),
                array('TDS', 'tds_enabled', null, null),
            ) as $r): ?>
                <div class="pay-company-info"><span><?= $cfgEsc($r[0]); ?></span><strong><?= !empty($cfgPolicy[$r[1]]) ? 'Enabled' : 'Disabled'; ?></strong>
                <?php if ($r[2] !== null && isset($cfgPolicy[$r[2]])): ?><small>Employee <?= $cfgEsc($cfgPolicy[$r[2]]); ?>% · Employer <?= $cfgEsc($cfgPolicy[$r[3]] ?? '—'); ?>%</small><?php endif; ?></div>
            <?php endforeach; ?>
        </div>
        <p style="padding:0 14px 14px">Policy effective from <?= $cfgEsc($cfgPolicy['effective_from'] ?? '—'); ?>. Rates and legal compliance must be reviewed before production use.</p>
    <?php else: ?><div class="pay-company-empty">No effective company statutory policy was found for this period. Confirm the existing HRMS company settings before processing payroll.</div><?php endif; ?>
</section>
<?php if ($cfgCanEdit): ?>
<div class="pay-company-overlay" data-config-overlay hidden>
    <form class="pay-company-dialog" data-config-form role="dialog" aria-modal="true" aria-label="Edit salary component">
        <header><h3 data-config-title>Salary Component</h3><button type="button" class="pay-company-btn" data-config-close aria-label="Close editor"><i data-lucide="x"></i></button></header>
        <input type="hidden" name="id" value="">
        <div class="pay-company-fields">
            <div class="pay-company-field"><label for="config-name">Component name</label><input id="config-name" name="component_name" maxlength="120" required></div>
            <div class="pay-company-field"><label for="config-key">Component key</label><input id="config-key" name="component_key" maxlength="80" placeholder="Example: travel_allowance"></div>
            <div class="pay-company-field"><label for="config-group">Group</label><select id="config-group" name="component_group"><?php foreach ($cfgGroups as $id => $label): ?><option value="<?= $cfgEsc($id); ?>"><?= $cfgEsc($label); ?></option><?php endforeach; ?></select></div>
            <div class="pay-company-field"><label for="config-source">Source</label><select id="config-source" name="source_module"><?php foreach (array('salary_structure', 'payroll', 'attendance', 'recruitment', 'performance', 'field_operations', 'leave_exit') as $value): ?><option value="<?= $cfgEsc($value); ?>"><?= $cfgEsc(ucwords(str_replace('_', ' ', $value))); ?></option><?php endforeach; ?></select></div>
            <div class="pay-company-field"><label for="config-type">Calculation</label><select id="config-type" name="calculation_type"><?php foreach (array('fixed','percentage','source_amount','statutory','configured') as $value): ?><option value="<?= $cfgEsc($value); ?>"><?= $cfgEsc(ucwords(str_replace('_', ' ', $value))); ?></option><?php endforeach; ?></select></div>
            <div class="pay-company-field"><label for="config-base">Calculation base</label><select id="config-base" name="calculation_base"><?php foreach (array('none','basic','gross','ctc','payable_days','approved_amount') as $value): ?><option value="<?= $cfgEsc($value); ?>"><?= $cfgEsc(ucwords(str_replace('_', ' ', $value))); ?></option><?php endforeach; ?></select></div>
            <div class="pay-company-field"><label for="config-amount">Fixed amount (₹)</label><input type="number" min="0" step="0.01" id="config-amount" name="amount" value="0"></div>
            <div class="pay-company-field"><label for="config-pct">Percentage (%)</label><input type="number" min="0" max="100" step="0.01" id="config-pct" name="percentage_value" value="0"></div>
            <div class="pay-company-field"><label for="config-frequency">Frequency</label><select id="config-frequency" name="frequency"><?php foreach (array('monthly','one_time','per_event','per_payroll') as $value): ?><option value="<?= $cfgEsc($value); ?>"><?= $cfgEsc(ucwords(str_replace('_', ' ', $value))); ?></option><?php endforeach; ?></select></div>
            <div class="pay-company-field"><label for="config-eligibility">Eligibility</label><select id="config-eligibility" name="eligibility_mode"><?php foreach (array('all','salary_structure','source_driven') as $value): ?><option value="<?= $cfgEsc($value); ?>"><?= $cfgEsc(ucwords(str_replace('_', ' ', $value))); ?></option><?php endforeach; ?></select></div>
            <div class="pay-company-field"><label for="config-status">Status</label><select id="config-status" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
        </div>
        <p class="pay-company-feedback" data-config-feedback role="status" aria-live="polite"></p>
        <footer><button type="button" class="pay-company-btn" data-config-close>Cancel</button><button type="submit" class="pay-company-btn primary" data-config-submit>Save Component</button></footer>
    </form>
</div>
<script type="application/json" data-config-data><?= $cfgJson ?: '[]'; ?></script>
<script>
(function(){'use strict';
 var root=document.querySelector('[data-payroll-company-settings]');if(!root||root.dataset.bound==='1')return;root.dataset.bound='1';
 var components=[];try{components=JSON.parse(root.querySelector('[data-config-data]').textContent)||[]}catch(e){}
 var overlay=root.querySelector('[data-config-overlay]'),form=root.querySelector('[data-config-form]'),feedback=root.querySelector('[data-config-feedback]'),saving=false;
 function field(name){return form.elements.namedItem(name)}
 function open(id){var item=id==='new'?null:components.find(function(x){return Number(x.id)===Number(id)});if(id!=='new'&&!item)return;
  form.reset();field('id').value=item?item.id:'';
  ['component_name','component_key','component_group','source_module','calculation_type','calculation_base','amount','percentage_value','frequency','eligibility_mode','status'].forEach(function(k){if(item&&item[k]!==undefined&&field(k))field(k).value=item[k]});
  // Locked system components may change their configured amount or status, not the calculation identity.
  var locked=!!(item&&Number(item.is_locked)===1);
  ['component_key','component_group','source_module','calculation_type','calculation_base','frequency','eligibility_mode'].forEach(function(k){if(field(k))field(k).disabled=locked});
  root.querySelector('[data-config-title]').textContent=item?'Edit Salary Component':'Add Salary Component';feedback.textContent='';feedback.classList.remove('error');overlay.hidden=false;field('component_name').focus();
 }
 root.addEventListener('click',function(e){var button=e.target.closest('[data-config-edit]');if(button&&root.contains(button)){open(button.getAttribute('data-config-edit'));return}if(e.target.closest('[data-config-close]')&&!saving){overlay.hidden=true}});
 root.addEventListener('keydown',function(e){if(e.key==='Escape'&&!saving)overlay.hidden=true});
 var filter=root.querySelector('[data-config-filter]');if(filter)filter.addEventListener('input',function(){var q=filter.value.toLowerCase().trim();root.querySelectorAll('[data-config-row]').forEach(function(r){r.hidden=q!==''&&!r.getAttribute('data-search').includes(q)})});
 form.addEventListener('submit',function(e){e.preventDefault();if(saving)return;
  var data=new URLSearchParams(new FormData(form));
  // Disabled fields must be submitted explicitly so existing definition values are retained.
  ['component_key','component_group','source_module','calculation_type','calculation_base','frequency','eligibility_mode'].forEach(function(k){if(!data.has(k)&&field(k))data.set(k,field(k).value)});
  if(root.dataset.csrfName)data.set(root.dataset.csrfName,root.dataset.csrfHash);
  saving=true;feedback.textContent='Saving…';feedback.classList.remove('error');var button=root.querySelector('[data-config-submit]');button.disabled=true;
  fetch(root.dataset.saveUrl,{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','Content-Type':'application/x-www-form-urlencoded'},body:data.toString()})
   .then(function(r){return r.json().then(function(x){if(!r.ok||x.success!==true)throw new Error(x.message||'Could not save component.');return x})})
   .then(function(){overlay.hidden=true;var panel=root.closest('[data-payroll-panel]');if(panel){panel.removeAttribute('data-loaded');if(window.HRMSPayroll)window.HRMSPayroll.show('settings')}else if(window.HRMS_ADMIN&&window.HRMS_ADMIN.renderCurrentRoute){window.HRMS_ADMIN.renderCurrentRoute()}})
   .catch(function(err){feedback.classList.add('error');feedback.textContent=err.message||'Unable to save. Verify your permissions.'})
   .finally(function(){saving=false;button.disabled=false});
 });
})();
</script>
<?php endif; ?>
</div>
