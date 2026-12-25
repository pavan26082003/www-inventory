<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use RuntimeException;

/**
 * HTTP client for HRMS -> external Attendance service.
 *
 * The external Attendance service owns hardware/device collection and exposes
 * raw punch events only. HRMS remains responsible for employee mapping, shifts,
 * late/early/OT calculations, daily attendance and payroll-facing summaries.
 *
 * Supports:
 * - Attendance Filter API: GET {base}?brand_id=&date=
 *   nested data.records[].employee + attendance[].events[], no pagination
 * - Other nested Attendance System providers may paginate if configured
 * - Legacy flat mock contract: GET {base}/api/v1/attendance/events
 *
 * PHP 7.4 compatible.
 */
class AttendanceApiClient
{
    private const DEFAULT_TIMEOUT = 15;
    private const DEFAULT_BATCH_SIZE = 500;

    /** @var string */
    private $baseUrl;

    /** @var bool */
    private $usingLocalDevFallback = false;

    /** @var string */
    private $resolvedSource = 'none';

    /** @var string */
    private $token;

    /** @var string */
    private $apiKey;

    /** @var int */
    private $timeout;

    /** @var int */
    private $batchSize;

    /** @var string legacy|filter */
    private $contract;

    public function __construct()
    {
        $resolved = AttendanceApiRuntime::resolveBaseUrl();
        $this->baseUrl = (string) ($resolved['base_url'] ?? '');
        $this->usingLocalDevFallback = !empty($resolved['using_local_dev_fallback']);
        $this->resolvedSource = (string) ($resolved['source'] ?? 'none');
        $this->contract = $this->resolveContract();

        if ($this->usingLocalDevFallback && function_exists('log_message')) {
            log_message(
                'info',
                'Attendance API using local development fallback URL '
                . AttendanceApiRuntime::LOCAL_DEV_MOCK_BASE_URL
                . ' runtime=' . json_encode(AttendanceApiRuntime::diagnostics())
            );
        }

        $this->token = AttendanceApiRuntime::serviceToken();
        $this->apiKey = AttendanceApiRuntime::resolveEnvString('ATTENDANCE_API_KEY', '');
        $this->timeout = $this->envInt('ATTENDANCE_API_TIMEOUT', self::DEFAULT_TIMEOUT, 1, 120);
        $this->batchSize = $this->envInt('ATTENDANCE_API_BATCH_SIZE', self::DEFAULT_BATCH_SIZE, 1, 5000);
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '';
    }

