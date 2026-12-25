<?php

/**
 * Control Center routes — included from app/Config/Routes.php.
 *
 * UI:   /control-center/*
 * API:  /api/v1/control-center/*
 *
 * CSRF: exclude URIs + Filters merge live here (not in Config/Rise.php / Filters.php).
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */

/**
 * URIs skipped by the global CSRF filter for Control Center.
 *
 * @return string[]
 */
if (!function_exists('control_center_csrf_exclude_uris')) {
	function control_center_csrf_exclude_uris()
	{
		// Rise uses both glob (*) and regex (.*+) styles — cover both.
		return array(
			'control-center',
			'control-center/*',
			'control-center.*+',
			'api/v1/control-center',
			'api/v1/control-center/*',
			'api/v1/control-center.*+',
		);
	}
}

/**
 * Merge Control Center CSRF excludes into Rise + Filters.
 * Stock Filters.php only seeds from Rise at construct; keep both in sync so Rise
 * ajax-modal POSTs (always type=POST) and API saves match Production’s CSRF posture.
 */
if (!function_exists('control_center_apply_csrf_excludes')) {
	function control_center_apply_csrf_excludes()
	{
		if (!function_exists('config')) {
			return;
		}

		try {
			$extra = control_center_csrf_exclude_uris();

			$rise = config('Rise');
			if (is_object($rise)) {
				$riseExcept = isset($rise->app_csrf_exclude_uris) && is_array($rise->app_csrf_exclude_uris)
					? $rise->app_csrf_exclude_uris
					: array();
				$rise->app_csrf_exclude_uris = array_values(array_unique(array_merge($riseExcept, $extra)));
			}

			$filters = config('Filters');
			if (!is_object($filters)) {
				return;
			}

			$except = array();
			if (isset($filters->globals['before']['csrf']['except']) && is_array($filters->globals['before']['csrf']['except'])) {
				$except = $filters->globals['before']['csrf']['except'];
			} elseif (is_object($rise) && isset($rise->app_csrf_exclude_uris) && is_array($rise->app_csrf_exclude_uris)) {
				$except = $rise->app_csrf_exclude_uris;
			}

			$except = array_values(array_unique(array_merge($except, $extra)));
			if (!isset($filters->globals['before']) || !is_array($filters->globals['before'])) {
				$filters->globals['before'] = array();
			}

			$app = config('App');
			$csrfOn = is_object($app) && !empty($app->csrf_protection);
			if ($csrfOn || isset($filters->globals['before']['csrf'])) {
				$filters->globals['before']['csrf'] = array(
					'except' => $except,
				);
			}
		} catch (\Throwable $e) {
			// Keep routing usable even if Filters/Rise config is unavailable.
		}
	}
}

control_center_apply_csrf_excludes();

if (!isset($routes) || defined('CONTROL_CENTER_ROUTES_REGISTERED')) {
	return;
}

define('CONTROL_CENTER_ROUTES_REGISTERED', true);

/*
|--------------------------------------------------------------------------
| Control Center UI pages
|--------------------------------------------------------------------------
*/
$routes->group('control-center', array('namespace' => 'App\\Controllers\\ControlCenter'), static function ($routes) {
	$routes->get('/', 'ControlCenterController::index');
	$routes->get('styles-bundle', 'ControlCenterController::styles_bundle');
	$routes->get('analytics', 'ControlCenterController::analytics');
	$routes->get('subscriptions', 'ControlCenterController::subscriptions');
	$routes->get('access', 'ControlCenterController::access');
	$routes->get('roles', 'ControlCenterController::roles');
	$routes->get('activity', 'ControlCenterController::activity');
	$routes->get('ios-tracking', 'ControlCenterController::ios_tracking');
	$routes->get('brands', 'ControlCenterController::brands');
	$routes->get('ownership', 'ControlCenterController::ownership');
	$routes->get('branches', 'ControlCenterController::branches');
	$routes->get('modules', 'ControlCenterController::modules');
	$routes->get('settings', 'ControlCenterController::settings');
	$routes->get('brand/(:segment)', 'ControlCenterController::brand/$1');
	$routes->get('brand/(:segment)/app/(:segment)', 'ControlCenterController::application_access/$1/$2');
	$routes->match(array('get', 'post'), 'modal-form-brand', 'ControlCenterController::modal_form_brand');
	$routes->match(array('get', 'post'), 'modal-form-brand-detail', 'ControlCenterController::modal_form_brand_detail');
	$routes->match(array('get', 'post'), 'modal-form-branch', 'ControlCenterController::modal_form_branch');
	$routes->match(array('get', 'post'), 'modal-form-module', 'ControlCenterController::modal_form_module');
	$routes->match(array('get', 'post'), 'modal-form-owner-transfer', 'ControlCenterController::modal_form_owner_transfer');
	$routes->match(array('get', 'post'), 'modal-form-subscription', 'ControlCenterController::modal_form_subscription');
	$routes->match(array('get', 'post'), 'modal-form-subscription-detail', 'ControlCenterController::modal_form_subscription_detail');
	$routes->match(array('get', 'post'), 'modal-form-access', 'ControlCenterController::modal_form_access');
	$routes->match(array('get', 'post'), 'modal-form-user-role', 'ControlCenterController::modal_form_user_role');
	$routes->match(array('get', 'post'), 'modal-form-access-detail', 'ControlCenterController::modal_form_access_detail');
	$routes->match(array('get', 'post'), 'modal-form-plan', 'ControlCenterController::modal_form_plan');
	$routes->match(array('get', 'post'), 'modal-form-manage-subscriptions', 'ControlCenterController::modal_form_manage_subscriptions');
	$routes->match(array('get', 'post'), 'modal-form-activity-monitor', 'ControlCenterController::modal_form_activity_monitor');
	$routes->match(array('get', 'post'), 'modal-form-ios-assign', 'ControlCenterController::modal_form_ios_assign');
	$routes->match(array('get', 'post'), 'modal-form-ios-detail', 'ControlCenterController::modal_form_ios_detail');
});

