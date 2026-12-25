<?php

namespace App\Models\HRMS;

use RuntimeException;
use Throwable;

/**
 * Work Hive integration: sync demo/real API, evaluate transitions, apply HR actions.
 * PHP 7.4 compatible.
 */
class HRMSWorkHiveModel extends HRMSBaseModel
{
    private array $tables = [
        'snapshots' => 'hrms_work_progress_snapshots',
        'queue' => 'hrms_work_transition_queue',
        'mappings' => 'hrms_external_employee_mappings',
        'sync_logs' => 'hrms_work_sync_logs',
        'users' => 'hrms_users',
        'lifecycle' => 'hrms_employee_lifecycle_events',
        'designations' => 'hrms_designations',
    ];

    private array $tableExistsCache = [];

    /** @var HRMSPerformanceRulesModel|null */
    private $rulesModel = null;

    /** @var array<int, array> */
    private $rulesCache = [];

    private function rulesModel(): HRMSPerformanceRulesModel
    {
        if ($this->rulesModel === null) {
            $this->rulesModel = new HRMSPerformanceRulesModel();
        }

        return $this->rulesModel;
    }

    private function getRules($brandId): array
    {
        if (!isset($this->rulesCache[$brandId])) {
            $this->rulesCache[$brandId] = $this->rulesModel()->getRulesForBrand($brandId);
        }

        return $this->rulesCache[$brandId];
    }

    public function getQueuePageData($brandId, array $filters = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $periodKey = $this->normalisePeriodKey($filters['period'] ?? date('Y-m'));
        $status = trim((string) ($filters['status'] ?? 'pending'));
        $transitionType = trim((string) ($filters['transition_type'] ?? ''));
        $sourceType = trim((string) ($filters['source_type'] ?? ''));
        $excludeSnapshots = !empty($filters['exclude_snapshots']);

        return [
            'period' => $periodKey,
            'summary' => $this->getQueueSummary($brandId),
            'rows' => $this->getQueueRows($brandId, $status, $transitionType, 200, $excludeSnapshots, $sourceType),
            'lookups' => $this->getLookups($brandId),
            'rules' => $this->getRules($brandId),
            'tables_ready' => $this->workHiveTablesReady(),
            'last_sync' => $this->getLastSync($brandId),
        ];
    }

