<?php

defined('SYSTEMPATH') || exit('No direct script access allowed');

/**
 * CRM module routes.
 * Page controllers stay in app/Controllers/Crm and return HTML.
 * JSON APIs live in API/V1/Crm (namespace Api\V1\Crm).
 * Screens load and save CRM records only through these API routes.
 * PHP 7.4 compatible.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */

$routes->get('crm', 'Crm\CrmController::index');
$routes->get('crm/admin', 'Crm\CrmController::admin');
$routes->get('crm/admin/context', 'Crm\CrmController::context');
$routes->get('crm/admin/page/(:segment)', 'Crm\CrmController::page/$1');

$crmApi = static function ($routes) {
    $routes->get('calendar', 'CrmCalendarApiController::index');
    $routes->post('calendar', 'CrmCalendarApiController::save');
    $routes->post('calendar/(:num)', 'CrmCalendarApiController::save/$1');
    $routes->post('calendar/(:num)/status', 'CrmCalendarApiController::status/$1');
    $routes->get('calendar/quick-texts', 'CrmCalendarApiController::quickTexts');
    $routes->post('calendar/quick-texts', 'CrmCalendarApiController::saveQuickText');
    $routes->post('calendar/knowledge', 'CrmCalendarApiController::linkKnowledge');
    $routes->post('calendar/knowledge/remove', 'CrmCalendarApiController::unlinkKnowledge');

    $routes->get('tables/columns', 'CrmTableColumnsApiController::index');
    $routes->post('tables/columns', 'CrmTableColumnsApiController::saveAdmin');
    $routes->post('tables/columns/reset', 'CrmTableColumnsApiController::resetAdmin');
    $routes->post('tables/columns/preference', 'CrmTableColumnsApiController::savePreference');
    $routes->post('tables/columns/preference/reset', 'CrmTableColumnsApiController::resetPreference');
    $routes->post('tables/columns/custom', 'CrmTableColumnsApiController::addCustom');
    $routes->post('tables/columns/custom/remove', 'CrmTableColumnsApiController::removeCustom');
    $routes->get('tables/columns/values', 'CrmTableColumnsApiController::values');
    $routes->post('tables/columns/values', 'CrmTableColumnsApiController::saveValue');

    $routes->get('health', 'CrmApiController::health');
    $routes->get('dashboard', 'CrmDashboardApiController::overview');
    $routes->get('dashboard/layout', 'CrmDashboardApiController::layout');
    $routes->post('dashboard/layout', 'CrmDashboardApiController::saveLayout');
    $routes->post('dashboard/layout/reset', 'CrmDashboardApiController::resetLayout');
    $routes->post('dashboard/pin-report', 'CrmDashboardApiController::pinReport');

    $routes->get('leads', 'CrmLeadsApiController::index');
    $routes->post('leads', 'CrmLeadsApiController::create');
    $routes->post('leads/(:segment)/qualify', 'CrmLeadActionsApiController::qualify/$1');
    $routes->post('leads/(:segment)/create-opportunity', 'CrmLeadActionsApiController::createOpportunity/$1');
    $routes->post('leads/(:segment)/status', 'CrmLeadsApiController::status/$1');
    $routes->post('leads/(:segment)/contact', 'CrmLeadsApiController::contact/$1');
    $routes->get('leads/(:segment)', 'CrmLeadsApiController::show/$1');

    $routes->get('opportunities', 'CrmOpportunitiesApiController::index');
    $routes->post('opportunities', 'CrmOpportunitiesApiController::create');
    $routes->get('opportunities/(:segment)', 'CrmOpportunitiesApiController::show/$1');
    $routes->post('opportunities/(:segment)/stage', 'CrmOpportunitiesApiController::stage/$1');
    $routes->post('opportunities/(:segment)/win', 'CrmOpportunitiesApiController::win/$1');
    $routes->post('opportunities/(:segment)/lose', 'CrmOpportunitiesApiController::lose/$1');
    $routes->post('opportunities/(:segment)/send-to-sales', 'CrmOpportunitiesApiController::sendToSales/$1');

    $routes->get('handoffs', 'CrmHandoffsApiController::index');
    $routes->post('handoffs', 'CrmHandoffsApiController::create');
    $routes->get('handoffs/(:num)', 'CrmHandoffsApiController::show/$1');
    $routes->post('handoffs/(:num)/accept', 'CrmHandoffsApiController::accept/$1');
    $routes->post('handoffs/(:num)/reject', 'CrmHandoffsApiController::reject/$1');

    $routes->get('timeline/(:segment)/(:segment)', 'CrmTimelineApiController::show/$1/$2');

    $routes->get('accounts', 'CrmAccountsApiController::index');
    $routes->post('accounts', 'CrmAccountsApiController::create');
    $routes->post('accounts/duplicates', 'CrmAccountsApiController::duplicates');
    $routes->get('accounts/(:num)', 'CrmAccountsApiController::show/$1');
    $routes->put('accounts/(:num)', 'CrmAccountsApiController::update/$1');
    $routes->post('accounts/(:num)', 'CrmAccountsApiController::update/$1');

    $routes->get('companies', 'CrmAccountsApiController::index');
    $routes->post('companies', 'CrmAccountsApiController::create');
    $routes->post('companies/duplicates', 'CrmAccountsApiController::duplicates');
    $routes->get('companies/(:num)', 'CrmAccountsApiController::show/$1');
    $routes->put('companies/(:num)', 'CrmAccountsApiController::update/$1');
    $routes->post('companies/(:num)', 'CrmAccountsApiController::update/$1');

    $routes->get('contacts', 'CrmContactsApiController::index');
    $routes->post('contacts', 'CrmContactsApiController::create');
    $routes->get('contacts/(:num)', 'CrmContactsApiController::show/$1');

    $routes->get('activities', 'CrmActivitiesApiController::index');
    $routes->post('activities', 'CrmActivitiesApiController::create');
    $routes->get('follow-ups', 'CrmActivitiesApiController::followups');
    $routes->post('activities/(:num)/complete', 'CrmActivitiesApiController::complete/$1');
    $routes->post('activities/(:num)/reschedule', 'CrmActivitiesApiController::reschedule/$1');

    $routes->get('users', 'CrmUsersApiController::index');
    $routes->get('users/workspace', 'CrmUsersApiController::workspace');
    $routes->get('users/(:num)', 'CrmUsersApiController::show/$1');
    $routes->post('users/(:num)/assign-customer', 'CrmUsersApiController::assignCustomer/$1');
    $routes->post('users/(:num)/targets', 'CrmUsersApiController::saveTargets/$1');

    $routes->get('campaigns', 'CrmCampaignsApiController::index');
    $routes->post('campaigns', 'CrmCampaignsApiController::create');
    $routes->get('campaigns/summary', 'CrmCampaignsApiController::summary');
    $routes->get('campaigns/channels', 'CrmCampaignsApiController::channels');
    $routes->get('campaigns/templates', 'CrmCampaignsApiController::templates');
    $routes->post('campaigns/templates', 'CrmCampaignsApiController::saveTemplate');
    $routes->get('campaigns/segments', 'CrmCampaignsApiController::segments');
    $routes->post('campaigns/segments', 'CrmCampaignsApiController::saveSegment');
    $routes->post('campaigns/audience-preview', 'CrmCampaignsApiController::audiencePreview');
    $routes->get('social/accounts', 'CrmSocialApiController::socialAccounts');
    $routes->post('social/accounts/(:num)/disconnect', 'CrmSocialApiController::socialDisconnect/$1');
    $routes->get('social/facebook/pages', 'CrmSocialApiController::facebookPages');
    $routes->post('social/facebook/pages/select', 'CrmSocialApiController::facebookSelectPage');
    $routes->post('social/whatsapp/start', 'CrmSocialApiController::whatsappStart');
    $routes->post('social/whatsapp/complete', 'CrmSocialApiController::whatsappComplete');
    $routes->post('social/tokens/protect', 'CrmSocialApiController::protectSocialTokens');
    $routes->get('social/providers', 'CrmSocialApiController::providers');
    $routes->get('social/instagram/diagnostics', 'CrmSocialApiController::instagramDiagnostics');
    $routes->get('social/instagram/posts', 'CrmSocialApiController::instagramPosts');
    $routes->post('social/instagram/posts/(:segment)/link', 'CrmSocialApiController::instagramLinkPost/$1');
    $routes->get('social/instagram/comment-inbox', 'CrmSocialApiController::instagramCommentInbox');
    $routes->get('social/instagram/engagement/comments', 'CrmSocialApiController::instagramEngagementComments');
    $routes->post('social/instagram/engagement/sync', 'CrmSocialApiController::instagramEngagementSync');
    $routes->post('social/instagram/engagement/comments/(:num)/convert', 'CrmSocialApiController::instagramEngagementConvert/$1');
    $routes->post('social/instagram/engagement/comments/(:num)/assign', 'CrmSocialApiController::instagramEngagementAssign/$1');
    $routes->get('social/instagram/engagement/rules', 'CrmSocialApiController::instagramEngagementRules');
    $routes->post('social/instagram/engagement/rules', 'CrmSocialApiController::instagramEngagementSaveRule');
    $routes->post('social/instagram/engagement/rules/(:num)/active', 'CrmSocialApiController::instagramEngagementRuleActive/$1');
    $routes->post('social/instagram/engagement/rules/(:num)/duplicate', 'CrmSocialApiController::instagramEngagementDuplicateRule/$1');
    $routes->post('social/instagram/engagement/rules/(:num)/delete', 'CrmSocialApiController::instagramEngagementDeleteRule/$1');
    $routes->get('social/instagram/auto-replies', 'CrmSocialApiController::instagramAutoReplies');
    $routes->post('social/instagram/auto-replies/dm', 'CrmSocialApiController::instagramSaveDmAutoReply');
    $routes->post('social/instagram/auto-replies/preview', 'CrmSocialApiController::instagramAutoReplyPreview');
    $routes->post('social/instagram/auto-replies/saved-comments', 'CrmSocialApiController::instagramReplySavedComments');
    $routes->get('social/instagram/media', 'CrmSocialApiController::instagramMedia');
    $routes->get('social/instagram/media/(:segment)/comments', 'CrmSocialApiController::instagramComments/$1');
    $routes->post('social/instagram/media/(:segment)/comments', 'CrmSocialApiController::instagramReply/$1');
    $routes->post('social/instagram/comments/(:segment)/hide', 'CrmSocialApiController::instagramHideComment/$1');
    $routes->post('social/instagram/messages', 'CrmSocialApiController::instagramMessage');
    $routes->get('social/(:segment)/guide', 'CrmSocialApiController::guide/$1');
    $routes->post('social/(:segment)/connect', 'CrmSocialApiController::connect/$1');
    $routes->post('social/(:segment)/test', 'CrmSocialApiController::test/$1');
    $routes->post('social/(:segment)/disconnect', 'CrmSocialApiController::disconnect/$1');
    $routes->get('campaigns/(:segment)/social', 'CrmSocialApiController::snapshot/$1');
    $routes->post('campaigns/(:segment)/social-prepare', 'CrmSocialApiController::prepare/$1');
    $routes->post('campaigns/(:segment)/social-publish', 'CrmSocialApiController::publish/$1');
    $routes->post('campaigns/(:segment)/instagram-poster', 'CrmCampaignsApiController::instagramPoster/$1');
    $routes->post('campaigns/(:segment)/launch', 'CrmCampaignsApiController::launch/$1');
    $routes->post('campaigns/(:segment)/schedule', 'CrmCampaignsApiController::schedule/$1');
    $routes->post('campaigns/(:segment)/retry', 'CrmCampaignsApiController::retryFailed/$1');
    $routes->post('campaigns/(:segment)/stop', 'CrmCampaignsApiController::stop/$1');
    $routes->post('campaigns/(:segment)/delete', 'CrmCampaignsApiController::delete/$1');
    $routes->get('campaigns/(:segment)/recipients', 'CrmCampaignsApiController::recipients/$1');
    $routes->post('campaigns/(:segment)/status', 'CrmCampaignsApiController::status/$1');
    $routes->post('campaigns/(:segment)/clone', 'CrmCampaignsApiController::cloneCampaign/$1');
    $routes->get('campaigns/(:segment)/leads', 'CrmCampaignsApiController::leads/$1');
    $routes->get('campaigns/(:segment)/funnel', 'CrmCampaignsApiController::funnel/$1');
    $routes->get('campaigns/(:segment)/revenue', 'CrmCampaignsApiController::revenue/$1');
    $routes->get('campaigns/(:segment)/attribution', 'CrmCampaignsApiController::attribution/$1');
    $routes->get('campaigns/(:segment)/performance', 'CrmCampaignsApiController::performance/$1');
    $routes->get('campaigns/(:segment)', 'CrmCampaignsApiController::show/$1');
    $routes->put('campaigns/(:segment)', 'CrmCampaignsApiController::update/$1');
    $routes->post('campaigns/(:segment)', 'CrmCampaignsApiController::update/$1');

    $routes->get('lead-sources', 'CrmSourcesApiController::index');
    $routes->get('lead-sources/(:segment)/leads', 'CrmSourcesApiController::leads/$1');
    $routes->get('lead-sources/(:segment)/campaigns', 'CrmSourcesApiController::campaigns/$1');
    $routes->get('lead-sources/(:segment)/conversion', 'CrmSourcesApiController::conversion/$1');
    $routes->get('lead-sources/(:segment)/value', 'CrmSourcesApiController::value/$1');
    $routes->get('lead-sources/(:segment)/trend', 'CrmSourcesApiController::trend/$1');
    $routes->get('lead-sources/(:segment)', 'CrmSourcesApiController::show/$1');

    $routes->get('sources', 'CrmSourcesApiController::index');
    $routes->get('sources/(:segment)/leads', 'CrmSourcesApiController::leads/$1');
    $routes->get('sources/(:segment)/campaigns', 'CrmSourcesApiController::campaigns/$1');
    $routes->get('sources/(:segment)/conversion', 'CrmSourcesApiController::conversion/$1');
    $routes->get('sources/(:segment)/value', 'CrmSourcesApiController::value/$1');
    $routes->get('sources/(:segment)/trend', 'CrmSourcesApiController::trend/$1');
    $routes->get('sources/(:segment)', 'CrmSourcesApiController::show/$1');

    $routes->get('attribution/queue/access', 'CrmInboundAttributionApiController::access');
    $routes->get('attribution/queue/summary', 'CrmInboundAttributionApiController::summary');
    $routes->get('attribution/queue', 'CrmInboundAttributionApiController::index');
    $routes->get('attribution/queue/(:num)/branches', 'CrmInboundAttributionApiController::branches/$1');
    $routes->get('attribution/queue/(:num)/audit', 'CrmInboundAttributionApiController::audit/$1');
    $routes->post('attribution/queue/(:num)/assign', 'CrmInboundAttributionApiController::assign/$1');
    $routes->post('attribution/queue/(:num)/reject', 'CrmInboundAttributionApiController::reject/$1');
    $routes->post('attribution/queue/(:num)/merge', 'CrmInboundAttributionApiController::merge/$1');
    $routes->get('attribution/queue/(:num)', 'CrmInboundAttributionApiController::show/$1');

    $routes->get('communications/providers', 'CrmCommunicationsApiController::providers');
    $routes->post('communications/providers/(:segment)/test', 'CrmCommunicationsApiController::testProvider/$1');
    $routes->post('communications/webhooks/(:segment)', 'CrmCommunicationsApiController::webhook/$1');
    $routes->get('communications/templates', 'CrmCommunicationsApiController::templates');
    $routes->post('communications/templates', 'CrmCommunicationsApiController::templateCreate');
    $routes->put('communications/templates/(:num)', 'CrmCommunicationsApiController::templateUpdate/$1');
    $routes->post('communications/templates/(:num)', 'CrmCommunicationsApiController::templateUpdate/$1');
    $routes->delete('communications/templates/(:num)', 'CrmCommunicationsApiController::templateDelete/$1');
    $routes->post('communications/templates/(:num)/delete', 'CrmCommunicationsApiController::templateDelete/$1');
    $routes->get('communication-templates', 'CrmCommunicationsApiController::templates');
    $routes->post('communication-templates', 'CrmCommunicationsApiController::templateCreate');
    $routes->put('communication-templates/(:num)', 'CrmCommunicationsApiController::templateUpdate/$1');
    $routes->delete('communication-templates/(:num)', 'CrmCommunicationsApiController::templateDelete/$1');

    $routes->get('communications', 'CrmCommunicationsApiController::index');
    $routes->post('communications', 'CrmCommunicationsApiController::create');
    $routes->get('communications/(:segment)/messages', 'CrmCommunicationsApiController::messages/$1');
    $routes->post('communications/(:segment)/messages', 'CrmCommunicationsApiController::postMessage/$1');
    $routes->post('communications/(:segment)/internal-note', 'CrmCommunicationsApiController::internalNote/$1');
    $routes->post('communications/(:segment)/assign', 'CrmCommunicationsApiController::assign/$1');
    $routes->post('communications/(:segment)/status', 'CrmCommunicationsApiController::status/$1');
    $routes->post('communications/(:segment)/link', 'CrmCommunicationsApiController::link/$1');
    $routes->post('communications/(:segment)/create-lead', 'CrmCommunicationsApiController::createLead/$1');
    $routes->post('communications/(:segment)/activities', 'CrmCommunicationsApiController::createActivity/$1');
    $routes->post('communications/(:segment)/read', 'CrmCommunicationsApiController::markRead/$1');
    $routes->get('communications/(:segment)/matches', 'CrmCommunicationsApiController::matches/$1');
    $routes->get('communications/(:segment)', 'CrmCommunicationsApiController::show/$1');

    $routes->get('customer-360', 'CrmCustomer360ApiController::index');
    $routes->get('customer-360/lead/(:segment)', 'CrmCustomer360ApiController::showLead/$1');
    $routes->get('customer-360/(:num)', 'CrmCustomer360ApiController::show/$1');

    $routes->get('reports/catalog', 'CrmReportsApiController::catalog');
    $routes->get('reports/saved', 'CrmReportsApiController::index');
    $routes->post('reports/saved', 'CrmReportsApiController::create');
    $routes->put('reports/saved/(:num)', 'CrmReportsApiController::savedUpdate/$1');
    $routes->post('reports/saved/(:num)', 'CrmReportsApiController::savedUpdate/$1');
    $routes->delete('reports/saved/(:num)', 'CrmReportsApiController::savedDelete/$1');
    $routes->post('reports/saved/(:num)/delete', 'CrmReportsApiController::savedDelete/$1');
    $routes->get('reports/(:segment)/export', 'CrmReportsApiController::export/$1');
    $routes->post('reports/(:segment)/export', 'CrmReportsApiController::export/$1');
    $routes->get('reports/(:segment)', 'CrmReportsApiController::run/$1');
    $routes->get('reports', 'CrmReportsApiController::catalog');
    $routes->post('reports', 'CrmReportsApiController::create');

    $routes->get('integrations', 'CrmIntegrationsApiController::index');
    $routes->post('integrations/(:num)/connect', 'CrmIntegrationsApiController::connect/$1');
    $routes->post('integrations/(:num)/disconnect', 'CrmIntegrationsApiController::disconnect/$1');

    $routes->get('settings/(:segment)', 'CrmSettingsApiController::show/$1');
    $routes->post('settings/(:segment)', 'CrmSettingsApiController::save/$1');

    $routes->get('assignment-rules', 'CrmAutomationApiController::assignmentIndex');
    $routes->post('assignment-rules', 'CrmAutomationApiController::assignmentCreate');
    $routes->get('assignment-rules/(:num)', 'CrmAutomationApiController::assignmentShow/$1');
    $routes->put('assignment-rules/(:num)', 'CrmAutomationApiController::assignmentUpdate/$1');
    $routes->post('assignment-rules/(:num)', 'CrmAutomationApiController::assignmentUpdate/$1');
    $routes->post('assignment-rules/(:num)/enable', 'CrmAutomationApiController::assignmentEnable/$1');
    $routes->post('assignment-rules/(:num)/disable', 'CrmAutomationApiController::assignmentDisable/$1');
    $routes->post('assignment-rules/(:num)/test', 'CrmAutomationApiController::assignmentTest/$1');
    $routes->post('assignment-rules/(:num)/clone', 'CrmAutomationApiController::assignmentClone/$1');

    $routes->get('automation-rules', 'CrmAutomationApiController::automationIndex');
    $routes->post('automation-rules', 'CrmAutomationApiController::automationCreate');
    $routes->get('automation-rules/(:num)', 'CrmAutomationApiController::automationShow/$1');
    $routes->put('automation-rules/(:num)', 'CrmAutomationApiController::automationUpdate/$1');
    $routes->post('automation-rules/(:num)', 'CrmAutomationApiController::automationUpdate/$1');
    $routes->post('automation-rules/(:num)/enable', 'CrmAutomationApiController::automationEnable/$1');
    $routes->post('automation-rules/(:num)/disable', 'CrmAutomationApiController::automationDisable/$1');
    $routes->post('automation-rules/(:num)/test', 'CrmAutomationApiController::automationTest/$1');
    $routes->post('automation-rules/(:num)/clone', 'CrmAutomationApiController::automationClone/$1');

    $routes->get('automation-executions', 'CrmAutomationApiController::executions');

    $routes->get('sla-rules', 'CrmAutomationApiController::slaIndex');
    $routes->post('sla-rules', 'CrmAutomationApiController::slaCreate');
    $routes->put('sla-rules/(:num)', 'CrmAutomationApiController::slaUpdate/$1');
    $routes->post('sla-rules/(:num)', 'CrmAutomationApiController::slaUpdate/$1');
    $routes->post('sla-rules/(:num)/enable', 'CrmAutomationApiController::slaEnable/$1');
    $routes->post('sla-rules/(:num)/disable', 'CrmAutomationApiController::slaDisable/$1');

    $routes->get('qualifications/(:num)', 'CrmQualificationsApiController::show/$1');
    $routes->post('qualifications/(:num)', 'CrmQualificationsApiController::save/$1');

    $routes->get('settings/catalog', 'CrmLeadManagementApiController::catalog');
    $routes->get('settings/lead-fields', 'CrmLeadManagementApiController::index/lead-fields');
    $routes->post('settings/lead-fields', 'CrmLeadManagementApiController::create/lead-fields');
    $routes->put('settings/lead-fields/(:num)', 'CrmLeadManagementApiController::update/lead-fields/$1');
    $routes->post('settings/lead-fields/(:num)', 'CrmLeadManagementApiController::update/lead-fields/$1');
    $routes->post('settings/lead-fields/(:num)/disable', 'CrmLeadManagementApiController::disable/lead-fields/$1');
    $routes->delete('settings/lead-fields/(:num)', 'CrmLeadManagementApiController::disable/lead-fields/$1');

    $routes->get('settings/lead-parameters', 'CrmLeadManagementApiController::index/lead-parameters');
    $routes->post('settings/lead-parameters', 'CrmLeadManagementApiController::create/lead-parameters');
    $routes->put('settings/lead-parameters/(:num)', 'CrmLeadManagementApiController::update/lead-parameters/$1');
    $routes->post('settings/lead-parameters/(:num)', 'CrmLeadManagementApiController::update/lead-parameters/$1');
    $routes->post('settings/lead-parameters/(:num)/disable', 'CrmLeadManagementApiController::disable/lead-parameters/$1');

    $routes->get('settings/lead-statuses', 'CrmLeadManagementApiController::index/lead-statuses');
    $routes->post('settings/lead-statuses', 'CrmLeadManagementApiController::create/lead-statuses');
    $routes->put('settings/lead-statuses/(:num)', 'CrmLeadManagementApiController::update/lead-statuses/$1');
    $routes->post('settings/lead-statuses/(:num)', 'CrmLeadManagementApiController::update/lead-statuses/$1');
    $routes->post('settings/lead-statuses/(:num)/disable', 'CrmLeadManagementApiController::disable/lead-statuses/$1');

    $routes->get('settings/lead-sources', 'CrmLeadManagementApiController::index/lead-sources');
    $routes->post('settings/lead-sources', 'CrmLeadManagementApiController::create/lead-sources');
    $routes->put('settings/lead-sources/(:num)', 'CrmLeadManagementApiController::update/lead-sources/$1');
    $routes->post('settings/lead-sources/(:num)', 'CrmLeadManagementApiController::update/lead-sources/$1');
    $routes->post('settings/lead-sources/(:num)/disable', 'CrmLeadManagementApiController::disable/lead-sources/$1');

    $routes->get('settings/scoring-rules', 'CrmLeadManagementApiController::index/scoring-rules');
    $routes->post('settings/scoring-rules', 'CrmLeadManagementApiController::create/scoring-rules');
    $routes->put('settings/scoring-rules/(:num)', 'CrmLeadManagementApiController::update/scoring-rules/$1');
    $routes->post('settings/scoring-rules/(:num)', 'CrmLeadManagementApiController::update/scoring-rules/$1');
    $routes->post('settings/scoring-rules/(:num)/disable', 'CrmLeadManagementApiController::disable/scoring-rules/$1');

    $routes->get('settings/scoring-bands', 'CrmLeadManagementApiController::index/scoring-bands');
    $routes->post('settings/scoring-bands', 'CrmLeadManagementApiController::create/scoring-bands');
    $routes->put('settings/scoring-bands/(:num)', 'CrmLeadManagementApiController::update/scoring-bands/$1');
    $routes->post('settings/scoring-bands/(:num)', 'CrmLeadManagementApiController::update/scoring-bands/$1');

    $routes->get('settings/duplicate-rules', 'CrmLeadManagementApiController::index/duplicate-rules');
    $routes->post('settings/duplicate-rules', 'CrmLeadManagementApiController::create/duplicate-rules');
    $routes->put('settings/duplicate-rules/(:num)', 'CrmLeadManagementApiController::update/duplicate-rules/$1');
    $routes->post('settings/duplicate-rules/(:num)', 'CrmLeadManagementApiController::update/duplicate-rules/$1');
    $routes->post('settings/duplicate-rules/(:num)/disable', 'CrmLeadManagementApiController::disable/duplicate-rules/$1');

    $routes->get('settings/conversion-rules', 'CrmLeadManagementApiController::index/conversion-rules');
    $routes->post('settings/conversion-rules', 'CrmLeadManagementApiController::create/conversion-rules');
    $routes->put('settings/conversion-rules/(:num)', 'CrmLeadManagementApiController::update/conversion-rules/$1');
    $routes->post('settings/conversion-rules/(:num)', 'CrmLeadManagementApiController::update/conversion-rules/$1');

    $routes->get('settings/pipelines', 'CrmLeadManagementApiController::index/pipelines');
    $routes->post('settings/pipelines', 'CrmLeadManagementApiController::create/pipelines');
    $routes->put('settings/pipelines/(:num)', 'CrmLeadManagementApiController::update/pipelines/$1');
    $routes->post('settings/pipelines/(:num)', 'CrmLeadManagementApiController::update/pipelines/$1');
    $routes->get('pipelines', 'CrmLeadManagementApiController::pipelines');

    $routes->get('settings/mandatory-fields', 'CrmLeadManagementApiController::index/mandatory-fields');
    $routes->post('settings/mandatory-fields', 'CrmLeadManagementApiController::create/mandatory-fields');
    $routes->put('settings/mandatory-fields/(:num)', 'CrmLeadManagementApiController::update/mandatory-fields/$1');
    $routes->post('settings/mandatory-fields/(:num)', 'CrmLeadManagementApiController::update/mandatory-fields/$1');
    $routes->post('settings/mandatory-fields/(:num)/disable', 'CrmLeadManagementApiController::disable/mandatory-fields/$1');

    $routes->get('saved-views', 'CrmLeadManagementApiController::index/saved-views');
    $routes->post('saved-views', 'CrmLeadManagementApiController::create/saved-views');
    $routes->put('saved-views/(:num)', 'CrmLeadManagementApiController::update/saved-views/$1');
    $routes->post('saved-views/(:num)', 'CrmLeadManagementApiController::update/saved-views/$1');
    $routes->post('saved-views/(:num)/disable', 'CrmLeadManagementApiController::disable/saved-views/$1');

    $routes->get('saved-filters', 'CrmLeadManagementApiController::index/saved-filters');
    $routes->post('saved-filters', 'CrmLeadManagementApiController::create/saved-filters');
    $routes->put('saved-filters/(:num)', 'CrmLeadManagementApiController::update/saved-filters/$1');
    $routes->post('saved-filters/(:num)', 'CrmLeadManagementApiController::update/saved-filters/$1');

    $routes->get('field-tracking', 'CrmFieldTrackingApiController::current');
    $routes->post('field-tracking/start', 'CrmFieldTrackingApiController::start');
    $routes->post('field-tracking/stop', 'CrmFieldTrackingApiController::stop');
    $routes->post('field-tracking/ping', 'CrmFieldTrackingApiController::ping');
    $routes->get('field-tracking/alerts', 'CrmFieldTrackingApiController::alerts');
    $routes->post('field-tracking/alerts/(:num)/acknowledge', 'CrmFieldTrackingApiController::acknowledgeAlert/$1');
    $routes->post('field-tracking/alerts/(:num)/review', 'CrmFieldTrackingApiController::reviewAlert/$1');
    $routes->post('field-tracking/proof', 'CrmFieldTrackingApiController::proof');
    $routes->post('field-tracking/proofs/(:num)/delete', 'CrmFieldTrackingApiController::deleteProof/$1');
    $routes->post('field-tracking/leads', 'CrmFieldTrackingApiController::createLead');
    $routes->post('field-tracking/jobs', 'CrmFieldTrackingApiController::createJob');
    $routes->get('field-tracking/jobs/(:num)', 'CrmFieldTrackingApiController::jobShow/$1');
    $routes->post('field-tracking/jobs/(:num)/complete', 'CrmFieldTrackingApiController::completeJob/$1');
    $routes->post('field-tracking/jobs/(:num)/review', 'CrmFieldTrackingApiController::reviewJob/$1');
    $routes->get('field-tracking/claims/files/(:num)', 'CrmFieldTrackingApiController::claimFile/$1');
    $routes->post('field-tracking/claims', 'CrmFieldTrackingApiController::createClaim');
    $routes->post('field-tracking/claims/(:num)', 'CrmFieldTrackingApiController::updateClaim/$1');
    $routes->post('field-tracking/jobs/(:num)/start-travel', 'CrmFieldTrackingApiController::startTravel/$1');
    $routes->post('field-tracking/jobs/(:num)/check-in', 'CrmFieldTrackingApiController::checkIn/$1');
    $routes->get('field-tracking/places', 'CrmFieldTrackingApiController::places');
    $routes->get('field-tracking/report', 'CrmFieldTrackingApiController::report');
    $routes->get('field-tracking/sessions/(:num)', 'CrmFieldTrackingApiController::show/$1');
    $routes->get('field-tracking/proofs/(:num)/file', 'CrmFieldTrackingApiController::proofFile/$1');

    $routes->post('leads/filter', 'CrmLeadManagementApiController::filterLeads');
    $routes->post('leads/duplicates', 'CrmLeadManagementApiController::checkDuplicates');
    $routes->post('leads/(:segment)/score', 'CrmLeadManagementApiController::scoreLead/$1');
    $routes->get('leads/(:segment)/score-history', 'CrmLeadManagementApiController::scoreHistory/$1');
    $routes->get('requirements', 'CrmLeadManagementApiController::requirements');
    $routes->post('requirements', 'CrmLeadManagementApiController::saveRequirement');
    $routes->put('requirements/(:num)', 'CrmLeadManagementApiController::saveRequirement/$1');
    $routes->post('requirements/(:num)', 'CrmLeadManagementApiController::saveRequirement/$1');
};

$routes->group('api/v1/crm', ['namespace' => 'Api\\V1\\Crm'], $crmApi);
$routes->group('api/crm', ['namespace' => 'Api\\V1\\Crm'], $crmApi);
