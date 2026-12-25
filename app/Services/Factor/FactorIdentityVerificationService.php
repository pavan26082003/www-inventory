<?php

namespace App\Services\Factor;

use App\Models\Factor\FactorUserModel;

/**
 * Factor identity verification + normalized safe profile payloads.
 * PHP 7.4.33 compatible.
 */
class FactorIdentityVerificationService
{
    /** @var FactorUserModel */
    protected $users;

    public function __construct(FactorUserModel $users = null)
    {
        $this->users = $users ?: new FactorUserModel();
    }

    public function normalize(array $row)
    {
        if (empty($row['id'])) {
            return array();
        }
        $id = (int) $row['id'];
        $first = trim((string) ($row['first_name'] ?? ''));
        $last = trim((string) ($row['last_name'] ?? ''));
        $display = trim($first . ' ' . $last);
        if ($display === '') {
            $display = (string) ($row['email'] ?? ('User #' . $id));
        }
        $status = strtolower(trim((string) ($row['status'] ?? 'active')));
        $disabled = !empty($row['disable_login']);
        $hasLoggedIn = !empty($row['first_login_at']) || !empty($row['last_online']);
        $emailVerified = array_key_exists('email_verified', $row) ? !empty($row['email_verified']) : true;
        $active = ($status === 'active' && !$disabled);
        $identityStatus = 'registered';
        if (!$active) {
            $identityStatus = 'inactive';
        } elseif (!$hasLoggedIn) {
            $identityStatus = 'registered_not_logged_in';
        } elseif ($emailVerified) {
            $identityStatus = 'verified';
        }

        return array(
            'exists' => true,
            'account_exists' => true,
            'id' => $id,
            'user_id' => $id,
            'main_user_id' => $id,
            'factor_id' => $id,
            'external_user_id' => $id,
            'canonical_factor_id' => (string) $id,
            'first_name' => $first,
            'last_name' => $last,
            'display_name' => $display,
            'full_name' => $display,
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'mobile' => (string) ($row['phone'] ?? ''),
            'job_title' => (string) ($row['job_title'] ?? ''),
            'status' => $status,
            'account_status' => $status,
            'identity_status' => $identityStatus,
            'login_status' => $hasLoggedIn ? 'logged_in' : 'never_logged_in',
            'has_logged_in' => $hasLoggedIn ? 1 : 0,
            'email_verified' => $emailVerified ? 1 : 0,
            'is_active' => $active ? 1 : 0,
            'usable' => $active ? 1 : 0,
            'user_type' => (string) ($row['user_type'] ?? ''),
            'role_id' => (int) ($row['role_id'] ?? 0),
            'photo' => (string) ($row['image'] ?? ''),
            'address' => (string) ($row['address'] ?? ''),
            'grid_id' => \App\Services\Factor\FactorGridIdentity::clean($row['grid_id'] ?? '') === ''
                ? null
                : \App\Services\Factor\FactorGridIdentity::clean($row['grid_id'] ?? ''),
        );
    }

