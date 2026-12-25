<?php
namespace Api\V1\HRMS\RecruitmentV2;

class RecruitmentOverviewApiController extends RecruitmentV2BaseApiController
{
    public function data()
    {
        if ($e = $this->guard('dashboard.view')) { return $e; }
        return $this->ok(function () {
            return $this->model->overview($this->getHrmsBrandId());
        }, 'Recruitment V2 overview loaded.');
    }

    public function schema()
    {
        if ($e = $this->guard('dashboard.view')) { return $e; }
        $status = $this->model->schemaStatus();
        $status['can_initialize'] = \App\Services\HRMS\Recruitment\RecruitmentPermissionResolver::can($this->getHrmsPermissions(), 'setup.manage');
        return $this->hrmsJsonSuccess($status, 'Recruitment V2 availability.');
    }

    public function install()
    {
        return $this->hrmsJsonError('The legacy Recruitment V2 write workflow is retired. Use the current Recruitment module.', 410);
        if ($e = $this->guard('setup.manage')) { return $e; }
        return $this->ok(function () {
            return $this->model->installSchema($this->getHrmsBrandId());
        }, 'Recruitment V2 foundation initialized.');
    }

    public function lookups()
    {
        if ($e = $this->guard('jobs.view')) { return $e; }
        return $this->ok(function () {
            return $this->model->lookups($this->getHrmsBrandId());
        }, 'Recruitment V2 lookups loaded.');
    }
}
