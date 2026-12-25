<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetDisposalModel;
use App\Models\AssetManagement\AssetManagementUserModel;
use App\Models\AssetManagement\ExitClearanceModel;
use App\Models\AssetManagement\OpsTicketModel;

class OpsTicketsController extends AssetManagementBaseController
{
    public function index()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $model = new OpsTicketModel();
            $type = $model->normalizeType((string) $this->request->getGet('type'));
            if ($type === '') {
                throw new \InvalidArgumentException('Query parameter type is required.');
            }

            if ($type === 'disposal') {
                $disposal = new AssetDisposalModel();
                if (!$disposal->canOpenWorkspace($this->moduleUser)) {
                    return $this->deniedJson();
                }
                return $this->ok($disposal->listCases($this->moduleUser, array(
                    'status' => $this->request->getGet('status'),
                    'search' => $this->request->getGet('search'),
                    'asset_nature' => $this->request->getGet('asset_nature'),
                    'method' => $this->request->getGet('method'),
                    'date_from' => $this->request->getGet('date_from'),
                    'date_to' => $this->request->getGet('date_to'),
                )));
            }

            $filters = array(
                'status' => $this->request->getGet('status'),
                'search' => $this->request->getGet('search'),
                'employee_user_id' => $this->request->getGet('employee_user_id'),
                'asset_nature' => $this->request->getGet('asset_nature'),
                'repair_only' => $this->request->getGet('repair_only'),
                'queue' => $this->request->getGet('queue'),
                'date_from' => $this->request->getGet('date_from'),
                'date_to' => $this->request->getGet('date_to'),
            );

