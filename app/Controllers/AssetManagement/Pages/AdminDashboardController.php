<?php

namespace App\Controllers\AssetManagement\Pages;

use App\Controllers\AssetManagement\AssetManagementBaseController;
use App\Models\AssetManagement\Pages\AdminDashboardModel;

/**
 * admin-dashboardController
 * Serves data for the Admin Dashboard page only.
 */
class AdminDashboardController extends AssetManagementBaseController
{
    public function stats()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }

        return $this->safe(function () {
            $data = (new AdminDashboardModel())->stats((int) $this->moduleUser['brand_id'], $this->moduleUser);
            $data['role'] = (string) ($this->moduleUser['role'] ?? 'viewer');
            return $this->ok($data);
        });
    }
}
