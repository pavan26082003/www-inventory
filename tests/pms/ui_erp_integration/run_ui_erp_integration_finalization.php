<?php
/**
 * PMS ERP integration / UI / responsive / accessibility finalization checks.
 *
 * PROFILE-01, UI-BOOT-01, UI-NAV-01, UI-LEAK-01, UI-RESP-01, UI-A11Y-01,
 * ROLES-01 and CLEAN-01 cases.
 *
 * Read-mostly. PROFILE-01 write cases edit the current ERP user's own profile
 * and restore the original values afterwards.
 *
 * PHP 7.4 compatible. Run from the web root:
 *   php tests/pms/ui_erp_integration/run_ui_erp_integration_finalization.php
 */
define('FCPATH', dirname(__DIR__, 3) . DIRECTORY_SEPARATOR);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$app = require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app->initialize();

$pass = 0;
$fail = 0;

function check(string $id, string $what, bool $ok, string $detail = '')
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "  PASS  $id  $what" . ($detail !== '' ? "  [$detail]" : '') . PHP_EOL;
    } else {
        $fail++;
        echo "  FAIL  $id  $what" . ($detail !== '' ? "  [$detail]" : '') . PHP_EOL;
    }
}

$viewsDir = FCPATH . 'app/Views/ProjectManagement';
$pagesDir = $viewsDir . '/pages';
$shellJsPath = FCPATH . 'ProjectManagementAssets/js/project-management.js';
$shellCssPath = FCPATH . 'ProjectManagementAssets/css/project-management.css';
$shellJs = file_get_contents($shellJsPath);
$shellCss = file_get_contents($shellCssPath);
$shellView = file_get_contents($viewsDir . '/index.php');
$apiController = file_get_contents(FCPATH . 'API/V1/ProjectManagement/ProjectManagementApiController.php');
$baseController = file_get_contents(FCPATH . 'app/Controllers/ProjectManagement/ProjectManagementBaseController.php');

$pageFiles = array();
foreach (glob($pagesDir . '/*.php') as $file) {
    $pageFiles[basename($file, '.php')] = file_get_contents($file);
}

/** Extract the inline <script> bodies of a page view. */
function scriptBodies(string $source): array
{
    preg_match_all('/<script(?![^>]*\bsrc=)[^>]*>(.*?)<\/script>/s', $source, $m);
    return $m[1] ?? array();
}

// =====================================================================
echo PHP_EOL . '=== UI-BOOT-01  The server-rendered first page bootstraps ===' . PHP_EOL;
// =====================================================================

check(
    'UI-BOOT-01a',
    'shell re-runs the initial page scripts after the API exists',
    strpos($shellJs, 'bootstrapInitialPage();') !== false
        && strpos($shellJs, 'function bootstrapInitialPage()') !== false
);
check(
    'UI-BOOT-01b',
    'the bootstrap runs at most once',
    strpos($shellJs, 'initialPageBootstrapped') !== false
);

// Every page script must be a no-op before window.ProjectManagement exists,
// otherwise the bootstrap re-run would bind its handlers twice.
$unguarded = array();
foreach ($pageFiles as $slug => $source) {
    $bodies = scriptBodies($source);
    if (empty($bodies)) {
        continue;
    }
    $guarded = false;
    foreach ($bodies as $body) {
        $head = substr($body, 0, 2500);
        // Either bails when the shell API is missing, or self-guards against
        // double binding with a persistent flag that survives re-execution.
        if (preg_match('/if\s*\([^)]*(?:window\.ProjectManagement|PM\.[a-zA-Z]+)[^)]*\)\s*\{?\s*return\s*;/s', $head)
            || preg_match('/if\s*\(\s*window\.__Pms\w+\s*\)\s*\{?\s*return\s*;/s', $head)) {
            $guarded = true;
            break;
        }
    }
    if (!$guarded) {
        $unguarded[] = $slug;
    }
}
check(
    'UI-BOOT-01c',
    'no page script can bind twice under the bootstrap re-run',
    empty($unguarded),
    empty($unguarded) ? 'all guarded' : 'unguarded: ' . implode(', ', $unguarded)
);

