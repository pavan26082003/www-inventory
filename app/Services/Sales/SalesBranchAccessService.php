<?php

namespace App\Services\Sales;

use Config\Sales_Database;

/**
 * Local CRM branch grants for one Factor user inside one brand.
 * Factor remains the membership authority: a grant is kept only when
 * listAuthorizedBranches already includes that BH… for the brand.
 * PHP 7.4 compatible. Does not read or write Factor tables.
 */
class SalesBranchAccessService
{
    /**
     * @param array<int,array<string,mixed>> $factorBranches
     * @return array<int,array<string,mixed>>
     */
    public function effective($factorUserId, $brandId, array $factorBranches, $isBrandOwner)
    {
        $brandId = $this->brand($brandId);
        $allowed = $this->indexBranches($factorBranches);
        if ($brandId === '' || !$allowed) {
            return array();
        }
        if ($isBrandOwner) {
            return array_values($allowed);
        }
        $factorUserId = (int) $factorUserId;
        $wanted = array();
        if ($factorUserId > 0) {
            if ($this->hasAssignments($factorUserId, $brandId)) {
                foreach ($this->grantedIds($factorUserId, $brandId) as $branchId) {
                    $wanted[$branchId] = true;
                }
            } else {
                $primary = $this->primaryBranch($factorUserId, $brandId);
                if ($primary !== '') {
                    $wanted[$primary] = true;
                }
            }
        }
        $out = array();
        foreach ($wanted as $branchId => $unused) {
            if (isset($allowed[$branchId])) {
                $out[] = $allowed[$branchId];
            }
        }
        return $out;
    }

    /**
     * @return array<int,string>
     */
    public function grantedIds($factorUserId, $brandId)
    {
        $brandId = $this->brand($brandId);
        $factorUserId = (int) $factorUserId;
        if ($brandId === '' || $factorUserId <= 0) {
            return array();
        }
        $this->ensureTable();
        $db = Sales_Database::connect();
        $stmt = $db->prepare(
            "SELECT branch_id FROM sales_user_branch_access WHERE brand_id=? AND user_id=? AND status='active'"
        );
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('si', $brandId, $factorUserId);
        $stmt->execute();
        $result = $stmt->get_result();
        $ids = array();
        while ($result && ($row = $result->fetch_assoc())) {
            $id = $this->branch($row['branch_id'] ?? '');
            if ($id !== '') {
                $ids[$id] = $id;
            }
        }
        $stmt->close();
        return array_values($ids);
    }

