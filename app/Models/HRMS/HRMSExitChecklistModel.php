<?php

namespace App\Models\HRMS;

/**
 * HRMSExitChecklistModel — configurable exit clearance checklist requirements.
 *
 * Enterprise behavior:
 * - Brand-scoped HRMS access cutoff and final closure confirmation are locked.
 * - All other clearance tasks are custom and can be edited/deleted by HR.
 * - Legacy seeded defaults are converted to custom rows.
 */
class HRMSExitChecklistModel extends HRMSBaseModel
{
    protected const LOCKED_ITEM_KEYS = array('hrms_access_cutoff', 'exit_closure_confirmation');

    public function listRequirements($brandId, array $filters = array()): array
    {
        if (!$this->tableExists('hrms_exit_checklist_requirements')) {
            return $this->defaultRequirementRows($brandId);
        }

        $this->ensureDefaultRequirements($brandId);

        $sql = 'SELECT * FROM hrms_exit_checklist_requirements WHERE brand_id = ?';
        $params = array($brandId);

        if (isset($filters['is_active'])) {
            $sql .= ' AND is_active = ?';
            $params[] = (int) !empty($filters['is_active']);
        }

        $sql .= ' ORDER BY is_system DESC, sort_order ASC, id ASC';
        return $this->fetchAll($sql, $params);
    }

    public function saveRequirement($brandId, array $data): int
    {
        if (!$this->tableExists('hrms_exit_checklist_requirements')) {
            throw new \RuntimeException('Exit checklist requirements table is missing. Run the HRMS exit checklist migration on hrms_db.');
        }

        $this->ensureDefaultRequirements($brandId);

        $id = (int) ($data['id'] ?? 0);
        $existing = array();
        if ($id > 0) {
            $existing = $this->fetchOne(
                'SELECT * FROM hrms_exit_checklist_requirements WHERE id = ? AND brand_id = ? LIMIT 1',
                array($id, $brandId)
            );
            if (empty($existing)) {
                throw new \InvalidArgumentException('Checklist requirement was not found.');
            }
        }

        $itemKey = trim((string) ($data['item_key'] ?? ($existing['item_key'] ?? '')));
        $isLockedSystem = $this->isLockedItemKey($itemKey) && !empty($existing['is_system']);

        if ($id <= 0 && $this->isLockedItemKey($itemKey)) {
            throw new \InvalidArgumentException('This item key is reserved for the locked HRMS-only access workflow.');
        }

        if ($isLockedSystem) {
            if (isset($data['is_active']) && empty($data['is_active'])) {
                throw new \InvalidArgumentException('This system checklist item cannot be deactivated.');
            }
            if (isset($data['item_title']) && trim((string) $data['item_title']) !== (string) ($existing['item_title'] ?? '')) {
                throw new \InvalidArgumentException('The title of this system checklist item cannot be changed.');
            }
            if (isset($data['item_type']) && trim((string) $data['item_type']) !== (string) ($existing['item_type'] ?? '')) {
                throw new \InvalidArgumentException('The type of this system checklist item cannot be changed.');
            }
        }

        $now = date('Y-m-d H:i:s');
        $payload = array(
            'brand_id' => $brandId,
            'branch_id' => !empty($data['branch_id']) ? \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? '') : null,
            'department_id' => !empty($data['department_id']) ? (int) $data['department_id'] : null,
            'item_key' => $itemKey !== '' ? $itemKey : null,
            'item_title' => trim((string) ($data['item_title'] ?? ($existing['item_title'] ?? ''))),
            'item_type' => $this->pickItemType($data['item_type'] ?? ($existing['item_type'] ?? 'other')),
            'is_required' => !isset($data['is_required']) || !empty($data['is_required']) ? 1 : 0,
            'is_system' => $isLockedSystem ? 1 : 0,
            'sort_order' => (int) ($data['sort_order'] ?? ($existing['sort_order'] ?? 0)),
            'is_active' => !isset($data['is_active']) || !empty($data['is_active']) ? 1 : 0,
            'updated_at' => $now,
        );

        // Locked Exit safeguards are brand-wide, active and required by contract.
        // Do not allow a settings payload to scope them down or weaken closure controls.
        if ($isLockedSystem) {
            $payload['branch_id'] = null;
            $payload['department_id'] = null;
            $payload['is_required'] = 1;
            $payload['is_active'] = 1;
        }

