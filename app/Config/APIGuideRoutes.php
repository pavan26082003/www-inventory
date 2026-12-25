<?php

defined('SYSTEMPATH') || exit('No direct script access allowed');

/** @var \CodeIgniter\Router\RouteCollection $routes */

$routes->get(
    'api-guide',
    'APIGuide\APIGuideController::index'
);

$routes->get(
    'api-guide/dashboard',
    'APIGuide\APIGuideController::dashboard'
);


$routes->get(
    'api-guide/profile',
    'APIGuide\APIGuideController::profile'
);

$routes->get(
    'api-guide/settings',
    'APIGuide\APIGuideController::settings'
);

$routes->post(
    'api-guide/preferences/theme-color',
    '\Api\V1\APIGuide\PreferencesApiController::saveThemeColor'
);

$routes->get(
    'api-guide/api/dashboard',
    '\Api\V1\APIGuide\DashboardApiController::show'
);

$routes->get(
    'api-guide/api/catalog/shell',
    '\Api\V1\APIGuide\CatalogApiController::shell'
);

$routes->get(
    'api-guide/api/catalog/document/module/(:segment)',
    '\Api\V1\APIGuide\CatalogApiController::documentModule/$1'
);

$routes->get(
    'api-guide/api/catalog/document/endpoint/(:segment)/(:segment)',
    '\Api\V1\APIGuide\CatalogApiController::documentEndpoint/$1/$2'
);

$routes->get(
    'api-guide/api/catalog/document/endpoint-id/(:num)',
    '\Api\V1\APIGuide\CatalogApiController::documentEndpointId/$1'
);

$routes->get(
    'api-guide/api/admin/catalog',
    '\Api\V1\APIGuide\AdminCatalogApiController::documentCatalog'
);

$routes->get(
    'api-guide/api/admin/catalog/group-form/(:num)',
    '\Api\V1\APIGuide\AdminCatalogApiController::documentGroupForm/$1'
);

$routes->get(
    'api-guide/api/admin/catalog/endpoint-form/(:num)',
    '\Api\V1\APIGuide\AdminCatalogApiController::documentEndpointForm/$1'
);

$routes->get(
    'api-guide/api/admin/catalog/endpoint-form/(:num)/(:num)',
    '\Api\V1\APIGuide\AdminCatalogApiController::documentEndpointForm/$1/$2'
);

$routes->get(
    'api-guide/api/admin/catalog/endpoint/(:num)/edit',
    '\Api\V1\APIGuide\AdminCatalogApiController::documentEditEndpoint/$1'
);

// Smart ZIP imports are handled exclusively in the API Guide API layer.
$routes->get(
    'api-guide/api/import/zip-support',
    '\Api\V1\APIGuide\ZipImportApiController::zipSupport'
);

$routes->post(
    'api-guide/api/import/zip',
    '\Api\V1\APIGuide\ZipImportApiController::upload'
);

$routes->get(
    'api-guide/api/admin/roles',
    '\Api\V1\APIGuide\RolesPermissionsApiController::documentRoles'
);

$routes->get(
    'api-guide/reference',
    'APIGuide\APIGuideController::reference'
);

$routes->get(
    'api-guide/docs/(:segment)',
    'APIGuide\APIGuideController::docs/$1'
);

$routes->get(
    'api-guide/module/(:segment)',
    'APIGuide\APIGuideController::module/$1'
);

$routes->get(
    'api-guide/endpoint/(:segment)/(:segment)',
    'APIGuide\APIGuideController::endpoint/$1/$2'
);

/*
 * Stable endpoint navigation.
 * Uses the API Guide catalogue numeric ID so newly imported endpoints do not
 * depend on a slug being unique/unchanged. Existing slug URLs remain valid.
 */
$routes->get(
    'api-guide/endpoint-id/(:num)',
    'APIGuide\APIGuideController::endpointById/$1'
);

$routes->get(
    'api-guide/history',
    'APIGuide\APIGuideController::history'
);

$routes->get(
    'api-guide/assets/(:segment)',
    'APIGuide\APIGuideController::asset/$1'
);

$routes->get(
    'api-guide/catalog/modules',
    '\Api\V1\APIGuide\CatalogApiController::modules'
);