    /**
     * Names only for people tied to this brand. Other ids are omitted.
     *
     * @param array<int,int|string> $ids
     * @return array<int,array<string,int|string>>
     */
    public function displayLabelsForBrand($brandId, array $ids, $actorUserId = 0)
    {
        $requested = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $requested[$id] = $id;
            }
        }
        $requested = array_slice(array_values($requested), 0, 200);
        $allowed = $this->users->idsInBrandScope($brandId, $requested);
        $actorUserId = (int) $actorUserId;
        if ($actorUserId > 0 && in_array($actorUserId, $requested, true)) {
            $allowed[] = $actorUserId;
        }
        return $this->displayLabels($allowed);
    }

    /**
     * @param array<int,int|string> $ids
     * @return array<int,array<string,int|string>>
     */
    public function displayLabels(array $ids)
    {
        $out = array();
        foreach ($this->users->findDisplayNames($ids) as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $display = trim(trim((string) ($row['first_name'] ?? '')) . ' ' . trim((string) ($row['last_name'] ?? '')));
            if ($display === '') {
                $display = trim((string) ($row['email'] ?? ''));
            }
            if ($display === '') {
                continue;
            }
            $grid = \App\Services\Factor\FactorGridIdentity::clean($row['grid_id'] ?? '');
            $out[] = array(
                'user_id' => $id,
                'display_name' => $display,
                'grid_id' => $grid === '' ? null : $grid,
            );
        }
        return $out;
    }

    /**
     * Active accounts matching a name, email, phone, or Factor user id.
     * Inventory rechecks brand membership before anyone can be selected.
     *
     * @param string $query
     * @param int $limit
     * @return array<int,array<string,mixed>>
     */
    public function searchUsable($query, $limit = 8)
    {
        $query = trim((string) $query);
        $limit = max(1, min(12, (int) $limit));
        if (strlen($query) < 2) {
            return array();
        }
        $found = $this->users->search(1, 20, $query, 'active');
        $rows = isset($found['users']) && is_array($found['users']) ? $found['users'] : array();
        $out = array();
        foreach ($rows as $row) {
            $identity = $this->normalize($row);
            if (empty($identity['usable']) || \App\Services\Factor\FactorGridIdentity::clean($identity['grid_id'] ?? '') === '') {
                continue;
            }
            $out[] = $identity;
            if (count($out) >= $limit) {
                break;
            }
        }
        return $out;
    }

    public function lookup($userId = 0, $email = '', $gridId = '', $actorUserId = 0, $actorGrid = null)
    {
        $parsedGrid = \App\Services\Factor\FactorGridIdentity::supplied($gridId);
        if (!empty($parsedGrid['present']) && empty($parsedGrid['valid'])) {
            return array(
                'exists' => false,
                'account_exists' => false,
                'can_invite' => false,
                'identity_status' => 'rejected',
                'login_status' => 'rejected',
                'invitation_status' => null,
                'grid_id' => null,
                'error_code' => 'MALFORMED_GRID',
                'message' => 'GRID ID is malformed.',
            );
        }
        $gridId = (string) $parsedGrid['value'];
        // An already identified account may be named by id only so its stored
        // GRID can be read. Access still requires that GRID.
        if ($gridId === '' && (int) $userId > 0) {
            $row = $this->users->findIdentityById((int) $userId, false);
            $stored = \App\Services\Factor\FactorGridIdentity::clean($row['grid_id'] ?? '');
            if (empty($row['id'])) {
                return array(
                    'exists' => false,
                    'account_exists' => false,
                    'can_invite' => true,
                    'identity_status' => 'not_registered',
                    'login_status' => 'not_registered',
                    'invitation_status' => null,
                    'grid_id' => null,
                    'error_code' => 'UNKNOWN_USER',
                    'message' => 'Unknown Factor user id.',
                );
            }
            if ($stored === '') {
                return $this->gridRequired($row);
            }
            $gridId = $stored;
            $userId = 0;
        }
        if ($gridId !== '') {
            $resolved = (new \App\Services\Factor\FactorGridIdentity($this->users))->resolve($userId, $gridId, $actorUserId, $actorGrid, false);
            if (empty($resolved['ok'])) {
                return array(
                    'exists' => false,
                    'account_exists' => false,
                    'can_invite' => ($resolved['error_code'] ?? '') === 'UNKNOWN_USER' || ($resolved['error_code'] ?? '') === 'UNKNOWN_GRID',
                    'identity_status' => 'not_registered',
                    'login_status' => 'not_registered',
                    'invitation_status' => null,
                    'grid_id' => null,
                    'error_code' => (string) ($resolved['error_code'] ?? 'INVALID_REQUEST'),
                    'message' => (string) ($resolved['message'] ?? ''),
                );
            }
            $normalized = $this->normalize($resolved['row']);
            $normalized['grid_id'] = $resolved['grid_id'];
            return $normalized;
        }
        $row = array();
        if (trim((string) $email) !== '') {
            $row = $this->users->findByEmail($email);
        }
        if (empty($row['id'])) {
            return array(
                'exists' => false,
                'account_exists' => false,
                'can_invite' => true,
                'identity_status' => 'not_registered',
                'login_status' => 'not_registered',
                'invitation_status' => null,
            );
        }
        if (\App\Services\Factor\FactorGridIdentity::clean($row['grid_id'] ?? '') === '') {
            return $this->gridRequired($row);
        }
        return $this->normalize($row);
    }

    /**
     * Candidate rows for HRMS Find Account / Confirm Link.
     * Returns raw Factor users rows keyed by identifier type:
     * user_id | email | mobile
     *
     * @return array<int,array<string,mixed>>
     */
    public function lookupCandidates($identifier, $value)
    {
        $identifier = strtolower(trim((string) $identifier));
        $value = trim((string) $value);
        if ($value === '') {
            return array();
        }

        if ($identifier === 'user_id' || $identifier === 'factor_user_id' || $identifier === 'id') {
            $row = $this->users->findById((int) $value);
            return !empty($row['id']) ? array($row) : array();
        }

        if ($identifier === 'grid_id' || $identifier === 'grid') {
            return $this->users->findByGridId($value, false);
        }

        if ($identifier === 'email') {
            $row = $this->users->findByEmail($value);
            return !empty($row['id']) ? array($row) : array();
        }

        if ($identifier === 'mobile' || $identifier === 'phone') {
            return $this->users->findByPhoneDigits($value, 5);
        }

        return array();
    }

    public function isVerified(array $normalized)
    {
        if (empty($normalized['exists'])) {
            return false;
        }
        $status = strtolower((string) ($normalized['identity_status'] ?? ''));
        $grid = \App\Services\Factor\FactorGridIdentity::clean($normalized['grid_id'] ?? '');
        return $grid !== '' && !empty($normalized['usable']) && !in_array($status, array('inactive', 'not_registered'), true);
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function gridRequired(array $row)
    {
        $normalized = $this->normalize($row);
        $normalized['usable'] = 0;
        $normalized['is_active'] = 0;
        $normalized['grid_id'] = null;
        $normalized['error_code'] = 'GRID_REQUIRED';
        $normalized['message'] = 'This account has no GRID ID. Access is blocked.';
        return $normalized;
    }
}
