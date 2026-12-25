<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php


$isDmsAdmin = isset($is_dms_admin) ? (bool) $is_dms_admin : true;
$canManagePermissions = isset($can_manage_permissions) ? (bool) $can_manage_permissions : $isDmsAdmin;
$saveDisabled = $canManagePermissions ? '' : ' disabled title="Only Admin / DMS Admin can save permission changes"';
?>
<section class="dms-page" data-dms-page="settings" data-dms-is-admin="<?= $isDmsAdmin ? '1' : '0'; ?>" data-dms-can-manage-permissions="<?= $canManagePermissions ? '1' : '0'; ?>">
<?= $dmsUi->pageHeader('Governance', 'Settings', 'Configure DMS behavior, permissions, document types, access rules, module sync, and appearance.', '<button type="button" class="dms-btn dms-btn-primary" data-dms-settings-save' . $saveDisabled . '>Save changes</button>'); ?>

<div class="dms-tabs" role="tablist">
    <button type="button" class="dms-tab is-active" data-dms-tab="general" role="tab">General</button>
    <button type="button" class="dms-tab" data-dms-tab="doc-types" role="tab">Document Types</button>
    <button type="button" class="dms-tab" data-dms-tab="categories" role="tab">Categories</button>
    <button type="button" class="dms-tab" data-dms-tab="permissions" role="tab">Permissions</button>
    <button type="button" class="dms-tab" data-dms-tab="theme" role="tab">Theme Settings</button>
    <button type="button" class="dms-tab" data-dms-tab="notifications" role="tab">Notifications</button>
    <button type="button" class="dms-tab" data-dms-tab="email-delivery" role="tab">Email Delivery</button>
    <button type="button" class="dms-tab" data-dms-tab="esign-evidence" role="tab">E-Sign Evidence</button>
    <?php if ($isDmsAdmin): ?><button type="button" class="dms-tab" data-dms-tab="storage-integrity" role="tab">Advanced Admin</button><?php endif; ?>
    <?php if ($isDmsAdmin): ?><button type="button" class="dms-tab" data-dms-tab="production-qa" role="tab">System QA</button><?php endif; ?>
    <button type="button" class="dms-tab" data-dms-tab="ocr" role="tab">OCR</button>
    <button type="button" class="dms-tab" data-dms-tab="ingestion" role="tab">Ingestion</button>
</div>

<!-- General -->
<div class="dms-tab-panel is-active" data-dms-tab-panel="general" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Organization</h3>
                <p class="dms-section-card-desc">These choices apply immediately across DMS for this browser.</p>
            </div>
        </div>
        <div class="dms-section-card-body">
            <div class="dms-grid-2" style="gap:12px;">
                <label style="font-size:12px;font-weight:600;">Organization name
                    <input type="text" class="dms-input" style="width:100%;margin-top:4px;" data-dms-pref="org_name" placeholder="Your company name">
                </label>
                <label style="font-size:12px;font-weight:600;">Default department
                    <select class="dms-select" style="width:100%;margin-top:4px;" data-dms-pref="default_dept">
                        <?php
                        $deptList = isset($demo['departments']) && is_array($demo['departments']) ? $demo['departments'] : array('Administration', 'HR', 'Finance');
                        foreach ($deptList as $dept):
                        ?>
                        <option value="<?= $dmsUi->escape($dept); ?>"><?= $dmsUi->escape($dept); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label style="font-size:12px;font-weight:600;">Document ID prefix
                    <input type="text" class="dms-input" style="width:100%;margin-top:4px;" data-dms-pref="doc_prefix" placeholder="DOC-2026">
                </label>
                <label style="font-size:12px;font-weight:600;">Timezone
                    <select class="dms-select" style="width:100%;margin-top:4px;" data-dms-pref="timezone">
                        <option value="Asia/Kolkata">Asia/Kolkata (IST)</option>
                        <option value="UTC">UTC</option>
                    </select>
                </label>
            </div>
            <div style="margin-top:16px;">
                <div class="dms-toggle-row">
                    <span class="dms-toggle-row-label">Require approval for all uploads</span>
                    <label class="dms-toggle"><input type="checkbox" data-dms-pref="require_approval"><span class="dms-toggle-slider"></span></label>
                </div>
                <div class="dms-toggle-row">
                    <span class="dms-toggle-row-label">Enable version control by default</span>
                    <label class="dms-toggle"><input type="checkbox" data-dms-pref="version_control"><span class="dms-toggle-slider"></span></label>
                </div>
                <div class="dms-toggle-row">
                    <span class="dms-toggle-row-label">Allow external sharing links</span>
                    <label class="dms-toggle"><input type="checkbox" data-dms-pref="external_sharing"><span class="dms-toggle-slider"></span></label>
                </div>
            </div>
            <p class="dms-text-muted-sm" style="margin:14px 0 0;" data-dms-pref-status></p>
        </div>
    </div>

    <div class="dms-section-card" style="margin-top:14px;">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Confidential vault password</h3>
                <p class="dms-section-card-desc">Create or change your 6-digit vault password here. Open documents and add files from the Confidential Vault module.</p>
            </div>
        </div>
        <div class="dms-section-card-body">
            <p class="dms-text-muted-sm" style="margin:0 0 14px;" data-dms-vault-status-text>Checking vault status…</p>
            <h4 style="margin:0 0 8px;font-size:13px;font-weight:700;" data-dms-vault-pin-heading>Create vault password</h4>
            <p class="dms-text-muted-sm" style="margin:0 0 12px;" data-dms-vault-pin-help>Choose a 6-digit numeric password.</p>
            <div class="dms-grid-2" style="gap:12px;align-items:end;">
                <label style="font-size:12px;font-weight:600;" data-dms-vault-current-wrap>Current password
                    <input type="password" class="dms-input" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="current-password" data-dms-vault-current-pin style="width:100%;margin-top:4px;" placeholder="Required to change">
                </label>
                <label style="font-size:12px;font-weight:600;">New password (6 digits)
                    <input type="password" class="dms-input" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="new-password" data-dms-vault-new-pin style="width:100%;margin-top:4px;" placeholder="e.g. 258014">
                </label>
            </div>
            <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <button type="button" class="dms-btn dms-btn-primary" data-dms-vault-save-pin>Create vault password</button>
                <span class="dms-text-muted-sm">Saving a password always locks the vault again.</span>
            </div>
        </div>
    </div>
</div>

