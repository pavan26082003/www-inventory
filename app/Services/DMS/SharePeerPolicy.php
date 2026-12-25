<?php

namespace App\Services\Dms;

/**
 * Peer-sharing rules for DMS internal User shares.
 *
 * Allowed:
 *  - Admin ↔ anyone
 *  - Manager ↔ Manager
 *  - HR ↔ HR
 *  - HR ↔ Employee (and vice versa)
 *  - Manager ↔ Employee (and vice versa)
 *  - Manager ↔ HR (elevated peers)
 *
 * Blocked:
 *  - Employee ↔ Employee
 *
 * Role / department / module / company / external shares are unchanged here
 * (evaluated separately by caller). PHP 7.4 compatible.
 */
class SharePeerPolicy
{
    /**
     * @param array $actorContext Current DMS actor context (role_key, is_admin, user_id, email, brand_id)
     * @param int $recipientUserId Factor user id (0 if unknown)
     * @param string $recipientEmail
     * @param string $shareWithType User|Role|Department|External|...
     * @return array{allowed:bool,message:string,actor_tier:string,recipient_tier:string}
     */
    public function assertUserShareAllowed(array $actorContext, $recipientUserId, $recipientEmail, $shareWithType = 'User')
    {
        $type = strtolower(trim((string) $shareWithType));
        if (!in_array($type, array('', 'user', 'employee', 'individual'), true)) {
            // Non-user principals (role/dept/module/company/external) are not peer-restricted here.
            return array(
                'allowed' => true,
                'message' => '',
                'actor_tier' => $this->tierFromRole((string) ($actorContext['role_key'] ?? 'employee'), !empty($actorContext['is_admin'])),
                'recipient_tier' => 'n/a',
            );
        }

        $actorTier = $this->tierFromRole(
            (string) ($actorContext['role_key'] ?? $actorContext['actor_role'] ?? 'employee'),
            !empty($actorContext['is_admin']) || in_array('*', (array) ($actorContext['permissions'] ?? array()), true)
        );

        $recipientTier = $this->resolveRecipientTier(
            (int) $recipientUserId,
            (string) $recipientEmail,
            (int) ($actorContext['brand_id'] ?? $actorContext['company_id'] ?? 0)
        );

        if ($actorTier === 'admin' || $recipientTier === 'admin') {
            return array(
                'allowed' => true,
                'message' => '',
                'actor_tier' => $actorTier,
                'recipient_tier' => $recipientTier,
            );
        }

        if ($actorTier === 'employee' && $recipientTier === 'employee') {
            return array(
                'allowed' => false,
                'message' => 'Employees cannot share documents with other employees. Share with a manager, HR, or ask an admin.',
                'actor_tier' => $actorTier,
                'recipient_tier' => $recipientTier,
            );
        }

        $allowedPairs = array(
            'manager|manager' => true,
            'hr|hr' => true,
            'hr|employee' => true,
            'employee|hr' => true,
            'manager|employee' => true,
            'employee|manager' => true,
            'manager|hr' => true,
            'hr|manager' => true,
        );

        $key = $actorTier . '|' . $recipientTier;
        if (!empty($allowedPairs[$key])) {
            return array(
                'allowed' => true,
                'message' => '',
                'actor_tier' => $actorTier,
                'recipient_tier' => $recipientTier,
            );
        }

        return array(
            'allowed' => false,
            'message' => 'This share is not allowed between your role and the recipient role.',
            'actor_tier' => $actorTier,
            'recipient_tier' => $recipientTier,
        );
    }

    /**
     * @param string $roleKey
     * @param bool $isAdmin
     * @return string admin|hr|manager|employee
     */
    public function tierFromRole($roleKey, $isAdmin = false)
    {
        if ($isAdmin) {
            return 'admin';
        }
        $role = strtolower(trim((string) $roleKey));
        if (in_array($role, array('dms_admin', 'erp_owner', 'brand_admin', 'owner', 'admin', 'administrator', 'superadmin', 'super_admin', 'system'), true)) {
            return 'admin';
        }
        // Self-service employee keys first — "hrms_employee" contains "hr"/"hrms".
        if (in_array($role, array('employee', 'staff', 'user', 'hrms_employee', 'erp_employee', 'dms_employee'), true)
            || preg_match('/(^|_)employee(_|$)/', $role)) {
            return 'employee';
        }
        if (in_array($role, array('dms_hr', 'hr', 'hrms', 'hr_manager', 'hr_admin', 'hr_officer', 'human_resources', 'people', 'people_ops'), true)
            || preg_match('/(^|_)(hr|hrms)(_|$)/', $role)) {
            return 'hr';
        }
        if (in_array($role, array('dms_manager', 'manager', 'management', 'supervisor', 'hod', 'director', 'department_manager'), true)
            || preg_match('/(^|_)(manager|head|lead|supervisor)(_|$)/', $role)) {
            return 'manager';
        }
        return 'employee';
    }

