<?php

namespace App\Services\ProjectManagement;

use App\Models\ProjectManagement\ProjectManagementNotificationModel;

/** Cross-domain PMS notification writer. PHP 7.4 compatible. */
class ProjectManagementNotificationService
{
    /** @var ProjectManagementNotificationModel */
    private $model;

    public function __construct(?ProjectManagementNotificationModel $model = null)
    {
        $this->model = $model ?: new ProjectManagementNotificationModel();
    }

    public function notifyComment(array $context, int $commentId): void
    {
        if ($commentId <= 0) return;
        try {
            $brandId=$this->brandId($context); $actorId=$this->userId($context);
            $snapshot=$this->model->commentEventSnapshot($brandId,$commentId);
            $comment=is_array($snapshot['comment']??null)?$snapshot['comment']:array();
            if(empty($comment))return;
            $mentionRecipientMap=array(); foreach(($snapshot['recipient_user_ids']??array()) as $mentionRecipientId){$mentionRecipientMap[(int)$mentionRecipientId]=true;}
            $replyRecipient=(int)($snapshot['reply_recipient_user_id']??0);
            if($replyRecipient>0 && $replyRecipient!==$actorId && empty($mentionRecipientMap[$replyRecipient])){
                $objectType=(string)($comment['object_type']??'project'); $objectId=(int)($comment['object_id']??0);
                $this->model->createNotification(array(
                    'brand_id'=>$brandId,'recipient_user_id'=>$replyRecipient,'actor_user_id'=>$actorId,'actor_name'=>$this->actorName($context),
                    'notification_type'=>'comment_reply','category'=>'updates','title'=>$this->actorName($context).' replied to your discussion',
                    'body'=>$this->preview((string)($comment['body']??'')),'project_id'=>(int)($comment['project_id']??0),
                    'context_type'=>$objectType,'context_id'=>$objectId,'context_sub_id'=>$commentId,'target_page'=>$this->pageForContext($objectType),'target_mode'=>'discussion',
                    'source_key'=>'comment_reply:'.$commentId.':'.$replyRecipient,
                ));
            }
            foreach(($snapshot['recipient_user_ids']??array()) as $recipientId){
                $recipientId=(int)$recipientId; if($recipientId<=0||$recipientId===$actorId)continue;
                $objectType=(string)($comment['object_type']??'project'); $objectId=(int)($comment['object_id']??0);
                $this->model->createNotification(array(
                    'brand_id'=>$brandId,'recipient_user_id'=>$recipientId,'actor_user_id'=>$actorId,'actor_name'=>$this->actorName($context),
                    'notification_type'=>'comment_mention','category'=>'mentions','title'=>$this->actorName($context).' mentioned you in a discussion',
                    'body'=>$this->preview((string)($comment['body']??'')),'project_id'=>(int)($comment['project_id']??0),
                    'context_type'=>$objectType,'context_id'=>$objectId,'context_sub_id'=>$commentId,'target_page'=>$this->pageForContext($objectType),'target_mode'=>'discussion',
                    'source_key'=>'comment_mention:'.$commentId.':'.$recipientId,
                ));
            }
        }catch(\Throwable $e){log_message('error','PMS comment notification failed: '.$e->getMessage());}
    }

    public function notifyMessage(array $context, int $threadId, int $messageId): void
    {
        if($threadId<=0||$messageId<=0)return;
        try{
            $brandId=$this->brandId($context);$actorId=$this->userId($context);
            $snapshot=$this->model->messageEventSnapshot($brandId,$threadId,$messageId);$row=is_array($snapshot['message']??null)?$snapshot['message']:array();if(empty($row))return;
            $mentioned=array();foreach(($snapshot['mentioned_user_ids']??array()) as $id){$mentioned[(int)$id]=true;}
            $type=(string)($row['thread_type']??'direct');
            foreach(($snapshot['member_user_ids']??array()) as $recipientId){
                $recipientId=(int)$recipientId;if($recipientId<=0||$recipientId===$actorId)continue;$isMention=!empty($mentioned[$recipientId]);
                $this->model->createNotification(array(
                    'brand_id'=>$brandId,'recipient_user_id'=>$recipientId,'actor_user_id'=>$actorId,'actor_name'=>$this->actorName($context),
                    'notification_type'=>$isMention?'message_mention':'message_received','category'=>$isMention?'mentions':'messages',
                    'title'=>$isMention?($this->actorName($context).' mentioned you in Messages'):($this->actorName($context).' sent a message'),
                    'body'=>$this->preview((string)($row['body']??($type==='direct'?'Direct message':ucfirst($type).' channel message'))),
                    'context_type'=>'message_thread','context_id'=>$threadId,'context_sub_id'=>$messageId,'target_page'=>'messages','target_mode'=>'message_thread',
                    'source_key'=>($isMention?'message_mention:':'message:').$messageId.':'.$recipientId,
                ));
            }
        }catch(\Throwable $e){log_message('error','PMS message notification failed: '.$e->getMessage());}
    }

