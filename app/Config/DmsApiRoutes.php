<?php

/**
 * External DMS API V1 routes.
 * Controllers: www/API/V1/dms/  (namespace APIs\V1\dms)
 * PHP 7.4.33 compatible.
 *
 * Modules and UI must call these endpoints for data — not query dms_db directly.
 */

$routes->group('api/v1/dms', ['namespace' => 'APIs\V1\dms'], function ($routes) {
    $routes->get('health', 'DmsHealthApiController::index');

    // Documents — view any document in any workflow stage
    $routes->get('documents', 'DmsDocumentsApiController::index');
    $routes->get('documents/(:num)', 'DmsDocumentsApiController::show/$1');
    $routes->get('documents/(:num)/passport', 'DmsDocumentsApiController::passport/$1');
    $routes->get('documents/(:num)/preview', 'DmsDocumentsApiController::preview/$1');
    $routes->get('documents/(:num)/workflow', 'DmsDocumentsApiController::workflow/$1');
    $routes->get('documents/(:num)/download', 'DmsDocumentsApiController::download/$1');

    // UI document lists (library excludes vault docs)
    $routes->get('ui/documents', 'DmsUiDocumentsApiController::index');
    $routes->get('ui/documents/(:num)', 'DmsUiDocumentsApiController::show/$1');

    // Dashboard
    $routes->get('dashboard/stats', 'DmsDashboardApiController::stats');
    $routes->get('dashboard/recent-documents', 'DmsDashboardApiController::recentDocuments');
    $routes->get('dashboard/bootstrap', 'DmsDashboardApiController::bootstrap');

    // Approvals & E-Sign
    $routes->get('approvals/queue', 'DmsApprovalsApiController::queue');
    $routes->get('approvals/details/(:num)', 'DmsApprovalsApiController::details/$1');
    $routes->post('approvals/action', 'DmsApprovalsApiController::action');

    // Sharing (read + write façade over SharingAccessModel)
    $routes->get('sharing/data', 'DmsSharingApiController::index');
    $routes->post('sharing/shares', 'DmsSharingApiController::createShare');
    $routes->post('documents/(:num)/shares', 'DmsSharingApiController::createShare');
    $routes->post('sharing/external-shares', 'DmsSharingApiController::createExternalShare');
    $routes->post('documents/(:num)/external-share', 'DmsSharingApiController::createExternalShare');
    $routes->post('sharing/revoke', 'DmsSharingApiController::revokeShare');
    $routes->delete('sharing/shares/(:num)', 'DmsSharingApiController::revokeShare');
    $routes->post('sharing/permission', 'DmsSharingApiController::updateSharePermission');
    $routes->post('sharing/access-request', 'DmsSharingApiController::requestAccess');
    $routes->post('documents/(:num)/access-request', 'DmsSharingApiController::requestAccess');
    $routes->get('documents/(:num)/access', 'DmsSharingApiController::documentAccess/$1');
    $routes->get('context/(:segment)/(:segment)/(:segment)/documents', 'DmsSharingApiController::contextDocuments/$1/$2/$3');

    // Module ingestion (HRMS/Finance/Procurement → DMS)
    $routes->post('module-documents/save', 'DmsModuleDocumentsApiController::save');
    $routes->post('documents', 'DmsModuleDocumentsApiController::save');
    $routes->get('module-documents/(:num)', 'DmsModuleDocumentsApiController::show/$1');

    // Upload helpers
    $routes->get('upload/templates', 'DmsUploadApiController::templates');
    $routes->get('upload/linked-record-preview', 'DmsUploadApiController::linkedRecordPreview');

    // Confidential vault
    $routes->get('vault/status', 'DmsVaultApiController::status');
    $routes->post('vault/set-pin', 'DmsVaultApiController::setPin');
    $routes->post('vault/verify', 'DmsVaultApiController::verify');
    $routes->post('vault/lock', 'DmsVaultApiController::lock');
    $routes->get('vault/confidential-documents', 'DmsVaultApiController::confidentialDocuments');
    $routes->get('vault/add-candidates', 'DmsVaultApiController::addCandidates');
    $routes->post('vault/add-documents', 'DmsVaultApiController::addDocuments');
    $routes->post('vault/remove-documents', 'DmsVaultApiController::removeDocuments');
});
