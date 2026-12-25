<?php

namespace App\Services\Inventory;

use App\Services\HRMS\Authorization\FactorApiV1Client;

/**
 * Inventory talks to Factor through the existing HTTP module-access API.
 * It does not open the Factor database and never sends module_key hrms.
 * PHP 7.4 compatible.
 */
class InventoryModuleGrantService
{
    const MODULE_KEY = 'inventory';

    /**
     * @return array<string,mixed>
     */
    public function allow(int $userId, string $brandId, string $branchId): array
    {
        return (new FactorApiV1Client())->allow($userId, $brandId, $branchId, self::MODULE_KEY);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function contexts(int $userId): array
    {
        return (new FactorApiV1Client())->contexts($userId, self::MODULE_KEY);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function usersForBranch(string $brandId, string $branchId): array
    {
        $response = (new FactorApiV1Client())->httpGet('module-access', array(
            'action' => 'branch-users',
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'module_key' => self::MODULE_KEY,
        ));
        if (empty($response['ok'])) {
            return array();
        }
        $users = isset($response['data']['users']) && is_array($response['data']['users'])
            ? $response['data']['users'] : array();
        return $users;
    }

    /**
     * @return array{ok:bool,message:string,access_level:string}
     */
    public function grant(int $actorId, int $userId, string $brandId, string $branchId, string $level = 'viewer'): array
    {
        $client = new FactorApiV1Client();
        $result = $client->grantModule($actorId, $userId, $brandId, $branchId, self::MODULE_KEY, $level);
        if (empty($result['ok'])) {
            $result['access_level'] = '';
            return $result;
        }
        $decision = $client->authorize($userId, $brandId, $branchId, self::MODULE_KEY);
        if (empty($decision['allowed'])) {
            return array(
                'ok' => false,
                'access_level' => '',
                'message' => (string) ($decision['message'] ?? 'Inventory access was not confirmed after the Factor grant.'),
            );
        }
        $result['ok'] = true;
        $result['access_level'] = (string) ($decision['access_level'] ?? $level);
        return $result;
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function revoke(int $actorId, int $userId, string $brandId, string $branchId): array
    {
        return (new FactorApiV1Client())->revokeModule($actorId, $userId, $brandId, $branchId, self::MODULE_KEY);
    }

    public function subscribed(string $brandId, string $branchId): bool
    {
        $response = (new FactorApiV1Client())->httpGet('module-access', array(
            'action' => 'subscribed',
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'module_key' => self::MODULE_KEY,
        ));
        return !empty($response['ok']) && !empty($response['data']['subscribed']);
    }

    public function mayManage(int $actorId, string $brandId, string $branchId): bool
    {
        $grant = $this->allow($actorId, $brandId, $branchId);
        return !empty($grant['allowed']) && in_array((string) ($grant['access_level'] ?? ''), array('owner', 'admin'), true);
    }
}
