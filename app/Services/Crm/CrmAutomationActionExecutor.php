<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesActivityService;
use App\Services\Sales\SalesLeadService;

/**
 * Whitelisted automation actions — always via existing CRM/Sales services.
 */
class CrmAutomationActionExecutor
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    /**
     * @return array{status:string,detail:?string}
     */
    public function execute(array $context, string $actionType, array $action, string $entityType, int $entityId, array $record, array $eventMeta = array()): array
    {
        $type = preg_replace('/[^a-z0-9_]/', '', strtolower($actionType));
        $allowed = array(
            'assign_user', 'assign_team', 'change_lead_stage', 'change_lead_temperature',
            'change_opportunity_stage', 'create_task', 'create_followup', 'add_note',
            'notify_owner', 'notify_user', 'create_timeline_event', 'set_priority',
            'assign_conversation', 'change_conversation_status', 'notify_mark_won',
        );
        if (!in_array($type, $allowed, true)) {
            return array('status' => 'Blocked', 'detail' => 'Action not allowed: ' . $type);
        }

        try {
            switch ($type) {
                case 'assign_user':
                    $uid = (int) ($action['user_id'] ?? $action['target_user_id'] ?? 0);
                    if ($uid <= 0) {
                        return array('status' => 'Failed', 'detail' => 'user_id required');
                    }
                    if ($entityType === 'lead') {
                        (new SalesLeadService())->assign($context, $entityId, $uid, 'Automation assign_user');
                    } elseif ($entityType === 'conversation') {
                        (new CrmCommunicationService())->assign($context, $entityId, array('owner_user_id' => $uid));
                    } elseif (in_array($entityType, array('opportunity', 'crm_opportunity'), true)) {
                        $this->model->db()->table('crm_opportunities')->where('id', $entityId)->update(array('owner_user_id' => $uid));
                    }
                    return array('status' => 'Succeeded', 'detail' => 'Assigned user ' . $uid);

                case 'change_lead_stage':
                    if ($entityType !== 'lead') {
                        return array('status' => 'Skipped', 'detail' => 'Not a lead');
                    }
                    $stage = trim((string) ($action['stage'] ?? $action['status'] ?? ''));
                    if ($stage === '') {
                        return array('status' => 'Failed', 'detail' => 'stage required');
                    }
                    (new SalesLeadService())->updateStatus($context, $entityId, array('status' => $stage));
                    return array('status' => 'Succeeded', 'detail' => 'Stage → ' . $stage);

                case 'change_lead_temperature':
                    if ($entityType !== 'lead' || !$this->model->db()->fieldExists('temperature', 'sales_leads')) {
                        return array('status' => 'Skipped', 'detail' => 'Temperature unavailable');
                    }
                    $temp = trim((string) ($action['temperature'] ?? 'Warm'));
                    $this->model->db()->table('sales_leads')->where('id', $entityId)->update(array('temperature' => $temp));
                    return array('status' => 'Succeeded', 'detail' => 'Temperature → ' . $temp);

                case 'change_opportunity_stage':
                    if (!in_array($entityType, array('opportunity', 'crm_opportunity'), true)) {
                        return array('status' => 'Skipped', 'detail' => 'Not an opportunity');
                    }
                    $stage = trim((string) ($action['stage'] ?? ''));
                    if ($stage === '') {
                        return array('status' => 'Failed', 'detail' => 'stage required');
                    }
                    // Block silent Won/Lost via generic stage action
                    if (in_array(strtolower($stage), array('won', 'lost'), true)) {
                        return array('status' => 'Blocked', 'detail' => 'Won/Lost must use explicit domain flows, not automation stage change');
                    }
                    (new CrmOpportunityService())->updateStage($context, $entityId, $stage, array());
                    return array('status' => 'Succeeded', 'detail' => 'Opportunity stage → ' . $stage);

                case 'create_task':
                case 'create_followup':
                    $related = $this->relatedPayload($entityType, $entityId);
                    if (!$related) {
                        return array('status' => 'Failed', 'detail' => 'No related entity');
                    }
                    $dueMinutes = (int) ($action['due_minutes'] ?? 60);
                    $when = date('Y-m-d H:i:s', time() + max(5, $dueMinutes) * 60);
                    $subject = trim((string) ($action['subject'] ?? 'Automated follow-up'));
                    (new SalesActivityService())->create($context, array_merge($related, array(
                        'type' => $type === 'create_followup' ? 'followup' : 'task',
                        'subject' => $subject,
                        'status' => 'Scheduled',
                        'when' => $when,
                        'due' => $when,
                        'notes' => (string) ($action['notes'] ?? 'Created by CRM automation'),
                    )));
                    return array('status' => 'Succeeded', 'detail' => 'Activity created');

                case 'add_note':
                    $related = $this->relatedPayload($entityType, $entityId);
                    if (!$related) {
                        return array('status' => 'Failed', 'detail' => 'No related entity');
                    }
                    (new SalesActivityService())->create($context, array_merge($related, array(
                        'type' => 'note',
                        'subject' => trim((string) ($action['subject'] ?? 'Automation note')),
                        'notes' => (string) ($action['body'] ?? $action['notes'] ?? ''),
                        'status' => 'Completed',
                    )));
                    return array('status' => 'Succeeded', 'detail' => 'Note added');

                case 'create_timeline_event':
                    $tlType = $entityType === 'crm_opportunity' ? 'opportunity' : $entityType;
                    if ($tlType === 'conversation') {
                        return array('status' => 'Skipped', 'detail' => 'Use conversation timeline via linked CRM entity');
                    }
                    (new CrmTimelineService())->add(
                        $context,
                        $tlType,
                        $entityId,
                        'automation',
                        (string) ($action['description'] ?? 'Automation event'),
                        array('automation' => true)
                    );
                    return array('status' => 'Succeeded', 'detail' => 'Timeline event');

                case 'set_priority':
                    $prio = trim((string) ($action['priority'] ?? 'High'));
                    if ($entityType === 'lead' && $this->model->db()->fieldExists('priority', 'sales_leads')) {
                        $this->model->db()->table('sales_leads')->where('id', $entityId)->update(array('priority' => $prio));
                        return array('status' => 'Succeeded', 'detail' => 'Priority → ' . $prio);
                    }
                    if ($entityType === 'conversation' && $this->model->db()->fieldExists('priority', 'crm_communications')) {
                        $this->model->db()->table('crm_communications')->where('id', $entityId)->update(array('priority' => $prio));
                        return array('status' => 'Succeeded', 'detail' => 'Priority → ' . $prio);
                    }
                    return array('status' => 'Skipped', 'detail' => 'Priority field unavailable');

                case 'assign_conversation':
                    if ($entityType !== 'conversation') {
                        return array('status' => 'Skipped', 'detail' => 'Not a conversation');
                    }
                    $uid = (int) ($action['user_id'] ?? 0);
                    (new CrmCommunicationService())->assign($context, $entityId, array('owner_user_id' => $uid ?: null));
                    return array('status' => 'Succeeded', 'detail' => 'Conversation assigned');

                case 'change_conversation_status':
                    if ($entityType !== 'conversation') {
                        return array('status' => 'Skipped', 'detail' => 'Not a conversation');
                    }
                    $status = trim((string) ($action['status'] ?? 'Open'));
                    (new CrmCommunicationService())->setStatus($context, $entityId, array('status' => $status));
                    return array('status' => 'Succeeded', 'detail' => 'Status → ' . $status);

                case 'notify_owner':
                case 'notify_user':
                    $uid = (int) ($action['user_id'] ?? $record['owner_user_id'] ?? 0);
                    if ($type === 'notify_user') {
                        $uid = (int) ($action['user_id'] ?? 0);
                    }
                    if ($uid <= 0) {
                        return array('status' => 'Skipped', 'detail' => 'No user to notify');
                    }
                    (new CrmAutomationNotifier())->notify($context, $uid, array(
                        'type' => 'automation',
                        'title' => (string) ($action['title'] ?? 'CRM Automation'),
                        'message' => (string) ($action['message'] ?? 'An automation rule matched a record.'),
                        'entity_type' => $entityType,
                        'entity_id' => $entityId,
                        'action_url' => (string) ($action['action_url'] ?? $this->deepLink($entityType, $entityId)),
                    ));
                    return array('status' => 'Succeeded', 'detail' => 'Notification queued');

                case 'notify_mark_won':
                    // Assistive only — never auto-Win
                    $uid = (int) ($record['owner_user_id'] ?? $context['user_id'] ?? 0);
                    if ($uid > 0) {
                        (new CrmAutomationNotifier())->notify($context, $uid, array(
                            'type' => 'automation',
                            'title' => 'Review opportunity for Won',
                            'message' => (string) ($action['message'] ?? 'Automation suggests marking this opportunity Won. Confirm manually.'),
                            'entity_type' => 'opportunity',
                            'entity_id' => $entityId,
                            'action_url' => '#crm/opportunities/' . $entityId,
                        ));
                    }
                    return array('status' => 'Succeeded', 'detail' => 'Owner notified (no auto-Won)');
            }
        } catch (\Throwable $e) {
            return array('status' => 'Failed', 'detail' => $e->getMessage());
        }
        return array('status' => 'Skipped', 'detail' => 'Unhandled');
    }

    protected function relatedPayload(string $entityType, int $entityId): ?array
    {
        if ($entityType === 'lead') {
            return array('related_entity_type' => 'lead', 'related_entity_id' => $entityId);
        }
        if (in_array($entityType, array('opportunity', 'crm_opportunity'), true)) {
            return array('related_entity_type' => 'crm_opportunity', 'related_entity_id' => $entityId);
        }
        if ($entityType === 'account') {
            return array('related_entity_type' => 'account', 'related_entity_id' => $entityId);
        }
        return null;
    }

    protected function deepLink(string $entityType, int $id): string
    {
        if ($entityType === 'lead') {
            return '#crm/leads/' . $id;
        }
        if (in_array($entityType, array('opportunity', 'crm_opportunity'), true)) {
            return '#crm/opportunities/' . $id;
        }
        if ($entityType === 'conversation') {
            return '#crm/communications?thread=' . $id;
        }
        return '#crm/dashboard';
    }
}
