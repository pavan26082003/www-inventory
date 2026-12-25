<?php

namespace App\Models\HRMS;

/**
 * HRMSOnboardingChecklistModel — onboarding task template requirements (hrms_db).
 *
 * Enterprise behavior:
 * - Only the eFactor / employee-creation workflow steps stay locked as system tasks.
 * - All other checklist items are brand-configurable custom requirements.
 * - Legacy seeded defaults are converted to custom rows so HR can edit/delete them.
 */
class HRMSOnboardingChecklistModel extends HRMSBaseModel
{
    protected const LOCKED_TASK_KEYS = array('efactor_register', 'efactor_verify', 'create_employee');

    public function listRequirements($brandId, array $filters = array()): array
    {
        if (!$this->tableExists('hrms_onboarding_task_requirements')) {
            return $this->defaultRequirementRows($brandId);
        }

        $this->ensureDefaultRequirements($brandId);

        $sql = 'SELECT * FROM hrms_onboarding_task_requirements WHERE brand_id = ?';
        $params = array($brandId);

        if (isset($filters['is_active'])) {
            $sql .= ' AND is_active = ?';
            $params[] = (int) !empty($filters['is_active']);
        }

        $sql .= ' ORDER BY is_system DESC, sort_order ASC, id ASC';
        return $this->fetchAll($sql, $params);
    }

