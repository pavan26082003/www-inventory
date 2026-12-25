<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetRequestModel;
use App\Models\AssetManagement\AssetFinanceRequestModel;

/** Tracking endpoints for Finance and AMS procurement/fulfillment requests. */
class AssetRequestTrackingController extends AssetManagementBaseController
{
    protected function canTrack()
    {
        return $this->requireAccess() && $this->isAdministrator();
    }

    public function index($target = '')
    {
        if (!$this->canTrack()) return $this->deniedJson();
        return $this->safe(function () use ($target) {
            $filters = array(
                'search' => $this->request->getGet('search'),
                'status' => $this->request->getGet('status'),
                'approval_status' => $this->request->getGet('approval_status'),
                'page' => $this->request->getGet('page'),
                'limit' => $this->request->getGet('limit')
            );
            $model = strtolower(trim((string) $target)) === 'finance'
                ? new AssetFinanceRequestModel()
                : new AssetRequestModel();
            return $this->ok($model->trackingList($this->moduleUser, $target, $filters));
        });
    }

    public function show($target = '', $id = 0)
    {
        if (!$this->canTrack()) return $this->deniedJson();
        return $this->safe(function () use ($target, $id) {
            $model = strtolower(trim((string) $target)) === 'finance'
                ? new AssetFinanceRequestModel()
                : new AssetRequestModel();
            $row = $model->findForTracking((int) $id, $this->moduleUser, $target);
            if (!$row) return $this->fail('Tracked request not found.', 404);
            return $this->ok($row);
        });
    }

    /** Admin creates a digital Finance request without a prior staff asset request. */
    public function createDigital($target = '')
    {
        if (!$this->canTrack()) {
            return $this->deniedJson();
        }
        if (strtolower(trim((string) $target)) !== 'finance') {
            return $this->fail('Digital Finance requests can only be created from Finance Requests.', 400);
        }
        return $this->safe(function () {
            $result = (new AssetRequestModel())->createAdminDigitalFinanceRequest($this->moduleUser, $this->payload());
            $finNo = (string) ($result['finance_request_no'] ?? '');
            $amsNo = (string) ($result['asset_request_no'] ?? '');
            return $this->ok($result, $finNo !== ''
                ? ('Created Finance request ' . $finNo . ($amsNo !== '' ? ' (linked to ' . $amsNo . ')' : '') . '.')
                : 'Digital Finance request created.');
        });
    }
}
