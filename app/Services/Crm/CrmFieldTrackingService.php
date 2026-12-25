<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesAccessService;
use App\Services\Sales\SalesLeadService;

/**
 * CRM field GPS tracking, proof of work, and field-only lead capture.
 * PHP 7.4. Lives in sales_db. No tenant_id.
 */
class CrmFieldTrackingService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
        try {
            (new SalesCrmSchemaInstaller($this->model->db()))->ensureCrmFieldTrackingSchema();
        } catch (\Throwable $e) {
        }
    }

    public function start(array $context, array $payload = array()): array
    {
        $this->assertCanTrack($context);
        $uid = $this->model->userId($context);
        $job = null;
        $jobId = (int) ($payload['assignment_id'] ?? $payload['job_id'] ?? 0);
        if ($jobId > 0) {
            $job = $this->requireJob($context, $jobId, true);
        }
        $open = $this->activeSession($context, $uid);
        if ($open) {
            if ($job && $this->hasSessionCol('assignment_id') && empty($open['assignment_id'])) {
                $this->attachJobToSession($context, $open, $job);
                return $this->get($context, (int) $open['id']);
            }
            return $this->get($context, (int) $open['id']);
        }
        $now = date('Y-m-d H:i:s');
        $row = array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'user_id' => $uid,
            'status' => 'active',
            'purpose' => trim((string) ($payload['purpose'] ?? ($job ? $job['title'] : 'field_work'))) ?: 'field_work',
            'started_at' => $now,
            'last_seen_at' => $now,
            'created_at' => $now,
        );
        if ($job && $this->hasSessionCol('assignment_id')) {
            $row['assignment_id'] = (int) $job['id'];
            $row['dest_lat'] = $job['dest_lat'] ?? null;
            $row['dest_lng'] = $job['dest_lng'] ?? null;
            $row['dest_address'] = $job['address'] ?? null;
        }
        $this->model->db()->table('crm_track_sessions')->insert($row);
        $id = (int) $this->model->db()->insertID();
        if ($job) {
            $this->model->db()->table('crm_field_assignments')->where('id', (int) $job['id'])->update(array(
                'status' => 'in_progress',
                'session_id' => $id,
                'updated_at' => $now,
            ));
        }
        $this->addEvent($id, 'session_started', 'Field tracking started', $job ? (string) $job['title'] : '', $job['dest_lat'] ?? null, $job['dest_lng'] ?? null, $payload);
        return $this->get($context, $id);
    }

    public function stop(array $context, int $sessionId = 0): array
    {
        $this->assertCanTrack($context);
        $session = $this->requireSession($context, $sessionId, true);
        $now = date('Y-m-d H:i:s');
        $distance = $this->sumDistance((int) $session['id']);
        $this->model->db()->table('crm_track_sessions')->where('id', (int) $session['id'])->update(array(
            'status' => 'stopped',
            'stopped_at' => $now,
            'last_seen_at' => $now,
            'distance_meters' => $distance,
            'updated_at' => $now,
        ));
        $this->addEvent((int) $session['id'], 'session_stopped', 'Field tracking stopped', '', $session['last_lat'] ?? null, $session['last_lng'] ?? null, array());
        return $this->get($context, (int) $session['id']);
    }

    public function ping(array $context, array $payload): array
    {
        $this->assertCanTrack($context);
        $session = $this->requireSession($context, (int) ($payload['session_id'] ?? 0), true);
        if ((string) $session['status'] !== 'active') {
            throw new \RuntimeException('Tracking session is not active.', 409);
        }
        $lat = isset($payload['latitude']) ? (float) $payload['latitude'] : 0.0;
        $lng = isset($payload['longitude']) ? (float) $payload['longitude'] : 0.0;
        if ($lat == 0.0 && $lng == 0.0) {
            throw new \InvalidArgumentException('GPS coordinates are required.');
        }
        $now = date('Y-m-d H:i:s');
        $captured = trim((string) ($payload['captured_at'] ?? $now)) ?: $now;
        $acc = isset($payload['accuracy']) ? (float) $payload['accuracy'] : null;
        $sid = (int) $session['id'];
        $this->model->db()->table('crm_track_points')->insert(array(
            'session_id' => $sid,
            'company_id' => (int) $session['company_id'],
            'brand_id' => (int) $session['brand_id'],
            'user_id' => (int) $session['user_id'],
            'lat' => $lat,
            'lng' => $lng,
            'accuracy' => $acc,
            'captured_at' => $captured,
            'created_at' => $now,
        ));
        $this->model->db()->table('crm_track_heartbeats')->insert(array(
            'session_id' => $sid,
            'app_state' => trim((string) ($payload['app_state'] ?? 'foreground')),
            'battery' => isset($payload['battery']) ? (int) $payload['battery'] : null,
            'captured_at' => $captured,
            'created_at' => $now,
        ));
        $points = (int) ($session['points_count'] ?? 0) + 1;
        $distance = $this->sumDistance($sid);
        $this->model->db()->table('crm_track_sessions')->where('id', $sid)->update(array(
            'last_lat' => $lat,
            'last_lng' => $lng,
            'last_accuracy' => $acc,
            'last_seen_at' => $now,
            'points_count' => $points,
            'distance_meters' => $distance,
            'updated_at' => $now,
        ));
        return $this->get($context, $sid);
    }

    public function uploadProof(array $context, array $payload, $file): array
    {
        $this->assertCanTrack($context);
        $session = $this->requireSession($context, (int) ($payload['session_id'] ?? 0), true);
        if (!$file || !is_object($file) || !$file->isValid()) {
            throw new \InvalidArgumentException('Proof photo or file is required.');
        }
        $ext = strtolower((string) (method_exists($file, 'getClientExtension') ? $file->getClientExtension() : $file->getExtension()));
        $blocked = array('php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'js', 'html', 'htm', 'svg', 'sh', 'ps1');
        if ($ext === '' || in_array($ext, $blocked, true)) {
            throw new \InvalidArgumentException('This file type cannot be uploaded.');
        }
        $dir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'crm_field';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $name = 'p' . (int) $session['id'] . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $file->move($dir, $name);
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('crm_track_proofs')->insert(array(
            'session_id' => (int) $session['id'],
            'company_id' => (int) $session['company_id'],
            'brand_id' => (int) $session['brand_id'],
            'user_id' => (int) $session['user_id'],
            'lead_id' => (int) ($payload['lead_id'] ?? 0) ?: null,
            'file_name' => $name,
            'file_path' => $dir . DIRECTORY_SEPARATOR . $name,
            'mime' => (string) $file->getClientMimeType(),
            'lat' => isset($payload['latitude']) ? (float) $payload['latitude'] : ($session['last_lat'] ?? null),
            'lng' => isset($payload['longitude']) ? (float) $payload['longitude'] : ($session['last_lng'] ?? null),
            'note' => trim((string) ($payload['note'] ?? '')),
            'captured_at' => $now,
            'created_at' => $now,
        ));
        $pid = (int) $this->model->db()->insertID();
        $this->model->db()->table('crm_track_sessions')->where('id', (int) $session['id'])->update(array(
            'proofs_count' => (int) ($session['proofs_count'] ?? 0) + 1,
            'updated_at' => $now,
        ));
        $this->addEvent((int) $session['id'], 'proof_uploaded', 'Proof of work uploaded', $name, $payload['latitude'] ?? null, $payload['longitude'] ?? null, array('proof_id' => $pid));
        return $this->proofDto($this->model->db()->table('crm_track_proofs')->where('id', $pid)->get()->getRowArray() ?: array());
    }

    public function createFieldLead(array $context, array $payload): array
    {
        $this->assertCanTrack($context);
        if (!$this->access->isFieldAgent($context) && empty($context['is_admin']) && !$this->hasOpenJob($context)) {
            throw new \RuntimeException('Only field staff can create CRM leads.', 403);
        }
        try {
            $session = $this->requireSession($context, (int) ($payload['session_id'] ?? 0), true);
        } catch (\Throwable $e) {
            $session = $this->start($context, array('purpose' => 'field_lead'));
        }
        if ((string) ($session['status'] ?? '') !== 'active') {
            $session = $this->start($context, array('purpose' => 'field_lead'));
        }
        $lat = isset($payload['latitude']) ? (float) $payload['latitude'] : (float) ($session['last_lat'] ?? 0);
        $lng = isset($payload['longitude']) ? (float) $payload['longitude'] : (float) ($session['last_lng'] ?? 0);
        if ($lat == 0.0 && $lng == 0.0) {
            throw new \InvalidArgumentException('GPS is required to create a field lead.');
        }
        $payload['origin_module'] = 'crm';
        $payload['from_field'] = 1;
        $payload['field_session_id'] = (int) $session['id'];
        $payload['latitude'] = $lat;
        $payload['longitude'] = $lng;
        $payload['source'] = trim((string) ($payload['source'] ?? 'Field')) ?: 'Field';
        $payload['owner_user_id'] = $this->model->userId($context);
        $dto = (new SalesLeadService())->create($context, $payload);
        $leadId = (int) ($dto['numeric_id'] ?? $dto['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('crm_track_sessions')->where('id', (int) $session['id'])->update(array(
            'leads_count' => (int) ($session['leads_count'] ?? 0) + 1,
            'updated_at' => $now,
        ));
        $this->addEvent((int) $session['id'], 'lead_created', 'Field lead created', (string) ($dto['id'] ?? $dto['lead_no'] ?? ''), $lat, $lng, array('lead_id' => $leadId));
        if ($leadId > 0 && $this->model->tableExists('sales_visits')) {
            try {
                $this->model->db()->table('sales_visits')->insert(array(
                    'company_id' => max(1, $this->model->companyId($context)),
                    'brand_id' => max(1, $this->model->brandId($context)),
                    'lead_id' => $leadId,
                    'visit_type' => 'sales',
                    'purpose' => 'Field lead capture',
                    'planned_at' => $now,
                    'location_lat' => $lat,
                    'location_lng' => $lng,
                    'owner_user_id' => $this->model->userId($context),
                    'status' => 'Completed',
                    'outcome' => 'Lead created',
                    'created_by' => $this->model->userId($context),
                    'created_at' => $now,
                ));
            } catch (\Throwable $e) {
            }
        }
        $dto['field_session_id'] = (int) $session['id'];
        $dto['capture_lat'] = $lat;
        $dto['capture_lng'] = $lng;
        return $dto;
    }

    public function current(array $context): array
    {
        $this->access->assertCan($context, 'leads.view');
        $open = $this->activeSession($context, $this->model->userId($context));
        $canAssign = $this->canAssign($context);
        $isField = $this->access->isFieldAgent($context);
        try {
            $jobs = $this->listJobs($context, array('tab' => 'all'));
        } catch (\Throwable $e) {
            $jobs = array();
        }
        $myJobs = array();
        $uid = $this->model->userId($context);
        foreach ($jobs as $job) {
            if ((int) ($job['assigned_user_id'] ?? 0) === $uid) {
                $myJobs[] = $job;
            }
        }
        $session = null;
        if ($open) {
            try {
                $session = $this->get($context, (int) $open['id']);
            } catch (\Throwable $e) {
                $session = $this->sessionDto($open);
            }
        }
        try {
            $live = $this->liveStaff($context);
        } catch (\Throwable $e) {
            $live = array();
        }
        /* Live GPS and routes come from /API/V1/Tracking (HRMS tracking API), not a CRM copy. */
        return array(
            'is_field' => $isField,
            'is_admin' => !empty($context['is_admin']),
            'is_manager' => $canAssign,
            'role_view' => $canAssign ? 'manager' : 'employee',
            'can_assign' => $canAssign,
            'can_track' => $isField || !empty($context['is_admin']) || $this->hasOpenJob($context) || (bool) $open,
            'can_create_lead' => true,
            'session' => $session,
            'jobs' => $jobs,
            'my_jobs' => $myJobs,
            'people' => $this->assignablePeople($context),
            'work_types' => array('General', 'Market visit', 'Client visit', 'Site inspection', 'Delivery verification'),
            'live_staff' => $live,
            'overview' => $this->overviewStats($jobs, $live),
            'claims' => $this->safeClaims($context),
            'tracking_assets' => array(
                'client' => '/TrackingAssets/js/tracking-client.js',
                'map' => '/TrackingAssets/js/tracking-map.js',
                'proof' => '/TrackingAssets/js/tracking-proof.js',
            ),
        );
    }

    public function get(array $context, int $id): array
    {
        $this->access->assertCan($context, 'leads.view');
        $row = $this->requireSession($context, $id, false);
        $dto = $this->sessionDto($row);
        $dto['points'] = $this->model->db()->table('crm_track_points')->where('session_id', $id)->orderBy('captured_at', 'ASC')->limit(500)->get()->getResultArray();
        if (!empty($row['assignment_id']) && $this->model->tableExists('crm_field_assignments')) {
            $job = $this->model->db()->table('crm_field_assignments')->where('id', (int) $row['assignment_id'])->get()->getRowArray();
            $dto['job'] = $job ? $this->jobDto($job) : null;
        }
        $dto['events'] = $this->model->db()->table('crm_track_events')->where('session_id', $id)->orderBy('id', 'ASC')->limit(200)->get()->getResultArray();
        $proofs = $this->model->db()->table('crm_track_proofs')->where('session_id', $id)->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        $dto['proofs'] = array();
        foreach ($proofs as $p) {
            $dto['proofs'][] = $this->proofDto($p);
        }
        return $dto;
    }

    public function report(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'leads.view');
        if (!$this->model->tableExists('crm_track_sessions')) {
            return array('items' => array(), 'summary' => array('sessions' => 0, 'distance_km' => 0, 'proofs' => 0, 'leads' => 0));
        }
        $b = $this->model->applyTenant($this->model->db()->table('crm_track_sessions'), $context);
        if (!$this->access->isCrmManager($context) && empty($context['is_admin'])) {
            $b->where('user_id', $this->model->userId($context));
        } elseif (!empty($filters['user_id'])) {
            $b->where('user_id', (int) $filters['user_id']);
        }
        if (!empty($filters['from'])) {
            $b->where('started_at >=', $filters['from'] . ' 00:00:00');
        }
        if (!empty($filters['to'])) {
            $b->where('started_at <=', $filters['to'] . ' 23:59:59');
        }
        $rows = $b->orderBy('started_at', 'DESC')->limit(200)->get()->getResultArray();
        $items = array();
        $sumKm = 0.0;
        $proofs = 0;
        $leads = 0;
        foreach ($rows as $row) {
            $dto = $this->sessionDto($row);
            $items[] = $dto;
            $sumKm += (float) $dto['distance_km'];
            $proofs += (int) $dto['proofs_count'];
            $leads += (int) $dto['leads_count'];
        }
        return array(
            'items' => $items,
            'summary' => array(
                'sessions' => count($items),
                'distance_km' => round($sumKm, 2),
                'proofs' => $proofs,
                'leads' => $leads,
            ),
        );
    }

    public function deleteProof(array $context, int $id): array
    {
        $this->assertCanTrack($context);
        $row = $this->model->db()->table('crm_track_proofs')->where('id', $id)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Proof not found.');
        }
        if (!$this->access->isCrmManager($context) && empty($context['is_admin']) && (int) $row['user_id'] !== $this->model->userId($context)) {
            throw new \RuntimeException('Not allowed.', 403);
        }
        $path = (string) ($row['file_path'] ?? '');
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
        $this->model->db()->table('crm_track_proofs')->where('id', $id)->delete();
        $sid = (int) ($row['session_id'] ?? 0);
        if ($sid > 0) {
            $left = (int) $this->model->db()->table('crm_track_proofs')->where('session_id', $sid)->countAllResults();
            $this->model->db()->table('crm_track_sessions')->where('id', $sid)->update(array(
                'proofs_count' => $left,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
        return array('id' => $id, 'removed' => true);
    }

    public function proofFile(array $context, int $id): array
    {
        $this->access->assertCan($context, 'leads.view');
        $row = $this->model->db()->table('crm_track_proofs')->where('id', $id)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Proof not found.');
        }
        if (!$this->access->isCrmManager($context) && empty($context['is_admin']) && (int) $row['user_id'] !== $this->model->userId($context)) {
            throw new \RuntimeException('Not allowed.', 403);
        }
        $path = (string) ($row['file_path'] ?? '');
        if ($path === '' || !is_file($path)) {
            throw new \RuntimeException('Proof file is missing.', 404);
        }
        return $row;
    }

    public function createJob(array $context, array $payload): array
    {
        $this->assertCanAssign($context);
        if (!$this->model->tableExists('crm_field_assignments')) {
            throw new \RuntimeException('Field assignment table is not ready.', 500);
        }
        $title = trim((string) ($payload['title'] ?? $payload['site_name'] ?? ''));
        $uid = $this->parseUserId($payload['assigned_user_id'] ?? $payload['user_id'] ?? 0);
        if ($title === '') {
            throw new \InvalidArgumentException('Job title is required.');
        }
        if ($uid <= 0) {
            throw new \InvalidArgumentException('Assign the job to an employee.');
        }
        $lat = isset($payload['dest_lat']) && $payload['dest_lat'] !== '' ? (float) $payload['dest_lat'] : null;
        $lng = isset($payload['dest_lng']) && $payload['dest_lng'] !== '' ? (float) $payload['dest_lng'] : null;
        $now = date('Y-m-d H:i:s');
        $planned = trim((string) ($payload['planned_date'] ?? $payload['due_at'] ?? date('Y-m-d')));
        if ($planned !== '' && strlen($planned) === 10) {
            $dueAt = $planned . ' 09:00:00';
        } else {
            $dueAt = $planned !== '' ? $planned : $now;
        }
        $workCode = 'CRM-FLD-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $row = array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'assigned_user_id' => $uid,
            'assigned_by' => $this->model->userId($context),
            'title' => $title,
            'customer_name' => trim((string) ($payload['customer_name'] ?? $payload['client_name'] ?? '')),
            'address' => trim((string) ($payload['address'] ?? '')),
            'dest_lat' => $lat,
            'dest_lng' => $lng,
            'due_at' => $dueAt,
            'notes' => trim((string) ($payload['notes'] ?? '')),
            'status' => 'assigned',
            'created_at' => $now,
        );
        $extra = array(
            'manager_user_id' => $this->parseUserId($payload['manager_user_id'] ?? $this->model->userId($context)),
            'work_type' => trim((string) ($payload['work_type'] ?? 'General')) ?: 'General',
            'work_code' => $workCode,
            'site_name' => trim((string) ($payload['site_name'] ?? '')),
            'planned_date' => strlen($planned) >= 10 ? substr($planned, 0, 10) : date('Y-m-d'),
            'trip_end_date' => trim((string) ($payload['trip_end_date'] ?? $payload['planned_date'] ?? date('Y-m-d'))) ?: null,
            'radius_meters' => (int) ($payload['radius_meters'] ?? 100) ?: 100,
            'priority' => trim((string) ($payload['priority'] ?? 'normal')) ?: 'normal',
        );
        foreach ($extra as $col => $val) {
            if ($this->hasAssignmentCol($col)) {
                $row[$col] = $val;
            }
        }
        $core = array('company_id', 'brand_id', 'assigned_user_id', 'assigned_by', 'title', 'customer_name', 'address', 'dest_lat', 'dest_lng', 'due_at', 'notes', 'status', 'created_at');
        $row = $this->model->stampFactorScope($row, $context, 'crm_field_assignments', array(
            'payload' => isset($payload) && is_array($payload) ? $payload : array(),
        ));
        $clean = array();
        foreach ($row as $col => $val) {
            if (in_array($col, $core, true) || $this->hasAssignmentCol($col) || in_array($col, array('factor_brand_id', 'factor_branch_id'), true)) {
                if (in_array($col, array('factor_brand_id', 'factor_branch_id'), true) && !$this->hasAssignmentCol($col)) {
                    continue;
                }
                $clean[$col] = $val;
            }
        }
        try {
            $this->model->db()->table('crm_field_assignments')->insert($clean);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Could not save field assignment: ' . $e->getMessage());
        }
        $id = (int) $this->model->db()->insertID();
        if ($id <= 0) {
            throw new \RuntimeException('Field assignment did not save.');
        }
        return $this->jobDto($this->model->db()->table('crm_field_assignments')->where('id', $id)->get()->getRowArray() ?: array());
    }

    public function completeJob(array $context, int $id): array
    {
        $this->assertCanTrack($context);
        $job = $this->requireJob($context, $id, true);
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('crm_field_assignments')->where('id', (int) $job['id'])->update(array(
            'status' => 'done',
            'updated_at' => $now,
        ));
        $job['status'] = 'done';
        return $this->jobDto($job);
    }

    public function listJobs(array $context, array $filters = array()): array
    {
        if (!$this->model->tableExists('crm_field_assignments')) {
            return array();
        }
        $b = $this->model->db()->table('crm_field_assignments')->where('company_id', max(1, $this->model->companyId($context)));
        if (!$this->canAssign($context)) {
            $b->groupStart()
                ->where('assigned_user_id', $this->model->userId($context));
            if ($this->hasAssignmentCol('manager_user_id')) {
                $b->orWhere('manager_user_id', $this->model->userId($context));
            }
            $b->groupEnd();
        }
        $tab = strtolower(trim((string) ($filters['tab'] ?? 'all')));
        if ($tab === 'upcoming') {
            $b->whereIn('status', array('open', 'assigned'));
        } elseif ($tab === 'active') {
            $b->whereIn('status', array('in_progress', 'travelling', 'tracking_active', 'at_site'));
        } elseif ($tab === 'completed') {
            $b->whereIn('status', array('done', 'completed'));
        } elseif ($tab === 'review') {
            $b->whereIn('status', array('manager_review', 'failed'));
        } else {
            $b->whereNotIn('status', array('cancelled'));
        }
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $b->groupStart()->like('title', $q)->orLike('customer_name', $q)->orLike('address', $q);
            if ($this->hasAssignmentCol('work_code')) {
                $b->orLike('work_code', $q);
            }
            $b->groupEnd();
        }
        if (!empty($filters['user_id'])) {
            $b->where('assigned_user_id', (int) $filters['user_id']);
        }
        $rows = $b->orderBy('id', 'DESC')->limit(200)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->jobDto($row);
        }
        return $out;
    }

    protected function liveStaff(array $context): array
    {
        if (!$this->model->tableExists('crm_track_sessions')) {
            return array();
        }
        $rows = $this->model->db()->table('crm_track_sessions')
            ->where('company_id', max(1, $this->model->companyId($context)))
            ->where('status', 'active')
            ->orderBy('last_seen_at', 'DESC')
            ->limit(40)
            ->get()
            ->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $dto = $this->sessionDto($row);
            $sid = (int) $row['id'];
            $dto['points'] = $this->model->db()->table('crm_track_points')->where('session_id', $sid)->orderBy('captured_at', 'ASC')->limit(300)->get()->getResultArray();
            $out[] = $dto;
        }
        return $out;
    }

    protected function assignablePeople(array $context): array
    {
        $out = array();
        try {
            $people = (new \App\Services\Sales\SalesEmployeeResolver())->assignable($context);
            foreach ($people as $p) {
                $id = (int) ($p['user_id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $out[] = array(
                    'user_id' => $id,
                    'name' => (string) ($p['name'] ?? $p['employee_name'] ?? ('User #' . $id)),
                    'role' => (string) ($p['role'] ?? ''),
                );
            }
        } catch (\Throwable $e) {
        }
        if (!$out) {
            $uid = $this->model->userId($context);
            if ($uid > 0) {
                $out[] = array(
                    'user_id' => $uid,
                    'name' => $this->model->personLabel($uid) ?: ('User #' . $uid),
                    'role' => '',
                );
            }
        }
        return $out;
    }

    protected function canAssign(array $context): bool
    {
        return !empty($context['is_admin']) || $this->access->isCrmManager($context);
    }

    protected function hasOpenJob(array $context): bool
    {
        if (!$this->model->tableExists('crm_field_assignments')) {
            return false;
        }
        $row = $this->model->db()->table('crm_field_assignments')
            ->where('company_id', max(1, $this->model->companyId($context)))
            ->where('assigned_user_id', $this->model->userId($context))
            ->whereIn('status', array('open', 'assigned', 'in_progress', 'travelling', 'tracking_active', 'at_site'))
            ->get()
            ->getRowArray();
        return (bool) $row;
    }

    protected function assertCanAssign(array $context): void
    {
        $this->access->assertCan($context, 'leads.view');
        if (!$this->canAssign($context)) {
            throw new \RuntimeException('Only managers can assign field work.', 403);
        }
    }

    protected function assertCanTrack(array $context): void
    {
        $this->access->assertCan($context, 'leads.view');
        if ($this->access->isFieldAgent($context) || !empty($context['is_admin']) || $this->canAssign($context) || $this->hasOpenJob($context) || $this->activeSession($context, $this->model->userId($context))) {
            return;
        }
        throw new \RuntimeException('Field tracking is for assigned field staff.', 403);
    }

    protected function assertFieldOrAdmin(array $context): void
    {
        $this->assertCanTrack($context);
    }

    protected function hasSessionCol(string $col): bool
    {
        try {
            return $this->model->db()->fieldExists($col, 'crm_track_sessions');
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function hasAssignmentCol(string $col): bool
    {
        try {
            return $this->model->db()->fieldExists($col, 'crm_field_assignments');
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function parseUserId($raw): int
    {
        if (is_int($raw) || is_float($raw)) {
            return (int) $raw;
        }
        $s = trim((string) $raw);
        if ($s === '') {
            return 0;
        }
        if (ctype_digit($s)) {
            return (int) $s;
        }
        if (preg_match('/(\d+)/', $s, $m)) {
            return (int) $m[1];
        }
        return 0;
    }

    protected function statusLabel(string $status): string
    {
        $map = array(
            'assigned' => 'Assigned',
            'open' => 'Assigned',
            'travelling' => 'Tracking Active',
            'tracking_active' => 'Tracking Active',
            'in_progress' => 'Tracking Active',
            'at_site' => 'At site',
            'manager_review' => 'Manager Review',
            'completed' => 'Completed',
            'done' => 'Completed',
            'failed' => 'Failed',
        );
        return $map[$status] ?? ucwords(str_replace('_', ' ', $status));
    }

    public function startTravel(array $context, int $jobId, array $payload = array()): array
    {
        $this->assertCanTrack($context);
        $job = $this->requireJob($context, $jobId, true);
        $now = date('Y-m-d H:i:s');
        $upd = array('status' => 'travelling', 'updated_at' => $now);
        $trackId = (int) ($payload['tracking_session_id'] ?? 0);
        if ($trackId > 0 && $this->hasAssignmentCol('tracking_session_id')) {
            $upd['tracking_session_id'] = $trackId;
        }
        $this->model->db()->table('crm_field_assignments')->where('id', (int) $job['id'])->update($upd);
        $fresh = $this->jobDto($this->model->db()->table('crm_field_assignments')->where('id', (int) $job['id'])->get()->getRowArray() ?: $job);
        $fresh['tracking_session_id'] = $trackId ?: (int) ($fresh['tracking_session_id'] ?? 0);
        $gps = $payload;
        if (!empty($gps['latitude']) && !empty($fresh['dest_lat'])) {
            $fresh['maps_dir_url'] = 'https://www.google.com/maps/dir/?api=1&origin=' . rawurlencode($gps['latitude'] . ',' . $gps['longitude'])
                . '&destination=' . rawurlencode($fresh['dest_lat'] . ',' . $fresh['dest_lng']) . '&travelmode=driving';
        }
        return $fresh;
    }

    public function checkIn(array $context, int $jobId, array $payload = array()): array
    {
        $this->assertCanTrack($context);
        $job = $this->requireJob($context, $jobId, true);
        $this->model->db()->table('crm_field_assignments')->where('id', (int) $job['id'])->update(array(
            'status' => 'at_site',
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $job['status'] = 'at_site';
        return $this->jobDto($job);
    }

    public function searchPlaces(array $context, string $query, $lat = 0, $lng = 0): array
    {
        $this->access->assertCan($context, 'leads.view');
        $query = trim($query);
        if (strlen($query) < 3) {
            return array();
        }
        $url = 'https://nominatim.openstreetmap.org/search?format=json&limit=8&addressdetails=1&q=' . rawurlencode($query);
        if ($lat && $lng) {
            $url .= '&lat=' . (float) $lat . '&lon=' . (float) $lng;
        }
        $ctx = stream_context_create(array('http' => array(
            'header' => "User-Agent: ArticFox-CRM-FieldOps/1.0\r\nAccept: application/json\r\n",
            'timeout' => 8,
        )));
        $raw = @file_get_contents($url, false, $ctx);
        $rows = $raw ? json_decode($raw, true) : array();
        $out = array();
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $out[] = array(
                    'label' => (string) ($row['display_name'] ?? ''),
                    'lat' => (float) ($row['lat'] ?? 0),
                    'lng' => (float) ($row['lon'] ?? 0),
                );
            }
        }
        return $out;
    }

    public function jobWorkspaceItem(array $context, int $id): array
    {
        $job = $this->requireJob($context, $id, false);
        $dto = $this->jobDto($job);
        $sid = (int) ($job['session_id'] ?? 0);
        $dto['session'] = $sid > 0 ? $this->get($context, $sid) : null;
        $dto['proofs'] = $dto['session']['proofs'] ?? array();
        $dto['points'] = $dto['session']['points'] ?? array();
        if (!$dto['points'] && !empty($job['tracking_session_id'])) {
            $dto['points'] = $this->trackingPoints((int) $job['tracking_session_id']);
        }
        return $dto;
    }

    protected function overviewStats(array $jobs, array $live): array
    {
        $today = 0;
        $active = 0;
        $review = 0;
        $done = 0;
        $day = date('Y-m-d');
        foreach ($jobs as $job) {
            $st = (string) ($job['status'] ?? '');
            $planned = substr((string) ($job['planned_date'] ?? $job['due_at'] ?? ''), 0, 10);
            if ($planned === $day) {
                $today++;
            }
            if (in_array($st, array('travelling', 'tracking_active', 'at_site', 'in_progress'), true)) {
                $active++;
            }
            if (in_array($st, array('manager_review', 'failed'), true)) {
                $review++;
            }
            if (in_array($st, array('completed', 'done'), true)) {
                $done++;
            }
        }
        return array(
            'today' => $today,
            'active' => $active,
            'needs_attention' => $review,
            'completed' => $done,
            'live_now' => count($live),
        );
    }

    protected function startTrackingEngine(array $context, array $job, array $payload): array
    {
        try {
            $svc = new \App\Libraries\ERPTracking\TrackingService();
            $actor = array(
                'brand_id' => max(1, $this->model->brandId($context)),
                'factor_user_id' => $this->model->userId($context),
                'erp_user_id' => $this->model->userId($context),
                'main_user_id' => $this->model->userId($context),
                'display_name' => $this->model->personLabel($this->model->userId($context)),
            );
            $result = $svc->startSession($actor, array(
                'source_module' => 'crm',
                'purpose' => 'field_work',
                'reference_type' => 'crm_field_assignment',
                'reference_id' => (string) ($job['id'] ?? ''),
                'brand_id' => $actor['brand_id'],
                'display_name' => $actor['display_name'],
                'destination_name' => (string) ($job['site_name'] ?? $job['title'] ?? ''),
                'destination_lat' => $job['dest_lat'] ?? null,
                'destination_lng' => $job['dest_lng'] ?? null,
                'destination_radius_meters' => $job['radius_meters'] ?? 100,
                'latitude' => $payload['latitude'] ?? null,
                'longitude' => $payload['longitude'] ?? null,
                'accuracy_meters' => $payload['accuracy'] ?? null,
            ));
            if (!empty($result['success']) && !empty($result['session']['id'])) {
                return array('session_id' => (int) $result['session']['id'], 'session' => $result['session']);
            }
            if (!empty($result['id'])) {
                return array('session_id' => (int) $result['id'], 'session' => $result);
            }
            return $result ?: array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function liveFromTrackingEngine(array $context): array
    {
        try {
            $model = new \App\Models\Tracking\TrackingSessionModel();
            $rows = $model->activeSessions(array(
                'source_module' => 'crm',
                'brand_id' => max(1, $this->model->brandId($context)),
            ), 40);
            $out = array();
            foreach ($rows as $row) {
                $out[] = array(
                    'id' => 'trk-' . (int) $row['id'],
                    'tracking_session_id' => (int) $row['id'],
                    'owner' => (string) ($row['display_name'] ?? ''),
                    'user_id' => (int) ($row['factor_user_id'] ?? $row['erp_user_id'] ?? 0),
                    'status' => 'active',
                    'last_lat' => $row['last_lat'] ?? null,
                    'last_lng' => $row['last_lng'] ?? null,
                    'dest_lat' => $row['destination_lat'] ?? null,
                    'dest_lng' => $row['destination_lng'] ?? null,
                    'dest_address' => (string) ($row['destination_name'] ?? ''),
                    'points' => $this->trackingPoints((int) $row['id']),
                );
            }
            return $out;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function trackingPoints(int $sessionId): array
    {
        if ($sessionId <= 0) {
            return array();
        }
        try {
            $model = new \App\Models\Tracking\TrackingLocationPointModel();
            $rows = $model->routeForSession($sessionId, 300);
            $out = array();
            foreach ($rows as $row) {
                $out[] = array(
                    'lat' => $row['latitude'] ?? $row['lat'] ?? null,
                    'lng' => $row['longitude'] ?? $row['lng'] ?? null,
                    'captured_at' => $row['captured_at'] ?? $row['captured_at_device'] ?? '',
                );
            }
            return $out;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function attachJobToSession(array $context, array $session, array $job): void
    {
        $now = date('Y-m-d H:i:s');
        $upd = array('updated_at' => $now, 'purpose' => (string) ($job['title'] ?? $session['purpose'] ?? 'field_work'));
        if ($this->hasSessionCol('assignment_id')) {
            $upd['assignment_id'] = (int) $job['id'];
            $upd['dest_lat'] = $job['dest_lat'] ?? null;
            $upd['dest_lng'] = $job['dest_lng'] ?? null;
            $upd['dest_address'] = $job['address'] ?? null;
        }
        $this->model->db()->table('crm_track_sessions')->where('id', (int) $session['id'])->update($upd);
        $this->model->db()->table('crm_field_assignments')->where('id', (int) $job['id'])->update(array(
            'status' => 'in_progress',
            'session_id' => (int) $session['id'],
            'updated_at' => $now,
        ));
    }

    protected function requireJob(array $context, int $id, bool $mustOwn): array
    {
        $row = $this->model->db()->table('crm_field_assignments')->where('id', $id)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Field job not found.');
        }
        if ((int) $row['company_id'] !== max(1, $this->model->companyId($context))) {
            throw new \RuntimeException('Not allowed.', 403);
        }
        if ($mustOwn && !$this->canAssign($context) && (int) $row['assigned_user_id'] !== $this->model->userId($context)) {
            throw new \RuntimeException('This job is assigned to someone else.', 403);
        }
        return $row;
    }

    protected function jobDto(array $row): array
    {
        $lat = $row['dest_lat'] ?? null;
        $lng = $row['dest_lng'] ?? null;
        $nav = '';
        if ($lat !== null && $lat !== '' && $lng !== null && $lng !== '') {
            $nav = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($lat . ',' . $lng) . '&travelmode=driving';
        } elseif (!empty($row['address'])) {
            $nav = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode((string) $row['address']) . '&travelmode=driving';
        }
        $status = (string) ($row['status'] ?? 'assigned');
        if ($status === 'open') {
            $status = 'assigned';
        }
        if ($status === 'in_progress') {
            $status = 'tracking_active';
        }
        if ($status === 'done') {
            $status = 'completed';
        }
        $destName = trim((string) ($row['site_name'] ?? '')) ?: (string) ($row['address'] ?? '');
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'assigned_user_id' => (int) ($row['assigned_user_id'] ?? 0),
            'owner' => $this->model->personLabel($row['assigned_user_id'] ?? 0),
            'manager_user_id' => (int) ($row['manager_user_id'] ?? 0),
            'manager' => $this->model->personLabel($row['manager_user_id'] ?? 0),
            'assigned_by' => (int) ($row['assigned_by'] ?? 0),
            'title' => (string) ($row['title'] ?? ''),
            'work_type' => (string) ($row['work_type'] ?? 'General'),
            'work_code' => (string) ($row['work_code'] ?? ('CRM-FLD-' . (int) ($row['id'] ?? 0))),
            'site_name' => (string) ($row['site_name'] ?? ''),
            'customer_name' => (string) ($row['customer_name'] ?? ''),
            'address' => (string) ($row['address'] ?? ''),
            'dest_lat' => $lat,
            'dest_lng' => $lng,
            'planned_date' => (string) ($row['planned_date'] ?? substr((string) ($row['due_at'] ?? ''), 0, 10)),
            'trip_end_date' => (string) ($row['trip_end_date'] ?? ''),
            'due_at' => (string) ($row['due_at'] ?? ''),
            'radius_meters' => (int) ($row['radius_meters'] ?? 100),
            'priority' => (string) ($row['priority'] ?? 'normal'),
            'notes' => (string) ($row['notes'] ?? ''),
            'status' => $status,
            'status_label' => $this->statusLabel($status),
            'session_id' => (int) ($row['session_id'] ?? 0) ?: null,
            'tracking_session_id' => (int) ($row['tracking_session_id'] ?? 0) ?: null,
            'maps_dir_url' => $nav,
            'destination_name' => $destName,
            'osm_url' => ($lat && $lng)
                ? ('https://www.openstreetmap.org/?mlat=' . $lat . '&mlon=' . $lng . '#map=16/' . $lat . '/' . $lng)
                : '',
        );
    }

    protected function activeSession(array $context, int $userId): ?array
    {
        if (!$this->model->tableExists('crm_track_sessions')) {
            return null;
        }
        $row = $this->model->db()->table('crm_track_sessions')
            ->where('company_id', max(1, $this->model->companyId($context)))
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        return $row ?: null;
    }

    protected function requireSession(array $context, int $id, bool $mustOwn): array
    {
        if ($id <= 0) {
            $open = $this->activeSession($context, $this->model->userId($context));
            if ($open) {
                return $open;
            }
            throw new \InvalidArgumentException('Start Field Work tracking first.');
        }
        $row = $this->model->applyTenant($this->model->db()->table('crm_track_sessions'), $context)
            ->where('id', $id)
            ->get()
            ->getRowArray();
        if (!$row) {
            $row = $this->model->db()->table('crm_track_sessions')
                ->where('company_id', max(1, $this->model->companyId($context)))
                ->where('id', $id)
                ->get()
                ->getRowArray();
        }
        if (!$row) {
            throw new \InvalidArgumentException('Tracking session not found.');
        }
        if ($mustOwn && (int) $row['user_id'] !== $this->model->userId($context) && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed.', 403);
        }
        return $row;
    }

    protected function addEvent($sessionId, $type, $title, $message = '', $lat = null, $lng = null, array $payload = array()): void
    {
        try {
            $this->model->db()->table('crm_track_events')->insert(array(
                'session_id' => (int) $sessionId,
                'event_type' => $type,
                'title' => $title,
                'message' => $message,
                'lat' => $lat !== null && $lat !== '' ? (float) $lat : null,
                'lng' => $lng !== null && $lng !== '' ? (float) $lng : null,
                'payload' => $payload ? json_encode($payload) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
        }
    }

    protected function sumDistance(int $sessionId): float
    {
        $rows = $this->model->db()->table('crm_track_points')->select('lat, lng')->where('session_id', $sessionId)->orderBy('id', 'ASC')->get()->getResultArray();
        $sum = 0.0;
        $prev = null;
        foreach ($rows as $row) {
            if ($prev) {
                $sum += $this->haversine((float) $prev['lat'], (float) $prev['lng'], (float) $row['lat'], (float) $row['lng']);
            }
            $prev = $row;
        }
        return round($sum, 2);
    }

    protected function haversine($lat1, $lng1, $lat2, $lng2): float
    {
        $r = 6371000;
        $p1 = deg2rad($lat1);
        $p2 = deg2rad($lat2);
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2) + cos($p1) * cos($p2) * sin($dLng / 2) * sin($dLng / 2);
        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    protected function sessionDto(array $row): array
    {
        $meters = (float) ($row['distance_meters'] ?? 0);
        $start = (string) ($row['started_at'] ?? '');
        $end = (string) ($row['stopped_at'] ?? $row['last_seen_at'] ?? '');
        $mins = 0;
        if ($start) {
            $mins = max(0, (int) round((strtotime($end ?: date('Y-m-d H:i:s')) - strtotime($start)) / 60));
        }
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'user_id' => (int) ($row['user_id'] ?? 0),
            'owner' => $this->model->personLabel($row['user_id'] ?? 0),
            'status' => (string) ($row['status'] ?? ''),
            'purpose' => (string) ($row['purpose'] ?? ''),
            'started_at' => $start,
            'stopped_at' => (string) ($row['stopped_at'] ?? ''),
            'last_lat' => $row['last_lat'] ?? null,
            'last_lng' => $row['last_lng'] ?? null,
            'last_accuracy' => $row['last_accuracy'] ?? null,
            'last_seen_at' => (string) ($row['last_seen_at'] ?? ''),
            'location_state' => (string) ($row['location_state'] ?? ''),
            'distance_meters' => $meters,
            'distance_km' => round($meters / 1000, 2),
            'duration_min' => $mins,
            'points_count' => (int) ($row['points_count'] ?? 0),
            'proofs_count' => (int) ($row['proofs_count'] ?? 0),
            'leads_count' => (int) ($row['leads_count'] ?? 0),
            'assignment_id' => (int) ($row['assignment_id'] ?? 0) ?: null,
            'dest_lat' => $row['dest_lat'] ?? null,
            'dest_lng' => $row['dest_lng'] ?? null,
            'dest_address' => (string) ($row['dest_address'] ?? ''),
            'map_url' => (!empty($row['last_lat']) && !empty($row['last_lng']))
                ? ('https://www.openstreetmap.org/?mlat=' . $row['last_lat'] . '&mlon=' . $row['last_lng'] . '#map=16/' . $row['last_lat'] . '/' . $row['last_lng'])
                : '',
            'maps_dir_url' => (!empty($row['dest_lat']) && !empty($row['dest_lng']))
                ? ('https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($row['dest_lat'] . ',' . $row['dest_lng']) . '&travelmode=driving'
                    . ((!empty($row['last_lat']) && !empty($row['last_lng'])) ? ('&origin=' . rawurlencode($row['last_lat'] . ',' . $row['last_lng'])) : ''))
                : '',
        );
    }

    protected function safeClaims(array $context): array
    {
        try {
            return $this->claims($context);
        } catch (\Throwable $e) {
            return array('items' => array(), 'summary' => array('total' => 0, 'pending' => 0, 'returned' => 0, 'done_amount' => 0, 'draft' => 0));
        }
    }

    public function claims(array $context): array
    {
        $this->ensureClaimsTable();
        $companyId = max(1, $this->model->companyId($context));
        $b = $this->model->db()->table('crm_field_claims')->where('company_id', $companyId);
        if (!$this->canAssign($context)) {
            $b->where('user_id', $this->model->userId($context));
        }
        $rows = $b->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
        $items = array();
        $summary = array('total' => 0, 'pending' => 0, 'returned' => 0, 'done_amount' => 0.0, 'draft' => 0);
        foreach ($rows as $row) {
            $dto = $this->claimDto($row);
            $items[] = $dto;
            $summary['total']++;
            $status = (string) $dto['status'];
            if ($status === 'submitted') {
                $summary['pending']++;
            } elseif ($status === 'returned') {
                $summary['returned']++;
            } elseif ($status === 'draft') {
                $summary['draft']++;
            } elseif ($status === 'done') {
                $summary['done_amount'] += (float) $dto['amount'];
            }
        }
        $summary['done_amount'] = round($summary['done_amount'], 2);
        return array('items' => $this->attachClaimFiles($items), 'summary' => $summary);
    }

    public function createClaim(array $context, array $payload): array
    {
        $this->ensureClaimsTable();
        $title = trim((string) ($payload['title'] ?? ''));
        $amount = (float) ($payload['amount'] ?? 0);
        if ($title === '') {
            throw new \InvalidArgumentException('Claim title is required.');
        }
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Enter an amount greater than zero.');
        }
        $uid = $this->model->userId($context);
        if ($this->canAssign($context) && !empty($payload['user_id'])) {
            $uid = $this->parseUserId($payload['user_id']);
        }
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('crm_field_claims')->insert(array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'user_id' => $uid,
            'assignment_id' => (int) ($payload['assignment_id'] ?? 0) ?: null,
            'claim_no' => 'CRM-EXP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)),
            'title' => $title,
            'category' => trim((string) ($payload['category'] ?? 'Travel')) ?: 'Travel',
            'amount' => round($amount, 2),
            'status' => 'submitted',
            'notes' => trim((string) ($payload['notes'] ?? '')),
            'expense_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($payload['expense_date'] ?? '')) ? (string) $payload['expense_date'] : date('Y-m-d'),
            'created_at' => $now,
        ));
        $id = (int) $this->model->db()->insertID();
        $row = $this->model->db()->table('crm_field_claims')->where('id', $id)->get()->getRowArray() ?: array();
        $dto = $this->claimDto($row);
        $dto['files'] = array();
        return $dto;
    }

    public function addClaimFile(array $context, int $claimId, $file): array
    {
        $this->ensureClaimsTable();
        $claim = $this->model->db()->table('crm_field_claims')->where('id', $claimId)->get()->getRowArray();
        if (!$claim || (int) $claim['company_id'] !== max(1, $this->model->companyId($context))) {
            throw new \InvalidArgumentException('Expense claim not found.');
        }
        $uid = $this->model->userId($context);
        if (!$this->canAssign($context) && (int) $claim['user_id'] !== $uid) {
            throw new \RuntimeException('Not allowed.', 403);
        }
        if (!$file || !is_object($file) || !$file->isValid()) {
            throw new \InvalidArgumentException('Choose an invoice or payment photo to upload.');
        }
        $ext = strtolower((string) (method_exists($file, 'getClientExtension') ? $file->getClientExtension() : $file->getExtension()));
        $blocked = array('php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'js', 'html', 'htm', 'svg', 'sh', 'ps1');
        if ($ext === '' || in_array($ext, $blocked, true)) {
            throw new \InvalidArgumentException('This file type cannot be uploaded.');
        }
        $dir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'crm_claims';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $original = (string) (method_exists($file, 'getClientName') ? $file->getClientName() : $file->getName());
        $original = trim(str_replace(array('\\', '/', "\0"), '', $original));
        if ($original === '') {
            $original = 'document.' . $ext;
        }
        $stored = 'c' . $claimId . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $file->move($dir, $stored);
        $mime = (string) $file->getClientMimeType();
        $kind = (strpos($mime, 'image/') === 0) ? 'payment' : ((strpos($mime, 'pdf') !== false || $ext === 'pdf') ? 'invoice' : 'document');
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('crm_field_claim_files')->insert(array(
            'claim_id' => $claimId,
            'company_id' => (int) $claim['company_id'],
            'user_id' => $uid,
            'original_name' => substr($original, 0, 180),
            'file_name' => $stored,
            'file_path' => $dir . DIRECTORY_SEPARATOR . $stored,
            'mime' => substr($mime, 0, 80),
            'kind' => $kind,
            'created_at' => $now,
        ));
        $id = (int) $this->model->db()->insertID();
        $row = $this->model->db()->table('crm_field_claim_files')->where('id', $id)->get()->getRowArray() ?: array();
        return $this->claimFileDto($row);
    }

    public function claimFile(array $context, int $id): array
    {
        $this->access->assertCan($context, 'leads.view');
        $this->ensureClaimsTable();
        $row = $this->model->db()->table('crm_field_claim_files')->where('id', $id)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Document not found.');
        }
        if (!$this->canAssign($context) && (int) $row['user_id'] !== $this->model->userId($context)) {
            throw new \RuntimeException('Not allowed.', 403);
        }
        $path = (string) ($row['file_path'] ?? '');
        if ($path === '' || !is_file($path)) {
            throw new \RuntimeException('Document file is missing.', 404);
        }
        return $row;
    }

    public function updateClaim(array $context, int $id, array $payload): array
    {
        $this->assertCanAssign($context);
        $this->ensureClaimsTable();
        $row = $this->model->db()->table('crm_field_claims')->where('id', $id)->get()->getRowArray();
        if (!$row || (int) $row['company_id'] !== max(1, $this->model->companyId($context))) {
            throw new \InvalidArgumentException('Expense claim not found.');
        }
        $status = strtolower(trim((string) ($payload['status'] ?? 'done')));
        if (!in_array($status, array('draft', 'submitted', 'returned', 'done', 'rejected'), true)) {
            throw new \InvalidArgumentException('Choose a valid claim status.');
        }
        $this->model->db()->table('crm_field_claims')->where('id', $id)->update(array(
            'status' => $status,
            'review_note' => trim((string) ($payload['review_note'] ?? '')),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $row['status'] = $status;
        return $this->claimDto($row);
    }

    public function reviewJob(array $context, int $id, array $payload): array
    {
        $this->assertCanAssign($context);
        $job = $this->requireJob($context, $id, false);
        $decision = strtolower(trim((string) ($payload['decision'] ?? 'approve')));
        $status = $decision === 'return' ? 'assigned' : 'done';
        $this->model->db()->table('crm_field_assignments')->where('id', (int) $job['id'])->update(array(
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $job['status'] = $status;
        return $this->jobDto($job);
    }

    protected function ensureClaimsTable(): void
    {
        $createdClaims = false;
        if (!$this->model->tableExists('crm_field_claims')) {
            $createdClaims = true;
        }
        $this->model->db()->query("CREATE TABLE IF NOT EXISTS `crm_field_claims` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `company_id` INT UNSIGNED NOT NULL DEFAULT 1,
            `brand_id` INT UNSIGNED NOT NULL DEFAULT 1,
            `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `assignment_id` INT UNSIGNED NULL,
            `claim_no` VARCHAR(40) NOT NULL,
            `title` VARCHAR(180) NOT NULL,
            `category` VARCHAR(80) NOT NULL DEFAULT 'Travel',
            `amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
            `status` VARCHAR(20) NOT NULL DEFAULT 'submitted',
            `notes` VARCHAR(500) NULL,
            `review_note` VARCHAR(500) NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `idx_crm_field_claims` (`company_id`, `user_id`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (!$this->model->tableExists('crm_field_claim_files')) {
            $this->model->db()->query("CREATE TABLE IF NOT EXISTS `crm_field_claim_files` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `claim_id` INT UNSIGNED NOT NULL,
                `company_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `original_name` VARCHAR(180) NOT NULL,
                `file_name` VARCHAR(180) NOT NULL,
                `file_path` VARCHAR(500) NOT NULL,
                `mime` VARCHAR(80) NULL,
                `kind` VARCHAR(20) NOT NULL DEFAULT 'document',
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_crm_claim_files` (`claim_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (method_exists($this->model->db(), 'resetDataCache')) {
            $this->model->db()->resetDataCache();
        }
        if ($this->model->tableExists('crm_field_claims') && !$this->model->db()->fieldExists('expense_date', 'crm_field_claims')) {
            $this->model->db()->query("ALTER TABLE `crm_field_claims` ADD COLUMN `expense_date` DATE NULL");
            if (method_exists($this->model->db(), 'resetDataCache')) {
                $this->model->db()->resetDataCache();
            }
        }
        if ($createdClaims) {
            $this->seedClaimsIfEmpty();
        }
    }

    protected function seedClaimsIfEmpty(): void
    {
        $count = (int) $this->model->db()->table('crm_field_claims')->countAllResults();
        if ($count > 0) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $rows = array(
            array(177, 'CRM-EXP-DEMO-1', 'Himayat Nagar local travel', 'Travel', 850, 'draft', 'Auto fare and parking for the client visit.'),
            array(219, 'CRM-EXP-DEMO-2', 'Charminar site travel', 'Local travel', 640, 'submitted', 'Waiting for manager review.'),
            array(347, 'CRM-EXP-DEMO-3', 'Abids delivery expense', 'Delivery', 420, 'done', 'Checked with the completed delivery visit.'),
        );
        foreach ($rows as $row) {
            $this->model->db()->table('crm_field_claims')->insert(array(
                'company_id' => 1,
                'brand_id' => 1,
                'user_id' => $row[0],
                'claim_no' => $row[1],
                'title' => $row[2],
                'category' => $row[3],
                'amount' => $row[4],
                'status' => $row[5],
                'notes' => $row[6],
                'created_at' => $now,
            ));
        }
    }

    protected function claimDto(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'claim_no' => (string) ($row['claim_no'] ?? ''),
            'user_id' => (int) ($row['user_id'] ?? 0),
            'owner' => $this->model->personLabel($row['user_id'] ?? 0),
            'assignment_id' => (int) ($row['assignment_id'] ?? 0) ?: null,
            'title' => (string) ($row['title'] ?? ''),
            'category' => (string) ($row['category'] ?? 'Travel'),
            'amount' => (float) ($row['amount'] ?? 0),
            'status' => (string) ($row['status'] ?? 'submitted'),
            'notes' => (string) ($row['notes'] ?? ''),
            'expense_date' => (string) ($row['expense_date'] ?? ''),
            'review_note' => (string) ($row['review_note'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'files' => array(),
        );
    }

    protected function attachClaimFiles(array $items): array
    {
        if (!$items || !$this->model->tableExists('crm_field_claim_files')) {
            return $items;
        }
        $ids = array();
        foreach ($items as $item) {
            $ids[] = (int) ($item['id'] ?? 0);
        }
        $ids = array_values(array_filter($ids));
        if (!$ids) {
            return $items;
        }
        $rows = $this->model->db()->table('crm_field_claim_files')->whereIn('claim_id', $ids)->orderBy('id', 'ASC')->get()->getResultArray();
        $byClaim = array();
        foreach ($rows as $row) {
            $byClaim[(int) $row['claim_id']][] = $this->claimFileDto($row);
        }
        foreach ($items as $i => $item) {
            $items[$i]['files'] = $byClaim[(int) ($item['id'] ?? 0)] ?? array();
        }
        return $items;
    }

    protected function claimFileDto(array $row): array
    {
        $id = (int) ($row['id'] ?? 0);
        $kind = (string) ($row['kind'] ?? 'document');
        $label = $kind === 'payment' ? 'Payment photo' : ($kind === 'invoice' ? 'Invoice' : 'Document');
        return array(
            'id' => $id,
            'claim_id' => (int) ($row['claim_id'] ?? 0),
            'original_name' => (string) ($row['original_name'] ?? $row['file_name'] ?? ''),
            'mime' => (string) ($row['mime'] ?? ''),
            'kind' => $kind,
            'kind_label' => $label,
            'url' => $id ? ('field-tracking/claims/files/' . $id) : '',
        );
    }

    protected function proofDto(array $row): array
    {
        $id = (int) ($row['id'] ?? 0);
        return array(
            'id' => $id,
            'session_id' => (int) ($row['session_id'] ?? 0),
            'lead_id' => (int) ($row['lead_id'] ?? 0) ?: null,
            'file_name' => (string) ($row['file_name'] ?? ''),
            'mime' => (string) ($row['mime'] ?? ''),
            'lat' => $row['lat'] ?? null,
            'lng' => $row['lng'] ?? null,
            'note' => (string) ($row['note'] ?? ''),
            'captured_at' => (string) ($row['captured_at'] ?? ''),
            'url' => $id ? ('field-tracking/proofs/' . $id . '/file') : '',
        );
    }
}
