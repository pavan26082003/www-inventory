<?php

namespace App\Models\Factor;

use App\Services\Factor\FactorBranchId;
use App\Services\Factor\FactorBranchScope;
use App\Services\Factor\FactorConnection;
use mysqli;

/**
 * factor_db2.access + brands + branches membership reads.
 * PHP 7.4.33 compatible.
 */
class FactorMembershipModel
{
    /** @var mysqli */
    protected $db;

    public function __construct(mysqli $db = null)
    {
        $this->db = $db ?: FactorConnection::mysqli();
    }

    public function listActiveForUser($userId)
    {
        $userId = (int) $userId;
        $rows = array();
        if ($userId <= 0) {
            return $rows;
        }
        $grid = $this->storedGrid($userId);
        if ($grid === '') {
            return $rows;
        }
        $stmt = $this->db->prepare("SELECT id, brand_id, user_id, access_status, created_at, updated_at FROM access WHERE grid_id = ? AND access_status = 'active' ORDER BY id ASC");
        if ($stmt) {
            $stmt->bind_param('s', $grid);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($res && ($row = $res->fetch_assoc())) {
                $rows[] = array(
                    'access_id' => (int) $row['id'],
                    'user_id' => (int) $row['user_id'],
                    'brand_id' => (string) $row['brand_id'],
                    'access_status' => (string) $row['access_status'],
                    'modules' => $this->activeGrantKeys((int) $row['user_id'], (string) $row['brand_id']),
                    'relationship' => 'member',
                );
            }
            $stmt->close();
        }

        $ownerStmt = $this->db->prepare("SELECT id, brand_id, name, current_owner_user_id, current_owner_grid_id, user_id, status FROM brands WHERE current_owner_grid_id = ? AND status = 'active'");
        if ($ownerStmt) {
            $ownerStmt->bind_param('s', $grid);
            $ownerStmt->execute();
            $ores = $ownerStmt->get_result();
            while ($ores && ($b = $ores->fetch_assoc())) {
                $code = strtoupper(trim((string) ($b['brand_id'] ?? '')));
                if ($code === '') {
                    $code = (string) ((int) $b['id']);
                }
                $rows[] = array(
                    'access_id' => 0,
                    'user_id' => $userId,
                    'brand_id' => $code,
                    'brand_name' => (string) ($b['name'] ?? ''),
                    'access_status' => 'active',
                    'modules' => $this->activeGrantKeys($userId, $code),
                    'relationship' => 'owner',
                );
            }
            $ownerStmt->close();
        }
        return $rows;
    }

    public function check($userId, $brandId, $branchId = '')
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $isOwner = false;
        $brandNumeric = ctype_digit($brandId) ? (int) $brandId : 0;

        $grid = $this->storedGrid($userId);
        if ($grid === '') {
            return array(
                'belongs' => false,
                'user_id' => $userId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'membership_branch' => '',
                'brand_status' => '',
                'relationship' => 'none',
                'access_status' => 'none',
                'modules' => array(),
                'branch' => null,
                'message' => 'This account has no GRID ID. Access is blocked.',
            );
        }
        $ownerStmt = $this->db->prepare("SELECT id, brand_id, name, current_owner_user_id, current_owner_grid_id, user_id, status FROM brands WHERE (brand_id = ? OR id = ?) LIMIT 1");
        $brand = array();
        if ($ownerStmt) {
            $ownerStmt->bind_param('si', $brandId, $brandNumeric);
            $ownerStmt->execute();
            $bres = $ownerStmt->get_result();
            $brand = $bres ? $bres->fetch_assoc() : array();
            $ownerStmt->close();
            if (!empty($brand['id'])) {
                $ownerGrid = \App\Services\Factor\FactorGridIdentity::clean($brand['current_owner_grid_id'] ?? '');
                $isOwner = $ownerGrid !== '' && strcmp($ownerGrid, $grid) === 0;
                if (!empty($brand['brand_id'])) {
                    $brandId = strtoupper(trim((string) $brand['brand_id']));
                } elseif (!empty($brand['id'])) {
                    $brandId = (string) ((int) $brand['id']);
                }
            }
        }

