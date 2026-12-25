<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\EmployeeBaseModel;

/**
 * Multi-branch employment assignments.
 *
 * Primary lives on hrms_users.branch_id (+ factor_branch_id mirror).
 * Additional memberships live only in hrms_employee_branch_assignments.
 * Additional assignments do not grant ERP permissions.
 *
 * Active uniqueness (MySQL 5.7-safe): nullable active_scope_key / active_primary_key
 * with UNIQUE indexes (multiple NULLs allowed for inactive history).
 *
 * PHP 7.4 compatible.
 */
class EmployeeBranchAssignmentService
{
    public const TABLE = 'hrms_employee_branch_assignments';

    /** @var EmployeeBaseModel */
    protected $base;

    /** When true, caller already owns the DB transaction (do not begin/commit). */
    protected $externalTransaction = false;

    public function __construct(?EmployeeBaseModel $base = null)
    {
        $this->base = $base !== null ? $base : new EmployeeBaseModel();
    }

    /**
     * Bind this service to an outer transaction on the shared connection.
     */
    public function shareConnectionTransaction(): self
    {
        $this->externalTransaction = true;
        return $this;
    }

    public function tableReady(): bool
    {
        return $this->base->hasTable(self::TABLE);
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function listActive($brandId, int $employeeUserId, string $asOfDate = ''): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brandId === '' || $employeeUserId <= 0 || !$this->tableReady()) {
            return array();
        }
        $asOfDate = $this->normalizeDate($asOfDate);

        return $this->base->queryAll(
            'SELECT id, brand_id, employee_user_id, branch_id, assignment_type,
                    effective_from, effective_to, status, created_at, updated_at
             FROM ' . self::TABLE . '
             WHERE brand_id = ?
               AND employee_user_id = ?
               AND status = \'active\'
               AND effective_from <= ?
               AND (effective_to IS NULL OR effective_to >= ?)
             ORDER BY FIELD(assignment_type, \'primary\', \'additional\'), id ASC',
            array($brandId, $employeeUserId, $asOfDate, $asOfDate)
        );
    }

    /**
     * @return list<string>
     */
    public function activeBranchIds($brandId, int $employeeUserId, string $asOfDate = ''): array
    {
        $ids = array();
        foreach ($this->listActive($brandId, $employeeUserId, $asOfDate) as $row) {
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
            if ($branchId !== '') {
                $ids[$branchId] = $branchId;
            }
        }

        if (empty($ids)) {
            $primary = $this->primaryFromUser($brandId, $employeeUserId);
            if ($primary !== '') {
                $ids[$primary] = $primary;
            }
        }

        return array_values($ids);
    }

    /**
     * @return array<int, list<string>>
     */
    public function activeBranchIdsByEmployee($brandId, string $asOfDate = ''): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $map = array();
        if ($brandId === '' || !$this->tableReady()) {
            return $map;
        }
        $asOfDate = $this->normalizeDate($asOfDate);

        $rows = $this->base->queryAll(
            'SELECT employee_user_id, branch_id
             FROM ' . self::TABLE . '
             WHERE brand_id = ?
               AND status = \'active\'
               AND effective_from <= ?
               AND (effective_to IS NULL OR effective_to >= ?)',
            array($brandId, $asOfDate, $asOfDate)
        );

        foreach ($rows as $row) {
            $employeeId = (int) ($row['employee_user_id'] ?? 0);
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
            if ($employeeId <= 0 || $branchId === '') {
                continue;
            }
            if (!isset($map[$employeeId])) {
                $map[$employeeId] = array();
            }
            $map[$employeeId][$branchId] = $branchId;
        }

        foreach ($map as $employeeId => $branches) {
            $map[$employeeId] = array_values($branches);
        }