$routes->get(
    'api-guide/catalog/module/(:segment)',
    '\Api\V1\APIGuide\CatalogApiController::module/$1'
);

$routes->get(
    'api-guide/catalog/endpoint/(:segment)/(:segment)',
    '\Api\V1\APIGuide\CatalogApiController::endpoint/$1/$2'
);

$routes->post(
    'api-guide/tester/execute',
    '\Api\V1\APIGuide\APIGuideApiController::execute'
);


/*
 * Customer/developer-facing test URLs.
 * The older /api-guide/demo/v1 aliases remain for backward compatibility.
 */
$routes->match(
    array('get', 'post', 'put', 'patch', 'delete', 'head', 'options'),
    'api-guide/test/v1/(:segment)',
    '\Api\V1\APIGuide\APIGuideApiController::demo/$1'
);

$routes->match(
    array('get', 'post', 'put', 'patch', 'delete', 'head', 'options'),
    'api-guide/test/v1/(:segment)/(:any)',
    '\Api\V1\APIGuide\APIGuideApiController::demo/$1/$2'
);

/*
 * Customer/developer-facing SAFE simulator URLs.
 *
 * These URLs look like normal APIs but stay entirely inside API Guide.
 * They NEVER dispatch to the real /api/v1/... project endpoints.
 */
$routes->match(
    array('get', 'post', 'put', 'patch', 'delete', 'head', 'options'),
    'api-guide/demo/v1/(:segment)',
    '\Api\V1\APIGuide\APIGuideApiController::demo/$1'
);

$routes->match(
    array('get', 'post', 'put', 'patch', 'delete', 'head', 'options'),
    'api-guide/demo/v1/(:segment)/(:any)',
    '\Api\V1\APIGuide\APIGuideApiController::demo/$1/$2'
);




/*
 * API Guide catalogue editor.
 * Every action below is protected again inside APIGuideAdminController
 * with requireEditorAccess(). Hiding buttons is NOT the security boundary.
 */
$routes->get(
    'api-guide/admin',
    'APIGuide\APIGuideAdminController::index'
);

$routes->get(
    'api-guide/admin/module/new',
    'APIGuide\APIGuideAdminController::newModule'
);

$routes->post(
    'api-guide/admin/module/create',
    '\Api\V1\APIGuide\AdminCatalogApiController::createModule'
);

$routes->get(
    'api-guide/admin/module/(:num)/edit',
    'APIGuide\APIGuideAdminController::editModule/$1'
);

$routes->post(
    'api-guide/admin/module/(:num)/update',
    '\Api\V1\APIGuide\AdminCatalogApiController::updateModule/$1'
);

$routes->get(
    'api-guide/admin/module/(:num)/group/new',
    'APIGuide\APIGuideAdminController::newGroup/$1'
);

$routes->post(
    'api-guide/admin/module/(:num)/group/create',
    '\Api\V1\APIGuide\AdminCatalogApiController::createGroup/$1'
);

$routes->get(
    'api-guide/admin/module/(:num)/group/(:num)/endpoint/new',
    'APIGuide\APIGuideAdminController::newEndpoint/$1/$2'
);

$routes->post(
    'api-guide/admin/module/(:num)/group/(:num)/endpoint/create',
    '\Api\V1\APIGuide\AdminCatalogApiController::createEndpoint/$1/$2'
);

$routes->post(
    'api-guide/admin/module/(:num)/group/(:num)/archive',
    '\Api\V1\APIGuide\AdminCatalogApiController::archiveGroup/$1/$2'
);

$routes->post(
    'api-guide/admin/module/(:num)/group/(:num)/activate',
    '\Api\V1\APIGuide\AdminCatalogApiController::activateGroup/$1/$2'
);

$routes->post(
    'api-guide/admin/module/(:num)/group/(:num)/delete',
    '\Api\V1\APIGuide\AdminCatalogApiController::deleteGroup/$1/$2'
);

$routes->post(
    'api-guide/admin/module/(:num)/archive',
    '\Api\V1\APIGuide\AdminCatalogApiController::archiveModule/$1'
);

