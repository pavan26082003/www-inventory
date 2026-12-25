<?php

namespace App\Models\Sales;

class SalesTypesService
{
    public function bootstrap(array $context = array()): array
    {
        return array(
            'types' => array(
                array('id' => 'all', 'code' => 'all', 'name' => 'All Sales'),
                array('id' => 'enterprise', 'code' => 'enterprise', 'name' => 'Enterprise'),
                array('id' => 'midmarket', 'code' => 'midmarket', 'name' => 'Mid-market'),
                array('id' => 'smb', 'code' => 'smb', 'name' => 'SMB'),
            ),
            'selected' => $context['sales_type'] ?? 'all',
        );
    }

    public function dashboardFor($typeId, array $context = array()): array
    {
        return array(
            'sales_type' => $typeId,
            'kpis' => SalesDemoCatalog::kpis(),
            'pipeline' => SalesDemoCatalog::pipeline(),
        );
    }

    public function listSettings(array $context = array()): array
    {
        return $this->bootstrap($context);
    }

    public function saveEnabled($map, array $context = array()): array
    {
        return array('enabled' => $map);
    }

    public function saveUserAccess($userId, array $types, array $context = array()): array
    {
        return array('user_id' => (int) $userId, 'types' => $types);
    }
}
