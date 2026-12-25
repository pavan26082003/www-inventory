<?php

namespace App\Controllers\AssetManagement\Pages;

use App\Controllers\AssetManagement\AssetManagementBaseController;
use App\Models\AssetManagement\Pages\StaffDashboardModel;

/**
 * staff-dashboardController
 * Serves data for the Staff Dashboard page only.
 */
class StaffDashboardController extends AssetManagementBaseController
{
    public function stats()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $data = (new StaffDashboardModel())->stats((int) $this->moduleUser['brand_id'], $this->moduleUser);
            $data['role'] = (string) ($this->moduleUser['role'] ?? 'viewer');
            return $this->ok($data);
        });
    }
}
