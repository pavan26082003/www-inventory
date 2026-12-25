<?php

$page = isset($page)
    ? (string) $page
    : 'dashboard';

$pageTitle = isset($pageTitle)
    ? (string) $pageTitle
    : 'Dashboard';

/*
|--------------------------------------------------------------------------
| Page key aliases (URL path → shell page id)
|--------------------------------------------------------------------------
|
| Controllers must pass hyphenated page ids. Normalize slash-form keys so
| they never fall through the allowlist and silently render Dashboard.
|
*/
$pageAliases = array(
    'integrations/module-mapping' => 'integrations-module-mapping',
    'integrations/recent-requests' => 'integrations-recent-requests',
    'integrations/legacy' => 'integrations-legacy'
);

if (isset($pageAliases[$page])) {
    $page = $pageAliases[$page];
}


/*
|--------------------------------------------------------------------------
| Customer Support Base URL
|--------------------------------------------------------------------------
*/

$customerSupportBaseUrl =
    site_url(
        'customer-support'
    );


/*
|--------------------------------------------------------------------------
| Active Navigation Helper
|--------------------------------------------------------------------------
|
| Capture $page by reference so allowlist / alias normalization is visible
| to sidebar active-state checks.
|
*/

$isActive =
    function ($pages) use (&$page) {

        if (!is_array($pages)) {

            $pages =
                array($pages);
        }

        return in_array(
            $page,
            $pages,
            true
        )
            ? 'active'
            : '';
    };


/*
|--------------------------------------------------------------------------
| Build 09 Navigation Authorization
|--------------------------------------------------------------------------
*/

if (
    !isset($authorization)
    || !is_array($authorization)
) {
    try {
        $authorization =
            (new \App\Services\CustomerSupport\AuthorizationService())
                ->getUiContext();
    } catch (\Throwable $e) {
        $authorization =
            array(
                'compatibility_mode' => true,
                'permissions' => array('__all__' => true)
            );
    }
}

$navigationPermissions =
    isset($authorization['permissions'])
    && is_array($authorization['permissions'])
        ? $authorization['permissions']
        : array('__all__' => true);

$navigationAll =
    !empty($authorization['compatibility_mode'])
    || !empty($navigationPermissions['__all__']);

$canNav =
    function ($permissionKey) use (
        $navigationAll,
        $navigationPermissions
    ) {
        return $navigationAll
            || !empty(
                $navigationPermissions[
                    $permissionKey
                ]
            );
    };


/*
|--------------------------------------------------------------------------
| Allowed Customer Support Pages
|--------------------------------------------------------------------------
*/

$allowedPages =
    array(
        'dashboard',
        'tickets',
        'ticket-detail',
        'customers',
        'customer-detail',
        'customer-companies',
        'customer-company-detail',
        'teams',
        'team-detail',
        'team-members',
        'products',
        'product-detail',
        'email-channel',
        'email-templates',
        'email-template-editor',
        'access-control',
        'employee-directory',
        'roles-permissions',
        'automation',
        'sla-management',
        'knowledge-base',
        'knowledge-article-edit',
        'knowledge-article-preview',
        'csat',
        'analytics',
        'notifications',
        'notification-audit',
        'my-work',
        'integrations',
        'integrations-module-mapping',
        'integrations-recent-requests',
        'integrations-legacy',
        'page-unavailable',
        'administration',
        'settings'
    );


/*
| Unknown page ids must not silently become Dashboard. That hid missing
| routes and authorization mistakes behind the Dashboard UI while the
| browser URL stayed on the requested path.
*/
$csUnknownPage = false;
if (
    !in_array(
        $page,
        $allowedPages,
        true
    )
) {
    $csUnknownPage = true;
    $pageTitle = 'Page unavailable';
}


/*
|--------------------------------------------------------------------------
| Page Data Contract
|--------------------------------------------------------------------------
|
| Every variable supplied by a controller that may be required by one of
| the Customer Support child views is explicitly forwarded here.
|
| This prevents the problem we had where:
|
| Controller
|    -> index.php
|    -> ticket-detail.php
|
| lost teams, teamMembers, assignment, assignmentRules and history.
|
*/

$sourceData =
    get_defined_vars();


$pageData =
    array();


$pageDataKeys =
    array(
        'csJsonEndpoint',
        'dashboard',

        'tickets',
        'ticketListQuery',
        'ticketListMeta',
        'ticketStatusCounts',
        'ticketFilters',
        'ticketCreateOptions',
        'ticketSetupReady',
        'ticketAttachmentPolicy',
        'escalationContext',
        'ticketIntegrations',

        'ticket',
        'teams',
        'teamMembers',
        'assignmentRules',
        'assignment',
        'assignmentHistory',
        'lifecycle',
        'authorization',
        'accessControl',

        'customers',
        'customer',
        'portalAccess',

        'companies',
        'company',
        'companyCustomerCounts',
        'companyBrandLabels',
        'companyCustomers',
        'companyPortalSummary',
        'companyBranches',

        'teamFilters',
        'team',
        'members',
        'memberRoles',
        'memberStatuses',
        'skillOptions',
        'availableMemberUsers',

        'products',
        'erpSync',
        'product',

        'ready',
        'mailboxes',
        'configuredMailbox',
        'configurationError',
        'mailConfigSource',
        'emailStats',
        'emailMessages',
        'emailActivity',
        'emailProducts',
        'emailTeams',
        'testRecipients',
        'imapAvailable',
        'mailTransportAvailable',
        'credentialEncryptionReady',
        'providerPresets',
        'emailTemplateStudio',
        'emailWorker',
        'new_mail_check',
        'manage_mailbox_id',

        'automationTab',
        'automationRules',
        'automationRuns',
        'automationEvents',
        'automationFields',
        'automationOperators',
        'automationActionTypes',
        'macros',
        'savedViews',
        'automationTeams',
        'automationCatalog',
        'automationRuleDetails',
        'applicableMacros',
        'kbReady',
        'kbTab',
        'kbPermissions',
        'kbFilters',
        'kbArticles',
        'kbCategories',
        'kbSections',
        'kbCategoryCounts',
        'kbSectionCounts',
        'kbProducts',
        'kbAuthors',
        'kbOverview',
        'kbOverviewLists',
        'kbAnalytics',
        'kbStatuses',
        'kbVisibilities',
        'kbArticle',
        'kbArticleTagsText',
        'kbArticleProductIds',
        'kbArticleRelatedIds',
        'kbArticleRelated',
        'kbVersions',
        'kbVersion',
        'kbSectionsByCategory',
        'kbPickerArticles',
        'kbHelpCenterUrl',
        'kbArticleTags',
        'kbArticleProducts',
        'kbPreviewTicket',
        'kbCanShare',
        'kbSuggestions',
        'kbCanUse',

        'csatReady',
        'csatTab',
        'csatSettings',
        'csatFilters',
        'csatOverview',
        'csatFeedback',
        'csatReports',
        'csatProducts',
        'csatTeams',
        'csatCustomers',
        'csatCompanies',
        'csatBranches',
        'csatTriggerRules',
        'csatCanManage',
        'csatCanReport',
        'csatCanFollowUp',
        'csatTicket',

        'analyticsReady',
        'analyticsTab',
        'analyticsTabs',
        'analyticsFilters',
        'analyticsOptions',
        'analyticsModules',
        'analyticsOverview',
        'analyticsTickets',
        'analyticsAgents',
        'analyticsTeams',
        'analyticsSla',
        'analyticsCsat',
        'analyticsCustomers',
        'analyticsProducts',
        'analyticsKnowledge',
        'analyticsAutomation',
        'analyticsChannels',
        'analyticsCustom',
        'analyticsDefinitions',
        'analyticsCanExport',
        'analyticsCanCustom',
        'analyticsCanAdmin',

        'slaReady',
        'slaTab',
        'slaPolicies',
        'slaPolicyScopeLabels',
        'slaCalendars',
        'slaCalendarDetails',
        'slaPauseRules',
        'slaEscalationRules',
        'slaOverview',
        'slaReports',
        'slaMetrics',
        'slaScopeTypes',
        'slaStates',
        'slaTriggerStates',
        'slaActionTypes',
        'slaTicketStatuses',
        'slaTimeZones',
        'slaProducts',
        'slaTeams',
        'slaCustomers',
        'slaCompanies',
        'slaCanManage',
        'slaCanManageEscalation',
        'slaCanReport',

        'notifications',
        'notificationTab',
        'notificationQuery',
        'notificationUnread',
        'notificationCanAdmin',
        'notificationCatalog',
        'notificationPrefs',
        'notificationDeliveries',
        'notificationAuditFilters',
        'notificationReturnTo',
        'adminSection',
        'adminSections',
        'canManageSettings',
        'canRunMaintenance',
        'canManageRetention',
        'portalSettings',
        'featureSettings',
        'retentionSettings',
        'workerSettings',
        'adminHealth',
        'adminDashboard',
        'adminModules',
        'adminWorkers',
        'adminWorkerHistory',
        'adminAudit',
        'adminTeams',
        'retentionPreview',
        'integrationClients',
        'settingsSection',
        'settingsAttachmentPolicy',
        'settingsPersonal',
        'settingsWorkspace',
        'settingsTeams',
        'settingsSavedViews',
        'settingsCsat',
        'settingsNotifications',
        'settingsNotificationPrefs',
        'settingsCanWorkspace',
        'settingsCanManageWorkspace',
        'settingsCanCsat',
        'settingsCanRetention',
        'settingsCanNotify',
        'settingsPerson',
        'settingsIdentity',
        'settingsReturnTo',
        'workspace',
        'workspacePerson',
        'isFollowing',

        'brand_id',

        'customer_support_success',
        'customer_support_error',
        'test_to_email',
        'test_subject'
    );


foreach (
    $pageDataKeys
    as $key
) {

    if (
        array_key_exists(
            $key,
            $sourceData
        )
    ) {

        $pageData[$key] =
            $sourceData[$key];
    }
}


$pageView =
    $csUnknownPage
        ? 'CustomerSupport/pages/page-unavailable'
        : ('CustomerSupport/pages/' . $page);


/*
|--------------------------------------------------------------------------
| Presentation Layer: Inline SVG Icon Set
|--------------------------------------------------------------------------
|
| UI only. No business logic, no data access. Every icon is a stroked
| 24x24 path set that inherits currentColor so it can be themed by CSS.
|
*/

$csIconPaths = array(

    'logo' =>
        '<path d="M4.5 13.2v-1.1a7.5 7.5 0 0 1 15 0v1.1"/>'
        . '<rect x="2.5" y="12.8" width="4.2" height="6.4" rx="2.1"/>'
        . '<rect x="17.3" y="12.8" width="4.2" height="6.4" rx="2.1"/>'
        . '<path d="M19.4 19.2v.5a2.6 2.6 0 0 1-2.6 2.6H13.2"/>',

    'dashboard' =>
        '<rect x="3.5" y="3.5" width="7" height="7" rx="2"/>'
        . '<rect x="13.5" y="3.5" width="7" height="7" rx="2"/>'
        . '<rect x="3.5" y="13.5" width="7" height="7" rx="2"/>'
        . '<rect x="13.5" y="13.5" width="7" height="7" rx="2"/>',

    'tickets' =>
        '<path d="M3 8.6V6.5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2.1a2.4 2.4 0 0 0 0 6.8v2.1a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2.1a2.4 2.4 0 0 0 0-6.8Z"/>'
        . '<path d="M9.5 9v6"/>',

    'briefcase' =>
        '<rect x="3" y="7" width="18" height="13" rx="2"/>'
        . '<path d="M8 7V5.5A1.5 1.5 0 0 1 9.5 4h5A1.5 1.5 0 0 1 16 5.5V7"/>'
        . '<path d="M3 12h18"/>',

    'customers' =>
        '<circle cx="12" cy="7.5" r="3.6"/>'
        . '<path d="M4.8 20.5v-.9a5 5 0 0 1 5-5h4.4a5 5 0 0 1 5 5v.9"/>',

    'companies' =>
        '<path d="M4 20.5V6a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v14.5"/>'
        . '<path d="M14 10.5h4a2 2 0 0 1 2 2v8"/>'
        . '<path d="M3 20.5h18"/>'
        . '<path d="M8 8h2M8 12h2M8 16h2"/>',

    'teams' =>
        '<circle cx="9.5" cy="8" r="3.2"/>'
        . '<path d="M3.5 20v-.8a4.4 4.4 0 0 1 4.4-4.4h3.2a4.4 4.4 0 0 1 4.4 4.4v.8"/>'
        . '<path d="M16.2 5.2a3.2 3.2 0 0 1 0 5.9"/>'
        . '<path d="M20.5 20v-.8a4.4 4.4 0 0 0-2.8-4.1"/>',

    'email' =>
        '<rect x="3" y="5" width="18" height="14" rx="2.6"/>'
        . '<path d="m4 7.6 6.9 5a2 2 0 0 0 2.2 0l6.9-5"/>',

    'automation' =>
        '<path d="M12 8V5.2"/>'
        . '<circle cx="12" cy="4" r="1" fill="currentColor" stroke="none"/>'
        . '<rect x="6" y="8" width="12" height="10" rx="2"/>'
        . '<path d="M9.2 12.2h.1M14.8 12.2h.1"/>'
        . '<path d="M9.2 15.4h5.6"/>',

    'plug' =>
        '<path d="M9 2.8v5.2M15 2.8v5.2"/>'
        . '<path d="M7.2 8h9.6v4.2a4.8 4.8 0 0 1-9.6 0V8Z"/>'
        . '<path d="M12 17v4"/>',

    'sla' =>
        '<circle cx="12" cy="12" r="8.6"/>'
        . '<path d="M12 7.4V12l3.1 2"/>',

    'knowledge' =>
        '<path d="M4.4 5.2h6.2c.7 0 1.4.3 1.9.8L12 6.6l-.5-.6c-.5-.5-1.2-.8-1.9-.8H4.4v14.2h6.2c.7 0 1.4.3 1.9.8l.5.6"/>'
        . '<path d="M19.6 5.2h-6.2c-.7 0-1.4.3-1.9.8L12 6.6l.5-.6c.5-.5 1.2-.8 1.9-.8h6.2v14.2h-6.2c-.7 0-1.4.3-1.9.8L12 21"/>',

    'happiness' =>
        '<circle cx="12" cy="12" r="8.6"/>'
        . '<path d="M8.4 10.1h.1M15.6 10.1h.1"/>'
        . '<path d="M8.6 14.4c1 1.4 2.2 2.1 3.4 2.1s2.4-.7 3.4-2.1"/>',

    'analytics' =>
        '<path d="M4.2 19.2V9.4"/>'
        . '<path d="M10 19.2V4.8"/>'
        . '<path d="M15.8 19.2v-7.2"/>'
        . '<path d="M21.4 19.2V8"/>',

    'products' =>
        '<path d="m12 3.2 8 4.3v9l-8 4.3-8-4.3v-9l8-4.3Z"/>'
        . '<path d="m4.3 7.7 7.7 4.2 7.7-4.2"/>'
        . '<path d="M12 11.9v9.9"/>',

    'shield' =>
        '<path d="M12 3.2 5.2 6v6.1c0 4.1 2.9 7.7 6.8 8.7 3.9-1 6.8-4.6 6.8-8.7V6L12 3.2Z"/>'
        . '<path d="m9.2 12.1 2 2 3.6-3.9"/>',

    'sliders' =>
        '<path d="M4 7.5h8.4M17 7.5h3"/>'
        . '<path d="M4 16.5h3.4M12 16.5h8"/>'
        . '<circle cx="14.7" cy="7.5" r="2.4"/>'
        . '<circle cx="9.7" cy="16.5" r="2.4"/>',

    'settings' =>
        '<path d="M12.2 2.4h-.4a1.8 1.8 0 0 0-1.8 1.8v.2a1.8 1.8 0 0 1-.9 1.6l-.4.2a1.8 1.8 0 0 1-1.8 0l-.2-.1a1.8 1.8 0 0 0-2.5.7l-.2.3a1.8 1.8 0 0 0 .7 2.5l.1.1a1.8 1.8 0 0 1 .9 1.6v.4a1.8 1.8 0 0 1-.9 1.6l-.1.1a1.8 1.8 0 0 0-.7 2.5l.2.3a1.8 1.8 0 0 0 2.5.7l.2-.1a1.8 1.8 0 0 1 1.8 0l.4.2a1.8 1.8 0 0 1 .9 1.6v.2a1.8 1.8 0 0 0 1.8 1.8h.4a1.8 1.8 0 0 0 1.8-1.8v-.2a1.8 1.8 0 0 1 .9-1.6l.4-.2a1.8 1.8 0 0 1 1.8 0l.2.1a1.8 1.8 0 0 0 2.5-.7l.2-.3a1.8 1.8 0 0 0-.7-2.5l-.1-.1a1.8 1.8 0 0 1-.9-1.6v-.4a1.8 1.8 0 0 1 .9-1.6l.1-.1a1.8 1.8 0 0 0 .7-2.5l-.2-.3a1.8 1.8 0 0 0-2.5-.7l-.2.1a1.8 1.8 0 0 1-1.8 0l-.4-.2a1.8 1.8 0 0 1-.9-1.6v-.2a1.8 1.8 0 0 0-1.8-1.8Z"/>'
        . '<circle cx="12" cy="12" r="2.6"/>',

    'search' =>
        '<circle cx="11" cy="11" r="6.6"/>'
        . '<path d="m16 16 4.6 4.6"/>',

    'bell' =>
        '<path d="M18 15.6V11a6 6 0 1 0-12 0v4.6L4.4 18h15.2L18 15.6Z"/>'
        . '<path d="M9.8 21a2.6 2.6 0 0 0 4.4 0"/>',

    'menu' =>
        '<path d="M4 7h16M4 12h16M4 17h16"/>',

    'sidebar' =>
        '<rect x="3.5" y="4.2" width="17" height="15.6" rx="2.4"/>'
        . '<path d="M9.2 4.2v15.6"/>',

    'sun' =>
        '<circle cx="12" cy="12" r="3.6"/>'
        . '<path d="M12 3.2v1.8M12 19v1.8M4.8 12H3M21 12h-1.8M6.2 6.2l1.3 1.3M16.5 16.5l1.3 1.3M17.8 6.2 16.5 7.5M7.5 16.5 6.2 17.8"/>',

    'moon' =>
        '<path d="M16.8 13.6A6.4 6.4 0 0 1 10.2 5.4 7 7 0 1 0 18.4 15a6.2 6.2 0 0 1-1.6-1.4Z"/>',

    'close' =>
        '<path d="m6.5 6.5 11 11M17.5 6.5l-11 11"/>',

    'chevron' =>
        '<path d="m9.8 6.4 5.6 5.6-5.6 5.6"/>',

    'dot' =>
        '<circle cx="12" cy="12" r="4.2"/>'
);


$csIcon =
    function ($name, $size = 18) use ($csIconPaths) {

        $inner = isset($csIconPaths[$name])
            ? $csIconPaths[$name]
            : $csIconPaths['dot'];

        return '<svg class="cs-svg" viewBox="0 0 24 24" width="'
            . (int) $size
            . '" height="'
            . (int) $size
            . '" fill="none" stroke="currentColor" stroke-width="1.7"'
            . ' stroke-linecap="round" stroke-linejoin="round"'
            . ' aria-hidden="true" focusable="false">'
            . $inner
            . '</svg>';
    };


