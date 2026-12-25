<?php

namespace Api\V1\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\RecruitmentDashboardModel;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use App\Services\HRMS\Recruitment\RecruitmentScopeResolver;

/** Read-only Recruitment dashboard API. */
class RecruitmentDashboardApiController extends RecruitmentBaseApiController
{
    /** @var RecruitmentDashboardModel */
    protected $dashboardModel;

    public function __construct()
    {
        parent::__construct();
        $this->dashboardModel = new RecruitmentDashboardModel();
    }

    public function data()
    {
        $guard = $this->guardIntent('dashboard.view');
        if ($guard) {
            return $guard;
        }

        $permissions = $this->getHrmsPermissions();
        $access = array(
            'workforce' => RecruitmentPermissionResolver::can($permissions, 'workforce.view'),
            'requests' => RecruitmentPermissionResolver::can($permissions, 'hiring_requests.view'),
            'jobs' => RecruitmentPermissionResolver::can($permissions, 'jobs.view'),
            'applications' => RecruitmentPermissionResolver::can($permissions, 'applications.view'),
            'candidates' => RecruitmentPermissionResolver::can($permissions, 'candidates.view'),
            'interviews' => RecruitmentPermissionResolver::can($permissions, 'interviews.view'),
            'decisions' => RecruitmentPermissionResolver::can($permissions, 'decisions.view'),
            'offers' => RecruitmentPermissionResolver::can($permissions, 'offers.view'),
            'setup' => RecruitmentPermissionResolver::can($permissions, 'setup.view'),
            'hiring_scope' => RecruitmentPermissionResolver::hiringRequestScopeMode($permissions),
            'candidate_scope' => RecruitmentScopeResolver::candidateScopeMode($permissions),
            'selection_scope' => RecruitmentScopeResolver::selectionScopeMode($permissions),
            'jobs_all' => RecruitmentPermissionResolver::can($permissions, 'scope.all'),
        );

        return $this->safeJson(function () use ($access) {
            return $this->dashboardModel->getDashboard(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $access
            );
        }, 'Recruitment dashboard loaded.');
    }
}
