<?php

namespace App\Models\ProjectManagement;

use RuntimeException;

/**
 * Phase 14I unified, permission-safe PMS Calendar.
 *
 * Calendar events are projections of canonical PMS domain records. No calendar
 * event copies are stored in the database.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementCalendarModel extends ProjectManagementBaseModel
{
    /** @var ProjectManagementModel|null */
    private $projectAccessModel = null;

    /** @var array<string,array<int,int>> */
    private array $projectPermissionCache = array();

    protected array $entityMeta = array(
        'project' => array('label' => 'Projects', 'icon' => 'folder-kanban', 'module_permission' => 'project_management.projects.view', 'project_permission' => 'project.view'),
        'work_item' => array('label' => 'Work Items', 'icon' => 'list-checks', 'module_permission' => 'project_management.work_items.view', 'project_permission' => 'work_items.view'),
        'milestone' => array('label' => 'Milestones', 'icon' => 'flag', 'module_permission' => 'project_management.milestones.view', 'project_permission' => ''),
        'meeting' => array('label' => 'Meetings', 'icon' => 'calendar-days', 'module_permission' => 'project_management.meetings.view', 'project_permission' => ''),
        'meeting_action' => array('label' => 'Meeting Actions', 'icon' => 'clipboard-check', 'module_permission' => 'project_management.meetings.view', 'project_permission' => ''),
        'sprint' => array('label' => 'Sprints', 'icon' => 'timer-reset', 'module_permission' => 'project_management.agile.view', 'project_permission' => 'agile.view'),
        'release' => array('label' => 'Releases', 'icon' => 'package-check', 'module_permission' => 'project_management.releases.view', 'project_permission' => 'releases.view'),
    );

    public function calendar(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $range = $this->normalizeRange($filters['start'] ?? '', $filters['end'] ?? '');
        $enabledTypes = $this->availableEntityKeys($context);

        $requestedTypes = $this->csvValues($filters['types'] ?? $filters['entity_types'] ?? '');
        if (!empty($requestedTypes)) {
            $enabledTypes = array_values(array_intersect($enabledTypes, $requestedTypes));
        }

        $projectIds = $this->readableProjectIds($context, $brandId);
        $requestedProjectId = (int) ($filters['project_id'] ?? 0);
        if ($requestedProjectId > 0) {
            $projectIds = in_array($requestedProjectId, $projectIds, true) ? array($requestedProjectId) : array();
        }

        $myProjectIds = $this->myProjectIds($context, $brandId, $projectIds);
        $myTeamIds = $this->myTeamIds($context, $brandId);
        $projectTeamMap = $this->projectTeamMap($brandId, $projectIds);
        $teamLookup = $this->teamLookup($brandId, $projectIds);
        $userLookup = $this->userLookup($brandId, $projectIds);

        $events = array();
        foreach ($enabledTypes as $type) {
            $typeProjectIds = $this->projectIdsForType($context, $projectIds, $type);
            if (empty($typeProjectIds)) {
                continue;
            }
            switch ($type) {
                case 'project':
                    $events = array_merge($events, $this->projectEvents($context, $brandId, $typeProjectIds, $range, $projectTeamMap));
                    break;
                case 'work_item':
                    $events = array_merge($events, $this->workItemEvents($context, $brandId, $typeProjectIds, $range, $projectTeamMap));
                    break;
                case 'milestone':
                    $events = array_merge($events, $this->milestoneEvents($context, $brandId, $typeProjectIds, $range, $projectTeamMap));
                    break;
                case 'meeting':
                    $events = array_merge($events, $this->meetingEvents($context, $brandId, $typeProjectIds, $range, $projectTeamMap));
                    break;
                case 'meeting_action':
                    $events = array_merge($events, $this->meetingActionEvents($context, $brandId, $typeProjectIds, $range, $projectTeamMap));
                    break;
                case 'sprint':
                    $events = array_merge($events, $this->sprintEvents($context, $brandId, $typeProjectIds, $range, $projectTeamMap));
                    break;
                case 'release':
                    $events = array_merge($events, $this->releaseEvents($context, $brandId, $typeProjectIds, $range, $projectTeamMap));
                    break;
            }
        }

        $filterState = array(
            'scope' => $this->normalizeScope((string) ($filters['scope'] ?? 'all')),
            'owner_user_id' => max(0, (int) ($filters['owner_user_id'] ?? 0)),
            'team_id' => max(0, (int) ($filters['team_id'] ?? 0)),
            'status' => strtolower(trim((string) ($filters['status'] ?? ''))),
            'priority' => strtolower(trim((string) ($filters['priority'] ?? ''))),
            'kind_group' => strtolower(trim((string) ($filters['kind_group'] ?? ''))),
        );

        $optionEvents = $events;
        $events = array_values(array_filter($events, function (array $event) use ($context, $filterState, $myProjectIds, $myTeamIds): bool {
            return $this->eventMatchesFilters($context, $event, $filterState, $myProjectIds, $myTeamIds);
        }));

        usort($events, static function (array $a, array $b): int {
            $time = strcmp((string) ($a['start_at'] ?? ''), (string) ($b['start_at'] ?? ''));
            if ($time !== 0) return $time;
            $type = strcmp((string) ($a['entity_type'] ?? ''), (string) ($b['entity_type'] ?? ''));
            if ($type !== 0) return $type;
            return strcmp((string) ($a['title'] ?? ''), (string) ($b['title'] ?? ''));
        });

        $limit = 2500;
        $truncated = count($events) > $limit;
        if ($truncated) {
            $events = array_slice($events, 0, $limit);
        }

        return array(
            'range' => $range,
            'events' => $events,
            'truncated' => $truncated,
            'available_types' => $this->availableEntityTypes($context),
            'lookups' => array(
                'projects' => $this->projectLookup($brandId, $projectIds),
                'users' => array_values($userLookup),
                'teams' => array_values($teamLookup),
                'statuses' => $this->eventOptionValues($optionEvents, 'status'),
                'priorities' => $this->eventOptionValues($optionEvents, 'priority'),
            ),
            'filters' => $filterState,
        );
    }

    public function availableEntityTypes(array $context): array
    {
        $rows = array();
        foreach ($this->availableEntityKeys($context) as $key) {
            $meta = $this->entityMeta[$key];
            $rows[] = array('key' => $key, 'label' => (string) $meta['label'], 'icon' => (string) $meta['icon']);
        }
        return $rows;
    }

    private function projectEvents(array $context, int $brandId, array $projectIds, array $range, array $projectTeamMap): array
    {
        $rows = $this->fetchAll(
            'SELECT id,project_code,title,status,priority,owner_user_id,owner_name,start_date,due_date FROM ' . $this->tableName('projects') .
            ' WHERE brand_id=? AND deleted_at IS NULL AND id IN (' . $this->placeholders($projectIds) . ') AND ((start_date BETWEEN ? AND ?) OR (due_date BETWEEN ? AND ?))',
            array_merge(array($brandId), $projectIds, array($range['start'], $range['end'], $range['start'], $range['end']))
        );
        $events = array();
        foreach ($rows as $row) {
            $projectId = (int) ($row['id'] ?? 0);
            $common = array(
                'project_id' => $projectId,
                'project_title' => (string) ($row['title'] ?? ''),
                'project_code' => (string) ($row['project_code'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'priority' => (string) ($row['priority'] ?? ''),
                'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
                'owner_name' => (string) ($row['owner_name'] ?? ''),
                'team_ids' => $projectTeamMap[$projectId] ?? array(),
                'target' => array('mode' => 'project', 'page' => 'projects', 'project_id' => $projectId, 'params' => array()),
            );
            if (!empty($row['start_date'])) $events[] = $this->event('project', $projectId, 'start', 'schedule', 'Project starts: ' . (string) $row['title'], (string) $row['start_date'], true, $common, $context);
            if (!empty($row['due_date'])) $events[] = $this->event('project', $projectId, 'due', 'deadline', 'Project due: ' . (string) $row['title'], (string) $row['due_date'], true, $common, $context);
        }
        return $events;
    }

    private function workItemEvents(array $context, int $brandId, array $projectIds, array $range, array $projectTeamMap): array
    {
        $rows = $this->fetchAll(
            'SELECT w.id,w.project_id,w.item_code,w.title,w.status,w.priority,w.owner_user_id,w.owner_name,w.assigned_team_id,w.assigned_team_name,w.start_date,w.due_date,p.title AS project_title,p.project_code FROM ' . $this->tableName('work_items') . ' w INNER JOIN ' . $this->tableName('projects') . ' p ON p.id=w.project_id AND p.brand_id=w.brand_id AND p.deleted_at IS NULL WHERE w.brand_id=? AND w.deleted_at IS NULL AND w.project_id IN (' . $this->placeholders($projectIds) . ') AND ((w.start_date BETWEEN ? AND ?) OR (w.due_date BETWEEN ? AND ?))',
            array_merge(array($brandId), $projectIds, array($range['start'], $range['end'], $range['start'], $range['end']))
        );
        $events = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0); $projectId = (int) ($row['project_id'] ?? 0); $teamIds = $projectTeamMap[$projectId] ?? array();
            $assignedTeamId = (int) ($row['assigned_team_id'] ?? 0); if ($assignedTeamId > 0) $teamIds[$assignedTeamId] = $assignedTeamId;
            $common = array(
                'project_id'=>$projectId,'project_title'=>(string)($row['project_title']??''),'project_code'=>(string)($row['project_code']??''),'reference'=>(string)($row['item_code']??''),'status'=>(string)($row['status']??''),'priority'=>(string)($row['priority']??''),'owner_user_id'=>(int)($row['owner_user_id']??0),'owner_name'=>(string)($row['owner_name']??''),'assigned_team_id'=>$assignedTeamId,'assigned_team_name'=>(string)($row['assigned_team_name']??''),'team_ids'=>array_values($teamIds),'target'=>array('mode'=>'shell','page'=>'work-items','project_id'=>$projectId,'params'=>array('pm_work_item_id'=>$id))
            );
            if (!empty($row['start_date'])) $events[]=$this->event('work_item',$id,'start','schedule','Work starts: '.(string)$row['title'],(string)$row['start_date'],true,$common,$context);
            if (!empty($row['due_date'])) $events[]=$this->event('work_item',$id,'due','deadline','Work due: '.(string)$row['title'],(string)$row['due_date'],true,$common,$context);
        }
        return $events;
    }

    private function milestoneEvents(array $context, int $brandId, array $projectIds, array $range, array $projectTeamMap): array
    {
        $rows=$this->fetchAll('SELECT m.id,m.project_id,m.title,m.status,m.health,m.owner_user_id,m.owner_name,m.start_date,m.due_date,p.title AS project_title,p.project_code FROM '.$this->tableName('milestones').' m INNER JOIN '.$this->tableName('projects').' p ON p.id=m.project_id AND p.brand_id=m.brand_id AND p.deleted_at IS NULL WHERE m.brand_id=? AND m.project_id IN ('.$this->placeholders($projectIds).') AND ((m.start_date BETWEEN ? AND ?) OR (m.due_date BETWEEN ? AND ?))',array_merge(array($brandId),$projectIds,array($range['start'],$range['end'],$range['start'],$range['end'])));
        $events=array();foreach($rows as $row){$id=(int)($row['id']??0);$projectId=(int)($row['project_id']??0);$common=array('project_id'=>$projectId,'project_title'=>(string)($row['project_title']??''),'project_code'=>(string)($row['project_code']??''),'status'=>(string)($row['status']??''),'priority'=>(string)($row['health']??''),'owner_user_id'=>(int)($row['owner_user_id']??0),'owner_name'=>(string)($row['owner_name']??''),'team_ids'=>$projectTeamMap[$projectId]??array(),'target'=>array('mode'=>'shell','page'=>'milestones','project_id'=>$projectId,'params'=>array('pm_milestone_id'=>$id)));
            if(!empty($row['start_date']))$events[]=$this->event('milestone',$id,'start','schedule','Milestone starts: '.(string)$row['title'],(string)$row['start_date'],true,$common,$context);
            if(!empty($row['due_date']))$events[]=$this->event('milestone',$id,'due','deadline','Milestone due: '.(string)$row['title'],(string)$row['due_date'],true,$common,$context);
        }return $events;
    }

    private function meetingEvents(array $context, int $brandId, array $projectIds, array $range, array $projectTeamMap): array
    {
        $rows=$this->fetchAll('SELECT m.id,m.project_id,m.title,m.meeting_type,m.scheduled_at,m.duration_minutes,m.status,m.created_by_id,m.created_by_name,p.title AS project_title,p.project_code FROM '.$this->tableName('meetings').' m INNER JOIN '.$this->tableName('projects').' p ON p.id=m.project_id AND p.brand_id=m.brand_id AND p.deleted_at IS NULL WHERE m.brand_id=? AND m.project_id IN ('.$this->placeholders($projectIds).') AND DATE(m.scheduled_at) BETWEEN ? AND ? ORDER BY m.scheduled_at ASC',array_merge(array($brandId),$projectIds,array($range['start'],$range['end'])));
        $attendees=$this->meetingAttendeeMap($brandId,array_map(static function(array $r):int{return (int)($r['id']??0);},$rows));$events=array();
        foreach($rows as $row){$id=(int)($row['id']??0);$projectId=(int)($row['project_id']??0);$start=(string)($row['scheduled_at']??'');if($start==='')continue;$duration=max(0,(int)($row['duration_minutes']??0));$end=$duration>0?date('Y-m-d H:i:s',strtotime($start)+($duration*60)):'';$common=array('project_id'=>$projectId,'project_title'=>(string)($row['project_title']??''),'project_code'=>(string)($row['project_code']??''),'reference'=>(string)($row['meeting_type']??''),'status'=>(string)($row['status']??''),'priority'=>'','owner_user_id'=>(int)($row['created_by_id']??0),'owner_name'=>(string)($row['created_by_name']??''),'participant_user_ids'=>$attendees[$id]??array(),'team_ids'=>$projectTeamMap[$projectId]??array(),'target'=>array('mode'=>'shell','page'=>'meetings','project_id'=>$projectId,'params'=>array('pm_meeting_id'=>$id)));
            $events[]=$this->event('meeting',$id,'scheduled','schedule',(string)$row['title'],$start,false,$common,$context,$end);
        }return $events;
    }

    private function meetingActionEvents(array $context, int $brandId, array $projectIds, array $range, array $projectTeamMap): array
    {
        $rows=$this->fetchAll('SELECT a.id,a.meeting_id,a.project_id,a.title,a.status,a.priority,a.owner_user_id,a.owner_name,a.due_date,m.title AS meeting_title,p.title AS project_title,p.project_code FROM '.$this->tableName('meeting_actions').' a INNER JOIN '.$this->tableName('meetings').' m ON m.id=a.meeting_id AND m.brand_id=a.brand_id INNER JOIN '.$this->tableName('projects').' p ON p.id=a.project_id AND p.brand_id=a.brand_id AND p.deleted_at IS NULL WHERE a.brand_id=? AND a.project_id IN ('.$this->placeholders($projectIds).') AND a.due_date BETWEEN ? AND ? ORDER BY a.due_date ASC,a.id ASC',array_merge(array($brandId),$projectIds,array($range['start'],$range['end'])));
        $events=array();foreach($rows as $row){$id=(int)($row['id']??0);$projectId=(int)($row['project_id']??0);$meetingId=(int)($row['meeting_id']??0);$common=array('project_id'=>$projectId,'project_title'=>(string)($row['project_title']??''),'project_code'=>(string)($row['project_code']??''),'reference'=>'Action · '.(string)($row['meeting_title']??'Meeting'),'status'=>(string)($row['status']??''),'priority'=>(string)($row['priority']??''),'owner_user_id'=>(int)($row['owner_user_id']??0),'owner_name'=>(string)($row['owner_name']??''),'team_ids'=>$projectTeamMap[$projectId]??array(),'target'=>array('mode'=>'shell','page'=>'meetings','project_id'=>$projectId,'params'=>array('pm_meeting_id'=>$meetingId,'pm_meeting_action_id'=>$id)));
            $events[]=$this->event('meeting_action',$id,'due','deadline','Action due: '.(string)$row['title'],(string)$row['due_date'],true,$common,$context);
        }return $events;
    }

    private function sprintEvents(array $context, int $brandId, array $projectIds, array $range, array $projectTeamMap): array
    {
        $rows=$this->fetchAll('SELECT s.id,s.project_id,s.sprint_code,s.sprint_name,s.status,s.start_date,s.end_date,p.title AS project_title,p.project_code FROM '.$this->tableName('sprints').' s INNER JOIN '.$this->tableName('projects').' p ON p.id=s.project_id AND p.brand_id=s.brand_id AND p.deleted_at IS NULL WHERE s.brand_id=? AND s.project_id IN ('.$this->placeholders($projectIds).') AND ((s.start_date BETWEEN ? AND ?) OR (s.end_date BETWEEN ? AND ?))',array_merge(array($brandId),$projectIds,array($range['start'],$range['end'],$range['start'],$range['end'])));
        $events=array();foreach($rows as $row){$id=(int)($row['id']??0);$projectId=(int)($row['project_id']??0);$common=array('project_id'=>$projectId,'project_title'=>(string)($row['project_title']??''),'project_code'=>(string)($row['project_code']??''),'reference'=>(string)($row['sprint_code']??''),'status'=>(string)($row['status']??''),'priority'=>'','owner_user_id'=>0,'owner_name'=>'','team_ids'=>$projectTeamMap[$projectId]??array(),'target'=>array('mode'=>'project','page'=>'projects','project_id'=>$projectId,'params'=>array('pm_project_panel'=>'agile','pm_sprint_id'=>$id)));
            if(!empty($row['start_date']))$events[]=$this->event('sprint',$id,'start','schedule','Sprint starts: '.(string)$row['sprint_name'],(string)$row['start_date'],true,$common,$context);
            if(!empty($row['end_date']))$events[]=$this->event('sprint',$id,'end','deadline','Sprint ends: '.(string)$row['sprint_name'],(string)$row['end_date'],true,$common,$context);
        }return $events;
    }

    private function releaseEvents(array $context, int $brandId, array $projectIds, array $range, array $projectTeamMap): array
    {
        $rows=$this->fetchAll('SELECT r.id,r.project_id,r.release_code,r.release_name,r.version_label,r.status,r.target_date,r.released_at,p.title AS project_title,p.project_code FROM '.$this->tableName('releases').' r INNER JOIN '.$this->tableName('projects').' p ON p.id=r.project_id AND p.brand_id=r.brand_id AND p.deleted_at IS NULL WHERE r.brand_id=? AND r.project_id IN ('.$this->placeholders($projectIds).') AND ((r.target_date BETWEEN ? AND ?) OR (DATE(r.released_at) BETWEEN ? AND ?))',array_merge(array($brandId),$projectIds,array($range['start'],$range['end'],$range['start'],$range['end'])));
        $events=array();foreach($rows as $row){$id=(int)($row['id']??0);$projectId=(int)($row['project_id']??0);$reference=trim((string)($row['release_code']??'').((string)($row['version_label']??'')!==''?' · '.(string)$row['version_label']:''));$common=array('project_id'=>$projectId,'project_title'=>(string)($row['project_title']??''),'project_code'=>(string)($row['project_code']??''),'reference'=>$reference,'status'=>(string)($row['status']??''),'priority'=>'','owner_user_id'=>0,'owner_name'=>'','team_ids'=>$projectTeamMap[$projectId]??array(),'target'=>array('mode'=>'project','page'=>'projects','project_id'=>$projectId,'params'=>array('pm_project_panel'=>'agile','pm_release_id'=>$id)));
            if(!empty($row['target_date']))$events[]=$this->event('release',$id,'target','deadline','Release target: '.(string)$row['release_name'],(string)$row['target_date'],true,$common,$context);
            if(!empty($row['released_at']) && substr((string)$row['released_at'],0,10)>=$range['start'] && substr((string)$row['released_at'],0,10)<=$range['end'])$events[]=$this->event('release',$id,'released','schedule','Released: '.(string)$row['release_name'],(string)$row['released_at'],false,$common,$context);
        }return $events;
    }

    private function event(string $type,int $entityId,string $kind,string $kindGroup,string $title,string $startAt,bool $allDay,array $common,array $context,string $endAt=''):array
    {
        $meta=$this->entityMeta[$type]??array('label'=>$type,'icon'=>'calendar');$status=(string)($common['status']??'');$projectId=(int)($common['project_id']??0);
        return array(
            'event_id'=>$type.':'.$entityId.':'.$kind,'entity_type'=>$type,'entity_label'=>(string)$meta['label'],'icon'=>(string)$meta['icon'],'entity_id'=>$entityId,'event_kind'=>$kind,'kind_group'=>$kindGroup,'title'=>$title,'reference'=>(string)($common['reference']??''),'project_id'=>$projectId,'project_title'=>(string)($common['project_title']??''),'project_code'=>(string)($common['project_code']??''),'start_at'=>$this->normalizeDateTimeOutput($startAt,$allDay),'end_at'=>$endAt!==''?$this->normalizeDateTimeOutput($endAt,false):'','all_day'=>$allDay?1:0,'status'=>$status,'priority'=>(string)($common['priority']??''),'owner_user_id'=>(int)($common['owner_user_id']??0),'owner_name'=>(string)($common['owner_name']??''),'assigned_team_id'=>(int)($common['assigned_team_id']??0),'assigned_team_name'=>(string)($common['assigned_team_name']??''),'team_ids'=>array_values(array_unique(array_map('intval',is_array($common['team_ids']??null)?$common['team_ids']:array()))),'participant_user_ids'=>array_values(array_unique(array_map('intval',is_array($common['participant_user_ids']??null)?$common['participant_user_ids']:array()))),'overdue'=>$kindGroup==='deadline'&&substr($startAt,0,10)<$this->today()&&!$this->isTerminalStatus($context,$type,$projectId,$status)?1:0,'target'=>is_array($common['target']??null)?$common['target']:array()
        );
    }

    private function eventMatchesFilters(array $context,array $event,array $filters,array $myProjectIds,array $myTeamIds):bool
    {
        $projectId=(int)($event['project_id']??0);$scope=(string)($filters['scope']??'all');
        if($scope==='mine' && !in_array($projectId,$myProjectIds,true) && (int)($event['owner_user_id']??0)!==(int)($context['external_user_id']??0) && !in_array((int)($context['external_user_id']??0),$event['participant_user_ids']??array(),true))return false;
        if($scope==='team'){$eventTeams=is_array($event['team_ids']??null)?$event['team_ids']:array();if(empty(array_intersect($eventTeams,$myTeamIds)))return false;}
        $owner=(int)($filters['owner_user_id']??0);if($owner>0 && (int)($event['owner_user_id']??0)!==$owner && !in_array($owner,$event['participant_user_ids']??array(),true))return false;
        $team=(int)($filters['team_id']??0);if($team>0 && !in_array($team,$event['team_ids']??array(),true))return false;
        $status=(string)($filters['status']??'');if($status!==''&&strtolower((string)($event['status']??''))!==$status)return false;
        $priority=(string)($filters['priority']??'');if($priority!==''&&strtolower((string)($event['priority']??''))!==$priority)return false;
        $kind=(string)($filters['kind_group']??'');if($kind!==''&&!in_array($kind,array('all','any'),true)&&(string)($event['kind_group']??'')!==$kind)return false;
        return true;
    }

    private function availableEntityKeys(array $context):array
    {
        $out=array();foreach($this->entityMeta as $key=>$meta){if($this->hasAnyPermission($context,array((string)$meta['module_permission'])))$out[]=$key;}return $out;
    }

    private function readableProjectIds(array $context,int $brandId):array
    {
        $permissions=is_array($context['permissions']??null)?$context['permissions']:array();$portfolio=false;
        foreach(array('*','project_management.admin','project_management.projects.manage','project_management.settings.manage','project_management.dashboard.portfolio') as $permission){if(in_array($permission,$permissions,true)){$portfolio=true;break;}}
        // Planning surfaces exclude archived projects; history stays readable elsewhere.
        $notArchived=" AND LOWER(TRIM(COALESCE(p.status,''))) <> 'archived'";
        if($portfolio){$rows=$this->fetchAll('SELECT id FROM '.$this->tableName('projects')." p WHERE p.brand_id=? AND p.deleted_at IS NULL".$notArchived.' ORDER BY p.id ASC',array($brandId));}
        else{$userId=(int)($context['external_user_id']??0);$displayName=strtolower(trim((string)($context['display_name']??'')));if($userId<=0&&$displayName==='')return array();if($userId>0){$rows=$this->fetchAll('SELECT DISTINCT p.id FROM '.$this->tableName('projects').' p LEFT JOIN '.$this->tableName('project_members')." pm ON pm.brand_id=p.brand_id AND pm.project_id=p.id AND pm.status='active' WHERE p.brand_id=? AND p.deleted_at IS NULL".$notArchived." AND (pm.user_id=? OR p.owner_user_id=?) ORDER BY p.id ASC",array($brandId,$userId,$userId));}else{$rows=$this->fetchAll('SELECT DISTINCT p.id FROM '.$this->tableName('projects').' p LEFT JOIN '.$this->tableName('project_members')." pm ON pm.brand_id=p.brand_id AND pm.project_id=p.id AND pm.status='active' WHERE p.brand_id=? AND p.deleted_at IS NULL".$notArchived." AND (LOWER(pm.display_name)=? OR LOWER(p.owner_name)=?) ORDER BY p.id ASC",array($brandId,$displayName,$displayName));}}
        $ids=array();foreach($rows as $row){$id=(int)($row['id']??0);if($id>0)$ids[$id]=$id;}return array_values($ids);
    }

    private function projectIdsForType(array $context,array $projectIds,string $type):array
    {
        if(empty($projectIds)||!isset($this->entityMeta[$type]))return array();$permission=(string)$this->entityMeta[$type]['project_permission'];if($permission==='')return $projectIds;$key=$type.':'.implode(',',array_map('intval',$projectIds));if(isset($this->projectPermissionCache[$key]))return $this->projectPermissionCache[$key];$allowed=array();$model=$this->projectAccess();foreach($projectIds as $id){$id=(int)$id;if($id>0&&$model->canProject($context,$id,$permission))$allowed[]=$id;}$this->projectPermissionCache[$key]=$allowed;return $allowed;
    }

    private function myProjectIds(array $context,int $brandId,array $allowedProjectIds):array
    {
        $userId=(int)($context['external_user_id']??0);if($userId<=0||empty($allowedProjectIds))return array();$rows=$this->fetchAll('SELECT DISTINCT p.id FROM '.$this->tableName('projects').' p LEFT JOIN '.$this->tableName('project_members')." pm ON pm.brand_id=p.brand_id AND pm.project_id=p.id AND pm.status='active' WHERE p.brand_id=? AND p.id IN (".$this->placeholders($allowedProjectIds).') AND p.deleted_at IS NULL AND (p.owner_user_id=? OR pm.user_id=?)',array_merge(array($brandId),$allowedProjectIds,array($userId,$userId)));$ids=array();foreach($rows as $row){$id=(int)($row['id']??0);if($id>0)$ids[]=$id;}return array_values(array_unique($ids));
    }

    private function myTeamIds(array $context,int $brandId):array
    {
        $userId=(int)($context['external_user_id']??0);if($userId<=0)return array();$rows=$this->fetchAll("SELECT team_id FROM ".$this->tableName('team_members')." WHERE brand_id=? AND user_id=? AND status='active'",array($brandId,$userId));$ids=array();foreach($rows as $row){$id=(int)($row['team_id']??0);if($id>0)$ids[]=$id;}return array_values(array_unique($ids));
    }

    private function projectTeamMap(int $brandId,array $projectIds):array
    {
        if(empty($projectIds))return array();$rows=$this->fetchAll("SELECT project_id,team_id FROM ".$this->tableName('project_teams')." WHERE brand_id=? AND project_id IN (".$this->placeholders($projectIds).") AND status='active'",array_merge(array($brandId),$projectIds));$map=array();foreach($rows as $row){$pid=(int)($row['project_id']??0);$tid=(int)($row['team_id']??0);if($pid>0&&$tid>0){if(!isset($map[$pid]))$map[$pid]=array();$map[$pid][$tid]=$tid;}}foreach($map as $pid=>$ids)$map[$pid]=array_values($ids);return $map;
    }

    private function projectLookup(int $brandId,array $projectIds):array
    {
        if(empty($projectIds))return array();$rows=$this->fetchAll('SELECT id,project_code,title FROM '.$this->tableName('projects').' WHERE brand_id=? AND deleted_at IS NULL AND id IN ('.$this->placeholders($projectIds).') ORDER BY title ASC',array_merge(array($brandId),$projectIds));return array_map(static function(array $r):array{return array('id'=>(int)($r['id']??0),'code'=>(string)($r['project_code']??''),'name'=>(string)($r['title']??''));},$rows);
    }

    private function userLookup(int $brandId,array $projectIds):array
    {
        if(empty($projectIds))return array();$rows=$this->fetchAll("SELECT DISTINCT user_id,display_name,email FROM ".$this->tableName('project_members')." WHERE brand_id=? AND project_id IN (".$this->placeholders($projectIds).") AND status='active' AND user_id IS NOT NULL ORDER BY display_name ASC",array_merge(array($brandId),$projectIds));$out=array();foreach($rows as $r){$id=(int)($r['user_id']??0);if($id>0)$out[$id]=array('id'=>$id,'name'=>(string)($r['display_name']??''),'email'=>(string)($r['email']??''));}$owners=$this->fetchAll('SELECT DISTINCT owner_user_id,owner_name FROM '.$this->tableName('projects').' WHERE brand_id=? AND deleted_at IS NULL AND id IN ('.$this->placeholders($projectIds).') AND owner_user_id IS NOT NULL',array_merge(array($brandId),$projectIds));foreach($owners as $r){$id=(int)($r['owner_user_id']??0);if($id>0&&!isset($out[$id]))$out[$id]=array('id'=>$id,'name'=>(string)($r['owner_name']??('User '.$id)),'email'=>'');}uasort($out,static function(array $a,array $b):int{return strcasecmp((string)$a['name'],(string)$b['name']);});return $out;
    }

    private function teamLookup(int $brandId,array $projectIds):array
    {
        if(empty($projectIds))return array();$rows=$this->fetchAll("SELECT DISTINCT t.id,t.team_code,t.team_name FROM ".$this->tableName('project_teams')." pt INNER JOIN ".$this->tableName('teams')." t ON t.id=pt.team_id AND t.brand_id=pt.brand_id AND t.status='active' WHERE pt.brand_id=? AND pt.project_id IN (".$this->placeholders($projectIds).") AND pt.status='active' ORDER BY t.team_name ASC",array_merge(array($brandId),$projectIds));$out=array();foreach($rows as $r){$id=(int)($r['id']??0);if($id>0)$out[$id]=array('id'=>$id,'code'=>(string)($r['team_code']??''),'name'=>(string)($r['team_name']??''));}return $out;
    }

    private function meetingAttendeeMap(int $brandId,array $meetingIds):array
    {
        $meetingIds=array_values(array_filter(array_unique(array_map('intval',$meetingIds))));if(empty($meetingIds))return array();$rows=$this->fetchAll('SELECT meeting_id,user_id FROM '.$this->tableName('meeting_attendees').' WHERE brand_id=? AND meeting_id IN ('.$this->placeholders($meetingIds).') AND user_id IS NOT NULL',array_merge(array($brandId),$meetingIds));$map=array();foreach($rows as $r){$mid=(int)($r['meeting_id']??0);$uid=(int)($r['user_id']??0);if($mid>0&&$uid>0){if(!isset($map[$mid]))$map[$mid]=array();$map[$mid][$uid]=$uid;}}foreach($map as $mid=>$ids)$map[$mid]=array_values($ids);return $map;
    }

    private function isTerminalStatus(array $context,string $type,int $projectId,string $status):bool
    {
        $status=strtolower(trim($status));if($status==='')return false;
        if($type==='work_item'&&$projectId>0){try{return $this->projectAccess()->isTerminalWorkStatusForProject($context,$projectId,$status);}catch(\Throwable $e){/* fall through */}}
        $map=array('project'=>array('completed','complete','closed','cancelled','canceled','archived'),'milestone'=>array('completed','complete','closed','cancelled','canceled'),'meeting'=>array('completed','complete','cancelled','canceled'),'meeting_action'=>array('done','completed','complete','closed','cancelled','canceled'),'sprint'=>array('completed','complete','closed','cancelled','canceled'),'release'=>array('released','completed','complete','closed','cancelled','canceled'));
        return in_array($status,$map[$type]??array('done','completed','closed','cancelled','canceled'),true);
    }

    private function normalizeRange($start,$end):array
    {
        $start=$this->dateOnly($start);$end=$this->dateOnly($end);if($start===''||$end===''){$start=date('Y-m-01');$end=date('Y-m-t');}if($end<$start){$tmp=$start;$start=$end;$end=$tmp;}$startTs=strtotime($start);$endTs=strtotime($end);if($startTs===false||$endTs===false)throw new RuntimeException('Calendar date range is invalid.');$days=(int)floor(($endTs-$startTs)/86400)+1;if($days>370)throw new RuntimeException('Calendar date range cannot exceed 370 days.');return array('start'=>$start,'end'=>$end,'days'=>$days);
    }

    private function dateOnly($value):string
    {
        $value=trim((string)$value);if($value==='')return '';if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value))return '';$parts=explode('-',$value);return checkdate((int)$parts[1],(int)$parts[2],(int)$parts[0])?$value:'';
    }

    private function normalizeDateTimeOutput(string $value,bool $allDay):string
    {
        $value=trim($value);if($value==='')return '';return $allDay?substr($value,0,10):str_replace(' ','T',$value);
    }

    private function normalizeScope(string $scope):string
    {
        $scope=strtolower(trim($scope));return in_array($scope,array('all','mine','team'),true)?$scope:'all';
    }

    private function csvValues($value):array
    {
        $values=is_array($value)?$value:explode(',',(string)$value);$out=array();foreach($values as $item){$item=strtolower(trim(str_replace('-','_',(string)$item)));if($item!==''&&isset($this->entityMeta[$item]))$out[$item]=$item;}return array_values($out);
    }

    private function eventOptionValues(array $events,string $key):array
    {
        $out=array();foreach($events as $event){$value=trim((string)($event[$key]??''));if($value!=='')$out[strtolower($value)]=$value;}natcasesort($out);return array_values($out);
    }

    private function hasAnyPermission(array $context,array $keys):bool
    {
        $access=strtolower(trim((string)($context['access_level']??'')));if(in_array($access,array('owner','admin','administrator','full'),true))return true;$permissions=is_array($context['permissions']??null)?$context['permissions']:array();if(in_array('*',$permissions,true)||in_array('project_management.admin',$permissions,true))return true;foreach($keys as $key){if(in_array($key,$permissions,true))return true;}return false;
    }

    private function projectAccess():ProjectManagementModel
    {
        if($this->projectAccessModel instanceof ProjectManagementModel)return $this->projectAccessModel;$this->projectAccessModel=new ProjectManagementModel();return $this->projectAccessModel;
    }

    private function placeholders(array $values):string{return implode(',',array_fill(0,count($values),'?'));}
    private function brandId(array $context):int{$id=(int)($context['brand_id']??0);if($id<=0)throw new RuntimeException('PMS brand context is unavailable.');return $id;}
}