<!-- Document Types -->
<div class="dms-tab-panel" data-dms-tab-panel="doc-types" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Document types</h3>
                <p class="dms-section-card-desc">Used when uploading and filtering documents. Add the types your company actually uses.</p>
            </div>
            <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-doc-type-add>Add type</button>
        </div>
        <div class="dms-section-card-body is-flush">
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack">
                    <thead><tr><th>Name</th><th>Code</th><th>Department</th><th>Approval</th><th>Retention</th><th>Status</th><th></th></tr></thead>
                    <tbody data-dms-doc-types-body>
                        <?php foreach ((array) ($demo['doc_types'] ?? array()) as $dt): ?>
                        <?php
                        $documentType = is_array($dt) ? $dt : array('name' => trim((string) $dt));
                        $documentTypeName = trim((string) (($documentType['name'] ?? '') ?: ($documentType['type_name'] ?? '') ?: ($documentType['document_type'] ?? '')));
                        if ($documentTypeName === '') { continue; }
                        ?>
                        <tr data-id="<?= (int) ($documentType['id'] ?? 0); ?>">
                            <td data-label="Name"><strong><?= $dmsUi->escape($documentTypeName); ?></strong></td>
                            <td data-label="Code"><?= $dmsUi->escape((string) ($documentType['code'] ?? '')); ?></td>
                            <td data-label="Department"><?= $dmsUi->escape((string) ($documentType['dept'] ?? 'Company-wide')); ?></td>
                            <td data-label="Approval"><?= !empty($documentType['approval']) ? 'Yes' : 'No'; ?></td>
                            <td data-label="Retention"><?= $dmsUi->escape((string) ($documentType['retention'] ?? 'Policy not set')); ?></td>
                            <td data-label="Status"><?= $dmsUi->chip((string) ($documentType['status'] ?? 'Active')); ?></td>
                            <td>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-doc-type-edit>Edit</button>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-doc-type-delete>Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Categories -->
<div class="dms-tab-panel" data-dms-tab-panel="categories" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Categories</h3>
                <p class="dms-section-card-desc">Organize documents into simple groups (HR, Finance, Legal, and so on).</p>
            </div>
            <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-category-add>Add category</button>
        </div>
        <div class="dms-section-card-body is-flush">
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack">
                    <thead><tr><th>Name</th><th>Code</th><th>Department</th><th>Approval</th><th>Retention</th><th>Status</th><th></th></tr></thead>
                    <tbody data-dms-categories-body>
                        <?php foreach ((isset($demo['categories']) && is_array($demo['categories']) ? $demo['categories'] : array()) as $i => $cat): ?>
                        <tr data-id="<?= (int) ($cat['id'] ?? ($i + 1)); ?>">
                            <td data-label="Name"><strong><?= $dmsUi->escape((string) ($cat['name'] ?? '')); ?></strong></td>
                            <td data-label="Code"><?= $dmsUi->escape((string) ($cat['code'] ?? $cat['category_code'] ?? '')); ?></td>
                            <td data-label="Department"><?= $dmsUi->escape((string) ($cat['dept'] ?? $cat['department'] ?? '')); ?></td>
                            <td data-label="Approval"><?= !empty($cat['approval']) ? 'Yes' : 'No'; ?></td>
                            <td data-label="Retention"><?= $dmsUi->escape((string) ($cat['retention'] ?? '')); ?></td>
                            <td data-label="Status"><?= $dmsUi->chip((string) ($cat['status'] ?? 'Active')); ?></td>
                            <td>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-category-edit>Edit</button>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-category-delete>Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="dms-modal-backdrop" data-dms-catalog-modal hidden>
    <div class="dms-modal" role="dialog" aria-modal="true" aria-labelledby="dmsCatalogModalTitle">
        <div class="dms-modal-header">
            <h3 class="dms-modal-title" id="dmsCatalogModalTitle" data-dms-catalog-modal-title>Add item</h3>
            <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-catalog-modal-close aria-label="Close">Close</button>
        </div>
        <div class="dms-modal-body">
            <form data-dms-catalog-form>
                <input type="hidden" name="id" value="">
                <input type="hidden" name="kind" value="doc-type">
                <div class="dms-grid-2" style="gap:12px;">
                    <label style="font-size:12px;font-weight:600;">Name
                        <input type="text" class="dms-input" name="name" required style="width:100%;margin-top:4px;" placeholder="e.g. Invoice">
                    </label>
                    <label style="font-size:12px;font-weight:600;">Code
                        <input type="text" class="dms-input" name="code" style="width:100%;margin-top:4px;" placeholder="e.g. INV">
                    </label>
                    <label style="font-size:12px;font-weight:600;">Department
                        <input type="text" class="dms-input" name="dept" style="width:100%;margin-top:4px;" placeholder="e.g. Finance">
                    </label>
                    <label style="font-size:12px;font-weight:600;">Retention
                        <input type="text" class="dms-input" name="retention" style="width:100%;margin-top:4px;" placeholder="e.g. 7 years">
                    </label>
                    <label style="font-size:12px;font-weight:600;">Status
                        <select class="dms-select" name="status" style="width:100%;margin-top:4px;">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </label>
                    <label style="font-size:12px;font-weight:600;display:flex;align-items:center;gap:8px;margin-top:18px;">
                        <input type="checkbox" name="approval" value="1"> Requires approval
                    </label>
                </div>
            </form>
        </div>
        <div class="dms-modal-footer">
            <button type="button" class="dms-btn dms-btn-ghost" data-dms-catalog-modal-close>Cancel</button>
            <button type="button" class="dms-btn dms-btn-primary" data-dms-catalog-save>Save</button>
        </div>
    </div>
</div>

