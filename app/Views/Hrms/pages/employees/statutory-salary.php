<?php
$active = null;
$today = date('Y-m-d');
foreach ($salaryStructures as $structureRow) {
    if (($structureRow['status'] ?? '') === 'active') {
        $active = $structureRow;
        break;
    }
}
$gross = (float) ($active['monthly_gross'] ?? 0);
$revisionStart = $active ? date('Y-m-d', strtotime((string) ($active['effective_from'] ?? $today) . ' +1 day')) : $today;
if ($revisionStart < $today) {
    $revisionStart = $today;
}
$basic = (float) ($active['basic_amount'] ?? 0);
$hra = (float) ($active['hra_amount'] ?? 0);
$da = (float) ($active['da_amount'] ?? 0);
$conveyance = (float) ($active['conveyance_amount'] ?? 0);
$medical = (float) ($active['medical_amount'] ?? 0);
$special = (float) ($active['special_allowance_amount'] ?? 0);
$shiftAllow = (float) ($active['shift_allowance_amount'] ?? 0);
$otherAllow = (float) ($active['other_allowance_amount'] ?? 0);
$fixedIncentive = (float) ($active['fixed_incentive_amount'] ?? 0);
$otherEarn = (float) ($active['other_earnings_detail'] ?? 0);
$loanAdvance = (float) ($active['loan_advance_amount'] ?? 0);
$insuranceAmt = (float) ($active['insurance_amount'] ?? 0);
$canteenAmt = (float) ($active['canteen_transport_amount'] ?? 0);
$otherDed = (float) ($active['other_deduction_amount'] ?? 0);
$vpfAmt = (float) ($active['vpf_monthly_amount'] ?? 0);
$ptAmt = (float) ($active['professional_tax_amount'] ?? 0);
$tdsAmt = (float) ($active['tds_monthly_amount'] ?? 0);
$monthlyCtc = (float) ($active['monthly_ctc'] ?? $gross);
$allowance = $otherAllow > 0 ? $otherAllow : max(0, $gross - $basic - $hra - $da - $conveyance - $medical - $special - $shiftAllow - $fixedIncentive - $otherEarn);
$salaryTemplates = is_array($salaryTemplates ?? null) ? $salaryTemplates : array();
$latestNet = 0.0;
$latestDeductions = 0.0;
$hasProcessedPay = !empty($employeePayrollHistory[0]);
if ($hasProcessedPay) {
    $latestNet = (float) ($employeePayrollHistory[0]['net_payable'] ?? 0);
    $latestDeductions = (float) ($employeePayrollHistory[0]['employee_deduction_total'] ?? 0);
}
$statutoryState = 'Not configured';
foreach ($setupSections as $setupSection) {
    if (($setupSection['key'] ?? '') === 'statutory') {
        $statutoryState = (string) $setupSection['state'];
    }
}
$salaryState = $active ? 'Salary assigned' : 'Salary not assigned';
foreach ($setupSections as $setupSection) {
    if (($setupSection['key'] ?? '') === 'salary') {
        $salaryState = (string) $setupSection['state'];
    }
}
?>
<?php if (!empty($canViewStatutory)): ?>
<article class="er-setup-card" data-er-setup="statutory">
    <button type="button" class="er-setup-toggle" data-er-setup-toggle="statutory">
        <i data-lucide="scale"></i>
        <span class="er-setup-copy"><strong>03 — Statutory &amp; Tax</strong><span>PF, ESI, professional tax, LWF and employee tax information.</span></span>
        <span class="er-chip"><?= er1_esc($statutoryState); ?></span>
        <i data-lucide="chevron-down"></i>
    </button>
    <div class="er-setup-body" data-er-setup-body="statutory" <?= $setupNextKey === 'statutory' ? '' : 'hidden'; ?>>
        <?php if (!empty($factorStatutoryDenied)): ?>
            <div class="er-empty">
                <i data-lucide="lock-keyhole"></i>
                <strong><?= er1_esc(function_exists('er1_factor_failure_label') ? er1_factor_failure_label($factorStatutoryMessage) : 'Access Restricted'); ?></strong>
                <span><?= er1_esc($factorStatutoryMessage !== '' ? $factorStatutoryMessage : 'You do not have permission to read this sensitive data.'); ?></span>
            </div>
        <?php elseif ($canManageStatutory && $statutorySaveUrl !== ''): ?>
            <form class="er-fill" method="post" action="<?= er1_esc($statutorySaveUrl); ?>" data-er-statutory-form data-save-url="<?= er1_esc($statutorySaveUrl); ?>">
                <p class="er-fill-help">These identifiers belong to the employee. Company contribution rates stay in Payroll settings. A draft can be saved before every field is known.</p>
                <section class="er-fill-section">
                    <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="landmark"></i></span> Provident Fund</div>
                    <div class="er-fill-grid">
                        <label class="er-fill-field"><span>Applicability</span><select class="er-select" name="pf_applicable"><option value="">Not set</option><option value="1" <?= ((string) ($statutoryProfile['pf_applicable'] ?? '') === '1') ? 'selected' : ''; ?>>Applicable</option><option value="0" <?= ((string) ($statutoryProfile['pf_applicable'] ?? '') === '0') ? 'selected' : ''; ?>>Not applicable</option></select></label>
                        <label class="er-fill-field"><span>UAN</span><input class="er-input" name="uan" inputmode="numeric" maxlength="12" value="<?= er1_esc($statutoryProfile['uan'] ?? ''); ?>"></label>
                        <label class="er-fill-field"><span>PF member ID</span><input class="er-input" name="pf_member_id" value="<?= er1_esc($statutoryProfile['pf_member_id'] ?? ''); ?>"></label>
                        <label class="er-fill-field"><span>Enrollment date</span><input class="er-input" type="date" name="pf_enrollment_date" value="<?= er1_esc($statutoryProfile['pf_enrollment_date'] ?? ''); ?>"></label>
                        <label class="er-fill-field"><span>EPS eligible</span><select class="er-select" name="eps_eligible"><option value="">Not set</option><option value="1" <?= ((string) ($statutoryProfile['eps_eligible'] ?? '') === '1') ? 'selected' : ''; ?>>Yes</option><option value="0" <?= ((string) ($statutoryProfile['eps_eligible'] ?? '') === '0') ? 'selected' : ''; ?>>No</option></select></label>
                    </div>
                </section>
                <section class="er-fill-section">
                    <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="heart-pulse"></i></span> Employee State Insurance</div>
                    <div class="er-fill-grid">
                        <label class="er-fill-field"><span>Applicability</span><select class="er-select" name="esi_applicable"><option value="">Not set</option><option value="1" <?= ((string) ($statutoryProfile['esi_applicable'] ?? '') === '1') ? 'selected' : ''; ?>>Applicable</option><option value="0" <?= ((string) ($statutoryProfile['esi_applicable'] ?? '') === '0') ? 'selected' : ''; ?>>Not applicable</option></select></label>
                        <label class="er-fill-field"><span>ESI number</span><input class="er-input" name="esi_number" value="<?= er1_esc($statutoryProfile['esi_number'] ?? ''); ?>"></label>
                        <label class="er-fill-field"><span>Enrollment date</span><input class="er-input" type="date" name="esi_enrollment_date" value="<?= er1_esc($statutoryProfile['esi_enrollment_date'] ?? ''); ?>"></label>
                        <label class="er-fill-field"><span>Coverage</span><input class="er-input" name="esi_coverage_status" value="<?= er1_esc($statutoryProfile['esi_coverage_status'] ?? ''); ?>"></label>
                    </div>
                </section>
                <section class="er-fill-section">
                    <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="map-pin"></i></span> Professional Tax &amp; LWF</div>
                    <div class="er-fill-grid">
                        <label class="er-fill-field"><span>Work state</span><input class="er-input" name="work_state" value="<?= er1_esc($statutoryProfile['work_state'] ?? ''); ?>"></label>
                        <label class="er-fill-field"><span>PT applicability</span><select class="er-select" name="pt_applicable"><option value="">Not set</option><option value="1" <?= ((string) ($statutoryProfile['pt_applicable'] ?? '') === '1') ? 'selected' : ''; ?>>Applicable</option><option value="0" <?= ((string) ($statutoryProfile['pt_applicable'] ?? '') === '0') ? 'selected' : ''; ?>>Not applicable</option></select></label>
                        <label class="er-fill-field"><span>LWF applicability</span><select class="er-select" name="lwf_applicable"><option value="">Not set</option><option value="1" <?= ((string) ($statutoryProfile['lwf_applicable'] ?? '') === '1') ? 'selected' : ''; ?>>Applicable</option><option value="0" <?= ((string) ($statutoryProfile['lwf_applicable'] ?? '') === '0') ? 'selected' : ''; ?>>Not applicable</option></select></label>
                        <label class="er-fill-field is-full"><span>Exemption note</span><input class="er-input" name="pt_exemption_note" value="<?= er1_esc($statutoryProfile['pt_exemption_note'] ?? ''); ?>"></label>
                    </div>
                </section>
                <section class="er-fill-section">
                    <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="receipt"></i></span> Income Tax</div>
                    <div class="er-fill-grid">
                        <label class="er-fill-field"><span>PAN</span><input class="er-input" name="pan" maxlength="10" value="<?= er1_esc($statutoryProfile['pan'] ?? ''); ?>"></label>
                        <label class="er-fill-field"><span>Tax regime</span><select class="er-select" name="tax_regime"><option value="">Not set</option><option value="new" <?= (($statutoryProfile['tax_regime'] ?? '') === 'new') ? 'selected' : ''; ?>>New</option><option value="old" <?= (($statutoryProfile['tax_regime'] ?? '') === 'old') ? 'selected' : ''; ?>>Old</option></select></label>
                        <label class="er-fill-field"><span>Financial year</span><input class="er-input" name="tax_financial_year" placeholder="2026-2027" value="<?= er1_esc($statutoryProfile['tax_financial_year'] ?? ''); ?>"></label>
                        <label class="er-fill-field"><span>Profile status</span><select class="er-select" name="status">
                            <?php foreach (array('draft' => 'Save as draft', 'pending_information' => 'Pending information', 'needs_review' => 'Needs review', 'ready' => 'Ready') as $value => $label): ?>
                                <option value="<?= er1_esc($value); ?>" <?= (($statutoryProfile['status'] ?? 'draft') === $value) ? 'selected' : ''; ?>><?= er1_esc($label); ?></option>
                            <?php endforeach; ?>
                        </select></label>
                    </div>
                </section>
                <div class="er-fill-actions">
                    <p class="er-form-error" data-er-statutory-error hidden></p>
                    <button type="submit" class="er-btn is-primary" disabled>Save statutory profile</button>
                </div>
            </form>
        <?php else: ?>
            <p class="er-card-note">PF <?= ((string) ($statutoryProfile['pf_applicable'] ?? '') === '1') ? 'applicable' : (((string) ($statutoryProfile['pf_applicable'] ?? '') === '0') ? 'not applicable' : 'not set'); ?>. ESI <?= ((string) ($statutoryProfile['esi_applicable'] ?? '') === '1') ? 'applicable' : (((string) ($statutoryProfile['esi_applicable'] ?? '') === '0') ? 'not applicable' : 'not set'); ?>. Identifiers are masked for this access level.</p>
        <?php endif; ?>
    </div>
