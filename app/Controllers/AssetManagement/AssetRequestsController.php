<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetRequestModel;
use App\Models\AssetManagement\AmsModuleCapabilities;
use App\Models\AssetManagement\AmsProcurementModel;

/**
 * Admin / manager / Department Head Asset Management approval inbox.
 * Approve → check registered availability → Assign OR Start Procurement / Digital purchase plan.
 */
class AssetRequestsController extends AssetManagementBaseController
{
    protected function canManageRequests()
    {
        return $this->requireAccess() && $this->isAdministrator();
    }

    public function index()
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $filters = array(
                'search' => $this->request->getGet('search'),
                'status' => $this->request->getGet('status'),
                'approval_status' => $this->request->getGet('approval_status'),
                'asset_type' => $this->request->getGet('asset_type'),
                'page' => $this->request->getGet('page'),
                'limit' => $this->request->getGet('limit'),
            );
            return $this->ok((new AssetRequestModel())->adminList($this->moduleUser, $filters));
        });
    }

    public function show($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new AssetRequestModel())->findForAdmin((int) $id, $this->moduleUser);
            if (!$row) {
                return $this->fail('Asset request not found.', 404);
            }
            return $this->ok($row);
        });
    }

    public function review($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }

        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $action = strtolower(trim((string) ($payload['action'] ?? '')));
            $comment = trim((string) ($payload['comment'] ?? ''));

            $row = (new AssetRequestModel())->review((int) $id, $this->moduleUser, $action, $comment);

            if ($action === 'approve') {
                $type = (string) ($row['asset_type'] ?? 'physical');
                $fs = (string) ($row['fulfillment_status'] ?? '');
                if ($type === 'physical') {
                    if ($fs === 'available') {
                        return $this->ok($row, 'Approved. Matching registered assets are available — assign now.');
                    }
                    return $this->ok($row, 'Approved. Check Asset Tracking / register, or use Need Procurement next time if sourcing is required.');
                }
                if ($fs === 'available') {
                    return $this->ok($row, 'Approved. Unassigned seats/licenses are available — assign now.');
                }
                if ($fs === 'transfer_available') {
                    return $this->ok($row, 'Approved. Matching seats are assigned elsewhere and may be transferable — reassign or prepare a purchase plan.');
                }
                return $this->ok($row, 'Approved. No seat available — prepare a digital purchase plan with specifications for Finance.');
            }

            if ($action === 'reject') {
                return $this->ok($row, 'Asset request rejected.');
            }

            if ($action === 'need_procurement') {
                return $this->ok($row, 'Marked for procurement. Create a separate case under Start Procurement to run RFQ → Finance → PO.');
            }

            return $this->ok($row, 'Review updated.');
        });
    }

    public function checkAvailability($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new AssetRequestModel())->checkAvailabilityForRequest((int) $id, $this->moduleUser);
            $avail = $row['availability'] ?? array();
            if (!empty($avail['has_availability'])) {
                return $this->ok($row, 'Unassigned matching AMS digital/physical assets are available.');
            }
            if (!empty($avail['has_transferable'])) {
                return $this->ok($row, 'Matching digital seats may be transferable. Reassign a seat or prepare a purchase plan.');
            }
            return $this->ok($row, 'No suitable registered AMS asset available.');
        });
    }

    public function startProcurement($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $requestModel = new AssetRequestModel();
            $row = $requestModel->startProcurement((int) $id, $this->moduleUser);
            $procurement = (new AmsProcurementModel())->createFromRequest($row, $this->moduleUser);
            $row['procurement'] = $procurement;
            $procNo = (string) ($procurement['procurement_no'] ?? '');
            $msg = $procNo !== ''
                ? ('Procurement case ' . $procNo . ' created. Continue in Procurement workspace.')
                : 'Procurement case created. Continue in Procurement workspace.';
            return $this->ok($row, $msg);
        });
    }

    public function savePurchasePlan($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new AssetRequestModel())->saveDigitalPurchasePlan((int) $id, $this->moduleUser, $this->payload());
            return $this->ok($row, 'Digital purchase plan saved.');
        });
    }

    public function requestFinance($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new AssetRequestModel())->requestFinanceApproval((int) $id, $this->moduleUser);
            $finNo = (string) ($row['digital_finance_request_no'] ?? '');
            $local = !empty($row['digital_finance_local']) || !AmsModuleCapabilities::userHasFinance($this->moduleUser ?: array());
            if ($local) {
                return $this->ok($row, 'Confirmed. Attach the bill and store it next.');
            }
            return $this->ok($row, $finNo !== ''
                ? ('Finance request ' . $finNo . ' created and sent to Finance.')
                : 'Finance request created and sent to Finance.');
        });
    }

    public function recordPurchase($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new AssetRequestModel())->recordDigitalPurchase((int) $id, $this->moduleUser, $this->payload());
            $local = !empty($row['digital_finance_local']) || !AmsModuleCapabilities::userHasFinance($this->moduleUser ?: array());
            return $this->ok($row, $local
                ? 'Bill details saved. Attach the bill file to store it.'
                : 'Payment recorded. Attach payment slip, then send payment details to Finance before registration.');
        });
    }

    public function attachPaymentSlip($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $file = $this->request->getFile('payment_slip');
            $fileArr = array();
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $fileArr = array(
                    'name' => $file->getClientName(),
                    'tmp_name' => $file->getTempName(),
                    'size' => $file->getSize(),
                    'type' => $file->getClientMimeType(),
                );
            } else {
                $uploaded = $this->request->getFiles();
                $f = $uploaded['payment_slip'] ?? ($uploaded['file'] ?? null);
                if ($f && $f->isValid()) {
                    $fileArr = array(
                        'name' => $f->getClientName(),
                        'tmp_name' => $f->getTempName(),
                        'size' => $f->getSize(),
                        'type' => $f->getClientMimeType(),
                    );
                }
            }
            $row = (new AssetRequestModel())->attachDigitalPaymentSlip((int) $id, $this->moduleUser, $fileArr);
            return $this->ok($row, 'Payment slip attached.');
        });
    }

    public function sendPaymentToFinance($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new AssetRequestModel())->sendDigitalPaymentToFinance((int) $id, $this->moduleUser);
            $local = !empty($row['digital_finance_local']) || !AmsModuleCapabilities::userHasFinance($this->moduleUser ?: array());
            return $this->ok($row, $local
                ? 'Payment details recorded in Asset Management. Register the digital asset, then assign.'
                : 'Payment details sent to Finance. Register the digital asset, then assign.');
        });
    }

    public function syncFinance($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $row = (new AssetRequestModel())->syncDigitalFinanceStatus((int) $id, $this->moduleUser);
            $fs = strtolower((string) ($row['fulfillment_status'] ?? ''));
            $local = !empty($row['digital_finance_local']) || !AmsModuleCapabilities::userHasFinance($this->moduleUser ?: array());
            if ($fs === 'finance_approved') {
                return $this->ok($row, $local
                    ? 'Purchase approved. Complete purchase, then record payment.'
                    : 'Finance approved. Complete purchase, then send payment details to Finance.');
            }
            if (in_array($fs, array('finance_rejected', 'not_available'), true)) {
                return $this->ok($row, $local
                    ? 'Purchase approval rejected. Staff will see Not Available Right Now.'
                    : 'Finance rejected. Staff will see Not Available Right Now.');
            }
            return $this->ok($row, $local
                ? 'Still awaiting Asset Management purchase approval.'
                : 'Still waiting for Finance. Confirm approval after Finance signs off.');
        });
    }

    public function confirmFinance($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $note = trim((string) ($payload['comment'] ?? $payload['note'] ?? ''));
            $row = (new AssetRequestModel())->confirmDigitalFinanceApproved((int) $id, $this->moduleUser, $note);
            $local = !empty($row['digital_finance_local']) || !AmsModuleCapabilities::userHasFinance($this->moduleUser ?: array());
            return $this->ok($row, $local
                ? 'Confirmed. Attach the bill and store it next.'
                : 'Finance approval confirmed. Complete purchase and record payment.');
        });
    }

    public function identify($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $identity = trim((string) ($payload['identity'] ?? $payload['asset_id'] ?? $payload['tag_id'] ?? ''));
            $row = (new AssetRequestModel())->identifyReceivedAsset((int) $id, $this->moduleUser, $identity);
            return $this->ok($row, 'Asset identified and linked to this request.');
        });
    }

    public function assign($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $payload = $this->payload();
            $assetId = trim((string) ($payload['asset_id'] ?? ''));
            $placement = array();
            if (!empty($payload['from_assignment_id'])) {
                $placement['from_assignment_id'] = (int) $payload['from_assignment_id'];
            }
            foreach (array(
                'assignment_scope', 'department_name', 'department', 'branch', 'location_name', 'location',
                'building', 'floor', 'room', 'full_address', 'responsible_head_name',
            ) as $key) {
                if (array_key_exists($key, $payload)) {
                    $placement[$key] = $payload[$key];
                }
            }
            $row = (new AssetRequestModel())->assignAssetToRequest((int) $id, $this->moduleUser, $assetId, $placement);
            return $this->ok($row, 'Asset assigned and request fulfilled.');
        });
    }

    public function receive($id = 0)
    {
        if (!$this->canManageRequests()) {
            return $this->deniedJson();
        }

        return $this->safe(function () use ($id) {
            $row = (new AssetRequestModel())->confirmReceived((int) $id, $this->moduleUser);
            return $this->ok($row, 'Asset receipt confirmed. Register the asset, then assign.');
        });
    }
}
