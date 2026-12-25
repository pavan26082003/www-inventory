<?php

namespace Api\V1\HRMS\Recruitment;

use App\Services\HRMS\Recruitment\RecruitmentReferralService;

/** Employee self-service careers and referral-link API. PHP 7.4 compatible. */
class RecruitmentReferralApiController extends RecruitmentBaseApiController
{
    /** @var RecruitmentReferralService */
    protected $referralService;

    public function __construct()
    {
        parent::__construct();
        $this->referralService = new RecruitmentReferralService();
    }

    public function overview()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) { return $loginError; }

        return $this->safeJson(function () {
            return $this->referralService->overview(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->getHrmsPermissions()
            );
        }, 'Employee careers and referral data loaded.');
    }
}
