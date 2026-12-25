<?php

namespace App\Services\APIGuide;

use App\Services\Factor\FactorEfactorIdentityApiService;
use App\Services\Factor\FactorMainUserApiService;

/**
 * Same eFactor identity lookup Finance Employee Directory uses.
 * Read-only. Does not write factor_db2.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideFactorIdentityService
{
    /** @var FactorEfactorIdentityApiService */
    protected $api;

    public function __construct(FactorEfactorIdentityApiService $api = null)
    {
        $this->api = $api ?: new FactorEfactorIdentityApiService();
    }

    public function apkUrl()
    {
        return $this->api->apkUrl();
    }

    public function verify($factorUserId, $email = '', $phone = '', $name = '')
    {
        $factorUserId = (int) $factorUserId;
        $email = strtolower(trim((string) $email));
        $phone = trim((string) $phone);
        $name = trim((string) $name);

        if ($factorUserId <= 0 && $email === '' && $phone === '' && $name === '') {
            return array(
                'success' => false,
                'found' => false,
                'usable' => false,
                'can_invite' => false,
                'identity_status' => 'not_registered',
                'message' => 'Enter a Factor ID, email, phone, or name to verify.',
                'user' => array(),
            );
        }

        $lookup = $this->api->lookupUser($email, $factorUserId, 0, '', $phone, $name);
        if (empty($lookup['api_available'])) {
            return $this->verifyThroughMainUserApi($factorUserId, $email, $phone, $name);
        }

        $data = is_array($lookup['data'] ?? null) ? $lookup['data'] : array();
        $exists = !empty($data['exists']) || !empty($data['account_exists']);
        if (!$exists) {
            return array(
                'success' => true,
                'found' => false,
                'usable' => false,
                'can_invite' => true,
                'identity_status' => 'not_registered',
                'message' => 'No eFactor account found.',
                'user' => array(),
            );
        }

        $mainUserId = (int) ($data['main_user_id'] ?? 0);
        $accountStatus = strtolower((string) ($data['account_status'] ?? 'active'));
        $usable = $accountStatus === 'active' && $mainUserId > 0;
        if ($phone !== '' && !empty($data['phone'])) {
            $stored = preg_replace('/\D+/', '', (string) $data['phone']);
            $want = preg_replace('/\D+/', '', $phone);
            if ($stored !== '' && $want !== '' && substr($stored, -10) !== substr($want, -10)) {
                $usable = false;
            }
        }

        $hasLoggedIn = !empty($data['has_logged_in']);
        $message = 'eFactor account found.';
        if ($hasLoggedIn) {
            $message = 'Employee successfully logged into eFactor.';
        }

        return $this->foundResult(
            $usable,
            $usable ? $message : 'eFactor account found but is inactive or does not match.',
            array(
                'id' => $mainUserId,
                'full_name' => (string) ($data['name'] ?? ''),
                'email' => (string) ($data['email'] ?? $email),
                'phone' => (string) ($data['phone'] ?? ''),
                'job_title' => (string) ($data['job_title'] ?? ''),
                'has_logged_in' => $hasLoggedIn,
                'first_login_at' => $data['first_login_at'] ?? null,
                'last_login_at' => $data['last_login_at'] ?? null,
            )
        );
    }

    protected function verifyThroughMainUserApi($factorUserId, $email, $phone, $name)
    {
        $config = new \stdClass();
        $config->userApiUrl = 'http://localhost/API/V1/MainAPI%27s/users.php';
        $config->userApiKey = $this->mainUserApiKey();
        $config->requestTimeoutSeconds = 15;
        $config->verifySsl = false;
        $api = new FactorMainUserApiService($config);
        $user = array();

        if ($factorUserId > 0) {
            $result = $api->userById($factorUserId);
            if (!empty($result['success']) && !empty($result['user']) && is_array($result['user'])) {
                $user = $result['user'];
            }
            if (!empty($user) && (int) ($user['id'] ?? 0) !== $factorUserId) {
                $user = array();
            }
            if (empty($user)) {
                return array(
                    'success' => true,
                    'found' => false,
                    'usable' => false,
                    'can_invite' => true,
                    'identity_status' => 'not_registered',
                    'message' => 'No eFactor account found.',
                    'user' => array(),
                );
            }
        }
        if (empty($user) && $email !== '') {
            $emailMatches = $this->searchMainUsers($api, $email, 'email');
            $user = isset($emailMatches[0]) ? $emailMatches[0] : array();
        }
        if (empty($user) && $phone !== '') {
            $phoneMatches = $this->searchMainUsers($api, $phone, 'phone');
            $user = isset($phoneMatches[0]) ? $phoneMatches[0] : array();
        }
        if (empty($user) && $name !== '') {
            $nameMatches = $this->searchMainUsers($api, $name, 'name');
            if (count($nameMatches) > 1) {
                return array(
                    'success' => true,
                    'found' => false,
                    'usable' => false,
                    'can_invite' => false,
                    'identity_status' => 'not_registered',
                    'message' => 'More than one eFactor account matches that name. Enter a Factor ID or email.',
                    'user' => array(),
                );
            }
            $user = isset($nameMatches[0]) ? $nameMatches[0] : array();
        }
        if (empty($user)) {
            if ($config->userApiKey === '') {
                return array(
                    'success' => false,
                    'found' => false,
                    'usable' => false,
                    'can_invite' => false,
                    'unavailable' => true,
                    'identity_status' => 'not_registered',
                    'message' => 'Unable to verify eFactor identity right now.',
                    'user' => array(),
                );
            }

            return array(
                'success' => true,
                'found' => false,
                'usable' => false,
                'can_invite' => true,
                'identity_status' => 'not_registered',
                'message' => 'No eFactor account found.',
                'user' => array(),
            );
        }

        $id = (int) ($user['id'] ?? 0);
        $status = strtolower((string) ($user['status'] ?? 'active'));
        $usable = $id > 0 && $status === 'active' && empty($user['deleted']);
        $lastLogin = trim((string) ($user['last_online'] ?? ''));

        return $this->foundResult(
            $usable,
            $usable ? 'eFactor account found.' : 'eFactor account found but is inactive or does not match.',
            array(
                'id' => $id,
                'full_name' => trim((string) ($user['full_name'] ?? '')),
                'first_name' => (string) ($user['first_name'] ?? ''),
                'last_name' => (string) ($user['last_name'] ?? ''),
                'email' => (string) ($user['email'] ?? ''),
                'phone' => (string) ($user['phone'] ?? $user['mobile'] ?? ''),
                'job_title' => (string) ($user['job_title'] ?? ''),
                'has_logged_in' => $lastLogin !== '' && $lastLogin !== '0000-00-00 00:00:00',
                'last_login_at' => $lastLogin !== '' && $lastLogin !== '0000-00-00 00:00:00' ? $lastLogin : null,
            )
        );
    }

    protected function foundResult($usable, $message, array $user)
    {
        $presented = $this->presentUser($user);

        return array(
            'success' => true,
            'found' => true,
            'usable' => (bool) $usable,
            'can_invite' => false,
            'identity_status' => 'needs_verify',
            'message' => (string) $message,
            'user' => $presented,
        );
    }

    protected function presentUser(array $user)
    {
        $id = (int) ($user['id'] ?? $user['factor_id'] ?? $user['external_user_id'] ?? $user['main_user_id'] ?? 0);
        $name = trim((string) ($user['full_name'] ?? $user['display_name'] ?? $user['name'] ?? ''));
        if ($name === '') {
            $name = trim(trim((string) ($user['first_name'] ?? '')) . ' ' . trim((string) ($user['last_name'] ?? '')));
        }
        $lastLogin = $user['last_login'] ?? $user['last_login_at'] ?? $user['last_online'] ?? null;
        $lastLogin = is_string($lastLogin) ? trim($lastLogin) : $lastLogin;
        if ($lastLogin === '' || $lastLogin === '0000-00-00 00:00:00') {
            $lastLogin = null;
        }

        return array(
            'id' => $id,
            'factor_id' => $id,
            'external_user_id' => $id,
            'main_user_id' => $id,
            'full_name' => $name,
            'display_name' => $name,
            'email' => trim((string) ($user['email'] ?? $user['email_address'] ?? '')),
            'phone' => trim((string) ($user['phone'] ?? $user['mobile'] ?? '')),
            'job_title' => trim((string) ($user['job_title'] ?? '')),
            'is_active' => array_key_exists('is_active', $user) ? (int) $user['is_active'] : 1,
            'has_logged_in' => !empty($user['has_logged_in']) || $lastLogin !== null,
            'last_login' => $lastLogin,
            'last_login_at' => $lastLogin,
            'first_login_at' => $user['first_login_at'] ?? null,
        );
    }

    protected function searchMainUsers(FactorMainUserApiService $api, $term, $field)
    {
        $searchTerm = (string) $term;
        if ($field === 'name') {
            $parts = preg_split('/\s+/', trim((string) $term));
            $parts = is_array($parts) ? $parts : array();
            $searchTerm = (string) (count($parts) > 1 ? $parts[count($parts) - 1] : $term);
        }
        $search = $api->users(1, $field === 'name' ? 100 : 8, $searchTerm, 'active');
        if (empty($search['success'])) {
            return array();
        }
        $data = is_array($search['data'] ?? null) ? $search['data'] : array();
        $want = strtolower(trim((string) $term));
        $wantPhone = preg_replace('/\D+/', '', (string) $term);
        $matches = array();
        foreach ((array) ($data['users'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($field === 'email' && strtolower((string) ($row['email'] ?? '')) === $want) {
                $matches[] = $row;
            }
            if ($field === 'phone') {
                $stored = preg_replace('/\D+/', '', (string) ($row['phone'] ?? ''));
                if ($stored !== '' && $wantPhone !== '' && substr($stored, -10) === substr($wantPhone, -10)) {
                    $matches[] = $row;
                }
            }
            if ($field === 'name' && strtolower(trim((string) ($row['full_name'] ?? ''))) === $want) {
                $matches[] = $row;
            }
        }

        return $matches;
    }

    protected function mainUserApiKey()
    {
        if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            return \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
        }

        return trim((string) (getenv('MAIN_USER_API_KEY') ?: ''));
    }
}