            $data = $model->listTickets((int) $this->moduleUser['brand_id'], $type, $filters, $this->moduleUser);
            if ($type === 'exit_clearance') {
                $exit = new ExitClearanceModel();
                $data['hrms'] = $exit->hrmsCapabilityForUser($this->moduleUser);
                $data['can_create_local'] = $exit->mayCreateLocal($this->moduleUser);
                $data['staff_may_create_local'] = $exit->staffMayCreateLocal($this->moduleUser);
            }
            return $this->ok($data);
        });
    }

    public function create()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $model = new OpsTicketModel();
            $payload = $this->payload();
            $type = $model->normalizeType((string) ($payload['type'] ?? $payload['ticket_type'] ?? $this->request->getGet('type')));
            if ($type === '') {
                throw new \InvalidArgumentException('Ticket type is required.');
            }

            if ($type === 'damage_loss') {
                throw new \InvalidArgumentException(
                    'Ops ticket_type damage_loss is deprecated. Use the incidents/* APIs to report and process damage, loss, or theft.'
                );
            }
            if ($type === 'disposal') {
                throw new \InvalidArgumentException(
                    'Ops ticket_type disposal is deprecated. Use the disposals/* APIs to open and process disposal cases.'
                );
            }

            if ($type === 'exit_clearance') {
                if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
                    return $this->deniedJson();
                }
                (new ExitClearanceModel())->assertMayCreateLocal($this->moduleUser);
            }

            if ($this->isStaff() && !in_array($type, $model->staffCreatableTypes(), true)) {
                return $this->deniedJson();
            }

            // Recovery (admin return ticket) still requires admin/manager/owner.
            // Staff may create their own return requests.
            if (!$this->isStaff() && $type === 'audit') {
                if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
                    return $this->deniedJson();
                }
            }
            if (!$this->isStaff() && $type === 'return') {
                if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
                    return $this->deniedJson();
                }
            }

            $row = $model->createTicket($this->moduleUser, $type, $payload);
            return $this->ok($row, 'Ticket created.', 201);
        });
    }

    public function update($id = '')
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }

        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $action = strtolower(trim((string) ($payload['action'] ?? '')));
            $model = new OpsTicketModel();

            // State-driven repair actions (preferred). Status is still accepted for legacy ticket types.
            if ($action !== '') {
                $existing = $model->findTicket((int) ($this->moduleUser['brand_id'] ?? 0), (int) $id);
                $type = (string) ($existing['ticket_type'] ?? '');
                if ($type === 'maintenance') {
                    $staffLeadActions = array('forward_to_admin', 'request_info', 'reject');
                    $staffRepairActions = array('confirm_return', 'reopen_repair');
                    if ($this->isStaff()) {
                        if (!in_array($action, $staffLeadActions, true)
                            && !in_array($action, $staffRepairActions, true)
                        ) {
                            $role = strtolower((string) ($this->moduleUser['role'] ?? ''));
                            if ($role !== 'operator' && empty($this->moduleUser['is_team_lead'])) {
                                return $this->deniedJson();
                            }
                            if (!in_array($action, $staffLeadActions, true)) {
                                return $this->deniedJson();
                            }
                        }
                    } elseif (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
                        return $this->deniedJson();
                    }
                    $row = $model->applyRepairAction($this->moduleUser, (int) $id, $action, $payload);
                    return $this->ok($model->decorateRepairRow($this->moduleUser, $row), 'Repair updated.');
                }
                if ($type === 'disposal' || $type === 'damage_loss') {
                    throw new \InvalidArgumentException(
                        $type === 'disposal'
                            ? 'Disposal workflow actions must use the disposals/* APIs.'
                            : 'Incident workflow actions must use the incidents/* APIs.'
                    );
                }
                if ($type === 'exit_clearance') {
                    throw new \InvalidArgumentException(
                        'Use the dedicated Asset Exit Clearance submit/complete endpoints for this workflow.'
                    );
                }
            }

            $existing = $model->findTicket((int) ($this->moduleUser['brand_id'] ?? 0), (int) $id);
            $type = (string) ($existing['ticket_type'] ?? '');
            if (in_array($type, array('maintenance', 'damage_loss', 'disposal', 'exit_clearance'), true)) {
                throw new \RuntimeException('Use the next valid workflow action. Direct status changes are not allowed.');
            }

            $status = (string) ($payload['status'] ?? '');
            if ($status === '') {
                throw new \InvalidArgumentException('Status or action is required.');
            }

            // Non-staff status changes (approve/complete/etc.) require admin roles.
            if (!$this->isStaff() && !$this->requireRoles(array('owner', 'admin', 'manager'))) {
                return $this->deniedJson();
            }

            $row = $model->updateStatus($this->moduleUser, (int) $id, $status, $payload);
            return $this->ok($model->decorateRepairRow($this->moduleUser, $row), 'Ticket updated.');
        });
    }

    public function exitClearanceEmployeeAssets()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $employeeUserId = (int) $this->request->getGet('employee_user_id');
            return $this->ok((new ExitClearanceModel())->employeeAssets($this->moduleUser, $employeeUserId));
        });
    }

    public function exitClearanceSubmitAsset($id = '', $assignmentId = '')
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id, $assignmentId) {
            $row = (new ExitClearanceModel())->submitAsset(
                $this->moduleUser,
                (int) $id,
                (int) $assignmentId,
                $this->payload()
            );
            return $this->ok($row, 'Asset submitted. Awaiting Asset Admin receipt.');
        });
    }

    public function exitClearanceReceiveAsset($id = '', $assignmentId = '')
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id, $assignmentId) {
            $row = (new ExitClearanceModel())->receiveAsset(
                $this->moduleUser,
                (int) $id,
                (int) $assignmentId,
                $this->payload()
            );
            return $this->ok($row, 'Asset received and unassigned.');
        });
    }

    public function exitClearanceClose($id = '')
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new ExitClearanceModel())->closeClearance($this->moduleUser, (int) $id, $this->payload());
            return $this->ok($row, 'Asset Exit Clearance closed and moved to history.');
        });
    }

    public function exitClearanceSubmitAssets($id = '')
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new ExitClearanceModel())->submitAssets($this->moduleUser, (int) $id, $this->payload());
            return $this->ok($row, 'Assets submitted. Awaiting Asset Admin verification.');
        });
    }

    public function exitClearanceComplete($id = '')
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new ExitClearanceModel())->completeClearance($this->moduleUser, (int) $id, $this->payload());
            return $this->ok($row, 'Asset Exit Clearance completed.');
        });
    }

    public function exitClearanceCancel($id = '')
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new ExitClearanceModel())->cancelClearance($this->moduleUser, (int) $id, $this->payload());
            return $this->ok($row, 'Asset Exit Clearance cancelled.');
        });
    }

    public function listIncomingHrmsClearances()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            return $this->ok((new ExitClearanceModel())->listIncomingHrmsClearances($this->moduleUser));
        });
    }

    public function syncHrmsExitRequests()
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $result = (new ExitClearanceModel())->syncHrmsExitRequests($this->moduleUser);
            return $this->ok($result, (string) ($result['message'] ?? 'Exit clearance sync complete.'));
        });
    }

    public function attachRepairReceipt($id = '')
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $file = $this->request->getFile('payment_receipt');
            if (!$file || !$file->isValid()) {
                $file = $this->request->getFile('file');
            }
            if ($file && $file->isValid()) {
                $fileArr = array(
                    'name' => $file->getClientName(),
                    'tmp_name' => $file->getTempName(),
                    'type' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                    'error' => UPLOAD_ERR_OK,
                );
            } else {
                $raw = isset($_FILES['payment_receipt']) ? $_FILES['payment_receipt'] : (isset($_FILES['file']) ? $_FILES['file'] : null);
                if (!$raw || empty($raw['tmp_name'])) {
                    throw new \InvalidArgumentException('Payment receipt file is required.');
                }
                $fileArr = $raw;
            }
            $model = new OpsTicketModel();
            $row = $model->attachRepairPaymentReceipt($this->moduleUser, (int) $id, $fileArr);
            return $this->ok($row, 'Payment receipt attached. Send it to Finance when ready.');
        });
    }

    public function dashboard()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $stats = (new OpsTicketModel())->dashboardStats((int) $this->moduleUser['brand_id'], $this->moduleUser);
            $stats['role'] = $this->moduleUser['role'] ?? 'viewer';
            $stats['is_staff'] = $this->isStaff();
            $stats['user'] = array(
                'id' => (int) ($this->moduleUser['id'] ?? 0),
                'name' => (string) ($this->moduleUser['full_name'] ?? ''),
                'email' => (string) ($this->moduleUser['email'] ?? ''),
                'employee_code' => (string) ($this->moduleUser['employee_code'] ?? ''),
                'department' => (string) ($this->moduleUser['department_name'] ?? ''),
                'branch' => (string) ($this->moduleUser['branch_name'] ?? ''),
                'designation' => (string) ($this->moduleUser['designation_name'] ?? ''),
            );
            return $this->ok($stats);
        });
    }

    public function employees()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $search = trim((string) $this->request->getGet('search'));
            // Staff may look up employees for transfer destination (Grid ID / name).
            if ($this->isStaff() && $search === '') {
                return $this->ok(array('employees' => array()));
            }
            $employees = (new AssetManagementUserModel())->employees((int) $this->moduleUser['brand_id'], $search);
            // Strip unnecessary fields for staff callers.
            if ($this->isStaff()) {
                $employees = array_map(function ($e) {
                    return array(
                        'id' => (int) ($e['id'] ?? 0),
                        'name' => (string) ($e['name'] ?? ''),
                        'grid_id' => (string) ($e['grid_id'] ?? $e['employee_code'] ?? ''),
                        'employee_code' => (string) ($e['employee_code'] ?? ''),
                        'email' => (string) ($e['email'] ?? ''),
                        'department_name' => (string) ($e['department_name'] ?? ''),
                    );
                }, $employees);
            }
            return $this->ok(array('employees' => $employees));
        });
    }
}
