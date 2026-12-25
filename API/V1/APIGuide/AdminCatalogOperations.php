<?php

namespace Api\V1\APIGuide;

defined('SYSTEMPATH') || exit('No direct script access allowed');

trait AdminCatalogOperations
{
    public function index()
    {
        $access = $this->requireEditorAccess();

        if ($access !== true) {
            return $access;
        }

        /*
         * Manage Catalogue is ERP software maintenance only.
         * Platform Test APIs (is_platform / users) stay in Developer Guide
         * and are not listed here. Records are not deleted.
         *
         * Junior Developer: server-side filter to assigned software only.
         * Lead / Admin: all normal software.
         */
        $context = $this->getAPIGuideContext();
        $adminModules = array();
        foreach ($this->adminService->allModulesWithEndpoints() as $module) {
            if (!is_array($module)) {
                continue;
            }

            if (!empty($module['is_platform'])) {
                continue;
            }

            $adminModules[] = $module;
        }

        $adminModules = $this->accessService->filterManageCatalogueModules(
            $context,
            $adminModules
        );
        $emptyReason = $this->accessService->catalogueEmptyReason(
            $context,
            $adminModules
        );

        return $this->presentAdmin(
                array(
                    'pageType' => 'admin-catalog',
                    'pageTitle' => 'Manage API Catalogue',
                    'adminModules' => $adminModules,
                    'catalogueEmptyReason' => $emptyReason,
                    'catalogueEmptyMessage' => $this->accessService->catalogueEmptyMessage($emptyReason, $this->getAPIGuideDisplayContext()),
                )
        );
    }

    public function newModule()
    {
        $context = $this->getAPIGuideContext();
        if (!$this->accessService->canCreateSoftware($context)) {
            return $this->renderAccessDenied(
                'Add software access denied',
                'You do not have permission to add API Guide software.'
            );
        }

        return $this->presentAdmin(
                array(
                    'pageType' => 'admin-module-form',
                    'pageTitle' => 'Add Software',
                    'editModule' => array(),
                    'formAction' =>
                        site_url('api-guide/admin/module/create'),
                )
        );
    }

    public function createModule()
    {
        $context = $this->getAPIGuideContext();
        if (!$this->accessService->canCreateSoftware($context)) {
            return $this->renderAccessDenied(
                'Add software access denied',
                'You do not have permission to add API Guide software.'
            );
        }

        return $this->saveModuleInternal(0);
    }

    public function editModule($id)
    {
        return $this->renderAccessDenied(
            'Edit Software disabled',
            'Software metadata editing is no longer available from Manage Catalogue.'
        );
    }

    public function updateModule($id)
    {
        return $this->renderAccessDenied(
            'Edit Software disabled',
            'Software metadata editing is no longer available from Manage Catalogue.'
        );
    }

    public function newGroup($moduleId = 0)
    {
        $moduleId = (int) $moduleId;
        $access = $this->requireSoftwareManagePermission(
            'manage_catalogue',
            $moduleId,
            'Add module access denied',
            'You do not have permission to add modules under this software.'
        );

        if ($access !== true) {
            return $access;
        }

        $module = $this->adminService->moduleById($moduleId);

        if (empty($module) || !empty($module['is_platform'])) {
            return $this->renderNotFound(
                'Selected software was not found.'
            );
        }

        return $this->presentAdmin(
                array(
                    'pageType' => 'admin-group-form',
                    'pageTitle' => 'Add Module',
                    'parentSoftware' => $module,
                    'editGroup' => array(
                        'module_id' => $moduleId,
                        'sort_order' => 100,
                    ),
                    'formAction' => site_url(
                        'api-guide/admin/module/' . $moduleId . '/group/create'
                    ),
                    'editCatalogReturnUrl' => $this->catalogContextUrl(
                        array(
                            'module_slug' => (string) ($module['slug'] ?? ''),
                        )
                    ),
                )
        );
    }