<!-- Permissions matrix -->
<div class="dms-tab-panel" data-dms-tab-panel="permissions" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Permission control center</h3>
                <p class="dms-section-card-desc">Single admin-owned place for role permissions, document access rules, and module-to-module access governance.</p>
            </div>
            <div class="dms-table-actions">
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-permission-refresh>Refresh</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-permission-save<?= $saveDisabled; ?>>Save Permissions</button>
            </div>
        </div>
        <?php if (!$canManagePermissions): ?>
        <div class="dms-inline-alert dms-inline-alert--warning" style="margin:12px;">You can view settings, but only Admin / DMS Admin can change permissions.</div>
        <?php endif; ?>
        <div class="dms-section-card-body is-flush">
            <div data-dms-permission-summary style="padding:12px;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;">
                <div class="dms-empty-state" style="grid-column:1/-1;padding:14px;"><div class="dms-empty-state-title">Loading live permission matrix…</div></div>
            </div>
            <div class="dms-table-wrap" style="max-height:520px;overflow:auto;">
                <table class="dms-table" style="font-size:11px;min-width:1180px;" data-dms-permission-table>
                    <thead data-dms-permission-head><tr><th>Permission</th></tr></thead>
                    <tbody data-dms-permission-matrix><tr><td>Loading matrix…</td></tr></tbody>
                </table>
            </div>
            <p class="dms-text-muted-sm" style="padding:10px 12px;margin:0;">Changes are staged in this matrix and saved only when Admin clicks <strong>Save Permissions</strong>. Permission changes are written to <code>dms_role_permissions</code> and audited in Audit Logs.</p>
        </div>
    </div>

    <div class="dms-section-card" style="margin-top:14px;">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Document access rules</h3>
                <p class="dms-section-card-desc">Centralized document-level rule management. Document Library stays clean and only enforces these rules.</p>
            </div>
            <div class="dms-table-actions">
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-document-rule-load>Load Rules</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-document-rule-save<?= $saveDisabled; ?>>Save Rule</button>
            </div>
        </div>
        <div class="dms-section-card-body">
            <div class="dms-grid-2" style="grid-template-columns:1fr 1fr 1fr 1fr;gap:12px;align-items:end;">
                <label style="font-size:12px;font-weight:600;">Document ID
                    <input type="number" class="dms-input" style="width:100%;margin-top:4px;" placeholder="Example: 46" data-dms-document-permission-id>
                </label>
                <label style="font-size:12px;font-weight:600;">Subject type
                    <select class="dms-select" style="width:100%;margin-top:4px;" data-dms-document-rule-subject-type>
                        <option value="role">Role</option>
                        <option value="user">User ID</option>
                        <option value="module">Module</option>
                        <option value="department">Department</option>
                    </select>
                </label>
                <label style="font-size:12px;font-weight:600;">Subject value
                    <input type="text" class="dms-input" style="width:100%;margin-top:4px;" placeholder="dms_manager / 177 / Finance / HR" data-dms-document-rule-subject-value>
                </label>
                <label style="font-size:12px;font-weight:600;">Expiry
                    <input type="date" class="dms-input" style="width:100%;margin-top:4px;" data-dms-document-rule-expires>
                </label>
            </div>
            <div style="margin-top:12px;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;" data-dms-document-rule-levels>
                <label class="dms-filter-item"><input type="checkbox" value="view" checked> View</label>
                <label class="dms-filter-item"><input type="checkbox" value="download"> Download</label>
                <label class="dms-filter-item"><input type="checkbox" value="edit"> Edit</label>
                <label class="dms-filter-item"><input type="checkbox" value="share"> Share</label>
                <label class="dms-filter-item"><input type="checkbox" value="manage"> Manage</label>
            </div>
            <label style="font-size:12px;font-weight:600;display:block;margin-top:12px;">Reason / notes
                <textarea class="dms-input" rows="2" style="width:100%;margin-top:4px;" placeholder="Why this access is needed" data-dms-document-rule-reason></textarea>
            </label>
            <div class="dms-table-wrap" style="margin-top:12px;max-height:260px;overflow:auto;">
                <table class="dms-table" style="font-size:11px;" data-dms-document-rules-table>
                    <thead><tr><th>ID</th><th>Subject</th><th>Permission</th><th>Status</th><th>Expires</th><th>Actions</th></tr></thead>
                    <tbody data-dms-document-rules-body><tr><td colspan="6" class="dms-empty-hint">Enter a Document ID and click Load Rules.</td></tr></tbody>
                </table>
            </div>
            <p class="dms-text-muted-sm" style="margin:12px 0 0;">Backend checks remain active for Open, Download, Edit, New Version, Trash, Restore, and Permanent Delete. All grants/revokes are audited centrally.</p>
        </div>
    </div>

    <div class="dms-section-card" style="margin-top:14px;">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Module sync guardrails</h3>
                <p class="dms-section-card-desc">Keeps each ERP module aligned with DMS document access and module exchange rules.</p>
            </div>
            <span class="dms-chip dms-chip--approved">Centralized</span>
        </div>
        <div class="dms-section-card-body">
            <div class="dms-grid-2" style="grid-template-columns:repeat(4,1fr);gap:10px;">
                <label class="dms-filter-item"><input type="checkbox" checked disabled> HRMS documents controlled by HRMS role rules</label>
                <label class="dms-filter-item"><input type="checkbox" checked disabled> Finance documents controlled by Finance role rules</label>
                <label class="dms-filter-item"><input type="checkbox" checked disabled> Procurement-to-Finance exchange audited</label>
                <label class="dms-filter-item"><input type="checkbox" checked disabled> Confidential documents blocked unless allowed</label>
            </div>
        </div>
    </div>
</div>

<!-- Theme -->
<div class="dms-tab-panel" data-dms-tab-panel="theme" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Look &amp; feel</h3>
                <p class="dms-section-card-desc">Organization theme for every DMS user. Light/dark and accent changes apply across the company.</p>
            </div>
        </div>
        <div class="dms-section-card-body">
            <p style="font-size:12px;font-weight:600;margin:0 0 8px;">Accent color</p>
            <div class="dms-grid-2" style="grid-template-columns:repeat(4,1fr);gap:12px;" data-dms-accent-swatches>
                <?php
                $accentSwatches = array(
                    array('id' => 'enterprise-blue', 'name' => 'Enterprise Blue', 'swatch' => '#1a73e8'),
                    array('id' => 'google-slate', 'name' => 'Google Slate', 'swatch' => '#5f6368'),
                    array('id' => 'aws-indigo', 'name' => 'Deep Indigo', 'swatch' => '#3b5bdb'),
                    array('id' => 'teal-modern', 'name' => 'Teal Modern', 'swatch' => '#0d9488'),
                    array('id' => 'emerald-operations', 'name' => 'Emerald Operations', 'swatch' => '#188038'),
                    array('id' => 'rose-compliance', 'name' => 'Rose Compliance', 'swatch' => '#c5221f'),
                    array('id' => 'midnight-corporate', 'name' => 'Midnight Corporate', 'swatch' => '#202124'),
                    array('id' => 'violet-premium', 'name' => 'Classic Blue', 'swatch' => '#4285f4'),
                );
                foreach ($accentSwatches as $i => $preset):
                ?>
                <button type="button" class="dms-accent-swatch<?= $i === 0 ? ' is-active' : ''; ?>" style="background:<?= $dmsUi->escape($preset['swatch']); ?>;" data-dms-accent-swatch data-accent="<?= $dmsUi->escape($preset['id']); ?>" title="<?= $dmsUi->escape($preset['name']); ?>" aria-label="<?= $dmsUi->escape($preset['name']); ?>"></button>
                <?php endforeach; ?>
            </div>
            <p style="font-size:12px;color:var(--dms-text-muted);margin:12px 0 0;">Selected: <strong data-dms-accent-label>Enterprise Blue</strong></p>

            <div style="margin-top:18px;">
                <p style="font-size:12px;font-weight:600;margin:0 0 8px;">Display mode</p>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="dms-btn dms-btn-sm" data-dms-pref-theme="light">Light</button>
                    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-pref-theme="dark">Dark</button>
                </div>
            </div>

            <div style="margin-top:16px;">
                <div class="dms-toggle-row">
                    <span class="dms-toggle-row-label">Compact sidebar</span>
                    <label class="dms-toggle"><input type="checkbox" data-dms-pref="compact_sidebar"><span class="dms-toggle-slider"></span></label>
                </div>
                <div class="dms-toggle-row">
                    <span class="dms-toggle-row-label">High contrast mode</span>
                    <label class="dms-toggle"><input type="checkbox" data-dms-pref="high_contrast"><span class="dms-toggle-slider"></span></label>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Notifications -->
