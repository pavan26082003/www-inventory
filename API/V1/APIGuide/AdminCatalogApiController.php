<?php

namespace Api\V1\APIGuide;

defined('SYSTEMPATH') || exit('No direct script access allowed');

use App\Controllers\APIGuide\APIGuideBaseController;
use App\Services\APIGuide\APIGuideAdminService;

/**
 * Manage Catalogue reads and mutations.
 * PHP 7.4.33 compatible.
 */
class AdminCatalogApiController extends APIGuideBaseController
{
    use AdminScreenTrait;
    use AdminCatalogOperations;

    /** @var APIGuideAdminService */
    protected $adminService;

    public function __construct()
    {
        parent::__construct();
        $this->adminService = new APIGuideAdminService();
    }

    public function documentCatalog()
    {
        $this->agApiFragment = true;

        try {
            return $this->jsonFromAdminResult(
                $this->index(),
                'Manage Catalogue could not be loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide manage catalogue failed.');

            return $this->jsonFromAdminResult(null, 'Manage Catalogue could not be loaded.');
        }
    }

    public function documentGroupForm($moduleId = 0)
    {
        $this->agApiFragment = true;

        try {
            return $this->jsonFromAdminResult(
                $this->newGroup($moduleId),
                'Manage Catalogue could not be loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide module form failed.');

            return $this->jsonFromAdminResult(null, 'Manage Catalogue could not be loaded.');
        }
    }

    public function documentEndpointForm($moduleId = 0, $groupId = 0)
    {
        $this->agApiFragment = true;

        try {
            return $this->jsonFromAdminResult(
                $this->newEndpoint($moduleId, $groupId),
                'Manage Catalogue could not be loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide endpoint form failed.');

            return $this->jsonFromAdminResult(null, 'Manage Catalogue could not be loaded.');
        }
    }

    public function documentEditEndpoint($id = 0)
    {
        $this->agApiFragment = true;

        try {
            return $this->jsonFromAdminResult(
                $this->editEndpoint($id),
                'Manage Catalogue could not be loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide endpoint edit failed.');

            return $this->jsonFromAdminResult(null, 'Manage Catalogue could not be loaded.');
        }
    }

    public function documentImport($moduleId = 0)
    {
        $this->agApiFragment = true;

        try {
            return $this->jsonFromAdminResult(
                $this->importModule($moduleId),
                'Manage Catalogue could not be loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide import form failed.');

            return $this->jsonFromAdminResult(null, 'Manage Catalogue could not be loaded.');
        }
    }
}
