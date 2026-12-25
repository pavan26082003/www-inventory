<?php

namespace App\Controllers\Dms;

/**
 * Server-side DMS user directory and role assignment endpoints.
 * User details always come from the Main User API; dms_db stores only the local
 * cache and DMS-specific role assignment.
 * PHP 7.4.33 compatible.
 */
class DmsUserDirectoryController extends DmsBaseController
{
    public function me()
    {
        return $this->safeJson(function () {
            $ctx = $this->userContext();
            if (empty($ctx['can_login'])) {
                return $this->jsonError((string) ($ctx['access_message'] ?? 'DMS access denied.'), 401);
            }
            return $this->jsonSuccess(array('user' => $ctx), 200, 'Current DMS user loaded.');
        });
    }

    public function search()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.settings.permissions_manage', 'dms_user_directory_search');
            if ($denied !== null) { return $denied; }

            $page = max(1, (int) $this->request->getGet('page'));
            $limit = max(1, min(100, (int) ($this->request->getGet('limit') ?: 25)));
            $search = trim((string) $this->request->getGet('search'));
            $status = trim((string) $this->request->getGet('status'));

            $result = $this->mainUserApiService()->users($page, $limit, $search, $status);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to load website users.'), (int) ($result['status_code'] ?? 502));
            }

            return $this->jsonSuccess(array(
                'directory' => $result['data'],
                'source' => (string) ($result['source'] ?? 'main_user_api'),
            ), 200, 'Website users loaded through the Main User API.');
        });
    }

    public function verify()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.settings.permissions_manage', 'dms_user_verify');
            if ($denied !== null) { return $denied; }

            $payload = $this->collectPostPayload();
            $userId = (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? $payload['id'] ?? 0);
            $email = trim((string) ($payload['email'] ?? $payload['efactor_email'] ?? ''));
            $mobile = trim((string) ($payload['mobile'] ?? $payload['efactor_mobile'] ?? ''));

            $result = $this->mainUserApiService()->verifyUser($userId, $email, $mobile);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to verify eFactor user.'), (int) ($result['status_code'] ?? 400));
            }

            $user = is_array($result['user'] ?? null) ? $result['user'] : array();
            if (empty($user) && isset($result['data']['user']) && is_array($result['data']['user'])) {
                $user = $result['data']['user'];
            }
            if (empty($user)) {
                return $this->jsonError('The Main User API did not return a user record.', 502);
            }
            if (!$this->isFactorUserActive($user)) {
                return $this->jsonError('The matched website user is inactive, deleted, or login-disabled.', 422);
            }

            $normalized = $this->normalizeFactorUserRow($user);
            $localUser = $this->syncDmsUserFromFactor($normalized);

            return $this->jsonSuccess(array(
                'verified' => true,
                'user' => $normalized,
                'dms_user' => $localUser,
            ), 200, 'eFactor user verified through the Main User API.');
        });
    }

    public function assignRole()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.settings.permissions_manage', 'dms_user_role_assign');
            if ($denied !== null) { return $denied; }

            $payload = $this->collectPostPayload();
            $userId = (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0);
            $roleKey = $this->canonicalDmsRoleKey((string) ($payload['role_key'] ?? ''));
            $brandId = strtoupper(trim((string) ($payload['brand_id'] ?? $this->contextualBrandId())));
            $branchId = trim((string) ($payload['branch_id'] ?? $this->contextualBranchId()));

            if ($userId <= 0 || $roleKey === '') {
                return $this->jsonError('User ID and a valid DMS role are required.', 422);
            }

            $role = null;
            if ($this->tableExists('dms_roles')) {
                $role = $this->dmsDb()->table('dms_roles')
                    ->where('role_key', $roleKey)
                    ->where('status', 'active')
                    ->limit(1)->get()->getRowArray();
            }
            // Allow the canonical DMS roles even when dms_roles has not been seeded yet.
            if (empty($role) && !in_array($roleKey, array('dms_admin', 'dms_manager', 'dms_hr', 'approver', 'auditor', 'employee'), true)) {
                return $this->jsonError('The selected DMS role is not active.', 422);
            }

            $apiResult = $this->mainUserApiService()->userById($userId);
            if (empty($apiResult['success']) || empty($apiResult['user'])) {
                return $this->jsonError((string) ($apiResult['message'] ?? 'Website user was not found.'), (int) ($apiResult['status_code'] ?? 404));
            }
            if (!$this->isFactorUserActive($apiResult['user'])) {
                return $this->jsonError('The selected website user is inactive, deleted, or login-disabled.', 422);
            }

            $normalized = $this->normalizeFactorUserRow($apiResult['user']);
            $localUser = $this->syncDmsUserFromFactor($normalized);
            $now = $this->nowDateTime();
            $actor = $this->userContext();

            $db = $this->dmsDb();
            $db->transStart();

            if ($this->tableExists('dms_user_roles')) {
                $factorBrand = '';
                $factorBranch = '';
                try {
                    $mapModel = new \App\Models\Dms\DmsTenantFactorMapModel();
                    $map = preg_match('/^BR[A-Z0-9]+$/', $brandId)
                        ? $mapModel->findByFactorBrand($brandId, $branchId)
                        : $mapModel->findByLocalCompany((int) $brandId, (int) $brandId, (int) $branchId);
                    $factorBrand = strtoupper(trim((string) ($map['brand_id'] ?? '')));
                    $factorBranch = trim((string) ($map['branch_id'] ?? ''));
                } catch (\Throwable $ignored) {
                }
                if ($factorBrand === '') {
                    return $this->jsonError('Factor brand mapping is required before assigning DMS roles.', 422);
                }

                // Only one primary role per user/tenant scope.
                $clearPrimary = $db->table('dms_user_roles')
                    ->where('factor_user_id', $userId)
                    ->where('is_primary', 1);
                $clearPrimary->where('brand_id', $factorBrand)
                    ->groupStart()->where('branch_id', $factorBranch)->orWhere('branch_id', '')->orWhere('branch_id', null)->groupEnd();
                $clearPrimary->update(array('is_primary' => 0, 'updated_at' => $now));

                $existingQ = $db->table('dms_user_roles')
                    ->where('factor_user_id', $userId)
                    ->where('role_key', $roleKey);
                $existingQ->where('brand_id', $factorBrand);
                if ($factorBranch !== '') {
                    $existingQ->where('branch_id', $factorBranch);
                }
                $existing = $existingQ->limit(1)->get()->getRowArray();

                $roleData = array(
                    'factor_user_id' => $userId,
                    'role_key' => $roleKey,
                    'access_level' => $roleKey === 'dms_admin' ? 'admin' : $roleKey,
                    'is_primary' => 1,
                    'status' => 'active',
                    'assigned_source' => 'dms_admin_api_assignment',
                    'assigned_by_factor_user_id' => (int) ($actor['factor_user_id'] ?? 0),
                    'assigned_at' => $now,
                    'updated_at' => $now,
                );
                if ($db->fieldExists('brand_id', 'dms_user_roles')) {
                    $roleData['brand_id'] = $factorBrand;
                }
                if ($db->fieldExists('branch_id', 'dms_user_roles')) {
                    $roleData['branch_id'] = $factorBranch !== '' ? $factorBranch : null;
                }

                if (!empty($existing)) {
                    $db->table('dms_user_roles')->where('id', (int) $existing['id'])->update($roleData);
                } else {
                    $roleData['created_at'] = $now;
                    $db->table('dms_user_roles')->insert($roleData);
                }
            }

            if (!empty($localUser['id']) && $this->tableExists('dms_users')) {
                $db->table('dms_users')->where('id', (int) $localUser['id'])->update(array(
                    'role_key' => $roleKey,
                    'access_status' => 'active',
                    'updated_at' => $now,
                ));
            }

            $db->transComplete();
            if (!$db->transStatus()) {
                return $this->jsonError('Unable to assign the DMS role.', 500);
            }

            // If the admin assigned a role to themselves, refresh the live session immediately.
            $actorId = (int) ($actor['factor_user_id'] ?? $actor['user_id'] ?? 0);
            if ($actorId > 0 && $actorId === $userId) {
                try {
                    $session = session();
                    $stored = $session ? $session->get('dms_context') : null;
                    if (is_array($stored) && !empty($stored['can_login'])) {
                        $stored['role_key'] = $roleKey;
                        $stored['assigned_source'] = 'dms_admin_api_assignment';
                        $stored = $this->refreshCachedDmsRolePermissions($stored);
                        $this->rememberDmsContext($stored, $session);
                    }
                } catch (\Throwable $e) {
                    // Non-fatal: next request refresh will pick up the assignment.
                }
            }

            return $this->jsonSuccess(array(
                'factor_user_id' => $userId,
                'role_key' => $roleKey,
                'role_name' => $this->dmsRoleLabel($roleKey),
                'brand_id' => $brandId,
                'branch_id' => $branchId,
            ), 200, 'DMS role assigned successfully. The user will see the updated dashboard on their next DMS request.');
        });
    }
}
