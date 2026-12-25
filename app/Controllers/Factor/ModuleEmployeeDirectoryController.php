<?php

namespace App\Controllers\Factor;

use App\Services\Factor\FactorEmployeeDirectoryService;
use App\Services\Factor\FactorModuleLaunchService;

/**
 * Employee directory for Procurement, Asset Management, Sales, and DMS.
 * Finance keeps its existing directory and uses the same owner-role guard.
 * PHP 7.4.33 compatible.
 */
class ModuleEmployeeDirectoryController extends \Security_Controller
{
    public function page($appId = '')
    {
        $appId = strtolower(trim((string) $appId));
        $service = new FactorEmployeeDirectoryService();
        if ($service->moduleKey($appId) === '' || $appId === 'finance') {
            return redirect()->to(site_url('dashboard/applications'));
        }
        $actorUserId = (int) ($this->login_user->id ?? 0);
        $launch = (new FactorModuleLaunchService())->read($actorUserId, array($service->moduleKey($appId)));
        $message = '';
        $result = array();
        if (strtolower((string) $this->request->getMethod()) === 'post') {
            $action = (string) $this->request->getPost('directory_action');
            $brandId = (string) ($this->request->getPost('brand_id') ?: ($launch['brand_id'] ?? ''));
            $branchId = (string) ($this->request->getPost('branch_id') ?: ($launch['branch_id'] ?? ''));
            if ($action === 'search') {
                $result = $service->search($actorUserId, $brandId, (string) $this->request->getPost('query'));
            } elseif ($action === 'save') {
                $result = $service->savePending(
                    $actorUserId,
                    $appId,
                    $brandId,
                    $branchId,
                    (string) $this->request->getPost('email'),
                    (string) $this->request->getPost('display_name'),
                    (string) $this->request->getPost('role_key')
                );
            } elseif ($action === 'invite') {
                $result = $service->invite($actorUserId, $appId, (int) $this->request->getPost('directory_id'));
            } elseif ($action === 'activate') {
                $result = $service->activate($actorUserId, $appId, (int) $this->request->getPost('directory_id'));
            } elseif ($action === 'sync_grid') {
                $result = $service->syncGrid(
                    $actorUserId,
                    $appId,
                    (string) ($this->request->getPost('brand_id') ?: ($launch['brand_id'] ?? '')),
                    (string) ($this->request->getPost('branch_id') ?: ($launch['branch_id'] ?? ''))
                );
            }
            $message = (string) ($result['message'] ?? '');
        }
        return view('factor/employee_directory', array(
            'app_id' => $appId,
            'brand_id' => (string) ($launch['brand_id'] ?? ''),
            'branch_id' => (string) ($launch['branch_id'] ?? ''),
            'message' => $message,
            'result' => $result,
        ));
    }
}