    public function syncBrandProgress($brandId, string $periodKey, int $actorUserId = 0): array
    {
        if (!$this->workHiveTablesReady()) {
            throw new RuntimeException('Work Hive tables are missing. Run database/hrms_work_hive_schema.sql on hrms_db.');
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $periodKey = $this->normalisePeriodKey($periodKey);
        $apiResult = $this->callWorkHiveApi('brand-progress', [
            'brand_id' => $brandId,
            'period' => $periodKey,
            'limit' => 300,
        ]);

        if (empty($apiResult['success'])) {
            throw new RuntimeException((string) ($apiResult['message'] ?? 'Work Hive API sync failed.'));
        }

        $employees = $apiResult['data']['employees'] ?? [];
        if (!is_array($employees)) {
            $employees = [];
        }

        $appraisalsModel = new HRMSAppraisalsModel();
        $attendanceScores = $this->buildAttendanceScoreMap($appraisalsModel, $brandId, $periodKey);
        $rules = $this->getRules($brandId);

        $saved = 0;
        $snapshotIds = [];

        foreach ($employees as $item) {
            if (!is_array($item)) {
                continue;
            }

            $userId = (int) ($item['hrms_user_id'] ?? 0);
            if ($userId <= 0) {
                continue;
            }

            $workScore = (float) ($item['work_score'] ?? 0);
            $attendanceScore = (float) ($attendanceScores[$userId] ?? 0);
            $combinedScore = $this->combinedScore($workScore, $attendanceScore, $rules);

            $snapshotId = $this->saveProgressSnapshot($brandId, $userId, $periodKey, $item, $workScore, $attendanceScore, $combinedScore);
            if ($snapshotId > 0) {
                $saved++;
                $snapshotIds[$userId] = $snapshotId;
            }

            $this->ensureEmployeeMapping($brandId, $userId, (string) ($item['employee_code'] ?? ''));
        }

        $queueStats = $this->rebuildTransitionQueue($brandId, $periodKey, $snapshotIds, $attendanceScores);

        $this->logSync($brandId, $periodKey, 'brand-progress', count($employees), $saved, $queueStats['created'], 'success', 'Sync completed.', $actorUserId);

        return [
            'brand_id' => $brandId,
            'period' => $periodKey,
            'employees_fetched' => count($employees),
            'snapshots_saved' => $saved,
            'queue_created' => $queueStats['created'],
            'queue_updated' => $queueStats['updated'],
        ];
    }

    public function createManualTransition($brandId, array $input, int $actorUserId): array
    {
        if (!$this->workHiveTablesReady()) {
            throw new RuntimeException('Work Hive tables are missing. Run database/hrms_work_hive_schema.sql on hrms_db.');
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId = (int) ($input['user_id'] ?? 0);
        $transitionType = trim((string) ($input['transition_type'] ?? ''));
        $reason = trim((string) ($input['reason'] ?? ''));
        $notes = trim((string) ($input['notes'] ?? ''));
        $effectiveDate = $this->normaliseDate((string) ($input['effective_date'] ?? '')) ?: date('Y-m-d');

        $allowed = ['intern_to_fulltime', 'probation_confirm', 'probation_extend', 'promotion'];
        if ($userId <= 0) {
            throw new RuntimeException('Employee is required.');
        }
        if (!in_array($transitionType, $allowed, true)) {
            throw new RuntimeException('Select a valid manual transition type.');
        }
        if ($reason === '') {
            throw new RuntimeException('Reason is required for a manual transition.');
        }

        $employee = $this->getUserRow($brandId, $userId);
        if (empty($employee)) {
            throw new RuntimeException('Selected employee was not found.');
        }

        $duplicate = $this->fetchOne(
            "SELECT id FROM {$this->tables['queue']}
             WHERE brand_id = ? AND user_id = ? AND transition_type = ? AND status = 'pending'
               AND (rule_code = 'manual_hr_request' OR payload_json LIKE '%manual_hr%')
             ORDER BY id DESC LIMIT 1",
            [$brandId, $userId, $transitionType]
        );
        if (!empty($duplicate['id'])) {
            throw new RuntimeException('A pending manual request already exists for this employee and transition type.');
        }

        $action = [
            'source_type' => 'manual_hr',
            'effective_date' => $effectiveDate,
            'manual_reason' => $reason,
            'notes' => $notes,
        ];

        if ($transitionType === 'intern_to_fulltime') {
            $probationMonths = (int) ($input['probation_months'] ?? 6);
            $action['probation_months'] = max(1, min(24, $probationMonths));
        }

        if ($transitionType === 'probation_extend') {
            $extendedUntil = $this->normaliseDate((string) ($input['extended_until'] ?? ''));
            if ($extendedUntil === '') {
                throw new RuntimeException('Extended until date is required for probation extension.');
            }
            $action['extended_until'] = $extendedUntil;
        }

        if ($transitionType === 'promotion') {
            $designationId = (int) ($input['new_designation_id'] ?? 0);
            $monthlyGross = (float) ($input['new_monthly_gross'] ?? 0);
            if ($designationId <= 0 && $monthlyGross <= 0) {
                throw new RuntimeException('Select a new designation or enter a new monthly gross for promotion.');
            }
            if ($designationId > 0) {
                $action['new_designation_id'] = $designationId;
            }
            if ($monthlyGross > 0) {
                $action['new_monthly_gross'] = $monthlyGross;
            }
        }

        $priorityMap = [
            'intern_to_fulltime' => 90,
            'probation_confirm' => 88,
            'probation_extend' => 86,
            'promotion' => 82,
        ];

        $queuePayload = [
            'brand_id' => $brandId,
            'user_id' => $userId,
            'transition_type' => $transitionType,
            'status' => 'pending',
            'priority' => (int) ($priorityMap[$transitionType] ?? 80),
            'work_score' => 0,
            'attendance_score' => 0,
            'combined_score' => 0,
            'due_date' => $effectiveDate,
            'reason_text' => $reason,
            'rule_code' => 'manual_hr_request',
            'payload_json' => json_encode([
                'source_type' => 'manual_hr',
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'effective_date' => $effectiveDate,
                'manual_reason' => $reason,
                'notes' => $notes,
                'action' => $action,
                'rule_explanation' => [
                    $this->ruleItem('Manual HR request', 'created', 'HR/Admin review', 'manual', true),
                    $this->ruleItem('Effective date', $effectiveDate, 'valid date', 'manual', true),
                ],
            ]),
            'progress_snapshot_id' => null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ];

        $queueId = $this->insertRow($this->tables['queue'], $queuePayload);
        if ($queueId <= 0) {
            throw new RuntimeException('Unable to create manual transition request.');
        }

        return [
            'queue_id' => $queueId,
            'user_id' => $userId,
            'transition_type' => $transitionType,
            'source_type' => 'manual_hr',
            'status' => 'pending',
        ];
    }

    public function applyTransition($brandId, int $queueId, int $actorUserId, array $input = []): array
    {
        $row = $this->getQueueRow($brandId, $queueId);
        if (empty($row)) {
            throw new RuntimeException('Transition queue item not found.');
        }

        if ((string) ($row['status'] ?? '') !== 'pending') {
            throw new RuntimeException('Only pending transitions can be applied.');
        }

        $userId = (int) ($row['user_id'] ?? 0);
        $type = (string) ($row['transition_type'] ?? '');
        $payloadEnvelope = $this->decodeJson($row['payload_json'] ?? null);
        $payload = isset($payloadEnvelope['action']) && is_array($payloadEnvelope['action'])
            ? $payloadEnvelope['action']
            : $payloadEnvelope;
        if (!empty($input)) {
            $payload = array_merge($payload, $input);
        }

        $recruitmentModel = new HRMSRecruitmentModel();

        switch ($type) {
            case 'probation_confirm':
                $this->confirmProbation($brandId, $userId, $payload, $actorUserId, $recruitmentModel);
                break;

            case 'probation_extend':
                $this->extendProbation($brandId, $userId, $payload, $actorUserId, $recruitmentModel);
                break;

            case 'intern_to_fulltime':
                $this->applyInternConversion($brandId, $userId, $payload, $actorUserId);
                break;

            case 'promotion':
                $this->applyPromotion($brandId, $userId, $payload, $actorUserId);
                break;

            case 'appraisal_snapshot':
                $this->writeAppraisalSnapshot($brandId, $userId, $row);
                break;

            default:
                throw new RuntimeException('Unsupported transition type: ' . $type);
        }

        $lifecycleId = $this->getLatestLifecycleEventId($brandId, $userId);

        $this->updateRows($this->tables['queue'], [
            'status' => 'applied',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $this->now(),
            'applied_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'applied_at' => $this->now(),
            'lifecycle_event_id' => $lifecycleId > 0 ? $lifecycleId : null,
            'updated_at' => $this->now(),
        ], [
            'id' => $queueId,
            'brand_id' => $brandId,
        ]);

        return [
            'queue_id' => $queueId,
            'user_id' => $userId,
            'transition_type' => $type,
            'status' => 'applied',
        ];
    }

    public function getQueueItemDetail($brandId, int $queueId): array
    {
        $queue = $this->fetchOne(
            "SELECT q.*, u.display_name, u.employee_code, u.employment_stage, u.employment_type,
                    u.joining_date, u.probation_start_date, u.probation_end_date, u.designation_id,
                    u.department_id, u.branch_id, d.designation_name, dept.department_name, b.branch_name
             FROM {$this->tables['queue']} q
             INNER JOIN {$this->tables['users']} u ON u.id = q.user_id AND u.brand_id = q.brand_id
             LEFT JOIN {$this->tables['designations']} d ON d.id = u.designation_id AND d.brand_id = u.brand_id
             LEFT JOIN hrms_departments dept ON dept.id = u.department_id AND dept.brand_id = u.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = u.branch_id AND b.brand_id = u.brand_id
             WHERE q.brand_id = ? AND q.id = ?
             LIMIT 1",
            [$brandId, $queueId]
        );

        if (empty($queue)) {
            throw new RuntimeException('Queue item not found.');
        }

        $snapshot = [];
        $snapshotId = (int) ($queue['progress_snapshot_id'] ?? 0);
        if ($snapshotId > 0) {
            $snapshot = $this->fetchOne(
                "SELECT * FROM {$this->tables['snapshots']} WHERE brand_id = ? AND id = ? LIMIT 1",
                [$brandId, $snapshotId]
            );
        }

        if (empty($snapshot)) {
            $snapshot = $this->fetchOne(
                "SELECT * FROM {$this->tables['snapshots']}
                 WHERE brand_id = ? AND user_id = ?
                 ORDER BY synced_at DESC, id DESC LIMIT 1",
                [$brandId, (int) ($queue['user_id'] ?? 0)]
            );
        }

        $queue = $this->normalizeQueueRowForUi($queue);
        $payloadEnvelope = $this->decodeJson($queue['payload_json'] ?? null);
        $ruleExplanation = $payloadEnvelope['rule_explanation'] ?? [];
        if (empty($ruleExplanation)) {
            $ruleExplanation = $this->buildRuleExplanationForQueue($queue, $brandId);
        }

        $apiPayload = $this->decodeJson($snapshot['payload_json'] ?? null);
        $workMetrics = $this->normalizeWorkMetrics($snapshot, $apiPayload);

        return [
            'queue' => $queue,
            'employee' => [
                'user_id' => (int) ($queue['user_id'] ?? 0),
                'display_name' => (string) ($queue['display_name'] ?? ''),
                'employee_code' => (string) ($queue['employee_code'] ?? ''),
                'employment_stage' => (string) ($queue['employment_stage'] ?? ''),
                'employment_type' => (string) ($queue['employment_type'] ?? ''),
                'joining_date' => (string) ($queue['joining_date'] ?? ''),
                'probation_start_date' => (string) ($queue['probation_start_date'] ?? ''),
                'probation_end_date' => (string) ($queue['probation_end_date'] ?? ''),
                'designation_name' => (string) ($queue['designation_name'] ?? ''),
                'department_name' => (string) ($queue['department_name'] ?? ''),
                'branch_name' => (string) ($queue['branch_name'] ?? ''),
                'tenure_months' => $this->monthsBetween((string) ($queue['joining_date'] ?? ''), date('Y-m-d')),
            ],
            'scores' => [
                'work_score' => (float) ($queue['work_score'] ?? 0),
                'attendance_score' => (float) ($queue['attendance_score'] ?? 0),
                'combined_score' => (float) ($queue['combined_score'] ?? 0),
                'work_weight' => (float) ($this->getRules($brandId)['work_weight'] ?? 0.60),
                'attendance_weight' => (float) ($this->getRules($brandId)['attendance_weight'] ?? 0.40),
            ],
            'work_metrics' => $workMetrics,
            'rule_explanation' => $ruleExplanation,
            'apply_preview' => $this->buildApplyPreview($queue, $payloadEnvelope['action'] ?? $payloadEnvelope),
            'lookups' => $this->getLookups($brandId),
            'rules' => $this->getRules($brandId),
        ];
    }

    public function rejectTransition($brandId, int $queueId, int $actorUserId, string $notes = ''): bool
    {
        $row = $this->getQueueRow($brandId, $queueId);
        if (empty($row) || (string) ($row['status'] ?? '') !== 'pending') {
            throw new RuntimeException('Pending transition not found.');
        }

        return $this->updateRows($this->tables['queue'], [
            'status' => 'rejected',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $this->now(),
            'review_notes' => $notes !== '' ? $notes : null,
            'updated_at' => $this->now(),
        ], [
            'id' => $queueId,
            'brand_id' => $brandId,
        ]);
    }

    public function workHiveTablesReady(): bool
    {
        return $this->tableExists($this->tables['snapshots'])
            && $this->tableExists($this->tables['queue'])
            && $this->tableExists($this->tables['mappings']);
    }

    public function callWorkHiveApi(string $action, array $params = []): array
    {
        $baseUrl = trim((string) getenv('HRMS_WORK_HIVE_API_URL'));
        if ($baseUrl === '') {
            $baseUrl = 'http://127.0.0.1/API/WorkHive/api/work-progress.php';
        }

        $query = array_merge(['action' => $action], $params);
        $url = $baseUrl . (strpos($baseUrl, '?') === false ? '?' : '&') . http_build_query($query);

        $body = '';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            $body = (string) curl_exec($ch);
            curl_close($ch);
        } else {
            $body = (string) @file_get_contents($url);
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return [
                'success' => false,
                'message' => 'Invalid Work Hive API response.',
                'raw' => substr($body, 0, 500),
            ];
        }

        return $decoded;
    }

    private function rebuildTransitionQueue($brandId, string $periodKey, array $snapshotIds, array $attendanceScores): array
    {
        $created = 0;
        $updated = 0;
        $rules = $this->getRules($brandId);

        $employees = $this->fetchAll(
            "SELECT id, employee_code, display_name, employment_type, employment_stage,
                    joining_date, probation_end_date, designation_id
             FROM {$this->tables['users']}
             WHERE brand_id = ? AND status = 'active'
             ORDER BY id ASC",
            [$brandId]
        );

        foreach ($employees as $employee) {
            $userId = (int) ($employee['id'] ?? 0);
            if ($userId <= 0) {
                continue;
            }

            $snapshot = $this->fetchOne(
                "SELECT * FROM {$this->tables['snapshots']}
                 WHERE brand_id = ? AND user_id = ? AND period_key = ?
                 LIMIT 1",
                [$brandId, $userId, $periodKey]
            );

            $workScore = (float) ($snapshot['work_score'] ?? 0);
            $attendanceScore = (float) ($snapshot['attendance_score'] ?? ($attendanceScores[$userId] ?? 0));
            $combinedScore = (float) ($snapshot['combined_score'] ?? $this->combinedScore($workScore, $attendanceScore, $rules));

            $suggestions = $this->evaluateEmployee($employee, $workScore, $attendanceScore, $combinedScore, $rules);

            foreach ($suggestions as $suggestion) {
                $result = $this->upsertQueueItem(
                    $brandId,
                    $userId,
                    $suggestion,
                    $workScore,
                    $attendanceScore,
                    $combinedScore,
                    (int) ($snapshotIds[$userId] ?? ($snapshot['id'] ?? 0))
                );

                if ($result === 'created') {
                    $created++;
                } elseif ($result === 'updated') {
                    $updated++;
                }
            }
        }

        return ['created' => $created, 'updated' => $updated];
    }

    private function evaluateEmployee(array $employee, float $workScore, float $attendanceScore, float $combinedScore, array $rules): array
    {
        $stage = strtolower((string) ($employee['employment_stage'] ?? ''));
        $type = strtolower((string) ($employee['employment_type'] ?? ''));
        $probationEnd = trim((string) ($employee['probation_end_date'] ?? ''));
        $joiningDate = trim((string) ($employee['joining_date'] ?? ''));
        $suggestions = [];

        $probationDue = $probationEnd !== ''
            && strtotime($probationEnd) <= strtotime('+' . (int) $rules['probation_due_days'] . ' days');

        if ($stage === 'intern' || $type === 'intern') {
            $tenureMonths = $this->monthsBetween($joiningDate, date('Y-m-d'));
            $tenureMet = $tenureMonths >= (int) $rules['intern_min_months'];
            $scoreMet = $combinedScore >= (float) $rules['intern_conversion_min_combined'];
            if ($tenureMet && $scoreMet) {
                $suggestions[] = [
                    'transition_type' => 'intern_to_fulltime',
                    'priority' => 80,
                    'due_date' => date('Y-m-d'),
                    'reason_text' => 'Intern tenure and combined score meet conversion criteria.',
                    'rule_code' => 'intern_conversion',
                    'payload' => ['probation_months' => 6],
                    'rule_explanation' => [
                        $this->ruleItem('Intern tenure (months)', $tenureMonths, (int) $rules['intern_min_months'], '>='),
                        $this->ruleItem('Combined score', $combinedScore, (float) $rules['intern_conversion_min_combined'], '>='),
                    ],
                ];
            }
        }

        if ($stage === 'probation' && $probationDue) {
            if ($combinedScore >= (float) $rules['probation_confirm_min_combined']) {
                $suggestions[] = [
                    'transition_type' => 'probation_confirm',
                    'priority' => 90,
                    'due_date' => $probationEnd,
                    'reason_text' => 'Probation period ending and performance meets confirmation threshold.',
                    'rule_code' => 'probation_confirm',
                    'payload' => [],
                    'rule_explanation' => [
                        $this->ruleItem('Employment stage', $stage, 'probation', 'equals', true),
                        $this->ruleItem('Probation end date', $probationEnd, 'within ' . (int) $rules['probation_due_days'] . ' days', 'due', true),
                        $this->ruleItem('Combined score', $combinedScore, (float) $rules['probation_confirm_min_combined'], '>='),
                    ],
                ];
            } elseif ($combinedScore < (float) $rules['probation_extend_below']) {
                $extendedUntil = date('Y-m-d', strtotime(($probationEnd !== '' ? $probationEnd : date('Y-m-d')) . ' +3 months'));
                $suggestions[] = [
                    'transition_type' => 'probation_extend',
                    'priority' => 85,
                    'due_date' => $probationEnd !== '' ? $probationEnd : date('Y-m-d'),
                    'reason_text' => 'Probation ending but combined score is below extension threshold.',
                    'rule_code' => 'probation_extend',
                    'payload' => ['extended_until' => $extendedUntil],
                    'rule_explanation' => [
                        $this->ruleItem('Employment stage', $stage, 'probation', 'equals', true),
                        $this->ruleItem('Probation end date', $probationEnd, 'within ' . (int) $rules['probation_due_days'] . ' days', 'due', true),
                        $this->ruleItem('Combined score', $combinedScore, (float) $rules['probation_extend_below'], '<'),
                    ],
                ];
            }
        }

        if ($stage === 'confirmed' && $combinedScore >= (float) $rules['promotion_min_combined']) {
            $suggestions[] = [
                'transition_type' => 'promotion',
                'priority' => 70,
                'due_date' => null,
                'reason_text' => 'Strong combined performance score suggests promotion review.',
                'rule_code' => 'promotion_ready',
                'payload' => ['designation_id' => (int) ($employee['designation_id'] ?? 0)],
                'rule_explanation' => [
                    $this->ruleItem('Employment stage', $stage, 'confirmed', 'equals', true),
                    $this->ruleItem('Combined score', $combinedScore, (float) $rules['promotion_min_combined'], '>='),
                ],
            ];
        }

        if ($combinedScore > 0) {
            $suggestions[] = [
                'transition_type' => 'appraisal_snapshot',
                'priority' => 40,
                'due_date' => null,
                'reason_text' => 'Monthly combined performance snapshot.',
                'rule_code' => 'appraisal_snapshot',
                'payload' => [],
                'rule_explanation' => [
                    $this->ruleItem('Combined score recorded', $combinedScore, 0, '>'),
                ],
            ];
        }

        return $suggestions;
    }

    private function upsertQueueItem(
        $brandId,
        int $userId,
        array $suggestion,
        float $workScore,
        float $attendanceScore,
        float $combinedScore,
        int $snapshotId
    ): string {
        $type = (string) ($suggestion['transition_type'] ?? '');
        if ($type === '') {
            return 'skipped';
        }

        $existing = $this->fetchOne(
            "SELECT id FROM {$this->tables['queue']}
             WHERE brand_id = ? AND user_id = ? AND transition_type = ? AND status = 'pending'
             ORDER BY id DESC LIMIT 1",
            [$brandId, $userId, $type]
        );

        $payload = [
            'brand_id' => $brandId,
            'user_id' => $userId,
            'transition_type' => $type,
            'status' => 'pending',
            'priority' => (int) ($suggestion['priority'] ?? 50),
            'work_score' => $workScore,
            'attendance_score' => $attendanceScore,
            'combined_score' => $combinedScore,
            'due_date' => $suggestion['due_date'] ?? null,
            'reason_text' => (string) ($suggestion['reason_text'] ?? ''),
            'rule_code' => (string) ($suggestion['rule_code'] ?? ''),
            'payload_json' => json_encode([
                'action' => $suggestion['payload'] ?? [],
                'rule_explanation' => $suggestion['rule_explanation'] ?? [],
            ]),
            'progress_snapshot_id' => $snapshotId > 0 ? $snapshotId : null,
            'updated_at' => $this->now(),
        ];

        if (!empty($existing['id'])) {
            $this->updateRows($this->tables['queue'], $payload, [
                'id' => (int) $existing['id'],
                'brand_id' => $brandId,
            ]);
            return 'updated';
        }

        $payload['created_at'] = $this->now();
        $this->insertRow($this->tables['queue'], $payload);
        return 'created';
    }

    private function confirmProbation($brandId, int $userId, array $payload, int $actorUserId, HRMSRecruitmentModel $recruitmentModel): void
    {
        $employee = $this->getUserRow($brandId, $userId);
        if (empty($employee)) {
            throw new RuntimeException('Employee not found.');
        }

        $effectiveDate = $this->normaliseDate((string) ($payload['effective_date'] ?? '')) ?: date('Y-m-d');
        $notes = trim((string) ($payload['manual_reason'] ?? $payload['notes'] ?? 'Confirmed via Work Hive transition.'));
        if ($notes === '') {
            $notes = 'Confirmed via Work Hive transition.';
        }

        $this->updateRows($this->tables['users'], [
            'employment_stage' => 'confirmed',
            'confirmation_date' => $effectiveDate,
            'updated_at' => $this->now(),
        ], ['id' => $userId, 'brand_id' => $brandId]);

        $recruitmentModel->saveProbationReview($brandId, [
            'user_id' => $userId,
            'review_type' => 'confirmation',
            'review_date' => $effectiveDate,
            'review_due_date' => $effectiveDate,
            'decision' => 'confirm_permanent',
            'status' => 'completed',
            'manager_feedback' => $notes,
            'hr_notes' => $notes,
        ], $actorUserId);

        $this->addLifecycleEvent(
            $brandId,
            $userId,
            (string) ($employee['employment_type'] ?? ''),
            (string) ($employee['employment_type'] ?? ''),
            (string) ($employee['employment_stage'] ?? ''),
            'confirmed',
            'confirmed_permanent',
            $effectiveDate,
            $notes,
            $actorUserId
        );
    }

    private function applyInternConversion($brandId, int $userId, array $payload, int $actorUserId): void
    {
        $employee = $this->getUserRow($brandId, $userId);
        if (empty($employee)) {
            throw new RuntimeException('Employee not found.');
        }

        $probationMonths = max(1, (int) ($payload['probation_months'] ?? 6));
        $startDate = $this->normaliseDate((string) ($payload['effective_date'] ?? '')) ?: date('Y-m-d');
        $endDate = date('Y-m-d', strtotime($startDate . ' +' . $probationMonths . ' months -1 day'));
        $notes = trim((string) ($payload['manual_reason'] ?? $payload['notes'] ?? 'Converted intern to full-time with probation.'));
        if ($notes === '') {
            $notes = 'Converted intern to full-time with probation.';
        }

        $this->updateRows($this->tables['users'], [
            'employment_type' => 'full_time',
            'employment_stage' => 'probation',
            'probation_start_date' => $startDate,
            'probation_end_date' => $endDate,
            'updated_at' => $this->now(),
        ], ['id' => $userId, 'brand_id' => $brandId]);

        $this->addLifecycleEvent(
            $brandId,
            $userId,
            (string) ($employee['employment_type'] ?? ''),
            'full_time',
            (string) ($employee['employment_stage'] ?? ''),
            'probation',
            'intern_to_fulltime',
            $startDate,
            $notes,
            $actorUserId
        );
    }

    private function extendProbation($brandId, int $userId, array $payload, int $actorUserId, HRMSRecruitmentModel $recruitmentModel): void
    {
        $extendedUntil = $this->normaliseDate((string) ($payload['extended_until'] ?? ''));
        if ($extendedUntil === '') {
            $extendedUntil = date('Y-m-d', strtotime('+3 months'));
        }
        $effectiveDate = $this->normaliseDate((string) ($payload['effective_date'] ?? '')) ?: date('Y-m-d');
        $notes = trim((string) ($payload['manual_reason'] ?? $payload['notes'] ?? 'Probation extended via Work Hive transition.'));
        if ($notes === '') {
            $notes = 'Probation extended via Work Hive transition.';
        }

        $employee = $this->getUserRow($brandId, $userId);

        $this->updateRows($this->tables['users'], [
            'probation_end_date' => $extendedUntil,
            'updated_at' => $this->now(),
        ], ['id' => $userId, 'brand_id' => $brandId]);

        $recruitmentModel->saveProbationReview($brandId, [
            'user_id' => $userId,
            'review_type' => 'probation',
            'decision' => 'extend_probation',
            'review_date' => $effectiveDate,
            'extended_until' => $extendedUntil,
            'status' => 'completed',
            'manager_feedback' => $notes,
            'hr_notes' => $notes,
        ], $actorUserId);

        $this->addLifecycleEvent(
            $brandId,
            $userId,
            (string) ($employee['employment_type'] ?? ''),
            (string) ($employee['employment_type'] ?? ''),
            'probation',
            'probation',
            'probation_extended',
            $effectiveDate,
            $notes . ' Extended until ' . $extendedUntil,
            $actorUserId
        );
    }

    private function applyPromotion($brandId, int $userId, array $payload, int $actorUserId): void
    {
        $employee = $this->getUserRow($brandId, $userId);
        if (empty($employee)) {
            throw new RuntimeException('Employee not found.');
        }

        $newDesignationId = (int) ($payload['new_designation_id'] ?? ($payload['designation_id'] ?? 0));
        $effectiveDate = $this->normaliseDate((string) ($payload['effective_date'] ?? '')) ?: date('Y-m-d');
        $notes = trim((string) ($payload['manual_reason'] ?? $payload['notes'] ?? 'Promotion applied via Work Hive.'));
        if ($notes === '') {
            $notes = 'Promotion applied via Work Hive.';
        }
        $update = ['updated_at' => $this->now()];

        if ($newDesignationId > 0) {
            $update['designation_id'] = $newDesignationId;
        }

        $this->updateRows($this->tables['users'], $update, ['id' => $userId, 'brand_id' => $brandId]);

        $monthlyGross = (float) ($payload['new_monthly_gross'] ?? 0);
        if ($monthlyGross > 0) {
            $payrollModel = new HRMSPayrollModel();
            $payrollModel->saveEmployeeSalaryStructure($brandId, [
                'user_id' => $userId,
                'monthly_gross' => $monthlyGross,
                'monthly_ctc' => $monthlyGross * 12,
                'structure_name' => trim((string) ($employee['display_name'] ?? 'Employee')) . ' Promotion Salary',
                'salary_revision_reason' => $notes,
                'effective_from' => $effectiveDate,
            ], $actorUserId);
        }

        $this->addLifecycleEvent(
            $brandId,
            $userId,
            (string) ($employee['employment_type'] ?? ''),
            (string) ($employee['employment_type'] ?? ''),
            (string) ($employee['employment_stage'] ?? ''),
            (string) ($employee['employment_stage'] ?? ''),
            'promoted',
            $effectiveDate,
            $notes,
            $actorUserId
        );
    }

    private function writeAppraisalSnapshot($brandId, int $userId, array $queueRow): void
    {
        if (!$this->tableExists('hrms_appraisal_leaderboard_snapshots')) {
            return;
        }

        $this->insertRow('hrms_appraisal_leaderboard_snapshots', [
            'brand_id' => $brandId,
            'user_id' => $userId,
            'period_type' => 'monthly',
            'period_start' => date('Y-m-01'),
            'period_end' => date('Y-m-t'),
            'performance_score' => (float) ($queueRow['combined_score'] ?? 0),
            'rank_no' => 0,
            'badge_label' => ((float) ($queueRow['combined_score'] ?? 0)) >= 80 ? 'Top Performer' : 'Solid',
            'status' => 'published',
            'is_current' => 1,
            'generated_at' => $this->now(),
            'generated_on' => date('Y-m-d'),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ]);
    }

    private function saveProgressSnapshot(
        $brandId,
        int $userId,
        string $periodKey,
        array $item,
        float $workScore,
        float $attendanceScore,
        float $combinedScore
    ): int {
        $periodStart = $periodKey . '-01';
        $periodEnd = date('Y-m-t', strtotime($periodStart));
        $now = $this->now();

        $existing = $this->fetchOne(
            "SELECT id FROM {$this->tables['snapshots']} WHERE brand_id = ? AND user_id = ? AND period_key = ? LIMIT 1",
            [$brandId, $userId, $periodKey]
        );

        $tasks = is_array($item['tasks'] ?? null) ? $item['tasks'] : [];
        $tickets = is_array($item['tickets'] ?? null) ? $item['tickets'] : [];

        $payload = [
            'brand_id' => $brandId,
            'user_id' => $userId,
            'employee_code' => (string) ($item['employee_code'] ?? ''),
            'period_key' => $periodKey,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'work_score' => $workScore,
            'attendance_score' => $attendanceScore,
            'combined_score' => $combinedScore,
            'tasks_assigned' => (int) ($tasks['assigned'] ?? 0),
            'tasks_completed' => (int) ($tasks['completed'] ?? 0),
            'tasks_overdue' => (int) ($tasks['overdue'] ?? 0),
            'tickets_assigned' => (int) ($tickets['assigned'] ?? 0),
            'tickets_closed' => (int) ($tickets['closed'] ?? 0),
            'tickets_sla_breaches' => (int) ($tickets['sla_breaches'] ?? 0),
            'manager_rating' => isset($item['manager_rating']) ? (float) $item['manager_rating'] : null,
            'quality_score' => isset($item['quality_score']) ? (float) $item['quality_score'] : null,
            'source_code' => 'work_hive_api',
            'external_employee_id' => (string) ($item['employee_code'] ?? ''),
            'payload_json' => json_encode($item),
            'synced_at' => $now,
            'updated_at' => $now,
        ];

        if (!empty($existing['id'])) {
            $this->updateRows($this->tables['snapshots'], $payload, ['id' => (int) $existing['id'], 'brand_id' => $brandId]);
            return (int) $existing['id'];
        }

        $payload['created_at'] = $now;
        return $this->insertRow($this->tables['snapshots'], $payload);
    }

    private function buildAttendanceScoreMap(HRMSAppraisalsModel $model, $brandId, string $periodKey): array
    {
        try {
            $data = $model->getLeaderboardPageData($brandId, [
                'period_type' => 'monthly',
                'period_month' => $periodKey,
                'top_count' => 500,
            ]);
        } catch (Throwable $e) {
            return [];
        }

        $map = [];
        foreach (($data['leaderboardRows'] ?? []) as $row) {
            $uid = (int) ($row['user_id'] ?? 0);
            if ($uid > 0) {
                $map[$uid] = (float) ($row['performance_score'] ?? 0);
            }
        }

        return $map;
    }

    private function getQueueRows($brandId, string $status, string $transitionType, int $limit, bool $excludeSnapshots = false, string $sourceType = ''): array
    {
        if (!$this->tableExists($this->tables['queue'])) {
            return [];
        }

        $where = ['q.brand_id = ?'];
        $params = [$brandId];

        if ($status !== '' && $status !== 'all') {
            $where[] = 'q.status = ?';
            $params[] = $status;
        }

        if ($transitionType !== '') {
            $where[] = 'q.transition_type = ?';
            $params[] = $transitionType;
        } elseif ($excludeSnapshots) {
            $where[] = "q.transition_type != 'appraisal_snapshot'";
        }

        $sourceType = trim((string) $sourceType);
        if ($sourceType === 'manual_hr') {
            $where[] = "(q.rule_code = 'manual_hr_request' OR q.payload_json LIKE '%manual_hr%')";
        } elseif ($sourceType === 'manager_request') {
            $where[] = "(q.rule_code = 'manager_transition_request' OR q.payload_json LIKE '%manager_request%')";
        } elseif ($sourceType === 'system') {
            $where[] = "(COALESCE(q.rule_code, '') NOT IN ('manual_hr_request', 'manager_transition_request') AND COALESCE(q.payload_json, '') NOT LIKE '%manual_hr%' AND COALESCE(q.payload_json, '') NOT LIKE '%manager_request%')";
        }

        $limit = max(1, min(500, $limit));
        $params[] = $limit;

        $rows = $this->fetchAll(
            "SELECT q.*, u.display_name, u.employee_code, u.employment_stage, u.employment_type, d.designation_name
             FROM {$this->tables['queue']} q
             INNER JOIN {$this->tables['users']} u ON u.id = q.user_id AND u.brand_id = q.brand_id
             LEFT JOIN {$this->tables['designations']} d ON d.id = u.designation_id AND d.brand_id = u.brand_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY q.priority DESC, q.due_date ASC, q.id DESC
             LIMIT ?",
            $params
        );

        foreach ($rows as $index => $row) {
            $rows[$index] = $this->normalizeQueueRowForUi($row);
        }

        return $rows;
    }

    private function getQueueSummary($brandId): array
    {
        $summary = [
            'pending' => 0,
            'applied' => 0,
            'rejected' => 0,
            'intern' => 0,
            'probation' => 0,
            'promotion' => 0,
            'manual' => 0,
            'system' => 0,
            'manager' => 0,
        ];

        if (!$this->tableExists($this->tables['queue'])) {
            return $summary;
        }

        $rows = $this->fetchAll(
            "SELECT status, transition_type, rule_code, payload_json FROM {$this->tables['queue']} WHERE brand_id = ?",
            [$brandId]
        );

        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            $type = (string) ($row['transition_type'] ?? '');
            $source = $this->detectQueueSourceType($row);

            if ($status === 'pending' && $type === 'appraisal_snapshot') {
                continue;
            }

            if (isset($summary[$status])) {
                $summary[$status]++;
            }

            if ($status === 'pending') {
                if ($source === 'manual_hr') {
                    $summary['manual']++;
                } elseif ($source === 'manager_request') {
                    $summary['manager']++;
                } else {
                    $summary['system']++;
                }

                if ($type === 'intern_to_fulltime') {
                    $summary['intern']++;
                } elseif (strpos($type, 'probation_') === 0) {
                    $summary['probation']++;
                } elseif ($type === 'promotion') {
                    $summary['promotion']++;
                }
            }
        }

        return $summary;
    }