/*
|--------------------------------------------------------------------------
| Presentation Layer: Signed In Identity Labels
|--------------------------------------------------------------------------
*/

$csPerson =
    isset($authorization['person'])
    && is_array($authorization['person'])
        ? $authorization['person']
        : array();

$csIdentity =
    isset($authorization['identity'])
    && is_array($authorization['identity'])
        ? $authorization['identity']
        : array();

$csUserName = '';

foreach (
    array('display_name', 'name', 'email')
    as $csNameKey
) {

    if (
        $csUserName === ''
        && !empty($csPerson[$csNameKey])
    ) {
        $csUserName =
            trim((string) $csPerson[$csNameKey]);
    }

    if (
        $csUserName === ''
        && !empty($csIdentity[$csNameKey])
    ) {
        $csUserName =
            trim((string) $csIdentity[$csNameKey]);
    }
}

if ($csUserName === '') {
    $csUserName = 'User';
}

if (strpos($csUserName, '@') !== false) {
    $csUserName =
        substr(
            $csUserName,
            0,
            strpos($csUserName, '@')
        );
}

$csUserRole = '';

if (
    isset($authorization['roles'])
    && is_array($authorization['roles'])
) {

    foreach ($authorization['roles'] as $csRoleRow) {

        if (
            is_array($csRoleRow)
            && !empty($csRoleRow['role_name'])
        ) {
            $csUserRole =
                trim((string) $csRoleRow['role_name']);

            break;
        }
    }
}

if ($csUserRole === '') {
    $csUserRole =
        $navigationAll
            ? 'Full access'
            : 'Support user';
}

$csUserEmail = '';
if (!empty($csPerson['email'])) {
    $csUserEmail = trim((string) $csPerson['email']);
} elseif (!empty($csPerson['work_email'])) {
    $csUserEmail = trim((string) $csPerson['work_email']);
} elseif (!empty($csIdentity['email'])) {
    $csUserEmail = trim((string) $csIdentity['email']);
}
$csUserFactorId = !empty($csIdentity['factor_user_id'])
    ? (string) $csIdentity['factor_user_id']
    : (!empty($csPerson['factor_user_id']) ? (string) $csPerson['factor_user_id'] : '');
$csBrandLabel = '';
try {
    $csBrandIdVal = (int) \App\Services\CustomerSupport\BrandContext::current()->getBrandId();
    if ($csBrandIdVal > 0) {
        $csBrandLabel = 'Brand #' . $csBrandIdVal;
    }
} catch (\Throwable $e) {
    $csBrandLabel = '';
}

$csInitials = '';

foreach (
    preg_split('/[\s._-]+/', $csUserName)
    as $csNamePart
) {

    if (
        $csNamePart !== ''
        && strlen($csInitials) < 2
    ) {
        $csInitials .=
            strtoupper(
                substr($csNamePart, 0, 1)
            );
    }
}

if ($csInitials === '') {
    $csInitials = 'U';
}

$csShellPrefs = array();
$csAvatarUrl = '';
$csAvatarMode = '';
if (!empty($csPerson['id'])) {
    try {
        $csPersonalSettings = new \App\Services\CustomerSupport\PersonalSettingsService();
        $csShellPrefs = $csPersonalSettings->effective((int) $csPerson['id']);
        $csFactorImage = (isset($login_user) && is_object($login_user) && isset($login_user->image))
            ? (string) $login_user->image
            : '';
        $csAvatarDisplay = $csPersonalSettings->resolveAvatarDisplay(
            (int) $csPerson['id'],
            !empty($csPerson['factor_user_id']) ? (string) $csPerson['factor_user_id'] : (!empty($csUserFactorId) ? (string) $csUserFactorId : ''),
            $csFactorImage
        );
        $csAvatarMode = isset($csAvatarDisplay['mode']) ? (string) $csAvatarDisplay['mode'] : '';
        $csAvatarUrl = isset($csAvatarDisplay['url']) ? (string) $csAvatarDisplay['url'] : '';
    } catch (\Throwable $e) {
        $csShellPrefs = array();
        $csAvatarUrl = '';
        $csAvatarMode = '';
    }
}
$csThemePref = isset($csShellPrefs['appearance.theme']) ? (string) $csShellPrefs['appearance.theme'] : '';
$csAccentPref = isset($csShellPrefs['appearance.accent']) ? (string) $csShellPrefs['appearance.accent'] : 'violet';
if ($csAccentPref === '' || $csAccentPref === 'blue') {
    $csAccentPref = 'violet';
}
$csStylePref = isset($csShellPrefs['appearance.style']) ? (string) $csShellPrefs['appearance.style'] : 'modern';
$csEdgePref = isset($csShellPrefs['appearance.edge']) ? (string) $csShellPrefs['appearance.edge'] : 'softened';
$csWidgetPref = isset($csShellPrefs['appearance.widget']) ? (string) $csShellPrefs['appearance.widget'] : 'elevated';
$csShadowPref = isset($csShellPrefs['appearance.shadow']) ? (string) $csShellPrefs['appearance.shadow'] : 'soft';
$csIconPref = isset($csShellPrefs['appearance.icons']) ? (string) $csShellPrefs['appearance.icons'] : 'outline';
$csDensityPref = isset($csShellPrefs['appearance.density']) ? (string) $csShellPrefs['appearance.density'] : '';
$csSidebarPref = isset($csShellPrefs['appearance.sidebar']) ? (string) $csShellPrefs['appearance.sidebar'] : '';
$csMotionPref = isset($csShellPrefs['locale.reduced_motion']) ? (string) $csShellPrefs['locale.reduced_motion'] : '';
$csReducedMotion = $csMotionPref === '1';
$csPrefOwner = '';
if (!empty($csPerson['id'])) {
    try {
        $csPrefOwner = (int) \App\Services\CustomerSupport\BrandContext::current()->getBrandId() . ':' . (int) $csPerson['id'];
    } catch (\Throwable $e) {
        $csPrefOwner = '0:' . (int) $csPerson['id'];
    }
}
$csHtmlAttrs = '';
if ($csThemePref === 'light' || $csThemePref === 'dark') {
    $csHtmlAttrs .= ' data-cs-theme="' . $csThemePref . '"';
}
if (in_array($csAccentPref, array('violet', 'purple', 'indigo', 'pink', 'red', 'orange', 'green', 'teal', 'slate'), true)) {
    $csHtmlAttrs .= ' data-cs-accent="' . $csAccentPref . '"';
}
if (in_array($csStylePref, array('modern', 'classic', 'glass', 'contrast'), true)) {
    $csHtmlAttrs .= ' data-cs-style="' . $csStylePref . '"';
}
if (in_array($csEdgePref, array('sharp', 'softened', 'rounded'), true)) {
    $csHtmlAttrs .= ' data-cs-edge="' . $csEdgePref . '"';
}
if (in_array($csWidgetPref, array('flat', 'elevated', 'glass'), true)) {
    $csHtmlAttrs .= ' data-cs-widget="' . $csWidgetPref . '"';
}
if (in_array($csShadowPref, array('none', 'soft', 'medium'), true)) {
    $csHtmlAttrs .= ' data-cs-shadow="' . $csShadowPref . '"';
}
if (in_array($csIconPref, array('outline', 'duotone', 'filled'), true)) {
    $csHtmlAttrs .= ' data-cs-icons="' . $csIconPref . '"';
}
if ($csDensityPref === 'compact' || $csDensityPref === 'comfortable' || $csDensityPref === 'spacious') {
    $csHtmlAttrs .= ' data-cs-density="' . $csDensityPref . '"';
}
if ($csSidebarPref === 'compact') {
    $csHtmlAttrs .= ' data-cs-sidebar="collapsed"';
}
if ($csReducedMotion) {
    $csHtmlAttrs .= ' data-cs-motion="reduce"';
}


/*
|--------------------------------------------------------------------------
| Presentation Layer: Navigation Model
|--------------------------------------------------------------------------
|
| The permission keys and target URLs are unchanged. Only the rendering is
| now data driven so every nav row shares one modern markup structure.
|
*/

$csNavGroups =
    array(

        array(
            'label' => 'Workspace',
            'items' => array(

                array(
                    'label' => 'Dashboard',
                    'icon' => 'dashboard',
                    'url' => 'customer-support/dashboard',
                    'pages' => array('dashboard'),
                    'permissions' => array('dashboard.view')
                ),

                array(
                    'label' => 'My Work',
                    'icon' => 'briefcase',
                    'url' => 'customer-support/my-work',
                    'pages' => array('my-work'),
                    'permissions' => array('agent_workspace.view')
                ),

                array(
                    'label' => 'Tickets',
                    'icon' => 'tickets',
                    'url' => 'customer-support/tickets',
                    'pages' => array('tickets', 'ticket-detail'),
                    'permissions' => array('ticket.view')
                ),

                array(
                    'label' => 'Customers',
                    'icon' => 'customers',
                    'url' => 'customer-support/customers',
                    'pages' => array('customers', 'customer-detail'),
                    'permissions' => array('customer.view')
                ),

                array(
                    'label' => 'Customer Companies',
                    'icon' => 'companies',
                    'url' => 'customer-support/customer-companies/page',
                    'pages' => array(
                        'customer-companies',
                        'customer-company-detail'
                    ),
                    'permissions' => array('company.view')
                ),

                array(
                    'label' => 'Teams',
                    'icon' => 'teams',
                    'url' => 'customer-support/teams',
                    'pages' => array(
                        'teams',
                        'team-detail',
                        'team-members'
                    ),
                    'permissions' => array('team.view')
                ),

                array(
                    'label' => 'Email',
                    'icon' => 'email',
                    'url' => 'customer-support/email',
                    'pages' => array('email-channel', 'email-templates', 'email-template-editor'),
                    'permissions' => array('email.view')
                ),

                array(
                    'label' => 'Automation',
                    'icon' => 'automation',
                    'url' => 'customer-support/automation',
                    'pages' => array('automation'),
                    'permissions' => array(
                        'automation.view',
                        'macro.view',
                        'saved_view.view'
                    )
                ),

                array(
                    'label' => 'SLA Management',
                    'icon' => 'sla',
                    'url' => 'customer-support/sla',
                    'pages' => array('sla-management'),
                    'permissions' => array(
                        'sla.view',
                        'sla.manage',
                        'sla.report'
                    )
                ),

                array(
                    'label' => 'Knowledge Base',
                    'icon' => 'knowledge',
                    'url' => 'customer-support/knowledge',
                    'pages' => array(
                        'knowledge-base',
                        'knowledge-article-edit',
                        'knowledge-article-preview'
                    ),
                    'permissions' => array(
                        'kb.view',
                        'kb.create',
                        'kb.edit',
                        'kb.review',
                        'kb.publish',
                        'kb.analytics'
                    )
                ),

                array(
                    'label' => 'Customer Satisfaction',
                    'icon' => 'happiness',
                    'url' => 'customer-support/happiness',
                    'pages' => array('csat'),
                    'permissions' => array(
                        'csat.view',
                        'csat.manage',
                        'csat.report',
                        'csat.follow_up'
                    )
                ),

                array(
                    'label' => 'Analytics & Reports',
                    'icon' => 'analytics',
                    'url' => 'customer-support/analytics',
                    'pages' => array('analytics'),
                    'permissions' => array(
                        'analytics.view',
                        'analytics.report',
                        'analytics.export',
                        'analytics.custom_report',
                        'analytics.admin'
                    )
                ),

                array(
                    'label' => 'Products',
                    'icon' => 'products',
                    'url' => 'customer-support/products',
                    'pages' => array('products', 'product-detail'),
                    'permissions' => array('product.view')
                )
            )
        ),

        array(
            'label' => 'Manage',
            'items' => array(

                array(
                    'label' => 'Access Control',
                    'icon' => 'shield',
                    'url' => 'customer-support/access-control/roles-permissions',
                    'pages' => array('access-control', 'employee-directory', 'roles-permissions'),
                    'permissions' => array('role.view', 'role.manage', 'permission.manage', 'permission.view', 'team.view'),
                    'children' => array(
                        array(
                            'label' => 'Employee Directory',
                            'url' => 'customer-support/employee-directory',
                            'pages' => array('employee-directory'),
                            'permissions' => array('role.view', 'role.manage', 'permission.manage', 'permission.view')
                        ),
                        array(
                            'label' => 'Roles & Permissions',
                            'url' => 'customer-support/access-control/roles-permissions',
                            'pages' => array('roles-permissions', 'access-control'),
                            'permissions' => array('role.view', 'role.manage', 'permission.manage', 'permission.view')
                        ),
                        array(
                            'label' => 'Teams',
                            'url' => 'customer-support/teams',
                            'pages' => array('teams', 'team-detail', 'team-members'),
                            'permissions' => array('team.view')
                        )
                    )
                ),

                array(
                    'label' => 'Integrations',
                    'icon' => 'plug',
                    'url' => 'customer-support/integrations',
                    'pages' => array(
                        'integrations',
                        'integrations-module-mapping',
                        'integrations-recent-requests',
                        'integrations-legacy'
                    ),
                    'permissions' => array(
                        'integration.view',
                        'integration.manage',
                        'api.integration.audit'
                    )
                ),

                array(
                    'label' => 'Administration',
                    'icon' => 'sliders',
                    'url' => 'customer-support/administration',
                    'pages' => array('administration'),
                    'permissions' => array(
                        'admin.settings.view',
                        'admin.health.view',
                        'admin.audit.view',
                        'notification.admin'
                    )
                ),

                array(
                    'label' => 'Settings',
                    'icon' => 'settings',
                    'url' => 'customer-support/settings',
                    'pages' => array('settings')
                )
            )
        )
    );


$csNavVisible =
    function ($item) use ($canNav) {

        $permissions =
            isset($item['permissions'])
            && is_array($item['permissions'])
                ? $item['permissions']
                : array();

        if (empty($permissions)) {
            return true;
        }

        foreach ($permissions as $permissionKey) {

            if ($canNav($permissionKey)) {
                return true;
            }
        }

        return false;
    };

?>

<!DOCTYPE html>

