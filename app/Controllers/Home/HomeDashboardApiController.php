<?php

namespace App\Controllers\Home;

use App\Models\Home\HomeDashboardModel;

class HomeDashboardApiController extends HomeBaseController
{
    public function overview()
    {
        try {
            return $this->homeJsonSuccess((new HomeDashboardModel())->overview($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleHomeException($e);
        }
    }
}