    public function resolveForOnboarding(array $record): array
    {
        if (!$this->tableExists('hrms_onboarding_task_requirements')) {
            return $this->defaultRequirementRows(\App\Services\HRMS\FactorOrganizationKey::id($record['brand_id'] ?? ''));
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($record['brand_id'] ?? '');
        $this->ensureDefaultRequirements($brandId);

        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($record['offered_branch_id'] ?? ($record['job_branch_id'] ?? ''));
        $departmentId = (int) ($record['offered_department_id'] ?? ($record['job_department_id'] ?? 0));
        $designationId = (int) ($record['offered_designation_id'] ?? ($record['job_designation_id'] ?? 0));
        $employmentType = trim((string) ($record['offer_employment_type'] ?? ''));

        $sql = 'SELECT * FROM hrms_onboarding_task_requirements
                WHERE brand_id = ? AND is_active = 1
                AND (branch_id IS NULL OR branch_id = 0 OR branch_id = ?)
                AND (department_id IS NULL OR department_id = 0 OR department_id = ?)
                AND (designation_id IS NULL OR designation_id = 0 OR designation_id = ?)
                AND (employment_type IS NULL OR employment_type = \'\' OR employment_type = ?)
                ORDER BY is_system DESC, sort_order ASC, id ASC';

        $rows = $this->fetchAll($sql, array($brandId, $branchId, $departmentId, $designationId, $employmentType));

        if (empty($rows)) {
            return $this->defaultRequirementRows($brandId);
        }

        return $this->dedupeByTaskKey($rows);
    }

    public function saveRequirement($brandId, array $data): int
    {
        if (!$this->tableExists('hrms_onboarding_task_requirements')) {
            throw new \RuntimeException('Onboarding task requirements table is missing. Run hrms_checklist_templates.sql on hrms_db.');
        }

        $this->ensureDefaultRequirements($brandId);

        $now = date('Y-m-d H:i:s');
        $id = (int) ($data['id'] ?? 0);
        $existing = array();

        if ($id > 0) {
            $existing = $this->fetchOne(
                'SELECT * FROM hrms_onboarding_task_requirements WHERE id = ? AND brand_id = ? LIMIT 1',
                array($id, $brandId)
            );
            if (empty($existing)) {
                throw new \InvalidArgumentException('Task requirement was not found.');
            }
        }

        $taskKey = trim((string) ($data['task_key'] ?? ($existing['task_key'] ?? '')));
        $isLockedSystem = $this->isLockedTaskKey($taskKey) && !empty($existing['is_system']);

        if ($id <= 0 && $this->isLockedTaskKey($taskKey)) {
            throw new \InvalidArgumentException('This task key is reserved for the locked eFactor workflow.');
        }

        if ($isLockedSystem) {
            if (isset($data['is_active']) && empty($data['is_active'])) {
                throw new \InvalidArgumentException('This system task cannot be deactivated.');
            }
            if (isset($data['task_title']) && trim((string) $data['task_title']) !== (string) ($existing['task_title'] ?? '')) {
                throw new \InvalidArgumentException('The title of this system task cannot be changed.');
            }
            if (isset($data['task_type']) && trim((string) $data['task_type']) !== (string) ($existing['task_type'] ?? '')) {
                throw new \InvalidArgumentException('The type of this system task cannot be changed.');
            }
        }

        $payload = array(
            'brand_id' => $brandId,
            'branch_id' => !empty($data['branch_id']) ? \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? '') : null,
            'department_id' => !empty($data['department_id']) ? (int) $data['department_id'] : null,
            'designation_id' => !empty($data['designation_id']) ? (int) $data['designation_id'] : null,
            'employment_type' => trim((string) ($data['employment_type'] ?? '')) ?: null,
            'task_key' => $taskKey !== '' ? $taskKey : null,
            'task_title' => trim((string) ($data['task_title'] ?? ($existing['task_title'] ?? ''))),
            'task_type' => $this->pickTaskType($data['task_type'] ?? ($existing['task_type'] ?? 'general')),
            'default_due_days' => max(0, (int) ($data['default_due_days'] ?? ($existing['default_due_days'] ?? 0))),
            'help_text' => array_key_exists('help_text', $data) ? $this->nullIfEmpty($data['help_text']) : ($existing['help_text'] ?? null),
            'is_required' => !isset($data['is_required']) || !empty($data['is_required']) ? 1 : 0,
            'is_system' => $isLockedSystem ? 1 : 0,
            'sort_order' => (int) ($data['sort_order'] ?? ($existing['sort_order'] ?? 0)),
            'is_active' => !isset($data['is_active']) || !empty($data['is_active']) ? 1 : 0,
            'updated_at' => $now,
        );

        if ($payload['task_title'] === '') {
            throw new \InvalidArgumentException('Task title is required.');
        }

        if ($id > 0) {
            $this->updateRows('hrms_onboarding_task_requirements', $payload, array('id' => $id, 'brand_id' => $brandId));
            return $id;
        }

        $payload['created_at'] = $now;
        return $this->insertRow('hrms_onboarding_task_requirements', $payload);
    }

    public function deleteRequirement($brandId, int $id): bool
    {
        if ($id <= 0 || !$this->tableExists('hrms_onboarding_task_requirements')) {
            return false;
        }

        $this->ensureDefaultRequirements($brandId);

        $row = $this->fetchOne(
            'SELECT * FROM hrms_onboarding_task_requirements WHERE id = ? AND brand_id = ? LIMIT 1',
            array($id, $brandId)
        );
        if (empty($row)) {
            throw new \InvalidArgumentException('Task requirement was not found.');
        }
        if (!empty($row['is_system']) && $this->isLockedTaskKey($row['task_key'] ?? '')) {
            throw new \InvalidArgumentException('Locked eFactor workflow tasks cannot be deleted.');
        }

        return $this->executeStatement(
            'DELETE FROM hrms_onboarding_task_requirements WHERE id = ? AND brand_id = ?',
            array($id, $brandId)
        );
    }

    public function ensureDefaultRequirements($brandId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_onboarding_task_requirements')) {
            return;
        }

        $this->normalizeLegacyDefaultRows($brandId);

        $now = date('Y-m-d H:i:s');
        foreach ($this->systemDefaultDefinitions() as $index => $task) {
            $existing = $this->fetchOne(
                'SELECT id FROM hrms_onboarding_task_requirements WHERE brand_id = ? AND task_key = ? LIMIT 1',
                array($brandId, $task['task_key'])
            );

            $payload = array(
                'branch_id' => null,
                'department_id' => null,
                'designation_id' => null,
                'employment_type' => null,
                'task_title' => $task['task_title'],
                'task_type' => $task['task_type'],
                'default_due_days' => (int) $task['default_due_days'],
                'help_text' => $task['help_text'],
                'is_required' => 1,
                'is_system' => 1,
                'sort_order' => 900 + ($index * 10),
                'is_active' => 1,
                'updated_at' => $now,
            );

            if (!empty($existing)) {
                $this->updateRows('hrms_onboarding_task_requirements', $payload, array('id' => (int) $existing['id'], 'brand_id' => $brandId));
                continue;
            }

            $payload['brand_id'] = $brandId;
            $payload['task_key'] = $task['task_key'];
            $payload['created_at'] = $now;
            $this->insertRow('hrms_onboarding_task_requirements', $payload);
        }
    }