// A "ready" flag must not be consumed by the pre-shell pass, or the real run
// would be blocked by a flag the dead run already set.
$flagPages = array('board', 'calendar', 'people', 'search');
foreach ($flagPages as $slug) {
    $source = $pageFiles[$slug] ?? '';
    check(
        'UI-BOOT-01d',
        "$slug tests for the shell API before consuming its ready flag",
        (bool) preg_match('/if\s*\([^)]*!\s*window\.ProjectManagement[^)]*Ready\s*===\s*.1.[^)]*\)/s', $source)
    );
}

check(
    'UI-BOOT-01e',
    'coming-soon no longer registers a DOMContentLoaded listener that can never fire',
    strpos($pageFiles['coming-soon'] ?? '', 'DOMContentLoaded') === false
);

// =====================================================================
echo PHP_EOL . '=== UI-NAV-01  Navigation, titles and history ===' . PHP_EOL;
// =====================================================================

check(
    'UI-NAV-01a',
    'document.title follows client-side navigation',
    strpos($shellJs, 'function setDocumentTitle(') !== false
        && strpos($shellJs, 'setDocumentTitle(pageLabelForSlug(slug))') !== false
);
check(
    'UI-NAV-01b',
    'the server-rendered first title is left alone',
    strpos($shellJs, 'documentTitleOwned') !== false
);
check(
    'UI-NAV-01c',
    'active state is limited to sidebar navigation links',
    strpos($shellJs, "qsa('.pm-nav-link[data-pm-page]')") !== false
        && strpos($shellJs, "qsa('[data-pm-page]').forEach") === false
);
check(
    'UI-NAV-01d',
    'popstate and hashchange are coalesced into one page load',
    strpos($shellJs, 'function handleHistoryNavigation()') !== false
        && substr_count($shellJs, 'handleHistoryNavigation);') === 2
);
check(
    'UI-NAV-01e',
    'Back to a dedicated entity route restores the entity, not the list',
    strpos($shellJs, 'isDedicatedEntityDocument') !== false
);
check(
    'UI-NAV-01f',
    'one-shot deep-link parameters are consumed after use',
    strpos($shellJs, 'function consumeOneShotDeepLinkParams()') !== false
        && substr_count($shellJs, 'consumeOneShotDeepLinkParams();') >= 2
);
check(
    'UI-NAV-01g',
    'Planning group still exposes exactly the four approved pages',
    (bool) preg_match(
        "/'key' => 'planning'.*?'slug' => 'planning'.*?'slug' => 'calendar'.*?'slug' => 'timeline'.*?'slug' => 'milestones'/s",
        $baseController
    )
);

// =====================================================================
echo PHP_EOL . '=== UI-LEAK-01  Teardown registry (Prompt 3/4) is intact ===' . PHP_EOL;
// =====================================================================

check(
    'UI-LEAK-01a',
    'registry still drains before every page swap',
    strpos($shellJs, 'function runPageTeardowns()') !== false
        && (bool) preg_match('/function loadPage\([^)]*\)\s*\{.{0,400}runPageTeardowns\(\);/s', $shellJs)
);
check(
    'UI-LEAK-01b',
    'registerPageTeardown is still exported',
    strpos($shellJs, 'registerPageTeardown: registerPageTeardown') !== false
);

foreach (array('calendar', 'timeline', 'milestones', 'messages', 'board') as $slug) {
    check(
        'UI-LEAK-01c',
        "$slug registers a page teardown",
        strpos($pageFiles[$slug] ?? '', 'registerPageTeardown') !== false
    );
}

check(
    'UI-LEAK-01d',
    'board releases its document listener on teardown',
    strpos($pageFiles['board'] ?? '', "removeEventListener('pm:work-item-changed'") !== false
);

// Any page-level setInterval must be paired with a clearInterval.
$intervalOffenders = array();
foreach ($pageFiles as $slug => $source) {
    $starts = substr_count($source, 'setInterval(');
    $stops = substr_count($source, 'clearInterval(');
    if ($starts > 0 && $stops === 0) {
        $intervalOffenders[] = $slug;
    }
}
check(
    'UI-LEAK-01e',
    'no page starts an interval it never clears',
    empty($intervalOffenders),
    empty($intervalOffenders) ? 'none' : implode(', ', $intervalOffenders)
);

