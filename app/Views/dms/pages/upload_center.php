<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php   ?>
<?php
$pageData = isset($workspace_page_data) && is_array($workspace_page_data)
    ? $workspace_page_data
    : array();
$companyDocumentCatalog = isset($pageData['company_document_catalog']) && is_array($pageData['company_document_catalog'])
    ? $pageData['company_document_catalog']
    : (isset($demo['company_document_catalog']) && is_array($demo['company_document_catalog'])
        ? $demo['company_document_catalog']
        : array());
$companyDocumentTypes = isset($companyDocumentCatalog['types']) && is_array($companyDocumentCatalog['types'])
    ? $companyDocumentCatalog['types']
    : array(
    array('value' => 'offer_letter', 'label' => 'Offer Letter', 'category' => 'HRMS', 'compliance_area' => 'HRMS Onboarding', 'default_department' => 'HR', 'default_security_level' => 'confidential', 'renewal_reminder_days' => 0, 'criticality' => 'high'),
    array('value' => 'appointment_letter', 'label' => 'Appointment Letter', 'category' => 'HRMS', 'compliance_area' => 'Employee Joining', 'default_department' => 'HR', 'default_security_level' => 'confidential', 'renewal_reminder_days' => 0, 'criticality' => 'high'),
    array('value' => 'payslip', 'label' => 'Payslip / Payroll Proof', 'category' => 'HRMS', 'compliance_area' => 'Payroll', 'default_department' => 'HR', 'default_security_level' => 'restricted', 'renewal_reminder_days' => 0, 'criticality' => 'high'),
    array('value' => 'payment_voucher', 'label' => 'Payment Voucher', 'category' => 'Finance', 'compliance_area' => 'Finance Approval', 'default_department' => 'Finance', 'default_security_level' => 'confidential', 'renewal_reminder_days' => 0, 'criticality' => 'high'),
    array('value' => 'vendor_invoice', 'label' => 'Vendor Invoice', 'category' => 'Finance / Procurement', 'compliance_area' => 'AP / Procurement', 'default_department' => 'Finance', 'default_security_level' => 'confidential', 'renewal_reminder_days' => 0, 'criticality' => 'high'),
    array('value' => 'purchase_order', 'label' => 'Purchase Order', 'category' => 'Procurement', 'compliance_area' => 'Procurement', 'default_department' => 'Procurement', 'default_security_level' => 'internal', 'renewal_reminder_days' => 0, 'criticality' => 'medium'),
    array('value' => 'rfq', 'label' => 'RFQ / Vendor Quotation', 'category' => 'Procurement', 'compliance_area' => 'Sourcing', 'default_department' => 'Procurement', 'default_security_level' => 'internal', 'renewal_reminder_days' => 0, 'criticality' => 'medium'),
    array('value' => 'grn', 'label' => 'GRN / Receiving Document', 'category' => 'Inventory', 'compliance_area' => 'Inventory Control', 'default_department' => 'Inventory', 'default_security_level' => 'internal', 'renewal_reminder_days' => 0, 'criticality' => 'medium'),
    array('value' => 'stock_transfer', 'label' => 'Stock Transfer / Dispatch Note', 'category' => 'Inventory', 'compliance_area' => 'Stock Movement', 'default_department' => 'Inventory', 'default_security_level' => 'internal', 'renewal_reminder_days' => 0, 'criticality' => 'medium'),
    array('value' => 'asset_handover', 'label' => 'Asset Handover / Return', 'category' => 'AMSERP', 'compliance_area' => 'Asset Custody', 'default_department' => 'Asset Management', 'default_security_level' => 'confidential', 'renewal_reminder_days' => 0, 'criticality' => 'high'),
    array('value' => 'asset_disposal', 'label' => 'Asset Disposal / Write-off', 'category' => 'AMSERP', 'compliance_area' => 'Asset Disposal', 'default_department' => 'Asset Management', 'default_security_level' => 'restricted', 'renewal_reminder_days' => 0, 'criticality' => 'high'),
    array('value' => 'legal_agreement', 'label' => 'Legal Agreement / Contract', 'category' => 'Legal', 'compliance_area' => 'Legal Compliance', 'default_department' => 'Legal', 'default_security_level' => 'restricted', 'renewal_reminder_days' => 60, 'criticality' => 'high'),
    array('value' => 'company_policy', 'label' => 'Company Policy / Circular', 'category' => 'Company General', 'compliance_area' => 'Company Governance', 'default_department' => 'Admin', 'default_security_level' => 'internal', 'renewal_reminder_days' => 0, 'criticality' => 'medium'),
    array('value' => 'board_confidential', 'label' => 'Board / Confidential Document', 'category' => 'Confidential Vault', 'compliance_area' => 'Confidential Governance', 'default_department' => 'Management', 'default_security_level' => 'restricted', 'renewal_reminder_days' => 0, 'criticality' => 'critical'),
    array('value' => 'gst_certificate', 'label' => 'GST Certificate', 'category' => 'Company Compliance', 'compliance_area' => 'Tax Compliance', 'default_department' => 'Finance', 'default_security_level' => 'internal', 'renewal_reminder_days' => 30, 'criticality' => 'high'),
    array('value' => 'trade_license', 'label' => 'Trade / Factory License', 'category' => 'Company Compliance', 'compliance_area' => 'Statutory Compliance', 'default_department' => 'Administration', 'default_security_level' => 'confidential', 'renewal_reminder_days' => 60, 'criticality' => 'high'),
);
?>
<section class="dms-page" data-dms-page="upload-center">
<?= $dmsUi->pageHeader('Workspace', 'Module Document Intake Center', 'Store documents generated by HRMS, Finance, Procurement, Inventory, AMSERP and company administration with metadata, access control, exchange tracking, workflow routing and retention rules.'); ?>