    private function getLookups($brandId): array
    {
        $lookups = [
            'designations' => [],
            'employees' => [],
        ];

        if ($this->tableExists($this->tables['designations'])) {
            $lookups['designations'] = $this->fetchAll(
                "SELECT id, designation_name AS label FROM {$this->tables['designations']}
                 WHERE brand_id = ? AND status = 'active' ORDER BY designation_name ASC",
                [$brandId]
            );
        }

        if ($this->tableExists($this->tables['users'])) {
            $lookups['employees'] = $this->fetchAll(
                "SELECT u.id, u.employee_code, u.display_name, u.employment_stage, u.employment_type,
                        d.designation_name, dept.department_name
                 FROM {$this->tables['users']} u
                 LEFT JOIN {$this->tables['designations']} d ON d.id = u.designation_id AND d.brand_id = u.brand_id
                 LEFT JOIN hrms_departments dept ON dept.id = u.department_id AND dept.brand_id = u.brand_id
                 WHERE u.brand_id = ? AND u.status = 'active'
                 ORDER BY u.display_name ASC
                 LIMIT 500",
                [$brandId]
            );
        }

        return $lookups;
    }

    private function getLastSync($brandId): array
    {
        if (!$this->tableExists($this->tables['sync_logs'])) {
            return [];
        }

        return $this->fetchOne(
            "SELECT * FROM {$this->tables['sync_logs']} WHERE brand_id = ? ORDER BY id DESC LIMIT 1",
            [$brandId]
        );
    }