    public function isUsingLocalDevFallback(): bool
    {
        return $this->usingLocalDevFallback;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function getResolvedSource(): string
    {
        return $this->resolvedSource;
    }

    public function getContract(): string
    {
        return $this->contract;
    }

    public function getBatchSize(): int
    {
        return $this->batchSize;
    }

    /**
     * Fetch raw attendance events (flattened for HRMS ingestion).
     *
     * Supported filters:
     * - brand_id (required by the external contract)
     * - branch_id (optional)
     * - after_id (optional cursor — legacy contract)
     * - date (optional YYYY-MM-DD)
     * - from / to / from_date / to_date (optional range)
     * - factor_user_id / employee_id (optional)
     * - limit
     */
    public function getEvents(array $filters): array
    {
        $query = $this->buildQuery($filters);

        if ($this->contract === 'legacy') {
            $response = $this->request('GET', '/api/v1/attendance/events', null, $query);
            $body = $response['body'];
            $events = $this->extractLegacyEvents($body);
            $pagination = $this->extractPagination($body, $query);
        } else {
            // Nested filter API: the configured base URL IS the attendance resource.
            $response = $this->request('GET', '', null, $query);
            $body = $response['body'];
            // An HTTP 200 with missing data.records is NOT an empty attendance day.
            // Reject a broken contract so sync cannot report false success.
            if (!$this->responseShapeMatches($body)) {
                throw new RuntimeException('Attendance API response did not match the attendance contract (data.records is required).');
            }
            $events = $this->extractFilterApiEvents($body);
            $pagination = $this->extractPagination($body, $query);
            if (!array_key_exists('has_more', $pagination)) {
                if ($this->contract === 'filter') {
                    // The filter API returns the requested date in one body.
                    $pagination['has_more'] = false;
                } else {
                    $perPage = isset($query['per_page']) ? (int) $query['per_page'] : 0;
                    $pagination['has_more'] = $perPage > 0 && count($events) >= $perPage;
                    $pagination['pagination_inferred'] = true;
                }
            }
            if (!array_key_exists('limit', $pagination)) {
                $pagination['limit'] = isset($query['per_page']) ? (int) $query['per_page'] : $this->batchSize;
            }
        }

        return array(
            'success' => $response['success'],
            'http_status' => $response['http_status'],
            'events' => $events,
            'pagination' => $pagination,
            'message' => (string) ($body['message'] ?? ''),
            'body' => $body,
            'url' => $response['url'],
            'contract' => $this->contract,
        );
    }

    /**
     * Tell the external Attendance service what HRMS did with supplied events.
     * Soft-succeeds when the remote API does not implement acknowledgement.
     */
    public function acknowledgeEvents(array $events): array
    {
        if (empty($events)) {
            return array(
                'success' => true,
                'http_status' => 204,
                'message' => 'No attendance events required acknowledgement.',
                'body' => array(),
                'skipped' => true,
            );
        }

        if ($this->contract !== 'legacy') {
            return array(
                'success' => true,
                'http_status' => 204,
                'message' => 'Attendance filter API does not require acknowledgement; HRMS tracks import status locally.',
                'body' => array(),
                'skipped' => true,
            );
        }

        try {
        $response = $this->request(
            'POST',
            '/api/v1/attendance/events/acknowledge',
            array('events' => array_values($events)),
            array()
        );

        return array(
            'success' => $response['success'],
            'http_status' => $response['http_status'],
            'message' => (string) ($response['body']['message'] ?? ''),
            'body' => $response['body'],
            'url' => $response['url'],
                'skipped' => false,
            );
        } catch (RuntimeException $e) {
            // Do not fail local punch persistence because acknowledgement is unavailable.
            if (function_exists('log_message')) {
                log_message('warning', 'Attendance API acknowledgement skipped: ' . $e->getMessage());
            }

            return array(
                'success' => true,
                'http_status' => 0,
                'message' => 'Acknowledgement skipped: ' . $e->getMessage(),
                'body' => array(),
                'skipped' => true,
            );
        }
    }

    /**
     * @param array<string, mixed> $query
     */
    public function health(array $query = array()): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Attendance API base URL is not configured.');
        }

        if ($this->contract === 'legacy') {
            $response = $this->request('GET', '/api/v1/attendance/health', null, $query, true);
        } else {
            unset($query['page'], $query['per_page'], $query['limit'], $query['after_id']);
            $response = $this->request('GET', '', null, $query, true);
        }

        $status = (int) ($response['http_status'] ?? 0);
        $body = is_array($response['body']) ? $response['body'] : array();
        $validJson = $body !== array() || ($status >= 200 && $status < 300 && trim((string) ($response['raw'] ?? '')) === '');
        $classified = $this->classifyHealth($status, $body, $validJson);

