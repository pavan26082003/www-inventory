<?php

namespace App\Services\ERP;

use App\Services\Grid\FactorGridHttpClient;
use App\Services\HRMS\Authorization\FactorApiV1Client;

/**
 * Read-only proof that an id is an active Factor user.
 *
 * Inventory and other non-Factor callers use the Factor identity HTTP API.
 * This class does not query Factor's users table.
 *
 * PHP 7.4 compatible.
 */
class ErpFactorIdentityVerifier
{
    /**
     * @param int $factorUserId
     * @return array{verified:bool,factor_user_id:int,message:string}
     */
    public function verify($factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return array(
                'verified' => false,
                'factor_user_id' => 0,
                'grid_id' => null,
                'message' => 'Invalid Factor user id.',
            );
        }
        $response = (new FactorGridHttpClient())->lookup($factorUserId);
        return $this->fromLookup($response, $factorUserId);
    }

    /**
     * Verified Factor account for an email. Used when linking an Inventory employee.
     *
     * @param string $email
     * @return array{verified:bool,factor_user_id:int,message:string}
     */
    public function findByEmail($email)
    {
        $email = strtolower(trim((string) $email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array(
                'verified' => false,
                'factor_user_id' => 0,
                'grid_id' => null,
                'message' => 'A valid Factor email is required.',
            );
        }
        $response = (new FactorGridHttpClient())->lookup(0, $email);
        return $this->fromLookup($response, 0);
    }

    /**
     * One canonical Factor account from any combination of GRID, user id, email, and mobile.
     * A missing or unavailable GRID does not discard an otherwise verified numeric identity.
     * Conflicting claims are rejected. More than one candidate is not linked automatically.
     *
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function resolve(array $input)
    {
        $userId = (int) ($input['factor_user_id'] ?? ($input['user_id'] ?? 0));
        $email = strtolower(trim((string) ($input['email'] ?? ($input['efactor_email'] ?? ''))));
        $mobile = preg_replace('/\D+/', '', (string) ($input['mobile'] ?? ($input['efactor_mobile'] ?? '')));
        $gridInput = $input['grid_id'] ?? null;
        $parsedGrid = \App\Services\Factor\FactorGridIdentity::supplied($gridInput);
        $grid = !empty($parsedGrid['valid']) ? (string) $parsedGrid['value'] : '';
        $gridMalformed = $gridInput !== null && trim((string) $gridInput) !== '' && empty($parsedGrid['valid']);
        if ($userId <= 0 && $email === '' && $mobile === '' && $grid === '' && !$gridMalformed) {
            return array('verified' => false, 'factor_user_id' => 0, 'grid_id' => null,
                'reason' => 'missing_identifier', 'message' => 'Enter a GRID ID, Factor User ID, email, or mobile number.');
        }
        if ($gridMalformed && $userId <= 0 && $email === '' && $mobile === '') {
            return array('verified' => false, 'factor_user_id' => 0, 'grid_id' => null,
                'reason' => 'invalid_identifier', 'message' => 'Enter a valid GRID ID.');
        }
        $groups = array();
        $gridUnavailable = false;
        if ($userId > 0) {
            $rows = $this->candidateRows('user_id', (string) $userId);
            if ($rows === null) {
                return $this->unavailable();
            }
            $groups['user_id'] = $rows;
        }
        if ($email !== '') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return array('verified' => false, 'factor_user_id' => 0, 'grid_id' => null,
                    'reason' => 'invalid_identifier', 'message' => 'Enter a valid Factor email address.');
            }
            $rows = $this->candidateRows('email', $email);
            if ($rows === null) {
                return $this->unavailable();
            }
            $groups['email'] = $rows;
        }
        if ($mobile !== '') {
            if (strlen($mobile) < 8) {
                return array('verified' => false, 'factor_user_id' => 0, 'grid_id' => null,
                    'reason' => 'invalid_identifier', 'message' => 'Enter a valid Factor mobile number.');
            }
            $rows = $this->candidateRows('mobile', $mobile);
            if ($rows === null) {
                return $this->unavailable();
            }
            $groups['mobile'] = $rows;
        }
        if ($grid !== '') {
            $rows = $this->candidateRows('grid_id', $grid);
            if ($rows === null) {
                $gridUnavailable = true;
            } else {
                $groups['grid_id'] = $rows;
            }
        }
        if (!$groups) {
            return $gridUnavailable ? $this->unavailable() : array(
                'verified' => false, 'factor_user_id' => 0, 'grid_id' => null,
                'reason' => 'invalid_identifier', 'message' => 'Enter a valid GRID ID.');
        }
        $common = null;
        $byId = array();
        foreach ($groups as $kind => $rows) {
            $ids = array();
            foreach ($rows as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $ids[$id] = $id;
                $byId[$id] = $row;
            }
            if (!$ids) {
                if ($common !== null) {
                    return array('verified' => false, 'factor_user_id' => 0, 'grid_id' => null,
                        'reason' => 'identifier_conflict', 'message' => 'The supplied identifiers belong to different Factor accounts.');
                }
                $messages = array(
                    'grid_id' => 'No Factor account has this GRID ID.',
                    'email' => 'No Factor account has this email address.',
                    'mobile' => 'No Factor account has this mobile number.',
                    'user_id' => 'No Factor account has this User ID.',
                );
                return array('verified' => false, 'factor_user_id' => 0, 'grid_id' => null,
                    'reason' => 'not_found', 'message' => isset($messages[$kind]) ? $messages[$kind] : 'No Factor account matched the supplied identity.');
            }
            if (count($ids) > 1 && count($groups) === 1) {
                return array('verified' => false, 'factor_user_id' => 0, 'grid_id' => null,
                    'reason' => 'ambiguous_match', 'message' => 'More than one Factor account matches. Add another identifier.');
            }
            $common = $common === null ? $ids : array_intersect_key($common, $ids);
        }
        $common = is_array($common) ? array_values($common) : array();
        if (!$common) {
            return array('verified' => false, 'factor_user_id' => 0, 'grid_id' => null,
                'reason' => 'identifier_conflict', 'message' => 'The supplied identifiers belong to different Factor accounts.');
        }
        if (count($common) !== 1) {
            return array('verified' => false, 'factor_user_id' => 0, 'grid_id' => null,
                'reason' => 'ambiguous_match', 'message' => 'More than one Factor account matches. Add another identifier.');
        }
        $row = $byId[(int) $common[0]];
        $usable = strtolower((string) ($row['status'] ?? '')) === 'active'
            && (int) ($row['deleted'] ?? 0) === 0
            && (int) ($row['disable_login'] ?? 0) === 0;
        if (!$usable) {
            return array('verified' => false, 'factor_user_id' => (int) $row['id'], 'grid_id' => null,
                'reason' => 'inactive', 'message' => 'The matched Factor account is inactive or deleted.');
        }
        $gridValue = trim((string) ($row['grid_id'] ?? ''));
        if ($grid !== '' && !$gridUnavailable && $gridValue !== '' && strcmp($gridValue, $grid) !== 0) {
            return array('verified' => false, 'factor_user_id' => (int) $row['id'], 'grid_id' => null,
                'reason' => 'identifier_conflict', 'message' => 'The GRID ID does not belong to this Factor account.');
        }
        return array(
            'verified' => true,
            'factor_user_id' => (int) $row['id'],
            'grid_id' => $gridValue === '' ? null : $gridValue,
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'first_name' => (string) ($row['first_name'] ?? ''),
            'last_name' => (string) ($row['last_name'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'grid_status' => $gridUnavailable ? 'unavailable' : ($gridValue === '' ? 'not_assigned' : 'saved'),
            'reason' => 'verified',
            'message' => 'Factor identity verified.',
        );
    }

    /**
     * Shared Factor HTTP candidate read used by Inventory and HRMS.
     * Throws when Factor cannot be reached. An empty list is a real miss, not a failed query.
     *
     * @param string $identifier
     * @param string $value
     * @return array<int,array<string,mixed>>
     */
    public function fetchCandidates($identifier, $value)
    {
        $users = (new FactorApiV1Client())->candidates($identifier, $value);
        $rows = array();
        foreach ($users as $user) {
            if (is_array($user)) {
                $rows[] = $user;
            }
        }
        return $rows;
    }

    /**
     * @param string $identifier
     * @param string $value
     * @return array<int,array<string,mixed>>|null null when Factor cannot be reached
     */
    private function candidateRows($identifier, $value)
    {
        try {
            return $this->fetchCandidates($identifier, $value);
        } catch (\Throwable $e) {
            log_message('error', 'Factor candidate lookup failed: ' . get_class($e));
            return null;
        }
    }

    /**
     * @param array<string,mixed> $response
     * @param int $factorUserId
     * @return array<string,mixed>
     */
    private function fromLookup(array $response, $factorUserId)
    {
        if (empty($response['ok'])) {
            return $this->unavailable();
        }
        $body = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $data = isset($body['data']) && is_array($body['data']) ? $body['data'] : array();
        $error = (string) ($data['error_code'] ?? ($body['error_code'] ?? ''));
        if ($error !== '' || empty($body['success']) || empty($data['exists'])) {
            return array(
                'verified' => false,
                'factor_user_id' => (int) ($data['id'] ?? $data['user_id'] ?? 0),
                'grid_id' => null,
                'message' => (string) ($body['message'] ?? 'Factor identity was not found.'),
            );
        }
        $usable = !isset($data['usable']) || !empty($data['usable']);
        $id = (int) ($data['id'] ?? $data['user_id'] ?? $factorUserId);
        if (!$usable || $id <= 0) {
            return array(
                'verified' => false,
                'factor_user_id' => $id,
                'grid_id' => null,
                'message' => 'Factor identity is disabled.',
            );
        }
        $grid = trim((string) ($data['grid_id'] ?? ''));
        return array(
            'verified' => true,
            'factor_user_id' => $id,
            'grid_id' => $grid === '' ? null : $grid,
            'email' => (string) ($data['email'] ?? ''),
            'first_name' => (string) ($data['first_name'] ?? ''),
            'last_name' => (string) ($data['last_name'] ?? ''),
            'message' => 'Factor identity verified.',
        );
    }

    /**
     * @return array{verified:bool,factor_user_id:int,grid_id:null,message:string}
     */
    private function unavailable()
    {
        return array(
            'verified' => false,
            'factor_user_id' => 0,
            'grid_id' => null,
            'reason' => 'lookup_unavailable',
            'message' => 'Factor identity verification is unavailable.',
        );
    }
}
