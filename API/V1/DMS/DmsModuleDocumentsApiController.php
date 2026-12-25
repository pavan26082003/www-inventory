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
     * Prefer scoped rows in dms_service_credentials (company + module + action).
     * Shared env keys remain as local-dev fallback only when the credentials table is empty/missing.
     * Headers: X-ERP-API-Key / X-Module-API-Key / Authorization Bearer / X-Dms-Api-Key
     *
     * @return bool true when service credentials accepted and context installed
     */
    protected function authenticateModuleServiceIfPresent()
    {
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

        $json = $this->request->getJSON(true);
        $brandId = (int) ($this->request->getPost('brand_id')
            ?: $this->request->getPost('company_id')
            ?: $this->request->getGet('brand_id')
            ?: $this->request->getGet('company_id')
            ?: 0);
        if ($brandId <= 0 && is_array($json)) {
            $brandId = (int) ($json['brand_id'] ?? $json['company_id'] ?? 0);
        }
        // Fail closed: service credentials must not invent a company/tenant.
        if ($brandId <= 0) {
            return false;
        }

        $sourceModule = trim((string) ($this->request->getHeaderLine('X-Dms-Source-Module')
            ?: $this->request->getPost('module_name')
            ?: (is_array($json) ? ($json['module_name'] ?? $json['source_module'] ?? '') : '')));
        if ($sourceModule === '') {
            return false;
        }

        $branchId = (int) ($this->request->getPost('branch_id') ?: $this->request->getGet('branch_id') ?: 0);
        if ($branchId <= 0 && is_array($json)) {
            $branchId = (int) ($json['branch_id'] ?? 0);
        }

        $credentialOk = false;
        $credentialId = 0;
        if (class_exists('\\App\\Services\\Dms\\DmsServiceCredentialValidator')) {
            $validator = new \App\Services\Dms\DmsServiceCredentialValidator();
            $check = $validator->validate($provided, $brandId, $sourceModule, 'upload', $branchId);
            if (!empty($check['ok'])) {
                $credentialOk = true;
                $credentialId = (int) ($check['credential']['id'] ?? 0);
                // Derive scope from credential — request cannot widen company/module.
                $brandId = (int) ($check['credential']['company_id'] ?? $brandId);
                $sourceModule = (string) ($check['credential']['source_module'] ?? $sourceModule);
            } elseif (($check['message'] ?? '') !== 'dms_service_credentials table missing.') {
                // Table exists but no match — do not fall through to shared key.
                return false;
            }
        }

        if (!$credentialOk) {
            // Dev fallback only when credentials table is absent.
            $configuredErp = '';
            if (class_exists('\\Config\\ErpIntegration')) {
                $configuredErp = (string) \Config\ErpIntegration::moduleApiKey();
            }
            $configuredDms = '';
            if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
                $configuredDms = \App\Services\Factor\FactorSharedCredentials::dmsApiToken();
            }
            if ($configuredDms === '') {
                $configuredDms = (string) (getenv('DMS_API_TOKEN') ?: getenv('dms.apiToken') ?: '');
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
            if (class_exists('\\Config\\ErpIntegration') && !\Config\ErpIntegration::moduleAllowed($sourceModule)) {
                return false;
            }
            if (class_exists('\\Config\\ErpIntegration') && !\Config\ErpIntegration::actionAllowed('upload')) {
                return false;
            }
        }

        $userId = (int) ($this->request->getPost('actor_user_id')
            ?: $this->request->getGet('user_id')
            ?: 0);
        if ($userId <= 0 && is_array($json)) {
            $userId = (int) ($json['actor_user_id'] ?? $json['generated_by'] ?? 0);
        }

        // Upload/view ingest only — never elevate to interactive dms_admin.
        $this->rememberDmsContext(array(
            'can_login' => true,
            'is_admin' => false,
            'user_id' => $userId > 0 ? $userId : 0,
            'external_user_id' => $userId > 0 ? $userId : 0,
            'factor_user_id' => $userId > 0 ? $userId : 0,
            'display_name' => 'Module Service (' . $sourceModule . ')',
            'name' => 'Module Service',
            'role_key' => 'module_service',
            'role_name' => 'Module Service',
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'department_id' => 0,
            'permissions' => array('dms.documents.upload', 'dms.documents.view'),
            'service_auth' => true,
            'source_module' => $sourceModule,
            'service_credential_id' => $credentialId,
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