<html lang="en"<?= $csHtmlAttrs ?>>

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="color-scheme"
        content="light dark"
        id="csColorScheme"
    >

    <script>
    (function () {
        try {
            var prefTheme = <?= json_encode($csThemePref) ?>;
            var theme = prefTheme;
            if (theme !== 'dark' && theme !== 'light') {
                theme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-cs-theme', theme);
            var sidebarPref = <?= json_encode($csSidebarPref) ?>;
            window.csSidebarMode = sidebarPref || 'expanded';
            if (sidebarPref === 'compact' || (sidebarPref === 'auto' && window.innerWidth < 1180)) {
                document.documentElement.setAttribute('data-cs-sidebar', 'collapsed');
            } else {
                document.documentElement.removeAttribute('data-cs-sidebar');
            }
            var densityPref = <?= json_encode($csDensityPref) ?>;
            if (densityPref === 'compact' || densityPref === 'comfortable' || densityPref === 'spacious') {
                document.documentElement.setAttribute('data-cs-density', densityPref);
            }
            var motionChoice = <?= json_encode($csMotionPref) ?>;
            if (motionChoice === '1' || (motionChoice !== '0' && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
                document.documentElement.setAttribute('data-cs-motion', 'reduce');
            }
            var accentPref = <?= json_encode($csAccentPref) ?>;
            if (!accentPref) {
                accentPref = 'violet';
            }
            document.documentElement.setAttribute('data-cs-accent', accentPref);
            document.documentElement.setAttribute('data-cs-style', <?= json_encode($csStylePref) ?>);
            document.documentElement.setAttribute('data-cs-edge', <?= json_encode($csEdgePref) ?>);
            document.documentElement.setAttribute('data-cs-widget', <?= json_encode($csWidgetPref) ?>);
            document.documentElement.setAttribute('data-cs-shadow', <?= json_encode($csShadowPref) ?>);
            document.documentElement.setAttribute('data-cs-icons', <?= json_encode($csIconPref) ?>);
        } catch (e) {}
    })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">

    <title>
        <?= esc($pageTitle) ?>
        -
        Customer Support
    </title>


    <style>

        /* =====================================================
           DESIGN TOKENS
        ===================================================== */

        :root {
            --cs-bg: #f6f8fc;
            --cs-surface: #ffffff;
            --cs-surface-2: #f2f5fa;
            --cs-surface-3: #e9eef6;

            --cs-border: #e4e9f2;
            --cs-border-soft: #eef1f7;
            --cs-border-strong: #d3dbe8;

            --cs-text: #0f172a;
            --cs-text-muted: #55627a;
            --cs-text-subtle: #8b96ab;

            --cs-brand: #4f46e5;
            --cs-brand-strong: #4338ca;
            --cs-brand-hover: #4338ca;
            --cs-brand-deep: #3730a3;
            --cs-brand-soft: #eef0ff;
            --cs-brand-soft-2: #e0e3ff;
            --cs-brand-ring: rgba(79, 70, 229, .18);

            --cs-success: #0f9d63;
            --cs-success-soft: #e7f8ef;
            --cs-warning: #b45309;
            --cs-warning-soft: #fef4e6;
            --cs-danger: #dc2626;
            --cs-danger-soft: #fdeced;

            --cs-notify-blue: var(--cs-brand);
            --cs-notify-blue-bg: var(--cs-brand-soft);
            --cs-notify-green: var(--cs-success);
            --cs-notify-green-bg: var(--cs-success-soft);
            --cs-notify-orange: var(--cs-warning);
            --cs-notify-orange-bg: var(--cs-warning-soft);
            --cs-notify-red: var(--cs-danger);
            --cs-notify-red-bg: var(--cs-danger-soft);
            --cs-notify-purple: #6d28d9;
            --cs-notify-purple-bg: #f3e8ff;
            --cs-notify-gray: var(--cs-text-muted);
            --cs-notify-gray-bg: var(--cs-surface-2);

            --cs-radius-xs: 8px;
            --cs-radius-sm: 10px;
            --cs-radius-md: 12px;
            --cs-radius-lg: 16px;
            --cs-radius-xl: 20px;
            --cs-radius-pill: 999px;

            --cs-shadow-xs: 0 1px 2px rgba(15, 23, 42, .06);
            --cs-shadow-sm: 0 1px 3px rgba(15, 23, 42, .07), 0 1px 2px rgba(15, 23, 42, .04);
            --cs-shadow-md: 0 6px 16px -6px rgba(15, 23, 42, .12), 0 2px 6px -2px rgba(15, 23, 42, .06);
            --cs-shadow-lg: 0 24px 48px -18px rgba(15, 23, 42, .28);

            --cs-header-h: 68px;
            --cs-row-pad-y: 13px;
            --cs-control-pad-y: 10px;
            --cs-card-pad: 18px;
            --cs-nav-min: 42px;
            --cs-sidebar-w: 264px;
            --cs-content-max: 1640px;
            --cs-header-bg: rgba(255, 255, 255, .82);

            --cs-ease: cubic-bezier(.4, 0, .2, 1);

            --cs-font: "Outfit", "Segoe UI Variable Text", "Segoe UI",
                system-ui, -apple-system, "Helvetica Neue", Arial, sans-serif;
            --cs-font-mono: "JetBrains Mono", "Cascadia Mono", Consolas,
                "SF Mono", ui-monospace, monospace;
        }


        html[data-cs-theme="dark"] {
            --cs-bg: #0b1220;
            --cs-surface: #121a2a;
            --cs-surface-2: #182234;
            --cs-surface-3: #223049;

            --cs-border: #2a3850;
            --cs-border-soft: #1e2a40;
            --cs-border-strong: #3b4c68;

            --cs-text: #e8eef9;
            --cs-text-muted: #a7b4cc;
            --cs-text-subtle: #8090ab;

            --cs-brand: #818cf8;
            --cs-brand-strong: #a5b4fc;
            --cs-brand-hover: #a5b4fc;
            --cs-brand-deep: #c7d2fe;
            --cs-brand-soft: rgba(99, 102, 241, .18);
            --cs-brand-soft-2: rgba(129, 140, 248, .28);
            --cs-brand-ring: rgba(129, 140, 248, .28);

            --cs-success: #34d399;
            --cs-success-soft: rgba(16, 185, 129, .16);
            --cs-warning: #fbbf24;
            --cs-warning-soft: rgba(245, 158, 11, .16);
            --cs-danger: #f87171;
            --cs-danger-soft: rgba(239, 68, 68, .16);

            --cs-notify-blue: var(--cs-brand);
            --cs-notify-blue-bg: var(--cs-brand-soft);
            --cs-notify-green: var(--cs-success);
            --cs-notify-green-bg: var(--cs-success-soft);
            --cs-notify-orange: var(--cs-warning);
            --cs-notify-orange-bg: var(--cs-warning-soft);
            --cs-notify-red: var(--cs-danger);
            --cs-notify-red-bg: var(--cs-danger-soft);
            --cs-notify-purple: #c4b5fd;
            --cs-notify-purple-bg: rgba(139, 92, 246, .18);
            --cs-notify-gray: var(--cs-text-muted);
            --cs-notify-gray-bg: var(--cs-surface-2);

            --cs-shadow-xs: 0 1px 2px rgba(0, 0, 0, .35);
            --cs-shadow-sm: 0 1px 3px rgba(0, 0, 0, .4), 0 1px 2px rgba(0, 0, 0, .25);
            --cs-shadow-md: 0 8px 20px -8px rgba(0, 0, 0, .55);
            --cs-shadow-lg: 0 24px 48px -18px rgba(0, 0, 0, .65);

            --cs-header-bg: rgba(11, 18, 32, .86);
        }


        * {
            box-sizing: border-box;
        }


        html {
            -webkit-text-size-adjust: 100%;
            scroll-behavior: smooth;
        }


        html,
        body {
            margin: 0;
            height: 100%;
            overflow: hidden;
        }


        body {
            font-family: var(--cs-font);
            font-size: 14px;
            line-height: 1.55;
            color: var(--cs-text);
            background-color: var(--cs-bg);
            background-image:
                radial-gradient(
                    900px 480px at 88% -14%,
                    rgba(79, 70, 229, .07),
                    transparent 62%
                ),
                radial-gradient(
                    780px 420px at -8% 6%,
                    rgba(14, 165, 233, .06),
                    transparent 60%
                );
            background-attachment: fixed;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }


        html[data-cs-theme="light"] {
            color-scheme: light;
        }


        html[data-cs-theme="dark"] {
            color-scheme: dark;
        }


        html[data-cs-theme="dark"] body {
            background-image:
                radial-gradient(
                    900px 480px at 88% -14%,
                    rgba(99, 102, 241, .16),
                    transparent 62%
                ),
                radial-gradient(
                    780px 420px at -8% 6%,
                    rgba(14, 165, 233, .1),
                    transparent 60%
                );
        }


        .cs-svg {
            display: block;
            flex: 0 0 auto;
        }


        /* =====================================================
           APP SHELL
        ===================================================== */

        .cs-app {
            height: 100%;
            height: 100dvh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            max-width: 100%;
        }


        /* =====================================================
           HEADER
        ===================================================== */

        .cs-header {
            position: relative;
            z-index: 120;
            flex: 0 0 var(--cs-header-h);
            height: var(--cs-header-h);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 0 22px;
            min-width: 0;
            max-width: 100%;
            background: var(--cs-header-bg);
            backdrop-filter: saturate(180%) blur(14px);
            -webkit-backdrop-filter: saturate(180%) blur(14px);
            border-bottom: 1px solid var(--cs-border);
            transition: box-shadow .2s var(--cs-ease);
        }


        .cs-header.is-scrolled {
            box-shadow: var(--cs-shadow-sm);
        }


        .cs-header-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }


        .cs-menu-button {
            display: inline-flex;
            width: 40px;
            height: 40px;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--cs-border);
            border-radius: var(--cs-radius-sm);
            background: var(--cs-surface);
            color: var(--cs-text-muted);
            cursor: pointer;
            flex: 0 0 auto;
            transition:
                background .16s var(--cs-ease),
                color .16s var(--cs-ease),
                border-color .16s var(--cs-ease);
        }


        .cs-menu-button:hover {
            background: var(--cs-surface-2);
            color: var(--cs-text);
        }


        .cs-sidebar-toggle-icon-menu {
            display: none;
        }


        .cs-theme-icon-sun {
            display: none;
        }


        html[data-cs-theme="dark"] .cs-theme-icon-sun {
            display: inline-flex;
        }


        html[data-cs-theme="dark"] .cs-theme-icon-moon {
            display: none;
        }


        .cs-brand {
            display: inline-flex;
            align-items: center;
            gap: 11px;
            color: var(--cs-text);
            text-decoration: none;
            white-space: nowrap;
        }


        .cs-brand-mark {
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--cs-radius-md);
            background: linear-gradient(140deg, var(--cs-brand), var(--cs-brand-strong));
            color: #ffffff;
            box-shadow: 0 6px 14px -6px var(--cs-brand-ring);
        }


        .cs-brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.15;
        }


        .cs-brand-name {
            font-size: 15px;
            font-weight: 700;
            letter-spacing: -.01em;
        }


        .cs-brand-sub {
            color: var(--cs-text-subtle);
            font-size: 11px;
            font-weight: 500;
        }


        .cs-page-chip {
            display: inline-flex;
            align-items: center;
            height: 30px;
            padding: 0 12px;
            margin-left: 6px;
            border: 1px solid var(--cs-border);
            border-radius: var(--cs-radius-pill);
            background: var(--cs-surface);
            color: var(--cs-text-muted);
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }


        .cs-header-right {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            min-width: 0;
        }


        .cs-search-wrap {
            position: relative;
            width: 320px;
        }

        .cs-search-panel {
            position: absolute;
            top: calc(100% + 8px);
            left: 0;
            z-index: 145;
            width: min(420px, 86vw);
            max-height: min(420px, 70vh);
            overflow: auto;
            background: var(--cs-surface);
            border: 1px solid var(--cs-border);
            border-radius: var(--cs-radius-lg);
            box-shadow: var(--cs-shadow-lg);
            padding: 8px;
        }

        .cs-search-panel[hidden] {
            display: none !important;
        }

        .cs-search-section {
            padding: 6px 8px 4px;
            color: var(--cs-text-subtle);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .cs-search-item {
            display: block;
            padding: 8px 10px;
            border-radius: 10px;
            color: var(--cs-text);
            text-decoration: none;
        }

        .cs-search-item:hover,
        .cs-search-item.is-active {
            background: var(--cs-surface-2);
            text-decoration: none;
            color: var(--cs-text);
        }

        .cs-search-item strong {
            display: block;
            font-size: 13px;
        }

        .cs-search-item span {
            display: block;
            margin-top: 2px;
            color: var(--cs-text-subtle);
            font-size: 11px;
        }

        .cs-search-empty {
            padding: 12px 10px;
            color: var(--cs-text-muted);
            font-size: 13px;
        }


        .cs-search-icon {
            position: absolute;
            top: 50%;
            left: 12px;
            transform: translateY(-50%);
            color: var(--cs-text-subtle);
            pointer-events: none;
        }


        .cs-search {
            width: 100%;
            height: 42px;
            padding: 0 14px 0 38px;
            border: 1px solid var(--cs-border);
            border-radius: var(--cs-radius-pill);
            background: var(--cs-surface);
            color: var(--cs-text);
            font-family: inherit;
            font-size: 13px;
            outline: none;
            transition:
                border-color .16s var(--cs-ease),
                box-shadow .16s var(--cs-ease);
        }


        .cs-search::placeholder {
            color: var(--cs-text-subtle);
        }


        .cs-search:focus {
            border-color: var(--cs-brand);
            box-shadow: 0 0 0 3px var(--cs-brand-ring);
        }


        .cs-icon-button {
            position: relative;
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--cs-border);
            border-radius: var(--cs-radius-sm);
            background: var(--cs-surface);
            color: var(--cs-text-muted);
            cursor: pointer;
            transition:
                background .16s var(--cs-ease),
                color .16s var(--cs-ease),
                border-color .16s var(--cs-ease);
        }


        .cs-icon-button:hover {
            background: var(--cs-brand-soft);
            border-color: var(--cs-brand-soft-2);
            color: var(--cs-brand-strong);
        }


        html[data-cs-theme="dark"] .cs-theme-button {
            color: var(--cs-warning);
        }


        .cs-icon-dot {
            position: absolute;
            top: 8px;
            right: 9px;
            width: 7px;
            height: 7px;
            border: 2px solid var(--cs-surface);
            border-radius: 50%;
            background: #f97316;
        }

        .cs-notify-badge {
            position: absolute;
            top: 2px;
            right: 2px;
            min-width: 16px;
            height: 16px;
            padding: 0 4px;
            border-radius: 999px;
            background: var(--cs-danger, #dc2626);
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            line-height: 16px;
            text-align: center;
        }

        .cs-notify-badge[hidden] {
            display: none !important;
        }


        .cs-notify-wrap {
            position: relative;
        }


        .cs-notify-panel {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            z-index: 140;
            width: 360px;
            max-width: min(360px, calc(100vw - 24px));
            background: var(--cs-surface);
            border: 1px solid var(--cs-border);
            border-radius: var(--cs-radius-lg);
            box-shadow: var(--cs-shadow-lg);
            padding: 12px;
            overflow: hidden;
        }

        .cs-notify-list {
            max-height: 360px;
            overflow: auto;
        }

        .cs-notify-empty {
            padding: 16px 8px;
            color: var(--cs-text-subtle);
            font-size: 13px;
        }

        .cs-notify-panel[hidden],
        .cs-user-panel[hidden],
        .cs-search-panel[hidden] {
            display: none !important;
        }


        .cs-notify-head,
        .cs-notify-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }


        .cs-notify-tools {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .cs-notify-count {
            color: var(--cs-text-subtle);
            font-size: 12px;
            white-space: nowrap;
        }

        .cs-notify-item {
            display: grid;
            grid-template-columns: 8px 40px minmax(0, 1fr);
            gap: 10px;
            align-items: center;
            padding: 12px 6px;
            border-bottom: 1px solid var(--cs-border-soft);
            border-radius: 10px;
            color: var(--cs-text);
            text-decoration: none;
            cursor: pointer;
            transition: background .15s var(--cs-ease);
        }

        .cs-notify-item:hover {
            background: var(--cs-surface-2);
        }

        .cs-notify-item.is-read {
            color: var(--cs-text-muted);
        }

        .cs-notify-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: transparent;
        }

        .cs-notify-item.is-unread[data-tone="blue"] .cs-notify-dot { background: var(--cs-notify-blue); }
        .cs-notify-item.is-unread[data-tone="green"] .cs-notify-dot { background: var(--cs-notify-green); }
        .cs-notify-item.is-unread[data-tone="orange"] .cs-notify-dot { background: var(--cs-notify-orange); }
        .cs-notify-item.is-unread[data-tone="red"] .cs-notify-dot { background: var(--cs-notify-red); }
        .cs-notify-item.is-unread[data-tone="purple"] .cs-notify-dot { background: var(--cs-notify-purple); }
        .cs-notify-item.is-unread[data-tone="gray"] .cs-notify-dot { background: var(--cs-notify-gray); }

        .cs-notify-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--cs-notify-blue-bg);
            color: var(--cs-notify-blue);
        }

        .cs-notify-icon.tone-green { background: var(--cs-notify-green-bg); color: var(--cs-notify-green); }
        .cs-notify-icon.tone-orange { background: var(--cs-notify-orange-bg); color: var(--cs-notify-orange); }
        .cs-notify-icon.tone-red { background: var(--cs-notify-red-bg); color: var(--cs-notify-red); }
        .cs-notify-icon.tone-purple { background: var(--cs-notify-purple-bg); color: var(--cs-notify-purple); }
        .cs-notify-icon.tone-gray { background: var(--cs-notify-gray-bg); color: var(--cs-notify-gray); }

        .cs-notify-icon svg {
            width: 18px;
            height: 18px;
            display: block;
        }

        .cs-notify-copy {
            min-width: 0;
        }

        .cs-notify-title-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
        }

        .cs-notify-title-row strong {
            font-size: 13px;
            font-weight: 600;
            line-height: 1.3;
        }

        .cs-notify-message {
            display: block;
            margin-top: 2px;
            color: var(--cs-text-muted);
            font-size: 12px;
            line-height: 1.35;
        }

        .cs-notify-item.is-read .cs-notify-message,
        .cs-notify-time {
            color: var(--cs-text-subtle);
        }

        .cs-notify-time {
            flex: none;
            font-size: 11px;
            white-space: nowrap;
        }

        .cs-notify-pref {
            display: inline-flex;
            color: var(--cs-text-subtle);
        }


        .cs-notify-foot {
            margin-top: 10px;
        }


        .cs-notify-foot button,
        .cs-notify-foot a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            padding: 8px;
            background: none;
            border: 0;
            border-radius: 8px;
            color: var(--cs-brand-strong);
            cursor: pointer;
            font: inherit;
            text-decoration: none;
            transition: background .15s var(--cs-ease);
        }

        .cs-notify-foot button:hover,
        .cs-notify-foot a:hover {
            background: var(--cs-surface-2);
        }


        .cs-header-divider {
            width: 1px;
            height: 26px;
            background: var(--cs-border);
        }


        .cs-user-wrap {
            position: relative;
        }

        .cs-user {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 10px 4px 4px;
            border-radius: var(--cs-radius-pill);
            border: 0;
            background: transparent;
            color: inherit;
            font: inherit;
            cursor: pointer;
            transition: background .16s var(--cs-ease);
        }


        .cs-user:hover,
        .cs-user[aria-expanded="true"] {
            background: var(--cs-surface-2);
        }

        .cs-user-panel {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            z-index: 145;
            width: min(300px, 86vw);
            background: var(--cs-surface);
            border: 1px solid var(--cs-border);
            border-radius: var(--cs-radius-lg);
            box-shadow: var(--cs-shadow-lg);
            padding: 14px;
        }

        .cs-user-panel[hidden] {
            display: none !important;
        }

        .cs-user-panel-head {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        .cs-user-panel-head .cs-avatar {
            width: 42px;
            height: 42px;
            font-size: 14px;
        }

        .cs-user-panel-name {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: var(--cs-text);
        }

        .cs-user-panel-role {
            display: block;
            margin-top: 2px;
            font-size: 12px;
            color: var(--cs-text-subtle);
        }

        .cs-user-panel dl {
            margin: 0;
            display: grid;
            gap: 8px;
        }

        .cs-user-panel dt {
            margin: 0;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--cs-text-subtle);
        }

        .cs-user-panel dd {
            margin: 2px 0 0;
            font-size: 13px;
            color: var(--cs-text);
            word-break: break-word;
        }


        .cs-avatar {
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: linear-gradient(140deg, var(--cs-brand-soft-2), var(--cs-brand));
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 700;
            letter-spacing: .02em;
            overflow: hidden;
        }

        .cs-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        html[data-cs-density="compact"] {
            --cs-row-pad-y: 7px;
            --cs-control-pad-y: 6px;
            --cs-card-pad: 12px;
            --cs-nav-min: 34px;
        }

        html[data-cs-density="compact"] .cs-content {
            padding-top: 16px;
            padding-bottom: 28px;
        }

        html[data-cs-density="compact"] .cs-nav-link {
            min-height: 36px;
        }

        html[data-cs-density="compact"] .cs-content :is(td, th) {
            padding-top: 6px;
            padding-bottom: 6px;
        }

        html[data-cs-density="compact"] .cs-content :is(input, select, textarea) {
            padding-top: 6px;
            padding-bottom: 6px;
        }

        html[data-cs-accent="violet"] { --cs-brand:#5b5ce6; --cs-brand-strong:#4338ca; --cs-brand-soft:#eef0ff; --cs-brand-soft-2:#e0e4ff; --cs-brand-ring:rgba(91,92,230,.22); }
        html[data-cs-accent="purple"] { --cs-brand:#7c3aed; --cs-brand-strong:#6d28d9; --cs-brand-soft:#f3e8ff; --cs-brand-soft-2:#e9d5ff; --cs-brand-ring:rgba(124,58,237,.2); }
        html[data-cs-accent="blue"] { --cs-brand:#2563eb; --cs-brand-strong:#1d4ed8; --cs-brand-soft:#dbeafe; --cs-brand-soft-2:#bfdbfe; --cs-brand-ring:rgba(37,99,235,.2); }
        html[data-cs-accent="red"] { --cs-brand:#e11d48; --cs-brand-strong:#be123c; --cs-brand-soft:#ffe4e6; --cs-brand-soft-2:#fecdd3; --cs-brand-ring:rgba(225,29,72,.2); }
        html[data-cs-accent="green"] { --cs-brand:#059669; --cs-brand-strong:#047857; --cs-brand-soft:#d1fae5; --cs-brand-soft-2:#a7f3d0; --cs-brand-ring:rgba(5,150,105,.2); }
        html[data-cs-accent="orange"] { --cs-brand:#ea580c; --cs-brand-strong:#c2410c; --cs-brand-soft:#ffedd5; --cs-brand-soft-2:#fed7aa; --cs-brand-ring:rgba(234,88,12,.2); }
        html[data-cs-accent="pink"] { --cs-brand:#db2777; --cs-brand-strong:#be185d; --cs-brand-soft:#fce7f3; --cs-brand-soft-2:#fbcfe8; --cs-brand-ring:rgba(219,39,119,.2); }
        html[data-cs-accent="teal"] { --cs-brand:#0f766e; --cs-brand-strong:#115e59; --cs-brand-soft:#ccfbf1; --cs-brand-soft-2:#99f6e4; --cs-brand-ring:rgba(15,118,110,.2); }
        html[data-cs-accent="indigo"] { --cs-brand:#4f46e5; --cs-brand-strong:#4338ca; --cs-brand-soft:#eef0ff; --cs-brand-soft-2:#e0e3ff; --cs-brand-ring:rgba(79,70,229,.2); }
        html[data-cs-accent="slate"] { --cs-brand:#475569; --cs-brand-strong:#334155; --cs-brand-soft:#f1f5f9; --cs-brand-soft-2:#e2e8f0; --cs-brand-ring:rgba(71,85,105,.2); }
        html[data-cs-theme="dark"][data-cs-accent] {
            --cs-brand-soft: color-mix(in srgb, var(--cs-brand) 22%, transparent);
            --cs-brand-soft-2: color-mix(in srgb, var(--cs-brand) 34%, transparent);
        }
        html[data-cs-accent] {
            --cs-brand-hover: var(--cs-brand-strong);
            --cs-notify-blue: var(--cs-brand);
            --cs-notify-blue-bg: var(--cs-brand-soft);
        }

        .cs-content :is(input[type="checkbox"], input[type="radio"]) {
            accent-color: var(--cs-brand);
        }

        html[data-cs-motion="reduce"] .cs-content *,
        html[data-cs-motion="reduce"] .cs-sidebar * {
            animation: none !important;
            transition: none !important;
        }

        html[data-cs-edge="sharp"] {
            --cs-radius-xs: 0px;
            --cs-radius-sm: 2px;
            --cs-radius-md: 3px;
            --cs-radius-lg: 4px;
            --cs-radius-xl: 6px;
        }
        html[data-cs-edge="rounded"] {
            --cs-radius-xs: 14px;
            --cs-radius-sm: 16px;
            --cs-radius-md: 18px;
            --cs-radius-lg: 24px;
            --cs-radius-xl: 28px;
        }
        html[data-cs-shadow="none"] {
            --cs-shadow-xs: none;
            --cs-shadow-sm: none;
            --cs-shadow-md: none;
            --cs-shadow-lg: none;
            --cs-shadow-card: none;
        }
        html[data-cs-shadow="soft"] { --cs-shadow-card: var(--cs-shadow-sm); }
        html[data-cs-shadow="medium"] { --cs-shadow-card: var(--cs-shadow-md); }
        html[data-cs-widget="flat"] .cs-content :is([class*="-card"], [class*="-panel"]),
        html[data-cs-widget="flat"] .cs-set-card {
            box-shadow: none;
        }
        html[data-cs-widget="elevated"] .cs-content :is([class*="-card"], [class*="-panel"]),
        html[data-cs-widget="elevated"] .cs-set-card {
            box-shadow: var(--cs-shadow-card, var(--cs-shadow-sm));
        }
        html[data-cs-widget="glass"] .cs-content :is([class*="-card"], [class*="-panel"]),
        html[data-cs-widget="glass"] .cs-set-card,
        html[data-cs-widget="glass"] .cs-sidebar,
        html[data-cs-widget="glass"] .cs-header {
            background: color-mix(in srgb, var(--cs-surface) 78%, transparent);
            backdrop-filter: blur(12px);
            box-shadow: var(--cs-shadow-card, var(--cs-shadow-sm));
        }
        html[data-cs-style="classic"] .cs-content :is([class*="-card"], [class*="-panel"]),
        html[data-cs-style="classic"] .cs-set-card {
            box-shadow: none;
            border-color: var(--cs-border-strong);
            background: var(--cs-surface);
        }
        html[data-cs-style="glass"] .cs-content :is([class*="-card"], [class*="-panel"]),
        html[data-cs-style="glass"] .cs-set-card {
            background: color-mix(in srgb, var(--cs-surface) 72%, var(--cs-brand-soft));
            backdrop-filter: blur(10px);
            border-color: color-mix(in srgb, var(--cs-brand) 25%, var(--cs-border));
        }
        html[data-cs-style="contrast"] {
            --cs-text: #020617;
            --cs-text-muted: #1e293b;
            --cs-border: #0f172a;
            --cs-border-strong: #020617;
        }
        html[data-cs-theme="dark"][data-cs-style="contrast"] {
            --cs-bg: #000000;
            --cs-surface: #0a0a0a;
            --cs-surface-2: #141414;
            --cs-text: #ffffff;
            --cs-text-muted: #e5e7eb;
            --cs-border: #f8fafc;
            --cs-border-strong: #ffffff;
        }
        html[data-cs-density="spacious"] {
            --cs-row-pad-y: 18px;
            --cs-control-pad-y: 12px;
            --cs-card-pad: 22px;
            --cs-nav-min: 48px;
        }
        html[data-cs-density="spacious"] .cs-content { padding: 28px 32px 48px; }
        html[data-cs-density="spacious"] .cs-nav-link { min-height: 48px; }
        html[data-cs-icons="duotone"] :is(.cs-sidebar, .cs-header, .cs-set-nav) svg {
            fill: color-mix(in srgb, currentColor 20%, transparent);
        }
        html[data-cs-icons="filled"] :is(.cs-sidebar, .cs-header, .cs-set-nav) svg {
            fill: currentColor;
            stroke: currentColor;
        }


        .cs-user-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
            min-width: 0;
        }


        .cs-user-name {
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 13px;
            font-weight: 650;
        }


        .cs-user-role {
            color: var(--cs-text-subtle);
            font-size: 11px;
            font-weight: 500;
        }


        /* =====================================================
           MAIN
        ===================================================== */

        .cs-main {
            flex: 1 1 auto;
            display: flex;
            align-items: stretch;
            min-width: 0;
            min-height: 0;
            width: 100%;
            max-width: 100%;
            overflow: hidden;
        }


        /* =====================================================
           SIDEBAR (STICKY / SELF SCROLLING)
        ===================================================== */

        .cs-sidebar {
            position: relative;
            z-index: 110;
            width: var(--cs-sidebar-w);
            min-width: 0;
            flex: 0 0 var(--cs-sidebar-w);
            height: 100%;
            max-height: 100%;
            display: flex;
            flex-direction: column;
            padding: 18px 14px 14px;
            background: var(--cs-surface);
            border-right: 1px solid var(--cs-border);
            overflow-x: hidden;
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-width: thin;
            scrollbar-color: var(--cs-border-strong) transparent;
            transition:
                width .28s var(--cs-ease),
                flex-basis .28s var(--cs-ease),
                padding .28s var(--cs-ease),
                opacity .22s var(--cs-ease),
                border-color .22s var(--cs-ease),
                transform .28s var(--cs-ease);
        }


        .cs-sidebar > * {
            min-width: calc(var(--cs-sidebar-w) - 28px);
        }


        html[data-cs-sidebar="collapsed"] .cs-sidebar {
            --cs-sidebar-w: 76px;
            width: 76px;
            flex: 0 0 76px;
            padding: 14px 10px 12px;
            opacity: 1;
            overflow-x: hidden;
            overflow-y: auto;
            pointer-events: auto;
            transform: none;
        }


        html[data-cs-sidebar="collapsed"] .cs-sidebar > * {
            min-width: 0;
        }


        html[data-cs-sidebar="collapsed"] .cs-nav-text,
        html[data-cs-sidebar="collapsed"] .cs-nav-arrow,
        html[data-cs-sidebar="collapsed"] .cs-nav-badge,
        html[data-cs-sidebar="collapsed"] .cs-section-label {
            display: none;
        }


        html[data-cs-sidebar="collapsed"] .cs-section-row {
            justify-content: center;
            padding: 0;
            margin-bottom: 12px;
        }


        html[data-cs-sidebar="collapsed"] .cs-nav-group + .cs-nav-group .cs-section-row {
            display: none;
        }


        html[data-cs-sidebar="collapsed"] .cs-nav-link {
            justify-content: center;
            gap: 0;
            padding: 0;
        }


        html[data-cs-sidebar="collapsed"] .cs-nav-link.active::before {
            display: none;
        }


        html[data-cs-sidebar="collapsed"] .cs-nav-group + .cs-nav-group {
            margin-top: 10px;
            padding-top: 10px;
        }


        @media (min-width: 1025px) {

            .cs-menu-button {
                display: none;
            }
        }


        @media (min-width: 1025px) {

            html[data-cs-sidebar="collapsed"] .cs-menu-button {
                background: var(--cs-brand-soft);
                border-color: var(--cs-brand-soft-2);
                color: var(--cs-brand-strong);
            }
        }


        .cs-sidebar::-webkit-scrollbar {
            width: 8px;
        }


        .cs-sidebar::-webkit-scrollbar-thumb {
            border: 2px solid var(--cs-surface);
            border-radius: var(--cs-radius-pill);
            background: var(--cs-border-strong);
        }


        .cs-sidebar-head {
            display: none;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }


        .cs-nav-group + .cs-nav-group {
            margin-top: 18px;
            padding-top: 18px;
            border-top: 1px solid var(--cs-border-soft);
        }


        .cs-section-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin: 0 0 8px;
            padding: 0 2px 0 12px;
        }


        .cs-section-label {
            padding: 0;
            margin: 0;
            color: var(--cs-text-subtle);
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .09em;
            text-transform: uppercase;
        }


        .cs-sidebar-collapse {
            width: 28px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--cs-border);
            border-radius: var(--cs-radius-pill);
            background: var(--cs-surface);
            color: var(--cs-text-muted);
            cursor: pointer;
            flex: 0 0 auto;
        }


        .cs-sidebar-collapse:hover {
            background: var(--cs-surface-2);
            color: var(--cs-text);
        }


        .cs-sidebar-collapse .cs-sidebar-open-icon {
            display: none;
        }


        html[data-cs-sidebar="collapsed"] .cs-sidebar-collapse {
            width: 34px;
            height: 34px;
            border: 0;
            background: var(--cs-brand);
            color: #ffffff;
            box-shadow: 0 8px 16px -8px var(--cs-brand-ring);
        }


        html[data-cs-sidebar="collapsed"] .cs-sidebar-collapse .cs-sidebar-close-icon {
            display: none;
        }


        html[data-cs-sidebar="collapsed"] .cs-sidebar-collapse .cs-sidebar-open-icon {
            display: inline-flex;
        }


        .cs-nav {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }


        .cs-nav-sub {
            display: grid;
            gap: 2px;
            margin: 2px 0 6px 22px;
        }
        .cs-nav-sublink {
            display: block;
            padding: 7px 10px;
            border-radius: 6px;
            color: var(--cs-text-muted);
            font-size: 13px;
            text-decoration: none;
        }
        .cs-nav-sublink.active,
        .cs-nav-sublink:hover {
            background: var(--cs-surface-2);
            color: var(--cs-text);
        }
        html[data-cs-sidebar="collapsed"] .cs-nav-sub { display: none; }
        .cs-nav-details { margin: 0; }
        .cs-nav-details summary { list-style: none; cursor: pointer; }
        .cs-nav-details summary::-webkit-details-marker { display: none; }

        .cs-nav-link {
            position: relative;
            min-height: 44px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 12px;
            border-radius: var(--cs-radius-md);
            white-space: nowrap;
            color: var(--cs-text-muted);
            font-size: 13.5px;
            font-weight: 550;
            text-decoration: none;
            transition:
                background .16s var(--cs-ease),
                color .16s var(--cs-ease);
        }


        .cs-nav-icon {
            width: 30px;
            height: 30px;
            flex: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--cs-radius-sm);
            background: var(--cs-surface-2);
            color: var(--cs-text-subtle);
            transition:
                background .16s var(--cs-ease),
                color .16s var(--cs-ease),
                box-shadow .16s var(--cs-ease);
        }

        .cs-nav-icon svg {
            display: block;
            flex: none;
        }


        .cs-nav-text {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }


        .cs-nav-arrow {
            margin-left: auto;
            display: inline-flex;
            color: var(--cs-text-subtle);
            opacity: 0;
            transform: translateX(-3px);
            transition:
                opacity .16s var(--cs-ease),
                transform .16s var(--cs-ease);
        }


        .cs-nav-link:hover {
            background: var(--cs-surface-2);
            color: var(--cs-text);
        }


        .cs-nav-link:hover .cs-nav-icon {
            background: var(--cs-surface);
            color: var(--cs-brand);
            box-shadow: var(--cs-shadow-xs);
        }


        .cs-nav-link:hover .cs-nav-arrow {
            opacity: 1;
            transform: none;
        }


        .cs-nav-link.active {
            background: var(--cs-brand-soft);
            color: var(--cs-brand-deep);
            font-weight: 650;
        }


        .cs-nav-link.active .cs-nav-icon {
            background: linear-gradient(140deg, var(--cs-brand), var(--cs-brand-strong));
            color: #ffffff;
            box-shadow: 0 6px 14px -6px var(--cs-brand-ring);
        }


        .cs-nav-link.active .cs-nav-arrow {
            opacity: 1;
            transform: none;
            color: var(--cs-brand);
        }


        .cs-nav-link.active::before {
            content: '';
            position: absolute;
            left: -14px;
            top: 11px;
            bottom: 11px;
            width: 3px;
            border-radius: 0 var(--cs-radius-pill) var(--cs-radius-pill) 0;
            background: var(--cs-brand);
        }


        .cs-nav-link:focus-visible {
            outline: 2px solid var(--cs-brand);
            outline-offset: 2px;
        }


        .cs-nav-link.disabled {
            cursor: default;
            color: var(--cs-text-subtle);
        }


        .cs-nav-link.disabled:hover {
            background: transparent;
            color: var(--cs-text-subtle);
        }


        .cs-nav-link.disabled:hover .cs-nav-icon {
            background: var(--cs-surface-2);
            color: var(--cs-text-subtle);
            box-shadow: none;
        }


        .cs-nav-badge {
            margin-left: auto;
            padding: 3px 8px;
            border-radius: var(--cs-radius-pill);
            background: var(--cs-surface-2);
            color: var(--cs-text-subtle);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .03em;
        }


        /* =====================================================
           CONTENT
        ===================================================== */

        .cs-content {
            flex: 1 1 auto;
            min-width: 0;
            min-height: 0;
            width: auto;
            max-width: 100%;
            height: 100%;
            margin: 0;
            padding: 26px 28px 44px;
            overflow-x: auto;
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            container-type: inline-size;
            container-name: cs-page;
        }


        .cs-content .cs-an-wrap,
        .cs-content .cs-auto-wrap,
        .cs-content .cs-kb-wrap,
        .cs-content .cs-csat-wrap,
        .cs-content .cs-sla-wrap {
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }


        .cs-content .cs-an-grid > *,
        .cs-content .cs-auto-grid > *,
        .cs-content .cs-kb-grid > *,
        .cs-content .cs-sla-grid > * {
            min-width: 0;
        }


        .cs-content .cs-an-card,
        .cs-content .cs-auto-card,
        .cs-content .cs-kb-card,
        .cs-content .cs-csat-card,
        .cs-content .cs-sla-card,
        .cs-content .cs-kb-table-wrap {
            max-width: 100%;
            min-width: 0;
            overflow-x: auto;
        }


        .cs-content .cs-an-line {
            max-width: 100%;
            height: auto;
        }


        @container cs-page (max-width: 1250px) {
            .summary-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            }
        }


        @container cs-page (max-width: 980px) {
            .cs-an-grid,
            .cs-auto-grid,
            .cs-kb-grid,
            .cs-sla-grid,
            .cs-csat-form,
            .dashboard-grid,
            .lower-grid,
            .ticket-detail-grid {
                grid-template-columns: 1fr !important;
            }

            .cs-csat-kpis,
            .cs-csat-filters {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }


        @container cs-page (max-width: 640px) {
            .cs-csat-kpis,
            .cs-csat-filters,
            .cs-an-filters,
            .cs-an-kpis,
            .cs-an-form-row,
            .cs-kb-kpis,
            .cs-kb-row,
            .cs-kb-filters,
            .cs-sla-kpis,
            .cs-sla-row,
            .cs-sla-filters,
            .cs-sla-day,
            .cs-ac-grid,
            .cs-ac-permission-groups,
            .cs-ac-form-row,
            .cs-ac-scope-row,
            .cs-ac-people-tools,
            .ticket-sidebar {
                grid-template-columns: 1fr !important;
            }

            .cs-an-bar-row {
                grid-template-columns: minmax(0, 1fr) 48px !important;
            }

            .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }

            .dashboard-header {
                flex-direction: column;
            }
        }


        @container cs-page (max-width: 430px) {
            .summary-grid,
            .snapshot-grid {
                grid-template-columns: 1fr !important;
            }
        }


        /* =====================================================
           MOBILE DRAWER SCRIM
        ===================================================== */

        .cs-scrim {
            position: fixed;
            inset: 0;
            z-index: 105;
            background: rgba(15, 23, 42, .42);
            backdrop-filter: blur(2px);
            opacity: 0;
            visibility: hidden;
            transition:
                opacity .22s var(--cs-ease),
                visibility .22s var(--cs-ease);
        }


        /* =====================================================
           BASE LAYER FOR PAGE CONTENT
           Zero specificity via :where() so every existing page
           rule still wins. This only upgrades what pages leave
           unstyled.
        ===================================================== */

        :where(.cs-content) {
            color: var(--cs-text);
        }

        :where(.cs-content h1) {
            font-size: 24px;
            font-weight: 750;
            letter-spacing: -.015em;
        }

        :where(.cs-content h2) {
            font-size: 19px;
            font-weight: 700;
        }

        :where(.cs-content h3) {
            font-size: 16px;
            font-weight: 700;
        }

        :where(.cs-content h4, .cs-content h5) {
            font-size: 14px;
            font-weight: 650;
        }

        :where(.cs-content p, .cs-content li, .cs-content td, .cs-content dd) {
            font-size: 13.5px;
        }

        :where(.cs-content a) {
            color: var(--cs-brand-strong);
            text-decoration: none;
        }

        :where(.cs-content a:hover) {
            text-decoration: underline;
        }

        :where(.cs-content label) {
            font-size: 12.5px;
            font-weight: 600;
            color: var(--cs-text-muted);
        }

        :where(.cs-content code, .cs-content pre, .cs-content kbd) {
            font-family: var(--cs-font-mono);
            font-size: 12.5px;
        }

        :where(
            .cs-content input:not([type="checkbox"]):not([type="radio"]),
            .cs-content select,
            .cs-content textarea
        ) {
            min-height: 42px;
            padding: 9px 12px;
            border: 1px solid var(--cs-border-strong);
            border-radius: var(--cs-radius-sm);
            background: var(--cs-surface);
            color: var(--cs-text);
            font-family: inherit;
            font-size: 13.5px;
            outline: none;
        }

        :where(
            .cs-content input:focus,
            .cs-content select:focus,
            .cs-content textarea:focus
        ) {
            border-color: var(--cs-brand);
            box-shadow: 0 0 0 3px var(--cs-brand-ring);
        }

        :where(.cs-content button) {
            min-height: 40px;
            padding: 0 16px;
            border: 1px solid var(--cs-border-strong);
            border-radius: var(--cs-radius-sm);
            background: var(--cs-surface);
            color: var(--cs-text);
            font-family: inherit;
            font-size: 13px;
            font-weight: 650;
            cursor: pointer;
        }

        :where(.cs-content table) {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        :where(.cs-content th) {
            padding: var(--cs-row-pad-y) 14px;
            color: var(--cs-text-subtle);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            text-align: left;
            vertical-align: middle;
            background: var(--cs-surface-2);
        }

        :where(.cs-content td) {
            padding: var(--cs-row-pad-y) 14px;
            border-bottom: 1px solid var(--cs-border-soft);
            vertical-align: middle;
        }

        :where(.cs-content h1) {
            margin: 0 0 6px;
        }

        :where(.cs-content h2, .cs-content h3) {
            margin: 0 0 8px;
        }

        .cs-content :where([class*="table-wrap"], [class*="table-wrapper"]) {
            max-width: 100%;
            overflow-x: auto;
        }

        .cs-content ::selection {
            background: var(--cs-brand-soft-2);
            color: var(--cs-brand-deep);
        }

        .cs-content *:focus-visible {
            outline: 2px solid var(--cs-brand);
            outline-offset: 2px;
        }


        html[data-cs-theme="dark"] .cs-content {
            color: var(--cs-text);
        }

        html[data-cs-theme="dark"] .cs-content h1,
        html[data-cs-theme="dark"] .cs-content h2,
        html[data-cs-theme="dark"] .cs-content h3,
        html[data-cs-theme="dark"] .cs-content h4,
        html[data-cs-theme="dark"] .cs-content p,
        html[data-cs-theme="dark"] .cs-content li,
        html[data-cs-theme="dark"] .cs-content td,
        html[data-cs-theme="dark"] .cs-content th,
        html[data-cs-theme="dark"] .cs-content label {
            color: var(--cs-text);
        }

        html[data-cs-theme="dark"] .cs-content [class*="-card"],
        html[data-cs-theme="dark"] .cs-content [class*="-panel"],
        html[data-cs-theme="dark"] .cs-content [class*="-kpi"],
        html[data-cs-theme="dark"] .cs-content [class*="-hero"],
        html[data-cs-theme="dark"] .cs-content [class*="-toolbar"],
        html[data-cs-theme="dark"] .cs-content [class*="-empty"] {
            background-color: var(--cs-surface) !important;
            border-color: var(--cs-border) !important;
            color: var(--cs-text);
        }

        html[data-cs-theme="dark"] .cs-content th {
            background: var(--cs-surface-2);
            color: var(--cs-text-muted);
            border-color: var(--cs-border);
        }

        html[data-cs-theme="dark"] .cs-content td {
            border-color: var(--cs-border-soft);
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 1280px) {

            .cs-search-wrap {
                width: 250px;
            }

            .cs-page-chip {
                display: none;
            }
        }


        @media (max-width: 1024px) {

            .cs-sidebar-toggle-icon-menu {
                display: inline-flex;
            }

            .cs-sidebar-toggle-icon-panel {
                display: none;
            }

            .cs-main {
                display: flex;
                min-height: 0;
            }

            .cs-sidebar,
            html[data-cs-sidebar="collapsed"] .cs-sidebar {
                position: fixed;
                top: 0;
                left: 0;
                bottom: 0;
                z-index: 130;
                width: var(--cs-sidebar-w);
                min-width: 0;
                max-width: var(--cs-sidebar-w);
                flex: none;
                height: 100vh;
                padding: 16px 14px 14px;
                opacity: 1;
                overflow-x: hidden;
                overflow-y: auto;
                pointer-events: auto;
                border-right: 1px solid var(--cs-border);
                box-shadow: var(--cs-shadow-lg);
                transform: translateX(-104%);
                transition: transform .26s var(--cs-ease);
            }

            html[data-cs-sidebar="collapsed"] .cs-sidebar > * {
                min-width: calc(var(--cs-sidebar-w) - 28px);
            }

            .cs-content {
                width: 100%;
                max-width: 100%;
                height: 100%;
                min-height: 0;
            }

            .cs-sidebar-head {
                display: flex;
            }

            .cs-sidebar-collapse {
                display: none;
            }

            .cs-app.is-nav-open .cs-sidebar {
                transform: none;
            }

            .cs-app.is-nav-open .cs-scrim {
                opacity: 1;
                visibility: visible;
            }

            .cs-nav-link.active::before {
                left: -14px;
            }
        }


        @media (max-width: 860px) {

            .cs-header {
                gap: 10px;
                padding: 0 12px;
            }

            .cs-header-right {
                gap: 8px;
            }

            .cs-search-wrap {
                display: none;
            }

            .cs-brand-sub {
                display: none;
            }

            .cs-page-chip {
                display: none;
            }

            .cs-content {
                padding: 16px 14px 32px;
            }
        }


        @media (max-width: 560px) {

            :root {
                --cs-header-h: 62px;
            }

            .cs-user-text,
            .cs-header-divider {
                display: none;
            }

            .cs-brand-name {
                font-size: 14px;
            }

            .cs-content {
                padding: 14px 12px 28px;
            }
        }


        @media (max-width: 420px) {

            .cs-brand-text {
                display: none;
            }

            .cs-header {
                padding: 0 10px;
            }
        }


        @media (prefers-reduced-motion: reduce) {

            * {
                animation-duration: .001ms !important;
                transition-duration: .001ms !important;
            }

            html {
                scroll-behavior: auto;
            }
        }

    </style>

</head>


<body>


<div
    class="cs-app"
    id="csApp"
>


    <!-- =====================================================
         HEADER
    ====================================================== -->

    <header
        class="cs-header"
        id="csHeader"
    >


        <div class="cs-header-left">


            <button
                type="button"
                class="cs-menu-button"
                id="csMenuButton"
                aria-label="Close sidebar"
                aria-expanded="true"
                title="Close sidebar"
                onclick="csToggleNav()"
            >
                <span class="cs-sidebar-toggle-icon cs-sidebar-toggle-icon-panel">
                    <?= $csIcon('sidebar', 19) ?>
                </span>
                <span class="cs-sidebar-toggle-icon cs-sidebar-toggle-icon-menu">
                    <?= $csIcon('menu', 20) ?>
                </span>
            </button>


            <a
                href="<?= esc(
                    site_url('customer-support/dashboard')
                ) ?>"
                class="cs-brand"
            >

                <span class="cs-brand-mark">
                    <?= $csIcon('logo', 21) ?>
                </span>

                <span class="cs-brand-text">

                    <span class="cs-brand-name">
                        Customer Support
                    </span>

                    <span class="cs-brand-sub">
                        Service Desk
                    </span>

                </span>

            </a>


            <span class="cs-page-chip">
                <?= esc($pageTitle) ?>
            </span>


        </div>


        <div class="cs-header-right">


            <div class="cs-search-wrap" id="csSearchWrap">

                <span class="cs-search-icon">
                    <?= $csIcon('search', 17) ?>
                </span>

                <input
                    type="search"
                    class="cs-search"
                    id="csGlobalSearch"
                    placeholder="Search tickets, customers..."
                    autocomplete="off"
                    aria-label="Search tickets and customers"
                    aria-controls="csSearchPanel"
                    aria-expanded="false"
                >

                <div class="cs-search-panel" id="csSearchPanel" hidden role="listbox" aria-label="Search results"></div>

            </div>


            <button
                type="button"
                class="cs-icon-button cs-theme-button"
                id="csThemeButton"
                title="Dark theme"
                aria-label="Switch to dark theme"
                aria-pressed="false"
                onclick="csToggleTheme()"
            >
                <span class="cs-theme-icon cs-theme-icon-moon">
                    <?= $csIcon('moon', 19) ?>
                </span>
                <span class="cs-theme-icon cs-theme-icon-sun">
                    <?= $csIcon('sun', 19) ?>
                </span>
            </button>


            <?php if ($csNavVisible(array('permissions' => array('notification.view')))): ?>
            <?php
            $csNotifyReturnTo = '/' . ltrim((string) uri_string(), '/');
            if (strpos($csNotifyReturnTo, '/customer-support/notifications/preferences') !== false && isset($_GET['return_to'])) {
                $csNotifyReturnTo = (string) $_GET['return_to'];
            } else {
                $csNotifyQuery = $_GET;
                unset($csNotifyQuery['return_to']);
                $csNotifyQueryString = http_build_query($csNotifyQuery);
                if ($csNotifyQueryString !== '') {
                    $csNotifyReturnTo .= '?' . $csNotifyQueryString;
                }
            }
            ?>
            <div class="cs-notify-wrap" id="csNotifyWrap">
                <button
                    type="button"
                    class="cs-icon-button"
                    id="csNotifyButton"
                    title="Notifications"
                    aria-label="Notifications"
                    aria-expanded="false"
                    onclick="csToggleNotify(event)"
                >
                    <?= $csIcon('bell', 19) ?>
                    <span class="cs-notify-badge" id="csNotifyBadge" hidden>0</span>
                </button>
                <div class="cs-notify-panel" id="csNotifyPanel" hidden onclick="event.stopPropagation()">
                    <div class="cs-notify-head">
                        <strong>Notifications</strong>
                        <span class="cs-notify-tools">
                            <span class="cs-notify-count" id="csNotifyCount">0 unread</span>
                            <a class="cs-notify-pref" href="<?= esc(site_url('customer-support/settings/notifications') . '?return_to=' . rawurlencode($csNotifyReturnTo)) ?>" title="Notification preferences" aria-label="Notification preferences"><?= $csIcon('settings', 16) ?></a>
                        </span>
                    </div>
                    <div class="cs-notify-list" id="csNotifyList"></div>
                    <div class="cs-notify-foot">
                        <button type="button" onclick="csMarkAllNotify()">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5 9.2 17 19 7"/></svg>
                            Mark all read
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>


            <span class="cs-header-divider"></span>


            <div class="cs-user-wrap" id="csUserWrap">

                <button
                    type="button"
                    class="cs-user"
                    id="csUserButton"
                    aria-expanded="false"
                    aria-controls="csUserPanel"
                    title="Account"
                    onclick="csToggleUserPanel(event)"
                >

                    <span class="cs-avatar">
                        <?php if ($csAvatarUrl !== ''): ?>
                            <img src="<?= esc($csAvatarUrl) ?>" alt="" width="32" height="32">
                        <?php else: ?>
                            <?= esc($csInitials) ?>
                        <?php endif; ?>
                    </span>

                    <span class="cs-user-text">

                        <span class="cs-user-name">
                            <?= esc($csUserName) ?>
                        </span>

                        <span class="cs-user-role">
                            <?= esc($csUserRole) ?>
                        </span>

                    </span>

                </button>

                <div class="cs-user-panel" id="csUserPanel" hidden onclick="event.stopPropagation()">
                    <div class="cs-user-panel-head">
                        <span class="cs-avatar"><?php if ($csAvatarUrl !== ''): ?><img src="<?= esc($csAvatarUrl) ?>" alt="" width="32" height="32"><?php else: ?><?= esc($csInitials) ?><?php endif; ?></span>
                        <span>
                            <span class="cs-user-panel-name"><?= esc($csUserName) ?></span>
                            <span class="cs-user-panel-role"><?= esc($csUserRole) ?></span>
                        </span>
                    </div>
                    <dl>
                        <div>
                            <dt>Role</dt>
                            <dd><?= esc($csUserRole) ?></dd>
                        </div>
                        <?php if ($csUserEmail !== ''): ?>
                        <div>
                            <dt>Email</dt>
                            <dd><?= esc($csUserEmail) ?></dd>
                        </div>
                        <?php endif; ?>
                        <?php if ($csUserFactorId !== ''): ?>
                        <div>
                            <dt>User ID</dt>
                            <dd><?= esc($csUserFactorId) ?></dd>
                        </div>
                        <?php endif; ?>
                        <?php if ($csBrandLabel !== ''): ?>
                        <div>
                            <dt>Workspace</dt>
                            <dd><?= esc($csBrandLabel) ?></dd>
                        </div>
                        <?php endif; ?>
                    </dl>
                </div>

            </div>


        </div>


    </header>


    <!-- =====================================================
         MAIN
    ====================================================== -->

    <div class="cs-main">


        <!-- =================================================
             SIDEBAR
        ================================================== -->

        <aside
            class="cs-sidebar"
            id="csSidebar"
        >


            <div class="cs-sidebar-head">

                <span class="cs-section-label">
                    Navigation
                </span>

                <button
                    type="button"
                    class="cs-icon-button"
                    aria-label="Close navigation"
                    onclick="csCloseNav()"
                >
                    <?= $csIcon('close', 18) ?>
                </button>

            </div>


            <?php foreach ($csNavGroups as $csGroup): ?>

                <?php

                $csGroupItems = array();

                foreach ($csGroup['items'] as $csItem) {

                    if ($csNavVisible($csItem)) {
                        $csGroupItems[] = $csItem;
                    }
                }

                if (empty($csGroupItems)) {
                    continue;
                }

                ?>

                <div class="cs-nav-group">


                    <div class="cs-section-row">

                        <div class="cs-section-label">
                            <?= esc($csGroup['label']) ?>
                        </div>

                        <?php if (!isset($csCollapsePlaced)): ?>

                            <?php $csCollapsePlaced = true; ?>

                            <button
                                type="button"
                                class="cs-sidebar-collapse"
                                id="csSidebarCollapse"
                                aria-label="Close sidebar"
                                aria-expanded="true"
                                title="Close sidebar"
                                onclick="csToggleNav()"
                            >
                                <span class="cs-sidebar-close-icon">
                                    <?= $csIcon('sidebar', 16) ?>
                                </span>
                                <span class="cs-sidebar-open-icon">
                                    <?= $csIcon('chevron', 16) ?>
                                </span>
                            </button>

                        <?php endif; ?>

                    </div>


                    <nav class="cs-nav">

                        <?php foreach ($csGroupItems as $csItem): ?>

                            <?php

                            $csDisabled =
                                !empty($csItem['disabled']);

                            $csHref = $csDisabled
                                ? 'javascript:void(0)'
                                : site_url($csItem['url']);

                            $csActiveClass = $csDisabled
                                ? ''
                                : $isActive($csItem['pages']);

                            ?>

                            <?php
                            $csChildren = array();
                            if (!empty($csItem['children']) && is_array($csItem['children'])) {
                                foreach ($csItem['children'] as $csChild) {
                                    if ($csNavVisible($csChild)) {
                                        $csChildren[] = $csChild;
                                    }
                                }
                            }
                            ?>
                            <?php if (!empty($csChildren)): ?>
                            <details class="cs-nav-details" data-nav-key="access-control" <?= $csActiveClass !== '' ? 'open' : '' ?>>
                                <summary class="cs-nav-link <?= esc($csActiveClass) ?>" title="<?= esc($csItem['label'], 'attr') ?>">
                                    <span class="cs-nav-icon"><?= $csIcon($csItem['icon'], 17) ?></span>
                                    <span class="cs-nav-text"><?= esc($csItem['label']) ?></span>
                                    <span class="cs-nav-arrow"><?= $csIcon('chevron', 15) ?></span>
                                </summary>
                                <div class="cs-nav-sub">
                                    <?php foreach ($csChildren as $csChild): ?>
                                        <?php $csChildActive = $isActive($csChild['pages']); ?>
                                        <a class="cs-nav-sublink <?= esc($csChildActive) ?>" href="<?= esc(site_url($csChild['url'])) ?>" onclick="csCloseNav()" <?= $csChildActive !== '' ? 'aria-current="page"' : '' ?>><?= esc($csChild['label']) ?></a>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                            <?php else: ?>
                            <a
                                href="<?= esc($csHref) ?>"
                                class="cs-nav-link <?= esc($csActiveClass) ?><?= $csDisabled ? ' disabled' : '' ?>"
                                title="<?= esc($csItem['label'], 'attr') ?>"
                                <?php if ($csDisabled): ?>
                                    onclick="comingSoon(event, '<?= esc($csItem['label'], 'js') ?>')"
                                <?php else: ?>
                                    onclick="csCloseNav()"
                                <?php endif; ?>
                                <?php if ($csActiveClass !== ''): ?>
                                    aria-current="page"
                                <?php endif; ?>
                            >

                                <span class="cs-nav-icon">
                                    <?= $csIcon($csItem['icon'], 17) ?>
                                </span>

                                <span class="cs-nav-text">
                                    <?= esc($csItem['label']) ?>
                                </span>

                                <?php if (!empty($csItem['badge'])): ?>

                                    <span class="cs-nav-badge">
                                        <?= esc($csItem['badge']) ?>
                                    </span>

                                <?php else: ?>

                                    <span class="cs-nav-arrow">
                                        <?= $csIcon('chevron', 15) ?>
                                    </span>

                                <?php endif; ?>

                            </a>
                            <?php endif; ?>

                        <?php endforeach; ?>

                    </nav>


                </div>

            <?php endforeach; ?>


        </aside>

        <script>
        (function () {
            var items = document.querySelectorAll('.cs-nav-details');
            for (var i = 0; i < items.length; i++) {
                (function (item) {
                    var key = 'cs-nav-' + (item.getAttribute('data-nav-key') || 'item');
                    var stored = '';
                    try { stored = sessionStorage.getItem(key) || ''; } catch (e) {}
                    var active = item.querySelector('.active');
                    if (!active && stored === 'closed') item.removeAttribute('open');
                    if (stored === 'open') item.setAttribute('open', 'open');
                    item.addEventListener('toggle', function () {
                        try { sessionStorage.setItem(key, item.open ? 'open' : 'closed'); } catch (e) {}
                    });
                })(items[i]);
            }
        })();
        </script>


        <!-- =================================================
             PAGE CONTENT
        ================================================== -->

        <main
            class="cs-content"
            id="csContent"
        >

            <?php if (!empty($csApiEndpoint)): ?>
                <div id="csApiMount" data-endpoint="<?= esc($csApiEndpoint, 'attr') ?>">
                    <p id="csApiStatus" style="margin:24px 0;color:var(--cs-text-muted);font-size:14px;">Loading…</p>
                    <div id="csApiError" hidden style="margin:16px 0;padding:14px 16px;border:1px solid var(--cs-border-strong);border-radius:var(--cs-radius-xs);background:var(--cs-surface);color:var(--cs-text);">
                        <strong id="csApiErrorTitle">This page could not be loaded.</strong>
                        <p id="csApiErrorText" style="margin:6px 0 0;color:var(--cs-text-muted);">The data service did not respond. Navigation is still available.</p>
                    </div>
                    <div id="csApiBody"></div>
                </div>
                <script>
                (function () {
                    var mount = document.getElementById('csApiMount');
                    if (!mount || mount.getAttribute('data-started') === '1') {
                        return;
                    }
                    mount.setAttribute('data-started', '1');
                    var status = document.getElementById('csApiStatus');
                    var errorBox = document.getElementById('csApiError');
                    var errorTitle = document.getElementById('csApiErrorTitle');
                    var errorText = document.getElementById('csApiErrorText');
                    var body = document.getElementById('csApiBody');
                    var endpoint = mount.getAttribute('data-endpoint') || '';

                    function showError(title, text) {
                        if (status) {
                            status.setAttribute('hidden', 'hidden');
                        }
                        if (errorTitle) {
                            errorTitle.textContent = title;
                        }
                        if (errorText) {
                            errorText.textContent = text;
                        }
                        if (errorBox) {
                            errorBox.removeAttribute('hidden');
                        }
                    }

                    function runScripts(root) {
                        var scripts = root.querySelectorAll('script');
                        for (var i = 0; i < scripts.length; i++) {
                            var oldScript = scripts[i];
                            var script = document.createElement('script');
                            if (oldScript.src) {
                                script.src = oldScript.src;
                            } else {
                                script.text = oldScript.text || oldScript.textContent || '';
                            }
                            document.body.appendChild(script);
                        }
                    }

                    if (!endpoint || !window.fetch) {
                        showError('This page could not be loaded.', 'The data service is not available in this browser.');
                        return;
                    }

                    fetch(endpoint, {
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }).then(function (response) {
                        var type = response.headers.get('content-type') || '';
                        if (response.status === 401 || response.status === 403) {
                            return response.json().catch(function () {
                                return { success: false, message: '' };
                            }).then(function (data) {
                                var message = data && data.message ? data.message : '';
                                if (response.status === 401 || /sign in/i.test(message)) {
                                    showError('Your session has expired.', 'Sign in again, then reopen this page.');
                                } else {
                                    showError('You do not have permission to view this data.', message || 'The request was refused.');
                                }
                                return null;
                            });
                        }
                        if (!response.ok || type.indexOf('application/json') === -1) {
                            showError('This page could not be loaded.', 'The data service did not return the expected response. Navigation is still available.');
                            return null;
                        }
                        return response.json();
                    }).then(function (data) {
                        if (!data) {
                            return;
                        }
                        if (!data.success || typeof data.html !== 'string') {
                            showError('This page could not be loaded.', data.message || 'The data service returned an empty result.');
                            return;
                        }
                        if (status) {
                            status.setAttribute('hidden', 'hidden');
                        }
                        body.innerHTML = data.html;
                        runScripts(body);
                        if (typeof csApplyPersonalTables === 'function') {
                            csApplyPersonalTables();
                        }
                    }).catch(function () {
                        showError('This page could not be loaded.', 'The data service did not respond. Navigation is still available.');
                    });
                })();
                </script>
            <?php else: ?>
            <?php if (!empty($csApiEndpoint)): ?>
                <div id="csApiMount" data-endpoint="<?= esc($csApiEndpoint, 'attr') ?>">
                    <p id="csApiStatus" style="margin:24px 0;color:var(--cs-text-muted);font-size:14px;">Loading...</p>
                    <div id="csApiError" hidden style="margin:24px 0;padding:14px 16px;border:1px solid var(--cs-border);border-radius:8px;color:var(--cs-text);background:var(--cs-surface);">
                        <strong id="csApiErrorTitle">This page could not be loaded.</strong>
                        <p id="csApiErrorText" style="margin:6px 0 0;color:var(--cs-text-muted);">The data request failed. You can still use the navigation.</p>
                    </div>
                    <div id="csApiBody"></div>
                </div>
                <script>
                (function () {
                    var mount = document.getElementById('csApiMount');
                    if (!mount || mount.getAttribute('data-started') === '1') {
                        return;
                    }
                    mount.setAttribute('data-started', '1');
                    var status = document.getElementById('csApiStatus');
                    var errorBox = document.getElementById('csApiError');
                    var errorTitle = document.getElementById('csApiErrorTitle');
                    var errorText = document.getElementById('csApiErrorText');
                    var body = document.getElementById('csApiBody');
                    function showError(title, text) {
                        if (status) {
                            status.setAttribute('hidden', 'hidden');
                        }
                        if (errorTitle) {
                            errorTitle.textContent = title;
                        }
                        if (errorText) {
                            errorText.textContent = text;
                        }
                        if (errorBox) {
                            errorBox.removeAttribute('hidden');
                        }
                    }
                    function runScripts(root) {
                        var scripts = root.querySelectorAll('script');
                        for (var i = 0; i < scripts.length; i++) {
                            var oldScript = scripts[i];
                            var script = document.createElement('script');
                            if (oldScript.src) {
                                script.src = oldScript.src;
                            } else {
                                script.text = oldScript.text || oldScript.textContent || '';
                            }
                            document.body.appendChild(script);
                        }
                    }
                    fetch(mount.getAttribute('data-endpoint'), {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    }).then(function (response) {
                        var type = response.headers.get('Content-Type') || '';
                        if (response.status === 401 || type.indexOf('application/json') === -1) {
                            if (response.status === 401 || response.status === 302) {
                                showError('Your session has expired.', 'Sign in again, then reopen this page.');
                                return null;
                            }
                            showError('This page could not be loaded.', 'The data request did not return application data.');
                            return null;
                        }
                        return response.json().then(function (data) {
                            return { status: response.status, data: data };
                        });
                    }).then(function (result) {
                        if (!result) {
                            return;
                        }
                        if (!result.data || result.data.success !== true || typeof result.data.html !== 'string') {
                            var message = result.data && result.data.message
                                ? result.data.message
                                : 'You may not have permission to view this data.';
                            var title = result.status === 403 ? 'You do not have access to this data.' : 'This page could not be loaded.';
                            showError(title, message);
                            return;
                        }
                        if (status) {
                            status.setAttribute('hidden', 'hidden');
                        }
                        body.innerHTML = result.data.html;
                        runScripts(body);
                        if (typeof csApplyPersonalTables === 'function') {
                            csApplyPersonalTables();
                        }
                    }).catch(function () {
                        showError('This page could not be loaded.', 'The data request failed. You can still use the navigation.');
                    });
                }());
                </script>
            <?php else: ?>
            <?= view(
                $pageView,
                $pageData
            ) ?>
            <?php endif; ?>
            <?php endif; ?>

        </main>


    </div>


    <div
        class="cs-scrim"
        id="csScrim"
        onclick="csCloseNav()"
        aria-hidden="true"
    ></div>


</div>


<!-- =====================================================
     SHARED SKIN
     Loaded after the page views so one consistent surface,
     control and table treatment applies to every Customer
     Support screen. Visual properties only: no layout, no
     positioning, no behaviour.
====================================================== -->

<style>

    /* Surfaces ---------------------------------------- */

    .cs-content .dashboard-panel,
    .cs-content .summary-card,
    .cs-content .snapshot-card,
    .cs-content .ticket-table-wrapper,
    .cs-content .cs-ticket-table-card,
    .cs-content .cs-ticket-filter-panel,
    .cs-content .cs-stat-card,
    .cs-content .cs-customer-card,
    .cs-content .cs-table-wrap,
    .cs-content .cs-team-summary-card,
    .cs-content .cs-team-table-card,
    .cs-content .cs-team-detail-card,
    .cs-content .cs-team-detail-stat,
    .cs-content .cs-detail-card,
    .cs-content .cs-profile-card,
    .cs-content .cs-company-card,
    .cs-content .cs-auto-card,
    .cs-content .cs-ac-role-card,
    .cs-content .cs-ac-table-wrap,
    .cs-content .cs-email-card,
    .cs-content .cs-email-stat,
    .cs-content .cs-sla-card,
    .cs-content .cs-sla-kpi,
    .cs-content .cs-an-card,
    .cs-content .cs-an-kpi,
    .cs-content .ticket-side-panel,
    .cs-content .ticket-conversation,
    .cs-content .ticket-source-panel,
    .cs-content .ticket-detail-heading,
    .cs-content .panel {
        border: 1px solid var(--cs-border);
        border-radius: var(--cs-radius-lg);
        background: var(--cs-surface);
        box-shadow: var(--cs-shadow-sm);
    }


    .cs-content .summary-card,
    .cs-content .snapshot-card,
    .cs-content .cs-stat-card,
    .cs-content .cs-team-summary-card,
    .cs-content .cs-team-detail-stat,
    .cs-content .cs-email-stat,
    .cs-content .cs-sla-kpi {
        transition:
            box-shadow .18s var(--cs-ease),
            transform .18s var(--cs-ease),
            border-color .18s var(--cs-ease);
    }


    .cs-content .summary-card:hover,
    .cs-content .snapshot-card:hover,
    .cs-content .cs-stat-card:hover,
    .cs-content .cs-team-summary-card:hover,
    .cs-content .cs-team-detail-stat:hover,
    .cs-content .cs-email-stat:hover,
    .cs-content .cs-sla-kpi:hover {
        border-color: var(--cs-brand-soft-2);
        box-shadow: var(--cs-shadow-md);
        transform: translateY(-2px);
    }


    /* Form controls ----------------------------------- */

    .cs-content input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="submit"]):not([type="button"]),
    .cs-content select {
        height: auto;
        min-height: 42px;
        padding: 10px 12px;
        border: 1px solid var(--cs-border-strong);
        border-radius: var(--cs-radius-sm);
        background: var(--cs-surface);
        color: var(--cs-text);
        font-family: inherit;
        line-height: 1.4;
        box-shadow: var(--cs-shadow-xs);
        transition:
            border-color .16s var(--cs-ease),
            box-shadow .16s var(--cs-ease);
    }


    .cs-content textarea {
        padding: 11px 12px;
        border: 1px solid var(--cs-border-strong);
        border-radius: var(--cs-radius-sm);
        background: var(--cs-surface);
        color: var(--cs-text);
        font-family: inherit;
        line-height: 1.55;
        box-shadow: var(--cs-shadow-xs);
        transition:
            border-color .16s var(--cs-ease),
            box-shadow .16s var(--cs-ease);
    }


    .cs-content select {
        appearance: none;
        -webkit-appearance: none;
        padding-right: 34px;
        background-image:
            url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2355627a' stroke-width='1.9' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9.5 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
        background-size: 16px 16px;
        cursor: pointer;
    }


    .cs-content input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="submit"]):not([type="button"]):hover,
    .cs-content select:hover,
    .cs-content textarea:hover {
        border-color: #b9c2d4;
    }


    .cs-content input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="submit"]):not([type="button"]):focus,
    .cs-content select:focus,
    .cs-content textarea:focus {
        outline: none;
        border-color: var(--cs-brand);
        box-shadow: 0 0 0 3px var(--cs-brand-ring);
    }


    .cs-content input::placeholder,
    .cs-content textarea::placeholder {
        color: var(--cs-text-subtle);
    }


    .cs-content input[type="checkbox"],
    .cs-content input[type="radio"] {
        width: 17px;
        height: 17px;
        accent-color: var(--cs-brand);
        cursor: pointer;
    }


    .cs-content input:disabled,
    .cs-content select:disabled,
    .cs-content textarea:disabled {
        background: var(--cs-surface-2);
        color: var(--cs-text-subtle);
        cursor: not-allowed;
    }


    /* Buttons ----------------------------------------- */

    .cs-content .dashboard-button,
    .cs-content .cs-primary-button,
    .cs-content .cs-secondary-button,
    .cs-content .cs-action-button,
    .cs-content .cs-ticket-btn,
    .cs-content .cs-ticket-reset,
    .cs-content .cs-ticket-modal-submit,
    .cs-content .cs-ticket-modal-cancel,
    .cs-content .cs-teams-btn,
    .cs-content .cs-team-reset,
    .cs-content .cs-create-team-btn,
    .cs-content .cs-edit-team-btn,
    .cs-content .cs-team-detail-btn,
    .cs-content .cs-detail-button,
    .cs-content .cs-auto-btn,
    .cs-content .cs-ac-button,
    .cs-content .cs-sla-btn,
    .cs-content .cs-email-btn,
    .cs-content .sla-advanced-btn,
    .cs-content .ticket-detail-button,
    .cs-content .assignment-submit,
    .cs-content .assignment-cancel,
    .cs-content .send-button,
    .cs-content .attach-button,
    .cs-content .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 40px;
        border-radius: var(--cs-radius-sm);
        font-family: inherit;
        font-weight: 650;
        letter-spacing: .005em;
        vertical-align: middle;
        cursor: pointer;
        transition:
            background .16s var(--cs-ease),
            border-color .16s var(--cs-ease),
            color .16s var(--cs-ease),
            box-shadow .16s var(--cs-ease),
            transform .16s var(--cs-ease);
    }


    .cs-content .dashboard-button:hover,
    .cs-content .cs-primary-button:hover,
    .cs-content .cs-secondary-button:hover,
    .cs-content .cs-action-button:hover,
    .cs-content .cs-ticket-btn:hover,
    .cs-content .cs-teams-btn:hover,
    .cs-content .cs-team-detail-btn:hover,
    .cs-content .cs-detail-button:hover,
    .cs-content .cs-auto-btn:hover,
    .cs-content .cs-ac-button:hover,
    .cs-content .cs-sla-btn:hover,
    .cs-content .cs-email-btn:hover,
    .cs-content .sla-advanced-btn:hover,
    .cs-content .ticket-detail-button:hover,
    .cs-content .send-button:hover,
    .cs-content .btn:hover {
        box-shadow: var(--cs-shadow-sm);
        transform: translateY(-1px);
    }


    .cs-content .dashboard-button:active,
    .cs-content .cs-primary-button:active,
    .cs-content .cs-secondary-button:active,
    .cs-content .cs-ticket-btn:active,
    .cs-content .cs-teams-btn:active,
    .cs-content .cs-auto-btn:active,
    .cs-content .cs-ac-button:active,
    .cs-content .cs-sla-btn:active,
    .cs-content .cs-email-btn:active,
    .cs-content .ticket-detail-button:active,
    .cs-content .btn:active {
        transform: none;
        box-shadow: none;
    }


    .cs-content button:disabled {
        opacity: .55;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }


    /* Tables ------------------------------------------ */

    .cs-content .ticket-table th,
    .cs-content .cs-customer-table th,
    .cs-content .cs-ticket-table th,
    .cs-content .cs-team-table th,
    .cs-content .cs-ac-table th,
    .cs-content .cs-auto-table th,
    .cs-content .cs-sla-table th,
    .cs-content .cs-email-table th {
        padding: var(--cs-row-pad-y) 14px;
        background: var(--cs-surface-2);
        border-bottom: 1px solid var(--cs-border);
        letter-spacing: .07em;
        text-transform: uppercase;
        vertical-align: middle;
        white-space: nowrap;
    }


    .cs-content .ticket-table td,
    .cs-content .cs-customer-table td,
    .cs-content .cs-ticket-table td,
    .cs-content .cs-team-table td,
    .cs-content .cs-ac-table td,
    .cs-content .cs-auto-table td,
    .cs-content .cs-sla-table td,
    .cs-content .cs-email-table td {
        padding: var(--cs-row-pad-y) 14px;
        border-bottom: 1px solid var(--cs-border-soft);
        vertical-align: middle;
    }


    .cs-content .ticket-table tbody tr,
    .cs-content .cs-customer-table tbody tr,
    .cs-content .cs-ticket-table tbody tr,
    .cs-content .cs-team-table tbody tr,
    .cs-content .cs-ac-table tbody tr,
    .cs-content .cs-auto-table tbody tr,
    .cs-content .cs-sla-table tbody tr,
    .cs-content .cs-email-table tbody tr {
        transition: background .14s var(--cs-ease);
    }


    .cs-content .ticket-table tbody tr:hover,
    .cs-content .cs-customer-table tbody tr:hover,
    .cs-content .cs-ticket-table tbody tr:hover,
    .cs-content .cs-team-table tbody tr:hover,
    .cs-content .cs-ac-table tbody tr:hover,
    .cs-content .cs-auto-table tbody tr:hover,
    .cs-content .cs-sla-table tbody tr:hover,
    .cs-content .cs-email-table tbody tr:hover {
        background: var(--cs-surface-2);
    }


    /* Tabs, chips and pills --------------------------- */

    .cs-content .cs-ticket-tab,
    .cs-content .cs-auto-tab,
    .cs-content .cs-sla-tab,
    .cs-content .composer-tab {
        border-radius: var(--cs-radius-pill);
        font-weight: 650;
        transition:
            background .16s var(--cs-ease),
            color .16s var(--cs-ease),
            border-color .16s var(--cs-ease);
    }


    .cs-content .cs-badge,
    .cs-content .cs-sla-chip,
    .cs-content .status-badge,
    .cs-content .priority-badge,
    .cs-content .ticket-meta-pill,
    .cs-content .cs-ac-badge,
    .cs-content .cs-ac-role-pill {
        border-radius: var(--cs-radius-pill);
        letter-spacing: .02em;
    }


    /* Modals ------------------------------------------ */

    .cs-content .cs-modal-backdrop,
    .cs-content .cs-ticket-modal-backdrop,
    .cs-content .cs-create-team-overlay,
    .cs-content .cs-edit-team-overlay,
    .cs-content .assignment-modal-backdrop,
    .cs-content .cs-modal,
    .cs-content .modal {
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(3px);
    }


    .cs-content .cs-modal-box,
    .cs-content .cs-ticket-modal,
    .cs-content .cs-create-team-modal,
    .cs-content .cs-edit-team-modal,
    .cs-content .assignment-modal,
    .cs-content .modal-card {
        border-radius: var(--cs-radius-xl);
        box-shadow: var(--cs-shadow-lg);
    }


    /* Alerts and icon alignment ----------------------- */

    .cs-content .cs-email-notice,
    .cs-content .cs-notice,
    .cs-content .cs-team-alert,
    .cs-content .ticket-alert,
    .cs-content .cs-auto-alert,
    .cs-content .cs-sla-alert,
    .cs-content .cs-ac-alert,
    .cs-content .cs-page-alert,
    .cs-content .notice {
        border-radius: var(--cs-radius-md);
        line-height: 1.5;
    }


    /* Only alerts that carry an icon become icon rows, so text
       only banners keep their original inline flow. */

    .cs-content .cs-email-notice:has(svg),
    .cs-content .cs-notice:has(svg),
    .cs-content .cs-team-alert:has(svg),
    .cs-content .ticket-alert:has(svg),
    .cs-content .cs-auto-alert:has(svg),
    .cs-content .cs-ac-alert:has(svg),
    .cs-content .notice:has(svg) {
        display: flex;
        align-items: center;
        gap: 10px;
    }


    .cs-content svg {
        flex: 0 0 auto;
    }


    .cs-content .summary-icon svg,
    .cs-content .cs-empty-icon svg,
    .cs-content .cs-ticket-empty-icon svg,
    .cs-content .cs-ticket-search-icon svg {
        display: block;
    }


    /* Search fields keep room for their leading icon.
       Must beat .cs-content input:not(...) padding: 10px 12px. */

    .cs-content .cs-ticket-search-wrap input.cs-ticket-search:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="submit"]):not([type="button"]) {
        padding-top: 0;
        padding-right: 12px;
        padding-bottom: 0;
        padding-left: 44px;
    }


    .cs-content .cs-ticket-search-icon {
        position: absolute;
        left: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }


    .cs-content .ticket-detail-back,
    .cs-content .cs-back-link,
    .cs-content .cs-team-back,
    .cs-content .cs-routing-back {
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }


    /* Scrollable regions ------------------------------ */

    .cs-content .cs-table-wrap,
    .cs-content .ticket-table-wrapper,
    .cs-content .cs-ticket-table-wrapper,
    .cs-content .cs-team-table-wrapper,
    .cs-content .cs-ac-table-wrap,
    .cs-content .cs-email-table-wrap,
    .cs-content .cs-sla-wrap {
        scrollbar-width: thin;
        scrollbar-color: var(--cs-border-strong) transparent;
    }


    .cs-content ::-webkit-scrollbar {
        width: 10px;
        height: 10px;
    }


    .cs-content ::-webkit-scrollbar-thumb {
        border: 3px solid transparent;
        border-radius: var(--cs-radius-pill);
        background: var(--cs-border-strong);
        background-clip: content-box;
    }


    .cs-content ::-webkit-scrollbar-thumb:hover {
        background: #b9c2d4;
        background-clip: content-box;
    }


    /* Dark theme: page views set slate ink that stays dark after the
       surface becomes dark. Retint that ink only. Leave status, SLA,
       priority and badge chips on their own light backgrounds. */

    html[data-cs-theme="dark"] .cs-content :is(
        h1, h2, h3, h4, h5,
        p, li, td, th, label,
        span, small, strong, b, div, dt, dd
    ):not([class*="status"]):not([class*="sla"]):not([class*="badge"]):not([class*="pill"]):not([class*="priority"]):not([class*="btn"]):not([class*="button"]) {
        color: var(--cs-text);
    }

    html[data-cs-theme="dark"] .cs-content :is(
        [class*="note"],
        [class*="meta"],
        [class*="muted"],
        [class*="description"],
        [class*="subtle"],
        [class*="hint"],
        .summary-label,
        .summary-note,
        .team-total,
        .team-meta,
        .cs-stat-label,
        .cs-stat-note,
        .cs-customer-code,
        .cs-company-name,
        .dashboard-description
    ):not([class*="status"]):not([class*="badge"]):not([class*="pill"]) {
        color: var(--cs-text-muted);
    }

    html[data-cs-theme="dark"] .cs-content .summary-icon,
    html[data-cs-theme="dark"] .cs-content .cs-empty-icon,
    html[data-cs-theme="dark"] .cs-content .cs-ticket-empty-icon {
        background: var(--cs-surface-3);
        color: var(--cs-text-muted);
    }

    html[data-cs-theme="dark"] .cs-content .team-progress {
        background: var(--cs-surface-3);
    }

    html[data-cs-theme="dark"] .cs-content .dashboard-button:not(.primary),
    html[data-cs-theme="dark"] .cs-content .cs-action-button:not(.danger),
    html[data-cs-theme="dark"] .cs-content .cs-ticket-btn:not(.cs-ticket-btn-primary),
    html[data-cs-theme="dark"] .cs-content .cs-teams-btn:not(.cs-teams-btn-primary),
    html[data-cs-theme="dark"] .cs-content .cs-secondary-button,
    html[data-cs-theme="dark"] .cs-content .cs-ticket-modal-cancel,
    html[data-cs-theme="dark"] .cs-content .assignment-cancel {
        background: var(--cs-surface-2);
        color: var(--cs-text);
        border-color: var(--cs-border-strong);
    }

    html[data-cs-theme="dark"] .cs-content .cs-action-button.danger {
        background: rgba(239, 68, 68, .14);
        color: #fecaca;
        border-color: rgba(248, 113, 113, .45);
    }

    html[data-cs-theme="dark"] .cs-content select {
        background-image:
            url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23a7b4cc' stroke-width='1.9' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9.5 6 6 6-6'/%3E%3C/svg%3E");
    }

    html[data-cs-theme="dark"] .cs-content .cs-email-info {
        background: rgba(99, 102, 241, .18);
        border-color: rgba(165, 180, 252, .45);
        color: #e0e7ff;
    }

    html[data-cs-theme="dark"] .cs-content .cs-email-info :is(strong, span, code, p) {
        color: #e0e7ff;
    }

    html[data-cs-theme="dark"] .cs-content .cs-email-warning {
        background: rgba(245, 158, 11, .16);
        border-color: rgba(253, 230, 138, .4);
        color: #fde68a;
    }

    html[data-cs-theme="dark"] .cs-content .cs-email-warning :is(strong, span, code, p) {
        color: #fde68a;
    }

    html[data-cs-theme="dark"] .cs-content .cs-email-notice.success {
        background: rgba(16, 185, 129, .16);
        border-color: rgba(110, 231, 183, .4);
        color: #6ee7b7;
    }

    html[data-cs-theme="dark"] .cs-content .cs-email-notice.error {
        background: rgba(239, 68, 68, .16);
        border-color: rgba(252, 165, 165, .4);
        color: #fecaca;
    }

    html[data-cs-theme="dark"] .cs-content .cs-email-notice :is(span, strong) {
        color: inherit;
    }

    html[data-cs-theme="dark"] .cs-content .cs-email-btn:not(.primary) {
        background: var(--cs-surface-2);
        color: var(--cs-text);
        border-color: var(--cs-border-strong);
    }

