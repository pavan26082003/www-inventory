<?php

namespace Api\V1\APIGuide;

defined('SYSTEMPATH') || exit('No direct script access allowed');

use App\Models\APIGuide\APIGuideUserModel;

trait RolesPermissionsOperations
{
    public function rolesPermissions()
    {
        $access = $this->requireAdminAccess('manage_roles_permissions');

        if ($access !== true) {
            return $access;
        }

        $actorContext = $this->getAPIGuideContext();
        $leadScoped = $this->accessService->isLeadDeveloperContext($actorContext);

        $users = new APIGuideUserModel();
        $rows = $users->allUsers();
        // Role card counts are finalized after Customer vs Customer Employee classification.
        $roleUserCounts = array(
            'admin' => 0,
            'lead_developer' => 0,
            'junior_developer' => 0,
            'customer' => 0,
            'customer_employee' => 0,
        );
        if ($leadScoped) {
            $filtered = array();
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                if ($this->accessService->isJuniorDeveloperUser($row)) {
                    $filtered[] = $row;
                }
            }
            $rows = $filtered;
        }
        $developerRoles = $this->accessService->assignableDeveloperRoles();
        $developerRolePermissionSets =
            $this->accessService->activeDeveloperRolePermissionSets();
        $assignableSoftware = array();
        try {
            $assignableSoftware = (new \App\Models\APIGuide\APIGuideCatalogModel())
                ->getAssignableSoftwareModules();
        } catch (\Throwable $e) {
            $assignableSoftware = array();
        }
        $moduleAccessReady = $this->accessService->developerModuleAccessTableReady();
        $moduleAccessModel = $this->accessService->developerModuleAccessModel();

        foreach ($rows as $index => $row) {
            $rows[$index]['effective_permissions'] =
                $this->accessService->permissionsForUserRow($row);
            $rows[$index]['role_permissions'] =
                $this->accessService->basePermissionsForUser(
                    strtolower((string) ($row['role'] ?? 'developer')),
                    $row
                );
            $rows[$index]['permission_overrides'] =
                $users->getPermissionOverrides((int) ($row['id'] ?? 0));
            $rows[$index]['assigned_module_ids'] = array();
            if (
                $moduleAccessReady
                && strtolower(trim((string) ($row['role'] ?? ''))) === 'developer'
            ) {
                $rows[$index]['assigned_module_ids'] = $moduleAccessModel
                    ->getActiveModuleIdsForUser((int) ($row['id'] ?? 0));
            }
        }

        $teamModel = new \App\Models\APIGuide\APIGuideCustomerTeamModel();
        // Clear verified orphan team debris (members/profiles/auth with no living ag_users child).
        try {
            $teamModel->purgeOrphanTeamDebris();
        } catch (\Throwable $e) {
            // Non-fatal: User Access can still load from living directory-eligible rows.
        }
        $teamLookup = $teamModel->loadAccountLinks();
        $teamLookupReady = !empty($teamLookup['ok']);
        $teamLinks = $teamLookupReady && isset($teamLookup['links']) && is_array($teamLookup['links'])
            ? $teamLookup['links']
            : array();
        $teamLookupMessage = trim((string) ($teamLookup['message'] ?? ''));

        // Authoritative eligible employees = Customer Employee Directory rules (shared service).
        $directoryService = new \App\Services\APIGuide\APIGuideEmployeeDirectoryService();
        $userAccessProjection = array(
            'employees' => array(),
            'primaries' => array(),
            'employee_count' => 0,
            'primary_count' => 0,
        );
        try {
            $userAccessProjection = $directoryService->adminUserAccessProjection();
        } catch (\Throwable $e) {
            $userAccessProjection = array(
                'employees' => array(),
                'primaries' => array(),
                'employee_count' => 0,
                'primary_count' => 0,
            );
        }
        $eligibleEmployeeIds = array();
        foreach ($userAccessProjection['employees'] as $eligibleRow) {
            if (!is_array($eligibleRow)) {
                continue;
            }
            $eligibleId = (int) ($eligibleRow['child_ag_user_id'] ?? 0);
            if ($eligibleId > 0) {
                $eligibleEmployeeIds[$eligibleId] = $eligibleRow;
            }
        }

        foreach ($rows as $index => $row) {
            $roleName = strtolower(trim((string) ($row['role'] ?? 'developer')));
            $rows[$index]['account_kind'] = $roleName;
            $rows[$index]['team_link'] = array();
            if ($roleName !== 'customer') {
                continue;
            }

            if (!$teamLookupReady) {
                $rows[$index]['account_kind'] = 'relationship_unavailable';
                $rows[$index]['team_link'] = array(
                    'review_reasons' => array(
                        $teamLookupMessage !== ''
                            ? $teamLookupMessage
                            : 'Employee relationships could not be loaded. Role and account changes are disabled until this check succeeds.',
                    ),
                );
                continue;
            }

            $userId = (int) ($row['id'] ?? 0);
            $efactorRaw = $row['efactor_user_id'] ?? null;
            $efactorId = ($efactorRaw === null || $efactorRaw === '') ? 0 : (int) $efactorRaw;
            if ($userId > 0 && isset($teamLinks[$userId]) && is_array($teamLinks[$userId])) {
                $link = $teamLinks[$userId];
                // Exclude stale/wrong-brand/orphan-scope members that Customer Directory would not show.
                if (empty($link['directory_eligible']) || !isset($eligibleEmployeeIds[$userId])) {
                    $rows[$index]['account_kind'] = 'exclude_customer_employee';
                    $rows[$index]['team_link'] = $link;
                    continue;
                }
                $identityReasons = isset($link['review_reasons']) && is_array($link['review_reasons'])
                    ? $link['review_reasons']
                    : array();
                // Brand/parent eligibility already passed; keep only identity/data review reasons.
                $identityReasons = array_values(array_filter(
                    $identityReasons,
                    static function ($reason) {
                        $reason = (string) $reason;
                        return strpos($reason, 'brand does not match') === false
                            && strpos($reason, 'Parent customer record is missing') === false
                            && strpos($reason, 'Parent account is not a Customer') === false
                            && strpos($reason, 'Parent customer has no verified E-Factor identity') === false
                            && strpos($reason, 'Linked account is not a Customer Employee role') === false;
                    }
                ));
                if (
                    $efactorId <= 0
                    && strtolower(trim((string) ($link['identity_status'] ?? ''))) === 'verified'
                ) {
                    $identityReasons[] = 'Marked verified without an E-Factor identity.';
                }
                $link['review_reasons'] = $identityReasons;

                // Overlay live Directory fields so Admin always mirrors latest employee data.
                $directoryRow = $eligibleEmployeeIds[$userId];
                $dirName = trim((string) ($directoryRow['display_name'] ?? ''));
                $dirEmail = strtolower(trim((string) ($directoryRow['email'] ?? '')));
                if ($dirName !== '') {
                    $rows[$index]['display_name'] = $dirName;
                }
                if ($dirEmail !== '') {
                    $rows[$index]['email'] = $dirEmail;
                }
                $dirFactor = (int) ($directoryRow['efactor_user_id'] ?? 0);
                if ($dirFactor > 0) {
                    $rows[$index]['efactor_user_id'] = $dirFactor;
                    $efactorId = $dirFactor;
                }
                $dirIdentity = strtolower(trim((string) ($directoryRow['identity_status'] ?? '')));
                if ($dirIdentity !== '') {
                    $link['identity_status'] = $dirIdentity;
                }
                $dirInvite = strtolower(trim((string) ($directoryRow['invitation_status'] ?? '')));
                if ($dirInvite !== '') {
                    $link['invitation_status'] = $dirInvite;
                }
                $dirMemberStatus = strtolower(trim((string) ($directoryRow['status'] ?? '')));
                if ($dirMemberStatus !== '') {
                    $link['member_status'] = $dirMemberStatus;
                }
                $dirPendingFactor = (int) ($directoryRow['pending_factor_user_id'] ?? 0);
                if ($dirPendingFactor > 0) {
                    $link['pending_factor_user_id'] = $dirPendingFactor;
                }

                $rows[$index]['team_link'] = $link;
                $rows[$index]['account_kind'] = !empty($identityReasons)
                    ? 'review_employee'
                    : 'customer_employee';
                $rows[$index]['directory_synced'] = 1;
                continue;
            }

            if ($efactorId <= 0) {
                $rows[$index]['account_kind'] = 'review_customer';
                $rows[$index]['team_link'] = array(
                    'review_reasons' => array(
                        'No verified E-Factor identity and no employee-team link.',
                    ),
                );
            }
        }

