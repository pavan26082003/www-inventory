<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use Config\HRMS_Database;
use DomainException;

/**
 * HRMS-local approval that a static integration may use one Factor brand and branch.
 * The table does not store tokens or Factor master data.
 */
final class AttendanceIntegrationGrantService
{
    public function isActive(string $tokenId, string $brandId, string $branchId): bool
    {
        $row = HRMS_Database::ci()->query(
            "SELECT id FROM hrms_attendance_integration_grants
              WHERE token_id = ? AND brand_id = ? AND branch_id = ? AND status = 'active'
              LIMIT 1",
            array($tokenId, $brandId, $branchId)
        )->getRowArray();
        return (bool) $row;
    }

    /** @return array<string,mixed> */
    public function grant(string $tokenId, string $brandId, string $branchId, int $actorId, string $note = ''): array
    {
        $note = trim($note);
        if (strlen($note) > 250) {
            throw new DomainException('The approval note must be 250 characters or fewer.');
        }
        $db = HRMS_Database::ci();
        $existing = $db->query(
            'SELECT id, status FROM hrms_attendance_integration_grants WHERE token_id = ? AND brand_id = ? AND branch_id = ? LIMIT 1',
            array($tokenId, $brandId, $branchId)
        )->getRowArray();
        $now = date('Y-m-d H:i:s');
        if ($existing) {
            $db->table('hrms_attendance_integration_grants')->where('id', (int) $existing['id'])->update(array(
                'status' => 'active',
                'authorized_by_user_id' => $actorId,
                'authorized_at' => $now,
                'revoked_by_user_id' => null,
                'revoked_at' => null,
                'revoke_reason' => null,
                'note' => $note !== '' ? $note : null,
                'updated_at' => $now,
            ));
            $id = (int) $existing['id'];
        } else {
            $db->table('hrms_attendance_integration_grants')->insert(array(
                'token_id' => $tokenId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'status' => 'active',
                'authorized_by_user_id' => $actorId,
                'authorized_at' => $now,
                'note' => $note !== '' ? $note : null,
                'created_at' => $now,
            ));
            $id = (int) $db->insertID();
        }
        return $this->find($id);
    }

    /** @return array<string,mixed> */
    public function revoke(string $tokenId, string $brandId, string $branchId, int $actorId, string $reason): array
    {
        $reason = trim($reason);
        if (strlen($reason) < 8 || strlen($reason) > 250) {
            throw new DomainException('Provide a revocation reason of 8–250 characters.');
        }
        $db = HRMS_Database::ci();
        $existing = $db->query(
            "SELECT id FROM hrms_attendance_integration_grants
              WHERE token_id = ? AND brand_id = ? AND branch_id = ? AND status = 'active' LIMIT 1",
            array($tokenId, $brandId, $branchId)
        )->getRowArray();
        if (!$existing) {
            throw new DomainException('No active integration grant was found for that company and branch.');
        }
        $now = date('Y-m-d H:i:s');
        $db->table('hrms_attendance_integration_grants')->where('id', (int) $existing['id'])->update(array(
            'status' => 'revoked',
            'revoked_by_user_id' => $actorId,
            'revoked_at' => $now,
            'revoke_reason' => $reason,
            'updated_at' => $now,
        ));
        return $this->find((int) $existing['id']);
    }

    /** @return array<string,mixed> */
    private function find(int $id): array
    {
        $row = HRMS_Database::ci()->query(
            'SELECT id, token_id, brand_id, branch_id, status, authorized_by_user_id, authorized_at, revoked_at
               FROM hrms_attendance_integration_grants WHERE id = ? LIMIT 1',
            array($id)
        )->getRowArray();
        return is_array($row) ? $row : array();
    }
}