</style>


<script>

<?php
$csNotifySvg = function ($body) {
    return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
};
$csNotifyIcons = array(
    'ticket.created' => array('tone' => 'blue', 'svg' => $csNotifySvg('<path d="M7 3.5h7l4 4V20a1.5 1.5 0 0 1-1.5 1.5H7A1.5 1.5 0 0 1 5.5 20V5A1.5 1.5 0 0 1 7 3.5z"/><path d="M14 3.5V8h4.5"/><path d="M12 11.5v5M9.5 14h5"/>')),
    'ticket.assigned' => array('tone' => 'blue', 'svg' => $csNotifySvg('<circle cx="9" cy="8" r="3"/><path d="M3.8 19v-1A4.2 4.2 0 0 1 8 13.8h2"/><path d="M15 13.5 19 17.5 15 21.5"/><path d="M12.5 17.5H19"/>')),
    'ticket.reassigned' => array('tone' => 'blue', 'svg' => $csNotifySvg('<circle cx="9" cy="8" r="3"/><path d="M3.8 19v-1A4.2 4.2 0 0 1 8 13.8h2"/><path d="M15 13.5 19 17.5 15 21.5"/><path d="M12.5 17.5H19"/>')),
    'ticket.unassigned' => array('tone' => 'gray', 'svg' => $csNotifySvg('<circle cx="9" cy="8" r="3"/><path d="M3.8 19v-1A4.2 4.2 0 0 1 8 13.8h2"/><path d="M14.5 16.5h6"/>')),
    'ticket.customer_replied' => array('tone' => 'green', 'svg' => $csNotifySvg('<path d="M6 16.5 4 20V6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v7A2.5 2.5 0 0 1 17.5 16H8z"/>')),
    'ticket.agent_replied' => array('tone' => 'green', 'svg' => $csNotifySvg('<path d="M5 6.5A2.5 2.5 0 0 1 7.5 4h9A2.5 2.5 0 0 1 19 6.5v6A2.5 2.5 0 0 1 16.5 15H8l-3 3z"/><path d="M8.5 10.2 10.5 12l4-4"/>')),
    'ticket.status_changed' => array('tone' => 'blue', 'svg' => $csNotifySvg('<path d="M20 12a8 8 0 0 1-13.4 5.9"/><path d="M4 12a8 8 0 0 1 13.4-5.9"/><path d="M16.2 4.2V8H20"/><path d="M7.8 19.8V16H4"/>')),
    'ticket.mentioned' => array('tone' => 'purple', 'svg' => $csNotifySvg('<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="3"/><path d="M15 12v1.4a2.2 2.2 0 1 0 1.5-2.1"/>')),
    'ticket.followed' => array('tone' => 'gray', 'svg' => $csNotifySvg('<path d="M2.8 12S6.6 6.8 12 6.8 21.2 12 21.2 12 17.4 17.2 12 17.2 2.8 12 2.8 12z"/><circle cx="12" cy="12" r="2.4"/>')),
    'sla.at_risk' => array('tone' => 'orange', 'svg' => $csNotifySvg('<path d="M12 4.2 20.6 19H3.4z"/><path d="M12 9.5v4.2"/><path d="M12 16.6h.01"/>')),
    'sla.breached' => array('tone' => 'red', 'svg' => $csNotifySvg('<circle cx="12" cy="13" r="6.5"/><path d="M12 10v3.4l2 1.4"/><path d="M8 5.2 6.8 4M16 5.2 17.2 4M12 3.2v1.6"/>')),
    'escalation.triggered' => array('tone' => 'orange', 'svg' => $csNotifySvg('<path d="M12 19V6"/><path d="M6.5 11.2 12 5.7l5.5 5.5"/><path d="M5 19.5h14"/>')),
    'csat.low_rating' => array('tone' => 'red', 'svg' => $csNotifySvg('<circle cx="12" cy="12" r="8"/><path d="M8.6 10h.01M15.4 10h.01"/><path d="M8.6 15.6c1.1-1.2 2.3-1.7 3.4-1.7s2.3.5 3.4 1.7"/>')),
    'kb.review_requested' => array('tone' => 'purple', 'svg' => $csNotifySvg('<path d="M5 5.5A2.5 2.5 0 0 1 7.5 3H19v16H7.5A2.5 2.5 0 0 0 5 21.5z"/><path d="M5 5.5A2.5 2.5 0 0 1 7.5 8H19"/>')),
    'kb.published' => array('tone' => 'purple', 'svg' => $csNotifySvg('<path d="M5 5.5A2.5 2.5 0 0 1 7.5 3H19v16H7.5A2.5 2.5 0 0 0 5 21.5z"/><path d="M9 12.2 11 14.2 15 10"/>')),
    'automation.failed' => array('tone' => 'red', 'svg' => $csNotifySvg('<circle cx="11" cy="13" r="2.6"/><path d="M11 6.2v1.5M11 18.3v1.5M5.6 7.6l1.1 1.1M15.3 17.3l1.1 1.1M4.2 13h1.5M16.3 13h1.5M5.6 18.4l1.1-1.1M15.3 8.7l1.1-1.1"/><path d="M18.2 5.2v2.6"/><path d="M18.2 9.6h.01"/>')),
    'automation.send_notification' => array('tone' => 'blue', 'svg' => $csNotifySvg('<path d="M13 3.2 5.8 13.2H11L10.2 20.8 18.2 10.2H13z"/>')),
    '*' => array('tone' => 'gray', 'svg' => $csNotifySvg('<path d="M6 16.2h12l-1.2-1.8V11a4.8 4.8 0 0 0-9.6 0v3.4z"/><path d="M10 18.4a2 2 0 0 0 4 0"/>'))
);
?>
window.csPersonal = {
    owner: <?= json_encode($csPrefOwner) ?>,
    saveUrl: <?= json_encode(site_url('customer-support/settings/preference')) ?>,
    csrfName: <?= json_encode(csrf_token()) ?>,
    csrfHash: <?= json_encode(csrf_hash()) ?>,
    columns: <?= json_encode(isset($csShellPrefs['work.columns']) && is_array($csShellPrefs['work.columns']) ? $csShellPrefs['work.columns'] : array()) ?>,
    rows: <?= json_encode(isset($csShellPrefs['work.rows']) ? (string) $csShellPrefs['work.rows'] : '') ?>,
    rememberFilters: <?= !empty($csShellPrefs['work.remember_filters']) ? 'true' : 'false' ?>,
    rememberSort: <?= !empty($csShellPrefs['work.remember_sort']) ? 'true' : 'false' ?>,
    ticketView: <?= json_encode(isset($csShellPrefs['work.ticket_view']) ? (string) $csShellPrefs['work.ticket_view'] : '') ?>,
    ticketTab: <?= json_encode(isset($csShellPrefs['work.ticket_tab']) ? (string) $csShellPrefs['work.ticket_tab'] : '') ?>,
    displayName: <?= json_encode(isset($csShellPrefs['profile.display_name']) ? (string) $csShellPrefs['profile.display_name'] : '') ?>,
    signature: <?= json_encode(isset($csShellPrefs['profile.signature']) ? (string) $csShellPrefs['profile.signature'] : '') ?>,
    avatarMode: <?= json_encode($csAvatarMode !== '' ? $csAvatarMode : '') ?>,
    avatarUrl: <?= json_encode($csAvatarUrl) ?>
};

