<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetTrackingService;

class AssetsController extends AssetManagementBaseController
{
    public function index()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $filters = array(
                'search' => $this->request->getGet('search'),
                'nature' => $this->request->getGet('nature'),
                'asset_type' => $this->request->getGet('asset_type'),
                'availability' => $this->request->getGet('availability'),
                'assignment_status' => $this->request->getGet('assignment_status'),
                'lifecycle_status' => $this->request->getGet('lifecycle_status'),
                'needs_maintenance' => $this->request->getGet('needs_maintenance'),
                'service_signal' => $this->request->getGet('service_signal'),
                'assigned_to_user_id' => $this->request->getGet('assigned_to_user_id'),
                'category' => $this->request->getGet('category'),
                'brand' => $this->request->getGet('brand'),
                'branch' => $this->request->getGet('branch'),
                'source' => $this->request->getGet('source'),
                'limit' => $this->request->getGet('limit'),
            );
            return $this->ok((new AssetTrackingService())->listAssets((int) $this->moduleUser['brand_id'], $filters));
        });
    }

    public function show($id = '')
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $asset = (new AssetTrackingService())->getAsset((int) $this->moduleUser['brand_id'], rawurldecode((string) $id));
            return $this->ok($asset);
        });
    }

    public function update($id = '')
    {
        if (!$this->requireAccess() || !$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $asset = (new \App\Models\AssetManagement\AssetRegistryModel())->updateTrackingDetails(
                $this->moduleUser,
                rawurldecode((string) $id),
                $this->payload()
            );
            return $this->ok($asset, 'Asset details updated.');
        });
    }

}
