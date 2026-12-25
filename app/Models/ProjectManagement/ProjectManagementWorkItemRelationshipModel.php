<?php

namespace App\Models\ProjectManagement;

use RuntimeException;

/**
 * Phase 14F work-item dependency / relationship domain model.
 *
 * Non-hierarchy relationships are stored in pm_work_item_relationships.
 * Parent/child remains sourced from pm_work_items.parent_id so PMS keeps one
 * hierarchy source of truth and does not duplicate the existing work tree.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementWorkItemRelationshipModel extends ProjectManagementBaseModel
{
    /** @var ProjectManagementModel|null */
    private $projectModel = null;

    private $storedTypes = array('blocks', 'depends_on', 'related', 'duplicate_of');
    private $inputTypes = array('blocks', 'blocked_by', 'depends_on', 'related', 'duplicate_of');

    public function getWorkItemRelationships(array $context, int $workItemId, bool $includeCandidates = true): array
    {
        $this->ensureSchemaReady();
        $item = $this->requireVisibleWorkItem($context, $workItemId);
        $brandId = $this->contextBrandId($context);
        $projectId = (int) ($item['project_id'] ?? 0);

        $rows = $this->fetchAll(
            'SELECT r.*,
'
            . '       s.item_code AS source_code, s.title AS source_title, s.work_type AS source_type, s.status AS source_status, s.priority AS source_priority, s.owner_name AS source_owner,
'
            . '       t.item_code AS target_code, t.title AS target_title, t.work_type AS target_type, t.status AS target_status, t.priority AS target_priority, t.owner_name AS target_owner
'
            . 'FROM ' . $this->tableName('work_item_relationships') . ' r
'
            . 'INNER JOIN ' . $this->tableName('work_items') . ' s ON s.brand_id=r.brand_id AND s.project_id=r.project_id AND s.id=r.source_work_item_id AND s.deleted_at IS NULL
'
            . 'INNER JOIN ' . $this->tableName('work_items') . ' t ON t.brand_id=r.brand_id AND t.project_id=r.project_id AND t.id=r.target_work_item_id AND t.deleted_at IS NULL
'
            . 'WHERE r.brand_id=? AND r.project_id=? AND (r.source_work_item_id=? OR r.target_work_item_id=?)
'
            . 'ORDER BY r.created_at ASC, r.id ASC',
            array($brandId, $projectId, $workItemId, $workItemId)
        );

        $relationships = array();
        foreach ($rows as $row) {
            $relationships[] = $this->normalizeRelationshipForItem($context, $row, $workItemId);
        }

        $parent = array();
        $parentId = (int) ($item['parent_id'] ?? 0);
        if ($parentId > 0) {
            $parent = $this->fetchWorkItem($brandId, $parentId, $projectId);
        }
        $children = $this->fetchAll(
            'SELECT id,brand_id,project_id,parent_id,item_code,title,work_type,status,priority,owner_user_id,owner_name,assigned_team_id,assigned_team_name,due_date
'
            . 'FROM ' . $this->tableName('work_items') . '
'
            . 'WHERE brand_id=? AND project_id=? AND parent_id=? AND deleted_at IS NULL ORDER BY due_date IS NULL ASC,due_date ASC,id ASC LIMIT 200',
            array($brandId, $projectId, $workItemId)
        );

        $blockers = $this->getCompletionBlockers($context, $workItemId, false);
        $canManage = $this->canManageWorkItem($context, $item);
        $candidates = array();
        if ($includeCandidates && $canManage && !$this->isTerminal($context, $item)) {
            $candidateRows = $this->fetchAll(
                'SELECT id,brand_id,project_id,parent_id,item_code,title,work_type,status,priority,owner_user_id,owner_name,assigned_team_id,assigned_team_name,due_date
'
                . 'FROM ' . $this->tableName('work_items') . '
'
                . 'WHERE brand_id=? AND project_id=? AND id<>? AND deleted_at IS NULL ORDER BY updated_at DESC,created_at DESC,id DESC LIMIT 300',
                array($brandId, $projectId, $workItemId)
            );
            foreach ($candidateRows as $candidate) {
                // update_assigned users may only manage a relationship when they are
                // assigned to both ends. Do not offer targets the backend will reject.
                if (!$this->canManagePair($context, $item, $candidate)) {
                    continue;
                }
                $candidates[] = $this->normalizeWorkItem($candidate);
            }
        }

        return array(
            'relationships' => $relationships,
            'parent' => !empty($parent) ? $this->normalizeWorkItem($parent) : array(),
            'children' => array_map(array($this, 'normalizeWorkItem'), $children),
            'relationship_summary' => $this->relationshipSummary($relationships, $parent, $children, $blockers),
            'completion_blockers' => $blockers,
            'relationship_candidates' => $candidates,
            'can_manage_relationships' => $canManage ? 1 : 0,
        );
    }

    public function createRelationship(array $context, int $workItemId, array $input): array
    {
        $this->ensureSchemaReady();
        $brandId = $this->contextBrandId($context);
        $source = $this->requireVisibleWorkItem($context, $workItemId);
        $projectId = (int) ($source['project_id'] ?? 0);
        $targetId = $this->safeInt($input['target_work_item_id'] ?? ($input['target_id'] ?? 0), 0);
        $type = strtolower(trim((string) ($input['relationship_type'] ?? ($input['type'] ?? ''))));

        if ($targetId <= 0) {
            return $this->failResult('Target work item is required.');
        }
        if (!in_array($type, $this->inputTypes, true)) {
            return $this->failResult('Relationship type must be Blocks, Blocked by, Depends on, Related to or Duplicate of.');
        }
        if ($targetId === $workItemId) {
            return $this->failResult('A work item cannot be related to itself.');
        }

        $target = $this->fetchWorkItem($brandId, $targetId, $projectId);
        if (empty($target)) {
            return $this->failResult('Target work item must belong to the same project.');
        }
        if (!$this->canManagePair($context, $source, $target)) {
            return $this->failResult('You do not have permission to manage relationships between these work items.');
        }
        if ($this->isTerminal($context, $source)) {
            return $this->failResult('Terminal work is locked. Reopen the work item before adding relationships.');
        }

        $storageType = $type === 'blocked_by' ? 'blocks' : $type;
        $storageSourceId = $type === 'blocked_by' ? $targetId : $workItemId;
        $storageTargetId = $type === 'blocked_by' ? $workItemId : $targetId;
        if ($storageType === 'related' && $storageSourceId > $storageTargetId) {
            $tmp = $storageSourceId;
            $storageSourceId = $storageTargetId;
            $storageTargetId = $tmp;
        }

        $existing = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('work_item_relationships') . ' WHERE brand_id=? AND project_id=? AND source_work_item_id=? AND target_work_item_id=? AND relationship_type=?',
            array($brandId, $projectId, $storageSourceId, $storageTargetId, $storageType),
            0
        );
        if ($existing > 0) {
            return $this->failResult('This work-item relationship already exists.');
        }

        if ($storageType === 'duplicate_of') {
            $duplicateTargetCount = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('work_item_relationships') . ' WHERE brand_id=? AND project_id=? AND source_work_item_id=? AND relationship_type=\'duplicate_of\'',
                array($brandId, $projectId, $workItemId),
                0
            );
            if ($duplicateTargetCount > 0) {
                return $this->failResult('This work item is already marked as a duplicate of another work item. Remove that relationship first.');
            }
            $reverseDuplicate = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('work_item_relationships') . ' WHERE brand_id=? AND project_id=? AND source_work_item_id=? AND target_work_item_id=? AND relationship_type=\'duplicate_of\'',
                array($brandId, $projectId, $targetId, $workItemId),
                0
            );
            if ($reverseDuplicate > 0) {
                return $this->failResult('These two work items already have the opposite duplicate relationship.');
            }
        }

        if (in_array($type, array('blocks', 'blocked_by', 'depends_on'), true)) {
            $edgeFrom = $type === 'blocks' ? $workItemId : $targetId;
            $edgeTo = $type === 'blocks' ? $targetId : $workItemId;
            if ($this->dependencyEdgeExists($brandId, $projectId, $edgeFrom, $edgeTo)) {
                return $this->failResult('An equivalent dependency relationship already exists.');
            }
            if ($this->dependencyPathExists($brandId, $projectId, $edgeTo, $edgeFrom)) {
                return $this->failResult('This dependency would create a circular blocking chain.');
            }
        }

        $this->beginTransaction();
        try {
            $id = $this->insertRow($this->tableName('work_item_relationships'), array(
                'brand_id' => $brandId,
                'project_id' => $projectId,
                'source_work_item_id' => $storageSourceId,
                'target_work_item_id' => $storageTargetId,
                'relationship_type' => $storageType,
                'created_by_id' => $this->contextUserId($context) ?: null,
                'created_by_name' => $this->contextDisplayName($context),
                'created_at' => $this->now(),
            ));
            if ($id <= 0) {
                throw new RuntimeException('Unable to save work-item relationship.');
            }

            $label = $this->relationshipActionLabel($type);
            $this->recordActivity($context, $projectId, $workItemId, 'work_item_relationship_added', $label . ' ' . (string) ($target['item_code'] ?? 'work item') . ' · ' . (string) ($target['title'] ?? ''), array('relationship_id'=>$id,'relationship_type'=>$type,'stored_relationship_type'=>$storageType,'target_work_item_id'=>$targetId));
            $this->recordActivity($context, $projectId, $targetId, 'work_item_relationship_added', (string) ($source['item_code'] ?? 'Work item') . ' relationship added: ' . $label . '.', array('relationship_id'=>$id,'relationship_type'=>$type,'stored_relationship_type'=>$storageType,'source_work_item_id'=>$workItemId));
            $payload = $this->getWorkItemRelationships($context, $workItemId, true);
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            return $this->failResult($e->getMessage() !== '' ? $e->getMessage() : 'Unable to save work-item relationship.');
        }

        return $this->okResult($payload, 'Work-item relationship added.');
    }

    public function removeRelationship(array $context, int $workItemId, int $relationshipId): array
    {
        $this->ensureSchemaReady();
        $brandId = $this->contextBrandId($context);
        $current = $this->requireVisibleWorkItem($context, $workItemId);
        $row = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('work_item_relationships') . ' WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $relationshipId)
        );
        if (empty($row)) {
            return $this->failResult('Work-item relationship not found.');
        }
        $sourceId = (int) ($row['source_work_item_id'] ?? 0);
        $targetId = (int) ($row['target_work_item_id'] ?? 0);
        if ($workItemId !== $sourceId && $workItemId !== $targetId) {
            return $this->failResult('This relationship does not belong to the selected work item.');
        }
        $projectId = (int) ($row['project_id'] ?? 0);
        if ($projectId !== (int) ($current['project_id'] ?? 0)) {
            return $this->failResult('Relationship project scope is invalid.');
        }
        $source = $this->fetchWorkItem($brandId, $sourceId, $projectId);
        $target = $this->fetchWorkItem($brandId, $targetId, $projectId);
        if (empty($source) || empty($target)) {
            return $this->failResult('One of the related work items is no longer available.');
        }
        if (!$this->canManagePair($context, $source, $target)) {
            return $this->failResult('You do not have permission to remove this relationship.');
        }

        if (!$this->deleteRows($this->tableName('work_item_relationships'), array('brand_id'=>$brandId,'id'=>$relationshipId))) {
            return $this->failResult('Unable to remove work-item relationship.');
        }

        $type = (string) ($row['relationship_type'] ?? 'related');
        $other = $workItemId === $sourceId ? $target : $source;
        $this->recordActivity($context, $projectId, $workItemId, 'work_item_relationship_removed', 'Relationship removed with ' . (string) ($other['item_code'] ?? 'work item') . ' · ' . (string) ($other['title'] ?? ''), array('relationship_id'=>$relationshipId,'relationship_type'=>$type,'other_work_item_id'=>(int)($other['id']??0)));
        $this->recordActivity($context, $projectId, (int) ($other['id'] ?? 0), 'work_item_relationship_removed', 'Relationship removed with ' . (string) ($current['item_code'] ?? 'work item') . '.', array('relationship_id'=>$relationshipId,'relationship_type'=>$type,'other_work_item_id'=>$workItemId));

        return $this->okResult($this->getWorkItemRelationships($context, $workItemId, true), 'Work-item relationship removed.');
    }

    public function validateCompletion(array $context, int $workItemId): array
    {
        $this->ensureSchemaReady();
        $this->requireVisibleWorkItem($context, $workItemId);
        $blockers = $this->getCompletionBlockers($context, $workItemId, false);
        if (empty($blockers)) {
            return $this->okResult(array('completion_blockers'=>array()), 'No open dependency blockers.');
        }
        $labels = array();
        foreach (array_slice($blockers, 0, 4) as $blocker) {
            $labels[] = (string) ($blocker['code'] ?? 'WI') . ' · ' . (string) ($blocker['title'] ?? 'Work item');
        }
        $suffix = count($blockers) > 4 ? ' and ' . (count($blockers) - 4) . ' more' : '';
        return $this->failResult('This work item cannot be completed while dependency blockers remain open: ' . implode('; ', $labels) . $suffix . '.', array('completion_blockers'=>$blockers));
    }

    public function getCompletionBlockers(array $context, int $workItemId, bool $requireSchema = true): array
    {
        if ($requireSchema) {
            $this->ensureSchemaReady();
        } elseif (!$this->relationshipSchemaReady()) {
            return array();
        }
        $brandId = $this->contextBrandId($context);
        $item = $this->fetchWorkItem($brandId, $workItemId, 0);
        if (empty($item)) return array();
        $projectId = (int) ($item['project_id'] ?? 0);
        $blockers = array();
        $seen = array();

        $dependencyRows = $this->fetchAll(
            'SELECT r.relationship_type,r.source_work_item_id,r.target_work_item_id,
'
            . '       s.id AS source_id,s.item_code AS source_code,s.title AS source_title,s.status AS source_status,
'
            . '       t.id AS target_id,t.item_code AS target_code,t.title AS target_title,t.status AS target_status
'
            . 'FROM ' . $this->tableName('work_item_relationships') . ' r
'
            . 'INNER JOIN ' . $this->tableName('work_items') . ' s ON s.brand_id=r.brand_id AND s.project_id=r.project_id AND s.id=r.source_work_item_id AND s.deleted_at IS NULL
'
            . 'INNER JOIN ' . $this->tableName('work_items') . ' t ON t.brand_id=r.brand_id AND t.project_id=r.project_id AND t.id=r.target_work_item_id AND t.deleted_at IS NULL
'
            . "WHERE r.brand_id=? AND r.project_id=? AND r.relationship_type IN ('blocks','depends_on') AND (r.source_work_item_id=? OR r.target_work_item_id=?)",
            array($brandId, $projectId, $workItemId, $workItemId)
        );
        foreach ($dependencyRows as $row) {
            $type = (string) ($row['relationship_type'] ?? '');
            $sourceId = (int) ($row['source_id'] ?? 0);
            $targetId = (int) ($row['target_id'] ?? 0);
            $candidate = array();
            $reason = '';
            if ($type === 'blocks' && $targetId === $workItemId) {
                $candidate = array('id'=>$sourceId,'code'=>$row['source_code']??'','title'=>$row['source_title']??'','status'=>$row['source_status']??'');
                $reason = 'blocked_by';
            } elseif ($type === 'depends_on' && $sourceId === $workItemId) {
                $candidate = array('id'=>$targetId,'code'=>$row['target_code']??'','title'=>$row['target_title']??'','status'=>$row['target_status']??'');
                $reason = 'depends_on';
            }
            if (!empty($candidate) && !$this->projectService()->isTerminalWorkStatusForProject($context, $projectId, (string) ($candidate['status'] ?? ''))) {
                $key = 'dependency:' . (int) ($candidate['id'] ?? 0);
                if (!isset($seen[$key])) {
                    $candidate['reason'] = $reason;
                    $blockers[] = $candidate;
                    $seen[$key] = true;
                }
            }
        }

        $children = $this->fetchAll(
            'SELECT id,item_code,title,status FROM ' . $this->tableName('work_items') . ' WHERE brand_id=? AND project_id=? AND parent_id=? AND deleted_at IS NULL',
            array($brandId, $projectId, $workItemId)
        );
        foreach ($children as $child) {
            if (!$this->projectService()->isTerminalWorkStatusForProject($context, $projectId, (string) ($child['status'] ?? ''))) {
                $key = 'child:' . (int) ($child['id'] ?? 0);
                if (!isset($seen[$key])) {
                    $blockers[] = array('id'=>(int)$child['id'],'code'=>(string)($child['item_code']??''),'title'=>(string)($child['title']??''),'status'=>(string)($child['status']??''),'reason'=>'open_child');
                    $seen[$key] = true;
                }
            }
        }
        return $blockers;
    }

    public function enrichWorkItems(array $context, array $items): array
    {
        if (empty($items)) return array();
        foreach ($items as &$item) {
            $item['relationship_count'] = 0;
            $item['active_blocker_count'] = 0;
            $item['is_relationship_blocked'] = 0;
        }
        unset($item);
        if (!$this->relationshipSchemaReady()) return $items;

        $brandId = $this->contextBrandId($context);
        $ids = array_values(array_unique(array_filter(array_map(function ($item) { return (int) ($item['id'] ?? 0); }, $items))));
        if (empty($ids)) return $items;
        $map = array();
        foreach ($items as $index => $item) $map[(int)($item['id']??0)] = $index;
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge(array($brandId), $ids, $ids);
        $rows = $this->fetchAll(
            'SELECT r.relationship_type,r.source_work_item_id,r.target_work_item_id,r.project_id,
'
            . '       s.status AS source_status,t.status AS target_status
'
            . 'FROM ' . $this->tableName('work_item_relationships') . ' r
'
            . 'INNER JOIN ' . $this->tableName('work_items') . ' s ON s.brand_id=r.brand_id AND s.project_id=r.project_id AND s.id=r.source_work_item_id AND s.deleted_at IS NULL
'
            . 'INNER JOIN ' . $this->tableName('work_items') . ' t ON t.brand_id=r.brand_id AND t.project_id=r.project_id AND t.id=r.target_work_item_id AND t.deleted_at IS NULL
'
            . 'WHERE r.brand_id=? AND (r.source_work_item_id IN (' . $ph . ') OR r.target_work_item_id IN (' . $ph . '))',
            $params
        );
        $statusCache = array();
        foreach ($rows as $row) {
            $sourceId = (int) ($row['source_work_item_id'] ?? 0);
            $targetId = (int) ($row['target_work_item_id'] ?? 0);
            if (isset($map[$sourceId])) $items[$map[$sourceId]]['relationship_count']++;
            if (isset($map[$targetId])) $items[$map[$targetId]]['relationship_count']++;
            $type = (string) ($row['relationship_type'] ?? '');
            $projectId = (int) ($row['project_id'] ?? 0);
            if ($type === 'blocks' && isset($map[$targetId])) {
                if (!$this->terminalStatusCached($context, $projectId, (string)($row['source_status']??''), $statusCache)) $items[$map[$targetId]]['active_blocker_count']++;
            } elseif ($type === 'depends_on' && isset($map[$sourceId])) {
                if (!$this->terminalStatusCached($context, $projectId, (string)($row['target_status']??''), $statusCache)) $items[$map[$sourceId]]['active_blocker_count']++;
            }
        }

        $childParams = array_merge(array($brandId), $ids);
        $children = $this->fetchAll(
            'SELECT id,parent_id,project_id,status FROM ' . $this->tableName('work_items') . ' WHERE brand_id=? AND parent_id IN (' . $ph . ') AND deleted_at IS NULL',
            $childParams
        );
        foreach ($children as $child) {
            $parentId = (int) ($child['parent_id'] ?? 0);
            if (!isset($map[$parentId])) continue;
            $items[$map[$parentId]]['relationship_count']++;
            if (!$this->terminalStatusCached($context, (int)($child['project_id']??0), (string)($child['status']??''), $statusCache)) $items[$map[$parentId]]['active_blocker_count']++;
        }
        foreach ($items as &$item) {
            if ((int)($item['parent_id']??0) > 0) $item['relationship_count']++;
            $item['is_relationship_blocked'] = (int)($item['active_blocker_count']??0) > 0 ? 1 : 0;
        }
        unset($item);
        return $items;
    }

    public function countStoredRelationships(int $brandId, int $workItemId): int
    {
        if (!$this->relationshipSchemaReady()) return 0;
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('work_item_relationships') . ' WHERE brand_id=? AND (source_work_item_id=? OR target_work_item_id=?)',
            array($brandId, $workItemId, $workItemId),
            0
        );
    }

    private function normalizeRelationshipForItem(array $context, array $row, int $workItemId): array
    {
        $type = (string) ($row['relationship_type'] ?? 'related');
        $sourceId = (int) ($row['source_work_item_id'] ?? 0);
        $isSource = $sourceId === $workItemId;
        if ($type === 'blocks') $viewType = $isSource ? 'blocks' : 'blocked_by';
        elseif ($type === 'depends_on') $viewType = $isSource ? 'depends_on' : 'depended_on_by';
        elseif ($type === 'duplicate_of') $viewType = $isSource ? 'duplicate_of' : 'has_duplicate';
        else $viewType = 'related';

        $other = $isSource ? array(
            'id'=>$row['target_work_item_id']??0,'item_code'=>$row['target_code']??'','title'=>$row['target_title']??'','work_type'=>$row['target_type']??'','status'=>$row['target_status']??'','priority'=>$row['target_priority']??'','owner_name'=>$row['target_owner']??'','project_id'=>$row['project_id']??0
        ) : array(
            'id'=>$row['source_work_item_id']??0,'item_code'=>$row['source_code']??'','title'=>$row['source_title']??'','work_type'=>$row['source_type']??'','status'=>$row['source_status']??'','priority'=>$row['source_priority']??'','owner_name'=>$row['source_owner']??'','project_id'=>$row['project_id']??0
        );
        $source = $this->fetchWorkItem($this->contextBrandId($context), (int)($row['source_work_item_id']??0), (int)($row['project_id']??0));
        $target = $this->fetchWorkItem($this->contextBrandId($context), (int)($row['target_work_item_id']??0), (int)($row['project_id']??0));
        return array(
            'id'=>(int)($row['id']??0),
            'relationship_type'=>$viewType,
            'stored_relationship_type'=>$type,
            'direction'=>$isSource?'outgoing':'incoming',
            'work_item'=>$this->normalizeWorkItem($other),
            'created_by_id'=>(int)($row['created_by_id']??0),
            'created_by_name'=>(string)($row['created_by_name']??''),
            'created_at'=>$row['created_at']??null,
            'can_remove'=>!empty($source)&&!empty($target)&&$this->canManagePair($context,$source,$target)?1:0,
        );
    }

    private function relationshipSummary(array $relationships, array $parent, array $children, array $blockers): array
    {
        $summary = array('total'=>count($relationships)+(empty($parent)?0:1)+count($children),'blocks'=>0,'blocked_by'=>0,'depends_on'=>0,'depended_on_by'=>0,'related'=>0,'duplicate_of'=>0,'has_duplicate'=>0,'parent'=>empty($parent)?0:1,'children'=>count($children),'active_blockers'=>count($blockers));
        foreach ($relationships as $relationship) {
            $key = (string) ($relationship['relationship_type'] ?? '');
            if (array_key_exists($key, $summary)) $summary[$key]++;
        }
        return $summary;
    }

    private function dependencyEdgeExists(int $brandId, int $projectId, int $edgeFrom, int $edgeTo): bool
    {
        $rows = $this->fetchAll(
            "SELECT source_work_item_id,target_work_item_id,relationship_type FROM " . $this->tableName('work_item_relationships') . " WHERE brand_id=? AND project_id=? AND relationship_type IN ('blocks','depends_on')",
            array($brandId,$projectId)
        );
        foreach ($rows as $row) {
            $type=(string)($row['relationship_type']??'');
            $from=$type==='blocks'?(int)$row['source_work_item_id']:(int)$row['target_work_item_id'];
            $to=$type==='blocks'?(int)$row['target_work_item_id']:(int)$row['source_work_item_id'];
            if($from===$edgeFrom&&$to===$edgeTo)return true;
        }
        return false;
    }

    private function dependencyPathExists(int $brandId, int $projectId, int $startId, int $goalId): bool
    {
        if ($startId === $goalId) return true;
        $rows = $this->fetchAll(
            "SELECT source_work_item_id,target_work_item_id,relationship_type FROM " . $this->tableName('work_item_relationships') . " WHERE brand_id=? AND project_id=? AND relationship_type IN ('blocks','depends_on')",
            array($brandId,$projectId)
        );
        $graph=array();
        foreach($rows as $row){
            $type=(string)($row['relationship_type']??'');
            $from=$type==='blocks'?(int)$row['source_work_item_id']:(int)$row['target_work_item_id'];
            $to=$type==='blocks'?(int)$row['target_work_item_id']:(int)$row['source_work_item_id'];
            if($from>0&&$to>0){if(!isset($graph[$from]))$graph[$from]=array();$graph[$from][]=$to;}
        }
        $queue=array($startId);$seen=array();
        while(!empty($queue)){
            $node=array_shift($queue);if(isset($seen[$node]))continue;$seen[$node]=true;
            foreach($graph[$node]??array() as $next){if($next===$goalId)return true;if(!isset($seen[$next]))$queue[]=$next;}
        }
        return false;
    }

    private function canManagePair(array $context, array $source, array $target): bool
    {
        $projectId=(int)($source['project_id']??0);
        if($projectId<=0||$projectId!==(int)($target['project_id']??0))return false;
        if($this->projectService()->canProject($context,$projectId,'work_items.update_all'))return true;
        if(!$this->projectService()->canProject($context,$projectId,'work_items.update_assigned'))return false;
        return $this->isAssignedToCurrentUser($context,$source)&&$this->isAssignedToCurrentUser($context,$target);
    }

    private function canManageWorkItem(array $context, array $item): bool
    {
        $projectId=(int)($item['project_id']??0);
        if($projectId<=0)return false;
        if($this->projectService()->canProject($context,$projectId,'work_items.update_all'))return true;
        return $this->projectService()->canProject($context,$projectId,'work_items.update_assigned')&&$this->isAssignedToCurrentUser($context,$item);
    }

    private function isAssignedToCurrentUser(array $context, array $item): bool
    {
        $userId=$this->contextUserId($context);if($userId<=0)return false;
        if((int)($item['owner_user_id']??0)===$userId)return true;
        $teamId=(int)($item['assigned_team_id']??0);$projectId=(int)($item['project_id']??0);
        if($teamId<=0||$projectId<=0||!$this->tableExists($this->tableName('project_team_members')))return false;
        return (int)$this->scalar('SELECT COUNT(*) FROM '.$this->tableName('project_team_members')." WHERE brand_id=? AND project_id=? AND team_id=? AND user_id=? AND status='active'",array($this->contextBrandId($context),$projectId,$teamId,$userId),0)>0;
    }

    private function requireVisibleWorkItem(array $context, int $workItemId): array
    {
        $brandId=$this->contextBrandId($context);if($brandId<=0)throw new RuntimeException('PMS brand context is required.');
        $item=$this->fetchWorkItem($brandId,$workItemId,0);if(empty($item))throw new RuntimeException('Work item not found.');
        $projectId=(int)($item['project_id']??0);
        if(!$this->projectService()->canProject($context,$projectId,'work_items.view'))throw new RuntimeException('You do not have permission to view relationships for this project.');
        return $item;
    }

    private function fetchWorkItem(int $brandId, int $workItemId, int $projectId = 0): array
    {
        $sql='SELECT id,brand_id,project_id,parent_id,item_code,title,work_type,status,priority,owner_user_id,owner_name,assigned_team_id,assigned_team_name,due_date FROM '.$this->tableName('work_items').' WHERE brand_id=? AND id=? AND deleted_at IS NULL';
        $params=array($brandId,$workItemId);if($projectId>0){$sql.=' AND project_id=?';$params[]=$projectId;}$sql.=' LIMIT 1';
        return $this->fetchOne($sql,$params);
    }

    private function normalizeWorkItem(array $row): array
    {
        return array('id'=>(int)($row['id']??0),'brand_id'=>(int)($row['brand_id']??0),'project_id'=>(int)($row['project_id']??0),'parent_id'=>(int)($row['parent_id']??0),'item_code'=>(string)($row['item_code']??''),'code'=>(string)($row['item_code']??''),'title'=>(string)($row['title']??''),'work_type'=>(string)($row['work_type']??'Task'),'type'=>(string)($row['work_type']??'Task'),'status'=>(string)($row['status']??''),'priority'=>(string)($row['priority']??'Normal'),'owner_user_id'=>(int)($row['owner_user_id']??0),'owner_name'=>(string)($row['owner_name']??''),'owner'=>(string)($row['owner_name']??''),'assigned_team_id'=>(int)($row['assigned_team_id']??0),'assigned_team_name'=>(string)($row['assigned_team_name']??''),'due_date'=>$row['due_date']??null);
    }

    private function isTerminal(array $context, array $item): bool
    {
        return $this->projectService()->isTerminalWorkStatusForProject($context,(int)($item['project_id']??0),(string)($item['status']??''));
    }

    private function terminalStatusCached(array $context,int $projectId,string $status,array &$cache): bool
    {
        $key=$projectId.':'.strtolower(trim($status));if(!array_key_exists($key,$cache))$cache[$key]=$this->projectService()->isTerminalWorkStatusForProject($context,$projectId,$status);return !empty($cache[$key]);
    }

    private function recordActivity(array $context,int $projectId,int $workItemId,string $actionKey,string $message,array $metadata): void
    {
        if($workItemId<=0||!$this->tableExists($this->tableName('activity_logs')))return;
        // pm_activity_logs.message is varchar(260). Keep relationship titles from
        // turning a successful relationship write into an activity-log failure.
        $message = function_exists('mb_substr') ? mb_substr($message, 0, 255) : substr($message, 0, 255);
        $this->insertRow($this->tableName('activity_logs'),array('brand_id'=>$this->contextBrandId($context),'project_id'=>$projectId,'actor_user_id'=>$this->contextUserId($context)?:null,'actor_name'=>$this->contextDisplayName($context),'object_type'=>'work_item','object_id'=>$workItemId,'action_key'=>$actionKey,'message'=>$message,'metadata_json'=>$this->jsonEncode($metadata),'created_at'=>$this->now()));
    }

    private function relationshipActionLabel(string $type): string
    {
        $map=array('blocks'=>'Blocks','blocked_by'=>'Blocked by','depends_on'=>'Depends on','related'=>'Related to','duplicate_of'=>'Duplicate of');return $map[$type]??'Related to';
    }

    private function relationshipSchemaReady(): bool
    {
        $table=$this->tableName('work_item_relationships');if(!$this->tableExists($table))return false;
        foreach(array('id','brand_id','project_id','source_work_item_id','target_work_item_id','relationship_type','created_by_id','created_by_name','created_at') as $column){
            $count=(int)$this->scalar('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',array($table,$column),0);if($count<=0)return false;
        }
        return true;
    }

    private function ensureSchemaReady(): void
    {
        if(!$this->relationshipSchemaReady())throw new RuntimeException('Phase 14F work-item relationship schema is not ready. Run Databases/Patches/PMS_Phase14F_Work_Item_Relationships_Patch.sql against project_management_db.');
    }

    private function projectService(): ProjectManagementModel
    {
        if($this->projectModel instanceof ProjectManagementModel)return $this->projectModel;$this->projectModel=new ProjectManagementModel();return $this->projectModel;
    }

    private function contextBrandId(array $context): int { return (int)($context['brand_id']??0); }
    private function contextUserId(array $context): int { return (int)($context['external_user_id']??0); }
    private function contextDisplayName(array $context): string { $name=trim((string)($context['display_name']??'ERP User'));return $name!==''?$name:'ERP User'; }
    private function okResult(array $data,string $message): array { return array('success'=>true,'message'=>$message,'data'=>$data); }
    private function failResult(string $message,array $data=array()): array { return array('success'=>false,'message'=>$message,'data'=>$data); }
}