    public function markMessageThreadRead(array $context, int $threadId, int $messageId = 0): void
    {
        if ($threadId <= 0) return;
        try {
            $this->model->markMessageThreadRead($context, $threadId, $messageId);
        } catch (\Throwable $e) {
            log_message('error', 'PMS message notification read-sync failed: ' . $e->getMessage());
        }
    }

    public function notifyWorkAssignment(array $context, array $workItem, array $previous = array()): void
    {
        $brandId = $this->brandId($context);
        $actorId = $this->userId($context);
        $workId = (int) ($workItem['id'] ?? 0);
        $projectId = (int) ($workItem['project_id'] ?? 0);
        if ($workId <= 0 || $projectId <= 0) return;

        $owner = (int) ($workItem['owner_user_id'] ?? 0);
        $team = (int) ($workItem['assigned_team_id'] ?? 0);
        $oldOwner = (int) ($previous['owner_user_id'] ?? 0);
        $oldTeam = (int) ($previous['assigned_team_id'] ?? 0);
        $isCreate = empty($previous);

        if (!$isCreate && $owner === $oldOwner && $team === $oldTeam) return;

        $recipients = array();
        if ($isCreate || $owner !== $oldOwner) {
            if ($owner > 0) $recipients[$owner] = true;
        }
        if ($isCreate || $team !== $oldTeam) {
            if ($team > 0) {
                foreach ($this->model->projectTeamRecipientIds($brandId, $projectId, $team) as $id) {
                    $id = (int) $id;
                    if ($id > 0) $recipients[$id] = true;
                }
            }
        }

        foreach (array_keys($recipients) as $recipientId) {
            $recipientId = (int) $recipientId;
            if ($recipientId <= 0 || $recipientId === $actorId) continue;

            $this->model->createNotification(array(
                'brand_id' => $brandId,
                'recipient_user_id' => $recipientId,
                'actor_user_id' => $actorId,
                'actor_name' => $this->actorName($context),
                'notification_type' => $isCreate ? 'work_item_assigned' : 'work_item_reassigned',
                'category' => 'assignments',
                'title' => ($isCreate ? 'Work assigned: ' : 'Work assignment changed: ') . (string) ($workItem['item_code'] ?? 'Work Item'),
                'body' => (string) ($workItem['title'] ?? 'A work item was assigned to you or your Team.'),
                'project_id' => $projectId,
                'context_type' => 'work_item',
                'context_id' => $workId,
                'target_page' => 'work-items',
                'target_mode' => 'work_item',
                'source_key' => 'work_assignment:' . $workId . ':' . sha1($oldOwner . '|' . $oldTeam . '>' . $owner . '|' . $team . '|' . (string) ($workItem['updated_at'] ?? $workItem['created_at'] ?? '')) . ':' . $recipientId,
            ));
        }

        if (!$isCreate && $oldOwner > 0 && $oldOwner !== $owner && $oldOwner !== $actorId) {
            $this->model->createNotification(array(
                'brand_id' => $brandId,
                'recipient_user_id' => $oldOwner,
                'actor_user_id' => $actorId,
                'actor_name' => $this->actorName($context),
                'notification_type' => 'work_item_unassigned',
                'category' => 'updates',
                'title' => 'Work assignment changed: ' . (string) ($workItem['item_code'] ?? 'Work Item'),
                'body' => 'You are no longer the responsible individual for ' . (string) ($workItem['title'] ?? 'this work item') . '.',
                'project_id' => $projectId,
                'context_type' => 'work_item',
                'context_id' => $workId,
                'target_page' => 'work-items',
                'target_mode' => 'work_item',
                'source_key' => 'work_unassigned:' . $workId . ':' . sha1($oldOwner . '>' . $owner . '|' . $team . '|' . (string) ($workItem['updated_at'] ?? $workItem['created_at'] ?? '')) . ':' . $oldOwner,
            ));
        }
    }

