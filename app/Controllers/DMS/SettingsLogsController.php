<?php

namespace App\Controllers\Dms;

use App\Models\Dms\SettingsLogsModel;

/**
 * DMS Settings & Logs page controller.
 * PHP 7.4.33 compatible.
 */
class SettingsLogsController extends DmsBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        $denied = $this->requireDmsPermission('dms.settings.view', 'settings_index');
        if ($denied !== null) { return $denied; }
        return $this->renderPagePartial('dms/pages/settings_logs');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function data()
    {
        $denied = $this->requireDmsPermission('dms.settings.view', 'settings_data');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new SettingsLogsModel();

            return $this->jsonSuccess(array(
                'settings' => $model->getSettingsData(),
                'document_types' => $model->getDocumentTypes(),
                'document_categories' => $model->getDocumentCategories(),
                'file_rules' => $model->getFileRules(),
                'approval_rules' => $model->getApprovalRules(),
                'esign_settings' => $model->getEsignSettings(),
                'archive_settings' => $model->getArchiveSettings(),
                'metadata_fields' => $model->getMetadataFields(),
                'ai_rules' => $model->getAiRules(),
                'ai_settings' => $model->getAiSettings(),
                'general_settings' => $model->getGeneralSettings(),
                'numbering_series' => $model->getNumberingSeries(),
            ));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function metadataFields()
    {
        $denied = $this->requireDmsPermission('dms.settings.view', 'settings_metadataFields');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new SettingsLogsModel();
            return $this->jsonSuccess($model->getMetadataFields());
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveMetadataField()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_saveMetadataField');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->request->getPost();
            if (empty($payload)) {
                $payload = $this->request->getJSON(true);
            }
            if (!is_array($payload)) {
                $payload = array();
            }

            $model = new SettingsLogsModel();
            $result = $model->saveMetadataField($payload);

            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Save failed.'));
            }

            return $this->jsonSuccess($result);
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function aiRules()
    {
        $denied = $this->requireDmsPermission('dms.settings.view', 'settings_aiRules');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new SettingsLogsModel();
            return $this->jsonSuccess($model->getAiRules());
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveAiRule()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_saveAiRule');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->request->getPost();
            if (empty($payload)) {
                $payload = $this->request->getJSON(true);
            }
            if (!is_array($payload)) {
                $payload = array();
            }

            $model = new SettingsLogsModel();
            $result = $model->saveAiRule($payload);

            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Save failed.'));
            }

            return $this->jsonSuccess($result);
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function aiSettings()
    {
        $denied = $this->requireDmsPermission('dms.settings.view', 'settings_aiSettings');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new SettingsLogsModel();
            return $this->jsonSuccess($model->getAiSettings());
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveAiSettings()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_saveAiSettings');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->request->getPost();
            if (empty($payload)) {
                $payload = $this->request->getJSON(true);
            }
            if (!is_array($payload)) {
                $payload = array();
            }

            $model = new SettingsLogsModel();
            $result = $model->saveAiSetting($payload);

            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Save failed.'));
            }

            return $this->jsonSuccess($result);
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function save()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_save');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->request->getPost();
            if (empty($payload)) {
                $payload = $this->request->getJSON(true);
            }
            if (!is_array($payload)) {
                $payload = array();
            }

            if (empty($payload)) {
                return $this->jsonError('Setting data is required.');
            }

            $model = new SettingsLogsModel();
            $result = $model->saveSetting($payload);

            if (isset($result['success']) && $result['success'] === false) {
                return $this->jsonError(
                    (string) ($result['message'] ?? 'Unable to save setting.'),
                    (int) ($result['status'] ?? 400)
                );
            }

            return $this->jsonSuccess(is_array($result) ? $result : array('message' => 'Setting saved.'));
        });
    }

    /**
     * Organization-wide theme/accent for every DMS user.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function uiAppearance()
    {
        $denied = $this->requireDmsLogin();
        if ($denied !== null) { return $denied; }

        return $this->safeJson(function () {
            $model = new SettingsLogsModel();
            return $this->jsonSuccess($model->getUiAppearance());
        });
    }

    /**
     * Admin saves organization-wide theme/accent for all users.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveUiAppearance()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_save_ui_appearance');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->request->getPost();
            if (empty($payload)) {
                $payload = $this->request->getJSON(true);
            }
            if (!is_array($payload)) {
                $payload = array();
            }
            $model = new SettingsLogsModel();
            $result = $model->saveUiAppearance($payload);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to save theme.'), 400);
            }
            return $this->jsonSuccess($result);
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function deleteMetadataField()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_deleteMetadataField');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $id = (int) ($payload['id'] ?? 0);
            $model = new SettingsLogsModel();
            return $this->respondModelResult($model->deleteMetadataField($id));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function deleteAiRule()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_deleteAiRule');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $id = (int) ($payload['id'] ?? 0);
            $model = new SettingsLogsModel();
            return $this->respondModelResult($model->deleteAiRule($id));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveFileRule()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_saveFileRule');
        if ($denied !== null) { return $denied; }
        return $this->saveSettingsGroup('saveFileRule');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveApprovalRule()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_saveApprovalRule');
        if ($denied !== null) { return $denied; }
        return $this->saveSettingsGroup('saveApprovalRule');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveEsignSettings()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_saveEsignSettings');
        if ($denied !== null) { return $denied; }
        return $this->saveSettingsGroup('saveEsignSettings');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveArchiveSettings()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_saveArchiveSettings');
        if ($denied !== null) { return $denied; }
        return $this->saveSettingsGroup('saveArchiveSettings');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveDocumentType()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_saveDocumentType');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $model = new SettingsLogsModel();
            return $this->respondModelResult($model->saveDocumentType($this->collectPostPayload()));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function deleteDocumentType()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_deleteDocumentType');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $model = new SettingsLogsModel();
            return $this->respondModelResult($model->deleteDocumentType((int) ($payload['id'] ?? 0)));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveDocumentCategory()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_saveDocumentCategory');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $model = new SettingsLogsModel();
            return $this->respondModelResult($model->saveDocumentCategory($this->collectPostPayload()));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function deleteDocumentCategory()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_deleteDocumentCategory');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $model = new SettingsLogsModel();
            return $this->respondModelResult($model->deleteDocumentCategory((int) ($payload['id'] ?? 0)));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function upsertApprovalRule()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_upsertApprovalRule');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $model = new SettingsLogsModel();
            return $this->respondModelResult($model->upsertApprovalRule($this->collectPostPayload()));
        });
    }

    /**
     * @param string $method
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    private function saveSettingsGroup($method)
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () use ($method) {
            $payload = $this->collectPostPayload();
            $model = new SettingsLogsModel();
            return $this->respondModelResult($model->$method($payload));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function auditLogs()
    {
        $denied = $this->requireDmsPermission('dms.audit.view', 'settings_auditLogs');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new SettingsLogsModel();
            $ctx = $this->userContext();
            $filters = array(
                'search' => trim((string) $this->request->getGet('search')),
                'module' => trim((string) $this->request->getGet('module')),
                'action' => trim((string) $this->request->getGet('action')),
                'severity' => trim((string) $this->request->getGet('severity')),
                'date_from' => trim((string) $this->request->getGet('date_from')),
                'date_to' => trim((string) $this->request->getGet('date_to')),
                'limit' => (int) $this->request->getGet('limit'),
                'brand_id' => (int) ($ctx['brand_id'] ?? 0),
                'branch_id' => (int) ($ctx['branch_id'] ?? 0),
            );

            if ($filters['limit'] <= 0) {
                $filters['limit'] = 50;
            }

            return $this->jsonSuccess(array(
                'logs' => $model->getAuditLogs($filters),
                'filters' => $filters,
            ));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function permissionRules()
    {
        $denied = $this->requireDmsPermission('dms.settings.permissions_manage', 'settings_permissionRules');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new \App\Models\Dms\Phase6SecurityModel();
            return $this->jsonSuccess($model->getPermissionRules());
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function savePermissionRule()
    {
        $denied = $this->requireDmsPermission('dms.settings.permissions_manage', 'settings_savePermissionRule');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $model = new \App\Models\Dms\Phase6SecurityModel();
            return $this->respondModelResult($model->savePermissionRule($this->collectPostPayload()));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function requiredDocumentRules()
    {
        $denied = $this->requireDmsPermission('dms.settings.view', 'settings_requiredDocumentRules');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new \App\Models\Dms\Phase6SecurityModel();
            $module = trim((string) $this->request->getGet('module'));
            $recordType = trim((string) $this->request->getGet('record_type'));
            return $this->jsonSuccess($model->getRequiredDocumentRules(
                $module !== '' ? $module : null,
                $recordType !== '' ? $recordType : null
            ));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveRequiredDocumentRule()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_saveRequiredDocumentRule');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $model = new \App\Models\Dms\Phase6SecurityModel();
            return $this->respondModelResult($model->saveRequiredDocumentRule($this->collectPostPayload()));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function emailQueue()
    {
        $denied = $this->requireDmsPermission('dms.settings.view', 'settings_emailQueue');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new \App\Models\Dms\Phase6SecurityModel();
            $status = trim((string) $this->request->getGet('status'));
            return $this->jsonSuccess($model->getEmailQueue($status !== '' ? $status : null));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function emailQueueAction()
    {
        $denied = $this->requireDmsPermission('dms.settings.manage', 'settings_emailQueueAction');
        if ($denied !== null) { return $denied; }
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $model = new \App\Models\Dms\Phase6SecurityModel();
            return $this->respondModelResult($model->emailQueueAction($this->collectPostPayload()));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function storageSummary()
    {
        $denied = $this->requireDmsPermission('dms.settings.view', 'settings_storageSummary');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $model = new \App\Models\Dms\Phase6SecurityModel();
            return $this->jsonSuccess($model->getStorageSummary());
        });
    }
}
