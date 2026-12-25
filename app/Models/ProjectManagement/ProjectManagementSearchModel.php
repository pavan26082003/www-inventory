<?php

namespace App\Models\ProjectManagement;

/**
 * Phase 14H permission-safe PMS global search.
 *
 * Search intentionally reads the canonical PMS domain tables directly. It does
 * not create a duplicate search index and never widens the current ERP/project
 * visibility boundary.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementSearchModel extends ProjectManagementBaseModel
{
    protected array $typeMeta = array(
        'projects' => array('label' => 'Projects', 'icon' => 'folder-kanban'),
        'work_items' => array('label' => 'Work Items', 'icon' => 'list-checks'),
        'milestones' => array('label' => 'Milestones', 'icon' => 'flag'),
        'meetings' => array('label' => 'Meetings', 'icon' => 'calendar-days'),
        'meeting_actions' => array('label' => 'Meeting Actions', 'icon' => 'clipboard-check'),
        'sprints' => array('label' => 'Sprints', 'icon' => 'timer-reset'),
        'releases' => array('label' => 'Releases', 'icon' => 'package-check'),
        'documents' => array('label' => 'Documents', 'icon' => 'files'),
        'comments' => array('label' => 'Comments', 'icon' => 'messages-square'),
        'messages' => array('label' => 'Messages', 'icon' => 'message-circle'),
        'timesheets' => array('label' => 'Timesheets', 'icon' => 'timer'),
    );

    /** @var ProjectManagementModel|null */
    private $projectAccessModel = null;

    /** @var array<string,array<int,int>> */
    private array $projectTypeScopeCache = array();

    public function search(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $query = trim((string) ($filters['q'] ?? $filters['search'] ?? ''));
        $type = $this->normalizeType((string) ($filters['type'] ?? 'all'));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = $this->clampInt($filters['limit'] ?? 12, 5, 40, 12);

        if ($query === '') {
            return array(
                'query' => '',
                'type' => $type,
                'page' => $page,
                'limit' => $limit,
                'groups' => array(),
                'available_types' => $this->availableTypes($context),
                'has_more' => false,
            );
        }
        if (mb_strlen($query) > 180) {
            $query = mb_substr($query, 0, 180);
        }

        $projectIds = $this->readableProjectIds($context, $brandId);
        $availableTypes = $this->availableTypes($context);
        $allowedKeys = array_column($availableTypes, 'key');
        if ($type !== 'all' && !in_array($type, $allowedKeys, true)) {
            return array(
                'query' => $query,
                'type' => $type,
                'page' => $page,
                'limit' => $limit,
                'groups' => array(),
                'available_types' => $availableTypes,
                'has_more' => false,
            );
        }

        $groups = array();
        $hasMore = false;
        if ($type === 'all') {
            $previewLimit = min(6, $limit);
            foreach ($allowedKeys as $key) {
                $result = $this->searchType($context, $brandId, $projectIds, $key, $query, 1, $previewLimit);
                if (!empty($result['items'])) {
                    $groups[] = array(
                        'key' => $key,
                        'label' => (string) ($this->typeMeta[$key]['label'] ?? $key),
                        'icon' => (string) ($this->typeMeta[$key]['icon'] ?? 'search'),
                        'items' => $result['items'],
                        'has_more' => !empty($result['has_more']),
                    );
                    if (!empty($result['has_more'])) {
                        $hasMore = true;
                    }
                }
            }
        } else {
            $result = $this->searchType($context, $brandId, $projectIds, $type, $query, $page, $limit);
            $groups[] = array(
                'key' => $type,
                'label' => (string) ($this->typeMeta[$type]['label'] ?? $type),
                'icon' => (string) ($this->typeMeta[$type]['icon'] ?? 'search'),
                'items' => $result['items'],
                'has_more' => !empty($result['has_more']),
            );
            $hasMore = !empty($result['has_more']);
        }

        return array(
            'query' => $query,
            'type' => $type,
            'page' => $page,
            'limit' => $limit,
            'groups' => $groups,
            'available_types' => $availableTypes,
            'has_more' => $hasMore,
        );
    }

    public function availableTypes(array $context): array
    {
        $permissionMap = array(
            'projects' => array('project_management.projects.view'),
            'work_items' => array('project_management.work_items.view'),
            'milestones' => array('project_management.milestones.view'),
            'meetings' => array('project_management.meetings.view'),
            'meeting_actions' => array('project_management.meetings.view'),
            'sprints' => array('project_management.agile.view'),
            'releases' => array('project_management.releases.view'),
            'documents' => array('project_management.documents.view'),
            'comments' => array('project_management.discussions.view', 'project_management.discussions.post'),
            'messages' => array('project_management.access'),
            'timesheets' => array('project_management.timesheets.view'),
        );
        $types = array();
        foreach ($this->typeMeta as $key => $meta) {
            if ($this->hasAnyPermission($context, $permissionMap[$key] ?? array())) {
                $types[] = array('key' => $key, 'label' => $meta['label'], 'icon' => $meta['icon']);
            }
        }
        return $types;
    }

    private function searchType(array $context, int $brandId, array $projectIds, string $type, string $query, int $page, int $limit): array
    {
        $offset = max(0, ($page - 1) * $limit);
        $fetchLimit = $limit + 1;
        if ($type === 'messages') {
            return $this->searchMessages($context, $brandId, $query, $offset, $limit, $fetchLimit);
        }
        $projectIds = $this->projectIdsForType($context, $projectIds, $type);
        if (empty($projectIds)) {
            return array('items' => array(), 'has_more' => false);
        }
        switch ($type) {
            case 'projects': return $this->searchProjects($brandId, $projectIds, $query, $offset, $limit, $fetchLimit);
            case 'work_items': return $this->searchWorkItems($brandId, $projectIds, $query, $offset, $limit, $fetchLimit);
            case 'milestones': return $this->searchMilestones($brandId, $projectIds, $query, $offset, $limit, $fetchLimit);
            case 'meetings': return $this->searchMeetings($brandId, $projectIds, $query, $offset, $limit, $fetchLimit);
            case 'meeting_actions': return $this->searchMeetingActions($brandId, $projectIds, $query, $offset, $limit, $fetchLimit);
            case 'sprints': return $this->searchSprints($brandId, $projectIds, $query, $offset, $limit, $fetchLimit);
            case 'releases': return $this->searchReleases($brandId, $projectIds, $query, $offset, $limit, $fetchLimit);
            case 'documents': return $this->searchDocuments($brandId, $projectIds, $query, $offset, $limit, $fetchLimit);
            case 'comments': return $this->searchComments($brandId, $projectIds, $query, $offset, $limit, $fetchLimit);
            case 'timesheets': return $this->searchTimesheets($brandId, $projectIds, $query, $offset, $limit, $fetchLimit);
        }
        return array('items' => array(), 'has_more' => false);
    }

    private function searchProjects(int $brandId, array $projectIds, string $query, int $offset, int $limit, int $fetchLimit): array
    {
        $ph = $this->placeholders($projectIds);
        $like = '%' . $query . '%';
        $rows = $this->fetchAll(
            'SELECT p.id,p.project_code,p.title,p.summary,p.status,p.priority,p.health,p.owner_name,p.updated_at,p.created_at ' .
            'FROM ' . $this->tableName('projects') . ' p WHERE p.brand_id=? AND p.deleted_at IS NULL AND p.id IN (' . $ph . ') ' .
            'AND (p.title LIKE ? OR p.project_code LIKE ? OR p.summary LIKE ? OR p.owner_name LIKE ?) ' .
            'ORDER BY COALESCE(p.updated_at,p.created_at) DESC,p.id DESC LIMIT ' . $fetchLimit . ' OFFSET ' . $offset,
            array_merge(array($brandId), $projectIds, array($like,$like,$like,$like))
        );
        return $this->finish(array_map(function (array $row): array {
            return $this->item('projects', (int) $row['id'], (string) $row['title'], (string) $row['project_code'], (string) ($row['summary'] ?? ''), (int) $row['id'], (string) $row['title'], (string) ($row['status'] ?? ''), (string) ($row['updated_at'] ?? $row['created_at'] ?? ''), array());
        }, $rows), $limit);
    }

    private function searchWorkItems(int $brandId, array $projectIds, string $query, int $offset, int $limit, int $fetchLimit): array
    {
        $ph=$this->placeholders($projectIds);$like='%'.$query.'%';
        $rows=$this->fetchAll('SELECT w.id,w.project_id,w.item_code,w.title,w.description,w.status,w.priority,w.owner_name,w.updated_at,w.created_at,p.title AS project_title,p.project_code FROM '.$this->tableName('work_items').' w INNER JOIN '.$this->tableName('projects').' p ON p.id=w.project_id AND p.brand_id=w.brand_id AND p.deleted_at IS NULL WHERE w.brand_id=? AND w.deleted_at IS NULL AND w.project_id IN ('.$ph.') AND (w.title LIKE ? OR w.item_code LIKE ? OR w.description LIKE ? OR w.owner_name LIKE ? OR w.assigned_team_name LIKE ? OR p.title LIKE ? OR p.project_code LIKE ?) ORDER BY COALESCE(w.updated_at,w.created_at) DESC,w.id DESC LIMIT '.$fetchLimit.' OFFSET '.$offset,array_merge(array($brandId),$projectIds,array($like,$like,$like,$like,$like,$like,$like)));
        return $this->finish(array_map(function(array $r):array{return $this->item('work_items',(int)$r['id'],(string)$r['title'],(string)$r['item_code'],(string)($r['description']??''),(int)$r['project_id'],(string)$r['project_title'],(string)($r['status']??''),(string)($r['updated_at']??$r['created_at']??''),array('pm_work_item_id'=>(int)$r['id']));},$rows),$limit);
    }

    private function searchMilestones(int $brandId,array $projectIds,string $query,int $offset,int $limit,int $fetchLimit):array
    {
        $ph=$this->placeholders($projectIds);$like='%'.$query.'%';
        $rows=$this->fetchAll('SELECT m.id,m.project_id,m.title,m.description,m.status,m.health,m.owner_name,m.updated_at,m.created_at,p.title AS project_title,p.project_code FROM '.$this->tableName('milestones').' m INNER JOIN '.$this->tableName('projects').' p ON p.id=m.project_id AND p.brand_id=m.brand_id AND p.deleted_at IS NULL WHERE m.brand_id=? AND m.project_id IN ('.$ph.') AND (m.title LIKE ? OR m.description LIKE ? OR m.owner_name LIKE ? OR p.title LIKE ? OR p.project_code LIKE ?) ORDER BY COALESCE(m.updated_at,m.created_at) DESC,m.id DESC LIMIT '.$fetchLimit.' OFFSET '.$offset,array_merge(array($brandId),$projectIds,array($like,$like,$like,$like,$like)));
        return $this->finish(array_map(function(array $r):array{return $this->item('milestones',(int)$r['id'],(string)$r['title'],'Milestone #'.(int)$r['id'],(string)($r['description']??''),(int)$r['project_id'],(string)$r['project_title'],(string)($r['status']??''),(string)($r['updated_at']??$r['created_at']??''),array('pm_milestone_id'=>(int)$r['id']));},$rows),$limit);
    }

    private function searchMeetings(int $brandId,array $projectIds,string $query,int $offset,int $limit,int $fetchLimit):array
    {
        $ph=$this->placeholders($projectIds);$like='%'.$query.'%';
        $rows=$this->fetchAll('SELECT mt.id,mt.project_id,mt.title,mt.meeting_type,mt.agenda,mt.minutes,mt.decisions,mt.status,mt.scheduled_at,mt.updated_at,mt.created_at,p.title AS project_title,p.project_code FROM '.$this->tableName('meetings').' mt INNER JOIN '.$this->tableName('projects').' p ON p.id=mt.project_id AND p.brand_id=mt.brand_id AND p.deleted_at IS NULL WHERE mt.brand_id=? AND mt.project_id IN ('.$ph.') AND (mt.title LIKE ? OR mt.meeting_type LIKE ? OR mt.agenda LIKE ? OR mt.minutes LIKE ? OR mt.decisions LIKE ? OR p.title LIKE ? OR p.project_code LIKE ?) ORDER BY COALESCE(mt.updated_at,mt.created_at) DESC,mt.id DESC LIMIT '.$fetchLimit.' OFFSET '.$offset,array_merge(array($brandId),$projectIds,array($like,$like,$like,$like,$like,$like,$like)));
        return $this->finish(array_map(function(array $r):array{return $this->item('meetings',(int)$r['id'],(string)$r['title'],(string)($r['meeting_type']??'Meeting'),(string)($r['agenda']??$r['minutes']??''),(int)$r['project_id'],(string)$r['project_title'],(string)($r['status']??''),(string)($r['updated_at']??$r['created_at']??''),array('pm_meeting_id'=>(int)$r['id']));},$rows),$limit);
    }

    private function searchMeetingActions(int $brandId,array $projectIds,string $query,int $offset,int $limit,int $fetchLimit):array
    {
        $ph=$this->placeholders($projectIds);$like='%'.$query.'%';
        $rows=$this->fetchAll('SELECT a.id,a.meeting_id,a.project_id,a.title,a.description,a.priority,a.owner_name,a.status,a.updated_at,a.created_at,p.title AS project_title,p.project_code,mt.title AS meeting_title FROM '.$this->tableName('meeting_actions').' a INNER JOIN '.$this->tableName('projects').' p ON p.id=a.project_id AND p.brand_id=a.brand_id AND p.deleted_at IS NULL INNER JOIN '.$this->tableName('meetings').' mt ON mt.id=a.meeting_id AND mt.brand_id=a.brand_id WHERE a.brand_id=? AND a.project_id IN ('.$ph.') AND (a.title LIKE ? OR a.description LIKE ? OR a.owner_name LIKE ? OR mt.title LIKE ? OR p.title LIKE ? OR p.project_code LIKE ?) ORDER BY COALESCE(a.updated_at,a.created_at) DESC,a.id DESC LIMIT '.$fetchLimit.' OFFSET '.$offset,array_merge(array($brandId),$projectIds,array($like,$like,$like,$like,$like,$like)));
        return $this->finish(array_map(function(array $r):array{return $this->item('meeting_actions',(int)$r['id'],(string)$r['title'],'Action #'.(int)$r['id'],(string)($r['description']??$r['meeting_title']??''),(int)$r['project_id'],(string)$r['project_title'],(string)($r['status']??''),(string)($r['updated_at']??$r['created_at']??''),array('pm_meeting_id'=>(int)$r['meeting_id'],'pm_meeting_action_id'=>(int)$r['id']));},$rows),$limit);
    }

    private function searchSprints(int $brandId,array $projectIds,string $query,int $offset,int $limit,int $fetchLimit):array
    {
        $ph=$this->placeholders($projectIds);$like='%'.$query.'%';
        $rows=$this->fetchAll('SELECT s.id,s.project_id,s.sprint_code,s.sprint_name,s.goal,s.status,s.updated_at,s.created_at,p.title AS project_title,p.project_code FROM '.$this->tableName('sprints').' s INNER JOIN '.$this->tableName('projects').' p ON p.id=s.project_id AND p.brand_id=s.brand_id AND p.deleted_at IS NULL WHERE s.brand_id=? AND s.project_id IN ('.$ph.') AND (s.sprint_name LIKE ? OR s.sprint_code LIKE ? OR s.goal LIKE ? OR p.title LIKE ? OR p.project_code LIKE ?) ORDER BY COALESCE(s.updated_at,s.created_at) DESC,s.id DESC LIMIT '.$fetchLimit.' OFFSET '.$offset,array_merge(array($brandId),$projectIds,array($like,$like,$like,$like,$like)));
        return $this->finish(array_map(function(array $r):array{return $this->item('sprints',(int)$r['id'],(string)$r['sprint_name'],(string)$r['sprint_code'],(string)($r['goal']??''),(int)$r['project_id'],(string)$r['project_title'],(string)($r['status']??''),(string)($r['updated_at']??$r['created_at']??''),array('pm_project_panel'=>'agile','pm_sprint_id'=>(int)$r['id']));},$rows),$limit);
    }

    private function searchReleases(int $brandId,array $projectIds,string $query,int $offset,int $limit,int $fetchLimit):array
    {
        $ph=$this->placeholders($projectIds);$like='%'.$query.'%';
        $rows=$this->fetchAll('SELECT r.id,r.project_id,r.release_code,r.release_name,r.version_label,r.goal,r.release_notes,r.status,r.updated_at,r.created_at,p.title AS project_title,p.project_code FROM '.$this->tableName('releases').' r INNER JOIN '.$this->tableName('projects').' p ON p.id=r.project_id AND p.brand_id=r.brand_id AND p.deleted_at IS NULL WHERE r.brand_id=? AND r.project_id IN ('.$ph.') AND (r.release_name LIKE ? OR r.release_code LIKE ? OR r.version_label LIKE ? OR r.goal LIKE ? OR r.release_notes LIKE ? OR p.title LIKE ? OR p.project_code LIKE ?) ORDER BY COALESCE(r.updated_at,r.created_at) DESC,r.id DESC LIMIT '.$fetchLimit.' OFFSET '.$offset,array_merge(array($brandId),$projectIds,array($like,$like,$like,$like,$like,$like,$like)));
        return $this->finish(array_map(function(array $r):array{return $this->item('releases',(int)$r['id'],(string)$r['release_name'],trim((string)$r['release_code'].((string)($r['version_label']??'')!==''?' · '.(string)$r['version_label']:'')),(string)($r['goal']??$r['release_notes']??''),(int)$r['project_id'],(string)$r['project_title'],(string)($r['status']??''),(string)($r['updated_at']??$r['created_at']??''),array('pm_project_panel'=>'agile','pm_release_id'=>(int)$r['id']));},$rows),$limit);
    }

    private function searchDocuments(int $brandId,array $projectIds,string $query,int $offset,int $limit,int $fetchLimit):array
    {
        $ph=$this->placeholders($projectIds);$like='%'.$query.'%';
        $rows=$this->fetchAll('SELECT d.id,d.project_id,d.document_title,d.document_type,d.original_file_name,d.notes,d.status,d.updated_at,d.created_at,p.title AS project_title,p.project_code FROM '.$this->tableName('documents').' d INNER JOIN '.$this->tableName('projects').' p ON p.id=d.project_id AND p.brand_id=d.brand_id AND p.deleted_at IS NULL WHERE d.brand_id=? AND d.project_id IN ('.$ph.") AND d.status<>'deleted' AND d.is_current=1 AND (d.document_title LIKE ? OR d.document_type LIKE ? OR d.original_file_name LIKE ? OR d.notes LIKE ? OR p.title LIKE ? OR p.project_code LIKE ?) ORDER BY COALESCE(d.updated_at,d.created_at) DESC,d.id DESC LIMIT ".$fetchLimit.' OFFSET '.$offset,array_merge(array($brandId),$projectIds,array($like,$like,$like,$like,$like,$like)));
        return $this->finish(array_map(function(array $r):array{return $this->item('documents',(int)$r['id'],(string)$r['document_title'],(string)($r['document_type']??'Document'),(string)($r['notes']??$r['original_file_name']??''),(int)$r['project_id'],(string)$r['project_title'],(string)($r['status']??''),(string)($r['updated_at']??$r['created_at']??''),array('pm_document_id'=>(int)$r['id']));},$rows),$limit);
    }

    private function searchComments(int $brandId,array $projectIds,string $query,int $offset,int $limit,int $fetchLimit):array
    {
        $ph=$this->placeholders($projectIds);$like='%'.$query.'%';
        $rows=$this->fetchAll('SELECT c.id,c.project_id,c.object_type,c.object_id,c.comment_type,c.body,c.created_by_name,c.thread_status,c.updated_at,c.created_at,p.title AS project_title,p.project_code FROM '.$this->tableName('comments').' c INNER JOIN '.$this->tableName('projects').' p ON p.id=c.project_id AND p.brand_id=c.brand_id AND p.deleted_at IS NULL WHERE c.brand_id=? AND c.project_id IN ('.$ph.') AND c.deleted_at IS NULL AND (c.body LIKE ? OR c.created_by_name LIKE ? OR c.comment_type LIKE ? OR p.title LIKE ? OR p.project_code LIKE ?) ORDER BY COALESCE(c.updated_at,c.created_at) DESC,c.id DESC LIMIT '.$fetchLimit.' OFFSET '.$offset,array_merge(array($brandId),$projectIds,array($like,$like,$like,$like,$like)));
        return $this->finish(array_map(function(array $r):array{return $this->item('comments',(int)$r['id'],'Comment by '.((string)($r['created_by_name']??'PMS User')),ucwords(str_replace('_',' ',(string)($r['object_type']??'context'))),(string)$r['body'],(int)$r['project_id'],(string)$r['project_title'],(string)($r['thread_status']??''),(string)($r['updated_at']??$r['created_at']??''),array('pm_context_type'=>(string)$r['object_type'],'pm_context_id'=>(int)$r['object_id'],'pm_context_project_id'=>(int)$r['project_id'],'pm_comment_id'=>(int)$r['id']));},$rows),$limit);
    }

    private function searchMessages(array $context,int $brandId,string $query,int $offset,int $limit,int $fetchLimit):array
    {
        $userId=(int)($context['external_user_id']??0);if($userId<=0)return array('items'=>array(),'has_more'=>false);$like='%'.$query.'%';
        $rows=$this->fetchAll('SELECT m.id,m.thread_id,m.body,m.created_at,m.updated_at,t.thread_type,t.source_id,t.title AS thread_title FROM '.$this->tableName('messages').' m INNER JOIN '.$this->tableName('message_threads').' t ON t.id=m.thread_id AND t.brand_id=m.brand_id AND t.status=\'active\' INNER JOIN '.$this->tableName('message_thread_members').' tm ON tm.thread_id=t.id AND tm.brand_id=t.brand_id AND tm.user_id=? AND tm.status=\'active\' WHERE m.brand_id=? AND m.deleted_at IS NULL AND m.body LIKE ? ORDER BY m.created_at DESC,m.id DESC LIMIT '.$fetchLimit.' OFFSET '.$offset,array($userId,$brandId,$like));
        return $this->finish(array_map(function(array $r):array{$threadTitle=trim((string)($r['thread_title']??''));if($threadTitle==='')$threadTitle=ucfirst((string)($r['thread_type']??'direct')).' conversation';$projectId=((string)($r['thread_type']??'')==='project')?(int)($r['source_id']??0):0;return $this->item('messages',(int)$r['id'],$threadTitle,'Message #'.(int)$r['id'],(string)$r['body'],$projectId,$projectId>0?$threadTitle:'','',(string)($r['updated_at']??$r['created_at']??''),array('pm_message_thread_id'=>(int)$r['thread_id'],'pm_message_id'=>(int)$r['id']));},$rows),$limit);
    }

    private function searchTimesheets(int $brandId,array $projectIds,string $query,int $offset,int $limit,int $fetchLimit):array
    {
        $ph=$this->placeholders($projectIds);$like='%'.$query.'%';
        $rows=$this->fetchAll('SELECT ts.id,ts.project_id,ts.work_item_id,ts.display_name,ts.work_date,ts.minutes,ts.notes,ts.status,ts.updated_at,ts.created_at,p.title AS project_title,p.project_code,w.item_code,w.title AS work_item_title FROM '.$this->tableName('timesheets').' ts INNER JOIN '.$this->tableName('projects').' p ON p.id=ts.project_id AND p.brand_id=ts.brand_id AND p.deleted_at IS NULL LEFT JOIN '.$this->tableName('work_items').' w ON w.id=ts.work_item_id AND w.brand_id=ts.brand_id AND w.deleted_at IS NULL WHERE ts.brand_id=? AND ts.project_id IN ('.$ph.') AND (ts.display_name LIKE ? OR ts.notes LIKE ? OR p.title LIKE ? OR p.project_code LIKE ? OR w.title LIKE ? OR w.item_code LIKE ?) ORDER BY ts.work_date DESC,COALESCE(ts.updated_at,ts.created_at) DESC,ts.id DESC LIMIT '.$fetchLimit.' OFFSET '.$offset,array_merge(array($brandId),$projectIds,array($like,$like,$like,$like,$like,$like)));
        return $this->finish(array_map(function(array $r):array{$hours=round(max(0,(int)($r['minutes']??0))/60,2);$reference=trim((string)($r['work_date']??'').' · '.$hours.'h');$title=trim((string)($r['item_code']??'').' '.(string)($r['work_item_title']??''));if($title==='')$title='Project time · '.(string)($r['display_name']??'PMS User');return $this->item('timesheets',(int)$r['id'],$title,$reference,(string)($r['notes']??''),(int)$r['project_id'],(string)$r['project_title'],(string)($r['status']??''),(string)($r['updated_at']??$r['created_at']??''),array('pm_timesheet_id'=>(int)$r['id']));},$rows),$limit);
    }

    private function finish(array $items,int $limit):array
    {
        $hasMore=count($items)>$limit;if($hasMore)$items=array_slice($items,0,$limit);return array('items'=>$items,'has_more'=>$hasMore);
    }

    private function item(string $type,int $id,string $title,string $reference,string $excerpt,int $projectId,string $projectTitle,string $status,string $timestamp,array $params):array
    {
        $meta=$this->typeMeta[$type]??array('label'=>$type,'icon'=>'search');
        return array('entity_type'=>$type,'entity_label'=>$meta['label'],'icon'=>$meta['icon'],'id'=>$id,'title'=>$title,'reference'=>$reference,'excerpt'=>$this->excerpt($excerpt),'project_id'=>$projectId,'project_title'=>$projectTitle,'status'=>$status,'timestamp'=>$timestamp,'target'=>$this->targetFor($type,$projectId,$params));
    }

    private function targetFor(string $type,int $projectId,array $params):array
    {
        $pages=array('projects'=>'projects','work_items'=>'work-items','milestones'=>'milestones','meetings'=>'meetings','meeting_actions'=>'meetings','sprints'=>'projects','releases'=>'projects','documents'=>'documents','comments'=>'','messages'=>'messages','timesheets'=>'timesheets');
        if($type==='projects')return array('mode'=>'project','page'=>'projects','project_id'=>$projectId,'params'=>$params);
        if($type==='comments'){
            $contextType=(string)($params['pm_context_type']??'project');
            $pageMap=array('project'=>'projects','work_item'=>'work-items','milestone'=>'milestones','meeting'=>'meetings','meeting_action'=>'meetings','sprint'=>'projects','release'=>'projects','document'=>'documents','timesheet'=>'timesheets');
            $params['pm_context_target_page']=$pageMap[$contextType]??'projects';
            return array('mode'=>'shell','page'=>$pageMap[$contextType]??'projects','project_id'=>$projectId,'params'=>$params);
        }
        if(in_array($type,array('sprints','releases'),true))return array('mode'=>'project','page'=>'projects','project_id'=>$projectId,'params'=>$params);
        return array('mode'=>'shell','page'=>$pages[$type]??'projects','project_id'=>$projectId,'params'=>$params);
    }

    private function excerpt(string $value):string
    {
        $value=trim(preg_replace('/\s+/u',' ',strip_tags($value))??'');if(mb_strlen($value)>220)$value=mb_substr($value,0,217).'…';return $value;
    }

    private function normalizeType(string $type):string
    {
        $type=strtolower(trim(str_replace('-', '_',$type)));return isset($this->typeMeta[$type])?$type:'all';
    }

    private function projectIdsForType(array $context,array $projectIds,string $type):array
    {
        $permissionMap=array(
            'projects'=>'project.view',
            'work_items'=>'work_items.view',
            'sprints'=>'agile.view',
            'releases'=>'releases.view',
        );
        $permission=$permissionMap[$type]??'';
        if($permission==='')return $projectIds;
        $cacheKey=$type.':'.implode(',',array_map('intval',$projectIds));
        if(isset($this->projectTypeScopeCache[$cacheKey]))return $this->projectTypeScopeCache[$cacheKey];
        if($this->projectAccessModel===null)$this->projectAccessModel=new ProjectManagementModel();
        $allowed=array();
        foreach($projectIds as $projectId){
            $projectId=(int)$projectId;
            if($projectId>0&&$this->projectAccessModel->canProject($context,$projectId,$permission))$allowed[]=$projectId;
        }
        $this->projectTypeScopeCache[$cacheKey]=$allowed;
        return $allowed;
    }

    private function readableProjectIds(array $context,int $brandId):array
    {
        $permissions=is_array($context['permissions']??null)?$context['permissions']:array();
        $portfolio=false;foreach(array('*','project_management.admin','project_management.projects.manage','project_management.settings.manage','project_management.dashboard.portfolio') as $permission){if(in_array($permission,$permissions,true)){$portfolio=true;break;}}
        if($portfolio){$rows=$this->fetchAll('SELECT id FROM '.$this->tableName('projects').' WHERE brand_id=? AND deleted_at IS NULL ORDER BY id ASC',array($brandId));}
        else{$userId=(int)($context['external_user_id']??0);$displayName=strtolower(trim((string)($context['display_name']??'')));if($userId<=0&&$displayName==='')return array();if($userId>0){$rows=$this->fetchAll('SELECT DISTINCT p.id FROM '.$this->tableName('projects').' p LEFT JOIN '.$this->tableName('project_members')." pm ON pm.brand_id=p.brand_id AND pm.project_id=p.id AND pm.status='active' WHERE p.brand_id=? AND p.deleted_at IS NULL AND (pm.user_id=? OR p.owner_user_id=?) ORDER BY p.id ASC",array($brandId,$userId,$userId));}else{$rows=$this->fetchAll('SELECT DISTINCT p.id FROM '.$this->tableName('projects').' p LEFT JOIN '.$this->tableName('project_members')." pm ON pm.brand_id=p.brand_id AND pm.project_id=p.id AND pm.status='active' WHERE p.brand_id=? AND p.deleted_at IS NULL AND (LOWER(pm.display_name)=? OR LOWER(p.owner_name)=?) ORDER BY p.id ASC",array($brandId,$displayName,$displayName));}}
        $ids=array();foreach($rows as $row){$id=(int)($row['id']??0);if($id>0)$ids[$id]=$id;}return array_values($ids);
    }

    private function hasAnyPermission(array $context,array $keys):bool
    {
        $access=strtolower(trim((string)($context['access_level']??'')));if(in_array($access,array('owner','admin','administrator','full'),true))return true;
        if (!empty($context['can_access']) && (in_array('project_management.access',$keys,true) || in_array('pms.access',$keys,true))) return true;
        $permissions=is_array($context['permissions']??null)?$context['permissions']:array();if(in_array('*',$permissions,true)||in_array('project_management.admin',$permissions,true))return true;foreach($keys as $key){if(in_array($key,$permissions,true))return true;}return false;
    }

    private function placeholders(array $values):string
    {
        return implode(',',array_fill(0,count($values),'?'));
    }

    private function brandId(array $context):int
    {
        $brandId=(int)($context['brand_id']??0);if($brandId<=0)throw new \RuntimeException('PMS brand context is unavailable.');return $brandId;
    }
}
