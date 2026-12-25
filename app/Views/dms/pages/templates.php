<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php   ?>
<?php
$pageData = isset($workflow_page_data) && is_array($workflow_page_data) ? $workflow_page_data : array();
$allTemplates = isset($pageData['templates']) && is_array($pageData['templates']) ? $pageData['templates'] : (isset($demo['templates']) ? $demo['templates'] : array());
$templates = array();
foreach ($allTemplates as $t) {
    $module = strtoupper((string) ($t['module_name'] ?? $t['module'] ?? ''));
    $type = strtolower((string) ($t['document_type'] ?? $t['template_name'] ?? $t['name'] ?? ''));
    $key = strtolower((string) ($t['template_key'] ?? $t['key'] ?? ''));
    $isHrms = ($module === 'HRMS') || strpos($key, 'offer_letter') !== false || strpos($key, 'appointment_letter') !== false;
    $isHrDoc = strpos($type, 'offer') !== false || strpos($type, 'appointment') !== false || strpos($type, 'joining') !== false || strpos($type, 'employee') !== false;
    if ($isHrms || $isHrDoc) { $templates[] = $t; }
}
$stats = isset($pageData['stats']) && is_array($pageData['stats']) ? $pageData['stats'] : array();
$totalTemplates = count($templates);
$activeCount = 0;
$draftCount = 0;
$warningCount = 0;
foreach ($templates as $t) {
    $s = strtolower((string) ($t['status'] ?? ''));
    if (strpos($s, 'active') !== false || strpos($s, 'publish') !== false) { $activeCount++; }
    elseif (strpos($s, 'draft') !== false) { $draftCount++; }
    if (($t['validation_status'] ?? '') === 'warning') { $warningCount++; }
}
$allHistory = isset($pageData['generation_history']) && is_array($pageData['generation_history']) ? $pageData['generation_history'] : array();
$generationHistory = array();
foreach ($allHistory as $h) {
    $module = strtoupper((string) ($h['module_name'] ?? $h['source_module'] ?? ''));
    $templateKey = strtolower((string) ($h['template_key'] ?? ''));
    if ($module === 'HRMS' || strpos($templateKey, 'offer_letter') !== false || strpos($templateKey, 'appointment_letter') !== false) { $generationHistory[] = $h; }
}
$hrmsSavedCount = count($generationHistory);
$hrmsDocumentScopes = array(
    array('stage' => 'Offer Letter', 'generated_from' => 'HRMS Onboarding / Candidate record', 'dms_action' => 'Save final PDF/DOCX, preview, version, audit and restrict access to HR-approved users'),
    array('stage' => 'Appointment Letter', 'generated_from' => 'HRMS Joining confirmation / Employee record', 'dms_action' => 'Store approved appointment copy, maintain version history and employee linkage'),
    array('stage' => 'Joining Forms', 'generated_from' => 'HRMS onboarding checklist', 'dms_action' => 'Save submitted forms and supporting evidence against the HRMS onboarding record'),
    array('stage' => 'Employee Agreements', 'generated_from' => 'HRMS document request / employee profile', 'dms_action' => 'Control access, expiry, retention, inspection and audit trail'),
);
?>
<section class="dms-page" data-dms-page="templates">
<?= $dmsUi->pageHeader('Governance', 'HRMS Document Registry', 'DMS is now scoped here for HRMS document storage and inspection only. HRMS generates the letters; DMS stores, previews, versions, audits and governs them.'); ?>

<div class="dms-kpi-grid" style="grid-template-columns:repeat(4,1fr);">
    <div class="dms-kpi-card dms-kpi-card--primary"><div class="dms-kpi-card-label">HRMS templates</div><div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $totalTemplates); ?></div></div>
    <div class="dms-kpi-card dms-kpi-card--success"><div class="dms-kpi-card-label">Active HRMS templates</div><div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $activeCount); ?></div></div>
    <div class="dms-kpi-card"><div class="dms-kpi-card-label">Saved HRMS docs</div><div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $hrmsSavedCount); ?></div></div>
    <div class="dms-kpi-card"><div class="dms-kpi-card-label">Validation warnings</div><div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $warningCount); ?></div></div>
</div>