    public function notifyMilestoneEvent(array $context, array $milestone, array $previous = array()): void
    {
        $brandId = $this->brandId($context);
        $actorId = $this->userId($context);
        $id = (int) ($milestone['id'] ?? 0);
        $projectId = (int) ($milestone['project_id'] ?? 0);
        if ($id <= 0 || $projectId <= 0) return;

        $owner = (int) ($milestone['owner_user_id'] ?? 0);
        $oldOwner = (int) ($previous['owner_user_id'] ?? 0);
        $isCreate = empty($previous);

        if ($owner > 0 && $owner !== $actorId && ($isCreate || $owner !== $oldOwner)) {
            $this->model->createNotification(array(
                'brand_id' => $brandId,
                'recipient_user_id' => $owner,
                'actor_user_id' => $actorId,
                'actor_name' => $this->actorName($context),
                'notification_type' => 'milestone_assigned',
                'category' => 'assignments',
                'title' => 'Milestone assigned to you',
                'body' => (string) ($milestone['title'] ?? 'Milestone'),
                'project_id' => $projectId,
                'context_type' => 'milestone',
                'context_id' => $id,
                'target_page' => 'milestones',
                'target_mode' => 'discussion',
                'source_key' => 'milestone_assignment:' . $id . ':' . sha1($oldOwner . '>' . $owner . '|' . (string) ($milestone['updated_at'] ?? $milestone['created_at'] ?? '')) . ':' . $owner,
            ));
        }

        if ($isCreate) return;

        $status = strtolower(trim((string) ($milestone['status'] ?? '')));
        $oldStatus = strtolower(trim((string) ($previous['status'] ?? '')));
        $health = strtolower(trim((string) ($milestone['health'] ?? '')));
        $oldHealth = strtolower(trim((string) ($previous['health'] ?? '')));
        $statusChanged = $status !== '' && $status !== $oldStatus;
        $healthChanged = $health !== '' && $health !== $oldHealth;

        if (!$statusChanged && !$healthChanged) return;

        $parts = array();
        if ($statusChanged) {
            $parts[] = 'Status: ' . $this->label($oldStatus) . ' → ' . $this->label($status);
        }
        if ($healthChanged) {
            $parts[] = 'Health: ' . $this->label($oldHealth) . ' → ' . $this->label($health);
        }
        $body = implode('. ', $parts);
        if ($body !== '') $body .= '.';

        foreach ($this->model->projectRecipientIds($brandId, $projectId) as $recipientId) {
            $recipientId = (int) $recipientId;
            if ($recipientId <= 0 || $recipientId === $actorId) continue;

            $this->model->createNotification(array(
                'brand_id' => $brandId,
                'recipient_user_id' => $recipientId,
                'actor_user_id' => $actorId,
                'actor_name' => $this->actorName($context),
                'notification_type' => 'milestone_changed',
                'category' => 'updates',
                'title' => 'Milestone updated: ' . (string) ($milestone['title'] ?? 'Milestone'),
                'body' => $body,
                'project_id' => $projectId,
                'context_type' => 'milestone',
                'context_id' => $id,
                'target_page' => 'milestones',
                'target_mode' => 'discussion',
                'source_key' => 'milestone_state:' . $id . ':' . sha1($oldStatus . '|' . $oldHealth . '>' . $status . '|' . $health . '|' . (string) ($milestone['updated_at'] ?? '')) . ':' . $recipientId,
            ));
        }
    }

