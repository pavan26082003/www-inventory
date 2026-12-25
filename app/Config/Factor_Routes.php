<?php

/**
 * Factor CI routes: identity / membership / bank / documents / module-access /
 * module-launch / ownership, plus authorization (authorize / brands / modules / branches).
 * Legacy AMPPS scripts under API/V1/Factor/*.php remain as adapters.
 * PHP 7.4.33 compatible.
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */

if (!isset($routes) || defined('FACTOR_ROUTES_REGISTERED')) {
    return;
}

define('FACTOR_ROUTES_REGISTERED', true);

$factorApi = static function ($routes) {
    $routes->get('health', 'FactorIdentityApiController::health');
    $routes->get('me', 'FactorMeApiController::me');
    $routes->match(['get', 'post'], 'grid', 'FactorMeApiController::show');
    $routes->match(['get', 'post'], 'identity', 'FactorIdentityApiController::lookup');
    $routes->match(['get', 'post'], 'identity/lookup', 'FactorIdentityApiController::lookup');
    $routes->get('identity/candidates', 'FactorIdentityApiController::candidates');
    $routes->match(['get', 'post'], 'identity/labels', 'FactorIdentityApiController::labels');
    $routes->get('membership/health', 'FactorMembershipApiController::health');
    $routes->match(['get', 'post'], 'membership', 'FactorMembershipApiController::check');
    $routes->match(['get', 'post'], 'membership/check', 'FactorMembershipApiController::check');
    $routes->match(['get', 'post'], 'membership/list', 'FactorMembershipApiController::listMemberships');
    $routes->match(['get', 'post'], 'membership/branches', 'FactorMembershipApiController::branches');
    $routes->match(['get', 'post'], 'membership/authorize', 'FactorMembershipApiController::authorize');
    $routes->get('membership/branch-status', 'FactorMembershipApiController::branchStatus');
    $routes->get('membership/company', 'FactorMembershipApiController::company');
    $routes->get('bank/health', 'FactorBankApiController::health');
    $routes->match(['get', 'post'], 'bank', 'FactorBankApiController::listAccounts');
    $routes->match(['get', 'post'], 'bank/get', 'FactorBankApiController::getAccount');
    $routes->post('bank/save', 'FactorBankApiController::saveAccount');
    $routes->post('bank/archive', 'FactorBankApiController::archiveAccount');
    $routes->post('bank/verify', 'FactorBankApiController::verifyAccount');
    $routes->post('bank/destination', 'FactorBankApiController::selectDestination');
    $routes->match(['get', 'post'], 'bank/destination/current', 'FactorBankApiController::currentDestination');
    $routes->get('documents/health', 'FactorDocumentsApiController::health');
    $routes->match(['get', 'post'], 'documents', 'FactorDocumentsApiController::listDocuments');
    $routes->match(['get', 'post'], 'documents/types', 'FactorDocumentsApiController::types');
    $routes->post('documents/save', 'FactorDocumentsApiController::saveDocument');
    $routes->post('documents/upload', 'FactorDocumentsApiController::uploadDocument');
    $routes->post('documents/file', 'FactorDocumentsApiController::readDocumentFile');
    $routes->post('documents/verify', 'FactorDocumentsApiController::verifyDocument');
    $routes->post('documents/archive', 'FactorDocumentsApiController::archiveDocument');
    $routes->post('documents/discard', 'FactorDocumentsApiController::discardDocument');
    $routes->get('statutory/health', 'FactorStatutoryApiController::health');
    $routes->match(['get', 'post'], 'statutory', 'FactorStatutoryApiController::getIdentifiers');
    $routes->match(['get', 'post'], 'statutory/get', 'FactorStatutoryApiController::getIdentifiers');
    $routes->post('statutory/save', 'FactorStatutoryApiController::saveIdentifiers');
    $routes->get('module-access/health', 'FactorModuleAccessApiController::health');
    $routes->match(['get', 'post'], 'module-access', 'FactorModuleAccessApiController::handle');
    $routes->match(['get', 'post'], 'module-access/check', 'FactorModuleAccessApiController::check');
    $routes->match(['get', 'post'], 'module-access/list', 'FactorModuleAccessApiController::listGrants');
    $routes->get('module-access/contexts', 'FactorModuleAccessApiController::contexts');
    $routes->post('module-access/grant', 'FactorModuleAccessApiController::grant');
    $routes->post('module-access/revoke', 'FactorModuleAccessApiController::revoke');
    $routes->post('module-access/authorize', 'FactorModuleAccessApiController::authorizeEntry');
    $routes->post('module-users/onboard', 'FactorModuleUserOnboardingApiController::onboard');
    $routes->match(['get', 'post'], 'employee-directory', 'FactorEmployeeDirectoryApiController::handle');
    $routes->post('module-launch/check', 'FactorModuleLaunchApiController::check');
    $routes->get('module-launch/discover', 'FactorModuleLaunchDiscoverApiController::discover');
    $routes->match(['get', 'post'], 'ownership/check', 'FactorOwnershipApiController::check');

    // Authorization API (formerly Factor-routes.php)
    $routes->post('authorize', 'FactorAuthorizationApiController::authorize');
    $routes->get('brands', 'FactorAuthorizationApiController::brands');
    $routes->match(['get', 'post'], 'brand-profile', 'FactorBrandApiController::show');
    $routes->post('brand-profile/logo', 'FactorBrandApiController::saveLogo');
    $routes->get('authorization/owner', 'FactorDirectoryApiController::owner');
    $routes->get('authorization/modules', 'FactorDirectoryApiController::modules');
    $routes->get('authorization/branches', 'FactorDirectoryApiController::branches');
    $routes->get('authorization/grant', 'FactorDirectoryApiController::grant');
    $routes->get('authorization/branch-names', 'FactorDirectoryApiController::branchNames');
    $routes->get('authorization/identities', 'FactorDirectoryApiController::identities');
    $routes->get('attendance/scope', 'FactorDirectoryApiController::attendanceScope');
    $routes->get('modules', 'FactorAuthorizationApiController::modules');
    $routes->get('branches', 'FactorAuthorizationApiController::branches');
    $routes->post('memberships/ensure', 'FactorAuthorizationApiController::ensureMembership');
    $routes->post('modules/grant', 'FactorAuthorizationApiController::grantModule');
    $routes->post('modules/revoke', 'FactorAuthorizationApiController::revokeModule');
};

$routes->group('api/v1/factor', ['namespace' => 'Api\\V1\\Factor'], $factorApi);
$routes->group('api/factor', ['namespace' => 'Api\\V1\\Factor'], $factorApi);
