<?php

namespace App\Services\Factor;

use App\Models\Factor\FactorBankAccountModel;
use App\Models\Factor\FactorBankDestinationModel;
use App\Models\Factor\FactorMembershipModel;

/** Masked bank retrieval with actor scope. PHP 7.4.33 */
class FactorBankService
{
    /** @var FactorBankAccountModel */
    protected $accounts;
    /** @var FactorMembershipModel */
    protected $membership;

    public function __construct(FactorBankAccountModel $accounts = null, FactorMembershipModel $membership = null)
    {
        $this->accounts = $accounts ?: new FactorBankAccountModel();
        $this->membership = $membership ?: new FactorMembershipModel();
    }

    /**
     * Company membership for the acting user. Current owner, an active access
     * membership, or an active HRMS/payroll module grant. A legacy brand owner
     * column is not current ownership.
     */
    public function membershipFor($actorUserId, $brandId)
    {
        $actorUserId = (int) $actorUserId;
        $brand = $this->membership->getBrandStatus($brandId);
        $canonical = strtoupper(trim((string) ($brand['brand_id'] ?? '')));
        if ($canonical === '' && !empty($brand['id'])) {
            $canonical = (string) ((int) $brand['id']);
        }
        $row = array(
            'belongs' => false,
            'user_id' => $actorUserId,
            'brand_id' => $canonical,
            'relationship' => 'none',
        );
        if ($actorUserId <= 0 || $canonical === '') {
            return $row;
        }
        if ((int) ($brand['current_owner_user_id'] ?? 0) === $actorUserId) {
            $row['belongs'] = true;
            $row['relationship'] = 'owner';
            return $row;
        }
        $membership = (new FactorMembershipVerificationService())->check($actorUserId, $canonical);
        if (($membership['relationship'] ?? '') === 'member' && !empty($membership['belongs'])) {
            $row['belongs'] = true;
            $row['relationship'] = 'member';
            $row['membership_branch'] = (string) ($membership['membership_branch'] ?? '');
            return $row;
        }
        if ($this->moduleGrantBranches($actorUserId, $canonical, false)) {
            $row['belongs'] = true;
            $row['relationship'] = 'module_grant';
        }
        return $row;
    }