        $surrogate = !empty($brand['id']) ? (string) ((int) $brand['id']) : '';
        $stmt = $this->db->prepare("SELECT id, brand_id, branch_id, user_id, access_status FROM access WHERE grid_id = ? AND (brand_id = ? OR (? <> '' AND brand_id = ?)) AND access_status = 'active' ORDER BY id ASC LIMIT 1");
        $access = array();
        if ($stmt) {
            $stmt->bind_param('ssss', $grid, $brandId, $surrogate, $surrogate);
            $stmt->execute();
            $res = $stmt->get_result();
            $access = $res ? $res->fetch_assoc() : array();
            $stmt->close();
        }
        $memberActive = !empty($access['id']) && strtolower((string) ($access['access_status'] ?? '')) === 'active';
        $belongs = $isOwner || $memberActive;

        $branchOk = true;
        $branchRow = null;
        if ($branchId !== '' && $belongs) {
            $branchKey = FactorBranchId::normalize($branchId);
            $membershipBranches = trim((string) ($access['branch_id'] ?? ''));
            if ($isOwner) {
                $branchOk = true;
            } elseif ($memberActive && $branchKey !== ''
                && !FactorBranchScope::containsBranch($membershipBranches, $branchKey)) {
                $branchOk = false;
            }
            $bstmt = $this->db->prepare("SELECT id, brand_id, branch_code, branch_name, status FROM branches WHERE brand_id = ? AND (branch_code = ? OR id = ?) LIMIT 1");
            if ($bstmt) {
                $bstmt->bind_param('sss', $brandId, $branchId, $branchId);
                $bstmt->execute();
                $bres = $bstmt->get_result();
                $branchRow = $bres ? $bres->fetch_assoc() : null;
                $bstmt->close();
                if (empty($branchRow['id']) || strtolower((string) ($branchRow['status'] ?? 'active')) === 'inactive') {
                    $branchOk = false;
                }
            }
        }

        return array(
            'belongs' => $belongs && $branchOk,
            'user_id' => $userId,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'membership_branch' => trim((string) ($access['branch_id'] ?? '')),
            'brand_status' => (string) ($brand['status'] ?? ''),
            'relationship' => $isOwner ? 'owner' : ($memberActive ? 'member' : 'none'),
            'access_status' => $memberActive ? 'active' : ($isOwner ? 'owner' : 'none'),
            'modules' => $this->activeGrantKeys($userId, $brandId),
            'branch' => $branchRow ? array(
                'id' => (string) ($branchRow['id'] ?? ''),
                'brand_id' => (string) ($branchRow['brand_id'] ?? ''),
                'branch_code' => (string) ($branchRow['branch_code'] ?? ''),
                'branch_name' => (string) ($branchRow['branch_name'] ?? ''),
                'status' => (string) ($branchRow['status'] ?? ''),
            ) : null,
        );
    }

    /**
     * Active module keys from user_module_access. Not access.module_access JSON.
     *
     * @param int $userId
     * @param string $brandId
     * @return string[]
     */
    protected function activeGrantKeys($userId, $brandId)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $keys = array();
        if ($userId <= 0 || $brandId === '') {
            return $keys;
        }
        $grid = $this->storedGrid($userId);
        if ($grid === '') {
            return $keys;
        }
        $stmt = $this->db->prepare("SELECT module_key FROM user_module_access WHERE grid_id = ? AND brand_id = ? AND access_status = 'active' ORDER BY module_key ASC");
        if (!$stmt) {
            return $keys;
        }
        $stmt->bind_param('ss', $grid, $brandId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($res && ($row = $res->fetch_assoc())) {
            $key = strtolower(trim((string) ($row['module_key'] ?? '')));
            if ($key !== '') {
                $keys[$key] = true;
            }
        }
        $stmt->close();
        return array_keys($keys);
    }

    /**
     * @param int $userId
     * @return string
     */
    protected function storedGrid($userId)
    {
        $grid = \App\Services\Factor\FactorActorGrid::forUserId($userId);
        return \App\Services\Factor\FactorGridIdentity::clean($grid);
    }

    public function getBrandStatus($brandId)
    {
        $brandId = strtoupper(trim((string) $brandId));
        $brandNumeric = ctype_digit($brandId) ? (int) $brandId : 0;
        $stmt = $this->db->prepare("SELECT id, brand_id, name, status, user_id, current_owner_user_id FROM brands WHERE brand_id = ? OR id = ? LIMIT 1");
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('si', $brandId, $brandNumeric);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return is_array($row) ? $row : array();
    }
}