$routes->post(
    'api-guide/admin/module/(:num)/activate',
    '\Api\V1\APIGuide\AdminCatalogApiController::activateModule/$1'
);


$routes->post(
    'api-guide/admin/module/(:num)/delete',
    '\Api\V1\APIGuide\AdminCatalogApiController::deleteModule/$1'
);

/* CSV import routes retired. Previous source handlers retained for rollback only. */

$routes->get(
    'api-guide/admin/module/(:num)/endpoint/new',
    'APIGuide\APIGuideAdminController::newEndpoint/$1'
);

$routes->get(
    'api-guide/admin/endpoint/new',
    'APIGuide\APIGuideAdminController::newEndpoint'
);

$routes->post(
    'api-guide/admin/module/(:num)/endpoint/create',
    '\Api\V1\APIGuide\AdminCatalogApiController::createEndpoint/$1'
);

$routes->post(
    'api-guide/admin/endpoint/create',
    '\Api\V1\APIGuide\AdminCatalogApiController::createEndpoint'
);

$routes->get(
    'api-guide/admin/endpoint/(:num)/edit',
    'APIGuide\APIGuideAdminController::editEndpoint/$1'
);

$routes->post(
    'api-guide/admin/endpoint/(:num)/update',
    '\Api\V1\APIGuide\AdminCatalogApiController::updateEndpoint/$1'
);

$routes->post(
    'api-guide/admin/endpoint/(:num)/delete',
    '\Api\V1\APIGuide\AdminCatalogApiController::deleteEndpoint/$1'
);

$routes->post(
    'api-guide/admin/endpoint/(:num)/archive',
    '\Api\V1\APIGuide\AdminCatalogApiController::archiveEndpoint/$1'
);

$routes->post(
    'api-guide/admin/endpoint/(:num)/restore',
    '\Api\V1\APIGuide\AdminCatalogApiController::restoreEndpoint/$1'
);


$routes->get(
    'api-guide/admin/roles-permissions',
    'APIGuide\APIGuideAdminController::rolesPermissions'
);

$routes->post(
    'api-guide/admin/users/(:num)/role',
    '\Api\V1\APIGuide\RolesPermissionsApiController::updateUserRole/$1'
);

$routes->post(
    'api-guide/admin/users/(:num)/access',
    '\Api\V1\APIGuide\RolesPermissionsApiController::updateUserAccess/$1'
);

$routes->post(
    'api-guide/admin/developers/(:num)/software-access/deactivate',
    '\Api\V1\APIGuide\RolesPermissionsApiController::deactivateSoftwareAccess/$1'
);

$routes->post(
    'api-guide/admin/developers/(:num)/software-access/reactivate',
    '\Api\V1\APIGuide\RolesPermissionsApiController::reactivateSoftwareAccess/$1'
);

$routes->post(
    'api-guide/admin/roles-permissions/matrix',
    '\Api\V1\APIGuide\RolesPermissionsApiController::updateRoleMatrix'
);

$routes->post(
    'api-guide/admin/customers/find-user',
    '\Api\V1\APIGuide\RolesPermissionsApiController::findCustomerUser'
);

$routes->post(
    'api-guide/admin/customers/branches',
    '\Api\V1\APIGuide\RolesPermissionsApiController::customerBranches'
);

$routes->post(
    'api-guide/admin/customers',
    '\Api\V1\APIGuide\RolesPermissionsApiController::createCustomer'
);

$routes->post(
    'api-guide/admin/customers/(:num)/deactivate',
    '\Api\V1\APIGuide\RolesPermissionsApiController::deactivateCustomer/$1'
);

$routes->post(
    'api-guide/admin/customers/(:num)/reactivate',
    '\Api\V1\APIGuide\RolesPermissionsApiController::reactivateCustomer/$1'
);

$routes->post(
    'api-guide/admin/developers/(:num)/deactivate',
    '\Api\V1\APIGuide\RolesPermissionsApiController::deactivateDeveloper/$1'
);

$routes->post(
    'api-guide/admin/developers/(:num)/reactivate',
    '\Api\V1\APIGuide\RolesPermissionsApiController::reactivateDeveloper/$1'
);

