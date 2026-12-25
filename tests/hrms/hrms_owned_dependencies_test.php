<?php

/**
 * Offline dependency regression: no framework bootstrap, network or real DB.
 * Run: php tests/hrms/hrms_owned_dependencies_test.php
 * PHP 7.4 compatible. Query doubles fail closed on unexpected table access.
 */
$root = dirname(__DIR__, 2);
$forbiddenLoads = array();
spl_autoload_register(function ($class) use ($root, &$forbiddenLoads) {
    if (strpos($class, 'Config\\') === 0
        || $class === 'App\\Services\\Common\\RichTextSanitizer'
        || $class === 'App\\Services\\ERP\\ErpUniversalRequestService') {
        $forbiddenLoads[] = $class;
        throw new RuntimeException('Forbidden dependency requested: ' . $class);
    }
    if (strpos($class, 'App\\') === 0) {
        $file = $root . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});
$checks = 0;
$failures = 0;
function dependencyCheck($condition, string $name): void
{
    global $checks, $failures;
    $checks++;
    if (!$condition) {
        $failures++;
    }
    echo ($condition ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}
function dependencyRejects(callable $callback): bool
{
    try {
        $callback();
        return false;
    } catch (InvalidArgumentException $e) {
        return true;
    }
}

class DependencyAttendanceClient extends App\Services\HRMS\Attendance\AttendanceApiClient
{
    public $configured = true;
    public $unavailable = false;
    public $ackUnavailable = false;
    public $events = array();
    public $queries = array();
    public $acks = array();
    public function __construct() {}
    public function isConfigured(): bool { return $this->configured; }
    public function getBatchSize(): int { return 500; }
    public function getEvents(array $filters): array
    {
        $this->queries[] = $filters;
        if ($this->unavailable) {
            throw new RuntimeException('Synthetic API unavailable');
        }
        return array('events' => $this->events, 'pagination' => array('has_more' => false));
    }
    public function acknowledgeEvents(array $events): array
    {
        if ($this->ackUnavailable) {
            throw new RuntimeException('Synthetic acknowledgement unavailable');
        }
        $this->acks = array_merge($this->acks, $events);
        return array('success' => true);
    }
}

class DependencyAttendanceModel extends App\Models\HRMS\HRMSAttendanceModel
{
    public $queries = array();
    public function __construct(DependencyAttendanceClient $client)
    {
        // Do not construct the real DB-backed base model.
        $property = new ReflectionProperty(App\Models\HRMS\HRMSAttendanceModel::class, 'attendanceApiClient');
        $property->setAccessible(true);
        $property->setValue($this, $client);
    }
    private function capture(string $sql, array $params): void
    {
        if (strpos($sql, 'hrms_') === false || preg_match('/\bad_(attendance_events|devices)\b/i', $sql)) {
            throw new RuntimeException('Unexpected query: ' . $sql);
        }
        $this->queries[] = array($sql, $params);
    }
    protected function fetchAll(string $sql, array $params = []): array
    {
        $this->capture($sql, $params);
        if (strpos($sql, 'hrms_external_company_mappings') === false || $params[0] !== 41) {
            throw new RuntimeException('Unexpected mapping query');
        }
        return array(array('external_company_id' => '9041', 'brand_id' => 41, 'default_branch_id' => null));
    }
    protected function fetchOne(string $sql, array $params = []): array
    {
        $this->capture($sql, $params);
        if (strpos($sql, 'hrms_external_attendance_sync_runs') === false && strpos($sql, 'hrms_users') === false) {
            throw new RuntimeException('Unexpected lookup');
        }
        return array();
    }
    protected function insertRow(string $table, array $data): int
    {
        $this->capture($table, $data);
        if ($table !== 'hrms_external_attendance_sync_runs') {
            throw new RuntimeException('Unexpected insertion');
        }
        return 101;
    }
    protected function updateRows(string $table, array $data, array $where): bool
    {
        $this->capture($table, array($data, $where));
        if ($table !== 'hrms_external_attendance_sync_runs') {
            throw new RuntimeException('Unexpected update');
        }
        return true;
    }
    protected function executeStatement(string $sql, array $params = []): bool
    {
        $this->capture($sql, $params);
        if (strpos($sql, 'hrms_external_device_mappings') === false && strpos($sql, 'hrms_external_attendance_imports') === false) {
            throw new RuntimeException('Unexpected write');
        }
        return true;
    }
}

// Both old public entry points execute the real HTTP orchestration against doubles.
foreach (array('syncDeviceDatabaseAttendance', 'syncFaceRecognitionAttendance', 'syncAttendanceApiEvents') as $method) {
    $client = new DependencyAttendanceClient();
    $model = new DependencyAttendanceModel($client);
    $result = $model->$method(41, array('date' => '2026-09-10', 'branch_id' => 52, 'factor_user_id' => 61, 'after_id' => 7));
    dependencyCheck($result['success'] && $result['data']['transport'] === 'http_api', $method . ' uses HTTP');
    dependencyCheck($result['data']['source_code'] === 'attendance_device_db', $method . ' retains import identity');
    dependencyCheck(count($client->queries) === 1 && $client->queries[0]['brand_id'] === '9041'
        && $client->queries[0]['branch_id'] === 52 && $client->queries[0]['factor_user_id'] === 61
        && $client->queries[0]['after_id'] === 7, $method . ' forwards mapped brand and filters');
    if ($method !== 'syncAttendanceApiEvents') {
        dependencyCheck($result['data']['branch_id'] === 52, $method . ' preserves legacy branch summary');
    }
    $client->configured = false;
    $client->queries = array();
    $result = $model->$method(41);
    dependencyCheck(!$result['success'] && strpos($result['message'], 'ATTENDANCE_API_BASE_URL') !== false
        && !$client->queries, $method . ' unconfigured fails without fallback');
    $client->configured = true;
    $client->unavailable = true;
    $result = $model->$method(41);
    dependencyCheck(!$result['success'] && $result['data']['failed_count'] === 1, $method . ' outage fails without fallback');
    $client->queries = array();
    $result = $model->$method(0);
    dependencyCheck(!$result['success'] && !$client->queries, $method . ' invalid brand rejected before HTTP');
}

$client = new DependencyAttendanceClient();
$model = new DependencyAttendanceModel($client);
$event = array('event_id' => 71, 'event_uid' => 'offline-fixture-71', 'factor_user_id' => 61,
    'factor_brand_id' => '9042', 'device_uid' => 'offline-device', 'event_at' => '2026-09-10T09:00:00+05:30');
$client->events = array($event);
$result = $model->syncDeviceDatabaseAttendance(41);
dependencyCheck($result['data']['invalid_count'] === 1 && $result['data']['imported_count'] === 0
    && $client->acks[0]['status'] === 'failed', 'Cross-brand event rejected and acknowledged through HTTP');
$client->events[0]['factor_brand_id'] = '9041';
$client->acks = array();
$result = $model->syncFaceRecognitionAttendance(41);
dependencyCheck($result['data']['unmatched_count'] === 1 && $result['data']['devices_synced'] === 1
    && $client->acks[0]['status'] === 'unmatched', 'Unmatched employee audited in HRMS and acknowledged through HTTP');
$client->ackUnavailable = true;
$result = $model->syncDeviceDatabaseAttendance(41);
dependencyCheck($result['data']['acknowledgement_failed'] === true, 'Acknowledgement outage is reported without DB fallback');

$sanitizer = new App\Services\HRMS\Support\RichTextSanitizer();
$clean = $sanitizer->sanitize('<p onclick="bad()">Hello {{candidate_name}}<script>bad()</script><a href="javascript:bad()">link</a></p>', array('candidate_name'));
dependencyCheck(strpos($clean, 'onclick') === false && strpos($clean, '<script') === false
    && strpos($clean, 'javascript:') === false && strpos($clean, '{{candidate_name}}') !== false, 'Sanitizer blocks active content and preserves supported merge fields');
dependencyCheck(dependencyRejects(function () use ($sanitizer) { $sanitizer->sanitize(''); }), 'Sanitizer rejects empty content');
dependencyCheck(dependencyRejects(function () use ($sanitizer) { $sanitizer->sanitize('<p>{{unknown}}</p>'); }), 'Sanitizer rejects unknown merge fields');
dependencyCheck($sanitizer->sanitizeSubject("<b>Hello</b>\r\n{{candidate_name}}", array('candidate_name')) === 'Hello {{candidate_name}}', 'Subject normalization preserved');
$offer = new App\Services\HRMS\Recruitment\OfferTemplateRenderer();
$html = $offer->render('<p>{{candidate_name}}</p>', array('candidate_name' => '<img src=x onerror=bad()>'));
dependencyCheck(strpos($html, '<img') === false && strpos($html, '&lt;img') !== false, 'Offer renderer uses HRMS sanitizer and escapes candidate data');
$onboarding = new App\Services\HRMS\Recruitment\OnboardingAcknowledgementTemplateRenderer();
$html = $onboarding->render('<p>{{candidate_name}}</p>{{asset_items}}', array('candidate_name' => 'Offline fixture', 'asset_items_html' => '<p onclick="bad()">Laptop<script>bad()</script></p>'));
dependencyCheck(strpos($html, 'Laptop') !== false && strpos($html, '<script') === false
    && strpos($html, 'onclick') === false, 'Onboarding handover renderer uses HRMS sanitizer');

// Golden class-body hashes captured from the original services before relocation.
// Tests also work when the shared service files are omitted from an HRMS package.
$serviceSnapshots = array(
    'RichTextSanitizer' => array('HRMS/Support', '5e35002f276c0c91fd04637d5eb72c4f86c2d5b60c2183272b5857015e91d101'),
    'ErpUniversalRequestService' => array('HRMS/Integrations', '940e2be9b635a47481b7057f7b8d731f896825c9a888500860f93812636746ef'),
);
foreach ($serviceSnapshots as $class => $snapshot) {
    $new = file_get_contents($root . '/app/Services/' . $snapshot[0] . '/' . $class . '.php');
    $new = str_replace("\r\n", "\n", $new);
    dependencyCheck(hash('sha256', trim(substr($new, strpos($new, 'class ' . $class)))) === $snapshot[1], $class . ' complete class-body parity');
}

class DependencyErpResult
{
    private $rows;
    public function __construct(array $rows) { $this->rows = $rows; }
    public function fetch_assoc() { return array_shift($this->rows); }
    public function free(): void {}
}
class DependencyErpStatement
{
    private $db;
    private $sql;
    private $params = array();
    public function __construct($db, string $sql) { $this->db = $db; $this->sql = $sql; }
    public function bind_param($types, &...$params): bool { $this->params = $params; return true; }
    public function execute(): bool
    {
        if (strpos($this->sql, 'UPDATE') === 0) { $this->db->updates[] = array($this->sql, $this->params); }
        return true;
    }
    public function get_result()
    {
        return new DependencyErpResult(in_array($this->params[0], array('7', 'offline-key'), true) ? array(array('id' => 7)) : array());
    }
    public function close(): void {}
}
class DependencyErpDb
{
    public $updates = array();
    public function real_escape_string(string $value): string { return $value; }
    public function query(string $sql)
    {
        if ($sql !== 'SHOW COLUMNS FROM `erp_requests`') { throw new RuntimeException('Unexpected ERP query'); }
        $rows = array();
        foreach (array('request_status', 'approval_status', 'fulfillment_status', 'updated_at', 'completed_at', 'request_description') as $field) {
            $rows[] = array('Field' => $field);
        }
        return new DependencyErpResult($rows);
    }
    public function prepare(string $sql)
    {
        if (strpos($sql, 'erp_requests') === false) { throw new RuntimeException('Unexpected ERP table'); }
        return new DependencyErpStatement($this, $sql);
    }
}
class DependencyErpService extends App\Services\HRMS\Integrations\ErpUniversalRequestService
{
    public function __construct($db) { $this->db = $db; }
}
$db = new DependencyErpDb();
$erp = new DependencyErpService($db);
dependencyCheck($erp->markCompleted(7) && array_slice($db->updates[0][1], 0, 3) === array('completed', 'approved', 'completed'), 'HRMS ERP bridge completes the existing request');
dependencyCheck($erp->markRejected(0, 'offline-key', 'Offline rejection')
    && array_slice($db->updates[1][1], 0, 3) === array('cancelled', 'rejected', 'cancelled')
    && in_array('Offline rejection', $db->updates[1][1], true), 'HRMS ERP bridge rejects by existing idempotency key');
dependencyCheck(!$erp->markCompleted(999) && !$erp->markRejected() && count($db->updates) === 2, 'Unknown ERP request is not created or updated');

$banned = array('AttendanceDevice_Database', 'App\\Services\\Common\\RichTextSanitizer', 'App\\Services\\ERP\\ErpUniversalRequestService');
foreach (array('app/Models/HRMS', 'app/Services/HRMS', 'app/Controllers/HRMS', 'API/V1/HRMS', 'app/Views/Hrms') as $directory) {
    $hits = array();
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') { continue; }
        $source = file_get_contents($file->getPathname());
        foreach ($banned as $needle) {
            if (strpos($source, $needle) !== false) { $hits[] = $file->getPathname(); }
        }
    }
    dependencyCheck(!$hits, $directory . ' has no retired dependency references');
}
$routes = file_get_contents($root . '/app/Config/HRMS_Routes.php');
dependencyCheck(strpos($routes, 'device-db-sync') !== false && strpos($routes, 'external-sync') !== false, 'Existing sync routes retained');
dependencyCheck(!$forbiddenLoads, 'No shared service or Config database class was loaded');
echo 'RESULT checks=' . $checks . ' failures=' . $failures . ' real_db_writes=0 network_requests=0' . PHP_EOL;
exit($failures ? 1 : 0);
