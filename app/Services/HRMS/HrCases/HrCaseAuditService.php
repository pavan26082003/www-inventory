<?php

namespace App\Services\HRMS\HrCases;

use App\Models\HRMS\HRMSBaseModel;

/** Append-only HR Case event ledger. PHP 7.4 compatible. */
class HrCaseAuditService extends HRMSBaseModel
{
    public function record(
        $brandId,
        int $caseId,
        string $eventKey,
        string $title,
        int $actorUserId,
        array $options = array()
    ): int {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $caseId <= 0 || trim($eventKey) === '' || trim($title) === '') {
            throw new \InvalidArgumentException('HR Case audit event is incomplete.');
        }

        $case = $this->fetchOne(
            'SELECT id FROM hrms_hr_cases WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($case)) {
            throw new \InvalidArgumentException('HR Case was not found.');
        }

        $visibility = $this->pick(
            $options['visibility'] ?? 'internal',
            array('employee', 'participant', 'internal', 'restricted', 'highly_restricted'),
            'internal'
        );
        $actorRole = $this->pick(
            $options['actor_role'] ?? 'system',
            array('employee', 'manager', 'hr', 'investigator', 'approver', 'system'),
            'system'
        );

        $data = array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'event_key' => trim($eventKey),
            'event_title' => trim($title),
            'description' => $this->nullIfEmpty($options['description'] ?? ''),
            'actor_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'actor_role' => $actorRole,
            'visibility' => $visibility,
            'before_json' => $this->jsonOrNull($options['before'] ?? array()),
            'after_json' => $this->jsonOrNull($options['after'] ?? array()),
            'metadata_json' => $this->jsonOrNull($options['metadata'] ?? array()),
            'reason' => $this->nullIfEmpty($options['reason'] ?? ''),
            'created_at' => $this->now(),
        );

        $id = $this->insertRow('hrms_hr_case_events', $data);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to record the HR Case event.');
        }
        return $id;
    }

    private function jsonOrNull($value): ?string
    {
        if (!is_array($value) || empty($value)) {
            return null;
        }
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return is_string($encoded) ? $encoded : null;
    }

    private function pick($value, array $allowed, string $fallback): string
    {
        $value = trim((string) $value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }
}
