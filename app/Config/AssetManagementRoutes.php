<?php

/** Load from app/Config/Routes.php with: require APPPATH . 'Config/AssetManagementRoutes.php'; */

$routes->get('asset-management/ping', static function () {
    return 'asset-management-ready-ok';
});
$routes->get('asset-management', 'AssetManagement\\AssetManagementController::admin');
$routes->get('asset-management/admin', 'AssetManagement\\AssetManagementController::admin');
$routes->get('asset-management/admin/page/(:segment)', 'AssetManagement\\AssetManagementController::page/$1');

// Vendor quotation portal (no login) — link from RFQ email.
$routes->get('asset-management/quotation/public/(:segment)', 'AssetManagement\\AmsPublicQuotationController::form/$1');
$routes->post('asset-management/quotation/public/(:segment)', 'AssetManagement\\AmsPublicQuotationController::submit/$1');

// Vendor PO portal (accept / reject / print) — link from PO email.
$routes->get('asset-management/po/public/(:segment)', 'AssetManagement\\AmsPublicPoController::portal/$1');
$routes->post('asset-management/po/public/(:segment)', 'AssetManagement\\AmsPublicPoController::submit/$1');
$routes->get('asset-management/po/print/(:segment)', 'AssetManagement\\AmsPublicPoController::print/$1');

// Vendor PRN portal (accept / reject / acknowledgement / print) — link from PRN email.
$routes->get('asset-management/prn/public/(:segment)', 'AssetManagement\\AmsPublicPrnController::portal/$1');
$routes->post('asset-management/prn/public/(:segment)', 'AssetManagement\\AmsPublicPrnController::submit/$1');
$routes->get('asset-management/prn/print/(:segment)', 'AssetManagement\\AmsPublicPrnController::print/$1');

