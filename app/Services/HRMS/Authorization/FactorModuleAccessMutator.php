<?php

namespace App\Services\HRMS\Authorization;

/**
 * HRMS grant/revoke calls the shared Factor mutator.
 * HRMS does not keep a second module-assignment implementation.
 *
 * PHP 7.4 compatible.
 */
class FactorModuleAccessMutator
{
    /** @var \App\Services\Factor\FactorModuleAccessMutator */
    private $inner;

    public function __construct(FactorAuthorizationService $auth = null)
    {
        if (!$auth instanceof \App\Services\Factor\FactorAuthorizationService) {
            $auth = new FactorAuthorizationService();
        }
        $this->inner = new \App\Services\Factor\FactorModuleAccessMutator($auth);
    }

    /**
     * @param array<string,mixed> $options
     * @return array{ok:bool,message:string,modules:array<int,string>,changed:bool,reason_code:string}
     */
    public function grantModule($actorUserId, $targetUserId, $brandId, $moduleKey, $branchId = '', $options = array())
    {
        return $this->inner->grantModule($actorUserId, $targetUserId, $brandId, $moduleKey, $branchId, $options);
    }

    /**
     * @param array<string,mixed> $options
     * @return array{ok:bool,message:string,modules:array<int,string>,changed:bool,reason_code:string}
     */
    public function revokeModule($actorUserId, $targetUserId, $brandId, $moduleKey, $branchId = '', $options = array())
    {
        return $this->inner->revokeModule($actorUserId, $targetUserId, $brandId, $moduleKey, $branchId, $options);
    }
}