        // Drop directory-ineligible customer rows from Admin User Access automatically.
        $keptRows = array();
        $seenEmployeeIds = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $kind = strtolower(trim((string) ($row['account_kind'] ?? '')));
            if ($kind === 'exclude_customer_employee') {
                continue;
            }
            if ($kind === 'customer_employee' || $kind === 'review_employee') {
                $empId = (int) ($row['id'] ?? 0);
                if ($empId <= 0 || isset($seenEmployeeIds[$empId])) {
                    continue;
                }
                $seenEmployeeIds[$empId] = 1;
            }
            $keptRows[] = $row;
        }
        $rows = $keptRows;

        $rows = $this->enrichUserAccessPresentation($rows);

        // Consistent role definitions from shared Directory projection + non-customer roles.
        foreach ($rows as $countRow) {
            if (!is_array($countRow)) {
                continue;
            }
            $countRole = strtolower(trim((string) ($countRow['role'] ?? '')));
            if ($countRole === 'admin') {
                $roleUserCounts['admin']++;
            } elseif ($countRole === 'developer') {
                if ($this->accessService->isJuniorDeveloperUser($countRow)) {
                    $roleUserCounts['junior_developer']++;
                } else {
                    $roleUserCounts['lead_developer']++;
                }
            }
        }
        // Customer / Customer Employee counts come from Directory services, not combined role scans.
        $roleUserCounts['customer'] = (int) ($userAccessProjection['primary_count'] ?? 0);
        $roleUserCounts['customer_employee'] = (int) ($userAccessProjection['employee_count'] ?? 0);
        foreach ($rows as $countRow) {
            if (!is_array($countRow)) {
                continue;
            }
            $countKind = strtolower(trim((string) ($countRow['account_kind'] ?? '')));
            if ($countKind === 'review_customer' || $countKind === 'relationship_unavailable') {
                $roleUserCounts['customer']++;
            }
        }

        usort(
            $rows,
            static function ($left, $right) {
                $roleOrder = array(
                    'admin' => 0,
                    'developer' => 1,
                    'customer' => 2,
                );

                $roleLeft = strtolower(trim((string) ($left['role'] ?? 'developer')));
                $roleRight = strtolower(trim((string) ($right['role'] ?? 'developer')));

                if (!isset($roleOrder[$roleLeft])) {
                    $roleLeft = 'developer';
                }
                if (!isset($roleOrder[$roleRight])) {
                    $roleRight = 'developer';
                }

                if ($roleOrder[$roleLeft] !== $roleOrder[$roleRight]) {
                    return $roleOrder[$roleLeft] - $roleOrder[$roleRight];
                }

                if ($roleLeft === 'customer') {
                    $kindRank = array(
                        'customer' => 0,
                        'customer_employee' => 1,
                        'review_employee' => 2,
                        'review_customer' => 3,
                    );
                    $kindLeft = (string) ($left['account_kind'] ?? 'customer');
                    $kindRight = (string) ($right['account_kind'] ?? 'customer');
                    $reviewLeft = ($kindLeft === 'review_customer' || $kindLeft === 'review_employee') ? 1 : 0;
                    $reviewRight = ($kindRight === 'review_customer' || $kindRight === 'review_employee') ? 1 : 0;
                    if ($reviewLeft !== $reviewRight) {
                        return $reviewLeft - $reviewRight;
                    }

                    $groupLeft = (int) ($left['team_link']['company_ag_user_id'] ?? 0);
                    if ($groupLeft <= 0) {
                        $groupLeft = (int) ($left['id'] ?? 0);
                    }
                    $groupRight = (int) ($right['team_link']['company_ag_user_id'] ?? 0);
                    if ($groupRight <= 0) {
                        $groupRight = (int) ($right['id'] ?? 0);
                    }
                    if ($groupLeft !== $groupRight) {
                        $parentLeft = trim((string) ($left['team_link']['parent_name'] ?? $left['display_name'] ?? ''));
                        $parentRight = trim((string) ($right['team_link']['parent_name'] ?? $right['display_name'] ?? ''));
                        $parentCompare = strcasecmp($parentLeft, $parentRight);
                        if ($parentCompare !== 0) {
                            return $parentCompare;
                        }

                        return $groupLeft - $groupRight;
                    }

                    $rankLeft = isset($kindRank[$kindLeft]) ? $kindRank[$kindLeft] : 9;
                    $rankRight = isset($kindRank[$kindRight]) ? $kindRank[$kindRight] : 9;
                    if ($rankLeft !== $rankRight) {
                        return $rankLeft - $rankRight;
                    }
                }

                // Protected Admin (E-Factor 177) stays first inside Admin.
                if ($roleLeft === 'admin') {
                    $protectedLeft = ((int) ($left['efactor_user_id'] ?? 0) === 177) ? 0 : 1;
                    $protectedRight = ((int) ($right['efactor_user_id'] ?? 0) === 177) ? 0 : 1;

                    if ($protectedLeft !== $protectedRight) {
                        return $protectedLeft - $protectedRight;
                    }
                }

                $nameLeft = trim((string) ($left['display_name'] ?? ''));
                if ($nameLeft === '') {
                    $nameLeft = trim(
                        (string) ($left['first_name'] ?? '') . ' ' .
                        (string) ($left['last_name'] ?? '')
                    );
                }
                if ($nameLeft === '') {
                    $nameLeft = trim((string) ($left['email'] ?? ''));
                }

                $nameRight = trim((string) ($right['display_name'] ?? ''));
                if ($nameRight === '') {
                    $nameRight = trim(
                        (string) ($right['first_name'] ?? '') . ' ' .
                        (string) ($right['last_name'] ?? '')
                    );
                }
                if ($nameRight === '') {
                    $nameRight = trim((string) ($right['email'] ?? ''));
                }

                return strcasecmp($nameLeft, $nameRight);
            }
        );

        $openUserId = 0;
        $requestedUserId = (int) $this->request->getGet('user');

        if ($requestedUserId > 0) {
            foreach ($rows as $row) {
                if ((int) ($row['id'] ?? 0) === $requestedUserId) {
                    $openUserId = $requestedUserId;
                    break;
                }
            }
        }

        $requestedTab = strtolower(trim((string) $this->request->getGet('tab')));
        if (!in_array($requestedTab, array('roles', 'matrix', 'users'), true)) {
            $requestedTab = '';
        }

        $rolePermissionSets = array(
            'customer' => $this->accessService->permissionsForRole('customer'),
            'developer' => $this->accessService->permissionsForRole('developer'),
            'admin' => $this->accessService->permissionsForRole('admin'),
        );

        /*
         * Lead Developer responses expose Junior Developer data only.
         * Admin / Lead / Customer roles and non-junior users stay hidden.
         */
        if ($leadScoped) {
            $juniorSet = isset($developerRolePermissionSets['junior_developer'])
                && is_array($developerRolePermissionSets['junior_developer'])
                ? $developerRolePermissionSets['junior_developer']
                : array();
            $developerRolePermissionSets = array(
                'junior_developer' => $juniorSet,
            );

            $leadDeveloperRoles = array();
            foreach ($developerRoles as $devRole) {
                if (!is_array($devRole)) {
                    continue;
                }
                if (strtolower(trim((string) ($devRole['role_key'] ?? ''))) === 'junior_developer') {
                    $leadDeveloperRoles[] = $devRole;
                }
            }
            $developerRoles = $leadDeveloperRoles;

            $rolePermissionSets = array(
                'developer' => $rolePermissionSets['developer'],
            );

            $roleUserCounts = array(
                'junior_developer' => (int) ($roleUserCounts['junior_developer'] ?? 0),
            );
        }

        return $this->presentAdmin(
                array(
                    'pageType' => 'roles-permissions',
                    'pageTitle' => 'Roles & Permissions',
                    'apiGuideUsers' => $rows,
                    'permissionDefinitions' =>
                        $this->accessService->permissionDefinitions(),
                    'rolePermissionSets' => $rolePermissionSets,
                    'developerRoles' => $developerRoles,
                    'developerRolePermissionSets' => $developerRolePermissionSets,
                    'assignableSoftwareModules' => $assignableSoftware,
                    'developerModuleAccessReady' => $moduleAccessReady,
                    'permissionTableReady' => $users->permissionTableReady(),
                    'developerRoleColumnReady' => $users->developerRoleColumnReady(),
                    'softwareAccessStatusReady' => $users->softwareAccessStatusColumnReady(),
                    'openUserId' => $openUserId,
                    'requestedTab' => $requestedTab,
                    'roleUserCounts' => $roleUserCounts,
                    'teamLookupReady' => $teamLookupReady,
                    'teamLookupMessage' => $teamLookupMessage,
                    'rolesLeadScoped' => $leadScoped,
                )
        );
    }

    /**
     * Read-only User Access enrichment: Factor display names + effective status.
     * Does not create Factor users, confirm employees, or activate grants.
     *
     * @param array $rows
     * @return array
     */
    protected function enrichUserAccessPresentation(array $rows)
    {
        $identityApi = new \App\Services\APIGuide\APIGuideEfactorIdentityApiService();

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $localName = trim((string) ($row['display_name'] ?? ''));
            if ($localName === '') {
                $localName = trim(
                    (string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? '')
                );
            }

            $factorId = (int) ($row['efactor_user_id'] ?? 0);
            $factorName = '';
            $factorNameVerified = false;
            $factorLookupAvailable = null;

            // Match on linked Factor user id only — never invent identities by email.
            if ($factorId > 0) {
                try {
                    $lookup = $identityApi->lookupUser('', $factorId, '', '', '', '');
                    $factorLookupAvailable = !empty($lookup['api_available']);
                    $data = is_array($lookup['data'] ?? null) ? $lookup['data'] : array();
                    $exists = !empty($data['exists']) || !empty($data['account_exists']);
                    $returnedId = (int) ($data['main_user_id'] ?? $data['id'] ?? $data['user_id'] ?? 0);
                    if ($exists && ($returnedId === $factorId || $returnedId <= 0)) {
                        $factorName = trim((string) (
                            $data['name'] ?? $data['display_name'] ?? $data['full_name'] ?? ''
                        ));
                        if ($factorName !== '') {
                            $factorNameVerified = true;
                        }
                    }
                } catch (\Throwable $e) {
                    $factorLookupAvailable = false;
                }
            }

            $resolvedName = $factorNameVerified && $factorName !== ''
                ? $factorName
                : ($localName !== '' ? $localName : 'User');

            $rows[$index]['display_name_local'] = $localName;
            $rows[$index]['factor_display_name'] = $factorName;
            $rows[$index]['factor_name_verified'] = $factorNameVerified ? 1 : 0;
            $rows[$index]['factor_lookup_available'] = $factorLookupAvailable;
            $rows[$index]['resolved_display_name'] = $resolvedName;
            // Keep sorting/search friendly without writing Factor names into ag_users.
            if ($factorNameVerified && $factorName !== '') {
                $rows[$index]['display_name'] = $factorName;
            } elseif ($localName !== '') {
                $rows[$index]['display_name'] = $localName;
            }

            $statusMeta = $this->resolveUserAccessStatusMeta($rows[$index]);
            $rows[$index]['access_status_key'] = $statusMeta['key'];
            $rows[$index]['access_status_label'] = $statusMeta['label'];
            $rows[$index]['access_status_class'] = $statusMeta['class'];
            $rows[$index]['has_effective_api_guide_access'] = !empty($statusMeta['effective']);
        }

        return $rows;
    }

    /**
     * Effective User Access status for Admin table (not local status alone).
     *
     * @param array $row
     * @return array{key:string,label:string,class:string,effective:bool}
     */
    protected function resolveUserAccessStatusMeta(array $row)
    {
        $localStatus = strtolower(trim((string) ($row['status'] ?? 'active')));
        $inactive = ($localStatus === 'inactive');
        $role = strtolower(trim((string) ($row['role'] ?? '')));
        $accountKind = strtolower(trim((string) ($row['account_kind'] ?? $role)));
        $teamLink = isset($row['team_link']) && is_array($row['team_link']) ? $row['team_link'] : array();
        $factorId = (int) ($row['efactor_user_id'] ?? 0);
        $softStatus = strtolower(trim((string) ($row['software_access_status'] ?? 'active')));

        if ($inactive) {
            return array(
                'key' => 'inactive',
                'label' => 'Inactive',
                'class' => 'is-inactive',
                'effective' => false,
            );
        }

        if ($accountKind === 'customer_employee' || $accountKind === 'review_employee') {
            $identity = strtolower(trim((string) ($teamLink['identity_status'] ?? '')));
            $memberStatus = strtolower(trim((string) ($teamLink['member_status'] ?? 'active')));
            if ($memberStatus === 'inactive') {
                return array(
                    'key' => 'inactive',
                    'label' => 'Inactive',
                    'class' => 'is-inactive',
                    'effective' => false,
                );
            }

            if ($identity === '' || $identity === 'not_registered') {
                return array(
                    'key' => 'not_registered',
                    'label' => 'Not Registered',
                    'class' => 'is-inactive',
                    'effective' => false,
                );
            }
            if ($identity === 'pending_verification') {
                return array(
                    'key' => 'pending_verification',
                    'label' => 'Pending Verification',
                    'class' => 'is-inactive',
                    'effective' => false,
                );
            }
            if ($identity === 'needs_verify') {
                return array(
                    'key' => 'needs_verify',
                    'label' => 'Needs Verify',
                    'class' => 'is-inactive',
                    'effective' => false,
                );
            }
            if ($identity === 'api_guide_access_pending') {
                // Confirmed employee waiting on software activation.
                return array(
                    'key' => 'verified',
                    'label' => 'Verified',
                    'class' => 'is-inactive',
                    'effective' => false,
                );
            }
            if ($identity === 'verified' && $factorId > 0) {
                if (!empty($teamLink['has_active_software'])) {
                    return array(
                        'key' => 'active_access',
                        'label' => 'Active Access',
                        'class' => 'is-active',
                        'effective' => true,
                    );
                }

                return array(
                    'key' => 'verified',
                    'label' => 'Verified',
                    'class' => 'is-inactive',
                    'effective' => false,
                );
            }
            if ($identity === 'verified' && $factorId <= 0) {
                return array(
                    'key' => 'needs_review',
                    'label' => 'Needs Review',
                    'class' => 'is-inactive',
                    'effective' => false,
                );
            }

            return array(
                'key' => 'pending_verification',
                'label' => 'Pending Verification',
                'class' => 'is-inactive',
                'effective' => false,
            );
        }

        if ($accountKind === 'review_customer' || $accountKind === 'relationship_unavailable') {
            return array(
                'key' => 'needs_review',
                'label' => 'Needs Review',
                'class' => 'is-inactive',
                'effective' => false,
            );
        }

        if ($role === 'customer' || $role === 'developer' || $role === 'admin') {
            if ($factorId <= 0 && strtolower(trim((string) ($row['identity_source'] ?? ''))) === 'efactor') {
                return array(
                    'key' => 'needs_review',
                    'label' => 'Needs Review',
                    'class' => 'is-inactive',
                    'effective' => false,
                );
            }
            if ($role === 'developer' && $softStatus === 'inactive') {
                return array(
                    'key' => 'suspended',
                    'label' => 'Suspended',
                    'class' => 'is-inactive',
                    'effective' => false,
                );
            }

            return array(
                'key' => 'active',
                'label' => 'Active',
                'class' => 'is-active',
                'effective' => $factorId > 0 || $role === 'admin',
            );
        }

        return array(
            'key' => 'active',
            'label' => 'Active',
            'class' => 'is-active',
            'effective' => false,
        );
    }

    /**
     * Save Lead/Junior developer role permission defaults.
     * Lead may edit Junior Developer only. Admin may edit Lead and Junior.
     * Does not rewrite unposted keys and never clears user assignments.
     */
    public function updateRoleMatrix()
    {
        $access = $this->requireAdminAccess('manage_roles_permissions');

        if ($access !== true) {
            return $access;
        }

        $actorContext = $this->getAPIGuideContext();
        $leadScoped = $this->accessService->isLeadDeveloperContext($actorContext);

        $roleKey = strtolower(trim((string) $this->request->getPost('role_key')));
        if ($leadScoped) {
            if ($roleKey !== 'junior_developer') {
                return redirect()
                    ->to(site_url('api-guide/admin/roles-permissions?tab=matrix'))
                    ->with('ag_error', 'Lead Developers may edit Junior Developer permissions only.');
            }
        } elseif (!in_array($roleKey, array('lead_developer', 'junior_developer'), true)) {
            return redirect()
                ->to(site_url('api-guide/admin/roles-permissions?tab=matrix'))
                ->with('ag_error', 'Only Lead Developer and Junior Developer role defaults can be edited.');
        }

        if (!$this->accessService->isActiveDeveloperRoleKey($roleKey)) {
            return redirect()
                ->to(site_url('api-guide/admin/roles-permissions?tab=matrix'))
                ->with('ag_error', 'Developer role catalogue is not ready.');
        }

        $definitions = $this->accessService->permissionDefinitions();
        $posted = $this->request->getPost('permissions');
        $posted = is_array($posted) ? $posted : array();
        $protectedKeys = array(
            'manage_roles_permissions' => true,
            'use_preview' => true,
        );

        $map = array();
        foreach ($definitions as $key => $definition) {
            $key = trim((string) $key);
            if ($key === '' || isset($protectedKeys[$key])) {
                continue;
            }
            if ($key === 'edit_module' || $key === 'archive_api') {
                continue;
            }
            $map[$key] = !empty($posted[$key]);
        }

        if (empty($map)) {
            return redirect()
                ->to(site_url('api-guide/admin/roles-permissions?tab=matrix'))
                ->with('ag_error', 'No editable permissions were submitted.');
        }

        $roleModel = new \App\Models\APIGuide\APIGuideDeveloperRoleModel();
        if (!$roleModel->replacePermissionMap($roleKey, $map)) {
            return redirect()
                ->to(site_url('api-guide/admin/roles-permissions?tab=matrix'))
                ->with('ag_error', 'Unable to save role permissions.');
        }

        $this->recordAudit(
            'developer.role_matrix_update',
            array(
                'resource_type' => 'developer_role',
                'resource_id' => $roleKey,
                'metadata' => array(
                    'role_key' => $roleKey,
                    'permission_keys' => array_keys($map),
                ),
            )
        );

        return redirect()
            ->to(site_url('api-guide/admin/roles-permissions?tab=matrix'))
            ->with('ag_success', 'Role permissions updated.');
    }

    public function updateUserRole($id)
    {
        $access = $this->requireAdminAccess('manage_roles_permissions');

        if ($access !== true) {
            return $access;
        }

        $actorContext = $this->getAPIGuideContext();
        $leadScoped = $this->accessService->isLeadDeveloperContext($actorContext);

        $users = new APIGuideUserModel();
        $user = $users->findById((int) $id);
        if (empty($user)) {
            return $this->redirectRolesPermissionsUser(
                0,
                'ag_error',
                'API Guide user not found.'
            );
        }

        if (!$this->accessService->canManageRolesTarget($actorContext, $user)) {
            return $this->redirectRolesPermissionsUser(
                0,
                'ag_error',
                'Lead Developers can manage Junior Developers only.'
            );
        }

        if ((int) ($user['efactor_user_id'] ?? 0) === 177) {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                'Praful Shah / E-Factor user 177 is the protected API Guide administrator.'
            );
        }

        $relationshipBlock = $this->relationshipChangeBlock((int) $id);
        if ($relationshipBlock !== '') {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                $relationshipBlock
            );
        }

        /*
         * Lead: Junior Developers only. Role stays Junior; software
         * assignments may be updated. No promotion / demotion.
         */
        if ($leadScoped) {
            if (!$this->accessService->isJuniorDeveloperUser($user)) {
                return $this->redirectRolesPermissionsUser(
                    0,
                    'ag_error',
                    'Lead Developers can manage Junior Developers only.'
                );
            }

            $softwareResult = $this->saveJuniorSoftwareAssignmentsFromPost((int) $id);
            if ($softwareResult !== true) {
                return $this->redirectRolesPermissionsUser(
                    (int) $id,
                    'ag_error',
                    is_string($softwareResult)
                        ? $softwareResult
                        : 'Unable to save Junior Developer software assignments.'
                );
            }

            $this->recordAudit(
                'developer.software_access_update',
                array(
                    'resource_type' => 'api_guide_user',
                    'resource_id' => (string) ((int) $id),
                    'metadata' => array(
                        'access_save_mode' => 'lead_assign_role',
                        'assign_role' => 'junior_developer',
                    ),
                )
            );

            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_success',
                'Junior Developer software access updated.'
            );
        }

        $assignRole = strtolower(trim((string) $this->request->getPost('assign_role')));
        if ($assignRole === '') {
            $legacy = strtolower(trim((string) $this->request->getPost('role')));
            if ($legacy === 'developer') {
                $assignRole = 'lead_developer';
            } else {
                $assignRole = $legacy;
            }
        }

        if (!in_array(
            $assignRole,
            array('admin', 'lead_developer', 'junior_developer', 'customer'),
            true
        )) {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                'Invalid API Guide role.'
            );
        }

        /*
         * Admin / Lead / Junior require a linked Factor identity.
         * Local api_guide identities may remain Customer only.
         */
        $efactorUserId = (int) ($user['efactor_user_id'] ?? 0);
        if (
            in_array($assignRole, array('admin', 'lead_developer', 'junior_developer'), true)
            && $efactorUserId <= 0
        ) {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                'Admin, Lead Developer and Junior Developer require a verified E-Factor identity.'
            );
        }

        if (!$users->assignGuideRole((int) $id, $assignRole)) {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                'Unable to update API Guide role.'
            );
        }

        if ($users->permissionTableReady()) {
            $users->clearPermissionOverrides((int) $id);
        }

        if ($assignRole === 'junior_developer') {
            $softwareResult = $this->saveJuniorSoftwareAssignmentsFromPost((int) $id);
            if ($softwareResult !== true) {
                return $this->redirectRolesPermissionsUser(
                    (int) $id,
                    'ag_error',
                    is_string($softwareResult)
                        ? $softwareResult
                        : 'Unable to save Junior Developer software assignments.'
                );
            }
        } elseif ($this->accessService->developerModuleAccessTableReady()) {
            // Non-Junior roles do not use software assignments.
            $this->accessService->developerModuleAccessModel()
                ->deactivateAllForUser((int) $id);
        }

        $this->recordAudit(
            'access.role_update',
            array(
                'resource_type' => 'api_guide_user',
                'resource_id' => (string) ((int) $id),
                'metadata' => array(
                    'assign_role' => $assignRole,
                    'efactor_user_id' => $efactorUserId,
                ),
            )
        );

        return $this->redirectRolesPermissionsUser(
            (int) $id,
            'ag_success',
            'API Guide role updated.'
        );
    }

    /**
     * Persist Junior software checkboxes from Assign Role POST.
     * Preserves inactive assignment history via replaceAssignments.
     *
     * @param int $userId
     * @return true|string
     */
    protected function saveJuniorSoftwareAssignmentsFromPost($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return 'API Guide user not found.';
        }

        if (!$this->accessService->developerModuleAccessTableReady()) {
            return 'Apply api_guide_developer_module_access_patch.sql before assigning Junior software access.';
        }

        $postedModules = $this->request->getPost('assigned_module_ids');
        $postedModules = is_array($postedModules) ? $postedModules : array();
        $allowedSoftware = array();
        try {
            foreach (
                (new \App\Models\APIGuide\APIGuideCatalogModel())
                    ->getAssignableSoftwareModules() as $software
            ) {
                $sid = (int) ($software['id'] ?? 0);
                if ($sid > 0) {
                    $allowedSoftware[$sid] = true;
                }
            }
        } catch (\Throwable $e) {
            $allowedSoftware = array();
        }

        $assignedModuleIds = array();
        foreach ($postedModules as $postedId) {
            $postedId = (int) $postedId;
            if ($postedId > 0 && !empty($allowedSoftware[$postedId])) {
                $assignedModuleIds[$postedId] = $postedId;
            }
        }

        if (
            !$this->accessService->developerModuleAccessModel()
                ->replaceAssignments($userId, array_values($assignedModuleIds))
        ) {
            return 'Unable to save Junior Developer software assignments.';
        }

        return true;
    }

    public function deactivateSoftwareAccess($id)
    {
        return $this->setJuniorSoftwareAccessStatus($id, 'inactive');
    }

    public function reactivateSoftwareAccess($id)
    {
        return $this->setJuniorSoftwareAccessStatus($id, 'active');
    }

    /**
     * Toggle Junior Developer software-management access without changing
     * account status, role, permissions or saved software assignments.
     *
     * @param int    $id
     * @param string $status
     * @return mixed
     */
    protected function setJuniorSoftwareAccessStatus($id, $status)
    {
        $access = $this->requireAdminAccess('manage_roles_permissions');

        if ($access !== true) {
            return $access;
        }

        $status = strtolower(trim((string) $status));
        if (!in_array($status, array('active', 'inactive'), true)) {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                'Invalid software access status.'
            );
        }

        $actorContext = $this->getAPIGuideContext();
        $users = new APIGuideUserModel();
        $user = $users->findById((int) $id);

        if (empty($user)) {
            return $this->redirectRolesPermissionsUser(
                0,
                'ag_error',
                'API Guide user not found.'
            );
        }

        if (!$this->accessService->canManageRolesTarget($actorContext, $user)) {
            return $this->redirectRolesPermissionsUser(
                0,
                'ag_error',
                'Lead Developers can manage Junior Developers only.'
            );
        }

        if (!$this->accessService->isJuniorDeveloperUser($user)) {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                'Software Access applies to Junior Developers only.'
            );
        }

        if (!$users->softwareAccessStatusColumnReady()) {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                'Software access status storage is not ready.'
            );
        }

        if (!$users->setSoftwareAccessStatus((int) $id, $status)) {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                'Unable to update software access.'
            );
        }

        $this->recordAudit(
            $status === 'active'
                ? 'developer.software_access_reactivate'
                : 'developer.software_access_deactivate',
            array(
                'resource_type' => 'api_guide_user',
                'resource_id' => (string) ((int) $id),
                'metadata' => array(
                    'software_access_status' => $status,
                    'assignments_preserved' => true,
                ),
            )
        );

        return $this->redirectRolesPermissionsUser(
            (int) $id,
            'ag_success',
            $status === 'active'
                ? 'Junior Developer software access reactivated.'
                : 'Junior Developer software access deactivated.'
        );
    }

    public function updateUserAccess($id)
    {
        $access = $this->requireAdminAccess('manage_roles_permissions');

        if ($access !== true) {
            return $access;
        }

        $actorContext = $this->getAPIGuideContext();
        $leadScoped = $this->accessService->isLeadDeveloperContext($actorContext);

        $users = new APIGuideUserModel();
        $user = $users->findById((int) $id);

        if (empty($user)) {
            return $this->redirectRolesPermissionsUser(
                0,
                'ag_error',
                'API Guide user not found.'
            );
        }

        if (!$this->accessService->canManageRolesTarget($actorContext, $user)) {
            return $this->redirectRolesPermissionsUser(
                0,
                'ag_error',
                'Lead Developers can manage Junior Developers only.'
            );
        }

        $relationshipBlock = $this->relationshipChangeBlock((int) $id);
        if ($relationshipBlock !== '') {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                $relationshipBlock
            );
        }

        // Praful / E-Factor 177 remains the protected recovery administrator.
        if ((int) ($user['efactor_user_id'] ?? 0) === 177) {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                'Praful Shah / E-Factor user 177 is the protected API Guide administrator.'
            );
        }

        if (!$users->permissionTableReady()) {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                'Apply the ag_user_permissions database patch before saving user permissions.'
            );
        }

        /*
         * Main user type stays as assigned. Developers may also receive a
         * developer_role_key. Save only permission differences from the
         * effective baseline defaults.
         */
        $role = strtolower(trim((string) ($user['role'] ?? 'developer')));
        if (!in_array($role, array('customer', 'developer', 'admin'), true)) {
            $role = 'developer';
        }

        $previousDeveloperRoleKey = strtolower(
            trim((string) ($user['developer_role_key'] ?? ''))
        );
        $developerRoleKey = $previousDeveloperRoleKey;

        if ($role === 'developer' && $users->developerRoleColumnReady()) {
            $postedRoleKey = strtolower(
                trim((string) $this->request->getPost('developer_role_key'))
            );
            $accessSaveModeEarly = strtolower(
                trim((string) $this->request->getPost('access_save_mode'))
            );
            $softwareOnlySave = $leadScoped || $accessSaveModeEarly === 'role_software';

            if ($leadScoped || ($softwareOnlySave && $previousDeveloperRoleKey === 'junior_developer')) {
                // Lead / Assign Software: Junior stays Junior. No promotion.
                $developerRoleKey = 'junior_developer';
            } elseif ($postedRoleKey === '') {
                return $this->redirectRolesPermissionsUser(
                    (int) $id,
                    'ag_error',
                    'Select Lead Developer or Junior Developer.'
                );
            } elseif (!$this->accessService->isActiveDeveloperRoleKey($postedRoleKey)) {
                return $this->redirectRolesPermissionsUser(
                    (int) $id,
                    'ag_error',
                    'Invalid Developer Role. Choose Lead Developer or Junior Developer.'
                );
            } else {
                $developerRoleKey = $postedRoleKey;
            }

            if ($developerRoleKey !== $previousDeveloperRoleKey) {
                if (!$users->setDeveloperRoleKey((int) $id, $developerRoleKey)) {
                    return $this->redirectRolesPermissionsUser(
                        (int) $id,
                        'ag_error',
                        'Unable to update Developer Role.'
                    );
                }

                $user['developer_role_key'] = $developerRoleKey !== ''
                    ? $developerRoleKey
                    : null;

                $this->recordAudit(
                    'developer.role_change',
                    array(
                        'resource_type' => 'api_guide_user',
                        'resource_id' => (string) ((int) $id),
                        'metadata' => array(
                            'api_guide_user_id' => (int) $id,
                            'efactor_user_id' => (int) ($user['efactor_user_id'] ?? 0),
                            'before_developer_role_key' => $previousDeveloperRoleKey !== ''
                                ? $previousDeveloperRoleKey
                                : null,
                            'after_developer_role_key' => $developerRoleKey !== ''
                                ? $developerRoleKey
                                : null,
                        ),
                    )
                );
            }
        }

        /*
         * Junior software assignment (Manage Catalogue scope).
         * Lead ignores assignment for authorization but may clear on promotion.
         */
        $assignedModuleIds = array();
        if ($role === 'developer' && $developerRoleKey === 'junior_developer') {
            if (!$this->accessService->developerModuleAccessTableReady()) {
                return $this->redirectRolesPermissionsUser(
                    (int) $id,
                    'ag_error',
                    'Apply api_guide_developer_module_access_patch.sql before assigning Junior software access.'
                );
            }

            $postedModules = $this->request->getPost('assigned_module_ids');
            $postedModules = is_array($postedModules) ? $postedModules : array();
            $allowedSoftware = array();
            try {
                foreach (
                    (new \App\Models\APIGuide\APIGuideCatalogModel())
                        ->getAssignableSoftwareModules() as $software
                ) {
                    $sid = (int) ($software['id'] ?? 0);
                    if ($sid > 0) {
                        $allowedSoftware[$sid] = true;
                    }
                }
            } catch (\Throwable $e) {
                $allowedSoftware = array();
            }

            foreach ($postedModules as $postedId) {
                $postedId = (int) $postedId;
                if ($postedId > 0 && !empty($allowedSoftware[$postedId])) {
                    $assignedModuleIds[$postedId] = $postedId;
                }
            }

            if (
                !$this->accessService->developerModuleAccessModel()
                    ->replaceAssignments((int) $id, array_values($assignedModuleIds))
            ) {
                return $this->redirectRolesPermissionsUser(
                    (int) $id,
                    'ag_error',
                    'Unable to save Junior Developer software assignments.'
                );
            }
        } elseif (
            $role === 'developer'
            && $developerRoleKey === 'lead_developer'
            && $this->accessService->developerModuleAccessTableReady()
        ) {
            // Lead does not use assignments; keep historical rows inactive.
            $this->accessService->developerModuleAccessModel()
                ->deactivateAllForUser((int) $id);
        }

        /*
         * Lead Developer / role-software modal saves Software Access (and optional
         * Developer Role) without rewriting feature-permission overrides.
         * Junior catalogue defaults and assigned-software restrictions stay intact.
         */
        $accessSaveMode = strtolower(
            trim((string) $this->request->getPost('access_save_mode'))
        );
        $roleSoftwareOnly = $leadScoped || $accessSaveMode === 'role_software';

        $demotedToJunior = (
            $role === 'developer'
            && $developerRoleKey === 'junior_developer'
            && $previousDeveloperRoleKey !== 'junior_developer'
        );

        if ($roleSoftwareOnly) {
            if ($demotedToJunior) {
                $existingOverrides = $users->getPermissionOverrides((int) $id);
                $cleared = array();
                if (array_key_exists('archive_api', $existingOverrides)) {
                    $cleared['archive_api'] = !empty($existingOverrides['archive_api']);
                }
                if (!$users->replacePermissionOverrides((int) $id, $cleared)) {
                    return $this->redirectRolesPermissionsUser(
                        (int) $id,
                        'ag_error',
                        'Unable to reset Developer permission overrides.'
                    );
                }
            }

            $this->recordAudit(
                'developer.software_access_update',
                array(
                    'resource_type' => 'api_guide_user',
                    'resource_id' => (string) ((int) $id),
                    'metadata' => array(
                        'role' => $role,
                        'developer_role_key' => $role === 'developer'
                            ? ($developerRoleKey !== '' ? $developerRoleKey : null)
                            : null,
                        'assigned_module_ids' => $role === 'developer'
                            && $developerRoleKey === 'junior_developer'
                            ? array_values($assignedModuleIds)
                            : null,
                        'permissions_unchanged' => !$demotedToJunior,
                        'access_save_mode' => $leadScoped ? 'lead_software' : 'role_software',
                    ),
                )
            );

            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_success',
                $leadScoped
                    ? 'Junior Developer software access updated.'
                    : 'User role and software access updated.'
            );
        }

        $selected = $this->request->getPost('permissions');
        $selected = is_array($selected) ? $selected : array();
        $selectedMap = array();
        foreach ($selected as $key) {
            $key = trim((string) $key);
            if (
                $key === ''
                || $key === 'use_preview'
                || $key === 'manage_roles_permissions'
            ) {
                continue;
            }
            $selectedMap[$key] = true;
        }

        $definitions = $this->accessService->permissionDefinitions();
        $roleDefaults = $this->accessService->basePermissionsForUser($role, $user);
        $existingOverrides = $users->getPermissionOverrides((int) $id);
        $overrideMap = array();

        if (!$demotedToJunior) {
            foreach ($definitions as $key => $definition) {
                if ($key === 'use_preview' || $key === 'manage_roles_permissions') {
                    continue;
                }

                $roleDefault = !empty($roleDefaults[$key]);
                $selectedAllowed = !empty($selectedMap[$key]);

                // Store only overrides that differ from the baseline default.
                if ($selectedAllowed !== $roleDefault) {
                    $overrideMap[$key] = $selectedAllowed;
                }
            }
        }

        /*
         * Delete API is hidden. Keep any existing archive_api override row
         * instead of dropping it when the rest of the card is saved.
         */
        if (array_key_exists('archive_api', $existingOverrides)) {
            $overrideMap['archive_api'] = !empty($existingOverrides['archive_api']);
        }

        if (!$users->replacePermissionOverrides((int) $id, $overrideMap)) {
            return $this->redirectRolesPermissionsUser(
                (int) $id,
                'ag_error',
                'Unable to save API Guide permissions.'
            );
        }

        $auditAction = $role === 'developer'
            ? 'developer.permissions_update'
            : 'access.permissions_update';

        $this->recordAudit(
            $auditAction,
            array(
                'resource_type' => 'api_guide_user',
                'resource_id' => (string) ((int) $id),
                'metadata' => array(
                    'role' => $role,
                    'developer_role_key' => $role === 'developer'
                        ? ($developerRoleKey !== '' ? $developerRoleKey : null)
                        : null,
                    'assigned_module_ids' => $role === 'developer'
                        && $developerRoleKey === 'junior_developer'
                        ? array_values($assignedModuleIds)
                        : null,
                    'permission_overrides' => $overrideMap,
                ),
            )
        );

        return $this->redirectRolesPermissionsUser(
            (int) $id,
            'ag_success',
            'User permissions updated.'
        );
    }

    /**
     * Return to Roles & Permissions. A positive user id reopens that card only.
     */
    private function redirectRolesPermissionsUser($userId, $flashKey, $message)
    {
        $target = site_url('api-guide/admin/roles-permissions');
        $userId = (int) $userId;

        if ($userId > 0) {
            $target .= '?user=' . $userId;
        }

        return redirect()->to($target)->with($flashKey, $message);
    }

    /**
     * Soft-deactivate a Developer user (status = inactive).
     */
    public function deactivateDeveloper($id)
    {
        $access = $this->requireAdminAccess('manage_roles_permissions');

        if ($access !== true) {
            return $access;
        }

        $actorContext = $this->getAPIGuideContext();
        if ($this->accessService->isLeadDeveloperContext($actorContext)) {
            return redirect()->back()->with(
                'ag_error',
                'Only an API Guide administrator can deactivate Developers.'
            );
        }

        $users = new APIGuideUserModel();
        $user = $users->findById((int) $id);

        if (empty($user) || strtolower((string) ($user['role'] ?? '')) !== 'developer') {
            return redirect()->back()->with('ag_error', 'Developer not found.');
        }

        if ((int) ($user['efactor_user_id'] ?? 0) === 177) {
            return redirect()->back()->with(
                'ag_error',
                'Protected administrator cannot be deactivated.'
            );
        }

        $relationshipBlock = $this->relationshipChangeBlock((int) $id);
        if ($relationshipBlock !== '') {
            return redirect()->back()->with('ag_error', $relationshipBlock);
        }

        if (!$users->deactivateDeveloper((int) $id)) {
            return redirect()->back()->with(
                'ag_error',
                'Unable to deactivate Developer safely.'
            );
        }

        $this->recordAudit(
            'developer.deactivate',
            array(
                'resource_type' => 'api_guide_user',
                'resource_id' => (string) ((int) $id),
                'metadata' => array(
                    'api_guide_user_id' => (int) $id,
                    'efactor_user_id' => (int) ($user['efactor_user_id'] ?? 0),
                    'developer_role_key' => (string) ($user['developer_role_key'] ?? ''),
                    'brand_id' => (int) ($user['brand_id'] ?? 0),
                    'branch_id' => (string) ($user['branch_id'] ?? ''),
                ),
            )
        );

        return redirect()->back()->with('ag_success', 'Developer deactivated.');
    }

    /**
     * Reactivate an inactive Developer. Preserves role key and overrides.
     */
    public function reactivateDeveloper($id)
    {
        $access = $this->requireAdminAccess('manage_roles_permissions');

        if ($access !== true) {
            return $access;
        }

        $actorContext = $this->getAPIGuideContext();
        if ($this->accessService->isLeadDeveloperContext($actorContext)) {
            return redirect()->back()->with(
                'ag_error',
                'Only an API Guide administrator can reactivate Developers.'
            );
        }

        $users = new APIGuideUserModel();
        $user = $users->findById((int) $id);

        if (empty($user) || strtolower((string) ($user['role'] ?? '')) !== 'developer') {
            return redirect()->back()->with('ag_error', 'Developer not found.');
        }

        $relationshipBlock = $this->relationshipChangeBlock((int) $id);
        if ($relationshipBlock !== '') {
            return redirect()->back()->with('ag_error', $relationshipBlock);
        }

        $updated = $users->reactivateDeveloper((int) $id);

        if (empty($updated)) {
            return redirect()->back()->with(
                'ag_error',
                'Unable to reactivate Developer safely.'
            );
        }

        $this->recordAudit(
            'developer.reactivate',
            array(
                'resource_type' => 'api_guide_user',
                'resource_id' => (string) ((int) $id),
                'metadata' => array(
                    'api_guide_user_id' => (int) $id,
                    'efactor_user_id' => (int) ($updated['efactor_user_id'] ?? 0),
                    'developer_role_key' => (string) ($updated['developer_role_key'] ?? ''),
                    'brand_id' => (int) ($updated['brand_id'] ?? 0),
                    'branch_id' => (string) ($updated['branch_id'] ?? ''),
                ),
            )
        );

        return redirect()->back()->with('ag_success', 'Developer reactivated.');
    }

    /**
     * Admin JSON: look up an existing E-Factor user for Customer provisioning.
     * Real Admin only. Preview / Developer / Customer are denied.
     */
    public function findCustomerUser()
    {
        $gate = $this->requireRealAdminJson();

        if ($gate !== true) {
            return $gate;
        }

        $lookup = trim((string) $this->request->getPost('lookup'));

        if ($lookup === '') {
            return $this->customerJson(
                array(
                    'ok' => false,
                    'code' => 'not_found',
                    'message' => 'User not found.',
                ),
                404
            );
        }

        $result = $this->customerProvisionService->findEfactorUser(
            $lookup,
            $this->getAPIGuideContext()
        );

        $status = !empty($result['ok']) ? 200 : $this->customerErrorStatus($result);

        return $this->customerJson($result, $status);
    }

    /**
     * Admin JSON: branches for Add Customer after brand selection.
     * Uses the selected E-Factor user's Factor membership for that brand.
     */
    public function customerBranches()
    {
        $gate = $this->requireRealAdminJson();

        if ($gate !== true) {
            return $gate;
        }

        $efactorUserId = (int) $this->request->getPost('efactor_user_id');
        $brandId = strtoupper(trim((string) $this->request->getPost('brand_id')));

        $result = $this->customerProvisionService->branchesForCustomerBrand(
            $efactorUserId,
            $brandId
        );

        $status = !empty($result['ok']) ? 200 : $this->customerErrorStatus($result);

        return $this->customerJson($result, $status);
    }

    /**
     * Admin JSON: create an API Guide Customer for a verified E-Factor user.
     * brand_id and branch_id come from the Add Customer form (Factor membership).
     * branch_id POST value is kept as a string (alphanumeric branch_code).
     */
    public function createCustomer()
    {
        $gate = $this->requireRealAdminJson();

        if ($gate !== true) {
            return $gate;
        }

        $efactorUserId = (int) $this->request->getPost('efactor_user_id');
        $brandId = strtoupper(trim((string) $this->request->getPost('brand_id')));
        $branchKey = trim((string) $this->request->getPost('branch_id'));

        $result = $this->customerProvisionService->createCustomer(
            $efactorUserId,
            $brandId,
            $branchKey,
            $this->getAPIGuideContext()
        );

        if (empty($result['ok'])) {
            return $this->customerJson(
                $result,
                $this->customerErrorStatus($result)
            );
        }

        $this->recordAudit(
            'customer.create',
            array(
                'resource_type' => 'api_guide_user',
                'resource_id' => (string) ((int) ($result['api_guide_user_id'] ?? 0)),
                'status' => 'success',
                'metadata' => array(
                    'api_guide_user_id' => (int) ($result['api_guide_user_id'] ?? 0),
                    'efactor_user_id' => (int) ($result['efactor_user_id'] ?? 0),
                    'brand_id' => (string) ($result['brand_id'] ?? ''),
                    'branch_id' => (string) ($result['branch_id'] ?? ''),
                    'branch_code' => (string) ($result['branch_code'] ?? ''),
                ),
            )
        );

        return $this->customerJson(
            array(
                'ok' => true,
                'message' => 'Customer added successfully.',
                'api_guide_user_id' => (int) ($result['api_guide_user_id'] ?? 0),
            ),
            200
        );
    }

    /**
     * Admin: soft-deactivate an API Guide Customer (status = inactive).
     */
    public function deactivateCustomer($id)
    {
        $gate = $this->requireRealAdminJson();

        if ($gate !== true) {
            // Form posts from Roles & Permissions expect redirect, not JSON.
            if (!$this->isCustomerJsonRequest()) {
                return redirect()
                    ->back()
                    ->with('ag_error', 'Unable to add Customer safely.');
            }

            return $gate;
        }

        $result = $this->customerProvisionService->deactivateCustomer((int) $id);

        if (empty($result['ok'])) {
            if (!$this->isCustomerJsonRequest()) {
                return redirect()
                    ->back()
                    ->with(
                        'ag_error',
                        (string) ($result['message'] ?? 'Unable to add Customer safely.')
                    );
            }

            return $this->customerJson(
                $result,
                $this->customerErrorStatus($result)
            );
        }

        $this->recordAudit(
            'customer.deactivate',
            array(
                'resource_type' => 'api_guide_user',
                'resource_id' => (string) ((int) ($result['api_guide_user_id'] ?? 0)),
                'status' => 'success',
                'metadata' => array(
                    'api_guide_user_id' => (int) ($result['api_guide_user_id'] ?? 0),
                    'efactor_user_id' => (int) ($result['efactor_user_id'] ?? 0),
                    'brand_id' => (int) ($result['brand_id'] ?? 0),
                    'branch_id' => (string) ($result['branch_id'] ?? ''),
                ),
            )
        );

        if (!$this->isCustomerJsonRequest()) {
            return redirect()
                ->back()
                ->with('ag_success', 'Customer deactivated.');
        }

        return $this->customerJson(
            array(
                'ok' => true,
                'message' => 'Customer deactivated.',
                'api_guide_user_id' => (int) ($result['api_guide_user_id'] ?? 0),
            ),
            200
        );
    }

    /**
     * Admin: reactivate an inactive API Guide Customer (no duplicate insert).
     */
    public function reactivateCustomer($id)
    {
        $gate = $this->requireRealAdminJson();

        if ($gate !== true) {
            if (!$this->isCustomerJsonRequest()) {
                return redirect()
                    ->back()
                    ->with('ag_error', 'Unable to add Customer safely.');
            }

            return $gate;
        }

        $brandId = strtoupper(trim((string) $this->request->getPost('brand_id')));
        $branchKey = trim((string) $this->request->getPost('branch_id'));

        $result = $this->customerProvisionService->reactivateCustomer(
            (int) $id,
            $brandId,
            $branchKey,
            $this->getAPIGuideContext()
        );

        if (empty($result['ok'])) {
            if (!$this->isCustomerJsonRequest()) {
                return redirect()
                    ->back()
                    ->with(
                        'ag_error',
                        (string) ($result['message'] ?? 'Unable to add Customer safely.')
                    );
            }

            return $this->customerJson(
                $result,
                $this->customerErrorStatus($result)
            );
        }

        $this->recordAudit(
            'customer.reactivate',
            array(
                'resource_type' => 'api_guide_user',
                'resource_id' => (string) ((int) ($result['api_guide_user_id'] ?? 0)),
                'status' => 'success',
                'metadata' => array(
                    'api_guide_user_id' => (int) ($result['api_guide_user_id'] ?? 0),
                    'efactor_user_id' => (int) ($result['efactor_user_id'] ?? 0),
                    'brand_id' => (int) ($result['brand_id'] ?? 0),
                    'branch_id' => (string) ($result['branch_id'] ?? ''),
                ),
            )
        );

        if (!$this->isCustomerJsonRequest()) {
            return redirect()
                ->back()
                ->with('ag_success', 'Customer reactivated.');
        }

        return $this->customerJson(
            array(
                'ok' => true,
                'message' => 'Customer reactivated.',
                'api_guide_user_id' => (int) ($result['api_guide_user_id'] ?? 0),
            ),
            200
        );
    }

    /**
     * Enforce real Admin role for Customer provisioning JSON routes.
     * Does not trust preview/display context or client-supplied brand.
     *
     * @return true|\CodeIgniter\HTTP\ResponseInterface
     */
    protected function requireRealAdminJson()
    {
        $context = $this->getAPIGuideContext();

        if (empty($context['authenticated'])) {
            return $this->customerJson(
                array(
                    'ok' => false,
                    'code' => 'denied',
                    'message' => 'Unable to add Customer safely.',
                ),
                401
            );
        }

        $realType = $this->getRealAPIGuideAccessType($context);

        if ($realType !== 'admin') {
            return $this->customerJson(
                array(
                    'ok' => false,
                    'code' => 'denied',
                    'message' => 'Unable to add Customer safely.',
                ),
                403
            );
        }

        if (!$this->accessService->can($context, 'manage_roles_permissions')) {
            return $this->customerJson(
                array(
                    'ok' => false,
                    'code' => 'denied',
                    'message' => 'Unable to add Customer safely.',
                ),
                403
            );
        }

        return true;
    }

    /**
     * @param array $payload
     * @param int   $status
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function customerJson(array $payload, $status = 200)
    {
        if (!array_key_exists('csrf_hash', $payload) && function_exists('csrf_hash')) {
            $payload['csrf_hash'] = (string) csrf_hash();
        }

        return $this->response
            ->setStatusCode((int) $status)
            ->setJSON($payload);
    }

    /**
     * Block a role or account write when the employee relationship cannot
     * be read, when the user is a linked employee, or when a Customer still
     * needs identity review. Returns an empty string when the write may continue.
     *
     * @param int $userId
     * @return string
     */
    protected function relationshipChangeBlock($userId)
    {
        $userId = (int) $userId;
        $lookup = (new \App\Models\APIGuide\APIGuideCustomerTeamModel())->loadAccountLinks();
        if (empty($lookup['ok'])) {
            $message = trim((string) ($lookup['message'] ?? ''));

            return $message !== ''
                ? $message
                : 'Employee relationships could not be loaded. Role and account changes are disabled until this check succeeds.';
        }

        $links = isset($lookup['links']) && is_array($lookup['links']) ? $lookup['links'] : array();
        if ($userId > 0 && isset($links[$userId]) && is_array($links[$userId])) {
            $parentName = trim((string) ($links[$userId]['parent_name'] ?? ''));

            return $parentName !== ''
                ? 'This account is an employee of ' . $parentName . ' and cannot be managed as an independent Customer.'
                : 'This account is a linked customer employee and cannot be managed as an independent Customer.';
        }

        if ($userId <= 0) {
            return '';
        }

        $user = (new APIGuideUserModel())->findById($userId);
        $role = strtolower(trim((string) ($user['role'] ?? '')));
        $efactorRaw = $user['efactor_user_id'] ?? null;
        $efactorId = ($efactorRaw === null || $efactorRaw === '') ? 0 : (int) $efactorRaw;
        if ($role === 'customer' && $efactorId <= 0) {
            return 'This Customer needs review. Account changes stay blocked until the E-Factor identity and team relationship are verified.';
        }

        return '';
    }

    /**
     * @param array $result
     * @return int
     */
    protected function customerErrorStatus(array $result)
    {
        $code = (string) ($result['code'] ?? '');

        if ($code === 'not_found') {
            return 404;
        }

        if (
            $code === 'exists' ||
            $code === 'inactive' ||
            $code === 'inactive_exists' ||
            $code === 'invalid_branch' ||
            $code === 'team_employee' ||
            $code === 'needs_review' ||
            $code === 'relationship_unavailable'
        ) {
            return 409;
        }

        if ($code === 'denied') {
            return 403;
        }

        return 400;
    }

    /**
     * @return bool
     */
    protected function isCustomerJsonRequest()
    {
        $accept = strtolower((string) $this->request->getHeaderLine('Accept'));
        $requestedWith = strtolower(
            (string) $this->request->getHeaderLine('X-Requested-With')
        );

        return strpos($accept, 'application/json') !== false
            || $requestedWith === 'xmlhttprequest';
    }
}
