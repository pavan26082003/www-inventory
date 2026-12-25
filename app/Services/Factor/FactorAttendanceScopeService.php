<?php

declare(strict_types=1);

namespace App\Services\Factor;

use RuntimeException;

/**
 * Internal Factor-owned, read-only organization/entitlement provider for trusted
 * attendance integrations. Not a public endpoint and not a user impersonation.
 * Caller must already authenticate the integration and authorize its grant mode.
 */
final class FactorAttendanceScopeService
{
    /** Active concrete branches only, with canonical brand ownership. */
    public function activePairs(?string $brand = null, ?string $branch = null): array
    {
        $db = FactorConnection::mysqli();
        $sql = "SELECT b.brand_id, b.name AS brand_name, h.id AS branch_id,
                       h.branch_name, h.branch_code
                  FROM brands b INNER JOIN branches h ON h.brand_id = b.brand_id
                 WHERE b.status = 'active' AND h.status = 'active'";
        if ($brand !== null) {
            $sql .= ' AND b.brand_id = ?';
        }
        if ($branch !== null) {
            if ($brand === null) {
                throw new RuntimeException('A branch lookup requires a brand.');
            }
            $sql .= ' AND h.id = ?';
        }
        $sql .= ' ORDER BY b.name ASC, h.is_head_office DESC, h.branch_name ASC';
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Factor attendance scope lookup unavailable.');
        }
        try {
            if ($branch !== null) {
                if (!$stmt->bind_param('ss', $brand, $branch)) {
                    throw new RuntimeException('Factor attendance scope lookup unavailable.');
                }
            } elseif ($brand !== null && !$stmt->bind_param('s', $brand)) {
                throw new RuntimeException('Factor attendance scope lookup unavailable.');
            }
            if (!$stmt->execute()) {
                throw new RuntimeException('Factor attendance scope lookup unavailable.');
            }
            $result = $stmt->get_result();
            if (!$result) {
                throw new RuntimeException('Factor attendance scope lookup unavailable.');
            }
            $rows = array();
            while ($row = $result->fetch_assoc()) {
                $brandId = (string) ($row['brand_id'] ?? '');
                $branchId = (string) ($row['branch_id'] ?? '');
                if (($brand !== null && $brandId !== $brand) || ($branch !== null && $branchId !== $branch)
                    || !preg_match('/^BR[A-Za-z0-9_-]+$/', $brandId)
                    || !preg_match('/^BH[A-Za-z0-9_-]+$/', $branchId)) {
                    continue;
                }
                $rows[] = $row;
            }
            return $rows;
        } finally {
            $stmt->close();
        }
    }

    public function subscribed(string $brand, string $branch): bool
    {
        // Reuse Factor's current subscription policy (including active trials
        // and branch overrides); never infer entitlement from HRMS employee rows.
        return (new FactorModuleAccessService())->subscribed($brand, $branch, 'hrms');
    }

    public function eligiblePair(string $brand, string $branch): ?array
    {
        $rows = $this->activePairs($brand, $branch);
        if (count($rows) !== 1 || !$this->subscribed($brand, $branch)) {
            return null;
        }
        return $rows[0];
    }
}