        return array(
            'success' => $classified['success'],
            'http_status' => $status,
            'message' => $classified['message'],
            'data' => array(
                'configured' => true,
                'reachable' => $status > 0,
                'authenticated' => $classified['category'] === 'connected' || $classified['category'] === 'no_records',
                'response_valid' => $classified['category'] !== 'response_format_mismatch' && $validJson,
                'connection_state' => $classified['category'],
                'error_category' => in_array($classified['category'], array('connected', 'no_records'), true)
                    ? null
                    : $classified['category'],
                'contract' => $this->contract,
                'resolved_base_url' => $this->baseUrl,
                'resolved_source' => $this->resolvedSource,
                'using_local_dev_fallback' => $this->usingLocalDevFallback,
                'service_credential_present' => $this->token !== '' && strpos(strtolower($this->baseUrl), 'attendance-filter-api') === false,
                'authentication_mode' => strpos(strtolower($this->baseUrl), 'attendance-filter-api') !== false ? 'none' : ($this->token !== '' ? 'bearer' : ($this->apiKey !== '' ? 'api_key' : 'none')),
                'remote_message' => isset($body['message']) ? (string) $body['message'] : '',
            ),
            'url' => $response['url'],
        );
    }

    /**
     * @param array<string, mixed> $body
     * @return array{success:bool,category:string,message:string}
     */
    private function classifyHealth(int $status, array $body, bool $validJson): array
    {
        if ($status === 0) {
            return array(
                'success' => false,
                'category' => 'network_timeout',
                'message' => 'Attendance API did not respond.',
            );
        }
        if ($status === 401 || $status === 403) {
            $remoteMessage = strtolower(trim((string) ($body['message'] ?? '')));
            if ($status === 403 && strpos($remoteMessage, 'not authorized for the requested company') !== false) {
                return array(
                    'success' => false,
                    'category' => 'company_not_authorized',
                    'message' => 'Attendance API credential is not authorized for the requested company.',
                );
            }

            return array(
                'success' => false,
                'category' => 'authentication_rejected',
                'message' => 'Attendance API rejected the service credential.',
            );
        }
        if ($status === 404) {
            return array(
                'success' => false,
                'category' => 'wrong_endpoint',
                'message' => 'Attendance API endpoint was not found.',
            );
        }
        if ($status === 405) {
            return array(
                'success' => false,
                'category' => 'method_not_allowed',
                'message' => 'Attendance API accepts GET only.',
            );
        }
        if ($status === 400) {
            return array(
                'success' => false,
                'category' => 'invalid_parameters',
                'message' => trim((string) ($body['message'] ?? '')) !== ''
                    ? (string) $body['message']
                    : 'Attendance API rejected the request parameters.',
            );
        }
        if ($status >= 500) {
            return array(
                'success' => false,
                'category' => 'server_error',
                'message' => 'Attendance API returned a server error.',
            );
        }
        if (!$validJson) {
            return array(
                'success' => false,
                'category' => 'response_format_mismatch',
                'message' => 'Attendance API response was not valid JSON.',
            );
        }

        $bodySuccess = !array_key_exists('success', $body) || !empty($body['success']);
        $shapeOk = $this->responseShapeMatches($body);
        if ($status >= 200 && $status < 300 && $bodySuccess && !$shapeOk) {
            return array(
                'success' => false,
                'category' => 'response_format_mismatch',
                'message' => 'Attendance API response did not match the attendance contract.',
            );
        }
        if ($status >= 200 && $status < 300 && $bodySuccess) {
            $records = isset($body['data']['records']) && is_array($body['data']['records'])
                ? $body['data']['records']
                : array();
            $total = isset($body['pagination']['total']) ? (int) $body['pagination']['total'] : count($records);
            if ($total === 0 && $records === array()) {
                return array(
                    'success' => true,
                    'category' => 'no_records',
                    'message' => 'Attendance API is connected. No records were returned for the probe.',
                );
            }

            return array(
                'success' => true,
                'category' => 'connected',
                'message' => $this->contract === 'filter'
                    ? 'Attendance Filter API is connected.'
                    : 'Attendance API is connected and authenticated.',
            );
        }

        return array(
            'success' => false,
            'category' => 'request_rejected',
            'message' => trim((string) ($body['message'] ?? '')) !== ''
                ? (string) $body['message']
                : 'Attendance API rejected the health probe.',
        );
    }

    /**
     * @param array<string, mixed> $body
     */
    private function responseShapeMatches(array $body): bool
    {
        if ($this->contract === 'legacy') {
            return true;
        }
        if (!isset($body['data']) || !is_array($body['data'])) {
            return false;
        }

        return array_key_exists('records', $body['data']) && is_array($body['data']['records']);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function buildQuery(array $filters): array
    {
        $query = array();

        $brandId = $filters['brand_id'] ?? null;
        if ($brandId !== null && $brandId !== '' && $brandId !== 0 && $brandId !== '0') {
            $query['brand_id'] = $brandId;
        }

        $passthrough = array('branch_id');
        if ($this->contract === 'legacy') {
            $passthrough[] = 'after_id';
        }
        foreach ($passthrough as $key) {
            if (!array_key_exists($key, $filters)) {
                continue;
            }
            $value = $filters[$key];
            if ($value === null || $value === '' || $value === 0 || $value === '0') {
                continue;
            }
            $query[$key] = $value;
        }

        // The Filter API employee_id belongs to the external attendance DB.
        // factor_user_id belongs to E-Factor HRMS and must never be aliased.
        if ($this->contract === 'legacy') {
            $employeeId = $filters['factor_user_id'] ?? ($filters['employee_id'] ?? null);
            if ($employeeId !== null && $employeeId !== '' && $employeeId !== 0 && $employeeId !== '0') {
                $query['factor_user_id'] = $employeeId;
            }
        } else {
            if (!empty($filters['factor_user_id'])) {
                throw new RuntimeException('HRMS factor_user_id cannot be used as an external Attendance API employee_id. Resolve identity first.');
            }
            $employeeId = $filters['employee_id'] ?? null;
            if ($employeeId !== null && $employeeId !== '' && $employeeId !== 0 && $employeeId !== '0') {
                $query['employee_id'] = $employeeId;
            }
        }

        $date = isset($filters['date']) ? trim((string) $filters['date']) : '';
        $from = isset($filters['from_date'])
            ? trim((string) $filters['from_date'])
            : (isset($filters['from']) ? trim((string) $filters['from']) : '');
        $to = isset($filters['to_date'])
            ? trim((string) $filters['to_date'])
            : (isset($filters['to']) ? trim((string) $filters['to']) : '');

        if ($date !== '' && ($from !== '' || $to !== '')) {
            throw new RuntimeException('Use date or a date range, not both.');
        }

        if ($date !== '') {
            $query['date'] = $date;
        } else {
            if ($from !== '') {
                $query[$this->contract === 'legacy' ? 'from' : 'from_date'] = $from;
            }
            if ($to !== '') {
                $query[$this->contract === 'legacy' ? 'to' : 'to_date'] = $to;
            }
        }

        $limit = isset($filters['limit']) ? (int) $filters['limit'] : $this->batchSize;
        if ($limit <= 0) {
            $limit = $this->batchSize;
        }
        $limit = min($limit, 5000);

        if ($this->contract === 'legacy' || $this->contract === 'filter') {
            if ($this->contract === 'legacy') {
                $query['limit'] = $limit;
            }
        } else {
            $page = isset($filters['page']) ? (int) $filters['page'] : 1;
            $perPage = isset($filters['per_page']) ? (int) $filters['per_page'] : $limit;
            if ($page < 1) {
                $page = 1;
            }
            if ($perPage < 1) {
                $perPage = 100;
            }
            $query['page'] = $page;
            $query['per_page'] = min(200, $perPage);
        }

        foreach (array('event_type', 'event_status', 'verification_method', 'employee_code', 'device_uid') as $optional) {
            if (!array_key_exists($optional, $filters)) {
                continue;
            }
            $value = trim((string) $filters[$optional]);
            if ($value !== '') {
                $query[$optional] = $value;
            }
        }

        return $query;
    }

    /**
     * @param array<string, mixed> $body
     * @return array<int, array<string, mixed>>
     */
    private function extractLegacyEvents(array $body): array
    {
        $events = array();
        $data = isset($body['data']) ? $body['data'] : array();

        if (is_array($data)) {
            if (isset($data['events']) && is_array($data['events'])) {
                $events = $data['events'];
            } elseif (isset($data['records']) && is_array($data['records'])) {
                return $this->flattenAttendanceRecords($data['records']);
            } elseif ($this->isListArray($data)) {
                $events = $data;
            }
        }

        if (empty($events) && isset($body['events']) && is_array($body['events'])) {
            $events = $body['events'];
        }

        return is_array($events) ? $events : array();
    }

    /**
     * @param array<string, mixed> $body
     * @return array<int, array<string, mixed>>
     */
    private function extractFilterApiEvents(array $body): array
    {
        $data = isset($body['data']) && is_array($body['data']) ? $body['data'] : array();

        if (isset($data['records']) && is_array($data['records'])) {
            return $this->flattenAttendanceRecords($data['records']);
        }

        // Tolerate accidental flat payloads from alternate deployments.
        return $this->extractLegacyEvents($body);
    }

    /**
     * Flatten nested employee → attendance[date] → events into punch rows.
     *
     * API employee.id is the attendance-system user id (identity_source may be
     * attendance_system). HRMS must map via verified linkage — never assume it
     * equals hrms_users.factor_user_id without proof.
     *
     * @param array<int, mixed> $records
     * @return array<int, array<string, mixed>>
     */
    private function flattenAttendanceRecords(array $records): array
    {
        $events = array();

        foreach ($records as $record) {
            if (!is_array($record)) {
                continue;
            }

            $employee = isset($record['employee']) && is_array($record['employee'])
                ? $record['employee']
                : array();

            $apiEmployeeId = (int) ($employee['id'] ?? ($employee['employee_id'] ?? 0));
            $employeeCode = isset($employee['employee_code']) ? (string) $employee['employee_code'] : '';
            $employeeEmail = '';
            if (!empty($employee['email'])) {
                $employeeEmail = (string) $employee['email'];
            } elseif (!empty($employee['work_email'])) {
                $employeeEmail = (string) $employee['work_email'];
            }
            $employeeName = '';
            if (isset($employee['name']) && (string) $employee['name'] !== '') {
                $employeeName = (string) $employee['name'];
            } elseif (isset($employee['display_name'])) {
                $employeeName = (string) $employee['display_name'];
            }
            $identitySource = isset($employee['identity_source']) ? (string) $employee['identity_source'] : '';

            $attendanceDays = isset($record['attendance']) && is_array($record['attendance'])
                ? $record['attendance']
                : array();

            foreach ($attendanceDays as $day) {
                if (!is_array($day)) {
                    continue;
                }

                $eventDate = isset($day['date']) ? (string) $day['date'] : '';
                $dayEvents = isset($day['events']) && is_array($day['events']) ? $day['events'] : array();

                foreach ($dayEvents as $event) {
                    if (!is_array($event)) {
                        continue;
                    }

                    $flat = $event;
                    // Preserve API attendance-user id separately from HRMS factor_user_id.
                    if ($apiEmployeeId > 0) {
                        $flat['api_employee_id'] = $apiEmployeeId;
                        $flat['attendance_employee_id'] = $apiEmployeeId;
                        // Legacy field still populated for older normalizers; mapping
                        // layer decides whether it is safe to treat as factor_user_id.
                        $flat['factor_user_id'] = $apiEmployeeId;
                    }

                    if (!isset($flat['factor_brand_id']) && isset($flat['brand_id'])) {
                        $flat['factor_brand_id'] = $flat['brand_id'];
                    }
                    if (!isset($flat['factor_branch_id']) && isset($flat['branch_id'])) {
                        $flat['factor_branch_id'] = $flat['branch_id'];
                    }

                    if ($eventDate !== '' && empty($flat['event_date'])) {
                        $flat['event_date'] = $eventDate;
                    }

                    if ($employeeCode !== '' && empty($flat['employee_code']) && empty($flat['employee_code_snapshot'])) {
                        $flat['employee_code'] = $employeeCode;
                    }
                    if ($employeeEmail !== '' && empty($flat['employee_email'])) {
                        $flat['employee_email'] = $employeeEmail;
                    }
                    if ($employeeName !== '' && empty($flat['employee_name']) && empty($flat['employee_name_snapshot'])) {
                        $flat['employee_name'] = $employeeName;
                    }
            if ($identitySource === '') {
                $identitySource = 'attendance_system';
            }
            if (empty($flat['identity_source'])) {
                $flat['identity_source'] = $identitySource;
            }

                    $eventId = (int) ($flat['id'] ?? ($flat['event_id'] ?? 0));
                    $eventUid = trim((string) ($flat['source_event_uid'] ?? ($flat['event_uid'] ?? '')));
                    if ($eventUid === '' && $eventId > 0) {
                        $eventUid = 'attendance_api:' . $eventId;
                    } elseif ($eventUid === '') {
                        // Deterministic fingerprint from stable response fields only.
                        $fingerprintParts = array(
                            (string) $apiEmployeeId,
                            (string) ($flat['event_at'] ?? ''),
                            (string) ($flat['event_type'] ?? ''),
                            (string) ($flat['device_uid'] ?? ''),
                            (string) ($flat['device_user_code'] ?? ''),
                        );
                        $eventUid = 'attendance_api_fp:' . substr(sha1(implode('|', $fingerprintParts)), 0, 24);
                        // Synthetic numeric id for normalizer compatibility (stable hash → positive int).
                        if ($eventId <= 0) {
                            $eventId = (int) sprintf('%u', crc32($eventUid));
                            if ($eventId <= 0) {
                                $eventId = 1;
                            }
                            $flat['id'] = $eventId;
                            $flat['event_id'] = $eventId;
                        }
                    }
                    if ($eventUid !== '') {
                        $flat['source_event_uid'] = $eventUid;
                        $flat['event_uid'] = $eventUid;
                    }
                    if ($eventId > 0) {
                        $flat['id'] = $eventId;
                        $flat['event_id'] = $eventId;
                    }

                    if (trim((string) ($flat['device_uid'] ?? '')) === '') {
                        $flat['device_uid'] = 'unknown';
                    }

                    $events[] = $flat;
                }
            }
        }

        return $events;
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    private function extractPagination(array $body, array $query): array
    {
        $pagination = isset($body['pagination']) && is_array($body['pagination'])
            ? $body['pagination']
            : array();

        if (!array_key_exists('next_cursor', $pagination) && isset($body['next_cursor'])) {
            $pagination['next_cursor'] = $body['next_cursor'];
        }
        if (!array_key_exists('has_more', $pagination) && isset($body['has_more'])) {
            $pagination['has_more'] = (bool) $body['has_more'];
        }
        if (isset($body['pagination']) && is_array($body['pagination'])) {
            if (isset($body['pagination']['page'])) {
                $pagination['page'] = (int) $body['pagination']['page'];
            }
            if (isset($body['pagination']['per_page'])) {
                $pagination['per_page'] = (int) $body['pagination']['per_page'];
            }
            if (isset($body['pagination']['total'])) {
                $pagination['total'] = (int) $body['pagination']['total'];
            }
            if (isset($body['pagination']['total_pages'])) {
                $pagination['total_pages'] = (int) $body['pagination']['total_pages'];
            }
            if (array_key_exists('has_more', $body['pagination'])) {
                $pagination['has_more'] = (bool) $body['pagination']['has_more'];
            }
        }
        if (!array_key_exists('limit', $pagination)) {
            $pagination['limit'] = isset($query['limit']) ? $query['limit'] : $this->batchSize;
        }

        return $pagination;
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, mixed> $query
     * @return array{success:bool,http_status:int,body:array,raw:string,url:string}
     */
    private function request(string $method, string $path, ?array $body, array $query, bool $allowHttpError = false): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException(
                'Attendance API base URL is not configured. The Attendance System endpoint '
                . AttendanceApiRuntime::DEFAULT_BASE_PATH . ' is used on the same host.'
            );
        }

        $url = rtrim($this->baseUrl, '/');
        $path = trim($path);
        if ($path !== '' && $path !== '/') {
            $url .= '/' . ltrim($path, '/');
        }

        if (!empty($query)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }

        $headers = array(
            'Accept: application/json',
            'Content-Type: application/json',
            'X-HRMS-Client: eFactor-HRMS',
        );

        $filterApi = strpos(strtolower($this->baseUrl), 'attendance-filter-api') !== false;
        if ($this->token !== '' && !$filterApi) {
            $headers[] = 'Authorization: Bearer ' . $this->token;
            $headers[] = 'X-HRMS-Attendance-Token: ' . $this->token;
        }
        if ($this->apiKey !== '') {
            $headers[] = 'X-API-Key: ' . $this->apiKey;
        }

        $context = array(
            'http' => array(
                'method' => strtoupper($method),
                'header' => implode("\r\n", $headers) . "\r\n",
                'timeout' => $this->timeout,
                'ignore_errors' => true,
            ),
        );

        if (strtoupper($method) !== 'GET' && $body !== null) {
            $encoded = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($encoded === false) {
                throw new RuntimeException('Unable to encode Attendance API request body.');
            }
            $context['http']['content'] = $encoded;
        }

        // Hard guard: never call the compatibility /demo endpoint from HRMS.
        if (stripos($url, '/attendance/demo') !== false || preg_match('#/attendance/demo(\\?|$)#i', $url)) {
            throw new RuntimeException('HRMS must not call the Attendance API /demo endpoint.');
        }

        $raw = false;
        $httpStatus = 0;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            $curlHeaders = $headers;
            $opts = array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_HTTPHEADER => $curlHeaders,
                CURLOPT_CUSTOMREQUEST => strtoupper($method),
            );
            if (strtoupper($method) !== 'GET' && isset($context['http']['content'])) {
                $opts[CURLOPT_POSTFIELDS] = $context['http']['content'];
            }
            $caBundle = AttendanceApiRuntime::resolveEnvString('ATTENDANCE_API_CA_BUNDLE', '');
            $sslVerify = strtolower(AttendanceApiRuntime::resolveEnvString('ATTENDANCE_API_SSL_VERIFY', 'true'));
            if ($caBundle !== '' && is_file($caBundle)) {
                $opts[CURLOPT_CAINFO] = $caBundle;
                $opts[CURLOPT_SSL_VERIFYPEER] = true;
                $opts[CURLOPT_SSL_VERIFYHOST] = 2;
            } elseif (in_array($sslVerify, array('0', 'false', 'no', 'off'), true)) {
                $opts[CURLOPT_SSL_VERIFYPEER] = false;
                $opts[CURLOPT_SSL_VERIFYHOST] = 0;
            }
            curl_setopt_array($ch, $opts);
            $raw = curl_exec($ch);
            $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            $effectiveUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
            curl_close($ch);
            if ($raw === false && $httpStatus === 0) {
                throw new RuntimeException(
                    'Attendance API connection failed.' . ($curlErr !== '' ? ' ' . $curlErr : '')
                );
            }
            if ($raw === false) {
                $raw = '';
            }
        } else {
        $raw = @file_get_contents($url, false, stream_context_create($context));
        $httpStatus = $this->httpStatusFromHeaders(isset($http_response_header) ? $http_response_header : array());

        if ($raw === false && $httpStatus === 0) {
            $lastError = error_get_last();
            $detail = is_array($lastError) ? trim((string) ($lastError['message'] ?? '')) : '';
            throw new RuntimeException(
                    'Attendance API connection failed.' . ($detail !== '' ? ' ' . $detail : '')
            );
            }
        }

        if ($httpSuccess = ($httpStatus >= 200 && $httpStatus < 300)) {
            // keep
        }

        if ($httpSuccess && trim((string) $raw) === '') {
            $decoded = array();
        } else {
            $decoded = json_decode((string) $raw, true);
            if (!is_array($decoded)) {
                if ($allowHttpError) {
                    return array(
                        'success' => false,
                        'http_status' => $httpStatus,
                        'body' => array(),
                        'raw' => (string) $raw,
                        'url' => $url,
                    );
                }
                throw new RuntimeException(
                    'Attendance API returned invalid JSON (HTTP ' . $httpStatus . ').'
                );
            }
        }

        $bodySuccess = !array_key_exists('success', $decoded) || !empty($decoded['success']);
        $success = $httpSuccess && $bodySuccess;

        if (!$success && !$allowHttpError) {
            $message = trim((string) ($decoded['message'] ?? $decoded['error'] ?? ''));
            if ($message === '') {
                $message = 'Attendance API request failed with HTTP ' . $httpStatus . '.';
            }

            throw new RuntimeException($message);
        }

        return array(
            'success' => $success,
            'http_status' => $httpStatus,
            'body' => $decoded,
            'raw' => (string) $raw,
            'url' => $url,
        );
    }

    private function resolveContract(): string
    {
        $forced = strtolower(AttendanceApiRuntime::resolveEnvString('ATTENDANCE_API_CONTRACT', ''));
        if (in_array($forced, array('legacy', 'filter'), true)) {
            return $forced;
        }

        // Mock server and older demos use a host root without the filter path.
        if ($this->usingLocalDevFallback) {
            return 'legacy';
        }

        $base = strtolower($this->baseUrl);
        if ($base !== '' && strpos($base, '/attendance-filter-api/') === false
            && substr($base, -11) !== '/attendance'
            && strpos($base, '/api/v1/attendance') === false
        ) {
            return 'legacy';
        }

        return 'filter';
    }

    private function httpStatusFromHeaders(array $headers): int
    {
        $status = 0;
        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/i', (string) $header, $matches)) {
                // file_get_contents follows redirects; use the final status line.
                $status = (int) $matches[1];
            }
        }

        return $status;
    }

    private function isListArray(array $value): bool
    {
        if ($value === array()) {
            return true;
        }

        return array_keys($value) === range(0, count($value) - 1);
    }

    private function envInt(string $key, int $default, int $min, int $max): int
    {
        $value = AttendanceApiRuntime::resolveEnvString($key, '');
        if ($value === '') {
            return $default;
        }

        $validated = filter_var($value, FILTER_VALIDATE_INT);
        if ($validated === false) {
            return $default;
        }

        return max($min, min($max, (int) $validated));
    }
}
