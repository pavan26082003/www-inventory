<?php
/**
 * Static verification for Field Operations employee self-service rebuild.
 * No database required. PHP 7.4 compatible.
 */
$root = dirname(__DIR__, 2);
$pass = 0;
$fail = 0;

function assertTrue($cond, $name, &$pass, &$fail)
{
    if ($cond) {
        $pass++;
        echo "PASS  {$name}\n";
    } else {
        $fail++;
        echo "FAIL  {$name}\n";
    }
}

$self = $root . '/app/Views/Hrms/pages/field-operations-self.php';
$myWork = $root . '/app/Views/Hrms/pages/field-operations-my-work.php';
$myClaims = $root . '/app/Views/Hrms/pages/field-operations-my-claims.php';
$ctrl = $root . '/API/V1/HRMS/HRMSFieldOperationsApiController.php';
$routes = $root . '/app/Config/HRMS_Routes.php';
$index = $root . '/app/Views/Hrms/index.php';
$hrmsJs = $root . '/HRMS_Assets/js/hrms.js';
$manager = $root . '/app/Views/Hrms/pages/field-operations.php';

assertTrue(is_file($self), 'self page exists', $pass, $fail);
$selfSrc = file_get_contents($self);
assertTrue(strpos($selfSrc, 'fo-self-') !== false, 'self page uses fo-self- prefix', $pass, $fail);
assertTrue(strpos($selfSrc, 'My Field Work') !== false, 'self page has My Field Work', $pass, $fail);
assertTrue(strpos($selfSrc, 'My Travel') !== false, 'self page has Travel & Claims', $pass, $fail);
assertTrue(strpos($selfSrc, 'Next Actions') === false, 'Next Actions panel removed', $pass, $fail);
assertTrue(strpos($selfSrc, 'fo-self-drawer') !== false && strpos($selfSrc, 'data-fo-self-drawer-close') !== false, 'right assignment drawer present with close control', $pass, $fail);
assertTrue(strpos($selfSrc, 'fo-self-panel-map') !== false, 'map panel class present', $pass, $fail);
assertTrue(strpos($selfSrc, 'fo-self-detail-panel') === false, 'legacy third detail panel removed', $pass, $fail);
assertTrue(
    (bool) preg_match('/fo-self-panel-map[\s\S]{0,400}fo-self-panel-assign[\s\S]{0,500}drawerHtml/', $selfSrc),
    'desktop order keeps Map then Assignments before drawer rendering',
    $pass,
    $fail
);
assertTrue(strpos($selfSrc, 'travelBudgetSubmit') !== false || strpos($selfSrc, 'travelBudget') !== false, 'budget API wired', $pass, $fail);
assertTrue(strpos($selfSrc, 'monthlyClaimSubmit') !== false || strpos($selfSrc, 'monthlyClaim') !== false, 'monthly claim API wired', $pass, $fail);
assertTrue(strpos($selfSrc, 'startWork') !== false && strpos($selfSrc, 'linkTrackingSecure') !== false, 'start work + tracking link', $pass, $fail);
assertTrue(strpos($selfSrc, 'ERPTrackingClient') !== false, 'reuses ERPTrackingClient', $pass, $fail);

$mw = file_get_contents($myWork);
$mc = file_get_contents($myClaims);
assertTrue(strpos($mw, 'field-operations-self.php') !== false, 'my-work wrapper loads self page', $pass, $fail);
assertTrue(strpos($mc, 'field-operations-self.php') !== false, 'my-claims wrapper loads self page', $pass, $fail);
assertTrue(strpos($mw, "page_mode = 'mywork'") !== false || strpos($mw, 'mywork') !== false, 'my-work mode', $pass, $fail);
assertTrue(strpos($mc, 'myclaims') !== false, 'my-claims mode', $pass, $fail);

