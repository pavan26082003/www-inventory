<?php

namespace App\Services\Factor;

use App\Services\Factor\FactorConnection;

/**
 * Current Factor brand ownership. Reads brands.current_owner_user_id only.
 * brands.user_id is the legacy creator/holder column and is not current ownership.
 * PHP 7.4.33 compatible.
 */
class FactorOwnershipService
{
    /**
     * @param int $userId
     * @param string $brandId
     * @return array
     */
    public function decide($userId, $brandId)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $empty = array(
            'user_id' => $userId,
            'brand_id' => $brandId,
            'is_current_owner' => false,
            'brand_status' => '',
            'owner_verified' => false,
            'current_owner_user_id' => 0,
        );
        if ($userId <= 0 || $brandId === '' || !preg_match('/^BR[A-Z0-9]+$/', $brandId)) {
            return $empty;
        }
        $identity = (new FactorIdentityVerificationService())->lookup($userId, '');
        $userOk = !empty($identity['exists']) && !empty($identity['usable']);
        $db = FactorConnection::mysqli();
        $stmt = $db->prepare('SELECT brand_id, name, status, current_owner_user_id, current_owner_grid_id FROM brands WHERE brand_id = ? LIMIT 1');
        if (!$stmt) {
            return $empty;
        }
        $stmt->bind_param('s', $brandId);
        $stmt->execute();
        $result = $stmt->get_result();
        $brand = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if (!is_array($brand) || empty($brand['brand_id'])) {
            return $empty;
        }
        $status = strtolower(trim((string) ($brand['status'] ?? '')));
        $ownerId = (int) ($brand['current_owner_user_id'] ?? 0);
        $ownerGrid = FactorGridIdentity::clean($brand['current_owner_grid_id'] ?? '');
        $userGrid = FactorGridIdentity::clean($identity['grid_id'] ?? '');
        $isOwner = $userOk && $userGrid !== '' && $ownerGrid !== '' && $status === 'active' && strcmp($ownerGrid, $userGrid) === 0;
        return array(
            'user_id' => $userId,
            'brand_id' => strtoupper((string) $brand['brand_id']),
            'brand_name' => (string) ($brand['name'] ?? ''),
            'is_current_owner' => $isOwner,
            'brand_status' => $status,
            'owner_verified' => $isOwner,
            'current_owner_user_id' => $ownerId,
        );
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @return bool
     */
    public function isCurrentOwner($userId, $brandId)
    {
        $decision = $this->decide($userId, $brandId);
        return !empty($decision['is_current_owner']);
    }
}
