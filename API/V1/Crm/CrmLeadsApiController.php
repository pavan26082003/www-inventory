<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Models\Crm\CrmLeadModel;
use App\Services\Crm\CrmLeadClaimService;
use App\Services\Sales\SalesLeadService;

class CrmLeadsApiController extends CrmBaseController
{
    public function index()
    {
        try {
            $context = $this->getSalesContext();
            $filters = $this->crmFilters();
            $filters['origin_module'] = 'crm';
            try {
                (new \App\Services\Sales\SalesCrmSampleService())->seedLeadsIfEmpty($context);
            } catch (\Throwable $e) {
            }
            $svc = new SalesLeadService();
            $claim = new CrmLeadClaimService();
            $model = new CrmLeadModel();
            $builder = $model->db()->table('sales_leads');
            $model->applyTenant($builder, $context);
            if ($model->db()->fieldExists('origin_module', 'sales_leads')) {
                $builder->where('origin_module', 'crm');
            }
            if (!empty($filters['status'])) {
                $builder->where('status', $filters['status']);
            }
            if (!empty($filters['source'])) {
                $builder->where('source', $filters['source']);
            }
            if (!empty($filters['q'])) {
                $q = trim((string) $filters['q']);
                $builder->groupStart()
                    ->like('company_name', $q)
                    ->orLike('name', $q)
                    ->orLike('lead_no', $q)
                    ->orLike('email', $q)
                    ->orLike('phone', $q)
                    ->groupEnd();
            }
            $view = strtolower((string) ($filters['view'] ?? ($filters['queue'] ?? '')));
            if ($view === 'available') {
                if ($model->db()->fieldExists('contacted_by', 'sales_leads')) {
                    $builder->where('(contacted_by IS NULL OR contacted_by = 0)', null, false);
                }
            } elseif ($view === 'mine') {
                $uid = (int) ($context['user_id'] ?? 0);
                if ($model->db()->fieldExists('contacted_by', 'sales_leads')) {
                    $builder->groupStart()->where('contacted_by', $uid)->orWhere('owner_user_id', $uid)->groupEnd();
                } else {
                    $builder->where('owner_user_id', $uid);
                }
            } else {
                $scope = strtolower((string) ($context['access_scope'] ?? 'own'));
                $wide = !empty($context['is_admin'])
                    || in_array($scope, array('organisation', 'company', 'all', 'admin', 'team', 'territory'), true);
                if (!$wide) {
                    $uid = (int) ($context['user_id'] ?? 0);
                    $builder->groupStart()->where('owner_user_id', $uid);
                    if ($model->db()->fieldExists('contacted_by', 'sales_leads')) {
                        $builder->orWhere('contacted_by', $uid);
                    }
                    $builder->groupEnd();
                } else {
                    $claim->applyVisibility($builder, $context);
                }
            }
            $builder->orderBy('id', 'DESC')->limit(200);
            $rows = $builder->get()->getResultArray();
            $items = array();
            $ownerIds = array();
            foreach ($rows as $row) {
                $dto = $svc->toInquiry($row, false);
                $items[] = $svc->enrichCrmLeadDto($context, $dto, false);
                $ownerIds[] = (int) ($row['owner_user_id'] ?? 0);
            }
            $names = $model->personLabels($ownerIds);
            foreach ($items as $i => $dto) {
                $oid = (int) ($dto['owner_user_id'] ?? 0);
                if ($oid > 0 && !empty($names[$oid])) {
                    $items[$i]['owner'] = $names[$oid];
                } elseif ($oid <= 0) {
                    $items[$i]['owner'] = 'Unassigned';
                } else {
                    $items[$i]['owner'] = 'Unmapped owner';
                }
            }
            return $this->crmJsonSuccess(array(
                'items' => $items,
                'total' => count($items),
                'scope' => array(
                    'factor_brand_id' => (string) ($context['factor_brand_id'] ?? ''),
                    'factor_branch_id' => (string) ($context['factor_branch_id'] ?? ''),
                    'branch_scope' => (string) ($context['branch_scope'] ?? ''),
                    'company_id' => (int) ($context['company_id'] ?? 0),
                ),
            ));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function create()
    {
        try {
            $payload = $this->crmPayload();
            $payload['origin_module'] = 'crm';
            $svc = new SalesLeadService();
            $dto = $svc->create($this->getSalesContext(), $payload);
            return $this->crmJsonSuccess(
                $svc->enrichCrmLeadDto($this->getSalesContext(), $dto, false),
                'CRM lead created.'
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            $svc = new SalesLeadService();
            $row = $svc->findByRef($this->getSalesContext(), $id);
            if (!$row) {
                return $this->crmJsonError('Lead not found.', 404);
            }
            $dto = $svc->toInquiry($row);
            return $this->crmJsonSuccess($svc->enrichCrmLeadDto($this->getSalesContext(), $dto, true));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function status($id = '')
    {
        try {
            $svc = new SalesLeadService();
            $row = $svc->findByRef($this->getSalesContext(), $id);
            if (!$row) {
                return $this->crmJsonError('Lead not found.', 404);
            }
            $dto = $svc->updateStatus($this->getSalesContext(), (int) $row['id'], $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Lead status updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function contact($id = '')
    {
        try {
            $svc = new SalesLeadService();
            $row = $svc->findByRef($this->getSalesContext(), $id);
            if (!$row) {
                return $this->crmJsonError('Lead not found.', 404);
            }
            $result = (new CrmLeadClaimService())->contactLead($this->getSalesContext(), (int) $row['id']);
            if (empty($result['success'])) {
                return $this->crmJsonError((string) ($result['message'] ?? 'Lead already claimed.'), 409, $result);
            }
            $fresh = $svc->findByRef($this->getSalesContext(), (int) $row['id']);
            $dto = $svc->enrichCrmLeadDto($this->getSalesContext(), $svc->toInquiry($fresh ?: $row), true);
            return $this->crmJsonSuccess($dto, (string) ($result['message'] ?? 'Lead contacted.'));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