check(
    'UI-LEAK-01f',
    'notification polling pauses while the tab is hidden',
    (bool) preg_match('/function startNotificationPolling\(\).{0,400}document\.hidden/s', $shellJs)
);

// =====================================================================
echo PHP_EOL . '=== PROFILE-01  ERP identity, profile and company ===' . PHP_EOL;
// =====================================================================

// --- Identity ownership -------------------------------------------------
check(
    'PROFILE-01a',
    'PMS owns no user master table',
    strpos($shellJs, 'pm_users') === false
        && !preg_match("/'users'\s*=>\s*'pm_users'/", file_get_contents(FCPATH . 'app/Models/ProjectManagement/ProjectManagementBaseModel.php'))
);

$erpProfileModelPath = FCPATH . 'app/Models/ERP/ERPProfileModel.php';
$erpProfileModel = file_get_contents($erpProfileModelPath);
check(
    'PROFILE-01b',
    'company updates are UPDATE-only; PMS never inserts a company master',
    stripos($erpProfileModel, 'INSERT INTO') === false
        && strpos($erpProfileModel, 'function updateCompany') !== false
);

// --- My Profile: the edited identity comes from the session, never the body --
check(
    'PROFILE-01c',
    'saveSharedProfile takes the user id from context only',
    (bool) preg_match(
        '/function saveSharedProfile\(\).*?\$userId = \(int\) \(\$context\[.erp_user_id.\] \?\? \$context\[.external_user_id.\] \?\? 0\);/s',
        $apiController
    )
);
check(
    'PROFILE-01d',
    'saveSharedProfile never reads an id from the request payload',
    !preg_match(
        '/function saveSharedProfile\(\).*?(?:getPost|getVar|inputData\(\)\[)\s*\(?\s*[\'"](?:id|user_id|erp_user_id)[\'"]/s',
        $apiController
    )
);

// --- Company: brand from context, admin-only ----------------------------
check(
    'PROFILE-01e',
    'saveSharedCompanyProfile takes the brand id from context only',
    (bool) preg_match(
        '/function saveSharedCompanyProfile\(\).*?\$brandId = \(int\) \(\$context\[.brand_id.\] \?\? 0\);/s',
        $apiController
    )
);
check(
    'PROFILE-01f',
    'company edit is refused without administration access',
    (bool) preg_match(
        '/function saveSharedCompanyProfile\(\).{0,400}if \(!\$this->pmCanManageSharedCompany\(\)\).{0,200}403/s',
        $apiController
    )
);
check(
    'PROFILE-01g',
    'the company logo upload is gated by the same check',
    (bool) preg_match(
        '/function uploadSharedCompanyLogo\(\).{0,400}pmCanManageSharedCompany\(\)/s',
        $apiController
    )
);

// --- Upload validation ---------------------------------------------------
// The API gate and the Settings-page gate must agree, or the page shows a
// read-only panel to someone the endpoint would still accept.
$pmModelForGate = file_get_contents(FCPATH . 'app/Models/ProjectManagement/ProjectManagementModel.php');
check(
    'PROFILE-01w',
    'the company API gate matches the Settings page gate exactly',
    (bool) preg_match(
        "/function pmCanManageSharedCompany\(\): bool\s*\{\s*return \\\$this->hasAnyProjectManagementPermission\(array\('project_management\.settings\.manage', 'project_management\.admin', '\*'\)\);\s*\}/s",
        $apiController
    )
    && (bool) preg_match(
        "/\\\$canManage = \\\$this->hasContextPermission\(\\\$context, array\('project_management\.settings\.manage', 'project_management\.admin', '\*'\)\)/",
        $pmModelForGate
    )
);
check(
    'PROFILE-01x',
    'company management no longer bypasses PMS module access',
    !preg_match("/function pmCanManageSharedCompany\(\): bool.{0,400}access_level/s", $apiController)
);

check(
    'PROFILE-01h',
    'uploads are size limited',
    strpos($apiController, '5 * 1024 * 1024') !== false
);
check(
    'PROFILE-01i',
    'uploads validate extension and matching content type',
    strpos($apiController, "array('jpg', 'jpeg', 'png', 'webp')") !== false
        && strpos($apiController, 'does not match a supported JPG, PNG or WebP image') !== false
);
check(
    'PROFILE-01j',
    'the stored filename is generated server-side, not taken from the client',
    (bool) preg_match('/function pmStoreSettingsImage\(.*?random_bytes\(/s', $apiController)
);
check(
    'PROFILE-01k',
    'a failed database write removes the orphaned upload',
    substr_count($apiController, '(new ProjectManagementStorageService())->remove((string) $stored[\'storage_reference\'])') >= 2
);

