<?php

namespace Api\V1\APIGuide;

defined('SYSTEMPATH') || exit('No direct script access allowed');

use App\Controllers\APIGuide\APIGuideBaseController;

/**
 * Customer Employee Directory operations.
 * The page controller renders only views; all mutations and data loads
 * are served from here under the existing authorized/CSRF-protected routes.
 * PHP 7.4.33 compatible.
 */
class CustomerTeamApiController extends APIGuideBaseController
{
    public function customerTeamData()
    {
        $access = $this->customerTeamJsonGate();
        if ($access !== true) {
            return $access;
        }

        try {
            $service = new \App\Services\APIGuide\APIGuideEmployeeDirectoryService();
            $data = $service->pageData($this->getAPIGuideContext(), false);
        } catch (\Throwable $e) {
            log_message('error', 'API Guide employee directory API read failed.');
            return $this->customerTeamJson(array(
                'success' => false,
                'message' => 'Employee Directory data is temporarily unavailable.',
                'data' => array(),
            ), 503);
        }

        if (!empty($data['scope_unavailable'])) {
            return $this->customerTeamJson(array(
                'success' => false,
                'message' => (string) ($data['message'] ?? 'Factor company membership is unavailable.'),
            ), 503);
        }
        if (!empty($data['scope_denied'])) {
            return $this->customerTeamJson(array(
                'success' => false,
                'message' => (string) ($data['message'] ?? 'You are not authorized for this company.'),
            ), 403);
        }

        return $this->customerTeamJson(array(
            'success' => true,
            'message' => '',
            'data' => $data,
        ));
    }

    public function saveCustomerTeamEmployee()
    {
        return $this->customerTeamAction('saveEmployee');
    }

    public function updateCustomerTeamEmployee()
    {
        return $this->customerTeamAction('updateEmployee');
    }

    public function deleteCustomerTeamEmployeeJson()
    {
        return $this->customerTeamAction('deleteEmployee');
    }

    public function sendCustomerTeamInvitation()
    {
        return $this->customerTeamAction('sendInvitation');
    }

    public function resendCustomerTeamInvitation()
    {
        return $this->customerTeamAction('sendInvitation', true);
    }

    public function sendCustomerTeamInvitationsBulk()
    {
        return $this->customerTeamAction('sendBulk');
    }

    public function refreshCustomerTeamFromFactor()
    {
        $access = $this->customerTeamJsonGate();
        if ($access !== true) {
            return $access;
        }

        try {
            $service = new \App\Services\APIGuide\APIGuideEmployeeDirectoryService();
            $data = $service->pageData($this->getAPIGuideContext(), true);
            if (!empty($data['scope_unavailable'])) {
                return $this->customerTeamJson(array(
                    'success' => false,
                    'message' => (string) ($data['message'] ?? 'Factor company membership is unavailable.'),
                ), 503);
            }
            if (!empty($data['scope_denied'])) {
                return $this->customerTeamJson(array(
                    'success' => false,
                    'message' => (string) ($data['message'] ?? 'You are not authorized for this company.'),
                ), 403);
            }
        } catch (\Throwable $e) {
            log_message('error', 'API Guide employee directory API refresh failed.');
            return $this->customerTeamJson(array(
                'success' => false,
                'message' => 'Employee identity refresh is temporarily unavailable.',
            ), 503);
        }
        $meta = isset($data['identity_sync']) && is_array($data['identity_sync']) ? $data['identity_sync'] : array();
        $needs = (int) ($meta['needs_verify'] ?? 0);
        $available = !array_key_exists('api_available', $meta) || $meta['api_available'] !== false;
        if (!$available) {
            $message = 'Unable to refresh eFactor identities.';
        } elseif ($needs > 0) {
            $message = 'Employee identities refreshed. ' . $needs . ' employee' . ($needs === 1 ? '' : 's') . ' now need verification.';
        } else {
            $message = 'Employee identities refreshed. No changes found.';
        }

        return $this->customerTeamJson(array(
            'success' => $available,
            'message' => $message,
            'data' => array(
                'updated_count' => $needs,
                'checked' => (int) ($meta['checked'] ?? 0),
                'matched' => (int) ($meta['matched'] ?? 0),
                'users' => $data['users'],
                'summary' => $data['summary'],
                'identity_sync' => $meta,
            ),
        ), $available ? 200 : 422);
    }

    public function customerTeamEmployeeDetails()
    {
        return $this->customerTeamAction('details');
    }

    public function customerTeamIdentityStatus()
    {
        return $this->customerTeamAction('details');
    }