    public function assertActor($targetUserId, $actorUserId, $brandId = '', $operation = '')
    {
        $targetUserId = (int) $targetUserId;
        $actorUserId = (int) $actorUserId;
        $operation = strtolower(trim((string) $operation));
        if ($actorUserId <= 0) {
            return array('ok' => false, 'denial_reason' => 'access_denied_missing_acting_user', 'message' => 'Acting user is required. An API key alone cannot read another user\'s sensitive Factor data.');
        }
        $brand = $this->membership->getBrandStatus($brandId);
        if (empty($brand['id'])) {
            return array('ok' => false, 'denial_reason' => 'access_denied_missing_brand_for_actor_scope', 'message' => 'brand_id is required when reading sensitive Factor data.');
        }
        if (strtolower((string) ($brand['status'] ?? 'active')) !== 'active') {
            return array('ok' => false, 'denial_reason' => 'access_denied_brand_inactive', 'message' => 'This company is not active.');
        }
        $canonical = strtoupper(trim((string) ($brand['brand_id'] ?? '')));
        if ($canonical === '') {
            $canonical = (string) ((int) $brand['id']);
        }
        $identity = (new FactorIdentityVerificationService())->lookup($actorUserId);
        if (empty($identity['exists'])) {
            return array('ok' => false, 'denial_reason' => 'access_denied_factor_user_not_registered', 'message' => 'Factor user is not registered.');
        }
        $actorStatus = strtolower((string) ($identity['status'] ?? 'active'));
        if ($actorStatus !== '' && $actorStatus !== 'active') {
            return array('ok' => false, 'denial_reason' => 'access_denied_factor_user_not_verified', 'message' => 'Factor user is not active.');
        }
        $ownerId = (int) ($brand['current_owner_user_id'] ?? 0);
        $actorIsOwner = $ownerId === $actorUserId;
        if ($targetUserId > 0 && $actorUserId === $targetUserId) {
            if ($actorIsOwner || !empty($this->membershipFor($actorUserId, $canonical)['belongs'])) {
                return array('ok' => true, 'brand_id' => $canonical);
            }
            return array('ok' => false, 'denial_reason' => 'access_denied_actor_membership', 'message' => 'The acting user is not a member of this company.');
        }
        if ($targetUserId <= 0) {
            if ($actorIsOwner || !empty($this->membershipFor($actorUserId, $canonical)['belongs'])) {
                return array('ok' => true, 'brand_id' => $canonical);
            }
            return array('ok' => false, 'denial_reason' => 'access_denied_actor_membership', 'message' => 'The acting user is not a member of this company.');
        }
        $target = $this->targetCompanyScope($targetUserId, $canonical, $ownerId);
        if (empty($target['ok'])) {
            return $target;
        }
        $delegated = FactorSensitiveDelegation::matches($actorUserId, $targetUserId, $canonical, $operation);
        $frameBranch = $delegated ? FactorSensitiveDelegation::declaredBranch() : '';
        $grants = $actorIsOwner
            ? array('all branches')
            : $this->moduleGrantBranches($actorUserId, $canonical, !$delegated);
        if (!$grants) {
            return array('ok' => false, 'denial_reason' => 'access_denied_sensitive_data_permission', 'message' => 'You do not have permission to read this sensitive data.');
        }
        $targetBranch = !empty($target['company_wide']) ? 'all branches' : trim((string) ($target['membership_branch'] ?? ''));
        if ($targetBranch === '') {
            return array('ok' => false, 'denial_reason' => 'access_denied_target_scope', 'message' => 'That employee is outside your branch scope.');
        }
        if ($delegated) {
            if (!$this->grantCovers($grants, $frameBranch)) {
                return array('ok' => false, 'denial_reason' => 'access_denied_target_scope', 'message' => 'That employee is outside your branch scope.');
            }
            if ($targetBranch !== 'all branches' && !$this->isExplicitCompanyBranch($frameBranch) && strcasecmp($frameBranch, $targetBranch) !== 0) {
                return array('ok' => false, 'denial_reason' => 'access_denied_target_scope', 'message' => 'That employee is outside your branch scope.');
            }
            if ($targetBranch === 'all branches' && !$this->isExplicitCompanyBranch($frameBranch) && !$this->grantCovers($grants, $frameBranch)) {
                return array('ok' => false, 'denial_reason' => 'access_denied_target_scope', 'message' => 'That employee is outside your branch scope.');
            }
        } elseif (!$this->grantCovers($grants, $targetBranch)) {
            return array('ok' => false, 'denial_reason' => 'access_denied_target_scope', 'message' => 'That employee is outside your branch scope.');
        }
        return array('ok' => true, 'brand_id' => $canonical);
    }

    /**
     * Target identity plus company membership. A module grant is evidence of
     * membership, not a requirement. Login history is not required.
     * Only the current brand owner is company-wide. A legacy owner column is not.
     */
    private function targetCompanyScope($targetUserId, $brandId, $ownerId)
    {
        $identity = (new FactorIdentityVerificationService())->lookup((int) $targetUserId);
        if (empty($identity['exists'])) {
            return array('ok' => false, 'denial_reason' => 'access_denied_factor_user_not_registered', 'message' => 'Factor user is not registered.');
        }
        $accountStatus = strtolower((string) ($identity['status'] ?? 'active'));
        if ($accountStatus !== '' && $accountStatus !== 'active') {
            return array('ok' => false, 'denial_reason' => 'access_denied_factor_user_not_verified', 'message' => 'Factor user is not active.');
        }
        if ((int) $ownerId === (int) $targetUserId) {
            return array('ok' => true, 'membership_branch' => 'all branches', 'company_wide' => true);
        }

        $membership = (new FactorMembershipVerificationService())->check((int) $targetUserId, $brandId);
        $membershipBranch = trim((string) ($membership['membership_branch'] ?? ''));
        $member = ($membership['relationship'] ?? '') === 'member' && !empty($membership['belongs']);
        if ($member && $this->isExplicitCompanyBranch($membershipBranch)) {
            return array('ok' => true, 'membership_branch' => 'all branches', 'company_wide' => true);
        }

        $grantBranches = $this->moduleGrantBranches((int) $targetUserId, $brandId, false);
        $grantCompanyWide = false;
        $concrete = array();
        foreach ($grantBranches as $branch) {
            if ($this->isExplicitCompanyBranch($branch)) {
                $grantCompanyWide = true;
            } else {
                $concrete[$branch] = $branch;
            }
        }
        if (!$member && !$grantBranches) {
            return array('ok' => false, 'denial_reason' => 'access_denied_actor_membership', 'message' => 'That employee is not in this company.');
        }
        if ($grantCompanyWide) {
            return array('ok' => true, 'membership_branch' => 'all branches', 'company_wide' => true);
        }
        if ($member && $membershipBranch !== '' && !$this->isExplicitCompanyBranch($membershipBranch)) {
            return array('ok' => true, 'membership_branch' => $membershipBranch, 'company_wide' => false);
        }
        if (count($concrete) === 1) {
            return array('ok' => true, 'membership_branch' => reset($concrete), 'company_wide' => false);
        }
        return array('ok' => false, 'denial_reason' => 'access_denied_target_scope', 'message' => 'That employee is outside your branch scope.');
    }

