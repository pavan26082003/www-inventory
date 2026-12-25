<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesVisitService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAuditService */
    protected $audit;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->audit = new SalesAuditService($this->model);
        $this->access = new SalesAccessService();
    }

    public function list(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'visits.view');
        if (!$this->model->tableExists('sales_visits')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_visits');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        $builder->orderBy('id', 'DESC');
        return $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
    }

    public function checkIn(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'visits.create');
        $userId = $this->model->userId($context);
        $now = date('Y-m-d H:i:s');
        $lat = $this->coord($payload['lat'] ?? $payload['latitude'] ?? null);
        $lng = $this->coord($payload['lng'] ?? $payload['longitude'] ?? null);
        $geofenceValid = ($lat !== null && $lng !== null) ? 1 : 0;

        $visitId = (int) ($payload['visit_id'] ?? 0);
        if ($visitId <= 0 && $this->model->tableExists('sales_visits')) {
            $this->model->db()->table('sales_visits')->insert(array(
                'visit_no' => $this->model->nextNumber($context, 'VIS', 'VIS-'),
                'company_id' => max(1, $this->model->companyId($context)),
                'brand_id' => max(1, $this->model->brandId($context)),
                'deal_id' => (int) ($payload['deal_id'] ?? 0) ?: null,
                'purpose' => (string) ($payload['notes'] ?? $payload['purpose'] ?? 'Field check-in'),
                'owner_user_id' => $userId,
                'status' => 'In Progress',
                'planned_at' => $now,
                'created_by' => $userId,
                'created_at' => $now,
            ));
            $visitId = (int) $this->model->db()->insertID();
        }

        $this->model->db()->table('sales_checkins')->insert(array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'visit_id' => $visitId ?: null,
            'deal_id' => (int) ($payload['deal_id'] ?? 0) ?: null,
            'owner_user_id' => $userId,
            'check_in_at' => $now,
            'location_lat' => $lat,
            'location_lng' => $lng,
            'is_geofence_valid' => $geofenceValid,
            'purpose' => (string) ($payload['purpose'] ?? 'Field check-in'),
            'notes' => (string) ($payload['notes'] ?? ''),
            'created_at' => $now,
        ));
        $id = (int) $this->model->db()->insertID();
        $this->audit->log($context, 'visit', $id, 'create', null, array('check_in_at' => $now, 'server_time' => true));
        return array('id' => $id, 'visit_id' => $visitId, 'check_in_at' => $now, 'geofence_valid' => (bool) $geofenceValid);
    }

    public function checkOut(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'visits.edit');
        $id = (int) ($payload['checkin_id'] ?? $payload['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        $row = $this->model->db()->table('sales_checkins')->where('id', $id)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Check-in not found.');
        }
        if ((int) $row['owner_user_id'] !== $this->model->userId($context) && !$this->access->can($context, 'sales.*')) {
            throw new \RuntimeException('Not allowed.', 403);
        }
        $start = strtotime((string) $row['check_in_at']);
        $minutes = $start ? max(0, (int) floor((strtotime($now) - $start) / 60)) : 0;
        $this->model->db()->table('sales_checkins')->where('id', $id)->update(array(
            'check_out_at' => $now,
            'duration_minutes' => $minutes,
            'checkout_lat' => $this->coord($payload['lat'] ?? null),
            'checkout_lng' => $this->coord($payload['lng'] ?? null),
        ));
        $this->audit->log($context, 'visit', $id, 'update', $row, array('check_out_at' => $now));
        return array('id' => $id, 'check_out_at' => $now, 'duration_minutes' => $minutes);
    }

    protected function coord($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $n = (float) $value;
        if ($n < -180 || $n > 180) {
            return null;
        }
        return number_format($n, 7, '.', '');
    }
}
