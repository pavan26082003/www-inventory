<?php

namespace Api\V1\APIGuide;

defined('SYSTEMPATH') || exit('No direct script access allowed');

use App\Controllers\APIGuide\APIGuideBaseController;

/**
 * Admin Employee Directory operations.
 * Mirrors CustomerTeamApiController against Admin team scope.
 * PHP 7.4.33 compatible.
 */
class AdminTeamApiController extends APIGuideBaseController
{
    public function adminTeamData()
    {
        $access = $this->adminTeamJsonGate();
        if ($access !== true) {
            return $access;
        }

        try {
            $service = new \App\Services\APIGuide\APIGuideAdminEmployeeDirectoryService();
            $data = $service->pageData($this->getAPIGuideContext(), false);
        } catch (\Throwable $e) {
            log_message('error', 'API Guide admin employee directory API read failed.');
            return $this->adminTeamJson(array(
                'success' => false,
                'message' => 'Employee Directory data is temporarily unavailable.',
                'data' => array(),
            ), 503);
        }

        return $this->adminTeamJson(array(
            'success' => true,
            'message' => '',
            'data' => $data,
        ));
    }

    public function saveAdminTeamEmployee()
    {
        return $this->adminTeamAction('saveEmployee');
    }

    public function updateAdminTeamEmployee()
    {
        return $this->adminTeamAction('updateEmployee');
    }

    public function deleteAdminTeamEmployeeJson()
    {
        return $this->adminTeamAction('deleteEmployee');
    }

    public function sendAdminTeamInvitation()
    {
        return $this->adminTeamAction('sendInvitation');
    }

    public function resendAdminTeamInvitation()
    {
        return $this->adminTeamAction('sendInvitation', true);
    }

    public function sendAdminTeamInvitationsBulk()
    {
        return $this->adminTeamAction('sendBulk');
    }

    public function refreshAdminTeamFromFactor()
    {
        $access = $this->adminTeamJsonGate();
        if ($access !== true) {
            return $access;
        }

        try {
            $service = new \App\Services\APIGuide\APIGuideAdminEmployeeDirectoryService();
            $data = $service->pageData($this->getAPIGuideContext(), true);
        } catch (\Throwable $e) {
            log_message('error', 'API Guide admin employee directory API refresh failed.');
            return $this->adminTeamJson(array(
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

        return $this->adminTeamJson(array(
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

    public function adminTeamEmployeeDetails()
    {
        return $this->adminTeamAction('details');
    }

    public function adminTeamIdentityStatus()
    {
        return $this->adminTeamAction('details');
    }

    public function verifyAdminTeamFactor()
    {
        $access = $this->adminTeamJsonGate();
        if ($access !== true) {
            return $access;
        }

        $payload = $this->adminTeamPayload();
        try {
            $service = new \App\Services\APIGuide\APIGuideAdminEmployeeDirectoryService();
            $result = $service->verifyEmployee($this->getAPIGuideContext(), $payload);
        } catch (\Throwable $e) {
            log_message('error', 'API Guide admin employee Factor verification API failed.');
            return $this->adminTeamJson(array(
                'success' => false,
                'message' => 'Factor identity verification is temporarily unavailable.',
            ), 503);
        }

        return $this->adminTeamResult($result);
    }

    public function confirmAdminTeamEmployeeJson()
    {
        return $this->adminTeamAction('confirmEmployee');
    }

    public function assignAdminTeamSoftware()
    {
        return $this->adminTeamAction('assignSoftware');
    }

    public function confirmAdminTeamEmployee($memberId = 0)
    {
        $access = $this->requireAdminTeamManager();
        if ($access !== true) {
            return $access;
        }
        $service = new \App\Services\APIGuide\APIGuideAdminEmployeeDirectoryService();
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

        return redirect()->to(site_url('api-guide/admin/team'));
    }

    public function deleteAdminTeamEmployee($memberId = 0)
    {
        $access = $this->requireAdminTeamManager();
        if ($access !== true) {
            return $access;
        }
        $service = new \App\Services\APIGuide\APIGuideAdminEmployeeDirectoryService();
        $result = $service->deleteEmployee($this->getAPIGuideContext(), array(
            'member_id' => (int) $memberId,
            'finance_user_id' => (int) $memberId,
        ));
        if (!empty($result['success'])) {
            session()->setFlashdata('ag_success', (string) ($result['message'] ?? 'Employee deleted.'));
        } else {
            session()->setFlashdata(
                'ag_error',
                (string) ($result['message'] ?? 'Unable to delete this employee.')
            );
        }

        return redirect()->to(site_url('api-guide/admin/team'));
    }

    /**
     * @return mixed
     */
    protected function adminTeamJsonGate()
    {
        $portal = $this->requirePortalAccess();
        if ($portal !== true) {
            return $this->adminTeamJson(array(
                'success' => false,
                'message' => 'Sign in to manage the employee directory.',
            ), 401);
        }

        if (!$this->accessService->canManageAdminTeam($this->getAPIGuideContext())) {
            return $this->adminTeamJson(array(
                'success' => false,
                'message' => 'You cannot manage the Admin Employee Directory.',
            ), 403);
        }

        return true;
    }

    protected function adminTeamPayload()
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }

        return is_array($payload) ? $payload : array();
    }

    protected function adminTeamResult(array $result)
    {
        $ok = !empty($result['success']);
        if (!isset($result['success']) && isset($result['employee'])) {
            $ok = true;
        }

        return $this->adminTeamJson(array(
            'success' => $ok,
            'message' => (string) ($result['message'] ?? ''),
            'data' => $result,
        ), $ok ? 200 : 422);
    }

    /**
     * @param array $body
     * @param int   $status
     * @return \CodeIgniter\HTTP\Response
     */
    protected function adminTeamJson(array $body, $status = 200)
    {
        $hash = function_exists('csrf_hash') ? (string) csrf_hash() : '';
        $body['csrf_hash'] = $hash;
        if ($hash !== '' && function_exists('csrf_header')) {
            $this->response->setHeader(csrf_header(), $hash);
        }

        return $this->response->setStatusCode((int) $status)->setJSON($body);
    }

    protected function adminTeamAction($method, $resend = false)
    {
        $access = $this->adminTeamJsonGate();
        if ($access !== true) {
            return $access;
        }

        try {
            $service = new \App\Services\APIGuide\APIGuideAdminEmployeeDirectoryService();
            $payload = $this->adminTeamPayload();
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
            log_message('error', 'API Guide admin employee directory operation failed.');
            return $this->adminTeamJson(array(
                'success' => false,
                'message' => 'Employee Directory operation is temporarily unavailable.',
            ), 503);
        }

        return $this->adminTeamResult($result);
    }

    /**
     * @return mixed
     */
    protected function requireAdminTeamManager()
    {
        $portal = $this->requirePortalAccess();

        if ($portal !== true) {
            return $portal;
        }

        $context = $this->getAPIGuideContext();

        if (!$this->accessService->canManageAdminTeam($context)) {
            return $this->renderAccessDenied(
                'API Guide access denied',
                'Only Admin or Lead Developers can manage the Admin Employee Directory.'
            );
        }

        return true;
    }
}
