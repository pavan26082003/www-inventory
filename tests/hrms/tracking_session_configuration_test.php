<?php

/** Offline regression: reads config defaults only; never opens a database. */
require dirname(__DIR__, 2) . '/API/V1/Tracking/_bootstrap.php';

$checks = 0;
$failures = 0;
function sessionCheck(bool $ok, string $name): void
{
    global $checks, $failures;
    $checks++;
    $failures += $ok ? 0 : 1;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}
function sessionFixture(array $env = array(), array $databaseOverride = array(), array $appOverride = array()): array
{
    $database = array(
        'defaultGroup' => 'default',
        'default' => array('hostname' => 'deployed-session-host', 'username' => 'session-reader',
            'password' => 'fixture-secret', 'database' => 'deployed_portal', 'port' => 3307,
            'DBDriver' => 'MySQLi', 'DBPrefix' => 'portal_', 'charset' => 'utf8mb4', 'DSN' => ''),
        'sessions' => array('hostname' => 'isolated-session-host', 'username' => 'isolated-reader',
            'password' => 'isolated-fixture', 'database' => 'isolated_portal', 'port' => 3310, 'DBDriver' => 'MySQLi'),
    );
    $app = array('sessionDriver' => 'CodeIgniter\\Session\\Handlers\\DatabaseHandler',
        'sessionCookieName' => 'portal_session', 'sessionSavePath' => 'ci_sessions', 'sessionExpiration' => 1800);
    return tracking_resolve_session_config(array_replace($database, $databaseOverride), array_replace($app, $appOverride),
        static function (string $key) use ($env): ?string { return array_key_exists($key, $env) ? $env[$key] : null; });
}
function sessionRejects(array $env = array(), array $db = array(), array $app = array()): bool
{
    try { sessionFixture($env, $db, $app); return false; }
    catch (RuntimeException $e) { return true; }
}

$settings = sessionFixture();
sessionCheck($settings['hostname'] === 'deployed-session-host' && $settings['username'] === 'session-reader'
    && $settings['database'] === 'deployed_portal' && $settings['password'] === 'fixture-secret', 'Deployed Database.php settings replace hard-coded local defaults');
sessionCheck($settings['port'] === 3307 && $settings['table'] === 'portal_ci_sessions', 'Configured port and prefixed session table');
sessionCheck($settings['cookie'] === 'portal_session' && $settings['lifetime'] === 1800, 'App.php session cookie and lifetime');
$settings = sessionFixture(array('ERP_DB_DATABASE' => 'erp_business', 'ERP_DB_USERNAME' => 'wrong-business-reader'));
sessionCheck($settings['database'] === 'deployed_portal' && $settings['username'] === 'session-reader', 'ERP business database cannot redirect session lookup');
$settings = sessionFixture(array('database.default.database' => 'environment_portal', 'database.default.port' => '4406'));
sessionCheck($settings['database'] === 'environment_portal' && $settings['port'] === 4406, 'Selected CI group environment overrides deployed defaults');
$settings = sessionFixture(array('database.default.database' => 'environment_portal', 'ERP_SESSION_DB_DATABASE' => 'explicit_portal'));
sessionCheck($settings['database'] === 'explicit_portal', 'Explicit Tracking session override has priority');
$settings = sessionFixture(array('ERP_SESSION_DB_PASSWORD' => ''));
sessionCheck($settings['password'] === '', 'Explicit empty password is not replaced by local password');
$settings = sessionFixture(array('database.default.password' => ' password with spaces '));
sessionCheck($settings['password'] === ' password with spaces ', 'Password whitespace preserved');
$settings = sessionFixture(array(), array(), array('sessionDBGroup' => 'sessions'));
sessionCheck($settings['database'] === 'isolated_portal' && $settings['port'] === 3310, 'App sessionDBGroup selects the correct database group');
$settings = sessionFixture(array('database.defaultGroup' => 'sessions', 'database.sessions.database' => 'alternate_env'));
sessionCheck($settings['database'] === 'alternate_env', 'Configured default group and its environment overrides');
$settings = sessionFixture(array('ERP_SESSION_DB_GROUP' => 'sessions', 'ERP_SESSION_TABLE' => 'specific_sessions'));
sessionCheck($settings['database'] === 'isolated_portal' && $settings['table'] === 'specific_sessions', 'Explicit group and exact table override');
$settings = sessionFixture(array('ERP_SESSION_TABLE' => 'specific_sessions', 'ERP_SESSION_COOKIE' => 'specific_cookie'));
sessionCheck($settings['table'] === 'specific_sessions' && $settings['cookie'] === 'specific_cookie', 'Explicit table is not prefixed twice');
$settings = sessionFixture(array(), array(), array('sessionSavePath' => 'portal_ci_sessions'));
sessionCheck($settings['table'] === 'portal_ci_sessions', 'Already-prefixed table remains unchanged');
sessionCheck(sessionRejects(array('ERP_SESSION_TABLE' => 'ci_sessions` WHERE 1=1 --')), 'Invalid table identifier fails closed');
sessionCheck(sessionRejects(array('ERP_SESSION_DB_GROUP' => 'absent')), 'Missing DB group fails closed');
sessionCheck(sessionRejects(array('ERP_SESSION_DB_PORT' => 'not-a-port')), 'Invalid port fails closed');
sessionCheck(sessionRejects(array('ERP_SESSION_DB_PORT' => '70000')), 'Out-of-range port fails closed');
sessionCheck(sessionRejects(array('ERP_SESSION_LIFETIME' => '-1')), 'Negative lifetime fails closed');
sessionCheck(sessionRejects(array('ERP_SESSION_DB_DATABASE' => '')), 'Empty session schema fails closed');
sessionCheck(sessionRejects(array(), array(), array('sessionDriver' => 'CodeIgniter\\Session\\Handlers\\FileHandler')), 'Unsupported session handler does not silently read a database');
sessionCheck(sessionRejects(array('database.default.DSN' => 'mysql://fixture-only')), 'DSN is not silently ignored');
$settings = sessionFixture(array('ERP_SESSION_LIFETIME' => '0'));
sessionCheck($settings['lifetime'] === 0, 'Zero session lifetime retained');