<div class="dms-setup-banner" data-dms-setup-banner hidden>
    <div>
        <strong>DMS database setup required</strong>
        <span>Import <code>database/dms_tables.sql</code> to persist uploads. Demo preview still works without DB.</span>
    </div>
</div>

<div class="dms-tabs" role="tablist">
    <button type="button" class="dms-tab is-active" role="tab" data-dms-tab="single" aria-selected="true">Single upload</button>
    <button type="button" class="dms-tab" role="tab" data-dms-tab="bulk" aria-selected="false">Bulk upload</button>
    <button type="button" class="dms-tab" role="tab" data-dms-tab="ingestion" aria-selected="false">Ingestion inbox</button>
</div>

<div class="dms-tab-panel is-active" data-dms-tab-panel="single" role="tabpanel">
    <div class="dms-grid-2">
        <div>
            <div class="dms-section-card">
                <div class="dms-section-card-head">
                    <h3 class="dms-section-card-title">Select files</h3>
                </div>
                <div class="dms-section-card-body">
                    <div class="dms-dropzone" data-dms-dropzone tabindex="0" role="button" aria-label="Drop files here or click to browse">
                        <p class="dms-dropzone-title">Drag &amp; drop files here</p>
                        <p class="dms-dropzone-hint">PDF, DOCX, XLSX up to 25 MB · or click to browse</p>
                        <input type="file" hidden data-dms-file-input accept=".pdf,.doc,.docx,.xlsx,.png,.jpg,.jpeg">
                    </div>
                    <div data-dms-upload-queue></div>
                    <div class="dms-progress" data-dms-upload-progress hidden>
                        <div class="dms-progress-bar" data-dms-progress-bar></div>
                    </div>
                    <p class="dms-upload-status" data-dms-upload-status>Ready to upload</p>
                </div>
            </div>

            <div class="dms-section-card">
                <div class="dms-section-card-head">
                    <h3 class="dms-section-card-title">Upload options</h3>
                </div>
                <div class="dms-section-card-body">
                    <div class="dms-toggle-row">
                        <span class="dms-toggle-row-label">Require approval workflow</span>
                        <label class="dms-toggle"><input type="checkbox" data-dms-upload-option="approval"><span class="dms-toggle-slider"></span></label>
                    </div>
                    <div class="dms-toggle-row">
                        <span class="dms-toggle-row-label">Auto-detect signature need and route to Approvals</span>
                        <label class="dms-toggle"><input type="checkbox" checked data-dms-upload-option="signature-routing"><span class="dms-toggle-slider"></span></label>
                    </div>
                    <p class="dms-text-muted-sm" style="margin:4px 0 10px;">DMS checks metadata such as module, document type, record type, security level, and title. If signature is required, your checked toggle is treated as permission to move the document to Approvals for signing.</p>
                    <div class="dms-toggle-row">
                        <span class="dms-toggle-row-label">Send for signature manually</span>
                        <label class="dms-toggle"><input type="checkbox" data-dms-upload-option="manual-signature"><span class="dms-toggle-slider"></span></label>
                    </div>
                    <p class="dms-text-muted-sm" style="margin:4px 0 10px;">Use this when the system does not detect the signature need, but the uploader knows the document must be signed.</p>
                    <div class="dms-toggle-row">
                        <span class="dms-toggle-row-label">Auto-extract metadata (OCR)</span>
                        <label class="dms-toggle"><input type="checkbox" checked data-dms-upload-option="ocr"><span class="dms-toggle-slider"></span></label>
                    </div>
                    <label class="dms-label" style="margin-top:10px;">OCR provider
                        <select class="dms-select" name="ocr_provider" data-dms-ocr-provider>
                            <option value="pipeline">DMS processing pipeline (recommended)</option>
                            <option value="tesseract">Tesseract (via pipeline)</option>
                        </select>
                    </label>
                    <p class="dms-text-muted-sm">Step 8 queues OCR, extracts text/metadata candidates, updates search index, and sends extracted fields to review. External OCR providers can be enabled later.</p>
                    <div class="dms-toggle-row">
                        <span class="dms-toggle-row-label">Notify department head</span>
                        <label class="dms-toggle"><input type="checkbox" checked data-dms-upload-option="notify"><span class="dms-toggle-slider"></span></label>
                    </div>
                </div>
            </div>

        </div>

        <div class="dms-section-card">
            <div class="dms-section-card-head">
                <h3 class="dms-section-card-title">Document metadata</h3>
                <p class="dms-section-card-desc">Required fields marked with *</p>
            </div>
            <div class="dms-section-card-body">
                <div class="dms-ai-panel" data-dms-ai-panel hidden>
                    <div class="dms-ai-panel-head">
                        <h4>Smart metadata suggestions</h4>
                        <p class="dms-text-muted-sm">AI-detected fields — review before uploading</p>
                    </div>
                    <div data-dms-ai-detected></div>
                    <div class="dms-ai-section-title">Suggested values</div>
                    <div data-dms-ai-suggestions></div>
                    <div class="dms-ai-section-title">Extracted fields</div>
                    <div data-dms-ai-extracted></div>
                    <div class="dms-ai-actions">
                        <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-apply-ai>Apply suggestions</button>
                        <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-reject-ai>Dismiss</button>
                    </div>
                </div>
                <form data-dms-upload-form onsubmit="return false;">
                    <input type="hidden" name="module_name" data-dms-field="module_name">
                    <input type="hidden" name="related_record_type" data-dms-field="related_record_type">
                    <input type="hidden" name="related_record_id" data-dms-field="related_record_id">
                    <input type="hidden" name="related_record_no" data-dms-field="related_record_no">
                    <input type="hidden" name="record_title" data-dms-field="record_title">
                    <div class="dms-erp-context-banner" data-dms-erp-context-banner hidden style="border:1px solid var(--dms-border-soft);border-radius:8px;padding:10px 12px;background:var(--dms-surface-soft);margin-bottom:12px;">
                        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;">
                            <div>
                                <strong style="font-size:13px;">ERP linked upload</strong>
                                <p class="dms-text-muted-sm" data-dms-erp-context-text style="margin:3px 0 0;">This upload will be attached to the selected ERP record.</p>
                            </div>
                            <span class="dms-chip">ERP Record</span>
                        </div>
                    </div>
                    <div class="dms-form-stack">
                        <label class="dms-label">Title *<input type="text" class="dms-input" name="title" data-dms-field="title" placeholder="Document title" required></label>
                        <label class="dms-label">Description<textarea class="dms-input" name="description" data-dms-field="description" rows="3" placeholder="Brief description"></textarea></label>
                        <div class="dms-grid-2">
                            <label class="dms-label">Document type *
                                <select class="dms-select" name="document_type" data-dms-field="type" required>
                                    <option value="">Select type</option>
                                    <?php foreach ((array) ($demo['doc_types'] ?? array()) as $dt): ?>
                                    <?php
                                    $documentTypeName = is_array($dt)
                                        ? trim((string) (($dt['name'] ?? '') ?: ($dt['type_name'] ?? '') ?: ($dt['document_type'] ?? '')))
                                        : trim((string) $dt);
                                    if ($documentTypeName === '') { continue; }
                                    ?>
                                    <option value="<?= $dmsUi->escape($documentTypeName); ?>"><?= $dmsUi->escape($documentTypeName); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="dms-label">Category
                                <select class="dms-select" name="category" data-dms-field="category">
                                    <option value="">Select category</option>
                                    <?php foreach ($demo['categories'] as $cat): ?>
                                    <option value="<?= $dmsUi->escape($cat['name']); ?>"><?= $dmsUi->escape($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </div>
                        <div class="dms-grid-2">
                            <label class="dms-label">Department *
                                <select class="dms-select" name="department" data-dms-field="department" required>
                                    <?php foreach ($demo['departments'] as $dept): ?>
                                    <option value="<?= $dmsUi->escape($dept); ?>"><?= $dmsUi->escape($dept); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="dms-label">Folder
                                <select class="dms-select" name="folder" data-dms-field="folder">
                                    <?php foreach ($demo['folders'] as $folder): ?>
                                    <option value="<?= $dmsUi->escape($folder['name']); ?>"><?= $dmsUi->escape($folder['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </div>
                        <div class="dms-grid-2">
                            <label class="dms-label">Visibility
                                <select class="dms-select" name="visibility" data-dms-field="visibility">
                                    <option value="Private">Private</option>
                                    <option value="Department">Department</option>
                                    <option value="Restricted">Restricted</option>
                                    <option value="Public Internal">Public Internal</option>
                                </select>
                            </label>
                            <label class="dms-label">Document scope
                                <select class="dms-select" name="document_scope" data-dms-field="document_scope">
                                    <option value="erp_record">ERP Record Document</option>
                                    <option value="company_general">Company / General Document</option>
                                    <option value="confidential">Confidential Document</option>
                                </select>
                            </label>
                        </div>
                        <div class="dms-grid-2">
                            <label class="dms-label">Source type
                                <select class="dms-select" name="source_type" data-dms-field="source_type">
                                    <option value="manual_upload">Manual Upload</option>
                                    <option value="email">Email</option>
                                    <option value="scanner">Scanner</option>
                                    <option value="mobile">Mobile</option>
                                    <option value="api">API</option>
                                    <option value="erp">ERP</option>
                                </select>
                            </label>
                            <label class="dms-label">Security level
                                <select class="dms-select" name="security_level" data-dms-field="security_level">
                                    <option value="internal">Internal</option>
                                    <option value="public_internal">Public Internal</option>
                                    <option value="confidential">Confidential</option>
                                    <option value="restricted">Restricted</option>
                                </select>
                            </label>
                        </div>
                        <div class="dms-grid-2">
                            <label class="dms-label">Expiry date
                                <input type="date" class="dms-input" name="expiry_date" data-dms-field="expiry">
                            </label>
                            <label class="dms-label">Retention status
                                <select class="dms-select" name="retention_status" data-dms-field="retention_status">
                                    <option value="active">Active</option>
                                    <option value="semi_active">Semi Active</option>
                                    <option value="archive_due">Archive Due</option>
                                    <option value="archived">Archived</option>
                                    <option value="legal_hold">Legal Hold</option>
                                </select>
                            </label>
                        </div>
                        <div class="dms-company-doc-panel" data-dms-company-doc-panel hidden style="border:1px solid var(--dms-border-soft);border-radius:8px;padding:12px;background:var(--dms-surface-soft);">
                            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:10px;">
                                <div>
                                    <strong style="font-size:13px;">Company-wide document details</strong>
                                    <p class="dms-text-muted-sm" style="margin:3px 0 0;">Use this for licenses, registrations, certificates, insurance, agreements, policies, and IT/software compliance documents.</p>
                                </div>
                                <span class="dms-chip">Company Vault</span>
                            </div>
                            <div class="dms-grid-2">
                                <label class="dms-label">Company document type *
                                    <select class="dms-select" name="company_document_type" data-dms-field="company_document_type">
                                        <option value="">Select company document</option>
                                        <?php foreach ($companyDocumentTypes as $companyType): ?>
                                        <option value="<?= $dmsUi->escape($companyType['value'] ?? $companyType['type_key'] ?? ''); ?>"
                                            data-category="<?= $dmsUi->escape($companyType['category'] ?? 'Company Document'); ?>"
                                            data-compliance-area="<?= $dmsUi->escape($companyType['compliance_area'] ?? 'General Compliance'); ?>"
                                            data-department="<?= $dmsUi->escape($companyType['default_department'] ?? 'Administration'); ?>"
                                            data-security="<?= $dmsUi->escape($companyType['default_security_level'] ?? 'internal'); ?>"
                                            data-reminder="<?= $dmsUi->escape((string) ($companyType['renewal_reminder_days'] ?? 30)); ?>"
                                            data-criticality="<?= $dmsUi->escape($companyType['criticality'] ?? 'medium'); ?>">
                                            <?= $dmsUi->escape($companyType['label'] ?? $companyType['type_label'] ?? 'Company Document'); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="dms-label">Company category
                                    <input type="text" class="dms-input" name="company_document_category" data-dms-field="company_document_category" placeholder="License / Certificate / Agreement">
                                </label>
                            </div>
                            <div class="dms-grid-2">
                                <label class="dms-label">Compliance area
                                    <input type="text" class="dms-input" name="compliance_area" data-dms-field="compliance_area" placeholder="Tax / Safety / Legal / IT">
                                </label>
                                <label class="dms-label">Issuing authority
                                    <input type="text" class="dms-input" name="issuing_authority" data-dms-field="issuing_authority" placeholder="Government body / insurer / vendor">
                                </label>
                            </div>
                            <div class="dms-grid-2">
                                <label class="dms-label">Document / License / Policy No.
                                    <input type="text" class="dms-input" name="company_document_no" data-dms-field="company_document_no" placeholder="e.g. GSTIN / policy / license no">
                                </label>
                                <label class="dms-label">Criticality
                                    <select class="dms-select" name="criticality" data-dms-field="criticality">
                                        <option value="medium">Medium</option>
                                        <option value="low">Low</option>
                                        <option value="high">High</option>
                                        <option value="critical">Critical</option>
                                    </select>
                                </label>
                            </div>
                            <div class="dms-grid-2">
                                <label class="dms-label">Valid from
                                    <input type="date" class="dms-input" name="valid_from" data-dms-field="valid_from">
                                </label>
                                <label class="dms-label">Valid to / Renewal due
                                    <input type="date" class="dms-input" name="valid_to" data-dms-field="valid_to">
                                </label>
                            </div>
                            <div class="dms-grid-2">
                                <label class="dms-label">Renewal owner
                                    <input type="text" class="dms-input" name="renewal_owner_name" data-dms-field="renewal_owner_name" placeholder="Responsible person/team">
                                </label>
                                <label class="dms-label">Renewal status
                                    <select class="dms-select" name="renewal_status" data-dms-field="renewal_status">
                                        <option value="not_due">Not Due</option>
                                        <option value="due_soon">Due Soon</option>
                                        <option value="renewal_in_progress">Renewal In Progress</option>
                                        <option value="renewed">Renewed</option>
                                        <option value="not_applicable">Not Applicable</option>
                                    </select>
                                </label>
                            </div>
                            <label class="dms-label">Company document notes
                                <textarea class="dms-input" name="company_document_notes" data-dms-field="company_document_notes" rows="2" placeholder="Compliance notes, renewal instructions, contact details"></textarea>
                            </label>
                        </div>
                        <label class="dms-label">Renewal reminder days
                            <input type="number" class="dms-input" name="renewal_reminder_days" data-dms-field="renewal_reminder_days" min="0" placeholder="e.g. 30">
                        </label>
                        <label class="dms-label">Tags
                            <input type="text" class="dms-input" name="tags" data-dms-field="tags" placeholder="comma-separated tags">
                        </label>
                        <label class="dms-label">Linked ERP reference
                            <input type="text" class="dms-input" name="linked_record_id" data-dms-field="linked_record_id" placeholder="e.g. PO-2026-0042">
                        </label>
                    </div>
                    <div class="dms-form-actions">
                        <button type="button" class="dms-btn dms-btn-ghost" data-dms-upload-reset>Reset</button>
                        <button type="button" class="dms-btn dms-btn-ghost" data-dms-upload-save-draft>Save draft</button>
                        <button type="button" class="dms-btn dms-btn-primary" data-dms-upload-submit>Upload document</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="dms-tab-panel" data-dms-tab-panel="bulk" role="tabpanel">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <h3 class="dms-section-card-title">Bulk upload</h3>
            <p class="dms-section-card-desc">Upload multiple files with shared metadata defaults</p>
        </div>
        <div class="dms-section-card-body">
            <div class="dms-dropzone" data-dms-dropzone-bulk tabindex="0" role="button">
                <p class="dms-dropzone-title">Drop multiple files or folders</p>
                <p class="dms-dropzone-hint">Up to 50 files per batch</p>
                <input type="file" hidden data-dms-file-input-bulk multiple accept=".pdf,.doc,.docx,.xlsx,.png,.jpg,.jpeg">
            </div>
            <div class="dms-filter-bar">
                <select class="dms-select" data-dms-field="bulk-department">
                    <option value="">Default department</option>
                    <?php foreach ($demo['departments'] as $dept): ?>
                    <option value="<?= $dmsUi->escape($dept); ?>"><?= $dmsUi->escape($dept); ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="dms-select" data-dms-field="bulk-folder">
                    <option value="">Default folder</option>
                    <?php foreach ($demo['folders'] as $folder): ?>
                    <option value="<?= $dmsUi->escape($folder['name']); ?>"><?= $dmsUi->escape($folder['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="dms-btn dms-btn-primary" data-dms-upload-submit-bulk>Start bulk upload</button>
            </div>
            <div data-dms-bulk-queue></div>
            <div class="dms-progress" data-dms-bulk-progress hidden>
                <div class="dms-progress-bar" data-dms-bulk-progress-bar></div>
            </div>
        </div>
    </div>
</div>

<div class="dms-tab-panel" data-dms-tab-panel="ingestion" role="tabpanel">
    <div class="dms-grid-2">
        <div class="dms-section-card">
            <div class="dms-section-card-head">
                <div>
                    <h3 class="dms-section-card-title">Email / Scanner / API intake channels</h3>
                    <p class="dms-section-card-desc">Queue incoming documents from email inbox, scanner folder, mobile capture, or secure ERP API.</p>
                </div>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-ingestion-refresh>Refresh</button>
            </div>
            <div class="dms-section-card-body">
                <div class="dms-kpi-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:12px;">
                    <div class="dms-mini-stat"><span>Enabled channels</span><strong data-dms-ingestion-stat="channels_enabled">0</strong></div>
                    <div class="dms-mini-stat"><span>Pending review</span><strong data-dms-ingestion-stat="pending_review">0</strong></div>
                    <div class="dms-mini-stat"><span>Docs created</span><strong data-dms-ingestion-stat="documents_created">0</strong></div>
                    <div class="dms-mini-stat"><span>Failed</span><strong data-dms-ingestion-stat="failed_items">0</strong></div>
                </div>
                <div data-dms-ingestion-channels>
                    <div class="dms-empty-state" style="padding:18px;">
                        <div class="dms-empty-state-title">Loading intake channels…</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dms-section-card">
            <div class="dms-section-card-head">
                <h3 class="dms-section-card-title">ERP module secure intake tester</h3>
                <span class="dms-chip">Foundation</span>
            </div>
            <div class="dms-section-card-body">
                <div class="dms-form-stack">
                    <label class="dms-label">Token
                        <input type="text" class="dms-input" data-dms-api-ingest="ingestion_token" value="demo_internal_erp_change_me">
                    </label>
                    <div class="dms-grid-2">
                        <label class="dms-label">Module
                            <select class="dms-select" data-dms-api-ingest="module_name">
                                <option>HRMS</option>
                                <option>Finance</option>
                                <option>Procurement</option>
                                <option>Inventory</option>
                                <option>AMSERP</option>
                                <option>Admin</option>
                            </select>
                        </label>
                        <label class="dms-label">Record type
                            <input type="text" class="dms-input" data-dms-api-ingest="record_type" value="Employee">
                        </label>
                    </div>
                    <div class="dms-grid-2">
                        <label class="dms-label">Record no.
                            <input type="text" class="dms-input" data-dms-api-ingest="record_no" value="EMP001">
                        </label>
                        <label class="dms-label">Document type
                            <input type="text" class="dms-input" data-dms-api-ingest="document_type" value="ID Proof">
                        </label>
                    </div>
                    <label class="dms-label">Document title
                        <input type="text" class="dms-input" data-dms-api-ingest="title" value="API Sample Document">
                    </label>
                    <label class="dms-label">File name
                        <input type="text" class="dms-input" data-dms-api-ingest="file_name" value="api-sample-document.pdf">
                    </label>
                    <div class="dms-toggle-row">
                        <span class="dms-toggle-row-label">Queue OCR after intake</span>
                        <label class="dms-toggle"><input type="checkbox" checked data-dms-api-ingest="request_ocr"><span class="dms-toggle-slider"></span></label>
                    </div>
                    <button type="button" class="dms-btn dms-btn-primary" data-dms-api-ingest-submit>Test API intake</button>
                    <p class="dms-text-muted-sm">Use this to test module-to-DMS intake. Modules generate documents; DMS stores, versions, audits, protects and tracks module-to-module access.</p>
                    <pre class="dms-code-block" data-dms-api-ingest-result hidden style="white-space:pre-wrap;max-height:180px;overflow:auto;"></pre>
                </div>
            </div>
        </div>
    </div>

    <div class="dms-section-card" style="margin-top:14px;">
        <div class="dms-section-card-head">
            <h3 class="dms-section-card-title">Recent ingestion items</h3>
            <p class="dms-section-card-desc">Review queued incoming files before they become controlled DMS documents.</p>
        </div>
        <div class="dms-section-card-body is-flush">
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack">
                    <thead><tr><th>Source</th><th>Document</th><th>ERP record</th><th>Status</th><th>Confidence</th><th>Action</th></tr></thead>
                    <tbody data-dms-ingestion-items>
                        <tr><td colspan="6">Loading ingestion queue…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</section>