<div class="dms-tab-panel" data-dms-tab-panel="notifications" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Notifications</h3>
                <p class="dms-section-card-desc">Simple on / off controls. Open this screen from the top-bar bell any time.</p>
            </div>
        </div>
        <div class="dms-section-card-body">
            <div class="dms-toggle-row">
                <span>
                    <span class="dms-toggle-row-label">Turn notifications on</span>
                    <span class="dms-empty-state-text" style="display:block;margin-top:2px;">Master switch for the top-bar bell and in-app alerts.</span>
                </span>
                <label class="dms-toggle"><input type="checkbox" data-dms-pref="notifications_enabled"><span class="dms-toggle-slider"></span></label>
            </div>
            <div class="dms-toggle-row">
                <span>
                    <span class="dms-toggle-row-label">Approval &amp; reject alerts</span>
                    <span class="dms-empty-state-text" style="display:block;margin-top:2px;">When someone needs to approve or a decision is made.</span>
                </span>
                <label class="dms-toggle"><input type="checkbox" data-dms-pref="notify_approvals"><span class="dms-toggle-slider"></span></label>
            </div>
            <div class="dms-toggle-row">
                <span>
                    <span class="dms-toggle-row-label">Upload &amp; new document alerts</span>
                    <span class="dms-empty-state-text" style="display:block;margin-top:2px;">When files are uploaded or registered.</span>
                </span>
                <label class="dms-toggle"><input type="checkbox" data-dms-pref="notify_uploads"><span class="dms-toggle-slider"></span></label>
            </div>
            <div class="dms-toggle-row">
                <span>
                    <span class="dms-toggle-row-label">Share alerts</span>
                    <span class="dms-empty-state-text" style="display:block;margin-top:2px;">When a document is shared with you.</span>
                </span>
                <label class="dms-toggle"><input type="checkbox" data-dms-pref="notify_shares"><span class="dms-toggle-slider"></span></label>
            </div>
            <div class="dms-toggle-row">
                <span>
                    <span class="dms-toggle-row-label">Expiry reminders</span>
                    <span class="dms-empty-state-text" style="display:block;margin-top:2px;">When certificates or policies are about to expire.</span>
                </span>
                <label class="dms-toggle"><input type="checkbox" data-dms-pref="notify_expiry"><span class="dms-toggle-slider"></span></label>
            </div>
            <p class="dms-text-muted-sm" style="margin:14px 0 0;">Tip: change a toggle and it saves instantly. No engineer setup required.</p>
        </div>
    </div>
</div>