    public function inviteCustomerTeamUser()
    {
        $access = $this->requireCustomerTeamManager();

        if ($access !== true) {
            return $access;
        }

        $service = new \App\Services\APIGuide\APIGuideCustomerTeamService();
        $context = $this->getAPIGuideContext();
        $posted = $this->request->getPost('software_ids');
        $posted = is_array($posted) ? $posted : array();
        $name = (string) $this->request->getPost('user_name');
        $email = (string) $this->request->getPost('user_email');
        $phone = (string) $this->request->getPost('phone');
        $department = (string) $this->request->getPost('department');
        $designation = (string) $this->request->getPost('designation');
        $result = $service->invite(
            $context,
            $name,
            $email,
            $posted,
            site_url('api-guide/team/accept'),
            $phone,
            $department,
            $designation,
            array(
                'factor_user_id' => (int) $this->request->getPost('factor_user_id'),
                'designation' => $designation,
                'send_invitation' => (string) $this->request->getPost('send_app_invitation') === '1',
            )
        );

        if (!empty($result['ok'])) {
            $this->recordAudit('customer_team.invite', array(
                'resource_type' => 'customer_team_user',
                'resource_id' => (string) ($result['child_id'] ?? 0),
                'metadata' => array(
                    'name' => (string) ($result['name'] ?? ''),
                    'email' => (string) ($result['email'] ?? ''),
                    'software_ids' => isset($result['software_ids']) ? $result['software_ids'] : array(),
                    'email_sent' => !empty($result['email_sent']),
                ),
            ));
            $this->flashInviteResult($result);
        } else {
            session()->setFlashdata('ag_team_old', array(
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'department' => $department,
                'designation' => $designation,
                'software_ids' => $posted,
            ));
            session()->setFlashdata(
                'ag_error',
                (string) ($result['message'] ?? 'Unable to add this employee.')
            );
        }

        return redirect()->to(site_url('api-guide/team'));
    }

    public function verifyCustomerTeamFactor()
    {
        $access = $this->customerTeamJsonGate();
        if ($access !== true) {
            return $access;
        }

        $payload = $this->customerTeamPayload();
        try {
            $service = new \App\Services\APIGuide\APIGuideEmployeeDirectoryService();
            $result = $service->verifyEmployee($this->getAPIGuideContext(), $payload);
        } catch (\Throwable $e) {
            log_message('error', 'API Guide employee Factor verification API failed.');
            return $this->customerTeamJson(array(
                'success' => false,
                'message' => 'Factor identity verification is temporarily unavailable.',
            ), 503);
        }

        return $this->customerTeamResult($result);
    }

    public function confirmCustomerTeamEmployeeJson()
    {
        return $this->customerTeamAction('confirmEmployee');
    }

    public function assignCustomerTeamSoftware()
    {
        return $this->customerTeamAction('assignSoftware');
    }

    public function refreshCustomerTeam()
    {
        $access = $this->requireCustomerTeamManager();
        if ($access !== true) {
            return $access;
        }
        $service = new \App\Services\APIGuide\APIGuideCustomerTeamService();
        $result = $service->refreshIdentities($this->getAPIGuideContext());
        $this->flashInviteResult($result);

        return redirect()->to(site_url('api-guide/team'));
    }

    public function confirmCustomerTeamEmployee($memberId = 0)
    {
        $access = $this->requireCustomerTeamManager();
        if ($access !== true) {
            return $access;
        }
        $blocked = $this->customerScopeBlock((int) $memberId);
        if ($blocked !== null) {
            return $blocked;
        }
        $service = new \App\Services\APIGuide\APIGuideEmployeeDirectoryService();
        $result = $service->confirmEmployee($this->getAPIGuideContext(), array(
            'member_id' => (int) $memberId,
            'finance_user_id' => (int) $memberId,
        ));
        if (!empty($result['success'])) {
            session()->setFlashdata('ag_success', (string) ($result['message'] ?? 'Employee confirmed.'));
        } else {
            session()->setFlashdata(
                'ag_error',
                (string) ($result['message'] ?? 'Unable to confirm this employee.')
            );
        }

        return redirect()->to(site_url('api-guide/team'));
    }

    public function deleteCustomerTeamEmployee($memberId = 0)
    {
        $access = $this->requireCustomerTeamManager();
        if ($access !== true) {
            return $access;
        }
        $blocked = $this->customerScopeBlock((int) $memberId);
        if ($blocked !== null) {
            return $blocked;
        }
        $service = new \App\Services\APIGuide\APIGuideCustomerTeamService();
        $result = $service->deleteEmployee($this->getAPIGuideContext(), (int) $memberId);
        $this->flashInviteResult($result);

        return redirect()->to(site_url('api-guide/team'));
    }

