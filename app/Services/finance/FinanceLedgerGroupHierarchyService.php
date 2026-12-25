<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Resolves account_type / nature by walking finance_gl_account_groups parents.
 * Detects cycles and missing parents. PHP 7.4 compatible. Finance DB only.
 */
class FinanceLedgerGroupHierarchyService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    /**
     * @return array{success:bool,account_type:?string,group_id:int,path:array,message:string}
     */
    public function resolveAccountType(int $companyId, int $groupId = 0, string $groupName = ''): array
    {
        if (!$this->db->tableExists('finance_gl_account_groups')) {
            return array('success' => false, 'account_type' => null, 'group_id' => 0, 'path' => array(), 'message' => 'Ledger Groups table is missing.');
        }

        $group = null;
        if ($groupId > 0) {
            $group = $this->db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->where('id', $groupId)
                ->where('deleted_at', null)
                ->get(1)
                ->getRowArray();
        } elseif (trim($groupName) !== '') {
            $group = $this->db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->where('group_name', trim($groupName))
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
        }

        if (!is_array($group) || empty($group['id'])) {
            return array('success' => false, 'account_type' => null, 'group_id' => 0, 'path' => array(), 'message' => 'Ledger group not found.');
        }

        $path = array();
        $seen = array();
        $current = $group;
        $resolvedType = null;
        $maxDepth = 40;

        while (is_array($current) && !empty($current['id']) && $maxDepth-- > 0) {
            $id = (int) $current['id'];
            if (isset($seen[$id])) {
                return array('success' => false, 'account_type' => null, 'group_id' => (int) $group['id'], 'path' => $path, 'message' => 'Cyclic ledger group hierarchy detected.');
            }
            $seen[$id] = true;

            $type = strtolower(trim((string) ($current['account_type'] ?? '')));
            $nature = strtolower(trim((string) ($current['nature'] ?? '')));
            if ($nature !== '' && in_array($nature, array('asset', 'liability', 'equity', 'income', 'expense'), true)) {
                $type = $nature;
            }

            $path[] = array(
                'id' => $id,
                'group_name' => (string) ($current['group_name'] ?? ''),
                'account_type' => $type,
            );

            if ($type !== '' && in_array($type, array('asset', 'liability', 'equity', 'income', 'expense'), true)) {
                $resolvedType = $type;
            }

            $parentId = (int) ($current['parent_group_id'] ?? 0);
            $parentName = trim((string) ($current['parent_group'] ?? ''));
            if ($parentId <= 0 && $parentName === '') {
                break;
            }

            if ($parentId > 0) {
                $current = $this->db->table('finance_gl_account_groups')
                    ->where('company_id', $companyId)
                    ->where('id', $parentId)
                    ->where('deleted_at', null)
                    ->get(1)
                    ->getRowArray();
                if (!is_array($current)) {
                    return array('success' => false, 'account_type' => $resolvedType, 'group_id' => (int) $group['id'], 'path' => $path, 'message' => 'Missing parent group id #' . $parentId . '.');
                }
                continue;
            }

            $current = $this->db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->where('group_name', $parentName)
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
            if (!is_array($current)) {
                return array('success' => false, 'account_type' => $resolvedType, 'group_id' => (int) $group['id'], 'path' => $path, 'message' => 'Missing parent group: ' . $parentName);
            }
        }

        if ($resolvedType === null) {
            return array('success' => false, 'account_type' => null, 'group_id' => (int) $group['id'], 'path' => $path, 'message' => 'Unable to derive Account Type from ledger group hierarchy.');
        }

        // Prefer the nearest (leaf) typed group if present; otherwise walk used last non-empty.
        // Path is leaf→root; first typed entry in path is nearest.
        foreach ($path as $node) {
            $t = strtolower((string) ($node['account_type'] ?? ''));
            if (in_array($t, array('asset', 'liability', 'equity', 'income', 'expense'), true)) {
                $resolvedType = $t;
                break;
            }
        }

        return array(
            'success' => true,
            'account_type' => $resolvedType,
            'group_id' => (int) $group['id'],
            'path' => $path,
            'message' => 'Account type derived from ledger group hierarchy.',
        );
    }

    public function assertCompatibleAccountType(int $companyId, int $groupId, string $groupName, string $accountType): array
    {
        $resolved = $this->resolveAccountType($companyId, $groupId, $groupName);
        if (empty($resolved['success'])) {
            return $resolved;
        }
        $want = strtolower(trim($accountType));
        $got = strtolower((string) $resolved['account_type']);
        if ($want !== '' && $want !== $got) {
            return array(
                'success' => false,
                'account_type' => $got,
                'group_id' => (int) $resolved['group_id'],
                'path' => $resolved['path'],
                'message' => 'Account Type "' . $want . '" contradicts Ledger Group hierarchy (derived: "' . $got . '").',
            );
        }
        return $resolved;
    }
}