</article>
<?php endif; ?>
<?php if (!empty($canViewSalary)): ?>
<article class="er-setup-card" data-er-setup="salary">
    <button type="button" class="er-setup-toggle" data-er-setup-toggle="salary">
        <i data-lucide="wallet-cards"></i>
        <span class="er-setup-copy"><strong>04 — Salary Structure</strong><span>CTC, earnings, deductions and salary revisions for this employee.</span></span>
        <span class="er-chip"><?= er1_esc($salaryState); ?></span>
        <i data-lucide="chevron-down"></i>
    </button>
    <div class="er-setup-body" data-er-setup-body="salary" <?= $setupNextKey === 'salary' ? '' : 'hidden'; ?>>
        <?php if (!$active && !$salaryStructures): ?>
            <div class="er-empty"><i data-lucide="wallet-cards"></i><strong>No salary structure has been assigned.</strong><span>Assign salary here. This employee is already selected.</span></div>
        <?php else: ?>
            <div class="er-setup-metrics">
                <div class="er-setup-metric"><span>Monthly CTC</span><strong><?= er1_esc(number_format($monthlyCtc, 2)); ?></strong></div>
                <div class="er-setup-metric"><span>Monthly gross</span><strong><?= er1_esc(number_format($gross, 2)); ?></strong></div>
                <div class="er-setup-metric"><span>Annual CTC</span><strong><?= er1_esc(number_format($monthlyCtc * 12, 2)); ?></strong></div>
                <div class="er-setup-metric"><span>Last processed net</span><strong><?= $hasProcessedPay ? er1_esc(number_format($latestNet, 2)) : 'Not processed'; ?></strong></div>
            </div>
            <p class="er-card-note">CTC, gross and earnings come from the saved salary structure. Last processed deductions and net are historical payroll results, not next-month estimates. Employer contributions are cost items and are never deducted from employee net pay.</p>
            <table class="er-setup-register">
                <thead><tr><th>Component</th><th>Type</th><th>Monthly</th><th>Annual</th></tr></thead>
                <tbody>
                    <tr><td data-er-cell="Component">Basic Salary</td><td data-er-cell="Type">Earning</td><td data-er-cell="Monthly"><?= er1_esc(number_format($basic, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($basic * 12, 2)); ?></td></tr>
                    <tr><td data-er-cell="Component">House Rent Allowance</td><td data-er-cell="Type">Earning</td><td data-er-cell="Monthly"><?= er1_esc(number_format($hra, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($hra * 12, 2)); ?></td></tr>
                    <?php if ($da > 0): ?><tr><td data-er-cell="Component">Dearness Allowance</td><td data-er-cell="Type">Earning</td><td data-er-cell="Monthly"><?= er1_esc(number_format($da, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($da * 12, 2)); ?></td></tr><?php endif; ?>
                    <?php if ($conveyance > 0): ?><tr><td data-er-cell="Component">Conveyance / Transport</td><td data-er-cell="Type">Earning</td><td data-er-cell="Monthly"><?= er1_esc(number_format($conveyance, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($conveyance * 12, 2)); ?></td></tr><?php endif; ?>
                    <?php if ($medical > 0): ?><tr><td data-er-cell="Component">Medical Allowance</td><td data-er-cell="Type">Earning</td><td data-er-cell="Monthly"><?= er1_esc(number_format($medical, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($medical * 12, 2)); ?></td></tr><?php endif; ?>
                    <?php if ($special > 0): ?><tr><td data-er-cell="Component">Special Allowance</td><td data-er-cell="Type">Earning</td><td data-er-cell="Monthly"><?= er1_esc(number_format($special, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($special * 12, 2)); ?></td></tr><?php endif; ?>
                    <?php if ($shiftAllow > 0): ?><tr><td data-er-cell="Component">Shift Allowance</td><td data-er-cell="Type">Earning</td><td data-er-cell="Monthly"><?= er1_esc(number_format($shiftAllow, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($shiftAllow * 12, 2)); ?></td></tr><?php endif; ?>
                    <tr><td data-er-cell="Component">Other allowance</td><td data-er-cell="Type">Earning</td><td data-er-cell="Monthly"><?= er1_esc(number_format($allowance, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($allowance * 12, 2)); ?></td></tr>
                    <?php if ($fixedIncentive > 0): ?><tr><td data-er-cell="Component">Fixed incentive</td><td data-er-cell="Type">Earning</td><td data-er-cell="Monthly"><?= er1_esc(number_format($fixedIncentive, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($fixedIncentive * 12, 2)); ?></td></tr><?php endif; ?>
                    <?php if ($otherEarn > 0): ?><tr><td data-er-cell="Component">Other earnings</td><td data-er-cell="Type">Earning</td><td data-er-cell="Monthly"><?= er1_esc(number_format($otherEarn, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($otherEarn * 12, 2)); ?></td></tr><?php endif; ?>
                    <?php if ($loanAdvance > 0): ?><tr><td data-er-cell="Component">Loan / advance recovery</td><td data-er-cell="Type">Deduction</td><td data-er-cell="Monthly"><?= er1_esc(number_format($loanAdvance, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($loanAdvance * 12, 2)); ?></td></tr><?php endif; ?>
                    <?php if ($insuranceAmt > 0): ?><tr><td data-er-cell="Component">Insurance</td><td data-er-cell="Type">Deduction</td><td data-er-cell="Monthly"><?= er1_esc(number_format($insuranceAmt, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($insuranceAmt * 12, 2)); ?></td></tr><?php endif; ?>
                    <?php if ($canteenAmt > 0): ?><tr><td data-er-cell="Component">Canteen / transport recovery</td><td data-er-cell="Type">Deduction</td><td data-er-cell="Monthly"><?= er1_esc(number_format($canteenAmt, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($canteenAmt * 12, 2)); ?></td></tr><?php endif; ?>
                    <?php if ($otherDed > 0): ?><tr><td data-er-cell="Component">Other deduction</td><td data-er-cell="Type">Deduction</td><td data-er-cell="Monthly"><?= er1_esc(number_format($otherDed, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($otherDed * 12, 2)); ?></td></tr><?php endif; ?>
                    <?php if ($vpfAmt > 0): ?><tr><td data-er-cell="Component">VPF</td><td data-er-cell="Type">Deduction</td><td data-er-cell="Monthly"><?= er1_esc(number_format($vpfAmt, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($vpfAmt * 12, 2)); ?></td></tr><?php endif; ?>
                    <?php if ($ptAmt > 0 && !empty($active['professional_tax_enabled'])): ?><tr><td data-er-cell="Component">Professional Tax (configured)</td><td data-er-cell="Type">Deduction</td><td data-er-cell="Monthly"><?= er1_esc(number_format($ptAmt, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($ptAmt * 12, 2)); ?></td></tr><?php endif; ?>
                    <?php if ($tdsAmt > 0 && !empty($active['tds_enabled'])): ?><tr><td data-er-cell="Component">TDS (configured flat)</td><td data-er-cell="Type">Deduction</td><td data-er-cell="Monthly"><?= er1_esc(number_format($tdsAmt, 2)); ?></td><td data-er-cell="Annual"><?= er1_esc(number_format($tdsAmt * 12, 2)); ?></td></tr><?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <?php if ($canManageSalary && $salarySaveUrl !== ''): ?>
            <form class="er-fill" method="post" action="<?= er1_esc($salarySaveUrl); ?>" data-er-salary-form data-save-url="<?= er1_esc($salarySaveUrl); ?>">
                <input type="hidden" name="user_id" value="<?= (int) $employeeId; ?>">
                <input type="hidden" name="revision_of_id" value="<?= $active ? (int) $active['id'] : 0; ?>">
                <input type="hidden" name="allowance_amount" value="<?= er1_esc($allowance); ?>" data-er-allowance>
                <section class="er-fill-section">
                    <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="layout-template"></i></span> Assignment</div>
                    <div class="er-fill-grid">
                        <label class="er-fill-field"><span>Template (optional)</span>
                            <select class="er-select" name="salary_template_id" data-er-salary-template>
                                <option value="">Start blank / keep current</option>
                                <?php foreach ($salaryTemplates as $template): ?>
                                    <option value="<?= (int) ($template['id'] ?? 0); ?>"
                                        data-gross="<?= er1_esc($template['monthly_gross'] ?? 0); ?>"
                                        data-basic="<?= er1_esc($template['basic_amount'] ?? 0); ?>"
                                        data-hra="<?= er1_esc($template['hra_amount'] ?? 0); ?>"
                                        data-da="<?= er1_esc($template['da_amount'] ?? 0); ?>"
                                        data-conveyance="<?= er1_esc($template['conveyance_amount'] ?? 0); ?>"
                                        data-medical="<?= er1_esc($template['medical_amount'] ?? 0); ?>"
                                        data-special="<?= er1_esc($template['special_allowance_amount'] ?? 0); ?>"
                                        <?= ((int) ($active['salary_template_id'] ?? 0) === (int) ($template['id'] ?? 0)) ? 'selected' : ''; ?>>
                                        <?= er1_esc(($template['template_name'] ?? 'Template') . ' · ₹' . number_format((float) ($template['monthly_gross'] ?? 0), 2)); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="er-fill-field"><span>Status</span><select class="er-select" name="status"><option value="draft">Save draft</option><option value="active" selected>Activate</option></select></label>
                        <label class="er-fill-field"><span>Effective from</span><input class="er-input" type="date" name="effective_from" value="<?= er1_esc($revisionStart); ?>" required></label>
                        <label class="er-fill-field"><span>Monthly CTC</span><input class="er-input" type="number" min="0" step="0.01" name="monthly_ctc" value="<?= $monthlyCtc > 0 ? er1_esc($monthlyCtc) : ''; ?>" data-er-ctc></label>
                    </div>
                </section>
                <section class="er-fill-section">
                    <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="wallet-cards"></i></span> Fixed earnings</div>
                    <div class="er-fill-grid">
                        <label class="er-fill-field"><span>Monthly gross</span><input class="er-input" type="number" min="1" step="0.01" name="monthly_gross" value="<?= $gross > 0 ? er1_esc($gross) : ''; ?>" required data-er-earn></label>
                        <label class="er-fill-field"><span>Basic Salary</span><input class="er-input" type="number" min="0" step="0.01" name="basic_amount" value="<?= $basic > 0 ? er1_esc($basic) : ''; ?>" data-er-earn></label>
                        <label class="er-fill-field"><span>House Rent Allowance</span><input class="er-input" type="number" min="0" step="0.01" name="hra_amount" value="<?= $hra > 0 ? er1_esc($hra) : ''; ?>" data-er-earn></label>
                        <label class="er-fill-field"><span>Dearness Allowance</span><input class="er-input" type="number" min="0" step="0.01" name="da_amount" value="<?= $da > 0 ? er1_esc($da) : ''; ?>" data-er-earn></label>
                        <label class="er-fill-field"><span>Special Allowance</span><input class="er-input" type="number" min="0" step="0.01" name="special_allowance_amount" value="<?= $special > 0 ? er1_esc($special) : ''; ?>" data-er-earn></label>
                        <label class="er-fill-field"><span>Conveyance / Transport</span><input class="er-input" type="number" min="0" step="0.01" name="conveyance_amount" value="<?= $conveyance > 0 ? er1_esc($conveyance) : ''; ?>" data-er-earn></label>
                        <label class="er-fill-field"><span>Medical Allowance</span><input class="er-input" type="number" min="0" step="0.01" name="medical_amount" value="<?= $medical > 0 ? er1_esc($medical) : ''; ?>" data-er-earn></label>
                        <label class="er-fill-field"><span>Shift Allowance</span><input class="er-input" type="number" min="0" step="0.01" name="shift_allowance_amount" value="<?= $shiftAllow > 0 ? er1_esc($shiftAllow) : ''; ?>" data-er-earn></label>
                        <label class="er-fill-field"><span>Fixed incentive</span><input class="er-input" type="number" min="0" step="0.01" name="fixed_incentive_amount" value="<?= $fixedIncentive > 0 ? er1_esc($fixedIncentive) : ''; ?>" data-er-earn></label>
                        <label class="er-fill-field"><span>Other earnings</span><input class="er-input" type="number" min="0" step="0.01" name="other_earnings_amount" value="<?= $otherEarn > 0 ? er1_esc($otherEarn) : ''; ?>" data-er-earn></label>
                    </div>
                    <p class="er-fill-help" data-er-salary-balance>Other allowance is calculated so the breakup equals monthly gross. No silent balancing beyond that remainder.</p>
                    <div class="er-setup-metrics" style="margin-top:10px">
                        <div class="er-setup-metric"><span>Preview monthly gross</span><strong data-er-preview-gross>0.00</strong></div>
                        <div class="er-setup-metric"><span>Other allowance (remainder)</span><strong data-er-preview-allowance>0.00</strong></div>
                        <div class="er-setup-metric"><span>Preview annual CTC</span><strong data-er-preview-annual>0.00</strong></div>
                        <div class="er-setup-metric"><span>Configured deductions</span><strong data-er-preview-deductions>0.00</strong></div>
                    </div>
                </section>
                <section class="er-fill-section">
                    <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="minus-circle"></i></span> Recurring deductions</div>
                    <div class="er-fill-grid">
                        <label class="er-fill-field"><span>Loan / advance recovery</span><input class="er-input" type="number" min="0" step="0.01" name="loan_advance_amount" value="<?= $loanAdvance > 0 ? er1_esc($loanAdvance) : ''; ?>" data-er-ded></label>
                        <label class="er-fill-field"><span>Insurance</span><input class="er-input" type="number" min="0" step="0.01" name="insurance_amount" value="<?= $insuranceAmt > 0 ? er1_esc($insuranceAmt) : ''; ?>" data-er-ded></label>
                        <label class="er-fill-field"><span>Canteen / transport recovery</span><input class="er-input" type="number" min="0" step="0.01" name="canteen_transport_amount" value="<?= $canteenAmt > 0 ? er1_esc($canteenAmt) : ''; ?>" data-er-ded></label>
                        <label class="er-fill-field"><span>Other deduction</span><input class="er-input" type="number" min="0" step="0.01" name="other_deduction_amount" value="<?= $otherDed > 0 ? er1_esc($otherDed) : ''; ?>" data-er-ded></label>
                        <label class="er-fill-field"><span>VPF monthly amount</span><input class="er-input" type="number" min="0" step="0.01" name="vpf_monthly_amount" value="<?= $vpfAmt > 0 ? er1_esc($vpfAmt) : ''; ?>" data-er-ded></label>
                        <label class="er-fill-field"><span>Professional Tax amount</span><input class="er-input" type="number" min="0" step="0.01" name="professional_tax_amount" value="<?= $ptAmt > 0 ? er1_esc($ptAmt) : ''; ?>" data-er-ded></label>
                        <label class="er-fill-field"><span>TDS monthly (configured flat)</span><input class="er-input" type="number" min="0" step="0.01" name="tds_monthly_amount" value="<?= $tdsAmt > 0 ? er1_esc($tdsAmt) : ''; ?>" data-er-ded></label>
                    </div>
                    <p class="er-fill-help">Flat TDS / PT values are configured amounts for payroll calculation, not independently verified legal-compliance calculations.</p>
                </section>
                <section class="er-fill-section">
                    <div class="er-fill-title"><span class="er-fill-icon"><i data-lucide="shield-check"></i></span> Statutory &amp; employer contributions</div>
                    <div class="er-fill-grid">
                        <label class="er-fill-field"><span>Employee PF</span><select class="er-select" name="pf_enabled"><option value="1" <?= !isset($active['pf_enabled']) || !empty($active['pf_enabled']) ? 'selected' : ''; ?>>Applicable</option><option value="0" <?= isset($active['pf_enabled']) && empty($active['pf_enabled']) ? 'selected' : ''; ?>>Not applicable</option></select></label>
                        <label class="er-fill-field"><span>Employee ESI</span><select class="er-select" name="esi_enabled"><option value="1" <?= !empty($active['esi_enabled']) ? 'selected' : ''; ?>>Applicable</option><option value="0" <?= empty($active['esi_enabled']) ? 'selected' : ''; ?>>Not applicable</option></select></label>
                        <label class="er-fill-field"><span>Professional Tax</span><select class="er-select" name="professional_tax_enabled"><option value="1" <?= !empty($active['professional_tax_enabled']) ? 'selected' : ''; ?>>Applicable</option><option value="0" <?= empty($active['professional_tax_enabled']) ? 'selected' : ''; ?>>Not applicable</option></select></label>
                        <label class="er-fill-field"><span>TDS</span><select class="er-select" name="tds_enabled"><option value="1" <?= !empty($active['tds_enabled']) ? 'selected' : ''; ?>>Applicable</option><option value="0" <?= empty($active['tds_enabled']) ? 'selected' : ''; ?>>Not applicable</option></select></label>
                        <label class="er-fill-field"><span>VPF</span><select class="er-select" name="vpf_enabled"><option value="1" <?= !empty($active['vpf_enabled']) ? 'selected' : ''; ?>>Applicable</option><option value="0" <?= empty($active['vpf_enabled']) ? 'selected' : ''; ?>>Not applicable</option></select></label>
                        <label class="er-fill-field"><span>Employer LWF</span><select class="er-select" name="lwf_enabled"><option value="1" <?= !empty($active['lwf_enabled']) ? 'selected' : ''; ?>>Applicable</option><option value="0" <?= empty($active['lwf_enabled']) ? 'selected' : ''; ?>>Not applicable</option></select></label>
                        <label class="er-fill-field"><span>Gratuity provision</span><select class="er-select" name="gratuity_enabled"><option value="1" <?= !empty($active['gratuity_enabled']) ? 'selected' : ''; ?>>Applicable</option><option value="0" <?= empty($active['gratuity_enabled']) ? 'selected' : ''; ?>>Not applicable</option></select></label>
                        <label class="er-fill-field"><span>Overtime eligible</span><select class="er-select" name="overtime_enabled"><option value="1" <?= !isset($active['overtime_enabled']) || !empty($active['overtime_enabled']) ? 'selected' : ''; ?>>Yes</option><option value="0" <?= isset($active['overtime_enabled']) && empty($active['overtime_enabled']) ? 'selected' : ''; ?>>No</option></select></label>
                    </div>
                    <p class="er-fill-help">Employer PF, ESI, LWF and gratuity are employer-cost items. They are calculated on the payroll run and are not deducted from employee net pay.</p>
                </section>
                <div class="er-fill-actions">
                    <p class="er-form-error" data-er-salary-error hidden></p>
                    <button type="submit" class="er-btn is-primary" disabled><?= $active ? 'Save salary revision' : 'Assign salary'; ?></button>
                </div>
            </form>
        <?php endif; ?>
        <?php if ($salaryStructures): ?>
            <h4>Salary history</h4>
            <table class="er-setup-register">
                <thead><tr><th>Status</th><th>Monthly gross</th><th>Effective from</th><th>Effective to</th></tr></thead>
                <tbody>
                <?php foreach ($salaryStructures as $structureRow): ?>
                    <tr>
                        <td data-er-cell="Status"><?= er1_esc(ucfirst((string) ($structureRow['status'] ?? 'draft'))); ?></td>
                        <td data-er-cell="Monthly gross"><?= er1_esc(number_format((float) ($structureRow['monthly_gross'] ?? 0), 2)); ?></td>
                        <td data-er-cell="Effective from"><?= er1_esc($structureRow['effective_from'] ?? ''); ?></td>
                        <td data-er-cell="Effective to"><?= er1_esc($structureRow['effective_to'] ?? 'Open'); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <h4>Payroll history</h4>
        <?php if (!$employeePayrollHistory): ?>
            <p class="er-card-note">No processed payroll rows for this employee yet. Setup completion does not mean payroll has been run.</p>
        <?php else: ?>
            <table class="er-setup-register">
                <thead><tr><th>Month</th><th>Status</th><th>Gross</th><th>Deductions</th><th>Net</th><th>Payslip</th></tr></thead>
                <tbody>
                <?php foreach ($employeePayrollHistory as $historyRow): ?>
                    <tr>
                        <td data-er-cell="Month"><?= er1_esc($historyRow['payroll_month'] ?? ''); ?></td>
                        <td data-er-cell="Status"><?= er1_esc(ucwords(str_replace('_', ' ', (string) ($historyRow['run_status'] ?? '')))); ?></td>
                        <td data-er-cell="Gross"><?= er1_esc(number_format((float) ($historyRow['gross_earnings'] ?? 0), 2)); ?></td>
                        <td data-er-cell="Deductions"><?= er1_esc(number_format((float) ($historyRow['employee_deduction_total'] ?? 0), 2)); ?></td>
                        <td data-er-cell="Net"><?= er1_esc(number_format((float) ($historyRow['net_payable'] ?? 0), 2)); ?></td>
                        <td data-er-cell="Payslip"><?= er1_esc((string) ($historyRow['payslip_status'] ?? 'Not released')); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</article>
<?php endif; ?>
<script>
(function () {
    var root = document.querySelector('[data-employee-record-v1]');
    if (!root || root.getAttribute('data-er-setup-bound') === '1') return;
    root.setAttribute('data-er-setup-bound', '1');
    function postForm(form, errorNode, section) {
        var button = form.querySelector('button[type="submit"]');
        var busy = false;
        var saved = false;
        var employeeId = String(root.getAttribute('data-employee-id') || '');
        function showError(message) {
            if (errorNode) { errorNode.hidden = false; errorNode.textContent = message; }
        }
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (busy || saved) return;
            if (!/^[1-9][0-9]*$/.test(employeeId)) {
                showError('Employee record is missing. Reopen the employee from the directory.');
                return;
            }
            var data = new FormData(form);
            if (section === 'salary' && String(data.get('user_id') || '') !== employeeId) {
                showError('Employee selection changed. Reopen the employee before saving.');
                return;
            }
            var csrfName = root.getAttribute('data-csrf-name') || '';
            var csrfHash = root.getAttribute('data-csrf-hash') || '';
            if (csrfName && csrfHash) data.set(csrfName, csrfHash);
            var endpoint = form.getAttribute('data-save-url');
            var admin = window.HRMS_ADMIN;
            if (admin && typeof admin.appendAuthQuery === 'function') endpoint = admin.appendAuthQuery(endpoint);
            if (errorNode) { errorNode.hidden = true; errorNode.textContent = ''; }
            busy = true;
            if (button) button.disabled = true;
            fetch(endpoint, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(function (response) {
                    return response.json().catch(function () {
                        throw new Error('Unable to confirm the save (HTTP ' + response.status + '). Reopen the employee and check the saved values before retrying.');
                    }).then(function (json) {
                        if (!response.ok || !json || json.success !== true) throw new Error((json && json.message) || 'Unable to save.');
                        return json;
                    });
                })
                .then(function (json) {
                    saved = true;
                    // A response from a page the user has left must not reopen that record.
                    if (!root.isConnected || document.querySelector('[data-employee-record-v1]') !== root) return;
                    try {
                        sessionStorage.setItem('hrms_employee_record_tab', 'setup');
                        sessionStorage.setItem('hrms_employee_open_tab', section);
                    } catch (storageError) {}
                    var reloadUrl = new URL(window.location.href);
                    reloadUrl.searchParams.set('employee_id', employeeId);
                    reloadUrl.searchParams.delete('employee');
                    reloadUrl.searchParams.delete('id');
                    reloadUrl.hash = 'employee-details';
                    history.replaceState(history.state, '', reloadUrl.pathname + reloadUrl.search + reloadUrl.hash);
                    if (admin && typeof admin.renderCurrentRoute === 'function') admin.renderCurrentRoute();
                    else window.location.reload();
                })
                .catch(function (error) {
                    showError(saved ? 'Saved successfully. Reopen this employee to refresh the page.' : (error.message || 'Unable to confirm the save. Check the employee record before retrying.'));
                })
                .finally(function () {
                    busy = false;
                    if (button && !saved) button.disabled = false;
                });
        });
        if (button && /^[1-9][0-9]*$/.test(employeeId)) button.disabled = false;
    }
    var statutory = root.querySelector('[data-er-statutory-form]');
    if (statutory) postForm(statutory, statutory.querySelector('[data-er-statutory-error]'), 'statutory');
    var salary = root.querySelector('[data-er-salary-form]');
    if (salary) {
        var balance = salary.querySelector('[data-er-salary-balance]');
        function num(name) {
            return parseFloat((salary.querySelector('[name="' + name + '"]') || {}).value || '0') || 0;
        }
        function setText(sel, value) {
            var node = salary.querySelector(sel);
            if (node) node.textContent = Number(value || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        function syncAllowance() {
            var gross = num('monthly_gross');
            var parts = num('basic_amount') + num('hra_amount') + num('da_amount') + num('conveyance_amount')
                + num('medical_amount') + num('special_allowance_amount') + num('shift_allowance_amount')
                + num('fixed_incentive_amount') + num('other_earnings_amount');
            var allowance = Math.round((gross - parts) * 100) / 100;
            var hidden = salary.querySelector('[data-er-allowance]');
            if (hidden) hidden.value = allowance > 0 ? String(allowance) : '0';
            var ded = num('loan_advance_amount') + num('insurance_amount') + num('canteen_transport_amount')
                + num('other_deduction_amount') + num('vpf_monthly_amount');
            if ((salary.querySelector('[name="professional_tax_enabled"]') || {}).value === '1') ded += num('professional_tax_amount');
            if ((salary.querySelector('[name="tds_enabled"]') || {}).value === '1') ded += num('tds_monthly_amount');
            var ctcField = salary.querySelector('[data-er-ctc]');
            var ctc = ctcField && ctcField.value !== '' ? parseFloat(ctcField.value || '0') || 0 : gross;
            setText('[data-er-preview-gross]', gross);
            setText('[data-er-preview-allowance]', Math.max(0, allowance));
            setText('[data-er-preview-annual]', ctc * 12);
            setText('[data-er-preview-deductions]', ded);
            if (balance) {
                if (allowance < -0.02) balance.textContent = 'Configured earnings exceed monthly gross by ' + Math.abs(allowance).toFixed(2) + '. Reduce components or raise gross before saving.';
                else if (Math.abs(allowance) <= 0.02) balance.textContent = 'Breakup equals monthly gross. No remaining other allowance.';
                else balance.textContent = 'Other allowance ' + allowance.toFixed(2) + ' is the remainder so earnings equal monthly gross. It is saved explicitly — not invented later.';
            }
        }
        var templateSelect = salary.querySelector('[data-er-salary-template]');
        if (templateSelect) {
            templateSelect.addEventListener('change', function () {
                var opt = templateSelect.options[templateSelect.selectedIndex];
                if (!opt || !opt.value) return;
                function apply(name, attr) {
                    var field = salary.querySelector('[name="' + name + '"]');
                    if (field) field.value = opt.getAttribute(attr) || '';
                }
                apply('monthly_gross', 'data-gross');
                apply('monthly_ctc', 'data-gross');
                apply('basic_amount', 'data-basic');
                apply('hra_amount', 'data-hra');
                apply('da_amount', 'data-da');
                apply('conveyance_amount', 'data-conveyance');
                apply('medical_amount', 'data-medical');
                apply('special_allowance_amount', 'data-special');
                syncAllowance();
            });
        }
        salary.addEventListener('input', syncAllowance);
        salary.addEventListener('change', syncAllowance);
        syncAllowance();
        salary.addEventListener('submit', function () {
            var statusField = salary.querySelector('[name="status"]');
            var revision = salary.querySelector('[name="revision_of_id"]');
            if (revision && statusField && statusField.value !== 'active') revision.value = '0';
            syncAllowance();
        }, true);
        postForm(salary, salary.querySelector('[data-er-salary-error]'), 'salary');
    }
    window.HRMSEmployeeSetup = window.HRMSEmployeeSetup || {};
    window.HRMSEmployeeSetup.open = function (key) {
        var tab = root.querySelector('[data-er-tab="setup"]');
        if (tab) tab.click();
        var body = root.querySelector('[data-er-setup-body="' + key + '"]');
        var card = root.querySelector('[data-er-setup="' + key + '"]');
        if (!body || !card) return;
        root.querySelectorAll('[data-er-setup-body]').forEach(function (panel) { panel.hidden = panel !== body; });
        root.querySelectorAll('[data-er-setup]').forEach(function (item) { item.classList.toggle('is-open', item === card); });
        card.scrollIntoView({ block: 'start' });
    };
    root.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-er-open-setup]');
        if (opener) {
            window.HRMSEmployeeSetup.open(opener.getAttribute('data-er-open-setup') || '');
            return;
        }
        var toggle = event.target.closest('[data-er-setup-toggle]');
        if (!toggle) return;
        var key = toggle.getAttribute('data-er-setup-toggle') || '';
        var body = root.querySelector('[data-er-setup-body="' + key + '"]');
        if (!body) return;
        var willOpen = body.hidden;
        root.querySelectorAll('[data-er-setup-body]').forEach(function (panel) { panel.hidden = true; });
        root.querySelectorAll('[data-er-setup]').forEach(function (item) { item.classList.remove('is-open'); });
        body.hidden = !willOpen;
        if (willOpen) toggle.closest('[data-er-setup]').classList.add('is-open');
    });
    try {
        var openTab = sessionStorage.getItem('hrms_employee_open_tab') || '';
        if (openTab) {
            sessionStorage.removeItem('hrms_employee_open_tab');
            var alias = { documents: 'documents', bank: 'bank', statutory: 'statutory', salary: 'salary', setup: 'documents' };
            if (alias[openTab]) window.HRMSEmployeeSetupPending = alias[openTab];
        }
    } catch (e) {}
})();
</script>