    public function resendCustomerTeamInvite($memberId = 0)
    {
        $access = $this->requireCustomerTeamManager();

        if ($access !== true) {
            return $access;
        }
        $blocked = $this->customerScopeBlock((int) $memberId);
        if ($blocked !== null) {
            return $blocked;
        }

        $service = new \App\Services\APIGuide\APIGuideCustomerTeamService();
        $result = $service->resendInvite(
            $this->getAPIGuideContext(),
            (int) $memberId,
            site_url('api-guide/team/accept')
        );

        if (!empty($result['ok'])) {
            $this->recordAudit('customer_team.invite', array(
                'resource_type' => 'customer_team_user',
                'resource_id' => (string) ($result['child_id'] ?? 0),
                'metadata' => array(
                    'name' => (string) ($result['name'] ?? ''),
                    'email' => (string) ($result['email'] ?? ''),
                    'email_sent' => !empty($result['email_sent']),
                    'resent' => true,
                ),
            ));
            $this->flashInviteResult($result);
        } else {
            session()->setFlashdata(
                'ag_error',
                (string) ($result['message'] ?? 'Unable to resend the invite.')
            );
        }

        return redirect()->to(site_url('api-guide/team'));
    }

    protected function flashInviteResult(array $result)
    {
        if (!empty($result['email_sent'])) {
            session()->setFlashdata('ag_success', 'Invite sent successfully.');

            return;
        }

        session()->setFlashdata(
            'ag_error',
            (string) ($result['message'] ?? 'Employee created, but the invitation email could not be sent. Use Resend Invite after email configuration is fixed.')
        );
    }

    public function updateCustomerTeamAccess($memberId = 0)
    {
        $access = $this->requireCustomerTeamManager();

        if ($access !== true) {
            return $access;
        }
        $blocked = $this->customerScopeBlock((int) $memberId);
        if ($blocked !== null) {
            return $blocked;
        }

        $service = new \App\Services\APIGuide\APIGuideCustomerTeamService();
        $posted = $this->request->getPost('software_ids');
        $posted = is_array($posted) ? $posted : array();
        $details = array();
        if ((string) $this->request->getPost('employee_profile') === '1') {
            $details = array(
                'name' => (string) $this->request->getPost('user_name'),
                'phone' => (string) $this->request->getPost('phone'),
                'department' => (string) $this->request->getPost('department'),
                'designation' => (string) $this->request->getPost('designation'),
            );
        }
        $result = $service->updateAccess(
            $this->getAPIGuideContext(),
            (int) $memberId,
            $posted,
            $details
        );

        if (!empty($result['ok'])) {
            $this->recordAudit('customer_team.access_update', array(
                'resource_type' => 'customer_team_user',
                'resource_id' => (string) ($result['child_id'] ?? 0),
                'metadata' => array(
                    'name' => (string) ($result['name'] ?? ''),
                    'software_ids' => isset($result['software_ids']) ? $result['software_ids'] : array(),
                ),
            ));
            session()->setFlashdata('ag_success', 'Software access updated.');
        } else {
            session()->setFlashdata(
                'ag_error',
                (string) ($result['message'] ?? 'Unable to update software access.')
            );
        }

        return redirect()->to(site_url('api-guide/team'));
    }

    public function setCustomerTeamStatus($memberId = 0)
    {
        $access = $this->requireCustomerTeamManager();

        if ($access !== true) {
            return $access;
        }

        $blocked = $this->customerScopeBlock((int) $memberId);
        if ($blocked !== null) {
            return $blocked;
        }
        $active = (string) $this->request->getPost('active') === '1';
        $service = new \App\Services\APIGuide\APIGuideCustomerTeamService();
        $result = $service->setActive(
            $this->getAPIGuideContext(),
            (int) $memberId,
            $active
        );

        if (!empty($result['ok'])) {
            $this->recordAudit(
                $active ? 'customer_team.reactivate' : 'customer_team.deactivate',
                array(
                    'resource_type' => 'customer_team_user',
                    'resource_id' => (string) ($result['child_id'] ?? 0),
                    'metadata' => array(
                        'name' => (string) ($result['name'] ?? ''),
                    ),
                )
            );
            session()->setFlashdata('ag_success', (string) ($result['message'] ?? 'Updated.'));
        } else {
            session()->setFlashdata(
                'ag_error',
                (string) ($result['message'] ?? 'Unable to update this employee.')
            );
        }

        return redirect()->to(site_url('api-guide/team'));
    }

    /**
     * @return mixed
     */
    protected function customerScopeBlock($memberId)
    {
        $memberId = (int) $memberId;
        if ($memberId <= 0) {
            return null;
        }
        $decision = (new \App\Services\APIGuide\APIGuideCustomerDirectoryScope())->authorizeMember(
            $this->getAPIGuideContext(),
            $memberId
        );
        if (!empty($decision['ok'])) {
            return null;
        }
        $status = 403;
        if (!empty($decision['unavailable'])) {
            $status = 503;
        } elseif (!empty($decision['not_found'])) {
            $status = 404;
        }

        return $this->customerTeamJson(array(
            'success' => false,
            'scope_denied' => $status === 403,
            'message' => (string) ($decision['message'] ?? 'This employee is outside the selected company or branch.'),
        ), $status);
    }

