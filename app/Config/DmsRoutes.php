<?php
/**
 * Document Management System routes
 * app/Config/DmsRoutes.php
 *
 * MVC grouping requested by client:
 *  - Workspace: Dashboard, Document Library, My Documents, Upload Center, Folders & Categories
 *  - Workflow: Approvals, Workflows, Version Control
 *  - Governance: Shared Documents, Expiry & Retention, Archive, Trash, Audit Logs
 *  - Reports: separate controller/model
 *  - Settings: separate controller/model
 *
 * No App/Services/Dms folder is required. Shared service-like functionality is held in controllers/base-controller.
 * PHP 7.4.33 compatible.
 */

$routes->group('dms', ['namespace' => 'App\Controllers\Dms'], function ($routes) {
    // Shell
    $routes->get('/', 'DmsShellController::index');
    $routes->get('shell/context', 'DmsShellController::context');

    // Demo/hybrid UI helpers (document registry for drawer preview)
    $routes->get('ui/documents', 'DmsUiController::documents');
    $routes->get('ui/document/(:segment)', 'DmsUiController::document/$1');
    $routes->get('ui/download/(:segment)', 'DmsUiController::downloadInfo/$1');
    $routes->get('ui/demo-file/(:segment)', 'DmsUiController::demoFile/$1');

    // Workspace pages
    $routes->get('page/dashboard', 'DmsWorkspaceController::dashboard');
    $routes->get('page/document-library', 'DmsWorkspaceController::documentLibrary');
    $routes->get('page/confidential-vault', 'DmsWorkspaceController::confidentialVault');
    $routes->get('page/my-documents', 'DmsWorkspaceController::myDocuments');
    $routes->get('page/upload-center', 'DmsWorkspaceController::uploadCenter');
    $routes->get('page/folders-categories', 'DmsWorkspaceController::foldersCategories');

    // Workflow pages
    $routes->get('page/approvals', 'DmsWorkflowController::approvals');
    $routes->get('page/workflows', 'DmsWorkflowController::workflows');
    $routes->get('page/versions', 'DmsWorkflowController::versions');

    // Governance pages
    $routes->get('page/shared-documents', 'DmsGovernanceController::sharedDocuments');
    $routes->get('page/expiry-retention', 'DmsGovernanceController::expiryRetention');
    $routes->get('page/archive', 'DmsGovernanceController::archive');
    $routes->get('page/trash', 'DmsGovernanceController::trash');
    $routes->get('page/audit-logs', 'DmsGovernanceController::auditLogs');

    // Separate pages
    $routes->get('page/reports', 'DmsReportsController::index');
    $routes->get('page/settings', 'DmsSettingsController::index');

    // Backward-compatible aliases mapped into the same grouped controllers.
    $routes->get('page/document-vault', 'DmsWorkspaceController::documentLibrary');
    $routes->get('page/upload-documents', 'DmsWorkspaceController::uploadCenter');
    $routes->get('page/approvals-esign', 'DmsWorkflowController::approvals');
    $routes->get('page/sharing-access', 'DmsGovernanceController::sharedDocuments');
    $routes->get('page/settings-logs', 'DmsSettingsController::index');

    // Grouped page-data endpoints.
    $routes->get('dashboard/page-data', 'DmsWorkspaceController::dashboardData');
    $routes->get('document-library/page-data', 'DmsWorkspaceController::documentLibraryData');
    $routes->get('my-documents/page-data', 'DmsWorkspaceController::myDocumentsData');
    $routes->get('upload-center/page-data', 'DmsWorkspaceController::uploadCenterData');
    $routes->get('folders-categories/page-data', 'DmsWorkspaceController::foldersCategoriesData');

    $routes->get('approvals/page-data', 'DmsWorkflowController::approvalsData');
    $routes->get('workflows/page-data', 'DmsWorkflowController::workflowsData');
    $routes->get('versions/page-data', 'DmsWorkflowController::versionsData');

    $routes->get('shared-documents/page-data', 'DmsGovernanceController::sharedDocumentsData');
    $routes->get('expiry-retention/page-data', 'DmsGovernanceController::expiryRetentionData');
    $routes->get('archive/page-data', 'DmsGovernanceController::archiveData');
    $routes->get('trash/page-data', 'DmsGovernanceController::trashData');
    $routes->get('audit-logs/page-data', 'DmsGovernanceController::auditLogsData');

    // Step 7 governance workflow actions: retention, legal hold, archive, disposal.
    $routes->post('governance/retention/apply-rule', 'DmsGovernanceController::applyRetentionRule');
    $routes->post('governance/legal-hold/place', 'DmsGovernanceController::placeLegalHold');
    $routes->post('governance/legal-hold/release', 'DmsGovernanceController::releaseLegalHold');
    $routes->post('governance/archive/document', 'DmsGovernanceController::archiveDocument');
    $routes->post('governance/archive/restore', 'DmsGovernanceController::restoreDocument');
    $routes->post('governance/disposal/request', 'DmsGovernanceController::requestDisposal');
    $routes->post('governance/disposal/approve', 'DmsGovernanceController::approveDisposal');
    $routes->post('governance/disposal/reject', 'DmsGovernanceController::rejectDisposal');
    $routes->post('governance/disposal/complete', 'DmsGovernanceController::completeDisposal');

    $routes->get('reports/page-data', 'DmsReportsController::data');
    $routes->get('reports/catalog', 'DmsReportsController::catalog');
    $routes->get('reports/history', 'DmsReportsController::history');
    $routes->get('reports/exports', 'DmsReportsController::exports');
    $routes->get('reports/schedules', 'DmsReportsController::schedules');
    $routes->get('reports/run/(:segment)', 'DmsReportsController::run/$1');
    $routes->post('reports/run/(:segment)', 'DmsReportsController::run/$1');
    $routes->get('reports/export/(:segment)', 'DmsReportsController::export/$1');
    $routes->post('reports/schedule', 'DmsReportsController::schedule');
    $routes->get('settings/page-data', 'DmsSettingsController::data');
    $routes->get('settings/ocr-runtime', 'DmsSettingsController::ocrRuntime');

    // Main User API-backed DMS user directory and local role assignments.
    $routes->get('users/me', 'DmsUserDirectoryController::me');
    $routes->get('users/search', 'DmsUserDirectoryController::search');
    $routes->post('users/verify', 'DmsUserDirectoryController::verify');
    $routes->post('users/assign-role', 'DmsUserDirectoryController::assignRole');

    // Step 13 role / permission matrix hardening APIs.
    $routes->get('permissions/data', 'DmsPermissionController::data');
    $routes->get('permissions/matrix', 'DmsPermissionController::matrix');
    $routes->get('permissions/my', 'DmsPermissionController::myPermissions');
    $routes->get('permissions/decisions', 'DmsPermissionController::decisionLogs');
    $routes->post('permissions/save', 'DmsPermissionController::save');
    $routes->post('permissions/bulk-save', 'DmsPermissionController::bulkSave');
    $routes->post('permissions/user-save', 'DmsPermissionController::saveUserPermission');
    // Centralized document access rules. These are managed from Settings > Permissions, not from Document Library row actions.
    $routes->get('permissions/document-rules', 'DmsPermissionController::documentRules');
    $routes->get('permissions/document-rules/(:num)', 'DmsPermissionController::documentRules/$1');
    $routes->post('permissions/document-rule/save', 'DmsPermissionController::saveDocumentRule');
    $routes->post('permissions/document-rule/revoke', 'DmsPermissionController::revokeDocumentRule');

    // Grouped stats endpoints.
    $routes->get('workspace/dashboard/stats', 'DmsWorkspaceController::dashboardStats');
    $routes->get('workspace/document-library/stats', 'DmsWorkspaceController::documentLibraryStats');
    $routes->get('workspace/my-documents/stats', 'DmsWorkspaceController::myDocumentsStats');
    $routes->get('workspace/upload-center/stats', 'DmsWorkspaceController::uploadCenterStats');
    $routes->get('workspace/folders-categories/stats', 'DmsWorkspaceController::foldersCategoriesStats');

    $routes->get('workflow/approvals/stats', 'DmsWorkflowController::approvalsStats');
    $routes->get('workflow/workflows/stats', 'DmsWorkflowController::workflowsStats');
    $routes->get('workflow/versions/stats', 'DmsWorkflowController::versionsStats');

    $routes->get('governance/shared-documents/stats', 'DmsGovernanceController::sharedDocumentsStats');
    $routes->get('governance/expiry-retention/stats', 'DmsGovernanceController::expiryRetentionStats');
    $routes->get('governance/archive/stats', 'DmsGovernanceController::archiveStats');
    $routes->get('governance/trash/stats', 'DmsGovernanceController::trashStats');
    $routes->get('governance/audit-logs/stats', 'DmsGovernanceController::auditLogsStats');

    $routes->get('reports/stats', 'DmsReportsController::stats');
    $routes->get('settings/stats', 'DmsSettingsController::stats');

    $routes->get('health', 'UploadDocumentsController::health');
    $routes->get('share/(:segment)', 'PublicShareController::view/$1');
    $routes->post('share/(:segment)/verify', 'PublicShareController::verify/$1');
    $routes->get('share/(:segment)/download', 'PublicShareController::download/$1');




    // Multi-module DMS document registry endpoints. ERP modules generate documents; DMS stores, versions, previews, audits, controls access and tracks module exchange.
    $routes->get('module-documents', 'DmsModuleDocumentController::index');
    $routes->get('module-documents/data', 'DmsModuleDocumentController::data');
    $routes->get('module-documents/catalog', 'DmsModuleDocumentController::catalog');
    $routes->get('module-documents/exchange-log', 'DmsModuleDocumentController::exchangeLog');
    $routes->get('module-documents/document/(:num)', 'DmsModuleDocumentController::document/$1');
    $routes->get('module-documents/versions/(:num)', 'DmsModuleDocumentController::versions/$1');
    $routes->get('module-documents/preview/(:num)', 'DmsModuleDocumentController::preview/$1');
    $routes->get('module-documents/download/(:num)', 'DmsModuleDocumentController::download/$1');
    $routes->post('module-documents/save', 'DmsModuleDocumentController::save');
    $routes->post('module-documents/register', 'DmsModuleDocumentController::register');
    $routes->post('module-documents/update-metadata', 'DmsModuleDocumentController::updateMetadata');
    $routes->post('module-documents/new-version', 'DmsModuleDocumentController::newVersion');
    $routes->post('module-documents/trash', 'DmsModuleDocumentController::moveToTrash');
    $routes->post('module-documents/restore', 'DmsModuleDocumentController::restore');
    $routes->post('module-documents/permanent-delete', 'DmsModuleDocumentController::permanentDelete');

    // Backward-compatible HRMS document endpoints. HRMS remains one source module, not the full DMS scope.
    $routes->get('hrms-documents', 'DmsHrmsDocumentController::index');
    $routes->get('hrms-documents/data', 'DmsHrmsDocumentController::data');
    $routes->get('hrms-documents/document/(:num)', 'DmsHrmsDocumentController::document/$1');
    $routes->get('hrms-documents/versions/(:num)', 'DmsHrmsDocumentController::versions/$1');
    $routes->get('hrms-documents/preview/(:num)', 'DmsHrmsDocumentController::preview/$1');
    $routes->get('hrms-documents/download/(:num)', 'DmsHrmsDocumentController::download/$1');
    $routes->post('hrms-documents/save', 'DmsHrmsDocumentController::save');
    $routes->post('hrms-documents/register', 'DmsHrmsDocumentController::register');


    // Step 19 Real PDF Generation / Export Pipeline.
    $routes->get('pdf-generation/data', 'DmsPdfController::data');
    $routes->post('pdf-generation/document', 'DmsPdfController::generateDocument');
    $routes->post('pdf-generation/certificate', 'DmsPdfController::generateCertificate');
    $routes->post('pdf-generation/disposal-certificate', 'DmsPdfController::generateDisposalCertificate');
    $routes->post('pdf-generation/process-queue', 'DmsPdfController::processQueue');
    $routes->get('pdf-generation/job/(:segment)', 'DmsPdfController::job/$1');
    $routes->get('pdf-generation/download/(:segment)', 'DmsPdfController::download/$1');
    $routes->get('pdf-generation/print/(:segment)', 'DmsPdfController::printView/$1');

    // Internal ERP E-Sign workflow: signature profile, signature requests, pending signatures and sign action.
    $routes->get('esign/signatures/data', 'DmsSignatureController::data');
    $routes->post('esign/signatures/profile', 'DmsSignatureController::saveProfile');
    $routes->get('esign/signatures/health', 'DmsSignatureController::signatureHealth');
    $routes->post('esign/signatures/request', 'DmsSignatureController::requestSignature');
    $routes->get('esign/signatures/pending', 'DmsSignatureController::pending');
    $routes->post('esign/signatures/sign', 'DmsSignatureController::sign');

    // Smart metadata-based signature routing from uploads to Approvals.
    $routes->post('signature-routing/evaluate', 'DmsSignatureRoutingController::evaluate');
    $routes->post('signature-routing/confirm', 'DmsSignatureRoutingController::confirm');
    $routes->post('signature-routing/manual-request', 'DmsSignatureRoutingController::manualRequest');

    // Step 16 Digital Signature / E-Sign Evidence + Certificate Center.
    $routes->get('esign-evidence/data', 'DmsEsignEvidenceController::data');
    $routes->post('esign-evidence/generate-certificate', 'DmsEsignEvidenceController::generateCertificate');
    $routes->post('esign-evidence/rebuild-evidence', 'DmsEsignEvidenceController::rebuildEvidence');
    $routes->get('esign-evidence/verify-certificate', 'DmsEsignEvidenceController::verifyCertificate');
    $routes->post('esign-evidence/verify-certificate', 'DmsEsignEvidenceController::verifyCertificate');
    $routes->post('esign-evidence/revoke-certificate', 'DmsEsignEvidenceController::revokeCertificate');
    $routes->get('esign-certificate/(:segment)', 'DmsEsignEvidenceController::certificate/$1');

    // Step 15 SMTP / Email Delivery + External Share Hardening.
    $routes->get('email-delivery/data', 'DmsEmailDeliveryController::data');
    $routes->post('email-delivery/save-smtp-profile', 'DmsEmailDeliveryController::saveSmtpProfile');
    $routes->post('email-delivery/test-smtp', 'DmsEmailDeliveryController::testSmtp');
    $routes->post('email-delivery/process-queue', 'DmsEmailDeliveryController::processQueue');
    $routes->post('email-delivery/retry-failed', 'DmsEmailDeliveryController::retryFailed');
    $routes->post('email-delivery/share/approve', 'DmsEmailDeliveryController::approveExternalShare');
    $routes->post('email-delivery/share/reject', 'DmsEmailDeliveryController::rejectExternalShare');
    $routes->post('email-delivery/share/send-email', 'DmsEmailDeliveryController::sendExternalShareEmail');

    // Step 14 Notification & Escalation Center.
    $routes->get('notifications', 'NotificationsController::index');
    $routes->get('notifications/data', 'NotificationsController::data');
    $routes->get('notifications/rules', 'NotificationsController::rules');
    $routes->get('notifications/escalations', 'NotificationsController::escalationRules');
    $routes->get('notifications/events', 'NotificationsController::events');
    $routes->get('notifications/digest-preview', 'NotificationsController::digestPreview');
    $routes->post('notifications/save-rule', 'NotificationsController::saveRule');
    $routes->post('notifications/save-escalation', 'NotificationsController::saveEscalationRule');
    $routes->post('notifications/send-test', 'NotificationsController::sendTest');
    $routes->post('notifications/process-escalations', 'NotificationsController::processEscalations');
    $routes->post('notifications/read', 'NotificationsController::markRead');
    $routes->post('notifications/read-all', 'NotificationsController::markAllRead');
    $routes->post('notifications/dismiss', 'NotificationsController::dismiss');

    // OCR / metadata intelligence APIs (Step 8).
    $routes->get('ocr/data', 'DmsOcrController::data');
    $routes->get('ocr/document/(:num)', 'DmsOcrController::document/$1');
    $routes->get('ocr/review-queue', 'DmsOcrController::reviewQueue');
    $routes->post('ocr/queue', 'DmsOcrController::queue');
    $routes->post('ocr/process', 'DmsOcrController::process');
    $routes->post('ocr/run', 'DmsOcrController::run');
    $routes->post('ocr/apply-candidates', 'DmsOcrController::applyCandidates');
    $routes->post('ocr/reject-candidates', 'DmsOcrController::rejectCandidates');

    // ERP module record APIs (server-side proxy for DMS UI)
    $routes->get('erp/record-summary', 'DmsErpController::recordSummary');
    $routes->get('erp/records/search', 'DmsErpController::searchRecords');
    $routes->get('erp/records/contexts', 'DmsErpController::recordContexts');
    $routes->get('erp/template-fields', 'DmsErpController::templateFields');

    // Step 9 ERP attachment bridge APIs for HRMS, Finance, Procurement, Inventory, AMSERP, Admin/Company and confidential records.
    $routes->get('erp/attachments/panel-data', 'DmsErpAttachmentController::panelData');
    $routes->get('erp/attachments/module-catalog', 'DmsErpAttachmentController::moduleCatalog');
    $routes->get('erp/attachments/embed-snippet', 'DmsErpAttachmentController::embedSnippet');
    $routes->post('erp/attachments/link', 'DmsErpAttachmentController::link');
    $routes->post('erp/attachments/unlink', 'DmsErpAttachmentController::unlink');
    $routes->post('erp/attachments/register-external', 'DmsErpAttachmentController::registerExternal');

    // Step 10 email / scanner / API ingestion foundation APIs.
    $routes->get('ingestion/data', 'DmsIngestionController::data');
    $routes->get('ingestion/channels', 'DmsIngestionController::channels');
    $routes->post('ingestion/run', 'DmsIngestionController::run');
    $routes->post('ingestion/test-channel', 'DmsIngestionController::testChannel');
    $routes->post('ingestion/retry-item', 'DmsIngestionController::retryItem');
    $routes->post('ingestion/api/document', 'DmsIngestionController::apiDocument');
    $routes->post('ingestion/api/external-document', 'DmsIngestionController::externalDocument');

    // Step 11 full indexed search APIs.
    $routes->get('search/data', 'DmsSearchController::data');
    $routes->get('search/suggestions', 'DmsSearchController::suggestions');
    $routes->get('search/saved-queries', 'DmsSearchController::savedQueries');
    $routes->post('search/rebuild-index', 'DmsSearchController::rebuildIndex');
    $routes->post('search/save-query', 'DmsSearchController::saveQuery');

    // Dashboard API kept for current JavaScript compatibility.
    $routes->get('dashboard/data', 'DashboardController::data');
    $routes->get('dashboard/stats', 'DashboardController::stats');
    $routes->get('dashboard/missing-radar', 'DashboardController::missingRadar');
    $routes->get('dashboard/recent-documents', 'DashboardController::recentDocuments');
    $routes->get('dashboard/pending-actions', 'DashboardController::pendingActions');
    $routes->get('dashboard/completeness-scores', 'DashboardController::completenessScores');
    $routes->get('dashboard/recent-activity', 'DashboardController::recentActivity');
    $routes->get('dashboard/notifications', 'DashboardController::notifications');

    // Document Vault API kept for current JavaScript compatibility.
    $routes->get('document-vault/data', 'DocumentVaultController::data');
    $routes->get('document-vault/document/(:num)', 'DocumentVaultController::document/$1');
    $routes->get('document-vault/passport/(:num)', 'DocumentVaultController::passport/$1');
    $routes->get('document-vault/metadata/(:num)', 'DocumentVaultController::metadata/$1');
    $routes->get('document-vault/versions/(:num)', 'DocumentVaultController::versions/$1');
    $routes->get('document-vault/activity/(:num)', 'DocumentVaultController::activity/$1');
    $routes->get('document-vault/missing-related/(:num)', 'DocumentVaultController::missingRelated/$1');
    $routes->get('document-vault/download/(:num)', 'DocumentVaultController::download/$1');
    $routes->get('document-vault/preview/(:num)', 'DocumentVaultController::preview/$1');
    $routes->get('document-vault/preview-health/(:num)', 'DocumentVaultController::previewHealth/$1');
    $routes->post('document-vault/preview-refresh/(:num)', 'DocumentVaultController::refreshPreview/$1');
    $routes->get('document-vault/view/(:num)', 'DocumentVaultController::view/$1');
    $routes->get('document-vault/file/(:num)', 'DocumentVaultController::file/$1');
    $routes->post('document-vault/apply-next-action', 'DocumentVaultController::applyNextAction');
    $routes->post('document-vault/action', 'DocumentVaultController::action');
    $routes->post('document-vault/archive', 'DocumentVaultController::archive');
    $routes->post('document-vault/share', 'DocumentVaultController::share');
    $routes->post('document-vault/send-for-approval', 'DocumentVaultController::sendForApproval');
    $routes->post('document-vault/send-for-esign', 'DocumentVaultController::sendForEsign');
    $routes->post('document-vault/upload-new-version', 'DocumentVaultController::uploadNewVersion');
    $routes->post('document-vault/check-out', 'DocumentVaultController::checkOut');
    $routes->post('document-vault/check-in', 'DocumentVaultController::checkIn');
    $routes->post('document-vault/cancel-checkout', 'DocumentVaultController::cancelCheckout');
    $routes->post('document-vault/restore-version', 'DocumentVaultController::restoreVersion');
    $routes->post('document-vault/compare-versions', 'DocumentVaultController::compareVersions');
    $routes->post('document-vault/update-metadata', 'DocumentVaultController::updateMetadata');
    $routes->get('document-vault/erp-link', 'DocumentVaultController::erpLink');

    // Upload Documents API kept for current JavaScript compatibility.
    $routes->get('upload-documents/data', 'UploadDocumentsController::data');
    $routes->get('upload-documents/metadata-fields', 'UploadDocumentsController::metadataFields');
    $routes->get('upload-documents/suggest-metadata', 'UploadDocumentsController::suggestMetadata');
    $routes->post('upload-documents/apply-suggestions', 'UploadDocumentsController::applySuggestions');
    $routes->post('upload-documents/save-metadata', 'UploadDocumentsController::saveMetadata');
    $routes->get('upload-documents/linked-record-preview', 'UploadDocumentsController::linkedRecordPreview');
    $routes->post('upload-documents/save', 'UploadDocumentsController::save');
    $routes->post('upload-documents/upload', 'UploadDocumentsController::upload');
    $routes->post('upload-documents/bulk-upload', 'UploadDocumentsController::bulkUpload');
    $routes->post('upload-documents/remove-queue-item', 'UploadDocumentsController::removeUploadQueueItem');

    // Approvals & E-Sign API kept for current JavaScript compatibility.
    $routes->get('approvals-esign/data', 'ApprovalsEsignController::data');
    $routes->get('approvals-esign/queue', 'ApprovalsEsignController::queue');
    $routes->get('approvals-esign/details/(:num)', 'ApprovalsEsignController::details/$1');
    $routes->post('approvals-esign/action', 'ApprovalsEsignController::action');
    $routes->post('approvals-esign/approve', 'ApprovalsEsignController::approve');
    $routes->post('approvals-esign/reject', 'ApprovalsEsignController::reject');
    $routes->post('approvals-esign/request-changes', 'ApprovalsEsignController::requestChanges');
    $routes->post('approvals-esign/sign', 'ApprovalsEsignController::sign');
    $routes->post('approvals-esign/send-reminder', 'ApprovalsEsignController::sendReminder');
    $routes->post('approvals-esign/lock', 'ApprovalsEsignController::lock');

    // Sharing & Access API kept for current JavaScript compatibility.
    $routes->get('sharing-access/data', 'SharingAccessController::data');
    $routes->get('sharing-access/internal-shares', 'SharingAccessController::internalShares');
    $routes->get('sharing-access/external-shares', 'SharingAccessController::externalShares');
    $routes->get('sharing-access/access-requests', 'SharingAccessController::accessRequests');
    $routes->post('sharing-access/share', 'SharingAccessController::share');
    $routes->post('sharing-access/revoke-share', 'SharingAccessController::revokeShare');
    $routes->post('sharing-access/permission', 'SharingAccessController::permission');
    $routes->post('sharing-access/create-share-link', 'SharingAccessController::createShareLink');
    $routes->post('sharing-access/create-link', 'SharingAccessController::createShareLink');
    $routes->post('sharing-access/copy-share-link', 'SharingAccessController::copyShareLink');
    $routes->post('sharing-access/revoke', 'SharingAccessController::revokeShare');
    $routes->post('sharing-access/access-request', 'SharingAccessController::createAccessRequest');
    $routes->post('sharing-access/request-access', 'SharingAccessController::createAccessRequest');
    $routes->get('sharing-access/document-access/(:num)', 'SharingAccessController::documentAccess/$1');
    $routes->get('sharing-access/document-access', 'SharingAccessController::documentAccess');
    $routes->post('sharing-access/approve-access-request', 'SharingAccessController::approveAccessRequest');
    $routes->post('sharing-access/access-request/approve', 'SharingAccessController::approveAccessRequest');
    $routes->post('sharing-access/reject-access-request', 'SharingAccessController::rejectAccessRequest');
    $routes->post('sharing-access/access-request/reject', 'SharingAccessController::rejectAccessRequest');


    // Step 21 Production Hardening / Final QA / Integration Readiness.
    $routes->get('production-hardening/data', 'DmsProductionHardeningController::data');
    $routes->post('production-hardening/smoke-tests', 'DmsProductionHardeningController::runSmokeTests');
    $routes->post('production-hardening/integration-checks', 'DmsProductionHardeningController::runIntegrationChecks');
    $routes->post('production-hardening/schema-check', 'DmsProductionHardeningController::runSchemaCheck');
    $routes->post('production-hardening/deployment-checklist', 'DmsProductionHardeningController::runDeploymentChecklist');
    $routes->post('production-hardening/release-snapshot', 'DmsProductionHardeningController::createReleaseSnapshot');
    $routes->get('production-hardening/export-checklist', 'DmsProductionHardeningController::exportChecklist');


    // Step 20 Storage Cleanup / File Integrity / Backup Rules / Virus Scan Placeholder.
    $routes->get('storage-center/data', 'DmsStorageController::data');
    $routes->post('storage-center/integrity-check', 'DmsStorageController::integrityCheck');
    $routes->post('storage-center/orphan-scan', 'DmsStorageController::orphanScan');
    $routes->post('storage-center/virus-scan', 'DmsStorageController::virusScan');
    $routes->post('storage-center/backup-run', 'DmsStorageController::backupRun');
    $routes->post('storage-center/quarantine', 'DmsStorageController::quarantine');

    $routes->get('vault/status', 'DmsVaultController::status');
    $routes->post('vault/set-pin', 'DmsVaultController::setPin');
    $routes->post('vault/verify', 'DmsVaultController::verify');
    $routes->post('vault/lock', 'DmsVaultController::lock');
    $routes->get('vault/confidential-documents', 'DmsVaultController::confidentialDocuments');
    $routes->get('vault/add-candidates', 'DmsVaultController::addCandidates');
    $routes->post('vault/add-documents', 'DmsVaultController::addDocuments');
    $routes->post('vault/remove-documents', 'DmsVaultController::removeDocuments');

    // Pre-integration shared processing foundation
    $routes->get('page/processing-monitor', 'DmsProcessingMonitorController::page');
    $routes->get('processing-monitor/data', 'DmsProcessingMonitorController::data');
    $routes->post('processing-monitor/retry', 'DmsProcessingMonitorController::retry');
    $routes->post('processing-monitor/cancel', 'DmsProcessingMonitorController::cancel');
    $routes->post('processing-monitor/release-quarantine', 'DmsProcessingMonitorController::releaseQuarantine');
    $routes->post('processing-monitor/duplicate-decision', 'DmsProcessingMonitorController::duplicateDecision');
    $routes->post('processing-monitor/metadata-review', 'DmsProcessingMonitorController::reviewMetadata');
    $routes->post('processing-monitor/ocr-correct', 'DmsProcessingMonitorController::correctOcr');
    $routes->post('processing-monitor/ocr-reprocess', 'DmsProcessingMonitorController::reprocessOcr');
    $routes->get('processing-monitor/search', 'DmsProcessingMonitorController::search');
    $routes->post('processing-monitor/rebuild-index', 'DmsProcessingMonitorController::rebuildIndex');

    // Settings & Logs API kept for current JavaScript compatibility.
    $routes->get('settings-logs/data', 'SettingsLogsController::data');
    $routes->post('settings-logs/save', 'SettingsLogsController::save');
    $routes->get('settings-logs/ui-appearance', 'SettingsLogsController::uiAppearance');
    $routes->post('settings-logs/save-ui-appearance', 'SettingsLogsController::saveUiAppearance');
    $routes->get('settings-logs/audit-logs', 'SettingsLogsController::auditLogs');
    $routes->get('settings-logs/metadata-fields', 'SettingsLogsController::metadataFields');
    $routes->post('settings-logs/save-metadata-field', 'SettingsLogsController::saveMetadataField');
    $routes->post('settings-logs/delete-metadata-field', 'SettingsLogsController::deleteMetadataField');
    $routes->get('settings-logs/ai-rules', 'SettingsLogsController::aiRules');
    $routes->post('settings-logs/save-ai-rule', 'SettingsLogsController::saveAiRule');
    $routes->post('settings-logs/delete-ai-rule', 'SettingsLogsController::deleteAiRule');
    $routes->get('settings-logs/ai-settings', 'SettingsLogsController::aiSettings');
    $routes->post('settings-logs/save-ai-settings', 'SettingsLogsController::saveAiSettings');
    $routes->post('settings-logs/save-file-rule', 'SettingsLogsController::saveFileRule');
    $routes->post('settings-logs/save-approval-rule', 'SettingsLogsController::saveApprovalRule');
    $routes->post('settings-logs/save-esign-settings', 'SettingsLogsController::saveEsignSettings');
    $routes->post('settings-logs/save-archive-settings', 'SettingsLogsController::saveArchiveSettings');
    $routes->post('settings-logs/save-document-type', 'SettingsLogsController::saveDocumentType');
    $routes->post('settings-logs/delete-document-type', 'SettingsLogsController::deleteDocumentType');
    $routes->post('settings-logs/save-document-category', 'SettingsLogsController::saveDocumentCategory');
    $routes->post('settings-logs/delete-document-category', 'SettingsLogsController::deleteDocumentCategory');
    $routes->post('settings-logs/upsert-approval-rule', 'SettingsLogsController::upsertApprovalRule');
    $routes->get('settings-logs/permission-rules', 'SettingsLogsController::permissionRules');
    $routes->post('settings-logs/save-permission-rule', 'SettingsLogsController::savePermissionRule');
    $routes->get('settings-logs/required-document-rules', 'SettingsLogsController::requiredDocumentRules');
    $routes->post('settings-logs/save-required-document-rule', 'SettingsLogsController::saveRequiredDocumentRule');
    $routes->get('settings-logs/email-queue', 'SettingsLogsController::emailQueue');
    $routes->post('settings-logs/email-queue/action', 'SettingsLogsController::emailQueueAction');
    $routes->get('settings-logs/storage-summary', 'SettingsLogsController::storageSummary');
});