    public function notifySprintLifecycle(array $context, array $sprint, string $event): void
    {
        $event = strtolower(trim($event));
        if (!in_array($event, array('started', 'completed'), true)) return;

        $brandId = $this->brandId($context);
        $actorId = $this->userId($context);
        $id = (int) ($sprint['id'] ?? 0);
        $projectId = (int) ($sprint['project_id'] ?? 0);
        if ($id <= 0 || $projectId <= 0) return;

        $name = (string) ($sprint['sprint_name'] ?? 'Sprint');
        $body = $event === 'started'
            ? ('Sprint execution has started' . (!empty($sprint['end_date']) ? ' and is planned through ' . (string) $sprint['end_date'] : '') . '.')
            : ('Sprint execution has been completed' . (!empty($sprint['carryover_points_snapshot']) ? ' with ' . (int) $sprint['carryover_points_snapshot'] . ' carryover points' : '') . '.');

        foreach ($this->model->projectRecipientIds($brandId, $projectId) as $recipientId) {
            $recipientId = (int) $recipientId;
            if ($recipientId <= 0 || $recipientId === $actorId) continue;
            $this->model->createNotification(array(
                'brand_id' => $brandId,
                'recipient_user_id' => $recipientId,
                'actor_user_id' => $actorId,
                'actor_name' => $this->actorName($context),
                'notification_type' => 'sprint_' . $event,
                'category' => 'updates',
                'title' => 'Sprint ' . $event . ': ' . $name,
                'body' => $body,
                'project_id' => $projectId,
                'context_type' => 'sprint',
                'context_id' => $id,
                'target_page' => 'projects',
                'target_mode' => 'discussion',
                'source_key' => 'sprint_' . $event . ':' . $id . ':' . $recipientId,
            ));
        }
    }

    public function notifyReleaseTransition(array $context, array $release, string $from, string $to): void
    {
        $from = strtolower(trim($from));
        $to = strtolower(trim($to));
        if ($from === '' || $to === '' || $from === $to) return;

        $brandId = $this->brandId($context);
        $actorId = $this->userId($context);
        $id = (int) ($release['id'] ?? 0);
        $projectId = (int) ($release['project_id'] ?? 0);
        if ($id <= 0 || $projectId <= 0) return;

        $name = (string) ($release['release_name'] ?? 'Release');
        foreach ($this->model->projectRecipientIds($brandId, $projectId) as $recipientId) {
            $recipientId = (int) $recipientId;
            if ($recipientId <= 0 || $recipientId === $actorId) continue;
            $this->model->createNotification(array(
                'brand_id' => $brandId,
                'recipient_user_id' => $recipientId,
                'actor_user_id' => $actorId,
                'actor_name' => $this->actorName($context),
                'notification_type' => 'release_status_changed',
                'category' => 'updates',
                'title' => 'Release updated: ' . $name,
                'body' => 'Release moved from ' . $this->label($from) . ' to ' . $this->label($to) . '.',
                'project_id' => $projectId,
                'context_type' => 'release',
                'context_id' => $id,
                'target_page' => 'projects',
                'target_mode' => 'discussion',
                'source_key' => 'release_state:' . $id . ':' . sha1($from . '>' . $to . '|' . (string) ($release['updated_at'] ?? $release['released_at'] ?? '')) . ':' . $recipientId,
            ));
        }
    }

    public function notifyTimesheetSubmitted(array $context, array $timesheet): void
    {
        $brandId = $this->brandId($context);
        $actorId = $this->userId($context);
        $id = (int) ($timesheet['id'] ?? 0);
        $projectId = (int) ($timesheet['project_id'] ?? 0);
        if ($id <= 0 || $projectId <= 0) return;

        $hours = round(((int) ($timesheet['minutes'] ?? 0)) / 60, 2);
        $displayName = trim((string) ($timesheet['display_name'] ?? $this->actorName($context))) ?: $this->actorName($context);
        $workDate = trim((string) ($timesheet['work_date'] ?? ''));

        foreach ($this->model->timesheetReviewerRecipientIds($brandId, $projectId) as $recipientId) {
            $recipientId = (int) $recipientId;
            if ($recipientId <= 0 || $recipientId === $actorId) continue;
            $this->model->createNotification(array(
                'brand_id' => $brandId,
                'recipient_user_id' => $recipientId,
                'actor_user_id' => $actorId,
                'actor_name' => $this->actorName($context),
                'notification_type' => 'timesheet_submitted',
                'category' => 'reviews',
                'title' => 'Timesheet submitted for review',
                'body' => $displayName . ' submitted ' . $hours . 'h' . ($workDate !== '' ? ' for ' . $workDate : '') . '.',
                'project_id' => $projectId,
                'context_type' => 'timesheet',
                'context_id' => $id,
                'target_page' => 'timesheets',
                'target_mode' => 'discussion',
                'source_key' => 'timesheet_submitted:' . $id . ':' . (string) ($timesheet['submitted_at'] ?? '') . ':' . $recipientId,
            ));
        }
    }