// --- Propagation to the shell -------------------------------------------
check(
    'PROFILE-01l',
    'the shell exposes avatar and logo refresh helpers',
    strpos($shellJs, 'updateShellUser: updateShellUser') !== false
        && strpos($shellJs, 'updateShellCompany: updateShellCompany') !== false
);
$settings = $pageFiles['settings'] ?? '';
check(
    'PROFILE-01m',
    'a saved profile refreshes the topbar avatar immediately',
    (bool) preg_match('/data-save-erp-profile.{0,600}PM\.updateShellUser\(/s', $settings)
);
check(
    'PROFILE-01n',
    'a saved company refreshes the sidebar logo immediately',
    (bool) preg_match('/data-save-erp-company.{0,600}PM\.updateShellCompany\(/s', $settings)
);
check(
    'PROFILE-01o',
    'a new photo refreshes the shell and re-reads from the server',
    (bool) preg_match('/settings\/profile\/photo.{0,700}updateShellUser\(.{0,200}return load\(\)/s', $settings)
);
check(
    'PROFILE-01p',
    'a new logo refreshes the shell and re-reads from the server',
    (bool) preg_match('/settings\/company\/logo.{0,700}updateShellCompany\(.{0,200}return load\(\)/s', $settings)
);
check(
    'PROFILE-01q',
    'sidebar logo and topbar avatar are addressable for live refresh',
    strpos($shellView, 'pmSidebarCompanyLogo') !== false
        && strpos($shellView, 'pmTopbarUserAvatar') !== false
);
check(
    'PROFILE-01r',
    'a broken image degrades to initials instead of a broken icon',
    strpos($shellJs, 'hydrateShellIdentityFallbacks') !== false
);

// --- Success is only reported on real persistence -----------------------
check(
    'PROFILE-01s',
    'a 200 response carrying success:false is treated as a failure',
    (bool) preg_match('/function apiRequest\(.*?if \(!response\.ok \|\| !json\.success\)/s', $shellJs)
        && (bool) preg_match('/function apiFormPost\(.*?if \(!response\.ok \|\| !json\.success\)/s', $shellJs)
);
/**
 * A success toast must be raised only after the request resolves. Assert the
 * ordering request -> then -> toast inside each save handler, and that the
 * failure branch reports the server's own message.
 */
function toastOrderIsSafe(string $source, string $trigger, string $endpoint, string $successText): bool
{
    $start = strpos($source, $trigger);
    if ($start === false) {
        return false;
    }
    $segment = substr($source, $start, 1600);

    $post = strpos($segment, "PM.apiPost('" . $endpoint . "'");
    if ($post === false) {
        $post = strpos($segment, "PM.apiFormPost('" . $endpoint . "'");
    }
    $then = $post === false ? false : strpos($segment, '.then(', $post);
    $toast = $then === false ? false : strpos($segment, "toast('" . $successText, $then);
    $catch = $then === false ? false : strpos($segment, '.catch(', $then);

    return $post !== false && $then !== false && $toast !== false && $catch !== false && $toast < $catch;
}

check(
    'PROFILE-01t',
    'the profile success toast fires only after the save resolves',
    toastOrderIsSafe($settings, 'data-save-erp-profile]', 'settings/profile/save', 'Profile saved')
);
check(
    'PROFILE-01u',
    'the company success toast fires only after the save resolves',
    toastOrderIsSafe($settings, 'data-save-erp-company]', 'settings/company/profile', 'Company saved')
);
check(
    'PROFILE-01v',
    'a failed save surfaces the server message rather than a generic error',
    strpos($settings, "toast('Profile not saved',er.message,'danger')") !== false
        && strpos($settings, "toast('Company not saved',er.message,'danger')") !== false
);

// =====================================================================
echo PHP_EOL . '=== UI-A11Y-01  Release-critical interaction ===' . PHP_EOL;
// =====================================================================

