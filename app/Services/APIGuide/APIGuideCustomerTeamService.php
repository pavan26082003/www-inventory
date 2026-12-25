<?php

namespace App\Services\APIGuide;

use App\Models\APIGuide\APIGuideCustomerTeamModel;
use App\Models\APIGuide\APIGuideUserModel;

/**
 * Customer company owners and admins invite API Guide-only team users.
 *
 * Writes api_guide_db only. Never creates an E-Factor ERP account.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideCustomerTeamService
{
    /** @var APIGuideCustomerTeamModel */
    protected $team;

    /** @var APIGuideUserModel */
    protected $users;

    /** @var APIGuideAccessService */
    protected $access;

    /** @var APIGuideCatalogService */
    protected $catalog;

    public function __construct()
    {
        $this->team = new APIGuideCustomerTeamModel();
        $this->users = new APIGuideUserModel();
        $this->access = new APIGuideAccessService();
        $this->catalog = new APIGuideCatalogService();
    }

    public function tablesReady()
    {
        return $this->team->tablesReady();
    }

    /**
     * Software the inviting customer can currently see, excluding platform APIs.
     *
     * @return array<int, array<string, mixed>>
     */
    public function assignableSoftware(array $context)
    {
        if (!$this->access->canManageCustomerTeam($context)) {
            return array();
        }

        // Employee Directory Assign Software lists only the company's
        // active Control Center / Factor subscriptions — never the full
        // catalogue, even for ERP owners who otherwise see all docs.
        $visible = $this->access->filterSubscribedCatalogSoftware(
            $context,
            $this->catalog->allModules()
        );
        $software = array();

        foreach ($visible as $module) {
            if (!is_array($module) || !empty($module['is_platform'])) {
                continue;
            }

            $slug = strtolower(trim((string) ($module['slug'] ?? '')));
            $id = (int) ($module['id'] ?? 0);

            if ($id <= 0 || $slug === '' || $slug === 'users') {
                continue;
            }

            $software[] = array(
                'id' => $id,
                'name' => trim((string) ($module['name'] ?? 'Software')),
                'slug' => $slug,
            );
        }

        usort($software, function ($left, $right) {
            return strcasecmp(
                (string) ($left['name'] ?? ''),
                (string) ($right['name'] ?? '')
            );
        });

        return $software;
    }

    public function membersForCompany(array $context)
    {
        if (!$this->access->canManageCustomerTeam($context)) {
            return array();
        }

        $scope = (new APIGuideCustomerDirectoryScope())->resolve($context);
        if (empty($scope['ok'])) {
            return array();
        }
        $rows = $this->team->listForCompany(
            (int) ($scope['company_user_id'] ?? 0),
            (string) ($scope['brand_id'] ?? '')
        );
        $guard = new APIGuideCustomerDirectoryScope();
        $allowed = $this->assignableSoftware($context);
        $allowedNames = array();

        foreach ($allowed as $software) {
            $allowedNames[(int) $software['id']] = (string) $software['name'];
        }

        $members = array();

        foreach ($rows as $row) {
            if (!is_array($row) || !$guard->memberVisible($scope, $row)) {
                continue;
            }

            $stored = $this->team->assignedModuleIds((int) ($row['id'] ?? 0));
            $effectiveIds = $this->access->intersectSoftwareIds(
                $stored,
                array_keys($allowedNames)
            );
            $names = array();

            foreach ($effectiveIds as $moduleId) {
                if (isset($allowedNames[$moduleId])) {
                    $names[] = $allowedNames[$moduleId];
                }
            }

            $status = strtolower(trim((string) ($row['status'] ?? '')));
            $inviteState = strtolower(trim((string) ($row['invitation_status'] ?? '')));
            $identityStatus = strtolower(trim((string) ($row['identity_status'] ?? 'not_registered')));
            if ($identityStatus === 'invitation_sent') {
                $identityStatus = 'not_registered';
            }
            $invitation = 'Not Sent';
            if ($inviteState === 'failed') {
                $invitation = 'Failed';
            } elseif (in_array($inviteState, array('pending', 'accepted', 'sent'), true)) {
                $invitation = 'Sent';
            }

            $phone = trim((string) ($row['phone'] ?? ''));
            if ($phone === '') {
                $phone = trim((string) ($row['mobile'] ?? ''));
            }

            $members[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'child_id' => (int) ($row['child_ag_user_id'] ?? 0),
                'name' => trim((string) ($row['display_name'] ?? '')),
                'email' => trim((string) ($row['email'] ?? '')),
                'phone' => $phone,
                'department' => trim((string) ($row['department'] ?? '')),
                'designation' => trim((string) ($row['designation'] ?? '')),
                'software_names' => $names,
                'assigned_ids' => $effectiveIds,
                'invitation' => $invitation,
                'identity_status' => $identityStatus,
                'identity_label' => $this->identityLabel($identityStatus),
                'login_label' => $identityStatus === 'needs_verify'
                    ? 'Logged in — confirm Factor ID'
                    : ($identityStatus === 'verified' ? 'Logged In' : ''),
                'invitation_status' => $inviteState,
                'factor_id' => (int) ($row['efactor_user_id'] ?? 0),
                'pending_factor_id' => (int) ($row['pending_factor_user_id'] ?? 0),
                'erp_user_id' => (int) ($row['erp_user_id'] ?? 0),
                'role_name' => 'API Viewer',
                'access_level' => 'viewer',
                'first_login_at' => trim((string) ($row['first_login_at'] ?? '')),
                'last_login_at' => trim((string) ($row['last_login_at'] ?? '')),
                'account_status' => $status === 'active' ? 'Active' : 'Inactive',
                'can_invite' => $status === 'active' && $identityStatus === 'not_registered' && $invitation === 'Not Sent',
                'can_resend' => $status === 'active' && $identityStatus === 'not_registered' && in_array($invitation, array('Sent', 'Failed'), true),
                'can_confirm' => $status === 'active' && $identityStatus === 'needs_verify',
                'can_delete' => true,
                'can_deactivate' => $status === 'active' && $identityStatus === 'verified',
                'can_reactivate' => $status === 'inactive',
            );
        }

        return $members;
    }

    /**
     * @param array $postedIds
     * @return array ok, message, module_ids
     */
    public function validateSoftwareSelection(array $context, array $postedIds)
    {
        $allowed = array();

        foreach ($this->assignableSoftware($context) as $software) {
            $allowed[(int) $software['id']] = true;
        }

        $chosen = array();

        foreach ($postedIds as $id) {
            $id = (int) $id;

            if ($id <= 0) {
                continue;
            }

            if (!isset($allowed[$id])) {
                return array(
                    'ok' => false,
                    'message' => 'Software access is outside this customer account.',
                    'module_ids' => array(),
                );
            }

            $chosen[$id] = $id;
        }

        if (empty($chosen)) {
            return array(
                'ok' => false,
                'message' => 'Select at least one software.',
                'module_ids' => array(),
            );
        }

        return array(
            'ok' => true,
            'message' => '',
            'module_ids' => array_values($chosen),
        );
    }

    /**
     * @return array ok, message, child_id, member_id, email, name, software_ids, invite_url
     */
    public function invite(array $context, $name, $email, array $postedIds, $acceptBaseUrl, $phone = '', $department = '', $designation = '', array $options = array())
    {
        if (!$this->access->canManageCustomerTeam($context) || !$this->tablesReady()) {
            return $this->fail('Only the primary Customer can add an employee.');
        }
        $scope = (new APIGuideCustomerDirectoryScope())->resolve($context);
        $injected = (new APIGuideCustomerDirectoryScope())->rejectInjectedScope($scope, $options);
        if ($injected !== null) {
            return $this->fail((string) ($injected['message'] ?? 'Submitted company scope was rejected.'), !empty($injected['scope_denied']));
        }

        $name = trim(strip_tags((string) $name));
        $email = strtolower(trim((string) $email));

        if ($name === '' || strlen($name) > 150) {
            return $this->fail('Name is required.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('Valid email is required.');
        }

        $selection = $this->validateSoftwareSelection($context, $postedIds);

        if (empty($selection['ok'])) {
            return $this->fail((string) ($selection['message'] ?? 'Select at least one software.'));
        }

        $accessChoice = $this->fixedViewerAccess();

        $existing = $this->team->findUserByEmail($email);

        if (!empty($existing)) {
            $existingChildId = (int) ($existing['id'] ?? 0);
            $existingMember = $this->team->findByChildUserId($existingChildId);
            $sameCompany = (int) ($existingMember['company_ag_user_id'] ?? 0) === (int) ($scope['company_user_id'] ?? 0)
                && strtoupper(trim((string) ($existingMember['brand_id'] ?? ''))) === (string) ($scope['brand_id'] ?? '')
                && (new APIGuideCustomerDirectoryScope())->branchVisible($scope, (string) ($existingMember['branch_id'] ?? ''));

            if ($sameCompany && !empty($existingMember['id'])) {
                if (!empty($options['send_invitation'])) {
                    return $this->sendAppInvitation($context, (int) $existingMember['id'], true);
                }

                return $this->fail('This email already has API Guide access.');
            }

            return $this->fail('This email already has API Guide access.');
        }

        $companyUserId = (int) ($scope['company_user_id'] ?? 0);
        $brandId = (string) ($scope['brand_id'] ?? '');
        $branchId = (string) ($scope['branch_id'] ?? '');

        if ($companyUserId <= 0 || $brandId === '') {
            return $this->fail('Unable to add this employee.');
        }

        $now = date('Y-m-d H:i:s');
        $parts = preg_split('/\s+/', $name, 2);
        $first = isset($parts[0]) ? $parts[0] : $name;
        $last = isset($parts[1]) ? $parts[1] : null;
        $db = \Config\APIGuide_Database::ci();
        $db->transStart();

        try {
            // Auth row without password/accept token — employees use E-Factor sign-in/register.
            $childId = $this->team->insertInvite(
            array(
                'efactor_user_id' => null,
                'brand_id' => $brandId,
                'branch_id' => $branchId !== '' ? $branchId : null,
                'identity_source' => 'api_guide',
                'first_name' => $first,
                'last_name' => $last,
                'display_name' => $name,
                'email' => $email,
                'role' => 'customer',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ),
            array(
                'company_ag_user_id' => $companyUserId,
                'brand_id' => $brandId,
                'branch_id' => $branchId !== '' ? $branchId : '',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ),
            array(
                'password_hash' => null,
                'invite_token_hash' => null,
                'invite_expires_at' => null,
                'password_set_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ),
            $selection['module_ids']
            );
        } catch (\Throwable $e) {
            $db->transRollback();
            error_log('API Guide team invite insert failed: ' . $e->getMessage());

            return $this->fail('Unable to add this employee.');
        }

        if ($childId <= 0) {
            $db->transRollback();
            error_log('API Guide team invite insert failed: no user id was returned.');

            return $this->fail('Unable to add this employee.');
        }

        // Store selections as Pending Access until Confirm Employee activates them.
        $createdMember = $this->team->findByChildUserId((int) $childId);
        if (!empty($createdMember['id'])) {
            $this->team->replaceSoftware(
                (int) $createdMember['id'],
                $selection['module_ids'],
                'pending'
            );
        }

        $lookup = (new APIGuideFactorIdentityService())->verify(
            (int) ($options['factor_user_id'] ?? 0),
            $email,
            $phone,
            $name
        );
        $found = !empty($lookup['found']) && !empty($lookup['usable']);
        $pendingFactor = $found ? (int) ($lookup['user']['id'] ?? 0) : 0;
        if ($found && $pendingFactor > 0) {
            $this->team->linkFactorIdentity($childId, $pendingFactor);
        }
        $this->team->saveIdentity($childId, array(
            'phone' => $this->cleanProfileValue($phone, 30) !== '' ? $this->cleanProfileValue($phone, 30) : null,
            'department' => $this->cleanProfileValue($department, 120) !== '' ? $this->cleanProfileValue($department, 120) : null,
            'designation' => $this->cleanProfileValue($designation, 120) !== '' ? $this->cleanProfileValue($designation, 120) : null,
            'identity_status' => $found ? 'verified' : 'not_registered',
            'invitation_status' => 'not_sent',
            'pending_factor_user_id' => $pendingFactor > 0 ? $pendingFactor : null,
            'last_login_at' => $found ? ($lookup['user']['last_login_at'] ?? null) : null,
            'first_login_at' => $found ? ($lookup['user']['first_login_at'] ?? null) : null,
            'access_level' => (string) $accessChoice['access_level'],
            'api_guide_role_id' => (int) $accessChoice['role_id'],
        ));

        $db->transComplete();

        if ($db->transStatus() === false) {
            error_log('API Guide team invite transaction failed after insert.');

            return $this->fail('Unable to add this employee.');
        }

        $memberId = (int) ($this->team->findByChildUserId($childId)['id'] ?? 0);
        if ($found) {
            return array(
                'ok' => true,
                'message' => 'Verified User. Use Grant API Guide Access. An invitation was not sent.',
                'email_sent' => false,
                'child_id' => (int) $childId,
                'member_id' => $memberId,
                'email' => (string) $email,
                'name' => (string) $name,
                'identity_status' => 'verified',
                'can_invite' => false,
            );
        }
        if (!empty($options['send_invitation']) && $memberId > 0) {
            $sent = $this->sendAppInvitation($context, $memberId, false);
            $sent['identity_status'] = 'not_registered';

            return $sent;
        }

        return array(
            'ok' => true,
            'message' => $found
                ? 'Employee saved. Confirm the Factor ID after you review the match.'
                : 'Employee saved. Send an app invitation if they are not registered.',
            'email_sent' => false,
            'child_id' => (int) $childId,
            'member_id' => $memberId,
            'email' => (string) $email,
            'name' => (string) $name,
            'identity_status' => $found ? 'needs_verify' : 'not_registered',
        );
    }

    public function resendInvite(array $context, $memberId, $acceptBaseUrl)
    {
        return $this->sendAppInvitation($context, (int) $memberId, true);
    }

    public function updateAccess(array $context, $memberId, array $postedIds, array $details = array())
    {
        $member = $this->ownedMember($context, $memberId);

        if (empty($member)) {
            return $this->fail('You cannot manage that employee.');
        }

        $childId = (int) ($member['child_ag_user_id'] ?? 0);
        $profile = $this->team->profileByUser($childId);
        $identity = strtolower((string) ($profile['identity_status'] ?? ''));
        $child = $this->users->findById($childId);
        $linked = (int) ($child['efactor_user_id'] ?? 0);
        if (($identity !== 'verified' && $identity !== 'api_guide_access_pending') || $linked <= 0) {
            return $this->fail('Assign Software is available only after the employee is confirmed.');
        }

        $selection = $this->validateSoftwareSelection($context, $postedIds);

        if (empty($selection['ok'])) {
            return $this->fail((string) ($selection['message'] ?? 'Select at least one software.'));
        }

        $name = trim(strip_tags((string) ($details['name'] ?? '')));
        $editingProfile = array_key_exists('name', $details);

        if ($editingProfile && ($name === '' || strlen($name) > 150)) {
            return $this->fail('Name is required.');
        }

        $db = \Config\APIGuide_Database::ci();
        $db->transStart();
        $this->team->replaceSoftware((int) $member['id'], $selection['module_ids'], 'active');

        if ($editingProfile) {
            $this->team->updateDisplayName($childId, $name);
            $this->team->saveEmployeeProfile(
                $childId,
                $this->cleanProfileValue($details['phone'] ?? '', 30),
                $this->cleanProfileValue($details['department'] ?? '', 120),
                $this->cleanProfileValue($details['designation'] ?? '', 120)
            );
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->fail('Unable to update software access.');
        }

        return array(
            'ok' => true,
            'message' => $editingProfile ? 'Employee details updated.' : 'Software access updated.',
            'member_id' => (int) $member['id'],
            'child_id' => $childId,
            'name' => $editingProfile ? $name : trim((string) ($this->users->findById($childId)['display_name'] ?? '')),
            'software_ids' => $selection['module_ids'],
        );
    }

    protected function cleanProfileValue($value, $maxLength)
    {
        $value = trim(strip_tags((string) $value));

        if (strlen($value) > (int) $maxLength) {
            $value = substr($value, 0, (int) $maxLength);
        }

        return $value;
    }

    public function setActive(array $context, $memberId, $active)
    {
        $member = $this->ownedMember($context, $memberId);

        if (empty($member)) {
            return $this->fail('You cannot manage that employee.');
        }

        $status = $active ? 'active' : 'inactive';
        $db = \Config\APIGuide_Database::ci();
        $db->transStart();
        $this->team->setMemberStatus((int) $member['id'], $status);
        $this->team->setUserStatus((int) ($member['child_ag_user_id'] ?? 0), $status);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->fail('Unable to update this employee.');
        }

        // Local disable/reactivate only. Factor module grant revocation requires
        // a separately authorized Factor workflow — never via ERP.
        $child = $this->users->findById((int) ($member['child_ag_user_id'] ?? 0));
        $message = $active
            ? 'Employee reactivated in API Guide. Factor module grants were not changed.'
            : 'Employee deactivated in API Guide. Factor module grants were not revoked.';

        return array(
            'ok' => true,
            'message' => $message,
            'member_id' => (int) $member['id'],
            'child_id' => (int) ($member['child_ag_user_id'] ?? 0),
            'name' => trim((string) ($child['display_name'] ?? '')),
        );
    }

    public function acceptInvite($token, $password, $confirm)
    {
        // Legacy Accept Invitation / local password creation is retired.
        // Employees must register or sign in through E-Factor.
        return $this->fail(
            'API Guide no longer creates local passwords. Download the E-Factor app and sign in or register with your invited email.'
        );
    }

    /**
     * @return array ok, message, child_id
     */
    public function authenticate($email, $password)
    {
        $email = strtolower(trim((string) $email));
        $password = (string) $password;
        $denied = $this->fail('Email or password is incorrect.');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return $denied;
        }

        $user = $this->team->findUserByEmail($email);

        if (
            empty($user)
            || strtolower((string) ($user['identity_source'] ?? '')) !== 'api_guide'
            || strtolower((string) ($user['role'] ?? '')) !== 'customer'
            || strtolower((string) ($user['status'] ?? '')) !== 'active'
        ) {
            return $denied;
        }

        $childId = (int) ($user['id'] ?? 0);
        $member = $this->team->findByChildUserId($childId);
        $auth = $this->team->findAuthByChildUserId($childId);
        $hash = (string) ($auth['password_hash'] ?? '');

        if (
            strtolower((string) ($member['status'] ?? '')) !== 'active'
            || $hash === ''
            || !password_verify($password, $hash)
        ) {
            return $denied;
        }

        $this->team->recordLogin($childId);

        return array(
            'ok' => true,
            'message' => 'OK',
            'child_id' => $childId,
        );
    }

    protected function ownedMember(array $context, $memberId)
    {
        if (!$this->access->canManageCustomerTeam($context)) {
            return array();
        }
        $decision = (new APIGuideCustomerDirectoryScope())->authorizeMember($context, (int) $memberId);
        if (empty($decision['ok'])) {
            return array();
        }

        return is_array($decision['member'] ?? null) ? $decision['member'] : array();
    }

    protected function finishInviteDelivery(
        array $context,
        $childId,
        $memberId,
        $email,
        $name,
        array $softwareIds,
        $token,
        $acceptBaseUrl,
        $emailFailureMessage
    ) {
        // E-Factor app invite only — no accept-token / localhost Accept Invitation links.
        $sent = $this->sendInviteEmail(
            $email,
            $name,
            '',
            $this->inviteCompanyName($context),
            $this->softwareNamesForEmail($softwareIds),
            (int) $childId,
            trim((string) ($context['display_name'] ?? ''))
        );
        $profile = $this->team->profileByUser((int) $childId);
        $identity = (string) ($profile['identity_status'] ?? 'not_registered');
        $nextIdentity = $identity;
        if ($nextIdentity === '' || $nextIdentity === 'invitation_sent') {
            $nextIdentity = 'not_registered';
        }
        // Record SMTP acceptance separately from invitation acceptance by the employee.
        $this->team->saveIdentity((int) $childId, array(
            'invitation_status' => $sent ? 'sent' : 'failed',
            'identity_status' => $nextIdentity,
        ));

        if (!$sent) {
            error_log(
                'API Guide team invite email was not sent. child_ag_user_id='
                . (int) $childId
            );
        }

        return array(
            'ok' => $sent,
            'message' => $sent ? 'Invite sent successfully.' : (string) $emailFailureMessage,
            'email_sent' => $sent,
            'child_id' => (int) $childId,
            'member_id' => (int) $memberId,
            'email' => (string) $email,
            'name' => (string) $name,
            'software_ids' => $softwareIds,
            'invitation_status' => $sent ? 'sent' : 'failed',
        );
    }

    protected function inviteCompanyName(array $context)
    {
        $name = trim(strip_tags((string) ($context['brand_name'] ?? '')));

        if ($name === '') {
            return 'E-Factor';
        }

        return $name;
    }

    /**
     * Readable ag_modules names for the invitation snapshot.
     * Runtime access is not taken from this list.
     *
     * @param array $moduleIds
     * @return array
     */
    protected function softwareNamesForEmail(array $moduleIds)
    {
        $model = new \App\Models\APIGuide\APIGuideCatalogModel();
        $names = array();

        foreach ($moduleIds as $moduleId) {
            $row = $model->getModuleById((int) $moduleId);
            $name = trim((string) ($row['name'] ?? ''));

            if ($name === '') {
                $name = trim((string) ($row['slug'] ?? ''));
            }

            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }

    protected function sendInviteEmail($email, $name, $inviteUrl, $companyName, array $softwareNames, $childId = 0, $inviterName = '')
    {
        // $inviteUrl / $softwareNames / $inviterName retained for call-site compatibility.
        $built = (new APIGuideEmployeeInvitationEmailBuilder())->build($name, $email, $companyName);
        $html = (string) ($built['html'] ?? '');
        $text = (string) ($built['text'] ?? '');

        // Prefer the directory SMTP path (Gmail + procurement fallbacks), then legacy mailbox.
        $mail = (new APIGuideInvitationMailService())->send(
            '',
            $email,
            (string) ($built['subject'] ?? "You're invited to eFactor"),
            $html,
            $text
        );
        if (!empty($mail['success'])) {
            return true;
        }
        $legacy = (new APIGuideEmployeeInvitationMailService())->send(array(
            'to' => $email,
            'subject' => (string) ($built['subject'] ?? "You're invited to eFactor"),
            'html' => $html,
            'text' => $text,
        ));

        return !empty($legacy['sent']) || !empty($legacy['success']);
    }

    public function verifyFactor(array $context, $factorUserId, $email, $phone, $name = '')
    {
        if (!$this->access->canManageCustomerTeam($context)) {
            return array('success' => false, 'found' => false, 'message' => 'Only the primary Customer can verify an employee.');
        }

        $name = trim((string) $name);
        $result = (new APIGuideFactorIdentityService())->verify($factorUserId, $email, $phone, $name);
        unset($result['user']['raw']);

        return $result;
    }

    public function sendAppInvitation(array $context, $memberId, $resend = false)
    {
        $result = (new APIGuideEmployeeDirectoryService())->sendInvitation(
            $context,
            array(
                'member_id' => (int) $memberId,
                'finance_user_id' => (int) $memberId,
            ),
            (bool) $resend
        );

        $emailSent = !empty($result['email_sent']);
        $ok = $emailSent || !empty($result['skipped']);

        return array(
            'ok' => $ok,
            'message' => (string) ($result['message'] ?? ($emailSent
                ? 'Invite sent successfully.'
                : 'The invitation email could not be delivered — use Resend Invite.')),
            'email_sent' => $emailSent,
            'child_id' => (int) ($result['child_id'] ?? 0),
            'member_id' => (int) ($result['member_id'] ?? $memberId),
            'email' => (string) ($result['email_to'] ?? ''),
            'name' => (string) ($result['name'] ?? ''),
            'software_ids' => isset($result['software_ids']) && is_array($result['software_ids'])
                ? $result['software_ids']
                : array(),
            'invitation_status' => (string) ($result['invitation_status'] ?? ($emailSent ? 'sent' : 'failed')),
            'success' => !empty($result['success']),
        );
    }

    public function refreshIdentities(array $context)
    {
        if (!$this->access->canManageCustomerTeam($context)) {
            return $this->fail('Only the primary Customer can refresh employees.');
        }
        $identity = new APIGuideFactorIdentityService();
        $checked = 0;
        foreach ($this->team->listForCompany((int) ($context['api_guide_user_id'] ?? 0), trim((string) ($context['brand_id'] ?? ''))) as $row) {
            $status = strtolower((string) ($row['identity_status'] ?? ''));
            // Do not regress confirmed / pending-authorization employees.
            if (in_array($status, array('verified', 'api_guide_access_pending'), true)) {
                continue;
            }
            $childId = (int) ($row['child_ag_user_id'] ?? 0);
            if ($childId <= 0) {
                continue;
            }
            $checked++;
            $lookup = $identity->verify(
                (int) ($row['efactor_user_id'] ?? $row['pending_factor_user_id'] ?? 0),
                (string) ($row['email'] ?? ''),
                (string) ($row['phone'] ?? ''),
                (string) ($row['display_name'] ?? '')
            );
            if (empty($lookup['success']) && !empty($lookup['unavailable'])) {
                continue;
            }
            if (!empty($lookup['found']) && !empty($lookup['usable'])) {
                $this->team->saveIdentity($childId, array(
                    'identity_status' => 'needs_verify',
                    'pending_factor_user_id' => (int) ($lookup['user']['id'] ?? 0) ?: null,
                    'last_login_at' => $lookup['user']['last_login_at'] ?? null,
                    'first_login_at' => $lookup['user']['first_login_at'] ?? null,
                ));
            }
        }

        return array('ok' => true, 'message' => 'Directory refreshed.', 'checked' => $checked);
    }

    public function confirmEmployee(array $context, $memberId)
    {
        // Delegate to the HRMS-aligned directory workflow (Factor HTTP only).
        $result = (new APIGuideEmployeeDirectoryService())->confirmEmployee(
            $context,
            array(
                'member_id' => (int) $memberId,
                'finance_user_id' => (int) $memberId,
            )
        );
        if (empty($result['success'])) {
            return $this->fail((string) ($result['message'] ?? 'Unable to confirm this employee.'));
        }

        return array(
            'ok' => true,
            'message' => (string) ($result['message'] ?? 'Employee confirmed.'),
            'member_id' => (int) ($result['member_id'] ?? $memberId),
            'identity_status' => (string) ($result['identity_status'] ?? ''),
            'factor_authorization' => isset($result['factor_authorization']) ? $result['factor_authorization'] : null,
        );
    }

    public function deleteEmployee(array $context, $memberId)
    {
        $member = $this->ownedMember($context, $memberId);
        if (empty($member)) {
            return $this->fail('You cannot manage that employee.');
        }
        $childId = (int) ($member['child_ag_user_id'] ?? 0);
        $child = $this->users->findById($childId);
        if (empty($child) || strtolower((string) ($child['role'] ?? '')) !== 'customer') {
            return $this->fail('This account cannot be removed from the directory.');
        }
        // Local directory removal only. Do not revoke Factor grants via ERP.
        $db = \Config\APIGuide_Database::ci();
        $db->transStart();
        $db->table('ag_customer_team_software')->where('team_member_id', (int) $member['id'])->delete();
        $db->table('ag_customer_team_auth')->where('child_ag_user_id', $childId)->delete();
        if ($db->tableExists('ag_customer_team_employee_profiles')) {
            $db->table('ag_customer_team_employee_profiles')->where('team_user_id', $childId)->delete();
        }
        $db->table('ag_customer_team_members')->where('id', (int) $member['id'])->delete();
        $db->table('ag_users')->where('id', $childId)->where('role', 'customer')->delete();
        $db->transComplete();
        if ($db->transStatus() === false) {
            return $this->fail('Unable to remove this employee.');
        }

        return array('ok' => true, 'message' => 'Employee removed from API Guide. Their eFactor account and Factor grants were not changed.');
    }

    public function roles()
    {
        return $this->team->listRoles();
    }

    protected function fixedViewerAccess()
    {
        return array(
            'ok' => true,
            'role_id' => 0,
            'access_level' => 'viewer',
            'role_name' => 'Viewer',
        );
    }

    /**
     * @deprecated Identity confirmation uses APIGuideEmployeeDirectoryService + Factor HTTP.
     * Kept as a no-op guard so legacy callers cannot provision via ERP.
     */
    protected function applyVerifiedIdentity(array $context, $childId, $email, $phone, array $options, array $accessChoice)
    {
        return;
    }

    protected function identityLabel($status)
    {
        $labels = array(
            'not_registered' => 'Not Registered',
            'needs_verify' => 'Needs to Verify',
            'invitation_sent' => 'Not Registered',
            'verified' => 'Verified User',
        );
        $status = strtolower(trim((string) $status));

        return isset($labels[$status]) ? $labels[$status] : 'Not Registered';
    }

    protected function fail($message, $scopeDenied = false)
    {
        return array(
            'ok' => false,
            'success' => false,
            'scope_denied' => (bool) $scopeDenied,
            'message' => (string) $message,
        );
    }
}