window.CustomerSupportPreferences = {
    applyTheme: function (value) {
        var theme = value;
        if (theme !== 'dark' && theme !== 'light') {
            theme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-cs-theme', theme);
        if (typeof csSyncChrome === 'function') {
            csSyncChrome();
        }
    },
    applyAccent: function (value) {
        if (!value || value === 'blue') {
            value = 'violet';
        }
        document.documentElement.setAttribute('data-cs-accent', value);
    },
    applyDensity: function (value) {
        if (value === 'compact' || value === 'comfortable' || value === 'spacious') {
            document.documentElement.setAttribute('data-cs-density', value);
        }
    },
    applySidebar: function (value) {
        window.csSidebarMode = value || 'expanded';
        var collapse = value === 'compact' || (value === 'auto' && window.innerWidth < 1180);
        csSetSidebarCollapsed(collapse, false);
    },
    applyAttribute: function (name, value) {
        if (value) {
            document.documentElement.setAttribute(name, value);
        }
    },
    storageKey: function (kind, module) {
        return 'cs:' + (window.csPersonal && window.csPersonal.owner ? window.csPersonal.owner : '0') + ':' + kind + ':' + module;
    }
};

window.csNotify = {
    unreadUrl: <?= json_encode(site_url('customer-support/notifications/unread')) ?>,
    readAllUrl: <?= json_encode(site_url('customer-support/notifications/read-all')) ?>,
    openUrl: <?= json_encode(site_url('customer-support/notifications')) ?>,
    csrfName: <?= json_encode(csrf_token()) ?>,
    csrfHash: <?= json_encode(csrf_hash()) ?>,
    icons: <?= json_encode($csNotifyIcons) ?>
};

window.csSearch = {
    url: <?= json_encode(site_url('customer-support/search')) ?>,
    timer: null,
    activeIndex: -1
};

/* Ignore the same click that opened a popup when the document listener runs. */
window.csPopupIgnoreClick = false;

function comingSoon(
    event,
    feature
)
{

    if (event) {

        event.preventDefault();
    }


    alert(
        feature
        +
        ' will be available in a future Customer Support build.'
    );

}


function csMarkPopupClick()
{
    window.csPopupIgnoreClick = true;
    setTimeout(function () {
        window.csPopupIgnoreClick = false;
    }, 0);
}


function csCloseNotifyPanel()
{
    var panel = document.getElementById('csNotifyPanel');
    var button = document.getElementById('csNotifyButton');
    if (panel) {
        panel.setAttribute('hidden', 'hidden');
    }
    if (button) {
        button.setAttribute('aria-expanded', 'false');
    }
}


function csCloseUserPanel()
{
    var panel = document.getElementById('csUserPanel');
    var button = document.getElementById('csUserButton');
    if (panel) {
        panel.setAttribute('hidden', 'hidden');
    }
    if (button) {
        button.setAttribute('aria-expanded', 'false');
    }
}


function csCloseSearchPanel()
{
    var panel = document.getElementById('csSearchPanel');
    var input = document.getElementById('csGlobalSearch');
    if (panel) {
        panel.setAttribute('hidden', 'hidden');
        panel.innerHTML = '';
    }
    if (input) {
        input.setAttribute('aria-expanded', 'false');
    }
    if (window.csSearch) {
        window.csSearch.activeIndex = -1;
    }
}


function csToggleNotify(event)
{
    if (event) {
        if (event.preventDefault) {
            event.preventDefault();
        }
        if (event.stopPropagation) {
            event.stopPropagation();
        }
    }

    var panel = document.getElementById('csNotifyPanel');
    var button = document.getElementById('csNotifyButton');
    if (!panel || !button) {
        return;
    }

    var open = panel.hasAttribute('hidden');
    csCloseUserPanel();
    csCloseSearchPanel();
    if (open) {
        csMarkPopupClick();
        panel.removeAttribute('hidden');
        button.setAttribute('aria-expanded', 'true');
        csRefreshNotify();
    } else {
        csCloseNotifyPanel();
    }
}


function csToggleUserPanel(event)
{
    if (event) {
        if (event.preventDefault) {
            event.preventDefault();
        }
        if (event.stopPropagation) {
            event.stopPropagation();
        }
    }

    var panel = document.getElementById('csUserPanel');
    var button = document.getElementById('csUserButton');
    if (!panel || !button) {
        return;
    }

    var open = panel.hasAttribute('hidden');
    csCloseNotifyPanel();
    csCloseSearchPanel();
    if (open) {
        csMarkPopupClick();
        panel.removeAttribute('hidden');
        button.setAttribute('aria-expanded', 'true');
    } else {
        csCloseUserPanel();
    }
}


function csNotifyText(value)
{
    return String(value || '').replace(/[&<>"']/g, function (ch) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
    });
}


function csNotifyVisual(type)
{
    var icons = window.csNotify && window.csNotify.icons ? window.csNotify.icons : {};
    var key = String(type || '');
    if (icons[key] && icons[key].svg) {
        return icons[key];
    }
    if (icons['*']) {
        return icons['*'];
    }
    return { tone: 'gray', svg: '' };
}


function csNotifyWhen(value)
{
    var parsed = Date.parse(String(value || '').replace(' ', 'T'));
    if (!parsed) {
        return String(value || '');
    }

    var minutes = Math.max(0, Math.round((Date.now() - parsed) / 60000));
    if (minutes < 1) {
        return 'Just now';
    }
    if (minutes < 60) {
        return minutes + ' min ago';
    }

    var hours = Math.round(minutes / 60);
    if (hours < 24) {
        return hours + ' hr ago';
    }

    return Math.round(hours / 24) + ' day ago';
}


function csRefreshNotify()
{
    if (!window.csNotify || !window.csNotify.unreadUrl) {
        return;
    }

    fetch(window.csNotify.unreadUrl, {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
    }).then(function (res) {
        return res.json();
    }).then(function (data) {
        if (!data || !data.ok) {
            return;
        }

        var count = parseInt(data.count, 10) || 0;
        var badge = document.getElementById('csNotifyBadge');
        var countEl = document.getElementById('csNotifyCount');
        var list = document.getElementById('csNotifyList');

        if (badge) {
            if (count > 0) {
                badge.removeAttribute('hidden');
                badge.textContent = count > 99 ? '99+' : String(count);
            } else {
                badge.setAttribute('hidden', 'hidden');
                badge.textContent = '0';
            }
        }

        if (countEl) {
            countEl.textContent = count + ' unread';
        }

        if (list) {
            var items = data.items || [];
            if (!items.length) {
                list.innerHTML = '<div class="cs-notify-empty">No notifications yet.</div>';
                return;
            }

            list.innerHTML = items.map(function (item) {
                var href = item.id
                    ? (window.csNotify.openUrl + '/' + item.id + '/open')
                    : '#';
                var unread = String(item.is_read) === '0' || item.is_read === 0;
                var visual = csNotifyVisual(item.type);
                var title = item.title || 'Notification';
                var tone = /^(blue|green|orange|red|purple|gray)$/.test(visual.tone) ? visual.tone : 'gray';
                return '<a class="cs-notify-item ' + (unread ? 'is-unread' : 'is-read') + '" data-tone="' + tone + '" href="' + href + '" aria-label="' + csNotifyText((unread ? 'Unread: ' : 'Read: ') + title) + '">'
                    + '<span class="cs-notify-dot" aria-hidden="true"></span>'
                    + '<span class="cs-notify-icon tone-' + tone + '" aria-hidden="true">' + (visual.svg || '') + '</span>'
                    + '<span class="cs-notify-copy"><span class="cs-notify-title-row"><strong>'
                    + csNotifyText(title)
                    + '</strong><span class="cs-notify-time">'
                    + csNotifyText(csNotifyWhen(item.created_at))
                    + '</span></span><span class="cs-notify-message">'
                    + csNotifyText(item.message || '')
                    + '</span></span></a>';
            }).join('');
        }
    }).catch(function () {});
}


function csMarkAllNotify()
{
    if (!window.csNotify || !window.csNotify.readAllUrl) {
        return;
    }

    var body = new FormData();
    if (window.csNotify.csrfName) {
        body.append(window.csNotify.csrfName, window.csNotify.csrfHash);
    }

    fetch(window.csNotify.readAllUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: body
    }).then(function () {
        csRefreshNotify();
    }).catch(function () {});
}


