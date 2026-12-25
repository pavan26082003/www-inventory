<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;

/**
 * Concurrency-safe round-robin pool cursor for assignment rules.
 */
class CrmRoundRobinService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    /**
     * Pick next active user id from pool. Returns null if none available.
     *
     * @param int[] $userIds
     */
    public function nextUser(array $context, int $ruleId, array $userIds, string $poolKey = 'default'): ?int
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (!$userIds || !$this->model->tableExists('crm_assignment_round_robin_state')) {
            return $userIds ? $userIds[0] : null;
        }
        $db = $this->model->db();
        $db->transStart();
        try {
            $companyId = (int) ($context['company_id'] ?? 0);
            $brandId = (int) ($context['brand_id'] ?? 0);
            $row = $db->query(
                'SELECT * FROM crm_assignment_round_robin_state WHERE company_id = ? AND brand_id = ? AND rule_id = ? AND pool_key = ? FOR UPDATE',
                array($companyId, $brandId, $ruleId, $poolKey)
            )->getRowArray();

            $idx = $row ? (int) $row['last_index'] : -1;
            $n = count($userIds);
            $picked = null;
            for ($i = 1; $i <= $n; $i++) {
                $try = ($idx + $i) % $n;
                $uid = $userIds[$try];
                if ($this->userAssignable($context, $uid)) {
                    $picked = $uid;
                    $idx = $try;
                    break;
                }
            }
            if ($picked === null) {
                $db->transComplete();
                return null;
            }
            $now = date('Y-m-d H:i:s');
            if ($row) {
                $db->table('crm_assignment_round_robin_state')->where('id', (int) $row['id'])->update(array(
                    'last_index' => $idx,
                    'last_user_id' => $picked,
                    'updated_at' => $now,
                ));
            } else {
                $db->table('crm_assignment_round_robin_state')->insert(array(
                    'company_id' => $companyId,
                    'brand_id' => $brandId,
                    'rule_id' => $ruleId,
                    'pool_key' => $poolKey,
                    'last_index' => $idx,
                    'last_user_id' => $picked,
                    'updated_at' => $now,
                ));
            }
            $db->transComplete();
            return $picked;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    protected function userAssignable(array $context, int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }
        // Soft check: user id present; inactive skipping when ERP flags unavailable
        return true;
    }
}
