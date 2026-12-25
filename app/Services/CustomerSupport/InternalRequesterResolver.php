<?php

namespace App\Services\CustomerSupport;

use RuntimeException;

/**
 * Read-only lookup of an E-Factor user who may request internal support.
 *
 * Does not read HRMS payroll, identity documents, or performance data.
 * Does not write factor_db2. PHP 7.4.33 compatible.
 */
class InternalRequesterResolver
{
    /**
     * @param int $factorUserId
     * @return array
     */
    public function resolve($factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return $this->missing('An internal requester is required.');
        }

        try {
            $db = \Config\Database::connect();
            $row = $db->query(
                "SELECT id, first_name, last_name, email
                 FROM users
                 WHERE id = ?
                   AND deleted = 0
                   AND status = 'active'
                   AND disable_login = 0
                 LIMIT 1",
                array($factorUserId)
            )->getRowArray();
        } catch (\Throwable $e) {
            return $this->missing('The internal requester could not be checked.');
        }

        if (!$row || empty($row['id'])) {
            return $this->missing('The internal requester was not found or cannot sign in.');
        }

        $first = trim((string) (isset($row['first_name']) ? $row['first_name'] : ''));
        $last = trim((string) (isset($row['last_name']) ? $row['last_name'] : ''));
        $name = trim($first . ' ' . $last);
        $email = trim((string) (isset($row['email']) ? $row['email'] : ''));
        if ($name === '') {
            $name = $email !== '' ? $email : ('User ' . $factorUserId);
        }

        return array(
            'ok' => true,
            'factor_user_id' => (int) $row['id'],
            'display_name' => $name,
            'email' => $email,
            'active' => true,
            'message' => ''
        );
    }

    /**
     * @param string $message
     * @return array
     */
    protected function missing($message)
    {
        return array(
            'ok' => false,
            'factor_user_id' => 0,
            'display_name' => '',
            'email' => '',
            'active' => false,
            'message' => $message
        );
    }
}
