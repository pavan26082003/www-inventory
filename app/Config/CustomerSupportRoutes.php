<?php

/**
 * Customer Support Routes
 *
 * CodeIgniter 4
 * PHP 7.4+
 */

/*
| Factor HTTP APIs are mounted at the bottom of this file, after the
| customer-support home route. Factor_Routes.php also registers GET
| customer-support as a placeholder. CodeIgniter keeps the first route,
| so the dashboard entry must be registered before that placeholder.
*/

$routes->group(
    'customer-support',
    array(
        'namespace' =>
            'Api\V1\customerSupport'
    ),
    function ($routes) {

        $routes->get('api/ui/(:any)', '\Api\V1\customerSupport\CustomerSupportUiApiController::dispatch/$1');
        $routes->get('api/products', '\Api\V1\customerSupport\Products\ProductsDataApiController::index');
        $routes->get('api/dashboard', '\Api\V1\customerSupport\Dashboard\DashboardDataApiController::index');
        $routes->get('api/tickets', '\Api\V1\customerSupport\Tickets\TicketDataApiController::index');
        $routes->get('api/tickets/(:segment)', '\Api\V1\customerSupport\Tickets\TicketDataApiController::detail/$1');
        $routes->get('api/notifications', '\Api\V1\customerSupport\NotificationsApiController::inbox');
        $routes->get('api/my-work', '\Api\V1\customerSupport\MyWork\MyWorkDataApiController::index');
        $routes->get('api/customer-companies', '\Api\V1\customerSupport\Companies\CompaniesDataApiController::index');
        $routes->get('api/customer-companies/(:num)', '\Api\V1\customerSupport\Companies\CompaniesDataApiController::show/$1');
        $routes->get('api/customers', '\Api\V1\customerSupport\Customers\CustomersDataApiController::index');
        $routes->get('api/customers/(:num)', '\Api\V1\customerSupport\Customers\CustomersDataApiController::show/$1');
        $routes->get('api/teams', '\Api\V1\customerSupport\Teams\TeamsDataApiController::index');
        $routes->get('api/teams/(:segment)/members', '\Api\V1\customerSupport\Teams\TeamsDataApiController::members/$1');
        $routes->get('api/teams/(:segment)', '\Api\V1\customerSupport\Teams\TeamsDataApiController::show/$1');
        $routes->get('api/email-templates', '\Api\V1\customerSupport\EmailTemplates\EmailTemplatesDataApiController::index');
        $routes->get('api/email-templates/new', '\Api\V1\customerSupport\EmailTemplates\EmailTemplatesDataApiController::editor/0');
        $routes->get('api/email-templates/(:num)/editor', '\Api\V1\customerSupport\EmailTemplates\EmailTemplatesDataApiController::editor/$1');
        $routes->get('api/email', '\Api\V1\customerSupport\Email\EmailDataApiController::index');
        $routes->get('api/automation', '\Api\V1\customerSupport\Automation\AutomationDataApiController::index');
        $routes->get('api/sla', '\Api\V1\customerSupport\Sla\SlaDataApiController::index');
        $routes->get('api/knowledge/articles/new', '\Api\V1\customerSupport\Knowledge\KnowledgeDataApiController::editor/0');
        $routes->get('api/knowledge/articles/(:num)/editor', '\Api\V1\customerSupport\Knowledge\KnowledgeDataApiController::editor/$1');
        $routes->get('api/knowledge/articles/(:num)/preview', '\Api\V1\customerSupport\Knowledge\KnowledgeDataApiController::preview/$1');
        $routes->get('api/knowledge', '\Api\V1\customerSupport\Knowledge\KnowledgeDataApiController::index');
        $routes->get('api/happiness', '\Api\V1\customerSupport\Csat\CsatDataApiController::index');
        $routes->get('api/analytics', '\Api\V1\customerSupport\Analytics\AnalyticsDataApiController::index');
        $routes->get('api/access-control/support-users', '\Api\V1\customerSupport\Access\AccessDataApiController::supportUsers');
        $routes->get('api/access-control/role-matrix', '\Api\V1\customerSupport\Access\AccessDataApiController::roleMatrix');
        $routes->get('api/access-control/roles-permissions', '\Api\V1\customerSupport\Access\AccessDataApiController::rolesPermissions');
        $routes->get('api/settings', '\Api\V1\customerSupport\Settings\SettingsDataApiController::show/profile');
        $routes->get('api/settings/(:segment)', '\Api\V1\customerSupport\Settings\SettingsDataApiController::show/$1');
        $routes->get('api/administration', '\Api\V1\customerSupport\Admin\AdminDataApiController::index');
        $routes->get('api/integrations', '\Api\V1\customerSupport\Integrations\IntegrationsDataApiController::index');
        $routes->get('api/integrations/(:num)', '\Api\V1\customerSupport\Integrations\IntegrationsDataApiController::detail/$1');
        $routes->get('api/portal/dashboard', '\Api\V1\customerSupport\Portal\PortalDataApiController::dashboard');
        $routes->get('api/portal/tickets/create', '\Api\V1\customerSupport\Portal\PortalDataApiController::createTicket');
        $routes->get('api/portal/tickets/(:segment)', '\Api\V1\customerSupport\Portal\PortalDataApiController::ticket/$1');
        $routes->get('api/portal/tickets', '\Api\V1\customerSupport\Portal\PortalDataApiController::tickets');
        $routes->get('api/portal/company-users', '\Api\V1\customerSupport\Portal\PortalDataApiController::companyUsers');
        $routes->get('api/portal/help/search', '\Api\V1\customerSupport\Help\HelpDataApiController::search');
        $routes->get('api/portal/help/category/(:segment)', '\Api\V1\customerSupport\Help\HelpDataApiController::category/$1');
        $routes->get('api/portal/help/section/(:segment)', '\Api\V1\customerSupport\Help\HelpDataApiController::section/$1');
        $routes->get('api/portal/help/article/(:segment)', '\Api\V1\customerSupport\Help\HelpDataApiController::article/$1');
        $routes->get('api/portal/help', '\Api\V1\customerSupport\Help\HelpDataApiController::home');
        $routes->get('api/help/public', '\Api\V1\customerSupport\Help\PublicHelpDataApiController::show');

        $routes->get('help/(:segment)', '\Api\V1\customerSupport\HelpLinksPageApiController::open/$1');
        $routes->get('help', '\App\Controllers\CustomerSupport\CustomerHelpPageController::home');
        $routes->post('help/question', '\Api\V1\customerSupport\HelpLinksPageApiController::question');
        $routes->post('help/complaint', '\Api\V1\customerSupport\HelpLinksPageApiController::complaint');
        $routes->post('help/feedback', '\Api\V1\customerSupport\HelpLinksPageApiController::feedback');

        /*
        |--------------------------------------------------------------------------
        | Home
        |--------------------------------------------------------------------------
        */

        $routes->get(
            '/',
            '\App\Controllers\CustomerSupport\DashboardController::entry'
        );

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'dashboard',
            '\App\Controllers\CustomerSupport\DashboardController::index'
        );

        $routes->get(
            'pending-setup',
            '\App\Controllers\CustomerSupport\DashboardController::pendingSetup'
        );

        $routes->get(
            'search',
            '\Api\V1\customerSupport\SupportTicketsApiController::quickSearch'
        );

        /*
        |--------------------------------------------------------------------------
        | Tickets
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'tickets',
            '\App\Controllers\CustomerSupport\TicketController::index'
        );

        $routes->post(
            'tickets/create',
            '\Api\V1\customerSupport\SupportTicketsApiController::createTicket'
        );

        $routes->get(
            'tickets/(:segment)',
            '\App\Controllers\CustomerSupport\TicketController::detail/$1'
        );

        $routes->post(
            'tickets/(:segment)/assign',
            '\Api\V1\customerSupport\SupportTicketsApiController::assignTicket/$1'
        );

        $routes->post(
            'tickets/(:segment)/auto-assign',
            '\Api\V1\customerSupport\SupportTicketsApiController::autoAssignTicket/$1'
        );

        $routes->post(
            'tickets/(:segment)/reassign',
            '\Api\V1\customerSupport\SupportTicketsApiController::reassignTicket/$1'
        );

        $routes->post(
            'tickets/(:segment)/unassign',
            '\Api\V1\customerSupport\SupportTicketsApiController::unassignTicket/$1'
        );

        $routes->post(
            'tickets/(:segment)/escalate',
            '\Api\V1\customerSupport\SupportTicketsApiController::escalateTicket/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Central Ticket Lifecycle
        |--------------------------------------------------------------------------
        */

        $routes->post(
            'tickets/(:segment)/status',
            '\Api\V1\customerSupport\SupportTicketsApiController::changeTicketStatus/$1'
        );

        $routes->post(
            'tickets/(:segment)/resolve',
            '\Api\V1\customerSupport\SupportTicketsApiController::resolveTicket/$1'
        );

        $routes->post(
            'tickets/(:segment)/close',
            '\Api\V1\customerSupport\SupportTicketsApiController::closeTicket/$1'
        );

        $routes->post(
            'tickets/(:segment)/reopen',
            '\Api\V1\customerSupport\SupportTicketsApiController::reopenTicket/$1'
        );

        $routes->post(
            'tickets/(:segment)/reply',
            '\Api\V1\customerSupport\SupportTicketsApiController::replyTicket/$1'
        );


        $routes->post(
            'tickets/(:segment)/internal-note',
            '\Api\V1\customerSupport\SupportTicketsApiController::addInternalNote/$1'
        );


        $routes->get(
            'tickets/(:segment)/attachments/(:num)/view',
            '\Api\V1\customerSupport\SupportTicketsApiController::viewTicketAttachment/$1/$2'
        );

        $routes->get(
            'tickets/(:segment)/attachments/(:num)/download',
            '\Api\V1\customerSupport\SupportTicketsApiController::downloadTicketAttachment/$1/$2'
        );


        /*
        |--------------------------------------------------------------------------
        | Customer Portal - Build 10B
        |--------------------------------------------------------------------------
        |
        | E-Factor authenticates the user. Customer Support resolves explicit
        | cs_customer_portal_identities mappings and activates the central support
        | workspace. Outside customers never receive internal Build 09 roles.
        |
        */

        $routes->get(
            'portal',
            '\App\Controllers\CustomerSupport\CustomerPortalController::index'
        );

        $routes->get(
            'portal/dashboard',
            '\App\Controllers\CustomerSupport\CustomerPortalController::dashboard'
        );

        $routes->get(
            'portal/context',
            '\Api\V1\customerSupport\PortalApiController::context'
        );

        $routes->get(
            'portal/accounts',
            '\Api\V1\customerSupport\PortalApiController::accounts'
        );

        $routes->post(
            'portal/accounts/select',
            '\Api\V1\customerSupport\PortalApiController::selectAccount'
        );

        $routes->get(
            'portal/select-account',
            '\Api\V1\customerSupport\PortalApiController::accountChooser'
        );

        $routes->post(
            'portal/select-account',
            '\Api\V1\customerSupport\PortalApiController::selectAccountPage'
        );

        $routes->get(
            'portal/company-users',
            '\App\Controllers\CustomerSupport\CustomerPortalController::companyUsers'
        );

        $routes->post(
            'portal/company-users/(:num)',
            '\Api\V1\customerSupport\PortalApiController::companyUserAction/$1'
        );

        $routes->get(
            'portal/tickets',
            '\App\Controllers\CustomerSupport\CustomerPortalController::tickets'
        );

        $routes->get(
            'portal/tickets/create',
            '\App\Controllers\CustomerSupport\CustomerPortalController::createTicketForm'
        );

        $routes->post(
            'portal/tickets/create',
            '\Api\V1\customerSupport\PortalApiController::createTicket'
        );

        $routes->get(
            'portal/tickets/(:segment)/conversation',
            '\Api\V1\customerSupport\PortalTicketsApiController::conversation/$1'
        );

        $routes->post(
            'portal/tickets/(:segment)/reply',
            '\Api\V1\customerSupport\PortalTicketsApiController::reply/$1'
        );

        $routes->post(
            'portal/tickets/(:segment)/close',
            '\Api\V1\customerSupport\PortalTicketsApiController::close/$1'
        );

        $routes->post(
            'portal/tickets/(:segment)/reopen',
            '\Api\V1\customerSupport\PortalTicketsApiController::reopen/$1'
        );

        $routes->get(
            'portal/tickets/(:segment)/attachments/(:num)/view',
            '\Api\V1\customerSupport\PortalTicketsApiController::viewAttachment/$1/$2'
        );

        $routes->get(
            'portal/tickets/(:segment)/attachments/(:num)/download',
            '\Api\V1\customerSupport\PortalTicketsApiController::downloadAttachment/$1/$2'
        );

        $routes->get(
            'portal/tickets/(:segment)',
            '\App\Controllers\CustomerSupport\CustomerPortalController::ticketDetail/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Build 14 — Customer Help Center (existing portal, public articles only)
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'portal/help',
            '\App\Controllers\CustomerSupport\HelpCenterController::index'
        );

        $routes->get(
            'portal/help/search',
            '\App\Controllers\CustomerSupport\HelpCenterController::search'
        );

        $routes->get(
            'portal/help/category/(:segment)',
            '\App\Controllers\CustomerSupport\HelpCenterController::category/$1'
        );

        $routes->get(
            'portal/help/section/(:segment)',
            '\App\Controllers\CustomerSupport\HelpCenterController::section/$1'
        );

        $routes->get(
            'portal/help/article/(:segment)',
            '\App\Controllers\CustomerSupport\HelpCenterController::article/$1'
        );

        $routes->post(
            'portal/help/article/(:segment)/feedback',
            '\Api\V1\customerSupport\HelpCenterApiController::feedback/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Email Support Channel - Build 11
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'email',
            '\App\Controllers\CustomerSupport\EmailController::index'
        );

        $routes->get(
            'email/messages/(:num)',
            '\Api\V1\customerSupport\EmailChannelsApiController::messageDetail/$1'
        );

        $routes->post(
            'email/messages/(:num)/send',
            '\Api\V1\customerSupport\EmailChannelsApiController::sendMessage/$1'
        );

        $routes->post(
            'email/mailboxes/save',
            '\Api\V1\customerSupport\EmailChannelsApiController::saveMailbox'
        );

        $routes->post(
            'email/mailboxes/connect',
            '\Api\V1\customerSupport\EmailChannelsApiController::connectMailbox'
        );

        $routes->post(
            'email/mailboxes/(:num)/connect',
            '\Api\V1\customerSupport\EmailChannelsApiController::connectMailbox/$1'
        );

        $routes->post(
            'email/mailboxes/(:num)/save',
            '\Api\V1\customerSupport\EmailChannelsApiController::saveMailbox/$1'
        );

        $routes->post(
            'email/mailboxes/(:num)/test',
            '\Api\V1\customerSupport\EmailChannelsApiController::testMailbox/$1'
        );

        $routes->post(
            'email/mailboxes/(:num)/check-new-mail',
            '\Api\V1\customerSupport\EmailChannelsApiController::checkNewMail/$1'
        );

        $routes->post(
            'email/mailboxes/(:num)/fetch',
            '\Api\V1\customerSupport\EmailChannelsApiController::fetchMailbox/$1'
        );

        $routes->post(
            'email/mailboxes/(:num)/baseline',
            '\Api\V1\customerSupport\EmailChannelsApiController::initializeBaseline/$1'
        );

        $routes->post(
            'email/mailboxes/(:num)/default',
            '\Api\V1\customerSupport\EmailChannelsApiController::setDefaultMailbox/$1'
        );

        $routes->post(
            'email/mailboxes/(:num)/deactivate',
            '\Api\V1\customerSupport\EmailChannelsApiController::deactivateMailbox/$1'
        );

        $routes->post(
            'email/mailboxes/(:num)/activate',
            '\Api\V1\customerSupport\EmailChannelsApiController::activateMailbox/$1'
        );

        $routes->post(
            'email/queue/process',
            '\Api\V1\customerSupport\EmailChannelsApiController::processQueue'
        );

        $routes->post(
            'email/test-send',
            '\Api\V1\customerSupport\EmailChannelsApiController::sendTestEmail'
        );

        $routes->get('email/templates', '\App\Controllers\CustomerSupport\EmailTemplateController::index');
        $routes->get('email/templates/new', '\App\Controllers\CustomerSupport\EmailTemplateController::create');
        $routes->get('email/templates/(:num)/edit', '\App\Controllers\CustomerSupport\EmailTemplateController::edit/$1');
        $routes->post('email/templates/save', '\Api\V1\customerSupport\EmailTemplatesApiController::save');
        $routes->post('email/templates/(:num)/duplicate', '\Api\V1\customerSupport\EmailTemplatesApiController::duplicate/$1');
        $routes->post('email/templates/(:num)/default', '\Api\V1\customerSupport\EmailTemplatesApiController::setDefault/$1');
        $routes->post('email/templates/(:num)/status', '\Api\V1\customerSupport\EmailTemplatesApiController::status/$1');
        $routes->post('email/templates/(:num)/delete', '\Api\V1\customerSupport\EmailTemplatesApiController::delete/$1');
        $routes->post('email/templates/(:num)/test-send', '\Api\V1\customerSupport\EmailTemplatesApiController::sendTest/$1');
        $routes->post('email/templates/preview', '\Api\V1\customerSupport\EmailTemplatesApiController::preview');
        $routes->post('email/templates/upload', '\Api\V1\customerSupport\EmailTemplatesApiController::upload');
        $routes->get('email/templates/assets/(:num)', '\Api\V1\customerSupport\EmailTemplatesApiController::asset/$1');
        $routes->post('email/templates/assets/(:num)/delete', '\Api\V1\customerSupport\EmailTemplatesApiController::removeAsset/$1');

        /*
        |--------------------------------------------------------------------------
        | Teams
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'teams',
            '\App\Controllers\CustomerSupport\TeamController::index'
        );

        $routes->post(
            'teams/create',
            '\Api\V1\customerSupport\TeamsApiController::createTeam'
        );

        $routes->post(
            'teams/(:segment)/update',
            '\Api\V1\customerSupport\TeamsApiController::updateTeam/$1'
        );

        $routes->post(
            'teams/(:segment)/remove',
            '\Api\V1\customerSupport\TeamsApiController::removeTeam/$1'
        );

        $routes->get(
            'teams/(:segment)/members',
            '\App\Controllers\CustomerSupport\TeamController::members/$1'
        );

        $routes->post(
            'teams/(:segment)/members/add',
            '\Api\V1\customerSupport\TeamsApiController::addTeamMember/$1'
        );

        $routes->post(
            'teams/(:segment)/members/(:segment)/update',
            '\Api\V1\customerSupport\TeamsApiController::updateTeamMember/$1/$2'
        );

        $routes->post(
            'teams/(:segment)/members/(:segment)/remove',
            '\Api\V1\customerSupport\TeamsApiController::removeTeamMember/$1/$2'
        );

        $routes->get(
            'teams/(:segment)',
            '\App\Controllers\CustomerSupport\TeamController::detail/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Products
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'products',
            '\App\Controllers\CustomerSupport\ProductController::index'
        );

        $routes->post(
            'products/create',
            '\Api\V1\customerSupport\ProductsApiController::create'
        );

        $routes->post(
            'products/enroll',
            '\Api\V1\customerSupport\ProductsApiController::enroll'
        );

        $routes->post(
            'products/sync',
            '\Api\V1\customerSupport\ProductsApiController::sync'
        );

        $routes->post(
            'products/update/(:num)',
            '\Api\V1\customerSupport\ProductsApiController::update/$1'
        );

        $routes->post(
            'products/delete/(:num)',
            '\Api\V1\customerSupport\ProductsApiController::delete/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Access Control - Build 09
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'access-control',
            '\App\Controllers\CustomerSupport\AccessControlController::index'
        );

        $routes->get(
            'access-control/support-users',
            '\App\Controllers\CustomerSupport\AccessControlController::supportUsers'
        );

        $routes->get(
            'access-control/role-matrix',
            '\App\Controllers\CustomerSupport\AccessControlController::roleMatrix'
        );

        $routes->get(
            'access-control/roles-permissions',
            '\App\Controllers\CustomerSupport\AccessControlController::rolesPermissions'
        );

        $routes->get(
            'employee-directory',
            '\App\Controllers\CustomerSupport\AccessControlController::employeeDirectory'
        );

        $routes->get(
            'api/access-control/employee-directory',
            '\Api\V1\customerSupport\Access\AccessDataApiController::employeeDirectory'
        );

        $routes->post(
            'api/access-control/employee-directory/invite',
            '\Api\V1\customerSupport\Access\AccessDataApiController::inviteEmployee'
        );

        $routes->post(
            'api/access-control/employee-directory/verify',
            '\Api\V1\customerSupport\Access\AccessDataApiController::verifyEmployee'
        );

        $routes->post(
            'api/access-control/employee-directory/resend',
            '\Api\V1\customerSupport\Access\AccessDataApiController::resendInvitation'
        );

        $routes->post(
            'api/access-control/employee-directory/refresh',
            '\Api\V1\customerSupport\Access\AccessDataApiController::refreshInvitation'
        );

        $routes->post(
            'api/access-control/employee-directory/add',
            '\Api\V1\customerSupport\Access\AccessDataApiController::addExistingEmployee'
        );

        $routes->post(
            'api/access-control/employee-directory/save',
            '\Api\V1\customerSupport\Access\AccessDataApiController::savePendingEmployee'
        );

        $routes->post(
            'api/access-control/employee-directory/update',
            '\Api\V1\customerSupport\Access\AccessDataApiController::updateDirectoryEmployee'
        );

        $routes->post(
            'api/access-control/employee-directory/delete',
            '\Api\V1\customerSupport\Access\AccessDataApiController::offboardDirectoryEmployee'
        );

        $routes->post(
            'api/access-control/employee-directory/cancel',
            '\Api\V1\customerSupport\Access\AccessDataApiController::cancelInvitation'
        );

        $routes->post(
            'api/access-control/roles-permissions/matrix',
            '\Api\V1\customerSupport\Access\AccessDataApiController::savePermissionMatrix'
        );

        $routes->post(
            'api/access-control/user-role/assign',
            '\Api\V1\customerSupport\Access\AccessDataApiController::assignLocalRole'
        );

        $routes->post(
            'api/access-control/user-role/change',
            '\Api\V1\customerSupport\Access\AccessDataApiController::changeLocalRole'
        );

        $routes->post(
            'api/access-control/user-role/remove',
            '\Api\V1\customerSupport\Access\AccessDataApiController::revokeLocalRole'
        );

        $routes->post(
            'api/access-control/roles/update',
            '\Api\V1\customerSupport\Access\AccessDataApiController::updateRole'
        );

        $routes->post(
            'api/access-control/roles/suspend',
            '\Api\V1\customerSupport\Access\AccessDataApiController::suspendRole'
        );

        $routes->post(
            'api/access-control/roles/reactivate',
            '\Api\V1\customerSupport\Access\AccessDataApiController::reactivateRole'
        );

        $routes->post(
            'api/access-control/roles/archive',
            '\Api\V1\customerSupport\Access\AccessDataApiController::archiveRole'
        );

        $routes->post(
            'api/access-control/branch-access/assign',
            '\Api\V1\customerSupport\Access\AccessDataApiController::assignBranchAccess'
        );

        $routes->post(
            'api/access-control/branch-access/remove',
            '\Api\V1\customerSupport\Access\AccessDataApiController::removeBranchAccess'
        );

        $routes->post(
            'api/access-control/organization/reconcile',
            '\Api\V1\customerSupport\Access\AccessDataApiController::reconcileOrganization'
        );

        $routes->post(
            'access-control/bootstrap-owner',
            '\Api\V1\customerSupport\AccessControlApiController::bootstrapOwner'
        );

        $routes->post(
            'access-control/assign-role',
            '\Api\V1\customerSupport\AccessControlApiController::assignRole'
        );

        $routes->post(
            'access-control/grant-access',
            '\Api\V1\customerSupport\AccessControlApiController::grantAccess'
        );

        $routes->post(
            'access-control/roles/create',
            '\Api\V1\customerSupport\AccessControlApiController::createRole'
        );

        $routes->post(
            'access-control/roles/(:num)/update',
            '\Api\V1\customerSupport\AccessControlApiController::updateRole/$1'
        );

        $routes->post(
            'access-control/roles/(:num)/delete',
            '\Api\V1\customerSupport\AccessControlApiController::deleteRole/$1'
        );

        $routes->post(
            'access-control/user-role/(:num)/remove',
            '\Api\V1\customerSupport\AccessControlApiController::removeRole/$1'
        );

        $routes->post(
            'access-control/roles/(:num)/permissions',
            '\Api\V1\customerSupport\AccessControlApiController::saveRolePermissions/$1'
        );

        $routes->post(
            'access-control/roles/(:num)/scope',
            '\Api\V1\customerSupport\AccessControlApiController::saveRoleScope/$1'
        );

        $routes->post(
            'access-control/person/(:num)/selected-teams',
            '\Api\V1\customerSupport\AccessControlApiController::saveUserTeams/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Customer Companies
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'customer-companies/page',
            '\App\Controllers\CustomerSupport\CompanyController::index'
        );

        $routes->get(
            'customer-companies/view/(:num)',
            '\App\Controllers\CustomerSupport\CompanyController::detail/$1'
        );

        $routes->get(
            'customer-companies',
            '\Api\V1\customerSupport\CompaniesApiController::index'
        );

        $routes->get(
            'customer-companies/context',
            '\Api\V1\customerSupport\CompaniesApiController::context'
        );

        $routes->get(
            'customer-companies/(:num)',
            '\Api\V1\customerSupport\CompaniesApiController::show/$1'
        );

        $routes->post(
            'customer-companies/create',
            '\Api\V1\customerSupport\CompaniesApiController::create'
        );

        $routes->post(
            'customer-companies/(:num)/update',
            '\Api\V1\customerSupport\CompaniesApiController::update/$1'
        );

        $routes->post(
            'customer-companies/(:num)/delete',
            '\Api\V1\customerSupport\CompaniesApiController::delete/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Customers
        |--------------------------------------------------------------------------
        |
        | IMPORTANT:
        |
        | /customers
        |     = HTML page
        |
        | /customers/data
        |     = JSON collection
        |
        | /customers/view/{id}
        |     = HTML detail page
        |
        | /customers/{id}
        |     = JSON detail
        |
        */

        $routes->get(
            'customers',
            '\App\Controllers\CustomerSupport\CustomerController::index'
        );

        $routes->get(
            'customers/data',
            '\Api\V1\customerSupport\CustomersApiController::data'
        );

        $routes->get(
            'customers/context',
            '\Api\V1\customerSupport\CustomersApiController::context'
        );

        $routes->get(
            'customers/view/(:num)',
            '\App\Controllers\CustomerSupport\CustomerController::detail/$1'
        );

        $routes->post(
            'customers/(:num)/portal-access',
            '\Api\V1\customerSupport\CustomersApiController::savePortalAccess/$1'
        );

        $routes->post(
            'customers/(:num)/portal-identities/link',
            '\Api\V1\customerSupport\CustomersApiController::linkPortalIdentity/$1'
        );

        $routes->post(
            'customers/(:num)/portal-identities/(:num)/deactivate',
            '\Api\V1\customerSupport\CustomersApiController::deactivatePortalIdentity/$1/$2'
        );

        $routes->get(
            'customers/(:num)',
            '\Api\V1\customerSupport\CustomersApiController::show/$1'
        );

        $routes->post(
            'customers/create',
            '\Api\V1\customerSupport\CustomersApiController::create'
        );

        $routes->post(
            'customers/(:num)/update',
            '\Api\V1\customerSupport\CustomersApiController::update/$1'
        );

        $routes->post(
            'customers/(:num)/delete',
            '\Api\V1\customerSupport\CustomersApiController::delete/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Build 12 — Automation / Macros / Saved Views
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'automation',
            '\App\Controllers\CustomerSupport\AutomationController::index'
        );

        $routes->post(
            'automation/rules/save',
            '\Api\V1\customerSupport\AutomationApiController::saveRule'
        );

        $routes->post(
            'automation/rules/(:num)/delete',
            '\Api\V1\customerSupport\AutomationApiController::deleteRule/$1'
        );

        $routes->post(
            'automation/rules/(:num)/toggle',
            '\Api\V1\customerSupport\AutomationApiController::toggleRule/$1'
        );

        $routes->post(
            'automation/rules/(:num)/duplicate',
            '\Api\V1\customerSupport\AutomationApiController::duplicateRule/$1'
        );

        $routes->post(
            'automation/rules/(:num)/preview',
            '\Api\V1\customerSupport\AutomationApiController::previewRule/$1'
        );

        $routes->post(
            'automation/macros/save',
            '\Api\V1\customerSupport\AutomationApiController::saveMacro'
        );

        $routes->post(
            'automation/macros/(:num)/delete',
            '\Api\V1\customerSupport\AutomationApiController::deleteMacro/$1'
        );

        $routes->post(
            'automation/worker/run',
            '\Api\V1\customerSupport\AutomationApiController::runWorker'
        );

        $routes->post(
            'tickets/(:segment)/macros/apply',
            '\Api\V1\customerSupport\AutomationApiController::applyMacro/$1'
        );

        $routes->post(
            'tickets/views/save',
            '\Api\V1\customerSupport\AutomationApiController::saveView'
        );

        $routes->post(
            'tickets/views/(:num)/delete',
            '\Api\V1\customerSupport\AutomationApiController::deleteView/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Build 13 — Advanced SLA & Escalation Management
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'sla',
            '\App\Controllers\CustomerSupport\SlaController::index'
        );

        $routes->post(
            'sla/policies/save',
            '\Api\V1\customerSupport\SlaApiController::savePolicy'
        );

        $routes->post(
            'sla/policies/(:num)/delete',
            '\Api\V1\customerSupport\SlaApiController::deletePolicy/$1'
        );

        $routes->post(
            'sla/calendars/save',
            '\Api\V1\customerSupport\SlaApiController::saveCalendar'
        );

        $routes->post(
            'sla/calendars/(:num)/delete',
            '\Api\V1\customerSupport\SlaApiController::deleteCalendar/$1'
        );

        $routes->post(
            'sla/holidays/save',
            '\Api\V1\customerSupport\SlaApiController::saveHoliday'
        );

        $routes->post(
            'sla/holidays/(:num)/delete',
            '\Api\V1\customerSupport\SlaApiController::deleteHoliday/$1'
        );

        $routes->post(
            'sla/closures/save',
            '\Api\V1\customerSupport\SlaApiController::saveClosure'
        );

        $routes->post(
            'sla/closures/(:num)/delete',
            '\Api\V1\customerSupport\SlaApiController::deleteClosure/$1'
        );

        $routes->post(
            'sla/pause-rules/save',
            '\Api\V1\customerSupport\SlaApiController::savePauseRule'
        );

        $routes->post(
            'sla/pause-rules/(:num)/delete',
            '\Api\V1\customerSupport\SlaApiController::deletePauseRule/$1'
        );

        $routes->post(
            'sla/escalations/save',
            '\Api\V1\customerSupport\SlaApiController::saveEscalation'
        );

        $routes->post(
            'sla/escalations/(:num)/delete',
            '\Api\V1\customerSupport\SlaApiController::deleteEscalation/$1'
        );

        $routes->post(
            'sla/worker/run',
            '\Api\V1\customerSupport\SlaApiController::runWorker'
        );

        $routes->post(
            'tickets/(:segment)/sla/recalculate',
            '\Api\V1\customerSupport\SlaApiController::recalculateTicket/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Build 14 — Knowledge Base (internal)
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'knowledge',
            '\App\Controllers\CustomerSupport\KnowledgeBaseController::index'
        );

        $routes->get(
            'knowledge/search',
            '\Api\V1\customerSupport\KnowledgeBaseApiController::searchJson'
        );

        $routes->get(
            'knowledge/articles/create',
            '\App\Controllers\CustomerSupport\KnowledgeBaseController::create'
        );

        $routes->post(
            'knowledge/articles/save',
            '\Api\V1\customerSupport\KnowledgeBaseApiController::saveArticle'
        );

        $routes->get(
            'knowledge/articles/(:num)/edit',
            '\App\Controllers\CustomerSupport\KnowledgeBaseController::edit/$1'
        );

        $routes->get(
            'knowledge/articles/(:num)/preview',
            '\App\Controllers\CustomerSupport\KnowledgeBaseController::preview/$1'
        );

        $routes->post(
            'knowledge/articles/(:num)/submit-review',
            '\Api\V1\customerSupport\KnowledgeBaseApiController::submitForReview/$1'
        );

        $routes->post(
            'knowledge/articles/(:num)/publish',
            '\Api\V1\customerSupport\KnowledgeBaseApiController::publishArticle/$1'
        );

        $routes->post(
            'knowledge/articles/(:num)/archive',
            '\Api\V1\customerSupport\KnowledgeBaseApiController::archiveArticle/$1'
        );

        $routes->post(
            'knowledge/articles/(:num)/return-draft',
            '\Api\V1\customerSupport\KnowledgeBaseApiController::returnToDraft/$1'
        );

        $routes->post(
            'tickets/(:segment)/knowledge/insert',
            '\Api\V1\customerSupport\KnowledgeBaseApiController::insertIntoTicket/$1'
        );

        $routes->post(
            'knowledge/categories/save',
            '\Api\V1\customerSupport\KnowledgeBaseApiController::saveCategory'
        );

        $routes->post(
            'knowledge/categories/(:num)/status',
            '\Api\V1\customerSupport\KnowledgeBaseApiController::setCategoryStatus/$1'
        );

        $routes->post(
            'knowledge/sections/save',
            '\Api\V1\customerSupport\KnowledgeBaseApiController::saveSection'
        );

        $routes->post(
            'knowledge/sections/(:num)/status',
            '\Api\V1\customerSupport\KnowledgeBaseApiController::setSectionStatus/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Build 15 — CSAT / Customer Happiness
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'happiness',
            '\App\Controllers\CustomerSupport\CsatController::index'
        );

        $routes->post(
            'happiness/settings',
            '\Api\V1\customerSupport\CsatApiController::saveSettings'
        );

        $routes->post(
            'happiness/follow-up',
            '\Api\V1\customerSupport\CsatApiController::saveFollowUp'
        );

        $routes->post(
            'happiness/worker/run',
            '\Api\V1\customerSupport\CsatApiController::runWorker'
        );

        $routes->get(
            'csat/(:segment)',
            '\Api\V1\customerSupport\CsatSurveyApiController::show/$1'
        );

        $routes->post(
            'csat/(:segment)',
            '\Api\V1\customerSupport\CsatSurveyApiController::submit/$1'
        );

        $routes->post(
            'portal/tickets/(:segment)/csat',
            '\Api\V1\customerSupport\PortalApiController::submitCsat/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Build 16 — Analytics & Reports (internal only)
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'analytics',
            '\App\Controllers\CustomerSupport\AnalyticsController::index'
        );

        $routes->get(
            'analytics/export',
            '\Api\V1\customerSupport\AnalyticsApiController::export'
        );

        $routes->post(
            'analytics/reports/save',
            '\Api\V1\customerSupport\AnalyticsApiController::saveReport'
        );

        $routes->post(
            'analytics/reports/(:num)/delete',
            '\Api\V1\customerSupport\AnalyticsApiController::deleteReport/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Build 17 — Notifications & Agent Productivity
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'my-work',
            '\App\Controllers\CustomerSupport\MyWorkController::index'
        );

        $routes->get(
            'notifications',
            '\App\Controllers\CustomerSupport\NotificationsController::index'
        );

        $routes->get(
            'notifications/unread',
            '\Api\V1\customerSupport\NotificationsApiController::unread'
        );

        $routes->get(
            'notifications/preferences',
            '\Api\V1\customerSupport\NotificationsApiController::preferences'
        );

        $routes->post(
            'notifications/preferences',
            '\Api\V1\customerSupport\NotificationsApiController::savePreferences'
        );

        $routes->get(
            'notifications/audit',
            '\Api\V1\customerSupport\NotificationsApiController::audit'
        );

        $routes->get(
            'notifications/mentions/search',
            '\Api\V1\customerSupport\NotificationsApiController::mentionSearch'
        );

        $routes->post(
            'notifications/read-all',
            '\Api\V1\customerSupport\NotificationsApiController::markAllRead'
        );

        $routes->get(
            'notifications/(:num)/open',
            '\Api\V1\customerSupport\NotificationsApiController::markRead/$1'
        );

        $routes->post(
            'notifications/(:num)/unread',
            '\Api\V1\customerSupport\NotificationsApiController::markUnread/$1'
        );

        $routes->post(
            'notifications/favorites',
            '\Api\V1\customerSupport\NotificationsApiController::toggleFavorite'
        );

        $routes->post(
            'tickets/(:segment)/follow',
            '\Api\V1\customerSupport\NotificationsApiController::follow/$1'
        );

        $routes->post(
            'tickets/(:segment)/unfollow',
            '\Api\V1\customerSupport\NotificationsApiController::unfollow/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Build 18 — Integrations admin (internal UI)
        |--------------------------------------------------------------------------
        */

        $routes->get(
            'integrations',
            '\App\Controllers\CustomerSupport\IntegrationController::index'
        );

        $routes->get(
            'integrations/module-mapping',
            '\App\Controllers\CustomerSupport\IntegrationController::moduleMapping'
        );

        $routes->get(
            'integrations/recent-requests',
            '\App\Controllers\CustomerSupport\IntegrationController::recentRequests'
        );

        $routes->get(
            'integrations/legacy',
            '\App\Controllers\CustomerSupport\IntegrationController::legacy'
        );

        $routes->post(
            'integrations/create',
            '\Api\V1\customerSupport\IntegrationAdminApiController::create'
        );

        $routes->post(
            'integrations/(:num)/update',
            '\Api\V1\customerSupport\IntegrationAdminApiController::update/$1'
        );

        $routes->post(
            'integrations/(:num)/disable',
            '\Api\V1\customerSupport\IntegrationAdminApiController::disable/$1'
        );

        $routes->post(
            'integrations/(:num)/enable',
            '\Api\V1\customerSupport\IntegrationAdminApiController::enable/$1'
        );

        $routes->post(
            'integrations/(:num)/rotate',
            '\Api\V1\customerSupport\IntegrationAdminApiController::rotate/$1'
        );

        $routes->get(
            'integrations/(:num)/test-connection',
            '\Api\V1\customerSupport\IntegrationAdminApiController::testConnection/$1'
        );

        $routes->get(
            'integrations/(:num)/instructions',
            '\Api\V1\customerSupport\IntegrationAdminApiController::instructions/$1'
        );

        $routes->get(
            'integrations/(:num)/request-logs',
            '\Api\V1\customerSupport\IntegrationAdminApiController::requestLogs/$1'
        );

        $routes->post(
            'integrations/product-mappings',
            '\Api\V1\customerSupport\IntegrationAdminApiController::saveProductMapping'
        );

        $routes->post(
            'integrations/product-mappings/(:num)/disable',
            '\Api\V1\customerSupport\IntegrationAdminApiController::disableProductMapping/$1'
        );

        /*
        |--------------------------------------------------------------------------
        | Build 19 — Administration
        |--------------------------------------------------------------------------
        */

        $routes->get('settings', '\App\Controllers\CustomerSupport\SettingsController::index');
        $routes->get('settings/avatar', '\Api\V1\customerSupport\SettingsApiController::avatar');
        $routes->post('settings/preference', '\Api\V1\customerSupport\SettingsApiController::savePreference');
        $routes->post('settings/profile-picture', '\Api\V1\customerSupport\SettingsApiController::uploadAvatar');
        $routes->post('settings/profile-picture/remove', '\Api\V1\customerSupport\SettingsApiController::removeAvatar');
        $routes->get('settings/(:segment)', '\App\Controllers\CustomerSupport\SettingsController::show/$1');
        $routes->post('settings/(:segment)', '\Api\V1\customerSupport\SettingsApiController::save/$1');

        $routes->get(
            'administration',
            '\App\Controllers\CustomerSupport\AdministrationController::index'
        );

        $routes->post(
            'administration/save',
            '\Api\V1\customerSupport\AdminApiController::save'
        );

        $routes->post(
            'administration/run-worker',
            '\Api\V1\customerSupport\AdminApiController::runWorker'
        );

        $routes->post(
            'administration/test-email',
            '\Api\V1\customerSupport\AdminApiController::sendTestEmail'
        );

        $routes->post(
            'administration/retention-preview',
            '\Api\V1\customerSupport\AdminApiController::retentionPreview'
        );

        $routes->post(
            'administration/retention-run',
            '\Api\V1\customerSupport\AdminApiController::retentionRun'
        );
    }
);

        /*
        |--------------------------------------------------------------------------
        | Canonical Customer Support V1 API
        | Files: API/V1/customerSupport
        | Public URL: /api/v1/customer-support
        |--------------------------------------------------------------------------
        */

        $customerSupportApi = function ($routes) {
            $routes->get('metadata/priorities', 'MetadataApiController::priorities');
            $routes->get('metadata/products', 'MetadataApiController::products');
            $routes->get('metadata/categories', 'MetadataApiController::categories');
            $routes->get('metadata/statuses', 'MetadataApiController::statuses');
            $routes->get('metadata', 'MetadataApiController::index');

            $routes->get('tickets', 'TicketsApiController::index');
            $routes->post('tickets', 'TicketsApiController::create');
            $routes->get('tickets/(:segment)/summary', 'TicketsApiController::summary/$1');
            $routes->get('tickets/(:segment)/conversation', 'TicketsApiController::conversation/$1');
            $routes->get('tickets/(:segment)/activity', 'TicketsApiController::activity/$1');
            $routes->post('tickets/(:segment)/replies', 'TicketsApiController::reply/$1');
            $routes->post('tickets/(:segment)/attachments', 'TicketsApiController::attach/$1');
            $routes->post('tickets/(:segment)/internal-notes', 'TicketsApiController::internalNote/$1');
            $routes->get('tickets/(:segment)', 'TicketsApiController::show/$1');
            $routes->get(
                'integrations/(:segment)/(:segment)/(:segment)/tickets',
                'IntegrationsApiController::tickets/$1/$2/$3'
            );
            $routes->post('help-links', 'HelpLinksApiController::issue');
            $routes->post('help-links/revoke', 'HelpLinksApiController::revoke');
        };

        $routes->group(
            'api/v1/customer-support',
            array('namespace' => 'Api\V1\customerSupport'),
            $customerSupportApi
        );

        /*
        | Filesystem-style alias matching API/V1/customerSupport.
        | Same $customerSupportApi closure — NOT a second implementation.
        | Classification: C legacy alias. Retain until access logs prove zero callers.
        | Canonical base for new clients: /api/v1/customer-support
        */
        $routes->group(
            'API/V1/customerSupport',
            array('namespace' => 'Api\V1\customerSupport'),
            $customerSupportApi
        );

        /*
        | Deprecated compatibility URL (no second folder / no duplicate controllers).
        | Classification: C legacy alias. Do not document for new integrations.
        | Retire only after cs_integration_requests + app grep show no active consumers.
        */
        $routes->group(
            'api/v1/customer-service',
            array('namespace' => 'Api\V1\customerSupport'),
            $customerSupportApi
        );

/*
| Mount Factor identity, membership, module-access, and ownership routes
| after the Customer Support home route. The placeholder GET customer-support
| is then ignored because DashboardController::entry already owns that path.
*/
if (isset($routes) && is_file(APPPATH . 'Config/Factor_Routes.php')) {
    require_once APPPATH . 'Config/Factor_Routes.php';
}