/*
|--------------------------------------------------------------------------
| Control Center JSON API (API/V1/ControlCenter)
|--------------------------------------------------------------------------
*/
$routes->group('api/v1/control-center', static function ($routes) {
	$routes->get('me', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::me');
	$routes->get('my-module-access', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::my_module_access');
	$routes->get('my-applications', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::my_applications');
	$routes->get('my-brands', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::my_brands');
	$routes->get('my-brand-branches', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::my_brand_branches');
	$routes->get('page/overview', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::overview');
	$routes->get('page/analytics', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::analytics');
	$routes->get('page/subscriptions', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::subscriptions');
	$routes->get('page/access', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::access');
	$routes->get('page/settings', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::settings');
	$routes->get('page/activity', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::activity');
	$routes->get('page/ios-tracking', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::ios_tracking');
	$routes->get('page/ios-assign', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::ios_assign_form');
	$routes->get('page/ios-detail', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::ios_detail');
	$routes->get('page/brands', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::brands');
	$routes->get('page/branches', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::branches');
	$routes->get('page/modules', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::modules');
	$routes->get('page/module', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::module_form');
	$routes->get('page/ownership', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::ownership');
	$routes->get('page/user-access', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::user_access');
	$routes->get('page/user-role', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::user_role_form');
	$routes->get('page/owner-transfer', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::owner_transfer_form');
	$routes->get('page/brand-detail', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::brand_detail');
	$routes->get('page/brand/(:segment)', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::brand/$1');
	$routes->get('page/application-access/(:segment)/(:segment)', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::application_access/$1/$2');
	$routes->get('page/brand-form', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::brand_form');
	$routes->get('page/branch-form', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::branch_form');
	$routes->get('page/subscription-detail', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::subscription_detail');
	$routes->get('page/access-form', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::access_form');
	$routes->get('page/access-detail', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::access_detail');
	$routes->get('page/manage-subscriptions', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::manage_subscriptions');
	$routes->get('page/plan', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::plan_form');
	$routes->get('page/activity-monitor', '\\Api\\V1\\ControlCenter\\ControlCenterPagesApiController::activity_monitor');
	$routes->get('health', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::health');
	$routes->get('summary', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::summary');
	$routes->get('brands', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::brands');
	$routes->get('brand/(:segment)', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::brand/$1');
	$routes->get('branches', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::branches');
	$routes->get('branch/(:segment)', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::branch/$1');
	$routes->get('analytics', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::analytics');
	$routes->get('live', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::live');
	$routes->get('subscriptions', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::subscriptions');
	$routes->get('subscription/(:num)', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::subscription/$1');
	$routes->get('plan/(:segment)', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::plan/$1');
	$routes->get('brand-branches', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::brand_branches');
	$routes->get('brand-available-modules', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::brand_available_modules');
	$routes->get('check-module-entitlement', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::check_module_entitlement');
	$routes->get('validate-manager', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::validate_manager');
	$routes->get('validate-employee-scope', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::validate_employee_scope');
	$routes->get('can-grant-access', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::can_grant_access');
	$routes->get('access-list', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::access_list');
	$routes->get('search-users', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::search_users');
	$routes->get('user-module-grants', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::user_module_grants');
	$routes->get('module-permissions', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::module_permissions');
	$routes->get('subscription-users', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::subscription_users');
	$routes->get('preview-branch-code', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::preview_branch_code');
	$routes->post('check-duplicate', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::check_duplicate');
	$routes->post('save-brand', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::save_brand');
	$routes->post('save-branch', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::save_branch');
	$routes->post('delete-brand', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::delete_brand');
	$routes->post('delete-branch', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::delete_branch');
	$routes->post('save-module', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::save_module');
	$routes->post('delete-module', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::delete_module');
	$routes->post('transfer-brand-owner', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::transfer_brand_owner');
	$routes->post('save-plan', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::save_plan');
	$routes->post('delete-plan', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::delete_plan');
	$routes->post('save-subscription', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::save_subscription');
	$routes->post('subscription-action', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::subscription_action');
	$routes->post('bulk-subscription-action', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::bulk_subscription_action');
	$routes->post('set-brand-application', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::set_brand_application');
	$routes->post('set-branch-application', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::set_branch_application');
	$routes->post('save-user-access', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::save_user_access');
	$routes->get('role-options', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::role_options');
	$routes->post('save-user-modules', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::save_user_modules');
	$routes->post('create-user-access', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::create_user_access');
	$routes->post('save-owner-nav', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::save_owner_nav');
	$routes->post('save-user-role', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::save_user_role');
	$routes->post('set-user-role-status', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::set_user_role_status');
	$routes->post('revoke-user-access', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::revoke_user_access');
	$routes->post('delete-user-access', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::delete_user_access');
	$routes->post('assign-ios-link', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::assign_ios_link');
	$routes->post('release-ios-link', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::release_ios_link');
	$routes->post('migrate-schema', '\\Api\\V1\\ControlCenter\\ControlCenterApiController::migrate_schema');
});