    /**
     * Active HRMS or payroll grant branches that pass Factor's own check.
     * Privileged mode keeps owner, admin and manager only. Employee, operator
     * and viewer grants authorize another person's data only through delegation.
     * An empty branch is not company-wide.
     *
     * @return string[]
     */
    private function moduleGrantBranches($actorUserId, $brandId, $privilegedOnly)
    {
        $door = new FactorModuleAccessService();
        $modules = array('hrms' => true, 'payroll' => true);
        $privileged = array('owner' => true, 'admin' => true, 'manager' => true);
        $found = array();
        foreach ($door->listGrants((int) $actorUserId, $brandId) as $row) {
            $status = strtolower((string) ($row['access_status'] ?? ''));
            $level = strtolower((string) ($row['access_level'] ?? ''));
            $module = strtolower((string) ($row['module_key'] ?? ''));
            if ($status !== 'active' || empty($modules[$module])) {
                continue;
            }
            if ($privilegedOnly && empty($privileged[$level])) {
                continue;
            }
            $branch = trim((string) ($row['branch_id'] ?? ''));
            $token = $this->isExplicitCompanyBranch($branch) ? 'all branches' : $branch;
            if ($token === '' || ($token !== 'all branches' && !preg_match('/^[A-Za-z][A-Za-z0-9_-]{3,59}$/', $token))) {
                continue;
            }
            $probe = $token === 'all branches' ? '' : $token;
            $decision = $door->check((int) $actorUserId, $brandId, $probe, $module);
            if (empty($decision['allowed'])) {
                continue;
            }
            $found[$token] = $token;
        }
        return array_values($found);
    }

    private function grantCovers(array $grantBranches, $neededBranch)
    {
        $neededBranch = trim((string) $neededBranch);
        if ($neededBranch === '') {
            return false;
        }
        foreach ($grantBranches as $grantBranch) {
            if ($this->isExplicitCompanyBranch($grantBranch)) {
                return true;
            }
            if (!$this->isExplicitCompanyBranch($neededBranch) && strcasecmp((string) $grantBranch, $neededBranch) === 0) {
                return true;
            }
        }
        return false;
    }

    private function isExplicitCompanyBranch($branchId)
    {
        $branch = strtolower(trim((string) $branchId));
        return in_array($branch, array('all', 'all_branches', 'all branches', 'company', 'company-wide', 'company_wide'), true);
    }

