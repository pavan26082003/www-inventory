<?php

namespace App\Models\HRMS\Employees;

/**
 * Persistence for hrms_positions.
 * PHP 7.4 compatible.
 */
class PositionModel extends EmployeeBaseModel
{
    public const TABLE = 'hrms_positions';

    public static function allowedStatuses(): array
    {
        return array('active', 'frozen', 'inactive', 'abolished');
    }

    public function tableReady(): bool
    {
        return $this->hasTable(self::TABLE);
    }

    /**
     * @param array $filters
     * @return array
     */
    public function listPositions($brandId, array $filters = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableReady()) {
            return array();
        }

        $where = array('p.brand_id = ?');
        $binds = array($brandId);
        if (!empty($filters['status'])) {
            $where[] = 'p.status = ?';
            $binds[] = (string) $filters['status'];
        }
        if (!empty($filters['org_unit_id'])) {
            $where[] = 'p.org_unit_id = ?';
            $binds[] = (int) $filters['org_unit_id'];
        }
        if (!empty($filters['q'])) {
            $q = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(p.position_name LIKE ? OR p.position_code LIKE ? OR p.description LIKE ?)';
            $binds[] = $q;
            $binds[] = $q;
            $binds[] = $q;
        }

        return $this->fetchAll(
            'SELECT p.*,
                    ou.name AS org_unit_name, ou.code AS org_unit_code,
                    d.designation_name, d.designation_code,
                    b.branch_name,
                    rp.position_name AS reports_to_name, rp.position_code AS reports_to_code
             FROM ' . self::TABLE . ' p
             LEFT JOIN hrms_org_units ou ON ou.id = p.org_unit_id AND ou.brand_id = p.brand_id
             LEFT JOIN hrms_designations d ON d.id = p.designation_id AND d.brand_id = p.brand_id
             LEFT JOIN ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches b ON b.id = p.branch_id AND b.brand_id = p.brand_id
             LEFT JOIN ' . self::TABLE . ' rp ON rp.id = p.reports_to_position_id AND rp.brand_id = p.brand_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY p.position_name ASC, p.id ASC',
            $binds
        );
    }

    public function getPosition($brandId, int $positionId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $positionId = (int) $positionId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $positionId <= 0 || !$this->tableReady()) {
            return array();
        }
        $rows = $this->listPositions($brandId, array());
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) === $positionId) {
                return $row;
            }
        }
        return $this->fetchOne(
            'SELECT * FROM ' . self::TABLE . ' WHERE id = ? AND brand_id = ? LIMIT 1',
            array($positionId, $brandId)
        );
    }

    public function findByCode($brandId, string $code): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || trim($code) === '' || !$this->tableReady()) {
            return array();
        }
        return $this->fetchOne(
            'SELECT * FROM ' . self::TABLE . ' WHERE brand_id = ? AND position_code = ? LIMIT 1',
            array($brandId, trim($code))
        );
    }

    public function codeExists($brandId, string $code, int $excludeId = 0): bool
    {
        $row = $this->findByCode($brandId, $code);
        if (empty($row['id'])) {
            return false;
        }
        return $excludeId <= 0 || (int) $row['id'] !== $excludeId;
    }

    /**
     * @param array $data
     */
    public function insertPosition(array $data): int
    {
        if (!$this->tableReady()) {
            return 0;
        }
        return (int) $this->insertRow(self::TABLE, $data);
    }

    /**
     * @param array $data
     */
    public function updatePosition($brandId, int $positionId, array $data): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $positionId <= 0 || empty($data) || !$this->tableReady()) {
            return false;
        }
        return $this->updateRows(self::TABLE, $data, array('id' => $positionId, 'brand_id' => $brandId));
    }

    /**
     * @return int[]
     */
    public function reportingAncestorIds($brandId, int $positionId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $positionId = (int) $positionId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $positionId <= 0 || !$this->tableReady()) {
            return array();
        }
        $map = array();
        foreach ($this->fetchAll('SELECT id, reports_to_position_id FROM ' . self::TABLE . ' WHERE brand_id = ?', array($brandId)) as $row) {
            $map[(int) $row['id']] = $row['reports_to_position_id'] !== null ? (int) $row['reports_to_position_id'] : 0;
        }
        $out = array();
        $cur = $positionId;
        $guard = 0;
        while ($cur > 0 && isset($map[$cur]) && $guard < 500) {
            $out[] = $cur;
            $cur = (int) $map[$cur];
            $guard++;
        }
        return $out;
    }

    public function deleteByCodePrefix($brandId, string $prefix): int
    {
        // Used by tests only after assignments/seats cleaned.
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $prefix = trim($prefix);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $prefix === '' || !$this->tableReady()) {
            return 0;
        }
        $rows = $this->fetchAll(
            'SELECT id FROM ' . self::TABLE . ' WHERE brand_id = ? AND position_code LIKE ?',
            array($brandId, $prefix . '%')
        );
        $n = 0;
        foreach ($rows as $row) {
            if ($this->executeStatement('DELETE FROM ' . self::TABLE . ' WHERE id = ? AND brand_id = ? LIMIT 1', array((int) $row['id'], $brandId))) {
                $n++;
            }
        }
        return $n;
    }

    public function clearBootstrapReviews($brandId): void
    {
        if (!$this->hasTable('hrms_position_bootstrap_reviews')) {
            return;
        }
        $this->executeStatement('DELETE FROM hrms_position_bootstrap_reviews WHERE brand_id = ?', array(\App\Services\HRMS\FactorOrganizationKey::id($brandId)));
    }

    /**
     * @param array $data
     */
    public function insertBootstrapReview(array $data): int
    {
        if (!$this->hasTable('hrms_position_bootstrap_reviews')) {
            return 0;
        }
        return (int) $this->insertRow('hrms_position_bootstrap_reviews', $data);
    }

    /**
     * @return array
     */
    public function listBootstrapReviews($brandId, int $limit = 500): array
    {
        if (!$this->hasTable('hrms_position_bootstrap_reviews')) {
            return array();
        }
        return $this->fetchAll(
            'SELECT * FROM hrms_position_bootstrap_reviews WHERE brand_id = ? ORDER BY id DESC LIMIT ' . max(1, (int) $limit),
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId))
        );
    }
}