        return $map;
    }

    public function matchesBranchFilter($brandId, int $employeeUserId, $filterBranchId, ?array $preloadedIds = null): bool
    {
        $filterBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filterBranchId);
        if ($filterBranchId === '') {
            return true;
        }

        $ids = $preloadedIds;
        if ($ids === null) {
            $ids = $this->activeBranchIds($brandId, $employeeUserId);
        }

        return in_array($filterBranchId, $ids, true);
    }

    /**
     * Ensure exactly one active primary for the employee/branch and close others.
     *
     * @return array{ok:bool,message:string}
     */
    public function syncPrimary(
        $brandId,
        int $employeeUserId,
        $primaryBranchId,
        int $actorUserId = 0,
        string $effectiveFrom = ''
    ): array {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $primaryBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($primaryBranchId);
        if ($brandId === '' || $employeeUserId <= 0) {
            return array('ok' => false, 'message' => 'Brand and employee are required.');
        }
        if (!$this->tableReady()) {
            return array('ok' => true, 'message' => 'Assignment table not installed; skipped.');
        }
        if ($primaryBranchId === '') {
            return array('ok' => false, 'message' => 'Primary branch is required.');
        }

        $branchCheck = $this->assertBranchInBrand($brandId, $primaryBranchId);
        if (empty($branchCheck['ok'])) {
            return $branchCheck;
        }

        $effectiveFrom = $this->normalizeDate($effectiveFrom);
        $now = date('Y-m-d H:i:s');
        $ownsTransaction = false;

        try {
            $ownsTransaction = $this->beginOwnedTransaction();
            $this->lockEmployeeRow($brandId, $employeeUserId);

            $locked = $this->base->queryAll(
                'SELECT id, branch_id, assignment_type, status, effective_from, effective_to,
                        active_scope_key, active_primary_key
                 FROM ' . self::TABLE . '
                 WHERE brand_id = ?
                   AND employee_user_id = ?
                   AND status = \'active\'
                 FOR UPDATE',
                array($brandId, $employeeUserId)
            );

            $keptPrimaryId = 0;
            foreach ($locked as $row) {
                $rowId = (int) ($row['id'] ?? 0);
                $rowBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
                $rowType = (string) ($row['assignment_type'] ?? '');
                if ($rowId <= 0) {
                    continue;
                }
                if ($rowType === 'primary' && $rowBranch === $primaryBranchId) {
                    $keptPrimaryId = $rowId;
                    $this->base->executeStatementPublic(
                        'UPDATE ' . self::TABLE . '
                         SET active_scope_key = ?,
                             active_primary_key = ?,
                             effective_to = NULL,
                             updated_by_user_id = ?,
                             updated_at = ?
                         WHERE id = ?
                         LIMIT 1',
                        array(
                            $this->activeScopeKey($brandId, $employeeUserId, $primaryBranchId),
                            $this->activePrimaryKey($brandId, $employeeUserId),
                            $actorUserId,
                            $now,
                            $rowId,
                        )
                    );
                    continue;
                }
                // Close previous primary, or any active row on the new primary branch.
                if ($rowType === 'primary' || $rowBranch === $primaryBranchId) {
                    $this->inactivateRow($row, $effectiveFrom, $actorUserId, $now);
                }
            }

            if ($keptPrimaryId <= 0) {
                $insertId = $this->base->insertRowPublic(self::TABLE, array(
                    'brand_id' => $brandId,
                    'employee_user_id' => $employeeUserId,
                    'branch_id' => $primaryBranchId,
                    'assignment_type' => 'primary',
                    'effective_from' => $effectiveFrom,
                    'effective_to' => null,
                    'status' => 'active',
                    'active_scope_key' => $this->activeScopeKey($brandId, $employeeUserId, $primaryBranchId),
                    'active_primary_key' => $this->activePrimaryKey($brandId, $employeeUserId),
                    'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                    'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
                if ($insertId <= 0) {
                    throw new \RuntimeException('Unable to insert primary branch assignment.');
                }
            }

            $primaryCount = $this->base->queryOne(
                'SELECT COUNT(*) AS c FROM ' . self::TABLE . '
                 WHERE brand_id = ? AND employee_user_id = ?
                   AND status = \'active\' AND assignment_type = \'primary\'',
                array($brandId, $employeeUserId)
            );
            if ((int) ($primaryCount['c'] ?? 0) !== 1) {
                throw new \RuntimeException('Exactly one active primary branch assignment is required.');
            }

            $this->commitOwnedTransaction($ownsTransaction);
        } catch (\Throwable $e) {
            $this->rollbackOwnedTransaction($ownsTransaction);
            return array('ok' => false, 'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Primary branch assignment failed.');
        }

        return array('ok' => true, 'message' => 'Primary branch assignment synced.');
    }

    /**
     * @param list<string>|mixed $additionalBranchIds
     * @return array{ok:bool,message:string,additional_branch_ids?:list<string>}
     */
    public function syncAdditional(
        $brandId,
        int $employeeUserId,
        $additionalBranchIds,
        int $actorUserId = 0,
        string $effectiveFrom = '',
        string $primaryOverride = ''
    ): array {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brandId === '' || $employeeUserId <= 0) {
            return array('ok' => false, 'message' => 'Brand and employee are required.');
        }
        if (!$this->tableReady()) {
            return array('ok' => true, 'message' => 'Assignment table not installed; skipped.');
        }

        $primary = \App\Services\HRMS\Authorization\FactorBranchId::normalize($primaryOverride);
        if ($primary === '') {
            $primary = $this->primaryFromUser($brandId, $employeeUserId);
        }
        $desired = $this->normalizeBranchList($additionalBranchIds);
        foreach ($desired as $index => $branchId) {
            if ($branchId === $primary) {
                unset($desired[$index]);
                continue;
            }
            $check = $this->assertBranchInBrand($brandId, $branchId);
            if (empty($check['ok'])) {
                return $check;
            }
        }
        $desired = array_values($desired);
        $effectiveFrom = $this->normalizeDate($effectiveFrom);
        $now = date('Y-m-d H:i:s');
        $ownsTransaction = false;

        try {
            $ownsTransaction = $this->beginOwnedTransaction();
            $this->lockEmployeeRow($brandId, $employeeUserId);

            $locked = $this->base->queryAll(
                'SELECT id, branch_id, assignment_type, status, effective_from, effective_to
                 FROM ' . self::TABLE . '
                 WHERE brand_id = ?
                   AND employee_user_id = ?
                   AND status = \'active\'
                 FOR UPDATE',
                array($brandId, $employeeUserId)
            );

            $activeAdditional = array();
            foreach ($locked as $row) {
                if ((string) ($row['assignment_type'] ?? '') !== 'additional') {
                    continue;
                }
                $rowBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
                $rowId = (int) ($row['id'] ?? 0);
                if ($rowBranch === '' || $rowId <= 0) {
                    continue;
                }
                if (!in_array($rowBranch, $desired, true)) {
                    $this->inactivateRow($row, $effectiveFrom, $actorUserId, $now);
                    continue;
                }
                if (isset($activeAdditional[$rowBranch])) {
                    // Duplicate active additional for same branch — keep first, close rest.
                    $this->inactivateRow($row, $effectiveFrom, $actorUserId, $now);
                    continue;
                }
                $activeAdditional[$rowBranch] = $rowId;
                $this->base->executeStatementPublic(
                    'UPDATE ' . self::TABLE . '
                     SET active_scope_key = ?,
                         active_primary_key = NULL,
                         effective_to = NULL,
                         updated_by_user_id = ?,
                         updated_at = ?
                     WHERE id = ?
                     LIMIT 1',
                    array(
                        $this->activeScopeKey($brandId, $employeeUserId, $rowBranch),
                        $actorUserId,
                        $now,
                        $rowId,
                    )
                );
            }

            foreach ($desired as $branchId) {
                if (isset($activeAdditional[$branchId])) {
                    continue;
                }
                $insertId = $this->base->insertRowPublic(self::TABLE, array(
                    'brand_id' => $brandId,
                    'employee_user_id' => $employeeUserId,
                    'branch_id' => $branchId,
                    'assignment_type' => 'additional',
                    'effective_from' => $effectiveFrom,
                    'effective_to' => null,
                    'status' => 'active',
                    'active_scope_key' => $this->activeScopeKey($brandId, $employeeUserId, $branchId),
                    'active_primary_key' => null,
                    'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                    'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
                if ($insertId <= 0) {
                    throw new \RuntimeException('Unable to insert additional branch assignment for ' . $branchId . '.');
                }
            }

            $this->commitOwnedTransaction($ownsTransaction);
        } catch (\Throwable $e) {
            $this->rollbackOwnedTransaction($ownsTransaction);
            return array(
                'ok' => false,
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Additional branch assignment failed.',
            );
        }

        return array(
            'ok' => true,
            'message' => 'Additional branch assignments synced.',
            'additional_branch_ids' => $desired,
        );
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function transferPrimary(
        $brandId,
        int $employeeUserId,
        $newPrimaryBranchId,
        int $actorUserId = 0,
        string $effectiveFrom = '',
        bool $retainPreviousAsAdditional = true
    ): array {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $newPrimaryBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($newPrimaryBranchId);
        $previousPrimary = $this->primaryFromUser($brandId, $employeeUserId);
        $effectiveFrom = $this->normalizeDate($effectiveFrom);
        $ownsTransaction = false;
        $previousExternal = $this->externalTransaction;

        try {
            $ownsTransaction = $this->beginOwnedTransaction();
            // Nested syncPrimary/syncAdditional must not open/commit their own txn.
            $this->externalTransaction = true;

            $sync = $this->syncPrimary($brandId, $employeeUserId, $newPrimaryBranchId, $actorUserId, $effectiveFrom);
            if (empty($sync['ok'])) {
                throw new \RuntimeException((string) ($sync['message'] ?? 'Primary transfer failed.'));
            }

            $currentAdditional = array();
            foreach ($this->listActive($brandId, $employeeUserId, $effectiveFrom) as $row) {
                if ((string) ($row['assignment_type'] ?? '') !== 'additional') {
                    continue;
                }
                $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
                if ($branchId !== '' && $branchId !== $newPrimaryBranchId) {
                    $currentAdditional[] = $branchId;
                }
            }
            if ($retainPreviousAsAdditional
                && $previousPrimary !== ''
                && $previousPrimary !== $newPrimaryBranchId
                && !in_array($previousPrimary, $currentAdditional, true)
            ) {
                $currentAdditional[] = $previousPrimary;
            }

            $additional = $this->syncAdditional(
                $brandId,
                $employeeUserId,
                $currentAdditional,
                $actorUserId,
                $effectiveFrom,
                $newPrimaryBranchId
            );
            if (empty($additional['ok'])) {
                throw new \RuntimeException((string) ($additional['message'] ?? 'Unable to retain previous branch membership.'));
            }

            $this->externalTransaction = $previousExternal;
            $this->commitOwnedTransaction($ownsTransaction);

            return array('ok' => true, 'message' => 'Primary branch transfer applied.');
        } catch (\Throwable $e) {
            $this->externalTransaction = $previousExternal;
            $this->rollbackOwnedTransaction($ownsTransaction);
            return array('ok' => false, 'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Branch transfer failed.');
        }
    }

    /**
     * @param mixed $raw
     * @return list<string>
     */
    public function normalizeBranchList($raw): array
    {
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return array();
            }
            if ($trimmed[0] === '[') {
                $decoded = json_decode($trimmed, true);
                $raw = is_array($decoded) ? $decoded : preg_split('/[,\s]+/', $trimmed);
            } else {
                $raw = preg_split('/[,\s]+/', $trimmed);
            }
        }
        if (!is_array($raw)) {
            return array();
        }

        $out = array();
        foreach ($raw as $value) {
            if (is_array($value)) {
                $value = $value['branch_id'] ?? ($value['id'] ?? '');
            }
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($value);
            if ($branchId !== '') {
                $out[$branchId] = $branchId;
            }
        }

        return array_values($out);
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function assertBranchInBrand($brandId, $branchId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchId);
        if ($brandId === '' || $branchId === '') {
            return array('ok' => false, 'message' => 'Branch is required.');
        }

        $row = $this->base->queryOne(
            "SELECT id FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches
             WHERE id = ? AND brand_id = ? AND status = 'active'
             LIMIT 1",
            array($branchId, $brandId)
        );

        if (empty($row['id'])) {
            return array('ok' => false, 'message' => 'Selected branch is not an active Factor branch for this company.');
        }

        return array('ok' => true, 'message' => '');
    }

    private function primaryFromUser($brandId, int $employeeUserId): string
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brandId === '' || $employeeUserId <= 0) {
            return '';
        }

        $row = $this->base->queryOne(
            "SELECT branch_id, factor_branch_id
             FROM hrms_users
             WHERE id = ? AND brand_id = ? AND user_type = 'employee'
             LIMIT 1",
            array($employeeUserId, $brandId)
        );

        $primary = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
        if ($primary === '') {
            $primary = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['factor_branch_id'] ?? '');
        }

        return $primary;
    }

    private function normalizeDate(string $date): string
    {
        $date = trim($date);
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }

        return date('Y-m-d');
    }

    private function activeScopeKey($brandId, int $employeeUserId, $branchId): string
    {
        return $brandId . ':' . $employeeUserId . ':' . \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchId);
    }

    private function activePrimaryKey($brandId, int $employeeUserId): string
    {
        return $brandId . ':' . $employeeUserId;
    }

    /**
     * @param array<string,mixed> $row
     */
    private function inactivateRow(array $row, string $effectiveFrom, int $actorUserId, string $now): void
    {
        $rowId = (int) ($row['id'] ?? 0);
        if ($rowId <= 0) {
            return;
        }
        $rowFrom = $this->normalizeDate((string) ($row['effective_from'] ?? $effectiveFrom));
        $closeOn = date('Y-m-d', strtotime($effectiveFrom . ' -1 day'));
        // Never write effective_to before the row's own effective_from.
        if ($closeOn < $rowFrom) {
            $closeOn = $rowFrom;
        }

        $this->base->executeStatementPublic(
            'UPDATE ' . self::TABLE . '
             SET status = \'inactive\',
                 effective_to = ?,
                 active_scope_key = NULL,
                 active_primary_key = NULL,
                 updated_by_user_id = ?,
                 updated_at = ?
             WHERE id = ?
             LIMIT 1',
            array($closeOn, $actorUserId, $now, $rowId)
        );
    }

    private function lockEmployeeRow($brandId, int $employeeUserId): void
    {
        $this->base->queryOne(
            "SELECT id FROM hrms_users
             WHERE id = ? AND brand_id = ? AND user_type = 'employee'
             LIMIT 1
             FOR UPDATE",
            array($employeeUserId, $brandId)
        );
    }

    private function beginOwnedTransaction(): bool
    {
        if ($this->externalTransaction) {
            return false;
        }
        if (!$this->base->beginTransaction()) {
            throw new \RuntimeException('Unable to lock branch assignments.');
        }
        return true;
    }

    private function commitOwnedTransaction(bool $ownsTransaction): void
    {
        if ($ownsTransaction && !$this->base->commitTransaction()) {
            throw new \RuntimeException('Unable to commit branch assignment changes.');
        }
    }

    private function rollbackOwnedTransaction(bool $ownsTransaction): void
    {
        if (!$ownsTransaction) {
            return;
        }
        try {
            $this->base->rollbackTransaction();
        } catch (\Throwable $ignored) {
        }
    }
}