        if ($payload['item_title'] === '') {
            throw new \InvalidArgumentException('Checklist item title is required.');
        }

        if ($id > 0) {
            $this->updateRows('hrms_exit_checklist_requirements', $payload, array('id' => $id, 'brand_id' => $brandId));
            return $id;
        }

        $payload['created_at'] = $now;
        return $this->insertRow('hrms_exit_checklist_requirements', $payload);
    }

    public function deleteRequirement($brandId, int $id): bool
    {
        if ($id <= 0 || !$this->tableExists('hrms_exit_checklist_requirements')) {
            return false;
        }

        $this->ensureDefaultRequirements($brandId);

        $row = $this->fetchOne(
            'SELECT * FROM hrms_exit_checklist_requirements WHERE id = ? AND brand_id = ? LIMIT 1',
            array($id, $brandId)
        );
        if (empty($row)) {
            throw new \InvalidArgumentException('Checklist requirement was not found.');
        }
        if (!empty($row['is_system']) && $this->isLockedItemKey($row['item_key'] ?? '')) {
            throw new \InvalidArgumentException('Locked HRMS access workflow items cannot be deleted.');
        }

        return $this->executeStatement(
            'DELETE FROM hrms_exit_checklist_requirements WHERE id = ? AND brand_id = ?',
            array($id, $brandId)
        );
    }

    public function ensureChecklistRows($brandId, int $exitId, array $record = array()): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $exitId <= 0 || !$this->tableExists('hrms_exit_checklist_items')) {
            return;
        }

        $requirements = $this->resolveForExit($brandId, $record);
        $existingRows = $this->fetchAll(
            'SELECT id, item_title, item_key FROM hrms_exit_checklist_items WHERE brand_id = ? AND exit_record_id = ?',
            array($brandId, $exitId)
        );

        $existingByTitle = array();
        $existingByKey = array();
        foreach ($existingRows as $row) {
            $existingByTitle[strtolower(trim((string) ($row['item_title'] ?? '')))] = true;
            $key = trim((string) ($row['item_key'] ?? ''));
            if ($key !== '') {
                $existingByKey[strtolower($key)] = true;
            }
        }

        $now = date('Y-m-d H:i:s');
        foreach ($requirements as $req) {
            $title = trim((string) ($req['item_title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $itemKey = trim((string) ($req['item_key'] ?? ''));
            $titleKey = strtolower($title);
            if (isset($existingByTitle[$titleKey])) {
                continue;
            }
            if ($itemKey !== '' && isset($existingByKey[strtolower($itemKey)])) {
                continue;
            }

            $itemData = array(
                'brand_id' => $brandId,
                'exit_record_id' => $exitId,
                'item_title' => $title,
                'item_type' => $this->pickItemType($req['item_type'] ?? 'other'),
                'item_key' => $itemKey !== '' ? $itemKey : null,
                'assigned_to_user_id' => null,
                'status' => 'pending',
                'due_date' => null,
                'completed_by_user_id' => null,
                'completed_at' => null,
                'notes' => null,
                'created_at' => $now,
                'updated_at' => $now,
            );
            if ($this->hasColumn('hrms_exit_checklist_items', 'assigned_department_id')) {
                $itemData['assigned_department_id'] = !empty($req['department_id']) ? (int) $req['department_id'] : null;
            }
            $this->insertRow('hrms_exit_checklist_items', $itemData);

            $existingByTitle[$titleKey] = true;
            if ($itemKey !== '') {
                $existingByKey[strtolower($itemKey)] = true;
            }
        }
    }

    protected function resolveForExit($brandId, array $record): array
    {
        if (!$this->tableExists('hrms_exit_checklist_requirements')) {
            return $this->defaultRequirementRows($brandId);
        }

        $this->ensureDefaultRequirements($brandId);

        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($record['branch_id'] ?? '');
        $departmentId = (int) ($record['department_id'] ?? 0);

        if ((\App\Services\HRMS\FactorOrganizationKey::id($branchId) === '' || $departmentId <= 0) && !empty($record['user_id'])) {
            $user = $this->fetchOne(
                'SELECT branch_id, department_id FROM hrms_users WHERE brand_id = ? AND id = ? LIMIT 1',
                array($brandId, (int) $record['user_id'])
            );
            if (\App\Services\HRMS\FactorOrganizationKey::id($branchId) === '') {
                $branchId = \App\Services\HRMS\FactorOrganizationKey::id($user['branch_id'] ?? '');
            }
            if ($departmentId <= 0) {
                $departmentId = (int) ($user['department_id'] ?? 0);
            }
        }

        $rows = $this->fetchAll(
            'SELECT * FROM hrms_exit_checklist_requirements
             WHERE brand_id = ? AND is_active = 1
               AND (branch_id IS NULL OR branch_id = 0 OR branch_id = ?)
               AND (department_id IS NULL OR department_id = 0 OR department_id = ?)
             ORDER BY is_system DESC, sort_order ASC, id ASC',
            array($brandId, $branchId, $departmentId)
        );

        return !empty($rows) ? $this->dedupeByItemKey($rows) : $this->defaultRequirementRows($brandId);
    }

    protected function ensureDefaultRequirements($brandId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_exit_checklist_requirements')) {
            return;
        }

        $this->normalizeLegacyDefaultRows($brandId);

        $now = date('Y-m-d H:i:s');
        foreach ($this->systemDefaultDefinitions() as $index => $item) {
            $existing = $this->fetchOne(
                'SELECT id FROM hrms_exit_checklist_requirements WHERE brand_id = ? AND item_key = ? LIMIT 1',
                array($brandId, $item['item_key'])
            );

            $payload = array(
                'branch_id' => null,
                'department_id' => null,
                'item_title' => $item['item_title'],
                'item_type' => $item['item_type'],
                'is_required' => 1,
                'is_system' => 1,
                'sort_order' => 900 + ($index * 10),
                'is_active' => 1,
                'updated_at' => $now,
            );

            if (!empty($existing)) {
                $this->updateRows('hrms_exit_checklist_requirements', $payload, array('id' => (int) $existing['id'], 'brand_id' => $brandId));
                continue;
            }

            $payload['brand_id'] = $brandId;
            $payload['item_key'] = $item['item_key'];
            $payload['created_at'] = $now;
            $this->insertRow('hrms_exit_checklist_requirements', $payload);
        }
    }

    protected function systemDefaultDefinitions(): array
    {
        return array(
            array('item_key' => 'hrms_access_cutoff', 'item_title' => 'Verify brand-scoped HRMS access cutoff', 'item_type' => 'system_access'),
            array('item_key' => 'exit_closure_confirmation', 'item_title' => 'Confirm final exit closure', 'item_type' => 'other'),
        );
    }

    protected function defaultRequirementRows($brandId): array
    {
        $rows = array();
        foreach ($this->systemDefaultDefinitions() as $index => $item) {
            $rows[] = array_merge($item, array(
                'id' => 0,
                'brand_id' => $brandId,
                'branch_id' => null,
                'department_id' => null,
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
            "UPDATE hrms_exit_checklist_requirements
             SET is_system = 0, updated_at = ?
             WHERE brand_id = ?
               AND is_system = 1
               AND (item_key IS NULL OR item_key NOT IN ('hrms_access_cutoff','exit_closure_confirmation'))",
            array(date('Y-m-d H:i:s'), $brandId)
        );
    }

    protected function dedupeByItemKey(array $rows): array
    {
        $seen = array();
        $out = array();
        foreach ($rows as $row) {
            $key = trim((string) ($row['item_key'] ?? ''));
            if ($key === '') {
                $key = 'title:' . strtolower(trim((string) ($row['item_title'] ?? '')));
            }
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $row;
        }
        return $out;
    }

    protected function isLockedItemKey($itemKey): bool
    {
        return in_array(trim((string) $itemKey), self::LOCKED_ITEM_KEYS, true);
    }

    protected function pickItemType($value): string
    {
        $value = strtolower(trim((string) $value));
        if ($value === 'general') {
            return 'other';
        }
        $allowed = array('handover', 'asset_return', 'document', 'attendance', 'leave', 'payroll', 'system_access', 'other');
        return in_array($value, $allowed, true) ? $value : 'other';
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
            array($table)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    private function hasColumn(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            array($table, $column)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }
}