$routes->post(
    'api-guide/admin/notifications/read-all',
    'APIGuide\APIGuideAdminController::markNotificationsRead'
);

$routes->get(
    'api-guide/admin/notifications/(:num)/open',
    'APIGuide\APIGuideAdminController::openNotification/$1'
);

$routes->get(
    'api-guide/team/login',
    'APIGuide\APIGuideTeamAuthController::login'
);

$routes->post(
    'api-guide/team/login',
    '\Api\V1\APIGuide\TeamAuthApiController::authenticate'
);

$routes->get(
    'api-guide/team/accept/(:segment)',
    'APIGuide\APIGuideTeamAuthController::accept/$1'
);

$routes->post(
    'api-guide/team/accept/(:segment)',
    '\Api\V1\APIGuide\TeamAuthApiController::savePassword/$1'
);

$routes->get(
    'api-guide/team/logout',
    '\Api\V1\APIGuide\TeamAuthApiController::logout'
);

$routes->get(
    'api-guide/team',
    'APIGuide\APIGuideController::customerTeam'
);

$routes->get(
    'api-guide/team/employees/new',
    'APIGuide\APIGuideController::customerTeamEmployeeForm'
);

$routes->get(
    'api-guide/team/employees/(:num)/edit',
    'APIGuide\APIGuideController::customerTeamEmployeeForm/$1'
);

$routes->get(
    'api-guide/team/employees/(:num)/details',
    'APIGuide\APIGuideController::customerTeamEmployeeDetails/$1'
);

$routes->get(
    'api-guide/team/data',
    '\Api\V1\APIGuide\CustomerTeamApiController::customerTeamData'
);

$routes->post(
    'api-guide/team/save-employee',
    '\Api\V1\APIGuide\CustomerTeamApiController::saveCustomerTeamEmployee'
);

$routes->post(
    'api-guide/team/update-employee',
    '\Api\V1\APIGuide\CustomerTeamApiController::updateCustomerTeamEmployee'
);

$routes->post(
    'api-guide/team/delete-employee',
    '\Api\V1\APIGuide\CustomerTeamApiController::deleteCustomerTeamEmployeeJson'
);

$routes->post(
    'api-guide/team/send-invitation',
    '\Api\V1\APIGuide\CustomerTeamApiController::sendCustomerTeamInvitation'
);

$routes->post(
    'api-guide/team/resend-invitation',
    '\Api\V1\APIGuide\CustomerTeamApiController::resendCustomerTeamInvitation'
);

$routes->post(
    'api-guide/team/send-invitations-bulk',
    '\Api\V1\APIGuide\CustomerTeamApiController::sendCustomerTeamInvitationsBulk'
);

$routes->post(
    'api-guide/team/refresh-from-factor',
    '\Api\V1\APIGuide\CustomerTeamApiController::refreshCustomerTeamFromFactor'
);

$routes->post(
    'api-guide/team/details',
    '\Api\V1\APIGuide\CustomerTeamApiController::customerTeamEmployeeDetails'
);

$routes->post(
    'api-guide/team/identity-status',
    '\Api\V1\APIGuide\CustomerTeamApiController::customerTeamIdentityStatus'
);

$routes->post(
    'api-guide/team/invite',
    '\Api\V1\APIGuide\CustomerTeamApiController::inviteCustomerTeamUser'
);

$routes->post(
    'api-guide/team/verify-factor',
    '\Api\V1\APIGuide\CustomerTeamApiController::verifyCustomerTeamFactor'
);

$routes->post(
    'api-guide/team/confirm-employee',
    '\Api\V1\APIGuide\CustomerTeamApiController::confirmCustomerTeamEmployeeJson'
);

$routes->post(
    'api-guide/team/assign-software',
    '\Api\V1\APIGuide\CustomerTeamApiController::assignCustomerTeamSoftware'
);

$routes->post(
    'api-guide/team/refresh',
    '\Api\V1\APIGuide\CustomerTeamApiController::refreshCustomerTeam'
);

$routes->post(
    'api-guide/team/(:num)/confirm',
    '\Api\V1\APIGuide\CustomerTeamApiController::confirmCustomerTeamEmployee/$1'
);

