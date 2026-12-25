<?php
/**
 * DMS V1 API module map.
 *
 * Rule: UI modules and app Controllers must not query dms_db directly for module
 * data. Call endpoints under /index.php/api/v1/dms/* (this folder).
 *
 * Controllers here may use Models / DmsBase helpers. Browser JS resolves many
 * legacy /dms/* JSON paths onto these V1 routes via dms-global.js.
 */
return array(
    'base' => '/index.php/api/v1/dms',
    'modules' => array(
        'health' => 'DmsHealthApiController',
        'documents' => 'DmsDocumentsApiController',
        'ui/documents' => 'DmsUiDocumentsApiController',
        'dashboard' => 'DmsDashboardApiController',
        'approvals' => 'DmsApprovalsApiController',
        'sharing' => 'DmsSharingApiController',
        'module-documents' => 'DmsModuleDocumentsApiController',
        'upload' => 'DmsUploadApiController',
        'vault' => 'DmsVaultApiController',
        'users.php' => 'Standalone Main User identity proxy (no document DB)',
    ),
    'ownership_rule' => 'Business modules own business data; DMS owns files, versions, permissions, sharing, audit.',
);
