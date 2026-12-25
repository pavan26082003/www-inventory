<?php

namespace App\Services\Factor;

/**
 * Server-only proof that HRMS already authorized one sensitive operation.
 * A browser cannot create this proof. Factor still checks identity, module
 * entitlement, and branch scope before it returns the data.
 * PHP 7.4 compatible.
 */
class FactorSensitiveDelegation
{
    /** @var array<string,int|string>|null */
    private static $frame = null;

    public static function begin($actorUserId, $targetUserId, $brandId, $operation, $branchId = '')
    {
        self::$frame = array(
            'actor' => (int) $actorUserId,
            'target' => (int) $targetUserId,
            'brand' => strtoupper(trim((string) $brandId)),
            'branch' => self::normalizeBranch($branchId),
            'operation' => strtolower(trim((string) $operation)),
        );
    }

    /**
     * Open the frame only after the Factor API has verified the actor proof.
     * A posted user id is not enough. The operation and branch must be explicit.
     *
     * @param mixed $actorUserId
     * @param mixed $targetUserId
     * @param mixed $brandId
     * @param mixed $operation
     * @param mixed $branchId
     * @return bool
     */
    public static function beginVerified($actorUserId, $targetUserId, $brandId, $operation, $branchId)
    {
        $operation = strtolower(trim((string) $operation));
        $allowed = array(
            'bank.read', 'bank.manage',
            'documents.read', 'documents.upload', 'documents.verify',
            'statutory.read', 'statutory.manage',
            'salary.read', 'salary.manage',
        );
        if (!in_array($operation, $allowed, true)) {
            return false;
        }
        if ((int) $actorUserId <= 0 || (int) $targetUserId <= 0 || trim((string) $brandId) === '') {
            return false;
        }
        if (self::normalizeBranch($branchId) === '') {
            return false;
        }
        self::begin($actorUserId, $targetUserId, $brandId, $operation, $branchId);
        return true;
    }

    public static function end()
    {
        self::$frame = null;
    }

    public static function matches($actorUserId, $targetUserId, $brandId, $operation)
    {
        if (!is_array(self::$frame)) {
            return false;
        }
        $operation = strtolower(trim((string) $operation));
        if ((int) self::$frame['actor'] !== (int) $actorUserId) {
            return false;
        }
        if ((int) self::$frame['target'] !== (int) $targetUserId) {
            return false;
        }
        if ((string) self::$frame['brand'] !== strtoupper(trim((string) $brandId))) {
            return false;
        }
        if ((string) (self::$frame['branch'] ?? '') === '') {
            return false;
        }
        return self::covers((string) self::$frame['operation'], $operation);
    }

    public static function declaredBranch()
    {
        if (!is_array(self::$frame)) {
            return '';
        }
        return (string) (self::$frame['branch'] ?? '');
    }

    public static function normalizeBranch($branchId)
    {
        $branch = strtolower(trim((string) $branchId));
        if (in_array($branch, array('all', 'all_branches', 'all branches', 'company', 'company-wide', 'company_wide'), true)) {
            return 'all branches';
        }
        $branch = trim((string) $branchId);
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]{3,59}$/', $branch)) {
            return '';
        }
        return $branch;
    }

    private static function covers($granted, $requested)
    {
        if ($granted === '' || $requested === '') {
            return false;
        }
        if ($granted === $requested) {
            return true;
        }
        $implies = array(
            'documents.upload' => array('documents.read'),
            'documents.verify' => array('documents.read'),
            'bank.manage' => array('bank.read'),
            'statutory.manage' => array('statutory.read'),
            'salary.manage' => array('salary.read', 'bank.read'),
        );
        return isset($implies[$granted]) && in_array($requested, $implies[$granted], true);
    }
}