setInterval(csRefreshNotify, 45000);
document.addEventListener('DOMContentLoaded', function () {
    csRefreshNotify();
    csBindGlobalSearch();
    csApplyPersonalTables();
    // Re-apply after async JSON pages replace table markup.
    if (window.MutationObserver) {
        var root = document.getElementById('csContent');
        if (root) {
            var timer = null;
            var observer = new MutationObserver(function () {
                if (timer) {
                    clearTimeout(timer);
                }
                timer = setTimeout(function () {
                    csApplyPersonalTables();
                }, 160);
            });
            observer.observe(root, { childList: true, subtree: true });
        }
    }
});


document.addEventListener('click', function (event) {
    if (window.csPopupIgnoreClick) {
        return;
    }

    var target = event.target;
    if (!target || !target.nodeType) {
        return;
    }

    /* SVG icon clicks: resolve to element node */
    if (target.nodeType === 3 && target.parentElement) {
        target = target.parentElement;
    }

    var notifyWrap = document.getElementById('csNotifyWrap');
    var userWrap = document.getElementById('csUserWrap');
    var searchWrap = document.getElementById('csSearchWrap');

    var insideNotify = false;
    var insideUser = false;
    var insideSearch = false;

    try {
        insideNotify = !!(notifyWrap && notifyWrap.contains(target));
        insideUser = !!(userWrap && userWrap.contains(target));
        insideSearch = !!(searchWrap && searchWrap.contains(target));
    } catch (e) {
        insideNotify = false;
        insideUser = false;
        insideSearch = false;
    }

    if (!insideNotify) {
        csCloseNotifyPanel();
    }
    if (!insideUser) {
        csCloseUserPanel();
    }
    if (!insideSearch) {
        csCloseSearchPanel();
    }
});