    private function getQueueRow($brandId, int $queueId): array
    {
        return $this->fetchOne(
            "SELECT * FROM {$this->tables['queue']} WHERE brand_id = ? AND id = ? LIMIT 1",
            [$brandId, $queueId]
        );
    }

    private function getUserRow($brandId, int $userId): array
    {
        return $this->fetchOne(
            "SELECT * FROM {$this->tables['users']} WHERE brand_id = ? AND id = ? LIMIT 1",
            [$brandId, $userId]
        );
    }

    private function ensureEmployeeMapping($brandId, int $userId, string $employeeCode): void
    {
        if (!$this->tableExists($this->tables['mappings']) || $employeeCode === '') {
            return;
        }

        $existing = $this->fetchOne(
            "SELECT id FROM {$this->tables['mappings']}
             WHERE brand_id = ? AND source_code = 'work_hive_api' AND external_employee_id = ? LIMIT 1",
            [$brandId, $employeeCode]
        );

        $now = $this->now();
        if (!empty($existing['id'])) {
            $this->updateRows($this->tables['mappings'], [
                'user_id' => $userId,
                'employee_code_snapshot' => $employeeCode,
                'status' => 'active',
                'updated_at' => $now,
            ], ['id' => (int) $existing['id']]);
            return;
        }

        $this->insertRow($this->tables['mappings'], [
            'brand_id' => $brandId,
            'source_code' => 'work_hive_api',
            'external_employee_id' => $employeeCode,
            'user_id' => $userId,
            'employee_code_snapshot' => $employeeCode,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function logSync($brandId, string $periodKey, string $action, int $fetched, int $saved, int $queueCreated, string $status, string $message, int $actorUserId): void
    {
        if (!$this->tableExists($this->tables['sync_logs'])) {
            return;
        }

        $this->insertRow($this->tables['sync_logs'], [
            'brand_id' => $brandId,
            'period_key' => $periodKey,
            'source_code' => 'work_hive_api',
            'api_action' => $action,
            'employees_fetched' => $fetched,
            'snapshots_saved' => $saved,
            'queue_created' => $queueCreated,
            'status' => $status,
            'message' => $message,
            'synced_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
        ]);
    }

    private function addLifecycleEvent(
        $brandId,
        int $userId,
        string $oldType,
        string $newType,
        string $oldStage,
        string $newStage,
        string $eventType,
        string $effectiveDate,
        string $notes,
        int $actorUserId
    ): int {
        if (!$this->tableExists($this->tables['lifecycle'])) {
            return 0;
        }

        return $this->insertRow($this->tables['lifecycle'], [
            'brand_id' => $brandId,
            'user_id' => $userId,
            'event_type' => $eventType,
            'old_employment_type' => $oldType !== '' ? $oldType : null,
            'new_employment_type' => $newType !== '' ? $newType : null,
            'old_employment_stage' => $oldStage !== '' ? $oldStage : null,
            'new_employment_stage' => $newStage !== '' ? $newStage : null,
            'effective_date' => $effectiveDate,
            'review_due_date' => null,
            'notes' => $notes,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
        ]);
    }

    private function getLatestLifecycleEventId($brandId, int $userId): int
    {
        if (!$this->tableExists($this->tables['lifecycle'])) {
            return 0;
        }

        $row = $this->fetchOne(
            "SELECT id FROM {$this->tables['lifecycle']} WHERE brand_id = ? AND user_id = ? ORDER BY id DESC LIMIT 1",
            [$brandId, $userId]
        );

        return (int) ($row['id'] ?? 0);
    }

    private function combinedScore(float $workScore, float $attendanceScore, array $rules): float
    {
        return $this->rulesModel()->combinedScore($workScore, $attendanceScore, $rules);
    }

    private function normalisePeriodKey(string $period): string
    {
        return preg_match('/^\d{4}-\d{2}$/', trim($period)) ? trim($period) : date('Y-m');
    }

    private function monthsBetween(string $fromDate, string $toDate): int
    {
        if ($fromDate === '' || strtotime($fromDate) === false) {
            return 0;
        }

        $from = new \DateTime($fromDate);
        $to = new \DateTime($toDate);
        $diff = $from->diff($to);

        return max(0, ((int) $diff->y * 12) + (int) $diff->m);
    }

    private function decodeJson($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (!is_string($value) || trim($value) === '') {
            return [];
        }
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function ruleItem($label, $actual, $required, string $operator = '>=', ?bool $met = null, array $rules = []): array
    {
        if ($met === null) {
            switch ($operator) {
                case '<':
                    $met = (float) $actual < (float) $required;
                    break;
                case 'equals':
                    $met = strtolower((string) $actual) === strtolower((string) $required);
                    break;
                case 'due':
                    $dueDays = (int) ($rules['probation_due_days'] ?? 14);
                    $met = $required !== '' && strtotime((string) $required) !== false
                        && strtotime((string) $required) <= strtotime('+' . $dueDays . ' days');
                    break;
                case '>':
                    $met = (float) $actual > (float) $required;
                    break;
                default:
                    $met = (float) $actual >= (float) $required;
                    break;
            }
        }

        return [
            'label' => (string) $label,
            'actual' => $actual,
            'required' => $required,
            'operator' => $operator,
            'met' => (bool) $met,
        ];
    }

    private function buildRuleExplanationForQueue(array $queue, $brandId): array
    {
        $type = (string) ($queue['transition_type'] ?? '');
        $rules = $this->getRules($brandId);
        $combined = (float) ($queue['combined_score'] ?? 0);
        $stage = strtolower((string) ($queue['employment_stage'] ?? ''));
        $probationEnd = trim((string) ($queue['probation_end_date'] ?? ''));
        $joiningDate = trim((string) ($queue['joining_date'] ?? ''));
        $tenureMonths = $this->monthsBetween($joiningDate, date('Y-m-d'));

        switch ($type) {
            case 'intern_to_fulltime':
                return [
                    $this->ruleItem('Intern tenure (months)', $tenureMonths, (int) $rules['intern_min_months'], '>='),
                    $this->ruleItem('Combined score', $combined, (float) $rules['intern_conversion_min_combined'], '>='),
                ];
            case 'probation_confirm':
                return [
                    $this->ruleItem('Employment stage', $stage, 'probation', 'equals'),
                        $this->ruleItem('Probation end date', $probationEnd, 'within ' . (int) $rules['probation_due_days'] . ' days', 'due', null, $rules),
                    $this->ruleItem('Combined score', $combined, (float) $rules['probation_confirm_min_combined'], '>='),
                ];
            case 'probation_extend':
                return [
                    $this->ruleItem('Employment stage', $stage, 'probation', 'equals'),
                        $this->ruleItem('Probation end date', $probationEnd, 'within ' . (int) $rules['probation_due_days'] . ' days', 'due', null, $rules),
                    $this->ruleItem('Combined score', $combined, (float) $rules['probation_extend_below'], '<'),
                ];
            case 'promotion':
                return [
                    $this->ruleItem('Employment stage', $stage, 'confirmed', 'equals'),
                    $this->ruleItem('Combined score', $combined, (float) $rules['promotion_min_combined'], '>='),
                ];
            case 'appraisal_snapshot':
                return [
                    $this->ruleItem('Combined score recorded', $combined, 0, '>'),
                ];
            default:
                if ((string) ($queue['rule_code'] ?? '') === 'manual_hr_request') {
                    return [
                        $this->ruleItem('Manual HR request', 'created', 'HR/Admin review', 'manual', true),
                    ];
                }
                return [];
        }
    }

    private function normalizeWorkMetrics(array $snapshot, array $apiPayload): array
    {
        $tasks = is_array($apiPayload['tasks'] ?? null) ? $apiPayload['tasks'] : [];
        $tickets = is_array($apiPayload['tickets'] ?? null) ? $apiPayload['tickets'] : [];

        return [
            'period_key' => (string) ($snapshot['period_key'] ?? ($apiPayload['period'] ?? '')),
            'synced_at' => (string) ($snapshot['synced_at'] ?? ''),
            'tasks_assigned' => (int) ($tasks['assigned'] ?? 0),
            'tasks_completed' => (int) ($tasks['completed'] ?? 0),
            'tasks_overdue' => (int) ($tasks['overdue'] ?? 0),
            'tasks_completion_rate' => (float) ($tasks['completion_rate'] ?? 0),
            'tickets_assigned' => (int) ($tickets['assigned'] ?? 0),
            'tickets_closed' => (int) ($tickets['closed'] ?? 0),
            'tickets_reopened' => (int) ($tickets['reopened'] ?? 0),
            'tickets_sla_breaches' => (int) ($tickets['sla_breaches'] ?? 0),
            'manager_rating' => (float) ($apiPayload['manager_rating'] ?? 0),
            'work_score' => (float) ($snapshot['work_score'] ?? ($apiPayload['work_score'] ?? 0)),
        ];
    }

    private function buildApplyPreview(array $queue, array $action): array
    {
        $type = (string) ($queue['transition_type'] ?? '');
        $stage = (string) ($queue['employment_stage'] ?? '');
        $empType = (string) ($queue['employment_type'] ?? '');
        $designation = (string) ($queue['designation_name'] ?? '');
        $probationMonths = max(1, (int) ($action['probation_months'] ?? 6));
        $effectiveDate = $this->normaliseDate((string) ($action['effective_date'] ?? '')) ?: date('Y-m-d');
        $extendedUntil = trim((string) ($action['extended_until'] ?? ''));

        $before = [
            'employment_stage' => $stage,
            'employment_type' => $empType,
            'designation' => $designation,
            'probation_end_date' => (string) ($queue['probation_end_date'] ?? ''),
        ];

        $after = $before;
        $notes = [];
        $requiresInput = [];

        switch ($type) {
            case 'intern_to_fulltime':
                $after['employment_type'] = 'full_time';
                $after['employment_stage'] = 'probation';
                $after['probation_end_date'] = date('Y-m-d', strtotime($effectiveDate . ' +' . $probationMonths . ' months -1 day'));
                $notes[] = 'Starts ' . $probationMonths . '-month probation from ' . $effectiveDate . '.';
                break;
            case 'probation_confirm':
                $after['employment_stage'] = 'confirmed';
                $after['confirmation_date'] = $effectiveDate;
                $notes[] = 'Confirms employee from ' . $effectiveDate . ' and clears probation stage.';
                break;
            case 'probation_extend':
                if ($extendedUntil === '') {
                    $extendedUntil = date('Y-m-d', strtotime('+3 months'));
                }
                $after['probation_end_date'] = $extendedUntil;
                $notes[] = 'Extends probation until ' . $extendedUntil . '.';
                break;
            case 'promotion':
                $requiresInput = ['new_designation_id', 'new_monthly_gross'];
                $notes[] = 'Updates designation and optionally revises monthly gross salary.';
                break;
            case 'appraisal_snapshot':
                $notes[] = 'Stores combined score snapshot for appraisals.';
                break;
        }

        return [
            'transition_type' => $type,
            'before' => $before,
            'after' => $after,
            'notes' => $notes,
            'requires_input' => $requiresInput,
        ];
    }

    private function normalizeQueueRowForUi(array $row): array
    {
        $row['source_type'] = $this->detectQueueSourceType($row);
        $row['source_label'] = $this->sourceTypeLabel($row['source_type']);
        return $row;
    }

    private function detectQueueSourceType(array $row): string
    {
        $ruleCode = (string) ($row['rule_code'] ?? '');
        $payload = $this->decodeJson($row['payload_json'] ?? null);
        $source = (string) ($payload['source_type'] ?? '');
        if ($source === '' && isset($payload['action']) && is_array($payload['action'])) {
            $source = (string) ($payload['action']['source_type'] ?? '');
        }

        if ($source === 'manual_hr' || $ruleCode === 'manual_hr_request') {
            return 'manual_hr';
        }
        if ($source === 'manager_request' || $ruleCode === 'manager_transition_request') {
            return 'manager_request';
        }
        return 'system';
    }

    private function sourceTypeLabel(string $sourceType): string
    {
        if ($sourceType === 'manual_hr') {
            return 'Manual HR';
        }
        if ($sourceType === 'manager_request') {
            return 'Manager Request';
        }
        return 'System';
    }

    private function normaliseDate(string $date): string
    {
        $date = trim($date);
        if ($date === '') {
            return '';
        }
        $ts = strtotime($date);
        return $ts ? date('Y-m-d', $ts) : '';
    }

    private function tableExists(string $table): bool
    {
        if (isset($this->tableExistsCache[$table])) {
            return $this->tableExistsCache[$table];
        }

        $safe = $this->db->real_escape_string($table);
        $result = $this->db->query("SHOW TABLES LIKE '{$safe}'");
        $exists = $result && $result->num_rows > 0;
        if ($result) {
            $result->free();
        }

        $this->tableExistsCache[$table] = $exists;
        return $exists;
    }
}