    public function ensureTaskRows($brandId, int $onboardingId, array $record, int $actorUserId = 0): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $onboardingId <= 0) {
            return;
        }

        $requirements = $this->resolveForOnboarding($record);
        $existingRows = $this->fetchAll(
            'SELECT id, task_title, task_key FROM hrms_onboarding_tasks WHERE brand_id = ? AND onboarding_id = ?',
            array($brandId, $onboardingId)
        );

        $existingByTitle = array();
        $existingByKey = array();
        foreach ($existingRows as $row) {
            $existingByTitle[strtolower(trim((string) ($row['task_title'] ?? '')))] = true;
            $key = trim((string) ($row['task_key'] ?? ''));
            if ($key !== '') {
                $existingByKey[strtolower($key)] = true;
            }
        }

        $now = date('Y-m-d H:i:s');
        $baseDate = date('Y-m-d');
        $hasTaskKeyColumn = $this->hasColumn('hrms_onboarding_tasks', 'task_key');

        foreach ($requirements as $req) {
            $title = trim((string) ($req['task_title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $taskKey = trim((string) ($req['task_key'] ?? ''));
            $titleKey = strtolower($title);
            if (isset($existingByTitle[$titleKey])) {
                continue;
            }
            if ($taskKey !== '' && isset($existingByKey[strtolower($taskKey)])) {
                continue;
            }

            $dueDays = max(0, (int) ($req['default_due_days'] ?? 0));
            $insert = array(
                'brand_id' => $brandId,
                'onboarding_id' => $onboardingId,
                'task_title' => $title,
                'task_type' => $this->pickTaskType($req['task_type'] ?? 'general'),
                'status' => 'pending',
                'assigned_to_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'due_date' => date('Y-m-d', strtotime($baseDate . ' +' . $dueDays . ' days')),
                'notes' => $this->nullIfEmpty($req['help_text'] ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            );
            if ($hasTaskKeyColumn && $taskKey !== '') {
                $insert['task_key'] = $taskKey;
            }

            $this->insertRow('hrms_onboarding_tasks', $insert);
            $existingByTitle[$titleKey] = true;
            if ($taskKey !== '') {
                $existingByKey[strtolower($taskKey)] = true;
            }
        }
    }

    protected function systemDefaultDefinitions(): array
    {
        return array(
            array('task_key' => 'efactor_register', 'task_title' => 'Ask candidate to register in eFactor app', 'task_type' => 'account', 'default_due_days' => 0, 'help_text' => 'After HR checklist and files are ready, ask the candidate to register in eFactor using the same application email/mobile.'),
            array('task_key' => 'efactor_verify', 'task_title' => 'Verify eFactor registration and ERP identity', 'task_type' => 'account', 'default_due_days' => 0, 'help_text' => 'HR verifies the active eFactor account against the candidate email/mobile before employee creation.'),
            array('task_key' => 'create_employee', 'task_title' => 'Create HRMS employee and ERP user access', 'task_type' => 'account', 'default_due_days' => 0, 'help_text' => 'Convert the verified onboarding record into HRMS employee master and ERP user mapping.'),
        );
    }

    protected function defaultRequirementRows($brandId): array
    {
        $rows = array();
        foreach ($this->systemDefaultDefinitions() as $index => $task) {
            $rows[] = array_merge($task, array(
                'id' => 0,
                'brand_id' => $brandId,
                'is_required' => 1,
                'is_system' => 1,
                'is_active' => 1,
                'sort_order' => 900 + ($index * 10),
            ));
        }
        return $rows;
    }

    protected function normalizeLegacyDefaultRows($brandId): void
    {
        $this->executeStatement(
            "UPDATE hrms_onboarding_task_requirements
             SET is_system = 0, updated_at = ?
             WHERE brand_id = ?
               AND is_system = 1
               AND (task_key IS NULL OR task_key NOT IN ('efactor_register','efactor_verify','create_employee'))",
            array(date('Y-m-d H:i:s'), $brandId)
        );
    }

    protected function isLockedTaskKey($taskKey): bool
    {
        return in_array(trim((string) $taskKey), self::LOCKED_TASK_KEYS, true);
    }

    protected function dedupeByTaskKey(array $rows): array
    {
        $seen = array();
        $out = array();
        foreach ($rows as $row) {
            $key = trim((string) ($row['task_key'] ?? ''));
            if ($key === '') {
                $key = 'title:' . strtolower(trim((string) ($row['task_title'] ?? '')));
            }
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $row;
        }
        return $out;
    }

    protected function pickTaskType(string $value): string
    {
        $allowed = array('document', 'verification', 'salary', 'shift', 'asset', 'training', 'account', 'general', 'other');
        $value = strtolower(trim($value));
        return in_array($value, $allowed, true) ? $value : 'general';
    }

    protected function nullIfEmpty($value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    protected function hasColumn(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
            array($table, $column)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
            array($table)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }
}
