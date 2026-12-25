<?php

namespace Api\V1\ERP;

use App\Controllers\HRMS\HRMSBaseController;

/**
 * Branch masters are owned by Factor Control Center.
 * PHP 7.4 compatible.
 */
class ErpBranchApiController extends HRMSBaseController
{
    public function save()
    {
        return $this->hrmsJsonError('Branches are managed in Factor Control Center. ERP does not create or edit branch masters.', 403);
    }
}