$ctrlSrc = file_get_contents($ctrl);
assertTrue(strpos($ctrlSrc, 'function my_claims') !== false, 'controller my_claims()', $pass, $fail);
assertTrue(strpos($ctrlSrc, 'function guardFieldAgentOrManage') !== false, 'guardFieldAgentOrManage exists', $pass, $fail);
assertTrue(strpos($ctrlSrc, 'function guardManagerWorkspace') !== false, 'guardManagerWorkspace exists', $pass, $fail);
assertTrue(strpos($ctrlSrc, 'function guardSettings') !== false, 'guardSettings exists', $pass, $fail);
assertTrue(strpos($ctrlSrc, 'function guardEmployeeSelfService') !== false, 'guardEmployeeSelfService exists', $pass, $fail);
assertTrue((bool) preg_match('/employeeModes[\s\S]{0,120}guardEmployeeSelfService|mywork[\s\S]{0,80}myclaims[\s\S]{0,200}guardEmployeeSelfService/', $ctrlSrc), 'employee modes use guardEmployeeSelfService', $pass, $fail);
assertTrue((bool) preg_match('/configs[\s\S]{0,120}guardSettings|guardSettings[\s\S]{0,200}configs/', $ctrlSrc)
    || (bool) preg_match('/settingsModes[\s\S]{0,80}configs/', $ctrlSrc), 'settings mode uses guardSettings', $pass, $fail);
assertTrue((bool) preg_match('/location_search[\s\S]{0,200}guardFieldAgentOrManage/', $ctrlSrc), 'location_search uses field-agent guard', $pass, $fail);
assertTrue((bool) preg_match('/location_reverse[\s\S]{0,200}guardFieldAgentOrManage/', $ctrlSrc), 'location_reverse uses field-agent guard', $pass, $fail);

$routeSrc = file_get_contents($routes);
assertTrue(strpos($routeSrc, 'field-operations-my-claims') !== false, 'route my-claims registered', $pass, $fail);
assertTrue(strpos($routeSrc, 'field-operations-my-work') !== false, 'route my-work registered', $pass, $fail);

$nav = file_get_contents($index);
assertTrue(strpos($nav, 'foShowEmployeeSelfNav') !== false, 'nav has employee self flag', $pass, $fail);
assertTrue(strpos($nav, 'foShowManagerNav') !== false, 'nav has manager flag', $pass, $fail);
assertTrue(strpos($nav, 'foShowDualFoNav') !== false, 'nav has dual-role section flag', $pass, $fail);
assertTrue(strpos($nav, 'can_start_own_tracking') === false || !preg_match('/foShowEmployeeSelfNav\s*=[\s\S]{0,200}can_start_own_tracking/', $nav), 'employee self nav does not use can_start_own_tracking', $pass, $fail);
assertTrue((bool) preg_match('/foShowEmployeeSelfNav\s*=\s*!empty\(\$fieldOperationsAccess\[\'is_field_agent\'\]\)/', $nav), 'employee self nav requires is_field_agent', $pass, $fail);
assertTrue(strpos($nav, 'nav-sub-label') !== false, 'dual-role section labels present', $pass, $fail);
assertTrue(strpos($nav, 'field-operations-my-work') !== false, 'nav links My Field Work', $pass, $fail);
assertTrue(strpos($nav, 'field-operations-my-claims') !== false, 'nav links My Travel & Claims', $pass, $fail);

$js = file_get_contents($hrmsJs);
assertTrue(strpos($js, 'field-operations-my-work') !== false, 'hrms.js route my-work', $pass, $fail);
assertTrue(strpos($js, 'field-operations-my-claims') !== false, 'hrms.js route my-claims', $pass, $fail);

// Manager page must remain a separate file (not replaced by self page).
assertTrue(is_file($manager), 'manager field-operations.php still exists', $pass, $fail);
$mgr = file_get_contents($manager);
assertTrue(strpos($mgr, 'fo-overview') !== false || strpos($mgr, 'fieldops-page') !== false, 'manager page markers intact', $pass, $fail);
assertTrue(strpos($mgr, 'fo-self-page') === false, 'manager page does not use fo-self shell', $pass, $fail);

// PHP 7.4 static scan on PHP portion only (exclude inline JS).
$phpOnly = $selfSrc;
if (preg_match('/<script[\s>]/i', $phpOnly)) {
    $phpOnly = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $phpOnly);
}
$php8 = array();
if (preg_match('/\bmatch\s*\(/', $phpOnly)) $php8[] = 'match';
if (preg_match('/\?\?\=/', $phpOnly)) $php8[] = '??=';
if (preg_match('/(?<![a-zA-Z0-9_])fn\s*\(/', $phpOnly)) $php8[] = 'arrow fn';
assertTrue(empty($php8), 'self page PHP 7.4 syntax scan', $pass, $fail);

echo "\nRESULT pass={$pass} fail={$fail}\n";
exit($fail > 0 ? 1 : 0);
