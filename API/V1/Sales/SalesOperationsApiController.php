<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesAssignmentService;
use App\Services\Sales\SalesCommercialService;
use App\Services\Sales\SalesFulfilmentService;
use App\Services\Sales\SalesOperationsService;

/**
 * Role workspaces, assigned tasks, and additive commercial objects.
 */
class SalesOperationsApiController extends SalesBaseController
{
    protected function ops(): SalesOperationsService
    {
        return new SalesOperationsService();
    }

    public function dashboard()
    {
        try {
            return $this->salesJsonSuccess($this->ops()->dashboard($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function tasks()
    {
        try {
            $filters = $this->salesFilters();
            $filters['view'] = trim((string) ($this->request->getGet('view') ?: ''));
            $filters['employee'] = (int) ($this->request->getGet('employee') ?: 0);
            $filters['priority'] = trim((string) ($this->request->getGet('priority') ?: ''));
            $filters['entity'] = trim((string) ($this->request->getGet('entity') ?: ''));
            $filters['overdue'] = trim((string) ($this->request->getGet('overdue') ?: ''));
            return $this->salesJsonSuccess($this->ops()->listTasks($this->getSalesContext(), $filters));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function createTask()
    {
        try {
            return $this->salesJsonSuccess($this->ops()->createTask($this->getSalesContext(), $this->salesPayload()), 'Task assigned.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function showTask($id)
    {
        try {
            return $this->salesJsonSuccess($this->ops()->getTask($this->getSalesContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function taskAction($id, $action)
    {
        try {
            return $this->salesJsonSuccess($this->ops()->actOnTask($this->getSalesContext(), (int) $id, (string) $action, $this->salesPayload()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function workbench()
    {
        try {
            return $this->salesJsonSuccess($this->ops()->workbench($this->getSalesContext(), array(
                'team' => trim((string) ($this->request->getGet('team') ?: '')),
                'role' => trim((string) ($this->request->getGet('role') ?: '')),
                'employee' => (int) ($this->request->getGet('employee') ?: 0),
                'workload' => trim((string) ($this->request->getGet('workload') ?: '')),
                'overdue' => trim((string) ($this->request->getGet('overdue') ?: '')),
            )));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function employee($id)
    {
        try {
            return $this->salesJsonSuccess($this->ops()->employeeDetail($this->getSalesContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function orderContext($ref)
    {
        try {
            return $this->salesJsonSuccess((new SalesCommercialService())->orderContext($this->getSalesContext(), rawurldecode((string) $ref)));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function assignees()
    {
        try {
            return $this->salesJsonSuccess((new SalesAssignmentService())->assignees($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function assign()
    {
        try {
            return $this->salesJsonSuccess((new SalesAssignmentService())->assign($this->getSalesContext(), $this->salesPayload()), 'Assigned.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function queues()
    {
        try {
            return $this->salesJsonSuccess((new SalesAssignmentService())->queues($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function pending()
    {
        try {
            return $this->salesJsonSuccess((new SalesAssignmentService())->pendingDesk($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function related()
    {
        try {
            return $this->salesJsonSuccess((new SalesAssignmentService())->relatedOptions($this->getSalesContext(), (string) $this->request->getGet('type')));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveTarget()
    {
        try {
            return $this->salesJsonSuccess((new SalesAssignmentService())->saveTarget($this->getSalesContext(), $this->salesPayload()), 'Target saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function fulfilmentBoard()
    {
        try {
            return $this->salesJsonSuccess((new SalesAssignmentService())->fulfilmentBoard($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function delivery($ref = '')
    {
        try {
            return $this->salesJsonSuccess((new SalesFulfilmentService())->workspace($this->getSalesContext(), rawurldecode((string) $ref)));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveDelivery($ref = '')
    {
        try {
            $file = $this->request->getFile('pod');
            return $this->salesJsonSuccess(
                (new SalesFulfilmentService())->save($this->getSalesContext(), rawurldecode((string) $ref), $this->salesPayload(), $file),
                'Delivery saved.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function deliveryPod($ref = '')
    {
        try {
            $file = (new SalesFulfilmentService())->podFile($this->getSalesContext(), rawurldecode((string) $ref));
            return $this->response->download($file['path'], null)->setFileName($file['name']);
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function collectionBoard()
    {
        try {
            return $this->salesJsonSuccess((new SalesAssignmentService())->collectionBoard($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function settings()
    {
        try {
            return $this->salesJsonSuccess($this->ops()->settings($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveSetting()
    {
        try {
            $payload = $this->salesPayload();
            return $this->salesJsonSuccess($this->ops()->saveSetting(
                $this->getSalesContext(),
                (string) ($payload['setting_key'] ?? ''),
                (string) ($payload['setting_value'] ?? '')
            ), 'Setting saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveApprovalRule()
    {
        try {
            return $this->salesJsonSuccess($this->ops()->saveApprovalRule($this->getSalesContext(), $this->salesPayload()), 'Approval rule saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function purchaseOrders()
    {
        try {
            return $this->salesJsonSuccess($this->ops()->listPurchaseOrders($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function createPurchaseOrder()
    {
        try {
            return $this->salesJsonSuccess($this->ops()->createPurchaseOrder($this->getSalesContext(), $this->salesPayload()), 'Customer PO saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function contracts()
    {
        try {
            return $this->salesJsonSuccess($this->ops()->listContracts($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function createContract()
    {
        try {
            return $this->salesJsonSuccess($this->ops()->createContract($this->getSalesContext(), $this->salesPayload()), 'Contract saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function credit()
    {
        try {
            $payload = $this->salesPayload();
            $accountId = (int) ($payload['account_id'] ?? $this->request->getGet('account_id'));
            $amount = (float) ($payload['amount'] ?? $this->request->getGet('amount') ?? 0);
            return $this->salesJsonSuccess($this->ops()->creditCheck($this->getSalesContext(), $accountId, $amount));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function dossier($kind = '', $ref = '')
    {
        try {
            return $this->salesJsonSuccess((new SalesCommercialService())->dossier($this->getSalesContext(), (string) $kind, rawurldecode((string) $ref)));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveStakeholder()
    {
        try {
            return $this->salesJsonSuccess((new SalesCommercialService())->saveStakeholder($this->getSalesContext(), $this->salesPayload()), 'Buying committee updated.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function removeStakeholder($id)
    {
        try {
            return $this->salesJsonSuccess((new SalesCommercialService())->removeStakeholder($this->getSalesContext(), (int) $id), 'Stakeholder removed.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function purchaseOrder($id)
    {
        try {
            return $this->salesJsonSuccess((new SalesCommercialService())->dossier($this->getSalesContext(), 'po', (string) $id));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function purchaseOrderAction($id, $action)
    {
        try {
            return $this->salesJsonSuccess((new SalesCommercialService())->actOnPurchaseOrder($this->getSalesContext(), (int) $id, (string) $action, $this->salesPayload()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function contract($id)
    {
        try {
            return $this->salesJsonSuccess((new SalesCommercialService())->dossier($this->getSalesContext(), 'contract', (string) $id));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function contractAction($id, $action)
    {
        try {
            return $this->salesJsonSuccess((new SalesCommercialService())->actOnContract($this->getSalesContext(), (int) $id, (string) $action, $this->salesPayload()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function forecast()
    {
        try {
            $period = trim((string) ($this->request->getGet('period') ?: 'month'));
            return $this->salesJsonSuccess((new SalesCommercialService())->forecast($this->getSalesContext(), $period));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function targets()
    {
        try {
            return $this->salesJsonSuccess((new SalesCommercialService())->targets($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function reports()
    {
        try {
            return $this->salesJsonSuccess((new SalesCommercialService())->reports($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function search()
    {
        try {
            $q = trim((string) ($this->request->getGet('q') ?: ''));
            return $this->salesJsonSuccess($this->ops()->search($this->getSalesContext(), $q));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function preview()
    {
        session()->remove('sales_dashboard_preview');
        return $this->salesJsonError('The dashboard uses the signed-in user. Role preview is not available.', 404);
    }
}
