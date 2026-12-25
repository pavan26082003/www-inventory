<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use App\Models\HRMS\HRMSOrganizationModel;

/**
 * Employee-centric attendance configuration for Attendance Settings V2 Update 3B.
 * Reuses OrganizationModel resolvers and assignment writers; no second policy engine.
 */
class EmployeeAttendanceSetupService extends HRMSOrganizationModel
{
    private $employeeSetupBranch = '';

    public function setEmployeeSetupBranch(string $branchId): void
    {
        $this->employeeSetupBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchId);
    }

    protected function employeeBelongsToBrand($brandId, int $employeeId): bool
    {
        if (!parent::employeeBelongsToBrand($brandId, $employeeId)) return false;
        if ($this->employeeSetupBranch === '') return true;
        $user = $this->getUserForRuleContext($brandId, $employeeId);
        return (string) ($user['branch_id'] ?? '') === $this->employeeSetupBranch;
    }

    private const PRESETS_TABLE = 'hrms_attendance_profile_presets';

    private const SPECIAL_TYPES = array(
        'field_work', 'field', 'mobile', 'out_of_office',
        'remote', 'work_from_home', 'wfh',
        'hybrid', 'flexible',
    );

    /** @return array<string,mixed> */
    public function registerSummary($brandId, array $filters = []): array
    {
        $filters['page'] = 1;
        $filters['per_page'] = 1;
        $page = $this->listRegister($brandId, $filters);
        return is_array($page['summary'] ?? null) ? $page['summary'] : $this->emptySummary();
    }

    /** @return array<string,mixed> */
    public function listRegister($brandId, array $filters = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $date = $this->validDateOrToday($filters['date'] ?? date('Y-m-d'));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($filters['per_page'] ?? 25)));
        $offset = ($page - 1) * $perPage;

        $usersTable = $this->tableName('users');
        $deptTable = $this->tableName('departments');
        $desigTable = $this->tableName('designations');
        $profilesTable = $this->orgTable('profiles');

        $where = array('u.brand_id = ?');
        $params = array($brandId);

        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($filters['branch_id'] ?? '');
        if ($this->employeeSetupBranch !== '') {
            if ($branchId !== '' && $branchId !== $this->employeeSetupBranch) throw new \RuntimeException('Branch is outside the selected HRMS context.');
            $branchId = $this->employeeSetupBranch;
        }
        if ($branchId !== '') {
            $where[] = 'u.branch_id = ?';
            $params[] = $branchId;
        }
        $departmentId = (int) ($filters['department_id'] ?? 0);
        if ($departmentId > 0) {
            $where[] = 'u.department_id = ?';
            $params[] = $departmentId;
        }
        $designationId = (int) ($filters['designation_id'] ?? 0);
        if ($designationId > 0) {
            $where[] = 'u.designation_id = ?';
            $params[] = $designationId;
        }
        $status = strtolower(trim((string) ($filters['status'] ?? 'active')));
        if ($status !== '' && $status !== 'all') {
            $where[] = 'u.status = ?';
            $params[] = $status;
        }
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(u.display_name LIKE ? OR u.employee_code LIKE ? OR u.work_email LIKE ? OR u.grid_id LIKE ? OR d.department_name LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $whereSql = implode(' AND ', $where);
        $sql = "
            SELECT
                u.id, u.employee_code, u.display_name, u.work_email, u.grid_id, u.status,
                u.branch_id, u.department_id, u.designation_id,
                d.department_name, g.designation_name,
                p.id AS profile_id, p.profile_type, p.profile_name, p.config_json, p.effective_from, p.effective_to
            FROM {$usersTable} u
            LEFT JOIN {$deptTable} d ON d.id = u.department_id AND d.brand_id = u.brand_id
            LEFT JOIN {$desigTable} g ON g.id = u.designation_id AND g.brand_id = u.brand_id
            LEFT JOIN {$profilesTable} p
              ON p.user_id = u.id
             AND p.brand_id = u.brand_id
             AND p.status = 'active'
             AND p.effective_from <= ?
             AND (p.effective_to IS NULL OR p.effective_to >= ?)
             AND p.id = (
                SELECT p2.id FROM {$profilesTable} p2
                WHERE p2.brand_id = u.brand_id AND p2.user_id = u.id AND p2.status = 'active'
                  AND p2.effective_from <= ? AND (p2.effective_to IS NULL OR p2.effective_to >= ?)
                ORDER BY p2.effective_from DESC, p2.id DESC LIMIT 1
             )
            WHERE {$whereSql}
            ORDER BY u.display_name ASC, u.id ASC
        ";
        $listParams = array_merge(array($date, $date, $date, $date), $params);
        $rows = $this->fetchAll($sql, $listParams);

        $modeFilter = strtolower(trim((string) ($filters['attendance_mode'] ?? '')));
        $configFilter = strtolower(trim((string) ($filters['config_status'] ?? '')));
        $shiftFilter = (int) ($filters['shift_id'] ?? 0);
        $policyFilter = (int) ($filters['policy_id'] ?? 0);

        $employees = array();
        $summary = $this->emptySummary();
        foreach ($rows as $row) {
            $card = $this->buildEmployeeCard($brandId, $row, $date);
            $summary['total']++;
            $modeKey = $card['attendance_mode'];
            if (isset($summary[$modeKey])) {
                $summary[$modeKey]++;
            }
            if (!empty($card['needs_configuration'])) {
                $summary['needs_configuration']++;
            }
            if ($modeFilter !== '' && $modeFilter !== 'all' && $modeFilter !== $modeKey) {
                continue;
            }
            if ($configFilter === 'needs_configuration' && empty($card['needs_configuration'])) {
                continue;
            }
            if ($configFilter === 'configured' && !empty($card['needs_configuration'])) {
                continue;
            }
            if ($shiftFilter > 0 && (int) ($card['shift_id'] ?? 0) !== $shiftFilter) {
                continue;
            }
            if ($policyFilter > 0 && (int) ($card['policy_id'] ?? 0) !== $policyFilter) {
                continue;
            }
            $employees[] = $card;
        }

        $summary['total'] = (int) $summary['total'];
        $totalFiltered = count($employees);
        $pageRows = array_slice($employees, $offset, $perPage);

        return array(
            'date' => $date,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $totalFiltered,
            'total_pages' => max(1, (int) ceil($totalFiltered / $perPage)),
            'summary' => $summary,
            'employees' => array_values($pageRows),
        );
    }

    /** @return array<string,mixed> */
    public function getEmployeeConfiguration($brandId, int $userId, string $date = ''): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $date = $this->validDateOrToday($date !== '' ? $date : date('Y-m-d'));
        if (!$this->employeeBelongsToBrand($brandId, $userId)) {
            return array();
        }
        $setup = $this->getEffectiveAttendanceSetup($brandId, $userId, $date);
        if (empty($setup)) {
            return array();
        }
        $profile = is_array($setup['special_profile'] ?? null) ? $setup['special_profile'] : array();
        $presets = $this->listPresets($brandId, true);
        $shifts = $this->getShiftTemplates($brandId);
        $policies = array();
        foreach ($this->getRules($brandId, array('attendance_policy')) as $rule) {
            if (($rule['status'] ?? '') !== 'active') {
                continue;
            }
            $policies[] = array(
                'id' => (int) ($rule['id'] ?? 0),
                'name' => (string) ($rule['rule_name'] ?? ''),
                'rule_set_id' => (int) ($rule['rule_set_id'] ?? 0),
                'config' => is_array($rule['config'] ?? null) ? $rule['config'] : array(),
            );
        }
        $weekly = array();
        foreach ($this->getRules($brandId, array('weekly_off_policy')) as $rule) {
            if (($rule['status'] ?? '') !== 'active') {
                continue;
            }
            $weekly[] = array(
                'id' => (int) ($rule['id'] ?? 0),
                'name' => (string) ($rule['rule_name'] ?? ''),
                'rule_set_id' => (int) ($rule['rule_set_id'] ?? 0),
                'config' => is_array($rule['config'] ?? null) ? $rule['config'] : array(),
            );
        }

        return array(
            'date' => $date,
            'employee' => $setup['employee'],
            'attendance_mode' => (string) ($setup['attendance_mode'] ?? 'office'),
            'mode_source' => (string) ($setup['mode_source'] ?? 'default'),
            'special_profile' => $profile,
            'shift' => $setup['shift'],
            'attendance_policy' => $setup['attendance_policy'],
            'weekly_off_policy' => $setup['weekly_off_policy'],
            'calendar' => $setup['calendar'],
            'warnings' => $setup['warnings'] ?? array(),
            'needs_configuration' => !empty($setup['needs_configuration']),
            'lookups' => array(
                'presets' => $presets,
                'shifts' => $shifts,
                'policies' => $policies,
                'weekly_off_policies' => $weekly,
            ),
            'editable' => array(
                'profile_id' => (int) ($profile['id'] ?? 0),
                'evidence_enabled' => !empty($profile['evidence_enabled']),
                'location_required' => !empty($profile['location_required']),
                'check_in_photo_required' => !empty($profile['check_in_photo_required']),
                'check_out_photo_required' => !empty($profile['check_out_photo_required']),
                'maximum_accuracy_meters' => (int) ($profile['maximum_accuracy_meters'] ?? 150),
                'requires_manager_review' => !empty($profile['requires_manager_review']),
                'allow_remote_without_request' => !empty($profile['allow_remote_without_request']),
                'multiple_sessions' => !empty($profile['multiple_sessions']),
                'effective_from' => (string) ($profile['effective_from'] ?? $date),
                'effective_to' => (string) ($profile['effective_to'] ?? ''),
                'notes' => (string) ($profile['notes'] ?? ''),
                'preset_id' => (int) ($profile['preset_id'] ?? 0),
                'shift_id' => (int) ($setup['shift']['id'] ?? 0),
                'policy_rule_id' => (int) ($setup['attendance_policy']['rule_id'] ?? 0),
                'weekly_off_rule_id' => (int) ($setup['weekly_off_policy']['rule_id'] ?? 0),
                'inherit_shift' => (($setup['shift']['source_scope'] ?? '') !== 'employee'),
                'inherit_policy' => (($setup['attendance_policy']['scope'] ?? '') !== 'employee'),
                'inherit_weekly_off' => (($setup['weekly_off_policy']['scope'] ?? '') !== 'employee'),
            ),
        );
    }

    /** @return array<string,mixed> */
    public function saveEmployeeConfiguration($brandId, array $payload, int $actorId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId = (int) ($payload['user_id'] ?? 0);
        if ($userId <= 0 || !$this->employeeBelongsToBrand($brandId, $userId)) {
            throw new \RuntimeException('Select a valid employee in this organization.');
        }

        $rawFrom = trim((string) ($payload['effective_from'] ?? date('Y-m-d')));
        $rawTo = trim((string) ($payload['effective_to'] ?? ''));
        $effectiveFrom = $this->validDateOrToday($rawFrom);
        $effectiveTo = $this->nullableDate($rawTo);
        if ($rawFrom !== $effectiveFrom || ($rawTo !== '' && $rawTo !== $effectiveTo)) throw new \RuntimeException('Use valid YYYY-MM-DD effective dates.');
        $notes = trim((string) ($payload['notes'] ?? $payload['change_reason'] ?? ''));
        $changed = array();
        if ($effectiveFrom < date('Y-m-d') || ($effectiveTo !== null && $effectiveTo < $effectiveFrom)) {
            throw new \RuntimeException('Choose a current or future effective date and a valid end date.');
        }
        $current = $this->getEmployeeConfiguration($brandId, $userId, $effectiveFrom);
        if (empty($current)) { throw new \RuntimeException('Employee configuration could not be resolved.'); }
        $mode = $this->normalizeMode($payload['attendance_mode'] ?? $current['attendance_mode']);
        $profileKeys = array('attendance_mode','evidence_enabled','location_required','check_in_photo_required','check_out_photo_required','maximum_accuracy_meters','requires_manager_review','allow_remote_without_request','multiple_sessions','preset_id');
        $changeProfile = count(array_intersect($profileKeys, array_keys($payload))) > 0;
        if ($changeProfile) {
            foreach ($profileKeys as $key) {
                if ($key !== 'attendance_mode' && $key !== 'preset_id' && !array_key_exists($key, $payload) && array_key_exists($key, $current['editable'])) {
                    $payload[$key] = $current['editable'][$key];
                }
            }
        }

        $presetId = (int) ($payload['preset_id'] ?? 0);
        if ($presetId > 0) {
            $preset = $this->getPresetById($brandId, $presetId);
            if (empty($preset) || ($preset['status'] ?? '') !== 'active') {
                throw new \RuntimeException('Selected attendance preset is not available.');
            }
            $mode = $this->normalizeMode($preset['attendance_mode'] ?? $mode);
            $payload = array_merge($payload, $this->presetConfigToPayload($preset));
            $payload['preset_id'] = $presetId;
            $payload['preset_version'] = (int) ($preset['preset_version'] ?? 1);
        }

        // Validate selected resources before writing any profile. Shared shift writer owns its transaction.
        if (array_key_exists('shift_id', $payload) && empty($payload['inherit_shift']) && empty($this->getShiftTemplateById($brandId, (int) $payload['shift_id'], true))) {
            throw new \RuntimeException('Select an active shift.');
        }
        foreach (array('policy_rule_id'=>'attendance_policy','weekly_off_rule_id'=>'weekly_off_policy') as $key=>$type) {
            $inherit = $key === 'policy_rule_id' ? 'inherit_policy' : 'inherit_weekly_off';
            if (!array_key_exists($key, $payload) || !empty($payload[$inherit])) continue;
            $rule = $this->getRuleById($brandId, (int) $payload[$key]);
            if (empty($rule) || ($rule['rule_type'] ?? '') !== $type || ($rule['status'] ?? '') !== 'active') throw new \RuntimeException('Select an active policy.');
        }
        $profileId = (int) ($current['editable']['profile_id'] ?? 0);
        if ($changeProfile) {
            $profileId = $this->persistModeProfile($brandId, $userId, $mode, $payload, $effectiveFrom, $effectiveTo, $notes, $actorId);
        }
        if ($changeProfile && $profileId > 0) {
            $changed[] = 'attendance_mode';
        }

        if (array_key_exists('inherit_shift', $payload) || array_key_exists('shift_id', $payload)) {
            $inheritShift = !empty($payload['inherit_shift']);
            if ($inheritShift) {
                $this->closeEmployeeScopedRules($brandId, $userId, 'shift_assignment', $effectiveFrom, $actorId);
                $changed[] = 'shift_inherit';
            } else {
                $shiftId = (int) ($payload['shift_id'] ?? 0);
                if ($shiftId > 0) {
                    $this->saveShiftScopeAssignment($brandId, array(
                        'shift_id' => $shiftId,
                        'scope_type' => 'employee',
                        'user_id' => $userId,
                        'effective_from' => $effectiveFrom,
                        'effective_to' => $effectiveTo,
                    ), $actorId);
                    $changed[] = 'shift';
                }
            }
        }

        if (array_key_exists('inherit_policy', $payload) || array_key_exists('policy_rule_id', $payload)) {
            if (!empty($payload['inherit_policy'])) {
                $this->closeEmployeeScopedRules($brandId, $userId, 'attendance_policy', $effectiveFrom, $actorId);
                $changed[] = 'policy_inherit';
            } else {
                $policyRuleId = (int) ($payload['policy_rule_id'] ?? 0);
                if ($policyRuleId > 0) {
                    $this->assignEmployeePolicyFromRule($brandId, $userId, $policyRuleId, 'attendance_policy', $effectiveFrom, $effectiveTo, $actorId);
                    $changed[] = 'policy';
                }
            }
        }

        if (array_key_exists('inherit_weekly_off', $payload) || array_key_exists('weekly_off_rule_id', $payload)) {
            if (!empty($payload['inherit_weekly_off'])) {
                $this->closeEmployeeScopedRules($brandId, $userId, 'weekly_off_policy', $effectiveFrom, $actorId);
                $changed[] = 'weekly_off_inherit';
            } else {
                $weeklyRuleId = (int) ($payload['weekly_off_rule_id'] ?? 0);
                if ($weeklyRuleId > 0) {
                    $this->assignEmployeePolicyFromRule($brandId, $userId, $weeklyRuleId, 'weekly_off_policy', $effectiveFrom, $effectiveTo, $actorId);
                    $changed[] = 'weekly_off';
                }
            }
        }

        $this->addRuleAudit($brandId, 'employee_attendance_setup_save', array(
            'user_id' => $userId,
            'attendance_mode' => $mode,
            'changed' => $changed,
            'effective_from' => $effectiveFrom,
            'effective_to' => $effectiveTo,
            'notes' => $notes,
            'actor_id' => $actorId,
        ));

        return array(
            'user_id' => $userId,
            'profile_id' => $profileId,
            'changed' => $changed,
            'configuration' => $this->getEmployeeConfiguration($brandId, $userId, $effectiveFrom),
        );
    }

    /** @return array<string,mixed> */
    public function bulkPreview($brandId, array $payload, int $actorId): array
    {
        return $this->bulkProcess($brandId, $payload, $actorId, true);
    }

    /** @return array<string,mixed> */
    public function bulkApply($brandId, array $payload, int $actorId): array
    {
        return $this->bulkProcess($brandId, $payload, $actorId, false);
    }

    /** @return array<int,array<string,mixed>> */
    public function listPresets($brandId, bool $activeOnly = false): array
    {
        if (!$this->presetsTableExists()) {
            return array();
        }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $sql = 'SELECT * FROM ' . self::PRESETS_TABLE . ' WHERE brand_id = ?';
        $params = array($brandId);
        if ($activeOnly) {
            $sql .= " AND status = 'active'";
        }
        $sql .= ' ORDER BY status = \'active\' DESC, preset_name ASC, id ASC';
        $rows = $this->fetchAll($sql, $params);
        foreach ($rows as $i => $row) {
            $rows[$i]['config'] = $this->decodeJson($row['config_json'] ?? '{}');
            unset($rows[$i]['config_json']);
        }
        return $rows;
    }

    public function savePreset($brandId, array $payload, int $actorId): int
    {
        if (!$this->presetsTableExists()) {
            throw new \RuntimeException('Attendance presets table is missing. Apply Update 3B SQL first.');
        }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $id = (int) ($payload['id'] ?? 0);
        $name = trim((string) ($payload['preset_name'] ?? $payload['name'] ?? ''));
        if ($name === '') {
            throw new \RuntimeException('Preset name is required.');
        }
        $duplicateName = $this->fetchOne(
            'SELECT id FROM ' . self::PRESETS_TABLE . ' WHERE brand_id = ? AND LOWER(preset_name) = LOWER(?) AND id <> ? LIMIT 1',
            array($brandId, $name, $id)
        );
        if (!empty($duplicateName)) {
            throw new \RuntimeException('A preset with this name already exists. Choose a different name.');
        }
        $mode = $this->normalizeMode($payload['attendance_mode'] ?? $payload['mode'] ?? 'office');
        $code = trim((string) ($payload['preset_code'] ?? $payload['code'] ?? ''));
        if ($code === '') {
            $code = $this->uniquePresetCode($brandId, $this->makeCode('PRESET', $name));
        }
        $config = $this->normalizePresetConfig($payload['config'] ?? $payload);
        $status = $this->cleanEnum($payload['status'] ?? 'active', array('active', 'inactive', 'archived'), 'active');
        $notes = $this->nullIfEmpty($payload['notes'] ?? null);

        if ($id > 0) {
            $existing = $this->getPresetById($brandId, $id);
            if (empty($existing)) {
                throw new \RuntimeException('Preset was not found.');
            }
            $version = (int) ($existing['preset_version'] ?? 1) + 1;
            $ok = $this->updateRows(self::PRESETS_TABLE, array(
                'preset_name' => $name,
                'preset_code' => $code,
                'attendance_mode' => $mode === 'remote' ? 'remote' : $mode,
                'preset_version' => $version,
                'config_json' => json_encode($config),
                'status' => $status,
                'notes' => $notes,
                'updated_by_user_id' => $actorId > 0 ? $actorId : null,
            ), array('id' => $id, 'brand_id' => $brandId));
            if (!$ok) {
                throw new \RuntimeException('Unable to update preset.');
            }
            return $id;
        }

        return $this->insertRow(self::PRESETS_TABLE, array(
            'brand_id' => $brandId,
            'preset_code' => $code,
            'preset_name' => $name,
            'attendance_mode' => $mode === 'remote' ? 'remote' : $mode,
            'preset_version' => 1,
            'config_json' => json_encode($config),
            'status' => $status,
            'notes' => $notes,
            'created_by_user_id' => $actorId > 0 ? $actorId : null,
            'updated_by_user_id' => $actorId > 0 ? $actorId : null,
            'created_at' => $this->now(),
        ));
    }

    /** Preset codes are unique per company; add a numeric suffix instead of failing on a duplicate. */
    private function uniquePresetCode($brandId, string $base): string
    {
        $base = substr($base, 0, 90);
        $code = $base;
        for ($n = 2; $n < 200; $n++) {
            $hit = $this->fetchOne(
                'SELECT id FROM ' . self::PRESETS_TABLE . ' WHERE brand_id = ? AND preset_code = ? LIMIT 1',
                array($brandId, $code)
            );
            if (empty($hit)) {
                return $code;
            }
            $code = substr($base, 0, 90 - strlen((string) $n) - 1) . '-' . $n;
        }
        return $base . '-' . strtoupper(bin2hex(random_bytes(2)));
    }

    /** "Name (Copy)", "Name (Copy 2)" ... first name that is not taken. */
    private function nextPresetCopyName($brandId, string $name): string
    {
        $candidate = $name . ' (Copy)';
        for ($n = 2; $n < 100; $n++) {
            $hit = $this->fetchOne(
                'SELECT id FROM ' . self::PRESETS_TABLE . ' WHERE brand_id = ? AND LOWER(preset_name) = LOWER(?) LIMIT 1',
                array($brandId, $candidate)
            );
            if (empty($hit)) {
                return $candidate;
            }
            $candidate = $name . ' (Copy ' . $n . ')';
        }
        return $name . ' (Copy ' . strtoupper(bin2hex(random_bytes(2))) . ')';
    }

    public function duplicatePreset($brandId, int $presetId, int $actorId): int
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $preset = $this->getPresetById($brandId, $presetId);
        if (empty($preset)) {
            throw new \RuntimeException('Preset was not found.');
        }
        return $this->savePreset($brandId, array(
            'preset_name' => $this->nextPresetCopyName($brandId, (string) $preset['preset_name']),
            'preset_code' => '',
            'attendance_mode' => $preset['attendance_mode'],
            'config' => $this->decodeJson($preset['config_json'] ?? '{}'),
            'notes' => $preset['notes'] ?? null,
            'status' => 'active',
        ), $actorId);
    }

    /** @return array<int,array<string,mixed>> */
    public function getConfigurationHistory($brandId, int $userId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (!$this->employeeBelongsToBrand($brandId, $userId)) {
            return array();
        }
        $history = array();
        $profiles = $this->fetchAll(
            'SELECT id, profile_name, profile_type, config_json, effective_from, effective_to, status, notes, created_by_user_id, updated_by_user_id, created_at, updated_at
             FROM ' . $this->orgTable('profiles') . '
             WHERE brand_id = ? AND user_id = ?
             ORDER BY effective_from DESC, id DESC',
            array($brandId, $userId)
        );
        foreach ($profiles as $row) {
            $config = $this->decodeJson($row['config_json'] ?? '{}');
            $history[] = array(
                'kind' => 'attendance_profile',
                'id' => (int) $row['id'],
                'attendance_mode' => $this->modeFromProfileType((string) $row['profile_type']),
                'effective_from' => (string) $row['effective_from'],
                'effective_to' => (string) ($row['effective_to'] ?? ''),
                'status' => (string) $row['status'],
                'notes' => (string) ($row['notes'] ?? ''),
                'preset_id' => (int) ($config['preset_id'] ?? 0),
                'changed_by' => (int) ($row['updated_by_user_id'] ?? $row['created_by_user_id'] ?? 0),
                'changed_at' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
                'timing' => $this->historyTiming((string) $row['effective_from'], (string) ($row['effective_to'] ?? '')),
            );
        }

        $setsTable = $this->orgTable('rule_sets');
        $rulesTable = $this->orgTable('rules');
        $assignments = $this->fetchAll(
            "SELECT r.id, r.rule_type, r.rule_name, r.config_json, r.status, rs.effective_from, rs.effective_to, rs.updated_by_user_id, rs.created_by_user_id, rs.updated_at, rs.created_at
             FROM {$rulesTable} r
             INNER JOIN {$setsTable} rs ON rs.id = r.rule_set_id
             WHERE r.brand_id = ? AND rs.brand_id = ? AND rs.scope_type = 'employee' AND rs.user_id = ?
               AND r.rule_type IN ('shift_assignment','attendance_policy','weekly_off_policy')
             ORDER BY rs.effective_from DESC, r.id DESC",
            array($brandId, $brandId, $userId)
        );
        foreach ($assignments as $row) {
            $history[] = array(
                'kind' => (string) $row['rule_type'],
                'id' => (int) $row['id'],
                'name' => (string) $row['rule_name'],
                'effective_from' => (string) $row['effective_from'],
                'effective_to' => (string) ($row['effective_to'] ?? ''),
                'status' => (string) $row['status'],
                'changed_by' => (int) ($row['updated_by_user_id'] ?? $row['created_by_user_id'] ?? 0),
                'changed_at' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
                'timing' => $this->historyTiming((string) $row['effective_from'], (string) ($row['effective_to'] ?? '')),
            );
        }

        usort($history, static function (array $a, array $b): int {
            return strcmp((string) ($b['effective_from'] ?? ''), (string) ($a['effective_from'] ?? ''));
        });
        return $history;
    }

    /** @return array<string,mixed> */
    public function simulatePolicy(array $payload): array
    {
        $events = array();
        $pairs = is_array($payload['sessions'] ?? null) ? $payload['sessions'] : array();
        if ($pairs === array() && !empty($payload['check_in']) && !empty($payload['check_out'])) {
            $pairs[] = array('in' => $payload['check_in'], 'out' => $payload['check_out']);
        }
        $id = 1;
        $date = $this->validDateOrToday($payload['attendance_date'] ?? date('Y-m-d'));
        foreach ($pairs as $pair) {
            $in = trim((string) ($pair['in'] ?? $pair['check_in'] ?? ''));
            $out = trim((string) ($pair['out'] ?? $pair['check_out'] ?? ''));
            if ($in === '') {
                continue;
            }
            if (strlen($in) === 5) {
                $in = $date . ' ' . $in . ':00';
            }
            $events[] = array('id' => $id++, 'event_at' => $in, 'attendance_date' => $date, 'explicit' => 'check_in', 'source' => (string) ($pair['source'] ?? 'self'));
            if ($out !== '') {
                if (strlen($out) === 5) {
                    $out = $date . ' ' . $out . ':00';
                }
                $events[] = array('id' => $id++, 'event_at' => $out, 'attendance_date' => $date, 'explicit' => 'check_out', 'source' => (string) ($pair['source'] ?? 'self'));
            }
        }

        $policy = array(
            'repeat_seconds' => max(0, (int) ($payload['repeat_punch_seconds'] ?? 60)),
            'max_shift_hours' => 16,
            'full_day_minutes' => max(1, (int) ($payload['minimum_full_day_minutes'] ?? $payload['present'] ?? 480)),
            'half_day_minutes' => max(0, (int) ($payload['minimum_half_day_minutes'] ?? $payload['half'] ?? 240)),
            'paid_break_minutes' => max(0, (int) ($payload['paid_break_minutes'] ?? $payload['paid_break'] ?? 0)),
        );

        $interpreted = (new AttendanceSessionInterpreter())->interpret($events, $policy);
        $intervals = array();
        foreach (($interpreted['sessions'] ?? array()) as $session) {
            if ((string) ($session['out'] ?? '') === '') {
                continue;
            }
            $intervals[] = array(
                'in' => (string) $session['in'],
                'out' => (string) $session['out'],
                'source' => 'simulated',
                'authorized' => true,
            );
        }
        $union = AttendanceIntervalUnion::reconcile($intervals, (int) $policy['paid_break_minutes']);
        $day = $interpreted['by_date'][$date] ?? array();

        return array(
            'attendance_date' => $date,
            'interpreted' => $day,
            'union' => $union,
            'classification' => (string) ($day['status'] ?? 'missed_punch'),
            'qualifying_minutes' => (int) ($union['qualifying_minutes'] ?? ($day['qualifying_minutes'] ?? 0)),
            'net_minutes' => (int) ($union['net_minutes'] ?? ($day['net_minutes'] ?? 0)),
            'break_minutes' => (int) ($union['break_minutes'] ?? ($day['break_minutes'] ?? 0)),
            'paid_break_minutes' => (int) ($union['paid_break_minutes'] ?? ($day['paid_break_minutes'] ?? 0)),
            'explanation' => sprintf(
                'Completed sessions use the attendance engine. Qualifying %d minutes (net %d + paid break %d). Classification: %s.',
                (int) ($union['qualifying_minutes'] ?? 0),
                (int) ($union['net_minutes'] ?? 0),
                (int) ($union['paid_break_minutes'] ?? 0),
                (string) ($day['status'] ?? 'missed_punch')
            ),
        );
    }

    /** @return array<string,mixed> */
    private function buildEmployeeCard($brandId, array $row, string $date): array
    {
        $userId = (int) ($row['id'] ?? 0);
        $profileType = strtolower(trim((string) ($row['profile_type'] ?? '')));
        $mode = $this->modeFromProfileType($profileType);
        $modeSource = $profileType !== '' ? 'employee_profile' : 'default_office';
        $config = $this->decodeJson($row['config_json'] ?? '{}');

        $shift = array();
        $policyId = 0;
        $needs = false;
        $warning = '';
        try {
            $setup = $this->getEffectiveAttendanceSetup($brandId, $userId, $date);
            $mode = (string) ($setup['attendance_mode'] ?? $mode);
            $modeSource = (string) ($setup['mode_source'] ?? $modeSource);
            $shift = is_array($setup['shift'] ?? null) ? $setup['shift'] : array();
            $policyId = (int) (($setup['attendance_policy']['rule_id'] ?? 0));
            $needs = !empty($setup['needs_configuration']);
            if (!empty($setup['warnings'][0])) {
                $warning = (string) $setup['warnings'][0];
            }
        } catch (\Throwable $e) {
            $needs = true;
            $warning = 'Unable to resolve effective attendance setup.';
        }

        return array(
            'id' => $userId,
            'employee_code' => (string) ($row['employee_code'] ?? ''),
            'display_name' => (string) ($row['display_name'] ?? ''),
            'work_email' => (string) ($row['work_email'] ?? ''),
            'grid_id' => (string) ($row['grid_id'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'branch_id' => (string) ($row['branch_id'] ?? ''),
            'department_id' => (int) ($row['department_id'] ?? 0),
            'department_name' => (string) ($row['department_name'] ?? ''),
            'designation_id' => (int) ($row['designation_id'] ?? 0),
            'designation_name' => (string) ($row['designation_name'] ?? ''),
            'attendance_mode' => $mode,
            'mode_source' => $modeSource,
            'mode_label' => $this->modeLabel($mode),
            'shift_id' => (int) ($shift['id'] ?? 0),
            'shift_name' => (string) ($shift['name'] ?? ''),
            'policy_id' => $policyId,
            'profile_id' => (int) ($row['profile_id'] ?? 0),
            'needs_configuration' => $needs,
            'warning' => $warning,
            'evidence_enabled' => SelfAttendanceEvidencePolicy::enabled($config['v2_evidence_enabled'] ?? false),
        );
    }

    private function persistModeProfile($brandId, int $userId, string $mode, array $payload, string $effectiveFrom, $effectiveTo, string $notes, int $actorId): int
    {
        $evidenceEnabled = !empty($payload['evidence_enabled']) || !empty($payload['v2_evidence_enabled']);
        $needsProfile = $mode !== 'office' || $effectiveTo !== null || $evidenceEnabled
            || !empty($payload['multiple_sessions'])
            || !empty($payload['requires_manager_review'])
            || !empty($payload['location_required'])
            || !empty($payload['check_in_photo_required'])
            || !empty($payload['check_out_photo_required']);

        $active = $this->getActiveEmployeeAttendanceProfileForDate($brandId, $userId, $effectiveFrom);
        if (!$needsProfile) {
            if (!empty($active)) {
                $closeTo = date('Y-m-d', strtotime($effectiveFrom . ' -1 day'));
                if ($closeTo >= (string) ($active['effective_from'] ?? $closeTo)) {
                    $this->saveEmployeeAttendanceProfile($brandId, array(
                        'id' => (int) $active['id'],
                        'user_id' => $userId,
                        'profile_name' => (string) ($active['profile_name'] ?? 'Attendance profile'),
                        'profile_code' => (string) ($active['profile_code'] ?? ''),
                        'profile_type' => (string) ($active['profile_type'] ?? 'regular'),
                        'config' => $this->decodeJson($active['config_json'] ?? '{}'),
                        'effective_from' => (string) $active['effective_from'],
                        'effective_to' => $closeTo,
                        'status' => 'active',
                        'notes' => 'Closed when resetting to inherited Office mode.',
                    ), $actorId);
                } else {
                    $this->changeProfileStatus($brandId, (int) $active['id'], 'inactive', $actorId);
                }
            }
            return (int) ($active['id'] ?? 0);
        }

        $type = $this->profileTypeForMode($mode);
        $priorConfig = !empty($active) && $this->modeFromProfileType((string) ($active['profile_type'] ?? '')) === $mode ? $this->decodeJson($active['config_json'] ?? '{}') : array();
        $config = array_merge($priorConfig, array(
            'v2_evidence_enabled' => $evidenceEnabled ? 1 : 0,
            'v2_location_required' => !empty($payload['location_required']) || !empty($payload['v2_location_required']) ? 1 : 0,
            'v2_check_in_photo' => !empty($payload['check_in_photo_required']) || !empty($payload['v2_check_in_photo']) ? 1 : 0,
            'v2_check_out_photo' => !empty($payload['check_out_photo_required']) || !empty($payload['v2_check_out_photo']) ? 1 : 0,
            'v2_maximum_accuracy_meters' => max(20, min(1000, (int) ($payload['maximum_accuracy_meters'] ?? $payload['v2_maximum_accuracy_meters'] ?? 150))),
            'v2_multiple_sessions' => !empty($payload['multiple_sessions']) || !empty($payload['v2_multiple_sessions']) ? 1 : 0,
            'requires_manager_review' => !empty($payload['requires_manager_review']) ? 1 : 0,
            'allow_remote_without_request' => ($mode === 'hybrid' && !empty($payload['allow_remote_without_request'])) ? 1 : 0,
        ));
        if (!empty($payload['preset_id'])) {
            $config['preset_id'] = (int) $payload['preset_id'];
            $config['preset_version'] = (int) ($payload['preset_version'] ?? 1);
        }

        $reuseId = 0;
        $closedPrevious = null;
        if (!empty($active)
            && (string) ($active['effective_from'] ?? '') === $effectiveFrom
        ) {
            // Same start date: update that profile in place. Inserting a second one would overlap it.
            $reuseId = (int) $active['id'];
        } elseif (!empty($active) && (string) ($active['effective_from'] ?? '') < $effectiveFrom) {
            $closedPrevious = $active;
            $closeTo = date('Y-m-d', strtotime($effectiveFrom . ' -1 day'));
            $this->saveEmployeeAttendanceProfile($brandId, array(
                'id' => (int) $active['id'],
                'user_id' => $userId,
                'profile_name' => (string) ($active['profile_name'] ?? 'Attendance profile'),
                'profile_code' => (string) ($active['profile_code'] ?? ''),
                'profile_type' => (string) ($active['profile_type'] ?? 'regular'),
                'config' => $this->decodeJson($active['config_json'] ?? '{}'),
                'effective_from' => (string) $active['effective_from'],
                'effective_to' => $closeTo,
                'status' => 'active',
                'notes' => (string) ($active['notes'] ?? ''),
            ), $actorId);
        }

        $employee = $this->getUserForRuleContext($brandId, $userId);
        $label = $this->modeLabel($mode) . ' · ' . (string) ($employee['display_name'] ?? ('Employee ' . $userId));

        $savedProfileId = $this->saveEmployeeAttendanceProfile($brandId, array(
            'id' => $reuseId,
            'user_id' => $userId,
            'profile_name' => $label,
            'profile_code' => $reuseId > 0 ? (string) ($active['profile_code'] ?? '') : '',
            'profile_type' => $type,
            'config' => $config,
            'effective_from' => $effectiveFrom,
            'effective_to' => $effectiveTo,
            'status' => 'active',
            'notes' => $notes !== '' ? $notes : null,
        ), $actorId);
        if ($savedProfileId <= 0) {
            // Do not leave the employee without a profile: put the previous one back the way it was.
            if (is_array($closedPrevious)) {
                $this->saveEmployeeAttendanceProfile($brandId, array(
                    'id' => (int) $closedPrevious['id'],
                    'user_id' => $userId,
                    'profile_name' => (string) ($closedPrevious['profile_name'] ?? 'Attendance profile'),
                    'profile_code' => (string) ($closedPrevious['profile_code'] ?? ''),
                    'profile_type' => (string) ($closedPrevious['profile_type'] ?? 'regular'),
                    'config' => $this->decodeJson($closedPrevious['config_json'] ?? '{}'),
                    'effective_from' => (string) $closedPrevious['effective_from'],
                    'effective_to' => !empty($closedPrevious['effective_to']) ? (string) $closedPrevious['effective_to'] : null,
                    'status' => 'active',
                    'notes' => (string) ($closedPrevious['notes'] ?? ''),
                ), $actorId);
            }
            throw new \RuntimeException('Attendance profile could not be saved. Check conflicting effective dates.');
        }
        return $savedProfileId;
    }

    private function assignEmployeePolicyFromRule($brandId, int $userId, int $sourceRuleId, string $ruleType, string $effectiveFrom, $effectiveTo, int $actorId): void
    {
        $source = $this->getRuleById($brandId, $sourceRuleId);
        if (empty($source) || (string) ($source['rule_type'] ?? '') !== $ruleType) {
            throw new \RuntimeException('Selected policy was not found.');
        }
        $config = $this->decodeJson($source['config_json'] ?? '{}');
        $this->closeEmployeeScopedRules($brandId, $userId, $ruleType, $effectiveFrom, $actorId);
        $setId = $this->saveRuleSet($brandId, array(
            'rule_set_code' => $this->makeCode('EMPSET', $ruleType . '-' . $userId),
            'rule_set_name' => 'Employee · ' . $ruleType . ' · ' . $userId,
            'scope_type' => 'employee',
            'user_id' => $userId,
            'effective_from' => $effectiveFrom,
            'effective_to' => $effectiveTo,
            'status' => 'active',
            'notes' => 'Assigned from Employee Attendance Setup.',
        ), $actorId);
        if ($setId <= 0) {
            throw new \RuntimeException('Unable to create employee policy scope.');
        }
        $ruleId = $this->saveRule($brandId, array(
            'rule_set_id' => $setId,
            'rule_type' => $ruleType,
            'rule_code' => $this->makeCode('EMPRULE', $ruleType . '-' . $userId),
            'rule_name' => (string) ($source['rule_name'] ?? $ruleType),
            'config' => $config,
            'status' => 'active',
            'notes' => 'Employee override from Attendance Setup.',
        ), $actorId);
        if ($ruleId <= 0) {
            throw new \RuntimeException('Unable to save employee policy override.');
        }
    }

    private function closeEmployeeScopedRules($brandId, int $userId, string $ruleType, string $effectiveFrom, int $actorId): void
    {
        $setsTable = $this->orgTable('rule_sets');
        $rulesTable = $this->orgTable('rules');
        $rows = $this->fetchAll(
            "SELECT rs.id AS rule_set_id, rs.effective_from, rs.effective_to, r.id AS rule_id
             FROM {$setsTable} rs
             INNER JOIN {$rulesTable} r ON r.rule_set_id = rs.id
             WHERE rs.brand_id = ? AND rs.scope_type = 'employee' AND rs.user_id = ?
               AND rs.status = 'active' AND r.status = 'active' AND r.rule_type = ?
               AND rs.effective_from <= ? AND (rs.effective_to IS NULL OR rs.effective_to >= ?)",
            array($brandId, $userId, $ruleType, $effectiveFrom, $effectiveFrom)
        );
        foreach ($rows as $row) {
            $existing = $this->getRuleSetById($brandId, (int) $row['rule_set_id']);
            if (empty($existing)) {
                continue;
            }
            $closeTo = date('Y-m-d', strtotime($effectiveFrom . ' -1 day'));
            if ($closeTo >= (string) ($existing['effective_from'] ?? $closeTo)) {
                $existing['effective_to'] = $closeTo;
                $existing['status'] = 'active';
                $this->saveRuleSet($brandId, $existing, $actorId);
            } else {
                $this->changeRuleSetStatus($brandId, (int) $row['rule_set_id'], 'inactive', $actorId);
            }
        }
    }

    /** @return array<string,mixed> */
    private function bulkProcess($brandId, array $payload, int $actorId, bool $previewOnly): array
    {
        $ids = array();
        foreach ((array) ($payload['user_ids'] ?? array()) as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);
        $result = array(
            'preview' => $previewOnly,
            'selected' => count($ids),
            'eligible' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'skipped' => 0,
            'failed' => 0,
            'rows' => array(),
        );
        $fields = is_array($payload['fields'] ?? null) ? $payload['fields'] : $payload;
        foreach ($ids as $userId) {
            if (!$this->employeeBelongsToBrand($brandId, $userId)) {
                $result['skipped']++;
                $result['rows'][] = array('user_id' => $userId, 'status' => 'skipped', 'reason' => 'unauthorized');
                continue;
            }
            $result['eligible']++;
            $save = array('user_id' => $userId);
            $keep = static function ($key) use ($fields): bool {
                return !array_key_exists($key, $fields) || $fields[$key] === '' || $fields[$key] === null || $fields[$key] === 'keep_existing';
            };
            if (!$keep('attendance_mode')) {
                $save['attendance_mode'] = $fields['attendance_mode'];
            }
            if (!$keep('preset_id')) {
                $save['preset_id'] = (int) $fields['preset_id'];
            }
            foreach (array('evidence_enabled', 'location_required', 'check_in_photo_required', 'check_out_photo_required', 'requires_manager_review', 'multiple_sessions', 'allow_remote_without_request', 'maximum_accuracy_meters') as $flag) {
                if (!$keep($flag)) {
                    $save[$flag] = $fields[$flag];
                }
            }
            if (!$keep('shift_id')) {
                if (($fields['shift_id'] ?? '') === 'inherit') {
                    $save['inherit_shift'] = 1;
                } else {
                    $save['inherit_shift'] = 0;
                    $save['shift_id'] = (int) $fields['shift_id'];
                }
            }
            if (!$keep('policy_rule_id')) {
                if (($fields['policy_rule_id'] ?? '') === 'inherit') {
                    $save['inherit_policy'] = 1;
                } else {
                    $save['inherit_policy'] = 0;
                    $save['policy_rule_id'] = (int) $fields['policy_rule_id'];
                }
            }
            if (!$keep('weekly_off_rule_id')) {
                if (($fields['weekly_off_rule_id'] ?? '') === 'inherit') {
                    $save['inherit_weekly_off'] = 1;
                } else {
                    $save['inherit_weekly_off'] = 0;
                    $save['weekly_off_rule_id'] = (int) $fields['weekly_off_rule_id'];
                }
            }
            if (!$keep('effective_from')) {
                $save['effective_from'] = $fields['effective_from'];
            } else {
                $save['effective_from'] = date('Y-m-d');
            }
            if (!$keep('effective_to')) {
                $save['effective_to'] = $fields['effective_to'];
            }
            if (!$keep('notes') || !$keep('change_reason')) {
                $save['notes'] = $fields['notes'] ?? $fields['change_reason'] ?? '';
            }

            $meaningful = array_diff(array_keys($save), array('user_id', 'effective_from', 'effective_to', 'notes'));
            if ($meaningful === array()) {
                $result['unchanged']++;
                $result['rows'][] = array('user_id' => $userId, 'status' => 'unchanged');
                continue;
            }
            if ($previewOnly) {
                $result['updated']++;
                $result['rows'][] = array('user_id' => $userId, 'status' => 'will_update', 'fields' => array_values($meaningful));
                continue;
            }
            try {
                $this->saveEmployeeConfiguration($brandId, $save, $actorId);
                $result['updated']++;
                $result['rows'][] = array('user_id' => $userId, 'status' => 'updated', 'fields' => array_values($meaningful));
            } catch (\Throwable $e) {
                $result['failed']++;
                $result['rows'][] = array('user_id' => $userId, 'status' => 'failed', 'reason' => $e->getMessage());
            }
        }
        return $result;
    }

    /** @return array<string,int> */
    private function emptySummary(): array
    {
        return array(
            'total' => 0,
            'office' => 0,
            'field' => 0,
            'remote' => 0,
            'hybrid' => 0,
            'needs_configuration' => 0,
        );
    }

    private function normalizeMode($mode): string
    {
        $mode = strtolower(trim((string) $mode));
        if (in_array($mode, array('wfh', 'work_from_home', 'work-from-home'), true)) {
            return 'remote';
        }
        if (in_array($mode, array('office', 'field', 'remote', 'hybrid'), true)) {
            return $mode;
        }
        return 'office';
    }

    private function modeFromProfileType(string $type): string
    {
        $type = strtolower(trim($type));
        if (in_array($type, array('field_work', 'field', 'mobile', 'out_of_office'), true)) {
            return 'field';
        }
        if (in_array($type, array('remote', 'work_from_home', 'wfh'), true)) {
            return 'remote';
        }
        if (in_array($type, array('hybrid', 'flexible'), true)) {
            return 'hybrid';
        }
        return 'office';
    }

    private function profileTypeForMode(string $mode): string
    {
        if ($mode === 'field') {
            return 'field_work';
        }
        if ($mode === 'remote') {
            return 'remote';
        }
        if ($mode === 'hybrid') {
            return 'hybrid';
        }
        return 'regular';
    }

    private function modeLabel(string $mode): string
    {
        if ($mode === 'field') {
            return 'Field';
        }
        if ($mode === 'remote') {
            return 'Work From Home';
        }
        if ($mode === 'hybrid') {
            return 'Hybrid';
        }
        return 'Office';
    }

    private function historyTiming(string $from, string $to): string
    {
        $today = date('Y-m-d');
        if ($from > $today) {
            return 'future';
        }
        if ($to !== '' && $to < $today) {
            return 'historical';
        }
        return 'current';
    }

    private function presetsTableExists(): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
            array(self::PRESETS_TABLE)
        );
        return ((int) ($row['n'] ?? 0)) > 0;
    }

    /** @return array<string,mixed> */
    private function getPresetById($brandId, int $id): array
    {
        if (!$this->presetsTableExists() || $id <= 0) {
            return array();
        }
        return $this->fetchOne(
            'SELECT * FROM ' . self::PRESETS_TABLE . ' WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $id)
        );
    }

    /** @return array<string,mixed> */
    private function normalizePresetConfig(array $payload): array
    {
        return array(
            'v2_evidence_enabled' => !empty($payload['evidence_enabled']) || !empty($payload['v2_evidence_enabled']) ? 1 : 0,
            'v2_location_required' => !empty($payload['location_required']) || !empty($payload['v2_location_required']) || !empty($payload['gps']) ? 1 : 0,
            'v2_check_in_photo' => !empty($payload['check_in_photo_required']) || !empty($payload['v2_check_in_photo']) || !empty($payload['photo_in']) ? 1 : 0,
            'v2_check_out_photo' => !empty($payload['check_out_photo_required']) || !empty($payload['v2_check_out_photo']) || !empty($payload['photo_out']) ? 1 : 0,
            'v2_maximum_accuracy_meters' => max(20, min(1000, (int) ($payload['maximum_accuracy_meters'] ?? $payload['v2_maximum_accuracy_meters'] ?? $payload['accuracy'] ?? 150))),
            'v2_multiple_sessions' => !empty($payload['multiple_sessions']) || !empty($payload['v2_multiple_sessions']) || !empty($payload['multi_sessions']) ? 1 : 0,
            'requires_manager_review' => !empty($payload['requires_manager_review']) || !empty($payload['review']) ? 1 : 0,
            'allow_remote_without_request' => !empty($payload['allow_remote_without_request']) || !empty($payload['remote']) ? 1 : 0,
        );
    }

    /** @return array<string,mixed> */
    private function presetConfigToPayload(array $preset): array
    {
        $config = $this->decodeJson($preset['config_json'] ?? '{}');
        if (isset($preset['config']) && is_array($preset['config'])) {
            $config = $preset['config'];
        }
        return array(
            'evidence_enabled' => !empty($config['v2_evidence_enabled']),
            'location_required' => !empty($config['v2_location_required']),
            'check_in_photo_required' => !empty($config['v2_check_in_photo']),
            'check_out_photo_required' => !empty($config['v2_check_out_photo']),
            'maximum_accuracy_meters' => (int) ($config['v2_maximum_accuracy_meters'] ?? 150),
            'multiple_sessions' => !empty($config['v2_multiple_sessions']),
            'requires_manager_review' => !empty($config['requires_manager_review']),
            'allow_remote_without_request' => !empty($config['allow_remote_without_request']),
        );
    }
}
