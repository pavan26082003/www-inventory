<?php

namespace App\Models\HRMS\EmployeeRelationsV2;

use App\Models\HRMS\HRMSBaseModel;

/**
 * Employee Relations V2 aggregate persistence.
 *
 * V2 deliberately keeps the lifecycle small: open -> resolved -> closed.
 * Investigation, evidence, findings, decisions and follow-up are records inside
 * the case rather than workflow states.
 *
 * PHP 7.4 compatible.
 */
class EmployeeRelationsV2Model extends HRMSBaseModel
{
    private const ACTIVE_STATUSES = array('open', 'resolved', 'on_hold');
    private const ENTRY_TYPES = array('note', 'statement', 'interview', 'evidence', 'finding');
    private const ACTION_STATUSES = array('pending', 'in_progress', 'completed', 'skipped', 'blocked');
    private const RELATIONSHIPS = array('reporter', 'subject', 'affected', 'manager', 'witness', 'other');
    private const OUTCOMES = array(
        'no_action', 'warning', 'disciplinary_action', 'performance_action', 'mediation',
        'policy_clarification', 'transfer', 'exit_process', 'other'
    );

    public function listCases(int $brandId, int $actorId, string $scopeMode, array $filters = array()): array
    {
        $where = 'c.brand_id=?';
        $params = array($brandId);

        if (!in_array($scopeMode, array('full', 'operations'), true)) {
            $where .= ' AND c.case_owner_user_id=?';
            $params[] = $actorId;
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '' && in_array($status, array('open','resolved','closed','on_hold','cancelled'), true)) {
            $where .= ' AND c.status=?';
            $params[] = $status;
        }

        $priority = strtolower(trim((string) ($filters['priority'] ?? '')));
        if ($priority !== '') {
            $where .= ' AND c.priority=?';
            $params[] = $priority;
        }

        $category = trim((string) ($filters['category'] ?? ''));
        if ($category !== '') {
            $where .= ' AND c.category_code=?';
            $params[] = $category;
        }

        $query = trim((string) ($filters['q'] ?? $filters['search'] ?? ''));
        if ($query !== '') {
            $like = '%' . $query . '%';
            $where .= ' AND (c.case_number LIKE ? OR c.title LIKE ? OR subject.display_name LIKE ? OR affected.display_name LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $limit = $this->safeLimit($filters['limit'] ?? 100, 100, 250);
        return $this->fetchAll(
            "SELECT c.*,
                    reporter.display_name AS reporter_name,
                    subject.display_name AS subject_name,
                    affected.display_name AS affected_name,
                    owner.display_name AS owner_name,
                    subject.employee_code AS subject_employee_code,
                    d.department_name AS subject_department,
                    des.designation_name AS subject_designation,
                    COALESCE(a.total_actions,0) AS total_actions,
                    COALESCE(a.open_actions,0) AS open_actions,
                    COALESCE(a.required_open,0) AS required_open,
                    COALESCE(e.entry_count,0) AS entry_count
             FROM hrms_er_v2_cases c
             LEFT JOIN hrms_users reporter ON reporter.id=c.reporter_user_id AND reporter.brand_id=c.brand_id
             LEFT JOIN hrms_users subject ON subject.id=c.subject_user_id AND subject.brand_id=c.brand_id
             LEFT JOIN hrms_users affected ON affected.id=c.affected_user_id AND affected.brand_id=c.brand_id
             LEFT JOIN hrms_users owner ON owner.id=c.case_owner_user_id AND owner.brand_id=c.brand_id
             LEFT JOIN hrms_departments d ON d.id=subject.department_id AND d.brand_id=c.brand_id
             LEFT JOIN hrms_designations des ON des.id=subject.designation_id AND des.brand_id=c.brand_id
             LEFT JOIN (
                SELECT case_id,COUNT(*) total_actions,
                       SUM(CASE WHEN status NOT IN ('completed','skipped') THEN 1 ELSE 0 END) open_actions,
                       SUM(CASE WHEN is_required=1 AND status!='completed' THEN 1 ELSE 0 END) required_open
                FROM hrms_er_v2_actions WHERE brand_id=? GROUP BY case_id
             ) a ON a.case_id=c.id
             LEFT JOIN (
                SELECT case_id,COUNT(*) entry_count FROM hrms_er_v2_entries WHERE brand_id=? GROUP BY case_id
             ) e ON e.case_id=c.id
             WHERE {$where}
             ORDER BY FIELD(c.status,'open','on_hold','resolved','closed','cancelled'),
                      FIELD(c.priority,'urgent','high','normal','low'),
                      COALESCE(c.updated_at,c.created_at) DESC
             LIMIT {$limit}",
            array_merge(array($brandId, $brandId), $params)
        );
    }

    public function getCase(int $brandId, int $caseId, int $actorId, string $scopeMode): array
    {
        if ($caseId <= 0) {
            return array();
        }
        $where = 'c.brand_id=? AND c.id=?';
        $params = array($brandId, $caseId);
        if (!in_array($scopeMode, array('full', 'operations'), true)) {
            $where .= ' AND c.case_owner_user_id=?';
            $params[] = $actorId;
        }
        $case = $this->fetchOne(
            "SELECT c.*,
                    reporter.display_name AS reporter_name,
                    subject.display_name AS subject_name,subject.employee_code AS subject_employee_code,
                    affected.display_name AS affected_name,
                    owner.display_name AS owner_name,
                    d.department_name AS subject_department,
                    des.designation_name AS subject_designation
             FROM hrms_er_v2_cases c
             LEFT JOIN hrms_users reporter ON reporter.id=c.reporter_user_id AND reporter.brand_id=c.brand_id
             LEFT JOIN hrms_users subject ON subject.id=c.subject_user_id AND subject.brand_id=c.brand_id
             LEFT JOIN hrms_users affected ON affected.id=c.affected_user_id AND affected.brand_id=c.brand_id
             LEFT JOIN hrms_users owner ON owner.id=c.case_owner_user_id AND owner.brand_id=c.brand_id
             LEFT JOIN hrms_departments d ON d.id=subject.department_id AND d.brand_id=c.brand_id
             LEFT JOIN hrms_designations des ON des.id=subject.designation_id AND des.brand_id=c.brand_id
             WHERE {$where} LIMIT 1",
            $params
        );
        if (empty($case)) {
            return array();
        }
        $case['people'] = $this->getPeople($brandId, $caseId);
        $case['entries'] = $this->getEntries($brandId, $caseId);
        $case['resolution'] = $this->getResolution($brandId, $caseId);
        $case['actions'] = $this->getActions($brandId, $caseId);
        $case['activity'] = $this->getActivity($brandId, $caseId);
        $case['source_request'] = $this->getSourceRequest($brandId, $caseId);
        $case['linked_exit'] = $this->getLinkedExitSummary($brandId, (int) ($case['linked_exit_v2_id'] ?? 0));
        $case['readiness'] = $this->closeReadiness($brandId, $caseId);
        return $case;
    }

    public function peopleLookups(int $brandId, string $search = '', int $limit = 50): array
    {
        $where = "u.brand_id=? AND u.user_type IN ('employee','contractor')";
        $params = array($brandId);
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where .= ' AND (u.display_name LIKE ? OR u.employee_code LIKE ? OR u.work_email LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $limit = $this->safeLimit($limit, 50, 100);
        return $this->fetchAll(
            "SELECT u.id,u.display_name,u.employee_code,u.work_email,u.status,u.department_id,u.designation_id,
                    d.department_name,des.designation_name
             FROM hrms_users u
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=u.brand_id
             WHERE {$where} ORDER BY u.display_name ASC LIMIT {$limit}",
            $params
        );
    }

    public function createCase(int $brandId, int $actorId, array $payload): array
    {
        $title = trim((string) ($payload['title'] ?? ''));
        if ($title === '') {
            throw new \InvalidArgumentException('Case title is required.');
        }
        $description = trim((string) ($payload['description'] ?? ($payload['allegation'] ?? '')));
        if ($description === '') {
            throw new \InvalidArgumentException('Case description is required.');
        }
        $priority = strtolower(trim((string) ($payload['priority'] ?? 'normal')));
        if (!in_array($priority, array('low','normal','high','urgent'), true)) {
            $priority = 'normal';
        }
        $ownerId = (int) ($payload['case_owner_user_id'] ?? $actorId);
        if ($ownerId <= 0) {
            $ownerId = $actorId;
        }
        $now = $this->now();
        $id = $this->insertRow('hrms_er_v2_cases', array(
            'brand_id' => $brandId,
            'case_number' => null,
            'title' => $title,
            'category_code' => $this->valueOrFallback($payload['category_code'] ?? '', 'workplace_concern'),
            'priority' => $priority,
            'confidentiality' => $this->valueOrFallback($payload['confidentiality'] ?? '', 'hr_restricted'),
            'summary' => $this->nullIfEmpty($payload['summary'] ?? ''),
            'description' => $description,
            'reporter_user_id' => $this->positiveOrNull($payload['reporter_user_id'] ?? null),
            'subject_user_id' => $this->positiveOrNull($payload['subject_user_id'] ?? null),
            'affected_user_id' => $this->positiveOrNull($payload['affected_user_id'] ?? null),
            'case_owner_user_id' => $ownerId,
            'status' => 'open',
            'source_type' => $this->valueOrFallback($payload['source_type'] ?? '', 'hr_created'),
            'source_request_id' => $this->positiveOrNull($payload['source_request_id'] ?? null),
            'linked_exit_v2_id' => $this->positiveOrNull($payload['linked_exit_v2_id'] ?? null),
            'opened_at' => $now,
            'created_by_user_id' => $actorId,
            'updated_by_user_id' => $actorId,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create Employee Relations case.');
        }
        $caseNumber = 'ER2-' . date('Y') . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
        $this->updateRows('hrms_er_v2_cases', array('case_number' => $caseNumber), array('brand_id' => $brandId, 'id' => $id));

        $this->seedPrimaryPeople($brandId, $id, $actorId, $payload);
        $this->recordActivity($brandId, $id, $actorId, 'er_v2.created', 'Employee Relations case opened', $title, array('source_type' => $payload['source_type'] ?? 'hr_created'));
        return $this->getCase($brandId, $id, $actorId, 'full');
    }

    public function addPerson(int $brandId, int $caseId, int $actorId, array $payload): array
    {
        $case = $this->requireMutableCase($brandId, $caseId);
        $relationship = strtolower(trim((string) ($payload['relationship'] ?? 'other')));
        if (!in_array($relationship, self::RELATIONSHIPS, true)) {
            throw new \InvalidArgumentException('Invalid person relationship.');
        }
        $employeeId = (int) ($payload['employee_id'] ?? 0);
        $personName = trim((string) ($payload['person_name'] ?? ''));
        if ($employeeId <= 0 && $personName === '') {
            throw new \InvalidArgumentException('Select an employee or enter a person name.');
        }
        if ($employeeId > 0) {
            $employee = $this->fetchOne('SELECT id,display_name FROM hrms_users WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $employeeId));
            if (empty($employee)) {
                throw new \InvalidArgumentException('Employee was not found.');
            }
            if ($personName === '') {
                $personName = (string) ($employee['display_name'] ?? '');
            }
        }
        $id = $this->insertRow('hrms_er_v2_people', array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'employee_id' => $employeeId > 0 ? $employeeId : null,
            'person_name' => $personName !== '' ? $personName : null,
            'relationship' => $relationship,
            'is_primary' => !empty($payload['is_primary']) ? 1 : 0,
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ''),
            'created_by_user_id' => $actorId,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($id <= 0) {
            throw new \RuntimeException('Unable to add person to case.');
        }
        $this->recordActivity($brandId, $caseId, $actorId, 'er_v2.person_added', 'Person added', $personName . ' added as ' . $relationship . '.', array('person_id' => $id));
        return $this->fetchOne('SELECT p.*,u.display_name AS employee_name FROM hrms_er_v2_people p LEFT JOIN hrms_users u ON u.id=p.employee_id AND u.brand_id=p.brand_id WHERE p.brand_id=? AND p.id=? LIMIT 1', array($brandId, $id));
    }

    public function addEntry(int $brandId, int $caseId, int $actorId, array $payload): array
    {
        $this->requireMutableCase($brandId, $caseId);
        $type = strtolower(trim((string) ($payload['entry_type'] ?? 'note')));
        if (!in_array($type, self::ENTRY_TYPES, true)) {
            throw new \InvalidArgumentException('Invalid investigation entry type.');
        }
        $title = trim((string) ($payload['title'] ?? ''));
        if ($title === '') {
            $title = ucfirst($type);
        }
        $body = trim((string) ($payload['body_text'] ?? ($payload['notes'] ?? '')));
        if ($body === '' && $type !== 'evidence') {
            throw new \InvalidArgumentException('Entry details are required.');
        }
        $id = $this->insertRow('hrms_er_v2_entries', array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'entry_type' => $type,
            'title' => $title,
            'body_text' => $body !== '' ? $body : null,
            'employee_id' => $this->positiveOrNull($payload['employee_id'] ?? null),
            'document_id' => $this->nullIfEmpty($payload['document_id'] ?? ''),
            'reference_code' => $this->nullIfEmpty($payload['reference_code'] ?? ''),
            'confidentiality' => $this->valueOrFallback($payload['confidentiality'] ?? '', 'hr_restricted'),
            'created_by_user_id' => $actorId,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($id <= 0) {
            throw new \RuntimeException('Unable to record investigation entry.');
        }
        $this->recordActivity($brandId, $caseId, $actorId, 'er_v2.entry_added', ucfirst($type) . ' recorded', $title, array('entry_id' => $id, 'entry_type' => $type));
        return $this->fetchOne('SELECT * FROM hrms_er_v2_entries WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $id));
    }

    public function saveResolution(int $brandId, int $caseId, int $actorId, array $payload): array
    {
        $case = $this->requireMutableCase($brandId, $caseId);
        if ((string) ($case['status'] ?? '') !== 'open') {
            throw new \LogicException('Resume this case before recording a resolution.');
        }
        $outcome = strtolower(trim((string) ($payload['outcome_code'] ?? '')));
        if (!in_array($outcome, self::OUTCOMES, true)) {
            throw new \InvalidArgumentException('Select a valid resolution outcome.');
        }
        $summary = trim((string) ($payload['summary'] ?? ''));
        if ($summary === '') {
            throw new \InvalidArgumentException('Resolution summary is required.');
        }
        $existing = $this->getResolution($brandId, $caseId);
        $data = array(
            'outcome_code' => $outcome,
            'summary' => $summary,
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ''),
            'decided_by_user_id' => $actorId,
            'decided_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        if (!empty($existing['id'])) {
            $this->updateRows('hrms_er_v2_resolutions', $data, array('brand_id' => $brandId, 'id' => (int) $existing['id']));
        } else {
            $data['brand_id'] = $brandId;
            $data['case_id'] = $caseId;
            $data['created_at'] = $this->now();
            $this->insertRow('hrms_er_v2_resolutions', $data);
        }
        $this->recordActivity($brandId, $caseId, $actorId, 'er_v2.resolution_saved', 'Resolution recorded', $summary, array('outcome_code' => $outcome));
        return $this->getResolution($brandId, $caseId);
    }

    public function addAction(int $brandId, int $caseId, int $actorId, array $payload): array
    {
        $case = $this->requireMutableCase($brandId, $caseId, true);
        if (!in_array((string) ($case['status'] ?? ''), array('open','resolved'), true)) {
            throw new \LogicException('Actions cannot be added to this case.');
        }
        $title = trim((string) ($payload['title'] ?? ''));
        if ($title === '') {
            throw new \InvalidArgumentException('Action title is required.');
        }
        $id = $this->insertRow('hrms_er_v2_actions', array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'title' => $title,
            'description' => $this->nullIfEmpty($payload['description'] ?? ''),
            'owner_user_id' => $this->positiveOrNull($payload['owner_user_id'] ?? null),
            'due_date' => $this->dateOrNull($payload['due_date'] ?? null),
            'is_required' => array_key_exists('is_required', $payload) ? (!empty($payload['is_required']) ? 1 : 0) : 1,
            'status' => 'pending',
            'created_by_user_id' => $actorId,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($id <= 0) {
            throw new \RuntimeException('Unable to add follow-up action.');
        }
        $this->recordActivity($brandId, $caseId, $actorId, 'er_v2.action_added', 'Follow-up action added', $title, array('action_id' => $id));
        return $this->getAction($brandId, $id);
    }

    public function updateAction(int $brandId, int $actionId, int $actorId, array $payload): array
    {
        $action = $this->getAction($brandId, $actionId);
        if (empty($action)) {
            throw new \InvalidArgumentException('Action was not found.');
        }
        $case = $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, (int) $action['case_id']));
        if (empty($case) || in_array((string) ($case['status'] ?? ''), array('closed','cancelled'), true)) {
            throw new \LogicException('This case is read-only.');
        }
        $status = strtolower(trim((string) ($payload['status'] ?? ($action['status'] ?? 'pending'))));
        if (!in_array($status, self::ACTION_STATUSES, true)) {
            throw new \InvalidArgumentException('Invalid action status.');
        }
        if (!empty($action['is_required']) && $status === 'skipped') {
            throw new \LogicException('Required actions cannot be skipped.');
        }
        $updates = array('status' => $status, 'updated_at' => $this->now());
        if (array_key_exists('owner_user_id', $payload)) {
            $updates['owner_user_id'] = $this->positiveOrNull($payload['owner_user_id']);
        }
        if (array_key_exists('due_date', $payload)) {
            $updates['due_date'] = $this->dateOrNull($payload['due_date']);
        }
        if (array_key_exists('completion_note', $payload)) {
            $updates['completion_note'] = $this->nullIfEmpty($payload['completion_note']);
        }
        if ($status === 'completed') {
            $updates['completed_at'] = $this->now();
            $updates['completed_by_user_id'] = $actorId;
        } else {
            $updates['completed_at'] = null;
            $updates['completed_by_user_id'] = null;
        }
        $this->updateRows('hrms_er_v2_actions', $updates, array('brand_id' => $brandId, 'id' => $actionId));
        $this->recordActivity($brandId, (int) $action['case_id'], $actorId, 'er_v2.action_updated', 'Follow-up action updated', (string) ($action['title'] ?? ''), array('action_id' => $actionId, 'status' => $status));
        return $this->getAction($brandId, $actionId);
    }

    public function resolveCase(int $brandId, int $caseId, int $actorId): array
    {
        $case = $this->requireMutableCase($brandId, $caseId);
        if ((string) ($case['status'] ?? '') !== 'open') {
            throw new \LogicException('Only an open case can be resolved.');
        }
        $resolution = $this->getResolution($brandId, $caseId);
        if (empty($resolution)) {
            throw new \LogicException('Record the resolution before resolving this case.');
        }
        $this->updateRows('hrms_er_v2_cases', array(
            'status' => 'resolved',
            'resolved_at' => $this->now(),
            'resolved_by_user_id' => $actorId,
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $caseId));
        $this->recordActivity($brandId, $caseId, $actorId, 'er_v2.resolved', 'Case resolved', (string) ($resolution['summary'] ?? ''), array('outcome_code' => (string) ($resolution['outcome_code'] ?? '')));
        return $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
    }

    public function closeCase(int $brandId, int $caseId, int $actorId): array
    {
        $case = $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
        if (empty($case)) {
            throw new \InvalidArgumentException('Employee Relations case was not found.');
        }
        if ((string) ($case['status'] ?? '') !== 'resolved') {
            throw new \LogicException('Resolve the case before closing it.');
        }
        $readiness = $this->closeReadiness($brandId, $caseId);
        if (empty($readiness['ready'])) {
            $blockers = array();
            if (empty($readiness['has_resolution'])) {
                $blockers[] = 'Resolution is required';
            }
            $requiredOpen = (int) ($readiness['required_open'] ?? 0);
            if ($requiredOpen > 0) {
                $blockers[] = $requiredOpen . ' required follow-up action(s) remain';
            }
            $suffix = !empty($blockers) ? ' Blockers: ' . implode('; ', $blockers) . '.' : '';
            throw new \LogicException('Complete the required follow-up actions before closing this case.' . $suffix);
        }
        $this->updateRows('hrms_er_v2_cases', array(
            'status' => 'closed',
            'closed_at' => $this->now(),
            'closed_by_user_id' => $actorId,
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $caseId));
        $this->recordActivity($brandId, $caseId, $actorId, 'er_v2.closed', 'Case closed', 'Employee Relations case completed and archived.', array());
        return $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
    }

    /**
     * Create or link an Exit Management V2 case from an ER exit_process resolution.
     * Does not auto-approve Exit and does not close the ER case.
     */
    public function startExitProcess(int $brandId, int $caseId, int $actorId, array $payload = array()): array
    {
        if ($brandId <= 0 || $caseId <= 0 || $actorId <= 0) {
            throw new \InvalidArgumentException('Invalid Employee Relations / Exit referral context.');
        }

        $case = $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
        if (empty($case)) {
            throw new \InvalidArgumentException('Employee Relations case was not found.');
        }
        if (in_array((string) ($case['status'] ?? ''), array('cancelled', 'closed'), true)) {
            throw new \LogicException('A cancelled or closed Employee Relations case cannot start Exit.');
        }

        $resolution = $this->getResolution($brandId, $caseId);
        if (empty($resolution) || (string) ($resolution['outcome_code'] ?? '') !== 'exit_process') {
            throw new \LogicException('Record a resolution with outcome "Start Exit Process" before starting Exit.');
        }

        $linkedExitId = (int) ($case['linked_exit_v2_id'] ?? 0);
        if ($linkedExitId > 0) {
            $existing = $this->getLinkedExitSummary($brandId, $linkedExitId);
            if (!empty($existing['id'])) {
                return array(
                    'idempotent' => true,
                    'case_id' => $caseId,
                    'exit_id' => $linkedExitId,
                    'exit' => $existing,
                    'case' => $this->getCase($brandId, $caseId, $actorId, 'full'),
                );
            }
        }

        $employeeId = (int) ($case['subject_user_id'] ?? 0);
        if ($employeeId <= 0) {
            $employeeId = (int) ($case['affected_user_id'] ?? 0);
        }
        if ($employeeId <= 0) {
            throw new \InvalidArgumentException('This Employee Relations case has no subject/affected employee for Exit.');
        }

        $employee = $this->fetchOne(
            "SELECT id,status,user_type,display_name FROM hrms_users
             WHERE brand_id=? AND id=? AND user_type IN ('employee','contractor') LIMIT 1",
            array($brandId, $employeeId)
        );
        if (empty($employee)) {
            throw new \InvalidArgumentException('Employee was not found for Exit referral.');
        }
        if ((string) ($employee['status'] ?? '') !== 'active') {
            throw new \LogicException('The employee is not currently active, so Exit cannot be started from this case.');
        }

        $activeExit = $this->fetchOne(
            "SELECT id,case_number,status,employee_id FROM hrms_exit_v2_cases
             WHERE brand_id=? AND employee_id=? AND status IN ('draft','submitted','offboarding','on_hold')
             ORDER BY id DESC LIMIT 1",
            array($brandId, $employeeId)
        );
        if (!empty($activeExit['id'])) {
            $exitId = (int) $activeExit['id'];
            $this->updateRows('hrms_er_v2_cases', array(
                'linked_exit_v2_id' => $exitId,
                'updated_by_user_id' => $actorId,
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => $caseId));
            $this->recordActivity(
                $brandId,
                $caseId,
                $actorId,
                'er_v2.exit_linked',
                'Linked to existing Exit case',
                'Employee already had an active Exit Management V2 case.',
                array('exit_id' => $exitId, 'exit_case_number' => (string) ($activeExit['case_number'] ?? ''))
            );
            $this->recordExitReferralActivity($brandId, $exitId, $actorId, $case, true);
            return array(
                'idempotent' => true,
                'case_id' => $caseId,
                'exit_id' => $exitId,
                'exit' => $this->getLinkedExitSummary($brandId, $exitId),
                'case' => $this->getCase($brandId, $caseId, $actorId, 'full'),
            );
        }

        $exitModel = new \App\Models\HRMS\ExitManagementV2\ExitManagementV2Model();
        $caseNumber = (string) ($case['case_number'] ?? ('#' . $caseId));
        $requestedLwd = trim((string) ($payload['requested_last_working_date'] ?? ''));
        if ($requestedLwd === '') {
            $requestedLwd = date('Y-m-d', strtotime('+30 days'));
        }
        $safeReason = 'Employment separation initiated following Employee Relations review. Related ER case: ' . $caseNumber . '.';

        $this->beginTransaction();
        try {
            $exitCase = $exitModel->createCase($brandId, $actorId, array(
                'employee_id' => $employeeId,
                'exit_type' => 'resignation',
                'reason_code' => 'employee_relations',
                'reason_text' => $safeReason,
                'requested_last_working_date' => $requestedLwd,
                'hr_owner_employee_id' => $actorId,
                'replacement_required' => 0,
            ));
            $exitId = (int) ($exitCase['id'] ?? 0);
            if ($exitId <= 0) {
                throw new \RuntimeException('Unable to create Exit Management V2 case from Employee Relations.');
            }
            $exitCase = $exitModel->submitCase($brandId, $exitId, $actorId, array(
                'reason_text' => $safeReason,
                'requested_last_working_date' => $requestedLwd,
            ));

            $this->updateRows('hrms_er_v2_cases', array(
                'linked_exit_v2_id' => $exitId,
                'updated_by_user_id' => $actorId,
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => $caseId));

            $this->recordActivity(
                $brandId,
                $caseId,
                $actorId,
                'er_v2.exit_started',
                'Exit process started',
                'Exit Management V2 case ' . (string) ($exitCase['case_number'] ?? ('#' . $exitId)) . ' was created for review.',
                array('exit_id' => $exitId, 'exit_case_number' => (string) ($exitCase['case_number'] ?? ''))
            );
            $this->recordExitReferralActivity($brandId, $exitId, $actorId, $case, false);
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }

        return array(
            'idempotent' => false,
            'case_id' => $caseId,
            'exit_id' => $exitId,
            'exit' => $this->getLinkedExitSummary($brandId, $exitId),
            'case' => $this->getCase($brandId, $caseId, $actorId, 'full'),
        );
    }

    public function getLinkedExitSummary(int $brandId, int $exitId): array
    {
        if ($brandId <= 0 || $exitId <= 0) {
            return array();
        }
        $row = $this->fetchOne(
            "SELECT e.id,e.case_number,e.status,e.employee_id,e.requested_last_working_date,e.confirmed_last_working_date,
                    u.display_name AS employee_name
             FROM hrms_exit_v2_cases e
             LEFT JOIN hrms_users u ON u.id=e.employee_id AND u.brand_id=e.brand_id
             WHERE e.brand_id=? AND e.id=? LIMIT 1",
            array($brandId, $exitId)
        );
        return empty($row) ? array() : $row;
    }

    private function recordExitReferralActivity(int $brandId, int $exitId, int $actorId, array $erCase, bool $linkedExisting): void
    {
        $exists = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_v2_activity'",
            array()
        );
        if ((int) ($exists['total'] ?? 0) <= 0) {
            return;
        }
        $title = $linkedExisting ? 'Linked from Employee Relations' : 'Created from Employee Relations';
        $description = 'Related Employee Relations case ' . (string) ($erCase['case_number'] ?? ('#' . (int) ($erCase['id'] ?? 0))) . '.';
        $this->insertRow('hrms_exit_v2_activity', array(
            'brand_id' => $brandId,
            'exit_case_id' => $exitId,
            'event_key' => $linkedExisting ? 'exit_v2.linked_from_er' : 'exit_v2.created_from_er',
            'title' => $title,
            'description' => $description,
            'actor_user_id' => $actorId > 0 ? $actorId : null,
            'metadata_json' => json_encode(array(
                'er_case_id' => (int) ($erCase['id'] ?? 0),
                'er_case_number' => (string) ($erCase['case_number'] ?? ''),
                'source' => 'employee_relations',
            ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'created_at' => $this->now(),
        ));
    }

    public function holdCase(int $brandId, int $caseId, int $actorId, string $reason): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Hold reason is required.');
        }
        $case = $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
        if (empty($case)) {
            throw new \InvalidArgumentException('Employee Relations case was not found.');
        }
        $status = (string) ($case['status'] ?? '');
        if (!in_array($status, array('open','resolved'), true)) {
            throw new \LogicException('This case cannot be put on hold.');
        }
        $this->updateRows('hrms_er_v2_cases', array(
            'status' => 'on_hold', 'held_from_status' => $status, 'hold_reason' => $reason,
            'updated_by_user_id' => $actorId, 'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $caseId));
        $this->recordActivity($brandId, $caseId, $actorId, 'er_v2.held', 'Case put on hold', $reason, array('held_from_status' => $status));
        return $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
    }

    public function resumeCase(int $brandId, int $caseId, int $actorId): array
    {
        $case = $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
        if (empty($case) || (string) ($case['status'] ?? '') !== 'on_hold') {
            throw new \LogicException('This case is not on hold.');
        }
        $resume = (string) ($case['held_from_status'] ?? 'open');
        if (!in_array($resume, array('open','resolved'), true)) {
            $resume = 'open';
        }
        $this->updateRows('hrms_er_v2_cases', array(
            'status' => $resume, 'held_from_status' => null, 'hold_reason' => null,
            'updated_by_user_id' => $actorId, 'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $caseId));
        $this->recordActivity($brandId, $caseId, $actorId, 'er_v2.resumed', 'Case resumed', 'Case resumed to ' . $resume . '.', array());
        return $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
    }

    public function cancelCase(int $brandId, int $caseId, int $actorId, string $reason): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Cancellation reason is required.');
        }
        $case = $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
        if (empty($case)) {
            throw new \InvalidArgumentException('Employee Relations case was not found.');
        }
        if (in_array((string) ($case['status'] ?? ''), array('closed','cancelled'), true)) {
            throw new \LogicException('This case is already closed.');
        }
        $this->updateRows('hrms_er_v2_cases', array(
            'status' => 'cancelled', 'cancel_reason' => $reason, 'cancelled_at' => $this->now(),
            'cancelled_by_user_id' => $actorId, 'updated_by_user_id' => $actorId, 'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $caseId));
        $this->recordActivity($brandId, $caseId, $actorId, 'er_v2.cancelled', 'Case cancelled', $reason, array());
        return $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
    }

    public function closeReadiness(int $brandId, int $caseId): array
    {
        $resolution = $this->getResolution($brandId, $caseId);
        $stats = $this->fetchOne(
            "SELECT COUNT(*) total,
                    SUM(CASE WHEN is_required=1 THEN 1 ELSE 0 END) required_total,
                    SUM(CASE WHEN is_required=1 AND status='completed' THEN 1 ELSE 0 END) required_complete,
                    SUM(CASE WHEN is_required=1 AND status!='completed' THEN 1 ELSE 0 END) required_open
             FROM hrms_er_v2_actions WHERE brand_id=? AND case_id=?",
            array($brandId, $caseId)
        );
        $required = (int) ($stats['required_total'] ?? 0);
        $complete = (int) ($stats['required_complete'] ?? 0);
        $open = (int) ($stats['required_open'] ?? 0);
        return array(
            'ready' => !empty($resolution) && $open === 0,
            'has_resolution' => !empty($resolution),
            'required_actions' => $required,
            'required_complete' => $complete,
            'required_open' => $open,
        );
    }

    public function listOpenRequests(int $brandId, int $limit = 100): array
    {
        $limit = $this->safeLimit($limit, 100, 200);
        return $this->fetchAll(
            "SELECT r.id,r.request_code,r.request_type,r.title,r.description,r.status,r.request_payload,
                    r.user_id,r.branch_id,r.created_at,r.updated_at,r.linked_module,r.linked_record_id,
                    u.display_name,u.employee_code,u.work_email,d.department_name,des.designation_name
             FROM hrms_requests r
             LEFT JOIN hrms_users u ON u.id=r.user_id AND u.brand_id=r.brand_id
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=r.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=r.brand_id
             WHERE r.brand_id=?
               AND r.request_type IN ('hr_case_request','grievance_request','complaint_request')
               AND r.status IN ('pending','under_intake_review','returned_for_information')
               AND (r.linked_record_id IS NULL OR r.linked_record_id=0 OR r.linked_module='employee_relations_v2')
             ORDER BY r.created_at ASC LIMIT {$limit}",
            array($brandId)
        );
    }

    public function getRequest(int $brandId, int $requestId): array
    {
        $row = $this->fetchOne(
            "SELECT r.*,u.display_name,u.employee_code,u.work_email,d.department_name,des.designation_name
             FROM hrms_requests r
             LEFT JOIN hrms_users u ON u.id=r.user_id AND u.brand_id=r.brand_id
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=r.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=r.brand_id
             WHERE r.brand_id=? AND r.id=? AND r.request_type IN ('hr_case_request','grievance_request','complaint_request') LIMIT 1",
            array($brandId, $requestId)
        );
        if (!empty($row)) {
            $row['payload'] = $this->decodeJson($row['request_payload'] ?? null);
            unset($row['request_payload']);
        }
        return $row;
    }

    public function createFromRequest(int $brandId, int $requestId, int $actorId, string $note = ''): array
    {
        $this->beginTransaction();
        try {
            $request = $this->fetchOne('SELECT * FROM hrms_requests WHERE brand_id=? AND id=? LIMIT 1 FOR UPDATE', array($brandId, $requestId));
            if (empty($request)) {
                throw new \InvalidArgumentException('Employee Relations request was not found.');
            }
            if (!in_array((string) ($request['request_type'] ?? ''), array('hr_case_request','grievance_request','complaint_request'), true)) {
                throw new \InvalidArgumentException('This request cannot be taken into Employee Relations.');
            }
            $linkedId = (int) ($request['linked_record_id'] ?? 0);
            $linkedModule = (string) ($request['linked_module'] ?? '');
            if ($linkedId > 0 && $linkedModule === 'employee_relations_v2') {
                $existing = $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $linkedId));
                $this->commitTransaction();
                return array('idempotent' => true, 'request_id' => $requestId, 'case_id' => $linkedId, 'case' => $existing);
            }
            if ($linkedId > 0 && $linkedModule !== '') {
                throw new \LogicException('This request is already linked to another Employee Relations record.');
            }
            $existingBySource = $this->fetchOne('SELECT id FROM hrms_er_v2_cases WHERE brand_id=? AND source_request_id=? LIMIT 1', array($brandId, $requestId));
            if (!empty($existingBySource['id'])) {
                $existingId = (int) $existingBySource['id'];
                $this->markRequestConverted($brandId, $requestId, $actorId, $existingId, $note);
                $this->commitTransaction();
                return array('idempotent' => true, 'request_id' => $requestId, 'case_id' => $existingId, 'case' => $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $existingId)));
            }
            if (!in_array((string) ($request['status'] ?? ''), array('pending','under_intake_review','returned_for_information'), true)) {
                throw new \LogicException('This request cannot be taken into Employee Relations from its current status.');
            }
            if ((int) ($request['user_id'] ?? 0) === $actorId) {
                throw new \LogicException('You cannot take your own Employee Relations request into HR review.');
            }
            $payload = $this->decodeJson($request['request_payload'] ?? null);
            $requesterId = (int) ($request['user_id'] ?? 0);
            $subjectId = (int) ($payload['subject_user_id'] ?? 0);
            $affectedId = (int) ($payload['affected_user_id'] ?? 0);
            if ($affectedId <= 0) {
                $affectedId = $requesterId;
            }
            $category = trim((string) ($payload['case_type_key'] ?? ''));
            if ($category === '') {
                $category = (string) ($request['request_type'] ?? '') === 'grievance_request' ? 'grievance' : ((string) ($request['request_type'] ?? '') === 'complaint_request' ? 'conduct' : 'workplace_concern');
            }
            $title = trim((string) ($request['title'] ?? ''));
            if ($title === '') {
                $title = 'Employee Relations concern';
            }
            $description = trim((string) ($request['description'] ?? ''));
            if ($description === '') {
                $description = $title;
            }
            $case = $this->createCase($brandId, $actorId, array(
                'title' => $title,
                'category_code' => $category,
                'priority' => $payload['priority'] ?? 'normal',
                'confidentiality' => $payload['confidentiality'] ?? 'hr_restricted',
                'description' => $description,
                'reporter_user_id' => $requesterId,
                'subject_user_id' => $subjectId > 0 ? $subjectId : null,
                'affected_user_id' => $affectedId,
                'case_owner_user_id' => $actorId,
                'source_type' => 'employee_request',
                'source_request_id' => $requestId,
            ));
            $caseId = (int) ($case['id'] ?? 0);
            if ($caseId <= 0) {
                throw new \RuntimeException('Unable to create Employee Relations V2 case from request.');
            }
            $this->markRequestConverted($brandId, $requestId, $actorId, $caseId, $note);
            $this->recordActivity($brandId, $caseId, $actorId, 'er_v2.created_from_request', 'Request taken into Employee Relations', (string) ($request['request_code'] ?? ('Request #' . $requestId)), array('source_request_id' => $requestId));
            $this->commitTransaction();
            $case = $this->getCase($brandId, $caseId, $actorId, 'full');
            return array('idempotent' => false, 'request_id' => $requestId, 'case_id' => $caseId, 'case' => $case);
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
    }

    public function createFromResignationRequest(int $brandId, int $requestId, int $actorId, array $payload): array
    {
        $note = trim((string) ($payload['allegation'] ?? ($payload['note'] ?? '')));
        if ($note === '') {
            throw new \InvalidArgumentException('Add a confidential HR intake note explaining why Employee Relations follow-up is needed.');
        }
        $this->beginTransaction();
        try {
            $request = $this->fetchOne('SELECT * FROM hrms_requests WHERE brand_id=? AND id=? LIMIT 1 FOR UPDATE', array($brandId, $requestId));
            if (empty($request) || (string) ($request['request_type'] ?? '') !== 'exit_request') {
                throw new \InvalidArgumentException('Resignation request was not found.');
            }
            if (in_array((string) ($request['status'] ?? ''), array('cancelled','rejected'), true)) {
                throw new \LogicException('Employee Relations cannot be opened from a closed resignation request.');
            }
            $existing = $this->fetchOne(
                "SELECT id,case_number,status FROM hrms_er_v2_cases
                 WHERE brand_id=? AND source_type='exit_request_referral' AND source_request_id=? AND status<>'cancelled'
                 ORDER BY id DESC LIMIT 1",
                array($brandId, $requestId)
            );
            if (!empty($existing['id'])) {
                $this->commitTransaction();
                return array('idempotent' => true, 'request_id' => $requestId, 'case_id' => (int) $existing['id'], 'case' => $existing);
            }
            $requestPayload = $this->decodeJson($request['request_payload'] ?? null);
            $affectedId = (int) ($request['user_id'] ?? 0);
            $subjectId = (int) ($payload['subject_user_id'] ?? ($requestPayload['subject_user_id'] ?? 0));
            $title = trim((string) ($payload['title'] ?? ''));
            if ($title === '') {
                $title = 'Workplace concern linked to resignation';
            }
            $linkedExitV2 = ((string) ($request['linked_module'] ?? '') === 'exit_management_v2') ? (int) ($request['linked_record_id'] ?? 0) : 0;
            $case = $this->createCase($brandId, $actorId, array(
                'title' => $title,
                'category_code' => trim((string) ($payload['case_type_key'] ?? 'workplace_concern')) ?: 'workplace_concern',
                'priority' => $payload['priority'] ?? 'normal',
                'confidentiality' => 'hr_restricted',
                'description' => $note,
                'reporter_user_id' => $actorId,
                'subject_user_id' => $subjectId > 0 ? $subjectId : null,
                'affected_user_id' => $affectedId > 0 ? $affectedId : null,
                'case_owner_user_id' => $actorId,
                'source_type' => 'exit_request_referral',
                'source_request_id' => $requestId,
                'linked_exit_v2_id' => $linkedExitV2 > 0 ? $linkedExitV2 : null,
            ));
            $caseId = (int) ($case['id'] ?? 0);
            $this->recordActivity($brandId, $caseId, $actorId, 'er_v2.linked_to_resignation', 'Employee Relations opened from resignation intake', $note, array('source_request_id' => $requestId, 'linked_exit_v2_id' => $linkedExitV2));
            $this->commitTransaction();
            return array('idempotent' => false, 'request_id' => $requestId, 'case_id' => $caseId, 'case' => $this->getCase($brandId, $caseId, $actorId, 'full'));
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
    }

    public function returnRequestForInformation(int $brandId, int $requestId, int $actorId, string $reason): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Add the information required from the employee.');
        }
        $request = $this->getRequest($brandId, $requestId);
        if (empty($request)) {
            throw new \InvalidArgumentException('Employee Relations request was not found.');
        }
        if (!in_array((string) ($request['status'] ?? ''), array('pending','under_intake_review'), true) || (int) ($request['linked_record_id'] ?? 0) > 0) {
            throw new \LogicException('This request cannot be returned for information.');
        }
        $this->updateRows('hrms_requests', array(
            'status' => 'returned_for_information', 'reviewed_by_user_id' => $actorId, 'reviewed_at' => $this->now(),
            'admin_note' => $reason, 'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $requestId));
        return $this->getRequest($brandId, $requestId);
    }

    public function rejectRequest(int $brandId, int $requestId, int $actorId, string $reason): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Rejection / closure reason is required.');
        }
        $request = $this->getRequest($brandId, $requestId);
        if (empty($request)) {
            throw new \InvalidArgumentException('Employee Relations request was not found.');
        }
        if (!in_array((string) ($request['status'] ?? ''), array('pending','under_intake_review','returned_for_information'), true) || (int) ($request['linked_record_id'] ?? 0) > 0) {
            throw new \LogicException('This request cannot be closed from its current state.');
        }
        $this->updateRows('hrms_requests', array(
            'status' => 'rejected', 'reviewed_by_user_id' => $actorId, 'reviewed_at' => $this->now(),
            'admin_note' => $reason, 'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $requestId));
        return $this->getRequest($brandId, $requestId);
    }

    public function getPeople(int $brandId, int $caseId): array
    {
        return $this->fetchAll(
            "SELECT p.*,u.display_name AS employee_name,u.employee_code,u.work_email
             FROM hrms_er_v2_people p
             LEFT JOIN hrms_users u ON u.id=p.employee_id AND u.brand_id=p.brand_id
             WHERE p.brand_id=? AND p.case_id=? ORDER BY p.is_primary DESC,p.id ASC",
            array($brandId, $caseId)
        );
    }

    public function getEntries(int $brandId, int $caseId): array
    {
        return $this->fetchAll(
            "SELECT e.*,u.display_name AS employee_name,author.display_name AS created_by_name
             FROM hrms_er_v2_entries e
             LEFT JOIN hrms_users u ON u.id=e.employee_id AND u.brand_id=e.brand_id
             LEFT JOIN hrms_users author ON author.id=e.created_by_user_id AND author.brand_id=e.brand_id
             WHERE e.brand_id=? AND e.case_id=? ORDER BY e.created_at DESC,e.id DESC",
            array($brandId, $caseId)
        );
    }

    public function getResolution(int $brandId, int $caseId): array
    {
        return $this->fetchOne(
            "SELECT r.*,u.display_name AS decided_by_name FROM hrms_er_v2_resolutions r
             LEFT JOIN hrms_users u ON u.id=r.decided_by_user_id AND u.brand_id=r.brand_id
             WHERE r.brand_id=? AND r.case_id=? LIMIT 1",
            array($brandId, $caseId)
        );
    }

    public function getActions(int $brandId, int $caseId): array
    {
        return $this->fetchAll(
            "SELECT a.*,owner.display_name AS owner_name,done.display_name AS completed_by_name
             FROM hrms_er_v2_actions a
             LEFT JOIN hrms_users owner ON owner.id=a.owner_user_id AND owner.brand_id=a.brand_id
             LEFT JOIN hrms_users done ON done.id=a.completed_by_user_id AND done.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.case_id=? ORDER BY a.status='completed',COALESCE(a.due_date,'9999-12-31'),a.id",
            array($brandId, $caseId)
        );
    }

    public function getAction(int $brandId, int $actionId): array
    {
        return $this->fetchOne(
            "SELECT a.*,owner.display_name AS owner_name FROM hrms_er_v2_actions a
             LEFT JOIN hrms_users owner ON owner.id=a.owner_user_id AND owner.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.id=? LIMIT 1",
            array($brandId, $actionId)
        );
    }

    public function getActivity(int $brandId, int $caseId): array
    {
        return $this->fetchAll(
            "SELECT a.*,u.display_name AS actor_name FROM hrms_er_v2_activity a
             LEFT JOIN hrms_users u ON u.id=a.actor_user_id AND u.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.case_id=? ORDER BY a.created_at DESC,a.id DESC",
            array($brandId, $caseId)
        );
    }

    public function getSourceRequest(int $brandId, int $caseId): array
    {
        return $this->fetchOne(
            "SELECT r.id,r.request_code,r.request_type,r.title,r.description,r.status,r.created_at,r.admin_note
             FROM hrms_er_v2_cases c
             INNER JOIN hrms_requests r ON r.brand_id=c.brand_id AND r.id=c.source_request_id
             WHERE c.brand_id=? AND c.id=? AND c.source_request_id IS NOT NULL
             LIMIT 1",
            array($brandId, $caseId)
        );
    }

    public function recordActivity(int $brandId, int $caseId, int $actorId, string $eventKey, string $title, string $description = '', array $metadata = array()): int
    {
        return $this->insertRow('hrms_er_v2_activity', array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'event_key' => $eventKey,
            'title' => $title,
            'description' => $description !== '' ? $description : null,
            'actor_user_id' => $actorId > 0 ? $actorId : null,
            'metadata_json' => !empty($metadata) ? json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'created_at' => $this->now(),
        ));
    }

    private function seedPrimaryPeople(int $brandId, int $caseId, int $actorId, array $payload): void
    {
        $map = array(
            'reporter' => (int) ($payload['reporter_user_id'] ?? 0),
            'subject' => (int) ($payload['subject_user_id'] ?? 0),
            'affected' => (int) ($payload['affected_user_id'] ?? 0),
        );
        $seen = array();
        foreach ($map as $relationship => $employeeId) {
            if ($employeeId <= 0) {
                continue;
            }
            $key = $relationship . ':' . $employeeId;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $employee = $this->fetchOne('SELECT display_name FROM hrms_users WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $employeeId));
            if (empty($employee)) {
                continue;
            }
            $this->insertRow('hrms_er_v2_people', array(
                'brand_id' => $brandId, 'case_id' => $caseId, 'employee_id' => $employeeId,
                'person_name' => (string) ($employee['display_name'] ?? ''), 'relationship' => $relationship,
                'is_primary' => 1, 'created_by_user_id' => $actorId, 'created_at' => $this->now(), 'updated_at' => $this->now(),
            ));
        }
    }

    private function requireMutableCase(int $brandId, int $caseId, bool $allowResolved = false): array
    {
        $case = $this->fetchOne('SELECT * FROM hrms_er_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
        if (empty($case)) {
            throw new \InvalidArgumentException('Employee Relations case was not found.');
        }
        $allowed = $allowResolved ? array('open','resolved','on_hold') : array('open','on_hold');
        if (!in_array((string) ($case['status'] ?? ''), $allowed, true)) {
            throw new \LogicException('This Employee Relations case is read-only.');
        }
        if ((string) ($case['status'] ?? '') === 'on_hold') {
            throw new \LogicException('Resume this case before making changes.');
        }
        return $case;
    }

    private function markRequestConverted(int $brandId, int $requestId, int $actorId, int $caseId, string $note): void
    {
        $status = $this->requestStatusSupports('converted_to_hr_case') ? 'converted_to_hr_case' : 'approved';
        $this->updateRows('hrms_requests', array(
            'status' => $status,
            'reviewed_by_user_id' => $actorId,
            'reviewed_at' => $this->now(),
            'admin_note' => trim($note) !== '' ? trim($note) : null,
            'linked_module' => 'employee_relations_v2',
            'linked_record_id' => $caseId,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $requestId));
    }

    private function requestStatusSupports(string $value): bool
    {
        $row = $this->fetchOne(
            "SELECT COLUMN_TYPE AS column_type FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_requests' AND COLUMN_NAME='status' LIMIT 1"
        );
        return stripos((string) ($row['column_type'] ?? ''), "'" . $value . "'") !== false;
    }

    private function positiveOrNull($value)
    {
        $value = (int) $value;
        return $value > 0 ? $value : null;
    }

    private function dateOrNull($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $time = strtotime($value);
        return $time ? date('Y-m-d', $time) : null;
    }

    private function decodeJson($value): array
    {
        if (empty($value)) {
            return array();
        }
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : array();
    }
}