    public function maskRow(array $row)
    {
        $last4 = (string) ($row['account_number_last4'] ?? '');
        $masked = (string) ($row['account_number_masked'] ?? '');
        if ($masked === '' && $last4 !== '') {
            $masked = 'XXXXXX' . $last4;
        }
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'account_uuid' => (string) ($row['account_uuid'] ?? ''),
            'user_id' => (int) ($row['user_id'] ?? 0),
            'account_holder_name' => (string) ($row['account_holder_name'] ?? ''),
            'bank_name' => (string) ($row['bank_name'] ?? ''),
            'branch_name' => (string) ($row['branch_name'] ?? ''),
            'ifsc_code' => (string) ($row['ifsc_code'] ?? ''),
            'account_type' => (string) ($row['account_type'] ?? ''),
            'account_number_last4' => $last4,
            'account_number_masked' => $masked,
            'verification_status' => (string) ($row['verification_status'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'allow_payroll_credit' => (int) ($row['allow_payroll_credit'] ?? 0),
            'is_primary_payroll' => (int) ($row['is_primary_payroll'] ?? 0),
            'sensitive_masked' => 1,
        );
    }

    public function listForUser($userId, $actorUserId, $brandId = '')
    {
        $auth = $this->assertActor($userId, $actorUserId, $brandId, 'bank.read');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $rows = $this->accounts->listByUser((int) $userId);
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->maskRow($row);
        }
        $brand = strtoupper(trim((string) $brandId));
        if ($brand !== '') {
            $destinations = new FactorBankDestinationModel();
            $current = $destinations->tableReady() ? $destinations->current((int) $userId, $brand, date('Y-m-d')) : array();
            $selectedId = (int) ($current['bank_account_id'] ?? 0);
            foreach ($out as $index => $account) {
                $out[$index]['is_primary_payroll'] = ($selectedId > 0 && (int) $account['id'] === $selectedId) ? 1 : 0;
            }
        }
        return array('ok' => true, 'user_id' => (int) $userId, 'brand_id' => $brand, 'accounts' => $out, 'count' => count($out));
    }

    public function getAccount($userId, $accountId, $actorUserId, $brandId = '')
    {
        $auth = $this->assertActor($userId, $actorUserId, $brandId, 'bank.read');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $row = $this->accounts->findById((int) $accountId);
        if (empty($row) || (int) ($row['user_id'] ?? 0) !== (int) $userId) {
            return array('ok' => false, 'message' => 'Bank account was not found.');
        }
        $masked = $this->maskRow($row);
        return array('ok' => true, 'account' => $masked);
    }

