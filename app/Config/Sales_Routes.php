<?php

defined('SYSTEMPATH') || exit('No direct script access allowed');

/**
 * Sales Management module routes.
 * Page controllers stay in app/Controllers/Sales and return HTML.
 * JSON APIs live in API/V1/Sales (namespace Api\V1\Sales).
 * Screens load and save records only through these API routes.
 * PHP 7.4 compatible.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */

/**
 * Exact Meta Instagram webhook paths skipped by the global CSRF filter.
 * Meta POSTs have no browser CSRF cookie; HMAC still validates the body.
 *
 * @return string[]
 */
if (!function_exists('sales_instagram_webhook_csrf_exclude_uris')) {
    function sales_instagram_webhook_csrf_exclude_uris()
    {
        return array(
            'crm/webhooks/instagram',
            'index.php/crm/webhooks/instagram',
        );
    }
}

/**
 * Merge Instagram webhook CSRF excludes into Rise + Filters (same pattern as Control Center).
 * Stock Filters.php only seeds from Rise at construct; keep both in sync so a deployed
 * Sales_Routes.php alone still exempts Meta webhook POSTs when CSRF is enabled.
 */
if (!function_exists('sales_apply_instagram_webhook_csrf_excludes')) {
    function sales_apply_instagram_webhook_csrf_excludes()
    {
        if (!function_exists('config')) {
            return;
        }

        try {
            $extra = sales_instagram_webhook_csrf_exclude_uris();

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

sales_apply_instagram_webhook_csrf_excludes();

$routes->get('sales', 'Sales\SalesController::index');
$routes->get('sales/admin', 'Sales\SalesController::admin');
$routes->get('sales/legacy', 'Sales\SalesController::legacy');
$routes->get('sales/admin/context', 'Sales\SalesController::context');
$routes->get('sales/admin/page/(:segment)', 'Sales\SalesController::page/$1');

$routes->get('sales/customer-after-sales/(:segment)', 'Sales\SalesPublicAfterSaleController::show/$1');
$routes->post('sales/customer-after-sales/(:segment)/question', 'Sales\SalesPublicAfterSaleController::question/$1');
$routes->post('sales/customer-after-sales/(:segment)/complaint', 'Sales\SalesPublicAfterSaleController::complaint/$1');
$routes->post('sales/customer-after-sales/(:segment)/feedback', 'Sales\SalesPublicAfterSaleController::feedback/$1');
$routes->post('sales/customer-after-sales/(:segment)/ticket', 'Sales\SalesPublicAfterSaleController::ticket/$1');
$routes->post('sales/customer-after-sales/(:segment)/reply', 'Sales\SalesPublicAfterSaleController::reply/$1');
$routes->get('sales/customer-after-sales/(:segment)/attachment/(:num)', 'Sales\SalesPublicAfterSaleController::attachment/$1/$2');
$routes->get('crm/posters/(:num)/(:segment)/(:segment)', 'Sales\SalesPublicPosterController::show/$1/$2/$3');
$routes->get('l/(:segment)', 'Sales\SalesPublicCampaignLeadController::show/$1');
$routes->post('l/(:segment)', 'Sales\SalesPublicCampaignLeadController::submit/$1');
$routes->get('crm/social/(:segment)/callback', 'Sales\SalesPublicSocialController::callback/$1');
$routes->get('instagram/oauth/callback', 'Sales\SalesPublicSocialController::callback/instagram');
$routes->get('crm/webhooks/meta', 'Sales\SalesPublicSocialWebhookController::meta');
$routes->post('crm/webhooks/meta', 'Sales\SalesPublicSocialWebhookController::meta');
$routes->get('crm/webhooks/instagram', 'Sales\SalesPublicSocialWebhookController::instagram');
$routes->post('crm/webhooks/instagram', 'Sales\SalesPublicSocialWebhookController::instagram');
$routes->get('crm/webhooks/(:segment)', 'Sales\SalesPublicSocialWebhookController::provider/$1');
$routes->post('crm/webhooks/(:segment)', 'Sales\SalesPublicSocialWebhookController::provider/$1');

$routes->get('sales/proforma/public/(:segment)', 'Sales\SalesPublicProformaController::show/$1');
$routes->get('sales/proforma/public/(:segment)/accept', 'Sales\SalesPublicProformaController::accept/$1');
$routes->post('sales/proforma/public/(:segment)/accept', 'Sales\SalesPublicProformaController::accept/$1');
$routes->get('sales/proforma/public/(:segment)/reject', 'Sales\SalesPublicProformaController::reject/$1');
$routes->post('sales/proforma/public/(:segment)/reject', 'Sales\SalesPublicProformaController::reject/$1');

$routes->get('sales/quotation/public/(:segment)', 'Sales\SalesPublicQuotationController::show/$1');
$routes->get('sales/quotation/public/(:segment)/accept', 'Sales\SalesPublicQuotationController::accept/$1');
$routes->post('sales/quotation/public/(:segment)/accept', 'Sales\SalesPublicQuotationController::accept/$1');
$routes->get('sales/quotation/public/(:segment)/reject', 'Sales\SalesPublicQuotationController::reject/$1');
$routes->post('sales/quotation/public/(:segment)/reject', 'Sales\SalesPublicQuotationController::reject/$1');

$salesApi = static function ($routes) {
    $routes->get('health', 'SalesApiController::health');
    $routes->get('calendar', 'SalesCalendarApiController::index');
    $routes->post('calendar', 'SalesCalendarApiController::save');
    $routes->post('calendar/(:num)', 'SalesCalendarApiController::save/$1');
    $routes->post('calendar/(:num)/status', 'SalesCalendarApiController::status/$1');
    $routes->get('calendar/quick-texts', 'SalesCalendarApiController::quickTexts');
    $routes->post('calendar/quick-texts', 'SalesCalendarApiController::saveQuickText');
    $routes->post('calendar/knowledge', 'SalesCalendarApiController::linkKnowledge');
    $routes->post('calendar/knowledge/remove', 'SalesCalendarApiController::unlinkKnowledge');
    $routes->get('bootstrap', 'SalesApiController::bootstrap');
    $routes->get('access', 'SalesApiController::access');
    $routes->get('settings', 'SalesSettingsApiController::show');
    $routes->post('settings', 'SalesSettingsApiController::save');
    $routes->get('brand-profile', 'SalesSettingsApiController::brandProfile');
    $routes->post('field-tracking/authorize', 'SalesFieldTrackingApiController::authorize');
    $routes->get('field-tracking/alerts', 'SalesFieldTrackingApiController::alerts');
    $routes->post('field-tracking/alerts/(:num)/acknowledge', 'SalesFieldTrackingApiController::acknowledge/$1');
    $routes->post('field-tracking/alerts/(:num)/review', 'SalesFieldTrackingApiController::review/$1');
    $routes->get('tables/columns', 'SalesTableColumnsApiController::index');
    $routes->post('tables/columns', 'SalesTableColumnsApiController::saveAdmin');
    $routes->post('tables/columns/reset', 'SalesTableColumnsApiController::resetAdmin');
    $routes->post('tables/columns/preference', 'SalesTableColumnsApiController::savePreference');
    $routes->post('tables/columns/preference/reset', 'SalesTableColumnsApiController::resetPreference');
    $routes->post('tables/columns/custom', 'SalesTableColumnsApiController::addCustom');
    $routes->post('tables/columns/custom/remove', 'SalesTableColumnsApiController::removeCustom');
    $routes->get('tables/columns/values', 'SalesTableColumnsApiController::values');
    $routes->post('tables/columns/values', 'SalesTableColumnsApiController::saveValue');

    $routes->post('media/profile-photo', 'SalesMediaApiController::uploadProfilePhoto');
    $routes->post('media/company-logo', 'SalesMediaApiController::uploadCompanyLogo');
    $routes->post('media/document-file', 'SalesMediaApiController::uploadDocumentFile');

    $routes->get('dashboard', 'SalesDashboardApiController::overview');
    $routes->get('dashboard/layout', 'SalesDashboardApiController::layout');
    $routes->post('dashboard/layout', 'SalesDashboardApiController::saveLayout');
    $routes->post('dashboard/layout/reset', 'SalesDashboardApiController::resetLayout');
    $routes->post('dashboard/pin-report', 'SalesDashboardApiController::pinReport');
    $routes->get('operations/dashboard', 'SalesOperationsApiController::dashboard');
    $routes->get('operations/tasks', 'SalesOperationsApiController::tasks');
    $routes->post('operations/tasks', 'SalesOperationsApiController::createTask');
    $routes->get('operations/tasks/(:num)', 'SalesOperationsApiController::showTask/$1');
    $routes->post('operations/tasks/(:num)/(:segment)', 'SalesOperationsApiController::taskAction/$1/$2');
    $routes->get('operations/workbench', 'SalesOperationsApiController::workbench');
    $routes->get('operations/assignees', 'SalesOperationsApiController::assignees');
    $routes->post('operations/assign', 'SalesOperationsApiController::assign');
    $routes->get('operations/queues', 'SalesOperationsApiController::queues');
    $routes->get('operations/pending', 'SalesOperationsApiController::pending');
    $routes->get('operations/related', 'SalesOperationsApiController::related');
    $routes->post('operations/purchase-orders', 'SalesOperationsApiController::createPurchaseOrder');
    $routes->post('operations/contracts', 'SalesOperationsApiController::createContract');
    $routes->post('operations/targets', 'SalesOperationsApiController::saveTarget');
    $routes->get('operations/fulfilment-board', 'SalesOperationsApiController::fulfilmentBoard');
    $routes->get('operations/deliveries/(:segment)/pod', 'SalesOperationsApiController::deliveryPod/$1');
    $routes->get('operations/deliveries/(:segment)', 'SalesOperationsApiController::delivery/$1');
    $routes->post('operations/deliveries/(:segment)', 'SalesOperationsApiController::saveDelivery/$1');
    $routes->get('operations/collections', 'SalesOperationsApiController::collectionBoard');
    $routes->get('operations/workbench/(:num)', 'SalesOperationsApiController::employee/$1');
    $routes->get('operations/order-context/(:segment)', 'SalesOperationsApiController::orderContext/$1');
    $routes->get('operations/settings', 'SalesOperationsApiController::settings');
    $routes->post('operations/settings', 'SalesOperationsApiController::saveSetting');
    $routes->post('operations/approval-rules', 'SalesOperationsApiController::saveApprovalRule');
    $routes->get('operations/purchase-orders', 'SalesOperationsApiController::purchaseOrders');
    $routes->get('operations/purchase-orders/(:num)', 'SalesOperationsApiController::purchaseOrder/$1');
    $routes->post('operations/purchase-orders/(:num)/(:segment)', 'SalesOperationsApiController::purchaseOrderAction/$1/$2');
    $routes->get('operations/contracts', 'SalesOperationsApiController::contracts');
    $routes->get('operations/contracts/(:num)', 'SalesOperationsApiController::contract/$1');
    $routes->post('operations/contracts/(:num)/(:segment)', 'SalesOperationsApiController::contractAction/$1/$2');
    $routes->get('operations/dossier/(:segment)/(:segment)', 'SalesOperationsApiController::dossier/$1/$2');
    $routes->post('operations/stakeholders', 'SalesOperationsApiController::saveStakeholder');
    $routes->post('operations/stakeholders/(:num)/remove', 'SalesOperationsApiController::removeStakeholder/$1');
    $routes->get('operations/forecast', 'SalesOperationsApiController::forecast');
    $routes->get('operations/targets', 'SalesOperationsApiController::targets');
    $routes->get('operations/reports', 'SalesOperationsApiController::reports');
    $routes->get('operations/credit', 'SalesOperationsApiController::credit');
    $routes->post('operations/credit', 'SalesOperationsApiController::credit');
    $routes->get('operations/search', 'SalesOperationsApiController::search');
    $routes->post('operations/preview', 'SalesOperationsApiController::preview');
    $routes->get('notifications', 'SalesNotificationsApiController::list');
    $routes->post('notifications/read', 'SalesNotificationsApiController::markRead');
    $routes->post('notifications/read-all', 'SalesNotificationsApiController::markAllRead');

    $routes->get('employees', 'SalesModuleApiController::employees');
    $routes->get('employees/directory', 'SalesModuleApiController::employeeDirectory');
    $routes->post('employees/verify-factor', 'SalesModuleApiController::verifyEmployeeFactor');
    $routes->post('employees/save', 'SalesModuleApiController::saveEmployeeDirectory');
    $routes->post('employees/invite', 'SalesModuleApiController::inviteEmployeeDirectory');
    $routes->post('employees/update', 'SalesModuleApiController::updateEmployeeDirectory');
    $routes->post('employees/remove', 'SalesModuleApiController::removeEmployeeDirectory');
    $routes->post('employees/access', 'SalesModuleApiController::saveEmployeeAccess');
    $routes->post('employees/access-options', 'SalesModuleApiController::employeeAccessOptions');
    $routes->get('roles', 'SalesModuleApiController::roles');
    $routes->get('permissions', 'SalesModuleApiController::permissions');
    $routes->post('roles/assign', 'SalesModuleApiController::assignRole');
    $routes->get('teams', 'SalesModuleApiController::teams');
    $routes->get('territories', 'SalesModuleApiController::territories');
    $routes->get('org-units', 'SalesModuleApiController::orgUnits');
    $routes->get('targets', 'SalesModuleApiController::targets');
    $routes->get('forecasts', 'SalesModuleApiController::forecasts');
    $routes->get('products', 'SalesModuleApiController::products');
    $routes->post('products', 'SalesModuleApiController::createProduct');
    $routes->get('products/(:segment)', 'SalesModuleApiController::product/$1');
    $routes->get('price-books', 'SalesModuleApiController::priceBooks');
    $routes->post('price-books/(:segment)/items', 'SalesModuleApiController::savePriceBook/$1');
    $routes->get('contacts', 'SalesModuleApiController::contacts');
    $routes->get('approvals', 'SalesModuleApiController::approvals');
    $routes->post('approvals/(:num)/approve', 'SalesModuleApiController::approve/$1');
    $routes->post('approvals/(:num)/reject', 'SalesModuleApiController::reject/$1');
    $routes->get('collections', 'SalesModuleApiController::collections');
    $routes->post('collections', 'SalesInvoicesApiController::recordPayment');
    $routes->get('fulfilment', 'SalesModuleApiController::fulfilment');
    $routes->get('deliveries', 'SalesModuleApiController::deliveries');
    $routes->get('incentives', 'SalesModuleApiController::incentives');
    $routes->get('channel-partners', 'SalesModuleApiController::channelPartners');
    $routes->get('audit-logs', 'SalesModuleApiController::auditLogs');
    $routes->post('integrations/ingest', 'SalesModuleApiController::ingest');

    $routes->get('leads', 'SalesLeadsApiController::index');
    $routes->post('leads', 'SalesLeadsApiController::create');
    $routes->get('leads/(:num)', 'SalesLeadsApiController::show/$1');
    $routes->post('leads/(:num)/status', 'SalesLeadsApiController::updateStatus/$1');
    $routes->post('leads/(:num)/assign', 'SalesLeadsApiController::allocate/$1');
    $routes->post('leads/(:num)/allocate', 'SalesLeadsApiController::allocate/$1');
    $routes->post('leads/(:num)/qualify', 'SalesLeadsApiController::qualify/$1');
    $routes->post('leads/(:num)/handover', 'SalesLeadsApiController::handover/$1');
    $routes->post('leads/(:num)/send-to-sales', 'SalesLeadsApiController::sendToSales/$1');
    $routes->post('leads/(:num)/temperature', 'SalesLeadsApiController::temperature/$1');
    $routes->post('leads/(:num)/convert', 'SalesLeadsApiController::convert/$1');

    $routes->get('inquiries', 'SalesLeadsApiController::index');
    $routes->post('inquiries', 'SalesLeadsApiController::create');
    $routes->get('inquiries/(:segment)', 'SalesLeadsApiController::show/$1');
    $routes->post('inquiries/(:segment)/assign', 'SalesLeadsApiController::allocate/$1');
    $routes->post('inquiries/(:segment)/qualify', 'SalesLeadsApiController::qualify/$1');
    $routes->post('inquiries/(:segment)/convert', 'SalesLeadsApiController::convert/$1');
    $routes->post('inquiries/(:segment)/send-to-sales', 'SalesLeadsApiController::sendToSales/$1');

    $routes->get('accounts', 'SalesAccountsApiController::index');
    $routes->post('accounts', 'SalesAccountsApiController::create');
    $routes->get('customers', 'SalesAccountsApiController::index');
    $routes->post('customers', 'SalesAccountsApiController::create');
    $routes->get('customers/(:segment)/360', 'SalesAccountsApiController::view360/$1');
    $routes->get('customers/(:segment)', 'SalesAccountsApiController::show/$1');

    $routes->get('post-sale', 'SalesPostSaleApiController::desk');
    $routes->post('post-sale/settings', 'SalesPostSaleApiController::saveSettings');
    $routes->post('post-sale/orders/(:segment)/resend', 'SalesPostSaleApiController::resend/$1');
    $routes->post('post-sale/replies', 'SalesPostSaleApiController::ingest');
    $routes->post('post-sale/queries/(:segment)/reply', 'SalesPostSaleApiController::reply/$1');
    $routes->post('post-sale/queries/(:segment)/note', 'SalesPostSaleApiController::note/$1');
    $routes->post('post-sale/queries/(:segment)/assign', 'SalesPostSaleApiController::assign/$1');
    $routes->post('post-sale/tickets/(:segment)/resolve', 'SalesPostSaleApiController::resolve/$1');

    $routes->get('support', 'SalesSupportApiController::index');
    $routes->post('support', 'SalesSupportApiController::create');
    $routes->post('support/ingest', 'SalesSupportApiController::ingest');
    $routes->post('support/queries', 'SalesSupportApiController::createQuery');
    $routes->post('support/queries/(:segment)/ticket', 'SalesSupportApiController::convertQuery/$1');
    $routes->post('support/queries/(:segment)/link', 'SalesSupportApiController::linkQuery/$1');
    $routes->post('support/queries/(:segment)/spam', 'SalesSupportApiController::spamQuery/$1');
    $routes->post('support/queries/(:segment)/note', 'SalesSupportApiController::noteQuery/$1');
    $routes->post('support/queries/(:segment)/reply', 'SalesSupportApiController::replyQuery/$1');
    $routes->post('support/queries/(:segment)/assign', 'SalesSupportApiController::assignQuery/$1');
    $routes->post('support/faqs', 'SalesSupportApiController::saveFaq');
    $routes->post('support/faqs/(:num)', 'SalesSupportApiController::saveFaq/$1');
    $routes->post('support/settings', 'SalesSupportApiController::saveSettings');
    $routes->post('support/sla-policies', 'SalesSupportApiController::saveSlaPolicies');
    $routes->get('support/orders/(:segment)', 'SalesSupportApiController::forOrder/$1');
    $routes->get('support/attachments/(:num)', 'SalesSupportApiController::attachment/$1');
    $routes->get('support/(:segment)', 'SalesSupportApiController::show/$1');
    $routes->post('support/(:segment)/reply', 'SalesSupportApiController::reply/$1');
    $routes->post('support/(:segment)/note', 'SalesSupportApiController::note/$1');
    $routes->post('support/(:segment)/assign', 'SalesSupportApiController::assign/$1');
    $routes->post('support/(:segment)/status', 'SalesSupportApiController::updateStatus/$1');
    $routes->post('support/(:segment)/resolve', 'SalesSupportApiController::resolve/$1');
    $routes->get('tickets', 'SalesSupportApiController::index');
    $routes->post('tickets', 'SalesSupportApiController::create');
    $routes->get('tickets/(:segment)', 'SalesSupportApiController::show/$1');
    $routes->post('tickets/(:segment)/resolve', 'SalesSupportApiController::resolve/$1');

    $routes->get('performance', 'SalesModuleApiController::performance');

    $routes->get('opportunities', 'SalesOpportunitiesApiController::index');
    $routes->post('opportunities', 'SalesOpportunitiesApiController::create');
    $routes->get('opportunities/(:segment)/activities', 'SalesOpportunitiesApiController::activities/$1');
    $routes->get('opportunities/(:segment)', 'SalesOpportunitiesApiController::show/$1');
    $routes->get('pipeline', 'SalesOpportunitiesApiController::index');
    $routes->post('opportunities/(:segment)/stage', 'SalesOpportunitiesApiController::updateStage/$1');
    $routes->post('opportunities/(:segment)/requirement', 'SalesOpportunitiesApiController::saveRequirement/$1');
    $routes->post('opportunities/(:segment)/win', 'SalesOpportunitiesApiController::win/$1');
    $routes->post('opportunities/(:segment)/lose', 'SalesOpportunitiesApiController::lose/$1');

    $routes->get('follow-ups', 'SalesFollowUpsApiController::index');
    $routes->post('follow-ups', 'SalesFollowUpsApiController::create');
    $routes->post('follow-ups/(:num)/complete', 'SalesFollowUpsApiController::complete/$1');
    $routes->get('activities/notes', 'SalesActivitiesApiController::notes');
    $routes->post('activities/notes', 'SalesActivitiesApiController::createNote');
    $routes->get('activities', 'SalesActivitiesApiController::index');
    $routes->post('activities', 'SalesActivitiesApiController::create');
    $routes->get('activities/(:segment)', 'SalesActivitiesApiController::show/$1');
    $routes->post('activities/(:segment)/complete', 'SalesActivitiesApiController::complete/$1');

    $routes->get('visits', 'SalesModuleApiController::visits');
    $routes->post('visits/check-in', 'SalesModuleApiController::checkIn');
    $routes->post('visits/check-out', 'SalesModuleApiController::checkOut');

    $routes->post('cpq/calculate', 'SalesCpqApiController::calculate');
    $routes->get('cpq/formulas', 'SalesCpqApiController::formulas');
    $routes->post('cpq/formulas', 'SalesCpqApiController::saveFormula');
    $routes->post('cpq/formulas/test', 'SalesCpqApiController::testFormula');
    $routes->get('cpq/rates', 'SalesCpqApiController::rates');
    $routes->post('cpq/rates', 'SalesCpqApiController::saveRate');
    $routes->get('cpq/pricing-rules', 'SalesCpqApiController::pricingRules');
    $routes->post('cpq/pricing-rules', 'SalesCpqApiController::savePricingRule');
    $routes->get('cpq/products/(:num)/configuration', 'SalesCpqApiController::configuration/$1');
    $routes->post('cpq/products/(:num)/configuration', 'SalesCpqApiController::saveConfiguration/$1');
    $routes->get('cpq/reference/(:segment)', 'SalesCpqApiController::reference/$1');
    $routes->get('cpq/parameters', 'SalesCpqApiController::parameters');
    $routes->post('cpq/parameters', 'SalesCpqApiController::saveParameter');
    $routes->get('cpq/templates', 'SalesCpqApiController::templates');
    $routes->post('cpq/templates', 'SalesCpqApiController::saveTemplate');
    $routes->get('cpq/families', 'SalesCpqApiController::families');
    $routes->post('cpq/families', 'SalesCpqApiController::saveFamily');
    $routes->get('cpq/assignments', 'SalesCpqApiController::assignments');
    $routes->post('cpq/assignments', 'SalesCpqApiController::bulkAssign');
    $routes->post('cpq/products/(:num)/assignment', 'SalesCpqApiController::saveProductAssignment/$1');

    $routes->get('quotations', 'SalesQuotationsApiController::index');
    $routes->post('quotations', 'SalesQuotationsApiController::create');
    $routes->get('quotations/(:segment)', 'SalesQuotationsApiController::show/$1');
    $routes->post('quotations/(:segment)/send', 'SalesQuotationsApiController::send/$1');
    $routes->post('quotations/(:segment)/submit', 'SalesQuotationsApiController::submit/$1');
    $routes->post('quotations/(:segment)/commercial', 'SalesQuotationsApiController::commercial/$1');
    $routes->post('quotations/(:segment)/discount-request', 'SalesQuotationsApiController::discountRequest/$1');
    $routes->post('quotations/(:segment)/revise', 'SalesQuotationsApiController::revise/$1');
    $routes->post('quotations/(:segment)/accept', 'SalesQuotationsApiController::accept/$1');
    $routes->post('quotations/(:segment)/reject', 'SalesQuotationsApiController::reject/$1');

    $routes->get('email/compose', 'SalesEmailApiController::compose');
    $routes->post('email/send', 'SalesEmailApiController::send');

    $routes->get('returns/source', 'SalesReturnsApiController::source');
    $routes->get('returns', 'SalesReturnsApiController::index');
    $routes->post('returns', 'SalesReturnsApiController::create');
    $routes->get('returns/(:segment)', 'SalesReturnsApiController::show/$1');
    $routes->post('returns/(:segment)/approve', 'SalesReturnsApiController::approve/$1');
    $routes->post('returns/(:segment)/reject', 'SalesReturnsApiController::reject/$1');
    $routes->post('returns/(:segment)/send', 'SalesReturnsApiController::send/$1');
    $routes->post('returns/(:segment)/customer-decision', 'SalesReturnsApiController::customerDecision/$1');
    $routes->post('returns/(:segment)/credit-note', 'SalesReturnsApiController::creditNote/$1');
    $routes->post('returns/(:segment)/verify-credit-note', 'SalesReturnsApiController::verifyCreditNote/$1');
    $routes->post('returns/(:segment)/receive', 'SalesReturnsApiController::receive/$1');
    $routes->post('returns/(:segment)/inspect', 'SalesReturnsApiController::inspect/$1');
    $routes->post('returns/(:segment)/dispatch-replacement', 'SalesReturnsApiController::dispatchReplacement/$1');
    $routes->post('returns/(:segment)/receive-replacement', 'SalesReturnsApiController::receiveReplacement/$1');
    $routes->post('returns/(:segment)/close', 'SalesReturnsApiController::close/$1');

    $routes->get('orders', 'SalesOrdersApiController::index');
    $routes->post('orders', 'SalesOrdersApiController::create');
    $routes->get('orders/(:segment)', 'SalesOrdersApiController::show/$1');
    $routes->post('orders/(:segment)/confirm', 'SalesOrdersApiController::confirm/$1');
    $routes->post('orders/(:segment)/handover', 'SalesOrdersApiController::handover/$1');
    $routes->post('orders/(:segment)/fulfillment', 'SalesOrdersApiController::requestFulfillment/$1');
    $routes->post('orders/(:segment)/stock-request', 'SalesOrdersApiController::stockRequest/$1');
    $routes->post('orders/(:segment)/pack', 'SalesOrdersApiController::pack/$1');
    $routes->post('orders/(:segment)/dispatch', 'SalesOrdersApiController::dispatch/$1');
    $routes->post('orders/(:segment)/in-transit', 'SalesOrdersApiController::inTransit/$1');
    $routes->post('orders/(:segment)/deliver', 'SalesOrdersApiController::deliver/$1');
    $routes->post('orders/(:segment)/invoice', 'SalesOrdersApiController::requestInvoice/$1');

    $routes->get('document-themes', 'SalesDocumentLayoutApiController::themes');
    $routes->post('document-themes', 'SalesDocumentLayoutApiController::saveTheme');
    $routes->get('document-templates', 'SalesDocumentLayoutApiController::templates');
    $routes->post('document-templates', 'SalesDocumentLayoutApiController::saveTemplate');
    $routes->post('document-layout/apply', 'SalesDocumentLayoutApiController::apply');
    $routes->get('document-preview', 'SalesDocumentLayoutApiController::preview');
    $routes->post('document-preview', 'SalesDocumentLayoutApiController::preview');
    $routes->get('email-templates', 'SalesEmailTemplateApiController::index');
    $routes->post('email-templates', 'SalesEmailTemplateApiController::save');
    $routes->post('email-templates/apply', 'SalesEmailTemplateApiController::apply');
    $routes->post('email-templates/import', 'SalesEmailTemplateApiController::import');
    $routes->post('email-templates/preview', 'SalesEmailTemplateApiController::preview');
    $routes->post('email-templates/(:num)/files', 'SalesEmailTemplateApiController::attach/$1');
    $routes->post('email-templates/(:num)/files/(:num)/remove', 'SalesEmailTemplateApiController::detach/$1/$2');
    $routes->get('email-channel', 'SalesEmailChannelApiController::index');
    $routes->post('email-channel/mailboxes', 'SalesEmailChannelApiController::saveMailbox');
    $routes->post('email-channel/mailboxes/(:num)/default', 'SalesEmailChannelApiController::setDefault/$1');
    $routes->post('email-channel/mailboxes/(:num)/status', 'SalesEmailChannelApiController::setStatus/$1');
    $routes->post('email-channel/mailboxes/(:num)/test', 'SalesEmailChannelApiController::testMailbox/$1');

    $routes->get('import/template', 'SalesImportApiController::template');
    $routes->get('import/meta', 'SalesImportApiController::meta');
    $routes->post('import/preview', 'SalesImportApiController::preview');
    $routes->post('import/commit', 'SalesImportApiController::commit');

    $routes->get('proformas', 'SalesProformasApiController::index');
    $routes->post('proformas', 'SalesProformasApiController::create');
    $routes->post('proformas/(:segment)/send', 'SalesProformasApiController::send/$1');
    $routes->post('proformas/(:segment)/save', 'SalesProformasApiController::save/$1');
    $routes->post('proformas/(:segment)/fields', 'SalesProformasApiController::saveFields/$1');
    $routes->get('proformas/(:segment)', 'SalesProformasApiController::show/$1');

    $routes->get('document-fields/(:segment)', 'SalesDocumentFieldsApiController::index/$1');
    $routes->post('document-fields/(:segment)', 'SalesDocumentFieldsApiController::save/$1');
    $routes->post('document-fields/(:segment)/(:num)/deactivate', 'SalesDocumentFieldsApiController::deactivate/$1/$2');

    $routes->get('invoices', 'SalesInvoicesApiController::index');
    $routes->post('invoices/(:segment)/fields', 'SalesInvoicesApiController::saveFields/$1');
    $routes->get('invoices/(:segment)', 'SalesInvoicesApiController::show/$1');
    $routes->get('payments', 'SalesInvoicesApiController::payments');
    $routes->post('payments', 'SalesInvoicesApiController::recordPayment');
    $routes->post('invoices/remind-overdue', 'SalesInvoicesApiController::remindOverdue');

    $routes->get('reports', 'SalesReportsApiController::bundle');
    $routes->get('reports/saved', 'SalesReportsApiController::savedList');
    $routes->post('reports/saved', 'SalesReportsApiController::savedCreate');
    $routes->get('reports/saved/(:num)', 'SalesReportsApiController::savedGet/$1');
    $routes->get('reports/saved/(:num)/run', 'SalesReportsApiController::savedRun/$1');
    $routes->post('reports/saved/(:num)/delete', 'SalesReportsApiController::savedDelete/$1');
    $routes->delete('reports/saved/(:num)', 'SalesReportsApiController::savedDelete/$1');
    $routes->get('reports/download/(:segment)', 'SalesReportsApiController::download/$1');

    $routes->get('workflow', 'SalesWorkflowApiController::overview');
    $routes->get('workflow/timeline/(:segment)/(:num)', 'SalesWorkflowApiController::timeline/$1/$2');

    $routes->get('integrations', 'SalesIntegrationsApiController::status');
    $routes->get('sales-types/bootstrap', 'SalesTypesApiController::bootstrap');

    $routes->get('modules', 'SalesModulesApiController::catalog');
    $routes->get('modules/(:segment)', 'SalesModulesApiController::index/$1');
    $routes->get('modules/(:segment)/(:num)', 'SalesModulesApiController::show/$1/$2');
    $routes->post('modules/(:segment)', 'SalesModulesApiController::create/$1');
    $routes->post('modules/(:segment)/(:num)', 'SalesModulesApiController::update/$1/$2');
    $routes->post('modules/(:segment)/(:num)/delete', 'SalesModulesApiController::delete/$1/$2');
};

$routes->group('api/v1/sales', ['namespace' => 'Api\\V1\\Sales'], $salesApi);
$routes->group('api/sales', ['namespace' => 'Api\\V1\\Sales'], $salesApi);