$routes->post(
    'api-guide/team/(:num)/delete',
    '\Api\V1\APIGuide\CustomerTeamApiController::deleteCustomerTeamEmployee/$1'
);

$routes->post(
    'api-guide/team/(:num)/access',
    '\Api\V1\APIGuide\CustomerTeamApiController::updateCustomerTeamAccess/$1'
);

$routes->post(
    'api-guide/team/(:num)/resend',
    '\Api\V1\APIGuide\CustomerTeamApiController::resendCustomerTeamInvite/$1'
);

$routes->post(
    'api-guide/team/(:num)/status',
    '\Api\V1\APIGuide\CustomerTeamApiController::setCustomerTeamStatus/$1'
);

$routes->get(
    'api-guide/admin/team/accept/(:segment)',
    'APIGuide\APIGuideTeamAuthController::acceptAdmin/$1'
);

$routes->post(
    'api-guide/admin/team/accept/(:segment)',
    'APIGuide\APIGuideTeamAuthController::saveAdminPassword/$1'
);

$routes->get(
    'api-guide/admin/team',
    'APIGuide\APIGuideController::adminTeam'
);

$routes->get(
    'api-guide/admin/team/employees/new',
    'APIGuide\APIGuideController::adminTeamEmployeeForm'
);

$routes->get(
    'api-guide/admin/team/employees/(:num)/edit',
    'APIGuide\APIGuideController::adminTeamEmployeeForm/$1'
);

$routes->get(
    'api-guide/admin/team/employees/(:num)/details',
    'APIGuide\APIGuideController::adminTeamEmployeeDetails/$1'
);

$routes->get(
    'api-guide/admin/team/data',
    '\Api\V1\APIGuide\AdminTeamApiController::adminTeamData'
);

$routes->post(
    'api-guide/admin/team/save-employee',
    '\Api\V1\APIGuide\AdminTeamApiController::saveAdminTeamEmployee'
);

$routes->post(
    'api-guide/admin/team/update-employee',
    '\Api\V1\APIGuide\AdminTeamApiController::updateAdminTeamEmployee'
);

$routes->post(
    'api-guide/admin/team/delete-employee',
    '\Api\V1\APIGuide\AdminTeamApiController::deleteAdminTeamEmployeeJson'
);

$routes->post(
    'api-guide/admin/team/send-invitation',
    '\Api\V1\APIGuide\AdminTeamApiController::sendAdminTeamInvitation'
);

$routes->post(
    'api-guide/admin/team/resend-invitation',
    '\Api\V1\APIGuide\AdminTeamApiController::resendAdminTeamInvitation'
);

$routes->post(
    'api-guide/admin/team/send-invitations-bulk',
    '\Api\V1\APIGuide\AdminTeamApiController::sendAdminTeamInvitationsBulk'
);

$routes->post(
    'api-guide/admin/team/refresh-from-factor',
    '\Api\V1\APIGuide\AdminTeamApiController::refreshAdminTeamFromFactor'
);

$routes->post(
    'api-guide/admin/team/details',
    '\Api\V1\APIGuide\AdminTeamApiController::adminTeamEmployeeDetails'
);

$routes->post(
    'api-guide/admin/team/identity-status',
    '\Api\V1\APIGuide\AdminTeamApiController::adminTeamIdentityStatus'
);

$routes->post(
    'api-guide/admin/team/verify-factor',
    '\Api\V1\APIGuide\AdminTeamApiController::verifyAdminTeamFactor'
);

$routes->post(
    'api-guide/admin/team/confirm-employee',
    '\Api\V1\APIGuide\AdminTeamApiController::confirmAdminTeamEmployeeJson'
);

$routes->post(
    'api-guide/admin/team/assign-software',
    '\Api\V1\APIGuide\AdminTeamApiController::assignAdminTeamSoftware'
);

$routes->post(
    'api-guide/admin/team/(:num)/confirm',
    '\Api\V1\APIGuide\AdminTeamApiController::confirmAdminTeamEmployee/$1'
);

$routes->post(
    'api-guide/admin/team/(:num)/delete',
    '\Api\V1\APIGuide\AdminTeamApiController::deleteAdminTeamEmployee/$1'
);
