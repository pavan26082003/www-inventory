<?php

namespace App\Services\HRMS\HrCases;

use App\Models\HRMS\HRMSBaseModel;

/**
 * Queues HR Case notification deliveries without inventing a parallel mail stack.
 * When no shared delivery adapter is configured, records remain delivery_unavailable.
 * PHP 7.4 compatible.
 */
class HrCaseNotificationService extends HRMSBaseModel
{
    public function queueEvent($brandId, int $caseId, string $notificationKey, array $recipients, array $options = array()): array
    {
        $notificationKey = trim($notificationKey);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $caseId <= 0 || $notificationKey === '') {
            throw new \InvalidArgumentException('HR Case notification event is incomplete.');
        }
        $case = $this->fetchOne(
            'SELECT id, case_number, status, case_owner_user_id, investigator_user_id, reporter_user_id, primary_subject_user_id
             FROM hrms_hr_cases WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($case)) {
            throw new \InvalidArgumentException('HR Case was not found.');
        }

        $now = $this->now();
        $queued = array();
        $channel = trim((string) ($options['channel'] ?? 'in_app'));
        if ($channel === '') {
            $channel = 'in_app';
        }

        foreach ($recipients as $recipient) {
            if (!is_array($recipient)) {
                continue;
            }
            $userId = (int) ($recipient['user_id'] ?? 0);
            $address = trim((string) ($recipient['address'] ?? ''));
            if ($userId <= 0 && $address === '') {
                continue;
            }

            $existing = $this->fetchOne(
                "SELECT id, status FROM hrms_hr_case_notifications
                 WHERE brand_id=? AND case_id=? AND notification_key=?
                   AND COALESCE(recipient_user_id,0)=? AND COALESCE(recipient_address,'')=?
                 LIMIT 1",
                array($brandId, $caseId, $notificationKey, $userId, $address)
            );
            if (!empty($existing['id']) && in_array((string) ($existing['status'] ?? ''), array('queued', 'sent', 'delivery_unavailable'), true)) {
                $queued[] = $existing;
                continue;
            }

            $adapterReady = !empty($options['delivery_adapter_ready']);
            $status = $adapterReady ? 'queued' : 'delivery_unavailable';
            $row = array(
                'brand_id' => $brandId,
                'case_id' => $caseId,
                'notification_key' => $notificationKey,
                'channel' => $channel,
                'recipient_user_id' => $userId > 0 ? $userId : null,
                'recipient_address' => $address !== '' ? $address : null,
                'status' => $status,
                'last_error' => $adapterReady ? null : 'No approved HR Cases notification delivery adapter is configured for this installation.',
                'sent_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            );
            $id = $this->insertRow('hrms_hr_case_notifications', $row);
            if ($id > 0) {
                $row['id'] = $id;
                $queued[] = $row;
            }
        }

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.notification.queued',
            'HR Case notification event recorded',
            (int) ($options['actor_user_id'] ?? 0),
            array(
                'description' => $notificationKey . ' → ' . count($queued) . ' recipient(s)',
                'visibility' => 'internal',
                'actor_role' => (string) ($options['actor_role'] ?? 'system'),
                'metadata' => array(
                    'notification_key' => $notificationKey,
                    'recipient_count' => count($queued),
                    'delivery_status' => !empty($options['delivery_adapter_ready']) ? 'queued' : 'delivery_unavailable',
                ),
            )
        );

        return array(
            'notification_key' => $notificationKey,
            'deliveries' => $queued,
            'delivery_adapter_ready' => !empty($options['delivery_adapter_ready']),
        );
    }

    public function queueForTransition($brandId, int $caseId, string $targetStatus, int $actorUserId): array
    {
        $case = $this->fetchOne('SELECT * FROM hrms_hr_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
        if (empty($case)) {
            return array();
        }

        $map = array(
            'submitted' => array('key' => 'case_submitted', 'roles' => array('owner', 'hr')),
            'triage' => array('key' => 'case_triage', 'roles' => array('owner', 'hr')),
            'assigned' => array('key' => 'case_assigned', 'roles' => array('owner', 'investigator')),
            'investigation' => array('key' => 'investigation_started', 'roles' => array('investigator', 'owner')),
            'awaiting_response' => array('key' => 'awaiting_response', 'roles' => array('investigator', 'owner')),
            'decision_pending' => array('key' => 'decision_pending', 'roles' => array('owner', 'hr')),
            'action_pending' => array('key' => 'action_pending', 'roles' => array('owner', 'hr')),
            'resolved' => array('key' => 'case_resolved', 'roles' => array('owner', 'reporter')),
            'closed' => array('key' => 'case_closed', 'roles' => array('owner', 'reporter')),
            'on_hold' => array('key' => 'case_on_hold', 'roles' => array('owner', 'investigator')),
            'cancelled' => array('key' => 'case_cancelled', 'roles' => array('owner', 'reporter')),
        );
        if (!isset($map[$targetStatus])) {
            return array();
        }

        $recipients = array();
        foreach ($map[$targetStatus]['roles'] as $role) {
            if ($role === 'owner') {
                $id = (int) ($case['case_owner_user_id'] ?? 0);
                if ($id > 0) {
                    $recipients[] = array('user_id' => $id);
                }
            }
            if ($role === 'investigator') {
                $id = (int) ($case['investigator_user_id'] ?? 0);
                if ($id > 0) {
                    $recipients[] = array('user_id' => $id);
                }
            }
            if ($role === 'reporter') {
                $id = (int) ($case['reporter_user_id'] ?? 0);
                if ($id > 0) {
                    $recipients[] = array('user_id' => $id);
                }
            }
            if ($role === 'hr') {
                if ($actorUserId > 0) {
                    $recipients[] = array('user_id' => $actorUserId);
                }
                $ownerId = (int) ($case['case_owner_user_id'] ?? 0);
                if ($ownerId > 0) {
                    $recipients[] = array('user_id' => $ownerId);
                }
            }
        }

        return $this->queueEvent($brandId, $caseId, $map[$targetStatus]['key'], $recipients, array(
            'actor_user_id' => $actorUserId,
            'actor_role' => 'system',
        ));
    }
}