check(
    'UI-A11Y-01a',
    'Escape closes shell overlays',
    (bool) preg_match("/addEventListener\('keydown'.{0,900}Escape/s", $shellJs)
);
check(
    'UI-A11Y-01b',
    'shell drawer and modal close buttons have accessible names',
    substr_count($shellView, 'aria-label="Close drawer"') === 1
        && substr_count($shellView, 'aria-label="Close dialog"') === 1
);

// Icon-only buttons in the shell must carry an accessible name.
preg_match_all('/<button\b[^>]*>\s*<i\s+data-lucide="[^"]*"><\/i>\s*<\/button>/s', $shellView, $iconButtons);
$namelessShellButtons = 0;
foreach ($iconButtons[0] as $button) {
    if (strpos($button, 'aria-label') === false && strpos($button, 'title=') === false) {
        $namelessShellButtons++;
    }
}
check(
    'UI-A11Y-01c',
    'no icon-only shell button is missing an accessible name',
    $namelessShellButtons === 0,
    'nameless=' . $namelessShellButtons
);

check(
    'UI-A11Y-01f',
    'opening a shell overlay moves focus into it',
    strpos($shellJs, 'activateOverlayFocus(drawer);') !== false
        && strpos($shellJs, 'activateOverlayFocus(modal);') !== false
);
check(
    'UI-A11Y-01g',
    'Tab is trapped inside an open shell overlay',
    strpos($shellJs, 'function trapOverlayFocus(') !== false
);
check(
    'UI-A11Y-01h',
    'closing a shell overlay restores focus to whatever opened it',
    (bool) preg_match('/function releaseOverlayFocus\(.*?restoreTo\.focus\(\)/s', $shellJs)
        && strpos($shellJs, 'releaseOverlayFocus(drawer);') !== false
        && strpos($shellJs, 'releaseOverlayFocus(modal);') !== false
);
check(
    'UI-A11Y-01i',
    'shell overlays announce themselves as modal dialogs',
    strpos($shellJs, "drawer.setAttribute('aria-modal', 'true')") !== false
        && strpos($shellJs, "modal.setAttribute('aria-modal', 'true')") !== false
);
check(
    'UI-A11Y-01j',
    'the agile dialog closes on Escape and restores focus',
    (bool) preg_match("/pm-agile-dialog.{0,2000}e\.key==='Escape'/s", $pageFiles['project-detail'] ?? '')
        && strpos($pageFiles['project-detail'] ?? '', 'restoreTo.focus()') !== false
);
check(
    'UI-A11Y-01k',
    'an overlay left open does not survive a history move',
    (bool) preg_match('/function handleHistoryNavigation\(\).{0,400}closeShellOverlays\(\)/s', $shellJs)
);
check(
    'UI-A11Y-01d',
    'Board offers a non-drag way to change status',
    (bool) preg_match('/data-board-(?:move|target-status)/', $pageFiles['board'] ?? '')
);
check(
    'UI-A11Y-01e',
    'the agile backlog offers non-drag reordering',
    strpos($pageFiles['project-detail'] ?? '', 'data-agile-backlog-move') !== false
);

// =====================================================================
echo PHP_EOL . '=== UI-RESP-01  Responsive structure ===' . PHP_EOL;
// =====================================================================

check(
    'UI-RESP-01a',
    'exactly one shell scroller: body is locked, .pm-main scrolls',
    (bool) preg_match('/body\.pm-body\s*\{[^}]*overflow:\s*hidden\s*!important/s', $shellCss)
        && (bool) preg_match('/\.pm-main\s*\{[^}]*overflow-y:\s*auto\s*!important/s', $shellCss)
);
check(
    'UI-RESP-01b',
    'the shell suppresses horizontal overflow at the page host',
    (bool) preg_match('/\.pm-main\s*\{[^}]*overflow-x:\s*hidden\s*!important/s', $shellCss)
);