<!-- Email Delivery -->
<div class="dms-tab-panel" data-dms-tab-panel="email-delivery" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Email Delivery <span class="dms-status-chip dms-status-soft">Optional</span></h3>
                <p class="dms-section-card-desc">DMS works without email. In-app notifications, the topbar bell, dashboard alerts, and audit logs remain the primary notification flow. Enable SMTP only when the company wants email alerts, external share emails, or digest delivery.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-email-refresh>Refresh</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-email-process>Process email queue</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-email-retry>Retry failed emails</button>
            </div>
        </div>
        <div class="dms-section-card-body">
            <div data-dms-email-optional-banner class="dms-empty-state" style="padding:12px;margin-bottom:12px;text-align:left;">
                <div class="dms-empty-state-title">Email delivery is optional and disabled by default.</div>
                <div class="dms-empty-state-text">Use Settings → Notifications and the topbar bell for the main DMS alert flow. SMTP does not block document upload, preview, versioning, audit, approvals, retention, or module exchange.</div>
            </div>

            <div data-dms-email-summary style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px;">
                <div class="dms-empty-state" style="grid-column:1/-1;padding:14px;"><div class="dms-empty-state-title">Loading optional email delivery center…</div></div>
            </div>

            <div class="dms-grid-2" style="gap:12px;align-items:start;">
                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Optional SMTP profile</h4><p class="dms-section-card-desc">Keep disabled unless your company wants email outside the ERP screen. Mock mode can be used for safe testing.</p></div></div>
                    <div class="dms-section-card-body">
                        <form data-dms-smtp-form>
                            <label class="dms-toggle-row" style="margin:0 0 12px;padding:10px;border:1px solid var(--dms-border-soft);border-radius:8px;background:var(--dms-bg-soft);">
                                <span><span class="dms-toggle-row-label">Enable email delivery</span><span class="dms-empty-state-text" style="display:block;margin-top:2px;">Off means DMS uses only in-app notifications and audit logs.</span></span>
                                <label class="dms-toggle"><input type="checkbox" name="email_delivery_enabled"><span class="dms-toggle-slider"></span></label>
                            </label>
                            <div class="dms-grid-2" style="gap:10px;">
                                <label style="font-size:12px;font-weight:600;">Profile key<input class="dms-input" name="profile_key" value="default_smtp" style="width:100%;margin-top:4px;"></label>
                                <label style="font-size:12px;font-weight:600;">Profile name<input class="dms-input" name="profile_name" value="Default DMS SMTP Profile" style="width:100%;margin-top:4px;"></label>
                                <label style="font-size:12px;font-weight:600;">SMTP host<input class="dms-input" name="smtp_host" value="" placeholder="smtp.company.com" style="width:100%;margin-top:4px;"></label>
                                <label style="font-size:12px;font-weight:600;">Port<input class="dms-input" name="smtp_port" value="587" style="width:100%;margin-top:4px;"></label>
                                <label style="font-size:12px;font-weight:600;">Encryption<select class="dms-select" name="smtp_encryption" style="width:100%;margin-top:4px;"><option value="tls">TLS</option><option value="ssl">SSL</option><option value="none">None</option></select></label>
                                <label style="font-size:12px;font-weight:600;">Username<input class="dms-input" name="smtp_username" style="width:100%;margin-top:4px;"></label>
                                <label style="font-size:12px;font-weight:600;">Password<input class="dms-input" name="smtp_password" type="password" style="width:100%;margin-top:4px;" placeholder="Leave blank to keep existing"></label>
                                <label style="font-size:12px;font-weight:600;">From email<input class="dms-input" name="from_email" value="" placeholder="dms@company.com" style="width:100%;margin-top:4px;"></label>
                                <label style="font-size:12px;font-weight:600;">From name<input class="dms-input" name="from_name" value="Document Management System" style="width:100%;margin-top:4px;"></label>
                                <label style="font-size:12px;font-weight:600;">Reply-to<input class="dms-input" name="reply_to_email" value="" placeholder="no-reply@company.com" style="width:100%;margin-top:4px;"></label>
                            </div>
                            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px;align-items:center;">
                                <label class="dms-toggle-row" style="margin:0;"><span class="dms-toggle-row-label">Mock mode</span><label class="dms-toggle"><input type="checkbox" name="is_mock_mode" checked><span class="dms-toggle-slider"></span></label></label>
                                <label class="dms-toggle-row" style="margin:0;"><span class="dms-toggle-row-label">Default</span><label class="dms-toggle"><input type="checkbox" name="is_default" checked><span class="dms-toggle-slider"></span></label></label>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-smtp-save>Save optional email settings</button>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-smtp-test>Send test email</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">External share policies</h4><p class="dms-section-card-desc">Used only when external email/link sharing is enabled. Internal module sharing still works through DMS permissions and in-app alerts.</p></div></div>
                    <div class="dms-section-card-body is-flush">
                        <div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Policy</th><th>Security</th><th>Expiry</th><th>Controls</th></tr></thead><tbody data-dms-email-share-policies><tr><td colspan="4" class="dms-empty-hint">No external email share policies loaded.</td></tr></tbody></table></div>
                    </div>
                </div>
            </div>

            <div class="dms-grid-2" style="gap:12px;align-items:start;margin-top:12px;">
                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Optional email queue</h4><p class="dms-section-card-desc">Inactive until SMTP email delivery is enabled. In-app notifications do not use this queue.</p></div></div>
                    <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Recipient</th><th>Subject</th><th>Status</th><th>Attempts</th></tr></thead><tbody data-dms-email-queue><tr><td colspan="4" class="dms-empty-hint">Email delivery is optional and currently disabled.</td></tr></tbody></table></div></div>
                </div>
                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Pending restricted external shares</h4><p class="dms-section-card-desc">Relevant only if external email/link sharing is enabled.</p></div></div>
                    <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Document</th><th>Recipient</th><th>Reason</th><th>Action</th></tr></thead><tbody data-dms-email-pending-shares><tr><td colspan="4" class="dms-empty-hint">No pending restricted external shares.</td></tr></tbody></table></div></div>
                </div>
            </div>

            <div class="dms-section-card" style="margin:12px 0 0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Email delivery audit</h4><p class="dms-section-card-desc">Only email/SMPP/link-delivery events appear here. Core DMS actions remain in Governance → Audit Logs.</p></div></div>
                <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Type</th><th>Target</th><th>Status</th><th>Created</th></tr></thead><tbody data-dms-email-logs><tr><td colspan="4" class="dms-empty-hint">No optional email delivery logs yet.</td></tr></tbody></table></div></div>
            </div>
        </div>
    </div>
</div>


