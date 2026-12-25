<?php

namespace Api\V1\Factor;

use App\Controllers\Security_Controller;

/**
 * Factor identity reads by grid_id.
 * GET /api/v1/factor/me follows the Control Center me contract:
 * session user only, grid_id read from users.grid_id, never from the URL.
 * PHP 7.4.33 compatible.
 */
class FactorMeApiController extends Security_Controller
{
    use FactorApiAuthTrait;

    public function __construct()
    {
        parent::__construct(false);
    }

    /**
     * Who am I: the signed-in user's grid_id from the users table.
     */
    public function me()
    {
        if (!isset($this->login_user) || empty($this->login_user->id)) {
            return $this->response->setStatusCode(401)->setJSON(array(
                'success' => false,
                'message' => 'Sign in is required.',
                'source' => 'factor_api',
            ));
        }

        $userId = (int) $this->login_user->id;
        $gridId = $this->sessionGridId($userId);
        $name = trim((string) ($this->login_user->first_name ?? '') . ' ' . (string) ($this->login_user->last_name ?? ''));

        $this->response->setHeader('Cache-Control', 'no-store, private');

        return $this->response->setJSON(array(
            'success' => true,
            'message' => $gridId !== '' ? 'Current user loaded.' : 'This user has no grid_id yet.',
            'data' => array(
                'grid_id' => $gridId !== '' ? $gridId : null,
                'has_grid_id' => $gridId !== '',
                'name' => $name,
                'email' => (string) ($this->login_user->email ?? ''),
            ),
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    /**
     * Resolve one Factor account from grid_id. API key required.
     */
    public function show()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = $this->requestPayload();
        $payload = $this->gridFirstPayload($payload);
        $gridId = trim((string) ($payload['grid_id'] ?? ''));
        if ($gridId === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'grid_id is required.',
                'error_code' => 'INVALID_REQUEST',
                'source' => 'factor_api',
            ));
        }
        $subject = $this->resolveRequestSubject(array('grid_id' => $gridId));
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $row = isset($subject['row']) && is_array($subject['row']) ? $subject['row'] : array();
        if (empty($row['id'])) {
            try {
                $found = \Config\Database::connect()->query(
                    'SELECT id, first_name, last_name, email, phone, status, user_type, role_id, image, address, deleted, disable_login, email_verified, job_title, created_at, last_online, first_login_at, grid_id FROM users WHERE grid_id = ? AND deleted = 0 LIMIT 1',
                    array($gridId)
                )->getRowArray();
                $row = is_array($found) ? $found : array();
            } catch (\Throwable $e) {
                $row = array();
            }
        }
        if (empty($row['id'])) {
            return $this->response->setStatusCode(404)->setJSON(array(
                'success' => false,
                'message' => 'Unknown GRID ID.',
                'error_code' => 'UNKNOWN_GRID',
                'source' => 'factor_api',
            ));
        }
        $first = trim((string) ($row['first_name'] ?? ''));
        $last = trim((string) ($row['last_name'] ?? ''));
        $display = trim($first . ' ' . $last);
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Factor account loaded.',
            'data' => array(
                'grid_id' => $subject['grid_id'],
                'has_grid_id' => trim((string) ($subject['grid_id'] ?? '')) !== '',
                'first_name' => $first,
                'last_name' => $last,
                'display_name' => $display !== '' ? $display : (string) ($row['email'] ?? ''),
                'email' => (string) ($row['email'] ?? ''),
                'phone' => (string) ($row['phone'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'job_title' => (string) ($row['job_title'] ?? ''),
            ),
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    /**
     * @param int $userId
     * @return string
     */
    private function sessionGridId($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return '';
        }
        try {
            $row = \Config\Database::connect()->query(
                'SELECT grid_id FROM users WHERE id = ? AND deleted = 0 LIMIT 1',
                array($userId)
            )->getRowArray();
        } catch (\Throwable $e) {
            return '';
        }
        $gridId = trim((string) ($row['grid_id'] ?? ''));
        return $gridId;
    }
}