    public function createGroup($moduleId = 0)
    {
        $moduleId = (int) $moduleId;
        $access = $this->requireSoftwareManagePermission(
            'manage_catalogue',
            $moduleId,
            'Add module access denied',
            'You do not have permission to add modules under this software.'
        );

        if ($access !== true) {
            return $access;
        }

        $module = $this->adminService->moduleById($moduleId);

        if (empty($module) || !empty($module['is_platform'])) {
            return redirect()
                ->to(site_url('api-guide/admin'))
                ->with('ag_error', 'Selected software was not found.');
        }

        try {
            $postedModuleId = (int) $this->request->getPost('module_id');
            if ($postedModuleId > 0 && $postedModuleId !== $moduleId) {
                throw new \RuntimeException(
                    'Parent software mismatch. Reload Manage Catalogue and try again.'
                );
            }

            $groupInput = $this->request->getPost();
            if (!is_array($groupInput)) {
                $groupInput = array();
            }
            if (array_key_exists('module_name', $groupInput)) {
                $groupInput['name'] = $groupInput['module_name'];
            }

            $result = $this->adminService->createGroupUnderModule(
                $moduleId,
                $groupInput
            );

            $after = $result['after'] ?? array();

            $this->recordAudit(
                'group.create',
                array(
                    'resource_type' => 'group',
                    'resource_id' => (string) ($result['id'] ?? ''),
                    'module_slug' => (string) ($module['slug'] ?? ''),
                    'after' => $after,
                )
            );

            return redirect()
                ->to(
                    $this->catalogContextUrl(
                        array(
                            'module_slug' => (string) ($module['slug'] ?? ''),
                            'group_slug' => (string) ($after['slug'] ?? ''),
                        )
                    )
                )
                ->with('ag_success', 'Module added successfully.');
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide group create failed: ' . $e->getMessage()
            );

            return redirect()
                ->back()
                ->withInput()
                ->with('ag_error', $e->getMessage());
        }
    }

    public function archiveGroup($moduleId, $groupId)
    {
        return $this->changeGroupStatus($moduleId, $groupId, 'archived', 'archive_module');
    }

    public function activateGroup($moduleId, $groupId)
    {
        return $this->changeGroupStatus($moduleId, $groupId, 'active', 'restore_module');
    }

    public function deleteGroup($moduleId, $groupId)
    {
        $moduleId = (int) $moduleId;
        $groupId = (int) $groupId;
        $access = $this->requireSoftwareManagePermission(
            'delete_module',
            $moduleId,
            'Delete module access denied',
            'You do not have permission to manage this Software.'
        );

        if ($access !== true) {
            return $access;
        }

        $software = $this->adminService->moduleById($moduleId);
        if (!is_array($software) || empty($software)) {
            return $this->renderAccessDenied(
                'Delete module access denied',
                'Software was not found.'
            );
        }

        try {
            $result = $this->adminService->deleteGroupCatalogue($moduleId, $groupId);
            $before = $result['before'] ?? array();
            $this->recordAudit(
                'group.delete',
                array(
                    'resource_type' => 'group',
                    'resource_id' => (string) ($result['id'] ?? ''),
                    'module_slug' => (string) ($software['slug'] ?? ''),
                    'before' => $before,
                    'after' => null,
                    'metadata' => array(
                        'software' => (string) ($software['name'] ?? ''),
                        'module' => (string) ($before['name'] ?? ''),
                        'endpoint_count' => (int) ($result['endpoint_count'] ?? 0),
                    ),
                )
            );

            return redirect()
                ->to(
                    $this->catalogContextUrl(
                        array(
                            'module_slug' => (string) ($software['slug'] ?? ''),
                        )
                    )
                )
                ->with('ag_success', 'Module deleted successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'API Guide module delete failed: ' . $e->getMessage());

            return redirect()
                ->back()
                ->with('ag_error', 'Module could not be deleted.');
        }
    }

    /**
     * @param int    $moduleId
     * @param int    $groupId
     * @param string $status
     * @param string $permission
     * @return mixed
     */
    private function changeGroupStatus($moduleId, $groupId, $status, $permission)
    {
        $moduleId = (int) $moduleId;
        $groupId = (int) $groupId;
        $title = $status === 'archived'
            ? 'Archive module access denied'
            : 'Restore module access denied';
        $access = $this->requireSoftwareManagePermission(
            $permission,
            $moduleId,
            $title,
            'You do not have permission to change this module.'
        );

        if ($access !== true) {
            return $access;
        }

        $software = $this->adminService->moduleById($moduleId);
        if (!is_array($software) || empty($software)) {
            return $this->renderAccessDenied($title, 'Software was not found.');
        }

        try {
            $result = $this->adminService->setGroupStatus($moduleId, $groupId, $status);
            $after = $result['after'] ?? array();
            $this->recordAudit(
                'group.update',
                array(
                    'resource_type' => 'group',
                    'resource_id' => (string) ($result['id'] ?? ''),
                    'module_slug' => (string) ($software['slug'] ?? ''),
                    'before' => $result['before'] ?? null,
                    'after' => $after,
                )
            );

            return redirect()
                ->to(
                    $this->catalogContextUrl(
                        array(
                            'module_slug' => (string) ($software['slug'] ?? ''),
                            'group_slug' => (string) ($after['slug'] ?? ''),
                        )
                    )
                )
                ->with(
                    'ag_success',
                    $status === 'archived'
                        ? 'Module archived.'
                        : 'Module restored.'
                );
        } catch (\Throwable $e) {
            return redirect()
                ->back()
                ->with('ag_error', $e->getMessage());
        }
    }

    /**
     * @param int $moduleId
     * @return mixed|null
     */
    private function denyImportWhenSoftwareHasEndpoints($moduleId)
    {
        $count = (new \App\Models\APIGuide\APIGuideAdminModel())
            ->countEndpointsForModule((int) $moduleId);
        if ($count > 0) {
            return $this->renderAccessDenied(
                'Import APIs is not available',
                'Import APIs is only available when this software has no endpoints.'
            );
        }

        return null;
    }

    public function archiveModule($id)
    {
        $id = (int) $id;
        $access = $this->requireSoftwareManagePermission(
            'archive_module',
            $id,
            'Archive software access denied',
            'You do not have permission to archive this software.'
        );

        if ($access !== true) {
            return $access;
        }

        return $this->setModuleStatusInternal(
            $id,
            'archived',
            true
        );
    }

    public function activateModule($id)
    {
        $id = (int) $id;
        $access = $this->requireSoftwareManagePermission(
            'restore_module',
            $id,
            'Restore software access denied',
            'You do not have permission to restore this software.'
        );

        if ($access !== true) {
            return $access;
        }

        return $this->setModuleStatusInternal(
            $id,
            'active',
            true
        );
    }

    public function deleteModule($id)
    {
        $id = (int) $id;
        $context = $this->getAPIGuideContext();

        if (!$this->accessService->canDeleteSoftware($context)) {
            return $this->renderAccessDenied(
                'Delete software access denied',
                'You do not have the Delete Software permission.'
            );
        }

        $access = $this->requireSoftwareManagePermission(
            'manage_catalogue',
            $id,
            'Delete software access denied',
            'You do not have permission to delete this software.'
        );
        if ($access !== true) {
            return $access;
        }

        if (!$this->accessService->canManageSoftware($context, $id)) {
            return $this->renderAccessDenied(
                'Delete software access denied',
                'You do not have permission to delete this software.'
            );
        }

        try {
            $confirmName = trim((string) $this->request->getPost('confirm_name'));

            $result = $this->adminService->deleteModule(
                $id,
                (int) ($context['erp_user_id'] ?? 0),
                $confirmName
            );

            $before = $result['before'] ?? array();
            $counts = isset($result['counts']) && is_array($result['counts'])
                ? $result['counts']
                : array();

            $this->recordAudit(
                'module.permanent_delete',
                array(
                    'resource_type' => 'module',
                    'resource_id' => (string) ($result['id'] ?? ''),
                    'module_slug' => (string) ($before['slug'] ?? ''),
                    'before' => $before,
                    'after' => null,
                    'metadata' => array(
                        'software_name' => (string) ($before['name'] ?? ''),
                        'module_count' => (int) ($result['module_count'] ?? ($counts['module_count'] ?? 0)),
                        'endpoint_count' => (int) ($result['endpoint_count'] ?? ($counts['endpoint_count'] ?? 0)),
                        'parameter_count' => (int) ($result['parameter_count'] ?? ($counts['parameter_count'] ?? 0)),
                        'response_count' => (int) ($result['response_count'] ?? ($counts['response_count'] ?? 0)),
                    ),
                )
            );

            $name = trim((string) ($before['name'] ?? 'Software'));

            return redirect()
                ->to(site_url('api-guide/admin'))
                ->with(
                    'ag_success',
                    $name . ' and its API Guide documentation were permanently deleted.'
                );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide module delete failed: ' . $e->getMessage()
            );

            return redirect()
                ->back()
                ->with('ag_error', $e->getMessage());
        }
    }

    public function importModule($moduleId)
    {
        $moduleId = (int) $moduleId;
        $access = $this->requireSoftwareManagePermission(
            'import_api',
            $moduleId,
            'Import access denied',
            'You do not have permission to import API documentation for this software.'
        );

        if ($access !== true) {
            return $access;
        }

        $module = $this->adminService->moduleById($moduleId);

        if (empty($module)) {
            return $this->renderNotFound('API catalogue module not found.');
        }

        $blocked = $this->denyImportWhenSoftwareHasEndpoints($moduleId);
        if ($blocked !== null) {
            return $blocked;
        }

        return $this->renderImportPage($module);
    }

    public function importTemplate($moduleId)
    {
        $moduleId = (int) $moduleId;
        $access = $this->requireSoftwareManagePermission(
            'import_api',
            $moduleId,
            'Import access denied',
            'You do not have permission to import API documentation for this software.'
        );

        if ($access !== true) {
            return $access;
        }

        $module = $this->adminService->moduleById($moduleId);

        if (empty($module)) {
            return $this->renderNotFound('API catalogue module not found.');
        }

        $slug = trim((string) ($module['slug'] ?? 'module'));
        $safeSlug = preg_replace('/[^a-z0-9-]+/i', '-', $slug);
        $safeSlug = trim((string) $safeSlug, '-');

        if ($safeSlug === '') {
            $safeSlug = 'module';
        }

        $header = array(
            'group_name',
            'name',
            'slug',
            'http_method',
            'path',
            'description',
            'auth_required',
            'permission_key',
            'version',
            'sort_order',
            'parameters_text',
            'responses_text',
        );

        $stream = fopen('php://temp', 'w+');
        fputcsv($stream, $header);
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader(
                'Content-Disposition',
                'attachment; filename="' . $safeSlug . '-api-import-template.csv"'
            )
            ->setBody("\xEF\xBB\xBF" . (string) $csv);
    }

    public function previewImport($moduleId)
    {
        $moduleId = (int) $moduleId;
        $access = $this->requireSoftwareManagePermission(
            'import_api',
            $moduleId,
            'Import access denied',
            'You do not have permission to import API documentation for this software.'
        );

        if ($access !== true) {
            return $access;
        }

        $module = $this->adminService->moduleById($moduleId);

        if (empty($module)) {
            return $this->renderNotFound('API catalogue module not found.');
        }

        $blocked = $this->denyImportWhenSoftwareHasEndpoints($moduleId);
        if ($blocked !== null) {
            return $blocked;
        }

        try {
            if (empty($this->request->getPost('confirm_real_routes'))) {
                throw new \InvalidArgumentException(
                    'Confirm that the CSV contains only real routes/controllers before previewing the import.'
                );
            }

            $file = $this->request->getFile('csv_file');

            if ($file === null || !$file->isValid() || $file->hasMoved()) {
                throw new \InvalidArgumentException('Choose a valid CSV file.');
            }

            $extension = strtolower((string) $file->getClientExtension());

            if ($extension !== 'csv') {
                throw new \InvalidArgumentException(
                    'Only CSV files are supported. In Excel, use Save As -> CSV UTF-8.'
                );
            }

            if ((int) $file->getSize() > (5 * 1024 * 1024)) {
                throw new \InvalidArgumentException(
                    'CSV file is too large. Maximum size is 5 MB.'
                );
            }

            $preview = $this->adminService->previewCsvImport(
                (int) $moduleId,
                (string) $file->getTempName()
            );

            $token = bin2hex(random_bytes(16));
            $session = \Config\Services::session();
            $session->set(
                'ag_api_import_' . $token,
                array(
                    'module_id' => (int) $moduleId,
                    'rows' => $preview['valid_rows'] ?? array(),
                    'created_at' => time(),
                )
            );

            return $this->renderImportPage(
                $module,
                array(
                    'importPreviewRows' => $preview['preview_rows'] ?? array(),
                    'importSummary' => $preview['summary'] ?? array(),
                    'importToken' => $token,
                )
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide import preview failed: ' . $e->getMessage()
            );

            return redirect()
                ->back()
                ->withInput()
                ->with('ag_error', $e->getMessage());
        }
    }

    public function commitImport($moduleId)
    {
        $moduleId = (int) $moduleId;
        $access = $this->requireSoftwareManagePermission(
            'import_api',
            $moduleId,
            'Import access denied',
            'You do not have permission to import API documentation for this software.'
        );

        if ($access !== true) {
            return $access;
        }

        $blocked = $this->denyImportWhenSoftwareHasEndpoints($moduleId);
        if ($blocked !== null) {
            return $blocked;
        }

        try {
            $token = strtolower(trim((string) $this->request->getPost('import_token')));

            if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
                throw new \InvalidArgumentException('Import preview token is invalid.');
            }

            $session = \Config\Services::session();
            $key = 'ag_api_import_' . $token;
            $stored = $session->get($key);

            if (!is_array($stored)) {
                throw new \InvalidArgumentException(
                    'Import preview has expired. Upload the CSV again.'
                );
            }

            if ((int) ($stored['module_id'] ?? 0) !== (int) $moduleId) {
                throw new \InvalidArgumentException('Import module does not match preview.');
            }

            if ((time() - (int) ($stored['created_at'] ?? 0)) > 1800) {
                $session->remove($key);
                throw new \InvalidArgumentException(
                    'Import preview has expired. Upload the CSV again.'
                );
            }

            $context = $this->getAPIGuideContext();
            $result = $this->adminService->commitCsvImport(
                (int) $moduleId,
                isset($stored['rows']) && is_array($stored['rows'])
                    ? $stored['rows']
                    : array(),
                (int) ($context['erp_user_id'] ?? 0)
            );

            $session->remove($key);

            $module = $result['module'] ?? array();

            $this->recordAudit(
                'endpoint.bulk_import',
                array(
                    'resource_type' => 'module',
                    'resource_id' => (string) ($module['id'] ?? $moduleId),
                    'module_slug' => (string) ($module['slug'] ?? ''),
                    'metadata' => array(
                        'imported' => (int) ($result['imported'] ?? 0),
                        'skipped' => (int) ($result['skipped'] ?? 0),
                        'failed' => (int) ($result['failed'] ?? 0),
                    ),
                )
            );

            $message = (int) ($result['imported'] ?? 0) . ' API(s) imported.';

            if ((int) ($result['skipped'] ?? 0) > 0) {
                $message .= ' ' . (int) $result['skipped'] . ' duplicate/conflicting API(s) skipped.';
            }

            if ((int) ($result['failed'] ?? 0) > 0) {
                $message .= ' ' . (int) $result['failed'] . ' API(s) failed validation/save.';
            }

            $importSlug = trim((string) ($module['slug'] ?? ''));
            if ($importSlug === '') {
                $importRow = $this->adminService->moduleById((int) $moduleId);
                $importSlug = trim((string) ($importRow['slug'] ?? ''));
            }

            return redirect()
                ->to(
                    $importSlug !== ''
                        ? $this->catalogContextUrl(
                            array('module_slug' => $importSlug)
                        )
                        : site_url('api-guide/admin')
                )
                ->with('ag_success', $message);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide import commit failed: ' . $e->getMessage()
            );

            return redirect()
                ->back()
                ->with('ag_error', $e->getMessage());
        }
    }

    public function newEndpoint($moduleId = 0, $groupId = 0)
    {
        $moduleId = (int) $moduleId;
        $groupId = (int) $groupId;
        $access = $this->requireSoftwareManagePermission(
            'add_api',
            $moduleId,
            'Add API documentation access denied',
            'You do not have permission to add API documentation for this software.'
        );

        if ($access !== true) {
            return $access;
        }

        $group = $this->addApiGroupForSoftware($moduleId, $groupId);
        if (empty($group)) {
            return $this->renderAccessDenied(
                'Add API documentation access denied',
                'Open Add API from a module in Manage Catalogue.'
            );
        }

        return $this->renderAddApiPage($moduleId, $group, array());
    }

    public function createEndpoint($moduleId = 0, $groupId = 0)
    {
        $moduleId = (int) $moduleId;
        $groupId = (int) $groupId;
        $access = $this->requireSoftwareManagePermission(
            'add_api',
            $moduleId,
            'Add API documentation access denied',
            'You do not have permission to add API documentation for this software.'
        );

        if ($access !== true) {
            return $access;
        }

        $software = $this->adminService->moduleById($moduleId);
        if (!is_array($software) || empty($software)) {
            return $this->renderAccessDenied(
                'Add API documentation access denied',
                'Open Add API from a module in Manage Catalogue.'
            );
        }

        $group = $this->addApiGroupForSoftware($moduleId, $groupId);
        if (empty($group)) {
            return $this->renderAccessDenied(
                'Add API documentation access denied',
                'That module does not belong to this software.'
            );
        }

        $upload = $this->request->getFile('api_zip');
        if ($upload && $upload->getError() !== UPLOAD_ERR_NO_FILE) {
            return $this->createEndpointFromZip($moduleId, $group, $software, $upload);
        }

        $postedPath = (string) $this->request->getPost('api_path');
        if ($postedPath === '') {
            $postedPath = (string) $this->request->getPost('path');
        }
        $path = $this->normalizeAddApiPath($postedPath);
        $method = strtoupper(trim((string) $this->request->getPost('http_method')));
        $error = '';

        if (!(new \App\Services\APIGuide\APIGuidePhpApiAnalyzer())->isValidApiPath($path)) {
            $error = 'Enter a valid API path such as /api/v1/sales/quotations.';
        } elseif (!in_array($method, array('GET', 'POST', 'PUT', 'PATCH', 'DELETE'), true)) {
            $error = 'Choose an HTTP method.';
        } else {
            $duplicate = (new \App\Models\APIGuide\APIGuideAdminModel())
                ->findDuplicateEndpoint($method, $path, 0, $moduleId);
            if (!empty($duplicate)) {
                $error = 'This API already exists.';
            }
        }

        if ($error !== '') {
            return $this->renderAddApiPage($moduleId, $group, array(
                'addApiError' => $error,
                'addApiPath' => $path,
                'addApiMethod' => $method,
            ));
        }

        $name = $this->addApiTitle($method, $path);

        return $this->saveEndpointInternal(0, array(
            'module_id' => $moduleId,
            'name' => $name,
            'slug' => $name,
            'http_method' => $method,
            'path' => $path,
            'group_name' => (string) ($group['name'] ?? ''),
            'group_slug' => (string) ($group['slug'] ?? ''),
            'auth_required' => '1',
            'description' => '',
            'permission_key' => '',
            'parameters' => array(),
            'responses' => array(),
        ));
    }

    /**
     * @param int   $moduleId
     * @param array $group
     * @param array $extra
     * @return mixed
     */
    private function renderAddApiPage($moduleId, array $group, array $extra)
    {
        $moduleId = (int) $moduleId;
        $groupId = (int) ($group['id'] ?? 0);
        $parentSoftware = $moduleId > 0
            ? $this->adminService->moduleById($moduleId)
            : array();
        if (!is_array($parentSoftware)) {
            $parentSoftware = array();
        }

        $returnUrl = !empty($parentSoftware['slug'])
            ? $this->catalogContextUrl(
                array(
                    'module_slug' => (string) $parentSoftware['slug'],
                    'group_slug' => (string) ($group['slug'] ?? ''),
                )
            )
            : site_url('api-guide/admin');

        $data = array(
            'pageType' => 'admin-endpoint-form',
            'pageTitle' => 'Add API',
            'parentSoftware' => $parentSoftware,
            'parentGroup' => $group,
            'addApiError' => '',
            'addApiPath' => '',
            'addApiMethod' => 'GET',
            'formAction' => $moduleId > 0 && $groupId > 0
                ? site_url('api-guide/admin/module/' . $moduleId . '/group/' . $groupId . '/endpoint/create')
                : site_url('api-guide/admin/endpoint/create'),
            'editCatalogReturnUrl' => $returnUrl,
        );

        foreach ($extra as $key => $value) {
            $data[$key] = $value;
        }

        return $this->presentAdmin($data);
    }

    /**
     * Optional source ZIP on Add API. Imports only the one selected route.
     *
     * @param array<string, mixed> $group
     * @param array<string, mixed> $software
     * @param \CodeIgniter\HTTP\Files\UploadedFile $upload
     * @return mixed
     */
    private function createEndpointFromZip($moduleId, array $group, array $software, $upload)
    {
        $moduleId = (int) $moduleId;
        $postedPath = trim((string) $this->request->getPost('api_path'));
        if ($postedPath === '') {
            $postedPath = trim((string) $this->request->getPost('path'));
        }
        $path = $postedPath === '' ? '' : $this->normalizeAddApiPath($postedPath);
        $method = strtoupper(trim((string) $this->request->getPost('http_method')));
        $context = $this->getAPIGuideContext();
        $pipeline = new \App\Services\APIGuide\APIGuideZipImportPipeline();
        $single = $pipeline->singleEndpointService();
        $form = array(
            'addApiPath' => $path,
            'addApiMethod' => $method !== '' ? $method : 'GET',
        );

        if (
            !$this->accessService->can($context, 'import_api')
            || !$this->accessService->can($context, 'add_api')
            || !$this->accessService->can($context, 'manage_catalogue')
        ) {
            $form['addApiError'] = 'ZIP import permission denied.';
            return $this->renderAddApiPage($moduleId, $group, $form);
        }
        if (
            !$upload->isValid()
            || $upload->hasMoved()
            || strtolower((string) $upload->getClientExtension()) !== 'zip'
        ) {
            $form['addApiError'] = 'Choose a valid ZIP containing the API route and controller.';
            return $this->renderAddApiPage($moduleId, $group, $form);
        }
        $support = \App\Services\APIGuide\APIGuideZipDiscoveryService::zipSupport();
        if (empty($support['ready'])) {
            session()->set('ag_zip_setup_help', 1);
            $form['addApiError'] = 'PHP ZIP support is not available. Open ZIP Setup Help, enable php_zip, and restart Apache.';
            return $this->renderAddApiPage($moduleId, $group, $form);
        }
        if ($path !== '' && !(new \App\Services\APIGuide\APIGuidePhpApiAnalyzer())->isValidApiPath($path)) {
            $form['addApiError'] = 'Enter a valid API path such as /api/v1/sales/quotations.';
            return $this->renderAddApiPage($moduleId, $group, $form);
        }
        if ($method !== '' && !in_array($method, array('GET', 'POST', 'PUT', 'PATCH', 'DELETE'), true)) {
            $form['addApiError'] = 'Choose an HTTP method.';
            return $this->renderAddApiPage($moduleId, $group, $form);
        }

        try {
            // Shared discover + internal OpenAPI generation (no openapi.json required).
            $discovery = $pipeline->discoverAndContract(
                $upload->getTempName(),
                (string) ($software['name'] ?? '')
            );
            $selected = $single->selectFromDiscovery($discovery, $method, $path);
        } catch (\InvalidArgumentException $e) {
            $form['addApiError'] = $e->getMessage();
            return $this->renderAddApiPage($moduleId, $group, $form);
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'PHP ZIP support is not available.') {
                session()->set('ag_zip_setup_help', 1);
            }
            $form['addApiError'] = $e->getMessage();
            return $this->renderAddApiPage($moduleId, $group, $form);
        }

        $entry = $selected['entry'];
        $docs = $pipeline->documentationForSave($entry);
        $finalMethod = strtoupper((string) ($entry['http_method'] ?? ''));
        $finalPath = $this->adminService->normalizeEndpointPath((string) ($entry['path'] ?? ''));
        $model = new \App\Models\APIGuide\APIGuideAdminModel();
        $summary = array(
            'discovered' => (int) $selected['discovered'],
            'imported' => 0,
            'duplicates' => 0,
            'documentation_filled' => 0,
            'partial_contracts' => array(),
            'missing_success' => array(),
            'missing_dependencies' => array(),
            'needs_attention' => 0,
            'errors' => array(),
            'warnings' => array(),
        );
        $existing = $this->matchingCatalogueEndpoint($model, $moduleId, $finalMethod, $finalPath);
        if ($existing) {
            // Never update previously imported endpoint response metadata.
            $summary['duplicates']++;
            $single->recordLimitations($summary, $finalMethod, $finalPath, $entry);
            return $this->zipImportReport('ZIP scan complete.', $summary);
        }
        $elsewhere = $model->findDuplicateEndpoint($finalMethod, $finalPath, 0, 0);
        if ($elsewhere && (int) ($elsewhere['module_id'] ?? 0) !== $moduleId) {
            $form['addApiError'] = 'This API already exists.';
            $form['addApiPath'] = $finalPath;
            $form['addApiMethod'] = $finalMethod;
            return $this->renderAddApiPage($moduleId, $group, $form);
        }

        $controller = basename(str_replace('\\', '/', (string) ($entry['source_controller'] ?? '')));
        $description = 'Source-inferred API documentation; not verified. Controller: ' .
            $controller . '::' . (string) ($entry['source_method'] ?? '');
        foreach ((array) ($entry['source_dependencies'] ?? array()) as $dependency) {
            if (stripos((string) $dependency, 'missing:') === 0) {
                $description .= ' Some source files were not in the ZIP, so the contract may be partial.';
                break;
            }
        }
        try {
            $saved = $this->adminService->saveEndpoint(0, array(
                'module_id' => $moduleId,
                'group_name' => (string) ($group['name'] ?? ''),
                'group_slug' => (string) ($group['slug'] ?? ''),
                'name' => (string) ($entry['name'] ?? ($finalMethod . ' ' . $finalPath)),
                'slug' => $single->endpointSlug($finalMethod, $finalPath),
                'http_method' => $finalMethod,
                'path' => $finalPath,
                'description' => $description,
                'initial_status' => (string) ($docs['initial_status'] ?? 'active'),
                'auth_required' => 1,
                'permission_key' => (string) ($docs['permission_key'] ?? ''),
                'parameters' => $docs['parameters'],
                'responses' => $docs['responses'],
            ), (int) ($context['erp_user_id'] ?? 0));
        } catch (\Throwable $e) {
            $form['addApiError'] = $e->getMessage();
            $form['addApiPath'] = $finalPath;
            $form['addApiMethod'] = $finalMethod;
            return $this->renderAddApiPage($moduleId, $group, $form);
        }
        $after = isset($saved['after']) && is_array($saved['after']) ? $saved['after'] : array();
        $this->recordAudit('endpoint.create', array(
            'resource_type' => 'endpoint',
            'resource_id' => (string) ($saved['id'] ?? ''),
            'module_slug' => (string) ($after['module_slug'] ?? ($software['slug'] ?? '')),
            'endpoint_slug' => (string) ($after['slug'] ?? ''),
            'metadata' => array('source' => 'add_api_zip', 'auto_published' => true),
        ));
        $summary['imported'] = 1;
        $single->recordLimitations($summary, $finalMethod, $finalPath, $entry);
        return $this->zipImportReport('ZIP scan complete.', $summary);
    }

    /**
     * @param array<string, mixed> $docs
     * @return array<int, array<string, mixed>>
     */
    private function zipFillExamples(array $docs)
    {
        $examples = array();
        foreach ((array) ($docs['examples'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $json = trim((string) ($row['example_json'] ?? ''));
            $code = (int) ($row['status_code'] ?? 0);
            if ($code < 100 || $code > 599 || $json === '') {
                continue;
            }
            $examples[] = array(
                'status_code' => $code,
                'example_json' => $json,
                'description' => !empty($row['partial'])
                    ? 'Source-inferred response; runtime contract not verified. Not every conditional branch or field is present in this example.'
                    : 'Source-inferred response; runtime contract not verified.',
            );
        }
        return $examples;
    }

    /**
     * @return array<string, mixed>
     */
    private function matchingCatalogueEndpoint($model, $moduleId, $method, $path)
    {
        $single = new \App\Services\APIGuide\APIGuideZipSingleEndpointService();
        $wanted = $single->canonicalPath($path);
        foreach ($model->getEndpointsForModuleAdmin((int) $moduleId) as $row) {
            if (!is_array($row)) {
                continue;
            }
            if (strtoupper((string) ($row['http_method'] ?? '')) !== strtoupper((string) $method)) {
                continue;
            }
            if ($single->canonicalPath((string) ($row['path'] ?? '')) === $wanted) {
                return $row;
            }
        }
        return array();
    }

    /**
     * @param array<string, mixed> $summary
     * @return mixed
     */
    private function zipImportReport($message, array $summary)
    {
        session()->set('ag_zip_report', array(
            'success' => true,
            'message' => (string) $message,
            'summary' => $summary,
        ));
        return redirect()->to(site_url('api-guide/admin'));
    }

    /**
     * @param string $raw
     * @return string
     */
    private function normalizeAddApiPath($raw)
    {
        $raw = trim((string) $raw);
        if (preg_match('#^[a-z][a-z0-9+\-.]*://#i', $raw)) {
            $parts = parse_url($raw);
            $raw = is_array($parts) && isset($parts['path']) ? (string) $parts['path'] : '';
        }
        $raw = (string) preg_replace('#/index\.php(?=/|$)#i', '', $raw);
        $query = strpos($raw, '?');
        if ($query !== false) {
            $raw = substr($raw, 0, $query);
        }

        return $this->adminService->normalizeEndpointPath($raw);
    }

    /**
     * @param int $moduleId
     * @param int $groupId
     * @return array
     */
    private function addApiGroupForSoftware($moduleId, $groupId)
    {
        $groupId = (int) $groupId;
        $moduleId = (int) $moduleId;
        if ($groupId <= 0 || $moduleId <= 0) {
            return array();
        }

        $groups = $this->adminService->groupsForModule($moduleId);
        foreach ($groups as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ((int) ($row['id'] ?? 0) !== $groupId) {
                continue;
            }
            if ((int) ($row['module_id'] ?? 0) !== $moduleId) {
                continue;
            }

            return $row;
        }

        return array();
    }

    /**
     * Readable internal title. Not shown on the Add API form.
     *
     * @param string $method
     * @param string $path
     * @return string
     */
    private function addApiTitle($method, $path)
    {
        $method = strtoupper(trim((string) $method));
        $segments = explode('/', trim((string) $path, '/'));
        $label = '';
        foreach ($segments as $segment) {
            $segment = trim((string) $segment);
            if ($segment === '' || $segment === 'api' || preg_match('/^v\d+$/i', $segment)) {
                continue;
            }
            if ($segment[0] === '{' || ctype_digit($segment)) {
                continue;
            }
            $label = ucwords(str_replace(array('-', '_'), ' ', $segment));
        }
        if ($label === '') {
            return $method . ' API';
        }

        $endsWithId = (bool) preg_match('#/(?:\{[^}]+\}|\d+)/?$#', (string) $path);
        if (!$endsWithId && $method === 'GET') {
            return 'List ' . $label;
        }
        if (!$endsWithId && $method === 'POST') {
            return 'Create ' . $label;
        }
        if (!$endsWithId && ($method === 'PUT' || $method === 'PATCH')) {
            return 'Update ' . $label;
        }
        if (!$endsWithId && $method === 'DELETE') {
            return 'Delete ' . $label;
        }

        return $method . ' ' . $label;
    }

    public function editEndpoint($id)
    {
        $id = (int) $id;

        try {
            $endpoint = $this->adminService->endpointById($id);
        } catch (\Throwable $e) {
            log_message('error', 'API Guide Edit API load failed: ' . $e->getMessage());
            return $this->renderAccessDenied(
                'API not found',
                'The requested API documentation record could not be loaded.'
            );
        }

        if (empty($endpoint) || !is_array($endpoint)) {
            return $this->renderAccessDenied(
                'API not found',
                'The requested API documentation record was not found.'
            );
        }

        $moduleId = (int) ($endpoint['module_id'] ?? 0);

        $access = $this->requireSoftwareManagePermission(
            'add_api',
            $moduleId,
            'Edit API documentation access denied',
            'You do not have permission to edit API documentation for this software.'
        );

        if ($access !== true) {
            return $access;
        }

        return $this->renderEditEndpointPage($id);
    }

    public function updateEndpoint($id)
    {
        $id = (int) $id;
        $endpoint = $this->adminService->endpointById($id);
        $moduleId = (int) ($endpoint['module_id'] ?? 0);

        $access = $this->requireSoftwareManagePermission(
            'add_api',
            $moduleId,
            'Edit API documentation access denied',
            'You do not have permission to edit API documentation for this software.'
        );

        if ($access !== true) {
            return $access;
        }

        $action = strtolower(trim((string) ($this->request->getPost('ag_edit_action') ?? 'save')));

        if ($action === 'analyze') {
            return $this->analyzeEditEndpoint($id);
        }

        return $this->savePasteUpdatedEndpoint($id);
    }

    /**
     * Text-only Analyze API step for Edit API paste workflow.
     *
     * @param int $id
     * @return mixed
     */
    protected function analyzeEditEndpoint($id)
    {
        try {
            $endpoint = $this->adminService->endpointById((int) $id);
            if (empty($endpoint) || !is_array($endpoint)) {
                throw new \RuntimeException('API endpoint not found.');
            }

            $analyzer = new \App\Services\APIGuide\APIGuidePhpApiAnalyzer();
            $enteredPath = $analyzer->normalizePath(
                (string) ($this->request->getPost('path') ?? ($endpoint['path'] ?? ''))
            );
            $sourceText = (string) ($this->request->getPost('updated_api_source') ?? '');

            if ($enteredPath === '' || !$analyzer->isValidApiPath($enteredPath)) {
                throw new \InvalidArgumentException(
                    'API Path is required and must be a valid path such as /api/v1/hrms/employees.'
                );
            }

            if (trim($sourceText) === '') {
                throw new \InvalidArgumentException(
                    'Paste the complete updated API into UPDATED API before analyzing.'
                );
            }

            $analysis = $analyzer->analyze(
                $sourceText,
                $enteredPath,
                (string) ($endpoint['http_method'] ?? 'GET')
            );

            // Manual method override from Review Missing Details (if posted).
            $manualMethod = strtoupper(trim((string) ($this->request->getPost('http_method') ?? '')));
            if (
                $manualMethod !== ''
                && in_array($manualMethod, array('GET', 'POST', 'PUT', 'PATCH', 'DELETE'), true)
            ) {
                $analysis['method'] = $manualMethod;
                $analysis['method_detected'] = true;
                if (isset($analysis['missing']['method'])) {
                    unset($analysis['missing']['method']);
                }
            }

            $changes = $analyzer->compare($endpoint, $analysis);

            return $this->renderEditEndpointPage(
                (int) $id,
                array(
                    'pasteAnalysis' => $analysis,
                    'pasteChanges' => $changes,
                    'pasteSource' => $sourceText,
                    'pastePath' => $enteredPath,
                    'editParameters' => isset($analysis['parameters']) && is_array($analysis['parameters'])
                        ? $analysis['parameters']
                        : array(),
                    'editResponses' => !empty($analysis['response']) && is_array($analysis['response'])
                        ? array($analysis['response'])
                        : array(),
                    'requestPreview' => (string) ($analysis['request_preview'] ?? '{}'),
                    'detectedMethod' => (string) ($analysis['method'] ?? ''),
                )
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide Analyze API failed: ' . $e->getMessage()
            );

            return redirect()
                ->back()
                ->withInput()
                ->with('ag_error', $e->getMessage());
        }
    }

    /**
     * Save Updated API from paste workflow (same ag_endpoints.id).
     *
     * @param int $id
     * @return mixed
     */
    protected function savePasteUpdatedEndpoint($id)
    {
        try {
            $id = (int) $id;
            $context = $this->getAPIGuideContext();
            $endpoint = $this->adminService->endpointById($id);

            if (empty($endpoint) || !is_array($endpoint)) {
                throw new \RuntimeException('API endpoint not found.');
            }

            $analyzer = new \App\Services\APIGuide\APIGuidePhpApiAnalyzer();
            $enteredPath = $analyzer->normalizePath(
                (string) ($this->request->getPost('path') ?? ($endpoint['path'] ?? ''))
            );
            $sourceText = (string) ($this->request->getPost('updated_api_source') ?? '');
            $useAdvanced = trim((string) ($this->request->getPost('ag_use_advanced') ?? '')) === '1';

            if ($enteredPath === '' || !$analyzer->isValidApiPath($enteredPath)) {
                throw new \InvalidArgumentException(
                    'API Path is required and must be a valid path such as /api/v1/hrms/employees.'
                );
            }

            $analysis = null;
            $changes = null;

            if (!$useAdvanced) {
                if (trim($sourceText) === '') {
                    throw new \InvalidArgumentException(
                        'Paste the updated API and click Analyze API before saving, or use Advanced / Review Details.'
                    );
                }

                if (trim((string) ($this->request->getPost('ag_analyzed') ?? '')) !== '1') {
                    throw new \InvalidArgumentException(
                        'Click Analyze API and review the detected changes before saving.'
                    );
                }

                $analysis = $analyzer->analyze(
                    $sourceText,
                    $enteredPath,
                    (string) ($endpoint['http_method'] ?? 'GET')
                );

                $manualMethod = strtoupper(trim((string) ($this->request->getPost('http_method') ?? '')));
                if (
                    $manualMethod !== ''
                    && in_array($manualMethod, array('GET', 'POST', 'PUT', 'PATCH', 'DELETE'), true)
                ) {
                    $analysis['method'] = $manualMethod;
                }

                $analysis['path'] = $enteredPath;
                $changes = $analyzer->compare($endpoint, $analysis);

                if (!empty($analysis['path_conflict'])
                    && trim((string) ($this->request->getPost('confirm_path') ?? '')) !== '1'
                ) {
                    throw new \InvalidArgumentException(
                        'Entered API Path conflicts with a path detected in the paste. Confirm the path before saving.'
                    );
                }

                if (!empty($changes['method_changed'])
                    && trim((string) ($this->request->getPost('confirm_method') ?? '')) !== '1'
                ) {
                    throw new \InvalidArgumentException(
                        'HTTP method change detected. Confirm the method change before saving.'
                    );
                }

                if (!empty($changes['has_removals'])
                    && trim((string) ($this->request->getPost('confirm_apply') ?? '')) !== '1'
                ) {
                    throw new \InvalidArgumentException(
                        'Parameter removals were detected. Confirm Apply Changes before saving.'
                    );
                }
            }

            $input = $this->request->getPost();
            unset($input['status'], $input['updated_api_source']);

            // Preserve software/module ownership from the existing endpoint.
            $input['module_id'] = (int) ($endpoint['module_id'] ?? 0);
            $input['slug'] = (string) ($endpoint['slug'] ?? '');
            $input['permission_key'] = (string) ($endpoint['permission_key'] ?? '');
            $input['version'] = (string) ($endpoint['version'] ?? 'v1');
            $input['sort_order'] = (int) ($endpoint['sort_order'] ?? 100);
            $input['auth_required'] = !empty($endpoint['auth_required']) ? 1 : 0;
            $input['group_name'] = (string) ($endpoint['group_name'] ?? 'General');
            $input['group_slug'] = (string) ($endpoint['group_slug'] ?? '');
            $input['path'] = $enteredPath;

            // Title / description: preserve unless explicitly posted non-empty change in Advanced.
            $postedName = trim((string) ($input['name'] ?? ''));
            $input['name'] = $postedName !== ''
                ? $postedName
                : (string) ($endpoint['name'] ?? '');
            if (!array_key_exists('description', $input)
                || trim((string) $input['description']) === ''
            ) {
                $input['description'] = (string) ($endpoint['description'] ?? '');
            }

            if (!$useAdvanced && is_array($analysis)) {
                $input['http_method'] = (string) ($analysis['method'] ?? ($endpoint['http_method'] ?? 'GET'));
                $input['parameters'] = isset($analysis['parameters']) && is_array($analysis['parameters'])
                    ? $analysis['parameters']
                    : array();

                $responses = array();
                if (!empty($analysis['response_detected']) && !empty($analysis['response'])) {
                    $responses[] = $analysis['response'];
                } elseif (isset($endpoint['responses']) && is_array($endpoint['responses'])) {
                    // Keep previous responses when new response was not reliably detected.
                    $responses = $endpoint['responses'];
                }
                $input['responses'] = $responses;
            } else {
                // Advanced fallback uses posted parameter/response tables.
                if (!isset($input['http_method']) || trim((string) $input['http_method']) === '') {
                    $input['http_method'] = (string) ($endpoint['http_method'] ?? 'GET');
                }
            }

            $result = $this->adminService->saveEndpoint(
                $id,
                $input,
                (int) ($context['erp_user_id'] ?? 0)
            );

            $after = $result['after'] ?? array();
            $auditAfter = array(
                'id' => (int) ($after['id'] ?? $id),
                'http_method' => (string) ($after['http_method'] ?? ''),
                'path' => (string) ($after['path'] ?? ''),
                'name' => (string) ($after['name'] ?? ''),
                'module_slug' => (string) ($after['module_slug'] ?? ''),
                'slug' => (string) ($after['slug'] ?? ''),
                'parameter_names' => array(),
                'response_status_codes' => array(),
                'changes' => is_array($changes) ? array(
                    'added' => $changes['added'] ?? array(),
                    'removed' => $changes['removed'] ?? array(),
                    'changed' => $changes['changed'] ?? array(),
                    'method_changed' => !empty($changes['method_changed']),
                    'path_changed' => !empty($changes['path_changed']),
                    'response_changed' => !empty($changes['response_changed']),
                ) : null,
            );

            if (isset($after['parameters']) && is_array($after['parameters'])) {
                foreach ($after['parameters'] as $parameter) {
                    if (is_array($parameter) && trim((string) ($parameter['name'] ?? '')) !== '') {
                        $auditAfter['parameter_names'][] = (string) $parameter['name'];
                    }
                }
            }
            if (isset($after['responses']) && is_array($after['responses'])) {
                foreach ($after['responses'] as $response) {
                    if (is_array($response) && !empty($response['status_code'])) {
                        $auditAfter['response_status_codes'][] = (int) $response['status_code'];
                    }
                }
            }

            $this->recordAudit(
                'endpoint.update',
                array(
                    'resource_type' => 'endpoint',
                    'resource_id' => (string) ($result['id'] ?? $id),
                    'module_slug' => (string) ($after['module_slug'] ?? ''),
                    'endpoint_slug' => (string) ($after['slug'] ?? ''),
                    'before' => array(
                        'http_method' => (string) ($endpoint['http_method'] ?? ''),
                        'path' => (string) ($endpoint['path'] ?? ''),
                        'name' => (string) ($endpoint['name'] ?? ''),
                    ),
                    'after' => $auditAfter,
                    'summary' => 'API updated',
                )
            );

            $moduleId = (int) ($after['module_id'] ?? 0);
            $moduleRow = $moduleId > 0
                ? $this->adminService->moduleById($moduleId)
                : array();

            return redirect()
                ->to(
                    $this->catalogContextUrl(
                        array(
                            'module_slug' => (string) (
                                $after['module_slug']
                                ?? ($moduleRow['slug'] ?? '')
                            ),
                            'group_slug' => (string) ($after['group_slug'] ?? ''),
                        )
                    )
                )
                ->with(
                    'ag_success',
                    'API documentation updated successfully.'
                );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide paste-update save failed: ' . $e->getMessage()
            );

            return redirect()
                ->back()
                ->withInput()
                ->with('ag_error', $e->getMessage());
        }
    }

    /**
     * @param int   $id
     * @param array $extra
     * @return mixed
     */
    protected function renderEditEndpointPage($id, array $extra = array())
    {
        $endpoint = $this->adminService->endpointById((int) $id);

        if (empty($endpoint) || !is_array($endpoint)) {
            return $this->renderAccessDenied(
                'API not found',
                'The requested API documentation record was not found.'
            );
        }

        $module = $this->adminService->moduleById(
            (int) ($endpoint['module_id'] ?? 0)
        );

        if (empty($module) || !is_array($module)) {
            return $this->renderAccessDenied(
                'Endpoint software/group relationship could not be resolved.',
                'This API documentation record is missing its module relationship and cannot be edited safely.'
            );
        }

        $softwareName = (new \App\Services\APIGuide\APIGuideSoftwareHierarchy())
            ->softwareDisplayNameForModule($module);
        if ($softwareName === '') {
            $softwareName = trim((string) ($endpoint['module_name'] ?? 'Software'));
        }
        if ($softwareName === '') {
            $softwareName = 'Software';
        }

        // Terminology: Module = ag_groups (group name).
        $groupName = trim((string) ($endpoint['group_name'] ?? ''));
        if ($groupName === '') {
            $groupName = 'General';
        }

        $parameters = isset($extra['editParameters']) && is_array($extra['editParameters'])
            ? $extra['editParameters']
            : (isset($endpoint['parameters']) && is_array($endpoint['parameters'])
                ? $endpoint['parameters']
                : array());
        $responses = isset($extra['editResponses']) && is_array($extra['editResponses'])
            ? $extra['editResponses']
            : (isset($endpoint['responses']) && is_array($endpoint['responses'])
                ? $endpoint['responses']
                : array());

        $requestPreview = isset($extra['requestPreview'])
            ? (string) $extra['requestPreview']
            : $this->adminService->buildRequestPreview($parameters);

        $catalogNav = $this->buildEditCatalogNavigation($endpoint, $module);

        $data = array(
            'pageType' => 'admin-endpoint-edit',
            'pageTitle' => 'Edit API',
            'editEndpoint' => $endpoint,
            'editSoftwareName' => $softwareName,
            'editModuleName' => $groupName,
            'editGroupName' => $groupName,
            'editParameters' => $parameters,
            'editResponses' => $responses,
            'requestPreview' => $requestPreview,
            'formAction' => site_url(
                'api-guide/admin/endpoint/' . (int) $id . '/update'
            ),
            'editCatalogBreadcrumb' => $catalogNav['breadcrumb'],
            'editCatalogReturnUrl' => $catalogNav['return_url'],
            'pasteAnalysis' => null,
            'pasteChanges' => null,
            'pasteSource' => '',
            'pastePath' => (string) ($endpoint['path'] ?? ''),
            'detectedMethod' => (string) ($endpoint['http_method'] ?? 'GET'),
        );

        foreach ($extra as $key => $value) {
            $data[$key] = $value;
        }

        return $this->presentAdmin($data);
    }

    public function publishEndpoint($id)
    {
        return redirect()
            ->back()
            ->with('ag_error', 'API lifecycle status is not exposed in API Guide.');
    }

    public function deprecateEndpoint($id)
    {
        return redirect()
            ->back()
            ->with('ag_error', 'API lifecycle status is not exposed in API Guide.');
    }

    public function archiveEndpoint($id)
    {
        return $this->changeEndpointVisibility($id, 'archive');
    }

    public function restoreEndpoint($id)
    {
        return $this->changeEndpointVisibility($id, 'restore');
    }

    /**
     * Archive or restore one ag_endpoints row. Does not change the module.
     *
     * @param int    $id
     * @param string $mode archive|restore
     * @return mixed
     */
    private function changeEndpointVisibility($id, $mode)
    {
        $id = (int) $id;
        $archiving = $mode === 'archive';
        $title = $archiving
            ? 'Archive API access denied'
            : 'Restore API access denied';
        $endpoint = $this->adminService->endpointById($id);

        if (empty($endpoint)) {
            return redirect()
                ->to(site_url('api-guide/admin'))
                ->with('ag_error', $archiving ? 'API could not be archived.' : 'API could not be restored.');
        }

        $access = $this->requireSoftwareManagePermission(
            'add_api',
            (int) ($endpoint['module_id'] ?? 0),
            $title,
            'You do not have permission to manage this Software.'
        );

        if ($access !== true) {
            return $access;
        }

        try {
            $context = $this->getAPIGuideContext();
            $actorId = (int) ($context['erp_user_id'] ?? 0);
            $result = $archiving
                ? $this->adminService->archiveEndpointRecord($id, $actorId)
                : $this->adminService->restoreEndpointRecord($id, $actorId);
            $before = isset($result['before']) && is_array($result['before'])
                ? $result['before']
                : $endpoint;
            $after = isset($result['after']) && is_array($result['after'])
                ? $result['after']
                : array();
            $this->recordAudit(
                $archiving ? 'endpoint.archive' : 'endpoint.restore',
                array(
                    'resource_type' => 'endpoint',
                    'resource_id' => (string) $id,
                    'module_slug' => (string) ($before['module_slug'] ?? ''),
                    'endpoint_slug' => (string) ($before['slug'] ?? ''),
                    'before' => $before,
                    'after' => $after,
                    'metadata' => array(
                        'software' => (string) ($before['module_name'] ?? ''),
                        'module' => (string) ($before['group_name'] ?? ''),
                        'method' => (string) ($before['http_method'] ?? ''),
                        'path' => (string) ($before['path'] ?? ''),
                    ),
                )
            );

            return redirect()
                ->to(
                    $this->catalogContextUrl(
                        array(
                            'module_slug' => (string) ($before['module_slug'] ?? ''),
                            'group_slug' => (string) ($before['group_slug'] ?? ''),
                        )
                    )
                )
                ->with(
                    'ag_success',
                    $archiving ? 'API archived.' : 'API restored.'
                );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide endpoint visibility change failed: ' . $e->getMessage());

            return redirect()
                ->back()
                ->with('ag_error', $archiving ? 'API could not be archived.' : 'API could not be restored.');
        }
    }

    public function deleteEndpoint($id)
    {
        $id = (int) $id;
        $endpoint = $this->adminService->endpointById($id);

        if (empty($endpoint)) {
            return redirect()
                ->to(site_url('api-guide/admin'))
                ->with('ag_error', 'API could not be deleted.');
        }

        $softwareId = (int) ($endpoint['module_id'] ?? 0);
        $access = $this->requireSoftwareManagePermission(
            'delete_api',
            $softwareId,
            'Delete API access denied',
            'You do not have the Delete API permission for this Software.'
        );

        if ($access !== true) {
            return $access;
        }

        try {
            $result = $this->adminService->deleteEndpointCatalogue($id);
            $before = isset($result['before']) && is_array($result['before'])
                ? $result['before']
                : $endpoint;
            $this->recordAudit(
                'endpoint.delete',
                array(
                    'resource_type' => 'endpoint',
                    'resource_id' => (string) $id,
                    'module_slug' => (string) ($before['module_slug'] ?? ''),
                    'endpoint_slug' => (string) ($before['slug'] ?? ''),
                    'before' => $before,
                    'after' => null,
                    'metadata' => array(
                        'software' => (string) ($before['module_name'] ?? ''),
                        'module' => (string) ($before['group_name'] ?? ''),
                        'method' => (string) ($before['http_method'] ?? ''),
                        'path' => (string) ($before['path'] ?? ''),
                    ),
                )
            );

            return redirect()
                ->to(
                    $this->catalogContextUrl(
                        array(
                            'module_slug' => (string) ($before['module_slug'] ?? ''),
                            'group_slug' => (string) ($before['group_slug'] ?? ''),
                        )
                    )
                )
                ->with('ag_success', 'API deleted successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'API Guide endpoint delete failed: ' . $e->getMessage());

            return redirect()
                ->back()
                ->with('ag_error', 'API could not be deleted.');
        }
    }

    protected function renderImportPage(array $module, array $extra = array())
    {
        $data = array(
            'pageType' => 'admin-import',
            'pageTitle' => 'Import APIs - ' . (string) ($module['name'] ?? 'Module'),
            'importModule' => $module,
            'importPreviewRows' => array(),
            'importSummary' => array(),
            'importToken' => '',
            'editCatalogReturnUrl' => !empty($module['slug'])
                ? $this->catalogContextUrl(
                    array(
                        'module_slug' => (string) $module['slug'],
                    )
                )
                : site_url('api-guide/admin'),
        );

        foreach ($extra as $key => $value) {
            $data[$key] = $value;
        }

        return $this->presentAdmin($data);
    }

    protected function saveModuleInternal($id)
    {
        try {
            $context = $this->getAPIGuideContext();
            $input = $this->request->getPost();
            if (!is_array($input)) {
                $input = array();
            }
            if ((int) $id <= 0 && array_key_exists('software_name', $input)) {
                $input['name'] = $input['software_name'];
            }

            if (
                !$this->accessService->can($context, 'archive_module') &&
                strtolower(trim((string) ($input['status'] ?? 'active'))) === 'archived'
            ) {
                throw new \RuntimeException('Only an API Guide administrator can archive a module.');
            }

            $result = $this->adminService->saveModule(
                (int) $id,
                $input,
                (int) ($context['erp_user_id'] ?? 0)
            );

            $after = $result['after'] ?? array();

            if (!empty($result['created'])) {
                $createdModuleId = (int) ($result['id'] ?? 0);
                if ($createdModuleId > 0) {
                    $this->accessService->assignCreatedSoftwareToActor(
                        $context,
                        $createdModuleId
                    );
                }
            }

            $this->recordAudit(
                !empty($result['created'])
                    ? 'module.create'
                    : 'module.update',
                array(
                    'resource_type' => 'module',
                    'resource_id' =>
                        (string) ($result['id'] ?? ''),
                    'module_slug' =>
                        (string) ($after['slug'] ?? ''),
                    'before' => $result['before'] ?? null,
                    'after' => $after,
                )
            );

            return redirect()
                ->to(site_url('api-guide/admin'))
                ->with(
                    'ag_success',
                    !empty($result['created'])
                        ? 'Software added successfully.'
                        : 'Software updated successfully.'
                );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide module save failed: ' . $e->getMessage()
            );

            return redirect()
                ->back()
                ->withInput()
                ->with('ag_error', $e->getMessage());
        }
    }

    protected function setModuleStatusInternal($id, $status, $adminAlreadyChecked = false)
    {
        $access = $adminAlreadyChecked === true
            ? true
            : $this->requireEditorAccess();

        if ($access !== true) {
            return $access;
        }

        try {
            $context = $this->getAPIGuideContext();

            $result = $this->adminService->setModuleStatus(
                (int) $id,
                $status,
                (int) ($context['erp_user_id'] ?? 0)
            );

            $this->recordAudit(
                $status === 'archived'
                    ? 'module.delete'
                    : 'module.update',
                array(
                    'resource_type' => 'module',
                    'resource_id' =>
                        (string) ($result['id'] ?? ''),
                    'module_slug' =>
                        (string) (
                            $result['after']['slug']
                            ?? $result['before']['slug']
                            ?? ''
                        ),
                    'before' => $result['before'] ?? null,
                    'after' => $result['after'] ?? null,
                )
            );

            return redirect()
                ->to(site_url('api-guide/admin'))
                ->with(
                    'ag_success',
                    'Module status updated.'
                );
        } catch (\Throwable $e) {
            return redirect()
                ->back()
                ->with('ag_error', $e->getMessage());
        }
    }

    protected function saveEndpointInternal($id, $inputOverride = null)
    {
        try {
            $id = (int) $id;
            $context = $this->getAPIGuideContext();
            $input = is_array($inputOverride)
                ? $inputOverride
                : $this->request->getPost();
            if (!is_array($input)) {
                $input = array();
            }
            if (
                array_key_exists('api_name', $input)
                && trim((string) ($input['name'] ?? '')) === ''
            ) {
                $input['name'] = $input['api_name'];
            }

            // Lifecycle labels are internal only. New documentation is stored active for compatibility.
            unset($input['status']);

            $result = $this->adminService->saveEndpoint(
                $id,
                $input,
                (int) ($context['erp_user_id'] ?? 0)
            );

            $after = $result['after'] ?? array();

            $this->recordAudit(
                !empty($result['created'])
                    ? 'endpoint.create'
                    : 'endpoint.update',
                array(
                    'resource_type' => 'endpoint',
                    'resource_id' =>
                        (string) ($result['id'] ?? ''),
                    'module_slug' =>
                        (string) ($after['module_slug'] ?? ''),
                    'endpoint_slug' =>
                        (string) ($after['slug'] ?? ''),
                    'before' => $result['before'] ?? null,
                    'after' => $after,
                )
            );

            if ($id > 0) {
                $moduleId = (int) ($after['module_id'] ?? 0);
                $moduleRow = $moduleId > 0
                    ? $this->adminService->moduleById($moduleId)
                    : array();

                return redirect()
                    ->to(
                        $this->catalogContextUrl(
                            array(
                                'module_slug' => (string) (
                                    $after['module_slug']
                                    ?? ($moduleRow['slug'] ?? '')
                                ),
                                'group_slug' => (string) ($after['group_slug'] ?? ''),
                            )
                        )
                    )
                    ->with(
                        'ag_success',
                        'API documentation updated successfully.'
                    );
            }

            $moduleSlug = trim((string) ($after['module_slug'] ?? ''));
            if ($moduleSlug === '') {
                $createdModuleId = (int) ($after['module_id'] ?? 0);
                $createdModule = $createdModuleId > 0
                    ? $this->adminService->moduleById($createdModuleId)
                    : array();
                $moduleSlug = trim((string) ($createdModule['slug'] ?? ''));
            }

            return redirect()
                ->to(
                    $moduleSlug !== ''
                        ? $this->catalogContextUrl(
                            array(
                                'module_slug' => $moduleSlug,
                                'group_slug' => (string) ($after['group_slug'] ?? ''),
                            )
                        )
                        : site_url('api-guide/admin')
                )
                ->with(
                    'ag_success',
                    'API documentation added successfully.'
                );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide endpoint save failed: ' . $e->getMessage()
            );

            return redirect()
                ->back()
                ->withInput()
                ->with('ag_error', $e->getMessage());
        }
    }

    protected function setEndpointStatusInternal(
        $id,
        $status,
        $auditAction,
        $adminAlreadyChecked = false
    ) {
        $access = $adminAlreadyChecked === true
            ? true
            : $this->requireEditorAccess();

        if ($access !== true) {
            return $access;
        }

        try {
            $context = $this->getAPIGuideContext();

            $result = $this->adminService->setEndpointStatus(
                (int) $id,
                $status,
                (int) ($context['erp_user_id'] ?? 0)
            );

            $after = $result['after'] ?? array();

            $this->recordAudit(
                $auditAction,
                array(
                    'resource_type' => 'endpoint',
                    'resource_id' =>
                        (string) ($result['id'] ?? ''),
                    'module_slug' =>
                        (string) ($after['module_slug'] ?? ''),
                    'endpoint_slug' =>
                        (string) ($after['slug'] ?? ''),
                    'before' => $result['before'] ?? null,
                    'after' => $after,
                )
            );

            return redirect()
                ->back()
                ->with('ag_success', 'API status updated.');
        } catch (\Throwable $e) {
            return redirect()
                ->back()
                ->with('ag_error', $e->getMessage());
        }
    }

    protected function buildEditCatalogNavigation(array $endpoint, array $module)
    {
        $hierarchy = new \App\Services\APIGuide\APIGuideSoftwareHierarchy();
        $module = $hierarchy->decorateModule($module);

        $moduleSlug = strtolower(trim((string) ($module['slug'] ?? '')));
        $moduleName = trim((string) ($module['name'] ?? 'Module'));
        $groupSlug = strtolower(trim((string) ($endpoint['group_slug'] ?? '')));
        $groupName = trim((string) ($endpoint['group_name'] ?? ''));
        if ($groupName === '') {
            $groupName = 'General';
        }
        $endpointName = trim((string) ($endpoint['name'] ?? 'Endpoint'));

        $breadcrumb = array(
            array(
                'label' => 'Manage Catalogue',
                'url' => site_url('api-guide/admin'),
            ),
        );

        if ($moduleSlug !== '' && $moduleName !== '') {
            $breadcrumb[] = array(
                'label' => $moduleName,
                'url' => $this->catalogContextUrl(
                    array('module_slug' => $moduleSlug)
                ),
            );
        }

        if ($groupSlug !== '' || $groupName !== '') {
            $breadcrumb[] = array(
                'label' => $groupName,
                'url' => $this->catalogContextUrl(
                    array(
                        'module_slug' => $moduleSlug,
                        'group_slug' => $groupSlug !== '' ? $groupSlug : null,
                    )
                ),
            );
        }

        $breadcrumb[] = array(
            'label' => $endpointName !== '' ? $endpointName : 'Endpoint',
            'url' => '',
        );

        return array(
            'breadcrumb' => $breadcrumb,
            'return_url' => $this->catalogContextUrl(
                array(
                    'module_slug' => $moduleSlug,
                    'group_slug' => $groupSlug,
                )
            ),
        );
    }

    /**
     * Safe Manage Catalogue deep-link using slug query params.
     *
     * @param array $parts
     * @return string
     */
    protected function catalogContextUrl(array $parts)
    {
        $query = array();

        $software = strtolower(trim((string) ($parts['software'] ?? '')));
        $moduleSlug = strtolower(trim((string) ($parts['module_slug'] ?? '')));
        $groupSlug = strtolower(trim((string) ($parts['group_slug'] ?? '')));

        if ($software !== '') {
            $query['software'] = $software;
        }
        if ($moduleSlug !== '') {
            $query['module'] = $moduleSlug;
        }
        if ($groupSlug !== '') {
            $query['group'] = $groupSlug;
        }

        $url = site_url('api-guide/admin');
        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }

        return $url;
    }
}