<!-- E-Sign Evidence -->
<div class="dms-tab-panel" data-dms-tab-panel="esign-evidence" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Digital Signature / E-Sign Evidence Center</h3>
                <p class="dms-section-card-desc">Step 16 foundation for signer evidence, OTP/consent capture, certificate generation, verification, revocation, and audit-grade signature proof.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-esign-evidence-refresh>Refresh</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-esign-generate-certificate>Generate certificate</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-esign-verify-open>Verify certificate</button>
            </div>
        </div>
        <div class="dms-section-card-body">
            <div data-dms-esign-evidence-summary style="display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:14px;">
                <div class="dms-empty-state" style="grid-column:1/-1;padding:14px;"><div class="dms-empty-state-title">Loading e-sign evidence center…</div></div>
            </div>

            <div class="dms-grid-2" style="gap:12px;align-items:start;margin-bottom:12px;">
                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head">
                        <div>
                            <h4 class="dms-section-card-title" style="font-size:14px;">My signature profile</h4>
                            <p class="dms-section-card-desc">Admin/manager signs using a verified profile. Signature is applied only after consent during signing.</p>
                        </div>
                        <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-signature-profile-save>Save Signature</button>
                    </div>
                    <div class="dms-section-card-body">
                        <div data-dms-signature-profile-status class="dms-inline-alert" style="margin-bottom:10px;">Loading signature profile…</div>
                        <div class="dms-grid-2" style="gap:10px;align-items:start;">
                            <div>
                                <label style="font-size:12px;font-weight:600;">Signer name<input class="dms-input" style="width:100%;margin-top:4px;" data-dms-signature-field="signer_name" value="<?= $dmsUi->escape($demo['current_user']['name'] ?? 'ERP User'); ?>"></label>
                                <label style="font-size:12px;font-weight:600;display:block;margin-top:8px;">Signer role<input class="dms-input" style="width:100%;margin-top:4px;" data-dms-signature-field="signer_role" value="Admin / Manager"></label>
                                <label style="font-size:12px;font-weight:600;display:block;margin-top:8px;">Signer email<input class="dms-input" style="width:100%;margin-top:4px;" data-dms-signature-field="signer_email" placeholder="optional@example.com"></label>
                                <label style="font-size:12px;font-weight:600;display:block;margin-top:8px;">Upload signature image<input type="file" class="dms-input" style="width:100%;margin-top:4px;" accept=".png,.jpg,.jpeg,.webp" data-dms-signature-file></label>
                                <label style="font-size:12px;font-weight:600;display:block;margin-top:8px;">Stamp style
                                    <select class="dms-input" style="width:100%;margin-top:4px;" data-dms-signature-field="stamp_style">
                                        <option value="name">Approver name signature</option>
                                        <option value="company_stamp">Company authorized stamp</option>
                                    </select>
                                </label>
                                <label style="font-size:12px;font-weight:600;display:block;margin-top:8px;">Or type signature (approver name)<input class="dms-input" style="width:100%;margin-top:4px;" data-dms-signature-field="typed_signature" placeholder="e.g. Praful S. Shah"></label>
                            </div>
                            <div>
                                <div style="font-size:12px;font-weight:600;margin-bottom:4px;">Draw signature</div>
                                <canvas data-dms-signature-canvas width="520" height="160" style="width:100%;height:160px;background:#fff;border:1px dashed var(--dms-border);border-radius:8px;touch-action:none;"></canvas>
                                <div style="display:flex;gap:8px;margin-top:8px;justify-content:space-between;align-items:center;">
                                    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-signature-clear>Clear drawing</button>
                                    <span class="dms-text-muted-sm">Saved profile is used for future signatures.</span>
                                </div>
                                <div data-dms-signature-preview style="margin-top:10px;min-height:60px;border:1px solid var(--dms-border-soft);border-radius:8px;padding:8px;background:var(--dms-surface-soft);"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head">
                        <div>
                            <h4 class="dms-section-card-title" style="font-size:14px;">My pending signatures</h4>
                            <p class="dms-section-card-desc">Documents waiting for the logged-in signer. Actual signing happens from Document Library or this list.</p>
                        </div>
                        <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-signature-refresh>Refresh</button>
                    </div>
                    <div class="dms-section-card-body is-flush">
                        <div class="dms-table-wrap">
                            <table class="dms-table dms-table-stack">
                                <thead><tr><th>Document</th><th>Signer</th><th>Status</th><th>Action</th></tr></thead>
                                <tbody data-dms-signature-pending><tr><td colspan="4" class="dms-empty-hint">No pending signatures loaded.</td></tr></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="dms-grid-2" style="gap:12px;align-items:start;">
                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head">
                        <div>
                            <h4 class="dms-section-card-title" style="font-size:14px;">Evidence policies</h4>
                            <p class="dms-section-card-desc">Signer authentication and certificate rules.</p>
                        </div>
                    </div>
                    <div class="dms-section-card-body is-flush">
                        <div class="dms-table-wrap">
                            <table class="dms-table dms-table-stack">
                                <thead><tr><th>Policy</th><th>Provider</th><th>Authentication</th><th>Certificate</th><th>Status</th></tr></thead>
                                <tbody data-dms-esign-policies><tr><td colspan="5" class="dms-empty-hint">Import Step 16 SQL and refresh.</td></tr></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head">
                        <div>
                            <h4 class="dms-section-card-title" style="font-size:14px;">Signed / pending evidence</h4>
                            <p class="dms-section-card-desc">Generate certificates or rebuild evidence where needed.</p>
                        </div>
                    </div>
                    <div class="dms-section-card-body is-flush">
                        <div class="dms-table-wrap">
                            <table class="dms-table dms-table-stack">
                                <thead><tr><th>Document</th><th>Signer</th><th>Evidence</th><th>Certificate</th><th>Action</th></tr></thead>
                                <tbody data-dms-esign-requests><tr><td colspan="5" class="dms-empty-hint">No signed or pending e-sign requests loaded.</td></tr></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="dms-section-card" style="margin:12px 0 0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                <div class="dms-section-card-head">
                    <div>
                        <h4 class="dms-section-card-title" style="font-size:14px;">Certificate center</h4>
                        <p class="dms-section-card-desc">Issued certificates with hash verification and revocation controls.</p>
                    </div>
                </div>
                <div class="dms-section-card-body is-flush">
                    <div class="dms-table-wrap">
                        <table class="dms-table dms-table-stack">
                            <thead><tr><th>Certificate</th><th>Document</th><th>Signer</th><th>Hash</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody data-dms-esign-certificates><tr><td colspan="6" class="dms-empty-hint">No certificates generated yet.</td></tr></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="dms-grid-2" style="gap:12px;align-items:start;margin-top:12px;">
                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head">
                        <div>
                            <h4 class="dms-section-card-title" style="font-size:14px;">Evidence event trail</h4>
                            <p class="dms-section-card-desc">Consent, OTP, IP, device, and integrity hash events.</p>
                        </div>
                    </div>
                    <div class="dms-section-card-body is-flush">
                        <div class="dms-table-wrap">
                            <table class="dms-table dms-table-stack">
                                <thead><tr><th>Event</th><th>Signer</th><th>Authentication</th><th>Created</th></tr></thead>
                                <tbody data-dms-esign-events><tr><td colspan="4" class="dms-empty-hint">No evidence events yet.</td></tr></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head">
                        <div>
                            <h4 class="dms-section-card-title" style="font-size:14px;">Verification history</h4>
                            <p class="dms-section-card-desc">Recent certificate verification attempts and results.</p>
                        </div>
                    </div>
                    <div class="dms-section-card-body is-flush">
                        <div class="dms-table-wrap">
                            <table class="dms-table dms-table-stack">
                                <thead><tr><th>Certificate</th><th>Status</th><th>Result</th><th>Created</th></tr></thead>
                                <tbody data-dms-esign-verifications><tr><td colspan="4" class="dms-empty-hint">No verification logs yet.</td></tr></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top:14px;padding:12px;border:1px solid var(--dms-border-soft);border-radius:8px;background:var(--dms-surface-soft);">
                <strong style="font-size:13px;">Operational rule</strong>
                <p class="dms-text-muted-sm" style="margin:4px 0 0;">A signed document should store signer identity, consent, IP/device evidence, document hash, certificate hash, and certificate status. Revocation must keep the certificate history instead of deleting it.</p>
            </div>
        </div>
    </div>
</div>