    public function notifyMeetingActionAssignment(array $context, array $action, array $previous = array()): void
    {
        $recipient=(int)($action['owner_user_id']??0);$actor=$this->userId($context);if($recipient<=0||$recipient===$actor)return;if(!empty($previous)&&(int)($previous['owner_user_id']??0)===$recipient)return;$id=(int)($action['id']??0);if($id<=0)return;
        $this->model->createNotification(array(
            'brand_id'=>$this->brandId($context),'recipient_user_id'=>$recipient,'actor_user_id'=>$actor,'actor_name'=>$this->actorName($context),
            'notification_type'=>'meeting_action_assigned','category'=>'assignments','title'=>'Meeting action assigned to you','body'=>(string)($action['title']??'Meeting action'),
            'project_id'=>(int)($action['project_id']??0),'context_type'=>'meeting_action','context_id'=>$id,'target_page'=>'meetings','target_mode'=>'discussion',
            'source_key'=>'meeting_action_assignment:'.$id.':'.$recipient.':'.sha1((string)($action['owner_user_id']??0).'|'.(string)($action['updated_at']??$action['created_at']??'')),
        ));
    }

    public function notifyTimesheetDecision(array $context, array $timesheet, string $decision, string $reason = '', string $eventKey = ''): void
    {
        $recipient=(int)($timesheet['user_id']??0);$actor=$this->userId($context);$id=(int)($timesheet['id']??0);if($recipient<=0||$recipient===$actor||$id<=0)return;$decision=strtolower(trim($decision));
        $body='Your timesheet was '.($decision==='rejected'?'rejected':'approved').'.';if($reason!=='')$body.=' '.$reason;
        $this->model->createNotification(array(
            'brand_id'=>$this->brandId($context),'recipient_user_id'=>$recipient,'actor_user_id'=>$actor,'actor_name'=>$this->actorName($context),
            'notification_type'=>'timesheet_'.$decision,'category'=>'reviews','title'=>'Timesheet '.ucfirst($decision),'body'=>$body,
            'project_id'=>(int)($timesheet['project_id']??0),'context_type'=>'timesheet','context_id'=>$id,'target_page'=>'timesheets','target_mode'=>'discussion',
            'source_key'=>'timesheet_'.$decision.':'.$id.':'.$recipient.':'.sha1($eventKey!==''?$eventKey:($decision.'|'.$reason)),
        ));
    }

    private function brandId(array $context): int{return max(0,(int)($context['brand_id']??0));}
    private function userId(array $context): int{return max(0,(int)($context['external_user_id']??($context['user_id']??0)));}
    private function actorName(array $context): string{$name=trim((string)($context['display_name']??'ERP User'));return $name!==''?$name:'ERP User';}
    private function preview(string $text): string{$text=trim(preg_replace('/\s+/u',' ',$text));$max=240;if((function_exists('mb_strlen')?mb_strlen($text):strlen($text))<=$max)return $text;return function_exists('mb_substr')?mb_substr($text,0,$max-3).'...':substr($text,0,$max-3).'...';}
    private function label(string $value): string{$value=str_replace('_',' ',strtolower(trim($value)));return $value===''?'Not set':ucwords($value);}
    private function pageForContext(string $type): string{$map=array('project'=>'projects','work_item'=>'work-items','milestone'=>'milestones','meeting'=>'meetings','meeting_action'=>'meetings','sprint'=>'projects','release'=>'projects','document'=>'documents','timesheet'=>'timesheets');return $map[strtolower($type)]??'projects';}
}
