<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use App\Services\HRMS\Authorization\FactorApiV1Client;

/** Read-only projection of Factor-owned scopes; no HRMS SQL against Factor. */
final class AttendanceExternalOrganizationCatalog
{
    private $labels = array();

    /** null grants are used only after an explicit trusted platform mode check. */
    public function scopes(?string $brandFilter = null, ?array $grants = null): array
    {
        $brands = array();
        $total = 0;
        foreach ((new FactorApiV1Client())->attendanceScope($brandFilter) as $row) {
            $brand = (string) $row['brand_id'];
            $branch = (string) $row['branch_id'];
            if ($grants !== null && (!isset($grants[$brand]) || !in_array($branch, $grants[$brand], true))) {
                continue;
            }
            if (empty($row['subscribed'])) {
                continue;
            }
            $label = $this->rowLabels($row);
            $this->labels[$brand . '|' . $branch] = $label;
            if (!isset($brands[$brand])) {
                $brands[$brand] = array('brand_id' => $brand, 'brand_name' => $label['brand_name'], 'branch_count' => 0, 'branches' => array());
            }
            $brands[$brand]['branches'][] = array('branch_id' => $branch, 'branch_name' => $label['branch_name'], 'branch_code' => (string) ($row['branch_code'] ?? ''));
            $brands[$brand]['branch_count']++;
            $total++;
        }
        return array('brands' => array_values($brands), 'total_brands' => count($brands), 'total_branches' => $total);
    }

    /** Label lookup never authorizes an API operation. Authorization is in the guard. */
    public function labels(string $brandId, string $branchId): array
    {
        $key = $brandId . '|' . $branchId;
        if (!isset($this->labels[$key])) {
            $fallback = array('brand_id' => $brandId, 'brand_name' => $brandId, 'branch_id' => $branchId, 'branch_name' => $branchId);
            try {
                $rows = (new FactorApiV1Client())->attendanceScope($brandId, $branchId);
                $this->labels[$key] = count($rows) === 1 ? $this->rowLabels($rows[0]) : $fallback;
            } catch (\Throwable $e) {
                log_message('error', 'External attendance labels unavailable: ' . get_class($e));
                $this->labels[$key] = $fallback;
            }
        }
        return $this->labels[$key];
    }

    private function rowLabels(array $row): array
    {
        $brand = (string) $row['brand_id'];
        $branch = (string) $row['branch_id'];
        $brandName = trim((string) ($row['brand_name'] ?? ''));
        $branchName = trim((string) ($row['branch_name'] ?? ''));
        $code = trim((string) ($row['branch_code'] ?? ''));
        return array('brand_id' => $brand, 'brand_name' => $brandName !== '' ? $brandName : $brand,
            'branch_id' => $branch, 'branch_name' => $branchName !== '' ? $branchName : ($code !== '' ? $code : $branch));
    }
}
