<?php

namespace Api\V1\APIGuide;

defined('SYSTEMPATH') || exit('No direct script access allowed');

use App\Controllers\APIGuide\APIGuideBaseController;
use App\Services\APIGuide\APIGuideCustomerProvisionService;

/**
 * Roles & Permissions reads and mutations.
 * PHP 7.4.33 compatible.
 */
class RolesPermissionsApiController extends APIGuideBaseController
{
    use AdminScreenTrait;
    use RolesPermissionsOperations;

    /** @var APIGuideCustomerProvisionService */
    protected $customerProvisionService;

    public function __construct()
    {
        parent::__construct();
        $this->customerProvisionService = new APIGuideCustomerProvisionService();
    }

    public function documentRoles()
    {
        $this->agApiFragment = true;

        try {
            return $this->jsonFromAdminResult(
                $this->rolesPermissions(),
                'Roles & Permissions could not be loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide roles screen failed.');

            return $this->jsonFromAdminResult(null, 'Roles & Permissions could not be loaded.');
        }
    }
}