    public function saveAccount($userId, $actorUserId, $brandId, array $data)
    {
        $auth = $this->assertActor($userId, $actorUserId, $brandId, 'bank.manage');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $userId = (int) $userId;
        $accountId = (int) ($data['bank_account_id'] ?? ($data['id'] ?? 0));
        $holder = trim((string) ($data['account_holder_name'] ?? ''));
        $bank = trim((string) ($data['bank_name'] ?? ''));
        $ifsc = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($data['ifsc_code'] ?? '')));
        $type = strtolower(trim((string) ($data['account_type'] ?? 'salary')));
        $allowed = array('savings', 'current', 'salary', 'nre', 'nro', 'other');
        if (!in_array($type, $allowed, true)) {
            $type = 'salary';
        }
        if ($holder === '' || $bank === '' || !preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) {
            return array('ok' => false, 'message' => 'Account holder, bank name, and a valid IFSC are required.');
        }
        $number = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($data['account_number'] ?? '')));
        $confirm = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($data['confirm_account_number'] ?? '')));
        if ($number !== '' || $confirm !== '') {
            if ($number !== $confirm) {
                return array('ok' => false, 'message' => 'Account number and confirmation do not match.');
            }
            if (strlen($number) < 6 || strlen($number) > 32) {
                return array('ok' => false, 'message' => 'Account number must be 6 to 32 characters.');
            }
        }
        if ($accountId <= 0 && $number === '') {
            return array('ok' => false, 'message' => 'Account number is required for a new bank account.');
        }
        $now = date('Y-m-d H:i:s');
        $sets = array(
            'account_holder_name' => $holder,
            'bank_name' => $bank,
            'branch_name' => trim((string) ($data['branch_name'] ?? '')) ?: null,
            'ifsc_code' => $ifsc,
            'account_type' => $type,
            'allow_payroll_credit' => !empty($data['allow_payroll_credit']) ? 1 : 0,
            'allow_reimbursement_credit' => !empty($data['allow_reimbursement_credit']) ? 1 : 0,
            'allow_refund_credit' => !empty($data['allow_refund_credit']) ? 1 : 0,
            'bank_text_json' => json_encode(array('source_module' => 'hrms', 'captured_from' => 'factor_api'), JSON_UNESCAPED_SLASHES),
            'updated_by_user_id' => (int) $actorUserId,
            'updated_at' => $now,
            'verification_status' => 'pending',
            'verified_by_user_id' => null,
            'verified_at' => null,
            'rejection_reason' => null,
        );
        if ($number !== '') {
            $hash = hash('sha256', $number);
            $duplicate = $this->accounts->findDuplicate($hash, $ifsc, $accountId);
            if (!empty($duplicate)) {
                return array('ok' => false, 'message' => 'This bank account is already registered.');
            }
            $encrypted = FactorSensitiveCipher::encrypt($number);
            if ($encrypted === null) {
                return array('ok' => false, 'message' => 'Bank account number could not be protected.');
            }
            $sets['account_number_hash'] = $hash;
            $sets['account_number_last4'] = substr($number, -4);
            $sets['account_number_masked'] = str_repeat('X', max(6, strlen($number) - 4)) . substr($number, -4);
            $sets['account_number_encrypted'] = $encrypted;
        }
        if ($accountId > 0) {
            $existing = $this->accounts->findById($accountId);
            if (empty($existing) || (int) ($existing['user_id'] ?? 0) !== $userId) {
                return array('ok' => false, 'message' => 'Bank account was not found for this user.');
            }
            if (!$this->accounts->updateAccount($accountId, $userId, $sets)) {
                return array('ok' => false, 'message' => 'Unable to update bank account.');
            }
        } else {
            $accountId = $this->accounts->insertAccount(array(
                'account_uuid' => $this->uuid(),
                'user_id' => $userId,
                'account_holder_name' => $holder,
                'bank_name' => $bank,
                'branch_name' => $sets['branch_name'],
                'ifsc_code' => $ifsc,
                'account_type' => $type,
                'account_number_encrypted' => $sets['account_number_encrypted'],
                'account_number_hash' => $sets['account_number_hash'],
                'account_number_last4' => $sets['account_number_last4'],
                'account_number_masked' => $sets['account_number_masked'],
                'allow_payroll_credit' => $sets['allow_payroll_credit'],
                'allow_reimbursement_credit' => $sets['allow_reimbursement_credit'],
                'allow_refund_credit' => $sets['allow_refund_credit'],
                'bank_text_json' => $sets['bank_text_json'],
                'actor_user_id' => (int) $actorUserId,
                'now' => $now,
            ));
            if ($accountId <= 0) {
                return array('ok' => false, 'message' => 'Unable to create bank account.');
            }
        }
        $brand = strtoupper(trim((string) ($auth['brand_id'] ?? $brandId)));
        $created = (int) ($data['bank_account_id'] ?? ($data['id'] ?? 0)) <= 0;
        if ($brand !== '' && !empty($data['is_primary_payroll'])) {
            $selected = $this->selectDestination($userId, (int) $actorUserId, $brand, $accountId, date('Y-m-d'));
            if (empty($selected['ok'])) {
                if ($created) {
                    $this->accounts->updateAccount($accountId, $userId, array(
                        'status' => 'deleted',
                        'deleted' => 1,
                        'allow_payroll_credit' => 0,
                        'updated_by_user_id' => (int) $actorUserId,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                }
                return $selected;
            }
        }
        $list = $this->listForUser($userId, $actorUserId, $brand);
        return array('ok' => true, 'bank_account_id' => $accountId, 'accounts' => $list['accounts'] ?? array());
    }

    public function archiveAccount($userId, $accountId, $actorUserId, $brandId)
    {
        $auth = $this->assertActor($userId, $actorUserId, $brandId, 'bank.manage');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $existing = $this->accounts->findById((int) $accountId);
        if (empty($existing) || (int) ($existing['user_id'] ?? 0) !== (int) $userId) {
            return array('ok' => false, 'message' => 'Bank account was not found.');
        }
        $ok = $this->accounts->updateAccount((int) $accountId, (int) $userId, array(
            'status' => 'deleted',
            'deleted' => 1,
            'allow_payroll_credit' => 0,
            'updated_by_user_id' => (int) $actorUserId,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $destinations = new FactorBankDestinationModel();
        if ($destinations->tableReady()) {
            $destinations->deactivateAccount((int) $userId, (int) $accountId, (int) $actorUserId);
        }
        if (!$ok) {
            return array('ok' => false, 'message' => 'Unable to archive bank account.');
        }
        $list = $this->listForUser($userId, $actorUserId, $brandId);
        return array('ok' => true, 'bank_account_id' => (int) $accountId, 'accounts' => $list['accounts'] ?? array());
    }

    public function setVerification($userId, $accountId, $actorUserId, $brandId, $status, $reason = '')
    {
        $auth = $this->assertActor($userId, $actorUserId, $brandId, 'bank.manage');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $status = strtolower(trim((string) $status));
        if (!in_array($status, array('pending', 'verified', 'rejected'), true)) {
            return array('ok' => false, 'message' => 'Invalid verification status.');
        }
        $existing = $this->accounts->findById((int) $accountId);
        if (empty($existing) || (int) ($existing['user_id'] ?? 0) !== (int) $userId) {
            return array('ok' => false, 'message' => 'Bank account was not found.');
        }
        $sets = array(
            'verification_status' => $status,
            'updated_by_user_id' => (int) $actorUserId,
            'updated_at' => date('Y-m-d H:i:s'),
            'verified_by_user_id' => $status === 'verified' ? (int) $actorUserId : null,
            'verified_at' => $status === 'verified' ? date('Y-m-d H:i:s') : null,
            'rejection_reason' => $status === 'rejected' ? (trim((string) $reason) ?: 'Rejected') : null,
        );
        if (!$this->accounts->updateAccount((int) $accountId, (int) $userId, $sets)) {
            return array('ok' => false, 'message' => 'Unable to update verification.');
        }
        return array('ok' => true, 'verification_status' => $status, 'bank_account_id' => (int) $accountId);
    }

    public function selectDestination($userId, $actorUserId, $brandId, $accountId, $effectiveFrom)
    {
        $auth = $this->assertActor($userId, $actorUserId, $brandId, 'bank.manage');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $brand = strtoupper(trim((string) ($auth['brand_id'] ?? $brandId)));
        if ($brand === '' || !preg_match('/^BR[A-Z0-9]+$/', $brand)) {
            return array('ok' => false, 'message' => 'A canonical brand id is required for a payroll destination.');
        }
        $account = $this->accounts->findById((int) $accountId);
        if (empty($account) || (int) ($account['user_id'] ?? 0) !== (int) $userId) {
            return array('ok' => false, 'message' => 'The bank account does not belong to this user.');
        }
        $effectiveFrom = trim((string) $effectiveFrom);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveFrom)) {
            $effectiveFrom = date('Y-m-d');
        }
        $model = new FactorBankDestinationModel();
        if (!$model->tableReady()) {
            return array('ok' => false, 'message' => 'Company payroll destination storage is not installed.');
        }
        $id = $model->selectDestination((int) $userId, $brand, (int) $accountId, $effectiveFrom, (int) $actorUserId);
        if ($id <= 0) {
            return array('ok' => false, 'message' => 'Unable to save the company payroll destination.');
        }
        return array('ok' => true, 'destination_id' => $id, 'brand_id' => $brand, 'bank_account_id' => (int) $accountId, 'effective_from' => $effectiveFrom);
    }

    public function currentDestination($userId, $actorUserId, $brandId, $onDate = '')
    {
        $auth = $this->assertActor($userId, $actorUserId, $brandId, 'bank.read');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $brand = strtoupper(trim((string) $brandId));
        $onDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $onDate) ? $onDate : date('Y-m-d');
        $model = new FactorBankDestinationModel();
        if (!$model->tableReady()) {
            return array('ok' => false, 'message' => 'Company payroll destination storage is not installed.');
        }
        $row = $model->current((int) $userId, $brand, $onDate);
        if (empty($row)) {
            return array('ok' => true, 'destination' => null, 'brand_id' => $brand);
        }
        $account = $this->accounts->findById((int) $row['bank_account_id']);
        return array(
            'ok' => true,
            'brand_id' => $brand,
            'destination' => array(
                'id' => (int) $row['id'],
                'bank_account_id' => (int) $row['bank_account_id'],
                'effective_from' => (string) $row['effective_from'],
                'effective_to' => $row['effective_to'],
                'account' => $account ? $this->maskRow($account) : null,
            ),
        );
    }

    private function uuid()
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
    }
}