// A table with a min-width must sit inside a horizontally scrollable wrapper,
// otherwise it widens the page instead of scrolling.
preg_match_all('/\.([a-z0-9-]*table[a-z0-9-]*)\s*\{[^}]*min-width:\s*(\d+)px/is', $shellCss, $wideTables, PREG_SET_ORDER);
$unwrapped = array();
foreach ($wideTables as $match) {
    $selector = $match[1];
    $wrapCandidate = preg_replace('/-table.*$/', '-table-wrap', $selector);
    if (strpos($shellCss, '.' . $wrapCandidate) === false && strpos($shellCss, '.' . $selector . '-wrap') === false) {
        $unwrapped[] = $selector . ' (min-width:' . $match[2] . 'px)';
    }
}
check(
    'UI-RESP-01c',
    'every min-width table has a scrollable wrapper',
    empty($unwrapped),
    empty($unwrapped) ? 'all wrapped' : implode('; ', $unwrapped)
);

check(
    'UI-RESP-01d',
    'the mobile sidebar can be opened, dismissed and closed',
    strpos($shellView, 'data-pm-sidebar-open') !== false
        && strpos($shellView, 'data-pm-sidebar-close') !== false
        && strpos($shellView, 'pm-sidebar-scrim') !== false
        && strpos($shellJs, 'pm-sidebar-open') !== false
);
check(
    'UI-RESP-01e',
    'dialogs are bounded to the viewport rather than a fixed height',
    (bool) preg_match('/\.pm-modal-card\s*\{[^}]*max-height:/s', $shellCss)
);

// =====================================================================
echo PHP_EOL . '=== ROLES-01  Roles & Permissions UI truthfulness ===' . PHP_EOL;
// =====================================================================

$roles = $pageFiles['roles-permissions'] ?? '';
check(
    'ROLES-01a',
    'the page re-reads server state after every save',
    substr_count($roles, 'load()') >= 2
);
// Loading the page must not seed, backfill or auto-create anything. Check the
// whole read path: the endpoint and every model method it calls.
$pmModel = file_get_contents(FCPATH . 'app/Models/ProjectManagement/ProjectManagementModel.php');
$readPathIsClean = true;
$writingReader = '';
foreach (array('getRolesPermissionsCenter', 'getProjectRoles', 'getProjectRolePermissionMap', 'loadErpPmsSecurityData') as $method) {
    if (!preg_match('/function ' . $method . '\(.*?\n    \}\n/s', $pmModel, $body)) {
        continue;
    }
    if (preg_match('/\b(?:INSERT\s+INTO|UPDATE\s+\w|DELETE\s+FROM)\b/i', $body[0])) {
        $readPathIsClean = false;
        $writingReader = $method;
        break;
    }
}
check(
    'ROLES-01b',
    'loading Roles & Permissions performs no write',
    $readPathIsClean,
    $readPathIsClean ? 'read path is SELECT-only' : $writingReader . ' writes on read'
);
check(
    'ROLES-01c',
    'the roles endpoint refuses callers without roles access',
    strpos($apiController, 'Roles & Permissions requires PMS security access.') !== false
        && (bool) preg_match(
            "/function getRolesPermissionsCenter\(array \\\$context\): array\s*\{\s*if \(!\\\$this->hasContextPermission\(\\\$context, array\('project_management\.roles\.view'/",
            $pmModel
        )
);
check(
    'ROLES-01d',
    'management capability is decided by the server, not the browser',
    (bool) preg_match("/'can_manage' => \\\$this->hasContextPermission\(\\\$context, array\('project_management\.roles\.manage', '\*'\)\)/", $pmModel)
        && strpos($roles, 'can_manage') !== false
);

check(
    'ROLES-01e',
    'creating a role cannot be double-submitted into two roles',
    (bool) preg_match('/if \(b\.disabled\) \{ return; \}\s*b\.disabled = true;/', $roles)
        && (bool) preg_match('/if \(pb\.disabled\) \{ return; \} pb\.disabled = true;/', $roles)
        // A failed save must hand the button back, or the drawer becomes a dead end.
        && substr_count($roles, 'b.disabled = false;') >= 1
        && substr_count($roles, 'pb.disabled = false;') >= 1
);

// ---------------------------------------------------------------------------
// Viewport sizing that the 1366x768 requirement depends on.
// ---------------------------------------------------------------------------
$messages = $pageFiles['messages'] ?? '';
$board = $pageFiles['board'] ?? '';