<div class="dms-section-card">
    <div class="dms-section-card-head">
        <div>
            <h3 class="dms-section-card-title">Correct HRMS-only ownership model</h3>
            <p class="dms-section-card-desc">Offer letters, appointment letters and onboarding documents are generated from HRMS. DMS does not duplicate the HRMS onboarding process.</p>
        </div>
        <span class="dms-chip dms-chip--success">HRMS only</span>
    </div>
    <div class="dms-section-card-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:stretch;">
            <div style="border:1px solid var(--dms-border);border-radius:8px;background:var(--dms-surface);padding:16px;">
                <h4 style="margin:0 0 10px;font-size:15px;">HRMS document flow</h4>
                <div style="display:grid;gap:8px;color:var(--dms-text-muted);font-size:13px;line-height:1.6;">
                    <div><strong style="color:var(--dms-text);">1.</strong> HR creates candidate/onboarding/employee record in HRMS.</div>
                    <div><strong style="color:var(--dms-text);">2.</strong> HR generates offer or appointment letter inside HRMS.</div>
                    <div><strong style="color:var(--dms-text);">3.</strong> HRMS sends the final generated file to DMS with HRMS record details.</div>
                    <div><strong style="color:var(--dms-text);">4.</strong> DMS saves the real file and links it to the HRMS record.</div>
                    <div><strong style="color:var(--dms-text);">5.</strong> DMS is used only to inspect, preview, version, audit and retain HRMS documents.</div>
                </div>
            </div>
            <div style="border:1px solid var(--dms-border);border-radius:8px;background:var(--dms-surface-muted);padding:16px;">
                <h4 style="margin:0 0 10px;font-size:15px;">Removed from this DMS flow</h4>
                <div style="display:grid;gap:8px;color:var(--dms-text-muted);font-size:13px;line-height:1.6;">
                    <div>• Non-HRMS document generation is hidden from this page.</div>
                    <div>• Only HRMS onboarding and employee documents are saved and inspected here.</div>
                    <div>• No HR letter generation form inside DMS.</div>
                    <div>• No module-wide generation ownership table.</div>
                    <div>• DMS keeps only HRMS document storage and inspection for this integration.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="dms-section-card">
    <div class="dms-section-card-head">
        <div>
            <h3 class="dms-section-card-title">HRMS document inspection scope</h3>
            <p class="dms-section-card-desc">Only HRMS-generated onboarding and employee documents should be saved and inspected through this corrected DMS flow.</p>
        </div>
    </div>
    <div class="dms-section-card-body is-flush">
        <div class="dms-table-wrap">
            <table class="dms-table">
                <thead><tr><th>HRMS document</th><th>Generated from</th><th>DMS responsibility</th></tr></thead>
                <tbody>
                <?php foreach ($hrmsDocumentScopes as $scope): ?>
                    <tr>
                        <td><strong><?= $dmsUi->escape($scope['stage']); ?></strong></td>
                        <td><?= $dmsUi->escape($scope['generated_from']); ?></td>
                        <td><?= $dmsUi->escape($scope['dms_action']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="dms-section-card">
    <div class="dms-section-card-head">
        <div>
            <h3 class="dms-section-card-title">HRMS template registry</h3>
            <p class="dms-section-card-desc">Templates are maintained here only for HRMS use. HR must generate actual offer and appointment letters from HRMS Onboarding.</p>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <span class="dms-chip">HRMS only</span>
            <span class="dms-chip">Drafts: <?= $dmsUi->escape((string) $draftCount); ?></span>
        </div>
    </div>
    <div class="dms-section-card-body is-flush">
        <div class="dms-table-wrap">
            <table class="dms-table">
                <thead><tr><th>Template</th><th>Owner</th><th>Document type</th><th>Status</th><th>Version</th><th>Updated</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($templates as $tpl):
                    $tid = (string) ($tpl['id'] ?? '');
                    $tkey = (string) ($tpl['template_key'] ?? $tpl['key'] ?? '');
                    $tname = (string) ($tpl['template_name'] ?? $tpl['name'] ?? 'Template');
                    $docType = (string) ($tpl['document_type'] ?? $tpl['type'] ?? 'HRMS Document');
                    $status = (string) ($tpl['status'] ?? 'draft');
                    $version = (string) ($tpl['version_no'] ?? $tpl['version'] ?? $tpl['template_version_no'] ?? '1.0');
                    $updated = (string) ($tpl['updated_at'] ?? $tpl['updated'] ?? $tpl['created_at'] ?? '');
                    $body = (string) ($tpl['template_body'] ?? $tpl['body'] ?? '');
                ?>
                    <tr data-template-id="<?= $dmsUi->escape($tid); ?>" data-template-key="<?= $dmsUi->escape($tkey); ?>" data-template-module="HRMS" data-template-name="<?= $dmsUi->escape($tname); ?>" data-template-body="<?= $dmsUi->escape($body); ?>">
                        <td><strong><?= $dmsUi->escape($tname); ?></strong><br><span class="dms-text-muted-sm"><?= $dmsUi->escape($tkey); ?></span></td>
                        <td>HRMS<br><span class="dms-text-muted-sm">Used by HRMS Onboarding</span></td>
                        <td><?= $dmsUi->escape($docType); ?></td>
                        <td><?= $dmsUi->chip($status); ?></td>
                        <td><?= $dmsUi->escape($version); ?></td>
                        <td><?= $dmsUi->escape($updated); ?></td>
                        <td>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-preview-template="<?= $dmsUi->escape($tid !== '' ? $tid : $tkey); ?>">Inspect Template</button>
                                <?php if (strtolower($status) !== 'active'): ?>
                                    <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-template-publish="<?= $dmsUi->escape($tid !== '' ? $tid : $tkey); ?>">Publish</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($templates)): ?>
                    <tr><td colspan="7" class="dms-text-muted">No HRMS templates found. Add HRMS offer/appointment templates or import the DMS template seed SQL.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="dms-section-card">
    <div class="dms-section-card-head">
        <div>
            <h3 class="dms-section-card-title">Saved HRMS document history</h3>
            <p class="dms-section-card-desc">Only HRMS-generated documents stored into DMS are shown here.</p>
        </div>
    </div>
    <div class="dms-section-card-body is-flush">
        <div class="dms-table-wrap">
            <table class="dms-table"><thead><tr><th>Template</th><th>Document</th><th>HRMS record</th><th>Status</th><th>Saved into DMS</th></tr></thead><tbody data-dms-template-history-body>
                <?php foreach ($generationHistory as $h): ?>
                <tr><td><?= $dmsUi->escape((string) ($h['template_key'] ?? '')); ?></td><td><?= $dmsUi->escape((string) ($h['document_id'] ?? '')); ?></td><td><?= $dmsUi->escape((string) ($h['record_no'] ?? $h['record_id'] ?? '')); ?></td><td><?= $dmsUi->chip((string) ($h['generation_status'] ?? 'generated')); ?></td><td><?= $dmsUi->escape((string) ($h['generated_at'] ?? '')); ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($generationHistory)): ?>
                <tr><td colspan="5" class="dms-text-muted">No HRMS documents saved yet.</td></tr>
                <?php endif; ?>
            </tbody></table>
        </div>
    </div>
</div>
</section>
