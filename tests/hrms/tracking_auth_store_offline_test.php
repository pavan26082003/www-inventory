<?php

/** Run with php -n. Stand-in mysqli classes prohibit real DB/network access. */
if (class_exists('mysqli')) {
    fwrite(STDERR, "Use php -n for this isolated test; no real mysqli connections are allowed.\n");
    exit(2);
}
if (!class_exists('mysqli', false)) {
class mysqli
{
    public static $failure = '';
    public static $connections = array();
    public $connect_errno = 0;
    public $errno = 0;
    private $database;
    public function __construct($host, $user, $password, $database, $port)
    {
        $this->database = $database;
        self::$connections[] = $database;
        if ($database !== 'offline_portal' && $database !== 'offline_hrms') {
            throw new RuntimeException('Unexpected database target');
        }
        if ($database === 'offline_portal' && self::$failure === 'connect') { $this->connect_errno = 1045; }
    }
    public function set_charset($charset) { return true; }
    public function prepare($sql)
    {
        if ($this->database === 'offline_portal' && self::$failure === 'prepare') { $this->errno = 1146; return false; }
        return new mysqli_stmt($this->database, $sql);
    }
    public function close() {}
}
class mysqli_stmt
{
    public $errno = 0;
    private $database;
    private $sql;
    private $bound = array();
    public function __construct($database, $sql) { $this->database = $database; $this->sql = $sql; }
    public function bind_param($types, &...$values) { return true; }
    public function execute()
    {
        if ($this->database === 'offline_portal' && mysqli::$failure === 'execute') { $this->errno = 1142; return false; }
        return true;
    }
    public function store_result() { return true; }
    public function bind_result(&...$columns) { $this->bound = &$columns; return true; }
    public function fetch()
    {
        if ($this->database === 'offline_portal') {
            if (mysqli::$failure === 'missing_session') { return false; }
            if (strpos($this->sql, '`fixture_sessions`') === false) { throw new RuntimeException('Wrong session table'); }
            $values = array(serialize(array('user_id' => 177)));
        } else {
            if (mysqli::$failure === 'missing_employee') { return false; }
            $values = array(94, 41, 2, 3, 177, 'Offline employee', 'fixture@example.invalid',
                mysqli::$failure === 'inactive_employee' ? 'inactive' : 'active', 'employee', 'FIXTURE-94');
        }
        foreach ($values as $index => $value) { $this->bound[$index] = $value; }
        return true;
    }
    public function free_result() {}
    public function close() {}
}

}

foreach (array('ERP_SESSION_DB_HOST' => 'offline-host', 'ERP_SESSION_DB_USERNAME' => 'offline-reader',
    'ERP_SESSION_DB_PASSWORD' => '', 'ERP_SESSION_DB_DATABASE' => 'offline_portal', 'ERP_SESSION_DB_PORT' => '3306',
    'ERP_SESSION_TABLE' => 'fixture_sessions', 'ERP_SESSION_COOKIE' => 'fixture_cookie',
    'HRMS_DB_HOST' => 'offline-host', 'HRMS_DB_USERNAME' => 'offline-reader', 'HRMS_DB_PASSWORD' => 'fixture',
    'HRMS_DB_DATABASE' => 'offline_hrms') as $key => $value) { putenv($key . '=' . $value); }
require dirname(__DIR__, 2) . '/API/V1/Tracking/_bootstrap.php';
$checks = 0;
$failures = 0;
function storeCheck(bool $ok, string $name): void
{
    global $checks, $failures;
    $checks++;
    $failures += $ok ? 0 : 1;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}
$_COOKIE = array('fixture_cookie' => str_repeat('a', 32));
foreach (array('connect', 'prepare', 'execute') as $mode) {
    mysqli::$failure = $mode;
    mysqli::$connections = array();
    $actor = tracking_actor_from_erp_session();
    storeCheck(!$actor['authenticated'] && tracking_auth_reason() === 'session_store_unavailable', $mode . ' failure denies authentication');
    storeCheck(mysqli::$connections === array('offline_portal'), $mode . ' failure occurs before HRMS mapping');
    storeCheck(strpos(tracking_auth_failure_message(tracking_auth_reason()), 'could not be linked') === false, $mode . ' failure does not accuse employee mapping');
    $diagnostic = tracking_auth_diagnostic();
    storeCheck($diagnostic['stage'] === $mode && $diagnostic['database_error_code'] > 0
        && count($diagnostic) === 2, $mode . ' response diagnostic contains only stage and numeric code');
}
mysqli::$failure = 'missing_session';
$actor = tracking_actor_from_erp_session();
storeCheck(!$actor['authenticated'] && tracking_auth_reason() === 'session_not_found', 'Missing session still requires login');
mysqli::$failure = 'missing_employee';
$actor = tracking_actor_from_erp_session();
storeCheck(!$actor['authenticated'] && tracking_auth_reason() === 'hrms_user_not_mapped', 'Actual unmapped employee remains rejected');
mysqli::$failure = 'inactive_employee';
$actor = tracking_actor_from_erp_session();
storeCheck(!$actor['authenticated'] && tracking_auth_reason() === 'hrms_user_inactive', 'Inactive employee remains rejected');
mysqli::$failure = '';
$actor = tracking_actor(array('user_id' => 999, 'brand_id' => 999, 'employee_id' => 999));
storeCheck($actor['authenticated'] && $actor['main_user_id'] === 177 && $actor['hrms_user_id'] === 94,
    'Authenticated identity comes from session and HRMS, not request IDs');
storeCheck($actor['brand_id'] === 41 && $actor['source'] === 'erp_session', 'Server-resolved brand and actor contract retained');
storeCheck(tracking_auth_reason() === 'ok', 'Successful mapping clears failure reason');
storeCheck(tracking_auth_diagnostic() === array(), 'Successful mapping clears stale diagnostics');
echo 'RESULT checks=' . $checks . ' failures=' . $failures . ' real_database_connections=0 network_requests=0' . PHP_EOL;
exit($failures ? 1 : 0);
