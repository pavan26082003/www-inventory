<?php

namespace App\Models\ProjectManagement;

use RuntimeException;

/**
 * Phase 14J permission-safe PMS Timeline / Gantt projection.
 *
 * The Timeline does not own scheduling records. It projects canonical Projects,
 * Work Items, Milestones, Sprints, Releases and Phase 14F dependency edges.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementTimelineModel extends ProjectManagementBaseModel
{
    /** @var ProjectManagementModel|null */
    private $projectAccessModel = null;

    /** @var array<string,array<int,int>> */
    private array $projectPermissionCache = array();

    protected array $entityMeta = array(
        'project' => array('label' => 'Projects', 'icon' => 'folder-kanban', 'module_permission' => 'project_management.projects.view', 'project_permission' => 'project.view'),
        'work_item' => array('label' => 'Work Items', 'icon' => 'list-checks', 'module_permission' => 'project_management.work_items.view', 'project_permission' => 'work_items.view'),
        'milestone' => array('label' => 'Milestones', 'icon' => 'flag', 'module_permission' => 'project_management.milestones.view', 'project_permission' => ''),
        'sprint' => array('label' => 'Sprints', 'icon' => 'timer-reset', 'module_permission' => 'project_management.agile.view', 'project_permission' => 'agile.view'),
        'release' => array('label' => 'Releases', 'icon' => 'package-check', 'module_permission' => 'project_management.releases.view', 'project_permission' => 'releases.view'),
    );

    public function timeline(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $range = $this->normalizeRange($filters['start'] ?? '', $filters['end'] ?? '');
        $enabledTypes = $this->availableEntityKeys($context);
        $requestedTypes = $this->csvValues($filters['types'] ?? '');
        if (!empty($requestedTypes)) {
            $enabledTypes = array_values(array_intersect($enabledTypes, $requestedTypes));
        }

        $readableProjectIds = $this->readableProjectIds($context, $brandId);
        $requestedProjectId = max(0, (int) ($filters['project_id'] ?? 0));
        if ($requestedProjectId > 0) {
            $readableProjectIds = in_array($requestedProjectId, $readableProjectIds, true) ? array($requestedProjectId) : array();
        }

        // Portfolio cap. Previously this clipped silently and also shrank the
        // project picker, so projects past the cap could not even be selected
        // to work around it. The cap is now reported to the client.
        $projectCap = 150;
        $totalReadableProjects = count($readableProjectIds);
        $projectsTruncated = $totalReadableProjects > $projectCap;
        if ($projectsTruncated) {
            $readableProjectIds = array_slice($readableProjectIds, 0, $projectCap);
        }

        $projectRows = $this->projectRows($brandId, $readableProjectIds);
        $projectMap = array();
        foreach ($projectRows as $project) {
            $projectMap[(int) $project['id']] = $project;
        }

        $projectTeamMap = $this->projectTeamMap($brandId, $readableProjectIds);
        $filterState = array(
            'project_id' => $requestedProjectId,
            'owner_user_id' => max(0, (int) ($filters['owner_user_id'] ?? 0)),
            'team_id' => max(0, (int) ($filters['team_id'] ?? 0)),
            'status' => strtolower(trim((string) ($filters['status'] ?? ''))),
            'priority' => strtolower(trim((string) ($filters['priority'] ?? ''))),
            'q' => strtolower(trim((string) ($filters['q'] ?? ''))),
        );

        if (in_array('work_item', $enabledTypes, true) && !$this->tableExists($this->tableName('work_item_relationships'))) {
            throw new RuntimeException('PMS Timeline dependency schema is not ready. Install the Phase 14F Work Item Relationships patch first.');
        }

        // Unscheduled work (no start date and no due date) is always included.
        // Restricting it to the single-project view meant the portfolio Timeline
        // dropped it from SQL entirely while the "Unscheduled Work" KPI, counted
        // over the surviving rows, still reported 0 — actively asserting there
        // was none.
        $workRows = in_array('work_item', $enabledTypes, true)
            ? $this->workItemRows($context, $brandId, $this->projectIdsForType($context, $readableProjectIds, 'work_item'), $range, true)
            : array();
        $milestoneRows = in_array('milestone', $enabledTypes, true)
            ? $this->milestoneRows($brandId, $this->projectIdsForType($context, $readableProjectIds, 'milestone'), $range)
            : array();
        $sprintRows = in_array('sprint', $enabledTypes, true)
            ? $this->sprintRows($brandId, $this->projectIdsForType($context, $readableProjectIds, 'sprint'), $range)
            : array();
        $releaseRows = in_array('release', $enabledTypes, true)
            ? $this->releaseRows($brandId, $this->projectIdsForType($context, $readableProjectIds, 'release'), $range)
            : array();

        $rows = array();
        // Every normalized row before filter matching, used to build the status
        // and priority option lists so they do not collapse to the current
        // selection once a filter is applied.
        $optionRows = array();
        $workMap = array();
        foreach ($workRows as $row) {
            $workMap[(int) $row['id']] = $row;
        }
        $parentWorkMap = $this->parentWorkMap($brandId, $workRows, $workMap);

        $dependencies = $this->dependencyEdges($context, $brandId, $workMap);
        $dependencyState = $this->dependencyState($context, $dependencies, $workMap);
        $warnings = array();

        foreach ($projectRows as $project) {
            $projectId = (int) ($project['id'] ?? 0);
            if ($projectId <= 0) continue;

            $projectCanOpen = in_array('project', $enabledTypes, true) && in_array($projectId, $this->projectIdsForType($context, $readableProjectIds, 'project'), true);
            $projectRow = $this->normalizeProjectRow($context, $project, $projectTeamMap[$projectId] ?? array(), $projectCanOpen);
            $projectRow['warnings'] = $this->rowScheduleWarnings($projectRow, null, null, $context);

            $children = array();
            foreach ($workRows as $work) {
                if ((int) ($work['project_id'] ?? 0) !== $projectId) continue;
                $parentId = (int) ($work['parent_id'] ?? 0);
                $parentWork = $parentId > 0 ? ($workMap[$parentId] ?? ($parentWorkMap[$parentId] ?? null)) : null;
                $normalized = $this->normalizeWorkRow($context, $work, $project, $projectTeamMap[$projectId] ?? array(), $dependencyState[(int) $work['id']] ?? array(), is_array($parentWork) ? $parentWork : null);
                $children[] = $normalized;
            }
            foreach ($milestoneRows as $milestone) {
                if ((int) ($milestone['project_id'] ?? 0) !== $projectId) continue;
                $children[] = $this->normalizeMilestoneRow($context, $milestone, $project, $projectTeamMap[$projectId] ?? array());
            }
            foreach ($sprintRows as $sprint) {
                if ((int) ($sprint['project_id'] ?? 0) !== $projectId) continue;
                $children[] = $this->normalizeSprintRow($context, $sprint, $project, $projectTeamMap[$projectId] ?? array());
            }
            foreach ($releaseRows as $release) {
                if ((int) ($release['project_id'] ?? 0) !== $projectId) continue;
                $children[] = $this->normalizeReleaseRow($context, $release, $project, $projectTeamMap[$projectId] ?? array());
            }

            $optionRows[] = $projectRow;
            foreach ($children as $child) {
                $optionRows[] = $child;
            }

            $children = array_values(array_filter($children, function (array $row) use ($filterState): bool {
                return $this->rowMatchesFilters($row, $filterState);
            }));

            $projectMatches = $this->rowMatchesFilters($projectRow, $filterState, true);
            if (empty($children) && !in_array('project', $enabledTypes, true)) {
                continue;
            }
            if (empty($children) && !$projectMatches) {
                continue;
            }
            if (empty($children) && !$this->rowOverlapsRange($projectRow, $range)) {
                continue;
            }

            $rows[] = $projectRow;
            $orderedChildren = $this->orderProjectChildren($children);
            foreach ($orderedChildren as $child) {
                $rows[] = $child;
            }
        }

        $visibleKeys = array();
        foreach ($rows as $row) {
            $visibleKeys[(string) ($row['row_key'] ?? '')] = true;
            foreach (($row['warnings'] ?? array()) as $warning) {
                $warnings[] = array(
                    'row_key' => (string) ($row['row_key'] ?? ''),
                    'entity_type' => (string) ($row['entity_type'] ?? ''),
                    'entity_id' => (int) ($row['entity_id'] ?? 0),
                    'project_id' => (int) ($row['project_id'] ?? 0),
                    'reference' => (string) ($row['reference'] ?? ''),
                    'title' => (string) ($row['title'] ?? ''),
                    'code' => (string) ($warning['code'] ?? 'schedule_warning'),
                    'severity' => (string) ($warning['severity'] ?? 'warning'),
                    'message' => (string) ($warning['message'] ?? 'Scheduling warning.'),
                    'target' => $row['target'] ?? array(),
                );
            }
        }

        $visibleDependencies = array();
        $hiddenDependencyCount = 0;
        foreach ($dependencies as $edge) {
            $fromKey = 'work_item:' . (int) ($edge['predecessor_id'] ?? 0);
            $toKey = 'work_item:' . (int) ($edge['successor_id'] ?? 0);
            if (isset($visibleKeys[$fromKey]) && isset($visibleKeys[$toKey])) {
                $edge['from_row_key'] = $fromKey;
                $edge['to_row_key'] = $toKey;
                $visibleDependencies[] = $edge;
            } else {
                $hiddenDependencyCount++;
            }
        }

        $rowLimit = 800;
        $truncated = count($rows) > $rowLimit;
        if ($truncated) {
            $rows = array_slice($rows, 0, $rowLimit);
            $visibleAfterSlice = array();
            foreach ($rows as $row) $visibleAfterSlice[(string) ($row['row_key'] ?? '')] = true;
            $visibleDependencies = array_values(array_filter($visibleDependencies, static function (array $edge) use ($visibleAfterSlice): bool {
                return isset($visibleAfterSlice[(string) ($edge['from_row_key'] ?? '')]) && isset($visibleAfterSlice[(string) ($edge['to_row_key'] ?? '')]);
            }));
        }

        $summary = $this->summary($rows, $warnings, $visibleDependencies, $hiddenDependencyCount);

        $warningLimit = 300;
        $warningTotal = count($warnings);

        return array(
            'range' => $range,
            'rows' => $rows,
            'dependencies' => $visibleDependencies,
            'warnings' => array_slice($warnings, 0, $warningLimit),
            'warning_total' => $warningTotal,
            'warning_limit' => $warningLimit,
            'warnings_truncated' => $warningTotal > $warningLimit,
            'summary' => $summary,
            'truncated' => $truncated,
            'row_limit' => $rowLimit,
            'projects_truncated' => $projectsTruncated,
            'project_limit' => $projectCap,
            'project_total' => $totalReadableProjects,
            'available_types' => $this->availableEntityTypes($context),
            'lookups' => array(
                'projects' => $this->projectLookup($brandId, $readableProjectIds),
                'users' => array_values($this->userLookup($brandId, $readableProjectIds)),
                'teams' => array_values($this->teamLookup($brandId, $readableProjectIds)),
                // Built from the pre-filter row set. Deriving them from the
                // filtered rows collapsed each dropdown to the current
                // selection, so a chosen status could never be changed.
                'statuses' => $this->optionValues($optionRows, 'status'),
                'priorities' => $this->optionValues($optionRows, 'priority'),
            ),
            'filters' => $filterState,
            'focus_project' => ($requestedProjectId > 0 && isset($projectMap[$requestedProjectId])) ? array(
                'id' => $requestedProjectId,
                'start_date' => $this->dateOnly($projectMap[$requestedProjectId]['start_date'] ?? ''),
                'due_date' => $this->dateOnly($projectMap[$requestedProjectId]['due_date'] ?? ''),
            ) : array(),
        );
    }

    public function availableEntityTypes(array $context): array
    {
        $out = array();
        foreach ($this->availableEntityKeys($context) as $key) {
            $meta = $this->entityMeta[$key];
            $out[] = array('key'=>$key,'label'=>(string)$meta['label'],'icon'=>(string)$meta['icon']);
        }
        return $out;
    }

    private function projectRows(int $brandId, array $projectIds): array
    {
        if (empty($projectIds)) return array();
        return $this->fetchAll(
            'SELECT id,project_code,title,status,health,priority,owner_user_id,owner_name,start_date,due_date,progress FROM ' . $this->tableName('projects') .
            ' WHERE brand_id=? AND deleted_at IS NULL AND id IN (' . $this->placeholders($projectIds) . ') ORDER BY title ASC,id ASC',
            array_merge(array($brandId), $projectIds)
        );
    }

    private function workItemRows(array $context, int $brandId, array $projectIds, array $range, bool $includeUnscheduled): array
    {
        if (empty($projectIds)) return array();
        $dateClause = "((w.start_date IS NOT NULL AND w.start_date<=? AND COALESCE(w.due_date,w.start_date)>=?) OR (w.start_date IS NULL AND w.due_date BETWEEN ? AND ?))";
        if ($includeUnscheduled) $dateClause = '(' . $dateClause . ' OR (w.start_date IS NULL AND w.due_date IS NULL))';
        $rows = $this->fetchAll(
            'SELECT w.id,w.project_id,w.parent_id,w.item_code,w.title,w.work_type,w.status,w.priority,w.owner_user_id,w.owner_name,w.assigned_team_id,w.assigned_team_name,w.start_date,w.due_date,w.story_points,w.blocked_reason ' .
            'FROM ' . $this->tableName('work_items') . ' w WHERE w.brand_id=? AND w.deleted_at IS NULL AND w.project_id IN (' . $this->placeholders($projectIds) . ') AND ' . $dateClause .
            ' ORDER BY w.project_id ASC,w.parent_id IS NOT NULL ASC,w.parent_id ASC,COALESCE(w.start_date,w.due_date,\'9999-12-31\') ASC,w.id ASC',
            array_merge(array($brandId), $projectIds, array($range['end'], $range['start'], $range['start'], $range['end']))
        );
        foreach ($rows as &$row) {
            $row['terminal'] = $this->isTerminal($context, 'work_item', (int) ($row['project_id'] ?? 0), (string) ($row['status'] ?? '')) ? 1 : 0;
        }
        unset($row);
        return $rows;
    }

    private function milestoneRows(int $brandId, array $projectIds, array $range): array
    {
        if (empty($projectIds)) return array();
        return $this->fetchAll(
            'SELECT id,project_id,title,status,health,owner_user_id,owner_name,start_date,due_date,progress FROM ' . $this->tableName('milestones') .
            ' WHERE brand_id=? AND project_id IN (' . $this->placeholders($projectIds) . ') AND ((start_date IS NOT NULL AND start_date<=? AND COALESCE(due_date,start_date)>=?) OR (start_date IS NULL AND due_date BETWEEN ? AND ?)) ORDER BY project_id ASC,COALESCE(start_date,due_date,\'9999-12-31\') ASC,id ASC',
            array_merge(array($brandId), $projectIds, array($range['end'], $range['start'], $range['start'], $range['end']))
        );
    }

    private function sprintRows(int $brandId, array $projectIds, array $range): array
    {
        if (empty($projectIds)) return array();
        return $this->fetchAll(
            'SELECT id,project_id,sprint_code,sprint_name,status,start_date,end_date FROM ' . $this->tableName('sprints') .
            ' WHERE brand_id=? AND project_id IN (' . $this->placeholders($projectIds) . ') AND ((start_date IS NOT NULL AND start_date<=? AND COALESCE(end_date,start_date)>=?) OR (start_date IS NULL AND end_date BETWEEN ? AND ?)) ORDER BY project_id ASC,COALESCE(start_date,end_date,\'9999-12-31\') ASC,id ASC',
            array_merge(array($brandId), $projectIds, array($range['end'], $range['start'], $range['start'], $range['end']))
        );
    }

    private function releaseRows(int $brandId, array $projectIds, array $range): array
    {
        if (empty($projectIds)) return array();
        return $this->fetchAll(
            'SELECT id,project_id,release_code,release_name,version_label,status,target_date,released_at FROM ' . $this->tableName('releases') .
            ' WHERE brand_id=? AND project_id IN (' . $this->placeholders($projectIds) . ') AND ((target_date BETWEEN ? AND ?) OR (released_at IS NOT NULL AND DATE(released_at) BETWEEN ? AND ?)) ORDER BY project_id ASC,COALESCE(target_date,DATE(released_at),\'9999-12-31\') ASC,id ASC',
            array_merge(array($brandId), $projectIds, array($range['start'], $range['end'], $range['start'], $range['end']))
        );
    }

    private function normalizeProjectRow(array $context, array $row, array $teamIds, bool $canOpen): array
    {
        $id = (int) ($row['id'] ?? 0);
        $terminal = $this->isTerminal($context, 'project', $id, (string) ($row['status'] ?? ''));
        return array(
            'row_key' => 'project:' . $id,
            'entity_type' => 'project',
            'entity_id' => $id,
            'project_id' => $id,
            'parent_row_key' => '',
            'depth' => 0,
            'is_group' => 1,
            'reference' => (string) ($row['project_code'] ?? ''),
            'title' => (string) ($row['title'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'priority' => (string) ($row['priority'] ?? ''),
            'health' => (string) ($row['health'] ?? ''),
            'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
            'owner_name' => (string) ($row['owner_name'] ?? ''),
            'team_ids' => $teamIds,
            'start_date' => $this->dateOnly($row['start_date'] ?? ''),
            'end_date' => $this->dateOnly($row['due_date'] ?? ''),
            'progress' => max(0, min(100, (int) ($row['progress'] ?? 0))),
            'terminal' => $terminal ? 1 : 0,
            'blocked' => 0,
            'active_blocker_count' => 0,
            'overdue' => $this->isOverdue($row['due_date'] ?? '', $terminal) ? 1 : 0,
            'unscheduled' => empty($row['start_date']) && empty($row['due_date']) ? 1 : 0,
            'icon' => 'folder-kanban',
            'target' => $canOpen ? array('mode'=>'project','page'=>'projects','project_id'=>$id,'params'=>array()) : array(),
        );
    }

    private function normalizeWorkRow(array $context, array $row, array $project, array $projectTeamIds, array $dependencyState, ?array $parent): array
    {
        $id = (int) ($row['id'] ?? 0); $projectId = (int) ($row['project_id'] ?? 0);
        $start = $this->dateOnly($row['start_date'] ?? ''); $end = $this->dateOnly($row['due_date'] ?? '');
        $terminal = !empty($row['terminal']);
        $teamIds = $projectTeamIds; $assignedTeamId = (int) ($row['assigned_team_id'] ?? 0); if ($assignedTeamId > 0) $teamIds[] = $assignedTeamId; $teamIds = array_values(array_unique(array_map('intval', $teamIds)));
        $normalized = array(
            'row_key'=>'work_item:'.$id,'entity_type'=>'work_item','entity_id'=>$id,'project_id'=>$projectId,
            'parent_row_key'=>(int)($row['parent_id']??0)>0?'work_item:'.(int)$row['parent_id']:'project:'.$projectId,
            'depth'=>1,'is_group'=>0,'reference'=>(string)($row['item_code']??''),'title'=>(string)($row['title']??''),'subtype'=>(string)($row['work_type']??''),
            'status'=>(string)($row['status']??''),'priority'=>(string)($row['priority']??''),'health'=>'','owner_user_id'=>(int)($row['owner_user_id']??0),'owner_name'=>(string)($row['owner_name']??''),
            'team_ids'=>$teamIds,'assigned_team_id'=>$assignedTeamId,'assigned_team_name'=>(string)($row['assigned_team_name']??''),
            'start_date'=>$start,'end_date'=>$end,'progress'=>$terminal?100:0,'terminal'=>$terminal?1:0,
            'blocked'=>!empty($dependencyState['active_blocker_count'])?1:0,'active_blocker_count'=>(int)($dependencyState['active_blocker_count']??0),
            'overdue'=>$this->isOverdue($end,$terminal)?1:0,'unscheduled'=>$start===''&&$end===''?1:0,'icon'=>'list-checks',
            'target'=>array('mode'=>'shell','page'=>'work-items','project_id'=>$projectId,'params'=>array('pm_work_item_id'=>$id)),
        );
        $normalized['warnings'] = $this->rowScheduleWarnings($normalized, $project, $parent, $context);
        foreach (($dependencyState['schedule_conflicts'] ?? array()) as $conflict) {
            $normalized['warnings'][] = array(
                'code' => 'dependency_schedule_conflict',
                'severity' => 'warning',
                'message' => 'Dependency ' . (string) ($conflict['predecessor_code'] ?? 'Work Item') . ' is due ' . (string) ($conflict['predecessor_due'] ?? '') . ' after this item starts ' . (string) ($conflict['successor_start'] ?? '') . '.',
            );
        }
        return $normalized;
    }

    private function normalizeMilestoneRow(array $context, array $row, array $project, array $teamIds): array
    {
        $id=(int)($row['id']??0);$pid=(int)($row['project_id']??0);$terminal=$this->isTerminal($context,'milestone',$pid,(string)($row['status']??''));
        $normalized=array('row_key'=>'milestone:'.$id,'entity_type'=>'milestone','entity_id'=>$id,'project_id'=>$pid,'parent_row_key'=>'project:'.$pid,'depth'=>1,'is_group'=>0,'reference'=>'MS-'.$id,'title'=>(string)($row['title']??''),'subtype'=>'Milestone','status'=>(string)($row['status']??''),'priority'=>'','health'=>(string)($row['health']??''),'owner_user_id'=>(int)($row['owner_user_id']??0),'owner_name'=>(string)($row['owner_name']??''),'team_ids'=>$teamIds,'start_date'=>$this->dateOnly($row['start_date']??''),'end_date'=>$this->dateOnly($row['due_date']??''),'progress'=>max(0,min(100,(int)($row['progress']??0))),'terminal'=>$terminal?1:0,'blocked'=>strtolower((string)($row['health']??''))==='blocked'?1:0,'active_blocker_count'=>0,'overdue'=>$this->isOverdue($row['due_date']??'',$terminal)?1:0,'unscheduled'=>empty($row['start_date'])&&empty($row['due_date'])?1:0,'icon'=>'flag','target'=>array('mode'=>'shell','page'=>'milestones','project_id'=>$pid,'params'=>array('pm_milestone_id'=>$id)));
        $normalized['warnings']=$this->rowScheduleWarnings($normalized,$project,null,$context);return $normalized;
    }

    private function normalizeSprintRow(array $context, array $row, array $project, array $teamIds): array
    {
        $id=(int)($row['id']??0);$pid=(int)($row['project_id']??0);$terminal=$this->isTerminal($context,'sprint',$pid,(string)($row['status']??''));
        $normalized=array('row_key'=>'sprint:'.$id,'entity_type'=>'sprint','entity_id'=>$id,'project_id'=>$pid,'parent_row_key'=>'project:'.$pid,'depth'=>1,'is_group'=>0,'reference'=>(string)($row['sprint_code']??''),'title'=>(string)($row['sprint_name']??''),'subtype'=>'Sprint','status'=>(string)($row['status']??''),'priority'=>'','health'=>'','owner_user_id'=>0,'owner_name'=>'','team_ids'=>$teamIds,'start_date'=>$this->dateOnly($row['start_date']??''),'end_date'=>$this->dateOnly($row['end_date']??''),'progress'=>$terminal?100:0,'terminal'=>$terminal?1:0,'blocked'=>0,'active_blocker_count'=>0,'overdue'=>$this->isOverdue($row['end_date']??'',$terminal)?1:0,'unscheduled'=>empty($row['start_date'])&&empty($row['end_date'])?1:0,'icon'=>'timer-reset','target'=>array('mode'=>'project','page'=>'projects','project_id'=>$pid,'params'=>array('pm_project_panel'=>'agile','pm_sprint_id'=>$id)));
        $normalized['warnings']=$this->rowScheduleWarnings($normalized,$project,null,$context);return $normalized;
    }

    private function normalizeReleaseRow(array $context, array $row, array $project, array $teamIds): array
    {
        $id=(int)($row['id']??0);$pid=(int)($row['project_id']??0);$terminal=$this->isTerminal($context,'release',$pid,(string)($row['status']??''));$date=$this->dateOnly($row['target_date']??'');if($date===''&&!empty($row['released_at']))$date=substr((string)$row['released_at'],0,10);
        $normalized=array('row_key'=>'release:'.$id,'entity_type'=>'release','entity_id'=>$id,'project_id'=>$pid,'parent_row_key'=>'project:'.$pid,'depth'=>1,'is_group'=>0,'reference'=>(string)($row['release_code']??''),'title'=>(string)($row['release_name']??''),'subtype'=>trim((string)($row['version_label']??''))!==''?'Release '.(string)$row['version_label']:'Release','status'=>(string)($row['status']??''),'priority'=>'','health'=>'','owner_user_id'=>0,'owner_name'=>'','team_ids'=>$teamIds,'start_date'=>'','end_date'=>$date,'progress'=>$terminal?100:0,'terminal'=>$terminal?1:0,'blocked'=>0,'active_blocker_count'=>0,'overdue'=>$this->isOverdue($date,$terminal)?1:0,'unscheduled'=>$date===''?1:0,'icon'=>'package-check','target'=>array('mode'=>'project','page'=>'projects','project_id'=>$pid,'params'=>array('pm_project_panel'=>'agile','pm_release_id'=>$id)));
        $normalized['warnings']=$this->rowScheduleWarnings($normalized,$project,null,$context);return $normalized;
    }

    private function parentWorkMap(int $brandId, array $workRows, array $workMap): array
    {
        $ids=array();
        foreach($workRows as $row){$id=(int)($row['parent_id']??0);if($id>0&&!isset($workMap[$id]))$ids[$id]=$id;}
        if(empty($ids))return array();
        $values=array_values($ids);
        $rows=$this->fetchAll('SELECT id,project_id,start_date,due_date,status FROM '.$this->tableName('work_items').' WHERE brand_id=? AND deleted_at IS NULL AND id IN ('.$this->placeholders($values).')',array_merge(array($brandId),$values));
        $out=array();foreach($rows as $row){$id=(int)($row['id']??0);if($id>0)$out[$id]=$row;}return $out;
    }

    private function dependencyEdges(array $context, int $brandId, array $workMap): array
    {
        if (empty($workMap) || !$this->tableExists($this->tableName('work_item_relationships'))) return array();
        $ids=array_keys($workMap);$ph=$this->placeholders($ids);
        $rows=$this->fetchAll(
            "SELECT r.id,r.project_id,r.source_work_item_id,r.target_work_item_id,r.relationship_type,s.status AS source_status,t.status AS target_status " .
            "FROM ".$this->tableName('work_item_relationships')." r " .
            "INNER JOIN ".$this->tableName('work_items')." s ON s.brand_id=r.brand_id AND s.project_id=r.project_id AND s.id=r.source_work_item_id AND s.deleted_at IS NULL " .
            "INNER JOIN ".$this->tableName('work_items')." t ON t.brand_id=r.brand_id AND t.project_id=r.project_id AND t.id=r.target_work_item_id AND t.deleted_at IS NULL " .
            "WHERE r.brand_id=? AND r.relationship_type IN ('blocks','depends_on') AND (r.source_work_item_id IN (".$ph.") OR r.target_work_item_id IN (".$ph.")) ORDER BY r.id ASC",
            array_merge(array($brandId),$ids,$ids)
        );
        $out=array();
        foreach($rows as $row){
            $type=(string)($row['relationship_type']??'');$source=(int)($row['source_work_item_id']??0);$target=(int)($row['target_work_item_id']??0);$projectId=(int)($row['project_id']??0);
            $pre=$type==='depends_on'?$target:$source;$successor=$type==='depends_on'?$source:$target;
            $preStatus=$type==='depends_on'?(string)($row['target_status']??''):(string)($row['source_status']??'');
            if($pre<=0||$successor<=0)continue;
            $out[]=array('id'=>(int)($row['id']??0),'project_id'=>$projectId,'relationship_type'=>$type,'predecessor_id'=>$pre,'successor_id'=>$successor,'active'=>$this->isTerminal($context,'work_item',$projectId,$preStatus)?0:1);
        }
        return $out;
    }

    private function dependencyState(array $context, array $dependencies, array $workMap): array
    {
        $state=array();foreach($dependencies as $edge){$sid=(int)($edge['successor_id']??0);$pid=(int)($edge['predecessor_id']??0);if($sid<=0)continue;if(!isset($state[$sid]))$state[$sid]=array('active_blocker_count'=>0);if(!empty($edge['active']))$state[$sid]['active_blocker_count']++;
            if(isset($workMap[$pid],$workMap[$sid])){$pred=$workMap[$pid];$succ=$workMap[$sid];$predDue=$this->dateOnly($pred['due_date']??'');$succStart=$this->dateOnly($succ['start_date']??'');if($predDue!==''&&$succStart!==''&&$predDue>$succStart&&!empty($edge['active'])){$state[$sid]['schedule_conflicts'][]=array('predecessor_id'=>$pid,'predecessor_code'=>(string)($pred['item_code']??''),'predecessor_title'=>(string)($pred['title']??''),'predecessor_due'=>$predDue,'successor_start'=>$succStart);}}
        }return $state;
    }

    private function rowScheduleWarnings(array $row, ?array $project, ?array $parentWork, array $context): array
    {
        $warnings=array();$start=(string)($row['start_date']??'');$end=(string)($row['end_date']??'');
        if($start!==''&&$end!==''&&$end<$start)$warnings[]=array('code'=>'invalid_date_order','severity'=>'error','message'=>'End/due date is earlier than the start date.');
        if(!empty($row['unscheduled'])&&($row['entity_type']??'')==='work_item')$warnings[]=array('code'=>'unscheduled_work','severity'=>'info','message'=>'Work item has no Start Date or Due Date.');
        if($project){$ps=$this->dateOnly($project['start_date']??'');$pe=$this->dateOnly($project['due_date']??'');if($ps!==''&&$start!==''&&$start<$ps)$warnings[]=array('code'=>'before_project_start','severity'=>'warning','message'=>'Scheduled start is before the Project start date.');if($pe!==''&&$end!==''&&$end>$pe)$warnings[]=array('code'=>'after_project_due','severity'=>'warning','message'=>'Scheduled end/due date is after the Project due date.');}
        if($parentWork){$ps=$this->dateOnly($parentWork['start_date']??'');$pe=$this->dateOnly($parentWork['due_date']??'');if($ps!==''&&$start!==''&&$start<$ps)$warnings[]=array('code'=>'before_parent_start','severity'=>'warning','message'=>'Child Work Item starts before its parent Work Item.');if($pe!==''&&$end!==''&&$end>$pe)$warnings[]=array('code'=>'after_parent_due','severity'=>'warning','message'=>'Child Work Item ends after its parent Work Item.');}
        if(!empty($row['blocked']))$warnings[]=array('code'=>'active_dependency_blocker','severity'=>'warning','message'=>(int)($row['active_blocker_count']??0).' active dependency blocker(s) remain open.');
        return $warnings;
    }

    private function orderProjectChildren(array $children): array
    {
        $work=array();$others=array();foreach($children as $row){if(($row['entity_type']??'')==='work_item')$work[(int)$row['entity_id']]=$row;else$others[]=$row;}
        $ordered=array();$visited=array();$visit=function($id,$depth) use (&$visit,&$ordered,&$visited,$work){$id=(int)$id;if($id<=0||isset($visited[$id])||!isset($work[$id]))return;$visited[$id]=true;$row=$work[$id];$row['depth']=max(1,min(8,$depth));$ordered[]=$row;foreach($work as $cid=>$child){if((int)($child['parent_row_key']?substr((string)$child['parent_row_key'],10):0)===$id)$visit($cid,$depth+1);}};
        foreach($work as $id=>$row){$parentKey=(string)($row['parent_row_key']??'');$parentId=strpos($parentKey,'work_item:')===0?(int)substr($parentKey,10):0;if($parentId<=0||!isset($work[$parentId]))$visit($id,1);}foreach($work as $id=>$row)$visit($id,1);
        $order=array('milestone'=>1,'sprint'=>2,'release'=>3);usort($others,static function(array $a,array $b) use($order):int{$oa=$order[$a['entity_type']??'']??9;$ob=$order[$b['entity_type']??'']??9;if($oa!==$ob)return $oa<=>$ob;$da=(string)($a['start_date']??$a['end_date']??'9999-12-31');$db=(string)($b['start_date']??$b['end_date']??'9999-12-31');return strcmp($da,$db);});return array_merge($ordered,$others);
    }

    private function rowMatchesFilters(array $row, array $filters, bool $projectRow = false): bool
    {
        $owner=(int)($filters['owner_user_id']??0);if($owner>0&&(int)($row['owner_user_id']??0)!==$owner)return false;
        $team=(int)($filters['team_id']??0);if($team>0&&!in_array($team,$row['team_ids']??array(),true))return false;
        $status=(string)($filters['status']??'');if($status!==''&&strtolower(trim((string)($row['status']??'')))!==$status)return false;
        $priority=(string)($filters['priority']??'');if($priority!==''&&strtolower(trim((string)($row['priority']??'')))!==$priority)return false;
        $q=(string)($filters['q']??'');if($q!==''&&strpos(strtolower((string)($row['reference']??'').' '.(string)($row['title']??'').' '.(string)($row['owner_name']??'').' '.(string)($row['subtype']??'')),$q)===false)return false;
        return true;
    }

    private function rowOverlapsRange(array $row, array $range): bool
    {
        $start=(string)($row['start_date']??'');$end=(string)($row['end_date']??'');if($start===''&&$end==='')return false;if($start==='')$start=$end;if($end==='')$end=$start;return $start<=$range['end']&&$end>=$range['start'];
    }

    private function summary(array $rows, array $warnings, array $dependencies, int $hiddenDependencies): array
    {
        $scheduled=0;$unscheduled=0;$blocked=0;$overdue=0;$work=0;foreach($rows as $row){if(!empty($row['is_group']))continue;if(($row['entity_type']??'')==='work_item')$work++;if(!empty($row['unscheduled']))$unscheduled++;else$scheduled++;if(!empty($row['blocked']))$blocked++;if(!empty($row['overdue']))$overdue++;}
        return array('row_count'=>count($rows),'work_item_count'=>$work,'scheduled_count'=>$scheduled,'unscheduled_count'=>$unscheduled,'blocked_count'=>$blocked,'overdue_count'=>$overdue,'warning_count'=>count($warnings),'dependency_count'=>count($dependencies),'hidden_dependency_count'=>$hiddenDependencies);
    }

    private function availableEntityKeys(array $context): array
    {
        $out=array();foreach($this->entityMeta as $key=>$meta){if($this->hasAnyPermission($context,array((string)$meta['module_permission'])))$out[]=$key;}return $out;
    }

    private function readableProjectIds(array $context, int $brandId): array
    {
        $permissions=is_array($context['permissions']??null)?$context['permissions']:array();$portfolio=false;foreach(array('*','project_management.admin','project_management.projects.manage','project_management.settings.manage','project_management.dashboard.portfolio') as $permission){if(in_array($permission,$permissions,true)){$portfolio=true;break;}}
        // Planning surfaces exclude archived projects; history stays readable elsewhere.
        $notArchived=" AND LOWER(TRIM(COALESCE(p.status,''))) <> 'archived'";
        if($portfolio){$rows=$this->fetchAll('SELECT id FROM '.$this->tableName('projects')." p WHERE p.brand_id=? AND p.deleted_at IS NULL".$notArchived.' ORDER BY p.id ASC',array($brandId));}
        else{$userId=(int)($context['external_user_id']??0);$displayName=strtolower(trim((string)($context['display_name']??'')));if($userId<=0&&$displayName==='')return array();if($userId>0){$rows=$this->fetchAll('SELECT DISTINCT p.id FROM '.$this->tableName('projects').' p LEFT JOIN '.$this->tableName('project_members')." pm ON pm.brand_id=p.brand_id AND pm.project_id=p.id AND pm.status='active' WHERE p.brand_id=? AND p.deleted_at IS NULL".$notArchived." AND (pm.user_id=? OR p.owner_user_id=?) ORDER BY p.id ASC",array($brandId,$userId,$userId));}else{$rows=$this->fetchAll('SELECT DISTINCT p.id FROM '.$this->tableName('projects').' p LEFT JOIN '.$this->tableName('project_members')." pm ON pm.brand_id=p.brand_id AND pm.project_id=p.id AND pm.status='active' WHERE p.brand_id=? AND p.deleted_at IS NULL".$notArchived." AND (LOWER(pm.display_name)=? OR LOWER(p.owner_name)=?) ORDER BY p.id ASC",array($brandId,$displayName,$displayName));}}
        $ids=array();foreach($rows as $row){$id=(int)($row['id']??0);if($id>0)$ids[$id]=$id;}return array_values($ids);
    }

    private function projectIdsForType(array $context, array $projectIds, string $type): array
    {
        if(empty($projectIds)||!isset($this->entityMeta[$type]))return array();$permission=(string)$this->entityMeta[$type]['project_permission'];if($permission==='')return $projectIds;$key=$type.':'.implode(',',array_map('intval',$projectIds));if(isset($this->projectPermissionCache[$key]))return $this->projectPermissionCache[$key];$allowed=array();$model=$this->projectAccess();foreach($projectIds as $id){$id=(int)$id;if($id>0&&$model->canProject($context,$id,$permission))$allowed[]=$id;}$this->projectPermissionCache[$key]=$allowed;return $allowed;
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
        if(empty($projectIds))return array();$rows=$this->fetchAll("SELECT DISTINCT user_id,display_name,email FROM ".$this->tableName('project_members')." WHERE brand_id=? AND project_id IN (".$this->placeholders($projectIds).") AND status='active' AND user_id IS NOT NULL ORDER BY display_name ASC",array_merge(array($brandId),$projectIds));$out=array();foreach($rows as $r){$id=(int)($r['user_id']??0);if($id>0)$out[$id]=array('id'=>$id,'name'=>(string)($r['display_name']??''),'email'=>(string)($r['email']??''));}return $out;
    }

    private function teamLookup(int $brandId,array $projectIds):array
    {
        if(empty($projectIds))return array();$rows=$this->fetchAll("SELECT DISTINCT t.id,t.team_code,t.team_name FROM ".$this->tableName('project_teams')." pt INNER JOIN ".$this->tableName('teams')." t ON t.id=pt.team_id AND t.brand_id=pt.brand_id AND t.status='active' WHERE pt.brand_id=? AND pt.project_id IN (".$this->placeholders($projectIds).") AND pt.status='active' ORDER BY t.team_name ASC",array_merge(array($brandId),$projectIds));$out=array();foreach($rows as $r){$id=(int)($r['id']??0);if($id>0)$out[$id]=array('id'=>$id,'code'=>(string)($r['team_code']??''),'name'=>(string)($r['team_name']??''));}return $out;
    }

    private function optionValues(array $rows,string $key):array
    {
        $out=array();foreach($rows as $row){$value=trim((string)($row[$key]??''));if($value!=='')$out[strtolower($value)]=$value;}natcasesort($out);return array_values($out);
    }

    private function isTerminal(array $context,string $type,int $projectId,string $status):bool
    {
        $status=strtolower(trim($status));if($status==='')return false;if($type==='work_item'&&$projectId>0){try{return $this->projectAccess()->isTerminalWorkStatusForProject($context,$projectId,$status);}catch(\Throwable $e){}}
        $map=array('project'=>array('completed','complete','closed','cancelled','canceled','archived'),'milestone'=>array('completed','complete','closed','cancelled','canceled'),'sprint'=>array('completed','complete','closed','cancelled','canceled'),'release'=>array('released','completed','complete','closed','cancelled','canceled'));return in_array($status,$map[$type]??array('done','completed','closed','cancelled','canceled'),true);
    }

    private function isOverdue($date,bool $terminal):bool
    {
        $date=$this->dateOnly($date);return !$terminal&&$date!==''&&$date<date('Y-m-d');
    }

    private function normalizeRange($start,$end):array
    {
        $start=$this->dateOnly($start);$end=$this->dateOnly($end);if($start===''||$end===''){$start=date('Y-m-d',strtotime('-30 days'));$end=date('Y-m-d',strtotime('+120 days'));}if($end<$start){$tmp=$start;$start=$end;$end=$tmp;}$s=strtotime($start);$e=strtotime($end);if($s===false||$e===false)throw new RuntimeException('Timeline date range is invalid.');$days=(int)floor(($e-$s)/86400)+1;if($days>1100)throw new RuntimeException('Timeline date range cannot exceed 1,100 days.');return array('start'=>$start,'end'=>$end,'days'=>$days);
    }

    private function dateOnly($value):string
    {
        $value=trim((string)$value);if($value==='')return '';if(strlen($value)>10)$value=substr($value,0,10);if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value))return '';$p=explode('-',$value);return checkdate((int)$p[1],(int)$p[2],(int)$p[0])?$value:'';
    }

    private function csvValues($value):array
    {
        $values=is_array($value)?$value:explode(',',(string)$value);$out=array();foreach($values as $item){$item=strtolower(trim(str_replace('-','_',(string)$item)));if($item!==''&&isset($this->entityMeta[$item]))$out[$item]=$item;}return array_values($out);
    }

    private function hasAnyPermission(array $context,array $keys):bool
    {
        $access=strtolower(trim((string)($context['access_level']??'')));if(in_array($access,array('owner','admin','administrator','full'),true))return true;$permissions=is_array($context['permissions']??null)?$context['permissions']:array();if(in_array('*',$permissions,true)||in_array('project_management.admin',$permissions,true))return true;foreach($keys as $key){if(in_array($key,$permissions,true))return true;}return false;
    }

    private function projectAccess(): ProjectManagementModel
    {
        if($this->projectAccessModel instanceof ProjectManagementModel)return $this->projectAccessModel;$this->projectAccessModel=new ProjectManagementModel();return $this->projectAccessModel;
    }

    private function placeholders(array $values):string{return implode(',',array_fill(0,count($values),'?'));}
    private function brandId(array $context):int{$id=(int)($context['brand_id']??0);if($id<=0)throw new RuntimeException('PMS brand context is unavailable.');return $id;}
}
