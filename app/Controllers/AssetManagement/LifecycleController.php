<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetLifecycleService;
use App\Models\AssetManagement\AssetRegistryModel;
use App\Models\AssetManagement\MaintenanceCycleModel;
use App\Models\AssetManagement\MaintenanceScheduleModel;
use App\Models\AssetManagement\OpsTicketModel;
use App\Models\AssetManagement\RenewalRequestModel;
use App\Models\AssetManagement\RrWorkflowStatus;

/**
 * Maintenance overview, schedules, cycles, coverage, and renewals APIs.
 */
class LifecycleController extends AssetManagementBaseController
{
    public function dueBoard()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        if ($this->isStaff()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            return $this->ok((new AssetLifecycleService())->dueBoard($this->moduleUser));
        });
    }

    public function updateCoverage($identity = '')
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($identity) {
            $detail = (new AssetRegistryModel())->updateCoverage(
                $this->moduleUser,
                rawurldecode((string) $identity),
                $this->payload()
            );
            return $this->ok($detail, 'Coverage updated.');
        });
    }

    public function listDocuments($identity = '')
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($identity) {
            $registry = new AssetRegistryModel();
            $registration = $registry->findRegistration(
                (int) ($this->moduleUser['brand_id'] ?? 0),
                rawurldecode((string) $identity)
            );
            if (!$registration || !$registry->userCanAccessRegistration($this->moduleUser, (int) $registration['id'])) {
                return $this->deniedJson();
            }
            $filters = array(
                'doc_type' => (string) ($this->request->getGet('doc_type') ?? $this->request->getGet('type') ?? ''),
                'date_from' => (string) ($this->request->getGet('date_from') ?? ''),
                'date_to' => (string) ($this->request->getGet('date_to') ?? ''),
                'search' => (string) ($this->request->getGet('search') ?? ''),
            );
            $rows = $registry->listAssetDocuments(
                (int) ($this->moduleUser['brand_id'] ?? 0),
                rawurldecode((string) $identity),
                $filters
            );
            return $this->ok(array(
                'rows' => $rows,
                'doc_types' => AssetRegistryModel::assetDocumentTypes(),
                'filters' => $filters,
            ));
        });
    }

    public function uploadDocument($identity = '')
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($identity) {
            $file = $this->request->getFile('file');
            if (!$file || !$file->isValid()) {
                // Also accept raw $_FILES['file']
                $raw = isset($_FILES['file']) ? $_FILES['file'] : null;
                if (!$raw || empty($raw['tmp_name'])) {
                    throw new \InvalidArgumentException('File is required.');
                }
                $fileArr = $raw;
            } else {
                $fileArr = array(
                    'name' => $file->getClientName(),
                    'tmp_name' => $file->getTempName(),
                    'type' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                    'error' => UPLOAD_ERR_OK,
                );
            }
            $docType = (string) ($this->request->getPost('doc_type') ?? $this->request->getPost('type') ?? 'other');
            $notes = (string) ($this->request->getPost('notes') ?? '');
            $ticketId = (int) ($this->request->getPost('ops_ticket_id') ?? 0);
            $rows = (new AssetRegistryModel())->uploadAssetDocument(
                $this->moduleUser,
                rawurldecode((string) $identity),
                $docType,
                $fileArr,
                $notes,
                $ticketId
            );
            return $this->ok(array('rows' => $rows), 'Document uploaded.', 201);
        });
    }

    public function downloadDocument($id = 0)
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        $registry = new AssetRegistryModel();
        $doc = $registry->findAssetDocument((int) ($this->moduleUser['brand_id'] ?? 0), (int) $id);
        if (!$doc) {
            return $this->fail('Document not found.', 404);
        }
        if (!$registry->userCanAccessRegistration($this->moduleUser, (int) ($doc['registration_id'] ?? $doc['asset_registration_id'] ?? 0))) {
            return $this->deniedJson();
        }
        $abs = \App\Libraries\AssetManagement\AmsFileStorage::absolutePath((string) ($doc['relative_path'] ?? ''));
        if (!$abs) {
            return $this->fail('File missing on disk.', 404);
        }
        return $this->response->download($abs, null)->setFileName((string) ($doc['file_name'] ?? 'document'));
    }

    public function overview()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        if ($this->isStaff()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            return $this->ok((new AssetLifecycleService())->overview($this->moduleUser));
        });
    }

    public function reportableAssets()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $nature = (string) $this->request->getGet('nature');
            $rows = (new AssetLifecycleService())->listReportableAssets($this->moduleUser, $nature);
            return $this->ok(array('rows' => $rows));
        });
    }

    public function coverage()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        if ($this->isStaff()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $filter = (string) ($this->request->getGet('filter') ?? '');
            $rows = (new AssetLifecycleService())->coverageList($this->moduleUser, $filter);
            return $this->ok(array('rows' => $rows, 'filter' => $filter));
        });
    }

    public function staffWarranty()
    {
        if (!$this->requireAccess() || $this->isStaff()
            || !$this->requireRoles(array('owner', 'admin', 'manager'))
        ) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $life = new AssetLifecycleService();
            $rows = $life->listReportableAssets($this->moduleUser);
            $out = array();
            foreach ($rows as $r) {
                $out[] = array(
                    'asset_id' => (string) ($r['asset_id'] ?? ''),
                    'asset_name' => (string) ($r['asset_name'] ?? ''),
                    'asset_nature' => (string) ($r['asset_nature'] ?? ''),
                    'category' => (string) ($r['category'] ?? ''),
                    'warranty' => is_array($r['warranty'] ?? null) ? $r['warranty'] : array(),
                    'maintenance' => is_array($r['maintenance'] ?? null) ? $r['maintenance'] : array(),
                    'assignment_scope' => (string) ($r['assignment_scope'] ?? ''),
                );
            }
            // Enrich from registry detail when meta missing on list row.
            $registry = new AssetRegistryModel();
            $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
            foreach ($out as &$item) {
                if (empty($item['warranty']) && $item['asset_id'] !== '') {
                    try {
                        $detail = $registry->getDetail($brandId, $item['asset_id']);
                        $item['warranty'] = is_array($detail['warranty'] ?? null) ? $detail['warranty'] : array();
                        $item['maintenance'] = is_array($detail['maintenance'] ?? null) ? $detail['maintenance'] : array();
                    } catch (\Throwable $e) {
                    }
                }
            }
            unset($item);
            return $this->ok(array('rows' => $out));
        });
    }

    public function schedules()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        if ($this->isStaff()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $filters = array(
                'status' => $this->request->getGet('status'),
                'search' => $this->request->getGet('search'),
            );
            return $this->ok((new MaintenanceScheduleModel())->listSchedules($this->moduleUser, $filters));
        });
    }

    public function createSchedule()
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $row = (new MaintenanceScheduleModel())->createSchedule($this->moduleUser, $this->payload());
            return $this->ok($row, 'Maintenance schedule created.', 201);
        });
    }

    public function completeSchedule($id = 0)
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new MaintenanceScheduleModel())->completeSchedule($this->moduleUser, (int) $id, $this->payload());
            return $this->ok($row, 'Maintenance completed. Next date calculated.');
        });
    }

    public function startSchedule($id = 0)
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        if ($this->isStaff()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new MaintenanceScheduleModel())->startMaintenance($this->moduleUser, (int) $id, $this->payload());
            return $this->ok($row, 'Maintenance started. Asset marked under maintenance.');
        });
    }

    public function cycles()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        if ($this->isStaff()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $filters = array(
                'status' => $this->request->getGet('status'),
                'queue' => $this->request->getGet('queue'),
                'tab' => $this->request->getGet('tab'),
                'search' => $this->request->getGet('search'),
            );
            return $this->ok((new MaintenanceCycleModel())->listCycles($this->moduleUser, $filters));
        });
    }

    public function generateCycles()
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $result = (new MaintenanceCycleModel())->generateDueCycles($this->moduleUser);
            return $this->ok($result, 'Maintenance cycles refreshed.');
        });
    }

    public function cycleAction($id = 0)
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $action = (string) ($payload['action'] ?? '');
            $row = (new MaintenanceCycleModel())->applyAction($this->moduleUser, (int) $id, $action, $payload);
            return $this->ok($row, 'Maintenance cycle updated.');
        });
    }

    public function attachCycleReceipt($id = 0)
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
                if (!isset($fileArr['error'])) {
                    $fileArr['error'] = UPLOAD_ERR_OK;
                }
            }
            $docKind = (string) ($this->request->getPost('doc_kind') ?? $this->request->getGet('doc_kind') ?? 'payment_receipt');
            $row = (new MaintenanceCycleModel())->attachReceipt($this->moduleUser, (int) $id, $fileArr, $docKind);
            return $this->ok($row, 'Document attached.');
        });
    }

    public function recentActivity()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        if ($this->isStaff()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $limit = (int) ($this->request->getGet('limit') ?? 50);
            $rows = (new AssetRegistryModel())->listRecentActivity((int) ($this->moduleUser['brand_id'] ?? 0), $limit);
            return $this->ok(array('rows' => $rows));
        });
    }

    public function renewals()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $filters = array(
                'tab' => $this->request->getGet('tab'),
                'status' => $this->request->getGet('status'),
                'search' => $this->request->getGet('search'),
                'staff_scope' => $this->isStaff(),
                'queue' => $this->request->getGet('queue'),
                'due_period' => $this->request->getGet('due_period'),
                'date_from' => $this->request->getGet('date_from'),
                'date_to' => $this->request->getGet('date_to'),
            );
            return $this->ok((new RenewalRequestModel())->listRenewals($this->moduleUser, $filters));
        });
    }

    /**
     * Unified History for Physical Repairs + Digital Renewals (terminal records only).
     */
    public function rrHistory()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $workflow = strtolower(trim((string) ($this->request->getGet('workflow') ?? 'all')));
            $outcome = strtolower(trim((string) ($this->request->getGet('outcome') ?? $this->request->getGet('status') ?? '')));
            $search = trim((string) ($this->request->getGet('search') ?? ''));
            $dateFrom = trim((string) ($this->request->getGet('date_from') ?? ''));
            $dateTo = trim((string) ($this->request->getGet('date_to') ?? ''));
            $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
            $rows = array();

            if ($workflow === 'all' || $workflow === 'repair' || $workflow === 'physical') {
                $ops = (new OpsTicketModel())->listTickets($brandId, 'maintenance', array(
                    'repair_only' => 1,
                    'queue' => 'history',
                    'status' => $outcome,
                    'search' => $search,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'asset_nature' => 'physical',
                ), $this->moduleUser);
                foreach (($ops['rows'] ?? array()) as $r) {
                    $d = is_array($r['details'] ?? null) ? $r['details'] : array();
                    $rows[] = array(
                        'kind' => 'repair',
                        'id' => (int) ($r['id'] ?? 0),
                        'reference' => (string) ($r['ticket_no'] ?? ''),
                        'workflow_type' => 'Physical Repair',
                        'asset_id' => (string) ($r['asset_id'] ?? ''),
                        'asset_name' => (string) ($r['asset_name'] ?? ''),
                        'assigned_employee' => (string) ($r['employee_name'] ?? ''),
                        'requestor' => (string) ($d['raised_by_name'] ?? $r['employee_name'] ?? ''),
                        'service_or_plan' => (string) ($r['service_type'] ?? $d['service_type'] ?? '—'),
                        'final_outcome' => RrWorkflowStatus::repairOperationalLabel($r['status'] ?? ''),
                        'closed_at' => (string) ($r['updated_at'] ?? $r['created_at'] ?? ''),
                        'operational_status' => (string) ($r['status'] ?? ''),
                        'finance_status' => (string) ($r['finance_link_status'] ?? $d['finance_status'] ?? ''),
                        'finance_label' => (string) ($r['finance_link_label'] ?? ''),
                        'amount' => (float) ($d['actual_cost'] ?? $d['estimated_cost'] ?? 0),
                        'currency' => (string) ($d['currency'] ?? 'INR'),
                        'raw' => $r,
                    );
                }
            }

            if ($workflow === 'all' || $workflow === 'renewal' || $workflow === 'digital') {
                $rnw = (new RenewalRequestModel())->listRenewals($this->moduleUser, array(
                    'queue' => 'history',
                    'tab' => 'history',
                    'status' => $outcome,
                    'search' => $search,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'staff_scope' => $this->isStaff(),
                ));
                foreach (($rnw['rows'] ?? array()) as $r) {
                    $d = is_array($r['details'] ?? null) ? $r['details'] : array();
                    $pay = is_array($r['payment'] ?? null) ? $r['payment'] : (is_array($d['payment'] ?? null) ? $d['payment'] : array());
                    $rows[] = array(
                        'kind' => 'renewal',
                        'id' => (int) ($r['id'] ?? 0),
                        'reference' => (string) ($r['renewal_no'] ?? ''),
                        'workflow_type' => 'Digital Renewal',
                        'asset_id' => (string) ($r['display_asset_id'] ?? ''),
                        'asset_name' => (string) ($r['asset_name'] ?? ''),
                        'assigned_employee' => (string) ($r['assigned_user_name'] ?? $d['raised_for_name'] ?? ''),
                        'requestor' => (string) ($d['requested_by_name'] ?? $r['raised_by_name'] ?? ''),
                        'service_or_plan' => (string) ($r['product_plan'] ?? $pay['new_plan'] ?? '—'),
                        'final_outcome' => RrWorkflowStatus::renewalOperationalLabel($r['status'] ?? ''),
                        'closed_at' => (string) ($r['completed_at'] ?? $r['updated_at'] ?? ''),
                        'operational_status' => (string) ($r['status'] ?? ''),
                        'finance_status' => (string) ($r['finance_link_status'] ?? $r['finance_status'] ?? ''),
                        'finance_label' => (string) ($r['finance_link_label'] ?? ''),
                        'amount' => (float) ($r['actual_amount'] ?? $pay['actual_amount'] ?? $r['estimated_amount'] ?? 0),
                        'currency' => (string) ($r['currency'] ?? $pay['currency'] ?? 'INR'),
                        'raw' => $r,
                    );
                }
            }

            usort($rows, static function ($a, $b) {
                return strcmp((string) ($b['closed_at'] ?? ''), (string) ($a['closed_at'] ?? ''));
            });

            return $this->ok(array(
                'rows' => $rows,
                'total' => count($rows),
                'filters' => array(
                    'workflow' => $workflow,
                    'outcome' => $outcome,
                ),
            ));
        });
    }

    public function discoverRenewals()
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $renewals = (new RenewalRequestModel())->discoverFromRegistry($this->moduleUser);
            $maintenance = (new MaintenanceCycleModel())->generateDueCycles($this->moduleUser);
            return $this->ok(array(
                'renewals_created' => (int) ($renewals['created'] ?? 0),
                'maintenance' => $maintenance,
                'summary' => $renewals['summary'] ?? array(),
            ), 'Due digital renewals refreshed.');
        });
    }

    public function renewalAction($id = 0)
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $action = strtolower(trim((string) ($payload['action'] ?? '')));
            if ($action === '') {
                throw new \InvalidArgumentException('Action is required.');
            }
            $staffAllowed = array('confirm_access', 'lead_approve', 'lead_reject', 'lead_request_info', 'request_info');
            if ($this->isStaff()) {
                if (!in_array($action, $staffAllowed, true)) {
                    return $this->deniedJson();
                }
            } elseif (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
                return $this->deniedJson();
            }
            $model = new RenewalRequestModel();
            $row = $model->decide($this->moduleUser, (int) $id, $action, $payload);
            $row = $model->decorateRenewalActions($this->moduleUser, $row);
            $msg = 'Renewal updated.';
            if ($action === 'send_payment_to_finance') {
                $msg = !empty($row['erp_finance_request_no'])
                    ? ('Finance linked (' . $row['erp_finance_request_no'] . '). Renewal completed — see History.')
                    : 'Receipt sent to Finance. Renewal completed — see History.';
            } elseif ($action === 'confirm_access') {
                $msg = 'Access verified. Renewal completed.';
            } elseif ($action === 'mark_renewed') {
                $amt = (float) ($row['actual_amount'] ?? $payload['actual_amount'] ?? 0);
                $msg = $amt > 0
                    ? 'Renewal recorded. Upload the payment receipt and send to Finance.'
                    : 'Marked renewed — awaiting access verification.';
            }
            return $this->ok($row, $msg);
        });
    }

    public function requestRenewal()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $row = (new RenewalRequestModel())->requestStaffRenewal($this->moduleUser, $this->payload());
            $msg = in_array(strtolower((string) ($row['status'] ?? '')), array('pending_lead'), true)
                ? 'Renewal request submitted for Team Lead review.'
                : 'Renewal request submitted for Admin review.';
            return $this->ok($row, $msg, 201);
        });
    }

    public function attachRenewalReceipt($id = 0)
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
            $model = new RenewalRequestModel();
            $row = $model->attachPaymentReceipt($this->moduleUser, (int) $id, $fileArr);
            $row = $model->decorateRenewalActions($this->moduleUser, $row);
            return $this->ok($row, 'Payment receipt attached. Send to Finance is now available.');
        });
    }

    public function policies()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        if ($this->isStaff()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            return $this->ok((new AssetLifecycleService())->policies((int) ($this->moduleUser['brand_id'] ?? 0)));
        });
    }

    /** Alias shape matching requested asset-service-details fields (reuse getDetail). */
    public function assetServiceDetails($identity = '')
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($identity) {
            $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
            $detail = (new AssetRegistryModel())->getDetail($brandId, (string) $identity);
            return $this->ok(array(
                'warranty' => $detail['warranty'] ?? array(),
                'maintenance' => $detail['maintenance'] ?? array(),
                'registration' => $detail['registration'] ?? null,
                'employee_assignment' => $detail['employee_assignment'] ?? null,
            ));
        });
    }
}
