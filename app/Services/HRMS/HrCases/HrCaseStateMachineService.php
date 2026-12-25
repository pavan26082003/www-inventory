<?php

namespace App\Services\HRMS\HrCases;

use App\Models\HRMS\HRMSBaseModel;

/** Single authority for HR Case status changes. PHP 7.4 compatible. */
class HrCaseStateMachineService extends HRMSBaseModel
{
    private const TERMINAL = array('closed', 'cancelled');

    public function transition(
        $brandId,
        int $caseId,
        int $actorUserId,
        string $targetStatus,
        string $reason,
        array $options = array()
    ): array {
        $targetStatus = trim($targetStatus);
        $reason = trim($reason);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $caseId <= 0 || $targetStatus === '') {
            throw new \InvalidArgumentException('HR Case transition is incomplete.');
        }

        $this->beginTransaction();
        try {
            $row = $this->fetchOne(
                'SELECT * FROM hrms_hr_cases WHERE brand_id = ? AND id = ? FOR UPDATE',
                array($brandId, $caseId)
            );
            if (empty($row)) {
                throw new \InvalidArgumentException('HR Case was not found.');
            }

            $current = (string) ($row['status'] ?? '');
            $expectedVersion = (int) ($options['expected_version'] ?? 0);
            if ($expectedVersion > 0 && $expectedVersion !== (int) ($row['version_no'] ?? 1)) {
                throw new \LogicException('This HR Case changed after it was opened. Reload and try again.');
            }
            if ($current === $targetStatus) {
                throw new \LogicException('Duplicate HR Case transition request was rejected.');
            }
            if (!$this->isAllowed($current, $targetStatus, $options, $row)) {
                throw new \LogicException('HR Case cannot move from ' . $current . ' to ' . $targetStatus . '.');
            }
            if ($this->requiresReason($targetStatus, $current) && $reason === '') {
                throw new \InvalidArgumentException('A reason is required for this HR Case transition.');
            }

            if (in_array($targetStatus, array('resolved', 'closed'), true)) {
                (new HrCaseReadinessService())->assertReadyForTransition($brandId, $caseId, $targetStatus);
            }

            $updates = array(
                'status' => $targetStatus,
                'version_no' => ((int) ($row['version_no'] ?? 1)) + 1,
                'next_action' => $this->nextActionFor($targetStatus),
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'updated_at' => $this->now(),
            );

            if ($targetStatus === 'on_hold') {
                $updates['prior_status'] = $current;
                $updates['hold_reason'] = $reason !== '' ? $reason : null;
            }

            if ($current === 'on_hold' && $targetStatus !== 'on_hold' && $targetStatus !== 'cancelled') {
                $updates['prior_status'] = null;
                $updates['hold_reason'] = null;
            }

            if ($targetStatus === 'triage' && empty($row['triaged_at'])) {
                $updates['triaged_at'] = $this->now();
            }
            if ($targetStatus === 'resolved' && empty($row['resolved_at'])) {
                $updates['resolved_at'] = $this->now();
            }
            if ($targetStatus === 'closed' && empty($row['closed_at'])) {
                $updates['closed_at'] = $this->now();
                if (empty($row['resolved_at'])) {
                    $updates['resolved_at'] = $this->now();
                }
            }
            if ($targetStatus === 'submitted' && empty($row['opened_at'])) {
                $updates['opened_at'] = $this->now();
            }

            if (!$this->updateRows('hrms_hr_cases', $updates, array('brand_id' => $brandId, 'id' => $caseId))) {
                throw new \RuntimeException('Unable to update the HR Case state.');
            }

            $after = array_merge($row, $updates);
            (new HrCaseAuditService())->record(
                $brandId,
                $caseId,
                'hr_case.transition.' . $targetStatus,
                'HR Case moved to ' . str_replace('_', ' ', $targetStatus),
                $actorUserId,
                array(
                    'description' => $reason !== '' ? $reason : 'Controlled HR Case workflow transition.',
                    'reason' => $reason,
                    'actor_role' => (string) ($options['actor_role'] ?? 'hr'),
                    'visibility' => (string) ($options['visibility'] ?? 'internal'),
                    'before' => array(
                        'status' => $current,
                        'prior_status' => $row['prior_status'] ?? null,
                        'version_no' => $row['version_no'] ?? 1,
                    ),
                    'after' => array(
                        'status' => $targetStatus,
                        'prior_status' => $updates['prior_status'] ?? ($row['prior_status'] ?? null),
                        'version_no' => $updates['version_no'],
                    ),
                    'metadata' => isset($options['metadata']) && is_array($options['metadata']) ? $options['metadata'] : array(),
                )
            );

            $this->commitTransaction();
            try {
                (new HrCaseNotificationService())->queueForTransition($brandId, $caseId, $targetStatus, $actorUserId);
            } catch (\Throwable $notifyError) {
                // Notification queue must not roll back a successful governed transition.
            }
            return $after;
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
    }

