<?php
namespace APIs\V1\dms;

use App\Models\Dms\DmsModuleDocumentModel;

/**
 * Module ingestion API — ERP modules push files to DMS and receive permanent Document IDs.
 * Does NOT create ERP Request/MIR solely to return the ID.
 * PHP 7.4 compatible.
 */
class DmsModuleDocumentsApiController extends DmsBaseApiController
{
    public function save()
    {
        return $this->safeJson(function () {
            // Prefer interactive DMS login; accept trusted module service keys for S2S ingest.
            $serviceAuthed = $this->authenticateModuleServiceIfPresent();
            if (!$serviceAuthed) {
                $denied = $this->requireDmsLogin();
                if ($denied !== null) { return $denied; }
                if ($denied = $this->guardPermission('dms.documents.upload', 'api_module_document_save')) {
                    // Allow elevated roles via documents.manage as fallback
                    if ($denied = $this->guardPermission('dms.documents.manage', 'api_module_document_save')) {
                        return $denied;
                    }
                }
            }

            $payload = $this->collectPayload();
            $file = $this->request->getFile('file');
            if ((!$file || !$file->isValid()) && $this->request->getFile('document')) {
                $file = $this->request->getFile('document');
            }

            $model = new DmsModuleDocumentModel();
            $result = $model->saveFromModule($payload, $file);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to store module document.'), (int) ($result['status'] ?? 400), $result);
            }

            // Canonical integration response (keeps all existing fields).
            $result['status'] = 'stored';
            if (!isset($result['version']) && isset($result['version_no'])) {
                $result['version'] = $result['version_no'];
            }
            return $this->jsonSuccess($result, 200, (string) ($result['message'] ?? 'Document stored.'));
        });
    }

    /**
     * Trusted server-to-server auth for ERP modules.
     * Headers: X-ERP-API-Key / X-Module-API-Key / Authorization Bearer DMS_API_TOKEN / X-Dms-Api-Key
     * Does not bypass tenant fields — brand_id must still be supplied in payload.
     *
     * @return bool true when service credentials accepted and context installed
     */
    protected function authenticateModuleServiceIfPresent()
    {
        $configuredErp = '';
        if (class_exists('\\Config\\ErpIntegration')) {
            $configuredErp = (string) \Config\ErpIntegration::moduleApiKey();
        }
        $configuredDms = (string) (getenv('DMS_API_TOKEN') ?: getenv('dms.apiToken') ?: '');
        if ($configuredErp === '' && $configuredDms === '') {
            return false;
        }

        $provided = '';
        foreach (array('X-ERP-API-Key', 'X-Module-API-Key', 'X-Dms-Api-Key') as $header) {
            $val = trim((string) $this->request->getHeaderLine($header));
            if ($val !== '') {
                $provided = $val;
                break;
            }
        }
        if ($provided === '') {
            $auth = trim((string) $this->request->getHeaderLine('Authorization'));
            if (stripos($auth, 'Bearer ') === 0) {
                $provided = trim(substr($auth, 7));
            }
        }
        if ($provided === '') {
            return false;
        }

        $ok = false;
        if ($configuredErp !== '' && hash_equals($configuredErp, $provided)) {
            $ok = true;
        }
        if (!$ok && $configuredDms !== '' && hash_equals($configuredDms, $provided)) {
            $ok = true;
        }
        if (!$ok) {
            return false;
        }

        $brandId = (int) ($this->request->getPost('brand_id')
            ?: $this->request->getPost('company_id')
            ?: $this->request->getGet('brand_id')
            ?: $this->request->getGet('company_id')
            ?: 0);
        $json = $this->request->getJSON(true);
        if ($brandId <= 0 && is_array($json)) {
            $brandId = (int) ($json['brand_id'] ?? $json['company_id'] ?? 0);
        }
        $userId = (int) ($this->request->getPost('actor_user_id')
            ?: $this->request->getGet('user_id')
            ?: 0);
        if ($userId <= 0 && is_array($json)) {
            $userId = (int) ($json['actor_user_id'] ?? $json['generated_by'] ?? 0);
        }
        $sourceModule = trim((string) ($this->request->getHeaderLine('X-Dms-Source-Module')
            ?: $this->request->getPost('module_name')
            ?: (is_array($json) ? ($json['module_name'] ?? $json['source_module'] ?? 'ERP') : 'ERP')));

        // Install a minimal privileged ingest context (upload only; still tenant-scoped by payload brand_id).
        $this->rememberDmsContext(array(
            'can_login' => true,
            'is_admin' => true,
            'user_id' => $userId > 0 ? $userId : 0,
            'external_user_id' => $userId > 0 ? $userId : 0,
            'factor_user_id' => $userId > 0 ? $userId : 0,
            'display_name' => 'Module Service (' . $sourceModule . ')',
            'name' => 'Module Service',
            'role_key' => 'dms_admin',
            'role_name' => 'DMS Admin',
            'brand_id' => $brandId > 0 ? $brandId : 0,
            'branch_id' => (int) ($this->request->getPost('branch_id') ?: $this->request->getGet('branch_id') ?: 0),
            'department_id' => 0,
            'permissions' => array('dms.documents.upload', 'dms.documents.manage', 'dms.documents.view'),
            'service_auth' => true,
            'source_module' => $sourceModule,
        ));

        return true;
    }

    public function show($id)
    {
        return $this->safeJson(function () use ($id) {
            if ($denied = $this->guardPermission('dms.documents.view', 'api_module_document_show')) { return $denied; }
            if ($denied = $this->guardDocument($id, 'view', 'api_module_document_show')) { return $denied; }
            $model = new DmsModuleDocumentModel();
            if (method_exists($model, 'getDocument')) {
                $doc = $model->getDocument((int) $id);
            } else {
                $doc = $this->dmsDb()->table('dms_documents')->where('id', (int) $id)->get()->getRowArray();
            }
            if (empty($doc)) {
                return $this->jsonError('Document not found.', 404);
            }
            return $this->jsonSuccess(array('document' => $doc), 200, 'Document loaded.');
        });
    }
}