$message = tracking_auth_failure_message('session_store_unavailable');
sessionCheck(strpos($message, 'database') !== false && strpos($message, 'not been verified') !== false
    && strpos($message, 'could not be linked') === false, 'Reported session-store outage does not blame employee mapping');
sessionCheck(strpos(tracking_auth_failure_message('hrms_store_unavailable'), 'database') !== false, 'HRMS store outage has a database-specific message');
sessionCheck(strpos(tracking_auth_failure_message('hrms_user_not_mapped'), 'employee record') !== false, 'Actual missing employee mapping keeps its specific message');
sessionCheck(strpos(tracking_auth_failure_message('hrms_user_inactive'), 'active HRMS') !== false, 'Inactive employee remains denied');
sessionCheck(strpos(tracking_auth_failure_message('no_session_cookie'), 'log in') !== false, 'Missing cookie still requests login');
sessionCheck(strpos(tracking_auth_failure_message('session_unreadable'), 'could not read') !== false, 'Unreadable session is not reported as missing employee');

// No constructor is invoked: reading the deployed defaults makes no connection.
sessionCheck(isset(tracking_ci_config_defaults('Database')['default']), 'Actual deployed Database config can be inspected without CI bootstrap');
sessionCheck(isset(tracking_ci_config_defaults('App')['sessionSavePath']), 'Actual deployed App config can be inspected without starting a session');
$savedCookie = $_COOKIE;
$_COOKIE = array();
$actor = tracking_actor_from_erp_session();
sessionCheck(empty($actor['authenticated']) && tracking_auth_reason() === 'no_session_cookie', 'Real actor path without cookie is denied before any database call');
$_COOKIE = $savedCookie;

putenv('TRACKING_CONFIGURATION_TEST_PORT=4567');
sessionCheck(tracking_env_int('TRACKING_CONFIGURATION_TEST_PORT', 3306) === 4567, 'Integer settings use common environment resolution');
putenv('TRACKING_CONFIGURATION_TEST_PORT');
$_ENV['TRACKING_CONFIGURATION_TEST_PORT'] = '4568';
sessionCheck(tracking_env_int('TRACKING_CONFIGURATION_TEST_PORT', 3306) === 4568, 'Integer settings support injected environment values');
unset($_ENV['TRACKING_CONFIGURATION_TEST_PORT']);
echo 'RESULT checks=' . $checks . ' failures=' . $failures . ' database_connections=0 network_requests=0' . PHP_EOL;
exit($failures ? 1 : 0);