    public function resume($brandId, int $caseId, int $actorUserId, string $reason = '', array $options = array()): array
    {
        $row = $this->fetchOne(
            'SELECT status, prior_status FROM hrms_hr_cases WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($row) || (string) ($row['status'] ?? '') !== 'on_hold') {
            throw new \LogicException('Only on-hold HR Cases can be resumed.');
        }
        $prior = trim((string) ($row['prior_status'] ?? ''));
        if ($prior === '' || !in_array($prior, $this->resumableStates(), true)) {
            throw new \LogicException('Stored prior status is missing or cannot be restored.');
        }
        $options['resume_to'] = $prior;
        return $this->transition($brandId, $caseId, $actorUserId, $prior, $reason !== '' ? $reason : 'Resumed from hold.', $options);
    }

    public function allowedTargets(string $current): array
    {
        $map = $this->transitionMap();
        return isset($map[$current]) ? $map[$current] : array();
    }

    public function isTerminal(string $status): bool
    {
        return in_array($status, self::TERMINAL, true);
    }

    private function isAllowed(string $current, string $target, array $options, array $row): bool
    {
        if ($current === 'on_hold') {
            if ($target === 'cancelled') {
                return true;
            }
            $resumeTo = trim((string) ($options['resume_to'] ?? ($row['prior_status'] ?? '')));
            return $target === $resumeTo && in_array($target, $this->resumableStates(), true);
        }
        return in_array($target, $this->allowedTargets($current), true);
    }

    private function transitionMap(): array
    {
        return array(
            'draft' => array('submitted', 'cancelled'),
            'submitted' => array('investigation', 'triage', 'on_hold', 'cancelled'),
            'triage' => array('assigned', 'investigation', 'on_hold', 'cancelled'),
            'assigned' => array('investigation', 'awaiting_response', 'on_hold', 'cancelled'),
            'investigation' => array('awaiting_response', 'decision_pending', 'on_hold', 'cancelled'),
            'awaiting_response' => array('investigation', 'decision_pending', 'on_hold', 'cancelled'),
            'decision_pending' => array('investigation', 'action_pending', 'resolved', 'on_hold', 'cancelled'),
            'action_pending' => array('resolved', 'investigation', 'on_hold', 'cancelled'),
            'resolved' => array('closed', 'investigation', 'on_hold'),
            'closed' => array(),
            'cancelled' => array(),
            'on_hold' => array(), // resume via prior_status / resume_to
        );
    }

    private function resumableStates(): array
    {
        return array(
            'draft', 'submitted', 'triage', 'assigned', 'investigation',
            'awaiting_response', 'decision_pending', 'action_pending', 'resolved',
        );
    }

    private function requiresReason(string $target, string $current): bool
    {
        if ($target === 'on_hold' || $target === 'cancelled') {
            return true;
        }
        if ($current === 'on_hold') {
            return false;
        }
        return false;
    }

    private function nextActionFor(string $status): ?string
    {
        $map = array(
            'draft' => 'Complete and submit case',
            'submitted' => 'Start Review',
            'triage' => 'Continue Review',
            'assigned' => 'Continue Review',
            'investigation' => 'Complete Review and finding',
            'awaiting_response' => 'Continue Review',
            'decision_pending' => 'Confirm Resolution',
            'action_pending' => 'Complete Resolution actions',
            'resolved' => 'Close case',
            'closed' => null,
            'cancelled' => null,
            'on_hold' => 'Resume when ready',
        );
        return array_key_exists($status, $map) ? $map[$status] : null;
    }
}
