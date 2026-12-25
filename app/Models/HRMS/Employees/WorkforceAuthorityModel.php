<?php

namespace App\Models\HRMS\Employees;

/**
 * Brand-scoped workforce authority source (legacy_headcount | positions).
 * Default when no row: legacy_headcount.
 * PHP 7.4 compatible.
 */
class WorkforceAuthorityModel extends EmployeeBaseModel
{
    public const TABLE = 'hrms_workforce_authority';
    public const SOURCE_LEGACY = 'legacy_headcount';
    public const SOURCE_POSITIONS = 'positions';

    public function tableReady(): bool
    {
        return $this->hasTable(self::TABLE);
    }

    public function getForBrand($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableReady()) {
            return $this->defaultRow($brandId);
        }
        $row = $this->fetchOne(
            'SELECT * FROM ' . self::TABLE . ' WHERE brand_id = ? LIMIT 1',
            array($brandId)
        );
        if (empty($row['brand_id'])) {
            return $this->defaultRow($brandId);
        }
        return $row;
    }

    public function getSource($brandId): string
    {
        $row = $this->getForBrand($brandId);
        $src = (string) ($row['authority_source'] ?? self::SOURCE_LEGACY);
        return $src === self::SOURCE_POSITIONS ? self::SOURCE_POSITIONS : self::SOURCE_LEGACY;
    }

    /**
     * @param array $data
     */
    public function upsert($brandId, array $data): bool
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableReady()) {
            return false;
        }
        $existing = $this->fetchOne(
            'SELECT brand_id FROM ' . self::TABLE . ' WHERE brand_id = ? LIMIT 1',
            array($brandId)
        );
        $now = date('Y-m-d H:i:s');
        if (!empty($existing['brand_id'])) {
            $data['updated_at'] = $now;
            return $this->updateRows(self::TABLE, $data, array('brand_id' => $brandId));
        }
        $data['brand_id'] = $brandId;
        if (!isset($data['created_at'])) {
            $data['created_at'] = $now;
        }
        return $this->insertRow(self::TABLE, $data) > 0 || true;
    }

    /**
     * @return array
     */
    protected function defaultRow($brandId): array
    {
        return array(
            'brand_id' => $brandId,
            'authority_source' => self::SOURCE_LEGACY,
            'activated_at' => null,
            'activated_by_user_id' => null,
            'activation_reason' => null,
            'rolled_back_at' => null,
            'rolled_back_by_user_id' => null,
            'rollback_reason' => null,
            'updated_by_user_id' => null,
            'is_default' => true,
        );
    }
}