// The dvh fallbacks each subtract a different guess at the shell chrome, and
// .pm-main is pinned to overflow:hidden for this page, so whichever rule wins
// decides whether the composer is reachable. The measured rule must win last.
$hasSupportsBlocks = preg_match_all('/@supports selector\(\.pm-main:has\(\.pm-messages-page\)\)/', $messages);
$lastSupportsAt = strrpos($messages, '@supports selector(.pm-main:has(.pm-messages-page))');
$lastFallbackAt = 0;
if (preg_match_all('/\.pm-messages-page\{[^}]*height:calc\(100dvh/', $messages, $fallbacks, PREG_OFFSET_CAPTURE)) {
    $lastFallbackAt = end($fallbacks[0])[1];
}
check(
    'UI-RESP-01f',
    'the Messages composer stays inside the viewport at every width',
    $hasSupportsBlocks >= 2
        && $lastSupportsAt !== false
        && $lastSupportsAt > $lastFallbackAt
        && (bool) preg_match('/@supports selector\(\.pm-main:has\(\.pm-messages-page\)\)\{\s*\.pm-messages-page\{height:100%;min-height:0\}/s', substr($messages, (int) $lastSupportsAt)),
    $lastSupportsAt > $lastFallbackAt
        ? 'measured sizing is re-asserted after the dvh fallbacks'
        : 'a 100dvh fallback still overrides the measured sizing'
);

check(
    'UI-RESP-01g',
    'the Board move dialog keeps its header and footer on screen',
    strpos($board, 'pm-board-dialog-body{padding:16px;display:grid;gap:12px;max-height:calc(100vh - 220px);overflow:auto}') !== false
);

check(
    'UI-A11Y-01n',
    'the Board move dialog closes on Escape and restores focus',
    (bool) preg_match("/function onDialogKeydown\(event\) \{\s*if \(event\.key !== 'Escape'\) \{ return; \}/", $board)
        && strpos($board, "document.addEventListener('keydown', onDialogKeydown, true);") !== false
        && strpos($board, "document.removeEventListener('keydown', onDialogKeydown, true);") !== false
        && strpos($board, 'dialogRestoreFocusTo') !== false
        && (bool) preg_match('/role="dialog" aria-modal="true" aria-label="Move work item"/', $board)
);

check(
    'UI-A11Y-01o',
    'the Board dialog key listener is released on page teardown',
    (bool) preg_match('/function teardownBoardPage\(\) \{.*?removeEventListener\(\'keydown\', onDialogKeydown, true\);.*?\}/s', $board)
);

// ---------------------------------------------------------------------------
// CLEAN-01  dead / duplicate / legacy code.
// ---------------------------------------------------------------------------
$routes = file_get_contents(FCPATH . 'app/Config/ProjectManagementRoutes.php');
preg_match_all('/->(?:get|post|put|patch|delete|match|add)\(\s*[^,]+,\s*[\'"]([^\'"]+::[^\'"]+)[\'"]/', $routes, $routeHits);
$deadRoutes = array();
foreach (array_unique($routeHits[1]) as $target) {
    list($class, $method) = explode('::', $target, 2);
    $method = preg_replace('#/[^/]*#', '', $method); // strip CI4 `/$1` and literal defaults
    $short = substr($class, strrpos($class, '\\') + 1);
    $path = '';
    foreach (array('app/Controllers/ProjectManagement/', 'API/V1/ProjectManagement/') as $dir) {
        if (is_file(FCPATH . $dir . $short . '.php')) {
            $path = FCPATH . $dir . $short . '.php';
            break;
        }
    }
    if ($path === '' || !preg_match('/function\s+' . preg_quote($method, '/') . '\s*\(/i', file_get_contents($path))) {
        $deadRoutes[] = $target;
    }
}
check(
    'CLEAN-01a',
    'every PMS route resolves to a real controller method',
    $deadRoutes === array(),
    $deadRoutes === array()
        ? count(array_unique($routeHits[1])) . ' route targets all resolve'
        : 'dead: ' . implode(', ', array_slice($deadRoutes, 0, 3))
);