    /**
     * True after Manage Access has stored a grant set, including a set that was fully revoked.
     */
    public function hasAssignments($factorUserId, $brandId)
    {
        $brandId = $this->brand($brandId);
        $factorUserId = (int) $factorUserId;
        if ($brandId === '' || $factorUserId <= 0) {
            return false;
        }
        $this->ensureTable();
        $db = Sales_Database::connect();
        $stmt = $db->prepare(
            "SELECT id FROM sales_user_branch_access WHERE brand_id=? AND user_id=? LIMIT 1"
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('si', $brandId, $factorUserId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return !empty($row['id']);
    }

    /**
     * Replace this brand's extra grants. Other brands are untouched.
     *
     * @param array<int,string> $branchIds
     * @param array<int,array<string,mixed>> $factorBranches branches Factor already authorized
     * @return array<string,mixed>
     */
    public function saveGrants(array $context, $factorUserId, array $branchIds, array $factorBranches)
    {
        $brandId = $this->brand($context['factor_brand_id'] ?? '');
        $factorUserId = (int) $factorUserId;
        if ($brandId === '' || $factorUserId <= 0) {
            return array('success' => false, 'message' => 'A verified Factor user and brand are required.');
        }
        $allowed = $this->indexBranches($factorBranches);
        $clean = array();
        foreach ($branchIds as $branchId) {
            $id = $this->branch($branchId);
            if ($id === '') {
                continue;
            }
            if (!isset($allowed[$id])) {
                return array(
                    'success' => false,
                    'message' => 'Factor has not authorized branch ' . $id . ' for this company. CRM cannot grant it.',
                );
            }
            $clean[$id] = $id;
        }
        $this->ensureTable();
        $db = Sales_Database::connect();
        $db->begin_transaction();
        $previous = $this->grantedIds($factorUserId, $brandId);
        $status = 'inactive';
        $clear = $db->prepare(
            "UPDATE sales_user_branch_access SET status=?, updated_at=NOW() WHERE brand_id=? AND user_id=? AND status='active'"
        );
        if (!$clear) {
            $db->rollback();
            return array('success' => false, 'message' => 'Branch access could not be updated.');
        }
        $clear->bind_param('ssi', $status, $brandId, $factorUserId);
        $clear->execute();
        $clear->close();
        $actorId = (int) ($context['user_id'] ?? 0);
        foreach ($clean as $branchId) {
            $active = 'active';
            $upsert = $db->prepare(
                "INSERT INTO sales_user_branch_access (brand_id, user_id, branch_id, status, granted_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE status='active', granted_by=VALUES(granted_by), updated_at=NOW()"
            );
            if (!$upsert) {
                $db->rollback();
                return array('success' => false, 'message' => 'Branch access could not be saved.');
            }
            $upsert->bind_param('sissi', $brandId, $factorUserId, $branchId, $active, $actorId);
            $upsert->execute();
            $upsert->close();
        }
        $db->commit();
        try {
            (new SalesAuditService())->log($context, 'branch_access', $factorUserId, 'save', $previous, array_values($clean));
        } catch (\Throwable $e) {
        }
        return array('success' => true, 'branch_ids' => array_values($clean), 'message' => 'Branch access saved for this company.');
    }

    /**
     * Activate Factor-confirmed branches and revoke only branches the owner removed.
     * Pending rows stay active so a later Factor grant is picked up without a new insert.
     *
     * @param array<int,string> $confirmIds
     * @param array<int,string> $revokeIds
     * @return array<string,mixed>
     */
    public function syncConfirmed(array $context, $factorUserId, array $confirmIds, array $revokeIds)
    {
        $brandId = $this->brand($context['factor_brand_id'] ?? '');
        $factorUserId = (int) $factorUserId;
        if ($brandId === '' || $factorUserId <= 0) {
            return array('success' => false, 'message' => 'A verified Factor user and brand are required.');
        }
        $confirm = array();
        foreach ($confirmIds as $branchId) {
            $id = $this->branch($branchId);
            if ($id !== '') {
                $confirm[$id] = $id;
            }
        }
        $revoke = array();
        foreach ($revokeIds as $branchId) {
            $id = $this->branch($branchId);
            if ($id !== '' && !isset($confirm[$id])) {
                $revoke[$id] = $id;
            }
        }
        $this->ensureTable();
        $db = Sales_Database::connect();
        $db->begin_transaction();
        $previous = $this->grantedIds($factorUserId, $brandId);
        $actorId = (int) ($context['user_id'] ?? 0);
        foreach ($confirm as $branchId) {
            $active = 'active';
            $upsert = $db->prepare(
                "INSERT INTO sales_user_branch_access (brand_id, user_id, branch_id, status, granted_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE status='active', granted_by=VALUES(granted_by), updated_at=NOW()"
            );
            if (!$upsert) {
                $db->rollback();
                return array('success' => false, 'message' => 'Branch access could not be saved.');
            }
            $upsert->bind_param('sissi', $brandId, $factorUserId, $branchId, $active, $actorId);
            $upsert->execute();
            $upsert->close();
        }
        if ($revoke) {
            $inactive = 'inactive';
            $clear = $db->prepare(
                "UPDATE sales_user_branch_access SET status=?, updated_at=NOW() WHERE brand_id=? AND user_id=? AND branch_id=? AND status='active'"
            );
            if (!$clear) {
                $db->rollback();
                return array('success' => false, 'message' => 'Branch access could not be updated.');
            }
            foreach ($revoke as $branchId) {
                $clear->bind_param('ssis', $inactive, $brandId, $factorUserId, $branchId);
                $clear->execute();
            }
            $clear->close();
        }
        $db->commit();
        try {
            (new SalesAuditService())->log($context, 'branch_access', $factorUserId, 'sync', $previous, array(
                'confirmed' => array_values($confirm),
                'revoked' => array_values($revoke),
            ));
        } catch (\Throwable $e) {
        }
        return array(
            'success' => true,
            'branch_ids' => $this->grantedIds($factorUserId, $brandId),
            'message' => 'Branch access updated for this company.',
        );
    }

    public function ensureTable()
    {
        $db = Sales_Database::connect();
        $db->query(
            "CREATE TABLE IF NOT EXISTS sales_user_branch_access (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                brand_id VARCHAR(60) NOT NULL,
                user_id INT NOT NULL,
                branch_id VARCHAR(60) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'active',
                granted_by INT NOT NULL DEFAULT 0,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_sales_branch_access (brand_id, user_id, branch_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    /**
     * @param array<int,array<string,mixed>> $factorBranches
     * @return array<string,array<string,mixed>>
     */
    private function indexBranches(array $factorBranches)
    {
        $out = array();
        foreach ($factorBranches as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = $this->branch($row['branch_id'] ?? $row['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $name = trim((string) ($row['branch_name'] ?? $row['name'] ?? ''));
            if ($name === '') {
                $name = $id;
            }
            $out[$id] = array(
                'id' => $id,
                'branch_id' => $id,
                'branch_code' => (string) ($row['branch_code'] ?? ''),
                'branch_name' => $name,
                'is_head_office' => !empty($row['is_head_office']),
            );
        }
        return $out;
    }

    private function primaryBranch($factorUserId, $brandId)
    {
        $db = Sales_Database::connect();
        $stmt = $db->prepare(
            "SELECT branch_id FROM sales_user_roles WHERE user_id=? AND brand_id=? AND status='active' ORDER BY id DESC LIMIT 1"
        );
        if (!$stmt) {
            return '';
        }
        $stmt->bind_param('is', $factorUserId, $brandId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return $this->branch($row['branch_id'] ?? '');
    }

    private function brand($value)
    {
        $brand = strtoupper(trim((string) $value));
        return preg_match('/^BR[A-Z0-9]+$/', $brand) ? $brand : '';
    }

    private function branch($value)
    {
        $branch = strtoupper(trim((string) $value));
        return preg_match('/^BH[A-Z0-9]+$/', $branch) ? $branch : '';
    }
}