<!-- Advanced Admin / System Health -->
<?php if ($isDmsAdmin): ?>
<div class="dms-tab-panel" data-dms-tab-panel="storage-integrity" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Advanced Admin / System Health</h3>
                <p class="dms-section-card-desc">Admin-only diagnostic center for storage health, file integrity, backup readiness, orphan checks, and cleanup guardrails. This is hidden from normal business users.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-storage-refresh>Refresh</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-storage-integrity>Run integrity check</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-storage-orphan-scan>Dry-run cleanup scan</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-storage-virus-scan>Mock virus scan</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-storage-backup>Backup manifest</button>
            </div>
        </div>
        <div class="dms-section-card-body">
            <div class="dms-empty-hint" style="margin-bottom:12px;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;">
                <span><strong>Use only when needed:</strong> preview failures, missing files, backup checks, hash mismatch, orphan cleanup, or release diagnostics.</span>
                <span class="dms-chip dms-chip--muted">DMS Admin only</span>
            </div>
            <div data-dms-storage-summary style="display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-bottom:14px;">
                <div class="dms-empty-state" style="grid-column:1/-1;padding:14px;"><div class="dms-empty-state-title">Loading storage integrity center…</div></div>
            </div>

            <div class="dms-grid-2" style="gap:12px;align-items:start;">
                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Storage locations</h4><p class="dms-section-card-desc">Primary, generated, backup manifest and quarantine locations.</p></div></div>
                    <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Location</th><th>Role</th><th>Path</th><th>Status</th></tr></thead><tbody data-dms-storage-locations><tr><td colspan="4" class="dms-empty-hint">Import Step 20 SQL and refresh.</td></tr></tbody></table></div></div>
                </div>
                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Runtime capability</h4><p class="dms-section-card-desc">Local server support for hashes, scanning, and manifest backup.</p></div></div>
                    <div class="dms-section-card-body"><div data-dms-storage-capabilities style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;"><div class="dms-empty-hint">Checking capabilities…</div></div></div>
                </div>
            </div>

            <div class="dms-section-card" style="margin:12px 0 0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Recent integrity snapshots</h4><p class="dms-section-card-desc">File existence, size and SHA-256 verification results.</p></div></div>
                <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Document / File</th><th>Status</th><th>Size</th><th>Hash</th><th>Verified</th></tr></thead><tbody data-dms-storage-integrity-rows><tr><td colspan="5" class="dms-empty-hint">No integrity snapshots loaded.</td></tr></tbody></table></div></div>
            </div>

            <div class="dms-grid-2" style="gap:12px;align-items:start;margin-top:12px;">
                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Cleanup jobs & findings</h4><p class="dms-section-card-desc">Dry-run orphan/missing/corruption scans before any destructive action.</p></div></div>
                    <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Job</th><th>Status</th><th>Checked</th><th>Issues</th></tr></thead><tbody data-dms-storage-jobs><tr><td colspan="4" class="dms-empty-hint">No cleanup jobs yet.</td></tr></tbody></table></div></div>
                </div>
                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Backup rules & runs</h4><p class="dms-section-card-desc">Manifest-based backup readiness with hash verification.</p></div></div>
                    <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Rule / Run</th><th>Frequency</th><th>Status</th><th>Files</th></tr></thead><tbody data-dms-storage-backups><tr><td colspan="4" class="dms-empty-hint">No backup data yet.</td></tr></tbody></table></div></div>
                </div>
            </div>

            <div class="dms-grid-2" style="gap:12px;align-items:start;margin-top:12px;">
                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Virus scan placeholder</h4><p class="dms-section-card-desc">Mock clean scanner now; ClamAV/cloud AV provider can be plugged in later.</p></div></div>
                    <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Scan</th><th>Document</th><th>Status</th><th>Threat</th></tr></thead><tbody data-dms-storage-virus><tr><td colspan="4" class="dms-empty-hint">No scan jobs yet.</td></tr></tbody></table></div></div>
                </div>
                <div class="dms-section-card" style="margin:0;box-shadow:none;border:1px solid var(--dms-border-soft);">
                    <div class="dms-section-card-head">
                        <div><h4 class="dms-section-card-title" style="font-size:14px;">Quarantine & storage events</h4><p class="dms-section-card-desc">Manual quarantine and storage audit event trail.</p></div>
                        <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-storage-quarantine>Quarantine document</button>
                    </div>
                    <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Event / Quarantine</th><th>Document</th><th>Status</th><th>Created</th></tr></thead><tbody data-dms-storage-events><tr><td colspan="4" class="dms-empty-hint">No storage events yet.</td></tr></tbody></table></div></div>
                </div>
            </div>

            <div style="margin-top:14px;padding:12px;border:1px solid var(--dms-border-soft);border-radius:8px;background:var(--dms-surface-soft);">
                <strong style="font-size:13px;">Safety rule</strong>
                <p class="dms-text-muted-sm" style="margin:4px 0 0;">Step 20 uses dedicated tables and dry-run cleanup by default. It does not add more columns to <code>dms_documents</code> and does not delete files automatically.</p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>


<!-- Production QA -->
<?php if ($isDmsAdmin): ?>
<div class="dms-tab-panel" data-dms-tab-panel="production-qa" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Production Hardening / Final QA / Integration Readiness</h3>
                <p class="dms-section-card-desc">Run final DMS checks before testing with HRMS, Finance, Procurement, Inventory, AMSERP, email delivery, scanner/API ingestion, PDF generation, and storage governance.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-production-refresh>Refresh</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-production-smoke>Run smoke tests</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-production-schema>Schema check</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-production-integrations>Integration checks</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-production-deployment>Deployment checklist</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-production-snapshot>Release snapshot</button>
            </div>
        </div>
        <div class="dms-section-card-body">
            <div data-dms-production-summary style="display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-bottom:14px;">
                <div class="dms-empty-state" style="grid-column:1/-1;padding:14px;"><div class="dms-empty-state-title">Loading production QA center…</div></div>
            </div>
            <div class="dms-grid-2" style="align-items:start;">
                <div class="dms-section-card" style="box-shadow:none;">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Smoke test results</h4><p class="dms-section-card-desc">Core DMS routes, tables, and critical data readiness.</p></div></div>
                    <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Test</th><th>Status</th><th>Details</th></tr></thead><tbody data-dms-production-smoke-results><tr><td colspan="3" class="dms-empty-hint">Run smoke tests after importing Step 21 SQL.</td></tr></tbody></table></div></div>
                </div>
                <div class="dms-section-card" style="box-shadow:none;">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Integration readiness</h4><p class="dms-section-card-desc">ERP attachment bridge readiness by module.</p></div></div>
                    <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Module</th><th>Status</th><th>Required work</th></tr></thead><tbody data-dms-production-integrations-results><tr><td colspan="3" class="dms-empty-hint">Run integration checks.</td></tr></tbody></table></div></div>
                </div>
            </div>
            <div class="dms-grid-2" style="align-items:start;margin-top:14px;">
                <div class="dms-section-card" style="box-shadow:none;">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Deployment readiness findings</h4><p class="dms-section-card-desc">Blocking, warning, and informational findings before user testing.</p></div></div>
                    <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Area</th><th>Severity</th><th>Finding</th></tr></thead><tbody data-dms-production-findings><tr><td colspan="3" class="dms-empty-hint">No findings loaded.</td></tr></tbody></table></div></div>
                </div>
                <div class="dms-section-card" style="box-shadow:none;">
                    <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Release checklist</h4><p class="dms-section-card-desc">Final items to complete before deep testing and module integration.</p></div></div>
                    <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Checklist item</th><th>Owner</th><th>Status</th></tr></thead><tbody data-dms-production-checklist><tr><td colspan="3" class="dms-empty-hint">Run deployment checklist.</td></tr></tbody></table></div></div>
                </div>
            </div>
            <div class="dms-section-card" style="box-shadow:none;margin-top:14px;">
                <div class="dms-section-card-head"><div><h4 class="dms-section-card-title" style="font-size:14px;">Recent QA events</h4><p class="dms-section-card-desc">Smoke tests, integration checks, schema checks, release snapshots, and readiness events.</p></div></div>
                <div class="dms-section-card-body is-flush"><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Event</th><th>Status</th><th>Created</th></tr></thead><tbody data-dms-production-events><tr><td colspan="3" class="dms-empty-hint">No QA events yet.</td></tr></tbody></table></div></div>
            </div>
            <div class="dms-empty-hint" style="margin-top:12px;">This center does not alter business documents. It writes QA runs, findings, and checklist records only.</div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- OCR & processing -->