document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' || event.keyCode === 27) {
        csCloseNotifyPanel();
        csCloseUserPanel();
        csCloseSearchPanel();
    }
});


function csBindGlobalSearch()
{
    var input = document.getElementById('csGlobalSearch');
    var panel = document.getElementById('csSearchPanel');
    if (!input || !panel || !window.csSearch || !window.csSearch.url) {
        return;
    }

    input.addEventListener('click', function (event) {
        if (event && event.stopPropagation) {
            event.stopPropagation();
        }
    });

    input.addEventListener('input', function () {
        var q = String(input.value || '').trim();
        if (window.csSearch.timer) {
            clearTimeout(window.csSearch.timer);
        }
        if (q.length < 2) {
            csCloseSearchPanel();
            return;
        }
        window.csSearch.timer = setTimeout(function () {
            csRunGlobalSearch(q);
        }, 220);
    });

    input.addEventListener('focus', function () {
        var q = String(input.value || '').trim();
        if (q.length >= 2) {
            csRunGlobalSearch(q);
        }
    });

    input.addEventListener('keydown', function (event) {
        var items = panel.querySelectorAll('.cs-search-item');
        if ((event.key === 'ArrowDown' || event.keyCode === 40) && items.length) {
            event.preventDefault();
            window.csSearch.activeIndex = Math.min(items.length - 1, window.csSearch.activeIndex + 1);
            csHighlightSearchItem(items);
        } else if ((event.key === 'ArrowUp' || event.keyCode === 38) && items.length) {
            event.preventDefault();
            window.csSearch.activeIndex = Math.max(0, window.csSearch.activeIndex - 1);
            csHighlightSearchItem(items);
        } else if (event.key === 'Enter' || event.keyCode === 13) {
            var active = panel.querySelector('.cs-search-item.is-active') || items[0];
            if (active && active.getAttribute('href')) {
                event.preventDefault();
                window.location.href = active.getAttribute('href');
            }
        } else if (event.key === 'Escape' || event.keyCode === 27) {
            csCloseSearchPanel();
            input.blur();
        }
    });
}