    /**
     * Resolve recipient DMS/ERP role tier for peer checks.
     *
     * @param int $userId
     * @param string $email
     * @param int $brandId
     * @return string
     */
    public function resolveRecipientTier($userId, $email, $brandId = 0)
    {
        $userId = (int) $userId;
        $email = strtolower(trim((string) $email));
        $brandId = (int) $brandId;

        // 1) dms_users.role_key
        try {
            if (class_exists('\\Config\\DmsDatabase')) {
                $db = \Config\DmsDatabase::ci();
                if ($db->tableExists('dms_users')) {
                    $builder = $db->table('dms_users')->select('role_key, is_admin, access_level');
                    if ($userId > 0) {
                        $builder->groupStart()
                            ->where('factor_user_id', $userId)
                            ->orWhere('user_id', $userId)
                            ->groupEnd();
                    } elseif ($email !== '') {
                        $builder->where('LOWER(email)', $email);
                    } else {
                        $builder = null;
                    }
                    if ($builder) {
                        $row = $builder->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();
                        if (!empty($row)) {
                            if (!empty($row['is_admin']) || strtolower((string) ($row['access_level'] ?? '')) === 'admin') {
                                return 'admin';
                            }
                            return $this->tierFromRole((string) ($row['role_key'] ?? 'employee'), false);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // continue
        }

        // 2) erp_db role membership
        try {
            $erp = $this->erpDb();
            if ($erp && $erp->tableExists('erp_users')) {
                $userRow = null;
                if ($userId > 0) {
                    $userRow = $erp->table('erp_users')->groupStart()
                        ->where('external_user_id', $userId)->orWhere('id', $userId)
                        ->groupEnd()->limit(1)->get()->getRowArray();
                }
                if (empty($userRow) && $email !== '') {
                    $userRow = $erp->table('erp_users')->groupStart()
                        ->where('email', $email)->orWhere('external_email', $email)
                        ->groupEnd()->limit(1)->get()->getRowArray();
                }
                if (!empty($userRow)) {
                    $erpUserId = (int) ($userRow['id'] ?? 0);
                    if ($erp->tableExists('erp_roles') && $erp->tableExists('erp_user_roles')) {
                        $builder = $erp->table('erp_user_roles ur')
                            ->select('r.role_key, r.role_name')
                            ->join('erp_roles r', 'r.id = ur.role_id', 'left')
                            ->where('ur.user_id', $erpUserId);
                        if ($brandId > 0 && $erp->fieldExists('brand_id', 'erp_user_roles')) {
                            $builder->groupStart()->where('ur.brand_id', $brandId)->orWhere('ur.brand_id', null)->orWhere('ur.brand_id', 0)->groupEnd();
                        }
                        $roles = $builder->get()->getResultArray();
                        $best = 'employee';
                        foreach ($roles as $rr) {
                            $tier = $this->tierFromRole((string) ($rr['role_key'] ?? $rr['role_name'] ?? ''), false);
                            if ($tier === 'admin') {
                                return 'admin';
                            }
                            if ($tier === 'hr' && $best !== 'admin') {
                                $best = 'hr';
                            } elseif ($tier === 'manager' && $best === 'employee') {
                                $best = 'manager';
                            }
                        }
                        if ($best !== 'employee') {
                            return $best;
                        }
                    }
                    // Owner flag on erp_users
                    if (!empty($userRow['is_owner']) || strtolower((string) ($userRow['user_type'] ?? '')) === 'owner') {
                        return 'admin';
                    }
                }
            }
        } catch (\Throwable $e) {
            // continue
        }

        // Unknown recipient → treat as employee (safest: blocks peer employee shares when both unknown)
        return 'employee';
    }

    /**
     * @return \CodeIgniter\Database\BaseConnection|null
     */
    protected function erpDb()
    {
        try {
            return \Config\Database::connect(array(
                'DSN' => '',
                'hostname' => getenv('ERP_DB_HOST') ?: '127.0.0.1',
                'username' => getenv('ERP_DB_USERNAME') ?: 'root',
                'password' => getenv('ERP_DB_PASSWORD') !== false ? (string) getenv('ERP_DB_PASSWORD') : 'mysql',
                'database' => getenv('ERP_DB_DATABASE') ?: 'erp_db',
                'DBDriver' => 'MySQLi',
                'DBPrefix' => '',
                'pConnect' => false,
                'DBDebug' => false,
                'charset' => 'utf8mb4',
                'DBCollat' => 'utf8mb4_unicode_ci',
                'swapPre' => '',
                'encrypt' => false,
                'compress' => false,
                'strictOn' => false,
                'failover' => array(),
                'port' => (int) (getenv('ERP_DB_PORT') ?: 3306),
            ), false);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