$routes->group('api/v1/asset-management', array('namespace' => 'App\\Controllers\\AssetManagement'), static function ($routes) {
    $routes->get('ping', 'AssetManagementController::apiPing');

    // Staff / self-service — canonical ERP request create/read/cancel.
    $routes->get('staff/request-assets/meta', 'RequestAssetsController::meta');
    $routes->get('staff/request-assets/lead-inbox', 'RequestAssetsController::leadInbox');
    $routes->get('staff/team-requests', 'RequestAssetsController::teamRequests');
    $routes->get('staff/team-requests/(:num)', 'RequestAssetsController::teamRequestShow/$1');
    $routes->get('staff/request-assets', 'RequestAssetsController::index');
    $routes->post('staff/request-assets/draft', 'RequestAssetsController::draft');
    $routes->post('staff/request-assets', 'RequestAssetsController::create');
    $routes->get('staff/request-assets/(:num)', 'RequestAssetsController::show/$1');
    $routes->post('staff/request-assets/(:num)/cancel', 'RequestAssetsController::cancel/$1');
    $routes->post('staff/request-assets/(:num)/lead-review', 'RequestAssetsController::leadReview/$1');

    // Asset Tracking registry (AMS-registered assets only).
    $routes->get('assets', 'AssetsController::index');
    $routes->post('assets/(:segment)/update', 'AssetsController::update/$1');
    $routes->get('assets/(:segment)', 'AssetsController::show/$1');

    // Asset Registration gate (Admin / Manager).
    $routes->get('registration/procurements', 'AssetRegistrationController::procurementSources');
    $routes->get('registration/procurements/(:num)', 'AssetRegistrationController::procurementSource/$1');
    $routes->get('registration/lookup', 'AssetRegistrationController::lookupPhysical');
    $routes->post('registration/lookup', 'AssetRegistrationController::lookupPhysical');
    $routes->post('registration/physical', 'AssetRegistrationController::registerPhysical');
    $routes->post('registration/physical-manual', 'AssetRegistrationController::registerPhysicalManual');
    $routes->post('registration/digital', 'AssetRegistrationController::registerDigital');
    $routes->get('registration/recent', 'AssetRegistrationController::recent');
    $routes->get('registration/(:segment)', 'AssetRegistrationController::show/$1');

    // Admin / manager approval gate and fulfillment actions.
    $routes->get('admin/asset-requests', 'AssetRequestsController::index');
    $routes->get('admin/asset-requests/(:num)', 'AssetRequestsController::show/$1');
    $routes->post('admin/asset-requests/(:num)/review', 'AssetRequestsController::review/$1');
    $routes->post('admin/asset-requests/(:num)/check-availability', 'AssetRequestsController::checkAvailability/$1');
    $routes->post('admin/asset-requests/(:num)/start-procurement', 'AssetRequestsController::startProcurement/$1');
    $routes->post('admin/asset-requests/(:num)/purchase-plan', 'AssetRequestsController::savePurchasePlan/$1');
    $routes->post('admin/asset-requests/(:num)/request-finance', 'AssetRequestsController::requestFinance/$1');
    $routes->post('admin/asset-requests/(:num)/sync-finance', 'AssetRequestsController::syncFinance/$1');
    $routes->post('admin/asset-requests/(:num)/confirm-finance', 'AssetRequestsController::confirmFinance/$1');
    $routes->post('admin/asset-requests/(:num)/record-purchase', 'AssetRequestsController::recordPurchase/$1');
    $routes->post('admin/asset-requests/(:num)/attach-payment-slip', 'AssetRequestsController::attachPaymentSlip/$1');
    $routes->post('admin/asset-requests/(:num)/send-payment-finance', 'AssetRequestsController::sendPaymentToFinance/$1');
    $routes->post('admin/asset-requests/(:num)/identify', 'AssetRequestsController::identify/$1');
    $routes->post('admin/asset-requests/(:num)/assign', 'AssetRequestsController::assign/$1');
    $routes->post('admin/asset-requests/(:num)/receive', 'AssetRequestsController::receive/$1');

    // AMS-owned procurement workspace — physical + digital in one page.
    $routes->get('admin/procurement/meta', 'AmsProcurementController::meta');
    $routes->get('admin/procurement', 'AmsProcurementController::index');
    $routes->post('admin/procurement', 'AmsProcurementController::create');
    $routes->get('admin/procurement/documents/(:num)', 'AmsProcurementController::downloadDocument/$1');
    $routes->get('admin/procurement/po/document/(:num)', 'AmsProcurementController::printPo/$1');
    $routes->get('admin/procurement/prn/document/(:num)', 'AmsProcurementController::printPrn/$1');
    $routes->get('admin/procurement/(:num)', 'AmsProcurementController::show/$1');
    $routes->post('admin/procurement/(:num)', 'AmsProcurementController::update/$1');
    $routes->post('admin/procurement/(:num)/vendors', 'AmsProcurementController::attachVendors/$1');
    $routes->post('admin/procurement/(:num)/vendors/create', 'AmsProcurementController::createCaseVendor/$1');
    $routes->post('admin/procurement/(:num)/vendors/remove', 'AmsProcurementController::removeVendor/$1');
    $routes->post('admin/procurement/(:num)/rfq/send', 'AmsProcurementController::sendRfq/$1');
    $routes->post('admin/procurement/(:num)/quotations', 'AmsProcurementController::addQuotation/$1');
    $routes->post('admin/procurement/(:num)/quotations/select', 'AmsProcurementController::selectQuotation/$1');
    $routes->post('admin/procurement/(:num)/finance', 'AmsProcurementController::requestFinance/$1');
    $routes->post('admin/procurement/(:num)/finance/(:num)/sync', 'AmsProcurementController::syncFinance/$1/$2');
    $routes->post('admin/procurement/(:num)/finance/(:num)/approve-fallback', 'AmsProcurementController::approveFinanceFallback/$1/$2');
    $routes->post('admin/procurement/(:num)/po/create', 'AmsProcurementController::createPo/$1');
    $routes->post('admin/procurement/(:num)/po', 'AmsProcurementController::savePo/$1');
    $routes->post('admin/procurement/(:num)/po/send', 'AmsProcurementController::sendPo/$1');
    $routes->post('admin/procurement/(:num)/payments', 'AmsProcurementController::recordPayment/$1');
    $routes->post('admin/procurement/(:num)/grn', 'AmsProcurementController::recordGrn/$1');
    $routes->post('admin/procurement/(:num)/digital/activate', 'AmsProcurementController::activateDigital/$1');
    $routes->post('admin/procurement/(:num)/documents', 'AmsProcurementController::uploadDocument/$1');
    $routes->post('admin/procurement/(:num)/warranty', 'AmsProcurementController::saveWarranty/$1');
    $routes->post('admin/procurement/(:num)/returns', 'AmsProcurementController::createReturn/$1');
    $routes->post('admin/procurement/(:num)/returns/(:num)', 'AmsProcurementController::updateReturn/$1/$2');
    $routes->post('admin/procurement/(:num)/returns/(:num)/send', 'AmsProcurementController::sendReturn/$1/$2');
    $routes->post('admin/procurement/(:num)/returns/(:num)/returned-goods', 'AmsProcurementController::recordReturnedGoods/$1/$2');
    $routes->post('admin/procurement/(:num)/returns/(:num)/settle-refund', 'AmsProcurementController::settleRefund/$1/$2');
    $routes->post('admin/procurement/(:num)/returns/(:num)/refund-finance/(:num)/complete-fallback', 'AmsProcurementController::completeRefundFallback/$1/$2/$3');
    $routes->post('admin/procurement/(:num)/returns/(:num)/complete-refund', 'AmsProcurementController::completeRefundReturn/$1/$2');
    $routes->post('admin/procurement/(:num)/returns/(:num)/close', 'AmsProcurementController::closeReturn/$1/$2');
    $routes->post('admin/procurement/(:num)/returns/(:num)/replacement-grn', 'AmsProcurementController::recordReplacementGrn/$1/$2');
    $routes->post('admin/procurement/(:num)/close', 'AmsProcurementController::close/$1');
    $routes->post('admin/procurement/(:num)/complete', 'AmsProcurementController::complete/$1');

    // Assignment and transfer workflows.
    $routes->get('assignments/context', 'AssetAssignmentsController::context');
    $routes->post('assignments', 'AssetAssignmentsController::create');
    $routes->get('transfers', 'AssetTransfersController::index');
    $routes->post('transfers', 'AssetTransfersController::create');
    $routes->get('transfers/open-requests', 'AssetTransfersController::openRequests');
    $routes->get('transfers/context', 'AssetTransfersController::context');
    $routes->get('transfers/my-assets', 'AssetTransfersController::myAssets');
    $routes->get('transfers/self-service', 'AssetTransfersController::selfService');
    $routes->post('transfers/request', 'AssetTransfersController::requestTransfer');
    $routes->post('transfers/(:num)/lead-decision', 'AssetTransfersController::leadDecision/$1');
    $routes->post('transfers/(:num)/admin-decision', 'AssetTransfersController::adminDecision/$1');

    // Asset return workflow (staff / Team Lead request, Admin unassigns on approval).
    $routes->get('returns', 'AssetReturnsController::index');
    $routes->get('returns/self-service', 'AssetReturnsController::selfService');
    $routes->get('returns/my-assets', 'AssetReturnsController::myAssets');
    $routes->get('returns/assigned-assets', 'AssetReturnsController::assignedAssets');
    $routes->post('returns/request', 'AssetReturnsController::requestReturn');
    $routes->post('returns/recovery', 'AssetReturnsController::createRecovery');
    $routes->post('returns/(:num)/staff-submit', 'AssetReturnsController::staffSubmit/$1');
    $routes->post('returns/(:num)/admin-decision', 'AssetReturnsController::adminDecision/$1');

    // Per-page dashboard endpoints (page-scoped controllers/models).
    $routes->get('dashboard/admin/stats', 'AdminDashboardController::stats');
    $routes->get('dashboard/staff/stats', 'StaffDashboardController::stats');

    // Operational lifecycle tickets (transfer, return, maintenance, exit clearance, etc.).
    $routes->get('ops', 'OpsTicketsController::index');
    $routes->post('ops', 'OpsTicketsController::create');
    $routes->post('ops/(:num)/status', 'OpsTicketsController::update/$1');
    $routes->post('ops/(:num)/attach-receipt', 'OpsTicketsController::attachRepairReceipt/$1');
    $routes->get('ops/dashboard', 'OpsTicketsController::dashboard');
    $routes->get('ops/employees', 'OpsTicketsController::employees');
    $routes->get('ops/exit-clearance/hrms', 'OpsTicketsController::listIncomingHrmsClearances');
    $routes->post('ops/exit-clearance/hrms/sync', 'OpsTicketsController::syncHrmsExitRequests');
    $routes->get('ops/exit-clearance/employee-assets', 'OpsTicketsController::exitClearanceEmployeeAssets');
    $routes->post('ops/exit-clearance/(:num)/assets/(:num)/submit', 'OpsTicketsController::exitClearanceSubmitAsset/$1/$2');
    $routes->post('ops/exit-clearance/(:num)/assets/(:num)/receive', 'OpsTicketsController::exitClearanceReceiveAsset/$1/$2');
    $routes->post('ops/exit-clearance/(:num)/close', 'OpsTicketsController::exitClearanceClose/$1');
    // Legacy bulk endpoints stay registered only to fail safely for cached clients.
    $routes->post('ops/exit-clearance/(:num)/submit-assets', 'OpsTicketsController::exitClearanceSubmitAssets/$1');
    $routes->post('ops/exit-clearance/(:num)/complete', 'OpsTicketsController::exitClearanceComplete/$1');
    $routes->post('ops/exit-clearance/(:num)/cancel', 'OpsTicketsController::exitClearanceCancel/$1');

    // Dedicated Incident / Damage / Loss / Theft / Digital Security workflow.
    $routes->get('incidents/meta', 'AssetIncidentsController::meta');
    $routes->get('incidents', 'AssetIncidentsController::index');
    $routes->post('incidents/draft', 'AssetIncidentsController::draft');
    $routes->post('incidents/report', 'AssetIncidentsController::report');
    $routes->get('incidents/(:num)', 'AssetIncidentsController::show/$1');
    $routes->post('incidents/(:num)/draft', 'AssetIncidentsController::draft/$1');
    $routes->post('incidents/(:num)/report', 'AssetIncidentsController::report/$1');
    $routes->post('incidents/(:num)/action', 'AssetIncidentsController::action/$1');
    $routes->post('incidents/(:num)/documents', 'AssetIncidentsController::uploadDocument/$1');
    $routes->get('incidents/(:num)/documents/(:num)/download', 'AssetIncidentsController::downloadDocument/$1/$2');

    // Dedicated physical + digital Asset Disposal workflow.
    $routes->get('disposals/meta', 'AssetDisposalsController::meta');
    $routes->get('disposals', 'AssetDisposalsController::index');
    $routes->post('disposals/draft', 'AssetDisposalsController::draft');
    $routes->post('disposals', 'AssetDisposalsController::create');
    $routes->get('disposals/(:num)', 'AssetDisposalsController::show/$1');
    $routes->post('disposals/(:num)/draft', 'AssetDisposalsController::draft/$1');
    $routes->post('disposals/(:num)/submit', 'AssetDisposalsController::submit/$1');
    $routes->post('disposals/(:num)/review', 'AssetDisposalsController::startReview/$1');
    $routes->post('disposals/(:num)/approve', 'AssetDisposalsController::approve/$1');
    $routes->post('disposals/(:num)/reject', 'AssetDisposalsController::reject/$1');
    $routes->post('disposals/(:num)/cancel', 'AssetDisposalsController::cancel/$1');
    $routes->post('disposals/(:num)/execute', 'AssetDisposalsController::execute/$1');
    $routes->post('disposals/(:num)/finance/send', 'AssetDisposalsController::sendFinance/$1');
    $routes->post('disposals/(:num)/finance/sync', 'AssetDisposalsController::syncFinance/$1');
    $routes->post('disposals/(:num)/finance/confirm', 'AssetDisposalsController::confirmFinance/$1');
    $routes->post('disposals/(:num)/complete', 'AssetDisposalsController::complete/$1');
    $routes->post('disposals/(:num)/documents', 'AssetDisposalsController::uploadDocument/$1');
    $routes->get('disposals/(:num)/documents/(:num)/download', 'AssetDisposalsController::downloadDocument/$1/$2');

    // Scheduled Maintenance / Repair / Warranty / Renewals lifecycle APIs.
    $routes->get('lifecycle/overview', 'LifecycleController::overview');
    $routes->get('lifecycle/due-board', 'LifecycleController::dueBoard');
    $routes->get('lifecycle/reportable-assets', 'LifecycleController::reportableAssets');
    $routes->get('lifecycle/coverage', 'LifecycleController::coverage');
    $routes->get('lifecycle/staff-warranty', 'LifecycleController::staffWarranty');
    $routes->get('lifecycle/schedules', 'LifecycleController::schedules');
    $routes->post('lifecycle/schedules', 'LifecycleController::createSchedule');
    $routes->post('lifecycle/schedules/(:num)/complete', 'LifecycleController::completeSchedule/$1');
    $routes->post('lifecycle/schedules/(:num)/start', 'LifecycleController::startSchedule/$1');
    $routes->get('lifecycle/cycles', 'LifecycleController::cycles');
    $routes->post('lifecycle/cycles/generate', 'LifecycleController::generateCycles');
    $routes->post('lifecycle/cycles/(:num)/action', 'LifecycleController::cycleAction/$1');
    $routes->post('lifecycle/cycles/(:num)/attach-receipt', 'LifecycleController::attachCycleReceipt/$1');
    $routes->get('lifecycle/recent-activity', 'LifecycleController::recentActivity');
    $routes->get('lifecycle/renewals', 'LifecycleController::renewals');
    $routes->get('lifecycle/rr-history', 'LifecycleController::rrHistory');
    $routes->post('lifecycle/renewals/discover', 'LifecycleController::discoverRenewals');
    $routes->post('lifecycle/renewals/request', 'LifecycleController::requestRenewal');
    $routes->post('lifecycle/renewals/(:num)/action', 'LifecycleController::renewalAction/$1');
    $routes->post('lifecycle/renewals/(:num)/attach-receipt', 'LifecycleController::attachRenewalReceipt/$1');
    $routes->get('lifecycle/policies', 'LifecycleController::policies');
    $routes->get('lifecycle/asset-service-details/(:segment)', 'LifecycleController::assetServiceDetails/$1');
    $routes->post('lifecycle/assets/(:segment)/coverage', 'LifecycleController::updateCoverage/$1');
    $routes->get('lifecycle/assets/(:segment)/documents', 'LifecycleController::listDocuments/$1');
    $routes->post('lifecycle/assets/(:segment)/documents', 'LifecycleController::uploadDocument/$1');
    $routes->get('lifecycle/documents/(:num)/download', 'LifecycleController::downloadDocument/$1');

    // Enterprise audit workspace (immutable activity log + verification audits).
    $routes->get('audits', 'AssetAuditsController::index');
    $routes->get('audits/logs/(:num)', 'AssetAuditsController::log/$1');
    $routes->get('audits/verification/(:num)', 'AssetAuditsController::showAudit/$1');
    $routes->post('audits/verification', 'AssetAuditsController::createAudit');
    $routes->post('audits/verification/(:num)/action', 'AssetAuditsController::action/$1');
    $routes->post('audits/verification/(:num)/items/(:num)', 'AssetAuditsController::verifyItem/$1/$2');

    // User notification feed and read state.
    $routes->get('notifications', 'NotificationsController::index');
    $routes->post('notifications/read', 'NotificationsController::markRead');
    $routes->post('notifications/read-all', 'NotificationsController::markAllRead');

    // AMS settings (personal notifications + admin SMTP).
    $routes->get('admin/settings/notifications', 'AmsSettingsController::notifications');
    $routes->post('admin/settings/notifications', 'AmsSettingsController::saveNotifications');
    $routes->get('admin/settings/email', 'AmsSettingsController::email');
    $routes->post('admin/settings/email', 'AmsSettingsController::saveEmail');
    $routes->post('admin/settings/email/test', 'AmsSettingsController::testEmail');
    $routes->get('admin/settings/branding', 'AmsSettingsController::branding');
    $routes->post('admin/settings/branding', 'AmsSettingsController::saveBranding');
    $routes->get('admin/settings/integration-health', 'AmsSettingsController::integrationHealth');
    $routes->get('admin/settings/integrations/outbox', 'AmsSettingsController::integrationOutbox');
    $routes->post('admin/settings/integrations/outbox/(:num)/retry', 'AmsSettingsController::retryIntegration/$1');

    // Dedicated tracking views of the same erp_requests rows.
    $routes->get('admin/request-tracking/(:segment)', 'AssetRequestTrackingController::index/$1');
    $routes->get('admin/request-tracking/(:segment)/(:num)', 'AssetRequestTrackingController::show/$1/$2');
    $routes->post('admin/request-tracking/(:segment)/digital', 'AssetRequestTrackingController::createDigital/$1');
});