    protected function customerTeamJsonGate()
    {
        $portal = $this->requirePortalAccess();
        if ($portal !== true) {
            return $this->customerTeamJson(array(
                'success' => false,
                'message' => 'Sign in to manage the employee directory.',
            ), 401);
        }

        if (!$this->accessService->canManageCustomerTeam($this->getAPIGuideContext())) {
            return $this->customerTeamJson(array(
                'success' => false,
                'message' => 'Customer employees cannot manage the Employee Directory.',
            ), 403);
        }

        return true;
    }

    protected function customerTeamPayload()
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }

        return is_array($payload) ? $payload : array();
    }

    protected function customerTeamResult(array $result)
    {
        if (!empty($result['scope_unavailable'])) {
            return $this->customerTeamJson(array(
                'success' => false,
                'message' => (string) ($result['message'] ?? 'Factor company membership is unavailable.'),
                'data' => $result,
            ), 503);
        }
        if (!empty($result['scope_denied'])) {
            return $this->customerTeamJson(array(
                'success' => false,
                'message' => (string) ($result['message'] ?? 'This employee is outside the selected company or branch.'),
                'data' => $result,
            ), 403);
        }

        $ok = !empty($result['success']);
        if (!isset($result['success']) && isset($result['employee']) && $result['employee'] !== null) {
            $ok = true;
        }

        return $this->customerTeamJson(array(
            'success' => $ok,
            'message' => (string) ($result['message'] ?? ''),
            'data' => $result,
        ), $ok ? 200 : 422);
    }

    /**
     * Directory JSON responses carry the current CSRF hash so the next
     * request can follow token regeneration. Authorization is unchanged.
     *
     * @param array $body
     * @param int   $status
     * @return \CodeIgniter\HTTP\Response
     */
    protected function customerTeamJson(array $body, $status = 200)
    {
        $hash = function_exists('csrf_hash') ? (string) csrf_hash() : '';
        $body['csrf_hash'] = $hash;
        if ($hash !== '' && function_exists('csrf_header')) {
            $this->response->setHeader(csrf_header(), $hash);
        }

        return $this->response->setStatusCode((int) $status)->setJSON($body);
    }

    protected function customerTeamAction($method, $resend = false)
    {
        $access = $this->customerTeamJsonGate();
        if ($access !== true) {
            return $access;
        }

        try {
            $service = new \App\Services\APIGuide\APIGuideEmployeeDirectoryService();
            $payload = $this->customerTeamPayload();
            $memberId = (int) ($payload['member_id'] ?? $payload['finance_user_id'] ?? 0);
            if ($memberId > 0) {
                $blocked = $this->customerScopeBlock($memberId);
                if ($blocked !== null) {
                    return $blocked;
                }
            }
            if ($method === 'sendInvitation') {
                $result = $service->sendInvitation($this->getAPIGuideContext(), $payload, (bool) $resend);
            } elseif ($method === 'sendBulk') {
                $result = $service->sendBulk($this->getAPIGuideContext(), $payload);
            } elseif ($method === 'saveEmployee') {
                $result = $service->saveEmployee($this->getAPIGuideContext(), $payload);
            } elseif ($method === 'updateEmployee') {
                $result = $service->updateEmployee($this->getAPIGuideContext(), $payload);
            } elseif ($method === 'deleteEmployee') {
                $result = $service->deleteEmployee($this->getAPIGuideContext(), $payload);
            } elseif ($method === 'confirmEmployee') {
                $result = $service->confirmEmployee($this->getAPIGuideContext(), $payload);
            } elseif ($method === 'assignSoftware') {
                $result = $service->assignSoftware($this->getAPIGuideContext(), $payload);
            } else {
                $result = $service->details($this->getAPIGuideContext(), $payload);
            }
        } catch (\Throwable $e) {
            log_message('error', 'API Guide employee directory operation failed.');
            return $this->customerTeamJson(array(
                'success' => false,
                'message' => 'Employee Directory operation is temporarily unavailable.',
            ), 503);
        }

        return $this->customerTeamResult($result);
    }

    /**
     * @return mixed
     */
    protected function requireCustomerTeamManager()
    {
        $portal = $this->requirePortalAccess();

        if ($portal !== true) {
            return $portal;
        }

        $context = $this->getAPIGuideContext();

        if (!$this->accessService->canManageCustomerTeam($context)) {
            return $this->renderAccessDenied(
                'API Guide access denied',
                'Only the primary Customer can manage API Guide users.'
            );
        }

        return true;
    }
}
