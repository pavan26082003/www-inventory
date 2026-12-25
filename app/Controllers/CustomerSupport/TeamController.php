<?php

namespace App\Controllers\CustomerSupport;

/**
 * Team list, detail, and member page selection. PHP 7.4.33 compatible.
 */
class TeamController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        return $this->showStaffPage('teams', 'Teams', 'team.view', array(
            'json' => 'customer-support/api/teams'
        ));
    }

    /**
     * @param string $teamId
     * @return mixed
     */
    public function detail($teamId)
    {
        return $this->showStaffPage('team-detail', 'Team', 'team.view', array(
            'json' => 'customer-support/api/teams/' . rawurlencode((string) $teamId)
        ));
    }

    /**
     * @param string $teamId
     * @return mixed
     */
    public function members($teamId)
    {
        return $this->showStaffPage('team-members', 'Team Members', 'team.view', array(
            'json' => 'customer-support/api/teams/' . rawurlencode((string) $teamId) . '/members'
        ));
    }
}
