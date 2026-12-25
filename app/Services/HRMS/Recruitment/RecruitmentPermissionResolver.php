<?php

namespace App\Services\HRMS\Recruitment;

/**
 * Canonical Recruitment permission intents.
 *
 * Active legacy talent.* grants remain aliases while brands migrate to the
 * canonical recruitment.* keys. Read permissions never authorize writes.
 */
class RecruitmentPermissionResolver
{
    public static function hasWildcard(array $userPermissions): bool
    {
        return in_array('*', $userPermissions, true);
    }

    public static function hasAny(array $userPermissions, array $keys): bool
    {
        if (self::hasWildcard($userPermissions)) { return true; }
        foreach ($keys as $key) {
            if ($key !== '' && in_array($key, $userPermissions, true)) { return true; }
        }
        return false;
    }

    public static function keysFor(string $intent): array
    {
        $map = array(
            'dashboard.view' => array(
                'recruitment.dashboard.view', 'recruitment.view', 'recruitment.manage',
                'recruitment.workforce.view', 'recruitment.workforce.manage',
                'recruitment.hiring_requests.view', 'recruitment.hiring_requests.create',
                'recruitment.hiring_requests.review', 'recruitment.hiring_requests.approve',
                'recruitment.hiring_requests.manage', 'recruitment.jobs.view',
                'recruitment.jobs.manage', 'recruitment.applications.view',
                'recruitment.applications.manage', 'recruitment.candidates.view',
                'recruitment.candidates.manage', 'recruitment.interviews.view',
                'recruitment.interviews.manage', 'recruitment.decisions.view',
                'recruitment.decisions.manage', 'recruitment.offers.view',
                'recruitment.offers.manage', 'recruitment.setup.view', 'recruitment.setup.manage',
                'talent.view', 'talent.hiring_requests.view', 'talent.hiring_requests.manage',
                'talent.hiring_requests.approve', 'talent.jobs.view', 'talent.jobs.manage',
                'talent.candidates.view', 'talent.candidates.manage', 'talent.interviews.view',
                'talent.interviews.manage', 'talent.offers.view', 'talent.offers.manage',
                'talent.offers.approve', 'talent.onboarding.view', 'talent.onboarding.manage',
            ),
            'workforce.view' => array('recruitment.workforce.view', 'recruitment.workforce.manage', 'recruitment.view', 'recruitment.manage', 'departments.view', 'departments.manage', 'headcount.view', 'headcount.manage', 'talent.view', 'talent.hiring_requests.view', 'talent.hiring_requests.manage', 'talent.hiring_requests.approve', 'talent.jobs.view', 'talent.jobs.manage'),
            'workforce.manage' => array('recruitment.workforce.manage', 'recruitment.manage', 'departments.manage', 'headcount.manage'),
            'hiring_requests.view' => array('recruitment.hiring_requests.view', 'recruitment.hiring_requests.create', 'recruitment.hiring_requests.review', 'recruitment.hiring_requests.approve', 'recruitment.hiring_requests.manage', 'recruitment.view', 'recruitment.manage', 'talent.view', 'talent.hiring_requests.view', 'talent.hiring_requests.manage', 'talent.hiring_requests.approve'),
            'hiring_requests.create' => array('recruitment.hiring_requests.create', 'recruitment.hiring_requests.manage', 'recruitment.manage', 'talent.hiring_requests.manage'),
            'hiring_requests.review' => array('recruitment.hiring_requests.review', 'recruitment.hiring_requests.approve', 'recruitment.hiring_requests.manage', 'recruitment.manage', 'talent.hiring_requests.approve'),
            'hiring_requests.approve' => array('recruitment.hiring_requests.approve', 'recruitment.hiring_requests.manage', 'recruitment.manage', 'talent.hiring_requests.approve'),
            'hiring_requests.cancel' => array('recruitment.hiring_requests.create', 'recruitment.hiring_requests.review', 'recruitment.hiring_requests.approve', 'recruitment.hiring_requests.manage', 'recruitment.manage', 'talent.hiring_requests.manage', 'talent.hiring_requests.approve'),
            'hiring_requests.restore' => array('recruitment.hiring_requests.restore', 'recruitment.hiring_requests.manage', 'recruitment.manage'),
            'jobs.view' => array('recruitment.jobs.view', 'recruitment.jobs.manage', 'recruitment.jobs.publish', 'recruitment.view', 'recruitment.manage', 'talent.view', 'talent.jobs.view', 'talent.jobs.manage'),
            'jobs.manage' => array('recruitment.jobs.manage', 'recruitment.manage', 'talent.jobs.manage'),
            'jobs.publish' => array('recruitment.jobs.publish', 'recruitment.jobs.manage', 'recruitment.manage', 'talent.jobs.manage'),
            'jobs.unplanned' => array('recruitment.jobs.unplanned', 'recruitment.jobs.manage', 'recruitment.manage', 'talent.jobs.manage'),
            'sourcing.view' => array('recruitment.sourcing.view', 'recruitment.sourcing.manage', 'recruitment.jobs.view', 'recruitment.jobs.manage', 'recruitment.view', 'recruitment.manage', 'talent.view', 'talent.jobs.view', 'talent.jobs.manage'),
            'sourcing.manage' => array('recruitment.sourcing.manage', 'recruitment.jobs.manage', 'recruitment.manage', 'talent.jobs.manage'),
            'candidates.view' => array('recruitment.candidates.view', 'recruitment.candidates.manage', 'recruitment.applications.view', 'recruitment.applications.manage', 'recruitment.view', 'recruitment.manage', 'talent.view', 'talent.candidates.view', 'talent.candidates.manage'),
            'candidates.manage' => array('recruitment.candidates.manage', 'recruitment.applications.manage', 'recruitment.manage', 'talent.candidates.manage'),
            'applications.view' => array('recruitment.applications.view', 'recruitment.applications.manage', 'recruitment.candidates.view', 'recruitment.candidates.manage', 'recruitment.view', 'recruitment.manage', 'talent.view', 'talent.candidates.view', 'talent.candidates.manage'),
            'applications.manage' => array('recruitment.applications.manage', 'recruitment.candidates.manage', 'recruitment.manage', 'talent.candidates.manage'),
            'applications.skip_stage' => array('recruitment.applications.skip_stage', 'recruitment.manage'),
            'candidate_pool.view' => array('recruitment.candidate_pool.view', 'recruitment.candidate_pool.manage', 'recruitment.talent_pool.view', 'recruitment.talent_pool.manage', 'recruitment.candidates.view', 'recruitment.candidates.manage', 'recruitment.view', 'recruitment.manage'),
            'candidate_pool.manage' => array('recruitment.candidate_pool.manage', 'recruitment.talent_pool.manage', 'recruitment.candidates.manage', 'recruitment.manage'),
            'candidates.override_duplicate' => array('recruitment.candidates.override_duplicate', 'recruitment.manage'),
            'candidates.scope.all' => array('recruitment.candidates.scope.all', 'recruitment.applications.scope.all', 'recruitment.manage'),
            'candidates.scope.department' => array('recruitment.candidates.scope.department', 'recruitment.applications.scope.department'),
            'interviews.view' => array('recruitment.interviews.view', 'recruitment.interviews.manage', 'recruitment.interviews.scorecard', 'recruitment.view', 'recruitment.manage', 'talent.view', 'talent.interviews.view', 'talent.interviews.manage'),
            'interviews.manage' => array('recruitment.interviews.manage', 'recruitment.manage', 'talent.interviews.manage'),
            'interviews.scorecard' => array('recruitment.interviews.scorecard', 'recruitment.interviews.manage', 'recruitment.manage', 'talent.interviews.manage'),
            'decisions.view' => array('recruitment.decisions.view', 'recruitment.decisions.manage', 'recruitment.interviews.view', 'recruitment.interviews.manage', 'recruitment.view', 'recruitment.manage', 'talent.view', 'talent.interviews.view', 'talent.interviews.manage'),
            'decisions.manage' => array('recruitment.decisions.manage', 'recruitment.manage'),
            'decisions.override' => array('recruitment.decisions.override', 'recruitment.manage'),
            'offers.view' => array('recruitment.offers.view', 'recruitment.offers.manage', 'recruitment.offers.approve', 'recruitment.offers.send', 'recruitment.view', 'recruitment.manage', 'talent.view', 'talent.offers.view', 'talent.offers.manage', 'talent.offers.approve'),
            'offers.manage' => array('recruitment.offers.manage', 'recruitment.manage', 'talent.offers.manage'),
            'offers.approve' => array('recruitment.offers.approve', 'recruitment.manage', 'talent.offers.approve'),
            'offers.send' => array('recruitment.offers.send', 'recruitment.offers.manage', 'recruitment.manage', 'talent.offers.manage'),
            'offers.direct_override' => array('recruitment.offers.direct_override', 'recruitment.manage'),
            'onboarding.view' => array(
                'recruitment.onboarding.view', 'recruitment.onboarding.manage',
                'recruitment.documents.verify', 'recruitment.identity.verify',
                'recruitment.requirements.waive', 'recruitment.employee.convert',
                'recruitment.onboarding.documents.verify', 'recruitment.onboarding.identity.verify',
                'recruitment.onboarding.acknowledgements.manage', 'recruitment.onboarding.handovers.manage',
                'recruitment.onboarding.readiness.approve', 'recruitment.onboarding.convert',
                'recruitment.onboarding.waive', 'recruitment.view', 'recruitment.manage',
                'talent.view', 'talent.onboarding.view', 'talent.onboarding.manage',
            ),
            'onboarding.manage' => array('recruitment.onboarding.manage', 'recruitment.manage', 'talent.onboarding.manage'),
            'onboarding.documents.verify' => array('recruitment.documents.verify', 'recruitment.onboarding.documents.verify', 'recruitment.onboarding.manage', 'recruitment.manage', 'talent.onboarding.manage'),
            'onboarding.identity.verify' => array('recruitment.identity.verify', 'recruitment.onboarding.identity.verify', 'recruitment.onboarding.manage', 'recruitment.manage', 'talent.onboarding.manage'),
            'onboarding.acknowledgements.manage' => array('recruitment.onboarding.acknowledgements.manage', 'recruitment.onboarding.manage', 'recruitment.manage', 'talent.onboarding.manage'),
            'onboarding.handovers.manage' => array('recruitment.onboarding.handovers.manage', 'recruitment.onboarding.manage', 'recruitment.manage', 'talent.onboarding.manage'),
            'onboarding.readiness.approve' => array('recruitment.onboarding.readiness.approve', 'recruitment.onboarding.manage', 'recruitment.manage', 'talent.onboarding.manage'),
            'onboarding.convert' => array('recruitment.employee.convert', 'recruitment.onboarding.convert', 'recruitment.manage', 'talent.onboarding.manage'),
            'onboarding.waive' => array('recruitment.requirements.waive', 'recruitment.onboarding.waive', 'recruitment.manage', 'talent.onboarding.manage'),
            'communications.retry' => array('recruitment.communications.manage', 'recruitment.communications.retry', 'recruitment.offers.send', 'recruitment.manage'),
            'selection.scope.all' => array('recruitment.selection.scope.all', 'recruitment.manage'),
            'selection.scope.department' => array('recruitment.selection.scope.department'),
            'setup.view' => array('recruitment.setup.view', 'recruitment.setup.manage', 'recruitment.forms.manage', 'recruitment.careers.manage', 'recruitment.workflows.manage', 'recruitment.interview_kits.manage', 'recruitment.templates.manage', 'recruitment.offer_templates.manage', 'recruitment.communications.manage', 'recruitment.referrals.manage', 'recruitment.sources.manage', 'recruitment.sla.manage', 'recruitment.view', 'recruitment.manage'),
            'setup.manage' => array('recruitment.setup.manage', 'recruitment.manage'),
            'forms.view' => array('recruitment.setup.view', 'recruitment.setup.manage', 'recruitment.forms.manage', 'recruitment.view', 'recruitment.manage'),
            'forms.manage' => array('recruitment.forms.manage', 'recruitment.setup.manage', 'recruitment.manage'),
            'careers.manage' => array('recruitment.careers.manage', 'recruitment.setup.manage', 'recruitment.manage'),
            'workflows.manage' => array('recruitment.workflows.manage', 'recruitment.setup.manage', 'recruitment.manage'),
            'interview_kits.manage' => array('recruitment.interview_kits.manage', 'recruitment.setup.manage', 'recruitment.manage'),
            'offer_templates.manage' => array('recruitment.templates.manage', 'recruitment.offer_templates.manage', 'recruitment.setup.manage', 'recruitment.offers.manage', 'recruitment.manage'),
            'communications.manage' => array('recruitment.communications.manage', 'recruitment.setup.manage', 'recruitment.manage'),
            'referrals.manage' => array('recruitment.referrals.manage', 'recruitment.setup.manage', 'recruitment.manage'),
            'sources.manage' => array('recruitment.sources.manage', 'recruitment.sourcing.manage', 'recruitment.setup.manage', 'recruitment.manage'),
            'sla.manage' => array('recruitment.sla.manage', 'recruitment.setup.manage', 'recruitment.manage'),
            'scope.all' => array('recruitment.manage', 'recruitment.hiring_requests.approve', 'recruitment.hiring_requests.manage', 'recruitment.jobs.manage', 'talent.hiring_requests.approve', 'talent.hiring_requests.manage', 'talent.jobs.manage'),
        );
        $intent = strtolower(trim($intent));
        return isset($map[$intent]) ? $map[$intent] : array();
    }

    public static function can(array $userPermissions, string $intent): bool
    {
        return self::hasAny($userPermissions, self::keysFor($intent));
    }

    public static function hiringRequestScopeMode(array $userPermissions): string
    {
        if (self::can($userPermissions, 'scope.all') || self::can($userPermissions, 'hiring_requests.approve') || self::can($userPermissions, 'hiring_requests.review')) {
            return 'all';
        }
        return 'own';
    }
}