$phpCorpus = '';
foreach (array('app/Controllers/ProjectManagement', 'app/Models/ProjectManagement', 'app/Services/ProjectManagement', 'API/V1/ProjectManagement') as $dir) {
    foreach (glob(FCPATH . $dir . '/*.php') as $f) {
        $phpCorpus .= file_get_contents($f);
    }
}
$phpCorpus .= $routes . implode('', $pageFiles);
// ProjectManagementAccessModel is deliberately unreferenced: it is a tripwire that
// throws if anything ever reaches for the retired standalone PMS login, so a second
// authentication path cannot quietly come back. Unreferenced is the point.
$intentionallyUnreferenced = array('ProjectManagementAccessModel');
$orphanClasses = array();
foreach (array('app/Controllers/ProjectManagement', 'app/Models/ProjectManagement', 'app/Services/ProjectManagement', 'API/V1/ProjectManagement') as $dir) {
    foreach (glob(FCPATH . $dir . '/*.php') as $f) {
        $name = basename($f, '.php');
        if (in_array($name, $intentionallyUnreferenced, true)) {
            continue;
        }
        if (substr_count($phpCorpus, $name) - substr_count(file_get_contents($f), $name) <= 0) {
            $orphanClasses[] = $name;
        }
    }
}
check(
    'CLEAN-01b',
    'no PMS controller, model or service is left unreferenced',
    $orphanClasses === array(),
    $orphanClasses === array() ? 'all classes referenced' : 'orphans: ' . implode(', ', $orphanClasses)
);

$accessModel = file_get_contents(FCPATH . 'app/Models/ProjectManagement/ProjectManagementAccessModel.php');
check(
    'CLEAN-01f',
    'the retired standalone-login tripwire still refuses every entry point',
    substr_count($accessModel, 'throw $this->standaloneAccessDisabled();') >= 4
        && (bool) preg_match('/function schemaReady\(\): bool\s*\{\s*return false;/', $accessModel)
        && strpos($phpCorpus, 'new ProjectManagementAccessModel') === false,
    'unreferenced by design; every legacy entry point throws'
);

// The two dedicated entity pages are rendered as `$this->pmPagesFolder . '/slug'`,
// so match the concatenated form as well as the registered page slugs.
$controllerCorpus = '';
foreach (glob(FCPATH . 'app/Controllers/ProjectManagement/*.php') as $f) {
    $controllerCorpus .= file_get_contents($f);
}
$orphanViews = array();
foreach (array_keys($pageFiles) as $slug) {
    if (strpos($controllerCorpus, "'" . $slug . "'") === false
        && strpos($controllerCorpus, 'pages/' . $slug) === false
        && strpos($controllerCorpus, "'/" . $slug . "'") === false) {
        $orphanViews[] = $slug;
    }
}
check(
    'CLEAN-01c',
    'every PMS page view is reachable from the controller',
    $orphanViews === array(),
    $orphanViews === array() ? count($pageFiles) . ' page views reachable' : 'orphans: ' . implode(', ', $orphanViews)
);

preg_match_all('/window\.([A-Za-z_][A-Za-z0-9_]*)\s*=/', $shellJs, $globalHits);
$globals = array_values(array_unique($globalHits[1]));
check(
    'CLEAN-01d',
    'the shell bundle exposes exactly one global',
    $globals === array('ProjectManagement'),
    'globals: ' . implode(', ', $globals)
);

// A second binding of any of these would be the duplicate-listener class of bug
// this pass fixed for popstate/hashchange.
$bindingCounts = array();
preg_match_all('/(document|window)\.addEventListener\(\s*[\'"]([a-zA-Z]+)[\'"]/', $shellJs, $bindHits, PREG_SET_ORDER);
foreach ($bindHits as $hit) {
    $key = $hit[1] . ':' . $hit[2];
    $bindingCounts[$key] = ($bindingCounts[$key] ?? 0) + 1;
}
check(
    'CLEAN-01e',
    'history and delegated shell events are each bound once',
    ($bindingCounts['window:popstate'] ?? 0) === 1
        && ($bindingCounts['window:hashchange'] ?? 0) === 1
        && ($bindingCounts['document:click'] ?? 0) === 1
        && ($bindingCounts['document:change'] ?? 0) === 1
        && ($bindingCounts['document:input'] ?? 0) === 1,
    'popstate=' . ($bindingCounts['window:popstate'] ?? 0)
        . ' hashchange=' . ($bindingCounts['window:hashchange'] ?? 0)
        . ' click=' . ($bindingCounts['document:click'] ?? 0)
);

echo PHP_EOL . str_repeat('=', 62) . PHP_EOL;
echo "PASS: $pass    FAIL: $fail" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