<?php
$ocrRuntime = (isset($ocr_runtime) && is_array($ocr_runtime)) ? $ocr_runtime : array();
$ocrReady = !empty($ocrRuntime['ocr_ready']);
$ocrEnabled = !empty($ocrRuntime['ocr_enabled']);
$ocrChip = $ocrReady ? 'OCR ready' : ($ocrEnabled ? 'OCR enabled — install Tesseract' : 'OCR status');
$ocrHint = (string) ($ocrRuntime['install_hint'] ?? 'Install Tesseract OCR for image/scanned-PDF text. Queue worker: php writable/dms_queue_work_once.php');
?>
<div class="dms-tab-panel" data-dms-tab-panel="ocr" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">OCR &amp; document processing</h3>
                <p class="dms-section-card-desc">Uploads enqueue malware check → text extract → OCR → search index. Monitor jobs on Processing Monitor.</p>
            </div>
            <span class="dms-chip<?= $ocrReady ? '' : ' dms-chip--muted'; ?>" data-dms-ocr-status-chip><?= $dmsUi->escape($ocrChip); ?></span>
        </div>
        <div class="dms-section-card-body">
            <div class="dms-grid-2" data-dms-ocr-runtime>
                <div class="dms-kpi-card" style="min-height:auto;">
                    <div class="dms-kpi-card-label">OCR enabled</div>
                    <div class="dms-kpi-card-value" style="font-size:20px;"><?= $ocrEnabled ? 'Yes' : 'No'; ?></div>
                    <div class="dms-kpi-card-sub">DMS_OCR_ENABLED</div>
                </div>
                <div class="dms-kpi-card" style="min-height:auto;">
                    <div class="dms-kpi-card-label">Tesseract</div>
                    <div class="dms-kpi-card-value" style="font-size:20px;"><?= !empty($ocrRuntime['tesseract_available']) ? 'Found' : 'Missing'; ?></div>
                    <div class="dms-kpi-card-sub"><?= $dmsUi->escape((string) ($ocrRuntime['tesseract_binary'] ?? 'Not detected')); ?></div>
                </div>
                <div class="dms-kpi-card" style="min-height:auto;">
                    <div class="dms-kpi-card-label">pdftotext</div>
                    <div class="dms-kpi-card-value" style="font-size:20px;"><?= !empty($ocrRuntime['pdftotext_available']) ? 'Found' : 'Optional'; ?></div>
                    <div class="dms-kpi-card-sub"><?= $dmsUi->escape((string) ($ocrRuntime['pdftotext_binary'] ?? 'Built-in PDF probe used')); ?></div>
                </div>
                <div class="dms-kpi-card" style="min-height:auto;">
                    <div class="dms-kpi-card-label">PDF→image</div>
                    <div class="dms-kpi-card-value" style="font-size:20px;"><?= !empty($ocrRuntime['pdf_rasterizer_available']) ? 'Found' : 'Optional'; ?></div>
                    <div class="dms-kpi-card-sub"><?= $dmsUi->escape((string) ($ocrRuntime['pdf_rasterizer_binary'] ?? 'Needed for scanned PDF OCR')); ?></div>
                </div>
            </div>
            <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-ocr-refresh>Refresh status</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-nav="processing-monitor">Open Processing Monitor</button>
            </div>
            <p class="dms-text-muted-sm" style="margin-top:12px;" data-dms-ocr-hint><?= $dmsUi->escape($ocrHint); ?></p>
        </div>
    </div>
</div>

<!-- Ingestion -->
<div class="dms-tab-panel" data-dms-tab-panel="ingestion" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Email, scanner, mobile, and API intake</h3>
                <p class="dms-section-card-desc">Step 10 foundation for documents entering DMS from outside the manual upload page.</p>
            </div>
            <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-ingestion-refresh>Refresh</button>
        </div>
        <div class="dms-section-card-body">
            <div class="dms-grid-2">
                <div>
                    <h4 style="margin:0 0 8px;font-size:13px;">Channels</h4>
                    <div data-dms-ingestion-channels>
                        <div class="dms-empty-state" style="padding:18px;">
                            <div class="dms-empty-state-title">Loading intake channels…</div>
                        </div>
                    </div>
                </div>
                <div>
                    <h4 style="margin:0 0 8px;font-size:13px;">Foundation rules</h4>
                    <div class="dms-toggle-row">
                        <span class="dms-toggle-row-label">Email intake requires human review</span>
                        <label class="dms-toggle"><input type="checkbox" checked disabled><span class="dms-toggle-slider"></span></label>
                    </div>
                    <div class="dms-toggle-row">
                        <span class="dms-toggle-row-label">Scanner intake requires mapping review</span>
                        <label class="dms-toggle"><input type="checkbox" checked disabled><span class="dms-toggle-slider"></span></label>
                    </div>
                    <div class="dms-toggle-row">
                        <span class="dms-toggle-row-label">API/mobile intake can auto-register documents</span>
                        <label class="dms-toggle"><input type="checkbox" checked disabled><span class="dms-toggle-slider"></span></label>
                    </div>
                    <p class="dms-text-muted-sm">The SQL seeds a demo internal token. Replace it before production and connect real IMAP/scanner watchers later.</p>
                </div>
            </div>
        </div>
    </div>
    <div class="dms-section-card" style="margin-top:14px;">
        <div class="dms-section-card-head"><h3 class="dms-section-card-title">Recent intake activity</h3></div>
        <div class="dms-section-card-body is-flush">
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack">
                    <thead><tr><th>Source</th><th>Document</th><th>ERP record</th><th>Status</th><th>Confidence</th><th>Action</th></tr></thead>
                    <tbody data-dms-ingestion-items><tr><td colspan="6">Loading ingestion queue…</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</section>
