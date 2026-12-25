<?php

namespace App\Services\finance;

use App\Services\ERP\FactorBranchId;
use App\Services\Factor\FactorAuthorizationService;

/**
 * Authorized Factor offices for the signed-in Finance actor.
 * Does not read finance_branches or demo Nexora rows.
 * PHP 7.4.33 compatible.
 */
class FinanceFactorBranchCatalog
{
    /**
     * @param mixed $factorUserId
     * @param mixed $factorBrandId
     * @return array<int,array<string,mixed>>
     */
    public function listForActor($factorUserId, $factorBrandId)
    {
        $factorUserId = (int) $factorUserId;
        $factorBrandId = strtoupper(trim((string) $factorBrandId));
        if ($factorUserId <= 0 || $factorBrandId === '' || !preg_match('/^BR[A-Z0-9]+$/', $factorBrandId)) {
            return array();
        }

        try {
            $listed = (new FactorAuthorizationService())->listAuthorizedBranches($factorUserId, $factorBrandId);
        } catch (\Throwable $e) {
            log_message('error', 'Finance Factor branch list failed: ' . $e->getMessage());
            return array();
        }
        if (empty($listed['ok'])) {
            return array();
        }

        $out = array();
        foreach ((array) ($listed['branches'] ?? array()) as $row) {
            $id = FactorBranchId::normalize($row['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $name = trim((string) ($row['branch_name'] ?? ''));
            if ($name === '') {
                $name = $id;
            }
            $out[] = array(
                'id' => $id,
                'branch_id' => $id,
                'name' => $name,
                'branch_name' => $name,
                'branch_code' => (string) ($row['branch_code'] ?? $id),
                'is_head_office' => (int) ($row['is_head_office'] ?? 0),
                'status' => 'active',
            );
        }
        return $out;
    }
}
