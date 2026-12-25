<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesApprovalService;
use App\Services\Sales\SalesAuditService;
use App\Services\Sales\SalesChannelService;
use App\Services\Sales\SalesCollectionService;
use App\Services\Sales\SalesEmployeeDirectoryService;
use App\Services\Sales\SalesForecastService;
use App\Services\Sales\SalesIncentiveService;
use App\Services\Sales\SalesIntegrationService;
use App\Services\Sales\SalesOrderService;
use App\Services\Sales\SalesRoleService;
use App\Services\Sales\SalesTargetService;
use App\Services\Sales\SalesTerritoryService;
use App\Services\Sales\SalesVisitService;
use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesCatalogService;

class SalesModuleApiController extends SalesBaseController
{
    public function employees()
    {
        try {
            $access = new \App\Services\Sales\SalesAccessService();
            $access->assertCan($this->getSalesContext(), 'employees.view');
            return $this->salesJsonSuccess((new SalesEmployeeDirectoryService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function employeeDirectory()
    {
        try {
            $this->assertSalesDirectoryAdmin();
            return $this->salesJsonSuccess((new \App\Services\Sales\SalesFactorEmployeeDirectoryService())->page($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function verifyEmployeeFactor()
    {
        try {
            $this->assertSalesDirectoryAdmin();
            $result = (new \App\Services\Sales\SalesFactorEmployeeDirectoryService())->verify(
                $this->getSalesContext(),
                $this->salesPayload()
            );
            return $this->salesJsonSuccess($result, (string) ($result['message'] ?? 'Factor verification complete.'));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveEmployeeDirectory()
    {
        try {
            $this->assertSalesDirectoryAdmin();
            $result = (new \App\Services\Sales\SalesFactorEmployeeDirectoryService())->save($this->getSalesContext(), $this->salesPayload());
            if (empty($result['success'])) {
                return $this->salesJsonError((string) ($result['message'] ?? 'Employee could not be saved.'), 422, $result);
            }
            return $this->salesJsonSuccess($result, (string) ($result['message'] ?? 'Employee saved.'));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function inviteEmployeeDirectory()
    {
        try {
            $this->assertSalesDirectoryAdmin();
            $result = (new \App\Services\Sales\SalesFactorEmployeeDirectoryService())->sendInvitation($this->getSalesContext(), $this->salesPayload());
            if (empty($result['success'])) {
                return $this->salesJsonError((string) ($result['message'] ?? 'Invitation email could not be delivered.'), 422, $result);
            }
            return $this->salesJsonSuccess($result, (string) ($result['message'] ?? 'Invitation sent.'));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function updateEmployeeDirectory()
    {
        try {
            $this->assertSalesDirectoryAdmin();
            $result = (new \App\Services\Sales\SalesFactorEmployeeDirectoryService())->update($this->getSalesContext(), $this->salesPayload());
            if (empty($result['success'])) {
                return $this->salesJsonError((string) ($result['message'] ?? 'Employee could not be updated.'), 422, $result);
            }
            return $this->salesJsonSuccess($result, (string) ($result['message'] ?? 'Employee updated.'));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function removeEmployeeDirectory()
    {
        try {
            $this->assertSalesDirectoryAdmin();
            $result = (new \App\Services\Sales\SalesFactorEmployeeDirectoryService())->remove($this->getSalesContext(), $this->salesPayload());
            if (empty($result['success'])) {
                return $this->salesJsonError((string) ($result['message'] ?? 'Employee could not be removed.'), 422, $result);
            }
            return $this->salesJsonSuccess($result, (string) ($result['message'] ?? 'Employee removed.'));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function employeeAccessOptions()
    {
        try {
            $this->assertSalesDirectoryAdmin();
            $result = (new \App\Services\Sales\SalesFactorEmployeeDirectoryService())->accessOptions($this->getSalesContext(), $this->salesPayload());
            if (empty($result['success'])) {
                return $this->salesJsonError((string) ($result['message'] ?? 'Branch access could not be loaded.'), 422, $result);
            }
            return $this->salesJsonSuccess($result, 'Branch access loaded.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveEmployeeAccess()
    {
        try {
            $this->assertSalesDirectoryAdmin();
            $result = (new \App\Services\Sales\SalesFactorEmployeeDirectoryService())->saveAccess($this->getSalesContext(), $this->salesPayload());
            if (empty($result['success'])) {
                return $this->salesJsonError((string) ($result['message'] ?? 'Branch access could not be saved.'), 422, $result);
            }
            return $this->salesJsonSuccess($result, (string) ($result['message'] ?? 'Branch access saved.'));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    private function assertSalesDirectoryAdmin(): void
    {
        $context = $this->getSalesContext();
        $role = strtolower((string) ($context['role_key'] ?? ''));
        if (in_array($role, array('owner', 'admin', 'sales_admin'), true)) {
            return;
        }
        $perms = isset($context['permissions']) && is_array($context['permissions']) ? $context['permissions'] : array();
        foreach (array('*', 'sales.*', 'settings.manage', 'employees.view') as $key) {
            if (in_array($key, $perms, true)) {
                return;
            }
        }
        $access = new \App\Services\Sales\SalesAccessService();
        if ($access->can($context, 'sales.*') || $access->can($context, 'employees.view')) {
            return;
        }
        throw new \RuntimeException('Only a Sales owner or administrator can manage the employee directory.', 403);
    }

    public function roles()
    {
        try {
            return $this->salesJsonSuccess((new SalesRoleService())->listRoles($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function permissions()
    {
        try {
            return $this->salesJsonSuccess((new SalesRoleService())->listPermissions($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function assignRole()
    {
        try {
            $payload = $this->salesPayload();
            return $this->salesJsonSuccess(
                (new SalesRoleService())->assign(
                    $this->getSalesContext(),
                    (int) ($payload['user_id'] ?? 0),
                    (int) ($payload['role_id'] ?? 0)
                ),
                'Role assigned.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function teams()
    {
        try {
            return $this->salesJsonSuccess((new SalesTerritoryService())->listTeams($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function territories()
    {
        try {
            return $this->salesJsonSuccess((new SalesTerritoryService())->listTerritories($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function orgUnits()
    {
        try {
            return $this->salesJsonSuccess((new SalesTerritoryService())->listOrgUnits($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function targets()
    {
        try {
            return $this->salesJsonSuccess((new SalesTargetService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function forecasts()
    {
        try {
            return $this->salesJsonSuccess((new SalesForecastService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function performance()
    {
        try {
            return $this->salesJsonSuccess((new \App\Services\Sales\SalesPerformanceService())->leaderboard($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function visits()
    {
        try {
            return $this->salesJsonSuccess((new SalesVisitService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function checkIn()
    {
        try {
            return $this->salesJsonSuccess((new SalesVisitService())->checkIn($this->getSalesContext(), $this->salesPayload()), 'Checked in.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function checkOut()
    {
        try {
            return $this->salesJsonSuccess((new SalesVisitService())->checkOut($this->getSalesContext(), $this->salesPayload()), 'Checked out.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function products()
    {
        try {
            $catalog = new SalesCatalogService();
            $kind = trim((string) ($this->request->getGet('kind') ?: 'goods'));
            $items = $catalog->listProducts($this->getSalesContext(), null, $kind);
            return $this->salesJsonSuccess(array('items' => $items, 'total' => count($items)));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function product($ref = '')
    {
        try {
            return $this->salesJsonSuccess((new SalesCatalogService())->showProduct($this->getSalesContext(), rawurldecode((string) $ref)));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function createProduct()
    {
        try {
            return $this->salesJsonSuccess((new SalesCatalogService())->createProduct($this->getSalesContext(), $this->salesPayload()), 'Product added.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function savePriceBook($ref = '')
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesCatalogService())->savePriceBook($this->getSalesContext(), $ref, $this->salesPayload()),
                'Price book updated.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function priceBooks()
    {
        try {
            $catalog = new SalesCatalogService();
            $items = $catalog->listPriceBooks($this->getSalesContext());
            return $this->salesJsonSuccess(array('items' => $items, 'total' => count($items)));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function contacts()
    {
        try {
            $model = new SalesBaseModel();
            if (!$model->tableExists('sales_contacts')) {
                return $this->salesJsonSuccess(array('items' => array(), 'total' => 0));
            }
            $builder = $model->db()->table('sales_contacts');
            $model->applyTenant($builder, $this->getSalesContext());
            return $this->salesJsonSuccess($model->paginateQuery($builder->orderBy('id', 'DESC'), (int) ($this->salesFilters()['page'] ?? 1), 50));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function approvals()
    {
        try {
            return $this->salesJsonSuccess((new SalesApprovalService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function approve($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesApprovalService())->decide($this->getSalesContext(), (int) $id, 'approve', (string) ($this->salesPayload()['comments'] ?? '')), 'Approved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function reject($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesApprovalService())->decide($this->getSalesContext(), (int) $id, 'reject', (string) ($this->salesPayload()['comments'] ?? '')), 'Rejected.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function collections()
    {
        try {
            return $this->salesJsonSuccess((new SalesCollectionService())->listPayments($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function fulfilment()
    {
        try {
            return $this->salesJsonSuccess((new SalesOrderService())->listDeliveries($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function deliveries()
    {
        return $this->fulfilment();
    }

    public function incentives()
    {
        try {
            return $this->salesJsonSuccess((new SalesIncentiveService())->list($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function channelPartners()
    {
        try {
            return $this->salesJsonSuccess((new SalesChannelService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function auditLogs()
    {
        try {
            $access = new \App\Services\Sales\SalesAccessService();
            $access->assertCan($this->getSalesContext(), 'audit.view');
            return $this->salesJsonSuccess((new SalesAuditService())->list($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function ingest()
    {
        try {
            $key = (string) ($this->request->getHeaderLine('Idempotency-Key') ?: ($this->salesPayload()['idempotency_key'] ?? ''));
            return $this->salesJsonSuccess(
                (new SalesIntegrationService())->ingestExternalInquiry($this->getSalesContext(), $this->salesPayload(), $key),
                'External inquiry ingested.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