function csHighlightSearchItem(items)
{
    for (var i = 0; i < items.length; i++) {
        if (i === window.csSearch.activeIndex) {
            items[i].classList.add('is-active');
        } else {
            items[i].classList.remove('is-active');
        }
    }
}


function csRunGlobalSearch(q)
{
    var input = document.getElementById('csGlobalSearch');
    var panel = document.getElementById('csSearchPanel');
    if (!input || !panel || !window.csSearch || !window.csSearch.url) {
        return;
    }

    csCloseNotifyPanel();
    csCloseUserPanel();
    csMarkPopupClick();

    fetch(window.csSearch.url + '?q=' + encodeURIComponent(q), {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
    }).then(function (res) {
        return res.json();
    }).then(function (data) {
        if (!data || !data.ok) {
            panel.innerHTML = '<div class="cs-search-empty">Search is unavailable right now.</div>';
            panel.removeAttribute('hidden');
            input.setAttribute('aria-expanded', 'true');
            return;
        }

        var html = '';
        var tickets = data.tickets || [];
        var customers = data.customers || [];
        var i;

        if (tickets.length) {
            html += '<div class="cs-search-section">Tickets</div>';
            for (i = 0; i < tickets.length; i++) {
                html += '<a class="cs-search-item" role="option" href="'
                    + String(tickets[i].url || '#')
                    + '"><strong>'
                    + csEscapeHtml(tickets[i].label || 'Ticket')
                    + '</strong><span>'
                    + csEscapeHtml(tickets[i].detail || '')
                    + '</span></a>';
            }
        }

        if (customers.length) {
            html += '<div class="cs-search-section">Customers</div>';
            for (i = 0; i < customers.length; i++) {
                html += '<a class="cs-search-item" role="option" href="'
                    + String(customers[i].url || '#')
                    + '"><strong>'
                    + csEscapeHtml(customers[i].label || 'Customer')
                    + '</strong><span>'
                    + csEscapeHtml(customers[i].detail || '')
                    + '</span></a>';
            }
        }

        if (!html) {
            html = '<div class="cs-search-empty">No matches for "'
                + csEscapeHtml(q)
                + '".</div>';
        }

        panel.innerHTML = html;
        panel.removeAttribute('hidden');
        input.setAttribute('aria-expanded', 'true');
        window.csSearch.activeIndex = -1;
    }).catch(function () {
        panel.innerHTML = '<div class="cs-search-empty">Search failed. Try again.</div>';
        panel.removeAttribute('hidden');
        input.setAttribute('aria-expanded', 'true');
    });
}


function csEscapeHtml(value)
{
    return String(value == null ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}


function csIsDesktopNav()
{

    return window.innerWidth > 1024;

}


function csSyncChrome()
{

    var app =
        document.getElementById('csApp');

    var button =
        document.getElementById('csMenuButton');

    var sidebarButton =
        document.getElementById('csSidebarCollapse');

    var themeButton =
        document.getElementById('csThemeButton');

    var scheme =
        document.getElementById('csColorScheme');

    var dark =
        document.documentElement.getAttribute('data-cs-theme') === 'dark';

    var collapsed =
        document.documentElement.getAttribute('data-cs-sidebar') === 'collapsed';

    var mobileOpen =
        !!(
            app
            && app.classList.contains('is-nav-open')
        );

    if (button) {

        if (csIsDesktopNav()) {

            button.setAttribute(
                'aria-expanded',
                collapsed
                    ? 'false'
                    : 'true'
            );

            button.setAttribute(
                'aria-label',
                collapsed
                    ? 'Open sidebar'
                    : 'Close sidebar'
            );

            button.setAttribute(
                'title',
                collapsed
                    ? 'Open sidebar'
                    : 'Close sidebar'
            );

        } else {

            button.setAttribute(
                'aria-expanded',
                mobileOpen
                    ? 'true'
                    : 'false'
            );

            button.setAttribute(
                'aria-label',
                mobileOpen
                    ? 'Close navigation'
                    : 'Open navigation'
            );

            button.setAttribute(
                'title',
                mobileOpen
                    ? 'Close navigation'
                    : 'Open navigation'
            );
        }
    }

    if (sidebarButton && csIsDesktopNav()) {

        sidebarButton.setAttribute(
            'aria-expanded',
            collapsed
                ? 'false'
                : 'true'
        );

        sidebarButton.setAttribute(
            'aria-label',
            collapsed
                ? 'Open sidebar'
                : 'Close sidebar'
        );

        sidebarButton.setAttribute(
            'title',
            collapsed
                ? 'Open sidebar'
                : 'Close sidebar'
        );
    }

    if (themeButton) {

        themeButton.setAttribute(
            'aria-pressed',
            dark
                ? 'true'
                : 'false'
        );

        themeButton.setAttribute(
            'aria-label',
            dark
                ? 'Switch to light theme'
                : 'Switch to dark theme'
        );

        themeButton.setAttribute(
            'title',
            dark
                ? 'Light theme'
                : 'Dark theme'
        );
    }

    if (scheme) {

        scheme.setAttribute(
            'content',
            dark
                ? 'dark'
                : 'light'
        );
    }

}


function csSetSidebarCollapsed(
    collapsed,
    persist
)
{

    collapsed = !!collapsed;

    if (collapsed) {

        document.documentElement.setAttribute(
            'data-cs-sidebar',
            'collapsed'
        );

    } else {

        document.documentElement.removeAttribute('data-cs-sidebar');
    }

    csSyncChrome();
    if (persist !== false) {
        csSaveAppearance('appearance.sidebar', collapsed ? 'compact' : 'expanded');
    }
}


function csToggleTheme()
{

    var next =
        document.documentElement.getAttribute('data-cs-theme') === 'dark'
            ? 'light'
            : 'dark';

    document.documentElement.setAttribute(
        'data-cs-theme',
        next
    );

    if (window.CustomerSupportPreferences) {
        window.CustomerSupportPreferences.applyTheme(next);
    }
    csSaveAppearance('appearance.theme', next);
}


function csSaveAppearance(key, value)
{
    if (!window.csPersonal || !window.csPersonal.saveUrl) {
        return Promise.resolve({ ok: false, message: 'Preferences are unavailable.' });
    }

    window.csAppearanceSaveSeq = (window.csAppearanceSaveSeq || 0) + 1;
    var seq = window.csAppearanceSaveSeq;
    var body = new FormData();
    body.append(window.csPersonal.csrfName, window.csPersonal.csrfHash);
    body.append('key', key);
    body.append('value', value);

    return fetch(window.csPersonal.saveUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: body
    }).then(function (response) {
        return response.json().catch(function () {
            return { ok: false, message: 'The preference service returned an unexpected response.' };
        }).then(function (data) {
            if (data && data.csrfHash) {
                window.csPersonal.csrfHash = data.csrfHash;
            }
            if (seq !== window.csAppearanceSaveSeq) {
                return { ok: true, stale: true, key: key, value: value };
            }
            if (!response.ok || !data || data.ok !== true) {
                return {
                    ok: false,
                    message: (data && data.message) ? data.message : 'That preference could not be saved.'
                };
            }
            return { ok: true, key: key, value: value };
        });
    }).catch(function () {
        return { ok: false, message: 'The preference could not be saved. Check your connection and try again.' };
    });
}


function csApplyPersonalTables()
{
    var prefs = window.csPersonal || {};
    var columns = prefs.columns || {};
    var rows = parseInt(prefs.rows, 10) || 0;
    var runtime = window.CustomerSupportPreferences;
    window.csPersonalTablesAppliedAt = Date.now();
    document.querySelectorAll('table[data-cs-module]').forEach(function (table) {
        var module = table.getAttribute('data-cs-module');
        var visible = columns[module];
        if (Object.prototype.toString.call(visible) === '[object Array]' && table.tHead && table.tHead.rows[0]) {
            var head = table.tHead.rows[0].cells;
            var hide = {};
            for (var i = 0; i < head.length; i++) {
                var key = head[i].getAttribute('data-cs-col');
                if (key && !head[i].getAttribute('data-cs-lock') && visible.indexOf(key) === -1) {
                    hide[i] = true;
                }
            }
            for (var r = 0; r < table.rows.length; r++) {
                if (table.rows[r].cells.length === 1 && table.rows[r].cells[0].colSpan > 1) {
                    continue;
                }
                for (var c = 0; c < table.rows[r].cells.length; c++) {
                    table.rows[r].cells[c].style.display = hide[c] ? 'none' : '';
                }
            }
        }
        if (prefs.rememberSort && table.tHead && table.tHead.rows[0] && !table.getAttribute('data-cs-sort-bound')) {
            table.setAttribute('data-cs-sort-bound', '1');
            var savedSort = null;
            try {
                savedSort = JSON.parse(localStorage.getItem(runtime.storageKey('sort', module)) || 'null');
            } catch (e) {}
            table.tHead.rows[0].addEventListener('click', function (event) {
                var cell = event.target.closest ? event.target.closest('th') : null;
                if (!cell || !cell.getAttribute('data-cs-col') || cell.getAttribute('data-cs-lock') || cell.getAttribute('data-cs-nosort')) {
                    return;
                }
                var index = cell.cellIndex;
                var body = table.tBodies[0];
                if (!body) {
                    return;
                }
                var list = Array.prototype.slice.call(body.rows);
                var dir = cell.getAttribute('data-sort-dir') === 'asc' ? 'desc' : 'asc';
                cell.setAttribute('data-sort-dir', dir);
                list.sort(function (a, b) {
                    if (a.cells.length === 1 && a.cells[0].colSpan > 1) return 1;
                    if (b.cells.length === 1 && b.cells[0].colSpan > 1) return -1;
                    var left = (a.cells[index] ? a.cells[index].textContent : '').trim();
                    var right = (b.cells[index] ? b.cells[index].textContent : '').trim();
                    return dir === 'asc' ? left.localeCompare(right) : right.localeCompare(left);
                });
                list.forEach(function (row) { body.appendChild(row); });
                if (prefs.rememberSort) {
                    try { localStorage.setItem(runtime.storageKey('sort', module), JSON.stringify({ index: index, dir: dir })); } catch (e) {}
                }
            });
            if (savedSort && table.tBodies[0] && table.tHead.rows[0].cells[savedSort.index]) {
                var fake = table.tHead.rows[0].cells[savedSort.index];
                if (fake.getAttribute('data-cs-col') && !fake.getAttribute('data-cs-lock')) {
                    fake.setAttribute('data-sort-dir', savedSort.dir === 'asc' ? 'desc' : 'asc');
                    fake.click();
                }
            }
        }
    });

    if (prefs.rememberFilters) {
        document.querySelectorAll('[data-cs-filters]').forEach(function (root) {
            var module = root.getAttribute('data-cs-filters');
            var stored = null;
            try { stored = JSON.parse(localStorage.getItem(runtime.storageKey('filters', module)) || 'null'); } catch (e) {}
            if (stored) {
                Object.keys(stored).forEach(function (id) {
                    var field = root.querySelector('#' + (window.CSS && CSS.escape ? CSS.escape(id) : id));
                    if (field) {
                        field.value = stored[id];
                        try { field.dispatchEvent(new Event('input', { bubbles: true })); } catch (err) {}
                        try { field.dispatchEvent(new Event('change', { bubbles: true })); } catch (err) {}
                    }
                });
            }
            root.addEventListener('change', function () { csRememberModuleFilters(root); });
            root.addEventListener('input', function () { csRememberModuleFilters(root); });
        });
    }

    if (rows > 0) {
        document.querySelectorAll('table[data-cs-module]').forEach(function (table) {
            if (table.getAttribute('data-cs-server-page') === '1') {
                return;
            }
            var shown = 0;
            for (var n = 0; n < table.tBodies.length; n++) {
                var bodyRows = table.tBodies[n].rows;
                for (var b = 0; b < bodyRows.length; b++) {
                    if (bodyRows[b].cells.length === 1 && bodyRows[b].cells[0].colSpan > 1) {
                        continue;
                    }
                    if (bodyRows[b].style.display === 'none') {
                        continue;
                    }
                    shown++;
                    if (shown > rows) {
                        bodyRows[b].style.display = 'none';
                    }
                }
            }
        });
    }

    var params = window.location.search ? window.location.search.replace(/^\?/, '') : '';
    if (prefs.ticketView && prefs.ticketView.indexOf('view:') === 0 && params === '' && document.querySelector('[data-cs-module="tickets"]')) {
        var viewId = prefs.ticketView.slice(5);
        var button = document.querySelector('[data-cs-view-id="' + viewId + '"]');
        if (button && typeof applyCustomerSupportSavedView === 'function') {
            applyCustomerSupportSavedView(button);
        }
    }

    if (prefs.ticketTab && !window.location.hash && document.getElementById('cs-ticket-conversation')) {
        var anchorId = prefs.ticketTab === 'sla' ? 'cs-ticket-sla' : (prefs.ticketTab === 'assignment' ? 'cs-ticket-assignment' : 'cs-ticket-conversation');
        var anchor = document.getElementById(anchorId);
        if (anchor && anchor.scrollIntoView) {
            anchor.scrollIntoView({ block: 'start' });
        }
    }
}


function csRememberModuleFilters(root)
{
    if (!window.csPersonal || !window.csPersonal.rememberFilters || !window.CustomerSupportPreferences) {
        return;
    }
    var data = {};
    root.querySelectorAll('input, select, textarea').forEach(function (field) {
        if (!field.id || field.type === 'hidden' || field.type === 'button' || field.type === 'submit') {
            return;
        }
        data[field.id] = field.value;
    });
    try {
        localStorage.setItem(window.CustomerSupportPreferences.storageKey('filters', root.getAttribute('data-cs-filters')), JSON.stringify(data));
    } catch (e) {}
}


function csSetNav(
    open
)
{

    var app =
        document.getElementById('csApp');

    if (!app) {

        return;
    }

    app.classList.toggle(
        'is-nav-open',
        open
    );

    document.body.style.overflow =
        open
            ? 'hidden'
            : '';

    csSyncChrome();

}


function csToggleNav()
{

    if (csIsDesktopNav()) {

        csSetSidebarCollapsed(
            document.documentElement.getAttribute('data-cs-sidebar') !== 'collapsed'
        );

        return;
    }

    var app =
        document.getElementById('csApp');

    csSetNav(
        !(
            app
            && app.classList.contains('is-nav-open')
        )
    );

}


function csCloseNav()
{

    csSetNav(false);

}


(function () {

    csSyncChrome();

    var header =
        document.getElementById('csHeader');

    var content =
        document.getElementById('csContent');

    if (header && content) {

        var applyScrollState =
            function () {

                header.classList.toggle(
                    'is-scrolled',
                    content.scrollTop > 4
                );
            };

        applyScrollState();

        content.addEventListener(
            'scroll',
            applyScrollState,
            { passive: true }
        );
    }


    document.addEventListener(
        'keydown',
        function (event) {

            if (event.key === 'Escape') {

                csCloseNav();
            }
        }
    );


    window.addEventListener(
        'resize',
        function () {
            if (window.csSidebarMode === 'auto' && window.CustomerSupportPreferences) {
                window.CustomerSupportPreferences.applySidebar('auto');
            }

            if (csIsDesktopNav()) {

                csCloseNav();
            } else {

                csSyncChrome();
            }
        }
    );

})();

</script>

<style>
html[data-cs-density="spacious"] .cs-content :is(td, th) {
    padding-top: var(--cs-row-pad-y) !important;
    padding-bottom: var(--cs-row-pad-y) !important;
}
html[data-cs-density="compact"] .cs-content :is(td, th) {
    padding-top: var(--cs-row-pad-y) !important;
    padding-bottom: var(--cs-row-pad-y) !important;
}
html[data-cs-density="compact"] .cs-content :is(input, select, textarea, button) {
    padding-top: var(--cs-control-pad-y) !important;
    padding-bottom: var(--cs-control-pad-y) !important;
}
html[data-cs-density="compact"] .cs-content :is([class*="-card"], [class*="-panel"], [class*="-toolbar"]) {
    padding: var(--cs-card-pad);
}
html[data-cs-theme="dark"] .cs-content :is(input, select, textarea) {
    background-color: var(--cs-surface);
    color: var(--cs-text);
    border-color: var(--cs-border);
}
</style>


</body>

</html>
