<?php

namespace Api\V1\customerSupport\Teams;

/**
 * Team list data. PHP 7.4.33 compatible.
 */
class TeamsDataApiController extends \Api\V1\customerSupport\CustomerSupportController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canCustomerSupport('team.view')) {
            return $this->fail('You do not have permission to view teams.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();

            return $this->ok($this->teamsPayload());
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support team data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load teams.', 500);
        }
    }

    /**
     * @param string $teamId
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function show($teamId)
    {
        if (!$this->canCustomerSupport('team.view')) {
            return $this->fail('You do not have permission to view this team.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();

            return $this->ok($this->detailPayload($teamId));
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            return $this->fail('Team was not found.', 404);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support team detail data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load this team.', 500);
        }
    }

    /**
     * @param string $teamId
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function members($teamId)
    {
        if (!$this->canCustomerSupport('team.view')) {
            return $this->fail('You do not have permission to view team members.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();

            return $this->ok($this->membersPayload($teamId));
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            return $this->fail('Team was not found.', 404);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support team member data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load team members.', 500);
        }
    }

    /**
     * @param array $data
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function ok(array $data)
    {
        return $this->response->setJSON(array(
            'success' => true,
            'data' => $data
        ));
    }

    /**
     * @param string $message
     * @param int $status
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function fail($message, $status)
    {
        return $this->response->setStatusCode((int) $status)->setJSON(array(
            'success' => false,
            'message' => (string) $message
        ));
    }
}
